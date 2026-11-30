<?php

namespace App\Actions\Account;

use App\Enums\Role;
use App\Models\StaffProfile;
use App\Models\StudentEnrollment;
use App\Models\User;
use App\Services\Support\AuditLogger;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Edits identity data and the current-year enrollment/profile. Role assignment
 * is staff-only and limited to the account roles the school runs (K3).
 *
 * @phpstan-type AccountData array{
 *     kind: 'student'|'staff',
 *     name: string,
 *     email: string,
 *     nis?: string,
 *     nisn?: string|null,
 *     phone?: string|null,
 *     address?: string|null,
 *     academic_year_id?: int,
 *     classroom_id?: int,
 *     attendance_no?: int|null,
 *     nip?: string|null,
 *     rank_title?: string|null,
 *     roles?: list<string>
 * }
 */
final class UpdateUser
{
    public function __construct(private readonly AuditLogger $audit) {}

    /**
     * @param  AccountData  $data
     */
    public function handle(User $user, array $data): User
    {
        $email = Str::lower(trim($data['email']));

        if (
            filter_var($email, FILTER_VALIDATE_EMAIL) === false
            || ! Str::endsWith($email, '@'.User::SCHOOL_EMAIL_DOMAIN)
        ) {
            throw ValidationException::withMessages([
                'email' => 'Email harus memakai domain @'.User::SCHOOL_EMAIL_DOMAIN.'.',
            ]);
        }

        return DB::transaction(function () use ($user, $data, $email): User {
            $old = [
                'name' => $user->name,
                'email' => $user->email,
                'kind' => $data['kind'],
            ];

            $user->forceFill([
                'name' => trim($data['name']),
                'email' => $email,
            ])->save();

            if ($data['kind'] === 'student') {
                $this->updateStudent($user, $data);
            } else {
                $this->updateStaff($user, $data);
            }

            $this->audit->log('account.user.update', User::class, $user->id, $old, [
                'name' => $user->name,
                'email' => $user->email,
                'kind' => $data['kind'],
            ]);

            return $user;
        });
    }

    /**
     * @param  AccountData  $data
     */
    private function updateStudent(User $user, array $data): void
    {
        $student = $user->student;

        if ($student === null) {
            throw ValidationException::withMessages([
                'student' => 'Akun ini bukan akun siswa.',
            ]);
        }

        $academicYearId = (int) ($data['academic_year_id'] ?? 0);
        $classroomId = (int) ($data['classroom_id'] ?? 0);

        if ($academicYearId === 0 || $classroomId === 0) {
            throw ValidationException::withMessages([
                'classroom_id' => 'Kelas tahun ajaran berjalan wajib dipilih.',
            ]);
        }

        $student->forceFill([
            'nis' => trim((string) ($data['nis'] ?? $student->nis)),
            'nisn' => $this->nullable($data['nisn'] ?? null),
            'phone' => $this->nullable($data['phone'] ?? null),
            'address' => $this->nullable($data['address'] ?? null),
        ])->save();

        StudentEnrollment::query()->updateOrCreate(
            [
                'student_id' => $student->id,
                'academic_year_id' => $academicYearId,
            ],
            [
                'classroom_id' => $classroomId,
                'attendance_no' => isset($data['attendance_no']) ? (int) $data['attendance_no'] : null,
                'status' => 'active',
                'enrolled_at' => now(),
                'ended_at' => null,
            ],
        );
    }

    /**
     * @param  AccountData  $data
     */
    private function updateStaff(User $user, array $data): void
    {
        StaffProfile::query()->updateOrCreate(
            ['user_id' => $user->id],
            [
                'nip' => $this->nullable($data['nip'] ?? null),
                'rank_title' => $this->nullable($data['rank_title'] ?? null),
            ],
        );

        $allowed = [
            Role::Hubin->value,
            Role::KepalaSekolah->value,
            Role::GuruPembimbing->value,
        ];

        $user->syncRoles(array_values(array_intersect($allowed, $data['roles'] ?? [])));
    }

    private function nullable(mixed $value): ?string
    {
        $value = trim((string) $value);

        return $value === '' ? null : $value;
    }
}
