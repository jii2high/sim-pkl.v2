<?php

namespace App\Http\Controllers\Kaprog\Assessment;

use App\Actions\Assessment\DuplicateForm;
use App\Actions\Assessment\SaveForm;
use App\Http\Controllers\Controller;
use App\Http\Requests\Assessment\DuplicateFormRequest;
use App\Http\Requests\Assessment\SaveFormRequest;
use App\Models\AssessmentForm;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;

/**
 * BR-44: write side of the Formulir tab. Every method flashes a toast and
 * returns to the editor with the affected form selected.
 */
class FormController extends Controller
{
    public function store(SaveFormRequest $request, SaveForm $save): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();

        $form = $save->handle($this->payload($request->validated()), $actor);

        return $this->saved($form, 'Formulir disimpan.');
    }

    public function update(
        SaveFormRequest $request,
        AssessmentForm $form,
        SaveForm $save,
    ): RedirectResponse {
        /** @var User $actor */
        $actor = $request->user();

        $form = $save->handle($this->payload($request->validated()), $actor, $form);

        return $this->saved($form, 'Formulir diperbarui.');
    }

    public function duplicate(
        DuplicateFormRequest $request,
        AssessmentForm $form,
        DuplicateForm $duplicate,
    ): RedirectResponse {
        /** @var User $actor */
        $actor = $request->user();

        $copy = $duplicate->handle($form, $this->duplicatePayload($request->validated()), $actor);

        return $this->saved($copy, 'Salinan formulir dibuat.');
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{
     *     major_id: int, academic_year_id: int, title: string, assessor_type: string,
     *     uses_time_allocation: bool, has_attendance: bool, has_notes: bool,
     *     sections: list<array{
     *         title: string, description: string|null,
     *         items: list<array{label: string, description: string|null}>
     *     }>
     * }
     */
    private function payload(array $data): array
    {
        $sections = [];

        foreach ((array) ($data['sections'] ?? []) as $section) {
            if (! is_array($section)) {
                continue;
            }

            $items = [];

            foreach ((array) ($section['items'] ?? []) as $item) {
                if (! is_array($item)) {
                    continue;
                }

                $items[] = [
                    'label' => (string) ($item['label'] ?? ''),
                    'description' => $this->nullable($item['description'] ?? null),
                ];
            }

            $sections[] = [
                'title' => (string) ($section['title'] ?? ''),
                'description' => $this->nullable($section['description'] ?? null),
                'items' => $items,
            ];
        }

        return [
            'major_id' => (int) $data['major_id'],
            'academic_year_id' => (int) $data['academic_year_id'],
            'title' => (string) $data['title'],
            'assessor_type' => (string) $data['assessor_type'],
            'uses_time_allocation' => (bool) ($data['uses_time_allocation'] ?? false),
            'has_attendance' => (bool) ($data['has_attendance'] ?? false),
            'has_notes' => (bool) ($data['has_notes'] ?? false),
            'sections' => $sections,
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{major_id: int, academic_year_id: int, title: string|null}
     */
    private function duplicatePayload(array $data): array
    {
        return [
            'major_id' => (int) $data['major_id'],
            'academic_year_id' => (int) $data['academic_year_id'],
            'title' => $this->nullable($data['title'] ?? null),
        ];
    }

    private function nullable(mixed $value): ?string
    {
        $value = trim((string) $value);

        return $value === '' ? null : $value;
    }

    private function saved(AssessmentForm $form, string $message): RedirectResponse
    {
        Inertia::flash('toast', ['type' => 'success', 'message' => $message]);

        return to_route('assessment.index', [
            'tab' => 'formulir',
            'form' => $form->id,
        ]);
    }
}
