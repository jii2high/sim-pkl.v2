<?php

namespace App\Models;

use App\Enums\ApplicationStatus;
use Database\Factories\ApplicationHistoryFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $application_id
 * @property int|null $actor_user_id
 * @property string|null $actor_role
 * @property string $action
 * @property ApplicationStatus|null $status_from
 * @property ApplicationStatus|null $status_to
 * @property string|null $note
 * @property array<string, mixed>|null $metadata
 * @property Carbon $created_at
 */
#[Fillable(['application_id', 'actor_user_id', 'actor_role', 'action', 'status_from', 'status_to', 'note', 'metadata'])]
class ApplicationHistory extends Model
{
    /** @use HasFactory<ApplicationHistoryFactory> */
    use HasFactory;

    public const UPDATED_AT = null;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'metadata' => 'array',
            'status_from' => ApplicationStatus::class,
            'status_to' => ApplicationStatus::class,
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
     * @return BelongsTo<User, $this>
     */
    public function actorUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_user_id');
    }
}
