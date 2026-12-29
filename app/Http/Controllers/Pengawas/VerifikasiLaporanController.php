<?php

namespace App\Http\Controllers\Pengawas;

use App\Enums\StatusLaporan;
use App\Http\Controllers\Controller;
use App\Http\Requests\Pengawas\KeputusanVerifikasiRequest;
use App\Models\BerkasMedia;
use App\Models\Laporan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class VerifikasiLaporanController extends Controller
{
    public function index(Request $request): View
    {
        $status = $request->string('status')->toString();

        $query = Laporan::query()
            ->with(['wilayah', 'kawasan', 'pelapor'])
            ->orderByDesc('diserahkan_pada')
            ->orderByDesc('laporan_id');

        if ($status !== '' && ($enum = StatusLaporan::dariNilai($status)) !== null) {
            $query->where('status_laporan', $enum->value);
        } else {
            $status = StatusLaporan::MENUNGGU_VERIFIKASI->value;
            $query->where('status_laporan', $status);
        }

        return view('pengawas.verifikasi-laporan.index', [
            'laporanList' => $query->paginate(15)->withQueryString(),
            'statusAktif' => $status,
            'pilihanStatus' => StatusLaporan::pilihan(),
        ]);
    }

    public function show(Laporan $laporan): View
    {
        $laporan->load(['wilayah', 'kawasan', 'pelapor', 'revisi.berkasMedia', 'peristiwa', 'tugasInspeksi']);

        if (method_exists($laporan, 'berkasMedia')) {
            $laporan->loadMissing('berkasMedia');
        }

        return view('pengawas.verifikasi-laporan.show', [
            'laporan' => $laporan,
        ]);
    }

    public function media(Laporan $laporan, BerkasMedia $berkasMedia): BinaryFileResponse
    {
        // Berkas harus benar-benar milik laporan ini.
        abort_unless($laporan->memuatMedia($berkasMedia), 404);

        $disk = Storage::disk('local');
        abort_unless($disk->exists($berkasMedia->kunci_penyimpanan), 404);

        return response()->file($disk->path($berkasMedia->kunci_penyimpanan), [
            'Content-Type' => $berkasMedia->tipe_mime,
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function verifikasi(KeputusanVerifikasiRequest $request, Laporan $laporan): RedirectResponse
    {
        $urgensi = $request->validated('tingkat_urgensi');
        $catatan = trim((string) ($request->validated('catatan') ?? 'Laporan terverifikasi dan siap ditindaklanjuti.'));
        $deskripsi = $urgensi
            ? "[Urgensi: {$urgensi}] {$catatan}"
            : $catatan;

        return $this->prosesTransaksi(
            $laporan,
            StatusLaporan::DIVERIFIKASI,
            'VERIFIKASI',
            $deskripsi,
            $request->user()?->getKey()
        );
    }

    public function kembalikan(KeputusanVerifikasiRequest $request, Laporan $laporan): RedirectResponse
    {
        $catatan = trim((string) $request->validated('catatan'));

        return $this->prosesTransaksi(
            $laporan,
            StatusLaporan::DIKEMBALIKAN,
            'PERMINTAAN_PERBAIKAN',
            $catatan,
            $request->user()?->getKey()
        );
    }

    public function tolak(KeputusanVerifikasiRequest $request, Laporan $laporan): RedirectResponse
    {
        $catatan = trim((string) $request->validated('catatan'));

        return $this->prosesTransaksi(
            $laporan,
            StatusLaporan::DITOLAK,
            'DITOLAK',
            $catatan,
            $request->user()?->getKey()
        );
    }

    private function prosesTransaksi(
        Laporan $laporan,
        StatusLaporan $statusBaru,
        string $jenisPeristiwa,
        string $catatan,
        int|string|null $aktorId
    ): RedirectResponse {
        DB::transaction(function () use ($laporan, $statusBaru, $jenisPeristiwa, $catatan, $aktorId): void {
            /** @var Laporan $terkunci */
            $terkunci = Laporan::query()
                ->whereKey($laporan->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            abort_unless(
                $terkunci->status_laporan === StatusLaporan::MENUNGGU_VERIFIKASI->value,
                422,
                'Status laporan tidak lagi menunggu verifikasi.'
            );

            $statusLama = $terkunci->status_laporan;

            $terkunci->forceFill([
                'status_laporan' => $statusBaru->value,
            ])->save();

            DB::table('peristiwa_laporan')->insert([
                'laporan_id' => $terkunci->getKey(),
                'aktor_id' => $aktorId,
                'jenis_peristiwa' => $jenisPeristiwa,
                'status_lama' => $statusLama,
                'status_baru' => $statusBaru->value,
                'catatan_peristiwa' => $catatan,
                'terjadi_pada' => now(),
            ]);
        });

        return redirect()
            ->route('pengawas.verifikasi-laporan.show', $laporan)
            ->with('status', "Status laporan diperbarui menjadi {$statusBaru->label()}.");
    }
}