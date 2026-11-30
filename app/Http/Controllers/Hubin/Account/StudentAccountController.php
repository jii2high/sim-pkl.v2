<?php

namespace App\Http\Controllers\Hubin\Account;

use App\Actions\Account\CreateUser;
use App\Actions\Account\DeactivateUser;
use App\Actions\Account\SendAccountInvitation;
use App\Actions\Account\UpdateUser;
use App\Http\Controllers\Controller;
use App\Http\Requests\Account\SaveStudentRequest;
use App\Models\AcademicYear;
use App\Models\Classroom;
use App\Models\Student;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

/**
 * Student identity and enrollment. The enrollment is always written to the
 * current academic year; class history is untouched (BR-53, AC-72).
 */
class StudentAccountController extends Controller
{
    public function store(SaveStudentRequest $request, CreateUser $createUser): RedirectResponse
    {
        $year = $this->currentYear();
        $classroom = $this->classroom($request->integer('classroom_id'), $year);

        $createUser->handle($this->payload($request->validated(), $year, $classroom));

        return $this->saved('Akun siswa dibuat. Undangan aktivasi siap dikirim.');
    }

    public function update(
        SaveStudentRequest $request,
        Student $student,
        UpdateUser $updateUser,
    ): RedirectResponse {
        $year = $this->currentYear();
        $classroom = $this->classroom($request->integer('classroom_id'), $year);

        $updateUser->handle($student->user, $this->payload($request->validated(), $year, $classroom));

        return $this->saved('Data siswa diperbarui.');
    }

    public function status(Request $request, Student $student, DeactivateUser $deactivate): RedirectResponse
    {
        $data = $request->validate([
            'is_active' => ['required', 'boolean'],
        ]);

        $active = (bool) $data['is_active'];
        $deactivate->handle($student->user, $active);

        return $this->saved($active ? 'Akun siswa diaktifkan.' : 'Akun siswa dinonaktifkan.');
    }

    public function invite(Student $student, SendAccountInvitation $send): RedirectResponse
    {
        $sent = $send->handle($student->user);

        return $this->saved(
            $sent
                ? 'Undangan aktivasi dikirim ke '.$student->user->email.'.'
                : 'Akun sudah aktif; gunakan lupa password.',
            $sent ? 'success' : 'info',
        );
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{
     *     kind: 'student', name: string, email: string, nis: string,
     *     nisn: string|null, phone: string|null, address: string|null,
     *     academic_year_id: int, classroom_id: int, attendance_no: int|null
     * }
     */
    private function payload(array $data, AcademicYear $year, Classroom $classroom): array
    {
        return [
            'kind' => 'student',
            'name' => (string) $data['name'],
            'email' => (string) $data['email'],
            'nis' => (string) $data['nis'],
            'nisn' => isset($data['nisn']) ? (string) $data['nisn'] : null,
            'phone' => isset($data['phone']) ? (string) $data['phone'] : null,
            'address' => isset($data['address']) ? (string) $data['address'] : null,
            'academic_year_id' => $year->id,
            'classroom_id' => $classroom->id,
            'attendance_no' => isset($data['attendance_no']) ? (int) $data['attendance_no'] : null,
        ];
    }

    private function currentYear(): AcademicYear
    {
        $year = AcademicYear::query()->where('is_current', true)->first();

        if ($year === null) {
            throw ValidationException::withMessages([
                'classroom_id' => 'Tetapkan tahun ajaran berjalan di halaman Tahun Ajaran dahulu.',
            ]);
        }

        return $year;
    }

    private function classroom(int $id, AcademicYear $year): Classroom
    {
        $classroom = Classroom::query()
            ->whereKey($id)
            ->where('academic_year_id', $year->id)
            ->first();

        if ($classroom === null) {
            throw ValidationException::withMessages([
                'classroom_id' => 'Kelas tidak ada di tahun ajaran berjalan.',
            ]);
        }

        return $classroom;
    }

    private function saved(string $message, string $type = 'success'): RedirectResponse
    {
        Inertia::flash('toast', ['type' => $type, 'message' => $message]);

        return back();
    }
}
