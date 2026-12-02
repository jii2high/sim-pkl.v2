<?php

namespace App\Models;

use App\Enums\ExternalLinkKind;
use Database\Factories\ExternalAccessLinkFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property ExternalLinkKind $purpose
 * @property int $external_person_id
 * @property int|null $company_period_id
 * @property int|null $major_id
 * @property string $token_hash
 * @property Carbon $expires_at
 * @property Carbon|null $revoked_at
 * @property int|null $revoked_by
 * @property string|null $revoke_reason
 * @property string|null $active_key
 * @property int $created_by
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['purpose', 'external_person_id', 'company_period_id', 'major_id', 'token_hash', 'expires_at', 'revoked_at', 'revoked_by', 'revoke_reason', 'created_by'])]
class ExternalAccessLink extends Model
{
    /** @use HasFactory<ExternalAccessLinkFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'purpose' => ExternalLinkKind::class,
            'expires_at' => 'datetime',
            'revoked_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<ExternalPerson, $this>
     */
    public function externalPerson(): BelongsTo
    {
        return $this->belongsTo(ExternalPerson::class);
    }

    /**
     * Not revoked and not yet expired (BR-49). Evaluated on read so revoking a
     * link closes an active external session on its next request (M6.3-1).
     */
    public function isUsable(): bool
    {
        return $this->revoked_at === null && $this->expires_at->isFuture();
    }

    /**
     * @return BelongsTo<CompanyPeriod, $this>
     */
    public function companyPeriod(): BelongsTo
    {
        return $this->belongsTo(CompanyPeriod::class);
    }

    /**
     * @return BelongsTo<Major, $this>
     */
    public function major(): BelongsTo
    {
        return $this->belongsTo(Major::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function revokedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'revoked_by');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * @return HasMany<ExternalAccessChallenge, $this>
     */
    public function challenges(): HasMany
    {
        return $this->hasMany(ExternalAccessChallenge::class, 'link_id');
    }
}
