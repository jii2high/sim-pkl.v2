<?php

namespace App\Http\Controllers\Kaprog;

use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Models\DefenseSchedule;
use App\Services\Documents\LetterRenderer;
use App\Services\Scope\VisibleTo;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;

/**
 * BR-76: print the attendance list and the minutes for one schedule. The PDF is
 * streamed, never stored.
 */
class DefenseDocumentController extends Controller
{
    public function attendance(DefenseSchedule $schedule, LetterRenderer $renderer): Response
    {
        return $this->pdf($schedule, $renderer, 'letters.daftar-hadir-sidang', 'daftar-hadir-sidang');
    }

    public function minutes(DefenseSchedule $schedule, LetterRenderer $renderer): Response
    {
        return $this->pdf($schedule, $renderer, 'letters.berita-acara-sidang', 'berita-acara-sidang');
    }

    /**
     * @param  view-string  $view
     */
    private function pdf(
        DefenseSchedule $schedule,
        LetterRenderer $renderer,
        string $view,
        string $filename,
    ): Response {
        $role = Role::tryFrom((string) session('active_role'));

        abort_unless($role === Role::Kaprog, 403);

        $schedule->loadMissing([
            'application.student.user',
            'application.studentEnrollment',
            'application.classroom',
            'application.major',
            'application.companyPeriod.company',
            'examinerExternalPerson',
        ]);

        $application = $schedule->application;

        abort_unless(
            in_array($application->major_id, (new VisibleTo(request()->user(), $role))->majorIds(), true),
            404,
        );

        $date = $schedule->scheduled_date;
        $student = $application->student;

        $data = [
            'student' => [
                'name' => $student->user->name,
                'nis' => $student->nis,
                'nisn' => $student->nisn ?? '-',
                'classroom' => $application->classroom->name,
                'attendance_no' => $application->studentEnrollment->attendance_no,
            ],
            'major' => $application->major->name,
            'company' => $application->companyPeriod->company->name,
            'schedule' => [
                'day' => Carbon::parse($date)->translatedFormat('l'),
                'date' => Carbon::parse($date)->translatedFormat('d F Y'),
                'time' => substr($schedule->starts_at, 0, 5).'–'.substr($schedule->ends_at, 0, 5).' WIB',
                'room' => $schedule->room,
                'examiner' => $schedule->examinerExternalPerson->full_name,
            ],
            'kaprog' => request()->user()?->name,
        ];

        $pdf = $renderer->render($view, $data);

        return response($pdf, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="'.$filename.'.pdf"',
        ]);
    }
}
