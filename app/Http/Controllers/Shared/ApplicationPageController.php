<?php

namespace App\Http\Controllers\Shared;

use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Http\Controllers\Kaprog\ApplicationVerificationController;
use App\Http\Controllers\Student\ApplicationController as StudentApplicationController;
use Illuminate\Http\Request;
use Inertia\Response;

/**
 * `/pengajuan` is one URL for two roles (DESIGN -> Navigasi). Kaprog gets the
 * verification queue; every other role is refused.
 */
class ApplicationPageController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $role = Role::tryFrom((string) session('active_role'));

        abort_if($role === null, 403);

        return match ($role) {
            Role::Siswa => app(StudentApplicationController::class)->index($request),
            Role::Kaprog => app(ApplicationVerificationController::class)->index($request),
            default => abort(403),
        };
    }
}
