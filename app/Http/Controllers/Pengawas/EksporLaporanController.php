<?php

namespace App\Http\Controllers\Pengawas;

use App\Http\Controllers\Controller;
use App\Support\RekapLaporan;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

class EksporLaporanController extends Controller
{
    /**
     * Unduh rekap laporan (CSV) memakai filter yang sama dengan dashboard Pengawas.
     * Identitas pelapor dan koordinat tidak disertakan.
     */
    public function unduh(Request $request): StreamedResponse
    {
        abort_unless($request->user()?->isPengawas(), 403, 'Akses khusus Pengawas.');

        $filter = RekapLaporan::validasi($request);
        $namaFile = 'rekap-laporan-'.now()->format('Ymd-His').'.csv';

        return response()->streamDownload(function () use ($filter): void {
            $keluaran = fopen('php://output', 'w');

            // BOM supaya Excel membaca UTF-8 dengan benar.
            fwrite($keluaran, "\xEF\xBB\xBF");

            fputcsv($keluaran, [
                'Kode Laporan', 'Kategori', 'Status', 'Wilayah',
                'Waktu Kejadian', 'Tanggal Lapor', 'Tanggal Diserahkan',
            ], ',', '"', '\\');

            $baris = RekapLaporan::query($filter)
                ->leftJoin('wilayah', 'wilayah.wilayah_id', '=', 'laporan.wilayah_id')
                ->select([
                    'laporan.kode_laporan',
                    'laporan.kategori',
                    'laporan.status_laporan',
                    'wilayah.nama_wilayah',
                    'laporan.insiden_pada',
                    'laporan.dibuat_pada',
                    'laporan.diserahkan_pada',
                ])
                ->orderByDesc('laporan.dibuat_pada')
                ->orderByDesc('laporan.laporan_id')
                ->cursor();

            foreach ($baris as $item) {
                fputcsv($keluaran, [
                    $this->aman($item->kode_laporan),
                    $this->aman(Str::headline((string) $item->kategori)),
                    $this->aman(RekapLaporan::labelStatus($item->status_laporan)),
                    $this->aman($item->nama_wilayah ?? '-'),
                    $this->tanggal($item->insiden_pada),
                    $this->tanggal($item->dibuat_pada),
                    $this->tanggal($item->diserahkan_pada),
                ], ',', '"', '\\');
            }

            fclose($keluaran);
        }, $namaFile, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function tanggal(mixed $nilai): string
    {
        return $nilai ? Carbon::parse($nilai)->format('Y-m-d H:i') : '';
    }

    /**
     * Cegah formula injection di Excel: nilai berawalan = + - @ diberi tanda petik.
     */
    private function aman(mixed $nilai): string
    {
        $teks = (string) $nilai;

        return preg_match('/^[=+\-@\t\r]/', $teks) === 1 ? "'".$teks : $teks;
    }
}