<?php

namespace App\Http\Resources\Assessment;

use App\Models\AssessmentItem;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin AssessmentItem
 */
class AssessmentItemResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'sort_order' => $this->sort_order,
            'label' => $this->label,
            'description' => $this->description,
        ];
    }
}
