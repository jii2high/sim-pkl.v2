<?php

namespace App\Http\Resources\Supervision;

use App\Models\Application;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Row in the teacher's Bimbingan list (M5.3): the replied counter and whether a
 * reply is still owed. The 3-day passive reminder itself belongs to task 8.2.
 *
 * @mixin Application
 */
class GuidanceStudentResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $entries = $this->guidanceEntries;
        $replied = $entries->whereNotNull('replied_at')->whereNull('archived_at')->count();
        $awaiting = $entries->whereNull('replied_at')->whereNull('archived_at')->isNotEmpty();

        $latest = $entries->sortByDesc('uploaded_at')->first()?->uploaded_at;

        return [
            'application_id' => $this->id,
            'student' => [
                'name' => $this->student->user->name,
                'nis' => $this->student->nis,
            ],
            'classroom' => $this->classroom->name,
            'major' => $this->major->name,
            'company' => $this->companyPeriod->company->name,
            'replied_count' => $replied,
            'required' => 4,
            'latest_at' => $latest?->toIso8601String(),
            'awaiting_feedback' => $awaiting,
        ];
    }
}
