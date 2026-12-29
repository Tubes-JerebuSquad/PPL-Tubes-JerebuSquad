<?php

namespace App\Http\Controllers\Publik;

use App\Http\Controllers\Controller;
use App\Models\Kawasan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

/**
 * Direktori dan detail kawasan hijau publik (Mode Tamu — FR-03, FR-05).
 * Hanya menampilkan kawasan berstatus aktif beserta metadata publik sumber data.
 */
class KawasanController extends Controller
{
    public function index(Request $request): View
    {
        $filter = $request->validate([
            'cari' => ['nullable', 'string', 'max:100'],
            'wilayah_id' => ['nullable', 'integer', 'exists:wilayah,wilayah_id'],
            'jenis_kawasan' => ['nullable', 'string', 'max:100'],
        ], [
            'wilayah_id.exists' => 'Wilayah yang dipilih tidak ditemukan.',
        ]);

        $cari = $filter['cari'] ?? null;
        $wilayahId = isset($filter['wilayah_id']) ? (int) $filter['wilayah_id'] : null;
        $jenis = $filter['jenis_kawasan'] ?? null;

        $daftarKawasan = Kawasan::query()
            ->aktif()
            ->with(['wilayah', 'sumber'])
            ->cari($cari)
            ->berwilayah($wilayahId)
            ->berjenis($jenis)
            ->orderBy('nama_kawasan')
            ->paginate(12)
            ->withQueryString();

        $opsiWilayah = DB::table('wilayah')
            ->where('is_aktif', true)
            ->orderBy('nama_wilayah')
            ->get(['wilayah_id', 'nama_wilayah']);

        $opsiJenis = Kawasan::query()
            ->aktif()
            ->whereNotNull('jenis_kawasan')
            ->where('jenis_kawasan', '<>', '')
            ->distinct()
            ->orderBy('jenis_kawasan')
            ->pluck('jenis_kawasan');

        return view('publik.kawasan.index', [
            'daftarKawasan' => $daftarKawasan,
            'opsiWilayah' => $opsiWilayah,
            'opsiJenis' => $opsiJenis,
            'filter' => [
                'cari' => $cari,
                'wilayah_id' => $wilayahId,
                'jenis_kawasan' => $jenis,
            ],
        ]);
    }

    public function show(Kawasan $kawasan): View
    {
        // Kawasan nonaktif tidak boleh diakses oleh pengguna tamu/publik.
        abort_unless($kawasan->is_aktif, 404);

        $kawasan->load(['wilayah', 'sumber']);

        $batasTerbaru = null;
        if (Schema::hasTable('batas_kawasan')) {
            if (DB::getDriverName() === 'pgsql') {
                $batasTerbaru = DB::selectOne(
                    "SELECT
                        nomor_versi,
                        kode_crs,
                        status_validasi,
                        ROUND((ST_Area(data_geometri::geography) / 10000.0)::numeric, 2) AS luas_hektar,
                        ROUND(ST_XMin(data_geometri)::numeric, 5) AS min_lon,
                        ROUND(ST_XMax(data_geometri)::numeric, 5) AS max_lon,
                        ROUND(ST_YMin(data_geometri)::numeric, 5) AS min_lat,
                        ROUND(ST_YMax(data_geometri)::numeric, 5) AS max_lat,
                        dibuat_pada
                     FROM batas_kawasan
                     WHERE kawasan_id = ? AND UPPER(status_validasi) = 'VALID'
                     ORDER BY nomor_versi DESC
                     LIMIT 1",
                    [$kawasan->kawasan_id]
                );
            } else {
                $batasTerbaru = DB::table('batas_kawasan')
                    ->where('kawasan_id', $kawasan->kawasan_id)
                    ->orderByDesc('nomor_versi')
                    ->first(['nomor_versi', 'kode_crs', 'status_validasi', 'dibuat_pada']);
            }
        }

        $kegiatanTerbuka = Schema::hasTable('kegiatan_konservasi')
            ? DB::table('kegiatan_konservasi')
                ->where('kawasan_id', $kawasan->kawasan_id)
                ->where('status_kegiatan', 'DITERBITKAN')
                ->whereDate('tanggal_selesai', '>=', today())
                ->orderBy('tanggal_mulai')
                ->limit(5)
                ->get(['kegiatan_id', 'nama_kegiatan', 'jenis_kegiatan', 'tanggal_mulai', 'tanggal_selesai'])
            : collect();

        return view('publik.kawasan.show', [
            'kawasan' => $kawasan,
            'batasTerbaru' => $batasTerbaru,
            'kegiatanTerbuka' => $kegiatanTerbuka,
        ]);
    }
}
