<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            PeranSeeder::class,
            AdminAwalSeeder::class,
            PenggunaSeeder::class,
            WilayahSeeder::class,
            SumberDataSeeder::class,
            MateriEdukasiSeeder::class,
            TitikPanasSeeder::class,
        ]);
    }
}
