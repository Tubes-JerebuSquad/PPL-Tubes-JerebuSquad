<?php

namespace App\Http\Controllers\Masyarakat;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class DashboardController extends Controller
{
    private const STATUS_DIPROSES = ['MENUNGGU_VERIFIKASI', 'DIVERIFIKASI', 'DALAM_INSPEKSI'];

    private const STATUS_PERLU_PERBAIKAN = ['DIKEMBALIKAN', 'PERLU_PERBAIKAN'];

    private const STATUS_SELESAI = ['SELESAI'];

    /**
     * Menampilkan dashboard utama untuk peran Masyarakat / Warga.
     */
    public function index(Request $request): View
    {
        $pengguna = $request->user();

        if (! $pengguna || ! $pengguna->isMasyarakat()) {
            abort(403, 'Akses khusus Masyarakat.');
        }

        $userId = $pengguna->pengguna_id;

        // Nilai status dibandingkan dalam huruf besar agar data lama/baru tetap terhitung.
        $laporanSaya = fn () => DB::table('laporan')->where('pelapor_id', $userId);
        $hitung = fn (array $status) => $laporanSaya()
            ->whereIn(DB::raw('UPPER(status_laporan)'), $status)
            ->count();

        $riwayatLaporan = $laporanSaya()
            ->select(['laporan_id', 'kode_laporan', 'kategori', 'status_laporan', 'dibuat_pada'])
            ->orderByDesc('dibuat_pada')
            ->orderByDesc('laporan_id')
            ->limit(5)
            ->get();

        return view('masyarakat.dashboard', [
            'warga' => $pengguna,
            'laporanSaya' => $laporanSaya()->count(),
            'laporanDiproses' => $hitung(self::STATUS_DIPROSES),
            'laporanPerluPerbaikan' => $hitung(self::STATUS_PERLU_PERBAIKAN),
            'laporanSelesai' => $hitung(self::STATUS_SELESAI),
            'kegiatanKonservasi' => Schema::hasTable('kegiatan_konservasi')
                ? DB::table('kegiatan_konservasi')->count()
                : 0,
            'riwayatLaporan' => $riwayatLaporan,
        ]);
    }
}