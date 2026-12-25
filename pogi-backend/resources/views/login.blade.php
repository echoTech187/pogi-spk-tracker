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
<body class="h-full bg-gradient-to-br from-[#d9f3ef] via-[#e4eff8] to-[#ede9fe] lg:bg-none lg:bg-[#031f1e] text-slate-800 antialiased font-sans">
  <div class="flex min-h-screen min-h-[100dvh] w-full flex-col lg:flex-row bg-transparent lg:bg-[#031f1e] overflow-x-hidden">

    <!-- Form Autentikasi (Kanan di Desktop, Soft Pastel Glass Card di Mobile) -->
    <div class="order-1 lg:order-2 flex-1 lg:flex-initial lg:w-1/2 bg-transparent lg:bg-white flex flex-col justify-between px-4 py-6 sm:px-10 sm:py-10 lg:p-16 min-h-[100dvh] lg:min-h-0">
      
      <!-- Top / Center Content Wrapper -->
      <div class="w-full max-w-md mx-auto my-auto bg-white border border-slate-100 rounded-[28px] p-6 sm:p-8 shadow-[0_18px_45px_-12px_rgba(15,23,42,0.08)] lg:bg-transparent lg:border-0 lg:rounded-none lg:p-0 lg:shadow-none">
        
        <!-- Mobile Brand & Heading -->
        <div class="lg:hidden flex flex-col items-center text-center mb-5">
          <div class="px-4 py-2 flex items-center justify-center gap-3 mb-3.5">
            <img src="/logo.png" alt="Logo POGI" width="48" height="48" class="h-16 w-auto object-contain">
          </div>
          <h1 class="text-xl font-black text-slate-900 tracking-tight">Masuk Sistem SKP POGI</h1>
          <p class="text-xs text-slate-500 mt-1 max-w-xs leading-relaxed">
            Portal resmi pemantauan 160 SKP dokter spesialis obstetri &amp; ginekologi
          </p>
        </div>

        <!-- Desktop Header (Clean Left-Aligned) -->
        <div class="hidden lg:block">
          <div class="text-[11px] font-bold text-[#16b3ac] uppercase tracking-wider flex items-center gap-2">
            <span class="w-2 h-2 rounded-full bg-[#16b3ac] inline-block animate-pulse"></span>
            PORTAL MONITORING PUSAT &amp; CABANG POGI
          </div>
          <h2 class="text-2xl sm:text-3xl font-extrabold text-slate-900 mt-1.5 tracking-tight">Masuk Sistem SKP POGI</h2>
          <p class="text-xs text-slate-500 mt-1 leading-relaxed">
            Sistem terpusat pemantauan kewajiban 160 SKP / 5 tahun bagi dokter spesialis obstetri &amp; ginekologi di 35 cabang POGI di Indonesia (3 Subbidang: Pelayanan, Pengabdian, Pembelajaran).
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
      <div class="w-full max-w-md mx-auto pt-4 pb-2 border-t border-slate-200/60 lg:border-slate-100 flex items-center justify-center lg:justify-between text-[11px] text-slate-500 lg:text-slate-400 shrink-0">
        <span>&copy; 2026 Pengurus Pusat POGI</span>
      </div>
    </div>

    <!-- Branding & Info Side (Desktop Kiri: Visual Institusional Jaringan 35 Cabang POGI Nusantara) -->
    <div class="hidden lg:flex lg:order-1 lg:w-1/2 bg-[#063832] p-8 lg:p-12 text-white flex-col justify-between relative overflow-hidden">
      <img src="{{ \App\Support\AssetUrl::versioned('assets/images/login-admin-hero.jpg') }}" alt="" aria-hidden="true"
        class="absolute inset-0 w-full h-full object-cover object-center select-none pointer-events-none" />
      <div class="absolute inset-0 bg-gradient-to-b from-[#042421]/80 via-[#063832]/25 to-[#031f1c]/92 pointer-events-none"></div>

      <!-- Top Header Brand -->
      <div class="flex items-center justify-between gap-4 relative z-10">
        <div class="flex items-center gap-3.5 min-w-0">
          <div class="flex items-center gap-2.5 px-3 py-1.5 rounded-2xl bg-white/95 shadow-sm shrink-0">
            <img src="/SPRIN.png" alt="Logo SPRIN" class="h-9 w-auto object-contain" width="36" height="36">
            <img src="/logo.png" alt="Logo POGI" class="h-9 w-auto object-contain" width="36" height="36">
          </div>
          <div>
            <h1 class="text-xl lg:text-2xl font-extrabold text-white leading-none drop-shadow-xs">POGI SKP TRACKER</h1>
            <p class="text-[11px] text-emerald-200 font-bold uppercase tracking-wider mt-1">Perkumpulan Obstetri dan Ginekologi Indonesia</p>
          </div>
        </div>
        <div class="w-12 h-12 aspect-square rounded-2xl bg-white/15 backdrop-blur-md border border-white/25 p-1 flex items-center justify-center shrink-0"
          data-lottie="/assets/lottie/pogi-telemetry-orbit.json" data-lottie-trigger="autoplay" aria-hidden="true">
          <span data-lottie-fallback class="material-symbols-outlined text-xl text-white">monitoring</span>
        </div>
      </div>

      <!-- Bottom Institutional Highlights (Leaves center Nusantara constellation unobstructed) -->
      <div class="mt-auto pt-32 space-y-5 relative z-10">
        <div>
          <h3 class="text-2xl lg:text-3xl font-extrabold text-white leading-tight drop-shadow-xs">
            Pemenuhan Mandatori 160 SKP / 5 Tahun Dokter Spesialis Obstetri &amp; Ginekologi
          </h3>
          <p class="text-sm text-emerald-50/85 mt-2 leading-relaxed">
            Menyelaraskan pemantauan kepatuhan SKP dan pendampingan perpanjangan SIP bagi seluruh dokter Sp.OG di 35 cabang daerah Indonesia.
          </p>
        </div>

        <!-- Metric Snapshot Bar (Dark Glassmorphic) -->
        <div class="p-4 rounded-2xl bg-white/12 backdrop-blur-md border border-white/20 flex items-center justify-between text-xs">
          <div>
            <div class="text-[10px] text-emerald-200 uppercase font-bold">Cakupan Wilayah</div>
            <div class="text-base font-extrabold text-white mt-0.5">35 Cabang POGI</div>
          </div>
          <div class="h-8 w-px bg-white/20"></div>
          <div>
            <div class="text-[10px] text-emerald-200 uppercase font-bold">Standar Regulasi</div>
            <div class="text-base font-extrabold text-white mt-0.5">160 SKP / 5 Thn</div>
          </div>
          <div class="h-8 w-px bg-white/20"></div>
          <div>
            <div class="text-[10px] text-emerald-200 uppercase font-bold">Rujukan Nasional</div>
            <div class="text-base font-extrabold text-white mt-0.5">Plataran Sehat</div>
          </div>
        </div>

        <!-- Bottom Info -->
        <div class="text-[11px] text-emerald-100/80 pt-3 border-t border-white/20">
          Sekretariat Pengurus Pusat Perkumpulan Obstetri dan Ginekologi Indonesia
        </div>
      </div>
    </div>
  </div>

  <script src="{{ \App\Support\AssetUrl::versioned('js/vendor/lottie.min.js') }}"></script>
  <script src="{{ \App\Support\AssetUrl::versioned('js/pogi_lottie.js') }}"></script>
  <script src="{{ \App\Support\AssetUrl::versioned('js/navigation.js') }}"></script>
  <script src="{{ \App\Support\AssetUrl::versioned('js/pages/login.min.js') }}"></script>
</body>
</html>
