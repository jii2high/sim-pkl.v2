<?php

namespace App\Http\Requests\Defense;

use Illuminate\Foundation\Http\FormRequest;

/**
 * BR-77: one batch of students booked into one defense session (date + time +
 * room + examiner). A slot clash is acknowledged once for the whole batch.
 */
class SaveDefenseSessionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('defense.schedule') ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'application_ids' => ['required', 'array', 'min:1'],
            'application_ids.*' => ['integer', 'distinct', 'exists:applications,id'],
            'scheduled_date' => ['required', 'date'],
            'starts_at' => ['required', 'date_format:H:i'],
            'room' => ['required', 'string', 'max:120'],
            'examiner_external_person_id' => ['required', 'integer', 'exists:external_people,id'],
            'acknowledge_conflict' => ['sometimes', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'application_ids.required' => 'Pilih minimal satu siswa untuk dijadwalkan.',
            'application_ids.min' => 'Pilih minimal satu siswa untuk dijadwalkan.',
        ];
    }
}
