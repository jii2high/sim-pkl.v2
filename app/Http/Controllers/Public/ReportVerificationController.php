<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Report;
use App\Services\Report\SignatureRows;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Public QR target for the lembar pengesahan (BR-27, AC-30, AC-81). Only the
 * version each signer signed leaves the server; an unknown token gets the same
 * neutral page with no data.
 */
class ReportVerificationController extends Controller
{
    public function __invoke(string $token, SignatureRows $signatures): Response
    {
        $report = Report::query()
            ->with([
                'application.student.user',
                'application.companyPeriod.company',
                'approvals.signerUser',
                'approvals.signerExternalPerson',
                'approvals.signedVersion',
            ])
            ->where('public_token_hash', hash('sha256', $token))
            ->first();

        if (! $report instanceof Report) {
            return Inertia::render('public/report-verification', [
                'result' => ['found' => false],
            ]);
        }

        $rows = $signatures->for($report);

        return Inertia::render('public/report-verification', [
            'result' => [
                'found' => true,
                'student' => $report->application->student->user->name,
                'company' => $report->application->companyPeriod->company->name,
                'legit_at' => $report->legit_at?->toIso8601String(),
                'final_version_no' => $rows[4]['version_no'] ?? null,
                'signatures' => array_map(
                    fn (array $row): array => [
                        'step_no' => $row['step_no'],
                        'label' => $row['label'],
                        'name' => $row['name'],
                        'version_no' => $row['version_no'],
                        'signed_at' => $row['signed_at']?->toIso8601String(),
                        'method' => $row['method'],
                    ],
                    $rows,
                ),
            ],
        ]);
    }
}
