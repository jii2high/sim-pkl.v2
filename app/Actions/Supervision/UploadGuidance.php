<?php

namespace App\Actions\Supervision;

use App\Enums\ApplicationStatus;
use App\Enums\FileCategory;
use App\Models\Application;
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
 * Student uploads a guidance document (BR-20, AC-03). Only a `sedang_pkl`
 * application may upload, even when the request is sent directly. The entry is
 * bound to the current active assignment so later feedback and history follow
 * the right teacher.
 */
final class UploadGuidance
{
    public function __construct(
        private readonly FileStore $files,
        private readonly AuditLogger $audit,
        private readonly NotifyEvent $notify,
        private readonly ApplicationRecipients $recipients,
    ) {}

    public function handle(Application $application, UploadedFile $upload, ?string $note): GuidanceEntry
    {
        return DB::transaction(function () use ($application, $upload, $note): GuidanceEntry {
            $actor = Auth::user();
            abort_if($actor === null, 403);

            $locked = Application::query()->lockForUpdate()->findOrFail($application->id);

            if ($locked->status !== ApplicationStatus::SedangPkl) {
                abort(422, 'Bimbingan hanya untuk siswa sedang PKL.');
            }

            $assignment = SupervisorAssignment::query()
                ->where('application_id', $locked->id)
                ->whereNull('ended_at')
                ->latest('id')
                ->first();

            $file = $this->files->store($upload, FileCategory::Bimbingan, $actor);

            $entry = GuidanceEntry::create([
                'application_id' => $locked->id,
                'supervisor_assignment_id' => $assignment?->id,
                'student_file_id' => $file->id,
                'student_note' => $note,
                'uploaded_at' => now(),
            ]);

            $this->audit->log(
                action: 'guidance.uploaded',
                subjectType: GuidanceEntry::class,
                subjectId: $entry->id,
                new: [
                    'application_id' => $locked->id,
                    'file_id' => $file->id,
                ],
            );

            $this->notify->dispatch(
                'guidance.uploaded',
                $entry,
                ['supervisor' => $this->recipients->supervisor($locked)],
                [
                    'title' => 'Bimbingan baru',
                    'body' => 'Siswa mengunggah bimbingan baru untuk ditanggapi.',
                    'url' => route('guidance.index'),
                ],
            );

            return $entry;
        }, 3);
    }
}
