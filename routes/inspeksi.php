<?php

use App\Http\Controllers\Inspeksi\TugasInspeksiController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')
    ->prefix('inspeksi')
    ->name('inspeksi.')
    ->group(function (): void {
        Route::get('/tugas', [TugasInspeksiController::class, 'index'])->name('tugas.index');

        Route::get('/tugas/isi', [TugasInspeksiController::class, 'isi'])->name('tugas.isi');

        Route::get('/tugas/{tugas}/form', [TugasInspeksiController::class, 'form'])
            ->whereNumber('tugas')
            ->name('tugas.form');

        Route::get('/tugas/{tugas}', [TugasInspeksiController::class, 'show'])
            ->whereNumber('tugas')
            ->name('tugas.show');

        Route::get('/tugas/{tugas}/hasil', [TugasInspeksiController::class, 'hasil'])
            ->whereNumber('tugas')
            ->name('tugas.hasil');

        Route::get('/tugas/{tugas}/hasil/{hasil}/media/{berkasMedia}', [TugasInspeksiController::class, 'media'])
            ->whereNumber(['tugas', 'hasil', 'berkasMedia'])
            ->name('tugas.hasil.media');

        Route::post('/tugas/{tugas}/draf', [TugasInspeksiController::class, 'simpanDraf'])
            ->whereNumber('tugas')
            ->name('tugas.draf');

        Route::post('/tugas/{tugas}/foto', [TugasInspeksiController::class, 'unggahFoto'])
            ->whereNumber('tugas')
            ->name('tugas.foto');

        Route::delete('/tugas/{tugas}/hasil/{hasil}/foto/{berkasMedia}', [TugasInspeksiController::class, 'hapusFoto'])
            ->whereNumber(['tugas', 'hasil', 'berkasMedia'])
            ->name('tugas.foto.hapus');

        Route::post('/tugas/{tugas}/kirim', [TugasInspeksiController::class, 'kirim'])
            ->whereNumber('tugas')
            ->name('tugas.kirim');
    });
