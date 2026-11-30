<?php

namespace App\Actions\Account;

use App\Enums\Role;
use App\Models\StaffProfile;
use App\Models\Student;
use App\Models\StudentEnrollment;
use App\Models\User;
use App\Services\Support\AuditLogger;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Creates an account without a password; the student or staff member sets one
 * through the 24-hour activation link (BR-52). One business action, one
 * transaction, and the audit row commits with the account.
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
final class CreateUser
{
    public function __construct(private readonly AuditLogger $audit) {}

    /**
     * @param  AccountData  $data
     */
    public function handle(array $data): User
    {
        $email = $this->schoolEmail($data['email']);

        return DB::transaction(function () use ($data, $email): User {
            $user = User::create([
                'name' => trim($data['name']),
                'email' => $email,
                'password' => null,
            ]);

            if ($data['kind'] === 'student') {
                $this->createStudent($user, $data);
            } else {
                $this->createStaff($user, $data);
            }

            $this->audit->log('account.user.create', User::class, $user->id, null, [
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
    private function createStudent(User $user, array $data): void
    {
        $nis = trim((string) ($data['nis'] ?? ''));
        $academicYearId = (int) ($data['academic_year_id'] ?? 0);
        $classroomId = (int) ($data['classroom_id'] ?? 0);

        if ($nis === '' || $academicYearId === 0 || $classroomId === 0) {
            throw ValidationException::withMessages([
                'student' => 'Data siswa belum lengkap: NIS, kelas, dan tahun ajaran wajib ada.',
            ]);
        }

        $student = Student::create([
            'user_id' => $user->id,
            'nis' => $nis,
            'nisn' => $this->nullable($data['nisn'] ?? null),
            'phone' => $this->nullable($data['phone'] ?? null),
            'address' => $this->nullable($data['address'] ?? null),
        ]);

        StudentEnrollment::create([
            'student_id' => $student->id,
            'academic_year_id' => $academicYearId,
            'classroom_id' => $classroomId,
            'attendance_no' => isset($data['attendance_no']) ? (int) $data['attendance_no'] : null,
            'status' => 'active',
            'enrolled_at' => now(),
        ]);

        $user->assignRole(Role::Siswa->value);
    }

    /**
     * @param  AccountData  $data
     */
    private function createStaff(User $user, array $data): void
    {
        StaffProfile::create([
            'user_id' => $user->id,
            'nip' => $this->nullable($data['nip'] ?? null),
            'rank_title' => $this->nullable($data['rank_title'] ?? null),
        ]);

        $user->syncRoles($this->staffRoles($data['roles'] ?? []));
    }

    private function schoolEmail(string $email): string
    {
        $normalized = Str::lower(trim($email));

        if (
            filter_var($normalized, FILTER_VALIDATE_EMAIL) === false
            || ! Str::endsWith($normalized, '@'.User::SCHOOL_EMAIL_DOMAIN)
        ) {
            throw ValidationException::withMessages([
                'email' => 'Email harus memakai domain @'.User::SCHOOL_EMAIL_DOMAIN.'.',
            ]);
        }

        return $normalized;
    }

    /**
     * @param  list<string>  $roles
     * @return list<string>
     */
    private function staffRoles(array $roles): array
    {
        $allowed = [
            Role::Hubin->value,
            Role::KepalaSekolah->value,
            Role::GuruPembimbing->value,
        ];

        return array_values(array_intersect($allowed, $roles));
    }

    private function nullable(mixed $value): ?string
    {
        $value = trim((string) $value);

        return $value === '' ? null : $value;
    }
}
