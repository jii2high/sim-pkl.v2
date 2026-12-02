<?php

namespace App\Actions\Letter;

use App\Models\IntroductionGroup;
use App\Models\Letter;
use App\Models\User;
use Illuminate\Validation\ValidationException;

/**
 * BR-14: Hubin may cancel a letter and issue its replacement. The reason is
 * mandatory (columns are limited to 500 characters) and the replacement gets a
 * new number; the old PDF is never changed, only its status (AC-21).
 */
final class CancelAndReissueLetter
{
    public function __construct(private readonly IssueIntroductionLetter $issues) {}

    /**
     * @throws ValidationException
     */
    public function handle(IntroductionGroup $group, string $reason, User $actor): Letter
    {
        $reason = trim($reason);

        if (mb_strlen($reason) < 10) {
            throw ValidationException::withMessages([
                'reason' => 'Alasan pembatalan minimal 10 karakter.',
            ]);
        }

        if (mb_strlen($reason) > 500) {
            throw ValidationException::withMessages([
                'reason' => 'Alasan pembatalan maksimal 500 karakter.',
            ]);
        }

        return $this->issues->issueReplacing($group, $reason, $actor);
    }
}
