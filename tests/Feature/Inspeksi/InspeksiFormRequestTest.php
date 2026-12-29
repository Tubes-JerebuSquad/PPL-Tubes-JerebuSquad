<?php

namespace Tests\Feature\Inspeksi;

use App\Enums\KelasKeyakinan;
use App\Http\Requests\Inspeksi\SimpanDrafHasilInspeksiRequest;
use App\Http\Requests\Inspeksi\UnggahFotoHasilInspeksiRequest;
use App\Models\HasilInspeksi;
use App\Models\Laporan;
use App\Models\Pengguna;
use App\Models\Peran;
use App\Models\TugasInspeksi;
use App\Services\HasilInspeksiService;
use App\Support\WaktuInspeksi;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class InspeksiFormRequestTest extends TestCase
{
    use RefreshDatabase;

    private ?Laporan $laporanUji = null;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');

        Route::model('tugas', TugasInspeksi::class);

        Route::post('/uji/inspeksi/{tugas}/draf', function (SimpanDrafHasilInspeksiRequest $request) {
            return response()->json(['data' => $request->validated()]);
        })->middleware(SubstituteBindings::class);

        Route::post('/uji/inspeksi/{tugas}/foto', function (
            UnggahFotoHasilInspeksiRequest $request,
            TugasInspeksi $tugas,
            HasilInspeksiService $service,
        ) {
            $media = $service->lampirkanFoto($tugas, $request->user(), $request->file('foto', []));

            return response()->json(['jumlah' => count($media)]);
        })->middleware(SubstituteBindings::class);
    }

    public function test_draf_dengan_data_lengkap_diterima(): void
    {
        $petugas = $this->pengguna('Petugas Lapangan');
        $tugas = $this->tugasUntuk($petugas);

        $this->kirimDraf($petugas, $tugas, $this->dataDraf())
            ->assertOk()
            ->assertJsonPath('data.kelas_keyakinan', KelasKeyakinan::CONFIRMED->value);
    }

    public function test_temuan_wajib_dan_tidak_boleh_kosong(): void
    {
        $petugas = $this->pengguna('Petugas Lapangan');
        $tugas = $this->tugasUntuk($petugas);

        $tanpaTemuan = $this->dataDraf();
        unset($tanpaTemuan['temuan']);

        $this->kirimDraf($petugas, $tugas, $tanpaTemuan)
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['temuan']);

        $this->kirimDraf($petugas, $tugas, $this->dataDraf(['temuan' => '   ']))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['temuan']);
    }

    public function test_kelas_keyakinan_harus_salah_satu_dari_empat_nilai(): void
    {
        $petugas = $this->pengguna('Petugas Lapangan');
        $tugas = $this->tugasUntuk($petugas);

        $this->kirimDraf($petugas, $tugas, $this->dataDraf([
            'kelas_keyakinan' => 'SANGAT_YAKIN',
        ]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['kelas_keyakinan']);

        $this->kirimDraf($petugas, $tugas, $this->dataDraf([
            'kelas_keyakinan' => 'confirmed',
        ]))->assertOk();
    }

    public function test_diinspeksi_pada_wajib_dan_harus_tanggal_valid(): void
    {
        $petugas = $this->pengguna('Petugas Lapangan');
        $tugas = $this->tugasUntuk($petugas);

        $tanpaWaktu = $this->dataDraf();
        unset($tanpaWaktu['diinspeksi_pada']);

        $this->kirimDraf($petugas, $tugas, $tanpaWaktu)
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['diinspeksi_pada']);

        $this->kirimDraf($petugas, $tugas, $this->dataDraf([
            'diinspeksi_pada' => 'bukan-tanggal',
        ]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['diinspeksi_pada']);
    }

    public function test_waktu_inspeksi_di_masa_lalu_dan_menit_saat_ini_diterima(): void
    {
        $this->tetapkanWaktuSekarang();
        $petugas = $this->pengguna('Petugas Lapangan');
        $tugas = $this->tugasUntuk($petugas);

        foreach ([
            'kemarin' => '2026-12-18T09:15',
            'satu menit lalu' => '2026-12-19T14:29',
            'menit saat ini (WIB)' => '2026-12-19T14:30',
        ] as $nama => $nilai) {
            $this->kirimDraf($petugas, $tugas, $this->dataDraf([
                'diinspeksi_pada' => $nilai,
            ]))
                ->assertOk()
                ->assertJsonPath('data.diinspeksi_pada', $nilai);
        }
    }

    public function test_waktu_inspeksi_satu_menit_ke_depan_dan_tanggal_besok_ditolak(): void
    {
        $this->tetapkanWaktuSekarang();
        $petugas = $this->pengguna('Petugas Lapangan');
        $tugas = $this->tugasUntuk($petugas);

        foreach ([
            'satu menit ke depan' => '2026-12-19T14:31',
            'jam lebih lambat hari ini' => '2026-12-19T23:59',
            'tanggal besok' => '2026-12-20T00:00',
        ] as $nama => $nilai) {
            $this->kirimDraf($petugas, $tugas, $this->dataDraf([
                'diinspeksi_pada' => $nilai,
            ]))
                ->assertUnprocessable()
                ->assertJsonValidationErrors([
                    'diinspeksi_pada' => WaktuInspeksi::PESAN_MELEBIHI_WAKTU_INI,
                ]);
        }
    }

    public function test_request_termanipulasi_dengan_offset_waktu_tetap_divalidasi(): void
    {
        $this->tetapkanWaktuSekarang();
        $petugas = $this->pengguna('Petugas Lapangan');
        $tugas = $this->tugasUntuk($petugas);

        // 07:30 UTC = 14:30 WIB: representasi UTC dari menit saat ini tetap valid.
        $this->kirimDraf($petugas, $tugas, $this->dataDraf([
            'diinspeksi_pada' => '2026-12-19T07:30:00Z',
        ]))->assertOk();

        // 07:31 UTC = 14:31 WIB: satu menit setelah waktu sekarang harus ditolak.
        $this->kirimDraf($petugas, $tugas, $this->dataDraf([
            'diinspeksi_pada' => '2026-12-19T07:31:00Z',
        ]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors([
                'diinspeksi_pada' => WaktuInspeksi::PESAN_MELEBIHI_WAKTU_INI,
            ]);

        $this->kirimDraf($petugas, $tugas, $this->dataDraf([
            'diinspeksi_pada' => '2026-12-20T00:00:00+07:00',
        ]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors([
                'diinspeksi_pada' => WaktuInspeksi::PESAN_MELEBIHI_WAKTU_INI,
            ]);
    }

    public function test_interpretasi_rekomendasi_dan_lokasi_opsional(): void
    {
        $petugas = $this->pengguna('Petugas Lapangan');
        $tugas = $this->tugasUntuk($petugas);

        $data = $this->dataDraf();
        unset($data['interpretasi'], $data['rekomendasi'], $data['latitude'], $data['longitude']);

        $this->kirimDraf($petugas, $tugas, $data)->assertOk();
    }

    public function test_koordinat_harus_berpasangan(): void
    {
        $petugas = $this->pengguna('Petugas Lapangan');
        $tugas = $this->tugasUntuk($petugas);

        $hanyaLatitude = $this->dataDraf();
        unset($hanyaLatitude['longitude']);

        $this->kirimDraf($petugas, $tugas, $hanyaLatitude)
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['longitude']);

        $hanyaLongitude = $this->dataDraf();
        unset($hanyaLongitude['latitude']);

        $this->kirimDraf($petugas, $tugas, $hanyaLongitude)
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['latitude']);
    }

    public function test_koordinat_harus_numerik_dan_dalam_rentang(): void
    {
        $petugas = $this->pengguna('Petugas Lapangan');
        $tugas = $this->tugasUntuk($petugas);

        $this->kirimDraf($petugas, $tugas, $this->dataDraf([
            'latitude' => 'bukan-angka',
        ]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['latitude']);

        $this->kirimDraf($petugas, $tugas, $this->dataDraf([
            'latitude' => 91,
        ]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['latitude']);

        $this->kirimDraf($petugas, $tugas, $this->dataDraf([
            'longitude' => 181,
        ]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['longitude']);
    }

    public function test_hapus_lokasi_tidak_boleh_bersamaan_dengan_koordinat(): void
    {
        $petugas = $this->pengguna('Petugas Lapangan');
        $tugas = $this->tugasUntuk($petugas);

        $this->kirimDraf($petugas, $tugas, $this->dataDraf([
            'hapus_lokasi' => true,
        ]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['hapus_lokasi']);

        $data = $this->dataDraf(['hapus_lokasi' => true]);
        unset($data['latitude'], $data['longitude']);

        $this->kirimDraf($petugas, $tugas, $data)->assertOk();
    }

    public function test_hapus_lokasi_harus_boolean(): void
    {
        $petugas = $this->pengguna('Petugas Lapangan');
        $tugas = $this->tugasUntuk($petugas);

        $this->kirimDraf($petugas, $tugas, $this->dataDraf([
            'hapus_lokasi' => 'mungkin',
        ]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['hapus_lokasi']);
    }

    public function test_petugas_lain_nonaktif_dan_pengawas_tidak_bisa_menyimpan_draf(): void
    {
        $petugas = $this->pengguna('Petugas Lapangan');
        $tugas = $this->tugasUntuk($petugas);

        $this->kirimDraf($this->pengguna('Petugas Lapangan'), $tugas, $this->dataDraf())
            ->assertForbidden();

        $petugasNonaktif = $this->pengguna('Petugas Lapangan', aktif: false);
        $tugasNonaktif = $this->tugasUntuk($petugasNonaktif);

        $this->kirimDraf($petugasNonaktif, $tugasNonaktif, $this->dataDraf())
            ->assertForbidden();

        $this->kirimDraf($this->pengguna('Pengawas'), $tugas, $this->dataDraf())
            ->assertForbidden();
    }

    public function test_draf_submitted_tidak_bisa_diubah(): void
    {
        $petugas = $this->pengguna('Petugas Lapangan');
        $tugas = $this->tugasUntuk($petugas);
        $this->hasilDraf($tugas, HasilInspeksi::STATUS_SUBMITTED);

        $this->kirimDraf($petugas, $tugas, $this->dataDraf())->assertForbidden();
    }

    public function test_foto_valid_diterima(): void
    {
        $petugas = $this->pengguna('Petugas Lapangan');
        $tugas = $this->tugasUntuk($petugas);
        $this->hasilDraf($tugas);

        $this->kirimFoto($petugas, $tugas, [$this->foto('bukti.jpg')])
            ->assertOk()
            ->assertJsonPath('jumlah', 1);
    }

    public function test_foto_wajib_dan_maksimal_lima_per_permintaan(): void
    {
        $petugas = $this->pengguna('Petugas Lapangan');
        $tugas = $this->tugasUntuk($petugas);
        $this->hasilDraf($tugas);

        $this->kirimFoto($petugas, $tugas, [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['foto']);

        $enamFoto = [];
        for ($i = 1; $i <= 6; $i++) {
            $enamFoto[] = $this->foto("bukti-{$i}.jpg");
        }

        $this->kirimFoto($petugas, $tugas, $enamFoto)
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['foto']);
    }

    public function test_foto_harus_gambar_dengan_format_dan_ukuran_yang_diizinkan(): void
    {
        $petugas = $this->pengguna('Petugas Lapangan');
        $tugas = $this->tugasUntuk($petugas);
        $this->hasilDraf($tugas);

        $this->kirimFoto($petugas, $tugas, [
            UploadedFile::fake()->create('dokumen.pdf', 100, 'application/pdf'),
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['foto.0']);

        $this->kirimFoto($petugas, $tugas, [
            UploadedFile::fake()->create('besar.jpg', 6000, 'image/jpeg'),
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['foto.0']);

        $this->kirimFoto($petugas, $tugas, [
            UploadedFile::fake()->create('bukti.webp', 100, 'image/webp'),
        ])->assertOk();
    }

    public function test_unggah_foto_ditolak_untuk_petugas_lain_hasil_submitted_dan_tanpa_draf(): void
    {
        $petugas = $this->pengguna('Petugas Lapangan');
        $tugas = $this->tugasUntuk($petugas);
        $this->hasilDraf($tugas);

        $this->kirimFoto($this->pengguna('Petugas Lapangan'), $tugas, [$this->foto('bukti.jpg')])
            ->assertForbidden();

        $tugasSubmitted = $this->tugasUntuk($petugas);
        $this->hasilDraf($tugasSubmitted, HasilInspeksi::STATUS_SUBMITTED);

        $this->kirimFoto($petugas, $tugasSubmitted, [$this->foto('bukti.jpg')])
            ->assertForbidden();

        $tugasTanpaHasil = $this->tugasUntuk($petugas);

        $this->kirimFoto($petugas, $tugasTanpaHasil, [$this->foto('bukti.jpg')])
            ->assertForbidden();
    }

    public function test_total_foto_tetap_diperiksa_oleh_service(): void
    {
        $petugas = $this->pengguna('Petugas Lapangan');
        $tugas = $this->tugasUntuk($petugas);
        $hasil = $this->hasilDraf($tugas);

        $service = $this->app->make(HasilInspeksiService::class);
        $service->lampirkanFoto($tugas, $petugas, [
            $this->foto('awal-1.jpg'),
            $this->foto('awal-2.jpg'),
            $this->foto('awal-3.jpg'),
            $this->foto('awal-4.jpg'),
        ]);

        $this->kirimFoto($petugas, $tugas, [
            $this->foto('tambahan-1.jpg'),
            $this->foto('tambahan-2.jpg'),
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['foto']);

        $this->assertSame(
            4,
            $hasil->berkasMedia()->count(),
            'Service harus menolak total foto melebihi batas sebelum ada yang tersimpan.',
        );
    }

    /**
     * Waktu tetap: 19 Desember 2026 07:30 UTC = 14:30 WIB.
     */
    private function tetapkanWaktuSekarang(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 12, 19, 7, 30, 45, 'UTC'));
    }

    private function kirimDraf(Pengguna $petugas, TugasInspeksi $tugas, array $data): TestResponse
    {
        return $this->actingAs($petugas)->postJson(
            "/uji/inspeksi/{$tugas->tugas_inspeksi_id}/draf",
            $data,
        );
    }

    /**
     * @param  array<int, UploadedFile>  $foto
     */
    private function kirimFoto(Pengguna $petugas, TugasInspeksi $tugas, array $foto): TestResponse
    {
        return $this->actingAs($petugas)->post(
            "/uji/inspeksi/{$tugas->tugas_inspeksi_id}/foto",
            ['foto' => $foto],
            ['Accept' => 'application/json'],
        );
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
            'kelas_keyakinan' => KelasKeyakinan::CONFIRMED->value,
            'rekomendasi' => 'Lakukan patroli lanjutan.',
            'diinspeksi_pada' => now()->subHour()->toDateTimeString(),
            'latitude' => -0.7893,
            'longitude' => 113.9213,
        ], $override);
    }

    private function foto(string $nama, int $ukuranKb = 100): UploadedFile
    {
        return UploadedFile::fake()->create($nama, $ukuranKb, 'image/jpeg');
    }

    private function pengguna(string $namaPeran, bool $aktif = true): Pengguna
    {
        $peran = Peran::query()->firstOrCreate(
            ['nama_peran' => $namaPeran],
            ['deskripsi' => 'Peran '.$namaPeran.' untuk pengujian validasi.'],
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
