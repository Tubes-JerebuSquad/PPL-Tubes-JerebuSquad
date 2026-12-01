<?php

namespace App\Http\Controllers\Masyarakat;

use App\Enums\StatusKegiatan;
use App\Enums\StatusPendaftaran;
use App\Http\Controllers\Controller;
use App\Models\KegiatanKonservasi;
use App\Models\Partisipasi;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class KegiatanController extends Controller
{
    public function index(Request $request): View
    {
        $daftar = KegiatanKonservasi::terbuka()
            ->with('kawasan')
            ->withCount(['partisipasi as peserta_terdaftar_count' => fn ($query) => $query->terdaftar()])
            ->orderBy('tanggal_mulai')
            ->paginate(12);

        $sudahDaftar = Partisipasi::terdaftar()
            ->where('pengguna_id', $request->user()->getKey())
            ->pluck('kegiatan_id')
            ->all();

        return view('masyarakat.kegiatan.index', [
            'daftar' => $daftar,
            'sudahDaftar' => $sudahDaftar,
        ]);
    }

    public function show(Request $request, KegiatanKonservasi $kegiatan): View
    {
        abort_if($kegiatan->status_kegiatan === StatusKegiatan::DRAF, 404);

        $kegiatan->load('kawasan')->loadCount([
            'partisipasi as peserta_terdaftar_count' => fn ($query) => $query->terdaftar(),
        ]);

        $partisipasi = Partisipasi::where('kegiatan_id', $kegiatan->getKey())
            ->where('pengguna_id', $request->user()->getKey())
            ->first();

        return view('masyarakat.kegiatan.show', [
            'kegiatan' => $kegiatan,
            'partisipasi' => $partisipasi,
        ]);
    }

    public function daftar(Request $request, KegiatanKonservasi $kegiatan): RedirectResponse
    {
        $penggunaId = $request->user()->getKey();

        $galat = DB::transaction(function () use ($kegiatan, $penggunaId) {
            $terkunci = KegiatanKonservasi::whereKey($kegiatan->getKey())->lockForUpdate()->firstOrFail();

            $ada = Partisipasi::where('kegiatan_id', $terkunci->getKey())
                ->where('pengguna_id', $penggunaId)
                ->first();

            if ($ada?->status_pendaftaran === StatusPendaftaran::TERDAFTAR) {
                return 'Anda sudah terdaftar pada kegiatan ini.';
            }

            if ($terkunci->status_kegiatan !== StatusKegiatan::DITERBITKAN || $terkunci->tanggal_selesai->isBefore(today())) {
                return 'Kegiatan ini tidak menerima pendaftaran.';
            }

            if ($terkunci->penuh()) {
                return 'Kuota kegiatan sudah penuh.';
            }

            Partisipasi::updateOrCreate(
                ['kegiatan_id' => $terkunci->getKey(), 'pengguna_id' => $penggunaId],
                ['status_pendaftaran' => StatusPendaftaran::TERDAFTAR->value],
            );

            return null;
        });

        if ($galat !== null) {
            return back()->withErrors(['pendaftaran' => $galat]);
        }

        return back()->with('status', 'Pendaftaran berhasil. Anda terdaftar pada kegiatan ini.');
    }

    public function batal(Request $request, KegiatanKonservasi $kegiatan): RedirectResponse
    {
        abort_unless(
            in_array($kegiatan->status_kegiatan, [StatusKegiatan::DITERBITKAN, StatusKegiatan::BERLANGSUNG], true),
            403,
            'Pendaftaran pada kegiatan ini tidak dapat dibatalkan lagi.'
        );

        $partisipasi = Partisipasi::terdaftar()
            ->where('kegiatan_id', $kegiatan->getKey())
            ->where('pengguna_id', $request->user()->getKey())
            ->firstOrFail();

        $partisipasi->update(['status_pendaftaran' => StatusPendaftaran::DIBATALKAN->value]);

        return back()->with('status', 'Pendaftaran berhasil dibatalkan.');
    }

    public function saya(Request $request): View
    {
        $daftar = Partisipasi::with('kegiatan.kawasan')
            ->where('pengguna_id', $request->user()->getKey())
            ->orderByDesc('terdaftar_pada')
            ->paginate(15);

        return view('masyarakat.kegiatan.saya', ['daftar' => $daftar]);
    }
}