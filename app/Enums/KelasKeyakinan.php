<?php

namespace App\Enums;

/**
 * Klasifikasi kepastian hasil inspeksi lapangan.
 *
 * CONFIRMED merupakan hasil verifikasi sesuai prosedur inspeksi,
 * bukan kesimpulan otomatis dari titik panas maupun laporan awal.
 */
enum KelasKeyakinan: string
{
    case UNCERTAIN = 'UNCERTAIN';
    case STRONG_INDICATION = 'STRONG_INDICATION';
    case CONFIRMED = 'CONFIRMED';
    case NOT_PROVEN = 'NOT_PROVEN';

    public static function dariNilai(?string $nilai): ?self
    {
        if ($nilai === null) {
            return null;
        }

        return self::tryFrom(strtoupper(trim($nilai)));
    }

    public function label(): string
    {
        return match ($this) {
            self::UNCERTAIN => 'Belum Pasti',
            self::STRONG_INDICATION => 'Indikasi Kuat',
            self::CONFIRMED => 'Terkonfirmasi',
            self::NOT_PROVEN => 'Tidak Terbukti',
        };
    }

    /**
     * @return array<string, string>
     */
    public static function pilihan(): array
    {
        return collect(self::cases())
            ->mapWithKeys(fn (self $kelas) => [$kelas->value => $kelas->label()])
            ->all();
    }
}
