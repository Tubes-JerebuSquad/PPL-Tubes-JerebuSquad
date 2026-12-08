<?php

namespace App\Http\Controllers\Pengawas;

use App\Http\Controllers\Controller;
use App\Support\RekapLaporan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /**
     * Menampilkan dashboard utama untuk peran Pengawas.
     * Angka rekap mengikuti filter (wilayah, periode, kategori, status).
     */
    public function index(Request $request): View
    {
        $pengguna = $request->user();

        if (! $pengguna || ! $pengguna->isPengawas()) {
            abort(403, 'Akses khusus Pengawas.');
        }

        $filter = RekapLaporan::validasi($request);

        // Nilai status dibandingkan dalam huruf besar agar data lama/baru tetap terhitung.
        $ringkasanStatus = RekapLaporan::query($filter)
            ->selectRaw('UPPER(laporan.status_laporan) as status, COUNT(*) as total')
            ->groupByRaw('UPPER(laporan.status_laporan)')
            ->orderByDesc('total')
            ->pluck('total', 'status');

        $ringkasanKategori = RekapLaporan::query($filter)
            ->selectRaw('laporan.kategori as kategori, COUNT(*) as total')
            ->groupBy('laporan.kategori')
            ->orderByDesc('total')
            ->pluck('total', 'kategori');

        $laporanTerbaru = RekapLaporan::query($filter)
            ->leftJoin('pengguna', 'pengguna.pengguna_id', '=', 'laporan.pelapor_id')
            ->leftJoin('wilayah', 'wilayah.wilayah_id', '=', 'laporan.wilayah_id')
            ->select([
                'laporan.laporan_id',
                'laporan.kode_laporan',
                'laporan.kategori',
                'laporan.status_laporan',
                'laporan.dibuat_pada',
                'pengguna.nama_lengkap as nama_pelapor',
                'wilayah.nama_wilayah',
            ])
            ->orderByDesc('laporan.dibuat_pada')
            ->orderByDesc('laporan.laporan_id')
            ->limit(5)
            ->get();

        return view('pengawas.dashboard', [
            'pengawas' => $pengguna,
            'filter' => $filter,
            'opsiWilayah' => DB::table('wilayah')->where('is_aktif', true)->orderBy('nama_wilayah')->get(['wilayah_id', 'nama_wilayah']),
            'opsiKategori' => RekapLaporan::opsiKategori(),
            'opsiStatus' => RekapLaporan::opsiStatus(),
            'totalLaporan' => (int) $ringkasanStatus->sum(),
            'laporanPerluVerifikasi' => (int) ($ringkasanStatus['MENUNGGU_VERIFIKASI'] ?? 0),
            'tugasInspeksi' => Schema::hasTable('tugas_inspeksi') ? DB::table('tugas_inspeksi')->count() : 0,
            'titikPanas' => Schema::hasTable('titik_panas') ? DB::table('titik_panas')->count() : 0,
            'ringkasanStatus' => $ringkasanStatus,
            'ringkasanKategori' => $ringkasanKategori,
            'laporanTerbaru' => $laporanTerbaru,
        ]);
    }
}