@extends('layouts.app')

@section('title', 'Surat Tugas Inspeksi - RimbaWatch')
@section('breadcrumb', 'Surat Tugas Inspeksi')

@section('content')
<div class="rounded-2xl border border-line bg-white p-6 shadow-sm">
    <h1 class="mb-4 text-base font-bold text-ink-900">Surat Tugas Inspeksi Saya</h1>
    @if ($tugas->isNotEmpty())
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-line bg-rimba-50/50 text-xs uppercase text-ink-400">
                    <tr>
                        <th class="px-3 py-2.5">Tugas</th>
                        <th class="px-3 py-2.5">Laporan</th>
                        <th class="px-3 py-2.5">Wilayah</th>
                        <th class="px-3 py-2.5">Prioritas</th>
                        <th class="px-3 py-2.5">Tenggat</th>
                        <th class="px-3 py-2.5">Status Tugas</th>
                        <th class="px-3 py-2.5">Status Hasil</th>
                        <th class="px-3 py-2.5"></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    @foreach ($tugas as $t)
                        <tr class="hover:bg-rimba-50/40">
                            <td class="px-3 py-3 font-mono text-xs">#{{ $t->tugas_inspeksi_id }}</td>
                            <td class="px-3 py-3 font-mono text-xs">{{ $t->kode_laporan }}</td>
                            <td class="px-3 py-3">{{ $t->nama_wilayah ?? '-' }}</td>
                            <td class="px-3 py-3"><x-ui.badge :variant="\App\Support\PenugasanInspeksi::varianPrioritas($t->prioritas)">{{ \App\Support\PenugasanInspeksi::PRIORITAS[$t->prioritas] ?? $t->prioritas }}</x-ui.badge></td>
                            <td class="px-3 py-3 text-xs text-ink-400">{{ $t->tenggat_waktu ? \Illuminate\Support\Carbon::parse($t->tenggat_waktu)->format('d M Y') : '-' }}</td>
                            <td class="px-3 py-3"><x-ui.badge :variant="\App\Support\PenugasanInspeksi::varianStatus($t->status_tugas)">{{ \App\Support\PenugasanInspeksi::labelStatus($t->status_tugas) }}</x-ui.badge></td>
                            <td class="px-3 py-3">
                                @php
                                    $statusHasil = $t->hasilTerbaru?->statusHasilEnum();
                                    $labelStatusHasil = $statusHasil?->label() ?? 'Belum Diisi';
                                    $varianStatusHasil = match ($statusHasil) {
                                        \App\Enums\StatusHasilInspeksi::SUBMITTED => 'success',
                                        \App\Enums\StatusHasilInspeksi::DRAFT => 'warning',
                                        default => 'neutral',
                                    };
                                @endphp
                                <x-ui.badge :variant="$varianStatusHasil">{{ $labelStatusHasil }}</x-ui.badge>
                            </td>
                            <td class="px-3 py-3 text-right"><a href="{{ route('petugas.tugas.show', $t->tugas_inspeksi_id) }}" class="btn-secondary text-xs">Lihat</a></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @else
        <div class="rounded-xl border border-dashed border-line p-8 text-center text-sm text-ink-400">Belum ada surat tugas yang ditugaskan kepada Anda.</div>
    @endif

    <x-ui.pagination :paginator="$tugas" label="surat tugas" />
</div>
@endsection