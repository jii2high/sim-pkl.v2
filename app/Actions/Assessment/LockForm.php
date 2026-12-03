<?php

namespace App\Actions\Assessment;

use App\Models\AssessmentForm;
use App\Services\Support\AuditLogger;
use Illuminate\Support\Facades\DB;

/**
 * BR-44, AC-32: the first submitted assessment locks the form structure. The
 * action is idempotent so several submissions in one link remain safe.
 */
final class LockForm
{
    public function __construct(private readonly AuditLogger $audit) {}

    public function handle(AssessmentForm $form): AssessmentForm
    {
        return DB::transaction(function () use ($form): AssessmentForm {
            $locked = AssessmentForm::query()->lockForUpdate()->findOrFail($form->id);

            if ($locked->locked_at !== null) {
                return $locked;
            }

            $locked->forceFill(['locked_at' => now()])->save();

            $this->audit->log(
                action: 'assessment.form_locked',
                subjectType: AssessmentForm::class,
                subjectId: $locked->id,
            );

            return $locked;
        }, 3);
    }
}
