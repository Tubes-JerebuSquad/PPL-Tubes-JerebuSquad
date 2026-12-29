<?php

use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Auth\DaftarController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\LogoutController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\Masyarakat\DashboardController as MasyarakatDashboardController;
use App\Http\Controllers\Pengawas\DashboardController as PengawasDashboardController;
use App\Http\Controllers\PetaInteraktifController;
use App\Http\Controllers\Petugas\DashboardController as PetugasDashboardController;
use Illuminate\Support\Facades\Route;

$dashboard = '/dashboard';

// Halaman awal & login (mendukung request GET & POST pada '/' dan '/login')
Route::get('/', [LoginController::class, 'create']);
Route::post('/', [LoginController::class, 'store']);

Route::get('/login', [LoginController::class, 'create'])->name('login');
Route::post('/login', [LoginController::class, 'store']);
Route::middleware('guest')->group(function () {
    Route::get('/register', [DaftarController::class, 'create'])->name('register');
    Route::post('/register', [DaftarController::class, 'store'])->middleware('throttle:5,1');
});

// Peta Interaktif Multi-Layer (PBI-04 / FR-04 & PBI-06) - Terbuka untuk seluruh peran & publik
Route::middleware('throttle:60,1')->group(function () {
    Route::get('/peta', [PetaInteraktifController::class, 'index'])->name('peta.index');
    Route::get('/peta-interaktif', [PetaInteraktifController::class, 'index'])->name('peta.interaktif');
    Route::get('/peta/titik-panas', [PetaInteraktifController::class, 'titikPanas'])->name('peta.titik-panas');
});

// Rute yang membutuhkan autentikasi
Route::middleware('auth')->group(function () use ($dashboard) {
    // Portal umum yang secara otomatis mengarahkan ke dashboard per peran
    Route::get($dashboard, [DashboardController::class, 'portal'])->name('dashboard');
    Route::post('/logout', [LogoutController::class, 'destroy'])->name('logout');

    // Dashboard Peran Admin
    Route::prefix('admin')->name('admin.')->group(function () use ($dashboard) {
        Route::get($dashboard, [AdminDashboardController::class, 'index'])->name('dashboard');
    });

    // Dashboard Peran Pengawas
    Route::prefix('pengawas')->name('pengawas.')->group(function () use ($dashboard) {
        Route::get($dashboard, [PengawasDashboardController::class, 'index'])->name('dashboard');
        Route::get('/dashboard/ekspor', [\App\Http\Controllers\Pengawas\EksporLaporanController::class, 'unduh'])->name('dashboard.ekspor');
    });

    // Dashboard Peran Petugas Lapangan
    Route::prefix('petugas')->name('petugas.')->group(function () use ($dashboard) {
        Route::get($dashboard, [PetugasDashboardController::class, 'index'])->name('dashboard');
    });

    // Dashboard Peran Masyarakat / Warga
    Route::prefix('masyarakat')->name('masyarakat.')->group(function () use ($dashboard) {
        Route::get($dashboard, [MasyarakatDashboardController::class, 'index'])->name('dashboard');
        Route::get('/laporan/buat', [\App\Http\Controllers\Masyarakat\LaporanController::class, 'create'])->name('laporan.create');
        Route::post('/laporan', [\App\Http\Controllers\Masyarakat\LaporanController::class, 'store'])->name('laporan.store');
    });
});

require __DIR__.'/admin.php';
require __DIR__.'/katalog.php';
require __DIR__.'/laporan.php';
require __DIR__.'/pengawas.php';
require __DIR__.'/partisipasi.php';
require __DIR__.'/digitasi_batas_kawasan.php';
require __DIR__.'/edukasi.php';
require __DIR__.'/inspeksi.php';
require __DIR__.'/publik.php';
require __DIR__.'/penugasan.php';
