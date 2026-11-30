<?php

namespace App\Models;

use Database\Factories\AcademicYearFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $code
 * @property string $name
 * @property Carbon $starts_on
 * @property Carbon $ends_on
 * @property bool $is_locked
 * @property bool $is_current
 * @property int|null $current_slot
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['code', 'name', 'starts_on', 'ends_on', 'is_locked', 'is_current'])]
class AcademicYear extends Model
{
    /** @use HasFactory<AcademicYearFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'starts_on' => 'date',
            'ends_on' => 'date',
            'is_locked' => 'boolean',
            'is_current' => 'boolean',
        ];
    }

    /**
     * @return HasMany<Classroom, $this>
     */
    public function classrooms(): HasMany
    {
        return $this->hasMany(Classroom::class);
    }

    /**
     * @return HasMany<StudentEnrollment, $this>
     */
    public function studentEnrollments(): HasMany
    {
        return $this->hasMany(StudentEnrollment::class);
    }

    /**
     * @return HasMany<AcademicStaffAssignment, $this>
     */
    public function staffAssignments(): HasMany
    {
        return $this->hasMany(AcademicStaffAssignment::class);
    }

    /**
     * @return HasMany<CompanyPeriod, $this>
     */
    public function companyPeriods(): HasMany
    {
        return $this->hasMany(CompanyPeriod::class);
    }

    /**
     * @return HasMany<Application, $this>
     */
    public function applications(): HasMany
    {
        return $this->hasMany(Application::class);
    }

    /**
     * @return HasMany<Letter, $this>
     */
    public function letters(): HasMany
    {
        return $this->hasMany(Letter::class);
    }

    /**
     * @return HasMany<IntroductionGroup, $this>
     */
    public function introductionGroups(): HasMany
    {
        return $this->hasMany(IntroductionGroup::class);
    }

    /**
     * @return HasOne<LetterNumberSequence, $this>
     */
    public function letterNumberSequence(): HasOne
    {
        return $this->hasOne(LetterNumberSequence::class);
    }

    /**
     * @return HasMany<AssessmentForm, $this>
     */
    public function assessmentForms(): HasMany
    {
        return $this->hasMany(AssessmentForm::class);
    }

    /**
     * @return HasMany<GradingScheme, $this>
     */
    public function gradingSchemes(): HasMany
    {
        return $this->hasMany(GradingScheme::class);
    }
}
