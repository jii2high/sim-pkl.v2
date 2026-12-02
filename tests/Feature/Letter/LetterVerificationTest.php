<?php

use App\Models\Letter;
use Inertia\Testing\AssertableInertia as Assert;

it('AC-17: a valid token shows only number, status, and issue date', function () {
    $letter = Letter::factory()->create([
        'verification_token_hash' => hash('sha256', 'token-valid'),
        'letter_number' => '421.5/0270.a/SMKN.1-CADISDIK WIL 3',
        'status' => 'berlaku',
        'issued_at' => '2026-04-21 09:00:00',
    ]);

    $this->get(route('verification.show', ['token' => 'token-valid']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('public/verification')
            ->where('result.found', true)
            ->where('result.number', '421.5/0270.a/SMKN.1-CADISDIK WIL 3')
            ->where('result.status', 'berlaku')
            ->where('result.issued_at', $letter->issued_at->toIso8601String()));
})->group('AC-17');

it('AC-17: an unknown token shows the neutral page without any data', function () {
    Letter::factory()->create([
        'verification_token_hash' => hash('sha256', 'token-valid'),
    ]);

    $response = $this->get(route('verification.show', ['token' => 'token-palsu']));

    $response->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('public/verification')
            ->where('result', ['found' => false]));

    expect($response->getContent())
        ->not->toContain('421/')
        ->not->toContain('token-valid');
})->group('AC-17');
