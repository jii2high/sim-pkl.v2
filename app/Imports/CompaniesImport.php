<?php

namespace App\Imports;

use App\Actions\Company\SaveCompany;
use App\Models\Company;
use App\Support\ImportResult;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\ValidationException;
use Maatwebsite\Excel\Concerns\Import;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Maatwebsite\Excel\Facades\Excel;

/**
 * Company import (M2.3): nama, alamat, email, website, telepon, kontak. A row
 * whose normalized email/website/phone already exists updates that company
 * instead of creating a duplicate; a row matching more than one company is
 * reported so Hubin can merge first.
 *
 * shortcut: reads the whole sheet into memory; revisit with chunking above
 * ~20k rows.
 */
final class CompaniesImport implements Import, WithHeadingRow
{
    public function __construct(private readonly SaveCompany $saveCompany) {}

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
                $this->storeRow($row);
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

        if ($name === '') {
            throw $this->fail('Nama perusahaan wajib diisi.');
        }

        $email = Company::normalizeEmail($this->nullable($row['email'] ?? null));
        $website = Company::normalizeWebsite($this->nullable($row['website'] ?? null));
        $phone = Company::normalizePhone($this->nullable($row['telepon'] ?? null));

        $existing = null;

        if ($email !== null || $website !== null || $phone !== null) {
            $matches = Company::query()
                ->where(function (Builder $query) use ($email, $website, $phone): void {
                    if ($email !== null) {
                        $query->orWhere('email_normalized', $email);
                    }

                    if ($website !== null) {
                        $query->orWhere('website_normalized', $website);
                    }

                    if ($phone !== null) {
                        $query->orWhere('phone_normalized', $phone);
                    }
                })
                ->limit(2)
                ->get();

            if ($matches->count() > 1) {
                throw $this->fail('Data cocok dengan lebih dari satu perusahaan. Gabungkan duplikat itu dulu.');
            }

            $existing = $matches->first();
        }

        $this->saveCompany->handle([
            'name' => $name,
            'address' => $this->nullable($row['alamat'] ?? null),
            'email' => $this->nullable($row['email'] ?? null),
            'website' => $this->nullable($row['website'] ?? null),
            'phone' => $this->nullable($row['telepon'] ?? null),
            'contact_name' => $this->nullable($row['kontak'] ?? null),
            'is_active' => true,
        ], $existing);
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
