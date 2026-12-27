<?php

namespace Tests\Feature\Inspeksi;

use App\Enums\KelasKeyakinan;
use App\Models\BerkasMedia;
use App\Models\HasilInspeksi;
use App\Models\Laporan;
use App\Models\Pengguna;
use App\Models\Peran;
use App\Models\TugasInspeksi;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class InspeksiKirimFormTest extends TestCase
{
    use RefreshDatabase;

    private const PESAN_KONFIRMASI = "onsubmit=\"return confirm('Kirim hasil inspeksi ini? Setelah dikirim, hasil tidak dapat diedit kembali.');\"";

    private ?Pengguna $pelapor = null;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
    }

    public function test_tombol_kirim_terlihat_untuk_petugas_pada_draf(): void
    {
        $petugas = $this->pengguna('Petugas Lapangan');
        $tugas = $this->tugas($petugas, $this->laporan('LAP-KIRIM-001'));
        $this->hasilDraf($tugas);

        $respons = $this->actingAs($petugas)->get($this->form($tugas));

        $respons->assertOk();
        $respons->assertViewHas('bolehKirimHasil', true);
        $respons->assertSee('Kirim Hasil Inspeksi');
        $respons->assertSee('Hasil yang telah dikirim tidak dapat diedit kembali.');
        $respons->assertSee('Pengiriman tidak membuat versi baru.');
        $respons->assertSee('action="'.route('inspeksi.tugas.kirim', $tugas).'"', false);
        $respons->assertSee('name="_token"', false);
        $respons->assertSee(self::PESAN_KONFIRMASI, false);
    }

    public function test_konfirmasi_pengiriman_tersedia_pada_form(): void
    {
        $petugas = $this->pengguna('Petugas Lapangan');
        $tugas = $this->tugas($petugas, $this->laporan('LAP-KIRIM-KONFIRMASI'));
        $this->hasilDraf($tugas);

        $html = (string) $this->actingAs($petugas)
            ->get($this->form($tugas))
            ->assertOk()
            ->getContent();

        $this->assertSame(
            1,
            substr_count($html, self::PESAN_KONFIRMASI),
            'Form kirim harus memiliki tepat satu konfirmasi sebelum pengiriman.',
        );
        $this->assertStringContainsString(
            'Setelah dikirim, hasil tidak dapat diedit kembali.',
            $html,
        );
    }

    public function test_tombol_tidak_muncul_pada_hasil_submitted(): void
    {
        $petugas = $this->pengguna('Petugas Lapangan');
        $tugas = $this->tugas($petugas, $this->laporan('LAP-KIRIM-SUBMITTED'));
        $this->hasilDraf($tugas, [
            'status_hasil' => HasilInspeksi::STATUS_SUBMITTED,
        ]);

        $this->actingAs($petugas)
            ->get($this->form($tugas))
            ->assertForbidden();

        $respons = $this->actingAs($petugas)->get($this->tampil($tugas));

        $respons->assertOk();
        $respons->assertDontSee('Kirim Hasil Inspeksi');
        $respons->assertDontSee(route('inspeksi.tugas.kirim', $tugas), false);
        $respons->assertDontSee(self::PESAN_KONFIRMASI, false);
    }

    public function test_pengawas_dan_pengguna_tidak_berwenang_tidak_melihat_tombol(): void
    {
        $petugas = $this->pengguna('Petugas Lapangan');
        $tugas = $this->tugas($petugas, $this->laporan('LAP-KIRIM-TOLAK'));
        $this->hasilDraf($tugas);
        $urlKirim = route('inspeksi.tugas.kirim', $tugas);
        $urlForm = $this->form($tugas);
        $pengawas = $this->pengguna('Pengawas');

        $respons = $this->actingAs($pengawas)
            ->get($this->tampil($tugas));

        $respons->assertOk();
        $respons->assertDontSee('Kirim Hasil Inspeksi');
        $respons->assertDontSee(self::PESAN_KONFIRMASI, false);

        $this->actingAs($pengawas)
            ->get($urlForm)
            ->assertForbidden();

        // Petugas lain, petugas nonaktif, dan peran lain tidak boleh membuka
        // halaman detail maupun formulir, sehingga tombol kirim tidak mungkin terlihat.
        $this->actingAs($this->pengguna('Petugas Lapangan'))
            ->get($this->tampil($tugas))
            ->assertForbidden();
        $this->actingAs($this->pengguna('Petugas Lapangan'))
            ->get($urlForm)
            ->assertForbidden();

        $petugasNonaktif = $this->pengguna('Petugas Lapangan', aktif: false);
        $tugasNonaktif = $this->tugas($petugasNonaktif, $this->laporan('LAP-KIRIM-NONAKTIF'));
        $this->hasilDraf($tugasNonaktif);

        $this->actingAs($petugasNonaktif)
            ->get($this->tampil($tugasNonaktif))
            ->assertForbidden();
        $this->actingAs($petugasNonaktif)
            ->get($this->form($tugasNonaktif))
            ->assertForbidden();

        $this->actingAs($this->pengguna('Admin'))
            ->get($this->tampil($tugas))
            ->assertForbidden();
        $this->actingAs($this->pengguna('Admin'))
            ->get($urlForm)
            ->assertForbidden();

        $this->actingAs($pengawas)
            ->from($urlForm)
            ->post($urlKirim)
            ->assertForbidden();

        $this->assertDatabaseHas('hasil_inspeksi', [
            'tugas_inspeksi_id' => $tugas->tugas_inspeksi_id,
            'status_hasil' => HasilInspeksi::STATUS_DRAFT,
        ]);
    }

    public function test_pengiriman_html_berhasil_dan_mengunci_ui(): void
    {
        $petugas = $this->pengguna('Petugas Lapangan');
        $tugas = $this->tugas($petugas, $this->laporan('LAP-KIRIM-BERHASIL'));
        $hasil = $this->hasilDraf($tugas, [
            'temuan' => 'Ditemukan bekas pembakaran selebar dua meter.',
        ]);
        $form = $this->form($tugas);
        $tampil = $this->tampil($tugas);

        $respons = $this->actingAs($petugas)
            ->from($form)
            ->post(route('inspeksi.tugas.kirim', $tugas));

        $respons->assertRedirect($tampil);
        $respons->assertSessionHas('status', 'Hasil inspeksi berhasil dikirim.');
        $respons->assertSessionHasNoErrors();

        $this->assertDatabaseCount('hasil_inspeksi', 1);
        $this->assertDatabaseHas('hasil_inspeksi', [
            'hasil_id' => $hasil->hasil_id,
            'nomor_versi' => 1,
            'status_hasil' => HasilInspeksi::STATUS_SUBMITTED,
        ]);

        $this->withCookie(config('session.cookie'), $respons->getSession()->getId());

        $halaman = $this->actingAs($petugas)->get($tampil);

        $halaman->assertOk();
        $halaman->assertSee('Hasil inspeksi berhasil dikirim.');
        $halaman->assertSee('Ditemukan bekas pembakaran selebar dua meter.');
        $halaman->assertSee('Sudah Dikirim');
        $halaman->assertDontSee('Kirim Hasil Inspeksi');
        $halaman->assertDontSee('Simpan Draf');
        $halaman->assertDontSee('Unggah Foto');
        $halaman->assertDontSee(route('inspeksi.tugas.draf', $tugas), false);
        $halaman->assertDontSee(route('inspeksi.tugas.foto', $tugas), false);
        $halaman->assertDontSee(route('inspeksi.tugas.kirim', $tugas), false);

        $this->actingAs($petugas)->get($form)->assertForbidden();
    }

    public function test_setelah_submitted_seluruh_form_tulis_tersembunyi_tetapi_data_dan_foto_tetap_terlihat(): void
    {
        $petugas = $this->pengguna('Petugas Lapangan');
        $tugas = $this->tugas($petugas, $this->laporan('LAP-KIRIM-TERKUNCI'));
        $hasil = $this->hasilDraf($tugas);

        $media = BerkasMedia::factory()->create([
            'diunggah_oleh' => $petugas->pengguna_id,
            'tingkat_akses' => BerkasMedia::AKSES_PRIVAT,
        ]);
        $hasil->berkasMedia()->attach($media->berkas_media_id, ['urutan_tampilan' => 1]);

        $this->actingAs($petugas)
            ->from($this->form($tugas))
            ->post(route('inspeksi.tugas.kirim', $tugas))
            ->assertRedirect($this->tampil($tugas));

        $halaman = $this->actingAs($petugas)
            ->get($this->tampil($tugas))
            ->assertOk();

        $halaman->assertDontSee('Buat Draf Hasil Inspeksi');
        $halaman->assertDontSee('Perbarui Draf Hasil Inspeksi');
        $halaman->assertDontSee('Unggah Foto Bukti Inspeksi');
        $halaman->assertDontSee('Kirim Hasil Inspeksi');
        $halaman->assertSee($hasil->temuan);
        $halaman->assertSee(route('inspeksi.tugas.hasil.media', [$tugas, $hasil, $media]), false);

        $this->actingAs($petugas)
            ->get($this->form($tugas))
            ->assertForbidden();

        $this->actingAs($this->pengguna('Pengawas'))
            ->get($this->tampil($tugas))
            ->assertOk()
            ->assertSee($hasil->temuan)
            ->assertSee(route('inspeksi.tugas.hasil.media', [$tugas, $hasil, $media]), false)
            ->assertDontSee('Kirim Hasil Inspeksi');
    }

    public function test_pengiriman_ulang_lewat_html_ditolak(): void
    {
        $petugas = $this->pengguna('Petugas Lapangan');
        $tugas = $this->tugas($petugas, $this->laporan('LAP-KIRIM-ULANG'));
        $this->hasilDraf($tugas);
        $tampil = $this->tampil($tugas);
        $urlKirim = route('inspeksi.tugas.kirim', $tugas);

        $this->actingAs($petugas)->from($this->form($tugas))->post($urlKirim)
            ->assertRedirect($tampil);

        $respons = $this->actingAs($petugas)->from($tampil)->post($urlKirim);

        $respons->assertRedirect($tampil);
        $respons->assertSessionHasErrors([
            'kirim' => 'Hasil inspeksi sudah dikirim dan tidak dapat diubah.',
        ]);

        $this->withCookie(config('session.cookie'), $respons->getSession()->getId());

        $this->actingAs($petugas)
            ->get($tampil)
            ->assertOk()
            ->assertSee('Hasil inspeksi sudah dikirim dan tidak dapat diubah.');

        $this->assertDatabaseCount('hasil_inspeksi', 1);
        $this->assertDatabaseHas('hasil_inspeksi', [
            'nomor_versi' => 1,
            'status_hasil' => HasilInspeksi::STATUS_SUBMITTED,
        ]);
    }

    public function test_pengiriman_html_tanpa_hasil_menampilkan_error_yang_mudah_dipahami(): void
    {
        $petugas = $this->pengguna('Petugas Lapangan');
        $tugas = $this->tugas($petugas, $this->laporan('LAP-KIRIM-KOSONG'));
        $tampil = $this->form($tugas);

        $respons = $this->actingAs($petugas)
            ->from($tampil)
            ->post(route('inspeksi.tugas.kirim', $tugas));

        $respons->assertRedirect($tampil);
        $respons->assertSessionHasErrors([
            'kirim' => 'Belum ada hasil inspeksi yang dapat dikirim; simpan draf terlebih dahulu.',
        ]);

        $this->withCookie(config('session.cookie'), $respons->getSession()->getId());

        $this->actingAs($petugas)
            ->get($tampil)
            ->assertOk()
            ->assertSee('Belum ada hasil inspeksi yang dapat dikirim; simpan draf terlebih dahulu.');

        $this->assertDatabaseCount('hasil_inspeksi', 0);
    }

    public function test_pengiriman_html_dengan_draf_tidak_lengkap_menampilkan_error(): void
    {
        $petugas = $this->pengguna('Petugas Lapangan');
        $tugas = $this->tugas($petugas, $this->laporan('LAP-KIRIM-TIDAK-LENGKAP'));
        $this->hasilDraf($tugas, ['temuan' => '   ']);
        $tampil = $this->form($tugas);

        $respons = $this->actingAs($petugas)
            ->from($tampil)
            ->post(route('inspeksi.tugas.kirim', $tugas));

        $respons->assertRedirect($tampil);
        $respons->assertSessionHasErrors([
            'kirim' => 'Temuan hasil inspeksi wajib diisi sebelum dikirim.',
        ]);

        $this->withCookie(config('session.cookie'), $respons->getSession()->getId());

        $this->actingAs($petugas)
            ->get($tampil)
            ->assertOk()
            ->assertSee('Temuan hasil inspeksi wajib diisi sebelum dikirim.');

        $this->assertDatabaseHas('hasil_inspeksi', [
            'tugas_inspeksi_id' => $tugas->tugas_inspeksi_id,
            'status_hasil' => HasilInspeksi::STATUS_DRAFT,
        ]);
    }

    public function test_respons_json_kirim_tetap_kompatibel(): void
    {
        $petugas = $this->pengguna('Petugas Lapangan');
        $tugas = $this->tugas($petugas, $this->laporan('LAP-KIRIM-JSON'));
        $this->hasilDraf($tugas);
        $url = route('inspeksi.tugas.kirim', $tugas);

        $this->actingAs($petugas)
            ->postJson($url)
            ->assertOk()
            ->assertHeader('Content-Type', 'application/json')
            ->assertJsonPath('message', 'Hasil inspeksi berhasil dikirim.')
            ->assertJsonPath('data.status_hasil', HasilInspeksi::STATUS_SUBMITTED)
            ->assertJsonPath('data.nomor_versi', 1)
            ->assertJsonStructure([
                'message',
                'data' => [
                    'hasil_id',
                    'nomor_versi',
                    'status_hasil',
                    'jumlah_foto',
                ],
            ]);

        $this->actingAs($petugas)
            ->postJson($url)
            ->assertStatus(409)
            ->assertJsonPath('message', 'Hasil inspeksi sudah dikirim dan tidak dapat diubah.');

        $this->assertDatabaseCount('hasil_inspeksi', 1);
    }

    public function test_status_tugas_laporan_dan_peristiwa_tidak_berubah_setelah_kirim(): void
    {
        $petugas = $this->pengguna('Petugas Lapangan');
        $tugas = $this->tugas($petugas, $this->laporan('LAP-KIRIM-STATUS'));
        $laporan = $tugas->laporan;
        $this->hasilDraf($tugas);

        $statusTugasAwal = $tugas->status_tugas;
        $statusLaporanAwal = $laporan->status_laporan;
        $peristiwaAwal = DB::table('peristiwa_laporan')
            ->where('laporan_id', $laporan->laporan_id)
            ->count();

        $this->actingAs($petugas)
            ->from($this->form($tugas))
            ->post(route('inspeksi.tugas.kirim', $tugas))
            ->assertRedirect($this->tampil($tugas));

        $tugas->refresh();
        $laporan->refresh();

        $this->assertSame($statusTugasAwal, $tugas->status_tugas);
        $this->assertNull($tugas->diselesaikan_pada);
        $this->assertSame($statusLaporanAwal, $laporan->status_laporan);
        $this->assertSame(
            $peristiwaAwal,
            DB::table('peristiwa_laporan')->where('laporan_id', $laporan->laporan_id)->count(),
        );
    }

    private function form(TugasInspeksi $tugas): string
    {
        return route('inspeksi.tugas.form', $tugas);
    }

    private function tampil(TugasInspeksi $tugas): string
    {
        return route('inspeksi.tugas.show', $tugas);
    }

    /**
     * @param  array<string, mixed>  $atribut
     */
    private function hasilDraf(TugasInspeksi $tugas, array $atribut = []): HasilInspeksi
    {
        return HasilInspeksi::factory()->create(array_merge([
            'tugas_inspeksi_id' => $tugas->tugas_inspeksi_id,
            'diinspeksi_oleh' => $tugas->ditugaskan_kepada,
            'nomor_versi' => 1,
            'status_hasil' => HasilInspeksi::STATUS_DRAFT,
            'kelas_keyakinan' => KelasKeyakinan::CONFIRMED->value,
        ], $atribut));
    }

    private function pengguna(string $namaPeran, bool $aktif = true): Pengguna
    {
        $peran = Peran::query()->firstOrCreate(
            ['nama_peran' => $namaPeran],
            ['deskripsi' => 'Peran '.$namaPeran.' untuk pengujian kirim hasil.'],
        );

        return Pengguna::factory()->create([
            'peran_id' => $peran->peran_id,
            'status_akun' => $aktif ? Pengguna::STATUS_AKTIF : Pengguna::STATUS_NONAKTIF,
        ]);
    }

    private function laporan(string $kode): Laporan
    {
        // Satu pelapor dipakai ulang agar factory tidak membuat peran
        // Masyarakat berulang kali dalam satu pengujian.
        $this->pelapor ??= $this->pengguna('Masyarakat');

        return Laporan::factory()->create([
            'kode_laporan' => $kode,
            'pelapor_id' => $this->pelapor->pengguna_id,
        ]);
    }

    private function tugas(Pengguna $petugas, Laporan $laporan): TugasInspeksi
    {
        return TugasInspeksi::factory()->untukPetugas($petugas)->create([
            'laporan_id' => $laporan->laporan_id,
        ]);
    }
}
