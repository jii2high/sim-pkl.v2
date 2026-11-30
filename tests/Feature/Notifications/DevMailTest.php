<?php

use App\Models\User;
use App\Notifications\MailNotification;
use App\Providers\AppServiceProvider;
use Illuminate\Support\Facades\Mail;
use Symfony\Component\Mime\Email;

it('M1.6-2: sends every email to the dev mailbox and records the original recipient', function () {
    config([
        'mail.default' => 'array',
        'mail.dev_recipient' => 'dev@smkn1kotabekasi.sch.id',
    ]);

    $user = User::factory()->create([
        'email' => 'guru@smkn1kotabekasi.sch.id',
    ]);

    $user->notify(new MailNotification(
        'account.created',
        'Akun dibuat',
        'Tautan atur password sudah dikirim.',
        '/masuk',
    ));

    $messages = Mail::mailer()->getSymfonyTransport()->messages();

    expect($messages)->toHaveCount(1);

    $email = $messages[0]->getOriginalMessage();

    expect($email)->toBeInstanceOf(Email::class);

    $to = $email->getTo();

    expect($to)->toHaveCount(1)
        ->and($to[0]->getAddress())->toBe('dev@smkn1kotabekasi.sch.id')
        ->and($email->getSubject())->toBe('[to: guru@smkn1kotabekasi.sch.id] Akun dibuat')
        ->and($email->getHeaders()->get('X-Original-To')?->getBodyAsString())
        ->toBe('guru@smkn1kotabekasi.sch.id');
})->group('M1.6-2');

it('M1.6-2: refuses to boot production with a dev mailbox configured', function () {
    $previous = $this->app['env'];

    try {
        $this->app['env'] = 'production';
        config(['mail.dev_recipient' => 'dev@smkn1kotabekasi.sch.id']);

        (new AppServiceProvider($this->app))->boot();
    } finally {
        $this->app['env'] = $previous;
    }
})->throws(RuntimeException::class)->group('M1.6-2');
