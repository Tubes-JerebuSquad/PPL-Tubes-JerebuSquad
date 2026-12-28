<?php

use App\Http\Controllers\Pengawas\AnalisisWilayahController;
use App\Http\Controllers\Pengawas\RealisasiController;
use App\Http\Controllers\Pengawas\KegiatanController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'pengawas'])->prefix('pengawas')->name('pengawas.')->group(function (): void {
    Route::get('analisis-wilayah', [AnalisisWilayahController::class, 'index'])
        ->name('analisis-wilayah.index');
    Route::get('analisis-wilayah/data', [AnalisisWilayahController::class, 'data'])
        ->name('analisis-wilayah.data');

    Route::resource('kegiatan', KegiatanController::class)->except(['destroy']);

    Route::patch('kegiatan/{kegiatan}/batalkan', [KegiatanController::class, 'batalkan'])
        ->name('kegiatan.batalkan');

    Route::post('kegiatan/{kegiatan}/realisasi', [\App\Http\Controllers\Pengawas\RealisasiController::class, 'store'])
    ->name('kegiatan.realisasi.store');

    Route::patch('kegiatan/{kegiatan}/selesai', [RealisasiController::class, 'selesai'])
        ->name('kegiatan.selesai');
});