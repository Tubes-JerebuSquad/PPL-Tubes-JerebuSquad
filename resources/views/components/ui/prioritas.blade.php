@props(['nilai'])

@php
    $prioritas = strtoupper(trim((string) $nilai));

    $label = match ($prioritas) {
        'TINGGI' => 'Prioritas Tinggi',
        'SEDANG' => 'Prioritas Sedang',
        'RENDAH' => 'Prioritas Rendah',
        '' => 'Prioritas Tidak Diketahui',
        default => 'Prioritas '.ucwords(strtolower(str_replace('_', ' ', $prioritas))),
    };

    $variant = match ($prioritas) {
        'TINGGI' => 'danger',
        'SEDANG' => 'warning',
        'RENDAH' => 'success',
        default => 'neutral',
    };
@endphp

<x-ui.badge :variant="$variant">{{ $label }}</x-ui.badge>
