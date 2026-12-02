<?php

namespace App\Http\Controllers\Hubin;

use App\Enums\LetterType;
use App\Http\Controllers\Controller;
use App\Http\Resources\Letter\IntroductionGroupResource;
use App\Http\Resources\Letter\IntroductionLetterResource;
use App\Models\AcademicYear;
use App\Models\File;
use App\Models\IntroductionGroup;
use App\Models\Letter;
use App\Models\LetterNumberSequence;
use App\Services\Settings\SettingsRepository;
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
}
