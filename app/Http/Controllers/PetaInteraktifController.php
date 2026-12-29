<?php

namespace App\Http\Controllers;

use App\Enums\StatusKebaruan;
use App\Models\Kawasan;
use App\Models\Pengguna;
use App\Models\SumberData;
use App\Services\TitikPanasService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PetaInteraktifController extends Controller
{
    public function __construct(private readonly TitikPanasService $titikPanasService) {}

    /**
     * Menampilkan peta interaktif multi-layer (PBI-04 / FR-04 & PBI-06)
     * Menyesuaikan hak akses, visibilitas layer, serta menyinkronkan data titik panas dari database.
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
            } else {
                $roleSlug = 'masyarakat';
                $roleLabel = 'Masyarakat';
            }
        }

        $namaLengkap = $user?->nama_lengkap ?? 'Pengguna Publik';
        $inisial = strtoupper(substr($namaLengkap, 0, 2));

        $totalKawasanAktif = Kawasan::where('is_aktif', true)->count();

        $batasKawasanFeatures = $this->dataBatasKawasan();

        $hotspots = $this->titikPanasService->dataPetaInteraktif();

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
            fn (SumberData $sumber): bool => $sumber->statusKebaruanEnum() === StatusKebaruan::STALE,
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
            'hasDbBatasKawasan' => count($batasKawasanFeatures) > 0,
            'batasKawasanFeatures' => $batasKawasanFeatures,
            'hasDbHotspots' => true,
            'hotspots' => $hotspots,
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
        if (\Illuminate\Support\Facades\DB::getDriverName() !== 'pgsql'
            || ! \Illuminate\Support\Facades\Schema::hasTable('batas_kawasan')) {
            return [];
        }

        $baris = \Illuminate\Support\Facades\DB::select("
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
                ],
                'geometry' => $geometry,
            ];
        }

        return $features;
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
                'status_kebaruan' => $sumber->statusKebaruanEnum()->value,
                'status_kebaruan_label' => $sumber->statusKebaruanEnum()->label(),
                'terakhir_diambil_pada' => $sumber->terakhir_diambil_pada?->toIso8601String(),
                'titik_panas_count' => (int) $sumber->titik_panas_count,
            ]);

        return response()->json([
            'hotspots' => $hotspots,
            'sources' => $sources,
        ]);
    }
}
