<?php

namespace App\Http\Resources\Application;

use App\Enums\ApplicationStatus;
use App\Models\Application;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Card in the Kaprog Penerimaan tab (M5.1). `can.accept` stays false with a
 * written `accept_reason` until the company reply is uploaded (M5.1-2); the
 * quota shows whether the acceptance needs an override reason (AC-22).
 *
 * @mixin Application
 */
class ApplicationAcceptanceResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $status = $this->status;
        $period = $this->companyPeriod;
        $reply = $this->companyReplyFile;
        $waiting = $status === ApplicationStatus::MenungguBalasanPerusahaan;
        $hasReply = $this->company_reply_file_id !== null;
        $filled = $period->filledSeats();
        $quota = $period->effectiveQuota();

        $acceptReason = match (true) {
            ! $waiting => 'Pengajuan belum menunggu balasan perusahaan.',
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
            'company_reply' => [
                'uploaded_at' => $this->company_reply_uploaded_at?->toIso8601String(),
                'view_url' => $reply === null ? null : route('files.show', ['file' => $reply->uuid]),
            ],
            'quota' => [
                'filled' => $filled,
                'quota' => $quota,
                'exceedable' => $filled >= $quota,
            ],
            'dates' => [
                'start' => $this->start_date?->toDateString(),
                'end' => $this->end_date?->toDateString(),
            ],
            'can' => [
                'accept' => $waiting && $hasReply,
                'accept_reason' => $acceptReason,
                'reject' => $waiting,
                'no_reply' => $waiting,
                'withdraw' => $status === ApplicationStatus::SedangPkl,
            ],
        ];
    }
}
