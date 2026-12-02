<?php

namespace App\Http\Controllers\Kaprog;

use App\Enums\LetterType;
use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Http\Resources\Letter\SupervisorLetterResource;
use App\Http\Resources\Letter\VisitationLetterResource;
use App\Models\CompanyPeriod;
use App\Models\Letter;
use App\Models\SupervisorAssignment;
use App\Models\User;
use App\Services\Scope\VisibleTo;
use App\Services\Settings\SettingsRepository;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Kaprog Surat Tugas (M5.2, M5.4): the assignment letters for the Kaprog's
 * majors plus the visitation form. The teacher picker is limited to teachers
 * with an active supervision at the chosen company.
 */
class AssignmentLetterController extends Controller
{
    public function index(Request $request, SettingsRepository $settings): Response
    {
        /** @var User $user */
        $user = $request->user();
        $scope = new VisibleTo($user, Role::Kaprog);
        $majorIds = $scope->majorIds();

        $letters = Letter::query()
            ->where('letter_type', LetterType::TugasPembimbing->value)
            ->whereHas('items.application', fn ($query) => $query
                ->whereIn('major_id', $majorIds))
            ->with([
                'companyPeriod.company',
                'supervisorUser',
                'items.application.student.user',
                'items.application.classroom',
            ])
            ->latest('id')
            ->get();

        $visitations = Letter::query()
            ->where('letter_type', LetterType::TugasVisitasi->value)
            ->whereHas('items.application', fn ($query) => $query
                ->whereIn('major_id', $majorIds))
            ->with([
                'companyPeriod.company',
                'supervisorUser',
                'documents.file',
                'items.application.student.user',
                'items.application.classroom',
            ])
            ->latest('id')
            ->get();

        $periodIds = $scope->applications()->select('company_period_id');

        $companies = CompanyPeriod::query()
            ->whereIn('id', $periodIds)
            ->with('company')
            ->orderBy('id')
            ->get()
            ->map(fn (CompanyPeriod $period): array => [
                'id' => $period->id,
                'name' => $period->company->name,
                'address' => $period->company->address,
            ])
            ->values();

        $visitationTeachers = SupervisorAssignment::query()
            ->whereNull('ended_at')
            ->whereHas('application', fn ($query) => $query
                ->whereIn('major_id', $majorIds))
            ->with(['teacherUser:id,name', 'application:id,company_period_id'])
            ->get()
            ->map(fn (SupervisorAssignment $assignment): array => [
                'company_period_id' => $assignment->application->company_period_id,
                'teacher' => [
                    'id' => $assignment->teacher_user_id,
                    'name' => $assignment->teacherUser?->name,
                ],
            ])
            ->unique(fn (array $row): string => $row['company_period_id'].'-'.$row['teacher']['id'])
            ->values();

        return Inertia::render('kaprog/surat-tugas/index', [
            'tab' => (string) $request->query('tab', 'pembimbing'),
            'letters' => SupervisorLetterResource::collection($letters)->resolve($request),
            'visitations' => VisitationLetterResource::collection($visitations)->resolve($request),
            'visitation_companies' => $companies,
            'visitation_teachers' => $visitationTeachers,
            'visit_validity_days' => $settings->int('visit_validity_days'),
        ]);
    }
}
