<?php

namespace Tests\Feature;

use App\Enums\StatusKebaruan;
use App\Enums\StatusKegiatan;
use App\Enums\StatusPendaftaran;
use App\Enums\StatusPublikasi;
use App\Models\Kawasan;
use App\Models\KegiatanKonservasi;
use App\Models\MateriEdukasi;
use App\Models\Partisipasi;
use App\Models\Pengguna;
use App\Models\Peran;
use App\Models\SumberData;
use Database\Seeders\WilayahSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class GuestModeTest extends TestCase
{
    use RefreshDatabase;

    private function buatKawasan(string $nama, bool $aktif = true, ?int $sumberId = null): Kawasan
    {
        $this->seed(WilayahSeeder::class);
        $wilayahId = (int) DB::table('wilayah')->where('kode_wilayah', '3201')->value('wilayah_id');

        return Kawasan::factory()->create([
            'wilayah_id' => $wilayahId,
            'nama_kawasan' => $nama,
            'is_aktif' => $aktif,
            'sumber_id' => $sumberId,
        ]);
    }

    public function test_us_g01_tamu_dapat_mengakses_peta_publik_dengan_disclaimer_tanpa_kebocoran_pelapor(): void
    {
        $warga = Pengguna::factory()->masyarakat()->create([
            'nama_lengkap' => 'Nama Rahasia Warga',
            'email' => 'rahasia.warga@example.test',
        ]);

        $kawasanAktif = $this->buatKawasan('Hutan Publik Aktif', true);
        $kawasanNonaktif = $this->buatKawasan('Hutan Arsip Nonaktif', false);

        DB::table('laporan')->insert([
            'kode_laporan' => 'LAP-PUB-01',
            'pelapor_id' => $warga->pengguna_id,
            'wilayah_id' => $kawasanAktif->wilayah_id,
            'kawasan_id' => $kawasanAktif->kawasan_id,
            'kategori' => 'kebakaran',
            'deskripsi' => 'Laporan terverifikasi uji publik.',
            'insiden_pada' => now(),
            'lokasi' => DB::getDriverName() === 'pgsql'
                ? DB::raw('ST_SetSRID(ST_MakePoint(106.9, -6.6), 4326)')
                : 'POINT(106.9 -6.6)',
            'status_laporan' => 'DIVERIFIKASI',
            'diserahkan_pada' => now(),
            'dibuat_pada' => now(),
            'diperbarui_pada' => now(),
        ]);

        $respons = $this->get(route('peta.index'));

        $respons->assertOk()
            ->assertSee('Mode Tamu (Baca-Saja)')
            ->assertSee('prototipe akademik', false)
            ->assertSee('Laporkan Kerusakan (Perlu Login)')
            ->assertDontSee('Nama Rahasia Warga')
            ->assertDontSee('rahasia.warga@example.test')
            ->assertDontSee($kawasanNonaktif->nama_kawasan);

        $this->getJson(route('peta.titik-panas'))->assertOk();
    }

    public function test_us_g02_direktori_kawasan_publik_hanya_menampilkan_kawasan_aktif_dan_mendukung_empty_state(): void
    {
        $sumber = SumberData::factory()->aktif()->create([
            'nama_sumber' => 'Sumber KLHK Publik',
            'status_kebaruan' => StatusKebaruan::FRESH,
            'terakhir_diambil_pada' => now('UTC')->subHour(),
        ]);

        $aktif = $this->buatKawasan('Kawasan Hijau Aktif', true, $sumber->sumber_id);
        $nonaktif = $this->buatKawasan('Kawasan Nonaktif Rahasia', false, $sumber->sumber_id);

        $this->get(route('publik.kawasan.index'))
            ->assertOk()
            ->assertSee('Kawasan Hijau Aktif')
            ->assertSee('Sumber KLHK Publik')
            ->assertDontSee('Kawasan Nonaktif Rahasia');

        $this->get(route('publik.kawasan.show', $aktif))
            ->assertOk()
            ->assertSee('Kawasan Hijau Aktif')
            ->assertSee('Sumber KLHK Publik');

        // Akses langsung ke kawasan nonaktif harus 404.
        $this->get(route('publik.kawasan.show', $nonaktif))->assertNotFound();

        // Pencarian kosong menampilkan empty state rapi tanpa error.
        $this->get(route('publik.kawasan.index', ['cari' => 'TIDAK_ADA_KATA_KUNCI_XYZ']))
            ->assertOk()
            ->assertSee('Tidak ada kawasan aktif yang ditemukan.');
    }

    public function test_us_g03_materi_edukasi_dan_kegiatan_konservasi_publik_memfilter_status_dan_privasi(): void
    {
        $pengawas = Pengguna::factory()->pengawas()->create();
        $wargaPeserta = Pengguna::factory()->masyarakat()->create([
            'nama_lengkap' => 'Peserta Privat Satu',
            'email' => 'peserta.privat@example.test',
        ]);

        $terbit = MateriEdukasi::factory()->create([
            'judul' => 'Panduan Edukasi Terbit',
            'status_publikasi' => StatusPublikasi::PUBLISHED,
            'dipublikasikan_pada' => now(),
            'dibuat_oleh' => $pengawas->pengguna_id,
        ]);

        $draf = MateriEdukasi::factory()->create([
            'judul' => 'Materi Draf Rahasia',
            'status_publikasi' => StatusPublikasi::DRAFT,
            'dibuat_oleh' => $pengawas->pengguna_id,
        ]);

        $arsip = MateriEdukasi::factory()->create([
            'judul' => 'Materi Arsip Lama',
            'status_publikasi' => StatusPublikasi::ARCHIVED,
            'dibuat_oleh' => $pengawas->pengguna_id,
        ]);

        $this->get(route('edukasi.index'))
            ->assertOk()
            ->assertSee('Panduan Edukasi Terbit')
            ->assertDontSee('Materi Draf Rahasia')
            ->assertDontSee('Materi Arsip Lama');

        $this->get(route('edukasi.show', $terbit))->assertOk();
        $this->get(route('edukasi.show', $draf))->assertNotFound();
        $this->get(route('edukasi.show', $arsip))->assertNotFound();

        $kawasan = $this->buatKawasan('Kawasan Konservasi Terbuka', true);

        $kegiatanTerbuka = KegiatanKonservasi::factory()->create([
            'kawasan_id' => $kawasan->kawasan_id,
            'direncanakan_oleh' => $pengawas->pengguna_id,
            'nama_kegiatan' => 'Tanam Pohon Bersama',
            'status_kegiatan' => StatusKegiatan::DITERBITKAN,
            'tanggal_mulai' => today()->addDays(2),
            'tanggal_selesai' => today()->addDays(10),
        ]);

        $kegiatanDraf = KegiatanKonservasi::factory()->create([
            'kawasan_id' => $kawasan->kawasan_id,
            'direncanakan_oleh' => $pengawas->pengguna_id,
            'nama_kegiatan' => 'Rencana Internal Draf',
            'status_kegiatan' => StatusKegiatan::DRAF,
            'tanggal_mulai' => today()->addDays(2),
            'tanggal_selesai' => today()->addDays(10),
        ]);

        Partisipasi::create([
            'kegiatan_id' => $kegiatanTerbuka->kegiatan_id,
            'pengguna_id' => $wargaPeserta->pengguna_id,
            'status_pendaftaran' => StatusPendaftaran::TERDAFTAR->value,
        ]);

        $this->get(route('publik.kegiatan.index'))
            ->assertOk()
            ->assertSee('Tanam Pohon Bersama')
            ->assertDontSee('Rencana Internal Draf')
            ->assertDontSee('Peserta Privat Satu');

        $this->get(route('publik.kegiatan.show', $kegiatanTerbuka))
            ->assertOk()
            ->assertSee('Tanam Pohon Bersama')
            ->assertSee('Daftar Kegiatan (Perlu Login)')
            ->assertDontSee('Peserta Privat Satu')
            ->assertDontSee('peserta.privat@example.test');

        $this->get(route('publik.kegiatan.show', $kegiatanDraf))->assertNotFound();
    }

    public function test_us_g04_cta_tamu_menyimpan_intended_url_saat_login_dan_registrasi(): void
    {
        $pengawas = Pengguna::factory()->pengawas()->create();
        $kawasan = $this->buatKawasan('Kawasan CTA', true);
        $kegiatan = KegiatanKonservasi::factory()->create([
            'kawasan_id' => $kawasan->kawasan_id,
            'direncanakan_oleh' => $pengawas->pengguna_id,
            'status_kegiatan' => StatusKegiatan::DITERBITKAN,
            'tanggal_mulai' => today()->addDays(2),
            'tanggal_selesai' => today()->addDays(10),
        ]);

        // Klik CTA Laporkan Kerusakan -> diarahkan ke login dengan intended URL form laporan.
        $this->get(route('publik.lapor'))->assertRedirect(route('login'));
        $this->assertSame(route('masyarakat.laporan.create'), session('url.intended'));

        // Klik CTA Daftar Kegiatan -> diarahkan ke login dengan intended URL kegiatan masyarakat.
        $this->get(route('publik.kegiatan.daftar', $kegiatan))->assertRedirect(route('login'));
        $this->assertSame(route('masyarakat.kegiatan.show', $kegiatan), session('url.intended'));

        // Setelah registrasi sebagai Masyarakat, diarahkan kembali ke intended URL kegiatan tersebut.
        Peran::firstOrCreate(['nama_peran' => 'Masyarakat']);
        $this->post(route('register'), [
            'nama_lengkap' => 'Warga Baru Uji',
            'email' => 'wargabaru.guest@example.test',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
        ])->assertRedirect(route('masyarakat.kegiatan.show', $kegiatan));

        // Halaman login juga tidak mengarahkan mode tamu ke pelaporan anonim.
        auth()->logout();
        $this->get(route('login'))
            ->assertOk()
            ->assertSee('Jelajahi (Mode Tamu)')
            ->assertDontSee('Lapor Cepat (Mode Tamu)')
            ->assertDontSee('lapor temuan di hutan tanpa akun');
    }

    public function test_us_g05_endpoint_dan_rute_internal_menolak_akses_tamu(): void
    {
        $ruteTerlindungi = [
            route('admin.dashboard'),
            route('admin.kawasan.index'),
            route('admin.pengguna.index'),
            route('admin.titik-panas.index'),
            route('katalog.sumber-data.index'),
            route('pengawas.dashboard'),
            route('pengawas.dashboard.ekspor'),
            route('pengawas.analisis-wilayah.index'),
            route('inspeksi.tugas.index'),
            route('masyarakat.dashboard'),
            route('masyarakat.laporan.index'),
            route('masyarakat.laporan.create'),
            route('masyarakat.kegiatan.index'),
        ];

        foreach ($ruteTerlindungi as $url) {
            $this->get($url)->assertRedirect(route('login'));
        }

        // Endpoint JSON terlindungi mengembalikan 401 untuk tamu.
        $this->getJson(route('pengawas.analisis-wilayah.data'))->assertUnauthorized();
    }
}
