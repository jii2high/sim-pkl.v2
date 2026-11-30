<?php

namespace App\Jobs;

use App\Imports\CompaniesImport;
use App\Models\AcademicYear;
use App\Models\Import;
use App\Support\ImportResult;

/**
 * Company sheet processing (M2.3). The year is not needed: companies exist
 * across periods.
 */
final class ProcessCompanyImport extends ProcessImport
{
    protected function process(Import $import, ?AcademicYear $year): ImportResult
    {
        $companiesImport = app(CompaniesImport::class);

        return $companiesImport->process($companiesImport->read($this->path($import)));
    }
}
