<?php

namespace Database\Seeders;

use App\Enums\StatusKebaruan;
use App\Models\SumberData;
use App\Services\TitikPanasService;
use Illuminate\Database\Seeder;

class TitikPanasSeeder extends Seeder
{
    /**
     * Mengisi contoh titik panas awal (PBI-06) secara idempoten.
     */
    public function run(): void
    {
        $sumberViirs = SumberData::query()
            ->where('is_aktif', true)
            ->orderBy('sumber_id')
            ->first();

        if (! $sumberViirs) {
            return;
        }

        $service = app(TitikPanasService::class);

        $daftarContoh = [
            [
                'sumber_id' => $sumberViirs->sumber_id,
                'id_rekaman_eksternal' => 'DEMO-HS-CIANJUR-01',
                'latitude' => -6.774500,
                'longitude' => 107.098000,
                'terdeteksi_pada' => now('UTC')->subHours(2)->toDateTimeString(),
                'nilai_keyakinan' => 91.500,
                'atribut_titik_panas' => [
                    'judul' => 'Anomali Suhu Hutan Lindung Cianjur',
                    'wilayah' => 'Kab. Cianjur',
                    'satelit' => 'VIIRS Suomi-NPP',
                    'suhu_kecerahan' => '342.4 K',
                    'catatan' => 'Data demo indikasi awal PBI-06.',
                ],
            ],
            [
                'sumber_id' => $sumberViirs->sumber_id,
                'id_rekaman_eksternal' => 'DEMO-HS-BOGOR-02',
                'latitude' => -6.712000,
                'longitude' => 107.015000,
                'terdeteksi_pada' => now('UTC')->subHours(4)->toDateTimeString(),
                'nilai_keyakinan' => 84.250,
                'atribut_titik_panas' => [
                    'judul' => 'Anomali Suhu Zona Penyangga Puncak',
                    'wilayah' => 'Kab. Bogor',
                    'satelit' => 'VIIRS NOAA-20',
                    'suhu_kecerahan' => '337.8 K',
                    'catatan' => 'Data demo indikasi awal PBI-06.',
                ],
            ],
            [
                'sumber_id' => $sumberViirs->sumber_id,
                'id_rekaman_eksternal' => 'DEMO-HS-SUKABUMI-03',
                'latitude' => -6.845000,
                'longitude' => 106.985000,
                'terdeteksi_pada' => now('UTC')->subHours(6)->toDateTimeString(),
                'nilai_keyakinan' => 88.000,
                'atribut_titik_panas' => [
                    'judul' => 'Anomali Suhu Lereng Sukabumi',
                    'wilayah' => 'Kab. Sukabumi',
                    'satelit' => 'VIIRS NOAA-20',
                    'suhu_kecerahan' => '339.1 K',
                    'catatan' => 'Data demo indikasi awal PBI-06.',
                ],
            ],
        ];

        foreach ($daftarContoh as $item) {
            $sudahAda = $sumberViirs->titikPanas()
                ->where('id_rekaman_eksternal', $item['id_rekaman_eksternal'])
                ->exists();

            if (! $sudahAda) {
                $service->simpan($item);
            }
        }

        if ($sumberViirs->statusKebaruanEnum() === StatusKebaruan::UNKNOWN) {
            $service->konfirmasiSegar($sumberViirs);
        }

        $this->command?->info('Seeder contoh titik panas PBI-06 berhasil dijalankan.');
    }
}
