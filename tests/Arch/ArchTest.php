<?php

use Symfony\Component\Finder\Finder;

/**
 * @return list<string>
 */
function archPhpFiles(string $directory): array
{
    if (! is_dir($directory)) {
        return [];
    }

    $files = [];
    foreach (Finder::create()->files()->in($directory)->name('*.php') as $file) {
        $files[] = $file->getPathname();
    }

    return $files;
}

function archRelative(string $path): string
{
    return str_replace(base_path().DIRECTORY_SEPARATOR, '', $path);
}

/**
 * @return list<string> "path:line" for every match of the pattern
 */
function archMatches(string $pattern, string $directory, ?string $exceptPrefix = null): array
{
    $offenders = [];

    foreach (archPhpFiles($directory) as $file) {
        if ($exceptPrefix !== null && str_starts_with($file, $exceptPrefix)) {
            continue;
        }

        $source = (string) file_get_contents($file);
        if (! preg_match_all($pattern, $source, $matches, PREG_OFFSET_CAPTURE)) {
            continue;
        }

        foreach ($matches[0] as $match) {
            $line = substr_count(substr($source, 0, $match[1]), "\n") + 1;
            $offenders[] = archRelative($file).':'.$line;
        }
    }

    return $offenders;
}

it('keeps status mutations inside Application actions', function () {
    $offenders = archMatches(
        '/->(?:setStatus|updateStatus|transitionTo)\(/',
        app_path(),
        app_path('Actions'.DIRECTORY_SEPARATOR.'Application'),
    );

    expect($offenders)->toBe([]);
});

it('keeps raw SQL out of application code', function () {
    $offenders = array_merge(
        archMatches('/\bDB::raw\(/', app_path()),
        archMatches('/\bDB::statement\(/', app_path()),
    );

    expect($offenders)->toBe([]);
});

it('ships enums as backed enums', function () {
    if (archPhpFiles(app_path('Enums'.DIRECTORY_SEPARATOR)) === []) {
        expect(true)->toBeTrue();

        return;
    }

    foreach (archPhpFiles(app_path('Enums'.DIRECTORY_SEPARATOR)) as $file) {
        $enum = 'App\\Enums\\'.pathinfo($file, PATHINFO_FILENAME);

        expect(enum_exists($enum))->toBeTrue()
            ->and((new ReflectionEnum($enum))->isBacked())->toBeTrue();
    }
});

arch('does not use debugging helpers')->expect(['dd', 'dump', 'var_dump', 'ray'])->not->toBeUsed();
