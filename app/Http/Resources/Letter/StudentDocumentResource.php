<?php

namespace App\Http\Resources\Letter;

use App\Models\Letter;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * One document in Dokumen Saya. Deliberately omits the other students in the
 * group: a student only needs their own letter (BR-79).
 *
 * @mixin Letter
 */
class StudentDocumentResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'type' => $this->letter_type->value,
            'number' => $this->letter_number,
            'status' => $this->status->value,
            'issued_at' => $this->issued_at->toIso8601String(),
            'replaced_by' => $this->replacedByLetter?->letter_number,
            'download_url' => route('letters.download', ['letter' => $this->id]),
        ];
    }
}
