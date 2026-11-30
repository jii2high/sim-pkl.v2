<?php

namespace App\Http\Controllers\Hubin\Account;

use App\Actions\Account\SendAccountInvitation;
use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Http\Requests\Account\InviteAccountsRequest;
use App\Http\Resources\Academic\ClassroomResource;
use App\Http\Resources\Account\StaffAccountResource;
use App\Http\Resources\Account\StudentAccountResource;
use App\Models\AcademicYear;
use App\Models\Classroom;
use App\Models\Student;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Akun page (DESIGN -> Hubin, Akun): one screen, two tabs Siswa | Guru & Staf
 * (K3). Assignment roles stay in Master Data; this page only manages identity
 * and account state.
 */
class AccountController extends Controller
{
    public function index(Request $request): Response
    {
        $currentYear = AcademicYear::query()->where('is_current', true)->first();

        $students = Student::query()
            ->with(['user', 'enrollments.classroom.major', 'enrollments.academicYear'])
            ->orderBy('nis')
            ->get();

        $staff = User::query()
            ->whereDoesntHave('roles', fn (Builder $query): Builder => $query
                ->where('name', Role::Siswa->value))
            ->with(['staffProfile', 'roles'])
            ->orderBy('name')
            ->get();

        $classrooms = Classroom::query()
            ->when(
                $currentYear !== null,
                fn (Builder $query): Builder => $query->where('academic_year_id', $currentYear?->id),
            )
            ->with(['major', 'academicYear'])
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        return Inertia::render('hubin/accounts/index', [
            'tab' => $request->query('tab') === 'staf' ? 'staf' : 'siswa',
            'students' => StudentAccountResource::collection($students),
            'staff' => StaffAccountResource::collection($staff),
            'classrooms' => ClassroomResource::collection($classrooms),
            'currentYear' => $currentYear === null
                ? null
                : ['id' => $currentYear->id, 'name' => $currentYear->name],
        ]);
    }

    /**
     * Resend the activation link for the selected accounts.
     */
    public function invite(InviteAccountsRequest $request, SendAccountInvitation $send): RedirectResponse
    {
        /** @var list<int> $ids */
        $ids = (array) $request->validated('users');

        $sent = 0;
        $skipped = 0;

        foreach (User::query()->whereKey($ids)->get() as $user) {
            $send->handle($user) ? $sent++ : $skipped++;
        }

        Inertia::flash('toast', [
            'type' => $sent > 0 ? 'success' : 'info',
            'message' => $skipped === 0
                ? "Undangan dikirim ke {$sent} akun."
                : "{$sent} undangan dikirim, {$skipped} dilewati (sudah aktif).",
        ]);

        return back();
    }
}
