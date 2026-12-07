<?php

namespace Database\Seeders\Concerns;

use App\Enums\Role;
use App\Models\AcademicStaffAssignment;
use App\Models\AcademicYear;
use App\Models\Major;
use App\Models\User;
use Illuminate\Support\Str;

/**
 * One Kaprog account per major, each holding a Kaprog assignment for exactly
 * one major so the Kaprog screens stay inside one major. The database allows
 * one Kaprog per year + major; PPLG keeps the `kaprog@smkn1kotabekasi.sch.id`
 * alias the demo captures and docs use, other majors use
 * `kaprog.<kode>@smkn1kotabekasi.sch.id`.
 */
trait CreatesKaprogAccounts
{
    protected function kaprogFor(Major $major, AcademicYear $year): User
    {
        return $this->kaprogAccount(
            $this->kaprogEmail($major),
            $major,
            $year,
            'Kaprog '.$major->name,
        );
    }

    protected function kaprogEmail(Major $major): string
    {
        return $major->code === 'PPLG'
            ? 'kaprog@'.User::SCHOOL_EMAIL_DOMAIN
            : 'kaprog.'.Str::lower($major->code).'@'.User::SCHOOL_EMAIL_DOMAIN;
    }

    protected function kaprogAccount(string $email, Major $major, AcademicYear $year, string $name): User
    {
        $user = User::query()->updateOrCreate(
            ['email' => Str::lower(trim($email))],
            ['name' => $name, 'password' => 'password', 'email_verified_at' => now()],
        );

        if (! $user->hasRole(Role::Kaprog->value)) {
            $user->assignRole(Role::Kaprog->value);
        }

        AcademicStaffAssignment::query()->firstOrCreate(
            [
                'user_id' => $user->id,
                'academic_year_id' => $year->id,
                'major_id' => $major->id,
                'classroom_id' => null,
                'assignment_role' => 'kaprog',
            ],
            ['starts_at' => now()],
        );

        return $user;
    }
}
