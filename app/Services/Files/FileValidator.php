<?php

namespace App\Services\Files;

use App\Enums\FileCategory;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;

/**
 * Server-side upload checks (TRD §11.3). The client `accept` attribute is only
 * a hint; the extension, the real MIME read by finfo, and the byte size are all
 * verified here before anything touches the disk.
 */
final class FileValidator
{
    /**
     * @return array{extension: string, mime_type: string, size_bytes: int}
     *
     * @throws ValidationException
     */
    public function validate(UploadedFile $file, FileCategory $category): array
    {
        $limits = config('uploads.categories.'.$category->value);

        if (! is_array($limits)) {
            throw ValidationException::withMessages([
                'file' => 'Kategori berkas tidak dikenal.',
            ]);
        }

        /** @var list<string> $extensions */
        $extensions = $limits['extensions'];
        $maxKb = (int) $limits['max_kb'];
        $extension = mb_strtolower($file->getClientOriginalExtension());
        $size = (int) $file->getSize();
        $mime = (string) $file->getMimeType();

        $errors = [];

        if (! in_array($extension, $extensions, true)) {
            $errors[] = 'Jenis berkas harus '.$this->listExtensions($extensions).'.';
        }

        if ($size > $maxKb * 1024) {
            $errors[] = 'Ukuran berkas maksimal '.$this->formatLimit($maxKb).'.';
        }

        /** @var list<string> $allowedMimes */
        $allowedMimes = (array) config('uploads.mimes.'.$extension, []);

        if ($allowedMimes === [] || ! in_array($mime, $allowedMimes, true)) {
            $errors[] = 'Isi berkas tidak sesuai dengan jenis berkasnya.';
        }

        // The final report must really be a PDF (BR-73, AC-68, KT-25).
        if ($category === FileCategory::Laporan && $extension === 'pdf' && ! $this->hasPdfSignature($file)) {
            $errors[] = 'Berkas laporan harus berupa PDF yang sah. Simpan atau ekspor dari Word sebagai PDF.';
        }

        if ($errors !== []) {
            throw ValidationException::withMessages(['file' => $errors]);
        }

        return [
            'extension' => $extension,
            'mime_type' => $mime,
            'size_bytes' => $size,
        ];
    }

    /**
     * @param  list<string>  $extensions
     */
    private function listExtensions(array $extensions): string
    {
        return mb_strtoupper(implode(', ', $extensions));
    }

    private function formatLimit(int $maxKb): string
    {
        return $maxKb >= 1024
            ? rtrim(rtrim(number_format($maxKb / 1024, 1, ',', '.'), '0'), ',').' MB'
            : $maxKb.' KB';
    }

    private function hasPdfSignature(UploadedFile $file): bool
    {
        $path = $file->getRealPath();

        if ($path === false) {
            return false;
        }

        $handle = fopen($path, 'rb');

        if ($handle === false) {
            return false;
        }

        $header = (string) fread($handle, 5);
        fclose($handle);

        return $header === '%PDF-';
    }
}
