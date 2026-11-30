<?php

namespace App\Models;

use Database\Factories\ExternalPersonFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $full_name
 * @property string|null $organization
 * @property string $email
 * @property string $email_normalized
 * @property string|null $phone
 * @property Carbon|null $email_verified_at
 * @property bool $is_active
 * @property string|null $notes
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['full_name', 'organization', 'email', 'email_normalized', 'phone', 'email_verified_at', 'is_active', 'notes'])]
class ExternalPerson extends Model
{
    /** @use HasFactory<ExternalPersonFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'is_active' => 'boolean',
        ];
    }

    /**
     * @return HasMany<CompanyContact, $this>
     */
    public function companyContacts(): HasMany
    {
        return $this->hasMany(CompanyContact::class);
    }

    /**
     * @return HasMany<ReportApproval, $this>
     */
    public function reportApprovals(): HasMany
    {
        return $this->hasMany(ReportApproval::class, 'signer_external_person_id');
    }

    /**
     * @return HasMany<DefenseSchedule, $this>
     */
    public function defenseSchedules(): HasMany
    {
        return $this->hasMany(DefenseSchedule::class, 'examiner_external_person_id');
    }

    /**
     * @return HasMany<AssessmentSubmission, $this>
     */
    public function assessmentSubmissions(): HasMany
    {
        return $this->hasMany(AssessmentSubmission::class);
    }

    /**
     * @return HasMany<ExternalAccessLink, $this>
     */
    public function externalAccessLinks(): HasMany
    {
        return $this->hasMany(ExternalAccessLink::class);
    }
}
