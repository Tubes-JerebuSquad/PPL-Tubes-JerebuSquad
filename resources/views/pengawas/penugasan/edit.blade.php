@extends('layouts.app')

@section('title', 'Ubah Penugasan - RimbaWatch')
@section('breadcrumb', 'Penugasan Lapangan / Ubah')

@section('content')
<div class="mx-auto max-w-2xl space-y-6">
    <div class="rounded-2xl border border-line bg-white p-6 shadow-sm">
        <h1 class="text-lg font-bold text-ink-900">Ubah Penugasan #{{ $tugas->tugas_inspeksi_id }}</h1>
        <p class="mt-1 text-sm text-ink-500">Laporan <span class="font-mono font-semibold">{{ $tugas->kode_laporan }}</span></p>
        @error('tugas') <p class="mt-3 text-sm text-danger-ink">{{ $message }}</p> @enderror
    </div>

    <form method="POST" action="{{ route('pengawas.penugasan.update', $tugas->tugas_inspeksi_id) }}" class="rounded-2xl border border-line bg-white p-6 shadow-sm">
        @csrf
        @method('PUT')
        @include('pengawas.penugasan._form')
        <div class="mt-6 flex items-center gap-3">
            <button type="submit" class="btn-primary">Simpan Perubahan</button>
            <a href="{{ route('pengawas.penugasan.index') }}" class="btn-secondary">Batal</a>
        </div>
    </form>
</div>
@endsection