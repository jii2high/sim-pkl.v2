<?php

namespace App\Services\Monitoring;

use App\Enums\ApplicationStatus;
use App\Models\Application;
use Illuminate\Database\Eloquent\Builder;

/**
 * DESIGN -> Walas Monitoring (M8.3): the six stage chips. "Selesai" is derived
 * from the current FinalGrade being released (BR-47), not a stored status, so
 * counts are computed from the scoped application query.
 */
final class ApplicationStages
{
    public const DRAFT_VERIFIKASI = 'draft_verifikasi';

    public const MENUNGGU_TTD_WALAS = 'menunggu_ttd_walas';

    public const SURAT_BALASAN = 'surat_balasan';

    public const SEDANG_PKL = 'sedang_pkl';

    public const SELESAI = 'selesai';

    public const TIDAK_BERLANJUT = 'tidak_berlanjut';

    /**
     * @return array<string, list<string>>
     */
    public static function definitions(): array
    {
        return [
            self::DRAFT_VERIFIKASI => [
                ApplicationStatus::Draft->value,
                ApplicationStatus::MenungguVerifikasiKaprog->value,
                ApplicationStatus::DitolakKaprog->value,
            ],
            self::MENUNGGU_TTD_WALAS => [
                ApplicationStatus::MenungguTtdWalas->value,
                ApplicationStatus::DitolakWalas->value,
            ],
            self::SURAT_BALASAN => [
                ApplicationStatus::MenungguSuratPengantar->value,
                ApplicationStatus::SuratPengantarTerbit->value,
                ApplicationStatus::MenungguBalasanPerusahaan->value,
            ],
            self::SEDANG_PKL => [],
            self::SELESAI => [],
            self::TIDAK_BERLANJUT => [
                ApplicationStatus::Rejected->value,
                ApplicationStatus::Withdrawn->value,
                ApplicationStatus::Dibatalkan->value,
                ApplicationStatus::TidakAdaBalasan->value,
            ],
        ];
    }

    public static function label(string $stage): string
    {
        return match ($stage) {
            self::DRAFT_VERIFIKASI => 'Draft & Verifikasi',
            self::MENUNGGU_TTD_WALAS => 'Menunggu TTD Walas',
            self::SURAT_BALASAN => 'Surat & Balasan',
            self::SEDANG_PKL => 'Sedang PKL',
            self::SELESAI => 'Selesai',
            default => 'Tidak berlanjut',
        };
    }

    /**
     * Status values a stage filter narrows to. "Selesai" is a released-grade
     * subset of `sedang_pkl`, so it returns an empty list and is handled in
     * `counts()`.
     *
     * @return list<string>
     */
    public static function statusesFor(string $stage): array
    {
        return self::definitions()[$stage] ?? [];
    }

    /**
     * @param  Builder<Application>  $applications
     * @return array<string, int>
     */
    public function counts(Builder $applications): array
    {
        $counts = [];

        foreach (self::definitions() as $stage => $statuses) {
            if ($stage === self::SEDANG_PKL || $stage === self::SELESAI) {
                continue;
            }

            $counts[$stage] = (clone $applications)->whereIn('status', $statuses)->count();
        }

        $counts[self::SEDANG_PKL] = (clone $applications)
            ->where('status', ApplicationStatus::SedangPkl->value)
            ->whereDoesntHave('finalGrades', fn (Builder $query): Builder => $query
                ->where('is_current', true)
                ->whereNotNull('released_at'))
            ->count();

        $counts[self::SELESAI] = (clone $applications)
            ->where('status', ApplicationStatus::SedangPkl->value)
            ->whereHas('finalGrades', fn (Builder $query): Builder => $query
                ->where('is_current', true)
                ->whereNotNull('released_at'))
            ->count();

        return $counts;
    }
}
