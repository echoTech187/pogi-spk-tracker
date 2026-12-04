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
  <style>
    body.login-pastel-canvas {
      background-color: #eef4f7;
      background-image:
        radial-gradient(at 15% 15%, rgba(20, 184, 166, 0.22) 0px, transparent 52%),
        radial-gradient(at 85% 20%, rgba(56, 189, 248, 0.18) 0px, transparent 48%),
        radial-gradient(at 75% 85%, rgba(167, 139, 250, 0.16) 0px, transparent 50%),
        radial-gradient(at 20% 85%, rgba(16, 185, 129, 0.14) 0px, transparent 48%);
      background-attachment: fixed;
    }
    .glass-shell {
      background: linear-gradient(145deg, rgba(255, 255, 255, 0.56), rgba(255, 255, 255, 0.34));
      backdrop-filter: blur(24px);
      -webkit-backdrop-filter: blur(24px);
      border: 1px solid rgba(255, 255, 255, 0.78);
      box-shadow:
        0 28px 64px -16px rgba(15, 23, 42, 0.10),
        0 0 0 1px rgba(255, 255, 255, 0.45) inset;
    }
    .glass-mini-card {
      background: linear-gradient(145deg, rgba(255, 255, 255, 0.92), rgba(248, 250, 252, 0.78));
      border: 1px solid rgba(255, 255, 255, 0.95);
      box-shadow: 0 14px 30px -10px rgba(15, 23, 42, 0.10);
    }
    .glass-form-sheet {
      background: rgba(255, 255, 255, 0.94);
      border: 1px solid rgba(255, 255, 255, 0.98);
      box-shadow: 0 20px 44px -14px rgba(15, 23, 42, 0.08);
    }
  </style>
</head>
<body class="login-pastel-canvas min-h-screen text-slate-800 antialiased font-sans flex items-center justify-center p-4 sm:p-6 lg:p-10">
  <div class="glass-shell w-full max-w-5xl rounded-[36px] p-3 sm:p-5 grid grid-cols-1 lg:grid-cols-12 gap-4 sm:gap-6 items-stretch overflow-hidden">

    <!-- Panel Kiri: 3D Frosted Glass Showcase (ala Referensi) -->
    <div class="lg:col-span-5 rounded-[28px] bg-gradient-to-br from-teal-400/20 via-sky-300/15 to-indigo-300/20 border border-white/60 p-6 sm:p-8 flex flex-col justify-between relative overflow-hidden">
      <div class="flex items-center justify-between gap-3 relative z-10">
        <div class="flex items-center gap-2.5">
          <div class="w-10 h-10 rounded-2xl bg-white/90 border border-white shadow-sm p-1.5 flex items-center justify-center shrink-0">
            <img src="/logo.png" alt="Logo POGI" width="32" height="32" class="w-full h-full object-contain">
          </div>
          <div class="w-10 h-10 rounded-2xl bg-white/90 border border-white shadow-sm p-1.5 flex items-center justify-center shrink-0">
            <img src="/SPRIN.png" alt="Logo SPRIN" width="32" height="32" class="w-full h-full object-contain">
          </div>
        </div>
        <span class="text-[11px] font-extrabold text-[#0f766e] tracking-tight">PP POGI &bull; 2026</span>
      </div>

      <!-- 3D Floating Mini-Widgets -->
      <div class="my-8 space-y-4 relative z-10 max-w-xs mx-auto w-full">
        <div class="grid grid-cols-2 gap-3.5 items-stretch">
          <!-- Mini Card 1: Checklist -->
          <div class="glass-mini-card rounded-2xl p-3.5 space-y-2.5">
            <div class="w-7 h-7 rounded-xl bg-teal-50 text-[#0f766e] flex items-center justify-center">
              <span class="material-symbols-outlined text-base">check</span>
            </div>
            <div class="space-y-1.5">
              <div class="h-1.5 w-14 rounded-full bg-slate-200"></div>
              <div class="h-1.5 w-20 rounded-full bg-slate-100"></div>
            </div>
          </div>
          <!-- Mini Card 2: Ring Progress -->
          <div class="glass-mini-card rounded-2xl p-3.5 flex items-center justify-center">
            <div class="w-12 h-12 rounded-full border-[5px] border-teal-100 border-t-[#16b3ac] border-r-[#16b3ac] flex items-center justify-center">
              <span class="text-[10px] font-extrabold text-slate-700 font-mono">160</span>
            </div>
          </div>
        </div>

        <!-- Mini Card 3: Kalender / Siklus 5 Tahun -->
        <div class="glass-mini-card rounded-2xl overflow-hidden flex items-stretch">
          <div class="w-11 bg-gradient-to-b from-[#16b3ac] via-teal-500 to-sky-500 flex items-center justify-center shrink-0 py-4">
            <span class="text-[9px] font-black tracking-[0.22em] text-white uppercase [writing-mode:vertical-rl] rotate-180">SIKLUS 5 THN</span>
          </div>
          <div class="p-4 flex-1 space-y-1">
            <div class="text-[11px] font-semibold text-slate-400">Standar KMK 1111</div>
            <div class="text-2xl font-black text-slate-900 tracking-tight leading-none">160 SKP</div>
            <div class="pt-1.5 flex items-center gap-1.5 text-[11px] text-slate-500 font-medium">
              <span class="w-2 h-2 rounded-full bg-[#16b3ac] shrink-0"></span>
              <span>38 Cabang Terintegrasi</span>
            </div>
          </div>
        </div>

        <div class="flex items-center justify-center gap-1.5 pt-1">
          <span class="w-4 h-1.5 rounded-full bg-[#0f766e]"></span>
          <span class="w-1.5 h-1.5 rounded-full bg-slate-400/40"></span>
          <span class="w-1.5 h-1.5 rounded-full bg-slate-400/40"></span>
        </div>
      </div>

      <div class="text-center lg:text-left relative z-10">
        <div class="text-sm font-extrabold text-slate-800">Pemantauan Pintar Kecukupan SKP</div>
        <p class="text-[11px] text-slate-600 mt-0.5 leading-relaxed">
          Kendali terpadu 3 ranah &amp; kesiapan rekomendasi SIP Anggota POGI.
        </p>
      </div>
    </div>

    <!-- Panel Kanan: Form Putih Bersih Beradius Besar -->
    <div class="lg:col-span-7 glass-form-sheet rounded-[28px] p-6 sm:p-9 flex flex-col justify-between">
      <div class="w-full max-w-md mx-auto my-auto space-y-6">
        <div>
          <h1 class="text-2xl sm:text-3xl font-black text-slate-900 tracking-tight">Masuk Konsol POGI</h1>
          <p class="text-xs text-slate-500 mt-1.5 leading-relaxed">
            Gunakan akun Pengurus Pusat, Admin POGI, atau Admin Cabang untuk mengelola portofolio SKP anggota.
          </p>
        </div>

        <form id="pogiLoginForm" action="{{ route('login.post') }}" method="POST" class="space-y-4">
          @csrf
          @if ($errors->any())
            <div class="p-3 rounded-2xl bg-rose-50 border border-rose-200 text-xs text-rose-700 space-y-1">
              @foreach ($errors->all() as $error)
                <div class="flex items-center gap-1.5 font-semibold">
                  <span class="material-symbols-outlined text-sm">error</span>
                  <span>{{ $error }}</span>
                </div>
              @endforeach
            </div>
          @endif
          @if (session('error'))
            <div class="p-3 rounded-2xl bg-rose-50 border border-rose-200 text-xs text-rose-700 flex items-center gap-1.5 font-semibold">
              <span class="material-symbols-outlined text-sm">error</span>
              <span>{{ session('error') }}</span>
            </div>
          @endif
          @if (session('info'))
            <div class="p-3 rounded-2xl bg-teal-50 border border-teal-200 text-xs text-[#0f766e] flex items-center gap-1.5 font-semibold">
              <span class="material-symbols-outlined text-sm">info</span>
              <span>{{ session('info') }}</span>
            </div>
          @endif

          <div>
            <label for="inputEmail" class="block text-xs font-bold text-slate-700 mb-1.5">ID Pengurus / Email Resmi POGI</label>
            <div class="relative">
              <span class="material-symbols-outlined absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400 text-base pointer-events-none" aria-hidden="true">person</span>
              <input id="inputEmail" name="email" type="text" autocomplete="username" required placeholder="Contoh: nama@pogi.or.id" value="{{ old('email') }}" class="w-full pl-10 pr-4 py-3 bg-slate-50/80 border border-slate-200/90 rounded-2xl text-sm sm:text-xs text-slate-800 placeholder:text-slate-400 focus:bg-white focus:outline-none focus:ring-4 focus:ring-[#16b3ac]/15 focus:border-[#16b3ac] transition" />
            </div>
          </div>

          <div>
            <div class="flex items-center justify-between mb-1.5">
              <label for="inputPassword" class="text-xs font-bold text-slate-700">Kata Sandi</label>
              <button type="button" onclick="toggleLoginHelpDisclosure()" aria-expanded="false" aria-controls="loginHelpDisclosure" id="loginHelpBtn" class="text-[11px] text-[#0f766e] hover:underline font-semibold cursor-pointer">Bantuan Akses?</button>
            </div>
            <div class="relative">
              <span class="material-symbols-outlined absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400 text-base pointer-events-none" aria-hidden="true">lock</span>
              <input id="inputPassword" name="password" type="password" autocomplete="current-password" required placeholder="Masukkan kata sandi akun" class="w-full pl-10 pr-11 py-3 bg-slate-50/80 border border-slate-200/90 rounded-2xl text-sm sm:text-xs text-slate-800 placeholder:text-slate-400 focus:bg-white focus:outline-none focus:ring-4 focus:ring-[#16b3ac]/15 focus:border-[#16b3ac] transition" />
              <button type="button" onclick="togglePassVisibility(this)" aria-label="Tampilkan atau sembunyikan kata sandi" class="material-symbols-outlined absolute right-2.5 top-1/2 -translate-y-1/2 p-1.5 text-slate-400 hover:text-slate-700 text-base cursor-pointer">visibility</button>
            </div>
            <div id="loginHelpDisclosure" role="region" aria-live="polite" class="hidden mt-2 p-3 rounded-2xl bg-teal-50/80 border border-teal-200/80 text-[11px] text-slate-700 leading-relaxed">
              Silakan hubungi <strong>Sekretariat Pengurus Pusat POGI</strong> atau Super Admin cabang untuk bantuan reset kata sandi akun pengurus Anda.
            </div>
          </div>

          <div class="flex items-center justify-between text-xs pt-0.5">
            <label class="flex items-center gap-2 cursor-pointer text-slate-600 font-medium select-none">
              <input type="checkbox" name="remember" checked class="w-4 h-4 rounded text-[#0f766e] focus:ring-2 focus:ring-[#16b3ac] border-slate-300" />
              <span>Ingat sesi pengurus di perangkat ini</span>
            </label>
          </div>

          <div class="pt-1">
            <button id="btnLoginSubmit" type="submit" class="w-full h-12 px-6 bg-gradient-to-r from-slate-900 via-slate-800 to-[#0f172a] hover:from-slate-800 hover:to-slate-700 disabled:opacity-70 disabled:cursor-not-allowed text-white font-extrabold text-sm rounded-full shadow-lg shadow-slate-900/20 transition flex items-center justify-center gap-2 cursor-pointer active:scale-[0.99]">
              <span id="btnLoginSubmitLabel">Masuk ke Konsol</span>
              <span class="material-symbols-outlined text-base" aria-hidden="true">arrow_forward</span>
            </button>
          </div>
        </form>

        <div class="p-3.5 rounded-2xl bg-slate-50/90 border border-slate-200/70 flex items-center justify-between gap-3">
          <div class="text-[11px] text-slate-600">
            <span class="font-bold block text-slate-900">Dokter Spesialis Obgyn (B2C)?</span>
            <span>Masuk dengan No. HP / STR / Email &amp; Akun LMS.</span>
          </div>
          <a href="{{ route('doctor.login') }}" class="shrink-0 px-3.5 py-2 rounded-full bg-white hover:bg-teal-50 text-[#0f766e] border border-slate-200 text-[11px] font-extrabold transition shadow-2xs inline-flex items-center gap-1">
            <span>Portal Dokter</span>
            <span class="material-symbols-outlined text-xs">stethoscope</span>
          </a>
        </div>
      </div>

      <div class="w-full max-w-md mx-auto pt-4 mt-4 border-t border-slate-100 flex items-center justify-between text-[11px] text-slate-400">
        <span>&copy; 2026 Pengurus Pusat POGI</span>
        <span class="text-[#0f766e] font-bold inline-flex items-center gap-1.5">
          <span class="w-1.5 h-1.5 rounded-full bg-[#16b3ac]"></span>
          <span>Terhubung</span>
        </span>
      </div>
    </div>

  </div>

  <!-- Hidden legacy container placeholder kept empty -->
  <div class="hidden">
    <div>
      <div>
        <div>
          </span>
          <h3 class="text-2xl lg:text-3xl font-extrabold text-white leading-tight">
            Pemenuhan Mandatori 160 SKP / 5 Tahun Dokter Spesialis Obstetri &amp; Ginekologi
          </h3>
          <p class="text-sm text-emerald-100/80 mt-2 leading-relaxed">
            Menyelaraskan data kepatuhan kredit pendidikan berkelanjutan bagi ribuan dokter spesialis obstetri &amp; ginekologi di seluruh faskes dan cabang daerah.
          </p>
        </div>

        <!-- 3 Pilar Subbidang Cards -->
        <div class="grid grid-cols-3 gap-3 pt-2">
          <div class="p-3.5 rounded-xl bg-white/10 backdrop-blur-sm border border-emerald-400/20">
            <div class="w-8 h-8 rounded-lg bg-sky-500/20 text-sky-300 flex items-center justify-center mb-2">
              <span class="material-symbols-outlined text-lg">medical_services</span>
            </div>
            <div class="font-bold text-xs text-white">1. Pelayanan</div>
            <div class="text-[10px] text-emerald-200/80 mt-0.5">Praktik klinis, jaga IGD, operasi</div>
          </div>
          <div class="p-3.5 rounded-xl bg-white/10 backdrop-blur-sm border border-emerald-400/20">
            <div class="w-8 h-8 rounded-lg bg-amber-500/20 text-amber-300 flex items-center justify-center mb-2">
              <span class="material-symbols-outlined text-lg">volunteer_activism</span>
            </div>
            <div class="font-bold text-xs text-white">2. Pengabdian</div>
            <div class="text-[10px] text-emerald-200/80 mt-0.5">Bakti sosial &amp; penyuluhan</div>
          </div>
          <div class="p-3.5 rounded-xl bg-white/10 backdrop-blur-sm border border-emerald-400/20">
            <div class="w-8 h-8 rounded-lg bg-emerald-500/20 text-emerald-300 flex items-center justify-center mb-2">
              <span class="material-symbols-outlined text-lg">school</span>
            </div>
            <div class="font-bold text-xs text-white">3. Pembelajaran</div>
            <div class="text-[10px] text-emerald-200/80 mt-0.5">PIT, simposium &amp; workshop</div>
          </div>
        </div>

        <!-- Metric Snapshot Bar -->
        <div class="p-4 rounded-2xl bg-black/20 border border-white/10 flex items-center justify-between text-xs">
          <div>
            <div class="text-[10px] text-emerald-300 uppercase font-bold">Cakupan Wilayah</div>
            <div class="text-base font-extrabold text-white mt-0.5">38 Provinsi POGI</div>
          </div>
          <div class="h-8 w-px bg-white/10"></div>
          <div>
            <div class="text-[10px] text-emerald-300 uppercase font-bold">Target Periode</div>
            <div class="text-base font-extrabold text-white mt-0.5">Q4 2026 (8 SKP)</div>
          </div>
          <div class="h-8 w-px bg-white/10"></div>
          <div>
            <div class="text-[10px] text-emerald-300 uppercase font-bold">Integrasi Data</div>
            <div class="text-base font-extrabold text-white mt-0.5">Plataran Sehat</div>
          </div>
        </div>
      </div>

      <!-- Bottom Info -->
      <div class="text-[11px] text-emerald-300/80 pt-4 border-t border-emerald-800/40 relative z-10">
        Sekretariat Pengurus Pusat Perkumpulan Obstetri dan Ginekologi Indonesia &bull; Jakarta Pusat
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
