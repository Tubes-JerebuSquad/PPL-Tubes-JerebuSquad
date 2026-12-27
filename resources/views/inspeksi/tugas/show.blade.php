@extends('layouts.app')

@section('title', 'Tugas Inspeksi #'.$tugas->tugas_inspeksi_id.' - RimbaWatch')
@section('breadcrumb', 'Inspeksi / Tugas #'.$tugas->tugas_inspeksi_id)

@section('content')
    @php
        $statusTugas = strtoupper(trim((string) $tugas->status_tugas));
        $labelStatusTugas = match ($statusTugas) {
            'ASSIGNED' => 'Ditugaskan',
            'IN_PROGRESS' => 'Dalam Proses',
            '' => '—',
            default => ucwords(strtolower(str_replace('_', ' ', $statusTugas))),
        };
        $varianStatusTugas = match ($statusTugas) {
            'ASSIGNED' => 'info',
            'IN_PROGRESS' => 'warning',
            default => 'neutral',
        };

        $koordinatTerbaru = $hasilTerbaru?->koordinat();
        $kelasTerbaru = $hasilTerbaru
            ? \App\Enums\KelasKeyakinan::dariNilai($hasilTerbaru->getRawOriginal('kelas_keyakinan'))
            : null;
        $varianHasilTerbaru = match ($hasilTerbaru?->statusHasilEnum()) {
            \App\Enums\StatusHasilInspeksi::DRAFT => 'warning',
            \App\Enums\StatusHasilInspeksi::SUBMITTED => 'success',
            default => 'neutral',
        };
        $totalFoto = (int) $riwayat->sum('jumlah_foto');
    @endphp

    <div class="space-y-6">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
            <div>
                <p class="text-xs font-semibold uppercase tracking-[0.16em] text-rimba-600">Inspeksi Lapangan</p>
                <h1 class="mt-2 text-2xl font-bold tracking-tight text-ink-900">
                    Tugas Inspeksi #{{ $tugas->tugas_inspeksi_id }}
                </h1>
                <div class="mt-3 flex flex-wrap items-center gap-2">
                    <x-ui.badge :variant="$varianStatusTugas">{{ $labelStatusTugas }}</x-ui.badge>
                    <x-ui.badge variant="neutral">Prioritas {{ $tugas->prioritas ?: '—' }}</x-ui.badge>
                    <span class="text-xs text-ink-400">
                        {{ $riwayat->count() }} versi hasil · {{ $totalFoto }} foto
                    </span>
                </div>
            </div>

            <a href="{{ route('inspeksi.tugas.index') }}" class="btn-secondary shrink-0 whitespace-nowrap">
                <svg class="h-4 w-4" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M12 5 7 10l5 5" />
                </svg>
                Kembali ke Daftar Tugas
            </a>
        </div>

        <div class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_340px]">
            <div class="space-y-6">
                <x-ui.card class="p-6">
                    <h2 class="text-lg font-semibold text-ink-900">Informasi Penugasan</h2>
                    <p class="mt-1 text-xs text-ink-400">
                        Ringkasan surat tugas yang menjadi dasar pelaksanaan inspeksi lapangan.
                    </p>

                    <dl class="mt-5 grid gap-x-6 gap-y-5 sm:grid-cols-2">
                        <div>
                            <dt class="text-xs font-medium uppercase tracking-wide text-ink-400">Status tugas</dt>
                            <dd class="mt-1 text-sm text-ink-700">{{ $labelStatusTugas }}</dd>
                        </div>

                        <div>
                            <dt class="text-xs font-medium uppercase tracking-wide text-ink-400">Prioritas</dt>
                            <dd class="mt-1 text-sm text-ink-700">{{ $tugas->prioritas ?: '—' }}</dd>
                        </div>

                        <div>
                            <dt class="text-xs font-medium uppercase tracking-wide text-ink-400">Petugas ditugaskan</dt>
                            <dd class="mt-1 text-sm text-ink-700">{{ $tugas->petugas?->nama_lengkap ?? '—' }}</dd>
                        </div>

                        <div>
                            <dt class="text-xs font-medium uppercase tracking-wide text-ink-400">Pemberi tugas</dt>
                            <dd class="mt-1 text-sm text-ink-700">{{ $tugas->pemberiTugas?->nama_lengkap ?? '—' }}</dd>
                        </div>

                        <div>
                            <dt class="text-xs font-medium uppercase tracking-wide text-ink-400">Tanggal penugasan</dt>
                            <dd class="mt-1 text-sm text-ink-700">
                                {{ $tugas->ditugaskan_pada?->format('d M Y • H:i') ?? '—' }}
                            </dd>
                        </div>

                        <div>
                            <dt class="text-xs font-medium uppercase tracking-wide text-ink-400">Tenggat waktu</dt>
                            <dd class="mt-1 text-sm text-ink-700">
                                {{ $tugas->tenggat_waktu?->format('d M Y • H:i') ?? '—' }}
                            </dd>
                        </div>

                        <div>
                            <dt class="text-xs font-medium uppercase tracking-wide text-ink-400">Jenis tindak lanjut</dt>
                            <dd class="mt-1 text-sm text-ink-700">
                                {{ $tugas->jenis_tindak_lanjut ? ucwords(strtolower(str_replace('_', ' ', (string) $tugas->jenis_tindak_lanjut))) : '—' }}
                            </dd>
                        </div>

                        <div>
                            <dt class="text-xs font-medium uppercase tracking-wide text-ink-400">Diselesaikan pada</dt>
                            <dd class="mt-1 text-sm text-ink-700">
                                {{ $tugas->diselesaikan_pada?->format('d M Y • H:i') ?? '—' }}
                            </dd>
                        </div>

                        <div class="sm:col-span-2">
                            <dt class="text-xs font-medium uppercase tracking-wide text-ink-400">Instruksi</dt>
                            <dd class="mt-1 whitespace-pre-line text-sm text-ink-700">{{ $tugas->instruksi ?: 'Tidak ada instruksi tambahan.' }}</dd>
                        </div>
                    </dl>
                </x-ui.card>

                <x-ui.card class="p-6">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div>
                            <h2 class="text-lg font-semibold text-ink-900">Hasil Inspeksi Terbaru</h2>
                            <p class="mt-1 text-xs text-ink-400">
                                Ringkasan hasil versi terakhir yang tercatat pada tugas ini.
                            </p>
                        </div>

                        @if ($hasilTerbaru)
                            <div class="flex flex-wrap items-center gap-2">
                                <x-ui.badge variant="neutral">Versi {{ $hasilTerbaru->nomor_versi }}</x-ui.badge>
                                <x-ui.badge :variant="$varianHasilTerbaru">
                                    {{ $hasilTerbaru->labelStatusHasil() }}
                                </x-ui.badge>
                            </div>
                        @endif
                    </div>

                    @if (! $hasilTerbaru)
                        <div class="mt-5 rounded-xl border border-dashed border-line-strong bg-rimba-50/60 px-5 py-10 text-center">
                            <p class="text-sm font-semibold text-ink-900">Belum ada hasil inspeksi</p>
                            <p class="mt-1 text-sm text-ink-400">
                                Hasil lapangan akan tampil di sini setelah petugas menyimpan draf inspeksi.
                            </p>
                        </div>
                    @else
                        <dl class="mt-5 grid gap-x-6 gap-y-5 sm:grid-cols-2">
                            <div>
                                <dt class="text-xs font-medium uppercase tracking-wide text-ink-400">Diinspeksi oleh</dt>
                                <dd class="mt-1 text-sm text-ink-700">{{ $hasilTerbaru->petugas?->nama_lengkap ?? '—' }}</dd>
                            </div>

                            <div>
                                <dt class="text-xs font-medium uppercase tracking-wide text-ink-400">Tanggal inspeksi</dt>
                                <dd class="mt-1 text-sm text-ink-700">
                                    {{ $hasilTerbaru->diinspeksi_pada?->format('d M Y • H:i') ?? '—' }}
                                </dd>
                            </div>

                            <div>
                                <dt class="text-xs font-medium uppercase tracking-wide text-ink-400">Kelas keyakinan</dt>
                                <dd class="mt-1 text-sm text-ink-700">{{ $kelasTerbaru?->label() ?? '—' }}</dd>
                            </div>

                            <div>
                                <dt class="text-xs font-medium uppercase tracking-wide text-ink-400">Koordinat</dt>
                                <dd class="mt-1 font-mono text-sm text-ink-700">
                                    @if ($koordinatTerbaru['latitude'] !== null && $koordinatTerbaru['longitude'] !== null)
                                        {{ number_format((float) $koordinatTerbaru['latitude'], 6) }},
                                        {{ number_format((float) $koordinatTerbaru['longitude'], 6) }}
                                    @else
                                        —
                                    @endif
                                </dd>
                            </div>

                            <div class="sm:col-span-2">
                                <dt class="text-xs font-medium uppercase tracking-wide text-ink-400">Temuan</dt>
                                <dd class="mt-1 whitespace-pre-line text-sm text-ink-700">{{ $hasilTerbaru->temuan ?: '—' }}</dd>
                            </div>

                            @if (filled($hasilTerbaru->interpretasi))
                                <div class="sm:col-span-2">
                                    <dt class="text-xs font-medium uppercase tracking-wide text-ink-400">Interpretasi</dt>
                                    <dd class="mt-1 whitespace-pre-line text-sm text-ink-700">{{ $hasilTerbaru->interpretasi }}</dd>
                                </div>
                            @endif

                            @if (filled($hasilTerbaru->rekomendasi))
                                <div class="sm:col-span-2">
                                    <dt class="text-xs font-medium uppercase tracking-wide text-ink-400">Rekomendasi</dt>
                                    <dd class="mt-1 whitespace-pre-line text-sm text-ink-700">{{ $hasilTerbaru->rekomendasi }}</dd>
                                </div>
                            @endif
                        </dl>

                        <div class="mt-6 border-t border-line pt-5">
                            <div class="flex items-center justify-between gap-3">
                                <h3 class="text-xs font-semibold uppercase tracking-wide text-ink-400">Foto bukti inspeksi</h3>
                                <span class="text-xs text-ink-400">{{ (int) $hasilTerbaru->jumlah_foto }} foto</span>
                            </div>

                            @if ($hasilTerbaru->berkasMedia->isEmpty())
                                <p class="mt-2 text-sm text-ink-400">Belum ada foto yang dilampirkan pada hasil ini.</p>
                            @else
                                <div class="mt-3 grid grid-cols-2 gap-3 sm:grid-cols-3">
                                    @foreach ($hasilTerbaru->berkasMedia as $media)
                                        @can('lihatMedia', [$hasilTerbaru, $media])
                                            @php
                                                $urlMedia = route('inspeksi.tugas.hasil.media', [$tugas, $hasilTerbaru, $media]);
                                                $teksAlt = 'Foto bukti inspeksi versi '.$hasilTerbaru->nomor_versi.' nomor '.$loop->iteration;
                                            @endphp

                                            @if ($media->isFoto())
                                                <a
                                                    href="{{ $urlMedia }}"
                                                    data-lightbox-src="{{ $urlMedia }}"
                                                    data-lightbox-alt="{{ $teksAlt }}"
                                                    aria-haspopup="dialog"
                                                    class="group block overflow-hidden rounded-lg border border-line bg-rimba-50"
                                                >
                                                    <img
                                                        src="{{ $urlMedia }}"
                                                        alt="{{ $teksAlt }}"
                                                        loading="lazy"
                                                        class="h-28 w-full object-cover transition group-hover:scale-105"
                                                    >
                                                </a>
                                            @else
                                                <a
                                                    href="{{ $urlMedia }}"
                                                    target="_blank"
                                                    rel="noopener"
                                                    class="group block overflow-hidden rounded-lg border border-line bg-rimba-50"
                                                >
                                                    <span class="flex h-28 items-center justify-center px-2 text-center text-xs font-semibold text-rimba-700">
                                                        Buka lampiran
                                                    </span>
                                                </a>
                                            @endif
                                        @endcan
                                    @endforeach
                                </div>
                            @endif
                        </div>
                    @endif
                </x-ui.card>

                <x-ui.card class="overflow-hidden">
                    <div class="border-b border-line px-6 py-4">
                        <h2 class="text-lg font-semibold text-ink-900">Riwayat Versi Hasil</h2>
                        <p class="mt-1 text-xs text-ink-400">
                            Versi terbaru ditampilkan lebih dulu. Halaman ini hanya untuk membaca; tidak ada revisi baru yang dibuat.
                        </p>
                    </div>

                    @if ($riwayat->isEmpty())
                        <div class="px-6 py-10 text-center text-sm text-ink-400">
                            Belum ada riwayat hasil inspeksi untuk tugas ini.
                        </div>
                    @else
                        <ul class="divide-y divide-line">
                            @foreach ($riwayat as $versi)
                                @php
                                    $statusVersi = $versi->statusHasilEnum();
                                    $varianVersi = match ($statusVersi) {
                                        \App\Enums\StatusHasilInspeksi::DRAFT => 'warning',
                                        \App\Enums\StatusHasilInspeksi::SUBMITTED => 'success',
                                        default => 'neutral',
                                    };
                                @endphp

                                <li class="flex flex-col gap-2 px-6 py-4 sm:flex-row sm:items-center sm:justify-between">
                                    <div>
                                        <div class="flex flex-wrap items-center gap-2">
                                            <span class="text-sm font-semibold text-ink-900">Versi {{ $versi->nomor_versi }}</span>
                                            @if ($loop->first)
                                                <x-ui.badge variant="info">Terbaru</x-ui.badge>
                                            @endif
                                            <x-ui.badge :variant="$varianVersi">{{ $versi->labelStatusHasil() }}</x-ui.badge>
                                        </div>
                                        <p class="mt-1 text-xs text-ink-400">
                                            {{ $versi->diinspeksi_pada?->format('d M Y • H:i') ?? 'Tanggal tidak tersedia' }}
                                            · {{ $versi->petugas?->nama_lengkap ?? 'Petugas tidak tersedia' }}
                                        </p>
                                    </div>

                                    <span class="text-xs text-ink-500">
                                        {{ (int) $versi->jumlah_foto }} foto
                                    </span>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </x-ui.card>
            </div>

            <aside class="space-y-6">
                <x-ui.card class="p-6">
                    <h2 class="text-base font-semibold text-ink-900">Laporan Terkait</h2>

                    @if ($tugas->laporan)
                        <p class="mt-3 font-mono text-sm font-semibold text-rimba-700">{{ $tugas->laporan->kode_laporan }}</p>

                        <div class="mt-2">
                            <x-ui.status-laporan :status="$tugas->laporan->status_laporan" />
                        </div>

                        <dl class="mt-4 space-y-4">
                            <div>
                                <dt class="text-xs font-medium uppercase tracking-wide text-ink-400">Kategori</dt>
                                <dd class="mt-1 text-sm text-ink-700">{{ $tugas->laporan->labelKategori() }}</dd>
                            </div>

                            <div>
                                <dt class="text-xs font-medium uppercase tracking-wide text-ink-400">Waktu kejadian</dt>
                                <dd class="mt-1 text-sm text-ink-700">
                                    {{ $tugas->laporan->insiden_pada?->format('d M Y • H:i') ?? '—' }}
                                </dd>
                            </div>

                            <div>
                                <dt class="text-xs font-medium uppercase tracking-wide text-ink-400">Uraian laporan</dt>
                                <dd class="mt-1 whitespace-pre-line text-sm text-ink-700">{{ $tugas->laporan->deskripsi ?: '—' }}</dd>
                            </div>
                        </dl>
                    @else
                        <p class="mt-3 text-sm text-ink-400">Laporan terkait tidak ditemukan.</p>
                    @endif
                </x-ui.card>

                <x-ui.card class="p-6">
                    <h2 class="text-base font-semibold text-ink-900">Keterangan Halaman</h2>
                    <p class="mt-2 text-sm text-ink-500">
                        Halaman ini hanya menampilkan informasi tugas, hasil terbaru, foto bukti, dan riwayat versi.
                        Untuk menyimpan draf, mengunggah foto, atau mengirim hasil, gunakan menu Input Hasil Lapangan.
                    </p>
                    <p class="mt-3 text-xs text-ink-400">
                        Foto bukti disajikan melalui endpoint privat dan hanya dimuat bila Anda berwenang melihatnya.
                    </p>
                </x-ui.card>
            </aside>
        </div>
    </div>

    <x-ui.lightbox-foto />
@endsection
