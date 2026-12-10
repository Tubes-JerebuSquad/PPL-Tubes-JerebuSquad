<?php

namespace Tests\Feature\Model;

use App\Enums\KelasKeyakinan;
use App\Models\BerkasMedia;
use App\Models\HasilInspeksi;
use App\Models\Laporan;
use App\Models\Pengguna;
use App\Models\Peran;
use App\Models\TugasInspeksi;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InspeksiRelasiTest extends TestCase
{
    use RefreshDatabase;

    public function test_factory_membuat_tugas_inspeksi_dan_relasinya(): void
    {
        $tugas = TugasInspeksi::factory()->create();

        $this->assertDatabaseHas('tugas_inspeksi', [
            'tugas_inspeksi_id' => $tugas->tugas_inspeksi_id,
            'status_tugas' => TugasInspeksi::STATUS_ASSIGNED,
        ]);
        $this->assertSame('tugas_inspeksi_id', $tugas->getRouteKeyName());
        $this->assertInstanceOf(Laporan::class, $tugas->laporan);
        $this->assertInstanceOf(Pengguna::class, $tugas->petugas);
        $this->assertInstanceOf(Pengguna::class, $tugas->pemberiTugas);
        $this->assertTrue($tugas->petugas->isPetugasLapangan());
        $this->assertTrue($tugas->pemberiTugas->isPengawas());
    }

    public function test_laporan_memiliki_relasi_ke_tugas_inspeksi_dan_tugas_terbaru(): void
    {
        $pelapor = Pengguna::factory()->masyarakat()->create();
        $laporan = Laporan::factory()->create(['pelapor_id' => $pelapor->pengguna_id]);
        $petugas = Pengguna::factory()->petugasLapangan()->create();
        $pengawas = Pengguna::factory()->pengawas()->create();

        $tugasLama = TugasInspeksi::factory()->create([
            'laporan_id' => $laporan->laporan_id,
            'ditugaskan_kepada' => $petugas->pengguna_id,
            'ditugaskan_oleh' => $pengawas->pengguna_id,
            'ditugaskan_pada' => now()->subDay(),
        ]);

        $tugasBaru = TugasInspeksi::factory()->dalamProses()->create([
            'laporan_id' => $laporan->laporan_id,
            'ditugaskan_kepada' => $petugas->pengguna_id,
            'ditugaskan_oleh' => $pengawas->pengguna_id,
            'ditugaskan_pada' => now(),
        ]);

        $this->assertCount(2, $laporan->tugasInspeksi);
        $this->assertSame($tugasBaru->tugas_inspeksi_id, $laporan->tugasInspeksi->first()->tugas_inspeksi_id);
        $this->assertSame($tugasLama->tugas_inspeksi_id, $laporan->tugasInspeksi->last()->tugas_inspeksi_id);
        $this->assertSame($tugasBaru->tugas_inspeksi_id, $laporan->tugasInspeksiTerbaru?->tugas_inspeksi_id);
    }

    public function test_pengguna_memiliki_relasi_tugas_dan_hasil_inspeksi(): void
    {
        $peranPetugas = Peran::factory()->petugasLapangan()->create();
        $petugas = Pengguna::factory()->create(['peran_id' => $peranPetugas->peran_id]);
        $pengawas = Pengguna::factory()->pengawas()->create();

        $tugas = TugasInspeksi::factory()->create([
            'ditugaskan_kepada' => $petugas->pengguna_id,
            'ditugaskan_oleh' => $pengawas->pengguna_id,
        ]);

        $hasil = HasilInspeksi::factory()->create([
            'tugas_inspeksi_id' => $tugas->tugas_inspeksi_id,
            'diinspeksi_oleh' => $petugas->pengguna_id,
        ]);

        $this->assertCount(1, $petugas->tugasInspeksiDiterima);
        $this->assertCount(1, $pengawas->tugasInspeksiDiberikan);
        $this->assertCount(1, $petugas->hasilInspeksi);
        $this->assertSame($hasil->hasil_id, $petugas->hasilInspeksi->first()->hasil_id);
    }

    public function test_hasil_inspeksi_memiliki_cast_kelas_keyakinan_koordinat_dan_versioning(): void
    {
        $tugas = TugasInspeksi::factory()->create();

        $versi1 = HasilInspeksi::factory()
            ->versi(1)
            ->keyakinan(KelasKeyakinan::STRONG_INDICATION)
            ->create(['tugas_inspeksi_id' => $tugas->tugas_inspeksi_id]);

        $versi2 = HasilInspeksi::factory()
            ->versi(2)
            ->tanpaLokasi()
            ->keyakinan(KelasKeyakinan::CONFIRMED)
            ->create(['tugas_inspeksi_id' => $tugas->tugas_inspeksi_id]);

        $this->assertSame('hasil_id', $versi1->getRouteKeyName());
        $this->assertSame(KelasKeyakinan::STRONG_INDICATION, $versi1->kelas_keyakinan);
        $this->assertSame(KelasKeyakinan::CONFIRMED, $versi2->kelas_keyakinan);
        $this->assertSame(HasilInspeksi::STATUS_DRAFT, $versi1->status_hasil);

        $koordinat1 = $versi1->koordinat();
        $this->assertNotNull($koordinat1['latitude']);
        $this->assertNotNull($koordinat1['longitude']);

        $koordinat2 = $versi2->koordinat();
        $this->assertNull($koordinat2['latitude']);
        $this->assertNull($koordinat2['longitude']);

        $this->assertCount(2, $tugas->hasilInspeksi);
        $this->assertSame(2, $tugas->hasilInspeksi->first()->nomor_versi);
        $this->assertSame($versi2->hasil_id, $tugas->hasilTerbaru?->hasil_id);
    }

    public function test_kombinasi_tugas_dan_nomor_versi_hasil_inspeksi_bersifat_unik(): void
    {
        $tugas = TugasInspeksi::factory()->create();

        HasilInspeksi::factory()->versi(1)->create([
            'tugas_inspeksi_id' => $tugas->tugas_inspeksi_id,
        ]);

        $this->expectException(QueryException::class);

        HasilInspeksi::factory()->versi(1)->create([
            'tugas_inspeksi_id' => $tugas->tugas_inspeksi_id,
        ]);
    }

    public function test_hasil_inspeksi_berelasi_banyak_ke_banyak_dengan_berkas_media(): void
    {
        $hasil = HasilInspeksi::factory()->create();
        $pengunggah = $hasil->petugas;

        $fotoKedua = BerkasMedia::factory()->create([
            'diunggah_oleh' => $pengunggah->pengguna_id,
            'nama_file_asli' => 'foto-kedua.jpg',
        ]);
        $fotoPertama = BerkasMedia::factory()->create([
            'diunggah_oleh' => $pengunggah->pengguna_id,
            'nama_file_asli' => 'foto-pertama.jpg',
        ]);

        $hasil->berkasMedia()->attach([
            $fotoKedua->berkas_media_id => ['urutan_tampilan' => 2],
            $fotoPertama->berkas_media_id => ['urutan_tampilan' => 1],
        ]);

        $hasil->load('berkasMedia');

        $this->assertCount(2, $hasil->berkasMedia);
        $this->assertSame('foto-pertama.jpg', $hasil->berkasMedia->first()->nama_file_asli);
        $this->assertSame(1, $hasil->berkasMedia->first()->pivot->urutan_tampilan);
        $this->assertSame('foto-kedua.jpg', $hasil->berkasMedia->last()->nama_file_asli);
        $this->assertSame(2, $hasil->berkasMedia->last()->pivot->urutan_tampilan);

        $this->assertCount(1, $fotoPertama->hasilInspeksi);
        $this->assertSame($hasil->hasil_id, $fotoPertama->hasilInspeksi->first()->hasil_id);
    }
}
