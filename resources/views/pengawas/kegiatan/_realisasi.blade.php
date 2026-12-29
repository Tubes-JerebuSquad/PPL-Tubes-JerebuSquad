@php
    $riwayat = $kegiatan->hasilKegiatan;
    $terakhir = $riwayat->first();
    $bolehCatat = in_array($kegiatan->status_kegiatan, [\App\Enums\StatusKegiatan::DITERBITKAN, \App\Enums\StatusKegiatan::BERLANGSUNG], true);
    $bolehSelesai = $kegiatan->status_kegiatan === \App\Enums\StatusKegiatan::BERLANGSUNG && $riwayat->isNotEmpty();
    $kelas = 'field-input mt-1.5 block w-full rounded-lg border border-line-strong bg-white px-3.5 py-2.5 text-sm text-ink-900';
    $angka = [
        'area_terealisasi' => 'Luas area terealisasi',
        'kuantitas_terealisasi' => 'Kuantitas terealisasi',
        'jumlah_pohon' => 'Jumlah pohon',
        'tingkat_kelangsungan_hidup' => 'Kelangsungan hidup (%)',
    ];
@endphp

@if ($bolehCatat)
    <x-ui.card class="mt-4 p-5">
        <h2 class="font-semibold">Catat Realisasi</h2>
        <p class="text-sm opacity-70">Isi total sampai saat ini. Kosongkan yang belum diukur.</p>

        @if ($errors->any())
            <ul class="mt-2 text-xs font-medium text-danger-ink">
                @foreach ($errors->all() as $galat)
                    <li>{{ $galat }}</li>
                @endforeach
            </ul>
        @endif

        <form method="POST" action="{{ route('pengawas.kegiatan.realisasi.store', $kegiatan) }}" class="mt-3 grid gap-4 text-sm sm:grid-cols-2">
            @csrf
            <label>Tanggal realisasi
                <input type="date" name="tanggal_realisasi" value="{{ old('tanggal_realisasi', today()->format('Y-m-d')) }}" required class="{{ $kelas }}">
            </label>
            <label>Status pengukuran
                <select name="status_pengukuran" required class="{{ $kelas }}">
                    @foreach (['TERUKUR' => 'Terukur', 'SEBAGIAN' => 'Sebagian', 'BELUM_DIUKUR' => 'Belum diukur'] as $nilai => $label)
                        <option value="{{ $nilai }}" @selected(old('status_pengukuran') === $nilai)>{{ $label }}</option>
                    @endforeach
                </select>
            </label>
            @foreach ($angka as $nama => $label)
                <label>{{ $label }}
                    <input type="number" step="{{ $nama === 'jumlah_pohon' ? '1' : '0.01' }}" min="0" name="{{ $nama }}" value="{{ old($nama, $terakhir?->{$nama}) }}" class="{{ $kelas }}">
                </label>
            @endforeach
            <label>Satuan kuantitas
                <input type="text" name="satuan_kuantitas" maxlength="50" value="{{ old('satuan_kuantitas', $terakhir?->satuan_kuantitas) }}" class="{{ $kelas }}">
            </label>
            <label class="sm:col-span-2">Catatan tindak lanjut
                <textarea name="catatan_tindak_lanjut" rows="3" class="{{ $kelas }}">{{ old('catatan_tindak_lanjut') }}</textarea>
            </label>
            <div><button type="submit" class="btn-primary">Simpan Realisasi</button></div>
        </form>
    </x-ui.card>
@endif

@if ($bolehSelesai)
    <x-ui.card class="mt-4 p-5">
        <h2 class="font-semibold">Selesaikan Kegiatan</h2>
        <p class="text-sm opacity-70">Setelah ditandai selesai, realisasi baru tidak dapat lagi dicatat.</p>
        <form method="POST" action="{{ route('pengawas.kegiatan.selesai', $kegiatan) }}" class="mt-3">
            @csrf
            @method('PATCH')
            <button type="submit" class="btn-secondary" onclick="return confirm('Tandai kegiatan ini sebagai selesai?')">
                Tandai Selesai
            </button>
        </form>
    </x-ui.card>
@elseif ($kegiatan->status_kegiatan === \App\Enums\StatusKegiatan::SELESAI)
    <x-ui.card class="mt-4 p-5">
        <p class="text-sm opacity-70">Kegiatan sudah ditandai selesai. Pencatatan realisasi baru dikunci.</p>
    </x-ui.card>
@endif

<x-ui.card class="mt-4 overflow-x-auto p-5">
    <h2 class="font-semibold">Riwayat Pemantauan</h2>
    <table class="mt-3 w-full text-left text-sm">
        <thead>
            <tr><th>Versi</th><th>Tanggal</th><th>Area</th><th>Kuantitas</th><th>Pohon</th><th>Hidup (%)</th><th>Catatan</th></tr>
        </thead>
        <tbody>
            @forelse ($riwayat as $hasil)
                <tr>
                    <td>{{ $hasil->nomor_versi }}</td>
                    <td>{{ $hasil->tanggal_realisasi->translatedFormat('d M Y') }}</td>
                    <td>{{ $hasil->area_terealisasi ?? '—' }}</td>
                    <td>{{ $hasil->kuantitas_terealisasi ?? '—' }} {{ $hasil->satuan_kuantitas }}</td>
                    <td>{{ $hasil->jumlah_pohon ?? '—' }}</td>
                    <td>{{ $hasil->tingkat_kelangsungan_hidup ?? '—' }}</td>
                    <td>{{ $hasil->catatan_tindak_lanjut ?? '—' }}</td>
                </tr>
            @empty
                <tr><td colspan="7">Belum ada realisasi.</td></tr>
            @endforelse
        </tbody>
    </table>
</x-ui.card>