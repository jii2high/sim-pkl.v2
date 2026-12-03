<?php

namespace App\Http\Controllers\External;

use App\Enums\ExternalLinkKind;
use App\Http\Controllers\Controller;
use App\Models\DefenseSchedule;
use App\Models\ExternalAccessLink;
use App\Models\File;
use App\Models\ReportVersion;
use App\Services\Files\FileStreamer;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * BR-35: read-only report access for the assigned examiner only. A separate
 * controller keeps the M6 signer file rule untouched.
 */
class DefenseReportFileController extends Controller
{
    public function __invoke(Request $request, string $uuid, FileStreamer $streamer): StreamedResponse
    {
        $link = $request->attributes->get('external_link');

        abort_unless(
            $link instanceof ExternalAccessLink && $link->purpose === ExternalLinkKind::Defense,
            404,
        );

        $file = File::query()->where('uuid', $uuid)->firstOrFail();

        $version = ReportVersion::query()
            ->where('file_id', $file->id)
            ->with('report')
            ->firstOrFail();

        abort_unless(
            DefenseSchedule::query()
                ->where('application_id', $version->report->application_id)
                ->where('examiner_external_person_id', $link->external_person_id)
                ->exists(),
            404,
        );

        return $streamer->stream($file);
    }
}
