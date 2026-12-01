@extends('layouts.app')

@section('title', $kegiatan->nama_kegiatan)
@section('breadcrumb', 'Warga / Kegiatan Konservasi / Detail')

@php
    $terdaftar = $partisipasi?->status_pendaftaran === \App\Enums\StatusPendaftaran::TERDAFTAR;
    $dapatBatal = in_array($kegiatan->status_kegiatan, [\App\Enums\StatusKegiatan::DITERBITKAN, \App\Enums\StatusKegiatan::BERLANGSUNG], true);
@endphp

@section('content')
    <div class="flex flex-wrap items-start justify-between gap-3">
        <div>
            <h1 class="text-xl font-semibold">{{ $kegiatan->nama_kegiatan }}</h1>
            <div class="mt-2 flex flex-wrap gap-2">
                <x-ui.badge variant="{{ $kegiatan->status_kegiatan->variant() }}">
                    Kegiatan: {{ $kegiatan->status_kegiatan->label() }}
                </x-ui.badge>
                @if ($partisipasi)
                    <x-ui.badge variant="{{ $partisipasi->status_pendaftaran->variant() }}">
                        Status pendaftaran: {{ $partisipasi->status_pendaftaran->label() }}
                    </x-ui.badge>
                @endif
            </div>
        </div>

        <a href="{{ route('masyarakat.kegiatan.index') }}" class="btn-secondary">Kembali</a>
    </div>

    @error('pendaftaran')
        <div class="mt-4 rounded-xl border border-danger-ink/30 bg-danger-soft px-4 py-3 text-sm font-medium text-danger-ink">
            {{ $message }}
        </div>
    @enderror

    <x-ui.card class="mt-4 p-5">
        <dl class="grid gap-x-6 gap-y-4 text-sm sm:grid-cols-2">
            <div>
                <dt class="text-xs font-semibold uppercase tracking-[0.08em] text-ink-400">Kawasan</dt>
                <dd class="mt-1">{{ $kegiatan->kawasan?->nama_kawasan ?? '—' }}</dd>
            </div>
            <div>
                <dt class="text-xs font-semibold uppercase tracking-[0.08em] text-ink-400">Jenis kegiatan</dt>
                <dd class="mt-1">{{ $kegiatan->jenis_kegiatan }}</dd>
            </div>
            <div>
                <dt class="text-xs font-semibold uppercase tracking-[0.08em] text-ink-400">Jadwal</dt>
                <dd class="mt-1">
                    {{ $kegiatan->tanggal_mulai->translatedFormat('d M Y') }}
                    s.d.
                    {{ $kegiatan->tanggal_selesai->translatedFormat('d M Y') }}
                </dd>
            </div>
            <div>
                <dt class="text-xs font-semibold uppercase tracking-[0.08em] text-ink-400">Peserta</dt>
                <dd class="mt-1">{{ $kegiatan->jumlahPeserta() }}{{ $kegiatan->kuota_peserta ? ' / '.$kegiatan->kuota_peserta : ' (kuota tidak dibatasi)' }}</dd>
            </div>
            <div class="sm:col-span-2">
                <dt class="text-xs font-semibold uppercase tracking-[0.08em] text-ink-400">Tujuan</dt>
                <dd class="mt-1 whitespace-pre-line">{{ $kegiatan->tujuan }}</dd>
            </div>
            <div class="sm:col-span-2">
                <dt class="text-xs font-semibold uppercase tracking-[0.08em] text-ink-400">Target</dt>
                <dd class="mt-1 whitespace-pre-line">{{ $kegiatan->deskripsi_target ?? '—' }}</dd>
            </div>
            <div>
                <dt class="text-xs font-semibold uppercase tracking-[0.08em] text-ink-400">Penanggung jawab</dt>
                <dd class="mt-1">{{ $kegiatan->penanggung_jawab ?? '—' }}</dd>
            </div>
        </dl>
    </x-ui.card>

    <x-ui.card class="mt-4 p-5">
        @if ($terdaftar)
            <p class="text-sm">Anda sudah terdaftar pada kegiatan ini.</p>
            @if ($dapatBatal)
                <form method="POST" action="{{ route('masyarakat.kegiatan.batal', $kegiatan) }}" class="mt-3"
                      onsubmit="return confirm('Batalkan pendaftaran Anda?');">
                    @csrf
                    @method('PATCH')
                    <button type="submit" class="btn-danger">Batalkan Pendaftaran</button>
                </form>
            @endif
        @elseif ($kegiatan->menerimaPendaftaran())
            <form method="POST" action="{{ route('masyarakat.kegiatan.daftar', $kegiatan) }}">
                @csrf
                <button type="submit" class="btn-primary">Daftar Ikut Kegiatan</button>
            </form>
        @elseif ($kegiatan->penuh())
            <p class="text-sm">Kuota kegiatan ini sudah penuh, pendaftaran baru tidak diterima.</p>
        @else
            <p class="text-sm">Kegiatan ini tidak sedang membuka pendaftaran.</p>
        @endif
    </x-ui.card>
@endsection