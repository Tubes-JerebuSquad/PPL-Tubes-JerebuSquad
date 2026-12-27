<?php

namespace Tests\Feature\Pengawas;

use App\Enums\StatusKebaruan;
use App\Enums\StatusKegiatan;
use App\Models\Kawasan;
use App\Models\KegiatanKonservasi;
use App\Models\Pengguna;
use App\Models\SumberData;
use Database\Seeders\WilayahSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AnalisisWilayahTest extends TestCase
{
    use RefreshDatabase;

    private function buatBatasPoligon(int $kawasanId, int $sumberId, string $wktPolygon, int $versi = 1, string $status = 'VALID'): void
    {
        if (DB::getDriverName() === 'pgsql') {
            DB::statement(
                'INSERT INTO batas_kawasan (kawasan_id, nomor_versi, data_geometri, kode_crs, sumber_id, status_validasi, dibuat_pada)
                 VALUES (?, ?, ST_Multi(ST_GeomFromText(?, 4326)), ?, ?, ?, NOW())',
                [$kawasanId, $versi, $wktPolygon, 'EPSG:4326', $sumberId, $status]
            );
        } else {
            DB::table('batas_kawasan')->insert([
                'kawasan_id' => $kawasanId,
                'nomor_versi' => $versi,
                'data_geometri' => $wktPolygon,
                'kode_crs' => 'EPSG:4326',
                'sumber_id' => $sumberId,
                'status_validasi' => $status,
                'dibuat_pada' => now(),
            ]);
        }
    }

    private function buatTitikPanas(int $sumberId, string $kode, float $lat, float $lon, string $tanggal = '2026-06-15 10:00:00', float $keyakinan = 85.0): void
    {
        if (DB::getDriverName() === 'pgsql') {
            DB::statement(
                'INSERT INTO titik_panas (sumber_id, id_rekaman_eksternal, lokasi, terdeteksi_pada, nilai_keyakinan, pertama_diimpor_pada, terakhir_diimpor_pada, dibuat_pada)
                 VALUES (?, ?, ST_SetSRID(ST_MakePoint(?, ?), 4326), ?, ?, NOW(), NOW(), NOW())',
                [$sumberId, $kode, $lon, $lat, $tanggal, $keyakinan]
            );
        } else {
            DB::table('titik_panas')->insert([
                'sumber_id' => $sumberId,
                'id_rekaman_eksternal' => $kode,
                'lokasi' => "POINT({$lon} {$lat})",
                'terdeteksi_pada' => $tanggal,
                'nilai_keyakinan' => $keyakinan,
                'pertama_diimpor_pada' => now(),
                'terakhir_diimpor_pada' => now(),
                'dibuat_pada' => now(),
            ]);
        }
    }

    private function buatLaporan(int $pelaporId, int $wilayahId, ?int $kawasanId, string $kode, string $kategori, string $status, string $tanggal = '2026-06-15 08:00:00', float $lat = -6.70, float $lon = 107.00): void
    {
        DB::table('laporan')->insert([
            'kode_laporan' => $kode,
            'pelapor_id' => $pelaporId,
            'wilayah_id' => $wilayahId,
            'kawasan_id' => $kawasanId,
            'kategori' => $kategori,
            'deskripsi' => 'Deskripsi uji analisis spasial.',
            'insiden_pada' => $tanggal,
            'lokasi' => DB::getDriverName() === 'pgsql'
                ? DB::raw("ST_SetSRID(ST_MakePoint({$lon}, {$lat}), 4326)")
                : "POINT({$lon} {$lat})",
            'status_laporan' => $status,
            'diserahkan_pada' => $tanggal,
            'dibuat_pada' => $tanggal,
            'diperbarui_pada' => $tanggal,
        ]);
    }

    public function test_tamu_diarahkan_ke_login(): void
    {
        $this->get(route('pengawas.analisis-wilayah.index'))->assertRedirect(route('login'));
        $this->get(route('pengawas.analisis-wilayah.data'))->assertRedirect(route('login'));
    }

    public function test_hanya_pengawas_yang_boleh_mengakses_dan_melihat_menu_sidebar(): void
    {
        $admin = Pengguna::factory()->admin()->create();
        $petugas = Pengguna::factory()->petugasLapangan()->create();
        $warga = Pengguna::factory()->masyarakat()->create();
        $pengawas = Pengguna::factory()->pengawas()->create();

        foreach ([$admin, $petugas, $warga] as $user) {
            $this->actingAs($user)->get(route('pengawas.analisis-wilayah.index'))->assertForbidden();
            $this->actingAs($user)->get(route('pengawas.analisis-wilayah.data'))->assertForbidden();
        }

        // Pengawas dapat mengakses halaman dan melihat tautan sidebar.
        $this->actingAs($pengawas)->get(route('pengawas.analisis-wilayah.index'))
            ->assertOk()
            ->assertSee('Analisis Wilayah')
            ->assertSee('Analisis Spasial per Wilayah')
            ->assertSee('indikasi awal', false);

        // Peran selain pengawas tidak melihat tautan Analisis Wilayah pada sidebar.
        $this->actingAs($admin)->get(route('admin.dashboard'))
            ->assertOk()
            ->assertDontSee(route('pengawas.analisis-wilayah.index'));
        $this->actingAs($petugas)->get(route('petugas.dashboard'))
            ->assertOk()
            ->assertDontSee(route('pengawas.analisis-wilayah.index'));
        $this->actingAs($warga)->get(route('masyarakat.dashboard'))
            ->assertOk()
            ->assertDontSee(route('pengawas.analisis-wilayah.index'));
    }

    public function test_agregasi_hierarki_wilayah_spasial_dan_privasi_pelapor(): void
    {
        $this->seed(WilayahSeeder::class);

        $pengawas = Pengguna::factory()->pengawas()->create();
        $warga = Pengguna::factory()->masyarakat()->create([
            'nama_lengkap' => 'Budi Rahasia Pelapor',
            'email' => 'rahasia.pelapor@example.test',
        ]);

        $provinsiId = (int) DB::table('wilayah')->where('kode_wilayah', '32')->value('wilayah_id');
        $bogorId = (int) DB::table('wilayah')->where('kode_wilayah', '3201')->value('wilayah_id');
        $sukabumiId = (int) DB::table('wilayah')->where('kode_wilayah', '3202')->value('wilayah_id');

        $sumber = SumberData::factory()->create([
            'nama_sumber' => 'FIRMS VIIRS Uji',
            'is_aktif' => true,
            'status_kebaruan' => StatusKebaruan::STALE,
            'terakhir_diambil_pada' => now()->subDays(5),
        ]);

        $kawasanBogor = Kawasan::factory()->create([
            'wilayah_id' => $bogorId,
            'nama_kawasan' => 'Hutan Lindung Bogor',
            'is_aktif' => true,
            'sumber_id' => $sumber->sumber_id,
        ]);

        $kawasanSukabumi = Kawasan::factory()->create([
            'wilayah_id' => $sukabumiId,
            'nama_kawasan' => 'Taman Nasional Sukabumi',
            'is_aktif' => true,
            'sumber_id' => $sumber->sumber_id,
        ]);

        // Poligon Bogor di sekitar (106.8..107.0, -6.7..-6.5)
        $this->buatBatasPoligon(
            $kawasanBogor->kawasan_id,
            $sumber->sumber_id,
            'POLYGON((106.8 -6.7, 107.0 -6.7, 107.0 -6.5, 106.8 -6.5, 106.8 -6.7))'
        );

        // Poligon Sukabumi di sekitar (106.5..106.7, -7.1..-6.9)
        $this->buatBatasPoligon(
            $kawasanSukabumi->kawasan_id,
            $sumber->sumber_id,
            'POLYGON((106.5 -7.1, 106.7 -7.1, 106.7 -6.9, 106.5 -6.9, 106.5 -7.1))'
        );

        // 1 titik panas di dalam poligon Bogor, 1 di dalam Sukabumi, 1 di luar semua kawasan.
        $this->buatTitikPanas($sumber->sumber_id, 'HS-BGR-1', -6.60, 106.90, '2026-06-10 09:00:00');
        $this->buatTitikPanas($sumber->sumber_id, 'HS-SKB-1', -7.00, 106.60, '2026-06-12 09:00:00');
        $this->buatTitikPanas($sumber->sumber_id, 'HS-LUAR-1', -5.00, 105.00, '2026-06-12 09:00:00');

        // Laporan di Bogor & Sukabumi
        $this->buatLaporan($warga->pengguna_id, $bogorId, $kawasanBogor->kawasan_id, 'LAP-A1', 'deforestasi', 'MENUNGGU_VERIFIKASI', '2026-06-10 08:00:00', -6.60, 106.90);
        $this->buatLaporan($warga->pengguna_id, $bogorId, $kawasanBogor->kawasan_id, 'LAP-A2', 'kebakaran', 'SELESAI', '2026-06-15 08:00:00', -6.62, 106.92);
        $this->buatLaporan($warga->pengguna_id, $sukabumiId, $kawasanSukabumi->kawasan_id, 'LAP-B1', 'alih_fungsi_lahan', 'DALAM_INSPEKSI', '2026-06-18 08:00:00', -7.00, 106.60);

        // Kegiatan konservasi di Bogor
        $kegiatan = KegiatanKonservasi::factory()->create([
            'kawasan_id' => $kawasanBogor->kawasan_id,
            'direncanakan_oleh' => $pengawas->pengguna_id,
            'nama_kegiatan' => 'Reboisasi Bogor Utara',
            'status_kegiatan' => StatusKegiatan::BERLANGSUNG,
            'tanggal_mulai' => '2026-06-01',
            'tanggal_selesai' => '2026-06-30',
        ]);

        DB::table('hasil_kegiatan')->insert([
            'kegiatan_id' => $kegiatan->kegiatan_id,
            'direkam_oleh' => $pengawas->pengguna_id,
            'nomor_versi' => 1,
            'tanggal_realisasi' => '2026-06-15',
            'area_terealisasi' => 12.50,
            'jumlah_pohon' => 500,
            'tingkat_kelangsungan_hidup' => 88.50,
            'status_pengukuran' => 'TERVERIFIKASI',
            'dibuat_pada' => now(),
        ]);

        // Uji filter Bogor saja
        $respBogor = $this->actingAs($pengawas)->getJson(route('pengawas.analisis-wilayah.data', [
            'wilayah_id' => $bogorId,
            'dari' => '2026-06-01',
            'sampai' => '2026-06-30',
        ]));

        $respBogor->assertOk()
            ->assertJsonPath('ringkasan.total_laporan', 2)
            ->assertJsonPath('ringkasan.total_titik_panas', 1)
            ->assertJsonPath('ringkasan.total_kawasan_aktif', 1)
            ->assertJsonPath('ringkasan.kawasan_berbatas', 1)
            ->assertJsonPath('ringkasan.total_kegiatan', 1)
            ->assertJsonPath('ringkasan.kegiatan_per_status.berjalan', 1)
            ->assertJsonPath('ringkasan.realisasi_kegiatan.total_pohon', 500)
            ->assertJsonPath('metadata.ada_data_usang', true)
            ->assertJsonPath('kosong', false);

        // Pastikan identitas pribadi pelapor TIDAK bocor pada respons JSON/GeoJSON.
        $jsonText = $respBogor->getContent();
        $this->assertStringNotContainsString('Budi Rahasia Pelapor', $jsonText);
        $this->assertStringNotContainsString('rahasia.pelapor@example.test', $jsonText);
        $this->assertStringNotContainsString('"pelapor_id"', $jsonText);

        // Uji filter Provinsi (hierarki mencakup Bogor + Sukabumi)
        $respProvinsi = $this->actingAs($pengawas)->getJson(route('pengawas.analisis-wilayah.data', [
            'wilayah_id' => $provinsiId,
            'dari' => '2026-06-01',
            'sampai' => '2026-06-30',
        ]));

        $respProvinsi->assertOk()
            ->assertJsonPath('ringkasan.total_laporan', 3)
            ->assertJsonPath('ringkasan.total_titik_panas', 2)
            ->assertJsonPath('ringkasan.total_kawasan_aktif', 2)
            ->assertJsonPath('ringkasan.total_kegiatan', 1);

        $this->assertGreaterThan(0, (float) $respProvinsi->json('ringkasan.total_luas_ha'));
    }

    public function test_kondisi_kosong_dan_validasi_tanggal(): void
    {
        $this->seed(WilayahSeeder::class);
        $pengawas = Pengguna::factory()->pengawas()->create();
        $bogorId = (int) DB::table('wilayah')->where('kode_wilayah', '3201')->value('wilayah_id');

        // Periode tanpa data menghasilkan 0 dan kosong = true tanpa error
        $this->actingAs($pengawas)->getJson(route('pengawas.analisis-wilayah.data', [
            'wilayah_id' => $bogorId,
            'dari' => '2020-01-01',
            'sampai' => '2020-01-31',
        ]))
            ->assertOk()
            ->assertJsonPath('ringkasan.total_laporan', 0)
            ->assertJsonPath('ringkasan.total_titik_panas', 0)
            ->assertJsonPath('ringkasan.total_kawasan_aktif', 0)
            ->assertJsonPath('ringkasan.total_kegiatan', 0)
            ->assertJsonPath('kosong', true);

        // Rentang tanggal terbalik ditolak server
        $this->actingAs($pengawas)->getJson(route('pengawas.analisis-wilayah.data', [
            'dari' => '2026-06-30',
            'sampai' => '2026-06-01',
        ]))
            ->assertStatus(422)
            ->assertJsonValidationErrors('sampai');
    }
}
