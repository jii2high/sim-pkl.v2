<?php

namespace App\Models;

use Database\Factories\ExternalAccessChallengeFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $link_id
 * @property string $code_hash
 * @property int $attempts
 * @property Carbon $expires_at
 * @property Carbon|null $consumed_at
 * @property Carbon $created_at
 */
#[Fillable(['link_id', 'code_hash', 'attempts', 'expires_at', 'consumed_at'])]
class ExternalAccessChallenge extends Model
{
    /** @use HasFactory<ExternalAccessChallengeFactory> */
    use HasFactory;

    public const UPDATED_AT = null;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'attempts' => 'integer',
            'expires_at' => 'datetime',
            'consumed_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<ExternalAccessLink, $this>
     */
    public function link(): BelongsTo
    {
        return $this->belongsTo(ExternalAccessLink::class, 'link_id');
    }
}
