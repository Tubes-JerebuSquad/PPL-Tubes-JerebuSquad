<?php

namespace App\Enums;

/**
 * Status hasil inspeksi lapangan PBI-12.
 *
 * DRAFT: hasil masih dapat diedit oleh petugas.
 * SUBMITTED: hasil sudah dikirim dan terkunci.
 *
 * Nilai finalisasi alur bisnis masih perlu diselaraskan dengan PBI-11.
 */
enum StatusHasilInspeksi: string
{
    case DRAFT = 'DRAFT';
    case SUBMITTED = 'SUBMITTED';

    public function label(): string
    {
        return match ($this) {
            self::DRAFT => 'Draf',
            self::SUBMITTED => 'Sudah Dikirim',
        };
    }

    /**
     * @return array<string, string>
     */
    public static function pilihan(): array
    {
        return collect(self::cases())
            ->mapWithKeys(fn (self $status) => [$status->value => $status->label()])
            ->all();
    }

    /**
     * Baca nilai mentah dari database dengan normalisasi huruf besar/spasi.
     * Alias 'DRAF' dipertahankan demi kompatibilitas data lama.
     */
    public static function dariNilai(?string $nilai): ?self
    {
        if ($nilai === null) {
            return null;
        }

        $normal = strtoupper(trim($nilai));

        return match ($normal) {
            'DRAF' => self::DRAFT,
            default => self::tryFrom($normal),
        };
    }
}
