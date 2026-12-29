<?php

namespace Tests\Feature\Layout;

use App\Models\Pengguna;
use App\Models\TugasInspeksi;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SidebarPetugasActiveStateTest extends TestCase
{
    use RefreshDatabase;

    public function test_halaman_daftar_utama_hanya_menandai_menu_surat_tugas_inspeksi(): void
    {
        $petugas = Pengguna::factory()->petugasLapangan()->create();

        $respons = $this->actingAs($petugas)->get(route('petugas.tugas.index'));

        $respons->assertOk();
        $this->assertSame(['Surat Tugas Inspeksi'], $this->menuAktif($respons->getContent()));
    }

    public function test_halaman_detail_penugasan_hanya_menandai_menu_surat_tugas_inspeksi(): void
    {
        $petugas = Pengguna::factory()->petugasLapangan()->create();
        $tugas = TugasInspeksi::factory()->untukPetugas($petugas)->create();

        $respons = $this->actingAs($petugas)->get(route('petugas.tugas.show', $tugas->tugas_inspeksi_id));

        $respons->assertOk();
        $this->assertSame(['Surat Tugas Inspeksi'], $this->menuAktif($respons->getContent()));
    }

    public function test_halaman_daftar_lama_tetap_menandai_menu_surat_tugas_inspeksi(): void
    {
        $petugas = Pengguna::factory()->petugasLapangan()->create();

        $respons = $this->actingAs($petugas)->get(route('inspeksi.tugas.index'));

        $respons->assertOk();
        $this->assertSame(['Surat Tugas Inspeksi'], $this->menuAktif($respons->getContent()));
    }

    public function test_halaman_pemilihan_hanya_menandai_menu_input_hasil_lapangan(): void
    {
        $petugas = Pengguna::factory()->petugasLapangan()->create();

        $respons = $this->actingAs($petugas)->get(route('inspeksi.tugas.isi'));

        $respons->assertOk();
        $this->assertSame(['Input Hasil Lapangan'], $this->menuAktif($respons->getContent()));
    }

    public function test_halaman_detail_hanya_menandai_menu_surat_tugas_inspeksi(): void
    {
        $petugas = Pengguna::factory()->petugasLapangan()->create();
        $tugas = TugasInspeksi::factory()->untukPetugas($petugas)->create();

        $respons = $this->actingAs($petugas)->get(route('inspeksi.tugas.show', $tugas));

        $respons->assertOk();
        $this->assertSame(['Surat Tugas Inspeksi'], $this->menuAktif($respons->getContent()));
    }

    public function test_halaman_formulir_hanya_menandai_menu_input_hasil_lapangan(): void
    {
        $petugas = Pengguna::factory()->petugasLapangan()->create();
        $tugas = TugasInspeksi::factory()->untukPetugas($petugas)->create();

        $respons = $this->actingAs($petugas)->get(route('inspeksi.tugas.form', $tugas));

        $respons->assertOk();
        $this->assertSame(['Input Hasil Lapangan'], $this->menuAktif($respons->getContent()));
    }

    public function test_endpoint_hasil_tidak_menandai_menu_sidebar(): void
    {
        $petugas = Pengguna::factory()->petugasLapangan()->create();
        $tugas = TugasInspeksi::factory()->untukPetugas($petugas)->create();

        $respons = $this->actingAs($petugas)->get(route('inspeksi.tugas.hasil', $tugas));

        $respons->assertOk();
        $respons->assertHeader('Content-Type', 'application/json');
        $this->assertStringNotContainsString('aria-current', (string) $respons->getContent());
    }

    /**
     * Ambil label menu yang ditandai aktif pada sidebar desktop dan mobile.
     *
     * @return array<int, string>
     */
    private function menuAktif(string $html): array
    {
        preg_match_all(
            '/<a\s+href="[^"]*"\s+class="nav-item [^"]*"\s+aria-current="page"\s*>(.*?)<\/a>/s',
            $html,
            $cocok,
        );

        return collect($cocok[1])
            ->map(fn (string $blok) => trim(strip_tags($blok)))
            ->unique()
            ->values()
            ->all();
    }
}
