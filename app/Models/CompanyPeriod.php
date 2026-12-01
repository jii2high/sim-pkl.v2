<?php

namespace App\Models;

use App\Enums\ApplicationStatus;
use App\Services\Settings\SettingsRepository;
use Database\Factories\CompanyPeriodFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $company_id
 * @property int $academic_year_id
 * @property int|null $quota_override
 * @property bool $is_active
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['company_id', 'academic_year_id', 'quota_override', 'is_active'])]
class CompanyPeriod extends Model
{
    /** @use HasFactory<CompanyPeriodFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'quota_override' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    /**
     * Kuota efektif (BR-02, M2.3-3): override Hubin bila ada, selain itu
     * `settings.quota_default`. Dibaca saat dipakai, bukan disalin.
     */
    public function effectiveQuota(): int
    {
        return $this->quota_override ?? app(SettingsRepository::class)->int('quota_default');
    }

    /**
     * Kuota terpakai: pengajuan `sedang_pkl` pada periode ini (BR-02). Kuota
     * hanya informatif di M3; penegakannya milik M5.
     */
    public function filledSeats(): int
    {
        return $this->applications()
            ->where('status', ApplicationStatus::SedangPkl->value)
            ->count();
    }

    /**
     * @return BelongsTo<Company, $this>
     */
    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    /**
     * @return BelongsTo<AcademicYear, $this>
     */
    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class);
    }

    /**
     * @return HasMany<Application, $this>
     */
    public function applications(): HasMany
    {
        return $this->hasMany(Application::class);
    }

    /**
     * @return HasMany<Letter, $this>
     */
    public function letters(): HasMany
    {
        return $this->hasMany(Letter::class);
    }

    /**
     * @return HasMany<IntroductionGroup, $this>
     */
    public function introductionGroups(): HasMany
    {
        return $this->hasMany(IntroductionGroup::class);
    }

    /**
     * @return HasMany<ExternalAccessLink, $this>
     */
    public function externalAccessLinks(): HasMany
    {
        return $this->hasMany(ExternalAccessLink::class);
    }
}
