<?php

namespace App\Services\Support;

use Symfony\Component\Finder\Finder;

/**
 * Reads the AC catalogue from the source documents and the AC ids embedded in
 * the test suite. Kept free of Artisan and container state so the coverage
 * gate itself can be tested with fixture directories (KT-22).
 */
final class AcCoverage
{
    public function __construct(
        private readonly string $prdPath,
        private readonly string $trdPath,
        private readonly string $testsPath,
    ) {}

    /**
     * AC ids defined in PRD §6 and TRD §2.2, sorted. Changelog mentions and
     * any other section are ignored on purpose.
     *
     * @return list<string>
     */
    public function definitions(): array
    {
        $ids = array_merge(
            $this->idsBetween($this->prdPath, '/^## 6\. /', '/^## 7\. /'),
            $this->idsBetween($this->trdPath, '/^### 2\.2 /', '/^## 3\. /'),
        );

        return $this->sortedUnique($ids);
    }

    /**
     * AC ids that appear in a test name (`it('AC-15: ...')`, `test('AC-15 ...')`)
     * or in a test group (`->group('AC-15')`, `->group(['AC-15', ...])`).
     *
     * @return list<string>
     */
    public function covered(): array
    {
        $ids = [];

        foreach ($this->phpFiles($this->testsPath) as $path) {
            $source = (string) file_get_contents($path);

            preg_match_all('/(?:it|test)\(\s*[\'"](AC-\d+)/', $source, $names);
            $ids = array_merge($ids, $names[1]);

            preg_match_all('/->group\(\s*([^)]*)\)/', $source, $groups);
            foreach ($groups[1] as $group) {
                preg_match_all('/AC-\d+/', $group, $match);
                $ids = array_merge($ids, $match[0]);
            }
        }

        return $this->sortedUnique($ids);
    }

    /**
     * Full gate report for the given milestone map and current milestone.
     *
     * - missing:  AC of a milestone <= current without a test
     * - unmapped: AC defined in the docs without a milestone owner
     * - unknown:  AC mapped in config but no longer defined in the docs
     *
     * @param  array<int, list<string>>  $milestones
     * @return array{total: int, required: list<string>, missing: list<string>, unmapped: list<string>, unknown: list<string>}
     */
    public function report(array $milestones, int $current): array
    {
        $definitions = $this->definitions();
        $covered = $this->covered();

        $owner = [];
        foreach ($milestones as $milestone => $ids) {
            foreach ($ids as $id) {
                $owner[$id] = (int) $milestone;
            }
        }

        $required = [];
        foreach ($definitions as $id) {
            if (isset($owner[$id]) && $owner[$id] <= $current) {
                $required[] = $id;
            }
        }

        return [
            'total' => count($definitions),
            'required' => $required,
            'missing' => array_values(array_diff($required, $covered)),
            'unmapped' => array_values(array_diff($definitions, array_keys($owner))),
            'unknown' => array_values(array_diff(array_keys($owner), $definitions)),
        ];
    }

    /**
     * @return list<string>
     */
    private function idsBetween(string $path, string $startPattern, string $endPattern): array
    {
        if (! is_file($path)) {
            return [];
        }

        $lines = file($path, FILE_IGNORE_NEW_LINES) ?: [];
        $ids = [];
        $inside = false;

        foreach ($lines as $line) {
            if (! $inside) {
                $inside = (bool) preg_match($startPattern, $line);

                continue;
            }

            if (preg_match($endPattern, $line)) {
                break;
            }

            if (preg_match('/^- (AC-\d+) \(/', $line, $match)) {
                $ids[] = $match[1];
            }
        }

        return $ids;
    }

    /**
     * @return list<string>
     */
    private function phpFiles(string $path): array
    {
        if (! is_dir($path)) {
            return [];
        }

        $files = [];
        foreach (Finder::create()->files()->in($path)->name('*.php') as $file) {
            $files[] = $file->getPathname();
        }

        return $files;
    }

    /**
     * @param  list<string>  $ids
     * @return list<string>
     */
    private function sortedUnique(array $ids): array
    {
        $ids = array_values(array_unique($ids));
        sort($ids);

        return $ids;
    }
}
