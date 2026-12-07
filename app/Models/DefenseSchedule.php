<?php

namespace App\Models;

use App\Enums\DefenseStatus;
use Database\Factories\DefenseScheduleFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $application_id
 * @property int $examiner_external_person_id
 * @property Carbon $scheduled_date
 * @property string $starts_at
 * @property string $ends_at
 * @property string $room
 * @property DefenseStatus $status
 * @property int $attempt_no
 * @property int $session_order
 * @property int|null $rescheduled_from_id
 * @property int $scheduled_by
 * @property int|null $active_application_id
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['application_id', 'examiner_external_person_id', 'scheduled_date', 'starts_at', 'ends_at', 'room', 'status', 'attempt_no', 'session_order', 'rescheduled_from_id', 'scheduled_by'])]
class DefenseSchedule extends Model
{
    /** @use HasFactory<DefenseScheduleFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'scheduled_date' => 'date',
            'status' => DefenseStatus::class,
            'attempt_no' => 'integer',
            'session_order' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<Application, $this>
     */
    public function application(): BelongsTo
    {
        return $this->belongsTo(Application::class);
    }

    /**
     * @return BelongsTo<ExternalPerson, $this>
     */
    public function examinerExternalPerson(): BelongsTo
    {
        return $this->belongsTo(ExternalPerson::class, 'examiner_external_person_id');
    }

    /**
     * @return BelongsTo<DefenseSchedule, $this>
     */
    public function rescheduledFrom(): BelongsTo
    {
        return $this->belongsTo(DefenseSchedule::class, 'rescheduled_from_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function scheduledBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'scheduled_by');
    }

    /**
     * @return HasMany<AssessmentSubmission, $this>
     */
    public function submissions(): HasMany
    {
        return $this->hasMany(AssessmentSubmission::class, 'defense_schedule_id');
    }
}
