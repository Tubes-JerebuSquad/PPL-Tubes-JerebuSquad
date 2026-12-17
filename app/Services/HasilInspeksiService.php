<?php

namespace App\Services;

use App\Enums\KelasKeyakinan;
use App\Enums\StatusHasilInspeksi;
use App\Exceptions\HasilInspeksiTerkunciException;
use App\Models\BerkasMedia;
use App\Models\HasilInspeksi;
use App\Models\Pengguna;
use App\Models\TugasInspeksi;
use App\Support\LokasiSpasial;
use DateTimeInterface;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;
use Throwable;

class HasilInspeksiService
{
    public const MAKSIMAL_FOTO = 5;

    /**
     * Simpan draf hasil inspeksi: buat versi 1 bila belum ada, atau perbarui
     * baris draf terbaru tanpa menaikkan nomor versi.
     *
     * Metode ini tidak mengubah status tugas, status laporan, maupun peristiwa laporan.
     *
     * @param  array<string, mixed>  $data
     *
     * @throws AuthorizationException
     * @throws HasilInspeksiTerkunciException
     * @throws InvalidArgumentException
     */
    public function simpanDraf(TugasInspeksi $tugas, Pengguna $petugas, array $data): HasilInspeksi
    {
        return DB::transaction(function () use ($tugas, $petugas, $data): HasilInspeksi {
            $tugasTerkunci = TugasInspeksi::query()
                ->whereKey($tugas->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            $this->pastikanPetugasBerwenang($tugasTerkunci, $petugas);

            $tervalidasi = $this->validasiDataDraf($data);

            $hasilTerbaru = HasilInspeksi::query()
                ->where('tugas_inspeksi_id', $tugasTerkunci->tugas_inspeksi_id)
                ->orderByDesc('nomor_versi')
                ->orderByDesc('hasil_id')
                ->lockForUpdate()
                ->first();

            // Hanya DRAFT yang boleh diubah. Status lain (mis. SUBMITTED) dikunci.
            if ($hasilTerbaru !== null
                && $hasilTerbaru->statusHasilEnum() !== StatusHasilInspeksi::DRAFT) {
                throw new HasilInspeksiTerkunciException;
            }

            $atribut = [
                'tugas_inspeksi_id' => $tugasTerkunci->tugas_inspeksi_id,
                'diinspeksi_oleh' => $petugas->pengguna_id,
                'diinspeksi_pada' => $tervalidasi['diinspeksi_pada'],
                'temuan' => $tervalidasi['temuan'],
                'interpretasi' => $tervalidasi['interpretasi'],
                'kelas_keyakinan' => $tervalidasi['kelas_keyakinan'],
                'rekomendasi' => $tervalidasi['rekomendasi'],
                'status_hasil' => StatusHasilInspeksi::DRAFT->value,
            ];

            // Tanpa koordinat pada pembaruan: pertahankan lokasi lama.
            // Tanpa koordinat pada draf baru: lokasi tetap NULL.
            if ($tervalidasi['lokasi_aksi'] === 'perbarui') {
                $atribut['lokasi'] = $tervalidasi['lokasi'];
            } elseif ($tervalidasi['lokasi_aksi'] === 'hapus' || $hasilTerbaru === null) {
                $atribut['lokasi'] = null;
            }

            if ($hasilTerbaru === null) {
                $hasil = new HasilInspeksi;
                $hasil->forceFill(array_merge($atribut, ['nomor_versi' => 1]))->save();
            } else {
                $hasil = $hasilTerbaru;
                $hasil->forceFill($atribut)->save();
            }

            return $hasil->refresh();
        });
    }

    /**
     * Kirim hasil inspeksi: ubah status DRAFT terbaru menjadi SUBMITTED.
     *
     * Hanya status_hasil yang berubah; data temuan, foto, nomor versi, status
     * tugas, status laporan, dan peristiwa laporan tidak disentuh.
     *
     * @throws AuthorizationException
     * @throws HasilInspeksiTerkunciException
     * @throws InvalidArgumentException
     */
    public function kirimHasil(TugasInspeksi $tugas, Pengguna $petugas): HasilInspeksi
    {
        return DB::transaction(function () use ($tugas, $petugas): HasilInspeksi {
            $tugasTerkunci = TugasInspeksi::query()
                ->whereKey($tugas->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            $this->pastikanPetugasBerwenang($tugasTerkunci, $petugas);

            $hasilTerbaru = HasilInspeksi::query()
                ->where('tugas_inspeksi_id', $tugasTerkunci->tugas_inspeksi_id)
                ->orderByDesc('nomor_versi')
                ->orderByDesc('hasil_id')
                ->lockForUpdate()
                ->first();

            if ($hasilTerbaru === null) {
                throw new InvalidArgumentException(
                    'Belum ada hasil inspeksi yang dapat dikirim; simpan draf terlebih dahulu.'
                );
            }

            if ($hasilTerbaru->statusHasilEnum() !== StatusHasilInspeksi::DRAFT) {
                throw new HasilInspeksiTerkunciException;
            }

            $this->pastikanDataSiapDikirim($hasilTerbaru);

            $hasilTerbaru->forceFill([
                'status_hasil' => StatusHasilInspeksi::SUBMITTED->value,
            ])->save();

            return $hasilTerbaru->refresh();
        });
    }

    /**
     * Lampirkan foto bukti ke draf hasil inspeksi milik tugas ini.
     *
     * Berkas disimpan privat di disk lokal, metadata dicatat pada berkas_media,
     * lalu dihubungkan ke foto_hasil_inspeksi dengan urutan_tampilan berurutan.
     * Bila terjadi kegagalan, baris database di-rollback dan hanya berkas yang
     * baru dibuat pada operasi ini yang dihapus.
     *
     * @param  array<int, UploadedFile>  $fileFoto
     * @return array<int, BerkasMedia>
     *
     * @throws AuthorizationException
     * @throws HasilInspeksiTerkunciException
     * @throws InvalidArgumentException
     * @throws ValidationException
     */
    public function lampirkanFoto(TugasInspeksi $tugas, Pengguna $petugas, array $fileFoto): array
    {
        $fileFoto = array_values($fileFoto);

        $pathBaruTersimpan = [];

        try {
            return DB::transaction(function () use (
                $tugas,
                $petugas,
                $fileFoto,
                &$pathBaruTersimpan,
            ): array {
                $tugasTerkunci = TugasInspeksi::query()
                    ->whereKey($tugas->getKey())
                    ->lockForUpdate()
                    ->firstOrFail();

                $this->pastikanPetugasBerwenang($tugasTerkunci, $petugas);

                $hasil = HasilInspeksi::query()
                    ->where('tugas_inspeksi_id', $tugasTerkunci->tugas_inspeksi_id)
                    ->orderByDesc('nomor_versi')
                    ->orderByDesc('hasil_id')
                    ->lockForUpdate()
                    ->first();

                if ($hasil === null) {
                    throw new InvalidArgumentException(
                        'Hasil inspeksi belum tersedia; simpan draf terlebih dahulu sebelum melampirkan foto.'
                    );
                }

                // Hanya DRAFT yang boleh menerima foto. Status lain (mis. SUBMITTED) dikunci.
                if ($hasil->statusHasilEnum() !== StatusHasilInspeksi::DRAFT) {
                    throw new HasilInspeksiTerkunciException;
                }

                $this->validasiBerkasFoto($fileFoto);

                $jumlahLama = (int) DB::table('foto_hasil_inspeksi')
                    ->where('hasil_id', $hasil->hasil_id)
                    ->count();

                if (($jumlahLama + count($fileFoto)) > self::MAKSIMAL_FOTO) {
                    throw ValidationException::withMessages([
                        'foto' => 'Total foto hasil inspeksi maksimal '.self::MAKSIMAL_FOTO.' berkas.',
                    ]);
                }

                $urutan = ((int) DB::table('foto_hasil_inspeksi')
                    ->where('hasil_id', $hasil->hasil_id)
                    ->max('urutan_tampilan')) + 1;

                $direktori = 'inspeksi/'.$tugasTerkunci->tugas_inspeksi_id.'/hasil-'.$hasil->hasil_id;
                $lampiran = [];
                $mediaBaru = [];

                foreach ($fileFoto as $berkas) {
                    $ekstensi = $berkas->extension() ?: $berkas->getClientOriginalExtension() ?: 'bin';
                    $path = Storage::disk('local')->putFileAs($direktori, $berkas, Str::uuid().'.'.$ekstensi);

                    if ($path === false) {
                        throw new InvalidArgumentException('Foto gagal disimpan ke penyimpanan privat.');
                    }

                    $pathBaruTersimpan[] = $path;

                    $media = BerkasMedia::create([
                        'diunggah_oleh' => $petugas->pengguna_id,
                        'kunci_penyimpanan' => $path,
                        'nama_file_asli' => $berkas->getClientOriginalName(),
                        'tipe_mime' => $berkas->getMimeType() ?: ($berkas->getClientMimeType() ?: 'application/octet-stream'),
                        'ukuran_file_byte' => $berkas->getSize() ?: 0,
                        'checksum' => $berkas->getRealPath() ? hash_file('sha256', $berkas->getRealPath()) : null,
                        'tingkat_akses' => BerkasMedia::AKSES_PRIVAT,
                    ]);

                    $lampiran[$media->berkas_media_id] = ['urutan_tampilan' => $urutan++];
                    $mediaBaru[] = $media;
                }

                $hasil->berkasMedia()->attach($lampiran);

                return $mediaBaru;
            });
        } catch (Throwable $exception) {
            if ($pathBaruTersimpan !== []) {
                Storage::disk('local')->delete($pathBaruTersimpan);
            }

            throw $exception;
        }
    }

    /**
     * Hapus satu foto bukti dari draf hasil inspeksi aktif.
     *
     * Hanya hasil DRAFT terbaru pada tugas yang boleh diubah. Lampiran dilepas
     * dari hasil aktif, dan record serta berkas fisik privatnya dihapus hanya
     * bila tidak lagi dipakai hasil lain agar foto versi sebelumnya tidak
     * ikut berubah. Berkas fisik dihapus setelah transaksi database berhasil.
     *
     * @throws AuthorizationException
     * @throws HasilInspeksiTerkunciException
     * @throws InvalidArgumentException
     */
    public function hapusFoto(
        TugasInspeksi $tugas,
        HasilInspeksi $hasil,
        BerkasMedia $berkasMedia,
        Pengguna $petugas,
    ): void {
        $jalurFisik = null;

        DB::transaction(function () use (
            $tugas,
            $hasil,
            $berkasMedia,
            $petugas,
            &$jalurFisik,
        ): void {
            $tugasTerkunci = TugasInspeksi::query()
                ->whereKey($tugas->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            $this->pastikanPetugasBerwenang($tugasTerkunci, $petugas);

            $hasilTerbaru = HasilInspeksi::query()
                ->where('tugas_inspeksi_id', $tugasTerkunci->tugas_inspeksi_id)
                ->orderByDesc('nomor_versi')
                ->orderByDesc('hasil_id')
                ->lockForUpdate()
                ->first();

            if ($hasilTerbaru === null
                || (int) $hasilTerbaru->hasil_id !== (int) $hasil->hasil_id) {
                throw new HasilInspeksiTerkunciException(
                    'Hanya foto pada hasil inspeksi aktif yang dapat dihapus.'
                );
            }

            if ($hasilTerbaru->statusHasilEnum() !== StatusHasilInspeksi::DRAFT) {
                throw new HasilInspeksiTerkunciException;
            }

            $mediaTerkunci = BerkasMedia::query()
                ->whereKey($berkasMedia->getKey())
                ->lockForUpdate()
                ->first();

            // Sudah tidak ada: tidak ada yang perlu dihapus.
            if ($mediaTerkunci === null) {
                return;
            }

            $terlampir = DB::table('foto_hasil_inspeksi')
                ->where('hasil_id', $hasilTerbaru->hasil_id)
                ->where('berkas_media_id', $mediaTerkunci->berkas_media_id)
                ->exists();

            if (! $terlampir) {
                throw new InvalidArgumentException(
                    'Foto bukti tidak terlampir pada hasil inspeksi ini.'
                );
            }

            DB::table('foto_hasil_inspeksi')
                ->where('hasil_id', $hasilTerbaru->hasil_id)
                ->where('berkas_media_id', $mediaTerkunci->berkas_media_id)
                ->delete();

            $masihDipakai = DB::table('foto_hasil_inspeksi')
                ->where('berkas_media_id', $mediaTerkunci->berkas_media_id)
                ->exists();

            if (! $masihDipakai) {
                $jalurFisik = (string) $mediaTerkunci->kunci_penyimpanan;
                $mediaTerkunci->delete();
            }
        });

        if ($jalurFisik !== null && $jalurFisik !== '') {
            $disk = Storage::disk('local');

            if ($disk->exists($jalurFisik)) {
                $disk->delete($jalurFisik);
            }
        }
    }

    /**
     * Validasi jenis dan ukuran foto mengikuti aturan modul laporan masyarakat.
     *
     * @param  array<int, UploadedFile>  $fileFoto
     *
     * @throws ValidationException
     */
    private function validasiBerkasFoto(array $fileFoto): void
    {
        $validator = Validator::make(
            ['foto' => $fileFoto],
            [
                'foto' => ['required', 'array', 'max:'.self::MAKSIMAL_FOTO],
                'foto.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            ],
            [
                'foto.required' => 'Minimal satu foto harus dilampirkan.',
                'foto.array' => 'Foto harus dikirim sebagai daftar berkas.',
                'foto.max' => 'Jumlah foto maksimal '.self::MAKSIMAL_FOTO.' berkas.',
                'foto.*.image' => 'Setiap lampiran harus berupa berkas gambar.',
                'foto.*.mimes' => 'Format foto harus JPG, JPEG, PNG, atau WEBP.',
                'foto.*.max' => 'Ukuran setiap foto maksimal 5 MB.',
            ],
        );

        if ($validator->fails()) {
            throw new ValidationException($validator);
        }
    }

    /**
     * Validasi kelengkapan hasil sebelum dikirim. Membaca nilai mentah agar
     * data lama yang tidak dapat di-cast tetap ditolak dengan rapi.
     *
     * @throws InvalidArgumentException
     */
    private function pastikanDataSiapDikirim(HasilInspeksi $hasil): void
    {
        $temuan = trim((string) $hasil->getRawOriginal('temuan'));

        if ($temuan === '') {
            throw new InvalidArgumentException('Temuan hasil inspeksi wajib diisi sebelum dikirim.');
        }

        $kelasMentah = $hasil->getRawOriginal('kelas_keyakinan');
        $kelas = is_string($kelasMentah) ? KelasKeyakinan::dariNilai($kelasMentah) : null;

        if ($kelas === null) {
            throw new InvalidArgumentException('Kelas keyakinan hasil inspeksi tidak valid.');
        }

        $waktuMentah = $hasil->getRawOriginal('diinspeksi_pada');

        if ($waktuMentah === null || trim((string) $waktuMentah) === '') {
            throw new InvalidArgumentException('Waktu inspeksi wajib tersedia sebelum hasil dikirim.');
        }
    }

    /**
     * Hanya Petugas Lapangan aktif yang ditugaskan pada tugas ini yang boleh menulis.
     */
    private function pastikanPetugasBerwenang(TugasInspeksi $tugas, Pengguna $petugas): void
    {
        $berwenang = $petugas->isAktif()
            && $petugas->isPetugasLapangan()
            && (int) $tugas->ditugaskan_kepada === (int) $petugas->pengguna_id;

        if (! $berwenang) {
            throw new AuthorizationException(
                'Hanya Petugas Lapangan aktif yang ditugaskan pada tugas ini yang dapat menyimpan hasil inspeksi.'
            );
        }
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{
     *     temuan: string,
     *     interpretasi: string|null,
     *     kelas_keyakinan: string,
     *     rekomendasi: string|null,
     *     diinspeksi_pada: Carbon,
     *     lokasi: mixed,
     *     lokasi_aksi: 'pertahankan'|'perbarui'|'hapus'
     * }
     */
    private function validasiDataDraf(array $data): array
    {
        $temuan = trim((string) ($data['temuan'] ?? ''));

        if ($temuan === '') {
            throw new InvalidArgumentException('Temuan hasil inspeksi wajib diisi.');
        }

        $kelasKeyakinan = $data['kelas_keyakinan'] ?? null;
        $kelasEnum = $kelasKeyakinan instanceof KelasKeyakinan
            ? $kelasKeyakinan
            : (is_string($kelasKeyakinan) ? KelasKeyakinan::dariNilai($kelasKeyakinan) : null);

        if ($kelasEnum === null) {
            throw new InvalidArgumentException('Kelas keyakinan hasil inspeksi tidak valid.');
        }

        [$lokasiAksi, $lokasi] = $this->validasiLokasi(
            $data['latitude'] ?? null,
            $data['longitude'] ?? null,
            $data['hapus_lokasi'] ?? null,
        );

        return [
            'temuan' => $temuan,
            'interpretasi' => $this->teksOpsional($data['interpretasi'] ?? null),
            'kelas_keyakinan' => $kelasEnum->value,
            'rekomendasi' => $this->teksOpsional($data['rekomendasi'] ?? null),
            'diinspeksi_pada' => $this->parseWaktuInspeksi($data['diinspeksi_pada'] ?? null),
            'lokasi' => $lokasi,
            'lokasi_aksi' => $lokasiAksi,
        ];
    }

    private function parseWaktuInspeksi(mixed $nilai): Carbon
    {
        if ($nilai instanceof DateTimeInterface) {
            return Carbon::instance($nilai);
        }

        if (is_string($nilai) && trim($nilai) !== '') {
            try {
                return Carbon::parse($nilai);
            } catch (Throwable) {
                // Diteruskan sebagai galat validasi di bawah.
            }
        }

        throw new InvalidArgumentException('Waktu inspeksi wajib diisi dengan format tanggal yang valid.');
    }

    private function teksOpsional(mixed $nilai): ?string
    {
        if ($nilai === null) {
            return null;
        }

        $teks = trim((string) $nilai);

        return $teks === '' ? null : $teks;
    }

    /**
     * Tentukan aksi koordinat: pertahankan (tidak dikirim), perbarui (keduanya
     * valid), atau hapus (hapus_lokasi = true). Hanya satu koordinat ditolak.
     *
     * @return array{0: 'pertahankan'|'perbarui'|'hapus', 1: mixed}
     */
    private function validasiLokasi(mixed $latitude, mixed $longitude, mixed $hapusLokasi): array
    {
        $hapus = $this->parseBooleanOpsional($hapusLokasi, 'hapus_lokasi');

        $adaLatitude = $latitude !== null && $latitude !== '';
        $adaLongitude = $longitude !== null && $longitude !== '';

        if ($hapus && ($adaLatitude || $adaLongitude)) {
            throw new InvalidArgumentException('hapus_lokasi tidak boleh digabung dengan latitude/longitude.');
        }

        if ($hapus) {
            return ['hapus', null];
        }

        if ($adaLatitude !== $adaLongitude) {
            throw new InvalidArgumentException('Latitude dan longitude harus diisi bersamaan.');
        }

        if (! $adaLatitude) {
            return ['pertahankan', null];
        }

        if (! is_numeric($latitude) || ! is_numeric($longitude)) {
            throw new InvalidArgumentException('Latitude dan longitude harus berupa angka.');
        }

        $lat = (float) $latitude;
        $lng = (float) $longitude;

        if ($lat < -90 || $lat > 90 || $lng < -180 || $lng > 180) {
            throw new InvalidArgumentException('Koordinat berada di luar rentang WGS 84 (latitude -90..90, longitude -180..180).');
        }

        return ['perbarui', LokasiSpasial::ekspresiTitik($lat, $lng)];
    }

    private function parseBooleanOpsional(mixed $nilai, string $nama): bool
    {
        if ($nilai === null) {
            return false;
        }

        $hasil = filter_var($nilai, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);

        if ($hasil === null) {
            throw new InvalidArgumentException("Nilai {$nama} harus berupa boolean.");
        }

        return $hasil;
    }
}
