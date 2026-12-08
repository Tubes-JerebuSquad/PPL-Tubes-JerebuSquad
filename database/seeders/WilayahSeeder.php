<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Data master wilayah awal (hierarki: provinsi > kabupaten). Aman dijalankan berulang kali
 * karena dicocokkan lewat kode_wilayah. Tambahkan wilayah lain di daftar di bawah.
 */
class WilayahSeeder extends Seeder
{
    public function run(): void
    {
        // [kode_wilayah, nama_wilayah, tingkat_wilayah, kode induk]
        $daftar = [
            ['32', 'Jawa Barat', 'PROVINSI', null],
            ['3201', 'Kabupaten Bogor', 'KABUPATEN', '32'],
            ['3202', 'Kabupaten Sukabumi', 'KABUPATEN', '32'],
            ['3203', 'Kabupaten Cianjur', 'KABUPATEN', '32'],
        ];

        foreach ($daftar as [$kode, $nama, $tingkat, $kodeInduk]) {
            $indukId = $kodeInduk === null
                ? null
                : DB::table('wilayah')->where('kode_wilayah', $kodeInduk)->value('wilayah_id');

            if (DB::table('wilayah')->where('kode_wilayah', $kode)->exists()) {
                continue;
            }

            DB::table('wilayah')->insert([
                'wilayah_induk_id' => $indukId,
                'kode_wilayah' => $kode,
                'nama_wilayah' => $nama,
                'tingkat_wilayah' => $tingkat,
                'is_aktif' => true,
                'dibuat_pada' => now(),
            ]);
        }
    }
}