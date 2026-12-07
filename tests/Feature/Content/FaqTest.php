<?php

use App\Enums\Role;
use App\Models\Faq;
use App\Models\User;
use Database\Seeders\Base\PermissionSeeder;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function (): void {
    $this->seed(PermissionSeeder::class);
});

function faqHubin(): User
{
    $user = User::factory()->create();
    $user->assignRole(Role::Hubin->value);

    return $user;
}

it('AC-45: unpublished FAQ stays out of the public list and search', function () {
    $author = User::factory()->create();

    Faq::factory()->create([
        'question' => 'Apa itu PKL?',
        'answer' => 'Praktik Kerja Lapangan.',
        'is_published' => true,
        'sort_order' => 1,
        'created_by' => $author->id,
    ]);

    Faq::factory()->create([
        'question' => 'Draf rahasia?',
        'answer' => 'Belum boleh tampil.',
        'is_published' => false,
        'sort_order' => 2,
        'created_by' => $author->id,
    ]);

    $this->get(route('faq.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('public/faq')
            ->has('faqs.data', 1)
            ->where('faqs.data.0.question', 'Apa itu PKL?'));

    $this->get(route('faq.index', ['q' => 'Draf rahasia']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->has('faqs.data', 0));
})->group('AC-45');

it('AC-45: the landing page only shows published FAQs', function () {
    $author = User::factory()->create();

    Faq::factory()->create([
        'question' => 'Tampil di landing?',
        'is_published' => true,
        'created_by' => $author->id,
    ]);

    Faq::factory()->create([
        'question' => 'Sembunyi dari landing?',
        'is_published' => false,
        'created_by' => $author->id,
    ]);

    $this->get(route('home'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('public/landing')
            ->has('faqs', 1)
            ->where('faqs.0.question', 'Tampil di landing?'));
})->group('AC-45');

it('AC-45: the public pages need no login', function () {
    $this->get(route('home'))->assertOk();
    $this->get(route('faq.index'))->assertOk();
})->group('AC-45');

it('M2.4-1: raw HTML and script payloads are stripped from the rendered answer', function () {
    $author = User::factory()->create();

    Faq::factory()->create([
        'question' => 'Payload?',
        'answer' => "**Tebal**\n\n<script>alert('x')</script>\n\n<img src=x onerror=alert(1)>",
        'is_published' => true,
        'created_by' => $author->id,
    ]);

    $this->get(route('faq.index'))
        ->assertOk()
        ->assertInertia(function (Assert $page): void {
            $html = (string) $page->toArray()['props']['faqs']['data'][0]['answerHtml'];

            expect($html)
                ->toContain('<strong>Tebal</strong>')
                ->not->toContain('<script')
                ->not->toContain('<img')
                ->not->toContain('onerror');
        });
})->group('M2.4-1');

it('M2.4-1: an unsafe javascript link is not emitted', function () {
    $author = User::factory()->create();

    Faq::factory()->create([
        'question' => 'Tautan?',
        'answer' => '[klik](javascript:alert(1))',
        'is_published' => true,
        'created_by' => $author->id,
    ]);

    $this->get(route('faq.index'))
        ->assertOk()
        ->assertInertia(function (Assert $page): void {
            $html = (string) $page->toArray()['props']['faqs']['data'][0]['answerHtml'];

            expect($html)->not->toContain('javascript:');
        });
})->group('M2.4-1');

it('M2.4-1: only Hubin can manage FAQ and a save is audited', function () {
    $teacher = User::factory()->create();
    $teacher->assignRole(Role::GuruPembimbing->value);

    $this->actingAs($teacher)
        ->withSession(['active_role' => Role::GuruPembimbing->value])
        ->get(route('kelola-faq.index'))
        ->assertForbidden();

    $this->actingAs(faqHubin())
        ->withSession(['active_role' => Role::Hubin->value])
        ->post(route('kelola-faq.store'), [
            'question' => 'Bagaimana cara mengajukan?',
            'answer' => 'Lewat menu Pengajuan.',
            'is_published' => true,
        ])
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    $this->assertDatabaseHas('faqs', [
        'question' => 'Bagaimana cara mengajukan?',
        'is_published' => true,
    ]);
    $this->assertDatabaseHas('audit_logs', ['action' => 'faq.create']);
})->group('M2.4-1');

it('M2.4-2: the public motion module defers gsap and lenis and follows the animation preference', function () {
    $source = file_get_contents(resource_path('js/lib/public-motion.ts'));

    expect($source)
        ->toContain('useMotion')
        ->toContain("import('gsap')")
        ->toContain("import('gsap/ScrollTrigger')")
        ->toContain("import('lenis')")
        ->not->toMatch("/^import .* from ['\"]gsap['\"]/m")
        ->not->toMatch("/^import .* from ['\"]lenis['\"]/m");
})->group('M2.4-2');
