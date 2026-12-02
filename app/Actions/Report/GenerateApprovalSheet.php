<?php

namespace App\Actions\Report;

use App\Enums\FileCategory;
use App\Enums\ReportStatus;
use App\Models\File;
use App\Models\Report;
use App\Services\Documents\LetterPdfWriter;
use App\Services\Documents\LetterRenderer;
use App\Services\Documents\QrGenerator;
use App\Services\Report\SignatureRows;
use App\Services\Support\AuditLogger;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * BR-27, AC-30: the lembar pengesahan is built on first download and stored.
 * It lists the version each signer signed and carries a QR whose public token
 * points at the report verification page for the final version. Repeated
 * downloads reuse the stored file.
 */
final class GenerateApprovalSheet
{
    public function __construct(
        private readonly LetterRenderer $renderer,
        private readonly LetterPdfWriter $pdfs,
        private readonly QrGenerator $qr,
        private readonly SignatureRows $signatures,
        private readonly AuditLogger $audit,
    ) {}

    public function handle(Report $report): File
    {
        return DB::transaction(function () use ($report): File {
            $actor = Auth::user();
            abort_if($actor === null, 403);

            $locked = Report::query()
                ->with([
                    'application.student.user',
                    'application.companyPeriod.company',
                    'application.major',
                    'versions.file',
                    'approvals.signerUser',
                    'approvals.signerExternalPerson',
                    'approvals.signedVersion',
                ])
                ->lockForUpdate()
                ->findOrFail($report->id);

            if ($locked->approval_sheet_file_id !== null) {
                $existing = File::query()->find($locked->approval_sheet_file_id);

                if ($existing instanceof File) {
                    return $existing;
                }
            }

            if ($locked->status !== ReportStatus::Legit) {
                abort(409, 'Lembar pengesahan tersedia setelah seluruh tanda tangan selesai.');
            }

            $token = Str::random(48);
            $url = url('/verifikasi-laporan/'.$token);

            $pdf = $this->renderer->render('letters.lembar-pengesahan', [
                'report' => $locked,
                'signatures' => $this->signatures->for($locked),
                'verificationUrl' => $url,
                'qrDataUri' => $this->qr->dataUri($url),
            ]);

            $file = $this->pdfs->write($pdf, $actor, FileCategory::LembarPengesahan);

            $locked->forceFill([
                'approval_sheet_file_id' => $file->id,
                'public_token_hash' => hash('sha256', $token),
            ])->save();

            $this->audit->log(
                action: 'report.approval_sheet_generated',
                subjectType: Report::class,
                subjectId: $locked->id,
            );

            return $file;
        }, 3);
    }
}
