@extends('layouts.app')

@section('title', 'Detail Tugas - RimbaWatch')
@section('breadcrumb', 'Surat Tugas Inspeksi / Detail')

@section('content')
<div class="mx-auto max-w-2xl space-y-6">
    <div class="rounded-2xl border border-line bg-white p-6 shadow-sm">
        <div class="flex items-start justify-between gap-3">
            <div>
                <h1 class="text-lg font-bold text-ink-900">Tugas #{{ $tugas->tugas_inspeksi_id }}</h1>
                <p class="mt-1 text-sm text-ink-500">Laporan <span class="font-mono font-semibold">{{ $tugas->kode_laporan }}</span> · {{ $tugas->nama_wilayah ?? '-' }} · {{ $tugas->kategori }}</p>
            </div>
            <x-ui.badge :variant="\App\Support\PenugasanInspeksi::varianStatus($tugas->status_tugas)">{{ \App\Support\PenugasanInspeksi::labelStatus($tugas->status_tugas) }}</x-ui.badge>
        </div>

        <dl class="mt-4 grid gap-3 text-sm sm:grid-cols-2">
            <div><dt class="text-xs uppercase text-ink-400">Prioritas</dt><dd class="font-medium">{{ \App\Support\PenugasanInspeksi::PRIORITAS[$tugas->prioritas] ?? $tugas->prioritas }}</dd></div>
            <div><dt class="text-xs uppercase text-ink-400">Tenggat</dt><dd class="font-medium">{{ $tugas->tenggat_waktu ? \Illuminate\Support\Carbon::parse($tugas->tenggat_waktu)->format('d M Y') : '-' }}</dd></div>
            <div><dt class="text-xs uppercase text-ink-400">Jenis tindak lanjut</dt><dd class="font-medium">{{ $tugas->jenis_tindak_lanjut ?: '-' }}</dd></div>
            @isset($tugas->lat)
                <div><dt class="text-xs uppercase text-ink-400">Koordinat</dt>
                    <dd class="font-medium"><a class="text-rimba-700 underline" target="_blank" rel="noopener" href="https://www.google.com/maps?q={{ $tugas->lat }},{{ $tugas->lng }}">{{ round($tugas->lat, 5) }}, {{ round($tugas->lng, 5) }}</a></dd></div>
            @endisset
        </dl>

        <div class="mt-4">
            <p class="text-xs uppercase text-ink-400">Instruksi</p>
            <p class="mt-1 text-sm text-ink-700">{{ $tugas->instruksi ?: 'Tidak ada instruksi khusus.' }}</p>
        </div>
        @if ($tugas->deskripsi)
            <div class="mt-4">
                <p class="text-xs uppercase text-ink-400">Deskripsi laporan</p>
                <p class="mt-1 text-sm text-ink-700">{{ $tugas->deskripsi }}</p>
            </div>
        @endif

        @php
            $statusHasil = $hasilTerbaru
                ? \App\Enums\StatusHasilInspeksi::dariNilai($hasilTerbaru->status_hasil)
                : null;
            $labelStatusHasil = $statusHasil?->label()
                ?? ($hasilTerbaru
                    ? ucwords(strtolower(str_replace('_', ' ', (string) $hasilTerbaru->status_hasil)))
                    : 'Belum ada hasil');
            $varianStatusHasil = match ($statusHasil) {
                \App\Enums\StatusHasilInspeksi::DRAFT => 'warning',
                \App\Enums\StatusHasilInspeksi::SUBMITTED => 'success',
                default => 'neutral',
            };
        @endphp
        <div class="mt-4 rounded-xl border border-line bg-rimba-50/40 p-4">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <p class="text-xs uppercase text-ink-400">Hasil Inspeksi Terbaru</p>
                <x-ui.badge :variant="$varianStatusHasil">{{ $labelStatusHasil }}</x-ui.badge>
            </div>
            @if ($hasilTerbaru)
                <p class="mt-2 text-sm text-ink-700">
                    Versi {{ $hasilTerbaru->nomor_versi }}
                    · {{ \App\Support\WaktuInspeksi::label($hasilTerbaru->diinspeksi_pada) }}
                </p>
                <div class="mt-3">
                    <a href="{{ route('inspeksi.tugas.show', $tugas->tugas_inspeksi_id) }}" class="btn-secondary text-xs">Lihat Hasil Inspeksi</a>
                </div>
            @else
                <p class="mt-2 text-sm text-ink-500">Belum ada hasil inspeksi yang disimpan untuk tugas ini.</p>
            @endif
        </div>

        @error('tugas') <p class="mt-3 text-sm text-danger-ink">{{ $message }}</p> @enderror

        <div class="mt-6 flex items-center gap-3">
            @if ($tugas->status_tugas === 'ASSIGNED')
                <form method="POST" action="{{ route('petugas.tugas.mulai', $tugas->tugas_inspeksi_id) }}">
                    @csrf
                    <button type="submit" class="btn-primary">Mulai Tugas</button>
                </form>
            @endif
            <a href="{{ route('petugas.tugas.index') }}" class="btn-secondary">Kembali</a>
        </div>
    </div>
</div>
@endsection