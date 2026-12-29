<?php

namespace Tests\Feature\Service;

use App\Enums\KelasKeyakinan;
use App\Enums\StatusHasilInspeksi;
use App\Exceptions\HasilInspeksiTerkunciException;
use App\Models\HasilInspeksi;
use App\Models\Pengguna;
use App\Models\Peran;
use App\Models\TugasInspeksi;
use App\Services\HasilInspeksiService;
use App\Support\WaktuInspeksi;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use InvalidArgumentException;
use Tests\TestCase;

class HasilInspeksiServiceTest extends TestCase
{
    use RefreshDatabase;

    private HasilInspeksiService $service;

    protected function setUp(): void
    {
        parent::setUp();

        $this->service = $this->app->make(HasilInspeksiService::class);
    }

    public function test_membuat_draf_pertama_dengan_versi_satu(): void
    {
        $tugas = TugasInspeksi::factory()->create();
        $petugas = $tugas->petugas;
        $laporan = $tugas->laporan;

        $statusTugasAwal = $tugas->status_tugas;
        $statusLaporanAwal = $laporan->status_laporan;

        $hasil = $this->service->simpanDraf($tugas, $petugas, $this->dataDraf());

        $this->assertDatabaseHas('hasil_inspeksi', [
            'hasil_id' => $hasil->hasil_id,
            'tugas_inspeksi_id' => $tugas->tugas_inspeksi_id,
            'nomor_versi' => 1,
            'diinspeksi_oleh' => $petugas->pengguna_id,
            'status_hasil' => StatusHasilInspeksi::DRAFT->value,
            'kelas_keyakinan' => KelasKeyakinan::STRONG_INDICATION->value,
        ]);
        $this->assertSame(StatusHasilInspeksi::DRAFT, $hasil->statusHasilEnum());
        $this->assertSame('Ditemukan bekas pembakaran selebar dua meter.', $hasil->temuan);

        $koordinat = $hasil->koordinat();
        $this->assertEqualsWithDelta(-0.7893, $koordinat['latitude'], 0.0000001);
        $this->assertEqualsWithDelta(113.9213, $koordinat['longitude'], 0.0000001);

        $tugas->refresh();
        $laporan->refresh();

        $this->assertSame($statusTugasAwal, $tugas->status_tugas);
        $this->assertNull($tugas->diselesaikan_pada);
        $this->assertSame($statusLaporanAwal, $laporan->status_laporan);
        $this->assertDatabaseCount('peristiwa_laporan', 0);
    }

    public function test_memperbarui_draf_pada_baris_yang_sama_tanpa_menaikkan_nomor_versi(): void
    {
        $tugas = TugasInspeksi::factory()->create();
        $petugas = $tugas->petugas;

        $awal = $this->service->simpanDraf($tugas, $petugas, $this->dataDraf());

        $diperbarui = $this->service->simpanDraf($tugas, $petugas, $this->dataDraf([
            'temuan' => 'Temuan diperbarui: bekas pembakaran tiga meter.',
            'kelas_keyakinan' => KelasKeyakinan::CONFIRMED->value,
            'interpretasi' => '   ',
            'rekomendasi' => null,
        ]));

        $this->assertSame($awal->hasil_id, $diperbarui->hasil_id);
        $this->assertSame(1, $diperbarui->nomor_versi);
        $this->assertDatabaseCount('hasil_inspeksi', 1);
        $this->assertSame('Temuan diperbarui: bekas pembakaran tiga meter.', $diperbarui->temuan);
        $this->assertSame(KelasKeyakinan::CONFIRMED, $diperbarui->kelas_keyakinan);
        $this->assertNull($diperbarui->interpretasi);
        $this->assertNull($diperbarui->rekomendasi);
        $this->assertSame(StatusHasilInspeksi::DRAFT, $diperbarui->statusHasilEnum());
    }

    public function test_menolak_petugas_lain_yang_tidak_ditugaskan(): void
    {
        $tugas = TugasInspeksi::factory()->create();
        $petugasLain = $this->penggunaPetugas();

        $this->harapkanDitolak($tugas, $petugasLain);

        $this->assertDatabaseCount('hasil_inspeksi', 0);
    }

    public function test_menolak_petugas_yang_ditugaskan_namun_nonaktif(): void
    {
        $petugasNonaktif = $this->penggunaPetugas(false);
        $tugas = TugasInspeksi::factory()->create([
            'ditugaskan_kepada' => $petugasNonaktif->pengguna_id,
        ]);

        $this->harapkanDitolak($tugas, $petugasNonaktif);

        $this->assertDatabaseCount('hasil_inspeksi', 0);
    }

    public function test_menolak_pengguna_dengan_peran_selain_petugas_lapangan(): void
    {
        $tugas = TugasInspeksi::factory()->create();
        $pengawas = $this->penggunaPengawas();

        $this->harapkanDitolak($tugas, $pengawas);

        $this->assertDatabaseCount('hasil_inspeksi', 0);
    }

    public function test_menolak_pengeditan_ketika_hasil_terbaru_sudah_submitted(): void
    {
        $tugas = TugasInspeksi::factory()->create();
        $petugas = $tugas->petugas;

        $submitted = HasilInspeksi::factory()->create([
            'tugas_inspeksi_id' => $tugas->tugas_inspeksi_id,
            'diinspeksi_oleh' => $petugas->pengguna_id,
            'nomor_versi' => 1,
            'status_hasil' => HasilInspeksi::STATUS_SUBMITTED,
            'temuan' => 'Temuan awal yang sudah dikirim.',
        ]);

        try {
            $this->service->simpanDraf($tugas, $petugas, $this->dataDraf([
                'temuan' => 'Percobaan mengubah hasil yang sudah dikirim.',
            ]));

            $this->fail('Penyimpanan draf seharusnya ditolak untuk hasil SUBMITTED.');
        } catch (HasilInspeksiTerkunciException $exception) {
            $this->assertNotSame('', $exception->getMessage());
        }

        $this->assertDatabaseCount('hasil_inspeksi', 1);

        $submitted->refresh();

        $this->assertSame('Temuan awal yang sudah dikirim.', $submitted->temuan);
        $this->assertSame(StatusHasilInspeksi::SUBMITTED, $submitted->statusHasilEnum());
    }

    public function test_menolak_input_tidak_valid(): void
    {
        $tugas = TugasInspeksi::factory()->create();
        $petugas = $tugas->petugas;

        $kasus = [
            'temuan kosong' => ['temuan' => '   '],
            'kelas keyakinan tidak valid' => ['kelas_keyakinan' => 'TIDAK_VALID'],
            'kelas keyakinan kosong' => ['kelas_keyakinan' => null],
            'waktu inspeksi kosong' => ['diinspeksi_pada' => null],
            'waktu inspeksi tidak valid' => ['diinspeksi_pada' => 'bukan-tanggal'],
            'latitude tanpa longitude' => ['latitude' => -0.5, 'longitude' => null],
            'koordinat di luar rentang' => ['latitude' => -91.0, 'longitude' => 110.0],
            'hapus_lokasi tidak valid' => ['hapus_lokasi' => 'mungkin'],
            'hapus_lokasi bertentangan dengan koordinat' => [
                'hapus_lokasi' => true,
                'latitude' => -0.7893,
                'longitude' => 113.9213,
            ],
        ];

        foreach ($kasus as $nama => $override) {
            try {
                $this->service->simpanDraf($tugas, $petugas, $this->dataDraf($override));

                $this->fail('Input seharusnya ditolak: '.$nama);
            } catch (InvalidArgumentException $exception) {
                $this->assertNotSame('', $exception->getMessage(), $nama);
            }
        }

        $this->assertDatabaseCount('hasil_inspeksi', 0);
    }

    public function test_waktu_inspeksi_wib_disimpan_utc_dan_waktu_mendatang_ditolak(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 12, 19, 7, 30, 45, 'UTC')); // 14:30 WIB

        $tugas = TugasInspeksi::factory()->create();
        $petugas = $tugas->petugas;

        $hasil = $this->service->simpanDraf($tugas, $petugas, $this->dataDraf([
            'diinspeksi_pada' => '2026-12-19T14:30',
        ]));

        $this->assertSame('2026-12-19 07:30:00', $hasil->getRawOriginal('diinspeksi_pada'));
        $this->assertSame('2026-12-19T14:30', WaktuInspeksi::untukTampilan($hasil->diinspeksi_pada));

        foreach (['2026-12-19T14:31', '2026-12-20T00:00'] as $waktuMendatang) {
            try {
                $this->service->simpanDraf($tugas, $petugas, $this->dataDraf([
                    'diinspeksi_pada' => $waktuMendatang,
                    'temuan' => 'Tidak boleh memperbarui draf.',
                ]));

                $this->fail('Waktu inspeksi mendatang seharusnya ditolak: '.$waktuMendatang);
            } catch (InvalidArgumentException $exception) {
                $this->assertSame(WaktuInspeksi::PESAN_MELEBIHI_WAKTU_INI, $exception->getMessage());
            }
        }

        $this->assertDatabaseCount('hasil_inspeksi', 1);
        $this->assertDatabaseHas('hasil_inspeksi', [
            'hasil_id' => $hasil->hasil_id,
            'temuan' => 'Ditemukan bekas pembakaran selebar dua meter.',
            'diinspeksi_pada' => '2026-12-19 07:30:00',
        ]);
    }

    public function test_draf_baru_tanpa_koordinat_memiliki_lokasi_null(): void
    {
        $tugas = TugasInspeksi::factory()->create();
        $petugas = $tugas->petugas;

        $dataTanpaLokasi = $this->dataDraf();
        unset($dataTanpaLokasi['latitude'], $dataTanpaLokasi['longitude']);

        $tanpaLokasi = $this->service->simpanDraf($tugas, $petugas, $dataTanpaLokasi);

        $this->assertNull($tanpaLokasi->lokasi);
        $this->assertSame(
            ['latitude' => null, 'longitude' => null],
            $tanpaLokasi->koordinat(),
        );
    }

    public function test_memperbarui_draf_tanpa_koordinat_mempertahankan_lokasi_lama(): void
    {
        $tugas = TugasInspeksi::factory()->create();
        $petugas = $tugas->petugas;

        $awal = $this->service->simpanDraf($tugas, $petugas, $this->dataDraf());
        $koordinatAwal = $awal->koordinat();

        $dataTanpaLokasi = $this->dataDraf([
            'temuan' => 'Temuan diperbarui tanpa mengubah koordinat.',
        ]);
        unset($dataTanpaLokasi['latitude'], $dataTanpaLokasi['longitude']);

        $diperbarui = $this->service->simpanDraf($tugas, $petugas, $dataTanpaLokasi);

        $this->assertSame($awal->hasil_id, $diperbarui->hasil_id);
        $this->assertSame('Temuan diperbarui tanpa mengubah koordinat.', $diperbarui->temuan);

        $koordinat = $diperbarui->koordinat();
        $this->assertEqualsWithDelta($koordinatAwal['latitude'], $koordinat['latitude'], 0.0000001);
        $this->assertEqualsWithDelta($koordinatAwal['longitude'], $koordinat['longitude'], 0.0000001);
    }

    public function test_memperbarui_draf_dengan_koordinat_baru_mengubah_lokasi(): void
    {
        $tugas = TugasInspeksi::factory()->create();
        $petugas = $tugas->petugas;

        $awal = $this->service->simpanDraf($tugas, $petugas, $this->dataDraf());

        $diperbarui = $this->service->simpanDraf($tugas, $petugas, $this->dataDraf([
            'latitude' => -1.2345,
            'longitude' => 114.5678,
        ]));

        $this->assertSame($awal->hasil_id, $diperbarui->hasil_id);
        $this->assertSame(1, $diperbarui->nomor_versi);

        $koordinat = $diperbarui->koordinat();
        $this->assertEqualsWithDelta(-1.2345, $koordinat['latitude'], 0.0000001);
        $this->assertEqualsWithDelta(114.5678, $koordinat['longitude'], 0.0000001);
    }

    public function test_menolak_hanya_satu_koordinat_saat_memperbarui_draf(): void
    {
        $tugas = TugasInspeksi::factory()->create();
        $petugas = $tugas->petugas;

        $awal = $this->service->simpanDraf($tugas, $petugas, $this->dataDraf());
        $koordinatAwal = $awal->koordinat();

        $kasus = [
            'latitude saja' => ['latitude' => -1.0, 'longitude' => null],
            'longitude saja' => ['latitude' => null, 'longitude' => 115.0],
        ];

        foreach ($kasus as $nama => $override) {
            try {
                $this->service->simpanDraf($tugas, $petugas, $this->dataDraf($override));

                $this->fail('Koordinat tidak lengkap seharusnya ditolak: '.$nama);
            } catch (InvalidArgumentException $exception) {
                $this->assertNotSame('', $exception->getMessage(), $nama);
            }
        }

        $this->assertDatabaseCount('hasil_inspeksi', 1);

        $awal->refresh();
        $koordinat = $awal->koordinat();

        $this->assertEqualsWithDelta($koordinatAwal['latitude'], $koordinat['latitude'], 0.0000001);
        $this->assertEqualsWithDelta($koordinatAwal['longitude'], $koordinat['longitude'], 0.0000001);
    }

    public function test_menghapus_koordinat_dengan_hapus_lokasi(): void
    {
        $tugas = TugasInspeksi::factory()->create();
        $petugas = $tugas->petugas;

        $awal = $this->service->simpanDraf($tugas, $petugas, $this->dataDraf());
        $this->assertNotNull($awal->lokasi);

        $dataHapus = $this->dataDraf(['hapus_lokasi' => true]);
        unset($dataHapus['latitude'], $dataHapus['longitude']);

        $dihapus = $this->service->simpanDraf($tugas, $petugas, $dataHapus);

        $this->assertSame($awal->hasil_id, $dihapus->hasil_id);
        $this->assertNull($dihapus->lokasi);
        $this->assertSame(
            ['latitude' => null, 'longitude' => null],
            $dihapus->koordinat(),
        );
    }

    public function test_hapus_lokasi_false_tidak_menghapus_koordinat(): void
    {
        $tugas = TugasInspeksi::factory()->create();
        $petugas = $tugas->petugas;

        $awal = $this->service->simpanDraf($tugas, $petugas, $this->dataDraf());

        $data = $this->dataDraf(['hapus_lokasi' => false]);
        unset($data['latitude'], $data['longitude']);

        $diperbarui = $this->service->simpanDraf($tugas, $petugas, $data);

        $this->assertSame($awal->hasil_id, $diperbarui->hasil_id);
        $koordinat = $diperbarui->koordinat();
        $this->assertEqualsWithDelta(-0.7893, $koordinat['latitude'], 0.0000001);
        $this->assertEqualsWithDelta(113.9213, $koordinat['longitude'], 0.0000001);
    }

    /**
     * @param  array<string, mixed>  $override
     * @return array<string, mixed>
     */
    private function dataDraf(array $override = []): array
    {
        return array_merge([
            'temuan' => 'Ditemukan bekas pembakaran selebar dua meter.',
            'interpretasi' => 'Indikasi kuat aktivitas pembukaan lahan.',
            'kelas_keyakinan' => KelasKeyakinan::STRONG_INDICATION,
            'rekomendasi' => 'Lakukan patroli lanjutan.',
            'diinspeksi_pada' => now()->subHour(),
            'latitude' => -0.7893,
            'longitude' => 113.9213,
        ], $override);
    }

    private function penggunaPetugas(bool $aktif = true): Pengguna
    {
        $peranId = Peran::query()->where('nama_peran', 'Petugas Lapangan')->value('peran_id')
            ?? Peran::factory()->petugasLapangan()->create()->peran_id;

        return Pengguna::factory()->create([
            'peran_id' => $peranId,
            'status_akun' => $aktif ? Pengguna::STATUS_AKTIF : Pengguna::STATUS_NONAKTIF,
        ]);
    }

    private function penggunaPengawas(): Pengguna
    {
        $peranId = Peran::query()->where('nama_peran', 'Pengawas')->value('peran_id')
            ?? Peran::factory()->pengawas()->create()->peran_id;

        return Pengguna::factory()->create(['peran_id' => $peranId]);
    }

    private function harapkanDitolak(TugasInspeksi $tugas, Pengguna $petugas): void
    {
        try {
            $this->service->simpanDraf($tugas, $petugas, $this->dataDraf());
        } catch (AuthorizationException $exception) {
            $this->assertNotSame('', $exception->getMessage());

            return;
        }

        $this->fail('Penyimpanan draf seharusnya ditolak.');
    }
}
