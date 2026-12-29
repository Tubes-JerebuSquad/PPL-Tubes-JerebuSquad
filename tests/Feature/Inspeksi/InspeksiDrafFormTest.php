<?php

namespace Tests\Feature\Inspeksi;

use App\Enums\KelasKeyakinan;
use App\Models\HasilInspeksi;
use App\Models\Laporan;
use App\Models\Pengguna;
use App\Models\Peran;
use App\Models\TugasInspeksi;
use App\Support\WaktuInspeksi;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class InspeksiDrafFormTest extends TestCase
{
    use RefreshDatabase;

    private ?Pengguna $pelapor = null;

    public function test_petugas_ditugaskan_melihat_form_draf(): void
    {
        $petugas = $this->pengguna('Petugas Lapangan');
        $tugas = $this->tugas($petugas, $this->laporan('LAP-FORM-001'));

        $respons = $this->actingAs($petugas)
            ->get(route('inspeksi.tugas.form', $tugas));

        $respons->assertOk();
        $respons->assertViewIs('inspeksi.tugas.form');
        $respons->assertViewHas('draf', null);
        $respons->assertViewHas('bolehSimpanDraf', true);
        $respons->assertSee('Ringkasan Tugas');
        $respons->assertSee('LAP-FORM-001');
        $respons->assertSee('Buat Draf Hasil Inspeksi');
        $respons->assertSee('name="temuan"', false);
        $respons->assertSee('name="kelas_keyakinan"', false);
        $respons->assertSee('name="diinspeksi_pada"', false);
        $respons->assertSee('name="interpretasi"', false);
        $respons->assertSee('name="rekomendasi"', false);
        $respons->assertSee('name="latitude"', false);
        $respons->assertSee('name="longitude"', false);
        $respons->assertSee('name="hapus_lokasi"', false);
        $respons->assertSee('name="_token"', false);
        $respons->assertSee('Simpan Draf');
        $respons->assertSee('Belum Pasti');
        $respons->assertSee('Indikasi Kuat');
        $respons->assertSee('Terkonfirmasi');
        $respons->assertSee('Tidak Terbukti');
        $respons->assertSee('action="'.route('inspeksi.tugas.draf', $tugas).'"', false);
        $respons->assertSee('Ringkasan Tugas');
        $respons->assertDontSee('Lihat Surat Tugas');
        $respons->assertDontSee('Lihat Detail Tugas');
        $respons->assertDontSee('Lihat Draf Tersimpan');
        $respons->assertDontSee('href="'.route('petugas.tugas.show', $tugas->tugas_inspeksi_id).'"', false);
        $respons->assertDontSee('href="'.route('inspeksi.tugas.show', $tugas).'"', false);
        $respons->assertSee('Kembali ke Pilihan Tugas');
        $respons->assertSee('href="'.route('inspeksi.tugas.isi').'"', false);
    }

    public function test_tugas_tanpa_hasil_menampilkan_form_kosong(): void
    {
        $petugas = $this->pengguna('Petugas Lapangan');
        $tugas = $this->tugas($petugas, $this->laporan('LAP-FORM-KOSONG'));

        $respons = $this->actingAs($petugas)
            ->get(route('inspeksi.tugas.form', $tugas));

        $respons->assertOk();
        $respons->assertViewHas('draf', null);
        $respons->assertSee('Buat Draf Hasil Inspeksi');
        $respons->assertDontSee('Perbarui Draf Hasil Inspeksi');
        $respons->assertDontSee('value="CONFIRMED" selected', false);
        $respons->assertDontSee('Temuan tersimpan');
    }

    public function test_draf_tersimpan_dimuat_kembali_ke_form(): void
    {
        $petugas = $this->pengguna('Petugas Lapangan');
        $tugas = $this->tugas($petugas, $this->laporan('LAP-FORM-DRAF'));
        $hasil = $this->hasilDraf($tugas, [
            'temuan' => 'Temuan tersimpan pada draf.',
            'interpretasi' => 'Interpretasi tersimpan.',
            'rekomendasi' => 'Rekomendasi tersimpan.',
            'kelas_keyakinan' => KelasKeyakinan::CONFIRMED->value,
        ]);
        $koordinat = $hasil->koordinat();

        $respons = $this->actingAs($petugas)
            ->get(route('inspeksi.tugas.form', $tugas));

        $respons->assertOk();
        $respons->assertSee('Perbarui Draf Hasil Inspeksi');
        $respons->assertSee('Ringkasan Tugas');
        $respons->assertDontSee('Lihat Surat Tugas');
        $respons->assertDontSee('Lihat Detail Tugas');
        $respons->assertDontSee('Lihat Draf Tersimpan');
        $respons->assertDontSee('href="'.route('petugas.tugas.show', $tugas->tugas_inspeksi_id).'"', false);
        $respons->assertDontSee('href="'.route('inspeksi.tugas.show', $tugas).'"', false);
        $respons->assertSee('Kembali ke Pilihan Tugas');
        $respons->assertSee('href="'.route('inspeksi.tugas.isi').'"', false);
        $respons->assertSee('Temuan tersimpan pada draf.');
        $respons->assertSee('Interpretasi tersimpan.');
        $respons->assertSee('Rekomendasi tersimpan.');
        $respons->assertSee('value="CONFIRMED" selected', false);
        $respons->assertSee(WaktuInspeksi::untukTampilan($hasil->diinspeksi_pada));
        $respons->assertSee(number_format((float) $koordinat['latitude'], 6, '.', ''));
        $respons->assertSee(number_format((float) $koordinat['longitude'], 6, '.', ''));
    }

    public function test_form_menyimpan_dan_memperbarui_draf_tanpa_menambah_versi(): void
    {
        $petugas = $this->pengguna('Petugas Lapangan');
        $tugas = $this->tugas($petugas, $this->laporan('LAP-FORM-SIMPAN'));
        $url = route('inspeksi.tugas.draf', $tugas);
        $tampil = route('inspeksi.tugas.form', $tugas);

        $respons = $this->actingAs($petugas)->post($url, $this->dataDraf());

        $respons->assertRedirect($tampil);
        $respons->assertSessionHas('status', 'Draf hasil inspeksi berhasil disimpan.');

        $this->assertDatabaseCount('hasil_inspeksi', 1);
        $hasil = HasilInspeksi::query()->firstOrFail();

        $this->assertDatabaseHas('hasil_inspeksi', [
            'hasil_id' => $hasil->hasil_id,
            'nomor_versi' => 1,
            'status_hasil' => HasilInspeksi::STATUS_DRAFT,
            'temuan' => 'Ditemukan bekas pembakaran selebar dua meter.',
        ]);

        $this->get($tampil)
            ->assertOk()
            ->assertSee('Draf hasil inspeksi berhasil disimpan.')
            ->assertSee('Perbarui Draf Hasil Inspeksi')
            ->assertSee('Ditemukan bekas pembakaran selebar dua meter.');

        $respons = $this->actingAs($petugas)->post($url, $this->dataDraf([
            'temuan' => 'Temuan draf diperbarui.',
        ]));

        $respons->assertRedirect($tampil);
        $this->assertDatabaseCount('hasil_inspeksi', 1);
        $this->assertDatabaseHas('hasil_inspeksi', [
            'hasil_id' => $hasil->hasil_id,
            'nomor_versi' => 1,
            'status_hasil' => HasilInspeksi::STATUS_DRAFT,
            'temuan' => 'Temuan draf diperbarui.',
        ]);
    }

    public function test_form_membatasi_pilihan_waktu_inspeksi_sampai_waktu_sekarang_wib(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 12, 19, 7, 30, 45, 'UTC')); // 14:30 WIB

        $petugas = $this->pengguna('Petugas Lapangan');
        $tugas = $this->tugas($petugas, $this->laporan('LAP-FORM-BATAS-WAKTU'));

        $this->actingAs($petugas)
            ->get(route('inspeksi.tugas.form', $tugas))
            ->assertOk()
            ->assertSee('Waktu inspeksi')
            ->assertSee('id="diinspeksi_pada"', false)
            ->assertSee('max="2026-12-19T14:30"', false)
            ->assertSee('step="60"', false)
            ->assertDontSee('Pilih waktu pelaksanaan yang sudah terjadi (WIB).')
            ->assertSee(WaktuInspeksi::PESAN_MELEBIHI_WAKTU_INI);
    }

    public function test_pembuatan_dan_pembaruan_draf_dengan_waktu_wib_tetap_berfungsi(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 12, 19, 7, 30, 45, 'UTC')); // 14:30 WIB

        $petugas = $this->pengguna('Petugas Lapangan');
        $tugas = $this->tugas($petugas, $this->laporan('LAP-FORM-WIB-DRAF'));
        $url = route('inspeksi.tugas.draf', $tugas);
        $tampil = route('inspeksi.tugas.form', $tugas);

        $this->actingAs($petugas)
            ->post($url, $this->dataDraf(['diinspeksi_pada' => '2026-12-19T14:30']))
            ->assertRedirect($tampil);

        $hasil = HasilInspeksi::query()->firstOrFail();
        $this->assertSame('2026-12-19 07:30:00', $hasil->getRawOriginal('diinspeksi_pada'));

        $this->actingAs($petugas)
            ->post($url, $this->dataDraf([
                'diinspeksi_pada' => '2026-12-19T14:29',
                'temuan' => 'Temuan draf diperbarui dengan WIB.',
            ]))
            ->assertRedirect($tampil);

        $this->assertDatabaseCount('hasil_inspeksi', 1);
        $this->assertDatabaseHas('hasil_inspeksi', [
            'hasil_id' => $hasil->hasil_id,
            'nomor_versi' => 1,
            'temuan' => 'Temuan draf diperbarui dengan WIB.',
            'diinspeksi_pada' => '2026-12-19 07:29:00',
            'status_hasil' => HasilInspeksi::STATUS_DRAFT,
        ]);

        $this->get($tampil)
            ->assertOk()
            ->assertSee('value="2026-12-19T14:29"', false);
    }

    public function test_waktu_inspeksi_masa_depan_pada_form_ditolak_dan_old_input_dipertahankan(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 12, 19, 7, 30, 45, 'UTC')); // 14:30 WIB

        $petugas = $this->pengguna('Petugas Lapangan');
        $tugas = $this->tugas($petugas, $this->laporan('LAP-FORM-MASA-DEPAN'));
        $tampil = route('inspeksi.tugas.form', $tugas);

        $this->actingAs($petugas)->get($tampil)->assertOk();

        $respons = $this->actingAs($petugas)->post(route('inspeksi.tugas.draf', $tugas), $this->dataDraf([
            'temuan' => 'Temuan yang harus dipertahankan.',
            'diinspeksi_pada' => '2026-12-20T08:00',
        ]));

        $respons->assertRedirect($tampil);
        $respons->assertSessionHasErrors([
            'diinspeksi_pada' => WaktuInspeksi::PESAN_MELEBIHI_WAKTU_INI,
        ]);
        $respons->assertSessionHasInput('temuan', 'Temuan yang harus dipertahankan.');
        $respons->assertSessionHasInput('diinspeksi_pada', '2026-12-20T08:00');
        $this->assertDatabaseCount('hasil_inspeksi', 0);

        $this->withCookie(config('session.cookie'), $respons->getSession()->getId());

        $this->get($tampil)
            ->assertOk()
            ->assertSee(WaktuInspeksi::PESAN_MELEBIHI_WAKTU_INI)
            ->assertSee('Temuan yang harus dipertahankan.')
            ->assertSee('value="2026-12-20T08:00"', false);
    }

    public function test_input_tidak_valid_menampilkan_error_dan_mempertahankan_old_input(): void
    {
        $petugas = $this->pengguna('Petugas Lapangan');
        $tugas = $this->tugas($petugas, $this->laporan('LAP-FORM-GALAT'));
        $tampil = route('inspeksi.tugas.form', $tugas);

        $this->actingAs($petugas)->get($tampil)->assertOk();

        $respons = $this->actingAs($petugas)->post(route('inspeksi.tugas.draf', $tugas), [
            'interpretasi' => 'Interpretasi yang harus dipertahankan.',
            'rekomendasi' => 'Rekomendasi yang harus dipertahankan.',
            'latitude' => '-0.7893',
        ]);

        $respons->assertRedirect($tampil);
        $respons->assertSessionHasErrors(['temuan', 'kelas_keyakinan', 'diinspeksi_pada', 'longitude']);
        $respons->assertSessionHasInput('interpretasi', 'Interpretasi yang harus dipertahankan.');
        $respons->assertSessionHasInput('latitude', '-0.7893');

        // Bawa cookie sesi agar flash error dan old input benar-benar
        // dimuat pada permintaan GET berikutnya. Tanpa cookie, driver array
        // memakai ID sesi baru dan ViewErrorBag hasil marshal JSON menjadi kosong.
        $this->withCookie(config('session.cookie'), $respons->getSession()->getId());

        $this->get($tampil)
            ->assertOk()
            ->assertSee('Temuan hasil inspeksi wajib diisi.')
            ->assertSee('Interpretasi yang harus dipertahankan.')
            ->assertSee('Rekomendasi yang harus dipertahankan.')
            ->assertSee('value="-0.7893"', false);
    }

    public function test_pengawas_dan_petugas_lain_tidak_dapat_mengubah_draf(): void
    {
        $petugas = $this->pengguna('Petugas Lapangan');
        $tugas = $this->tugas($petugas, $this->laporan('LAP-FORM-TOLAK'));
        $url = route('inspeksi.tugas.draf', $tugas);
        $urlForm = route('inspeksi.tugas.form', $tugas);

        $aktor = [
            $this->pengguna('Pengawas'),
            $this->pengguna('Petugas Lapangan'),
            $this->pengguna('Petugas Lapangan', aktif: false),
            $this->pengguna('Admin'),
        ];

        foreach ($aktor as $pengguna) {
            $this->actingAs($pengguna)->get($urlForm)->assertForbidden();
            $this->actingAs($pengguna)
                ->post($url, $this->dataDraf())
                ->assertForbidden();
        }

        $this->assertDatabaseCount('hasil_inspeksi', 0);
    }

    public function test_hasil_submitted_tidak_dapat_dibuka_di_form_dan_detail_tetap_read_only(): void
    {
        $petugas = $this->pengguna('Petugas Lapangan');
        $tugas = $this->tugas($petugas, $this->laporan('LAP-FORM-TERKUNCI'));
        $this->hasilDraf($tugas, [
            'status_hasil' => HasilInspeksi::STATUS_SUBMITTED,
            'temuan' => 'Temuan hasil yang sudah dikirim.',
        ]);

        $this->actingAs($petugas)
            ->get(route('inspeksi.tugas.form', $tugas))
            ->assertForbidden();

        $respons = $this->actingAs($petugas)
            ->get('/inspeksi/tugas/'.$tugas->tugas_inspeksi_id);

        $respons->assertOk();
        $respons->assertViewIs('inspeksi.tugas.show');
        $respons->assertSee('Temuan hasil yang sudah dikirim.');
        $respons->assertDontSee('Buat Draf Hasil Inspeksi');
        $respons->assertDontSee('Perbarui Draf Hasil Inspeksi');
        $respons->assertDontSee('name="temuan"', false);
    }

    public function test_pengawas_tidak_melihat_form_pada_tugas_tanpa_hasil(): void
    {
        $petugas = $this->pengguna('Petugas Lapangan');
        $tugas = $this->tugas($petugas, $this->laporan('LAP-FORM-PENGAWAS'));
        $pengawas = $this->pengguna('Pengawas');

        $respons = $this->actingAs($pengawas)
            ->get('/inspeksi/tugas/'.$tugas->tugas_inspeksi_id);

        $respons->assertOk();
        $respons->assertDontSee('Buat Draf Hasil Inspeksi');
        $respons->assertDontSee('name="temuan"', false);

        $this->actingAs($pengawas)
            ->get(route('inspeksi.tugas.form', $tugas))
            ->assertForbidden();
    }

    public function test_respons_json_endpoint_draf_tetap_kompatibel(): void
    {
        $petugas = $this->pengguna('Petugas Lapangan');
        $tugas = $this->tugas($petugas, $this->laporan('LAP-FORM-JSON'));

        $respons = $this->actingAs($petugas)
            ->postJson(route('inspeksi.tugas.draf', $tugas), $this->dataDraf());

        $respons->assertOk()
            ->assertHeader('Content-Type', 'application/json')
            ->assertJsonPath('message', 'Draf hasil inspeksi berhasil disimpan.')
            ->assertJsonPath('data.status_hasil', HasilInspeksi::STATUS_DRAFT)
            ->assertJsonPath('data.nomor_versi', 1)
            ->assertJsonPath('data.jumlah_foto', 0)
            ->assertJsonStructure([
                'message',
                'data' => [
                    'hasil_id',
                    'nomor_versi',
                    'status_hasil',
                    'status_label',
                    'diinspeksi_pada',
                    'diinspeksi_oleh' => ['pengguna_id', 'nama_lengkap'],
                    'temuan',
                    'interpretasi',
                    'kelas_keyakinan',
                    'kelas_keyakinan_label',
                    'rekomendasi',
                    'koordinat' => ['latitude', 'longitude'],
                    'jumlah_foto',
                    'dibuat_pada',
                ],
            ]);

        $this->actingAs($petugas)
            ->postJson(route('inspeksi.tugas.draf', $tugas), [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['temuan', 'kelas_keyakinan', 'diinspeksi_pada']);
    }

    /**
     * @param  array<string, mixed>  $atribut
     */
    private function hasilDraf(TugasInspeksi $tugas, array $atribut = []): HasilInspeksi
    {
        return HasilInspeksi::factory()->create(array_merge([
            'tugas_inspeksi_id' => $tugas->tugas_inspeksi_id,
            'diinspeksi_oleh' => $tugas->ditugaskan_kepada,
            'nomor_versi' => 1,
            'status_hasil' => HasilInspeksi::STATUS_DRAFT,
        ], $atribut));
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

    private function pengguna(string $namaPeran, bool $aktif = true): Pengguna
    {
        $peran = Peran::query()->firstOrCreate(
            ['nama_peran' => $namaPeran],
            ['deskripsi' => 'Peran '.$namaPeran.' untuk pengujian form draf.'],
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

    private function tugas(Pengguna $petugas, Laporan $laporan): TugasInspeksi
    {
        return TugasInspeksi::factory()->untukPetugas($petugas)->create([
            'laporan_id' => $laporan->laporan_id,
        ]);
    }
}
