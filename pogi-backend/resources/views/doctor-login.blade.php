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

    <!-- Branding & Info Side (Desktop Kiri: Editorial Hero Foto Dokter Sp.OG) -->
    <div class="hidden lg:flex lg:order-1 lg:w-1/2 bg-[#063832] p-8 lg:p-12 text-white flex-col justify-between relative overflow-hidden">
      <img src="{{ \App\Support\AssetUrl::versioned('assets/images/login-doctor-hero.jpg') }}" alt="" aria-hidden="true"
        class="absolute inset-0 w-full h-full object-cover object-top select-none pointer-events-none" />
      <div class="absolute inset-0 bg-gradient-to-b from-[#042925]/82 via-[#063832]/28 to-[#031f1c]/94 pointer-events-none"></div>

      <div class="flex items-center justify-between gap-4 relative z-10">
        <div class="flex items-center gap-3.5 min-w-0">
          <div class="flex items-center gap-2.5 px-3 py-1.5 rounded-2xl bg-white/95 shadow-sm shrink-0">
            <img src="/SPRIN.png" alt="Logo SPRIN" class="h-9 w-auto object-contain" width="36" height="36">
            <img src="/logo.png" alt="Logo POGI" class="h-9 w-auto object-contain" width="36" height="36">
          </div>
          <div>
            <h1 class="text-xl lg:text-2xl font-black tracking-tight text-white leading-none drop-shadow-xs">POGI &bull; PORTAL DOKTER</h1>
            <p class="text-[11px] text-emerald-100/95 font-bold uppercase tracking-wider mt-1">Perkumpulan Obstetri dan Ginekologi Indonesia</p>
          </div>
        </div>
        <div class="w-12 h-12 aspect-square rounded-2xl bg-white/15 backdrop-blur-md border border-white/25 p-1 flex items-center justify-center shrink-0"
          data-lottie="/assets/lottie/pogi-telemetry-orbit.json" data-lottie-trigger="autoplay" aria-hidden="true">
          <span data-lottie-fallback class="material-symbols-outlined text-2xl text-white">stethoscope</span>
        </div>
      </div>

      <div class="mt-auto pt-32 space-y-5 relative z-10">
        <div>
          <span class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-white/15 backdrop-blur-md text-white text-xs font-bold border border-white/25 mb-3">
            <span class="material-symbols-outlined text-sm">sync_lock</span> Satu Akun LMS Plataran Sehat (B2C)
          </span>
          <h3 class="text-2xl lg:text-3xl font-extrabold text-white leading-tight drop-shadow-xs">
            Pantau Capaian 160 SKP &amp; Kelayakan SIP Anda dalam Satu Portal
          </h3>
          <p class="text-sm text-emerald-50/90 mt-2 leading-relaxed">
            Gunakan akun <strong>LMS Plataran Sehat Kemenkes</strong> untuk memantau kredit Pelayanan, Pembelajaran, dan Pengabdian serta mengunggah tautan bukti SKP secara mandiri.
          </p>
        </div>

        <div class="grid grid-cols-3 gap-2.5">
          <div class="p-3 rounded-xl bg-white/12 backdrop-blur-md border border-white/20">
            <div class="font-bold text-xs text-white">Pantau 3 Ranah</div>
            <div class="text-[10px] text-emerald-100/85 mt-0.5">Kepatuhan KMK 1111/2026</div>
          </div>
          <div class="p-3 rounded-xl bg-white/12 backdrop-blur-md border border-white/20">
            <div class="font-bold text-xs text-white">Unggah Bukti</div>
            <div class="text-[10px] text-emerald-100/85 mt-0.5">Tautan Google Drive SKP</div>
          </div>
          <div class="p-3 rounded-xl bg-white/12 backdrop-blur-md border border-white/20">
            <div class="font-bold text-xs text-white">Rekomendasi SIP</div>
            <div class="text-[10px] text-emerald-100/85 mt-0.5">Maks. 3 SIP (PP 28/2024)</div>
          </div>
        </div>

        <div class="text-[11px] text-emerald-100/85 pt-3 border-t border-white/20">
          Layanan Mandiri Anggota &bull; Perkumpulan Obstetri dan Ginekologi Indonesia (POGI)
        </div>
      </div>
    </div>
  </div>

  <script src="{{ \App\Support\AssetUrl::versioned('js/vendor/lottie.min.js') }}"></script>
  <script src="{{ \App\Support\AssetUrl::versioned('js/pogi_lottie.js') }}"></script>
  <script src="{{ \App\Support\AssetUrl::versioned('js/pages/doctor-login.min.js') }}"></script>
  <script src="{{ \App\Support\AssetUrl::versioned('js/navigation.js') }}"></script>
</body>
</html>
