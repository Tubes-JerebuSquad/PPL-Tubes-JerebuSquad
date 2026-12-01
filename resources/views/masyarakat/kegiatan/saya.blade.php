@extends('layouts.app')

@section('title', 'Pendaftaran Saya')
@section('breadcrumb', 'Warga / Kegiatan Konservasi / Pendaftaran Saya')

@section('content')
    <div class="flex flex-wrap items-start justify-between gap-3">
        <div>
            <h1 class="text-xl font-semibold">Pendaftaran Saya</h1>
            <p class="text-sm opacity-70">Kegiatan konservasi yang pernah Anda daftari.</p>
        </div>

        <a href="{{ route('masyarakat.kegiatan.index') }}" class="btn-secondary">Cari Kegiatan</a>
    </div>

    <x-ui.card class="mt-4 overflow-hidden">
        @if ($daftar->isEmpty())
            <p class="px-4 py-10 text-center text-sm opacity-70">Anda belum mendaftar pada kegiatan apa pun.</p>
        @else
            <div class="overflow-x-auto">
                <table class="w-full min-w-[640px] text-left text-sm">
                    <caption class="sr-only">Daftar pendaftaran saya</caption>
                    <thead class="bg-rimba-50">
                        <tr class="border-b border-line">
                            <th scope="col" class="px-4 py-3 text-xs font-semibold uppercase tracking-[0.08em] text-ink-400">Kegiatan</th>
                            <th scope="col" class="px-4 py-3 text-xs font-semibold uppercase tracking-[0.08em] text-ink-400">Jadwal</th>
                            <th scope="col" class="px-4 py-3 text-xs font-semibold uppercase tracking-[0.08em] text-ink-400">Status Pendaftaran</th>
                            <th scope="col" class="px-4 py-3 text-right text-xs font-semibold uppercase tracking-[0.08em] text-ink-400">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($daftar as $partisipasi)
                            <tr class="border-b border-line transition-colors last:border-0 hover:bg-rimba-50/50">
                                <td class="px-4 py-3 align-middle">
                                    <div class="font-medium text-ink-900">{{ $partisipasi->kegiatan->nama_kegiatan }}</div>
                                    <div class="mt-1 text-xs text-ink-400">{{ $partisipasi->kegiatan->kawasan?->nama_kawasan ?? '—' }}</div>
                                </td>
                                <td class="px-4 py-3 align-middle">
                                    {{ $partisipasi->kegiatan->tanggal_mulai->translatedFormat('d M Y') }}
                                    s.d.
                                    {{ $partisipasi->kegiatan->tanggal_selesai->translatedFormat('d M Y') }}
                                </td>
                                <td class="px-4 py-3 align-middle">
                                    <x-ui.badge variant="{{ $partisipasi->status_pendaftaran->variant() }}">
                                        {{ $partisipasi->status_pendaftaran->label() }}
                                    </x-ui.badge>
                                </td>
                                <td class="px-4 py-3 text-right align-middle">
                                    <a href="{{ route('masyarakat.kegiatan.show', $partisipasi->kegiatan) }}"
                                       class="btn-secondary whitespace-nowrap">Detail</a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="border-t border-line px-4 py-4">
                {{ $daftar->links() }}
            </div>
        @endif
    </x-ui.card>
@endsection