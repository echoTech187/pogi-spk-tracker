<!DOCTYPE html>
<html lang="id" class="h-full bg-[#031f1e]">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="description" content="Portal Mandiri Dokter Spesialis Obstetri & Ginekologi (POGI) untuk memantau kecukupan 160 SKP dan pengajuan rekomendasi SIP menggunakan Nomor STR dan akun LMS Plataran Sehat.">
  <title>Portal Dokter Sp.OG - Masuk dengan Akun LMS Plataran Sehat | POGI SKP Tracker</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;500;600;700;800&family=JetBrains+Mono:wght@400;500;600;700&family=Public+Sans:wght@400;500;600;700&display=swap">
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&display=swap">
  <link rel="stylesheet" href="{{ \App\Support\AssetUrl::versioned('css/tailwind.bundle.css') }}">
  <link rel="stylesheet" href="{{ \App\Support\AssetUrl::versioned('css/style.css') }}">
</head>
<body class="h-full bg-[#16b3ac] lg:bg-[#031f1e] text-slate-800 antialiased font-sans">
  <div class="flex min-h-screen min-h-[100dvh] w-full flex-col lg:flex-row bg-[#16b3ac] lg:bg-[#031f1e] overflow-x-hidden">

    <!-- Form Autentikasi B2C Dokter (Kanan di Desktop) -->
    <div class="order-1 lg:order-2 flex-1 lg:flex-initial lg:w-1/2 bg-[#16b3ac] lg:bg-white flex flex-col justify-between px-6 py-6 sm:px-12 sm:py-10 lg:p-16 min-h-[100dvh] lg:min-h-0">

      <div class="w-full max-w-md mx-auto my-auto py-4 bg-white border border-slate-100 rounded-[28px] p-6 sm:p-8 shadow-xl lg:bg-transparent lg:border-0 lg:rounded-none lg:p-0 lg:shadow-none">

        <!-- Mobile Brand & Heading -->
        <div class="lg:hidden flex flex-col items-center text-center mb-6">
          <div class="px-5 py-2 rounded-2xl bg-teal-50 border border-teal-100 flex items-center justify-center gap-3 shadow-2xs mb-3.5">
            <img src="/SPRIN.png" alt="Logo SPRIN" width="44" height="44" class="h-11 w-auto object-contain">
            <img src="/logo.png" alt="Logo POGI" width="44" height="44" class="h-11 w-auto object-contain">
          </div>
          <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-teal-50 text-[#0f766e] border border-teal-200 text-xs font-extrabold uppercase tracking-wider mb-2">
            <span class="w-2 h-2 rounded-full bg-[#16b3ac] animate-pulse"></span>
            PORTAL MANDIRI DOKTER SP.OG
          </span>
          <h1 class="text-2xl font-black text-slate-900 tracking-tight">Masuk Akun Dokter POGI</h1>
          <p class="text-sm text-slate-600 mt-1.5 max-w-xs leading-relaxed">
            Gunakan <strong>Nomor STR</strong> dan kata sandi LMS Plataran Sehat Anda.
          </p>
        </div>

        <!-- Desktop Header -->
        <div class="hidden lg:block">
          <div class="text-[11px] font-bold text-[#16b3ac] uppercase tracking-wider flex items-center gap-2">
            <span class="w-2 h-2 rounded-full bg-[#16b3ac] inline-block animate-pulse"></span>
            PORTAL MANDIRI ANGGOTA &bull; SINGLE ACCOUNT LMS PLATARAN SEHAT
          </div>
          <h2 class="text-2xl sm:text-3xl font-extrabold text-slate-900 mt-1.5 tracking-tight">Masuk Portal Dokter Sp.OG</h2>
          <p class="text-xs text-slate-500 mt-1 leading-relaxed">
            Gunakan kredensial <strong>Akun LMS Plataran Sehat</strong> yang sama. Anda dapat masuk menggunakan <strong>No. HP (WhatsApp)</strong>, <strong>Nomor STR</strong>, <strong>Email</strong>, atau <strong>Username LMS</strong>.
          </p>
        </div>

        <form id="pogiDoctorLoginForm" action="{{ route('doctor.login.post') }}" method="POST" class="space-y-4 mt-5">
          @csrf
          @if ($errors->any())
            <div class="p-3 rounded-xl bg-white/95 border border-red-200 text-xs text-red-700 space-y-1 shadow-sm">
              @foreach ($errors->all() as $error)
                <div class="flex items-start gap-1.5 font-semibold">
                  <span class="material-symbols-outlined text-sm shrink-0 mt-0.5">error</span>
                  <span>{{ $error }}</span>
                </div>
              @endforeach
            </div>
          @endif
          @if (session('error'))
            <div class="p-3 rounded-xl bg-white/95 border border-red-200 text-xs text-red-700 flex items-center gap-1.5 font-semibold shadow-sm">
              <span class="material-symbols-outlined text-sm">error</span>
              <span>{{ session('error') }}</span>
            </div>
          @endif
          @if (session('info'))
            <div class="p-3 rounded-xl bg-white/95 border border-emerald-200 text-xs text-[#16b3ac] flex items-center gap-1.5 font-semibold shadow-sm">
              <span class="material-symbols-outlined text-sm">info</span>
              <span>{{ session('info') }}</span>
            </div>
          @endif

          <div>
            <label for="inputIdentifier" class="block text-sm lg:text-xs font-extrabold text-slate-800 lg:text-slate-700 mb-1.5">
              Nomor STR
            </label>
            <div class="relative">
              <span class="material-symbols-outlined absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-500 text-lg">badge</span>
              <input id="inputIdentifier" name="identifier" type="text" inputmode="text" autocomplete="username" maxlength="150" required autofocus
                placeholder="Contoh: 3211100124123456"
                value="{{ old('identifier') }}"
                oninput="formatStrInput(this)"
                class="w-full min-h-[48px] pl-11 pr-4 py-3 bg-slate-50 lg:bg-white border border-slate-300 lg:border-slate-200 rounded-xl text-base font-mono text-slate-900 placeholder:text-slate-400 focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#16b3ac] shadow-2xs transition" />
            </div>
          </div>

          <div>
            <div class="flex items-center justify-between mb-1.5">
              <label for="inputDoctorPassword" class="text-sm lg:text-xs font-extrabold text-slate-800 lg:text-slate-700">Kata Sandi LMS Plataran Sehat</label>
              <a href="https://lms.kemkes.go.id/" target="_blank" rel="noopener noreferrer"
                class="text-xs lg:text-[11px] text-[#0f766e] hover:underline font-bold inline-flex items-center gap-0.5">
                <span>Buka LMS Kemenkes</span>
                <span class="material-symbols-outlined text-[13px]">open_in_new</span>
              </a>
            </div>
            <div class="relative">
              <span class="material-symbols-outlined absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-500 text-lg">vpn_key</span>
              <input id="inputDoctorPassword" name="password" type="password" autocomplete="current-password" required
                placeholder="Masukkan kata sandi LMS Anda"
                class="w-full min-h-[48px] pl-11 pr-12 py-3 bg-slate-50 lg:bg-white border border-slate-300 lg:border-slate-200 rounded-xl text-base text-slate-900 placeholder:text-slate-400 focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#16b3ac] shadow-2xs transition" />
              <button type="button" onclick="toggleDoctorPassVisibility(this)"
                aria-label="Tampilkan atau sembunyikan kata sandi"
                class="material-symbols-outlined absolute right-2 top-1/2 -translate-y-1/2 p-2 text-slate-600 hover:text-slate-900 text-xl cursor-pointer"
                title="Tampilkan/Sembunyikan Kata Sandi">visibility</button>
            </div>
          </div>

          <div class="flex items-center justify-between text-sm lg:text-xs pt-1">
            <label for="rememberDoctorLogin" class="flex items-center gap-2.5 cursor-pointer text-slate-700 font-semibold select-none">
              <input id="rememberDoctorLogin" type="checkbox" name="remember" checked class="w-5 h-5 rounded text-[#16b3ac] focus:ring-2 focus:ring-[#16b3ac] border-slate-300" />
              <span>Ingat sesi saya di perangkat ini</span>
            </label>
          </div>

          <button id="btnDoctorLoginSubmit" type="submit" class="w-full min-h-[50px] py-3.5 px-4 bg-[#16b3ac] hover:bg-[#129993] disabled:opacity-70 disabled:cursor-not-allowed text-white font-extrabold text-base lg:text-sm rounded-xl shadow-lg hover:shadow-xl transition flex items-center justify-center gap-2 cursor-pointer">
            <span id="btnDoctorLoginSubmitLabel">Masuk ke Portofolio SKP Saya</span>
            <span class="material-symbols-outlined text-base" aria-hidden="true">arrow_forward</span>
          </button>
        </form>
      </div>

      <!-- Footer -->
      <div class="w-full max-w-md mx-auto pt-4 pb-2 border-t border-white/20 lg:border-slate-100 flex items-center justify-between text-[11px] text-emerald-100/80 lg:text-slate-400 shrink-0">
        <span>&copy; 2026 Pengurus Pusat POGI</span>
        <span class="text-white lg:text-[#16b3ac] font-bold inline-flex items-center gap-1.5">
          <span class="w-4 h-4 aspect-square inline-flex items-center justify-center shrink-0" data-lottie="/assets/lottie/pogi-sync-wave.json" data-lottie-trigger="autoplay" aria-hidden="true">
            <span data-lottie-fallback class="w-1.5 h-1.5 rounded-full bg-emerald-300 lg:bg-[#16b3ac]"></span>
          </span>
          <span>Terintegrasi LMS Plataran Sehat</span>
        </span>
      </div>
    </div>

    <!-- Branding & Info Side (Desktop Kiri: Hero Dokter Sp.OG + Centered Medallion + Layered Cloud Wave) -->
    <div class="hidden lg:flex lg:order-1 lg:w-1/2 bg-[#063832] pl-10 pr-24 xl:pl-14 xl:pr-28 py-12 text-white flex-col justify-between items-center text-center relative overflow-hidden">
      <!-- Background Hero Visual (Dipertahankan) -->
      <img src="{{ \App\Support\AssetUrl::versioned('assets/images/login-doctor-hero.jpg') }}" alt="" aria-hidden="true"
        class="absolute inset-0 w-full h-full object-cover object-top select-none pointer-events-none" />
      <div class="absolute inset-0 bg-gradient-to-b from-[#063832]/82 via-[#0f766e]/68 to-[#0d9488]/84 pointer-events-none"></div>

      <!-- Subtle Lottie Accent (Top-Left) -->
      <div class="w-full flex items-center justify-start relative z-10">
        <div class="w-10 h-10 aspect-square rounded-full bg-white/12 backdrop-blur-md border border-white/20 p-1 flex items-center justify-center shrink-0"
          data-lottie="/assets/lottie/pogi-telemetry-orbit.json" data-lottie-trigger="autoplay" aria-hidden="true">
          <span data-lottie-fallback class="material-symbols-outlined text-lg text-white/90">stethoscope</span>
        </div>
      </div>

      <!-- Centered Hero Content (Matches Reference Layout) -->
      <div class="my-auto py-8 flex flex-col items-center max-w-sm relative z-10">
        <p class="text-lg xl:text-xl font-bold tracking-wide text-white/95 mb-8">
          Selamat Datang di
        </p>

        <!-- Circular White Medallion Logo -->
        <div class="w-28 h-28 rounded-full bg-white shadow-2xl ring-8 ring-white/15 flex items-center justify-center p-4 mb-5">
          <img src="/logo.png" alt="Logo POGI" class="w-full h-full object-contain" width="80" height="80">
        </div>

        <h1 class="text-2xl xl:text-3xl font-black tracking-tight text-white leading-tight drop-shadow-xs">
          Portal Dokter POGI
        </h1>
        <p class="text-[11px] font-bold uppercase tracking-[0.18em] text-emerald-100/90 mt-1.5">
          Layanan Mandiri Anggota Sp.OG
        </p>

        <p class="text-xs xl:text-sm text-white/85 leading-relaxed mt-6">
          Pantau capaian 160 SKP pada 3 ranah KMK 1111/2026, unggah bukti sertifikat kegiatan, ajukan rekomendasi SIP, dan konsultasi langsung dengan Admin PIC Anda.
        </p>
      </div>

      <!-- Bottom Centered Credits / Institutional Divider -->
      <div class="w-full flex items-center justify-center gap-3 text-[11px] font-semibold tracking-wider text-white/80 uppercase relative z-10">
        <span>PP <strong class="text-white">POGI</strong></span>
        <span class="h-3.5 w-px bg-white/40" aria-hidden="true"></span>
        <span>LMS <strong class="text-white">PLATARAN SEHAT</strong></span>
      </div>

      <!-- Right-Edge Multi-Layered Scalloped Cloud Wave Transition into White Form -->
      <svg aria-hidden="true" viewBox="0 0 140 900" preserveAspectRatio="none"
        class="absolute inset-y-0 -right-px h-full w-24 xl:w-28 pointer-events-none z-20">
        <!-- Back Soft Translucent Cloud Layer -->
        <path fill="rgba(255,255,255,0.22)"
          d="M140,0 L70,0 C40,35 35,95 62,140 C26,175 24,240 58,285 C22,330 28,395 64,435 C28,478 22,545 56,595 C18,645 20,715 58,760 C24,805 26,865 55,900 L140,900 Z" />
        <!-- Middle Semi-Translucent Cloud Layer -->
        <path fill="rgba(255,255,255,0.52)"
          d="M140,0 L86,0 C58,42 56,102 82,148 C48,190 48,252 78,298 C44,345 50,405 84,448 C50,492 44,555 76,605 C40,655 44,722 80,768 C48,812 52,868 76,900 L140,900 Z" />
        <!-- Front Solid White Cloud Layer Merging into Right White Panel -->
        <path fill="#ffffff"
          d="M140,0 L104,0 C78,44 76,105 100,152 C70,196 70,258 98,305 C68,352 72,412 104,455 C72,500 68,562 96,612 C64,662 68,728 100,775 C72,818 76,870 96,900 L140,900 Z" />
      </svg>
    </div>
  </div>

  <script src="{{ \App\Support\AssetUrl::versioned('js/vendor/lottie.min.js') }}"></script>
  <script src="{{ \App\Support\AssetUrl::versioned('js/pogi_lottie.js') }}"></script>
  <script src="{{ \App\Support\AssetUrl::versioned('js/pages/doctor-login.min.js') }}"></script>
  <script src="{{ \App\Support\AssetUrl::versioned('js/navigation.js') }}"></script>
</body>
</html>
