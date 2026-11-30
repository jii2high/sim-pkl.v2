<?php

namespace App\Models;

use App\Enums\ApplicationStatus;
use Database\Factories\ApplicationFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $student_id
 * @property int $student_enrollment_id
 * @property int $academic_year_id
 * @property int $major_id
 * @property int $classroom_id
 * @property int $company_period_id
 * @property ApplicationStatus $status
 * @property Carbon|null $start_date
 * @property Carbon|null $end_date
 * @property Carbon|null $letter_delivered_at
 * @property int|null $company_reply_file_id
 * @property Carbon|null $company_reply_uploaded_at
 * @property Carbon|null $submitted_at
 * @property Carbon|null $accepted_at
 * @property int|null $accepted_by
 * @property string|null $accept_override_reason
 * @property Carbon|null $withdrawn_at
 * @property int|null $withdrawn_by
 * @property string|null $withdrawn_reason
 * @property int|null $active_academic_year_id
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['student_id', 'student_enrollment_id', 'academic_year_id', 'major_id', 'classroom_id', 'company_period_id', 'status', 'start_date', 'end_date', 'letter_delivered_at', 'company_reply_file_id', 'company_reply_uploaded_at', 'submitted_at', 'accepted_at', 'accepted_by', 'accept_override_reason', 'withdrawn_at', 'withdrawn_by', 'withdrawn_reason'])]
class Application extends Model
{
    /** @use HasFactory<ApplicationFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => ApplicationStatus::class,
            'start_date' => 'date',
            'end_date' => 'date',
            'letter_delivered_at' => 'datetime',
            'company_reply_uploaded_at' => 'datetime',
            'submitted_at' => 'datetime',
            'accepted_at' => 'datetime',
            'withdrawn_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Student, $this>
     */
    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    /**
     * @return BelongsTo<StudentEnrollment, $this>
     */
    public function studentEnrollment(): BelongsTo
    {
        return $this->belongsTo(StudentEnrollment::class);
    }

    /**
     * @return BelongsTo<AcademicYear, $this>
     */
    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class);
    }

    /**
     * @return BelongsTo<Major, $this>
     */
    public function major(): BelongsTo
    {
        return $this->belongsTo(Major::class);
    }

    /**
     * @return BelongsTo<Classroom, $this>
     */
    public function classroom(): BelongsTo
    {
        return $this->belongsTo(Classroom::class);
    }

    /**
     * @return BelongsTo<CompanyPeriod, $this>
     */
    public function companyPeriod(): BelongsTo
    {
        return $this->belongsTo(CompanyPeriod::class);
    }

    /**
     * @return BelongsTo<File, $this>
     */
    public function companyReplyFile(): BelongsTo
    {
        return $this->belongsTo(File::class, 'company_reply_file_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function acceptedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'accepted_by');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function withdrawnBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'withdrawn_by');
    }

    /**
     * @return HasMany<ApplicationHistory, $this>
     */
    public function histories(): HasMany
    {
        return $this->hasMany(ApplicationHistory::class);
    }

    /**
     * @return HasMany<LetterItem, $this>
     */
    public function letterItems(): HasMany
    {
        return $this->hasMany(LetterItem::class);
    }

    /**
     * @return HasMany<SupervisorAssignment, $this>
     */
    public function supervisorAssignments(): HasMany
    {
        return $this->hasMany(SupervisorAssignment::class);
    }

    /**
     * @return HasMany<GuidanceEntry, $this>
     */
    public function guidanceEntries(): HasMany
    {
        return $this->hasMany(GuidanceEntry::class);
    }

    /**
     * @return HasOne<IntroductionGroupMember, $this>
     */
    public function introductionGroupMember(): HasOne
    {
        return $this->hasOne(IntroductionGroupMember::class);
    }

    /**
     * @return HasOne<Report, $this>
     */
    public function report(): HasOne
    {
        return $this->hasOne(Report::class);
    }

    /**
     * @return HasMany<DefenseSchedule, $this>
     */
    public function defenseSchedules(): HasMany
    {
        return $this->hasMany(DefenseSchedule::class);
    }

    /**
     * @return HasMany<AssessmentSubmission, $this>
     */
    public function assessmentSubmissions(): HasMany
    {
        return $this->hasMany(AssessmentSubmission::class);
    }

    /**
     * @return HasMany<FinalGrade, $this>
     */
    public function finalGrades(): HasMany
    {
        return $this->hasMany(FinalGrade::class);
    }
}
