<?php

namespace App\Enums;

enum LetterType: string
{
    case Pengantar = 'pengantar';
    case TugasPembimbing = 'tugas_pembimbing';
    case TugasVisitasi = 'tugas_visitasi';
    case Keterangan = 'keterangan';
}
