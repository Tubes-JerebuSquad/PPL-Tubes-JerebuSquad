<?php

namespace App\Services;

use App\Enums\KelasKeyakinan;
use App\Enums\StatusHasilInspeksi;
use App\Exceptions\HasilInspeksiTerkunciException;
use App\Models\HasilInspeksi;
use App\Models\Pengguna;
use App\Models\TugasInspeksi;
use App\Support\LokasiSpasial;
use DateTimeInterface;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use Throwable;

class HasilInspeksiService
{
    /**
     * Simpan draf hasil inspeksi: buat versi 1 bila belum ada, atau perbarui
     * baris draf terbaru tanpa menaikkan nomor versi.
     *
     * Metode ini tidak mengubah status tugas, status laporan, maupun peristiwa laporan.
     *
     * @param  array<string, mixed>  $data
     *
     * @throws AuthorizationException
     * @throws HasilInspeksiTerkunciException
     * @throws InvalidArgumentException
     */
    public function simpanDraf(TugasInspeksi $tugas, Pengguna $petugas, array $data): HasilInspeksi
    {
        return DB::transaction(function () use ($tugas, $petugas, $data): HasilInspeksi {
            $tugasTerkunci = TugasInspeksi::query()
                ->whereKey($tugas->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            $this->pastikanPetugasBerwenang($tugasTerkunci, $petugas);

            $tervalidasi = $this->validasiDataDraf($data);

            $hasilTerbaru = HasilInspeksi::query()
                ->where('tugas_inspeksi_id', $tugasTerkunci->tugas_inspeksi_id)
                ->orderByDesc('nomor_versi')
                ->orderByDesc('hasil_id')
                ->lockForUpdate()
                ->first();

            // Hanya DRAFT yang boleh diubah. Status lain (mis. SUBMITTED) dikunci.
            if ($hasilTerbaru !== null
                && $hasilTerbaru->statusHasilEnum() !== StatusHasilInspeksi::DRAFT) {
                throw new HasilInspeksiTerkunciException;
            }

            $atribut = [
                'tugas_inspeksi_id' => $tugasTerkunci->tugas_inspeksi_id,
                'diinspeksi_oleh' => $petugas->pengguna_id,
                'diinspeksi_pada' => $tervalidasi['diinspeksi_pada'],
                'temuan' => $tervalidasi['temuan'],
                'interpretasi' => $tervalidasi['interpretasi'],
                'kelas_keyakinan' => $tervalidasi['kelas_keyakinan'],
                'rekomendasi' => $tervalidasi['rekomendasi'],
                'status_hasil' => StatusHasilInspeksi::DRAFT->value,
                'lokasi' => $tervalidasi['lokasi'],
            ];

            if ($hasilTerbaru === null) {
                $hasil = new HasilInspeksi;
                $hasil->forceFill(array_merge($atribut, ['nomor_versi' => 1]))->save();
            } else {
                $hasil = $hasilTerbaru;
                $hasil->forceFill($atribut)->save();
            }

            return $hasil->refresh();
        });
    }

    /**
     * Hanya Petugas Lapangan aktif yang ditugaskan pada tugas ini yang boleh menulis.
     */
    private function pastikanPetugasBerwenang(TugasInspeksi $tugas, Pengguna $petugas): void
    {
        $berwenang = $petugas->isAktif()
            && $petugas->isPetugasLapangan()
            && (int) $tugas->ditugaskan_kepada === (int) $petugas->pengguna_id;

        if (! $berwenang) {
            throw new AuthorizationException(
                'Hanya Petugas Lapangan aktif yang ditugaskan pada tugas ini yang dapat menyimpan hasil inspeksi.'
            );
        }
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{
     *     temuan: string,
     *     interpretasi: string|null,
     *     kelas_keyakinan: string,
     *     rekomendasi: string|null,
     *     diinspeksi_pada: Carbon,
     *     lokasi: mixed
     * }
     */
    private function validasiDataDraf(array $data): array
    {
        $temuan = trim((string) ($data['temuan'] ?? ''));

        if ($temuan === '') {
            throw new InvalidArgumentException('Temuan hasil inspeksi wajib diisi.');
        }

        $kelasKeyakinan = $data['kelas_keyakinan'] ?? null;
        $kelasEnum = $kelasKeyakinan instanceof KelasKeyakinan
            ? $kelasKeyakinan
            : (is_string($kelasKeyakinan) ? KelasKeyakinan::dariNilai($kelasKeyakinan) : null);

        if ($kelasEnum === null) {
            throw new InvalidArgumentException('Kelas keyakinan hasil inspeksi tidak valid.');
        }

        return [
            'temuan' => $temuan,
            'interpretasi' => $this->teksOpsional($data['interpretasi'] ?? null),
            'kelas_keyakinan' => $kelasEnum->value,
            'rekomendasi' => $this->teksOpsional($data['rekomendasi'] ?? null),
            'diinspeksi_pada' => $this->parseWaktuInspeksi($data['diinspeksi_pada'] ?? null),
            'lokasi' => $this->lokasiOpsional($data['latitude'] ?? null, $data['longitude'] ?? null),
        ];
    }

    private function parseWaktuInspeksi(mixed $nilai): Carbon
    {
        if ($nilai instanceof DateTimeInterface) {
            return Carbon::instance($nilai);
        }

        if (is_string($nilai) && trim($nilai) !== '') {
            try {
                return Carbon::parse($nilai);
            } catch (Throwable) {
                // Diteruskan sebagai galat validasi di bawah.
            }
        }

        throw new InvalidArgumentException('Waktu inspeksi wajib diisi dengan format tanggal yang valid.');
    }

    private function teksOpsional(mixed $nilai): ?string
    {
        if ($nilai === null) {
            return null;
        }

        $teks = trim((string) $nilai);

        return $teks === '' ? null : $teks;
    }

    private function lokasiOpsional(mixed $latitude, mixed $longitude): mixed
    {
        $adaLatitude = $latitude !== null && $latitude !== '';
        $adaLongitude = $longitude !== null && $longitude !== '';

        if ($adaLatitude !== $adaLongitude) {
            throw new InvalidArgumentException('Latitude dan longitude harus diisi bersamaan.');
        }

        if (! $adaLatitude) {
            return null;
        }

        if (! is_numeric($latitude) || ! is_numeric($longitude)) {
            throw new InvalidArgumentException('Latitude dan longitude harus berupa angka.');
        }

        $lat = (float) $latitude;
        $lng = (float) $longitude;

        if ($lat < -90 || $lat > 90 || $lng < -180 || $lng > 180) {
            throw new InvalidArgumentException('Koordinat berada di luar rentang WGS 84 (latitude -90..90, longitude -180..180).');
        }

        return LokasiSpasial::ekspresiTitik($lat, $lng);
    }
}
