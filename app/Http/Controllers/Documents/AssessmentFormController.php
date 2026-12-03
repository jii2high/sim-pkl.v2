<?php

namespace App\Http\Controllers\Documents;

use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Models\Application;
use App\Models\AssessmentForm;
use App\Models\User;
use App\Services\Documents\LetterRenderer;
use App\Services\Grading\AssessmentFormPrinter;
use App\Services\Scope\VisibleTo;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * BR-98, AC-79: print one student's assessment form as a PDF (streamed, never
 * stored). Hubin spans the whole school; every other role is narrowed by
 * `VisibleTo` so an out-of-scope student answers 404.
 */
class AssessmentFormController extends Controller
{
    public function print(
        Request $request,
        Application $application,
        AssessmentForm $form,
        AssessmentFormPrinter $printer,
        LetterRenderer $renderer,
    ): Response {
        $role = Role::tryFrom((string) session('active_role'));

        abort_if($role === null, 403);

        /** @var User $user */
        $user = $request->user();

        $this->assertScope($user, $role, $application);

        abort_unless(
            $form->major_id === $application->major_id
                && $form->academic_year_id === $application->academic_year_id,
            404,
        );

        $pdf = $renderer->render('letters.formulir-penilaian', $printer->data($application, $form));

        return response($pdf, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="formulir-penilaian.pdf"',
        ]);
    }

    private function assertScope(User $user, Role $role, Application $application): void
    {
        if ($role === Role::Hubin) {
            return;
        }

        abort_unless(
            (new VisibleTo($user, $role))->applications()->whereKey($application->id)->exists(),
            404,
        );
    }
}
