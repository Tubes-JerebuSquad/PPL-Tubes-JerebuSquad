<?php

namespace App\Http\Controllers\Admin;

use App\Enums\StatusKebaruan;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SimpanTitikPanasRequest;
use App\Http\Requests\Admin\UbahTitikPanasRequest;
use App\Models\SumberData;
use App\Models\TitikPanas;
use App\Services\TitikPanasService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class TitikPanasController extends Controller
{
    public function __construct(private readonly TitikPanasService $service) {}

    public function index(Request $request): View
    {
        $filter = $request->validate([
            'cari' => ['nullable', 'string', 'max:100'],
            'sumber_id' => ['nullable', 'integer'],
            'status_kebaruan' => ['nullable', Rule::in(array_column(StatusKebaruan::cases(), 'value'))],
        ]);

        $cari = $filter['cari'] ?? null;
        $sumberId = isset($filter['sumber_id']) ? (int) $filter['sumber_id'] : null;
        $statusKebaruan = $filter['status_kebaruan'] ?? null;

        $daftarSumberStatus = SumberData::query()
            ->withCount('titikPanas')
            ->where(function (Builder $query): void {
                $query->where('is_aktif', true)->orHas('titikPanas');
            })
            ->orderBy('nama_sumber')
            ->get();

        $daftarSumberFilter = SumberData::query()
            ->orderBy('nama_sumber')
            ->get(['sumber_id', 'nama_sumber', 'is_aktif']);

        $daftarTitikPanas = TitikPanas::query()
            ->with('sumber')
            ->denganKoordinat()
            ->cari($cari)
            ->when($sumberId !== null, fn (Builder $query) => $query->where('sumber_id', $sumberId))
            ->when(
                $statusKebaruan !== null && $statusKebaruan !== '',
                fn (Builder $query) => $query->whereHas(
                    'sumber',
                    fn (Builder $sub) => $sub->where('status_kebaruan', $statusKebaruan),
                ),
            )
            ->orderByDesc('terdeteksi_pada')
            ->orderByDesc('titik_panas_id')
            ->paginate(15)
            ->withQueryString();

        return view('admin.titik-panas.index', [
            'daftarTitikPanas' => $daftarTitikPanas,
            'daftarSumberStatus' => $daftarSumberStatus,
            'daftarSumberFilter' => $daftarSumberFilter,
            'pilihanStatusKebaruan' => StatusKebaruan::pilihan(),
            'adaFilter' => filled($cari) || $sumberId !== null || filled($statusKebaruan),
        ]);
    }

    public function create(): View
    {
        return view('admin.titik-panas.create', [
            'daftarSumber' => SumberData::query()->tersediaUntukPilihan()->get(),
        ]);
    }

    public function store(SimpanTitikPanasRequest $request): RedirectResponse
    {
        $titik = $this->service->simpan($request->validated());

        return redirect()
            ->route('admin.titik-panas.index')
            ->with('status', sprintf(
                'Titik panas #%d berhasil ditambahkan untuk sumber "%s".',
                $titik->titik_panas_id,
                $titik->sumber?->nama_sumber ?? '-',
            ));
    }

    public function edit(TitikPanas $titikPanas): View
    {
        $titikPanas->load('sumber');

        return view('admin.titik-panas.edit', [
            'titikPanas' => $titikPanas,
            'koordinat' => $titikPanas->koordinat(),
            'daftarSumber' => SumberData::query()->tersediaUntukPilihan($titikPanas->sumber_id)->get(),
        ]);
    }

    public function update(UbahTitikPanasRequest $request, TitikPanas $titikPanas): RedirectResponse
    {
        $titik = $this->service->perbarui($titikPanas, $request->validated());

        return redirect()
            ->route('admin.titik-panas.index')
            ->with('status', sprintf('Data titik panas #%d berhasil diperbarui.', $titik->titik_panas_id));
    }

    public function destroy(TitikPanas $titikPanas): RedirectResponse
    {
        $id = $titikPanas->titik_panas_id;
        $this->service->hapus($titikPanas);

        return redirect()
            ->route('admin.titik-panas.index')
            ->with('status', sprintf('Titik panas #%d berhasil dihapus.', $id));
    }

    public function konfirmasiSegar(SumberData $sumberData): RedirectResponse
    {
        $sumber = $this->service->konfirmasiSegar($sumberData);

        return back()->with(
            'status',
            sprintf('Status kesegaran "%s" dikonfirmasi sebagai Segar (FRESH).', $sumber->nama_sumber),
        );
    }

    public function tandaiUsang(SumberData $sumberData): RedirectResponse
    {
        $sumber = $this->service->tandaiUsang($sumberData);

        return back()->with(
            'status',
            sprintf('Sumber "%s" ditandai sebagai Data Usang (STALE).', $sumber->nama_sumber),
        );
    }
}
