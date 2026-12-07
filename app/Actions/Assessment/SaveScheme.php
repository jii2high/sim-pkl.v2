<?php

namespace App\Actions\Assessment;

use App\Enums\Role;
use App\Models\GradingScheme;
use App\Models\GradingSchemeComponent;
use App\Models\User;
use App\Services\Grading\SchemeValidator;
use App\Services\Scope\VisibleTo;
use App\Services\Support\AuditLogger;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * BR-46: create or replace a grading scheme while it is unlocked. The scope
 * (major + period) is fixed after creation; another scope is reached through
 * DuplicateScheme. Publishing is a separate action so a draft never goes live
 * by accident.
 */
final class SaveScheme
{
    public function __construct(
        private readonly SchemeValidator $validator,
        private readonly AuditLogger $audit,
    ) {}

    /**
     * @param  array{
     *     major_id: int, academic_year_id: int, passing_score?: string|null,
     *     components: list<array{form_id: int, label: string, weight: int|float|string}>
     * }  $data
     */
    public function handle(array $data, User $actor, ?GradingScheme $scheme = null): GradingScheme
    {
        $this->assertMajorInScope($actor, (int) $data['major_id']);

        return DB::transaction(function () use ($data, $actor, $scheme): GradingScheme {
            if ($scheme instanceof GradingScheme) {
                $scheme = GradingScheme::query()->lockForUpdate()->findOrFail($scheme->id);

                if ($scheme->locked_at !== null) {
                    throw ValidationException::withMessages([
                        'passing_score' => 'Skema terkunci karena sudah ada nilai akhir; duplikat untuk mengubah.',
                    ]);
                }

                $this->assertMajorInScope($actor, $scheme->major_id);

                $old = $scheme->only(['passing_score', 'status']);
                $scheme->fill([
                    'passing_score' => $this->nullable($data['passing_score'] ?? null),
                ])->save();
            } else {
                $old = null;
                $scheme = GradingScheme::query()->create([
                    'major_id' => (int) $data['major_id'],
                    'academic_year_id' => (int) $data['academic_year_id'],
                    'status' => 'draft',
                    'passing_score' => $this->nullable($data['passing_score'] ?? null),
                    'created_by' => $actor->id,
                ]);
            }

            $this->validator->validate(
                $scheme->major_id,
                $scheme->academic_year_id,
                $data['components'],
            );

            GradingSchemeComponent::query()->where('scheme_id', $scheme->id)->delete();

            foreach ($data['components'] as $index => $component) {
                GradingSchemeComponent::query()->create([
                    'scheme_id' => $scheme->id,
                    'form_id' => (int) $component['form_id'],
                    'label' => trim((string) $component['label']),
                    'weight' => (string) $component['weight'],
                    'sort_order' => $index,
                ]);
            }

            $this->audit->log(
                action: 'grading_scheme.saved',
                subjectType: GradingScheme::class,
                subjectId: $scheme->id,
                old: $old,
                new: $scheme->only(['passing_score', 'status']),
            );

            return $scheme->fresh(['major', 'academicYear', 'components.form']);
        }, 3);
    }

    private function assertMajorInScope(User $actor, int $majorId): void
    {
        $role = Role::tryFrom((string) session('active_role'));

        abort_unless($role === Role::Kaprog, 403);

        abort_unless(
            in_array($majorId, (new VisibleTo($actor, $role))->managedMajorIds(), true),
            404,
        );
    }

    private function nullable(mixed $value): ?string
    {
        $value = trim((string) $value);

        return $value === '' ? null : $value;
    }
}
