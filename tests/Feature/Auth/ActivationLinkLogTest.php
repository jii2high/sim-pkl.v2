<?php

use App\Actions\Auth\SendActivationLink;
use App\Models\User;
use App\Notifications\ActivationLink;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;

beforeEach(function (): void {
    Notification::fake();
});

it('M1.4-2: outside local, the log mailer never receives the set-password link', function () {
    config(['mail.default' => 'log']);
    Log::spy();

    $user = User::factory()->pendingActivation()->create();

    expect(app()->isLocal())->toBeFalse()
        ->and((new SendActivationLink)($user))->toBeFalse();

    Notification::assertNothingSent();

    Log::shouldHaveReceived('warning')
        ->once()
        ->withArgs(fn (string $message): bool => str_contains($message, 'Activation email skipped'));
});

it('M1.4-2: in local the log mailer is allowed to deliver the set-password link', function () {
    app()->detectEnvironment(fn (): string => 'local');
    config(['mail.default' => 'log']);

    $user = User::factory()->pendingActivation()->create();

    expect(app()->isLocal())->toBeTrue()
        ->and((new SendActivationLink)($user))->toBeTrue();

    Notification::assertSentTo($user, ActivationLink::class);
});
