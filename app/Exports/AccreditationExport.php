<?php

namespace App\Exports;

use App\Enums\LetterStatus;
use App\Enums\LetterType;
use App\Models\Application;
use App\Models\FinalGrade;
use App\Models\Letter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\RemembersRowNumber;
use Maatwebsite\Excel\Concerns\WithCustomChunkSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

/**
 * BR-61, AC-44 (M8.4): the accreditation workbook for one academic year. Every
 * application except drafts is a row; a grade is printed only when it has been
 * released, otherwise "-" (BR-47). `FromQuery` streams with `chunkById`, so a
 * large year does not load at once.
 */
class AccreditationExport implements FromQuery, WithCustomChunkSize, WithHeadings, WithMapping
{
    use RemembersRowNumber;

    public function __construct(private readonly int $academicYearId) {}

    /**
     * @return Builder<Application>
     */
    public function query(): Builder
    {
        return Application::query()
            ->where('academic_year_id', $this->academicYearId)
            ->where('status', '!=', 'draft')
            ->with([
                'student.user',
                'classroom',
                'major',
                'companyPeriod.company',
                'academicYear',
                'supervisorAssignments.teacherUser',
                'letterItems.letter',
                'finalGrades' => fn ($query) => $query->where('is_current', true),
            ])
            ->orderBy('id');
    }

    /**
     * @return list<string>
     */
    public function headings(): array
    {
        return [
            'No',
            'Nama',
            'NIS',
            'NISN',
            'Kelas',
            'Jurusan',
            'Perusahaan',
            'Periode',
            'Tanggal Mulai PKL',
            'Tanggal Selesai PKL',
            'Guru Pembimbing',
            'Nomor Surat Pengantar',
            'Nomor Surat Keterangan',
            'Nilai Akhir',
            'Status Lulus',
        ];
    }

    /**
     * @param  Application  $application
     * @return list<string>
     */
    public function map($application): array
    {
        $grade = $application->finalGrades->first();
        $released = $grade instanceof FinalGrade && $grade->released_at !== null;

        $letters = $application->letterItems
            ->map(fn ($item): ?Letter => $item->letter)
            ->filter();

        return [
            (string) max(1, ($this->getRowNumber() ?? 2) - 1),
            $application->student->user->name,
            $application->student->nis,
            (string) ($application->student->nisn ?? ''),
            $application->classroom->name,
            $application->major->name,
            $application->companyPeriod->company->name,
            $application->academicYear->name,
            $application->start_date?->toDateString() ?? '',
            $application->end_date?->toDateString() ?? '',
            $application->supervisorAssignments
                ->first(fn ($assignment): bool => $assignment->ended_at === null)
                ?->teacherUser->name ?? '',
            $this->letterNumber($letters, LetterType::Pengantar),
            $this->letterNumber($letters, LetterType::Keterangan),
            $released ? number_format((float) $grade->final_score, 2, ',', '.') : '-',
            $released
                ? ($grade->is_pass === null ? '-' : ($grade->is_pass ? 'Lulus' : 'Tidak Lulus'))
                : '-',
        ];
    }

    public function chunkSize(): int
    {
        return 200;
    }

    /**
     * @param  Collection<int, Letter>  $letters
     */
    private function letterNumber($letters, LetterType $type): string
    {
        $letter = $letters->first(
            fn (Letter $letter): bool => $letter->letter_type === $type && $letter->status === LetterStatus::Berlaku,
        ) ?? $letters->first(fn (Letter $letter): bool => $letter->letter_type === $type);

        return $letter instanceof Letter ? $letter->letter_number : '';
    }
}
