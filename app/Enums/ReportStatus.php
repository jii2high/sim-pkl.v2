<?php

namespace App\Enums;

enum ReportStatus: string
{
    case MenungguBagianAkhir = 'menunggu_bagian_akhir';
    case MenungguUnggah = 'menunggu_unggah';
    case DalamPengesahan = 'dalam_pengesahan';
    case MenungguRevisi = 'menunggu_revisi';
    case Legit = 'legit';
}
