<?php

use App\Enums\Role;
use App\Models\AssessmentSubmission;
use App\Models\DefenseSchedule;
use Database\Seeders\Base\PermissionSeeder;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Feature\Defense\Concerns\BuildsDefense;

uses(BuildsDefense::class);

beforeEach(function (): void {
    $this->seed(PermissionSeeder::class);
    Notification::fake();
});

/**
 * @param  array<string, mixed>  $world
 */
function m74Schedule(array $world, int $applicationId, int $examinerId, string $time = '08:00'): DefenseSchedule
{
    test()->actingAs($world['kaprog'])
        ->withSession(['active_role' => Role::Kaprog->value])
        ->post(route('defense.store'), [
            'application_id' => $applicationId,
            'scheduled_date' => now()->addDays(7)->toDateString(),
            'starts_at' => $time,
            'room' => 'Ruang 1',
            'examiner_external_person_id' => $examinerId,
        ])
        ->assertRedirect();

    return DefenseSchedule::query()->latest('id')->firstOrFail();
}

it('AC-07: setelah submit nilai tidak dapat diubah tanpa buka kunci', function () {
    $world = $this->defenseWorld();
    $application = $this->defenseStudent($world, 'Siswa A');
    $schedule = m74Schedule($world, $application->id, $world['examinerA']->id);
    $issued = $this->defenseLink($world, $world['examinerA']);

    $session = [
        'ext_link_id' => $issued->link->id,
        'ext_verified_at' => now()->toIso8601String(),
    ];

    $this->withSession($session)
        ->post(route('external.examiner.submit', ['schedule' => $schedule->id]), [
            'scores' => $this->defenseScorePayload($world, 80),
        ])
        ->assertRedirect();

    expect(AssessmentSubmission::query()
        ->where('defense_schedule_id', $schedule->id)
        ->firstOrFail()
        ->component_score)->toBe('80.0000');

    expect($schedule->fresh()->status->value)->toBe('completed');

    $this->withSession($session)
        ->post(route('external.examiner.submit', ['schedule' => $schedule->id]), [
            'scores' => $this->defenseScorePayload($world, 95),
        ])
        ->assertSessionHasErrors();

    expect(AssessmentSubmission::query()
        ->where('defense_schedule_id', $schedule->id)
        ->count())->toBe(1);
});

it('M7.4-1: penguji lain menerima 404 seragam dan tidak melihat sidang itu', function () {
    $world = $this->defenseWorld();
    $a = $this->defenseStudent($world, 'Siswa A');
    $b = $this->defenseStudent($world, 'Siswa B');

    $scheduleA = m74Schedule($world, $a->id, $world['examinerA']->id, '08:00');
    m74Schedule($world, $b->id, $world['examinerB']->id, '10:00');

    $issued = $this->defenseLink($world, $world['examinerA']);

    $session = [
        'ext_link_id' => $issued->link->id,
        'ext_verified_at' => now()->toIso8601String(),
    ];

    $scheduleB = DefenseSchedule::query()
        ->where('examiner_external_person_id', $world['examinerB']->id)
        ->firstOrFail();

    $this->withSession($session)
        ->get(route('external.examiner.show', ['schedule' => $scheduleB->id]))
        ->assertNotFound();

    $this->withSession($session)
        ->get(route('external.examiner', ['schedule' => $scheduleA->id]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('portal/examiner/index')
            ->has('items', 1)
            ->where('items.0.id', $scheduleA->id));
});
