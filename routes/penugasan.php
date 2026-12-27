<?php

use App\Http\Controllers\Pengawas\PenugasanInspeksiController;
use App\Http\Controllers\Petugas\TugasInspeksiController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')->group(function (): void {
    // PBI-11: Pengawas membuat & mengubah penugasan inspeksi.
    Route::prefix('pengawas/penugasan')->name('pengawas.penugasan.')->group(function (): void {
        Route::get('/', [PenugasanInspeksiController::class, 'index'])->name('index');
        Route::get('/laporan/{laporan}/buat', [PenugasanInspeksiController::class, 'create'])->whereNumber('laporan')->name('create');
        Route::post('/laporan/{laporan}', [PenugasanInspeksiController::class, 'store'])->whereNumber('laporan')->name('store');
        Route::get('/{tugas}/ubah', [PenugasanInspeksiController::class, 'edit'])->whereNumber('tugas')->name('edit');
        Route::put('/{tugas}', [PenugasanInspeksiController::class, 'update'])->whereNumber('tugas')->name('update');
    });

    // PBI-11: Petugas Lapangan melihat tugas miliknya sendiri.
    Route::prefix('petugas/tugas')->name('petugas.tugas.')->group(function (): void {
        Route::get('/', [TugasInspeksiController::class, 'index'])->name('index');
        Route::get('/{tugas}', [TugasInspeksiController::class, 'show'])->whereNumber('tugas')->name('show');
        Route::post('/{tugas}/mulai', [TugasInspeksiController::class, 'mulai'])->whereNumber('tugas')->name('mulai');
    });
});