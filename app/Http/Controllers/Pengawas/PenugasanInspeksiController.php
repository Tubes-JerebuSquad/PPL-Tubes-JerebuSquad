<?php

namespace App\Http\Controllers\Pengawas;

use App\Http\Controllers\Controller;
use App\Http\Requests\Pengawas\SimpanPenugasanRequest;
use App\Support\PenugasanInspeksi;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class PenugasanInspeksiController extends Controller
{
    public function index(Request $request): View
    {
        $this->pastikanPengawas($request);

        $laporanSiap = PenugasanInspeksi::laporanSiapDitugaskan()
            ->select('laporan.laporan_id', 'laporan.kode_laporan', 'laporan.kategori', 'laporan.diserahkan_pada', 'wilayah.nama_wilayah')
            ->orderBy('laporan.dibuat_pada')
            ->limit(50)
            ->get();

        $tugas = DB::table('tugas_inspeksi')
            ->join('laporan', 'laporan.laporan_id', '=', 'tugas_inspeksi.laporan_id')
            ->join('pengguna', 'pengguna.pengguna_id', '=', 'tugas_inspeksi.ditugaskan_kepada')
            ->select('tugas_inspeksi.*', 'laporan.kode_laporan', 'pengguna.nama_lengkap as nama_petugas')
            ->orderByDesc('tugas_inspeksi.ditugaskan_pada')
            ->limit(50)
            ->get();

        return view('pengawas.penugasan.index', compact('laporanSiap', 'tugas'));
    }

    public function create(Request $request, int $laporan): View
    {
        $this->pastikanPengawas($request);

        $data = PenugasanInspeksi::laporanSiapDitugaskan()
            ->where('laporan.laporan_id', $laporan)
            ->select('laporan.laporan_id', 'laporan.kode_laporan', 'laporan.kategori', 'laporan.deskripsi', 'wilayah.nama_wilayah')
            ->first();

        abort_if(! $data, 404, 'Laporan tidak tersedia untuk ditugaskan.');

        return view('pengawas.penugasan.create', [
            'laporan' => $data,
            'petugas' => PenugasanInspeksi::daftarPetugas()->orderBy('nama_lengkap')->get(['pengguna_id', 'nama_lengkap']),
        ]);
    }

    public function store(SimpanPenugasanRequest $request, int $laporan): RedirectResponse
    {
        PenugasanInspeksi::buat($laporan, $request->dataPenugasan(), $request->user()->pengguna_id);

        return redirect()->route('pengawas.penugasan.index')->with('status', 'Penugasan inspeksi berhasil dibuat.');
    }

    public function edit(Request $request, int $tugas): View
    {
        $this->pastikanPengawas($request);

        $data = DB::table('tugas_inspeksi')
            ->join('laporan', 'laporan.laporan_id', '=', 'tugas_inspeksi.laporan_id')
            ->where('tugas_inspeksi.tugas_inspeksi_id', $tugas)
            ->select('tugas_inspeksi.*', 'laporan.kode_laporan')
            ->first();

        abort_if(! $data, 404);
        abort_if(! in_array($data->status_tugas, PenugasanInspeksi::STATUS_AKTIF, true), 403, 'Tugas ini sudah tidak aktif.');

        return view('pengawas.penugasan.edit', [
            'tugas' => $data,
            'petugas' => PenugasanInspeksi::daftarPetugas()->orderBy('nama_lengkap')->get(['pengguna_id', 'nama_lengkap']),
        ]);
    }

    public function update(SimpanPenugasanRequest $request, int $tugas): RedirectResponse
    {
        abort_if(! DB::table('tugas_inspeksi')->where('tugas_inspeksi_id', $tugas)->exists(), 404);

        PenugasanInspeksi::ubah($tugas, $request->dataPenugasan(), $request->user()->pengguna_id);

        return redirect()->route('pengawas.penugasan.index')->with('status', 'Penugasan berhasil diperbarui.');
    }

    private function pastikanPengawas(Request $request): void
    {
        abort_if(! $request->user()?->isPengawas(), 403, 'Akses khusus Pengawas.');
    }
}