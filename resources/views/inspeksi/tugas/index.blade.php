@extends('layouts.app')

@section('title', 'Daftar Tugas Inspeksi - RimbaWatch')
@section('breadcrumb', 'Inspeksi / Daftar Tugas')

@section('content')
    <div class="space-y-6">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
            <div>
                <p class="text-xs font-semibold uppercase tracking-[0.16em] text-rimba-600">Inspeksi Lapangan</p>
                <h1 class="mt-2 text-2xl font-bold tracking-tight text-ink-900">Daftar Tugas Inspeksi</h1>
                <p class="mt-2 max-w-2xl text-sm text-ink-500">
                    Tinjau surat tugas inspeksi yang dapat Anda akses, lengkap dengan ringkasan laporan,
                    status penugasan, dan status hasil inspeksi terbaru.
                </p>
            </div>

            <span class="inline-flex shrink-0 items-center gap-2 rounded-full bg-rimba-100 px-3 py-1.5 text-xs font-semibold text-rimba-700">
                <span class="h-1.5 w-1.5 rounded-full bg-rimba-600" aria-hidden="true"></span>
                {{ $daftar->total() }} tugas
            </span>
        </div>

        <x-ui.card class="overflow-hidden">
            <div class="border-b border-line px-5 py-4">
                <h2 class="text-base font-semibold text-ink-900">Tugas yang Dapat Anda Akses</h2>
                <p class="mt-0.5 text-xs text-ink-400">
                    Daftar sudah dibatasi sesuai peran dan penugasan Anda. Pilih detail tugas untuk membaca informasi penugasan, hasil terbaru, foto bukti, dan riwayat inspeksi. Pengisian hasil dilakukan melalui menu Input Hasil Lapangan.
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
                    <p class="mt-3 text-sm font-semibold text-ink-900">Belum ada tugas inspeksi</p>
                    <p class="mt-1 text-sm text-ink-400">
                        Saat ini tidak ada surat tugas yang dapat Anda akses. Tugas baru akan muncul di sini
                        setelah ditugaskan.
                    </p>
                </div>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[920px] text-left text-sm">
                        <caption class="sr-only">Daftar tugas inspeksi yang dapat diakses</caption>
                        <thead class="bg-rimba-50">
                            <tr class="border-b border-line">
                                <th scope="col" class="px-4 py-3 text-xs font-semibold uppercase tracking-[0.08em] text-ink-400">No. Tugas</th>
                                <th scope="col" class="px-4 py-3 text-xs font-semibold uppercase tracking-[0.08em] text-ink-400">Laporan</th>
                                <th scope="col" class="px-4 py-3 text-xs font-semibold uppercase tracking-[0.08em] text-ink-400">Petugas</th>
                                <th scope="col" class="px-4 py-3 text-xs font-semibold uppercase tracking-[0.08em] text-ink-400">Status Tugas</th>
                                <th scope="col" class="px-4 py-3 text-xs font-semibold uppercase tracking-[0.08em] text-ink-400">Hasil Terbaru</th>
                                <th scope="col" class="px-4 py-3 text-xs font-semibold uppercase tracking-[0.08em] text-ink-400">Tenggat</th>
                                <th scope="col" class="px-4 py-3 text-right text-xs font-semibold uppercase tracking-[0.08em] text-ink-400">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($daftar as $tugas)
                                @php
                                    $statusTugas = strtoupper(trim((string) $tugas->status_tugas));
                                    $labelStatusTugas = match ($statusTugas) {
                                        'ASSIGNED' => 'Ditugaskan',
                                        'IN_PROGRESS' => 'Dalam Proses',
                                        '' => '—',
                                        default => ucwords(strtolower(str_replace('_', ' ', $statusTugas))),
                                    };
                                    $varianStatusTugas = match ($statusTugas) {
                                        'ASSIGNED' => 'info',
                                        'IN_PROGRESS' => 'warning',
                                        default => 'neutral',
                                    };

                                    $hasil = $tugas->hasilTerbaru;
                                    $statusHasil = $hasil?->statusHasilEnum();
                                    $varianHasil = match ($statusHasil) {
                                        \App\Enums\StatusHasilInspeksi::DRAFT => 'warning',
                                        \App\Enums\StatusHasilInspeksi::SUBMITTED => 'success',
                                        default => 'neutral',
                                    };
                                @endphp

                                <tr class="border-b border-line transition-colors last:border-0 hover:bg-rimba-50/50">
                                    <td class="px-4 py-3 align-middle">
                                        <span class="font-mono text-xs font-semibold text-ink-700">#{{ $tugas->tugas_inspeksi_id }}</span>
                                        <div class="mt-1 text-xs text-ink-400">
                                            {{ $tugas->ditugaskan_pada?->translatedFormat('d M Y') ?? 'Tanggal belum tersedia' }}
                                        </div>
                                    </td>
                                    <td class="px-4 py-3 align-middle">
                                        @if ($tugas->laporan)
                                            <span class="font-medium text-ink-900">{{ $tugas->laporan->kode_laporan }}</span>
                                            <div class="mt-1 text-xs text-ink-400">{{ $tugas->laporan->labelKategori() }}</div>
                                        @else
                                            <span class="text-ink-400">—</span>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3 align-middle">
                                        {{ $tugas->petugas?->nama_lengkap ?? '—' }}
                                    </td>
                                    <td class="px-4 py-3 align-middle">
                                        <x-ui.badge :variant="$varianStatusTugas">{{ $labelStatusTugas }}</x-ui.badge>
                                    </td>
                                    <td class="px-4 py-3 align-middle">
                                        @if ($hasil)
                                            <x-ui.badge :variant="$varianHasil">{{ $hasil->labelStatusHasil() }}</x-ui.badge>
                                            <div class="mt-1 text-xs text-ink-400">Versi {{ $hasil->nomor_versi }}</div>
                                        @else
                                            <x-ui.badge>Belum ada hasil</x-ui.badge>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3 align-middle">
                                        {{ $tugas->tenggat_waktu?->translatedFormat('d M Y') ?? '—' }}
                                        <div class="mt-1">
                                            <x-ui.prioritas :nilai="$tugas->prioritas" />
                                        </div>
                                    </td>
                                    <td class="px-4 py-3 text-right align-middle">
                                        <a href="{{ route('inspeksi.tugas.show', $tugas) }}" class="btn-secondary whitespace-nowrap">
                                            Detail
                                        </a>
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
    </div>
@endsection
