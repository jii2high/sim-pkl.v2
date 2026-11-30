<?php

namespace App\Models;

use Database\Factories\CompanyFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $name
 * @property string|null $address
 * @property string|null $email
 * @property string|null $email_normalized
 * @property string|null $website
 * @property string|null $website_normalized
 * @property string|null $phone
 * @property string|null $phone_normalized
 * @property string|null $contact_name
 * @property string|null $contact_phone
 * @property string|null $notes
 * @property bool $is_active
 * @property int|null $merged_into_company_id
 * @property Carbon|null $merged_at
 * @property int|null $merged_by
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['name', 'address', 'email', 'email_normalized', 'website', 'website_normalized', 'phone', 'phone_normalized', 'contact_name', 'contact_phone', 'notes', 'is_active', 'merged_into_company_id', 'merged_at', 'merged_by'])]
class Company extends Model
{
    /** @use HasFactory<CompanyFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'merged_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Company, $this>
     */
    public function mergedIntoCompany(): BelongsTo
    {
        return $this->belongsTo(Company::class, 'merged_into_company_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function mergedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'merged_by');
    }

    /**
     * @return HasMany<CompanyContact, $this>
     */
    public function contacts(): HasMany
    {
        return $this->hasMany(CompanyContact::class);
    }

    /**
     * @return HasMany<CompanyPeriod, $this>
     */
    public function periods(): HasMany
    {
        return $this->hasMany(CompanyPeriod::class);
    }
}
