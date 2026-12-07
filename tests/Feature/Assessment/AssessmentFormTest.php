<?php

use App\Actions\Assessment\LockForm;
use App\Enums\Role;
use App\Models\AcademicStaffAssignment;
use App\Models\AcademicYear;
use App\Models\AssessmentForm;
use App\Models\AssessmentItem;
use App\Models\AssessmentSection;
use App\Models\AssessmentSubmission;
use App\Models\Major;
use App\Models\User;
use App\Support\MajorAlias;
use Database\Seeders\Base\AssessmentTemplateSeeder;
use Database\Seeders\Base\PermissionSeeder;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function (): void {
    $this->seed(PermissionSeeder::class);
});

/**
 * @return array{year: AcademicYear, major: Major, other: Major, kaprog: User}
 */
function m71World(): array
{
    $year = AcademicYear::factory()->create([
        'name' => '2026/2027',
        'is_current' => true,
    ]);
    $major = Major::factory()->create([
        'code' => 'PPLG',
        'name' => MajorAlias::OFFICIAL['PPLG'],
    ]);
    $other = Major::factory()->create([
        'code' => 'DKV',
        'name' => MajorAlias::OFFICIAL['DKV'],
    ]);

    $kaprog = User::factory()->create();
    $kaprog->assignRole(Role::Kaprog->value);
    AcademicStaffAssignment::factory()->create([
        'user_id' => $kaprog->id,
        'academic_year_id' => $year->id,
        'major_id' => $major->id,
        'classroom_id' => null,
        'assignment_role' => 'kaprog',
    ]);

    return ['year' => $year, 'major' => $major, 'other' => $other, 'kaprog' => $kaprog];
}

/**
 * @param  array<string, mixed>  $world
 * @return array<string, mixed>
 */
function m71Payload(array $world, string $title = 'Formulir Penilaian Prakerin'): array
{
    return [
        'major_id' => $world['major']->id,
        'academic_year_id' => $world['year']->id,
        'title' => $title,
        'assessor_type' => 'industry',
        'uses_time_allocation' => true,
        'has_attendance' => true,
        'has_notes' => true,
        'sections' => [
            [
                'title' => 'SOFT SKILL',
                'description' => null,
                'items' => [
                    ['label' => 'Etika Berkomunikasi', 'description' => null],
                    ['label' => 'Integritas dan Disiplin', 'description' => null],
                ],
            ],
        ],
    ];
}

it('AC-32: formulir dengan penilaian terkunci menolak ubah struktur, duplikat bisa diubah', function () {
    $world = m71World();
    $kaprog = $world['kaprog'];

    $this->actingAs($kaprog)
        ->withSession(['active_role' => Role::Kaprog->value])
        ->post(route('assessment.forms.store'), m71Payload($world))
        ->assertRedirectContains('/penilaian');

    $form = AssessmentForm::query()->where('major_id', $world['major']->id)->firstOrFail();

    AssessmentSubmission::factory()->create([
        'form_id' => $form->id,
        'assessor_type' => 'industry',
        'defense_schedule_id' => null,
    ]);

    app(LockForm::class)->handle($form);

    $this->actingAs($kaprog)
        ->withSession(['active_role' => Role::Kaprog->value])
        ->put(route('assessment.forms.update', $form), m71Payload($world, 'Struktur baru'))
        ->assertSessionHasErrors('title');

    expect($form->fresh()->locked_at)->not->toBeNull();

    $this->actingAs($kaprog)
        ->withSession(['active_role' => Role::Kaprog->value])
        ->post(route('assessment.forms.duplicate', $form), [
            'major_id' => $world['major']->id,
            'academic_year_id' => $world['year']->id,
            'title' => 'Salinan Formulir',
        ])
        ->assertRedirectContains('/penilaian');

    $copy = AssessmentForm::query()
        ->where('duplicated_from_form_id', $form->id)
        ->firstOrFail();

    expect($copy->is_template)->toBeFalse()
        ->and($copy->locked_at)->toBeNull()
        ->and($copy->sections()->count())->toBe(1)
        ->and($copy->sections()->firstOrFail()->items()->count())->toBe(2);

    $copyPayload = m71Payload($world, 'Salinan Formulir');
    $copyPayload['sections'][0]['items'][] = [
        'label' => 'Butir tambahan',
        'description' => 'Deskripsi panjang butir tambahan.',
    ];

    $this->actingAs($kaprog)
        ->withSession(['active_role' => Role::Kaprog->value])
        ->put(route('assessment.forms.update', $copy), $copyPayload)
        ->assertRedirectContains('/penilaian');

    expect($copy->fresh()->sections()->firstOrFail()->items()->count())->toBe(3);
});

it('M7.1-1: bagian teks saja dan butir berdeskripsi panjang tersimpan serta terbaca', function () {
    $world = m71World();

    $payload = m71Payload($world);
    $payload['sections'] = [
        [
            'title' => 'UMUM',
            'description' => 'Pada akhir fase F, peserta didik mampu menerapkan soft skill.',
            'items' => [],
        ],
        [
            'title' => 'ELEMEN',
            'description' => null,
            'items' => [
                [
                    'label' => 'Internalisasi dan Penerapan Soft Skill',
                    'description' => 'Etika berkomunikasi, integritas, disiplin, dan tanggung jawab.',
                ],
            ],
        ],
    ];

    $this->actingAs($world['kaprog'])
        ->withSession(['active_role' => Role::Kaprog->value])
        ->post(route('assessment.forms.store'), $payload)
        ->assertRedirectContains('/penilaian');

    $form = AssessmentForm::query()->where('major_id', $world['major']->id)->firstOrFail();

    expect($form->sections()->count())->toBe(2);

    $textOnly = $form->sections()->where('title', 'UMUM')->firstOrFail();
    expect($textOnly->items()->count())->toBe(0)
        ->and($textOnly->description)->toContain('Pada akhir fase F');

    $scored = $form->sections()->where('title', 'ELEMEN')->firstOrFail();
    expect($scored->items()->firstOrFail()->description)
        ->toContain('Etika berkomunikasi');

    $this->actingAs($world['kaprog'])
        ->withSession(['active_role' => Role::Kaprog->value])
        ->get(route('assessment.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('kaprog/assessment/index')
            ->where('tab', 'formulir')
            ->has('forms', 1)
            ->where('forms.0.sections.0.title', 'UMUM')
            ->where('forms.0.sections.0.items', [])
            ->where('forms.0.sections.1.items.0.label', 'Internalisasi dan Penerapan Soft Skill'));
});

it('AC-76: opsi Alokasi Waktu tersimpan dan diekspos apa adanya untuk tampilan', function () {
    $world = m71World();

    $payload = m71Payload($world);
    $payload['uses_time_allocation'] = false;

    $this->actingAs($world['kaprog'])
        ->withSession(['active_role' => Role::Kaprog->value])
        ->post(route('assessment.forms.store'), $payload)
        ->assertRedirectContains('/penilaian');

    $form = AssessmentForm::query()->where('major_id', $world['major']->id)->firstOrFail();

    expect($form->uses_time_allocation)->toBeFalse();

    $this->actingAs($world['kaprog'])
        ->withSession(['active_role' => Role::Kaprog->value])
        ->get(route('assessment.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('forms.0.uses_time_allocation', false));

    $update = m71Payload($world);
    $update['uses_time_allocation'] = true;

    $this->actingAs($world['kaprog'])
        ->withSession(['active_role' => Role::Kaprog->value])
        ->put(route('assessment.forms.update', $form), $update)
        ->assertRedirectContains('/penilaian');

    expect($form->fresh()->uses_time_allocation)->toBeTrue();
});

it('M7.1-3: an unlocked, unused form can be deleted with its sections and items', function () {
    $world = m71World();

    $this->actingAs($world['kaprog'])
        ->withSession(['active_role' => Role::Kaprog->value])
        ->post(route('assessment.forms.store'), m71Payload($world))
        ->assertRedirect();

    $form = AssessmentForm::query()->where('major_id', $world['major']->id)->firstOrFail();

    $this->actingAs($world['kaprog'])
        ->withSession(['active_role' => Role::Kaprog->value])
        ->delete(route('assessment.forms.destroy', $form))
        ->assertRedirectContains('/penilaian?tab=formulir');

    expect(AssessmentForm::query()->find($form->id))->toBeNull()
        ->and(AssessmentSection::query()->where('form_id', $form->id)->count())->toBe(0)
        ->and(AssessmentItem::query()->where('form_id', $form->id)->count())->toBe(0);

    $this->assertDatabaseHas('audit_logs', ['action' => 'assessment.form.deleted']);
})->group('M7.1-3');

it('M7.1-3: a locked form cannot be deleted', function () {
    $world = m71World();

    $this->actingAs($world['kaprog'])
        ->withSession(['active_role' => Role::Kaprog->value])
        ->post(route('assessment.forms.store'), m71Payload($world))
        ->assertRedirect();

    $form = AssessmentForm::query()->where('major_id', $world['major']->id)->firstOrFail();
    $form->forceFill(['locked_at' => now()])->save();

    $this->actingAs($world['kaprog'])
        ->withSession(['active_role' => Role::Kaprog->value])
        ->delete(route('assessment.forms.destroy', $form))
        ->assertSessionHasErrors('form');

    expect(AssessmentForm::query()->find($form->id))->not->toBeNull();
})->group('M7.1-3');

it('AC-77: template PPLG mengaktifkan kehadiran dan catatan, template DKV tidak', function () {
    $world = m71World();

    $hubin = User::factory()->create();
    $hubin->assignRole(Role::Hubin->value);

    $this->seed(AssessmentTemplateSeeder::class);
    $this->seed(AssessmentTemplateSeeder::class);

    $templates = AssessmentForm::query()->where('is_template', true)->get();

    expect($templates)->toHaveCount(2);

    $pplg = AssessmentForm::query()
        ->where('major_id', $world['major']->id)
        ->where('is_template', true)
        ->firstOrFail();
    $dkv = AssessmentForm::query()
        ->where('major_id', $world['other']->id)
        ->where('is_template', true)
        ->firstOrFail();

    expect($pplg->academic_year_id)->toBeNull()
        ->and($pplg->uses_time_allocation)->toBeTrue()
        ->and($pplg->has_attendance)->toBeTrue()
        ->and($pplg->has_notes)->toBeTrue()
        ->and($pplg->created_by)->toBe($hubin->id)
        ->and($pplg->sections()->count())->toBe(2);

    expect($dkv->uses_time_allocation)->toBeTrue()
        ->and($dkv->has_attendance)->toBeFalse()
        ->and($dkv->has_notes)->toBeFalse()
        ->and($dkv->sections()->count())->toBe(3);

    $umum = $dkv->sections()->where('title', 'UMUM')->firstOrFail();
    expect($umum->items()->count())->toBe(0)
        ->and($umum->description)->toContain('berwirausaha');

    $elemen = $dkv->sections()->where('title', 'ELEMEN')->firstOrFail();
    expect($elemen->items()->count())->toBe(4)
        ->and($elemen->items()->firstOrFail()->description)->toContain('K3LH');

    expect($pplg->title)->toContain(MajorAlias::OFFICIAL['PPLG']);
});

it('menolak Kaprog mengubah formulir jurusan lain', function () {
    $world = m71World();

    $foreign = AssessmentForm::factory()->create([
        'major_id' => $world['other']->id,
        'academic_year_id' => $world['year']->id,
        'created_by' => $world['kaprog']->id,
    ]);

    $payload = m71Payload($world);
    $payload['major_id'] = $world['other']->id;

    $this->actingAs($world['kaprog'])
        ->withSession(['active_role' => Role::Kaprog->value])
        ->put(route('assessment.forms.update', $foreign), $payload)
        ->assertNotFound();
});

it('AC-32: Kaprog hanya mengelola formulir jurusan jabatan Kaprog-nya', function () {
    $world = m71World();

    // The same user also supervises (guru) in the other major.
    AcademicStaffAssignment::factory()->create([
        'user_id' => $world['kaprog']->id,
        'academic_year_id' => $world['year']->id,
        'major_id' => $world['other']->id,
        'classroom_id' => null,
        'assignment_role' => 'guru',
    ]);

    AssessmentForm::factory()->create([
        'major_id' => $world['other']->id,
        'academic_year_id' => $world['year']->id,
        'created_by' => $world['kaprog']->id,
    ]);

    $this->actingAs($world['kaprog'])
        ->withSession(['active_role' => Role::Kaprog->value])
        ->get(route('assessment.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('majors', 1)
            ->where('majors.0.id', $world['major']->id)
            ->has('forms', 0)
            ->has('schemes', 0));

    $payload = m71Payload($world);
    $payload['major_id'] = $world['other']->id;

    $this->actingAs($world['kaprog'])
        ->withSession(['active_role' => Role::Kaprog->value])
        ->post(route('assessment.forms.store'), $payload)
        ->assertNotFound();

    expect(AssessmentForm::query()->where('major_id', $world['other']->id)->count())->toBe(1);
});
