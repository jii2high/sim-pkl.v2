<?php

use App\Actions\Auth\SendActivationLink;
use App\Models\User;
use App\Notifications\ActivationLink;
use App\Notifications\InAppNotification;
use App\Notifications\MailNotification;
use App\Services\Notifications\NotifyEvent;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;

beforeEach(function (): void {
    Notification::fake();
});

it('M1.6 delivery: sends in-app rows to A audiences and email to E audiences', function () {
    $student = User::factory()->create();
    $principal = User::factory()->create();
    $majorHead = User::factory()->create();

    app(NotifyEvent::class)->dispatch('signature.step_waiting', $student, [
        'major_head' => [$majorHead],
        'principal' => [$principal],
    ], ['title' => 'Menunggu tanda tangan', 'body' => 'Laporan siap ditandatangani.']);

    Notification::assertSentTo($majorHead, InAppNotification::class, function (InAppNotification $notification, array $channels): bool {
        return $channels === ['database'];
    });

    Notification::assertSentTo($principal, MailNotification::class, function (MailNotification $notification, array $channels): bool {
        return $channels === ['mail'] && $notification->queue === 'mail';
    });

    Notification::assertSentTo($principal, InAppNotification::class);
    Notification::assertSentTo($principal, MailNotification::class);
    Notification::assertNotSentTo($majorHead, MailNotification::class);
});

it('M1.6 delivery: keeps both channels for an A + E event', function () {
    $student = User::factory()->create();

    app(NotifyEvent::class)->dispatch('letter.cover_issued', $student, [
        'student' => [$student],
    ]);

    Notification::assertSentTo($student, InAppNotification::class);
    Notification::assertSentTo($student, MailNotification::class);
});

it('M1.6 delivery: delivers only after the surrounding transaction commits', function () {
    $user = User::factory()->create();

    DB::transaction(function () use ($user): void {
        app(NotifyEvent::class)->dispatch('application.submitted', $user, [
            'major_head' => [$user],
        ]);

        Notification::assertNothingSent();
    });

    Notification::assertSentTo($user, InAppNotification::class);
});

it('M1.6 delivery: queues the set-password link on the critical queue', function () {
    $user = User::factory()->pendingActivation()->create();

    expect((new SendActivationLink)($user))->toBeTrue();

    Notification::assertSentTo(
        $user,
        ActivationLink::class,
        fn (ActivationLink $notification): bool => $notification->queue === 'critical',
    );
});

it('M1.6 delivery: rejects an unknown event or audience', function () {
    $user = User::factory()->create();
    $notify = app(NotifyEvent::class);

    expect(fn () => $notify->dispatch('missing.event', $user, ['student' => [$user]]))
        ->toThrow(InvalidArgumentException::class);

    expect(fn () => $notify->dispatch('letter.cover_issued', $user, ['hubin' => [$user]]))
        ->toThrow(InvalidArgumentException::class);
});
