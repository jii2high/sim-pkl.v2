<?php

namespace App\Services\Files;

use App\Enums\FileCategory;
use App\Models\File;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

/**
 * Stores an upload on a private disk and records it in `files` (TRD §11.3).
 * The path is `{category}/{yyyy}/{mm}/{uuid}.{ext}`; the SHA-256 is computed
 * from the uploaded bytes before the record is written.
 */
final class FileStore
{
    public function __construct(private readonly FileValidator $validator) {}

    /**
     * @throws ValidationException
     */
    public function store(UploadedFile $file, FileCategory $category, User $uploader): File
    {
        $validated = $this->validator->validate($file, $category);
        $realPath = $file->getRealPath();

        if ($realPath === false) {
            throw new \RuntimeException('Berkas unggahan tidak dapat dibaca.');
        }

        $disk = (string) config('filesystems.default');
        $uuid = (string) Str::uuid();
        $now = CarbonImmutable::now('Asia/Jakarta');
        $path = sprintf(
            '%s/%s/%s/%s.%s',
            $category->value,
            $now->format('Y'),
            $now->format('m'),
            $uuid,
            $validated['extension'],
        );

        $sha256 = (string) hash_file('sha256', $realPath);
        $storage = Storage::disk($disk);
        $stream = fopen($realPath, 'rb');

        if ($stream === false) {
            throw new \RuntimeException('Berkas unggahan tidak dapat dibaca.');
        }

        try {
            $storage->put($path, $stream);
        } finally {
            if (is_resource($stream)) {
                fclose($stream);
            }
        }

        try {
            return File::create([
                'uuid' => $uuid,
                'disk' => $disk,
                'path' => $path,
                'original_name' => $file->getClientOriginalName(),
                'mime_type' => $validated['mime_type'],
                'extension' => $validated['extension'],
                'size_bytes' => $validated['size_bytes'],
                'sha256' => $sha256,
                'category' => $category,
                'uploaded_by' => $uploader->id,
            ]);
        } catch (Throwable $exception) {
            $storage->delete($path);

            throw $exception;
        }
    }
}
