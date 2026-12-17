<?php

namespace Tests\Feature\Inspeksi;

use App\Models\HasilInspeksi;
use App\Models\Laporan;
use App\Models\Pengguna;
use App\Models\Peran;
use App\Models\TugasInspeksi;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InspeksiPilihPengisianTest extends TestCase
{
    use RefreshDatabase;

    private ?Pengguna $pelapor = null;

    public function test_petugas_tanpa_tugas_melihat_pesan_kosong(): void
    {
        $petugas = $this->pengguna('Petugas Lapangan');

        $respons = $this->actingAs($petugas)->get(route('inspeksi.tugas.isi'));

        $respons->assertOk();
        $respons->assertViewIs('inspeksi.tugas.isi');
        $respons->assertSee('Tidak ada tugas inspeksi yang perlu diisi.');
        $respons->assertDontSee('Isi Hasil');
        $respons->assertDontSee('Lanjutkan Draf');
    }

    public function test_satu_tugas_tanpa_hasil_menampilkan_tombol_isi_hasil(): void
    {
        $petugas = $this->pengguna('Petugas Lapangan');
        $tugas = $this->tugas($petugas, $this->laporan('LAP-SATU'));

        $respons = $this->actingAs($petugas)->get(route('inspeksi.tugas.isi'));

        $respons->assertOk();
        $respons->assertSee('LAP-SATU');
        $respons->assertSee('Isi Hasil');
        $respons->assertDontSee('Lanjutkan Draf');
        $respons->assertSee(route('inspeksi.tugas.form', $tugas), false);
        $respons->assertDontSee('href="'.route('inspeksi.tugas.show', $tugas).'"', false);
    }

    public function test_prioritas_tampil_sebagai_badge_berwarna_di_bawah_tenggat(): void
    {
        $petugas = $this->pengguna('Petugas Lapangan');

        $kasus = [
            [
                'prioritas' => 'TINGGI',
                'label' => 'Prioritas Tinggi',
                'latar' => 'bg-danger-soft',
                'teks' => 'text-danger-ink',
                'tenggat' => '2026-12-20 01:26:37',
            ],
            [
                'prioritas' => 'SEDANG',
                'label' => 'Prioritas Sedang',
                'latar' => 'bg-amber-soft',
                'teks' => 'text-amber-ink',
                'tenggat' => '2026-12-21 01:26:37',
            ],
            [
                'prioritas' => 'RENDAH',
                'label' => 'Prioritas Rendah',
                'latar' => 'bg-rimba-100',
                'teks' => 'text-rimba-700',
                'tenggat' => '2026-12-22 01:26:37',
            ],
            [
                'prioritas' => 'DARURAT',
                'label' => 'Prioritas Darurat',
                'latar' => 'bg-rimba-50',
                'teks' => 'text-ink-500',
                'tenggat' => '2026-12-23 01:26:37',
            ],
            [
                'prioritas' => '',
                'label' => 'Prioritas Tidak Diketahui',
                'latar' => 'bg-rimba-50',
                'teks' => 'text-ink-500',
                'tenggat' => '2026-12-24 01:26:37',
            ],
        ];

        $daftarTugas = [];

        foreach ($kasus as $index => $item) {
            $daftarTugas[$index] = $this->tugas(
                $petugas,
                $this->laporan('LAP-PILIH-PRIORITAS-'.$index),
                [
                    'prioritas' => $item['prioritas'],
                    'tenggat_waktu' => $item['tenggat'],
                ],
            );
        }

        $respons = $this->actingAs($petugas)->get(route('inspeksi.tugas.isi'));

        $respons->assertOk();
        $html = (string) $respons->getContent();

        foreach ($kasus as $index => $item) {
            $tanggal = $daftarTugas[$index]->tenggat_waktu->translatedFormat('d M Y');

            $this->assertBadgePrioritasDiBawahTenggat(
                $html,
                $tanggal,
                $item['label'],
                $item['latar'],
                $item['teks'],
            );
        }
    }

    public function test_hanya_tugas_tanpa_hasil_atau_draf_milik_petugas_yang_ditampilkan(): void
    {
        $petugas = $this->pengguna('Petugas Lapangan');
        $petugasLain = $this->pengguna('Petugas Lapangan');

        $tanpaHasil = $this->tugas($petugas, $this->laporan('LAP-BARU'));
        $draf = $this->tugas($petugas, $this->laporan('LAP-DRAF'));
        $this->hasil($draf, 1, HasilInspeksi::STATUS_DRAFT);

        $sudahDikirim = $this->tugas($petugas, $this->laporan('LAP-SELESAI'));
        $this->hasil($sudahDikirim, 1, HasilInspeksi::STATUS_SUBMITTED);

        $milikOrangLain = $this->tugas($petugasLain, $this->laporan('LAP-ORANG-LAIN'));

        $respons = $this->actingAs($petugas)->get(route('inspeksi.tugas.isi'));

        $respons->assertOk();
        $respons->assertSee('LAP-BARU');
        $respons->assertSee('LAP-DRAF');
        $respons->assertSee('Isi Hasil');
        $respons->assertSee('Lanjutkan Draf');
        $respons->assertSee(route('inspeksi.tugas.form', $tanpaHasil), false);
        $respons->assertSee(route('inspeksi.tugas.form', $draf), false);

        $respons->assertDontSee('LAP-SELESAI');
        $respons->assertDontSee(route('inspeksi.tugas.form', $sudahDikirim), false);
        $respons->assertDontSee('LAP-ORANG-LAIN');
        $respons->assertDontSee(route('inspeksi.tugas.form', $milikOrangLain), false);
    }

    public function test_tugas_dengan_versi_terbaru_submitted_tidak_ditampilkan(): void
    {
        $petugas = $this->pengguna('Petugas Lapangan');
        $tugas = $this->tugas($petugas, $this->laporan('LAP-REVISI'));

        $this->hasil($tugas, 1, HasilInspeksi::STATUS_DRAFT);
        $this->hasil($tugas, 2, HasilInspeksi::STATUS_SUBMITTED);

        $respons = $this->actingAs($petugas)->get(route('inspeksi.tugas.isi'));

        $respons->assertOk();
        $respons->assertSee('Tidak ada tugas inspeksi yang perlu diisi.');
        $respons->assertDontSee('LAP-REVISI');
    }

    public function test_halaman_pemilihan_hanya_dapat_diakses_petugas_lapangan_aktif(): void
    {
        $this->get(route('inspeksi.tugas.isi'))->assertRedirect(route('login'));

        $this->actingAs($this->pengguna('Admin'))
            ->get(route('inspeksi.tugas.isi'))
            ->assertForbidden();

        $this->actingAs($this->pengguna('Pengawas'))
            ->get(route('inspeksi.tugas.isi'))
            ->assertForbidden();

        $this->actingAs($this->pengguna('Masyarakat'))
            ->get(route('inspeksi.tugas.isi'))
            ->assertForbidden();

        $this->actingAs($this->pengguna('Petugas Lapangan', aktif: false))
            ->get(route('inspeksi.tugas.isi'))
            ->assertForbidden();
    }

    private function pengguna(string $namaPeran, bool $aktif = true): Pengguna
    {
        $peran = Peran::query()->firstOrCreate(
            ['nama_peran' => $namaPeran],
            ['deskripsi' => 'Peran '.$namaPeran.' untuk pengujian pemilihan tugas.'],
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

    private function tugas(Pengguna $petugas, Laporan $laporan, array $atribut = []): TugasInspeksi
    {
        return TugasInspeksi::factory()->untukPetugas($petugas)->create(array_merge([
            'laporan_id' => $laporan->laporan_id,
        ], $atribut));
    }

    private function assertBadgePrioritasDiBawahTenggat(
        string $html,
        string $tanggal,
        string $label,
        string $kelasLatar,
        string $kelasTeks,
    ): void {
        $pola = '/<p class="mt-0\.5 text-xs text-ink-500">\s*Tenggat '
            .preg_quote($tanggal, '/')
            .'\s*<\/p>\s*<div class="mt-1">\s*'
            .'<span\b'
            .'(?=[^>]*class="[^"]*\brounded-full\b)'
            .'(?=[^>]*class="[^"]*\b'.preg_quote($kelasLatar, '/').'\b)'
            .'(?=[^>]*class="[^"]*\b'.preg_quote($kelasTeks, '/').'\b)'
            .'[^>]*>\s*'
            .preg_quote($label, '/')
            .'\s*<\/span>\s*<\/div>/';

        $this->assertMatchesRegularExpression(
            $pola,
            $html,
            "Badge {$label} tidak tampil di bawah tenggat {$tanggal}.",
        );
    }

    private function hasil(TugasInspeksi $tugas, int $nomorVersi, string $status): HasilInspeksi
    {
        return HasilInspeksi::factory()->create([
            'tugas_inspeksi_id' => $tugas->tugas_inspeksi_id,
            'diinspeksi_oleh' => $tugas->ditugaskan_kepada,
            'nomor_versi' => $nomorVersi,
            'status_hasil' => $status,
        ]);
    }
}
