<?php

namespace Database\Seeders\Demo;

use App\Actions\Letter\IssueIntroductionLetter;
use App\Actions\Supervision\IssueVisitationLetter;
use App\Enums\ApplicationStatus;
use App\Enums\CompanyProposalStatus;
use App\Enums\FileCategory;
use App\Enums\LetterStatus;
use App\Enums\LetterType;
use App\Enums\Role;
use App\Models\AcademicYear;
use App\Models\Application;
use App\Models\ApplicationHistory;
use App\Models\Classroom;
use App\Models\CompanyPeriod;
use App\Models\CompanyProposal;
use App\Models\GuidanceEntry;
use App\Models\IntroductionGroup;
use App\Models\IntroductionGroupMember;
use App\Models\Letter;
use App\Models\Student;
use App\Models\SupervisorAssignment;
use App\Models\User;
use App\Services\Documents\SupervisorLetterIssuer;
use Database\Seeders\Demo\Concerns\SeedsPresentation;
use Database\Seeders\OrderedSeeder;
use Illuminate\Support\Facades\Auth;

/**
 * Presentation journey: one PPLG story that lights up the student, Kaprog, Walas,
 * and Hubin screens — every application state, a real cover letter, an uploaded
 * company reply, plotting with a supervisor letter and a visitation letter,
 * guidance with feedback, and a company proposal.
 */
class PresentationJourneySeeder extends OrderedSeeder
{
    use SeedsPresentation;

    public int $priority = 120;

    public function run(): void
    {
        $year = $this->presentationYear();
        $major = $this->pplg();
        $one = $this->classroom($year, $major, 'XII PPLG 1');
        $two = $this->classroom($year, $major, 'XII PPLG 2');

        $kaprog = $this->user('kaprog');
        $hubin = $this->user('hubin');
        $guru = $this->user('guru');
        $guruDua = $this->user('guru.kedua');

        if (! $kaprog instanceof User || ! $hubin instanceof User || ! $guru instanceof User || ! $guruDua instanceof User) {
            return;
        }

        $sinar = $this->period($year, 'PT Sinar Digital Nusantara');
        $cakrawala = $this->period($year, 'PT Cakrawala Teknologi');
        $pixel = $this->period($year, 'CV Kreasi Pixel');
        $andalan = $this->period($year, 'PT Andalan Sistem Informasi');

        $this->applicationStage($year, $one, $two, $kaprog, $hubin, $pixel, $andalan, $cakrawala, $sinar);
        $this->pklStage($year, $one, $two, $sinar, $cakrawala, $andalan, $kaprog, $guru, $guruDua);
        $this->proposal($year);

        // A fresh import by Hubin: an account with no PKL data at all, still
        // waiting for the activation link (password and verified email empty).
        $this->student('Farhan Maulana', $two, $year, pending: true, nis: '2627001');
    }

    private function user(string $local): ?User
    {
        return User::query()->where('email', $this->demoEmail($local))->first();
    }

    private function period(AcademicYear $year, string $companyName): CompanyPeriod
    {
        return CompanyPeriod::query()
            ->where('academic_year_id', $year->id)
            ->whereHas('company', fn ($query) => $query->where('name', $companyName))
            ->firstOrFail();
    }

    private function applicationStage(
        AcademicYear $year,
        Classroom $one,
        Classroom $two,
        User $kaprog,
        User $hubin,
        CompanyPeriod $pixel,
        CompanyPeriod $andalan,
        CompanyPeriod $cakrawala,
        CompanyPeriod $sinar,
    ): void {
        $this->application($this->student('Nadia Pramesti', $one, $year), $pixel, ApplicationStatus::Draft);
        $this->application($this->student('Rizky Ardiansyah', $one, $year), $pixel, ApplicationStatus::MenungguVerifikasiKaprog);
        $this->application($this->student('Salsabila Putri', $one, $year), $pixel, ApplicationStatus::MenungguTtdWalas);

        $rejected = $this->application($this->student('Bagas Saputra', $two, $year), $pixel, ApplicationStatus::DitolakKaprog);
        $this->history($rejected, $kaprog, 'kaprog_rejected', ApplicationStatus::MenungguVerifikasiKaprog, ApplicationStatus::DitolakKaprog, 'Alamat perusahaan belum lengkap dan kontak penanggung jawab belum diisi.');

        $this->application($this->student('Cinta Ramadhani', $two, $year), $andalan, ApplicationStatus::Dibatalkan);

        // One real cover letter for two students at the same company.
        $dimas = $this->student('Dimas Nugroho', $one, $year);
        $intan = $this->student('Intan Maharani', $two, $year);
        $dimasApp = $this->application($dimas, $cakrawala, ApplicationStatus::MenungguSuratPengantar);
        $intanApp = $this->application($intan, $cakrawala, ApplicationStatus::MenungguSuratPengantar);

        $this->issueIntroductionLetter($year, $cakrawala, $hubin, [$dimasApp, $intanApp]);

        // Intan confirms the letter reached the company; Dimas stays waiting to hand it over.
        Application::query()->whereKey($intanApp->id)->update([
            'status' => ApplicationStatus::MenungguBalasanPerusahaan->value,
            'letter_delivered_at' => now(),
        ]);

        // Fajar uploaded the reply; accepting him is the over-quota demo.
        $fajar = $this->student('Fajar Ramadhan', $one, $year);
        $reply = $this->pdfFile(FileCategory::SuratBalasan, $fajar->user_id, 'surat-balasan-sinar-digital.pdf');
        $this->application($fajar, $sinar, ApplicationStatus::MenungguBalasanPerusahaan, [
            'letter_delivered_at' => now(),
            'company_reply_file_id' => $reply->id,
            'company_reply_uploaded_at' => now(),
        ]);
    }

    private function pklStage(
        AcademicYear $year,
        Classroom $one,
        Classroom $two,
        CompanyPeriod $sinar,
        CompanyPeriod $cakrawala,
        CompanyPeriod $andalan,
        User $kaprog,
        User $guru,
        User $guruDua,
    ): void {
        $start = now()->subMonths(2)->toDateString();
        $end = now()->addMonth()->toDateString();

        $sinarApps = [];

        foreach (['Ayu Lestari', 'Gilang Pratama', 'Kirana Dewi', 'Larasati Nuraini', 'Hendra Pratama'] as $index => $name) {
            $app = $this->application(
                $this->student($name, $index % 2 === 0 ? $one : $two, $year),
                $sinar,
                ApplicationStatus::SedangPkl,
                ['start_date' => $start, 'end_date' => $end],
            );
            $this->assignSupervisor($app, $guru, $kaprog);
            $sinarApps[] = $app;
        }

        foreach (['Rangga Wijaya', 'Zahra Amelia', 'Yusuf Maulana', 'Bima Kurniawan'] as $index => $name) {
            $app = $this->application(
                $this->student($name, $index % 2 === 0 ? $one : $two, $year),
                $cakrawala,
                ApplicationStatus::SedangPkl,
                ['start_date' => $start, 'end_date' => $end],
            );
            $this->assignSupervisor($app, $guruDua, $kaprog);
        }

        $this->application($this->student('Dewi Anggraini', $two, $year), $andalan, ApplicationStatus::Withdrawn, [
            'withdrawn_at' => now(),
            'withdrawn_by' => $kaprog->id,
            'withdrawn_reason' => 'Mengundurkan diri karena alasan kesehatan.',
        ]);

        $this->seedGuidance($sinarApps[0], $guru);
        $this->seedGuidance($sinarApps[1], $guru);

        $this->issueSupervisorLetter($sinar, $guru, $kaprog);
        $this->issueSupervisorLetter($cakrawala, $guruDua, $kaprog);
        $this->issueVisitationLetter($sinar, $guru, $kaprog);
    }

    /**
     * @param  list<Application>  $applications
     */
    private function issueIntroductionLetter(AcademicYear $year, CompanyPeriod $period, User $actor, array $applications): void
    {
        $exists = Letter::query()
            ->where('company_period_id', $period->id)
            ->where('letter_type', LetterType::Pengantar->value)
            ->exists();

        if ($exists) {
            return;
        }

        $group = IntroductionGroup::query()->firstOrCreate([
            'company_period_id' => $period->id,
            'academic_year_id' => $year->id,
        ]);

        foreach ($applications as $application) {
            IntroductionGroupMember::query()->firstOrCreate(
                ['group_id' => $group->id, 'application_id' => $application->id],
                ['joined_at' => now()],
            );
        }

        app(IssueIntroductionLetter::class)->issue($group->id, null, null, $actor);
    }

    private function assignSupervisor(Application $application, User $teacher, User $kaprog): void
    {
        SupervisorAssignment::query()->firstOrCreate(
            [
                'application_id' => $application->id,
                'teacher_user_id' => $teacher->id,
                'ended_at' => null,
            ],
            ['assigned_by' => $kaprog->id, 'starts_at' => now()],
        );
    }

    private function issueSupervisorLetter(CompanyPeriod $period, User $teacher, User $kaprog): void
    {
        $active = Letter::query()
            ->where('letter_type', LetterType::TugasPembimbing->value)
            ->where('company_period_id', $period->id)
            ->where('supervisor_user_id', $teacher->id)
            ->where('status', LetterStatus::Berlaku->value)
            ->exists();

        if ($active) {
            return;
        }

        app(SupervisorLetterIssuer::class)->issue($period->id, $teacher->id, $kaprog);
    }

    private function issueVisitationLetter(CompanyPeriod $period, User $teacher, User $kaprog): void
    {
        $active = Letter::query()
            ->where('letter_type', LetterType::TugasVisitasi->value)
            ->where('company_period_id', $period->id)
            ->where('supervisor_user_id', $teacher->id)
            ->where('status', LetterStatus::Berlaku->value)
            ->exists();

        if ($active) {
            return;
        }

        Auth::login($kaprog);

        try {
            app(IssueVisitationLetter::class)->handle($period->id, $teacher->id, now()->toDateString());
        } finally {
            Auth::logout();
        }
    }

    private function seedGuidance(Application $application, User $teacher): void
    {
        if ($application->guidanceEntries()->exists()) {
            return;
        }

        $assignment = SupervisorAssignment::query()
            ->where('application_id', $application->id)
            ->where('teacher_user_id', $teacher->id)
            ->whereNull('ended_at')
            ->first();

        $pdf = $this->guidanceFile($application, 'bab-1-pendahuluan.pdf', 'pdf', 'application/pdf');
        $docx = $this->guidanceFile($application, 'bab-2-landasan-teori.docx', 'docx', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document');

        $entries = [
            [$pdf, true, 'Bab 1 sudah baik. Lengkapi latar belakang dan rumusan masalah.'],
            [$docx, true, 'Gunakan istilah teknis yang konsisten dan perbaiki daftar pustaka.'],
            [$pdf, true, 'Tambahkan dokumentasi kegiatan dan tabel jadwal PKL.'],
            [$pdf, false, null],
        ];

        foreach ($entries as [$file, $replied, $feedback]) {
            GuidanceEntry::query()->create([
                'application_id' => $application->id,
                'supervisor_assignment_id' => $assignment?->id,
                'student_file_id' => $file->id,
                'student_note' => $replied ? 'Mohon arahan untuk bagian ini.' : 'Mohon periksa bab terakhir.',
                'teacher_user_id' => $replied ? $teacher->id : null,
                'teacher_feedback' => $feedback,
                'uploaded_at' => now(),
                'replied_at' => $replied ? now() : null,
            ]);
        }
    }

    private function history(
        Application $application,
        User $actor,
        string $action,
        ApplicationStatus $from,
        ApplicationStatus $to,
        string $note,
    ): void {
        if ($application->histories()->exists()) {
            return;
        }

        ApplicationHistory::query()->create([
            'application_id' => $application->id,
            'actor_user_id' => $actor->id,
            'actor_role' => Role::Kaprog->value,
            'action' => $action,
            'status_from' => $from,
            'status_to' => $to,
            'note' => $note,
        ]);
    }

    private function proposal(AcademicYear $year): void
    {
        $student = $this->studentBySlug('nadia-pramesti');

        if (! $student instanceof Student) {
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
                'status' => CompanyProposalStatus::Menunggu->value,
                'review_note' => null,
                'reviewed_by' => null,
                'reviewed_at' => null,
                'company_id' => null,
                'company_period_id' => null,
            ],
        );
    }
}
