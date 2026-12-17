<?php

namespace Tests\Feature\Service;

use App\Enums\KelasKeyakinan;
use App\Enums\StatusHasilInspeksi;
use App\Exceptions\HasilInspeksiTerkunciException;
use App\Models\HasilInspeksi;
use App\Models\Pengguna;
use App\Models\Peran;
use App\Models\TugasInspeksi;
use App\Services\HasilInspeksiService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use InvalidArgumentException;
use Tests\TestCase;

class HasilInspeksiServiceKirimTest extends TestCase
{
    use RefreshDatabase;

    private HasilInspeksiService $service;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');

        $this->service = $this->app->make(HasilInspeksiService::class);
    }

    public function test_mengirim_draf_berhasil_dan_mengunci_hasil(): void
    {
        $tugas = TugasInspeksi::factory()->create();
        $petugas = $tugas->petugas;
        $laporan = $tugas->laporan;

        $hasil = $this->service->simpanDraf($tugas, $petugas, $this->dataDraf());
        $media = $this->service->lampirkanFoto($tugas, $petugas, [
            $this->foto('bukti-lapangan.jpg'),
        ]);

        $statusTugasAwal = $tugas->status_tugas;
        $statusLaporanAwal = $laporan->status_laporan;
        $temuanAwal = $hasil->temuan;
        $fotoIdsAwal = $hasil->berkasMedia()->pluck('berkas_media.berkas_media_id')->all();

        $dikirim = $this->service->kirimHasil($tugas, $petugas);

        $this->assertSame($hasil->hasil_id, $dikirim->hasil_id);
        $this->assertSame(1, $dikirim->nomor_versi);
        $this->assertSame(StatusHasilInspeksi::SUBMITTED, $dikirim->statusHasilEnum());
        $this->assertSame($temuanAwal, $dikirim->temuan);
        $this->assertSame(
            $fotoIdsAwal,
            $dikirim->berkasMedia()->pluck('berkas_media.berkas_media_id')->all(),
        );
        $this->assertSame([$media[0]->berkas_media_id], $fotoIdsAwal);

        $this->assertDatabaseHas('hasil_inspeksi', [
            'hasil_id' => $hasil->hasil_id,
            'nomor_versi' => 1,
            'status_hasil' => StatusHasilInspeksi::SUBMITTED->value,
            'temuan' => $temuanAwal,
        ]);
        $this->assertDatabaseCount('hasil_inspeksi', 1);

        $tugas->refresh();
        $laporan->refresh();

        $this->assertSame($statusTugasAwal, $tugas->status_tugas);
        $this->assertNull($tugas->diselesaikan_pada);
        $this->assertSame($statusLaporanAwal, $laporan->status_laporan);
        $this->assertDatabaseCount('peristiwa_laporan', 0);
    }

    public function test_draf_tanpa_foto_tetap_dapat_dikirim(): void
    {
        $tugas = TugasInspeksi::factory()->create();
        $petugas = $tugas->petugas;

        $hasil = $this->service->simpanDraf($tugas, $petugas, $this->dataDraf());

        $this->assertDatabaseCount('berkas_media', 0);

        $dikirim = $this->service->kirimHasil($tugas, $petugas);

        $this->assertSame($hasil->hasil_id, $dikirim->hasil_id);
        $this->assertSame(StatusHasilInspeksi::SUBMITTED, $dikirim->statusHasilEnum());
    }

    public function test_menolak_petugas_lain_yang_tidak_ditugaskan(): void
    {
        $tugas = TugasInspeksi::factory()->create();

        $this->harapkanDitolakOtorisasi($tugas, $this->penggunaPetugas());
    }

    public function test_menolak_petugas_yang_ditugaskan_namun_nonaktif(): void
    {
        $petugasNonaktif = $this->penggunaPetugas(false);
        $tugas = TugasInspeksi::factory()->create([
            'ditugaskan_kepada' => $petugasNonaktif->pengguna_id,
        ]);

        $this->harapkanDitolakOtorisasi($tugas, $petugasNonaktif);
    }

    public function test_menolak_pengguna_dengan_peran_selain_petugas_lapangan(): void
    {
        $tugas = TugasInspeksi::factory()->create();

        $this->harapkanDitolakOtorisasi($tugas, $this->penggunaPengawas());
    }

    public function test_menolak_ketika_belum_ada_hasil(): void
    {
        $tugas = TugasInspeksi::factory()->create();
        $petugas = $tugas->petugas;

        try {
            $this->service->kirimHasil($tugas, $petugas);

            $this->fail('Pengiriman seharusnya ditolak bila belum ada hasil.');
        } catch (InvalidArgumentException $exception) {
            $this->assertNotSame('', $exception->getMessage());
        }

        $this->assertDatabaseCount('hasil_inspeksi', 0);
    }

    public function test_menolak_pengiriman_ulang_ketika_sudah_submitted(): void
    {
        $tugas = TugasInspeksi::factory()->create();
        $petugas = $tugas->petugas;

        $hasil = $this->service->simpanDraf($tugas, $petugas, $this->dataDraf());
        $this->service->kirimHasil($tugas, $petugas);

        try {
            $this->service->kirimHasil($tugas, $petugas);

            $this->fail('Pengiriman ulang seharusnya ditolak.');
        } catch (HasilInspeksiTerkunciException $exception) {
            $this->assertNotSame('', $exception->getMessage());
        }

        $this->assertDatabaseCount('hasil_inspeksi', 1);

        $hasil->refresh();

        $this->assertSame(1, $hasil->nomor_versi);
        $this->assertSame(StatusHasilInspeksi::SUBMITTED, $hasil->statusHasilEnum());
    }

    public function test_hasil_dan_foto_terkunci_setelah_dikirim(): void
    {
        $tugas = TugasInspeksi::factory()->create();
        $petugas = $tugas->petugas;

        $hasil = $this->service->simpanDraf($tugas, $petugas, $this->dataDraf());
        $this->service->lampirkanFoto($tugas, $petugas, [$this->foto('bukti.jpg')]);

        $this->service->kirimHasil($tugas, $petugas);

        $temuanTerkunci = $hasil->refresh()->temuan;
        $jumlahMediaTerkunci = DB::table('berkas_media')->count();
        $fileTersimpan = Storage::disk('local')->allFiles();

        try {
            $this->service->simpanDraf($tugas, $petugas, $this->dataDraf([
                'temuan' => 'Percobaan mengubah hasil yang sudah dikirim.',
            ]));

            $this->fail('Draf seharusnya terkunci setelah hasil dikirim.');
        } catch (HasilInspeksiTerkunciException $exception) {
            $this->assertNotSame('', $exception->getMessage());
        }

        try {
            $this->service->lampirkanFoto($tugas, $petugas, [$this->foto('tambahan.jpg')]);

            $this->fail('Foto seharusnya terkunci setelah hasil dikirim.');
        } catch (HasilInspeksiTerkunciException $exception) {
            $this->assertNotSame('', $exception->getMessage());
        }

        $hasil->refresh();

        $this->assertSame(StatusHasilInspeksi::SUBMITTED, $hasil->statusHasilEnum());
        $this->assertSame($temuanTerkunci, $hasil->temuan);
        $this->assertSame(1, $hasil->nomor_versi);
        $this->assertSame($jumlahMediaTerkunci, DB::table('berkas_media')->count());
        $this->assertSame($fileTersimpan, Storage::disk('local')->allFiles());
    }

    public function test_menolak_data_hasil_tidak_lengkap_atau_tidak_valid(): void
    {
        $tugas = TugasInspeksi::factory()->create();
        $petugas = $tugas->petugas;

        $hasil = HasilInspeksi::factory()->create([
            'tugas_inspeksi_id' => $tugas->tugas_inspeksi_id,
            'diinspeksi_oleh' => $petugas->pengguna_id,
            'nomor_versi' => 1,
            'temuan' => '   ',
        ]);

        try {
            $this->service->kirimHasil($tugas, $petugas);

            $this->fail('Temuan kosong seharusnya ditolak.');
        } catch (InvalidArgumentException $exception) {
            $this->assertNotSame('', $exception->getMessage());
        }

        $this->assertDatabaseHas('hasil_inspeksi', [
            'hasil_id' => $hasil->hasil_id,
            'status_hasil' => StatusHasilInspeksi::DRAFT->value,
        ]);

        DB::table('hasil_inspeksi')
            ->where('hasil_id', $hasil->hasil_id)
            ->update(['kelas_keyakinan' => 'TIDAK_VALID']);

        try {
            $this->service->kirimHasil($tugas, $petugas);

            $this->fail('Kelas keyakinan tidak valid seharusnya ditolak.');
        } catch (InvalidArgumentException $exception) {
            $this->assertNotSame('', $exception->getMessage());
        }

        $this->assertDatabaseHas('hasil_inspeksi', [
            'hasil_id' => $hasil->hasil_id,
            'status_hasil' => StatusHasilInspeksi::DRAFT->value,
            'kelas_keyakinan' => 'TIDAK_VALID',
        ]);
        $this->assertDatabaseCount('hasil_inspeksi', 1);
    }

    /**
     * @param  array<string, mixed>  $override
     * @return array<string, mixed>
     */
    private function dataDraf(array $override = []): array
    {
        return array_merge([
            'temuan' => 'Ditemukan bekas pembakaran selebar dua meter.',
            'interpretasi' => 'Indikasi kuat aktivitas pembukaan lahan.',
            'kelas_keyakinan' => KelasKeyakinan::STRONG_INDICATION,
            'rekomendasi' => 'Lakukan patroli lanjutan.',
            'diinspeksi_pada' => now()->subHour(),
            'latitude' => -0.7893,
            'longitude' => 113.9213,
        ], $override);
    }

    private function foto(string $nama, int $ukuranKb = 100): UploadedFile
    {
        return UploadedFile::fake()->create($nama, $ukuranKb, 'image/jpeg');
    }

    private function penggunaPetugas(bool $aktif = true): Pengguna
    {
        $peranId = Peran::query()->where('nama_peran', 'Petugas Lapangan')->value('peran_id')
            ?? Peran::factory()->petugasLapangan()->create()->peran_id;

        return Pengguna::factory()->create([
            'peran_id' => $peranId,
            'status_akun' => $aktif ? Pengguna::STATUS_AKTIF : Pengguna::STATUS_NONAKTIF,
        ]);
    }

    private function penggunaPengawas(): Pengguna
    {
        $peranId = Peran::query()->where('nama_peran', 'Pengawas')->value('peran_id')
            ?? Peran::factory()->pengawas()->create()->peran_id;

        return Pengguna::factory()->create(['peran_id' => $peranId]);
    }

    private function harapkanDitolakOtorisasi(TugasInspeksi $tugas, Pengguna $petugas): void
    {
        try {
            $this->service->kirimHasil($tugas, $petugas);
        } catch (AuthorizationException $exception) {
            $this->assertNotSame('', $exception->getMessage());

            return;
        }

        $this->fail('Pengiriman seharusnya ditolak.');
    }
}
