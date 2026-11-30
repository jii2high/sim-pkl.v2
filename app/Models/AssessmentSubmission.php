<?php

namespace App\Models;

use App\Enums\AssessorType;
use Database\Factories\AssessmentSubmissionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $form_id
 * @property int $application_id
 * @property AssessorType $assessor_type
 * @property int|null $defense_schedule_id
 * @property int $external_person_id
 * @property int|null $external_access_link_id
 * @property string $component_score
 * @property string|null $notes
 * @property int|null $sick_count
 * @property int|null $permit_count
 * @property int|null $absent_count
 * @property Carbon $submitted_at
 * @property Carbon|null $locked_at
 * @property Carbon|null $unlocked_at
 * @property int|null $unlocked_by
 * @property string|null $unlock_reason
 * @property string|null $unique_scope_key
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['form_id', 'application_id', 'assessor_type', 'defense_schedule_id', 'external_person_id', 'external_access_link_id', 'component_score', 'notes', 'sick_count', 'permit_count', 'absent_count', 'submitted_at', 'locked_at', 'unlocked_at', 'unlocked_by', 'unlock_reason'])]
class AssessmentSubmission extends Model
{
    /** @use HasFactory<AssessmentSubmissionFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'assessor_type' => AssessorType::class,
            'component_score' => 'decimal:4',
            'sick_count' => 'integer',
            'permit_count' => 'integer',
            'absent_count' => 'integer',
            'submitted_at' => 'datetime',
            'locked_at' => 'datetime',
            'unlocked_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<AssessmentForm, $this>
     */
    public function form(): BelongsTo
    {
        return $this->belongsTo(AssessmentForm::class, 'form_id');
    }

    /**
     * @return BelongsTo<Application, $this>
     */
    public function application(): BelongsTo
    {
        return $this->belongsTo(Application::class);
    }

    /**
     * @return BelongsTo<DefenseSchedule, $this>
     */
    public function defenseSchedule(): BelongsTo
    {
        return $this->belongsTo(DefenseSchedule::class, 'defense_schedule_id');
    }

    /**
     * @return BelongsTo<ExternalPerson, $this>
     */
    public function externalPerson(): BelongsTo
    {
        return $this->belongsTo(ExternalPerson::class);
    }

    /**
     * @return BelongsTo<ExternalAccessLink, $this>
     */
    public function externalAccessLink(): BelongsTo
    {
        return $this->belongsTo(ExternalAccessLink::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function unlockedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'unlocked_by');
    }

    /**
     * @return HasMany<AssessmentScore, $this>
     */
    public function scores(): HasMany
    {
        return $this->hasMany(AssessmentScore::class, 'submission_id');
    }
}
