<?php

use App\Enums\Role;
use App\Models\Classroom;
use App\Models\DefenseSchedule;
use App\Models\GradingScheme;
use App\Models\Major;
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
 * @return array<string, mixed>
 */
function m74DefensePayload(int $applicationId, int $examinerId, string $time = '08:00', string $room = 'Ruang 1', bool $ack = false): array
{
    return [
        'application_id' => $applicationId,
        'scheduled_date' => now()->addDays(7)->toDateString(),
        'starts_at' => $time,
        'room' => $room,
        'examiner_external_person_id' => $examinerId,
        'acknowledge_conflict' => $ack,
    ];
}

it('AC-06: jadwal ditolak bila Skema jurusan belum dipublikasikan', function () {
    $world = $this->defenseWorld();
    $application = $this->defenseStudent($world, 'Siswa A');

    GradingScheme::query()->whereKey($world['scheme']->id)->update(['status' => 'draft']);

    $this->actingAs($world['kaprog'])
        ->withSession(['active_role' => Role::Kaprog->value])
        ->post(route('defense.store'), m74DefensePayload($application->id, $world['examinerA']->id))
        ->assertSessionHasErrors('scheme');

    expect(DefenseSchedule::query()->count())->toBe(0);
});

it('AC-56: pool menandai penguji belum ditetapkan dan penjadwalan tetap bisa lanjut', function () {
    $world = $this->defenseWorld();
    $application = $this->defenseStudent($world, 'Siswa A');

    $this->actingAs($world['kaprog'])
        ->withSession(['active_role' => Role::Kaprog->value])
        ->get(route('defense.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('kaprog/defense/index')
            ->where('tab', 'siswa')
            ->has('pool', 1)
            ->where('pool.0.report_legit', true)
            ->where('pool.0.scheme_published', true)
            ->where('pool.0.examiner_assigned', false)
            ->where('pool.0.can_schedule', true)
            ->has('examiners', 2));

    $this->actingAs($world['kaprog'])
        ->withSession(['active_role' => Role::Kaprog->value])
        ->post(route('defense.store'), m74DefensePayload($application->id, $world['examinerA']->id, '09:00'))
        ->assertRedirect();

    expect(DefenseSchedule::query()
        ->where('application_id', $application->id)
        ->where('status', 'scheduled')
        ->exists())->toBeTrue();
});

it('M7.4-1: Kaprog can reorder students inside one session', function () {
    $world = $this->defenseWorld();
    $first = $this->defenseStudent($world, 'Siswa Sesi A');
    $second = $this->defenseStudent($world, 'Siswa Sesi B');

    $base = [
        'examiner_external_person_id' => $world['examinerA']->id,
        'scheduled_date' => now()->addDays(8)->toDateString(),
        'starts_at' => '09:00',
        'ends_at' => '10:00',
        'room' => 'Ruang Sesi',
        'status' => 'scheduled',
        'scheduled_by' => $world['kaprog']->id,
    ];

    $a = DefenseSchedule::factory()->create($base + [
        'application_id' => $first->id,
        'session_order' => 0,
    ]);
    $b = DefenseSchedule::factory()->create($base + [
        'application_id' => $second->id,
        'session_order' => 1,
    ]);

    $this->actingAs($world['kaprog'])
        ->withSession(['active_role' => Role::Kaprog->value])
        ->get(route('defense.session.show', $a->id))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('kaprog/defense/session')
            ->has('rows', 2)
            ->where('rows.0.id', $a->id)
            ->where('rows.1.id', $b->id));

    $this->actingAs($world['kaprog'])
        ->withSession(['active_role' => Role::Kaprog->value])
        ->patch(route('defense.session.reorder', $a->id), [
            'schedule_ids' => [$b->id, $a->id],
        ])
        ->assertRedirect();

    expect($b->fresh()->session_order)->toBe(0)
        ->and($a->fresh()->session_order)->toBe(1);
})->group('M7.4-1');

it('AC-80: bentrok penguji diperingatkan dan boleh dilanjutkan setelah disetujui', function () {
    $world = $this->defenseWorld();
    $a = $this->defenseStudent($world, 'Siswa A');
    $b = $this->defenseStudent($world, 'Siswa B');

    $this->actingAs($world['kaprog'])
        ->withSession(['active_role' => Role::Kaprog->value])
        ->post(route('defense.store'), m74DefensePayload($a->id, $world['examinerA']->id, '10:00'))
        ->assertRedirect();

    $this->actingAs($world['kaprog'])
        ->withSession(['active_role' => Role::Kaprog->value])
        ->post(route('defense.store'), m74DefensePayload($b->id, $world['examinerA']->id, '10:00'))
        ->assertSessionHasErrors('conflicts');

    expect(DefenseSchedule::query()->count())->toBe(1);

    $this->actingAs($world['kaprog'])
        ->withSession(['active_role' => Role::Kaprog->value])
        ->post(route('defense.store'), m74DefensePayload($b->id, $world['examinerA']->id, '10:00', 'Ruang 1', true))
        ->assertRedirect();

    expect(DefenseSchedule::query()->where('status', 'scheduled')->count())->toBe(2);
});

it('menolak Kaprog menjadwalkan jurusan di luar cakupannya', function () {
    $world = $this->defenseWorld();
    $application = $this->defenseStudent($world, 'Siswa A');

    $other = Major::factory()->create(['code' => 'DKV', 'name' => 'DKV']);
    $otherClassroom = Classroom::factory()->create([
        'academic_year_id' => $world['year']->id,
        'major_id' => $other->id,
    ]);
    $application->update(['major_id' => $other->id, 'classroom_id' => $otherClassroom->id]);

    $this->actingAs($world['kaprog'])
        ->withSession(['active_role' => Role::Kaprog->value])
        ->post(route('defense.store'), m74DefensePayload($application->id, $world['examinerA']->id))
        ->assertNotFound();
});
