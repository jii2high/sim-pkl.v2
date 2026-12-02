<?php

namespace App\Services\Report;

use App\Models\Report;
use App\Models\ReportApproval;
use Illuminate\Support\Carbon;

/**
 * The five signature rows shared by the lembar pengesahan PDF and the public
 * verification page (AC-30): each signer with the version they signed. A
 * fallback step reports `method = fallback`.
 */
final class SignatureRows
{
    /** @var array<int, string> */
    private const LABELS = [
        1 => 'Guru Pembimbing',
        2 => 'Kepala Program Keahlian',
        3 => 'Pembimbing Industri',
        4 => 'Kepala Industri',
        5 => 'Kepala Sekolah',
    ];

    /**
     * @return list<array{step_no: int, label: string, name: string|null, version_no: int|null, signed_at: Carbon|null, method: string|null, status: string}>
     */
    public function for(Report $report): array
    {
        return array_values(
            $report->approvals
                ->sortBy(fn (ReportApproval $approval): int => $approval->step_no->value)
                ->map(function (ReportApproval $approval): array {
                    $name = $approval->signerUser?->name;

                    return [
                        'step_no' => $approval->step_no->value,
                        'label' => self::LABELS[$approval->step_no->value],
                        'name' => $name ?? $approval->signerExternalPerson?->full_name,
                        'version_no' => $approval->signedVersion?->version_no,
                        'signed_at' => $approval->signed_at,
                        'method' => $approval->method,
                        'status' => $approval->status,
                    ];
                })
                ->all(),
        );
    }
}
