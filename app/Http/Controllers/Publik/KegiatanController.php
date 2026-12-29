<?php

namespace App\Http\Controllers\Publik;

use App\Enums\StatusKegiatan;
use App\Http\Controllers\Controller;
use App\Models\KegiatanKonservasi;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * Daftar dan detail kegiatan konservasi terbuka untuk publik / Mode Tamu (FR-14, US-G03, US-G04).
 * Tidak menampilkan daftar data pribadi peserta dan mewajibkan login untuk mendaftar.
 */
class KegiatanController extends Controller
{
    public function index(Request $request): View
    {
        $filter = $request->validate([
            'cari' => ['nullable', 'string', 'max:100'],
            'wilayah_id' => ['nullable', 'integer', 'exists:wilayah,wilayah_id'],
            'dari' => ['nullable', 'date'],
            'sampai' => ['nullable', 'date', 'after_or_equal:dari'],
        ], [
            'wilayah_id.exists' => 'Wilayah yang dipilih tidak ditemukan.',
            'sampai.after_or_equal' => 'Tanggal akhir tidak boleh sebelum tanggal mulai.',
        ]);

        $cari = $filter['cari'] ?? null;
        $wilayahId = isset($filter['wilayah_id']) ? (int) $filter['wilayah_id'] : null;
        $dari = $filter['dari'] ?? null;
        $sampai = $filter['sampai'] ?? null;

        $daftar = KegiatanKonservasi::query()
            ->terbuka()
            ->with(['kawasan.wilayah'])
            ->withCount(['partisipasi as peserta_terdaftar_count' => fn ($query) => $query->terdaftar()])
            ->whereHas('kawasan', fn (Builder $q) => $q->where('is_aktif', true))
            ->when(filled($cari), function (Builder $query) use ($cari): void {
                $query->where(function (Builder $sub) use ($cari): void {
                    $sub->whereLike('nama_kegiatan', "%{$cari}%")
                        ->orWhereLike('jenis_kegiatan', "%{$cari}%")
                        ->orWhereHas('kawasan', fn (Builder $k) => $k->whereLike('nama_kawasan', "%{$cari}%"));
                });
            })
            ->when($wilayahId !== null, function (Builder $query) use ($wilayahId): void {
                $query->whereHas('kawasan', fn (Builder $k) => $k->where('wilayah_id', $wilayahId));
            })
            ->when($dari !== null, fn (Builder $query) => $query->whereDate('tanggal_selesai', '>=', $dari))
            ->when($sampai !== null, fn (Builder $query) => $query->whereDate('tanggal_mulai', '<=', $sampai))
            ->orderBy('tanggal_mulai')
            ->paginate(12)
            ->withQueryString();

        $opsiWilayah = DB::table('wilayah')
            ->where('is_aktif', true)
            ->orderBy('nama_wilayah')
            ->get(['wilayah_id', 'nama_wilayah']);

        return view('publik.kegiatan.index', [
            'daftar' => $daftar,
            'opsiWilayah' => $opsiWilayah,
            'filter' => [
                'cari' => $cari,
                'wilayah_id' => $wilayahId,
                'dari' => $dari,
                'sampai' => $sampai,
            ],
        ]);
    }

    public function show(KegiatanKonservasi $kegiatan): View
    {
        // Kegiatan draf atau dibatalkan tidak ditampilkan pada akses publik/tamu.
        abort_if(
            in_array($kegiatan->status_kegiatan, [StatusKegiatan::DRAF, StatusKegiatan::DIBATALKAN], true),
            404
        );

        $kegiatan->load(['kawasan.wilayah'])->loadCount([
            'partisipasi as peserta_terdaftar_count' => fn ($query) => $query->terdaftar(),
        ]);

        abort_unless($kegiatan->kawasan?->is_aktif, 404);

        return view('publik.kegiatan.show', [
            'kegiatan' => $kegiatan,
        ]);
    }

    /**
     * CTA pendaftaran dari Mode Tamu: arahkan ke login/registrasi dengan menyimpan URL tujuan.
     */
    public function arahkanDaftar(Request $request, KegiatanKonservasi $kegiatan): RedirectResponse
    {
        abort_if(
            in_array($kegiatan->status_kegiatan, [StatusKegiatan::DRAF, StatusKegiatan::DIBATALKAN], true),
            404
        );

        if ($request->user()?->isMasyarakat()) {
            return redirect()->route('masyarakat.kegiatan.show', $kegiatan);
        }

        if ($request->user()) {
            return redirect()->route('publik.kegiatan.show', $kegiatan)
                ->with('status', 'Pendaftaran kegiatan hanya tersedia untuk akun Masyarakat.');
        }

        $request->session()->put('url.intended', route('masyarakat.kegiatan.show', $kegiatan));

        return redirect()->route('login');
    }
}
