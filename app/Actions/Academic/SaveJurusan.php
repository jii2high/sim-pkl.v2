<?php

namespace App\Actions\Academic;

use App\Models\Major;
use App\Services\Support\AuditLogger;
use Illuminate\Support\Facades\DB;

/**
 * Creates or updates a major (BR-81). The code is the stable identifier; the
 * official name is what every letter prints (BR-99).
 */
final class SaveJurusan
{
    public function __construct(private readonly AuditLogger $audit) {}

    /**
     * @param  array{code: string, name: string, is_active?: bool}  $data
     */
    public function handle(array $data, ?Major $major = null): Major
    {
        return DB::transaction(function () use ($data, $major): Major {
            $old = $major?->only(['code', 'name', 'is_active']);
            $isActive = array_key_exists('is_active', $data)
                ? (bool) $data['is_active']
                : ($major->is_active ?? true);

            $major ??= new Major;
            $major->fill([
                'code' => (string) $data['code'],
                'name' => (string) $data['name'],
                'is_active' => $isActive,
            ])->save();

            $this->audit->log(
                action: $old === null ? 'academic.major.create' : 'academic.major.update',
                subjectType: Major::class,
                subjectId: $major->id,
                old: $old,
                new: $major->only(['code', 'name', 'is_active']),
            );

            return $major;
        });
    }
}
