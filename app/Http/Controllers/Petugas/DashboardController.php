<?php

namespace App\Http\Controllers\Petugas;

use App\Enums\StatusHasilInspeksi;
use App\Http\Controllers\Controller;
use App\Models\TugasInspeksi;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /**
     * Menampilkan dashboard utama untuk peran Petugas Lapangan.
     */
    public function index(Request $request): View
    {
        $pengguna = $request->user();

        if (! $pengguna || ! $pengguna->isPetugasLapangan()) {
            abort(403, 'Akses khusus Petugas Lapangan.');
        }

        $semuaTugas = TugasInspeksi::query()
            ->where('ditugaskan_kepada', $pengguna->pengguna_id)
            ->with([
                'hasilTerbaru:hasil_id,tugas_inspeksi_id,nomor_versi,status_hasil',
            ])
            ->orderByDesc('ditugaskan_pada')
            ->orderByDesc('tugas_inspeksi_id')
            ->get([
                'tugas_inspeksi_id',
                'ditugaskan_kepada',
                'instruksi',
                'status_tugas',
                'tenggat_waktu',
                'ditugaskan_pada',
            ])
            ->keyBy('tugas_inspeksi_id');

        $totalSuratTugas = $semuaTugas->count();
        $perluDiisi = 0;
        $hasilSudahDikirim = 0;
        $drafTersimpan = 0;

        // Klasifikasikan setiap tugas sekali berdasarkan hasil inspeksi terbaru.
        foreach ($semuaTugas as $tugas) {
            $hasilTerbaru = $tugas->hasilTerbaru;

            if ($hasilTerbaru === null) {
                $perluDiisi++;

                continue;
            }

            $statusHasil = $hasilTerbaru->statusHasilEnum();

            if ($statusHasil === StatusHasilInspeksi::SUBMITTED) {
                $hasilSudahDikirim++;
            } elseif ($statusHasil === StatusHasilInspeksi::DRAFT) {
                $perluDiisi++;
                $drafTersimpan++;
            }
        }

        // Filter tugas yang masih perlu dikerjakan di query database sebelum limit,
        // lalu ambil model yang sudah memiliki relasi hasilTerbaru dari query KPI.
        $idPerluDikerjakan = TugasInspeksi::query()
            ->where('ditugaskan_kepada', $pengguna->pengguna_id)
            ->where(function (Builder $query): void {
                $query->whereDoesntHave('hasilInspeksi')
                    ->orWhereHas(
                        'hasilTerbaru',
                        fn (Builder $query) => $query->where('status_hasil', StatusHasilInspeksi::DRAFT->value),
                    );
            })
            ->orderByDesc('ditugaskan_pada')
            ->orderByDesc('tugas_inspeksi_id')
            ->limit(5)
            ->pluck('tugas_inspeksi_id');

        $daftarTugas = $idPerluDikerjakan
            ->map(fn ($id) => $semuaTugas->get($id))
            ->filter()
            ->values();

        return view('petugas.dashboard', [
            'petugas' => $pengguna,
            'totalSuratTugas' => $totalSuratTugas,
            'perluDiisi' => $perluDiisi,
            'hasilSudahDikirim' => $hasilSudahDikirim,
            'drafTersimpan' => $drafTersimpan,
            'daftarTugas' => $daftarTugas,
        ]);
    }
}
