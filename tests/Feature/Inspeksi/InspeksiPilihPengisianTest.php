<?php

namespace Tests\Feature\Inspeksi;

use App\Models\HasilInspeksi;
use App\Models\Laporan;
use App\Models\Pengguna;
use App\Models\Peran;
use App\Models\TugasInspeksi;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class InspeksiPilihPengisianTest extends TestCase
{
    use RefreshDatabase;

    private ?Pengguna $pelapor = null;

    public function test_tombol_daftar_surat_tugas_mengarah_ke_daftar_pbi11(): void
    {
        $petugas = $this->pengguna('Petugas Lapangan');

        $respons = $this->actingAs($petugas)->get(route('inspeksi.tugas.isi'));

        $respons->assertOk();
        $html = (string) $respons->getContent();

        $this->assertMatchesRegularExpression(
            '/<a href="'.preg_quote(route('petugas.tugas.index'), '/').'" class="btn-secondary whitespace-nowrap">\s*Daftar Surat Tugas\s*<\/a>/',
            $html,
        );
        $this->assertStringNotContainsString(
            'href="'.route('inspeksi.tugas.index').'"',
            $html,
        );
    }

    public function test_petugas_tanpa_tugas_melihat_pesan_kosong(): void
    {
        $petugas = $this->pengguna('Petugas Lapangan');

        $respons = $this->actingAs($petugas)->get(route('inspeksi.tugas.isi'));

        $respons->assertOk();
        $respons->assertViewIs('inspeksi.tugas.isi');
        $respons->assertSee('Tidak ada tugas inspeksi yang perlu diisi.');
        $respons->assertDontSee('Isi Hasil');
        $respons->assertDontSee('Lanjutkan Draf');
        $respons->assertDontSee('dari 0 tugas');
        $respons->assertDontSee('Navigasi halaman');
        $respons->assertDontSee('Sebelumnya');
    }

    public function test_pagination_tidak_ditampilkan_saat_tugas_sepuluh_atau_kurang(): void
    {
        $petugas = $this->pengguna('Petugas Lapangan');

        for ($i = 1; $i <= 10; $i++) {
            $tugas = $this->tugas($petugas, $this->laporan('LAP-ISI-KURANG-'.$i));
            if ($i % 2 === 0) {
                $this->hasil($tugas, 1, HasilInspeksi::STATUS_DRAFT);
            }
        }

        $respons = $this->actingAs($petugas)->get(route('inspeksi.tugas.isi'));
        $respons->assertOk()
            ->assertSee('Menampilkan 1–10 dari 10 tugas')
            ->assertSee('Isi Hasil')
            ->assertSee('Lanjutkan Draf')
            ->assertDontSee('Sebelumnya')
            ->assertDontSee('Berikutnya')
            ->assertDontSee('Navigasi halaman');
    }

    public function test_pagination_menampilkan_sepuluh_tugas_per_halaman_dan_memfilter_status(): void
    {
        $petugas = $this->pengguna('Petugas Lapangan');
        $petugasLain = $this->pengguna('Petugas Lapangan');

        $tugas = [];
        for ($i = 1; $i <= 15; $i++) {
            $tugas[$i] = $this->tugas($petugas, $this->laporan(sprintf('LAP-ISI-HAL-%02d', $i)), [
                'ditugaskan_pada' => now()->subMinutes(60 - $i),
            ]);
            if ($i % 2 === 0) {
                $this->hasil($tugas[$i], 1, HasilInspeksi::STATUS_DRAFT);
            }
        }

        // Tugas terbaru yang SUBMITTED dan tugas petugas lain harus diabaikan.
        for ($i = 16; $i <= 18; $i++) {
            $terkirim = $this->tugas($petugas, $this->laporan('LAP-ISI-SUBMIT-'.$i), [
                'ditugaskan_pada' => now()->subMinutes(60 - $i),
            ]);
            $this->hasil($terkirim, 1, HasilInspeksi::STATUS_SUBMITTED);
        }

        $milikLain = $this->tugas($petugasLain, $this->laporan('LAP-ISI-LAIN'), [
            'ditugaskan_pada' => now()->subMinute(),
        ]);

        $halaman1 = $this->actingAs($petugas)->get(route('inspeksi.tugas.isi'));
        $halaman1->assertOk()
            ->assertSee('Menampilkan 1–10 dari 15 tugas')
            ->assertSee('LAP-ISI-HAL-15')
            ->assertSee('LAP-ISI-HAL-06')
            ->assertDontSee('LAP-ISI-HAL-05')
            ->assertDontSee('LAP-ISI-SUBMIT-18')
            ->assertDontSee('LAP-ISI-LAIN')
            ->assertSee('Isi Hasil')
            ->assertSee('Lanjutkan Draf')
            ->assertSee('Sebelumnya')
            ->assertSee('Berikutnya')
            ->assertSee('Navigasi halaman')
            ->assertSee('aria-current="page"', false)
            ->assertSee('bg-rimba-700', false)
            ->assertDontSee('rel="prev"', false)
            ->assertSee('rel="next"', false);

        $paginator1 = $halaman1->viewData('daftar');
        $this->assertSame(10, $paginator1->perPage());
        $this->assertSame(15, $paginator1->total());
        $idsHalaman1 = $paginator1->getCollection()->pluck('tugas_inspeksi_id')->all();
        $this->assertSame(
            array_map(fn ($i) => $tugas[$i]->tugas_inspeksi_id, range(15, 6)),
            $idsHalaman1,
        );

        $html1 = (string) $halaman1->getContent();
        $this->assertTombolAksi($html1, route('inspeksi.tugas.form', $tugas[15]), 'Isi Hasil', 'btn-primary');
        $this->assertTombolAksi($html1, route('inspeksi.tugas.form', $tugas[14]), 'Lanjutkan Draf', 'btn-secondary');

        $halaman2 = $this->actingAs($petugas)->get(route('inspeksi.tugas.isi').'?page=2');
        $halaman2->assertOk()
            ->assertSee('Menampilkan 11–15 dari 15 tugas')
            ->assertSee('LAP-ISI-HAL-05')
            ->assertSee('LAP-ISI-HAL-01')
            ->assertDontSee('LAP-ISI-HAL-06')
            ->assertSee('Isi Hasil')
            ->assertSee('Lanjutkan Draf')
            ->assertSee('rel="prev"', false)
            ->assertDontSee('rel="next"', false)
            ->assertSee('aria-disabled="true"', false)
            ->assertDontSee(route('inspeksi.tugas.form', $milikLain), false);

        $paginator2 = $halaman2->viewData('daftar');
        $idsHalaman2 = $paginator2->getCollection()->pluck('tugas_inspeksi_id')->all();
        $this->assertSame(
            array_map(fn ($i) => $tugas[$i]->tugas_inspeksi_id, range(5, 1)),
            $idsHalaman2,
        );
        $this->assertSame([], array_intersect($idsHalaman1, $idsHalaman2));
        $this->assertCount(15, array_unique(array_merge($idsHalaman1, $idsHalaman2)));

        $html2 = (string) $halaman2->getContent();
        $this->assertTombolAksi($html2, route('inspeksi.tugas.form', $tugas[5]), 'Isi Hasil', 'btn-primary');
        $this->assertTombolAksi($html2, route('inspeksi.tugas.form', $tugas[4]), 'Lanjutkan Draf', 'btn-secondary');
    }

    public function test_pagination_input_hasil_tidak_memicu_query_n_plus_satu(): void
    {
        $petugas = $this->pengguna('Petugas Lapangan');

        for ($i = 1; $i <= 15; $i++) {
            $tugas = $this->tugas($petugas, $this->laporan('LAP-ISI-QUERY-'.$i));
            if ($i % 2 === 0) {
                $this->hasil($tugas, 1, HasilInspeksi::STATUS_DRAFT);
            }
        }

        DB::flushQueryLog();
        DB::enableQueryLog();

        $this->actingAs($petugas)->get(route('inspeksi.tugas.isi'))->assertOk();

        $queries = collect(DB::getQueryLog())->pluck('query');
        DB::disableQueryLog();

        $this->assertLessThanOrEqual(2, $queries->filter(fn ($sql) => str_contains($sql, 'from "tugas_inspeksi"'))->count());
        $this->assertLessThanOrEqual(3, $queries->filter(fn ($sql) => str_contains($sql, 'from "hasil_inspeksi"'))->count());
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

        $this->assertTombolAksi(
            (string) $respons->getContent(),
            route('inspeksi.tugas.form', $tugas),
            'Isi Hasil',
            'btn-primary',
        );
    }

    public function test_tugas_draf_menampilkan_tombol_lanjutkan_draf_bergaya_outline(): void
    {
        $petugas = $this->pengguna('Petugas Lapangan');
        $tugas = $this->tugas($petugas, $this->laporan('LAP-DRAF-OUTLINE'));
        $this->hasil($tugas, 1, HasilInspeksi::STATUS_DRAFT);

        $respons = $this->actingAs($petugas)->get(route('inspeksi.tugas.isi'));

        $respons->assertOk();
        $respons->assertSee('LAP-DRAF-OUTLINE');
        $respons->assertSee('Lanjutkan Draf');
        $respons->assertDontSee('Isi Hasil');

        $html = (string) $respons->getContent();

        $this->assertTombolAksi(
            $html,
            route('inspeksi.tugas.form', $tugas),
            'Lanjutkan Draf',
            'btn-secondary',
        );

        $this->assertStringContainsString('border-rimba-600', $html);
        $this->assertStringContainsString('text-rimba-700', $html);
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

    private function assertTombolAksi(string $html, string $href, string $label, string $kelasTombol): void
    {
        $pola = '/<a href="'.preg_quote($href, '/').'" class="([^"]*)">.*?'.preg_quote($label, '/').'\s*<\/a>/s';

        $this->assertSame(1, preg_match($pola, $html, $cocok), "Tombol {$label} dengan tujuan {$href} tidak ditemukan.");
        $this->assertContains($kelasTombol, preg_split('/\s+/', trim($cocok[1])));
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
