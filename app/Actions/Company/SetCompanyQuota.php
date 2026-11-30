<?php

namespace App\Actions\Company;

use App\Models\AcademicYear;
use App\Models\Company;
use App\Models\CompanyPeriod;
use App\Services\Support\AuditLogger;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Sets the quota override for one company in one academic year (BR-02,
 * M2.3-3). A null override clears the row back to `settings.quota_default`.
 */
final class SetCompanyQuota
{
    public function __construct(private readonly AuditLogger $audit) {}

    public function handle(Company $company, AcademicYear $year, ?int $quotaOverride): CompanyPeriod
    {
        if ($company->merged_at !== null) {
            throw ValidationException::withMessages([
                'company_id' => 'Perusahaan ini sudah digabung ke perusahaan lain.',
            ]);
        }

        if ($quotaOverride !== null && $quotaOverride < 1) {
            throw ValidationException::withMessages([
                'quota_override' => 'Kuota minimal 1 siswa.',
            ]);
        }

        return DB::transaction(function () use ($company, $year, $quotaOverride): CompanyPeriod {
            $period = CompanyPeriod::query()->firstOrNew([
                'company_id' => $company->id,
                'academic_year_id' => $year->id,
            ]);

            $old = ['quota_override' => $period->quota_override];

            $period->fill([
                'quota_override' => $quotaOverride,
                'is_active' => true,
            ])->save();

            $this->audit->log(
                action: 'company.quota.set',
                subjectType: CompanyPeriod::class,
                subjectId: $period->id,
                old: $old,
                new: ['quota_override' => $quotaOverride],
            );

            return $period;
        });
    }
}
