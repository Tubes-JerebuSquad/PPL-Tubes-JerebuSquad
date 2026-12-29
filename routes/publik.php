<?php

use App\Http\Controllers\Publik\KawasanController;
use App\Http\Controllers\Publik\KegiatanController;
use Illuminate\Support\Facades\Route;

// Rute baca-saja Mode Tamu / Publik dengan rate limiting (NF-02)
Route::middleware('throttle:60,1')->prefix('kawasan')->name('publik.kawasan.')->group(function (): void {
    Route::get('/', [KawasanController::class, 'index'])->name('index');
    Route::get('/{kawasan}', [KawasanController::class, 'show'])
        ->whereNumber('kawasan')
        ->name('show');
});

Route::middleware('throttle:60,1')->prefix('kegiatan')->name('publik.kegiatan.')->group(function (): void {
    Route::get('/', [KegiatanController::class, 'index'])->name('index');
    Route::get('/{kegiatan}', [KegiatanController::class, 'show'])
        ->whereNumber('kegiatan')
        ->name('show');
    Route::get('/{kegiatan}/daftar', [KegiatanController::class, 'arahkanDaftar'])
        ->whereNumber('kegiatan')
        ->name('daftar');
});

// Transisi CTA "Laporkan Kerusakan" bagi tamu: simpan intended URL dan arahkan ke Login/Registrasi (US-G04)
Route::get('/lapor', function () {
    if (auth()->check() && auth()->user()->isMasyarakat()) {
        return redirect()->route('masyarakat.laporan.create');
    }

    if (auth()->check()) {
        return redirect()->route('dashboard')
            ->with('status', 'Pengajuan laporan kerusakan hanya tersedia untuk akun Masyarakat.');
    }

    $request = request();
    $request->session()->put('url.intended', route('masyarakat.laporan.create'));

    return redirect()->route('login');
})->name('publik.lapor');
