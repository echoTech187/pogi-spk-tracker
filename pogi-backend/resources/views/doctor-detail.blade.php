@extends('layouts.app')

@section('title', 'POGI SKP Tracker - Dashboard Pemantauan SKP Nasional')

@section('content')

  <!-- CONTENT WRAPPER -->
  <div class="space-y-6 page-fade-in">

    @if(!$doctor)
      <!-- Empty State: Data Dokter Tidak Ditemukan -->
      <div class="p-10 sm:p-14 rounded-3xl text-center space-y-4">
        <div class=" w-16 h-16 mx-auto rounded-2xl text-slate-500 flex items-center justify-center">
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

      $reg = $regulationSettings ?? $activeRegulationSettings ?? null;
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
    <div class="neu-surface p-4 sm:p-6 rounded-2xl sm:rounded-3xl space-y-4">
      <!-- Top Row: Back button + POGI ID + Status -->
      <div class="flex items-center justify-between gap-2">
        <div class="flex items-center gap-2 min-w-0">
          <a href="{{ url('/doctors') }}" onclick="if(window.history.length>1){event.preventDefault();window.history.back();}" aria-label="Kembali" class="w-9 h-9 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 inline-flex items-center justify-center shrink-0 transition">
            <span class="material-symbols-outlined text-xl" aria-hidden="true">chevron_left</span>
          </a>
          <span id="doctorPogiId"
            class="px-2.5 py-1 rounded-lg bg-emerald-50 text-[#16b3ac] border border-emerald-200 font-mono text-[11px] font-black whitespace-nowrap">#{{ ltrim((string) ($doctor->npa_pogi ?? ('POGI-' . substr($doctor->id ?? 'DOC', 0, 8))), '#') }}</span>
        </div>
        <span id="doctorStatusBadge"
          class="px-2.5 py-1 rounded-full text-[11px] font-extrabold {{ $isComplete ? 'bg-emerald-50 text-[#16b3ac] border border-emerald-200' : 'bg-rose-50 text-rose-700 border border-rose-200' }} inline-flex items-center gap-1.5 whitespace-nowrap shrink-0">
          <span class="w-1.5 h-1.5 rounded-full {{ $isComplete ? 'bg-emerald-500' : 'bg-rose-500' }}"></span>
          <span>{{ $isComplete ? 'Terpenuhi' : 'Belum Terpenuhi' }}</span>
        </span>
      </div>

      <!-- Identity -->
      <div class="flex items-center gap-3.5 pt-1 border-t border-slate-200/70 min-w-0">
        <div id="doctorAvatar"
          class="w-12 h-12 sm:w-16 sm:h-16 rounded-2xl bg-gradient-to-br from-[#0d9488] via-[#16b3ac] to-[#0284c7] text-white font-extrabold text-base sm:text-xl flex items-center justify-center shrink-0 shadow-md ring-2 ring-white/90">
          {{ $initials }}
        </div>
        <div class="min-w-0 flex-1">
          <h1 id="doctorName" class="text-base sm:text-2xl font-black text-slate-900 tracking-tight leading-snug break-words">{{ $doctor->full_name ?? 'Detail Dokter' }}</h1>
          <p id="doctorSpecialty" class="text-xs text-slate-500 font-semibold mt-0.5">{{ (empty($doctor->specialization_title) || trim($doctor->specialization_title) === 'Sp.OG') ? 'Dokter Spesialis Obstetri & Ginekologi' : $doctor->specialization_title }}</p>
        </div>
      </div>

      <!-- Doctor Metadata (Clean 1-card Key-Value on mobile, 4-col on lg+) -->
      <div class="rounded-2xl bg-slate-50/90 border border-slate-200/75 divide-y lg:divide-y-0 lg:divide-x divide-slate-200/75 grid grid-cols-1 lg:grid-cols-4 text-xs">
        <div class="p-3 sm:p-3.5 flex items-center justify-between lg:block gap-3">
          <div class="text-[11px] text-slate-500 font-bold flex items-center gap-1.5 shrink-0">
            <span class="material-symbols-outlined text-[15px] text-[#16b3ac]" aria-hidden="true">badge</span>
            <span>Nomor STR</span>
          </div>
          <div class="text-right lg:text-left lg:mt-1 min-w-0">
            <div id="doctorStr" class="font-extrabold text-slate-900 font-mono text-xs">{{ $doctor->str_number ?? '-' }}</div>
            <div class="text-[10px] text-emerald-700 font-semibold">Habis: {{ $doctor?->sip_expiry_date ? \Carbon\Carbon::parse($doctor->sip_expiry_date)->format('d M Y') : '-' }}</div>
          </div>
        </div>
        <div class="p-3 sm:p-3.5 flex items-center justify-between lg:block gap-3">
          <div class="text-[11px] text-slate-500 font-bold flex items-center gap-1.5 shrink-0">
            <span class="material-symbols-outlined text-[15px] text-sky-600" aria-hidden="true">location_city</span>
            <span>Cabang POGI</span>
          </div>
          <div class="text-right lg:text-left lg:mt-1 min-w-0">
            <div id="doctorProvince" class="font-extrabold text-slate-900 text-xs">{{ $doctor->province_name ?? 'Nasional' }}</div>
          </div>
        </div>
        <div class="p-3 sm:p-3.5 flex items-center justify-between lg:block gap-3">
          <div class="text-[11px] text-slate-500 font-bold flex items-center gap-1.5 shrink-0">
            <span class="material-symbols-outlined text-[15px] text-[#16b3ac]" aria-hidden="true">local_hospital</span>
            <span>RS Jejaring</span>
          </div>
          <div class="text-right lg:text-left lg:mt-1 min-w-0">
            <div id="doctorHospital" class="font-extrabold text-slate-900 text-xs break-words">{{ $doctor->institution_name ?? 'RS Jejaring POGI' }}</div>
          </div>
        </div>
        <div class="p-3 sm:p-3.5 flex items-center justify-between lg:block gap-3">
          <div class="text-[11px] text-slate-500 font-bold flex items-center gap-1.5 shrink-0">
            <span class="material-symbols-outlined text-[15px] text-sky-600" aria-hidden="true">assignment_ind</span>
            <span>PIC Binaan</span>
          </div>
          <div class="text-right lg:text-left lg:mt-1 min-w-0">
            <div id="doctorPicCardName" class="font-extrabold text-slate-900 text-xs">{{ $doctor->assigned_pic_name ?? 'Belum Ditentukan' }}</div>
            @rbac('btn.doctors.pic_assign')
            <button type="button" data-rbac="btn.doctors.pic_assign" onclick="openChangePicModal()" class="mt-0.5 text-[11px] text-[#16b3ac] font-bold hover:underline inline-flex items-center gap-1 cursor-pointer">
              <span class="material-symbols-outlined text-[13px]" aria-hidden="true">swap_horiz</span> Alihkan PIC
            </button>
            @endrbac
          </div>
        </div>
      </div>

      <!-- Bottom-of-Card Primary Action (Follows reading flow) -->
      <div class="pt-3 border-t border-slate-200/70 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2.5">
        <div class="hidden sm:flex items-center gap-2 text-xs text-slate-500">
          <span class="material-symbols-outlined text-base text-[#16b3ac]" aria-hidden="true">fact_check</span>
          <span>Status kelayakan verifikasi kredit &amp; kecukupan 3 ranah SKP (KMK 1111/2026)</span>
        </div>
        <div id="doctorActionButtonsContainer" class="shrink-0 w-full md:w-auto">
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
            <div class="w-full md:w-auto px-3.5 py-2.5 rounded-xl bg-slate-50 border border-slate-200/90 text-slate-600 font-bold text-xs flex items-center justify-center gap-1.5">
              <span class="material-symbols-outlined text-base text-slate-500">visibility</span>
              <span>Mode Monitoring (Hanya-Lihat)</span>
            </div>
          @elseif($isComplete)
            <div class="w-full md:w-auto px-3.5 py-2.5 rounded-xl bg-emerald-50 border border-emerald-200 text-[#16b3ac] font-extrabold text-xs flex items-center justify-center gap-1.5">
              <span class="material-symbols-outlined text-base text-emerald-600">check_circle</span>
              <span>Seluruh Kredit Terverifikasi</span>
            </div>
          @elseif($pendingCredits > 0 && !$hasMissingDocs)
            <button type="button" data-rbac="btn.doctor_detail.verify_credits" onclick="approveDoctorCredits()"
              class="w-full md:w-auto px-4 py-2.5 rounded-xl bg-[#16b3ac] hover:bg-[#129993] text-white text-xs font-extrabold shadow-xs transition flex items-center justify-center gap-1.5 rbac-operational cursor-pointer"
              title="Validasi kesesuaian dokumen & verifikasi kredit SKP dokter">
              <span class="material-symbols-outlined text-base">verified</span>
              <span>Verifikasi Kredit (+{{ number_format($pendingCredits, 1) }} SKP)</span>
            </button>
          @elseif($pendingCredits > 0 && $hasMissingDocs)
            <button type="button" onclick="showMissingDocsAlert()"
              class="w-full md:w-auto px-3.5 py-2.5 rounded-xl bg-amber-50 hover:bg-amber-100 border border-amber-300 text-amber-800 font-extrabold text-xs flex items-center justify-center gap-1.5 transition cursor-pointer"
              title="Dokumen wajib KMK belum lengkap ({{ $missingDocs['missingCount'] ?? 1 }} berkas missing). Harap lengkapi berkas bukti sebelum verifikasi kredit.">
              <span class="material-symbols-outlined text-base text-amber-600">lock_clock</span>
              <span>Berkas Belum Lengkap (+{{ number_format($pendingCredits, 1) }} SKP)</span>
            </button>
          @else
            <div class="w-full md:w-auto px-3.5 py-2.5 rounded-xl bg-slate-50 border border-slate-200/90 text-slate-500 font-bold text-xs flex items-center justify-center gap-1.5">
              <span class="material-symbols-outlined text-base text-slate-400">task_alt</span>
              <span>Tidak Ada Kredit Pending</span>
            </div>
          @endif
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
      $isConsentVerified = $consentIsActive && $adminVerifStatus === 'VERIFIED';
      $sipExpStr = !empty($doctor->sip_expiry_date) ? \Carbon\Carbon::parse($doctor->sip_expiry_date)->toDateString() : null;
      $isSipExpired = !$sipExpStr || $sipExpStr < \Carbon\Carbon::now()->toDateString();
      $showConsentInviteBtn = $canSendConsentInvite && (!$isConsentVerified || $isSipExpired);
    @endphp
    <div class="p-4 sm:p-5 rounded-2xl border shadow-2xs {{ $consentIsActive ? 'bg-gradient-to-r from-emerald-50/80 via-teal-50/60 to-white border-emerald-200/80' : 'bg-gradient-to-r from-amber-50/80 to-white border-amber-200/80' }} space-y-3 text-xs">
      <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-3">
        <div class="space-y-1.5">
          <div class="flex items-center gap-2">
            <span class="w-8 h-8 rounded-xl {{ $consentIsActive ? 'bg-emerald-100/80 text-emerald-700' : 'bg-amber-100/80 text-amber-700' }} flex items-center justify-center shrink-0">
              <span class="material-symbols-outlined text-base" aria-hidden="true">{{ $consentIsActive ? 'verified_user' : 'draw' }}</span>
            </span>
            <div class="font-black text-slate-900 text-xs sm:text-sm">Surat Pernyataan Akses ID Kemenkes</div>
          </div>
          @if($consentIsActive)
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
            <div class="text-[11px] text-slate-600 leading-relaxed">
              Dokter belum menandatangani surat persetujuan akses Kemenkes. Kirimkan tautan undangan khusus via WhatsApp agar dokter dapat langsung TTD &amp; mengisi kredensial.
            </div>
          @endif
        </div>

        <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2 shrink-0 w-full lg:w-auto">
          @if($consentItem && !empty($consentItem->signature_data_url))
            <button type="button" onclick="openDoctorConsentPreviewModal()"
              class="w-full sm:w-auto justify-center px-3.5 py-2.5 sm:py-2 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-xs font-extrabold transition inline-flex items-center gap-1.5 cursor-pointer">
              <span class="material-symbols-outlined text-sm">picture_as_pdf</span>
              <span>{{ $canVerifyConsent ? 'Pratinjau & Verifikasi PDF' : 'Pratinjau PDF Surat' }}</span>
            </button>
          @endif
          @if($showConsentInviteBtn)
            <button type="button" data-rbac="btn.doctors.consent_invite" id="btnSendConsentInviteWa" onclick="generateAndSendConsentInvite('{{ $doctor->id }}')"
              class="w-full sm:w-auto justify-center px-3.5 py-2.5 sm:py-2 rounded-xl bg-white hover:bg-emerald-50 text-emerald-800 border border-emerald-200 text-xs font-bold transition inline-flex items-center gap-1.5 cursor-pointer">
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
    <div class="neu-surface p-4 sm:p-6 rounded-2xl sm:rounded-3xl space-y-4">
      <div class="flex flex-col md:flex-row md:items-center justify-between gap-3 border-b border-slate-200/70 pb-3.5">
        <div class="space-y-1">
          <h2 class="text-sm sm:text-base font-extrabold text-slate-900">Ritme &amp; Proyeksi Pemenuhan 5 Tahun ({{ (int) $targetTotal }} SKP)</h2>
          <p class="text-xs text-slate-500">
            Siklus: <strong class="text-slate-700">{{ $ms['start_date'] }} – {{ $ms['end_date'] }}</strong> &bull; Posisi: <strong class="text-[#16b3ac]">Tahun ke-{{ $ms['current_year'] }}</strong> ({{ $ms['remaining_months_label'] ?? ('< ' . (int) ceil($ms['remaining_months'] ?? 1) . ' Bln') }}).
          </p>
        </div>
        <div class="neu-inset flex flex-wrap items-center justify-between sm:justify-start gap-x-3 gap-y-1 w-full md:w-auto px-3.5 py-2 rounded-xl text-xs">
          <span><span class="text-slate-500">Prorata:</span> <strong class="text-slate-900 font-extrabold">{{ $ms['prorated_target'] }} SKP</strong></span>
          <span><span class="text-slate-500">Realisasi:</span> <strong class="{{ $totalAchieved >= $ms['prorated_target'] ? 'text-emerald-700' : 'text-rose-600' }} font-extrabold">{{ $totalAchieved }} SKP</strong></span>
        </div>
      </div>

      <!-- 5-Year Milestone Step Cards (Compact 1-card list on mobile, 5-col grid on lg+) -->
      <div class="rounded-2xl border border-slate-200/75 bg-slate-50/70 divide-y lg:divide-y-0 lg:bg-transparent lg:border-0 grid grid-cols-1 lg:grid-cols-5 lg:gap-3">
        @foreach($ms['years'] as $yr)
          <div id="milestoneYearCard-{{ $yr['year_num'] }}" role="button" tabindex="0" onkeydown="if(event.key==='Enter'||event.key===' '){event.preventDefault();filterActivitiesByYear({{ $yr['year_num'] }});}" onclick="filterActivitiesByYear({{ $yr['year_num'] }})" class="p-3 sm:p-3.5 lg:rounded-2xl lg:border cursor-pointer group transition {{ $yr['is_current'] ? 'bg-teal-50/60 lg:ring-2 lg:ring-[#16b3ac]/45 lg:border-[#16b3ac]/40' : ($yr['is_complete'] ? 'bg-emerald-50/40 lg:border-emerald-200/80' : 'lg:bg-white lg:border-slate-200/80') }} space-y-1.5" title="Klik untuk memfilter logbook kegiatan Tahun {{ $yr['year_num'] }}">
            <div class="flex items-center justify-between gap-2">
              <div class="flex items-center gap-2 min-w-0">
                <span class="text-xs font-extrabold whitespace-nowrap {{ $yr['is_current'] ? 'text-[#0d9488]' : 'text-slate-800' }}">Tahun {{ $yr['year_num'] }}</span>
                <span class="text-[11px] font-mono font-bold text-slate-500 lg:hidden">&bull; {{ (int) $yr['target_cumulative'] }} SKP</span>
              </div>
              <span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold whitespace-nowrap {{ $yr['is_complete'] ? 'bg-emerald-100 text-emerald-800' : ($yr['is_current'] ? 'bg-[#16b3ac] text-white' : 'bg-white text-slate-600 border border-slate-200/80') }}">
                {{ $yr['status_label'] }}
              </span>
            </div>
            <div class="hidden lg:block">
              <div class="text-[11px] text-slate-500 font-medium">Target Kumulatif</div>
              <div class="text-lg font-extrabold text-slate-900 mt-0.5">
                {{ (int) $yr['target_cumulative'] }} <span class="text-xs font-semibold text-slate-500">SKP</span>
              </div>
            </div>
            <div class="flex items-center gap-2.5">
              <div class="flex-1 bg-slate-200/75 rounded-full h-1.5 overflow-hidden">
                <div class="h-1.5 rounded-full {{ $yr['is_complete'] ? 'bg-emerald-500' : ($yr['is_current'] ? 'bg-[#16b3ac]' : 'bg-slate-400') }}" style="width: {{ $yr['progress_pct'] }}%"></div>
              </div>
              <span class="text-[11px] font-mono font-bold text-slate-600 shrink-0">{{ $yr['progress_pct'] }}%</span>
            </div>
          </div>
        @endforeach
      </div>
    </div>

    <!-- 3 KARTU PEMENUHAN KOMPOSISI SKP DOKTER & DOKTER SPESIALIS (KMK 1111/2026) -->
    <div id="sectionKomposisiRanah" class="neu-surface p-4 sm:p-6 rounded-2xl sm:rounded-3xl space-y-4">
      <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-3 border-b border-white/80 pb-3.5">
        <div class="space-y-1 min-w-0">
          <div class="flex items-center gap-2 flex-wrap">
            <h2 id="domainSectionTitle" class="text-base font-extrabold text-slate-900">Komposisi Kecukupan 3 Ranah SKP Dokter Spesialis ({{ (int) $targetTotal }} SKP)</h2>
            <span id="domainSectionYearBadge" class="hidden px-2.5 py-0.5 rounded-full text-[11px] font-extrabold bg-[#16b3ac] text-white"></span>
          </div>
          <p id="domainSectionSubtitle" class="text-xs text-slate-500 leading-relaxed">Pembelajaran {{ $pctPembSetting }}%–{{ $maxPctPembSetting }}% ({{ $fmtSkp($targetPemb) }}–{{ $fmtSkp($maxPemb) }} SKP), Pelayanan {{ $pctPelSetting }}%–{{ $maxPctPelSetting }}% ({{ $fmtSkp($targetPel) }}–{{ $fmtSkp($maxPel) }} SKP), Pengabdian {{ $pctPengSetting }}%–{{ $maxPctPengSetting }}% ({{ $fmtSkp($targetPeng) }}–{{ $fmtSkp($maxPeng) }} SKP)</p>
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
              <div class=" w-9 h-9 rounded-xl text-emerald-700 flex items-center justify-center font-bold">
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
            <span class="break-words leading-snug">Simposium PIT POGI, Workshop USG.</span>
            <span class="text-[11px] font-bold text-emerald-700 opacity-0 group-hover:opacity-100 transition-opacity shrink-0 ml-1">Filter &darr;</span>
          </div>
        </div>

        <!-- 2. Pelayanan -->
        <div id="cardRanahPelayanan" role="button" tabindex="0" onkeydown="if(event.key==='Enter'||event.key===' '){event.preventDefault();filterActivitiesByDomain('Pelayanan');}" onclick="filterActivitiesByDomain('Pelayanan')"
          class="neu-card-interactive p-4 rounded-2xl space-y-3 cursor-pointer group" title="Klik untuk memfilter logbook kegiatan Pelayanan">
          <div class="flex items-center justify-between">
            <div class="flex items-center gap-2.5">
              <div class=" w-9 h-9 rounded-xl text-sky-700 flex items-center justify-center font-bold">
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
            <span class="break-words leading-snug">IGD PONEK, Bedah SC, Rawat Jalan Poli.</span>
            <span class="text-[11px] font-bold text-sky-600 opacity-0 group-hover:opacity-100 transition-opacity shrink-0 ml-1">Filter &darr;</span>
          </div>
        </div>

        <!-- 3. Pengabdian -->
        <div id="cardRanahPengabdian" role="button" tabindex="0" onkeydown="if(event.key==='Enter'||event.key===' '){event.preventDefault();filterActivitiesByDomain('Pengabdian');}" onclick="filterActivitiesByDomain('Pengabdian')"
          class="neu-card-interactive p-4 rounded-2xl space-y-3 cursor-pointer group" title="Klik untuk memfilter logbook kegiatan Pengabdian">
          <div class="flex items-center justify-between">
            <div class="flex items-center gap-2.5">
              <div class=" w-9 h-9 rounded-xl text-amber-700 flex items-center justify-center font-bold">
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
            <span class="break-words leading-snug">Baksos Kanker Serviks, KIA, Edukasi KB.</span>
            <span class="text-[11px] font-bold text-amber-700 opacity-0 group-hover:opacity-100 transition-opacity shrink-0 ml-1">Filter &darr;</span>
          </div>
        </div>
      </div>
    </div>

    <!-- LOGBOOK AKTIVITAS DETAIL & DOKUMEN REPOSITORI TABS -->
    <div class="neu-surface p-4 sm:p-6 rounded-2xl sm:rounded-3xl space-y-4">
      <!-- Segmented Tab Header (Clean full labels on mobile, no truncation) -->
      <div class="border-b border-slate-200/70 pb-3">
        <div class="neu-inset grid grid-cols-3 sm:inline-flex items-center gap-1 p-1 rounded-2xl text-[11px] sm:text-xs font-bold text-slate-600 w-full sm:w-auto">
          <button type="button" onclick="switchDetailTab('logbook')" id="tab-btn-logbook"
            class="px-2 sm:px-3.5 py-2 rounded-xl bg-white text-slate-900 shadow-2xs transition flex flex-col sm:flex-row items-center justify-center gap-0.5 sm:gap-1.5 cursor-pointer font-bold">
            <span class="material-symbols-outlined text-base sm:text-sm shrink-0">history_edu</span>
            <span class="whitespace-nowrap"><span class="sm:hidden">Logbook</span><span class="hidden sm:inline">1. Logbook Kegiatan SKP</span></span>
          </button>
          <button type="button" onclick="switchDetailTab('repository')" id="tab-btn-repository"
            class="px-2 sm:px-3.5 py-2 rounded-xl text-slate-600 hover:text-slate-900 transition flex flex-col sm:flex-row items-center justify-center gap-0.5 sm:gap-1.5 cursor-pointer font-medium">
            <span class="relative inline-flex items-center gap-1 sm:contents">
              <span class="material-symbols-outlined text-base sm:text-sm shrink-0">cloud_done</span>
              <span id="tabBadgeDocCount" class="sm:order-last px-1.5 py-0.2 rounded-full text-[10px] bg-emerald-100 text-[#16b3ac] font-black shrink-0">5</span>
            </span>
            <span class="whitespace-nowrap"><span class="sm:hidden">Berkas</span><span class="hidden sm:inline">2. Repositori Cloud</span></span>
          </button>
          <button type="button" onclick="switchDetailTab('detector')" id="tab-btn-detector"
            class="px-2 sm:px-3.5 py-2 rounded-xl text-slate-600 hover:text-slate-900 transition flex flex-col sm:flex-row items-center justify-center gap-0.5 sm:gap-1.5 cursor-pointer font-medium">
            <span class="relative inline-flex items-center gap-1 sm:contents">
              <span class="material-symbols-outlined text-base sm:text-sm shrink-0">rule_folder</span>
              <span id="tabBadgeMissingCount" class="sm:order-last px-1.5 py-0.2 rounded-full text-[10px] bg-amber-100 text-amber-800 font-black shrink-0">0</span>
            </span>
            <span class="whitespace-nowrap"><span class="sm:hidden">Missing</span><span class="hidden sm:inline">3. Missing Detector</span></span>
          </button>
        </div>
      </div>

      <!-- SHARED FILTER CONTROLS FOR LOGBOOK & REPOSITORI -->
      <div id="sharedDetailFilterBar" class="space-y-3">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2.5 text-xs">
          <div>
            <div id="sharedTabSubtitle" class="text-xs text-slate-500 font-medium">Riwayat pengajuan kredit SKP yang tervalidasi buku log Kemenkes / Plataran Sehat.</div>
          </div>
          <!-- Quick Filter Tabs per Tahun (Balanced 3x2 grid on mobile) -->
          <div class="neu-inset grid grid-cols-3 sm:inline-flex items-center gap-1 p-1 rounded-xl text-[11px] sm:text-xs font-bold text-slate-600 w-full sm:w-auto">
            <button type="button" onclick="filterActivitiesByYear(null)" id="btnFilterYear-all"
              class="px-2 sm:px-2.5 py-1.5 sm:py-1 rounded-lg transition cursor-pointer font-bold whitespace-nowrap text-center text-slate-600 hover:text-slate-900">
              Semua ({{ count($skpEntries ?? []) }})
            </button>
            @for($yrNum = 1; $yrNum <= 5; $yrNum++)
              @php
                $yrCount = collect($skpEntries ?? [])->where('cycle_year', $yrNum)->count();
                $isCurYr = ($yrNum === (int) ($ms['current_year'] ?? 1));
              @endphp
              <button type="button" onclick="filterActivitiesByYear({{ $yrNum }})" id="btnFilterYear-{{ $yrNum }}"
                class="px-2 sm:px-2.5 py-1.5 sm:py-1 rounded-lg transition cursor-pointer font-bold whitespace-nowrap text-center {{ $isCurYr ? 'bg-[#16b3ac] text-white shadow-2xs' : 'text-slate-600 hover:text-slate-900' }}">
                Thn {{ $yrNum }}@if($yrCount > 0) <span class="text-[10px] opacity-85 font-normal">({{ $yrCount }})</span>@endif
              </button>
            @endfor
          </div>
        </div>

        <!-- Filter Aktif Banner (Compact single-line on mobile & desktop) -->
        <div id="activityFilterBanner" class="flex items-center justify-between gap-2 bg-teal-50/90 border border-teal-200/90 text-teal-950 px-3 py-2 rounded-xl text-xs shadow-2xs">
          <div class="flex items-center gap-1.5 min-w-0">
            <span class="material-symbols-outlined text-sm text-[#16b3ac] shrink-0">filter_alt</span>
            <span class="hidden sm:inline text-slate-600 font-medium text-[11px] shrink-0">Filter Aktif:</span>
            <span id="activityFilterBadgeYear" class="px-2 py-0.5 rounded-lg bg-[#16b3ac] text-white font-black text-[10px] whitespace-nowrap">Tahun ke-{{ $ms['current_year'] ?? 1 }}</span>
            <span id="activityFilterBadgeDomain" class="hidden px-2 py-0.5 rounded-lg bg-slate-800 text-white font-black text-[10px] whitespace-nowrap"></span>
          </div>
          <div class="flex items-center gap-1.5 shrink-0">
            <button type="button" id="btnClearDomainFilter" onclick="filterActivitiesByDomain(selectedActivityDomain)" class="hidden px-2 py-1 rounded-lg bg-white/80 hover:bg-white border border-slate-200/80 text-[11px] font-bold text-slate-700 cursor-pointer whitespace-nowrap">
              <span class="inline-flex items-center gap-0.5">
                <span class="material-symbols-outlined text-[13px]">close</span>
                <span>Ranah</span>
              </span>
            </button>
            <button type="button" onclick="resetActivityFilters()" class="px-2.5 py-1 rounded-lg bg-white/90 hover:bg-white border border-teal-200/80 text-[11px] font-bold text-teal-800 cursor-pointer inline-flex items-center gap-1 whitespace-nowrap">
              <span class="material-symbols-outlined text-[13px]">restart_alt</span>
              <span><span class="sm:hidden">Reset</span><span class="hidden sm:inline">Lihat Semua Tahun &amp; Ranah</span></span>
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
    @endif

  </div>

  @if($canUploadDocs)
  <!-- Modal Unggah Berkas Baru ke Cloud Internal (RULES.md Bab 1.2) -->
  <x-drawer-bottom
    id="uploadDoctorDocModal"
    title-id="uploadDoctorDocModalTitle"
    title="Unggah Berkas ke Object Storage"
    subtitle="Penyimpanan cloud internal &bull; Standar KMK Kemenkes"
    icon="cloud_upload"
    max-width="max-w-lg"
    close-action="closeUploadDoctorDocModal()"
    close-aria-label="Tutup dialog unggah berkas"
  >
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
          <label for="newDocFilename" class="block font-bold text-slate-700 mb-1">Nama Berkas Bukti (File PDF)</label>
          <input type="text" id="newDocFilename" placeholder="contoh: Sertifikat_Webinar_USG_2026.pdf"
            class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs font-semibold focus:outline-none focus:ring-1 focus:ring-emerald-700" />
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
          <div>
            <label for="newDocCategory" class="block font-bold text-slate-700 mb-1">Ranah / Kategori Dokumen</label>
            <select id="newDocCategory" onchange="autoSuggestSkpByCategory(this.value)"
              class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs font-semibold focus:outline-none focus:ring-1 focus:ring-emerald-700">
              <option value="Pembelajaran">Pembelajaran (Sertifikat Workshop/Webinar)</option>
              <option value="Pelayanan">Pelayanan (Logbook Pelayanan / Jaga IGD / Bedah)</option>
              <option value="Pengabdian">Pengabdian Masyarakat (Bakti Sosial / KIA)</option>
              <option value="Administrasi">Administrasi (STR / SIP / Rekomendasi POGI)</option>
            </select>
          </div>
          <div>
            <label for="newDocSkpValue" class="block font-bold text-slate-700 mb-1 flex items-center justify-between">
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
          <label for="newDocDriveUrl" class="block font-bold text-slate-700 mb-1 flex items-center justify-between">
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
    <x-slot:footer>
      <button type="button" onclick="closeUploadDoctorDocModal()"
        class="px-3.5 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold transition cursor-pointer">Batal</button>
      <button type="button" onclick="submitNewDoctorDocument()"
        class="px-4 py-2 rounded-xl bg-[#16b3ac] hover:bg-[#129993] text-white text-xs font-extrabold flex items-center gap-1.5 shadow-xs transition cursor-pointer">
        <span class="material-symbols-outlined text-sm">cloud_done</span>
        <span>Simpan ke Cloud Internal</span>
      </button>
    </x-slot:footer>
  </x-drawer-bottom>
  @endif

  <!-- Modal Pratinjau Dokumen PDF / Google Drive (Full-Screen Edge-to-Edge Viewer) -->
  <x-fullscreen-doc-preview
    id="doctorDocPreviewModal"
    title-id="previewDocTitle"
    badge-id="previewDocCategoryBadge"
    drive-btn-id="previewDocDriveBtn"
    sheet-id="pdfDocumentSheet"
    close-action="closeDoctorDocPreviewModal()"
  />

  <!-- Modal Ganti PIC Dokter Binaan -->
  <x-drawer-bottom
    id="changeDoctorPicModal"
    title-id="changeDoctorPicModalTitle"
    title="Pengaturan Dokter Binaan"
    subtitle="Tentukan PIC Admin POGI untuk dokter ini"
    icon="assignment_ind"
    max-width="max-w-md"
    close-action="closeChangePicModal()"
    close-aria-label="Tutup dialog ganti PIC"
  >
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
          <label for="modalChangePicSelect" class="block font-bold text-slate-700">Pilih PIC Admin Baru</label>
          <select id="modalChangePicSelect" class="w-full p-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs font-semibold focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#16b3ac]">
            @foreach(($adminPogiList ?? []) as $adm)
              <option value="{{ $adm->id }}">{{ $adm->full_name }} (ADMIN_POGI)</option>
            @endforeach
          </select>
          <p class="text-[11px] text-slate-400">Pengalihan akan dicatat secara otomatis dalam log audit sistem.</p>
        </div>
    <x-slot:footer>
      <button type="button" onclick="closeChangePicModal()" class="px-3.5 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold transition cursor-pointer">Batal</button>
      <button type="button" onclick="submitChangePic()" class="px-4 py-2 rounded-xl bg-[#16b3ac] hover:bg-[#129993] text-white text-xs font-extrabold shadow-xs transition flex items-center gap-1.5 cursor-pointer">
        <span class="material-symbols-outlined text-sm">check</span>
        <span>Simpan &amp; Alihkan</span>
      </button>
    </x-slot:footer>
  </x-drawer-bottom>

  <!-- Modal Pratinjau PDF & Verifikasi Surat Pernyataan Akses Kemenkes (Fullscreen Live-Preview) -->
  <x-fullscreen-pdf-preview
    id="consentPdfPreviewModal"
    title="Pratinjau Surat Pernyataan Akses Kemenkes"
    subtitle-id="consentPreviewMeta"
    subtitle-default="Periksa isi dokumen yang telah ditandatangani dokter sebelum konfirmasi verifikasi."
    badge-id="consentPreviewStatusBadge"
    badge-default="Menunggu Verifikasi Admin"
    frame-id="consentPdfPreviewFrame"
    frame-title="Pratinjau PDF Surat Pernyataan"
    download-action="downloadDoctorDetailConsentPdf()"
    close-action="closeDoctorConsentPreviewModal()"
    close-aria-label="Tutup"
  >
    @if(!empty($canVerifyConsent) && !empty($consentIsActive))
      <aside class="w-full lg:w-[360px] xl:w-[390px] border-t lg:border-t-0 lg:border-l border-white/10 bg-white/95 backdrop-blur-md p-4 sm:p-5 flex flex-col justify-between gap-4 overflow-y-auto shrink-0" data-rbac="btn.doctor_detail.verify_consent">
        <div class="space-y-3">
          <div class="flex items-start gap-2.5">
            <div class="w-8 h-8 rounded-xl bg-teal-50 border border-teal-200 text-[#0f766e] flex items-center justify-center shrink-0">
              <span class="material-symbols-outlined text-base" aria-hidden="true">fact_check</span>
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
            <span class="material-symbols-outlined text-base" aria-hidden="true">verified</span>
            <span>Konfirmasi &amp; Verifikasi Benar</span>
          </button>
          <button type="button" id="btnConsentRequestRevision" onclick="verifyDoctorConsent('REVISION_REQUIRED')"
            class="w-full h-9 px-3.5 rounded-xl bg-rose-50 hover:bg-rose-100 text-rose-800 border border-rose-200 text-xs font-bold transition inline-flex items-center justify-center gap-1.5 cursor-pointer">
            <span class="material-symbols-outlined text-base" aria-hidden="true">edit_note</span>
            <span>Minta Perbaikan</span>
          </button>
        </div>
      </aside>
    @endif
  </x-fullscreen-pdf-preview>

  <!-- Modal Konfirmasi Sukses Verifikasi Kredit SKP (Feedback Reaktif Lengkap) -->
  <x-drawer-bottom
    id="doctorVerificationSuccessModal"
    heading-tag="h3"
    title-id="doctorVerificationSuccessTitle"
    title="Verifikasi Kredit Berhasil!"
    subtitle="Kredit SKP telah disahkan & status diperbarui"
    max-width="max-w-md"
    close-action="closeDoctorVerificationModal()"
    close-aria-label="Tutup"
  >
    <x-slot:headerIcon>
      <div id="modalVerifiedCheckLottie" class="w-11 h-11 aspect-square rounded-xl bg-emerald-50 border border-emerald-200/80 flex items-center justify-center shrink-0 p-1"
        data-lottie="/assets/lottie/pogi-verified-check.json" data-lottie-trigger="once" aria-hidden="true">
        <span data-lottie-fallback class="material-symbols-outlined text-xl text-[#16b3ac]">verified</span>
      </div>
    </x-slot:headerIcon>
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
    <x-slot:footer>
      <button type="button" onclick="closeDoctorVerificationModal()"
        class="px-4 py-2 rounded-xl bg-[#16b3ac] hover:bg-[#129993] text-white text-xs font-extrabold transition flex items-center justify-center gap-1.5 shadow-xs cursor-pointer">
        <span class="material-symbols-outlined text-base">check</span>
        <span>Selesai &amp; Tutup</span>
      </button>
    </x-slot:footer>
  </x-drawer-bottom>

  <!-- Scripts -->
  @php
    $detailAuthUserPayload = [
      'id'     => Auth::id() ?? 'auth-user',
      'name'   => Auth::user()?->full_name ?? Auth::user()?->name ?? 'Pengurus POGI',
      'email'  => Auth::user()?->email ?? '',
      'role'   => Auth::user()?->role ?? 'DOKTER',
      'branch' => Auth::user()?->branch ?? 'Pusat',
    ];
  @endphp
  <script>
    window.AUTH_USER = @json($detailAuthUserPayload);
  </script>
  <script src="{{ \App\Support\AssetUrl::versioned('js/pdf_exporter.js') }}"></script>
  <script>
    const LIVE_SERVER_DOCTOR = @json($doctor ?? null);
    const LIVE_SERVER_DOCUMENTS = @json($documents ?? []);
    const LIVE_SERVER_PERIOD = @json($period ?? null);
    const LIVE_SERVER_ENTRIES = @json($skpEntries ?? []);
    const LIVE_SERVER_MISSING_DOCS = @json($missingDocs ?? null);
    const LIVE_SERVER_REGULATION_SETTINGS = @json($regulationSettings ?? $activeRegulationSettings ?? null);
    window.__POGI_DETAIL_CONFIG__ = {
      csrfToken: @json(csrf_token()),
      currentDoctorCycleYear: {{ (int) ($ms['current_year'] ?? 1) }},
      canUploadEventDoc: @json(\App\Support\Rbac::can('btn.doctor_detail.upload_doc')),
      canEditDocStatus: @json(\App\Support\Rbac::can('btn.doctor_detail.doc_status')),
      canUploadDocs: @json($canUploadDocs ?? false),
      consentDoctorId: @json((string) ($doctor->id ?? '')),
      kemenkesConsent: @json($kemenkesConsent ?? null)
    };
  </script>
  <script src="{{ \App\Support\AssetUrl::versioned('js/pages/doctor-detail.min.js') }}"></script>
  <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js" onerror="var s=document.createElement('script');s.src='{{ \App\Support\AssetUrl::versioned('js/vendor/jspdf.umd.min.js') }}';document.head.appendChild(s);"></script>
  <script src="{{ \App\Support\AssetUrl::versioned('js/kemenkes_consent_pdf.js') }}"></script>
@endsection
