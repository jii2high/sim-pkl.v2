<?php

use App\Enums\ApprovalStep;
use App\Enums\ReportStatus;
use App\Enums\Role;
use App\Models\ExternalAccessLink;
use App\Models\GuidanceEntry;
use App\Models\ReportApproval;
use App\Notifications\InAppNotification;
use App\Notifications\MailNotification;
use App\Services\Support\BusinessDays;
use App\Services\Support\StuckDetector;
use Carbon\Carbon;
use Carbon\CarbonImmutable;
use Database\Seeders\Base\PermissionSeeder;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\Feature\Report\Concerns\BuildsReportChain;

uses(BuildsReportChain::class);

beforeEach(function (): void {
    Storage::fake('local');
    Notification::fake();
    $this->seed(PermissionSeeder::class);
});

function reminderDaysAgo(int $days): CarbonImmutable
{
    return app(BusinessDays::class)->addBusinessDays(Carbon::now('Asia/Jakarta'), -$days);
}

it('AC-40: reminds a teacher who has not answered guidance for 3 business days and lists it', function () {
    $world = $this->reportChainWorld();
    $report = $this->reportChainReport(
        $world,
        ReportStatus::DalamPengesahan,
        ApprovalStep::Kaprog,
        [ApprovalStep::GuruPembimbing],
    );

    $entry = GuidanceEntry::factory()->create([
        'application_id' => $report->application_id,
        'uploaded_at' => reminderDaysAgo(4),
    ]);

    $this->artisan('app:send-daily-reminders')->assertSuccessful();

    Notification::assertSentTo(
        $world['teacher'],
        InAppNotification::class,
        fn (InAppNotification $notification): bool => $notification->toArray($world['teacher'])['event'] === 'guidance.teacher_inactive',
    );

    expect(app(StuckDetector::class)->stuckGuidance()->pluck('entry.id')->all())->toContain($entry->id)
        ->and($entry->fresh()->last_reminded_at)->not->toBeNull();
})->group('AC-40');

it('AC-53: reminds a silent external signer, lists it for Hubin, and resends a fresh link', function () {
    $world = $this->reportChainWorld();
    $signers = $this->reportChainExternalSigners($world);
    $report = $this->reportChainReport(
        $world,
        ReportStatus::DalamPengesahan,
        ApprovalStep::PembimbingIndustri,
        [ApprovalStep::GuruPembimbing, ApprovalStep::Kaprog],
    );

    ReportApproval::query()
        ->where('report_id', $report->id)
        ->where('step_no', ApprovalStep::Kaprog->value)
        ->update(['signed_at' => reminderDaysAgo(4)]);

    $this->artisan('app:send-daily-reminders')->assertSuccessful();

    Notification::assertSentOnDemand(MailNotification::class, fn ($notification, $channels, $notifiable): bool => ($notifiable->routes['mail'] ?? null) === $signers['pembimbing']->email);
    Notification::assertSentTo(
        $signers['hubin'],
        InAppNotification::class,
        fn (InAppNotification $notification): bool => $notification->toArray($signers['hubin'])['event'] === 'signature.external_stuck',
    );

    $this->actingAs($signers['hubin'])
        ->withSession(['active_role' => Role::Hubin->value])
        ->get(route('tindak-lanjut.index'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('hubin/tindak-lanjut/index')
            ->has('stuckReports', 1));

    $this->actingAs($signers['hubin'])
        ->withSession(['active_role' => Role::Hubin->value])
        ->post(route('report.external.resend', ['report' => $report->id]))
        ->assertRedirect();

    expect($report->fresh()->current_step)->toBe(ApprovalStep::PembimbingIndustri)
        ->and(ExternalAccessLink::query()
            ->where('external_person_id', $signers['pembimbing']->id)
            ->whereNull('revoked_at')
            ->where('expires_at', '>', now())
            ->exists())->toBeTrue();
})->group('AC-53');

it('M8.2-1: running the command twice on the same day never repeats a marked reminder', function () {
    $world = $this->reportChainWorld();
    $signers = $this->reportChainExternalSigners($world);
    $report = $this->reportChainReport(
        $world,
        ReportStatus::DalamPengesahan,
        ApprovalStep::PembimbingIndustri,
        [ApprovalStep::GuruPembimbing, ApprovalStep::Kaprog],
    );

    GuidanceEntry::factory()->create([
        'application_id' => $report->application_id,
        'uploaded_at' => reminderDaysAgo(4),
    ]);

    ReportApproval::query()
        ->where('report_id', $report->id)
        ->where('step_no', ApprovalStep::Kaprog->value)
        ->update(['signed_at' => reminderDaysAgo(4)]);

    $this->artisan('app:send-daily-reminders')->assertSuccessful();
    $this->artisan('app:send-daily-reminders')->assertSuccessful();

    Notification::assertSentToTimes($world['teacher'], InAppNotification::class, 1);
    Notification::assertSentToTimes($signers['hubin'], InAppNotification::class, 1);
})->group('M8.2-1');

it('M8.2-1: notifies supervisors when the industry window opens', function () {
    $world = $this->reportChainWorld();
    $report = $this->reportChainReport($world);

    $report->application->update([
        'end_date' => Carbon::now('Asia/Jakarta')->addDays(30)->toDateString(),
    ]);

    $this->artisan('app:send-daily-reminders')->assertSuccessful();

    Notification::assertSentTo(
        $world['teacher'],
        InAppNotification::class,
        fn (InAppNotification $notification): bool => $notification->toArray($world['teacher'])['event'] === 'industry.window_opened',
    );
});

it('M8.2-1: reminds supervisors from H-7 when the industry link is still missing', function () {
    $world = $this->reportChainWorld();
    $report = $this->reportChainReport($world);

    $report->application->update([
        'end_date' => Carbon::now('Asia/Jakarta')->addDays(7)->toDateString(),
    ]);

    $this->artisan('app:send-daily-reminders')->assertSuccessful();

    Notification::assertSentTo(
        $world['teacher'],
        InAppNotification::class,
        fn (InAppNotification $notification): bool => $notification->toArray($world['teacher'])['event'] === 'industry.link_reminder',
    );
});

it('M8.2-1: digests a stuck report to the major head', function () {
    $world = $this->reportChainWorld();
    $report = $this->reportChainReport(
        $world,
        ReportStatus::DalamPengesahan,
        ApprovalStep::Kaprog,
        [ApprovalStep::GuruPembimbing],
    );

    $report->versions()->update(['created_at' => reminderDaysAgo(15)]);

    $this->artisan('app:send-daily-reminders')->assertSuccessful();

    Notification::assertSentTo(
        $world['kaprog'],
        InAppNotification::class,
        fn (InAppNotification $notification): bool => $notification->toArray($world['kaprog'])['event'] === 'flow.stuck',
    );
});
