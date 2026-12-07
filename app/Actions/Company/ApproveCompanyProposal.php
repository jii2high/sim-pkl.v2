<?php

namespace App\Actions\Company;

use App\Enums\CompanyProposalStatus;
use App\Models\Company;
use App\Models\CompanyPeriod;
use App\Models\CompanyProposal;
use App\Models\User;
use App\Services\Support\AuditLogger;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * BR-102: Hubin approves a proposal. In one transaction it reuses (or creates)
 * the Company, ensures the CompanyPeriod for the proposal's academic year is
 * active, and links both back to the proposal.
 */
final class ApproveCompanyProposal
{
    public function __construct(
        private readonly SaveCompany $saveCompany,
        private readonly AuditLogger $audit,
    ) {}

    public function handle(CompanyProposal $proposal, User $actor): CompanyProposal
    {
        return DB::transaction(function () use ($proposal, $actor): CompanyProposal {
            $proposal = CompanyProposal::query()
                ->whereKey($proposal->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($proposal->status !== CompanyProposalStatus::Menunggu) {
                throw ValidationException::withMessages([
                    'proposal' => 'Usulan ini sudah ditinjau.',
                ]);
            }

            $company = Company::query()
                ->where('name', $proposal->name)
                ->first()
                ?? $this->saveCompany->handle([
                    'name' => $proposal->name,
                    'address' => $proposal->address,
                    'email' => $proposal->email,
                    'phone' => $proposal->phone,
                    'contact_name' => $proposal->contact_name,
                    'contact_phone' => $proposal->contact_phone,
                    'is_active' => true,
                ]);

            $period = CompanyPeriod::query()->firstOrCreate(
                [
                    'company_id' => $company->id,
                    'academic_year_id' => $proposal->academic_year_id,
                ],
                ['is_active' => true],
            );

            if (! $period->is_active) {
                $period->forceFill(['is_active' => true])->save();
            }

            $proposal->forceFill([
                'status' => CompanyProposalStatus::Divalidasi,
                'company_id' => $company->id,
                'company_period_id' => $period->id,
                'review_note' => null,
                'reviewed_by' => $actor->id,
                'reviewed_at' => now(),
            ])->save();

            $this->audit->log(
                action: 'company.proposal.approved',
                subjectType: CompanyProposal::class,
                subjectId: $proposal->id,
                old: ['status' => CompanyProposalStatus::Menunggu->value],
                new: [
                    'status' => CompanyProposalStatus::Divalidasi->value,
                    'company_id' => $company->id,
                    'company_period_id' => $period->id,
                ],
            );

            return $proposal;
        }, 3);
    }
}
