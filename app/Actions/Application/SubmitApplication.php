<?php

namespace App\Actions\Application;

use App\Enums\ApplicationStatus;
use App\Models\AcademicYear;
use App\Models\Application;
use App\Models\ApplicationHistory;
use App\Models\Classroom;
use App\Models\CompanyPeriod;
use App\Models\Student;
use App\Models\StudentEnrollment;
use App\Services\Notifications\ApplicationRecipients;
use App\Services\Notifications\NotifyEvent;
use App\Services\Support\AuditLogger;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Draft → menunggu_verifikasi_kaprog (PRD §5). The student's row and the
 * current period are locked so two concurrent submits cannot both pass the
 * BR-01 guard (TRD §9.3). A second active application answers 409 without a
 * notification.
 */
final class SubmitApplication
{
    public function __construct(
        private readonly AuditLogger $audit,
        private readonly NotifyEvent $notify,
        private readonly ApplicationRecipients $recipients,
    ) {}

    public function handle(int $companyPeriodId): Application
    {
        return DB::transaction(function () use ($companyPeriodId): Application {
            $actor = Auth::user();
            abort_if($actor === null, 403);

            $student = Student::query()
                ->where('user_id', $actor->id)
                ->lockForUpdate()
                ->first();

            if ($student === null) {
                throw ValidationException::withMessages([
                    'company_period_id' => 'Data siswa untuk akun ini tidak ditemukan.',
                ]);
            }

            $year = AcademicYear::query()
                ->where('is_current', true)
                ->lockForUpdate()
                ->first();

            if ($year === null) {
                throw ValidationException::withMessages([
                    'company_period_id' => 'Tahun ajaran aktif belum ditetapkan.',
                ]);
            }

            if ($year->is_locked) {
                throw ValidationException::withMessages([
                    'company_period_id' => 'Periode PKL sedang dikunci. Pengajuan baru tidak dapat dikirim.',
                ]);
            }

            $enrollment = StudentEnrollment::query()
                ->where('student_id', $student->id)
                ->where('academic_year_id', $year->id)
                ->where('status', 'active')
                ->whereNull('ended_at')
                ->latest('id')
                ->first();

            if ($enrollment === null) {
                throw ValidationException::withMessages([
                    'company_period_id' => 'Kamu belum terdaftar pada kelas tahun ajaran berjalan.',
                ]);
            }

            $period = CompanyPeriod::query()->find($companyPeriodId);

            if ($period === null || $period->academic_year_id !== $year->id) {
                throw ValidationException::withMessages([
                    'company_period_id' => 'Perusahaan tidak tersedia pada periode ini.',
                ]);
            }

            if (! $period->is_active) {
                throw ValidationException::withMessages([
                    'company_period_id' => 'Perusahaan tidak menerima pengajuan pada periode ini.',
                ]);
            }

            $active = Application::query()
                ->where('student_id', $student->id)
                ->where('academic_year_id', $year->id)
                ->whereNotIn('status', ApplicationStatus::inactiveValues())
                ->lockForUpdate()
                ->first();

            if ($active !== null && $active->status !== ApplicationStatus::Draft) {
                abort(409, 'Kamu sudah punya pengajuan aktif pada periode ini.');
            }

            $classroom = Classroom::query()->findOrFail($enrollment->classroom_id);

            $application = $active ?? new Application;
            $application->fill([
                'student_id' => $student->id,
                'student_enrollment_id' => $enrollment->id,
                'academic_year_id' => $year->id,
                'major_id' => $classroom->major_id,
                'classroom_id' => $classroom->id,
                'company_period_id' => $period->id,
                'status' => ApplicationStatus::Draft,
            ])->save();

            $application->fill([
                'status' => ApplicationStatus::MenungguVerifikasiKaprog,
                'submitted_at' => now(),
            ])->save();

            ApplicationHistory::create([
                'application_id' => $application->id,
                'actor_user_id' => $actor->id,
                'actor_role' => (string) session('active_role'),
                'action' => 'submitted',
                'status_from' => ApplicationStatus::Draft,
                'status_to' => ApplicationStatus::MenungguVerifikasiKaprog,
            ]);

            $this->audit->log(
                action: 'application.submitted',
                subjectType: Application::class,
                subjectId: $application->id,
                old: ['status' => ApplicationStatus::Draft->value],
                new: ['status' => ApplicationStatus::MenungguVerifikasiKaprog->value],
            );

            $this->notify->dispatch(
                'application.submitted',
                $application,
                ['major_head' => $this->recipients->majorHead($application)],
                [
                    'title' => 'Pengajuan baru menunggu verifikasi',
                    'body' => 'Ada pengajuan PKL baru dari siswa bimbinganmu.',
                    'url' => route('applications.index', ['application' => $application->id]),
                ],
            );

            return $application;
        }, 3);
    }
}
