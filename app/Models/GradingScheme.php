<?php

namespace App\Models;

use Database\Factories\GradingSchemeFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $major_id
 * @property int $academic_year_id
 * @property string $status
 * @property string|null $passing_score
 * @property int|null $duplicated_from_scheme_id
 * @property string|null $published_scope_key
 * @property Carbon|null $published_at
 * @property Carbon|null $locked_at
 * @property int $created_by
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['major_id', 'academic_year_id', 'status', 'passing_score', 'duplicated_from_scheme_id', 'published_at', 'locked_at', 'created_by'])]
class GradingScheme extends Model
{
    /** @use HasFactory<GradingSchemeFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'passing_score' => 'decimal:2',
            'published_at' => 'datetime',
            'locked_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Major, $this>
     */
    public function major(): BelongsTo
    {
        return $this->belongsTo(Major::class);
    }

    /**
     * @return BelongsTo<AcademicYear, $this>
     */
    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class);
    }

    /**
     * @return BelongsTo<GradingScheme, $this>
     */
    public function duplicatedFromScheme(): BelongsTo
    {
        return $this->belongsTo(GradingScheme::class, 'duplicated_from_scheme_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * @return HasMany<GradingSchemeComponent, $this>
     */
    public function components(): HasMany
    {
        return $this->hasMany(GradingSchemeComponent::class, 'scheme_id');
    }

    /**
     * @return HasMany<FinalGrade, $this>
     */
    public function finalGrades(): HasMany
    {
        return $this->hasMany(FinalGrade::class, 'scheme_id');
    }
}
