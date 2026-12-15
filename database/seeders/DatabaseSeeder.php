$p = Join-Path (Get-Location).Path "database\seeders\DatabaseSeeder.php"
$isi = @'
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
'@
[System.IO.File]::WriteAllText($p, $isi, (New-Object System.Text.UTF8Encoding($false)))
Test-Path database\seeders\TitikPanasSeeder.php