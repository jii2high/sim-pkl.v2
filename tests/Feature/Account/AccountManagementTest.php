<?php

use App\Enums\Role;
use App\Models\AcademicYear;
use App\Models\Classroom;
use App\Models\Major;
use App\Models\Student;
use App\Models\User;
use App\Notifications\ActivationLink;
use Database\Seeders\Base\PermissionSeeder;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function (): void {
    $this->seed(PermissionSeeder::class);
});

function m22AccountHubin(): User
{
    $user = User::factory()->create();
    $user->assignRole(Role::Hubin->value);

    return $user;
}

function m22CurrentClassroom(): Classroom
{
    $year = AcademicYear::factory()->create(['is_current' => true]);

    return Classroom::factory()->for($year)->for(Major::factory())->create();
}

it('M2.2-2: the Akun page renders two tabs and only the Hubin may open it', function () {
    $year = AcademicYear::factory()->create(['is_current' => true]);
    Classroom::factory()->for($year)->for(Major::factory())->create();
    Classroom::factory()->for($year)->for(Major::factory())->create();
    Student::factory()->create();

    $this->actingAs(m22AccountHubin())
        ->withSession(['active_role' => Role::Hubin->value])
        ->get(route('accounts.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('hubin/accounts/index')
            ->where('tab', 'siswa')
            ->has('students', 1)
            ->has('staff')
            ->has('classrooms', 2)
            ->where('classrooms.0.academic_year.id', $year->id)
            ->where('currentYear.id', $year->id));

    $this->actingAs(m22AccountHubin())
        ->withSession(['active_role' => Role::Hubin->value])
        ->get(route('accounts.index', ['tab' => 'staf']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->where('tab', 'staf'));

    $siswa = User::factory()->create();
    $siswa->assignRole(Role::Siswa->value);

    $this->actingAs($siswa)
        ->withSession(['active_role' => Role::Siswa->value])
        ->get(route('accounts.index'))
        ->assertForbidden();
})->group('M2.2-2');

it('M2.2-2: Hubin creates a student account pending activation', function () {
    $classroom = m22CurrentClassroom();

    $this->actingAs(m22AccountHubin())
        ->withSession(['active_role' => Role::Hubin->value])
        ->post(route('accounts.students.store'), [
            'name' => 'Siswa Baru',
            'email' => 'siswa.baru@smkn1kotabekasi.sch.id',
            'nis' => '1000000001',
            'nisn' => '2000000001',
            'phone' => '081200000001',
            'address' => 'Jl. Baru 1',
            'classroom_id' => $classroom->id,
            'attendance_no' => 1,
        ])
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    $user = User::query()
        ->where('email_normalized', 'siswa.baru@smkn1kotabekasi.sch.id')
        ->firstOrFail();

    expect($user->isPendingActivation())->toBeTrue()
        ->and($user->is_active)->toBeTrue()
        ->and($user->hasRole(Role::Siswa->value))->toBeTrue();

    $this->assertDatabaseHas('students', ['user_id' => $user->id, 'nis' => '1000000001']);
    $this->assertDatabaseHas('student_enrollments', [
        'academic_year_id' => $classroom->academic_year_id,
        'classroom_id' => $classroom->id,
        'attendance_no' => 1,
    ]);
    $this->assertDatabaseHas('audit_logs', [
        'action' => 'account.user.create',
        'subject_type' => User::class,
        'subject_id' => $user->id,
    ]);
})->group('M2.2-2');

it('M2.2-2: Hubin creates a staff account with the selected roles', function () {
    $this->actingAs(m22AccountHubin())
        ->withSession(['active_role' => Role::Hubin->value])
        ->post(route('accounts.staff.store'), [
            'name' => 'Bu Sari',
            'email' => 'sari@smkn1kotabekasi.sch.id',
            'nip' => '198001012005012001',
            'rank_title' => 'Pembina',
            'roles' => [Role::GuruPembimbing->value, Role::Hubin->value],
        ])
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    $user = User::query()->where('email_normalized', 'sari@smkn1kotabekasi.sch.id')->firstOrFail();

    expect($user->getRoleNames()->sort()->values()->all())
        ->toBe([Role::GuruPembimbing->value, Role::Hubin->value])
        ->and($user->isPendingActivation())->toBeTrue();

    $this->assertDatabaseHas('staff_profiles', [
        'user_id' => $user->id,
        'nip' => '198001012005012001',
        'rank_title' => 'Pembina',
    ]);
})->group('M2.2-2');

it('M2.2-2: deactivating an account ends its sessions and is audited', function () {
    $classroom = m22CurrentClassroom();
    $student = Student::factory()->create([
        'user_id' => User::factory()->create()->id,
    ]);
    $student->user->assignRole(Role::Siswa->value);
    createSessionFor($student->user, 'sesi-lama');

    $this->actingAs(m22AccountHubin())
        ->withSession(['active_role' => Role::Hubin->value])
        ->patch(route('accounts.students.status', $student), ['is_active' => false])
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    expect($student->user->fresh()->is_active)->toBeFalse();
    $this->assertDatabaseMissing('sessions', ['id' => 'sesi-lama']);
    $this->assertDatabaseHas('audit_logs', [
        'action' => 'account.user.deactivate',
        'subject_id' => $student->user_id,
    ]);

    $this->actingAs(m22AccountHubin())
        ->withSession(['active_role' => Role::Hubin->value])
        ->patch(route('accounts.students.status', $student), ['is_active' => true])
        ->assertRedirect();

    expect($student->user->fresh()->is_active)->toBeTrue();
    $this->assertDatabaseHas('audit_logs', [
        'action' => 'account.user.activate',
        'subject_id' => $student->user_id,
    ]);
})->group('M2.2-2');

it('M2.2-2: resending an invitation uses the activation link and is audited', function () {
    Notification::fake();

    $student = Student::factory()->create();
    $student->user->forceFill(['password' => null])->save();

    $this->actingAs(m22AccountHubin())
        ->withSession(['active_role' => Role::Hubin->value])
        ->post(route('accounts.students.invite', $student))
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    Notification::assertSentTo($student->user, ActivationLink::class);

    $this->assertDatabaseHas('audit_logs', [
        'action' => 'account.invitation.send',
        'subject_id' => $student->user_id,
    ]);
})->group('M2.2-2');

it('M2.2-2: rejects a non-school email and a student duplicate NIS', function () {
    $classroom = m22CurrentClassroom();
    $existing = Student::factory()->create(['nis' => '1000000001']);

    $this->actingAs(m22AccountHubin())
        ->withSession(['active_role' => Role::Hubin->value])
        ->post(route('accounts.students.store'), [
            'name' => 'Siswa Salah Domain',
            'email' => 'siswa@gmail.com',
            'nis' => '1000000002',
            'classroom_id' => $classroom->id,
        ])
        ->assertSessionHasErrors('email');

    $this->actingAs(m22AccountHubin())
        ->withSession(['active_role' => Role::Hubin->value])
        ->post(route('accounts.students.store'), [
            'name' => 'NIS Ganda',
            'email' => 'ganda@smkn1kotabekasi.sch.id',
            'nis' => $existing->nis,
            'classroom_id' => $classroom->id,
        ])
        ->assertSessionHasErrors('nis');
})->group('M2.2-2');

it('M2.2-2: a non-Hubin cannot create accounts', function () {
    $classroom = m22CurrentClassroom();
    $teacher = User::factory()->create();
    $teacher->assignRole(Role::GuruPembimbing->value);

    $this->actingAs($teacher)
        ->withSession(['active_role' => Role::GuruPembimbing->value])
        ->post(route('accounts.students.store'), [
            'name' => 'Siswa',
            'email' => 'siswa@smkn1kotabekasi.sch.id',
            'nis' => '1000000001',
            'classroom_id' => $classroom->id,
        ])
        ->assertForbidden();
})->group('M2.2-2');
