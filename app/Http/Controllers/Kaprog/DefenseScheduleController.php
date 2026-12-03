<?php

namespace App\Http\Controllers\Kaprog;

use App\Actions\Defense\MarkAbsent;
use App\Actions\Defense\RescheduleDefense;
use App\Actions\Defense\ScheduleDefense;
use App\Actions\Defense\ScheduleRetake;
use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Http\Requests\Defense\SaveDefenseRequest;
use App\Models\Application;
use App\Models\DefenseSchedule;
use App\Models\User;
use App\Services\Scope\VisibleTo;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;

/**
 * BR-34, BR-77: schedule, shift, mark absent, and re-sit. Every write narrows
 * to the Kaprog's majors with a uniform 404 (data-scope rule).
 */
class DefenseScheduleController extends Controller
{
    public function store(SaveDefenseRequest $request, ScheduleDefense $schedule): RedirectResponse
    {
        $application = Application::query()->findOrFail((int) $request->validated('application_id'));

        $this->assertMajor($application->major_id);

        $schedule->handle($application, $this->payload($request), $this->actor());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Jadwal sidang disimpan.']);

        return back();
    }

    public function update(
        SaveDefenseRequest $request,
        DefenseSchedule $schedule,
        RescheduleDefense $reschedule,
    ): RedirectResponse {
        $this->assertSchedule($schedule);

        $reschedule->handle($schedule, $this->payload($request), $this->actor());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Jadwal sidang digeser.']);

        return back();
    }

    public function absent(
        SaveDefenseRequest $request,
        DefenseSchedule $schedule,
        MarkAbsent $absent,
    ): RedirectResponse {
        $this->assertSchedule($schedule);

        $absent->handle($schedule, $this->payload($request), $this->actor());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Sidang ditandai tidak hadir; jadwal pengganti dibuat.']);

        return back();
    }

    public function retake(
        SaveDefenseRequest $request,
        DefenseSchedule $schedule,
        ScheduleRetake $retake,
    ): RedirectResponse {
        $this->assertSchedule($schedule);

        $retake->handle($schedule, $this->payload($request), $this->actor());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Sidang ulang dijadwalkan.']);

        return back();
    }

    /**
     * @return array{scheduled_date: string, starts_at: string, room: string, examiner_external_person_id: int, acknowledge_conflict: bool}
     */
    private function payload(SaveDefenseRequest $request): array
    {
        $data = $request->validated();

        return [
            'scheduled_date' => (string) $data['scheduled_date'],
            'starts_at' => (string) $data['starts_at'],
            'room' => (string) $data['room'],
            'examiner_external_person_id' => (int) $data['examiner_external_person_id'],
            'acknowledge_conflict' => (bool) ($data['acknowledge_conflict'] ?? false),
        ];
    }

    private function actor(): User
    {
        /** @var User $user */
        $user = request()->user();

        return $user;
    }

    private function assertSchedule(DefenseSchedule $schedule): void
    {
        $schedule->loadMissing('application');

        $this->assertMajor($schedule->application->major_id);
    }

    private function assertMajor(int $majorId): void
    {
        $role = Role::tryFrom((string) session('active_role'));

        abort_unless($role === Role::Kaprog, 403);

        abort_unless(
            in_array($majorId, (new VisibleTo($this->actor(), $role))->majorIds(), true),
            404,
        );
    }
}
