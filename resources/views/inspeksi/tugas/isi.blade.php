@extends('layouts.app')

@section('title', 'Input Hasil Inspeksi - RimbaWatch')
@section('breadcrumb', 'Inspeksi / Input Hasil')

@section('content')
    <div class="space-y-6">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
            <div>
                <p class="text-xs font-semibold uppercase tracking-[0.16em] text-rimba-600">Inspeksi Lapangan</p>
                <h1 class="mt-2 text-2xl font-bold tracking-tight text-ink-900">Input Hasil Inspeksi</h1>
                <p class="mt-2 max-w-2xl text-sm text-ink-500">
                    Pilih surat tugas yang belum memiliki hasil inspeksi atau masih berstatus draf untuk mulai mengisi
                    temuan, klasifikasi kepastian, dan foto bukti lapangan.
                </p>
            </div>

            <div class="flex shrink-0 flex-wrap items-center gap-2">
                <span class="inline-flex items-center gap-2 rounded-full bg-rimba-100 px-3 py-1.5 text-xs font-semibold text-rimba-700">
                    <span class="h-1.5 w-1.5 rounded-full bg-rimba-600" aria-hidden="true"></span>
                    {{ $daftar->count() }} tugas
                </span>
                <a href="{{ route('inspeksi.tugas.index') }}" class="btn-secondary whitespace-nowrap">
                    Daftar Surat Tugas
                </a>
            </div>
        </div>

        <x-ui.card class="overflow-hidden">
            <div class="border-b border-line px-5 py-4">
                <h2 class="text-base font-semibold text-ink-900">Tugas yang Perlu Diisi</h2>
                <p class="mt-0.5 text-xs text-ink-400">
                    Menampilkan surat tugas Anda yang belum memiliki hasil inspeksi atau masih berupa draf.
                </p>
            </div>

            @if ($daftar->isEmpty())
                <div class="px-5 py-12 text-center">
                    <span class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-rimba-50 text-rimba-600">
                        <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                  d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4" />
                        </svg>
                    </span>
                    <p class="mt-3 text-sm font-semibold text-ink-900">Tidak ada tugas inspeksi yang perlu diisi.</p>
                    <p class="mt-1 text-sm text-ink-400">
                        Semua tugas yang ditugaskan kepada Anda sudah dikirim atau belum tersedia.
                    </p>
                </div>
            @else
                <ul class="divide-y divide-line">
                    @foreach ($daftar as $tugas)
                        @php
                            $hasil = $tugas->hasilTerbaru;
                        @endphp

                        <li class="flex flex-col gap-3 px-5 py-4 sm:flex-row sm:items-center sm:justify-between">
                            <div class="min-w-0">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="font-mono text-xs font-semibold text-ink-700">#{{ $tugas->tugas_inspeksi_id }}</span>
                                    @if ($hasil)
                                        <x-ui.badge variant="warning">Draf</x-ui.badge>
                                    @else
                                        <x-ui.badge>Belum ada hasil</x-ui.badge>
                                    @endif
                                </div>

                                <p class="mt-1 text-sm font-medium text-ink-900">
                                    {{ $tugas->laporan?->kode_laporan ?? 'Laporan belum tersedia' }}
                                    @if ($tugas->laporan)
                                        <span class="font-normal text-ink-500">· {{ $tugas->laporan->labelKategori() }}</span>
                                    @endif
                                </p>

                                <p class="mt-0.5 text-xs text-ink-500">
                                    Tenggat {{ $tugas->tenggat_waktu?->translatedFormat('d M Y') ?? '—' }}
                                </p>
                                <div class="mt-1">
                                    <x-ui.prioritas :nilai="$tugas->prioritas" />
                                </div>
                            </div>

                            <a href="{{ route('inspeksi.tugas.form', $tugas) }}" class="btn-primary shrink-0 whitespace-nowrap">
                                {{ $hasil ? 'Lanjutkan Draf' : 'Isi Hasil' }}
                            </a>
                        </li>
                    @endforeach
                </ul>
            @endif
        </x-ui.card>
    </div>
@endsection
