<?php

namespace App\Http\Requests\Settings;

use App\Services\Documents\LetterNumberFormatter;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

/**
 * BR-80 numeric bounds and the three letter-number formats. Each field is
 * `sometimes` so the page can submit one group at a time; the controller only
 * forwards the keys that were actually sent.
 */
class UpdateSettingsRequest extends FormRequest
{
    /**
     * @var list<string>
     */
    public const FORMAT_KINDS = ['pengantar', 'tugas', 'keterangan'];

    public function authorize(): bool
    {
        return $this->user()?->can('settings.manage') === true;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        $rules = [];

        foreach ($this->integerKeys() as $key => $spec) {
            $rules[$key] = [
                'sometimes',
                'required',
                'integer',
                'min:'.(int) $spec['min'],
                'max:'.(int) $spec['max'],
            ];
        }

        foreach (self::FORMAT_KINDS as $kind) {
            $rules['format_'.$kind] = ['sometimes', 'required', 'string', 'max:200'];
        }

        return $rules;
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    public function integerKeys(): array
    {
        $keys = [];

        foreach ((array) config('settings', []) as $key => $spec) {
            if (! is_array($spec) || ($spec['int'] ?? false) !== true) {
                continue;
            }

            // Managed by UploadPrincipalSignature, never typed as free text.
            if ($key === 'principal_scan_file_id') {
                continue;
            }

            $keys[$key] = $spec;
        }

        return $keys;
    }

    /**
     * @return list<string>
     */
    public function formatKinds(): array
    {
        return self::FORMAT_KINDS;
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $formatter = app(LetterNumberFormatter::class);
            $data = $validator->getData();

            foreach (self::FORMAT_KINDS as $kind) {
                $field = 'format_'.$kind;

                if (! isset($data[$field])) {
                    continue;
                }

                $format = (string) $data[$field];

                foreach ($formatter->validate($format) as $message) {
                    $validator->errors()->add($field, $message);
                }
            }
        });
    }
}
