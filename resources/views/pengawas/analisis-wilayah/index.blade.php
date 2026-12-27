@extends('layouts.app')

@section('title', 'Analisis Spasial per Wilayah - RimbaWatch')
@section('breadcrumb', 'Analisis Wilayah')

@push('styles')
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
    <style>
        #peta-analisis {
            height: 460px;
            width: 100%;
            z-index: 1;
        }
        @media (min-width: 1024px) {
            #peta-analisis {
                height: 540px;
            }
        }
        [x-cloak] {
            display: none !important;
        }
        .osm-minimal-tiles {
            filter: grayscale(65%) brightness(1.06) contrast(0.94);
        }
    </style>
@endpush

@section('content')
<div
    class="space-y-6"
    x-data="analisisWilayahApp(@js($analisis), @js(route('pengawas.analisis-wilayah.data')))"
    x-init="init()"
>
    {{-- Header Halaman --}}
    <div class="rounded-2xl border border-line bg-white p-5 sm:p-6 shadow-sm">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
            <div class="min-w-0">
                <div class="flex flex-wrap items-center gap-2 mb-2">
                    <span class="inline-flex items-center gap-1.5 rounded-full bg-rimba-100 px-3 py-1 text-xs font-semibold text-rimba-700">
                        <span class="h-1.5 w-1.5 rounded-full bg-rimba-600"></span>
                        Portal Pengawas · Analisis Spasial
                    </span>
                    <template x-if="data.filter.nama_wilayah">
                        <span class="inline-flex items-center rounded-full bg-info-soft px-3 py-1 text-xs font-semibold text-info-ink" x-text="'Wilayah: ' + data.filter.nama_wilayah"></span>
                    </template>
                    <template x-if="!data.filter.nama_wilayah">
                        <span class="inline-flex items-center rounded-full bg-rimba-50 px-3 py-1 text-xs font-semibold text-ink-500 border border-line">Seluruh Wilayah</span>
                    </template>
                </div>
                <h1 class="text-2xl font-bold tracking-tight text-ink-900">Analisis Spasial per Wilayah</h1>
                <p class="mt-1 text-sm text-ink-500">
                    Ringkasan agregat laporan kerusakan, sebaran titik panas (hotspot), cakupan kawasan, dan kegiatan konservasi untuk membantu penentuan prioritas peninjauan.
                </p>
            </div>
            <div class="shrink-0">
                <a href="{{ route('pengawas.dashboard') }}" class="btn-secondary text-xs">
                    Kembali ke Dashboard
                </a>
            </div>
        </div>

        {{-- Disclaimer Indikasi Awal (Selalu Tampil) --}}
        <div class="mt-4 flex items-start gap-2.5 rounded-xl border border-amber-ink/20 bg-amber-soft px-4 py-3 text-xs sm:text-sm text-amber-ink" role="note">
            <svg class="mt-0.5 h-4 w-4 shrink-0" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                <path fill-rule="evenodd" d="M18 10a8 8 0 1 1-16 0 8 8 0 0 1 16 0Zm-7-4a1 1 0 1 1-2 0 1 1 0 0 1 2 0ZM9 9a.75.75 0 0 0 0 1.5h.253a.25.25 0 0 1 .244.304l-.459 2.066A1.75 1.75 0 0 0 10.747 15H11a.75.75 0 0 0 0-1.5h-.253a.25.25 0 0 1-.244-.304l.459-2.066A1.75 1.75 0 0 0 9.253 9H9Z" clip-rule="evenodd" />
            </svg>
            <p>
                <strong class="font-semibold">Catatan Penting:</strong>
                <span x-text="data.metadata.catatan_indikasi"></span>
            </p>
        </div>
    </div>

    {{-- Panel Filter (Wilayah Hierarkis & Rentang Waktu) --}}
    <form
        method="GET"
        action="{{ route('pengawas.analisis-wilayah.index') }}"
        @submit.prevent="terapkanFilter()"
        class="rounded-2xl border border-line bg-white p-5 shadow-sm"
        aria-label="Filter Analisis Wilayah"
    >
        <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
            <h2 class="text-sm font-bold text-ink-900">Panel Filter</h2>
            <span x-show="loading" x-cloak class="inline-flex items-center gap-1.5 text-xs font-medium text-rimba-700">
                <svg class="h-3.5 w-3.5 animate-spin" viewBox="0 0 24 24" fill="none">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3"></circle>
                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"></path>
                </svg>
                Memperbarui data…
            </span>
        </div>

        <div x-show="errorMsg" x-cloak class="mb-3 rounded-xl border border-danger-ink/20 bg-danger-soft px-4 py-2.5 text-xs font-medium text-danger-ink" role="alert" x-text="errorMsg"></div>

        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-12 items-end">
            <div class="lg:col-span-5">
                <label for="filter-wilayah" class="block text-xs font-semibold text-ink-500">Wilayah (Provinsi → Kab/Kota → Kec/Desa)</label>
                <select
                    id="filter-wilayah"
                    name="wilayah_id"
                    x-model="filter.wilayah_id"
                    class="mt-1 field-input py-2"
                >
                    <option value="">Seluruh Wilayah Cakupan</option>
                    @foreach ($opsiWilayah as $wilayah)
                        <option
                            value="{{ $wilayah['wilayah_id'] }}"
                            @selected((int) ($filter['wilayah_id'] ?? 0) === (int) $wilayah['wilayah_id'])
                        >
                            {{ $wilayah['label_hierarki'] }}@if(!empty($wilayah['tingkat_wilayah'])) ({{ ucwords(strtolower($wilayah['tingkat_wilayah'])) }})@endif
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="lg:col-span-2">
                <label for="filter-dari" class="block text-xs font-semibold text-ink-500">Tanggal Mulai</label>
                <input
                    id="filter-dari"
                    name="dari"
                    type="date"
                    x-model="filter.dari"
                    value="{{ $filter['dari'] ?? '' }}"
                    class="mt-1 field-input py-2"
                >
            </div>

            <div class="lg:col-span-2">
                <label for="filter-sampai" class="block text-xs font-semibold text-ink-500">Tanggal Akhir</label>
                <input
                    id="filter-sampai"
                    name="sampai"
                    type="date"
                    x-model="filter.sampai"
                    value="{{ $filter['sampai'] ?? '' }}"
                    class="mt-1 field-input py-2"
                >
            </div>

            <div class="lg:col-span-3 flex flex-wrap items-center gap-2">
                <button
                    type="submit"
                    :disabled="loading"
                    class="btn-primary flex-1 sm:flex-none text-xs py-2.5 disabled:opacity-60"
                >
                    Terapkan Filter
                </button>
                <button
                    type="button"
                    @click="resetFilter()"
                    :disabled="loading"
                    class="btn-secondary text-xs py-2.5 disabled:opacity-60"
                >
                    Reset
                </button>
            </div>
        </div>
    </form>

    {{-- Kartu Ringkasan (KPI Cards) --}}
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
        {{-- KPI 1: Total Laporan --}}
        <div class="rounded-2xl border border-line bg-white p-5 shadow-sm">
            <span class="text-xs font-semibold uppercase tracking-wider text-ink-400">Total Laporan</span>
            <p class="mt-2 text-2xl font-bold text-ink-900" x-text="formatAngka(data.ringkasan.total_laporan)">{{ $analisis['ringkasan']['total_laporan'] }}</p>
            <span class="mt-1 block text-xs text-ink-500">
                Baru: <strong x-text="jumlahStatus('MENUNGGU_VERIFIKASI')">0</strong>
                · Inspeksi: <strong x-text="jumlahStatus('DALAM_INSPEKSI')">0</strong>
            </span>
        </div>

        {{-- KPI 2: Titik Panas --}}
        <div class="rounded-2xl border border-line bg-white p-5 shadow-sm">
            <span class="text-xs font-semibold uppercase tracking-wider text-danger-ink">Titik Panas</span>
            <p class="mt-2 text-2xl font-bold text-danger-ink" x-text="formatAngka(data.ringkasan.total_titik_panas)">{{ $analisis['ringkasan']['total_titik_panas'] }}</p>
            <span class="mt-1 block text-xs text-ink-500">Indikasi awal (irisan batas kawasan)</span>
        </div>

        {{-- KPI 3: Cakupan Kawasan --}}
        <div class="rounded-2xl border border-line bg-white p-5 shadow-sm">
            <span class="text-xs font-semibold uppercase tracking-wider text-rimba-700">Cakupan Kawasan</span>
            <p class="mt-2 text-2xl font-bold text-rimba-700">
                <span x-text="formatAngka(data.ringkasan.total_kawasan_aktif)">{{ $analisis['ringkasan']['total_kawasan_aktif'] }}</span>
                <span class="text-sm font-semibold text-ink-500">Kawasan</span>
            </p>
            <span class="mt-1 block text-xs text-ink-500">
                Luas: <strong x-text="formatDesimal(data.ringkasan.total_luas_ha) + ' ha'">0 ha</strong>
                (<span x-text="data.ringkasan.kawasan_berbatas">0</span> berbatas valid)
            </span>
        </div>

        {{-- KPI 4: Kegiatan Konservasi --}}
        <div class="rounded-2xl border border-line bg-white p-5 shadow-sm">
            <span class="text-xs font-semibold uppercase tracking-wider text-info-ink">Kegiatan Konservasi</span>
            <p class="mt-2 text-2xl font-bold text-info-ink">
                <span x-text="formatAngka(data.ringkasan.total_kegiatan)">{{ $analisis['ringkasan']['total_kegiatan'] }}</span>
                <span class="text-sm font-semibold text-ink-500">Program</span>
            </p>
            <span class="mt-1 block text-xs text-ink-500">
                Berjalan: <strong x-text="data.ringkasan.kegiatan_per_status.berjalan">0</strong>
                · Selesai: <strong x-text="data.ringkasan.kegiatan_per_status.selesai">0</strong>
            </span>
        </div>
    </div>

    {{-- Konten Utama: Peta (Kiri) & Rincian Data (Kanan) --}}
    <div class="grid grid-cols-1 gap-5 lg:grid-cols-12 items-start">
        {{-- Peta Analisis Spasial (Leaflet + GeoJSON) --}}
        <div class="lg:col-span-8 flex flex-col gap-3">
            <div class="rounded-2xl border border-line bg-white p-3 shadow-sm">
                {{-- Kontrol Layer (Alpine.js) & Basemap --}}
                <div class="mb-3 flex flex-col gap-2.5 sm:flex-row sm:items-center sm:justify-between px-1">
                    <div class="flex flex-wrap items-center gap-x-4 gap-y-2 text-xs font-medium text-ink-700">
                        <label class="inline-flex items-center gap-1.5 cursor-pointer select-none">
                            <input type="checkbox" x-model="layers.batas_kawasan" @change="toggleLayer('batas_kawasan')" class="h-3.5 w-3.5 rounded border-line-strong text-rimba-600 focus:ring-rimba-500">
                            <span class="inline-block h-2.5 w-2.5 rounded-sm bg-rimba-600/40 border border-rimba-700"></span>
                            <span>Batas Kawasan (<span x-text="data.geojson.batas_kawasan.features.length">0</span>)</span>
                        </label>
                        <label class="inline-flex items-center gap-1.5 cursor-pointer select-none">
                            <input type="checkbox" x-model="layers.titik_panas" @change="toggleLayer('titik_panas')" class="h-3.5 w-3.5 rounded border-line-strong text-red-600 focus:ring-red-500">
                            <span class="inline-block h-2.5 w-2.5 rounded-full bg-red-600"></span>
                            <span>Titik Panas (<span x-text="data.geojson.titik_panas.features.length">0</span>)</span>
                        </label>
                        <label class="inline-flex items-center gap-1.5 cursor-pointer select-none">
                            <input type="checkbox" x-model="layers.laporan" @change="toggleLayer('laporan')" class="h-3.5 w-3.5 rounded border-line-strong text-amber-600 focus:ring-amber-500">
                            <span class="inline-block h-2.5 w-2.5 rounded-full bg-amber-500"></span>
                            <span>Lokasi Laporan (<span x-text="data.geojson.laporan.features.length">0</span>)</span>
                        </label>
                        <label class="inline-flex items-center gap-1.5 cursor-pointer select-none">
                            <input type="checkbox" x-model="layers.kegiatan" @change="toggleLayer('kegiatan')" class="h-3.5 w-3.5 rounded border-line-strong text-blue-600 focus:ring-blue-500">
                            <span class="inline-block h-2.5 w-2.5 rounded-full bg-blue-600"></span>
                            <span>Konservasi (<span x-text="data.geojson.kegiatan.features.length">0</span>)</span>
                        </label>
                    </div>

                    <div class="inline-flex items-center gap-1 rounded-xl border border-line bg-rimba-50 p-1 text-[11px] font-semibold self-start sm:self-auto">
                        <button type="button" @click="setBasemap('minimalis')" :class="basemap === 'minimalis' ? 'bg-rimba-900 text-white' : 'text-ink-500 hover:bg-white'" class="rounded-lg px-2.5 py-1 transition">Minimalis</button>
                        <button type="button" @click="setBasemap('standar')" :class="basemap === 'standar' ? 'bg-rimba-900 text-white' : 'text-ink-500 hover:bg-white'" class="rounded-lg px-2.5 py-1 transition">Standar</button>
                        <button type="button" @click="setBasemap('satelit')" :class="basemap === 'satelit' ? 'bg-rimba-900 text-white' : 'text-ink-500 hover:bg-white'" class="rounded-lg px-2.5 py-1 transition">Satelit</button>
                    </div>
                </div>

                {{-- Canvas Peta --}}
                <div class="relative overflow-hidden rounded-xl border border-line bg-rimba-50">
                    <div id="peta-analisis"></div>

                    {{-- Empty State Overlay di atas peta --}}
                    <div
                        x-show="totalFiturPeta() === 0"
                        x-cloak
                        class="pointer-events-none absolute inset-x-4 bottom-4 z-[450] flex justify-center"
                    >
                        <div class="rounded-xl border border-line bg-white/95 px-4 py-2.5 text-center text-xs font-medium text-ink-500 shadow-sm backdrop-blur-xs">
                            Tidak ada data spasial tercatat untuk wilayah dan periode ini.
                        </div>
                    </div>

                    {{-- Tombol Reset Extent --}}
                    <button
                        type="button"
                        @click="fitToVisibleLayers()"
                        title="Sesuaikan tampilan peta ke wilayah terpilih"
                        class="absolute top-3 right-3 z-[450] rounded-lg border border-line bg-white/95 px-2.5 py-1.5 text-[11px] font-semibold text-ink-700 shadow-sm transition hover:bg-rimba-50"
                    >
                        Fokus Wilayah
                    </button>
                </div>

                {{-- Legenda Ringkas --}}
                <div class="mt-2.5 flex flex-wrap items-center justify-between gap-2 px-1 text-[11px] text-ink-400">
                    <span>Klik poligon atau penanda pada peta untuk melihat detail (identitas pelapor tidak ditampilkan).</span>
                    <span class="font-mono">WGS 84 · EPSG:4326</span>
                </div>
            </div>
        </div>

        {{-- Panel Rincian per Status, Kategori, dan Konservasi --}}
        <div class="lg:col-span-4 flex flex-col gap-4">
            {{-- Empty State Card bila seluruh agregat = 0 --}}
            <template x-if="data.kosong">
                <div class="rounded-2xl border border-dashed border-line-strong bg-white p-6 text-center shadow-sm">
                    <p class="text-sm font-semibold text-ink-900">Tidak ada data tercatat</p>
                    <p class="mt-1 text-xs text-ink-500">Tidak ada data tercatat untuk wilayah dan periode ini. Coba perluas rentang tanggal atau pilih wilayah induk.</p>
                </div>
            </template>

            {{-- Laporan per Status --}}
            <section class="rounded-2xl border border-line bg-white p-5 shadow-sm">
                <div class="mb-3 flex items-center justify-between">
                    <h2 class="text-sm font-bold text-ink-900">Laporan per Status</h2>
                    <span class="text-xs font-semibold text-ink-400" x-text="'Total: ' + formatAngka(data.ringkasan.total_laporan)"></span>
                </div>
                <div class="divide-y divide-line">
                    <template x-for="item in data.ringkasan.laporan_per_status" :key="item.kode">
                        <div class="flex items-center justify-between py-2 text-sm">
                            <span
                                class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-semibold"
                                :class="badgeVariantClass(item.variant)"
                                x-text="item.label"
                            ></span>
                            <span class="font-bold text-ink-900 tabular-nums" x-text="formatAngka(item.jumlah)"></span>
                        </div>
                    </template>
                </div>
            </section>

            {{-- Laporan per Kategori --}}
            <section class="rounded-2xl border border-line bg-white p-5 shadow-sm">
                <h2 class="mb-3 text-sm font-bold text-ink-900">Laporan per Kategori</h2>
                <div class="space-y-3">
                    <template x-for="item in data.ringkasan.laporan_per_kategori" :key="item.kode">
                        <div>
                            <div class="mb-1 flex items-center justify-between text-xs">
                                <span class="font-medium text-ink-700" x-text="item.label"></span>
                                <span class="font-bold text-ink-900 tabular-nums" x-text="formatAngka(item.jumlah)"></span>
                            </div>
                            <div class="h-1.5 w-full overflow-hidden rounded-full bg-rimba-50">
                                <div
                                    class="h-full rounded-full bg-rimba-600 transition-all duration-300"
                                    :style="'width: ' + persentase(item.jumlah, data.ringkasan.total_laporan) + '%'"
                                ></div>
                            </div>
                        </div>
                    </template>
                </div>
            </section>

            {{-- Ringkasan Kegiatan Konservasi --}}
            <section class="rounded-2xl border border-line bg-white p-5 shadow-sm">
                <div class="mb-3 flex items-center justify-between">
                    <h2 class="text-sm font-bold text-ink-900">Kegiatan Konservasi</h2>
                    <span class="text-xs font-semibold text-ink-400" x-text="formatAngka(data.ringkasan.total_kegiatan) + ' program'"></span>
                </div>
                <div class="grid grid-cols-2 gap-2 text-xs">
                    <div class="rounded-xl bg-rimba-50 p-2.5">
                        <span class="block text-ink-500">Direncanakan</span>
                        <span class="mt-0.5 block text-base font-bold text-ink-900" x-text="data.ringkasan.kegiatan_per_status.direncanakan">0</span>
                    </div>
                    <div class="rounded-xl bg-amber-soft/70 p-2.5">
                        <span class="block text-amber-ink">Berjalan</span>
                        <span class="mt-0.5 block text-base font-bold text-amber-ink" x-text="data.ringkasan.kegiatan_per_status.berjalan">0</span>
                    </div>
                    <div class="rounded-xl bg-rimba-100/80 p-2.5">
                        <span class="block text-rimba-700">Selesai</span>
                        <span class="mt-0.5 block text-base font-bold text-rimba-700" x-text="data.ringkasan.kegiatan_per_status.selesai">0</span>
                    </div>
                    <div class="rounded-xl bg-danger-soft/70 p-2.5">
                        <span class="block text-danger-ink">Dibatalkan</span>
                        <span class="mt-0.5 block text-base font-bold text-danger-ink" x-text="data.ringkasan.kegiatan_per_status.dibatalkan">0</span>
                    </div>
                </div>

                <template x-if="data.ringkasan.realisasi_kegiatan.jumlah_terukur > 0">
                    <div class="mt-3 rounded-xl border border-line bg-rimba-50/50 p-3 text-xs space-y-1">
                        <p class="font-semibold text-ink-900">Realisasi Tercatat (<span x-text="data.ringkasan.realisasi_kegiatan.jumlah_terukur"></span> kegiatan)</p>
                        <div class="flex justify-between text-ink-500">
                            <span>Area terealisasi</span>
                            <strong class="text-ink-900" x-text="data.ringkasan.realisasi_kegiatan.total_area_ha !== null ? formatDesimal(data.ringkasan.realisasi_kegiatan.total_area_ha) + ' ha' : 'Belum diukur'"></strong>
                        </div>
                        <div class="flex justify-between text-ink-500">
                            <span>Jumlah pohon</span>
                            <strong class="text-ink-900" x-text="data.ringkasan.realisasi_kegiatan.total_pohon !== null ? formatAngka(data.ringkasan.realisasi_kegiatan.total_pohon) + ' batang' : 'Belum diukur'"></strong>
                        </div>
                        <div class="flex justify-between text-ink-500">
                            <span>Rata kelangsungan hidup</span>
                            <strong class="text-ink-900" x-text="data.ringkasan.realisasi_kegiatan.rata_kelangsungan_hidup !== null ? data.ringkasan.realisasi_kegiatan.rata_kelangsungan_hidup + '%' : 'Belum diukur'"></strong>
                        </div>
                    </div>
                </template>
            </section>
        </div>
    </div>

    {{-- Footer Metadata & Keterlacakan Data --}}
    <section class="rounded-2xl border border-line bg-white p-5 shadow-sm">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div class="space-y-1 text-xs text-ink-500">
                <p class="font-semibold text-ink-900">Metadata &amp; Keterlacakan Sumber Data</p>
                <p>
                    Sumber:
                    <template x-if="data.metadata.sumber.length > 0">
                        <span class="font-medium text-ink-700" x-text="data.metadata.sumber.map(s => s.nama_sumber).join(', ')"></span>
                    </template>
                    <template x-if="data.metadata.sumber.length === 0">
                        <span class="text-ink-400">Belum ada sumber data terdaftar</span>
                    </template>
                    <span class="mx-2 text-line-strong">|</span>
                    Diperbarui:
                    <strong class="text-ink-700" x-text="data.metadata.terakhir_diperbarui_label ?? 'Belum pernah disinkronkan'"></strong>
                </p>
            </div>

            <div class="shrink-0">
                <template x-if="data.metadata.ada_data_usang">
                    <span class="inline-flex items-center gap-1.5 rounded-full bg-amber-soft px-3 py-1 text-xs font-semibold text-amber-ink">
                        <span class="h-2 w-2 rounded-full bg-amber-ink"></span>
                        Peringatan Data Usang
                    </span>
                </template>
                <template x-if="!data.metadata.ada_data_usang">
                    <span class="inline-flex items-center gap-1.5 rounded-full bg-rimba-100 px-3 py-1 text-xs font-semibold text-rimba-700">
                        <span class="h-2 w-2 rounded-full bg-rimba-600"></span>
                        Status Data: Aktif
                    </span>
                </template>
            </div>
        </div>

        <template x-if="data.metadata.sumber.length > 0">
            <div class="mt-3 flex flex-wrap gap-2">
                <template x-for="sumber in data.metadata.sumber" :key="sumber.sumber_id">
                    <span
                        class="inline-flex items-center gap-1.5 rounded-lg border px-2.5 py-1 text-[11px]"
                        :class="sumber.is_usang ? 'border-amber-ink/30 bg-amber-soft/60 text-amber-ink' : 'border-line bg-rimba-50 text-ink-600'"
                    >
                        <strong x-text="sumber.nama_sumber"></strong>
                        <span class="opacity-70">·</span>
                        <span x-text="sumber.label_kebaruan"></span>
                    </span>
                </template>
            </div>
        </template>
    </section>
</div>
@endsection

@push('scripts')
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.14.9/dist/cdn.min.js"></script>
    <script>
        function analisisWilayahApp(initialData, dataUrl) {
            return {
                data: initialData,
                dataUrl,
                loading: false,
                errorMsg: '',
                basemap: 'minimalis',
                filter: {
                    wilayah_id: initialData.filter?.wilayah_id ? String(initialData.filter.wilayah_id) : '',
                    dari: initialData.filter?.dari ?? '',
                    sampai: initialData.filter?.sampai ?? '',
                },
                layers: {
                    batas_kawasan: true,
                    titik_panas: true,
                    laporan: true,
                    kegiatan: true,
                },
                map: null,
                tileLayers: {},
                geoLayers: {
                    batas_kawasan: null,
                    titik_panas: null,
                    laporan: null,
                    kegiatan: null,
                },

                init() {
                    this.$nextTick(() => {
                        this.initMap();
                        this.renderLayers();
                        this.fitToVisibleLayers();
                    });
                },

                initMap() {
                    if (this.map) return;

                    this.map = L.map('peta-analisis', {
                        center: [-2.5, 113.5],
                        zoom: 5,
                        scrollWheelZoom: true,
                    });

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

                esc(val) {
                    const div = document.createElement('div');
                    div.textContent = val ?? '';
                    return div.innerHTML;
                },

                renderLayers() {
                    if (!this.map) return;

                    Object.values(this.geoLayers).forEach((layer) => {
                        if (layer && this.map.hasLayer(layer)) {
                            this.map.removeLayer(layer);
                        }
                    });

                    // 1. Batas Kawasan (Polygon / MultiPolygon)
                    this.geoLayers.batas_kawasan = L.geoJSON(this.data.geojson.batas_kawasan, {
                        style: () => ({
                            color: '#225a38',
                            weight: 2,
                            fillColor: '#3f8f63',
                            fillOpacity: 0.22,
                        }),
                        onEachFeature: (feature, layer) => {
                            const p = feature.properties || {};
                            layer.bindPopup(
                                `<div class="text-xs space-y-1">
                                    <p class="font-bold text-emerald-900">${this.esc(p.nama_kawasan)}</p>
                                    <p class="text-slate-600">${this.esc(p.jenis_kawasan)} · ${this.esc(p.status_kawasan)}</p>
                                    <p class="text-slate-600">Wilayah: ${this.esc(p.nama_wilayah || '-')}</p>
                                    <p class="text-slate-600">Luas: <strong>${this.formatDesimal(p.luas_ha)} ha</strong> (v${this.esc(p.nomor_versi)})</p>
                                    <p class="text-[10px] text-slate-400">Sumber: ${this.esc(p.sumber_nama || '-')} · ${this.esc(p.kode_crs)}</p>
                                </div>`
                            );
                        },
                    });

                    // 2. Titik Panas (Hotspot)
                    this.geoLayers.titik_panas = L.geoJSON(this.data.geojson.titik_panas, {
                        pointToLayer: (feature, latlng) => {
                            const kelas = feature.properties?.kelas_keyakinan;
                            const color = kelas === 'TINGGI' ? '#b91c1c' : (kelas === 'SEDANG' ? '#ea580c' : '#f59e0b');
                            return L.circleMarker(latlng, {
                                radius: 6,
                                fillColor: color,
                                color: '#ffffff',
                                weight: 1.5,
                                fillOpacity: 0.9,
                            });
                        },
                        onEachFeature: (feature, layer) => {
                            const p = feature.properties || {};
                            layer.bindPopup(
                                `<div class="text-xs space-y-1">
                                    <p class="font-bold text-red-700">Titik Panas: ${this.esc(p.kode)}</p>
                                    <p class="text-slate-600">Keyakinan: <strong>${this.esc(p.label_keyakinan || '-')}</strong>${p.nilai_keyakinan !== null ? ' (' + p.nilai_keyakinan + ')' : ''}</p>
                                    <p class="text-slate-600">Kawasan: ${this.esc(p.nama_kawasan || '-')}</p>
                                    <p class="text-slate-600">Sumber: ${this.esc(p.sumber)}</p>
                                    <p class="text-[10px] font-semibold text-amber-700">${this.esc(p.catatan)}</p>
                                </div>`
                            );
                        },
                    });

                    // 3. Lokasi Laporan (tanpa identitas pribadi pelapor)
                    this.geoLayers.laporan = L.geoJSON(this.data.geojson.laporan, {
                        pointToLayer: (feature, latlng) => {
                            return L.circleMarker(latlng, {
                                radius: 6,
                                fillColor: '#d97706',
                                color: '#ffffff',
                                weight: 1.5,
                                fillOpacity: 0.92,
                            });
                        },
                        onEachFeature: (feature, layer) => {
                            const p = feature.properties || {};
                            layer.bindPopup(
                                `<div class="text-xs space-y-1">
                                    <p class="font-bold text-amber-800">Laporan ${this.esc(p.kode)}</p>
                                    <p class="text-slate-600">Kategori: <strong>${this.esc(p.label_kategori)}</strong></p>
                                    <p class="text-slate-600">Status: <strong>${this.esc(p.label_status)}</strong></p>
                                    <p class="text-slate-600">Wilayah: ${this.esc(p.nama_wilayah || '-')}</p>
                                    <p class="text-slate-600">Kawasan: ${this.esc(p.nama_kawasan || '-')}</p>
                                </div>`
                            );
                        },
                    });

                    // 4. Kegiatan Konservasi
                    this.geoLayers.kegiatan = L.geoJSON(this.data.geojson.kegiatan, {
                        pointToLayer: (feature, latlng) => {
                            return L.circleMarker(latlng, {
                                radius: 7,
                                fillColor: '#2563eb',
                                color: '#ffffff',
                                weight: 2,
                                fillOpacity: 0.9,
                            });
                        },
                        onEachFeature: (feature, layer) => {
                            const p = feature.properties || {};
                            layer.bindPopup(
                                `<div class="text-xs space-y-1">
                                    <p class="font-bold text-blue-800">${this.esc(p.nama_kegiatan)}</p>
                                    <p class="text-slate-600">${this.esc(p.jenis_kegiatan)} · <strong>${this.esc(p.label_status)}</strong></p>
                                    <p class="text-slate-600">Kawasan: ${this.esc(p.nama_kawasan || '-')}</p>
                                    ${p.area_terealisasi !== null ? `<p class="text-slate-600">Realisasi area: <strong>${this.formatDesimal(p.area_terealisasi)} ha</strong></p>` : ''}
                                    ${p.jumlah_pohon !== null ? `<p class="text-slate-600">Pohon ditanam: <strong>${this.formatAngka(p.jumlah_pohon)}</strong></p>` : ''}
                                </div>`
                            );
                        },
                    });

                    Object.keys(this.geoLayers).forEach((key) => {
                        if (this.layers[key] && this.geoLayers[key]) {
                            this.geoLayers[key].addTo(this.map);
                        }
                    });
                },

                toggleLayer(key) {
                    const layer = this.geoLayers[key];
                    if (!this.map || !layer) return;
                    if (this.layers[key]) {
                        layer.addTo(this.map);
                    } else {
                        this.map.removeLayer(layer);
                    }
                },

                fitToVisibleLayers() {
                    if (!this.map) return;
                    const group = L.featureGroup();
                    Object.keys(this.geoLayers).forEach((key) => {
                        if (this.layers[key] && this.geoLayers[key] && this.geoLayers[key].getLayers().length > 0) {
                            group.addLayer(this.geoLayers[key]);
                        }
                    });

                    if (group.getLayers().length > 0) {
                        const bounds = group.getBounds();
                        if (bounds.isValid()) {
                            this.map.fitBounds(bounds, { padding: [28, 28], maxZoom: 13 });
                            return;
                        }
                    }

                    this.map.setView([-2.5, 113.5], 5);
                },

                async terapkanFilter() {
                    this.errorMsg = '';

                    if (this.filter.dari && this.filter.sampai && this.filter.sampai < this.filter.dari) {
                        this.errorMsg = 'Tanggal akhir tidak boleh lebih kecil dari tanggal mulai.';
                        return;
                    }

                    const params = new URLSearchParams();
                    if (this.filter.wilayah_id) params.set('wilayah_id', this.filter.wilayah_id);
                    if (this.filter.dari) params.set('dari', this.filter.dari);
                    if (this.filter.sampai) params.set('sampai', this.filter.sampai);

                    const query = params.toString();
                    this.loading = true;

                    try {
                        const resp = await fetch(this.dataUrl + (query ? '?' + query : ''), {
                            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                        });

                        if (!resp.ok) {
                            const errJson = await resp.json().catch(() => null);
                            this.errorMsg = errJson?.message || 'Gagal memuat data analisis wilayah.';
                            return;
                        }

                        this.data = await resp.json();
                        this.renderLayers();
                        this.fitToVisibleLayers();

                        const nextUrl = window.location.pathname + (query ? '?' + query : '');
                        window.history.replaceState({}, '', nextUrl);
                    } catch (e) {
                        this.errorMsg = 'Terjadi gangguan jaringan saat memperbarui data analisis.';
                    } finally {
                        this.loading = false;
                    }
                },

                resetFilter() {
                    this.filter.wilayah_id = '';
                    this.filter.dari = '';
                    this.filter.sampai = '';
                    this.terapkanFilter();
                },

                totalFiturPeta() {
                    return (this.data.geojson.batas_kawasan.features?.length || 0)
                        + (this.data.geojson.titik_panas.features?.length || 0)
                        + (this.data.geojson.laporan.features?.length || 0)
                        + (this.data.geojson.kegiatan.features?.length || 0);
                },

                jumlahStatus(kode) {
                    const row = (this.data.ringkasan.laporan_per_status || []).find((item) => item.kode === kode);
                    return row ? row.jumlah : 0;
                },

                persentase(jumlah, total) {
                    if (!total || total <= 0) return 0;
                    return Math.min(100, Math.round((jumlah / total) * 100));
                },

                formatAngka(val) {
                    return new Intl.NumberFormat('id-ID').format(Number(val || 0));
                },

                formatDesimal(val) {
                    return new Intl.NumberFormat('id-ID', { minimumFractionDigits: 0, maximumFractionDigits: 2 }).format(Number(val || 0));
                },

                badgeVariantClass(variant) {
                    switch (variant) {
                        case 'success':
                            return 'bg-rimba-100 text-rimba-700';
                        case 'warning':
                            return 'bg-amber-soft text-amber-ink';
                        case 'danger':
                            return 'bg-danger-soft text-danger-ink';
                        case 'info':
                            return 'bg-info-soft text-info-ink';
                        default:
                            return 'bg-rimba-50 text-ink-500 border border-line';
                    }
                },
            };
        }
    </script>
@endpush
