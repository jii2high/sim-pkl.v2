<?php

use App\Enums\ApplicationStatus;
use App\Models\AcademicYear;
use App\Models\Application;
use App\Models\Classroom;
use App\Models\CompanyPeriod;
use App\Models\Letter;
use App\Models\Major;
use App\Models\Student;
use App\Models\StudentEnrollment;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

/**
 * @return list<string>
 */
function domainTables(): array
{
    return [
        'academic_staff_assignments', 'academic_years', 'application_histories',
        'applications', 'assessment_forms', 'assessment_items', 'assessment_scores',
        'assessment_sections', 'assessment_submissions', 'audit_logs', 'classrooms',
        'companies', 'company_contacts', 'company_periods', 'defense_schedules',
        'external_access_challenges', 'external_access_links', 'external_people',
        'faqs', 'files', 'final_grades', 'grading_scheme_components',
        'grading_schemes', 'guidance_entries', 'imports',
        'introduction_group_members', 'introduction_groups', 'letter_documents',
        'letter_items', 'letter_number_sequences', 'letters', 'majors', 'reports',
        'report_approval_events', 'report_approvals', 'report_versions', 'settings',
        'staff_profiles', 'student_enrollments', 'students', 'supervisor_assignments',
        'users',
    ];
}

it('M1.2-1: migrates the 42 domain tables', function () {
    $expected = domainTables();

    expect($expected)->toHaveCount(42);

    $present = array_map(
        fn (object $row): string => $row->TABLE_NAME,
        DB::connection()->select(
            'SELECT TABLE_NAME FROM information_schema.TABLES WHERE TABLE_SCHEMA = ?',
            [DB::connection()->getDatabaseName()],
        ),
    );

    foreach ($expected as $table) {
        expect($present)->toContain($table);
    }
})->group('M1.2-1');

it('M1.2-2: keeps the generated active-application expression in sync with the enum', function () {
    $connection = DB::connection();

    $row = $connection->selectOne(
        'SELECT GENERATION_EXPRESSION FROM information_schema.COLUMNS
         WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ? AND COLUMN_NAME = ?',
        [$connection->getDatabaseName(), 'applications', 'active_academic_year_id'],
    );

    expect($row)->not->toBeNull()
        ->and($row->GENERATION_EXPRESSION)->toContain('status')
        ->and($row->GENERATION_EXPRESSION)->toContain('academic_year_id');

    $expression = str_replace("\\'", "'", (string) $row->GENERATION_EXPRESSION);
    preg_match_all("/'([^']+)'/", $expression, $matches);

    expect($matches[1])->toEqualCanonicalizing(ApplicationStatus::inactiveValues());
})->group('M1.2-2');

it('M1.2-3: rejects a second active application for the same student and year', function () {
    $year = AcademicYear::factory()->create();
    $major = Major::factory()->create();
    $classroom = Classroom::factory()->create([
        'academic_year_id' => $year->id,
        'major_id' => $major->id,
    ]);
    $student = Student::factory()->create();
    $enrollment = StudentEnrollment::factory()->create([
        'student_id' => $student->id,
        'classroom_id' => $classroom->id,
        'academic_year_id' => $year->id,
    ]);
    $companyPeriod = CompanyPeriod::factory()->create(['academic_year_id' => $year->id]);

    $make = fn (): Application => Application::factory()->create([
        'student_enrollment_id' => $enrollment->id,
        'student_id' => $student->id,
        'academic_year_id' => $year->id,
        'classroom_id' => $classroom->id,
        'major_id' => $major->id,
        'company_period_id' => $companyPeriod->id,
        'status' => ApplicationStatus::Draft,
    ]);

    $first = $make();

    try {
        $make();
        $this->fail('A second active application should have been rejected.');
    } catch (QueryException $exception) {
        expect((string) $exception->getCode())->toBe('23000');
    }

    $first->update(['status' => ApplicationStatus::Dibatalkan]);

    expect($make()->status)->toBe(ApplicationStatus::Draft);
})->group('M1.2-3');

it('M1.2-4: rejects a duplicate letter number in the same year but allows it in another year', function () {
    $yearA = AcademicYear::factory()->create();
    $yearB = AcademicYear::factory()->create();
    $periodA = CompanyPeriod::factory()->create(['academic_year_id' => $yearA->id]);
    $periodB = CompanyPeriod::factory()->create(['academic_year_id' => $yearB->id]);

    $make = fn (AcademicYear $year, CompanyPeriod $period): Letter => Letter::factory()->create([
        'academic_year_id' => $year->id,
        'company_period_id' => $period->id,
        'letter_number' => '421/001/SMKN1/2026',
    ]);

    $make($yearA, $periodA);

    try {
        $make($yearA, $periodA);
        $this->fail('A duplicate letter number should have been rejected.');
    } catch (QueryException $exception) {
        expect((string) $exception->getCode())->toBe('23000');
    }

    expect($make($yearB, $periodB)->letter_number)->toBe('421/001/SMKN1/2026');
})->group('M1.2-4');
