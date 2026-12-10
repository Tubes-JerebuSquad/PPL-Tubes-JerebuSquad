<?php

namespace Tests\Feature\Middleware;

use App\Models\Pengguna;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class HanyaPetugasLapanganTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Route::middleware(['web', 'petugas-lapangan'])->get('/_tes-petugas-lapangan', fn () => 'ok');
    }

    public function test_petugas_lapangan_aktif_boleh_masuk(): void
    {
        $petugas = Pengguna::factory()->petugasLapangan()->create();

        $this->actingAs($petugas)->get('/_tes-petugas-lapangan')->assertOk();
    }

    public function test_petugas_lapangan_nonaktif_ditolak(): void
    {
        $petugas = Pengguna::factory()->petugasLapangan()->nonaktif()->create();

        $this->actingAs($petugas)->get('/_tes-petugas-lapangan')->assertForbidden();
    }

    public function test_peran_selain_petugas_lapangan_ditolak(): void
    {
        $admin = Pengguna::factory()->admin()->create();
        $pengawas = Pengguna::factory()->pengawas()->create();
        $masyarakat = Pengguna::factory()->masyarakat()->create();

        $this->actingAs($admin)->get('/_tes-petugas-lapangan')->assertForbidden();
        $this->actingAs($pengawas)->get('/_tes-petugas-lapangan')->assertForbidden();
        $this->actingAs($masyarakat)->get('/_tes-petugas-lapangan')->assertForbidden();
    }

    public function test_tamu_yang_belum_login_ditolak(): void
    {
        $this->get('/_tes-petugas-lapangan')->assertForbidden();
    }
}
