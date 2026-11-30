<?php

namespace App\Enums;

enum LetterStatus: string
{
    case Berlaku = 'berlaku';
    case Digantikan = 'digantikan';
    case Dicabut = 'dicabut';
}
