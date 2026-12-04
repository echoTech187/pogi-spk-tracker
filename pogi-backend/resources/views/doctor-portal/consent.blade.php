@extends('layouts.app')

@section('title', 'Surat Akses Kemenkes - Portal Mandiri Dokter Sp.OG | POGI SKP Tracker')

@section('content')
@php
  $consentSource = $activeConsent ?? $latestConsent;
  $hasActive = !empty($activeConsent);
  $defaultValidUntil = $activeConsent?->valid_until
      ? \Carbon\Carbon::parse($activeConsent->valid_until)->toDateString()
      : ($period?->end_date ? \Carbon\Carbon::parse($period->end_date)->toDateString() : \Carbon\Carbon::now()->addYear()->toDateString());
  $defaultBirthDate = old('birth_date', $doctor->birth_date ? \Carbon\Carbon::parse($doctor->birth_date)->toDateString() : '');
  $defaultBirthPlace = $doctor->birth_place ?? '';
  $defaultAddress = $doctor->address ?? ($doctor->institution_city ?? '');
  $defaultMembershipId = $activeConsent?->kemenkes_membership_id ?? ($doctor->plataran_sehat_username ?? '');
  $defaultPurpose = $activeConsent?->purpose ?? 'Pendataan, verifikasi, dan pemantauan kecukupan SKP serta pemenuhan regulasi Kemenkes pada Sistem Plataran Sehat / SKP POGI.';
  $defaultLocation = $activeConsent?->signed_location ?? ($doctor->institution_city ?: ($doctor->province_name ?: 'Jakarta'));
  $phoneEmailDisplay = implode(' / ', array_values(array_filter([$doctor->whatsapp_number ?? null, $doctor->email ?? null]))) ?: '-';
  $showStep2Initial = request()->query('step') === '2' && $hasActive;
@endphp

<div class="max-w-5xl mx-auto space-y-5 sm:space-y-6">
  <!-- Header Halaman -->
  <div class="p-5 sm:p-6 rounded-3xl bg-white border border-slate-200/90 shadow-2xs flex flex-col sm:flex-row sm:items-center justify-between gap-4">
    <div class="flex items-start sm:items-center gap-3.5">
      <div class="w-12 h-12 rounded-2xl bg-[#16b3ac] text-white flex items-center justify-center shadow-xs shrink-0">
        <span class="material-symbols-outlined text-2xl">draw</span>
      </div>
      <div>
        <div class="flex items-center gap-2 flex-wrap">
          <h1 class="text-lg sm:text-xl font-black text-slate-900">Surat Pernyataan &amp; Pemberian Akses Kemenkes</h1>
          @if($hasActive)
            <span id="consentHeaderBadge" class="px-2.5 py-0.5 rounded-full text-[11px] font-extrabold bg-emerald-50 text-emerald-700 border border-emerald-200">
              &#10003; Aktif (No. {{ $activeConsent->letter_number }})
            </span>
          @else
            <span id="consentHeaderBadge" class="px-2.5 py-0.5 rounded-full text-[11px] font-extrabold bg-amber-50 text-amber-800 border border-amber-200">
              Belum Ditandatangani
            </span>
          @endif
        </div>
        <p class="text-xs text-slate-500 mt-0.5">
          Formulir resmi otorisasi pendampingan verifikasi SKP &amp; data Kemenkes oleh PIC Admin POGI. Identitas Anda terisi otomatis; cukup lengkapi bagian yang diperlukan lalu tandatangani di layar.
        </p>
      </div>
    </div>
    @if($hasActive)
      <button type="button" onclick="openPortalConsentPreviewModal()"
        class="px-4 py-2.5 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-xs font-extrabold shadow-xs transition inline-flex items-center justify-center gap-1.5 cursor-pointer shrink-0">
        <span class="material-symbols-outlined text-base">picture_as_pdf</span>
        <span>Pratinjau PDF Surat</span>
      </button>
    @endif
  </div>

  <!-- Indikator 2 Langkah -->
  <div class="p-4 rounded-2xl bg-white border border-slate-200/90 shadow-2xs">
    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
      <button type="button" onclick="goToConsentStep(1)" id="stepTab1"
        class="p-3 rounded-xl border text-left transition flex items-center gap-3 cursor-pointer {{ !$showStep2Initial ? 'bg-teal-50/70 border-[#16b3ac] ring-2 ring-[#16b3ac]/15' : 'bg-slate-50 border-slate-200' }}">
        <span id="stepBadge1" class="w-7 h-7 rounded-full text-xs font-black flex items-center justify-center shrink-0 {{ !$showStep2Initial ? 'bg-[#16b3ac] text-white' : 'bg-emerald-600 text-white' }}">
          {{ $hasActive ? '✓' : '1' }}
        </span>
        <div class="min-w-0">
          <div class="text-xs font-black text-slate-900">Langkah 1: Formulir &amp; Tanda Tangan</div>
          <div class="text-[11px] text-slate-500 truncate">Lengkapi identitas, ID Kepesertaan, &amp; TTD di Signature Pad</div>
        </div>
      </button>
      <button type="button" onclick="goToConsentStep(2)" id="stepTab2"
        class="p-3 rounded-xl border text-left transition flex items-center gap-3 cursor-pointer {{ $showStep2Initial ? 'bg-teal-50/70 border-[#16b3ac] ring-2 ring-[#16b3ac]/15' : 'bg-slate-50 border-slate-200' }}">
        <span id="stepBadge2" class="w-7 h-7 rounded-full text-xs font-black flex items-center justify-center shrink-0 {{ $showStep2Initial ? 'bg-[#16b3ac] text-white' : ($hasLmsPassword ? 'bg-emerald-600 text-white' : 'bg-slate-200 text-slate-600') }}">
          {{ $hasLmsPassword ? '✓' : '2' }}
        </span>
        <div class="min-w-0">
          <div class="text-xs font-black text-slate-900">Langkah 2: Kata Sandi Akses Kemenkes</div>
          <div class="text-[11px] text-slate-500 truncate">Diinput setelah surat disetujui (terenkripsi, tidak dicetak di PDF)</div>
        </div>
      </button>
    </div>
  </div>

  <!-- LANGKAH 1: FORMULIR & SIGNATURE PAD -->
  <div id="consentStep1Panel" class="{{ $showStep2Initial ? 'hidden' : '' }} space-y-5">
    @if($hasActive)
      @php
        $portalAdminVerif = strtoupper((string) ($activeConsent->admin_verification_status ?? 'PENDING_REVIEW'));
      @endphp
      <div class="p-4 sm:p-5 rounded-2xl {{ $portalAdminVerif === 'REVISION_REQUIRED' ? 'bg-rose-50/70 border-rose-200' : 'bg-emerald-50/70 border-emerald-200' }} border flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div class="space-y-1 text-xs">
          <div class="flex items-center gap-2 flex-wrap">
            <span class="font-extrabold {{ $portalAdminVerif === 'REVISION_REQUIRED' ? 'text-rose-900' : 'text-emerald-900' }}">Surat Pernyataan Pemberian Akses Anda Sedang Aktif</span>
            @if($portalAdminVerif === 'VERIFIED')
              <span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold bg-teal-100 text-teal-800 border border-teal-200">
                &#10003; Terverifikasi Admin POGI
              </span>
            @elseif($portalAdminVerif === 'REVISION_REQUIRED')
              <span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold bg-rose-100 text-rose-800 border border-rose-200">
                Perlu Perbaikan
              </span>
            @else
              <span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold bg-amber-100 text-amber-900 border border-amber-200">
                Menunggu Pemeriksaan Admin POGI
              </span>
            @endif
          </div>
          <div class="{{ $portalAdminVerif === 'REVISION_REQUIRED' ? 'text-rose-800' : 'text-emerald-800' }}">
            Nomor: <strong class="font-mono">{{ $activeConsent->letter_number }}</strong> &bull;
            Berlaku s/d <strong>{{ \Carbon\Carbon::parse($activeConsent->valid_until)->format('d M Y') }}</strong> &bull;
            Penerima Akses: <strong>{{ $activeConsent->recipient_name }}</strong>
          </div>
          @if(!empty($activeConsent->admin_verified_by_name) || !empty($activeConsent->admin_verification_notes))
            <div class="text-[11px] {{ $portalAdminVerif === 'REVISION_REQUIRED' ? 'text-rose-800' : 'text-emerald-900/80' }}">
              @if(!empty($activeConsent->admin_verified_by_name))
                Pemeriksa: <strong>{{ $activeConsent->admin_verified_by_name }}</strong>
                @if(!empty($activeConsent->admin_verified_at))
                  ({{ \Carbon\Carbon::parse($activeConsent->admin_verified_at)->format('d M Y H:i') }})
                @endif
              @endif
              @if(!empty($activeConsent->admin_verification_notes))
                <span class="ml-1">&bull; Catatan: <em>{{ $activeConsent->admin_verification_notes }}</em></span>
              @endif
            </div>
          @endif
        </div>
        <div class="flex items-center gap-2 flex-wrap shrink-0">
          <button type="button" onclick="openPortalConsentPreviewModal()"
            class="px-3.5 py-2 rounded-xl bg-emerald-700 hover:bg-emerald-800 text-white text-xs font-extrabold transition inline-flex items-center gap-1.5 cursor-pointer">
            <span class="material-symbols-outlined text-sm">picture_as_pdf</span>
            <span>Pratinjau PDF Surat</span>
          </button>
          <button type="button" onclick="goToConsentStep(2)"
            class="px-3.5 py-2 rounded-xl bg-white hover:bg-slate-50 border border-emerald-300 text-emerald-800 text-xs font-extrabold transition inline-flex items-center gap-1.5 cursor-pointer">
            <span class="material-symbols-outlined text-sm">key</span>
            <span>Isi / Ubah Password Kemenkes</span>
          </button>
          <button type="button" onclick="revokeConsentRequest()"
            class="px-3 py-2 rounded-xl bg-rose-50 hover:bg-rose-100 border border-rose-200 text-rose-700 text-xs font-bold transition cursor-pointer">
            Cabut Persetujuan
          </button>
        </div>
      </div>
    @endif

    <form id="consentSignForm" onsubmit="submitConsentStep1(event)" class="grid grid-cols-1 lg:grid-cols-12 gap-5">
      <!-- Kolom Kiri: Data Otomatis + Input Tambahan -->
      <div class="lg:col-span-7 p-5 sm:p-6 rounded-3xl bg-white border border-slate-200/90 shadow-2xs space-y-5">
        <div>
          <h2 class="text-sm font-black text-slate-900">1. Identitas Pemberi Persetujuan (Otomatis dari Data Anda)</h2>
          <p class="text-[11px] text-slate-500 mt-0.5">Data dasar Anda sudah terisi otomatis. Lengkapi ID Kepesertaan Kemenkes, tempat/tanggal lahir, dan alamat.</p>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 p-3.5 rounded-2xl bg-slate-50 border border-slate-200/80 text-xs">
          <div>
            <span class="text-[10px] font-bold uppercase text-slate-400 block">Nama Lengkap</span>
            <span class="font-extrabold text-slate-900">{{ $doctor->full_name }}</span>
          </div>
          <div>
            <span class="text-[10px] font-bold uppercase text-slate-400 block">Gelar / Spesialisasi</span>
            <span class="font-bold text-slate-800">{{ $doctor->specialization_title ?: 'Spesialis Obstetri dan Ginekologi (Sp.OG)' }}</span>
          </div>
          <div>
            <span class="text-[10px] font-bold uppercase text-slate-400 block">Nomor STR</span>
            <span class="font-mono font-bold text-slate-800">{{ $doctor->str_number ?: '-' }}</span>
          </div>
          <div>
            <span class="text-[10px] font-bold uppercase text-slate-400 block">Telepon / Email</span>
            <span class="font-semibold text-slate-700 break-all">{{ $phoneEmailDisplay }}</span>
          </div>
          <div class="sm:col-span-2">
            <span class="text-[10px] font-bold uppercase text-slate-400 block">Instansi / Cabang POGI</span>
            <span class="font-semibold text-slate-800">{{ $doctor->institution_name ?: '-' }} &bull; {{ $doctor->branch_name ?: 'PP POGI' }}</span>
          </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
          <div class="sm:col-span-2">
            <label for="consentMembershipId" class="block text-xs font-extrabold text-slate-700 mb-1">
              ID Kepesertaan Kemenkes / Username Plataran Sehat <span class="text-rose-500">*</span>
            </label>
            <input id="consentMembershipId" name="kemenkes_membership_id" type="text" required
              value="{{ $defaultMembershipId }}" oninput="refreshLetterPreview()"
              placeholder="Contoh: NIK / Email / ID Akun SATUSEHAT SDMK"
              class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 border border-slate-200 text-xs font-semibold text-slate-900 focus:bg-white focus:outline-none focus:border-[#16b3ac]" />
            <p class="text-[10px] text-slate-500 mt-1">Kata sandi diisi pada <strong>Langkah 2</strong> setelah formulir ini ditandatangani (tidak dicantumkan di dalam surat PDF).</p>
          </div>
          <div>
            <label for="consentBirthPlace" class="block text-xs font-extrabold text-slate-700 mb-1">
              Tempat Lahir <span class="text-rose-500">*</span>
            </label>
            <input id="consentBirthPlace" name="birth_place" type="text" required
              value="{{ $defaultBirthPlace }}" oninput="refreshLetterPreview()"
              placeholder="Contoh: Surabaya"
              class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 border border-slate-200 text-xs font-semibold text-slate-900 focus:bg-white focus:outline-none focus:border-[#16b3ac]" />
          </div>
          <div>
            <label for="consentBirthDate" class="block text-xs font-extrabold text-slate-700 mb-1">
              Tanggal Lahir <span class="text-rose-500">*</span>
            </label>
            <input id="consentBirthDate" name="birth_date" type="date" required
              value="{{ $defaultBirthDate }}" onchange="refreshLetterPreview()"
              class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 border border-slate-200 text-xs font-semibold text-slate-900 focus:bg-white focus:outline-none focus:border-[#16b3ac]" />
          </div>
          <div class="sm:col-span-2">
            <label for="consentAddress" class="block text-xs font-extrabold text-slate-700 mb-1">
              Alamat Domisili / Praktik <span class="text-rose-500">*</span>
            </label>
            <textarea id="consentAddress" name="address" rows="2" required oninput="refreshLetterPreview()"
              placeholder="Masukkan alamat lengkap tempat tinggal atau praktik utama Anda"
              class="w-full px-3.5 py-2 rounded-xl bg-slate-50 border border-slate-200 text-xs font-medium text-slate-900 focus:bg-white focus:outline-none focus:border-[#16b3ac]">{{ $defaultAddress }}</textarea>
          </div>
        </div>

        <div class="border-t border-slate-100 pt-4 space-y-3">
          <h2 class="text-sm font-black text-slate-900">2. Penerima Akses &amp; Ketentuan Persetujuan</h2>
          <div class="p-3.5 rounded-2xl bg-sky-50/70 border border-sky-200/80 text-xs space-y-1">
            <div class="flex items-center justify-between gap-2">
              <span class="text-[10px] font-bold uppercase text-sky-700">Penerima Akses (PIC Admin POGI)</span>
              <span class="px-2 py-0.5 rounded-full bg-white text-sky-800 border border-sky-200 text-[10px] font-bold">Otomatis</span>
            </div>
            <div class="font-extrabold text-slate-900">{{ $recipientInfo['name'] }}</div>
            <div class="text-[11px] text-slate-600">{{ $recipientInfo['title'] }} &bull; {{ $recipientInfo['contact'] }}</div>
          </div>

          <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
            <div class="sm:col-span-2">
              <label for="consentPurpose" class="block text-xs font-extrabold text-slate-700 mb-1">
                Tujuan Pemberian Akses <span class="text-rose-500">*</span>
              </label>
              <textarea id="consentPurpose" name="purpose" rows="2" required oninput="refreshLetterPreview()"
                class="w-full px-3.5 py-2 rounded-xl bg-slate-50 border border-slate-200 text-xs font-medium text-slate-900 focus:bg-white focus:outline-none focus:border-[#16b3ac]">{{ $defaultPurpose }}</textarea>
            </div>
            <div>
              <label for="consentValidUntil" class="block text-xs font-extrabold text-slate-700 mb-1">
                Persetujuan Berlaku Sampai Dengan <span class="text-rose-500">*</span>
              </label>
              <input id="consentValidUntil" name="valid_until" type="date" required
                min="{{ date('Y-m-d') }}" value="{{ $defaultValidUntil }}" onchange="refreshLetterPreview()"
                class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 border border-slate-200 text-xs font-semibold text-slate-900 focus:bg-white focus:outline-none focus:border-[#16b3ac]" />
            </div>
            <div>
              <label for="consentLocation" class="block text-xs font-extrabold text-slate-700 mb-1">
                Kota Penandatanganan
              </label>
              <input id="consentLocation" name="signed_location" type="text"
                value="{{ $defaultLocation }}" oninput="refreshLetterPreview()"
                class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 border border-slate-200 text-xs font-semibold text-slate-900 focus:bg-white focus:outline-none focus:border-[#16b3ac]" />
            </div>
          </div>
        </div>
      </div>

      <!-- Kolom Kanan: Ringkasan Isi Surat & Signature Pad -->
      <div class="lg:col-span-5 space-y-5">
        <!-- Pratinjau Isi Surat Resmi -->
        <div class="p-5 rounded-3xl bg-white border border-slate-200/90 shadow-2xs space-y-3 text-xs">
          <div class="flex items-center justify-between gap-2 border-b border-slate-100 pb-3">
            <div>
              <h3 class="font-black text-slate-900 text-xs uppercase tracking-wide">Pratinjau Surat Pernyataan</h3>
              <p class="text-[11px] text-slate-500">Sesuai template resmi Kemenkes POGI (2 halaman PDF)</p>
            </div>
            <span class="material-symbols-outlined text-[#16b3ac]">description</span>
          </div>

          <div class="p-3.5 rounded-2xl bg-slate-50 border border-slate-200/80 space-y-2 text-[11px] text-slate-700 leading-relaxed max-h-64 overflow-y-auto">
            <div class="text-center font-black text-slate-900 text-[11px]">
              SURAT PERNYATAAN DAN PERSETUJUAN<br>
              <span class="font-bold text-[10px]">PEMBERIAN AKSES ID KEPESERTAAN KEMENTERIAN KESEHATAN (OBGYN)</span>
            </div>
            <div class="border-t border-slate-200 pt-2 space-y-1">
              <div><strong>Nama:</strong> {{ $doctor->full_name }}</div>
              <div><strong>No. STR:</strong> {{ $doctor->str_number ?: '-' }}</div>
              <div><strong>ID Kepesertaan:</strong> <span id="prevMembershipId" class="font-mono font-bold text-[#16b3ac]">{{ $defaultMembershipId ?: '(belum diisi)' }}</span></div>
              <div><strong>TTL:</strong> <span id="prevBirthInfo">-</span></div>
              <div><strong>Alamat / Instansi:</strong> <span id="prevAddress">-</span></div>
              <div><strong>Penerima Akses:</strong> {{ $recipientInfo['name'] }} ({{ $recipientInfo['title'] }})</div>
              <div><strong>Berlaku s/d:</strong> <span id="prevValidUntil">{{ $defaultValidUntil }}</span></div>
            </div>
            <div class="border-t border-slate-200 pt-2 space-y-1 text-[10.5px] text-slate-600">
              <div class="font-bold text-slate-800">Ruang Lingkup &amp; Ketentuan:</div>
              <p>1. Menggunakan ID Kepesertaan Kemenkes hanya untuk tujuan di atas.</p>
              <p>2. Pendataan/verifikasi sebatas kewenangan.</p>
              <p>3. <strong>Tidak mengubah kata sandi, mengambil alih akun, atau mencantumkan kata sandi, PIN, dan OTP di dalam surat ini.</strong></p>
              <p>a–e. Data benar, penerima menjaga kerahasiaan, berlaku sampai tanggal tertera dan dapat dicabut secara tertulis.</p>
            </div>
          </div>

          <label class="flex items-start gap-2.5 p-3 rounded-xl bg-amber-50/70 border border-amber-200/90 cursor-pointer">
            <input id="consentAgreeCheck" type="checkbox" required class="mt-0.5 w-4 h-4 rounded border-slate-300 text-[#16b3ac] focus:ring-[#16b3ac]" />
            <span class="text-[11px] font-semibold text-amber-950 leading-snug">
              Saya menyatakan data di atas benar dan menyetujui seluruh ruang lingkup serta ketentuan pemberian akses ID Kepesertaan Kemenkes.
            </span>
          </label>
        </div>

        <!-- Signature Pad di Layar -->
        <div class="p-5 rounded-3xl bg-white border border-slate-200/90 shadow-2xs space-y-3">
          <div class="flex items-center justify-between gap-2">
            <div>
              <h3 class="text-sm font-black text-slate-900">3. Tanda Tangan Dokter (Signature Pad) <span class="text-rose-500">*</span></h3>
              <p class="text-[11px] text-slate-500">Goreskan tanda tangan Anda pada kotak di bawah ini.</p>
            </div>
            <button type="button" onclick="clearSignaturePad()"
              class="px-2.5 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 text-[11px] font-bold transition inline-flex items-center gap-1 cursor-pointer">
              <span class="material-symbols-outlined text-sm">ink_eraser</span>
              <span>Hapus</span>
            </button>
          </div>

          <div class="relative rounded-2xl border-2 border-dashed border-slate-300 bg-slate-50/60 overflow-hidden">
            <canvas id="consentSignatureCanvas" class="w-full h-44 block touch-none cursor-crosshair bg-white"></canvas>
            <div id="signaturePlaceholderHint" class="pointer-events-none absolute inset-0 flex flex-col items-center justify-center text-slate-300">
              <span class="material-symbols-outlined text-3xl">gesture</span>
              <span class="text-[11px] font-bold mt-1">Tanda tangani di area ini</span>
            </div>
          </div>

          <div class="flex items-center justify-between text-[11px] text-slate-500">
            <span id="signatureStatusText" class="font-semibold text-amber-700">Belum ada tanda tangan</span>
            <span>Format PNG otomatis ke PDF</span>
          </div>

          <button type="submit" id="btnConsentStep1Submit" data-rbac="btn.portal.consent_sign"
            class="w-full py-3 px-4 rounded-xl bg-[#16b3ac] hover:bg-[#129993] text-white text-xs font-extrabold shadow-xs transition inline-flex items-center justify-center gap-2 cursor-pointer">
            <span>Setujui, Tandatangani &amp; Selanjutnya</span>
            <span class="material-symbols-outlined text-base">arrow_forward</span>
          </button>
        </div>
      </div>
    </form>
  </div>

  <!-- LANGKAH 2: INPUT PASSWORD KEMENKES (TERENKRIPSI, TIDAK DICETAK KE PDF) -->
  <div id="consentStep2Panel" class="{{ $showStep2Initial ? '' : 'hidden' }} space-y-5">
    <div class="p-5 sm:p-6 rounded-3xl bg-white border border-slate-200/90 shadow-2xs space-y-5">
      <div class="p-4 rounded-2xl bg-emerald-50 border border-emerald-200 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div class="flex items-start gap-3">
          <span class="material-symbols-outlined text-2xl text-emerald-700 shrink-0">verified</span>
          <div class="text-xs space-y-0.5">
            <div class="font-black text-emerald-950">Surat Pernyataan Telah Ditandatangani!</div>
            <div class="text-emerald-800">
              Nomor Surat: <strong id="step2LetterNumber" class="font-mono">{{ $consentSource?->letter_number ?? '-' }}</strong> &bull;
              Dokumen PDF 2 halaman dengan tanda tangan Anda sudah siap diunduh.
            </div>
          </div>
        </div>
        <button type="button" onclick="openPortalConsentPreviewModal()"
          class="px-4 py-2 rounded-xl bg-emerald-700 hover:bg-emerald-800 text-white text-xs font-extrabold shadow-xs transition inline-flex items-center gap-1.5 cursor-pointer shrink-0">
          <span class="material-symbols-outlined text-base">picture_as_pdf</span>
          <span>Pratinjau PDF Surat Pernyataan</span>
        </button>
      </div>

      <div class="p-4 rounded-2xl bg-sky-50 border border-sky-200 text-xs text-sky-900 flex items-start gap-3">
        <span class="material-symbols-outlined text-xl text-sky-700 shrink-0">lock</span>
        <div class="leading-relaxed">
          <strong>Keamanan Kata Sandi (Sesuai Ketentuan Surat Poin 3):</strong><br>
          Kata sandi akun Kemenkes / Plataran Sehat yang Anda masukkan di langkah ini <strong>tidak akan pernah dicetak ke dalam dokumen PDF surat</strong>, dan disimpan dengan enkripsi 2-arah (AES-256) khusus untuk pendampingan oleh PIC Admin POGI yang tertera di surat pernyataan.
        </div>
      </div>

      <form id="consentCredentialsForm" onsubmit="submitConsentCredentials(event)" class="max-w-xl space-y-4">
        <div>
          <label for="step2Username" class="block text-xs font-extrabold text-slate-700 mb-1">
            ID Kepesertaan Kemenkes / Username Plataran Sehat
          </label>
          <input id="step2Username" name="plataran_sehat_username" type="text" required
            value="{{ $defaultMembershipId }}"
            class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 border border-slate-200 text-xs font-bold text-slate-900 focus:bg-white focus:outline-none focus:border-[#16b3ac]" />
        </div>

        <div>
          <div class="flex items-center justify-between mb-1">
            <label for="step2Password" class="block text-xs font-extrabold text-slate-700">
              Kata Sandi Akun Kemenkes / Plataran Sehat <span class="text-rose-500">*</span>
            </label>
            @if($hasLmsPassword)
              <span class="text-[10px] font-bold text-emerald-700 bg-emerald-50 px-2 py-0.5 rounded-full border border-emerald-200">
                &#10003; Kata sandi sudah tersimpan terenkripsi
              </span>
            @endif
          </div>
          <div class="relative">
            <input id="step2Password" name="plataran_sehat_password" type="password" required minlength="4"
              placeholder="{{ $hasLmsPassword ? 'Masukkan kata sandi baru jika ingin memperbarui...' : 'Masukkan kata sandi akun Plataran Sehat / Kemenkes Anda' }}"
              class="w-full pl-3.5 pr-10 py-2.5 rounded-xl bg-slate-50 border border-slate-200 text-xs font-semibold text-slate-900 focus:bg-white focus:outline-none focus:border-[#16b3ac]"  autocomplete="new-password" />
            <button type="button" onclick="toggleStep2PasswordVisibility()"
              class="absolute right-2.5 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-700 p-1 cursor-pointer"
              title="Tampilkan / Sembunyikan kata sandi">
              <span id="step2PasswordEyeIcon" class="material-symbols-outlined text-base">visibility</span>
            </button>
          </div>
        </div>

        <div class="flex flex-wrap items-center gap-3 pt-2">
          <button type="button" onclick="goToConsentStep(1)"
            class="px-4 py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold transition inline-flex items-center gap-1.5 cursor-pointer">
            <span class="material-symbols-outlined text-sm">arrow_back</span>
            <span>Kembali ke Formulir</span>
          </button>
          <button type="submit" id="btnConsentCredentialsSubmit" data-rbac="btn.portal.consent_sign"
            class="px-5 py-2.5 rounded-xl bg-[#16b3ac] hover:bg-[#129993] text-white text-xs font-extrabold shadow-xs transition inline-flex items-center gap-1.5 cursor-pointer">
            <span class="material-symbols-outlined text-base">save</span>
            <span>Simpan Kata Sandi Terenkripsi &amp; Selesai</span>
          </button>
        </div>
      </form>
    </div>
  </div>
</div>
@endsection

@section('modals')
  <!-- Modal Pratinjau PDF Surat Pernyataan (Portal Dokter) -->
  <div id="portalConsentPdfPreviewModal"
    class="pogi-modal-overlay fixed inset-0 z-[9999] bg-slate-900/60 backdrop-blur-xs hidden flex items-center justify-center p-0 sm:p-4" role="dialog" aria-modal="true">
    <div class="bg-white rounded-none sm:rounded-2xl shadow-xl border-0 sm:border border-slate-200 w-full max-w-4xl h-full sm:h-auto sm:max-h-[92vh] overflow-hidden flex flex-col">
      <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between gap-3 bg-slate-50/70 shrink-0">
        <div class="flex items-center gap-2.5">
          <span class="material-symbols-outlined text-[#0d9488]">picture_as_pdf</span>
          <div>
            <h3 class="text-sm font-black text-slate-900">Pratinjau Surat Pernyataan Akses Kemenkes</h3>
            <p id="portalConsentPreviewMeta" class="text-[11px] text-slate-500">Surat pernyataan resmi yang telah Anda tandatangani.</p>
          </div>
        </div>
        <button type="button" onclick="closePortalConsentPreviewModal()"
          class="p-1.5 rounded-lg hover:bg-slate-200/70 text-slate-500 transition cursor-pointer" aria-label="Tutup">
          <span class="material-symbols-outlined text-lg">close</span>
        </button>
      </div>
      <div class="p-4 sm:p-5 overflow-y-auto flex-1">
        <div class="rounded-xl border border-slate-200 bg-slate-100 overflow-hidden">
          <iframe id="portalConsentPdfFrame" class="w-full h-[58vh] sm:h-[64vh] bg-slate-100" title="Pratinjau PDF Surat Pernyataan"></iframe>
        </div>
      </div>
      <div class="px-5 py-3.5 border-t border-slate-100 bg-slate-50/70 flex items-center justify-between gap-2 shrink-0">
        <button type="button" onclick="downloadActiveConsentPdf()"
          class="px-3.5 py-2 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-xs font-extrabold transition inline-flex items-center gap-1.5 cursor-pointer">
          <span class="material-symbols-outlined text-sm">download</span>
          <span>Unduh PDF</span>
        </button>
        <button type="button" onclick="closePortalConsentPreviewModal()"
          class="px-4 py-2 rounded-xl bg-white hover:bg-slate-100 text-slate-700 border border-slate-200 text-xs font-bold transition cursor-pointer">
          Tutup
        </button>
      </div>
    </div>
  </div>
@endsection

@section('scripts')
<script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
<script>
  if (!window.jspdf) {
    document.write('<script src="/js/vendor/jspdf.umd.min.js"><\/script>');
  }
</script>
<script src="{{ asset('js/kemenkes_consent_pdf.js') }}"></script>
<script>
  const CSRF_TOKEN = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
  let LIVE_ACTIVE_CONSENT = @json($activeConsent ?? null);

  // Signature Pad state
  let sigCanvas = null;
  let sigCtx = null;
  let sigDrawing = false;
  let sigHasInk = false;

  function initSignaturePad() {
    sigCanvas = document.getElementById('consentSignatureCanvas');
    if (!sigCanvas) return;

    const resizeCanvas = () => {
      const ratio = Math.max(window.devicePixelRatio || 1, 1);
      const rect = sigCanvas.getBoundingClientRect();
      if (rect.width === 0) return;
      const existingData = sigHasInk ? sigCanvas.toDataURL('image/png') : null;
      sigCanvas.width = Math.floor(rect.width * ratio);
      sigCanvas.height = Math.floor(rect.height * ratio);
      sigCtx = sigCanvas.getContext('2d');
      sigCtx.scale(ratio, ratio);
      sigCtx.lineWidth = 2.2;
      sigCtx.lineCap = 'round';
      sigCtx.lineJoin = 'round';
      sigCtx.strokeStyle = '#0f172a';
      if (existingData) {
        const img = new Image();
        img.onload = () => sigCtx.drawImage(img, 0, 0, rect.width, rect.height);
        img.src = existingData;
      }
    };

    resizeCanvas();
    window.addEventListener('resize', resizeCanvas);

    const getPos = (e) => {
      const rect = sigCanvas.getBoundingClientRect();
      return { x: e.clientX - rect.left, y: e.clientY - rect.top };
    };

    const startDraw = (e) => {
      if (!sigCtx) resizeCanvas();
      sigDrawing = true;
      const p = getPos(e);
      sigCtx.beginPath();
      sigCtx.moveTo(p.x, p.y);
      if (sigCanvas.setPointerCapture && e.pointerId !== undefined) {
        try { sigCanvas.setPointerCapture(e.pointerId); } catch (err) {}
      }
    };

    const moveDraw = (e) => {
      if (!sigDrawing || !sigCtx) return;
      const p = getPos(e);
      sigCtx.lineTo(p.x, p.y);
      sigCtx.stroke();
      if (!sigHasInk) {
        sigHasInk = true;
        const hint = document.getElementById('signaturePlaceholderHint');
        const stat = document.getElementById('signatureStatusText');
        if (hint) hint.classList.add('hidden');
        if (stat) {
          stat.innerText = '✓ Tanda tangan terisi';
          stat.className = 'font-bold text-emerald-700';
        }
      }
    };

    const endDraw = () => {
      if (!sigDrawing) return;
      sigDrawing = false;
      if (sigCtx) sigCtx.closePath();
    };

    sigCanvas.addEventListener('pointerdown', startDraw);
    sigCanvas.addEventListener('pointermove', moveDraw);
    sigCanvas.addEventListener('pointerup', endDraw);
    sigCanvas.addEventListener('pointercancel', endDraw);
  }

  function clearSignaturePad() {
    if (!sigCanvas || !sigCtx) return;
    const rect = sigCanvas.getBoundingClientRect();
    sigCtx.clearRect(0, 0, rect.width || sigCanvas.width, rect.height || sigCanvas.height);
    sigHasInk = false;
    const hint = document.getElementById('signaturePlaceholderHint');
    const stat = document.getElementById('signatureStatusText');
    if (hint) hint.classList.remove('hidden');
    if (stat) {
      stat.innerText = 'Belum ada tanda tangan';
      stat.className = 'font-semibold text-amber-700';
    }
  }

  function refreshLetterPreview() {
    const mId = document.getElementById('consentMembershipId')?.value?.trim() || '(belum diisi)';
    const bp = document.getElementById('consentBirthPlace')?.value?.trim() || '';
    const bd = document.getElementById('consentBirthDate')?.value || '';
    const addr = document.getElementById('consentAddress')?.value?.trim() || '-';
    const vu = document.getElementById('consentValidUntil')?.value || '-';

    const mEl = document.getElementById('prevMembershipId');
    const bEl = document.getElementById('prevBirthInfo');
    const aEl = document.getElementById('prevAddress');
    const vEl = document.getElementById('prevValidUntil');
    if (mEl) mEl.innerText = mId;
    if (bEl) bEl.innerText = [bp, bd].filter(Boolean).join(', ') || '-';
    if (aEl) aEl.innerText = addr;
    if (vEl) vEl.innerText = vu;
  }

  function goToConsentStep(stepNum) {
    if (stepNum === 2 && !LIVE_ACTIVE_CONSENT) {
      if (typeof showToast === 'function') {
        showToast('Silakan lengkapi formulir dan tanda tangani Surat Pernyataan pada Langkah 1 terlebih dahulu.', 'warning');
      }
      return;
    }

    const p1 = document.getElementById('consentStep1Panel');
    const p2 = document.getElementById('consentStep2Panel');
    const t1 = document.getElementById('stepTab1');
    const t2 = document.getElementById('stepTab2');

    if (stepNum === 2) {
      if (p1) p1.classList.add('hidden');
      if (p2) p2.classList.remove('hidden');
      if (t1) t1.className = 'p-3 rounded-xl border text-left transition flex items-center gap-3 cursor-pointer bg-slate-50 border-slate-200';
      if (t2) t2.className = 'p-3 rounded-xl border text-left transition flex items-center gap-3 cursor-pointer bg-teal-50/70 border-[#16b3ac] ring-2 ring-[#16b3ac]/15';
      const u2 = document.getElementById('step2Username');
      if (u2 && LIVE_ACTIVE_CONSENT?.kemenkes_membership_id) {
        u2.value = LIVE_ACTIVE_CONSENT.kemenkes_membership_id;
      }
    } else {
      if (p2) p2.classList.add('hidden');
      if (p1) p1.classList.remove('hidden');
      if (t2) t2.className = 'p-3 rounded-xl border text-left transition flex items-center gap-3 cursor-pointer bg-slate-50 border-slate-200';
      if (t1) t1.className = 'p-3 rounded-xl border text-left transition flex items-center gap-3 cursor-pointer bg-teal-50/70 border-[#16b3ac] ring-2 ring-[#16b3ac]/15';
    }
  }

  async function submitConsentStep1(e) {
    e.preventDefault();
    if (!sigHasInk || !sigCanvas) {
      if (typeof showToast === 'function') showToast('Mohon bubuhkan tanda tangan Anda pada kotak Signature Pad.', 'warning');
      return;
    }

    const btn = document.getElementById('btnConsentStep1Submit');
    const origHtml = btn ? btn.innerHTML : '';
    if (btn) {
      btn.disabled = true;
      btn.innerHTML = '<span>Menyimpan Persetujuan...</span>';
    }

    const payload = {
      kemenkes_membership_id: document.getElementById('consentMembershipId')?.value?.trim() || '',
      birth_place: document.getElementById('consentBirthPlace')?.value?.trim() || '',
      birth_date: document.getElementById('consentBirthDate')?.value || '',
      address: document.getElementById('consentAddress')?.value?.trim() || '',
      purpose: document.getElementById('consentPurpose')?.value?.trim() || '',
      valid_until: document.getElementById('consentValidUntil')?.value || '',
      signed_location: document.getElementById('consentLocation')?.value?.trim() || 'Jakarta',
      signature_data_url: sigCanvas.toDataURL('image/png'),
    };

    try {
      const res = await fetch('{{ route("doctor.portal.consent.sign") }}', {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'Accept': 'application/json',
          'X-CSRF-TOKEN': CSRF_TOKEN,
        },
        body: JSON.stringify(payload),
      });
      const data = await res.json();
      if (!res.ok || !data.success) {
        if (typeof showToast === 'function') showToast(data.message || 'Gagal menyimpan persetujuan.', 'warning');
        return;
      }

      LIVE_ACTIVE_CONSENT = data.consent;
      const badge = document.getElementById('consentHeaderBadge');
      if (badge) {
        badge.className = 'px-2.5 py-0.5 rounded-full text-[11px] font-extrabold bg-emerald-50 text-emerald-700 border border-emerald-200';
        badge.innerHTML = `&#10003; Aktif (No. ${data.consent.letter_number})`;
      }
      const b1 = document.getElementById('stepBadge1');
      if (b1) {
        b1.className = 'w-7 h-7 rounded-full text-xs font-black flex items-center justify-center shrink-0 bg-emerald-600 text-white';
        b1.innerText = '✓';
      }
      const noEl = document.getElementById('step2LetterNumber');
      if (noEl) noEl.innerText = data.consent.letter_number || '-';

      if (typeof showToast === 'function') showToast(data.message || 'Persetujuan tersimpan! Lanjutkan mengisi kata sandi Kemenkes.', 'success');
      goToConsentStep(2);
    } catch (err) {
      if (typeof showToast === 'function') showToast('Terjadi kesalahan jaringan saat menyimpan persetujuan.', 'warning');
    } finally {
      if (btn) {
        btn.disabled = false;
        btn.innerHTML = origHtml;
      }
    }
  }

  async function submitConsentCredentials(e) {
    e.preventDefault();
    const btn = document.getElementById('btnConsentCredentialsSubmit');
    const origHtml = btn ? btn.innerHTML : '';
    if (btn) {
      btn.disabled = true;
      btn.innerHTML = '<span>Menyimpan Terenkripsi...</span>';
    }

    const payload = {
      plataran_sehat_username: document.getElementById('step2Username')?.value?.trim() || '',
      plataran_sehat_password: document.getElementById('step2Password')?.value || '',
    };

    try {
      const res = await fetch('{{ route("doctor.portal.consent.credentials") }}', {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'Accept': 'application/json',
          'X-CSRF-TOKEN': CSRF_TOKEN,
        },
        body: JSON.stringify(payload),
      });
      const data = await res.json();
      if (!res.ok || !data.success) {
        if (typeof showToast === 'function') showToast(data.message || 'Gagal menyimpan kata sandi.', 'warning');
        return;
      }

      const b2 = document.getElementById('stepBadge2');
      if (b2) {
        b2.className = 'w-7 h-7 rounded-full text-xs font-black flex items-center justify-center shrink-0 bg-emerald-600 text-white';
        b2.innerText = '✓';
      }
      if (typeof showToast === 'function') showToast(data.message || 'Kata sandi terenkripsi tersimpan!', 'success');
      setTimeout(() => { window.location.href = '{{ route("doctor.portal.consent") }}'; }, 900);
    } catch (err) {
      if (typeof showToast === 'function') showToast('Gagal menghubungi server.', 'warning');
    } finally {
      if (btn) {
        btn.disabled = false;
        btn.innerHTML = origHtml;
      }
    }
  }

  async function revokeConsentRequest() {
    const ok = await window.pogiConfirm({
      title: 'Cabut Persetujuan Akses Kemenkes?',
      message: 'Persetujuan akses ID Kemenkes akan dicabut dan kata sandi tersimpan akan dihapus permanen dari sistem.',
      confirmText: 'Cabut Persetujuan',
      cancelText: 'Batal',
      danger: true,
    });
    if (!ok) {
      return;
    }
    try {
      const res = await fetch('{{ route("doctor.portal.consent.revoke") }}', {
        method: 'POST',
        headers: {
          'Accept': 'application/json',
          'X-CSRF-TOKEN': CSRF_TOKEN,
        },
      });
      const data = await res.json();
      if (res.ok && data.success) {
        if (typeof showToast === 'function') showToast(data.message, 'success');
        setTimeout(() => window.location.reload(), 700);
      } else {
        if (typeof showToast === 'function') showToast(data.message || 'Gagal mencabut persetujuan.', 'warning');
      }
    } catch (err) {
      if (typeof showToast === 'function') showToast('Gagal menghubungi server.', 'warning');
    }
  }

  function openPortalConsentPreviewModal() {
    if (!LIVE_ACTIVE_CONSENT || !LIVE_ACTIVE_CONSENT.signature_data_url) {
      if (typeof showToast === 'function') showToast('Belum ada surat pernyataan yang ditandatangani.', 'warning');
      return;
    }
    if (!window.PogiConsentPdf || typeof window.PogiConsentPdf.getBlobUrl !== 'function') {
      if (typeof showToast === 'function') showToast('Modul pratinjau PDF belum siap.', 'error');
      return;
    }
    const blobUrl = window.PogiConsentPdf.getBlobUrl(LIVE_ACTIVE_CONSENT);
    const frame = document.getElementById('portalConsentPdfFrame');
    if (frame && blobUrl) {
      frame.src = blobUrl + '#toolbar=1&navpanes=0';
    }
    const meta = document.getElementById('portalConsentPreviewMeta');
    if (meta) {
      meta.textContent = `No. ${LIVE_ACTIVE_CONSENT.letter_number || '-'} • ID Kepesertaan: ${LIVE_ACTIVE_CONSENT.kemenkes_membership_id || '-'}`;
    }
    const modal = document.getElementById('portalConsentPdfPreviewModal');
    if (modal) modal.classList.remove('hidden');
  }

  function closePortalConsentPreviewModal() {
    const modal = document.getElementById('portalConsentPdfPreviewModal');
    if (modal) modal.classList.add('hidden');
    const frame = document.getElementById('portalConsentPdfFrame');
    if (frame) frame.src = 'about:blank';
  }

  function downloadActiveConsentPdf() {
    if (!LIVE_ACTIVE_CONSENT) {
      if (typeof showToast === 'function') showToast('Belum ada surat pernyataan yang ditandatangani.', 'warning');
      return;
    }
    if (window.PogiConsentPdf) {
      window.PogiConsentPdf.download(LIVE_ACTIVE_CONSENT);
    }
  }

  function toggleStep2PasswordVisibility() {
    const input = document.getElementById('step2Password');
    const icon = document.getElementById('step2PasswordEyeIcon');
    if (!input) return;
    if (input.type === 'password') {
      input.type = 'text';
      if (icon) icon.innerText = 'visibility_off';
    } else {
      input.type = 'password';
      if (icon) icon.innerText = 'visibility';
    }
  }

  document.addEventListener('DOMContentLoaded', () => {
    initSignaturePad();
    refreshLetterPreview();
  });
</script>
@endsection
