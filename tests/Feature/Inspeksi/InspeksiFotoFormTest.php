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
use Tests\TestCase;

class InspeksiFotoFormTest extends TestCase
{
    use RefreshDatabase;

    private ?Pengguna $pelapor = null;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
    }

    public function test_form_unggah_muncul_untuk_petugas_pada_draf(): void
    {
        $petugas = $this->pengguna('Petugas Lapangan');
        $tugas = $this->tugas($petugas, $this->laporan('LAP-FOTO-001'));
        $this->hasilDraf($tugas);

        $respons = $this->actingAs($petugas)
            ->get(route('inspeksi.tugas.form', $tugas));

        $respons->assertOk();
        $respons->assertViewHas('bolehUnggahFoto', true);
        $respons->assertSee('Unggah Foto Bukti Inspeksi');
        $respons->assertSee('name="foto[]"', false);
        $respons->assertSee('enctype="multipart/form-data"', false);
        $respons->assertSee('accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"', false);
        $respons->assertSee('action="'.route('inspeksi.tugas.foto', $tugas).'"', false);
        $respons->assertSee('name="_token"', false);
        $respons->assertSee('Maksimal 5 MB per foto.');
        $respons->assertSee('0/5 foto');
        $respons->assertSee('Tersimpan 0 dari 5 foto');
        $respons->assertSee('sisa kuota 5 foto');
        $respons->assertSee('Unggah Foto');
        $respons->assertSee('Foto Bukti Tersimpan');
        $respons->assertSee('0 dari 5 foto');
        $respons->assertSee('Belum ada foto bukti yang diunggah');
        $respons->assertSee('Batalkan Pilihan');
        $respons->assertSee('data-batal-pilih-foto', false);
        $respons->assertSee('id="lightbox-foto"', false);
        $respons->assertDontSee('data-lightbox-src=', false);
        $respons->assertDontSee('Hapus foto bukti ini?', false);
    }

    public function test_tanpa_hasil_petugas_mendapat_petunjuk_simpan_draf(): void
    {
        $petugas = $this->pengguna('Petugas Lapangan');
        $tugas = $this->tugas($petugas, $this->laporan('LAP-FOTO-KOSONG'));

        $respons = $this->actingAs($petugas)
            ->get(route('inspeksi.tugas.form', $tugas));

        $respons->assertOk();
        $respons->assertViewHas('bolehUnggahFoto', false);
        $respons->assertSee('Foto Bukti Inspeksi');
        $respons->assertSee('Simpan draf hasil inspeksi terlebih dahulu sebelum mengunggah foto bukti.');
        $respons->assertDontSee('name="foto[]"', false);
        $respons->assertDontSee('Unggah Foto Bukti Inspeksi');
    }

    public function test_hasil_submitted_tidak_menampilkan_form_unggah(): void
    {
        $petugas = $this->pengguna('Petugas Lapangan');
        $tugas = $this->tugas($petugas, $this->laporan('LAP-FOTO-TERKUNCI'));
        $this->hasilDraf($tugas, [
            'status_hasil' => HasilInspeksi::STATUS_SUBMITTED,
        ]);

        $this->actingAs($petugas)
            ->get(route('inspeksi.tugas.form', $tugas))
            ->assertForbidden();

        $respons = $this->actingAs($petugas)
            ->get(route('inspeksi.tugas.show', $tugas));

        $respons->assertOk();
        $respons->assertDontSee('Unggah Foto Bukti Inspeksi');
        $respons->assertDontSee('name="foto[]"', false);
        $respons->assertDontSee('Simpan draf hasil inspeksi terlebih dahulu sebelum mengunggah foto bukti.');
    }

    public function test_pengawas_dan_pengguna_tidak_berwenang_tidak_dapat_mengunggah(): void
    {
        $petugas = $this->pengguna('Petugas Lapangan');
        $tugas = $this->tugas($petugas, $this->laporan('LAP-FOTO-TOLAK'));
        $this->hasilDraf($tugas);
        $url = route('inspeksi.tugas.foto', $tugas);
        $pengawas = $this->pengguna('Pengawas');

        $respons = $this->actingAs($pengawas)
            ->get(route('inspeksi.tugas.show', $tugas));

        $respons->assertOk();
        $respons->assertDontSee('Unggah Foto Bukti Inspeksi');
        $respons->assertDontSee('name="foto[]"', false);

        $this->actingAs($pengawas)
            ->get(route('inspeksi.tugas.form', $tugas))
            ->assertForbidden();

        $this->actingAs($this->pengguna('Pengawas'))
            ->post($url, ['foto' => [$this->foto('pengawas.jpg')]])
            ->assertForbidden();

        $this->actingAs($this->pengguna('Petugas Lapangan'))
            ->post($url, ['foto' => [$this->foto('petugas-lain.jpg')]])
            ->assertForbidden();

        $this->actingAs($this->pengguna('Petugas Lapangan', aktif: false))
            ->post($url, ['foto' => [$this->foto('nonaktif.jpg')]])
            ->assertForbidden();

        $this->actingAs($this->pengguna('Admin'))
            ->post($url, ['foto' => [$this->foto('admin.jpg')]])
            ->assertForbidden();

        $this->assertDatabaseCount('berkas_media', 0);
    }

    public function test_unggah_satu_dan_beberapa_foto_lewat_form_html(): void
    {
        $petugas = $this->pengguna('Petugas Lapangan');
        $tugas = $this->tugas($petugas, $this->laporan('LAP-FOTO-UNGGAH'));
        $hasil = $this->hasilDraf($tugas);
        $url = route('inspeksi.tugas.foto', $tugas);
        $tampil = route('inspeksi.tugas.form', $tugas);

        $respons = $this->actingAs($petugas)->post($url, [
            'foto' => [$this->foto('bukti-1.jpg')],
        ]);

        $respons->assertRedirect($tampil);
        $respons->assertSessionHas('status', '1 foto bukti inspeksi berhasil dilampirkan.');

        $this->assertDatabaseCount('berkas_media', 1);
        $this->assertSame(1, $hasil->berkasMedia()->count());

        $media = BerkasMedia::query()->firstOrFail();
        Storage::disk('local')->assertExists($media->kunci_penyimpanan);
        $urlMedia = route('inspeksi.tugas.hasil.media', [$tugas, $hasil, $media]);

        $responsForm = $this->actingAs($petugas)->get($tampil);

        $responsForm->assertOk()
            ->assertSee('Foto Bukti Tersimpan')
            ->assertSee('1/5 foto')
            ->assertSee('1 dari 5 foto')
            ->assertSee('Tersimpan 1 dari 5 foto')
            ->assertSee('sisa kuota 4 foto')
            ->assertSee('bukti-1.jpg')
            ->assertSee('data-lightbox-src="'.$urlMedia.'"', false)
            ->assertSee('data-lightbox-alt="Foto bukti inspeksi: bukti-1.jpg"', false)
            ->assertSee('action="'.route('inspeksi.tugas.foto.hapus', [$tugas, $hasil, $media]).'"', false)
            ->assertSee('onsubmit="return confirm(\'Hapus foto bukti ini?\');"', false)
            ->assertSee('Hapus')
            ->assertSee('id="lightbox-foto"', false)
            ->assertSee('<img', false)
            ->assertDontSee('Belum ada foto bukti yang diunggah')
            ->assertDontSee('/storage/', false);

        $this->actingAs($petugas)
            ->get(route('inspeksi.tugas.show', $tugas))
            ->assertOk()
            ->assertSee($urlMedia, false);

        $respons = $this->actingAs($petugas)->post($url, [
            'foto' => [
                $this->foto('bukti-2.jpg'),
                $this->foto('bukti-3.jpg'),
            ],
        ]);

        $respons->assertRedirect($tampil);
        $respons->assertSessionHas('status', '2 foto bukti inspeksi berhasil dilampirkan.');

        $this->assertDatabaseCount('berkas_media', 3);
        $this->assertSame(3, $hasil->berkasMedia()->count());

        $html = (string) $this->actingAs($petugas)
            ->get($tampil)
            ->assertOk()
            ->assertSee('3/5 foto')
            ->assertSee('3 dari 5 foto')
            ->assertSee('Tersimpan 3 dari 5 foto')
            ->assertSee('sisa kuota 2 foto')
            ->assertSee('bukti-1.jpg')
            ->assertSee('bukti-2.jpg')
            ->assertSee('bukti-3.jpg')
            ->getContent();

        $this->assertSame(3, substr_count($html, 'data-lightbox-src='));
    }

    public function test_pesan_sukses_unggah_tidak_tampil_ganda(): void
    {
        $petugas = $this->pengguna('Petugas Lapangan');
        $tugas = $this->tugas($petugas, $this->laporan('LAP-FOTO-GANDA'));
        $this->hasilDraf($tugas);
        $tampil = route('inspeksi.tugas.form', $tugas);

        $this->actingAs($petugas)->post(route('inspeksi.tugas.foto', $tugas), [
            'foto' => [$this->foto('bukti-ganda.jpg')],
        ])->assertRedirect($tampil);

        $html = (string) $this->actingAs($petugas)->get($tampil)->assertOk()->getContent();

        $this->assertSame(
            1,
            substr_count($html, '1 foto bukti inspeksi berhasil dilampirkan.'),
            'Pesan sukses unggah foto tidak boleh tampil lebih dari sekali.',
        );
    }

    public function test_batas_total_lima_foto_tetap_berlaku(): void
    {
        $petugas = $this->pengguna('Petugas Lapangan');
        $tugas = $this->tugas($petugas, $this->laporan('LAP-FOTO-BATAS'));
        $hasil = $this->hasilDraf($tugas);
        $tampil = route('inspeksi.tugas.form', $tugas);

        for ($urutan = 1; $urutan <= 5; $urutan++) {
            $this->mediaTerlampir($hasil, $petugas, [], $urutan);
        }

        $this->actingAs($petugas)
            ->get($tampil)
            ->assertOk()
            ->assertSee('5/5 foto')
            ->assertSee('Kuota foto sudah penuh (5/5)')
            ->assertDontSee('name="foto[]"', false);

        $respons = $this->actingAs($petugas)
            ->from($tampil)
            ->post(route('inspeksi.tugas.foto', $tugas), [
                'foto' => [$this->foto('bukti-keenam.jpg')],
            ]);

        $respons->assertRedirect($tampil);
        $respons->assertSessionHasErrors([
            'foto' => 'Total foto hasil inspeksi maksimal 5 berkas.',
        ]);

        $this->assertDatabaseCount('berkas_media', 5);
        $this->assertSame(5, $hasil->berkasMedia()->count());
    }

    public function test_format_atau_ukuran_file_tidak_valid_menampilkan_error(): void
    {
        $petugas = $this->pengguna('Petugas Lapangan');
        $tugas = $this->tugas($petugas, $this->laporan('LAP-FOTO-GALAT'));
        $this->hasilDraf($tugas);
        $url = route('inspeksi.tugas.foto', $tugas);
        $tampil = route('inspeksi.tugas.form', $tugas);

        $this->actingAs($petugas)->get($tampil)->assertOk();

        $respons = $this->actingAs($petugas)->post($url, [
            'foto' => [UploadedFile::fake()->create('dokumen.txt', 10, 'text/plain')],
        ]);

        $respons->assertRedirect($tampil);
        $respons->assertSessionHasErrors([
            'foto.0' => 'Setiap lampiran harus berupa berkas gambar.',
        ]);

        $this->withCookie(config('session.cookie'), $respons->getSession()->getId());

        $this->get($tampil)
            ->assertOk()
            ->assertSee('Setiap lampiran harus berupa berkas gambar.');

        $this->assertDatabaseCount('berkas_media', 0);

        $respons = $this->actingAs($petugas)
            ->from($tampil)
            ->post($url, [
                'foto' => [$this->foto('terlalu-besar.jpg', 6000)],
            ]);

        $respons->assertRedirect($tampil);
        $respons->assertSessionHasErrors([
            'foto.0' => 'Ukuran setiap foto maksimal 5 MB.',
        ]);

        $this->assertDatabaseCount('berkas_media', 0);
    }

    public function test_thumbnail_memakai_route_privat_dan_tidak_membocorkan_metadata(): void
    {
        $petugas = $this->pengguna('Petugas Lapangan');
        $tugas = $this->tugas($petugas, $this->laporan('LAP-FOTO-PRIVAT'));
        $hasil = $this->hasilDraf($tugas);

        $media = $this->mediaTerlampir($hasil, $petugas, [
            'kunci_penyimpanan' => 'inspeksi/privat/foto-rahasia.jpg',
            'nama_file_asli' => 'nama-asli-rahasia.jpg',
            'checksum' => 'checksum-rahasia-abc',
        ]);

        $mediaTidakTerlampir = BerkasMedia::factory()->create([
            'diunggah_oleh' => $petugas->pengguna_id,
            'tingkat_akses' => BerkasMedia::AKSES_PRIVAT,
        ]);

        $respons = $this->actingAs($petugas)
            ->get('/inspeksi/tugas/'.$tugas->tugas_inspeksi_id);

        $respons->assertOk();
        $respons->assertSee(route('inspeksi.tugas.hasil.media', [$tugas, $hasil, $media]), false);
        $respons->assertDontSee(route('inspeksi.tugas.hasil.media', [$tugas, $hasil, $mediaTidakTerlampir]), false);
        $respons->assertDontSee('inspeksi/privat/foto-rahasia.jpg');
        $respons->assertDontSee('nama-asli-rahasia.jpg');
        $respons->assertDontSee('checksum-rahasia-abc');
        $respons->assertDontSee('kunci_penyimpanan');
        $respons->assertDontSee('checksum');

        $urlMedia = route('inspeksi.tugas.hasil.media', [$tugas, $hasil, $media]);

        $responsForm = $this->actingAs($petugas)
            ->get(route('inspeksi.tugas.form', $tugas));

        $responsForm->assertOk();
        $responsForm->assertSee('Foto Bukti Tersimpan');
        $responsForm->assertSee('1 dari 5 foto');
        $responsForm->assertSee($urlMedia, false);
        $responsForm->assertSee('data-lightbox-src="'.$urlMedia.'"', false);
        $responsForm->assertSee('nama-asli-rahasia.jpg');
        $responsForm->assertDontSee(route('inspeksi.tugas.hasil.media', [$tugas, $hasil, $mediaTidakTerlampir]), false);
        $responsForm->assertDontSee('inspeksi/privat/foto-rahasia.jpg');
        $responsForm->assertDontSee('checksum-rahasia-abc');
        $responsForm->assertDontSee('kunci_penyimpanan');
        $responsForm->assertDontSee('checksum');
        $responsForm->assertDontSee('/storage/', false);

        Storage::disk('local')->put($media->kunci_penyimpanan, 'isi-foto-form');

        $this->actingAs($petugas)
            ->get($urlMedia)
            ->assertOk()
            ->assertHeader('Content-Type', 'image/jpeg');

        $this->actingAs($this->pengguna('Petugas Lapangan'))
            ->getJson($urlMedia)
            ->assertForbidden();

        $this->actingAs($this->pengguna('Pengawas'))
            ->get('/inspeksi/tugas/'.$tugas->tugas_inspeksi_id)
            ->assertOk()
            ->assertSee($urlMedia, false);
    }

    public function test_respons_json_endpoint_unggah_tetap_kompatibel(): void
    {
        $petugas = $this->pengguna('Petugas Lapangan');
        $tugas = $this->tugas($petugas, $this->laporan('LAP-FOTO-JSON'));
        $this->hasilDraf($tugas);
        $url = route('inspeksi.tugas.foto', $tugas);

        $respons = $this->actingAs($petugas)->post(
            $url,
            ['foto' => [$this->foto('json.jpg')]],
            ['Accept' => 'application/json'],
        );

        $respons->assertCreated()
            ->assertHeader('Content-Type', 'application/json')
            ->assertJsonPath('message', 'Foto hasil inspeksi berhasil dilampirkan.')
            ->assertJsonPath('meta.jumlah_foto', 1)
            ->assertJsonStructure([
                'message',
                'data' => [
                    [
                        'berkas_media_id',
                        'tipe_mime',
                        'ukuran_file_byte',
                    ],
                ],
                'meta' => ['jumlah_foto'],
            ]);

        $this->assertStringNotContainsString('kunci_penyimpanan', (string) $respons->getContent());
        $this->assertStringNotContainsString('checksum', (string) $respons->getContent());

        $this->actingAs($petugas)
            ->post($url, [], ['Accept' => 'application/json'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['foto']);

        $this->actingAs($this->pengguna('Pengawas'))
            ->post($url, ['foto' => [$this->foto('json-pengawas.jpg')]], ['Accept' => 'application/json'])
            ->assertForbidden();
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

    /**
     * @param  array<string, mixed>  $atribut
     */
    private function mediaTerlampir(
        HasilInspeksi $hasil,
        Pengguna $pengunggah,
        array $atribut = [],
        int $urutan = 1,
    ): BerkasMedia {
        $media = BerkasMedia::factory()->create(array_merge([
            'diunggah_oleh' => $pengunggah->pengguna_id,
            'tingkat_akses' => BerkasMedia::AKSES_PRIVAT,
        ], $atribut));

        $hasil->berkasMedia()->attach($media->berkas_media_id, ['urutan_tampilan' => $urutan]);

        return $media;
    }

    private function foto(string $nama, int $ukuranKb = 100): UploadedFile
    {
        return UploadedFile::fake()->create($nama, $ukuranKb, 'image/jpeg');
    }

    private function pengguna(string $namaPeran, bool $aktif = true): Pengguna
    {
        $peran = Peran::query()->firstOrCreate(
            ['nama_peran' => $namaPeran],
            ['deskripsi' => 'Peran '.$namaPeran.' untuk pengujian form foto.'],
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
