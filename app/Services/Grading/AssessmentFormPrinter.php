<?php

namespace App\Services\Grading;

use App\Enums\AssessorType;
use App\Models\Application;
use App\Models\AssessmentForm;
use App\Models\AssessmentSubmission;
use App\Models\CompanyContact;
use App\Models\StaffProfile;
use App\Models\SupervisorAssignment;
use App\Support\MajorAlias;

/**
 * BR-98, AC-79, D7: assemble the printed Formulir Penilaian. Identity, prakerin
 * place and period, industry leader (NIK stays a blank line), school supervisor
 * and NIP, the official major name, and any scores already entered.
 */
final class AssessmentFormPrinter
{
    /**
     * @return array<string, mixed>
     */
    public function data(Application $application, AssessmentForm $form): array
    {
        $application->loadMissing([
            'student.user',
            'studentEnrollment',
            'classroom',
            'major',
            'companyPeriod.company',
        ]);

        $student = $application->student;
        $submission = $this->submission($application, $form);
        $scores = $submission?->scores()->get()->keyBy('item_id') ?? collect();
        $form->load('sections.items');

        return [
            'student' => [
                'name' => $student->user->name,
                'nis' => $student->nis,
                'nisn' => $student->nisn ?? '',
                'classroom' => $application->classroom->name,
                'attendance_no' => $application->studentEnrollment->attendance_no,
            ],
            'prakerin' => [
                'place' => $application->companyPeriod->company->name,
                'start' => $application->start_date?->translatedFormat('d F Y') ?? '',
                'end' => $application->end_date?->translatedFormat('d F Y') ?? '',
                'duration' => $this->duration($application),
            ],
            'industry_leader' => $this->industryLeader($application),
            'school_supervisor' => $this->schoolSupervisor($application),
            'major' => MajorAlias::OFFICIAL[$application->major->code] ?? $application->major->name,
            'form' => $form,
            'assessor' => $form->assessor_type === AssessorType::Industry
                ? 'Pembimbing Industri'
                : 'Penguji Sidang',
            'sections' => $form->sections
                ->sortBy('sort_order')
                ->values()
                ->map(fn ($section): array => [
                    'title' => $section->title,
                    'description' => $section->description,
                    'items' => $section->items
                        ->sortBy('sort_order')
                        ->values()
                        ->map(fn ($item): array => [
                            'label' => $item->label,
                            'description' => $item->description,
                            'score' => $scores->get($item->id)?->score,
                            'time_allocation' => $scores->get($item->id)?->time_allocation,
                        ])
                        ->all(),
                ])
                ->all(),
            'attendance' => [
                'sick' => $submission?->sick_count,
                'permit' => $submission?->permit_count,
                'absent' => $submission?->absent_count,
            ],
            'notes' => $submission?->notes,
            'has_scores' => $submission !== null,
        ];
    }

    private function submission(Application $application, AssessmentForm $form): ?AssessmentSubmission
    {
        $query = AssessmentSubmission::query()
            ->where('form_id', $form->id)
            ->where('application_id', $application->id);

        if ($form->assessor_type === AssessorType::Industry) {
            return $query->orderByDesc('submitted_at')->orderByDesc('id')->first();
        }

        return $query
            ->with('defenseSchedule')
            ->get()
            ->sortByDesc(fn (AssessmentSubmission $submission): array => [
                $submission->defenseSchedule->attempt_no,
                $submission->submitted_at->getTimestamp(),
                $submission->id,
            ])
            ->first();
    }

    private function duration(Application $application): string
    {
        if ($application->start_date === null || $application->end_date === null) {
            return '';
        }

        $months = $application->start_date->diffInMonths($application->end_date);

        return $months > 0 ? $months.' bulan' : $application->start_date->diffInDays($application->end_date).' hari';
    }

    private function industryLeader(Application $application): string
    {
        return (string) CompanyContact::query()
            ->where('company_id', $application->companyPeriod->company_id)
            ->where('contact_role', 'pembimbing_industri')
            ->whereNull('ended_at')
            ->with('externalPerson')
            ->first()
            ?->externalPerson
            ?->full_name;
    }

    /**
     * @return array{name: string, nip: string}
     */
    private function schoolSupervisor(Application $application): array
    {
        $assignment = SupervisorAssignment::query()
            ->where('application_id', $application->id)
            ->whereNull('ended_at')
            ->with('teacherUser')
            ->first();

        $teacher = $assignment?->teacherUser;

        return [
            'name' => $assignment === null ? '' : $assignment->teacherUser->name,
            'nip' => $teacher === null
                ? ''
                : (string) StaffProfile::query()->where('user_id', $teacher->id)->value('nip'),
        ];
    }
}
