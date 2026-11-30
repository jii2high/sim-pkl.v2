<?php

namespace App\Http\Controllers\Hubin\AcademicYear;

use App\Actions\Academic\ImportStaff;
use App\Actions\Academic\ImportStudents;
use App\Http\Controllers\Controller;
use App\Http\Requests\Academic\ImportRequest;
use App\Models\AcademicYear;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

/**
 * Impor tab uploads (M2.2-1). A student sheet is bound to the current year at
 * upload time; a staff sheet has no year.
 */
class ImportController extends Controller
{
    public function storeStudents(ImportRequest $request, ImportStudents $importStudents): RedirectResponse
    {
        $year = AcademicYear::query()->where('is_current', true)->first();

        if ($year === null) {
            throw ValidationException::withMessages([
                'file' => 'Tetapkan tahun ajaran berjalan sebelum mengimpor siswa.',
            ]);
        }

        /** @var User $actor */
        $actor = $request->user();

        $importStudents->handle($this->uploadedFile($request), $actor, $year);

        return $this->queued();
    }

    public function storeStaff(ImportRequest $request, ImportStaff $importStaff): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();

        $importStaff->handle($this->uploadedFile($request), $actor);

        return $this->queued();
    }

    private function uploadedFile(ImportRequest $request): UploadedFile
    {
        $file = $request->file('file');

        if (! $file instanceof UploadedFile) {
            throw ValidationException::withMessages(['file' => 'Pilih berkas yang akan diimpor.']);
        }

        return $file;
    }

    private function queued(): RedirectResponse
    {
        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Berkas diterima. Hasil impor muncul di tabel setelah diproses.',
        ]);

        return redirect()->route('academic-years.index', ['tab' => 'impor']);
    }
}
