<!DOCTYPE html>
<html lang="id" class="h-full bg-[#031f1e]">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="description" content="Portal resmi pemantauan pemenuhan 160 SKP dan pengurusan SIP Dokter Spesialis Obstetri & Ginekologi se-Indonesia — Pengurus Pusat POGI.">
  <title>POGI SKP Tracker - Masuk Konsol Pemantauan SKP Nasional</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;500;600;700;800&family=JetBrains+Mono:wght@400;500;600;700&family=Public+Sans:wght@400;500;600;700&display=swap">
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&display=swap">
  <!-- Offline-ready local compiled Tailwind CSS (0ms delay, anti-FOUC) -->
  <link rel="stylesheet" href="{{ \App\Support\AssetUrl::versioned('css/tailwind.bundle.css') }}">
  <!-- Core Styles -->
  <link rel="stylesheet" href="{{ \App\Support\AssetUrl::versioned('css/style.css') }}">
</head>
<body class="h-full bg-white lg:bg-[#031f1e] text-slate-800 antialiased font-sans">
  <div class="flex min-h-screen min-h-[100dvh] w-full flex-col lg:flex-row bg-white lg:bg-[#031f1e] overflow-x-hidden">

    <!-- Mobile Editorial Hero Header (Top-Full-Bleed + 3-Layer Horizontal Liquid S-Curve) -->
    <div class="lg:hidden relative w-full bg-[#063832] text-white overflow-hidden shrink-0 flex flex-col items-center justify-center text-center"
      style="min-height: 256px; padding: 34px 24px 70px 24px;">
      <img src="{{ \App\Support\AssetUrl::versioned('assets/images/login-admin-hero.jpg') }}" alt="" aria-hidden="true"
        class="absolute inset-0 w-full h-full object-cover object-center select-none pointer-events-none" />
      <div class="absolute inset-0 pointer-events-none"
        style="background: linear-gradient(180deg, rgba(4, 34, 30, 0.84) 0%, rgba(6, 56, 50, 0.56) 58%, rgba(3, 28, 25, 0.88) 100%);"></div>

      <div class="relative z-10 flex flex-col items-center">
        <div class="flex items-center justify-center shrink-0" style="gap: 16px; margin-bottom: 14px;">
          <img src="/SPRIN.png" alt="Logo SPRIN"
            style="height: 44px; width: auto; object-fit: contain; filter: brightness(0) invert(1) drop-shadow(0 3px 10px rgba(0, 0, 0, 0.35));" width="44" height="44">
          <span style="display:inline-block;height:30px;width:1px;background:rgba(255,255,255,0.34);" aria-hidden="true"></span>
          <img src="/logo.png" alt="Logo POGI"
            style="height: 44px; width: auto; object-fit: contain; filter: drop-shadow(0 3px 12px rgba(0, 0, 0, 0.45));" width="44" height="44">
        </div>
        <p class="uppercase font-bold" style="font-size: 10px; letter-spacing: 0.22em; color: #99f6e4; margin-bottom: 4px;">
          Selamat Datang di
        </p>
        <h1 class="font-extrabold text-white leading-tight" style="font-size: 26px; letter-spacing: -0.02em;">
          POGI SKP Tracker
        </h1>
        <p class="mt-1 font-semibold" style="font-size: 11px; color: rgba(255, 255, 255, 0.82);">
          35 Cabang POGI &bull; Mandatori 160 SKP / 5 Tahun
        </p>
      </div>

      <!-- Bottom Horizontal 3-Layer Liquid S-Curve Merging into White Form Sheet -->
      <svg aria-hidden="true" viewBox="0 0 600 72" preserveAspectRatio="none"
        style="position:absolute;left:0;right:0;bottom:-1px;width:100%;height:50px;pointer-events:none;z-index:20;display:block;">
        <path fill="rgba(22, 179, 172, 0.32)"
          d="M0,72 L0,28 C140,4 280,58 430,28 C510,12 560,18 600,32 L600,72 Z" />
        <path fill="rgba(153, 246, 228, 0.48)"
          d="M0,72 L0,38 C155,14 295,62 445,36 C520,22 565,28 600,40 L600,72 Z" />
        <path fill="#ffffff"
          d="M0,72 L0,48 C165,24 305,68 460,44 C530,32 570,38 600,48 L600,72 Z" />
      </svg>
    </div>

    <!-- Form Autentikasi (Kanan di Desktop, Full-Width White Sheet di Mobile) -->
    <div class="order-1 lg:order-2 flex-1 lg:flex-initial lg:w-1/2 bg-white flex flex-col justify-between px-6 pt-3 pb-6 sm:px-10 sm:py-8 lg:p-16">
      
      <!-- Top / Center Content Wrapper -->
      <div class="w-full max-w-md mx-auto my-auto">
        
        <!-- Mobile Compact Form Heading -->
        <div class="lg:hidden mb-4">
          <div class="text-[10px] font-bold text-[#16b3ac] uppercase tracking-wider flex items-center gap-1.5">
            <span class="w-1.5 h-1.5 rounded-full bg-[#16b3ac] inline-block animate-pulse"></span>
            KONSOL PENGURUS POGI
          </div>
          <h2 class="text-xl font-extrabold text-slate-900 mt-1 tracking-tight">Masuk Sistem SKP POGI</h2>
          <p class="text-xs text-slate-500 mt-0.5 leading-relaxed">
            Gunakan ID Pengurus atau email resmi POGI Anda.
          </p>
        </div>

        <!-- Desktop Header (Clean Left-Aligned, Non-Redundant) -->
        <div class="hidden lg:block">
          <div class="text-[11px] font-bold text-[#16b3ac] uppercase tracking-wider flex items-center gap-2">
            <span class="w-2 h-2 rounded-full bg-[#16b3ac] inline-block animate-pulse"></span>
            KONSOL PENGURUS PUSAT &amp; CABANG POGI
          </div>
          <h2 class="text-2xl sm:text-3xl font-extrabold text-slate-900 mt-1.5 tracking-tight">Masuk Sistem SKP POGI</h2>
          <p class="text-xs text-slate-500 mt-1.5 leading-relaxed">
            Silakan masuk menggunakan ID Pengurus atau email resmi POGI serta kata sandi akun Anda.
          </p>
        </div>

        <form id="pogiLoginForm" action="{{ route('login.post') }}" method="POST" class="space-y-4 mt-6">
          @csrf
          @if ($errors->any())
            <div class="p-3 rounded-xl bg-white/95 border border-red-200 text-xs text-red-700 space-y-1 shadow-sm">
              @foreach ($errors->all() as $error)
                <div class="flex items-center gap-1.5 font-semibold">
                  <span class="material-symbols-outlined text-sm">error</span>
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
            <label for="inputEmail" class="block text-sm lg:text-xs font-bold text-slate-800 lg:text-slate-700 mb-1.5">ID Pengurus / Email Resmi POGI</label>
            <div class="relative">
              <span class="material-symbols-outlined absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-500 text-lg pointer-events-none" aria-hidden="true">person</span>
              <input id="inputEmail" name="email" type="text" autocomplete="username" required placeholder="Contoh: nama@pogi.or.id" value="{{ old('email') }}" class="w-full min-h-[48px] pl-11 pr-4 py-3 bg-slate-50/90 lg:bg-white border border-slate-300 lg:border-slate-200 rounded-xl text-base lg:text-xs text-slate-900 placeholder:text-slate-400 focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#16b3ac] shadow-2xs transition" />
            </div>
          </div>

          <div>
            <div class="flex items-center justify-between mb-1.5">
              <label for="inputPassword" class="text-sm lg:text-xs font-bold text-slate-800 lg:text-slate-700">Kata Sandi</label>
              <button type="button" onclick="toggleLoginHelpDisclosure()" aria-expanded="false" aria-controls="loginHelpDisclosure" id="loginHelpBtn" class="text-xs lg:text-[11px] text-[#0f766e] hover:underline font-semibold cursor-pointer">Bantuan Akses?</button>
            </div>
            <div class="relative">
              <span class="material-symbols-outlined absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-500 text-lg pointer-events-none" aria-hidden="true">lock</span>
              <input id="inputPassword" name="password" type="password" autocomplete="current-password" required placeholder="Masukkan kata sandi akun" class="w-full min-h-[48px] pl-11 pr-12 py-3 bg-slate-50/90 lg:bg-white border border-slate-300 lg:border-slate-200 rounded-xl text-base lg:text-xs text-slate-900 placeholder:text-slate-400 focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#16b3ac] shadow-2xs transition" />
              <button type="button" onclick="togglePassVisibility(this)" aria-label="Tampilkan atau sembunyikan kata sandi" class="material-symbols-outlined absolute right-2 top-1/2 -translate-y-1/2 p-2 text-slate-600 hover:text-slate-900 text-xl cursor-pointer">visibility</button>
            </div>
            <div id="loginHelpDisclosure" role="region" aria-live="polite" class="hidden mt-2 p-3 rounded-xl bg-teal-50/80 border border-teal-200 text-xs lg:text-[11px] text-slate-700 leading-relaxed shadow-2xs">
              Silakan hubungi <strong>Sekretariat Pengurus Pusat POGI</strong> atau Super Admin cabang untuk bantuan reset kata sandi akun pengurus Anda.
            </div>
          </div>

          <div class="flex items-center justify-between text-sm lg:text-xs pt-1">
            <label for="rememberLogin" class="flex items-center gap-2.5 cursor-pointer text-slate-700 font-semibold select-none">
              <input id="rememberLogin" type="checkbox" name="remember" checked class="w-5 h-5 rounded text-[#16b3ac] focus:ring-2 focus:ring-[#16b3ac] border-slate-300" />
              <span>Ingat sesi pengurus di perangkat ini</span>
            </label>
          </div>

          <button id="btnLoginSubmit" type="submit" class="w-full min-h-[50px] py-3.5 px-4 bg-[#0f766e] hover:bg-[#16b3ac] lg:bg-[#16b3ac] lg:hover:bg-[#129993] disabled:opacity-70 disabled:cursor-not-allowed text-white font-extrabold text-base lg:text-sm rounded-xl shadow-md hover:shadow-lg transition flex items-center justify-center gap-2 cursor-pointer">
            <span id="btnLoginSubmitLabel">Masuk ke Konsol SKP POGI</span>
            <span class="material-symbols-outlined text-base" aria-hidden="true">arrow_forward</span>
          </button>
        </form>
      </div>

      <!-- Footer Pinned at Bottom -->
      <div class="w-full max-w-md mx-auto pt-4 pb-2 border-t border-slate-200/60 lg:border-slate-100 flex items-center justify-between text-[11px] text-slate-500 lg:text-slate-400 shrink-0">
        <span>&copy; 2026 Pengurus Pusat POGI</span>
        <span class="text-[#0f766e] lg:text-[#16b3ac] font-bold inline-flex items-center gap-1.5">
          <span class="w-4 h-4 aspect-square inline-flex items-center justify-center shrink-0" data-lottie="/assets/lottie/pogi-telemetry-orbit.json" data-lottie-trigger="autoplay" aria-hidden="true">
            <span data-lottie-fallback class="w-1.5 h-1.5 rounded-full bg-[#16b3ac]"></span>
          </span>
          <span>Sistem Pemantauan 35 Cabang</span>
        </span>
      </div>
    </div>

    <!-- Branding & Info Side (Desktop Kiri: Header di Atas Map, Map Bersih di Tengah, Deskripsi & Footer di Bawah Map) -->
    <div class="hidden lg:flex lg:order-1 lg:w-1/2 bg-[#063832] text-white flex-col justify-between items-center text-center relative overflow-hidden"
      style="padding: 40px 114px 36px 44px;">
      <!-- Background Hero Visual (Dipertahankan) -->
      <img src="{{ \App\Support\AssetUrl::versioned('assets/images/login-admin-hero.jpg') }}" alt="" aria-hidden="true"
        class="absolute inset-0 w-full h-full object-cover object-center select-none pointer-events-none" />
      <div class="absolute inset-0 pointer-events-none"
        style="background: linear-gradient(180deg, rgba(4, 34, 30, 0.86) 0%, rgba(6, 56, 50, 0.42) 34%, rgba(6, 56, 50, 0.16) 52%, rgba(6, 56, 50, 0.48) 70%, rgba(3, 28, 25, 0.92) 100%);"></div>

      <!-- Blok Atas: Logo SPRIN | POGI + Eyebrow Halus + Judul Tegas di Atas Peta Nusantara -->
      <div class="w-full flex flex-col items-center relative z-10" style="max-width: 440px;">
        <!-- Dual-Logo Clean Floating Emblem -->
        <div class="flex items-center justify-center shrink-0" style="gap: 20px; margin-bottom: 18px;">
          <img src="/SPRIN.png" alt="Logo SPRIN"
            style="height: 58px; width: auto; object-fit: contain; filter: brightness(0) invert(1) drop-shadow(0 4px 12px rgba(0, 0, 0, 0.35));" width="58" height="58">
          <span style="display:inline-block;height:40px;width:1px;background:rgba(255,255,255,0.32);" aria-hidden="true"></span>
          <img src="/logo.png" alt="Logo POGI"
            style="height: 58px; width: auto; object-fit: contain; filter: drop-shadow(0 4px 14px rgba(0, 0, 0, 0.45));" width="58" height="58">
        </div>

        <p class="uppercase font-bold" style="font-size: 11px; letter-spacing: 0.24em; color: #99f6e4; margin-bottom: 6px;">
          Selamat Datang di
        </p>

        <h1 class="font-extrabold text-white leading-tight" style="font-size: 34px; letter-spacing: -0.02em;">
          POGI SKP Tracker
        </h1>
        <p class="uppercase font-semibold mt-1" style="font-size: 11px; letter-spacing: 0.16em; color: rgba(255, 255, 255, 0.78);">
          Perkumpulan Obstetri &amp; Ginekologi Indonesia
        </p>
        <div style="width: 56px; height: 2px; border-radius: 9999px; margin-top: 14px; background: linear-gradient(90deg, transparent, #2dd4bf, transparent);" aria-hidden="true"></div>
      </div>

      <!-- Ruang Tengah Terbuka: Peta Nusantara Tampil Utuh Tanpa Tertutup Teks -->
      <div class="w-full relative z-10" style="flex: 1 1 auto; min-height: 190px;" aria-hidden="true"></div>

      <!-- Blok Bawah (Opsi A): Frosted Dark Glass Card + 3 Angka Kunci + Footer -->
      <div class="w-full flex flex-col items-center relative z-10" style="max-width: 440px;">
        <div class="w-full text-center"
          style="background: rgba(4, 34, 30, 0.48); backdrop-filter: blur(14px); -webkit-backdrop-filter: blur(14px); border: 1px solid rgba(153, 246, 228, 0.18); border-radius: 20px; padding: 18px 20px; box-shadow: 0 14px 36px rgba(0, 0, 0, 0.28);">
          <p style="font-size: 12.5px; line-height: 1.55; color: rgba(255, 255, 255, 0.88); margin-bottom: 14px;">
            Pemantauan mandatori SKP dan pendampingan perpanjangan SIP bagi Dokter Spesialis Obstetri &amp; Ginekologi se-Indonesia.
          </p>
          <div style="display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 8px; padding-top: 14px; border-top: 1px solid rgba(255, 255, 255, 0.12);">
            <div>
              <div class="font-extrabold text-white" style="font-size: 16px;">160 SKP</div>
              <div style="font-size: 10px; color: #99f6e4; margin-top: 2px; font-weight: 600;">Target 5 Tahun</div>
            </div>
            <div style="border-left: 1px solid rgba(255, 255, 255, 0.14); border-right: 1px solid rgba(255, 255, 255, 0.14);">
              <div class="font-extrabold text-white" style="font-size: 16px;">35 Cabang</div>
              <div style="font-size: 10px; color: #99f6e4; margin-top: 2px; font-weight: 600;">Se-Indonesia</div>
            </div>
            <div>
              <div class="font-extrabold text-white" style="font-size: 16px;">3 Ranah</div>
              <div style="font-size: 10px; color: #99f6e4; margin-top: 2px; font-weight: 600;">KMK 1111/2026</div>
            </div>
          </div>
        </div>

        <div class="w-full flex items-center justify-center gap-3 text-[11px] font-semibold tracking-wider text-white/75 uppercase" style="margin-top: 16px;">
          <span>PP <strong class="text-white">POGI</strong></span>
          <span style="display:inline-block;height:13px;width:1px;background:rgba(255,255,255,0.35);" aria-hidden="true"></span>
          <span>35 <strong class="text-white">CABANG INDONESIA</strong></span>
        </div>
      </div>

      <!-- Right-Edge Smooth Liquid 3-Layer S-Curve Transition into White Form (Opsi 1) -->
      <svg aria-hidden="true" viewBox="0 0 120 900" preserveAspectRatio="none"
        style="position:absolute;top:0;bottom:0;right:-2px;height:100%;width:96px;pointer-events:none;z-index:20;display:block;">
        <!-- Back Soft Teal Ribbon -->
        <path fill="rgba(22, 179, 172, 0.28)"
          d="M120,0 L62,0 C10,160 12,320 52,470 C92,620 82,770 36,900 L120,900 Z" />
        <!-- Middle Soft Mint Ribbon -->
        <path fill="rgba(153, 246, 228, 0.44)"
          d="M120,0 L78,0 C28,175 34,335 70,485 C106,635 94,780 54,900 L120,900 Z" />
        <!-- Front Solid White Smooth S-Curve Merging into Right Panel -->
        <path fill="#ffffff"
          d="M120,0 L94,0 C48,185 52,350 86,500 C116,645 106,785 72,900 L120,900 Z" />
      </svg>
    </div>
  </div>

  <script src="{{ \App\Support\AssetUrl::versioned('js/vendor/lottie.min.js') }}"></script>
  <script src="{{ \App\Support\AssetUrl::versioned('js/pogi_lottie.js') }}"></script>
  <script src="{{ \App\Support\AssetUrl::versioned('js/navigation.js') }}"></script>
  <script src="{{ \App\Support\AssetUrl::versioned('js/pages/login.min.js') }}"></script>
</body>
</html>
