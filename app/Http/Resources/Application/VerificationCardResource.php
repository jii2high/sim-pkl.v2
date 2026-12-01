<?php

namespace App\Http\Resources\Application;

use App\Enums\ApplicationStatus;
use App\Enums\Role;
use App\Models\Application;
use App\Models\ApplicationHistory;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Collection;

/**
 * Card in the Kaprog verification list and the Walas gate list. The quota is
 * read-only in M3: it warns the Kaprog, it does not block (BR-02, M5).
 *
 * @mixin Application
 */
class VerificationCardResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $role = Role::tryFrom((string) session('active_role'));
        $status = $this->status;

        $approvable = match ($role) {
            Role::Kaprog => $status === ApplicationStatus::MenungguVerifikasiKaprog,
            Role::WaliKelas => $status === ApplicationStatus::MenungguTtdWalas,
            default => false,
        };

        $period = $this->companyPeriod;

        return [
            'id' => $this->id,
            'status' => $status->value,
            'student' => [
                'name' => $this->student->user->name,
                'nis' => $this->student->nis,
            ],
            'classroom' => [
                'id' => $this->classroom->id,
                'name' => $this->classroom->name,
            ],
            'major' => [
                'id' => $this->major->id,
                'name' => $this->major->name,
            ],
            'company' => [
                'id' => $period->company->id,
                'name' => $period->company->name,
                'address' => $period->company->address,
            ],
            'submitted_at' => $this->submitted_at?->toIso8601String(),
            'last_rejection_note' => $this->lastRejectionNote(),
            'quota' => [
                'filled' => $period->filledSeats(),
                'quota' => $period->effectiveQuota(),
            ],
            'can' => [
                'approve' => $approvable,
                'reject' => $approvable,
            ],
        ];
    }

    private function lastRejectionNote(): ?string
    {
        /** @var Collection<int, ApplicationHistory> $histories */
        $histories = $this->relationLoaded('histories')
            ? $this->histories
            : $this->histories()->get();

        return $histories
            ->whereIn('action', ['kaprog_rejected', 'walas_rejected'])
            ->sortByDesc('id')
            ->first()
            ?->note;
    }
}
