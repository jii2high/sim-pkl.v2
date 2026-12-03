<?php

namespace App\Actions\Defense;

use App\Actions\External\IssueLink;
use App\Enums\DefenseStatus;
use App\Enums\ExternalLinkKind;
use App\Models\AssessmentSubmission;
use App\Models\DefenseSchedule;
use App\Models\ExternalPerson;
use App\Models\User;
use App\Services\Support\AuditLogger;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * BR-37, AC-36: unlock a defense score with a mandatory reason and reissue the
 * examiner link. The old value keeps counting until the examiner submits again.
 */
final class UnlockDefenseScore
{
    public function __construct(
        private readonly IssueLink $issue,
        private readonly AuditLogger $audit,
    ) {}

    public function handle(AssessmentSubmission $submission, User $actor, string $reason): AssessmentSubmission
    {
        $reason = trim($reason);

        if (mb_strlen($reason) < 10) {
            throw ValidationException::withMessages([
                'unlock_reason' => 'Alasan buka kunci minimal 10 karakter.',
            ]);
        }

        return DB::transaction(function () use ($submission, $actor, $reason): AssessmentSubmission {
            $locked = AssessmentSubmission::query()->lockForUpdate()->findOrFail($submission->id);

            if ($locked->locked_at === null) {
                throw ValidationException::withMessages([
                    'unlock_reason' => 'Nilai ini belum terkunci.',
                ]);
            }

            $locked->fill([
                'locked_at' => null,
                'unlocked_at' => now(),
                'unlocked_by' => $actor->id,
                'unlock_reason' => $reason,
            ])->save();

            $schedule = DefenseSchedule::query()->lockForUpdate()->find($locked->defense_schedule_id);

            if ($schedule instanceof DefenseSchedule) {
                $schedule->fill(['status' => DefenseStatus::Scheduled->value])->save();

                $examiner = $schedule->examinerExternalPerson()->first();

                if ($examiner instanceof ExternalPerson) {
                    $this->issue->handle(
                        ExternalLinkKind::Defense,
                        $examiner,
                        $actor,
                        reason: 'Buka kunci nilai sidang',
                    );
                }
            }

            $this->audit->log(
                action: 'assessment.lock_opened',
                subjectType: AssessmentSubmission::class,
                subjectId: $locked->id,
                old: ['locked_at' => now()->toIso8601String()],
                new: ['unlock_reason' => $reason],
                reason: $reason,
            );

            return $locked;
        }, 3);
    }
}
