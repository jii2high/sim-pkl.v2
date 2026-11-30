<?php

namespace App\Models;

use Database\Factories\IntroductionGroupFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $company_period_id
 * @property int $academic_year_id
 * @property int|null $letter_id
 * @property Carbon|null $closed_at
 * @property int|null $open_company_period_id
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['company_period_id', 'academic_year_id', 'letter_id', 'closed_at'])]
class IntroductionGroup extends Model
{
    /** @use HasFactory<IntroductionGroupFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'closed_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<CompanyPeriod, $this>
     */
    public function companyPeriod(): BelongsTo
    {
        return $this->belongsTo(CompanyPeriod::class);
    }

    /**
     * @return BelongsTo<AcademicYear, $this>
     */
    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class);
    }

    /**
     * @return BelongsTo<Letter, $this>
     */
    public function letter(): BelongsTo
    {
        return $this->belongsTo(Letter::class);
    }

    /**
     * @return HasMany<IntroductionGroupMember, $this>
     */
    public function members(): HasMany
    {
        return $this->hasMany(IntroductionGroupMember::class, 'group_id');
    }
}
