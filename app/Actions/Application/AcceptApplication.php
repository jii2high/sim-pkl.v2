<?php

namespace App\Actions\Application;

use App\Enums\ApplicationStatus;
use App\Models\Application;
use App\Models\ApplicationHistory;
use App\Services\Notifications\ApplicationRecipients;
use App\Services\Notifications\NotifyEvent;
use App\Services\Support\AuditLogger;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * menunggu_balasan_perusahaan → sedang_pkl (PRD §5, BR-02, BR-18, BR-94).
 *
 * The quota is a soft boundary: at or above the period quota the Kaprog must
 * supply an override reason, which is stored and audited (AC-22). The reply
 * must already exist (AC-78). Dates are copied from the academic year unless
 * the request overrides them (BR-18).
 */
final class AcceptApplication
{
    public function __construct(
        private readonly AuditLogger $audit,
        private readonly NotifyEvent $notify,
        private readonly ApplicationRecipients $recipients,
    ) {}

    public function handle(
        Application $application,
        ?string $overrideReason = null,
        ?string $startDate = null,
        ?string $endDate = null,
    ): Application {
        return DB::transaction(function () use ($application, $overrideReason, $startDate, $endDate): Application {
            $actor = Auth::user();
            abort_if($actor === null, 403);

            $locked = Application::query()->lockForUpdate()->findOrFail($application->id);

            if ($locked->status !== ApplicationStatus::MenungguBalasanPerusahaan) {
                abort(409, 'Pengajuan ini tidak menunggu balasan perusahaan.');
            }

            if ($locked->company_reply_file_id === null) {
                throw ValidationException::withMessages([
                    'company_reply' => 'Tunggu surat balasan perusahaan sebelum menerima pengajuan.',
                ]);
            }

            $year = $locked->academicYear;
            $start = $startDate !== null ? Carbon::parse($startDate) : $year->starts_on;
            $end = $endDate !== null ? Carbon::parse($endDate) : $year->ends_on;

            if ($start->gt($end)) {
                throw ValidationException::withMessages([
                    'end_date' => 'Tanggal selesai harus sama atau setelah tanggal mulai.',
                ]);
            }

            $period = $locked->companyPeriod()->firstOrFail();
            $used = Application::query()
                ->where('company_period_id', $period->id)
                ->where('status', ApplicationStatus::SedangPkl->value)
                ->count();

            $quota = $period->effectiveQuota();
            $override = $overrideReason !== null && trim($overrideReason) !== '';

            if ($used >= $quota && ! $override) {
                throw ValidationException::withMessages([
                    'override_reason' => "Kuota perusahaan penuh ({$used}/{$quota}). Isi alasan penerimaan untuk melewati kuota.",
                ]);
            }

            $locked->forceFill([
                'status' => ApplicationStatus::SedangPkl,
                'start_date' => $start->toDateString(),
                'end_date' => $end->toDateString(),
                'accepted_at' => now(),
                'accepted_by' => $actor->id,
                'accept_override_reason' => $override ? trim((string) $overrideReason) : null,
            ])->save();

            ApplicationHistory::create([
                'application_id' => $locked->id,
                'actor_user_id' => $actor->id,
                'actor_role' => (string) session('active_role'),
                'action' => 'accepted',
                'status_from' => ApplicationStatus::MenungguBalasanPerusahaan,
                'status_to' => ApplicationStatus::SedangPkl,
                'metadata' => $override ? ['accept_override_reason' => trim((string) $overrideReason)] : null,
            ]);

            $this->audit->log(
                action: 'application.accepted',
                subjectType: Application::class,
                subjectId: $locked->id,
                old: ['status' => ApplicationStatus::MenungguBalasanPerusahaan->value],
                new: [
                    'status' => ApplicationStatus::SedangPkl->value,
                    'start_date' => $start->toDateString(),
                    'end_date' => $end->toDateString(),
                    'override_reason' => $override ? trim((string) $overrideReason) : null,
                ],
                reason: $override ? trim((string) $overrideReason) : null,
            );

            $this->notify->dispatch(
                'application.company_response',
                $locked,
                ['student' => $this->recipients->student($locked)],
                [
                    'title' => 'Pengajuan diterima',
                    'body' => 'Perusahaan menerima kamu. PKL dimulai setelah guru pembimbing ditetapkan.',
                    'url' => route('applications.show', $locked->id),
                ],
            );

            return $locked;
        }, 3);
    }
}
