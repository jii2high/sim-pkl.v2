<?php

namespace App\Http\Controllers\Student;

use App\Actions\Report\UploadFinalReport;
use App\Actions\Report\UploadRevision;
use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Http\Requests\Report\UploadFinalReportRequest;
use App\Http\Requests\Report\UploadRevisionRequest;
use App\Http\Resources\Report\ReportResource;
use App\Models\Application;
use App\Models\Report;
use App\Models\User;
use App\Services\Scope\VisibleTo;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Student Laporan (M6.1): upload the final PDF, follow the 5-TTD stepper, and
 * upload a revision after a reject. The application is always resolved through
 * `VisibleTo`, so a student only ever sees their own report.
 */
class ReportController extends Controller
{
    public function index(Request $request): Response
    {
        $application = $this->currentApplication($request);

        if (! $application instanceof Application) {
            return Inertia::render('student/report/index', [
                'application' => null,
                'report' => null,
            ]);
        }

        $report = $application->report()
            ->with([
                'versions.file',
                'approvals.signerUser',
                'approvals.signerExternalPerson',
                'approvals.signedVersion',
            ])
            ->first();

        return Inertia::render('student/report/index', [
            'application' => [
                'id' => $application->id,
                'status' => $application->status->value,
                'company' => $application->companyPeriod->company->name,
            ],
            'report' => $report instanceof Report ? new ReportResource($report) : null,
        ]);
    }

    public function store(UploadFinalReportRequest $request, UploadFinalReport $upload): RedirectResponse
    {
        $application = $this->currentApplicationOrFail($request);

        /** @var UploadedFile $file */
        $file = $request->file('file');

        $upload->handle($application, $file);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Laporan final diunggah. Menunggu tanda tangan Guru Pembimbing.',
        ]);

        return back();
    }

    public function revise(UploadRevisionRequest $request, UploadRevision $upload): RedirectResponse
    {
        $application = $this->currentApplicationOrFail($request);

        /** @var UploadedFile $file */
        $file = $request->file('file');

        $upload->handle($application, $file);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Revisi laporan diunggah. Rantai kembali ke langkah yang menolak.',
        ]);

        return back();
    }

    private function currentApplication(Request $request): ?Application
    {
        return $this->scope($request)->applications()
            ->with('companyPeriod.company')
            ->latest('id')
            ->first();
    }

    private function currentApplicationOrFail(Request $request): Application
    {
        $application = $this->currentApplication($request);

        abort_if(! $application instanceof Application, 404);

        return $application;
    }

    private function scope(Request $request): VisibleTo
    {
        /** @var User $user */
        $user = $request->user();

        return new VisibleTo($user, Role::Siswa);
    }
}
