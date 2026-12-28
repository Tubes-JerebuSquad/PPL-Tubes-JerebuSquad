@extends('layouts.app')

@section('title', 'Buat Penugasan Inspeksi - RimbaWatch')
@section('breadcrumb', 'Penugasan Lapangan / Buat Penugasan')

@section('content')
<div class="mx-auto max-w-2xl space-y-6">
    <div class="rounded-2xl border border-line bg-white p-6 shadow-sm">
        <h1 class="text-lg font-bold text-ink-900">Tugaskan Inspeksi</h1>
        <p class="mt-1 text-sm text-ink-500">
            Laporan <span class="font-mono font-semibold">{{ $laporan->kode_laporan }}</span>
            · {{ $laporan->nama_wilayah ?? '-' }} · {{ $laporan->kategori }}
        </p>
        @if ($laporan->deskripsi)
            <p class="mt-3 rounded-xl bg-rimba-50/60 p-3 text-sm text-ink-700">{{ $laporan->deskripsi }}</p>
        @endif
        @error('laporan') <p class="mt-3 text-sm text-danger-ink">{{ $message }}</p> @enderror
    </div>

    <form method="POST" action="{{ route('pengawas.penugasan.store', $laporan->laporan_id) }}" class="rounded-2xl border border-line bg-white p-6 shadow-sm">
        @csrf
        @include('pengawas.penugasan._form', ['tugas' => null])
        <div class="mt-6 flex items-center gap-3">
            <button type="submit" class="btn-primary">Buat Penugasan</button>
            <a href="{{ route('pengawas.penugasan.index') }}" class="btn-secondary">Batal</a>
        </div>
    </form>
</div>
@endsection