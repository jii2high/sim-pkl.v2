<?php

namespace App\Support;

/**
 * Outcome of one import file (AC-12): how many rows were seen, how many landed,
 * and which rows were rejected with a reason. `errors` is stored verbatim in
 * `imports.errors_json`, so the UI can show the row number next to the reason.
 */
final class ImportResult
{
    /**
     * @param  list<array{row: int, message: string}>  $errors
     */
    public function __construct(
        public readonly int $total,
        public readonly int $imported,
        public readonly array $errors,
    ) {}

    public function failed(): int
    {
        return count($this->errors);
    }
}
