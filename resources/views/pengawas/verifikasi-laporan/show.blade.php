@extends('layouts.app')

@section('title', 'Detail Laporan ' . ($laporan->kode_laporan ?? '#' . $laporan->getKey()))
@section('breadcrumb', 'Pengawas / Verifikasi Laporan / Detail')

@section('content')
    <div class="flex flex-wrap items-start justify-between gap-3">
        <div>
            <h1 class="text-xl font-semibold">
                Laporan {{ $laporan->kode_laporan ?? ('#' . $laporan->getKey()) }}
            </h1>
            <div class="mt-2">
                <x-ui.badge variant="{{ $laporan->varianStatus() }}">
                    {{ $laporan->labelStatus() }}
                </x-ui.badge>
            </div>
        </div>

        <div class="flex flex-wrap gap-2">
            <a href="{{ route('pengawas.verifikasi-laporan.index') }}" class="btn-secondary">Kembali</a>
            @if ($laporan->status_laporan === \App\Enums\StatusLaporan::DIVERIFIKASI->value)
                <a href="{{ route('pengawas.penugasan.create', $laporan) }}" class="btn-primary">
                    Buat Penugasan Inspeksi
                </a>
            @endif
        </div>
    </div>

    @if (session('status'))
        <x-ui.card class="mt-4 border-emerald-300 bg-emerald-50 p-4 text-sm text-emerald-900">
            {{ session('status') }}
        </x-ui.card>
    @endif

    @if ($errors->any())
        <x-ui.card class="mt-4 border-rose-300 bg-rose-50 p-4 text-sm text-rose-900">
            <ul class="list-disc pl-5">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </x-ui.card>
    @endif

    <x-ui.card class="mt-4 p-5">
        <dl class="grid gap-x-6 gap-y-4 text-sm sm:grid-cols-2">
            <div>
                <dt class="text-xs font-semibold uppercase tracking-[0.08em] text-ink-400">Kategori</dt>
                <dd class="mt-1">{{ $laporan->labelKategori() }}</dd>
            </div>
            <div>
                <dt class="text-xs font-semibold uppercase tracking-[0.08em] text-ink-400">Waktu kejadian</dt>
                <dd class="mt-1">{{ $laporan->insiden_pada?->translatedFormat('d M Y H:i') ?? '—' }}</dd>
            </div>
            <div>
                <dt class="text-xs font-semibold uppercase tracking-[0.08em] text-ink-400">Wilayah</dt>
                <dd class="mt-1">{{ $laporan->wilayah?->nama_wilayah ?? '—' }}</dd>
            </div>
            <div>
                <dt class="text-xs font-semibold uppercase tracking-[0.08em] text-ink-400">Kawasan</dt>
                <dd class="mt-1">{{ $laporan->kawasan?->nama_kawasan ?? '—' }}</dd>
            </div>
            <div class="sm:col-span-2">
                <dt class="text-xs font-semibold uppercase tracking-[0.08em] text-ink-400">Deskripsi</dt>
                <dd class="mt-1 whitespace-pre-line">{{ $laporan->deskripsi ?? '—' }}</dd>
            </div>
        </dl>
    </x-ui.card>

    @php
        $directMedia = method_exists($laporan, 'berkasMedia') ? ($laporan->berkasMedia ?? collect()) : collect();
        $revisiMedia = ($laporan->revisi ?? collect())
            ->flatMap(fn ($rev) => $rev->berkasMedia ?? collect());
        $mediaList = $directMedia->concat($revisiMedia)->unique('berkas_media_id');
    @endphp

    <x-ui.card class="mt-4 p-5">
        <h2 class="text-base font-semibold">Bukti Foto &amp; Video</h2>

        @if ($mediaList->isEmpty())
            <p class="mt-2 text-sm text-ink-500">Tidak ada foto atau video terlampir pada laporan ini.</p>
        @else
            <div class="mt-3 grid gap-4 sm:grid-cols-2">
                @foreach ($mediaList as $item)
                    @php
                        $key = (string) ($item->kunci_penyimpanan ?? '');
                        $url = $key !== ''
                            ? (str_starts_with($key, ['http://', 'https://'])
                                ? $key
                                : \Illuminate\Support\Facades\Storage::url($key))
                            : null;
                        $isVideo = method_exists($item, 'isVideo')
                            ? $item->isVideo()
                            : str_starts_with((string) $item->tipe_mime, 'video/');
                        $isFoto = method_exists($item, 'isFoto')
                            ? $item->isFoto()
                            : str_starts_with((string) $item->tipe_mime, 'image/');
                    @endphp

                    <div class="rounded border p-3">
                        <p class="mb-2 text-sm font-medium">{{ $item->nama_file_asli ?? 'Lampiran' }}</p>

                        @if ($url && $isVideo)
                            <video controls preload="metadata" class="max-h-80 w-full rounded">
                                <source src="{{ $url }}" type="{{ $item->tipe_mime ?: 'video/mp4' }}">
                                Browser Anda tidak mendukung pemutar video.
                            </video>
                        @elseif ($url && $isFoto)
                            <a href="{{ $url }}" target="_blank" rel="noopener">
                                <img src="{{ $url }}" alt="{{ $item->nama_file_asli ?? 'Bukti laporan' }}" class="max-h-80 w-full rounded object-cover">
                            </a>
                        @elseif ($url)
                            <a href="{{ $url }}" target="_blank" rel="noopener" class="text-sm underline">
                                Lihat / Unduh Berkas
                            </a>
                        @else
                            <p class="text-sm text-ink-500">Berkas tidak tersedia.</p>
                        @endif
                    </div>
                @endforeach
            </div>
        @endif
    </x-ui.card>

    @if ($laporan->status_laporan === \App\Enums\StatusLaporan::MENUNGGU_VERIFIKASI->value)
        <x-ui.card class="mt-4 p-5">
            <h2 class="text-base font-semibold">Keputusan Verifikasi & Triase</h2>
            <p class="mt-1 text-sm text-ink-500">
                Catatan wajib diisi minimal 5 karakter untuk mengembalikan atau menolak laporan.
            </p>

            <div class="mt-4 grid gap-4 lg:grid-cols-3">
                <form method="POST" action="{{ route('pengawas.verifikasi-laporan.verifikasi', $laporan) }}" class="space-y-3 rounded border p-4">
                    @csrf
                    <h3 class="font-medium">Verifikasi (Valid)</h3>
                    <div>
                        <label class="block text-xs font-semibold uppercase text-ink-400">Tingkat urgensi</label>
                        <select name="tingkat_urgensi" class="mt-1 w-full rounded border px-3 py-2 text-sm">
                            <option value="">— Pilih —</option>
                            <option value="RENDAH">Rendah</option>
                            <option value="SEDANG">Sedang</option>
                            <option value="TINGGI">Tinggi</option>
                            <option value="KRITIS">Kritis</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold uppercase text-ink-400">Catatan (opsional)</label>
                        <textarea name="catatan" rows="3" class="mt-1 w-full rounded border px-3 py-2 text-sm"></textarea>
                    </div>
                    <button type="submit" class="btn-primary w-full">Verifikasi Laporan</button>
                </form>

                <form method="POST" action="{{ route('pengawas.verifikasi-laporan.kembalikan', $laporan) }}" class="space-y-3 rounded border p-4">
                    @csrf
                    <h3 class="font-medium">Kembalikan (Revisi)</h3>
                    <div>
                        <label class="block text-xs font-semibold uppercase text-ink-400">Catatan perbaikan *</label>
                        <textarea name="catatan" rows="4" required class="mt-1 w-full rounded border px-3 py-2 text-sm"></textarea>
                    </div>
                    <button type="submit" class="btn-secondary w-full">Kembalikan ke Pelapor</button>
                </form>

                <form method="POST" action="{{ route('pengawas.verifikasi-laporan.tolak', $laporan) }}" class="space-y-3 rounded border p-4">
                    @csrf
                    <h3 class="font-medium">Tolak Laporan</h3>
                    <div>
                        <label class="block text-xs font-semibold uppercase text-ink-400">Alasan penolakan *</label>
                        <textarea name="catatan" rows="4" required class="mt-1 w-full rounded border px-3 py-2 text-sm"></textarea>
                    </div>
                    <button type="submit" class="btn-danger w-full">Tolak Laporan</button>
                </form>
            </div>
        </x-ui.card>
    @endif

    <x-ui.card class="mt-4 p-5">
        <h2 class="text-base font-semibold">Riwayat Peristiwa</h2>
        <ul class="mt-3 divide-y text-sm">
            @forelse ($laporan->peristiwa as $peristiwa)
                <li class="py-2.5">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <span class="font-medium">
                            {{ $peristiwa->jenis_peristiwa }}
                            @if ($peristiwa->status_lama || $peristiwa->status_baru)
                                <span class="text-xs font-normal text-ink-400">
                                    ({{ $peristiwa->status_lama ?? '—' }} → {{ $peristiwa->status_baru ?? '—' }})
                                </span>
                            @endif
                        </span>
                        <span class="text-xs text-ink-400">
                            {{ optional($peristiwa->terjadi_pada)->format('d M Y H:i') ?? '—' }}
                        </span>
                    </div>
                    @if ($peristiwa->catatan_peristiwa)
                        <p class="mt-1 text-ink-500">{{ $peristiwa->catatan_peristiwa }}</p>
                    @endif
                </li>
            @empty
                <li class="py-2.5 text-ink-500">Belum ada peristiwa tercatat.</li>
            @endforelse
        </ul>
    </x-ui.card>
@endsection