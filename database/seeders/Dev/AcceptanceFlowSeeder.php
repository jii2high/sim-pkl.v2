<?php

namespace Database\Seeders\Dev;

use App\Enums\ApplicationStatus;
use App\Enums\Role;
use App\Models\AcademicYear;
use App\Models\Application;
use App\Models\Classroom;
use App\Models\Company;
use App\Models\CompanyPeriod;
use App\Models\File;
use App\Models\Major;
use App\Models\Student;
use App\Models\StudentEnrollment;
use App\Models\User;
use Database\Seeders\OrderedSeeder;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * M5 screen-capture data: one application per new acceptance state plus a
 * plotting queue. Local only; DevSeeder refuses to run in production.
 */
class AcceptanceFlowSeeder extends OrderedSeeder
{
    public int $priority = 210;

    public function run(): void
    {
        $year = AcademicYear::query()->where('is_current', true)->first();
        $major = Major::query()->orderBy('id')->first();
        $classroom = $year === null
            ? null
            : Classroom::query()->where('academic_year_id', $year->id)->orderBy('id')->first();

        if ($year === null || $major === null || $classroom === null) {
            return;
        }

        $period = CompanyPeriod::query()
            ->where('academic_year_id', $year->id)
            ->orderBy('id')
            ->first();

        if ($period === null) {
            return;
        }

        $kaprog = User::query()->role(Role::Kaprog->value)->first();
        $reply = $this->replyFile();

        $this->application('Siswa Surat Diserahkan', 'siswa.serah', $classroom, $year, $period, ApplicationStatus::SuratPengantarTerbit);
        $this->application('Siswa Balasan Diunggah', 'siswa.balasan', $classroom, $year, $period, ApplicationStatus::MenungguBalasanPerusahaan, [
            'company_reply_file_id' => $reply->id,
            'company_reply_uploaded_at' => now(),
        ]);
        $this->application('Siswa Ditolak Perusahaan', 'siswa.ditolakperusahaan', $classroom, $year, $period, ApplicationStatus::Rejected);
        $this->application('Siswa Tanpa Balasan', 'siswa.tanpabalasan', $classroom, $year, $period, ApplicationStatus::TidakAdaBalasan);
        $this->application('Siswa Mundur', 'siswa.mundur', $classroom, $year, $period, ApplicationStatus::Withdrawn, [
            'withdrawn_at' => now(),
            'withdrawn_by' => $kaprog?->id,
            'withdrawn_reason' => 'Siswa mengundurkan diri karena alasan kesehatan.',
        ]);

        // Over-quota: a period with quota 1 already filled, plus one waiting reply.
        $tightCompany = Company::query()->firstOrCreate(
            ['name' => 'PT Kuota Ketat'],
            [
                'address' => 'Jl. Sempit No. 1, Bekasi',
                'is_active' => true,
            ],
        );
        $tightPeriod = CompanyPeriod::query()->firstOrCreate(
            ['company_id' => $tightCompany->id, 'academic_year_id' => $year->id],
            ['quota_override' => 1, 'is_active' => true],
        );

        $this->application('Siswa Kuota Terisi', 'siswa.kuota.terisi', $classroom, $year, $tightPeriod, ApplicationStatus::SedangPkl);
        $this->application('Siswa Kuota Penuh', 'siswa.kuota.penuh', $classroom, $year, $tightPeriod, ApplicationStatus::MenungguBalasanPerusahaan, [
            'company_reply_file_id' => $reply->id,
            'company_reply_uploaded_at' => now(),
        ]);

        // Plotting queue: sedang PKL without a supervisor at a fresh company.
        $plotCompany = Company::query()->firstOrCreate(
            ['name' => 'CV Plotting Menanti'],
            [
                'address' => 'Jl. Plotting No. 2, Bekasi',
                'is_active' => true,
            ],
        );
        $plotPeriod = CompanyPeriod::query()->firstOrCreate(
            ['company_id' => $plotCompany->id, 'academic_year_id' => $year->id],
            ['quota_override' => 6, 'is_active' => true],
        );

        $this->application('Siswa Perlu Plot A', 'siswa.plot.a', $classroom, $year, $plotPeriod, ApplicationStatus::SedangPkl);
        $this->application('Siswa Perlu Plot B', 'siswa.plot.b', $classroom, $year, $plotPeriod, ApplicationStatus::SedangPkl);
    }

    /**
     * @param  array<string, mixed>  $extra
     */
    private function application(
        string $name,
        string $slug,
        Classroom $classroom,
        AcademicYear $year,
        CompanyPeriod $period,
        ApplicationStatus $status,
        array $extra = [],
    ): void {
        $user = User::query()->firstOrCreate(
            ['email' => $slug.'@smkn1kotabekasi.sch.id'],
            ['name' => $name, 'password' => bcrypt(Str::random(32))],
        );
        $user->assignRole(Role::Siswa->value);

        $student = Student::query()->firstOrCreate(
            ['user_id' => $user->id],
            ['nis' => '90'.str_pad((string) abs(crc32($slug) % 100000), 5, '0', STR_PAD_LEFT)],
        );

        $enrollment = StudentEnrollment::query()->firstOrCreate(
            ['student_id' => $student->id, 'academic_year_id' => $year->id],
            ['classroom_id' => $classroom->id, 'status' => 'active'],
        );

        Application::query()->firstOrCreate(
            ['student_id' => $student->id, 'academic_year_id' => $year->id],
            array_merge([
                'student_enrollment_id' => $enrollment->id,
                'major_id' => $classroom->major_id,
                'classroom_id' => $classroom->id,
                'company_period_id' => $period->id,
                'status' => $status->value,
                'submitted_at' => now(),
                'letter_delivered_at' => $status === ApplicationStatus::MenungguBalasanPerusahaan ? now() : null,
            ], $extra),
        );
    }

    private function replyFile(): File
    {
        $uuid = (string) Str::uuid();
        $path = 'surat_balasan/'.now()->format('Y/m').'/'.$uuid.'.pdf';

        Storage::disk('local')->put($path, "%PDF-1.4\nContoh surat balasan perusahaan untuk data demo.\n%%EOF");

        return File::query()->firstOrCreate(
            ['uuid' => $uuid],
            [
                'disk' => 'local',
                'path' => $path,
                'original_name' => 'surat-balasan-demo.pdf',
                'mime_type' => 'application/pdf',
                'extension' => 'pdf',
                'size_bytes' => Storage::disk('local')->size($path),
                'sha256' => hash('sha256', (string) Storage::disk('local')->get($path)),
                'category' => 'surat_balasan',
                'uploaded_by' => User::query()->role(Role::Siswa->value)->value('id') ?? 1,
            ],
        );
    }
}
