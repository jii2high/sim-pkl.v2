<?php

use App\Enums\Role;
use App\Models\ExternalAccessLink;
use Database\Seeders\Base\PermissionSeeder;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Feature\Assessment\Concerns\BuildsIndustryAssessment;

uses(BuildsIndustryAssessment::class);

beforeEach(function (): void {
    $this->seed(PermissionSeeder::class);
    Notification::fake();
});

it('M7.3-1: sebelum jendela tombol nonaktif dengan tanggal mulai dan server menolak', function () {
    $world = $this->industryWorld();
    $this->industryStudent($world, $world['teacherA'], 'Siswa A', now()->addDays(90)->toDateString());

    $this->actingAs($world['teacherA'])
        ->withSession(['active_role' => Role::GuruPembimbing->value])
        ->get(route('assessment.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('guru/assessment/index')
            ->has('groups', 1)
            ->where('groups.0.window_open', false)
            ->where('groups.0.window_start', now()->addDays(60)->toDateString()));

    $this->actingAs($world['teacherA'])
        ->withSession(['active_role' => Role::GuruPembimbing->value])
        ->post(route('industry-assessment.link', [
            'companyPeriod' => $world['period']->id,
            'major' => $world['major']->id,
        ]))
        ->assertSessionHasErrors('window');

    expect(ExternalAccessLink::query()->count())->toBe(0);
});

it('M7.3-1: setelah jendela terbuka tautan dapat diterbitkan', function () {
    $world = $this->industryWorld();
    $this->industryStudent($world, $world['teacherA'], 'Siswa A', now()->subDays(10)->toDateString());

    $this->actingAs($world['teacherA'])
        ->withSession(['active_role' => Role::GuruPembimbing->value])
        ->get(route('assessment.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('groups.0.window_open', true)
            ->where('groups.0.has_form', true)
            ->where('groups.0.signer_verified', true));

    $this->actingAs($world['teacherA'])
        ->withSession(['active_role' => Role::GuruPembimbing->value])
        ->post(route('industry-assessment.link', [
            'companyPeriod' => $world['period']->id,
            'major' => $world['major']->id,
        ]))
        ->assertRedirect();

    expect(ExternalAccessLink::query()
        ->where('company_period_id', $world['period']->id)
        ->where('major_id', $world['major']->id)
        ->whereNull('revoked_at')
        ->count())->toBe(1);
});
