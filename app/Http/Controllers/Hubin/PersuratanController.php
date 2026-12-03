<?php

namespace App\Http\Controllers\Hubin;

use App\Enums\ApplicationStatus;
use App\Enums\LetterStatus;
use App\Enums\LetterType;
use App\Http\Controllers\Controller;
use App\Http\Resources\Letter\IntroductionGroupResource;
use App\Http\Resources\Letter\IntroductionLetterResource;
use App\Models\AcademicYear;
use App\Models\Application;
use App\Models\File;
use App\Models\FinalGrade;
use App\Models\IntroductionGroup;
use App\Models\Letter;
use App\Models\LetterItem;
use App\Models\LetterNumberSequence;
use App\Services\Settings\SettingsRepository;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Persuratan shell (DESIGN -> Hubin, Persuratan). Tab Surat Pengantar belongs
 * to 4.2; the Surat Keterangan tab is a slot owned by task 8.1 and stays empty.
 */
class PersuratanController extends Controller
{
    public function __construct(private readonly SettingsRepository $settings) {}

    public function index(Request $request): Response
    {
        $tab = $request->query('tab') === 'keterangan' ? 'keterangan' : 'pengantar';

        $groups = IntroductionGroup::query()
            ->whereNull('letter_id')
            ->with([
                'companyPeriod.company',
                'academicYear',
                'members.application.student.user',
                'members.application.major',
                'members.application.classroom',
            ])
            ->orderBy('created_at')
            ->orderBy('id')
            ->get();

        $letters = Letter::query()
            ->where('letter_type', LetterType::Pengantar->value)
            ->with([
                'companyPeriod.company',
                'items.application.student.user',
                'replacedByLetter',
                'introductionGroups',
            ])
            ->orderByDesc('issued_at')
            ->orderByDesc('id')
            ->limit(50)
            ->get();

        return Inertia::render('hubin/persuratan/index', [
            'tab' => $tab,
            'groups' => IntroductionGroupResource::collection($groups),
            'letters' => IntroductionLetterResource::collection($letters),
            'principalScan' => $this->principalScan(),
            'nextNumber' => $this->nextNumber(),
            'eligibleStudents' => $this->eligibleStudents(),
            'completionLetters' => $this->completionLetters(),
            'keteranganFormatReady' => $this->keteranganFormatReady(),
        ]);
    }

    /**
     * @return array{name: string, url: string}|null
     */
    private function principalScan(): ?array
    {
        $id = $this->settings->get('principal_scan_file_id');

        $file = is_int($id) || (is_string($id) && ctype_digit($id))
            ? File::query()->find((int) $id)
            : null;

        if (! $file instanceof File) {
            return null;
        }

        return [
            'name' => $file->original_name,
            'url' => route('files.show', ['file' => $file->uuid]),
        ];
    }

    private function nextNumber(): int
    {
        $year = AcademicYear::query()->where('is_current', true)->first();

        if (! $year instanceof AcademicYear) {
            return 1;
        }

        $counter = LetterNumberSequence::query()
            ->where('academic_year_id', $year->id)
            ->value('last_number');

        $lastUsed = Letter::query()
            ->where('academic_year_id', $year->id)
            ->max('sequence_no');

        return max((int) $counter, (int) $lastUsed) + 1;
    }

    /**
     * Students whose current final grade is released (and passes the scheme
     * threshold when one is set) and who have no active certificate yet.
     *
     * @return array<int, array<string, mixed>>
     */
    private function eligibleStudents(): array
    {
        $certified = LetterItem::query()
            ->whereHas('letter', fn (Builder $query): Builder => $query
                ->where('letter_type', LetterType::Keterangan->value)
                ->where('status', LetterStatus::Berlaku->value))
            ->pluck('application_id')
            ->all();

        return Application::query()
            ->whereNotIn('status', ApplicationStatus::inactiveValues())
            ->whereHas('finalGrades', fn (Builder $query): Builder => $query
                ->where('is_current', true)
                ->whereNotNull('released_at'))
            ->with([
                'student.user',
                'classroom',
                'major',
                'companyPeriod.company',
                'finalGrades' => fn ($query) => $query->where('is_current', true)->with('scheme'),
            ])
            ->whereNotIn('id', $certified)
            ->orderBy('id')
            ->get()
            ->map(function (Application $application): ?array {
                $grade = $application->finalGrades->first();

                if (! $grade instanceof FinalGrade) {
                    return null;
                }

                $passing = $grade->scheme?->passing_score;

                if ($passing !== null && $grade->is_pass !== true) {
                    return null;
                }

                return [
                    'id' => $application->id,
                    'student' => $application->student->user->name,
                    'nis' => $application->student->nis,
                    'classroom' => $application->classroom->name,
                    'major' => $application->major->name,
                    'company' => $application->companyPeriod->company->name,
                    'final_score' => $this->formatScore((string) $grade->final_score),
                    'is_pass' => $grade->is_pass,
                ];
            })
            ->filter()
            ->values()
            ->all();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function completionLetters(): array
    {
        return Letter::query()
            ->where('letter_type', LetterType::Keterangan->value)
            ->with([
                'items.application.student.user',
                'items.application.classroom',
                'items.application.major',
                'items.application.companyPeriod.company',
                'items.application.finalGrades' => fn ($query) => $query->where('is_current', true),
                'replacedByLetter',
            ])
            ->orderByDesc('issued_at')
            ->orderByDesc('id')
            ->limit(50)
            ->get()
            ->map(function (Letter $letter): array {
                $application = $letter->items->first()?->application;
                $grade = $application?->finalGrades->first();

                return [
                    'id' => $letter->id,
                    'number' => $letter->letter_number,
                    'status' => $letter->status->value,
                    'issued_at' => $letter->issued_at->toIso8601String(),
                    'student' => $application?->student->user->name,
                    'nis' => $application?->student->nis,
                    'classroom' => $application?->classroom->name,
                    'major' => $application?->major->name,
                    'company' => $application?->companyPeriod->company->name,
                    'final_score' => $grade instanceof FinalGrade
                        ? $this->formatScore((string) $grade->final_score)
                        : null,
                    'is_pass' => $grade?->is_pass,
                    'replaced_by' => $letter->replacedByLetter?->letter_number,
                    'download_url' => route('letters.download', ['letter' => $letter->id]),
                ];
            })
            ->values()
            ->all();
    }

    private function keteranganFormatReady(): bool
    {
        $format = $this->settings->get('letter_number_format.keterangan');

        return is_string($format)
            && trim($format) !== ''
            && ! str_contains($format, 'BELUM-DIISI');
    }

    private function formatScore(string $score): string
    {
        return number_format((float) $score, 2, ',', '.');
    }
}
