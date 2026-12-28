@php
    $tugas = $tugas ?? null;
    $tenggat = old('tenggat_waktu', $tugas?->tenggat_waktu ? \Illuminate\Support\Carbon::parse($tugas->tenggat_waktu)->format('Y-m-d') : '');
@endphp

<div class="space-y-4">
    <div>
        <label for="ditugaskan_kepada" class="field-label">Petugas Lapangan <span class="text-danger-ink">*</span></label>
        <select id="ditugaskan_kepada" name="ditugaskan_kepada" class="field-input" required>
            <option value="">-- Pilih petugas --</option>
            @foreach ($petugas as $p)
                <option value="{{ $p->pengguna_id }}" @selected((string) old('ditugaskan_kepada', $tugas?->ditugaskan_kepada) === (string) $p->pengguna_id)>{{ $p->nama_lengkap }}</option>
            @endforeach
        </select>
        @error('ditugaskan_kepada') <p class="mt-1 text-xs text-danger-ink">{{ $message }}</p> @enderror
    </div>

    <div class="grid gap-4 sm:grid-cols-2">
        <div>
            <label for="prioritas" class="field-label">Prioritas <span class="text-danger-ink">*</span></label>
            <select id="prioritas" name="prioritas" class="field-input" required>
                @foreach (\App\Support\PenugasanInspeksi::PRIORITAS as $nilai => $label)
                    <option value="{{ $nilai }}" @selected(old('prioritas', $tugas?->prioritas ?? 'SEDANG') === $nilai)>{{ $label }}</option>
                @endforeach
            </select>
            @error('prioritas') <p class="mt-1 text-xs text-danger-ink">{{ $message }}</p> @enderror
        </div>
        <div>
            <label for="tenggat_waktu" class="field-label">Tenggat</label>
            <input id="tenggat_waktu" type="date" name="tenggat_waktu" value="{{ $tenggat }}" class="field-input">
            @error('tenggat_waktu') <p class="mt-1 text-xs text-danger-ink">{{ $message }}</p> @enderror
        </div>
    </div>

    <div>
        <label for="jenis_tindak_lanjut" class="field-label">Jenis tindak lanjut</label>
        <input id="jenis_tindak_lanjut" type="text" name="jenis_tindak_lanjut" maxlength="100" value="{{ old('jenis_tindak_lanjut', $tugas?->jenis_tindak_lanjut) }}" class="field-input" placeholder="Contoh: Verifikasi lapangan, Patroli, Penindakan">
        @error('jenis_tindak_lanjut') <p class="mt-1 text-xs text-danger-ink">{{ $message }}</p> @enderror
    </div>

    <div>
        <label for="instruksi" class="field-label">Instruksi untuk petugas</label>
        <textarea id="instruksi" name="instruksi" rows="4" maxlength="2000" class="field-input">{{ old('instruksi', $tugas?->instruksi) }}</textarea>
        @error('instruksi') <p class="mt-1 text-xs text-danger-ink">{{ $message }}</p> @enderror
    </div>
</div>