<?php

namespace App\Http\Controllers\Hubin\MasterData;

use App\Actions\Academic\AssignStaff;
use App\Actions\Academic\EndStaffAssignment;
use App\Actions\Academic\SaveClass;
use App\Actions\Academic\SaveJurusan;
use App\Enums\CompanyProposalStatus;
use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Http\Requests\Academic\AssignStaffRequest;
use App\Http\Requests\Academic\SaveClassRequest;
use App\Http\Requests\Academic\SaveJurusanRequest;
use App\Http\Resources\Academic\AcademicYearResource;
use App\Http\Resources\Academic\ClassroomResource;
use App\Http\Resources\Academic\MajorResource;
use App\Http\Resources\Academic\StaffAssignmentResource;
use App\Http\Resources\Company\CompanyProposalResource;
use App\Http\Resources\Company\CompanyResource;
use App\Http\Resources\Company\ExternalPersonResource;
use App\Models\AcademicStaffAssignment;
use App\Models\AcademicYear;
use App\Models\Classroom;
use App\Models\Company;
use App\Models\CompanyProposal;
use App\Models\ExternalPerson;
use App\Models\Major;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Master Data tab Akademik (DESIGN -> Hubin, Master Data). One page serves every
 * role; Walas/Kaprog/teacher are assignments, not separate screens (K3).
 */
class AcademicController extends Controller
{
    public function index(Request $request): Response
    {
        $majors = Major::query()->orderBy('name')->get();

        $classrooms = Classroom::query()
            ->with(['major', 'academicYear'])
            ->orderBy('name')
            ->get();

        $years = AcademicYear::query()
            ->withCount('classrooms')
            ->orderByDesc('starts_on')
            ->get();

        $assignments = AcademicStaffAssignment::query()
            ->with(['user', 'major', 'classroom', 'academicYear'])
            ->orderByDesc('starts_at')
            ->get();

        $staff = User::query()
            ->where('is_active', true)
            ->whereDoesntHave('roles', fn ($query) => $query->where('name', Role::Siswa->value))
            ->orderBy('name')
            ->get(['id', 'name', 'email'])
            ->map(fn (User $user): array => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
            ])
            ->all();

        $companies = Company::query()
            ->with(['periods.academicYear', 'contacts.externalPerson'])
            ->withCount(['periods', 'contacts'])
            ->orderBy('name')
            ->get();

        $signers = ExternalPerson::query()
            ->whereHas('companyContacts')
            ->with('companyContacts.company')
            ->orderBy('full_name')
            ->get();

        $examiners = ExternalPerson::query()
            ->whereDoesntHave('companyContacts')
            ->orderBy('full_name')
            ->get();

        $tab = (string) $request->query('tab', 'akademik');

        $pendingProposals = CompanyProposal::query()
            ->with(['student.user', 'academicYear'])
            ->where('status', CompanyProposalStatus::Menunggu->value)
            ->latest('id')
            ->get();

        $reviewedProposals = CompanyProposal::query()
            ->with(['student.user', 'academicYear'])
            ->whereIn('status', [
                CompanyProposalStatus::Divalidasi->value,
                CompanyProposalStatus::Ditolak->value,
            ])
            ->latest('id')
            ->limit(50)
            ->get();

        return Inertia::render('hubin/master-data/index', [
            'tab' => in_array($tab, ['akademik', 'perusahaan', 'signer', 'penguji', 'usulan'], true)
                ? $tab
                : 'akademik',
            'majors' => MajorResource::collection($majors),
            'classrooms' => ClassroomResource::collection($classrooms),
            'years' => AcademicYearResource::collection($years),
            'assignments' => StaffAssignmentResource::collection($assignments),
            'staff' => $staff,
            'companies' => CompanyResource::collection($companies),
            'signers' => ExternalPersonResource::collection($signers),
            'examiners' => ExternalPersonResource::collection($examiners),
            'proposals' => CompanyProposalResource::collection($pendingProposals->concat($reviewedProposals)),
        ]);
    }

    public function storeMajor(SaveJurusanRequest $request, SaveJurusan $saveJurusan): RedirectResponse
    {
        $saveJurusan->handle($this->majorPayload($request));

        return $this->saved('Jurusan disimpan.');
    }

    public function updateMajor(
        SaveJurusanRequest $request,
        SaveJurusan $saveJurusan,
        Major $major,
    ): RedirectResponse {
        $saveJurusan->handle($this->majorPayload($request), $major);

        return $this->saved('Jurusan diperbarui.');
    }

    public function storeClass(SaveClassRequest $request, SaveClass $saveClass): RedirectResponse
    {
        $saveClass->handle($this->classPayload($request));

        return $this->saved('Kelas disimpan.');
    }

    public function updateClass(
        SaveClassRequest $request,
        SaveClass $saveClass,
        Classroom $classroom,
    ): RedirectResponse {
        $saveClass->handle($this->classPayload($request), $classroom);

        return $this->saved('Kelas diperbarui.');
    }

    public function storeAssignment(AssignStaffRequest $request, AssignStaff $assignStaff): RedirectResponse
    {
        $assignStaff->handle($this->assignmentPayload($request));

        return $this->saved('Penugasan staf disimpan.');
    }

    public function endAssignment(
        AcademicStaffAssignment $assignment,
        EndStaffAssignment $endStaffAssignment,
    ): RedirectResponse {
        $endStaffAssignment->handle($assignment);

        return $this->saved('Penugasan diakhiri.');
    }

    private function saved(string $message): RedirectResponse
    {
        Inertia::flash('toast', ['type' => 'success', 'message' => $message]);

        return back();
    }

    /**
     * @return array{code: string, name: string, is_active?: bool}
     */
    private function majorPayload(SaveJurusanRequest $request): array
    {
        $data = $request->validated();
        $payload = [
            'code' => (string) $data['code'],
            'name' => (string) $data['name'],
        ];

        if (array_key_exists('is_active', $data)) {
            $payload['is_active'] = (bool) $data['is_active'];
        }

        return $payload;
    }

    /**
     * @return array{academic_year_id: int, major_id: int, name: string, grade_level: int|null, is_active?: bool}
     */
    private function classPayload(SaveClassRequest $request): array
    {
        $data = $request->validated();
        $payload = [
            'academic_year_id' => (int) $data['academic_year_id'],
            'major_id' => (int) $data['major_id'],
            'name' => (string) $data['name'],
            'grade_level' => isset($data['grade_level']) ? (int) $data['grade_level'] : null,
        ];

        if (array_key_exists('is_active', $data)) {
            $payload['is_active'] = (bool) $data['is_active'];
        }

        return $payload;
    }

    /**
     * @return array{academic_year_id: int, user_id: int, assignment_role: string, major_id?: int, classroom_id?: int, starts_at?: string}
     */
    private function assignmentPayload(AssignStaffRequest $request): array
    {
        $data = $request->validated();
        $payload = [
            'academic_year_id' => (int) $data['academic_year_id'],
            'user_id' => (int) $data['user_id'],
            'assignment_role' => (string) $data['assignment_role'],
        ];

        if (isset($data['major_id'])) {
            $payload['major_id'] = (int) $data['major_id'];
        }

        if (isset($data['classroom_id'])) {
            $payload['classroom_id'] = (int) $data['classroom_id'];
        }

        if (isset($data['starts_at'])) {
            $payload['starts_at'] = (string) $data['starts_at'];
        }

        return $payload;
    }
}
