<?php

namespace App\Enums;

enum Role: string
{
    case Siswa = 'siswa';
    case WaliKelas = 'wali_kelas';
    case GuruPembimbing = 'guru_pembimbing';
    case Kaprog = 'kaprog';
    case Hubin = 'hubin';
    case KepalaSekolah = 'kepala_sekolah';

    /**
     * Abilities granted to this role by config/permissions.php.
     *
     * @return array<string, string> ability => "all"|"scoped"
     */
    public function map(): array
    {
        /** @var array<string, string> $map */
        $map = config('permissions.'.$this->value, []);

        return $map;
    }

    public function grants(string $ability): bool
    {
        return array_key_exists($ability, $this->map());
    }

    /**
     * Scope marker for an ability: "all", "scoped", or null when the role does
     * not grant it. Policies and query scopes read this to decide whether the
     * role's data scope must narrow the action.
     */
    public function scopeFor(string $ability): ?string
    {
        return $this->map()[$ability] ?? null;
    }

    /**
     * Abilities granted to this role, sorted.
     *
     * @return list<string>
     */
    public function permissions(): array
    {
        $abilities = array_keys($this->map());
        sort($abilities);

        return $abilities;
    }

    /**
     * Every ability known to the permission map, sorted.
     *
     * @return list<string>
     */
    public static function abilities(): array
    {
        $abilities = [];

        foreach (self::cases() as $role) {
            $abilities = array_merge($abilities, $role->permissions());
        }

        $abilities = array_values(array_unique($abilities));
        sort($abilities);

        return $abilities;
    }
}
