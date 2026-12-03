<?php

use App\Enums\ApplicationStatus;
use App\Enums\Role;
use App\Models\SupervisorAssignment;
use Database\Seeders\Base\PermissionSeeder;
use Tests\Feature\Monitoring\Concerns\BuildsMonitoringWorld;

uses(BuildsMonitoringWorld::class);

beforeEach(function (): void {
    $this->seed(PermissionSeeder::class);
});

it('M8.3-2: Kaprog and Hubin get the full detail with the print button', function () {
    $world = $this->monitoringWorld();
    $application = $this->monitoringApplication($world, $world['classA'], ApplicationStatus::SedangPkl, 'Siswa Detail');

    $this->actingAs($world['kaprogA'])
        ->withSession(['active_role' => Role::Kaprog->value])
        ->get(route('students.show', ['student' => $application->student_id]))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('students/show')
            ->where('detail.student.name', 'Siswa Detail')
            ->where('detail.canPrint', true));

    $this->actingAs($world['hubin'])
        ->withSession(['active_role' => Role::Hubin->value])
        ->get(route('students.show', ['student' => $application->student_id]))
        ->assertOk()
        ->assertInertia(fn ($page) => $page->where('detail.canPrint', true));
});

it('M8.3-2: Walas and Guru read their scope without the print button', function () {
    $world = $this->monitoringWorld();
    $application = $this->monitoringApplication($world, $world['classA'], ApplicationStatus::SedangPkl, 'Siswa Baca');

    SupervisorAssignment::factory()->create([
        'application_id' => $application->id,
        'teacher_user_id' => $world['teacherA']->id,
        'assigned_by' => $world['kaprogA']->id,
    ]);

    $this->actingAs($world['walasA'])
        ->withSession(['active_role' => Role::WaliKelas->value])
        ->get(route('students.show', ['student' => $application->student_id]))
        ->assertOk()
        ->assertInertia(fn ($page) => $page->where('detail.canPrint', false));

    $this->actingAs($world['teacherA'])
        ->withSession(['active_role' => Role::GuruPembimbing->value])
        ->get(route('students.show', ['student' => $application->student_id]))
        ->assertOk()
        ->assertInertia(fn ($page) => $page->where('detail.canPrint', false));
});

it('M8.3-2: a student reaches their own detail and staff outside scope get 404', function () {
    $world = $this->monitoringWorld();
    $application = $this->monitoringApplication($world, $world['classA'], ApplicationStatus::SedangPkl, 'Siswa Sendiri');

    $studentUser = $application->student->user;

    $this->actingAs($studentUser)
        ->withSession(['active_role' => Role::Siswa->value])
        ->get(route('students.show', ['student' => $application->student_id]))
        ->assertOk();

    // Kaprog of the other major cannot see this student.
    $this->actingAs($world['walasA'])
        ->withSession(['active_role' => Role::WaliKelas->value])
        ->get(route('students.show', ['student' => $this->monitoringApplication(
            $world,
            $world['classB'],
            ApplicationStatus::SedangPkl,
            'Siswa Kelas B',
        )->student_id]))
        ->assertNotFound();
});
