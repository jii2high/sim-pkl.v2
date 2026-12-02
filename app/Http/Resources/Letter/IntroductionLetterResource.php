<?php

namespace App\Http\Resources\Letter;

use App\Models\Letter;
use App\Models\LetterItem;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * An issued introduction letter in the Hubin list and Dokumen Saya.
 *
 * @mixin Letter
 */
class IntroductionLetterResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $group = $this->introductionGroups->first();

        return [
            'id' => $this->id,
            'number' => $this->letter_number,
            'status' => $this->status->value,
            'issued_at' => $this->issued_at->toIso8601String(),
            'company' => $this->companyPeriod?->company?->name,
            'group_id' => $group?->id,
            'replaced_by' => $this->replacedByLetter?->letter_number,
            'download_url' => route('letters.download', ['letter' => $this->id]),
            'members' => $this->items
                ->map(fn (LetterItem $item): array => [
                    'id' => $item->application->id,
                    'name' => $item->application->student->user->name,
                    'nis' => $item->application->student->nis,
                ])
                ->values()
                ->all(),
        ];
    }
}
