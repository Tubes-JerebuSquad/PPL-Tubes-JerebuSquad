@php
    $bolehKirimHasil ??= false;
@endphp

@error('kirim')
    <div class="rounded-xl border border-danger-ink/20 bg-danger-soft px-4 py-3 text-sm font-medium text-danger-ink" role="alert">
        {{ $message }}
    </div>
@enderror

@if ($bolehKirimHasil)
    <x-ui.card class="p-6">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div>
                <h2 class="text-lg font-semibold text-ink-900">Kirim Hasil Inspeksi</h2>
                <p class="mt-1 text-xs text-ink-400">
                    Periksa kembali draf hasil inspeksi beserta foto buktinya sebelum dikirim.
                </p>
            </div>

            <x-ui.badge variant="warning">Draf</x-ui.badge>
        </div>

        <div class="mt-4 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800" role="note">
            <p class="font-semibold">Hasil yang telah dikirim tidak dapat diedit kembali.</p>
            <p class="mt-1">
                Pastikan temuan, kelas keyakinan, waktu inspeksi, dan foto bukti sudah benar. Pengiriman tidak membuat versi baru.
            </p>
        </div>

        <form
            method="POST"
            action="{{ route('inspeksi.tugas.kirim', $tugas) }}"
            class="mt-5"
            onsubmit="return confirm('Kirim hasil inspeksi ini? Setelah dikirim, hasil tidak dapat diedit kembali.');"
        >
            @csrf
            <button type="submit" class="btn-primary">Kirim Hasil Inspeksi</button>
        </form>
    </x-ui.card>
@endif
