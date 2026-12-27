<?php

namespace App\Support;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Logika penugasan inspeksi (PBI-11 / FR-11).
 * Semua perubahan dicatat di peristiwa_laporan agar ada jejak audit.
 */
class PenugasanInspeksi
{
    public const STATUS_LAPORAN_SIAP = 'DIVERIFIKASI';

    public const STATUS_LAPORAN_SETELAH_DITUGASKAN = 'DALAM_INSPEKSI';

    public const STATUS_AKTIF = ['ASSIGNED', 'IN_PROGRESS'];

    public const PRIORITAS = [
        'RENDAH' => 'Rendah',
        'SEDANG' => 'Sedang',
        'TINGGI' => 'Tinggi',
        'MENDESAK' => 'Mendesak',
    ];

    public static function labelStatus(?string $status): string
    {
        return match (strtoupper((string) $status)) {
            'ASSIGNED' => 'Ditugaskan',
            'IN_PROGRESS' => 'Sedang Berjalan',
            'COMPLETED' => 'Selesai',
            'CANCELLED' => 'Dibatalkan',
            default => (string) $status,
        };
    }

    public static function varianStatus(?string $status): string
    {
        return match (strtoupper((string) $status)) {
            'ASSIGNED' => 'info',
            'IN_PROGRESS' => 'warning',
            'COMPLETED' => 'success',
            'CANCELLED' => 'danger',
            default => 'neutral',
        };
    }

    public static function varianPrioritas(?string $prioritas): string
    {
        return match (strtoupper((string) $prioritas)) {
            'MENDESAK' => 'danger',
            'TINGGI' => 'warning',
            'SEDANG' => 'info',
            default => 'neutral',
        };
    }

    /**
     * Petugas Lapangan aktif yang boleh diberi tugas.
     */
    public static function daftarPetugas(): Builder
    {
        return DB::table('pengguna')
            ->whereIn('peran_id', DB::table('peran')->where('nama_peran', 'Petugas Lapangan')->select('peran_id'))
            ->where('status_akun', 'ACTIVE');
    }

    /**
     * Laporan yang sudah diverifikasi dan belum punya tugas aktif.
     */
    public static function laporanSiapDitugaskan(): Builder
    {
        return DB::table('laporan')
            ->leftJoin('wilayah', 'wilayah.wilayah_id', '=', 'laporan.wilayah_id')
            ->whereRaw('UPPER(laporan.status_laporan) = ?', [self::STATUS_LAPORAN_SIAP])
            ->whereNotExists(function ($q) {
                $q->select(DB::raw(1))
                    ->from('tugas_inspeksi')
                    ->whereColumn('tugas_inspeksi.laporan_id', 'laporan.laporan_id')
                    ->whereIn('tugas_inspeksi.status_tugas', self::STATUS_AKTIF);
            });
    }

    /**
     * @param  array{ditugaskan_kepada:int, prioritas:string, tenggat_waktu:?string, instruksi:?string, jenis_tindak_lanjut:?string}  $data
     */
    public static function buat(int $laporanId, array $data, int $aktorId): int
    {
        return DB::transaction(function () use ($laporanId, $data, $aktorId) {
            $laporan = DB::table('laporan')->where('laporan_id', $laporanId)->lockForUpdate()->first();

            if (! $laporan) {
                throw ValidationException::withMessages(['laporan' => 'Laporan tidak ditemukan.']);
            }

            if (strtoupper((string) $laporan->status_laporan) !== self::STATUS_LAPORAN_SIAP) {
                throw ValidationException::withMessages(['laporan' => 'Hanya laporan berstatus Diverifikasi yang bisa ditugaskan.']);
            }

            $sudahAktif = DB::table('tugas_inspeksi')
                ->where('laporan_id', $laporanId)
                ->whereIn('status_tugas', self::STATUS_AKTIF)
                ->exists();

            if ($sudahAktif) {
                throw ValidationException::withMessages(['laporan' => 'Laporan ini sudah punya tugas inspeksi yang aktif.']);
            }

            $tugasId = DB::table('tugas_inspeksi')->insertGetId([
                'laporan_id' => $laporanId,
                'ditugaskan_kepada' => $data['ditugaskan_kepada'],
                'ditugaskan_oleh' => $aktorId,
                'prioritas' => $data['prioritas'],
                'tenggat_waktu' => $data['tenggat_waktu'] ?? null,
                'instruksi' => $data['instruksi'] ?? null,
                'jenis_tindak_lanjut' => $data['jenis_tindak_lanjut'] ?? null,
                'status_tugas' => 'ASSIGNED',
                'ditugaskan_pada' => now(),
            ], 'tugas_inspeksi_id');

            DB::table('laporan')->where('laporan_id', $laporanId)->update([
                'status_laporan' => self::STATUS_LAPORAN_SETELAH_DITUGASKAN,
                'diperbarui_pada' => now(),
            ]);

            self::catat(
                $laporanId,
                'PENUGASAN_DIBUAT',
                $aktorId,
                'Tugas #'.$tugasId.' dibuat untuk pengguna #'.$data['ditugaskan_kepada'].' (prioritas '.$data['prioritas'].').',
                $laporan->status_laporan,
                self::STATUS_LAPORAN_SETELAH_DITUGASKAN,
            );

            return $tugasId;
        });
    }

    /**
     * @param  array{ditugaskan_kepada:int, prioritas:string, tenggat_waktu:?string, instruksi:?string, jenis_tindak_lanjut:?string}  $data
     */
    public static function ubah(int $tugasId, array $data, int $aktorId): void
    {
        DB::transaction(function () use ($tugasId, $data, $aktorId) {
            $tugas = DB::table('tugas_inspeksi')->where('tugas_inspeksi_id', $tugasId)->lockForUpdate()->first();

            if (! $tugas || ! in_array($tugas->status_tugas, self::STATUS_AKTIF, true)) {
                throw ValidationException::withMessages(['tugas' => 'Hanya tugas yang masih aktif yang bisa diubah.']);
            }

            $perubahan = [];
            foreach (['ditugaskan_kepada', 'prioritas', 'tenggat_waktu', 'instruksi', 'jenis_tindak_lanjut'] as $kolom) {
                $baru = $data[$kolom] ?? null;
                if ((string) $tugas->{$kolom} !== (string) $baru) {
                    $perubahan[] = $kolom;
                }
            }

            if ($perubahan === []) {
                return;
            }

            DB::table('tugas_inspeksi')->where('tugas_inspeksi_id', $tugasId)->update([
                'ditugaskan_kepada' => $data['ditugaskan_kepada'],
                'prioritas' => $data['prioritas'],
                'tenggat_waktu' => $data['tenggat_waktu'] ?? null,
                'instruksi' => $data['instruksi'] ?? null,
                'jenis_tindak_lanjut' => $data['jenis_tindak_lanjut'] ?? null,
            ]);

            self::catat(
                (int) $tugas->laporan_id,
                'PENUGASAN_DIUBAH',
                $aktorId,
                'Tugas #'.$tugasId.' diubah: '.implode(', ', $perubahan).'.',
            );
        });
    }

    /**
     * Petugas yang ditugaskan memulai tugasnya (ASSIGNED -> IN_PROGRESS).
     */
    public static function mulai(int $tugasId, int $petugasId): void
    {
        DB::transaction(function () use ($tugasId, $petugasId) {
            $tugas = DB::table('tugas_inspeksi')->where('tugas_inspeksi_id', $tugasId)->lockForUpdate()->first();

            if (! $tugas || (int) $tugas->ditugaskan_kepada !== $petugasId) {
                abort(403, 'Tugas ini bukan milik Anda.');
            }

            if ($tugas->status_tugas !== 'ASSIGNED') {
                throw ValidationException::withMessages(['tugas' => 'Tugas ini tidak bisa dimulai lagi.']);
            }

            DB::table('tugas_inspeksi')->where('tugas_inspeksi_id', $tugasId)->update(['status_tugas' => 'IN_PROGRESS']);

            self::catat((int) $tugas->laporan_id, 'INSPEKSI_DIMULAI', $petugasId, 'Tugas #'.$tugasId.' mulai dikerjakan.');
        });
    }

    private static function catat(int $laporanId, string $jenis, int $aktorId, string $catatan, ?string $lama = null, ?string $baru = null): void
    {
        DB::table('peristiwa_laporan')->insert([
            'laporan_id' => $laporanId,
            'jenis_peristiwa' => $jenis,
            'catatan_peristiwa' => $catatan,
            'terjadi_pada' => now(),
            'aktor_id' => $aktorId,
            'status_lama' => $lama,
            'status_baru' => $baru,
        ]);
    }
}