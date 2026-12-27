@extends('layouts.app')

@section('title', 'Dashboard Petugas Lapangan - RimbaWatch')
@section('breadcrumb', 'Dashboard Petugas')

@section('content')
<div class="space-y-6">
    <!-- Banner Sambutan Petugas Lapangan -->
    <div class="rounded-2xl border border-line bg-white p-6 shadow-sm">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <span class="inline-flex items-center gap-1.5 rounded-full bg-rimba-100 px-3 py-1 text-xs font-semibold text-rimba-700 mb-2">
                    <span class="h-1.5 w-1.5 rounded-full bg-rimba-600"></span>
                    Portal Petugas Lapangan RimbaWatch
                </span>
                <h1 class="text-2xl font-bold tracking-tight text-ink-900">
                    Selamat Datang, {{ auth()->user()->nama_lengkap }}!
                </h1>
                <p class="mt-1 text-sm text-ink-500">
                    Anda masuk dengan peran <strong class="text-rimba-700">Petugas Lapangan</strong>. Tinjau surat tugas inspeksi, lakukan peninjauan fisik di koordinat kawasan, dan kirim formulir hasil inspeksi.
                </p>
            </div>

            <!-- Tombol Logout Cepat -->
            <form method="POST" action="{{ route('logout') }}" class="shrink-0">
                @csrf
                <button 
                    type="submit" 
                    class="btn-danger inline-flex items-center gap-2 text-xs">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/>
                    </svg>
                    <span>Keluar (Logout)</span>
                </button>
            </form>
        </div>
    </div>

    <!-- Ringkasan Statistik Tugas Petugas -->
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <!-- Total Surat Tugas -->
        <div class="flex h-full flex-col rounded-2xl border border-line bg-white p-5 shadow-sm">
            <span class="text-center text-sm font-semibold uppercase tracking-wider text-ink-400">Total Surat Tugas</span>
            <p class="flex flex-1 items-center justify-center py-3 text-center text-4xl font-bold text-ink-900">
                {{ $totalSuratTugas ?? 0 }}
            </p>
            <span class="mt-1 block text-center text-xs text-ink-400">Seluruh tugas yang pernah ditugaskan</span>
        </div>

        <!-- Perlu Diisi -->
        <div class="flex h-full flex-col rounded-2xl border border-line bg-white p-5 shadow-sm">
            <span class="text-center text-sm font-semibold uppercase tracking-wider text-danger-ink">Perlu Diisi</span>
            <p class="flex flex-1 items-center justify-center gap-1.5 py-3 text-center text-4xl font-bold text-danger-ink">
                <span class="h-2.5 w-2.5 rounded-full bg-danger-ink" aria-hidden="true"></span>
                {{ $perluDiisi ?? 0 }}
            </p>
            <span class="mt-1 block text-center text-xs text-ink-400">Belum diisi atau masih berupa draf</span>
        </div>

        <!-- Hasil Sudah Dikirim -->
        <div class="flex h-full flex-col rounded-2xl border border-line bg-white p-5 shadow-sm">
            <span class="text-center text-sm font-semibold uppercase tracking-wider text-emerald-700">Hasil Sudah Dikirim</span>
            <p class="flex flex-1 items-center justify-center gap-1.5 py-3 text-center text-4xl font-bold text-emerald-700">
                <span class="h-2.5 w-2.5 rounded-full bg-emerald-500" aria-hidden="true"></span>
                {{ $hasilSudahDikirim ?? 0 }}
            </p>
            <span class="mt-1 block text-center text-xs text-ink-400">Hasil inspeksi yang telah dikirim</span>
        </div>

        <!-- Draf Tersimpan -->
        <div class="flex h-full flex-col rounded-2xl border border-line bg-white p-5 shadow-sm">
            <span class="text-center text-sm font-semibold uppercase tracking-wider text-amber-600">Draf Tersimpan</span>
            <p class="flex flex-1 items-center justify-center gap-1.5 py-3 text-center text-4xl font-bold text-amber-600">
                <span class="h-2.5 w-2.5 rounded-full bg-amber-500" aria-hidden="true"></span>
                {{ $drafTersimpan ?? 0 }}
            </p>
            <span class="mt-1 block text-center text-xs text-ink-400">Hasil inspeksi yang belum dikirim</span>
        </div>
    </div>

    <!-- Modul Lapangan Petugas -->
    <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
        <!-- Akses Cepat Petugas -->
        <div class="self-start rounded-2xl border border-line bg-white p-6 shadow-sm">
            <h2 class="text-base font-bold text-ink-900 mb-4 flex items-center gap-2">
                <svg class="w-5 h-5 text-rimba-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/>
                </svg>
                Menu Kerja Lapangan
            </h2>
            <div class="space-y-3">
                <a href="{{ route('inspeksi.tugas.index') }}" class="group flex cursor-pointer items-start gap-3 rounded-xl border border-line p-3 transition hover:border-rimba-500 hover:bg-rimba-50 focus:outline-none focus:ring-2 focus:ring-rimba-600/30">
                    <svg class="mt-0.5 h-5 w-5 shrink-0 text-rimba-600" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/>
                    </svg>
                    <span class="min-w-0 flex-1">
                        <span class="block text-sm font-semibold text-ink-900">Daftar Surat Tugas</span>
                        <span class="mt-0.5 block text-xs text-ink-500">Lihat rincian lokasi sasaran, batas waktu, dan instruksi inspeksi</span>
                    </span>
                    <svg class="mt-0.5 h-4 w-4 shrink-0 text-ink-400 transition group-hover:text-rimba-700" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
                    </svg>
                </a>
                <a href="{{ route('inspeksi.tugas.isi') }}" class="group flex cursor-pointer items-start gap-3 rounded-xl border border-line p-3 transition hover:border-rimba-500 hover:bg-rimba-50 focus:outline-none focus:ring-2 focus:ring-rimba-600/30">
                    <svg class="mt-0.5 h-5 w-5 shrink-0 text-rimba-600" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16.862 4.487l1.687-1.688a1.875 1.875 0 112.652 2.652L10.582 16.07a4.5 4.5 0 01-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 011.13-1.897l8.932-8.931zm0 0L19.5 7.125M18 14v4.75A2.25 2.25 0 0115.75 21H5.25A2.25 2.25 0 013 18.75V8.25A2.25 2.25 0 015.25 6H10"/>
                    </svg>
                    <span class="min-w-0 flex-1">
                        <span class="block text-sm font-semibold text-ink-900">Input Hasil Inspeksi</span>
                        <span class="mt-0.5 block text-xs text-ink-500">Pilih tugas terlebih dahulu untuk mengunggah foto bukti lapangan, catatan vegetasi, dan kondisi fisik</span>
                    </span>
                    <svg class="mt-0.5 h-4 w-4 shrink-0 text-ink-400 transition group-hover:text-rimba-700" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
                    </svg>
                </a>
                <a href="{{ route('peta.index') }}" class="group flex cursor-pointer items-start gap-3 rounded-xl border border-line p-3 transition hover:border-rimba-500 hover:bg-rimba-50 focus:outline-none focus:ring-2 focus:ring-rimba-600/30">
                    <svg class="mt-0.5 h-5 w-5 shrink-0 text-rimba-600" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 20l-5.447-2.724A1 1 0 013 16.382V5.618a1 1 0 011.447-.894L9 7m0 13l6-3m-6 3V7m6 16l4.553-2.276A1 1 0 0021 19.618V8.618a1 1 0 00-1.447-.894L15 10m0 13V10m0 0L9 7"/>
                    </svg>
                    <span class="min-w-0 flex-1">
                        <span class="block text-sm font-semibold text-ink-900">Peta Interaktif</span>
                        <span class="mt-0.5 block text-xs text-ink-500">Buka peta interaktif untuk melihat sebaran titik panas dan kawasan konservasi</span>
                    </span>
                    <svg class="mt-0.5 h-4 w-4 shrink-0 text-ink-400 transition group-hover:text-rimba-700" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
                    </svg>
                </a>
            </div>
        </div>

        <!-- Tabel Tugas yang Perlu Dikerjakan -->
        <div class="rounded-2xl border border-line bg-white p-6 shadow-sm lg:col-span-2">
            @php
                $jumlahTugasDitampilkan = count($daftarTugas);
                $totalTugasPerluDikerjakan = $perluDiisi ?? $jumlahTugasDitampilkan;
            @endphp
            <h2 class="mb-4 flex flex-col gap-1 text-base font-bold text-ink-900 sm:flex-row sm:items-center sm:justify-between">
                <span>Tugas yang Perlu Dikerjakan</span>
                <span class="text-xs font-semibold text-ink-400">
                    Menampilkan {{ $jumlahTugasDitampilkan }} dari {{ $totalTugasPerluDikerjakan }} tugas
                </span>
            </h2>

            @if ($jumlahTugasDitampilkan > 0)
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="border-b border-line bg-rimba-50/50 text-xs uppercase text-ink-400">
                            <tr>
                                <th class="py-2.5 px-3">No. Tugas</th>
                                <th class="py-2.5 px-3">Instruksi</th>
                                <th class="py-2.5 px-3">Status Hasil</th>
                                <th class="py-2.5 px-3">Tenggat</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-line">
                            @foreach ($daftarTugas as $tugas)
                                <tr class="hover:bg-rimba-50/40">
                                    <td class="py-3 px-3 font-mono text-xs text-ink-500">#{{ $tugas->tugas_inspeksi_id ?? $tugas->id }}</td>
                                    <td class="py-3 px-3 font-medium text-ink-900">{{ $tugas->instruksi ?? 'Inspeksi Lapangan' }}</td>
                                    <td class="py-3 px-3">
                                        @php
                                            $statusHasil = $tugas->hasilTerbaru?->statusHasilEnum();
                                            $labelStatusHasil = $statusHasil?->label() ?? 'Belum Diisi';
                                            $varianStatusHasil = match ($statusHasil) {
                                                \App\Enums\StatusHasilInspeksi::SUBMITTED => 'success',
                                                \App\Enums\StatusHasilInspeksi::DRAFT => 'warning',
                                                default => 'neutral',
                                            };
                                        @endphp
                                        <x-ui.badge :variant="$varianStatusHasil" class="whitespace-nowrap">
                                            {{ $labelStatusHasil }}
                                        </x-ui.badge>
                                    </td>
                                    @php
                                        $tenggat = $tugas->tenggat_waktu
                                            ? \Illuminate\Support\Carbon::parse($tugas->tenggat_waktu, config('app.timezone'))
                                                ->setTimezone('Asia/Jakarta')
                                                ->locale('id')
                                            : null;
                                    @endphp
                                    <td class="py-3 px-3 text-xs text-ink-400">
                                        @if ($tenggat)
                                            <span class="block whitespace-nowrap">{{ $tenggat->translatedFormat('j F Y') }}</span>
                                            <span class="block whitespace-nowrap text-[11px] text-ink-400">{{ $tenggat->format('H.i') }} WIB</span>
                                        @else
                                            —
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <div class="rounded-xl border border-dashed border-line p-8 text-center text-sm text-ink-400">
                    <svg class="mx-auto h-8 w-8 text-ink-300 mb-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"/>
                    </svg>
                    Tidak ada tugas yang perlu dikerjakan.
                </div>
            @endif
        </div>
    </div>
</div>
@endsection
