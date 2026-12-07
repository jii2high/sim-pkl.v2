<?php

namespace App\Actions\Company;

use App\Enums\CompanyProposalStatus;
use App\Models\CompanyProposal;
use App\Models\User;
use App\Services\Support\AuditLogger;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * BR-102: Hubin rejects a proposal with a note the student can read.
 */
final class RejectCompanyProposal
{
    public function __construct(private readonly AuditLogger $audit) {}

    public function handle(CompanyProposal $proposal, User $actor, string $note): CompanyProposal
    {
        return DB::transaction(function () use ($proposal, $actor, $note): CompanyProposal {
            $proposal = CompanyProposal::query()
                ->whereKey($proposal->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($proposal->status !== CompanyProposalStatus::Menunggu) {
                throw ValidationException::withMessages([
                    'proposal' => 'Usulan ini sudah ditinjau.',
                ]);
            }

            $proposal->forceFill([
                'status' => CompanyProposalStatus::Ditolak,
                'review_note' => $note,
                'reviewed_by' => $actor->id,
                'reviewed_at' => now(),
            ])->save();

            $this->audit->log(
                action: 'company.proposal.rejected',
                subjectType: CompanyProposal::class,
                subjectId: $proposal->id,
                old: ['status' => CompanyProposalStatus::Menunggu->value],
                new: ['status' => CompanyProposalStatus::Ditolak->value],
                reason: $note,
            );

            return $proposal;
        }, 3);
    }
}
