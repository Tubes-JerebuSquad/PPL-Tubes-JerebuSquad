<?php

namespace App\Http\Controllers;

use App\Enums\KategoriLaporan;
use App\Enums\KelasKeyakinan;
use App\Enums\StatusKebaruan;
use App\Enums\StatusKegiatan;
use App\Enums\StatusLaporan;
use App\Enums\StatusPendaftaran;
use App\Models\Kawasan;
use App\Models\Pengguna;
use App\Models\SumberData;
use App\Services\TitikPanasService;
use App\Support\LokasiSpasial;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\View\View;

class PetaInteraktifController extends Controller
{
    public function __construct(private readonly TitikPanasService $titikPanasService) {}

    /**
     * Menampilkan peta interaktif multi-layer (PBI-04 / FR-04 & PBI-06)
     * Seluruh layer (batas kawasan, laporan, titik panas, konservasi) disinkronkan langsung dari database.
     */
    public function index(Request $request): View
    {
        /** @var Pengguna|null $user */
        $user = $request->user();

        $roleSlug = 'masyarakat';
        $roleLabel = 'Masyarakat';

        if ($user) {
            if ($user->isAdmin()) {
                $roleSlug = 'admin';
                $roleLabel = 'Administrator';
            } elseif ($user->isPengawas()) {
                $roleSlug = 'pengawas';
                $roleLabel = 'Pengawas';
            } elseif ($user->isPetugasLapangan()) {
                $roleSlug = 'petugas';
                $roleLabel = 'Petugas Lapangan';
            }
        }

        $namaLengkap = $user?->nama_lengkap ?? 'Pengguna Publik';
        $inisial = strtoupper(substr($namaLengkap, 0, 2));

        $totalKawasanAktif = Schema::hasTable('kawasan')
            ? Kawasan::where('is_aktif', true)->count()
            : 0;

        $batasKawasanFeatures = $this->dataBatasKawasan();
        $laporanFeatures = $this->dataLaporan($user, $roleSlug);
        $hotspots = $this->titikPanasService->dataPetaInteraktif();
        $konservasiFeatures = $this->dataKonservasi($user, $roleSlug);

        $daftarWilayah = collect()
            ->merge(collect($batasKawasanFeatures)->pluck('properties.wilayah'))
            ->merge(collect($laporanFeatures)->pluck('wilayah'))
            ->merge(collect($hotspots)->pluck('wilayah')->reject(fn ($w) => $w === 'Kawasan Pantauan'))
            ->merge(collect($konservasiFeatures)->pluck('wilayah'))
            ->filter(fn ($w) => is_string($w) && trim($w) !== '')
            ->unique()
            ->sort()
            ->values()
            ->all();

        $hotspotSources = SumberData::query()
            ->withCount('titikPanas')
            ->has('titikPanas')
            ->orderByDesc('terakhir_diambil_pada')
            ->orderBy('nama_sumber')
            ->get();

        $hotspotLatestUpdated = $hotspotSources
            ->pluck('terakhir_diambil_pada')
            ->filter()
            ->sortDesc()
            ->first();

        $hasStaleHotspotSource = $hotspotSources->contains(
            fn (SumberData $sumber): bool => $sumber->statusKebaruanEfektif() === StatusKebaruan::STALE,
        );

        $selectedHotspot = $request->query('hotspot');
        $selectedHotspotId = is_string($selectedHotspot) && preg_match('/^hs-\d+$/', $selectedHotspot)
            ? $selectedHotspot
            : null;

        return view('PetaInteraktif.peta', [
            'user' => $user,
            'roleSlug' => $roleSlug,
            'roleLabel' => $roleLabel,
            'namaLengkap' => $namaLengkap,
            'inisial' => $inisial,
            'totalKawasanAktif' => $totalKawasanAktif,
            'hasDbBatasKawasan' => true,
            'batasKawasanFeatures' => $batasKawasanFeatures,
            'hasDbLaporan' => true,
            'laporanFeatures' => $laporanFeatures,
            'hasDbHotspots' => true,
            'hotspots' => $hotspots,
            'hasDbKonservasi' => true,
            'konservasiFeatures' => $konservasiFeatures,
            'daftarWilayah' => $daftarWilayah,
            'hotspotSources' => $hotspotSources,
            'hotspotLatestUpdated' => $hotspotLatestUpdated,
            'hasStaleHotspotSource' => $hasStaleHotspotSource,
            'selectedHotspotId' => $selectedHotspotId,
        ]);
    }

    /**
     * Ambil versi terbaru batas kawasan dari PostgreSQL/PostGIS dalam format GeoJSON Feature.
     *
     * @return array<int, array<string, mixed>>
     */
    private function dataBatasKawasan(): array
    {
        if (DB::getDriverName() !== 'pgsql' || ! Schema::hasTable('batas_kawasan')) {
            return [];
        }

        $baris = DB::select("
            SELECT
                k.kawasan_id,
                k.nama_kawasan,
                k.jenis_kawasan,
                k.status_kawasan,
                k.is_aktif,
                k.catatan,
                w.nama_wilayah,
                bk.nomor_versi,
                bk.kode_crs,
                bk.status_validasi,
                bk.pesan_validasi,
                sd.nama_sumber,
                ST_AsGeoJSON(bk.data_geometri) AS geojson,
                ROUND((ST_Area(bk.data_geometri::geography) / 10000.0)::numeric, 2) AS luas_hektar
            FROM batas_kawasan bk
            INNER JOIN kawasan k ON k.kawasan_id = bk.kawasan_id
            LEFT JOIN wilayah w ON w.wilayah_id = k.wilayah_id
            LEFT JOIN sumber_data sd ON sd.sumber_id = bk.sumber_id
            WHERE bk.nomor_versi = (
                SELECT MAX(b2.nomor_versi)
                FROM batas_kawasan b2
                WHERE b2.kawasan_id = bk.kawasan_id
            )
            ORDER BY k.nama_kawasan
        ");

        $features = [];
        foreach ($baris as $row) {
            $geometry = is_string($row->geojson) ? json_decode($row->geojson, true) : null;
            if (! is_array($geometry) || empty($geometry['type'])) {
                continue;
            }

            $luas = $row->luas_hektar !== null ? (float) $row->luas_hektar : 0.0;
            $status = $row->is_aktif ? 'Aktif' : 'Nonaktif';

            $actionUrl = Route::has('admin.kawasan.batas.index')
                ? route('admin.kawasan.batas.index', $row->kawasan_id)
                : null;

            $features[] = [
                'type' => 'Feature',
                'properties' => [
                    'id' => 'kw-db-' . $row->kawasan_id,
                    'kawasan_id' => (int) $row->kawasan_id,
                    'layer' => 'batas',
                    'nama' => (string) $row->nama_kawasan,
                    'wilayah' => (string) ($row->nama_wilayah ?? 'Wilayah Utama'),
                    'luas' => number_format($luas, 2, ',', '.') . ' ha',
                    'sumber' => (string) ($row->nama_sumber ?? 'Digitasi internal'),
                    'provenance' => trim(($row->jenis_kawasan ?? 'Kawasan') . ' · ' . ($row->kode_crs ?? 'EPSG:4326')),
                    'status' => $status,
                    'nomor_versi' => 'v' . $row->nomor_versi,
                    'status_validasi' => (string) ($row->status_validasi ?? 'Valid'),
                    'catatan_teknis' => (string) ($row->pesan_validasi ?: ($row->catatan ?: 'Batas kawasan tersimpan dari modul digitasi/impor GeoJSON.')),
                    'action_url' => $actionUrl,
                ],
                'geometry' => $geometry,
            ];
        }

        return $features;
    }

    /**
     * Ambil data laporan indikasi dari database dengan menerapkan privasi pelapor (NF-03) dan RBAC.
     *
     * @return array<int, array<string, mixed>>
     */
    private function dataLaporan(?Pengguna $user, string $roleSlug): array
    {
        if (! Schema::hasTable('laporan')) {
            return [];
        }

        $driver = DB::getDriverName();
        $userId = $user?->pengguna_id;
        $adaTugasInspeksi = Schema::hasTable('tugas_inspeksi');
        $adaHasilInspeksi = Schema::hasTable('hasil_inspeksi');

        $query = DB::table('laporan')
            ->leftJoin('wilayah', 'wilayah.wilayah_id', '=', 'laporan.wilayah_id')
            ->leftJoin('kawasan', 'kawasan.kawasan_id', '=', 'laporan.kawasan_id')
            ->leftJoin('pengguna', 'pengguna.pengguna_id', '=', 'laporan.pelapor_id')
            ->whereRaw("UPPER(laporan.status_laporan) NOT IN ('DRAFT', 'DRAF')")
            ->select([
                'laporan.laporan_id',
                'laporan.kode_laporan',
                'laporan.pelapor_id',
                'laporan.kategori',
                'laporan.deskripsi',
                'laporan.status_laporan',
                'laporan.insiden_pada',
                'laporan.dibuat_pada',
                'wilayah.nama_wilayah',
                'kawasan.nama_kawasan',
                'pengguna.nama_lengkap as nama_pelapor',
            ]);

        if ($driver === 'pgsql') {
            $query->selectRaw('ST_Y(laporan.lokasi) as latitude, ST_X(laporan.lokasi) as longitude');
        } else {
            $query->addSelect('laporan.lokasi');
        }

        if ($adaTugasInspeksi && $userId !== null) {
            $query->selectRaw(
                'EXISTS (SELECT 1 FROM tugas_inspeksi ti WHERE ti.laporan_id = laporan.laporan_id AND ti.ditugaskan_kepada = ?) as ditugaskan_ke_saya',
                [$userId]
            );
        } else {
            $query->selectRaw('0 as ditugaskan_ke_saya');
        }

        if ($adaTugasInspeksi && $adaHasilInspeksi) {
            $query->selectRaw(
                '(SELECT hi.kelas_keyakinan
                  FROM tugas_inspeksi ti
                  JOIN hasil_inspeksi hi ON hi.tugas_inspeksi_id = ti.tugas_inspeksi_id
                  WHERE ti.laporan_id = laporan.laporan_id
                  ORDER BY hi.nomor_versi DESC
                  LIMIT 1) as kelas_keyakinan_terbaru'
            );
        } else {
            $query->selectRaw('NULL as kelas_keyakinan_terbaru');
        }

        $baris = $query
            ->orderByDesc('laporan.dibuat_pada')
            ->orderByDesc('laporan.laporan_id')
            ->limit(500)
            ->get();

        $hasil = [];
        foreach ($baris as $row) {
            $lat = null;
            $lng = null;

            if ($driver === 'pgsql') {
                $lat = $row->latitude !== null ? (float) $row->latitude : null;
                $lng = $row->longitude !== null ? (float) $row->longitude : null;
            } else {
                $koor = LokasiSpasial::dariWkt(is_string($row->lokasi ?? null) ? $row->lokasi : null);
                $lat = $koor['latitude'] ?? null;
                $lng = $koor['longitude'] ?? null;
            }

            if ($lat === null || $lng === null) {
                continue;
            }

            $statusEnum = StatusLaporan::dariNilai($row->status_laporan);
            $statusValue = $statusEnum?->value ?? strtoupper((string) $row->status_laporan);
            $isOwnReport = $userId !== null && (int) $row->pelapor_id === (int) $userId;
            $assignedToPetugas = (bool) $row->ditugaskan_ke_saya;

            $isPublicVisible = in_array($statusValue, [
                StatusLaporan::DIVERIFIKASI->value,
                StatusLaporan::SELESAI->value,
            ], true);

            // Terapkan kontrol akses sisi server agar identitas & laporan privat tidak bocor ke payload HTML/JS.
            if ($roleSlug === 'masyarakat' && ! $isOwnReport && ! $isPublicVisible) {
                continue;
            }
            if ($roleSlug === 'petugas' && ! $assignedToPetugas) {
                continue;
            }

            $kategoriEnum = KategoriLaporan::dariNilai($row->kategori);
            $labelKategori = $kategoriEnum?->label() ?? Str::headline((string) $row->kategori);
            $statusLabel = match ($statusEnum) {
                StatusLaporan::MENUNGGU_VERIFIKASI => 'Baru',
                StatusLaporan::DIKEMBALIKAN => 'Perlu Perbaikan',
                StatusLaporan::DIVERIFIKASI, StatusLaporan::SELESAI => 'Terkonfirmasi',
                StatusLaporan::DALAM_INSPEKSI => 'Dalam Inspeksi',
                StatusLaporan::DITOLAK => 'Ditolak',
                default => 'Baru',
            };

            $kelasKeyakinanEnum = KelasKeyakinan::dariNilai($row->kelas_keyakinan_terbaru ?? null);
            $waktu = $row->insiden_pada ?? $row->dibuat_pada;
            $waktuLabel = $waktu
                ? Carbon::parse($waktu)->timezone('Asia/Jakarta')->format('d M Y, H:i') . ' WIB'
                : 'Tidak dicatat';

            $bolehLihatPelapor = in_array($roleSlug, ['admin', 'pengawas', 'petugas'], true) || $isOwnReport;
            $pelaporNama = $bolehLihatPelapor
                ? ($row->nama_pelapor ?? 'Pengguna')
                : 'Disamarkan (Privasi NF-03)';

            $actionUrl = null;
            if ($roleSlug === 'masyarakat' && $isOwnReport && Route::has('masyarakat.laporan.show')) {
                $actionUrl = route('masyarakat.laporan.show', $row->laporan_id);
            } elseif (in_array($roleSlug, ['pengawas', 'petugas'], true) && Route::has('inspeksi.tugas.index')) {
                $actionUrl = route('inspeksi.tugas.index');
            }

            $hasil[] = [
                'id' => 'lp-' . $row->laporan_id,
                'laporan_id' => (int) $row->laporan_id,
                'layer' => 'laporan',
                'kode' => (string) $row->kode_laporan,
                'judul' => $labelKategori . ($row->nama_kawasan ? ' · ' . $row->nama_kawasan : ''),
                'wilayah' => (string) ($row->nama_wilayah ?? 'Wilayah Utama'),
                'luas' => sprintf('%.5f, %.5f', $lat, $lng),
                'sumber' => 'Laporan Masyarakat',
                'provenance' => ($row->nama_kawasan ? $row->nama_kawasan . ' · ' : '') . 'Waktu: ' . $waktuLabel,
                'status' => $statusLabel,
                'status_kode' => $statusValue,
                'status_label_lengkap' => $statusEnum?->label() ?? $statusLabel,
                'is_own_report' => $isOwnReport,
                'assigned_to_petugas' => $assignedToPetugas,
                'kelas_keyakinan' => $kelasKeyakinanEnum?->label() ?? 'Belum Diinspeksi',
                'pelapor_nama' => $pelaporNama,
                'deskripsi' => Str::limit((string) $row->deskripsi, 180),
                'coords' => [$lat, $lng],
                'action_url' => $actionUrl,
            ];
        }

        return $hasil;
    }

    /**
     * Ambil data kegiatan konservasi/rehabilitasi dari database beserta ringkasan partisipasi dan realisasi.
     *
     * @return array<int, array<string, mixed>>
     */
    private function dataKonservasi(?Pengguna $user, string $roleSlug): array
    {
        if (! Schema::hasTable('kegiatan_konservasi') || ! Schema::hasTable('kawasan')) {
            return [];
        }

        $driver = DB::getDriverName();
        $adaHasil = Schema::hasTable('hasil_kegiatan');
        $adaPartisipasi = Schema::hasTable('partisipasi');
        $adaBatas = Schema::hasTable('batas_kawasan');

        $query = DB::table('kegiatan_konservasi as kk')
            ->join('kawasan as k', 'k.kawasan_id', '=', 'kk.kawasan_id')
            ->leftJoin('wilayah as w', 'w.wilayah_id', '=', 'k.wilayah_id')
            ->select([
                'kk.kegiatan_id',
                'kk.nama_kegiatan',
                'kk.jenis_kegiatan',
                'kk.tujuan',
                'kk.tanggal_mulai',
                'kk.tanggal_selesai',
                'kk.deskripsi_target',
                'kk.penanggung_jawab',
                'kk.kuota_peserta',
                'kk.status_kegiatan',
                'k.nama_kawasan',
                'w.nama_wilayah',
            ]);

        if ($adaPartisipasi) {
            $query->selectRaw(
                '(SELECT COUNT(*) FROM partisipasi p WHERE p.kegiatan_id = kk.kegiatan_id AND p.status_pendaftaran = ?) as peserta_terdaftar',
                [StatusPendaftaran::TERDAFTAR->value]
            );
        } else {
            $query->selectRaw('0 as peserta_terdaftar');
        }

        if ($adaHasil) {
            $query->selectRaw('(SELECT hk.area_terealisasi FROM hasil_kegiatan hk WHERE hk.kegiatan_id = kk.kegiatan_id ORDER BY hk.nomor_versi DESC LIMIT 1) as area_terealisasi')
                ->selectRaw('(SELECT hk.jumlah_pohon FROM hasil_kegiatan hk WHERE hk.kegiatan_id = kk.kegiatan_id ORDER BY hk.nomor_versi DESC LIMIT 1) as jumlah_pohon')
                ->selectRaw('(SELECT hk.tingkat_kelangsungan_hidup FROM hasil_kegiatan hk WHERE hk.kegiatan_id = kk.kegiatan_id ORDER BY hk.nomor_versi DESC LIMIT 1) as survival_rate');
        } else {
            $query->selectRaw('NULL as area_terealisasi, NULL as jumlah_pohon, NULL as survival_rate');
        }

        if ($driver === 'pgsql') {
            $geomParts = [];
            if ($adaHasil) {
                $geomParts[] = '(SELECT hk.lokasi FROM hasil_kegiatan hk WHERE hk.kegiatan_id = kk.kegiatan_id AND hk.lokasi IS NOT NULL ORDER BY hk.nomor_versi DESC LIMIT 1)';
            }
            if ($adaBatas) {
                $geomParts[] = "(SELECT ST_PointOnSurface(bk.data_geometri) FROM batas_kawasan bk WHERE bk.kawasan_id = k.kawasan_id ORDER BY bk.nomor_versi DESC LIMIT 1)";
            }

            if ($geomParts !== []) {
                $query->selectRaw('ST_Y(COALESCE(' . implode(', ', $geomParts) . ')) as latitude')
                    ->selectRaw('ST_X(COALESCE(' . implode(', ', $geomParts) . ')) as longitude');
            } else {
                $query->selectRaw('NULL as latitude, NULL as longitude');
            }
        } else {
            $query->selectRaw('NULL as latitude, NULL as longitude');
        }

        $baris = $query
            ->orderByDesc('kk.tanggal_mulai')
            ->orderByDesc('kk.kegiatan_id')
            ->limit(500)
            ->get();

        $hasil = [];
        foreach ($baris as $row) {
            if ($row->latitude === null || $row->longitude === null) {
                continue;
            }

            $statusEnum = StatusKegiatan::tryFrom(strtoupper((string) $row->status_kegiatan));
            $statusKode = $statusEnum?->value ?? strtoupper((string) $row->status_kegiatan);

            $isPublicOpen = in_array($statusKode, [
                StatusKegiatan::DITERBITKAN->value,
                StatusKegiatan::BERLANGSUNG->value,
            ], true);

            if ($roleSlug === 'masyarakat' && ! $isPublicOpen) {
                continue;
            }
            if ($statusKode === StatusKegiatan::DIBATALKAN->value && $roleSlug !== 'admin' && $roleSlug !== 'pengawas') {
                continue;
            }

            $statusLabel = match ($statusEnum) {
                StatusKegiatan::DITERBITKAN => 'Terbuka untuk Partisipasi',
                StatusKegiatan::BERLANGSUNG => 'Berjalan',
                StatusKegiatan::SELESAI => 'Selesai',
                StatusKegiatan::DRAF => 'Draf',
                StatusKegiatan::DIBATALKAN => 'Dibatalkan',
                default => Str::headline($statusKode),
            };

            $peserta = (int) $row->peserta_terdaftar;
            $kuotaText = $row->kuota_peserta !== null
                ? $peserta . ' / ' . (int) $row->kuota_peserta . ' peserta'
                : $peserta . ' peserta (tanpa batas)';

            $realisasiParts = [];
            if ($row->area_terealisasi !== null) {
                $realisasiParts[] = number_format((float) $row->area_terealisasi, 2, ',', '.') . ' ha';
            }
            if ($row->jumlah_pohon !== null) {
                $realisasiParts[] = number_format((int) $row->jumlah_pohon, 0, ',', '.') . ' pohon';
            }
            $realisasiText = $realisasiParts !== []
                ? implode(' · ', $realisasiParts)
                : ($row->deskripsi_target ?: 'Belum ada hasil realisasi tercatat');

            $mulai = $row->tanggal_mulai ? Carbon::parse($row->tanggal_mulai)->translatedFormat('d M Y') : '-';
            $selesai = $row->tanggal_selesai ? Carbon::parse($row->tanggal_selesai)->translatedFormat('d M Y') : '-';

            $actionUrl = null;
            if ($roleSlug === 'pengawas' && Route::has('pengawas.kegiatan.show')) {
                $actionUrl = route('pengawas.kegiatan.show', $row->kegiatan_id);
            } elseif ($roleSlug === 'masyarakat' && Route::has('masyarakat.kegiatan.show')) {
                $actionUrl = route('masyarakat.kegiatan.show', $row->kegiatan_id);
            }

            $hasil[] = [
                'id' => 'ks-' . $row->kegiatan_id,
                'kegiatan_id' => (int) $row->kegiatan_id,
                'layer' => 'konservasi',
                'kode' => 'KS-' . str_pad((string) $row->kegiatan_id, 3, '0', STR_PAD_LEFT),
                'judul' => (string) $row->nama_kegiatan,
                'wilayah' => (string) ($row->nama_wilayah ?? 'Wilayah Utama'),
                'luas' => $row->area_terealisasi !== null
                    ? number_format((float) $row->area_terealisasi, 2, ',', '.') . ' ha'
                    : ($row->deskripsi_target ?: (string) $row->nama_kawasan),
                'sumber' => (string) ($row->penanggung_jawab ?: 'RimbaWatch Konservasi'),
                'provenance' => $row->jenis_kegiatan . ' · ' . $mulai . ' – ' . $selesai,
                'status' => $statusLabel,
                'status_kode' => $statusKode,
                'is_public_open' => $isPublicOpen,
                'assigned_to_petugas' => $roleSlug === 'petugas',
                'kuota' => $kuotaText,
                'survival_rate' => $row->survival_rate !== null
                    ? number_format((float) $row->survival_rate, 1, ',', '.') . '%'
                    : 'Belum diukur',
                'realisasi' => $realisasiText,
                'coords' => [(float) $row->latitude, (float) $row->longitude],
                'action_url' => $actionUrl,
            ];
        }

        return $hasil;
    }

    /**
     * Endpoint JSON untuk menyinkronkan titik panas & status kesegaran pada peta interaktif.
     */
    public function titikPanas(): JsonResponse
    {
        $hotspots = $this->titikPanasService->dataPetaInteraktif();
        $sources = SumberData::query()
            ->withCount('titikPanas')
            ->has('titikPanas')
            ->orderBy('nama_sumber')
            ->get()
            ->map(fn (SumberData $sumber): array => [
                'sumber_id' => $sumber->sumber_id,
                'nama_sumber' => $sumber->nama_sumber,
                'status_kebaruan' => $sumber->statusKebaruanEfektif()->value,
                'status_kebaruan_label' => $sumber->statusKebaruanEfektif()->label(),
                'terakhir_diambil_pada' => $sumber->terakhir_diambil_pada?->toIso8601String(),
                'titik_panas_count' => (int) $sumber->titik_panas_count,
            ]);

        return response()->json([
            'hotspots' => $hotspots,
            'sources' => $sources,
        ]);
    }
}
