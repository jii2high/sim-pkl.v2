<?php

namespace App\Services\Settings;

use App\Models\Setting;

/**
 * Reads and writes the `settings` table (BR-80). Values fall back to
 * config/settings.php when a key has not been seeded; the in-memory copy is
 * cleared on every write so a request never reads a stale value. There is no
 * cross-request cache: settings are small and the database is the truth
 * (TRD §6.1, KT-01).
 */
final class SettingsRepository
{
    /** @var array<string, mixed>|null */
    private ?array $values = null;

    /**
     * @return array<string, mixed>
     */
    public function all(): array
    {
        if ($this->values === null) {
            $stored = Setting::query()
                ->get(['setting_key', 'value_json'])
                ->mapWithKeys(fn (Setting $setting): array => [$setting->setting_key => $setting->value_json])
                ->all();

            $this->values = array_replace($this->defaults(), $stored);
        }

        return $this->values;
    }

    public function get(string $key, mixed $default = null): mixed
    {
        $value = $this->all()[$key] ?? null;

        return $value ?? $default ?? $this->defaults()[$key] ?? null;
    }

    public function int(string $key): int
    {
        return (int) $this->get($key, 0);
    }

    public function bool(string $key): bool
    {
        return (bool) $this->get($key, false);
    }

    public function put(string $key, mixed $value, ?int $updatedBy = null): void
    {
        // A JSON column cannot hold SQL NULL; "no value" is the absence of the
        // row (principal_scan_file_id before the first upload).
        if ($value === null) {
            Setting::query()->where('setting_key', $key)->delete();
            $this->forget();

            return;
        }

        Setting::query()->updateOrCreate(
            ['setting_key' => $key],
            [
                'value_json' => $value,
                'updated_by' => $updatedBy,
                'description' => $this->label($key),
            ],
        );

        $this->forget();
    }

    public function forget(): void
    {
        $this->values = null;
    }

    /**
     * @return array<string, mixed>
     */
    private function defaults(): array
    {
        $defaults = [];

        foreach ((array) config('settings', []) as $key => $spec) {
            $defaults[$key] = $spec['default'] ?? null;
        }

        return $defaults;
    }

    private function label(string $key): ?string
    {
        // Keys contain dots (letter_number_format.pengantar), so read the flat
        // array instead of using config() dot traversal.
        $spec = config('settings', [])[$key] ?? null;
        $label = is_array($spec) ? ($spec['label'] ?? null) : null;

        return is_string($label) ? $label : null;
    }
}
