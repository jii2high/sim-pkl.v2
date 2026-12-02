<?php

namespace App\Http\Controllers\Documents;

use App\Http\Controllers\Controller;
use App\Models\File;
use App\Models\Letter;
use App\Services\Files\FileStreamer;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Downloads an issued letter PDF through the app (TRD §11.3). The Policy
 * decides who may read it; the streamer sets the headers.
 */
class LetterDownloadController extends Controller
{
    public function __invoke(Letter $letter, FileStreamer $streamer): StreamedResponse
    {
        // 404, not 403: a student must not learn that another student's letter
        // exists (M4.3-1).
        abort_unless(Gate::allows('download', $letter), 404);

        $file = $letter->pdfFile;

        abort_unless($file instanceof File, 404);

        return $streamer->stream($file);
    }
}
