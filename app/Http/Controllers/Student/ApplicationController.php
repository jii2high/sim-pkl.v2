<?php

namespace App\Http\Controllers\Student;

use App\Actions\Application\CancelApplication;
use App\Actions\Application\MarkLetterDelivered;
use App\Actions\Application\ReviseApplication;
use App\Actions\Application\SubmitApplication;
use App\Actions\Application\UploadCompanyReply;
use App\Enums\ApplicationStatus;
use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Http\Requests\Application\SubmitApplicationRequest;
use App\Http\Requests\Application\UploadCompanyReplyRequest;
use App\Http\Resources\Application\ApplicationDetailResource;
use App\Http\Resources\Application\ApplicationResource;
use App\Http\Resources\Company\CompanyProposalResource;
use App\Models\AcademicYear;
use App\Models\Application;
use App\Models\CompanyProposal;
use App\Models\Student;
use App\Models\User;
use App\Services\Scope\VisibleTo;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Student application list, detail, and the three writes that belong to the
 * student (submit, revise, cancel). Every read goes through `VisibleTo`, so
 * another student's id answers 404.
 */
class ApplicationController extends Controller
{
    public function index(Request $request): Response
    {
        $scope = $this->scope($request);
        $inactive = ApplicationStatus::inactiveValues();

        $relations = [
            'companyPeriod.company',
            'major',
            'classroom',
            'histories' => fn ($query) => $query
                ->whereIn('action', ['kaprog_rejected', 'walas_rejected'])
                ->latest('id'),
        ];

        $current = $scope->applications()
            ->with($relations)
            ->whereNotIn('status', $inactive)
            ->latest('id')
            ->first();

        $history = $scope->applications()
            ->with($relations)
            ->whereIn('status', $inactive)
            ->latest('id')
            ->paginate(10)
            ->withQueryString();

        $year = AcademicYear::query()->where('is_current', true)->first();
        $studentId = Student::query()
            ->where('user_id', $request->user()?->id)
            ->value('id');

        $proposals = $year === null || $studentId === null
            ? collect()
            : CompanyProposal::query()
                ->where('student_id', (int) $studentId)
                ->where('academic_year_id', $year->id)
                ->with('academicYear')
                ->latest('id')
                ->get();

        return Inertia::render('student/applications/index', [
            'current' => $current === null ? null : new ApplicationResource($current),
            'history' => ApplicationResource::collection($history),
            'proposals' => CompanyProposalResource::collection($proposals),
            'canCreate' => $current === null,
        ]);
    }

    public function show(Request $request, int $application): Response
    {
        $model = $this->find($request, $application);

        Gate::authorize('view', $model);

        return Inertia::render('student/applications/show', [
            'application' => new ApplicationDetailResource($model),
        ]);
    }

    public function store(SubmitApplicationRequest $request, SubmitApplication $submit): RedirectResponse
    {
        $application = $submit->handle($request->integer('company_period_id'));

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Pengajuan dikirim ke Kaprog untuk diverifikasi.',
        ]);

        return to_route('applications.show', $application->id);
    }

    public function revise(
        Request $request,
        int $application,
        ReviseApplication $revise,
    ): RedirectResponse {
        $model = $this->find($request, $application);

        Gate::authorize('revise', $model);

        $revise->handle($model);

        Inertia::flash('toast', [
            'type' => 'info',
            'message' => 'Pengajuan dikembalikan ke draf. Perbaiki lalu kirim ulang.',
        ]);

        return to_route('applications.show', $model->id);
    }

    public function cancel(
        Request $request,
        int $application,
        CancelApplication $cancel,
    ): RedirectResponse {
        $model = $this->find($request, $application);

        Gate::authorize('cancel', $model);

        $cancel->handle($model);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Pengajuan dibatalkan.',
        ]);

        return to_route('applications.index');
    }

    public function markDelivered(
        Request $request,
        int $application,
        MarkLetterDelivered $markDelivered,
    ): RedirectResponse {
        $model = $this->find($request, $application);

        Gate::authorize('markDelivered', $model);

        $markDelivered->handle($model);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Surat ditandai sudah diserahkan ke perusahaan.',
        ]);

        return back();
    }

    public function uploadReply(
        UploadCompanyReplyRequest $request,
        int $application,
        UploadCompanyReply $upload,
    ): RedirectResponse {
        $model = $this->find($request, $application);

        Gate::authorize('uploadReply', $model);

        /** @var UploadedFile $file */
        $file = $request->file('file');

        $upload->handle($model, $file);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Surat balasan perusahaan diunggah.',
        ]);

        return back();
    }

    private function find(Request $request, int $application): Application
    {
        return $this->scope($request)->applications()
            ->with([
                'companyPeriod.company',
                'major',
                'classroom',
                'student.user',
                'histories' => fn ($query) => $query->orderBy('id')->with('actorUser'),
                'introductionGroupMember.group.members',
            ])
            ->findOrFail($application);
    }

    private function scope(Request $request): VisibleTo
    {
        $role = Role::tryFrom((string) session('active_role'));

        abort_if($role === null, 403);

        /** @var User $user */
        $user = $request->user();

        return new VisibleTo($user, $role);
    }
}
