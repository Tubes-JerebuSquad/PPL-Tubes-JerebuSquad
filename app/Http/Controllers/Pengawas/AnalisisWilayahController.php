<?php

namespace App\Http\Controllers\Pengawas;

use App\Http\Controllers\Controller;
use App\Services\AnalisisWilayahService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Controller halaman dan endpoint JSON Analisis Spasial per Wilayah (PBI-07 / FR-07).
 * Khusus peran Pengawas.
 */
class AnalisisWilayahController extends Controller
{
    public function __construct(
        private readonly AnalisisWilayahService $analisisService,
    ) {}

    /**
     * Menampilkan halaman Analisis Spasial per Wilayah.
     */
    public function index(Request $request): View
    {
        $pengguna = $request->user();
        if (! $pengguna || ! $pengguna->isPengawas()) {
            abort(403, 'Akses khusus Pengawas.');
        }

        $filter = $this->analisisService->validasiFilter($request);
        $analisis = $this->analisisService->bangunAnalisis($filter);
        $opsiWilayah = $this->analisisService->opsiWilayahHierarkis();

        return view('pengawas.analisis-wilayah.index', [
            'pengawas' => $pengguna,
            'filter' => $filter,
            'opsiWilayah' => $opsiWilayah,
            'analisis' => $analisis,
        ]);
    }

    /**
     * Endpoint JSON/GeoJSON untuk pembaruan filter & layer peta secara serentak.
     */
    public function data(Request $request): JsonResponse
    {
        $pengguna = $request->user();
        if (! $pengguna || ! $pengguna->isPengawas()) {
            abort(403, 'Akses khusus Pengawas.');
        }

        $filter = $this->analisisService->validasiFilter($request);
        $analisis = $this->analisisService->bangunAnalisis($filter);

        return response()->json($analisis);
    }
}
