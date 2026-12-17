<?php

namespace Tests\Feature\Inspeksi;

use App\Models\HasilInspeksi;
use App\Models\Laporan;
use App\Models\Pengguna;
use App\Models\Peran;
use App\Models\TugasInspeksi;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InspeksiDaftarHtmlTest extends TestCase
{
    use RefreshDatabase;

    private ?Pengguna $pelapor = null;

    public function test_halaman_daftar_menampilkan_petunjuk_aksi_lapangan_terbaru(): void
    {
        $petugas = $this->pengguna('Petugas Lapangan');

        $respons = $this->actingAs($petugas)->get('/inspeksi/tugas');

        $respons->assertOk()
            ->assertSee('Pilih detail tugas untuk membaca informasi penugasan, hasil terbaru, foto bukti, dan riwayat inspeksi.')
            ->assertSee('Pengisian hasil dilakukan melalui menu Input Hasil Lapangan.')
            ->assertDontSee('mengisi hasil inspeksi, dan mengunggah foto bukti lapangan')
            ->assertDontSee('tindakan lapangan tersedia pada tahap berikutnya');
    }

    public function test_daftar_menampilkan_tugas_tanpa_hasil_draf_dan_submitted_beserta_tautan_detail(): void
    {
        $petugas = $this->pengguna('Petugas Lapangan');

        $tanpaHasil = $this->tugas($petugas, $this->laporan('LAP-DAFTAR-KOSONG'));
        $draf = $this->tugas($petugas, $this->laporan('LAP-DAFTAR-DRAF'));
        $this->hasil($draf, 1, HasilInspeksi::STATUS_DRAFT);
        $submitted = $this->tugas($petugas, $this->laporan('LAP-DAFTAR-SUBMITTED'));
        $this->hasil($submitted, 1, HasilInspeksi::STATUS_SUBMITTED);

        $respons = $this->actingAs($petugas)->get('/inspeksi/tugas');

        $respons->assertOk()
            ->assertSee('LAP-DAFTAR-KOSONG')
            ->assertSee('LAP-DAFTAR-DRAF')
            ->assertSee('LAP-DAFTAR-SUBMITTED')
            ->assertSee('Belum ada hasil')
            ->assertSee('Draf')
            ->assertSee('Sudah Dikirim')
            ->assertSee(route('inspeksi.tugas.show', $tanpaHasil), false)
            ->assertSee(route('inspeksi.tugas.show', $draf), false)
            ->assertSee(route('inspeksi.tugas.show', $submitted), false)
            ->assertDontSee(route('inspeksi.tugas.form', $tanpaHasil), false)
            ->assertDontSee(route('inspeksi.tugas.form', $draf), false)
            ->assertDontSee(route('inspeksi.tugas.form', $submitted), false);
    }

    public function test_petugas_dapat_membuka_halaman_daftar_beserta_informasi_tugas(): void
    {
        $petugas = $this->pengguna('Petugas Lapangan');
        $tugas = $this->tugas(
            $petugas,
            $this->laporan('LAP-UJI-001'),
            TugasInspeksi::STATUS_IN_PROGRESS,
        );
        $this->hasil($tugas, 2, HasilInspeksi::STATUS_SUBMITTED);

        $respons = $this->actingAs($petugas)->get('/inspeksi/tugas');

        $respons->assertOk();
        $respons->assertViewIs('inspeksi.tugas.index');
        $respons->assertViewHas('daftar');
        $respons->assertSee('Daftar Tugas Inspeksi');
        $respons->assertSee('>#'.$tugas->tugas_inspeksi_id.'</span>', false);
        $respons->assertSee('LAP-UJI-001');
        $respons->assertSee('Dalam Proses');
        $respons->assertSee('Sudah Dikirim');
        $respons->assertSee('Versi 2');
        $respons->assertSee('Prioritas Sedang');
        $respons->assertDontSee('Prioritas SEDANG');
        $respons->assertSee(route('inspeksi.tugas.show', $tugas), false);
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
                $this->laporan('LAP-PRIORITAS-'.$index),
                TugasInspeksi::STATUS_ASSIGNED,
                [
                    'prioritas' => $item['prioritas'],
                    'tenggat_waktu' => $item['tenggat'],
                ],
            );
        }

        $respons = $this->actingAs($petugas)->get('/inspeksi/tugas');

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

    public function test_petugas_hanya_melihat_tugas_yang_ditugaskan_kepadanya(): void
    {
        $petugas = $this->pengguna('Petugas Lapangan');
        $petugasLain = $this->pengguna('Petugas Lapangan');

        $tugasSendiri = $this->tugas($petugas, $this->laporan('LAP-MILIK-SAYA'));
        $tugasOrangLain = $this->tugas($petugasLain, $this->laporan('LAP-ORANG-LAIN'));

        $respons = $this->actingAs($petugas)->get('/inspeksi/tugas');

        $respons->assertOk();
        $respons->assertSee('LAP-MILIK-SAYA');
        $respons->assertSee('>#'.$tugasSendiri->tugas_inspeksi_id.'</span>', false);
        $respons->assertDontSee('LAP-ORANG-LAIN');
        $respons->assertDontSee('>#'.$tugasOrangLain->tugas_inspeksi_id.'</span>', false);
        $respons->assertDontSee(route('inspeksi.tugas.show', $tugasOrangLain), false);
    }

    public function test_pengawas_aktif_dapat_membuka_halaman_dan_melihat_semua_tugas(): void
    {
        $petugasA = $this->pengguna('Petugas Lapangan');
        $petugasB = $this->pengguna('Petugas Lapangan');

        $this->tugas($petugasA, $this->laporan('LAP-PENGAWAS-A'));
        $this->tugas($petugasB, $this->laporan('LAP-PENGAWAS-B'));

        $pengawas = $this->pengguna('Pengawas');

        $respons = $this->actingAs($pengawas)->get('/inspeksi/tugas');

        $respons->assertOk();
        $respons->assertSee('LAP-PENGAWAS-A');
        $respons->assertSee('LAP-PENGAWAS-B');
    }

    public function test_peran_lain_dan_pengguna_nonaktif_ditolak(): void
    {
        $petugas = $this->pengguna('Petugas Lapangan');
        $this->tugas($petugas, $this->laporan('LAP-TOLAK'));

        $this->actingAs($this->pengguna('Admin'))
            ->get('/inspeksi/tugas')
            ->assertForbidden();

        $this->actingAs($this->pengguna('Masyarakat'))
            ->get('/inspeksi/tugas')
            ->assertForbidden();

        $this->actingAs($this->pengguna('Petugas Lapangan', aktif: false))
            ->get('/inspeksi/tugas')
            ->assertForbidden();

        $this->actingAs($this->pengguna('Pengawas', aktif: false))
            ->get('/inspeksi/tugas')
            ->assertForbidden();
    }

    public function test_halaman_kosong_tampil_saat_petugas_belum_punya_tugas(): void
    {
        $petugas = $this->pengguna('Petugas Lapangan');

        $respons = $this->actingAs($petugas)->get('/inspeksi/tugas');

        $respons->assertOk();
        $respons->assertSee('Belum ada tugas inspeksi');
        $respons->assertDontSee('No. Tugas');
    }

    public function test_respons_json_tetap_memakai_kontrak_tahap_3c_1(): void
    {
        $petugas = $this->pengguna('Petugas Lapangan');
        $tugas = $this->tugas($petugas, $this->laporan('LAP-JSON'));
        $this->hasil($tugas, 1, HasilInspeksi::STATUS_DRAFT);

        $this->tugas(
            $this->pengguna('Petugas Lapangan'),
            $this->laporan('LAP-JSON-LAIN'),
        );

        $respons = $this->actingAs($petugas)->getJson('/inspeksi/tugas');

        $respons->assertOk()
            ->assertHeader('Content-Type', 'application/json')
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.tugas_inspeksi_id', $tugas->tugas_inspeksi_id)
            ->assertJsonPath('data.0.status_tugas', TugasInspeksi::STATUS_ASSIGNED)
            ->assertJsonPath('data.0.laporan.kode_laporan', 'LAP-JSON')
            ->assertJsonPath('data.0.hasil_terbaru.status_hasil', HasilInspeksi::STATUS_DRAFT)
            ->assertJsonPath('meta.current_page', 1)
            ->assertJsonPath('meta.per_page', 15)
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('meta.last_page', 1)
            ->assertJsonStructure([
                'data' => [[
                    'tugas_inspeksi_id',
                    'status_tugas',
                    'prioritas',
                    'jenis_tindak_lanjut',
                    'tenggat_waktu',
                    'ditugaskan_pada',
                    'diselesaikan_pada',
                    'petugas' => ['pengguna_id', 'nama_lengkap'],
                    'laporan' => ['laporan_id', 'kode_laporan', 'kategori', 'status_laporan'],
                    'hasil_terbaru' => [
                        'hasil_id',
                        'nomor_versi',
                        'status_hasil',
                        'status_label',
                        'diinspeksi_pada',
                    ],
                ]],
                'meta' => ['current_page', 'per_page', 'total', 'last_page'],
            ]);
    }

    private function pengguna(string $namaPeran, bool $aktif = true): Pengguna
    {
        $peran = Peran::query()->firstOrCreate(
            ['nama_peran' => $namaPeran],
            ['deskripsi' => 'Peran '.$namaPeran.' untuk pengujian daftar HTML.'],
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

    private function assertBadgePrioritasDiBawahTenggat(
        string $html,
        string $tanggal,
        string $label,
        string $kelasLatar,
        string $kelasTeks,
    ): void {
        $pola = '/<td\b[^>]*>\s*'
            .preg_quote($tanggal, '/')
            .'\s*<div class="mt-1">\s*'
            .'<span\b'
            .'(?=[^>]*class="[^"]*\brounded-full\b)'
            .'(?=[^>]*class="[^"]*\b'.preg_quote($kelasLatar, '/').'\b)'
            .'(?=[^>]*class="[^"]*\b'.preg_quote($kelasTeks, '/').'\b)'
            .'[^>]*>\s*'
            .preg_quote($label, '/')
            .'\s*<\/span>\s*<\/div>\s*<\/td>/';

        $this->assertMatchesRegularExpression(
            $pola,
            $html,
            "Badge {$label} tidak tampil di bawah tenggat {$tanggal}.",
        );
    }

    private function hasil(
        TugasInspeksi $tugas,
        int $nomorVersi,
        string $status,
    ): HasilInspeksi {
        return HasilInspeksi::factory()->create([
            'tugas_inspeksi_id' => $tugas->tugas_inspeksi_id,
            'diinspeksi_oleh' => $tugas->ditugaskan_kepada,
            'nomor_versi' => $nomorVersi,
            'status_hasil' => $status,
        ]);
    }
}
