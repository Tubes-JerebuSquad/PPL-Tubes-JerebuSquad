<?php

namespace Database\Factories;

use App\Enums\KelasKeyakinan;
use App\Models\HasilInspeksi;
use App\Models\Pengguna;
use App\Models\Peran;
use App\Models\TugasInspeksi;
use App\Support\LokasiSpasial;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<HasilInspeksi>
 */
class HasilInspeksiFactory extends Factory
{
    protected $model = HasilInspeksi::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'tugas_inspeksi_id' => TugasInspeksi::factory(),
            'nomor_versi' => 1,
            'diinspeksi_oleh' => function (array $attributes) {
                if (isset($attributes['tugas_inspeksi_id'])) {
                    $petugasId = TugasInspeksi::query()
                        ->where('tugas_inspeksi_id', $attributes['tugas_inspeksi_id'])
                        ->value('ditugaskan_kepada');

                    if ($petugasId !== null) {
                        return $petugasId;
                    }
                }

                return Pengguna::factory()->create([
                    'peran_id' => Peran::query()->where('nama_peran', 'Petugas Lapangan')->value('peran_id')
                        ?? Peran::factory()->petugasLapangan(),
                ]);
            },
            'diinspeksi_pada' => now(),
            'lokasi' => LokasiSpasial::ekspresiTitik(
                fake()->latitude(-6.0, 2.0),
                fake()->longitude(98.0, 117.0),
            ),
            'temuan' => fake()->paragraph(),
            'interpretasi' => fake()->sentence(),
            'kelas_keyakinan' => KelasKeyakinan::UNCERTAIN->value,
            'rekomendasi' => fake()->sentence(),
            'status_hasil' => HasilInspeksi::STATUS_DRAFT,
            'dibuat_pada' => now(),
        ];
    }

    public function tanpaLokasi(): static
    {
        return $this->state(fn (array $attributes) => [
            'lokasi' => null,
        ]);
    }

    public function versi(int $nomorVersi): static
    {
        return $this->state(fn (array $attributes) => [
            'nomor_versi' => $nomorVersi,
        ]);
    }

    public function keyakinan(KelasKeyakinan $kelas): static
    {
        return $this->state(fn (array $attributes) => [
            'kelas_keyakinan' => $kelas->value,
        ]);
    }
}
