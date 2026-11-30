<?php

namespace App\Enums;

/**
 * The five 5-TTD approval steps, in signing order (TRD §10.2, PRD §6.7).
 */
enum ApprovalStep: int
{
    case GuruPembimbing = 1;
    case Kaprog = 2;
    case PembimbingIndustri = 3;
    case KepalaIndustri = 4;
    case KepalaSekolah = 5;
}
