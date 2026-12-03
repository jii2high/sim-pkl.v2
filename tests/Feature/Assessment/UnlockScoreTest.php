<?php

use App\Enums\DefenseStatus;
use App\Enums\ExternalLinkKind;
use App\Enums\Role;
use App\Models\AssessmentSubmission;
use App\Models\DefenseSchedule;
use App\Models\ExternalAccessLink;
use Database\Seeders\Base\PermissionSeeder;
use Illuminate\Support\Facades\Notification;
use Tests\Feature\Assessment\Concerns\BuildsGrades;

uses(BuildsGrades::class);

beforeEach(function (): void {
    $this->seed(PermissionSeeder::class);
    Notification::fake();
});

it('AC-36: buka kunci membuka nilai dan menerbitkan ulang tautan penguji', function () {
    $world = $this->defenseWorld();
    $application = $this->defenseStudent($world, 'Siswa A');
    $submission = $this->defenseSubmission($world, $application, '60');

    $this->actingAs($world['kaprog'])
        ->withSession(['active_role' => Role::Kaprog->value])
        ->post(route('grades.unlock', ['submission' => $submission->id]), [
            'unlock_reason' => 'Nilai perlu direvisi penguji.',
        ])
        ->assertRedirect();

    $unlocked = $submission->fresh();

    expect($unlocked->locked_at)->toBeNull()
        ->and($unlocked->unlocked_at)->not->toBeNull()
        ->and($unlocked->unlock_reason)->toBe('Nilai perlu direvisi penguji.')
        ->and($unlocked->component_score)->toBe('60.0000');

    expect(DefenseSchedule::query()->findOrFail($unlocked->defense_schedule_id)->status)
        ->toBe(DefenseStatus::Scheduled);

    $link = ExternalAccessLink::query()
        ->where('purpose', ExternalLinkKind::Defense->value)
        ->where('external_person_id', $world['examinerA']->id)
        ->whereNull('revoked_at')
        ->latest('id')
        ->firstOrFail();

    $this->withSession([
        'ext_link_id' => $link->id,
        'ext_verified_at' => now()->toIso8601String(),
    ])->post(route('external.examiner.submit', ['schedule' => $unlocked->defense_schedule_id]), [
        'scores' => $this->defenseScorePayload($world, 90),
    ])->assertRedirect();

    $resubmitted = AssessmentSubmission::query()->findOrFail($submission->id);

    expect($resubmitted->component_score)->toBe('90.0000')
        ->and($resubmitted->locked_at)->not->toBeNull();
});

it('menolak buka kunci tanpa alasan yang cukup', function () {
    $world = $this->defenseWorld();
    $application = $this->defenseStudent($world, 'Siswa A');
    $submission = $this->defenseSubmission($world, $application, '60');

    $this->actingAs($world['kaprog'])
        ->withSession(['active_role' => Role::Kaprog->value])
        ->post(route('grades.unlock', ['submission' => $submission->id]), [
            'unlock_reason' => 'pendek',
        ])
        ->assertSessionHasErrors('unlock_reason');

    expect($submission->fresh()->locked_at)->not->toBeNull();
});
