<?php

namespace App\Actions\Assessment;

use App\Enums\ApplicationStatus;
use App\Models\Application;
use App\Models\FinalGrade;
use App\Models\User;
use App\Services\Notifications\ApplicationRecipients;
use App\Services\Notifications\NotifyEvent;
use App\Services\Support\AuditLogger;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * BR-47, AC-46, M7.5-1: release the current finalized grade, per student or in
 * bulk for a major + period. Releasing is separate from finalising, so a
 * re-finalised grade must be released again; a withdrawn student is never
 * released.
 */
final class ReleaseGrades
{
    public function __construct(
        private readonly NotifyEvent $notify,
        private readonly ApplicationRecipients $recipients,
        private readonly AuditLogger $audit,
    ) {}

    public function forApplication(Application $application, User $actor): FinalGrade
    {
        return DB::transaction(function () use ($application, $actor): FinalGrade {
            $locked = Application::query()->lockForUpdate()->findOrFail($application->id);

            if ($locked->status === ApplicationStatus::Withdrawn) {
                throw ValidationException::withMessages([
                    'application' => 'Nilai siswa yang mundur tidak dapat dirilis.',
                ]);
            }

            $grade = FinalGrade::query()
                ->where('application_id', $locked->id)
                ->where('is_current', true)
                ->lockForUpdate()
                ->first();

            if (! $grade instanceof FinalGrade) {
                throw ValidationException::withMessages([
                    'application' => 'Nilai akhir belum difinalkan.',
                ]);
            }

            $this->release($grade, $locked, $actor);

            return $grade;
        }, 3);
    }

    /**
     * @return array{released: int, skipped: int}
     */
    public function forScope(int $majorId, int $academicYearId, User $actor): array
    {
        return DB::transaction(function () use ($majorId, $academicYearId, $actor): array {
            $grades = FinalGrade::query()
                ->where('is_current', true)
                ->whereNull('released_at')
                ->whereHas('application', fn ($query) => $query
                    ->where('major_id', $majorId)
                    ->where('academic_year_id', $academicYearId))
                ->with('application')
                ->lockForUpdate()
                ->get();

            $released = 0;
            $skipped = 0;

            foreach ($grades as $grade) {
                $application = $grade->application;

                if ($application->status === ApplicationStatus::Withdrawn) {
                    $skipped++;

                    continue;
                }

                $this->release($grade, $application, $actor);
                $released++;
            }

            return ['released' => $released, 'skipped' => $skipped];
        }, 3);
    }

    private function release(FinalGrade $grade, Application $application, User $actor): void
    {
        $grade->fill([
            'released_by' => $actor->id,
            'released_at' => now(),
        ])->save();

        $this->notify->dispatch(
            'final_grade.released',
            $grade,
            ['student' => $this->recipients->student($application)],
            [
                'title' => 'Nilai akhir dirilis',
                'body' => 'Nilai akhir PKL Anda sudah dapat dilihat.',
                'url' => route('grades.index'),
            ],
        );

        $this->audit->log(
            action: 'final_grade.released',
            subjectType: FinalGrade::class,
            subjectId: $grade->id,
            new: ['application_id' => $application->id, 'final_score' => $grade->final_score],
        );
    }
}
