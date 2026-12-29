@extends('layouts.app')

@section('title', $kegiatan->nama_kegiatan . ' — RimbaWatch')
@section('breadcrumb', 'Kegiatan Konservasi / Detail')

@guest
    @section('pengguna_inisial', 'TM')
    @section('pengguna_nama', 'Tamu RimbaWatch')
    @section('pengguna_peran', 'Publik')
@endguest

@section('content')
    <div class="mb-6 flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
        <div>
            <div class="flex flex-wrap items-center gap-2">
                <h1 class="text-2xl font-bold text-rimba-900">{{ $kegiatan->nama_kegiatan }}</h1>
                <x-ui.badge variant="info">{{ $kegiatan->jenis_kegiatan }}</x-ui.badge>
                <x-ui.badge :variant="$kegiatan->status_kegiatan->variant()">{{ $kegiatan->status_kegiatan->label() }}</x-ui.badge>
            </div>
            <p class="mt-1 text-sm text-ink-500">
                Lokasi: {{ $kegiatan->kawasan?->nama_kawasan ?? '—' }}
                @if ($kegiatan->kawasan?->wilayah)
                    ({{ $kegiatan->kawasan->wilayah->nama_wilayah }})
                @endif
            </p>
        </div>

        <a href="{{ route('publik.kegiatan.index') }}" class="btn-secondary text-xs shrink-0">Kembali ke daftar</a>
    </div>

    <div class="grid gap-5 lg:grid-cols-3">
        <x-ui.card class="p-6 lg:col-span-2 space-y-5">
            <div>
                <h2 class="text-xs font-semibold uppercase tracking-[0.12em] text-ink-400">Tujuan Kegiatan</h2>
                <p class="mt-2 whitespace-pre-line text-sm leading-relaxed text-ink-700">{{ $kegiatan->tujuan }}</p>
            </div>

            @if ($kegiatan->deskripsi_target)
                <div class="border-t border-line pt-4">
                    <h2 class="text-xs font-semibold uppercase tracking-[0.12em] text-ink-400">Target Kegiatan</h2>
                    <p class="mt-2 whitespace-pre-line text-sm text-ink-700">{{ $kegiatan->deskripsi_target }}</p>
                </div>
            @endif

            <div class="border-t border-line pt-4">
                <dl class="grid gap-4 sm:grid-cols-2 text-sm">
                    <div>
                        <dt class="text-xs text-ink-400">Jadwal pelaksanaan</dt>
                        <dd class="mt-1 font-semibold text-ink-900">
                            {{ $kegiatan->tanggal_mulai?->translatedFormat('d M Y') }} – {{ $kegiatan->tanggal_selesai?->translatedFormat('d M Y') }}
                        </dd>
                    </div>
                    <div>
                        <dt class="text-xs text-ink-400">Penanggung jawab</dt>
                        <dd class="mt-1 text-ink-900">{{ $kegiatan->penanggung_jawab ?: 'Pengawas RimbaWatch' }}</dd>
                    </div>
                </dl>
            </div>
        </x-ui.card>

        <x-ui.card class="p-6 flex flex-col justify-between space-y-5">
            <div class="space-y-3">
                <h2 class="text-xs font-semibold uppercase tracking-[0.12em] text-ink-400">Partisipasi &amp; Kuota</h2>

                <div class="rounded-xl bg-rimba-50 p-4 text-center">
                    <p class="text-2xl font-bold text-rimba-900 tabular-nums">
                        {{ $kegiatan->peserta_terdaftar_count }}@if($kegiatan->kuota_peserta) / {{ $kegiatan->kuota_peserta }}@endif
                    </p>
                    <p class="mt-0.5 text-xs text-ink-500">
                        Peserta terdaftar {{ $kegiatan->kuota_peserta ? '(kuota terbatas)' : '(kuota terbuka)' }}
                    </p>
                </div>

                <p class="text-xs text-ink-400 leading-relaxed">
                    Demi privasi pengguna, data pribadi peserta lain tidak ditampilkan pada halaman publik.
                </p>
            </div>

            <div class="space-y-2">
                @if ($kegiatan->menerimaPendaftaran())
                    <a href="{{ route('publik.kegiatan.daftar', $kegiatan) }}" class="btn-primary w-full text-xs">
                        @auth
                            Lanjutkan Pendaftaran
                        @else
                            Daftar Kegiatan (Perlu Login)
                        @endauth
                    </a>
                    @guest
                        <p class="text-center text-[11px] text-ink-400">
                            Anda akan diarahkan ke halaman masuk/daftar akun Masyarakat lalu kembali ke kegiatan ini.
                        </p>
                    @endguest
                @else
                    <div class="rounded-xl border border-line bg-rimba-50 px-3 py-2.5 text-center text-xs font-medium text-ink-500">
                        {{ $kegiatan->penuh() ? 'Kuota kegiatan telah penuh.' : 'Pendaftaran saat ini tidak dibuka.' }}
                    </div>
                @endif
            </div>
        </x-ui.card>
    </div>
@endsection
