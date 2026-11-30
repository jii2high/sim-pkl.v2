<?php

namespace App\Jobs;

use App\Imports\StudentsImport;
use App\Models\AcademicYear;
use App\Models\Import;
use App\Support\ImportResult;
use RuntimeException;

/**
 * Student sheet processing bound to the year captured at upload time (BR-53).
 */
final class ProcessStudentImport extends ProcessImport
{
    protected function process(Import $import, ?AcademicYear $year): ImportResult
    {
        if ($year === null) {
            throw new RuntimeException('Tahun ajaran impor siswa tidak ditemukan.');
        }

        $studentsImport = app(StudentsImport::class);

        return $studentsImport->process($year, $studentsImport->read($this->path($import)));
    }
}
