<?php

namespace App\Actions\Settings;

use App\Models\Setting;
use App\Services\Settings\SettingsRepository;
use App\Services\Support\AuditLogger;
use Illuminate\Support\Facades\DB;

/**
 * Applies Hubin configuration edits (BR-80). One row per changed key so the
 * audit trail shows the exact before/after value; unchanged keys write nothing.
 * Runs in the action's transaction: a failure leaves neither settings nor audit
 * behind.
 */
final class UpdateSettings
{
    public function __construct(
        private readonly SettingsRepository $settings,
        private readonly AuditLogger $audit,
    ) {}

    /**
     * @param  array<string, mixed>  $values  setting_key => value
     * @return int number of keys changed
     */
    public function handle(array $values, ?int $updatedBy = null): int
    {
        return DB::transaction(function () use ($values, $updatedBy): int {
            $changed = 0;

            foreach ($values as $key => $value) {
                if (! array_key_exists($key, (array) config('settings', []))) {
                    continue;
                }

                $old = $this->settings->get($key);

                if ($old === $value) {
                    continue;
                }

                $this->settings->put($key, $value, $updatedBy);

                $this->audit->log(
                    action: 'settings.update',
                    subjectType: Setting::class,
                    subjectId: Setting::query()->where('setting_key', $key)->value('id'),
                    old: ['value' => $old],
                    new: ['value' => $value],
                );

                $changed++;
            }

            return $changed;
        });
    }
}
