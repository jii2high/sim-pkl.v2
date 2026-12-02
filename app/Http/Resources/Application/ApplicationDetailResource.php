<?php

namespace App\Http\Resources\Application;

use App\Enums\ApplicationStatus;
use App\Enums\Role;
use App\Http\Resources\Company\CompanyResource;
use App\Models\Application;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Detail page: the list card plus history, group/letter state, quota, and the
 * company contacts. BR-08 masking is decided here, on the server: only Kaprog
 * and Hubin (or the student whose application Kaprog already approved) get the
 * real contact values.
 *
 * @mixin Application
 */
class ApplicationDetailResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $base = (new ApplicationResource($this->resource))->resolve($request);
        $period = $this->companyPeriod;
        $group = $this->introductionGroupMember?->group;
        $role = Role::tryFrom((string) session('active_role'));
        $reply = $this->companyReplyFile;

        return array_merge($base, [
            'company_period_id' => $this->company_period_id,
            'company' => new CompanyResource($period->company, $this->masksCompanyContacts()),
            'student' => [
                'name' => $this->student->user->name,
                'nis' => $this->student->nis,
            ],
            'histories' => ApplicationHistoryResource::collection($this->histories),
            'introduction_group' => $group === null ? null : [
                'id' => $group->id,
                'member_count' => $group->members->count(),
                'letter_issued' => $group->letter_id !== null,
                'closed_at' => $group->closed_at?->toIso8601String(),
            ],
            'quota' => [
                'filled' => $period->filledSeats(),
                'quota' => $period->effectiveQuota(),
            ],
            'letter' => [
                'delivered_at' => $this->letter_delivered_at?->toIso8601String(),
                'can_mark_delivered' => $role === Role::Siswa
                    && $this->status === ApplicationStatus::SuratPengantarTerbit,
            ],
            'company_reply' => [
                'uploaded_at' => $this->company_reply_uploaded_at?->toIso8601String(),
                'file_id' => $reply?->uuid,
                'view_url' => $reply === null ? null : route('files.show', ['file' => $reply->uuid]),
                'can_upload' => $role === Role::Siswa
                    && $this->status === ApplicationStatus::MenungguBalasanPerusahaan,
            ],
            'pkl_dates' => [
                'start' => $this->start_date?->toDateString(),
                'end' => $this->end_date?->toDateString(),
                'can_edit' => $role === Role::Kaprog
                    && $this->status === ApplicationStatus::SedangPkl,
            ],
        ]);
    }

    private function masksCompanyContacts(): bool
    {
        $role = Role::tryFrom((string) session('active_role'));

        if ($role === Role::Siswa) {
            return ! $this->histories->contains('action', 'kaprog_approved');
        }

        return ! in_array($role, [Role::Kaprog, Role::Hubin], true);
    }
}
