<?php

namespace App\Services\Documents;

use App\Enums\FileCategory;
use App\Models\File;
use App\Models\User;
use App\Services\Files\FileStore;
use Illuminate\Http\UploadedFile;
use RuntimeException;

/**
 * Turns rendered PDF bytes into a private `files` row (TRD §11.2–11.3).
 * `FileStore` only accepts an `UploadedFile`, so the bytes go through a
 * temporary file; the store itself is untouched.
 *
 * shortcut: FileStore::store() takes UploadedFile only; if PDF writes ever
 * dominate a profile, add storeContents() in task 1.5 and drop the temp file.
 */
final class LetterPdfWriter
{
    public function __construct(private readonly FileStore $files) {}

    /**
     * @throws RuntimeException
     */
    public function write(string $pdf, User $issuer, FileCategory $category = FileCategory::Surat): File
    {
        $temp = tempnam(sys_get_temp_dir(), 'surat-');

        if ($temp === false) {
            throw new RuntimeException('Berkas sementara PDF tidak dapat dibuat.');
        }

        $path = $temp.'.pdf';
        $written = file_put_contents($path, $pdf);

        if ($written === false || $written !== strlen($pdf)) {
            @unlink($path);
            @unlink($temp);

            throw new RuntimeException('PDF surat tidak dapat ditulis ke berkas sementara.');
        }

        try {
            return $this->files->store(
                new UploadedFile($path, 'surat.pdf', 'application/pdf', null, true),
                $category,
                $issuer,
            );
        } finally {
            @unlink($path);
            @unlink($temp);
        }
    }
}
