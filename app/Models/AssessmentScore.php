<?php

namespace App\Models;

use Database\Factories\AssessmentScoreFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $submission_id
 * @property int $form_id
 * @property int $item_id
 * @property string $score
 * @property string|null $time_allocation
 * @property string|null $remark
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['submission_id', 'form_id', 'item_id', 'score', 'time_allocation', 'remark'])]
class AssessmentScore extends Model
{
    /** @use HasFactory<AssessmentScoreFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'score' => 'decimal:2',
            'time_allocation' => 'decimal:2',
        ];
    }

    /**
     * @return BelongsTo<AssessmentSubmission, $this>
     */
    public function submission(): BelongsTo
    {
        return $this->belongsTo(AssessmentSubmission::class, 'submission_id');
    }

    /**
     * @return BelongsTo<AssessmentForm, $this>
     */
    public function form(): BelongsTo
    {
        return $this->belongsTo(AssessmentForm::class, 'form_id');
    }

    /**
     * @return BelongsTo<AssessmentItem, $this>
     */
    public function item(): BelongsTo
    {
        return $this->belongsTo(AssessmentItem::class, 'item_id');
    }
}
