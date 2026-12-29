@extends('layouts.app')

@section('title', $kawasan->nama_kawasan . ' — RimbaWatch')
@section('breadcrumb', 'Direktori Kawasan / Detail')

@guest
    @section('pengguna_inisial', 'TM')
    @section('pengguna_nama', 'Tamu RimbaWatch')
    @section('pengguna_peran', 'Publik')
@endguest

@section('content')
    @php
        $sumber = $kawasan->sumber;
        $statusKebaruan = $sumber?->statusKebaruanEfektif();
    @endphp

    <div class="mb-6 flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
        <div>
            <div class="flex flex-wrap items-center gap-2">
                <h1 class="text-2xl font-bold text-rimba-900">{{ $kawasan->nama_kawasan }}</h1>
                <x-ui.badge variant="info">{{ $kawasan->jenis_kawasan }}</x-ui.badge>
                <x-ui.badge variant="success">Aktif</x-ui.badge>
            </div>
            <p class="mt-1 text-sm text-ink-500">Informasi publik kawasan hijau beserta atribusi sumber data.</p>
        </div>

        <div class="flex flex-wrap gap-2 shrink-0">
            <a href="{{ route('publik.kawasan.index') }}" class="btn-secondary text-xs">Kembali ke direktori</a>
            <a href="{{ route('publik.lapor') }}" title="Memerlukan login sebagai Masyarakat" class="btn-primary text-xs">
                Laporkan Kerusakan (Perlu Login)
            </a>
        </div>
    </div>

    <div class="grid gap-5 lg:grid-cols-3">
        <x-ui.card class="p-6 lg:col-span-2">
            <h2 class="text-xs font-semibold uppercase tracking-[0.12em] text-ink-400">Informasi Umum Kawasan</h2>

            <dl class="mt-4 grid gap-x-6 gap-y-4 sm:grid-cols-2">
                <div>
                    <dt class="text-xs font-medium text-ink-400">Nama kawasan</dt>
                    <dd class="mt-1 text-sm font-semibold text-ink-900">{{ $kawasan->nama_kawasan }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-medium text-ink-400">Wilayah</dt>
                    <dd class="mt-1 text-sm font-semibold text-ink-900">{{ $kawasan->wilayah?->nama_wilayah ?? '—' }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-medium text-ink-400">Jenis kawasan</dt>
                    <dd class="mt-1 text-sm text-ink-900">{{ $kawasan->jenis_kawasan }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-medium text-ink-400">Status penetapan</dt>
                    <dd class="mt-1 text-sm text-ink-900">{{ $kawasan->status_kawasan }}</dd>
                </div>
                @if ($kawasan->catatan)
                    <div class="sm:col-span-2">
                        <dt class="text-xs font-medium text-ink-400">Catatan</dt>
                        <dd class="mt-1 whitespace-pre-line text-sm text-ink-700">{{ $kawasan->catatan }}</dd>
                    </div>
                @endif
            </dl>

            @if ($batasTerbaru)
                <div class="mt-6 border-t border-line pt-5">
                    <h3 class="text-xs font-semibold uppercase tracking-[0.12em] text-ink-400">Referensi Geospasial Terbaru</h3>
                    <dl class="mt-3 grid gap-4 sm:grid-cols-3 text-sm">
                        <div>
                            <dt class="text-xs text-ink-400">Versi batas</dt>
                            <dd class="mt-1 font-semibold text-ink-900">v{{ $batasTerbaru->nomor_versi }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs text-ink-400">Sistem koordinat</dt>
                            <dd class="mt-1 font-mono text-ink-900">{{ $batasTerbaru->kode_crs }}</dd>
                        </div>
                        @if (isset($batasTerbaru->luas_hektar))
                            <div>
                                <dt class="text-xs text-ink-400">Estimasi luas</dt>
                                <dd class="mt-1 font-semibold text-ink-900">{{ number_format((float) $batasTerbaru->luas_hektar, 2, ',', '.') }} ha</dd>
                            </div>
                        @endif
                    </dl>
                    <p class="mt-3 text-xs text-amber-ink">
                        Batas kawasan pada peta adalah referensi spasial sesuai sumber data, bukan bukti kepemilikan tanah atau legalitas lahan.
                    </p>
                </div>
            @endif
        </x-ui.card>

        <div class="space-y-5">
            <x-ui.card class="p-6">
                <h2 class="text-xs font-semibold uppercase tracking-[0.12em] text-ink-400">Metadata Sumber Data</h2>
                @if ($sumber && $sumber->is_aktif)
                    <dl class="mt-4 space-y-3 text-sm">
                        <div>
                            <dt class="text-xs text-ink-400">Nama sumber</dt>
                            <dd class="mt-0.5 font-semibold text-ink-900">{{ $sumber->nama_sumber }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs text-ink-400">Penyedia</dt>
                            <dd class="mt-0.5 text-ink-700">{{ $sumber->nama_penyedia ?: '—' }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs text-ink-400">Periode data</dt>
                            <dd class="mt-0.5 text-ink-700">
                                {{ $sumber->periode_mulai?->format('d M Y') ?? '—' }}
                                –
                                {{ $sumber->periode_selesai?->format('d M Y') ?? 'Sekarang' }}
                            </dd>
                        </div>
                        <div>
                            <dt class="text-xs text-ink-400">Terakhir diperbarui</dt>
                            <dd class="mt-0.5 text-ink-700">
                                {{ $sumber->terakhir_diambil_pada?->copy()->timezone('Asia/Jakarta')->format('d M Y, H:i') . ($sumber->terakhir_diambil_pada ? ' WIB' : 'Belum tercatat') }}
                            </dd>
                        </div>
                        <div>
                            <dt class="text-xs text-ink-400">Status kualitas &amp; kebaruan</dt>
                            <dd class="mt-1 flex flex-wrap gap-1.5">
                                @if ($sumber->status_kualitas)
                                    <x-ui.badge variant="neutral">{{ $sumber->status_kualitas->label() }}</x-ui.badge>
                                @endif
                                @if ($statusKebaruan)
                                    <x-ui.badge :variant="$statusKebaruan->variant()">{{ $statusKebaruan->labelSingkat() }}</x-ui.badge>
                                @endif
                            </dd>
                        </div>
                    </dl>
                @else
                    <p class="mt-3 text-sm text-ink-400">Metadata sumber data aktif belum ditautkan pada kawasan ini.</p>
                @endif
            </x-ui.card>

            @if ($kegiatanTerbuka->isNotEmpty())
                <x-ui.card class="p-6">
                    <h2 class="text-xs font-semibold uppercase tracking-[0.12em] text-ink-400">Kegiatan Konservasi Terbuka</h2>
                    <ul class="mt-3 divide-y divide-line">
                        @foreach ($kegiatanTerbuka as $keg)
                            <li class="py-2.5">
                                <a href="{{ route('publik.kegiatan.show', $keg->kegiatan_id) }}" class="text-sm font-semibold text-rimba-700 hover:underline">
                                    {{ $keg->nama_kegiatan }}
                                </a>
                                <p class="text-xs text-ink-400 mt-0.5">
                                    {{ \Carbon\Carbon::parse($keg->tanggal_mulai)->translatedFormat('d M Y') }}
                                    –
                                    {{ \Carbon\Carbon::parse($keg->tanggal_selesai)->translatedFormat('d M Y') }}
                                </p>
                            </li>
                        @endforeach
                    </ul>
                </x-ui.card>
            @endif
        </div>
    </div>
@endsection
