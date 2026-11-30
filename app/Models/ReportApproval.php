<?php

namespace App\Models;

use App\Enums\ApprovalStep;
use Database\Factories\ReportApprovalFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $report_id
 * @property ApprovalStep $step_no
 * @property string $status
 * @property string|null $method
 * @property int|null $signed_version_id
 * @property int|null $signer_user_id
 * @property int|null $signer_external_person_id
 * @property Carbon|null $signed_at
 * @property string|null $latest_note
 * @property Carbon|null $last_reminded_at
 * @property int|null $same_signer_exception_by
 * @property string|null $same_signer_exception_reason
 * @property Carbon|null $updated_at
 */
#[Fillable(['report_id', 'step_no', 'status', 'method', 'signed_version_id', 'signer_user_id', 'signer_external_person_id', 'signed_at', 'latest_note', 'last_reminded_at', 'same_signer_exception_by', 'same_signer_exception_reason'])]
class ReportApproval extends Model
{
    /** @use HasFactory<ReportApprovalFactory> */
    use HasFactory;

    public const CREATED_AT = null;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'step_no' => ApprovalStep::class,
            'signed_at' => 'datetime',
            'last_reminded_at' => 'datetime',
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
    public function signerUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'signer_user_id');
    }

    /**
     * @return BelongsTo<ExternalPerson, $this>
     */
    public function signerExternalPerson(): BelongsTo
    {
        return $this->belongsTo(ExternalPerson::class, 'signer_external_person_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function sameSignerExceptionBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'same_signer_exception_by');
    }
}
