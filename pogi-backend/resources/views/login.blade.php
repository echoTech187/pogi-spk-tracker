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
  <link rel="stylesheet" href="/css/login-fallback.css">
  <!-- Tailwind CSS CDN (Progressive Enhancement) -->
  <script src="https://cdn.tailwindcss.com"></script>
  <!-- Core Styles -->
  <link rel="stylesheet" href="/css/style.css">
</head>
<body class="h-full bg-[#16b3ac] lg:bg-[#031f1e] text-slate-800 antialiased font-sans">
  <div class="flex min-h-screen min-h-[100dvh] w-full flex-col lg:flex-row bg-[#16b3ac] lg:bg-[#031f1e] overflow-x-hidden">

    <!-- Form Autentikasi (Kanan di Desktop, Full Immersion Teal di Mobile) -->
    <div class="order-1 lg:order-2 flex-1 lg:flex-initial lg:w-1/2 bg-[#16b3ac] lg:bg-white flex flex-col justify-between px-6 py-6 sm:px-12 sm:py-10 lg:p-16 min-h-[100dvh] lg:min-h-0">
      
      <!-- Top / Center Content Wrapper -->
      <div class="w-full max-w-md mx-auto my-auto py-2 sm:py-4">
        
        <!-- Mobile Brand & Heading (Full Immersion Teal) -->
        <div class="lg:hidden flex flex-col items-center text-center mb-6">
          <div class="px-5 py-2.5 rounded-2xl bg-white/10 backdrop-blur-xs border border-white/20 flex items-center justify-center gap-3 shadow-md mb-3.5">
            <img src="/SPRIN.png" alt="Logo SPRIN" width="44" height="44" class="h-11 w-auto object-contain">
            <img src="/logo.png" alt="Logo POGI" width="44" height="44" class="h-11 w-auto object-contain">
          </div>
          <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-white/15 text-white border border-white/25 text-[10px] font-extrabold uppercase tracking-wider mb-2">
            <span class="w-1.5 h-1.5 rounded-full bg-emerald-300 animate-pulse"></span>
            POGI SKP TRACKER
          </span>
          <h1 class="text-2xl font-black text-white tracking-tight">Masuk Sistem SKP POGI</h1>
          <p class="text-xs text-emerald-100/90 mt-1 max-w-xs leading-relaxed">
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
            Sistem terpusat pemantauan kewajiban 160 SKP / 5 tahun bagi dokter spesialis obstetri &amp; ginekologi di 38 provinsi di Indonesia (3 Subbidang: Pelayanan, Pengabdian, Pembelajaran).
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
            <label for="inputEmail" class="block text-xs font-bold text-white lg:text-slate-700 mb-1.5">ID Pengurus / Email Resmi POGI</label>
            <div class="relative">
              <span class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 text-slate-500 text-base pointer-events-none" aria-hidden="true">person</span>
              <input id="inputEmail" name="email" type="text" autocomplete="username" required placeholder="Contoh: nama@pogi.or.id" value="{{ old('email') }}" class="w-full pl-10 pr-4 py-2.5 bg-white border border-white/30 lg:border-slate-200 rounded-xl text-base sm:text-xs text-slate-800 placeholder:text-slate-400 focus:outline-none focus:ring-2 focus:ring-emerald-300 lg:focus:ring-[#16b3ac] shadow-sm transition" />
            </div>
          </div>

          <div>
            <div class="flex items-center justify-between mb-1.5">
              <label for="inputPassword" class="text-xs font-bold text-white lg:text-slate-700">Kata Sandi</label>
              <button type="button" onclick="toggleLoginHelpDisclosure()" aria-expanded="false" aria-controls="loginHelpDisclosure" id="loginHelpBtn" class="text-[11px] text-emerald-100 hover:text-white font-semibold underline decoration-white/30 lg:decoration-transparent lg:text-[#16b3ac] lg:hover:underline cursor-pointer">Bantuan Akses?</button>
            </div>
            <div class="relative">
              <span class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 text-slate-500 text-base pointer-events-none" aria-hidden="true">lock</span>
              <input id="inputPassword" name="password" type="password" autocomplete="current-password" required placeholder="Masukkan kata sandi akun" class="w-full pl-10 pr-11 py-2.5 bg-white border border-white/30 lg:border-slate-200 rounded-xl text-base sm:text-xs text-slate-800 placeholder:text-slate-400 focus:outline-none focus:ring-2 focus:ring-emerald-300 lg:focus:ring-[#16b3ac] shadow-sm transition" />
              <button type="button" onclick="togglePassVisibility(this)" aria-label="Tampilkan atau sembunyikan kata sandi" class="material-symbols-outlined absolute right-2 top-1/2 -translate-y-1/2 p-1.5 text-slate-500 hover:text-slate-700 text-base cursor-pointer">visibility</button>
            </div>
            <div id="loginHelpDisclosure" role="region" aria-live="polite" class="hidden mt-2 p-3 rounded-xl bg-white/95 lg:bg-teal-50/80 border border-white/40 lg:border-teal-200 text-[11px] text-slate-700 leading-relaxed shadow-2xs">
              Silakan hubungi <strong>Sekretariat Pengurus Pusat POGI</strong> atau Super Admin cabang untuk bantuan reset kata sandi akun pengurus Anda.
            </div>
          </div>

          <div class="flex items-center justify-between text-xs pt-1">
            <label class="flex items-center gap-2 cursor-pointer text-white/95 lg:text-slate-600 font-medium select-none">
              <input type="checkbox" name="remember" checked class="w-4 h-4 rounded text-slate-900 lg:text-[#16b3ac] focus:ring-2 focus:ring-white lg:focus:ring-[#16b3ac] border-white/40 lg:border-slate-300" />
              <span>Ingat sesi pengurus di perangkat ini</span>
            </label>
          </div>

          <button id="btnLoginSubmit" type="submit" class="w-full py-3 px-4 bg-slate-900 hover:bg-slate-800 lg:bg-[#16b3ac] lg:hover:bg-[#129993] disabled:opacity-70 disabled:cursor-not-allowed text-white font-extrabold text-sm rounded-xl shadow-lg hover:shadow-xl transition flex items-center justify-center gap-2 cursor-pointer">
            <span id="btnLoginSubmitLabel">Masuk ke Konsol SKP POGI</span>
            <span class="material-symbols-outlined text-base" aria-hidden="true">arrow_forward</span>
          </button>
        </form>

        <!-- B2C Doctor Portal Switcher -->
        <div class="mt-5 p-3.5 rounded-2xl bg-white/15 lg:bg-teal-50/70 border border-white/25 lg:border-teal-200 flex items-center justify-between gap-3">
          <div class="text-[11px] text-white lg:text-slate-700">
            <span class="font-bold block lg:text-slate-900">Dokter Spesialis Obgyn (B2C)?</span>
            <span class="opacity-90">Masuk dengan No. HP / STR / Email &amp; Akun LMS.</span>
          </div>
          <a href="{{ route('doctor.login') }}" class="shrink-0 px-3 py-1.5 rounded-xl bg-white hover:bg-teal-50 text-[#0f8b85] border border-white/40 lg:border-teal-200 text-[11px] font-extrabold transition shadow-2xs inline-flex items-center gap-1">
            <span>Portal Dokter</span>
            <span class="material-symbols-outlined text-xs">stethoscope</span>
          </a>
        </div>
      </div>

      <!-- Footer Pinned at Bottom -->
      <div class="w-full max-w-md mx-auto pt-4 pb-2 border-t border-white/20 lg:border-slate-100 flex items-center justify-between text-[11px] text-emerald-100/80 lg:text-slate-400 shrink-0">
        <span>&copy; 2026 Pengurus Pusat POGI</span>
        <span class="text-white lg:text-[#16b3ac] font-bold inline-flex items-center gap-1.5">
          <span class="w-4 h-4 aspect-square inline-flex items-center justify-center shrink-0" data-lottie="/assets/lottie/pogi-sync-wave.json" data-lottie-trigger="autoplay" aria-hidden="true">
            <span data-lottie-fallback class="w-1.5 h-1.5 rounded-full bg-emerald-300 lg:bg-[#16b3ac]"></span>
          </span>
          <span>Terhubung</span>
        </span>
      </div>
    </div>

    <!-- Branding & Info Side (Desktop Kiri: 3D Soft Frosted Glassmorphic Showcase) -->
    <div class="hidden lg:flex lg:order-1 lg:w-1/2 bg-gradient-to-br from-[#d9f3ef] via-[#e4eff8] to-[#ede9fe] p-8 lg:p-12 text-slate-800 flex-col justify-between relative overflow-hidden">
      <!-- Ambient Pastel Orbs -->
      <div class="absolute -right-24 -top-24 w-96 h-96 rounded-full bg-teal-300/35 blur-3xl pointer-events-none"></div>
      <div class="absolute -left-24 -bottom-24 w-96 h-96 rounded-full bg-sky-300/35 blur-3xl pointer-events-none"></div>

      <!-- Top Header Brand -->
      <div class="flex items-center justify-between gap-4 relative z-10">
        <div class="flex items-center gap-3 min-w-0">
          <div class="w-11 h-11 rounded-2xl bg-white/90 border border-white shadow-sm p-1.5 flex items-center justify-center shrink-0">
            <img src="/SPRIN.png" alt="Logo SPRIN" class="w-full h-full object-contain" width="44" height="44">
          </div>
          <div class="w-11 h-11 rounded-2xl bg-white/90 border border-white shadow-sm p-1.5 flex items-center justify-center shrink-0">
            <img src="/logo.png" alt="Logo POGI" class="w-full h-full object-contain" width="44" height="44">
          </div>
          <div class="min-w-0">
            <h1 class="text-lg font-black tracking-tight text-slate-900 leading-none">POGI</h1>
            <p class="text-[11px] text-[#0f766e] font-bold mt-1 truncate">Perkumpulan Obstetri dan Ginekologi Indonesia</p>
          </div>
        </div>
        <div class="w-12 h-12 aspect-square rounded-2xl bg-white/75 backdrop-blur-md border border-white/90 p-1 flex items-center justify-center shrink-0 shadow-sm"
          data-lottie="/assets/lottie/pogi-telemetry-orbit.json" data-lottie-trigger="autoplay" aria-hidden="true">
          <span data-lottie-fallback class="material-symbols-outlined text-xl text-[#0f766e]">monitoring</span>
        </div>
      </div>

      <!-- Center 3D Frosted Glass Card Stack (ala Referensi) -->
      <div class="my-auto py-6 relative z-10 flex justify-center">
        <div class="w-full max-w-[340px] rounded-[34px] bg-white/45 backdrop-blur-2xl border border-white/80 shadow-[0_24px_60px_-15px_rgba(15,23,42,0.12)] overflow-hidden">
          <div class="p-6 pb-5 space-y-4">
            <div class="grid grid-cols-2 gap-3.5">
              <!-- Mini Card 1: Checklist -->
              <div class="rounded-2xl bg-white/90 border border-white shadow-[0_12px_28px_-8px_rgba(15,23,42,0.1)] p-3.5 space-y-2.5">
                <div class="w-7 h-7 rounded-xl bg-teal-50 text-[#0f766e] flex items-center justify-center">
                  <span class="material-symbols-outlined text-base">check</span>
                </div>
                <div class="space-y-1.5">
                  <div class="h-1.5 w-14 rounded-full bg-slate-200"></div>
                  <div class="h-1.5 w-20 rounded-full bg-slate-100"></div>
                </div>
              </div>
              <!-- Mini Card 2: Ring Progress -->
              <div class="rounded-2xl bg-white/85 border border-white shadow-[0_12px_28px_-8px_rgba(15,23,42,0.1)] p-3.5 flex items-center justify-center">
                <div class="w-12 h-12 rounded-full border-[5px] border-teal-100 border-t-[#16b3ac] border-r-[#16b3ac] flex items-center justify-center">
                  <span class="text-[10px] font-extrabold text-slate-700 font-mono">160</span>
                </div>
              </div>
            </div>

            <!-- Mini Card 3: Kalender / Siklus 5 Tahun -->
            <div class="rounded-2xl bg-white/95 border border-white shadow-[0_16px_34px_-10px_rgba(15,23,42,0.12)] overflow-hidden flex items-stretch">
              <div class="w-11 bg-gradient-to-b from-[#16b3ac] via-teal-500 to-sky-500 flex items-center justify-center shrink-0 py-4">
                <span class="text-[9px] font-black tracking-[0.22em] text-white uppercase [writing-mode:vertical-rl] rotate-180">SIKLUS 5 THN</span>
              </div>
              <div class="p-4 flex-1 space-y-1">
                <div class="text-[11px] font-semibold text-slate-400">Standar KMK 1111</div>
                <div class="text-2xl font-black text-slate-900 tracking-tight leading-none">160 SKP</div>
                <div class="pt-1.5 flex items-center gap-1.5 text-[11px] text-slate-500 font-medium">
                  <span class="w-2 h-2 rounded-full bg-[#16b3ac] shrink-0"></span>
                  <span>38 Provinsi Terintegrasi</span>
                </div>
              </div>
            </div>

            <div class="flex items-center justify-center gap-1.5 pt-1">
              <span class="w-4 h-1.5 rounded-full bg-[#0f766e]"></span>
              <span class="w-1.5 h-1.5 rounded-full bg-slate-400/40"></span>
              <span class="w-1.5 h-1.5 rounded-full bg-slate-400/40"></span>
            </div>
          </div>

          <div class="bg-white/95 px-6 py-5 text-center border-t border-white">
            <h3 class="text-base font-extrabold text-slate-900 leading-snug">
              Pemantauan Pintar Kecukupan 160 SKP
            </h3>
            <p class="text-[11px] text-slate-500 mt-1">
              Pelayanan, Pengabdian &amp; Pembelajaran dalam satu konsol.
            </p>
          </div>
        </div>
      </div>

      <!-- Bottom Info -->
      <div class="text-[11px] text-slate-500 pt-4 border-t border-white/60 relative z-10 flex items-center justify-between">
        <span>Sekretariat Pengurus Pusat POGI &bull; Jakarta Pusat</span>
        <span class="text-[#0f766e] font-bold">Plataran Sehat</span>
      </div>
    </div>
  </div>

  <script src="/js/vendor/lottie.min.js"></script>
  <script src="/js/pogi_lottie.js"></script>
  <script src="/js/navigation.js"></script>
  <script>
    function togglePassVisibility(btn) {
      const p = document.getElementById('inputPassword');
      if (p) {
        const showing = p.type === 'password';
        p.type = showing ? 'text' : 'password';
        if (btn) btn.textContent = showing ? 'visibility_off' : 'visibility';
      }
    }
    function toggleLoginHelpDisclosure() {
      const box = document.getElementById('loginHelpDisclosure');
      const btn = document.getElementById('loginHelpBtn');
      if (!box) return;
      const isHidden = box.classList.toggle('hidden');
      if (btn) btn.setAttribute('aria-expanded', isHidden ? 'false' : 'true');
    }
    document.getElementById('pogiLoginForm')?.addEventListener('submit', function () {
      const btn = document.getElementById('btnLoginSubmit');
      const lbl = document.getElementById('btnLoginSubmitLabel');
      if (btn) btn.disabled = true;
      if (lbl) lbl.textContent = 'Memproses masuk...';
    });
  </script>
</body>
</html>
