<?php

namespace App\Actions\Company;

use App\Enums\FileCategory;
use App\Jobs\ProcessCompanyImport;
use App\Models\Import;
use App\Models\User;
use App\Services\Files\FileStore;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

/**
 * Stores the company sheet and queues row processing (M2.3).
 */
final class ImportCompanies
{
    public function __construct(private readonly FileStore $files) {}

    public function handle(UploadedFile $file, User $actor): Import
    {
        $stored = $this->files->store($file, FileCategory::Impor, $actor);

        return DB::transaction(function () use ($stored, $actor): Import {
            $import = Import::create([
                'import_type' => 'companies',
                'source_file_id' => $stored->id,
                'status' => 'queued',
                'created_by' => $actor->id,
            ]);

            ProcessCompanyImport::dispatch($import->id)->afterCommit();

            return $import;
        });
    }
}
