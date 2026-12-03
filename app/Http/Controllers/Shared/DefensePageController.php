<?php

namespace App\Http\Controllers\Shared;

use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Http\Controllers\Kaprog\DefenseController;
use App\Http\Controllers\Student\DefenseController as StudentDefenseController;
use App\Services\Defense\DefenseConflictFinder;
use Illuminate\Http\Request;
use Inertia\Response;

/**
 * `/sidang` is one URL for Kaprog and Siswa (DESIGN -> Navigasi). The Kaprog
 * manages pool and schedules; the student sees their own schedule.
 */
class DefensePageController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $role = Role::tryFrom((string) session('active_role'));

        abort_if($role === null, 403);

        return match ($role) {
            Role::Kaprog => app(DefenseController::class)->index($request, app(DefenseConflictFinder::class)),
            Role::Siswa => app(StudentDefenseController::class)->index($request),
            default => abort(403),
        };
    }
}
