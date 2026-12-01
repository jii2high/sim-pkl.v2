<?php

namespace App\Http\Resources\Company;

use App\Models\Company;
use App\Models\CompanyPeriod;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * One company search result for the application form. `company_period_id` is
 * the row the student submits, so the period is fixed by the server rather
 * than guessed from the company id.
 *
 * @mixin Company
 */
class CompanyOptionResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        /** @var CompanyPeriod|null $period */
        $period = $this->periods->first();

        return [
            'id' => $this->id,
            'name' => $this->name,
            'address' => $this->address,
            'company_period_id' => $period?->id,
            'remaining_quota' => $period === null
                ? 0
                : max(0, $period->effectiveQuota() - $period->filledSeats()),
        ];
    }
}
