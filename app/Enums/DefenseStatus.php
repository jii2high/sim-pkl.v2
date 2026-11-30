<?php

namespace App\Enums;

enum DefenseStatus: string
{
    case Scheduled = 'scheduled';
    case Completed = 'completed';
    case Absent = 'absent';
    case Cancelled = 'cancelled';
}
