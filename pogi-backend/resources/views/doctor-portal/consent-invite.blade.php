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
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@20..48,400,0,0" rel="stylesheet">
  <link rel="stylesheet" href="/css/style.css">
  <script src="https://cdn.tailwindcss.com"></script>
  <style>
    body.consent-ambient {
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
    .neu-icon-well {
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
        <div class="neu-icon-well w-10 h-10 rounded-xl p-1 flex items-center justify-center shrink-0">
          <img src="/logo.png" alt="Logo POGI" class="w-full h-full object-contain" width="48" height="48">
        </div>
        <div class="min-w-0">
          <div class="font-black text-xs sm:text-sm text-[#0f766e] tracking-tight leading-none">POGI SKP TRACKER</div>
          <div class="text-[11px] text-slate-500 font-semibold truncate mt-0.5">Surat Pernyataan Pemberian Akses ID Kemenkes</div>
        </div>
      </div>
      <a href="{{ route('doctor.login') }}" class="px-3.5 py-2 rounded-xl bg-white/80 hover:bg-white border border-slate-200/80 text-xs font-bold text-slate-700 hover:text-[#0f766e] inline-flex items-center gap-1.5 shadow-2xs transition shrink-0">
        <span class="material-symbols-outlined text-base">login</span>
        <span>Login Portal Dokter</span>
      </a>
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
        <div class="neu-icon-well w-14 h-14 mx-auto rounded-2xl text-rose-600 flex items-center justify-center">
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
          <div class="neu-icon-well w-12 h-12 aspect-square rounded-2xl flex items-center justify-center shrink-0 p-1.5"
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

        <div class="neu-inset grid grid-cols-2 gap-3 p-3.5 rounded-2xl text-[11px]">
          <div>
            <span class="text-slate-500 font-bold block text-[10px] uppercase tracking-wider">Batas Percobaan</span>
            <span class="font-extrabold text-slate-900 mt-0.5 block">Sisa <span id="otpRemainingLabel">{{ $otpRemainingAttempts ?? 5 }}</span> / {{ $otpMaxAttempts ?? 5 }} kali</span>
          </div>
          <div class="border-l border-slate-300/60 pl-3">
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
                <label class="block text-xs font-extrabold text-slate-700 mb-1">ID Kepesertaan Kemenkes / Username Plataran Sehat <span class="text-rose-500">*</span></label>
                <input id="invMembershipId" type="text" required value="{{ $defaultMembershipId }}" placeholder="Contoh: NIK / Email / ID Akun SATUSEHAT"
                  class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 border border-slate-200 text-xs font-semibold text-slate-900 focus:bg-white focus:outline-none focus:border-[#16b3ac]" />
              </div>
              <div>
                <label class="block text-xs font-extrabold text-slate-700 mb-1">Tempat Lahir <span class="text-rose-500">*</span></label>
                <input id="invBirthPlace" type="text" required value="{{ $defaultBirthPlace }}" placeholder="Contoh: Surabaya"
                  class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 border border-slate-200 text-xs font-semibold text-slate-900 focus:bg-white focus:outline-none focus:border-[#16b3ac]" />
              </div>
              <div>
                <label class="block text-xs font-extrabold text-slate-700 mb-1">Tanggal Lahir <span class="text-rose-500">*</span></label>
                <input id="invBirthDate" type="date" required value="{{ $defaultBirthDate }}"
                  class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 border border-slate-200 text-xs font-semibold text-slate-900 focus:bg-white focus:outline-none focus:border-[#16b3ac]" />
              </div>
              <div class="sm:col-span-2">
                <label class="block text-xs font-extrabold text-slate-700 mb-1">Alamat Domisili / Praktik <span class="text-rose-500">*</span></label>
                <textarea id="invAddress" rows="2" required class="w-full px-3.5 py-2 rounded-xl bg-slate-50 border border-slate-200 text-xs font-medium text-slate-900 focus:bg-white focus:outline-none focus:border-[#16b3ac]">{{ $defaultAddress }}</textarea>
              </div>
              <div class="sm:col-span-2 p-3 rounded-2xl bg-sky-50 border border-sky-200 text-xs">
                <div class="text-[10px] font-bold uppercase text-sky-700">Penerima Akses (PIC Admin POGI)</div>
                <div class="font-extrabold text-slate-900">{{ $recipientInfo['name'] }}</div>
                <div class="text-[11px] text-slate-600">{{ $recipientInfo['title'] }} &bull; {{ $recipientInfo['contact'] }}</div>
              </div>
              <div class="sm:col-span-2">
                <label class="block text-xs font-extrabold text-slate-700 mb-1">Tujuan Pemberian Akses <span class="text-rose-500">*</span></label>
                <textarea id="invPurpose" rows="2" required class="w-full px-3.5 py-2 rounded-xl bg-slate-50 border border-slate-200 text-xs font-medium text-slate-900 focus:bg-white focus:outline-none focus:border-[#16b3ac]">{{ $defaultPurpose }}</textarea>
              </div>
              <div>
                <label class="block text-xs font-extrabold text-slate-700 mb-1">Berlaku Sampai Dengan <span class="text-rose-500">*</span></label>
                <input id="invValidUntil" type="date" required min="{{ date('Y-m-d') }}" value="{{ $defaultValidUntil }}"
                  class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 border border-slate-200 text-xs font-semibold text-slate-900 focus:bg-white focus:outline-none focus:border-[#16b3ac]" />
              </div>
              <div>
                <label class="block text-xs font-extrabold text-slate-700 mb-1">Kota Penandatanganan</label>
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
              <label class="block text-xs font-extrabold text-slate-700 mb-1">ID Kepesertaan Kemenkes / Username LMS</label>
              <input id="invStep2Username" type="text" required value="{{ $defaultMembershipId }}"
                class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 border border-slate-200 text-xs font-bold text-slate-900" />
            </div>
            <div>
              <label class="block text-xs font-extrabold text-slate-700 mb-1">Kata Sandi Akun Kemenkes / Plataran Sehat <span class="text-rose-500">*</span></label>
              <input id="invStep2Password" type="password" required minlength="4" placeholder="Masukkan kata sandi LMS Kemenkes Anda"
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

  <script src="/js/vendor/lottie.min.js"></script>
  <script src="/js/pogi_lottie.js"></script>
  <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
  <script>if (!window.jspdf) { document.write('<script src="/js/vendor/jspdf.umd.min.js"><\/script>'); }</script>
  <script src="/js/kemenkes_consent_pdf.js"></script>
  <script>
    const CSRF_TOKEN = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
    let INV_CONSENT_OBJ = @json($activeConsent ?? null);
    let invCanvas = null, invCtx = null, invDrawing = false, invHasInk = false;

    function showInvBanner(msg, type = 'success') {
      const el = document.getElementById('invToastBanner');
      if (!el) return;
      el.className = 'p-3.5 rounded-2xl text-xs font-bold ' + (type === 'success' ? 'bg-emerald-50 border border-emerald-200 text-emerald-800' : 'bg-rose-50 border border-rose-200 text-rose-700');
      el.innerText = msg;
      el.classList.remove('hidden');
    }

    async function submitInviteVerification(e) {
      e.preventDefault();
      const errEl = document.getElementById('inviteVerifyError');
      const val = (document.getElementById('inviteOtpInput')?.value || '').replace(/\D+/g, '').trim();
      const btn = document.getElementById('btnVerifyInviteSubmit');
      if (errEl) errEl.classList.add('hidden');
      if (val.length !== 6) {
        if (errEl) {
          errEl.innerText = 'Masukkan 6 digit angka Kode OTP dari pesan WhatsApp.';
          errEl.classList.remove('hidden');
        }
        return;
      }
      if (btn) btn.disabled = true;

      try {
        const res = await fetch('{{ route("consent.invite.verify", ["token" => $token]) }}', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': CSRF_TOKEN },
          body: JSON.stringify({ otp_code: val })
        });
        const data = await res.json();
        if (res.ok && data.success) {
          window.location.reload();
        } else {
          if (typeof data.remaining_attempts === 'number') {
            const remEl = document.getElementById('otpRemainingLabel');
            if (remEl) remEl.innerText = String(data.remaining_attempts);
          }
          if (errEl) { errEl.innerText = data.message || 'Kode OTP tidak sesuai.'; errEl.classList.remove('hidden'); }
          if (res.status === 423 || res.status === 410 || res.status === 403) {
            setTimeout(() => window.location.reload(), 1600);
          }
        }
      } catch (err) {
        if (errEl) { errEl.innerText = 'Gagal menghubungi server.'; errEl.classList.remove('hidden'); }
      } finally {
        if (btn) btn.disabled = false;
      }
    }

    @if(empty($inviteInvalid) && !empty($isVerified))
    function initInvSigPad() {
      invCanvas = document.getElementById('invSignatureCanvas');
      if (!invCanvas) return;
      const resize = () => {
        const ratio = Math.max(window.devicePixelRatio || 1, 1);
        const r = invCanvas.getBoundingClientRect();
        if (!r.width) return;
        invCanvas.width = Math.floor(r.width * ratio);
        invCanvas.height = Math.floor(r.height * ratio);
        invCtx = invCanvas.getContext('2d');
        invCtx.scale(ratio, ratio);
        invCtx.lineWidth = 2.2;
        invCtx.lineCap = 'round';
        invCtx.lineJoin = 'round';
        invCtx.strokeStyle = '#0f172a';
      };
      resize();
      window.addEventListener('resize', resize);
      const pos = (e) => { const r = invCanvas.getBoundingClientRect(); return { x: e.clientX - r.left, y: e.clientY - r.top }; };
      invCanvas.addEventListener('pointerdown', (e) => {
        if (!invCtx) resize();
        invDrawing = true;
        const p = pos(e);
        invCtx.beginPath();
        invCtx.moveTo(p.x, p.y);
      });
      invCanvas.addEventListener('pointermove', (e) => {
        if (!invDrawing || !invCtx) return;
        const p = pos(e);
        invCtx.lineTo(p.x, p.y);
        invCtx.stroke();
        if (!invHasInk) {
          invHasInk = true;
          document.getElementById('invSigHint')?.classList.add('hidden');
        }
      });
      ['pointerup', 'pointercancel'].forEach(ev => invCanvas.addEventListener(ev, () => { invDrawing = false; }));
    }

    function clearInvSignaturePad() {
      if (!invCanvas || !invCtx) return;
      invCtx.clearRect(0, 0, invCanvas.width, invCanvas.height);
      invHasInk = false;
      document.getElementById('invSigHint')?.classList.remove('hidden');
    }

    async function submitInviteStep1(e) {
      e.preventDefault();
      if (!invHasInk || !invCanvas) {
        showInvBanner('Mohon bubuhkan tanda tangan Anda pada kotak Signature Pad terlebih dahulu.', 'error');
        return;
      }
      const btn = document.getElementById('btnInvStep1Submit');
      if (btn) btn.disabled = true;
      try {
        const res = await fetch('{{ route("consent.invite.sign", ["token" => $token]) }}', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': CSRF_TOKEN },
          body: JSON.stringify({
            kemenkes_membership_id: document.getElementById('invMembershipId')?.value?.trim() || '',
            birth_place: document.getElementById('invBirthPlace')?.value?.trim() || '',
            birth_date: document.getElementById('invBirthDate')?.value || '',
            address: document.getElementById('invAddress')?.value?.trim() || '',
            purpose: document.getElementById('invPurpose')?.value?.trim() || '',
            valid_until: document.getElementById('invValidUntil')?.value || '',
            signed_location: document.getElementById('invLocation')?.value?.trim() || 'Jakarta',
            signature_data_url: invCanvas.toDataURL('image/png'),
          })
        });
        const data = await res.json();
        if (!res.ok || !data.success) {
          showInvBanner(data.message || 'Gagal menyimpan surat pernyataan.', 'error');
          return;
        }
        INV_CONSENT_OBJ = data.consent;
        document.getElementById('invLetterNo').innerText = data.consent?.letter_number || '-';
        document.getElementById('invStep2Username').value = data.consent?.kemenkes_membership_id || '';
        document.getElementById('invStep1Panel')?.classList.add('hidden');
        document.getElementById('invStep2Panel')?.classList.remove('hidden');
        if (window.PogiLottie) {
          window.PogiLottie.replay('invStep2VerifiedLottie');
        }
        document.getElementById('invStepBadge1').className = 'w-7 h-7 rounded-full bg-emerald-600 text-white text-xs font-black flex items-center justify-center shrink-0';
        document.getElementById('invStepBadge1').innerText = '✓';
        document.getElementById('invStepTab2').className = 'p-3 rounded-xl border bg-teal-50/70 border-[#16b3ac] flex items-center gap-3';
        document.getElementById('invStepBadge2').className = 'w-7 h-7 rounded-full bg-[#16b3ac] text-white text-xs font-black flex items-center justify-center shrink-0';
        showInvBanner('Surat Pernyataan tersimpan! Silakan lanjutkan mengisi kata sandi Kemenkes pada Langkah 2.', 'success');
      } catch (err) {
        showInvBanner('Terjadi kesalahan jaringan.', 'error');
      } finally {
        if (btn) btn.disabled = false;
      }
    }

    async function submitInviteStep2(e) {
      e.preventDefault();
      const btn = document.getElementById('btnInvStep2Submit');
      if (btn) btn.disabled = true;
      try {
        const res = await fetch('{{ route("consent.invite.credentials", ["token" => $token]) }}', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': CSRF_TOKEN },
          body: JSON.stringify({
            plataran_sehat_username: document.getElementById('invStep2Username')?.value?.trim() || '',
            plataran_sehat_password: document.getElementById('invStep2Password')?.value || '',
          })
        });
        const data = await res.json();
        if (!res.ok || !data.success) {
          showInvBanner(data.message || 'Gagal menyimpan kata sandi.', 'error');
          return;
        }
        showInvBanner(data.message || 'Akun aktif! Mengalihkan ke Portal Mandiri Dokter...', 'success');
        setTimeout(() => { window.location.href = data.redirect_url || '/portal/skp'; }, 900);
      } catch (err) {
        showInvBanner('Gagal menghubungi server.', 'error');
      } finally {
        if (btn) btn.disabled = false;
      }
    }

    function openInvConsentPreviewModal() {
      if (!INV_CONSENT_OBJ || !INV_CONSENT_OBJ.signature_data_url) return;
      if (!window.PogiConsentPdf || typeof window.PogiConsentPdf.getBlobUrl !== 'function') return;
      const blobUrl = window.PogiConsentPdf.getBlobUrl(INV_CONSENT_OBJ);
      const frame = document.getElementById('invConsentPdfFrame');
      if (frame && blobUrl) {
        frame.src = blobUrl + '#toolbar=1&navpanes=0';
      }
      const meta = document.getElementById('invConsentPreviewMeta');
      if (meta) {
        meta.textContent = `No. ${INV_CONSENT_OBJ.letter_number || '-'} • ID Kepesertaan: ${INV_CONSENT_OBJ.kemenkes_membership_id || '-'}`;
      }
      const modal = document.getElementById('invConsentPdfPreviewModal');
      if (modal) modal.classList.remove('hidden');
    }

    function closeInvConsentPreviewModal() {
      const modal = document.getElementById('invConsentPdfPreviewModal');
      if (modal) modal.classList.add('hidden');
      const frame = document.getElementById('invConsentPdfFrame');
      if (frame) frame.src = 'about:blank';
    }

    function downloadInvConsentPdf() {
      if (INV_CONSENT_OBJ && window.PogiConsentPdf) {
        window.PogiConsentPdf.download(INV_CONSENT_OBJ);
      }
    }

    document.addEventListener('DOMContentLoaded', initInvSigPad);
    @endif
  </script>

  <!-- Modal Pratinjau PDF Surat Pernyataan (Tautan Undangan Dokter) -->
  <div id="invConsentPdfPreviewModal"
    class="fixed inset-0 z-[9999] bg-slate-900/60 backdrop-blur-xs hidden flex items-center justify-center p-0 sm:p-4" role="dialog" aria-modal="true">
    <div class="bg-white rounded-none sm:rounded-2xl shadow-xl border-0 sm:border border-slate-200 w-full max-w-4xl h-full sm:h-auto sm:max-h-[92vh] overflow-hidden flex flex-col">
      <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between gap-3 bg-slate-50/70 shrink-0">
        <div class="flex items-center gap-2.5">
          <span class="material-symbols-outlined text-[#0d9488]">picture_as_pdf</span>
          <div>
            <h3 class="text-sm font-black text-slate-900">Pratinjau Surat Pernyataan Akses Kemenkes</h3>
            <p id="invConsentPreviewMeta" class="text-[11px] text-slate-500">Surat pernyataan resmi yang telah Anda tandatangani.</p>
          </div>
        </div>
        <button type="button" onclick="closeInvConsentPreviewModal()"
          class="p-1.5 rounded-lg hover:bg-slate-200/70 text-slate-500 transition cursor-pointer" aria-label="Tutup">
          <span class="material-symbols-outlined text-lg">close</span>
        </button>
      </div>
      <div class="p-4 sm:p-5 overflow-y-auto flex-1">
        <div class="rounded-xl border border-slate-200 bg-slate-100 overflow-hidden">
          <iframe id="invConsentPdfFrame" class="w-full h-[58vh] sm:h-[64vh] bg-slate-100" title="Pratinjau PDF Surat Pernyataan"></iframe>
        </div>
      </div>
      <div class="px-5 py-3.5 border-t border-slate-100 bg-slate-50/70 flex items-center justify-between gap-2 shrink-0">
        <button type="button" onclick="downloadInvConsentPdf()"
          class="px-3.5 py-2 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-xs font-extrabold transition inline-flex items-center gap-1.5 cursor-pointer">
          <span class="material-symbols-outlined text-sm">download</span>
          <span>Unduh PDF</span>
        </button>
        <button type="button" onclick="closeInvConsentPreviewModal()"
          class="px-4 py-2 rounded-xl bg-white hover:bg-slate-100 text-slate-700 border border-slate-200 text-xs font-bold transition cursor-pointer">
          Tutup
        </button>
      </div>
    </div>
  </div>
</body>
</html>
