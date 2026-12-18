@props(['paginator', 'label' => 'tugas'])

@if ($paginator->total() > 0)
    @php
        $tautanHalaman = $paginator->linkCollection()->slice(1, -1);
    @endphp

    <div class="flex flex-col gap-3 border-t border-line px-5 py-4 sm:flex-row sm:items-center sm:justify-between">
        <p class="text-xs text-ink-400">
            Menampilkan {{ $paginator->firstItem() }}–{{ $paginator->lastItem() }} dari {{ $paginator->total() }} {{ $label }}
        </p>

        @if ($paginator->hasPages())
            <nav aria-label="Navigasi halaman" class="flex flex-wrap items-center gap-1.5">
                @if ($paginator->onFirstPage())
                    <span
                        aria-disabled="true"
                        class="inline-flex cursor-not-allowed items-center rounded-lg border border-line px-3 py-1.5 text-xs font-semibold text-ink-400 opacity-50"
                    >
                        Sebelumnya
                    </span>
                @else
                    <a
                        href="{{ $paginator->previousPageUrl() }}"
                        rel="prev"
                        class="inline-flex items-center rounded-lg border border-line bg-white px-3 py-1.5 text-xs font-semibold text-ink-700 transition hover:border-rimba-500 hover:bg-rimba-50 focus:outline-none focus:ring-2 focus:ring-rimba-600/30"
                    >
                        Sebelumnya
                    </a>
                @endif

                @foreach ($tautanHalaman as $tautan)
                    @if ($tautan['url'] === null)
                        <span class="inline-flex h-8 w-8 items-center justify-center text-xs text-ink-400" aria-hidden="true">…</span>
                    @elseif ($tautan['active'])
                        <span
                            aria-current="page"
                            class="inline-flex h-8 min-w-8 items-center justify-center rounded-lg bg-rimba-700 px-2 text-xs font-semibold text-white"
                        >
                            {{ $tautan['label'] }}
                        </span>
                    @else
                        <a
                            href="{{ $tautan['url'] }}"
                            aria-label="Halaman {{ $tautan['label'] }}"
                            class="inline-flex h-8 min-w-8 items-center justify-center rounded-lg border border-line bg-white px-2 text-xs font-semibold text-ink-700 transition hover:border-rimba-500 hover:bg-rimba-50 focus:outline-none focus:ring-2 focus:ring-rimba-600/30"
                        >
                            {{ $tautan['label'] }}
                        </a>
                    @endif
                @endforeach

                @if ($paginator->hasMorePages())
                    <a
                        href="{{ $paginator->nextPageUrl() }}"
                        rel="next"
                        class="inline-flex items-center rounded-lg border border-line bg-white px-3 py-1.5 text-xs font-semibold text-ink-700 transition hover:border-rimba-500 hover:bg-rimba-50 focus:outline-none focus:ring-2 focus:ring-rimba-600/30"
                    >
                        Berikutnya
                    </a>
                @else
                    <span
                        aria-disabled="true"
                        class="inline-flex cursor-not-allowed items-center rounded-lg border border-line px-3 py-1.5 text-xs font-semibold text-ink-400 opacity-50"
                    >
                        Berikutnya
                    </span>
                @endif
            </nav>
        @endif
    </div>
@endif
