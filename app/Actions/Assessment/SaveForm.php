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
 * BR-44, AC-32: create or replace a form's sections and items. A form locked by
 * the first submitted assessment can no longer change; the Kaprog duplicates it
 * instead (M7.1).
 */
final class SaveForm
{
    public function __construct(private readonly AuditLogger $audit) {}

    /**
     * @param  array{
     *     major_id: int,
     *     academic_year_id: int,
     *     title: string,
     *     assessor_type: string,
     *     uses_time_allocation?: bool,
     *     has_attendance?: bool,
     *     has_notes?: bool,
     *     sections: list<array{
     *         title: string,
     *         description?: string|null,
     *         items?: list<array{label: string, description?: string|null}>
     *     }>
     * }  $data
     */
    public function handle(array $data, User $actor, ?AssessmentForm $form = null): AssessmentForm
    {
        $this->assertMajorInScope($actor, (int) $data['major_id']);

        return DB::transaction(function () use ($data, $actor, $form): AssessmentForm {
            if ($form instanceof AssessmentForm) {
                $form = AssessmentForm::query()->lockForUpdate()->findOrFail($form->id);

                if ($form->is_template) {
                    throw ValidationException::withMessages([
                        'title' => 'Template sekolah hanya dapat diduplikasi, bukan diubah langsung.',
                    ]);
                }

                if ($form->locked_at !== null) {
                    throw ValidationException::withMessages([
                        'title' => 'Formulir terkunci karena sudah ada penilaian; duplikat untuk mengubah.',
                    ]);
                }

                $this->assertMajorInScope($actor, $form->major_id);

                $old = $form->only(['title', 'assessor_type', 'uses_time_allocation', 'has_attendance', 'has_notes']);
                $form->fill($this->meta($data))->save();
            } else {
                $old = null;
                $form = AssessmentForm::query()->create($this->meta($data) + [
                    'is_template' => false,
                    'created_by' => $actor->id,
                ]);
            }

            $this->replaceStructure($form, $data['sections']);

            $this->audit->log(
                action: 'assessment.form_saved',
                subjectType: AssessmentForm::class,
                subjectId: $form->id,
                old: $old,
                new: $form->only(['title', 'assessor_type', 'uses_time_allocation', 'has_attendance', 'has_notes']),
            );

            return $form->fresh(['major', 'academicYear', 'sections.items']);
        }, 3);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function meta(array $data): array
    {
        return [
            'major_id' => (int) $data['major_id'],
            'academic_year_id' => (int) $data['academic_year_id'],
            'title' => trim((string) $data['title']),
            'assessor_type' => (string) $data['assessor_type'],
            'uses_time_allocation' => (bool) ($data['uses_time_allocation'] ?? false),
            'has_attendance' => (bool) ($data['has_attendance'] ?? false),
            'has_notes' => (bool) ($data['has_notes'] ?? false),
        ];
    }

    /**
     * @param  list<array{
     *     title: string,
     *     description?: string|null,
     *     items?: list<array{label: string, description?: string|null}>
     * }>  $sections
     */
    private function replaceStructure(AssessmentForm $form, array $sections): void
    {
        AssessmentItem::query()->where('form_id', $form->id)->delete();
        AssessmentSection::query()->where('form_id', $form->id)->delete();

        foreach ($sections as $sectionIndex => $sectionData) {
            $section = AssessmentSection::query()->create([
                'form_id' => $form->id,
                'sort_order' => $sectionIndex,
                'title' => trim((string) $sectionData['title']),
                'description' => $this->nullable($sectionData['description'] ?? null),
            ]);

            foreach ($sectionData['items'] ?? [] as $itemIndex => $itemData) {
                AssessmentItem::query()->create([
                    'form_id' => $form->id,
                    'section_id' => $section->id,
                    'sort_order' => $itemIndex,
                    'label' => trim((string) $itemData['label']),
                    'description' => $this->nullable($itemData['description'] ?? null),
                ]);
            }
        }
    }

    private function assertMajorInScope(User $actor, int $majorId): void
    {
        $role = Role::tryFrom((string) session('active_role'));

        abort_unless($role === Role::Kaprog, 403);

        abort_unless(in_array($majorId, (new VisibleTo($actor, $role))->managedMajorIds(), true), 404);
    }

    private function nullable(mixed $value): ?string
    {
        $value = trim((string) $value);

        return $value === '' ? null : $value;
    }
}
