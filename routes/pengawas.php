<?php

use App\Http\Controllers\Pengawas\AnalisisWilayahController;
use App\Http\Controllers\Pengawas\KegiatanController;
use App\Http\Controllers\Pengawas\RealisasiController;
use App\Http\Controllers\Pengawas\VerifikasiLaporanController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'pengawas'])->prefix('pengawas')->name('pengawas.')->group(function (): void {
    Route::get('analisis-wilayah', [AnalisisWilayahController::class, 'index'])
        ->name('analisis-wilayah.index');
    Route::get('analisis-wilayah/data', [AnalisisWilayahController::class, 'data'])
        ->name('analisis-wilayah.data');

    Route::resource('kegiatan', KegiatanController::class)->except(['destroy']);

    Route::patch('kegiatan/{kegiatan}/batalkan', [KegiatanController::class, 'batalkan'])
        ->name('kegiatan.batalkan');

    Route::post('kegiatan/{kegiatan}/realisasi', [RealisasiController::class, 'store'])
        ->name('kegiatan.realisasi.store');

    Route::patch('kegiatan/{kegiatan}/selesai', [RealisasiController::class, 'selesai'])
        ->name('kegiatan.selesai');

    Route::get('verifikasi-laporan', [VerifikasiLaporanController::class, 'index'])
        ->name('verifikasi-laporan.index');
    Route::get('verifikasi-laporan/{laporan}', [VerifikasiLaporanController::class, 'show'])
        ->name('verifikasi-laporan.show');
    Route::get('verifikasi-laporan/{laporan}/media/{berkasMedia}', [VerifikasiLaporanController::class, 'media'])
        ->name('verifikasi-laporan.media');
    Route::post('verifikasi-laporan/{laporan}/verifikasi', [VerifikasiLaporanController::class, 'verifikasi'])
        ->name('verifikasi-laporan.verifikasi');
    Route::post('verifikasi-laporan/{laporan}/kembalikan', [VerifikasiLaporanController::class, 'kembalikan'])
        ->name('verifikasi-laporan.kembalikan');
    Route::post('verifikasi-laporan/{laporan}/tolak', [VerifikasiLaporanController::class, 'tolak'])
        ->name('verifikasi-laporan.tolak');
});