@extends('layouts.app')

@section('title', 'Input Hasil Inspeksi #'.$tugas->tugas_inspeksi_id.' - RimbaWatch')
@section('breadcrumb', 'Inspeksi / Input Hasil / Tugas #'.$tugas->tugas_inspeksi_id)

@section('content')
    @php
        $statusHasil = $hasilTerbaru?->statusHasilEnum();
        $labelHasil = $hasilTerbaru?->labelStatusHasil() ?? 'Belum ada hasil';
        $varianHasil = match ($statusHasil) {
            \App\Enums\StatusHasilInspeksi::DRAFT => 'warning',
            \App\Enums\StatusHasilInspeksi::SUBMITTED => 'success',
            default => 'neutral',
        };
    @endphp

    <div class="space-y-6">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
            <div>
                <p class="text-xs font-semibold uppercase tracking-[0.16em] text-rimba-600">Inspeksi Lapangan</p>
                <h1 class="mt-2 text-2xl font-bold tracking-tight text-ink-900">
                    {{ $draf ? 'Lanjutkan Draf Hasil Inspeksi' : 'Isi Hasil Inspeksi' }}
                </h1>
                <p class="mt-2 max-w-2xl text-sm text-ink-500">
                    Lengkapi temuan lapangan, kelas keyakinan, dan foto bukti. Simpan draf terlebih dahulu sebelum
                    mengunggah foto, lalu kirim hasil bila seluruh data sudah benar.
                </p>
                <div class="mt-3 flex flex-wrap items-center gap-2">
                    <x-ui.badge variant="neutral">Tugas #{{ $tugas->tugas_inspeksi_id }}</x-ui.badge>
                    <x-ui.badge :variant="$varianHasil">{{ $labelHasil }}</x-ui.badge>
                </div>
            </div>

            <div class="flex shrink-0 flex-wrap items-center gap-2">
                <a href="{{ route('inspeksi.tugas.show', $tugas) }}" class="btn-secondary whitespace-nowrap">
                    Lihat Detail Tugas
                </a>
                <a href="{{ route('inspeksi.tugas.isi') }}" class="btn-secondary whitespace-nowrap">
                    Kembali ke Pilihan Tugas
                </a>
            </div>
        </div>

        <x-ui.card class="p-6">
            <h2 class="text-lg font-semibold text-ink-900">Ringkasan Tugas</h2>
            <p class="mt-1 text-xs text-ink-400">Informasi singkat surat tugas yang sedang diisi.</p>

            <dl class="mt-5 grid gap-x-6 gap-y-5 sm:grid-cols-2 lg:grid-cols-3">
                <div>
                    <dt class="text-xs font-medium uppercase tracking-wide text-ink-400">No. Tugas</dt>
                    <dd class="mt-1 font-mono text-sm font-semibold text-ink-700">#{{ $tugas->tugas_inspeksi_id }}</dd>
                </div>

                <div>
                    <dt class="text-xs font-medium uppercase tracking-wide text-ink-400">Laporan</dt>
                    <dd class="mt-1 text-sm text-ink-700">
                        @if ($tugas->laporan)
                            {{ $tugas->laporan->kode_laporan }} · {{ $tugas->laporan->labelKategori() }}
                        @else
                            —
                        @endif
                    </dd>
                </div>

                <div>
                    <dt class="text-xs font-medium uppercase tracking-wide text-ink-400">Petugas</dt>
                    <dd class="mt-1 text-sm text-ink-700">{{ $tugas->petugas?->nama_lengkap ?? '—' }}</dd>
                </div>

                <div>
                    <dt class="text-xs font-medium uppercase tracking-wide text-ink-400">Prioritas</dt>
                    <dd class="mt-1">
                        <x-ui.prioritas :nilai="$tugas->prioritas" />
                    </dd>
                </div>

                <div>
                    <dt class="text-xs font-medium uppercase tracking-wide text-ink-400">Tenggat</dt>
                    <dd class="mt-1 text-sm text-ink-700">
                        {{ $tugas->tenggat_waktu?->translatedFormat('d M Y') ?? '—' }}
                    </dd>
                </div>

                <div>
                    <dt class="text-xs font-medium uppercase tracking-wide text-ink-400">Status hasil</dt>
                    <dd class="mt-1">
                        <x-ui.badge :variant="$varianHasil">{{ $labelHasil }}</x-ui.badge>
                    </dd>
                </div>
            </dl>
        </x-ui.card>

        @if ($bolehSimpanDraf)
            @include('inspeksi.tugas._form-draf')
        @endif

        @include('inspeksi.tugas._form-foto')

        @include('inspeksi.tugas._aksi-kirim')
    </div>

    <x-ui.lightbox-foto />
@endsection
