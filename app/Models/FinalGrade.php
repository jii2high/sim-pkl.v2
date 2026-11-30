<?php

namespace App\Models;

use Database\Factories\FinalGradeFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $application_id
 * @property int $scheme_id
 * @property int $version_no
 * @property string $final_score
 * @property bool|null $is_pass
 * @property array<string, mixed> $component_snapshot
 * @property bool $is_current
 * @property int|null $current_application_id
 * @property int $finalized_by
 * @property Carbon $finalized_at
 * @property int|null $released_by
 * @property Carbon|null $released_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['application_id', 'scheme_id', 'version_no', 'final_score', 'is_pass', 'component_snapshot', 'is_current', 'finalized_by', 'finalized_at', 'released_by', 'released_at'])]
class FinalGrade extends Model
{
    /** @use HasFactory<FinalGradeFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'version_no' => 'integer',
            'final_score' => 'decimal:2',
            'is_pass' => 'boolean',
            'component_snapshot' => 'array',
            'is_current' => 'boolean',
            'finalized_at' => 'datetime',
            'released_at' => 'datetime',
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
     * @return BelongsTo<GradingScheme, $this>
     */
    public function scheme(): BelongsTo
    {
        return $this->belongsTo(GradingScheme::class, 'scheme_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function finalizedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'finalized_by');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function releasedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'released_by');
    }
}
