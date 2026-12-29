@extends('layouts.app')

@section('title', 'Detail Hasil Inspeksi #'.$tugas->tugas_inspeksi_id.' - RimbaWatch')
@section('breadcrumb', 'Inspeksi / Hasil Inspeksi #'.$tugas->tugas_inspeksi_id)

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

        $statusHasilTerbaru = $hasilTerbaru?->statusHasilEnum();
        $varianHasilTerbaru = match ($statusHasilTerbaru) {
            \App\Enums\StatusHasilInspeksi::DRAFT => 'warning',
            \App\Enums\StatusHasilInspeksi::SUBMITTED => 'success',
            default => 'neutral',
        };
        $koordinatTerbaru = $hasilTerbaru?->koordinat();
        $kelasTerbaru = $hasilTerbaru
            ? \App\Enums\KelasKeyakinan::dariNilai($hasilTerbaru->getRawOriginal('kelas_keyakinan'))
            : null;

        $adalahPetugas = auth()->user()?->isPetugasLapangan() ?? false;
        $tautanKembali = $adalahPetugas
            ? route('petugas.tugas.index')
            : route('inspeksi.tugas.index');
    @endphp

    <div class="space-y-6">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
            <div class="min-w-0">
                <p class="text-xs font-semibold uppercase tracking-[0.16em] text-rimba-600">Inspeksi Lapangan</p>
                <h1 class="mt-2 text-2xl font-bold tracking-tight text-ink-900">Detail Hasil Inspeksi</h1>

                <div class="mt-3 flex flex-wrap items-center gap-x-6 gap-y-2 text-sm text-ink-500">
                    <span>
                        <span class="text-ink-400">Nomor tugas</span>
                        <span class="ml-1 font-mono font-semibold text-ink-900">#{{ $tugas->tugas_inspeksi_id }}</span>
                    </span>
                    <span>
                        <span class="text-ink-400">Kode laporan</span>
                        <span class="ml-1 font-mono font-semibold text-ink-900">{{ $tugas->laporan?->kode_laporan ?? '—' }}</span>
                    </span>
                    <span class="inline-flex items-center gap-2">
                        <span class="text-ink-400">Status tugas</span>
                        <x-ui.badge :variant="$varianStatusTugas">{{ $labelStatusTugas }}</x-ui.badge>
                    </span>
                </div>
            </div>

            <div class="flex shrink-0 flex-wrap items-center gap-2">
                @if ($adalahPetugas)
                    <a href="{{ route('petugas.tugas.show', $tugas->tugas_inspeksi_id) }}" class="btn-secondary whitespace-nowrap">
                        Detail Surat Tugas
                    </a>
                @endif

                <a href="{{ $tautanKembali }}" class="btn-secondary shrink-0 whitespace-nowrap">
                    <svg class="h-4 w-4" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M12 5 7 10l5 5" />
                    </svg>
                    Kembali ke Daftar Tugas
                </a>
            </div>
        </div>

        <x-ui.card class="overflow-hidden">
            <div class="border-b border-line px-6 py-5">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <h2 class="text-lg font-semibold text-ink-900">Hasil Inspeksi Terbaru</h2>
                        <p class="mt-1 text-xs text-ink-400">
                            Hasil pemeriksaan lapangan terbaru yang tercatat untuk tugas ini.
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
            </div>

            @if (! $hasilTerbaru)
                <div class="px-6 py-12 text-center">
                    <span class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-rimba-50 text-rimba-600">
                        <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                  d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4" />
                        </svg>
                    </span>
                    <p class="mt-3 text-sm font-semibold text-ink-900">Belum ada hasil inspeksi</p>
                    <p class="mx-auto mt-1 max-w-md text-sm text-ink-400">
                        Hasil pemeriksaan lapangan akan tampil di sini setelah petugas menyimpan hasil inspeksi.
                    </p>
                    <p class="mt-2 text-xs text-ink-400">Belum ada riwayat hasil inspeksi untuk tugas ini.</p>
                </div>
            @else
                <div class="p-6">
                    @if ($statusHasilTerbaru === \App\Enums\StatusHasilInspeksi::DRAFT)
                        <div class="mb-6 rounded-xl border border-line bg-amber-soft px-4 py-3 text-sm text-amber-ink">
                            <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                                <div class="min-w-0">
                                    <p class="font-semibold">Hasil sementara (draf)</p>
                                    <p class="mt-0.5 text-xs">
                                        Hasil ini masih berupa draf dan belum dikirim.
                                    </p>
                                </div>

                                @can('update', $hasilTerbaru)
                                    <a href="{{ route('inspeksi.tugas.form', $tugas) }}" class="btn-secondary inline-flex w-full shrink-0 items-center justify-center gap-1.5 whitespace-nowrap border-rimba-600 text-rimba-700 hover:bg-rimba-50 sm:w-auto">
                                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16.862 4.487l1.687-1.688a1.875 1.875 0 112.652 2.652L10.582 16.07a4.5 4.5 0 01-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 011.13-1.897l8.932-8.931zm0 0L19.5 7.125M18 14v4.75A2.25 2.25 0 0115.75 21H5.25A2.25 2.25 0 013 18.75V8.25A2.25 2.25 0 015.25 6H10" />
                                        </svg>
                                        Lanjutkan Draf
                                    </a>
                                @endcan
                            </div>
                        </div>
                    @endif

                    <dl class="grid gap-x-6 gap-y-5 sm:grid-cols-2">
                        <div>
                            <dt class="text-xs font-medium uppercase tracking-wide text-ink-400">Diinspeksi oleh</dt>
                            <dd class="mt-1 text-sm text-ink-700">{{ $hasilTerbaru->petugas?->nama_lengkap ?? '—' }}</dd>
                        </div>

                        <div>
                            <dt class="text-xs font-medium uppercase tracking-wide text-ink-400">Waktu inspeksi</dt>
                            <dd class="mt-1 text-sm text-ink-700">
                                {{ \App\Support\WaktuInspeksi::label($hasilTerbaru->diinspeksi_pada, 'd M Y • H:i', '—') }}
                            </dd>
                        </div>

                        <div>
                            <dt class="text-xs font-medium uppercase tracking-wide text-ink-400">Klasifikasi kepastian</dt>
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
                    </dl>

                    <div class="mt-6 space-y-5 border-t border-line pt-5">
                        <div>
                            <h3 class="text-xs font-semibold uppercase tracking-wide text-ink-400">Temuan</h3>
                            @if (filled($hasilTerbaru->temuan))
                                <p class="mt-2 whitespace-pre-line text-sm leading-relaxed text-ink-700">{{ $hasilTerbaru->temuan }}</p>
                            @else
                                <p class="mt-2 text-sm text-ink-400">—</p>
                            @endif
                        </div>

                        <div class="grid gap-5 sm:grid-cols-2">
                            <div>
                                <h3 class="text-xs font-semibold uppercase tracking-wide text-ink-400">Interpretasi</h3>
                                @if (filled($hasilTerbaru->interpretasi))
                                    <p class="mt-2 whitespace-pre-line text-sm leading-relaxed text-ink-700">{{ $hasilTerbaru->interpretasi }}</p>
                                @else
                                    <p class="mt-2 text-sm text-ink-400">—</p>
                                @endif
                            </div>

                            <div>
                                <h3 class="text-xs font-semibold uppercase tracking-wide text-ink-400">Rekomendasi</h3>
                                @if (filled($hasilTerbaru->rekomendasi))
                                    <p class="mt-2 whitespace-pre-line text-sm leading-relaxed text-ink-700">{{ $hasilTerbaru->rekomendasi }}</p>
                                @else
                                    <p class="mt-2 text-sm text-ink-400">—</p>
                                @endif
                            </div>
                        </div>
                    </div>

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
                </div>
            @endif
        </x-ui.card>

        @if ($riwayat->isNotEmpty())
            <x-ui.card class="overflow-hidden">
                <div class="border-b border-line px-6 py-4">
                    <h2 class="text-lg font-semibold text-ink-900">Riwayat Versi Hasil</h2>
                    <p class="mt-1 text-xs text-ink-400">
                        Versi terbaru ditampilkan lebih dulu. Halaman ini hanya untuk membaca; tidak ada revisi baru yang dibuat.
                    </p>
                </div>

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
                                    {{ \App\Support\WaktuInspeksi::label($versi->diinspeksi_pada) }}
                                    · {{ $versi->petugas?->nama_lengkap ?? 'Petugas tidak tersedia' }}
                                </p>
                            </div>

                            <span class="text-xs text-ink-500">
                                {{ (int) $versi->jumlah_foto }} foto
                            </span>
                        </li>
                    @endforeach
                </ul>
            </x-ui.card>
        @endif
    </div>

    <x-ui.lightbox-foto />
@endsection
