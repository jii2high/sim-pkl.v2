<?php

namespace App\Actions\Settings;

use App\Enums\FileCategory;
use App\Models\File;
use App\Models\User;
use App\Services\Files\FileStore;
use App\Services\Settings\SettingsRepository;
use App\Services\Support\AuditLogger;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Stores the Kepala Sekolah signature scan and points
 * `settings.principal_scan_file_id` at it (BR-17). Older scans stay on disk and
 * in the audit trail. Publication is refused elsewhere (task 4.2) when the
 * pointer is empty.
 */
final class UploadPrincipalSignature
{
    public function __construct(
        private readonly FileStore $files,
        private readonly SettingsRepository $settings,
        private readonly AuditLogger $audit,
    ) {}

    /**
     * @throws ValidationException
     */
    public function handle(UploadedFile $upload, User $uploader): File
    {
        return DB::transaction(function () use ($upload, $uploader): File {
            $file = $this->files->store($upload, FileCategory::TtdKepsek, $uploader);
            $old = $this->settings->get('principal_scan_file_id');

            $this->settings->put('principal_scan_file_id', $file->id, $uploader->id);

            $this->audit->log(
                action: 'settings.principal_signature.upload',
                subjectType: File::class,
                subjectId: $file->id,
                old: ['file_id' => $old],
                new: ['file_id' => $file->id],
            );

            return $file;
        });
    }
}
