@extends('layouts.app')

@section('title', 'Edit Titik Panas — RimbaWatch')
@section('breadcrumb', 'Admin / Titik Panas / Edit')

@section('content')
    <div class="mb-6">
        <a href="{{ route('admin.titik-panas.index') }}" class="inline-flex items-center gap-1.5 text-sm font-medium text-ink-500 transition hover:text-rimba-600">
            <svg class="h-4 w-4" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M12 5 7 10l5 5" />
            </svg>
            Kembali ke daftar titik panas
        </a>
        <p class="mt-3 text-xs font-semibold uppercase tracking-[0.16em] text-rimba-600">PBI-06 · Admin</p>
        <h1 class="mt-1 text-2xl font-bold tracking-tight text-rimba-900">
            Edit Titik Panas #{{ $titikPanas->titik_panas_id }}
        </h1>
        <p class="mt-1 text-sm text-ink-500">Perbarui koordinat, sumber data, atau atribut titik panas.</p>
    </div>

    <x-ui.card class="max-w-4xl p-6">
        @include('admin.titik-panas._form', [
            'titikPanas' => $titikPanas,
            'koordinat' => $koordinat,
            'daftarSumber' => $daftarSumber,
        ])
    </x-ui.card>
@endsection
