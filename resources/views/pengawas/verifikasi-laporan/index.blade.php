@extends('layouts.app')

@section('title', 'Verifikasi & Triase Laporan')
@section('breadcrumb', 'Pengawas / Verifikasi Laporan')

@section('content')
    <div class="flex flex-wrap items-start justify-between gap-3">
        <div>
            <h1 class="text-xl font-semibold">Verifikasi & Triase Laporan</h1>
            <p class="mt-1 text-sm text-ink-500">Tinjau laporan masuk, tentukan urgensi, lalu verifikasi, kembalikan, atau tolak.</p>
        </div>
    </div>

    <x-ui.card class="mt-4 p-4">
        <form method="GET" action="{{ route('pengawas.verifikasi-laporan.index') }}" class="flex flex-wrap items-end gap-3">
            <div class="min-w-[220px]">
                <label for="status" class="block text-xs font-semibold uppercase tracking-[0.08em] text-ink-400">
                    Filter status
                </label>
                <select id="status" name="status" class="mt-1 w-full rounded border px-3 py-2 text-sm">
                    @foreach ($pilihanStatus as $nilai => $label)
                        <option value="{{ $nilai }}" @selected($statusAktif === $nilai)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <button type="submit" class="btn-secondary">Terapkan</button>
        </form>
    </x-ui.card>

    <x-ui.card class="mt-4 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y text-sm">
                <thead>
                    <tr class="text-left text-xs font-semibold uppercase tracking-[0.08em] text-ink-400">
                        <th class="px-4 py-3">Kode</th>
                        <th class="px-4 py-3">Kategori</th>
                        <th class="px-4 py-3">Wilayah / Kawasan</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3">Diserahkan</th>
                        <th class="px-4 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y">
                    @forelse ($laporanList as $item)
                        <tr>
                            <td class="px-4 py-3 font-medium">{{ $item->kode_laporan ?? ('#' . $item->getKey()) }}</td>
                            <td class="px-4 py-3">{{ $item->labelKategori() }}</td>
                            <td class="px-4 py-3">
                                {{ $item->wilayah?->nama_wilayah ?? '—' }}
                                @if ($item->kawasan)
                                    <span class="text-ink-400">· {{ $item->kawasan->nama_kawasan }}</span>
                                @endif
                            </td>
                            <td class="px-4 py-3">
                                <x-ui.badge variant="{{ $item->varianStatus() }}">
                                    {{ $item->labelStatus() }}
                                </x-ui.badge>
                            </td>
                            <td class="px-4 py-3 text-ink-500">
                                {{ $item->diserahkan_pada?->translatedFormat('d M Y H:i') ?? '—' }}
                            </td>
                            <td class="px-4 py-3 text-right">
                                <a href="{{ route('pengawas.verifikasi-laporan.show', $item) }}" class="btn-secondary">
                                    Tinjau
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-4 py-6 text-center text-ink-500">
                                Tidak ada laporan pada status ini.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </x-ui.card>

    <div class="mt-4">
        {{ $laporanList->links() }}
    </div>
@endsection