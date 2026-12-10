<?php

namespace Tests\Feature\Service;

use App\Exceptions\HasilInspeksiTerkunciException;
use App\Models\BerkasMedia;
use App\Models\HasilInspeksi;
use App\Models\Pengguna;
use App\Models\Peran;
use App\Models\TugasInspeksi;
use App\Services\HasilInspeksiService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;
use RuntimeException;
use Tests\TestCase;

class HasilInspeksiServiceFotoTest extends TestCase
{
    use RefreshDatabase;

    private HasilInspeksiService $service;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');

        $this->service = $this->app->make(HasilInspeksiService::class);
    }

    public function test_melampirkan_satu_foto_ke_draf(): void
    {
        $tugas = TugasInspeksi::factory()->create();
        $petugas = $tugas->petugas;
        $hasil = $this->buatDraf($tugas, $petugas);
        $statusTugasAwal = $tugas->status_tugas;
        $statusLaporanAwal = $tugas->laporan->status_laporan;

        $media = $this->service->lampirkanFoto($tugas, $petugas, [
            $this->foto('bukti-lapangan.jpg'),
        ]);

        $this->assertCount(1, $media);

        $berkas = $media[0];

        $this->assertSame($petugas->pengguna_id, $berkas->diunggah_oleh);
        $this->assertSame('bukti-lapangan.jpg', $berkas->nama_file_asli);
        $this->assertSame('image/jpeg', $berkas->tipe_mime);
        $this->assertSame(BerkasMedia::AKSES_PRIVAT, $berkas->tingkat_akses);
        $this->assertGreaterThan(0, $berkas->ukuran_file_byte);
        $this->assertNotNull($berkas->checksum);
        $this->assertStringStartsWith('inspeksi/', $berkas->kunci_penyimpanan);

        $this->assertDatabaseHas('berkas_media', [
            'berkas_media_id' => $berkas->berkas_media_id,
            'diunggah_oleh' => $petugas->pengguna_id,
            'nama_file_asli' => 'bukti-lapangan.jpg',
            'tipe_mime' => 'image/jpeg',
            'tingkat_akses' => BerkasMedia::AKSES_PRIVAT,
        ]);
        $this->assertDatabaseHas('foto_hasil_inspeksi', [
            'hasil_id' => $hasil->hasil_id,
            'berkas_media_id' => $berkas->berkas_media_id,
            'urutan_tampilan' => 1,
        ]);

        Storage::disk('local')->assertExists($berkas->kunci_penyimpanan);

        $tugas->refresh();
        $this->assertSame($statusTugasAwal, $tugas->status_tugas);
        $this->assertSame($statusLaporanAwal, $tugas->laporan->status_laporan);
    }

    public function test_melampirkan_beberapa_foto_dalam_beberapa_panggilan_dengan_urutan_berurutan(): void
    {
        $tugas = TugasInspeksi::factory()->create();
        $petugas = $tugas->petugas;
        $hasil = $this->buatDraf($tugas, $petugas);

        $this->service->lampirkanFoto($tugas, $petugas, [
            $this->foto('foto-1.jpg'),
            $this->foto('foto-2.jpg'),
        ]);

        $this->service->lampirkanFoto($tugas, $petugas, [
            $this->foto('foto-3.jpg'),
            $this->foto('foto-4.jpg'),
            $this->foto('foto-5.jpg'),
        ]);

        $lampiran = $hasil->fresh()->berkasMedia;

        $this->assertCount(5, $lampiran);
        $this->assertSame([1, 2, 3, 4, 5], $lampiran->pluck('pivot.urutan_tampilan')->all());
        $this->assertSame([
            'foto-1.jpg',
            'foto-2.jpg',
            'foto-3.jpg',
            'foto-4.jpg',
            'foto-5.jpg',
        ], $lampiran->pluck('nama_file_asli')->all());
        $this->assertEqualsCanonicalizing(
            $lampiran->pluck('kunci_penyimpanan')->all(),
            Storage::disk('local')->allFiles(),
        );
    }

    public function test_menolak_petugas_lain_yang_tidak_ditugaskan(): void
    {
        $tugas = TugasInspeksi::factory()->create();
        $petugasLain = $this->penggunaPetugas();

        $this->buatDraf($tugas, $tugas->petugas);
        $this->harapkanDitolakOtorisasi($tugas, $petugasLain);
    }

    public function test_menolak_petugas_yang_ditugaskan_namun_nonaktif(): void
    {
        $petugasNonaktif = $this->penggunaPetugas(false);
        $tugas = TugasInspeksi::factory()->create([
            'ditugaskan_kepada' => $petugasNonaktif->pengguna_id,
        ]);

        $this->buatDraf($tugas, $petugasNonaktif);
        $this->harapkanDitolakOtorisasi($tugas, $petugasNonaktif);
    }

    public function test_menolak_pengguna_dengan_peran_selain_petugas_lapangan(): void
    {
        $tugas = TugasInspeksi::factory()->create();

        $this->buatDraf($tugas, $tugas->petugas);
        $this->harapkanDitolakOtorisasi($tugas, $this->penggunaPengawas());
    }

    public function test_menolak_foto_ketika_hasil_sudah_submitted(): void
    {
        $tugas = TugasInspeksi::factory()->create();
        $petugas = $tugas->petugas;

        $submitted = HasilInspeksi::factory()->create([
            'tugas_inspeksi_id' => $tugas->tugas_inspeksi_id,
            'diinspeksi_oleh' => $petugas->pengguna_id,
            'nomor_versi' => 1,
            'status_hasil' => HasilInspeksi::STATUS_SUBMITTED,
        ]);

        try {
            $this->service->lampirkanFoto($tugas, $petugas, [
                $this->foto('bukti.jpg'),
            ]);

            $this->fail('Pelampiran foto seharusnya ditolak untuk hasil SUBMITTED.');
        } catch (HasilInspeksiTerkunciException $exception) {
            $this->assertNotSame('', $exception->getMessage());
        }

        $this->assertDatabaseCount('berkas_media', 0);
        $this->assertDatabaseCount('foto_hasil_inspeksi', 0);
        $this->assertSame([], Storage::disk('local')->allFiles());

        $submitted->refresh();
        $this->assertSame(HasilInspeksi::STATUS_SUBMITTED, $submitted->status_hasil);
    }

    public function test_menolak_ketika_draf_hasil_belum_ada(): void
    {
        $tugas = TugasInspeksi::factory()->create();
        $petugas = $tugas->petugas;

        try {
            $this->service->lampirkanFoto($tugas, $petugas, [
                $this->foto('bukti.jpg'),
            ]);

            $this->fail('Pelampiran foto seharusnya ditolak bila hasil belum ada.');
        } catch (InvalidArgumentException $exception) {
            $this->assertNotSame('', $exception->getMessage());
        }

        $this->assertDatabaseCount('berkas_media', 0);
        $this->assertDatabaseCount('foto_hasil_inspeksi', 0);
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_menolak_jenis_dan_ukuran_file_tidak_valid(): void
    {
        $tugas = TugasInspeksi::factory()->create();
        $petugas = $tugas->petugas;

        $this->buatDraf($tugas, $petugas);

        $kasus = [
            'bukan berkas gambar' => UploadedFile::fake()->create('dokumen.pdf', 100, 'application/pdf'),
            'format gambar tidak didukung' => UploadedFile::fake()->create('animasi.gif', 100, 'image/gif'),
            'ukuran melebihi 5 MB' => $this->foto('besar.jpg', 5121),
        ];

        foreach ($kasus as $nama => $berkas) {
            try {
                $this->service->lampirkanFoto($tugas, $petugas, [$berkas]);

                $this->fail('Berkas seharusnya ditolak: '.$nama);
            } catch (ValidationException $exception) {
                $this->assertArrayHasKey('foto.0', $exception->errors(), $nama);
            }
        }

        try {
            $this->service->lampirkanFoto($tugas, $petugas, []);

            $this->fail('Daftar foto kosong seharusnya ditolak.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('foto', $exception->errors());
        }

        $this->assertDatabaseCount('berkas_media', 0);
        $this->assertDatabaseCount('foto_hasil_inspeksi', 0);
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_menolak_jumlah_foto_melebihi_batas_total(): void
    {
        $tugas = TugasInspeksi::factory()->create();
        $petugas = $tugas->petugas;
        $hasil = $this->buatDraf($tugas, $petugas);

        $this->service->lampirkanFoto($tugas, $petugas, [
            $this->foto('foto-1.jpg'),
            $this->foto('foto-2.jpg'),
            $this->foto('foto-3.jpg'),
            $this->foto('foto-4.jpg'),
        ]);

        try {
            $this->service->lampirkanFoto($tugas, $petugas, [
                $this->foto('foto-5.jpg'),
                $this->foto('foto-6.jpg'),
            ]);

            $this->fail('Total foto melebihi batas seharusnya ditolak.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('foto', $exception->errors());
        }

        $this->assertDatabaseCount('berkas_media', 4);
        $this->assertDatabaseCount('foto_hasil_inspeksi', 4);
        $this->assertSame(4, count(Storage::disk('local')->allFiles()));
        $this->assertSame(4, $hasil->fresh()->berkasMedia->count());
    }

    public function test_rollback_metadata_dan_file_baru_ketika_transaksi_gagal(): void
    {
        $tugas = TugasInspeksi::factory()->create();
        $petugas = $tugas->petugas;

        $this->buatDraf($tugas, $petugas);

        BerkasMedia::creating(function (): void {
            throw new RuntimeException('Simulasi kegagalan penyimpanan metadata.');
        });

        try {
            $this->service->lampirkanFoto($tugas, $petugas, [
                $this->foto('satu.jpg'),
                $this->foto('dua.jpg'),
            ]);

            $this->fail('Pelampiran foto seharusnya gagal dan di-rollback.');
        } catch (RuntimeException $exception) {
            $this->assertSame('Simulasi kegagalan penyimpanan metadata.', $exception->getMessage());
        }

        $this->assertDatabaseCount('berkas_media', 0);
        $this->assertDatabaseCount('foto_hasil_inspeksi', 0);
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_kegagalan_tidak_menghapus_berkas_lama_yang_masih_dipakai(): void
    {
        $tugas = TugasInspeksi::factory()->create();
        $petugas = $tugas->petugas;
        $hasil = $this->buatDraf($tugas, $petugas);

        Storage::disk('local')->put('inspeksi/lama.jpg', 'isi berkas lama');

        $lama = BerkasMedia::factory()->create([
            'diunggah_oleh' => $petugas->pengguna_id,
            'kunci_penyimpanan' => 'inspeksi/lama.jpg',
            'nama_file_asli' => 'lama.jpg',
        ]);

        $hasil->berkasMedia()->attach($lama->berkas_media_id, ['urutan_tampilan' => 1]);

        BerkasMedia::creating(function (): void {
            throw new RuntimeException('Simulasi kegagalan penyimpanan metadata.');
        });

        try {
            $this->service->lampirkanFoto($tugas, $petugas, [
                $this->foto('baru.jpg'),
            ]);

            $this->fail('Pelampiran foto seharusnya gagal dan di-rollback.');
        } catch (RuntimeException) {
            // Diharapkan.
        }

        Storage::disk('local')->assertExists('inspeksi/lama.jpg');
        $this->assertSame(['inspeksi/lama.jpg'], Storage::disk('local')->allFiles());

        $this->assertDatabaseHas('berkas_media', [
            'berkas_media_id' => $lama->berkas_media_id,
            'kunci_penyimpanan' => 'inspeksi/lama.jpg',
        ]);
        $this->assertDatabaseHas('foto_hasil_inspeksi', [
            'hasil_id' => $hasil->hasil_id,
            'berkas_media_id' => $lama->berkas_media_id,
            'urutan_tampilan' => 1,
        ]);
        $this->assertDatabaseCount('berkas_media', 1);
        $this->assertDatabaseCount('foto_hasil_inspeksi', 1);
    }

    private function buatDraf(TugasInspeksi $tugas, Pengguna $petugas): HasilInspeksi
    {
        return HasilInspeksi::factory()->create([
            'tugas_inspeksi_id' => $tugas->tugas_inspeksi_id,
            'diinspeksi_oleh' => $petugas->pengguna_id,
            'nomor_versi' => 1,
        ]);
    }

    /**
     * Berkas gambar palsu tanpa GD: mime dan ekstensi tetap jpg.
     */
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
            $this->service->lampirkanFoto($tugas, $petugas, [
                $this->foto('bukti.jpg'),
            ]);
        } catch (AuthorizationException $exception) {
            $this->assertNotSame('', $exception->getMessage());

            $this->assertDatabaseCount('berkas_media', 0);
            $this->assertDatabaseCount('foto_hasil_inspeksi', 0);
            $this->assertSame([], Storage::disk('local')->allFiles());

            return;
        }

        $this->fail('Pelampiran foto seharusnya ditolak.');
    }
}
