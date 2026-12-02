<?php

namespace App\Services\Documents;

/**
 * One number returned by the allocator (TRD §9.2). `sequenceNo` is the shared
 * counter value, `sequenceSuffix` the optional sisipan, and `letterNumber` the
 * rendered value stored in `letters.letter_number`.
 */
final readonly class LetterNumber
{
    public function __construct(
        public int $sequenceNo,
        public string $sequenceSuffix,
        public string $letterNumber,
    ) {}
}
