<?php

namespace App\Http\Controllers\Inspeksi;

use App\Enums\KelasKeyakinan;
use App\Enums\StatusHasilInspeksi;
use App\Exceptions\HasilInspeksiTerkunciException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Inspeksi\SimpanDrafHasilInspeksiRequest;
use App\Http\Requests\Inspeksi\UnggahFotoHasilInspeksiRequest;
use App\Models\BerkasMedia;
use App\Models\HasilInspeksi;
use App\Models\Laporan;
use App\Models\Pengguna;
use App\Models\TugasInspeksi;
use App\Services\HasilInspeksiService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use InvalidArgumentException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class TugasInspeksiController extends Controller
{
    public function __construct(private readonly HasilInspeksiService $service) {}

    /**
     * Daftar tugas yang boleh dibaca pengguna.
     *
     * Query sudah dibatasi berdasarkan peran, bukan mengambil seluruh tugas
     * lalu menyembunyikannya di lapisan tampilan.
     */
    public function index(Request $request): JsonResponse|View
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
            ->paginate(10)
            ->withQueryString();

        // Lapisan pengaman tambahan agar setiap baris tetap lolos policy.
        $daftar->getCollection()->each(
            fn (TugasInspeksi $tugas) => Gate::authorize('view', $tugas),
        );

        // Permintaan JSON (API/AJAX) tetap memakai kontrak Tahap 3C-1.
        if ($request->expectsJson()) {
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

        return view('inspeksi.tugas.index', [
            'daftar' => $daftar,
        ]);
    }

    /**
     * Halaman pemilihan tugas yang masih dapat diisi hasilnya.
     *
     * Hanya Petugas Lapangan aktif yang ditugaskan pada tugas terkait. Tugas
     * ditampilkan bila belum memiliki hasil atau hasil terbarunya masih DRAFT;
     * tugas dengan hasil SUBMITTED tidak ditampilkan.
     */
    public function isi(Request $request): View
    {
        $petugas = $this->pastikanPetugasPengisi($request->user());

        $daftar = TugasInspeksi::query()
            ->with([
                'laporan:laporan_id,kode_laporan,kategori,status_laporan',
                'hasilTerbaru:hasil_id,tugas_inspeksi_id,nomor_versi,status_hasil,diinspeksi_pada',
            ])
            ->where('ditugaskan_kepada', $petugas->pengguna_id)
            ->where(function (Builder $query): void {
                $query->whereDoesntHave('hasilInspeksi')
                    ->orWhereHas(
                        'hasilTerbaru',
                        fn (Builder $query) => $query->where('status_hasil', StatusHasilInspeksi::DRAFT->value),
                    );
            })
            ->orderByDesc('ditugaskan_pada')
            ->orderByDesc('tugas_inspeksi_id')
            ->paginate(10)
            ->withQueryString();

        // Lapisan pengaman tambahan: hanya tugas yang lolos policy create.
        $daftar->setCollection(
            $daftar->getCollection()
                ->filter(
                    fn (TugasInspeksi $tugas) => Gate::forUser($petugas)
                        ->allows('create', [HasilInspeksi::class, $tugas]),
                )
                ->values(),
        );

        return view('inspeksi.tugas.isi', [
            'daftar' => $daftar,
        ]);
    }

    /**
     * Detail tugas inspeksi beserta ringkasan hasil terbaru.
     *
     * Halaman HTML bersifat baca saja. Permintaan JSON tetap memakai kontrak
     * Tahap 3C-1; permintaan HTML menampilkan halaman detail beserta riwayat
     * versi hasil inspeksi tanpa formulir input.
     */
    public function show(Request $request, TugasInspeksi $tugas): JsonResponse|View
    {
        Gate::authorize('view', $tugas);

        if ($request->expectsJson()) {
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

        $riwayat = $tugas->hasilInspeksi()
            ->with(['petugas:pengguna_id,nama_lengkap', 'berkasMedia'])
            ->withCount(['berkasMedia as jumlah_foto'])
            ->get();

        // Hindari query ulang relasi tugas saat policy media diperiksa di Blade.
        $riwayat->each(
            fn (HasilInspeksi $hasil) => $hasil->setRelation('tugasInspeksi', $tugas),
        );

        $tugas->load(['laporan', 'petugas', 'pemberiTugas']);

        $hasilTerbaru = $riwayat->first();

        return view('inspeksi.tugas.show', [
            'tugas' => $tugas,
            'riwayat' => $riwayat,
            'hasilTerbaru' => $hasilTerbaru,
        ]);
    }

    /**
     * Halaman formulir pengisian hasil inspeksi untuk satu tugas.
     *
     * Hanya Petugas Lapangan aktif yang ditugaskan dan masih boleh membuat
     * atau memperbarui draf menurut policy. Tugas tanpa hasil atau dengan
     * hasil terbaru DRAFT dapat diisi; hasil SUBMITTED ditolak.
     */
    public function form(TugasInspeksi $tugas): View
    {
        $tugas->load(['laporan', 'petugas', 'pemberiTugas']);

        $hasilTerbaru = $tugas->hasilInspeksi()
            ->with(['petugas:pengguna_id,nama_lengkap', 'berkasMedia'])
            ->withCount(['berkasMedia as jumlah_foto'])
            ->first();

        if ($hasilTerbaru instanceof HasilInspeksi) {
            // Hindari query ulang relasi tugas saat policy memeriksa hasil.
            $hasilTerbaru->setRelation('tugasInspeksi', $tugas);
        }

        $tugas->setRelation('hasilTerbaru', $hasilTerbaru);

        Gate::authorize('create', [HasilInspeksi::class, $tugas]);

        $draf = $hasilTerbaru?->statusHasilEnum() === StatusHasilInspeksi::DRAFT
            ? $hasilTerbaru
            : null;

        $bolehSimpanDraf = $draf instanceof HasilInspeksi
            ? Gate::allows('update', $draf)
            : Gate::allows('create', [HasilInspeksi::class, $tugas]);

        $bolehUnggahFoto = $hasilTerbaru instanceof HasilInspeksi
            && Gate::allows('lampirkanFoto', $hasilTerbaru);

        $bolehKirimHasil = $hasilTerbaru instanceof HasilInspeksi
            && Gate::allows('kirim', $hasilTerbaru);

        return view('inspeksi.tugas.form', [
            'tugas' => $tugas,
            'hasilTerbaru' => $hasilTerbaru,
            'draf' => $draf,
            'bolehSimpanDraf' => $bolehSimpanDraf,
            'bolehUnggahFoto' => $bolehUnggahFoto,
            'bolehKirimHasil' => $bolehKirimHasil,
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
     * Sajikan foto bukti inspeksi privat.
     *
     * Hasil harus benar-benar milik tugas pada URL, media harus terlampir pada
     * hasil tersebut, dan pengguna harus lolos policy lihatMedia. Berkas diambil
     * dari disk lokal privat; path penyimpanan tidak pernah dikirim ke klien.
     */
    public function media(
        TugasInspeksi $tugas,
        HasilInspeksi $hasil,
        BerkasMedia $berkasMedia,
    ): StreamedResponse {
        abort_unless(
            (int) $hasil->tugas_inspeksi_id === (int) $tugas->tugas_inspeksi_id,
            404,
        );

        Gate::authorize('lihatMedia', [$hasil, $berkasMedia]);

        $disk = Storage::disk('local');
        $jalur = (string) $berkasMedia->kunci_penyimpanan;

        abort_unless($jalur !== '' && $disk->exists($jalur), 404);

        $mime = $this->mimeFotoAman($berkasMedia->tipe_mime);
        $disposition = $mime === 'application/octet-stream' ? 'attachment' : 'inline';

        return $disk->response($jalur, 'foto-inspeksi.'.$this->ekstensiFoto($mime), [
            'Content-Type' => $mime,
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store, max-age=0',
            'Content-Security-Policy' => "default-src 'none'; sandbox",
            'Cross-Origin-Resource-Policy' => 'same-origin',
            'Referrer-Policy' => 'no-referrer',
        ], $disposition);
    }

    /**
     * Hanya MIME gambar yang telah divalidasi saat unggah yang disajikan inline.
     */
    private function mimeFotoAman(?string $mime): string
    {
        $mime = strtolower(trim((string) $mime));

        return in_array($mime, ['image/jpeg', 'image/png', 'image/webp'], true)
            ? $mime
            : 'application/octet-stream';
    }

    private function ekstensiFoto(string $mime): string
    {
        return match ($mime) {
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp',
            default => 'bin',
        };
    }

    /**
     * Simpan atau perbarui draf hasil inspeksi.
     *
     * Otorisasi penugasan ditangani FormRequest; aturan status (DRAFT vs
     * SUBMITTED) tetap diperiksa ulang oleh service sebagai lapisan pengaman.
     *
     * Permintaan JSON mempertahankan kontrak lama. Permintaan HTML dari form
     * diarahkan kembali ke halaman formulir dengan flash message atau error.
     */
    public function simpanDraf(SimpanDrafHasilInspeksiRequest $request, TugasInspeksi $tugas): JsonResponse|RedirectResponse
    {
        /** @var Pengguna $petugas */
        $petugas = $request->user();

        try {
            $hasil = $this->service->simpanDraf($tugas, $petugas, $request->validated());
        } catch (HasilInspeksiTerkunciException $exception) {
            return $request->expectsJson()
                ? $this->galatTerkunci($exception)
                : back()->withErrors(['draf' => $exception->getMessage()])->withInput();
        } catch (InvalidArgumentException $exception) {
            return $request->expectsJson()
                ? $this->galatValidasi($exception)
                : back()->withErrors(['draf' => $exception->getMessage()])->withInput();
        }

        if ($request->expectsJson()) {
            $hasil->loadCount(['berkasMedia as jumlah_foto']);
            $hasil->loadMissing('petugas');

            return response()->json([
                'message' => 'Draf hasil inspeksi berhasil disimpan.',
                'data' => $this->detailHasil($hasil),
            ]);
        }

        return redirect()
            ->route('inspeksi.tugas.form', $tugas)
            ->with('status', 'Draf hasil inspeksi berhasil disimpan.');
    }

    /**
     * Lampirkan foto bukti pada draf hasil inspeksi.
     *
     * Respons hanya memuat metadata aman; kunci penyimpanan, nama berkas asli,
     * dan checksum tidak pernah dikirim ke klien.
     *
     * Permintaan JSON mempertahankan kontrak lama. Permintaan HTML dari form
     * diarahkan kembali ke halaman formulir dengan flash message atau error.
     */
    public function unggahFoto(UnggahFotoHasilInspeksiRequest $request, TugasInspeksi $tugas): JsonResponse|RedirectResponse
    {
        /** @var Pengguna $petugas */
        $petugas = $request->user();

        try {
            $mediaBaru = $this->service->lampirkanFoto(
                $tugas,
                $petugas,
                $request->file('foto', []),
            );
        } catch (HasilInspeksiTerkunciException $exception) {
            return $request->expectsJson()
                ? $this->galatTerkunci($exception)
                : back()->withErrors(['foto' => $exception->getMessage()])->withInput();
        } catch (InvalidArgumentException $exception) {
            return $request->expectsJson()
                ? $this->galatValidasi($exception)
                : back()->withErrors(['foto' => $exception->getMessage()])->withInput();
        }

        if (! $request->expectsJson()) {
            return redirect()
                ->route('inspeksi.tugas.form', $tugas)
                ->with('status', count($mediaBaru).' foto bukti inspeksi berhasil dilampirkan.');
        }

        $hasil = $this->hasilTerbaruDenganJumlahFoto($tugas);

        return response()->json([
            'message' => 'Foto hasil inspeksi berhasil dilampirkan.',
            'data' => array_map(
                fn (BerkasMedia $media) => $this->ringkasMedia($media),
                $mediaBaru,
            ),
            'meta' => [
                'jumlah_foto' => (int) ($hasil?->jumlah_foto ?? count($mediaBaru)),
            ],
        ], 201);
    }

    /**
     * Hapus satu foto bukti dari draf hasil inspeksi aktif.
     *
     * Permintaan JSON mengembalikan jumlah foto terbaru. Permintaan HTML dari
     * form diarahkan kembali ke halaman formulir dengan flash message atau error.
     */
    public function hapusFoto(
        Request $request,
        TugasInspeksi $tugas,
        HasilInspeksi $hasil,
        BerkasMedia $berkasMedia,
    ): JsonResponse|RedirectResponse {
        abort_unless(
            (int) $hasil->tugas_inspeksi_id === (int) $tugas->tugas_inspeksi_id,
            404,
        );

        // Hindari query ulang relasi tugas saat policy memeriksa hasil.
        $hasil->setRelation('tugasInspeksi', $tugas);

        Gate::authorize('hapusFoto', [$hasil, $berkasMedia]);

        /** @var Pengguna $petugas */
        $petugas = $request->user();

        try {
            $this->service->hapusFoto($tugas, $hasil, $berkasMedia, $petugas);
        } catch (HasilInspeksiTerkunciException $exception) {
            return $request->expectsJson()
                ? $this->galatTerkunci($exception)
                : back()->withErrors(['foto' => $exception->getMessage()]);
        } catch (InvalidArgumentException $exception) {
            return $request->expectsJson()
                ? $this->galatValidasi($exception)
                : back()->withErrors(['foto' => $exception->getMessage()]);
        }

        if ($request->expectsJson()) {
            $hasil->loadCount(['berkasMedia as jumlah_foto']);

            return response()->json([
                'message' => 'Foto bukti inspeksi berhasil dihapus.',
                'meta' => [
                    'jumlah_foto' => (int) ($hasil->jumlah_foto ?? 0),
                ],
            ]);
        }

        return redirect()
            ->route('inspeksi.tugas.form', $tugas)
            ->with('status', 'Foto bukti inspeksi berhasil dihapus.');
    }

    /**
     * Kirim hasil inspeksi DRAFT sehingga menjadi SUBMITTED.
     *
     * Tidak ada versi baru yang dibuat. Pengiriman ulang ditolak karena
     * hasil terbaru sudah tidak DRAFT.
     *
     * Permintaan JSON mempertahankan kontrak lama (409/422). Permintaan HTML
     * dari form diarahkan kembali ke halaman detail dengan flash message atau
     * error.
     */
    public function kirim(Request $request, TugasInspeksi $tugas): JsonResponse|RedirectResponse
    {
        $petugas = $this->pastikanPetugasPenulis($request->user(), $tugas);

        $hasil = $this->hasilTerbaruDenganJumlahFoto($tugas);

        if (! $hasil instanceof HasilInspeksi) {
            $pesan = 'Belum ada hasil inspeksi yang dapat dikirim; simpan draf terlebih dahulu.';

            return $request->expectsJson()
                ? response()->json(['message' => $pesan], 422)
                : back()->withErrors(['kirim' => $pesan]);
        }

        // Hindari query relasi ulang saat policy memeriksa tugas pemilik hasil.
        $hasil->setRelation('tugasInspeksi', $tugas);

        try {
            Gate::authorize('kirim', $hasil);
        } catch (AuthorizationException) {
            // Penugasan sudah dipastikan di atas, sehingga penolakan policy
            // di sini berarti hasil terbaru sudah tidak berstatus DRAFT.
            $pesan = 'Hasil inspeksi sudah dikirim dan tidak dapat diubah.';

            return $request->expectsJson()
                ? response()->json(['message' => $pesan], 409)
                : back()->withErrors(['kirim' => $pesan]);
        }

        try {
            $hasil = $this->service->kirimHasil($tugas, $petugas);
        } catch (HasilInspeksiTerkunciException $exception) {
            return $request->expectsJson()
                ? $this->galatTerkunci($exception)
                : back()->withErrors(['kirim' => $exception->getMessage()]);
        } catch (InvalidArgumentException $exception) {
            return $request->expectsJson()
                ? $this->galatValidasi($exception)
                : back()->withErrors(['kirim' => $exception->getMessage()]);
        }

        if (! $request->expectsJson()) {
            return redirect()
                ->route('inspeksi.tugas.show', $tugas)
                ->with('status', 'Hasil inspeksi berhasil dikirim.');
        }

        $hasil->loadCount(['berkasMedia as jumlah_foto']);
        $hasil->loadMissing('petugas');

        return response()->json([
            'message' => 'Hasil inspeksi berhasil dikirim.',
            'data' => $this->detailHasil($hasil),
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
     * Pastikan pengguna adalah Petugas Lapangan aktif yang boleh mengisi hasil.
     */
    private function pastikanPetugasPengisi(?Pengguna $pengguna): Pengguna
    {
        abort_unless(
            $pengguna instanceof Pengguna
            && $pengguna->isAktif()
            && $pengguna->isPetugasLapangan(),
            403,
            'Akses ditolak.',
        );

        return $pengguna;
    }

    /**
     * Pastikan pengguna adalah Petugas Lapangan aktif yang ditugaskan.
     */
    private function pastikanPetugasPenulis(?Pengguna $pengguna, TugasInspeksi $tugas): Pengguna
    {
        abort_unless(
            $pengguna instanceof Pengguna
            && $pengguna->isAktif()
            && $pengguna->isPetugasLapangan()
            && (int) $tugas->ditugaskan_kepada === (int) $pengguna->pengguna_id,
            403,
            'Akses ditolak.',
        );

        return $pengguna;
    }

    /**
     * Ambil hasil terbaru beserta jumlah foto yang terlampir.
     */
    private function hasilTerbaruDenganJumlahFoto(TugasInspeksi $tugas): ?HasilInspeksi
    {
        return HasilInspeksi::query()
            ->where('tugas_inspeksi_id', $tugas->tugas_inspeksi_id)
            ->orderByDesc('nomor_versi')
            ->orderByDesc('hasil_id')
            ->withCount(['berkasMedia as jumlah_foto'])
            ->first();
    }

    private function galatTerkunci(HasilInspeksiTerkunciException $exception): JsonResponse
    {
        return response()->json(['message' => $exception->getMessage()], 409);
    }

    private function galatValidasi(InvalidArgumentException $exception): JsonResponse
    {
        return response()->json(['message' => $exception->getMessage()], 422);
    }

    /**
     * @return array<string, mixed>
     */
    private function ringkasMedia(BerkasMedia $media): array
    {
        return [
            'berkas_media_id' => $media->berkas_media_id,
            'tipe_mime' => $media->tipe_mime,
            'ukuran_file_byte' => (int) $media->ukuran_file_byte,
        ];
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
