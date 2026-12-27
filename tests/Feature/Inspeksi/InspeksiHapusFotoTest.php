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
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class InspeksiHapusFotoTest extends TestCase
{
    use RefreshDatabase;

    private ?Pengguna $pelapor = null;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
    }

    public function test_tombol_hapus_dan_batal_pilihan_tampil_di_form_draf(): void
    {
        $petugas = $this->pengguna('Petugas Lapangan');
        $tugas = $this->tugas($petugas, $this->laporan('LAP-HAPUS-UI'));
        $hasil = $this->hasilDraf($tugas);
        $media = $this->mediaTerlampir($hasil, $petugas, 'bukti-ui.jpg');

        $respons = $this->actingAs($petugas)->get(route('inspeksi.tugas.form', $tugas));

        $respons->assertOk();
        $respons->assertSee('Foto Bukti Tersimpan');
        $respons->assertSee('bukti-ui.jpg');
        $respons->assertSee('1 dari 5 foto');
        $respons->assertSee('action="'.route('inspeksi.tugas.foto.hapus', [$tugas, $hasil, $media]).'"', false);
        $respons->assertSee('onsubmit="return confirm(\'Hapus foto bukti ini?\');"', false);
        $respons->assertSee('Hapus');
        $respons->assertSee('Batalkan Pilihan');
        $respons->assertSee('data-batal-pilih-foto', false);
        $respons->assertSee('name="_method" value="DELETE"', false);
    }

    public function test_petugas_dapat_menghapus_foto_draf_beserta_file_privatnya(): void
    {
        $petugas = $this->pengguna('Petugas Lapangan');
        $tugas = $this->tugas($petugas, $this->laporan('LAP-HAPUS-OK'));
        $hasil = $this->hasilDraf($tugas);
        $mediaHapus = $this->mediaTerlampir($hasil, $petugas, 'akan-dihapus.jpg', urutan: 1);
        $mediaTetap = $this->mediaTerlampir($hasil, $petugas, 'tetap-ada.jpg', urutan: 2);

        $respons = $this->actingAs($petugas)->delete(
            route('inspeksi.tugas.foto.hapus', [$tugas, $hasil, $mediaHapus]),
        );

        $form = route('inspeksi.tugas.form', $tugas);
        $respons->assertRedirect($form);
        $respons->assertSessionHas('status', 'Foto bukti inspeksi berhasil dihapus.');

        $this->assertDatabaseMissing('berkas_media', [
            'berkas_media_id' => $mediaHapus->berkas_media_id,
        ]);
        $this->assertDatabaseMissing('foto_hasil_inspeksi', [
            'hasil_id' => $hasil->hasil_id,
            'berkas_media_id' => $mediaHapus->berkas_media_id,
        ]);
        Storage::disk('local')->assertMissing($mediaHapus->kunci_penyimpanan);

        $this->assertDatabaseHas('berkas_media', [
            'berkas_media_id' => $mediaTetap->berkas_media_id,
        ]);
        Storage::disk('local')->assertExists($mediaTetap->kunci_penyimpanan);

        $this->actingAs($petugas)
            ->get($form)
            ->assertOk()
            ->assertSee('1 dari 5 foto')
            ->assertSee('Tersimpan 1 dari 5 foto')
            ->assertSee('sisa kuota 4 foto')
            ->assertSee('tetap-ada.jpg')
            ->assertDontSee('akan-dihapus.jpg')
            ->assertDontSee(
                route('inspeksi.tugas.foto.hapus', [$tugas, $hasil, $mediaHapus]),
                false,
            );
    }

    public function test_penghapusan_json_mengembalikan_jumlah_foto_terbaru(): void
    {
        $petugas = $this->pengguna('Petugas Lapangan');
        $tugas = $this->tugas($petugas, $this->laporan('LAP-HAPUS-JSON'));
        $hasil = $this->hasilDraf($tugas);
        $media = $this->mediaTerlampir($hasil, $petugas, 'json-hapus.jpg');

        $this->actingAs($petugas)
            ->deleteJson(route('inspeksi.tugas.foto.hapus', [$tugas, $hasil, $media]))
            ->assertOk()
            ->assertJsonPath('message', 'Foto bukti inspeksi berhasil dihapus.')
            ->assertJsonPath('meta.jumlah_foto', 0);

        $this->assertDatabaseCount('berkas_media', 0);
        $this->assertDatabaseCount('foto_hasil_inspeksi', 0);
        Storage::disk('local')->assertMissing($media->kunci_penyimpanan);
    }

    public function test_hasil_submitted_menolak_penghapusan_dan_foto_hanya_bisa_dilihat(): void
    {
        $petugas = $this->pengguna('Petugas Lapangan');
        $tugas = $this->tugas($petugas, $this->laporan('LAP-HAPUS-SUBMIT'));
        $hasil = $this->hasilDraf($tugas, HasilInspeksi::STATUS_SUBMITTED);
        $media = $this->mediaTerlampir($hasil, $petugas, 'terkunci.jpg');
        $urlHapus = route('inspeksi.tugas.foto.hapus', [$tugas, $hasil, $media]);

        $this->actingAs($petugas)->delete($urlHapus)->assertForbidden();
        $this->actingAs($petugas)->deleteJson($urlHapus)->assertForbidden();

        $this->assertDatabaseHas('berkas_media', [
            'berkas_media_id' => $media->berkas_media_id,
        ]);
        $this->assertDatabaseHas('foto_hasil_inspeksi', [
            'hasil_id' => $hasil->hasil_id,
            'berkas_media_id' => $media->berkas_media_id,
        ]);
        Storage::disk('local')->assertExists($media->kunci_penyimpanan);

        $urlMedia = route('inspeksi.tugas.hasil.media', [$tugas, $hasil, $media]);

        $this->actingAs($petugas)
            ->get(route('inspeksi.tugas.show', $tugas))
            ->assertOk()
            ->assertSee($urlMedia, false)
            ->assertDontSee($urlHapus, false)
            ->assertDontSee('Hapus foto bukti ini?', false);

        $this->actingAs($petugas)
            ->get(route('inspeksi.tugas.form', $tugas))
            ->assertForbidden();
    }

    public function test_guest_dan_pengguna_tidak_berwenang_ditolak(): void
    {
        $petugas = $this->pengguna('Petugas Lapangan');
        $tugas = $this->tugas($petugas, $this->laporan('LAP-HAPUS-AKSES'));
        $hasil = $this->hasilDraf($tugas);
        $media = $this->mediaTerlampir($hasil, $petugas, 'rahasia.jpg');
        $urlHapus = route('inspeksi.tugas.foto.hapus', [$tugas, $hasil, $media]);

        $this->deleteJson($urlHapus)->assertUnauthorized();

        $aktorDitolak = [
            $this->pengguna('Petugas Lapangan'),
            $this->pengguna('Pengawas'),
            $this->pengguna('Admin'),
            $this->pengguna('Masyarakat'),
        ];

        foreach ($aktorDitolak as $pengguna) {
            $this->actingAs($pengguna)->deleteJson($urlHapus)->assertForbidden();
        }

        $petugasNonaktif = $this->pengguna('Petugas Lapangan', aktif: false);
        $tugasNonaktif = $this->tugas($petugasNonaktif, $this->laporan('LAP-HAPUS-NONAKTIF'));
        $hasilNonaktif = $this->hasilDraf($tugasNonaktif);
        $mediaNonaktif = $this->mediaTerlampir($hasilNonaktif, $petugasNonaktif, 'nonaktif.jpg');
        $urlNonaktif = route('inspeksi.tugas.foto.hapus', [$tugasNonaktif, $hasilNonaktif, $mediaNonaktif]);

        $this->actingAs($petugasNonaktif)->deleteJson($urlNonaktif)->assertForbidden();

        $this->assertDatabaseCount('berkas_media', 2);
        $this->assertDatabaseCount('foto_hasil_inspeksi', 2);
        Storage::disk('local')->assertExists($media->kunci_penyimpanan);
        Storage::disk('local')->assertExists($mediaNonaktif->kunci_penyimpanan);
    }

    public function test_menolak_penghapusan_foto_dari_hasil_atau_tugas_lain(): void
    {
        $petugas = $this->pengguna('Petugas Lapangan');
        $tugasA = $this->tugas($petugas, $this->laporan('LAP-HAPUS-A'));
        $hasilA = $this->hasilDraf($tugasA);
        $mediaA = $this->mediaTerlampir($hasilA, $petugas, 'milik-a.jpg');

        $tugasB = $this->tugas($petugas, $this->laporan('LAP-HAPUS-B'));
        $hasilB = $this->hasilDraf($tugasB);
        $mediaB = $this->mediaTerlampir($hasilB, $petugas, 'milik-b.jpg');

        // Media hasil B dikirim lewat URL hasil A: tidak terlampir pada hasil A.
        $this->actingAs($petugas)
            ->deleteJson(route('inspeksi.tugas.foto.hapus', [$tugasA, $hasilA, $mediaB]))
            ->assertForbidden();

        // Hasil B dikirim lewat URL tugas A: kepemilikan tugas tidak cocok.
        $this->actingAs($petugas)
            ->deleteJson(route('inspeksi.tugas.foto.hapus', [$tugasA, $hasilB, $mediaB]))
            ->assertNotFound();

        // Media yang tidak terlampir pada hasil mana pun.
        $mediaLepas = BerkasMedia::factory()->create([
            'diunggah_oleh' => $petugas->pengguna_id,
            'tingkat_akses' => BerkasMedia::AKSES_PRIVAT,
        ]);

        $this->actingAs($petugas)
            ->deleteJson(route('inspeksi.tugas.foto.hapus', [$tugasA, $hasilA, $mediaLepas]))
            ->assertForbidden();

        // Record media yang sudah tidak ada.
        $this->actingAs($petugas)
            ->deleteJson(route('inspeksi.tugas.foto.hapus', [$tugasA, $hasilA, 999999]))
            ->assertNotFound();

        $this->assertDatabaseHas('berkas_media', ['berkas_media_id' => $mediaA->berkas_media_id]);
        $this->assertDatabaseHas('berkas_media', ['berkas_media_id' => $mediaB->berkas_media_id]);
        $this->assertDatabaseHas('foto_hasil_inspeksi', [
            'hasil_id' => $hasilA->hasil_id,
            'berkas_media_id' => $mediaA->berkas_media_id,
        ]);
        $this->assertDatabaseHas('foto_hasil_inspeksi', [
            'hasil_id' => $hasilB->hasil_id,
            'berkas_media_id' => $mediaB->berkas_media_id,
        ]);
        Storage::disk('local')->assertExists($mediaA->kunci_penyimpanan);
        Storage::disk('local')->assertExists($mediaB->kunci_penyimpanan);
    }

    public function test_foto_versi_hasil_sebelumnya_tidak_ikut_berubah(): void
    {
        $petugas = $this->pengguna('Petugas Lapangan');
        $tugas = $this->tugas($petugas, $this->laporan('LAP-HAPUS-VERSI'));

        $hasilLama = $this->hasilDraf($tugas, HasilInspeksi::STATUS_SUBMITTED, nomorVersi: 1);
        $mediaLama = $this->mediaTerlampir($hasilLama, $petugas, 'versi-lama.jpg');

        $hasilAktif = $this->hasilDraf($tugas, HasilInspeksi::STATUS_DRAFT, nomorVersi: 2);
        $mediaAktif = $this->mediaTerlampir($hasilAktif, $petugas, 'versi-aktif.jpg');

        // Menghapus lewat hasil lama yang sudah SUBMITTED ditolak.
        $this->actingAs($petugas)
            ->deleteJson(route('inspeksi.tugas.foto.hapus', [$tugas, $hasilLama, $mediaLama]))
            ->assertForbidden();

        // Media milik versi lama tidak boleh dihapus lewat hasil aktif.
        $this->actingAs($petugas)
            ->deleteJson(route('inspeksi.tugas.foto.hapus', [$tugas, $hasilAktif, $mediaLama]))
            ->assertForbidden();

        $this->actingAs($petugas)
            ->deleteJson(route('inspeksi.tugas.foto.hapus', [$tugas, $hasilAktif, $mediaAktif]))
            ->assertOk()
            ->assertJsonPath('meta.jumlah_foto', 0);

        $this->assertDatabaseHas('berkas_media', ['berkas_media_id' => $mediaLama->berkas_media_id]);
        $this->assertDatabaseHas('foto_hasil_inspeksi', [
            'hasil_id' => $hasilLama->hasil_id,
            'berkas_media_id' => $mediaLama->berkas_media_id,
        ]);
        Storage::disk('local')->assertExists($mediaLama->kunci_penyimpanan);
        $this->assertDatabaseMissing('berkas_media', ['berkas_media_id' => $mediaAktif->berkas_media_id]);
    }

    public function test_file_fisik_yang_sudah_hilang_tetap_dihapus_dengan_aman(): void
    {
        $petugas = $this->pengguna('Petugas Lapangan');
        $tugas = $this->tugas($petugas, $this->laporan('LAP-HAPUS-FILE-HILANG'));
        $hasil = $this->hasilDraf($tugas);
        $media = $this->mediaTerlampir($hasil, $petugas, 'hilang.jpg');

        Storage::disk('local')->delete($media->kunci_penyimpanan);

        $this->actingAs($petugas)
            ->deleteJson(route('inspeksi.tugas.foto.hapus', [$tugas, $hasil, $media]))
            ->assertOk()
            ->assertJsonPath('meta.jumlah_foto', 0);

        $this->assertDatabaseMissing('berkas_media', ['berkas_media_id' => $media->berkas_media_id]);
        $this->assertDatabaseMissing('foto_hasil_inspeksi', [
            'hasil_id' => $hasil->hasil_id,
            'berkas_media_id' => $media->berkas_media_id,
        ]);
    }

    public function test_kuota_dan_batas_lima_foto_tetap_berlaku_setelah_penghapusan(): void
    {
        $petugas = $this->pengguna('Petugas Lapangan');
        $tugas = $this->tugas($petugas, $this->laporan('LAP-HAPUS-KUOTA'));
        $hasil = $this->hasilDraf($tugas);

        $media = [];

        for ($urutan = 1; $urutan <= 5; $urutan++) {
            $media[] = $this->mediaTerlampir($hasil, $petugas, "foto-{$urutan}.jpg", urutan: $urutan);
        }

        $this->actingAs($petugas)
            ->get(route('inspeksi.tugas.form', $tugas))
            ->assertOk()
            ->assertSee('5 dari 5 foto')
            ->assertSee('Kuota foto sudah penuh (5/5)');

        $this->actingAs($petugas)
            ->delete(route('inspeksi.tugas.foto.hapus', [$tugas, $hasil, $media[0]]))
            ->assertRedirect(route('inspeksi.tugas.form', $tugas));

        $this->actingAs($petugas)
            ->get(route('inspeksi.tugas.form', $tugas))
            ->assertOk()
            ->assertSee('4 dari 5 foto')
            ->assertSee('sisa kuota 1 foto')
            ->assertSee('name="foto[]"', false);

        $this->actingAs($petugas)
            ->post(route('inspeksi.tugas.foto', $tugas), [
                'foto' => [UploadedFile::fake()->create('pengganti.jpg', 100, 'image/jpeg')],
            ])
            ->assertRedirect(route('inspeksi.tugas.form', $tugas));

        $this->assertSame(5, $hasil->berkasMedia()->count());

        $this->actingAs($petugas)
            ->from(route('inspeksi.tugas.form', $tugas))
            ->post(route('inspeksi.tugas.foto', $tugas), [
                'foto' => [UploadedFile::fake()->create('keenam.jpg', 100, 'image/jpeg')],
            ])
            ->assertSessionHasErrors('foto');

        $this->assertSame(5, $hasil->berkasMedia()->count());
        $this->assertDatabaseCount('berkas_media', 5);
    }

    private function hasilDraf(
        TugasInspeksi $tugas,
        string $status = HasilInspeksi::STATUS_DRAFT,
        int $nomorVersi = 1,
    ): HasilInspeksi {
        return HasilInspeksi::factory()->create([
            'tugas_inspeksi_id' => $tugas->tugas_inspeksi_id,
            'diinspeksi_oleh' => $tugas->ditugaskan_kepada,
            'nomor_versi' => $nomorVersi,
            'status_hasil' => $status,
            'kelas_keyakinan' => KelasKeyakinan::CONFIRMED->value,
        ]);
    }

    private function mediaTerlampir(
        HasilInspeksi $hasil,
        Pengguna $pengunggah,
        string $namaFile,
        int $urutan = 1,
    ): BerkasMedia {
        $jalur = 'inspeksi/'.$hasil->tugas_inspeksi_id.'/hasil-'.$hasil->hasil_id.'/'.Str::uuid().'.jpg';
        Storage::disk('local')->put($jalur, 'isi-foto-'.$namaFile);

        $media = BerkasMedia::factory()->create([
            'diunggah_oleh' => $pengunggah->pengguna_id,
            'kunci_penyimpanan' => $jalur,
            'nama_file_asli' => $namaFile,
            'tipe_mime' => 'image/jpeg',
            'tingkat_akses' => BerkasMedia::AKSES_PRIVAT,
        ]);

        $hasil->berkasMedia()->attach($media->berkas_media_id, ['urutan_tampilan' => $urutan]);

        return $media;
    }

    private function pengguna(string $namaPeran, bool $aktif = true): Pengguna
    {
        $peran = Peran::query()->firstOrCreate(
            ['nama_peran' => $namaPeran],
            ['deskripsi' => 'Peran '.$namaPeran.' untuk pengujian hapus foto.'],
        );

        return Pengguna::factory()->create([
            'peran_id' => $peran->peran_id,
            'status_akun' => $aktif ? Pengguna::STATUS_AKTIF : Pengguna::STATUS_NONAKTIF,
        ]);
    }

    private function laporan(string $kode): Laporan
    {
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
