<?php

namespace Database\Factories;

use App\Enums\StatusPendaftaran;
use App\Models\KegiatanKonservasi;
use App\Models\Partisipasi;
use App\Models\Pengguna;
use Illuminate\Database\Eloquent\Factories\Factory;

class PartisipasiFactory extends Factory
{
    protected $model = Partisipasi::class;

    public function definition(): array
    {
        return [
            'kegiatan_id' => KegiatanKonservasi::factory()->diterbitkan(),
            'pengguna_id' => Pengguna::factory(),
            'status_pendaftaran' => StatusPendaftaran::TERDAFTAR->value,
        ];
    }

    public function dibatalkan(): static
    {
        return $this->state(fn (array $attributes) => [
            'status_pendaftaran' => StatusPendaftaran::DIBATALKAN->value,
        ]);
    }
}