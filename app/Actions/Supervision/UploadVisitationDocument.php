<?php

namespace App\Actions\Supervision;

use App\Enums\FileCategory;
use App\Enums\LetterStatus;
use App\Enums\LetterType;
use App\Models\Letter;
use App\Models\LetterDocument;
use App\Services\Files\FileStore;
use App\Services\Support\AuditLogger;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Stores a visitation photo (BR-48, AC-43). Only the issuing teacher may upload,
 * and only while the letter is `berlaku` and not past `valid_until`. Expiry is
 * evaluated on read, never by a scheduler (M5.4-1).
 */
final class UploadVisitationDocument
{
    public function __construct(
        private readonly FileStore $files,
        private readonly AuditLogger $audit,
    ) {}

    public function handle(Letter $letter, UploadedFile $upload): LetterDocument
    {
        return DB::transaction(function () use ($letter, $upload): LetterDocument {
            $actor = Auth::user();
            abort_if($actor === null, 403);

            $locked = Letter::query()->lockForUpdate()->findOrFail($letter->id);

            if ($locked->letter_type !== LetterType::TugasVisitasi) {
                abort(409, 'Dokumen hanya dapat diunggah untuk surat tugas visitasi.');
            }

            if ($locked->supervisor_user_id !== $actor->id) {
                abort(404);
            }

            if ($locked->status !== LetterStatus::Berlaku) {
                throw ValidationException::withMessages([
                    'image' => 'Surat tugas visitasi sudah tidak berlaku.',
                ]);
            }

            if ($locked->valid_until !== null && now()->gt($locked->valid_until)) {
                throw ValidationException::withMessages([
                    'image' => 'Masa berlaku surat visitasi sudah berakhir. Minta Kaprog menerbitkan surat baru.',
                ]);
            }

            $file = $this->files->store($upload, FileCategory::DokumentasiVisitasi, $actor);

            $document = LetterDocument::create([
                'letter_id' => $locked->id,
                'file_id' => $file->id,
                'uploaded_by' => $actor->id,
            ]);

            $this->audit->log(
                action: 'letter.visit_document.uploaded',
                subjectType: LetterDocument::class,
                subjectId: $document->id,
                new: [
                    'letter_id' => $locked->id,
                    'file_id' => $file->id,
                ],
            );

            return $document;
        }, 3);
    }
}
