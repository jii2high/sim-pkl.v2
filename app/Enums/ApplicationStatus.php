<?php

namespace App\Enums;

enum ApplicationStatus: string
{
    case Draft = 'draft';
    case MenungguVerifikasiKaprog = 'menunggu_verifikasi_kaprog';
    case MenungguTtdWalas = 'menunggu_ttd_walas';
    case MenungguSuratPengantar = 'menunggu_surat_pengantar';
    case SuratPengantarTerbit = 'surat_pengantar_terbit';
    case MenungguBalasanPerusahaan = 'menunggu_balasan_perusahaan';
    case SedangPkl = 'sedang_pkl';
    case DitolakKaprog = 'ditolak_kaprog';
    case DitolakWalas = 'ditolak_walas';
    case Rejected = 'rejected';
    case TidakAdaBalasan = 'tidak_ada_balasan';
    case Dibatalkan = 'dibatalkan';
    case Withdrawn = 'withdrawn';

    /**
     * Statuses that free the student's active-application slot. This list is
     * mirrored literally by the generated column
     * applications.active_academic_year_id and verified by the schema test.
     *
     * @return list<string>
     */
    public static function inactiveValues(): array
    {
        return [
            self::Rejected->value,
            self::Withdrawn->value,
            self::Dibatalkan->value,
            self::TidakAdaBalasan->value,
        ];
    }

    /**
     * Transitions from PRD §5.
     *
     * @return list<self>
     */
    public function allowedTransitions(): array
    {
        return match ($this) {
            self::Draft => [self::MenungguVerifikasiKaprog, self::Dibatalkan],
            self::MenungguVerifikasiKaprog => [self::MenungguTtdWalas, self::DitolakKaprog, self::Dibatalkan],
            self::MenungguTtdWalas => [self::MenungguSuratPengantar, self::DitolakWalas, self::Dibatalkan],
            self::MenungguSuratPengantar => [self::SuratPengantarTerbit, self::Dibatalkan],
            self::SuratPengantarTerbit => [self::MenungguBalasanPerusahaan, self::Dibatalkan],
            self::MenungguBalasanPerusahaan => [
                self::SedangPkl,
                self::Rejected,
                self::TidakAdaBalasan,
                self::Dibatalkan,
            ],
            self::SedangPkl => [self::Withdrawn],
            self::DitolakKaprog, self::DitolakWalas => [self::Draft],
            self::Rejected, self::TidakAdaBalasan, self::Dibatalkan, self::Withdrawn => [],
        };
    }
}
