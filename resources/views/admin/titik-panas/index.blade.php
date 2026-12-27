@extends('layouts.app')

@section('title', 'Titik Panas — RimbaWatch')
@section('breadcrumb', 'Admin / Titik Panas')

@section('content')
    <div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
        <div>
            <p class="text-xs font-semibold uppercase tracking-[0.16em] text-rimba-600">PBI-06 · Admin</p>
            <h1 class="mt-2 text-3xl font-bold tracking-tight text-rimba-900">Titik Panas (Hotspot)</h1>
            <p class="mt-2 max-w-2xl text-sm text-ink-500">
                Kelola data titik panas secara manual dan konfirmasi status kesegaran sumber data agar informasi pada Peta Interaktif tetap akurat.
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2 shrink-0">
            <a href="{{ route('peta.index') }}" class="btn-secondary">
                Lihat Peta Interaktif
            </a>
            <a href="{{ route('admin.titik-panas.create') }}" class="btn-primary">
                <svg class="h-4 w-4" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true">
                    <path d="M10 4v12M4 10h12" />
                </svg>
                Tambah Titik Panas
            </a>
        </div>
    </div>

    {{-- Disclaimer Domain Wajib (FR-06 & AC #6) --}}
    <div class="mb-6 flex items-start gap-3 rounded-xl border border-amber-ink/25 bg-amber-soft px-4 py-3.5 text-sm text-amber-ink" role="note">
        <svg class="mt-0.5 h-5 w-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path d="M12 9v4m0 4h.01" />
            <path d="M10.29 3.86 1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0Z" />
        </svg>
        <div>
            <p class="font-semibold">Titik Panas Bukan Kebakaran Terkonfirmasi</p>
            <p class="mt-0.5 text-xs leading-relaxed">
                Lokasi titik panas adalah <strong>indikasi awal anomali suhu permukaan</strong> untuk memprioritaskan pemeriksaan lapangan, bukan bukti otomatis kejadian kebakaran hutan atau deforestasi. Sistem hanya menampilkan data yang dicatat oleh Admin tanpa deteksi satelit otomatis.
            </p>
        </div>
    </div>

    {{-- Bagian 1: Status Kesegaran & Konfirmasi Mandiri (FR-06.5 & FR-06.6) --}}
    <section aria-labelledby="judul-kesegaran" class="mb-6">
        <x-ui.card class="overflow-hidden">
            <div class="flex flex-col gap-2 border-b border-line px-5 py-4 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h2 id="judul-kesegaran" class="text-base font-semibold text-ink-900">Status Kesegaran &amp; Konfirmasi Mandiri</h2>
                    <p class="mt-0.5 text-xs text-ink-400">
                        Tinjau dan konfirmasi status kesegaran data titik panas per sumber data. Perubahan langsung disinkronkan ke Katalog Sumber Data dan Peta Interaktif.
                    </p>
                </div>
                <span class="text-xs font-medium text-ink-500">{{ $daftarSumberStatus->count() }} sumber terdaftar</span>
            </div>

            @if ($daftarSumberStatus->isEmpty())
                <div class="px-5 py-8 text-center text-sm text-ink-400">
                    Belum ada sumber data aktif. Aktifkan minimal satu dataset di menu
                    <a href="{{ route('katalog.sumber-data.index') }}" class="font-semibold text-rimba-600 hover:underline">Sumber Data</a>
                    untuk mulai mengelola titik panas.
                </div>
            @else
                <div class="grid gap-4 p-5 md:grid-cols-2 xl:grid-cols-3">
                    @foreach ($daftarSumberStatus as $sumber)
                        @php
                            $statusKebaruan = $sumber->statusKebaruanEnum();
                            $perluKonfirmasi = $sumber->perluKonfirmasiKebaruan();
                        @endphp
                        <article class="flex flex-col justify-between rounded-xl border border-line bg-rimba-50/40 p-4">
                            <div>
                                <div class="flex items-start justify-between gap-2">
                                    <div class="min-w-0">
                                        <a href="{{ route('katalog.sumber-data.show', $sumber) }}" class="text-sm font-semibold text-ink-900 hover:text-rimba-600 hover:underline">
                                            {{ $sumber->nama_sumber }}
                                        </a>
                                        <p class="mt-0.5 text-xs text-ink-400">
                                            {{ $sumber->nama_penyedia }} · {{ $sumber->kode_crs }}
                                        </p>
                                    </div>
                                    <x-ui.badge :variant="$statusKebaruan->variant()" class="shrink-0">
                                        {{ $statusKebaruan->label() }}
                                    </x-ui.badge>
                                </div>

                                @if ($perluKonfirmasi)
                                    <div class="mt-3 rounded-lg border border-amber-ink/25 bg-amber-soft px-3 py-2 text-xs font-medium text-amber-ink" role="status">
                                        Perlu Konfirmasi / Pembaruan · Melewati interval {{ $sumber->interval_penyegaran_jam }} jam
                                    </div>
                                @endif

                                <dl class="mt-3 grid grid-cols-2 gap-x-3 gap-y-2 text-xs">
                                    <div>
                                        <dt class="text-ink-400">Pembaruan / konfirmasi</dt>
                                        <dd class="mt-0.5 font-medium text-ink-700">
                                            {{ $sumber->terakhir_diambil_pada ? $sumber->terakhir_diambil_pada->copy()->timezone('Asia/Jakarta')->format('d M Y • H:i').' WIB' : 'Belum pernah' }}
                                        </dd>
                                    </div>
                                    <div>
                                        <dt class="text-ink-400">Interval referensi</dt>
                                        <dd class="mt-0.5 font-medium text-ink-700">
                                            {{ $sumber->interval_penyegaran_jam ? 'Setiap '.$sumber->interval_penyegaran_jam.' jam' : 'Tidak diatur' }}
                                        </dd>
                                    </div>
                                    <div>
                                        <dt class="text-ink-400">Jumlah titik panas</dt>
                                        <dd class="mt-0.5 font-semibold text-rimba-900">{{ (int) ($sumber->titik_panas_count ?? 0) }} titik</dd>
                                    </div>
                                    <div>
                                        <dt class="text-ink-400">Status sumber</dt>
                                        <dd class="mt-0.5 font-medium text-ink-700">{{ $sumber->is_aktif ? 'Aktif' : 'Nonaktif' }}</dd>
                                    </div>
                                </dl>
                            </div>

                            <div class="mt-4 flex flex-wrap gap-2 border-t border-line pt-3">
                                <form method="POST" action="{{ route('admin.titik-panas.sumber.segar', $sumber) }}" class="flex-1">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" class="btn-primary w-full px-3 py-2 text-xs">
                                        Konfirmasi Segar
                                    </button>
                                </form>

                                <form method="POST" action="{{ route('admin.titik-panas.sumber.usang', $sumber) }}" class="flex-1">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" class="btn-danger w-full px-3 py-2 text-xs">
                                        Tandai Usang
                                    </button>
                                </form>
                            </div>
                        </article>
                    @endforeach
                </div>
            @endif
        </x-ui.card>
    </section>

    {{-- Bagian 2: Daftar Titik Panas Manual (FR-06.3) --}}
    <x-ui.card class="overflow-hidden">
        <form method="GET" action="{{ route('admin.titik-panas.index') }}" class="flex flex-col gap-3 border-b border-line p-5 lg:flex-row lg:items-end">
            <div class="flex-1">
                <label for="cari" class="field-label">Cari titik panas</label>
                <input
                    id="cari"
                    name="cari"
                    type="search"
                    value="{{ request('cari') }}"
                    placeholder="Cari ID eksternal, sumber data, atau atribut JSON..."
                    class="field-input"
                >
            </div>

            <div class="lg:w-60">
                <label for="sumber_id" class="field-label">Sumber Data</label>
                <select id="sumber_id" name="sumber_id" class="field-input">
                    <option value="">Semua sumber</option>
                    @foreach ($daftarSumberFilter as $sumber)
                        <option value="{{ $sumber->sumber_id }}" @selected((string) request('sumber_id') === (string) $sumber->sumber_id)>
                            {{ $sumber->nama_sumber }}{{ $sumber->is_aktif ? '' : ' (Nonaktif)' }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="lg:w-52">
                <label for="status_kebaruan" class="field-label">Status Kesegaran</label>
                <select id="status_kebaruan" name="status_kebaruan" class="field-input">
                    <option value="">Semua status</option>
                    @foreach ($pilihanStatusKebaruan as $nilai => $label)
                        <option value="{{ $nilai }}" @selected(request('status_kebaruan') === $nilai)>
                            {{ $label }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="flex gap-2">
                <button type="submit" class="btn-secondary">Terapkan</button>

                @if ($adaFilter)
                    <a href="{{ route('admin.titik-panas.index') }}" class="btn-secondary">Reset</a>
                @endif
            </div>
        </form>

        @if ($daftarTitikPanas->isEmpty())
            <div class="px-5 py-14">
                <div class="mx-auto flex max-w-sm flex-col items-center text-center">
                    <span class="flex h-12 w-12 items-center justify-center rounded-full bg-rimba-100 text-rimba-600">
                        @include('partials.ikon', ['nama' => 'flame', 'kelas' => 'h-6 w-6'])
                    </span>

                    <p class="mt-4 text-sm font-semibold text-ink-900">Belum ada data titik panas.</p>

                    @if ($adaFilter)
                        <p class="mt-1 text-sm text-ink-400">Tidak ada titik panas yang cocok dengan filter saat ini.</p>
                        <a href="{{ route('admin.titik-panas.index') }}" class="btn-secondary mt-4">Reset filter</a>
                    @else
                        <p class="mt-1 text-sm text-ink-400">
                            Tambahkan titik panas manual untuk menandai lokasi indikasi awal pada Peta Interaktif.
                        </p>
                        <a href="{{ route('admin.titik-panas.create') }}" class="btn-primary mt-4">
                            Tambah Titik Panas
                        </a>
                    @endif
                </div>
            </div>
        @else
            {{-- Mobile & Tablet: Card List --}}
            <ul class="divide-y divide-line lg:hidden" aria-label="Daftar titik panas">
                @foreach ($daftarTitikPanas as $titik)
                    @php
                        $koordinat = $titik->koordinat();
                        $statusKebaruan = $titik->sumber?->statusKebaruanEnum() ?? \App\Enums\StatusKebaruan::UNKNOWN;
                        $kode = $titik->id_rekaman_eksternal ?: 'TP-'.str_pad((string) $titik->titik_panas_id, 4, '0', STR_PAD_LEFT);
                    @endphp
                    <li class="p-5">
                        <div class="flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <p class="font-mono text-sm font-semibold text-ink-900">{{ $kode }}</p>
                                <p class="mt-0.5 text-xs text-ink-500">{{ $titik->sumber?->nama_sumber ?? '-' }}</p>
                            </div>
                            <x-ui.badge :variant="$statusKebaruan->variant()">
                                {{ $statusKebaruan->label() }}
                            </x-ui.badge>
                        </div>

                        <dl class="mt-3 grid grid-cols-2 gap-x-4 gap-y-2 text-xs">
                            <div>
                                <dt class="text-ink-400">Koordinat</dt>
                                <dd class="mt-0.5 font-mono font-medium text-ink-700">
                                    {{ $koordinat['latitude'] !== null ? number_format($koordinat['latitude'], 5).', '.number_format($koordinat['longitude'], 5) : '-' }}
                                </dd>
                            </div>
                            <div>
                                <dt class="text-ink-400">Keyakinan</dt>
                                <dd class="mt-0.5 font-medium text-ink-700">
                                    {{ $titik->nilai_keyakinan !== null ? number_format((float) $titik->nilai_keyakinan, 3) : '-' }}
                                </dd>
                            </div>
                            <div>
                                <dt class="text-ink-400">Waktu deteksi</dt>
                                <dd class="mt-0.5 text-ink-700">
                                    {{ $titik->terdeteksi_pada ? $titik->terdeteksi_pada->copy()->timezone('Asia/Jakarta')->format('d M Y • H:i').' WIB' : '-' }}
                                </dd>
                            </div>
                            <div>
                                <dt class="text-ink-400">Terakhir diubah</dt>
                                <dd class="mt-0.5 text-ink-700">
                                    {{ $titik->terakhir_diimpor_pada ? $titik->terakhir_diimpor_pada->copy()->timezone('Asia/Jakarta')->format('d M Y • H:i').' WIB' : '-' }}
                                </dd>
                            </div>
                        </dl>

                        <div class="mt-4 flex flex-wrap items-center gap-3">
                            <a href="{{ route('peta.index', ['hotspot' => 'hs-'.$titik->titik_panas_id]) }}" class="text-xs font-semibold text-ink-700 hover:text-rimba-600">
                                Lihat di Peta
                            </a>
                            <a href="{{ route('admin.titik-panas.edit', $titik) }}" class="text-xs font-semibold text-rimba-600 hover:text-rimba-700">
                                Edit
                            </a>
                            <form method="POST" action="{{ route('admin.titik-panas.destroy', $titik) }}" onsubmit="return confirm('Hapus titik panas ini dari sistem?');">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="text-xs font-semibold text-danger-ink hover:underline">
                                    Hapus
                                </button>
                            </form>
                        </div>
                    </li>
                @endforeach
            </ul>

            {{-- Desktop: Table --}}
            <div class="hidden lg:block overflow-x-auto">
                <table class="w-full min-w-[780px] text-left text-sm">
                    <caption class="sr-only">Daftar titik panas</caption>
                    <thead>
                        <tr class="border-b border-line text-[11px] uppercase tracking-[0.12em] text-ink-400">
                            <th scope="col" class="px-4 py-3 font-semibold">Kode / ID Eksternal</th>
                            <th scope="col" class="px-4 py-3 font-semibold">Sumber Data</th>
                            <th scope="col" class="px-4 py-3 font-semibold">Koordinat (Lat, Lng)</th>
                            <th scope="col" class="px-4 py-3 font-semibold">Waktu Deteksi</th>
                            <th scope="col" class="px-4 py-3 font-semibold">Keyakinan</th>
                            <th scope="col" class="px-4 py-3 font-semibold">Status Kesegaran</th>
                            <th scope="col" class="px-4 py-3 text-right font-semibold">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line">
                        @foreach ($daftarTitikPanas as $titik)
                            @php
                                $koordinat = $titik->koordinat();
                                $statusKebaruan = $titik->sumber?->statusKebaruanEnum() ?? \App\Enums\StatusKebaruan::UNKNOWN;
                                $kode = $titik->id_rekaman_eksternal ?: 'TP-'.str_pad((string) $titik->titik_panas_id, 4, '0', STR_PAD_LEFT);
                            @endphp
                            <tr class="transition hover:bg-rimba-50/70">
                                <td class="px-4 py-4">
                                    <span class="font-mono text-xs font-semibold text-ink-900">{{ $kode }}</span>
                                    @if (! empty($titik->atribut_titik_panas))
                                        <p class="mt-1 max-w-[200px] truncate text-xs text-ink-400" title="{{ json_encode($titik->atribut_titik_panas) }}">
                                            {{ json_encode($titik->atribut_titik_panas, JSON_UNESCAPED_UNICODE) }}
                                        </p>
                                    @endif
                                </td>
                                <td class="px-4 py-4">
                                    <p class="font-medium text-ink-900">{{ $titik->sumber?->nama_sumber ?? '-' }}</p>
                                    <p class="mt-0.5 text-xs text-ink-400">
                                        Diubah: {{ $titik->terakhir_diimpor_pada ? $titik->terakhir_diimpor_pada->copy()->timezone('Asia/Jakarta')->format('d M Y • H:i').' WIB' : '-' }}
                                    </p>
                                </td>
                                <td class="px-4 py-4 font-mono text-xs text-ink-700">
                                    {{ $koordinat['latitude'] !== null ? number_format($koordinat['latitude'], 5).', '.number_format($koordinat['longitude'], 5) : '-' }}
                                </td>
                                <td class="px-4 py-4 text-xs text-ink-700">
                                    {{ $titik->terdeteksi_pada ? $titik->terdeteksi_pada->copy()->timezone('Asia/Jakarta')->format('d M Y • H:i').' WIB' : '-' }}
                                </td>
                                <td class="px-4 py-4 font-mono text-xs text-ink-700">
                                    {{ $titik->nilai_keyakinan !== null ? number_format((float) $titik->nilai_keyakinan, 3) : '-' }}
                                </td>
                                <td class="px-4 py-4">
                                    <x-ui.badge :variant="$statusKebaruan->variant()">
                                        {{ $statusKebaruan->label() }}
                                    </x-ui.badge>
                                </td>
                                <td class="px-4 py-4 text-right">
                                    <div class="flex justify-end gap-3">
                                        <a href="{{ route('peta.index', ['hotspot' => 'hs-'.$titik->titik_panas_id]) }}" class="text-xs font-semibold text-ink-700 hover:text-rimba-600">
                                            Peta
                                        </a>
                                        <a href="{{ route('admin.titik-panas.edit', $titik) }}" class="text-xs font-semibold text-rimba-600 hover:text-rimba-700">
                                            Edit
                                        </a>
                                        <form method="POST" action="{{ route('admin.titik-panas.destroy', $titik) }}" onsubmit="return confirm('Hapus titik panas ini dari sistem?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="text-xs font-semibold text-danger-ink hover:underline">
                                                Hapus
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif

        @if ($daftarTitikPanas->hasPages())
            <div class="border-t border-line px-5 py-4">
                {{ $daftarTitikPanas->links() }}
            </div>
        @endif
    </x-ui.card>
@endsection
