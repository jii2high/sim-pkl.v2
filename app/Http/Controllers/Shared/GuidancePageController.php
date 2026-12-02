<?php

namespace App\Http\Controllers\Shared;

use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Http\Controllers\Student\GuidanceController as StudentGuidanceController;
use App\Http\Controllers\Teacher\GuidanceController as TeacherGuidanceController;
use Illuminate\Http\Request;
use Inertia\Response;

/**
 * `/bimbingan` is one URL for two roles (DESIGN -> Navigasi). A student gets the
 * own thread; a supervising teacher gets the list of supervised students.
 */
class GuidancePageController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $role = Role::tryFrom((string) session('active_role'));

        abort_if($role === null, 403);

        return match ($role) {
            Role::Siswa => app(StudentGuidanceController::class)->index($request),
            Role::GuruPembimbing => app(TeacherGuidanceController::class)->index($request),
            default => abort(403),
        };
    }
}
