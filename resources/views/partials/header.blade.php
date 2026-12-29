<header class="sticky top-0 z-20 border-b border-line bg-white/90 backdrop-blur">
    <div class="flex h-16 items-center justify-between gap-4 px-4 sm:px-6 lg:px-8">
        <div class="flex min-w-0 items-center gap-2 text-sm">
            <button
                type="button"
                data-buka-sidebar
                class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-lg border border-line-strong text-ink-500 transition hover:bg-rimba-50 lg:hidden"
                aria-label="Buka menu"
                aria-controls="sidebar-mobile"
                aria-expanded="false"
            >
                @include('partials.ikon', ['nama' => 'menu'])
            </button>

            <span class="hidden font-semibold text-rimba-900 sm:inline">RimbaWatch</span>
            <span class="hidden text-ink-400 sm:inline">/</span>
            <span class="truncate text-ink-500">@yield('breadcrumb', 'Beranda')</span>
        </div>

        <div class="flex shrink-0 items-center gap-3">
            <span class="inline-flex items-center gap-2 rounded-full bg-rimba-100 px-3 py-1.5 text-xs font-semibold text-rimba-700">
                <span class="h-1.5 w-1.5 rounded-full bg-rimba-600" aria-hidden="true"></span>
                Sistem demo
            </span>

            @php
                $authUser = auth()->user();
                $inisialAuth = $authUser ? strtoupper(substr($authUser->nama_lengkap, 0, 2)) : null;
                $roleLabelAuth = $authUser?->peran?->nama_peran ?? 'Pengguna';
            @endphp

            <div class="relative" data-dropdown-profil>
                <button
                    type="button"
                    data-toggle-profil
                    aria-haspopup="menu"
                    aria-expanded="false"
                    aria-controls="menu-profil-header"
                    class="flex items-center gap-2.5 rounded-xl px-1.5 py-1 text-left transition hover:bg-rimba-50 focus:outline-none focus:ring-2 focus:ring-rimba-600/30"
                >
                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-rimba-900 text-xs font-bold text-white">
                        @yield('pengguna_inisial', $inisialAuth ?? 'RM')
                    </span>
                    <span class="hidden leading-tight sm:block">
                        <span class="block text-xs font-semibold text-ink-900">@yield('pengguna_nama', $authUser?->nama_lengkap ?? 'Tamu RimbaWatch')</span>
                        <span class="block text-[11px] text-ink-400">@yield('pengguna_peran', $authUser ? $roleLabelAuth : 'Publik')</span>
                    </span>
                    <svg class="hidden h-4 w-4 text-ink-400 transition-transform duration-150 sm:block" data-ikon-chevron-profil viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                        <path fill-rule="evenodd" d="M5.23 7.21a.75.75 0 0 1 1.06.02L10 11.168l3.71-3.938a.75.75 0 1 1 1.08 1.04l-4.25 4.5a.75.75 0 0 1-1.08 0l-4.25-4.5a.75.75 0 0 1 .02-1.06Z" clip-rule="evenodd" />
                    </svg>
                </button>

                <div
                    id="menu-profil-header"
                    data-panel-profil
                    role="menu"
                    hidden
                    class="absolute right-0 mt-2 w-56 origin-top-right overflow-hidden rounded-2xl border border-line bg-white py-1.5 shadow-lg z-40"
                >
                    @if ($authUser)
                        <div class="border-b border-line px-4 py-3">
                            <p class="truncate text-xs font-bold text-ink-900">{{ $authUser->nama_lengkap }}</p>
                            @if (! empty($authUser->email))
                                <p class="mt-0.5 truncate text-[11px] text-ink-400">{{ $authUser->email }}</p>
                            @endif
                            <span class="mt-2 inline-flex items-center rounded-full bg-rimba-100 px-2 py-0.5 text-[10px] font-semibold text-rimba-700">
                                {{ $roleLabelAuth }}
                            </span>
                        </div>

                        @if (\Illuminate\Support\Facades\Route::has('logout'))
                            <div class="pt-1">
                                <form method="POST" action="{{ route('logout') }}">
                                    @csrf
                                    <button
                                        type="submit"
                                        role="menuitem"
                                        class="flex w-full items-center gap-2.5 px-4 py-2 text-left text-xs font-semibold text-danger-ink transition hover:bg-danger-soft"
                                    >
                                        <svg class="h-4 w-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M17 16l4-4m0 0-4-4m4 4H7m6 4v1a3 3 0 0 1-3 3H6a3 3 0 0 1-3-3V7a3 3 0 0 1 3-3h4a3 3 0 0 1 3 3v1" />
                                        </svg>
                                        <span>Keluar (Logout)</span>
                                    </button>
                                </form>
                            </div>
                        @endif
                    @else
                        <div class="border-b border-line px-4 py-3">
                            <p class="text-xs font-bold text-ink-900">Tamu RimbaWatch</p>
                            <p class="mt-0.5 text-[11px] text-ink-400">Masuk untuk mengakses fitur sesuai peran.</p>
                        </div>

                        <div class="py-1">
                            @if (\Illuminate\Support\Facades\Route::has('login'))
                                <a
                                    href="{{ route('login') }}"
                                    role="menuitem"
                                    class="flex items-center gap-2.5 px-4 py-2 text-xs font-semibold text-rimba-700 transition hover:bg-rimba-50"
                                >
                                    <svg class="h-4 w-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4M10 17l5-5-5-5M15 12H3" />
                                    </svg>
                                    <span>Masuk (Login)</span>
                                </a>
                            @endif

                            @if (\Illuminate\Support\Facades\Route::has('register'))
                                <a
                                    href="{{ route('register') }}"
                                    role="menuitem"
                                    class="flex items-center gap-2.5 px-4 py-2 text-xs font-medium text-ink-700 transition hover:bg-rimba-50 hover:text-rimba-900"
                                >
                                    @include('partials.ikon', ['nama' => 'users', 'kelas' => 'h-4 w-4 shrink-0 text-ink-400'])
                                    <span>Daftar Akun</span>
                                </a>
                            @endif
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</header>

@push('scripts')
    <script>
        (() => {
            const root = document.querySelector('[data-dropdown-profil]');
            if (!root || root.dataset.bound === 'true') return;
            root.dataset.bound = 'true';

            const button = root.querySelector('[data-toggle-profil]');
            const panel = root.querySelector('[data-panel-profil]');
            const chevron = root.querySelector('[data-ikon-chevron-profil]');
            if (!button || !panel) return;

            const setOpen = (isOpen) => {
                panel.hidden = !isOpen;
                button.setAttribute('aria-expanded', String(isOpen));
                if (chevron) {
                    chevron.classList.toggle('rotate-180', isOpen);
                }
            };

            button.addEventListener('click', (event) => {
                event.stopPropagation();
                setOpen(panel.hidden);
            });

            document.addEventListener('click', (event) => {
                if (!panel.hidden && !root.contains(event.target)) {
                    setOpen(false);
                }
            });

            document.addEventListener('keydown', (event) => {
                if (event.key === 'Escape' && !panel.hidden) {
                    setOpen(false);
                    button.focus();
                }
            });
        })();
    </script>
@endpush
