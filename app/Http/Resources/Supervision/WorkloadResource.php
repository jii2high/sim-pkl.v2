<?php

namespace App\Http\Resources\Supervision;

use App\Models\CompanyPeriod;
use App\Models\SupervisorAssignment;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Teacher workload per company period (M5.2). The cap is 10 students per
 * teacher per company (BR-12, AC-74).
 *
 * @mixin CompanyPeriod
 */
class WorkloadResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        /** @var array<int, array{id: int, name: string, count: int}> $rows */
        $rows = SupervisorAssignment::query()
            ->whereNull('ended_at')
            ->whereHas('application', fn ($query) => $query->where('company_period_id', $this->id))
            ->with('teacherUser:id,name')
            ->get()
            ->groupBy('teacher_user_id')
            ->map(fn ($group) => [
                'id' => (int) $group->first()->teacher_user_id,
                'name' => (string) $group->first()->teacherUser?->name,
                'count' => $group->unique('application_id')->count(),
            ])
            ->values()
            ->all();

        return [
            'company_period_id' => $this->id,
            'company' => [
                'id' => $this->company->id,
                'name' => $this->company->name,
            ],
            'teachers' => array_map(fn (array $row): array => [
                'teacher' => ['id' => $row['id'], 'name' => $row['name']],
                'count' => $row['count'],
                'cap' => 10,
                'remaining' => max(0, 10 - $row['count']),
                'at_cap' => $row['count'] >= 10,
            ], $rows),
        ];
    }
}
