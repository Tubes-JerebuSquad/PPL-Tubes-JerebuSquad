<?php

namespace Tests\Feature\Admin;

use App\Enums\StatusKebaruan;
use App\Models\Pengguna;
use App\Models\SumberData;
use App\Models\TitikPanas;
use Database\Seeders\SumberDataSeeder;
use Database\Seeders\TitikPanasSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TitikPanasTest extends TestCase
{
    use RefreshDatabase;

    private Pengguna $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = Pengguna::factory()->admin()->create();
    }

    public function test_sidebar_dan_akses_halaman_titik_panas_hanya_untuk_admin(): void
    {
        $this->actingAs($this->admin)
            ->get(route('admin.titik-panas.index'))
            ->assertOk()
            ->assertSee('Titik Panas')
            ->assertSee(route('admin.titik-panas.index'), false)
            ->assertSee('Tambah Titik Panas')
            ->assertSee('Titik Panas Bukan Kebakaran Terkonfirmasi');

        $nonAdmin = [
            Pengguna::factory()->pengawas()->create(),
            Pengguna::factory()->petugasLapangan()->create(),
            Pengguna::factory()->masyarakat()->create(),
        ];

        $sumber = SumberData::factory()->aktif()->create();
        $titik = TitikPanas::factory()->create(['sumber_id' => $sumber->sumber_id]);

        foreach ($nonAdmin as $pengguna) {
            $this->actingAs($pengguna)
                ->get(route('dashboard'))
                ->assertRedirect();

            $this->actingAs($pengguna)
                ->get(route('peta.index'))
                ->assertOk()
                ->assertDontSee(route('admin.titik-panas.index'), false);

            $this->actingAs($pengguna)
                ->get(route('admin.titik-panas.index'))
                ->assertForbidden();

            $this->actingAs($pengguna)
                ->get(route('admin.titik-panas.create'))
                ->assertForbidden();

            $this->actingAs($pengguna)
                ->post(route('admin.titik-panas.store'), [])
                ->assertForbidden();

            $this->actingAs($pengguna)
                ->put(route('admin.titik-panas.update', $titik), [])
                ->assertForbidden();

            $this->actingAs($pengguna)
                ->delete(route('admin.titik-panas.destroy', $titik))
                ->assertForbidden();

            $this->actingAs($pengguna)
                ->patch(route('admin.titik-panas.sumber.segar', $sumber))
                ->assertForbidden();

            $this->actingAs($pengguna)
                ->patch(route('admin.titik-panas.sumber.usang', $sumber))
                ->assertForbidden();
        }
    }

    public function test_tamu_tidak_dapat_mengakses_halaman_admin_titik_panas(): void
    {
        $this->get(route('admin.titik-panas.index'))
            ->assertRedirect(route('login'));
    }

    public function test_admin_dapat_menambah_titik_panas_manual_dan_muncul_di_peta_interaktif(): void
    {
        $sumber = SumberData::factory()->aktif()->create([
            'nama_sumber' => 'Sumber Hotspot Manual Cianjur',
            'terakhir_diambil_pada' => null,
        ]);

        $this->actingAs($this->admin)
            ->get(route('admin.titik-panas.create'))
            ->assertOk()
            ->assertSee('Tambah Titik Panas Manual')
            ->assertSee('hotspot-map-picker', false)
            ->assertSee($sumber->nama_sumber);

        $this->actingAs($this->admin)
            ->post(route('admin.titik-panas.store'), [
                'sumber_id' => $sumber->sumber_id,
                'latitude' => -6.785432,
                'longitude' => 107.125678,
                'terdeteksi_pada' => '2026-12-09T08:00',
                'nilai_keyakinan' => '88.750',
                'id_rekaman_eksternal' => 'MANUAL-CJR-001',
                'atribut_titik_panas' => '{"judul":"Hotspot Lereng Cianjur","wilayah":"Kab. Cianjur","satelit":"VIIRS"}',
            ])
            ->assertRedirect(route('admin.titik-panas.index'))
            ->assertSessionHasNoErrors();

        $titik = TitikPanas::query()->where('id_rekaman_eksternal', 'MANUAL-CJR-001')->firstOrFail();
        $koordinat = $titik->koordinat();

        $this->assertEqualsWithDelta(-6.785432, $koordinat['latitude'], 0.0001);
        $this->assertEqualsWithDelta(107.125678, $koordinat['longitude'], 0.0001);
        $this->assertNotNull($sumber->fresh()->terakhir_diambil_pada);

        // Terlihat pada daftar Admin Titik Panas
        $this->actingAs($this->admin)
            ->get(route('admin.titik-panas.index'))
            ->assertOk()
            ->assertSee('MANUAL-CJR-001')
            ->assertSee('-6.78543, 107.12568');

        // Tersinkronisasi langsung ke Peta Interaktif untuk semua peran
        $pengawas = Pengguna::factory()->pengawas()->create();
        $petaResponse = $this->actingAs($pengawas)
            ->get(route('peta.index'))
            ->assertOk()
            ->assertSee('Hotspot Lereng Cianjur')
            ->assertSee('MANUAL-CJR-001')
            ->assertSee('Titik panas adalah indikasi awal anomali suhu permukaan, bukan konfirmasi kejadian kebakaran.');

        $hotspots = $petaResponse->viewData('hotspots');
        $this->assertCount(1, $hotspots);
        $this->assertSame('hs-'.$titik->titik_panas_id, $hotspots[0]['id']);

        // Endpoint JSON peta juga sinkron
        $this->actingAs($pengawas)
            ->getJson(route('peta.titik-panas'))
            ->assertOk()
            ->assertJsonPath('hotspots.0.kode', 'MANUAL-CJR-001')
            ->assertJsonPath('hotspots.0.judul', 'Hotspot Lereng Cianjur');
    }

    public function test_validasi_koordinat_json_sumber_nonaktif_dan_duplikasi_id_eksternal(): void
    {
        $sumberAktif = SumberData::factory()->aktif()->create();
        $sumberAktifLain = SumberData::factory()->aktif()->create();
        $sumberNonaktif = SumberData::factory()->nonaktif()->create();

        // 1. Koordinat tidak valid & JSON rusak
        $this->actingAs($this->admin)
            ->post(route('admin.titik-panas.store'), [
                'sumber_id' => $sumberAktif->sumber_id,
                'latitude' => 95,
                'longitude' => -190,
                'atribut_titik_panas' => '{json tidak valid',
            ])
            ->assertSessionHasErrors(['latitude', 'longitude', 'atribut_titik_panas']);

        // 2. Sumber data nonaktif ditolak
        $this->actingAs($this->admin)
            ->post(route('admin.titik-panas.store'), [
                'sumber_id' => $sumberNonaktif->sumber_id,
                'latitude' => -6.78,
                'longitude' => 107.12,
            ])
            ->assertSessionHasErrors('sumber_id');

        // 3. Simpan pertama dengan ID eksternal
        $this->actingAs($this->admin)
            ->post(route('admin.titik-panas.store'), [
                'sumber_id' => $sumberAktif->sumber_id,
                'latitude' => -6.78,
                'longitude' => 107.12,
                'id_rekaman_eksternal' => 'EXT-UNIK-01',
            ])
            ->assertSessionHasNoErrors();

        // 4. Duplikat (sumber_id, id_rekaman_eksternal) ditolak
        $this->actingAs($this->admin)
            ->post(route('admin.titik-panas.store'), [
                'sumber_id' => $sumberAktif->sumber_id,
                'latitude' => -6.79,
                'longitude' => 107.13,
                'id_rekaman_eksternal' => 'EXT-UNIK-01',
            ])
            ->assertSessionHasErrors('id_rekaman_eksternal');

        // 5. ID eksternal sama pada sumber BERBEDA diperbolehkan
        $this->actingAs($this->admin)
            ->post(route('admin.titik-panas.store'), [
                'sumber_id' => $sumberAktifLain->sumber_id,
                'latitude' => -6.80,
                'longitude' => 107.14,
                'id_rekaman_eksternal' => 'EXT-UNIK-01',
            ])
            ->assertSessionHasNoErrors();

        $this->assertSame(2, TitikPanas::count());
    }

    public function test_admin_dapat_mengedit_dan_menghapus_titik_panas_serta_sinkron_di_peta(): void
    {
        $sumber = SumberData::factory()->aktif()->create();
        $awal = now('UTC')->subDay();

        $titik = TitikPanas::factory()->padaKoordinat(-6.70, 107.00)->create([
            'sumber_id' => $sumber->sumber_id,
            'id_rekaman_eksternal' => 'EDIT-01',
            'pertama_diimpor_pada' => $awal,
            'terakhir_diimpor_pada' => $awal,
        ]);

        $this->actingAs($this->admin)
            ->get(route('admin.titik-panas.edit', $titik))
            ->assertOk()
            ->assertSee('Edit Titik Panas #'.$titik->titik_panas_id)
            ->assertSee('-6.700000')
            ->assertSee('107.000000');

        $this->actingAs($this->admin)
            ->put(route('admin.titik-panas.update', $titik), [
                'sumber_id' => $sumber->sumber_id,
                'latitude' => -6.851111,
                'longitude' => 106.991111,
                'nilai_keyakinan' => '95.250',
                'id_rekaman_eksternal' => 'EDIT-01',
                'atribut_titik_panas' => '{"judul":"Hotspot Diperbarui"}',
            ])
            ->assertRedirect(route('admin.titik-panas.index'))
            ->assertSessionHasNoErrors();

        $titik->refresh();
        $koordinat = $titik->koordinat();

        $this->assertEqualsWithDelta(-6.851111, $koordinat['latitude'], 0.0001);
        $this->assertEqualsWithDelta(106.991111, $koordinat['longitude'], 0.0001);
        $this->assertTrue($titik->terakhir_diimpor_pada->greaterThan($awal));

        $this->actingAs($this->admin)
            ->get(route('peta.index'))
            ->assertOk()
            ->assertSee('Hotspot Diperbarui');

        // Hapus titik panas -> hilang dari daftar dan peta
        $this->actingAs($this->admin)
            ->delete(route('admin.titik-panas.destroy', $titik))
            ->assertRedirect(route('admin.titik-panas.index'));

        $this->assertDatabaseMissing('titik_panas', ['titik_panas_id' => $titik->titik_panas_id]);

        $petaSetelahHapus = $this->actingAs($this->admin)
            ->get(route('peta.index'))
            ->assertOk();

        $this->assertCount(0, $petaSetelahHapus->viewData('hotspots'));
    }

    public function test_konfirmasi_kesegaran_dan_penanda_usang_tampil_di_titik_panas_katalog_dan_peta(): void
    {
        $sumber = SumberData::factory()->aktif()->create([
            'nama_sumber' => 'Dataset VIIRS Riau',
            'interval_penyegaran_jam' => 6,
            'terakhir_diambil_pada' => now('UTC')->subHours(10),
            'status_kebaruan' => StatusKebaruan::UNKNOWN,
        ]);

        TitikPanas::factory()->create([
            'sumber_id' => $sumber->sumber_id,
            'id_rekaman_eksternal' => 'FRESH-CHECK-01',
        ]);

        // Pengingat visual muncul karena terakhir_diambil_pada > interval_penyegaran_jam
        $this->actingAs($this->admin)
            ->get(route('admin.titik-panas.index'))
            ->assertOk()
            ->assertSee('Perlu Konfirmasi / Pembaruan')
            ->assertSee('Belum Dikonfirmasi / UNKNOWN');

        // Tandai Usang (STALE)
        $this->actingAs($this->admin)
            ->patch(route('admin.titik-panas.sumber.usang', $sumber))
            ->assertRedirect();

        $this->assertSame(StatusKebaruan::STALE, $sumber->fresh()->status_kebaruan);

        $this->actingAs($this->admin)
            ->get(route('admin.titik-panas.index'))
            ->assertOk()
            ->assertSee('Data Usang / STALE');

        $this->actingAs($this->admin)
            ->get(route('katalog.sumber-data.show', $sumber))
            ->assertOk()
            ->assertSee('Data Usang / STALE')
            ->assertSee('Dataset VIIRS Riau');

        $this->actingAs($this->admin)
            ->get(route('katalog.sumber-data.index'))
            ->assertOk()
            ->assertSee('Data Usang / STALE');

        $masyarakat = Pengguna::factory()->masyarakat()->create();
        $petaUsang = $this->actingAs($masyarakat)
            ->get(route('peta.index'))
            ->assertOk()
            ->assertSee('Dataset VIIRS Riau')
            ->assertSee('Data Usang / STALE')
            ->assertSee('Peringatan: Ada sumber Data Usang (STALE)');

        $this->assertTrue($petaUsang->viewData('hotspots')[0]['is_stale']);

        // Konfirmasi Segar (FRESH)
        $this->actingAs($this->admin)
            ->patch(route('admin.titik-panas.sumber.segar', $sumber))
            ->assertRedirect();

        $sumberSegar = $sumber->fresh();
        $this->assertSame(StatusKebaruan::FRESH, $sumberSegar->status_kebaruan);
        $this->assertFalse($sumberSegar->perluKonfirmasiKebaruan());

        $this->actingAs($this->admin)
            ->get(route('katalog.sumber-data.show', $sumberSegar))
            ->assertOk()
            ->assertSee('Segar / FRESH');

        $petaSegar = $this->actingAs($masyarakat)
            ->get(route('peta.index'))
            ->assertOk()
            ->assertSee('Segar / FRESH')
            ->assertDontSee('Peringatan: Ada sumber Data Usang (STALE)');

        $this->assertFalse($petaSegar->viewData('hotspots')[0]['is_stale']);
    }

    public function test_seeder_titik_panas_idempoten(): void
    {
        $this->seed(SumberDataSeeder::class);
        $this->seed(TitikPanasSeeder::class);
        $this->seed(TitikPanasSeeder::class);

        $this->assertSame(3, TitikPanas::query()->count());
    }
}
