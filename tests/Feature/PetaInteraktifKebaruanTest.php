<?php

namespace Tests\Feature;

use App\Enums\StatusKebaruan;
use App\Models\SumberData;
use App\Models\TitikPanas;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PetaInteraktifKebaruanTest extends TestCase
{
    use RefreshDatabase;

    public function test_titik_panas_lewat_interval_otomatis_menjadi_stale_saat_dibaca(): void
    {
        $sumberLewat = SumberData::factory()->aktif()->create([
            'nama_sumber' => 'VIIRS Lewat Interval',
            'interval_penyegaran_jam' => 6,
            'terakhir_diambil_pada' => now('UTC')->subHours(10),
            'status_kebaruan' => StatusKebaruan::FRESH,
        ]);

        TitikPanas::factory()->create([
            'sumber_id' => $sumberLewat->sumber_id,
            'id_rekaman_eksternal' => 'AUTO-STALE-01',
        ]);

        $sumberSegar = SumberData::factory()->aktif()->create([
            'nama_sumber' => 'VIIRS Masih Segar',
            'interval_penyegaran_jam' => 6,
            'terakhir_diambil_pada' => now('UTC')->subHours(2),
            'status_kebaruan' => StatusKebaruan::FRESH,
        ]);

        TitikPanas::factory()->create([
            'sumber_id' => $sumberSegar->sumber_id,
            'id_rekaman_eksternal' => 'STILL-FRESH-01',
        ]);

        // Halaman Peta Interaktif otomatis menandai yang lewat interval sebagai STALE.
        $peta = $this->get(route('peta.index'))
            ->assertOk()
            ->assertSee('Data Usang / STALE')
            ->assertSee('Peringatan: Ada sumber Data Usang (STALE)');

        $hotspots = collect($peta->viewData('hotspots'))->keyBy('kode');
        $this->assertTrue($hotspots['AUTO-STALE-01']['is_stale']);
        $this->assertSame('STALE', $hotspots['AUTO-STALE-01']['status_kebaruan']);
        $this->assertFalse($hotspots['STILL-FRESH-01']['is_stale']);
        $this->assertSame('FRESH', $hotspots['STILL-FRESH-01']['status_kebaruan']);

        // Endpoint JSON juga mengembalikan status efektif yang sama.
        $json = $this->getJson(route('peta.titik-panas'))->assertOk();
        $sources = collect($json->json('sources'))->keyBy('nama_sumber');
        $this->assertSame('STALE', $sources['VIIRS Lewat Interval']['status_kebaruan']);
        $this->assertSame('FRESH', $sources['VIIRS Masih Segar']['status_kebaruan']);

        // Nilai mentah di database tetap tidak diubah oleh operasi baca.
        $this->assertSame(StatusKebaruan::FRESH, $sumberLewat->fresh()->status_kebaruan);
    }
}
