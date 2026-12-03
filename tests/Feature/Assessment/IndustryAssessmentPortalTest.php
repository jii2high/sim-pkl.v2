<?php

use App\Enums\Role;
use App\Models\AssessmentScore;
use App\Models\AssessmentSubmission;
use App\Models\ExternalAccessLink;
use Database\Seeders\Base\PermissionSeeder;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Feature\Assessment\Concerns\BuildsIndustryAssessment;

uses(BuildsIndustryAssessment::class);

beforeEach(function (): void {
    $this->seed(PermissionSeeder::class);
    Notification::fake();
});

/**
 * @param  array<string, mixed>  $world
 */
function m73PortalLink(array $world): ExternalAccessLink
{
    test()->actingAs($world['teacherA'])
        ->withSession(['active_role' => Role::GuruPembimbing->value])
        ->post(route('industry-assessment.link', [
            'companyPeriod' => $world['period']->id,
            'major' => $world['major']->id,
        ]))
        ->assertRedirect();

    return ExternalAccessLink::query()->latest('id')->firstOrFail();
}

it('AC-76: alokasi waktu tampil saat aktif tetapi tidak memengaruhi rata-rata nilai', function () {
    $world = $this->industryWorld();
    $application = $this->industryStudent($world, $world['teacherA'], 'Siswa A', now()->subDays(10)->toDateString());

    $link = m73PortalLink($world);

    $items = $world['form']->items()->orderBy('id')->get();

    $session = [
        'ext_link_id' => $link->id,
        'ext_verified_at' => now()->toIso8601String(),
    ];

    $this->withSession($session)
        ->get(route('external.industry-assessment'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('form.uses_time_allocation', true)
            ->has('form.sections.0.items', 2));

    $this->withSession($session)->post(route('external.industry-assessment.submit', ['application' => $application->id]), [
        'scores' => [
            ['item_id' => $items[0]->id, 'score' => 70, 'time_allocation' => 12],
            ['item_id' => $items[1]->id, 'score' => 80, 'time_allocation' => 8],
        ],
    ])->assertRedirect(route('external.industry-assessment'));

    $submission = AssessmentSubmission::query()->where('application_id', $application->id)->firstOrFail();

    expect($submission->component_score)->toBe('75.0000')
        ->and(AssessmentScore::query()->where('submission_id', $submission->id)->count())->toBe(2);
});

it('AC-76: kolom alokasi waktu hilang dan tidak disimpan saat opsi nonaktif', function () {
    $world = $this->industryWorld();
    $application = $this->industryStudent($world, $world['teacherA'], 'Siswa B', now()->subDays(10)->toDateString());

    $world['form']->update(['uses_time_allocation' => false, 'has_attendance' => false, 'has_notes' => false]);

    $link = m73PortalLink($world);

    $items = $world['form']->items()->orderBy('id')->get();

    $session = [
        'ext_link_id' => $link->id,
        'ext_verified_at' => now()->toIso8601String(),
    ];

    $this->withSession($session)
        ->get(route('external.industry-assessment'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('form.uses_time_allocation', false));

    $this->withSession($session)->post(route('external.industry-assessment.submit', ['application' => $application->id]), [
        'scores' => [
            ['item_id' => $items[0]->id, 'score' => 60, 'time_allocation' => 20],
            ['item_id' => $items[1]->id, 'score' => 80],
        ],
    ])->assertRedirect(route('external.industry-assessment'));

    $submission = AssessmentSubmission::query()->where('application_id', $application->id)->firstOrFail();

    expect(AssessmentScore::query()
        ->where('submission_id', $submission->id)
        ->whereNotNull('time_allocation')
        ->count())->toBe(0);
});

it('AC-77: kehadiran dan catatan tampil serta tersimpan hanya saat opsi aktif', function () {
    $world = $this->industryWorld();
    $application = $this->industryStudent($world, $world['teacherA'], 'Siswa PPLG', now()->subDays(10)->toDateString());

    $link = m73PortalLink($world);

    $session = [
        'ext_link_id' => $link->id,
        'ext_verified_at' => now()->toIso8601String(),
    ];

    $this->withSession($session)
        ->get(route('external.industry-assessment'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('form.has_attendance', true)
            ->where('form.has_notes', true));

    $this->withSession($session)->post(route('external.industry-assessment.submit', ['application' => $application->id]), [
        'scores' => $this->industryScorePayload($world, 85),
        'sick_count' => 1,
        'permit_count' => 2,
        'absent_count' => 0,
        'notes' => 'Baik dan disiplin.',
    ])->assertRedirect(route('external.industry-assessment'));

    $submission = AssessmentSubmission::query()->where('application_id', $application->id)->firstOrFail();

    expect($submission->sick_count)->toBe(1)
        ->and($submission->permit_count)->toBe(2)
        ->and($submission->absent_count)->toBe(0)
        ->and($submission->notes)->toBe('Baik dan disiplin.');
});

it('AC-77: formulir tanpa kehadiran dan catatan mengabaikan isian tersebut', function () {
    $world = $this->industryWorld();
    $application = $this->industryStudent($world, $world['teacherA'], 'Siswa DKV', now()->subDays(10)->toDateString());

    $world['form']->update(['has_attendance' => false, 'has_notes' => false]);

    $link = m73PortalLink($world);

    $session = [
        'ext_link_id' => $link->id,
        'ext_verified_at' => now()->toIso8601String(),
    ];

    $this->withSession($session)
        ->get(route('external.industry-assessment'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('form.has_attendance', false)
            ->where('form.has_notes', false));

    $this->withSession($session)->post(route('external.industry-assessment.submit', ['application' => $application->id]), [
        'scores' => $this->industryScorePayload($world, 80),
        'sick_count' => 5,
        'permit_count' => 5,
        'absent_count' => 5,
        'notes' => 'Tidak boleh tersimpan.',
    ])->assertRedirect(route('external.industry-assessment'));

    $submission = AssessmentSubmission::query()->where('application_id', $application->id)->firstOrFail();

    expect($submission->sick_count)->toBeNull()
        ->and($submission->permit_count)->toBeNull()
        ->and($submission->absent_count)->toBeNull()
        ->and($submission->notes)->toBeNull();
});
