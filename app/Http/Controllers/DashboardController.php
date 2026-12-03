<?php

namespace App\Http\Controllers;

use App\Enums\ApplicationStatus;
use App\Enums\ApprovalStep;
use App\Enums\Role;
use App\Models\Application;
use App\Models\ExternalPerson;
use App\Models\Faq;
use App\Models\GuidanceEntry;
use App\Models\IntroductionGroup;
use App\Models\Letter;
use App\Models\Report;
use App\Models\User;
use App\Services\Assessment\IndustryAssessmentGroups;
use App\Services\Monitoring\ApplicationStages;
use App\Services\Monitoring\DashboardMetrics;
use App\Services\Scope\VisibleTo;
use App\Services\Support\StuckDetector;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Role inbox (M8.3, DESIGN -> Spesifikasi Layar per Peran). Every dashboard is
 * a task inbox built from scoped, indexed counts; the student Beranda also
 * carries the "next step" card and the flow map.
 */
class DashboardController extends Controller
{
    public function __invoke(
        Request $request,
        DashboardMetrics $metrics,
        ApplicationStages $stages,
        StuckDetector $detector,
        IndustryAssessmentGroups $industries,
    ): Response {
        $role = Role::tryFrom((string) session('active_role'));

        abort_if($role === null, 403);

        /** @var User $user */
        $user = $request->user();
        $scope = new VisibleTo($user, $role);

        $payload = match ($role) {
            Role::Siswa => $this->studentPayload($request, $scope),
            Role::WaliKelas => [
                'tasks' => [
                    ['label' => 'Antrean gate TTD', 'value' => $scope->applications()
                        ->where('status', ApplicationStatus::MenungguTtdWalas->value)->count(), 'href' => route('gate-ttd.index')],
                ],
                'stageCounts' => $stages->counts($scope->applications()),
            ],
            Role::GuruPembimbing => ['tasks' => $this->teacherTasks($request, $industries)],
            Role::Kaprog => [
                'tasks' => $this->kaprogTasks($scope),
                'metrics' => $metrics->for($scope),
                'stuck' => $metrics->stuckRows($scope),
            ],
            Role::Hubin => [
                'tasks' => $this->hubinTasks($detector),
                'metrics' => $metrics->for($scope),
                'stuck' => $metrics->stuckRows($scope),
            ],
            Role::KepalaSekolah => [
                'tasks' => [
                    ['label' => 'Laporan menunggu TTD', 'value' => Report::query()
                        ->where('status', 'dalam_pengesahan')
                        ->where('current_step', ApprovalStep::KepalaSekolah->value)
                        ->count(), 'href' => route('signature.index')],
                ],
            ],
        };

        return Inertia::render('dashboard/'.$this->page($role), [
            'role' => $role->value,
            'tasks' => [],
            'metrics' => null,
            'stuck' => [],
            'stageCounts' => [],
            'nextStep' => null,
            'flow' => null,
            'supervisor' => null,
            'company' => null,
            'faq' => [],
            'hubinContact' => 'Hubungi Hubin SMKN 1 Kota Bekasi untuk bantuan.',
            ...$payload,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function studentPayload(Request $request, VisibleTo $scope): array
    {
        $application = $scope->applications()
            ->with(['companyPeriod.company', 'major', 'classroom'])
            ->latest('id')
            ->first();

        if (! $application instanceof Application) {
            return [
                'nextStep' => [
                    'title' => 'Belum ada pengajuan PKL',
                    'description' => 'Mulai dengan membuat pengajuan dan memilih perusahaan.',
                    'actionLabel' => 'Mulai pengajuan PKL',
                    'actionHref' => route('applications.index'),
                ],
                'flow' => ['stages' => $this->flowStages(), 'current' => 'Pengajuan'],
                'faq' => $this->faq(),
            ];
        }

        $supervisor = $application->supervisorAssignments()
            ->whereNull('ended_at')
            ->with('teacherUser')
            ->first()?->teacherUser;

        $grade = $application->finalGrades()->where('is_current', true)->first();

        return [
            'nextStep' => $this->nextStep($application, $grade?->released_at !== null),
            'flow' => [
                'stages' => $this->flowStages(),
                'current' => $this->flowPosition($application, $grade?->released_at !== null),
            ],
            'supervisor' => $supervisor instanceof User ? ['name' => $supervisor->name] : null,
            'company' => ['name' => $application->companyPeriod->company->name],
            'faq' => $this->faq(),
        ];
    }

    /**
     * @return list<array{label: string, value: int, href: string}>
     */
    private function teacherTasks(Request $request, IndustryAssessmentGroups $industries): array
    {
        /** @var User $user */
        $user = $request->user();
        $scope = new VisibleTo($user, Role::GuruPembimbing);
        $applicationIds = $scope->supervisedApplicationIds();

        $missingLinks = $industries->scopedApplications($user, Role::GuruPembimbing)
            ->with(['companyPeriod', 'major'])
            ->get()
            ->groupBy(fn (Application $application): string => $application->company_period_id.':'.$application->major_id)
            ->filter(function ($members) use ($industries): bool {
                $first = $members->first();

                return $first instanceof Application
                    && $industries->windowOpen($first->companyPeriod, $first->major)
                    && ! $industries->hasActiveLink($first->companyPeriod, $first->major);
            })
            ->count();

        return [
            [
                'label' => 'Umpan balik tertunggak',
                'value' => GuidanceEntry::query()
                    ->whereIn('application_id', $applicationIds)
                    ->whereNull('replied_at')
                    ->whereNull('archived_at')
                    ->count(),
                'href' => route('guidance.index'),
            ],
            [
                'label' => 'Menunggu ACC langkah 1',
                'value' => Report::query()
                    ->whereIn('application_id', $applicationIds)
                    ->where('status', 'dalam_pengesahan')
                    ->where('current_step', ApprovalStep::GuruPembimbing->value)
                    ->count(),
                'href' => route('guidance.index'),
            ],
            [
                'label' => 'Link penilaian belum dibuat',
                'value' => $missingLinks,
                'href' => route('assessment.index'),
            ],
            [
                'label' => 'Surat tugas visitasi aktif',
                'value' => Letter::query()
                    ->where('letter_type', 'tugas_visitasi')
                    ->where('status', 'berlaku')
                    ->where('supervisor_user_id', $user->id)
                    ->where('valid_until', '>=', now())
                    ->count(),
                'href' => route('surat-tugas.index'),
            ],
        ];
    }

    /**
     * @return list<array{label: string, value: int, href: string}>
     */
    private function kaprogTasks(VisibleTo $scope): array
    {
        $applications = $scope->applications();
        $reports = $scope->reports();

        return [
            ['label' => 'Verifikasi menunggu', 'value' => (clone $applications)
                ->where('status', ApplicationStatus::MenungguVerifikasiKaprog->value)->count(), 'href' => route('applications.index')],
            ['label' => 'Balasan perusahaan baru', 'value' => (clone $applications)
                ->where('status', ApplicationStatus::MenungguBalasanPerusahaan->value)->count(), 'href' => route('applications.index')],
            ['label' => 'Perlu plotting', 'value' => (clone $applications)
                ->where('status', ApplicationStatus::SedangPkl->value)
                ->whereDoesntHave('supervisorAssignments', fn (Builder $query): Builder => $query->whereNull('ended_at'))
                ->count(), 'href' => route('plotting.index')],
            ['label' => 'Antrean TTD 2', 'value' => (clone $reports)
                ->where('status', 'dalam_pengesahan')
                ->where('current_step', ApprovalStep::Kaprog->value)->count(), 'href' => route('report.index')],
            ['label' => 'Nilai siap difinalkan', 'value' => (clone $applications)
                ->where('status', ApplicationStatus::SedangPkl->value)
                ->whereDoesntHave('finalGrades', fn ($query) => $query->where('is_current', true))
                ->count(), 'href' => route('defense.index')],
        ];
    }

    /**
     * @return list<array{label: string, value: int, href: string}>
     */
    private function hubinTasks(StuckDetector $detector): array
    {
        return [
            ['label' => 'Signer industri belum terverifikasi', 'value' => ExternalPerson::query()
                ->where('is_active', true)->whereNull('email_verified_at')->count(), 'href' => route('master-data.index')],
            ['label' => 'Step eksternal macet', 'value' => $detector->stuckExternalSteps()->count(), 'href' => route('tindak-lanjut.index')],
            ['label' => 'Surat pengantar menunggu terbit', 'value' => IntroductionGroup::query()
                ->whereNull('letter_id')->count(), 'href' => route('persuratan.index')],
        ];
    }

    /**
     * @return array{title: string, description: string, actionLabel: string, actionHref: string}
     */
    private function nextStep(Application $application, bool $gradeReleased): array
    {
        $status = $application->status->value;

        return match (true) {
            $gradeReleased => [
                'title' => 'PKL selesai',
                'description' => 'Nilai akhirmu sudah dirilis. Unduh surat keterangan di Dokumen Saya.',
                'actionLabel' => 'Buka Dokumen Saya',
                'actionHref' => route('documents.index'),
            ],
            in_array($status, ['draft', 'ditolak_kaprog', 'ditolak_walas'], true) => [
                'title' => 'Lengkapi pengajuan',
                'description' => 'Periksa catatan dan lengkapi pengajuan PKL-mu.',
                'actionLabel' => 'Buka pengajuan',
                'actionHref' => route('applications.index'),
            ],
            in_array($status, ['menunggu_verifikasi_kaprog', 'menunggu_ttd_walas'], true) => [
                'title' => 'Menunggu persetujuan',
                'description' => 'Pengajuanmu sedang diperiksa Kaprog dan wali kelas.',
                'actionLabel' => 'Lihat detail',
                'actionHref' => route('applications.index'),
            ],
            in_array($status, ['menunggu_surat_pengantar', 'surat_pengantar_terbit'], true) => [
                'title' => 'Surat pengantar disiapkan',
                'description' => 'Hubin sedang menyiapkan surat pengantar PKL-mu.',
                'actionLabel' => 'Lihat dokumen',
                'actionHref' => route('documents.index'),
            ],
            $status === 'menunggu_balasan_perusahaan' => [
                'title' => 'Serahkan surat & unggah balasan',
                'description' => 'Serahkan surat pengantar ke perusahaan lalu unggah balasannya.',
                'actionLabel' => 'Buka pengajuan',
                'actionHref' => route('applications.index'),
            ],
            $status === 'sedang_pkl' => [
                'title' => 'Laksanakan PKL & bimbingan',
                'description' => 'Unggah berkas bimbingan dan ikuti arahan guru pembimbing.',
                'actionLabel' => 'Buka bimbingan',
                'actionHref' => route('guidance.index'),
            ],
            default => [
                'title' => 'Pengajuan tidak berlanjut',
                'description' => 'Pengajuan PKL ini sudah ditutup.',
                'actionLabel' => 'Lihat pengajuan',
                'actionHref' => route('applications.index'),
            ],
        };
    }

    /**
     * @return list<string>
     */
    private function flowStages(): array
    {
        return ['Pengajuan', 'Surat pengantar', 'Penerimaan', 'Bimbingan', 'Pengesahan laporan', 'Sidang', 'Nilai'];
    }

    private function flowPosition(Application $application, bool $gradeReleased): string
    {
        if ($gradeReleased) {
            return 'Nilai';
        }

        $status = $application->status->value;

        return match (true) {
            in_array($status, ['draft', 'menunggu_verifikasi_kaprog', 'menunggu_ttd_walas', 'ditolak_kaprog', 'ditolak_walas'], true) => 'Pengajuan',
            in_array($status, ['menunggu_surat_pengantar', 'surat_pengantar_terbit'], true) => 'Surat pengantar',
            $status === 'menunggu_balasan_perusahaan' => 'Penerimaan',
            $status === 'sedang_pkl' => 'Bimbingan',
            default => 'Pengajuan',
        };
    }

    /**
     * @return array<int, array{question: string, answer: string}>
     */
    private function faq(): array
    {
        return Faq::query()
            ->where('is_published', true)
            ->orderBy('sort_order')
            ->take(3)
            ->get()
            ->map(fn (Faq $faq): array => ['question' => $faq->question, 'answer' => $faq->answer])
            ->values()
            ->all();
    }

    private function page(Role $role): string
    {
        return match ($role) {
            Role::Siswa => 'siswa',
            Role::WaliKelas => 'wali-kelas',
            Role::GuruPembimbing => 'guru-pembimbing',
            Role::Kaprog => 'kaprog',
            Role::Hubin => 'hubin',
            Role::KepalaSekolah => 'kepala-sekolah',
        };
    }
}
