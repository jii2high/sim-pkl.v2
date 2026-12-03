<?php

namespace App\Http\Controllers\Kaprog\Assessment;

use App\Actions\Assessment\DuplicateScheme;
use App\Actions\Assessment\PublishScheme;
use App\Actions\Assessment\SaveScheme;
use App\Http\Controllers\Controller;
use App\Http\Requests\Assessment\DuplicateSchemeRequest;
use App\Http\Requests\Assessment\SaveSchemeRequest;
use App\Models\GradingScheme;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;

/**
 * BR-46: write side of the Skema tab. Publishing is separate from saving so a
 * draft can be edited freely while the live scheme stays unchanged.
 */
class SchemeController extends Controller
{
    public function store(SaveSchemeRequest $request, SaveScheme $save): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();

        $scheme = $save->handle($this->payload($request->validated()), $actor);

        return $this->saved($scheme, 'Skema disimpan sebagai draf.');
    }

    public function update(
        SaveSchemeRequest $request,
        GradingScheme $scheme,
        SaveScheme $save,
    ): RedirectResponse {
        /** @var User $actor */
        $actor = $request->user();

        $scheme = $save->handle($this->payload($request->validated()), $actor, $scheme);

        return $this->saved($scheme, 'Skema diperbarui.');
    }

    public function publish(
        GradingScheme $scheme,
        PublishScheme $publish,
    ): RedirectResponse {
        /** @var User $actor */
        $actor = request()->user();

        $scheme = $publish->handle($scheme, $actor);

        return $this->saved($scheme, 'Skema diterbitkan.');
    }

    public function duplicate(
        DuplicateSchemeRequest $request,
        GradingScheme $scheme,
        DuplicateScheme $duplicate,
    ): RedirectResponse {
        /** @var User $actor */
        $actor = $request->user();

        $copy = $duplicate->handle($scheme, [
            'major_id' => (int) $request->validated('major_id'),
            'academic_year_id' => (int) $request->validated('academic_year_id'),
        ], $actor);

        return $this->saved($copy, 'Salinan skema dibuat sebagai draf.');
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{
     *     major_id: int, academic_year_id: int, passing_score: string|null,
     *     components: list<array{form_id: int, label: string, weight: string}>
     * }
     */
    private function payload(array $data): array
    {
        $components = [];

        foreach ((array) ($data['components'] ?? []) as $component) {
            if (! is_array($component)) {
                continue;
            }

            $components[] = [
                'form_id' => (int) ($component['form_id'] ?? 0),
                'label' => trim((string) ($component['label'] ?? '')),
                'weight' => (string) ($component['weight'] ?? ''),
            ];
        }

        return [
            'major_id' => (int) $data['major_id'],
            'academic_year_id' => (int) $data['academic_year_id'],
            'passing_score' => $this->nullable($data['passing_score'] ?? null),
            'components' => $components,
        ];
    }

    private function nullable(mixed $value): ?string
    {
        $value = trim((string) $value);

        return $value === '' ? null : $value;
    }

    private function saved(GradingScheme $scheme, string $message): RedirectResponse
    {
        Inertia::flash('toast', ['type' => 'success', 'message' => $message]);

        return to_route('assessment.index', [
            'tab' => 'skema',
            'scheme' => $scheme->id,
        ]);
    }
}
