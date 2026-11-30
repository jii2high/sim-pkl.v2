<?php

namespace App\Services\Documents;

use InvalidArgumentException;

/**
 * Single source for the letter-number formats (Milestone Â§1.2, BR-15).
 *
 * Tokens: `{no}` sequence number, `{no:4}` zero-padded to four digits,
 * `{sisipan}` empty or `.` + suffix. A format must contain exactly one `{no}`
 * token, at most one `{sisipan}`, and render to at most 100 characters.
 */
final class LetterNumberFormatter
{
    private const NO_TOKEN = '/\{no(?::(\d{1,2}))?\}/';

    public const MAX_LENGTH = 100;

    /**
     * @return list<string> user-facing messages; empty when the format is valid
     */
    public function validate(string $format): array
    {
        $errors = [];

        $count = preg_match_all(self::NO_TOKEN, $format);

        if ($count !== 1) {
            $errors[] = 'Format harus memuat tepat satu token {no} atau {no:4}.';
        }

        if (substr_count($format, '{sisipan}') > 1) {
            $errors[] = 'Format hanya boleh memuat satu token {sisipan}.';
        }

        if ($errors === []) {
            // Worst case: ten digits plus a three-character suffix.
            $rendered = $this->render($format, 9_999_999_999, 'abc');

            if (mb_strlen($rendered) > self::MAX_LENGTH) {
                $errors[] = 'Hasil nomor surat maksimal '.self::MAX_LENGTH.' karakter.';
            }
        }

        return $errors;
    }

    public function isValid(string $format): bool
    {
        return $this->validate($format) === [];
    }

    public function render(string $format, int $sequenceNo, string $suffix = ''): string
    {
        $suffix = trim($suffix);

        if ($suffix !== '' && preg_match('/^[a-z0-9]{1,3}$/', $suffix) !== 1) {
            throw new InvalidArgumentException('Sisipan harus 1-3 karakter huruf kecil atau angka.');
        }

        if (preg_match_all(self::NO_TOKEN, $format) !== 1) {
            throw new InvalidArgumentException('Format nomor surat tidak valid.');
        }

        $insert = $suffix === '' ? '' : '.'.$suffix;

        $number = (string) preg_replace_callback(self::NO_TOKEN, function (array $matches) use ($sequenceNo): string {
            $width = (int) ($matches[1] ?? 0);

            return $width > 0
                ? str_pad((string) $sequenceNo, $width, '0', STR_PAD_LEFT)
                : (string) $sequenceNo;
        }, $format);

        return str_replace('{sisipan}', $insert, (string) $number);
    }
}
