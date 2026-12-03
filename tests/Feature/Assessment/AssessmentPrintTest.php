<?php

use App\Enums\Role;
use App\Models\Classroom;
use App\Models\CompanyContact;
use App\Models\ExternalPerson;
use App\Models\Major;
use App\Services\Grading\AssessmentFormPrinter;
use App\Support\MajorAlias;
use Database\Seeders\Base\PermissionSeeder;
use Illuminate\Support\Facades\Notification;
use Tests\Feature\Assessment\Concerns\BuildsGrades;

uses(BuildsGrades::class);

beforeEach(function (): void {
    $this->seed(PermissionSeeder::class);
    Notification::fake();
});

it('AC-79: formulir penilaian terisi identitas, nilai, dan nama jurusan resmi', function () {
    $world = $this->gradeWorld();
    $application = $this->defenseStudent($world, 'Siswa Cetak');
    $this->industrySubmission($world, $application, '88');

    $leader = ExternalPerson::factory()->create(['full_name' => 'Pimpinan Industri Uji']);
    CompanyContact::factory()->create([
        'company_id' => $world['company']->id,
        'external_person_id' => $leader->id,
        'contact_role' => 'pembimbing_industri',
        'starts_at' => now(),
        'ended_at' => null,
    ]);

    $data = app(AssessmentFormPrinter::class)->data($application, $world['industry']);

    expect($data['student']['name'])->toBe('Siswa Cetak')
        ->and($data['student']['nis'])->toBe($application->student->nis)
        ->and($data['major'])->toBe(MajorAlias::OFFICIAL['PPLG'])
        ->and($data['industry_leader'])->toBe('Pimpinan Industri Uji')
        ->and($data['school_supervisor']['name'])->toBe($world['kaprog']->name)
        ->and($data['school_supervisor']['nip'])->toBe('')
        ->and($data['sections'])->toHaveCount(1)
        ->and($data['sections'][0]['items'])->toHaveCount(2);

    $response = $this->actingAs($world['kaprog'])
        ->withSession(['active_role' => Role::Kaprog->value])
        ->get(route('assessment-form.print', [
            'application' => $application->id,
            'form' => $world['industry']->id,
        ]));

    $response->assertOk();
    expect($response->headers->get('content-type'))->toContain('application/pdf')
        ->and($response->getContent())->toStartWith('%PDF');
});

it('menolak mencetak formulir siswa di luar cakupan Kaprog', function () {
    $world = $this->gradeWorld();
    $application = $this->defenseStudent($world, 'Siswa Luar');

    $other = Major::factory()->create(['code' => 'DKV', 'name' => 'DKV']);
    $otherClassroom = Classroom::factory()->create([
        'academic_year_id' => $world['year']->id,
        'major_id' => $other->id,
    ]);
    $application->update(['major_id' => $other->id, 'classroom_id' => $otherClassroom->id]);

    $this->actingAs($world['kaprog'])
        ->withSession(['active_role' => Role::Kaprog->value])
        ->get(route('assessment-form.print', [
            'application' => $application->id,
            'form' => $world['industry']->id,
        ]))
        ->assertNotFound();
});
