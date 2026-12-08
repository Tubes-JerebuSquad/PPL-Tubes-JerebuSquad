<?php

namespace App\Support;

use Illuminate\Database\Query\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Filter dan query rekap laporan. Dipakai bersama oleh dashboard Pengawas dan ekspor CSV
 * supaya angka di layar dan isi file selalu berasal dari filter yang sama (FR-17).
 */
class RekapLaporan
{
    /** Status yang dianggap sama (nilai lama dan baru). */
    private const STATUS_ALIAS = [
        'DRAFT' => ['DRAFT', 'DRAF'],
        'PERLU_PERBAIKAN' => ['PERLU_PERBAIKAN', 'DIKEMBALIKAN'],
    ];

    private const STATUS_LABEL = [
        'DRAFT' => 'Draf',
        'DRAF' => 'Draf',
        'MENUNGGU_VERIFIKASI' => 'Menunggu Verifikasi',
        'PERLU_PERBAIKAN' => 'Perlu Perbaikan',
        'DIKEMBALIKAN' => 'Perlu Perbaikan',
        'DIVERIFIKASI' => 'Diverifikasi',
        'DALAM_INSPEKSI' => 'Dalam Inspeksi',
        'DITOLAK' => 'Ditolak',
        'SELESAI' => 'Selesai',
    ];

    private const KATEGORI_DASAR = ['deforestasi', 'kebakaran', 'alih_fungsi_lahan'];

    /**
     * Validasi dan normalisasi filter dari query string.
     *
     * @return array{wilayah_id: ?int, kategori: ?string, status: ?string, dari: ?string, sampai: ?string}
     */
    public static function validasi(Request $request): array
    {
        $data = $request->validate([
            'wilayah_id' => ['nullable', 'integer', 'exists:wilayah,wilayah_id'],
            'kategori' => ['nullable', 'string', 'max:50'],
            'status' => ['nullable', 'string', 'max:40'],
            'dari' => ['nullable', 'date'],
            'sampai' => ['nullable', 'date', 'after_or_equal:dari'],
        ], [
            'wilayah_id.exists' => 'Wilayah yang dipilih tidak ditemukan.',
            'dari.date' => 'Tanggal awal tidak valid.',
            'sampai.date' => 'Tanggal akhir tidak valid.',
            'sampai.after_or_equal' => 'Tanggal akhir tidak boleh sebelum tanggal awal.',
        ]);

        return [
            'wilayah_id' => isset($data['wilayah_id']) ? (int) $data['wilayah_id'] : null,
            'kategori' => $data['kategori'] ?? null,
            'status' => isset($data['status']) ? strtoupper($data['status']) : null,
            'dari' => $data['dari'] ?? null,
            'sampai' => $data['sampai'] ?? null,
        ];
    }

    /**
     * Query dasar laporan dengan filter diterapkan. Tabel yang dipakai: laporan.
     */
    public static function query(array $filter): Builder
    {
        $query = DB::table('laporan');

        if (! empty($filter['wilayah_id'])) {
            $query->whereIn('laporan.wilayah_id', self::wilayahTurunan((int) $filter['wilayah_id']));
        }

        if (! empty($filter['kategori'])) {
            $query->where('laporan.kategori', $filter['kategori']);
        }

        if (! empty($filter['status'])) {
            $query->whereIn(
                DB::raw('UPPER(laporan.status_laporan)'),
                self::STATUS_ALIAS[$filter['status']] ?? [$filter['status']],
            );
        }

        if (! empty($filter['dari'])) {
            $query->whereDate('laporan.dibuat_pada', '>=', $filter['dari']);
        }

        if (! empty($filter['sampai'])) {
            $query->whereDate('laporan.dibuat_pada', '<=', $filter['sampai']);
        }

        return $query;
    }

    /**
     * Wilayah yang dipilih beserta seluruh turunannya (provinsi mencakup kabupaten, dst.).
     *
     * @return array<int, int>
     */
    public static function wilayahTurunan(int $wilayahId): array
    {
        $semua = [$wilayahId];
        $batch = [$wilayahId];

        while ($batch !== []) {
            $anak = DB::table('wilayah')
                ->whereIn('wilayah_induk_id', $batch)
                ->pluck('wilayah_id')
                ->map(fn ($id) => (int) $id)
                ->diff($semua)
                ->values()
                ->all();

            $semua = array_merge($semua, $anak);
            $batch = $anak;
        }

        return $semua;
    }

    /**
     * @return array<string, string> kode status => label
     */
    public static function opsiStatus(): array
    {
        return [
            'MENUNGGU_VERIFIKASI' => 'Menunggu Verifikasi',
            'PERLU_PERBAIKAN' => 'Perlu Perbaikan',
            'DIVERIFIKASI' => 'Diverifikasi',
            'DALAM_INSPEKSI' => 'Dalam Inspeksi',
            'DITOLAK' => 'Ditolak',
            'SELESAI' => 'Selesai',
            'DRAFT' => 'Draf',
        ];
    }

    /**
     * @return array<int, string> kode kategori yang ada (dasar + yang sudah terpakai di data)
     */
    public static function opsiKategori(): array
    {
        $dipakai = DB::table('laporan')->distinct()->orderBy('kategori')->pluck('kategori')->all();

        return array_values(array_unique(array_merge(self::KATEGORI_DASAR, $dipakai)));
    }

    public static function labelStatus(?string $kode): string
    {
        $kode = strtoupper(trim((string) $kode));

        return self::STATUS_LABEL[$kode] ?? ($kode === '' ? 'Terkirim' : ucwords(strtolower(str_replace('_', ' ', $kode))));
    }
}