<?php

namespace App\Http\Controllers\Inspeksi;

use App\Enums\KelasKeyakinan;
use App\Http\Controllers\Controller;
use App\Models\HasilInspeksi;
use App\Models\Laporan;
use App\Models\Pengguna;
use App\Models\TugasInspeksi;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class TugasInspeksiController extends Controller
{
    /**
     * Daftar tugas yang boleh dibaca pengguna.
     *
     * Query sudah dibatasi berdasarkan peran, bukan mengambil seluruh tugas
     * lalu menyembunyikannya di lapisan tampilan.
     */
    public function index(Request $request): JsonResponse
    {
        $pengguna = $this->penggunaPembaca($request);

        $daftar = TugasInspeksi::query()
            ->with([
                'laporan:laporan_id,kode_laporan,kategori,status_laporan',
                'petugas:pengguna_id,nama_lengkap',
                'hasilTerbaru:hasil_id,tugas_inspeksi_id,nomor_versi,status_hasil,diinspeksi_pada',
            ])
            ->when(
                $pengguna->isPetugasLapangan(),
                fn (Builder $query) => $query->where('ditugaskan_kepada', $pengguna->pengguna_id),
            )
            ->orderByDesc('ditugaskan_pada')
            ->orderByDesc('tugas_inspeksi_id')
            ->paginate(15)
            ->withQueryString();

        // Lapisan pengaman tambahan agar setiap baris tetap lolos policy.
        $daftar->getCollection()->each(
            fn (TugasInspeksi $tugas) => Gate::authorize('view', $tugas),
        );

        return response()->json([
            'data' => $daftar->getCollection()
                ->map(fn (TugasInspeksi $tugas) => $this->ringkasTugas($tugas))
                ->values(),
            'meta' => [
                'current_page' => $daftar->currentPage(),
                'per_page' => $daftar->perPage(),
                'total' => $daftar->total(),
                'last_page' => $daftar->lastPage(),
            ],
        ]);
    }

    /**
     * Detail tugas inspeksi beserta ringkasan hasil terbaru.
     */
    public function show(TugasInspeksi $tugas): JsonResponse
    {
        Gate::authorize('view', $tugas);

        $tugas->load(['laporan', 'petugas', 'pemberiTugas', 'hasilTerbaru']);

        return response()->json([
            'data' => array_merge($this->ringkasTugas($tugas), [
                'instruksi' => $tugas->instruksi,
                'laporan' => $this->detailLaporan($tugas->laporan),
                'pemberi_tugas' => $this->ringkasPengguna($tugas->pemberiTugas),
                'hasil_terbaru' => $tugas->hasilTerbaru instanceof HasilInspeksi
                    ? $this->ringkasHasil($tugas->hasilTerbaru)
                    : null,
            ]),
        ]);
    }

    /**
     * Riwayat seluruh versi hasil inspeksi pada satu tugas.
     *
     * Metadata berkas privat tidak ikut dikirim; hanya jumlah foto.
     */
    public function hasil(TugasInspeksi $tugas): JsonResponse
    {
        Gate::authorize('view', $tugas);

        $daftar = $tugas->hasilInspeksi()
            ->with(['petugas:pengguna_id,nama_lengkap'])
            ->withCount(['berkasMedia as jumlah_foto'])
            ->get();

        return response()->json([
            'tugas_inspeksi_id' => $tugas->tugas_inspeksi_id,
            'data' => $daftar
                ->map(fn (HasilInspeksi $hasil) => $this->detailHasil($hasil))
                ->values(),
        ]);
    }

    /**
     * Hanya Petugas Lapangan aktif atau Pengawas aktif yang boleh membaca.
     */
    private function penggunaPembaca(Request $request): Pengguna
    {
        $pengguna = $request->user();

        abort_unless(
            $pengguna instanceof Pengguna
            && $pengguna->isAktif()
            && ($pengguna->isPetugasLapangan() || $pengguna->isPengawas()),
            403,
            'Akses ditolak.',
        );

        return $pengguna;
    }

    /**
     * @return array<string, mixed>
     */
    private function ringkasTugas(TugasInspeksi $tugas): array
    {
        return [
            'tugas_inspeksi_id' => $tugas->tugas_inspeksi_id,
            'status_tugas' => $tugas->status_tugas,
            'prioritas' => $tugas->prioritas,
            'jenis_tindak_lanjut' => $tugas->jenis_tindak_lanjut,
            'tenggat_waktu' => $tugas->tenggat_waktu?->toIso8601String(),
            'ditugaskan_pada' => $tugas->ditugaskan_pada?->toIso8601String(),
            'diselesaikan_pada' => $tugas->diselesaikan_pada?->toIso8601String(),
            'petugas' => $this->ringkasPengguna($tugas->petugas),
            'laporan' => $this->ringkasLaporan($tugas->laporan),
            'hasil_terbaru' => $tugas->hasilTerbaru instanceof HasilInspeksi
                ? $this->ringkasHasil($tugas->hasilTerbaru)
                : null,
        ];
    }

    /**
     * @return array<string, mixed>|null
     */
    private function ringkasLaporan(?Laporan $laporan): ?array
    {
        if (! $laporan instanceof Laporan) {
            return null;
        }

        return [
            'laporan_id' => $laporan->laporan_id,
            'kode_laporan' => $laporan->kode_laporan,
            'kategori' => $laporan->kategori,
            'status_laporan' => $laporan->status_laporan,
        ];
    }

    /**
     * @return array<string, mixed>|null
     */
    private function detailLaporan(?Laporan $laporan): ?array
    {
        if (! $laporan instanceof Laporan) {
            return null;
        }

        return array_merge($this->ringkasLaporan($laporan), [
            'deskripsi' => $laporan->deskripsi,
            'insiden_pada' => $laporan->insiden_pada?->toIso8601String(),
            'wilayah_id' => $laporan->wilayah_id,
            'kawasan_id' => $laporan->kawasan_id,
        ]);
    }

    /**
     * @return array<string, mixed>|null
     */
    private function ringkasPengguna(?Pengguna $pengguna): ?array
    {
        if (! $pengguna instanceof Pengguna) {
            return null;
        }

        return [
            'pengguna_id' => $pengguna->pengguna_id,
            'nama_lengkap' => $pengguna->nama_lengkap,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function ringkasHasil(HasilInspeksi $hasil): array
    {
        return [
            'hasil_id' => $hasil->hasil_id,
            'nomor_versi' => $hasil->nomor_versi,
            'status_hasil' => $hasil->status_hasil,
            'status_label' => $hasil->labelStatusHasil(),
            'diinspeksi_pada' => $hasil->diinspeksi_pada?->toIso8601String(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function detailHasil(HasilInspeksi $hasil): array
    {
        $kelasMentah = $hasil->getRawOriginal('kelas_keyakinan');
        $kelas = is_string($kelasMentah) ? KelasKeyakinan::dariNilai($kelasMentah) : null;
        $koordinat = $hasil->koordinat();

        return array_merge($this->ringkasHasil($hasil), [
            'diinspeksi_oleh' => $this->ringkasPengguna($hasil->petugas),
            'temuan' => $hasil->temuan,
            'interpretasi' => $hasil->interpretasi,
            'kelas_keyakinan' => $kelas?->value,
            'kelas_keyakinan_label' => $kelas?->label(),
            'rekomendasi' => $hasil->rekomendasi,
            'koordinat' => [
                'latitude' => $koordinat['latitude'],
                'longitude' => $koordinat['longitude'],
            ],
            'jumlah_foto' => (int) ($hasil->jumlah_foto ?? 0),
            'dibuat_pada' => $hasil->dibuat_pada?->toIso8601String(),
        ]);
    }
}
