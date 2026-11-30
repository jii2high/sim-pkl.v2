<?php

namespace App\Jobs;

use App\Imports\StaffImport;
use App\Models\AcademicYear;
use App\Models\Import;
use App\Support\ImportResult;

/**
 * Staff sheet processing: identity and rank only, no roles (K3).
 */
final class ProcessStaffImport extends ProcessImport
{
    protected function process(Import $import, ?AcademicYear $year): ImportResult
    {
        $staffImport = app(StaffImport::class);

        return $staffImport->process($staffImport->read($this->path($import)));
    }
}
