<?php

namespace App\Support;

use DateTimeInterface;
use Illuminate\Support\Carbon;
use Throwable;

class WaktuInspeksi
{
    public const ZONA_WIB = 'Asia/Jakarta';

    public const PESAN_MELEBIHI_WAKTU_INI = 'Waktu inspeksi tidak boleh melebihi tanggal dan waktu saat ini.';

    /**
     * Batas atas nilai datetime-local dalam WIB (presisi menit).
     */
    public static function batasInputWib(): string
    {
        return self::sekarang()->format('Y-m-d\TH:i');
    }

    /**
     * Waktu saat ini dalam zona Asia/Jakarta (WIB).
     */
    public static function sekarang(): Carbon
    {
        return Carbon::now(self::ZONA_WIB);
    }

    /**
     * Tafsirkan input pengguna sebagai WIB tanpa offset, lalu ubah ke timezone
     * aplikasi agar konsisten dengan kolom timestamp di database.
     */
    public static function parseUntukDisimpan(mixed $nilai): ?Carbon
    {
        if ($nilai instanceof DateTimeInterface) {
            return Carbon::instance($nilai)->setTimezone(config('app.timezone'));
        }

        if (! is_string($nilai) || trim($nilai) === '') {
            return null;
        }

        try {
            return Carbon::parse(trim($nilai), self::ZONA_WIB)->setTimezone(config('app.timezone'));
        } catch (Throwable) {
            return null;
        }
    }

    /**
     * Apakah nilai yang diberikan melewati waktu saat ini (dibandingkan sebagai
     * instant absolut, sehingga offset UTC/WIB tetap ditangani benar).
     */
    public static function melebihiSekarang(mixed $nilai): bool
    {
        $waktu = self::parseUntukDisimpan($nilai);

        return $waktu !== null && $waktu->greaterThan(self::sekarang());
    }

    /**
     * Ubah waktu tersimpan (timezone aplikasi) ke tampilan WIB. String mentah
     * dari query builder ditafsirkan dalam timezone aplikasi, bukan WIB.
     */
    public static function untukTampilan(
        DateTimeInterface|string|null $nilai,
        string $format = 'Y-m-d\TH:i',
    ): ?string {
        if ($nilai === null || (is_string($nilai) && trim($nilai) === '')) {
            return null;
        }

        try {
            $waktu = $nilai instanceof DateTimeInterface
                ? Carbon::instance($nilai)
                : Carbon::parse($nilai, config('app.timezone'));
        } catch (Throwable) {
            return null;
        }

        return $waktu->setTimezone(self::ZONA_WIB)->format($format);
    }

    /**
     * Label waktu inspeksi dalam WIB untuk halaman detail/riwayat.
     */
    public static function label(
        DateTimeInterface|string|null $nilai,
        string $format = 'd M Y • H:i',
        string $kosong = 'Tanggal tidak tersedia',
    ): string {
        $tampilan = self::untukTampilan($nilai, $format);

        return $tampilan === null ? $kosong : $tampilan.' WIB';
    }
}
