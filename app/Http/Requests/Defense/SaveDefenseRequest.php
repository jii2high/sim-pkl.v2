<?php

namespace App\Http\Requests\Defense;

use Illuminate\Foundation\Http\FormRequest;

/**
 * BR-77: the Kaprog sets date, time, room, and examiner; a clash must be
 * explicitly acknowledged.
 */
class SaveDefenseRequest extends FormRequest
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
            'application_id' => ['sometimes', 'integer', 'exists:applications,id'],
            'scheduled_date' => ['required', 'date'],
            'starts_at' => ['required', 'date_format:H:i'],
            'room' => ['required', 'string', 'max:120'],
            'examiner_external_person_id' => ['required', 'integer', 'exists:external_people,id'],
            'acknowledge_conflict' => ['sometimes', 'boolean'],
        ];
    }
}
