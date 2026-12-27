<?php

namespace Tests\Feature\Inspeksi;

use App\Models\BerkasMedia;
use App\Models\HasilInspeksi;
use App\Models\Laporan;
use App\Models\Pengguna;
use App\Models\Peran;
use App\Models\TugasInspeksi;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class InspeksiMediaHttpTest extends TestCase
{
    use RefreshDatabase;

    private ?Laporan $laporanUji = null;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
    }

    public function test_petugas_ditugaskan_dapat_melihat_foto_privat(): void
    {
        $petugas = $this->pengguna('Petugas Lapangan');
        $tugas = $this->tugasUntuk($petugas);
        $hasil = $this->hasilUntuk($tugas);
        $media = $this->mediaTerlampir($hasil, $petugas, 'isi-foto-privat');

        $respons = $this->actingAs($petugas)->get($this->urlMedia($tugas, $hasil, $media));

        $respons->assertOk();
        $respons->assertHeader('Content-Type', 'image/jpeg');
        $respons->assertHeader('X-Content-Type-Options', 'nosniff');
        $respons->assertHeader('Cross-Origin-Resource-Policy', 'same-origin');
        $respons->assertHeader('Referrer-Policy', 'no-referrer');
        $respons->assertHeader('Content-Disposition');

        $cacheControl = (string) $respons->headers->get('Cache-Control');

        $this->assertStringContainsString('private', $cacheControl);
        $this->assertStringContainsString('no-store', $cacheControl);
        $this->assertStringContainsString('max-age=0', $cacheControl);

        $this->assertStringStartsWith(
            'inline;',
            (string) $respons->headers->get('Content-Disposition'),
        );
        $this->assertSame('isi-foto-privat', $respons->streamedContent());

        $headerMentah = (string) json_encode($respons->headers->all());

        $this->assertStringNotContainsString($media->kunci_penyimpanan, $headerMentah);
        $this->assertStringNotContainsString($media->nama_file_asli, $headerMentah);
        $this->assertStringNotContainsString((string) $media->checksum, $headerMentah);
        $this->assertStringNotContainsString(basename($media->kunci_penyimpanan), $headerMentah);
    }

    public function test_pengawas_aktif_dapat_melihat_foto(): void
    {
        $petugas = $this->pengguna('Petugas Lapangan');
        $tugas = $this->tugasUntuk($petugas);
        $hasil = $this->hasilUntuk($tugas);
        $media = $this->mediaTerlampir($hasil, $petugas, 'isi-foto-pengawas');

        $pengawas = $this->pengguna('Pengawas');

        $respons = $this->actingAs($pengawas)->get($this->urlMedia($tugas, $hasil, $media));

        $respons->assertOk();
        $respons->assertHeader('Content-Type', 'image/jpeg');
        $this->assertSame('isi-foto-pengawas', $respons->streamedContent());
    }

    public function test_guest_ditolak(): void
    {
        $petugas = $this->pengguna('Petugas Lapangan');
        $tugas = $this->tugasUntuk($petugas);
        $hasil = $this->hasilUntuk($tugas);
        $media = $this->mediaTerlampir($hasil, $petugas);

        $this->getJson($this->urlMedia($tugas, $hasil, $media))->assertUnauthorized();
    }

    public function test_petugas_lain_nonaktif_dan_peran_lain_ditolak(): void
    {
        $petugas = $this->pengguna('Petugas Lapangan');
        $tugas = $this->tugasUntuk($petugas);
        $hasil = $this->hasilUntuk($tugas);
        $media = $this->mediaTerlampir($hasil, $petugas);

        $this->actingAs($this->pengguna('Petugas Lapangan'))
            ->getJson($this->urlMedia($tugas, $hasil, $media))
            ->assertForbidden();

        $petugasNonaktif = $this->pengguna('Petugas Lapangan', aktif: false);
        $tugasNonaktif = $this->tugasUntuk($petugasNonaktif);
        $hasilNonaktif = $this->hasilUntuk($tugasNonaktif);
        $mediaNonaktif = $this->mediaTerlampir($hasilNonaktif, $petugasNonaktif);

        $this->actingAs($petugasNonaktif)
            ->getJson($this->urlMedia($tugasNonaktif, $hasilNonaktif, $mediaNonaktif))
            ->assertForbidden();

        foreach (['Admin', 'Masyarakat'] as $namaPeran) {
            $this->actingAs($this->pengguna($namaPeran))
                ->getJson($this->urlMedia($tugas, $hasil, $media))
                ->assertForbidden();
        }

        $this->actingAs($this->pengguna('Pengawas', aktif: false))
            ->getJson($this->urlMedia($tugas, $hasil, $media))
            ->assertForbidden();
    }

    public function test_media_milik_hasil_lain_ditolak(): void
    {
        $petugas = $this->pengguna('Petugas Lapangan');
        $tugasA = $this->tugasUntuk($petugas);
        $hasilA = $this->hasilUntuk($tugasA);

        $tugasB = $this->tugasUntuk($petugas);
        $hasilB = $this->hasilUntuk($tugasB);
        $mediaB = $this->mediaTerlampir($hasilB, $petugas);

        $this->actingAs($petugas)
            ->getJson($this->urlMedia($tugasA, $hasilA, $mediaB))
            ->assertForbidden();
    }

    public function test_hasil_milik_tugas_lain_ditolak(): void
    {
        $petugas = $this->pengguna('Petugas Lapangan');
        $tugasA = $this->tugasUntuk($petugas);
        $this->hasilUntuk($tugasA);

        $tugasB = $this->tugasUntuk($petugas);
        $hasilB = $this->hasilUntuk($tugasB);
        $mediaB = $this->mediaTerlampir($hasilB, $petugas);

        // Tanpa pemeriksaan kepemilikan, policy akan mengizinkan karena
        // petugas memang ditugaskan pada tugas B.
        $this->actingAs($petugas)
            ->getJson($this->urlMedia($tugasA, $hasilB, $mediaB))
            ->assertNotFound();
    }

    public function test_media_yang_tidak_terlampir_ditolak(): void
    {
        $petugas = $this->pengguna('Petugas Lapangan');
        $tugas = $this->tugasUntuk($petugas);
        $hasil = $this->hasilUntuk($tugas);

        $media = BerkasMedia::factory()->create([
            'diunggah_oleh' => $petugas->pengguna_id,
            'kunci_penyimpanan' => 'inspeksi/'.$tugas->tugas_inspeksi_id.'/tidak-terlampir.jpg',
            'tingkat_akses' => BerkasMedia::AKSES_PRIVAT,
        ]);
        Storage::disk('local')->put($media->kunci_penyimpanan, 'isi-tidak-terlampir');

        $this->actingAs($petugas)
            ->getJson($this->urlMedia($tugas, $hasil, $media))
            ->assertForbidden();
    }

    public function test_file_fisik_hilang_menghasilkan_404_tanpa_membocorkan_path(): void
    {
        $petugas = $this->pengguna('Petugas Lapangan');
        $tugas = $this->tugasUntuk($petugas);
        $hasil = $this->hasilUntuk($tugas);
        $media = $this->mediaTerlampir($hasil, $petugas);

        Storage::disk('local')->delete($media->kunci_penyimpanan);

        $respons = $this->actingAs($petugas)
            ->get($this->urlMedia($tugas, $hasil, $media))
            ->assertNotFound();

        $isi = (string) $respons->getContent();

        $this->assertStringNotContainsString($media->kunci_penyimpanan, $isi);
        $this->assertStringNotContainsString((string) $media->checksum, $isi);
        $this->assertStringNotContainsString($media->nama_file_asli, $isi);
    }

    private function urlMedia(
        TugasInspeksi $tugas,
        HasilInspeksi $hasil,
        BerkasMedia $media,
    ): string {
        return "/inspeksi/tugas/{$tugas->tugas_inspeksi_id}/hasil/{$hasil->hasil_id}/media/{$media->berkas_media_id}";
    }

    private function mediaTerlampir(
        HasilInspeksi $hasil,
        Pengguna $pengunggah,
        string $isi = 'isi-foto',
    ): BerkasMedia {
        $jalur = 'inspeksi/'.$hasil->tugas_inspeksi_id.'/hasil-'.$hasil->hasil_id.'/'.Str::uuid().'.jpg';
        Storage::disk('local')->put($jalur, $isi);

        $media = BerkasMedia::factory()->create([
            'diunggah_oleh' => $pengunggah->pengguna_id,
            'kunci_penyimpanan' => $jalur,
            'nama_file_asli' => 'bukti-rahasia.jpg',
            'tipe_mime' => 'image/jpeg',
            'tingkat_akses' => BerkasMedia::AKSES_PRIVAT,
        ]);

        $hasil->berkasMedia()->attach($media->berkas_media_id, ['urutan_tampilan' => 1]);

        return $media;
    }

    private function pengguna(string $namaPeran, bool $aktif = true): Pengguna
    {
        $peran = Peran::query()->firstOrCreate(
            ['nama_peran' => $namaPeran],
            ['deskripsi' => 'Peran '.$namaPeran.' untuk pengujian media inspeksi.'],
        );

        return Pengguna::factory()->create([
            'peran_id' => $peran->peran_id,
            'status_akun' => $aktif ? Pengguna::STATUS_AKTIF : Pengguna::STATUS_NONAKTIF,
        ]);
    }

    private function tugasUntuk(Pengguna $petugas): TugasInspeksi
    {
        $this->laporanUji ??= Laporan::factory()->create();

        return TugasInspeksi::factory()->untukPetugas($petugas)->create([
            'laporan_id' => $this->laporanUji->laporan_id,
        ]);
    }

    private function hasilUntuk(TugasInspeksi $tugas): HasilInspeksi
    {
        return HasilInspeksi::factory()->create([
            'tugas_inspeksi_id' => $tugas->tugas_inspeksi_id,
            'diinspeksi_oleh' => $tugas->ditugaskan_kepada,
            'nomor_versi' => 1,
            'status_hasil' => HasilInspeksi::STATUS_DRAFT,
        ]);
    }
}
