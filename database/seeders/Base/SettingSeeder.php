<?php

namespace Database\Seeders\Base;

use App\Models\Setting;
use Database\Seeders\OrderedSeeder;

/**
 * Seeds every BR-80 key once (TRD §6.3). `firstOrCreate` keeps Hubin-edited
 * values on redeploy; the repository falls back to config/settings.php when a
 * key is missing, so the app works even before this seeder runs.
 */
class SettingSeeder extends OrderedSeeder
{
    public int $priority = 30;

    public function run(): void
    {
        foreach ((array) config('settings', []) as $key => $spec) {
            // A null default means "no row until something sets it" (the scan
            // pointer); `value_json` is NOT NULL in MySQL.
            if (! is_array($spec) || ($spec['default'] ?? null) === null) {
                continue;
            }

            Setting::query()->firstOrCreate(
                ['setting_key' => $key],
                [
                    'value_json' => $spec['default'],
                    'description' => $spec['label'] ?? null,
                    'updated_by' => null,
                ],
            );
        }
    }
}
