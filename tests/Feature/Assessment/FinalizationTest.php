<?php

use App\Enums\Role;
use App\Models\FinalGrade;
use App\Models\GradingScheme;
use Database\Seeders\Base\PermissionSeeder;
use Illuminate\Support\Facades\Notification;
use Tests\Feature\Assessment\Concerns\BuildsGrades;

uses(BuildsGrades::class);

beforeEach(function (): void {
    $this->seed(PermissionSeeder::class);
    Notification::fake();
});

it('AC-38: finalisasi ditahan bila ada komponen yang belum tersedia', function () {
    $world = $this->gradeWorld();
    $application = $this->defenseStudent($world, 'Siswa Kurang');

    $this->industrySubmission($world, $application, '80');

    $this->actingAs($world['kaprog'])
        ->withSession(['active_role' => Role::Kaprog->value])
        ->post(route('grades.finalize', ['application' => $application->id]))
        ->assertSessionHasErrors('missing_components');

    expect(FinalGrade::query()->count())->toBe(0);
});

it('AC-39: nilai akhir 85,00 dan dibandingkan dengan ambang lulus', function () {
    $world = $this->gradeWorld();
    $application = $this->defenseStudent($world, 'Siswa Lulus');

    $this->seedCompleteSubmissions($world, $application, '80', '90');

    GradingScheme::query()->whereKey($world['scheme']->id)->update(['passing_score' => '80']);

    $this->actingAs($world['kaprog'])
        ->withSession(['active_role' => Role::Kaprog->value])
        ->post(route('grades.finalize', ['application' => $application->id]))
        ->assertRedirect();

    $grade = FinalGrade::query()->where('is_current', true)->firstOrFail();

    expect($grade->final_score)->toBe('85.00')
        ->and($grade->is_pass)->toBeTrue()
        ->and($grade->released_at)->toBeNull()
        ->and($grade->component_snapshot)->toHaveCount(2)
        ->and($world['scheme']->fresh()->locked_at)->not->toBeNull();
});

it('M7.5-1: sidang ulang mengarsipkan nilai lama dan finalisasi ulang harus dirilis ulang', function () {
    $world = $this->gradeWorld();
    $application = $this->defenseStudent($world, 'Siswa Retake');

    $this->seedCompleteSubmissions($world, $application, '80', '90');

    $this->actingAs($world['kaprog'])
        ->withSession(['active_role' => Role::Kaprog->value])
        ->post(route('grades.finalize', ['application' => $application->id]))
        ->assertRedirect();

    $first = FinalGrade::query()->where('is_current', true)->firstOrFail();

    $this->actingAs($world['kaprog'])
        ->withSession(['active_role' => Role::Kaprog->value])
        ->post(route('grades.release'), ['application_id' => $application->id])
        ->assertRedirect();

    expect($first->fresh()->released_at)->not->toBeNull();

    // Retake: a newer defense attempt with a different score.
    $this->defenseSubmission($world, $application, '70', attemptNo: 2);

    $this->actingAs($world['kaprog'])
        ->withSession(['active_role' => Role::Kaprog->value])
        ->post(route('grades.finalize', ['application' => $application->id]))
        ->assertRedirect();

    $second = FinalGrade::query()->where('is_current', true)->firstOrFail();

    expect($second->id)->not->toBe($first->id)
        ->and($second->released_at)->toBeNull()
        ->and($first->fresh()->is_current)->toBeFalse()
        ->and($second->final_score)->toBe('75.00');
});

it('AC-35: nilai sidang di bawah ambang, sidang ulang menggantikan nilai yang berlaku', function () {
    $world = $this->gradeWorld();
    $application = $this->defenseStudent($world, 'Siswa Ulang');

    $this->seedCompleteSubmissions($world, $application, '80', '60');
    GradingScheme::query()->whereKey($world['scheme']->id)->update(['passing_score' => '75']);

    $this->actingAs($world['kaprog'])
        ->withSession(['active_role' => Role::Kaprog->value])
        ->post(route('grades.finalize', ['application' => $application->id]))
        ->assertRedirect();

    $below = FinalGrade::query()->where('is_current', true)->firstOrFail();

    expect($below->final_score)->toBe('70.00')
        ->and($below->is_pass)->toBeFalse();

    $this->defenseSubmission($world, $application, '90', attemptNo: 2);

    $this->actingAs($world['kaprog'])
        ->withSession(['active_role' => Role::Kaprog->value])
        ->post(route('grades.finalize', ['application' => $application->id]))
        ->assertRedirect();

    $latest = FinalGrade::query()->where('is_current', true)->firstOrFail();

    expect($latest->final_score)->toBe('85.00')
        ->and($latest->is_pass)->toBeTrue()
        ->and($below->fresh()->is_current)->toBeFalse();
});
