<?php

use App\Enums\Role;
use App\Models\AcademicYear;
use App\Models\CompanyPeriod;
use App\Models\Letter;
use App\Models\LetterNumberSequence;
use App\Models\User;
use Database\Seeders\Base\PermissionSeeder;

beforeEach(function (): void {
    $this->seed(PermissionSeeder::class);
});

function counterHubin(): User
{
    $user = User::factory()->create();
    $user->assignRole(Role::Hubin->value);

    return $user;
}

/**
 * @return array{year: AcademicYear, period: CompanyPeriod}
 */
function counterYear(): array
{
    $year = AcademicYear::factory()->create(['is_current' => true]);
    $period = CompanyPeriod::factory()->create(['academic_year_id' => $year->id]);

    return ['year' => $year, 'period' => $period];
}

it('M1.5-5: accepts a higher number and audits the advance', function () {
    ['year' => $year, 'period' => $period] = counterYear();
    LetterNumberSequence::create(['academic_year_id' => $year->id, 'last_number' => 100]);
    Letter::factory()->create([
        'academic_year_id' => $year->id,
        'company_period_id' => $period->id,
        'sequence_no' => 270,
    ]);

    $this->actingAs(counterHubin())
        ->withSession(['active_role' => Role::Hubin->value])
        ->put(route('settings.letter-counter'), ['next_number' => 300])
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    expect(LetterNumberSequence::query()->firstOrFail()->last_number)->toBe(300);

    $log = DB::table('audit_logs')->where('action', 'letter_counter.advance')->first();

    expect($log)->not->toBeNull()
        ->and(json_decode((string) $log->old_values, true))->toBe(['last_number' => 100])
        ->and(json_decode((string) $log->new_values, true))->toBe(['last_number' => 300]);
})->group('M1.5-5');

it('M1.5-5: rejects a number below the highest issued and audits the attempt without rolling it back', function () {
    ['year' => $year, 'period' => $period] = counterYear();
    LetterNumberSequence::create(['academic_year_id' => $year->id, 'last_number' => 100]);
    Letter::factory()->create([
        'academic_year_id' => $year->id,
        'company_period_id' => $period->id,
        'sequence_no' => 270,
    ]);

    $this->actingAs(counterHubin())
        ->withSession(['active_role' => Role::Hubin->value])
        ->put(route('settings.letter-counter'), ['next_number' => 200])
        ->assertRedirect()
        ->assertSessionHasErrors('next_number');

    expect(LetterNumberSequence::query()->firstOrFail()->last_number)->toBe(100);

    $log = DB::table('audit_logs')->where('action', 'letter_counter.reject')->first();

    expect($log)->not->toBeNull()
        ->and(json_decode((string) $log->new_values, true))->toBe(['requested' => 200]);
})->group('M1.5-5');

it('M1.5-5: rejects a number that does not advance the counter', function () {
    ['year' => $year] = counterYear();
    LetterNumberSequence::create(['academic_year_id' => $year->id, 'last_number' => 300]);

    $this->actingAs(counterHubin())
        ->withSession(['active_role' => Role::Hubin->value])
        ->put(route('settings.letter-counter'), ['next_number' => 250])
        ->assertRedirect()
        ->assertSessionHasErrors('next_number');

    expect(LetterNumberSequence::query()->firstOrFail()->last_number)->toBe(300);
})->group('M1.5-5');
