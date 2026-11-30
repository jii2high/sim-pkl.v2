<?php

namespace App\Jobs;

use App\Models\AcademicYear;
use App\Models\Import;
use App\Services\Support\AuditLogger;
use App\Support\ImportResult;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Throwable;

/**
 * Runs one uploaded sheet and writes the outcome back to its `imports` row:
 * counts, row-level reasons, and start/finish times (AC-12). Any unexpected
 * failure marks the import failed instead of leaving it stuck in `processing`.
 */
abstract class ProcessImport implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public readonly int $importId,
        public readonly ?int $academicYearId = null,
    ) {}

    public function handle(AuditLogger $audit): void
    {
        $import = Import::query()->with('sourceFile')->findOrFail($this->importId);
        $year = $this->academicYearId === null
            ? null
            : AcademicYear::query()->findOrFail($this->academicYearId);

        $import->forceFill(['status' => 'processing', 'started_at' => now()])->save();

        try {
            $result = $this->process($import, $year);

            $import->forceFill([
                'status' => $result->failed() === 0 ? 'completed' : 'partial',
                'total_rows' => $result->total,
                'imported_rows' => $result->imported,
                'failed_rows' => $result->failed(),
                'errors_json' => $result->errors,
                'finished_at' => now(),
            ])->save();

            $audit->log('import.completed', Import::class, $import->id, null, [
                'import_type' => $import->import_type,
                'imported_rows' => $result->imported,
                'failed_rows' => $result->failed(),
            ]);
        } catch (Throwable $exception) {
            report($exception);

            $import->forceFill([
                'status' => 'failed',
                'finished_at' => now(),
                'errors_json' => [['row' => 0, 'message' => 'Berkas tidak dapat diproses.']],
            ])->save();
        }
    }

    abstract protected function process(Import $import, ?AcademicYear $year): ImportResult;

    protected function path(Import $import): string
    {
        $file = $import->sourceFile;

        if ($file === null) {
            throw new RuntimeException('Berkas sumber impor tidak ditemukan.');
        }

        return Storage::disk($file->disk)->path($file->path);
    }
}
