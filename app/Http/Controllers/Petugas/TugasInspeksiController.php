<?php

namespace App\Http\Controllers\Petugas;

use App\Http\Controllers\Controller;
use App\Models\TugasInspeksi;
use App\Support\PenugasanInspeksi;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class TugasInspeksiController extends Controller
{
    public function index(Request $request): View
    {
        $this->pastikanPetugas($request);

        $tugas = TugasInspeksi::query()
            ->join('laporan', 'laporan.laporan_id', '=', 'tugas_inspeksi.laporan_id')
            ->leftJoin('wilayah', 'wilayah.wilayah_id', '=', 'laporan.wilayah_id')
            ->where('tugas_inspeksi.ditugaskan_kepada', $request->user()->pengguna_id)
            ->select('tugas_inspeksi.*', 'laporan.kode_laporan', 'laporan.kategori', 'wilayah.nama_wilayah')
            ->with('hasilTerbaru')
            ->orderByDesc('tugas_inspeksi.ditugaskan_pada')
            ->orderByDesc('tugas_inspeksi.tugas_inspeksi_id')
            ->paginate(10)
            ->withQueryString();

        return view('petugas.tugas.index', compact('tugas'));
    }

    public function show(Request $request, int $tugas): View
    {
        $this->pastikanPetugas($request);

        $kolomLokasi = DB::getDriverName() === 'pgsql'
            ? [DB::raw('ST_Y(laporan.lokasi) as lat'), DB::raw('ST_X(laporan.lokasi) as lng')]
            : [];

        $data = DB::table('tugas_inspeksi')
            ->join('laporan', 'laporan.laporan_id', '=', 'tugas_inspeksi.laporan_id')
            ->leftJoin('wilayah', 'wilayah.wilayah_id', '=', 'laporan.wilayah_id')
            ->where('tugas_inspeksi.tugas_inspeksi_id', $tugas)
            ->select(array_merge(
                ['tugas_inspeksi.*', 'laporan.kode_laporan', 'laporan.kategori', 'laporan.deskripsi', 'wilayah.nama_wilayah'],
                $kolomLokasi,
            ))
            ->first();

        abort_if(! $data, 404);
        abort_if((int) $data->ditugaskan_kepada !== (int) $request->user()->pengguna_id, 403, 'Tugas ini bukan milik Anda.');

        $hasilTerbaru = DB::table('hasil_inspeksi')
            ->where('tugas_inspeksi_id', $tugas)
            ->orderByDesc('nomor_versi')
            ->orderByDesc('hasil_id')
            ->select('hasil_id', 'nomor_versi', 'status_hasil', 'diinspeksi_pada')
            ->first();

        return view('petugas.tugas.show', [
            'tugas' => $data,
            'hasilTerbaru' => $hasilTerbaru,
        ]);
    }

    public function mulai(Request $request, int $tugas): RedirectResponse
    {
        $this->pastikanPetugas($request);

        abort_if(! DB::table('tugas_inspeksi')->where('tugas_inspeksi_id', $tugas)->exists(), 404);

        PenugasanInspeksi::mulai($tugas, $request->user()->pengguna_id);

        return redirect()->route('petugas.tugas.show', $tugas)->with('status', 'Tugas dimulai. Selamat bertugas!');
    }

    private function pastikanPetugas(Request $request): void
    {
        abort_if(! $request->user()?->isPetugasLapangan(), 403, 'Akses khusus Petugas Lapangan.');
    }
}
