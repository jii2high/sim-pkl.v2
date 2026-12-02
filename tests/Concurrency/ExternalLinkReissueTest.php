<?php

use App\Actions\External\IssueLink;
use App\Enums\ExternalLinkKind;
use App\Models\ExternalAccessLink;
use App\Models\ExternalPerson;
use App\Models\User;
use Illuminate\Support\Facades\Concurrency;

/**
 * Declared outside the Pest test so the child process can unserialize it. It
 * mirrors one issuance: lock the target, revoke the old link, insert the new.
 */
function concurrentReissueLink(int $personId, int $actorId, string $reason): Closure
{
    return function () use ($personId, $actorId, $reason): string {
        $person = ExternalPerson::findOrFail($personId);
        $actor = User::findOrFail($actorId);

        app(IssueLink::class)->handle(
            ExternalLinkKind::ReportSigning,
            $person,
            $actor,
            reason: $reason,
        );

        return 'ok';
    };
}

it('M6.3-2: penerbitan ulang tautan bersamaan menyisakan satu tautan aktif', function () {
    $actor = User::factory()->create();
    $person = ExternalPerson::factory()->create();

    $results = Concurrency::run([
        concurrentReissueLink($person->id, $actor->id, 'terbit ulang a'),
        concurrentReissueLink($person->id, $actor->id, 'terbit ulang b'),
    ]);

    $active = ExternalAccessLink::query()
        ->where('external_person_id', $person->id)
        ->whereNull('revoked_at')
        ->count();

    expect($results)->toBe(['ok', 'ok'])
        ->and($active)->toBe(1)
        ->and(ExternalAccessLink::query()->where('external_person_id', $person->id)->count())->toBe(2);
})->group('concurrency')->group('M6.3-2');
