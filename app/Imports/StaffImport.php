<?php

namespace App\Imports;

use App\Models\StaffProfile;
use App\Models\User;
use App\Support\ImportResult;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Maatwebsite\Excel\Concerns\Import;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Maatwebsite\Excel\Facades\Excel;

/**
 * Staff import (M2.2-1): nama, email, nip, pangkat. Roles are not in the sheet
 * (K3) — a staff account gets its role from the assignment screen or the
 * account form. Identity is the school email; NIP updates the same profile.
 *
 * shortcut: reads the whole sheet into memory; revisit with chunking above
 * ~20k rows.
 */
final class StaffImport implements Import, WithHeadingRow
{
    /**
     * @return list<array<string, mixed>>
     */
    public function read(string $path): array
    {
        /** @var array<int, array<int, array<string, mixed>>> $sheets */
        $sheets = Excel::toArray($this, $path);

        return array_values($sheets[0] ?? []);
    }

    /**
     * @param  list<array<string, mixed>>  $rows
     */
    public function process(array $rows): ImportResult
    {
        $errors = [];
        $imported = 0;
        $total = 0;

        foreach ($rows as $index => $row) {
            if (! $this->isFilled($row)) {
                continue;
            }

            $total++;

            try {
                DB::transaction(fn () => $this->storeRow($row));
                $imported++;
            } catch (ValidationException $exception) {
                $errors[] = [
                    'row' => $index + 2,
                    'message' => $this->firstMessage($exception),
                ];
            }
        }

        return new ImportResult($total, $imported, $errors);
    }

    /**
     * @param  array<string, mixed>  $row
     */
    private function storeRow(array $row): void
    {
        $name = $this->text($row['nama'] ?? null);
        $email = Str::lower($this->text($row['email'] ?? null));
        $nip = $this->nullable($row['nip'] ?? null);
        $rank = $this->nullable($row['pangkat'] ?? null);

        if ($name === '') {
            throw $this->fail('Nama wajib diisi.');
        }

        if (
            filter_var($email, FILTER_VALIDATE_EMAIL) === false
            || ! Str::endsWith($email, '@'.User::SCHOOL_EMAIL_DOMAIN)
        ) {
            throw $this->fail('Email wajib memakai domain @'.User::SCHOOL_EMAIL_DOMAIN.'.');
        }

        $user = User::query()->where('email_normalized', $email)->first();

        if ($user === null) {
            $user = User::create([
                'name' => $name,
                'email' => $email,
                'password' => null,
            ]);
        } else {
            $user->forceFill(['name' => $name])->save();
        }

        if ($nip !== null) {
            $conflict = StaffProfile::query()
                ->where('nip', $nip)
                ->where('user_id', '!=', $user->id)
                ->exists();

            if ($conflict) {
                throw $this->fail('NIP sudah dipakai staf lain.');
            }
        }

        StaffProfile::query()->updateOrCreate(
            ['user_id' => $user->id],
            ['nip' => $nip, 'rank_title' => $rank],
        );
    }

    /**
     * @param  array<string, mixed>  $row
     */
    private function isFilled(array $row): bool
    {
        foreach ($row as $value) {
            if ($this->text($value) !== '') {
                return true;
            }
        }

        return false;
    }

    private function firstMessage(ValidationException $exception): string
    {
        $messages = $exception->errors();
        $first = reset($messages);

        return is_array($first) ? (string) reset($first) : 'Data tidak valid.';
    }

    private function fail(string $message): ValidationException
    {
        return ValidationException::withMessages(['row' => $message]);
    }

    private function text(mixed $value): string
    {
        if (is_float($value) && floor($value) === $value) {
            return number_format($value, 0, '', '');
        }

        return trim((string) $value);
    }

    private function nullable(mixed $value): ?string
    {
        $value = $this->text($value);

        return $value === '' ? null : $value;
    }
}
