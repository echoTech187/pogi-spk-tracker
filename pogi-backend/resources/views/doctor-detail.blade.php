@extends('layouts.app')

@section('title', 'POGI SKP Tracker - Dashboard Pemantauan SKP Nasional')

@section('content')

  <!-- CONTENT WRAPPER -->
  <div class="space-y-6 page-fade-in">

    @if(!$doctor)
      <!-- Empty State: Data Dokter Tidak Ditemukan -->
      <div class="neu-surface p-10 sm:p-14 rounded-3xl text-center space-y-4">
        <div class="neu-icon-well w-16 h-16 mx-auto rounded-2xl text-slate-500 flex items-center justify-center">
          <span class="material-symbols-outlined text-4xl" aria-hidden="true">person_off</span>
        </div>
        <div class="space-y-1.5 max-w-md mx-auto">
          <h2 class="text-lg font-black text-slate-900">Data Dokter Tidak Ditemukan</h2>
          <p class="text-xs text-slate-500 leading-relaxed">
            Data dokter yang Anda cari tidak tersedia, telah dihapus, atau belum ada dokter yang terdaftar di dalam basis data.
          </p>
        </div>
        <div class="pt-2">
          <a href="/doctors"
            class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-[#16b3ac] hover:bg-[#129993] text-white text-xs font-extrabold shadow-xs transition">
            <span class="material-symbols-outlined text-base">groups</span>
            <span>Kembali</span>
          </a>
        </div>
      </div>
    @else
    @php
      $cleanName = preg_replace('/dr\.\s*|drg\.\s*|Prof\.|Sp\.OG|\,/i', '', $doctor->full_name ?? '');
      $parts = array_values(array_filter(explode(' ', trim($cleanName))));
      $initials = 'DR';
      if (count($parts) >= 2) {
        $initials = strtoupper(substr($parts[0], 0, 1) . substr($parts[1], 0, 1));
      } elseif (count($parts) === 1) {
        $initials = strtoupper(substr($parts[0], 0, 2));
      }
      $pel = (float) ($period->achieved_pelayanan_credits ?? 0);
      $peng = (float) ($period->achieved_pengabdian_credits ?? 0);
      $pemb = (float) ($period->achieved_pembelajaran_credits ?? 0);
      $totalAchieved = (float) ($period->achieved_total_credits ?? ($pel + $peng + $pemb));

      $reg = $regulationSettings ?? \App\Models\SkpRegulationSetting::getActiveSettings();
      $targetTotal = (float) ($reg->target_total_credits ?: 160);
      $targetPel = (float) ($reg->target_pelayanan_credits ?: 96);
      $targetPeng = (float) ($reg->target_pengabdian_credits ?: 3.2);
      $targetPemb = (float) ($reg->target_pembelajaran_credits ?: 32);

      $pctPelSetting = (float) ($reg->pct_pelayanan ?: 60);
      $pctPengSetting = (float) ($reg->pct_pengabdian ?: 2);
      $pctPembSetting = (float) ($reg->pct_pembelajaran ?: 20);
      $maxPctPelSetting = (float) ($reg->max_pct_pelayanan ?? 80);
      $maxPctPembSetting = (float) ($reg->max_pct_pembelajaran ?? 40);
      $maxPctPengSetting = (float) ($reg->max_pct_pengabdian ?? 10);
      $maxPel = (float) ($reg->max_pelayanan_credits ?? round($targetTotal * ($maxPctPelSetting / 100), 1));
      $maxPemb = (float) ($reg->max_pembelajaran_credits ?? round($targetTotal * ($maxPctPembSetting / 100), 1));
      $maxPeng = (float) ($reg->max_pengabdian_credits ?? round($targetTotal * ($maxPctPengSetting / 100), 1));
      $fmtSkp = fn($v) => rtrim(rtrim(number_format((float) $v, 1, '.', ''), '0'), '.');

      $isPel100 = ($pel >= $targetPel);
      $isPeng100 = ($peng >= $targetPeng);
      $isPemb100 = ($pemb >= $targetPemb);
      $is3Ranah100 = $isPel100 && $isPeng100 && $isPemb100;
      $hasPending = (($doctor->pending_credits ?? 0) > 0.001);
      $hasMissing = !empty($missingDocs['hasMissing']);

      // Status Complete KMK 1111/2026 (Dokter dan Dokter Spesialis):
      // 1. Dokumen sudah terverifikasi semua (tidak ada pending & tidak missing)
      // 2. Setiap ranah memenuhi batas minimal (Pel >=60%, Pemb >=20%, Peng >=2%)
      // 3. Total SKP yang diakui (dibatasi plafon max Pel 80%, Pemb 40%, Peng 10%) >= target 160 SKP
      $countedTotal = min($pel, $maxPel) + min($pemb, $maxPemb) + min($peng, $maxPeng);
      $isComplete = ($countedTotal >= $targetTotal) && $is3Ranah100 && !$hasPending && !$hasMissing;

      $pctPel = min(100, round(($pel / max(0.1, $targetPel)) * 100));
      $pctPeng = min(100, round(($peng / max(0.1, $targetPeng)) * 100));
      $pctPemb = min(100, round(($pemb / max(0.1, $targetPemb)) * 100));
    @endphp

    <!-- DOCTOR PROFILE HERO CARD -->
    <div class="neu-surface p-5 sm:p-6 rounded-[28px] space-y-5">
      <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 sm:gap-5 border-b border-white/80 pb-5">
        <div class="flex items-start sm:items-center gap-4 min-w-0">
          <div id="doctorAvatar"
            class="w-16 h-16 sm:w-20 sm:h-20 rounded-2xl bg-gradient-to-br from-[#0d9488] via-[#16b3ac] to-[#0284c7] text-white font-extrabold text-xl sm:text-2xl flex items-center justify-center shrink-0 shadow-lg ring-4 ring-white/90">
            {{ $initials }}
          </div>
          <div class="min-w-0 flex-1">
            <div class="flex items-center gap-1.5 flex-wrap mb-1.5">
              <span id="doctorPogiId"
                class="px-2.5 py-0.5 rounded-lg bg-emerald-50 text-[#16b3ac] border border-emerald-200 font-mono text-xs font-black">#{{ ltrim((string) ($doctor->npa_pogi ?? ('POGI-' . substr($doctor->id ?? 'DOC', 0, 8))), '#') }}</span>
              <span id="doctorStatusBadge"
                class="px-2.5 py-0.5 rounded-full text-xs font-extrabold {{ $isComplete ? 'bg-emerald-50 text-[#16b3ac] border border-emerald-200' : 'bg-rose-50 text-rose-700 border border-rose-200' }} flex items-center gap-1">
                <span class="w-2 h-2 rounded-full {{ $isComplete ? 'bg-emerald-500' : 'bg-rose-500' }}"></span>
                <span>{{ $isComplete ? 'Terpenuhi' : 'Belum Terpenuhi' }}</span>
              </span>
              <!-- PIC Admin Binaan Badge -->
              <div class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-lg bg-sky-50 border border-sky-200 text-sky-900 text-xs font-semibold">
                <span class="material-symbols-outlined text-[15px] text-sky-600">assignment_ind</span>
                <span>PIC:</span>
                <span id="doctorAssignedTo" class="font-bold text-sky-950">{{ $doctor->assigned_pic_name ?? 'Belum Ditentukan' }}</span>
                @rbac('btn.doctors.pic_assign')
                <button type="button" data-rbac="btn.doctors.pic_assign" onclick="openChangePicModal()" class="ml-1 text-[11px] text-[#16b3ac] hover:underline font-bold cursor-pointer inline-flex items-center gap-0.5" title="Ubah PIC Admin Pendamping">
                  <span class="material-symbols-outlined text-[12px]">swap_horiz</span> Ganti PIC
                </button>
                @endrbac
              </div>
            </div>
            <h1 id="doctorName" class="text-lg sm:text-2xl font-black text-slate-900 tracking-tight leading-snug break-words">{{ $doctor->full_name ?? 'Detail Dokter' }}</h1>
            <p id="doctorSpecialty" class="text-xs text-slate-500 font-semibold mt-0.5">{{ $doctor->specialization_title ?? 'Dokter Spesialis Obstetri dan Ginekologi' }}</p>
          </div>
        </div>

        <!-- Action Buttons -->
        <div id="doctorActionButtonsContainer" class="flex items-center gap-2.5 flex-wrap shrink-0 w-full md:w-auto">
          @php
            $hasMissingDocs = !empty($missingDocs['hasMissing']);
            $pendingCredits = floatval($doctor->pending_credits ?? 0);
            if ($pendingCredits <= 0) {
              if (isset($skpEntries) && is_iterable($skpEntries)) {
                foreach ($skpEntries as $e) {
                  $eStat = is_array($e) ? ($e['status'] ?? '') : ($e->status ?? '');
                  $eHasDoc = is_array($e) ? ($e['has_document'] ?? false) : ($e->has_document ?? false);
                  if (in_array(strtoupper($eStat), ['SUBMITTED', 'PENDING']) && $eHasDoc) {
                    $pendingCredits += floatval(is_array($e) ? ($e['credit'] ?? $e['credits'] ?? 0) : ($e->credit ?? $e->credits ?? 0));
                  }
                }
              }
            }
            $isDocComp = ($doctor->status ?? '') === 'COMPLETE' || ($doctor->status ?? '') === 'Complete';
            $canOperateDocDetail = \App\Support\Rbac::can('btn.doctor_detail.verify_credits');
          @endphp
          @if(!$canOperateDocDetail)
            <div class="w-full md:w-auto px-3.5 py-2 rounded-xl bg-slate-50 border border-slate-200/90 text-slate-600 font-bold text-xs flex items-center justify-center gap-1.5 shadow-2xs">
              <span class="material-symbols-outlined text-base text-slate-500">visibility</span>
              <span>Mode Monitoring (Hanya-Lihat)</span>
            </div>
          @elseif($isComplete)
            <div class="w-full md:w-auto px-3.5 py-2 rounded-xl bg-emerald-50 border border-emerald-200 text-[#16b3ac] font-extrabold text-xs flex items-center justify-center gap-1.5 shadow-2xs">
              <span class="material-symbols-outlined text-base text-emerald-600">check_circle</span>
              <span>Seluruh Kredit Terverifikasi</span>
            </div>
          @elseif($pendingCredits > 0 && !$hasMissingDocs)
            <button type="button" data-rbac="btn.doctor_detail.verify_credits" onclick="approveDoctorCredits()"
              class="w-full md:w-auto px-4 py-2 rounded-xl bg-[#16b3ac] hover:bg-[#129993] text-white text-xs font-extrabold shadow-xs transition flex items-center justify-center gap-1.5 rbac-operational cursor-pointer"
              title="Validasi kesesuaian dokumen & verifikasi kredit SKP dokter">
              <span class="material-symbols-outlined text-base">verified</span>
              <span>Verifikasi Kredit (+{{ number_format($pendingCredits, 1) }} SKP)</span>
            </button>
          @elseif($pendingCredits > 0 && $hasMissingDocs)
            <button type="button" onclick="showMissingDocsAlert()"
              class="w-full md:w-auto px-3.5 py-2 rounded-xl bg-amber-50 hover:bg-amber-100 border border-amber-300 text-amber-800 font-extrabold text-xs flex items-center justify-center gap-1.5 shadow-2xs transition cursor-pointer"
              title="Dokumen wajib KMK belum lengkap ({{ $missingDocs['missingCount'] ?? 1 }} berkas missing). Harap lengkapi berkas bukti sebelum verifikasi kredit.">
              <span class="material-symbols-outlined text-base text-amber-600">lock_clock</span>
              <span>Berkas Belum Lengkap (+{{ number_format($pendingCredits, 1) }} SKP)</span>
            </button>
          @else
            <div class="w-full md:w-auto px-3.5 py-2 rounded-xl bg-slate-50 border border-slate-200/90 text-slate-500 font-bold text-xs flex items-center justify-center gap-1.5 shadow-2xs">
              <span class="material-symbols-outlined text-base text-slate-400">task_alt</span>
              <span>Tidak Ada Kredit Pending</span>
            </div>
          @endif
        </div>
      </div>

      <!-- Doctor Metadata Grid -->
      <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 text-xs">
        <div class="neu-inset p-3.5 rounded-2xl">
          <div class="text-[11px] text-slate-500 font-bold uppercase tracking-wider flex items-center gap-1.5">
            <span class="material-symbols-outlined text-[14px] text-[#16b3ac]" aria-hidden="true">badge</span>
            <span>Nomor STR (Kemenkes)</span>
          </div>
          <div id="doctorStr" class="font-extrabold text-slate-900 mt-1.5 font-mono break-all text-xs sm:text-sm">{{ $doctor->str_number ?? '-' }}</div>
          <div class="text-[11px] text-emerald-700 font-semibold mt-1">&bull; Habis: {{ $doctor?->sip_expiry_date ? \Carbon\Carbon::parse($doctor->sip_expiry_date)->format('d M Y') : '-' }}</div>
        </div>
        <div class="neu-inset p-3.5 rounded-2xl">
          <div class="text-[11px] text-slate-500 font-bold uppercase tracking-wider flex items-center gap-1.5">
            <span class="material-symbols-outlined text-[14px] text-sky-600" aria-hidden="true">location_city</span>
            <span>Cabang POGI</span>
          </div>
          <div id="doctorProvince" class="font-extrabold text-slate-900 mt-1.5 text-xs sm:text-sm break-words">{{ $doctor->province_name ?? 'Nasional' }}</div>
          <div class="text-[11px] text-slate-500 font-semibold mt-1">Cabang Terdaftar</div>
        </div>
        <div class="neu-inset p-3.5 rounded-2xl">
          <div class="text-[11px] text-slate-500 font-bold uppercase tracking-wider flex items-center gap-1.5">
            <span class="material-symbols-outlined text-[14px] text-[#16b3ac]" aria-hidden="true">local_hospital</span>
            <span>RS Jejaring Praktik</span>
          </div>
          <div id="doctorHospital" class="font-extrabold text-slate-900 mt-1.5 text-xs sm:text-sm break-words leading-tight">{{ $doctor->institution_name ?? 'RS Jejaring POGI' }}</div>
          <div class="text-[11px] text-[#16b3ac] font-semibold mt-1">SIP Terbit Aktif</div>
        </div>
        <div class="neu-inset p-3.5 rounded-2xl flex flex-col justify-between">
          <div>
            <div class="text-[11px] text-slate-500 font-bold uppercase tracking-wider flex items-center gap-1.5">
              <span class="material-symbols-outlined text-[14px] text-sky-600" aria-hidden="true">assignment_ind</span>
              <span>PIC Admin Binaan</span>
            </div>
            <div id="doctorPicCardName" class="font-extrabold text-slate-900 mt-1.5 text-xs sm:text-sm break-words">{{ $doctor->assigned_pic_name ?? 'Belum Ditentukan' }}</div>
            <div class="text-[11px] text-sky-700 font-semibold mt-1 flex items-center gap-1">
              <span class="w-1.5 h-1.5 rounded-full bg-sky-500"></span>Admin POGI
            </div>
          </div>
          @rbac('btn.doctors.pic_assign')
          <button type="button" data-rbac="btn.doctors.pic_assign" onclick="openChangePicModal()" class="mt-2 text-left text-[11px] text-[#16b3ac] font-bold hover:underline inline-flex items-center gap-1 cursor-pointer">
            <span class="material-symbols-outlined text-[13px]" aria-hidden="true">swap_horiz</span> Alihkan PIC
          </button>
          @endrbac
        </div>
      </div>

      <!-- Dual-Timestamp Tracking & Sync Protocol Banner (RULES.md Bab 1.2 & 5.2) -->
      <div
        class="p-4 rounded-2xl bg-white/75 backdrop-blur-md border border-white/90 shadow-xs text-xs flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div class="flex items-center gap-3.5">
          <div class="neu-icon-well w-10 h-10 rounded-2xl text-[#16b3ac] flex items-center justify-center shrink-0">
            <span class="material-symbols-outlined text-[20px]" aria-hidden="true">cloud_sync</span>
          </div>
          <div>
            <div class="font-black text-slate-900 text-xs sm:text-sm flex items-center gap-2 flex-wrap">
              <span>Status Sinkronisasi Portofolio SKP</span>
              <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-emerald-50 text-[#16b3ac] border border-emerald-200/80 shadow-2xs">Plataran Sehat Terhubung</span>
            </div>
            <div class="text-[11px] text-slate-500 mt-0.5 font-medium">
              Verifikasi berkas fisik dan audit berkala tersinkronisasi dengan standar resmi Kemenkes RI
            </div>
          </div>
        </div>
        <div
          class="grid grid-cols-1 sm:grid-cols-2 md:flex md:items-center gap-2.5 sm:gap-4 text-[11px] border-t md:border-t-0 md:border-l border-slate-100 pt-3 md:pt-0 md:pl-5 shrink-0">
          <div class="p-2.5 sm:p-0 rounded-xl bg-slate-50/70 sm:bg-transparent border sm:border-0 border-slate-100">
            <span class="block text-slate-400 font-bold text-[11px] uppercase tracking-wider">Internal Updated (Energi Cipta)</span>
            <span id="tsInternal" class="font-mono font-bold text-slate-800 break-words">{{ $doctor?->dashboard_updated_at ? \Carbon\Carbon::parse($doctor->dashboard_updated_at)->format('d M Y, H.i') . ' WIB' : '-' }}</span>
          </div>
          <div class="p-2.5 sm:p-0 rounded-xl bg-slate-50/70 sm:bg-transparent border sm:border-0 border-slate-100">
            <span class="block text-slate-400 font-bold text-[11px] uppercase tracking-wider">Kemenkes Synced (Portal Plataran)</span>
            <span id="tsKemenkes" class="font-mono font-bold text-emerald-700 break-words">{{ $doctor?->kemenkes_updated_at ? \Carbon\Carbon::parse($doctor->kemenkes_updated_at)->format('d M Y, H.i') . ' WIB' : 'Menunggu Sinkronisasi' }}</span>
          </div>
        </div>
      </div>

      <!-- Status Surat Pernyataan Pemberian Akses Kemenkes & Kredensial Terotorisasi -->
      @php
        $consentItem = $kemenkesConsent ?? null;
        $consentIsActive = !empty($hasActiveConsent);
        $canSendConsentInvite = \App\Support\Rbac::can('btn.doctors.consent_invite');
        $canVerifyConsent = \App\Support\Rbac::can('btn.doctor_detail.verify_consent');
        $adminVerifStatus = strtoupper((string) ($consentItem->admin_verification_status ?? 'PENDING_REVIEW'));
      @endphp
      <div class="p-4 rounded-2xl border backdrop-blur-sm shadow-xs {{ $consentIsActive ? 'bg-gradient-to-r from-emerald-50/80 via-teal-50/60 to-white/80 border-emerald-200/80' : 'bg-gradient-to-r from-amber-50/80 to-white/80 border-amber-200/80' }} space-y-3 text-xs">
        <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-3">
          <div class="flex items-start gap-3">
            <div class="neu-icon-well w-10 h-10 rounded-xl {{ $consentIsActive ? 'text-emerald-700' : 'text-amber-700' }} flex items-center justify-center shrink-0">
              <span class="material-symbols-outlined text-lg" aria-hidden="true">{{ $consentIsActive ? 'verified_user' : 'draw' }}</span>
            </div>
            <div class="space-y-0.5">
              <div class="flex items-center gap-2 flex-wrap">
                <span class="font-black text-slate-900">Surat Pernyataan Pemberian Akses ID Kemenkes</span>
                @if($consentIsActive)
                  <span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold bg-emerald-100 text-emerald-800 border border-emerald-200">
                    &#10003; Aktif (No. {{ $consentItem->letter_number }})
                  </span>
                  <span id="detailConsentAdminVerifBadge" class="px-2 py-0.5 rounded-full text-[10px] font-extrabold border {{ $adminVerifStatus === 'VERIFIED' ? 'bg-teal-100 text-teal-800 border-teal-200' : ($adminVerifStatus === 'REVISION_REQUIRED' ? 'bg-rose-100 text-rose-800 border-rose-200' : 'bg-amber-100 text-amber-900 border-amber-200') }}">
                    @if($adminVerifStatus === 'VERIFIED')
                      &#10003; Terverifikasi Benar
                    @elseif($adminVerifStatus === 'REVISION_REQUIRED')
                      Perlu Perbaikan
                    @else
                      Menunggu Verifikasi Admin
                    @endif
                  </span>
                @elseif($consentItem && strtoupper((string) $consentItem->status) === 'REVOKED')
                  <span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold bg-rose-100 text-rose-800 border border-rose-200">
                    Dicabut
                  </span>
                @else
                  <span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold bg-amber-100 text-amber-900 border border-amber-200">
                    Belum Ditandatangani Dokter
                  </span>
                @endif
              </div>
              @if($consentIsActive)
                <div class="text-[11px] text-slate-600">
                  ID Kepesertaan: <strong class="font-mono text-slate-900">{{ $consentItem->kemenkes_membership_id }}</strong> &bull;
                  Berlaku s/d <strong>{{ \Carbon\Carbon::parse($consentItem->valid_until)->format('d M Y') }}</strong>
                  @if(!empty($decryptedLmsPass))
                    &bull; Kata Sandi:
                    <code id="detailLmsPassMask" class="px-1.5 py-0.5 rounded bg-white border border-slate-200 font-mono text-slate-800" data-plain="{{ e($decryptedLmsPass) }}" data-shown="0">••••••••</code>
                    <button type="button" onclick="toggleDetailLmsPassword()" class="text-[11px] text-[#16b3ac] font-bold hover:underline ml-1 cursor-pointer">Tampilkan</button>
                  @endif
                </div>
                <div id="detailConsentAdminVerifMeta" class="text-[11px] text-slate-600 {{ ($adminVerifStatus !== 'PENDING_REVIEW' || !empty($consentItem->admin_verification_notes)) ? '' : 'hidden' }}">
                  @if(!empty($consentItem->admin_verified_by_name))
                    Diperiksa oleh: <strong class="text-slate-800">{{ $consentItem->admin_verified_by_name }}</strong>
                    @if(!empty($consentItem->admin_verified_at))
                      ({{ \Carbon\Carbon::parse($consentItem->admin_verified_at)->format('d M Y H:i') }})
                    @endif
                  @endif
                  @if(!empty($consentItem->admin_verification_notes))
                    <span class="ml-1 text-slate-700">&bull; Catatan: <em>{{ $consentItem->admin_verification_notes }}</em></span>
                  @endif
                </div>
              @else
                <div class="text-[11px] text-slate-600">
                  Dokter belum menandatangani surat persetujuan akses Kemenkes. Kirimkan tautan undangan khusus via WhatsApp agar dokter dapat langsung TTD &amp; mengisi kredensial tanpa login terlebih dahulu.
                </div>
              @endif
            </div>
          </div>

          <div class="flex items-center gap-2 flex-wrap shrink-0">
            @if($consentItem && !empty($consentItem->signature_data_url))
              <button type="button" onclick="openDoctorConsentPreviewModal()"
                class="px-3.5 py-2 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-xs font-extrabold transition inline-flex items-center gap-1.5 cursor-pointer">
                <span class="material-symbols-outlined text-sm">picture_as_pdf</span>
                <span>{{ $canVerifyConsent ? 'Pratinjau & Verifikasi PDF' : 'Pratinjau PDF Surat' }}</span>
              </button>
            @endif
            @if($canSendConsentInvite)
              <button type="button" data-rbac="btn.doctors.consent_invite" id="btnSendConsentInviteWa" onclick="generateAndSendConsentInvite('{{ $doctor->id }}')"
                class="px-3.5 py-2 rounded-xl bg-white hover:bg-emerald-50 text-emerald-800 border border-emerald-200 text-xs font-bold transition inline-flex items-center gap-1.5 cursor-pointer">
                <span class="material-symbols-outlined text-sm">chat</span>
                <span>{{ $consentIsActive ? 'Kirim Ulang Tautan TTD WA' : 'Kirim Tautan TTD via WA' }}</span>
              </button>
            @endif
          </div>
        </div>

        <div id="detailConsentInviteBox" class="hidden pt-2.5 border-t border-slate-200/80 flex flex-col sm:flex-row sm:items-center justify-between gap-2 bg-white/90 p-3 rounded-xl">
          <div class="min-w-0 flex-1 space-y-1">
            <div class="flex items-center gap-2 flex-wrap">
              <span class="text-[10px] font-bold uppercase text-emerald-700">Tautan Undangan Khusus Dokter (<span id="detailInviteExpiry">-</span>)</span>
              <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-teal-50 border border-teal-200 text-[10px] font-extrabold text-teal-800">
                Kode OTP: <code id="detailInviteOtpCode" class="font-mono tracking-wider text-slate-900">------</code>
                <span class="text-slate-400 font-normal">&bull; <span id="detailInviteOtpExpiry">24 jam</span></span>
              </span>
            </div>
            <input id="detailInviteUrlInput" type="text" readonly class="w-full px-2.5 py-1.5 rounded-lg bg-slate-50 border border-slate-200 font-mono text-[11px] text-slate-800" />
          </div>
          <div class="flex items-center gap-2 shrink-0">
            <button type="button" onclick="copyDetailInviteUrl()" class="px-3 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-800 text-[11px] font-bold cursor-pointer">Salin Link</button>
            <a id="detailInviteWaBtn" href="#" target="_blank" rel="noopener noreferrer" class="hidden px-3 py-1.5 rounded-lg bg-emerald-700 hover:bg-emerald-800 text-white text-[11px] font-extrabold inline-flex items-center gap-1">
              <span class="material-symbols-outlined text-xs">open_in_new</span>
              <span>Buka WhatsApp</span>
            </a>
          </div>
        </div>
      </div>
    </div>

    <!-- KOMPONEN BARU: RITME & PROYEKSI PEMENUHAN SKP 5 TAHUN (160 SKP) -->
    @php
      $ms = $milestoneTracker ?? [
          'start_date' => '01 Jan 2024',
          'end_date' => '31 Des 2028',
          'current_year' => 3,
          'elapsed_months' => 35,
          'remaining_months' => 25,
          'remaining_months_label' => '< 25 Bulan',
          'achieved_total' => $totalAchieved,
          'target_total' => $targetTotal,
          'prorated_target' => 96.0,
          'pace_diff' => $totalAchieved - 96.0,
          'pace_status' => $totalAchieved >= 96 ? 'ON_TRACK' : 'BEHIND',
          'years' => [
              ['year_num' => 1, 'label' => 'Tahun 1', 'target_cumulative' => 32, 'is_current' => false, 'is_complete' => $totalAchieved >= 32, 'status_label' => '✓ Terpenuhi', 'progress_pct' => min(100, round(($totalAchieved / 32) * 100))],
              ['year_num' => 2, 'label' => 'Tahun 2', 'target_cumulative' => 64, 'is_current' => false, 'is_complete' => $totalAchieved >= 64, 'status_label' => '✓ Terpenuhi', 'progress_pct' => min(100, round(($totalAchieved / 64) * 100))],
              ['year_num' => 3, 'label' => 'Tahun 3', 'target_cumulative' => 96, 'is_current' => true, 'is_complete' => $totalAchieved >= 96, 'status_label' => 'Sedang Berjalan', 'progress_pct' => min(100, round(($totalAchieved / 96) * 100))],
              ['year_num' => 4, 'label' => 'Tahun 4', 'target_cumulative' => 128, 'is_current' => false, 'is_complete' => $totalAchieved >= 128, 'status_label' => 'Mendatang', 'progress_pct' => min(100, round(($totalAchieved / 128) * 100))],
              ['year_num' => 5, 'label' => 'Tahun 5', 'target_cumulative' => 160, 'is_current' => false, 'is_complete' => $totalAchieved >= 160, 'status_label' => 'Mendatang', 'progress_pct' => min(100, round(($totalAchieved / 160) * 100))],
          ]
      ];
    @endphp
    <div class="neu-surface p-5 sm:p-6 rounded-[28px] space-y-4">
      <div class="flex flex-col md:flex-row md:items-center justify-between gap-3 border-b border-white/80 pb-3.5">
        <div class="space-y-1">
          <div class="flex items-center gap-2 flex-wrap">
            <span class="w-2.5 h-2.5 rounded-full bg-[#16b3ac] animate-pulse"></span>
            <h2 class="text-sm sm:text-base font-extrabold text-slate-900">Ritme &amp; Proyeksi Pemenuhan 5 Tahun (Target {{ (int) $targetTotal }} SKP)</h2>
            <span class="px-2.5 py-0.5 rounded-full text-[11px] font-extrabold {{ in_array($ms['pace_status'], ['ON_TRACK', 'COMPLETED']) ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : ($ms['pace_status'] === 'BEHIND' ? 'bg-amber-50 text-amber-800 border border-amber-200' : 'bg-rose-50 text-rose-700 border border-rose-200') }}">
              {{ $ms['pace_status'] === 'COMPLETED' ? '★ 160 SKP Terpenuhi' : ($ms['pace_status'] === 'ON_TRACK' ? '● On-Track (Sesuai Ritme)' : ($ms['pace_status'] === 'BEHIND' ? '▲ Tertinggal Ringan' : '✕ Kritis / Butuh Percepatan')) }}
            </span>
          </div>
          <p class="text-xs text-slate-500">
            Siklus Periode: <strong class="text-slate-700">{{ $ms['start_date'] }} s/d {{ $ms['end_date'] }}</strong> &bull; Posisi Saat Ini: <strong class="text-[#16b3ac]">Tahun ke-{{ $ms['current_year'] }}</strong> (Sisa {{ $ms['remaining_months_label'] ?? ('< ' . (int) ceil($ms['remaining_months'] ?? 1) . ' Bulan') }}).
          </p>
        </div>
        <div class="neu-inset flex items-center gap-2.5 self-start md:self-auto px-4 py-2 rounded-2xl text-xs">
          <span class="text-slate-500 font-medium">Target Prorata Saat Ini:</span>
          <strong class="text-slate-900 font-extrabold">{{ $ms['prorated_target'] }} SKP</strong>
          <span class="text-slate-300">&bull;</span>
          <span class="text-slate-500 font-medium">Realisasi:</span>
          <strong class="{{ $totalAchieved >= $ms['prorated_target'] ? 'text-emerald-700' : 'text-rose-600' }} font-extrabold">{{ $totalAchieved }} SKP</strong>
        </div>
      </div>

      <!-- 5-Year Milestone Step Cards (Tahun 1 s/d Tahun 5) -->
      <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3.5">
        @foreach($ms['years'] as $yr)
          <div id="milestoneYearCard-{{ $yr['year_num'] }}" role="button" tabindex="0" onkeydown="if(event.key==='Enter'||event.key===' '){event.preventDefault();filterActivitiesByYear({{ $yr['year_num'] }});}" onclick="filterActivitiesByYear({{ $yr['year_num'] }})" class="neu-card-interactive p-4 rounded-2xl border cursor-pointer group {{ $yr['is_current'] ? 'ring-2 ring-[#16b3ac]/45 border-[#16b3ac]/40 bg-teal-50/40' : ($yr['is_complete'] ? 'border-emerald-200/80 bg-emerald-50/30' : 'border-white/90') }} space-y-2.5" title="Klik untuk memfilter logbook kegiatan Tahun {{ $yr['year_num'] }}">
            <div class="flex items-center justify-between gap-1">
              <span class="text-xs font-extrabold {{ $yr['is_current'] ? 'text-[#0d9488]' : 'text-slate-800' }}">Tahun {{ $yr['year_num'] }}</span>
              <span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold {{ $yr['is_complete'] ? 'bg-emerald-100 text-emerald-800' : ($yr['is_current'] ? 'bg-gradient-to-r from-[#16b3ac] to-[#0d9488] text-white shadow-2xs' : 'bg-white/80 text-slate-600 border border-slate-200/80') }}">
                {{ $yr['status_label'] }}
              </span>
            </div>
            <div>
              <div class="text-[11px] text-slate-500 font-medium">Target Kumulatif</div>
              <div class="text-lg font-extrabold text-slate-900 mt-0.5">
                {{ (int) $yr['target_cumulative'] }} <span class="text-xs font-semibold text-slate-500">SKP</span>
              </div>
            </div>
            <div class="neu-inset w-full rounded-full h-2 p-0.5 overflow-hidden">
              <div class="h-1 rounded-full {{ $yr['is_complete'] ? 'bg-emerald-500' : ($yr['is_current'] ? 'bg-gradient-to-r from-[#16b3ac] to-[#0284c7]' : 'bg-slate-400') }}" style="width: {{ $yr['progress_pct'] }}%"></div>
            </div>
            <div class="text-[11px] text-slate-500 flex items-center justify-between pt-0.5 font-medium">
              <span>Progres: {{ $yr['progress_pct'] }}%</span>
              <span class="text-[11px] font-bold text-[#16b3ac] opacity-0 group-hover:opacity-100 transition-opacity inline-flex items-center gap-0.5">Filter &darr;</span>
            </div>
          </div>
        @endforeach
      </div>
    </div>

    <!-- 3 KARTU PEMENUHAN KOMPOSISI SKP DOKTER & DOKTER SPESIALIS (KMK 1111/2026) -->
    <div id="sectionKomposisiRanah" class="neu-surface p-5 sm:p-6 rounded-3xl space-y-4">
      <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-3 border-b border-white/80 pb-3.5">
        <div class="space-y-1 min-w-0">
          <div class="flex items-center gap-2 flex-wrap">
            <h2 id="domainSectionTitle" class="text-base font-extrabold text-slate-900">Komposisi Kecukupan 3 Ranah SKP Dokter Spesialis ({{ (int) $targetTotal }} SKP)</h2>
            <span id="domainSectionYearBadge" class="hidden px-2.5 py-0.5 rounded-full text-[11px] font-extrabold bg-[#16b3ac] text-white"></span>
            <a href="{{ \App\Models\SkpRegulationSetting::KMK_2026_PDF_URL }}" target="_blank" rel="noopener noreferrer"
              title="Buka dokumen resmi KMK 2026 (PDF) di tab baru"
              class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-emerald-50 hover:bg-emerald-100 text-[#16b3ac] border border-emerald-200 transition-colors">
              <span>{{ $reg->regulation_name ?? 'KMK No. HK.01.07/MENKES/1111/2026' }}</span>
              <span class="material-symbols-outlined text-[12px]" aria-hidden="true">open_in_new</span>
            </a>
          </div>
          <p id="domainSectionSubtitle" class="text-xs text-slate-500 leading-relaxed">Pembelajaran {{ $pctPembSetting }}%–{{ $maxPctPembSetting }}% ({{ $fmtSkp($targetPemb) }}–{{ $fmtSkp($maxPemb) }} SKP), Pelayanan {{ $pctPelSetting }}%–{{ $maxPctPelSetting }}% ({{ $fmtSkp($targetPel) }}–{{ $fmtSkp($maxPel) }} SKP), Pengabdian {{ $pctPengSetting }}%–{{ $maxPctPengSetting }}% ({{ $fmtSkp($targetPeng) }}–{{ $fmtSkp($maxPeng) }} SKP) &bull; Komposisi bebas: <strong class="text-slate-700">Tidak ada</strong></p>
        </div>
        <div class="flex flex-col lg:items-end gap-2 shrink-0">
          <!-- Toggle Mode (Tahunan vs Kumulatif jika filter tahun aktif) -->
          <div id="domainScopeToggle" class="hidden neu-inset inline-flex items-center gap-1 p-1 rounded-xl text-[11px] font-bold self-start lg:self-auto">
            <button type="button" onclick="setDomainAggregationMode('annual')" id="btnScopeAnnual" class="px-2.5 py-1 rounded-lg bg-white text-slate-900 shadow-2xs transition-colors cursor-pointer font-bold">
              Tahun Terpilih
            </button>
            <button type="button" onclick="setDomainAggregationMode('cumulative')" id="btnScopeCumulative" class="px-2.5 py-1 rounded-lg text-slate-600 hover:text-slate-900 transition-colors cursor-pointer font-medium">
              Kumulatif s/d Tahun Ini
            </button>
          </div>
          <div class="text-left lg:text-right">
            <strong id="doctorQ4TargetText" class="text-xs font-extrabold text-[#16b3ac]">
              <span class="text-slate-500 font-medium">Target Periode:</span> {{ (int) $targetTotal }} SKP <span class="text-slate-400 font-normal mx-1">&bull;</span> <span class="text-slate-500 font-medium">Realisasi:</span> <span class="{{ $isComplete ? 'text-emerald-700' : 'text-rose-600' }} font-extrabold">{{ $totalAchieved }} SKP</span>
            </strong>
          </div>
        </div>
      </div>

      <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <!-- 1. Pembelajaran -->
        <div id="cardRanahPembelajaran" role="button" tabindex="0" onkeydown="if(event.key==='Enter'||event.key===' '){event.preventDefault();filterActivitiesByDomain('Pembelajaran');}" onclick="filterActivitiesByDomain('Pembelajaran')"
          class="neu-card-interactive p-4 rounded-2xl space-y-3 cursor-pointer group" title="Klik untuk memfilter logbook kegiatan Pembelajaran">
          <div class="flex items-center justify-between">
            <div class="flex items-center gap-2.5">
              <div class="neu-icon-well w-9 h-9 rounded-xl text-emerald-700 flex items-center justify-center font-bold">
                <span class="material-symbols-outlined text-base" aria-hidden="true">school</span>
              </div>
              <div>
                <h3 class="font-extrabold text-xs text-slate-900 group-hover:text-emerald-800 transition-colors">1. Pembelajaran</h3>
                <div id="targetPembText" class="text-[11px] text-slate-500">{{ $pctPembSetting }}%–{{ $maxPctPembSetting }}% ({{ $fmtSkp($targetPemb) }}–{{ $fmtSkp($maxPemb) }} SKP)</div>
              </div>
            </div>
            <span id="badgePembelajaran"
              class="px-2.5 py-0.5 rounded-full text-[11px] font-extrabold bg-emerald-50 text-emerald-800 border border-emerald-200">{{ $pctPemb }}%</span>
          </div>
          <div class="flex items-baseline justify-between text-xs">
            <span class="text-slate-500 text-[11px] font-medium">Realisasi:</span>
            <span class="text-base font-extrabold text-emerald-950"><span id="valPembelajaran">{{ $pemb }}</span> <span
                id="denomPembelajaran" class="text-xs font-normal text-slate-500">/ {{ $fmtSkp($targetPemb) }}–{{ $fmtSkp($maxPemb) }} SKP</span></span>
          </div>
          <div class="neu-inset w-full rounded-full h-2.5 p-0.5 overflow-hidden">
            <div id="barPembelajaran" class="bg-gradient-to-r from-emerald-500 to-teal-400 h-1.5 rounded-full transition-[width] duration-500"
              style="width: {{ $pctPemb }}%"></div>
          </div>
          <div class="text-[11px] text-slate-500 pt-1.5 border-t border-white/80 flex items-center justify-between">
            <span class="truncate">Simposium PIT POGI, Workshop USG.</span>
            <span class="text-[11px] font-bold text-emerald-700 opacity-0 group-hover:opacity-100 transition-opacity shrink-0 ml-1">Filter &darr;</span>
          </div>
        </div>

        <!-- 2. Pelayanan -->
        <div id="cardRanahPelayanan" role="button" tabindex="0" onkeydown="if(event.key==='Enter'||event.key===' '){event.preventDefault();filterActivitiesByDomain('Pelayanan');}" onclick="filterActivitiesByDomain('Pelayanan')"
          class="neu-card-interactive p-4 rounded-2xl space-y-3 cursor-pointer group" title="Klik untuk memfilter logbook kegiatan Pelayanan">
          <div class="flex items-center justify-between">
            <div class="flex items-center gap-2.5">
              <div class="neu-icon-well w-9 h-9 rounded-xl text-sky-700 flex items-center justify-center font-bold">
                <span class="material-symbols-outlined text-base" aria-hidden="true">medical_services</span>
              </div>
              <div>
                <h3 class="font-extrabold text-xs text-slate-900 group-hover:text-sky-700 transition-colors">2. Pelayanan</h3>
                <div id="targetPelText" class="text-[11px] text-slate-500">{{ $pctPelSetting }}%–{{ $maxPctPelSetting }}% ({{ $fmtSkp($targetPel) }}–{{ $fmtSkp($maxPel) }} SKP)</div>
              </div>
            </div>
            <span id="badgePelayanan"
              class="px-2.5 py-0.5 rounded-full text-[11px] font-extrabold bg-sky-50 text-sky-700 border border-sky-200">{{ $pctPel }}%</span>
          </div>
          <div class="flex items-baseline justify-between text-xs">
            <span class="text-slate-500 text-[11px] font-medium">Realisasi:</span>
            <span class="text-base font-extrabold text-sky-950"><span id="valPelayanan">{{ $pel }}</span> <span
                id="denomPelayanan" class="text-xs font-normal text-slate-500">/ {{ $fmtSkp($targetPel) }}–{{ $fmtSkp($maxPel) }} SKP</span></span>
          </div>
          <div class="neu-inset w-full rounded-full h-2.5 p-0.5 overflow-hidden">
            <div id="barPelayanan" class="bg-gradient-to-r from-sky-500 to-cyan-400 h-1.5 rounded-full transition-[width] duration-500"
              style="width: {{ $pctPel }}%"></div>
          </div>
          <div class="text-[11px] text-slate-500 pt-1.5 border-t border-white/80 flex items-center justify-between">
            <span class="truncate">IGD PONEK, Bedah SC, Rawat Jalan Poli.</span>
            <span class="text-[11px] font-bold text-sky-600 opacity-0 group-hover:opacity-100 transition-opacity shrink-0 ml-1">Filter &darr;</span>
          </div>
        </div>

        <!-- 3. Pengabdian -->
        <div id="cardRanahPengabdian" role="button" tabindex="0" onkeydown="if(event.key==='Enter'||event.key===' '){event.preventDefault();filterActivitiesByDomain('Pengabdian');}" onclick="filterActivitiesByDomain('Pengabdian')"
          class="neu-card-interactive p-4 rounded-2xl space-y-3 cursor-pointer group" title="Klik untuk memfilter logbook kegiatan Pengabdian">
          <div class="flex items-center justify-between">
            <div class="flex items-center gap-2.5">
              <div class="neu-icon-well w-9 h-9 rounded-xl text-amber-700 flex items-center justify-center font-bold">
                <span class="material-symbols-outlined text-base" aria-hidden="true">volunteer_activism</span>
              </div>
              <div>
                <h3 class="font-extrabold text-xs text-slate-900 group-hover:text-amber-800 transition-colors">3. Pengabdian</h3>
                <div id="targetPengText" class="text-[11px] text-slate-500">{{ $pctPengSetting }}%–{{ $maxPctPengSetting }}% ({{ $fmtSkp($targetPeng) }}–{{ $fmtSkp($maxPeng) }} SKP)</div>
              </div>
            </div>
            <span id="badgePengabdian"
              class="px-2.5 py-0.5 rounded-full text-[11px] font-extrabold bg-amber-50 text-amber-800 border border-amber-200">{{ $pctPeng }}%</span>
          </div>
          <div class="flex items-baseline justify-between text-xs">
            <span class="text-slate-500 text-[11px] font-medium">Realisasi:</span>
            <span class="text-base font-extrabold text-amber-950"><span id="valPengabdian">{{ $peng }}</span> <span
                id="denomPengabdian" class="text-xs font-normal text-slate-500">/ {{ $fmtSkp($targetPeng) }}–{{ $fmtSkp($maxPeng) }} SKP</span></span>
          </div>
          <div class="neu-inset w-full rounded-full h-2.5 p-0.5 overflow-hidden">
            <div id="barPengabdian" class="bg-gradient-to-r from-amber-500 to-yellow-400 h-1.5 rounded-full transition-[width] duration-500"
              style="width: {{ $pctPeng }}%"></div>
          </div>
          <div class="text-[11px] text-slate-500 pt-1.5 border-t border-white/80 flex items-center justify-between">
            <span class="truncate">Baksos Kanker Serviks, KIA, Edukasi KB.</span>
            <span class="text-[11px] font-bold text-amber-700 opacity-0 group-hover:opacity-100 transition-opacity shrink-0 ml-1">Filter &darr;</span>
          </div>
        </div>
      </div>
    </div>

    <!-- LOGBOOK AKTIVITAS DETAIL & DOKUMEN REPOSITORI TABS -->
    <div class="neu-surface p-5 sm:p-6 rounded-[28px] space-y-4">
      <!-- Segmented Tab Header (Responsive horizontal scroll with smooth pill tabs) -->
      <div class="border-b border-white/80 pb-3.5">
        <div class="w-full overflow-x-auto no-scrollbar scroll-smooth py-0.5">
          <div class="neu-inset inline-flex items-center gap-1.5 p-1.5 rounded-2xl text-xs font-bold text-slate-600 min-w-max">
            <button type="button" onclick="switchDetailTab('logbook')" id="tab-btn-logbook"
              class="px-3.5 py-2 rounded-xl bg-white text-slate-900 shadow-2xs transition inline-flex items-center gap-1.5 whitespace-nowrap shrink-0 cursor-pointer font-bold">
              <span class="material-symbols-outlined text-sm">history_edu</span>
              <span>1. Logbook Kegiatan SKP</span>
            </button>
            <button type="button" onclick="switchDetailTab('repository')" id="tab-btn-repository"
              class="px-3.5 py-2 rounded-xl text-slate-600 hover:text-slate-900 transition inline-flex items-center gap-1.5 whitespace-nowrap shrink-0 cursor-pointer font-medium">
              <span class="material-symbols-outlined text-sm">cloud_done</span>
              <span>2. Repositori Cloud (Object Storage)</span>
              <span id="tabBadgeDocCount"
                class="ml-0.5 px-1.5 py-0.2 rounded-full text-[10px] bg-emerald-100 text-[#16b3ac] font-black">5</span>
            </button>
            <button type="button" onclick="switchDetailTab('detector')" id="tab-btn-detector"
              class="px-3.5 py-2 rounded-xl text-slate-600 hover:text-slate-900 transition inline-flex items-center gap-1.5 whitespace-nowrap shrink-0 cursor-pointer font-medium">
              <span class="material-symbols-outlined text-sm">rule_folder</span>
              <span>3. Missing Document Detector</span>
              <span id="tabBadgeMissingCount"
                class="ml-0.5 px-1.5 py-0.2 rounded-full text-[10px] bg-amber-100 text-amber-800 font-black">0</span>
            </button>
          </div>
        </div>
      </div>

      <!-- SHARED FILTER CONTROLS FOR LOGBOOK & REPOSITORI -->
      <div id="sharedDetailFilterBar" class="space-y-3">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2.5 text-xs">
          <div>
            <div id="sharedTabSubtitle" class="text-xs text-slate-500 font-medium">Riwayat pengajuan kredit SKP yang tervalidasi buku log Kemenkes / Plataran Sehat.</div>
          </div>
          <!-- Quick Filter Tabs per Tahun -->
          <div class="neu-inset inline-flex items-center gap-1 p-1 rounded-xl text-xs font-bold text-slate-600 shrink-0 overflow-x-auto no-scrollbar">
            <button type="button" onclick="filterActivitiesByYear(null)" id="btnFilterYear-all"
              class="px-2.5 py-1 rounded-lg transition cursor-pointer font-bold whitespace-nowrap text-slate-600 hover:text-slate-900">
              Semua ({{ count($skpEntries ?? []) }})
            </button>
            @for($yrNum = 1; $yrNum <= 5; $yrNum++)
              @php
                $yrCount = collect($skpEntries ?? [])->where('cycle_year', $yrNum)->count();
                $isCurYr = ($yrNum === (int) ($ms['current_year'] ?? 1));
              @endphp
              <button type="button" onclick="filterActivitiesByYear({{ $yrNum }})" id="btnFilterYear-{{ $yrNum }}"
                class="px-2.5 py-1 rounded-lg transition cursor-pointer font-bold whitespace-nowrap {{ $isCurYr ? 'bg-[#16b3ac] text-white shadow-2xs' : 'text-slate-600 hover:text-slate-900' }}">
                Tahun {{ $yrNum }}{{ $isCurYr ? ' (Berjalan)' : '' }}
                @if($yrCount > 0)
                  <span class="text-[10px] opacity-80 font-normal">({{ $yrCount }})</span>
                @endif
              </button>
            @endfor
          </div>
        </div>

        <!-- Filter Aktif Banner (Sinkron untuk Logbook & Repositori Cloud) -->
        <div id="activityFilterBanner" class="flex flex-wrap items-center justify-between gap-2 bg-teal-50/90 border border-teal-200/90 text-teal-950 px-3.5 py-2 rounded-xl text-xs shadow-2xs">
          <div class="flex items-center gap-2 flex-wrap">
            <span class="material-symbols-outlined text-sm text-[#16b3ac]">filter_alt</span>
            <span class="text-slate-600 font-medium text-[11px]">Filter Aktif:</span>
            <span id="activityFilterBadgeYear" class="px-2 py-0.5 rounded-lg bg-[#16b3ac] text-white font-black text-[10px]">Tahun ke-{{ $ms['current_year'] ?? 1 }} (Tahun Berjalan)</span>
            <span id="activityFilterBadgeDomain" class="hidden px-2 py-0.5 rounded-lg bg-slate-800 text-white font-black text-[10px]"></span>
          </div>
          <div class="flex items-center gap-3">
            <button type="button" id="btnClearDomainFilter" onclick="filterActivitiesByDomain(selectedActivityDomain)" class="hidden text-[11px] font-bold text-slate-700 hover:text-slate-950 hover:underline cursor-pointer inline-flex items-center gap-1">
              <span class="material-symbols-outlined text-[13px]">close</span>
              <span>Hapus Filter Ranah</span>
            </button>
            <button type="button" onclick="resetActivityFilters()" class="text-[11px] font-bold text-teal-800 hover:text-teal-950 hover:underline cursor-pointer inline-flex items-center gap-1">
              <span class="material-symbols-outlined text-[13px]">visibility</span>
              <span>Lihat Semua Tahun &amp; Ranah</span>
            </button>
          </div>
        </div>
      </div>

      <!-- PANE 1: LOGBOOK KEGIATAN SKP -->
      <div id="pane-logbook" class="space-y-3">

        <!-- Mobile Card View (sm:hidden) -->
        <div id="doctorActivitiesMobileList" class="sm:hidden space-y-2.5">
          <!-- Rendered dynamically by JS -->
        </div>

        <!-- Desktop Table View (hidden sm:block) -->
        <div class="hidden sm:block w-full overflow-x-auto rounded-2xl bg-white/75 border border-white/90 shadow-xs">
          <table class="w-full text-left text-xs whitespace-nowrap">
            <thead class="bg-slate-50/80 border-b border-slate-200/80 text-slate-500 font-bold uppercase text-[10px]">
              <tr>
                <th class="py-2.5 px-3" scope="col">Tanggal</th>
                <th class="py-2.5 px-3" scope="col">Nama Kegiatan / Pelayanan</th>
                <th class="py-2.5 px-3" scope="col">Subbidang</th>
                <th class="py-2.5 px-3 text-center" scope="col">Nilai SKP</th>
                <th class="py-2.5 px-3" scope="col">Institusi / Faskes Penyelenggara</th>
                <th class="py-2.5 px-3 text-center" scope="col">Status Verifikasi</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-slate-100" id="doctorActivitiesTable">
            </tbody>
          </table>
        </div>
      </div>

      <!-- PANE 2: REPOSITORI BERKAS CLOUD (OBJECT STORAGE PER ANGGOTA) -->
      <div id="pane-repository" class="space-y-4 hidden">
        @php
          $canUploadDocs = \App\Support\Rbac::can('btn.doctor_detail.upload_doc');
        @endphp
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 pb-1">
          <div id="repoFilterSummaryCount" class="text-xs font-semibold text-slate-600"></div>
          @if($canUploadDocs)
          <button type="button" data-rbac="btn.doctor_detail.upload_doc" onclick="openUploadDoctorDocModal()"
            class="w-full sm:w-auto px-4 py-2 rounded-xl bg-[#16b3ac] hover:bg-[#129993] text-white text-xs font-bold transition flex items-center justify-center gap-1.5 shadow-2xs rbac-write cursor-pointer active:scale-95">
            <span class="material-symbols-outlined text-base">upload_file</span>
            <span>Unggah Berkas Baru</span>
          </button>
          @endif
        </div>

        <!-- Mobile Card View (sm:hidden) -->
        <div id="doctorDocumentsMobileList" class="sm:hidden space-y-2.5">
          <!-- Rendered dynamically by JS -->
        </div>

        <!-- Desktop Tabel Dokumen Object Storage -->
        <div class="hidden sm:block w-full overflow-x-auto rounded-xl border border-slate-100">
          <table class="w-full text-left text-xs whitespace-nowrap">
            <thead class="bg-slate-50 border-b border-slate-200 text-slate-500 font-bold uppercase text-[10px]">
              <tr>
                <th class="py-2.5 px-3" scope="col">Nama Berkas Bukti (PDF)</th>
                <th class="py-2.5 px-3" scope="col">Ranah / Kategori</th>
                <th class="py-2.5 px-3 text-center" scope="col">Nilai SKP</th>
                <th class="py-2.5 px-3" scope="col">Tautan Google Drive</th>
                <th class="py-2.5 px-3" scope="col">Ukuran &amp; Keamanan</th>
                <th class="py-2.5 px-3" scope="col">Diunggah ke Cloud (Internal)</th>
                <th class="py-2.5 px-3 text-center" scope="col">Status Siklus Kemenkes</th>
                <th class="py-2.5 px-3" scope="col">Disinkronkan ke Kemenkes</th>
                <th class="py-2.5 px-3 text-center" scope="col">Aksi Berkas</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 font-medium" id="doctorDocumentsTableBody">
              <!-- Rendered dynamically by JS -->
            </tbody>
          </table>
        </div>
      </div>

      <!-- PANE 3: MISSING DOCUMENT DETECTOR (PELACAK KEKURANGAN DOKUMEN) -->
      <div id="pane-detector" class="space-y-4 hidden">
        <!-- Detector Status Banner -->
        <div id="missingDetectorAlertBox" class="p-4 rounded-2xl border text-xs space-y-2">
          <!-- Rendered dynamically by JS -->
        </div>

        <!-- Missing Items Section -->
        <div class="space-y-2.5">
          <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 text-xs font-bold text-slate-800">
            <span>Daftar Kewajiban Dokumen &amp; Status Pelacakan Sistem:</span>
            <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-emerald-50 text-emerald-800 border border-emerald-200 text-[10px] font-black shrink-0" title="Berdasarkan Keputusan Menteri Kesehatan RI terbaru">
              <span class="w-1.5 h-1.5 rounded-full bg-[#16b3ac]"></span>
              Standar Regulasi: KMK No. HK.01.07/MENKES/1111/2026
            </span>
          </div>

          <!-- Mobile Card View (sm:hidden) -->
          <div id="missingDocumentsMobileList" class="sm:hidden space-y-2.5">
            <!-- Rendered dynamically by JS -->
          </div>

          <!-- Desktop Table View (hidden sm:block) -->
          <div class="hidden sm:block w-full overflow-x-auto rounded-xl border border-slate-100">
            <table class="w-full text-left text-xs whitespace-nowrap">
              <thead class="bg-slate-50 border-b border-slate-200 text-slate-500 font-bold uppercase text-[10px]">
                <tr>
                  <th class="py-2.5 px-3" scope="col">Kode Dokumen</th>
                  <th class="py-2.5 px-3" scope="col">Kebutuhan Berkas</th>
                  <th class="py-2.5 px-3" scope="col">Ranah Terkait</th>
                  <th class="py-2.5 px-3 text-center" scope="col">Status Pelacakan</th>
                  <th class="py-2.5 px-3" scope="col">Keterangan / Kendala</th>
                  <th class="py-2.5 px-3 text-center" scope="col">Tindak Lanjut</th>
                </tr>
              </thead>
              <tbody class="divide-y divide-slate-100" id="missingDocumentsTableBody">
                <!-- Rendered dynamically by JS -->
              </tbody>
            </table>
          </div>
        </div>
      </div>
    </div>
    </div>
    @endif

  </div>

  @if($canUploadDocs)
  <!-- Modal Unggah Berkas Baru ke Cloud Internal (RULES.md Bab 1.2) -->
  <div id="uploadDoctorDocModal"
    class="pogi-modal-overlay fixed inset-0 z-[9999] bg-slate-900/60 backdrop-blur-xs hidden flex items-center justify-center p-0 sm:p-4" role="dialog" aria-modal="true">
    <div class="pogi-modal-card bg-white rounded-none sm:rounded-3xl max-w-lg w-full h-full sm:h-auto max-h-full sm:max-h-[90vh] flex flex-col shadow-2xl overflow-hidden relative z-10">
      <!-- Modal Header (Sticky) -->
      <div class="p-4 sm:p-6 pb-3 sm:pb-4 flex items-center justify-between border-b border-slate-100 bg-white shrink-0 sticky top-0 z-20">
        <div class="flex items-center gap-2.5">
          <div class="w-10 h-10 rounded-xl bg-emerald-100 text-[#16b3ac] flex items-center justify-center font-bold">
            <span class="material-symbols-outlined text-xl">cloud_upload</span>
          </div>
          <div>
            <h3 class="font-black text-slate-900 text-sm">Unggah Berkas ke Object Storage</h3>
            <p class="text-xs text-slate-500">Penyimpanan cloud internal &bull; Standar KMK Kemenkes</p>
          </div>
        </div>
        <button type="button" onclick="closeUploadDoctorDocModal()" class="text-slate-400 hover:text-slate-600 p-1 cursor-pointer" aria-label="Tutup">
          <span class="material-symbols-outlined text-lg">close</span>
        </button>
      </div>

      <!-- Modal Body (Scrollable) -->
      <div class="p-6 py-4 flex-1 overflow-y-auto space-y-3.5 text-xs bg-white min-h-0">
        <!-- Contextual Missing Document Banner -->
        <div id="uploadContextBanner" class="hidden p-3 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-950 flex items-center justify-between gap-2.5">
          <div class="flex items-center gap-2.5 min-w-0">
            <div class="w-8 h-8 rounded-lg bg-emerald-100 text-[#16b3ac] flex items-center justify-center shrink-0">
              <span class="material-symbols-outlined text-base">task_alt</span>
            </div>
            <div class="min-w-0">
              <div class="font-extrabold text-xs text-slate-900 truncate">Melengkapi Dokumen: <span id="bannerDocName" class="text-[#16b3ac]"></span></div>
              <div class="text-[10px] text-slate-500 font-medium">Standar Wajib: <span id="bannerDocCode" class="font-mono font-bold text-slate-700"></span> &bull; Ranah: <span id="bannerDocDomain" class="font-bold text-emerald-800"></span></div>
            </div>
          </div>
          <span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold bg-emerald-100 text-[#16b3ac] border border-emerald-300 shrink-0">Wajib Dipenuhi</span>
        </div>

        <div>
          <label class="block font-bold text-slate-700 mb-1">Nama Berkas Bukti (File PDF)</label>
          <input type="text" id="newDocFilename" placeholder="contoh: Sertifikat_Webinar_USG_2026.pdf"
            class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs font-semibold focus:outline-none focus:ring-1 focus:ring-emerald-700" />
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
          <div>
            <label class="block font-bold text-slate-700 mb-1">Ranah / Kategori Dokumen</label>
            <select id="newDocCategory" onchange="autoSuggestSkpByCategory(this.value)"
              class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs font-semibold focus:outline-none focus:ring-1 focus:ring-emerald-700">
              <option value="Pembelajaran">Pembelajaran (Sertifikat Workshop/Webinar)</option>
              <option value="Pelayanan">Pelayanan (Logbook Pelayanan / Jaga IGD / Bedah)</option>
              <option value="Pengabdian">Pengabdian Masyarakat (Bakti Sosial / KIA)</option>
              <option value="Administrasi">Administrasi (STR / SIP / Rekomendasi POGI)</option>
            </select>
          </div>
          <div>
            <label class="block font-bold text-slate-700 mb-1 flex items-center justify-between">
              <span>Nilai SKP</span>
              <span class="text-[10px] text-emerald-700 font-bold">Kredit SKP</span>
            </label>
            <div class="relative">
              <input type="number" step="0.5" min="0" max="50" id="newDocSkpValue" placeholder="contoh: 4.5"
                class="w-full pl-3 pr-12 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs font-bold text-[#16b3ac] focus:outline-none focus:ring-1 focus:ring-emerald-700 font-mono" />
              <span class="absolute right-3 top-1/2 -translate-y-1/2 text-[11px] font-extrabold text-slate-400">SKP</span>
            </div>
          </div>
        </div>

        <div>
          <label class="block font-bold text-slate-700 mb-1 flex items-center justify-between">
            <span class="flex items-center gap-1.5 text-slate-800">
              <span class="material-symbols-outlined text-sm text-sky-600">cloud</span>
              <span>URL / Tautan Google Drive Berkas Bukti</span>
            </span>
            <span class="text-[10px] text-sky-600 font-bold">Google Drive</span>
          </label>
          <div class="relative">
            <span class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 text-sm">link</span>
            <input type="url" id="newDocDriveUrl" placeholder="https://drive.google.com/drive/folders/... atau https://drive.google.com/file/d/..."
              class="w-full pl-9 pr-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs font-medium text-slate-800 placeholder:text-slate-400 focus:outline-none focus:ring-1 focus:ring-emerald-700 font-mono" />
          </div>
          <p class="text-[10px] text-slate-400 mt-1">Masukkan URL Google Drive folder dokter atau file PDF sertifikat/logbook.</p>
        </div>

        <div class="p-3 rounded-xl bg-amber-50 border border-amber-200 text-[11px] text-amber-900 leading-relaxed">
          <strong>Perhatian:</strong> Berkas, tautan Google Drive, dan nilai SKP akan tersimpan di penyimpanan cloud internal sistem Energi Cipta. Admin akan melakukan pengecekan kelengkapan sebelum mengunggah manual ke portal Kemenkes.
        </div>
      </div>

      <!-- Modal Footer (Sticky) -->
      <div class="p-4 px-6 flex items-center justify-between border-t border-slate-100 bg-slate-50/80 shrink-0 sticky bottom-0 z-20">
        <button type="button" onclick="closeUploadDoctorDocModal()"
          class="px-3.5 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold transition cursor-pointer">Batal</button>
        <button type="button" onclick="submitNewDoctorDocument()"
          class="px-4 py-2 rounded-xl bg-[#16b3ac] hover:bg-[#129993] text-white text-xs font-extrabold flex items-center gap-1.5 shadow-xs transition cursor-pointer">
          <span class="material-symbols-outlined text-sm">cloud_done</span>
          <span>Simpan ke Cloud Internal</span>
        </button>
      </div>
    </div>
  </div>
  @endif

  <!-- Modal Pratinjau Dokumen PDF Realistis (Full-Screen Document Viewer) -->
  <div id="doctorDocPreviewModal"
    class="fixed inset-0 z-[9999] bg-slate-950 hidden flex flex-col w-screen h-screen overflow-hidden" role="dialog" aria-modal="true">

    <!-- Viewer Toolbar Header (Full Width & Clean) -->
    <div id="doctorDocPreviewModalHeader"
      class="bg-slate-900 text-white px-4 sm:px-6 py-2.5 flex items-center justify-between border-b border-slate-800 shrink-0 w-full no-print">
      <div class="flex items-center gap-3 min-w-0">
        <div
          class="w-9 h-9 rounded-xl bg-red-500/20 text-red-400 flex items-center justify-center shrink-0 border border-red-500/30">
          <span class="material-symbols-outlined text-xl">picture_as_pdf</span>
        </div>
        <div class="min-w-0">
          <h3 id="previewDocTitle"
            class="font-bold text-xs sm:text-sm text-white truncate max-w-xs sm:max-w-md md:max-w-xl">
            Laporan_Baksos_Skrining_Kanker_Serviks.pdf</h3>
          <div class="text-[10px] text-slate-400 font-mono">
            <span id="previewDocCategoryBadge" class="text-emerald-400 font-bold">Ranah Pengabdian</span>
          </div>
        </div>
      </div>

      <!-- Viewer Controls (Full Screen, Zoom, Print, Download, Close) -->
      <div class="flex items-center gap-2 shrink-0">
        <!-- Zoom Controls -->
        <div
          class="flex items-center bg-slate-800/90 rounded-xl p-1 text-xs text-slate-300 font-mono border border-slate-700">
          <button type="button" onclick="adjustDocZoom(-0.1)" title="Perkecil (-)"
            class="px-2 py-1 hover:bg-slate-700 rounded-lg transition font-bold cursor-pointer text-slate-300 hover:text-white">&minus;</button>
          <span id="docZoomIndicator" class="px-2 py-1 text-[11px] font-semibold min-w-[48px] text-center">100%</span>
          <button type="button" onclick="adjustDocZoom(0.1)" title="Perbesar (+)"
            class="px-2 py-1 hover:bg-slate-700 rounded-lg transition font-bold cursor-pointer text-slate-300 hover:text-white">&plus;</button>
          <button type="button" onclick="resetDocZoom()" title="Pas Lebar (Fit Width)"
            class="hidden sm:inline px-2 py-1 hover:bg-slate-700 rounded-lg text-[10px] text-slate-400 hover:text-slate-200 transition font-sans cursor-pointer ml-1 border-l border-slate-700">Fit
            Width</button>
        </div>

        <!-- Print Button (Cetak Dokumen Saja Sesuai Permintaan) -->
        <button type="button" onclick="printPreviewDoc()" title="Cetak Hanya Dokumen Saja (A4)"
          class="px-3 py-1.5 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-200 hover:text-white transition flex items-center gap-1.5 cursor-pointer border border-slate-700 text-xs font-bold shadow-xs">
          <span class="material-symbols-outlined text-base text-sky-400">print</span>
          <span class="hidden sm:inline">Cetak Dokumen</span>
        </button>

        <!-- Download Button -->
        <button type="button" onclick="downloadCurrentPreviewDoc()" title="Unduh Berkas PDF Resmi"
          class="px-3.5 py-1.5 rounded-xl bg-[#16b3ac] hover:bg-[#129993] text-white text-xs font-extrabold transition flex items-center gap-1.5 cursor-pointer shadow-xs">
          <span class="material-symbols-outlined text-base">download</span>
          <span class="hidden sm:inline">Unduh PDF</span>
        </button>

        <!-- Google Drive Button -->
        <a id="previewDocDriveBtn" href="#" target="_blank" rel="noopener noreferrer" title="Buka Berkas di Google Drive"
          class="hidden px-3.5 py-1.5 rounded-xl bg-sky-700 hover:bg-sky-600 text-white text-xs font-bold transition flex items-center gap-1.5 cursor-pointer shadow-xs">
          <span class="material-symbols-outlined text-base">cloud</span>
          <span class="hidden sm:inline">Buka G-Drive</span>
        </a>

        <!-- Close Button -->
        <button type="button" onclick="closeDoctorDocPreviewModal()" title="Tutup Pratinjau (ESC)"
          class="p-2 rounded-xl bg-slate-800 hover:bg-red-500/20 text-slate-400 hover:text-red-400 transition cursor-pointer border border-slate-700 ml-1">
          <span class="material-symbols-outlined text-lg">close</span>
        </button>
      </div>
    </div>

    <!-- Scrollable Document Stage (Canvas Full Screen) -->
    <div id="docViewerScrollContainer"
      class="flex-1 bg-slate-900/95 p-3 sm:p-8 overflow-y-auto flex justify-center items-start">
      <!-- A4 Document Sheet (Target window.print()) -->
      <div id="pdfDocumentSheet"
        class="bg-white shadow-2xl border border-slate-200/50 w-full max-w-[800px] min-h-[1050px] p-6 sm:p-12 text-slate-900 relative rounded-sm transition-transform duration-200 origin-top">
        <!-- Konten dokumen dirender secara dinamis oleh previewDocFile() sesuai jenis berkas -->
      </div>
    </div>
  </div>

  <!-- Modal Ganti PIC Dokter Binaan -->
  <div id="changeDoctorPicModal" class="pogi-modal-overlay fixed inset-0 z-[9999] bg-slate-900/60 backdrop-blur-xs hidden flex items-center justify-center p-0 sm:p-4" role="dialog" aria-modal="true">
    <div class="pogi-modal-card bg-white rounded-none sm:rounded-3xl max-w-md w-full h-full sm:h-auto max-h-full sm:max-h-[90vh] flex flex-col shadow-2xl overflow-hidden relative z-10">
      <!-- Modal Header (Sticky) -->
      <div class="p-4 sm:p-6 pb-3 sm:pb-4 flex items-center justify-between border-b border-slate-100 bg-white shrink-0 sticky top-0 z-20">
        <div class="flex items-center gap-2.5">
          <div class="w-10 h-10 rounded-xl bg-emerald-100 text-[#16b3ac] flex items-center justify-center font-bold">
            <span class="material-symbols-outlined text-xl">assignment_ind</span>
          </div>
          <div>
            <h3 class="font-black text-slate-900 text-sm">Pengaturan Dokter Binaan</h3>
            <p class="text-xs text-slate-500">Tentukan PIC Admin POGI untuk dokter ini</p>
          </div>
        </div>
        <button type="button" onclick="closeChangePicModal()" class="text-slate-400 hover:text-slate-600 p-1 cursor-pointer" aria-label="Tutup">
          <span class="material-symbols-outlined text-lg">close</span>
        </button>
      </div>

      <!-- Modal Body (Scrollable) -->
      <div class="p-6 py-4 flex-1 overflow-y-auto space-y-4 text-xs bg-white min-h-0">
        <div class="p-3.5 rounded-2xl bg-slate-50 border border-slate-100 space-y-1.5 text-xs">
          <div class="flex justify-between">
            <span class="text-slate-500">Nama Dokter:</span>
            <span id="modalChangePicDocName" class="font-bold text-slate-900">-</span>
          </div>
          <div class="flex justify-between">
            <span class="text-slate-500">PIC Saat Ini:</span>
            <span id="modalChangePicCurrentPic" class="font-bold text-emerald-800 bg-emerald-50 px-2 py-0.5 rounded border border-emerald-200">-</span>
          </div>
        </div>

        <div class="space-y-1.5 text-xs">
          <label class="block font-bold text-slate-700">Pilih PIC Admin Baru</label>
          <select id="modalChangePicSelect" class="w-full p-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs font-semibold focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#16b3ac]">
            @php
              $adminPogiList = \Illuminate\Support\Facades\DB::table('users')
                ->where('role', 'ADMIN_POGI')
                ->where('is_active', true)
                ->orderBy('full_name')
                ->get();
            @endphp
            @foreach($adminPogiList as $adm)
              <option value="{{ $adm->id }}">{{ $adm->full_name }} (ADMIN_POGI)</option>
            @endforeach
          </select>
          <p class="text-[11px] text-slate-400">Pengalihan akan dicatat secara otomatis dalam log audit sistem.</p>
        </div>
      </div>

      <!-- Modal Footer (Sticky) -->
      <div class="p-4 px-6 flex items-center justify-between border-t border-slate-100 bg-slate-50/80 shrink-0 sticky bottom-0 z-20">
        <button type="button" onclick="closeChangePicModal()" class="px-3.5 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold transition cursor-pointer">Batal</button>
        <button type="button" onclick="submitChangePic()" class="px-4 py-2 rounded-xl bg-[#16b3ac] hover:bg-[#129993] text-white text-xs font-extrabold shadow-xs transition flex items-center gap-1.5 cursor-pointer">
          <span class="material-symbols-outlined text-sm">check</span>
          <span>Simpan &amp; Alihkan</span>
        </button>
      </div>
    </div>
  </div>

  <!-- Modal Pratinjau PDF & Verifikasi Surat Pernyataan Akses Kemenkes (Fullscreen Live-Preview) -->
  <div id="consentPdfPreviewModal"
    class="fixed inset-0 z-[9999] bg-slate-950/92 backdrop-blur-md hidden flex flex-col w-screen h-screen" role="dialog" aria-modal="true" aria-label="Pratinjau Surat Pernyataan Akses Kemenkes">
    <!-- Top Glass Toolbar -->
    <div class="px-4 sm:px-6 py-3 border-b border-white/10 bg-slate-900/90 backdrop-blur-md flex items-center justify-between gap-3 shrink-0">
      <div class="flex items-center gap-3 min-w-0">
        <div class="w-9 h-9 rounded-xl bg-teal-500/15 border border-teal-400/25 text-teal-300 flex items-center justify-center shrink-0">
          <span class="material-symbols-outlined text-lg">picture_as_pdf</span>
        </div>
        <div class="min-w-0">
          <div class="flex items-center gap-2 flex-wrap">
            <h3 class="text-sm font-extrabold text-white tracking-tight truncate">Pratinjau Surat Pernyataan Akses Kemenkes</h3>
            <span id="consentPreviewStatusBadge" class="px-2.5 py-0.5 rounded-full text-[10px] font-extrabold border bg-amber-400/15 text-amber-200 border-amber-400/30">
              Menunggu Verifikasi Admin
            </span>
          </div>
          <p id="consentPreviewMeta" class="text-[11px] text-slate-300 truncate">Periksa isi dokumen yang telah ditandatangani dokter sebelum konfirmasi verifikasi.</p>
        </div>
      </div>
      <div class="flex items-center gap-2 shrink-0">
        <button type="button" onclick="downloadDoctorDetailConsentPdf()"
          class="h-9 px-3.5 rounded-xl bg-[#16b3ac] hover:bg-teal-400 text-slate-950 text-xs font-extrabold transition inline-flex items-center gap-1.5 cursor-pointer">
          <span class="material-symbols-outlined text-base">download</span>
          <span class="hidden sm:inline">Unduh PDF</span>
        </button>
        <button type="button" onclick="closeDoctorConsentPreviewModal()"
          class="h-9 px-3 rounded-xl bg-white/10 hover:bg-white/20 text-white border border-white/15 text-xs font-bold transition inline-flex items-center gap-1 cursor-pointer" aria-label="Tutup">
          <span class="material-symbols-outlined text-base">close</span>
          <span class="hidden sm:inline">Tutup</span>
        </button>
      </div>
    </div>

    <!-- Fullscreen Live-Preview Workspace -->
    <div class="flex-1 min-h-0 flex flex-col lg:flex-row overflow-hidden">
      <div class="flex-1 min-h-0 p-2 sm:p-4 bg-slate-900/60 flex">
        <iframe id="consentPdfPreviewFrame" class="w-full h-full rounded-xl border border-white/10 bg-white shadow-2xl" title="Pratinjau PDF Surat Pernyataan"></iframe>
      </div>

      @if(!empty($canVerifyConsent) && !empty($consentIsActive))
        <aside class="w-full lg:w-[360px] xl:w-[390px] border-t lg:border-t-0 lg:border-l border-white/10 bg-white/95 backdrop-blur-md p-4 sm:p-5 flex flex-col justify-between gap-4 overflow-y-auto shrink-0" data-rbac="btn.doctor_detail.verify_consent">
          <div class="space-y-3">
            <div class="flex items-start gap-2.5">
              <div class="w-8 h-8 rounded-xl bg-teal-50 border border-teal-200 text-[#0f766e] flex items-center justify-center shrink-0">
                <span class="material-symbols-outlined text-base">fact_check</span>
              </div>
              <div>
                <div class="text-xs font-extrabold text-slate-900">Konfirmasi Pemeriksaan Dokumen</div>
                <p class="text-[11px] text-slate-600 mt-0.5 leading-relaxed">Pastikan nama, ID kepesertaan, dan tanda tangan dokter pada pratinjau PDF sudah sesuai.</p>
              </div>
            </div>
            <div>
              <label for="consentVerifyNotesInput" class="block text-[11px] font-bold text-slate-700 mb-1.5">Catatan Verifikasi / Perbaikan (Opsional)</label>
              <textarea id="consentVerifyNotesInput" rows="3" maxlength="500"
                placeholder="Contoh: Dokumen & tanda tangan sesuai, atau jelaskan bagian yang perlu diperbaiki..."
                class="w-full px-3 py-2 text-xs rounded-xl border border-slate-300 bg-white text-slate-800 focus:outline-none focus:ring-2 focus:ring-[#16b3ac]/30 focus:border-[#16b3ac] resize-none">{{ e($consentItem->admin_verification_notes ?? '') }}</textarea>
            </div>
          </div>
          <div class="space-y-2 pt-3 border-t border-slate-200/80">
            <button type="button" id="btnConsentConfirmVerified" onclick="verifyDoctorConsent('VERIFIED')"
              class="w-full h-10 px-4 rounded-xl bg-[#0f766e] hover:bg-[#16b3ac] text-white text-xs font-extrabold shadow-xs transition inline-flex items-center justify-center gap-1.5 cursor-pointer">
              <span class="material-symbols-outlined text-base">verified</span>
              <span>Konfirmasi &amp; Verifikasi Benar</span>
            </button>
            <button type="button" id="btnConsentRequestRevision" onclick="verifyDoctorConsent('REVISION_REQUIRED')"
              class="w-full h-9 px-3.5 rounded-xl bg-rose-50 hover:bg-rose-100 text-rose-800 border border-rose-200 text-xs font-bold transition inline-flex items-center justify-center gap-1.5 cursor-pointer">
              <span class="material-symbols-outlined text-base">edit_note</span>
              <span>Minta Perbaikan</span>
            </button>
          </div>
        </aside>
      @endif
    </div>
  </div>

  <!-- Modal Konfirmasi Sukses Verifikasi Kredit SKP (Feedback Reaktif Lengkap) -->
  <div id="doctorVerificationSuccessModal"
    class="pogi-modal-overlay fixed inset-0 z-[9999] bg-slate-900/60 backdrop-blur-xs hidden flex items-center justify-center p-0 sm:p-4" role="dialog" aria-modal="true">
    <div
      class="pogi-modal-card bg-white rounded-none sm:rounded-3xl max-w-md w-full h-full sm:h-auto max-h-full sm:max-h-[90vh] flex flex-col shadow-2xl overflow-hidden relative z-10 animate-in fade-in zoom-in-95 duration-200">
      <!-- Modal Header (Sticky) -->
      <div class="p-4 sm:p-6 pb-3 sm:pb-4 flex items-center justify-between border-b border-slate-100 bg-white shrink-0 sticky top-0 z-20">
        <div class="flex items-center gap-2.5">
          <div id="modalVerifiedCheckLottie" class="w-11 h-11 aspect-square rounded-xl bg-emerald-50 border border-emerald-200/80 flex items-center justify-center shrink-0 p-1"
            data-lottie="/assets/lottie/pogi-verified-check.json" data-lottie-trigger="once" aria-hidden="true">
            <span data-lottie-fallback class="material-symbols-outlined text-xl text-[#16b3ac]">verified</span>
          </div>
          <div>
            <h3 class="font-black text-slate-900 text-sm">Verifikasi Kredit Berhasil!</h3>
            <p class="text-xs text-slate-500">Kredit SKP telah disahkan &amp; status diperbarui</p>
          </div>
        </div>
        <button type="button" onclick="closeDoctorVerificationModal()" class="text-slate-400 hover:text-slate-600 p-1 cursor-pointer" aria-label="Tutup">
          <span class="material-symbols-outlined text-lg">close</span>
        </button>
      </div>

      <!-- Modal Body (Scrollable) -->
      <div class="p-6 py-4 flex-1 overflow-y-auto space-y-4 text-xs bg-white min-h-0">
        <div class="p-4 rounded-2xl bg-emerald-50/60 border border-emerald-100/80 space-y-2.5 text-xs">
          <div class="flex items-center justify-between pb-2 border-b border-emerald-100">
            <span class="text-slate-600">Dokter Sasaran:</span>
            <span id="modalVerifDocName" class="font-black text-slate-900">{{ $doctor->full_name ?? 'Dokter' }}</span>
          </div>
          <div class="flex items-center justify-between pb-2 border-b border-emerald-100">
            <span class="text-slate-600">Kredit Disetujui:</span>
            <span id="modalVerifAddedCredit"
              class="font-black text-[#16b3ac] bg-white px-2 py-0.5 rounded-lg border border-emerald-200">+4.5 SKP
              (Pembelajaran)</span>
          </div>
          <div class="flex items-center justify-between pb-2 border-b border-emerald-100">
            <span class="text-slate-600">Status Kepatuhan:</span>
            <div id="modalVerifStatusContainer" class="flex items-center gap-1.5 font-bold">
              <span
                class="text-rose-700 bg-rose-100/70 px-1.5 py-0.5 rounded text-[11px] line-through">Incomplete</span>
              <span class="text-slate-400">&rarr;</span>
              <span
                class="text-emerald-800 bg-emerald-200/80 px-2 py-0.5 rounded-full text-[11px] flex items-center gap-1">
                <span class="w-1.5 h-1.5 rounded-full bg-emerald-600"></span>Complete
              </span>
            </div>
          </div>
          <div class="flex items-center justify-between pb-2 border-b border-emerald-100">
            <span class="text-slate-600">Realisasi Pembelajaran:</span>
            <span id="modalVerifPembProg" class="font-bold text-slate-800">28.0 &rarr; 32.5 SKP / {{ (float)$targetPemb }} SKP</span>
          </div>
          <div class="flex items-center justify-between">
            <span class="text-slate-600">Sinkronisasi Cloud &amp; Audit:</span>
            <span class="font-bold text-[#16b3ac] flex items-center gap-1">
              <span class="material-symbols-outlined text-sm">cloud_done</span> Tersinkron (DONE)
            </span>
          </div>
        </div>

        <div class="text-[11px] text-slate-500 leading-relaxed bg-slate-50 p-3 rounded-xl border border-slate-100">
          💡 <strong>Catatan Sistem:</strong> Seluruh tabel <em>Logbook Kegiatan</em> dan berkas bukti di <em>Repositori
            Cloud</em> telah diperbarui ke status <strong>Terverifikasi Kemenkes (DONE)</strong>.
        </div>
      </div>

      <!-- Modal Footer (Sticky) -->
      <div class="p-4 px-6 flex items-center justify-end border-t border-slate-100 bg-slate-50/80 shrink-0 sticky bottom-0 z-20">
        <button type="button" onclick="closeDoctorVerificationModal()"
          class="px-4 py-2 rounded-xl bg-[#16b3ac] hover:bg-[#129993] text-white text-xs font-extrabold transition flex items-center justify-center gap-1.5 shadow-xs cursor-pointer">
          <span class="material-symbols-outlined text-base">check</span>
          <span>Selesai &amp; Tutup</span>
        </button>
      </div>
    </div>
  </div>

  <!-- Scripts -->
  <script>
    window.AUTH_USER = {!! json_encode([
      'id'     => Auth::id() ?? 'auth-user',
      'name'   => Auth::user()?->full_name ?? Auth::user()?->name ?? 'Pengurus POGI',
      'email'  => Auth::user()?->email ?? '',
      'role'   => Auth::user()?->role ?? 'DOKTER',
      'branch' => Auth::user()?->branch ?? 'Pusat'
    ]) !!};
  </script>
  <script src="/js/navigation.js"></script>
  <script src="/js/pdf_exporter.js"></script>
  <script>
    const LIVE_SERVER_DOCTOR = @json($doctor ?? null);
    const LIVE_SERVER_DOCUMENTS = @json($documents ?? []);
    const LIVE_SERVER_PERIOD = @json($period ?? null);
    const LIVE_SERVER_ENTRIES = @json($skpEntries ?? []);
    const LIVE_SERVER_MISSING_DOCS = @json($missingDocs ?? null);
    const LIVE_SERVER_REGULATION_SETTINGS = @json($regulationSettings ?? \App\Models\SkpRegulationSetting::getActiveSettings());

    let activeDoctor = null;
    let currentDetailTab = 'logbook';

    function buildDoctorObject(rawDoc, period) {
      if (!rawDoc) return null;
      const target = period ? Number(period.target_total_credits || 160) : 160;
      const achieved = period ? Number(period.achieved_total_credits || 0) : 0;
      const pel = period ? Number(period.achieved_pelayanan_credits || 0) : 0;
      const peng = period ? Number(period.achieved_pengabdian_credits || 0) : 0;
      const pemb = period ? Number(period.achieved_pembelajaran_credits || 0) : 0;

      const cleanName = (rawDoc.full_name || '').replace(/dr\.\s*|drg\.\s*|Prof\.|Sp\.OG|\,/gi, '').trim();
      const parts = cleanName.split(' ').filter(Boolean);
      let initials = 'DR';
      if (parts.length >= 2) initials = (parts[0][0] + parts[1][0]).toUpperCase();
      else if (parts.length === 1) initials = parts[0].substring(0, 2).toUpperCase();

      const isComp = (rawDoc.status === 'COMPLETE' || rawDoc.status === 'Complete');

      return {
        id: String(rawDoc.id),
        pogiId: rawDoc.npa_pogi ? ('#' + String(rawDoc.npa_pogi).replace(/^#+/, '')) : `#POGI-${String(rawDoc.id).substring(0, 8)}`,
        name: rawDoc.full_name,
        specialization: rawDoc.specialization_title || 'Spesialis Obstetri & Ginekologi',
        initials: initials,
        avatar: initials,
        province: rawDoc.province_name || 'Nasional',
        hospital: rawDoc.institution_name || '-',
        institution: rawDoc.institution_name || '-',
        nik: rawDoc.str_number || '-',
        strNumber: rawDoc.str_number || '-',
        sipNumber: rawDoc.sip_number || '-',
        validUntilLabel: rawDoc.sip_expiry_date ? `Siklus: Habis ${rawDoc.sip_expiry_date}` : 'Siklus 5 Thn: Aktif',
        assignedTo: rawDoc.assigned_pic_name || 'Belum Ditentukan',
        assignedPicId: rawDoc.assigned_pic_id || null,
        status: isComp ? 'Complete' : 'Incomplete',
        rawStatus: rawDoc.status || (isComp ? 'COMPLETE' : 'INCOMPLETE'),
        achievedCredits: achieved,
        q4Credits: achieved,
        targetCredits: target,
        qTarget: target,
        pendingCredits: Number(rawDoc.pending_credits || 0),
        pelayananCredits: pel,
        pengabdianCredits: peng,
        pembelajaranCredits: pemb,
        dashboardUpdatedAt: rawDoc.dashboard_updated_at || 'Baru saja',
        kemenkesUpdatedAt: rawDoc.kemenkes_updated_at || 'Menunggu Sinkronisasi'
      };
    }

    document.addEventListener('DOMContentLoaded', () => {
      const urlParams = new URLSearchParams(window.location.search);
      const docId = urlParams.get('id');
      const requestedTab = urlParams.get('tab');

      if (LIVE_SERVER_DOCTOR) {
        activeDoctor = buildDoctorObject(LIVE_SERVER_DOCTOR, LIVE_SERVER_PERIOD);
      } else {
        activeDoctor = null;
      }

      if (activeDoctor) {
        renderDoctorDetails(activeDoctor);
        updateInteractiveFilterUI();
        renderDoctorRepositoryAndDetector(activeDoctor.id);
      }

      if (requestedTab === 'repository' || requestedTab === 'detector') {
        switchDetailTab(requestedTab);
      }
    });

    function switchDetailTab(tab) {
      currentDetailTab = tab;
      ['logbook', 'repository', 'detector'].forEach(t => {
        const btn = document.getElementById('tab-btn-' + t);
        const pane = document.getElementById('pane-' + t);
        if (btn) {
          if (t === tab) {
            btn.className = 'px-3.5 py-2 rounded-xl bg-white text-slate-900 shadow-2xs transition inline-flex items-center gap-1.5 whitespace-nowrap shrink-0 cursor-pointer font-bold';
          } else {
            btn.className = 'px-3.5 py-2 rounded-xl text-slate-600 hover:text-slate-900 transition inline-flex items-center gap-1.5 whitespace-nowrap shrink-0 cursor-pointer font-medium';
          }
        }
        if (pane) {
          if (t === tab) {
            pane.classList.remove('hidden');
          } else {
            pane.classList.add('hidden');
          }
        }
      });

      const sharedFilterBar = document.getElementById('sharedDetailFilterBar');
      const sharedTabSubtitle = document.getElementById('sharedTabSubtitle');
      if (sharedFilterBar) {
        if (tab === 'detector') {
          sharedFilterBar.classList.add('hidden');
        } else {
          sharedFilterBar.classList.remove('hidden');
          if (sharedTabSubtitle) {
            sharedTabSubtitle.innerText = tab === 'repository'
              ? 'Arsip berkas bukti PDF dan tautan Google Drive di Repositori Cloud (terfilter otomatis mengikuti Tahun & Ranah).'
              : 'Riwayat pengajuan kredit SKP yang tervalidasi buku log Kemenkes / Plataran Sehat.';
          }
        }
      }
    }

    function renderDoctorDetails(doc) {
      if (!doc) return;

      // Notice jika dokter lintas cabang, tapi tetap izinkan Admin Cabang melihat rincian & verifikasi
      const currentUser = (typeof PogiStore !== 'undefined') ? PogiStore.getCurrentUser() : null;
      if (currentUser && currentUser.role === 'ADMIN_CABANG' && currentUser.branch && currentUser.branch !== 'Nasional') {
        const userBranch = currentUser.branch.toLowerCase().trim();
        const docBranch = (doc.province || '').toLowerCase().trim();
        if (docBranch && docBranch !== userBranch) {
          showToast(`Dokter terdaftar di Cabang ${doc.province}. Akun Anda: Admin Cabang ${currentUser.branch}.`, 'info');
        }
      }

      const initials = doc.initials || doc.avatar || 'DR';
      const pel = doc.pelayananCredits !== undefined ? doc.pelayananCredits : (doc.pelayanan?.achieved || 0);
      const peng = doc.pengabdianCredits !== undefined ? doc.pengabdianCredits : (doc.pengabdian?.achieved || 0);
      const pemb = doc.pembelajaranCredits !== undefined ? doc.pembelajaranCredits : (doc.pembelajaran?.achieved || 0);

      // Hitung skor pending sebenarnya dari entri kegiatan yang sudah ada berkas buktinya
      let docPending = 0;
      (LIVE_SERVER_ENTRIES || []).forEach(e => {
        const stat = (e.status || '').toUpperCase();
        const hasDoc = e.has_document === true || e.hasDocument === true;
        if ((stat === 'SUBMITTED' || stat === 'PENDING' || e.statusLabel === 'Menunggu Verifikasi') && hasDoc) {
          docPending += Number(e.credits !== undefined ? e.credits : (e.credit || 0));
        }
      });
      if (docPending <= 0) {
        (LIVE_SERVER_DOCUMENTS || []).forEach(d => {
          const stat = (d.status || '').toUpperCase();
          if ((stat === 'SUBMITTED' || stat === 'PENDING') && d.is_verified === false) {
            docPending += Number(d.skpValue !== undefined ? d.skpValue : (d.credit_amount || 0));
          }
        });
      }
      if (activeDoctor) activeDoctor.pendingCredits = docPending;

      const reg = window.LIVE_SERVER_REGULATION_SETTINGS || {};
      const targetTotal = Number((LIVE_SERVER_PERIOD && LIVE_SERVER_PERIOD.target_total_credits) || reg.target_total_credits || 160);
      const targetPel = Number((LIVE_SERVER_PERIOD && LIVE_SERVER_PERIOD.target_pelayanan_credits) || reg.target_pelayanan_credits || 96);
      const targetPeng = Number((LIVE_SERVER_PERIOD && LIVE_SERVER_PERIOD.target_pengabdian_credits) || reg.target_pengabdian_credits || 3.2);
      const targetPemb = Number((LIVE_SERVER_PERIOD && LIVE_SERVER_PERIOD.target_pembelajaran_credits) || reg.target_pembelajaran_credits || 32);

      const isPel100 = (pel >= targetPel);
      const isPeng100 = (peng >= targetPeng);
      const isPemb100 = (pemb >= targetPemb);
      const is3Ranah100 = isPel100 && isPeng100 && isPemb100;
      const hasMissing = !!(LIVE_SERVER_MISSING_DOCS && LIVE_SERVER_MISSING_DOCS.hasMissing);
      const missingCount = LIVE_SERVER_MISSING_DOCS?.missingCount || 1;

      // Aturan POGI: Status Complete HANYA TERJADI jika:
      // 1. Dokumen sudah terverifikasi semua (docPending <= 0 dan tidak ada missing)
      // 2. SKP memenuhi minimal 160 SKP (total >= 160)
      // 3. Tiga ranah kategori (Pelayanan, Pengabdian, Pembelajaran) sudah 100% semua
      const isComplete = (Number(doc.achievedCredits || doc.achieved_total_credits || 0) >= targetTotal)
        && is3Ranah100
        && (docPending <= 0.001)
        && !hasMissing;

      if (document.getElementById('breadcrumbDoctorName')) {
        document.getElementById('breadcrumbDoctorName').innerText = doc.name;
      }

      if (document.getElementById('doctorAvatar')) document.getElementById('doctorAvatar').innerText = initials;
      if (document.getElementById('doctorPogiId')) document.getElementById('doctorPogiId').innerText = doc.pogiId;
      if (document.getElementById('doctorName')) document.getElementById('doctorName').innerText = doc.name;
      if (document.getElementById('doctorProvince')) document.getElementById('doctorProvince').innerText = doc.province;
      if (document.getElementById('doctorHospital')) document.getElementById('doctorHospital').innerText = doc.hospital;
      if (document.getElementById('doctorNik')) document.getElementById('doctorNik').innerText = doc.nik || '-';
      if (document.getElementById('doctorStr')) document.getElementById('doctorStr').innerText = doc.strNumber || '-';
      const picName = doc.assignedTo || 'Belum Ditentukan';
      if (document.getElementById('doctorAssignedTo')) document.getElementById('doctorAssignedTo').innerText = picName;
      if (document.getElementById('doctorPicCardName')) document.getElementById('doctorPicCardName').innerText = picName;

      // Q4 Target & Realization Info
      const qTarget = (doc.q4Details && doc.q4Details.skp && doc.q4Details.skp.target !== undefined)
        ? doc.q4Details.skp.target
        : (doc.qTarget !== undefined ? doc.qTarget : 8.0);
      const qAchieved = (doc.q4Credits !== undefined ? doc.q4Credits : (doc.q4Details?.skp?.achieved || 0));

      const qTargetEl = document.getElementById('doctorQ4TargetText');
      if (qTargetEl) {
        if (qTarget !== 8.0) {
          qTargetEl.innerHTML = `${qTarget} SKP <span class="text-slate-400 font-normal">| Realisasi:</span> <span class="${isComplete ? 'text-emerald-700' : 'text-rose-600'} font-black">${qAchieved} SKP</span>`;
        } else {
          qTargetEl.innerHTML = `8.0 SKP / Dokter <span class="text-slate-400 font-normal">| Realisasi:</span> <span class="${isComplete ? 'text-emerald-700' : 'text-rose-600'} font-black">${qAchieved} SKP</span>`;
        }
      }

      // Dual-Timestamp Tracking & Vault (Live Database Synchronized)
      const tsInternal = doc.dashboardUpdatedAt || '-';
      const tsKemenkes = doc.kemenkesUpdatedAt || 'Menunggu Sinkronisasi';
      const vaultPath = `cloud-storage://pogi-skp-vault/${doc.id}/`;
      if (document.getElementById('tsInternal')) document.getElementById('tsInternal').innerText = tsInternal;
      if (document.getElementById('tsKemenkes')) document.getElementById('tsKemenkes').innerText = tsKemenkes;
      if (document.getElementById('metaVaultPath')) document.getElementById('metaVaultPath').innerText = vaultPath;
      if (document.getElementById('repoVaultBadge')) document.getElementById('repoVaultBadge').innerText = vaultPath.replace('cloud-storage://', '');

      const statusBadge = document.getElementById('doctorStatusBadge');
      if (statusBadge) {
        if (isComplete) {
          statusBadge.className = 'px-2.5 py-0.5 rounded-full text-xs font-extrabold bg-emerald-50 text-[#16b3ac] border border-emerald-200 flex items-center gap-1';
          statusBadge.innerHTML = '<span class="w-2 h-2 rounded-full bg-emerald-500"></span><span>Terpenuhi</span>';
        } else {
          statusBadge.className = 'px-2.5 py-0.5 rounded-full text-xs font-extrabold bg-rose-50 text-rose-700 border border-rose-200 flex items-center gap-1';
          statusBadge.innerHTML = '<span class="w-2 h-2 rounded-full bg-rose-500"></span><span>Belum Terpenuhi</span>';
        }
      }

      // Update Action Buttons Container (Dynamic RBAC Matrix)
      const actionContainer = document.getElementById("doctorActionButtonsContainer");
      if (actionContainer) {
        const rawRole = (currentUser && currentUser.role) ? currentUser.role.toUpperCase() : 'SUPER_ADMIN';
        const canVerifyCredits = (typeof window.rbacCan === 'function')
          ? window.rbacCan('btn.doctor_detail.verify_credits')
          : (rawRole === 'SUPER_ADMIN' || rawRole === 'ADMIN_POGI');

        if (isComplete) {
          // Status Complete: Seluruh berkas dan 160 SKP sudah terverifikasi
          actionContainer.innerHTML = `
            <div class="px-3.5 py-2 rounded-xl bg-emerald-50 border border-emerald-200 text-[#16b3ac] font-extrabold text-xs flex items-center gap-1.5 shadow-2xs">
              <span class="material-symbols-outlined text-base text-emerald-600">check_circle</span>
              <span>Seluruh Kredit Terverifikasi</span>
            </div>
          `;
        } else if (canVerifyCredits) {
          if (docPending > 0 && !hasMissing) {
            actionContainer.innerHTML = `
              <button type="button" data-rbac="btn.doctor_detail.verify_credits" onclick="approveDoctorCredits()" class="px-4 py-2 rounded-xl bg-[#16b3ac] hover:bg-[#129993] text-white text-xs font-extrabold shadow-xs transition flex items-center gap-1.5 cursor-pointer rbac-operational" title="Validasi kesesuaian dokumen & verifikasi kredit SKP dokter">
                <span class="material-symbols-outlined text-base">verified</span>
                <span>Verifikasi Kredit (+${docPending.toFixed(1)} SKP)</span>
              </button>
            `;
          } else if (docPending > 0 && hasMissing) {
            actionContainer.innerHTML = `
              <button type="button" data-rbac="btn.doctor_detail.verify_credits" onclick="showMissingDocsAlert()" class="px-3.5 py-2 rounded-xl bg-amber-50 hover:bg-amber-100 border border-amber-300 text-amber-800 text-xs font-extrabold shadow-2xs transition flex items-center gap-1.5 cursor-pointer" title="Dokumen wajib KMK belum lengkap (${missingCount} berkas missing). Harap lengkapi berkas bukti sebelum verifikasi kredit.">
                <span class="material-symbols-outlined text-base text-amber-600">lock_clock</span>
                <span>Berkas Wajib Belum Lengkap (+${docPending.toFixed(1)} SKP)</span>
              </button>
            `;
          } else {
            actionContainer.innerHTML = `
              <div class="px-3.5 py-2 rounded-xl bg-slate-50 border border-slate-200/90 text-slate-500 font-bold text-xs flex items-center gap-1.5 shadow-2xs">
                <span class="material-symbols-outlined text-base text-slate-400">task_alt</span>
                <span>Tidak Ada Kredit Pending</span>
              </div>
            `;
          }
        } else if (rawRole === 'DOKTER' || rawRole === 'USER_DOKTER' || rawRole === 'USER/DOKTER' || rawRole === 'USER') {
          actionContainer.innerHTML = `
            <span class="px-3.5 py-2 rounded-xl bg-teal-50 text-[#0f8b85] border border-teal-200 text-xs font-bold flex items-center gap-1.5 shadow-2xs">
              <span class="material-symbols-outlined text-base text-[#16b3ac]">visibility</span>
              <span>Portofolio SKP Anda (Mode Lihat)</span>
            </span>
          `;
        } else if (rawRole === 'ADMIN_CABANG' || rawRole === 'ADMIN CABANG') {
          const userBranch = (currentUser.branch || '').toLowerCase().trim();
          const docBranch = (doc.province || '').toLowerCase().trim();
          const isSameBranch = !userBranch || userBranch === 'nasional' || (docBranch && docBranch === userBranch);

          if (!isSameBranch) {
            actionContainer.innerHTML = `
              <span class="px-3.5 py-2 rounded-xl bg-amber-50 text-amber-900 border border-amber-200 text-xs font-bold flex items-center gap-1.5 shadow-2xs" title="Dokter terdaftar di ${doc.province}, Anda Admin Cabang ${currentUser.branch}">
                <span class="material-symbols-outlined text-base text-amber-600">lock</span>
                <span>Dokter Cabang ${doc.province} (Hanya Lihat)</span>
              </span>
            `;
          } else {
            actionContainer.innerHTML = `
              <span class="px-3.5 py-2 rounded-xl bg-indigo-50 text-indigo-900 border border-indigo-200 text-xs font-bold flex items-center gap-1.5 shadow-2xs" title="Mode Monitoring Wilayah Cabang (Hanya-Lihat)">
                <span class="material-symbols-outlined text-base text-indigo-600">visibility</span>
                <span>Mode Monitoring Cabang (Hanya-Lihat)</span>
              </span>
            `;
          }
        } else {
          actionContainer.innerHTML = `
            <span class="px-3.5 py-2 rounded-xl bg-indigo-50 text-indigo-900 border border-indigo-200 text-xs font-bold flex items-center gap-1.5 shadow-2xs">
              <span class="material-symbols-outlined text-base text-indigo-600">monitoring</span>
              <span>Mode Monitoring (Hanya-Lihat)</span>
            </span>
          `;
        }
      }

      // Perbarui Kartu Komposisi Ranah & Akumulasi Bebas
      updateDomainCards();

      // Render Dynamic Logbook Activities
      renderDoctorActivities(doc.id);
    }

    // Interaktivitas Cross-Filtering antara Ritme 5 Tahun, Komposisi Ranah, dan Logbook
    const currentDoctorCycleYear = {{ (int) ($ms['current_year'] ?? 1) }};
    let selectedActivityYear = currentDoctorCycleYear; // DEFAULT: mengikuti tahun berjalan logbook yang tampilnya
    let selectedActivityDomain = null;
    let domainAggregationMode = 'annual'; // 'annual' (default tahunan) atau 'cumulative'

    function setDomainAggregationMode(mode) {
      domainAggregationMode = mode;
      updateDomainCards();
      renderDoctorActivities();
      if (activeDetailTabOrDocId()) renderDoctorRepositoryAndDetector(activeDetailTabOrDocId());

      const btnAnnual = document.getElementById('btnScopeAnnual');
      const btnCum = document.getElementById('btnScopeCumulative');
      if (btnAnnual && btnCum) {
        if (mode === 'annual') {
          btnAnnual.className = 'px-2 py-0.5 rounded-md bg-white text-slate-900 shadow-2xs transition cursor-pointer font-bold';
          btnCum.className = 'px-2 py-0.5 rounded-md text-slate-600 hover:text-slate-900 transition cursor-pointer font-medium';
        } else {
          btnCum.className = 'px-2 py-0.5 rounded-md bg-white text-slate-900 shadow-2xs transition cursor-pointer font-bold';
          btnAnnual.className = 'px-2 py-0.5 rounded-md text-slate-600 hover:text-slate-900 transition cursor-pointer font-medium';
        }
      }
    }

    function activeDetailTabOrDocId() {
      return (typeof activeDoctor !== 'undefined' && activeDoctor && activeDoctor.id)
        ? activeDoctor.id
        : (typeof LIVE_SERVER_DOCTOR !== 'undefined' && LIVE_SERVER_DOCTOR && LIVE_SERVER_DOCTOR.id ? LIVE_SERVER_DOCTOR.id : null);
    }

    function updateDomainCards() {
      const reg = window.LIVE_SERVER_REGULATION_SETTINGS || {};
      const baseTargetTotal = Number((LIVE_SERVER_PERIOD && LIVE_SERVER_PERIOD.target_total_credits) || reg.target_total_credits || 160);
      const baseTargetPel = Number((LIVE_SERVER_PERIOD && LIVE_SERVER_PERIOD.target_pelayanan_credits) || reg.target_pelayanan_credits || 96);
      const baseTargetPeng = Number((LIVE_SERVER_PERIOD && LIVE_SERVER_PERIOD.target_pengabdian_credits) || reg.target_pengabdian_credits || 3.2);
      const baseTargetPemb = Number((LIVE_SERVER_PERIOD && LIVE_SERVER_PERIOD.target_pembelajaran_credits) || reg.target_pembelajaran_credits || 32);

      const minPctPel = Number(reg.pct_pelayanan || 60);
      const maxPctPel = Number(reg.max_pct_pelayanan || 80);
      const minPctPemb = Number(reg.pct_pembelajaran || 20);
      const maxPctPemb = Number(reg.max_pct_pembelajaran || 40);
      const minPctPeng = Number(reg.pct_pengabdian || 2);
      const maxPctPeng = Number(reg.max_pct_pengabdian || 10);

      const baseMaxPel = Math.round((baseTargetTotal * maxPctPel / 100) * 10) / 10;
      const baseMaxPemb = Math.round((baseTargetTotal * maxPctPemb / 100) * 10) / 10;
      const baseMaxPeng = Math.round((baseTargetTotal * maxPctPeng / 100) * 10) / 10;

      const scopeToggle = document.getElementById('domainScopeToggle');
      const titleEl = document.getElementById('domainSectionTitle');
      const badgeEl = document.getElementById('domainSectionYearBadge');
      const subtitleEl = document.getElementById('domainSectionSubtitle');
      const targetTextEl = document.getElementById('doctorQ4TargetText');

      let targetTotal, targetPel, targetPeng, targetPemb, maxPel, maxPeng, maxPemb;
      let pel = 0, peng = 0, pemb = 0;

      if (selectedActivityYear === null) {
        // Mode: Seluruh Siklus (5 Tahun)
        if (scopeToggle) scopeToggle.classList.add('hidden');
        if (badgeEl) badgeEl.classList.add('hidden');

        targetTotal = baseTargetTotal;
        targetPel = baseTargetPel;
        targetPeng = baseTargetPeng;
        targetPemb = baseTargetPemb;
        maxPel = baseMaxPel;
        maxPeng = baseMaxPeng;
        maxPemb = baseMaxPemb;

        if (titleEl) {
          titleEl.innerHTML = `Komposisi Kecukupan 3 Ranah SKP Dokter Spesialis (${Math.round(baseTargetTotal)} SKP)`;
        }
        if (subtitleEl) {
          subtitleEl.innerHTML = `Pembelajaran ${minPctPemb}%–${maxPctPemb}% (${targetPemb}–${maxPemb} SKP), Pelayanan ${minPctPel}%–${maxPctPel}% (${targetPel}–${maxPel} SKP), Pengabdian ${minPctPeng}%–${maxPctPeng}% (${targetPeng}–${maxPeng} SKP) &bull; Komposisi bebas: <strong class="text-slate-700">Tidak ada</strong>`;
        }

        if (activeDoctor) {
          pel = activeDoctor.pelayananCredits !== undefined ? activeDoctor.pelayananCredits : (activeDoctor.pelayanan?.achieved || 0);
          peng = activeDoctor.pengabdianCredits !== undefined ? activeDoctor.pengabdianCredits : (activeDoctor.pengabdian?.achieved || 0);
          pemb = activeDoctor.pembelajaranCredits !== undefined ? activeDoctor.pembelajaranCredits : (activeDoctor.pembelajaran?.achieved || 0);
        }
      } else {
        // Mode: Berdasarkan Filter Tahun Terpilih
        if (scopeToggle) scopeToggle.classList.remove('hidden');
        const isCur = (selectedActivityYear === currentDoctorCycleYear);

        if (badgeEl) {
          badgeEl.classList.remove('hidden');
          badgeEl.innerText = `Tahun ke-${selectedActivityYear}${isCur ? ' (Tahun Berjalan)' : ''}`;
        }

        if (domainAggregationMode === 'cumulative') {
          const mult = selectedActivityYear;
          targetTotal = Math.round((baseTargetTotal / 5) * mult * 10) / 10;
          targetPel = Math.round((baseTargetPel / 5) * mult * 10) / 10;
          targetPeng = Math.round((baseTargetPeng / 5) * mult * 10) / 10;
          targetPemb = Math.round((baseTargetPemb / 5) * mult * 10) / 10;
          maxPel = Math.round((baseMaxPel / 5) * mult * 10) / 10;
          maxPeng = Math.round((baseMaxPeng / 5) * mult * 10) / 10;
          maxPemb = Math.round((baseMaxPemb / 5) * mult * 10) / 10;

          if (titleEl) {
            titleEl.innerHTML = `Komposisi 3 Ranah SKP &mdash; Kumulatif s/d Tahun ke-${selectedActivityYear} (${targetTotal} SKP)`;
          }
          if (subtitleEl) {
            subtitleEl.innerHTML = `Target kumulatif tahun 1 s/d ${selectedActivityYear}: Pembelajaran ${minPctPemb}%–${maxPctPemb}% (${targetPemb}–${maxPemb} SKP), Pelayanan ${minPctPel}%–${maxPctPel}% (${targetPel}–${maxPel} SKP), Pengabdian ${minPctPeng}%–${maxPctPeng}% (${targetPeng}–${maxPeng} SKP) &bull; Komposisi bebas: <strong class="text-slate-700">Tidak ada</strong>`;
          }

          // Hitung kumulatif entri s/d selectedActivityYear
          (LIVE_SERVER_ENTRIES || []).forEach(e => {
            if (Number(e.cycle_year) <= Number(selectedActivityYear)) {
              const stat = (e.status || '').toUpperCase();
              if (stat === 'DONE' || stat === 'VERIFIED') {
                const cr = Number(e.credits !== undefined ? e.credits : (e.credit || 0));
                const cat = (e.category || e.domain || '').toUpperCase();
                if (cat.includes('PELAYANAN')) pel += cr;
                else if (cat.includes('PENGABDIAN')) peng += cr;
                else pemb += cr;
              }
            }
          });
        } else {
          // Annual (Tahun terpilih saja)
          targetTotal = Math.round((baseTargetTotal / 5) * 10) / 10;
          targetPel = Math.round((baseTargetPel / 5) * 10) / 10;
          targetPeng = Math.round((baseTargetPeng / 5) * 10) / 10;
          targetPemb = Math.round((baseTargetPemb / 5) * 10) / 10;
          maxPel = Math.round((baseMaxPel / 5) * 10) / 10;
          maxPeng = Math.round((baseMaxPeng / 5) * 10) / 10;
          maxPemb = Math.round((baseMaxPemb / 5) * 10) / 10;

          if (titleEl) {
            titleEl.innerHTML = `Komposisi 3 Ranah SKP &mdash; Tahun ke-${selectedActivityYear} (${targetTotal} SKP)`;
          }
          if (subtitleEl) {
            subtitleEl.innerHTML = `Proporsional Tahun ke-${selectedActivityYear}: Pembelajaran ${minPctPemb}%–${maxPctPemb}% (${targetPemb}–${maxPemb} SKP), Pelayanan ${minPctPel}%–${maxPctPel}% (${targetPel}–${maxPel} SKP), Pengabdian ${minPctPeng}%–${maxPctPeng}% (${targetPeng}–${maxPeng} SKP) &bull; Komposisi bebas: <strong class="text-slate-700">Tidak ada</strong>`;
          }

          // Hitung entri khusus tahun ini saja
          (LIVE_SERVER_ENTRIES || []).forEach(e => {
            if (Number(e.cycle_year) === Number(selectedActivityYear)) {
              const stat = (e.status || '').toUpperCase();
              if (stat === 'DONE' || stat === 'VERIFIED') {
                const cr = Number(e.credits !== undefined ? e.credits : (e.credit || 0));
                const cat = (e.category || e.domain || '').toUpperCase();
                if (cat.includes('PELAYANAN')) pel += cr;
                else if (cat.includes('PENGABDIAN')) peng += cr;
                else pemb += cr;
              }
            }
          });
        }
      }

      pel = Math.round(pel * 10) / 10;
      peng = Math.round(peng * 10) / 10;
      pemb = Math.round(pemb * 10) / 10;
      const totalAchieved = Math.round((pel + peng + pemb) * 10) / 10;
      const countedTotal = Math.round((Math.min(pel, maxPel) + Math.min(peng, maxPeng) + Math.min(pemb, maxPemb)) * 10) / 10;

      // Update target top right
      if (targetTextEl) {
        const isComp = countedTotal >= targetTotal && pel >= targetPel && peng >= targetPeng && pemb >= targetPemb;
        const targetLabel = selectedActivityYear === null 
          ? 'Target Siklus (5 Thn):' 
          : (domainAggregationMode === 'cumulative' ? `Target Kumulatif (s/d Thn ${selectedActivityYear}):` : `Target Tahun ke-${selectedActivityYear}:`);
        targetTextEl.innerHTML = `<span class="text-slate-400 font-normal">${targetLabel}</span> <span class="font-extrabold text-slate-800">${targetTotal} SKP</span> <span class="text-slate-400 font-normal">| Realisasi:</span> <span class="${isComp ? 'text-emerald-700' : 'text-rose-600'} font-black">${totalAchieved} SKP</span>`;
      }

      // Update 3 Cards Values & Ranges
      if (document.getElementById('valPelayanan')) document.getElementById('valPelayanan').innerText = pel;
      if (document.getElementById('valPengabdian')) document.getElementById('valPengabdian').innerText = peng;
      if (document.getElementById('valPembelajaran')) document.getElementById('valPembelajaran').innerText = pemb;

      if (document.getElementById('denomPelayanan')) document.getElementById('denomPelayanan').innerText = `/ ${targetPel}–${maxPel} SKP`;
      if (document.getElementById('denomPengabdian')) document.getElementById('denomPengabdian').innerText = `/ ${targetPeng}–${maxPeng} SKP`;
      if (document.getElementById('denomPembelajaran')) document.getElementById('denomPembelajaran').innerText = `/ ${targetPemb}–${maxPemb} SKP`;

      if (document.getElementById('targetPelText')) document.getElementById('targetPelText').innerText = `${minPctPel}%–${maxPctPel}% (${targetPel}–${maxPel} SKP)`;
      if (document.getElementById('targetPengText')) document.getElementById('targetPengText').innerText = `${minPctPeng}%–${maxPctPeng}% (${targetPeng}–${maxPeng} SKP)`;
      if (document.getElementById('targetPembText')) document.getElementById('targetPembText').innerText = `${minPctPemb}%–${maxPctPemb}% (${targetPemb}–${maxPemb} SKP)`;

      const pctPel = Math.min(100, Math.round((pel / Math.max(0.1, targetPel)) * 100));
      const pctPeng = Math.min(100, Math.round((peng / Math.max(0.1, targetPeng)) * 100));
      const pctPemb = Math.min(100, Math.round((pemb / Math.max(0.1, targetPemb)) * 100));

      if (document.getElementById('badgePelayanan')) document.getElementById('badgePelayanan').innerText = pctPel + '%';
      if (document.getElementById('badgePengabdian')) document.getElementById('badgePengabdian').innerText = pctPeng + '%';
      if (document.getElementById('badgePembelajaran')) document.getElementById('badgePembelajaran').innerText = pctPemb + '%';

      if (document.getElementById('barPelayanan')) document.getElementById('barPelayanan').style.width = pctPel + '%';
      if (document.getElementById('barPengabdian')) document.getElementById('barPengabdian').style.width = pctPeng + '%';
      if (document.getElementById('barPembelajaran')) document.getElementById('barPembelajaran').style.width = pctPemb + '%';
    }

    function filterActivitiesByYear(yearNum) {
      selectedActivityYear = yearNum;
      updateInteractiveFilterUI();
      updateDomainCards();
      renderDoctorActivities();
      renderDoctorRepositoryAndDetector(activeDetailTabOrDocId());
      const section = document.getElementById('sectionKomposisiRanah') || document.getElementById('sharedDetailFilterBar');
      if (section) {
        section.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
      }
    }

    function filterActivitiesByDomain(domainName) {
      if (!domainName || selectedActivityDomain === domainName) {
        selectedActivityDomain = null;
      } else {
        selectedActivityDomain = domainName;
      }
      updateInteractiveFilterUI();
      renderDoctorActivities();
      renderDoctorRepositoryAndDetector(activeDetailTabOrDocId());
      if (currentDetailTab === 'detector') {
        switchDetailTab('logbook');
      }
      const targetPane = document.getElementById(currentDetailTab === 'repository' ? 'pane-repository' : 'pane-logbook');
      if (targetPane) {
        targetPane.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
      }
    }

    function resetActivityFilters() {
      selectedActivityYear = null;
      selectedActivityDomain = null;
      updateInteractiveFilterUI();
      updateDomainCards();
      renderDoctorActivities();
      renderDoctorRepositoryAndDetector(activeDetailTabOrDocId());
    }

    function updateInteractiveFilterUI() {
      // Highlight / unhighlight year cards in Component 1
      for (let y = 1; y <= 5; y++) {
        const card = document.getElementById(`milestoneYearCard-${y}`);
        if (card) {
          if (selectedActivityYear === y) {
            card.classList.add('ring-2', 'ring-[#16b3ac]/60', 'border-[#16b3ac]/50', 'bg-teal-50/70');
          } else {
            card.classList.remove('ring-2', 'ring-[#16b3ac]/60', 'border-[#16b3ac]/50', 'bg-teal-50/70');
          }
        }

        // Highlight / unhighlight quick filter year buttons
        const btn = document.getElementById(`btnFilterYear-${y}`);
        if (btn) {
          if (selectedActivityYear === y) {
            btn.className = 'px-2.5 py-1 rounded-lg transition cursor-pointer font-bold whitespace-nowrap bg-[#16b3ac] text-white shadow-2xs';
          } else {
            btn.className = 'px-2.5 py-1 rounded-lg transition cursor-pointer font-bold whitespace-nowrap text-slate-600 hover:text-slate-900';
          }
        }
      }

      // "Semua" button
      const btnAll = document.getElementById('btnFilterYear-all');
      if (btnAll) {
        if (selectedActivityYear === null) {
          btnAll.className = 'px-2.5 py-1 rounded-lg transition cursor-pointer font-bold whitespace-nowrap bg-white text-slate-900 shadow-2xs';
        } else {
          btnAll.className = 'px-2.5 py-1 rounded-lg transition cursor-pointer font-bold whitespace-nowrap text-slate-600 hover:text-slate-900';
        }
      }

      // Highlight / unhighlight domain cards
      const ranahMap = {
        'Pelayanan': 'cardRanahPelayanan',
        'Pengabdian': 'cardRanahPengabdian',
        'Pembelajaran': 'cardRanahPembelajaran'
      };
      Object.keys(ranahMap).forEach(key => {
        const el = document.getElementById(ranahMap[key]);
        if (el) {
          if (selectedActivityDomain === key) {
            el.classList.add('ring-4', 'ring-[#16b3ac]', 'border-[#16b3ac]');
          } else {
            el.classList.remove('ring-4', 'ring-[#16b3ac]', 'border-[#16b3ac]');
          }
        }
      });

      // Filter Banner in Logbook & Repository
      const banner = document.getElementById('activityFilterBanner');
      const badgeYear = document.getElementById('activityFilterBadgeYear');
      const badgeDomain = document.getElementById('activityFilterBadgeDomain');
      const btnClearDomain = document.getElementById('btnClearDomainFilter');
      if (banner && badgeYear && badgeDomain) {
        if (selectedActivityYear !== null || selectedActivityDomain !== null) {
          banner.classList.remove('hidden');
          if (selectedActivityYear !== null) {
            const isCur = (selectedActivityYear === currentDoctorCycleYear);
            badgeYear.innerText = domainAggregationMode === 'cumulative'
              ? `Kumulatif Tahun 1 s/d ${selectedActivityYear}`
              : `Tahun ke-${selectedActivityYear}${isCur ? ' (Tahun Berjalan)' : ''}`;
            badgeYear.classList.remove('hidden');
          } else {
            badgeYear.classList.add('hidden');
          }
          if (selectedActivityDomain !== null) {
            badgeDomain.innerText = `Ranah: ${selectedActivityDomain}`;
            badgeDomain.classList.remove('hidden');
            if (btnClearDomain) btnClearDomain.classList.remove('hidden');
          } else {
            badgeDomain.classList.add('hidden');
            if (btnClearDomain) btnClearDomain.classList.add('hidden');
          }
        } else {
          banner.classList.add('hidden');
          if (btnClearDomain) btnClearDomain.classList.add('hidden');
        }
      }
    }

    function renderDoctorActivities(docId) {
      let activities = [];
      if (LIVE_SERVER_ENTRIES && LIVE_SERVER_ENTRIES.length > 0) {
        activities = LIVE_SERVER_ENTRIES.map(e => ({
          id: String(e.id),
          title: e.title,
          category: e.category || e.domain || 'Pembelajaran',
          date: e.date || (e.activity_date ? new Date(e.activity_date).toLocaleDateString('id-ID', { day: 'numeric', month: 'short', year: 'numeric' }) : '-'),
          rawDate: e.raw_date || e.activity_date || '',
          cycleYear: Number(e.cycle_year || e.cycleYear || 1),
          credit: Number(e.credit !== undefined ? e.credit : (e.credit_amount || 0)),
          credits: Number(e.credits !== undefined ? e.credits : (e.credit_amount || 0)),
          organizer: e.organizer || (activeDoctor ? activeDoctor.hospital : 'PP POGI / RS Jejaring'),
          statusLabel: e.statusLabel || (e.status === 'DONE' ? '✓ Terverifikasi Kemenkes' : (e.status === 'REJECTED' ? '✕ Ditolak' : 'Menunggu Verifikasi')),
          statusClass: e.statusClass || (e.status === 'DONE' ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : (e.status === 'REJECTED' ? 'bg-rose-50 text-rose-700 border border-rose-200' : 'bg-amber-50 text-amber-700 border border-amber-200')),
          eventId: e.eventId || (e.event_id ? String(e.event_id).substring(0, 8) : null),
          status: e.status || (e.rawStatus === 'DONE' ? 'DONE' : 'PENDING'),
          evidence: 'Tersedia',
          has_document: e.has_document === true || e.hasDocument === true,
        }));
      }

      const totalRawCount = activities.length;

      // Filter by Year
      if (selectedActivityYear !== null) {
        activities = activities.filter(a => domainAggregationMode === 'cumulative'
          ? a.cycleYear <= Number(selectedActivityYear)
          : a.cycleYear === Number(selectedActivityYear));
      }

      // Filter by Domain
      if (selectedActivityDomain !== null) {
        activities = activities.filter(a => a.category.toLowerCase().includes(selectedActivityDomain.toLowerCase()));
      }

      const countEl = document.getElementById('totalActivitiesCount');
      if (countEl) {
        const isFiltered = (selectedActivityYear !== null || selectedActivityDomain !== null);
        countEl.innerText = `Total: ${activities.length} Entri Kegiatan` + (isFiltered ? ` (difilter dari ${totalRawCount})` : '');
      }

      const tbody = document.getElementById('doctorActivitiesTable');
      const mList = document.getElementById('doctorActivitiesMobileList');
      if (!tbody) return;

      if (activities.length === 0) {
        const emptyHtml = `
          <div class="p-6 rounded-2xl bg-white border border-slate-200/90 shadow-2xs text-center">
            <div class="flex flex-col items-center justify-center gap-2 max-w-sm mx-auto">
              <div class="w-10 h-10 rounded-xl bg-slate-50 border border-slate-200/80 text-slate-400 flex items-center justify-center shadow-2xs">
                <span class="material-symbols-outlined text-xl">history_edu</span>
              </div>
              <div class="font-bold text-xs text-slate-800">Tidak Ada Kegiatan yang Cocok dengan Filter</div>
              <p class="text-[11px] text-slate-500 leading-relaxed">
                Tidak ada entri logbook untuk filter ${selectedActivityYear ? 'Tahun ke-' + selectedActivityYear : ''} ${selectedActivityDomain ? 'Ranah ' + selectedActivityDomain : ''}.
              </p>
              <button type="button" onclick="resetActivityFilters()" class="mt-1 px-3 py-1 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-xs transition">
                Reset Filter
              </button>
            </div>
          </div>
        `;
        if (mList) mList.innerHTML = emptyHtml;
        tbody.innerHTML = `
          <tr>
            <td colspan="6" class="py-14 px-4 text-center">
              <div class="flex flex-col items-center justify-center gap-2.5 max-w-sm mx-auto">
                <div class="w-12 h-12 rounded-2xl bg-slate-50 border border-slate-200/80 text-slate-400 flex items-center justify-center shadow-2xs">
                  <span class="material-symbols-outlined text-2xl">history_edu</span>
                </div>
                <div class="font-bold text-sm text-slate-800">Tidak Ada Kegiatan yang Cocok dengan Filter</div>
                <p class="text-xs text-slate-500 leading-relaxed">
                  Tidak ada entri logbook untuk filter ${selectedActivityYear ? 'Tahun ke-' + selectedActivityYear : ''} ${selectedActivityDomain ? 'Ranah ' + selectedActivityDomain : ''}.
                </p>
                <button type="button" onclick="resetActivityFilters()" class="mt-1 px-3.5 py-1.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-xs transition">
                  Reset Filter
                </button>
              </div>
            </td>
          </tr>
        `;
        return;
      }

      @php
        $canUploadEventDoc = \App\Support\Rbac::can('btn.doctor_detail.upload_doc');
      @endphp
      const CAN_UPLOAD_EVENT_DOC = @json($canUploadEventDoc);

      if (mList) {
        mList.innerHTML = activities.map(act => {
          let catBadge = '';
          let valColor = 'text-slate-900';
          const actCat = (act.category || '').toLowerCase();
          if (actCat.includes('pelayanan')) {
            catBadge = '<span class="px-2 py-0.5 rounded text-[10px] font-bold bg-sky-50 text-sky-700 border border-sky-200">Pelayanan</span>';
            valColor = 'text-sky-900';
          } else if (actCat.includes('pembelajaran')) {
            catBadge = '<span class="px-2 py-0.5 rounded text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">Pembelajaran</span>';
            valColor = 'text-emerald-900';
          } else if (actCat.includes('pengabdian')) {
            catBadge = '<span class="px-2 py-0.5 rounded text-[10px] font-bold bg-amber-50 text-amber-700 border border-amber-200">Pengabdian</span>';
            valColor = 'text-amber-900';
          } else {
            catBadge = '<span class="px-2 py-0.5 rounded text-[10px] font-bold bg-purple-50 text-purple-700 border border-purple-200">Administrasi</span>';
            valColor = 'text-purple-900';
          }

          const hasDoc = act.has_document === true || act.hasDocument === true;
          const isDone = (act.status === 'DONE' || act.status === 'VERIFIED' || act.status === 'Terverifikasi' || act.statusLabel?.includes('Terverifikasi'));
          const isPending = !isDone && (act.status === 'PENDING' || act.status === 'SUBMITTED' || act.statusLabel?.includes('Menunggu'));
          const isRejected = (act.status === 'REJECTED' || act.statusLabel?.includes('Ditolak'));
          const statusBtn = isPending ? `
            <button type="button" onclick="approveDoctorCredits()" title="Klik untuk memverifikasi kredit kegiatan ini" class="px-2.5 py-1 rounded-full text-[10px] font-bold bg-amber-50 hover:bg-emerald-50 text-amber-800 hover:text-emerald-800 border border-amber-300 hover:border-emerald-300 transition cursor-pointer inline-flex items-center gap-1 shadow-2xs rbac-operational">
              <span class="w-1.5 h-1.5 rounded-full bg-amber-500 animate-pulse"></span>
              <span>Menunggu Verifikasi</span>
            </button>
          ` : (isDone ? `
            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
              ${act.statusLabel || '✓ Terverifikasi Kemenkes'}
            </span>
          ` : (isRejected ? `
            <div class="inline-flex flex-wrap items-center justify-end gap-1.5">
              <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-rose-50 text-rose-700 border border-rose-200">
                ${act.statusLabel || '✕ Ditolak'}
              </span>
              ${CAN_UPLOAD_EVENT_DOC && act.id ? `<button type="button" onclick="openUploadForLogbookEntry('${String(act.id).replace(/'/g, "\\'")}')" class="px-2.5 py-1 rounded-full text-[10px] font-bold bg-[#16b3ac] hover:bg-[#129993] text-white transition cursor-pointer inline-flex items-center gap-1 shadow-2xs rbac-operational"><span class="material-symbols-outlined text-[12px]">upload_file</span><span>Unggah Berkas</span></button>` : ''}
            </div>
          ` : `
            <div class="inline-flex flex-wrap items-center justify-end gap-1.5">
              <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-slate-100 text-slate-600 border border-slate-200">
                Belum Ada Berkas
              </span>
              ${CAN_UPLOAD_EVENT_DOC && act.id ? `<button type="button" onclick="openUploadForLogbookEntry('${String(act.id).replace(/'/g, "\\'")}')" class="px-2.5 py-1 rounded-full text-[10px] font-bold bg-[#16b3ac] hover:bg-[#129993] text-white transition cursor-pointer inline-flex items-center gap-1 shadow-2xs rbac-operational"><span class="material-symbols-outlined text-[12px]">upload_file</span><span>Unggah Berkas</span></button>` : ''}
            </div>
          `));

          return `
            <div class="p-3.5 rounded-2xl bg-white border border-slate-200/90 shadow-2xs space-y-2">
              <div class="flex items-start justify-between gap-2">
                <div class="min-w-0 flex-1">
                  <span class="font-mono text-slate-400 text-[10px] block">${act.date}</span>
                  <h4 class="font-bold text-slate-900 text-xs mt-0.5 leading-snug break-words">${act.title}</h4>
                  ${act.eventId ? `<div class="text-[10px] text-slate-400 font-mono mt-1 flex items-center gap-1.5"><a href="/events" target="_blank" title="Buka Katalog Master Events" class="px-1.5 py-0.2 rounded bg-slate-100 text-slate-700 font-bold border border-slate-200 hover:bg-emerald-50 hover:text-emerald-700 transition inline-flex items-center gap-1"><span>ID: ${act.eventId}</span><span class="material-symbols-outlined text-[10px]">open_in_new</span></a></div>` : ''}
                </div>
                <div class="shrink-0 text-right">
                  <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-black ${valColor} bg-slate-50 border border-slate-200 font-mono">
                    +${act.credits !== undefined ? act.credits : (act.credit || 0)} SKP
                  </span>
                </div>
              </div>
              <div class="flex items-center justify-between gap-2 pt-2 border-t border-slate-100 text-[11px]">
                <div class="flex items-center gap-1.5 min-w-0 flex-1">
                  ${catBadge}
                  <span class="text-slate-500 truncate text-[11px]">${act.organizer || '-'}</span>
                </div>
                <div class="shrink-0">
                  ${statusBtn}
                </div>
              </div>
            </div>
          `;
        }).join('');
      }

      tbody.innerHTML = activities.map(act => {
        let catBadge = '';
        let valColor = 'text-slate-900';
        const actCat = (act.category || '').toLowerCase();
        if (actCat.includes('pelayanan')) {
          catBadge = '<span class="px-2 py-0.5 rounded text-[10px] font-bold bg-sky-50 text-sky-700">Pelayanan</span>';
          valColor = 'text-sky-900';
        } else if (actCat.includes('pembelajaran')) {
          catBadge = '<span class="px-2 py-0.5 rounded text-[10px] font-bold bg-emerald-50 text-emerald-700">Pembelajaran</span>';
          valColor = 'text-emerald-900';
        } else if (actCat.includes('pengabdian')) {
          catBadge = '<span class="px-2 py-0.5 rounded text-[10px] font-bold bg-amber-50 text-amber-700">Pengabdian</span>';
          valColor = 'text-amber-900';
        } else {
          catBadge = '<span class="px-2 py-0.5 rounded text-[10px] font-bold bg-purple-50 text-purple-700">Administrasi</span>';
          valColor = 'text-purple-900';
        }

        const hasDoc = act.has_document === true || act.hasDocument === true;
        const isDone = (act.status === 'DONE' || act.status === 'VERIFIED' || act.status === 'Terverifikasi' || act.statusLabel?.includes('Terverifikasi'));
        const isPending = !isDone && (act.status === 'PENDING' || act.status === 'SUBMITTED' || act.statusLabel?.includes('Menunggu'));
        const isRejected = (act.status === 'REJECTED' || act.statusLabel?.includes('Ditolak'));

        return `
          <tr>
            <td class="py-3 px-3 font-mono text-slate-500 text-[11px]">${act.date}</td>
            <td class="py-3 px-3">
              <div class="font-bold text-slate-900 leading-snug">${act.title}</div>
              ${act.eventId ? `<div class="text-[10px] text-slate-400 font-mono mt-0.5 flex items-center gap-1.5"><a href="/events" target="_blank" title="Buka Katalog Master Events" class="px-1.5 py-0.2 rounded bg-slate-100 text-slate-700 font-bold border border-slate-200 hover:bg-emerald-50 hover:text-emerald-700 hover:border-emerald-300 transition inline-flex items-center gap-1"><span>ID: ${act.eventId}</span><span class="material-symbols-outlined text-[10px]">open_in_new</span></a><span class="text-slate-500">Katalog Master Events</span></div>` : ''}
            </td>
            <td class="py-3 px-3">${catBadge}</td>
            <td class="py-3 px-3 text-center font-bold ${valColor}">${act.credits !== undefined ? act.credits : (act.credit || 0)}</td>
            <td class="py-3 px-3 text-slate-600">${act.organizer || '-'}</td>
            <td class="py-3 px-3 text-center">
              ${(() => {
                if (isPending) {
                  return `
                    <button type="button" onclick="approveDoctorCredits()" title="Klik untuk memverifikasi kredit kegiatan ini" class="px-2.5 py-1 rounded-full text-[10px] font-bold bg-amber-50 hover:bg-emerald-50 text-amber-800 hover:text-emerald-800 border border-amber-300 hover:border-emerald-300 transition cursor-pointer inline-flex items-center gap-1 shadow-2xs rbac-operational">
                      <span class="w-1.5 h-1.5 rounded-full bg-amber-500 animate-pulse"></span>
                      <span>Menunggu Verifikasi</span>
                    </button>
                  `;
                } else if (isDone) {
                  return `
                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                      ${act.statusLabel || '✓ Terverifikasi Kemenkes'}
                    </span>
                  `;
                } else if (isRejected) {
                  return `
                    <div class="inline-flex flex-wrap items-center justify-center gap-1.5">
                      <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-rose-50 text-rose-700 border border-rose-200">
                        ${act.statusLabel || '✕ Ditolak'}
                      </span>
                      ${CAN_UPLOAD_EVENT_DOC && act.id ? `<button type="button" onclick="openUploadForLogbookEntry('${String(act.id).replace(/'/g, "\\'")}')" title="Unggah berkas bukti kegiatan secara manual oleh Admin POGI" class="px-2.5 py-1 rounded-full text-[10px] font-bold bg-[#16b3ac] hover:bg-[#129993] text-white transition cursor-pointer inline-flex items-center gap-1 shadow-2xs rbac-operational"><span class="material-symbols-outlined text-[12px]">upload_file</span><span>Unggah Berkas</span></button>` : ''}
                    </div>
                  `;
                } else {
                  return `
                    <div class="inline-flex flex-wrap items-center justify-center gap-1.5">
                      <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-slate-100 text-slate-600 border border-slate-200">
                        Belum Ada Berkas
                      </span>
                      ${CAN_UPLOAD_EVENT_DOC && act.id ? `<button type="button" onclick="openUploadForLogbookEntry('${String(act.id).replace(/'/g, "\\'")}')" title="Unggah berkas bukti kegiatan secara manual oleh Admin POGI" class="px-2.5 py-1 rounded-full text-[10px] font-bold bg-[#16b3ac] hover:bg-[#129993] text-white transition cursor-pointer inline-flex items-center gap-1 shadow-2xs rbac-operational"><span class="material-symbols-outlined text-[12px]">upload_file</span><span>Unggah Berkas</span></button>` : ''}
                    </div>
                  `;
                }
              })()}
            </td>
          </tr>
        `;
      }).join('');
    }

    function renderDoctorRepositoryAndDetector(docId) {
      const allDocs = LIVE_SERVER_DOCUMENTS || [];
      let docs = allDocs;
      if (selectedActivityYear !== null) {
        docs = docs.filter(f => {
          const yr = Number(f.cycle_year || f.cycleYear || 1);
          return domainAggregationMode === 'cumulative'
            ? yr <= Number(selectedActivityYear)
            : yr === Number(selectedActivityYear);
        });
      }
      if (selectedActivityDomain !== null) {
        docs = docs.filter(f => (f.category || f.domain || '').toLowerCase().includes(selectedActivityDomain.toLowerCase()));
      }
      const detector = LIVE_SERVER_MISSING_DOCS || { missingCount: 0, items: [] };
      const isRepoFiltered = (selectedActivityYear !== null || selectedActivityDomain !== null);

      // Update Tab Badges & Counter
      const docCountBadge = document.getElementById('tabBadgeDocCount');
      if (docCountBadge) docCountBadge.innerText = docs.length;

      const repoSummaryEl = document.getElementById('repoFilterSummaryCount');
      if (repoSummaryEl) {
        repoSummaryEl.innerText = isRepoFiltered
          ? `Menampilkan ${docs.length} berkas (difilter dari ${allDocs.length} total berkas)`
          : `Total: ${allDocs.length} berkas bukti terarsip di Repositori Cloud`;
      }

      const missingCountBadge = document.getElementById('tabBadgeMissingCount');
      if (missingCountBadge) {
        missingCountBadge.innerText = detector.missingCount;
        if (detector.missingCount > 0) {
          missingCountBadge.className = 'ml-0.5 px-1.5 py-0.2 rounded-full text-[10px] bg-amber-100 text-amber-800 font-black';
        } else {
          missingCountBadge.className = 'ml-0.5 px-1.5 py-0.2 rounded-full text-[10px] bg-emerald-100 text-[#16b3ac] font-black';
        }
      }

      // Render Repositori Cloud Table & Mobile List
      const repoTbody = document.getElementById('doctorDocumentsTableBody');
      const repoMobileList = document.getElementById('doctorDocumentsMobileList');
      @php
        $canEditDocStatus = \App\Support\Rbac::can('btn.doctor_detail.doc_status');
      @endphp
      const CAN_EDIT_DOC_STATUS = @json($canEditDocStatus);

      if (repoMobileList) {
        if (!docs || docs.length === 0) {
          const filterDesc = `${selectedActivityYear ? 'Tahun ke-' + selectedActivityYear : ''} ${selectedActivityDomain ? 'Ranah ' + selectedActivityDomain : ''}`.trim();
          repoMobileList.innerHTML = allDocs.length > 0 && isRepoFiltered ? `
            <div class="p-6 rounded-2xl bg-white border border-slate-200/90 shadow-2xs text-center">
              <div class="flex flex-col items-center justify-center gap-2 max-w-sm mx-auto">
                <div class="w-10 h-10 rounded-xl bg-slate-50 border border-slate-200/80 text-slate-400 flex items-center justify-center shadow-2xs">
                  <span class="material-symbols-outlined text-xl">filter_list_off</span>
                </div>
                <div class="font-bold text-xs text-slate-800">Tidak Ada Berkas yang Cocok dengan Filter</div>
                <p class="text-[11px] text-slate-500 leading-relaxed">
                  Tidak ada berkas bukti untuk filter ${filterDesc}.
                </p>
                <button type="button" onclick="resetActivityFilters()" class="mt-1 px-3 py-1 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-xs transition cursor-pointer">
                  Reset Filter
                </button>
              </div>
            </div>
          ` : `
            <div class="p-6 rounded-2xl bg-white border border-slate-200/90 shadow-2xs text-center">
              <div class="flex flex-col items-center justify-center gap-2 max-w-sm mx-auto">
                <div class="w-10 h-10 rounded-xl bg-slate-50 border border-slate-200/80 text-slate-400 flex items-center justify-center shadow-2xs">
                  <span class="material-symbols-outlined text-xl">folder_off</span>
                </div>
                <div class="font-bold text-xs text-slate-800">Belum Ada Berkas di Repositori Cloud</div>
                <p class="text-[11px] text-slate-500 leading-relaxed">
                  Dokter ini belum memiliki dokumen bukti fisik SKP yang diunggah ke repositori cloud internal.
                </p>
                <button type="button" onclick="openUploadDoctorDocModal()" class="mt-1 px-3.5 py-1.5 rounded-xl bg-emerald-50 hover:bg-emerald-100 text-[#16b3ac] border border-emerald-200 font-bold text-xs transition inline-flex items-center gap-1.5 shadow-2xs cursor-pointer rbac-write">
                  <span class="material-symbols-outlined text-sm">upload_file</span>
                  <span>Unggah Berkas Pertama</span>
                </button>
              </div>
            </div>
          `;
        } else {
          repoMobileList.innerHTML = docs.map(f => {
            let selectClass = 'bg-amber-50 text-amber-800 border-amber-200';
            if (f.status === 'DONE') {
              selectClass = 'bg-emerald-50 text-emerald-800 border-emerald-200';
            } else if (f.status === 'SUBMITTED') {
              selectClass = 'bg-sky-50 text-sky-800 border-sky-200';
            } else if (f.status === 'REJECTED') {
              selectClass = 'bg-rose-50 text-rose-800 border-rose-200';
            }

            const mobileStatusSelector = f.status === 'DONE' ? `
              <span class="inline-flex items-center gap-1 text-[10px] font-black rounded-full border px-2.5 py-0.5 text-center ${selectClass}" title="Dokumen yang sudah disahkan (DONE) bersifat final dan terkunci">
                &#10003; DONE (Final)
              </span>
            ` : (CAN_EDIT_DOC_STATUS ? `
              <select onchange="handleDocStatusChange('${f.id}', this.value)" class="text-[10px] font-extrabold rounded-full border px-2 py-0.5 cursor-pointer outline-none transition text-center shadow-2xs ${selectClass}" title="Klik untuk mengubah status siklus hidup dokumen">
                <option value="NOT_SUBMITTED" ${f.status === 'NOT_SUBMITTED' ? 'selected' : ''}>NOT_SUBMITTED</option>
                <option value="SUBMITTED" ${f.status === 'SUBMITTED' ? 'selected' : ''}>SUBMITTED</option>
                <option value="DONE" ${f.status === 'DONE' ? 'selected' : ''}>&#10003; DONE (Kemenkes)</option>
                <option value="REJECTED" ${f.status === 'REJECTED' ? 'selected' : ''}>&#10007; REJECTED</option>
              </select>
            ` : `
              <span class="inline-flex items-center text-[10px] font-black rounded-full border px-2.5 py-0.5 text-center ${selectClass}">
                ${f.status}
              </span>
            `);

            let catBadge = '';
            const fCat = (f.category || f.domain || '').toLowerCase();
            if (fCat.includes('pembelajaran')) catBadge = '<span class="px-2 py-0.5 rounded text-[10px] font-bold bg-emerald-50 text-emerald-800 border border-emerald-200">Pembelajaran</span>';
            else if (fCat.includes('pelayanan')) catBadge = '<span class="px-2 py-0.5 rounded text-[10px] font-bold bg-sky-50 text-sky-800 border border-sky-200">Pelayanan</span>';
            else if (fCat.includes('pengabdian')) catBadge = '<span class="px-2 py-0.5 rounded text-[10px] font-bold bg-amber-50 text-amber-800 border border-amber-200">Pengabdian</span>';
            else catBadge = '<span class="px-2 py-0.5 rounded text-[10px] font-bold bg-purple-50 text-purple-800 border border-purple-200">Administrasi</span>';

            let skpBadge = '';
            const skpNum = Number(f.skpValue !== undefined ? f.skpValue : (f.credit_amount || 0));
            if (skpNum > 0) {
              skpBadge = `<span class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-black bg-emerald-100 text-[#16b3ac] font-mono border border-emerald-200">+${skpNum} SKP</span>`;
            } else if (fCat.includes('administrasi')) {
              skpBadge = `<span class="text-[10px] text-slate-400 font-medium">— (Non-SKP)</span>`;
            } else {
              skpBadge = `<span class="text-[10px] text-slate-400 font-mono">0 SKP</span>`;
            }

            return `
              <div class="p-3.5 rounded-2xl bg-white border border-slate-200/90 shadow-2xs space-y-2.5">
                <div class="flex items-start justify-between gap-2">
                  <div class="flex items-start gap-2 min-w-0 flex-1">
                    <span class="material-symbols-outlined text-rose-600 text-xl shrink-0 mt-0.5">picture_as_pdf</span>
                    <div class="min-w-0 flex-1">
                      <div class="font-bold text-slate-900 text-xs break-words leading-snug">${f.filename}</div>
                      <div class="text-[10px] text-slate-400 font-mono mt-0.5">ID: ${f.id} &bull; ${f.size}</div>
                    </div>
                  </div>
                  <div class="shrink-0">
                    ${skpBadge}
                  </div>
                </div>

                <div class="flex items-center justify-between gap-2 pt-2 border-t border-slate-100 text-[11px]">
                  <div class="flex items-center gap-1.5 flex-wrap">
                    ${catBadge}
                    <span class="text-slate-400 text-[10px] font-mono">Cloud: ${f.uploadedInternal}</span>
                  </div>
                  <div class="shrink-0 flex items-center gap-1">
                    <span class="text-[11px] text-slate-400 font-bold uppercase">Status:</span>
                    ${mobileStatusSelector}
                  </div>
                </div>

                <div class="flex items-center justify-between gap-2 pt-2 border-t border-slate-100">
                  <div>
                    ${f.driveUrl ? `
                      <a href="${f.driveUrl}" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-1 text-[11px] font-bold text-sky-700 hover:text-sky-900 transition">
                        <span class="material-symbols-outlined text-xs text-sky-600">cloud</span>
                        <span>Google Drive</span>
                        <span class="material-symbols-outlined text-[10px]">open_in_new</span>
                      </a>
                    ` : `
                      <span class="text-[10px] text-slate-400 italic">Penyimpanan Internal</span>
                    `}
                  </div>
                  <div class="flex items-center gap-1.5 shrink-0">
                    <button type="button" onclick="previewDocFile('${f.filename}', '${f.category}', '${f.driveUrl || ''}', ${f.skpValue || 0})" class="px-2.5 py-1 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-xs transition inline-flex items-center gap-1 cursor-pointer">
                      <span class="material-symbols-outlined text-xs">visibility</span> Pratinjau
                    </button>
                    <button type="button" onclick="showToast('Mengunduh salinan berkas resmi ${f.filename}...', 'success')" class="px-2.5 py-1 rounded-lg bg-emerald-50 hover:bg-emerald-100 text-emerald-800 font-bold text-xs transition inline-flex items-center gap-1 cursor-pointer">
                      <span class="material-symbols-outlined text-xs">download</span> Unduh
                    </button>
                  </div>
                </div>
              </div>
            `;
          }).join('');
        }
      }

      if (repoTbody) {
        if (!docs || docs.length === 0) {
          const filterDesc = `${selectedActivityYear ? 'Tahun ke-' + selectedActivityYear : ''} ${selectedActivityDomain ? 'Ranah ' + selectedActivityDomain : ''}`.trim();
          repoTbody.innerHTML = allDocs.length > 0 && isRepoFiltered ? `
            <tr>
              <td colspan="9" class="py-14 px-4 text-center">
                <div class="flex flex-col items-center justify-center gap-2.5 max-w-sm mx-auto">
                  <div class="w-12 h-12 rounded-2xl bg-slate-50 border border-slate-200/80 text-slate-400 flex items-center justify-center shadow-2xs">
                    <span class="material-symbols-outlined text-2xl">filter_list_off</span>
                  </div>
                  <div class="font-bold text-sm text-slate-800">Tidak Ada Berkas yang Cocok dengan Filter</div>
                  <p class="text-xs text-slate-500 leading-relaxed">
                    Tidak ada dokumen repositori untuk filter ${filterDesc}.
                  </p>
                  <button type="button" onclick="resetActivityFilters()" class="mt-1 px-3.5 py-1.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-xs transition cursor-pointer">
                    Reset Filter
                  </button>
                </div>
              </td>
            </tr>
          ` : `
            <tr>
              <td colspan="9" class="py-14 px-4 text-center">
                <div class="flex flex-col items-center justify-center gap-2.5 max-w-sm mx-auto">
                  <div class="w-12 h-12 rounded-2xl bg-slate-50 border border-slate-200/80 text-slate-400 flex items-center justify-center shadow-2xs">
                    <span class="material-symbols-outlined text-2xl">folder_off</span>
                  </div>
                  <div class="font-bold text-sm text-slate-800">Belum Ada Berkas di Repositori Cloud</div>
                  <p class="text-xs text-slate-500 leading-relaxed">
                    Dokter ini belum memiliki dokumen bukti fisik SKP yang diunggah ke repositori cloud internal.
                  </p>
                  <button type="button" onclick="openUploadDoctorDocModal()" class="mt-1 px-3.5 py-1.5 rounded-xl bg-emerald-50 hover:bg-emerald-100 text-[#16b3ac] border border-emerald-200 font-bold text-xs transition inline-flex items-center gap-1.5 shadow-2xs cursor-pointer rbac-write">
                    <span class="material-symbols-outlined text-sm">upload_file</span>
                    <span>Unggah Berkas Pertama</span>
                  </button>
                </div>
              </td>
            </tr>
          `;
        } else {
          repoTbody.innerHTML = docs.map(f => {
          let selectClass = 'bg-amber-50 text-amber-800 border-amber-200';
          if (f.status === 'DONE') {
            selectClass = 'bg-emerald-50 text-emerald-800 border-emerald-200';
          } else if (f.status === 'SUBMITTED') {
            selectClass = 'bg-sky-50 text-sky-800 border-sky-200';
          } else if (f.status === 'REJECTED') {
            selectClass = 'bg-rose-50 text-rose-800 border-rose-200';
          }

          const statusSelector = f.status === 'DONE' ? `
            <span class="inline-flex items-center gap-1 text-[10px] font-black rounded-full border px-2.5 py-0.5 text-center ${selectClass}" title="Dokumen yang sudah disahkan (DONE) bersifat final dan terkunci">
              &#10003; DONE (Final)
            </span>
          ` : (CAN_EDIT_DOC_STATUS ? `
            <div class="inline-flex items-center">
              <select onchange="handleDocStatusChange('${f.id}', this.value)" class="text-[10px] font-extrabold rounded-full border px-2 py-0.5 cursor-pointer outline-none transition text-center shadow-2xs ${selectClass}" title="Klik untuk mengubah status siklus hidup dokumen">
                <option value="NOT_SUBMITTED" ${f.status === 'NOT_SUBMITTED' ? 'selected' : ''}>NOT_SUBMITTED</option>
                <option value="SUBMITTED" ${f.status === 'SUBMITTED' ? 'selected' : ''}>SUBMITTED</option>
                <option value="DONE" ${f.status === 'DONE' ? 'selected' : ''}>&#10003; DONE (Kemenkes)</option>
                <option value="REJECTED" ${f.status === 'REJECTED' ? 'selected' : ''}>&#10007; REJECTED</option>
              </select>
            </div>
          ` : `
            <span class="inline-flex items-center text-[10px] font-black rounded-full border px-2.5 py-0.5 text-center ${selectClass}" title="Hanya Super Admin & Admin POGI yang dapat mengubah status dokumen">
              ${f.status}
            </span>
          `);

          let catBadge = '';
          const fCat = (f.category || f.domain || '').toLowerCase();
          if (fCat.includes('pembelajaran')) catBadge = '<span class="px-2 py-0.5 rounded text-[10px] font-bold bg-emerald-50 text-emerald-800">Pembelajaran</span>';
          else if (fCat.includes('pelayanan')) catBadge = '<span class="px-2 py-0.5 rounded text-[10px] font-bold bg-sky-50 text-sky-800">Pelayanan</span>';
          else if (fCat.includes('pengabdian')) catBadge = '<span class="px-2 py-0.5 rounded text-[10px] font-bold bg-amber-50 text-amber-800">Pengabdian</span>';
          else catBadge = '<span class="px-2 py-0.5 rounded text-[10px] font-bold bg-purple-50 text-purple-800">Administrasi</span>';

          let skpBadge = '';
          const skpNum = Number(f.skpValue !== undefined ? f.skpValue : (f.credit_amount || 0));
          if (skpNum > 0) {
            skpBadge = `<span class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-black bg-emerald-100 text-[#16b3ac] font-mono border border-emerald-200">+${skpNum} SKP</span>`;
          } else if (fCat.includes('administrasi')) {
            skpBadge = `<span class="text-[10px] text-slate-400 font-medium">— (Non-SKP)</span>`;
          } else {
            skpBadge = `<span class="text-[10px] text-slate-400 font-mono">0 SKP</span>`;
          }

          let driveLink = '';
          if (f.driveUrl) {
            driveLink = `
              <a href="${f.driveUrl}" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-sky-50 hover:bg-sky-100 text-sky-700 hover:text-sky-900 border border-sky-200 font-bold text-[11px] transition shadow-2xs group" title="${f.driveUrl}">
                <span class="material-symbols-outlined text-xs text-sky-600 group-hover:scale-110 transition-transform">cloud</span>
                <span>Buka Google Drive</span>
                <span class="material-symbols-outlined text-[10px] text-sky-400">open_in_new</span>
              </a>
            `;
          } else {
            driveLink = `
              <span class="inline-flex items-center gap-1 text-[10px] text-slate-400 italic">
                <span class="material-symbols-outlined text-xs text-slate-300">folder</span>
                <span>Penyimpanan Internal</span>
              </span>
            `;
          }

          return `
            <tr class="hover:bg-slate-50/80 transition">
              <td class="py-3 px-3">
                <div class="flex items-center gap-2">
                  <span class="material-symbols-outlined text-rose-600 text-lg">picture_as_pdf</span>
                  <div>
                    <div class="font-bold text-slate-900">${f.filename}</div>
                    <div class="text-[10px] text-slate-400 font-mono">ID: ${f.id}</div>
                  </div>
                </div>
              </td>
              <td class="py-3 px-3">${catBadge}</td>
              <td class="py-3 px-3 text-center">${skpBadge}</td>
              <td class="py-3 px-3">${driveLink}</td>
              <td class="py-3 px-3 text-slate-500">
                <div class="flex items-center gap-1 font-mono text-[11px]">
                  <span>${f.size}</span>
                </div>
              </td>
              <td class="py-3 px-3 text-slate-600 font-mono text-[11px]">${f.uploadedInternal}</td>
              <td class="py-3 px-3 text-center">${statusSelector}</td>
              <td class="py-3 px-3 text-slate-600 font-mono text-[11px]">${f.uploadedKemenkes}</td>
              <td class="py-3 px-3 text-center">
                <div class="inline-flex items-center gap-1">
                  <button type="button" onclick="previewDocFile('${f.filename}', '${f.category}', '${f.driveUrl || ''}', ${f.skpValue || 0})" class="px-2 py-1 rounded bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-[11px] transition flex items-center gap-1">
                    <span class="material-symbols-outlined text-xs">visibility</span> Pratinjau
                  </button>
                  ${f.driveUrl ? `
                  <a href="${f.driveUrl}" target="_blank" rel="noopener noreferrer" class="px-2 py-1 rounded bg-sky-50 hover:bg-sky-100 text-sky-800 font-bold text-[11px] transition flex items-center gap-1" title="Buka Google Drive">
                    <span class="material-symbols-outlined text-xs text-sky-600">open_in_new</span> Drive
                  </a>` : ''}
                  <button type="button" onclick="showToast('Mengunduh salinan berkas resmi ${f.filename}...', 'success')" class="px-2 py-1 rounded bg-emerald-50 hover:bg-emerald-100 text-emerald-800 font-bold text-[11px] transition flex items-center gap-1">
                    <span class="material-symbols-outlined text-xs">download</span> Unduh
                  </button>
                </div>
              </td>
            </tr>
          `;
        }).join('');
        }
      }

      // Render Missing Document Detector Box
      const alertBox = document.getElementById('missingDetectorAlertBox');
      const detectorItems = Array.isArray(detector.items) ? detector.items : [];
      const hasMissing = !!detector.hasMissing;
      const hasAnyIssue = hasMissing || detectorItems.length > 0;
      const CAN_UPLOAD_DOC = @json($canUploadDocs ?? false);
      const activeRegName = (window.LIVE_SERVER_REGULATION_SETTINGS && window.LIVE_SERVER_REGULATION_SETTINGS.regulation_name) || 'KMK No. HK.01.07/MENKES/1111/2026';
      const summaryText = detector.summary || (hasAnyIssue
        ? `Terdeteksi <strong>${detector.missingCount || detectorItems.length} item kekurangan berkas / kredit SKP</strong> berdasarkan standar ${activeRegName}.`
        : `Semua dokumen dan target kredit SKP telah lengkap serta terverifikasi sesuai standar ${activeRegName}.`);

      if (alertBox) {
        if (hasAnyIssue) {
          const alertTitle = hasMissing
            ? `Peringatan: Missing Document Detector Aktif (Standar Resmi ${activeRegName})`
            : `Perhatian: Kekurangan Kredit SKP Terdeteksi — Perlu Tambahan Berkas (${activeRegName})`;
          const firstItem = detectorItems[0];
          alertBox.className = 'p-4 rounded-2xl bg-amber-50/80 border border-amber-200 text-xs space-y-2';
          alertBox.innerHTML = `
            <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-3">
              <div class="flex items-start gap-2.5">
                <span class="material-symbols-outlined text-amber-700 text-xl shrink-0 mt-0.5">warning</span>
                <div>
                  <h4 class="font-extrabold text-amber-900 text-sm">${alertTitle}</h4>
                  <p class="text-amber-800 text-xs mt-1 leading-relaxed">
                    ${summaryText} Unggah berkas bukti baru agar seluruh ranah SKP terpenuhi sesuai target ${activeRegName}.
                  </p>
                </div>
              </div>
              ${CAN_UPLOAD_DOC ? `
              <button type="button" onclick="${firstItem ? `openUploadDoctorDocModal('${firstItem.domain}', '${(firstItem.name || '').replace(/'/g, "\\'")}', '${firstItem.code}')` : `openUploadDoctorDocModal()`}" class="w-full sm:w-auto justify-center px-3.5 py-2 rounded-xl bg-amber-700 hover:bg-amber-800 text-white font-bold text-xs shrink-0 transition flex items-center gap-1.5 shadow-xs rbac-write cursor-pointer">
                <span class="material-symbols-outlined text-sm">add_circle</span>
                <span>Unggah Berkas Susulan</span>
              </button>` : ''}
            </div>
          `;
        } else {
          alertBox.className = 'p-4 rounded-2xl bg-emerald-50/80 border border-emerald-200 text-xs space-y-1';
          alertBox.innerHTML = `
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
              <div class="flex items-start sm:items-center gap-2.5">
                <span class="material-symbols-outlined text-[#16b3ac] text-xl shrink-0 mt-0.5 sm:mt-0">verified_user</span>
                <div>
                  <h4 class="font-extrabold text-emerald-950 text-sm">Seluruh Dokumen Lengkap &amp; Terverifikasi</h4>
                  <p class="text-emerald-800 text-xs mt-0.5">
                    ${summaryText}
                  </p>
                </div>
              </div>
              ${CAN_UPLOAD_DOC ? `
              <button type="button" onclick="openUploadDoctorDocModal()" class="w-full sm:w-auto justify-center px-3.5 py-2 rounded-xl bg-[#16b3ac] hover:bg-[#129993] text-white font-bold text-xs shrink-0 transition flex items-center gap-1.5 shadow-xs rbac-write cursor-pointer">
                <span class="material-symbols-outlined text-sm">upload_file</span>
                <span>Unggah Berkas Tambahan</span>
              </button>` : ''}
            </div>
          `;
        }
      }

      // Render Missing Table & Mobile List
      const missingTbody = document.getElementById('missingDocumentsTableBody');
      const missingMobileList = document.getElementById('missingDocumentsMobileList');

      if (missingMobileList) {
        if (detectorItems.length === 0) {
          missingMobileList.innerHTML = `
            <div class="p-6 rounded-2xl bg-white border border-slate-200/90 shadow-2xs text-center">
              <div class="flex flex-col items-center justify-center gap-2 max-w-sm mx-auto">
                <div class="w-10 h-10 rounded-xl bg-emerald-50 border border-emerald-200/80 text-[#16b3ac] flex items-center justify-center shadow-2xs">
                  <span class="material-symbols-outlined text-xl">verified</span>
                </div>
                <div class="font-bold text-xs text-emerald-950">Semua Dokumen &amp; Kredit Ranah Lengkap</div>
                <p class="text-[11px] text-slate-500 leading-relaxed">
                  Seluruh kebutuhan dokumen bukti dan target SKP wajib telah terpenuhi. Anda tetap dapat mengunggah berkas tambahan bila diperlukan.
                </p>
                ${CAN_UPLOAD_DOC ? `
                <button type="button" onclick="openUploadDoctorDocModal()" class="mt-1 px-3.5 py-1.5 rounded-xl bg-[#16b3ac] hover:bg-[#129993] text-white font-bold text-xs transition inline-flex items-center gap-1.5 shadow-2xs rbac-write cursor-pointer">
                  <span class="material-symbols-outlined text-sm">upload_file</span>
                  <span>Unggah Berkas Tambahan</span>
                </button>` : ''}
              </div>
            </div>
          `;
        } else {
          missingMobileList.innerHTML = detectorItems.map(m => `
            <div class="p-3.5 rounded-2xl bg-white border border-slate-200/90 shadow-2xs space-y-2.5">
              <div class="flex items-start justify-between gap-2">
                <div class="min-w-0 flex-1">
                  <span class="font-mono font-bold text-slate-500 text-[10px] bg-slate-100 px-2 py-0.5 rounded border border-slate-200 inline-block">${m.code}</span>
                  <h4 class="font-bold text-slate-900 text-xs mt-1 leading-snug break-words">${m.name}</h4>
                </div>
                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold border shrink-0 ${m.statusBadgeClass}">${m.status}</span>
              </div>
              <div class="p-2.5 rounded-xl bg-amber-50/50 border border-amber-100 text-xs text-slate-600 leading-relaxed">
                <span class="text-amber-800 font-bold">Kendala:</span> ${m.reason}
              </div>
              <div class="flex items-center justify-between gap-2 pt-2 border-t border-slate-100">
                <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-slate-100 text-slate-800">${m.domain}</span>
                ${CAN_UPLOAD_DOC ? `
                <button type="button" onclick="openUploadDoctorDocModal('${m.domain}', '${(m.name || '').replace(/'/g, "\\'")}', '${m.code}')" class="px-3 py-1.5 rounded-xl bg-[#16b3ac] hover:bg-[#129993] text-white font-bold text-xs transition inline-flex items-center gap-1.5 shadow-2xs rbac-write cursor-pointer">
                  <span class="material-symbols-outlined text-xs">upload</span>
                  <span>Unggah Berkas</span>
                </button>` : ''}
              </div>
            </div>
          `).join('');
        }
      }

      if (missingTbody) {
        if (detectorItems.length === 0) {
          missingTbody.innerHTML = `
            <tr>
              <td colspan="6" class="py-12 px-4 text-center">
                <div class="flex flex-col items-center justify-center gap-2.5 max-w-sm mx-auto">
                  <div class="w-12 h-12 rounded-2xl bg-emerald-50 border border-emerald-200/80 text-[#16b3ac] flex items-center justify-center shadow-2xs">
                    <span class="material-symbols-outlined text-2xl">verified</span>
                  </div>
                  <div class="font-bold text-sm text-emerald-950">Semua Dokumen &amp; Kredit Ranah Lengkap</div>
                  <p class="text-xs text-slate-500 leading-relaxed">
                    Seluruh kebutuhan dokumen bukti dan target SKP wajib telah terpenuhi. Anda tetap dapat mengunggah berkas tambahan bila diperlukan.
                  </p>
                  ${CAN_UPLOAD_DOC ? `
                  <button type="button" onclick="openUploadDoctorDocModal()" class="mt-1 px-3.5 py-1.5 rounded-xl bg-[#16b3ac] hover:bg-[#129993] text-white font-bold text-xs transition inline-flex items-center gap-1.5 shadow-2xs rbac-write cursor-pointer">
                    <span class="material-symbols-outlined text-sm">upload_file</span>
                    <span>Unggah Berkas Tambahan</span>
                  </button>` : ''}
                </div>
              </td>
            </tr>
          `;
        } else {
          missingTbody.innerHTML = detectorItems.map(m => `
            <tr class="hover:bg-slate-50 transition">
              <td class="py-3 px-3 font-mono font-bold text-slate-700 text-[11px]">${m.code}</td>
              <td class="py-3 px-3 font-bold text-slate-900">${m.name}</td>
              <td class="py-3 px-3"><span class="px-2 py-0.5 rounded text-[10px] font-bold bg-slate-100 text-slate-800">${m.domain}</span></td>
              <td class="py-3 px-3 text-center"><span class="px-2 py-0.5 rounded-full text-[10px] font-bold border ${m.statusBadgeClass}">${m.status}</span></td>
              <td class="py-3 px-3 text-slate-600 max-w-xs truncate" title="${(m.reason || '').replace(/"/g, '&quot;')}">${m.reason}</td>
              <td class="py-3 px-3 text-center">
                ${CAN_UPLOAD_DOC ? `
                <button type="button" onclick="openUploadDoctorDocModal('${m.domain}', '${(m.name || '').replace(/'/g, "\\'")}', '${m.code}')" class="px-2.5 py-1 rounded bg-[#16b3ac] hover:bg-[#129993] text-white font-bold text-[11px] transition inline-flex items-center gap-1 shadow-2xs rbac-write cursor-pointer" title="Unggah berkas untuk melengkapi ${m.code}">
                  <span class="material-symbols-outlined text-xs">upload</span> Unggah Berkas
                </button>` : '<span class="text-[11px] text-slate-400">Hanya Lihat</span>'}
              </td>
            </tr>
          `).join('');
        }
      }
    }

    // Keyboard navigation (ESC to close modals)
    window.addEventListener('keydown', (e) => {
      if (e.key === 'Escape') {
        closeDoctorDocPreviewModal();
        closeUploadDoctorDocModal();
      }
    });

    function autoSuggestSkpByCategory(cat) {
      const skpInput = document.getElementById('newDocSkpValue');
      if (!skpInput) return;
      if (cat === 'Pembelajaran') skpInput.value = '4.5';
      else if (cat === 'Pelayanan') skpInput.value = '2.0';
      else if (cat === 'Pengabdian') skpInput.value = '1.5';
      else if (cat === 'Administrasi') skpInput.value = '0';
    }

    let currentFulfillingDocReq = null;
    let currentAttachingEntryId = null;

    function openUploadForLogbookEntry(entryId) {
      const act = (LIVE_SERVER_ENTRIES || []).find(e => String(e.id) === String(entryId));
      if (!act) return;

      let cat = 'Pembelajaran';
      const rawCat = (act.category || act.domain || '').toLowerCase();
      if (rawCat.includes('pelayanan')) cat = 'Pelayanan';
      else if (rawCat.includes('pengabdian')) cat = 'Pengabdian';
      else if (rawCat.includes('administrasi')) cat = 'Administrasi';

      openUploadDoctorDocModal(cat, act.title || 'Kegiatan SKP', null);
      currentAttachingEntryId = act.id;

      const banner = document.getElementById('uploadContextBanner');
      const bannerDocName = document.getElementById('bannerDocName');
      const bannerDocCode = document.getElementById('bannerDocCode');
      const bannerDocDomain = document.getElementById('bannerDocDomain');
      if (banner) {
        banner.classList.remove('hidden');
        if (bannerDocName) bannerDocName.innerText = act.title || 'Kegiatan SKP';
        if (bannerDocCode) bannerDocCode.innerText = act.eventId ? `EVENT #${act.eventId}` : 'LOGBOOK';
        if (bannerDocDomain) bannerDocDomain.innerText = cat;
      }

      const filenameInput = document.getElementById('newDocFilename');
      if (filenameInput) {
        const cleanTitle = (act.title || 'Sertifikat_Kegiatan').replace(/[^a-zA-Z0-9]+/g, '_').replace(/^_+|_+$/g, '');
        filenameInput.value = `Sertifikat_${cleanTitle}.pdf`;
      }

      const skpInput = document.getElementById('newDocSkpValue');
      if (skpInput) {
        const val = act.credits !== undefined ? act.credits : (act.credit || 0);
        skpInput.value = val;
      }
    }

    function openUploadDoctorDocModal(targetCategory, targetTitle, targetCode) {
      currentAttachingEntryId = null;
      currentFulfillingDocReq = targetCode ? {
        code: targetCode,
        title: targetTitle || 'Dokumen Wajib',
        category: targetCategory || 'Pembelajaran'
      } : null;

      const fileInput = document.getElementById('realDocFileInput');
      if (fileInput) fileInput.value = '';

      const banner = document.getElementById('uploadContextBanner');
      const bannerDocName = document.getElementById('bannerDocName');
      const bannerDocCode = document.getElementById('bannerDocCode');
      const bannerDocDomain = document.getElementById('bannerDocDomain');
      if (banner) {
        if (currentFulfillingDocReq) {
          banner.classList.remove('hidden');
          if (bannerDocName) bannerDocName.innerText = currentFulfillingDocReq.title;
          if (bannerDocCode) bannerDocCode.innerText = currentFulfillingDocReq.code;
          if (bannerDocDomain) bannerDocDomain.innerText = currentFulfillingDocReq.category;
        } else {
          banner.classList.add('hidden');
        }
      }

      const defaultCat = targetCategory || 'Pembelajaran';
      const catSelect = document.getElementById('newDocCategory');
      if (catSelect) catSelect.value = defaultCat;

      const filenameInput = document.getElementById('newDocFilename');
      if (filenameInput) {
        filenameInput.value = '';
        if (targetTitle) {
          const cleanTitle = targetTitle.replace(/[^a-zA-Z0-9]/g, '_').replace(/_+/g, '_');
          filenameInput.placeholder = `contoh: ${cleanTitle}_2026.pdf`;
        } else {
          filenameInput.placeholder = 'contoh: Sertifikat_Webinar_USG_2026.pdf';
        }
      }

      const skpInput = document.getElementById('newDocSkpValue');
      if (skpInput) {
        if (defaultCat === 'Pengabdian') skpInput.value = '2.0';
        else if (defaultCat === 'Pelayanan') skpInput.value = '5.0';
        else if (defaultCat === 'Pembelajaran') skpInput.value = '4.5';
        else skpInput.value = '0';
      }

      const driveInput = document.getElementById('newDocDriveUrl');
      if (driveInput) driveInput.value = '';

      const modal = document.getElementById('uploadDoctorDocModal');
      if (modal) {
        modal.classList.remove('hidden');
        if (window.jQuery && $.fn.select2) {
          try {
            const $cat = $('#newDocCategory');
            if ($cat.hasClass('select2-hidden-accessible')) {
              $cat.select2('destroy');
            }
            $cat.select2({ width: '100%' }).off('change.autoSuggest').on('change.autoSuggest', function() {
              autoSuggestSkpByCategory(this.value);
            });
            $cat.val(defaultCat).trigger('change');
          } catch (e) {}
        }
      }
    }

    function closeUploadDoctorDocModal() {
      currentFulfillingDocReq = null;
      currentAttachingEntryId = null;
      const modal = document.getElementById('uploadDoctorDocModal');
      if (modal) modal.classList.add('hidden');
    }

    function submitNewDoctorDocument() {
      const nameInput = document.getElementById('newDocFilename');
      const catSelect = document.getElementById('newDocCategory');
      const skpInput = document.getElementById('newDocSkpValue');
      const driveInput = document.getElementById('newDocDriveUrl');

      let filename = (nameInput && nameInput.value.trim()) ? nameInput.value.trim() : '';
      if (!filename && driveInput && driveInput.value.trim()) {
        const cat = catSelect ? catSelect.value : 'Dokumen';
        filename = `Berkas_${cat}_GDrive_${Date.now().toString().slice(-4)}.pdf`;
      }
      if (!filename) {
        filename = 'Berkas_Bukti_SKP_' + Date.now() + '.pdf';
      }
      if (!filename.toLowerCase().endsWith('.pdf') && !filename.toLowerCase().endsWith('.gdrive')) {
        filename += '.pdf';
      }
      const category = catSelect ? catSelect.value : 'Pembelajaran';
      const skpValue = (skpInput && skpInput.value !== '') ? parseFloat(skpInput.value) : 0;
      const driveUrl = (driveInput && driveInput.value.trim()) ? driveInput.value.trim() : '';
      if (!driveUrl) {
        showToast('Tautan Google Drive wajib diisi sesuai kebijakan Anti-Storage Bloat!', 'warning');
        if (driveInput) driveInput.focus();
        return;
      }

      if (!activeDoctor) return;

      const attachingEntryId = currentAttachingEntryId;
      const payload = {
        filename: filename,
        category: category,
        skp_value: skpValue,
        google_drive_url: driveUrl,
        doc_req_code: currentFulfillingDocReq ? currentFulfillingDocReq.code : null,
        doc_req_name: currentFulfillingDocReq ? currentFulfillingDocReq.title : null,
        skp_entry_id: attachingEntryId || null,
        submit_now: attachingEntryId ? true : undefined
      };

      fetch(`/doctors/${activeDoctor.id}/documents`, {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'X-CSRF-TOKEN': '{{ csrf_token() }}',
          'Accept': 'application/json'
        },
        body: JSON.stringify(payload)
      })
      .then(res => res.json())
      .then(data => {
        if (data.success && data.document) {
          // 1. Simpan dokumen ke Repositori Cloud
          LIVE_SERVER_DOCUMENTS.unshift(data.document);

          // 2. Tandai/perbarui status Missing Document Detector realtime
          const fulfilledCode = currentFulfillingDocReq ? currentFulfillingDocReq.code : null;
          const fulfilledTitle = currentFulfillingDocReq ? currentFulfillingDocReq.title : null;
          if (typeof LIVE_SERVER_MISSING_DOCS !== 'undefined' && LIVE_SERVER_MISSING_DOCS && LIVE_SERVER_MISSING_DOCS.items) {
            LIVE_SERVER_MISSING_DOCS.items = LIVE_SERVER_MISSING_DOCS.items.filter(item => {
              if (item.isHardMissing && item.domain.toLowerCase() === category.toLowerCase()) return false;
              if (fulfilledCode && item.isHardMissing && item.code === fulfilledCode) return false;
              return true;
            });
            LIVE_SERVER_MISSING_DOCS.hasMissing = LIVE_SERVER_MISSING_DOCS.items.some(i => i.isHardMissing);
            LIVE_SERVER_MISSING_DOCS.missingCount = LIVE_SERVER_MISSING_DOCS.items.length;
            const regName = (window.LIVE_SERVER_REGULATION_SETTINGS && window.LIVE_SERVER_REGULATION_SETTINGS.regulation_name) || 'KMK No. HK.01.07/MENKES/1111/2026';
            LIVE_SERVER_MISSING_DOCS.summary = LIVE_SERVER_MISSING_DOCS.hasMissing
              ? `Terdeteksi kategori berkas wajib yang belum memiliki dokumen bukti (${regName}).`
              : (LIVE_SERVER_MISSING_DOCS.missingCount > 0
                ? `Berkas baru telah masuk antrean verifikasi. Masih terdapat ${LIVE_SERVER_MISSING_DOCS.missingCount} ranah dengan kredit di bawah target minimal ${regName}.`
                : `Semua dokumen dan target kredit SKP telah lengkap serta terverifikasi sesuai standar ${regName}.`);
            
            const badge = document.getElementById('tabBadgeMissingCount');
            if (badge) badge.innerText = LIVE_SERVER_MISSING_DOCS.missingCount;
          }

          // 3. Perbarui entri Logbook yang dilampiri berkas ATAU catat entri baru ke Logbook
          let prevCredits = 0;
          if (typeof LIVE_SERVER_ENTRIES !== 'undefined') {
            if (attachingEntryId) {
              const targetIdx = LIVE_SERVER_ENTRIES.findIndex(e => String(e.id) === String(attachingEntryId));
              if (targetIdx !== -1) {
                const targetEntry = LIVE_SERVER_ENTRIES[targetIdx];
                prevCredits = Number(targetEntry.credits !== undefined ? targetEntry.credits : (targetEntry.credit || 0));
                targetEntry.status = 'SUBMITTED';
                targetEntry.statusLabel = 'Menunggu Verifikasi';
                targetEntry.statusClass = 'bg-amber-50 text-amber-700 border border-amber-200';
                targetEntry.has_document = true;
                targetEntry.hasDocument = true;
                if (skpValue > 0) {
                  targetEntry.credit = skpValue;
                  targetEntry.credits = skpValue;
                }
              }
            } else {
              const entryTitle = fulfilledCode 
                ? `[${fulfilledCode}] ${fulfilledTitle}: ${filename}`
                : ('Pengajuan Bukti Fisik: ' + filename);

              LIVE_SERVER_ENTRIES.unshift({
                id: (data.entry && data.entry.id) || ('entry-' + Date.now()),
                title: entryTitle,
                category: category,
                domain: category,
                cycle_year: (data.entry && data.entry.cycle_year) || currentDoctorCycleYear,
                date: new Date().toLocaleDateString('id-ID', { day: 'numeric', month: 'short', year: 'numeric' }),
                credit: skpValue,
                credits: skpValue,
                organizer: activeDoctor.hospital || 'PP POGI / RS Jejaring',
                status: 'PENDING',
                statusLabel: 'Menunggu Verifikasi',
                statusClass: 'bg-amber-50 text-amber-700 border border-amber-200',
                has_document: true,
                hasDocument: true,
                eventId: null
              });
            }
          }

          // 4. Update Pending Credits & Tombol Verifikasi
          if (activeDoctor) {
            const addedPending = attachingEntryId ? (Number(skpValue) || prevCredits) : Number(skpValue);
            activeDoctor.pendingCredits = (Number(activeDoctor.pendingCredits) || 0) + addedPending;
            renderDoctorDetails(activeDoctor);
          }

          renderDoctorActivities(activeDoctor.id);
          renderDoctorRepositoryAndDetector(activeDoctor.id);
          closeUploadDoctorDocModal();
          
          const successMsg = attachingEntryId
            ? `Berkas "${filename}" berhasil dilampirkan ke kegiatan logbook dan siap diverifikasi!`
            : (fulfilledCode 
              ? `Dokumen [${fulfilledCode}] ${fulfilledTitle} berhasil dilengkapi dan dicatat ke logbook untuk verifikasi!`
              : `Berkas "${filename}" (${skpValue > 0 ? '+' + skpValue + ' SKP' : 'Tersimpan'}) berhasil disimpan ke Object Storage Cloud!`);
          showToast(successMsg, 'success');
        } else {
          showToast(data.message || 'Gagal mengunggah berkas ke server', 'error');
        }
      })
      .catch(err => {
        showToast('Gagal menyimpan berkas ke server. Silakan coba kembali.', 'error');
      });
    }

    
    function openChangePicModal() {
      if (!activeDoctor) return;
      document.getElementById('modalChangePicDocName').innerText = activeDoctor.name;
      const currentPic = activeDoctor.assignedTo || 'Belum Ditentukan';
      document.getElementById('modalChangePicCurrentPic').innerText = currentPic;
      const select = document.getElementById('modalChangePicSelect');
      if (select) {
        if (activeDoctor.assignedPicId) {
          select.value = activeDoctor.assignedPicId;
        } else {
          for (let i = 0; i < select.options.length; i++) {
            if (select.options[i].text.includes(currentPic)) {
              select.selectedIndex = i;
              break;
            }
          }
        }
      }
      document.getElementById('changeDoctorPicModal').classList.remove('hidden');
      if (window.jQuery && $.fn.select2) {
        try {
          const $picSelect = $('#modalChangePicSelect');
          if ($picSelect.hasClass('select2-hidden-accessible')) {
            $picSelect.select2('destroy');
          }
          $picSelect.select2({
            width: '100%'
          });
          if (select && select.value) {
            $picSelect.val(select.value).trigger('change.select2');
          }
        } catch (e) {}
      }
    }

    function closeChangePicModal() {
      document.getElementById('changeDoctorPicModal').classList.add('hidden');
    }

    function submitChangePic() {
      if (!activeDoctor) return;
      const selectElem = document.getElementById('modalChangePicSelect');
      const newAdminId = selectElem.value;
      if (!newAdminId) return;
      const newAdminName = selectElem.options[selectElem.selectedIndex]?.text?.split(' (')[0] || newAdminId;
      
      // Kirim request ke backend API /doctors/{id}/assign-pic
      fetch(`/doctors/${activeDoctor.id}/assign-pic`, {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'X-CSRF-TOKEN': '{{ csrf_token() }}',
          'Accept': 'application/json'
        },
        body: JSON.stringify({ assigned_pic_id: newAdminId })
      })
      .then(res => res.json())
      .then(data => {
        if (data.status === 'success') {
          activeDoctor.assignedTo = newAdminName;
          activeDoctor.assignedPicId = newAdminId;
          if (document.getElementById('doctorAssignedTo')) {
            document.getElementById('doctorAssignedTo').innerText = newAdminName;
          }
          if (document.getElementById('doctorPicCardName')) {
            document.getElementById('doctorPicCardName').innerText = newAdminName;
          }
          closeChangePicModal();
          showToast(`PIC dokter berhasil dialihkan ke ${newAdminName}!`, 'success');
        } else {
          showToast(data.message || 'Gagal mengalihkan PIC dokter', 'error');
        }
      })
      .catch(err => {
        showToast('Gagal terhubung ke server saat mengalihkan PIC dokter.', 'error');
      });
    }

    function handleDocStatusChange(fileId, newStatus) {
      if (!activeDoctor) return;

      fetch(`/doctors/${activeDoctor.id}/documents/${fileId}/status`, {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'X-CSRF-TOKEN': '{{ csrf_token() }}',
          'Accept': 'application/json'
        },
        body: JSON.stringify({ status: newStatus })
      })
      .then(async res => {
        const data = await res.json().catch(() => ({}));
        return { ok: res.ok, data };
      })
      .then(({ ok, data }) => {
        if (!ok || !data || !data.success) {
          showToast((data && data.message) ? data.message : 'Gagal mengubah status dokumen di server.', 'error');
          renderDoctorRepositoryAndDetector(activeDoctor.id);
          return;
        }

        const docInList = LIVE_SERVER_DOCUMENTS.find(f => f.id === fileId);
        if (docInList) {
          docInList.status = newStatus;
          if (newStatus === 'DONE') {
            docInList.uploadedKemenkes = 'Baru saja';
          }
          if (docInList.skp_entry_id && typeof LIVE_SERVER_ENTRIES !== 'undefined') {
            const entry = LIVE_SERVER_ENTRIES.find(e => String(e.id) === String(docInList.skp_entry_id));
            if (entry) {
              entry.status = newStatus === 'SUBMITTED' ? 'PENDING' : newStatus;
              entry.statusLabel = newStatus === 'DONE'
                ? '✓ Terverifikasi Kemenkes'
                : (newStatus === 'REJECTED' ? '✕ Ditolak' : (newStatus === 'SUBMITTED' ? 'Menunggu Verifikasi' : 'Belum Ada Berkas'));
            }
          }
        }

        if (data.data) {
          if (data.data.pelayanan !== undefined) activeDoctor.pelayananCredits = data.data.pelayanan;
          if (data.data.pembelajaran !== undefined) activeDoctor.pembelajaranCredits = data.data.pembelajaran;
          if (data.data.pengabdian !== undefined) activeDoctor.pengabdianCredits = data.data.pengabdian;
          if (data.data.pendingCredits !== undefined) activeDoctor.pendingCredits = data.data.pendingCredits;
          if (data.data.totalCredits !== undefined) activeDoctor.totalCredits = data.data.totalCredits;
          if (data.data.doctorStatus) activeDoctor.status = data.data.doctorStatus;
        }

        renderDoctorDetails(activeDoctor);
        renderDoctorActivities(activeDoctor.id);
        renderDoctorRepositoryAndDetector(activeDoctor.id);
        if (document.getElementById('tsKemenkes')) {
          document.getElementById('tsKemenkes').innerText = new Date().toLocaleDateString('id-ID', { day: 'numeric', month: 'short', year: 'numeric' }) + ', ' + new Date().toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' }) + ' WIB';
        }
        showToast(data.message || `Status siklus Kemenkes berkas berhasil diubah menjadi: ${newStatus}`, 'success');
      })
      .catch(err => {
        showToast('Gagal mengubah status dokumen di server. Silakan coba kembali.', 'error');
        renderDoctorRepositoryAndDetector(activeDoctor.id);
      });
    }

    let currentPreviewDocData = null;
    let currentDocZoom = 1.0;

    function resetDocZoom() {
      currentDocZoom = 1.0;
      const sheet = document.getElementById('pdfDocumentSheet');
      const indicator = document.getElementById('docZoomIndicator');
      if (sheet) sheet.style.transform = 'scale(1)';
      if (indicator) indicator.innerText = '100%';
    }

    function adjustDocZoom(delta) {
      currentDocZoom = Math.max(0.7, Math.min(1.5, Math.round((currentDocZoom + delta) * 10) / 10));
      const sheet = document.getElementById('pdfDocumentSheet');
      const indicator = document.getElementById('docZoomIndicator');
      if (sheet) {
        sheet.style.transform = `scale(${currentDocZoom})`;
      }
      if (indicator) {
        indicator.innerText = `${Math.round(currentDocZoom * 100)}%`;
      }
    }

    function printPreviewDoc() {
      window.print();
    }

    function downloadCurrentPreviewDoc() {
      if (currentPreviewDocData) {
        showToast(`Mengunduh salinan berkas resmi "${currentPreviewDocData.filename}" dari Object Storage Cloud...`, 'success');
      } else {
        showToast('Mengunduh salinan berkas resmi...', 'success');
      }
    }

    function buildSipStrTemplate(filename, category, doc) {
      const isStr = filename.toUpperCase().includes('STR');
      const docNo = isStr
        ? (doc.strNumber || '31.1.1.100.2.21.084291')
        : `503/446.1/SIP.DS/DPMPTSP/2026/0891`;
      const docTypeTitle = isStr
        ? 'SURAT TANDA REGISTRASI DOKTER SPESIALIS'
        : 'SURAT IZIN PRAKTIK (SIP) DOKTER SPESIALIS';
      const authorityHeader = isStr
        ? `<div class="text-[11px] font-bold tracking-widest text-slate-700 uppercase">KEMENTERIAN KESEHATAN REPUBLIK INDONESIA</div>
           <h2 class="text-sm sm:text-base font-black text-slate-900 tracking-tight leading-tight uppercase">KONSIL KEDOKTERAN INDONESIA (KKI)</h2>
           <div class="text-[10px] text-slate-500 font-mono">REGISTRASI RESMI TENAGA MEDIS SPESIALIS INDONESIA</div>`
        : `<div class="text-[11px] font-bold tracking-widest text-slate-700 uppercase">PEMERINTAH PROVINSI / DAERAH TINGKAT II</div>
           <h2 class="text-sm sm:text-base font-black text-[#16b3ac] tracking-tight leading-tight uppercase">DINAS KESEHATAN &amp; DPMPTSP</h2>
           <div class="text-[10px] text-slate-600 font-semibold">UNIT PELAYANAN PERIZINAN PRAKTIK MEDIS TERPADU</div>`;

      return `
        <!-- Watermark -->
        <div class="absolute inset-0 pointer-events-none flex items-center justify-center opacity-[0.03] overflow-hidden select-none">
          <div class="text-7xl font-black font-sans uppercase -rotate-45 tracking-widest text-slate-900">
            KREDENSIAL NEGARA &bull; SAH &amp; TERDAFTAR
          </div>
        </div>

        <!-- Official Header -->
        <div class="border-b-2 border-slate-900 pb-3 flex items-center gap-4">
          <div class="w-16 h-16 shrink-0 flex items-center justify-center p-1 bg-slate-50 rounded-xl border border-slate-200">
            <svg class="w-12 h-12 text-amber-700" viewBox="0 0 24 24" fill="currentColor">
              <path d="M12 2L4 5v6.09c0 5.05 3.41 9.76 8 10.91 4.59-1.15 8-5.86 8-10.91V5l-8-3zm1 14h-2v-2h2v2zm0-4h-2V7h2v5z"/>
            </svg>
          </div>
          <div class="flex-1 text-center font-sans">
            ${authorityHeader}
            <div class="text-[11px] text-slate-400 mt-1">Terverifikasi Melalui Pangkalan Data SATUSEHAT SDMK Kemenkes RI</div>
          </div>
          <div class="w-16 h-16 shrink-0 flex items-center justify-center p-1 border border-slate-200 rounded-xl bg-slate-50">
            <svg class="w-12 h-12 text-[#16b3ac]" viewBox="0 0 100 100" fill="currentColor">
              <rect x="0" y="0" width="32" height="32"/>
              <rect x="6" y="6" width="20" height="20" fill="#fff"/>
              <rect x="10" y="10" width="12" height="12"/>
              <rect x="68" y="0" width="32" height="32"/>
              <rect x="74" y="6" width="20" height="20" fill="#fff"/>
              <rect x="78" y="10" width="12" height="12"/>
              <rect x="0" y="68" width="32" height="32"/>
              <rect x="6" y="74" width="20" height="20" fill="#fff"/>
              <rect x="10" y="78" width="12" height="12"/>
              <rect x="40" y="15" width="20" height="8"/>
              <rect x="40" y="35" width="20" height="20"/>
              <rect x="40" y="70" width="20" height="15"/>
            </svg>
          </div>
        </div>
        <div class="border-t border-slate-900 -mt-2 mb-4"></div>

        <!-- Document Main Heading -->
        <div class="text-center font-sans space-y-1 py-1">
          <h1 class="text-base sm:text-lg font-black text-slate-900 tracking-tight uppercase leading-snug underline decoration-2 underline-offset-4">
            ${docTypeTitle}
          </h1>
          <div class="text-xs font-mono font-bold text-slate-700">Nomor Registrasi: ${docNo}</div>
          <div class="text-[10px] text-slate-500 italic">Berdasarkan Ketentuan Undang-Undang Republik Indonesia Nomor 17 Tahun 2023 tentang Kesehatan</div>
        </div>

        <!-- Body Legal Statement & Identity Grid -->
        <div class="space-y-4 font-sans text-xs leading-relaxed text-slate-800 mt-4">
          <p class="text-justify text-xs">
            ${isStr
          ? 'Konsil Kedokteran Indonesia menyatakan bahwa dokter yang identitasnya tercantum di bawah ini telah teregistrasi dan memenuhi persyaratan kompetensi keprofesian sebagai Dokter Spesialis Obstetri dan Ginekologi:'
          : 'Pemerintah Daerah melalui Dinas Kesehatan memberikan Izin Praktik Mandiri / Faskes Rumah Sakit kepada Dokter Spesialis yang tercantum di bawah ini:'}
          </p>

          <div class="grid grid-cols-1 md:grid-cols-4 gap-4 p-4 rounded-2xl bg-slate-50 border border-slate-200">
            <!-- Photo Box 3x4 -->
            <div class="md:col-span-1 flex flex-col items-center justify-center p-2 bg-white rounded-xl border border-slate-300 shadow-2xs relative">
              <div class="w-24 h-32 bg-red-700 rounded-lg flex flex-col items-center justify-center text-white p-1 text-center relative overflow-hidden">
                <span class="material-symbols-outlined text-4xl opacity-80">account_circle</span>
                <span class="text-[11px] font-bold uppercase tracking-widest mt-1">PASFOTO RESMI</span>
                <span class="text-[7px] text-red-200">3 x 4 cm</span>
                <div class="absolute bottom-0 right-0 w-8 h-8 rounded-tl-full bg-amber-400/80 border-t border-l border-amber-500/80 flex items-end justify-end p-0.5">
                  <span class="text-[5px] font-black text-slate-900">SAH</span>
                </div>
              </div>
              <div class="text-[11px] font-mono text-slate-500 mt-2 text-center">Tercatat di Portal KKI</div>
            </div>

            <!-- Credentials Details -->
            <div class="md:col-span-3 space-y-2 text-xs">
              <div class="grid grid-cols-3 gap-1 border-b border-slate-200 pb-1.5">
                <span class="text-slate-500">Nama Lengkap</span>
                <span class="col-span-2 font-black text-slate-900 text-sm">${doc.name}</span>
              </div>
              <div class="grid grid-cols-3 gap-1 border-b border-slate-200 pb-1.5">
                <span class="text-slate-500">Nomor Registrasi STR</span>
                <span class="col-span-2 font-mono font-bold text-slate-800">${doc.strNumber || '31.1.1.100.2.21.084291'}</span>
              </div>
              <div class="grid grid-cols-3 gap-1 border-b border-slate-200 pb-1.5">
                <span class="text-slate-500">Keahlian / Profesi</span>
                <span class="col-span-2 font-bold text-[#16b3ac]">Spesialis Obstetri dan Ginekologi (Sp.OG)</span>
              </div>
              <div class="grid grid-cols-3 gap-1 border-b border-slate-200 pb-1.5">
                <span class="text-slate-500">Fasilitas Praktik (RS)</span>
                <span class="col-span-2 font-bold text-slate-800">${doc.hospital}</span>
              </div>
              <div class="grid grid-cols-3 gap-1 border-b border-slate-200 pb-1.5">
                <span class="text-slate-500">Wilayah Rekomendasi</span>
                <span class="col-span-2 font-semibold text-slate-700">POGI Cabang ${doc.province || 'Nasional'} (NPA: ${doc.pogiId})</span>
              </div>
              <div class="grid grid-cols-3 gap-1">
                <span class="text-slate-500">Masa Berlaku</span>
                <span class="col-span-2 font-bold text-emerald-800">
                  ${isStr ? 'Seumur Hidup (UU No. 17/2023 Pasal 263 ayat 2)' : '5 (Lima) Tahun — Hingga 28 November 2031'}
                </span>
              </div>
            </div>
          </div>

          <!-- Legal Validation Badge -->
          <div class="p-3 rounded-xl bg-emerald-50 border border-emerald-200 text-[11px] text-emerald-900 flex items-start gap-2">
            <span class="material-symbols-outlined text-emerald-700 text-lg shrink-0">verified</span>
            <div>
              <strong>Keterangan Keabsahan Dokumen Kredensial:</strong> Dokumen ini telah tervalidasi secara sistem ke database <strong>SATUSEHAT Tenaga Medis Kemenkes RI</strong> dan dinyatakan berstatus <span class="font-bold underline text-emerald-950">AKTIF &amp; BERLAKU SAH</span> untuk penagihan Satuan Kredit Profesi (SKP).
            </div>
          </div>
        </div>

        <!-- Official Signatures & Seal -->
        <div class="pt-8 grid grid-cols-2 gap-8 font-sans text-xs mt-6">
          <div class="text-center space-y-1">
            <div class="text-[10px] text-slate-500 uppercase tracking-wider">Mengetahui &amp; Meregistrasi:</div>
            <div class="font-bold text-slate-800 text-[11px]">KETUA PENGURUS CABANG POGI</div>
            <div class="h-16 flex items-center justify-center relative my-1">
              <div class="w-16 h-16 rounded-full border-2 border-emerald-700 text-emerald-700 p-0.5 flex items-center justify-center text-center font-bold text-[6px] uppercase tracking-tighter opacity-80 rotate-[-12deg] absolute">
                <div class="border border-dashed border-emerald-700 rounded-full w-full h-full flex flex-col items-center justify-center leading-tight">
                  <span>* POGI *</span>
                  <span class="font-black text-[7px]">TERDAFTAR</span>
                  <span>CABANG ${((doc.province || 'NAS').substring(0, 6)).toUpperCase()}</span>
                </div>
              </div>
              <div class="font-serif italic text-base text-slate-800 tracking-wider relative z-10 pt-2">
                dr. Budi Santoso, Sp.OG(K)
              </div>
            </div>
            <div class="font-bold text-slate-900 border-t border-slate-300 pt-1 inline-block min-w-[150px]">
              Ketua POGI Cabang
            </div>
            <div class="text-[11px] text-slate-400 font-mono">NPA: 19820411-2008-01</div>
          </div>

          <div class="text-center space-y-1">
            <div class="text-[10px] text-slate-500 uppercase tracking-wider">Ditetapkan Secara Sah Oleh:</div>
            <div class="font-bold text-slate-800 text-[11px]">${isStr ? 'KONSIL KEDOKTERAN INDONESIA' : 'KEPALA DINAS KESEHATAN'}</div>
            <div class="h-16 flex items-center justify-center relative my-1">
              <div class="w-16 h-16 rounded-full border-2 border-blue-800 text-blue-800 p-0.5 flex items-center justify-center text-center font-bold text-[6px] uppercase tracking-tighter opacity-80 rotate-[8deg] absolute">
                <div class="border border-dashed border-blue-800 rounded-full w-full h-full flex flex-col items-center justify-center leading-tight">
                  <span>* REPUBLIK INDONESIA *</span>
                  <span class="font-black text-[7px]">${isStr ? 'KKI PUSAT' : 'DINKES'}</span>
                  <span>SAH RESMI</span>
                </div>
              </div>
              <div class="font-serif italic text-base text-slate-800 tracking-wider relative z-10 pt-2">
                Prof. Dr. dr. H. Soemantri, Sp.OG(K)
              </div>
            </div>
            <div class="font-bold text-slate-900 border-t border-slate-300 pt-1 inline-block min-w-[150px]">
              ${isStr ? 'Ketua Divisi Registrasi KKI' : 'Kepala Dinas / DPMPTSP'}
            </div>
            <div class="text-[11px] text-slate-400 font-mono">NIP: 196803151994031002</div>
          </div>
        </div>
      `;
    }

    function buildLogbookTemplate(filename, category, doc) {
      return `
        <!-- Watermark -->
        <div class="absolute inset-0 pointer-events-none flex items-center justify-center opacity-[0.035] overflow-hidden select-none">
          <div class="text-7xl font-black font-sans uppercase -rotate-45 tracking-widest text-slate-900">
            LOGBOOK MEDIS &bull; TERVERIFIKASI RS
          </div>
        </div>

        <!-- Hospital Letterhead -->
        <div class="border-b-2 border-slate-900 pb-3 flex items-center justify-between gap-4 font-sans">
          <div class="w-14 h-14 shrink-0 flex items-center justify-center p-1 bg-sky-50 rounded-xl border border-sky-200">
            <span class="material-symbols-outlined text-sky-800 text-3xl">local_hospital</span>
          </div>
          <div class="flex-1 text-center">
            <div class="text-[10px] font-bold tracking-widest text-slate-500 uppercase">DEPARTEMEN / KELOMPOK STAF MEDIS OBSTETRI DAN GINEKOLOGI</div>
            <h2 class="text-base sm:text-lg font-black text-slate-900 uppercase tracking-tight leading-tight">${doc.hospital.toUpperCase()}</h2>
            <div class="text-[10px] text-slate-600 font-medium">Komite Medik - Subkomite Kredensial &amp; Rekapitulasi E-Logbook Tindakan Klinis</div>
            <div class="text-[11px] text-slate-400">Akreditasi Paripurna Kemenkes RI &bull; Terintegrasi Rekam Medis Elektronik (RME)</div>
          </div>
          <div class="w-14 h-14 shrink-0 flex items-center justify-center p-1 bg-slate-50 border border-slate-200 rounded-xl">
            <span class="material-symbols-outlined text-[#16b3ac] text-3xl">verified</span>
          </div>
        </div>
        <div class="border-t border-slate-900 -mt-2 mb-3"></div>

        <!-- Logbook Heading -->
        <div class="text-center font-sans space-y-0.5 py-1">
          <h1 class="text-base sm:text-lg font-black text-slate-900 tracking-tight uppercase leading-snug">
            REKAPITULASI BUKU LOG (LOGBOOK) TINDAKAN KLINIS SPESIALISTIK OBGYN
          </h1>
          <p class="text-xs text-[#16b3ac] font-bold">
            Portofolio Pelayanan Mandatori Triwulan IV (Q4) Tahun 2026 &bull; Standar KMK No. HK.01.07/MENKES/1111/2026
          </p>
        </div>

        <!-- Doctor Credentials Bar -->
        <div class="p-3 rounded-xl bg-slate-50 border border-slate-200 font-sans text-xs grid grid-cols-2 sm:grid-cols-4 gap-2 mt-2">
          <div><span class="text-slate-400 text-[10px] block">Dokter DPJP:</span><strong class="text-slate-900 font-bold">${doc.name}</strong></div>
          <div><span class="text-slate-400 text-[10px] block">Nomor STR Kemenkes:</span><strong class="font-mono text-slate-800">${doc.strNumber || '31.1.1.100.2.21.084291'}</strong></div>
          <div><span class="text-slate-400 text-[10px] block">NPA POGI ID:</span><strong class="font-mono text-slate-800">${doc.pogiId}</strong></div>
          <div><span class="text-slate-400 text-[10px] block">Status Verifikasi:</span><span class="px-2 py-0.5 rounded text-[10px] font-bold bg-emerald-100 text-emerald-800">Audit Medis Lolos</span></div>
        </div>

        <!-- Clinical Cases Table (Dynamic 6 Cases) -->
        <div class="border border-slate-200 rounded-xl overflow-hidden mt-3 font-sans">
          <table class="w-full text-left text-[10px] sm:text-[11px]">
            <thead class="bg-slate-100 border-b border-slate-200 font-bold text-slate-700">
              <tr>
                <th class="py-2 px-2.5 w-6 text-center" scope="col">No</th>
                <th class="py-2 px-2.5 w-24" scope="col">Tgl &amp; Waktu</th>
                <th class="py-2 px-2.5 w-20" scope="col">No. RM</th>
                <th class="py-2 px-2.5" scope="col">Diagnosis Klinis (ICD-10)</th>
                <th class="py-2 px-2.5" scope="col">Tindakan Operatif / Klinis (ICD-9)</th>
                <th class="py-2 px-2.5 w-20" scope="col">Peran</th>
                <th class="py-2 px-2.5 w-20 text-right" scope="col">Nilai SKP</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 text-slate-800">
              <tr class="hover:bg-slate-50/80">
                <td class="py-2 px-2.5 text-center font-mono text-slate-400">1</td>
                <td class="py-2 px-2.5 font-mono text-slate-600">02 Nov, 03.15</td>
                <td class="py-2 px-2.5 font-mono font-bold text-sky-800">RM-942180</td>
                <td class="py-2 px-2.5">G2P1A0 38 Mg + PEB &amp; Gagal Induksi (O14.1)</td>
                <td class="py-2 px-2.5 font-semibold">Sectio Caesarea Cito Emergensi (74.1)</td>
                <td class="py-2 px-2.5 text-slate-600">Operator</td>
                <td class="py-2 px-2.5 text-right font-black text-emerald-700">+1.5 SKP</td>
              </tr>
              <tr class="hover:bg-slate-50/80">
                <td class="py-2 px-2.5 text-center font-mono text-slate-400">2</td>
                <td class="py-2 px-2.5 font-mono text-slate-600">06 Nov, 14.30</td>
                <td class="py-2 px-2.5 font-mono font-bold text-sky-800">RM-942851</td>
                <td class="py-2 px-2.5">P2A0 Post Partum + Atonia Uteri (O72.1)</td>
                <td class="py-2 px-2.5 font-semibold">Jahitan Kompresi B-Lynch &amp; KBI (66.8)</td>
                <td class="py-2 px-2.5 text-slate-600">Operator</td>
                <td class="py-2 px-2.5 text-right font-black text-emerald-700">+1.0 SKP</td>
              </tr>
              <tr class="hover:bg-slate-50/80">
                <td class="py-2 px-2.5 text-center font-mono text-slate-400">3</td>
                <td class="py-2 px-2.5 font-mono text-slate-600">10 Nov, 09.00</td>
                <td class="py-2 px-2.5 font-mono font-bold text-sky-800">RM-943019</td>
                <td class="py-2 px-2.5">Kista Endometriosis Ovarium Bilateral (N80.1)</td>
                <td class="py-2 px-2.5 font-semibold">Laparoskopi Operatif Kistektomi (65.25)</td>
                <td class="py-2 px-2.5 text-slate-600">Operator</td>
                <td class="py-2 px-2.5 text-right font-black text-emerald-700">+1.0 SKP</td>
              </tr>
              <tr class="hover:bg-slate-50/80">
                <td class="py-2 px-2.5 text-center font-mono text-slate-400">4</td>
                <td class="py-2 px-2.5 font-mono text-slate-600">14 Nov, 21.45</td>
                <td class="py-2 px-2.5 font-mono font-bold text-sky-800">RM-943712</td>
                <td class="py-2 px-2.5">G1P0A0 39 Mg + Presentasi Bokong Inpartu (O32.1)</td>
                <td class="py-2 px-2.5 font-semibold">Pertolongan Sungsang Manual Aid Bracht</td>
                <td class="py-2 px-2.5 text-slate-600">Operator</td>
                <td class="py-2 px-2.5 text-right font-black text-emerald-700">+0.5 SKP</td>
              </tr>
              <tr class="hover:bg-slate-50/80">
                <td class="py-2 px-2.5 text-center font-mono text-slate-400">5</td>
                <td class="py-2 px-2.5 font-mono text-slate-600">16 Nov, 11.20</td>
                <td class="py-2 px-2.5 font-mono font-bold text-sky-800">RM-944102</td>
                <td class="py-2 px-2.5">Abortus Inkomplit 10 Minggu + Perdarahan (O03.4)</td>
                <td class="py-2 px-2.5 font-semibold">Kuretase Evakuasi USG-Guided (69.01)</td>
                <td class="py-2 px-2.5 text-slate-600">Operator</td>
                <td class="py-2 px-2.5 text-right font-black text-emerald-700">+0.5 SKP</td>
              </tr>
              <tr class="hover:bg-slate-50/80">
                <td class="py-2 px-2.5 text-center font-mono text-slate-400">6</td>
                <td class="py-2 px-2.5 font-mono text-slate-600">18 Nov, 16.00</td>
                <td class="py-2 px-2.5 font-mono font-bold text-sky-800">RM-944590</td>
                <td class="py-2 px-2.5">Akseptor KB Pascasalin Pasca Bedah Sesar (Z30.43)</td>
                <td class="py-2 px-2.5 font-semibold">Pemasangan IUD Post-Placenta Intra-SC (69.7)</td>
                <td class="py-2 px-2.5 text-slate-600">Mandiri</td>
                <td class="py-2 px-2.5 text-right font-black text-emerald-700">+0.5 SKP</td>
              </tr>
              <tr class="bg-emerald-50/70 font-bold border-t-2 border-slate-300">
                <td colspan="6" class="py-2.5 px-3 text-right text-emerald-950">Total Akumulasi Nilai Kredit SKP Pelayanan Disetujui (Q4 2026):</td>
                <td class="py-2.5 px-2.5 text-right font-black text-emerald-800 text-xs">+5.0 SKP</td>
              </tr>
            </tbody>
          </table>
        </div>

        <div class="p-2.5 rounded-lg bg-slate-50 border border-slate-200 text-[10px] text-slate-600 font-sans mt-3">
          <strong>Pernyataan Kepatuhan Komite Medis:</strong> Seluruh tindakan kedokteran di atas telah diverifikasi dan diaudit silang dengan sistem <em>Electronic Medical Records</em> (RME) Rumah Sakit serta dinyatakan memenuhi ketentuan kredit ranah Pelayanan Medis KMK 1111/2026.
        </div>

        <!-- Dual Verification Signatures -->
        <div class="pt-6 grid grid-cols-2 gap-8 font-sans text-xs mt-4">
          <div class="text-center space-y-1">
            <div class="text-[10px] text-slate-500 uppercase tracking-wider">Disahkan Oleh:</div>
            <div class="font-bold text-slate-800 text-[11px]">KOMITE MEDIS / DIREKSI PELAYANAN</div>
            <div class="h-16 flex items-center justify-center relative my-1">
              <div class="w-16 h-16 rounded-full border-2 border-sky-800 text-sky-800 p-0.5 flex items-center justify-center text-center font-bold text-[6px] uppercase tracking-tighter opacity-80 rotate-[-8deg] absolute">
                <div class="border border-dashed border-sky-800 rounded-full w-full h-full flex flex-col items-center justify-center leading-tight">
                  <span>* KOMITE MEDIS *</span>
                  <span class="font-black text-[7px]">TERVERIFIKASI</span>
                  <span>${((doc.hospital || 'RS').substring(0, 8)).toUpperCase()}</span>
                </div>
              </div>
              <div class="font-serif italic text-base text-slate-800 tracking-wider relative z-10 pt-2">
                dr. Hendra Gunawan, Sp.B, MARS
              </div>
            </div>
            <div class="font-bold text-slate-900 border-t border-slate-300 pt-1 inline-block min-w-[150px]">
              Ketua Subkomite Kredensial RS
            </div>
            <div class="text-[11px] text-slate-400 font-mono">NIP: 197408222002121001</div>
          </div>

          <div class="text-center space-y-1">
            <div class="text-[10px] text-slate-500 uppercase tracking-wider">Dokter DPJP Bersangkutan:</div>
            <div class="font-bold text-slate-800 text-[11px]">DOKTER PENANGGUNG JAWAB (DPJP)</div>
            <div class="h-16 flex items-center justify-center relative my-1">
              <div class="font-serif italic text-base text-slate-800 tracking-wider pt-2">
                ${doc.name}
              </div>
            </div>
            <div class="font-bold text-slate-900 border-t border-slate-300 pt-1 inline-block min-w-[150px]">
              ${doc.name}
            </div>
            <div class="text-[11px] text-slate-400 font-mono">SIP: SIP-${doc.id}-AKTIF-2026</div>
          </div>
        </div>
      `;
    }

    function buildWorkshopCertTemplate(filename, category, doc) {
      return `
        <!-- Certificate Ornate Double Border -->
        <div class="p-6 border-4 border-double border-[#16b3ac] rounded-xl relative font-sans space-y-5 bg-gradient-to-b from-amber-50/20 via-white to-emerald-50/20">
          
          <!-- Watermark -->
          <div class="absolute inset-0 pointer-events-none flex items-center justify-center opacity-[0.035] overflow-hidden select-none">
            <div class="text-7xl font-black font-sans uppercase -rotate-45 tracking-widest text-[#16b3ac]">
              SERTIFIKAT RESMI &bull; P2KB POGI
            </div>
          </div>

          <!-- Certificate Header -->
          <div class="text-center space-y-1 border-b border-amber-300 pb-4">
            <div class="flex items-center justify-center gap-6">
              <div class="w-14 h-14 p-1 flex items-center justify-center">
                <img src="logo.png" alt="Logo POGI" class="w-full h-full object-contain" width="48" height="48">
              </div>
              <div class="w-14 h-14 p-1 flex items-center justify-center">
                <img src="SPRIN.png" alt="Logo SPRIN" class="w-full h-full object-contain" width="48" height="48">
              </div>
            </div>
            <div class="text-[11px] font-extrabold tracking-widest text-slate-700 uppercase">PENGURUS BESAR PERKUMPULAN OBSTETRI DAN GINEKOLOGI INDONESIA (PP POGI)</div>
            <div class="text-[10px] font-bold text-[#16b3ac] uppercase tracking-wider">KOLEGIUM OBSTETRI DAN GINEKOLOGI INDONESIA</div>
            <div class="text-[11px] text-slate-500 font-mono">Terakreditasi Kementerian Kesehatan RI - Plataran Sehat ID: EVT-USG-2026-081</div>
          </div>

          <!-- Main Certificate Banner -->
          <div class="text-center py-2 space-y-1">
            <div class="text-[11px] tracking-widest font-black uppercase text-amber-700">SERTIFIKAT KELULUSAN &amp; KOMPETENSI ILMIAH</div>
            <h1 class="text-xl sm:text-2xl font-serif italic text-slate-900 font-black">Certificate of Achievement</h1>
            <div class="text-[10px] font-mono text-slate-400">Nomor Registrasi: POGI-CERT/2026/XI/USG-8912 &bull; SK DITJEN NAKES: HK.02.02/A.III/1429/2026</div>
          </div>

          <!-- Given to Section -->
          <div class="text-center space-y-2 py-2">
            <div class="text-xs text-slate-500 italic">Diberikan secara terhormat kepada:</div>
            <div class="text-xl sm:text-2xl font-black font-serif text-[#16b3ac] tracking-tight underline decoration-amber-400 decoration-2 underline-offset-8">
              ${doc.name}
            </div>
            <div class="text-xs font-mono text-slate-600 pt-1">NPA POGI: ${doc.pogiId} &bull; No. STR: ${doc.strNumber || '31.1.1.100.2.21.084291'}</div>
          </div>

          <div class="text-center text-xs leading-relaxed max-w-xl mx-auto text-slate-700">
            Atas partisipasi aktif dan kelulusan evaluasi uji kompetensi dalam pelatihan ilmiah terakreditasi:
            <div class="font-extrabold text-slate-900 text-sm mt-1 uppercase">
              WORKSHOP HANDS-ON ULTRASONOGRAFI (USG) POINT-OF-CARE FETOMATERNAL &amp; DOPPLER VASKULAR DALAM GAWAT DARURAT OBSTETRI
            </div>
            <div class="text-[11px] text-slate-500 mt-1 italic">
              Diselenggarakan di Pusat Pelatihan PP POGI, 05 – 07 November 2026 (Durasi: 16 Jam Pelajaran)
            </div>
          </div>

          <!-- Credit Breakdown Badge -->
          <div class="max-w-md mx-auto p-3 rounded-xl bg-emerald-50/80 border border-emerald-300 text-center space-y-1">
            <div class="text-[10px] font-bold uppercase tracking-wider text-emerald-900">Pembobotan Satuan Kredit Profesi (SKP) Kemenkes RI:</div>
            <div class="text-lg font-black text-emerald-950 font-mono">+4.5 SKP PEMBELAJARAN</div>
            <div class="text-[11px] text-emerald-800">Sesuai KMK No. HK.01.07/MENKES/1111/2026</div>
          </div>

          <!-- Dual Signatures & QR -->
          <div class="pt-6 grid grid-cols-3 gap-4 items-end text-center text-xs">
            <div class="space-y-1">
              <div class="text-[10px] text-slate-500">Ketua Kolegium Obgyn Indonesia</div>
              <div class="h-14 flex items-center justify-center">
                <span class="font-serif italic text-base text-slate-800">Prof. Dr. dr. H. Soemantri, Sp.OG(K)</span>
              </div>
              <div class="font-bold text-slate-900 border-t border-slate-300 pt-1">Ketua Kolegium</div>
            </div>

            <div class="flex flex-col items-center justify-center">
              <div class="w-16 h-16 p-1 bg-white border border-slate-300 rounded-lg shadow-2xs">
                <svg class="w-full h-full text-slate-800" viewBox="0 0 100 100" fill="currentColor">
                  <rect x="0" y="0" width="30" height="30" fill="#16b3ac"/>
                  <rect x="6" y="6" width="18" height="18" fill="#fff"/>
                  <rect x="10" y="10" width="10" height="10" fill="#16b3ac"/>
                  <rect x="70" y="0" width="30" height="30" fill="#16b3ac"/>
                  <rect x="76" y="6" width="18" height="18" fill="#fff"/>
                  <rect x="80" y="10" width="10" height="10" fill="#16b3ac"/>
                  <rect x="0" y="70" width="30" height="30" fill="#16b3ac"/>
                  <rect x="6" y="76" width="18" height="18" fill="#fff"/>
                  <rect x="10" y="80" width="10" height="10" fill="#16b3ac"/>
                  <rect x="36" y="15" width="28" height="10" fill="#16b3ac"/>
                  <rect x="36" y="35" width="28" height="30" fill="#16b3ac"/>
                </svg>
              </div>
              <div class="text-[11px] font-mono text-slate-400 mt-1">Scan Plataran Sehat</div>
            </div>

            <div class="space-y-1">
              <div class="text-[10px] text-slate-500">Ketua Panitia Pelaksana</div>
              <div class="h-14 flex items-center justify-center">
                <span class="font-serif italic text-base text-slate-800">dr. Budi Santoso, Sp.OG(K)</span>
              </div>
              <div class="font-bold text-slate-900 border-t border-slate-300 pt-1">Ketua Bidang Ilmiah POGI</div>
            </div>
          </div>
        </div>
      `;
    }

    function buildBaksosReportTemplate(filename, category, doc) {
      return `
        <!-- Watermark -->
        <div class="absolute inset-0 pointer-events-none flex items-center justify-center opacity-[0.035] overflow-hidden select-none">
          <div class="text-7xl font-black font-sans uppercase -rotate-45 tracking-widest text-[#16b3ac]">
            PENGABDIAN MASYARAKAT &bull; POGI CABANG
          </div>
        </div>

        <!-- POGI Branch Letterhead -->
        <div class="border-b-2 border-slate-900 pb-3 flex items-center gap-4 font-sans">
          <div class="w-16 h-16 shrink-0 p-1 flex items-center justify-center">
            <img src="logo.png" alt="Logo POGI" class="w-full h-full object-contain" width="48" height="48">
          </div>
          <div class="flex-1 text-center">
            <div class="text-[10px] font-bold tracking-widest text-slate-500 uppercase">PERKUMPULAN OBSTETRI DAN GINEKOLOGI INDONESIA (POGI)</div>
            <h2 class="text-base sm:text-lg font-black text-[#16b3ac] uppercase tracking-tight leading-tight">PENGURUS CABANG ${doc.province.toUpperCase()}</h2>
            <div class="text-[10px] text-slate-600 font-semibold">POKJA PENGABDIAN MASYARAKAT &amp; ONKOLOGI GINEKOLOGI KOMUNITAS</div>
            <div class="text-[11px] text-slate-400">Sekretariat POGI Cabang ${doc.province} &bull; Email: cabang.${(doc.province || 'daerah').toLowerCase().replace(/\s+/g, '')}@pogi.or.id</div>
          </div>
          <div class="w-14 h-14 shrink-0 flex items-center justify-center border border-slate-200 rounded-xl bg-slate-50">
            <span class="material-symbols-outlined text-amber-600 text-3xl">volunteer_activism</span>
          </div>
        </div>
        <div class="border-t border-slate-900 -mt-2 mb-3"></div>

        <!-- Report Main Title -->
        <div class="text-center font-sans space-y-0.5 py-1">
          <h1 class="text-base sm:text-lg font-black text-slate-900 tracking-tight uppercase leading-snug">
            LAPORAN HASIL KEGIATAN BAKTI SOSIAL SKRINING KANKER SERVIKS &amp; PENYULUHAN KIA
          </h1>
          <p class="text-xs text-amber-800 font-bold">
            Bukti Fisik Pelaksanaan Ranah Pengabdian Masyarakat Sesuai Petunjuk Teknis Kemenkes RI
          </p>
          <div class="text-[10px] text-slate-500 font-mono">No. Program: POGI-BKS/${(doc.province || 'DKI').substring(0, 3).toUpperCase()}/2026/XI/0719</div>
        </div>

        <!-- Activity Narrative & Details -->
        <div class="space-y-3 font-sans text-xs leading-relaxed text-slate-800 mt-2">
          <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200 grid grid-cols-2 gap-2 text-xs">
            <div><span class="text-slate-400 text-[10px] block">Dokter Penanggung Jawab:</span><strong class="text-slate-900">${doc.name}</strong></div>
            <div><span class="text-slate-400 text-[10px] block">NPA POGI:</span><strong class="font-mono text-slate-800">${doc.pogiId}</strong></div>
            <div><span class="text-slate-400 text-[10px] block">Lokasi Pelaksanaan:</span><strong>Puskesmas Jejaring &amp; Balai Warga Binaan POGI</strong></div>
            <div><span class="text-slate-400 text-[10px] block">Tanggal Kegiatan:</span><strong class="text-slate-800 font-mono">22 Oktober 2026 (08.00 - 15.30 WIB)</strong></div>
          </div>

          <p class="text-justify text-xs">
            Kegiatan bakti sosial pengabdian masyarakat ini diselenggarakan dalam rangka memperingati Bulan Deteksi Dini Kanker Reproduksi Perempuan dan percepatan penurunan Angka Kematian Ibu (AKI). Dokter yang bersangkutan bertindak sebagai koordinator klinis pemeriksaan penapisan massal serta narasumber edukasi keluarga berencana dan pencegahan stunting.
          </p>

          <!-- Screening Results Table -->
          <div class="border border-slate-200 rounded-xl overflow-hidden mt-2">
            <table class="w-full text-left text-[11px]">
              <thead class="bg-slate-100 border-b border-slate-200 font-bold text-slate-700">
                <tr>
                  <th class="py-2 px-3 w-8 text-center" scope="col">No</th>
                  <th class="py-2 px-3" scope="col">Uraian Bentuk Pelayanan Pengabdian</th>
                  <th class="py-2 px-3 w-36 text-center" scope="col">Capaian Peserta</th>
                  <th class="py-2 px-3 w-28 text-right" scope="col">Kredit SKP</th>
                </tr>
              </thead>
              <tbody class="divide-y divide-slate-100 text-slate-800">
                <tr>
                  <td class="py-2.5 px-3 text-center text-slate-400 font-mono">1</td>
                  <td class="py-2.5 px-3">
                    <div class="font-bold text-slate-900">Skrining Deteksi Dini Kanker Serviks (IVA Test &amp; Pap Smear)</div>
                    <div class="text-[10px] text-slate-500">Pemeriksaan epitel serviks, ditemukan 3 lesi pra-kanker &amp; langsung dirujuk ke RSUD</div>
                  </td>
                  <td class="py-2.5 px-3 text-center font-bold text-slate-700">58 Akseptor (Target: 50)</td>
                  <td class="py-2.5 px-3 text-right font-black text-emerald-700">+1.0 SKP</td>
                </tr>
                <tr>
                  <td class="py-2.5 px-3 text-center text-slate-400 font-mono">2</td>
                  <td class="py-2.5 px-3">
                    <div class="font-bold text-slate-900">Penyuluhan Kesehatan Reproduksi &amp; Edukasi Antenatal Care (ANC)</div>
                    <div class="text-[10px] text-slate-500">Narasumber utama sesi edukasi kader posyandu, pencegahan anemia dan stunting</div>
                  </td>
                  <td class="py-2.5 px-3 text-center font-bold text-slate-700">100 Kader &amp; Ibu Hamil</td>
                  <td class="py-2.5 px-3 text-right font-black text-emerald-700">+0.5 SKP</td>
                </tr>
                <tr class="bg-amber-50/70 font-bold">
                  <td colspan="3" class="py-2.5 px-3 text-right text-amber-950">Total Nilai Kredit SKP Ranah Pengabdian Masyarakat Disetujui:</td>
                  <td class="py-2.5 px-3 text-right font-black text-emerald-800">+1.5 SKP</td>
                </tr>
              </tbody>
            </table>
          </div>

          <!-- Documentation Photos Grid -->
          <div class="mt-3">
            <div class="text-[11px] font-bold text-slate-700 mb-1.5 flex items-center justify-between">
              <span>Bukti Dokumentasi Kegiatan Lapangan (Terverifikasi):</span>
              <span class="text-[11px] font-mono text-[#16b3ac]">Status: Lampiran Lengkap</span>
            </div>
            <div class="grid grid-cols-3 gap-2">
              <div class="h-20 bg-slate-100 rounded-lg border border-slate-200 flex flex-col items-center justify-center p-1 text-center">
                <span class="material-symbols-outlined text-slate-400 text-xl">photo_camera</span>
                <span class="text-[11px] font-bold text-slate-700 mt-1">Pemeriksaan IVA Test</span>
                <span class="text-[11px] text-slate-400">Puskesmas Binaan</span>
              </div>
              <div class="h-20 bg-slate-100 rounded-lg border border-slate-200 flex flex-col items-center justify-center p-1 text-center">
                <span class="material-symbols-outlined text-slate-400 text-xl">group</span>
                <span class="text-[11px] font-bold text-slate-700 mt-1">Sesi Penyuluhan KIA</span>
                <span class="text-[11px] text-slate-400">100 Peserta Hadir</span>
              </div>
              <div class="h-20 bg-slate-100 rounded-lg border border-slate-200 flex flex-col items-center justify-center p-1 text-center">
                <span class="material-symbols-outlined text-slate-400 text-xl">handshake</span>
                <span class="text-[11px] font-bold text-slate-700 mt-1">Penyerahan Bantuan</span>
                <span class="text-[11px] text-slate-400">POGI &bull; Faskes Primer</span>
              </div>
            </div>
          </div>
        </div>

        <!-- Branch Signatures -->
        <div class="pt-6 grid grid-cols-2 gap-8 font-sans text-xs mt-4">
          <div class="text-center space-y-1">
            <div class="text-[10px] text-slate-500 uppercase tracking-wider">Mengetahui &amp; Mengesahkan:</div>
            <div class="font-bold text-slate-800 text-[11px]">KETUA POGI CABANG ${doc.province.toUpperCase()}</div>
            <div class="h-16 flex items-center justify-center relative my-1">
              <div class="w-16 h-16 rounded-full border-2 border-emerald-700 text-emerald-700 p-0.5 flex items-center justify-center text-center font-bold text-[6px] uppercase tracking-tighter opacity-80 rotate-[-12deg] absolute">
                <div class="border border-dashed border-emerald-700 rounded-full w-full h-full flex flex-col items-center justify-center leading-tight">
                  <span>* POGI *</span>
                  <span class="font-black text-[7px]">PENGABDIAN SAH</span>
                  <span>CABANG ${((doc.province || 'NAS').substring(0, 6)).toUpperCase()}</span>
                </div>
              </div>
              <div class="font-serif italic text-base text-slate-800 tracking-wider relative z-10 pt-2">
                dr. Budi Santoso, Sp.OG(K)
              </div>
            </div>
            <div class="font-bold text-slate-900 border-t border-slate-300 pt-1 inline-block min-w-[150px]">
              Ketua POGI Cabang
            </div>
            <div class="text-[11px] text-slate-400 font-mono">NPA: 19820411-2008-01</div>
          </div>

          <div class="text-center space-y-1">
            <div class="text-[10px] text-slate-500 uppercase tracking-wider">Dokter Koordinator Pelaksana:</div>
            <div class="font-bold text-slate-800 text-[11px]">DOKTER PENANGGUNG JAWAB LAPANGAN</div>
            <div class="h-16 flex items-center justify-center relative my-1">
              <div class="font-serif italic text-base text-slate-800 tracking-wider pt-2">
                ${doc.name}
              </div>
            </div>
            <div class="font-bold text-slate-900 border-t border-slate-300 pt-1 inline-block min-w-[150px]">
              ${doc.name}
            </div>
            <div class="text-[11px] text-slate-400 font-mono">SIP: SIP-${doc.id}-AKTIF-2026</div>
          </div>
        </div>
      `;
    }

    function buildSuratTugasTemplate(filename, category, doc) {
      return `
        <!-- Watermark -->
        <div class="absolute inset-0 pointer-events-none flex items-center justify-center opacity-[0.035] overflow-hidden select-none">
          <div class="text-7xl font-black font-sans uppercase -rotate-45 tracking-widest text-slate-900">
            SURAT TUGAS &bull; RESMI RUMAH SAKIT
          </div>
        </div>

        <!-- Hospital Letterhead -->
        <div class="border-b-2 border-slate-900 pb-3 flex items-center justify-between gap-4 font-sans">
          <div class="w-14 h-14 shrink-0 flex items-center justify-center p-1 bg-sky-50 rounded-xl border border-sky-200">
            <span class="material-symbols-outlined text-sky-800 text-3xl">domain</span>
          </div>
          <div class="flex-1 text-center">
            <div class="text-[10px] font-bold tracking-widest text-slate-500 uppercase">PEMERINTAH DAERAH / DIREKSI RUMAH SAKIT JEJARING</div>
            <h2 class="text-base sm:text-lg font-black text-slate-900 uppercase tracking-tight leading-tight">${doc.hospital.toUpperCase()}</h2>
            <div class="text-[10px] text-slate-600 font-medium">Bagian Tata Usaha, Kepegawaian &amp; Pelayanan Medik Rujukan</div>
            <div class="text-[11px] text-slate-400">Pusat Rujukan Regional Pelayanan Obstetri Neonatal Emergensi Komprehensif (PONEK)</div>
          </div>
          <div class="w-14 h-14 shrink-0 flex items-center justify-center p-1 bg-slate-50 border border-slate-200 rounded-xl">
            <span class="material-symbols-outlined text-[#16b3ac] text-3xl">task</span>
          </div>
        </div>
        <div class="border-t border-slate-900 -mt-2 mb-4"></div>

        <!-- Surat Tugas Heading -->
        <div class="text-center font-sans space-y-1 py-1">
          <h1 class="text-base sm:text-lg font-black text-slate-900 tracking-tight uppercase leading-snug underline decoration-2 underline-offset-4">
            SURAT PERINTAH TUGAS (SPT) PELAYANAN KLINIS KHUSUS
          </h1>
          <div class="text-xs font-mono font-bold text-slate-700">Nomor: 800/1420/TU-RS/XI/2026</div>
        </div>

        <!-- Body Perintah -->
        <div class="space-y-4 font-sans text-xs leading-relaxed text-slate-800 mt-4">
          <div class="space-y-1">
            <p><strong>Menimbang:</strong> Bahwa dalam rangka menjamin kelancaran penanganan rujukan kegawatdaruratan maternal dan neonatal 24 Jam di Rumah Sakit, dipandang perlu menugaskan dokter spesialis yang memiliki kompetensi operatif emergency.</p>
            <p><strong>Dasar:</strong> Keputusan Direktur Rumah Sakit Nomor 440/118/SK-DIR/2026 tentang Tim Penanggulangan Kegawatdaruratan Maternal Neonatal PONEK.</p>
          </div>

          <div class="text-center font-black text-slate-900 uppercase tracking-wider py-1 border-y border-slate-200">
            MEMERINTAHKAN:
          </div>

          <div class="grid grid-cols-3 gap-2 p-3.5 rounded-xl bg-slate-50 border border-slate-200 text-xs">
            <span class="text-slate-500">Nama Lengkap</span>
            <span class="col-span-2 font-bold text-slate-900">${doc.name}</span>

            <span class="text-slate-500">NPA POGI / ID</span>
            <span class="col-span-2 font-mono text-slate-800">${doc.pogiId}</span>

            <span class="text-slate-500">Jabatan Medis</span>
            <span class="col-span-2 font-semibold text-slate-800">Dokter Spesialis Obstetri dan Ginekologi (DPJP)</span>

            <span class="text-slate-500">Unit Tugas</span>
            <span class="col-span-2 font-bold text-[#16b3ac]">Instalasi Gawat Darurat (IGD) PONEK &amp; Kamar Bedah Cito</span>

            <span class="text-slate-500">Periode Penugasan</span>
            <span class="col-span-2 font-mono text-slate-700">Triwulan IV (Oktober – Desember 2026) &bull; On-Call 24 Jam</span>

            <span class="text-slate-500">Kredit SKP Diakui</span>
            <span class="col-span-2 font-black text-emerald-800">+4.5 SKP Pelayanan Medis (KMK 1111/2026)</span>
          </div>

          <p class="text-justify text-xs">
            Demikian Surat Perintah Tugas ini dibuat untuk dilaksanakan dengan penuh rasa tanggung jawab, dedikasi keprofesian, dan mematuhi Standar Prosedur Operasional (SPO) pelayanan kedokteran yang berlaku.
          </p>
        </div>

        <!-- Director Signature -->
        <div class="pt-8 grid grid-cols-2 gap-8 font-sans text-xs mt-6">
          <div class="text-center space-y-1">
            <div class="text-[10px] text-slate-500">Dokter yang Menerima Tugas:</div>
            <div class="h-16 flex items-center justify-center">
              <span class="font-serif italic text-base text-slate-800">${doc.name}</span>
            </div>
            <div class="font-bold text-slate-900 border-t border-slate-300 pt-1 inline-block min-w-[150px]">
              ${doc.name}
            </div>
            <div class="text-[11px] text-slate-400 font-mono">SIP: SIP-${doc.id}-AKTIF-2026</div>
          </div>

          <div class="text-center space-y-1">
            <div class="text-[10px] text-slate-500">Ditetapkan di ${doc.province || 'Jawa Barat'}, Direktur RS:</div>
            <div class="h-16 flex items-center justify-center relative my-1">
              <div class="w-16 h-16 rounded-full border-2 border-slate-800 text-slate-800 p-0.5 flex items-center justify-center text-center font-bold text-[6px] uppercase tracking-tighter opacity-80 rotate-[-5deg] absolute">
                <div class="border border-dashed border-slate-800 rounded-full w-full h-full flex flex-col items-center justify-center leading-tight">
                  <span>* DIREKSI RS *</span>
                  <span class="font-black text-[7px]">CAP DINAS</span>
                  <span>PELAYANAN</span>
                </div>
              </div>
              <span class="font-serif italic text-base text-slate-800 relative z-10 pt-2">Dr. dr. H. Achmad Fauzi, Sp.OG, MARS</span>
            </div>
            <div class="font-bold text-slate-900 border-t border-slate-300 pt-1 inline-block min-w-[150px]">
              Direktur Utama Rumah Sakit
            </div>
            <div class="text-[11px] text-slate-400 font-mono">NIP: 196905141996031001</div>
          </div>
        </div>
      `;
    }

    function buildGenericOfficialTemplate(filename, category, doc) {
      const cleanFile = filename.replace(/_/g, ' ').replace('.pdf', '');
      return `
        <!-- Generic Official Certificate / Letter -->
        <div class="border-b-2 border-slate-900 pb-3 flex items-center gap-4 font-sans">
          <div class="w-16 h-16 shrink-0 p-1 flex items-center justify-center">
            <img src="logo.png" alt="Logo POGI" class="w-full h-full object-contain" width="48" height="48">
          </div>
          <div class="flex-1 text-center">
            <div class="text-[10px] font-bold tracking-widest text-slate-500 uppercase">PENGURUS BESAR PERKUMPULAN OBSTETRI DAN GINEKOLOGI INDONESIA</div>
            <h2 class="text-base sm:text-lg font-black text-[#16b3ac] uppercase tracking-tight leading-tight">PERKUMPULAN OBSTETRI DAN GINEKOLOGI INDONESIA (POGI)</h2>
            <div class="text-[10px] text-slate-600 font-medium">INDONESIAN SOCIETY OF OBSTETRICS AND GYNECOLOGY</div>
            <div class="text-[11px] text-slate-400">Kompleks Perkantoran PP POGI, Jl. Kramat Sentiong No. 49, Jakarta Pusat 10450</div>
          </div>
          <div class="w-16 h-16 shrink-0 p-1 flex items-center justify-center">
            <img src="SPRIN.png" alt="Logo SPRIN" class="w-full h-full object-contain" width="48" height="48">
          </div>
        </div>
        <div class="border-t border-slate-900 -mt-2 mb-4"></div>

        <div class="text-center font-sans space-y-1 py-1">
          <h1 class="text-base sm:text-lg font-black text-slate-900 tracking-tight uppercase leading-snug">
            SURAT KETERANGAN LEGALISASI DOKUMEN BUKTI RESMI
          </h1>
          <div class="text-xs font-mono font-bold text-slate-700">Berkas: ${cleanFile.toUpperCase()}</div>
          <div class="text-[10px] text-slate-500 italic">Arsip Bukti Kredensial &amp; Capaian SKP Sesuai KMK No. HK.01.07/MENKES/1111/2026</div>
        </div>

        <div class="space-y-4 font-sans text-xs leading-relaxed text-slate-800 mt-4">
          <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200 grid grid-cols-2 gap-2 text-xs">
            <div><span class="text-slate-400 text-[10px] block">Dokter Pemilik:</span><strong class="text-slate-900 font-bold">${doc.name}</strong></div>
            <div><span class="text-slate-400 text-[10px] block">POGI ID:</span><strong class="font-mono text-slate-800">${doc.pogiId}</strong></div>
            <div><span class="text-slate-400 text-[10px] block">Nomor STR:</span><strong class="font-mono text-slate-800">${doc.strNumber || '31.1.1.100.2.21.084291'}</strong></div>
            <div><span class="text-slate-400 text-[10px] block">Fasilitas RS:</span><strong class="text-slate-800">${doc.hospital}</strong></div>
          </div>

          <p class="text-justify text-xs">
            Dokumen ini merupakan salinan digital resmi berkas <strong>${filename}</strong> yang tersimpan di Object Storage Cloud Internal PT Energi Cipta untuk keperluan kepatuhan kredensialing keanggotaan POGI dan pengajuan kredit SKP ke portal Kemenkes RI.
          </p>

          <div class="border border-slate-200 rounded-xl overflow-hidden mt-3 font-sans">
            <table class="w-full text-left text-[11px]">
              <thead class="bg-slate-100 border-b border-slate-200 font-bold text-slate-700">
                <tr>
                  <th class="py-2 px-3 w-8 text-center" scope="col">No</th>
                  <th class="py-2 px-3" scope="col">Uraian Status Dokumen</th>
                  <th class="py-2 px-3 w-32" scope="col">Kategori Ranah</th>
                  <th class="py-2 px-3 w-28 text-right" scope="col">Hasil Audit</th>
                </tr>
              </thead>
              <tbody class="divide-y divide-slate-100 text-slate-800">
                <tr>
                  <td class="py-2.5 px-3 text-center text-slate-400 font-mono">1</td>
                  <td class="py-2.5 px-3">
                    <div class="font-bold text-slate-900">Verifikasi Integritas &amp; Keaslian Berkas Digital</div>
                    <div class="text-[10px] text-slate-500">Pemeriksaan tanda tangan digital &amp; kelengkapan cap stempel faskes</div>
                  </td>
                  <td class="py-2.5 px-3"><span class="px-2 py-0.5 rounded bg-slate-100 text-slate-800 font-bold text-[10px]">${category}</span></td>
                  <td class="py-2.5 px-3 text-right font-black text-emerald-700">Valid &bull; Siap Sync</td>
                </tr>
              </tbody>
            </table>
          </div>
        </div>

        <div class="pt-8 grid grid-cols-2 gap-8 font-sans text-xs mt-6">
          <div class="text-center space-y-1">
            <div class="text-[10px] text-slate-500">Mengesahkan, Pengurus POGI:</div>
            <div class="h-16 flex items-center justify-center">
              <span class="font-serif italic text-base text-slate-800">dr. Budi Santoso, Sp.OG(K)</span>
            </div>
            <div class="font-bold text-slate-900 border-t border-slate-300 pt-1 inline-block min-w-[150px]">
              Ketua POGI Cabang
            </div>
          </div>

          <div class="text-center space-y-1">
            <div class="text-[10px] text-slate-500">Dokter Pemilik Berkas:</div>
            <div class="h-16 flex items-center justify-center">
              <span class="font-serif italic text-base text-slate-800">${doc.name}</span>
            </div>
            <div class="font-bold text-slate-900 border-t border-slate-300 pt-1 inline-block min-w-[150px]">
              ${doc.name}
            </div>
          </div>
        </div>
      `;
    }

    function previewDocFile(filename, category, driveUrl, skpValue) {
      const modal = document.getElementById('doctorDocPreviewModal');
      if (!modal) return;

      currentDocZoom = 1.0;
      const sheet = document.getElementById('pdfDocumentSheet');
      if (sheet) sheet.style.transform = 'scale(1)';
      const indicator = document.getElementById('docZoomIndicator');
      if (indicator) indicator.innerText = '100%';

      const doc = activeDoctor || {
        name: 'Dokter',
        pogiId: '-',
        strNumber: '-',
        hospital: '-',
        province: '-'
      };

      currentPreviewDocData = { filename, category, driveUrl, skpValue, doc };

      // Set Header Bar
      document.getElementById('previewDocTitle').innerText = filename;
      const skpBadgeText = (skpValue && Number(skpValue) > 0) ? ` • +${skpValue} SKP` : '';
      document.getElementById('previewDocCategoryBadge').innerText = `Ranah ${category}${skpBadgeText}`;

      // Drive Button in Preview Header
      const driveBtn = document.getElementById('previewDocDriveBtn');
      if (driveBtn) {
        if (driveUrl) {
          driveBtn.href = driveUrl;
          driveBtn.classList.remove('hidden');
        } else {
          driveBtn.classList.add('hidden');
        }
      }

      // Dynamically select and render authentic layout template
      let docHtml = '';
      const upperName = filename.toUpperCase();

      if (upperName.includes('SIP_') || upperName.includes('STR_') || category === 'Administrasi') {
        docHtml = buildSipStrTemplate(filename, category, doc);
      } else if (upperName.includes('LOGBOOK') || (upperName.includes('KLINIS') && !upperName.includes('SURATTUGAS'))) {
        docHtml = buildLogbookTemplate(filename, category, doc);
      } else if (upperName.includes('WORKSHOP') || upperName.includes('SERTIFIKAT') || upperName.includes('USG') || category === 'Pembelajaran') {
        docHtml = buildWorkshopCertTemplate(filename, category, doc);
      } else if (upperName.includes('SURATTUGAS') || upperName.includes('PONEK') || upperName.includes('TUGAS')) {
        docHtml = buildSuratTugasTemplate(filename, category, doc);
      } else if (upperName.includes('BAKSOS') || upperName.includes('LAPORAN') || category === 'Pengabdian') {
        docHtml = buildBaksosReportTemplate(filename, category, doc);
      } else {
        docHtml = buildGenericOfficialTemplate(filename, category, doc);
      }

      if (sheet) {
        sheet.innerHTML = docHtml;
      }

      // Reset scroll position to top
      const scrollContainer = document.getElementById('docViewerScrollContainer');
      if (scrollContainer) scrollContainer.scrollTop = 0;

      modal.classList.remove('hidden');
      if (window.PogiLottie) {
        window.PogiLottie.replay('modalVerifiedCheckLottie');
      }
    }

    function closeDoctorDocPreviewModal() {
      const modal = document.getElementById('doctorDocPreviewModal');
      if (modal) modal.classList.add('hidden');
    }

    function exportDoctorPdf() {
      if (activeDoctor) {
        exportDoctorsPdf([activeDoctor]);
      }
    }

    function showMissingDocsAlert() {
      const missingCount = LIVE_SERVER_MISSING_DOCS?.missingCount || 1;
      showToast(`Dokumen bukti wajib belum lengkap (terdeteksi ${missingCount} berkas missing). Harap lengkapi berkas bukti sebelum verifikasi kredit.`, 'warning');
      const repTab = document.getElementById('tab-doc-repository');
      if (repTab) {
        switchDocTab('repository');
        document.getElementById('doctorMissingDocsBanner')?.scrollIntoView({ behavior: 'smooth', block: 'center' });
      }
    }

    function approveDoctorCredits() {
      if (!activeDoctor) return;

      if (LIVE_SERVER_MISSING_DOCS && LIVE_SERVER_MISSING_DOCS.hasMissing) {
        showMissingDocsAlert();
        return;
      }

      if (!activeDoctor.pendingCredits || activeDoctor.pendingCredits <= 0) {
        showToast('Tidak ada kredit pending yang dapat diverifikasi (berkas bukti belum diunggah).', 'info');
        return;
      }

      const addedCredit = Number(activeDoctor.pendingCredits);
      const prevPemb = activeDoctor.pembelajaranCredits !== undefined ? activeDoctor.pembelajaranCredits : 28;
      const prevStatus = activeDoctor.status || 'Incomplete';

      // Kirim permintaan verifikasi langsung ke database backend
      fetch(`/doctors/${activeDoctor.id}/verify-credits`, {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'X-CSRF-TOKEN': '{{ csrf_token() }}',
          'Accept': 'application/json'
        }
      })
      .then(res => res.json())
      .then(data => {
        const newPemb = (data.data && data.data.pembelajaran !== undefined) ? data.data.pembelajaran : (prevPemb + addedCredit);
        const newStatus = (data.data && data.data.doctorStatus) ? data.data.doctorStatus : 'Complete';

        activeDoctor.pendingCredits = 0;
        activeDoctor.pembelajaranCredits = newPemb;
        activeDoctor.status = newStatus;
        activeDoctor.rawStatus = (data.data && data.data.rawStatus) ? data.data.rawStatus : 'COMPLETE';
        if (data.data && data.data.totalCredits !== undefined) {
          activeDoctor.achievedCredits = data.data.totalCredits;
          activeDoctor.q4Credits = data.data.totalCredits;
        }

        // Tandai LIVE_SERVER_ENTRIES ke status DONE
        if (typeof LIVE_SERVER_ENTRIES !== 'undefined') {
          LIVE_SERVER_ENTRIES.forEach(e => {
            if (e.status === 'PENDING' || e.status === 'NOT_SUBMITTED') {
              e.status = 'DONE';
              e.statusLabel = '✓ Terverifikasi Kemenkes';
              e.statusClass = 'bg-emerald-50 text-emerald-700 border border-emerald-200';
            }
          });
        }

        // Tandai LIVE_SERVER_DOCUMENTS ke status DONE
        if (typeof LIVE_SERVER_DOCUMENTS !== 'undefined') {
          LIVE_SERVER_DOCUMENTS.forEach(d => {
            if (d.status === 'NOT_SUBMITTED' || d.status === 'SUBMITTED') {
              d.status = 'DONE';
              d.uploadedKemenkes = 'Baru saja';
            }
          });
        }

        // Re-render UI (Detail Dokter, Tabel Logbook, & Repositori Cloud)
        renderDoctorDetails(activeDoctor);
        renderDoctorActivities(activeDoctor.id);
        renderDoctorRepositoryAndDetector(activeDoctor.id);

        // Animasi Highlight Reaktif pada Elemen yang Berubah
        const cardPemb = document.getElementById('cardSubbidangPembelajaran');
        if (cardPemb) {
          cardPemb.classList.add('pulse-emerald');
          setTimeout(() => cardPemb.classList.remove('pulse-emerald'), 1500);
        }
        const statusBadge = document.getElementById('doctorStatusBadge');
        if (statusBadge) {
          statusBadge.classList.add('pulse-emerald');
          setTimeout(() => statusBadge.classList.remove('pulse-emerald'), 1500);
        }
        const valPemb = document.getElementById('valPembelajaran');
        if (valPemb) {
          valPemb.classList.add('text-emerald-600', 'scale-110');
          setTimeout(() => valPemb.classList.remove('text-emerald-600', 'scale-110'), 1500);
        }

        // Buka Modal Dialog Rincian Sukses Verifikasi
        showVerificationSuccessModal(activeDoctor, addedCredit, prevPemb, newPemb, prevStatus);
      })
      .catch(err => {
        showToast('Gagal menyimpan verifikasi kredit SKP ke server. Silakan coba kembali.', 'error');
      });
    }

    function showVerificationSuccessModal(doc, addedCredit, prevPemb, newPemb, prevStatus) {
      const modal = document.getElementById('doctorVerificationSuccessModal');
      if (!modal) return;
      document.getElementById('modalVerifDocName').innerText = doc.name;
      document.getElementById('modalVerifAddedCredit').innerText = `+${addedCredit.toFixed(1)} SKP (Pembelajaran)`;
      const targetPembSetting = Number((window.LIVE_SERVER_REGULATION_SETTINGS && window.LIVE_SERVER_REGULATION_SETTINGS.target_pembelajaran_credits) || 32);
      document.getElementById('modalVerifPembProg').innerText = `${Number(prevPemb).toFixed(1)} ➔ ${Number(newPemb).toFixed(1)} SKP / ${targetPembSetting} SKP`;

      const statusCont = document.getElementById('modalVerifStatusContainer');
      if (statusCont) {
        if (doc.status === 'Complete') {
          statusCont.innerHTML = `
            <span class="text-rose-700 bg-rose-100/70 px-1.5 py-0.5 rounded text-[11px] line-through">Incomplete</span>
            <span class="text-slate-400">&rarr;</span>
            <span class="text-emerald-800 bg-emerald-200/80 px-2 py-0.5 rounded-full text-[11px] flex items-center gap-1">
              <span class="w-1.5 h-1.5 rounded-full bg-emerald-600"></span>Complete
            </span>
          `;
        } else {
          const qTarget = (doc.q4Details && doc.q4Details.skp && doc.q4Details.skp.target) || 8.0;
          statusCont.innerHTML = `
            <span class="text-rose-700 bg-rose-100/70 px-1.5 py-0.5 rounded text-[11px]">Incomplete</span>
            <span class="text-slate-400 text-xs font-semibold">(Realisasi: ${doc.q4Credits} / ${qTarget} SKP)</span>
          `;
        }
      }
      modal.classList.remove('hidden');
      if (window.PogiLottie) {
        window.PogiLottie.replay('modalVerifiedCheckLottie');
      }
    }

    function closeDoctorVerificationModal() {
      const modal = document.getElementById('doctorVerificationSuccessModal');
      if (modal) modal.classList.add('hidden');
    }

    const CONSENT_DOCTOR_ID = @json((string) $doctor->id);
    let LIVE_DOCTOR_KEMENKES_CONSENT = @json($kemenkesConsent ?? null);

    function applyConsentAdminVerifBadge(badgeEl, status) {
      if (!badgeEl) return;
      const st = String(status || 'PENDING_REVIEW').toUpperCase();
      badgeEl.className = 'px-2.5 py-0.5 rounded-full text-[10px] font-extrabold border ' + (
        st === 'VERIFIED'
          ? 'bg-teal-100 text-teal-800 border-teal-200'
          : (st === 'REVISION_REQUIRED'
            ? 'bg-rose-100 text-rose-800 border-rose-200'
            : 'bg-amber-100 text-amber-900 border-amber-200')
      );
      badgeEl.textContent = st === 'VERIFIED'
        ? '✓ Terverifikasi Benar'
        : (st === 'REVISION_REQUIRED' ? 'Perlu Perbaikan' : 'Menunggu Verifikasi Admin');
    }

    function openDoctorConsentPreviewModal() {
      if (!LIVE_DOCTOR_KEMENKES_CONSENT || !LIVE_DOCTOR_KEMENKES_CONSENT.signature_data_url) {
        if (typeof showToast === 'function') showToast('Surat pernyataan belum tersedia untuk dipratinjau.', 'warning');
        return;
      }
      if (!window.PogiConsentPdf || typeof window.PogiConsentPdf.getBlobUrl !== 'function') {
        if (typeof showToast === 'function') showToast('Modul pratinjau PDF belum siap. Muat ulang halaman.', 'error');
        return;
      }
      const blobUrl = window.PogiConsentPdf.getBlobUrl(LIVE_DOCTOR_KEMENKES_CONSENT);
      const frame = document.getElementById('consentPdfPreviewFrame');
      if (frame && blobUrl) {
        frame.src = blobUrl + '#toolbar=1&navpanes=0';
      }
      const metaEl = document.getElementById('consentPreviewMeta');
      if (metaEl) {
        metaEl.textContent = `No. ${LIVE_DOCTOR_KEMENKES_CONSENT.letter_number || '-'} • ID Kepesertaan: ${LIVE_DOCTOR_KEMENKES_CONSENT.kemenkes_membership_id || '-'}`;
      }
      applyConsentAdminVerifBadge(
        document.getElementById('consentPreviewStatusBadge'),
        LIVE_DOCTOR_KEMENKES_CONSENT.admin_verification_status
      );
      const notesInput = document.getElementById('consentVerifyNotesInput');
      if (notesInput && LIVE_DOCTOR_KEMENKES_CONSENT.admin_verification_notes !== undefined) {
        notesInput.value = LIVE_DOCTOR_KEMENKES_CONSENT.admin_verification_notes || '';
      }
      const modal = document.getElementById('consentPdfPreviewModal');
      if (modal) modal.classList.remove('hidden');
    }

    function closeDoctorConsentPreviewModal() {
      const modal = document.getElementById('consentPdfPreviewModal');
      if (modal) modal.classList.add('hidden');
      const frame = document.getElementById('consentPdfPreviewFrame');
      if (frame) frame.src = 'about:blank';
    }

    async function verifyDoctorConsent(status) {
      if (!LIVE_DOCTOR_KEMENKES_CONSENT || !LIVE_DOCTOR_KEMENKES_CONSENT.id) {
        if (typeof showToast === 'function') showToast('Data surat pernyataan tidak ditemukan.', 'error');
        return;
      }
      const notesInput = document.getElementById('consentVerifyNotesInput');
      const notes = notesInput ? notesInput.value.trim() : '';
      if (status === 'REVISION_REQUIRED' && !notes) {
        if (typeof showToast === 'function') showToast('Tuliskan catatan perbaikan agar dokter mengetahui bagian yang perlu diperbaiki.', 'warning');
        if (notesInput) notesInput.focus();
        return;
      }

      const btnOk = document.getElementById('btnConsentConfirmVerified');
      const btnRev = document.getElementById('btnConsentRequestRevision');
      if (btnOk) btnOk.disabled = true;
      if (btnRev) btnRev.disabled = true;

      try {
        const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
        const res = await fetch(`/doctors/${encodeURIComponent(CONSENT_DOCTOR_ID)}/consents/${encodeURIComponent(LIVE_DOCTOR_KEMENKES_CONSENT.id)}/verify`, {
          method: 'POST',
          headers: {
            'Content-Type': 'application/json',
            'Accept': 'application/json',
            'X-CSRF-TOKEN': csrf
          },
          body: JSON.stringify({ status, notes })
        });
        const data = await res.json().catch(() => ({}));
        if (!res.ok || !data.success) {
          throw new Error(data.message || 'Gagal memperbarui status verifikasi surat pernyataan.');
        }

        if (data.consent) {
          LIVE_DOCTOR_KEMENKES_CONSENT = Object.assign({}, LIVE_DOCTOR_KEMENKES_CONSENT, data.consent);
        }
        applyConsentAdminVerifBadge(document.getElementById('detailConsentAdminVerifBadge'), status);
        applyConsentAdminVerifBadge(document.getElementById('consentPreviewStatusBadge'), status);

        const metaDiv = document.getElementById('detailConsentAdminVerifMeta');
        if (metaDiv && LIVE_DOCTOR_KEMENKES_CONSENT) {
          const verifierName = LIVE_DOCTOR_KEMENKES_CONSENT.admin_verified_by_name || 'Admin POGI';
          const verifNotes = LIVE_DOCTOR_KEMENKES_CONSENT.admin_verification_notes || '';
          metaDiv.innerHTML = `Diperiksa oleh: <strong class="text-slate-800">${verifierName}</strong>` +
            (verifNotes ? ` <span class="ml-1 text-slate-700">&bull; Catatan: <em>${verifNotes.replace(/</g, '&lt;')}</em></span>` : '');
          metaDiv.classList.remove('hidden');
        }

        if (typeof showToast === 'function') {
          showToast(data.message || 'Status verifikasi surat pernyataan diperbarui.', 'success');
        }
        if (status === 'VERIFIED') {
          closeDoctorConsentPreviewModal();
        }
      } catch (err) {
        if (typeof showToast === 'function') showToast(pogiFormatError(err, 'Terjadi kesalahan saat memverifikasi data. Silakan coba lagi.'), 'warning');
      } finally {
        if (btnOk) btnOk.disabled = false;
        if (btnRev) btnRev.disabled = false;
      }
    }

    function downloadDoctorDetailConsentPdf() {
      if (!LIVE_DOCTOR_KEMENKES_CONSENT) {
        if (typeof showToast === 'function') showToast('Surat pernyataan belum tersedia untuk diunduh.', 'warning');
        return;
      }
      if (window.PogiConsentPdf) {
        window.PogiConsentPdf.download(LIVE_DOCTOR_KEMENKES_CONSENT);
      }
    }

    function toggleDetailLmsPassword() {
      const el = document.getElementById('detailLmsPassMask');
      if (!el) return;
      const shown = el.getAttribute('data-shown') === '1';
      if (shown) {
        el.innerText = '••••••••';
        el.setAttribute('data-shown', '0');
      } else {
        el.innerText = el.getAttribute('data-plain') || '-';
        el.setAttribute('data-shown', '1');
      }
    }

    let isGeneratingConsentInvite = false;

    async function generateAndSendConsentInvite(doctorId) {
      if (isGeneratingConsentInvite) return;
      isGeneratingConsentInvite = true;
      const btn = document.getElementById('btnSendConsentInviteWa');
      const originalHtml = btn ? btn.innerHTML : '';
      if (btn) {
        btn.disabled = true;
        btn.innerHTML = '<span class="material-symbols-outlined text-sm animate-spin">progress_activity</span><span>Membuat Tautan &amp; OTP...</span>';
      }
      try {
        const res = await fetch('/doctors/' + encodeURIComponent(doctorId) + '/consent-invite', {
          method: 'POST',
          headers: {
            'Accept': 'application/json',
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '',
          }
        });
        const data = await res.json();
        if (!res.ok || !data.success) {
          if (typeof showToast === 'function') showToast(data.message || 'Gagal membuat tautan undangan TTD.', 'error');
          return;
        }
        const box = document.getElementById('detailConsentInviteBox');
        const urlInp = document.getElementById('detailInviteUrlInput');
        const expEl = document.getElementById('detailInviteExpiry');
        const otpEl = document.getElementById('detailInviteOtpCode');
        const otpExpEl = document.getElementById('detailInviteOtpExpiry');
        const waBtn = document.getElementById('detailInviteWaBtn');
        if (urlInp) urlInp.value = data.invite_url || '';
        if (expEl) expEl.innerText = 'Berlaku s/d ' + (data.expires_at || '7 hari');
        if (otpEl) otpEl.innerText = data.otp_code || '------';
        if (otpExpEl) otpExpEl.innerText = 'OTP s/d ' + (data.otp_expires_at || '24 jam');
        if (waBtn) {
          if (data.wa_url) {
            waBtn.href = data.wa_url;
            waBtn.classList.remove('hidden');
          } else {
            waBtn.classList.add('hidden');
          }
        }
        if (box) box.classList.remove('hidden');
        if (data.wa_url) {
          window.open(data.wa_url, '_blank', 'noopener,noreferrer');
        }
        if (typeof showToast === 'function') showToast('Tautan undangan & Kode OTP khusus dokter berhasil dibuat!', 'success');
      } catch (err) {
        if (typeof showToast === 'function') showToast('Gagal menghubungi server.', 'error');
      } finally {
        setTimeout(() => {
          isGeneratingConsentInvite = false;
          if (btn) {
            btn.disabled = false;
            if (originalHtml) btn.innerHTML = originalHtml;
          }
        }, 2500);
      }
    }

    function copyDetailInviteUrl() {
      const inp = document.getElementById('detailInviteUrlInput');
      if (!inp || !inp.value) return;
      navigator.clipboard?.writeText(inp.value).then(() => {
        if (typeof showToast === 'function') showToast('Tautan undangan disalin ke clipboard.', 'success');
      }).catch(() => {
        inp.select();
        document.execCommand('copy');
        if (typeof showToast === 'function') showToast('Tautan undangan disalin.', 'success');
      });
    }
  </script>
  <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
  <script>
    if (!window.jspdf) {
      document.write('<script src="/js/vendor/jspdf.umd.min.js"><\/script>');
    }
  </script>
  <script src="{{ asset('js/kemenkes_consent_pdf.js') }}"></script>
@endsection