@extends('layouts.app')

@section('title', 'Digitasi Batas Kawasan — RimbaWatch')
@section('breadcrumb', 'Admin / Data Kawasan / Batas Kawasan')

@push('styles')
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" crossorigin="" />
    <style>
        .vertex-handle {
            width: 12px;
            height: 12px;
            background-color: #225a38;
            border: 2.5px solid #ffffff;
            border-radius: 9999px;
            box-shadow: 0 1px 4px rgba(0, 0, 0, 0.28);
            cursor: grab;
        }
        .vertex-handle:active {
            cursor: grabbing;
            transform: scale(1.15);
        }
        #map-digitasi {
            height: 400px;
            width: 100%;
            z-index: 1;
        }
        @media (min-width: 1024px) {
            #map-digitasi {
                height: 430px;
            }
        }
        .osm-minimal-tiles {
            filter: grayscale(65%) brightness(1.06) contrast(0.94);
        }
        [x-cloak] {
            display: none !important;
        }
    </style>
@endpush

@section('content')
<div
    class="space-y-6"
    x-data="batasKawasanEditor({
        initialGeojson: @js($batasAktif?->geojson),
        hasSavedBoundary: @js((bool) $batasAktif)
    })"
    x-init="init()"
>
    {{-- Header Halaman --}}
    <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
        <div class="min-w-0">
            <div class="flex flex-wrap items-center gap-2 mb-1.5">
                <span class="inline-flex items-center gap-1.5 rounded-full bg-rimba-100 px-3 py-1 text-xs font-semibold text-rimba-700">
                    <span class="h-1.5 w-1.5 rounded-full bg-rimba-600"></span>
                    PBI-02 · Admin
                </span>
                <x-ui.badge variant="info">
                    Versi Aktif: {{ $batasAktif ? 'v' . $batasAktif->nomor_versi : 'Belum Ada' }}
                </x-ui.badge>
            </div>
            <h1 class="text-2xl font-bold tracking-tight text-ink-900">Digitasi Batas Kawasan</h1>
            <p class="mt-1 text-sm text-ink-500">
                Gambar dan validasi polygon kawasan <strong class="text-ink-700">{{ $kawasan->nama_kawasan }}</strong> secara interaktif atau unggah berkas GeoJSON terstandar.
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2 shrink-0">
            @if (\Illuminate\Support\Facades\Route::has('admin.kawasan.show'))
                <a href="{{ route('admin.kawasan.show', $kawasan->kawasan_id) }}" class="btn-secondary text-xs">
                    Kembali ke detail
                </a>
            @endif
            @if (\Illuminate\Support\Facades\Route::has('admin.kawasan.index'))
                <a href="{{ route('admin.kawasan.index') }}" class="btn-secondary text-xs">
                    Daftar kawasan
                </a>
            @endif
        </div>
    </div>

    {{-- Flash Messages (Feedback Validasi / Sukses dari Server) --}}
    @if (session('success'))
        <div class="flex items-start gap-3 rounded-xl border border-rimba-600/20 bg-rimba-100 px-4 py-3 text-sm font-medium text-rimba-700" role="status">
            <svg class="mt-0.5 h-4 w-4 shrink-0" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                <path fill-rule="evenodd" d="M16.704 5.29a1 1 0 0 1 .006 1.414l-7.25 7.3a1 1 0 0 1-1.42 0l-3.25-3.27a1 1 0 1 1 1.42-1.41l2.54 2.55 6.54-6.59a1 1 0 0 1 1.414-.006Z" clip-rule="evenodd" />
            </svg>
            <span>{{ session('success') }}</span>
        </div>
    @endif

    @if (session('error'))
        <div class="flex items-start gap-3 rounded-xl border border-danger-ink/20 bg-danger-soft px-4 py-3 text-sm text-danger-ink" role="alert">
            <svg class="mt-0.5 h-4 w-4 shrink-0" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                <path fill-rule="evenodd" d="M18 10a8 8 0 1 1-16 0 8 8 0 0 1 16 0Zm-8-5a.75.75 0 0 1 .75.75v4.5a.75.75 0 0 1-1.5 0v-4.5A.75.75 0 0 1 10 5Zm0 10a1 1 0 1 0 0-2 1 1 0 0 0 0 2Z" clip-rule="evenodd" />
            </svg>
            <div>
                <span class="font-semibold">Validasi Ditolak:</span> {{ session('error') }}
            </div>
        </div>
    @endif

    {{-- Grid Utama 2 Kolom --}}
    <div class="grid grid-cols-1 gap-5 lg:grid-cols-12 items-start">

        {{-- Kolom Kiri (7/12): Editor Polygon & Impor GeoJSON --}}
        <section class="lg:col-span-7 rounded-2xl border border-line bg-white p-5 sm:p-6 shadow-sm">
            {{-- Card Header --}}
            <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
                <div class="flex flex-wrap items-center gap-3">
                    <h2 class="text-base font-bold text-ink-900">Editor polygon</h2>
                    <div class="inline-flex rounded-xl border border-line bg-rimba-50 p-1 text-xs font-semibold">
                        <button
                            type="button"
                            @click="mode = 'digitasi'"
                            :class="mode === 'digitasi' ? 'bg-rimba-900 text-white shadow-xs' : 'text-ink-500 hover:bg-white hover:text-ink-900'"
                            class="rounded-lg px-3 py-1 transition"
                        >
                            Digitasi Peta
                        </button>
                        <button
                            type="button"
                            @click="mode = 'impor'"
                            :class="mode === 'impor' ? 'bg-rimba-900 text-white shadow-xs' : 'text-ink-500 hover:bg-white hover:text-ink-900'"
                            class="rounded-lg px-3 py-1 transition"
                        >
                            Impor GeoJSON
                        </button>
                    </div>
                </div>

                <x-ui.badge variant="info">WGS84 · SRID 4326</x-ui.badge>
            </div>

            {{-- MODE 1: Peta Digitasi Interaktif --}}
            <div x-show="mode === 'digitasi'">
                <div class="relative overflow-hidden rounded-xl border border-line bg-rimba-50">
                    <div id="map-digitasi"></div>

                    {{-- Toolbar Kiri Atas --}}
                    <div class="absolute top-3 left-3 z-[450] inline-flex items-center divide-x divide-line overflow-hidden rounded-xl border border-line bg-white/95 text-xs font-semibold text-ink-700 shadow-sm backdrop-blur-xs">
                        <button
                            type="button"
                            @click="toggleDrawMode()"
                            :class="isDrawing ? 'bg-rimba-100 text-rimba-700' : 'hover:bg-rimba-50'"
                            class="flex items-center gap-1.5 px-3 py-2 transition"
                        >
                            <span class="text-sm font-bold leading-none">+</span>
                            <span x-text="isDrawing ? 'Selesai klik peta' : 'Tambah titik'"></span>
                        </button>
                        <button
                            type="button"
                            @click="undoPoint()"
                            :disabled="points.length === 0"
                            class="px-3 py-2 transition hover:bg-rimba-50 disabled:opacity-40"
                        >
                            Undo
                        </button>
                        <button
                            type="button"
                            @click="resetPolygon()"
                            :disabled="points.length === 0"
                            class="px-3 py-2 text-danger-ink transition hover:bg-danger-soft disabled:opacity-40"
                        >
                            Reset
                        </button>
                    </div>

                    {{-- Basemap Switcher Kanan Atas --}}
                    <div class="absolute top-3 right-3 z-[450] hidden sm:inline-flex items-center gap-1 rounded-xl border border-line bg-white/95 p-1 text-[11px] font-semibold shadow-sm backdrop-blur-xs">
                        <button type="button" @click="setBasemap('minimalis')" :class="basemap === 'minimalis' ? 'bg-rimba-900 text-white' : 'text-ink-500 hover:bg-rimba-50'" class="rounded-lg px-2.5 py-1 transition">Minimalis</button>
                        <button type="button" @click="setBasemap('standar')" :class="basemap === 'standar' ? 'bg-rimba-900 text-white' : 'text-ink-500 hover:bg-rimba-50'" class="rounded-lg px-2.5 py-1 transition">Standar</button>
                        <button type="button" @click="setBasemap('satelit')" :class="basemap === 'satelit' ? 'bg-rimba-900 text-white' : 'text-ink-500 hover:bg-rimba-50'" class="rounded-lg px-2.5 py-1 transition">Satelit</button>
                    </div>

                    {{-- Status Pill Kiri Bawah --}}
                    <div class="absolute bottom-3 left-3 z-[450] rounded-full border border-line bg-white/95 px-3 py-1.5 text-xs font-medium text-ink-700 shadow-sm backdrop-blur-xs">
                        Polygon utama <span class="mx-1 text-ink-400">·</span>
                        <span class="font-bold text-ink-900" x-text="points.length"></span> titik batas aktif
                    </div>
                </div>

                {{-- Basemap Switcher Mobile --}}
                <div class="mt-2.5 flex sm:hidden items-center justify-end">
                    <div class="inline-flex items-center gap-1 rounded-xl border border-line bg-rimba-50 p-1 text-[11px] font-semibold">
                        <button type="button" @click="setBasemap('minimalis')" :class="basemap === 'minimalis' ? 'bg-rimba-900 text-white' : 'text-ink-500 hover:bg-white'" class="rounded-lg px-2.5 py-1 transition">Minimalis</button>
                        <button type="button" @click="setBasemap('standar')" :class="basemap === 'standar' ? 'bg-rimba-900 text-white' : 'text-ink-500 hover:bg-white'" class="rounded-lg px-2.5 py-1 transition">Standar</button>
                        <button type="button" @click="setBasemap('satelit')" :class="basemap === 'satelit' ? 'bg-rimba-900 text-white' : 'text-ink-500 hover:bg-white'" class="rounded-lg px-2.5 py-1 transition">Satelit</button>
                    </div>
                </div>

                {{-- Legenda --}}
                <div class="mt-3 flex flex-wrap items-center justify-between gap-2 text-xs text-ink-500">
                    <div class="flex flex-wrap items-center gap-4">
                        <span class="font-semibold text-ink-700">Legenda</span>
                        <span class="inline-flex items-center gap-1.5">
                            <span class="h-2.5 w-2.5 rounded-full bg-rimba-700"></span>
                            Batas kawasan
                        </span>
                        <span class="inline-flex items-center gap-1.5">
                            <span class="h-2.5 w-2.5 rounded-full bg-[#d6c79c]"></span>
                            Referensi dasar
                        </span>
                    </div>
                    <span class="text-[11px] text-ink-400">Klik peta untuk tambah titik · Geser titik untuk ubah bentuk</span>
                </div>

                {{-- Action Buttons Footer Card Kiri --}}
                <div class="mt-5 grid grid-cols-1 gap-3 border-t border-line pt-4 sm:grid-cols-2">
                    <button
                        type="button"
                        @click="submitDigitasi('draf')"
                        class="btn-secondary w-full"
                    >
                        Simpan sebagai draf
                    </button>

                    <button
                        type="button"
                        @click="validateGeometry()"
                        class="btn-primary w-full"
                    >
                        <span>Validasi polygon</span>
                        <span aria-hidden="true">&rarr;</span>
                    </button>
                </div>
            </div>

            {{-- MODE 2: Impor Berkas GeoJSON --}}
            <div x-show="mode === 'impor'" x-cloak>
                <form
                    action="{{ route('admin.kawasan.batas.impor', $kawasan->kawasan_id) }}"
                    method="POST"
                    enctype="multipart/form-data"
                    class="space-y-4"
                >
                    @csrf
                    <input type="hidden" name="sumber_id" :value="selectedSumberId">

                    <div class="rounded-2xl border-2 border-dashed border-line-strong bg-rimba-50/70 p-8 text-center">
                        <div class="mx-auto mb-3 flex h-12 w-12 items-center justify-center rounded-2xl bg-rimba-100 text-rimba-700">
                            <svg class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M7 16a4 4 0 0 1-.88-7.903A5 5 0 1 1 15.9 6L16 6a5 5 0 0 1 1 9.9M15 13l-3-3m0 0-3 3m3-3v12" />
                            </svg>
                        </div>
                        <h3 class="text-sm font-bold text-ink-900">Unggah Berkas Spasial GeoJSON</h3>
                        <p class="mx-auto mt-1 max-w-md text-xs text-ink-500">
                            Mendukung format <code class="font-semibold text-rimba-700">.geojson</code> atau <code class="font-semibold text-rimba-700">.json</code> dengan tipe geometri <strong>Polygon</strong> atau <strong>MultiPolygon</strong> (WGS 84 / EPSG:4326, maks. 5 MB).
                        </p>

                        <div class="mt-5">
                            <input
                                type="file"
                                name="file_geojson"
                                accept=".geojson,.json,application/geo+json,application/json"
                                required
                                class="mx-auto block w-full max-w-sm cursor-pointer text-xs text-ink-700 file:mr-3 file:rounded-lg file:border-0 file:bg-rimba-600 file:px-4 file:py-2 file:text-xs file:font-semibold file:text-white hover:file:bg-rimba-700"
                            >
                        </div>
                    </div>

                    <div class="rounded-xl border border-line bg-rimba-50 px-4 py-3 text-xs text-ink-500">
                        <strong class="text-ink-700">Jaminan Transaksi Atomik:</strong>
                        Berkas yang gagal validasi format, CRS, atau topologi (<code class="font-semibold text-rimba-700">ST_IsValid</code>) akan ditolak sepenuhnya tanpa menyisakan data parsial di database.
                    </div>

                    <div class="flex flex-wrap items-center justify-end gap-2.5 pt-2">
                        <button type="button" @click="mode = 'digitasi'" class="btn-secondary text-xs">
                            Kembali ke Peta
                        </button>
                        <button type="submit" class="btn-primary text-xs">
                            Unggah &amp; Validasi GeoJSON
                        </button>
                    </div>
                </form>
            </div>
        </section>

        {{-- Kolom Kanan (5/12): Informasi Kawasan & Panel Validasi --}}
        <section class="lg:col-span-5 rounded-2xl border border-line bg-white p-5 sm:p-6 shadow-sm">
            <div class="mb-5 flex items-center justify-between gap-2">
                <h2 class="text-base font-bold text-ink-900">Informasi kawasan</h2>
                <x-ui.badge variant="success">
                    {{ $kawasan->kode_wilayah ?? 'AREA-' . str_pad($kawasan->kawasan_id, 2, '0', STR_PAD_LEFT) }}
                </x-ui.badge>
            </div>

            <form id="form-digitasi" action="{{ route('admin.kawasan.batas.digitasi', $kawasan->kawasan_id) }}" method="POST">
                @csrf
                <input type="hidden" name="geojson_digitasi" x-model="geojsonString">
                <input type="hidden" name="mode_simpan" x-model="modeSimpan">

                <div class="space-y-4">
                    <div>
                        <span class="block text-xs font-medium text-ink-400 mb-1.5">Nama kawasan</span>
                        <div class="w-full rounded-lg border border-line bg-rimba-50 px-3.5 py-2.5 text-sm font-semibold text-ink-900">
                            {{ $kawasan->nama_kawasan }}
                        </div>
                    </div>

                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                        <div>
                            <span class="block text-xs font-medium text-ink-400 mb-1.5">Jenis kawasan</span>
                            <div class="w-full truncate rounded-lg border border-line bg-rimba-50 px-3.5 py-2.5 text-sm font-medium text-ink-900">
                                {{ $kawasan->jenis_kawasan ?? 'Kawasan Konservasi' }}
                            </div>
                        </div>
                        <div>
                            <span class="block text-xs font-medium text-ink-400 mb-1.5">Wilayah</span>
                            <div class="w-full truncate rounded-lg border border-line bg-rimba-50 px-3.5 py-2.5 text-sm font-medium text-ink-900">
                                {{ $kawasan->nama_wilayah ?? 'Wilayah Utama' }}
                            </div>
                        </div>
                    </div>

                    <div>
                        <label for="sumber_id" class="field-label text-xs text-ink-500">Sumber batas</label>
                        <select
                            id="sumber_id"
                            name="sumber_id"
                            x-model="selectedSumberId"
                            class="field-input py-2.5"
                        >
                            <option value="">Digitasi internal — data eksisting</option>
                            @foreach ($daftarSumber as $sumber)
                                <option value="{{ $sumber->sumber_id }}" @selected($kawasan->sumber_id == $sumber->sumber_id)>
                                    {{ $sumber->nama_sumber }} ({{ $sumber->kode_crs }})
                                </option>
                            @endforeach
                        </select>
                    </div>

                    {{-- 3 Kartu Metrik --}}
                    <div class="grid grid-cols-3 gap-2.5 pt-1">
                        <div class="rounded-xl border border-line bg-rimba-50/70 p-3">
                            <span class="block text-[11px] font-medium text-ink-400">Jumlah titik</span>
                            <span class="mt-1 block text-xl font-bold text-ink-900 tabular-nums" x-text="points.length"></span>
                        </div>
                        <div class="rounded-xl border border-line bg-rimba-50/70 p-3">
                            <span class="block text-[11px] font-medium text-ink-400">Luas estimasi</span>
                            <span class="mt-1 block text-xl font-bold text-ink-900 tabular-nums">
                                <span x-text="formattedArea"></span>
                                <span class="text-xs font-semibold text-ink-500">ha</span>
                            </span>
                        </div>
                        <div class="rounded-xl border border-line bg-rimba-50/70 p-3">
                            <span class="block text-[11px] font-medium text-ink-400">Validasi</span>
                            <span
                                class="mt-1 block text-xl font-bold"
                                :class="{
                                    'text-amber-ink': validationStatus === 'Belum',
                                    'text-rimba-700': validationStatus === 'Valid',
                                    'text-danger-ink': validationStatus === 'Gagal'
                                }"
                                x-text="validationStatus"
                            ></span>
                        </div>
                    </div>

                    {{-- Kotak Status Validasi Dinamis --}}
                    <div
                        x-show="validationStatus === 'Belum'"
                        class="rounded-xl border border-amber-ink/20 bg-amber-soft px-4 py-3 text-amber-ink"
                    >
                        <div class="text-xs font-semibold">Perlu validasi</div>
                        <p class="mt-0.5 text-xs opacity-90 leading-relaxed">
                            Validasi geometri, batas wilayah, CRS, dan luas nyata perlu diperiksa sebelum disimpan.
                        </p>
                    </div>

                    <div
                        x-show="validationStatus === 'Valid'"
                        x-cloak
                        class="rounded-xl border border-rimba-600/20 bg-rimba-100 px-4 py-3 text-rimba-700"
                    >
                        <div class="text-xs font-semibold">Geometri siap disimpan</div>
                        <p class="mt-0.5 text-xs opacity-90 leading-relaxed" x-text="validationMessage"></p>
                    </div>

                    <div
                        x-show="validationStatus === 'Gagal'"
                        x-cloak
                        class="rounded-xl border border-danger-ink/20 bg-danger-soft px-4 py-3 text-danger-ink"
                    >
                        <div class="text-xs font-semibold">Geometri tidak valid</div>
                        <p class="mt-0.5 text-xs opacity-90 leading-relaxed" x-text="validationMessage"></p>
                    </div>

                    {{-- Aturan Validasi --}}
                    <div class="pt-1">
                        <h3 class="mb-2 text-xs font-bold uppercase tracking-wider text-ink-400">Aturan validasi</h3>
                        <ul class="space-y-1.5 text-xs text-ink-500">
                            <li class="flex items-center gap-2">
                                <span class="h-1.5 w-1.5 rounded-full bg-rimba-600"></span>
                                <span>Minimal tiga titik, area tidak nol</span>
                            </li>
                            <li class="flex items-center gap-2">
                                <span class="h-1.5 w-1.5 rounded-full bg-rimba-600"></span>
                                <span>Tidak ada polygon yang tumpang tindih sendiri</span>
                            </li>
                            <li class="flex items-center gap-2">
                                <span class="h-1.5 w-1.5 rounded-full bg-rimba-600"></span>
                                <span>Jangan menganggap batas demo legal</span>
                            </li>
                        </ul>
                    </div>

                    {{-- Footer Tombol Kanan --}}
                    <div class="grid grid-cols-1 gap-3 border-t border-line pt-4 sm:grid-cols-2">
                        <button
                            type="button"
                            @click="validateGeometry()"
                            class="btn-secondary w-full"
                        >
                            Validasi ulang
                        </button>

                        <button
                            type="button"
                            @click="submitDigitasi('final')"
                            class="btn-primary w-full"
                        >
                            Simpan batas
                        </button>
                    </div>
                </div>
            </form>
        </section>
    </div>

    {{-- Riwayat Versi Batas Kawasan --}}
    <x-ui.card class="p-5 sm:p-6">
        <div class="mb-4 flex flex-wrap items-center justify-between gap-2">
            <div>
                <h2 class="text-base font-bold text-ink-900">Riwayat Versi Batas Kawasan</h2>
                <p class="mt-0.5 text-xs text-ink-500">Setiap perubahan digitasi atau impor GeoJSON disimpan sebagai versi baru tanpa menimpa riwayat lama.</p>
            </div>
            <x-ui.badge variant="success">Total {{ count($riwayatVersi) }} versi</x-ui.badge>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full border-collapse text-left text-xs">
                <thead>
                    <tr class="border-b border-line bg-rimba-50/70 text-[11px] uppercase tracking-wider text-ink-400">
                        <th class="px-3 py-2.5 font-semibold">Versi</th>
                        <th class="px-3 py-2.5 font-semibold">CRS</th>
                        <th class="px-3 py-2.5 font-semibold">Luas Estimasi</th>
                        <th class="px-3 py-2.5 font-semibold">Status Validasi</th>
                        <th class="px-3 py-2.5 font-semibold">Catatan Validasi</th>
                        <th class="px-3 py-2.5 font-semibold">Dibuat Oleh</th>
                        <th class="px-3 py-2.5 font-semibold">Waktu Simpan</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    @forelse ($riwayatVersi as $versi)
                        <tr class="hover:bg-rimba-50/40">
                            <td class="px-3 py-3 font-bold text-ink-900">v{{ $versi->nomor_versi }}</td>
                            <td class="px-3 py-3 font-mono text-ink-500">{{ $versi->kode_crs }}</td>
                            <td class="px-3 py-3 font-semibold text-ink-900 tabular-nums">{{ number_format((float) $versi->luas_hektar, 2, ',', '.') }} ha</td>
                            <td class="px-3 py-3">
                                <x-ui.badge variant="success">{{ $versi->status_validasi }}</x-ui.badge>
                            </td>
                            <td class="px-3 py-3 text-ink-500">{{ $versi->pesan_validasi }}</td>
                            <td class="px-3 py-3 text-ink-700">{{ $versi->pembuat ?? 'Admin Sistem' }}</td>
                            <td class="px-3 py-3 text-ink-400">{{ \Carbon\Carbon::parse($versi->dibuat_pada)->translatedFormat('d M Y, H:i') }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-3 py-8 text-center text-sm text-ink-400">
                                Belum ada riwayat batas tersimpan untuk kawasan ini. Klik peta di atas untuk mulai digitasi atau impor file GeoJSON.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </x-ui.card>
</div>
@endsection

@push('scripts')
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" crossorigin=""></script>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.14.9/dist/cdn.min.js"></script>
    <script>
        function batasKawasanEditor({ initialGeojson, hasSavedBoundary }) {
            return {
                mode: 'digitasi',
                isDrawing: true,
                basemap: 'minimalis',
                points: [],
                markers: [],
                polygonLayer: null,
                map: null,
                tileLayers: {},
                selectedSumberId: '{{ $kawasan->sumber_id ?? '' }}',
                validationStatus: hasSavedBoundary ? 'Valid' : 'Belum',
                validationMessage: hasSavedBoundary
                    ? 'Batas kawasan aktif telah tervalidasi dengan standar PostGIS WGS 84.'
                    : '',
                geojsonString: '',
                modeSimpan: 'final',

                init() {
                    this.$nextTick(() => {
                        const defaultCenter = [-6.785, 107.125];
                        this.map = L.map('map-digitasi', {
                            zoomControl: false,
                        }).setView(defaultCenter, 12);

                        L.control.zoom({ position: 'bottomright' }).addTo(this.map);

                        // Basemap selaras dengan fitur Peta Interaktif (OSM + Esri Satelit)
                        this.tileLayers = {
                            osm: L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                                attribution: '&copy; <a href="https://www.openstreetmap.org/copyright" target="_blank" rel="noopener">OpenStreetMap</a> contributors · RimbaWatch GIS',
                                maxZoom: 19,
                                className: 'osm-minimal-tiles',
                            }),
                            satelit: L.tileLayer('https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}', {
                                attribution: 'Tiles &copy; <a href="https://www.esri.com/" target="_blank" rel="noopener">Esri</a> &mdash; Source: Esri, Maxar, Earthstar Geographics',
                                maxZoom: 19,
                            }),
                            satelitLabels: L.tileLayer('https://services.arcgisonline.com/ArcGIS/rest/services/Reference/World_Boundaries_and_Places/MapServer/tile/{z}/{y}/{x}', {
                                maxZoom: 19,
                                opacity: 0.85,
                            }),
                        };

                        this.tileLayers.osm.addTo(this.map);

                        if (initialGeojson) {
                            try {
                                const parsed = JSON.parse(initialGeojson);
                                const coords = parsed.type === 'MultiPolygon'
                                    ? parsed.coordinates[0][0]
                                    : parsed.coordinates[0];

                                if (Array.isArray(coords) && coords.length > 3) {
                                    const ring = coords.slice(0, -1);
                                    this.points = ring.map(c => [c[1], c[0]]);
                                    this.isDrawing = false;
                                    this.renderPolygon(true);
                                }
                            } catch (e) {
                                console.error('Gagal mem-parsing GeoJSON awal:', e);
                            }
                        }

                        this.map.on('click', (e) => {
                            if (!this.isDrawing) return;
                            this.points.push([e.latlng.lat, e.latlng.lng]);
                            this.validationStatus = 'Belum';
                            this.renderPolygon(false);
                        });
                    });
                },

                setBasemap(nama) {
                    if (!this.map || this.basemap === nama) return;

                    if (nama === 'satelit') {
                        if (this.map.hasLayer(this.tileLayers.osm)) {
                            this.map.removeLayer(this.tileLayers.osm);
                        }
                        if (!this.map.hasLayer(this.tileLayers.satelit)) {
                            this.tileLayers.satelit.addTo(this.map);
                        }
                        if (!this.map.hasLayer(this.tileLayers.satelitLabels)) {
                            this.tileLayers.satelitLabels.addTo(this.map);
                        }
                    } else {
                        if (this.map.hasLayer(this.tileLayers.satelit)) {
                            this.map.removeLayer(this.tileLayers.satelit);
                        }
                        if (this.map.hasLayer(this.tileLayers.satelitLabels)) {
                            this.map.removeLayer(this.tileLayers.satelitLabels);
                        }
                        if (!this.map.hasLayer(this.tileLayers.osm)) {
                            this.tileLayers.osm.addTo(this.map);
                        }

                        const container = this.tileLayers.osm.getContainer();
                        if (container) {
                            container.classList.toggle('osm-minimal-tiles', nama === 'minimalis');
                        }
                    }

                    this.basemap = nama;
                },

                toggleDrawMode() {
                    this.isDrawing = !this.isDrawing;
                },

                undoPoint() {
                    if (this.points.length === 0) return;
                    this.points.pop();
                    this.validationStatus = 'Belum';
                    this.renderPolygon(false);
                },

                resetPolygon() {
                    this.points = [];
                    this.isDrawing = true;
                    this.validationStatus = 'Belum';
                    this.geojsonString = '';
                    this.renderPolygon(false);
                },

                renderPolygon(fitBounds = false) {
                    if (this.polygonLayer) {
                        this.map.removeLayer(this.polygonLayer);
                        this.polygonLayer = null;
                    }
                    this.markers.forEach(m => this.map.removeLayer(m));
                    this.markers = [];

                    const vertexIcon = L.divIcon({
                        className: 'vertex-handle',
                        iconSize: [12, 12],
                        iconAnchor: [6, 6]
                    });

                    this.points.forEach((latlng, idx) => {
                        const marker = L.marker(latlng, {
                            icon: vertexIcon,
                            draggable: true
                        }).addTo(this.map);

                        marker.on('drag', (e) => {
                            const pos = e.target.getLatLng();
                            this.points[idx] = [pos.lat, pos.lng];
                            this.validationStatus = 'Belum';
                            this.updatePolygonShapeOnly();
                        });

                        this.markers.push(marker);
                    });

                    this.updatePolygonShapeOnly();

                    if (fitBounds && this.polygonLayer) {
                        this.map.fitBounds(this.polygonLayer.getBounds(), { padding: [50, 50] });
                    }
                },

                updatePolygonShapeOnly() {
                    if (this.polygonLayer) {
                        this.map.removeLayer(this.polygonLayer);
                        this.polygonLayer = null;
                    }

                    if (this.points.length >= 3) {
                        this.polygonLayer = L.polygon(this.points, {
                            color: '#225a38',
                            weight: 2.5,
                            dashArray: '6, 6',
                            fillColor: '#3f8f63',
                            fillOpacity: 0.24
                        }).addTo(this.map);

                        this.syncGeojsonInput();
                    } else if (this.points.length === 2) {
                        this.polygonLayer = L.polyline(this.points, {
                            color: '#225a38',
                            weight: 2.5,
                            dashArray: '6, 6'
                        }).addTo(this.map);
                        this.geojsonString = '';
                    } else {
                        this.geojsonString = '';
                    }
                },

                syncGeojsonInput() {
                    if (this.points.length < 3) {
                        this.geojsonString = '';
                        return;
                    }
                    const ring = this.points.map(p => [Number(p[1].toFixed(7)), Number(p[0].toFixed(7))]);
                    ring.push(ring[0]);

                    const geojson = {
                        type: 'Polygon',
                        coordinates: [ring]
                    };
                    this.geojsonString = JSON.stringify(geojson);
                },

                get areaHectares() {
                    if (this.points.length < 3) return 0;
                    const R = 6378137;
                    let total = 0;
                    const len = this.points.length;

                    for (let i = 0; i < len; i++) {
                        const [lat1, lon1] = this.points[i];
                        const [lat2, lon2] = this.points[(i + 1) % len];
                        const radLat1 = lat1 * Math.PI / 180;
                        const radLat2 = lat2 * Math.PI / 180;
                        const dLon = (lon2 - lon1) * Math.PI / 180;
                        total += dLon * (2 + Math.sin(radLat1) + Math.sin(radLat2));
                    }

                    const areaSqMeters = Math.abs(total * R * R / 2);
                    return areaSqMeters / 10000;
                },

                get formattedArea() {
                    return this.areaHectares.toLocaleString('id-ID', {
                        minimumFractionDigits: 1,
                        maximumFractionDigits: 1
                    });
                },

                validateGeometry() {
                    if (this.points.length < 3) {
                        this.validationStatus = 'Gagal';
                        this.validationMessage = 'Minimal diperlukan 3 titik sudut untuk membentuk poligon batas kawasan.';
                        return false;
                    }

                    if (this.areaHectares <= 0.0001) {
                        this.validationStatus = 'Gagal';
                        this.validationMessage = 'Luas area poligon bernilai nol. Pastikan titik-titik tidak segaris.';
                        return false;
                    }

                    if (this.hasSelfIntersection(this.points)) {
                        this.validationStatus = 'Gagal';
                        this.validationMessage = 'Poligon terdeteksi tumpang tindih / menyilang sendiri (self-intersecting).';
                        return false;
                    }

                    this.syncGeojsonInput();
                    this.validationStatus = 'Valid';
                    this.validationMessage = `Geometri valid (${this.points.length} titik, estimasi ${this.formattedArea} ha, WGS 84 / EPSG:4326).`;
                    return true;
                },

                hasSelfIntersection(pts) {
                    const n = pts.length;
                    if (n < 4) return false;

                    const ccw = (a, b, c) => (c[0] - a[0]) * (b[1] - a[1]) > (b[0] - a[0]) * (c[1] - a[1]);
                    const intersect = (a, b, c, d) => ccw(a, c, d) !== ccw(b, c, d) && ccw(a, b, c) !== ccw(a, b, d);

                    for (let i = 0; i < n; i++) {
                        const a = pts[i];
                        const b = pts[(i + 1) % n];
                        for (let j = i + 2; j < n; j++) {
                            if (i === 0 && j === n - 1) continue;
                            const c = pts[j];
                            const d = pts[(j + 1) % n];
                            if (intersect(a, b, c, d)) return true;
                        }
                    }
                    return false;
                },

                submitDigitasi(mode) {
                    if (!this.validateGeometry()) return;
                    this.modeSimpan = mode;
                    this.$nextTick(() => {
                        document.getElementById('form-digitasi').submit();
                    });
                }
            };
        }
    </script>
@endpush
