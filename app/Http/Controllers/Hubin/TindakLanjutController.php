<?php

namespace App\Http\Controllers\Hubin;

use App\Actions\External\ExternalSignerResolver;
use App\Enums\ApprovalStep;
use App\Enums\ReportStatus;
use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Models\ExternalPerson;
use App\Models\Report;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Hubin Tindak Lanjut (M6.3/M6.4): the Link Eksternal tab lists external
 * people and their active links; the Fallback TTD tab lists external steps that
 * Hubin can sign with wet-signature proof. Task 8.2 adds Step Eksternal Macet.
 */
class TindakLanjutController extends Controller
{
    public function index(Request $request, ExternalSignerResolver $resolver): Response
    {
        abort_unless(Role::tryFrom((string) session('active_role')) === Role::Hubin, 403);

        $people = ExternalPerson::query()
            ->where('is_active', true)
            ->with(['externalAccessLinks' => fn (HasMany $query): HasMany => $query
                ->whereNull('revoked_at')
                ->where('expires_at', '>', now())
                ->orderByDesc('id')])
            ->orderBy('full_name')
            ->get();

        $reports = Report::query()
            ->where('status', ReportStatus::DalamPengesahan->value)
            ->whereIn('current_step', [
                ApprovalStep::PembimbingIndustri->value,
                ApprovalStep::KepalaIndustri->value,
            ])
            ->with([
                'application.student.user',
                'application.companyPeriod.company',
                'versions',
            ])
            ->orderBy('id')
            ->get()
            ->map(fn (Report $report): array => [
                'id' => $report->id,
                'student' => $report->application->student->user->name,
                'company' => $report->application->companyPeriod->company->name,
                'step_no' => $report->current_step?->value,
                'version_no' => (int) $report->versions->max('version_no'),
                'signer' => $report->current_step instanceof ApprovalStep
                    ? $resolver->forApplication($report->application, $report->current_step)?->full_name
                    : null,
            ])
            ->values()
            ->all();

        return Inertia::render('hubin/tindak-lanjut/index', [
            'tab' => (string) $request->query('tab', 'link'),
            'people' => $people->map(fn (ExternalPerson $person): array => [
                'id' => $person->id,
                'name' => $person->full_name,
                'email' => $person->email,
                'organization' => $person->organization,
                'links' => $person->externalAccessLinks->map(fn ($link): array => [
                    'id' => $link->id,
                    'purpose' => $link->purpose->value,
                    'expires_at' => $link->expires_at->toIso8601String(),
                ])->values()->all(),
            ])->values()->all(),
            'reports' => $reports,
        ]);
    }
}
