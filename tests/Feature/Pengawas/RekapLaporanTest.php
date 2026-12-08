<?php

namespace Tests\Feature\Pengawas;

use App\Models\Pengguna;
use Database\Seeders\WilayahSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class RekapLaporanTest extends TestCase
{
    use RefreshDatabase;

    private function buatLaporan(int $pelaporId, string $kode, string $kategori, string $status, string $kodeWilayah = '3201', ?string $tanggal = null): void
    {
        $this->seed(WilayahSeeder::class);

        DB::table('laporan')->insert([
            'kode_laporan' => $kode,
            'pelapor_id' => $pelaporId,
            'wilayah_id' => DB::table('wilayah')->where('kode_wilayah', $kodeWilayah)->value('wilayah_id'),
            'kategori' => $kategori,
            'deskripsi' => 'Laporan contoh untuk pengujian rekap.',
            'insiden_pada' => now(),
            'lokasi' => 'POINT(106.8166660 -6.2000000)',
            'status_laporan' => $status,
            'diserahkan_pada' => now(),
            'dibuat_pada' => $tanggal ?? now(),
            'diperbarui_pada' => now(),
        ]);
    }

    private function isiCsv($respons): string
    {
        return $respons->streamedContent();
    }

    public function test_pengawas_mengunduh_csv_tanpa_identitas_pelapor(): void
    {
        $pengawas = Pengguna::factory()->pengawas()->create();
        $warga = Pengguna::factory()->masyarakat()->create(['nama_lengkap' => 'Rahasia Pelapor']);

        $this->buatLaporan($warga->pengguna_id, 'LAP-CSV001', 'kebakaran', 'MENUNGGU_VERIFIKASI');

        $respons = $this->actingAs($pengawas)->get(route('pengawas.dashboard.ekspor'));

        $respons->assertOk();
        $this->assertStringContainsString('text/csv', $respons->headers->get('Content-Type'));
        $this->assertStringContainsString('attachment', $respons->headers->get('Content-Disposition'));

        $isi = $this->isiCsv($respons);
        $this->assertStringContainsString('"Kode Laporan",Kategori,Status,Wilayah', $isi);
        $this->assertStringContainsString('LAP-CSV001,Kebakaran,"Menunggu Verifikasi","Kabupaten Bogor"', $isi);
        $this->assertStringNotContainsString('Rahasia Pelapor', $isi);
    }

    public function test_filter_diterapkan_pada_file_ekspor_dan_dashboard(): void
    {
        $pengawas = Pengguna::factory()->pengawas()->create();
        $warga = Pengguna::factory()->masyarakat()->create();

        $this->buatLaporan($warga->pengguna_id, 'LAP-KBR001', 'kebakaran', 'MENUNGGU_VERIFIKASI');
        $this->buatLaporan($warga->pengguna_id, 'LAP-KBR002', 'kebakaran', 'DITOLAK');
        $this->buatLaporan($warga->pengguna_id, 'LAP-DEF001', 'deforestasi', 'MENUNGGU_VERIFIKASI');

        $saring = ['kategori' => 'kebakaran', 'status' => 'MENUNGGU_VERIFIKASI'];

        $isi = $this->isiCsv($this->actingAs($pengawas)->get(route('pengawas.dashboard.ekspor', $saring)));
        $this->assertStringContainsString('LAP-KBR001', $isi);
        $this->assertStringNotContainsString('LAP-KBR002', $isi);
        $this->assertStringNotContainsString('LAP-DEF001', $isi);

        $this->actingAs($pengawas)->get(route('pengawas.dashboard', $saring))
            ->assertOk()
            ->assertViewHas('totalLaporan', 1);
    }

    public function test_filter_wilayah_mencakup_turunannya(): void
    {
        $pengawas = Pengguna::factory()->pengawas()->create();
        $warga = Pengguna::factory()->masyarakat()->create();

        $this->buatLaporan($warga->pengguna_id, 'LAP-BGR001', 'kebakaran', 'SELESAI', '3201');
        $this->buatLaporan($warga->pengguna_id, 'LAP-SKB001', 'kebakaran', 'SELESAI', '3202');

        $provinsi = DB::table('wilayah')->where('kode_wilayah', '32')->value('wilayah_id');
        $bogor = DB::table('wilayah')->where('kode_wilayah', '3201')->value('wilayah_id');

        $this->actingAs($pengawas)->get(route('pengawas.dashboard', ['wilayah_id' => $provinsi]))
            ->assertViewHas('totalLaporan', 2);

        $this->actingAs($pengawas)->get(route('pengawas.dashboard', ['wilayah_id' => $bogor]))
            ->assertViewHas('totalLaporan', 1);
    }

    public function test_filter_periode_dan_status_lama_tetap_terhitung(): void
    {
        $pengawas = Pengguna::factory()->pengawas()->create();
        $warga = Pengguna::factory()->masyarakat()->create();

        $this->buatLaporan($warga->pengguna_id, 'LAP-OLD001', 'kebakaran', 'dikembalikan', '3201', '2026-01-10 08:00:00');
        $this->buatLaporan($warga->pengguna_id, 'LAP-NEW001', 'kebakaran', 'PERLU_PERBAIKAN', '3201', '2026-03-10 08:00:00');

        $this->actingAs($pengawas)
            ->get(route('pengawas.dashboard', ['status' => 'PERLU_PERBAIKAN']))
            ->assertViewHas('totalLaporan', 2);

        $this->actingAs($pengawas)
            ->get(route('pengawas.dashboard', ['dari' => '2026-03-01', 'sampai' => '2026-03-31']))
            ->assertViewHas('totalLaporan', 1);
    }

    public function test_rentang_tanggal_terbalik_ditolak(): void
    {
        $pengawas = Pengguna::factory()->pengawas()->create();

        $this->actingAs($pengawas)
            ->get(route('pengawas.dashboard.ekspor', ['dari' => '2026-03-31', 'sampai' => '2026-03-01']))
            ->assertSessionHasErrors('sampai');
    }

    public function test_hanya_pengawas_boleh_mengekspor(): void
    {
        $warga = Pengguna::factory()->masyarakat()->create();

        $this->actingAs($warga)->get(route('pengawas.dashboard.ekspor'))->assertForbidden();
    }

    public function test_tamu_diarahkan_ke_login_saat_mengekspor(): void
    {
        $this->get(route('pengawas.dashboard.ekspor'))->assertRedirect(route('login'));
    }

    public function test_dashboard_menampilkan_tombol_ekspor_dan_filter(): void
    {
        $pengawas = Pengguna::factory()->pengawas()->create();

        $this->actingAs($pengawas)->get(route('pengawas.dashboard'))
            ->assertOk()
            ->assertSee('Filter Rekap Laporan')
            ->assertSee('Ekspor CSV');
    }
}