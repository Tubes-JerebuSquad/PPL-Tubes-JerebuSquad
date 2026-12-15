<!-- Filter rekap laporan dan ekspor CSV -->
<form method="GET" action="{{ route('pengawas.dashboard') }}" class="rounded-2xl border border-line bg-white p-5 shadow-sm">
    <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
        <h2 class="text-base font-bold text-ink-900">Filter Rekap Laporan</h2>
        <a href="{{ route('pengawas.dashboard.ekspor', request()->query()) }}"
           class="inline-flex items-center gap-2 rounded-lg bg-rimba-600 px-4 py-2 text-xs font-semibold text-white hover:bg-rimba-700">
            Ekspor CSV
        </a>
    </div>

    @if ($errors->any())
        <div class="mb-3 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-xs text-red-700" role="alert">
            <ul class="list-disc pl-4">
                @foreach ($errors->all() as $pesan)
                    <li>{{ $pesan }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-5">
        <div>
            <label for="f-wilayah" class="block text-xs font-semibold text-ink-500">Wilayah</label>
            <select id="f-wilayah" name="wilayah_id" class="mt-1 w-full rounded-lg border border-line px-3 py-2 text-sm">
                <option value="">Semua wilayah</option>
                @foreach ($opsiWilayah as $wilayah)
                    <option value="{{ $wilayah->wilayah_id }}" @selected((int) ($filter['wilayah_id'] ?? 0) === (int) $wilayah->wilayah_id)>{{ $wilayah->nama_wilayah }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="f-kategori" class="block text-xs font-semibold text-ink-500">Kategori</label>
            <select id="f-kategori" name="kategori" class="mt-1 w-full rounded-lg border border-line px-3 py-2 text-sm">
                <option value="">Semua kategori</option>
                @foreach ($opsiKategori as $kode)
                    <option value="{{ $kode }}" @selected(($filter['kategori'] ?? null) === $kode)>{{ \Illuminate\Support\Str::headline($kode) }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="f-status" class="block text-xs font-semibold text-ink-500">Status</label>
            <select id="f-status" name="status" class="mt-1 w-full rounded-lg border border-line px-3 py-2 text-sm">
                <option value="">Semua status</option>
                @foreach ($opsiStatus as $kode => $label)
                    <option value="{{ $kode }}" @selected(($filter['status'] ?? null) === $kode)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="f-dari" class="block text-xs font-semibold text-ink-500">Dari tanggal</label>
            <input id="f-dari" name="dari" type="date" value="{{ $filter['dari'] ?? '' }}" class="mt-1 w-full rounded-lg border border-line px-3 py-2 text-sm">
        </div>
        <div>
            <label for="f-sampai" class="block text-xs font-semibold text-ink-500">Sampai tanggal</label>
            <input id="f-sampai" name="sampai" type="date" value="{{ $filter['sampai'] ?? '' }}" class="mt-1 w-full rounded-lg border border-line px-3 py-2 text-sm">
        </div>
    </div>

    <div class="mt-3 flex items-center gap-3">
        <button type="submit" class="rounded-lg bg-rimba-600 px-4 py-2 text-xs font-semibold text-white hover:bg-rimba-700">Terapkan filter</button>
        <a href="{{ route('pengawas.dashboard') }}" class="text-xs font-medium text-ink-500 hover:underline">Atur ulang</a>
    </div>
</form>