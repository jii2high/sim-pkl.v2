<?php

namespace App\Actions\Letter;

use App\Models\Application;
use App\Models\Letter;
use App\Models\User;
use Illuminate\Validation\ValidationException;

/**
 * BR-14: Hubin may replace a certificate, recording why. The reason is
 * mandatory and the columns are limited to 500 characters; the replacement
 * itself is handled by {@see IssueCompletionLetter::issueReplacing()}.
 */
final class CancelAndReissueCompletionLetter
{
    public function __construct(private readonly IssueCompletionLetter $issues) {}

    /**
     * @throws ValidationException
     */
    public function handle(Application $application, Letter $letter, string $reason, User $actor): Letter
    {
        $reason = trim($reason);

        if (mb_strlen($reason) < 10) {
            throw ValidationException::withMessages([
                'reason' => 'Alasan penerbitan ulang minimal 10 karakter.',
            ]);
        }

        if (mb_strlen($reason) > 500) {
            throw ValidationException::withMessages([
                'reason' => 'Alasan penerbitan ulang maksimal 500 karakter.',
            ]);
        }

        return $this->issues->issueReplacing($application, $letter, $reason, $actor);
    }
}
