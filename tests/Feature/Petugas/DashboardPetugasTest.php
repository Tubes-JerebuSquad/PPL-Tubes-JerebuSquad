<?php

namespace Tests\Feature\Petugas;

use App\Models\HasilInspeksi;
use App\Models\Laporan;
use App\Models\Pengguna;
use App\Models\Peran;
use App\Models\TugasInspeksi;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class DashboardPetugasTest extends TestCase
{
    use RefreshDatabase;

    private ?Laporan $laporanUji = null;

    public function test_menu_kerja_lapangan_mengarah_ke_route_yang_tersedia(): void
    {
        $petugas = $this->petugas();

        $respons = $this->actingAs($petugas)->get(route('petugas.dashboard'));

        $respons->assertOk()
            ->assertSee('Menu Kerja Lapangan')
            ->assertSee('Periksa lokasi, instruksi, dan tenggat inspeksi yang diberikan.')
            ->assertSee('Catat temuan, tentukan klasifikasi kepastian, dan unggah foto bukti.')
            ->assertSee('Lihat persebaran titik panas dan kawasan konservasi.')
            ->assertDontSee('Daftar Surat Tugas')
            ->assertDontSee('Input Hasil Inspeksi')
            ->assertDontSee('Lihat rincian lokasi sasaran, batas waktu, dan instruksi inspeksi')
            ->assertDontSee('Pilih tugas terlebih dahulu untuk mengunggah foto bukti lapangan, catatan vegetasi, dan kondisi fisik')
            ->assertDontSee('Buka peta interaktif untuk melihat sebaran titik panas dan kawasan konservasi')
            ->assertDontSee('Peta Penunjuk Arah')
            ->assertDontSee('href="#"', false);

        $html = (string) $respons->getContent();

        $this->assertKartuMengarahKe($html, 'Lihat Surat Tugas', route('petugas.tugas.index'));
        $this->assertKartuMengarahKe($html, 'Isi Hasil Inspeksi', route('inspeksi.tugas.isi'));
        $this->assertKartuMengarahKe($html, 'Lihat Peta Interaktif', route('peta.index'));

        $this->assertSame(3, substr_count($html, 'cursor-pointer items-start gap-3 rounded-xl border border-line p-3 transition hover:border-rimba-500 hover:bg-rimba-50 focus:outline-none focus:ring-2 focus:ring-rimba-600/30'));
        $this->assertSame(3, substr_count($html, 'd="M9 5l7 7-7 7"'), 'Setiap menu harus memiliki ikon chevron-right.');
    }

    public function test_tenggat_ditampilkan_dalam_format_indonesia_dan_wib(): void
    {
        $petugas = $this->petugas();
        $this->buatTugas($petugas, [
            'tenggat_waktu' => '2026-12-20 01:26:37',
        ]);

        $respons = $this->actingAs($petugas)->get(route('petugas.dashboard'));

        $respons->assertOk()
            ->assertSee('20 Desember 2026')
            ->assertSee('08.26 WIB')
            ->assertDontSee('2026-12-20 01:26:37')
            ->assertDontSee('01:26:37');
    }

    public function test_tenggat_null_ditampilkan_sebagai_tanda_strip(): void
    {
        $petugas = $this->petugas();
        $this->buatTugas($petugas, [
            'tenggat_waktu' => null,
        ]);

        $respons = $this->actingAs($petugas)->get(route('petugas.dashboard'));

        $respons->assertOk()
            ->assertSee('—')
            ->assertDontSee('WIB');
    }

    public function test_peran_selain_petugas_lapangan_dan_tamu_tidak_dapat_mengakses_dashboard_petugas(): void
    {
        $this->get(route('petugas.dashboard'))->assertRedirect(route('login'));

        $this->actingAs(Pengguna::factory()->admin()->create())
            ->get(route('petugas.dashboard'))
            ->assertForbidden();

        $this->actingAs(Pengguna::factory()->pengawas()->create())
            ->get(route('petugas.dashboard'))
            ->assertForbidden();

        $this->actingAs(Pengguna::factory()->masyarakat()->create())
            ->get(route('petugas.dashboard'))
            ->assertForbidden();
    }

    public function test_kpi_kosong_saat_petugas_belum_memiliki_surat_tugas(): void
    {
        $petugas = $this->petugas();

        $respons = $this->actingAs($petugas)->get(route('petugas.dashboard'));

        $respons->assertOk()
            ->assertViewHas('totalSuratTugas', 0)
            ->assertViewHas('perluDiisi', 0)
            ->assertViewHas('hasilSudahDikirim', 0)
            ->assertViewHas('drafTersimpan', 0)
            ->assertSee('Total Surat Tugas')
            ->assertSee('Seluruh tugas yang pernah ditugaskan')
            ->assertSee('Perlu Diisi')
            ->assertSee('Belum diisi atau masih berupa draf')
            ->assertSee('Hasil Sudah Dikirim')
            ->assertSee('Hasil inspeksi yang telah dikirim')
            ->assertSee('Draf Tersimpan')
            ->assertSee('Hasil inspeksi yang belum dikirim')
            ->assertDontSee('Tugas Aktif')
            ->assertDontSee('Inspeksi Selesai')
            ->assertDontSee('Kawasan Terdaftar');
    }

    public function test_kpi_menghitung_tugas_tanpa_hasil_sebagai_perlu_diisi(): void
    {
        $petugas = $this->petugas();
        $this->buatTugas($petugas);

        $this->actingAs($petugas)
            ->get(route('petugas.dashboard'))
            ->assertOk()
            ->assertViewHas('totalSuratTugas', 1)
            ->assertViewHas('perluDiisi', 1)
            ->assertViewHas('hasilSudahDikirim', 0)
            ->assertViewHas('drafTersimpan', 0);
    }

    public function test_kpi_menghitung_hasil_draf_sebagai_perlu_diisi_dan_draf_tersimpan(): void
    {
        $petugas = $this->petugas();
        $tugas = $this->buatTugas($petugas);
        $this->buatHasil($tugas, HasilInspeksi::STATUS_DRAFT);

        $this->actingAs($petugas)
            ->get(route('petugas.dashboard'))
            ->assertOk()
            ->assertViewHas('totalSuratTugas', 1)
            ->assertViewHas('perluDiisi', 1)
            ->assertViewHas('hasilSudahDikirim', 0)
            ->assertViewHas('drafTersimpan', 1);
    }

    public function test_kpi_menghitung_hasil_submitted_sebagai_sudah_dikirim(): void
    {
        $petugas = $this->petugas();
        $tugas = $this->buatTugas($petugas, [
            'status_tugas' => TugasInspeksi::STATUS_ASSIGNED,
        ]);
        $this->buatHasil($tugas, HasilInspeksi::STATUS_SUBMITTED);

        $this->actingAs($petugas)
            ->get(route('petugas.dashboard'))
            ->assertOk()
            ->assertViewHas('totalSuratTugas', 1)
            ->assertViewHas('perluDiisi', 0)
            ->assertViewHas('hasilSudahDikirim', 1)
            ->assertViewHas('drafTersimpan', 0);

        // Status penugasan tidak diubah oleh perhitungan dashboard.
        $this->assertDatabaseHas('tugas_inspeksi', [
            'tugas_inspeksi_id' => $tugas->tugas_inspeksi_id,
            'status_tugas' => TugasInspeksi::STATUS_ASSIGNED,
        ]);

        // Tugas dengan hasil terbaru SUBMITTED tidak muncul di Input Hasil.
        $responsIsi = $this->actingAs($petugas)->get(route('inspeksi.tugas.isi'));
        $responsIsi->assertOk();
        $this->assertFalse(
            $responsIsi->viewData('daftar')->contains('tugas_inspeksi_id', $tugas->tugas_inspeksi_id),
        );
    }

    public function test_kpi_sesuai_untuk_kombinasi_tugas_dan_tidak_menghitung_ganda(): void
    {
        $petugas = $this->petugas();

        $this->buatHasil(
            $this->buatTugas($petugas),
            HasilInspeksi::STATUS_SUBMITTED,
        );
        $this->buatHasil(
            $this->buatTugas($petugas),
            HasilInspeksi::STATUS_SUBMITTED,
        );
        $this->buatHasil(
            $this->buatTugas($petugas),
            HasilInspeksi::STATUS_DRAFT,
        );
        $this->buatTugas($petugas);

        $this->actingAs($petugas)
            ->get(route('petugas.dashboard'))
            ->assertOk()
            ->assertViewHas('totalSuratTugas', 4)
            ->assertViewHas('perluDiisi', 2)
            ->assertViewHas('hasilSudahDikirim', 2)
            ->assertViewHas('drafTersimpan', 1);
    }

    public function test_kpi_menggunakan_versi_hasil_terbaru_per_tugas(): void
    {
        $petugas = $this->petugas();

        // Versi 1 SUBMITTED, versi 2 DRAFT: dianggap masih DRAFT.
        $tugasDirevisi = $this->buatTugas($petugas);
        $this->buatHasil($tugasDirevisi, HasilInspeksi::STATUS_SUBMITTED, 1);
        $this->buatHasil($tugasDirevisi, HasilInspeksi::STATUS_DRAFT, 2);

        // Versi 1 DRAFT, versi 2 SUBMITTED: dianggap sudah dikirim.
        $tugasTerkirim = $this->buatTugas($petugas);
        $this->buatHasil($tugasTerkirim, HasilInspeksi::STATUS_DRAFT, 1);
        $this->buatHasil($tugasTerkirim, HasilInspeksi::STATUS_SUBMITTED, 2);

        // Dua versi DRAFT tetap dihitung satu kali sebagai draf.
        $tugasDraf = $this->buatTugas($petugas);
        $this->buatHasil($tugasDraf, HasilInspeksi::STATUS_DRAFT, 1);
        $this->buatHasil($tugasDraf, HasilInspeksi::STATUS_DRAFT, 2);

        $this->actingAs($petugas)
            ->get(route('petugas.dashboard'))
            ->assertOk()
            ->assertViewHas('totalSuratTugas', 3)
            ->assertViewHas('perluDiisi', 2)
            ->assertViewHas('hasilSudahDikirim', 1)
            ->assertViewHas('drafTersimpan', 2);
    }

    public function test_kpi_dan_tabel_tidak_menghitung_data_petugas_lain(): void
    {
        $petugas = $this->petugas();
        $petugasLain = $this->petugas();

        $tugasLain = $this->buatTugas($petugasLain, [
            'instruksi' => 'Tugas rahasia petugas lain',
        ]);
        $this->buatHasil($tugasLain, HasilInspeksi::STATUS_SUBMITTED);
        $tugasLainDraf = $this->buatTugas($petugasLain);
        $this->buatHasil($tugasLainDraf, HasilInspeksi::STATUS_DRAFT);

        $tugasSaya = $this->buatTugas($petugas);
        $this->buatHasil($tugasSaya, HasilInspeksi::STATUS_DRAFT);

        $this->actingAs($petugas)
            ->get(route('petugas.dashboard'))
            ->assertOk()
            ->assertViewHas('totalSuratTugas', 1)
            ->assertViewHas('perluDiisi', 1)
            ->assertViewHas('hasilSudahDikirim', 0)
            ->assertViewHas('drafTersimpan', 1)
            ->assertSee('#'.$tugasSaya->tugas_inspeksi_id)
            ->assertDontSee('Tugas rahasia petugas lain')
            ->assertDontSee('#'.$tugasLain->tugas_inspeksi_id.'</td>', false)
            ->assertDontSee('#'.$tugasLainDraf->tugas_inspeksi_id.'</td>', false);
    }

    public function test_tabel_menampilkan_label_dan_badge_status_hasil_terbaru(): void
    {
        $petugas = $this->petugas();

        $tugasBelumDiisi = $this->buatTugas($petugas, [
            'status_tugas' => TugasInspeksi::STATUS_ASSIGNED,
        ]);

        $tugasDraf = $this->buatTugas($petugas, [
            'status_tugas' => TugasInspeksi::STATUS_IN_PROGRESS,
        ]);
        $this->buatHasil($tugasDraf, HasilInspeksi::STATUS_DRAFT);

        $tugasDikirim = $this->buatTugas($petugas, [
            'status_tugas' => TugasInspeksi::STATUS_ASSIGNED,
        ]);
        $this->buatHasil($tugasDikirim, HasilInspeksi::STATUS_SUBMITTED);

        $respons = $this->actingAs($petugas)->get(route('petugas.dashboard'));

        $respons->assertOk()
            ->assertSee('Tugas yang Perlu Dikerjakan')
            ->assertDontSee('Daftar Tugas Inspeksi Anda')
            ->assertSee('Menampilkan 2 dari 2 tugas')
            ->assertSee('Status Hasil')
            ->assertDontSee('>Status<', false)
            ->assertDontSee('#'.$tugasDikirim->tugas_inspeksi_id.'</td>', false);

        $html = (string) $respons->getContent();

        $this->assertBarisTugasMemilikiStatus(
            html: $html,
            tugasId: $tugasBelumDiisi->tugas_inspeksi_id,
            label: 'Belum Diisi',
            kelas: ['bg-rimba-50', 'text-ink-500', 'ring-1', 'ring-line'],
            labelTerlarang: ['Draf', 'Sudah Dikirim', 'ASSIGNED', 'IN_PROGRESS'],
        );

        $this->assertBarisTugasMemilikiStatus(
            html: $html,
            tugasId: $tugasDraf->tugas_inspeksi_id,
            label: 'Draf',
            kelas: ['bg-amber-soft', 'text-amber-ink'],
            labelTerlarang: ['Belum Diisi', 'Sudah Dikirim', 'ASSIGNED', 'IN_PROGRESS'],
        );
    }

    public function test_kartu_kpi_menampilkan_angka_besar_di_tengah(): void
    {
        $petugas = $this->petugas();
        $this->buatHasil($this->buatTugas($petugas), HasilInspeksi::STATUS_DRAFT);

        $respons = $this->actingAs($petugas)->get(route('petugas.dashboard'));
        $respons->assertOk();

        $html = (string) $respons->getContent();

        $this->assertSame(
            4,
            substr_count($html, 'flex h-full flex-col rounded-2xl border border-line bg-white p-5 shadow-sm'),
            'Keempat kartu KPI harus memiliki struktur tinggi dan susunan yang seragam.',
        );

        $kartuKpi = [
            'Total Surat Tugas' => [
                'judul' => ['text-ink-400'],
                'angka' => ['text-ink-900'],
                'indikator' => [],
            ],
            'Perlu Diisi' => [
                'judul' => ['text-danger-ink'],
                'angka' => ['text-danger-ink'],
                'indikator' => ['bg-danger-ink'],
            ],
            'Hasil Sudah Dikirim' => [
                'judul' => ['text-emerald-700'],
                'angka' => ['text-emerald-700'],
                'indikator' => ['bg-emerald-500'],
            ],
            'Draf Tersimpan' => [
                'judul' => ['text-amber-600'],
                'angka' => ['text-amber-600'],
                'indikator' => ['bg-amber-500'],
            ],
        ];

        foreach ($kartuKpi as $judul => $warna) {
            $pola = '/<div class="flex h-full flex-col[^"]*">\s*(<span[^>]*>'.preg_quote($judul, '/').'<\/span>)\s*(<p[^>]*>.*?<\/p>)\s*(<span[^>]*>.*?<\/span>)\s*<\/div>/s';

            $this->assertSame(1, preg_match($pola, $html, $cocok), "Kartu KPI {$judul} tidak ditemukan.");

            $kartu = $cocok[0];
            $judulKpi = $cocok[1];
            $angka = $cocok[2];
            $deskripsi = $cocok[3];

            $this->assertStringContainsString('text-center', $judulKpi);
            $this->assertStringContainsString('text-sm', $judulKpi);
            $this->assertStringContainsString('font-semibold', $judulKpi);

            foreach ($warna['judul'] as $kelas) {
                $this->assertStringContainsString($kelas, $judulKpi);
            }

            $this->assertStringContainsString('text-4xl', $angka);
            $this->assertStringContainsString('font-bold', $angka);
            $this->assertStringContainsString('text-center', $angka);
            $this->assertStringContainsString('justify-center', $angka);

            foreach ($warna['angka'] as $kelas) {
                $this->assertStringContainsString($kelas, $angka);
            }

            foreach ($warna['indikator'] as $kelas) {
                $this->assertStringContainsString($kelas, $angka);
            }

            $this->assertStringContainsString('text-center', $deskripsi);
            $this->assertStringContainsString('text-ink-400', $deskripsi);

            if ($judul === 'Perlu Diisi') {
                $this->assertStringNotContainsString('amber', $kartu);
            }
        }
    }

    public function test_kartu_menu_kerja_lapangan_tidak_dipaksa_setinggi_tabel(): void
    {
        $petugas = $this->petugas();
        $this->buatTugas($petugas);

        $respons = $this->actingAs($petugas)->get(route('petugas.dashboard'));
        $respons->assertOk();

        $html = (string) $respons->getContent();

        $pola = '/<div class="([^"]*)">\s*<h2[^>]*>\s*<svg.*?<\/svg>\s*Menu Kerja Lapangan/s';
        $this->assertSame(1, preg_match($pola, $html, $cocok), 'Kartu Menu Kerja Lapangan tidak ditemukan.');

        $kelasKartuMenu = $cocok[1];

        $this->assertStringContainsString('self-start', $kelasKartuMenu);
        $this->assertStringNotContainsString('h-full', $kelasKartuMenu);
        $this->assertStringNotContainsString('self-stretch', $kelasKartuMenu);
        $this->assertStringNotContainsString('items-stretch', $kelasKartuMenu);

        $this->assertKartuMengarahKe($html, 'Lihat Surat Tugas', route('petugas.tugas.index'));
        $this->assertKartuMengarahKe($html, 'Isi Hasil Inspeksi', route('inspeksi.tugas.isi'));
        $this->assertKartuMengarahKe($html, 'Lihat Peta Interaktif', route('peta.index'));
    }

    public function test_tabel_kosong_menampilkan_keterangan_nol_dan_tanpa_tombol_lihat_semua(): void
    {
        $petugas = $this->petugas();

        $respons = $this->actingAs($petugas)->get(route('petugas.dashboard'));

        $respons->assertOk()
            ->assertSee('Tugas yang Perlu Dikerjakan')
            ->assertSee('Menampilkan 0 dari 0 tugas')
            ->assertSee('Tidak ada tugas yang perlu dikerjakan')
            ->assertDontSee('Lihat Semua Tugas');
    }

    public function test_tabel_kurang_dari_lima_tugas_tanpa_tombol_lihat_semua(): void
    {
        $petugas = $this->petugas();

        for ($i = 1; $i <= 3; $i++) {
            $this->buatTugas($petugas);
        }

        $respons = $this->actingAs($petugas)->get(route('petugas.dashboard'));

        $respons->assertOk()
            ->assertSee('Menampilkan 3 dari 3 tugas')
            ->assertDontSee('Lihat Semua Tugas')
            ->assertViewHas('daftarTugas', fn ($daftar) => $daftar->count() === 3);
    }

    public function test_tabel_tepat_lima_tugas_tanpa_tombol_lihat_semua(): void
    {
        $petugas = $this->petugas();

        for ($i = 1; $i <= 5; $i++) {
            $this->buatTugas($petugas);
        }

        $respons = $this->actingAs($petugas)->get(route('petugas.dashboard'));

        $respons->assertOk()
            ->assertSee('Menampilkan 5 dari 5 tugas')
            ->assertDontSee('Lihat Semua Tugas')
            ->assertViewHas('daftarTugas', fn ($daftar) => $daftar->count() === 5);
    }

    public function test_tabel_lebih_dari_lima_tugas_menampilkan_lima_terbaru_tanpa_tombol_lihat_semua(): void
    {
        $petugas = $this->petugas();
        $tugas = [];

        for ($i = 1; $i <= 6; $i++) {
            $tugas[$i] = $this->buatTugas($petugas, [
                'instruksi' => 'Tugas Urut '.$i,
                'ditugaskan_pada' => now()->subMinutes(10 - $i),
            ]);
        }

        $respons = $this->actingAs($petugas)->get(route('petugas.dashboard'));

        $respons->assertOk()
            ->assertSee('Menampilkan 5 dari 6 tugas')
            ->assertDontSee('Total: 5 tugas')
            ->assertDontSee('Lihat Semua Tugas')
            ->assertSee('Tugas Urut 2')
            ->assertSee('Tugas Urut 3')
            ->assertSee('Tugas Urut 4')
            ->assertSee('Tugas Urut 5')
            ->assertSee('Tugas Urut 6')
            ->assertDontSee('Tugas Urut 1');

        $daftar = $respons->viewData('daftarTugas');
        $this->assertCount(5, $daftar);
        $this->assertSame(
            [
                $tugas[6]->tugas_inspeksi_id,
                $tugas[5]->tugas_inspeksi_id,
                $tugas[4]->tugas_inspeksi_id,
                $tugas[3]->tugas_inspeksi_id,
                $tugas[2]->tugas_inspeksi_id,
            ],
            $daftar->pluck('tugas_inspeksi_id')->all(),
        );

        $html = (string) $respons->getContent();
        $this->assertSame(5, substr_count($html, '<tr class="hover:bg-rimba-50/40">'));
        $this->assertKartuMengarahKe($html, 'Lihat Surat Tugas', route('petugas.tugas.index'));
    }

    public function test_daftar_tugas_dashboard_tidak_memicu_query_n_plus_satu(): void
    {
        $petugas = $this->petugas();

        for ($i = 1; $i <= 5; $i++) {
            $tugas = $this->buatTugas($petugas);
            $this->buatHasil(
                $tugas,
                $i % 2 === 0 ? HasilInspeksi::STATUS_DRAFT : HasilInspeksi::STATUS_SUBMITTED,
            );
        }

        DB::flushQueryLog();
        DB::enableQueryLog();

        $this->actingAs($petugas)
            ->get(route('petugas.dashboard'))
            ->assertOk();

        $queries = collect(DB::getQueryLog())->pluck('query');
        DB::disableQueryLog();

        $this->assertSame(2, $this->hitungQueryTabel($queries->all(), 'tugas_inspeksi'));
        $this->assertSame(2, $this->hitungQueryTabel($queries->all(), 'hasil_inspeksi'));
    }

    public function test_tabel_hanya_menampilkan_tugas_perlu_dikerjakan_dan_filter_sebelum_limit(): void
    {
        $petugas = $this->petugas();
        $tugas = [];

        // 10 tugas; #9 dan #10 yang terbaru sudah SUBMITTED sehingga tidak boleh
        // menghalangi tugas lain yang masih perlu dikerjakan.
        for ($i = 1; $i <= 10; $i++) {
            $tugas[$i] = $this->buatTugas($petugas, [
                'instruksi' => 'Tugas Urut '.$i,
                'ditugaskan_pada' => now()->subMinutes(20 - $i),
            ]);
        }

        $this->buatHasil($tugas[9], HasilInspeksi::STATUS_SUBMITTED);
        $this->buatHasil($tugas[10], HasilInspeksi::STATUS_SUBMITTED);
        $this->buatHasil($tugas[8], HasilInspeksi::STATUS_DRAFT);

        $respons = $this->actingAs($petugas)->get(route('petugas.dashboard'));

        $respons->assertOk()
            ->assertViewHas('totalSuratTugas', 10)
            ->assertViewHas('perluDiisi', 8)
            ->assertViewHas('hasilSudahDikirim', 2)
            ->assertViewHas('drafTersimpan', 1)
            ->assertSee('Menampilkan 5 dari 8 tugas')
            ->assertSee('Tugas Urut 8')
            ->assertSee('Tugas Urut 7')
            ->assertSee('Tugas Urut 6')
            ->assertSee('Tugas Urut 5')
            ->assertSee('Tugas Urut 4')
            ->assertDontSee('Tugas Urut 9')
            ->assertDontSee('Tugas Urut 10')
            ->assertDontSee('Tugas Urut 3');

        $daftar = $respons->viewData('daftarTugas');
        $this->assertCount(5, $daftar);
        $this->assertSame(
            [
                $tugas[8]->tugas_inspeksi_id,
                $tugas[7]->tugas_inspeksi_id,
                $tugas[6]->tugas_inspeksi_id,
                $tugas[5]->tugas_inspeksi_id,
                $tugas[4]->tugas_inspeksi_id,
            ],
            $daftar->pluck('tugas_inspeksi_id')->all(),
        );

        $html = (string) $respons->getContent();
        $this->assertSame(5, substr_count($html, '<tr class="hover:bg-rimba-50/40">'));
        $this->assertStringNotContainsString('#'.$tugas[9]->tugas_inspeksi_id.'</td>', $html);
        $this->assertStringNotContainsString('#'.$tugas[10]->tugas_inspeksi_id.'</td>', $html);
    }

    public function test_tabel_menentukan_status_berdasarkan_versi_hasil_terbaru(): void
    {
        $petugas = $this->petugas();

        // Versi 1 SUBMITTED, versi 2 DRAFT: masih perlu dikerjakan.
        $tugasDirevisi = $this->buatTugas($petugas, [
            'instruksi' => 'Tugas Direvisi',
            'ditugaskan_pada' => now()->subMinutes(3),
        ]);
        $this->buatHasil($tugasDirevisi, HasilInspeksi::STATUS_SUBMITTED, 1);
        $this->buatHasil($tugasDirevisi, HasilInspeksi::STATUS_DRAFT, 2);

        // Versi 1 DRAFT, versi 2 SUBMITTED: sudah selesai, tidak ditampilkan.
        $tugasTerkirim = $this->buatTugas($petugas, [
            'instruksi' => 'Tugas Terkirim',
            'ditugaskan_pada' => now()->subMinutes(2),
        ]);
        $this->buatHasil($tugasTerkirim, HasilInspeksi::STATUS_DRAFT, 1);
        $this->buatHasil($tugasTerkirim, HasilInspeksi::STATUS_SUBMITTED, 2);

        $tugasDraf = $this->buatTugas($petugas, [
            'instruksi' => 'Tugas Draf',
            'ditugaskan_pada' => now()->subMinute(),
        ]);
        $this->buatHasil($tugasDraf, HasilInspeksi::STATUS_DRAFT, 1);
        $this->buatHasil($tugasDraf, HasilInspeksi::STATUS_DRAFT, 2);

        $respons = $this->actingAs($petugas)->get(route('petugas.dashboard'));

        $respons->assertOk()
            ->assertSee('Menampilkan 2 dari 2 tugas')
            ->assertSee('Tugas Direvisi')
            ->assertSee('Tugas Draf')
            ->assertDontSee('Tugas Terkirim')
            ->assertDontSee('#'.$tugasTerkirim->tugas_inspeksi_id.'</td>', false);

        $this->assertSame(
            [$tugasDraf->tugas_inspeksi_id, $tugasDirevisi->tugas_inspeksi_id],
            $respons->viewData('daftarTugas')->pluck('tugas_inspeksi_id')->all(),
        );

        $html = (string) $respons->getContent();
        $this->assertBarisTugasMemilikiStatus(
            html: $html,
            tugasId: $tugasDirevisi->tugas_inspeksi_id,
            label: 'Draf',
            kelas: ['bg-amber-soft', 'text-amber-ink'],
            labelTerlarang: ['Belum Diisi', 'Sudah Dikirim'],
        );
    }

    private function petugas(): Pengguna
    {
        $peran = Peran::query()->firstOrCreate(
            ['nama_peran' => 'Petugas Lapangan'],
            ['deskripsi' => 'Pencatat hasil pengamatan lapangan'],
        );

        return Pengguna::factory()->create([
            'peran_id' => $peran->peran_id,
            'status_akun' => Pengguna::STATUS_AKTIF,
        ]);
    }

    private function laporan(): Laporan
    {
        // Satu pelapor dipakai ulang agar factory tidak membuat peran Masyarakat berulang.
        $this->laporanUji ??= Laporan::factory()->create();

        return $this->laporanUji;
    }

    /**
     * @param  array<string, mixed>  $atribut
     */
    private function buatTugas(Pengguna $petugas, array $atribut = []): TugasInspeksi
    {
        return TugasInspeksi::factory()->untukPetugas($petugas)->create(array_merge([
            'laporan_id' => $this->laporan()->laporan_id,
        ], $atribut));
    }

    private function buatHasil(
        TugasInspeksi $tugas,
        string $status,
        int $nomorVersi = 1,
    ): HasilInspeksi {
        return HasilInspeksi::factory()->create([
            'tugas_inspeksi_id' => $tugas->tugas_inspeksi_id,
            'nomor_versi' => $nomorVersi,
            'status_hasil' => $status,
        ]);
    }

    /**
     * @param  array<int, string>  $kelas
     * @param  array<int, string>  $labelTerlarang
     */
    private function assertBarisTugasMemilikiStatus(
        string $html,
        int $tugasId,
        string $label,
        array $kelas,
        array $labelTerlarang,
    ): void {
        $pola = '/<tr\b[^>]*>(?:(?!<\/tr>).)*#'.preg_quote((string) $tugasId, '/').'<\/td>(?:(?!<\/tr>).)*<\/tr>/s';

        $this->assertSame(1, preg_match($pola, $html, $cocok), "Baris tugas #{$tugasId} tidak ditemukan.");
        $baris = $cocok[0];

        $this->assertStringContainsString($label, $baris);

        foreach ($kelas as $namaKelas) {
            $this->assertStringContainsString($namaKelas, $baris);
        }

        foreach ($labelTerlarang as $terlarang) {
            $this->assertStringNotContainsString($terlarang, $baris);
        }
    }

    /**
     * @param  array<int, string>  $queries
     */
    private function hitungQueryTabel(array $queries, string $tabel): int
    {
        return collect($queries)
            ->filter(
                fn (string $sql) => preg_match(
                    '/\bfrom\s+"?'.preg_quote($tabel, '/').'"?\b/i',
                    $sql,
                ) === 1,
            )
            ->count();
    }

    private function assertKartuMengarahKe(string $html, string $label, string $url): void
    {
        $pola = '/<a href="'.preg_quote($url, '/').'" class="([^"]*)">(?:(?!<\/a>).)*'.preg_quote($label, '/').'(?:(?!<\/a>).)*<\/a>/s';

        $this->assertSame(1, preg_match($pola, $html, $cocok), "Kartu {$label} tidak mengarah ke {$url}.");

        $kelas = preg_split('/\s+/', trim($cocok[1]));
        $this->assertContains('cursor-pointer', $kelas);
        $this->assertContains('hover:bg-rimba-50', $kelas);
        $this->assertContains('hover:border-rimba-500', $kelas);
        $this->assertContains('focus:ring-2', $kelas);
        $this->assertContains('transition', $kelas);

        $anchor = $cocok[0];
        $this->assertStringContainsString('font-semibold text-ink-900', $anchor);
        $this->assertSame(2, preg_match_all('/<svg\b/', $anchor), "Kartu {$label} harus memiliki ikon dan chevron.");
    }
}
