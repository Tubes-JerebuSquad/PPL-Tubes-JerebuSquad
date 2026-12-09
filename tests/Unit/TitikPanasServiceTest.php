<?php

namespace Tests\Unit;

use App\Enums\StatusKebaruan;
use App\Models\SumberData;
use App\Models\TitikPanas;
use App\Services\TitikPanasService;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;
use Tests\TestCase;

class TitikPanasServiceTest extends TestCase
{
    use RefreshDatabase;

    private TitikPanasService $service;

    protected function setUp(): void
    {
        parent::setUp();

        $this->service = new TitikPanasService;
    }

    public function test_validasi_koordinat_menerima_batas_valid_dan_menolak_di_luar_rentang(): void
    {
        $this->service->validasiKoordinat(-90.0, -180.0);
        $this->service->validasiKoordinat(90.0, 180.0);
        $this->service->validasiKoordinat(0.0, 0.0);

        $this->expectException(InvalidArgumentException::class);
        $this->service->validasiKoordinat(-90.001, 107.0);
    }

    public function test_validasi_koordinat_menolak_longitude_di_luar_rentang(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->service->validasiKoordinat(-6.7, 180.5);
    }

    public function test_parse_atribut_json_menangani_input_valid_kosong_dan_rusak(): void
    {
        $this->assertNull($this->service->parseAtributJson(null));
        $this->assertNull($this->service->parseAtributJson('   '));
        $this->assertSame(['satelit' => 'VIIRS'], $this->service->parseAtributJson(['satelit' => 'VIIRS']));
        $this->assertSame(['satelit' => 'VIIRS'], $this->service->parseAtributJson('{"satelit":"VIIRS"}'));

        $this->expectException(InvalidArgumentException::class);
        $this->service->parseAtributJson('{rusak');
    }

    public function test_parse_atribut_json_menolak_skalar_atau_non_string(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->service->parseAtributJson('12345');
    }

    public function test_simpan_membuat_titik_panas_geometri_dan_memperbarui_terakhir_diambil_pada(): void
    {
        $sumber = SumberData::factory()->aktif()->create([
            'terakhir_diambil_pada' => null,
        ]);

        $titik = $this->service->simpan([
            'sumber_id' => $sumber->sumber_id,
            'latitude' => -6.785123,
            'longitude' => 107.125456,
            'terdeteksi_pada' => '2026-12-09 01:30:00',
            'nilai_keyakinan' => 89.4567,
            'id_rekaman_eksternal' => 'EXT-001',
            'atribut_titik_panas' => '{"satelit":"VIIRS","wilayah":"Kab. Cianjur"}',
        ]);

        $koordinat = $titik->koordinat();

        $this->assertEqualsWithDelta(-6.785123, $koordinat['latitude'], 0.0001);
        $this->assertEqualsWithDelta(107.125456, $koordinat['longitude'], 0.0001);
        $this->assertSame('EXT-001', $titik->id_rekaman_eksternal);
        $this->assertSame('89.457', (string) $titik->nilai_keyakinan);
        $this->assertSame(['satelit' => 'VIIRS', 'wilayah' => 'Kab. Cianjur'], $titik->atribut_titik_panas);
        $this->assertNotNull($titik->pertama_diimpor_pada);
        $this->assertNotNull($titik->terakhir_diimpor_pada);

        $sumber->refresh();
        $this->assertNotNull($sumber->terakhir_diambil_pada);
    }

    public function test_simpan_menolak_duplikat_sumber_dan_id_rekaman_eksternal(): void
    {
        $sumber = SumberData::factory()->aktif()->create();

        $this->service->simpan([
            'sumber_id' => $sumber->sumber_id,
            'latitude' => -6.78,
            'longitude' => 107.12,
            'id_rekaman_eksternal' => 'DUP-01',
        ]);

        // Kosong / null boleh lebih dari satu pada sumber yang sama
        $this->service->simpan([
            'sumber_id' => $sumber->sumber_id,
            'latitude' => -6.79,
            'longitude' => 107.13,
            'id_rekaman_eksternal' => '',
        ]);
        $this->service->simpan([
            'sumber_id' => $sumber->sumber_id,
            'latitude' => -6.80,
            'longitude' => 107.14,
            'id_rekaman_eksternal' => null,
        ]);

        $this->assertSame(3, TitikPanas::count());

        $this->expectException(ValidationException::class);
        $this->service->simpan([
            'sumber_id' => $sumber->sumber_id,
            'latitude' => -6.81,
            'longitude' => 107.15,
            'id_rekaman_eksternal' => 'DUP-01',
        ]);
    }

    public function test_perbarui_mengubah_koordinat_dan_terakhir_diimpor_pada(): void
    {
        $sumber = SumberData::factory()->aktif()->create();
        $awal = CarbonImmutable::now('UTC')->subDays(2);

        $titik = TitikPanas::factory()->create([
            'sumber_id' => $sumber->sumber_id,
            'pertama_diimpor_pada' => $awal,
            'terakhir_diimpor_pada' => $awal,
        ]);

        $diperbarui = $this->service->perbarui($titik, [
            'sumber_id' => $sumber->sumber_id,
            'latitude' => -6.912345,
            'longitude' => 106.876543,
            'nilai_keyakinan' => 75.5,
            'id_rekaman_eksternal' => 'UPD-99',
            'atribut_titik_panas' => '{"catatan":"Revisi lokasi"}',
        ]);

        $koordinat = $diperbarui->koordinat();

        $this->assertEqualsWithDelta(-6.912345, $koordinat['latitude'], 0.0001);
        $this->assertEqualsWithDelta(106.876543, $koordinat['longitude'], 0.0001);
        $this->assertSame('UPD-99', $diperbarui->id_rekaman_eksternal);
        $this->assertSame($awal->toDateTimeString(), $diperbarui->pertama_diimpor_pada->toDateTimeString());
        $this->assertTrue($diperbarui->terakhir_diimpor_pada->greaterThan($awal));
    }

    public function test_konfirmasi_segar_dan_tandai_usang_mengubah_status_kebaruan(): void
    {
        $sumber = SumberData::factory()->aktif()->create([
            'status_kebaruan' => StatusKebaruan::UNKNOWN,
            'terakhir_diambil_pada' => null,
        ]);

        $segar = $this->service->konfirmasiSegar($sumber);
        $this->assertSame(StatusKebaruan::FRESH, $segar->status_kebaruan);
        $this->assertNotNull($segar->terakhir_diambil_pada);

        $waktuKonfirmasi = $segar->terakhir_diambil_pada->toDateTimeString();

        $usang = $this->service->tandaiUsang($segar);
        $this->assertSame(StatusKebaruan::STALE, $usang->status_kebaruan);
        $this->assertSame($waktuKonfirmasi, $usang->terakhir_diambil_pada->toDateTimeString());
    }

    public function test_data_peta_interaktif_dan_perlu_konfirmasi_kebaruan(): void
    {
        $sumber = SumberData::factory()->aktif()->create([
            'nama_sumber' => 'Sumber Uji Peta',
            'interval_penyegaran_jam' => 6,
            'status_kebaruan' => StatusKebaruan::STALE,
            'terakhir_diambil_pada' => now('UTC')->subHours(8),
        ]);

        $this->assertTrue($sumber->perluKonfirmasiKebaruan());
        $this->assertSame(StatusKebaruan::UNKNOWN, StatusKebaruan::fromString('tidak_valid'));
        $this->assertArrayHasKey('FRESH', StatusKebaruan::pilihan());

        $this->service->simpan([
            'sumber_id' => $sumber->sumber_id,
            'latitude' => -6.78,
            'longitude' => 107.12,
            'nilai_keyakinan' => 92.125,
            'id_rekaman_eksternal' => 'MAP-01',
            'atribut_titik_panas' => '{"judul":"Hotspot Uji","wilayah":"Kab. Cianjur","satelit":"VIIRS","suhu_kecerahan":340.5}',
        ]);

        // Setelah simpan, terakhir_diambil_pada diperbarui ke sekarang sehingga belum melewati interval 6 jam
        $sumber->refresh();
        $this->assertFalse($sumber->perluKonfirmasiKebaruan());

        $fitur = $this->service->dataPetaInteraktif();
        $this->assertCount(1, $fitur);
        $this->assertSame('MAP-01', $fitur[0]['kode']);
        $this->assertSame('Hotspot Uji', $fitur[0]['judul']);
        $this->assertSame('Kab. Cianjur', $fitur[0]['wilayah']);
        $this->assertSame('STALE', $fitur[0]['status_kebaruan']);
        $this->assertTrue($fitur[0]['is_stale']);
        $this->assertEqualsWithDelta(-6.78, $fitur[0]['coords'][0], 0.0001);
        $this->assertEqualsWithDelta(107.12, $fitur[0]['coords'][1], 0.0001);
    }
}
