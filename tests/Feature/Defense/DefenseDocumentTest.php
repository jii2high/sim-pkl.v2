<?php

use App\Enums\Role;
use App\Models\Classroom;
use App\Models\DefenseSchedule;
use App\Models\Major;
use Database\Seeders\Base\PermissionSeeder;
use Illuminate\Support\Facades\Notification;
use Tests\Feature\Defense\Concerns\BuildsDefense;

uses(BuildsDefense::class);

beforeEach(function (): void {
    $this->seed(PermissionSeeder::class);
    Notification::fake();
});

function m74DocumentSchedule(array $world, int $applicationId, int $examinerId): DefenseSchedule
{
    test()->actingAs($world['kaprog'])
        ->withSession(['active_role' => Role::Kaprog->value])
        ->post(route('defense.store'), [
            'application_id' => $applicationId,
            'scheduled_date' => now()->addDays(7)->toDateString(),
            'starts_at' => '08:00',
            'room' => 'Ruang Sidang 1',
            'examiner_external_person_id' => $examinerId,
        ])
        ->assertRedirect();

    return DefenseSchedule::query()->latest('id')->firstOrFail();
}

it('M7.4-2: daftar hadir dan berita acara ter-stream sebagai PDF', function () {
    $world = $this->defenseWorld();
    $application = $this->defenseStudent($world, 'Siswa A');
    $schedule = m74DocumentSchedule($world, $application->id, $world['examinerA']->id);

    $attendance = $this->actingAs($world['kaprog'])
        ->withSession(['active_role' => Role::Kaprog->value])
        ->get(route('defense.attendance', ['schedule' => $schedule->id]));

    $attendance->assertOk();
    expect($attendance->headers->get('content-type'))->toContain('application/pdf')
        ->and($attendance->getContent())->toStartWith('%PDF');

    $minutes = $this->actingAs($world['kaprog'])
        ->withSession(['active_role' => Role::Kaprog->value])
        ->get(route('defense.minutes', ['schedule' => $schedule->id]));

    $minutes->assertOk();
    expect($minutes->headers->get('content-type'))->toContain('application/pdf');
});

it('menolak mencetak dokumen sidang jurusan di luar cakupan', function () {
    $world = $this->defenseWorld();
    $application = $this->defenseStudent($world, 'Siswa A');
    $schedule = m74DocumentSchedule($world, $application->id, $world['examinerA']->id);

    $other = Major::factory()->create(['code' => 'DKV', 'name' => 'DKV']);
    $otherClassroom = Classroom::factory()->create([
        'academic_year_id' => $world['year']->id,
        'major_id' => $other->id,
    ]);
    $application->update(['major_id' => $other->id, 'classroom_id' => $otherClassroom->id]);

    $this->actingAs($world['kaprog'])
        ->withSession(['active_role' => Role::Kaprog->value])
        ->get(route('defense.attendance', ['schedule' => $schedule->id]))
        ->assertNotFound();
});
