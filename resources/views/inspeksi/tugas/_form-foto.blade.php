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
                    <span class="text-xs text-ink-400">
                        Maksimal {{ $maksimalFoto }} foto per hasil dan {{ $sisaKuotaFoto }} foto tersisa.
                    </span>
                </div>
            </form>
        @endif
    </x-ui.card>
@endif
