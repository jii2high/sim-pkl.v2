<?php

namespace App\Enums;

/**
 * Student-proposed company review state (BR-101, BR-102).
 */
enum CompanyProposalStatus: string
{
    case Menunggu = 'menunggu';
    case Divalidasi = 'divalidasi';
    case Ditolak = 'ditolak';

    public function label(): string
    {
        return match ($this) {
            self::Menunggu => 'Menunggu verifikasi Hubin',
            self::Divalidasi => 'Divalidasi',
            self::Ditolak => 'Ditolak',
        };
    }

    /**
     * @return list<self>
     */
    public static function finalized(): array
    {
        return [self::Divalidasi, self::Ditolak];
    }
}
