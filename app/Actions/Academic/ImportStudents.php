<?php

namespace App\Actions\Academic;

use App\Enums\FileCategory;
use App\Jobs\ProcessStudentImport;
use App\Models\AcademicYear;
use App\Models\Import;
use App\Models\User;
use App\Services\Files\FileStore;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

/**
 * Stores the uploaded sheet and queues the row processing. The academic year is
 * captured here, not in the job: the import belongs to the year that was
 * current when Hubin uploaded it (K2a, BR-53).
 */
final class ImportStudents
{
    public function __construct(private readonly FileStore $files) {}

    public function handle(UploadedFile $file, User $actor, AcademicYear $year): Import
    {
        $stored = $this->files->store($file, FileCategory::Impor, $actor);

        return DB::transaction(function () use ($stored, $actor, $year): Import {
            $import = Import::create([
                'import_type' => 'students',
                'source_file_id' => $stored->id,
                'status' => 'queued',
                'created_by' => $actor->id,
            ]);

            ProcessStudentImport::dispatch($import->id, $year->id)->afterCommit();

            return $import;
        });
    }
}
