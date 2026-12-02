<?php

namespace App\Http\Controllers\External;

use App\Actions\External\ExternalSignerResolver;
use App\Enums\ApprovalStep;
use App\Http\Controllers\Controller;
use App\Models\ExternalAccessLink;
use App\Models\ExternalPerson;
use App\Models\File;
use App\Models\Report;
use App\Models\ReportVersion;
use App\Services\Files\FileStreamer;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * External preview of a report version (BR-70). Only the resolved signer of a
 * report — or someone who already signed it — may stream its file.
 */
class ReportFileController extends Controller
{
    public function __invoke(
        Request $request,
        string $uuid,
        ExternalSignerResolver $resolver,
        FileStreamer $streamer,
    ): StreamedResponse {
        $link = $request->attributes->get('external_link');

        abort_unless($link instanceof ExternalAccessLink, 404);

        $file = File::query()->where('uuid', $uuid)->firstOrFail();

        $version = ReportVersion::query()
            ->where('file_id', $file->id)
            ->with('report.application.companyPeriod')
            ->firstOrFail();

        abort_unless($this->isSigner($version->report, $link->externalPerson, $resolver), 404);

        return $streamer->stream($file);
    }

    private function isSigner(Report $report, ExternalPerson $person, ExternalSignerResolver $resolver): bool
    {
        if ($report->approvals()->where('signer_external_person_id', $person->id)->exists()) {
            return true;
        }

        foreach ([ApprovalStep::PembimbingIndustri, ApprovalStep::KepalaIndustri] as $step) {
            if ($resolver->forApplication($report->application, $step)?->id === $person->id) {
                return true;
            }
        }

        return false;
    }
}
