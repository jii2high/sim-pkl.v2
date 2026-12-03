<?php

namespace App\Http\Controllers\Shared;

use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Http\Controllers\Kaprog\AssessmentController;
use App\Http\Controllers\Teacher\IndustryAssessmentController;
use Illuminate\Http\Request;
use Inertia\Response;

/**
 * `/penilaian` is one URL for Guru and Kaprog (DESIGN -> Navigasi). The Kaprog
 * opens the Formulir/Skema editor; the supervising teacher opens the industry
 * assessment groups (BR-41, feature D2).
 */
class AssessmentPageController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $role = Role::tryFrom((string) session('active_role'));

        abort_if($role === null, 403);

        return match ($role) {
            Role::Kaprog => app(AssessmentController::class)->index($request),
            Role::GuruPembimbing => app(IndustryAssessmentController::class)->index($request),
            default => abort(403),
        };
    }
}
