<?php

namespace App\Enums;

enum Role: string
{
    case Siswa = 'siswa';
    case WaliKelas = 'wali_kelas';
    case GuruPembimbing = 'guru_pembimbing';
    case Kaprog = 'kaprog';
    case Hubin = 'hubin';
    case KepalaSekolah = 'kepala_sekolah';
}
