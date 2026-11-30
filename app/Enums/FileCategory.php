<?php

namespace App\Enums;

enum FileCategory: string
{
    case Surat = 'surat';
    case SuratBalasan = 'surat_balasan';
    case TtdKepsek = 'ttd_kepsek';
    case DokumentasiVisitasi = 'dokumentasi_visitasi';
    case Bimbingan = 'bimbingan';
    case UmpanBalik = 'umpan_balik';
    case Laporan = 'laporan';
    case LembarPengesahan = 'lembar_pengesahan';
    case BuktiTtdBasah = 'bukti_ttd_basah';
    case Impor = 'impor';
}
