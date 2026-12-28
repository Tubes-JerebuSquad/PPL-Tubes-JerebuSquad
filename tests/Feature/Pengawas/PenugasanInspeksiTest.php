<?php

namespace Tests\Feature\Pengawas;

use App\Models\Pengguna;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class PenugasanInspeksiTest extends TestCase
{
    use RefreshDatabase;

    private function laporan(string $status = 'DIVERIFIKASI'): int
    {
        $wilayah = DB::table('wilayah')->insertGetId([
            'kode_wilayah' => 'T-'.uniqid(),
            'nama_wilayah' => 'Kabupaten Uji',
            'tingkat_wilayah' => 'KABUPATEN',
            'is_aktif' => true,
        ], 'wilayah_id');

        $perWarga = DB::table('peran')->where('nama_peran', 'Masyarakat')->value('peran_id');
        $pelapor = $perWarga
            ? Pengguna::factory()->create(['peran_id' => $perWarga])
            : Pengguna::factory()->masyarakat()->create();

        $lokasi = DB::getDriverName() === 'pgsql'
            ? DB::raw('ST_SetSRID(ST_MakePoint(107.0, -6.5), 4326)')
            : 'POINT(107.0 -6.5)';

        return DB::table('laporan')->insertGetId([
            'kode_laporan' => 'LAP-TEST-'.strtoupper(substr(uniqid(), -6)),
            'pelapor_id' => $pelapor->pengguna_id,
            'wilayah_id' => $wilayah,
            'kategori' => 'deforestasi',
            'deskripsi' => 'Pembukaan lahan ilegal.',
            'insiden_pada' => now()->subDay(),
            'lokasi' => $lokasi,
            'status_laporan' => $status,
            'diserahkan_pada' => now(),
            'dibuat_pada' => now(),
            'diperbarui_pada' => now(),
        ], 'laporan_id');
    }

    private function payload(Pengguna $petugas, array $ubah = []): array
    {
        return array_merge([
            'ditugaskan_kepada' => $petugas->pengguna_id,
            'prioritas' => 'TINGGI',
            'tenggat_waktu' => now()->addDays(3)->format('Y-m-d'),
            'instruksi' => 'Cek lokasi dan foto kondisi lahan.',
            'jenis_tindak_lanjut' => 'Verifikasi lapangan',
        ], $ubah);
    }

    public function test_pengawas_bisa_membuat_penugasan_dan_status_laporan_berubah(): void
    {
        $pengawas = Pengguna::factory()->pengawas()->create();
        $petugas = Pengguna::factory()->petugasLapangan()->create();
        $laporanId = $this->laporan();

        $this->actingAs($pengawas)
            ->post(route('pengawas.penugasan.store', $laporanId), $this->payload($petugas))
            ->assertRedirect(route('pengawas.penugasan.index'));

        $this->assertDatabaseHas('tugas_inspeksi', [
            'laporan_id' => $laporanId,
            'ditugaskan_kepada' => $petugas->pengguna_id,
            'ditugaskan_oleh' => $pengawas->pengguna_id,
            'status_tugas' => 'ASSIGNED',
            'prioritas' => 'TINGGI',
        ]);
        $this->assertDatabaseHas('laporan', ['laporan_id' => $laporanId, 'status_laporan' => 'DALAM_INSPEKSI']);
        $this->assertDatabaseHas('peristiwa_laporan', [
            'laporan_id' => $laporanId,
            'jenis_peristiwa' => 'PENUGASAN_DIBUAT',
            'aktor_id' => $pengawas->pengguna_id,
            'status_lama' => 'DIVERIFIKASI',
            'status_baru' => 'DALAM_INSPEKSI',
        ]);
    }

    public function test_penugasan_tanpa_petugas_ditolak(): void
    {
        $pengawas = Pengguna::factory()->pengawas()->create();
        $petugas = Pengguna::factory()->petugasLapangan()->create();
        $laporanId = $this->laporan();

        $this->actingAs($pengawas)
            ->post(route('pengawas.penugasan.store', $laporanId), $this->payload($petugas, ['ditugaskan_kepada' => '']))
            ->assertSessionHasErrors('ditugaskan_kepada');

        $this->assertDatabaseCount('tugas_inspeksi', 0);
    }

    public function test_tidak_bisa_menugaskan_ke_pengguna_yang_bukan_petugas(): void
    {
        $pengawas = Pengguna::factory()->pengawas()->create();
        $warga = Pengguna::factory()->masyarakat()->create();
        $laporanId = $this->laporan();

        $this->actingAs($pengawas)
            ->post(route('pengawas.penugasan.store', $laporanId), $this->payload($warga))
            ->assertSessionHasErrors('ditugaskan_kepada');

        $this->assertDatabaseCount('tugas_inspeksi', 0);
    }

    public function test_laporan_yang_belum_diverifikasi_tidak_bisa_ditugaskan(): void
    {
        $pengawas = Pengguna::factory()->pengawas()->create();
        $petugas = Pengguna::factory()->petugasLapangan()->create();
        $laporanId = $this->laporan('MENUNGGU_VERIFIKASI');

        $this->actingAs($pengawas)
            ->post(route('pengawas.penugasan.store', $laporanId), $this->payload($petugas))
            ->assertSessionHasErrors('laporan');

        $this->assertDatabaseCount('tugas_inspeksi', 0);
    }

    public function test_satu_laporan_hanya_boleh_punya_satu_tugas_aktif(): void
    {
        $pengawas = Pengguna::factory()->pengawas()->create();
        $petugas = Pengguna::factory()->petugasLapangan()->create();
        $laporanId = $this->laporan();

        $this->actingAs($pengawas)->post(route('pengawas.penugasan.store', $laporanId), $this->payload($petugas));
        // Paksa status kembali agar yang diuji murni aturan "tugas aktif".
        DB::table('laporan')->where('laporan_id', $laporanId)->update(['status_laporan' => 'DIVERIFIKASI']);

        $this->actingAs($pengawas)
            ->post(route('pengawas.penugasan.store', $laporanId), $this->payload($petugas))
            ->assertSessionHasErrors('laporan');

        $this->assertDatabaseCount('tugas_inspeksi', 1);
    }

    public function test_pengawas_bisa_mengubah_penugasan_dan_tercatat(): void
    {
        $pengawas = Pengguna::factory()->pengawas()->create();
        $petugas = Pengguna::factory()->petugasLapangan()->create();
        $petugas2 = Pengguna::factory()->petugasLapangan()->create(['peran_id' => $petugas->peran_id]);
        $laporanId = $this->laporan();

        $this->actingAs($pengawas)->post(route('pengawas.penugasan.store', $laporanId), $this->payload($petugas));
        $tugasId = DB::table('tugas_inspeksi')->value('tugas_inspeksi_id');

        $this->actingAs($pengawas)
            ->put(route('pengawas.penugasan.update', $tugasId), $this->payload($petugas2, ['prioritas' => 'MENDESAK']))
            ->assertRedirect(route('pengawas.penugasan.index'));

        $this->assertDatabaseHas('tugas_inspeksi', [
            'tugas_inspeksi_id' => $tugasId,
            'ditugaskan_kepada' => $petugas2->pengguna_id,
            'prioritas' => 'MENDESAK',
        ]);
        $this->assertDatabaseHas('peristiwa_laporan', ['laporan_id' => $laporanId, 'jenis_peristiwa' => 'PENUGASAN_DIUBAH']);
    }

    public function test_hanya_pengawas_yang_bisa_menugaskan(): void
    {
        $petugas = Pengguna::factory()->petugasLapangan()->create();
        $laporanId = $this->laporan();

        $this->actingAs($petugas)
            ->post(route('pengawas.penugasan.store', $laporanId), $this->payload($petugas))
            ->assertForbidden();
        $this->actingAs($petugas)->get(route('pengawas.penugasan.index'))->assertForbidden();

        $this->assertDatabaseCount('tugas_inspeksi', 0);
    }

    public function test_petugas_hanya_melihat_tugas_miliknya(): void
    {
        $pengawas = Pengguna::factory()->pengawas()->create();
        $petugasA = Pengguna::factory()->petugasLapangan()->create();
        $petugasB = Pengguna::factory()->petugasLapangan()->create(['peran_id' => $petugasA->peran_id]);
        $laporanA = $this->laporan();
        $laporanB = $this->laporan();

        $this->actingAs($pengawas)->post(route('pengawas.penugasan.store', $laporanA), $this->payload($petugasA));
        $this->actingAs($pengawas)->post(route('pengawas.penugasan.store', $laporanB), $this->payload($petugasB));

        $kodeA = DB::table('laporan')->where('laporan_id', $laporanA)->value('kode_laporan');
        $kodeB = DB::table('laporan')->where('laporan_id', $laporanB)->value('kode_laporan');

        $this->actingAs($petugasA)->get(route('petugas.tugas.index'))
            ->assertOk()
            ->assertSee($kodeA)
            ->assertDontSee($kodeB);
    }

    public function test_petugas_lain_tidak_bisa_membuka_atau_mengubah_tugas(): void
    {
        $pengawas = Pengguna::factory()->pengawas()->create();
        $petugasA = Pengguna::factory()->petugasLapangan()->create();
        $petugasB = Pengguna::factory()->petugasLapangan()->create(['peran_id' => $petugasA->peran_id]);
        $laporanId = $this->laporan();

        $this->actingAs($pengawas)->post(route('pengawas.penugasan.store', $laporanId), $this->payload($petugasA));
        $tugasId = DB::table('tugas_inspeksi')->value('tugas_inspeksi_id');

        $this->actingAs($petugasB)->get(route('petugas.tugas.show', $tugasId))->assertForbidden();
        $this->actingAs($petugasB)->post(route('petugas.tugas.mulai', $tugasId))->assertForbidden();

        $this->assertDatabaseHas('tugas_inspeksi', ['tugas_inspeksi_id' => $tugasId, 'status_tugas' => 'ASSIGNED']);
    }

    public function test_petugas_yang_ditugaskan_bisa_memulai_tugas(): void
    {
        $pengawas = Pengguna::factory()->pengawas()->create();
        $petugas = Pengguna::factory()->petugasLapangan()->create();
        $laporanId = $this->laporan();

        $this->actingAs($pengawas)->post(route('pengawas.penugasan.store', $laporanId), $this->payload($petugas));
        $tugasId = DB::table('tugas_inspeksi')->value('tugas_inspeksi_id');

        $this->actingAs($petugas)->get(route('petugas.tugas.show', $tugasId))->assertOk();
        $this->actingAs($petugas)->post(route('petugas.tugas.mulai', $tugasId))
            ->assertRedirect(route('petugas.tugas.show', $tugasId));

        $this->assertDatabaseHas('tugas_inspeksi', ['tugas_inspeksi_id' => $tugasId, 'status_tugas' => 'IN_PROGRESS']);
        $this->assertDatabaseHas('peristiwa_laporan', ['laporan_id' => $laporanId, 'jenis_peristiwa' => 'INSPEKSI_DIMULAI']);
    }
}