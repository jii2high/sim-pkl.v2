<?php

use App\Services\Documents\LetterNumberFormatter;

it('M1.5-4: renders the no token, padding, and sisipan', function () {
    $formatter = new LetterNumberFormatter;

    $format = '421.5/{no:4}{sisipan}/SMKN.1-CADISDIK WIL 3';

    expect($formatter->render($format, 270, 'a'))->toBe('421.5/0270.a/SMKN.1-CADISDIK WIL 3')
        ->and($formatter->render($format, 270))->toBe('421.5/0270/SMKN.1-CADISDIK WIL 3')
        ->and($formatter->render('{no}/KPG.11.01', 12))->toBe('12/KPG.11.01');
})->group('M1.5-4');

it('M1.5-4: rejects formats without one no token or with too many sisipan', function () {
    $formatter = new LetterNumberFormatter;

    expect($formatter->validate('421.5/{sisipan}/SMKN.1'))->not->toBeEmpty()
        ->and($formatter->validate('{no}/{no}'))->not->toBeEmpty()
        ->and($formatter->validate('{no}{sisipan}{sisipan}'))->not->toBeEmpty()
        ->and($formatter->validate('421.5/{no:4}{sisipan}/SMKN.1'))->toBeEmpty();
})->group('M1.5-4');

it('M1.5-4: rejects a rendered number above 100 characters', function () {
    $formatter = new LetterNumberFormatter;

    expect($formatter->validate(str_repeat('X', 100).'/{no}'))->not->toBeEmpty();
})->group('M1.5-4');

it('M1.5-4: rejects an invalid sisipan', function () {
    $formatter = new LetterNumberFormatter;

    expect(fn () => $formatter->render('{no}{sisipan}', 1, 'ABC!'))->toThrow(InvalidArgumentException::class);
})->group('M1.5-4');
