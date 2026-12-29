@extends('layouts.app')

@section('title', 'Kegiatan Konservasi Terbuka — RimbaWatch')
@section('breadcrumb', 'Kegiatan Konservasi')

@guest
    @section('pengguna_inisial', 'TM')
    @section('pengguna_nama', 'Tamu RimbaWatch')
    @section('pengguna_peran', 'Publik')
@endguest

@section('content')
    @php
        $adaFilter = filled($filter['cari'] ?? null) || filled($filter['wilayah_id'] ?? null) || filled($filter['dari'] ?? null) || filled($filter['sampai'] ?? null);
    @endphp

    <div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
        <div>
            <p class="text-xs font-semibold uppercase tracking-[0.16em] text-rimba-600">Mode Tamu · FR-14</p>
            <h1 class="mt-2 text-2xl sm:text-3xl font-bold tracking-tight text-rimba-900">Kegiatan Konservasi Terbuka</h1>
            <p class="mt-2 max-w-2xl text-sm text-ink-500">
                Lihat jadwal aksi pelestarian dan rehabilitasi yang sedang dibuka untuk partisipasi warga.
            </p>
        </div>

        @guest
            <a href="{{ route('login') }}" class="btn-primary text-xs shrink-0">Masuk untuk Mendaftar</a>
        @endguest
    </div>

    <x-ui.card class="mb-6 p-5">
        <form method="GET" action="{{ route('publik.kegiatan.index') }}" class="grid grid-cols-1 gap-3 md:grid-cols-12 md:items-end">
            <div class="md:col-span-4">
                <label for="cari" class="field-label">Cari kegiatan</label>
                <input id="cari" name="cari" type="search" value="{{ $filter['cari'] ?? '' }}" placeholder="Nama kegiatan atau kawasan..." class="field-input">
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
                <label for="dari" class="field-label">Dari</label>
                <input id="dari" name="dari" type="date" value="{{ $filter['dari'] ?? '' }}" class="field-input">
            </div>

            <div class="md:col-span-2">
                <label for="sampai" class="field-label">Sampai</label>
                <input id="sampai" name="sampai" type="date" value="{{ $filter['sampai'] ?? '' }}" class="field-input">
            </div>

            <div class="md:col-span-1 flex gap-2">
                <button type="submit" class="btn-secondary w-full">Cari</button>
            </div>
        </form>
        @if ($adaFilter)
            <div class="mt-3">
                <a href="{{ route('publik.kegiatan.index') }}" class="text-xs font-semibold text-rimba-600 hover:underline">Reset semua filter</a>
            </div>
        @endif
    </x-ui.card>

    @if ($daftar->isEmpty())
        <x-ui.card class="px-5 py-14">
            <div class="mx-auto flex max-w-sm flex-col items-center text-center">
                <span class="flex h-12 w-12 items-center justify-center rounded-full bg-rimba-100 text-rimba-600">
                    @include('partials.ikon', ['nama' => 'users', 'kelas' => 'h-6 w-6'])
                </span>
                <p class="mt-4 text-sm font-semibold text-ink-900">Belum ada kegiatan konservasi terbuka.</p>
                <p class="mt-1 text-sm text-ink-400">
                    @if ($adaFilter)
                        Tidak ada kegiatan yang cocok dengan filter pencarian Anda.
                    @else
                        Kegiatan yang telah diterbitkan oleh Pengawas akan muncul di halaman ini.
                    @endif
                </p>
                @if ($adaFilter)
                    <a href="{{ route('publik.kegiatan.index') }}" class="btn-secondary mt-4">Reset filter</a>
                @endif
            </div>
        </x-ui.card>
    @else
        <div class="grid gap-5 md:grid-cols-2 xl:grid-cols-3">
            @foreach ($daftar as $kegiatan)
                <x-ui.card class="flex flex-col justify-between p-6 transition hover:border-rimba-600/40">
                    <div>
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <x-ui.badge variant="info">{{ $kegiatan->jenis_kegiatan }}</x-ui.badge>
                            <x-ui.badge variant="success">Terbuka</x-ui.badge>
                        </div>

                        <h2 class="mt-3 text-lg font-bold leading-snug text-rimba-900">
                            <a href="{{ route('publik.kegiatan.show', $kegiatan) }}" class="hover:text-rimba-600">
                                {{ $kegiatan->nama_kegiatan }}
                            </a>
                        </h2>

                        <p class="mt-1 text-xs font-medium text-ink-500">
                            {{ $kegiatan->kawasan?->nama_kawasan ?? '—' }}
                            @if ($kegiatan->kawasan?->wilayah)
                                · {{ $kegiatan->kawasan->wilayah->nama_wilayah }}
                            @endif
                        </p>

                        <p class="mt-2.5 text-sm text-ink-500 line-clamp-3">{{ $kegiatan->tujuan }}</p>
                    </div>

                    <div class="mt-5 border-t border-line pt-4 space-y-2.5">
                        <div class="flex items-center justify-between text-xs text-ink-400">
                            <span>
                                {{ $kegiatan->tanggal_mulai?->translatedFormat('d M Y') }} – {{ $kegiatan->tanggal_selesai?->translatedFormat('d M Y') }}
                            </span>
                            <span class="font-semibold text-ink-700">
                                {{ $kegiatan->peserta_terdaftar_count }}@if($kegiatan->kuota_peserta)/{{ $kegiatan->kuota_peserta }}@endif peserta
                            </span>
                        </div>

                        <div class="flex items-center justify-between gap-2">
                            <a href="{{ route('publik.kegiatan.show', $kegiatan) }}" class="text-sm font-semibold text-rimba-600 hover:text-rimba-700">
                                Detail &rarr;
                            </a>
                            <a href="{{ route('publik.kegiatan.daftar', $kegiatan) }}" class="btn-primary py-1.5 px-3 text-xs">
                                @auth Daftar @else Daftar (Perlu Login) @endauth
                            </a>
                        </div>
                    </div>
                </x-ui.card>
            @endforeach
        </div>

        @if ($daftar->hasPages())
            <div class="mt-6">
                {{ $daftar->links() }}
            </div>
        @endif
    @endif
@endsection
