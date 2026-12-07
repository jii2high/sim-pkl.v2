<?php

namespace Database\Seeders\Demo;

use App\Actions\Assessment\FinalizeGrade;
use App\Actions\Assessment\LockForm;
use App\Actions\Assessment\ReleaseGrades;
use App\Actions\Letter\IssueCompletionLetter;
use App\Enums\ApprovalStep;
use App\Enums\DefenseStatus;
use App\Enums\FileCategory;
use App\Enums\LetterType;
use App\Enums\ReportStatus;
use App\Models\AcademicYear;
use App\Models\Application;
use App\Models\AssessmentForm;
use App\Models\AssessmentSubmission;
use App\Models\DefenseSchedule;
use App\Models\ExternalPerson;
use App\Models\Letter;
use App\Models\Major;
use App\Models\Report;
use App\Models\ReportApproval;
use App\Models\ReportVersion;
use App\Models\Student;
use App\Models\User;
use Database\Seeders\Demo\Concerns\SeedsPresentation;
use Database\Seeders\OrderedSeeder;

/**
 * Presentation assessment world: reports at every 5-TTD step plus one legit, a
 * two-student defense session and a deliberate clash, industry scores in
 * progress, and one fully graded and released student with a certificate.
 */
class PresentationAssessmentSeeder extends OrderedSeeder
{
    use SeedsPresentation;

    public int $priority = 130;

    public function run(): void
    {
        $year = $this->presentationYear();
        $major = $this->pplg();

        $kaprog = $this->user('kaprog');
        $guru = $this->user('guru');
        $guruDua = $this->user('guru.kedua');
        $principal = $this->user('kepsek');
        $hubin = $this->user('hubin');

        $industry = $this->form($year, $major, 'industry');
        $defense = $this->form($year, $major, 'defense');
        $pembimbing = $this->externalPerson('rina.marlina@sinar-digital.test');
        $kepala = $this->externalPerson('bambang.wijaya@sinar-digital.test');
        $examinerA = $this->externalPerson('ratna.kusuma@smkn1kotabekasi.sch.id');
        $examinerB = $this->externalPerson('hendra.gunawan@smkn1kotabekasi.sch.id');

        if (! $kaprog instanceof User || ! $guru instanceof User || ! $guruDua instanceof User
            || ! $principal instanceof User || ! $hubin instanceof User
            || ! $industry instanceof AssessmentForm || ! $defense instanceof AssessmentForm
            || ! $pembimbing instanceof ExternalPerson || ! $kepala instanceof ExternalPerson
            || ! $examinerA instanceof ExternalPerson || ! $examinerB instanceof ExternalPerson) {
            return;
        }

        $this->reports($guru, $guruDua, $kaprog, $principal, $pembimbing, $kepala);
        $schedules = $this->schedules($kaprog, $examinerA, $examinerB);
        $this->submissions($industry, $defense, $pembimbing, $schedules);
        $this->gradesAndCertificate($kaprog, $hubin);

        app(LockForm::class)->handle($industry);
        app(LockForm::class)->handle($defense);
    }

    private function user(string $local): ?User
    {
        return User::query()->where('email', $this->demoEmail($local))->first();
    }

    private function externalPerson(string $email): ?ExternalPerson
    {
        return ExternalPerson::query()->where('email', $email)->first();
    }

    private function form(AcademicYear $year, Major $major, string $assessorType): ?AssessmentForm
    {
        return AssessmentForm::query()
            ->where('major_id', $major->id)
            ->where('academic_year_id', $year->id)
            ->where('assessor_type', $assessorType)
            ->where('is_template', false)
            ->first();
    }

    private function application(string $slug): ?Application
    {
        $student = $this->studentBySlug($slug);

        return $student instanceof Student
            ? Application::query()->where('student_id', $student->id)->first()
            : null;
    }

    private function reports(
        User $guru,
        User $guruDua,
        User $kaprog,
        User $principal,
        ExternalPerson $pembimbing,
        ExternalPerson $kepala,
    ): void {
        $this->waitingUpload('larasati-nuraini');
        $this->reportAtStep('kirana-dewi', $guru, $kaprog, $principal, $pembimbing, $kepala, ApprovalStep::Kaprog);
        $this->reportAtStep('hendra-pratama', $guru, $kaprog, $principal, $pembimbing, $kepala, ApprovalStep::PembimbingIndustri);

        $this->legitReport('rangga-wijaya', $guruDua, $kaprog, $principal, $pembimbing, $kepala);
        $this->legitReport('zahra-amelia', $guruDua, $kaprog, $principal, $pembimbing, $kepala);
        $this->legitReport('yusuf-maulana', $guruDua, $kaprog, $principal, $pembimbing, $kepala);
        $this->legitReport('bima-kurniawan', $guruDua, $kaprog, $principal, $pembimbing, $kepala);
    }

    private function waitingUpload(string $slug): void
    {
        $application = $this->application($slug);

        if (! $application instanceof Application || $this->hasReport($application)) {
            return;
        }

        Report::query()->create([
            'application_id' => $application->id,
            'status' => ReportStatus::MenungguUnggah,
            'final_part_marked_at' => now(),
        ]);
    }

    private function reportAtStep(
        string $slug,
        User $guru,
        User $kaprog,
        User $principal,
        ExternalPerson $pembimbing,
        ExternalPerson $kepala,
        ApprovalStep $currentStep,
    ): void {
        $application = $this->application($slug);

        if (! $application instanceof Application || $this->hasReport($application)) {
            return;
        }

        $report = Report::query()->create([
            'application_id' => $application->id,
            'status' => ReportStatus::DalamPengesahan,
            'current_step' => $currentStep->value,
            'final_part_marked_at' => now(),
        ]);

        $version = $this->version($report, $application);

        foreach (ApprovalStep::cases() as $step) {
            $approved = $step->value < $currentStep->value;

            ReportApproval::query()->create([
                'report_id' => $report->id,
                'step_no' => $step->value,
                'status' => $approved ? 'approved' : 'waiting',
                'method' => $approved ? 'digital' : null,
                'signed_version_id' => $approved ? $version->id : null,
                'signer_user_id' => $approved ? $this->userSigner($step, $guru, $kaprog, $principal) : null,
                'signer_external_person_id' => $approved ? $this->externalSigner($step, $pembimbing, $kepala) : null,
                'signed_at' => $approved ? now() : null,
            ]);
        }
    }

    private function legitReport(
        string $slug,
        User $guru,
        User $kaprog,
        User $principal,
        ExternalPerson $pembimbing,
        ExternalPerson $kepala,
    ): void {
        $application = $this->application($slug);

        if (! $application instanceof Application || $this->hasReport($application)) {
            return;
        }

        $report = Report::query()->create([
            'application_id' => $application->id,
            'status' => ReportStatus::Legit,
            'current_step' => ApprovalStep::KepalaSekolah->value,
            'final_part_marked_at' => now(),
            'legit_at' => now(),
        ]);

        $version = $this->version($report, $application);

        foreach (ApprovalStep::cases() as $step) {
            ReportApproval::query()->create([
                'report_id' => $report->id,
                'step_no' => $step->value,
                'status' => 'approved',
                'method' => 'digital',
                'signed_version_id' => $version->id,
                'signer_user_id' => $this->userSigner($step, $guru, $kaprog, $principal),
                'signer_external_person_id' => $this->externalSigner($step, $pembimbing, $kepala),
                'signed_at' => now(),
            ]);
        }
    }

    private function hasReport(Application $application): bool
    {
        return Report::query()->where('application_id', $application->id)->exists();
    }

    private function userSigner(ApprovalStep $step, User $guru, User $kaprog, User $principal): ?int
    {
        return match ($step) {
            ApprovalStep::GuruPembimbing => $guru->id,
            ApprovalStep::Kaprog => $kaprog->id,
            ApprovalStep::KepalaSekolah => $principal->id,
            default => null,
        };
    }

    private function externalSigner(ApprovalStep $step, ExternalPerson $pembimbing, ExternalPerson $kepala): ?int
    {
        return match ($step) {
            ApprovalStep::PembimbingIndustri => $pembimbing->id,
            ApprovalStep::KepalaIndustri => $kepala->id,
            default => null,
        };
    }

    private function version(Report $report, Application $application): ReportVersion
    {
        $file = $this->pdfFile(FileCategory::Laporan, $application->student->user_id, 'laporan-pkl.pdf');

        return ReportVersion::query()->create([
            'report_id' => $report->id,
            'version_no' => 1,
            'file_id' => $file->id,
            'sha256' => $file->sha256,
            'uploaded_by' => $application->student->user_id,
            'uploaded_at' => now(),
        ]);
    }

    /**
     * @return array<string, DefenseSchedule>
     */
    private function schedules(User $kaprog, ExternalPerson $examinerA, ExternalPerson $examinerB): array
    {
        $date = now()->addDays(5)->toDateString();
        $schedules = [];

        // Session 1: Rangga and Zahra share the room, time, and examiner.
        $this->storeSchedule($schedules, 'rangga-wijaya', $kaprog, $examinerA, [
            'scheduled_date' => $date,
            'starts_at' => '09:00',
            'ends_at' => '10:00',
            'room' => 'Ruang Sidang 1',
            'session_order' => 1,
        ]);
        $this->storeSchedule($schedules, 'zahra-amelia', $kaprog, $examinerA, [
            'scheduled_date' => $date,
            'starts_at' => '09:00',
            'ends_at' => '10:00',
            'room' => 'Ruang Sidang 1',
            'session_order' => 2,
        ]);

        // Deliberate clash (AC-80): same examiner, overlapping time, other room.
        $this->storeSchedule($schedules, 'yusuf-maulana', $kaprog, $examinerA, [
            'scheduled_date' => $date,
            'starts_at' => '09:30',
            'ends_at' => '10:30',
            'room' => 'Ruang Sidang 2',
            'session_order' => 1,
        ]);

        // Bima already presented; his defense score is in and he is graded.
        $this->storeSchedule($schedules, 'bima-kurniawan', $kaprog, $examinerB, [
            'scheduled_date' => now()->subDays(2)->toDateString(),
            'starts_at' => '13:00',
            'ends_at' => '14:00',
            'room' => 'Ruang Sidang 1',
            'session_order' => 1,
            'status' => DefenseStatus::Completed->value,
        ]);

        return $schedules;
    }

    /**
     * @param  array<string, DefenseSchedule>  $schedules
     * @param  array<string, mixed>  $attributes
     */
    private function storeSchedule(array &$schedules, string $slug, User $kaprog, ExternalPerson $examiner, array $attributes): void
    {
        $application = $this->application($slug);

        if (! $application instanceof Application) {
            return;
        }

        $schedule = DefenseSchedule::query()->firstOrCreate(
            ['application_id' => $application->id, 'attempt_no' => 1],
            array_merge(
                ['status' => DefenseStatus::Scheduled->value],
                $attributes,
                [
                    'examiner_external_person_id' => $examiner->id,
                    'scheduled_by' => $kaprog->id,
                ],
            ),
        );

        $schedules[$slug] = $schedule;
    }

    /**
     * @param  array<string, DefenseSchedule>  $schedules
     */
    private function submissions(
        AssessmentForm $industry,
        AssessmentForm $defense,
        ExternalPerson $pembimbing,
        array $schedules,
    ): void {
        $this->industryScore($industry, 'bima-kurniawan', $pembimbing, '85');
        $this->industryScore($industry, 'zahra-amelia', $pembimbing, '88');
        $this->industryScore($industry, 'rangga-wijaya', $pembimbing, '80');

        $bima = $this->application('bima-kurniawan');
        $bimaSchedule = $schedules['bima-kurniawan'] ?? null;

        if (($bima instanceof Application) && $bimaSchedule instanceof DefenseSchedule) {
            AssessmentSubmission::query()->firstOrCreate(
                [
                    'form_id' => $defense->id,
                    'application_id' => $bima->id,
                    'assessor_type' => 'defense',
                ],
                [
                    'defense_schedule_id' => $bimaSchedule->id,
                    'external_person_id' => $bimaSchedule->examiner_external_person_id,
                    'component_score' => '90',
                    'submitted_at' => now(),
                    'locked_at' => now(),
                ],
            );
        }
    }

    private function industryScore(AssessmentForm $industry, string $slug, ExternalPerson $pembimbing, string $score): void
    {
        $application = $this->application($slug);

        if (! $application instanceof Application) {
            return;
        }

        AssessmentSubmission::query()->firstOrCreate(
            [
                'form_id' => $industry->id,
                'application_id' => $application->id,
                'assessor_type' => 'industry',
            ],
            [
                'external_person_id' => $pembimbing->id,
                'component_score' => $score,
                'submitted_at' => now(),
                'locked_at' => now(),
            ],
        );
    }

    private function gradesAndCertificate(User $kaprog, User $hubin): void
    {
        $bima = $this->application('bima-kurniawan');

        if (! $bima instanceof Application) {
            return;
        }

        if (! $bima->finalGrades()->where('is_current', true)->exists()) {
            app(FinalizeGrade::class)->handle($bima, $kaprog);
        }

        if ($bima->finalGrades()->where('is_current', true)->whereNull('released_at')->exists()) {
            app(ReleaseGrades::class)->forApplication($bima, $kaprog);
        }

        $hasCertificate = Letter::query()
            ->where('letter_type', LetterType::Keterangan->value)
            ->whereHas('items', fn ($query) => $query->where('application_id', $bima->id))
            ->exists();

        if (! $hasCertificate) {
            app(IssueCompletionLetter::class)->issue($bima->id, $hubin);
        }
    }
}
