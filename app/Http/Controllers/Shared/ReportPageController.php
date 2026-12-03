<?php

namespace App\Http\Controllers\Shared;

use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Http\Controllers\Hubin\ReportController as HubinReportController;
use App\Http\Controllers\Kaprog\ReportQueueController;
use App\Http\Controllers\Student\ReportController as StudentReportController;
use App\Services\Support\StuckDetector;
use Illuminate\Http\Request;
use Inertia\Response;

/**
 * `/laporan` is one URL for several roles (DESIGN -> Navigasi). The student and
 * Kaprog screens live in their own controllers; Hubin gets the export/audit
 * tabs from task 8.4.
 */
class ReportPageController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $role = Role::tryFrom((string) session('active_role'));

        abort_if($role === null, 403);

        return match ($role) {
            Role::Siswa => app(StudentReportController::class)->index($request),
            Role::Kaprog => app(ReportQueueController::class)->index($request, app(StuckDetector::class)),
            Role::Hubin => app(HubinReportController::class)->index($request),
            default => abort(403),
        };
    }
}
