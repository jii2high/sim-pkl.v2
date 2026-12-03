<?php

namespace App\Http\Resources\Assessment;

use App\Models\AssessmentSection;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin AssessmentSection
 */
class AssessmentSectionResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'sort_order' => $this->sort_order,
            'title' => $this->title,
            'description' => $this->description,
            'items' => AssessmentItemResource::collection(
                $this->items->sortBy('sort_order')->values(),
            ),
        ];
    }
}
