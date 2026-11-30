<?php

namespace App\Http\Resources\Account;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Staff identity and rank; roles are the account roles K3 allows.
 *
 * @mixin User
 */
class StaffAccountResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'is_active' => $this->is_active,
            'has_password' => filled($this->password),
            'nip' => $this->staffProfile?->nip,
            'rank_title' => $this->staffProfile?->rank_title,
            'roles' => $this->getRoleNames()->all(),
        ];
    }
}
