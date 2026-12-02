<?php

namespace App\Actions\Supervision;

use App\Enums\ApplicationStatus;
use App\Models\Application;
use App\Models\CompanyPeriod;
use App\Models\SupervisorAssignment;
use App\Models\User;
use App\Services\Documents\SupervisorLetterIssuer;
use App\Services\Notifications\ApplicationRecipients;
use App\Services\Notifications\NotifyEvent;
use App\Services\Support\AuditLogger;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Plots one or more `sedang_pkl` students under a teacher for a company period
 * (BR-12, AC-02, AC-74). The `company_periods` row is the lock anchor
 * (TRD §9.1), so two plots into the same company serialize and the 10-student
 * ceiling is enforced on the committed count. The assignment letter is issued
 * in the same transaction.
 */
final class AssignSupervisor
{
    public function __construct(
        private readonly SupervisorLetterIssuer $issuer,
        private readonly AuditLogger $audit,
        private readonly NotifyEvent $notify,
        private readonly ApplicationRecipients $recipients,
    ) {}

    /**
     * @param  list<int>  $applicationIds
     * @return Collection<int, SupervisorAssignment>
     */
    public function handle(int $companyPeriodId, int $teacherUserId, array $applicationIds): Collection
    {
        $applicationIds = array_values(array_unique(array_map('intval', $applicationIds)));

        if ($applicationIds === []) {
            throw ValidationException::withMessages([
                'application_ids' => 'Pilih minimal satu pengajuan untuk diplot.',
            ]);
        }

        return DB::transaction(function () use ($companyPeriodId, $teacherUserId, $applicationIds): Collection {
            $actor = Auth::user();
            abort_if($actor === null, 403);

            /** @var CompanyPeriod $period */
            $period = CompanyPeriod::query()->lockForUpdate()->findOrFail($companyPeriodId);
            $teacher = User::query()->findOrFail($teacherUserId);

            $applications = Application::query()
                ->whereIn('id', $applicationIds)
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            foreach ($applicationIds as $id) {
                $application = $applications->get($id);

                if (! $application instanceof Application) {
                    throw ValidationException::withMessages([
                        'application_ids' => 'Sebagian pengajuan tidak ditemukan.',
                    ]);
                }

                if ($application->company_period_id !== $period->id) {
                    throw ValidationException::withMessages([
                        'application_ids' => 'Semua pengajuan harus pada perusahaan dan periode yang sama.',
                    ]);
                }

                if ($application->status !== ApplicationStatus::SedangPkl) {
                    throw ValidationException::withMessages([
                        'application_ids' => 'Plotting hanya untuk siswa berstatus sedang PKL.',
                    ]);
                }
            }

            $already = SupervisorAssignment::query()
                ->whereIn('application_id', $applicationIds)
                ->whereNull('ended_at')
                ->exists();

            if ($already) {
                abort(409, 'Sebagian pengajuan sudah memiliki guru pembimbing.');
            }

            $currentIds = SupervisorAssignment::query()
                ->where('teacher_user_id', $teacherUserId)
                ->whereNull('ended_at')
                ->whereHas('application', fn ($query) => $query->where('company_period_id', $period->id))
                ->pluck('application_id')
                ->map(fn ($id): int => (int) $id)
                ->all();

            $after = count(array_unique(array_merge($currentIds, $applicationIds)));

            if ($after > 10) {
                throw ValidationException::withMessages([
                    'teacher_user_id' => "Batas 10 siswa per guru per perusahaan terlampaui ({$after} siswa).",
                ]);
            }

            $created = collect();

            foreach ($applicationIds as $applicationId) {
                $assignment = SupervisorAssignment::create([
                    'application_id' => $applicationId,
                    'teacher_user_id' => $teacherUserId,
                    'assigned_by' => $actor->id,
                    'starts_at' => now(),
                ]);

                $created->push($assignment);

                $application = $applications->get($applicationId);

                $this->audit->log(
                    action: 'supervision.assigned',
                    subjectType: SupervisorAssignment::class,
                    subjectId: $assignment->id,
                    new: [
                        'application_id' => $applicationId,
                        'teacher_user_id' => $teacherUserId,
                        'company_period_id' => $period->id,
                    ],
                );

                $this->notify->dispatch(
                    'supervision.assigned',
                    $application,
                    ['student' => $this->recipients->student($application)],
                    [
                        'title' => 'Guru pembimbing ditetapkan',
                        'body' => "{$teacher->name} menjadi guru pembimbing PKL kamu.",
                        'url' => route('applications.show', $applicationId),
                    ],
                );
            }

            $this->notify->dispatch(
                'supervision.assigned',
                $created->first(),
                ['supervisor' => collect([$teacher])],
                [
                    'title' => 'Penugasan pembimbing baru',
                    'body' => 'Kamu mendapat '.$created->count().' siswa bimbingan baru di '.$period->company->name.'.',
                    'url' => route('surat-tugas.index'),
                ],
            );

            $this->issuer->issue($period->id, $teacherUserId, $actor);

            return $created;
        }, 3);
    }
}
