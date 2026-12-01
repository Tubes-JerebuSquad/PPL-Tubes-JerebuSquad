<?php

use App\Http\Controllers\Masyarakat\KegiatanController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'masyarakat'])
    ->prefix('masyarakat')
    ->name('masyarakat.')
    ->group(function (): void {
        Route::get('/kegiatan', [KegiatanController::class, 'index'])->name('kegiatan.index');
        Route::get('/kegiatan/{kegiatan}', [KegiatanController::class, 'show'])
            ->whereNumber('kegiatan')
            ->name('kegiatan.show');
        Route::post('/kegiatan/{kegiatan}/daftar', [KegiatanController::class, 'daftar'])
            ->whereNumber('kegiatan')
            ->name('kegiatan.daftar');
        Route::patch('/kegiatan/{kegiatan}/batal', [KegiatanController::class, 'batal'])
            ->whereNumber('kegiatan')
            ->name('kegiatan.batal');
        Route::get('/pendaftaran-saya', [KegiatanController::class, 'saya'])->name('pendaftaran.saya');
    });