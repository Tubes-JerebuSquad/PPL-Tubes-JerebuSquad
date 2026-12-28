@extends('layouts.app')

@section('title', 'Penugasan Lapangan - RimbaWatch')
@section('breadcrumb', 'Penugasan Lapangan')

@section('content')
<div class="space-y-6">
    <div class="rounded-2xl border border-line bg-white p-6 shadow-sm">
        <h2 class="mb-4 text-base font-bold text-ink-900">Laporan Siap Ditugaskan ({{ count($laporanSiap) }})</h2>
        @if (count($laporanSiap) > 0)
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="border-b border-line bg-rimba-50/50 text-xs uppercase text-ink-400">
                        <tr>
                            <th class="px-3 py-2.5">Kode</th>
                            <th class="px-3 py-2.5">Kategori</th>
                            <th class="px-3 py-2.5">Wilayah</th>
                            <th class="px-3 py-2.5">Diserahkan</th>
                            <th class="px-3 py-2.5"></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line">
                        @foreach ($laporanSiap as $l)
                            <tr class="hover:bg-rimba-50/40">
                                <td class="px-3 py-3 font-mono text-xs">{{ $l->kode_laporan }}</td>
                                <td class="px-3 py-3">{{ $l->kategori }}</td>
                                <td class="px-3 py-3">{{ $l->nama_wilayah ?? '-' }}</td>
                                <td class="px-3 py-3 text-xs text-ink-400">{{ $l->diserahkan_pada ? \Illuminate\Support\Carbon::parse($l->diserahkan_pada)->format('d M Y') : '-' }}</td>
                                <td class="px-3 py-3 text-right">
                                    <a href="{{ route('pengawas.penugasan.create', $l->laporan_id) }}" class="btn-primary text-xs">Tugaskan</a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @else
            <div class="rounded-xl border border-dashed border-line p-6 text-center text-sm text-ink-400">Belum ada laporan berstatus Diverifikasi yang menunggu penugasan.</div>
        @endif
    </div>

    <div class="rounded-2xl border border-line bg-white p-6 shadow-sm">
        <h2 class="mb-4 text-base font-bold text-ink-900">Daftar Penugasan</h2>
        @if (count($tugas) > 0)
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="border-b border-line bg-rimba-50/50 text-xs uppercase text-ink-400">
                        <tr>
                            <th class="px-3 py-2.5">Tugas</th>
                            <th class="px-3 py-2.5">Laporan</th>
                            <th class="px-3 py-2.5">Petugas</th>
                            <th class="px-3 py-2.5">Prioritas</th>
                            <th class="px-3 py-2.5">Tenggat</th>
                            <th class="px-3 py-2.5">Status</th>
                            <th class="px-3 py-2.5"></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line">
                        @foreach ($tugas as $t)
                            <tr class="hover:bg-rimba-50/40">
                                <td class="px-3 py-3 font-mono text-xs">#{{ $t->tugas_inspeksi_id }}</td>
                                <td class="px-3 py-3 font-mono text-xs">{{ $t->kode_laporan }}</td>
                                <td class="px-3 py-3">{{ $t->nama_petugas }}</td>
                                <td class="px-3 py-3"><x-ui.badge :variant="\App\Support\PenugasanInspeksi::varianPrioritas($t->prioritas)">{{ \App\Support\PenugasanInspeksi::PRIORITAS[$t->prioritas] ?? $t->prioritas }}</x-ui.badge></td>
                                <td class="px-3 py-3 text-xs text-ink-400">{{ $t->tenggat_waktu ? \Illuminate\Support\Carbon::parse($t->tenggat_waktu)->format('d M Y') : '-' }}</td>
                                <td class="px-3 py-3"><x-ui.badge :variant="\App\Support\PenugasanInspeksi::varianStatus($t->status_tugas)">{{ \App\Support\PenugasanInspeksi::labelStatus($t->status_tugas) }}</x-ui.badge></td>
                                <td class="px-3 py-3 text-right">
                                    @if (in_array($t->status_tugas, \App\Support\PenugasanInspeksi::STATUS_AKTIF, true))
                                        <a href="{{ route('pengawas.penugasan.edit', $t->tugas_inspeksi_id) }}" class="btn-secondary text-xs">Ubah</a>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @else
            <div class="rounded-xl border border-dashed border-line p-6 text-center text-sm text-ink-400">Belum ada penugasan.</div>
        @endif
    </div>
</div>
@endsection