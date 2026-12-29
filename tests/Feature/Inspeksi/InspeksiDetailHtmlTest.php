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
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class InspeksiDetailHtmlTest extends TestCase
{
    use RefreshDatabase;

    private ?Pengguna $pelapor = null;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
    }

    public function test_petugas_dapat_melihat_detail_tugas_dan_hasil_terbaru(): void
    {
        $petugas = $this->pengguna('Petugas Lapangan');
        $tugas = $this->tugas($petugas, $this->laporan('LAP-DETAIL-001'), TugasInspeksi::STATUS_IN_PROGRESS, [
            'prioritas' => 'TINGGI',
            'instruksi' => 'Periksa batas kawasan sisi utara.',
            'tenggat_waktu' => now()->addDays(2),
        ]);

        $hasil = $this->hasil($tugas, 1, HasilInspeksi::STATUS_SUBMITTED, [
            'temuan' => 'Ditemukan bekas tebangan di petak uji.',
            'interpretasi' => 'Aktivitas penebangan baru.',
            'rekomendasi' => 'Lakukan patroli tambahan.',
            'kelas_keyakinan' => KelasKeyakinan::CONFIRMED->value,
        ]);

        $media = $this->mediaTerlampir($hasil, $petugas);
        $koordinat = $hasil->koordinat();

        $respons = $this->actingAs($petugas)
            ->get('/inspeksi/tugas/'.$tugas->tugas_inspeksi_id);

        $respons->assertOk();
        $respons->assertViewIs('inspeksi.tugas.show');
        $respons->assertViewHas('riwayat');
        $respons->assertSee('Detail Hasil Inspeksi');
        $respons->assertSee('Nomor tugas');
        $respons->assertSee('#'.$tugas->tugas_inspeksi_id);
        $respons->assertSee('Kode laporan');
        $respons->assertSee('LAP-DETAIL-001');
        $respons->assertSee('Status tugas');
        $respons->assertSee('Dalam Proses');
        $respons->assertDontSee('Prioritas TINGGI');
        $respons->assertDontSee('Periksa batas kawasan sisi utara.');
        $respons->assertDontSee('Informasi Penugasan');
        $respons->assertDontSee('Laporan Terkait');
        $respons->assertDontSee('Keterangan Halaman');
        $respons->assertSee($petugas->nama_lengkap);
        $respons->assertSee('Hasil Inspeksi Terbaru');
        $respons->assertSee('Ditemukan bekas tebangan di petak uji.');
        $respons->assertSee('Terkonfirmasi');
        $respons->assertSee('Aktivitas penebangan baru.');
        $respons->assertSee('Lakukan patroli tambahan.');
        $respons->assertSee('Versi 1');
        $respons->assertSee('Sudah Dikirim');
        $respons->assertDontSee('Hasil sementara (draf)');
        $respons->assertDontSee('Lanjutkan Draf');
        $respons->assertDontSee('href="'.route('inspeksi.tugas.form', $tugas).'"', false);
        $respons->assertSee('1 foto');
        $respons->assertSee(number_format((float) $koordinat['latitude'], 6));
        $respons->assertSee(number_format((float) $koordinat['longitude'], 6));
        $urlMedia = route('inspeksi.tugas.hasil.media', [$tugas, $hasil, $media]);

        $respons->assertSee($urlMedia, false);
        $respons->assertSee('id="lightbox-foto"', false);
        $respons->assertSee('data-lightbox-src="'.$urlMedia.'"', false);
        $respons->assertSee('aria-label="Tutup pratinjau"', false);
        $respons->assertSee('object-contain', false);
        $respons->assertSee('dialog.showModal()', false);
        $respons->assertDontSee('target="_blank"', false);
        $respons->assertSee('Detail Surat Tugas');
        $respons->assertSee(route('petugas.tugas.show', $tugas->tugas_inspeksi_id), false);
        $respons->assertSee('Kembali ke Daftar Tugas');
    }

    public function test_detail_tugas_read_only_tanpa_form_input(): void
    {
        $petugas = $this->pengguna('Petugas Lapangan');
        $tugasTanpaHasil = $this->tugas($petugas, $this->laporan('LAP-READONLY-KOSONG'));
        $tugasDraf = $this->tugas($petugas, $this->laporan('LAP-READONLY-DRAF'));
        $this->hasil($tugasDraf, 1, HasilInspeksi::STATUS_DRAFT, [
            'temuan' => 'Temuan pada draf yang tetap hanya bisa dibaca di halaman detail.',
        ]);

        foreach ([$tugasTanpaHasil, $tugasDraf] as $tugas) {
            $respons = $this->actingAs($petugas)
                ->get('/inspeksi/tugas/'.$tugas->tugas_inspeksi_id);

            $respons->assertOk();
            $respons->assertViewIs('inspeksi.tugas.show');
            $respons->assertDontSee('Buat Draf Hasil Inspeksi');
            $respons->assertDontSee('Perbarui Draf Hasil Inspeksi');
            $respons->assertDontSee('Unggah Foto Bukti Inspeksi');
            $respons->assertDontSee('Kirim Hasil Inspeksi');
            $respons->assertDontSee('name="temuan"', false);
            $respons->assertDontSee('name="foto[]"', false);
            $respons->assertDontSee(route('inspeksi.tugas.draf', $tugas), false);
            $respons->assertDontSee(route('inspeksi.tugas.foto', $tugas), false);
            $respons->assertDontSee(route('inspeksi.tugas.kirim', $tugas), false);
        }

        $responsDraf = $this->actingAs($petugas)
            ->get('/inspeksi/tugas/'.$tugasDraf->tugas_inspeksi_id);

        $responsDraf->assertSee('Temuan pada draf yang tetap hanya bisa dibaca di halaman detail.');
        $responsDraf->assertSee('Hasil sementara (draf)');
        $responsDraf->assertSee('Draf');
        $responsDraf->assertDontSee('Sudah Dikirim');
    }

    public function test_petugas_ditugaskan_melihat_tombol_lanjutkan_draf_pada_draf(): void
    {
        $petugas = $this->pengguna('Petugas Lapangan');
        $tugas = $this->tugas($petugas, $this->laporan('LAP-LANJUT-DRAF'));
        $this->hasil($tugas, 1, HasilInspeksi::STATUS_DRAFT, [
            'temuan' => 'Temuan draf yang dapat dilanjutkan.',
        ]);

        $respons = $this->actingAs($petugas)
            ->get('/inspeksi/tugas/'.$tugas->tugas_inspeksi_id);

        $respons->assertOk();
        $respons->assertSee('Hasil sementara (draf)');
        $respons->assertSee('Hasil ini masih berupa draf dan belum dikirim.');
        $respons->assertSee('Lanjutkan Draf');
        $respons->assertSee('href="'.route('inspeksi.tugas.form', $tugas).'"', false);
        $respons->assertSee('btn-secondary', false);
        $respons->assertSee('border-rimba-600', false);
        $respons->assertSee('sm:flex-row', false);
        $respons->assertSee('sm:justify-between', false);
        $respons->assertSee('sm:w-auto', false);
        $respons->assertSee('Detail Surat Tugas');
        $respons->assertSee('Kembali ke Daftar Tugas');

        $html = (string) $respons->getContent();
        $this->assertSame(1, substr_count($html, 'Lanjutkan Draf'));
        $this->assertSame(1, substr_count($html, 'href="'.route('inspeksi.tugas.form', $tugas).'"'));
    }

    public function test_lampiran_non_foto_tetap_dibuka_di_tab_baru(): void
    {
        $petugas = $this->pengguna('Petugas Lapangan');
        $tugas = $this->tugas($petugas, $this->laporan('LAP-NONFOTO'));
        $hasil = $this->hasil($tugas, 1, HasilInspeksi::STATUS_SUBMITTED);
        $media = $this->mediaTerlampir($hasil, $petugas, [
            'tipe_mime' => 'application/pdf',
            'nama_file_asli' => 'dokumen.pdf',
        ]);
        $urlMedia = route('inspeksi.tugas.hasil.media', [$tugas, $hasil, $media]);

        $respons = $this->actingAs($petugas)
            ->get('/inspeksi/tugas/'.$tugas->tugas_inspeksi_id);

        $respons->assertOk();
        $respons->assertSee('Buka lampiran');
        $respons->assertSee('href="'.$urlMedia.'"', false);
        $respons->assertSee('target="_blank"', false);
        $respons->assertDontSee('data-lightbox-src="'.$urlMedia.'"', false);
    }

    public function test_riwayat_versi_tampil_dengan_versi_terbaru_lebih_dulu(): void
    {
        $petugas = $this->pengguna('Petugas Lapangan');
        $tugas = $this->tugas($petugas, $this->laporan('LAP-RIWAYAT'));

        $this->hasil($tugas, 1, HasilInspeksi::STATUS_SUBMITTED, [
            'temuan' => 'Temuan versi satu.',
        ]);
        $this->hasil($tugas, 2, HasilInspeksi::STATUS_DRAFT, [
            'temuan' => 'Temuan versi dua.',
        ]);

        $respons = $this->actingAs($petugas)
            ->get('/inspeksi/tugas/'.$tugas->tugas_inspeksi_id);

        $respons->assertOk();
        $respons->assertSee('Temuan versi dua.');
        $respons->assertSeeInOrder(['Versi 2', 'Versi 1']);
        $respons->assertSee('Terbaru');

        $html = (string) $respons->getContent();

        $this->assertLessThan(
            strpos($html, 'Versi 1'),
            strpos($html, 'Versi 2'),
        );
    }

    public function test_halaman_tetap_tampil_saat_belum_ada_hasil(): void
    {
        $petugas = $this->pengguna('Petugas Lapangan');
        $tugas = $this->tugas($petugas, $this->laporan('LAP-TANPA-HASIL'));

        $respons = $this->actingAs($petugas)
            ->get('/inspeksi/tugas/'.$tugas->tugas_inspeksi_id);

        $respons->assertOk();
        $respons->assertSee('Detail Hasil Inspeksi');
        $respons->assertSee('Hasil Inspeksi Terbaru');
        $respons->assertSee('Belum ada hasil inspeksi');
        $respons->assertSee('Belum ada riwayat hasil inspeksi');
        $respons->assertDontSee('Foto bukti inspeksi');
        $respons->assertDontSee('Informasi Penugasan');
        $respons->assertDontSee('Laporan Terkait');
        $respons->assertDontSee('Keterangan Halaman');
        $respons->assertDontSee('Hasil sementara (draf)');
        $respons->assertDontSee('Sudah Dikirim');
        $respons->assertDontSee('Lanjutkan Draf');
        $respons->assertDontSee('href="'.route('inspeksi.tugas.form', $tugas).'"', false);
    }

    public function test_tombol_kembali_detail_hasil_mengikuti_peran(): void
    {
        $petugas = $this->pengguna('Petugas Lapangan');
        $tugas = $this->tugas($petugas, $this->laporan('LAP-KEMBALI-PERAN'));
        $this->hasil($tugas, 1, HasilInspeksi::STATUS_SUBMITTED);

        $responsPetugas = $this->actingAs($petugas)
            ->get('/inspeksi/tugas/'.$tugas->tugas_inspeksi_id);

        $responsPetugas->assertOk();
        $htmlPetugas = (string) $responsPetugas->getContent();
        $responsPetugas->assertSee('Kembali ke Daftar Tugas');
        $this->assertStringContainsString(
            'href="'.route('petugas.tugas.index').'"',
            $htmlPetugas,
        );
        $this->assertStringNotContainsString(
            'href="'.route('inspeksi.tugas.index').'"',
            $htmlPetugas,
        );

        $pengawas = $this->pengguna('Pengawas');
        $responsPengawas = $this->actingAs($pengawas)
            ->get('/inspeksi/tugas/'.$tugas->tugas_inspeksi_id);

        $responsPengawas->assertOk();
        $htmlPengawas = (string) $responsPengawas->getContent();
        $responsPengawas->assertSee('Kembali ke Daftar Tugas');
        $this->assertStringContainsString(
            'href="'.route('inspeksi.tugas.index').'"',
            $htmlPengawas,
        );
        $this->assertStringNotContainsString(
            'href="'.route('petugas.tugas.index').'"',
            $htmlPengawas,
        );
    }

    public function test_pengawas_aktif_dapat_melihat_detail_tugas(): void
    {
        $petugas = $this->pengguna('Petugas Lapangan');
        $tugas = $this->tugas($petugas, $this->laporan('LAP-PENGAWAS-DETAIL'));
        $this->hasil($tugas, 1, HasilInspeksi::STATUS_DRAFT);

        $pengawas = $this->pengguna('Pengawas');

        $respons = $this->actingAs($pengawas)
            ->get('/inspeksi/tugas/'.$tugas->tugas_inspeksi_id);

        $respons->assertOk();
        $respons->assertSee('LAP-PENGAWAS-DETAIL');
        $respons->assertSee('Versi 1');
        $respons->assertSee('Hasil sementara (draf)');
        $respons->assertDontSee('Sudah Dikirim');
        $respons->assertDontSee('Lanjutkan Draf');
        $respons->assertDontSee('href="'.route('inspeksi.tugas.form', $tugas).'"', false);
        $respons->assertDontSee('Belum ada riwayat hasil inspeksi');
        $respons->assertDontSee('Detail Surat Tugas');
        $respons->assertDontSee(route('petugas.tugas.show', $tugas->tugas_inspeksi_id), false);
    }

    public function test_pengguna_tidak_berwenang_ditolak(): void
    {
        $petugas = $this->pengguna('Petugas Lapangan');
        $tugas = $this->tugas($petugas, $this->laporan('LAP-TOLAK-DETAIL'));
        $this->hasil($tugas, 1, HasilInspeksi::STATUS_DRAFT);
        $url = '/inspeksi/tugas/'.$tugas->tugas_inspeksi_id;

        $this->actingAs($this->pengguna('Petugas Lapangan'))->get($url)->assertForbidden();
        $this->actingAs($this->pengguna('Admin'))->get($url)->assertForbidden();
        $this->actingAs($this->pengguna('Masyarakat'))->get($url)->assertForbidden();
        $this->actingAs($this->pengguna('Petugas Lapangan', aktif: false))->get($url)->assertForbidden();
        $this->actingAs($this->pengguna('Pengawas', aktif: false))->get($url)->assertForbidden();
    }

    public function test_guest_ditolak_dan_diarahkan_ke_login(): void
    {
        $petugas = $this->pengguna('Petugas Lapangan');
        $tugas = $this->tugas($petugas, $this->laporan('LAP-GUEST-DETAIL'));

        $this->get('/inspeksi/tugas/'.$tugas->tugas_inspeksi_id)
            ->assertRedirect(route('login'));
    }

    public function test_halaman_tidak_membocorkan_metadata_privat_berkas(): void
    {
        $petugas = $this->pengguna('Petugas Lapangan');
        $tugas = $this->tugas($petugas, $this->laporan('LAP-PRIVAT'));
        $hasil = $this->hasil($tugas, 1, HasilInspeksi::STATUS_SUBMITTED);

        $media = $this->mediaTerlampir($hasil, $petugas, [
            'kunci_penyimpanan' => 'inspeksi/privat/detail-rahasia.jpg',
            'nama_file_asli' => 'bukti-rahasia-asli.jpg',
            'checksum' => 'checksum-rahasia-abc',
        ]);

        $respons = $this->actingAs($petugas)
            ->get('/inspeksi/tugas/'.$tugas->tugas_inspeksi_id);

        $respons->assertOk();
        $respons->assertSee(
            route('inspeksi.tugas.hasil.media', [$tugas, $hasil, $media]),
            false,
        );
        $respons->assertDontSee('inspeksi/privat/detail-rahasia.jpg');
        $respons->assertDontSee('bukti-rahasia-asli.jpg');
        $respons->assertDontSee('checksum-rahasia-abc');
        $respons->assertDontSee('kunci_penyimpanan');
    }

    public function test_respons_json_lama_tetap_kompatibel(): void
    {
        $petugas = $this->pengguna('Petugas Lapangan');
        $tugas = $this->tugas($petugas, $this->laporan('LAP-JSON-DETAIL'), TugasInspeksi::STATUS_IN_PROGRESS, [
            'instruksi' => 'Instruksi dari pengawas.',
        ]);
        $this->hasil($tugas, 1, HasilInspeksi::STATUS_SUBMITTED);

        $respons = $this->actingAs($petugas)
            ->getJson('/inspeksi/tugas/'.$tugas->tugas_inspeksi_id);

        $respons->assertOk()
            ->assertHeader('Content-Type', 'application/json')
            ->assertJsonPath('data.tugas_inspeksi_id', $tugas->tugas_inspeksi_id)
            ->assertJsonPath('data.status_tugas', TugasInspeksi::STATUS_IN_PROGRESS)
            ->assertJsonPath('data.instruksi', 'Instruksi dari pengawas.')
            ->assertJsonPath('data.laporan.kode_laporan', 'LAP-JSON-DETAIL')
            ->assertJsonPath('data.pemberi_tugas.pengguna_id', $tugas->ditugaskan_oleh)
            ->assertJsonPath('data.hasil_terbaru.status_hasil', HasilInspeksi::STATUS_SUBMITTED)
            ->assertJsonPath('data.hasil_terbaru.status_label', 'Sudah Dikirim')
            ->assertJsonMissingPath('data.riwayat')
            ->assertJsonStructure([
                'data' => [
                    'tugas_inspeksi_id',
                    'status_tugas',
                    'prioritas',
                    'jenis_tindak_lanjut',
                    'tenggat_waktu',
                    'ditugaskan_pada',
                    'diselesaikan_pada',
                    'petugas' => ['pengguna_id', 'nama_lengkap'],
                    'laporan' => [
                        'laporan_id',
                        'kode_laporan',
                        'kategori',
                        'status_laporan',
                        'deskripsi',
                        'insiden_pada',
                        'wilayah_id',
                        'kawasan_id',
                    ],
                    'hasil_terbaru' => [
                        'hasil_id',
                        'nomor_versi',
                        'status_hasil',
                        'status_label',
                        'diinspeksi_pada',
                    ],
                    'instruksi',
                    'pemberi_tugas' => ['pengguna_id', 'nama_lengkap'],
                ],
            ]);
    }

    private function pengguna(string $namaPeran, bool $aktif = true): Pengguna
    {
        $peran = Peran::query()->firstOrCreate(
            ['nama_peran' => $namaPeran],
            ['deskripsi' => 'Peran '.$namaPeran.' untuk pengujian detail HTML.'],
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

    /**
     * @param  array<string, mixed>  $atribut
     */
    private function tugas(
        Pengguna $petugas,
        Laporan $laporan,
        string $status = TugasInspeksi::STATUS_ASSIGNED,
        array $atribut = [],
    ): TugasInspeksi {
        return TugasInspeksi::factory()->untukPetugas($petugas)->create(array_merge([
            'laporan_id' => $laporan->laporan_id,
            'status_tugas' => $status,
        ], $atribut));
    }

    /**
     * @param  array<string, mixed>  $atribut
     */
    private function hasil(
        TugasInspeksi $tugas,
        int $nomorVersi,
        string $status,
        array $atribut = [],
    ): HasilInspeksi {
        return HasilInspeksi::factory()->create(array_merge([
            'tugas_inspeksi_id' => $tugas->tugas_inspeksi_id,
            'diinspeksi_oleh' => $tugas->ditugaskan_kepada,
            'nomor_versi' => $nomorVersi,
            'status_hasil' => $status,
        ], $atribut));
    }

    /**
     * @param  array<string, mixed>  $atribut
     */
    private function mediaTerlampir(
        HasilInspeksi $hasil,
        Pengguna $pengunggah,
        array $atribut = [],
    ): BerkasMedia {
        $media = BerkasMedia::factory()->create(array_merge([
            'diunggah_oleh' => $pengunggah->pengguna_id,
            'tingkat_akses' => BerkasMedia::AKSES_PRIVAT,
        ], $atribut));

        $hasil->berkasMedia()->attach($media->berkas_media_id, ['urutan_tampilan' => 1]);

        return $media;
    }
}
