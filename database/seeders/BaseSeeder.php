<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

/**
 * Production-safe seeder orchestrator. Every task drops its own
 * Base/*Seeder.php (extending OrderedSeeder) into this folder; this class
 * discovers them and runs them in ascending priority order. Never edit this
 * class to add a seeder.
 */
class BaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call($this->discover(__DIR__.'/Base', __NAMESPACE__.'\\Base'));
    }

    /**
     * @return list<class-string<Seeder>>
     */
    protected function discover(string $directory, string $namespace): array
    {
        $found = [];

        foreach (glob($directory.'/*Seeder.php') ?: [] as $path) {
            $class = $namespace.'\\'.basename($path, '.php');

            if (! class_exists($class) || ! is_subclass_of($class, OrderedSeeder::class)) {
                continue;
            }

            $found[] = ['class' => $class, 'priority' => (new $class)->priority];
        }

        usort($found, fn (array $a, array $b): int => [$a['priority'], $a['class']] <=> [$b['priority'], $b['class']]);

        return array_column($found, 'class');
    }
}
