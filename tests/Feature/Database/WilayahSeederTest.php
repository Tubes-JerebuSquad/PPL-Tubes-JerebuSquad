<?php

namespace Tests\Feature\Database;

use Database\Seeders\WilayahSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class WilayahSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeder_wilayah_membuat_hierarki_dan_aman_dijalankan_ulang(): void
    {
        $this->seed(WilayahSeeder::class);
        $this->seed(WilayahSeeder::class);

        $this->assertSame(4, DB::table('wilayah')->count());

        $provinsi = DB::table('wilayah')->where('kode_wilayah', '32')->first();
        $kabupaten = DB::table('wilayah')->where('kode_wilayah', '3201')->first();

        $this->assertNull($provinsi->wilayah_induk_id);
        $this->assertSame($provinsi->wilayah_id, $kabupaten->wilayah_induk_id);
        $this->assertSame('Kabupaten Bogor', $kabupaten->nama_wilayah);
    }
}