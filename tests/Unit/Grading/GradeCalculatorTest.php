<?php

use App\Services\Grading\GradeCalculator;
use Brick\Math\BigDecimal;

function m72Calculator(): GradeCalculator
{
    return new GradeCalculator;
}

it('M7.2-1: dua komponen 80 dan 90 berbobot 50:50 menghasilkan 85,00', function () {
    $calculator = m72Calculator();

    $industry = $calculator->componentAverage([80, 90]);
    $defense = $calculator->componentAverage([90, 90]);

    expect((string) $industry)->toBe('85.0000000000');

    $final = $calculator->finalScore([
        ['score' => $industry, 'weight' => '50'],
        ['score' => $defense, 'weight' => '50'],
    ]);

    expect($final)->toBe('87.50');
});

it('M7.2-1: pembulatan nilai akhir memakai HALF_UP', function () {
    $calculator = m72Calculator();

    expect($calculator->finalScore([
        ['score' => '84.995', 'weight' => '100'],
    ]))->toBe('85.00');

    expect($calculator->finalScore([
        ['score' => '84.994', 'weight' => '100'],
    ]))->toBe('84.99');
});

it('M7.2-1: ambang lulus opsional menentukan kelulusan', function () {
    $calculator = m72Calculator();

    expect($calculator->passes(null, '75.00'))->toBeNull()
        ->and($calculator->passes('', '75.00'))->toBeNull()
        ->and($calculator->passes('75.00', '75.00'))->toBeTrue()
        ->and($calculator->passes('75.01', '75.00'))->toBeFalse();
});

it('AC-76: rata-rata komponen hanya dari nilai butir, bukan alokasi waktu', function () {
    $calculator = m72Calculator();

    $average = $calculator->componentAverage([70, 80, 90]);

    expect($average)->toBeInstanceOf(BigDecimal::class)
        ->and((string) $average)->toBe('80.0000000000');
});
