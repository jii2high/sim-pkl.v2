<?php

namespace Database\Seeders\Dev;

use App\Enums\CompanyProposalStatus;
use App\Models\AcademicYear;
use App\Models\CompanyProposal;
use App\Models\Student;
use App\Models\User;
use Database\Seeders\OrderedSeeder;

/**
 * Local-only data for the Hubin "Usulan" tab (BR-101/BR-102): one student who
 * proposed a company that is not in the master data yet, waiting for review.
 * Builds on the world ApplicationFlowSeeder already created.
 */
class CompanyProposalGateSeeder extends OrderedSeeder
{
    public int $priority = 236;

    public function run(): void
    {
        $year = AcademicYear::query()->where('is_current', true)->first();

        if (! $year instanceof AcademicYear) {
            return;
        }

        $student = $this->student([
            'siswa.ditolak@smkn1kotabekasi.sch.id',
            'siswa.draf@smkn1kotabekasi.sch.id',
        ]);

        if ($student === null) {
            return;
        }

        CompanyProposal::query()->updateOrCreate(
            [
                'student_id' => $student->id,
                'academic_year_id' => $year->id,
                'name' => 'PT Media Kreatif Nusantara',
            ],
            [
                'address' => 'Jl. Ahmad Yani No. 12, Bekasi Selatan',
                'phone' => '02188990011',
                'email' => 'hrd@mediakreatif-demo.test',
                'contact_name' => 'Rina Kartika',
                'contact_phone' => '081233445566',
                'status' => CompanyProposalStatus::Menunggu,
                'review_note' => null,
                'reviewed_by' => null,
                'reviewed_at' => null,
                'company_id' => null,
                'company_period_id' => null,
            ],
        );
    }

    /**
     * @param  list<string>  $emails
     */
    private function student(array $emails): ?Student
    {
        foreach ($emails as $email) {
            $user = User::query()->where('email', $email)->first();

            if (! $user instanceof User) {
                continue;
            }

            $student = Student::query()->where('user_id', $user->id)->first();

            if ($student instanceof Student) {
                return $student;
            }
        }

        return null;
    }
}
