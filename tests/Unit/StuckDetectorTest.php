<?php

use App\Services\Assessment\IndustryAssessmentGroups;
use App\Services\Assessment\SchemeForms;
use App\Services\Settings\SettingsRepository;
use App\Services\Support\BusinessDays;
use App\Services\Support\StuckDetector;
use Carbon\CarbonImmutable;

function stuckDetector(): StuckDetector
{
    return new StuckDetector(
        new BusinessDays,
        new SettingsRepository,
        new IndustryAssessmentGroups(new SchemeForms),
    );
}

it('M8.2-1: counts only business days when comparing against the stuck threshold', function () {
    $detector = stuckDetector();

    $friday = CarbonImmutable::parse('2026-11-27', 'Asia/Jakarta');
    $monday = CarbonImmutable::parse('2026-11-30', 'Asia/Jakarta');
    $laterMonday = CarbonImmutable::parse('2026-12-14', 'Asia/Jakarta');

    expect($detector->exceedsStuckDays($friday, $monday, 10))->toBeFalse()
        ->and($detector->exceedsStuckDays($friday, $laterMonday, 10))->toBeTrue()
        ->and($detector->exceedsStuckDays($friday, $laterMonday, 11))->toBeFalse();
});

it('M8.2-1: handles month and year rollover for the stuck threshold', function () {
    $detector = stuckDetector();

    $christmasEve = CarbonImmutable::parse('2026-12-24', 'Asia/Jakarta');
    $newYear = CarbonImmutable::parse('2027-01-04', 'Asia/Jakarta');

    // Dec 25, 28, 29, 30, 31 + Jan 1, Jan 4 = 7 business days.
    expect($detector->exceedsStuckDays($christmasEve, $newYear, 6))->toBeTrue()
        ->and($detector->exceedsStuckDays($christmasEve, $newYear, 7))->toBeFalse()
        ->and($detector->reachesThreeBusinessDays(
            CarbonImmutable::parse('2026-12-31', 'Asia/Jakarta'),
            CarbonImmutable::parse('2027-01-05', 'Asia/Jakarta'),
        ))->toBeTrue();
});

it('M8.2-1: skips weekends for the three-business-day reminder window', function () {
    $detector = stuckDetector();

    $friday = CarbonImmutable::parse('2026-11-27', 'Asia/Jakarta');

    expect($detector->reachesThreeBusinessDays($friday, CarbonImmutable::parse('2026-11-30', 'Asia/Jakarta')))->toBeFalse()
        ->and($detector->reachesThreeBusinessDays($friday, CarbonImmutable::parse('2026-12-02', 'Asia/Jakarta')))->toBeTrue();
});

it('M8.2-1: opens the industry window on its start day and reminds from H-7', function () {
    $detector = stuckDetector();

    $end = CarbonImmutable::parse('2027-01-31', 'Asia/Jakarta');

    expect($detector->windowOpenedOn($end->subDays(30), $end->subDays(30)->addHours(7)))->toBeTrue()
        ->and($detector->windowOpenedOn($end->subDays(30), $end->subDays(29)))->toBeFalse()
        ->and($detector->linkReminderDue($end, $end->subDays(7)))->toBeTrue()
        ->and($detector->linkReminderDue($end, $end->subDays(8)))->toBeFalse();
});
