<?php

use App\Enums\Role;
use App\Models\AuditLog;
use Database\Seeders\Base\PermissionSeeder;
use Illuminate\Support\Facades\Route;
use Tests\Feature\Monitoring\Concerns\BuildsMonitoringWorld;

uses(BuildsMonitoringWorld::class);

beforeEach(function (): void {
    $this->seed(PermissionSeeder::class);
});

it('M8.4-2: only Hubin may open the audit log', function () {
    $world = $this->monitoringWorld();

    $this->actingAs($world['kaprogA'])
        ->withSession(['active_role' => Role::Kaprog->value])
        ->get(route('audit.index'))
        ->assertForbidden();

    $this->actingAs($world['hubin'])
        ->withSession(['active_role' => Role::Hubin->value])
        ->get(route('audit.index'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('hubin/report/index')
            ->where('tab', 'audit'));
});

it('M8.4-2: filters by action, query, and date range', function () {
    $world = $this->monitoringWorld();

    $old = AuditLog::factory()->create(['action' => 'letter.completion.issued']);
    $old->forceFill(['created_at' => now()->subDays(10)])->save();

    AuditLog::factory()->create(['action' => 'settings.updated']);

    $this->actingAs($world['hubin'])
        ->withSession(['active_role' => Role::Hubin->value])
        ->get(route('audit.index', ['action' => 'letter.completion.issued']))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->has('logs.data', 1)
            ->where('logs.data.0.action', 'letter.completion.issued'));

    $this->actingAs($world['hubin'])
        ->withSession(['active_role' => Role::Hubin->value])
        ->get(route('audit.index', ['q' => 'settings']))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->has('logs.data', 1)
            ->where('logs.data.0.action', 'settings.updated'));

    $this->actingAs($world['hubin'])
        ->withSession(['active_role' => Role::Hubin->value])
        ->get(route('audit.index', [
            'from' => now()->subDays(15)->toDateString(),
            'to' => now()->subDays(5)->toDateString(),
        ]))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->has('logs.data', 1)
            ->where('logs.data.0.action', 'letter.completion.issued'));
});

it('M8.4-2: the audit log has no mutation route', function () {
    $route = Route::getRoutes()->getByName('audit.index');

    expect($route)->not->toBeNull()
        ->and($route->methods())->toBe(['GET', 'HEAD'])
        ->and(Route::getRoutes()->getByName('audit.update'))->toBeNull()
        ->and(Route::getRoutes()->getByName('audit.destroy'))->toBeNull();
});
