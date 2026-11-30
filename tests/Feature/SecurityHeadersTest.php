<?php

use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

it('sends the baseline security headers on every page', function () {
    $response = $this->get(route('home'));

    $response->assertOk()
        ->assertHeader('X-Content-Type-Options', 'nosniff')
        ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
        ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
        ->assertHeader('Permissions-Policy', 'camera=(), microphone=(), geolocation=(), payment=()');

    $policy = (string) $response->headers->get('Content-Security-Policy-Report-Only');

    expect($policy)
        ->toContain("default-src 'self'")
        ->toContain("object-src 'none'")
        ->toContain("frame-ancestors 'self'")
        ->toContain('nonce-');
});

it('renders a full-page screen instead of the default error page', function () {
    $this->get('/halaman-yang-tidak-ada')
        ->assertNotFound()
        ->assertInertia(fn (Assert $page) => $page
            ->component('errors/404')
            ->where('status', 404),
        );
});

it('shows the access-denied screen when the active role is missing', function () {
    $this->actingAs(User::factory()->create())
        ->get(route('beranda'))
        ->assertForbidden()
        ->assertInertia(fn (Assert $page) => $page->component('errors/403'));
});

it('keeps JSON error responses as JSON', function () {
    $this->getJson('/halaman-yang-tidak-ada')->assertNotFound();
});
