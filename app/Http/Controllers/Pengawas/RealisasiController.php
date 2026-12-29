<?php

namespace App\Http\Controllers\Pengawas;

use App\Enums\StatusKegiatan;
use App\Http\Controllers\Controller;
use App\Http\Requests\Pengawas\RealisasiRequest;
use App\Models\KegiatanKonservasi;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;

class RealisasiController extends Controller
{
    public function store(RealisasiRequest $request, KegiatanKonservasi $kegiatan): RedirectResponse
    {
        DB::transaction(function () use ($request, $kegiatan): void {
            // Kunci baris kegiatan agar nomor versi tidak kembar.
            $terkunci = KegiatanKonservasi::lockForUpdate()->findOrFail($kegiatan->getKey());

            abort_unless(
                in_array($terkunci->status_kegiatan, [StatusKegiatan::DITERBITKAN, StatusKegiatan::BERLANGSUNG], true),
                403,
                'Realisasi tidak dapat dicatat untuk kegiatan ini.'
            );

            $terkunci->hasilKegiatan()->create($request->validated() + [
                'direkam_oleh' => $request->user()->getKey(),
                'nomor_versi' => (int) $terkunci->hasilKegiatan()->max('nomor_versi') + 1,
            ]);

            $terkunci->update(['status_kegiatan' => StatusKegiatan::BERLANGSUNG->value]);
        });

        return redirect()
            ->route('pengawas.kegiatan.show', $kegiatan)
            ->with('status', 'Realisasi berhasil dicatat.');
    }

    public function selesai(KegiatanKonservasi $kegiatan): RedirectResponse
    {
        DB::transaction(function () use ($kegiatan): void {
            $terkunci = KegiatanKonservasi::lockForUpdate()->findOrFail($kegiatan->getKey());

            abort_unless(
                $terkunci->status_kegiatan === StatusKegiatan::BERLANGSUNG,
                403,
                'Hanya kegiatan yang sedang berlangsung yang dapat ditandai selesai.'
            );

            abort_if(
                ! $terkunci->hasilKegiatan()->exists(),
                422,
                'Catat minimal satu realisasi sebelum menandai kegiatan selesai.'
            );

            $terkunci->update(['status_kegiatan' => StatusKegiatan::SELESAI->value]);
        });

        return redirect()
            ->route('pengawas.kegiatan.show', $kegiatan)
            ->with('status', 'Kegiatan ditandai selesai.');
    }
}