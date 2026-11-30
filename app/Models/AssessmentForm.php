<?php

namespace App\Models;

use App\Enums\AssessorType;
use Database\Factories\AssessmentFormFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $major_id
 * @property int|null $academic_year_id
 * @property bool $is_template
 * @property string $title
 * @property AssessorType $assessor_type
 * @property bool $uses_time_allocation
 * @property bool $has_attendance
 * @property bool $has_notes
 * @property int|null $duplicated_from_form_id
 * @property Carbon|null $locked_at
 * @property int $created_by
 * @property string|null $template_key
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['major_id', 'academic_year_id', 'is_template', 'title', 'assessor_type', 'uses_time_allocation', 'has_attendance', 'has_notes', 'duplicated_from_form_id', 'locked_at', 'created_by'])]
class AssessmentForm extends Model
{
    /** @use HasFactory<AssessmentFormFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_template' => 'boolean',
            'assessor_type' => AssessorType::class,
            'uses_time_allocation' => 'boolean',
            'has_attendance' => 'boolean',
            'has_notes' => 'boolean',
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
     * @return BelongsTo<AssessmentForm, $this>
     */
    public function duplicatedFromForm(): BelongsTo
    {
        return $this->belongsTo(AssessmentForm::class, 'duplicated_from_form_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * @return HasMany<AssessmentSection, $this>
     */
    public function sections(): HasMany
    {
        return $this->hasMany(AssessmentSection::class, 'form_id');
    }

    /**
     * @return HasMany<AssessmentItem, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(AssessmentItem::class, 'form_id');
    }

    /**
     * @return HasMany<AssessmentSubmission, $this>
     */
    public function submissions(): HasMany
    {
        return $this->hasMany(AssessmentSubmission::class, 'form_id');
    }
}
