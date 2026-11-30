<?php

namespace App\Models;

use App\Enums\ApprovalStep;
use Database\Factories\ReportApprovalEventFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $report_id
 * @property ApprovalStep $step_no
 * @property string $event_type
 * @property string $method
 * @property int|null $signed_version_id
 * @property int|null $actor_user_id
 * @property int|null $signer_external_person_id
 * @property int|null $proof_file_id
 * @property string|null $note
 * @property Carbon $occurred_at
 */
#[Fillable(['report_id', 'step_no', 'event_type', 'method', 'signed_version_id', 'actor_user_id', 'signer_external_person_id', 'proof_file_id', 'note', 'occurred_at'])]
class ReportApprovalEvent extends Model
{
    /** @use HasFactory<ReportApprovalEventFactory> */
    use HasFactory;

    public $timestamps = false;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'step_no' => ApprovalStep::class,
            'occurred_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Report, $this>
     */
    public function report(): BelongsTo
    {
        return $this->belongsTo(Report::class);
    }

    /**
     * @return BelongsTo<ReportVersion, $this>
     */
    public function signedVersion(): BelongsTo
    {
        return $this->belongsTo(ReportVersion::class, 'signed_version_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function actorUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_user_id');
    }

    /**
     * @return BelongsTo<ExternalPerson, $this>
     */
    public function signerExternalPerson(): BelongsTo
    {
        return $this->belongsTo(ExternalPerson::class, 'signer_external_person_id');
    }

    /**
     * @return BelongsTo<File, $this>
     */
    public function proofFile(): BelongsTo
    {
        return $this->belongsTo(File::class, 'proof_file_id');
    }
}
