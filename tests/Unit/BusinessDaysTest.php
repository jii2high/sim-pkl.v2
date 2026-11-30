<?php

use App\Services\Support\BusinessDays;
use Carbon\CarbonImmutable;

it('M1.5-2: counts Monday to Friday and skips weekends across boundaries', function () {
    $businessDays = new BusinessDays;

    $friday = CarbonImmutable::parse('2026-11-27 10:00', 'Asia/Jakarta');

    expect($businessDays->addBusinessDays($friday, 1)->toDateString())->toBe('2026-11-30')
        ->and($businessDays->addBusinessDays(CarbonImmutable::parse('2026-11-28', 'Asia/Jakarta'), 1)->toDateString())->toBe('2026-11-30')
        ->and($businessDays->addBusinessDays(CarbonImmutable::parse('2026-12-31', 'Asia/Jakarta'), 1)->toDateString())->toBe('2027-01-01')
        ->and($businessDays->addBusinessDays(CarbonImmutable::parse('2028-02-28', 'Asia/Jakarta'), 1)->toDateString())->toBe('2028-02-29')
        ->and($businessDays->addBusinessDays($friday, 0)->toDateString())->toBe('2026-11-27')
        ->and($businessDays->addBusinessDays($friday, 5)->toDateString())->toBe('2026-12-04')
        ->and($businessDays->addBusinessDays($friday, -1)->toDateString())->toBe('2026-11-26');
})->group('M1.5-2');

it('M1.5-2: measures business days in both directions', function () {
    $businessDays = new BusinessDays;

    $friday = CarbonImmutable::parse('2026-11-27', 'Asia/Jakarta');
    $monday = CarbonImmutable::parse('2026-11-30', 'Asia/Jakarta');
    $nextFriday = CarbonImmutable::parse('2026-12-04', 'Asia/Jakarta');

    expect($businessDays->diffInBusinessDays($friday, $monday))->toBe(1)
        ->and($businessDays->diffInBusinessDays($monday, $nextFriday))->toBe(4)
        ->and($businessDays->diffInBusinessDays($friday, $friday))->toBe(0)
        ->and($businessDays->diffInBusinessDays($nextFriday, $monday))->toBe(-4)
        ->and($businessDays->diffInBusinessDays(
            CarbonImmutable::parse('2026-12-31', 'Asia/Jakarta'),
            CarbonImmutable::parse('2027-01-04', 'Asia/Jakarta'),
        ))->toBe(2);
})->group('M1.5-2');

it('M1.5-2: recognises business days', function () {
    $businessDays = new BusinessDays;

    expect($businessDays->isBusinessDay('2026-11-30'))->toBeTrue()
        ->and($businessDays->isBusinessDay('2026-11-28'))->toBeFalse()
        ->and($businessDays->isBusinessDay('2026-11-29'))->toBeFalse();
})->group('M1.5-2');
