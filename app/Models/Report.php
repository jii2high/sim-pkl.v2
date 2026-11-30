<?php

namespace App\Models;

use App\Enums\ApprovalStep;
use App\Enums\ReportStatus;
use Database\Factories\ReportFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $application_id
 * @property ReportStatus $status
 * @property ApprovalStep|null $current_step
 * @property Carbon|null $final_part_marked_at
 * @property string|null $public_token_hash
 * @property int|null $approval_sheet_file_id
 * @property Carbon|null $legit_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['application_id', 'status', 'current_step', 'final_part_marked_at', 'public_token_hash', 'approval_sheet_file_id', 'legit_at'])]
class Report extends Model
{
    /** @use HasFactory<ReportFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => ReportStatus::class,
            'current_step' => ApprovalStep::class,
            'final_part_marked_at' => 'datetime',
            'legit_at' => 'datetime',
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
     * @return BelongsTo<File, $this>
     */
    public function approvalSheetFile(): BelongsTo
    {
        return $this->belongsTo(File::class, 'approval_sheet_file_id');
    }

    /**
     * @return HasMany<ReportVersion, $this>
     */
    public function versions(): HasMany
    {
        return $this->hasMany(ReportVersion::class);
    }

    /**
     * @return HasMany<ReportApproval, $this>
     */
    public function approvals(): HasMany
    {
        return $this->hasMany(ReportApproval::class);
    }

    /**
     * @return HasMany<ReportApprovalEvent, $this>
     */
    public function approvalEvents(): HasMany
    {
        return $this->hasMany(ReportApprovalEvent::class);
    }
}
