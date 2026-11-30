<?php

namespace App\Services\Files;

use App\Models\File;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\HeaderUtils;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Streams a stored file through the app (TRD §11.3). There is no public URL:
 * the caller must pass a Policy check first. PDFs and images open inline;
 * everything else downloads as an attachment. `nosniff` stops the browser from
 * guessing a different content type.
 */
final class FileStreamer
{
    private const INLINE_EXTENSIONS = ['pdf', 'png', 'jpg', 'jpeg'];

    public function stream(File $file): StreamedResponse
    {
        $storage = Storage::disk($file->disk);

        abort_unless($storage->exists($file->path), 404);

        $inline = in_array($file->extension, self::INLINE_EXTENSIONS, true);
        $disposition = $inline
            ? HeaderUtils::DISPOSITION_INLINE
            : HeaderUtils::DISPOSITION_ATTACHMENT;

        $fallback = preg_replace('/[^\x20-\x7E]/', '_', $file->original_name) ?: 'berkas';

        $headers = [
            'Content-Type' => $file->mime_type,
            'Content-Length' => (string) $file->size_bytes,
            'Content-Disposition' => HeaderUtils::makeDisposition($disposition, $file->original_name, $fallback),
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store, max-age=0',
        ];

        return response()->stream(function () use ($storage, $file): void {
            $stream = $storage->readStream($file->path);

            if (is_resource($stream)) {
                fpassthru($stream);
                fclose($stream);
            }
        }, 200, $headers);
    }
}
