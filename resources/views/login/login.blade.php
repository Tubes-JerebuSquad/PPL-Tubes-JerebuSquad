<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>RimbaWatch - Masuk Akun Warga</title>
  <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">

  <!-- Google Fonts: Plus Jakarta Sans -->
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

  <!-- Tailwind CSS CDN -->
  <script src="https://cdn.tailwindcss.com"></script>

  <!-- Custom Login JS (Tailwind Config & Interaktivitas) -->
  <script src="{{ asset('js/login.js') }}"></script>

  <!-- Custom Login CSS -->
  <link rel="stylesheet" href="{{ asset('css/login.css') }}?v={{ filemtime(public_path('css/login.css')) }}">
</head>
<body class="min-h-screen flex flex-col justify-between selection:bg-rimba-mint selection:text-rimba-dark relative login-bg-mesh">

  <!-- Latar belakang animasi bernuansa alam & GIS -->
  <div class="fixed inset-0 pointer-events-none overflow-hidden z-0" aria-hidden="true">
    <!-- Orb cahaya hutan lembut yang melayang -->
    <div class="ambient-orb orb-1"></div>
    <div class="ambient-orb orb-2"></div>
    <div class="ambient-orb orb-3"></div>

    <!-- Pola kontur/topografi bergerak lambat -->
    <svg class="topo-drift absolute -top-[60px] -left-[60px] w-[calc(100%+120px)] h-[calc(100%+120px)] opacity-[0.06]" xmlns="http://www.w3.org/2000/svg">
      <defs>
        <pattern id="topo" width="60" height="60" patternUnits="userSpaceOnUse">
          <circle cx="30" cy="30" r="18" fill="none" stroke="#1F4D36" stroke-width="1.2"/>
          <circle cx="30" cy="30" r="28" fill="none" stroke="#1F4D36" stroke-width="0.7"/>
        </pattern>
      </defs>
      <rect width="100%" height="100%" fill="url(#topo)" />
    </svg>

    <!-- Cincin radar GIS berdenyut halus -->
    <div class="gis-ring w-72 h-72 left-[18%] top-[52%]"></div>
    <div class="gis-ring gis-ring-2 w-72 h-72 left-[18%] top-[52%]"></div>
    <div class="gis-ring gis-ring-3 w-72 h-72 left-[18%] top-[52%]"></div>

    <!-- Partikel daun melayang naik -->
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

    <!-- Opsi Tamu Cepat di Header -->
    <a
      href="{{ route('peta.index') }}"
      class="text-xs font-semibold text-rimba-primary hover:text-rimba-leaf bg-white/85 hover:bg-white border border-rimba-border px-3.5 py-2 rounded-xl transition-all shadow-xs flex items-center gap-1.5 backdrop-blur-xs">
      <svg class="w-3.5 h-3.5 text-rimba-leaf" fill="none" stroke="currentColor" viewBox="0 0 24 24">
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 20l-5.447-2.724A1 1 0 013 16.382V5.618a1 1 0 011.447-.894L9 7m0 13l6-3m-6 3V7m6 10l4.553 2.276A1 1 0 0021 18.382V7.618a1 1 0 00-.553-.894L15 4m0 13V4m0 0L9 7"/>
      </svg>
      <span>Jelajahi (Mode Tamu)</span>
    </a>
  </header>

  @php
    $anggotaTim = [
        ['nim' => '102022400003', 'nama' => 'Muhammad Septian Djorgi', 'inisial' => 'MS'],
        ['nim' => '102022400189', 'nama' => 'Cedric Satria Wibawa', 'inisial' => 'CS'],
        ['nim' => '102022400293', 'nama' => 'Ridho Muhammad Zahran', 'inisial' => 'RM'],
        ['nim' => '102022400123', 'nama' => 'Rayyan Fatih', 'inisial' => 'RF'],
        ['nim' => '102022400107', 'nama' => 'Nayzhara Faliz Putria', 'inisial' => 'NF'],
        ['nim' => '102022430067', 'nama' => 'Lintang Metyaputri', 'inisial' => 'LM'],
    ];
  @endphp

  <!-- Container Konten Utama 2 Kolom -->
  <main class="relative z-10 flex-1 flex items-center justify-center px-4 sm:px-6 py-4 sm:py-6">
    <div class="w-full max-w-6xl grid grid-cols-1 lg:grid-cols-12 gap-8 lg:gap-10 items-center">

      <!-- Kolom Kiri: Pengenalan Aplikasi & Tim JerebuSquad -->
      <section class="order-2 lg:order-1 lg:col-span-7 space-y-6">
        <div class="fade-up space-y-3 text-center lg:text-left">
          <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-white/80 backdrop-blur-xs border border-rimba-sage/35 text-rimba-primary text-[11px] font-bold uppercase tracking-wider shadow-xs">
            <span class="relative flex h-2 w-2">
              <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-rimba-leaf opacity-75"></span>
              <span class="relative inline-flex rounded-full h-2 w-2 bg-rimba-leaf"></span>
            </span>
            Tim Pengembang · JerebuSquad
          </div>

          <h1 class="text-3xl sm:text-4xl font-extrabold text-rimba-dark tracking-tight leading-tight">
            Pantau hutan, jaga ekosistem bersama <span class="text-rimba-leaf">RimbaWatch</span>.
          </h1>
          <p class="text-sm text-rimba-muted leading-relaxed max-w-xl mx-auto lg:mx-0">
            Prototipe sistem informasi geografis untuk pemantauan deforestasi, titik panas indikatif, laporan warga, dan kegiatan konservasi kawasan hijau.
          </p>

          <div class="flex flex-wrap justify-center lg:justify-start gap-2 pt-1 text-[11px] font-semibold">
            <span class="px-3 py-1 rounded-full bg-rimba-mint/85 text-rimba-primary border border-rimba-sage/30">Laravel + PostGIS</span>
            <span class="px-3 py-1 rounded-full bg-rimba-mint/85 text-rimba-primary border border-rimba-sage/30">Peta Interaktif Leaflet</span>
            <span class="px-3 py-1 rounded-full bg-rimba-mint/85 text-rimba-primary border border-rimba-sage/30">Mode Tamu Publik</span>
          </div>
        </div>

        <!-- Kartu Pengenalan Anggota -->
        <div class="fade-up delay-1 rounded-3xl bg-white/75 backdrop-blur-md border border-white/80 shadow-card p-5 sm:p-6">
          <div class="flex items-center justify-between gap-2 mb-4 pb-3 border-b border-rimba-border/80">
            <div>
              <h2 class="text-sm font-bold text-rimba-dark tracking-tight">Anggota Kelompok JerebuSquad</h2>
              <p class="text-[11px] text-rimba-muted">Tugas Besar Pemrograman / PPL · Telkom University</p>
            </div>
            <span class="shrink-0 inline-flex items-center px-2.5 py-1 rounded-full bg-rimba-primary text-white text-[10px] font-bold">
              {{ count($anggotaTim) }} Anggota
            </span>
          </div>

          <ul class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
            @foreach ($anggotaTim as $index => $anggota)
              <li class="member-card fade-up delay-{{ min($index + 1, 5) }} flex items-center gap-3 rounded-2xl border border-rimba-border/80 bg-white/80 px-3.5 py-2.5 {{ $loop->last && count($anggotaTim) % 2 === 1 ? 'sm:col-span-2' : '' }}">
                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-gradient-to-br from-rimba-primary to-rimba-leaf text-[11px] font-extrabold text-white shadow-xs">
                  {{ $anggota['inisial'] }}
                </span>
                <div class="min-w-0">
                  <p class="truncate text-xs sm:text-[13px] font-bold text-rimba-dark leading-tight">{{ $anggota['nama'] }}</p>
                  <p class="mt-0.5 font-mono text-[11px] font-medium text-rimba-muted tabular-nums">{{ $anggota['nim'] }}</p>
                </div>
              </li>
            @endforeach
          </ul>
        </div>
      </section>

      <!-- Kolom Kanan: Kartu Login -->
      <div class="order-1 lg:order-2 lg:col-span-5 flex justify-center lg:justify-end">
        <div class="w-full max-w-[430px] fade-up delay-1">
          <div class="bg-white/95 backdrop-blur-sm rounded-3xl p-6 sm:p-8 shadow-card border border-rimba-border transition-all duration-300">

            <!-- Header Sambutan Warga -->
            <div class="text-center space-y-1.5 mb-6">
              <div class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-rimba-mint/70 text-rimba-primary text-[11px] font-semibold border border-rimba-sage/30 mb-1">
                <span class="w-1.5 h-1.5 rounded-full bg-rimba-leaf"></span>
                Portal Warga &amp; Komunitas
              </div>
              <h2 class="text-2xl font-bold text-rimba-dark tracking-tight">Masuk Akun Rimba</h2>
              <p class="text-xs text-rimba-muted leading-relaxed max-w-xs mx-auto">
                Pantau laporan aduan lingkungan dan dukung kegiatan restorasi hutan di daerahmu.
              </p>
            </div>

            <!-- Tombol Google -->
            <a
              href="{{ url('/auth/google') }}"
              class="w-full py-2.5 px-4 rounded-xl border border-rimba-border hover:border-rimba-sage bg-white hover:bg-rimba-surface/50 text-xs font-semibold text-rimba-charcoal flex items-center justify-center gap-2.5 transition-all duration-150 shadow-xs active:scale-[0.99]">
              <svg class="w-4 h-4" viewBox="0 0 24 24">
                <path fill="#4285F4" d="M22.56 12.25c0-.78-.07-1.53-.2-2.25H12v4.26h5.92c-.26 1.37-1.04 2.53-2.21 3.31v2.77h3.57c2.08-1.92 3.28-4.74 3.28-8.09z"/>
                <path fill="#34A853" d="M12 23c2.97 0 5.46-.98 7.28-2.66l-3.57-2.77c-.98.66-2.23 1.06-3.71 1.06-2.86 0-5.29-1.93-6.16-4.53H2.18v2.84C3.99 20.53 7.7 23 12 23z"/>
                <path fill="#FBBC05" d="M5.84 14.09c-.22-.66-.35-1.36-.35-2.09s.13-1.43.35-2.09V7.06H2.18C1.43 8.55 1 10.22 1 12s.43 3.45 1.18 4.94l2.85-2.22.81-.63z"/>
                <path fill="#EA4335" d="M12 5.38c1.62 0 3.06.56 4.21 1.64l3.15-3.15C17.45 2.09 14.97 1 12 1 7.7 1 3.99 3.47 2.18 7.06l3.66 2.84c.87-2.6 3.3-4.52 6.16-4.52z"/>
              </svg>
              <span>Masuk Cepat dengan Google</span>
            </a>

            <!-- Garis Pemisah Sederhana -->
            <div class="relative my-5">
              <div class="absolute inset-0 flex items-center">
                <div class="w-full border-t border-rimba-border"></div>
              </div>
              <div class="relative flex justify-center text-[11px]">
                <span class="px-2.5 bg-white text-rimba-muted font-medium">atau masuk dengan akun</span>
              </div>
            </div>

            <!-- Notifikasi Status & Error Laravel -->
            @if (session('status'))
              <div class="mb-4 rounded-xl border border-rimba-leaf/20 bg-rimba-mint/60 p-3 text-xs text-rimba-dark">
                {{ session('status') }}
              </div>
            @endif

            @if ($errors->any())
              <div class="mb-4 rounded-xl border border-red-200 bg-red-50 p-3 text-xs text-red-600">
                <ul class="list-disc list-inside space-y-0.5">
                  @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                  @endforeach
                </ul>
              </div>
            @endif

            <!-- Formulir Input -->
            <form method="POST" action="{{ url('/login') }}" class="space-y-4">
              @csrf

              <!-- Input WhatsApp / Email -->
              <div class="space-y-1.5">
                <label for="userIdentifier" class="block text-xs font-semibold text-rimba-charcoal">
                  No. WhatsApp atau Email
                </label>
                <div class="relative rounded-xl border border-rimba-border bg-[#FCFCFA] focus-within:bg-white focus-within:border-rimba-leaf focus-within:ring-2 focus-within:ring-rimba-mint transition-all">
                  <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-rimba-muted">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                      <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
                    </svg>
                  </div>
                  <input
                    type="text"
                    id="userIdentifier"
                    name="email"
                    required
                    autocomplete="username"
                    placeholder="0812xxxxxxx atau email@anda.com"
                    value="{{ old('email') }}"
                    class="w-full pl-10 pr-3.5 py-2.5 bg-transparent text-xs sm:text-sm text-rimba-dark rounded-xl focus:outline-none placeholder-gray-400 font-medium"
                  />
                </div>
              </div>

              <!-- Input Kata Sandi -->
              <div class="space-y-1.5">
                <div class="flex items-center justify-between">
                  <label for="userPassword" class="block text-xs font-semibold text-rimba-charcoal">
                    Kata Sandi
                  </label>
                  <a href="{{ Route::has('password.request') ? route('password.request') : url('/forgot-password') }}" class="text-[11px] font-medium text-rimba-leaf hover:underline">
                    Lupa sandi?
                  </a>
                </div>
                <div class="relative rounded-xl border border-rimba-border bg-[#FCFCFA] focus-within:bg-white focus-within:border-rimba-leaf focus-within:ring-2 focus-within:ring-rimba-mint transition-all">
                  <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-rimba-muted">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                      <rect x="3" y="11" width="18" height="11" rx="2" ry="2" stroke-width="2"/>
                      <path d="M7 11V7a5 5 0 0110 0v4" stroke-width="2"/>
                    </svg>
                  </div>
                  <input
                    type="password"
                    id="userPassword"
                    name="password"
                    required
                    autocomplete="current-password"
                    placeholder="Masukkan kata sandi"
                    class="w-full pl-10 pr-10 py-2.5 bg-transparent text-xs sm:text-sm text-rimba-dark rounded-xl focus:outline-none placeholder-gray-400 font-medium"
                  />
                  <button
                    type="button"
                    onclick="togglePassword()"
                    class="absolute inset-y-0 right-0 pr-3 flex items-center text-rimba-muted hover:text-rimba-dark transition-colors"
                    aria-label="Tampilkan atau sembunyikan kata sandi">
                    <svg id="pwdEyeIcon" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                      <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                      <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                    </svg>
                  </button>
                </div>
              </div>

              <!-- Opsi Ingat Saya -->
              <div class="flex items-center justify-between text-xs pt-0.5">
                <label class="flex items-center gap-2 cursor-pointer select-none text-rimba-muted">
                  <input type="checkbox" name="remember" value="1" {{ old('remember') ? 'checked' : '' }} class="w-3.5 h-3.5 rounded text-rimba-primary focus:ring-rimba-mint border-rimba-border">
                  <span>Ingat saya</span>
                </label>
                <span class="text-[11px] text-rimba-leaf font-medium flex items-center gap-1">
                  <svg class="w-3 h-3" fill="currentColor" viewBox="0 0 20 20">
                    <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/>
                  </svg>
                  Enkripsi Aman
                </span>
              </div>

              <!-- Tombol Masuk Utama -->
              <button
                type="submit"
                class="w-full mt-2 bg-rimba-primary hover:bg-rimba-dark active:scale-[0.99] text-white font-semibold py-3 px-4 rounded-xl shadow-sm transition-all duration-150 flex items-center justify-center gap-2 text-xs sm:text-sm">
                <span>Masuk ke RimbaWatch</span>
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"/>
                </svg>
              </button>
            </form>

            <!-- Bagian Bawah: Opsi Daftar & Mode Tamu -->
            <div class="mt-6 pt-5 border-t border-rimba-border text-center space-y-3">
              <p class="text-xs text-rimba-muted">
                Belum punya akun warga?
                <a href="{{ Route::has('register') ? route('register') : url('/register') }}" class="font-bold text-rimba-primary hover:underline">
                  Daftar sekarang
                </a>
              </p>

              <div class="pt-1 space-y-2">
                <a
                  href="{{ route('peta.index') }}"
                  class="w-full text-xs text-rimba-leaf hover:text-rimba-dark font-medium py-2 px-3 rounded-lg bg-rimba-mint/50 hover:bg-rimba-mint transition-colors border border-rimba-sage/20 flex items-center justify-center gap-1.5">
                  <span>Lihat peta, kawasan &amp; edukasi tanpa akun?</span>
                  <strong class="font-semibold underline">Mode Tamu &rarr;</strong>
                </a>
                <p class="text-[11px] text-rimba-muted leading-snug">
                  Melapor kerusakan &amp; mendaftar kegiatan memerlukan akun Masyarakat.
                </p>
              </div>
            </div>

          </div>
        </div>
      </div>

    </div>
  </main>

  <!-- Footer Hak Cipta Ringkas -->
  <footer class="relative z-10 py-4 text-center text-[11px] text-rimba-muted px-4">
    <p>&copy; 2026 RimbaWatch · Dikembangkan oleh <strong class="text-rimba-primary">JerebuSquad</strong> · Prototipe Akademik Pemantauan Kawasan Hijau.</p>
  </footer>

</body>
</html>
