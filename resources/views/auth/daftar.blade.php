<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Daftar Akun | RimbaWatch</title>
  <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">

  <!-- Google Fonts: Plus Jakarta Sans -->
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

  <!-- Tailwind CSS CDN -->
  <script src="https://cdn.tailwindcss.com"></script>

  <!-- Custom Login JS (Tailwind Config & Interaktivitas) -->
  <script src="{{ asset('js/login.js') }}"></script>

  <!-- Custom Animated Forest Background CSS -->
  <link rel="stylesheet" href="{{ asset('css/login.css') }}?v={{ filemtime(public_path('css/login.css')) }}">
</head>
<body class="min-h-screen flex flex-col justify-between selection:bg-rimba-mint selection:text-rimba-dark relative login-bg-mesh">

  <!-- Latar belakang animasi bernuansa alam & GIS -->
  <div class="fixed inset-0 pointer-events-none overflow-hidden z-0" aria-hidden="true">
    <div class="ambient-orb orb-1"></div>
    <div class="ambient-orb orb-2"></div>
    <div class="ambient-orb orb-3"></div>

    <svg class="topo-drift absolute -top-[60px] -left-[60px] w-[calc(100%+120px)] h-[calc(100%+120px)] opacity-[0.06]" xmlns="http://www.w3.org/2000/svg">
      <defs>
        <pattern id="topo" width="60" height="60" patternUnits="userSpaceOnUse">
          <circle cx="30" cy="30" r="18" fill="none" stroke="#1F4D36" stroke-width="1.2"/>
          <circle cx="30" cy="30" r="28" fill="none" stroke="#1F4D36" stroke-width="0.7"/>
        </pattern>
      </defs>
      <rect width="100%" height="100%" fill="url(#topo)" />
    </svg>

    <div class="gis-ring w-72 h-72 left-[22%] top-[48%]"></div>
    <div class="gis-ring gis-ring-2 w-72 h-72 left-[22%] top-[48%]"></div>
    <div class="gis-ring gis-ring-3 w-72 h-72 left-[22%] top-[48%]"></div>

    <svg class="floating-leaf w-6 h-6 left-[8%]" style="--dur: 17s; --delay: -2s; --sway: 36px;" viewBox="0 0 24 24" fill="currentColor">
      <path d="M20 4C12 4 5 8 5 16c0 2 1 4 1 4s2-1 4-1c8 0 10-7 10-15Z"/>
    </svg>
    <svg class="floating-leaf w-4 h-4 left-[26%]" style="--dur: 21s; --delay: -8s; --sway: -44px;" viewBox="0 0 24 24" fill="currentColor">
      <path d="M20 4C12 4 5 8 5 16c0 2 1 4 1 4s2-1 4-1c8 0 10-7 10-15Z"/>
    </svg>
    <svg class="floating-leaf w-7 h-7 left-[48%]" style="--dur: 19s; --delay: -5s; --sway: 50px;" viewBox="0 0 24 24" fill="currentColor">
      <path d="M20 4C12 4 5 8 5 16c0 2 1 4 1 4s2-1 4-1c8 0 10-7 10-15Z"/>
    </svg>
    <svg class="floating-leaf w-5 h-5 left-[68%]" style="--dur: 23s; --delay: -11s; --sway: -38px;" viewBox="0 0 24 24" fill="currentColor">
      <path d="M20 4C12 4 5 8 5 16c0 2 1 4 1 4s2-1 4-1c8 0 10-7 10-15Z"/>
    </svg>
    <svg class="floating-leaf w-6 h-6 left-[84%]" style="--dur: 16s; --delay: -14s; --sway: -30px;" viewBox="0 0 24 24" fill="currentColor">
      <path d="M20 4C12 4 5 8 5 16c0 2 1 4 1 4s2-1 4-1c8 0 10-7 10-15Z"/>
    </svg>
    <svg class="floating-leaf w-4 h-4 left-[92%]" style="--dur: 24s; --delay: -4s; --sway: 28px;" viewBox="0 0 24 24" fill="currentColor">
      <path d="M20 4C12 4 5 8 5 16c0 2 1 4 1 4s2-1 4-1c8 0 10-7 10-15Z"/>
    </svg>
  </div>

  <!-- Top Simple Navigation -->
  <header class="relative z-10 w-full max-w-6xl mx-auto px-4 sm:px-6 py-5 flex items-center justify-between">
    <a href="{{ url('/') }}" class="flex items-center gap-2.5">
      <div class="w-9 h-9 rounded-xl bg-rimba-primary flex items-center justify-center text-white shadow-sm ring-2 ring-rimba-mint">
        <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
          <path d="M7 20h10"/>
          <path d="M10 20c5.5-2.5.8-6.4 3-10"/>
          <path d="M9.5 9.4c1.1.8 1.8 2.2 2.3 3.7-2 .4-3.5.4-4.8-.3-1.2-.6-2.3-1.9-3-4.2 2.8-.5 4.4 0 5.5.8z"/>
          <path d="M14.1 6a7 7 0 0 0-1.1 4c1.9-.1 3.3-.6 4.3-1.4 1-1 1.6-2.4 1.7-4.6-2.7.2-4.1 1.1-4.9 2z"/>
        </svg>
      </div>
      <span class="text-lg font-extrabold tracking-tight text-rimba-dark">Rimba<span class="text-rimba-leaf">Watch</span></span>
    </a>

    <a
      href="{{ route('peta.index') }}"
      class="text-xs font-semibold text-rimba-primary hover:text-rimba-leaf bg-white/85 hover:bg-white border border-rimba-border px-3.5 py-2 rounded-xl transition-all shadow-xs flex items-center gap-1.5 backdrop-blur-xs">
      <svg class="w-3.5 h-3.5 text-rimba-leaf" fill="none" stroke="currentColor" viewBox="0 0 24 24">
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 20l-5.447-2.724A1 1 0 013 16.382V5.618a1 1 0 011.447-.894L9 7m0 13l6-3m-6 3V7m6 10l4.553 2.276A1 1 0 0021 18.382V7.618a1 1 0 00-.553-.894L15 4m0 13V4m0 0L9 7"/>
      </svg>
      <span>Jelajahi (Mode Tamu)</span>
    </a>
  </header>

  <!-- Container Konten Utama (Tengah, Tanpa Pengenalan Kelompok) -->
  <main class="relative z-10 flex-1 flex items-center justify-center px-4 py-4 sm:py-6">
    <div class="w-full max-w-[460px] fade-up">
      <div class="bg-white/95 backdrop-blur-sm rounded-3xl p-6 sm:p-8 shadow-card border border-rimba-border transition-all duration-300">

        <div class="text-center space-y-1.5 mb-6">
          <div class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-rimba-mint/70 text-rimba-primary text-[11px] font-semibold border border-rimba-sage/30 mb-1">
            <span class="w-1.5 h-1.5 rounded-full bg-rimba-leaf"></span>
            Registrasi Warga
          </div>
          <h1 class="text-2xl font-bold text-rimba-dark tracking-tight">Buat akun warga</h1>
          <p class="text-xs text-rimba-muted leading-relaxed max-w-xs mx-auto">
            Daftar untuk mengirim laporan kerusakan, memantau statusnya, dan mengikuti kegiatan konservasi.
          </p>
        </div>

        @if ($errors->any())
          <div class="mb-4 rounded-xl border border-red-200 bg-red-50 p-3 text-xs text-red-600" role="alert">
            <ul class="list-disc list-inside space-y-0.5">
              @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
              @endforeach
            </ul>
          </div>
        @endif

        <form method="POST" action="{{ url('/register') }}" class="space-y-4">
          @csrf

          <div class="space-y-1.5">
            <label for="nama_lengkap" class="block text-xs font-semibold text-rimba-charcoal">Nama lengkap</label>
            <div class="relative rounded-xl border border-rimba-border bg-[#FCFCFA] focus-within:bg-white focus-within:border-rimba-leaf focus-within:ring-2 focus-within:ring-rimba-mint transition-all">
              <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-rimba-muted">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
                </svg>
              </div>
              <input type="text" id="nama_lengkap" name="nama_lengkap" value="{{ old('nama_lengkap') }}"
                     required maxlength="150" autocomplete="name" placeholder="Nama lengkap Anda"
                     class="w-full pl-10 pr-3.5 py-2.5 bg-transparent text-xs sm:text-sm text-rimba-dark rounded-xl focus:outline-none placeholder-gray-400 font-medium">
            </div>
          </div>

          <div class="space-y-1.5">
            <label for="email" class="block text-xs font-semibold text-rimba-charcoal">Email</label>
            <div class="relative rounded-xl border border-rimba-border bg-[#FCFCFA] focus-within:bg-white focus-within:border-rimba-leaf focus-within:ring-2 focus-within:ring-rimba-mint transition-all">
              <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-rimba-muted">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/>
                </svg>
              </div>
              <input type="email" id="email" name="email" value="{{ old('email') }}"
                     required maxlength="255" autocomplete="email" placeholder="nama@email.com"
                     class="w-full pl-10 pr-3.5 py-2.5 bg-transparent text-xs sm:text-sm text-rimba-dark rounded-xl focus:outline-none placeholder-gray-400 font-medium">
            </div>
          </div>

          <div class="space-y-1.5">
            <label for="telepon" class="block text-xs font-semibold text-rimba-charcoal">Nomor telepon <span class="font-normal text-rimba-muted">(opsional)</span></label>
            <div class="relative rounded-xl border border-rimba-border bg-[#FCFCFA] focus-within:bg-white focus-within:border-rimba-leaf focus-within:ring-2 focus-within:ring-rimba-mint transition-all">
              <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-rimba-muted">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"/>
                </svg>
              </div>
              <input type="text" id="telepon" name="telepon" value="{{ old('telepon') }}"
                     maxlength="30" autocomplete="tel" inputmode="tel" placeholder="0812xxxxxxx"
                     class="w-full pl-10 pr-3.5 py-2.5 bg-transparent text-xs sm:text-sm text-rimba-dark rounded-xl focus:outline-none placeholder-gray-400 font-medium">
            </div>
          </div>

          <div class="space-y-1.5">
            <label for="password" class="block text-xs font-semibold text-rimba-charcoal">Kata sandi</label>
            <div class="relative rounded-xl border border-rimba-border bg-[#FCFCFA] focus-within:bg-white focus-within:border-rimba-leaf focus-within:ring-2 focus-within:ring-rimba-mint transition-all">
              <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-rimba-muted">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <rect x="3" y="11" width="18" height="11" rx="2" ry="2" stroke-width="2"/>
                  <path d="M7 11V7a5 5 0 0110 0v4" stroke-width="2"/>
                </svg>
              </div>
              <input type="password" id="password" name="password"
                     required minlength="8" autocomplete="new-password" placeholder="Minimal 8 karakter"
                     class="w-full pl-10 pr-3.5 py-2.5 bg-transparent text-xs sm:text-sm text-rimba-dark rounded-xl focus:outline-none placeholder-gray-400 font-medium">
            </div>
            <p class="text-[11px] text-rimba-muted">Minimal 8 karakter.</p>
          </div>

          <div class="space-y-1.5">
            <label for="password_confirmation" class="block text-xs font-semibold text-rimba-charcoal">Ulangi kata sandi</label>
            <div class="relative rounded-xl border border-rimba-border bg-[#FCFCFA] focus-within:bg-white focus-within:border-rimba-leaf focus-within:ring-2 focus-within:ring-rimba-mint transition-all">
              <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-rimba-muted">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/>
                </svg>
              </div>
              <input type="password" id="password_confirmation" name="password_confirmation"
                     required minlength="8" autocomplete="new-password" placeholder="Ketik ulang kata sandi"
                     class="w-full pl-10 pr-3.5 py-2.5 bg-transparent text-xs sm:text-sm text-rimba-dark rounded-xl focus:outline-none placeholder-gray-400 font-medium">
            </div>
          </div>

          <button type="submit"
                  class="w-full mt-2 bg-rimba-primary hover:bg-rimba-dark active:scale-[0.99] text-white font-semibold py-3 px-4 rounded-xl shadow-sm transition-all duration-150 flex items-center justify-center gap-2 text-xs sm:text-sm">
            <span>Daftar</span>
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"/>
            </svg>
          </button>
        </form>

        <div class="mt-6 pt-5 border-t border-rimba-border text-center space-y-2.5">
          <p class="text-xs text-rimba-muted">
            Sudah punya akun?
            <a href="{{ route('login') }}" class="font-bold text-rimba-primary hover:underline">Masuk</a>
          </p>
        </div>

      </div>
    </div>
  </main>

  <footer class="relative z-10 py-4 text-center text-[11px] text-rimba-muted px-4">
    <p>&copy; 2026 RimbaWatch · Prototipe Akademik Pemantauan Kawasan Hijau.</p>
  </footer>

</body>
</html>
