<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Spatie\Permission\Traits\HasRoles;

/**
 * @property int $id
 * @property string $name
 * @property string $email
 * @property string $email_normalized
 * @property bool $is_active
 * @property Carbon|null $email_verified_at
 * @property Carbon|null $last_login_at
 * @property string|null $password
 * @property string|null $remember_token
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['name', 'email', 'password'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, HasRoles, Notifiable;

    /**
     * The only domain accepted for internal accounts (BR-52).
     */
    public const SCHOOL_EMAIL_DOMAIN = 'smkn1kotabekasi.sch.id';

    /**
     * New accounts are active from the start; deactivation is an explicit
     * action (BR-66). Kept here because MySQL defaults are not hydrated back
     * onto a freshly created model, and `SendActivationLink` reads the flag.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'is_active' => true,
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'is_active' => 'boolean',
            'last_login_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    /**
     * Keep email_normalized in sync with the email column; the unique key on
     * the normalized value is what enforces case-insensitive uniqueness.
     */
    protected static function booted(): void
    {
        static::saving(function (User $user): void {
            if ($user->isDirty('email') || ! $user->exists) {
                $user->email = Str::lower(trim((string) $user->email));
                $user->email_normalized = $user->email;
            }
        });
    }

    /**
     * Internal accounts must use the school domain (BR-52). The check runs
     * inside authentication so a wrong domain never becomes a separate form
     * error that reveals whether an account exists (AC-10).
     */
    public function hasSchoolDomain(): bool
    {
        return Str::endsWith(Str::lower(trim($this->email)), '@'.self::SCHOOL_EMAIL_DOMAIN);
    }

    /**
     * Accounts created or imported without a password are activated through
     * the 24-hour activation link instead (BR-52).
     */
    public function isPendingActivation(): bool
    {
        return blank($this->password);
    }

    /**
     * @return HasOne<Student, $this>
     */
    public function student(): HasOne
    {
        return $this->hasOne(Student::class);
    }

    /**
     * @return HasOne<StaffProfile, $this>
     */
    public function staffProfile(): HasOne
    {
        return $this->hasOne(StaffProfile::class);
    }

    /**
     * @return HasMany<AcademicStaffAssignment, $this>
     */
    public function staffAssignments(): HasMany
    {
        return $this->hasMany(AcademicStaffAssignment::class);
    }

    /**
     * @return HasMany<SupervisorAssignment, $this>
     */
    public function supervisedAssignments(): HasMany
    {
        return $this->hasMany(SupervisorAssignment::class, 'teacher_user_id');
    }

    /**
     * @return HasMany<GuidanceEntry, $this>
     */
    public function guidanceEntries(): HasMany
    {
        return $this->hasMany(GuidanceEntry::class, 'teacher_user_id');
    }

    /**
     * @return HasMany<AuditLog, $this>
     */
    public function auditLogs(): HasMany
    {
        return $this->hasMany(AuditLog::class, 'actor_user_id');
    }
}
