<?php

namespace Database\Seeders\Dev;

use App\Actions\Assessment\FinalizeGrade;
use App\Actions\Assessment\ReleaseGrades;
use App\Models\AcademicYear;
use App\Models\Application;
use App\Models\AssessmentForm;
use App\Models\AssessmentSubmission;
use App\Models\DefenseSchedule;
use App\Models\ExternalPerson;
use App\Models\GradingScheme;
use App\Models\Major;
use App\Models\User;
use Database\Seeders\Concerns\CreatesKaprogAccounts;
use Database\Seeders\OrderedSeeder;
use Illuminate\Support\Str;

/**
 * Local-only data for the M7.5 grade gate: a 50/50 industry + defense scheme,
 * one student fully released, one finalised but not released, and one missing a
 * component (AC-38, AC-46). Builds on DefenseGateSeeder's world.
 */
class GradeGateSeeder extends OrderedSeeder
{
    use CreatesKaprogAccounts;

    public int $priority = 235;

    public function run(): void
    {
        $this->call(DefenseGateSeeder::class);

        $year = AcademicYear::query()->where('is_current', true)->first();
        $major = Major::query()->where('code', 'PPLG')->first();

        if (! $year instanceof AcademicYear || ! $major instanceof Major) {
            return;
        }

        $kaprog = $this->kaprogFor($major, $year);

        $defenseForm = AssessmentForm::query()
            ->where('major_id', $major->id)
            ->where('academic_year_id', $year->id)
            ->where('assessor_type', 'defense')
            ->where('is_template', false)
            ->first();

        if (! $defenseForm instanceof AssessmentForm) {
            return;
        }

        $industryForm = AssessmentForm::query()->firstOrCreate(
            [
                'major_id' => $major->id,
                'academic_year_id' => $year->id,
                'assessor_type' => 'industry',
                'is_template' => false,
            ],
            [
                'title' => 'Formulir Penilaian Industri PPLG',
                'has_attendance' => true,
                'has_notes' => true,
                'created_by' => $kaprog->id,
            ],
        );

        if (! $industryForm->sections()->exists()) {
            $section = $industryForm->sections()->create(['sort_order' => 0, 'title' => 'SOFT SKILL']);
            $section->items()->create(['form_id' => $industryForm->id, 'sort_order' => 0, 'label' => 'Etika']);
            $section->items()->create(['form_id' => $industryForm->id, 'sort_order' => 1, 'label' => 'Disiplin']);
        }

        $scheme = GradingScheme::query()
            ->where('major_id', $major->id)
            ->where('academic_year_id', $year->id)
            ->where('status', 'published')
            ->first();

        if (! $scheme instanceof GradingScheme) {
            return;
        }

        $scheme->components()->delete();
        $scheme->components()->create(['form_id' => $defenseForm->id, 'label' => 'Nilai Sidang', 'weight' => '50', 'sort_order' => 0]);
        $scheme->components()->create(['form_id' => $industryForm->id, 'label' => 'Nilai Industri', 'weight' => '50', 'sort_order' => 1]);

        $pembimbing = ExternalPerson::query()->firstOrCreate(
            ['email' => 'pembimbing@grade-gate.test'],
            [
                'full_name' => 'Pembimbing Industri Gate',
                'organization' => 'PT Sidang Gate',
                'email_normalized' => Str::lower('pembimbing@grade-gate.test'),
                'email_verified_at' => now(),
                'is_active' => true,
            ],
        );

        $students = Application::query()
            ->whereIn('id', $this->gateApplicationIds())
            ->orderBy('id')
            ->get();

        foreach ($students->values() as $index => $application) {
            AssessmentSubmission::query()->firstOrCreate(
                ['form_id' => $industryForm->id, 'application_id' => $application->id, 'assessor_type' => 'industry'],
                [
                    'external_person_id' => $pembimbing->id,
                    'component_score' => $index === 0 ? '80' : '70',
                    'submitted_at' => now(),
                    'locked_at' => now(),
                ],
            );

            if ($index === 2) {
                continue;
            }

            $schedule = DefenseSchedule::query()
                ->where('application_id', $application->id)
                ->orderByDesc('attempt_no')
                ->first();

            if ($schedule instanceof DefenseSchedule) {
                AssessmentSubmission::query()->firstOrCreate(
                    ['form_id' => $defenseForm->id, 'application_id' => $application->id, 'assessor_type' => 'defense'],
                    [
                        'defense_schedule_id' => $schedule->id,
                        'external_person_id' => $schedule->examiner_external_person_id,
                        'component_score' => $index === 0 ? '90' : '70',
                        'submitted_at' => now(),
                        'locked_at' => now(),
                    ],
                );
                $schedule->fill(['status' => 'completed'])->save();
            }
        }

        foreach ($students->take(2) as $application) {
            if ($application->finalGrades()->where('is_current', true)->exists()) {
                continue;
            }

            app(FinalizeGrade::class)->handle($application, $kaprog);
        }

        $released = $students->first();

        if ($released instanceof Application) {
            $current = $released->finalGrades()->where('is_current', true)->whereNull('released_at')->first();

            if ($current !== null) {
                app(ReleaseGrades::class)->forApplication($released, $kaprog);
            }
        }
    }

    /**
     * @return list<int>
     */
    private function gateApplicationIds(): array
    {
        $ids = [];

        foreach (['Siswa Sidang A', 'Siswa Sidang B', 'Siswa Sidang C'] as $name) {
            $user = User::query()->where('email', Str::slug($name).'@smkn1kotabekasi.sch.id')->first();
            $applicationId = $user === null
                ? null
                : Application::query()->whereHas('student', fn ($query) => $query->where('user_id', $user->id))->value('id');

            if ($applicationId !== null) {
                $ids[] = (int) $applicationId;
            }
        }

        return $ids;
    }
}
