<?php

namespace Tests\Feature\Pengawas;

use App\Enums\StatusLaporan;
use App\Models\Laporan;
use App\Models\Pengguna;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class VerifikasiLaporanTest extends TestCase
{
    use RefreshDatabase;

    public function test_non_pengawas_tidak_boleh_mengakses_verifikasi(): void
    {
        $laporan = Laporan::factory()->create([
            'status_laporan' => StatusLaporan::MENUNGGU_VERIFIKASI->value,
        ]);

        $warga = $laporan->pelapor;

        $this->actingAs($warga)
            ->get(route('pengawas.verifikasi-laporan.index'))
            ->assertForbidden();

        $this->actingAs($warga)
            ->post(route('pengawas.verifikasi-laporan.verifikasi', $laporan))
            ->assertForbidden();
    }

    public function test_pengawas_dapat_memverifikasi_dan_mencatat_peristiwa(): void
    {
        $pengawas = Pengguna::factory()->pengawas()->create();
        $laporan = Laporan::factory()->create([
            'status_laporan' => StatusLaporan::MENUNGGU_VERIFIKASI->value,
        ]);

        $this->actingAs($pengawas)
            ->post(route('pengawas.verifikasi-laporan.verifikasi', $laporan), [
                'tingkat_urgensi' => 'TINGGI',
                'catatan' => 'Bukti valid dan lokasi sesuai.',
            ])
            ->assertRedirect(route('pengawas.verifikasi-laporan.show', $laporan));

        $this->assertDatabaseHas('laporan', [
            'laporan_id' => $laporan->laporan_id,
            'status_laporan' => StatusLaporan::DIVERIFIKASI->value,
        ]);

        $this->assertDatabaseHas('peristiwa_laporan', [
            'laporan_id' => $laporan->laporan_id,
            'jenis_peristiwa' => 'VERIFIKASI',
        ]);
    }

    public function test_kembalikan_dan_tolak_mewajibkan_catatan(): void
    {
        $pengawas = Pengguna::factory()->pengawas()->create();
        $laporan = Laporan::factory()->create([
            'status_laporan' => StatusLaporan::MENUNGGU_VERIFIKASI->value,
        ]);

        $this->actingAs($pengawas)
            ->post(route('pengawas.verifikasi-laporan.kembalikan', $laporan), ['catatan' => ''])
            ->assertSessionHasErrors('catatan');

        $this->actingAs($pengawas)
            ->post(route('pengawas.verifikasi-laporan.tolak', $laporan), ['catatan' => 'ok'])
            ->assertSessionHasErrors('catatan');
    }
}