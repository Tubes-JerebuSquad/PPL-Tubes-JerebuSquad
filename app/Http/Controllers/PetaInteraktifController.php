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
            'hasDbHotspots' => true,
            'hotspots' => $hotspots,
            'hotspotSources' => $hotspotSources,
            'hotspotLatestUpdated' => $hotspotLatestUpdated,
            'hasStaleHotspotSource' => $hasStaleHotspotSource,
            'selectedHotspotId' => $selectedHotspotId,
        ]);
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
