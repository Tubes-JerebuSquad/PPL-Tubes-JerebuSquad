<?php

namespace Tests\Feature\Inspeksi;

use App\Models\BerkasMedia;
use App\Models\HasilInspeksi;
use App\Models\Laporan;
use App\Models\Pengguna;
use App\Models\Peran;
use App\Models\TugasInspeksi;
use App\Policies\HasilInspeksiPolicy;
use App\Policies\TugasInspeksiPolicy;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Tests\TestCase;

class InspeksiOtorisasiTest extends TestCase
{
    use RefreshDatabase;

    private ?Laporan $laporanUji = null;

    public function test_policy_terdaftar_otomatis_untuk_model_tugas_dan_hasil(): void
    {
        $this->assertInstanceOf(
            TugasInspeksiPolicy::class,
            Gate::getPolicyFor(TugasInspeksi::class),
        );

        $this->assertInstanceOf(
            HasilInspeksiPolicy::class,
            Gate::getPolicyFor(HasilInspeksi::class),
        );
    }

    public function test_petugas_ditugaskan_dapat_melihat_tugas_dan_draf_miliknya(): void
    {
        $petugas = $this->pengguna('Petugas Lapangan');
        $tugas = $this->tugasUntuk($petugas);
        $hasil = $this->hasilDraf($tugas);

        $this->assertTrue($this->izin($petugas, 'view', $tugas));
        $this->assertTrue($this->izin($petugas, 'view', $hasil));
    }

    public function test_petugas_lain_dan_petugas_nonaktif_ditolak(): void
    {
        $petugas = $this->pengguna('Petugas Lapangan');
        $tugas = $this->tugasUntuk($petugas);
        $hasil = $this->hasilDraf($tugas);

        $petugasLain = $this->pengguna('Petugas Lapangan');

        $this->assertFalse($this->izin($petugasLain, 'view', $tugas));
        $this->assertFalse($this->izin($petugasLain, 'view', $hasil));
        $this->assertFalse($this->izin($petugasLain, 'create', [HasilInspeksi::class, $tugas]));
        $this->assertFalse($this->izin($petugasLain, 'update', $hasil));
        $this->assertFalse($this->izin($petugasLain, 'lampirkanFoto', $hasil));
        $this->assertFalse($this->izin($petugasLain, 'kirim', $hasil));

        $petugasNonaktif = $this->pengguna('Petugas Lapangan', aktif: false);
        $tugasNonaktif = $this->tugasUntuk($petugasNonaktif);
        $hasilNonaktif = $this->hasilDraf($tugasNonaktif);

        $this->assertFalse($this->izin($petugasNonaktif, 'view', $tugasNonaktif));
        $this->assertFalse($this->izin($petugasNonaktif, 'view', $hasilNonaktif));
        $this->assertFalse($this->izin($petugasNonaktif, 'create', [HasilInspeksi::class, $tugasNonaktif]));
        $this->assertFalse($this->izin($petugasNonaktif, 'update', $hasilNonaktif));
    }

    public function test_peran_lain_ditolak_dan_pengawas_aktif_hanya_boleh_membaca(): void
    {
        $petugas = $this->pengguna('Petugas Lapangan');
        $tugas = $this->tugasUntuk($petugas);
        $hasil = $this->hasilDraf($tugas);

        foreach (['Admin', 'Masyarakat'] as $namaPeran) {
            $pengguna = $this->pengguna($namaPeran);

            $this->assertFalse($this->izin($pengguna, 'view', $tugas));
            $this->assertFalse($this->izin($pengguna, 'view', $hasil));
            $this->assertFalse($this->izin($pengguna, 'create', [HasilInspeksi::class, $tugas]));
            $this->assertFalse($this->izin($pengguna, 'update', $hasil));
            $this->assertFalse($this->izin($pengguna, 'kirim', $hasil));
        }

        $pengawas = $this->pengguna('Pengawas');

        $this->assertTrue($this->izin($pengawas, 'view', $tugas));
        $this->assertTrue($this->izin($pengawas, 'view', $hasil));
        $this->assertFalse($this->izin($pengawas, 'create', [HasilInspeksi::class, $tugas]));
        $this->assertFalse($this->izin($pengawas, 'update', $hasil));
        $this->assertFalse($this->izin($pengawas, 'lampirkanFoto', $hasil));
        $this->assertFalse($this->izin($pengawas, 'kirim', $hasil));

        $pengawasNonaktif = $this->pengguna('Pengawas', aktif: false);

        $this->assertFalse($this->izin($pengawasNonaktif, 'view', $tugas));
        $this->assertFalse($this->izin($pengawasNonaktif, 'view', $hasil));
    }

    public function test_petugas_ditugaskan_dapat_membuat_memperbarui_dan_mengirim_draf(): void
    {
        $petugas = $this->pengguna('Petugas Lapangan');
        $tugas = $this->tugasUntuk($petugas);

        $this->assertTrue($this->izin($petugas, 'create', [HasilInspeksi::class, $tugas]));

        $hasil = $this->hasilDraf($tugas);
        $tugas = $tugas->fresh();

        $this->assertTrue($this->izin($petugas, 'create', [HasilInspeksi::class, $tugas]));
        $this->assertTrue($this->izin($petugas, 'update', $hasil));
        $this->assertTrue($this->izin($petugas, 'lampirkanFoto', $hasil));
        $this->assertTrue($this->izin($petugas, 'kirim', $hasil));
    }

    public function test_hasil_submitted_tetap_dapat_dilihat_namun_terkunci(): void
    {
        $petugas = $this->pengguna('Petugas Lapangan');
        $tugas = $this->tugasUntuk($petugas);
        $hasil = $this->hasilDraf($tugas, HasilInspeksi::STATUS_SUBMITTED);
        $tugas = $tugas->fresh();

        $this->assertTrue($this->izin($petugas, 'view', $hasil));
        $this->assertFalse($this->izin($petugas, 'create', [HasilInspeksi::class, $tugas]));
        $this->assertFalse($this->izin($petugas, 'update', $hasil));
        $this->assertFalse($this->izin($petugas, 'lampirkanFoto', $hasil));
        $this->assertFalse($this->izin($petugas, 'kirim', $hasil));

        $pengawas = $this->pengguna('Pengawas');

        $this->assertTrue($this->izin($pengawas, 'view', $hasil));
        $this->assertFalse($this->izin($pengawas, 'update', $hasil));
    }

    public function test_status_hasil_tidak_dikenal_diperlakukan_sebagai_terkunci(): void
    {
        $petugas = $this->pengguna('Petugas Lapangan');
        $tugas = $this->tugasUntuk($petugas);
        $hasil = $this->hasilDraf($tugas);

        DB::table('hasil_inspeksi')
            ->where('hasil_id', $hasil->hasil_id)
            ->update(['status_hasil' => 'TIDAK_DIKENAL']);

        $hasil->refresh();
        $tugas = $tugas->fresh();

        $this->assertFalse($this->izin($petugas, 'update', $hasil));
        $this->assertFalse($this->izin($petugas, 'lampirkanFoto', $hasil));
        $this->assertFalse($this->izin($petugas, 'kirim', $hasil));
        $this->assertFalse($this->izin($petugas, 'create', [HasilInspeksi::class, $tugas]));
    }

    public function test_media_privat_wajib_terlampir_pada_hasil_yang_berhak_dilihat(): void
    {
        $petugas = $this->pengguna('Petugas Lapangan');
        $tugas = $this->tugasUntuk($petugas);
        $hasil = $this->hasilDraf($tugas);

        $media = BerkasMedia::factory()->create([
            'diunggah_oleh' => $petugas->pengguna_id,
        ]);
        $hasil->berkasMedia()->attach($media->berkas_media_id, ['urutan_tampilan' => 1]);

        $this->assertTrue($this->izin($petugas, 'lihatMedia', [$hasil, $media]));
        $this->assertTrue($this->izin($petugas, 'hapusFoto', [$hasil, $media]));
        $this->assertTrue($this->izin($this->pengguna('Pengawas'), 'lihatMedia', [$hasil, $media]));
        $this->assertFalse($this->izin($this->pengguna('Petugas Lapangan'), 'lihatMedia', [$hasil, $media]));
        $this->assertFalse($this->izin($this->pengguna('Petugas Lapangan'), 'hapusFoto', [$hasil, $media]));
        $this->assertFalse($this->izin($this->pengguna('Pengawas'), 'hapusFoto', [$hasil, $media]));

        $mediaTidakTerlampir = BerkasMedia::factory()->create([
            'diunggah_oleh' => $petugas->pengguna_id,
        ]);

        $this->assertFalse($this->izin($petugas, 'lihatMedia', [$hasil, $mediaTidakTerlampir]));
        $this->assertFalse($this->izin($petugas, 'hapusFoto', [$hasil, $mediaTidakTerlampir]));

        $hasil->forceFill([
            'status_hasil' => HasilInspeksi::STATUS_SUBMITTED,
        ])->save();

        $this->assertTrue($this->izin($petugas, 'lihatMedia', [$hasil->refresh(), $media]));
        $this->assertFalse($this->izin($petugas, 'update', $hasil));
        $this->assertFalse($this->izin($petugas, 'hapusFoto', [$hasil, $media]));
    }

    private function izin(Pengguna $pengguna, string $kemampuan, mixed $argumen): bool
    {
        return Gate::forUser($pengguna)->allows($kemampuan, $argumen);
    }

    private function pengguna(string $namaPeran, bool $aktif = true): Pengguna
    {
        $peran = Peran::query()->firstOrCreate(
            ['nama_peran' => $namaPeran],
            ['deskripsi' => 'Peran '.$namaPeran.' untuk pengujian otorisasi.'],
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

    private function hasilDraf(
        TugasInspeksi $tugas,
        string $status = HasilInspeksi::STATUS_DRAFT,
    ): HasilInspeksi {
        return HasilInspeksi::factory()->create([
            'tugas_inspeksi_id' => $tugas->tugas_inspeksi_id,
            'diinspeksi_oleh' => $tugas->ditugaskan_kepada,
            'status_hasil' => $status,
        ]);
    }
}
