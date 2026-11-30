<?php

namespace App\Http\Controllers\Settings;

use App\Actions\Letter\SetLetterCounter;
use App\Actions\Settings\UpdateSettings;
use App\Actions\Settings\UploadPrincipalSignature;
use App\Http\Controllers\Controller;
use App\Http\Requests\Settings\SetLetterCounterRequest;
use App\Http\Requests\Settings\UpdateSettingsRequest;
use App\Http\Requests\Settings\UploadPrincipalSignatureRequest;
use App\Models\AcademicYear;
use App\Models\File;
use App\Models\Letter;
use App\Models\LetterNumberSequence;
use App\Models\User;
use App\Services\Documents\LetterNumberFormatter;
use App\Services\Settings\SettingsRepository;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\UploadedFile;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Hubin Pengaturan (DESIGN -> Hubin, Pengaturan; BR-80). Every group posts to
 * its own endpoint; values only ever apply to work created afterwards because
 * issued letters snapshot their number and settings are read per action.
 */
class SettingsController extends Controller
{
    public function __construct(
        private readonly SettingsRepository $settings,
        private readonly LetterNumberFormatter $formatter,
    ) {}

    public function edit(): Response
    {
        $values = $this->settings->all();
        $year = AcademicYear::query()->where('is_current', true)->first();
        $sequence = $year instanceof AcademicYear
            ? LetterNumberSequence::query()->where('academic_year_id', $year->id)->first()
            : null;
        $lastUsed = $year instanceof AcademicYear
            ? (int) Letter::query()->where('academic_year_id', $year->id)->max('sequence_no')
            : 0;
        $next = $sequence instanceof LetterNumberSequence ? $sequence->last_number : 0;

        $signature = null;

        if (is_int($values['principal_scan_file_id'] ?? null)) {
            $file = File::query()->find($values['principal_scan_file_id']);

            if ($file instanceof File) {
                $signature = [
                    'name' => $file->original_name,
                    'url' => route('files.show', ['file' => $file->uuid]),
                    'uploadedAt' => $file->created_at?->toIso8601String(),
                ];
            }
        }

        return Inertia::render('settings/index', [
            'values' => $this->editableValues($values),
            'limits' => $this->limits(),
            'formats' => $this->formats($values, max($next, $lastUsed) + 1),
            'signature' => $signature,
            'counter' => [
                'academicYear' => $year?->name,
                'lastNumber' => $next,
                'lastUsedNumber' => $lastUsed,
            ],
        ]);
    }

    public function update(UpdateSettingsRequest $request, UpdateSettings $updateSettings): RedirectResponse
    {
        $data = $request->validated();
        $values = [];

        foreach ($request->integerKeys() as $key => $spec) {
            if (array_key_exists($key, $data)) {
                $values[$key] = (int) $data[$key];
            }
        }

        foreach (UpdateSettingsRequest::FORMAT_KINDS as $kind) {
            $field = 'format_'.$kind;

            if (isset($data[$field])) {
                $values['letter_number_format.'.$kind] = (string) $data[$field];
            }
        }

        /** @var User $user */
        $user = $request->user();
        $changed = $updateSettings->handle($values, $user->id);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => $changed === 0
                ? 'Tidak ada pengaturan yang berubah.'
                : 'Pengaturan disimpan.',
        ]);

        return back();
    }

    public function uploadSignature(
        UploadPrincipalSignatureRequest $request,
        UploadPrincipalSignature $uploadPrincipalSignature,
    ): RedirectResponse {
        /** @var User $user */
        $user = $request->user();
        /** @var UploadedFile $file */
        $file = $request->file('signature');

        $uploadPrincipalSignature->handle($file, $user);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Scan tanda tangan Kepala Sekolah disimpan.',
        ]);

        return back();
    }

    public function setCounter(
        SetLetterCounterRequest $request,
        SetLetterCounter $setLetterCounter,
    ): RedirectResponse {
        $setLetterCounter->handle(
            (int) $request->validated('next_number'),
            is_string($request->validated('reason')) ? $request->validated('reason') : null,
        );

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Penghitung nomor surat diperbarui.',
        ]);

        return back();
    }

    /**
     * @param  array<string, mixed>  $values
     * @return array<string, mixed>
     */
    private function editableValues(array $values): array
    {
        $editable = [];

        foreach ($this->limits() as $key => $limit) {
            $editable[$key] = $values[$key] ?? null;
        }

        foreach (UpdateSettingsRequest::FORMAT_KINDS as $kind) {
            $key = 'letter_number_format.'.$kind;
            $editable[$key] = $values[$key] ?? null;
        }

        return $editable;
    }

    /**
     * @return array<string, array{label: string, min: int, max: int}>
     */
    private function limits(): array
    {
        $limits = [];

        foreach ((array) config('settings', []) as $key => $spec) {
            if (! is_array($spec) || ($spec['int'] ?? false) !== true || $key === 'principal_scan_file_id') {
                continue;
            }

            $limits[$key] = [
                'label' => (string) ($spec['label'] ?? $key),
                'min' => (int) ($spec['min'] ?? 0),
                'max' => (int) ($spec['max'] ?? PHP_INT_MAX),
            ];
        }

        return $limits;
    }

    /**
     * @param  array<string, mixed>  $values
     * @return array<string, array{value: string|null, example: string}>
     */
    private function formats(array $values, int $sequence): array
    {
        $formats = [];

        foreach (UpdateSettingsRequest::FORMAT_KINDS as $kind) {
            $key = 'letter_number_format.'.$kind;
            $format = is_string($values[$key] ?? null) ? $values[$key] : null;

            $formats[$kind] = [
                'value' => $format,
                'example' => $format !== null ? $this->formatter->render($format, $sequence) : '',
            ];
        }

        return $formats;
    }
}
