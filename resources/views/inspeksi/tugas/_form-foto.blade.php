@php
    $hasilTerbaru ??= null;
    $bolehUnggahFoto ??= false;
    $bolehSimpanDraf ??= false;

    $maksimalFoto = \App\Services\HasilInspeksiService::MAKSIMAL_FOTO;
    $jumlahFotoTerbaru = (int) ($hasilTerbaru?->jumlah_foto ?? 0);
    $sisaKuotaFoto = max(0, $maksimalFoto - $jumlahFotoTerbaru);

    $kelasLabel = 'mb-1.5 block text-sm font-medium text-ink-700';
    $kelasDasar = 'block w-full rounded-lg border bg-white px-3.5 py-2.5 text-sm text-ink-900 outline-none transition file:mr-3 file:rounded-md file:border-0 file:bg-rimba-100 file:px-3 file:py-1.5 file:text-sm file:font-semibold file:text-rimba-700 hover:file:bg-rimba-200 focus:ring-2';
    $kelasNormal = 'border-line-strong focus:border-rimba-600 focus:ring-rimba-600/20';
    $kelasGalat = 'border-danger-ink focus:border-danger-ink focus:ring-danger-ink/20';
    $adaGalatFoto = $errors->has('foto') || $errors->has('foto.*');
@endphp

@if ($hasilTerbaru === null)
    @if ($bolehSimpanDraf)
        <x-ui.card class="p-6">
            <h2 class="text-lg font-semibold text-ink-900">Foto Bukti Inspeksi</h2>
            <div class="mt-4 rounded-xl border border-dashed border-line-strong bg-rimba-50/60 px-5 py-8 text-center">
                <p class="text-sm font-semibold text-ink-900">Belum ada hasil inspeksi</p>
                <p class="mt-1 text-sm text-ink-400">
                    Simpan draf hasil inspeksi terlebih dahulu sebelum mengunggah foto bukti.
                </p>
            </div>
        </x-ui.card>
    @endif
@elseif ($bolehUnggahFoto)
    @php
        $fotoTersimpan = collect($hasilTerbaru->berkasMedia);
    @endphp

    <x-ui.card class="p-6">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div>
                <h2 class="text-lg font-semibold text-ink-900">Foto Bukti Tersimpan</h2>
                <p class="mt-1 text-xs text-ink-400">
                    Foto yang sudah tersimpan pada draf hasil inspeksi ini. Klik foto untuk melihat ukuran lebih besar.
                </p>
            </div>

            <x-ui.badge variant="neutral">{{ $jumlahFotoTerbaru }} dari {{ $maksimalFoto }} foto</x-ui.badge>
        </div>

        @if ($fotoTersimpan->isEmpty())
            <p class="mt-4 text-sm text-ink-400">Belum ada foto bukti yang diunggah</p>
        @else
            <div class="mt-4 grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-5">
                @foreach ($fotoTersimpan as $media)
                    @can('lihatMedia', [$hasilTerbaru, $media])
                        @if ($media->isFoto())
                            @php
                                $urlMedia = route('inspeksi.tugas.hasil.media', [$tugas, $hasilTerbaru, $media]);
                                $namaBerkas = filled($media->nama_file_asli) ? $media->nama_file_asli : null;
                                $teksAlt = $namaBerkas
                                    ? 'Foto bukti inspeksi: '.$namaBerkas
                                    : 'Foto bukti inspeksi nomor '.$loop->iteration;
                            @endphp

                            <div class="min-w-0">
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
                                        class="h-24 w-full object-cover transition group-hover:scale-105 sm:h-28"
                                    >
                                </a>

                                <div class="mt-1.5 flex items-start justify-between gap-2">
                                    @if ($namaBerkas)
                                        <p class="min-w-0 truncate text-xs text-ink-600" title="{{ $namaBerkas }}">
                                            {{ $namaBerkas }}
                                        </p>
                                    @else
                                        <span></span>
                                    @endif

                                    @can('hapusFoto', [$hasilTerbaru, $media])
                                        <form
                                            method="POST"
                                            action="{{ route('inspeksi.tugas.foto.hapus', [$tugas, $hasilTerbaru, $media]) }}"
                                            onsubmit="return confirm('Hapus foto bukti ini?');"
                                            class="shrink-0"
                                        >
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="text-xs font-semibold text-danger-ink hover:underline">
                                                Hapus
                                            </button>
                                        </form>
                                    @endcan
                                </div>
                            </div>
                        @endif
                    @endcan
                @endforeach
            </div>
        @endif
    </x-ui.card>

    <x-ui.card class="p-6">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div>
                <h2 class="text-lg font-semibold text-ink-900">Unggah Foto Bukti Inspeksi</h2>
                <p class="mt-1 text-xs text-ink-400">
                    Lampirkan foto lapangan pada draf hasil inspeksi. Foto hanya dapat ditambahkan selama hasil masih draf.
                </p>
            </div>

            <x-ui.badge variant="warning">{{ $jumlahFotoTerbaru }}/{{ $maksimalFoto }} foto</x-ui.badge>
        </div>

        <p class="mt-4 text-sm text-ink-500">
            Tersimpan {{ $jumlahFotoTerbaru }} dari {{ $maksimalFoto }} foto
            · sisa kuota {{ $sisaKuotaFoto }} foto.
        </p>

        @error('foto')
            <div class="mt-4 rounded-xl border border-danger-ink/20 bg-danger-soft px-4 py-3 text-sm font-medium text-danger-ink" role="alert">
                {{ $message }}
            </div>
        @enderror

        @if ($sisaKuotaFoto === 0)
            <div class="mt-4 rounded-xl border border-line-strong bg-rimba-50/60 px-4 py-4 text-sm text-ink-600">
                Kuota foto sudah penuh ({{ $maksimalFoto }}/{{ $maksimalFoto }}). Foto tidak dapat ditambahkan lagi pada hasil ini.
            </div>
        @else
            <form
                method="POST"
                action="{{ route('inspeksi.tugas.foto', $tugas) }}"
                enctype="multipart/form-data"
                class="mt-5 space-y-4"
            >
                @csrf

                <div>
                    <label for="foto" class="{{ $kelasLabel }}">
                        Pilih foto bukti
                        <span class="text-xs font-normal text-ink-400">(bisa lebih dari satu)</span>
                    </label>
                    <input
                        type="file"
                        id="foto"
                        name="foto[]"
                        accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"
                        multiple
                        required
                        class="{{ $kelasDasar.' '.($adaGalatFoto ? $kelasGalat : $kelasNormal) }}"
                    >
                    <p class="mt-1 text-xs text-ink-400">
                        Format JPG, JPEG, PNG, atau WebP. Maksimal 5 MB per foto.
                    </p>
                    @error('foto.*')
                        <p class="mt-1.5 text-xs font-medium text-danger-ink">{{ $message }}</p>
                    @enderror
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <button type="submit" class="btn-primary">Unggah Foto</button>
                    <button type="button" data-batal-pilih-foto class="btn-secondary" hidden>
                        Batalkan Pilihan
                    </button>
                    <span class="text-xs text-ink-400">
                        Maksimal {{ $maksimalFoto }} foto per hasil dan {{ $sisaKuotaFoto }} foto tersisa.
                    </span>
                </div>
            </form>
        @endif
    </x-ui.card>
@endif

@push('scripts')
    <script>
        (() => {
            const input = document.getElementById('foto');
            const tombolBatal = document.querySelector('[data-batal-pilih-foto]');
            if (!input || !tombolBatal) return;

            const perbaruiTombol = () => {
                tombolBatal.hidden = input.files.length === 0;
            };

            input.addEventListener('change', perbaruiTombol);
            perbaruiTombol();

            tombolBatal.addEventListener('click', () => {
                input.value = '';
                input.dispatchEvent(new Event('change', { bubbles: true }));
                input.focus();
            });
        })();
    </script>
@endpush
