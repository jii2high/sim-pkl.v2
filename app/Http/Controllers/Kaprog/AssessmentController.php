<?php

namespace App\Http\Controllers\Kaprog;

use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Http\Resources\Assessment\AssessmentFormResource;
use App\Http\Resources\Assessment\GradingSchemeResource;
use App\Models\AcademicYear;
use App\Models\AssessmentForm;
use App\Models\GradingScheme;
use App\Models\Major;
use App\Models\User;
use App\Services\Scope\VisibleTo;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Kaprog Penilaian (DESIGN -> Kaprog, Penilaian): the Formulir and Skema tabs.
 * Only the Kaprog's own majors are visible; templates are read-only examples.
 */
class AssessmentController extends Controller
{
    public function index(Request $request): Response
    {
        $role = Role::tryFrom((string) session('active_role'));

        abort_unless($role === Role::Kaprog, 403);

        /** @var User $user */
        $user = $request->user();
        $majorIds = (new VisibleTo($user, $role))->majorIds();

        $forms = AssessmentForm::query()
            ->whereIn('major_id', $majorIds)
            ->with(['major', 'academicYear', 'sections.items'])
            ->withCount('submissions')
            ->orderBy('major_id')
            ->orderByDesc('is_template')
            ->orderBy('assessor_type')
            ->orderByDesc('id')
            ->get();

        $tab = $request->string('tab', 'formulir')->toString();

        $schemes = GradingScheme::query()
            ->whereIn('major_id', $majorIds)
            ->with(['major', 'academicYear', 'components.form'])
            ->withCount('finalGrades')
            ->orderBy('major_id')
            ->orderByDesc('id')
            ->get();

        return Inertia::render('kaprog/assessment/index', [
            'tab' => in_array($tab, ['formulir', 'skema'], true) ? $tab : 'formulir',
            'majors' => Major::query()
                ->whereIn('id', $majorIds)
                ->orderBy('name')
                ->get(['id', 'code', 'name']),
            'years' => AcademicYear::query()
                ->orderByDesc('starts_on')
                ->get(['id', 'name', 'is_current']),
            'forms' => AssessmentFormResource::collection($forms),
            'selectedFormId' => $request->integer('form') ?: null,
            'schemes' => GradingSchemeResource::collection($schemes),
            'selectedSchemeId' => $request->integer('scheme') ?: null,
        ]);
    }
}
