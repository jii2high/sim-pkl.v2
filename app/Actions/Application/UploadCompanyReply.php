<?php

namespace App\Actions\Application;

use App\Enums\ApplicationStatus;
use App\Enums\FileCategory;
use App\Models\Application;
use App\Models\ApplicationHistory;
use App\Services\Files\FileStore;
use App\Services\Notifications\ApplicationRecipients;
use App\Services\Notifications\NotifyEvent;
use App\Services\Support\AuditLogger;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * Stores the company reply (SuratBalasan) and tells Kaprog (AC-70). This is not
 * a status transition: it only works once the letter is marked delivered, and
 * otherwise answers 409 with the hint to mark delivery first.
 */
final class UploadCompanyReply
{
    public function __construct(
        private readonly FileStore $files,
        private readonly AuditLogger $audit,
        private readonly NotifyEvent $notify,
        private readonly ApplicationRecipients $recipients,
    ) {}

    public function handle(Application $application, UploadedFile $upload): Application
    {
        return DB::transaction(function () use ($application, $upload): Application {
            $actor = Auth::user();
            abort_if($actor === null, 403);

            $locked = Application::query()->lockForUpdate()->findOrFail($application->id);

            if ($locked->status !== ApplicationStatus::MenungguBalasanPerusahaan) {
                abort(409, 'Balasan hanya dapat diunggah setelah surat ditandai diserahkan.');
            }

            $file = $this->files->store($upload, FileCategory::SuratBalasan, $actor);

            $locked->forceFill([
                'company_reply_file_id' => $file->id,
                'company_reply_uploaded_at' => now(),
            ])->save();

            ApplicationHistory::create([
                'application_id' => $locked->id,
                'actor_user_id' => $actor->id,
                'actor_role' => (string) session('active_role'),
                'action' => 'company_reply_uploaded',
                'metadata' => ['file_id' => $file->id],
            ]);

            $this->audit->log(
                action: 'application.company_reply_uploaded',
                subjectType: Application::class,
                subjectId: $locked->id,
                new: ['file_id' => $file->id],
            );

            $this->notify->dispatch(
                'letter.reply_uploaded',
                $locked,
                ['major_head' => $this->recipients->majorHead($locked)],
                [
                    'title' => 'Surat balasan diunggah',
                    'body' => 'Siswa mengunggah surat balasan perusahaan; verifikasi dan terima pengajuan.',
                    'url' => route('applications.index', ['application' => $locked->id]),
                ],
            );

            return $locked;
        }, 3);
    }
}
