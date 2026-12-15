<?php

namespace Tests\Feature\Dashboard;

use App\Models\Pengguna;
use Database\Seeders\WilayahSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class DashboardLaporanTest extends TestCase
{
    use RefreshDatabase;

    private function buatLaporan(int $pelaporId, string $status, string $kode, string $kategori = 'deforestasi'): void
    {
        $this->seed(WilayahSeeder::class);

        DB::table('laporan')->insert([
            'kode_laporan' => $kode,
            'pelapor_id' => $pelaporId,
            'wilayah_id' => DB::table('wilayah')->where('kode_wilayah', '3201')->value('wilayah_id'),
            'kategori' => $kategori,
            'deskripsi' => 'Laporan contoh untuk pengujian dashboard.',
            'insiden_pada' => now(),
            'lokasi' => 'POINT(106.8166660 -6.2000000)',
            'status_laporan' => $status,
            'diserahkan_pada' => now(),
            'dibuat_pada' => now(),
            'diperbarui_pada' => now(),
        ]);
    }

    public function test_dashboard_warga_hanya_menghitung_dan_menampilkan_laporan_miliknya(): void
    {
        $warga = Pengguna::factory()->masyarakat()->create();
        $lain = Pengguna::factory()->masyarakat()->create(['peran_id' => $warga->peran_id]);

        $this->buatLaporan($warga->pengguna_id, 'MENUNGGU_VERIFIKASI', 'LAP-AAA001');
        $this->buatLaporan($warga->pengguna_id, 'dalam_inspeksi', 'LAP-AAA002');
        $this->buatLaporan($warga->pengguna_id, 'PERLU_PERBAIKAN', 'LAP-AAA003');
        $this->buatLaporan($warga->pengguna_id, 'SELESAI', 'LAP-AAA004');
        $this->buatLaporan($lain->pengguna_id, 'MENUNGGU_VERIFIKASI', 'LAP-ZZZ999');

        $this->actingAs($warga)->get(route('masyarakat.dashboard'))
            ->assertOk()
            ->assertViewHas('laporanSaya', 4)
            ->assertViewHas('laporanDiproses', 2)
            ->assertViewHas('laporanPerluPerbaikan', 1)
            ->assertViewHas('laporanSelesai', 1)
            ->assertSee('LAP-AAA001')
            ->assertSee('Menunggu Verifikasi')
            ->assertSee('Perlu Perbaikan')
            ->assertDontSee('LAP-ZZZ999');
    }

    public function test_dashboard_warga_tanpa_laporan_menampilkan_keadaan_kosong(): void
    {
        $warga = Pengguna::factory()->masyarakat()->create();

        $this->actingAs($warga)->get(route('masyarakat.dashboard'))
            ->assertOk()
            ->assertViewHas('laporanSaya', 0)
            ->assertSee('belum pernah mengirim laporan');
    }

    public function test_dashboard_pengawas_meringkas_semua_laporan(): void
    {
        $pengawas = Pengguna::factory()->pengawas()->create();
        $warga = Pengguna::factory()->masyarakat()->create(['nama_lengkap' => 'Siti Pelapor']);

        $this->buatLaporan($warga->pengguna_id, 'MENUNGGU_VERIFIKASI', 'LAP-BBB001', 'kebakaran');
        $this->buatLaporan($warga->pengguna_id, 'menunggu_verifikasi', 'LAP-BBB002', 'kebakaran');
        $this->buatLaporan($warga->pengguna_id, 'DITOLAK', 'LAP-BBB003', 'alih_fungsi_lahan');

        $this->actingAs($pengawas)->get(route('pengawas.dashboard'))
            ->assertOk()
            ->assertViewHas('totalLaporan', 3)
            ->assertViewHas('laporanPerluVerifikasi', 2)
            ->assertSee('LAP-BBB001')
            ->assertSee('Siti Pelapor')
            ->assertSee('Kabupaten Bogor')
            ->assertSee('Alih Fungsi Lahan')
            ->assertSee('Ditolak');
    }
}