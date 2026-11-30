<?php

namespace App\Enums;

/**
 * Who a PRD 8 event addresses. Actions resolve these names to users relative
 * to the subject; config/notifications.php uses the same names as keys, and
 * the matrix test compares the labels with the PRD table.
 */
enum NotificationAudience: string
{
    case Self = 'self';
    case Student = 'student';
    case Homeroom = 'homeroom';
    case Supervisor = 'supervisor';
    case MajorHead = 'major_head';
    case Principal = 'principal';
    case Hubin = 'hubin';
    case Examiner = 'examiner';
    case ExternalSigner = 'external_signer';

    public function label(): string
    {
        return match ($this) {
            self::Self => 'Pengguna',
            self::Student => 'Siswa',
            self::Homeroom => 'Walas kelas',
            self::Supervisor => 'Guru',
            self::MajorHead => 'Kaprog jurusan',
            self::Principal => 'Kepsek',
            self::Hubin => 'Hubin',
            self::Examiner => 'Penguji',
            self::ExternalSigner => 'Pembimbing / Kepala Industri',
        };
    }
}
