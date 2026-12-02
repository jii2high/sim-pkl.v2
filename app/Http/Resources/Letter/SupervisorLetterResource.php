<?php

namespace App\Http\Resources\Letter;

use App\Models\Letter;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Supervisor or visitation letter in a Kaprog/teacher list (M5.2, M5.4).
 *
 * @mixin Letter
 */
class SupervisorLetterResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $active = $this->status->value === 'berlaku'
            && ($this->valid_until === null || now()->lte($this->valid_until));

        $remainingDays = $this->valid_until === null
            ? null
            : max(0, (int) now()->startOfDay()->diffInDays($this->valid_until->copy()->startOfDay(), false));

        return [
            'id' => $this->id,
            'type' => $this->letter_type->value,
            'number' => $this->letter_number,
            'status' => $this->status->value,
            'company_period_id' => $this->company_period_id,
            'company' => $this->companyPeriod === null ? null : [
                'id' => $this->companyPeriod->company->id,
                'name' => $this->companyPeriod->company->name,
            ],
            'supervisor' => $this->supervisorUser === null ? null : [
                'id' => $this->supervisorUser->id,
                'name' => $this->supervisorUser->name,
            ],
            'issued_at' => $this->issued_at->toIso8601String(),
            'valid_from' => $this->valid_from?->toIso8601String(),
            'valid_until' => $this->valid_until?->toIso8601String(),
            'is_active' => $active,
            'remaining_days' => $remainingDays,
            'download_url' => route('letters.download', $this->id),
            'members' => $this->items->map(fn ($item): array => [
                'name' => $item->application->student->user->name,
                'nis' => $item->application->student->nis,
                'classroom' => $item->application->classroom->name,
            ])->values()->all(),
        ];
    }
}
