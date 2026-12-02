<?php

namespace App\Http\Requests\Report;

use Illuminate\Foundation\Http\FormRequest;

/**
 * BR-72: every digital internal signature re-enters the current password. The
 * active role's step permission is enforced by the route middleware.
 */
class ApproveStepRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->canApprove();
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'current_password' => ['required', 'string'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'current_password.required' => 'Masukkan kata sandi untuk menandatangani.',
        ];
    }

    private function canApprove(): bool
    {
        $user = $this->user();

        if ($user === null) {
            return false;
        }

        return $user->can('report.approve.step1')
            || $user->can('report.approve.step2')
            || $user->can('report.approve.step5');
    }
}
