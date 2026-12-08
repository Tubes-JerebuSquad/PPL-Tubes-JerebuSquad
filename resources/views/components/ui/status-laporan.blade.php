@props(['status' => null])

@php
    $kode = strtoupper(trim((string) $status));

    [$label, $varian] = match ($kode) {
        'DRAFT', 'DRAF' => ['Draf', 'neutral'],
        'MENUNGGU_VERIFIKASI' => ['Menunggu Verifikasi', 'info'],
        'DIKEMBALIKAN', 'PERLU_PERBAIKAN' => ['Perlu Perbaikan', 'warning'],
        'DIVERIFIKASI' => ['Diverifikasi', 'success'],
        'DALAM_INSPEKSI' => ['Dalam Inspeksi', 'info'],
        'DITOLAK' => ['Ditolak', 'danger'],
        'SELESAI' => ['Selesai', 'success'],
        default => [$kode === '' ? 'Terkirim' : \Illuminate\Support\Str::headline($kode), 'neutral'],
    };
@endphp

<x-ui.badge :variant="$varian">{{ $label }}</x-ui.badge>