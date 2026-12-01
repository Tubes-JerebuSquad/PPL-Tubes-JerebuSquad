<?php

namespace Tests\Feature\Masyarakat;

use App\Enums\StatusKegiatan;
use App\Enums\StatusPendaftaran;
use App\Models\KegiatanKonservasi;
use App\Models\Partisipasi;
use App\Models\Pengguna;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PartisipasiKegiatanTest extends TestCase
{
    use RefreshDatabase;

    public function test_tamu_diarahkan_ke_halaman_login(): void
    {
        $this->get(route('masyarakat.kegiatan.index'))->assertRedirect(route('login'));
    }

    public function test_peran_selain_masyarakat_ditolak(): void
    {
        $this->actingAs(Pengguna::factory()->pengawas()->create())
            ->get(route('masyarakat.kegiatan.index'))
            ->assertForbidden();
    }

    public function test_hanya_kegiatan_terbuka_tampil_di_daftar(): void
    {
        KegiatanKonservasi::factory()->diterbitkan()->create(['nama_kegiatan' => 'Kegiatan Terbuka']);
        KegiatanKonservasi::factory()->create(['nama_kegiatan' => 'Kegiatan Draf']);
        KegiatanKonservasi::factory()->dibatalkan()->create(['nama_kegiatan' => 'Kegiatan Batal']);
        KegiatanKonservasi::factory()->diterbitkan()->create([
            'nama_kegiatan' => 'Kegiatan Lewat',
            'tanggal_mulai' => now()->subDays(10)->toDateString(),
            'tanggal_selesai' => now()->subDays(2)->toDateString(),
        ]);

        $this->actingAs(Pengguna::factory()->masyarakat()->create())
            ->get(route('masyarakat.kegiatan.index'))
            ->assertOk()
            ->assertSee('Kegiatan Terbuka')
            ->assertDontSee('Kegiatan Draf')
            ->assertDontSee('Kegiatan Batal')
            ->assertDontSee('Kegiatan Lewat');
    }

    public function test_masyarakat_dapat_mendaftar_pada_kegiatan_terbuka(): void
    {
        $warga = Pengguna::factory()->masyarakat()->create();
        $kegiatan = KegiatanKonservasi::factory()->diterbitkan()->create();

        $this->actingAs($warga)
            ->post(route('masyarakat.kegiatan.daftar', $kegiatan))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('partisipasi', [
            'kegiatan_id' => $kegiatan->kegiatan_id,
            'pengguna_id' => $warga->pengguna_id,
            'status_pendaftaran' => StatusPendaftaran::TERDAFTAR->value,
        ]);
    }

    public function test_pendaftaran_ganda_ditolak(): void
    {
        $warga = Pengguna::factory()->masyarakat()->create();
        $kegiatan = KegiatanKonservasi::factory()->diterbitkan()->create();

        $this->actingAs($warga)->post(route('masyarakat.kegiatan.daftar', $kegiatan));

        $this->post(route('masyarakat.kegiatan.daftar', $kegiatan))
            ->assertSessionHasErrors('pendaftaran');

        $this->assertDatabaseCount('partisipasi', 1);
    }

    public function test_kegiatan_tertutup_tidak_menerima_pendaftar(): void
    {
        $this->actingAs(Pengguna::factory()->masyarakat()->create());

        $tertutup = [
            KegiatanKonservasi::factory()->create(),
            KegiatanKonservasi::factory()->dibatalkan()->create(),
            KegiatanKonservasi::factory()->create(['status_kegiatan' => StatusKegiatan::SELESAI->value]),
            KegiatanKonservasi::factory()->diterbitkan()->create([
                'tanggal_mulai' => now()->subDays(10)->toDateString(),
                'tanggal_selesai' => now()->subDays(2)->toDateString(),
            ]),
        ];

        foreach ($tertutup as $kegiatan) {
            $this->post(route('masyarakat.kegiatan.daftar', $kegiatan))
                ->assertSessionHasErrors('pendaftaran');
        }

        $this->assertDatabaseCount('partisipasi', 0);
    }

    public function test_kegiatan_penuh_tidak_menerima_pendaftar_baru(): void
    {
        $warga = Pengguna::factory()->masyarakat()->create();
        $kegiatan = KegiatanKonservasi::factory()->diterbitkan()->create(['kuota_peserta' => 1]);
        Partisipasi::factory()->create(['kegiatan_id' => $kegiatan->kegiatan_id]);

        $this->actingAs($warga)
            ->post(route('masyarakat.kegiatan.daftar', $kegiatan))
            ->assertSessionHasErrors('pendaftaran');

        $this->assertDatabaseMissing('partisipasi', ['pengguna_id' => $warga->pengguna_id]);
    }

    public function test_status_pendaftaran_terlihat_dan_pendaftaran_dapat_dibatalkan_lalu_diulang(): void
    {
        $warga = Pengguna::factory()->masyarakat()->create();
        $kegiatan = KegiatanKonservasi::factory()->diterbitkan()->create();

        $this->actingAs($warga)->post(route('masyarakat.kegiatan.daftar', $kegiatan));

        $this->get(route('masyarakat.kegiatan.show', $kegiatan))
            ->assertOk()
            ->assertSee('Status pendaftaran: Terdaftar');

        $this->patch(route('masyarakat.kegiatan.batal', $kegiatan))->assertSessionHasNoErrors();

        $this->get(route('masyarakat.kegiatan.show', $kegiatan))
            ->assertSee('Status pendaftaran: Dibatalkan');

        $this->post(route('masyarakat.kegiatan.daftar', $kegiatan))->assertSessionHasNoErrors();

        $this->assertDatabaseCount('partisipasi', 1);
        $this->assertDatabaseHas('partisipasi', [
            'pengguna_id' => $warga->pengguna_id,
            'status_pendaftaran' => StatusPendaftaran::TERDAFTAR->value,
        ]);
    }

    public function test_pembatalan_membebaskan_kuota(): void
    {
        $warga = Pengguna::factory()->masyarakat()->create();
        $lain = Pengguna::factory()->create(['peran_id' => $warga->peran_id]);
        $kegiatan = KegiatanKonservasi::factory()->diterbitkan()->create(['kuota_peserta' => 1]);

        $this->actingAs($warga)->post(route('masyarakat.kegiatan.daftar', $kegiatan));
        $this->actingAs($lain)->post(route('masyarakat.kegiatan.daftar', $kegiatan))
            ->assertSessionHasErrors('pendaftaran');

        $this->actingAs($warga)->patch(route('masyarakat.kegiatan.batal', $kegiatan));
        $this->actingAs($lain)->post(route('masyarakat.kegiatan.daftar', $kegiatan))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('partisipasi', [
            'pengguna_id' => $lain->pengguna_id,
            'status_pendaftaran' => StatusPendaftaran::TERDAFTAR->value,
        ]);
    }

    public function test_pendaftaran_saya_hanya_menampilkan_milik_sendiri(): void
    {
        $warga = Pengguna::factory()->masyarakat()->create();

        Partisipasi::factory()->create([
            'pengguna_id' => $warga->pengguna_id,
            'kegiatan_id' => KegiatanKonservasi::factory()->diterbitkan()->create(['nama_kegiatan' => 'Milik Saya']),
        ]);
        Partisipasi::factory()->create([
            'kegiatan_id' => KegiatanKonservasi::factory()->diterbitkan()->create(['nama_kegiatan' => 'Milik Orang Lain']),
        ]);

        $this->actingAs($warga)
            ->get(route('masyarakat.pendaftaran.saya'))
            ->assertOk()
            ->assertSee('Milik Saya')
            ->assertDontSee('Milik Orang Lain');
    }

    public function test_draf_tidak_dapat_dilihat_dan_pembatalan_tanpa_pendaftaran_ditolak(): void
    {
        $this->actingAs(Pengguna::factory()->masyarakat()->create());

        $draf = KegiatanKonservasi::factory()->create();
        $terbit = KegiatanKonservasi::factory()->diterbitkan()->create();

        $this->get(route('masyarakat.kegiatan.show', $draf))->assertNotFound();
        $this->patch(route('masyarakat.kegiatan.batal', $terbit))->assertNotFound();
    }
}