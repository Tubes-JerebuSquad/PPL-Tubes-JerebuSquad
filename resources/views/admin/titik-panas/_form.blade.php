@php
    $titikPanas ??= null;
    $koordinat ??= ['latitude' => null, 'longitude' => null];
    $daftarSumber ??= collect();
    $sedangDiubah = $titikPanas !== null;

    $sumberTerpilih = old('sumber_id', $titikPanas?->sumber_id);
    $sumberTerpilih = is_numeric($sumberTerpilih) ? (int) $sumberTerpilih : null;

    $nilaiLat = old('latitude', $koordinat['latitude'] !== null ? number_format((float) $koordinat['latitude'], 6, '.', '') : '');
    $nilaiLng = old('longitude', $koordinat['longitude'] !== null ? number_format((float) $koordinat['longitude'], 6, '.', '') : '');

    $nilaiTerdeteksi = old(
        'terdeteksi_pada',
        $titikPanas?->terdeteksi_pada?->format('Y-m-d\TH:i') ?? now('UTC')->format('Y-m-d\TH:i'),
    );

    $nilaiAtribut = old(
        'atribut_titik_panas',
        is_array($titikPanas?->atribut_titik_panas)
            ? json_encode($titikPanas->atribut_titik_panas, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)
            : '',
    );

    $kelasLabel = 'mb-1.5 block text-sm font-medium text-ink-700';
    $kelasDasarInput = 'block w-full rounded-lg border bg-white px-3.5 py-2.5 text-sm text-ink-900 outline-none transition placeholder:text-ink-400 focus:ring-2';
    $kelasInputNormal = 'border-line-strong focus:border-rimba-600 focus:ring-rimba-600/20';
    $kelasInputGalat = 'border-danger-ink focus:border-danger-ink focus:ring-danger-ink/20';
@endphp

@push('styles')
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
@endpush

<div class="mb-5 flex items-start gap-3 rounded-xl border border-amber-ink/25 bg-amber-soft px-4 py-3 text-xs text-amber-ink" role="note">
    <svg class="mt-0.5 h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
        <path d="M12 9v4m0 4h.01" />
        <path d="M10.29 3.86 1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0Z" />
    </svg>
    <span>
        <strong>Indikasi Awal:</strong> Titik panas yang dicatat merupakan indikasi pemeriksaan anomali suhu, bukan konfirmasi otomatis kejadian kebakaran.
    </span>
</div>

<form method="POST"
      action="{{ $sedangDiubah ? route('admin.titik-panas.update', $titikPanas) : route('admin.titik-panas.store') }}"
      class="grid gap-5 sm:grid-cols-2">
    @csrf
    @if ($sedangDiubah)
        @method('PUT')
    @endif

    <div class="sm:col-span-2">
        <label for="sumber_id" class="{{ $kelasLabel }}">Sumber Data <span class="text-danger-ink">*</span></label>
        <select id="sumber_id" name="sumber_id" required
                @class([
                    'field-input',
                    $kelasDasarInput,
                    $errors->has('sumber_id') ? $kelasInputGalat : $kelasInputNormal,
                ])
                @error('sumber_id') aria-invalid="true" aria-describedby="sumber_id-error" @enderror>
            <option value="">Pilih sumber data aktif</option>
            @foreach ($daftarSumber as $sumber)
                <option value="{{ $sumber->sumber_id }}" @selected($sumberTerpilih === (int) $sumber->sumber_id)>
                    {{ $sumber->nama_sumber }} ({{ $sumber->kode_crs }}){{ $sumber->is_aktif ? '' : ' — Nonaktif' }}
                </option>
            @endforeach
        </select>
        @if ($daftarSumber->isEmpty())
            <p class="mt-1.5 text-xs text-danger-ink">
                Belum ada sumber data aktif. Aktifkan terlebih dahulu melalui menu
                <a href="{{ route('katalog.sumber-data.index') }}" class="font-semibold underline">Sumber Data</a>.
            </p>
        @endif
        @error('sumber_id')
            <p id="sumber_id-error" class="mt-1.5 text-xs font-medium text-danger-ink">{{ $message }}</p>
        @enderror
    </div>

    {{-- Map Picker Leaflet + Input Koordinat --}}
    <div class="sm:col-span-2 rounded-xl border border-line bg-rimba-50/40 p-4">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div>
                <h2 class="text-sm font-semibold text-ink-900">Lokasi Titik Panas (Map Picker) <span class="text-danger-ink">*</span></h2>
                <p class="mt-0.5 text-xs text-ink-500">
                    Klik pada peta untuk memilih titik lokasi atau masukkan koordinat Latitude &amp; Longitude (WGS 84 / EPSG:4326) secara manual.
                </p>
            </div>
            <div class="flex flex-wrap gap-2">
                <button type="button" id="btn-gps-hotspot" class="btn-secondary px-3 py-1.5 text-xs">
                    Gunakan GPS
                </button>
                <button type="button" id="btn-reset-peta-hotspot" class="btn-secondary px-3 py-1.5 text-xs">
                    Pusatkan ke Cianjur
                </button>
            </div>
        </div>

        <div id="hotspot-map-picker" class="mt-3 h-72 w-full rounded-xl border border-line bg-white z-0"></div>

        <div class="mt-4 grid gap-4 sm:grid-cols-2">
            <div>
                <label for="latitude" class="{{ $kelasLabel }}">Latitude (-90 s.d. 90) <span class="text-danger-ink">*</span></label>
                <input type="number" id="latitude" name="latitude"
                       value="{{ $nilaiLat }}"
                       step="any" min="-90" max="90" required placeholder="-6.785000"
                       @class([
                           'field-input font-mono',
                           $kelasDasarInput,
                           $errors->has('latitude') ? $kelasInputGalat : $kelasInputNormal,
                       ])
                       @error('latitude') aria-invalid="true" aria-describedby="latitude-error" @enderror>
                @error('latitude')
                    <p id="latitude-error" class="mt-1.5 text-xs font-medium text-danger-ink">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="longitude" class="{{ $kelasLabel }}">Longitude (-180 s.d. 180) <span class="text-danger-ink">*</span></label>
                <input type="number" id="longitude" name="longitude"
                       value="{{ $nilaiLng }}"
                       step="any" min="-180" max="180" required placeholder="107.125000"
                       @class([
                           'field-input font-mono',
                           $kelasDasarInput,
                           $errors->has('longitude') ? $kelasInputGalat : $kelasInputNormal,
                       ])
                       @error('longitude') aria-invalid="true" aria-describedby="longitude-error" @enderror>
                @error('longitude')
                    <p id="longitude-error" class="mt-1.5 text-xs font-medium text-danger-ink">{{ $message }}</p>
                @enderror
            </div>
        </div>
    </div>

    <div>
        <label for="terdeteksi_pada" class="{{ $kelasLabel }}">Waktu Deteksi (UTC)</label>
        <input type="datetime-local" id="terdeteksi_pada" name="terdeteksi_pada"
               value="{{ $nilaiTerdeteksi }}"
               @class([
                   'field-input',
                   $kelasDasarInput,
                   $errors->has('terdeteksi_pada') ? $kelasInputGalat : $kelasInputNormal,
               ])
               @error('terdeteksi_pada') aria-invalid="true" aria-describedby="terdeteksi_pada-error" @enderror>
        @error('terdeteksi_pada')
            <p id="terdeteksi_pada-error" class="mt-1.5 text-xs font-medium text-danger-ink">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="nilai_keyakinan" class="{{ $kelasLabel }}">Nilai Keyakinan (opsional, maks 999.999)</label>
        <input type="number" id="nilai_keyakinan" name="nilai_keyakinan"
               value="{{ old('nilai_keyakin', $titikPanas?->nilai_keyakinan) }}"
               step="0.001" min="0" max="999.999" placeholder="Contoh: 85.500"
               @class([
                   'field-input font-mono',
                   $kelasDasarInput,
                   $errors->has('nilai_keyakinan') ? $kelasInputGalat : $kelasInputNormal,
               ])
               @error('nilai_keyakinan') aria-invalid="true" aria-describedby="nilai_keyakinan-error" @enderror>
        @error('nilai_keyakinan')
            <p id="nilai_keyakinan-error" class="mt-1.5 text-xs font-medium text-danger-ink">{{ $message }}</p>
        @enderror
    </div>

    <div class="sm:col-span-2">
        <label for="id_rekaman_eksternal" class="{{ $kelasLabel }}">ID Rekaman Eksternal (opsional)</label>
        <input type="text" id="id_rekaman_eksternal" name="id_rekaman_eksternal"
               value="{{ old('id_rekaman_eksternal', $titikPanas?->id_rekaman_eksternal) }}"
               maxlength="200" placeholder="Contoh: FIRMS-VIIRS-20261209-001"
               @class([
                   'field-input font-mono',
                   $kelasDasarInput,
                   $errors->has('id_rekaman_eksternal') ? $kelasInputGalat : $kelasInputNormal,
               ])
               @error('id_rekaman_eksternal') aria-invalid="true" aria-describedby="id_rekaman_eksternal-error" @enderror>
        <p class="mt-1 text-xs text-ink-400">Kombinasi sumber data dan ID rekaman eksternal tidak boleh duplikat jika diisi.</p>
        @error('id_rekaman_eksternal')
            <p id="id_rekaman_eksternal-error" class="mt-1.5 text-xs font-medium text-danger-ink">{{ $message }}</p>
        @enderror
    </div>

    <div class="sm:col-span-2">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <label for="atribut_titik_panas" class="{{ $kelasLabel }}">Atribut Tambahan JSON (opsional)</label>
            <button type="button" id="btn-templat-json" class="text-xs font-semibold text-rimba-600 hover:text-rimba-700 hover:underline">
                Isi contoh JSON
            </button>
        </div>
        <textarea id="atribut_titik_panas" name="atribut_titik_panas" rows="4"
                  placeholder='{"satelit": "VIIRS", "wilayah": "Kab. Cianjur", "catatan": "Asap terpantau"}'
                  @class([
                      'field-input font-mono text-xs resize-y',
                      $kelasDasarInput,
                      $errors->has('atribut_titik_panas') ? $kelasInputGalat : $kelasInputNormal,
                  ])
                  @error('atribut_titik_panas') aria-invalid="true" aria-describedby="atribut_titik_panas-error" @enderror>{{ $nilaiAtribut }}</textarea>
        <p id="status-json-preview" class="mt-1 text-xs text-ink-400">Biarkan kosong atau masukkan objek JSON yang valid.</p>
        @error('atribut_titik_panas')
            <p id="atribut_titik_panas-error" class="mt-1.5 text-xs font-medium text-danger-ink">{{ $message }}</p>
        @enderror
    </div>

    <div class="flex flex-wrap gap-2 sm:col-span-2 pt-2">
        <button type="submit" class="btn-primary">
            {{ $sedangDiubah ? 'Simpan Perubahan' : 'Simpan' }}
        </button>
        <a href="{{ route('admin.titik-panas.index') }}" class="btn-secondary">Batal</a>
    </div>
</form>

@push('scripts')
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const mapEl = document.getElementById('hotspot-map-picker');
            const latInput = document.getElementById('latitude');
            const lngInput = document.getElementById('longitude');
            const btnGps = document.getElementById('btn-gps-hotspot');
            const btnReset = document.getElementById('btn-reset-peta-hotspot');
            const jsonArea = document.getElementById('atribut_titik_panas');
            const jsonPreview = document.getElementById('status-json-preview');
            const btnTemplate = document.getElementById('btn-templat-json');

            const defaultLat = -6.785;
            const defaultLng = 107.125;

            const parsedLat = parseFloat(latInput.value);
            const parsedLng = parseFloat(lngInput.value);
            const hasInitial = Number.isFinite(parsedLat) && Number.isFinite(parsedLng)
                && parsedLat >= -90 && parsedLat <= 90 && parsedLng >= -180 && parsedLng <= 180;

            if (mapEl && typeof L !== 'undefined') {
                const map = L.map(mapEl).setView(
                    hasInitial ? [parsedLat, parsedLng] : [defaultLat, defaultLng],
                    hasInitial ? 13 : 11
                );

                L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                    attribution: '&copy; OpenStreetMap contributors',
                    maxZoom: 19
                }).addTo(map);

                let marker = null;

                const placeMarker = (lat, lng, pan = false) => {
                    if (!Number.isFinite(lat) || !Number.isFinite(lng)) return;
                    if (marker) {
                        marker.setLatLng([lat, lng]);
                    } else {
                        marker = L.circleMarker([lat, lng], {
                            radius: 9,
                            color: '#FFFFFF',
                            weight: 2.5,
                            fillColor: '#E07A22',
                            fillOpacity: 1
                        }).addTo(map);
                    }
                    if (pan) {
                        map.panTo([lat, lng]);
                    }
                };

                if (hasInitial) {
                    placeMarker(parsedLat, parsedLng);
                }

                map.on('click', (e) => {
                    const lat = e.latlng.lat;
                    const lng = e.latlng.lng;
                    latInput.value = lat.toFixed(6);
                    lngInput.value = lng.toFixed(6);
                    placeMarker(lat, lng);
                });

                const syncFromInputs = () => {
                    const lat = parseFloat(latInput.value);
                    const lng = parseFloat(lngInput.value);
                    if (Number.isFinite(lat) && Number.isFinite(lng) && lat >= -90 && lat <= 90 && lng >= -180 && lng <= 180) {
                        placeMarker(lat, lng, true);
                    }
                };

                latInput.addEventListener('change', syncFromInputs);
                lngInput.addEventListener('change', syncFromInputs);

                btnReset?.addEventListener('click', () => {
                    map.setView([defaultLat, defaultLng], 12);
                });

                btnGps?.addEventListener('click', () => {
                    if (!navigator.geolocation) return;
                    navigator.geolocation.getCurrentPosition((pos) => {
                        const lat = pos.coords.latitude;
                        const lng = pos.coords.longitude;
                        latInput.value = lat.toFixed(6);
                        lngInput.value = lng.toFixed(6);
                        placeMarker(lat, lng, true);
                        map.setZoom(13);
                    });
                });
            }

            const validateJsonPreview = () => {
                if (!jsonArea || !jsonPreview) return;
                const val = jsonArea.value.trim();
                if (!val) {
                    jsonPreview.textContent = 'Biarkan kosong atau masukkan objek JSON yang valid.';
                    jsonPreview.className = 'mt-1 text-xs text-ink-400';
                    return;
                }
                try {
                    const parsed = JSON.parse(val);
                    if (parsed && typeof parsed === 'object') {
                        jsonPreview.textContent = 'Format JSON valid.';
                        jsonPreview.className = 'mt-1 text-xs font-medium text-rimba-600';
                    } else {
                        jsonPreview.textContent = 'JSON harus berupa objek atau array (misal {"satelit":"VIIRS"}).';
                        jsonPreview.className = 'mt-1 text-xs font-medium text-danger-ink';
                    }
                } catch {
                    jsonPreview.textContent = 'Format JSON tidak valid. Periksa tanda kutip dan kurung kurawal.';
                    jsonPreview.className = 'mt-1 text-xs font-medium text-danger-ink';
                }
            };

            jsonArea?.addEventListener('input', validateJsonPreview);

            btnTemplate?.addEventListener('click', () => {
                if (!jsonArea) return;
                jsonArea.value = JSON.stringify({
                    satelit: 'VIIRS',
                    wilayah: 'Kab. Cianjur',
                    suhu_kecerahan: '338.5 K',
                    catatan: 'Indikasi awal pantauan manual'
                }, null, 2);
                validateJsonPreview();
            });
        });
    </script>
@endpush
