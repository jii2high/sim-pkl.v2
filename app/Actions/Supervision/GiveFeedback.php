<?php

namespace App\Actions\Supervision;

use App\Enums\FileCategory;
use App\Models\GuidanceEntry;
use App\Models\SupervisorAssignment;
use App\Services\Files\FileStore;
use App\Services\Notifications\ApplicationRecipients;
use App\Services\Notifications\NotifyEvent;
use App\Services\Support\AuditLogger;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * The active supervisor replies to a guidance entry (BR-21). The reply may be
 * text, a feedback file, or both; `replied_at` is what the 4-interaction count
 * reads. A non-supervisor cannot reply even by guessing the entry id.
 */
final class GiveFeedback
{
    public function __construct(
        private readonly FileStore $files,
        private readonly AuditLogger $audit,
        private readonly NotifyEvent $notify,
        private readonly ApplicationRecipients $recipients,
    ) {}

    public function handle(GuidanceEntry $entry, ?string $feedback, ?UploadedFile $upload): GuidanceEntry
    {
        return DB::transaction(function () use ($entry, $feedback, $upload): GuidanceEntry {
            $actor = Auth::user();
            abort_if($actor === null, 403);

            $locked = GuidanceEntry::query()->lockForUpdate()->findOrFail($entry->id);

            $isActiveSupervisor = SupervisorAssignment::query()
                ->where('application_id', $locked->application_id)
                ->where('teacher_user_id', $actor->id)
                ->whereNull('ended_at')
                ->exists();

            abort_unless($isActiveSupervisor, 403, 'Hanya guru pembimbing aktif yang dapat memberi umpan balik.');

            if ($locked->archived_at !== null) {
                abort(422, 'Bimbingan ini sudah diarsipkan.');
            }

            $feedbackFileId = $locked->feedback_file_id;

            if ($upload instanceof UploadedFile) {
                $feedbackFileId = $this->files->store($upload, FileCategory::UmpanBalik, $actor)->id;
            }

            $locked->forceFill([
                'feedback_file_id' => $feedbackFileId,
                'teacher_feedback' => $feedback,
                'teacher_user_id' => $actor->id,
                'replied_at' => now(),
            ])->save();

            $this->audit->log(
                action: 'guidance.feedback',
                subjectType: GuidanceEntry::class,
                subjectId: $locked->id,
                new: [
                    'application_id' => $locked->application_id,
                    'feedback_file_id' => $feedbackFileId,
                ],
            );

            $this->notify->dispatch(
                'guidance.uploaded',
                $locked,
                ['student' => $this->recipients->student($locked->application)],
                [
                    'title' => 'Umpan balik bimbingan',
                    'body' => 'Guru pembimbing menanggapi bimbingan kamu.',
                    'url' => route('guidance.index'),
                ],
            );

            return $locked;
        }, 3);
    }
}
