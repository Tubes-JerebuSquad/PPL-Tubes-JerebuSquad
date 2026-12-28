<?php

namespace Tests\Feature\Pengawas;

use App\Enums\StatusKegiatan;
use App\Models\KegiatanKonservasi;
use App\Models\Pengguna;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class RealisasiKegiatanTest extends TestCase
{
    use RefreshDatabase;

    private function buatKegiatan(StatusKegiatan $status, Pengguna $pengawas): KegiatanKonservasi
    {
        return KegiatanKonservasi::factory()->create([
            'direncanakan_oleh' => $pengawas->pengguna_id,
            'status_kegiatan' => $status,
            'tanggal_mulai' => now()->subDays(1)->toDateString(),
            'tanggal_selesai' => now()->addDays(14)->toDateString(),
        ]);
    }

    public function test_simpan_realisasi_membuat_versi_1_dan_2_serta_mengubah_status_berlangsung(): void
    {
        $pengawas = Pengguna::factory()->pengawas()->create();
        $kegiatan = $this->buatKegiatan(StatusKegiatan::DITERBITKAN, $pengawas);

        $this->actingAs($pengawas)
            ->post(route('pengawas.kegiatan.realisasi.store', $kegiatan), [
                'tanggal_realisasi' => $kegiatan->tanggal_mulai->toDateString(),
                'status_pengukuran' => 'TERUKUR',
                'jumlah_pohon' => 100,
                'catatan_tindak_lanjut' => 'Batch pertama',
            ])
            ->assertRedirect(route('pengawas.kegiatan.show', $kegiatan));

        $kegiatan->refresh();
        $this->assertSame(StatusKegiatan::BERLANGSUNG, $kegiatan->status_kegiatan);
        $this->assertDatabaseHas('hasil_kegiatan', [
            'kegiatan_id' => $kegiatan->kegiatan_id,
            'nomor_versi' => 1,
            'jumlah_pohon' => 100,
        ]);

        $this->actingAs($pengawas)
            ->post(route('pengawas.kegiatan.realisasi.store', $kegiatan), [
                'tanggal_realisasi' => $kegiatan->tanggal_mulai->toDateString(),
                'status_pengukuran' => 'TERUKUR',
                'jumlah_pohon' => 150,
                'catatan_tindak_lanjut' => 'Update batch kedua',
            ])
            ->assertRedirect(route('pengawas.kegiatan.show', $kegiatan));

        $this->assertSame(
            2,
            DB::table('hasil_kegiatan')->where('kegiatan_id', $kegiatan->kegiatan_id)->count()
        );
        $this->assertDatabaseHas('hasil_kegiatan', [
            'kegiatan_id' => $kegiatan->kegiatan_id,
            'nomor_versi' => 1,
            'jumlah_pohon' => 100,
        ]);
        $this->assertDatabaseHas('hasil_kegiatan', [
            'kegiatan_id' => $kegiatan->kegiatan_id,
            'nomor_versi' => 2,
            'jumlah_pohon' => 150,
        ]);
    }

    public function test_tandai_selesai_mengubah_status_dan_mengunci_realisasi_baru(): void
    {
        $pengawas = Pengguna::factory()->pengawas()->create();
        $kegiatan = $this->buatKegiatan(StatusKegiatan::BERLANGSUNG, $pengawas);

        DB::table('hasil_kegiatan')->insert([
            'kegiatan_id' => $kegiatan->kegiatan_id,
            'direkam_oleh' => $pengawas->pengguna_id,
            'nomor_versi' => 1,
            'tanggal_realisasi' => now()->toDateString(),
            'jumlah_pohon' => 100,
            'status_pengukuran' => 'TERUKUR',
            'dibuat_pada' => now(),
        ]);

        $this->actingAs($pengawas)
            ->patch(route('pengawas.kegiatan.selesai', $kegiatan))
            ->assertRedirect(route('pengawas.kegiatan.show', $kegiatan));

        $this->assertSame(StatusKegiatan::SELESAI, $kegiatan->fresh()->status_kegiatan);

        $this->actingAs($pengawas)
            ->post(route('pengawas.kegiatan.realisasi.store', $kegiatan), [
                'tanggal_realisasi' => $kegiatan->tanggal_mulai->toDateString(),
                'status_pengukuran' => 'TERUKUR',
                'jumlah_pohon' => 200,
            ])
            ->assertForbidden();
    }

    public function test_tandai_selesai_ditolak_jika_belum_ada_realisasi(): void
    {
        $pengawas = Pengguna::factory()->pengawas()->create();
        $kegiatan = $this->buatKegiatan(StatusKegiatan::BERLANGSUNG, $pengawas);

        $this->actingAs($pengawas)
            ->patch(route('pengawas.kegiatan.selesai', $kegiatan))
            ->assertStatus(422);
    }

    public function test_non_pengawas_tidak_boleh_mencatat_realisasi_atau_menandai_selesai(): void
    {
        $pengawas = Pengguna::factory()->pengawas()->create();
        $warga = Pengguna::factory()->masyarakat()->create();
        $kegiatan = $this->buatKegiatan(StatusKegiatan::DITERBITKAN, $pengawas);

        $this->actingAs($warga)
            ->post(route('pengawas.kegiatan.realisasi.store', $kegiatan), [
                'tanggal_realisasi' => now()->toDateString(),
                'status_pengukuran' => 'TERUKUR',
                'jumlah_pohon' => 50,
            ])
            ->assertForbidden();

        $this->actingAs($warga)
            ->patch(route('pengawas.kegiatan.selesai', $kegiatan))
            ->assertForbidden();
    }
}