<?php

namespace App\Enums;

enum StatusPendaftaran: string
{
    case TERDAFTAR = 'TERDAFTAR';
    case DIBATALKAN = 'DIBATALKAN';

    public function label(): string
    {
        return match ($this) {
            self::TERDAFTAR => 'Terdaftar',
            self::DIBATALKAN => 'Dibatalkan',
        };
    }

    public function variant(): string
    {
        return match ($this) {
            self::TERDAFTAR => 'success',
            self::DIBATALKAN => 'neutral',
        };
    }
}