<?php

use App\Services\Support\AcCoverage;

/**
 * Build throwaway docs + tests so the gate logic is exercised without the
 * real 67-AC catalogue.
 *
 * @param  array<string, string>  $tests  filename => source
 * @return array{0: AcCoverage, 1: string}
 */
function fixtureCoverage(array $tests = []): array
{
    $root = sys_get_temp_dir().DIRECTORY_SEPARATOR.'ac-coverage-'.uniqid();
    mkdir($root.DIRECTORY_SEPARATOR.'docs', 0777, true);
    mkdir($root.DIRECTORY_SEPARATOR.'tests', 0777, true);

    file_put_contents($root.DIRECTORY_SEPARATOR.'docs'.DIRECTORY_SEPARATOR.'PRD.md', <<<'MD'
## 6. Modul
- AC-01 (BR-01): first
- AC-02 (BR-02): second
## 7. Layar
- AC-99 (BR-99): changelog mention must not count
MD);

    file_put_contents($root.DIRECTORY_SEPARATOR.'docs'.DIRECTORY_SEPARATOR.'TRD.md', <<<'MD'
### 2.2 Kebutuhan sistem
- AC-03 (§1): third
## 3. Arsitektur
MD);

    foreach ($tests as $name => $source) {
        file_put_contents($root.DIRECTORY_SEPARATOR.'tests'.DIRECTORY_SEPARATOR.$name, $source);
    }

    return [
        new AcCoverage(
            $root.DIRECTORY_SEPARATOR.'docs'.DIRECTORY_SEPARATOR.'PRD.md',
            $root.DIRECTORY_SEPARATOR.'docs'.DIRECTORY_SEPARATOR.'TRD.md',
            $root.DIRECTORY_SEPARATOR.'tests',
        ),
        $root,
    ];
}

it('M1.1-2: fails an AC of the current milestone without a test', function () {
    [$coverage, $root] = fixtureCoverage([
        'AlphaTest.php' => "<?php\nit('AC-01: first', fn () => true);\n",
        'BetaTest.php' => "<?php\nit('second', fn () => true)->group('AC-02');\n",
    ]);

    $milestones = [1 => ['AC-01', 'AC-02'], 2 => ['AC-03']];

    expect($coverage->report($milestones, 1)['missing'])->toBe([]);

    unlink($root.DIRECTORY_SEPARATOR.'tests'.DIRECTORY_SEPARATOR.'BetaTest.php');

    expect($coverage->report($milestones, 1)['missing'])->toBe(['AC-02']);

    foreach (glob($root.DIRECTORY_SEPARATOR.'tests'.DIRECTORY_SEPARATOR.'*') as $file) {
        unlink($file);
    }
    foreach (glob($root.DIRECTORY_SEPARATOR.'docs'.DIRECTORY_SEPARATOR.'*') as $file) {
        unlink($file);
    }
    rmdir($root.DIRECTORY_SEPARATOR.'tests');
    rmdir($root.DIRECTORY_SEPARATOR.'docs');
    rmdir($root);
});

it('M1.1-2: passes when only AC above the current milestone are uncovered', function () {
    [$coverage] = fixtureCoverage([
        'AlphaTest.php' => "<?php\nit('AC-01: first', fn () => true);\n",
    ]);

    $report = $coverage->report([1 => ['AC-01'], 2 => ['AC-02', 'AC-03']], 1);

    expect($report['missing'])->toBe([])
        ->and($report['total'])->toBe(3);
});

it('M1.1-2: reads only PRD §6 and TRD §2.2 definitions', function () {
    [$coverage] = fixtureCoverage();

    expect($coverage->definitions())->toBe(['AC-01', 'AC-02', 'AC-03']);
});

it('M1.1-2: reports AC missing an owner or no longer defined', function () {
    [$coverage] = fixtureCoverage();

    $report = $coverage->report([1 => ['AC-01', 'AC-77']], 1);

    expect($report['unmapped'])->toBe(['AC-02', 'AC-03'])
        ->and($report['unknown'])->toBe(['AC-77']);
});

it('M1.1-2: matches the real catalogue and milestone map', function () {
    $report = (new AcCoverage(
        base_path('docs/PRD.md'),
        base_path('docs/TRD.md'),
        base_path('tests'),
    ))->report(config('ac-milestones.milestones'), (int) config('ac-milestones.current'));

    expect($report['total'])->toBe((int) config('ac-milestones.total'))
        ->and($report['unmapped'])->toBe([])
        ->and($report['unknown'])->toBe([]);
});

it('M1.1-2: the artisan command exits cleanly at the configured milestone', function () {
    $this->artisan('app:ac-coverage')->assertSuccessful();
});
