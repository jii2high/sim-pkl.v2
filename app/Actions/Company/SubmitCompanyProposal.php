<?php

namespace App\Actions\Company;

use App\Enums\CompanyProposalStatus;
use App\Models\AcademicYear;
use App\Models\Company;
use App\Models\CompanyProposal;
use App\Models\Student;
use App\Models\User;
use App\Services\Support\AuditLogger;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * BR-101: a student proposes a company that is not in the master data. The row
 * stays `menunggu` until Hubin verifies it; it never creates a Company by
 * itself. Exact duplicates of an existing company are refused so the student
 * picks the master row instead.
 */
final class SubmitCompanyProposal
{
    public function __construct(private readonly AuditLogger $audit) {}

    /**
     * @param  array{
     *     name: string, address?: string|null, phone?: string|null,
     *     email?: string|null, contact_name?: string|null,
     *     contact_phone?: string|null
     * }  $data
     */
    public function handle(User $actor, array $data): CompanyProposal
    {
        return DB::transaction(function () use ($actor, $data): CompanyProposal {
            $student = Student::query()
                ->where('user_id', $actor->id)
                ->lockForUpdate()
                ->first();

            if ($student === null) {
                throw ValidationException::withMessages([
                    'name' => 'Data siswa untuk akun ini tidak ditemukan.',
                ]);
            }

            $year = AcademicYear::query()
                ->where('is_current', true)
                ->first();

            if ($year === null) {
                throw ValidationException::withMessages([
                    'name' => 'Tahun ajaran aktif belum ditetapkan.',
                ]);
            }

            if ($year->is_locked) {
                throw ValidationException::withMessages([
                    'name' => 'Periode PKL sedang dikunci. Usulan perusahaan tidak dapat dikirim.',
                ]);
            }

            $name = trim($data['name']);

            if (Company::query()->where('name', $name)->exists()) {
                throw ValidationException::withMessages([
                    'name' => 'Perusahaan ini sudah terdaftar. Pilih dari daftar perusahaan.',
                ]);
            }

            $duplicate = CompanyProposal::query()
                ->where('student_id', $student->id)
                ->where('academic_year_id', $year->id)
                ->where('status', CompanyProposalStatus::Menunggu->value)
                ->where('name', $name)
                ->lockForUpdate()
                ->exists();

            if ($duplicate) {
                throw ValidationException::withMessages([
                    'name' => 'Usulan ini sedang menunggu verifikasi Hubin.',
                ]);
            }

            $proposal = CompanyProposal::query()->create([
                'student_id' => $student->id,
                'academic_year_id' => $year->id,
                'name' => $name,
                'address' => $this->nullable($data['address'] ?? null),
                'phone' => $this->nullable($data['phone'] ?? null),
                'email' => $this->nullable($data['email'] ?? null),
                'contact_name' => $this->nullable($data['contact_name'] ?? null),
                'contact_phone' => $this->nullable($data['contact_phone'] ?? null),
                'status' => CompanyProposalStatus::Menunggu,
            ]);

            $this->audit->log(
                action: 'company.proposal.submitted',
                subjectType: CompanyProposal::class,
                subjectId: $proposal->id,
                new: [
                    'name' => $proposal->name,
                    'student_id' => $student->id,
                    'academic_year_id' => $year->id,
                ],
            );

            return $proposal;
        }, 3);
    }

    private function nullable(mixed $value): ?string
    {
        $value = trim((string) $value);

        return $value === '' ? null : $value;
    }
}
