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