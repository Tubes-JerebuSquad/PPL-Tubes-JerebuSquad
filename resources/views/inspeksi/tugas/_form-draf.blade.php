@php
    $draf ??= null;
    $koordinatDraf = $draf?->koordinat();
    $kelasDraf = $draf
        ? \App\Enums\KelasKeyakinan::dariNilai($draf->getRawOriginal('kelas_keyakinan'))
        : null;

    $kelasLabel = 'mb-1.5 block text-sm font-medium text-ink-700';
    $kelasDasar = 'field-input block w-full rounded-lg border bg-white px-3.5 py-2.5 text-sm text-ink-900 outline-none transition placeholder:text-ink-400 focus:ring-2';
    $kelasNormal = 'border-line-strong focus:border-rimba-600 focus:ring-rimba-600/20';
    $kelasGalat = 'border-danger-ink focus:border-danger-ink focus:ring-danger-ink/20';
    $kelasInput = fn (string $nama) => $kelasDasar.' '.($errors->has($nama) ? $kelasGalat : $kelasNormal);
    $formatKoordinat = fn ($nilai) => $nilai === null ? '' : number_format((float) $nilai, 6, '.', '');
@endphp

<x-ui.card class="p-6">
    <div class="flex flex-wrap items-start justify-between gap-3">
        <div>
            <h2 class="text-lg font-semibold text-ink-900">
                {{ $draf ? 'Perbarui Draf Hasil Inspeksi' : 'Buat Draf Hasil Inspeksi' }}
            </h2>
            <p class="mt-1 text-xs text-ink-400">
                Isi temuan lapangan lalu simpan sebagai draf. Draf masih dapat diubah sampai hasil dikirim.
            </p>
        </div>

        <x-ui.badge variant="warning">Draf</x-ui.badge>
    </div>

    @if (session('status'))
        <div class="mt-4 rounded-xl border border-rimba-500/30 bg-rimba-50 px-4 py-3 text-sm font-medium text-rimba-700" role="status">
            {{ session('status') }}
        </div>
    @endif

    @error('draf')
        <div class="mt-4 rounded-xl border border-danger-ink/20 bg-danger-soft px-4 py-3 text-sm font-medium text-danger-ink" role="alert">
            {{ $message }}
        </div>
    @enderror

    <form method="POST" action="{{ route('inspeksi.tugas.draf', $tugas) }}" class="mt-5 grid gap-4 sm:grid-cols-2">
        @csrf

        <div class="sm:col-span-2">
            <label for="temuan" class="{{ $kelasLabel }}">Temuan <span class="text-danger-ink">*</span></label>
            <textarea id="temuan" name="temuan" rows="4" required class="{{ $kelasInput('temuan') }}">{{ old('temuan', $draf?->temuan) }}</textarea>
            <p class="mt-1 text-xs text-ink-400">Uraikan kondisi yang ditemukan saat inspeksi lapangan.</p>
            @error('temuan')
                <p class="mt-1.5 text-xs font-medium text-danger-ink">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="kelas_keyakinan" class="{{ $kelasLabel }}">Kelas keyakinan <span class="text-danger-ink">*</span></label>
            <select id="kelas_keyakinan" name="kelas_keyakinan" required class="{{ $kelasInput('kelas_keyakinan') }}">
                <option value="">Pilih kelas keyakinan</option>
                @foreach (\App\Enums\KelasKeyakinan::cases() as $kelas)
                    <option value="{{ $kelas->value }}" @selected(old('kelas_keyakinan', $kelasDraf?->value) === $kelas->value)>
                        {{ $kelas->label() }}
                    </option>
                @endforeach
            </select>
            @error('kelas_keyakinan')
                <p class="mt-1.5 text-xs font-medium text-danger-ink">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="diinspeksi_pada" class="{{ $kelasLabel }}">Waktu inspeksi <span class="text-danger-ink">*</span></label>
            <input
                type="datetime-local"
                id="diinspeksi_pada"
                name="diinspeksi_pada"
                value="{{ old('diinspeksi_pada', $draf?->diinspeksi_pada?->format('Y-m-d\TH:i')) }}"
                required
                class="{{ $kelasInput('diinspeksi_pada') }}"
            >
            @error('diinspeksi_pada')
                <p class="mt-1.5 text-xs font-medium text-danger-ink">{{ $message }}</p>
            @enderror
        </div>

        <div class="sm:col-span-2">
            <label for="interpretasi" class="{{ $kelasLabel }}">Interpretasi <span class="text-xs font-normal text-ink-400">(opsional)</span></label>
            <textarea id="interpretasi" name="interpretasi" rows="3" class="{{ $kelasInput('interpretasi') }}">{{ old('interpretasi', $draf?->interpretasi) }}</textarea>
            @error('interpretasi')
                <p class="mt-1.5 text-xs font-medium text-danger-ink">{{ $message }}</p>
            @enderror
        </div>

        <div class="sm:col-span-2">
            <label for="rekomendasi" class="{{ $kelasLabel }}">Rekomendasi <span class="text-xs font-normal text-ink-400">(opsional)</span></label>
            <textarea id="rekomendasi" name="rekomendasi" rows="3" class="{{ $kelasInput('rekomendasi') }}">{{ old('rekomendasi', $draf?->rekomendasi) }}</textarea>
            @error('rekomendasi')
                <p class="mt-1.5 text-xs font-medium text-danger-ink">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="latitude" class="{{ $kelasLabel }}">Latitude <span class="text-xs font-normal text-ink-400">(opsional)</span></label>
            <input
                type="number"
                id="latitude"
                name="latitude"
                value="{{ old('latitude', $formatKoordinat($koordinatDraf['latitude'] ?? null)) }}"
                step="any"
                inputmode="decimal"
                placeholder="-0.789300"
                class="{{ $kelasInput('latitude') }}"
            >
            @error('latitude')
                <p class="mt-1.5 text-xs font-medium text-danger-ink">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="longitude" class="{{ $kelasLabel }}">Longitude <span class="text-xs font-normal text-ink-400">(opsional)</span></label>
            <input
                type="number"
                id="longitude"
                name="longitude"
                value="{{ old('longitude', $formatKoordinat($koordinatDraf['longitude'] ?? null)) }}"
                step="any"
                inputmode="decimal"
                placeholder="113.921300"
                class="{{ $kelasInput('longitude') }}"
            >
            @error('longitude')
                <p class="mt-1.5 text-xs font-medium text-danger-ink">{{ $message }}</p>
            @enderror
        </div>

        <div class="sm:col-span-2">
            <label for="hapus_lokasi" class="inline-flex items-center gap-2 text-sm font-medium text-ink-700">
                <input
                    type="checkbox"
                    id="hapus_lokasi"
                    name="hapus_lokasi"
                    value="1"
                    @checked((bool) old('hapus_lokasi'))
                    class="h-4 w-4 rounded border-line-strong text-rimba-600 focus:ring-rimba-600/30"
                >
                Hapus lokasi tersimpan
            </label>
            <p class="mt-1 text-xs text-ink-400">
                Centang bila koordinat lama ingin dihapus. Jangan diisi bersamaan dengan latitude/longitude.
            </p>
            @error('hapus_lokasi')
                <p class="mt-1.5 text-xs font-medium text-danger-ink">{{ $message }}</p>
            @enderror
        </div>

        <div class="flex flex-wrap items-center gap-2 sm:col-span-2">
            <button type="submit" class="btn-primary">Simpan Draf</button>
            <span class="text-xs text-ink-400">Draf tidak mengubah status tugas maupun status laporan.</span>
        </div>
    </form>
</x-ui.card>
