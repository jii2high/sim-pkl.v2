<?php

namespace App\Actions\Assessment;

use App\Enums\Role;
use App\Models\GradingScheme;
use App\Models\GradingSchemeComponent;
use App\Models\User;
use App\Services\Scope\VisibleTo;
use App\Services\Support\AuditLogger;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * BR-46: a locked or published scheme is fixed, so the repair path is a copy
 * into a draft in the target major + period (M7.2-2).
 */
final class DuplicateScheme
{
    public function __construct(private readonly AuditLogger $audit) {}

    /**
     * @param  array{major_id: int, academic_year_id: int}  $data
     */
    public function handle(GradingScheme $source, array $data, User $actor): GradingScheme
    {
        $this->assertMajorInScope($actor, (int) $data['major_id']);
        $this->assertMajorInScope($actor, $source->major_id);

        return DB::transaction(function () use ($source, $data, $actor): GradingScheme {
            $source = GradingScheme::query()
                ->with('components')
                ->findOrFail($source->id);

            $copy = GradingScheme::query()->create([
                'major_id' => (int) $data['major_id'],
                'academic_year_id' => (int) $data['academic_year_id'],
                'status' => 'draft',
                'passing_score' => $source->passing_score,
                'duplicated_from_scheme_id' => $source->id,
                'created_by' => $actor->id,
            ]);

            foreach ($source->components->sortBy('sort_order')->values() as $component) {
                GradingSchemeComponent::query()->create([
                    'scheme_id' => $copy->id,
                    'form_id' => $component->form_id,
                    'label' => $component->label,
                    'weight' => $component->weight,
                    'sort_order' => $component->sort_order,
                ]);
            }

            $this->audit->log(
                action: 'grading_scheme.duplicated',
                subjectType: GradingScheme::class,
                subjectId: $copy->id,
                new: [
                    'duplicated_from_scheme_id' => $source->id,
                    'major_id' => $copy->major_id,
                    'academic_year_id' => $copy->academic_year_id,
                ],
            );

            return $copy->fresh(['major', 'academicYear', 'components.form']);
        }, 3);
    }

    private function assertMajorInScope(User $actor, int $majorId): void
    {
        $role = Role::tryFrom((string) session('active_role'));

        abort_unless($role === Role::Kaprog, 403);

        if (! in_array($majorId, (new VisibleTo($actor, $role))->managedMajorIds(), true)) {
            throw ValidationException::withMessages([
                'major_id' => 'Jurusan tujuan berada di luar cakupan Anda.',
            ]);
        }
    }
}
