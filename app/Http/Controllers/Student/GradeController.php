<?php

namespace App\Http\Controllers\Student;

use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Models\Application;
use App\Models\DefenseSchedule;
use App\Models\FinalGrade;
use App\Models\User;
use App\Services\Scope\VisibleTo;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * BR-47, PRD -> Siswa, Nilai: the student only ever sees a released final grade;
 * before that the page says "belum dirilis" and shows the defense position.
 */
class GradeController extends Controller
{
    public function index(Request $request): Response
    {
        $role = Role::tryFrom((string) session('active_role'));

        abort_unless($role === Role::Siswa, 403);

        /** @var User $user */
        $user = $request->user();

        $application = (new VisibleTo($user, $role))->applications()->first();

        $grade = null;
        $status = 'Belum ada data PKL.';

        if ($application instanceof Application) {
            $current = FinalGrade::query()
                ->where('application_id', $application->id)
                ->where('is_current', true)
                ->first();

            if ($current instanceof FinalGrade && $current->released_at !== null) {
                $grade = [
                    'final_score' => $current->final_score,
                    'is_pass' => $current->is_pass,
                    'components' => $current->component_snapshot,
                ];
                $status = 'Nilai dirilis.';
            } elseif ($current instanceof FinalGrade) {
                $status = 'Nilai akhir sudah difinalkan dan menunggu dirilis.';
            } else {
                $schedule = DefenseSchedule::query()
                    ->where('application_id', $application->id)
                    ->orderByDesc('attempt_no')
                    ->first();

                $status = $schedule === null
                    ? 'Sidang belum dijadwalkan.'
                    : 'Nilai belum dirilis.';
            }
        }

        return Inertia::render('student/nilai/index', [
            'grade' => $grade,
            'status' => $status,
        ]);
    }
}
