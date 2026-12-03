<?php

use App\Enums\Role;
use App\Models\AssessmentSubmission;
use App\Models\ExternalAccessLink;
use App\Models\GradingScheme;
use App\Models\User;
use Database\Seeders\Base\PermissionSeeder;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Feature\Assessment\Concerns\BuildsIndustryAssessment;

uses(BuildsIndustryAssessment::class);

beforeEach(function (): void {
    $this->seed(PermissionSeeder::class);
    Notification::fake();
});

/**
 * @param  array<string, mixed>  $world
 */
function m73IssueLink(array $world, User $teacher): ExternalAccessLink
{
    test()->actingAs($teacher)
        ->withSession(['active_role' => Role::GuruPembimbing->value])
        ->post(route('industry-assessment.link', [
            'companyPeriod' => $world['period']->id,
            'major' => $world['major']->id,
        ]))
        ->assertRedirect();

    return ExternalAccessLink::query()->latest('id')->firstOrFail();
}

it('AC-08: satu tautan memuat seluruh siswa aktif jurusan dari dua guru', function () {
    $world = $this->industryWorld();

    $this->industryStudent($world, $world['teacherA'], 'Siswa A', now()->subDays(10)->toDateString());
    $this->industryStudent($world, $world['teacherB'], 'Siswa B', now()->subDays(5)->toDateString());
    $this->industryStudent($world, $world['teacherB'], 'Siswa Mundur', now()->subDays(5)->toDateString(), 'withdrawn');

    $link = m73IssueLink($world, $world['teacherA']);

    expect($link->purpose->value)->toBe('industry_assessment')
        ->and($link->company_period_id)->toBe($world['period']->id)
        ->and($link->major_id)->toBe($world['major']->id)
        ->and($link->external_person_id)->toBe($world['signer']->id);

    $this->withSession([
        'ext_link_id' => $link->id,
        'ext_verified_at' => now()->toIso8601String(),
    ])->get(route('external.industry-assessment'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('portal/industry-assessment/index')
            ->has('students', 2)
            ->where('students.0.name', 'Siswa A')
            ->where('students.1.name', 'Siswa B'));
});

it('AC-37: terbit ulang hanya membuka siswa yang belum dinilai, nilai lama tetap terkunci', function () {
    $world = $this->industryWorld();

    $a = $this->industryStudent($world, $world['teacherA'], 'Siswa A', now()->subDays(10)->toDateString());
    $b = $this->industryStudent($world, $world['teacherA'], 'Siswa B', now()->subDays(10)->toDateString());
    $c = $this->industryStudent($world, $world['teacherB'], 'Siswa C', now()->subDays(10)->toDateString());

    foreach ([$a, $b, $c] as $application) {
        AssessmentSubmission::factory()->create([
            'form_id' => $world['form']->id,
            'application_id' => $application->id,
            'assessor_type' => 'industry',
            'defense_schedule_id' => null,
            'external_person_id' => $world['signer']->id,
            'component_score' => 88,
            'submitted_at' => now(),
            'locked_at' => now(),
        ]);
    }

    $d = $this->industryStudent($world, $world['teacherB'], 'Siswa D', now()->subDays(3)->toDateString());

    $link = m73IssueLink($world, $world['teacherB']);

    $this->withSession([
        'ext_link_id' => $link->id,
        'ext_verified_at' => now()->toIso8601String(),
    ])->get(route('external.industry-assessment'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('students', 1)
            ->where('students.0.name', 'Siswa D'));

    $this->withSession([
        'ext_link_id' => $link->id,
        'ext_verified_at' => now()->toIso8601String(),
    ])->post(route('external.industry-assessment.submit', ['application' => $d->id]), [
        'scores' => $this->industryScorePayload($world, 90),
    ])->assertRedirect(route('external.industry-assessment'));

    expect(AssessmentSubmission::query()
        ->where('application_id', $d->id)
        ->where('assessor_type', 'industry')
        ->firstOrFail()->component_score)->toBe('90.0000');

    $this->withSession([
        'ext_link_id' => $link->id,
        'ext_verified_at' => now()->toIso8601String(),
    ])->get(route('external.industry-assessment'))
        ->assertRedirect(route('external.finished'));

    expect(AssessmentSubmission::query()->whereIn('application_id', [$a->id, $b->id, $c->id])->count())->toBe(3);
});

it('menolak tautan dari guru yang tidak membimbing kelompok itu', function () {
    $world = $this->industryWorld();
    $this->industryStudent($world, $world['teacherA'], 'Siswa A', now()->subDays(10)->toDateString());

    $this->actingAs($world['teacherB'])
        ->withSession(['active_role' => Role::GuruPembimbing->value])
        ->post(route('industry-assessment.link', [
            'companyPeriod' => $world['period']->id,
            'major' => $world['major']->id,
        ]))
        ->assertNotFound();
});

it('menolak penerbitan tautan bila skema belum punya formulir industri', function () {
    $world = $this->industryWorld();
    $this->industryStudent($world, $world['teacherA'], 'Siswa A', now()->subDays(10)->toDateString());

    GradingScheme::query()->whereKey($world['scheme']->id)->update(['status' => 'draft']);

    $this->actingAs($world['teacherA'])
        ->withSession(['active_role' => Role::GuruPembimbing->value])
        ->post(route('industry-assessment.link', [
            'companyPeriod' => $world['period']->id,
            'major' => $world['major']->id,
        ]))
        ->assertSessionHasErrors('form');
});
