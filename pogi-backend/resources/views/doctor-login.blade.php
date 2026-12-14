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
  <link rel="stylesheet" href="{{ \App\Support\AssetUrl::versioned('css/login-fallback.css') }}">
  <script src="https://cdn.tailwindcss.com" onerror="var l=document.createElement('link');l.rel='stylesheet';l.href='{{ \App\Support\AssetUrl::versioned('css/tailwind.bundle.css') }}';document.head.appendChild(l);"></script>
  <link rel="stylesheet" href="{{ \App\Support\AssetUrl::versioned('css/style.css') }}">
</head>
<body class="h-full bg-[#16b3ac] lg:bg-[#031f1e] text-slate-800 antialiased font-sans">
  <div class="flex min-h-screen min-h-[100dvh] w-full flex-col lg:flex-row bg-[#16b3ac] lg:bg-[#031f1e] overflow-x-hidden">

    <!-- Form Autentikasi B2C Dokter (Kanan di Desktop) -->
    <div class="order-1 lg:order-2 flex-1 lg:flex-initial lg:w-1/2 bg-[#16b3ac] lg:bg-white flex flex-col justify-between px-6 py-6 sm:px-12 sm:py-10 lg:p-16 min-h-[100dvh] lg:min-h-0">

      <div class="w-full max-w-md mx-auto my-auto py-2 sm:py-4">

        <!-- Mobile Brand & Heading -->
        <div class="lg:hidden flex flex-col items-center text-center mb-6">
          <div class="px-5 py-2.5 rounded-2xl bg-white/10 backdrop-blur-xs border border-white/20 flex items-center justify-center gap-3 shadow-md mb-3.5">
            <img src="/SPRIN.png" alt="Logo SPRIN" width="44" height="44" class="h-11 w-auto object-contain">
            <img src="/logo.png" alt="Logo POGI" width="44" height="44" class="h-11 w-auto object-contain">
          </div>
          <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-white/15 text-white border border-white/25 text-[10px] font-extrabold uppercase tracking-wider mb-2">
            <span class="w-1.5 h-1.5 rounded-full bg-emerald-300 animate-pulse"></span>
            PORTAL MANDIRI DOKTER SP.OG (B2C)
          </span>
          <h1 class="text-2xl font-black text-white tracking-tight">Masuk Akun Dokter POGI</h1>
          <p class="text-xs text-emerald-100/90 mt-1 max-w-xs leading-relaxed">
            Satu akun LMS Plataran Sehat untuk memantau capaian 160 SKP dan pengajuan rekomendasi SIP Anda.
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
            <label for="inputIdentifier" class="block text-xs font-bold text-white lg:text-slate-700 mb-1.5">
              Nomor STR
            </label>
            <div class="relative">
              <span class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 text-base">badge</span>
              <input id="inputIdentifier" name="identifier" type="text" inputmode="text" autocomplete="username" maxlength="150" required autofocus
                placeholder="Contoh: 3211100124123456"
                value="{{ old('identifier') }}"
                oninput="formatStrInput(this)"
                class="w-full pl-10 pr-4 py-2.5 bg-white border border-white/30 lg:border-slate-200 rounded-xl text-base sm:text-xs font-mono text-slate-800 placeholder:text-slate-400 focus:outline-none focus:ring-2 focus:ring-emerald-300 lg:focus:ring-[#16b3ac] shadow-sm transition" />
            </div>
          </div>

          <div>
            <div class="flex items-center justify-between mb-1.5">
              <label for="inputDoctorPassword" class="text-xs font-bold text-white lg:text-slate-700">Kata Sandi LMS Plataran Sehat</label>
              <a href="https://lms.kemkes.go.id/" target="_blank" rel="noopener noreferrer"
                class="text-[11px] text-emerald-100 hover:text-white font-semibold underline decoration-white/30 lg:decoration-transparent lg:text-[#16b3ac] lg:hover:underline inline-flex items-center gap-0.5">
                <span>Buka LMS Kemenkes</span>
                <span class="material-symbols-outlined text-[12px]">open_in_new</span>
              </a>
            </div>
            <div class="relative">
              <span class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 text-base">vpn_key</span>
              <input id="inputDoctorPassword" name="password" type="password" autocomplete="current-password" required
                placeholder="Masukkan kata sandi LMS Plataran Sehat Anda"
                class="w-full pl-10 pr-11 py-2.5 bg-white border border-white/30 lg:border-slate-200 rounded-xl text-base sm:text-xs text-slate-800 placeholder:text-slate-400 focus:outline-none focus:ring-2 focus:ring-emerald-300 lg:focus:ring-[#16b3ac] shadow-sm transition" />
              <button type="button" onclick="toggleDoctorPassVisibility(this)"
                aria-label="Tampilkan atau sembunyikan kata sandi"
                class="material-symbols-outlined absolute right-2 top-1/2 -translate-y-1/2 p-1.5 text-slate-500 hover:text-slate-700 text-base cursor-pointer"
                title="Tampilkan/Sembunyikan Kata Sandi">visibility</button>
            </div>
          </div>

          <div class="flex items-center justify-between text-xs pt-1">
            <label for="rememberDoctorLogin" class="flex items-center gap-2 cursor-pointer text-white/95 lg:text-slate-600 font-medium select-none">
              <input id="rememberDoctorLogin" type="checkbox" name="remember" checked class="w-4 h-4 rounded text-slate-900 lg:text-[#16b3ac] focus:ring-2 focus:ring-white lg:focus:ring-[#16b3ac] border-white/40 lg:border-slate-300" />
              <span>Ingat sesi saya di perangkat ini</span>
            </label>
          </div>

          <button id="btnDoctorLoginSubmit" type="submit" class="w-full py-3 px-4 bg-slate-900 hover:bg-slate-800 lg:bg-[#16b3ac] lg:hover:bg-[#129993] disabled:opacity-70 disabled:cursor-not-allowed text-white font-extrabold text-sm rounded-xl shadow-lg hover:shadow-xl transition flex items-center justify-center gap-2 cursor-pointer">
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

    <!-- Branding & Info Side (Desktop Kiri) -->
    <div class="hidden lg:flex lg:order-1 lg:w-1/2 bg-gradient-to-br from-[#16b3ac] via-[#129993] to-[#0b6b66] p-8 lg:p-14 text-white flex-col justify-between relative overflow-hidden">
      <div class="absolute -right-20 -top-20 w-80 h-80 rounded-full bg-emerald-300/15 blur-3xl pointer-events-none"></div>
      <div class="absolute -left-20 -bottom-20 w-80 h-80 rounded-full bg-teal-300/15 blur-3xl pointer-events-none"></div>

      <div class="flex items-center justify-between gap-4 relative z-10">
        <div class="flex items-center gap-4 min-w-0">
          <div class="flex items-center gap-3 shrink-0">
            <img src="/SPRIN.png" alt="Logo SPRIN" class="h-12 w-auto object-contain" width="48" height="48">
            <img src="/logo.png" alt="Logo POGI" class="h-12 w-auto object-contain" width="48" height="48">
          </div>
          <div>
            <h1 class="text-xl lg:text-2xl font-black tracking-tight text-white leading-none">POGI &bull; PORTAL DOKTER</h1>
            <p class="text-xs text-emerald-100 font-bold uppercase tracking-wider mt-1">Perkumpulan Obstetri dan Ginekologi Indonesia</p>
          </div>
        </div>
        <div class="w-14 h-14 aspect-square rounded-2xl bg-white/10 border border-white/20 p-1 flex items-center justify-center shrink-0"
          data-lottie="/assets/lottie/pogi-telemetry-orbit.json" data-lottie-trigger="autoplay" aria-hidden="true">
          <span data-lottie-fallback class="material-symbols-outlined text-2xl text-white">stethoscope</span>
        </div>
      </div>

      <div class="my-10 space-y-6 relative z-10">
        <div>
          <span class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-white/15 text-white text-xs font-bold border border-white/25 mb-3">
            <span class="material-symbols-outlined text-sm">sync_lock</span> Satu Akun LMS Plataran Sehat (B2C)
          </span>
          <h3 class="text-2xl lg:text-3xl font-extrabold text-white leading-tight">
            Pantau Capaian 160 SKP &amp; Kelayakan SIP Anda dalam Satu Portal
          </h3>
          <p class="text-sm text-emerald-50/90 mt-2 leading-relaxed">
            Tidak perlu membuat kata sandi baru. Gunakan akun <strong>LMS Plataran Sehat Kemenkes</strong> yang sudah terdaftar oleh Pengurus POGI untuk memantau kredit Pelayanan, Pengabdian, dan Pembelajaran serta mengunggah tautan bukti SKP.
          </p>
        </div>

        <div class="grid grid-cols-3 gap-3 pt-2">
          <div class="p-3.5 rounded-xl bg-white/10 backdrop-blur-sm border border-white/20">
            <div class="w-8 h-8 rounded-lg bg-white/15 text-white flex items-center justify-center mb-2">
              <span class="material-symbols-outlined text-lg">analytics</span>
            </div>
            <div class="font-bold text-xs text-white">Pantau 3 Ranah</div>
            <div class="text-[10px] text-emerald-100/85 mt-0.5">Kepatuhan KMK 1111/2026</div>
          </div>
          <div class="p-3.5 rounded-xl bg-white/10 backdrop-blur-sm border border-white/20">
            <div class="w-8 h-8 rounded-lg bg-white/15 text-white flex items-center justify-center mb-2">
              <span class="material-symbols-outlined text-lg">cloud_upload</span>
            </div>
            <div class="font-bold text-xs text-white">Unggah Bukti</div>
            <div class="text-[10px] text-emerald-100/85 mt-0.5">Tautan Google Drive SKP</div>
          </div>
          <div class="p-3.5 rounded-xl bg-white/10 backdrop-blur-sm border border-white/20">
            <div class="w-8 h-8 rounded-lg bg-white/15 text-white flex items-center justify-center mb-2">
              <span class="material-symbols-outlined text-lg">verified_user</span>
            </div>
            <div class="font-bold text-xs text-white">Rekomendasi SIP</div>
            <div class="text-[10px] text-emerald-100/85 mt-0.5">Status pengajuan Cabang POGI</div>
          </div>
        </div>
      </div>

      <div class="text-[11px] text-emerald-100/85 pt-4 border-t border-white/20 relative z-10">
        Layanan Mandiri Anggota &bull; Perkumpulan Obstetri dan Ginekologi Indonesia (POGI)
      </div>
    </div>
  </div>

  <script src="{{ \App\Support\AssetUrl::versioned('js/vendor/lottie.min.js') }}"></script>
  <script src="{{ \App\Support\AssetUrl::versioned('js/pogi_lottie.js') }}"></script>
  <script>
    function formatStrInput(el) {
      if (!el) return;
      const raw = el.value || '';
      // Hanya auto-format jika isian berupa angka/titik STR (bukan email, username huruf, atau nomor HP 0/628/+62)
      if (/[a-zA-Z@+]/.test(raw) || raw.startsWith('0') || /^628\d*/.test(raw)) {
        return;
      }
      const digits = raw.replace(/\D/g, '').slice(0, 16);
      if (!digits) return;
      const groups = [2, 1, 1, 3, 1, 2, 6];
      const parts = [];
      let idx = 0;
      for (const len of groups) {
        if (idx >= digits.length) break;
        parts.push(digits.slice(idx, idx + len));
        idx += len;
      }
      el.value = parts.join('.');
    }

    function toggleDoctorPassVisibility(btn) {
      const p = document.getElementById('inputDoctorPassword');
      if (!p) return;
      if (p.type === 'password') {
        p.type = 'text';
        if (btn) btn.textContent = 'visibility_off';
      } else {
        p.type = 'password';
        if (btn) btn.textContent = 'visibility';
      }
    }

    document.getElementById('pogiDoctorLoginForm')?.addEventListener('submit', function () {
      const btn = document.getElementById('btnDoctorLoginSubmit');
      const lbl = document.getElementById('btnDoctorLoginSubmitLabel');
      if (btn) btn.disabled = true;
      if (lbl) lbl.textContent = 'Memproses masuk...';
    });
  </script>
  <script src="{{ \App\Support\AssetUrl::versioned('js/navigation.js') }}"></script>
</body>
</html>
