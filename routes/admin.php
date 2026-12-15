<?php

use App\Http\Controllers\Admin\KawasanController;
use App\Http\Controllers\Admin\LogAuditController;
use App\Http\Controllers\Admin\PenggunaController;
use App\Http\Controllers\Admin\TitikPanasController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'admin'])->prefix('admin')->name('admin.')->group(function (): void {
    Route::resource('pengguna', PenggunaController::class)->only(['index', 'create', 'store', 'edit', 'update']);

    Route::patch('pengguna/{pengguna}/nonaktifkan', [PenggunaController::class, 'nonaktifkan'])
        ->name('pengguna.nonaktifkan');

    Route::patch('pengguna/{pengguna}/aktifkan', [PenggunaController::class, 'aktifkan'])
        ->name('pengguna.aktifkan');

    Route::get('audit', [LogAuditController::class, 'index'])->name('audit.index');

    Route::resource('kawasan', KawasanController::class)->only(['index', 'show', 'create', 'store', 'edit', 'update']);

    Route::resource('titik-panas', TitikPanasController::class)
        ->parameters(['titik-panas' => 'titikPanas'])
        ->except(['show']);

    Route::patch('titik-panas/sumber/{sumberData}/segar', [TitikPanasController::class, 'konfirmasiSegar'])
        ->name('titik-panas.sumber.segar');

    Route::patch('titik-panas/sumber/{sumberData}/usang', [TitikPanasController::class, 'tandaiUsang'])
        ->name('titik-panas.sumber.usang');
});