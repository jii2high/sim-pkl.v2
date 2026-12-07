<?php

namespace App\Actions\Assessment;

use App\Enums\Role;
use App\Models\GradingScheme;
use App\Models\User;
use App\Services\Grading\SchemeValidator;
use App\Services\Scope\VisibleTo;
use App\Services\Support\AuditLogger;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * BR-46: one published scheme per major + period. Publishing validates the
 * weights and forms, archives the previous published scheme in the same scope,
 * and sets `published_at`. A locked scheme cannot be republished (M7.5).
 */
final class PublishScheme
{
    public function __construct(
        private readonly SchemeValidator $validator,
        private readonly AuditLogger $audit,
    ) {}

    public function handle(GradingScheme $scheme, User $actor): GradingScheme
    {
        $this->assertMajorInScope($actor, $scheme->major_id);

        return DB::transaction(function () use ($scheme): GradingScheme {
            $scheme = GradingScheme::query()->lockForUpdate()->findOrFail($scheme->id);

            if ($scheme->locked_at !== null) {
                throw ValidationException::withMessages([
                    'status' => 'Skema terkunci karena sudah ada nilai akhir; duplikat untuk mengubah.',
                ]);
            }

            $this->validator->validateScheme($scheme);

            GradingScheme::query()
                ->where('major_id', $scheme->major_id)
                ->where('academic_year_id', $scheme->academic_year_id)
                ->where('status', 'published')
                ->whereKeyNot($scheme->id)
                ->lockForUpdate()
                ->get()
                ->each(function (GradingScheme $old): void {
                    $old->status = 'archived';
                    $old->save();
                });

            $oldStatus = $scheme->status;

            $scheme->status = 'published';
            $publishedAt = now();
            $scheme->fill(['published_at' => $publishedAt->toDateTimeString()])->save();

            $this->audit->log(
                action: 'grading_scheme.published',
                subjectType: GradingScheme::class,
                subjectId: $scheme->id,
                old: ['status' => $oldStatus],
                new: ['status' => 'published', 'published_at' => $publishedAt->toIso8601String()],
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
}
