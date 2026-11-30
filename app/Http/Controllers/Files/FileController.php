<?php

namespace App\Http\Controllers\Files;

use App\Models\File;
use App\Services\Files\FileStreamer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * The only way to read a stored file (TRD §11.3). The File Policy decides who
 * may see it; the streamer then sets inline/attachment and `nosniff`.
 */
class FileController
{
    public function __invoke(Request $request, File $file, FileStreamer $streamer): StreamedResponse
    {
        Gate::authorize('view', $file);

        return $streamer->stream($file);
    }
}
