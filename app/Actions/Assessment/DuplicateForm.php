<?php

namespace App\Actions\Assessment;

use App\Enums\Role;
use App\Models\AssessmentForm;
use App\Models\AssessmentItem;
use App\Models\AssessmentSection;
use App\Models\User;
use App\Services\Scope\VisibleTo;
use App\Services\Support\AuditLogger;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * BR-44, AC-32: copy a form (or a school template) into a major + period so the
 * locked original stays untouched. The copy is always editable and is never a
 * template itself.
 */
final class DuplicateForm
{
    public function __construct(private readonly AuditLogger $audit) {}

    /**
     * @param  array{major_id: int, academic_year_id: int, title?: string|null}  $data
     */
    public function handle(AssessmentForm $source, array $data, User $actor): AssessmentForm
    {
        $this->assertMajorInScope($actor, (int) $data['major_id']);
        $this->assertMajorInScope($actor, $source->major_id);

        return DB::transaction(function () use ($source, $data, $actor): AssessmentForm {
            $source = AssessmentForm::query()
                ->with(['sections.items'])
                ->findOrFail($source->id);

            $title = $this->nullable($data['title'] ?? null)
                ?? $source->title.' (salinan)';

            $copy = AssessmentForm::query()->create([
                'major_id' => (int) $data['major_id'],
                'academic_year_id' => (int) $data['academic_year_id'],
                'is_template' => false,
                'title' => $title,
                'assessor_type' => $source->assessor_type->value,
                'uses_time_allocation' => $source->uses_time_allocation,
                'has_attendance' => $source->has_attendance,
                'has_notes' => $source->has_notes,
                'duplicated_from_form_id' => $source->id,
                'created_by' => $actor->id,
            ]);

            foreach ($source->sections->sortBy('sort_order')->values() as $section) {
                $newSection = AssessmentSection::query()->create([
                    'form_id' => $copy->id,
                    'sort_order' => $section->sort_order,
                    'title' => $section->title,
                    'description' => $section->description,
                ]);

                foreach ($section->items->sortBy('sort_order')->values() as $item) {
                    AssessmentItem::query()->create([
                        'form_id' => $copy->id,
                        'section_id' => $newSection->id,
                        'sort_order' => $item->sort_order,
                        'label' => $item->label,
                        'description' => $item->description,
                    ]);
                }
            }

            $this->audit->log(
                action: 'assessment.form_duplicated',
                subjectType: AssessmentForm::class,
                subjectId: $copy->id,
                new: [
                    'duplicated_from_form_id' => $source->id,
                    'major_id' => $copy->major_id,
                    'academic_year_id' => $copy->academic_year_id,
                ],
            );

            return $copy->fresh(['major', 'academicYear', 'sections.items']);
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

    private function nullable(mixed $value): ?string
    {
        $value = trim((string) $value);

        return $value === '' ? null : $value;
    }
}
