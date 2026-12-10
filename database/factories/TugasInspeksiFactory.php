<?php

namespace Database\Factories;

use App\Models\Laporan;
use App\Models\Pengguna;
use App\Models\Peran;
use App\Models\TugasInspeksi;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TugasInspeksi>
 */
class TugasInspeksiFactory extends Factory
{
    protected $model = TugasInspeksi::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'laporan_id' => Laporan::factory(),
            'ditugaskan_kepada' => fn () => Pengguna::factory()->create([
                'peran_id' => Peran::query()->where('nama_peran', 'Petugas Lapangan')->value('peran_id')
                    ?? Peran::factory()->petugasLapangan(),
            ]),
            'ditugaskan_oleh' => fn () => Pengguna::factory()->create([
                'peran_id' => Peran::query()->where('nama_peran', 'Pengawas')->value('peran_id')
                    ?? Peran::factory()->pengawas(),
            ]),
            'prioritas' => 'SEDANG',
            'tenggat_waktu' => now()->addDays(3),
            'instruksi' => fake()->sentence(),
            'jenis_tindak_lanjut' => 'INSPEKSI_LAPANGAN',
            'status_tugas' => TugasInspeksi::STATUS_ASSIGNED,
            'ditugaskan_pada' => now(),
            'diselesaikan_pada' => null,
        ];
    }

    public function dalamProses(): static
    {
        return $this->state(fn (array $attributes) => [
            'status_tugas' => TugasInspeksi::STATUS_IN_PROGRESS,
        ]);
    }

    public function untukPetugas(Pengguna $petugas): static
    {
        return $this->state(fn (array $attributes) => [
            'ditugaskan_kepada' => $petugas->pengguna_id,
        ]);
    }
}
