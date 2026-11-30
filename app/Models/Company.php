<?php

namespace App\Models;

use Database\Factories\CompanyFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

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
     * Keep the normalized columns in sync with the display columns (BR-54).
     * The unique keys live on the normalized values, so a casing or trailing
     * slash difference is caught by the database, not only the form.
     */
    protected static function booted(): void
    {
        static::saving(function (Company $company): void {
            $company->email = self::normalizeEmail($company->email);
            $company->email_normalized = $company->email;
            $company->website = self::nullableTrim($company->website);
            $company->website_normalized = self::normalizeWebsite($company->website);
            $company->phone = self::nullableTrim($company->phone);
            $company->phone_normalized = self::normalizePhone($company->phone);
        });
    }

    private static function nullableTrim(?string $value): ?string
    {
        $value = trim((string) $value);

        return $value === '' ? null : $value;
    }

    public static function normalizeEmail(?string $value): ?string
    {
        $value = self::nullableTrim($value);

        return $value === null ? null : Str::lower($value);
    }

    public static function normalizeWebsite(?string $value): ?string
    {
        $value = self::normalizeEmail($value);

        if ($value === null) {
            return null;
        }

        $value = preg_replace('#^https?://#', '', $value) ?? $value;
        $value = preg_replace('#^www\.#', '', $value) ?? $value;

        return rtrim($value, '/');
    }

    public static function normalizePhone(?string $value): ?string
    {
        $value = self::nullableTrim($value);

        if ($value === null) {
            return null;
        }

        $digits = preg_replace('/\D+/', '', $value);

        return $digits === '' ? null : $digits;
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
