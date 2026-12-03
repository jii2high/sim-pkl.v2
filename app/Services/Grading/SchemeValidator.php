<?php

namespace App\Services\Grading;

use App\Models\AssessmentForm;
use App\Models\GradingScheme;
use Brick\Math\BigDecimal;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

/**
 * BR-46, D4: a scheme has one or two components, each pointing at a non-template
 * form of the scheme's own major and period, at most one per assessor type, and
 * the weights must total exactly 100.00. Every rule reports through a
 * ValidationException so the editor can show it next to the component rows.
 */
final class SchemeValidator
{
    /**
     * @param  array<int, array{form_id: int, label: string, weight: int|float|string}>  $components
     */
    public function validate(int $majorId, int $academicYearId, array $components): void
    {
        $count = count($components);

        if ($count < 1 || $count > 2) {
            throw ValidationException::withMessages([
                'components' => 'Skema wajib memiliki satu atau dua komponen.',
            ]);
        }

        $total = BigDecimal::zero();
        $formIds = [];
        $assessorTypes = [];

        foreach ($components as $index => $component) {
            $weight = BigDecimal::of((string) $component['weight']);

            if (! $weight->isPositive() || $weight->isGreaterThan(100)) {
                throw ValidationException::withMessages([
                    "components.{$index}.weight" => 'Bobot harus lebih dari 0 dan maksimal 100.',
                ]);
            }

            $total = $total->plus($weight);
            $formIds[] = $component['form_id'];
        }

        if (! $total->isEqualTo(100)) {
            throw ValidationException::withMessages([
                'components' => 'Total bobot komponen harus tepat 100,00%.',
            ]);
        }

        if (count(array_unique($formIds)) !== $count) {
            throw ValidationException::withMessages([
                'components' => 'Satu formulir hanya boleh dipakai satu kali.',
            ]);
        }

        /** @var Collection<int, AssessmentForm> $forms */
        $forms = AssessmentForm::query()
            ->whereIn('id', $formIds)
            ->get()
            ->keyBy('id');

        foreach ($components as $index => $component) {
            $form = $forms->get($component['form_id']);

            if (! $form instanceof AssessmentForm) {
                throw ValidationException::withMessages([
                    "components.{$index}.form_id" => 'Formulir tidak ditemukan.',
                ]);
            }

            if ($form->is_template) {
                throw ValidationException::withMessages([
                    "components.{$index}.form_id" => 'Template sekolah tidak dapat dipakai sebagai komponen; duplikat ke periode ini dahulu.',
                ]);
            }

            if ($form->major_id !== $majorId || $form->academic_year_id !== $academicYearId) {
                throw ValidationException::withMessages([
                    "components.{$index}.form_id" => 'Formulir harus berasal dari jurusan dan periode yang sama dengan skema.',
                ]);
            }

            $type = $form->assessor_type->value;

            if (in_array($type, $assessorTypes, true)) {
                throw ValidationException::withMessages([
                    'components' => 'Hanya boleh ada satu komponen untuk tiap jenis penilai.',
                ]);
            }

            $assessorTypes[] = $type;
        }
    }

    public function validateScheme(GradingScheme $scheme): void
    {
        $components = [];

        foreach ($scheme->components()->orderBy('sort_order')->get() as $component) {
            $components[] = [
                'form_id' => $component->form_id,
                'label' => $component->label,
                'weight' => $component->weight,
            ];
        }

        $this->validate($scheme->major_id, $scheme->academic_year_id, $components);
    }
}
