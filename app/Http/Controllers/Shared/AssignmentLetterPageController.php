<?php

namespace App\Http\Controllers\Shared;

use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Http\Controllers\Kaprog\AssignmentLetterController as KaprogAssignmentLetterController;
use App\Http\Controllers\Teacher\AssignmentLetterController as TeacherAssignmentLetterController;
use App\Services\Settings\SettingsRepository;
use Illuminate\Http\Request;
use Inertia\Response;

/**
 * `/surat-tugas` is one URL for two roles (DESIGN -> Navigasi). Kaprog gets the
 * issuance list, a teacher gets their own letters; every other role is refused.
 */
class AssignmentLetterPageController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $role = Role::tryFrom((string) session('active_role'));

        abort_if($role === null, 403);

        return match ($role) {
            Role::Kaprog => app(KaprogAssignmentLetterController::class)->index($request, app(SettingsRepository::class)),
            Role::GuruPembimbing => app(TeacherAssignmentLetterController::class)->index($request),
            default => abort(403),
        };
    }
}
