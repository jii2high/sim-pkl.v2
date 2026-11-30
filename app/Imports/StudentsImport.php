<?php

namespace App\Imports;

use App\Enums\Role;
use App\Models\AcademicYear;
use App\Models\Classroom;
use App\Models\Major;
use App\Models\Student;
use App\Models\StudentEnrollment;
use App\Models\User;
use App\Support\ImportResult;
use App\Support\MajorAlias;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Maatwebsite\Excel\Concerns\Import;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Maatwebsite\Excel\Facades\Excel;

/**
 * Student import keyed by NIS (BR-53, AC-12, AC-72). Headings are the Indonesian
 * columns in Milestone §1: nis, nama, kelas, jurusan, nisn, alamat, hp, email.
 *
 * Every row runs in its own transaction so one bad row cannot roll back the
 * other 99. A classroom missing from the sheet is created under the current
 * year, which is how the school grows classes without a separate screen.
 *
 * shortcut: reads the whole (≤10 MB) sheet into memory; revisit with
 * WithChunkReading and per-chunk DB counters if imports exceed ~20k rows.
 */
final class StudentsImport implements Import, WithHeadingRow
{
    /**
     * @return list<array<string, mixed>>
     */
    public function read(string $path): array
    {
        /** @var array<int, array<int, array<string, mixed>>> $sheets */
        $sheets = Excel::toArray($this, $path);

        return array_values($sheets[0] ?? []);
    }

    /**
     * @param  list<array<string, mixed>>  $rows
     */
    public function process(AcademicYear $year, array $rows): ImportResult
    {
        $errors = [];
        $imported = 0;
        $total = 0;

        foreach ($rows as $index => $row) {
            if (! $this->isFilled($row)) {
                continue;
            }

            $total++;

            try {
                DB::transaction(fn () => $this->storeRow($year, $row));
                $imported++;
            } catch (ValidationException $exception) {
                $errors[] = [
                    'row' => $index + 2,
                    'message' => $this->firstMessage($exception),
                ];
            }
        }

        return new ImportResult($total, $imported, $errors);
    }

    /**
     * @param  array<string, mixed>  $row
     */
    private function storeRow(AcademicYear $year, array $row): void
    {
        $nis = $this->text($row['nis'] ?? null);
        $name = $this->text($row['nama'] ?? null);
        $email = Str::lower($this->text($row['email'] ?? null));
        $classroomName = $this->text($row['kelas'] ?? null);
        $majorCode = MajorAlias::normalize($this->text($row['jurusan'] ?? null));

        if ($nis === '') {
            throw $this->fail('NIS wajib diisi.');
        }

        if ($name === '') {
            throw $this->fail('Nama wajib diisi.');
        }

        if (
            filter_var($email, FILTER_VALIDATE_EMAIL) === false
            || ! Str::endsWith($email, '@'.User::SCHOOL_EMAIL_DOMAIN)
        ) {
            throw $this->fail('Email wajib memakai domain @'.User::SCHOOL_EMAIL_DOMAIN.'.');
        }

        if ($classroomName === '') {
            throw $this->fail('Kelas wajib diisi.');
        }

        if ($majorCode === null) {
            throw $this->fail('Jurusan tidak dikenal: '.$this->text($row['jurusan'] ?? null).'.');
        }

        $major = Major::query()->where('code', $majorCode)->first();

        if ($major === null) {
            throw $this->fail('Jurusan '.$majorCode.' belum ada di master data.');
        }

        $student = Student::query()->where('nis', $nis)->first();
        $nisn = $this->nullable($row['nisn'] ?? null);

        $this->ensureUnique($student, 'nisn', $nisn, 'NISN sudah dipakai siswa lain.');
        $this->ensureUnique($student, 'email', $email, 'Email sudah dipakai akun lain.');

        $user = $student === null
            ? $this->createUser($name, $email)
            : $student->user;
        $user->forceFill(['name' => $name, 'email' => $email])->save();

        if ($student === null) {
            $student = Student::create([
                'user_id' => $user->id,
                'nis' => $nis,
            ]);
        }

        $student->forceFill([
            'nisn' => $nisn,
            'phone' => $this->nullable($row['hp'] ?? null),
            'address' => $this->nullable($row['alamat'] ?? null),
        ])->save();

        if (! $user->hasRole(Role::Siswa->value)) {
            $user->assignRole(Role::Siswa->value);
        }

        $classroom = Classroom::query()->firstOrCreate(
            [
                'academic_year_id' => $year->id,
                'major_id' => $major->id,
                'name' => $classroomName,
            ],
            ['grade_level' => $this->gradeLevel($classroomName)],
        );

        StudentEnrollment::query()->updateOrCreate(
            [
                'student_id' => $student->id,
                'academic_year_id' => $year->id,
            ],
            [
                'classroom_id' => $classroom->id,
                'status' => 'active',
                'enrolled_at' => now(),
                'ended_at' => null,
            ],
        );
    }

    private function ensureUnique(?Student $student, string $column, ?string $value, string $message): void
    {
        if ($value === null) {
            return;
        }

        if ($column === 'email') {
            $query = User::query()->where('email_normalized', $value);

            if ($student !== null) {
                $query->whereKeyNot($student->user_id);
            }

            if ($query->exists()) {
                throw $this->fail($message);
            }

            return;
        }

        $query = Student::query()->where($column, $value);

        if ($student !== null) {
            $query->whereKeyNot($student->id);
        }

        if ($query->exists()) {
            throw $this->fail($message);
        }
    }

    private function createUser(string $name, string $email): User
    {
        return User::create([
            'name' => $name,
            'email' => $email,
            'password' => null,
        ]);
    }

    private function gradeLevel(string $classroomName): ?int
    {
        $prefix = Str::upper(Str::before(trim($classroomName), ' '));

        return match ($prefix) {
            'X' => 10,
            'XI' => 11,
            'XII' => 12,
            default => null,
        };
    }

    /**
     * @param  array<string, mixed>  $row
     */
    private function isFilled(array $row): bool
    {
        foreach ($row as $value) {
            if ($this->text($value) !== '') {
                return true;
            }
        }

        return false;
    }

    private function firstMessage(ValidationException $exception): string
    {
        $messages = $exception->errors();
        $first = reset($messages);

        return is_array($first) ? (string) reset($first) : 'Data tidak valid.';
    }

    private function fail(string $message): ValidationException
    {
        return ValidationException::withMessages(['row' => $message]);
    }

    private function text(mixed $value): string
    {
        if (is_float($value) && floor($value) === $value) {
            return number_format($value, 0, '', '');
        }

        return trim((string) $value);
    }

    private function nullable(mixed $value): ?string
    {
        $value = $this->text($value);

        return $value === '' ? null : $value;
    }
}
