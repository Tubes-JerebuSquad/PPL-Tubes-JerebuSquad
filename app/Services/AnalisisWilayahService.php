<?php

namespace App\Services;

use App\Enums\KategoriLaporan;
use App\Enums\StatusKebaruan;
use App\Enums\StatusKegiatan;
use App\Enums\StatusLaporan;
use App\Models\SumberData;
use App\Support\LokasiSpasial;
use App\Support\RekapLaporan;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Layanan agregasi dan analisis spasial per wilayah (PBI-07 / FR-07).
 *
 * Seluruh keluaran bersifat indikasi awal untuk ditinjau Pengawas dan
 * tidak mengekspose identitas pribadi pelapor pada data peta maupun ringkasan.
 */
class AnalisisWilayahService
{
    public const CATATAN_INDIKASI = 'Data dan sebaran peta merupakan indikasi awal untuk ditinjau, bukan bukti atau keputusan otomatis bahwa deforestasi atau kebakaran telah terjadi.';

    /**
     * Validasi parameter filter dari query string.
     *
     * @return array{wilayah_id: ?int, dari: ?string, sampai: ?string}
     */
    public function validasiFilter(Request $request): array
    {
        $data = $request->validate([
            'wilayah_id' => ['nullable', 'integer', 'exists:wilayah,wilayah_id'],
            'dari' => ['nullable', 'date'],
            'sampai' => ['nullable', 'date', 'after_or_equal:dari'],
        ], [
            'wilayah_id.exists' => 'Wilayah yang dipilih tidak ditemukan.',
            'dari.date' => 'Tanggal mulai tidak valid.',
            'sampai.date' => 'Tanggal akhir tidak valid.',
            'sampai.after_or_equal' => 'Tanggal akhir tidak boleh lebih kecil dari tanggal mulai.',
        ]);

        return [
            'wilayah_id' => isset($data['wilayah_id']) && $data['wilayah_id'] !== '' ? (int) $data['wilayah_id'] : null,
            'dari' => ! empty($data['dari']) ? (string) $data['dari'] : null,
            'sampai' => ! empty($data['sampai']) ? (string) $data['sampai'] : null,
        ];
    }

    /**
     * Daftar wilayah aktif tersusun secara hierarkis (Provinsi -> Kab/Kota -> Kec/Desa).
     *
     * @return array<int, array{wilayah_id: int, wilayah_induk_id: ?int, nama_wilayah: string, tingkat_wilayah: ?string, kedalaman: int, label_hierarki: string, jalur: string}>
     */
    public function opsiWilayahHierarkis(): array
    {
        $semua = DB::table('wilayah')
            ->where('is_aktif', true)
            ->orderBy('nama_wilayah')
            ->get(['wilayah_id', 'wilayah_induk_id', 'nama_wilayah', 'tingkat_wilayah']);

        $byParent = $semua->groupBy(fn ($item) => $item->wilayah_induk_id ?? 0);
        $idsAktif = $semua->pluck('wilayah_id')->map(fn ($id) => (int) $id)->all();

        $hasil = [];
        $terkunjungi = [];

        $telusur = function (int $indukKey, int $kedalaman, array $jalur) use (&$telusur, &$hasil, &$terkunjungi, $byParent): void {
            /** @var Collection<int, object> $anak */
            $anak = $byParent->get($indukKey, collect());

            foreach ($anak as $item) {
                $id = (int) $item->wilayah_id;
                if (isset($terkunjungi[$id])) {
                    continue;
                }
                $terkunjungi[$id] = true;

                $jalurBaru = array_merge($jalur, [$item->nama_wilayah]);
                $prefiks = $kedalaman > 0 ? str_repeat('— ', $kedalaman) : '';

                $hasil[] = [
                    'wilayah_id' => $id,
                    'wilayah_induk_id' => $item->wilayah_induk_id !== null ? (int) $item->wilayah_induk_id : null,
                    'nama_wilayah' => (string) $item->nama_wilayah,
                    'tingkat_wilayah' => $item->tingkat_wilayah !== null ? (string) $item->tingkat_wilayah : null,
                    'kedalaman' => $kedalaman,
                    'label_hierarki' => $prefiks . $item->nama_wilayah,
                    'jalur' => implode(' / ', $jalurBaru),
                ];

                $telusur($id, $kedalaman + 1, $jalurBaru);
            }
        };

        $telusur(0, 0, []);

        // Sertakan simpul yatim (induknya tidak aktif / terhapus) agar tetap dapat dipilih.
        foreach ($semua as $item) {
            $id = (int) $item->wilayah_id;
            if (! isset($terkunjungi[$id])) {
                $terkunjungi[$id] = true;
                $hasil[] = [
                    'wilayah_id' => $id,
                    'wilayah_induk_id' => $item->wilayah_induk_id !== null && in_array((int) $item->wilayah_induk_id, $idsAktif, true)
                        ? (int) $item->wilayah_induk_id
                        : null,
                    'nama_wilayah' => (string) $item->nama_wilayah,
                    'tingkat_wilayah' => $item->tingkat_wilayah !== null ? (string) $item->tingkat_wilayah : null,
                    'kedalaman' => 0,
                    'label_hierarki' => (string) $item->nama_wilayah,
                    'jalur' => (string) $item->nama_wilayah,
                ];
            }
        }

        return $hasil;
    }

    /**
     * Bangun seluruh ringkasan agregat, GeoJSON layer, dan metadata sumber data.
     *
     * @param  array{wilayah_id: ?int, dari: ?string, sampai: ?string}  $filter
     * @return array<string, mixed>
     */
    public function bangunAnalisis(array $filter): array
    {
        $wilayahIds = ! empty($filter['wilayah_id'])
            ? RekapLaporan::wilayahTurunan((int) $filter['wilayah_id'])
            : null;

        $namaWilayahTerpilih = null;
        if (! empty($filter['wilayah_id'])) {
            $namaWilayahTerpilih = DB::table('wilayah')
                ->where('wilayah_id', (int) $filter['wilayah_id'])
                ->value('nama_wilayah');
        }

        $dataKawasan = $this->ambilKawasanDanBatas($wilayahIds);
        $dataLaporan = $this->ambilRingkasanLaporan($wilayahIds, $filter['dari'], $filter['sampai']);
        $dataTitikPanas = $this->ambilTitikPanas($wilayahIds, $filter['dari'], $filter['sampai']);
        $dataKegiatan = $this->ambilKegiatanKonservasi($wilayahIds, $filter['dari'], $filter['sampai']);
        $metadata = $this->ambilMetadataSumber();

        $totalLaporan = (int) $dataLaporan['total'];
        $totalTitikPanas = (int) $dataTitikPanas['total'];
        $totalKawasanAktif = (int) $dataKawasan['total'];
        $totalKegiatan = (int) $dataKegiatan['total'];

        return [
            'filter' => [
                'wilayah_id' => $filter['wilayah_id'],
                'nama_wilayah' => $namaWilayahTerpilih,
                'dari' => $filter['dari'],
                'sampai' => $filter['sampai'],
                'jumlah_wilayah_cakupan' => $wilayahIds !== null ? count($wilayahIds) : null,
            ],
            'ringkasan' => [
                'total_laporan' => $totalLaporan,
                'laporan_per_status' => $dataLaporan['per_status'],
                'laporan_per_kategori' => $dataLaporan['per_kategori'],
                'total_titik_panas' => $totalTitikPanas,
                'total_kawasan_aktif' => $totalKawasanAktif,
                'kawasan_berbatas' => (int) $dataKawasan['berbatas'],
                'total_luas_ha' => (float) $dataKawasan['total_luas_ha'],
                'total_kegiatan' => $totalKegiatan,
                'kegiatan_per_status' => $dataKegiatan['per_status'],
                'realisasi_kegiatan' => $dataKegiatan['realisasi'],
            ],
            'geojson' => [
                'batas_kawasan' => $dataKawasan['geojson'],
                'titik_panas' => $dataTitikPanas['geojson'],
                'laporan' => $dataLaporan['geojson'],
                'kegiatan' => $dataKegiatan['geojson'],
            ],
            'metadata' => $metadata,
            'kosong' => ($totalLaporan + $totalTitikPanas + $totalKawasanAktif + $totalKegiatan) === 0,
        ];
    }

    /**
     * Ringkasan laporan dan titik lokasi laporan (tanpa identitas pribadi pelapor).
     *
     * @param  array<int, int>|null  $wilayahIds
     * @return array{total: int, per_status: array<int, array<string, mixed>>, per_kategori: array<int, array<string, mixed>>, geojson: array<string, mixed>}
     */
    private function ambilRingkasanLaporan(?array $wilayahIds, ?string $dari, ?string $sampai): array
    {
        if (! Schema::hasTable('laporan')) {
            return [
                'total' => 0,
                'per_status' => $this->normalisasiStatusLaporan([]),
                'per_kategori' => $this->normalisasiKategoriLaporan([]),
                'geojson' => ['type' => 'FeatureCollection', 'features' => []],
            ];
        }

        $base = function () use ($wilayahIds, $dari, $sampai): Builder {
            $q = DB::table('laporan');

            if ($wilayahIds !== null) {
                $q->whereIn('laporan.wilayah_id', $wilayahIds);
            }

            if ($dari !== null) {
                $q->whereDate('laporan.dibuat_pada', '>=', $dari);
            }

            if ($sampai !== null) {
                $q->whereDate('laporan.dibuat_pada', '<=', $sampai);
            }

            return $q;
        };

        $rawStatus = $base()
            ->selectRaw('UPPER(laporan.status_laporan) as status, COUNT(*) as total')
            ->groupByRaw('UPPER(laporan.status_laporan)')
            ->pluck('total', 'status')
            ->map(fn ($v) => (int) $v)
            ->all();

        $rawKategori = $base()
            ->selectRaw('LOWER(laporan.kategori) as kategori, COUNT(*) as total')
            ->groupByRaw('LOWER(laporan.kategori)')
            ->pluck('total', 'kategori')
            ->map(fn ($v) => (int) $v)
            ->all();

        $total = array_sum($rawStatus);

        $fitur = [];
        $driver = DB::getDriverName();

        $queryPeta = $base()
            ->leftJoin('wilayah', 'wilayah.wilayah_id', '=', 'laporan.wilayah_id')
            ->leftJoin('kawasan', 'kawasan.kawasan_id', '=', 'laporan.kawasan_id')
            ->select([
                'laporan.laporan_id',
                'laporan.kode_laporan',
                'laporan.kategori',
                'laporan.status_laporan',
                'laporan.insiden_pada',
                'laporan.dibuat_pada',
                'wilayah.nama_wilayah',
                'kawasan.nama_kawasan',
            ]);

        if ($driver === 'pgsql') {
            $queryPeta->selectRaw('ST_AsGeoJSON(laporan.lokasi) as geom_json');
        } else {
            $queryPeta->addSelect('laporan.lokasi');
        }

        // Batasi titik yang dikirim ke peta bila sangat banyak untuk menjaga responsivitas NF-01.
        $barisLaporan = $queryPeta
            ->orderByDesc('laporan.dibuat_pada')
            ->limit(2500)
            ->get();

        foreach ($barisLaporan as $row) {
            $geometry = $this->parseGeometry($row, $driver);
            if ($geometry === null) {
                continue;
            }

            $statusEnum = StatusLaporan::dariNilai($row->status_laporan);
            $kategoriEnum = KategoriLaporan::dariNilai($row->kategori);

            // Sengaja tidak menyertakan pelapor_id, nama_pelapor, email, atau nomor telepon.
            $fitur[] = [
                'type' => 'Feature',
                'geometry' => $geometry,
                'properties' => [
                    'id' => (int) $row->laporan_id,
                    'kode' => (string) $row->kode_laporan,
                    'kategori' => (string) $row->kategori,
                    'label_kategori' => $kategoriEnum?->label() ?? Str::headline((string) $row->kategori),
                    'status' => $statusEnum?->value ?? strtoupper((string) $row->status_laporan),
                    'label_status' => $statusEnum?->label() ?? RekapLaporan::labelStatus($row->status_laporan),
                    'variant' => $statusEnum?->variant() ?? 'neutral',
                    'nama_wilayah' => $row->nama_wilayah,
                    'nama_kawasan' => $row->nama_kawasan,
                    'waktu' => $row->insiden_pada ?? $row->dibuat_pada,
                ],
            ];
        }

        return [
            'total' => $total,
            'per_status' => $this->normalisasiStatusLaporan($rawStatus),
            'per_kategori' => $this->normalisasiKategoriLaporan($rawKategori),
            'geojson' => [
                'type' => 'FeatureCollection',
                'features' => $fitur,
            ],
        ];
    }

    /**
     * Cakupan kawasan aktif dan versi geometri batas terbaru yang valid.
     *
     * @param  array<int, int>|null  $wilayahIds
     * @return array{total: int, berbatas: int, total_luas_ha: float, geojson: array<string, mixed>}
     */
    private function ambilKawasanDanBatas(?array $wilayahIds): array
    {
        if (! Schema::hasTable('kawasan')) {
            return [
                'total' => 0,
                'berbatas' => 0,
                'total_luas_ha' => 0.0,
                'geojson' => ['type' => 'FeatureCollection', 'features' => []],
            ];
        }

        $qKawasan = DB::table('kawasan')->where('kawasan.is_aktif', true);
        if ($wilayahIds !== null) {
            $qKawasan->whereIn('kawasan.wilayah_id', $wilayahIds);
        }

        $totalKawasan = (int) $qKawasan->count();
        $fitur = [];
        $totalLuasHa = 0.0;
        $kawasanBerbatas = 0;

        if (Schema::hasTable('batas_kawasan')) {
            $driver = DB::getDriverName();

            $qBatas = DB::table('kawasan')
                ->join('batas_kawasan', 'batas_kawasan.kawasan_id', '=', 'kawasan.kawasan_id')
                ->leftJoin('wilayah', 'wilayah.wilayah_id', '=', 'kawasan.wilayah_id')
                ->leftJoin('sumber_data', 'sumber_data.sumber_id', '=', 'batas_kawasan.sumber_id')
                ->where('kawasan.is_aktif', true)
                ->whereRaw("UPPER(batas_kawasan.status_validasi) = 'VALID'")
                ->whereRaw(
                    "batas_kawasan.nomor_versi = (
                        SELECT MAX(b2.nomor_versi)
                        FROM batas_kawasan AS b2
                        WHERE b2.kawasan_id = kawasan.kawasan_id
                          AND UPPER(b2.status_validasi) = 'VALID'
                    )"
                )
                ->select([
                    'kawasan.kawasan_id',
                    'kawasan.nama_kawasan',
                    'kawasan.jenis_kawasan',
                    'kawasan.status_kawasan',
                    'wilayah.nama_wilayah',
                    'batas_kawasan.nomor_versi',
                    'batas_kawasan.kode_crs',
                    'batas_kawasan.status_validasi',
                    'sumber_data.nama_sumber as sumber_nama',
                ]);

            if ($wilayahIds !== null) {
                $qBatas->whereIn('kawasan.wilayah_id', $wilayahIds);
            }

            if ($driver === 'pgsql') {
                $qBatas->selectRaw('ST_AsGeoJSON(batas_kawasan.data_geometri) as geom_json')
                    ->selectRaw('ROUND((ST_Area(batas_kawasan.data_geometri::geography) / 10000.0)::numeric, 2) as luas_ha');
            } else {
                $qBatas->addSelect('batas_kawasan.data_geometri as geom_json')
                    ->selectRaw('0 as luas_ha');
            }

            $baris = $qBatas->orderBy('kawasan.nama_kawasan')->get();
            $kawasanBerbatas = $baris->count();

            foreach ($baris as $row) {
                $luasHa = $row->luas_ha !== null ? (float) $row->luas_ha : 0.0;
                $totalLuasHa += $luasHa;

                $geometry = is_string($row->geom_json) ? json_decode($row->geom_json, true) : null;
                if (! is_array($geometry) || empty($geometry['type'])) {
                    continue;
                }

                $fitur[] = [
                    'type' => 'Feature',
                    'geometry' => $geometry,
                    'properties' => [
                        'kawasan_id' => (int) $row->kawasan_id,
                        'nama_kawasan' => (string) $row->nama_kawasan,
                        'jenis_kawasan' => (string) $row->jenis_kawasan,
                        'status_kawasan' => (string) $row->status_kawasan,
                        'nama_wilayah' => $row->nama_wilayah,
                        'nomor_versi' => (int) $row->nomor_versi,
                        'kode_crs' => (string) $row->kode_crs,
                        'luas_ha' => round($luasHa, 2),
                        'sumber_nama' => $row->sumber_nama,
                    ],
                ];
            }
        }

        return [
            'total' => $totalKawasan,
            'berbatas' => $kawasanBerbatas,
            'total_luas_ha' => round($totalLuasHa, 2),
            'geojson' => [
                'type' => 'FeatureCollection',
                'features' => $fitur,
            ],
        ];
    }

    /**
     * Sebaran titik panas dengan spatial intersection (ST_Intersects) terhadap batas kawasan terbaru yang valid.
     *
     * @param  array<int, int>|null  $wilayahIds
     * @return array{total: int, geojson: array<string, mixed>}
     */
    private function ambilTitikPanas(?array $wilayahIds, ?string $dari, ?string $sampai): array
    {
        if (! Schema::hasTable('titik_panas')) {
            return [
                'total' => 0,
                'geojson' => ['type' => 'FeatureCollection', 'features' => []],
            ];
        }

        $driver = DB::getDriverName();

        $buatQuery = function () use ($wilayahIds, $dari, $sampai, $driver): Builder {
            $q = DB::table('titik_panas')
                ->leftJoin('sumber_data', 'sumber_data.sumber_id', '=', 'titik_panas.sumber_id');

            if ($dari !== null) {
                $q->whereRaw('COALESCE(DATE(titik_panas.terdeteksi_pada), DATE(titik_panas.pertama_diimpor_pada)) >= ?', [$dari]);
            }

            if ($sampai !== null) {
                $q->whereRaw('COALESCE(DATE(titik_panas.terdeteksi_pada), DATE(titik_panas.pertama_diimpor_pada)) <= ?', [$sampai]);
            }

            if ($wilayahIds !== null) {
                if ($driver === 'pgsql' && Schema::hasTable('batas_kawasan') && Schema::hasTable('kawasan')) {
                    $q->whereExists(function ($sub) use ($wilayahIds): void {
                        $sub->selectRaw('1')
                            ->from('batas_kawasan')
                            ->join('kawasan', 'kawasan.kawasan_id', '=', 'batas_kawasan.kawasan_id')
                            ->where('kawasan.is_aktif', true)
                            ->whereIn('kawasan.wilayah_id', $wilayahIds)
                            ->whereRaw("UPPER(batas_kawasan.status_validasi) = 'VALID'")
                            ->whereRaw(
                                "batas_kawasan.nomor_versi = (
                                    SELECT MAX(b2.nomor_versi)
                                    FROM batas_kawasan AS b2
                                    WHERE b2.kawasan_id = kawasan.kawasan_id
                                      AND UPPER(b2.status_validasi) = 'VALID'
                                )"
                            )
                            ->whereRaw('ST_Intersects(titik_panas.lokasi, batas_kawasan.data_geometri)');
                    });
                } else {
                    // Tanpa PostGIS, filter spasial wilayah tidak dapat dihitung dengan ST_Intersects.
                    $q->whereRaw('1 = 0');
                }
            }

            return $q;
        };

        $total = (int) $buatQuery()->count();

        $qPeta = $buatQuery()
            ->select([
                'titik_panas.titik_panas_id',
                'titik_panas.id_rekaman_eksternal',
                'titik_panas.terdeteksi_pada',
                'titik_panas.nilai_keyakinan',
                'sumber_data.nama_sumber',
            ]);

        if ($driver === 'pgsql') {
            $qPeta->selectRaw('ST_AsGeoJSON(titik_panas.lokasi) as geom_json');
            if (Schema::hasTable('batas_kawasan') && Schema::hasTable('kawasan')) {
                $qPeta->selectRaw(
                    "(SELECT k.nama_kawasan
                      FROM batas_kawasan bk
                      JOIN kawasan k ON k.kawasan_id = bk.kawasan_id
                      WHERE k.is_aktif = true
                        AND UPPER(bk.status_validasi) = 'VALID'
                        AND bk.nomor_versi = (
                            SELECT MAX(b2.nomor_versi) FROM batas_kawasan b2
                            WHERE b2.kawasan_id = k.kawasan_id AND UPPER(b2.status_validasi) = 'VALID'
                        )
                        AND ST_Intersects(titik_panas.lokasi, bk.data_geometri)
                      ORDER BY k.nama_kawasan
                      LIMIT 1) as nama_kawasan"
                );
            }
        } else {
            $qPeta->addSelect('titik_panas.lokasi')
                ->selectRaw('NULL as nama_kawasan');
        }

        $baris = $qPeta
            ->orderByDesc('titik_panas.terdeteksi_pada')
            ->limit(2500)
            ->get();

        $fitur = [];
        foreach ($baris as $row) {
            $geometry = $this->parseGeometry($row, $driver);
            if ($geometry === null) {
                continue;
            }

            $nilaiKeyakinan = $row->nilai_keyakinan !== null ? (float) $row->nilai_keyakinan : null;
            $kelasKeyakinan = $this->klasifikasiKeyakinanHotspot($nilaiKeyakinan);

            $fitur[] = [
                'type' => 'Feature',
                'geometry' => $geometry,
                'properties' => [
                    'id' => (int) $row->titik_panas_id,
                    'kode' => $row->id_rekaman_eksternal ?: 'HS-' . $row->titik_panas_id,
                    'sumber' => $row->nama_sumber ?? 'Tidak diketahui',
                    'terdeteksi_pada' => $row->terdeteksi_pada,
                    'nilai_keyakinan' => $nilaiKeyakinan,
                    'kelas_keyakinan' => $kelasKeyakinan['kode'],
                    'label_keyakinan' => $kelasKeyakinan['label'],
                    'nama_kawasan' => $row->nama_kawasan,
                    'catatan' => 'Indikasi awal — perlu verifikasi',
                ],
            ];
        }

        return [
            'total' => $total,
            'geojson' => [
                'type' => 'FeatureCollection',
                'features' => $fitur,
            ],
        ];
    }

    /**
     * Ringkasan kegiatan konservasi/rehabilitasi beserta target vs realisasi (jika tersedia).
     *
     * @param  array<int, int>|null  $wilayahIds
     * @return array{total: int, per_status: array<string, int>, realisasi: array<string, mixed>, geojson: array<string, mixed>}
     */
    private function ambilKegiatanKonservasi(?array $wilayahIds, ?string $dari, ?string $sampai): array
    {
        $kosongStatus = [
            'direncanakan' => 0,
            'berjalan' => 0,
            'selesai' => 0,
            'dibatalkan' => 0,
        ];

        $kosongRealisasi = [
            'jumlah_terukur' => 0,
            'total_area_ha' => null,
            'total_pohon' => null,
            'rata_kelangsungan_hidup' => null,
        ];

        if (! Schema::hasTable('kegiatan_konservasi')) {
            return [
                'total' => 0,
                'per_status' => $kosongStatus,
                'realisasi' => $kosongRealisasi,
                'geojson' => ['type' => 'FeatureCollection', 'features' => []],
            ];
        }

        $base = function () use ($wilayahIds, $dari, $sampai): Builder {
            $q = DB::table('kegiatan_konservasi')
                ->join('kawasan', 'kawasan.kawasan_id', '=', 'kegiatan_konservasi.kawasan_id');

            if ($wilayahIds !== null) {
                $q->whereIn('kawasan.wilayah_id', $wilayahIds);
            }

            if ($dari !== null) {
                $q->whereDate('kegiatan_konservasi.tanggal_selesai', '>=', $dari);
            }

            if ($sampai !== null) {
                $q->whereDate('kegiatan_konservasi.tanggal_mulai', '<=', $sampai);
            }

            return $q;
        };

        $rawStatus = $base()
            ->selectRaw('UPPER(kegiatan_konservasi.status_kegiatan) as status, COUNT(*) as total')
            ->groupByRaw('UPPER(kegiatan_konservasi.status_kegiatan)')
            ->pluck('total', 'status')
            ->map(fn ($v) => (int) $v)
            ->all();

        $perStatus = [
            'direncanakan' => ($rawStatus['DRAF'] ?? 0) + ($rawStatus['DITERBITKAN'] ?? 0),
            'berjalan' => $rawStatus['BERLANGSUNG'] ?? 0,
            'selesai' => $rawStatus['SELESAI'] ?? 0,
            'dibatalkan' => $rawStatus['DIBATALKAN'] ?? 0,
        ];

        $total = array_sum($rawStatus);

        $realisasi = $kosongRealisasi;
        $adaHasil = Schema::hasTable('hasil_kegiatan');

        if ($adaHasil && $total > 0) {
            $kegiatanIds = $base()->pluck('kegiatan_konservasi.kegiatan_id')->all();

            if ($kegiatanIds !== []) {
                $agregatHasil = DB::table('hasil_kegiatan as hk')
                    ->whereIn('hk.kegiatan_id', $kegiatanIds)
                    ->whereRaw(
                        'hk.nomor_versi = (
                            SELECT MAX(hk2.nomor_versi)
                            FROM hasil_kegiatan as hk2
                            WHERE hk2.kegiatan_id = hk.kegiatan_id
                        )'
                    )
                    ->selectRaw('COUNT(*) as jumlah_terukur')
                    ->selectRaw('SUM(hk.area_terealisasi) as total_area_ha')
                    ->selectRaw('SUM(hk.jumlah_pohon) as total_pohon')
                    ->selectRaw('AVG(hk.tingkat_kelangsungan_hidup) as rata_kelangsungan_hidup')
                    ->first();

                if ($agregatHasil && (int) $agregatHasil->jumlah_terukur > 0) {
                    $realisasi = [
                        'jumlah_terukur' => (int) $agregatHasil->jumlah_terukur,
                        'total_area_ha' => $agregatHasil->total_area_ha !== null ? round((float) $agregatHasil->total_area_ha, 2) : null,
                        'total_pohon' => $agregatHasil->total_pohon !== null ? (int) $agregatHasil->total_pohon : null,
                        'rata_kelangsungan_hidup' => $agregatHasil->rata_kelangsungan_hidup !== null ? round((float) $agregatHasil->rata_kelangsungan_hidup, 1) : null,
                    ];
                }
            }
        }

        $driver = DB::getDriverName();
        $qPeta = $base()
            ->leftJoin('wilayah', 'wilayah.wilayah_id', '=', 'kawasan.wilayah_id')
            ->select([
                'kegiatan_konservasi.kegiatan_id',
                'kegiatan_konservasi.nama_kegiatan',
                'kegiatan_konservasi.jenis_kegiatan',
                'kegiatan_konservasi.status_kegiatan',
                'kegiatan_konservasi.tanggal_mulai',
                'kegiatan_konservasi.tanggal_selesai',
                'kegiatan_konservasi.deskripsi_target',
                'kawasan.nama_kawasan',
                'wilayah.nama_wilayah',
            ]);

        if ($driver === 'pgsql') {
            $geomParts = [];
            if ($adaHasil) {
                $geomParts[] = "(SELECT hk.lokasi FROM hasil_kegiatan hk
                    WHERE hk.kegiatan_id = kegiatan_konservasi.kegiatan_id AND hk.lokasi IS NOT NULL
                    ORDER BY hk.nomor_versi DESC LIMIT 1)";
            }
            if (Schema::hasTable('batas_kawasan')) {
                $geomParts[] = "(SELECT ST_PointOnSurface(bk.data_geometri) FROM batas_kawasan bk
                    WHERE bk.kawasan_id = kawasan.kawasan_id AND UPPER(bk.status_validasi) = 'VALID'
                    ORDER BY bk.nomor_versi DESC LIMIT 1)";
            }

            if ($geomParts !== []) {
                $qPeta->selectRaw('ST_AsGeoJSON(COALESCE(' . implode(', ', $geomParts) . ')) as geom_json');
            } else {
                $qPeta->selectRaw('NULL as geom_json');
            }
        } else {
            $qPeta->selectRaw('NULL as geom_json');
        }

        if ($adaHasil) {
            $qPeta->selectRaw('(SELECT hk.area_terealisasi FROM hasil_kegiatan hk WHERE hk.kegiatan_id = kegiatan_konservasi.kegiatan_id ORDER BY hk.nomor_versi DESC LIMIT 1) as area_terealisasi')
                ->selectRaw('(SELECT hk.jumlah_pohon FROM hasil_kegiatan hk WHERE hk.kegiatan_id = kegiatan_konservasi.kegiatan_id ORDER BY hk.nomor_versi DESC LIMIT 1) as jumlah_pohon');
        } else {
            $qPeta->selectRaw('NULL as area_terealisasi')
                ->selectRaw('NULL as jumlah_pohon');
        }

        $baris = $qPeta->orderByDesc('kegiatan_konservasi.tanggal_mulai')->limit(1000)->get();
        $fitur = [];

        foreach ($baris as $row) {
            $geometry = is_string($row->geom_json) ? json_decode($row->geom_json, true) : null;
            if (! is_array($geometry) || empty($geometry['type'])) {
                continue;
            }

            $statusEnum = StatusKegiatan::tryFrom(strtoupper((string) $row->status_kegiatan));

            $fitur[] = [
                'type' => 'Feature',
                'geometry' => $geometry,
                'properties' => [
                    'kegiatan_id' => (int) $row->kegiatan_id,
                    'nama_kegiatan' => (string) $row->nama_kegiatan,
                    'jenis_kegiatan' => (string) $row->jenis_kegiatan,
                    'status_kegiatan' => (string) $row->status_kegiatan,
                    'label_status' => $statusEnum?->label() ?? Str::headline((string) $row->status_kegiatan),
                    'tanggal_mulai' => $row->tanggal_mulai,
                    'tanggal_selesai' => $row->tanggal_selesai,
                    'nama_kawasan' => $row->nama_kawasan,
                    'nama_wilayah' => $row->nama_wilayah,
                    'deskripsi_target' => $row->deskripsi_target,
                    'area_terealisasi' => $row->area_terealisasi !== null ? (float) $row->area_terealisasi : null,
                    'jumlah_pohon' => $row->jumlah_pohon !== null ? (int) $row->jumlah_pohon : null,
                ],
            ];
        }

        return [
            'total' => $total,
            'per_status' => $perStatus,
            'realisasi' => $realisasi,
            'geojson' => [
                'type' => 'FeatureCollection',
                'features' => $fitur,
            ],
        ];
    }

    /**
     * Metadata sumber data dan status sinkronisasi terakhir (sumber_data & log_sinkronisasi).
     *
     * @return array<string, mixed>
     */
    private function ambilMetadataSumber(): array
    {
        if (! Schema::hasTable('sumber_data')) {
            return [
                'sumber' => [],
                'terakhir_diperbarui' => null,
                'ada_data_usang' => false,
                'catatan_indikasi' => self::CATATAN_INDIKASI,
            ];
        }

        $sumberList = SumberData::query()
            ->where(function ($q): void {
                $q->where('is_aktif', true)
                    ->orWhereHas('titikPanas')
                    ->orWhereHas('batasKawasan')
                    ->orWhereHas('kawasan');
            })
            ->orderByDesc('terakhir_diambil_pada')
            ->orderBy('nama_sumber')
            ->get();

        $logTerbaru = collect();
        if (Schema::hasTable('log_sinkronisasi') && $sumberList->isNotEmpty()) {
            $sumberIds = $sumberList->pluck('sumber_id')->all();
            $logTerbaru = DB::table('log_sinkronisasi as ls')
                ->whereIn('ls.sumber_id', $sumberIds)
                ->whereRaw(
                    'ls.log_sinkronisasi_id = (
                        SELECT MAX(ls2.log_sinkronisasi_id)
                        FROM log_sinkronisasi as ls2
                        WHERE ls2.sumber_id = ls.sumber_id
                    )'
                )
                ->get()
                ->keyBy('sumber_id');
        }

        $terakhirGlobal = null;
        $adaUsang = false;
        $hasilSumber = [];

        foreach ($sumberList as $sumber) {
            $log = $logTerbaru->get($sumber->sumber_id);
            $statusEnum = $sumber->statusKebaruanEnum();
            $isUsang = $statusEnum === StatusKebaruan::STALE || $sumber->perluKonfirmasiKebaruan();

            if ($isUsang) {
                $adaUsang = true;
            }

            $waktuSumber = $sumber->terakhir_diambil_pada;
            if ($log && ! empty($log->diselesaikan_pada)) {
                $waktuLog = Carbon::parse($log->diselesaikan_pada);
                if ($waktuSumber === null || $waktuLog->gt($waktuSumber)) {
                    $waktuSumber = $waktuLog;
                }
            }

            if ($waktuSumber !== null && ($terakhirGlobal === null || $waktuSumber->gt($terakhirGlobal))) {
                $terakhirGlobal = $waktuSumber;
            }

            $hasilSumber[] = [
                'sumber_id' => (int) $sumber->sumber_id,
                'nama_sumber' => (string) $sumber->nama_sumber,
                'nama_penyedia' => (string) $sumber->nama_penyedia,
                'status_kebaruan' => $isUsang ? StatusKebaruan::STALE->value : $statusEnum->value,
                'label_kebaruan' => $isUsang ? 'Peringatan Data Usang' : $statusEnum->labelSingkat(),
                'is_usang' => $isUsang,
                'status_sinkronisasi' => $log->status_sinkronisasi ?? null,
                'terakhir_diperbarui' => $waktuSumber?->toIso8601String(),
                'terakhir_diperbarui_label' => $waktuSumber?->translatedFormat('d M Y H:i') . ($waktuSumber ? ' WIB' : ''),
            ];
        }

        return [
            'sumber' => $hasilSumber,
            'terakhir_diperbarui' => $terakhirGlobal?->toIso8601String(),
            'terakhir_diperbarui_label' => $terakhirGlobal ? $terakhirGlobal->translatedFormat('d M Y H:i') . ' WIB' : null,
            'ada_data_usang' => $adaUsang,
            'catatan_indikasi' => self::CATATAN_INDIKASI,
        ];
    }

    /**
     * @param  array<string, int>  $raw
     * @return array<int, array{kode: string, label: string, jumlah: int, variant: string}>
     */
    private function normalisasiStatusLaporan(array $raw): array
    {
        $perluPerbaikan = ($raw['DIKEMBALIKAN'] ?? 0) + ($raw['PERLU_PERBAIKAN'] ?? 0);
        $draf = ($raw['DRAFT'] ?? 0) + ($raw['DRAF'] ?? 0);

        $urutan = [
            [
                'kode' => 'MENUNGGU_VERIFIKASI',
                'label' => 'Baru / Menunggu Verifikasi',
                'jumlah' => $raw['MENUNGGU_VERIFIKASI'] ?? 0,
                'variant' => 'info',
            ],
            [
                'kode' => 'DIKEMBALIKAN',
                'label' => 'Perlu Perbaikan',
                'jumlah' => $perluPerbaikan,
                'variant' => 'warning',
            ],
            [
                'kode' => 'DIVERIFIKASI',
                'label' => 'Diverifikasi',
                'jumlah' => $raw['DIVERIFIKASI'] ?? 0,
                'variant' => 'success',
            ],
            [
                'kode' => 'DALAM_INSPEKSI',
                'label' => 'Dalam Inspeksi',
                'jumlah' => $raw['DALAM_INSPEKSI'] ?? 0,
                'variant' => 'info',
            ],
            [
                'kode' => 'SELESAI',
                'label' => 'Selesai',
                'jumlah' => $raw['SELESAI'] ?? 0,
                'variant' => 'success',
            ],
            [
                'kode' => 'DITOLAK',
                'label' => 'Ditolak',
                'jumlah' => $raw['DITOLAK'] ?? 0,
                'variant' => 'danger',
            ],
        ];

        if ($draf > 0) {
            $urutan[] = [
                'kode' => 'DRAFT',
                'label' => 'Draf',
                'jumlah' => $draf,
                'variant' => 'neutral',
            ];
        }

        return $urutan;
    }

    /**
     * @param  array<string, int>  $raw
     * @return array<int, array{kode: string, label: string, jumlah: int}>
     */
    private function normalisasiKategoriLaporan(array $raw): array
    {
        $dasar = [
            'deforestasi' => 'Deforestasi',
            'kebakaran' => 'Kebakaran',
            'alih_fungsi_lahan' => 'Alih Fungsi Lahan',
        ];

        $hasil = [];
        foreach ($dasar as $kode => $label) {
            $hasil[] = [
                'kode' => $kode,
                'label' => $label,
                'jumlah' => (int) ($raw[$kode] ?? 0),
            ];
            unset($raw[$kode]);
        }

        foreach ($raw as $kode => $jumlah) {
            if ($jumlah <= 0) {
                continue;
            }
            $hasil[] = [
                'kode' => (string) $kode,
                'label' => Str::headline((string) $kode),
                'jumlah' => (int) $jumlah,
            ];
        }

        return $hasil;
    }

    /**
     * Klasifikasi indikatif nilai keyakinan numerik titik panas (0–100).
     *
     * @return array{kode: string, label: string}
     */
    private function klasifikasiKeyakinanHotspot(?float $nilai): array
    {
        if ($nilai === null) {
            return ['kode' => 'TIDAK_DIKETAHUI', 'label' => 'Tidak Diketahui'];
        }

        if ($nilai >= 80) {
            return ['kode' => 'TINGGI', 'label' => 'Tinggi'];
        }

        if ($nilai >= 50) {
            return ['kode' => 'SEDANG', 'label' => 'Sedang'];
        }

        return ['kode' => 'RENDAH', 'label' => 'Rendah'];
    }

    /**
     * Ekstrak GeoJSON geometry dari baris query baik pada PostgreSQL (ST_AsGeoJSON) maupun WKT fallback.
     *
     * @return array<string, mixed>|null
     */
    private function parseGeometry(object $row, string $driver): ?array
    {
        if ($driver === 'pgsql' && isset($row->geom_json) && is_string($row->geom_json)) {
            $decoded = json_decode($row->geom_json, true);
            return is_array($decoded) && ! empty($decoded['type']) ? $decoded : null;
        }

        $wkt = $row->lokasi ?? null;
        $koordinat = LokasiSpasial::dariWkt(is_string($wkt) ? $wkt : null);
        if ($koordinat === null) {
            return null;
        }

        return [
            'type' => 'Point',
            'coordinates' => [$koordinat['longitude'], $koordinat['latitude']],
        ];
    }
}
