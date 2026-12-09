<?php

namespace Database\Factories;

use App\Models\SumberData;
use App\Models\TitikPanas;
use App\Support\LokasiSpasial;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TitikPanas>
 */
class TitikPanasFactory extends Factory
{
    protected $model = TitikPanas::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $lat = fake()->latitude(-8.0, 2.0);
        $lng = fake()->longitude(98.0, 118.0);
        $waktu = now('UTC');

        return [
            'sumber_id' => SumberData::factory()->aktif(),
            'id_rekaman_eksternal' => null,
            'lokasi' => LokasiSpasial::ekspresiTitik($lat, $lng),
            'terdeteksi_pada' => $waktu->copy()->subHours(2),
            'nilai_keyakinan' => fake()->randomFloat(3, 50, 100),
            'atribut_titik_panas' => [
                'satelit' => 'VIIRS',
                'wilayah' => 'Kab. Cianjur',
            ],
            'pertama_diimpor_pada' => $waktu,
            'terakhir_diimpor_pada' => $waktu,
            'dibuat_pada' => $waktu,
        ];
    }

    public function padaKoordinat(float $latitude, float $longitude): static
    {
        return $this->state(fn (array $attributes) => [
            'lokasi' => LokasiSpasial::ekspresiTitik($latitude, $longitude),
        ]);
    }
}
