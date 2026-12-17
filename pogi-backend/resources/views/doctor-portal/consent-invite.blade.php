<!DOCTYPE html>
<html lang="id" class="h-full bg-[#f4f7f6]">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="description" content="Formulir pernyataan persetujuan pemberian akses ID Kemenkes dan tanda tangan digital dokter anggota POGI.">
  <meta name="csrf-token" content="{{ csrf_token() }}">
  <title>Persetujuan Pemberian Akses Kemenkes - POGI SKP Tracker</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;500;600;700;800&family=JetBrains+Mono:wght@400;500;600;700&family=Public+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@20..48,400,0,0&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="{{ \App\Support\AssetUrl::versioned('css/style.css') }}">
  <link rel="stylesheet" href="{{ \App\Support\AssetUrl::versioned('css/drawer-bottom.css') }}">
  <link rel="stylesheet" href="{{ \App\Support\AssetUrl::versioned('css/tailwind.bundle.css') }}">
  <style>
    body.consent-ambient {
      font-family: 'Public Sans', 'Manrope', system-ui, sans-serif;
      background-color: #ebf1f6;
      background-image:
        radial-gradient(at 12% 10%, rgba(22, 179, 172, 0.12) 0px, transparent 48%),
        radial-gradient(at 88% 14%, rgba(56, 189, 248, 0.11) 0px, transparent 44%),
        radial-gradient(at 50% 92%, rgba(16, 185, 129, 0.08) 0px, transparent 52%);
      background-attachment: fixed;
    }
    .neu-surface {
      background: linear-gradient(145deg, rgba(255, 255, 255, 0.82), rgba(236, 242, 248, 0.90));
      backdrop-filter: blur(16px);
      -webkit-backdrop-filter: blur(16px);
      border: 1px solid rgba(255, 255, 255, 0.9);
      box-shadow:
        0 18px 40px -12px rgba(15, 23, 42, 0.08),
        10px 10px 24px rgba(148, 163, 184, 0.18),
        -10px -10px 24px rgba(255, 255, 255, 0.95);
    }
    .neu-inset {
      background: rgba(232, 239, 246, 0.78);
      border: 1px solid rgba(255, 255, 255, 0.65);
      box-shadow: inset 4px 4px 10px rgba(148, 163, 184, 0.18), inset -4px -4px 10px rgba(255, 255, 255, 0.9);
    }
    .neu-pill {
      background: linear-gradient(145deg, #ffffff, #e6edf5);
      border: 1px solid rgba(255, 255, 255, 0.95);
      box-shadow: 5px 5px 12px rgba(148, 163, 184, 0.2), -4px -4px 10px rgba(255, 255, 255, 0.95);
    }
  </style>
</head>
<body class="consent-ambient min-h-screen text-slate-800 antialiased font-sans flex flex-col">
  <header class="bg-white/70 backdrop-blur-xl border-b border-white/80 sticky top-0 z-30">
    <div class="max-w-5xl mx-auto px-4 sm:px-6 h-16 flex items-center justify-between gap-3">
      <div class="flex items-center gap-3 min-w-0">
        <div class=" w-10 h-10 rounded-xl p-1 flex items-center justify-center shrink-0">
          <img src="/logo.png" alt="Logo POGI" class="w-full h-full object-contain" width="48" height="48">
        </div>
        <div class="min-w-0">
          <div class="font-black text-xs sm:text-sm text-[#0f766e] tracking-tight leading-none">POGI SKP TRACKER</div>
          <div class="text-[11px] text-slate-500 font-semibold break-words leading-snug mt-0.5">Surat Pernyataan Pemberian Akses ID Kemenkes</div>
        </div>
      </div>
    </div>
  </header>

  <main class="max-w-5xl w-full mx-auto px-4 sm:px-6 py-8 sm:py-10 flex-1 flex flex-col justify-center space-y-5">
    @if(!empty($inviteInvalid))
      @php
        $errReason = $inviteErrorReason ?? 'invalid';
        $errIcon = in_array($errReason, ['locked', 'session_mismatch'], true)
            ? 'lock'
            : (in_array($errReason, ['expired_otp', 'expired_link'], true) ? 'timer_off' : 'link_off');
      @endphp
      <div class="max-w-lg w-full mx-auto p-7 sm:p-8 rounded-[28px] neu-surface text-center space-y-4">
        <div class=" w-14 h-14 mx-auto rounded-2xl text-rose-600 flex items-center justify-center">
          <span class="material-symbols-outlined text-3xl">{{ $errIcon }}</span>
        </div>
        <div class="space-y-1.5">
          <h1 class="text-lg font-black text-slate-900">{{ $inviteErrorTitle ?? 'Tautan Tidak Valid atau Sudah Berakhir' }}</h1>
          <p class="text-xs text-slate-600 leading-relaxed">
            {{ $inviteErrorMessage ?? 'Tautan persetujuan ini mungkin sudah digunakan untuk aktivasi akun, sudah dicabut, atau melewati batas masa berlaku (7 hari).' }}
          </p>
        </div>
        <div class="flex flex-wrap items-center justify-center gap-2.5 pt-2">
          <a href="{{ route('doctor.login') }}" class="px-5 py-2.5 rounded-xl bg-[#0f766e] hover:bg-[#16b3ac] text-white text-xs font-extrabold shadow-xs transition">
            Masuk ke Portal Dokter
          </a>
        </div>
      </div>
    @elseif(empty($isVerified))
      <div class="max-w-md w-full mx-auto p-6 sm:p-8 rounded-[28px] neu-surface space-y-5">
        <div class="flex items-start gap-3.5">
          <div class=" w-12 h-12 aspect-square rounded-2xl flex items-center justify-center shrink-0 p-1.5"
            data-lottie="/assets/lottie/pogi-pulse-shield.json" data-lottie-trigger="autoplay" aria-hidden="true">
            <span data-lottie-fallback class="material-symbols-outlined text-2xl text-[#0f766e]">verified_user</span>
          </div>
          <div>
            <h1 class="text-lg font-extrabold text-slate-900 tracking-tight">Verifikasi Kode OTP</h1>
            <p class="text-xs text-slate-600 mt-1 leading-relaxed">
              Undangan resmi untuk <strong class="text-slate-900">{{ $doctor->full_name }}</strong>. Masukkan <strong class="text-slate-900">6 digit Kode OTP</strong> dari pesan WhatsApp Admin POGI.
            </p>
          </div>
        </div>

        <div class="neu-inset grid grid-cols-1 sm:grid-cols-2 gap-3 p-3.5 rounded-2xl text-[11px]">
          <div>
            <span class="text-slate-500 font-bold block text-[10px] uppercase tracking-wider">Batas Percobaan</span>
            <span class="font-extrabold text-slate-900 mt-0.5 block">Sisa <span id="otpRemainingLabel">{{ $otpRemainingAttempts ?? 5 }}</span> / {{ $otpMaxAttempts ?? 5 }} kali</span>
          </div>
          <div class="border-t pt-2.5 sm:border-t-0 sm:pt-0 sm:border-l border-slate-300/60 sm:pl-3">
            <span class="text-slate-500 font-bold block text-[10px] uppercase tracking-wider">Berlaku OTP</span>
            <span class="font-bold text-slate-800 mt-0.5 block">{{ $otpExpiresAtLabel ?? '24 Jam' }}</span>
          </div>
        </div>

        <div id="inviteVerifyError" class="hidden p-3 rounded-xl bg-rose-50 border border-rose-200 text-xs font-semibold text-rose-700"></div>

        <form onsubmit="submitInviteVerification(event)" class="space-y-4">
          <div>
            <label for="inviteOtpInput" class="block text-xs font-extrabold text-slate-800 mb-2">
              Kode OTP (6 Digit dari WhatsApp) <span class="text-rose-500">*</span>
            </label>
            <input id="inviteOtpInput" type="text" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" autocomplete="one-time-code" required autofocus
              placeholder="••••••"
              class="w-full px-4 py-3.5 rounded-2xl bg-white/95 border border-slate-200/90 text-xl font-mono font-extrabold tracking-[0.45em] text-center text-slate-900 placeholder:text-slate-300 shadow-inner focus:bg-white focus:outline-none focus:border-[#16b3ac] focus:ring-4 focus:ring-[#16b3ac]/15 transition" />
          </div>
          <button type="submit" id="btnVerifyInviteSubmit"
            class="w-full h-11 px-4 rounded-2xl bg-gradient-to-r from-[#0f766e] to-[#16b3ac] hover:from-[#0d655e] hover:to-[#139c96] text-white text-xs font-extrabold shadow-md shadow-teal-900/15 transition inline-flex items-center justify-center gap-2 cursor-pointer active:scale-[0.99]">
            <span>Verifikasi Kode OTP &amp; Buka Surat Pernyataan</span>
            <span class="material-symbols-outlined text-base">arrow_forward</span>
          </button>
          <p class="text-[11px] text-slate-500 text-center leading-relaxed">
            Kode OTP bersifat sekali pakai, terikat pada sesi perangkat ini, dan terkunci otomatis jika salah 5 kali berturut-turut.
          </p>
        </form>
      </div>
    @else
      @php
        $consentSource = $activeConsent ?? null;
        $defaultValidUntil = $activeConsent?->valid_until
            ? \Carbon\Carbon::parse($activeConsent->valid_until)->toDateString()
            : ($period?->end_date ? \Carbon\Carbon::parse($period->end_date)->toDateString() : \Carbon\Carbon::now()->addYear()->toDateString());
        $defaultBirthDate = $doctor->birth_date ? \Carbon\Carbon::parse($doctor->birth_date)->toDateString() : '';
        $defaultBirthPlace = $doctor->birth_place ?? '';
        $defaultAddress = $doctor->address ?? ($doctor->institution_city ?? '');
        $defaultMembershipId = $activeConsent?->kemenkes_membership_id ?? ($doctor->plataran_sehat_username ?? '');
        $defaultPurpose = $activeConsent?->purpose ?? 'Pendataan, verifikasi, dan pemantauan kecukupan SKP serta pemenuhan regulasi Kemenkes pada Sistem Plataran Sehat / SKP POGI.';
        $defaultLocation = $activeConsent?->signed_location ?? ($doctor->institution_city ?: ($doctor->province_name ?: 'Jakarta'));
        $phoneEmailDisplay = implode(' / ', array_values(array_filter([$doctor->whatsapp_number ?? null, $doctor->email ?? null]))) ?: '-';
      @endphp

      <div class="p-4 sm:p-5 rounded-3xl bg-white border border-slate-200 shadow-2xs space-y-4">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
          <div>
            <h1 class="text-base sm:text-xl font-black text-slate-900">Surat Pernyataan &amp; Pemberian Akses Kemenkes</h1>
            <p class="text-xs text-slate-500 mt-0.5">Identitas Anda sudah terisi otomatis. Lengkapi data yang diperlukan, tandatangani di layar, lalu isi kata sandi pada Langkah 2 untuk mengaktifkan Portal Dokter.</p>
          </div>
          <span class="px-2.5 py-1 rounded-full bg-emerald-50 border border-emerald-200 text-[10px] font-extrabold text-emerald-800 inline-flex items-center gap-1 shrink-0">
            <span class="material-symbols-outlined text-xs">shield_lock</span>
            <span>Sesi OTP Terikat Perangkat Ini &bull; Berlaku s/d {{ $verifiedExpiresAtLabel ?? '2 Jam' }}</span>
          </span>
        </div>
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
          <div id="invStepTab1" class="p-3 rounded-xl border bg-teal-50/70 border-[#16b3ac] flex items-center gap-3">
            <span id="invStepBadge1" class="w-7 h-7 rounded-full bg-[#16b3ac] text-white text-xs font-black flex items-center justify-center shrink-0">1</span>
            <div>
              <div class="text-xs font-black text-slate-900">Langkah 1: Formulir &amp; Tanda Tangan</div>
              <div class="text-[11px] text-slate-500">ID Kepesertaan, TTL, Alamat &amp; Signature Pad</div>
            </div>
          </div>
          <div id="invStepTab2" class="p-3 rounded-xl border bg-slate-50 border-slate-200 flex items-center gap-3">
            <span id="invStepBadge2" class="w-7 h-7 rounded-full bg-slate-200 text-slate-600 text-xs font-black flex items-center justify-center shrink-0">2</span>
            <div>
              <div class="text-xs font-black text-slate-900">Langkah 2: Kata Sandi &amp; Aktivasi Portal</div>
              <div class="text-[11px] text-slate-500">Password Kemenkes terenkripsi &amp; Unduh PDF</div>
            </div>
          </div>
        </div>
      </div>

      <div id="invToastBanner" class="hidden p-3.5 rounded-2xl text-xs font-bold"></div>

      <!-- STEP 1 -->
      <div id="invStep1Panel">
        <form onsubmit="submitInviteStep1(event)" class="grid grid-cols-1 lg:grid-cols-12 gap-5">
          <div class="lg:col-span-7 p-5 sm:p-6 rounded-3xl bg-white border border-slate-200 shadow-2xs space-y-4">
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 p-3.5 rounded-2xl bg-slate-50 border border-slate-200/80 text-xs">
              <div><span class="text-[10px] font-bold uppercase text-slate-400 block">Nama Lengkap</span><span class="font-extrabold text-slate-900">{{ $doctor->full_name }}</span></div>
              <div><span class="text-[10px] font-bold uppercase text-slate-400 block">Nomor STR</span><span class="font-mono font-bold text-slate-800">{{ $doctor->str_number ?: '-' }}</span></div>
              <div><span class="text-[10px] font-bold uppercase text-slate-400 block">Telepon / Email</span><span class="font-semibold text-slate-700 break-all">{{ $phoneEmailDisplay }}</span></div>
              <div><span class="text-[10px] font-bold uppercase text-slate-400 block">Instansi / Cabang</span><span class="font-semibold text-slate-800">{{ $doctor->institution_name ?: '-' }} &bull; {{ $doctor->branch_name ?: 'POGI' }}</span></div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
              <div class="sm:col-span-2">
                <label for="invMembershipId" class="block text-xs font-extrabold text-slate-700 mb-1">ID Kepesertaan Kemenkes / Username Plataran Sehat <span class="text-rose-500">*</span></label>
                <input id="invMembershipId" type="text" required value="{{ $defaultMembershipId }}" placeholder="Contoh: NIK / Email / ID Akun SATUSEHAT"
                  class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 border border-slate-200 text-xs font-semibold text-slate-900 focus:bg-white focus:outline-none focus:border-[#16b3ac]" />
              </div>
              <div>
                <label for="invBirthPlace" class="block text-xs font-extrabold text-slate-700 mb-1">Tempat Lahir <span class="text-rose-500">*</span></label>
                <input id="invBirthPlace" type="text" required value="{{ $defaultBirthPlace }}" placeholder="Contoh: Surabaya"
                  class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 border border-slate-200 text-xs font-semibold text-slate-900 focus:bg-white focus:outline-none focus:border-[#16b3ac]" />
              </div>
              <div>
                <label for="invBirthDate" class="block text-xs font-extrabold text-slate-700 mb-1">Tanggal Lahir <span class="text-rose-500">*</span></label>
                <input id="invBirthDate" type="date" required value="{{ $defaultBirthDate }}"
                  class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 border border-slate-200 text-xs font-semibold text-slate-900 focus:bg-white focus:outline-none focus:border-[#16b3ac]" />
              </div>
              <div class="sm:col-span-2">
                <label for="invAddress" class="block text-xs font-extrabold text-slate-700 mb-1">Alamat Domisili / Praktik <span class="text-rose-500">*</span></label>
                <textarea id="invAddress" rows="2" required class="w-full px-3.5 py-2 rounded-xl bg-slate-50 border border-slate-200 text-xs font-medium text-slate-900 focus:bg-white focus:outline-none focus:border-[#16b3ac]">{{ $defaultAddress }}</textarea>
              </div>
              <div class="sm:col-span-2 p-3 rounded-2xl bg-sky-50 border border-sky-200 text-xs">
                <div class="text-[10px] font-bold uppercase text-sky-700">Penerima Akses (PIC Admin POGI)</div>
                <div class="font-extrabold text-slate-900">{{ $recipientInfo['name'] }}</div>
                <div class="text-[11px] text-slate-600">{{ $recipientInfo['title'] }} &bull; {{ $recipientInfo['contact'] }}</div>
              </div>
              <div class="sm:col-span-2">
                <label for="invPurpose" class="block text-xs font-extrabold text-slate-700 mb-1">Tujuan Pemberian Akses <span class="text-rose-500">*</span></label>
                <textarea id="invPurpose" rows="2" required class="w-full px-3.5 py-2 rounded-xl bg-slate-50 border border-slate-200 text-xs font-medium text-slate-900 focus:bg-white focus:outline-none focus:border-[#16b3ac]">{{ $defaultPurpose }}</textarea>
              </div>
              <div>
                <label for="invValidUntil" class="block text-xs font-extrabold text-slate-700 mb-1">Berlaku Sampai Dengan <span class="text-rose-500">*</span></label>
                <input id="invValidUntil" type="date" required min="{{ date('Y-m-d') }}" value="{{ $defaultValidUntil }}"
                  class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 border border-slate-200 text-xs font-semibold text-slate-900 focus:bg-white focus:outline-none focus:border-[#16b3ac]" />
              </div>
              <div>
                <label for="invLocation" class="block text-xs font-extrabold text-slate-700 mb-1">Kota Penandatanganan</label>
                <input id="invLocation" type="text" value="{{ $defaultLocation }}"
                  class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 border border-slate-200 text-xs font-semibold text-slate-900 focus:bg-white focus:outline-none focus:border-[#16b3ac]" />
              </div>
            </div>
          </div>

          <div class="lg:col-span-5 space-y-4">
            <div class="p-5 rounded-3xl bg-white border border-slate-200 shadow-2xs space-y-3 text-xs">
              <div class="font-black text-slate-900">Ruang Lingkup &amp; Ketentuan Resmi</div>
              <ul class="text-[11px] text-slate-600 space-y-1.5 list-disc pl-4 leading-relaxed">
                <li>Menggunakan ID Kepesertaan Kemenkes hanya untuk pendataan/verifikasi SKP sesuai tujuan di samping.</li>
                <li><strong>Tidak mengubah kata sandi, mengambil alih akun, atau mencantumkan kata sandi, PIN, dan OTP di dalam surat PDF.</strong></li>
                <li>Penerima akses wajib menjaga kerahasiaan data; persetujuan berlaku sampai tanggal tertera dan dapat dicabut secara tertulis.</li>
              </ul>
              <label class="flex items-start gap-2.5 p-3 rounded-xl bg-amber-50/70 border border-amber-200 cursor-pointer">
                <input type="checkbox" required class="mt-0.5 w-4 h-4 rounded border-slate-300 text-[#16b3ac]" />
                <span class="text-[11px] font-semibold text-amber-950">Saya menyatakan data benar dan menyetujui ketentuan di atas.</span>
              </label>
            </div>

            <div class="p-5 rounded-3xl bg-white border border-slate-200 shadow-2xs space-y-3">
              <div class="flex items-center justify-between">
                <span class="text-xs font-black text-slate-900">Tanda Tangan Dokter (Signature Pad) *</span>
                <button type="button" onclick="clearInvSignaturePad()" class="px-2.5 py-1 rounded-lg bg-slate-100 hover:bg-slate-200 text-[11px] font-bold text-slate-700 cursor-pointer">Hapus</button>
              </div>
              <div class="relative rounded-2xl border-2 border-dashed border-slate-300 bg-white overflow-hidden">
                <canvas id="invSignatureCanvas" class="w-full h-44 block touch-none cursor-crosshair"></canvas>
                <div id="invSigHint" class="pointer-events-none absolute inset-0 flex flex-col items-center justify-center text-slate-300 text-[11px] font-bold">
                  <span class="material-symbols-outlined text-3xl">gesture</span>
                  <span>Tanda tangani di area ini</span>
                </div>
              </div>
              <button type="submit" id="btnInvStep1Submit"
                class="w-full py-3 px-4 rounded-xl bg-[#16b3ac] hover:bg-[#129993] text-white text-xs font-extrabold shadow-xs transition inline-flex items-center justify-center gap-2 cursor-pointer">
                <span>Setujui, Tandatangani &amp; Selanjutnya</span>
                <span class="material-symbols-outlined text-base">arrow_forward</span>
              </button>
            </div>
          </div>
        </form>
      </div>

      <!-- STEP 2 -->
      <div id="invStep2Panel" class="hidden">
        <div class="p-5 sm:p-6 rounded-3xl bg-white border border-slate-200 shadow-2xs space-y-5">
          <div class="p-4 rounded-2xl bg-emerald-50 border border-emerald-200 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div class="flex items-center gap-3 min-w-0">
              <div id="invStep2VerifiedLottie" class="w-11 h-11 aspect-square rounded-xl bg-white border border-emerald-200 flex items-center justify-center shrink-0 p-1"
                data-lottie="/assets/lottie/pogi-verified-check.json" data-lottie-trigger="once" aria-hidden="true">
                <span data-lottie-fallback class="material-symbols-outlined text-2xl text-emerald-700">verified</span>
              </div>
              <div class="text-xs">
                <div class="font-black text-emerald-950">Surat Pernyataan Berhasil Ditandatangani!</div>
                <div class="text-emerald-800">Nomor Surat: <strong id="invLetterNo" class="font-mono">-</strong> &bull; PDF 2 halaman siap dipratinjau.</div>
              </div>
            </div>
            <button type="button" onclick="openInvConsentPreviewModal()"
              class="px-4 py-2 rounded-xl bg-emerald-700 hover:bg-emerald-800 text-white text-xs font-extrabold transition inline-flex items-center gap-1.5 cursor-pointer shrink-0">
              <span class="material-symbols-outlined text-base">picture_as_pdf</span>
              <span>Pratinjau PDF Surat</span>
            </button>
          </div>

          <div class="p-4 rounded-2xl bg-sky-50 border border-sky-200 text-xs text-sky-900">
            <strong>Langkah Terakhir:</strong> Masukkan kata sandi akun Kemenkes / Plataran Sehat Anda untuk disimpan secara terenkripsi AES-256 (tidak tercetak di PDF) sekaligus mengaktifkan login otomatis ke Portal Mandiri Dokter POGI Anda.
          </div>

          <form onsubmit="submitInviteStep2(event)" class="max-w-lg space-y-4">
            <div>
              <label for="invStep2Username" class="block text-xs font-extrabold text-slate-700 mb-1">ID Kepesertaan Kemenkes / Username LMS</label>
              <input id="invStep2Username" type="text" required value="{{ $defaultMembershipId }}"
                class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 border border-slate-200 text-xs font-bold text-slate-900" />
            </div>
            <div>
              <label for="invStep2Password" class="block text-xs font-extrabold text-slate-700 mb-1">Kata Sandi Akun Kemenkes / Plataran Sehat <span class="text-rose-500">*</span></label>
              <input id="invStep2Password" type="password" required minlength="8" placeholder="Masukkan kata sandi LMS Kemenkes Anda"
                class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 border border-slate-200 text-xs font-semibold text-slate-900 focus:bg-white focus:outline-none focus:border-[#16b3ac]"  autocomplete="current-password" />
            </div>
            <button type="submit" id="btnInvStep2Submit"
              class="px-5 py-3 rounded-xl bg-[#16b3ac] hover:bg-[#129993] text-white text-xs font-extrabold shadow-xs transition inline-flex items-center gap-2 cursor-pointer">
              <span class="material-symbols-outlined text-base">check_circle</span>
              <span>Simpan Kata Sandi &amp; Masuk Portal Dokter</span>
            </button>
          </form>
        </div>
      </div>
    @endif
  </main>

  <script src="{{ \App\Support\AssetUrl::versioned('js/vendor/lottie.min.js') }}"></script>
  <script src="{{ \App\Support\AssetUrl::versioned('js/pogi_lottie.js') }}"></script>
  <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js" integrity="sha384-JcnsjUPPylna1s1fvi1u12X5qjY5OL56iySh75FdtrwhO/SWXgMjoVqcKyIIWOLk" crossorigin="anonymous" onerror="var s=document.createElement('script');s.src='{{ \App\Support\AssetUrl::versioned('js/vendor/jspdf.umd.min.js') }}';document.head.appendChild(s);"></script>
  <script src="{{ \App\Support\AssetUrl::versioned('js/kemenkes_consent_pdf.js') }}"></script>
  <script>
    window.__POGI_CONSENT_INVITE_CONFIG__ = {
      csrfToken: @json(csrf_token()),
      verifyUrl: @json(route("consent.invite.verify", ["token" => $token ?? ""])),
      signUrl: @json(route("consent.invite.sign", ["token" => $token ?? ""])),
      credentialsUrl: @json(route("consent.invite.credentials", ["token" => $token ?? ""])),
      activeConsent: @json($activeConsent ?? null),
      showSignPad: @json(empty($inviteInvalid) && !empty($isVerified))
    };
  </script>
  <script src="{{ \App\Support\AssetUrl::versioned('js/pages/doctor-portal/consent-invite.min.js') }}"></script>

  {{-- Modal Pratinjau PDF Surat Pernyataan (Fullscreen Edge-to-Edge Tanpa Toolbar) --}}
  <x-fullscreen-pdf-preview
    id="invConsentPdfPreviewModal"
    title="Pratinjau Surat Pernyataan Akses Kemenkes"
    subtitle-id="invConsentPreviewMeta"
    subtitle-default="Surat pernyataan resmi yang telah Anda tandatangani."
    frame-id="invConsentPdfFrame"
    frame-title="Pratinjau PDF Surat Pernyataan"
    download-action="downloadInvConsentPdf()"
    close-action="closeInvConsentPreviewModal()"
    close-aria-label="Tutup"
  />
  <script src="{{ \App\Support\AssetUrl::versioned('js/drawer-bottom.js') }}"></script>
  <script src="{{ \App\Support\AssetUrl::versioned('js/navigation.js') }}"></script>
</body>
</html>
