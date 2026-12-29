@php
    $mobile = $mobile ?? false;
    $user = auth()->user();
    $role = strtolower(trim($user?->peran?->nama_peran ?? ''));

    if (! $user) {
        $menu = [
            [
                'label' => 'Peta Interaktif',
                'route' => 'peta.index',
                'pola' => 'peta.*',
                'ikon' => 'map',
            ],
            [
                'label' => 'Direktori Kawasan',
                'route' => 'publik.kawasan.index',
                'pola' => 'publik.kawasan.*',
                'ikon' => 'database',
            ],
            [
                'label' => 'Kegiatan Konservasi',
                'route' => 'publik.kegiatan.index',
                'pola' => 'publik.kegiatan.*',
                'ikon' => 'users',
            ],
            [
                'label' => 'Materi Edukasi',
                'route' => 'edukasi.index',
                'pola' => 'edukasi.*',
                'ikon' => 'book',
            ],
        ];
    } elseif ($role === 'admin') {
        $menu = [
            [
                'label' => 'Dashboard',
                'route' => 'admin.dashboard',
                'pola' => 'admin.dashboard*',
                'ikon' => 'grid',
            ],
            [
                'label' => 'Peta Interaktif',
                'route' => 'peta.index',
                'pola' => 'peta.*',
                'ikon' => 'map',
            ],
            [
                'label' => 'Data Kawasan',
                'route' => 'admin.kawasan.index',
                'pola' => 'admin.kawasan.*',
                'ikon' => 'database',
            ],
            [
                'label' => 'Titik Panas',
                'route' => 'admin.titik-panas.index',
                'pola' => 'admin.titik-panas.*',
                'ikon' => 'flame',
            ],
            [
                'label' => 'Sumber Data',
                'route' => 'katalog.sumber-data.index',
                'pola' => 'katalog.sumber-data.*',
                'ikon' => 'database',
            ],
            [
                'label' => 'Pengguna & Akses',
                'route' => 'admin.pengguna.index',
                'pola' => 'admin.pengguna.*',
                'ikon' => 'users',
            ],
            [
                'label' => 'Pengaturan',
                'route' => null,
                'pola' => null,
                'ikon' => 'gear',
            ],
        ];
    } elseif ($role === 'pengawas') {
        $menu = [
            [
                'label' => 'Dashboard',
                'route' => 'pengawas.dashboard',
                'pola' => 'pengawas.dashboard*',
                'ikon' => 'grid',
            ],
            [
                'label' => 'Tugas Inspeksi',
                'route' => 'inspeksi.tugas.index',
                'pola' => 'inspeksi.tugas.*',
                'ikon' => 'database',
            ],
            [
                'label' => 'Rencana Kegiatan',
                'route' => 'pengawas.kegiatan.index',
                'pola' => 'pengawas.kegiatan.*',
                'ikon' => 'database',
            ],
            [
                'label' => 'Peta Interaktif',
                'route' => 'peta.index',
                'pola' => 'peta.*',
                'ikon' => 'map',
            ],
            [
                'label' => 'Analisis Wilayah',
                'route' => 'pengawas.analisis-wilayah.index',
                'pola' => 'pengawas.analisis-wilayah.*',
                'ikon' => 'chart',
            ],
            [
                'label' => 'Verifikasi Laporan',
                'route' => 'pengawas.verifikasi-laporan.index',
                'pola' => 'pengawas.verifikasi-laporan.*',
                'ikon' => 'database',
            ],
            [
                'label' => 'Penugasan Lapangan',
                'route' => 'pengawas.penugasan.index',
                'pola' => 'pengawas.penugasan*',
                'ikon' => 'users',
            ],
            [
                'label' => 'Pantauan Titik Panas',
                'route' => null,
                'pola' => null,
                'ikon' => 'map',
            ],
            [
                'label' => 'Materi Edukasi',
                'route' => 'pengawas.edukasi.index',
                'pola' => 'pengawas.edukasi.*',
                'ikon' => 'book',
            ],
        ];
    } elseif ($role === 'petugas lapangan') {
        $menu = [
            [
                'label' => 'Dashboard',
                'route' => 'petugas.dashboard',
                'pola' => 'petugas.dashboard*',
                'ikon' => 'grid',
            ],
            [
                'label' => 'Peta Interaktif',
                'route' => 'peta.index',
                'pola' => 'peta.*',
                'ikon' => 'map',
            ],
            [
                'label' => 'Surat Tugas Inspeksi',
                'route' => 'petugas.tugas.index',
                'pola' => ['petugas.tugas*', 'inspeksi.tugas.show', 'inspeksi.tugas.index'],
                'ikon' => 'database',
            ],
            [
                'label' => 'Input Hasil Lapangan',
                'route' => 'inspeksi.tugas.isi',
                'pola' => ['inspeksi.tugas.isi', 'inspeksi.tugas.form'],
                'ikon' => 'map',
            ],
            [
                'label' => 'Riwayat Inspeksi',
                'route' => null,
                'pola' => null,
                'ikon' => 'users',
            ],
        ];
    } else {
        $menu = [
            [
                'label' => 'Dashboard Warga',
                'route' => 'masyarakat.dashboard',
                'pola' => 'masyarakat.dashboard*',
                'ikon' => 'grid',
            ],
            [
                'label' => 'Peta Interaktif',
                'route' => 'peta.index',
                'pola' => 'peta.*',
                'ikon' => 'map',
            ],
            [
                'label' => 'Laporan Saya',
                'route' => 'masyarakat.laporan.index',
                'pola' => 'masyarakat.laporan.*',
                'ikon' => 'database',
            ],
            [
                'label' => 'Buat Pengaduan',
                'route' => 'masyarakat.laporan.create',
                'pola' => 'masyarakat.laporan.create',
                'ikon' => 'map',
            ],
            [
                'label' => 'Kegiatan Konservasi',
                'route' => 'masyarakat.kegiatan.index',
                'pola' => 'masyarakat.kegiatan.*',
                'ikon' => 'users',
            ],
            [
                'label' => 'Materi Edukasi',
                'route' => 'edukasi.index',
                'pola' => 'edukasi.*',
                'ikon' => 'book',
            ],
        ];
    }
@endphp

@if ($mobile)
    <div class="mb-4 flex justify-end">
        <button
            type="button"
            data-tutup-sidebar
            class="inline-flex h-9 w-9 items-center justify-center rounded-lg text-white/70 transition hover:bg-white/10 hover:text-white"
            aria-label="Tutup menu"
        >
            @include('partials.ikon', ['nama' => 'close'])
        </button>
    </div>
@endif

<div class="mb-8 flex items-center gap-3 rounded-xl bg-white px-3 py-3 shadow-sm">
    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-rimba-100 text-rimba-600">
        <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" aria-hidden="true">
            <path d="M20 4C12 4 5 8 5 16c0 2 1 4 1 4s2-1 4-1c8 0 10-7 10-15Z" fill="currentColor" />
            <path d="M5 20c2-6 6-10 11-12" stroke="#fff" stroke-width="1.5" stroke-linecap="round" />
        </svg>
    </span>
    <span class="min-w-0">
        <span class="block truncate text-base font-bold tracking-tight text-rimba-900">RimbaWatch</span>
        <span class="block text-[10px] font-semibold uppercase tracking-[0.18em] text-ink-400">GIS Conservation</span>
    </span>
</div>

<p class="mb-2 px-3 text-[10px] font-semibold uppercase tracking-[0.18em] text-white/50">Workspace</p>

<nav class="flex flex-1 flex-col gap-1" aria-label="Navigasi utama">
    @foreach ($menu as $item)
        @php
            $tersedia = $item['route'] !== null && \Illuminate\Support\Facades\Route::has($item['route']);
            $aktif = $tersedia && $item['pola'] !== null && request()->routeIs($item['pola']);
        @endphp

        @if ($tersedia)
            <a
                href="{{ route($item['route']) }}"
                class="nav-item {{ $aktif ? 'bg-white/10 text-white shadow-sm' : 'text-white/70 hover:bg-white/5 hover:text-white' }}"
                @if ($aktif) aria-current="page" @endif
            >
                @include('partials.ikon', ['nama' => $item['ikon']])
                <span>{{ $item['label'] }}</span>
            </a>
        @else
            <span
                class="nav-item cursor-not-allowed text-white/35"
                aria-disabled="true"
                title="Segera hadir"
            >
                @include('partials.ikon', ['nama' => $item['ikon']])
                <span>{{ $item['label'] }}</span>
            </span>
        @endif
    @endforeach
</nav>

<div class="mt-6 border-t border-white/10 pt-4">
    @guest
        <div class="mb-3 space-y-1.5 px-1">
            @if (\Illuminate\Support\Facades\Route::has('login'))
                <a href="{{ route('login') }}" class="flex w-full items-center justify-center rounded-lg bg-white px-3 py-2 text-xs font-semibold text-rimba-900 transition hover:bg-rimba-100">
                    Masuk Akun
                </a>
            @endif
            @if (\Illuminate\Support\Facades\Route::has('register'))
                <a href="{{ route('register') }}" class="flex w-full items-center justify-center rounded-lg border border-white/20 px-3 py-2 text-xs font-semibold text-white/90 transition hover:bg-white/10">
                    Daftar Masyarakat
                </a>
            @endif
        </div>
    @endguest
    <p class="px-3 text-[10px] font-semibold uppercase tracking-[0.18em] text-white/50">Prototype pelengkap</p>
    <p class="mt-1 px-3 text-[11px] text-white/50">Data sintetis · Mode demo</p>
</div>
