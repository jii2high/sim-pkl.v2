<?php

namespace App\Http\Resources\Application;

use App\Models\ApplicationHistory;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * One timeline row (BR-85): who acted, from which status, and the note the
 * student must be able to read again after revising (AC-20).
 *
 * @mixin ApplicationHistory
 */
class ApplicationHistoryResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'actor_name' => $this->actorUser?->name,
            'actor_role' => $this->actor_role,
            'action' => $this->action,
            'status_from' => $this->status_from?->value,
            'status_to' => $this->status_to?->value,
            'note' => $this->note,
            'created_at' => $this->created_at->toIso8601String(),
        ];
    }
}
