<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Http\Resources\Company\CompanyOptionResource;
use App\Models\AcademicYear;
use App\Models\Company;
use App\Support\CompanyDuplicates;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * Company search for the application form (KT-04, the only JSON endpoint in
 * this module). Only active, unmerged companies with an active period in the
 * running year are offered, and the period id is sent with the row so the form
 * never has to derive it.
 */
class CompanySearchController extends Controller
{
    public function __invoke(Request $request, CompanyDuplicates $duplicates): JsonResponse
    {
        $query = trim((string) $request->query('q', ''));
        $yearId = AcademicYear::query()->where('is_current', true)->value('id');

        $companies = collect();

        if ($yearId !== null) {
            $companies = Company::query()
                ->where('is_active', true)
                ->whereNull('merged_at')
                ->whereHas('periods', fn ($periods) => $periods
                    ->where('academic_year_id', $yearId)
                    ->where('is_active', true))
                ->when($query !== '', fn ($companies) => $companies
                    ->where('name', 'like', '%'.$query.'%'))
                ->with(['periods' => fn ($periods) => $periods
                    ->where('academic_year_id', $yearId)
                    ->where('is_active', true)])
                ->orderBy('name')
                ->limit(10)
                ->get();
        }

        $data = CompanyOptionResource::collection($companies)->resolve($request);

        // A name that is already in the result list is not a near-miss; the
        // hint is for the names the student did not type.
        $listed = array_map(
            fn (array $row): string => Str::lower((string) $row['name']),
            $data,
        );

        $similar = $query === '' ? [] : array_values(array_filter(
            $duplicates->similar($query, null),
            fn (array $row): bool => ! in_array(Str::lower($row['name']), $listed, true),
        ));

        return response()->json([
            'data' => $data,
            'similar' => $similar,
        ]);
    }
}
