<?php

namespace Tests\Feature\Inspeksi;

use App\Models\BerkasMedia;
use App\Models\HasilInspeksi;
use App\Models\Laporan;
use App\Models\Pengguna;
use App\Models\Peran;
use App\Models\TugasInspeksi;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InspeksiBacaHttpTest extends TestCase
{
    use RefreshDatabase;

    private ?Laporan $laporanUji = null;

    public function test_guest_ditolak_untuk_semua_route_baca_inspeksi(): void
    {
        $petugas = $this->pengguna('Petugas Lapangan');
        $tugas = $this->tugasUntuk($petugas);

        $this->getJson('/inspeksi/tugas')->assertUnauthorized();
        $this->getJson("/inspeksi/tugas/{$tugas->tugas_inspeksi_id}")->assertUnauthorized();
        $this->getJson("/inspeksi/tugas/{$tugas->tugas_inspeksi_id}/hasil")->assertUnauthorized();
    }

    public function test_petugas_hanya_menerima_tugas_yang_ditugaskan_kepadanya(): void
    {
        $petugasA = $this->pengguna('Petugas Lapangan');
        $tugasA1 = $this->tugasUntuk($petugasA);
        $tugasA2 = $this->tugasUntuk($petugasA);

        $petugasB = $this->pengguna('Petugas Lapangan');
        $tugasB = $this->tugasUntuk($petugasB);

        $respons = $this->actingAs($petugasA)
            ->getJson('/inspeksi/tugas')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('meta.total', 2);

        $ids = collect($respons->json('data'))->pluck('tugas_inspeksi_id')->all();

        $this->assertEqualsCanonicalizing(
            [$tugasA1->tugas_inspeksi_id, $tugasA2->tugas_inspeksi_id],
            $ids,
        );
        $this->assertNotContains($tugasB->tugas_inspeksi_id, $ids);
    }

    public function test_petugas_dapat_membaca_detail_dan_riwayat_draft_serta_submitted(): void
    {
        $petugas = $this->pengguna('Petugas Lapangan');
        $tugas = $this->tugasUntuk($petugas);

        $this->hasilUntuk($tugas, 1, HasilInspeksi::STATUS_SUBMITTED);
        $draf = $this->hasilUntuk($tugas, 2, HasilInspeksi::STATUS_DRAFT);

        $media = BerkasMedia::factory()->create([
            'diunggah_oleh' => $petugas->pengguna_id,
        ]);
        $draf->berkasMedia()->attach($media->berkas_media_id, ['urutan_tampilan' => 1]);

        $this->actingAs($petugas)
            ->getJson("/inspeksi/tugas/{$tugas->tugas_inspeksi_id}")
            ->assertOk()
            ->assertJsonPath('data.tugas_inspeksi_id', $tugas->tugas_inspeksi_id)
            ->assertJsonPath('data.hasil_terbaru.nomor_versi', 2)
            ->assertJsonPath('data.hasil_terbaru.status_hasil', HasilInspeksi::STATUS_DRAFT);

        $respons = $this->actingAs($petugas)
            ->getJson("/inspeksi/tugas/{$tugas->tugas_inspeksi_id}/hasil")
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.nomor_versi', 2)
            ->assertJsonPath('data.0.status_hasil', HasilInspeksi::STATUS_DRAFT)
            ->assertJsonPath('data.0.jumlah_foto', 1)
            ->assertJsonPath('data.1.status_hasil', HasilInspeksi::STATUS_SUBMITTED);

        $isi = $respons->getContent();

        $this->assertStringNotContainsString($media->kunci_penyimpanan, $isi);
        $this->assertStringNotContainsString($media->nama_file_asli, $isi);
        $this->assertStringNotContainsString($media->checksum, $isi);
    }

    public function test_petugas_tidak_dapat_mengakses_tugas_dan_hasil_petugas_lain_via_url(): void
    {
        $petugasLain = $this->pengguna('Petugas Lapangan');
        $tugasLain = $this->tugasUntuk($petugasLain);
        $this->hasilUntuk($tugasLain, 1, HasilInspeksi::STATUS_DRAFT);

        $petugas = $this->pengguna('Petugas Lapangan');
        $this->tugasUntuk($petugas);

        $this->actingAs($petugas)
            ->getJson("/inspeksi/tugas/{$tugasLain->tugas_inspeksi_id}")
            ->assertForbidden();

        $this->actingAs($petugas)
            ->getJson("/inspeksi/tugas/{$tugasLain->tugas_inspeksi_id}/hasil")
            ->assertForbidden();
    }

    public function test_petugas_nonaktif_dan_peran_lain_ditolak(): void
    {
        $petugasNonaktif = $this->pengguna('Petugas Lapangan', aktif: false);
        $tugasNonaktif = $this->tugasUntuk($petugasNonaktif);

        foreach (['Admin', 'Masyarakat'] as $namaPeran) {
            $pengguna = $this->pengguna($namaPeran);

            $this->actingAs($pengguna)->getJson('/inspeksi/tugas')->assertForbidden();
            $this->actingAs($pengguna)
                ->getJson("/inspeksi/tugas/{$tugasNonaktif->tugas_inspeksi_id}")
                ->assertForbidden();
            $this->actingAs($pengguna)
                ->getJson("/inspeksi/tugas/{$tugasNonaktif->tugas_inspeksi_id}/hasil")
                ->assertForbidden();
        }

        $this->actingAs($petugasNonaktif)->getJson('/inspeksi/tugas')->assertForbidden();
        $this->actingAs($petugasNonaktif)
            ->getJson("/inspeksi/tugas/{$tugasNonaktif->tugas_inspeksi_id}")
            ->assertForbidden();
        $this->actingAs($petugasNonaktif)
            ->getJson("/inspeksi/tugas/{$tugasNonaktif->tugas_inspeksi_id}/hasil")
            ->assertForbidden();
    }

    public function test_pengawas_aktif_dapat_membaca_semua_tugas_tanpa_route_ubah(): void
    {
        $petugasA = $this->pengguna('Petugas Lapangan');
        $tugasA = $this->tugasUntuk($petugasA);
        $this->hasilUntuk($tugasA, 1, HasilInspeksi::STATUS_SUBMITTED);

        $petugasB = $this->pengguna('Petugas Lapangan');
        $tugasB = $this->tugasUntuk($petugasB);

        $pengawas = $this->pengguna('Pengawas');

        $respons = $this->actingAs($pengawas)
            ->getJson('/inspeksi/tugas')
            ->assertOk()
            ->assertJsonCount(2, 'data');

        $ids = collect($respons->json('data'))->pluck('tugas_inspeksi_id')->all();
        $this->assertEqualsCanonicalizing(
            [$tugasA->tugas_inspeksi_id, $tugasB->tugas_inspeksi_id],
            $ids,
        );

        $this->actingAs($pengawas)
            ->getJson("/inspeksi/tugas/{$tugasA->tugas_inspeksi_id}")
            ->assertOk();

        $this->actingAs($pengawas)
            ->getJson("/inspeksi/tugas/{$tugasA->tugas_inspeksi_id}/hasil")
            ->assertOk()
            ->assertJsonCount(1, 'data');

        // Tahap ini tidak membuka route ubah/kirim/revisi apa pun.
        $this->actingAs($pengawas)
            ->postJson("/inspeksi/tugas/{$tugasA->tugas_inspeksi_id}")
            ->assertStatus(405);
    }

    public function test_pengawas_nonaktif_ditolak(): void
    {
        $petugas = $this->pengguna('Petugas Lapangan');
        $tugas = $this->tugasUntuk($petugas);

        $pengawasNonaktif = $this->pengguna('Pengawas', aktif: false);

        $this->actingAs($pengawasNonaktif)->getJson('/inspeksi/tugas')->assertForbidden();
        $this->actingAs($pengawasNonaktif)
            ->getJson("/inspeksi/tugas/{$tugas->tugas_inspeksi_id}")
            ->assertForbidden();
        $this->actingAs($pengawasNonaktif)
            ->getJson("/inspeksi/tugas/{$tugas->tugas_inspeksi_id}/hasil")
            ->assertForbidden();
    }

    private function pengguna(string $namaPeran, bool $aktif = true): Pengguna
    {
        $peran = Peran::query()->firstOrCreate(
            ['nama_peran' => $namaPeran],
            ['deskripsi' => 'Peran '.$namaPeran.' untuk pengujian HTTP.'],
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

    private function hasilUntuk(
        TugasInspeksi $tugas,
        int $nomorVersi,
        string $status,
    ): HasilInspeksi {
        return HasilInspeksi::factory()->create([
            'tugas_inspeksi_id' => $tugas->tugas_inspeksi_id,
            'diinspeksi_oleh' => $tugas->ditugaskan_kepada,
            'nomor_versi' => $nomorVersi,
            'status_hasil' => $status,
        ]);
    }
}
