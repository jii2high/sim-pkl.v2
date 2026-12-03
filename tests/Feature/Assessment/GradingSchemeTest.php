<?php

use App\Enums\Role;
use App\Models\AcademicStaffAssignment;
use App\Models\AcademicYear;
use App\Models\AssessmentForm;
use App\Models\GradingScheme;
use App\Models\Major;
use App\Models\User;
use Database\Seeders\Base\PermissionSeeder;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function (): void {
    $this->seed(PermissionSeeder::class);
});

/**
 * @return array{
 *     year: AcademicYear, major: Major, industry: AssessmentForm,
 *     defense: AssessmentForm, kaprog: User
 * }
 */
function m72World(): array
{
    $year = AcademicYear::factory()->create([
        'name' => '2026/2027',
        'is_current' => true,
    ]);
    $major = Major::factory()->create(['code' => 'PPLG', 'name' => 'PPLG']);

    $kaprog = User::factory()->create();
    $kaprog->assignRole(Role::Kaprog->value);
    AcademicStaffAssignment::factory()->create([
        'user_id' => $kaprog->id,
        'academic_year_id' => $year->id,
        'major_id' => $major->id,
        'classroom_id' => null,
        'assignment_role' => 'kaprog',
    ]);

    $industry = AssessmentForm::factory()->create([
        'major_id' => $major->id,
        'academic_year_id' => $year->id,
        'assessor_type' => 'industry',
        'is_template' => false,
    ]);
    $defense = AssessmentForm::factory()->create([
        'major_id' => $major->id,
        'academic_year_id' => $year->id,
        'assessor_type' => 'defense',
        'is_template' => false,
    ]);

    return [
        'year' => $year,
        'major' => $major,
        'industry' => $industry,
        'defense' => $defense,
        'kaprog' => $kaprog,
    ];
}

/**
 * @param  array<string, mixed>  $world
 * @return array<string, mixed>
 */
function m72Payload(array $world, ?string $industryWeight = '50', ?string $defenseWeight = '50'): array
{
    return [
        'major_id' => $world['major']->id,
        'academic_year_id' => $world['year']->id,
        'passing_score' => '75',
        'components' => [
            ['form_id' => $world['industry']->id, 'label' => 'Nilai Industri', 'weight' => $industryWeight],
            ['form_id' => $world['defense']->id, 'label' => 'Nilai Sidang', 'weight' => $defenseWeight],
        ],
    ];
}

it('AC-33: total bobot tidak 100,00 ditolak dan skema valid tersimpan sebagai draf', function () {
    $world = m72World();

    $this->actingAs($world['kaprog'])
        ->withSession(['active_role' => Role::Kaprog->value])
        ->post(route('assessment.schemes.store'), m72Payload($world, '50', '40'))
        ->assertSessionHasErrors('components');

    expect(GradingScheme::query()->count())->toBe(0);

    $this->actingAs($world['kaprog'])
        ->withSession(['active_role' => Role::Kaprog->value])
        ->post(route('assessment.schemes.store'), m72Payload($world))
        ->assertRedirectContains('/penilaian');

    $scheme = GradingScheme::query()->firstOrFail();

    expect($scheme->status)->toBe('draft')
        ->and($scheme->passing_score)->toBe('75.00')
        ->and($scheme->components()->count())->toBe(2);

    $this->actingAs($world['kaprog'])
        ->withSession(['active_role' => Role::Kaprog->value])
        ->get(route('assessment.index', ['tab' => 'skema']))
        ->assertInertia(fn (Assert $page) => $page
            ->component('kaprog/assessment/index')
            ->where('tab', 'skema')
            ->has('schemes', 1)
            ->where('schemes.0.status', 'draft')
            ->where('schemes.0.components.0.weight', '50.00'));
});

it('AC-33: formulir yang sama atau jenis penilai sama ditolak', function () {
    $world = m72World();

    $duplicateForm = m72Payload($world);
    $duplicateForm['components'][1]['form_id'] = $world['industry']->id;

    $this->actingAs($world['kaprog'])
        ->withSession(['active_role' => Role::Kaprog->value])
        ->post(route('assessment.schemes.store'), $duplicateForm)
        ->assertSessionHasErrors('components');

    $sameAssessor = m72Payload($world);
    $third = AssessmentForm::factory()->create([
        'major_id' => $world['major']->id,
        'academic_year_id' => $world['year']->id,
        'assessor_type' => 'industry',
    ]);
    $sameAssessor['components'][1]['form_id'] = $third->id;

    $this->actingAs($world['kaprog'])
        ->withSession(['active_role' => Role::Kaprog->value])
        ->post(route('assessment.schemes.store'), $sameAssessor)
        ->assertSessionHasErrors('components');

    expect(GradingScheme::query()->count())->toBe(0);
});

it('M7.2-2: skema terkunci menolak ubah, duplikat menjadi draf yang bisa diubah', function () {
    $world = m72World();

    $this->actingAs($world['kaprog'])
        ->withSession(['active_role' => Role::Kaprog->value])
        ->post(route('assessment.schemes.store'), m72Payload($world))
        ->assertRedirectContains('/penilaian');

    $scheme = GradingScheme::query()->firstOrFail();
    $scheme->update(['locked_at' => now()]);

    $this->actingAs($world['kaprog'])
        ->withSession(['active_role' => Role::Kaprog->value])
        ->put(route('assessment.schemes.update', $scheme), m72Payload($world))
        ->assertSessionHasErrors('passing_score');

    $this->actingAs($world['kaprog'])
        ->withSession(['active_role' => Role::Kaprog->value])
        ->post(route('assessment.schemes.duplicate', $scheme), [
            'major_id' => $world['major']->id,
            'academic_year_id' => $world['year']->id,
        ])
        ->assertRedirectContains('/penilaian');

    $copy = GradingScheme::query()
        ->where('duplicated_from_scheme_id', $scheme->id)
        ->firstOrFail();

    expect($copy->status)->toBe('draft')
        ->and($copy->locked_at)->toBeNull()
        ->and($copy->published_at)->toBeNull()
        ->and($copy->components()->count())->toBe(2);

    $this->actingAs($world['kaprog'])
        ->withSession(['active_role' => Role::Kaprog->value])
        ->put(route('assessment.schemes.update', $copy), [
            'major_id' => $world['major']->id,
            'academic_year_id' => $world['year']->id,
            'passing_score' => '80',
            'components' => [
                ['form_id' => $world['industry']->id, 'label' => 'Nilai Industri', 'weight' => '60'],
                ['form_id' => $world['defense']->id, 'label' => 'Nilai Sidang', 'weight' => '40'],
            ],
        ])
        ->assertRedirectContains('/penilaian');

    expect($copy->fresh()->passing_score)->toBe('80.00');
});

it('hanya satu skema terbit per jurusan dan periode, terbit kedua mengarsipkan yang lama', function () {
    $world = m72World();

    $this->actingAs($world['kaprog'])
        ->withSession(['active_role' => Role::Kaprog->value])
        ->post(route('assessment.schemes.store'), m72Payload($world))
        ->assertRedirectContains('/penilaian');
    $first = GradingScheme::query()->firstOrFail();

    $this->actingAs($world['kaprog'])
        ->withSession(['active_role' => Role::Kaprog->value])
        ->post(route('assessment.schemes.publish', $first))
        ->assertRedirectContains('/penilaian');

    expect($first->fresh()->status)->toBe('published')
        ->and($first->fresh()->published_at)->not->toBeNull();

    $this->actingAs($world['kaprog'])
        ->withSession(['active_role' => Role::Kaprog->value])
        ->post(route('assessment.schemes.duplicate', $first), [
            'major_id' => $world['major']->id,
            'academic_year_id' => $world['year']->id,
        ])
        ->assertRedirectContains('/penilaian');

    $second = GradingScheme::query()
        ->where('duplicated_from_scheme_id', $first->id)
        ->firstOrFail();

    $this->actingAs($world['kaprog'])
        ->withSession(['active_role' => Role::Kaprog->value])
        ->post(route('assessment.schemes.publish', $second))
        ->assertRedirectContains('/penilaian');

    $published = GradingScheme::query()
        ->where('major_id', $world['major']->id)
        ->where('academic_year_id', $world['year']->id)
        ->where('status', 'published')
        ->pluck('id');

    expect($published->all())->toBe([$second->id])
        ->and($first->fresh()->status)->toBe('archived');
});

it('menolak Kaprog menyusun skema untuk jurusan di luar cakupannya', function () {
    $world = m72World();

    $other = Major::factory()->create(['code' => 'DKV', 'name' => 'DKV']);
    $otherYear = AcademicYear::factory()->create();

    $this->actingAs($world['kaprog'])
        ->withSession(['active_role' => Role::Kaprog->value])
        ->post(route('assessment.schemes.store'), [
            'major_id' => $other->id,
            'academic_year_id' => $otherYear->id,
            'passing_score' => null,
            'components' => [
                ['form_id' => $world['industry']->id, 'label' => 'Nilai Industri', 'weight' => '100'],
            ],
        ])
        ->assertNotFound();

    expect(GradingScheme::query()->count())->toBe(0);
});
