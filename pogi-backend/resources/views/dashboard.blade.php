@extends('layouts.app')

@section('title', 'POGI SKP Tracker - Dashboard Pemantauan SKP Nasional')

@section('content')
        @php
          $dashUser = $user ?? Auth::user();
          $dashUserName = $dashUser?->full_name ?? ($dashUser?->name ?? 'Pengurus POGI');
          $dashRoleRaw = $dashUser?->role ?? '';
          $dashRoleStr = $dashRoleRaw instanceof \App\Domain\Entities\SystemRole ? $dashRoleRaw->value : strtoupper((string) $dashRoleRaw);
          $dashRoleLabel = match ($dashRoleStr) {
            'SUPER_ADMIN' => 'Super Admin',
            'ADMIN_PUSAT' => 'Admin Pusat',
            'ADMIN_POGI' => 'Admin POGI',
            'ADMIN_CABANG' => 'Admin Cabang',
            default => 'Pengurus POGI',
          };
          $canSwitchScope = \App\Support\Rbac::can('btn.dashboard.switch_scope');
          $waitingVerifCount = (int) ($summary->incompleteTriage['waitingVerification'] ?? 0);
          $dashCompletePct = $summary->totalDoctors > 0 ? (int) round(($summary->completeCount / $summary->totalDoctors) * 100) : 0;
        @endphp

        <!-- Executive Editorial Hero Banner (Dark Frosted Glassmorphism) -->
        <section aria-label="Ringkasan Eksekutif POGI"
          class="relative overflow-hidden rounded-2xl sm:rounded-3xl p-5 sm:p-7 lg:p-8 text-white border border-white/25 backdrop-blur-2xl shadow-[0_20px_48px_-16px_rgba(6,51,47,0.42),inset_0_1px_0_rgba(255,255,255,0.22)]"
          style="background: radial-gradient(circle at 82% 20%, rgba(22, 179, 172, 0.28), transparent 50%), radial-gradient(circle at 12% 90%, rgba(217, 162, 54, 0.18), transparent 46%), linear-gradient(135deg, rgba(6, 56, 50, 0.90) 0%, rgba(9, 74, 67, 0.85) 52%, rgba(5, 38, 35, 0.92) 100%);">
          <div class="relative z-10 flex flex-col lg:flex-row lg:items-center justify-between gap-6 lg:gap-8">
            <!-- Left: Editorial Narrative & Live DB Pill -->
            <div class="min-w-0 flex-1 space-y-3 sm:space-y-4">
              <div class="text-xs sm:text-[13px] font-bold tracking-wide text-[#ecc674]">
                Selamat datang, {{ $dashUserName }}
              </div>
              <h1 class="text-2xl sm:text-3xl lg:text-[2.15rem] font-extrabold text-white tracking-tight leading-[1.14] max-w-xl">
                Satu data SKP,<br class="hidden sm:inline"> semuanya mengalir.
              </h1>
              <p class="text-xs sm:text-[13px] text-emerald-100/80 leading-relaxed max-w-xl">
                Verifikasi 3 ranah KMK 1111/2026 mengalir otomatis ke kesiapan rekomendasi POGI, antrean pengurusan SIP, hingga pengingat WhatsApp anggota di seluruh cabang.
              </p>
              <div class="pt-0.5">
                <span class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full bg-white/[0.08] border border-white/15 text-[11px] font-semibold text-emerald-50 max-w-full">
                  <span class="w-4 h-4 aspect-square shrink-0 inline-flex items-center justify-center" data-lottie="/assets/lottie/pogi-telemetry-orbit.json" data-lottie-trigger="autoplay" aria-hidden="true">
                    <span data-lottie-fallback class="w-2 h-2 rounded-full bg-emerald-400 shadow-[0_0_8px_rgba(52,211,153,0.9)]"></span>
                  </span>
                  <span class="truncate">Terhubung sebagai {{ $dashRoleLabel }} &middot; angka di bawah data asli dari database</span>
                </span>
              </div>
            </div>

            <!-- Right: Frosted Scope & Quick Navigation Panel -->
            <div class="w-full lg:w-[340px] xl:w-[376px] shrink-0 rounded-2xl bg-white/[0.08] backdrop-blur-xl border border-white/20 shadow-[inset_0_1px_0_rgba(255,255,255,0.18)] p-4 sm:p-5 space-y-3.5">
              <div class="text-[10px] font-extrabold uppercase tracking-[0.14em] text-emerald-200/75">
                Cakupan &amp; Akses Cepat
              </div>

              <!-- Dark Segmented Pill Tray -->
              <div class="grid grid-cols-3 gap-1.5 p-1.5 rounded-xl bg-black/25 border border-white/15 text-xs">
                <a href="{{ url('/dashboard') }}"
                  class="pogi-hero-tab py-2 px-2 rounded-lg text-center font-extrabold text-slate-950 transition truncate shadow-[0_6px_16px_-4px_rgba(245,158,11,0.5),inset_0_1px_0_rgba(255,255,255,0.65)]"
                  style="background: linear-gradient(135deg, #fde047 0%, #f59e0b 100%);">
                  Ringkasan
                </a>
                <a href="{{ url('/doctors') }}"
                  class="pogi-hero-tab py-2 px-2 rounded-lg text-center font-bold text-white bg-white/15 hover:bg-white/25 border border-white/20 transition truncate">
                  Dokter
                </a>
                <a href="{{ url('/sip') }}"
                  class="pogi-hero-tab py-2 px-2 rounded-lg text-center font-bold text-white bg-white/15 hover:bg-white/25 border border-white/20 transition truncate">
                  SIP
                </a>
              </div>

              <div class="space-y-1">
                <div class="text-sm font-extrabold text-white truncate">
                  {{ $summary->activeScopeLabel }}
                </div>
                <p class="text-[11px] text-emerald-100/75 leading-relaxed">
                  {{ $summary->totalDoctors }} Dokter &middot; {{ $summary->completeCount }} Tuntas ({{ $dashCompletePct }}%) &middot; {{ $waitingVerifCount }} menunggu verifikasi
                </p>
              </div>

              @rbac('header.portal_kemenkes')
              <div class="pt-1 border-t border-white/15" data-rbac="header.portal_kemenkes">
                <button type="button" onclick="launchKemenkesPortal()"
                  class="pogi-hero-btn w-full py-2.5 px-3.5 rounded-xl text-white font-extrabold text-[11.5px] transition flex items-center justify-between gap-2 cursor-pointer border border-teal-300/45 shadow-[0_8px_20px_-6px_rgba(20,184,166,0.45),inset_0_1px_0_rgba(255,255,255,0.35)] hover:brightness-110"
                  style="background: linear-gradient(135deg, rgba(20, 184, 166, 0.45) 0%, rgba(13, 148, 136, 0.65) 100%);"
                  title="Otomatis catat jam kerja/sesi Kemenkes ke log kinerja admin">
                  <span class="inline-flex items-center gap-2 truncate">
                    <span class="material-symbols-outlined text-base text-[#fde047]" aria-hidden="true">verified_user</span>
                    <span class="truncate">Akses Portal Kemenkes</span>
                  </span>
                  <span class="material-symbols-outlined text-base text-teal-100 shrink-0" aria-hidden="true">open_in_new</span>
                </button>
              </div>
              @endrbac
            </div>
          </div>
        </section>

        <!-- Filter Wilayah Cabang POGI (Hidden) -->
        <div class="hidden items-center justify-end gap-2.5 px-1">

          <div class="flex items-center gap-2 shrink-0">
            <span class="text-[11px] font-bold text-slate-500 flex items-center gap-1">
              <span class="material-symbols-outlined text-sm text-[#16b3ac]">location_on</span>
              <span>Wilayah:</span>
            </span>
            @if($canSwitchScope && count($summary->scopeOptions) > 1)
              <select id="dashboardBranchScopeSelect" data-rbac="btn.dashboard.switch_scope" onchange="selectOrgScope(this.value)"
                class="px-3 py-1.5 rounded-xl bg-white border border-slate-200 text-xs font-bold text-slate-800 shadow-2xs focus:outline-none focus:ring-2 focus:ring-[#16b3ac] cursor-pointer max-w-[260px]">
                @foreach($summary->scopeOptions as $opt)
                  <option value="{{ $opt['id'] }}" {{ (string) $summary->activeScope === (string) $opt['id'] ? 'selected' : '' }}>
                    {{ $opt['name'] }} ({{ $opt['count'] }} Dokter)
                  </option>
                @endforeach
              </select>
            @else
              <span class="px-3 py-1.5 rounded-xl bg-white border border-slate-200 text-xs font-bold text-slate-700 shadow-2xs">
                {{ $summary->activeScopeLabel }}
              </span>
            @endif
          </div>
        </div>

        <!-- 4 Primary Metric Cards (Interaktif dengan Drill-Down & Transparansi Rumus) -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-2.5 sm:gap-4">
          <!-- Total Doctors -->
          <div role="button" tabindex="0" onclick="openKpiDrilldown('total')" onkeydown="if(event.key==='Enter')openKpiDrilldown('total')"
            title="Klik untuk melihat rincian status akun, sebaran tahun siklus, dan cabang POGI"
            class="neu-card-interactive glass-kpi-sky p-3.5 sm:p-5 rounded-2xl sm:rounded-3xl flex flex-col justify-between group cursor-pointer text-left">
            <div class="flex items-center justify-between gap-2 sm:gap-3 mb-1.5 sm:mb-2">
              <div class="flex items-center gap-1.5 min-w-0">
                <span class="text-[10px] sm:text-[11px] font-bold text-sky-800 uppercase tracking-wider truncate">Total Doctors</span>
                <span class="hidden sm:inline material-symbols-outlined text-[13px] text-sky-600 group-hover:text-sky-800 transition" title="Total dokter aktif dalam wilayah pemantauan">info</span>
              </div>
              <div class="w-7 h-7 sm:w-9 sm:h-9 rounded-xl bg-white/75 text-sky-700 border border-sky-200/80 flex items-center justify-center shrink-0 group-hover:scale-105 transition-transform">
                <span class="material-symbols-outlined text-base sm:text-[18px]">group</span>
              </div>
            </div>
            <div>
              <div id="metricTotalDoctors" class="text-xl sm:text-3xl font-black text-slate-900 tracking-tight">{{ $summary->totalDoctors }}</div>
              <div class="mt-1.5 sm:mt-2 flex items-center justify-between gap-1.5 flex-wrap">
                <span class="inline-flex items-center gap-1 px-2 sm:px-2.5 py-0.5 rounded-full bg-emerald-50 border border-emerald-200/80 text-emerald-700 text-[10px] sm:text-[11px] font-bold">
                  <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 shrink-0"></span>
                  <span class="truncate">{{ $summary->activeAccountsCount }}/{{ $summary->totalDoctors }} Aktif <span class="hidden sm:inline">&bull; {{ $summary->branchesCount }} Cabang</span></span>
                </span>
              </div>
              <div class="mt-2 sm:mt-2.5 pt-2 border-t border-slate-100 flex items-center justify-between text-[10px] font-bold text-slate-400 group-hover:text-[#16b3ac] transition">
                <span class="truncate"><span class="hidden sm:inline">{{ $summary->institutionsCount }} RS Jejaring Terdata</span><span class="sm:hidden">{{ $summary->branchesCount }} Cabang</span></span>
                <span class="inline-flex items-center gap-0.5 shrink-0">Rincian <span class="material-symbols-outlined text-[12px]">arrow_forward</span></span>
              </div>
            </div>
          </div>

          <!-- Average Progress (5 Tahun / 160 SKP) -->
          <div role="button" tabindex="0" onclick="openKpiDrilldown('progress')" onkeydown="if(event.key==='Enter')openKpiDrilldown('progress')"
            title="Rumus: Rata-rata (achieved_total_credits / target_total_credits x 100%) seluruh periode aktif"
            class="neu-card-interactive glass-kpi-teal p-3.5 sm:p-5 rounded-2xl sm:rounded-3xl flex flex-col justify-between group cursor-pointer text-left">
            <div class="flex items-center justify-between gap-2 sm:gap-3 mb-1.5 sm:mb-2">
              <div class="flex items-center gap-1.5 min-w-0">
                <span class="text-[10px] font-bold text-teal-900 uppercase tracking-wide leading-tight whitespace-nowrap"><span class="sm:hidden">Avg Progress</span><span class="hidden sm:inline">Average Progress (5 Thn)</span></span>
                <span class="hidden sm:inline material-symbols-outlined text-[13px] text-teal-700 group-hover:text-teal-900 transition" title="Rata-rata capaian SKP dokter terhadap target 160 SKP">info</span>
              </div>
              <div class="w-7 h-7 sm:w-9 sm:h-9 rounded-xl bg-white/75 text-[#0f766e] border border-teal-200/80 flex items-center justify-center shrink-0 group-hover:scale-105 transition-transform">
                <span class="material-symbols-outlined text-base sm:text-[18px]">trending_up</span>
              </div>
            </div>
            <div>
              <div id="metricAvgProgress" class="text-xl sm:text-3xl font-black text-emerald-800 tracking-tight">{{ $summary->avgProgressPct }}%</div>
              <div class="neu-inset w-full rounded-full h-2 mt-2 overflow-hidden p-0.5">
                <div id="metricAvgProgressBar" class="bg-[#16b3ac] h-1 rounded-full transition-[transform,box-shadow,border-color,background-color,color] duration-500" style="width: {{ min(100, $summary->avgProgressPct) }}%"></div>
              </div>
              <div class="mt-2 pt-2 border-t border-slate-100 flex items-center justify-between text-[10px] font-bold text-slate-500 group-hover:text-[#16b3ac] transition gap-1">
                <span class="truncate"><span class="hidden sm:inline">Rata-rata </span>{{ number_format($summary->avgTotalSkp, 1, ',', '.') }} / {{ (int) $summary->targetTotal }} SKP</span>
                <span class="inline-flex items-center gap-0.5 shrink-0">Rumus <span class="material-symbols-outlined text-[12px]">arrow_forward</span></span>
              </div>
            </div>
          </div>

          <!-- Complete -->
          <div role="button" tabindex="0" onclick="openKpiDrilldown('complete')" onkeydown="if(event.key==='Enter')openKpiDrilldown('complete')"
            title="Klik untuk melihat daftar dokter yang telah memenuhi 160 SKP dan 3 ranah wajib KMK 1111/2026"
            class="neu-card-interactive glass-kpi-emerald p-3.5 sm:p-5 rounded-2xl sm:rounded-3xl flex flex-col justify-between group cursor-pointer text-left">
            <div class="flex items-center justify-between gap-2 sm:gap-3 mb-1.5 sm:mb-2">
              <div class="flex items-center gap-1.5 min-w-0">
                <span class="text-[10px] sm:text-[11px] font-bold text-emerald-900 uppercase tracking-wider truncate">Complete</span>
                <span class="hidden sm:inline material-symbols-outlined text-[13px] text-emerald-700 group-hover:text-emerald-900 transition" title="Memenuhi >=160 SKP, minimal 3 ranah, 0 pending & 0 missing">info</span>
              </div>
              <div class="w-7 h-7 sm:w-9 sm:h-9 rounded-xl bg-white/75 text-emerald-700 border border-emerald-200/80 flex items-center justify-center shrink-0 group-hover:scale-105 transition-transform">
                <span class="material-symbols-outlined text-base sm:text-[18px]">check_circle</span>
              </div>
            </div>
            <div>
              <div id="metricComplete" class="text-xl sm:text-3xl font-black text-emerald-700 tracking-tight">{{ $summary->completeCount }}</div>
              <div class="mt-1.5 sm:mt-2 flex items-center gap-1.5 flex-wrap">
                <span class="inline-flex items-center gap-1 px-2 sm:px-2.5 py-0.5 rounded-full bg-emerald-50 border border-emerald-200/80 text-emerald-800 text-[10px] sm:text-[11px] font-bold">
                  <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 shrink-0"></span>
                  <span class="truncate">{{ $summary->completePercentage() }}% <span class="hidden sm:inline">Penuhi 3 Ranah KMK</span><span class="sm:hidden">Tuntas</span></span>
                </span>
              </div>
              <div class="mt-2 sm:mt-2.5 pt-2 border-t border-slate-100 flex items-center justify-between text-[10px] font-bold text-slate-400 group-hover:text-emerald-700 transition">
                <span class="leading-snug whitespace-nowrap"><span class="hidden sm:inline">3 Ranah &amp; Total &ge; 160 SKP</span><span class="sm:hidden">&ge; 160 SKP</span></span>
                <span class="inline-flex items-center gap-0.5 shrink-0">Daftar <span class="material-symbols-outlined text-[12px]">arrow_forward</span></span>
              </div>
            </div>
          </div>

          <!-- Incomplete (Needs Follow-Up) -->
          <div role="button" tabindex="0" onclick="openKpiDrilldown('incomplete')" onkeydown="if(event.key==='Enter')openKpiDrilldown('incomplete')"
            title="Klik untuk melihat triase kekurangan ranah, berkas siap verifikasi, dan prioritas follow-up"
            class="neu-card-interactive glass-kpi-amber p-3.5 sm:p-5 rounded-2xl sm:rounded-3xl flex flex-col justify-between group cursor-pointer text-left">
            <div class="flex items-center justify-between gap-2 sm:gap-3 mb-1.5 sm:mb-2">
              <div class="flex items-center gap-1.5 min-w-0">
                <span class="text-[10px] sm:text-[11px] font-bold text-amber-900 uppercase tracking-wider truncate">Incomplete</span>
                <span class="hidden sm:inline material-symbols-outlined text-[13px] text-amber-700 group-hover:text-amber-900 transition" title="Belum memenuhi minimal 3 ranah / 160 SKP / masih ada pending">info</span>
              </div>
              <div class="w-7 h-7 sm:w-9 sm:h-9 rounded-xl bg-white/75 text-amber-700 border border-amber-200/80 flex items-center justify-center shrink-0 shadow-2xs group-hover:scale-105 transition-transform">
                <span class="material-symbols-outlined text-base sm:text-[18px]">warning</span>
              </div>
            </div>
            <div>
              <div id="metricIncomplete" class="text-xl sm:text-3xl font-black text-amber-600 tracking-tight">{{ $summary->incompleteCount }}</div>
              <div class="mt-1.5 sm:mt-2 flex items-center gap-1.5 flex-wrap">
                <span class="inline-flex items-center gap-1 px-2 sm:px-2.5 py-0.5 rounded-full bg-amber-50 border border-amber-200/80 text-amber-800 text-[10px] sm:text-[11px] font-bold">
                  <span class="w-1.5 h-1.5 rounded-full bg-amber-500 shrink-0"></span>
                  <span class="truncate">{{ $summary->incompletePercentage() }}% <span class="hidden sm:inline">Butuh </span>Follow-Up</span>
                </span>
              </div>
              <div class="mt-2 sm:mt-2.5 pt-2 border-t border-slate-100 flex items-center justify-between text-[10px] font-bold text-slate-400 group-hover:text-amber-700 transition">
                <span class="truncate">{{ $waitingVerifCount > 0 ? $waitingVerifCount . ' verif' : ($summary->incompleteTriage['criticalYear45'] ?? 0) . ' Thn 4–5' }}</span>
                <span class="inline-flex items-center gap-0.5 shrink-0">Triase <span class="material-symbols-outlined text-[12px]">arrow_forward</span></span>
              </div>
            </div>
          </div>
        </div>

        @php
          $dashReg = $activeRegulationSettings ?? null;
          $dashTotalTgt = (float) ($summary->targetTotal ?? $dashReg->target_total_credits ?? 160);
          $dashCycleYears = max(1, (int) ($dashReg->cycle_years ?? 5));
          $fmtDashNum = fn($v) => rtrim(rtrim(number_format((float) $v, 1, '.', ''), '0'), '.');
          $dashPelMax = round($dashTotalTgt * (((float) ($dashReg->max_pct_pelayanan ?? 80)) / 100), 1);
          $dashPembMax = round($dashTotalTgt * (((float) ($dashReg->max_pct_pembelajaran ?? 40)) / 100), 1);
          $dashPengMax = round($dashTotalTgt * (((float) ($dashReg->max_pct_pengabdian ?? 10)) / 100), 1);
        @endphp
        <!-- 3 Subbidang Mandatory Progress Breakdown (KMK 1111/2026: Dokter & Dokter Spesialis) -->
        <div class="neu-surface p-3.5 sm:p-4 md:p-5 rounded-2xl sm:rounded-[28px] space-y-3 sm:space-y-5">
          <div class="flex items-center justify-between gap-2 sm:border-b sm:border-slate-100 sm:pb-3">
            <div class="min-w-0">
              <h2 class="text-sm sm:text-base font-extrabold text-slate-900">Komposisi Kecukupan SKP ({{ (int) $dashTotalTgt }} SKP / {{ $dashCycleYears }} Thn)</h2>
              <p class="hidden sm:block text-xs text-slate-500 mt-0.5">{{ $dashReg->regulation_name ?? 'KMK 1111/2026' }}: Pembelajaran {{ (float) ($dashReg->pct_pembelajaran ?? 20) }}%–{{ (float) ($dashReg->max_pct_pembelajaran ?? 40) }}%, Pelayanan {{ (float) ($dashReg->pct_pelayanan ?? 60) }}%–{{ (float) ($dashReg->max_pct_pelayanan ?? 80) }}%, Pengabdian {{ (float) ($dashReg->pct_pengabdian ?? 2) }}%–{{ (float) ($dashReg->max_pct_pengabdian ?? 10) }}% &bull; Komposisi bebas: <strong class="text-slate-700">Tidak ada</strong>.</p>
              <span class="sm:hidden inline-block text-[11px] font-bold text-[#16b3ac] mt-0.5">Rata-rata Akumulasi: {{ number_format($summary->avgAccumulationPct, 1) }}%</span>
            </div>
            <span class="hidden sm:inline-block text-xs font-bold text-[#16b3ac] bg-emerald-50 px-3 py-1 rounded-full border border-emerald-200 shrink-0">
              Rata-rata Akumulasi: {{ number_format($summary->avgAccumulationPct, 1) }}%
            </span>
            <button type="button" onclick="const b=document.getElementById('dashSkpCompositionBody'),i=document.getElementById('dashSkpCompositionIcon');const o=b.classList.toggle('hidden');i.textContent=o?'expand_more':'expand_less';this.setAttribute('aria-expanded',String(!o));" aria-expanded="false" aria-controls="dashSkpCompositionBody" aria-label="Buka atau tutup Komposisi SKP"
              class="sm:hidden w-9 h-9 rounded-xl bg-white/80 border border-slate-200/80 text-slate-600 inline-flex items-center justify-center shrink-0 cursor-pointer">
              <span id="dashSkpCompositionIcon" class="material-symbols-outlined text-lg" aria-hidden="true">expand_more</span>
            </button>
          </div>

          <div id="dashSkpCompositionBody" class="hidden sm:grid grid-cols-1 sm:grid-cols-3 gap-3 sm:gap-4">
            <!-- Pembelajaran -->
            <div class="p-4 rounded-xl bg-slate-50 border border-slate-200">
              <div class="flex items-center justify-between mb-2 gap-2">
                <div class="flex items-center gap-2">
                  <span class="material-symbols-outlined text-emerald-600 text-lg">school</span>
                  <span class="font-extrabold text-xs text-slate-900">1. Pembelajaran (20%–40%)</span>
                </div>
                <span class="text-[11px] font-bold text-emerald-800 bg-emerald-100 px-2 py-0.5 rounded whitespace-nowrap">{{ $fmtDashNum($summary->targetPembelajaran) }}–{{ $fmtDashNum($dashPembMax) }} SKP</span>
              </div>
              <div class="text-xl font-black text-slate-900">{{ number_format($summary->avgPembelajaranPct, 1) }}% <span class="text-xs font-normal text-slate-500">(rata-rata {{ $fmtDashNum($summary->avgPembelajaranSkp) }} SKP)</span></div>
              <div class="w-full bg-slate-200 rounded-full h-2 mt-2 overflow-hidden">
                <div class="progress-bar-pembelajaran h-2 rounded-full" style="width: {{ min(100, $summary->avgPembelajaranPct) }}%"></div>
              </div>
              <div class="text-[10px] text-slate-500 mt-2">PIT POGI, simposium ilmiah, workshop USG terakreditasi</div>
            </div>

            <!-- Pelayanan -->
            <div class="p-4 rounded-xl bg-slate-50 border border-slate-200">
              <div class="flex items-center justify-between mb-2 gap-2">
                <div class="flex items-center gap-2">
                  <span class="material-symbols-outlined text-sky-600 text-lg">medical_services</span>
                  <span class="font-extrabold text-xs text-slate-900">2. Pelayanan (60%–80%)</span>
                </div>
                <span class="text-[11px] font-bold text-sky-800 bg-sky-100 px-2 py-0.5 rounded whitespace-nowrap">{{ $fmtDashNum($summary->targetPelayanan) }}–{{ $fmtDashNum($dashPelMax) }} SKP</span>
              </div>
              <div class="text-xl font-black text-slate-900">{{ number_format($summary->avgPelayananPct, 1) }}% <span class="text-xs font-normal text-slate-500">(rata-rata {{ $fmtDashNum($summary->avgPelayananSkp) }} SKP)</span></div>
              <div class="w-full bg-slate-200 rounded-full h-2 mt-2 overflow-hidden">
                <div class="progress-bar-pelayanan h-2 rounded-full" style="width: {{ min(100, $summary->avgPelayananPct) }}%"></div>
              </div>
              <div class="text-[10px] text-slate-500 mt-2">Rawat inap/jalan, bedah SC, jaga IGD maternal</div>
            </div>

            <!-- Pengabdian -->
            <div class="p-4 rounded-xl bg-slate-50 border border-slate-200">
              <div class="flex items-center justify-between mb-2 gap-2">
                <div class="flex items-center gap-2">
                  <span class="material-symbols-outlined text-amber-600 text-lg">volunteer_activism</span>
                  <span class="font-extrabold text-xs text-slate-900">3. Pengabdian (2%–10%)</span>
                </div>
                <span class="text-[11px] font-bold text-amber-800 bg-amber-100 px-2 py-0.5 rounded whitespace-nowrap">{{ $fmtDashNum($summary->targetPengabdian) }}–{{ $fmtDashNum($dashPengMax) }} SKP</span>
              </div>
              <div class="text-xl font-black text-slate-900">{{ number_format($summary->avgPengabdianPct, 1) }}% <span class="text-xs font-normal text-slate-500">(rata-rata {{ $fmtDashNum($summary->avgPengabdianSkp) }} dari min. {{ $fmtDashNum($summary->targetPengabdian) }} SKP)</span></div>
              <div class="w-full bg-slate-200 rounded-full h-2 mt-2 overflow-hidden">
                <div class="progress-bar-pengabdian h-2 rounded-full" style="width: {{ min(100, $summary->avgPengabdianPct) }}%"></div>
              </div>
              <div class="text-[10px] text-slate-500 mt-2">Bakti sosial IVA, skrining ca serviks masal, edukasi reproduksi</div>
            </div>
          </div>
        </div>

        <!-- Completion by province Card -->
        <div class="neu-surface p-3.5 sm:p-6 rounded-2xl sm:rounded-3xl space-y-3 sm:space-y-5">
          <!-- Card Header & Toggle -->
          <div class="flex items-center justify-between gap-3 sm:border-b sm:border-slate-100 sm:pb-4">
            <div class="min-w-0">
              <h2 class="text-sm sm:text-base font-extrabold text-slate-900">Kepatuhan per Cabang</h2>
              <p class="text-[11px] sm:text-xs text-slate-500 mt-0.5">Terendah &amp; Tertinggi &bull; Periode 2026</p>
            </div>
            <!-- Toggle Metric: Percentage vs Number of doctors -->
            <div class="hidden sm:inline-flex items-center p-1 bg-slate-100 rounded-xl text-xs border border-slate-200/80 self-start sm:self-auto">
              <button id="toggleMetricPct" type="button" onclick="setCompletionMetric('percentage')" class="px-3.5 py-1.5 rounded-lg bg-white text-slate-900 font-extrabold shadow-2xs transition">
                Persentase
              </button>
              <button id="toggleMetricNum" type="button" onclick="setCompletionMetric('number')" class="px-3.5 py-1.5 rounded-lg text-slate-500 hover:text-slate-900 font-bold transition">
                Jumlah Dokter
              </button>
            </div>
            <button type="button" onclick="const b=document.getElementById('dashBranchComplianceBody'),i=document.getElementById('dashBranchComplianceIcon');const o=b.classList.toggle('hidden');i.textContent=o?'expand_more':'expand_less';this.setAttribute('aria-expanded',String(!o));" aria-expanded="false" aria-controls="dashBranchComplianceBody" aria-label="Buka atau tutup Kepatuhan per Cabang"
              class="sm:hidden w-9 h-9 rounded-xl bg-white/80 border border-slate-200/80 text-slate-600 inline-flex items-center justify-center shrink-0 cursor-pointer">
              <span id="dashBranchComplianceIcon" class="material-symbols-outlined text-lg" aria-hidden="true">expand_more</span>
            </button>
          </div>

          <div id="dashBranchComplianceBody" class="hidden sm:block space-y-5">
          <!-- Two Columns: Lowest & Highest -->
          <div class="grid grid-cols-1 lg:grid-cols-2 gap-x-12 gap-y-6">
            <!-- Left Column: Lowest -->
            <div class="space-y-4">
              <div class="flex items-center justify-between text-xs font-bold text-slate-500 pb-1">
                <div class="flex items-center gap-1.5">
                  <span class="material-symbols-outlined text-base text-slate-400">trending_down</span>
                  <span class="font-bold text-slate-600">Terendah</span>
                </div>
                @rbac('btn.dashboard.follow_up')
                <button type="button" data-rbac="btn.dashboard.follow_up" onclick="openFollowUpModal('lowest')" class="text-[11px] text-[#16b3ac] hover:text-[#129993] font-bold flex items-center gap-1 hover:underline rbac-operational cursor-pointer">
                  <span class="material-symbols-outlined text-xs">notifications_active</span>
                  <span>Follow-Up 5 Terendah</span>
                </button>
                @endrbac
              </div>

              @foreach($summary->lowestProvinces as $prov)
                <div class="space-y-1.5">
                  <div class="flex items-center justify-between text-xs">
                    <span class="font-extrabold text-slate-800">{{ $prov['name'] }}</span>
                    <div class="flex items-center gap-3">
                      <span class="text-slate-400 font-medium text-[11px] stat-count">{{ $prov['complete'] }} / {{ $prov['total'] }} tuntas</span>
                      <span class="font-black text-slate-900 w-10 text-right stat-pct">{{ $prov['pct'] }}%</span>
                    </div>
                  </div>
                  <div class="w-full rounded-full h-2 overflow-hidden" style="background-color: rgba(148, 163, 184, 0.35);">
                    <div class="bg-rose-400 h-full rounded-full" style="width: {{ min(100, $prov['pct']) }}%"></div>
                  </div>
                </div>
              @endforeach
            </div>

            <!-- Right Column: Highest -->
            <div class="space-y-4">
              <div class="flex items-center gap-1.5 text-xs font-bold text-slate-500 pb-1">
                <span class="material-symbols-outlined text-base text-[#16b3ac]">trending_up</span>
                <span class="font-bold text-slate-600">Tertinggi</span>
              </div>

              @foreach($summary->highestProvinces as $prov)
                <div class="space-y-1.5">
                  <div class="flex items-center justify-between text-xs">
                    <span class="font-extrabold text-slate-800">{{ $prov['name'] }}</span>
                    <div class="flex items-center gap-3">
                      <span class="text-slate-400 font-medium text-[11px] stat-count">{{ $prov['complete'] }} / {{ $prov['total'] }} tuntas</span>
                      <span class="font-black text-slate-900 w-10 text-right stat-pct">{{ $prov['pct'] }}%</span>
                    </div>
                  </div>
                  <div class="w-full rounded-full h-2 overflow-hidden" style="background-color: rgba(148, 163, 184, 0.35);">
                    <div class="bg-[#16b3ac] h-full rounded-full" style="width: {{ min(100, $prov['pct']) }}%"></div>
                  </div>
                </div>
              @endforeach
            </div>
          </div>

          <!-- Card Footer Link -->
          @rbac('menu.provinces')
          <div class="flex justify-end pt-3 border-t border-slate-100" data-rbac="menu.provinces">
            <a href="/provinces" class="inline-flex items-center gap-1 text-xs font-extrabold text-slate-700 hover:text-[#16b3ac] transition">
              <span>Lihat semua cabang</span>
              <span class="material-symbols-outlined text-sm">chevron_right</span>
            </a>
          </div>
          @endrbac
          </div>
        </div>

        <!-- Doctors by province Map Card -->
        <div class="neu-surface p-3.5 sm:p-4 md:p-5 rounded-2xl sm:rounded-[28px] space-y-3 sm:space-y-5">
          <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2.5 border-b border-slate-100 pb-3">
            <div>
              <div class="flex items-center gap-2">
                <span class="material-symbols-outlined text-[#16b3ac] text-xl shrink-0">map</span>
                <h2 class="text-sm sm:text-base font-extrabold text-slate-900">Sebaran Dokter per Cabang</h2>
              </div>
              <p id="mapSubTitle" class="text-xs text-slate-500 mt-0.5">{{ $summary->totalDoctors }} dokter di {{ count($summary->topBranchesPreview ?? []) ?: 36 }} cabang POGI.</p>
            </div>
            <div class="lg:hidden inline-flex items-center p-1 bg-slate-100 rounded-xl text-xs border border-slate-200/80 self-start">
              <button type="button" id="btnMobDashList" onclick="document.getElementById('dashBranchListPanel').classList.remove('hidden');document.getElementById('dashMapPanel').classList.add('hidden');this.className='px-3 py-1.5 rounded-lg bg-white text-slate-900 font-extrabold shadow-2xs transition cursor-pointer';document.getElementById('btnMobDashMap').className='px-3 py-1.5 rounded-lg text-slate-500 font-bold transition cursor-pointer';" class="px-3 py-1.5 rounded-lg bg-white text-slate-900 font-extrabold shadow-2xs transition cursor-pointer">
                Daftar Cabang
              </button>
              <button type="button" id="btnMobDashMap" onclick="document.getElementById('dashMapPanel').classList.remove('hidden');document.getElementById('dashBranchListPanel').classList.add('hidden');this.className='px-3 py-1.5 rounded-lg bg-white text-slate-900 font-extrabold shadow-2xs transition cursor-pointer';document.getElementById('btnMobDashList').className='px-3 py-1.5 rounded-lg text-slate-500 font-bold transition cursor-pointer';window.dispatchEvent(new Event('resize'));" class="px-3 py-1.5 rounded-lg text-slate-500 font-bold transition cursor-pointer">
                Peta
              </button>
            </div>
          </div>

          <!-- Map & Top Provinces Layout -->
          <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-stretch">
            <!-- Left/Center Interactive Leaflet Vector Map Visualization -->
            <div id="dashMapPanel" class="hidden lg:flex neu-inset lg:col-span-8 flex-col p-2 rounded-2xl relative overflow-hidden">
              <div id="interactiveIndonesiaMap" class="w-full h-72 sm:h-80 md:h-[22rem] rounded-xl bg-transparent"></div>

              <!-- Map Legend (Standar Traffic-Light: Merah <50%, Kuning 50-84%, Hijau >=85%) -->
              <div class="px-2 pt-2.5 pb-1 border-t border-slate-200/80 mt-2 flex flex-wrap items-center justify-between text-[11px] text-slate-600 gap-3">
                <div class="flex flex-wrap items-center gap-x-4 gap-y-1.5">
                  <div class="flex items-center gap-1.5 font-semibold">
                    <span class="w-3.5 h-3.5 rounded-full bg-[#dc2626] inline-block shadow-2xs"></span>
                    <span class="text-slate-800 font-extrabold">Merah:</span>
                    <span>Sangat Kurang (&lt;50%)</span>
                  </div>
                  <div class="flex items-center gap-1.5 font-semibold">
                    <span class="w-3.5 h-3.5 rounded-full bg-[#eab308] inline-block shadow-2xs"></span>
                    <span class="text-slate-800 font-extrabold">Kuning:</span>
                    <span>Hampir Memenuhi (50% — 84%)</span>
                  </div>
                  <div class="flex items-center gap-1.5 font-semibold">
                    <span class="w-3.5 h-3.5 rounded-full bg-[#16a34a] inline-block shadow-2xs"></span>
                    <span class="text-slate-800 font-extrabold">Hijau:</span>
                    <span>Terpenuhi (&ge;85%)</span>
                  </div>
                  <div class="flex items-center gap-1.5 text-slate-500">
                    <span class="w-3 h-3 rounded-full bg-[#94a3b8] inline-block shadow-2xs"></span>
                    <span>0 Dokter</span>
                  </div>
                </div>
              </div>
            </div>

            <!-- Right Ranked List: Kepatuhan Semua Cabang POGI Teregistrasi -->
            @php
              $rawBranches = !empty($summary->topBranchesPreview)
                ? collect($summary->topBranchesPreview)->map(function ($b) {
                    $docs = (int) ($b['total'] ?? $b['doctors'] ?? 0);
                    $comp = (int) ($b['complete'] ?? 0);
                    return [
                        'id' => $b['id'] ?? '',
                        'name' => $b['name'] ?? '-',
                        'doctors' => $docs,
                        'complete' => $comp,
                        'completionRate' => $docs > 0 ? round(($comp / $docs) * 100, 1) : 0.0,
                    ];
                })
                : collect($summary->provincesData ?? $summary->topProvinces ?? []);

              $allRankedProvinces = $rawBranches
                ->sortByDesc(fn($p) => [($p['completionRate'] ?? 0), ($p['doctors'] ?? 0)])
                ->values()
                ->all();
            @endphp
            <div id="dashBranchListPanel" class="neu-inset lg:col-span-4 flex flex-col justify-between p-4 rounded-2xl">
              <div class="space-y-3">
                <div class="pb-2 border-b border-slate-200/70">
                  <div class="text-xs font-black uppercase tracking-wider text-slate-800">
                    Kepatuhan Cabang ({{ count($allRankedProvinces) }})
                  </div>
                  <p class="text-[11px] text-slate-500 mt-0.5">Klik cabang untuk melihat sebaran faskes.</p>
                </div>
                <div id="topProvincesList" class="space-y-1.5 text-xs font-medium lg:max-h-72 lg:overflow-y-auto pr-0.5">
                @forelse($allRankedProvinces as $item)
                  @php
                    $rate = $item['completionRate'] ?? 0;
                    $dotColor = 'bg-[#dc2626]';
                    $badgeColor = 'bg-red-50 text-red-700 border-red-200';
                    if ($rate >= 85) {
                      $dotColor = 'bg-[#16a34a]';
                      $badgeColor = 'bg-emerald-50 text-emerald-700 border-emerald-200';
                    } elseif ($rate >= 50) {
                      $dotColor = 'bg-[#eab308]';
                      $badgeColor = 'bg-amber-50 text-amber-800 border-amber-200';
                    }
                  @endphp
                  <div role="button" tabindex="0" class="flex items-center justify-between gap-2 py-2 lg:py-1.5 px-2.5 rounded-xl hover:bg-slate-50 transition cursor-pointer border border-transparent hover:border-slate-200"
                       data-branch-id="{{ $item['id'] ?? '' }}"
                       data-province-name="{{ $item['name'] }}"
                       onmouseenter="highlightMapProvince(this.dataset.provinceName)"
                       onmouseleave="resetMapProvince(this.dataset.provinceName)"
                       onclick="openProvinceHospitalsModal(this.dataset.provinceName, this.dataset.branchId)">
                    <div class="flex items-center gap-2 min-w-0">
                      <span class="w-2.5 h-2.5 rounded-full {{ $dotColor }} shrink-0 shadow-2xs"></span>
                      <span class="font-bold text-slate-800 break-words leading-snug text-xs">{{ $item['name'] }}</span>
                    </div>
                    <div class="flex items-center gap-2 shrink-0">
                      <span class="text-[10px] text-slate-400 font-semibold">{{ $item['doctors'] }} Dokter</span>
                      <span class="inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-extrabold border {{ $badgeColor }}">
                        {{ number_format($rate, 0) }}%
                      </span>
                    </div>
                  </div>
                @empty
                  <div class="text-xs text-slate-400 py-4 text-center">Belum ada data cabang provinsi.</div>
                @endforelse
                </div>
              </div>
              <div class="pt-3 mt-3 border-t border-slate-200/70 flex items-center justify-between text-[11px]">
                <span class="text-slate-400 font-medium">Target standar: &ge;85%</span>
              </div>
            </div>
          </div>
        </div>

        <!-- Quick Activity Log Teaser -->
        <div class="neu-surface p-4 sm:p-5 rounded-2xl sm:rounded-3xl space-y-3.5">
          <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2.5 border-b border-slate-200/70 pb-3.5">
            <div class="flex items-start gap-2.5 min-w-0">
              <div class="w-9 h-9 rounded-xl bg-teal-50 border border-teal-200/70 text-[#0f766e] flex items-center justify-center shrink-0 mt-0.5">
                <span class="material-symbols-outlined text-lg" aria-hidden="true">update</span>
              </div>
              <div class="min-w-0">
                <h3 class="font-extrabold text-sm text-slate-900 leading-snug">Aktivitas Verifikasi &amp; Pengelolaan Data Terbaru</h3>
                <p class="text-[11px] text-slate-500 mt-0.5 leading-relaxed">Pencatatan real-time verifikasi kredit oleh tim data pusat &amp; cabang</p>
              </div>
            </div>
            @rbac('menu.activity')
            <a href="/activity" data-rbac="menu.activity" class="text-xs font-bold text-[#0f766e] hover:text-[#16b3ac] hover:underline inline-flex items-center gap-1 self-start sm:self-auto shrink-0">
              <span>Semua Log Aktivitas</span>
              <span class="material-symbols-outlined text-sm" aria-hidden="true">arrow_forward</span>
            </a>
            @endrbac
          </div>

          <div id="recentActivityList" class="space-y-2.5">
            @forelse($summary->recentActivities as $act)
              @php
                $actorName = trim((string) ($act['actor'] ?? 'POGI'));
                $actorParts = preg_split('/\s+/', $actorName) ?: [];
                $actorInitials = count($actorParts) >= 2
                  ? strtoupper(mb_substr($actorParts[0], 0, 1) . mb_substr($actorParts[1], 0, 1))
                  : strtoupper(mb_substr($actorName !== '' ? $actorName : 'P', 0, 2));
              @endphp
              <div class="p-3.5 rounded-2xl bg-white/85 border border-white/95 shadow-2xs flex items-start gap-3 text-xs">
                <div class="w-9 h-9 rounded-xl bg-gradient-to-br from-[#16b3ac] to-[#0d9488] text-white font-extrabold text-[11px] flex items-center justify-center shrink-0 shadow-xs ring-2 ring-white mt-0.5" title="{{ $actorName }}">
                  {{ $actorInitials }}
                </div>
                <div class="min-w-0 flex-1 space-y-1">
                  <div class="flex flex-wrap items-center justify-between gap-x-2 gap-y-0.5">
                    <span class="font-extrabold text-slate-900 leading-snug">{{ $act['action'] }}</span>
                    <span class="text-[10px] text-slate-400 font-semibold whitespace-nowrap shrink-0">{{ $act['timestamp'] }}</span>
                  </div>
                  <div class="text-[11px] font-semibold text-[#0f766e] truncate">{{ $act['actor'] }}</div>
                  <div class="text-[11px] text-slate-600 break-words leading-relaxed">{{ $act['details'] }}</div>
                </div>
              </div>
            @empty
              <div class="p-4 text-center text-xs text-slate-400">Belum ada aktivitas verifikasi tercatat.</div>
            @endforelse
          </div>
        </div>
@endsection

@section('modals')
  <!-- Modal Follow-Up Massal (Terhubung ke MySQL Live - Full Viewport Overlay z-[9999]) -->
  <x-drawer-bottom
    id="fuModal"
    heading-tag="h3"
    title-id="fuModalTitle"
    title="Kirim Follow-Up (FU) Pemenuhan SKP"
    subtitle="Pengingat langsung via WhatsApp & pencatatan riwayat sistem"
    icon="forward_to_inbox"
    max-width="max-w-lg"
    close-action="closeFollowUpModal()"
    close-aria-label="Tutup dialog"
  >
        <div>
          <label for="fuTarget" class="font-bold text-slate-700 block mb-1.5">Target Penerima Follow-Up:</label>
          <select id="fuTarget" class="w-full px-3 py-2.5 bg-white border border-slate-200/90 rounded-xl text-xs font-semibold text-slate-800 shadow-2xs focus:outline-none focus:ring-2 focus:ring-[#16b3ac]">
            @if(count($summary->lowestProvinces) > 0)
              <option value="lowest_5" selected>5 Cabang Kepatuhan Terendah ({{ collect($summary->lowestProvinces)->pluck('name')->implode(', ') }})</option>
            @endif
            <option value="all_incomplete">Semua {{ $summary->incompleteCount }} Dokter Incomplete ({{ $summary->activeScopeLabel }})</option>
            @foreach(collect($summary->topBranchesPreview ?? [])->filter(fn($tb) => !empty($tb['id']) && (int)($tb['total'] ?? $tb['doctors'] ?? 0) > 0)->take(4) as $tb)
              <option value="{{ $tb['id'] }}">Khusus Cabang {{ $tb['name'] }} ({{ (int)($tb['total'] ?? $tb['doctors'] ?? 0) }} Dokter Terdata)</option>
            @endforeach
          </select>
        </div>

        <div>
          <span class="font-bold text-slate-700 block mb-1.5">Kanal Pengiriman Notifikasi:</span>
          <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
            <label for="fuChannelWa" class="p-3 rounded-xl border border-teal-300/90 bg-teal-50/70 flex items-center gap-2.5 cursor-pointer min-h-[44px] shadow-2xs">
              <input type="checkbox" id="fuChannelWa" checked class="w-4 h-4 rounded text-[#16b3ac] focus:ring-[#16b3ac] shrink-0" />
              <span class="font-bold text-slate-800 text-xs leading-snug">WhatsApp Web / App</span>
            </label>
            <label for="fuChannelEmail" class="p-3 rounded-xl border border-slate-200/90 bg-white flex items-center gap-2.5 cursor-pointer min-h-[44px] shadow-2xs">
              <input type="checkbox" id="fuChannelEmail" checked class="w-4 h-4 rounded text-[#16b3ac] focus:ring-[#16b3ac] shrink-0" />
              <span class="font-bold text-slate-800 text-xs leading-snug">Email Dokter / Cabang</span>
            </label>
          </div>
        </div>

        <div>
          <label for="fuMessage" class="font-bold text-slate-700 block mb-1.5">Pesan Pengingat Standar POGI:</label>
          <textarea id="fuMessage" rows="5" class="w-full px-3.5 py-2.5 bg-white border border-slate-200/90 rounded-xl text-slate-700 text-xs leading-relaxed shadow-2xs focus:outline-none focus:ring-2 focus:ring-[#16b3ac] resize-y">Yth. Pengurus Cabang POGI & Direksi RS Jejaring. Berdasarkan pemantauan sistem kepatuhan SKP terkini, mohon bantuan percepatan pengajuan logbook Pelayanan, Pengabdian, dan Pembelajaran dokter spesialis Obgyn agar memenuhi standar wajib 160 SKP Kemenkes RI.</textarea>
        </div>

        <div id="fuWaResultBox" class="hidden rounded-2xl border border-emerald-200 bg-emerald-50/70 p-3 space-y-2">
          <div class="flex items-center justify-between gap-2">
            <div class="flex items-center gap-1.5 text-emerald-800 font-extrabold text-xs">
              <span class="material-symbols-outlined text-base text-emerald-600">chat</span>
              <span>Daftar Tautan WhatsApp Siap Kirim</span>
            </div>
            <span id="fuWaResultCount" class="px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-700 text-[10px] font-bold">0 Dokter</span>
          </div>
          <p class="text-[11px] text-emerald-700 leading-relaxed">Riwayat pengingat telah dicatat ke sistem. Klik tombol <strong>Buka WhatsApp &rarr;</strong> pada dokter tujuan untuk mengirim pesan langsung melalui WhatsApp Web/App:</p>
          <div id="fuWaResultList" class="space-y-1.5"></div>
        </div>
    <x-slot:footer>
      <button type="button" onclick="closeFollowUpModal()" class="px-4 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold transition cursor-pointer">Batal</button>
      @rbac('btn.dashboard.follow_up')
      <button type="button" id="btnSendFuSubmit" data-rbac="btn.dashboard.follow_up" onclick="sendFollowUpAction()" class="px-4 py-2 rounded-xl bg-[#16b3ac] hover:bg-[#129993] text-white text-xs font-extrabold shadow-xs transition flex items-center gap-1.5 rbac-operational cursor-pointer">
        <span class="material-symbols-outlined text-sm" aria-hidden="true">send</span>
        <span>Kirim Notifikasi FU</span>
      </button>
      @endrbac
    </x-slot:footer>
  </x-drawer-bottom>

  <!-- MODAL DRILL-DOWN AKUNTABILITAS 4 KARTU METRIK UTAMA -->
  <x-drawer-bottom
    id="kpiDrilldownModal"
    heading-tag="h3"
    title-id="kpiModalTitle"
    subtitle-id="kpiModalSubtitle"
    icon-wrap-id="kpiModalIconBox"
    icon-id="kpiModalIcon"
    body-id="kpiModalBody"
    title="Rincian Audit Data"
    subtitle="Pembuktian data metrik"
    icon="analytics"
    max-width="max-w-3xl"
    close-action="closeKpiDrilldownModal()"
    close-aria-label="Tutup"
  >
    <x-slot:footer>
      <div id="kpiModalFooterActions" class="flex items-center justify-between sm:justify-end w-full sm:w-auto gap-1.5 sm:gap-2">
        <button type="button" onclick="closeKpiDrilldownModal()" class="px-3.5 py-2 text-xs font-bold transition cursor-pointer">Tutup</button>
      </div>
    </x-slot:footer>
  </x-drawer-bottom>

  <!-- MODAL MASTER-DETAIL PROVINSI -> RUMAH SAKIT & DOKTER -->
  <x-drawer-bottom
    id="provinceHospitalsModal"
    heading-tag="h3"
    title-id="provModalTitle"
    subtitle-id="provModalSubtitle"
    title="Memuat Provinsi..."
    subtitle="Mengambil data rumah sakit & dokter spesialis Obgyn..."
    max-width="max-w-6xl"
    panel-class="sm:h-[90vh]"
    close-action="closeProvinceHospitalsModal()"
    close-aria-label="Tutup dialog"
    :custom-body="true"
  >
    <x-slot:headerIcon>
      <div class="w-11 h-11 rounded-2xl bg-gradient-to-br from-[#16b3ac] to-[#0284c7] text-white flex items-center justify-center shadow-md shrink-0">
        <span class="material-symbols-outlined text-xl">local_hospital</span>
      </div>
    </x-slot:headerIcon>
    <x-slot:headerBadges>
      <span id="provModalRatePill" class="px-2 py-0.5 rounded-full text-[10px] font-extrabold bg-slate-100 text-slate-600 border border-slate-200">0% Tuntas</span>
    </x-slot:headerBadges>

    <!-- Loading State -->
    <div id="provModalLoading" class="flex-1 flex flex-col items-center justify-center p-8 text-slate-500 gap-2">
      <span class="material-symbols-outlined text-3xl text-[#16b3ac] animate-spin">progress_activity</span>
      <p class="text-xs font-bold">Memuat daftar rumah sakit &amp; dokter...</p>
    </div>

    <!-- Master-Detail Two-Column Body -->
    <div id="provModalBody" class="hidden flex-1 min-h-0 p-3.5 sm:p-4 grid grid-cols-1 lg:grid-cols-12 gap-4 overflow-hidden">
      <!-- Kiri: Daftar Rumah Sakit (Master List) -->
      <div class="neu-surface lg:col-span-4 rounded-3xl flex flex-col min-h-0 overflow-hidden">
        <div class="p-4 border-b border-white/70 space-y-2.5 shrink-0">
          <div>
            <h4 class="font-extrabold text-slate-900 text-sm">Daftar Rumah Sakit</h4>
            <p id="provModalRsShowing" class="text-[11px] text-slate-400 mt-0.5">Menampilkan 0 rumah sakit</p>
          </div>
          <div class="relative">
            <span class="material-symbols-outlined text-slate-400 text-[15px] absolute left-3 top-2.5 z-10 pointer-events-none">search</span>
            <input id="provModalRsSearch" type="text" oninput="renderProvinceHospitalList()" placeholder="Cari nama RS, kota, atau kode RS..." class="neu-inset w-full pl-9 pr-3 py-2 rounded-2xl text-xs font-medium text-slate-800 placeholder-slate-400 focus:bg-white/90 focus:outline-none focus:ring-2 focus:ring-[#16b3ac]/40 transition" />
          </div>
        </div>
        <div id="provModalHospitalList" class="flex-1 overflow-y-auto p-3 space-y-2.5 min-h-0"></div>
      </div>

      <!-- Kanan: Detail RS & Daftar Dokter dari RS Terpilih (Komponen Reusable drawer-bottom) -->
      <x-drawer-bottom
        id="provModalDetailPanel"
        mode="responsive"
        backdrop-id="provModalDetailBackdrop"
        header-id="provModalDetailDrawerHandle"
        title-id="provModalDetailDrawerTitle"
        subtitle-id="provModalDetailDrawerSubtitle"
        body-id="provModalDetailDrawerBody"
        footer-id="provModalDetailDrawerFooter"
        panel-class="lg:block neu-surface lg:col-span-8 rounded-3xl lg:overflow-y-auto lg:p-5 lg:space-y-4 min-h-0"
        body-class="p-4 space-y-4"
        title="Detail Rumah Sakit"
        subtitle="Daftar dokter binaan di faskes terpilih"
        icon="local_hospital"
        close-action="closeProvinceHospitalDetailDrawer()"
        close-aria-label="Tutup detail rumah sakit"
      ></x-drawer-bottom>
    </div>

    <x-slot:footer>
      <span id="provModalHospitalFooter" class="hidden sm:inline text-[11px] font-semibold text-slate-500">Menampilkan 0 RS / Faskes</span>
      <button type="button" onclick="closeProvinceHospitalsModal()" class="px-4 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold transition cursor-pointer">Tutup</button>
    </x-slot:footer>
  </x-drawer-bottom>
@endsection

@section('scripts')
  <script src="{{ \App\Support\AssetUrl::versioned('assets/data/indonesia-38-provinces.js') }}"></script>
  <script src="{{ \App\Support\AssetUrl::versioned('js/pdf_exporter.js') }}"></script>
  <script>
    const POGI_SERVER_DATA = @json($summary->toArray());
    const WA_GATEWAY_CONFIGURED = @json(trim((string) config('services.whatsapp.gateway_url', '')) !== '');
    const CAN_SEND_FOLLOWUP = @json(\App\Support\Rbac::can('btn.dashboard.follow_up'));
    const IS_SUPER_ADMIN = @json(strtoupper((string) (($user->role ?? null) instanceof \BackedEnum ? $user->role->value : ($user->role ?? ''))) === 'SUPER_ADMIN');
  window.__POGI_DASHBOARD_CONFIG__ = {
    csrfToken: @json(csrf_token()),
    followupUrl: @json(route("dashboard.followup")),
    kemenkesTrackUrl: @json(route("kemenkes.track"))
  };
</script>
<script src="{{ \App\Support\AssetUrl::versioned('js/pages/dashboard.min.js') }}"></script>
@endsection
