<?php

namespace Database\Seeders\Demo;

use App\Actions\External\IssueLink;
use App\Enums\ExternalLinkKind;
use App\Models\AcademicYear;
use App\Models\AssessmentForm;
use App\Models\Company;
use App\Models\CompanyContact;
use App\Models\CompanyPeriod;
use App\Models\ExternalPerson;
use App\Models\GradingScheme;
use App\Models\Major;
use App\Models\User;
use App\Services\Settings\SettingsRepository;
use Database\Seeders\Demo\Concerns\SeedsPresentation;
use Database\Seeders\OrderedSeeder;
use Illuminate\Support\Str;

/**
 * Presentation master data for PPLG: classrooms, companies and periods, the
 * industry signers and defense examiners, the published assessment forms and
 * grading scheme, the letter settings, and the principal signature scan.
 */
class PresentationMasterSeeder extends OrderedSeeder
{
    use SeedsPresentation;

    public int $priority = 110;

    public function run(): void
    {
        $year = $this->presentationYear();
        $major = $this->pplg();

        $walas = $this->user('walas');
        $kaprog = $this->user('kaprog');
        $guru = $this->user('guru');
        $principal = $this->user('kepsek');

        if (! $walas instanceof User || ! $kaprog instanceof User || ! $guru instanceof User || ! $principal instanceof User) {
            return;
        }

        $classroom = $this->classroom($year, $major, 'XII PPLG 1');
        $this->classroom($year, $major, 'XII PPLG 2');

        $this->assign($walas, $year, null, $classroom, 'walas');

        $periods = $this->companies($year);
        $sinar = $periods['sinar'];

        $pembimbing = $this->signers($sinar);
        $this->examiners();
        $this->formsAndScheme($year, $major, $kaprog);
        $this->settings($principal);

        $this->issueLink(ExternalLinkKind::IndustryAssessment, $pembimbing, $guru, $sinar, $major, 'presentasi industri');
        $this->issueLink(ExternalLinkKind::ReportSigning, $pembimbing, $this->user('hubin'), null, null, 'presentasi ttd laporan');
    }

    private function user(string $local): ?User
    {
        return User::query()->where('email', $this->demoEmail($local))->first();
    }

    /**
     * @return array<string, CompanyPeriod>
     */
    private function companies(AcademicYear $year): array
    {
        $definitions = [
            'sinar' => ['PT Sinar Digital Nusantara', 'Jl. Ahmad Yani No. 88, Bekasi Selatan', 5],
            'cakrawala' => ['PT Cakrawala Teknologi', 'Jl. Cut Meutia No. 21, Bekasi Timur', 8],
            'pixel' => ['CV Kreasi Pixel', 'Jl. Juanda No. 15, Bekasi Utara', 6],
            'andalan' => ['PT Andalan Sistem Informasi', 'Jl. Sudirman No. 3, Bekasi', 4],
        ];

        $periods = [];

        foreach ($definitions as $key => [$name, $address, $quota]) {
            $company = Company::query()->firstOrCreate(
                ['name' => $name],
                [
                    'address' => $address,
                    'email' => Str::slug($name).'@perusahaan.test',
                    'phone' => '0217'.random_int(100000, 999999),
                    'is_active' => true,
                ],
            );

            $periods[$key] = CompanyPeriod::query()->firstOrCreate(
                ['company_id' => $company->id, 'academic_year_id' => $year->id],
                ['quota_override' => $quota, 'is_active' => true],
            );
        }

        return $periods;
    }

    private function signers(CompanyPeriod $period): ExternalPerson
    {
        $company = $period->company;

        $pembimbing = $this->externalPerson(
            'rina.marlina@sinar-digital.test',
            'Rina Marlina',
            $company->name,
        );
        $kepala = $this->externalPerson(
            'bambang.wijaya@sinar-digital.test',
            'Bambang Wijaya',
            $company->name,
        );

        $this->contact($company->id, $pembimbing->id, 'pembimbing_industri');
        $this->contact($company->id, $kepala->id, 'kepala_industri');

        return $pembimbing;
    }

    private function examiners(): void
    {
        $this->externalPerson('ratna.kusuma@smkn1kotabekasi.sch.id', 'Ratna Kusuma, M.Kom.', 'Penguji Internal');
        $this->externalPerson('hendra.gunawan@smkn1kotabekasi.sch.id', 'Hendra Gunawan, S.T.', 'Penguji Internal');
    }

    private function externalPerson(string $email, string $name, string $organization): ExternalPerson
    {
        return ExternalPerson::query()->updateOrCreate(
            ['email' => Str::lower($email)],
            [
                'full_name' => $name,
                'organization' => $organization,
                'email_normalized' => Str::lower($email),
                'email_verified_at' => now(),
                'is_active' => true,
            ],
        );
    }

    private function contact(int $companyId, int $personId, string $role): void
    {
        CompanyContact::query()->firstOrCreate(
            [
                'company_id' => $companyId,
                'external_person_id' => $personId,
                'contact_role' => $role,
                'ended_at' => null,
            ],
            ['starts_at' => now()],
        );
    }

    private function formsAndScheme(AcademicYear $year, Major $major, User $kaprog): void
    {
        $industry = AssessmentForm::query()->firstOrCreate(
            [
                'major_id' => $major->id,
                'academic_year_id' => $year->id,
                'assessor_type' => 'industry',
                'is_template' => false,
            ],
            [
                'title' => 'Formulir Penilaian Prakerin - PPLG',
                'uses_time_allocation' => true,
                'has_attendance' => true,
                'has_notes' => true,
                'created_by' => $kaprog->id,
            ],
        );

        if (! $industry->sections()->exists()) {
            $soft = $industry->sections()->create(['sort_order' => 0, 'title' => 'SOFT SKILL']);
            $soft->items()->create(['form_id' => $industry->id, 'sort_order' => 0, 'label' => 'Etika Berkomunikasi']);
            $soft->items()->create(['form_id' => $industry->id, 'sort_order' => 1, 'label' => 'Integritas dan Disiplin']);
            $soft->items()->create(['form_id' => $industry->id, 'sort_order' => 2, 'label' => 'Kerja Sama Tim']);

            $hard = $industry->sections()->create(['sort_order' => 1, 'title' => 'KOMPETENSI TEKNIS']);
            $hard->items()->create(['form_id' => $industry->id, 'sort_order' => 0, 'label' => 'Pemrograman Web']);
            $hard->items()->create(['form_id' => $industry->id, 'sort_order' => 1, 'label' => 'Basis Data']);
            $hard->items()->create(['form_id' => $industry->id, 'sort_order' => 2, 'label' => 'Pemrograman Perangkat Lunak Bergerak']);
        }

        $defense = AssessmentForm::query()->firstOrCreate(
            [
                'major_id' => $major->id,
                'academic_year_id' => $year->id,
                'assessor_type' => 'defense',
                'is_template' => false,
            ],
            [
                'title' => 'Formulir Penilaian Sidang - PPLG',
                'created_by' => $kaprog->id,
            ],
        );

        if (! $defense->sections()->exists()) {
            $section = $defense->sections()->create(['sort_order' => 0, 'title' => 'KOMPETENSI']);
            $section->items()->create(['form_id' => $defense->id, 'sort_order' => 0, 'label' => 'Penguasaan Materi']);
            $section->items()->create(['form_id' => $defense->id, 'sort_order' => 1, 'label' => 'Kualitas Presentasi']);
            $section->items()->create(['form_id' => $defense->id, 'sort_order' => 2, 'label' => 'Sikap dan Etika']);
        }

        $scheme = GradingScheme::query()
            ->where('major_id', $major->id)
            ->where('academic_year_id', $year->id)
            ->where('status', 'published')
            ->first();

        if (! $scheme instanceof GradingScheme) {
            $scheme = GradingScheme::query()->create([
                'major_id' => $major->id,
                'academic_year_id' => $year->id,
                'status' => 'published',
                'passing_score' => '75',
                'published_at' => now(),
                'created_by' => $kaprog->id,
            ]);

            $scheme->components()->create([
                'form_id' => $industry->id,
                'label' => 'Nilai Industri',
                'weight' => '50',
                'sort_order' => 0,
            ]);
            $scheme->components()->create([
                'form_id' => $defense->id,
                'label' => 'Nilai Sidang',
                'weight' => '50',
                'sort_order' => 1,
            ]);
        }
    }

    private function settings(User $principal): void
    {
        app(SettingsRepository::class)->put(
            'letter_number_format.keterangan',
            '421.5/{no:4}{sisipan}/SMKN.1-CADISDIK WIL 3',
        );

        $this->principalSignature($principal);
    }

    private function issueLink(
        ExternalLinkKind $kind,
        ExternalPerson $person,
        ?User $actor,
        ?CompanyPeriod $period,
        ?Major $major,
        string $reason,
    ): void {
        if (! $actor instanceof User || $person->email === '') {
            return;
        }

        app(IssueLink::class)->handle($kind, $person, $actor, $period, $major, reason: $reason);
    }
}
