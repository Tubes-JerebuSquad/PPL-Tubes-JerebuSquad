@extends('layouts.app')

@section('title', 'Kegiatan Konservasi')
@section('breadcrumb', 'Warga / Kegiatan Konservasi')

@section('content')
    <div class="flex flex-wrap items-start justify-between gap-3">
        <div>
            <h1 class="text-xl font-semibold">Kegiatan Konservasi</h1>
            <p class="text-sm opacity-70">Kegiatan yang dibuka untuk partisipasi masyarakat.</p>
        </div>

        <a href="{{ route('masyarakat.pendaftaran.saya') }}" class="btn-secondary">Pendaftaran Saya</a>
    </div>

    @if ($daftar->isEmpty())
        <x-ui.card class="mt-4">
            <p class="px-4 py-10 text-center text-sm opacity-70">Belum ada kegiatan yang dibuka untuk partisipasi.</p>
        </x-ui.card>
    @else
        <div class="mt-4 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ($daftar as $kegiatan)
                <x-ui.card class="flex flex-col p-5">
                    <div class="flex items-start justify-between gap-2">
                        <h2 class="font-semibold text-ink-900">{{ $kegiatan->nama_kegiatan }}</h2>
                        @if (in_array($kegiatan->kegiatan_id, $sudahDaftar, true))
                            <x-ui.badge variant="success">Terdaftar</x-ui.badge>
                        @elseif ($kegiatan->penuh())
                            <x-ui.badge variant="warning">Penuh</x-ui.badge>
                        @endif
                    </div>

                    <p class="mt-1 text-xs text-ink-400">{{ $kegiatan->jenis_kegiatan }} · {{ $kegiatan->kawasan?->nama_kawasan ?? '—' }}</p>

                    <p class="mt-3 text-sm">
                        {{ $kegiatan->tanggal_mulai->translatedFormat('d M Y') }}
                        s.d.
                        {{ $kegiatan->tanggal_selesai->translatedFormat('d M Y') }}
                    </p>

                    <p class="mt-1 text-sm opacity-70">
                        Peserta: {{ $kegiatan->jumlahPeserta() }}{{ $kegiatan->kuota_peserta ? ' / '.$kegiatan->kuota_peserta : '' }}
                    </p>

                    <div class="mt-4 flex-1"></div>

                    <a href="{{ route('masyarakat.kegiatan.show', $kegiatan) }}" class="btn-primary text-center">Lihat Detail</a>
                </x-ui.card>
            @endforeach
        </div>

        <div class="mt-4">
            {{ $daftar->links() }}
        </div>
    @endif
@endsection