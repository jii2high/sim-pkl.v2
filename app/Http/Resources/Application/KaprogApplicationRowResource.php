<?php

namespace App\Http\Resources\Application;

use App\Enums\ApplicationStatus;
use App\Models\Application;
use App\Models\ApplicationHistory;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Collection;

/**
 * One row in the Kaprog applications table. Every action is gated by the stored
 * status so the row menu only shows what the server would accept.
 *
 * @mixin Application
 */
class KaprogApplicationRowResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $status = $this->status;
        $period = $this->companyPeriod;
        $waitingReply = $status === ApplicationStatus::MenungguBalasanPerusahaan;
        $hasReply = $this->company_reply_file_id !== null;
        $reply = $this->companyReplyFile;
        $filled = $period->filledSeats();
        $quota = $period->effectiveQuota();

        $acceptReason = match (true) {
            ! $waitingReply => 'Pengajuan belum menunggu balasan perusahaan.',
            ! $hasReply => 'Tombol aktif setelah surat balasan diunggah.',
            default => null,
        };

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
            'company_reply' => [
                'uploaded_at' => $this->company_reply_uploaded_at?->toIso8601String(),
                'view_url' => $reply === null ? null : route('files.show', ['file' => $reply->uuid]),
            ],
            'quota' => [
                'filled' => $filled,
                'quota' => $quota,
                'exceedable' => $filled >= $quota,
            ],
            'can' => [
                'approve' => $status === ApplicationStatus::MenungguVerifikasiKaprog,
                'reject' => $status === ApplicationStatus::MenungguVerifikasiKaprog,
                'accept' => $waitingReply && $hasReply,
                'accept_reason' => $acceptReason,
                'reject_company' => $waitingReply,
                'no_reply' => $waitingReply,
                'withdraw' => $status === ApplicationStatus::SedangPkl,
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
