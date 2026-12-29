@extends('layouts.app')

@section('title', 'Direktori Kawasan Hijau — RimbaWatch')
@section('breadcrumb', 'Direktori Kawasan')

@guest
    @section('pengguna_inisial', 'TM')
    @section('pengguna_nama', 'Tamu RimbaWatch')
    @section('pengguna_peran', 'Publik')
@endguest

@section('content')
    @php
        $adaFilter = filled($filter['cari'] ?? null) || filled($filter['wilayah_id'] ?? null) || filled($filter['jenis_kawasan'] ?? null);
    @endphp

    <div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
        <div>
            <p class="text-xs font-semibold uppercase tracking-[0.16em] text-rimba-600">Mode Tamu · FR-03 &amp; FR-05</p>
            <h1 class="mt-2 text-2xl sm:text-3xl font-bold tracking-tight text-rimba-900">Direktori Kawasan Hijau</h1>
            <p class="mt-2 max-w-2xl text-sm text-ink-500">
                Jelajahi informasi kawasan hijau berstatus aktif beserta atribusi sumber data dan status pembaruannya.
            </p>
        </div>

        <div class="flex flex-wrap gap-2 shrink-0">
            <a href="{{ route('peta.index') }}" class="btn-secondary text-xs">Lihat di Peta</a>
            <a href="{{ route('publik.lapor') }}" title="Memerlukan login sebagai Masyarakat" class="btn-primary text-xs">
                Laporkan Kerusakan (Perlu Login)
            </a>
        </div>
    </div>

    <div class="mb-6 rounded-xl border border-amber-ink/20 bg-amber-soft px-4 py-3 text-xs text-amber-ink" role="note">
        <strong>Catatan:</strong> RimbaWatch adalah prototipe akademik. Informasi dan batas kawasan merupakan referensi spasial sesuai sumber data, bukan bukti kepemilikan tanah atau legalitas lahan.
    </div>

    <x-ui.card class="mb-6 p-5">
        <form method="GET" action="{{ route('publik.kawasan.index') }}" class="grid grid-cols-1 gap-3 md:grid-cols-12 md:items-end">
            <div class="md:col-span-5">
                <label for="cari" class="field-label">Cari kawasan</label>
                <input
                    id="cari"
                    name="cari"
                    type="search"
                    value="{{ $filter['cari'] ?? '' }}"
                    placeholder="Cari nama kawasan atau wilayah..."
                    class="field-input"
                >
            </div>

            <div class="md:col-span-3">
                <label for="wilayah_id" class="field-label">Wilayah</label>
                <select id="wilayah_id" name="wilayah_id" class="field-input">
                    <option value="">Semua wilayah</option>
                    @foreach ($opsiWilayah as $wilayah)
                        <option value="{{ $wilayah->wilayah_id }}" @selected((int) ($filter['wilayah_id'] ?? 0) === (int) $wilayah->wilayah_id)>
                            {{ $wilayah->nama_wilayah }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="md:col-span-2">
                <label for="jenis_kawasan" class="field-label">Jenis</label>
                <select id="jenis_kawasan" name="jenis_kawasan" class="field-input">
                    <option value="">Semua jenis</option>
                    @foreach ($opsiJenis as $jenis)
                        <option value="{{ $jenis }}" @selected(($filter['jenis_kawasan'] ?? null) === $jenis)>
                            {{ $jenis }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="md:col-span-2 flex gap-2">
                <button type="submit" class="btn-secondary flex-1">Terapkan</button>
                @if ($adaFilter)
                    <a href="{{ route('publik.kawasan.index') }}" class="btn-secondary">Reset</a>
                @endif
            </div>
        </form>
    </x-ui.card>

    @if ($daftarKawasan->isEmpty())
        <x-ui.card class="px-5 py-14">
            <div class="mx-auto flex max-w-sm flex-col items-center text-center">
                <span class="flex h-12 w-12 items-center justify-center rounded-full bg-rimba-100 text-rimba-600">
                    @include('partials.ikon', ['nama' => 'database', 'kelas' => 'h-6 w-6'])
                </span>
                <p class="mt-4 text-sm font-semibold text-ink-900">Tidak ada kawasan aktif yang ditemukan.</p>
                <p class="mt-1 text-sm text-ink-400">
                    @if ($adaFilter)
                        Coba ubah kata kunci atau reset filter wilayah/jenis kawasan.
                    @else
                        Belum ada data kawasan aktif yang dipublikasikan.
                    @endif
                </p>
                @if ($adaFilter)
                    <a href="{{ route('publik.kawasan.index') }}" class="btn-secondary mt-4">Reset filter</a>
                @endif
            </div>
        </x-ui.card>
    @else
        <div class="grid gap-5 md:grid-cols-2 xl:grid-cols-3">
            @foreach ($daftarKawasan as $kawasan)
                @php
                    $sumber = $kawasan->sumber;
                    $statusKebaruan = $sumber?->statusKebaruanEfektif();
                @endphp
                <x-ui.card class="flex flex-col justify-between p-6 transition hover:border-rimba-600/40">
                    <div>
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <x-ui.badge variant="info">{{ $kawasan->jenis_kawasan }}</x-ui.badge>
                            <x-ui.badge variant="success">Aktif</x-ui.badge>
                        </div>

                        <h2 class="mt-3 text-lg font-bold leading-snug text-rimba-900">
                            <a href="{{ route('publik.kawasan.show', $kawasan) }}" class="hover:text-rimba-600">
                                {{ $kawasan->nama_kawasan }}
                            </a>
                        </h2>

                        <p class="mt-1 text-xs font-medium text-ink-500">
                            Wilayah: {{ $kawasan->wilayah?->nama_wilayah ?? '—' }}
                        </p>

                        @if ($kawasan->catatan)
                            <p class="mt-2.5 text-sm leading-relaxed text-ink-500">
                                {{ \Illuminate\Support\Str::limit($kawasan->catatan, 120) }}
                            </p>
                        @endif
                    </div>

                    <div class="mt-5 border-t border-line pt-4 space-y-2">
                        <div class="flex flex-wrap items-center justify-between gap-2 text-xs text-ink-400">
                            <span class="truncate">Sumber: {{ $sumber?->nama_sumber ?? 'Internal' }}</span>
                            @if ($statusKebaruan)
                                <x-ui.badge :variant="$statusKebaruan->variant()">{{ $statusKebaruan->labelSingkat() }}</x-ui.badge>
                            @endif
                        </div>

                        <a href="{{ route('publik.kawasan.show', $kawasan) }}" class="inline-flex items-center gap-1.5 text-sm font-semibold text-rimba-600 hover:text-rimba-700">
                            Lihat detail kawasan
                            <svg class="h-4 w-4" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M8 5l5 5-5 5" />
                            </svg>
                        </a>
                    </div>
                </x-ui.card>
            @endforeach
        </div>

        @if ($daftarKawasan->hasPages())
            <div class="mt-6">
                {{ $daftarKawasan->links() }}
            </div>
        @endif
    @endif
@endsection
