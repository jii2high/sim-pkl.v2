<?php

namespace App\Http\Controllers\Kaprog;

use App\Actions\Defense\ScheduleDefenseSession;
use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Http\Requests\Defense\SaveDefenseSessionRequest;
use App\Models\Application;
use App\Models\DefenseSchedule;
use App\Models\User;
use App\Services\Scope\VisibleTo;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

/**
 * One defense session (a date + time + room + examiner block): create it for a
 * batch of students, and reorder the students inside it. Reordering only
 * changes `session_order`; it does not move the session, so conflict detection
 * is unaffected.
 */
class DefenseSessionController extends Controller
{
    public function store(SaveDefenseSessionRequest $request, ScheduleDefenseSession $schedule): RedirectResponse
    {
        /** @var list<int> $applicationIds */
        $applicationIds = array_values(array_map(
            'intval',
            (array) $request->validated('application_ids'),
        ));

        $this->assertApplications($applicationIds);

        $created = $schedule->handle($applicationIds, $this->payload($request), $this->actor());

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => $created->count().' siswa dijadwalkan pada sesi ini.',
        ]);

        return back();
    }

    public function show(Request $request, DefenseSchedule $schedule): Response
    {
        $this->assertSchedule($schedule);

        $siblings = $this->siblings($schedule);
        $first = $siblings->first();

        return Inertia::render('kaprog/defense/session', [
            'session' => [
                'date' => $first->scheduled_date->toDateString(),
                'starts_at' => substr($first->starts_at, 0, 5),
                'ends_at' => substr($first->ends_at, 0, 5),
                'room' => $first->room,
                'examiner' => $first->examinerExternalPerson?->full_name,
            ],
            'rows' => $siblings
                ->map(fn (DefenseSchedule $row): array => [
                    'id' => $row->id,
                    'student' => $row->application->student->user->name,
                    'nis' => $row->application->student->nis,
                    'classroom' => $row->application->classroom?->name,
                ])
                ->values()
                ->all(),
            'reorder_url' => route('defense.session.reorder', $schedule->id),
        ]);
    }

    public function reorder(Request $request, DefenseSchedule $schedule): RedirectResponse
    {
        $this->assertSchedule($schedule);

        $data = $request->validate([
            'schedule_ids' => ['required', 'array', 'min:1'],
            'schedule_ids.*' => ['integer', 'exists:defense_schedules,id'],
        ]);

        $expected = $this->siblings($schedule)
            ->pluck('id')
            ->map(fn ($id): int => (int) $id)
            ->all();

        /** @var list<int> $given */
        $given = array_values(array_unique(array_map('intval', (array) $data['schedule_ids'])));

        $sortedExpected = $expected;
        $sortedGiven = $given;
        sort($sortedExpected);
        sort($sortedGiven);

        abort_unless($sortedGiven === $sortedExpected, 422, 'Urutan harus memuat semua siswa pada sesi ini.');

        DB::transaction(function () use ($given): void {
            foreach ($given as $index => $id) {
                DefenseSchedule::query()->whereKey($id)->update(['session_order' => $index]);
            }
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Urutan sidang disimpan.']);

        return back();
    }

    /**
     * @return Collection<int, DefenseSchedule>
     */
    private function siblings(DefenseSchedule $schedule): Collection
    {
        return DefenseSchedule::query()
            ->where('scheduled_date', $schedule->scheduled_date->toDateString())
            ->where('starts_at', $schedule->starts_at)
            ->where('ends_at', $schedule->ends_at)
            ->where('room', $schedule->room)
            ->where('examiner_external_person_id', $schedule->examiner_external_person_id)
            ->with(['application.student.user', 'application.classroom', 'examinerExternalPerson'])
            ->orderBy('session_order')
            ->orderBy('id')
            ->get();
    }

    private function assertSchedule(DefenseSchedule $schedule): void
    {
        $role = Role::tryFrom((string) session('active_role'));

        abort_unless($role === Role::Kaprog, 403);

        $schedule->loadMissing('application');

        /** @var User $user */
        $user = request()->user();

        abort_unless(
            in_array($schedule->application->major_id, (new VisibleTo($user, $role))->majorIds(), true),
            404,
        );
    }

    /**
     * Every application must belong to one of the Kaprog's majors (404), so a
     * batch never spans another major.
     *
     * @param  list<int>  $applicationIds
     */
    private function assertApplications(array $applicationIds): void
    {
        $role = Role::tryFrom((string) session('active_role'));

        abort_unless($role === Role::Kaprog, 403);

        /** @var User $user */
        $user = request()->user();

        $inScope = Application::query()
            ->whereIn('id', $applicationIds)
            ->whereIn('major_id', (new VisibleTo($user, $role))->majorIds())
            ->count();

        abort_unless($inScope === count(array_unique($applicationIds)), 404);
    }

    /**
     * @return array{scheduled_date: string, starts_at: string, room: string, examiner_external_person_id: int, acknowledge_conflict: bool}
     */
    private function payload(SaveDefenseSessionRequest $request): array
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
}
