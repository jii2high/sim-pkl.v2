<?php

namespace App\Models;

use Database\Factories\IntroductionGroupMemberFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $group_id
 * @property int $application_id
 * @property Carbon $joined_at
 */
#[Fillable(['group_id', 'application_id', 'joined_at'])]
class IntroductionGroupMember extends Model
{
    /** @use HasFactory<IntroductionGroupMemberFactory> */
    use HasFactory;

    public $timestamps = false;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'joined_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<IntroductionGroup, $this>
     */
    public function group(): BelongsTo
    {
        return $this->belongsTo(IntroductionGroup::class, 'group_id');
    }

    /**
     * @return BelongsTo<Application, $this>
     */
    public function application(): BelongsTo
    {
        return $this->belongsTo(Application::class);
    }
}
