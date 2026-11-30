<?php

namespace App\Actions\Academic;

use App\Enums\FileCategory;
use App\Jobs\ProcessStaffImport;
use App\Models\Import;
use App\Models\User;
use App\Services\Files\FileStore;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

/**
 * Stores the staff sheet and queues the row processing (M2.2-1).
 */
final class ImportStaff
{
    public function __construct(private readonly FileStore $files) {}

    public function handle(UploadedFile $file, User $actor): Import
    {
        $stored = $this->files->store($file, FileCategory::Impor, $actor);

        return DB::transaction(function () use ($stored, $actor): Import {
            $import = Import::create([
                'import_type' => 'staff',
                'source_file_id' => $stored->id,
                'status' => 'queued',
                'created_by' => $actor->id,
            ]);

            ProcessStaffImport::dispatch($import->id)->afterCommit();

            return $import;
        });
    }
}
