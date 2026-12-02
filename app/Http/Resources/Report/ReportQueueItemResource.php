<?php

namespace App\Http\Resources\Report;

use App\Models\Report;
use App\Models\ReportApproval;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * One row in the internal signature queues (M6.2): who, which company, the
 * current step, and the pending or rejected note.
 *
 * @mixin Report
 */
class ReportQueueItemResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'student' => [
                'name' => $this->application->student->user->name,
                'nis' => $this->application->student->nis,
            ],
            'classroom' => $this->application->classroom->name,
            'major' => $this->application->major->name,
            'company' => $this->application->companyPeriod->company->name,
            'status' => $this->status->value,
            'current_step' => $this->current_step?->value,
            'version_no' => $this->versions->max('version_no'),
            'latest_note' => $this->latestNote(),
            'legit_at' => $this->legit_at?->toIso8601String(),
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
}
