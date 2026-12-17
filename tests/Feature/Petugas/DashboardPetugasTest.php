<?php

namespace Tests\Feature\Petugas;

use App\Models\Pengguna;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardPetugasTest extends TestCase
{
    use RefreshDatabase;

    public function test_menu_kerja_lapangan_mengarah_ke_route_yang_tersedia(): void
    {
        $petugas = Pengguna::factory()->petugasLapangan()->create();

        $respons = $this->actingAs($petugas)->get(route('petugas.dashboard'));

        $respons->assertOk()
            ->assertSee('Menu Kerja Lapangan')
            ->assertDontSee('Peta Penunjuk Arah')
            ->assertDontSee('href="#"', false);

        $html = (string) $respons->getContent();

        $this->assertKartuMengarahKe($html, 'Daftar Surat Tugas', route('inspeksi.tugas.index'));
        $this->assertKartuMengarahKe($html, 'Input Hasil Inspeksi', route('inspeksi.tugas.index'));
        $this->assertKartuMengarahKe($html, 'Peta Interaktif', route('peta.index'));
    }

    public function test_peran_selain_petugas_lapangan_dan_tamu_tidak_dapat_mengakses_dashboard_petugas(): void
    {
        $this->get(route('petugas.dashboard'))->assertRedirect(route('login'));

        $this->actingAs(Pengguna::factory()->admin()->create())
            ->get(route('petugas.dashboard'))
            ->assertForbidden();

        $this->actingAs(Pengguna::factory()->pengawas()->create())
            ->get(route('petugas.dashboard'))
            ->assertForbidden();

        $this->actingAs(Pengguna::factory()->masyarakat()->create())
            ->get(route('petugas.dashboard'))
            ->assertForbidden();
    }

    private function assertKartuMengarahKe(string $html, string $label, string $url): void
    {
        $pola = '/<a href="'.preg_quote($url, '/').'"[^>]*>\s*<span[^>]*>'.preg_quote($label, '/').'<\/span>/';

        $this->assertMatchesRegularExpression($pola, $html, "Kartu {$label} tidak mengarah ke {$url}.");
    }
}
