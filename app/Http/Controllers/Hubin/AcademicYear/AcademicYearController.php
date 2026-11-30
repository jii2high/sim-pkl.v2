<?php

namespace App\Http\Controllers\Hubin\AcademicYear;

use App\Actions\Academic\DeletePeriod;
use App\Actions\Academic\LockPeriod;
use App\Actions\Academic\SavePeriod;
use App\Http\Controllers\Controller;
use App\Http\Requests\Academic\SavePeriodRequest;
use App\Http\Resources\Academic\AcademicYearResource;
use App\Http\Resources\Account\ImportResource;
use App\Models\AcademicYear;
use App\Models\Import;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Tahun Ajaran shell: the period tab and the Impor tab (task 2.2).
 */
class AcademicYearController extends Controller
{
    public function index(Request $request): Response
    {
        $years = AcademicYear::query()
            ->withCount('classrooms')
            ->orderByDesc('starts_on')
            ->get();

        $imports = Import::query()
            ->with('sourceFile')
            ->orderByDesc('id')
            ->limit(20)
            ->get();

        return Inertia::render('hubin/academic-year/index', [
            'tab' => $request->query('tab') === 'impor' ? 'impor' : 'tahun-ajaran',
            'years' => AcademicYearResource::collection($years),
            'imports' => ImportResource::collection($imports),
            'currentYear' => AcademicYear::query()
                ->where('is_current', true)
                ->first(['id', 'name']),
        ]);
    }

    public function store(SavePeriodRequest $request, SavePeriod $savePeriod): RedirectResponse
    {
        $savePeriod->handle($this->periodPayload($request));

        return $this->saved('Periode disimpan.');
    }

    public function update(
        SavePeriodRequest $request,
        SavePeriod $savePeriod,
        AcademicYear $academicYear,
    ): RedirectResponse {
        $savePeriod->handle($this->periodPayload($request), $academicYear);

        return $this->saved('Periode diperbarui.');
    }

    public function lock(Request $request, LockPeriod $lockPeriod, AcademicYear $academicYear): RedirectResponse
    {
        $data = $request->validate([
            'is_locked' => ['required', 'boolean'],
        ]);

        $lockPeriod->handle($academicYear, (bool) $data['is_locked']);

        return $this->saved((bool) $data['is_locked'] ? 'Periode dikunci.' : 'Periode dibuka.');
    }

    public function destroy(DeletePeriod $deletePeriod, AcademicYear $academicYear): RedirectResponse
    {
        $deletePeriod->handle($academicYear);

        return $this->saved('Periode dihapus.');
    }

    private function saved(string $message): RedirectResponse
    {
        Inertia::flash('toast', ['type' => 'success', 'message' => $message]);

        return back();
    }

    /**
     * @return array{code: string, name: string, starts_on: string, ends_on: string, is_locked?: bool, is_current?: bool}
     */
    private function periodPayload(SavePeriodRequest $request): array
    {
        $data = $request->validated();
        $payload = [
            'code' => (string) $data['code'],
            'name' => (string) $data['name'],
            'starts_on' => (string) $data['starts_on'],
            'ends_on' => (string) $data['ends_on'],
        ];

        if (array_key_exists('is_locked', $data)) {
            $payload['is_locked'] = (bool) $data['is_locked'];
        }

        if (array_key_exists('is_current', $data)) {
            $payload['is_current'] = (bool) $data['is_current'];
        }

        return $payload;
    }
}
