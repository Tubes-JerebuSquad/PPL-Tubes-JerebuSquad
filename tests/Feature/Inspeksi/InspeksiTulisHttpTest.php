<?php

namespace Tests\Feature\Inspeksi;

use App\Enums\KelasKeyakinan;
use App\Models\BerkasMedia;
use App\Models\HasilInspeksi;
use App\Models\Laporan;
use App\Models\Pengguna;
use App\Models\Peran;
use App\Models\TugasInspeksi;
use App\Support\WaktuInspeksi;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class InspeksiTulisHttpTest extends TestCase
{
    use RefreshDatabase;

    private ?Laporan $laporanUji = null;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
    }

    public function test_guest_ditolak_untuk_semua_route_tulis(): void
    {
        $petugas = $this->pengguna('Petugas Lapangan');
        $tugas = $this->tugasUntuk($petugas);

        $this->postJson($this->urlDraf($tugas), $this->dataDraf())->assertUnauthorized();
        $this->postJson($this->urlFoto($tugas), [])->assertUnauthorized();
        $this->postJson($this->urlKirim($tugas))->assertUnauthorized();
    }

    public function test_petugas_ditugaskan_dapat_menyimpan_dan_memperbarui_draf_tanpa_menambah_versi(): void
    {
        $petugas = $this->pengguna('Petugas Lapangan');
        $tugas = $this->tugasUntuk($petugas);

        $respons = $this->actingAs($petugas)
            ->postJson($this->urlDraf($tugas), $this->dataDraf())
            ->assertOk()
            ->assertJsonPath('data.status_hasil', HasilInspeksi::STATUS_DRAFT)
            ->assertJsonPath('data.nomor_versi', 1)
            ->assertJsonPath('data.jumlah_foto', 0);

        $hasilId = $respons->json('data.hasil_id');

        $this->actingAs($petugas)
            ->postJson($this->urlDraf($tugas), $this->dataDraf([
                'temuan' => 'Temuan draf diperbarui.',
            ]))
            ->assertOk()
            ->assertJsonPath('data.hasil_id', $hasilId)
            ->assertJsonPath('data.nomor_versi', 1)
            ->assertJsonPath('data.status_hasil', HasilInspeksi::STATUS_DRAFT)
            ->assertJsonPath('data.temuan', 'Temuan draf diperbarui.');

        $this->assertDatabaseCount('hasil_inspeksi', 1);
        $this->assertDatabaseHas('hasil_inspeksi', [
            'hasil_id' => $hasilId,
            'nomor_versi' => 1,
            'status_hasil' => HasilInspeksi::STATUS_DRAFT,
            'temuan' => 'Temuan draf diperbarui.',
        ]);
    }

    public function test_petugas_lain_nonaktif_dan_peran_lain_ditolak(): void
    {
        $petugas = $this->pengguna('Petugas Lapangan');
        $tugas = $this->tugasUntuk($petugas);
        $this->actingAs($petugas)->postJson($this->urlDraf($tugas), $this->dataDraf())->assertOk();

        $petugasLain = $this->pengguna('Petugas Lapangan');

        $this->actingAs($petugasLain)
            ->postJson($this->urlDraf($tugas), $this->dataDraf())
            ->assertForbidden();
        $this->kirimFoto($petugasLain, $tugas, [$this->foto('bukti.jpg')])->assertForbidden();
        $this->actingAs($petugasLain)->postJson($this->urlKirim($tugas))->assertForbidden();

        $petugasNonaktif = $this->pengguna('Petugas Lapangan', aktif: false);
        $tugasNonaktif = $this->tugasUntuk($petugasNonaktif);

        $this->actingAs($petugasNonaktif)
            ->postJson($this->urlDraf($tugasNonaktif), $this->dataDraf())
            ->assertForbidden();
        $this->kirimFoto($petugasNonaktif, $tugasNonaktif, [$this->foto('bukti.jpg')])
            ->assertForbidden();
        $this->actingAs($petugasNonaktif)
            ->postJson($this->urlKirim($tugasNonaktif))
            ->assertForbidden();

        foreach (['Pengawas', 'Admin', 'Masyarakat'] as $namaPeran) {
            $pengguna = $this->pengguna($namaPeran);

            $this->actingAs($pengguna)
                ->postJson($this->urlDraf($tugas), $this->dataDraf())
                ->assertForbidden();
            $this->kirimFoto($pengguna, $tugas, [$this->foto('bukti.jpg')])->assertForbidden();
            $this->actingAs($pengguna)->postJson($this->urlKirim($tugas))->assertForbidden();
        }
    }

    public function test_input_draf_tidak_valid_menghasilkan_422(): void
    {
        $petugas = $this->pengguna('Petugas Lapangan');
        $tugas = $this->tugasUntuk($petugas);

        $this->actingAs($petugas)
            ->postJson($this->urlDraf($tugas), [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['temuan', 'kelas_keyakinan', 'diinspeksi_pada']);

        $this->actingAs($petugas)
            ->postJson($this->urlDraf($tugas), $this->dataDraf([
                'kelas_keyakinan' => 'SANGAT_YAKIN',
            ]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['kelas_keyakinan']);

        $this->actingAs($petugas)
            ->postJson($this->urlDraf($tugas), $this->dataDraf([
                'latitude' => 91,
            ]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['latitude']);
    }

    public function test_waktu_inspeksi_masa_depan_ditolak_backend_untuk_pembuatan_dan_pembaruan_draf(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 12, 19, 7, 30, 45, 'UTC')); // 14:30 WIB

        $petugas = $this->pengguna('Petugas Lapangan');
        $tugas = $this->tugasUntuk($petugas);

        // Request dimanipulasi langsung ke endpoint: tanggal besok ditolak.
        $this->actingAs($petugas)
            ->postJson($this->urlDraf($tugas), $this->dataDraf([
                'diinspeksi_pada' => '2026-12-20T08:00',
            ]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors([
                'diinspeksi_pada' => WaktuInspeksi::PESAN_MELEBIHI_WAKTU_INI,
            ]);

        $this->assertDatabaseCount('hasil_inspeksi', 0);

        // Waktu lampau disimpan dalam UTC.
        $this->actingAs($petugas)
            ->postJson($this->urlDraf($tugas), $this->dataDraf([
                'diinspeksi_pada' => '2026-12-19T14:29',
            ]))
            ->assertOk()
            ->assertJsonPath('data.diinspeksi_pada', '2026-12-19T07:29:00+00:00');

        $this->assertDatabaseHas('hasil_inspeksi', [
            'diinspeksi_pada' => '2026-12-19 07:29:00',
            'temuan' => 'Ditemukan bekas pembakaran selebar dua meter.',
        ]);

        // Pembaruan draf dengan waktu satu menit ke depan ditolak dan draf lama utuh.
        $this->actingAs($petugas)
            ->postJson($this->urlDraf($tugas), $this->dataDraf([
                'diinspeksi_pada' => '2026-12-19T14:31',
                'temuan' => 'Tidak boleh tersimpan.',
            ]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors([
                'diinspeksi_pada' => WaktuInspeksi::PESAN_MELEBIHI_WAKTU_INI,
            ]);

        $this->assertDatabaseCount('hasil_inspeksi', 1);
        $this->assertDatabaseMissing('hasil_inspeksi', [
            'temuan' => 'Tidak boleh tersimpan.',
        ]);
        $this->assertDatabaseHas('hasil_inspeksi', [
            'diinspeksi_pada' => '2026-12-19 07:29:00',
            'temuan' => 'Ditemukan bekas pembakaran selebar dua meter.',
            'status_hasil' => HasilInspeksi::STATUS_DRAFT,
        ]);
    }

    public function test_unggah_foto_berhasil_dan_total_maksimal_lima(): void
    {
        $petugas = $this->pengguna('Petugas Lapangan');
        $tugas = $this->tugasUntuk($petugas);
        $this->actingAs($petugas)->postJson($this->urlDraf($tugas), $this->dataDraf())->assertOk();

        $pertama = $this->kirimFoto($petugas, $tugas, [$this->foto('bukti-1.jpg')])
            ->assertCreated()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('meta.jumlah_foto', 1);

        $media = BerkasMedia::query()->firstOrFail();
        $ringkasan = $pertama->json('data.0');

        $this->assertArrayHasKey('berkas_media_id', $ringkasan);
        $this->assertArrayNotHasKey('kunci_penyimpanan', $ringkasan);
        $this->assertArrayNotHasKey('nama_file_asli', $ringkasan);
        $this->assertArrayNotHasKey('checksum', $ringkasan);
        $this->assertStringNotContainsString($media->kunci_penyimpanan, $pertama->getContent());

        $this->kirimFoto($petugas, $tugas, [
            $this->foto('bukti-2.jpg'),
            $this->foto('bukti-3.jpg'),
            $this->foto('bukti-4.jpg'),
            $this->foto('bukti-5.jpg'),
        ])
            ->assertCreated()
            ->assertJsonCount(4, 'data')
            ->assertJsonPath('meta.jumlah_foto', 5);

        $this->kirimFoto($petugas, $tugas, [$this->foto('bukti-6.jpg')])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['foto']);

        $this->assertDatabaseCount('berkas_media', 5);
        $this->assertSame(5, DB::table('foto_hasil_inspeksi')->count());
    }

    public function test_hasil_belum_ada_tidak_dapat_menerima_foto_atau_dikirim(): void
    {
        $petugas = $this->pengguna('Petugas Lapangan');
        $tugas = $this->tugasUntuk($petugas);

        $this->kirimFoto($petugas, $tugas, [$this->foto('bukti.jpg')])->assertForbidden();

        $this->actingAs($petugas)
            ->postJson($this->urlKirim($tugas))
            ->assertStatus(422)
            ->assertJsonPath(
                'message',
                'Belum ada hasil inspeksi yang dapat dikirim; simpan draf terlebih dahulu.',
            );

        $this->assertDatabaseCount('hasil_inspeksi', 0);
        $this->assertDatabaseCount('berkas_media', 0);
    }

    public function test_draf_dapat_dikirim_menjadi_submitted_tanpa_versi_baru(): void
    {
        $petugas = $this->pengguna('Petugas Lapangan');
        $tugas = $this->tugasUntuk($petugas);

        $draf = $this->actingAs($petugas)
            ->postJson($this->urlDraf($tugas), $this->dataDraf())
            ->assertOk()
            ->json('data');

        $this->actingAs($petugas)
            ->postJson($this->urlKirim($tugas))
            ->assertOk()
            ->assertJsonPath('data.hasil_id', $draf['hasil_id'])
            ->assertJsonPath('data.nomor_versi', 1)
            ->assertJsonPath('data.status_hasil', HasilInspeksi::STATUS_SUBMITTED);

        $this->assertDatabaseCount('hasil_inspeksi', 1);
        $this->assertDatabaseHas('hasil_inspeksi', [
            'hasil_id' => $draf['hasil_id'],
            'nomor_versi' => 1,
            'status_hasil' => HasilInspeksi::STATUS_SUBMITTED,
        ]);

        $this->actingAs($petugas)
            ->getJson("/inspeksi/tugas/{$tugas->tugas_inspeksi_id}/hasil")
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.hasil_id', $draf['hasil_id'])
            ->assertJsonPath('data.0.nomor_versi', 1)
            ->assertJsonPath('data.0.status_hasil', HasilInspeksi::STATUS_SUBMITTED);
    }

    public function test_pengiriman_ulang_ditolak_dengan_409(): void
    {
        $petugas = $this->pengguna('Petugas Lapangan');
        $tugas = $this->tugasUntuk($petugas);

        $this->actingAs($petugas)->postJson($this->urlDraf($tugas), $this->dataDraf())->assertOk();
        $this->actingAs($petugas)->postJson($this->urlKirim($tugas))->assertOk();

        $this->actingAs($petugas)
            ->postJson($this->urlKirim($tugas))
            ->assertStatus(409)
            ->assertJsonPath('message', 'Hasil inspeksi sudah dikirim dan tidak dapat diubah.');

        $this->assertDatabaseCount('hasil_inspeksi', 1);
        $this->assertDatabaseHas('hasil_inspeksi', [
            'nomor_versi' => 1,
            'status_hasil' => HasilInspeksi::STATUS_SUBMITTED,
        ]);
    }

    public function test_setelah_submitted_draf_dan_foto_tidak_dapat_diubah(): void
    {
        $petugas = $this->pengguna('Petugas Lapangan');
        $tugas = $this->tugasUntuk($petugas);

        $this->actingAs($petugas)->postJson($this->urlDraf($tugas), $this->dataDraf())->assertOk();
        $this->actingAs($petugas)->postJson($this->urlKirim($tugas))->assertOk();

        $this->actingAs($petugas)
            ->postJson($this->urlDraf($tugas), $this->dataDraf([
                'temuan' => 'Percobaan mengubah hasil terkirim.',
            ]))
            ->assertForbidden();

        $this->kirimFoto($petugas, $tugas, [$this->foto('bukti.jpg')])->assertForbidden();

        $this->assertDatabaseCount('hasil_inspeksi', 1);
        $this->assertDatabaseHas('hasil_inspeksi', [
            'nomor_versi' => 1,
            'status_hasil' => HasilInspeksi::STATUS_SUBMITTED,
        ]);
        $this->assertDatabaseCount('berkas_media', 0);
    }

    public function test_status_tugas_laporan_dan_peristiwa_tidak_berubah(): void
    {
        $petugas = $this->pengguna('Petugas Lapangan');
        $tugas = $this->tugasUntuk($petugas);
        $laporan = $tugas->laporan;

        $statusTugasAwal = $tugas->status_tugas;
        $statusLaporanAwal = $laporan->status_laporan;
        $peristiwaAwal = DB::table('peristiwa_laporan')
            ->where('laporan_id', $laporan->laporan_id)
            ->count();

        $this->actingAs($petugas)->postJson($this->urlDraf($tugas), $this->dataDraf())->assertOk();
        $this->kirimFoto($petugas, $tugas, [$this->foto('bukti.jpg')])->assertCreated();
        $this->actingAs($petugas)->postJson($this->urlKirim($tugas))->assertOk();

        $tugas->refresh();
        $laporan->refresh();

        $this->assertSame($statusTugasAwal, $tugas->status_tugas);
        $this->assertNull($tugas->diselesaikan_pada);
        $this->assertSame($statusLaporanAwal, $laporan->status_laporan);
        $this->assertSame(
            $peristiwaAwal,
            DB::table('peristiwa_laporan')->where('laporan_id', $laporan->laporan_id)->count(),
        );
    }

    public function test_riwayat_hasil_tidak_membocorkan_metadata_berkas_privat(): void
    {
        $petugas = $this->pengguna('Petugas Lapangan');
        $tugas = $this->tugasUntuk($petugas);

        $this->actingAs($petugas)->postJson($this->urlDraf($tugas), $this->dataDraf())->assertOk();
        $this->kirimFoto($petugas, $tugas, [$this->foto('bukti-rahasia.jpg')])->assertCreated();

        $media = BerkasMedia::query()->firstOrFail();

        $respons = $this->actingAs($petugas)
            ->getJson("/inspeksi/tugas/{$tugas->tugas_inspeksi_id}/hasil")
            ->assertOk()
            ->assertJsonPath('data.0.jumlah_foto', 1);

        $isi = $respons->getContent();

        $this->assertStringNotContainsString($media->kunci_penyimpanan, $isi);
        $this->assertStringNotContainsString($media->nama_file_asli, $isi);
        $this->assertStringNotContainsString((string) $media->checksum, $isi);
        $this->assertStringNotContainsString('kunci_penyimpanan', $isi);
        $this->assertStringNotContainsString('nama_file_asli', $isi);
        $this->assertStringNotContainsString('checksum', $isi);
    }

    private function urlDraf(TugasInspeksi $tugas): string
    {
        return "/inspeksi/tugas/{$tugas->tugas_inspeksi_id}/draf";
    }

    private function urlFoto(TugasInspeksi $tugas): string
    {
        return "/inspeksi/tugas/{$tugas->tugas_inspeksi_id}/foto";
    }

    private function urlKirim(TugasInspeksi $tugas): string
    {
        return "/inspeksi/tugas/{$tugas->tugas_inspeksi_id}/kirim";
    }

    /**
     * @param  array<int, UploadedFile>  $foto
     */
    private function kirimFoto(Pengguna $pengguna, TugasInspeksi $tugas, array $foto): TestResponse
    {
        return $this->actingAs($pengguna)->post(
            $this->urlFoto($tugas),
            ['foto' => $foto],
            ['Accept' => 'application/json'],
        );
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
            'kelas_keyakinan' => KelasKeyakinan::CONFIRMED->value,
            'rekomendasi' => 'Lakukan patroli lanjutan.',
            'diinspeksi_pada' => now()->subHour()->toDateTimeString(),
            'latitude' => -0.7893,
            'longitude' => 113.9213,
        ], $override);
    }

    private function foto(string $nama, int $ukuranKb = 100): UploadedFile
    {
        return UploadedFile::fake()->create($nama, $ukuranKb, 'image/jpeg');
    }

    private function pengguna(string $namaPeran, bool $aktif = true): Pengguna
    {
        $peran = Peran::query()->firstOrCreate(
            ['nama_peran' => $namaPeran],
            ['deskripsi' => 'Peran '.$namaPeran.' untuk pengujian HTTP tulis.'],
        );

        return Pengguna::factory()->create([
            'peran_id' => $peran->peran_id,
            'status_akun' => $aktif ? Pengguna::STATUS_AKTIF : Pengguna::STATUS_NONAKTIF,
        ]);
    }

    private function tugasUntuk(Pengguna $petugas): TugasInspeksi
    {
        $this->laporanUji ??= Laporan::factory()->create();

        return TugasInspeksi::factory()->untukPetugas($petugas)->create([
            'laporan_id' => $this->laporanUji->laporan_id,
        ]);
    }
}
