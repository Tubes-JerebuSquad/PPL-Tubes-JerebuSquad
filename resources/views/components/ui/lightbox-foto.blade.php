<dialog
    id="lightbox-foto"
    aria-labelledby="lightbox-foto-judul"
    class="fixed inset-0 m-0 h-full w-full max-h-none max-w-none overflow-hidden bg-transparent p-0 backdrop:bg-black/80"
>
    <div class="flex h-full w-full items-center justify-center p-4 sm:p-8">
        <h2 id="lightbox-foto-judul" class="sr-only">Pratinjau foto bukti inspeksi</h2>

        <div data-lightbox-panel class="relative flex max-h-full max-w-full items-center justify-center">
            <img
                data-lightbox-image
                src=""
                alt=""
                class="h-auto max-h-[85vh] w-auto max-w-[90vw] rounded-lg object-contain shadow-2xl"
            >

            <button
                type="button"
                data-lightbox-close
                aria-label="Tutup pratinjau"
                class="absolute right-0 top-0 inline-flex h-10 w-10 -translate-y-1/2 translate-x-1/2 items-center justify-center rounded-full bg-white/95 text-ink-900 shadow-lg transition hover:bg-white focus:outline-none focus-visible:ring-2 focus-visible:ring-white focus-visible:ring-offset-2 focus-visible:ring-offset-black"
            >
                <svg class="h-5 w-5" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true">
                    <path d="M5 5l10 10M15 5 5 15" />
                </svg>
            </button>
        </div>
    </div>
</dialog>

@push('scripts')
    <script>
        (() => {
            const dialog = document.getElementById('lightbox-foto');
            if (!dialog) return;

            const gambar = dialog.querySelector('[data-lightbox-image]');
            const tombolTutup = dialog.querySelector('[data-lightbox-close]');
            let pemicuTerakhir = null;

            document.querySelectorAll('[data-lightbox-src]').forEach((pemicu) => {
                pemicu.addEventListener('click', (event) => {
                    if (typeof dialog.showModal !== 'function') return;

                    event.preventDefault();
                    pemicuTerakhir = pemicu;
                    gambar.src = pemicu.dataset.lightboxSrc;
                    gambar.alt = pemicu.dataset.lightboxAlt || '';
                    dialog.showModal();
                    tombolTutup.focus();
                });
            });

            tombolTutup.addEventListener('click', () => dialog.close());

            dialog.addEventListener('click', (event) => {
                if (! event.target.closest('[data-lightbox-panel]')) {
                    dialog.close();
                }
            });

            dialog.addEventListener('close', () => {
                gambar.src = '';
                gambar.alt = '';

                if (pemicuTerakhir) {
                    pemicuTerakhir.focus();
                    pemicuTerakhir = null;
                }
            });
        })();
    </script>
@endpush
