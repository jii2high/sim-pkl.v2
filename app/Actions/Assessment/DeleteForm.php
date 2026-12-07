<?php

namespace App\Actions\Assessment;

use App\Models\AssessmentForm;
use App\Models\AssessmentItem;
use App\Models\AssessmentSection;
use App\Models\GradingSchemeComponent;
use App\Services\Support\AuditLogger;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * BR-44: a form can be removed only while it is unlocked, unused by any
 * submission, and not referenced by a grading scheme. Items and sections are
 * deleted in order because the foreign keys use ON DELETE RESTRICT.
 */
final class DeleteForm
{
    public function __construct(private readonly AuditLogger $audit) {}

    public function handle(AssessmentForm $form): void
    {
        if ($form->is_template) {
            throw ValidationException::withMessages([
                'form' => 'Template sekolah tidak dapat dihapus.',
            ]);
        }

        if ($form->locked_at !== null) {
            throw ValidationException::withMessages([
                'form' => 'Formulir terkunci karena sudah ada penilaian; duplikat untuk mengubah.',
            ]);
        }

        if ($form->submissions()->exists()) {
            throw ValidationException::withMessages([
                'form' => 'Formulir sudah punya penilaian dan tidak dapat dihapus.',
            ]);
        }

        if (GradingSchemeComponent::query()->where('form_id', $form->id)->exists()) {
            throw ValidationException::withMessages([
                'form' => 'Formulir dipakai di Skema penilaian; hapus komponennya lebih dulu.',
            ]);
        }

        DB::transaction(function () use ($form): void {
            // Provenance of copies must not block the delete (the FK is RESTRICT).
            AssessmentForm::query()
                ->where('duplicated_from_form_id', $form->id)
                ->update(['duplicated_from_form_id' => null]);

            AssessmentItem::query()->where('form_id', $form->id)->delete();
            AssessmentSection::query()->where('form_id', $form->id)->delete();

            $this->audit->log(
                action: 'assessment.form.deleted',
                subjectType: AssessmentForm::class,
                subjectId: $form->id,
                old: [
                    'title' => $form->title,
                    'major_id' => $form->major_id,
                    'academic_year_id' => $form->academic_year_id,
                ],
            );

            $form->delete();
        }, 3);
    }
}
