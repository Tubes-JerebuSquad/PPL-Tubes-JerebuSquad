<?php

namespace Tests\Feature\Petugas;

use App\Enums\KelasKeyakinan;
use App\Models\HasilInspeksi;
use App\Models\Laporan;
use App\Models\Pengguna;
use App\Models\Peran;
use App\Models\TugasInspeksi;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class TugasInspeksiTest extends TestCase
{
    use RefreshDatabase;

    private ?Pengguna $pelapor = null;

    public function test_daftar_surat_tugas_memakai_pagination_sepuluh_dengan_urutan_stabil(): void
    {
        $petugas = $this->pengguna('Petugas Lapangan');
        $petugasLain = $this->pengguna('Petugas Lapangan');

        $tugas = [];
        for ($i = 1; $i <= 15; $i++) {
            $tugas[$i] = $this->tugas($petugas, $this->laporan(sprintf('LAP-TUGAS-HAL-%02d', $i)), [
                'ditugaskan_pada' => now()->subMinutes(60 - $i),
            ]);
        }

        $this->tugas($petugasLain, $this->laporan('LAP-TUGAS-LAIN'), [
            'ditugaskan_pada' => now()->addHour(),
        ]);

        $halaman1 = $this->actingAs($petugas)->get(route('petugas.tugas.index'));

        $halaman1->assertOk()
            ->assertViewIs('petugas.tugas.index')
            ->assertSee('Menampilkan 1–10 dari 15 surat tugas')
            ->assertSee('LAP-TUGAS-HAL-15')
            ->assertSee('LAP-TUGAS-HAL-06')
            ->assertDontSee('LAP-TUGAS-HAL-05')
            ->assertDontSee('LAP-TUGAS-LAIN')
            ->assertSee('Sebelumnya')
            ->assertSee('Berikutnya')
            ->assertSee('Navigasi halaman')
            ->assertSee('rel="next"', false)
            ->assertDontSee('rel="prev"', false)
            ->assertSee('Lihat');

        $paginator1 = $halaman1->viewData('tugas');
        $this->assertSame(10, $paginator1->perPage());
        $this->assertSame(15, $paginator1->total());
        $this->assertSame(
            array_map(fn ($i) => $tugas[$i]->tugas_inspeksi_id, range(15, 6)),
            $paginator1->getCollection()->pluck('tugas_inspeksi_id')->all(),
        );
        $halaman1->assertSee(
            route('petugas.tugas.show', $tugas[15]->tugas_inspeksi_id),
            false,
        );

        $halaman2 = $this->actingAs($petugas)->get(route('petugas.tugas.index').'?page=2');

        $halaman2->assertOk()
            ->assertSee('Menampilkan 11–15 dari 15 surat tugas')
            ->assertSee('LAP-TUGAS-HAL-05')
            ->assertSee('LAP-TUGAS-HAL-01')
            ->assertDontSee('LAP-TUGAS-HAL-15')
            ->assertSee('rel="prev"', false)
            ->assertDontSee('rel="next"', false)
            ->assertSee('aria-disabled="true"', false);

        $paginator2 = $halaman2->viewData('tugas');
        $this->assertSame(
            array_map(fn ($i) => $tugas[$i]->tugas_inspeksi_id, range(5, 1)),
            $paginator2->getCollection()->pluck('tugas_inspeksi_id')->all(),
        );
        $this->assertSame(
            [],
            array_intersect(
                $paginator1->getCollection()->pluck('tugas_inspeksi_id')->all(),
                $paginator2->getCollection()->pluck('tugas_inspeksi_id')->all(),
            ),
        );
    }

    public function test_urutan_daftar_surat_tugas_stabil_saat_waktu_penugasan_sama(): void
    {
        $petugas = $this->pengguna('Petugas Lapangan');
        $waktuSama = now()->subMinutes(10);

        $tugas = [];
        for ($i = 1; $i <= 12; $i++) {
            $tugas[$i] = $this->tugas($petugas, $this->laporan(sprintf('LAP-TUGAS-SERI-%02d', $i)), [
                'ditugaskan_pada' => $waktuSama,
            ]);
        }

        $halaman1 = $this->actingAs($petugas)->get(route('petugas.tugas.index'));
        $halaman1->assertOk();

        $this->assertSame(
            array_map(fn ($i) => $tugas[$i]->tugas_inspeksi_id, range(12, 3)),
            $halaman1->viewData('tugas')->getCollection()->pluck('tugas_inspeksi_id')->all(),
        );

        $halaman2 = $this->actingAs($petugas)->get(route('petugas.tugas.index').'?page=2');
        $halaman2->assertOk();

        $this->assertSame(
            array_map(fn ($i) => $tugas[$i]->tugas_inspeksi_id, [2, 1]),
            $halaman2->viewData('tugas')->getCollection()->pluck('tugas_inspeksi_id')->all(),
        );
    }

    public function test_daftar_surat_tugas_kosong_tanpa_pagination(): void
    {
        $petugas = $this->pengguna('Petugas Lapangan');

        $respons = $this->actingAs($petugas)->get(route('petugas.tugas.index'));

        $respons->assertOk()
            ->assertSee('Belum ada surat tugas yang ditugaskan kepada Anda.')
            ->assertDontSee('Menampilkan')
            ->assertDontSee('Navigasi halaman')
            ->assertDontSee('Sebelumnya');
    }

    public function test_daftar_surat_tugas_menampilkan_kolom_status_tugas_dan_status_hasil(): void
    {
        $petugas = $this->pengguna('Petugas Lapangan');

        $tanpaHasil = $this->tugas($petugas, $this->laporan('LAP-TUGAS-STATUS-KOSONG'), [
            'status_tugas' => TugasInspeksi::STATUS_ASSIGNED,
            'ditugaskan_pada' => now()->subMinutes(6),
        ]);

        $draf = $this->tugas($petugas, $this->laporan('LAP-TUGAS-STATUS-DRAF'), [
            'status_tugas' => TugasInspeksi::STATUS_IN_PROGRESS,
            'ditugaskan_pada' => now()->subMinutes(5),
        ]);
        $this->hasil($draf, 1, HasilInspeksi::STATUS_DRAFT);

        $dikirim = $this->tugas($petugas, $this->laporan('LAP-TUGAS-STATUS-KIRIM'), [
            'status_tugas' => 'COMPLETED',
            'ditugaskan_pada' => now()->subMinutes(4),
        ]);
        $this->hasil($dikirim, 1, HasilInspeksi::STATUS_SUBMITTED);

        $dibatalkan = $this->tugas($petugas, $this->laporan('LAP-TUGAS-STATUS-BATAL'), [
            'status_tugas' => 'CANCELLED',
            'ditugaskan_pada' => now()->subMinutes(3),
        ]);

        $drafTerbaru = $this->tugas($petugas, $this->laporan('LAP-TUGAS-STATUS-DRAF-BARU'), [
            'status_tugas' => TugasInspeksi::STATUS_ASSIGNED,
            'ditugaskan_pada' => now()->subMinutes(2),
        ]);
        $this->hasil($drafTerbaru, 1, HasilInspeksi::STATUS_SUBMITTED);
        $this->hasil($drafTerbaru, 2, HasilInspeksi::STATUS_DRAFT);

        $dikirimTerbaru = $this->tugas($petugas, $this->laporan('LAP-TUGAS-STATUS-KIRIM-BARU'), [
            'status_tugas' => TugasInspeksi::STATUS_IN_PROGRESS,
            'ditugaskan_pada' => now()->subMinute(),
        ]);
        $this->hasil($dikirimTerbaru, 1, HasilInspeksi::STATUS_DRAFT);
        $this->hasil($dikirimTerbaru, 2, HasilInspeksi::STATUS_SUBMITTED);

        $respons = $this->actingAs($petugas)->get(route('petugas.tugas.index'));

        $respons->assertOk()
            ->assertViewIs('petugas.tugas.index')
            ->assertSee('Status Tugas')
            ->assertSee('Status Hasil')
            ->assertDontSee('>Status<', false);

        $html = (string) $respons->getContent();

        $this->assertSame(1, preg_match('/<thead\b[^>]*>(.*?)<\/thead>/s', $html, $thead));
        preg_match_all('/<th\b[^>]*>(.*?)<\/th>/s', $thead[1], $kolom);
        $this->assertSame(
            ['Tugas', 'Laporan', 'Wilayah', 'Prioritas', 'Tenggat', 'Status Tugas', 'Status Hasil', ''],
            array_map(fn (string $isi) => trim(strip_tags($isi)), $kolom[1]),
        );

        $this->assertBarisStatusTugas(
            html: $html,
            tugasId: $tanpaHasil->tugas_inspeksi_id,
            labelStatusTugas: 'Ditugaskan',
            kelasStatusTugas: 'bg-info-soft text-info-ink',
            labelStatusHasil: 'Belum Diisi',
            kelasStatusHasil: 'bg-rimba-50 text-ink-500 ring-1 ring-line',
        );

        $this->assertBarisStatusTugas(
            html: $html,
            tugasId: $draf->tugas_inspeksi_id,
            labelStatusTugas: 'Sedang Berjalan',
            kelasStatusTugas: 'bg-amber-soft text-amber-ink',
            labelStatusHasil: 'Draf',
            kelasStatusHasil: 'bg-amber-soft text-amber-ink',
        );

        $this->assertBarisStatusTugas(
            html: $html,
            tugasId: $dikirim->tugas_inspeksi_id,
            labelStatusTugas: 'Selesai',
            kelasStatusTugas: 'bg-rimba-100 text-rimba-700',
            labelStatusHasil: 'Sudah Dikirim',
            kelasStatusHasil: 'bg-rimba-100 text-rimba-700',
        );

        $this->assertBarisStatusTugas(
            html: $html,
            tugasId: $dibatalkan->tugas_inspeksi_id,
            labelStatusTugas: 'Dibatalkan',
            kelasStatusTugas: 'bg-danger-soft text-danger-ink',
            labelStatusHasil: 'Belum Diisi',
            kelasStatusHasil: 'bg-rimba-50 text-ink-500 ring-1 ring-line',
        );

        $this->assertBarisStatusTugas(
            html: $html,
            tugasId: $drafTerbaru->tugas_inspeksi_id,
            labelStatusTugas: 'Ditugaskan',
            kelasStatusTugas: 'bg-info-soft text-info-ink',
            labelStatusHasil: 'Draf',
            kelasStatusHasil: 'bg-amber-soft text-amber-ink',
            labelTerlarang: ['Sudah Dikirim'],
        );

        $this->assertBarisStatusTugas(
            html: $html,
            tugasId: $dikirimTerbaru->tugas_inspeksi_id,
            labelStatusTugas: 'Sedang Berjalan',
            kelasStatusTugas: 'bg-amber-soft text-amber-ink',
            labelStatusHasil: 'Sudah Dikirim',
            kelasStatusHasil: 'bg-rimba-100 text-rimba-700',
        );
    }

    public function test_daftar_surat_tugas_memuat_hasil_terbaru_dalam_satu_query(): void
    {
        $petugas = $this->pengguna('Petugas Lapangan');

        for ($i = 1; $i <= 5; $i++) {
            $tugas = $this->tugas($petugas, $this->laporan(sprintf('LAP-TUGAS-EAGER-%02d', $i)));
            if ($i % 2 === 0) {
                $this->hasil($tugas, 1, HasilInspeksi::STATUS_DRAFT);
                $this->hasil($tugas, 2, HasilInspeksi::STATUS_SUBMITTED);
            }
        }

        DB::flushQueryLog();
        DB::enableQueryLog();

        $this->actingAs($petugas)->get(route('petugas.tugas.index'))->assertOk();

        $queries = collect(DB::getQueryLog())->pluck('query');
        DB::disableQueryLog();

        $this->assertSame(
            1,
            $queries->filter(fn ($sql) => str_contains($sql, 'from "hasil_inspeksi"'))->count(),
        );
    }

    public function test_detail_penugasan_tanpa_hasil_menampilkan_status_belum_ada_hasil(): void
    {
        $petugas = $this->pengguna('Petugas Lapangan');
        $tugas = $this->tugas($petugas, $this->laporan('LAP-TUGAS-KOSONG'));

        $respons = $this->actingAs($petugas)
            ->get(route('petugas.tugas.show', $tugas->tugas_inspeksi_id));

        $respons->assertOk()
            ->assertViewIs('petugas.tugas.show')
            ->assertSee('Hasil Inspeksi Terbaru')
            ->assertSee('Belum ada hasil')
            ->assertDontSee('Lihat Hasil Inspeksi')
            ->assertDontSee(route('inspeksi.tugas.show', $tugas->tugas_inspeksi_id), false)
            ->assertDontSee(route('inspeksi.tugas.form', $tugas), false)
            ->assertDontSee('Isi Hasil')
            ->assertDontSee('Lanjutkan Draf');
    }

    public function test_detail_penugasan_dengan_draf_menampilkan_tautan_lihat_hasil(): void
    {
        $petugas = $this->pengguna('Petugas Lapangan');
        $tugas = $this->tugas($petugas, $this->laporan('LAP-TUGAS-DRAF'));
        $this->hasil($tugas, 1, HasilInspeksi::STATUS_DRAFT);

        $respons = $this->actingAs($petugas)
            ->get(route('petugas.tugas.show', $tugas->tugas_inspeksi_id));

        $respons->assertOk()
            ->assertSee('Draf')
            ->assertSee('Versi 1')
            ->assertSee('Lihat Hasil Inspeksi')
            ->assertSee(route('inspeksi.tugas.show', $tugas->tugas_inspeksi_id), false)
            ->assertDontSee('Isi Hasil')
            ->assertDontSee('Lanjutkan Draf')
            ->assertDontSee(route('inspeksi.tugas.form', $tugas), false);
    }

    public function test_detail_penugasan_dengan_hasil_submitted_menyediakan_akses_baca_lengkap(): void
    {
        $petugas = $this->pengguna('Petugas Lapangan');
        $tugas = $this->tugas($petugas, $this->laporan('LAP-TUGAS-SUBMITTED'));
        $this->hasil($tugas, 1, HasilInspeksi::STATUS_SUBMITTED, [
            'temuan' => 'Temuan final lapangan.',
            'interpretasi' => 'Interpretasi final lapangan.',
            'rekomendasi' => 'Rekomendasi final lapangan.',
            'kelas_keyakinan' => KelasKeyakinan::CONFIRMED->value,
        ]);

        $detail = $this->actingAs($petugas)
            ->get(route('petugas.tugas.show', $tugas->tugas_inspeksi_id));

        $detail->assertOk()
            ->assertSee('Sudah Dikirim')
            ->assertSee('Lihat Hasil Inspeksi')
            ->assertSee(route('inspeksi.tugas.show', $tugas->tugas_inspeksi_id), false)
            ->assertDontSee('Isi Hasil')
            ->assertDontSee('Lanjutkan Draf');

        $hasil = $this->actingAs($petugas)->get(route('inspeksi.tugas.show', $tugas));

        $hasil->assertOk()
            ->assertViewIs('inspeksi.tugas.show')
            ->assertSee('Temuan final lapangan.')
            ->assertSee('Interpretasi final lapangan.')
            ->assertSee('Rekomendasi final lapangan.')
            ->assertSee('Terkonfirmasi')
            ->assertSee('Sudah Dikirim')
            ->assertSee('Versi 1')
            ->assertSee('Kembali ke Daftar Tugas')
            ->assertSee('href="'.route('petugas.tugas.index').'"', false)
            ->assertDontSee('href="'.route('inspeksi.tugas.index').'"', false)
            ->assertDontSee(route('inspeksi.tugas.draf', $tugas), false)
            ->assertDontSee(route('inspeksi.tugas.foto', $tugas), false)
            ->assertDontSee(route('inspeksi.tugas.kirim', $tugas), false);
    }

    public function test_detail_penugasan_menampilkan_versi_hasil_terbaru(): void
    {
        $petugas = $this->pengguna('Petugas Lapangan');

        $tugasDrafTerbaru = $this->tugas($petugas, $this->laporan('LAP-TUGAS-VERSI-DRAF'));
        $this->hasil($tugasDrafTerbaru, 1, HasilInspeksi::STATUS_SUBMITTED);
        $this->hasil($tugasDrafTerbaru, 2, HasilInspeksi::STATUS_DRAFT);

        $this->actingAs($petugas)
            ->get(route('petugas.tugas.show', $tugasDrafTerbaru->tugas_inspeksi_id))
            ->assertOk()
            ->assertSee('Draf')
            ->assertSee('Versi 2')
            ->assertDontSee('Sudah Dikirim');

        $tugasTerkirimTerbaru = $this->tugas($petugas, $this->laporan('LAP-TUGAS-VERSI-SUBMIT'));
        $this->hasil($tugasTerkirimTerbaru, 1, HasilInspeksi::STATUS_DRAFT);
        $this->hasil($tugasTerkirimTerbaru, 2, HasilInspeksi::STATUS_SUBMITTED);

        $this->actingAs($petugas)
            ->get(route('petugas.tugas.show', $tugasTerkirimTerbaru->tugas_inspeksi_id))
            ->assertOk()
            ->assertSee('Sudah Dikirim')
            ->assertSee('Versi 2')
            ->assertDontSee('Draf');
    }

    public function test_detail_penugasan_mengambil_hasil_terbaru_dalam_satu_query(): void
    {
        $petugas = $this->pengguna('Petugas Lapangan');
        $tugas = $this->tugas($petugas, $this->laporan('LAP-TUGAS-QUERY'));
        $this->hasil($tugas, 1, HasilInspeksi::STATUS_DRAFT);
        $this->hasil($tugas, 2, HasilInspeksi::STATUS_SUBMITTED);

        DB::flushQueryLog();
        DB::enableQueryLog();

        $this->actingAs($petugas)
            ->get(route('petugas.tugas.show', $tugas->tugas_inspeksi_id))
            ->assertOk();

        $queries = collect(DB::getQueryLog())->pluck('query');
        DB::disableQueryLog();

        $this->assertLessThanOrEqual(
            1,
            $queries->filter(fn ($sql) => str_contains($sql, 'from "hasil_inspeksi"'))->count(),
        );
        $this->assertLessThanOrEqual(
            1,
            $queries->filter(fn ($sql) => str_contains($sql, 'from "tugas_inspeksi"'))->count(),
        );
    }

    public function test_daftar_dan_detail_penugasan_hanya_untuk_petugas_pemilik(): void
    {
        $petugasA = $this->pengguna('Petugas Lapangan');
        $petugasB = $this->pengguna('Petugas Lapangan');
        $tugasA = $this->tugas($petugasA, $this->laporan('LAP-TUGAS-MILIK-A'));
        $this->tugas($petugasB, $this->laporan('LAP-TUGAS-MILIK-B'));

        $this->get(route('petugas.tugas.index'))->assertRedirect(route('login'));

        $this->actingAs($petugasA)->get(route('petugas.tugas.index'))
            ->assertOk()
            ->assertSee('LAP-TUGAS-MILIK-A')
            ->assertDontSee('LAP-TUGAS-MILIK-B');

        $this->actingAs($petugasB)
            ->get(route('petugas.tugas.show', $tugasA->tugas_inspeksi_id))
            ->assertForbidden();

        $this->actingAs($this->pengguna('Pengawas'))
            ->get(route('petugas.tugas.index'))
            ->assertForbidden();
        $this->actingAs($this->pengguna('Admin'))
            ->get(route('petugas.tugas.index'))
            ->assertForbidden();
        $this->actingAs($this->pengguna('Masyarakat'))
            ->get(route('petugas.tugas.index'))
            ->assertForbidden();
    }

    public function test_alur_navigasi_petugas_dari_dashboard_ke_hasil_submitted(): void
    {
        $petugas = $this->pengguna('Petugas Lapangan');
        $tugas = $this->tugas($petugas, $this->laporan('LAP-TUGAS-ALUR'));
        $this->hasil($tugas, 1, HasilInspeksi::STATUS_SUBMITTED, [
            'temuan' => 'Temuan alur navigasi petugas.',
        ]);

        $dashboard = $this->actingAs($petugas)->get(route('petugas.dashboard'));
        $dashboard->assertOk();
        $this->assertStringContainsString(
            'href="'.route('petugas.tugas.index').'"',
            (string) $dashboard->getContent(),
        );

        $daftar = $this->actingAs($petugas)->get(route('petugas.tugas.index'));
        $daftar->assertOk()
            ->assertSee(route('petugas.tugas.show', $tugas->tugas_inspeksi_id), false);

        $detail = $this->actingAs($petugas)
            ->get(route('petugas.tugas.show', $tugas->tugas_inspeksi_id));
        $detail->assertOk()
            ->assertSee('Lihat Hasil Inspeksi')
            ->assertSee(route('inspeksi.tugas.show', $tugas->tugas_inspeksi_id), false);

        $this->actingAs($petugas)->get(route('inspeksi.tugas.show', $tugas))
            ->assertOk()
            ->assertSee('Temuan alur navigasi petugas.');
    }

    public function test_mulai_tugas_bukan_prasyarat_pengisian_hasil(): void
    {
        $petugas = $this->pengguna('Petugas Lapangan');
        $tugas = $this->tugas($petugas, $this->laporan('LAP-TUGAS-ASSIGNED'), [
            'status_tugas' => TugasInspeksi::STATUS_ASSIGNED,
        ]);

        $this->actingAs($petugas)->get(route('inspeksi.tugas.isi'))
            ->assertOk()
            ->assertSee('LAP-TUGAS-ASSIGNED')
            ->assertSee(route('inspeksi.tugas.form', $tugas), false);

        $this->actingAs($petugas)->get(route('inspeksi.tugas.form', $tugas))
            ->assertOk()
            ->assertSee('Buat Draf Hasil Inspeksi');

        $this->actingAs($petugas)
            ->post(route('inspeksi.tugas.draf', $tugas), [
                'temuan' => 'Draf disimpan tanpa menekan Mulai Tugas.',
                'interpretasi' => 'Indikasi kuat aktivitas pembukaan lahan.',
                'kelas_keyakinan' => KelasKeyakinan::CONFIRMED->value,
                'rekomendasi' => 'Lakukan patroli lanjutan.',
                'diinspeksi_pada' => now()->subHour()->toDateTimeString(),
                'latitude' => -0.7893,
                'longitude' => 113.9213,
            ])
            ->assertRedirect(route('inspeksi.tugas.form', $tugas));

        $this->assertDatabaseHas('hasil_inspeksi', [
            'tugas_inspeksi_id' => $tugas->tugas_inspeksi_id,
            'nomor_versi' => 1,
            'status_hasil' => HasilInspeksi::STATUS_DRAFT,
        ]);
        $this->assertDatabaseHas('tugas_inspeksi', [
            'tugas_inspeksi_id' => $tugas->tugas_inspeksi_id,
            'status_tugas' => TugasInspeksi::STATUS_ASSIGNED,
        ]);
    }

    /**
     * @param  array<int, string>  $labelTerlarang
     */
    private function assertBarisStatusTugas(
        string $html,
        int $tugasId,
        string $labelStatusTugas,
        string $kelasStatusTugas,
        string $labelStatusHasil,
        string $kelasStatusHasil,
        array $labelTerlarang = [],
    ): void {
        $pola = '/<tr\b[^>]*>(?:(?!<\/tr>).)*#'.preg_quote((string) $tugasId, '/').'<\/td>(?:(?!<\/tr>).)*<\/tr>/s';

        $this->assertSame(1, preg_match($pola, $html, $cocok), "Baris tugas #{$tugasId} tidak ditemukan.");
        $baris = $cocok[0];

        $posisiStatusTugas = $this->posisiBadge($baris, $labelStatusTugas, $kelasStatusTugas);
        $posisiStatusHasil = $this->posisiBadge($baris, $labelStatusHasil, $kelasStatusHasil);

        $this->assertLessThan(
            $posisiStatusHasil,
            $posisiStatusTugas,
            "Status Tugas harus tampil sebelum Status Hasil pada baris tugas #{$tugasId}.",
        );

        $this->assertStringContainsString(
            'href="'.route('petugas.tugas.show', $tugasId).'"',
            $baris,
        );
        $this->assertStringContainsString('>Lihat</a>', $baris);

        foreach ($labelTerlarang as $terlarang) {
            $this->assertStringNotContainsString($terlarang, $baris);
        }
    }

    private function posisiBadge(string $baris, string $label, string $kelas): int
    {
        $pola = '/<span[^>]*class="[^"]*'.preg_quote($kelas, '/').'[^"]*"[^>]*>\s*'.preg_quote($label, '/').'\s*<\/span>/';

        $this->assertSame(
            1,
            preg_match($pola, $baris, $cocok, PREG_OFFSET_CAPTURE),
            "Badge {$label} dengan kelas {$kelas} tidak ditemukan.",
        );

        return $cocok[0][1];
    }

    private function pengguna(string $namaPeran, bool $aktif = true): Pengguna
    {
        $peran = Peran::query()->firstOrCreate(
            ['nama_peran' => $namaPeran],
            ['deskripsi' => 'Peran '.$namaPeran.' untuk pengujian tugas inspeksi.'],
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
    private function tugas(Pengguna $petugas, Laporan $laporan, array $atribut = []): TugasInspeksi
    {
        return TugasInspeksi::factory()->untukPetugas($petugas)->create(array_merge([
            'laporan_id' => $laporan->laporan_id,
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
}
