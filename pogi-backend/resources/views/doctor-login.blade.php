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
    <div class="hidden lg:flex lg:order-1 lg:w-1/2 bg-[#063832] text-white flex-col justify-between items-center text-center relative overflow-hidden"
      style="padding: 44px 132px 44px 48px;">
      <!-- Background Hero Visual (Dipertahankan) -->
      <img src="{{ \App\Support\AssetUrl::versioned('assets/images/login-doctor-hero.jpg') }}" alt="" aria-hidden="true"
        class="absolute inset-0 w-full h-full object-cover object-top select-none pointer-events-none" />
      <div class="absolute inset-0 pointer-events-none"
        style="background: linear-gradient(180deg, rgba(6, 56, 50, 0.78) 0%, rgba(15, 118, 110, 0.56) 50%, rgba(4, 38, 34, 0.88) 100%);"></div>

      <!-- Subtle Lottie Accent (Top-Left) -->
      <div class="w-full flex items-center justify-start relative z-10">
        <div class="w-10 h-10 aspect-square rounded-full bg-white/10 backdrop-blur-md border border-white/20 p-1 flex items-center justify-center shrink-0"
          data-lottie="/assets/lottie/pogi-telemetry-orbit.json" data-lottie-trigger="autoplay" aria-hidden="true">
          <span data-lottie-fallback class="material-symbols-outlined text-lg text-white">stethoscope</span>
        </div>
      </div>

      <!-- Centered Hero Content (Matches Reference Layout) -->
      <div class="my-auto py-6 flex flex-col items-center relative z-10" style="max-width: 390px;">
        <p class="text-lg font-bold tracking-wide text-white/95" style="margin-bottom: 28px;">
          Selamat Datang di
        </p>

        <!-- Circular White Medallion Logo -->
        <div class="rounded-full bg-white flex items-center justify-center shrink-0"
          style="width: 112px; height: 112px; padding: 18px; margin-bottom: 20px; box-shadow: 0 18px 40px rgba(0, 0, 0, 0.28), 0 0 0 10px rgba(255, 255, 255, 0.14);">
          <img src="/logo.png" alt="Logo POGI" style="width: 74px; height: 74px; object-fit: contain;" width="74" height="74">
        </div>

        <h1 class="text-2xl lg:text-3xl font-extrabold tracking-tight text-white leading-tight">
          Portal Dokter POGI
        </h1>
        <p class="text-[11px] font-bold uppercase text-emerald-100 mt-1.5" style="letter-spacing: 0.16em;">
          Layanan Mandiri Anggota Sp.OG
        </p>

        <p class="text-xs lg:text-sm text-white/85 leading-relaxed mt-5">
          Pantau capaian 160 SKP pada 3 ranah KMK 1111/2026, unggah bukti sertifikat kegiatan, ajukan rekomendasi SIP, dan konsultasi langsung dengan Admin PIC Anda.
        </p>
      </div>

      <!-- Bottom Centered Institutional Footer -->
      <div class="w-full flex items-center justify-center gap-3 text-[11px] font-semibold tracking-wider text-white/80 uppercase relative z-10">
        <span>PP <strong class="text-white">POGI</strong></span>
        <span style="display:inline-block;height:14px;width:1px;background:rgba(255,255,255,0.42);" aria-hidden="true"></span>
        <span>LMS <strong class="text-white">PLATARAN SEHAT</strong></span>
      </div>

      <!-- Right-Edge Multi-Layered Scalloped Cloud Wave Transition into White Form -->
      <svg aria-hidden="true" viewBox="0 0 150 900" preserveAspectRatio="none"
        style="position:absolute;top:0;bottom:0;right:-2px;height:100%;width:124px;pointer-events:none;z-index:20;display:block;">
        <!-- Back Soft Translucent Cloud Layer -->
        <path fill="rgba(255,255,255,0.22)"
          d="M150,0 L72,0 C34,26 26,88 58,130 C20,168 18,236 56,280 C18,322 22,390 62,434 C22,478 18,546 54,594 C16,642 18,712 58,758 C22,804 24,864 56,900 L150,900 Z" />
        <!-- Middle Semi-Translucent Cloud Layer -->
        <path fill="rgba(255,255,255,0.52)"
          d="M150,0 L92,0 C58,34 54,96 82,140 C48,182 46,248 80,294 C44,338 48,402 86,446 C48,490 44,556 78,604 C42,652 44,720 82,766 C48,812 52,868 78,900 L150,900 Z" />
        <!-- Front Solid White Cloud Layer Merging Seamlessly into Right White Panel -->
        <path fill="#ffffff"
          d="M150,0 L110,0 C80,38 78,100 104,146 C72,190 72,254 102,302 C70,348 74,410 108,454 C74,498 70,562 100,612 C68,660 72,726 104,774 C76,818 80,870 100,900 L150,900 Z" />
      </svg>
    </div>
  </div>

  <script src="{{ \App\Support\AssetUrl::versioned('js/vendor/lottie.min.js') }}"></script>
  <script src="{{ \App\Support\AssetUrl::versioned('js/pogi_lottie.js') }}"></script>
  <script src="{{ \App\Support\AssetUrl::versioned('js/pages/doctor-login.min.js') }}"></script>
  <script src="{{ \App\Support\AssetUrl::versioned('js/navigation.js') }}"></script>
</body>
</html>
