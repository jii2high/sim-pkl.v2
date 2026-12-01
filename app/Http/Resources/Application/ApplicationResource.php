<?php

namespace App\Http\Resources\Application;

use App\Enums\ApplicationStatus;
use App\Models\Application;
use App\Models\ApplicationHistory;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Collection;

/**
 * One card in the application list. `can` is decided from the stored status;
 * the list itself is already narrowed by `VisibleTo`.
 *
 * @mixin Application
 */
class ApplicationResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $status = $this->status;

        return [
            'id' => $this->id,
            'status' => $status->value,
            'company' => [
                'id' => $this->companyPeriod->company->id,
                'name' => $this->companyPeriod->company->name,
                'address' => $this->companyPeriod->company->address,
            ],
            'major' => [
                'id' => $this->major->id,
                'name' => $this->major->name,
            ],
            'classroom' => [
                'id' => $this->classroom->id,
                'name' => $this->classroom->name,
            ],
            'submitted_at' => $this->submitted_at?->toIso8601String(),
            'last_rejection_note' => $this->lastRejectionNote(),
            'can' => [
                'cancel' => in_array(ApplicationStatus::Dibatalkan, $status->allowedTransitions(), true),
                'revise' => in_array($status, [
                    ApplicationStatus::DitolakKaprog,
                    ApplicationStatus::DitolakWalas,
                ], true),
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
