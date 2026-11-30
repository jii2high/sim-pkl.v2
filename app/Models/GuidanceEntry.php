<?php

namespace App\Models;

use Database\Factories\GuidanceEntryFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $application_id
 * @property int|null $supervisor_assignment_id
 * @property int $student_file_id
 * @property int|null $feedback_file_id
 * @property string|null $student_note
 * @property int|null $teacher_user_id
 * @property string|null $teacher_feedback
 * @property Carbon $uploaded_at
 * @property Carbon|null $replied_at
 * @property Carbon|null $last_reminded_at
 * @property Carbon|null $archived_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['application_id', 'supervisor_assignment_id', 'student_file_id', 'feedback_file_id', 'student_note', 'teacher_user_id', 'teacher_feedback', 'uploaded_at', 'replied_at', 'last_reminded_at', 'archived_at'])]
class GuidanceEntry extends Model
{
    /** @use HasFactory<GuidanceEntryFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'uploaded_at' => 'datetime',
            'replied_at' => 'datetime',
            'last_reminded_at' => 'datetime',
            'archived_at' => 'datetime',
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
     * @return BelongsTo<SupervisorAssignment, $this>
     */
    public function supervisorAssignment(): BelongsTo
    {
        return $this->belongsTo(SupervisorAssignment::class);
    }

    /**
     * @return BelongsTo<File, $this>
     */
    public function studentFile(): BelongsTo
    {
        return $this->belongsTo(File::class, 'student_file_id');
    }

    /**
     * @return BelongsTo<File, $this>
     */
    public function feedbackFile(): BelongsTo
    {
        return $this->belongsTo(File::class, 'feedback_file_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function teacherUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'teacher_user_id');
    }
}
