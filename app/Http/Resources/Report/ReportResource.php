<?php

namespace App\Http\Resources\Report;

use App\Enums\ReportStatus;
use App\Models\Report;
use App\Models\ReportApproval;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * The state of the 5-TTD chain for the report screen (M6.1): status, current
 * step, versions, and one row per signature step with its signer and version.
 *
 * @mixin Report
 */
class ReportResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'status' => $this->status->value,
            'current_step' => $this->current_step?->value,
            'final_part_marked_at' => $this->final_part_marked_at?->toIso8601String(),
            'legit_at' => $this->legit_at?->toIso8601String(),
            'latest_note' => $this->latestNote(),
            'approval_sheet_url' => $this->status === ReportStatus::Legit
                ? route('report.approval-sheet', ['report' => $this->id])
                : null,
            'versions' => ReportVersionResource::collection($this->versions),
            'approvals' => $this->approvalRows(),
        ];
    }

    private function latestNote(): ?string
    {
        return $this->approvals
            ->where('status', 'rejected')
            ->sortByDesc(fn (ReportApproval $approval): int => $approval->step_no->value)
            ->first()
            ?->latest_note;
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function approvalRows(): array
    {
        return array_values(
            $this->approvals
                ->sortBy(fn (ReportApproval $approval): int => $approval->step_no->value)
                ->map(function (ReportApproval $approval): array {
                    $signer = $approval->signerUser?->name;

                    return [
                        'step_no' => $approval->step_no->value,
                        'status' => $approval->status,
                        'method' => $approval->method,
                        'signed_at' => $approval->signed_at?->toIso8601String(),
                        'signer' => $signer ?? $approval->signerExternalPerson?->full_name,
                        'signed_version_no' => $approval->signedVersion?->version_no,
                        'note' => $approval->latest_note,
                    ];
                })
                ->all(),
        );
    }
}
