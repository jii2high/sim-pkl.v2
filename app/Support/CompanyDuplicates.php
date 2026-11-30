<?php

namespace App\Support;

use App\Models\Company;
use Illuminate\Support\Str;

/**
 * Name/address similarity warning for BR-54 (AC-13). A near-miss is not a
 * duplicate: `SaveCompany` still saves and the screen shows the pair side by
 * side so Hubin decides whether to merge.
 */
final class CompanyDuplicates
{
    public const THRESHOLD = 0.85;

    /**
     * @return list<array{id: int, name: string, address: string|null, match: string, score: float}>
     */
    public function similar(string $name, ?string $address, ?int $exceptId = null): array
    {
        $needleName = Str::lower(trim($name));
        $needleAddress = Str::lower(trim((string) $address));

        $matches = [];

        $companies = Company::query()
            ->whereNull('merged_at')
            ->when($exceptId !== null, fn ($query) => $query->whereKeyNot($exceptId))
            ->get(['id', 'name', 'address']);

        foreach ($companies as $company) {
            $nameScore = $this->similarity($needleName, Str::lower($company->name));
            $addressScore = $needleAddress === '' || $company->address === null
                ? 0.0
                : $this->similarity($needleAddress, Str::lower($company->address));

            if ($nameScore >= self::THRESHOLD || $addressScore >= self::THRESHOLD) {
                $matches[] = [
                    'id' => $company->id,
                    'name' => $company->name,
                    'address' => $company->address,
                    'match' => $nameScore >= $addressScore ? 'name' : 'address',
                    'score' => round(max($nameScore, $addressScore), 3),
                ];
            }
        }

        return $matches;
    }

    /**
     * PHP's similar_text as a 0..1 score. `Str::similarity` is not part of this
     * Laravel line, so the helper lives here.
     */
    private function similarity(string $a, string $b): float
    {
        if ($a === '' || $b === '') {
            return 0.0;
        }

        similar_text($a, $b, $percent);

        return $percent / 100;
    }
}
