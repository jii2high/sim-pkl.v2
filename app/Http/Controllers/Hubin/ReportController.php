<?php

namespace App\Http\Controllers\Hubin;

use App\Enums\Role;
use App\Exports\AccreditationExport;
use App\Http\Controllers\Controller;
use App\Http\Resources\Audit\AuditLogResource;
use App\Models\AcademicYear;
use App\Models\Application;
use App\Models\AuditLog;
use App\Services\Support\AuditLogger;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Throwable;

/**
 * M8.4 / BR-61: Hubin Laporan with the accreditation export and the audit log.
 * The export runs synchronously and only starts the download after the workbook
 * is written; a failure deletes the temporary file, so there is never a partial
 * download (AC-44). The audit log is read-only and Hubin-only.
 */
class ReportController extends Controller
{
    public function __construct(private readonly AuditLogger $audit) {}

    public function index(Request $request): Response
    {
        $this->assertHubin();

        return $this->renderReport('ekspor');
    }

    public function export(Request $request): BinaryFileResponse
    {
        $this->assertHubin();

        $data = $request->validate([
            'academic_year_id' => ['required', 'integer', 'exists:academic_years,id'],
        ]);

        $previousLimit = (int) ini_get('max_execution_time');
        set_time_limit(120);

        $yearId = (int) $data['academic_year_id'];
        $disk = 'local';
        $path = 'exports/akreditasi-'.$yearId.'-'.Str::uuid().'.xlsx';

        try {
            Excel::store(new AccreditationExport($yearId), $path, $disk);

            $rows = Application::query()
                ->where('academic_year_id', $yearId)
                ->where('status', '!=', 'draft')
                ->count();

            $this->audit->log(
                action: 'export.accreditation',
                subjectType: Application::class,
                new: ['academic_year_id' => $yearId, 'rows' => $rows],
            );

            return response()
                ->download(Storage::disk($disk)->path($path), 'ekspor-akreditasi.xlsx')
                ->deleteFileAfterSend(true);
        } catch (Throwable $error) {
            Storage::disk($disk)->delete($path);

            throw $error;
        } finally {
            // The request raises the limit; put it back so a long-lived test
            // process (or worker) does not inherit it.
            set_time_limit($previousLimit);
        }
    }

    public function audit(Request $request): Response
    {
        $this->assertHubin();

        $query = AuditLog::query()->with('actorUser');

        $q = trim((string) $request->query('q', ''));

        if (mb_strlen($q) >= 2) {
            $query->where(function (Builder $builder) use ($q): void {
                $builder->where('action', 'like', "%{$q}%")
                    ->orWhere('subject_type', 'like', "%{$q}%");
            });
        }

        if ($request->filled('actor_user_id')) {
            $query->where('actor_user_id', (int) $request->query('actor_user_id'));
        }

        if ($request->filled('action')) {
            $query->where('action', (string) $request->query('action'));
        }

        if ($request->filled('from')) {
            $query->where('created_at', '>=', Carbon::parse((string) $request->query('from'))->startOfDay());
        }

        if ($request->filled('to')) {
            $query->where('created_at', '<=', Carbon::parse((string) $request->query('to'))->endOfDay());
        }

        return $this->renderReport('audit', [
            'logs' => AuditLogResource::collection($query->latest('id')->paginate(50)->withQueryString()),
            'actions' => AuditLog::query()->distinct()->orderBy('action')->pluck('action')->all(),
            'filters' => [
                'q' => (string) $request->query('q', ''),
                'action' => (string) $request->query('action', ''),
                'from' => (string) $request->query('from', ''),
                'to' => (string) $request->query('to', ''),
                'actor_user_id' => (string) $request->query('actor_user_id', ''),
            ],
        ]);
    }

    /**
     * @param  array<string, mixed>  $extra
     */
    private function renderReport(string $tab, array $extra = []): Response
    {
        return Inertia::render('hubin/report/index', [
            'tab' => $tab,
            'academicYears' => AcademicYear::query()
                ->orderByDesc('starts_on')
                ->get(['id', 'name'])
                ->map(fn (AcademicYear $year): array => [
                    'id' => $year->id,
                    'name' => $year->name,
                ])
                ->all(),
            'logs' => [],
            'actions' => [],
            'filters' => [
                'q' => '',
                'action' => '',
                'from' => '',
                'to' => '',
                'actor_user_id' => '',
            ],
            ...$extra,
        ]);
    }

    private function assertHubin(): void
    {
        abort_unless(Role::tryFrom((string) session('active_role')) === Role::Hubin, 403);
    }
}
