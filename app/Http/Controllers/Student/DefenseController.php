<?php

namespace App\Http\Controllers\Student;

use App\Enums\DefenseStatus;
use App\Enums\ReportStatus;
use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Models\Application;
use App\Models\DefenseSchedule;
use App\Models\GradingScheme;
use App\Models\User;
use App\Services\Scope\VisibleTo;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * BR-35, PRD -> Siswa, Sidang: the student sees their own schedule, room, time,
 * examiner, and a readiness checklist.
 */
class DefenseController extends Controller
{
    public function index(Request $request): Response
    {
        $role = Role::tryFrom((string) session('active_role'));

        abort_unless($role === Role::Siswa, 403);

        /** @var User $user */
        $user = $request->user();

        $application = (new VisibleTo($user, $role))
            ->applications()
            ->with('report')
            ->first();

        $schedule = null;
        $readiness = null;

        if ($application instanceof Application) {
            $model = DefenseSchedule::query()
                ->where('application_id', $application->id)
                ->orderByDesc('attempt_no')
                ->first();

            if ($model instanceof DefenseSchedule) {
                $model->loadMissing('examinerExternalPerson');

                $schedule = [
                    'id' => $model->id,
                    'examiner' => $model->examinerExternalPerson->full_name,
                    'scheduled_date' => $model->scheduled_date->toDateString(),
                    'starts_at' => substr($model->starts_at, 0, 5),
                    'ends_at' => substr($model->ends_at, 0, 5),
                    'room' => $model->room,
                    'status' => $model->status->value,
                    'attempt_no' => $model->attempt_no,
                ];
            }

            $readiness = [
                'report_legit' => $application->report?->status === ReportStatus::Legit,
                'scheme_published' => GradingScheme::query()
                    ->where('major_id', $application->major_id)
                    ->where('academic_year_id', $application->academic_year_id)
                    ->where('status', 'published')
                    ->exists(),
                'examiner_assigned' => $schedule !== null && $schedule['status'] !== DefenseStatus::Cancelled->value,
            ];
        }

        return Inertia::render('student/defense/index', [
            'schedule' => $schedule,
            'readiness' => $readiness,
        ]);
    }
}
