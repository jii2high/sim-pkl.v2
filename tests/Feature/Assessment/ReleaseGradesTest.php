<?php

use App\Enums\ApplicationStatus;
use App\Enums\Role;
use App\Models\FinalGrade;
use Database\Seeders\Base\PermissionSeeder;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Feature\Assessment\Concerns\BuildsGrades;

uses(BuildsGrades::class);

beforeEach(function (): void {
    $this->seed(PermissionSeeder::class);
    Notification::fake();
});

function m75Finalize(array $world, int $applicationId): void
{
    test()->actingAs($world['kaprog'])
        ->withSession(['active_role' => Role::Kaprog->value])
        ->post(route('grades.finalize', ['application' => $applicationId]))
        ->assertRedirect();
}

it('AC-46: siswa melihat "belum dirilis" lalu nilai setelah dirilis', function () {
    $world = $this->gradeWorld();
    $application = $this->defenseStudent($world, 'Siswa Rilis');
    $this->seedCompleteSubmissions($world, $application, '80', '90');

    m75Finalize($world, $application->id);

    $student = $application->student->user;

    $this->actingAs($student)
        ->withSession(['active_role' => Role::Siswa->value])
        ->get(route('grades.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('student/nilai/index')
            ->where('grade', null)
            ->where('status', 'Nilai akhir sudah difinalkan dan menunggu dirilis.'));

    $this->actingAs($world['kaprog'])
        ->withSession(['active_role' => Role::Kaprog->value])
        ->post(route('grades.release'), ['application_id' => $application->id])
        ->assertRedirect();

    $this->actingAs($student)
        ->withSession(['active_role' => Role::Siswa->value])
        ->get(route('grades.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('grade.final_score', '85.00')
            ->where('grade.is_pass', null));
});

it('AC-46: rilis massal per jurusan dan periode merilis siswa yang sudah difinalkan', function () {
    $world = $this->gradeWorld();
    $a = $this->defenseStudent($world, 'Siswa A');
    $b = $this->defenseStudent($world, 'Siswa B');

    $this->seedCompleteSubmissions($world, $a, '80', '90');
    $this->seedCompleteSubmissions($world, $b, '70', '70');

    m75Finalize($world, $a->id);
    m75Finalize($world, $b->id);

    $this->actingAs($world['kaprog'])
        ->withSession(['active_role' => Role::Kaprog->value])
        ->post(route('grades.release'), [
            'major_id' => $world['major']->id,
            'academic_year_id' => $world['year']->id,
        ])
        ->assertRedirect();

    expect(FinalGrade::query()->whereNull('released_at')->count())->toBe(0);
});

it('AC-46: nilai siswa yang mundur ditolak untuk dirilis', function () {
    $world = $this->gradeWorld();
    $application = $this->defenseStudent($world, 'Siswa Mundur');
    $this->seedCompleteSubmissions($world, $application, '80', '90');

    m75Finalize($world, $application->id);

    $application->update(['status' => ApplicationStatus::Withdrawn->value]);

    $this->actingAs($world['kaprog'])
        ->withSession(['active_role' => Role::Kaprog->value])
        ->post(route('grades.release'), ['application_id' => $application->id])
        ->assertSessionHasErrors('application');

    expect(FinalGrade::query()->whereNotNull('released_at')->count())->toBe(0);
});
