<?php

namespace App\Services;

use App\Enums\StatusKebaruan;
use App\Models\SumberData;
use App\Models\TitikPanas;
use App\Support\LokasiSpasial;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

class TitikPanasService
{
    /**
     * Simpan titik panas baru hasil input manual dan perbarui terakhir_diambil_pada sumber.
     *
     * @param  array<string, mixed>  $data
     *
     * @throws ValidationException
     * @throws InvalidArgumentException
     */
    public function simpan(array $data): TitikPanas
    {
        $latitude = (float) $data['latitude'];
        $longitude = (float) $data['longitude'];
        $this->validasiKoordinat($latitude, $longitude);

        $sumberId = (int) $data['sumber_id'];
        $idEksternal = $this->normalisasiIdEksternal($data['id_rekaman_eksternal'] ?? null);
        $atribut = $this->parseAtributJson($data['atribut_titik_panas'] ?? null);

        $this->pastikanTidakDuplikat($sumberId, $idEksternal);

        $terdeteksiPada = $this->parseTanggal($data['terdeteksi_pada'] ?? null);
        $nilaiKeyakinan = isset($data['nilai_keyakinan']) && $data['nilai_keyakinan'] !== ''
            ? round((float) $data['nilai_keyakinan'], 3)
            : null;

        $id = DB::transaction(function () use (
            $sumberId,
            $idEksternal,
            $latitude,
            $longitude,
            $terdeteksiPada,
            $nilaiKeyakinan,
            $atribut,
        ): int {
            $sekarang = now('UTC');

            $titikId = (int) DB::table('titik_panas')->insertGetId([
                'sumber_id' => $sumberId,
                'id_rekaman_eksternal' => $idEksternal,
                'lokasi' => LokasiSpasial::ekspresiTitik($latitude, $longitude),
                'terdeteksi_pada' => $terdeteksiPada?->toDateTimeString(),
                'nilai_keyakinan' => $nilaiKeyakinan,
                'atribut_titik_panas' => $atribut !== null ? json_encode($atribut, JSON_UNESCAPED_UNICODE) : null,
                'pertama_diimpor_pada' => $sekarang->toDateTimeString(),
                'terakhir_diimpor_pada' => $sekarang->toDateTimeString(),
                'dibuat_pada' => $sekarang->toDateTimeString(),
            ], 'titik_panas_id');

            SumberData::query()
                ->where('sumber_id', $sumberId)
                ->update([
                    'terakhir_diambil_pada' => $sekarang,
                    'diperbarui_pada' => $sekarang,
                ]);

            return $titikId;
        });

        return TitikPanas::query()
            ->with('sumber')
            ->denganKoordinat()
            ->findOrFail($id);
    }

    /**
     * Perbarui titik panas yang sudah ada beserta stempel waktu terakhir_diimpor_pada.
     *
     * @param  array<string, mixed>  $data
     *
     * @throws ValidationException
     * @throws InvalidArgumentException
     */
    public function perbarui(TitikPanas $titikPanas, array $data): TitikPanas
    {
        $latitude = (float) $data['latitude'];
        $longitude = (float) $data['longitude'];
        $this->validasiKoordinat($latitude, $longitude);

        $sumberId = (int) $data['sumber_id'];
        $idEksternal = $this->normalisasiIdEksternal($data['id_rekaman_eksternal'] ?? null);
        $atribut = $this->parseAtributJson($data['atribut_titik_panas'] ?? null);

        $this->pastikanTidakDuplikat($sumberId, $idEksternal, (int) $titikPanas->titik_panas_id);

        $terdeteksiPada = $this->parseTanggal($data['terdeteksi_pada'] ?? null);
        $nilaiKeyakinan = isset($data['nilai_keyakinan']) && $data['nilai_keyakinan'] !== ''
            ? round((float) $data['nilai_keyakinan'], 3)
            : null;

        DB::transaction(function () use (
            $titikPanas,
            $sumberId,
            $idEksternal,
            $latitude,
            $longitude,
            $terdeteksiPada,
            $nilaiKeyakinan,
            $atribut,
        ): void {
            $sekarang = now('UTC');

            DB::table('titik_panas')
                ->where('titik_panas_id', $titikPanas->titik_panas_id)
                ->update([
                    'sumber_id' => $sumberId,
                    'id_rekaman_eksternal' => $idEksternal,
                    'lokasi' => LokasiSpasial::ekspresiTitik($latitude, $longitude),
                    'terdeteksi_pada' => $terdeteksiPada?->toDateTimeString(),
                    'nilai_keyakinan' => $nilaiKeyakinan,
                    'atribut_titik_panas' => $atribut !== null ? json_encode($atribut, JSON_UNESCAPED_UNICODE) : null,
                    'terakhir_diimpor_pada' => $sekarang->toDateTimeString(),
                ]);
        });

        return TitikPanas::query()
            ->with('sumber')
            ->denganKoordinat()
            ->findOrFail($titikPanas->titik_panas_id);
    }

    /**
     * Hapus rekaman titik panas.
     */
    public function hapus(TitikPanas $titikPanas): void
    {
        DB::transaction(function () use ($titikPanas): void {
            $titikPanas->delete();
        });
    }

    /**
     * Konfirmasi mandiri bahwa data titik panas dari sumber ini masih segar (FRESH).
     */
    public function konfirmasiSegar(SumberData $sumberData): SumberData
    {
        $sekarang = now('UTC');

        $sumberData->forceFill([
            'status_kebaruan' => StatusKebaruan::FRESH,
            'terakhir_diambil_pada' => $sekarang,
            'diperbarui_pada' => $sekarang,
        ])->save();

        return $sumberData->refresh();
    }

    /**
     * Tandai mandiri bahwa data titik panas dari sumber ini sudah usang (STALE).
     */
    public function tandaiUsang(SumberData $sumberData): SumberData
    {
        $sekarang = now('UTC');

        $sumberData->forceFill([
            'status_kebaruan' => StatusKebaruan::STALE,
            'diperbarui_pada' => $sekarang,
        ])->save();

        return $sumberData->refresh();
    }

    /**
     * Validasi rentang koordinat WGS 84 (Latitude -90..90, Longitude -180..180).
     *
     * @throws InvalidArgumentException
     */
    public function validasiKoordinat(float $latitude, float $longitude): void
    {
        if (! is_finite($latitude) || $latitude < -90.0 || $latitude > 90.0) {
            throw new InvalidArgumentException('Latitude harus berada di antara -90 dan 90.');
        }

        if (! is_finite($longitude) || $longitude < -180.0 || $longitude > 180.0) {
            throw new InvalidArgumentException('Longitude harus berada di antara -180 dan 180.');
        }
    }

    /**
     * Parse dan validasi atribut JSON opsional untuk kolom atribut_titik_panas.
     *
     * @return array<string|int, mixed>|null
     *
     * @throws InvalidArgumentException
     */
    public function parseAtributJson(mixed $raw): ?array
    {
        if ($raw === null) {
            return null;
        }

        if (is_array($raw)) {
            return $raw;
        }

        if (! is_string($raw)) {
            throw new InvalidArgumentException('Atribut tambahan harus berupa format JSON yang valid.');
        }

        $trimmed = trim($raw);
        if ($trimmed === '') {
            return null;
        }

        $decoded = json_decode($trimmed, true);

        if (json_last_error() !== JSON_ERROR_NONE || ! is_array($decoded)) {
            throw new InvalidArgumentException('Atribut tambahan harus berupa format JSON objek atau array yang valid.');
        }

        return $decoded;
    }

    /**
     * Siapkan daftar titik panas dari database untuk disinkronkan ke Peta Interaktif.
     *
     * @return array<int, array<string, mixed>>
     */
    public function dataPetaInteraktif(): array
    {
        $items = TitikPanas::query()
            ->with('sumber')
            ->denganKoordinat()
            ->orderByDesc('terdeteksi_pada')
            ->orderByDesc('titik_panas_id')
            ->get();

        $hasil = [];

        foreach ($items as $titik) {
            $koordinat = $titik->koordinat();

            if ($koordinat['latitude'] === null || $koordinat['longitude'] === null) {
                continue;
            }

            $sumber = $titik->sumber;
            $statusKebaruan = $sumber?->statusKebaruanEfektif() ?? StatusKebaruan::UNKNOWN;
            $atribut = is_array($titik->atribut_titik_panas) ? $titik->atribut_titik_panas : [];

            $kode = filled($titik->id_rekaman_eksternal)
                ? (string) $titik->id_rekaman_eksternal
                : 'TP-'.str_pad((string) $titik->titik_panas_id, 4, '0', STR_PAD_LEFT);

            $judul = $this->ekstrakStringAtribut($atribut, ['judul', 'nama', 'lokasi_nama'])
                ?? ($sumber ? 'Indikasi Titik Panas · '.$sumber->nama_sumber : 'Indikasi Titik Panas');

            $wilayah = $this->ekstrakStringAtribut($atribut, ['wilayah', 'kabupaten', 'daerah'])
                ?? 'Kawasan Pantauan';

            $satelit = $this->ekstrakStringAtribut($atribut, ['satelit', 'satellite', 'sensor'])
                ?? 'Input Manual';

            $suhu = $this->ekstrakStringAtribut($atribut, ['suhu_kecerahan', 'brightness', 'bright_ti4'])
                ?? '-';

            $terakhirDiambilText = $sumber?->terakhir_diambil_pada
                ? $sumber->terakhir_diambil_pada->copy()->timezone('Asia/Jakarta')->format('d M Y, H:i').' WIB'
                : 'Belum pernah dikonfirmasi';

            $terdeteksiText = $titik->terdeteksi_pada
                ? $titik->terdeteksi_pada->copy()->timezone('Asia/Jakarta')->format('d M Y, H:i').' WIB'
                : 'Tidak dicatat';

            $freshnessText = match ($statusKebaruan) {
                StatusKebaruan::FRESH => 'Segar (FRESH) · Dikonfirmasi '.$terakhirDiambilText,
                StatusKebaruan::STALE => 'Data Usang (STALE) · Terakhir '.$terakhirDiambilText,
                StatusKebaruan::UNKNOWN => 'Belum Dikonfirmasi (UNKNOWN) · Diperbarui '.$terakhirDiambilText,
            };

            $hasil[] = [
                'id' => 'hs-'.$titik->titik_panas_id,
                'titik_panas_id' => $titik->titik_panas_id,
                'layer' => 'hotspot',
                'kode' => $kode,
                'judul' => $judul,
                'wilayah' => $wilayah,
                'luas' => sprintf('%.5f, %.5f', $koordinat['latitude'], $koordinat['longitude']),
                'sumber' => $sumber?->nama_sumber ?? 'Sumber Tidak Diketahui',
                'provenance' => sprintf(
                    '%s · Deteksi: %s',
                    $sumber?->nama_penyedia ?? 'Admin RimbaWatch',
                    $terdeteksiText,
                ),
                'status' => 'Indikasi Awal',
                'status_kebaruan' => $statusKebaruan->value,
                'status_kebaruan_label' => $statusKebaruan->label(),
                'is_stale' => $statusKebaruan === StatusKebaruan::STALE,
                'freshness_text' => $freshnessText,
                'confidence' => $titik->nilai_keyakinan !== null
                    ? number_format((float) $titik->nilai_keyakinan, 3, '.', '')
                    : '-',
                'brightness' => $suhu,
                'satellite' => $satelit,
                'sumber_id' => $titik->sumber_id,
                'terakhir_diambil_pada' => $terakhirDiambilText,
                'waktu_impor' => $titik->terakhir_diimpor_pada
                    ? $titik->terakhir_diimpor_pada->copy()->timezone('Asia/Jakarta')->format('d M Y, H:i').' WIB'
                    : '-',
                'coords' => [$koordinat['latitude'], $koordinat['longitude']],
            ];
        }

        return $hasil;
    }

    private function normalisasiIdEksternal(mixed $nilai): ?string
    {
        if (! is_string($nilai)) {
            return null;
        }

        $trimmed = trim($nilai);

        return $trimmed === '' ? null : $trimmed;
    }

    private function parseTanggal(mixed $nilai): ?CarbonImmutable
    {
        if ($nilai === null || $nilai === '') {
            return null;
        }

        if ($nilai instanceof \DateTimeInterface) {
            return CarbonImmutable::instance($nilai)->utc();
        }

        return CarbonImmutable::parse((string) $nilai, config('app.timezone'))->utc();
    }

    /**
     * @throws ValidationException
     */
    private function pastikanTidakDuplikat(int $sumberId, ?string $idEksternal, ?int $kecualikanId = null): void
    {
        if ($idEksternal === null) {
            return;
        }

        $duplikat = TitikPanas::query()
            ->where('sumber_id', $sumberId)
            ->where('id_rekaman_eksternal', $idEksternal)
            ->when($kecualikanId !== null, fn ($q) => $q->where('titik_panas_id', '!=', $kecualikanId))
            ->exists();

        if ($duplikat) {
            throw ValidationException::withMessages([
                'id_rekaman_eksternal' => 'Kombinasi sumber data dan ID rekaman eksternal sudah terdaftar.',
            ]);
        }
    }

    /**
     * @param  array<string|int, mixed>  $atribut
     * @param  array<int, string>  $kunci
     */
    private function ekstrakStringAtribut(array $atribut, array $kunci): ?string
    {
        foreach ($kunci as $nama) {
            $nilai = $atribut[$nama] ?? null;

            if (is_string($nilai) && trim($nilai) !== '') {
                return trim($nilai);
            }

            if (is_int($nilai) || is_float($nilai)) {
                return (string) $nilai;
            }
        }

        return null;
    }
}
