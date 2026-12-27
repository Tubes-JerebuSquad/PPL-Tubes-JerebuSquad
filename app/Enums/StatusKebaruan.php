<?php

namespace App\Enums;

enum StatusKebaruan: string
{
    case FRESH = 'FRESH';
    case STALE = 'STALE';
    case UNKNOWN = 'UNKNOWN';

    public function label(): string
    {
        return match ($this) {
            self::FRESH => 'Segar / FRESH',
            self::STALE => 'Data Usang / STALE',
            self::UNKNOWN => 'Belum Dikonfirmasi / UNKNOWN',
        };
    }

    public function labelSingkat(): string
    {
        return match ($this) {
            self::FRESH => 'Segar',
            self::STALE => 'Data Usang',
            self::UNKNOWN => 'Belum Dikonfirmasi',
        };
    }

    public function variant(): string
    {
        return match ($this) {
            self::FRESH => 'success',
            self::STALE => 'warning',
            self::UNKNOWN => 'neutral',
        };
    }

    public static function fromString(?string $nilai): self
    {
        $normal = strtoupper(trim((string) $nilai));

        return self::tryFrom($normal) ?? self::UNKNOWN;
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
}
