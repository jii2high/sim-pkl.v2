<?php

namespace App\Enums;

/**
 * When a PRD 8 notification is sent. `Immediate` events are dispatched from
 * their Action; the scheduled ones belong to the daily scheduler (TRD 13.3).
 */
enum NotificationTiming: string
{
    case Immediate = 'segera';
    case DailyPassive = 'harian_pasif';
    case EveryThreeBusinessDays = 'tiap_3_hari_kerja';
    case Daily = 'harian';
    case WindowStart = 'saat_jendela_mulai';
    case Released = 'saat_dirilis';

    public function label(): string
    {
        return match ($this) {
            self::Immediate => 'Segera',
            self::DailyPassive => 'Harian, pasif',
            self::EveryThreeBusinessDays => 'Tiap 3 hari kerja',
            self::Daily => 'Harian',
            self::WindowStart => 'Saat jendela mulai',
            self::Released => 'Saat dirilis',
        };
    }
}
