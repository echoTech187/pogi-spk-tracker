@extends('layouts.app')

@section('title', 'POGI SKP Tracker - Dashboard Pemantauan SKP Nasional')

@section('content')
        <!-- Welcome Banner -->
        <div class="neu-hero p-5 sm:p-6 rounded-3xl text-white flex flex-col md:flex-row items-start md:items-center justify-between gap-4 border border-white/30">
          <div class="flex items-start sm:items-center gap-4 min-w-0">
            <div class="hidden sm:flex w-16 h-16 aspect-square rounded-2xl bg-white/15 border border-white/25 backdrop-blur-xs items-center justify-center shrink-0 p-1.5"
              data-lottie="/assets/lottie/pogi-telemetry-orbit.json" data-lottie-trigger="autoplay" aria-hidden="true">
              <span data-lottie-fallback class="material-symbols-outlined text-3xl text-white">monitoring</span>
            </div>
            <div class="space-y-1">
              <h1 class="text-xl sm:text-2xl font-black tracking-tight">Monitoring Pemenuhan SKP Dokter Spesialis Obgyn</h1>
              <p class="text-xs text-emerald-100/80 max-w-2xl leading-relaxed">
                Memantau ketercapaian kredit SKP di 3 Subbidang (Pelayanan, Pengabdian, Pembelajaran) untuk dokter Obgyn se-Indonesia. Lakukan tindak lanjut (FU) kepada Rumah Sakit jejaring dan Pengurus Cabang di daerah.
              </p>
            </div>
          </div>
          <div class="flex flex-wrap items-center gap-2 shrink-0 w-full sm:w-auto relative z-10">
            <button type="button" onclick="launchKemenkesPortal()" class="w-full sm:w-auto px-4 py-2.5 rounded-2xl bg-white/15 hover:bg-white/25 backdrop-blur-md text-white font-extrabold text-xs shadow-sm transition flex items-center justify-center gap-1.5 border border-white/30 cursor-pointer" title="Otomatis catat jam kerja/sesi Kemenkes ke log kinerja admin">
              <span class="material-symbols-outlined text-base">open_in_new</span>
              <span>Akses Portal Kemenkes</span>
            </button>
          </div>
        </div>

        @php
          $dashRoleRaw = $user?->role ?? Auth::user()?->role ?? '';
          $dashRoleStr = $dashRoleRaw instanceof \App\Domain\Entities\SystemRole ? $dashRoleRaw->value : strtoupper((string) $dashRoleRaw);
          $canSwitchScope = \App\Support\Rbac::can('btn.dashboard.switch_scope');
          $waitingVerifCount = (int) ($summary->incompleteTriage['waitingVerification'] ?? 0);
        @endphp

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
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3.5 sm:gap-4">
          <!-- Total Doctors -->
          <div role="button" tabindex="0" onclick="openKpiDrilldown('total')" onkeydown="if(event.key==='Enter')openKpiDrilldown('total')"
            title="Klik untuk melihat rincian status akun, sebaran tahun siklus, dan cabang POGI"
            class="neu-card-interactive p-4 sm:p-5 rounded-3xl flex flex-col justify-between group cursor-pointer text-left">
            <div class="flex items-center justify-between gap-3 mb-2">
              <div class="flex items-center gap-1.5">
                <span class="text-[11px] font-bold text-slate-400 uppercase tracking-wider">Total Doctors</span>
                <span class="material-symbols-outlined text-[13px] text-slate-400 group-hover:text-[#16b3ac] transition" title="Total dokter aktif dalam wilayah pemantauan">info</span>
              </div>
              <div class=" w-9 h-9 rounded-xl text-slate-700 flex items-center justify-center shrink-0 group-hover:scale-105 group-hover:text-[#16b3ac] transition-[transform,box-shadow,border-color,background-color,color]">
                <span class="material-symbols-outlined text-[18px]">group</span>
              </div>
            </div>
            <div>
              <div id="metricTotalDoctors" class="text-2xl sm:text-3xl font-black text-slate-900 tracking-tight">{{ $summary->totalDoctors }}</div>
              <div class="mt-2 flex items-center justify-between gap-1.5 flex-wrap">
                <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-emerald-50 border border-emerald-200/80 text-emerald-700 text-[11px] font-bold">
                  <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                  <span>{{ $summary->activeAccountsCount }}/{{ $summary->totalDoctors }} Aktif &bull; {{ $summary->branchesCount }} Cabang</span>
                </span>
              </div>
              <div class="mt-2.5 pt-2 border-t border-slate-100 flex items-center justify-between text-[10px] font-bold text-slate-400 group-hover:text-[#16b3ac] transition">
                <span>{{ $summary->institutionsCount }} RS Jejaring Terdata</span>
                <span class="inline-flex items-center gap-0.5">Rincian <span class="material-symbols-outlined text-[12px]">arrow_forward</span></span>
              </div>
            </div>
          </div>

          <!-- Average Progress (5 Tahun / 160 SKP) -->
          <div role="button" tabindex="0" onclick="openKpiDrilldown('progress')" onkeydown="if(event.key==='Enter')openKpiDrilldown('progress')"
            title="Rumus: Rata-rata (achieved_total_credits / target_total_credits x 100%) seluruh periode aktif"
            class="neu-card-interactive p-4 sm:p-5 rounded-3xl flex flex-col justify-between group cursor-pointer text-left">
            <div class="flex items-center justify-between gap-3 mb-2">
              <div class="flex items-center gap-1.5">
                <span class="text-[11px] font-bold text-slate-400 uppercase tracking-wider">Average Progress (5 Thn)</span>
                <span class="material-symbols-outlined text-[13px] text-slate-400 group-hover:text-[#16b3ac] transition" title="Rata-rata capaian SKP dokter terhadap target 160 SKP">info</span>
              </div>
              <div class=" w-9 h-9 rounded-xl text-[#16b3ac] flex items-center justify-center shrink-0 group-hover:scale-105 transition-transform">
                <span class="material-symbols-outlined text-[18px]">trending_up</span>
              </div>
            </div>
            <div>
              <div id="metricAvgProgress" class="text-2xl sm:text-3xl font-black text-emerald-800 tracking-tight">{{ $summary->avgProgressPct }}%</div>
              <div class="neu-inset w-full rounded-full h-2 mt-2 overflow-hidden p-0.5">
                <div id="metricAvgProgressBar" class="bg-[#16b3ac] h-1 rounded-full transition-[transform,box-shadow,border-color,background-color,color] duration-500" style="width: {{ min(100, $summary->avgProgressPct) }}%"></div>
              </div>
              <div class="mt-2 pt-2 border-t border-slate-100 flex items-center justify-between text-[10px] font-bold text-slate-500 group-hover:text-[#16b3ac] transition gap-1">
                <span>Rata-rata {{ number_format($summary->avgTotalSkp, 1, ',', '.') }} / {{ (int) $summary->targetTotal }} SKP</span>
                <span class="inline-flex items-center gap-0.5 shrink-0">Rumus <span class="material-symbols-outlined text-[12px]">arrow_forward</span></span>
              </div>
            </div>
          </div>

          <!-- Complete -->
          <div role="button" tabindex="0" onclick="openKpiDrilldown('complete')" onkeydown="if(event.key==='Enter')openKpiDrilldown('complete')"
            title="Klik untuk melihat daftar dokter yang telah memenuhi 160 SKP dan 3 ranah wajib KMK 1111/2026"
            class="neu-card-interactive p-4 sm:p-5 rounded-3xl flex flex-col justify-between group cursor-pointer text-left">
            <div class="flex items-center justify-between gap-3 mb-2">
              <div class="flex items-center gap-1.5">
                <span class="text-[11px] font-bold text-slate-400 uppercase tracking-wider">Complete</span>
                <span class="material-symbols-outlined text-[13px] text-slate-400 group-hover:text-emerald-600 transition" title="Memenuhi >=160 SKP, minimal 3 ranah, 0 pending & 0 missing">info</span>
              </div>
              <div class=" w-9 h-9 rounded-xl text-emerald-700 flex items-center justify-center shrink-0 group-hover:scale-105 transition-transform">
                <span class="material-symbols-outlined text-[18px]">check_circle</span>
              </div>
            </div>
            <div>
              <div id="metricComplete" class="text-2xl sm:text-3xl font-black text-emerald-700 tracking-tight">{{ $summary->completeCount }}</div>
              <div class="mt-2 flex items-center gap-1.5 flex-wrap">
                <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-emerald-50 border border-emerald-200/80 text-emerald-800 text-[11px] font-bold">
                  <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                  <span>{{ $summary->completePercentage() }}% Penuhi 3 Ranah KMK</span>
                </span>
              </div>
              <div class="mt-2.5 pt-2 border-t border-slate-100 flex items-center justify-between text-[10px] font-bold text-slate-400 group-hover:text-emerald-700 transition">
                <span>Pemb, Pel, Peng &amp; Total &ge; 160 SKP</span>
                <span class="inline-flex items-center gap-0.5">Daftar <span class="material-symbols-outlined text-[12px]">arrow_forward</span></span>
              </div>
            </div>
          </div>

          <!-- Incomplete (Needs Follow-Up) -->
          <div role="button" tabindex="0" onclick="openKpiDrilldown('incomplete')" onkeydown="if(event.key==='Enter')openKpiDrilldown('incomplete')"
            title="Klik untuk melihat triase kekurangan ranah, berkas siap verifikasi, dan prioritas follow-up"
            class="neu-card-interactive p-4 sm:p-5 rounded-3xl flex flex-col justify-between group cursor-pointer text-left">
            <div class="flex items-center justify-between gap-3 mb-2">
              <div class="flex items-center gap-1.5">
                <span class="text-[11px] font-bold text-slate-400 uppercase tracking-wider">Incomplete</span>
                <span class="material-symbols-outlined text-[13px] text-slate-400 group-hover:text-amber-600 transition" title="Belum memenuhi minimal 3 ranah / 160 SKP / masih ada pending">info</span>
              </div>
              <div class="w-9 h-9 rounded-xl bg-amber-50 text-amber-700 border border-amber-200/80 flex items-center justify-center shrink-0 shadow-2xs group-hover:scale-105 transition-transform">
                <span class="material-symbols-outlined text-[18px]">warning</span>
              </div>
            </div>
            <div>
              <div id="metricIncomplete" class="text-2xl sm:text-3xl font-black text-amber-600 tracking-tight">{{ $summary->incompleteCount }}</div>
              <div class="mt-2 flex items-center gap-1.5 flex-wrap">
                <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-amber-50 border border-amber-200/80 text-amber-800 text-[11px] font-bold">
                  <span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span>
                  <span>{{ $summary->incompletePercentage() }}% Butuh Follow-Up</span>
                </span>
              </div>
              <div class="mt-2.5 pt-2 border-t border-slate-100 flex items-center justify-between text-[10px] font-bold text-slate-400 group-hover:text-amber-700 transition">
                <span>{{ $waitingVerifCount > 0 ? $waitingVerifCount . ' dokter siap verifikasi' : ($summary->incompleteTriage['criticalYear45'] ?? 0) . ' dokter di Tahun 4–5' }}</span>
                <span class="inline-flex items-center gap-0.5">Triase <span class="material-symbols-outlined text-[12px]">arrow_forward</span></span>
              </div>
            </div>
          </div>
        </div>

        @php
          $dashTotalTgt = (float) ($summary->targetTotal ?? 160);
          $fmtDashNum = fn($v) => rtrim(rtrim(number_format((float) $v, 1, '.', ''), '0'), '.');
          $dashPelMax = round($dashTotalTgt * 0.80, 1);
          $dashPembMax = round($dashTotalTgt * 0.40, 1);
          $dashPengMax = round($dashTotalTgt * 0.10, 1);
        @endphp
        <!-- 3 Subbidang Mandatory Progress Breakdown (KMK 1111/2026: Dokter & Dokter Spesialis) -->
        <div class="neu-surface p-5 sm:p-6 rounded-3xl space-y-4">
          <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 border-b border-slate-100 pb-3">
            <div>
              <h2 class="text-base font-extrabold text-slate-900">Komposisi Kecukupan SKP Dokter Spesialis (Total {{ (int) $dashTotalTgt }} SKP / 5 Tahun)</h2>
              <p class="text-xs text-slate-500">KMK 1111/2026: Pembelajaran 20%–40%, Pelayanan 60%–80%, Pengabdian 2%–10% &bull; Komposisi bebas: <strong class="text-slate-700">Tidak ada</strong>.</p>
            </div>
            <span class="text-xs font-bold text-[#16b3ac] bg-emerald-50 px-3 py-1 rounded-full border border-emerald-200">
              Rata-rata Akumulasi: {{ number_format($summary->avgAccumulationPct, 1) }}%
            </span>
          </div>

          <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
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
              <div class="text-[10px] text-slate-500 mt-2">Praktik rawat inap/jalan, bedah sectio caesarea, jaga IGD maternal</div>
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
        <div class="neu-surface p-5 sm:p-6 rounded-3xl space-y-5">
          <!-- Card Header & Toggle -->
          <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 border-b border-slate-100 pb-4">
            <div>
              <h2 class="text-base font-extrabold text-slate-900">Kepatuhan per Provinsi</h2>
              <p class="text-xs text-slate-500 mt-0.5">Pemenuhan periode berjalan 2026</p>
            </div>
            <!-- Toggle Metric: Percentage vs Number of doctors -->
            <div class="inline-flex items-center p-1 bg-slate-100 rounded-xl text-xs border border-slate-200/80 self-start sm:self-auto">
              <button id="toggleMetricPct" type="button" onclick="setCompletionMetric('percentage')" class="px-3.5 py-1.5 rounded-lg bg-white text-slate-900 font-extrabold shadow-2xs transition">
                Persentase
              </button>
              <button id="toggleMetricNum" type="button" onclick="setCompletionMetric('number')" class="px-3.5 py-1.5 rounded-lg text-slate-500 hover:text-slate-900 font-bold transition">
                Jumlah Dokter
              </button>
            </div>
          </div>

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
          <div class="flex justify-end pt-3 border-t border-slate-100">
            <a href="/provinces" class="inline-flex items-center gap-1 text-xs font-extrabold text-slate-700 hover:text-[#16b3ac] transition">
              <span>Lihat semua provinsi</span>
              <span class="material-symbols-outlined text-sm">chevron_right</span>
            </a>
          </div>
        </div>

        <!-- Doctors by province Map Card -->
        <div class="neu-surface p-5 sm:p-6 rounded-3xl space-y-4">
          <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2.5 border-b border-slate-100 pb-3">
            <div>
              <div class="flex items-center gap-2">
                <span class="material-symbols-outlined text-[#16b3ac] text-xl shrink-0">map</span>
                <h2 class="text-sm sm:text-base font-extrabold text-slate-900">Sebaran Dokter per Provinsi</h2>
              </div>
              <p id="mapSubTitle" class="text-xs text-slate-500 mt-0.5">{{ $summary->totalDoctors }} dokter di 38 provinsi.</p>
            </div>
          </div>

          <!-- Map & Top Provinces Layout -->
          <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-stretch">
            <!-- Left/Center Interactive Leaflet Vector Map Visualization -->
            <div class="neu-inset lg:col-span-8 flex flex-col p-2 rounded-2xl relative overflow-hidden">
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
                    <span>Tidak Ada Dokter</span>
                  </div>
                </div>
              </div>
            </div>

            <!-- Right Ranked List: Kepatuhan Semua Provinsi Teregistrasi -->
            @php
              $allRankedProvinces = collect($summary->provincesData ?? $summary->topProvinces ?? [])
                ->sortByDesc(fn($p) => [($p['completionRate'] ?? 0), ($p['doctors'] ?? 0)])
                ->values()
                ->all();
            @endphp
            <div class="neu-inset lg:col-span-4 flex flex-col justify-between p-4 rounded-2xl">
              <div class="space-y-3">
                <div class="flex items-center justify-between gap-2 pb-2 border-b border-slate-200/70">
                  <div>
                    <div class="text-xs font-black uppercase tracking-wider text-slate-800">
                      Kepatuhan Provinsi ({{ count($allRankedProvinces) }})
                    </div>
                    <p class="text-[11px] text-slate-500 mt-0.5">Klik provinsi untuk melihat sebaran faskes.</p>
                  </div>
                  <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold bg-white text-slate-600 border border-slate-200 shrink-0">
                    {{ count($allRankedProvinces) }} Provinsi
                  </span>
                </div>
                <div id="topProvincesList" class="space-y-1.5 text-xs font-medium max-h-72 overflow-y-auto pr-0.5">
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
                  <div class="flex items-center justify-between py-1.5 px-2.5 rounded-xl hover:bg-slate-50 transition cursor-pointer border border-transparent hover:border-slate-200"
                       onmouseenter="highlightMapProvince('{{ addslashes($item['name']) }}')"
                       onmouseleave="resetMapProvince('{{ addslashes($item['name']) }}')"
                       onclick="openProvinceHospitalsModal('{{ addslashes($item['name']) }}')">
                    <div class="flex items-center gap-2 min-w-0">
                      <span class="w-2.5 h-2.5 rounded-full {{ $dotColor }} shrink-0 shadow-2xs"></span>
                      <span class="font-bold text-slate-800 truncate text-xs">{{ $item['name'] }}</span>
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
        <div class="neu-surface p-5 rounded-3xl space-y-3">
          <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2.5 border-b border-slate-100 pb-3">
            <div>
              <h3 class="font-extrabold text-sm text-slate-900 flex items-center gap-2">
                <span class="material-symbols-outlined text-[#16b3ac] text-lg shrink-0">update</span>
                <span>Aktivitas Verifikasi &amp; Pengelolaan Data Terbaru</span>
              </h3>
              <p class="text-[11px] text-slate-500 mt-0.5">Pencatatan real-time verifikasi kredit oleh tim data pusat &amp; cabang</p>
            </div>
            <a href="/activity" class="text-xs font-bold text-[#16b3ac] hover:underline inline-flex items-center gap-1 self-start sm:self-auto shrink-0">
              <span>Semua Log Aktivitas</span>
              <span class="material-symbols-outlined text-sm">arrow_forward</span>
            </a>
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
              <div class="p-3 rounded-2xl bg-white/70 border border-white/90 shadow-2xs flex items-center justify-between gap-3 text-xs">
                <div class="flex items-center gap-3 min-w-0">
                  <div class="w-9 h-9 rounded-full bg-gradient-to-br from-[#16b3ac] to-[#0d9488] text-white font-extrabold text-[11px] flex items-center justify-center shrink-0 shadow-xs ring-2 ring-white" title="{{ $actorName }}">
                    {{ $actorInitials }}
                  </div>
                  <div class="min-w-0">
                    <div class="font-bold text-slate-900">{{ $act['action'] }} &bull; <span class="text-slate-500 font-normal">{{ $act['actor'] }}</span></div>
                    <div class="text-[11px] text-slate-600 truncate mt-0.5">{{ $act['details'] }}</div>
                  </div>
                </div>
                <div class="text-[10px] text-slate-400 font-medium shrink-0">{{ $act['timestamp'] }}</div>
              </div>
            @empty
              <div class="p-3 text-center text-xs text-slate-400">Belum ada aktivitas verifikasi tercatat.</div>
            @endforelse
          </div>
        </div>
@endsection

@section('modals')
  <!-- Modal Follow-Up Massal (Terhubung ke MySQL Live - Full Viewport Overlay z-[9999]) -->
  <div id="fuModal" onclick="if(event.target.id === 'fuModal') closeFollowUpModal()" class="fixed inset-0 z-[9999] bg-slate-900/60 backdrop-blur-xs hidden flex items-center justify-center p-0 sm:p-4" role="dialog" aria-modal="true">
    <div class="bg-white rounded-none sm:rounded-3xl max-w-lg w-full h-full sm:h-auto max-h-full sm:max-h-[90vh] flex flex-col shadow-2xl overflow-hidden relative z-10 animate-scale-in">
      <!-- Modal Header (Sticky) -->
      <div class="p-4 sm:p-6 pb-3 sm:pb-4 flex items-center justify-between border-b border-slate-100 bg-white shrink-0 sticky top-0 z-20">
        <div class="flex items-center gap-2.5">
          <div class="w-10 h-10 rounded-xl bg-emerald-100 text-[#16b3ac] flex items-center justify-center font-bold">
            <span class="material-symbols-outlined text-xl">forward_to_inbox</span>
          </div>
          <div>
            <h3 class="font-black text-slate-900 text-sm">Kirim Follow-Up (FU) Pemenuhan SKP</h3>
            <p class="text-xs text-slate-500">Pengiriman pengingat langsung via WhatsApp Web/App &amp; pencatatan riwayat sistem</p>
          </div>
        </div>
        <button type="button" onclick="closeFollowUpModal()" class="text-slate-400 hover:text-slate-600 p-1 cursor-pointer" aria-label="Tutup">
          <span class="material-symbols-outlined text-lg">close</span>
        </button>
      </div>

      <!-- Modal Body (Scrollable) -->
      <div class="p-4 sm:p-6 flex-1 overflow-y-auto space-y-3.5 text-xs bg-white min-h-0">
        <div>
          <label class="font-bold text-slate-700 block mb-1">Target Penerima Follow-Up:</label>
          <select id="fuTarget" class="w-full p-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs font-semibold focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#16b3ac]">
            @if(count($summary->lowestProvinces) > 0)
              <option value="lowest_5" selected>5 Cabang Kepatuhan Terendah ({{ collect($summary->lowestProvinces)->pluck('name')->implode(', ') }})</option>
            @endif
            <option value="all_incomplete">Semua {{ $summary->incompleteCount }} Dokter Incomplete ({{ $summary->activeScopeLabel }})</option>
            @foreach(collect($summary->topProvinces)->take(4) as $tp)
              <option value="{{ \Illuminate\Support\Str::slug($tp['name']) }}">Khusus Cabang {{ $tp['name'] }} ({{ $tp['doctors'] }} Dokter Terdata)</option>
            @endforeach
          </select>
        </div>

        <div>
          <label class="font-bold text-slate-700 block mb-1">Kanal Pengiriman Notifikasi:</label>
          <div class="grid grid-cols-2 gap-2">
            <label class="p-2.5 rounded-xl border border-teal-300 bg-teal-50/50 flex items-center gap-2 cursor-pointer">
              <input type="checkbox" id="fuChannelWa" checked class="rounded text-[#16b3ac] focus:ring-[#16b3ac]" />
              <span class="font-bold text-slate-800">WhatsApp (Buka WhatsApp Web/App)</span>
            </label>
            <label class="p-2.5 rounded-xl border border-slate-200 bg-slate-50 flex items-center gap-2 cursor-pointer">
              <input type="checkbox" id="fuChannelEmail" checked class="rounded text-[#16b3ac] focus:ring-[#16b3ac]" />
              <span class="font-bold text-slate-800">Email Resmi Cabang</span>
            </label>
          </div>
        </div>

        <div>
          <label class="font-bold text-slate-700 block mb-1">Pesan Pengingat Standar POGI:</label>
          <textarea id="fuMessage" rows="3" class="w-full p-2.5 bg-slate-50 border border-slate-200 rounded-xl text-slate-700 text-xs focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#16b3ac]">Yth. Pengurus Cabang POGI & Direksi RS Jejaring. Berdasarkan pemantauan sistem kepatuhan SKP terkini, mohon bantuan percepatan pengajuan logbook Pelayanan, Pengabdian, dan Pembelajaran dokter spesialis Obgyn agar memenuhi standar wajib 160 SKP Kemenkes RI.</textarea>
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
          <div id="fuWaResultList" class="space-y-1.5 max-h-48 overflow-y-auto pr-1"></div>
        </div>
      </div>

      <!-- Modal Footer (Sticky) -->
      <div class="p-3 sm:p-4 px-4 sm:px-6 flex items-center justify-between border-t border-slate-100 bg-slate-50/80 shrink-0 sticky bottom-0 z-20">
        <button type="button" onclick="closeFollowUpModal()" class="px-3.5 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold transition cursor-pointer">Batal</button>
        @rbac('btn.dashboard.follow_up')
        <button type="button" id="btnSendFuSubmit" data-rbac="btn.dashboard.follow_up" onclick="sendFollowUpAction()" class="px-4 py-2 rounded-xl bg-[#16b3ac] hover:bg-[#129993] text-white text-xs font-extrabold shadow-xs transition flex items-center gap-1.5 rbac-operational cursor-pointer">
          <span class="material-symbols-outlined text-sm">send</span>
          <span>Kirimkan Notifikasi FU Sekarang</span>
        </button>
        @endrbac
      </div>
    </div>
  </div>

  <!-- MODAL DRILL-DOWN AKUNTABILITAS 4 KARTU METRIK UTAMA -->
  <div id="kpiDrilldownModal" class="hidden fixed inset-0 z-50 flex items-end sm:items-center justify-center p-0 sm:p-4 bg-slate-900/50 backdrop-blur-xs" role="dialog" aria-modal="true">
    <div class="w-full sm:max-w-3xl bg-white sm:rounded-3xl rounded-t-3xl border border-slate-200/90 shadow-2xl overflow-hidden flex flex-col max-h-[90vh]">
      <!-- Sticky Header -->
      <div class="p-4 sm:p-5 px-5 sm:px-6 border-b border-slate-100 flex items-start justify-between gap-3 bg-white shrink-0">
        <div class="flex items-center gap-3 min-w-0">
          <div id="kpiModalIconBox" class="w-10 h-10 rounded-xl bg-emerald-50 text-[#16b3ac] flex items-center justify-center shrink-0">
            <span id="kpiModalIcon" class="material-symbols-outlined text-xl">analytics</span>
          </div>
          <div class="min-w-0">
            <h3 id="kpiModalTitle" class="text-sm sm:text-base font-black text-slate-900 truncate">Rincian Audit Data</h3>
            <p id="kpiModalSubtitle" class="text-[11px] text-slate-500 mt-0.5">Pembuktian data metrik </p>
          </div>
        </div>
        <button type="button" onclick="closeKpiDrilldownModal()" class="p-1.5 rounded-lg text-slate-400 hover:text-slate-700 hover:bg-slate-100 transition cursor-pointer" aria-label="Tutup">
          <span class="material-symbols-outlined text-lg">close</span>
        </button>
      </div>

      <!-- Scrollable Body -->
      <div id="kpiModalBody" class="p-4 sm:p-6 flex-1 overflow-y-auto space-y-4 text-xs bg-white min-h-0">
      </div>

      <!-- Sticky Footer -->
      <div class="p-3.5 sm:p-4 px-5 sm:px-6 border-t border-slate-100 bg-slate-50/90 flex items-center justify-end gap-2 flex-wrap shrink-0">
        <div id="kpiModalFooterActions" class="flex items-center justify-between sm:justify-end w-full sm:w-auto gap-1.5 sm:gap-2">
          <button type="button" onclick="closeKpiDrilldownModal()" class="px-3.5 py-2 text-xs font-bold transition cursor-pointer">Tutup</button>
        </div>
      </div>
    </div>
  </div>

  <!-- MODAL MASTER-DETAIL PROVINSI -> RUMAH SAKIT & DOKTER -->
  <div id="provinceHospitalsModal" onclick="if(event.target.id === 'provinceHospitalsModal') closeProvinceHospitalsModal()" class="fixed inset-0 z-[9999] bg-slate-900/45 backdrop-blur-md hidden flex items-center justify-center p-0 sm:p-4" role="dialog" aria-modal="true">
    <div class="bg-[#ebf1f6]/95 backdrop-blur-xl rounded-none sm:rounded-[30px] max-w-6xl w-full h-full sm:h-[90vh] flex flex-col shadow-2xl overflow-hidden border border-white/90 animate-scale-in">
      <!-- Sticky Top Header -->
      <div class="px-5 py-4 bg-white/65 backdrop-blur-md border-b border-white/80 flex items-center justify-between gap-3 shrink-0">
        <div class="flex items-center gap-3 min-w-0">
          <div class="w-11 h-11 rounded-2xl bg-gradient-to-br from-[#16b3ac] to-[#0284c7] text-white flex items-center justify-center shadow-md shrink-0">
            <span class="material-symbols-outlined text-xl">local_hospital</span>
          </div>
          <div class="min-w-0">
            <div class="flex items-center gap-2 flex-wrap">
              <h3 id="provModalTitle" class="font-black text-slate-900 text-sm sm:text-base truncate">Memuat Provinsi...</h3>
              <span id="provModalRatePill" class="px-2 py-0.5 rounded-full text-[10px] font-extrabold bg-slate-100 text-slate-600 border border-slate-200">0% Tuntas</span>
            </div>
            <p id="provModalSubtitle" class="text-xs text-slate-500 truncate mt-0.5">Mengambil data rumah sakit &amp; dokter spesialis Obgyn...</p>
          </div>
        </div>
        <div class="flex items-center gap-2 shrink-0">
          <button type="button" onclick="closeProvinceHospitalsModal()" class=" w-9 h-9 rounded-xl text-slate-500 hover:text-slate-800 flex items-center justify-center transition cursor-pointer" title="Tutup">
            <span class="material-symbols-outlined text-lg">close</span>
          </button>
        </div>
      </div>

      <!-- Loading State -->
      <div id="provModalLoading" class="flex-1 flex flex-col items-center justify-center p-8 text-slate-500 gap-2">
        <span class="material-symbols-outlined text-3xl text-[#16b3ac] animate-spin">progress_activity</span>
        <p class="text-xs font-bold">Memuat daftar rumah sakit &amp; dokter...</p>
      </div>

      <!-- Master-Detail Two-Column Body (Mirip Gambar 2) -->
      <div id="provModalBody" class="hidden flex-1 min-h-0 p-3.5 sm:p-4 grid grid-cols-1 lg:grid-cols-12 gap-4 overflow-hidden">
        <!-- Kiri: Daftar Rumah Sakit (Master List) -->
        <div class="neu-surface lg:col-span-4 rounded-3xl flex flex-col min-h-0 overflow-hidden">
          <div class="p-4 border-b border-white/70 space-y-2.5 shrink-0">
            <div class="flex items-center justify-between gap-2">
              <div>
                <div class="flex items-center gap-1.5">
                  <h4 class="font-extrabold text-slate-900 text-sm">Daftar Rumah Sakit</h4>
                  <span id="provModalRsCountBadge" class="px-2 py-0.5 rounded-full bg-teal-50 text-[#16b3ac] border border-teal-200 text-[10px] font-extrabold">0 RS</span>
                </div>
                <p id="provModalRsShowing" class="text-[11px] text-slate-400 mt-0.5">Menampilkan 0 rumah sakit</p>
              </div>
            </div>
            <div class="relative">
              <span class="material-symbols-outlined text-slate-400 text-[16px] absolute left-3 top-2.5 pointer-events-none">search</span>
              <input id="provModalRsSearch" type="text" oninput="renderProvinceHospitalList()" placeholder="Cari nama RS, kota, atau kode RS..." class="neu-inset w-full pl-9 pr-3 py-2 rounded-2xl text-xs font-medium text-slate-800 placeholder-slate-400 focus:bg-white/90 focus:outline-none focus:ring-2 focus:ring-[#16b3ac]/40 transition" />
            </div>
          </div>
          <div id="provModalHospitalList" class="flex-1 overflow-y-auto p-3 space-y-2.5 min-h-0"></div>
        </div>

        <!-- Kanan: Detail RS & Daftar Dokter dari RS Terpilih (di mobile tampil sebagai drawer-bottom saat RS diklik) -->
        <div id="provModalDetailBackdrop" onclick="closeProvinceHospitalDetailDrawer()" style="position: fixed; inset: 0; z-index: 9999;" class="hidden bg-slate-900/45 lg:hidden"></div>
        <div id="provModalDetailPanel" class="hidden lg:block neu-surface lg:col-span-8 rounded-3xl overflow-y-auto p-4 sm:p-5 space-y-4 min-h-0"></div>
      </div>
    </div>
  </div>
@endsection

@section('scripts')
  <script src="{{ asset('assets/data/indonesia-38-provinces.js') }}"></script>
  <script src="{{ asset('js/pdf_exporter.js') }}"></script>
  <script>
    const POGI_SERVER_DATA = @json($summary->toArray());
    let leafletMap = null;
    let geoJsonLayer = null;
    const provinceLayerMap = {};

    document.addEventListener('DOMContentLoaded', () => {
      initRecentActivities();
      initTopProvincesList();
      initInteractiveIndonesiaMap();

      const currentUser = (typeof PogiStore !== 'undefined') ? PogiStore.getCurrentUser() : null;
      if (currentUser && currentUser.role === 'ADMIN_CABANG' && currentUser.branch && currentUser.branch !== 'Nasional') {
        const bLow = currentUser.branch.toLowerCase();
        let sKey = 'jabar';
        if (bLow.includes('dki') || bLow.includes('jakarta')) sKey = 'dki';
        else if (bLow.includes('timur')) sKey = 'jatim';
        const orgBtn = document.getElementById('headerOrgScopeBtn');
        if (orgBtn) orgBtn.setAttribute('disabled', 'true');
      }
    });

    function initRecentActivities() {
      const container = document.getElementById('recentActivityList');
      if (!container || container.children.length > 0) return; // Already rendered server-side

      const acts = (POGI_SERVER_DATA && POGI_SERVER_DATA.recentActivities && POGI_SERVER_DATA.recentActivities.length)
        ? POGI_SERVER_DATA.recentActivities.slice(0, 3)
        : [];
      if (acts.length > 0) {
        container.innerHTML = acts.map(a => `
          <div class="p-3 rounded-xl bg-slate-50 border border-slate-100 flex items-center justify-between gap-3 text-xs">
            <div class="flex items-center gap-2.5 min-w-0">
              <div class="w-8 h-8 rounded-lg bg-emerald-100 text-[#16b3ac] flex items-center justify-center shrink-0">
                <span class="material-symbols-outlined text-base">task_alt</span>
              </div>
              <div class="min-w-0">
                <div class="font-bold text-slate-900">${a.action} &bull; <span class="text-slate-500 font-normal">${a.actor}</span></div>
                <div class="text-[11px] text-slate-600 truncate mt-0.5">${a.details}</div>
              </div>
            </div>
            <div class="text-[10px] text-slate-400 font-medium shrink-0">${a.timestamp}</div>
          </div>
        `).join('');
      }
    }

    function initTopProvincesList() {
      const container = document.getElementById('topProvincesList');
      if (!container || container.children.length > 0) return; // Already rendered server-side

      const topList = (POGI_SERVER_DATA && POGI_SERVER_DATA.topProvinces && POGI_SERVER_DATA.topProvinces.length)
        ? POGI_SERVER_DATA.topProvinces
        : [];

      container.innerHTML = topList.map(item => {
        const rate = item.completionRate || 0;
        let dotColor = 'bg-[#dc2626]';
        let badgeColor = 'bg-red-50 text-red-700 border-red-200';

        if (rate >= 85) {
          dotColor = 'bg-[#16a34a]';
          badgeColor = 'bg-emerald-50 text-emerald-700 border-emerald-200';
        } else if (rate >= 50) {
          dotColor = 'bg-[#eab308]';
          badgeColor = 'bg-amber-50 text-amber-800 border-amber-200';
        }

        return `
          <div class="flex items-center justify-between py-1.5 px-2.5 rounded-xl hover:bg-slate-50 transition cursor-pointer border border-transparent hover:border-slate-200"
               onmouseenter="highlightMapProvince('${item.name}')"
               onmouseleave="resetMapProvince('${item.name}')"
               onclick="openProvinceHospitalsModal('${item.name}')">
            <div class="flex items-center gap-2 min-w-0">
              <span class="w-2.5 h-2.5 rounded-full ${dotColor} shrink-0 shadow-2xs"></span>
              <span class="font-bold text-slate-800 truncate text-xs">${item.name}</span>
            </div>
            <div class="flex items-center gap-2 shrink-0">
              <span class="text-[10px] text-slate-400 font-semibold">${item.doctors} Dokter</span>
              <span class="inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-extrabold border ${badgeColor}">
                ${rate.toFixed(0)}%
              </span>
            </div>
          </div>
        `;
      }).join('');
    }

    function initInteractiveIndonesiaMap() {
      const mapContainer = document.getElementById('interactiveIndonesiaMap');
      if (!mapContainer || typeof L === 'undefined' || typeof INDONESIA_38_GEOJSON === 'undefined') return;

      leafletMap = L.map('interactiveIndonesiaMap', {
        center: [-2.5, 118.0],
        zoom: 4.8,
        minZoom: 3.5,
        maxZoom: 7,
        zoomSnap: 0.05,
        zoomDelta: 0.25,
        zoomControl: false,
        scrollWheelZoom: false,
        doubleClickZoom: false,
        dragging: true,
        attributionControl: false
      });

      const pogiProvinces = (POGI_SERVER_DATA && POGI_SERVER_DATA.provincesData && POGI_SERVER_DATA.provincesData.length)
        ? POGI_SERVER_DATA.provincesData
        : [];

      function getProvinceStats(featureProps) {
        if (!featureProps) return null;
        const pId = String(featureProps.id || featureProps.KODE_PROV || '');
        const provName = featureProps.PROVINSI || featureProps.name || '';
        const norm = provName.toLowerCase().replace(/^(provinsi|daerah khusus ibukota|daerah istimewa)\s+/i, '').trim();
        return pogiProvinces.find(p => {
          if (pId && String(p.id) === pId) return true;
          const pNorm = (p.name || '').toLowerCase().replace(/^(provinsi|daerah khusus ibukota|daerah istimewa)\s+/i, '').trim();
          return pNorm === norm || (p.name && p.name.toLowerCase().includes(norm)) || (norm && norm.includes((p.name || '').toLowerCase()));
        });
      }

      function getProvinceColor(stat) {
        if (!stat || stat.doctors === 0) return '#94a3b8'; // Abu-abu: Tidak ada dokter
        const rate = stat.completionRate;
        if (rate >= 85) return '#16a34a'; // Hijau (Terpenuhi: >= 85%)
        if (rate >= 50) return '#eab308'; // Kuning (Hampir Memenuhi: 50% - 84%)
        return '#dc2626';                 // Merah (Sangat Kurang: < 50%)
      }

      geoJsonLayer = L.geoJSON(INDONESIA_38_GEOJSON, {
        style: function(feature) {
          const stat = getProvinceStats(feature.properties);
          const fillColor = getProvinceColor(stat);
          return {
            fillColor: fillColor,
            weight: 1,
            opacity: 1,
            color: '#ffffff',
            fillOpacity: 0.95
          };
        },
        onEachFeature: function(feature, layer) {
          const provName = feature.properties.PROVINSI || feature.properties.name || '';
          const stat = getProvinceStats(feature.properties);
          provinceLayerMap[provName.toLowerCase()] = layer;

          const docText = stat ? `${stat.doctors} Dokter Obgyn` : '0 Dokter Terdata';
          const completeText = stat ? `${stat.complete} / ${stat.doctors} Selesai (${stat.completionRate.toFixed(0)}%)` : '0%';
          const incompleteCount = stat ? stat.incomplete : 0;

          let statusBadge = '<span class="px-2 py-0.5 rounded-full text-[11px] font-black bg-red-900/90 text-red-200 border border-red-500/50">● Sangat Kurang</span>';
          if (!stat || stat.doctors === 0) {
            statusBadge = '<span class="px-2 py-0.5 rounded-full text-[11px] font-bold bg-slate-800 text-slate-300 border border-slate-600">0 Dokter</span>';
          } else if (stat.completionRate >= 85) {
            statusBadge = '<span class="px-2 py-0.5 rounded-full text-[11px] font-black bg-emerald-900/90 text-emerald-200 border border-emerald-500/50">● Terpenuhi</span>';
          } else if (stat.completionRate >= 50) {
            statusBadge = '<span class="px-2 py-0.5 rounded-full text-[11px] font-black bg-amber-900/90 text-amber-200 border border-amber-500/50">● Hampir Memenuhi</span>';
          }

          layer.bindTooltip(`
            <div class="text-left font-sans p-1">
              <div class="flex items-center justify-between gap-3 mb-1">
                <div class="font-black text-white text-xs">${provName}</div>
                ${statusBadge}
              </div>
              <div class="text-[11px] text-slate-200 font-bold">${docText}</div>
              <div class="text-[10px] text-slate-300 mt-0.5">Target SKP Terpenuhi: <strong class="text-white">${completeText}</strong></div>
              <div class="text-[10px] text-rose-300 font-semibold mt-0.5">Belum Melengkapi SKP: ${incompleteCount} Dokter</div>
            </div>
          `, { sticky: true });

          layer.on({
            mouseover: function(e) {
              const l = e.target;
              l.setStyle({ weight: 2.5, color: '#16b3ac', fillOpacity: 1 });
              l.bringToFront();
            },
            mouseout: function(e) {
              geoJsonLayer.resetStyle(e.target);
            },
            click: function() {
              const targetProv = (stat && stat.name) ? stat.name : provName;
              openProvinceHospitalsModal(targetProv);
            }
          });
        }
      }).addTo(leafletMap);

      // Fit map bounds edge-to-edge (Aceh to Papua) using fractional zoomSnap
      const fitIndonesiaBounds = () => {
        if (!leafletMap || !geoJsonLayer) return;
        leafletMap.invalidateSize({ animate: false });
        leafletMap.fitBounds(geoJsonLayer.getBounds(), { padding: [2, 2], animate: false });
      };
      fitIndonesiaBounds();
      setTimeout(fitIndonesiaBounds, 180);

      let mapResizeTimer = null;
      window.addEventListener('resize', () => {
        clearTimeout(mapResizeTimer);
        mapResizeTimer = setTimeout(fitIndonesiaBounds, 150);
      });
    }

    function highlightMapProvince(name) {
      if (!provinceLayerMap) return;
      const key = name.toLowerCase();
      for (const k in provinceLayerMap) {
        if (k.includes(key) || key.includes(k)) {
          const layer = provinceLayerMap[k];
          layer.setStyle({ weight: 3, color: '#16b3ac', fillOpacity: 1 });
          layer.bringToFront();
        }
      }
    }

    function resetMapProvince(name) {
      if (!geoJsonLayer || !provinceLayerMap) return;
      const key = name.toLowerCase();
      for (const k in provinceLayerMap) {
        if (k.includes(key) || key.includes(k)) {
          geoJsonLayer.resetStyle(provinceLayerMap[k]);
        }
      }
    }

    function openFollowUpModal(mode) {
      const m = document.getElementById('fuModal');
      if (m) {
        m.classList.remove('hidden');
        if (mode === 'lowest') {
          const t = document.getElementById('fuTarget');
          if (t) t.value = 'lowest_5';
        }
        const resBox = document.getElementById('fuWaResultBox');
        const resList = document.getElementById('fuWaResultList');
        if (resBox) resBox.classList.add('hidden');
        if (resList) resList.innerHTML = '';
      }
    }

    function closeFollowUpModal() {
      const m = document.getElementById('fuModal');
      if (m) m.classList.add('hidden');
    }

    function escapeFuHtml(str) {
      return String(str ?? '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#39;');
    }

    async function sendFollowUpAction() {
      const targetSelect = document.getElementById('fuTarget');
      const target = targetSelect.value;
      const targetLabel = targetSelect.selectedOptions[0] ? targetSelect.selectedOptions[0].text : target;
      const message = document.getElementById('fuMessage').value;
      const waChecked = document.getElementById('fuChannelWa').checked;
      const emailChecked = document.getElementById('fuChannelEmail').checked;

      const channels = [];
      if (waChecked) channels.push('whatsapp');
      if (emailChecked) channels.push('email');

      if (channels.length === 0) {
        showToast('Pilih minimal satu kanal pengiriman (WhatsApp atau Email).', 'warning');
        return;
      }

      const btn = document.getElementById('btnSendFuSubmit');
      const originalText = btn.innerHTML;
      btn.setAttribute('disabled', 'true');
      btn.innerHTML = '<span class="material-symbols-outlined text-sm animate-spin">refresh</span><span>Menyiapkan Pengingat...</span>';

      try {
        const res = await fetch('{{ route("dashboard.followup") }}', {
          method: 'POST',
          headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': '{{ csrf_token() }}',
            'Accept': 'application/json'
          },
          body: JSON.stringify({ target, channels, message })
        });

        const data = await res.json();
        if (res.ok && data.success) {
          const recipients = Array.isArray(data.recipients) ? data.recipients : [];
          if (waChecked && recipients.length > 0) {
            const resBox = document.getElementById('fuWaResultBox');
            const resList = document.getElementById('fuWaResultList');
            const resCount = document.getElementById('fuWaResultCount');
            if (resCount) resCount.innerText = `${recipients.length} Dokter`;
            if (resList) {
              resList.innerHTML = recipients.map(r => `
                <div class="p-2 rounded-xl bg-white border border-emerald-200/80 flex items-center justify-between gap-2">
                  <div class="min-w-0">
                    <p class="font-bold text-slate-800 text-[11px] truncate">${escapeFuHtml(r.name)}</p>
                    <p class="text-[10px] text-slate-500 truncate">${escapeFuHtml(r.branch || '-')} &bull; ${escapeFuHtml(r.phone || 'Belum ada nomor WA')}</p>
                  </div>
                  ${r.wa_url
                    ? `<a href="${escapeFuHtml(r.wa_url)}" target="_blank" rel="noopener noreferrer" class="shrink-0 px-2.5 py-1.5 rounded-lg bg-[#16b3ac] hover:bg-[#129993] text-white text-[10px] font-extrabold transition inline-flex items-center gap-1"><span>Buka WhatsApp &rarr;</span></a>`
                    : `<span class="shrink-0 px-2 py-1 rounded-lg bg-slate-100 text-slate-500 text-[10px] font-bold">No. WA belum diisi</span>`
                  }
                </div>
              `).join('');
            }
            if (resBox) resBox.classList.remove('hidden');

            const validRecipients = recipients.filter(r => Boolean(r.wa_url));
            if (recipients.length === 1 && validRecipients.length === 1) {
              window.open(validRecipients[0].wa_url, '_blank', 'noopener,noreferrer');
            }
            showToast(`Riwayat follow-up dicatat & tautan WhatsApp Web/App siap untuk ${recipients.length} dokter (${data.target_label}).`, 'success');
          } else {
            closeFollowUpModal();
            showToast(`Sukses: ${data.recipients_count} notifikasi berhasil dicatat (${data.target_label})!`, 'success');
          }
        } else {
          showToast(data.message || 'Gagal mengirimkan notifikasi follow-up.', 'error');
        }
      } catch (err) {
        showToast('Terjadi kesalahan jaringan saat menyimpan riwayat pengingat.', 'error');
      } finally {
        btn.removeAttribute('disabled');
        btn.innerHTML = originalText;
      }
    }

    function launchKemenkesPortal(doctorId, doctorName) {
      showToast('Membuka Portal Kemenkes & mencatat riwayat kerja...', 'info');

      fetch('{{ route("kemenkes.track") }}', {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'X-CSRF-TOKEN': '{{ csrf_token() }}'
        },
        body: JSON.stringify({
          doctor_id: doctorId || null,
          doctor_name: doctorName || null,
          source: 'dashboard_hero_cta'
        })
      })
      .then(res => res.json())
      .then(data => {
        if (data.success) {
          showToast('Sesi Kemenkes tercatat otomatis ke log kinerja admin!', 'success');
          window.open(data.portal_url || 'https://satusehat.kemkes.go.id/sdmk/login', '_blank');
        } else {
          window.open('https://satusehat.kemkes.go.id/sdmk/login', '_blank');
        }
      })
      .catch(() => {
        window.open('https://satusehat.kemkes.go.id/sdmk/login', '_blank');
      });
    }

    function selectOrgScope(scope, labelText) {
      if (scope === 'all') {
        window.location.href = '/dashboard';
      } else {
        window.location.href = '/dashboard?scope=' + encodeURIComponent(scope);
      }
    }

    function setCompletionMetric(mode) {
      const btnPct = document.getElementById('toggleMetricPct');
      const btnNum = document.getElementById('toggleMetricNum');
      if (!btnPct || !btnNum) return;

      if (mode === 'percentage') {
        btnPct.className = 'px-3.5 py-1.5 rounded-lg bg-white text-slate-900 font-extrabold shadow-2xs transition';
        btnNum.className = 'px-3.5 py-1.5 rounded-lg text-slate-500 hover:text-slate-900 font-bold transition';
        document.querySelectorAll('.stat-pct').forEach(el => el.classList.remove('hidden'));
        document.querySelectorAll('.stat-count').forEach(el => {
          el.classList.remove('font-extrabold', 'text-slate-900');
          el.classList.add('font-medium', 'text-slate-400');
        });
      } else {
        btnNum.className = 'px-3.5 py-1.5 rounded-lg bg-white text-slate-900 font-extrabold shadow-2xs transition';
        btnPct.className = 'px-3.5 py-1.5 rounded-lg text-slate-500 hover:text-slate-900 font-bold transition';
        document.querySelectorAll('.stat-pct').forEach(el => el.classList.add('hidden'));
        document.querySelectorAll('.stat-count').forEach(el => {
          el.classList.remove('font-medium', 'text-slate-400');
          el.classList.add('font-extrabold', 'text-slate-900');
        });
      }
    }

    function escKpiHtml(str) {
      return String(str ?? '').replace(/[&<>"']/g, s => ({
        '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
      }[s]));
    }

    function filterKpiDrilldownRows(q) {
      const term = (q || '').toLowerCase().trim();
      document.querySelectorAll('#kpiDrilldownModal .kpi-drill-row').forEach(row => {
        const text = (row.getAttribute('data-search') || '').toLowerCase();
        row.classList.toggle('hidden', term !== '' && !text.includes(term));
      });
    }

    function closeKpiDrilldownModal() {
      const m = document.getElementById('kpiDrilldownModal');
      if (m) m.classList.add('hidden');
    }

    document.addEventListener('keydown', (e) => {
      if (e.key === 'Escape') closeKpiDrilldownModal();
    });

    function openKpiDrilldown(type) {
      const modal = document.getElementById('kpiDrilldownModal');
      const titleEl = document.getElementById('kpiModalTitle');
      const subEl = document.getElementById('kpiModalSubtitle');
      const iconBox = document.getElementById('kpiModalIconBox');
      const iconEl = document.getElementById('kpiModalIcon');
      const bodyEl = document.getElementById('kpiModalBody');
      const footerEl = document.getElementById('kpiModalFooterActions');
      if (!modal || !bodyEl) return;

      const d = POGI_SERVER_DATA || {};
      const totalDocs = Number(d.totalDoctors || 0);
      const targetTot = Number(d.targetTotal || 160);
      const branchSuffix = (d.activeScope && d.activeScope !== 'all') ? '&branch=' + encodeURIComponent(d.activeScopeLabel || '') : '';
      let footerHtml = '<button type="button" onclick="closeKpiDrilldownModal()" class="px-3.5 py-2 text-xs font-bold transition cursor-pointer">Tutup</button>';

      if (type === 'total') {
        titleEl.innerText = `Rincian Total Dokter Sp.OG (${totalDocs} Dokter)`;
        subEl.innerText = `Audit status akun, tahun siklus berjalan, dan cakupan cabang/RS (${d.activeScopeLabel || 'Nasional'})`;
        iconBox.className = 'w-10 h-10 rounded-xl bg-slate-100 text-slate-700 flex items-center justify-center shrink-0';
        iconEl.innerText = 'group';

        const cy = d.cycleYearCounts || {};
        const branches = Array.isArray(d.topBranchesPreview) ? d.topBranchesPreview : [];
        const insts = Array.isArray(d.topInstitutionsPreview) ? d.topInstitutionsPreview : [];
        const isBranchFiltered = Boolean(d.activeScope && d.activeScope !== 'all');
        const yearBars = [1, 2, 3, 4, 5].map(y => {
          const cnt = Number(cy[y] || 0);
          const w = totalDocs > 0 ? Math.round((cnt / totalDocs) * 100) : 0;
          return `
            <div class="space-y-1">
              <div class="flex items-center justify-between text-[11px] font-bold">
                <span class="text-slate-700">Tahun Siklus ke-${y}</span>
                <span class="text-slate-900">${cnt} Dokter (${w}%)</span>
              </div>
              <div class="w-full h-2 bg-slate-100 rounded-full overflow-hidden">
                <div class="h-2 rounded-full ${y >= 4 ? 'bg-amber-500' : 'bg-[#16b3ac]'}" style="width: ${w}%"></div>
              </div>
            </div>
          `;
        }).join('');

        const hierarchySection = isBranchFiltered ? (
          insts.length > 0 ? `
            <div class="p-4 rounded-2xl border border-slate-200 space-y-2.5">
              <div class="flex items-center justify-between gap-2">
                <h4 class="font-extrabold text-slate-800 uppercase tracking-wider text-[11px]">Institusi / RS Jejaring di ${escKpiHtml(d.activeScopeLabel || 'Wilayah Ini')}</h4>
                <span class="text-[10px] font-bold text-slate-500">${insts.length} RS</span>
              </div>
              <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                ${insts.map(rs => `
                  <div onclick="window.location.href='/doctors?institution=' + encodeURIComponent(${JSON.stringify(rs.name)}) + ${JSON.stringify(branchSuffix)}"
                    class="flex items-center justify-between gap-2 px-3 py-2 rounded-xl bg-slate-50 hover:bg-emerald-50/70 border border-slate-100 hover:border-emerald-200 cursor-pointer transition">
                    <span class="font-bold text-slate-800 truncate">${escKpiHtml(rs.name)}</span>
                    <span class="text-[11px] font-bold text-[#16b3ac] shrink-0">${rs.total} Dr (${rs.complete} Complete)</span>
                  </div>
                `).join('')}
              </div>
            </div>
          ` : ''
        ) : (
          branches.length > 0 ? `
            <div class="p-4 rounded-2xl border border-slate-200 space-y-2.5">
              <div class="flex items-center justify-between gap-2 flex-wrap">
                <h4 class="font-extrabold text-slate-800 uppercase tracking-wider text-[11px]">Sebaran Semua Cabang POGI / Provinsi (${branches.length} Wilayah)</h4>
                <span class="text-[10px] font-medium text-slate-400">Klik cabang untuk filter wilayah</span>
              </div>
              <input type="text" oninput="filterKpiDrilldownRows(this.value)" placeholder="Cari nama provinsi atau cabang POGI..."
                class="w-full px-3 py-1.5 rounded-xl bg-slate-50 border border-slate-200 text-xs focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#16b3ac]" />
              <div class="grid grid-cols-1 sm:grid-cols-2 gap-2 max-h-60 overflow-y-auto pr-1">
                ${branches.map(b => `
                  <div data-search="${escKpiHtml(b.name)}" onclick="${b.id ? `selectOrgScope(${JSON.stringify(b.id)})` : `window.location.href='/doctors'`}"
                    class="kpi-drill-row flex items-center justify-between gap-2 px-3 py-2 rounded-xl bg-slate-50 hover:bg-emerald-50/70 border border-slate-100 hover:border-emerald-200 cursor-pointer transition">
                    <span class="font-bold text-slate-800 truncate">${escKpiHtml(b.name)}</span>
                    <span class="text-[11px] font-bold ${b.total > 0 ? 'text-[#16b3ac]' : 'text-slate-400'} shrink-0">${b.total} Dr (${b.complete} Complete)</span>
                  </div>
                `).join('')}
              </div>
            </div>
          ` : ''
        );

        const cardsHtml = incompleteList.length ? incompleteList.map(doc => {
          const shortBadges = (doc.shortages || []).map(s => `<span class="px-1.5 py-0.5 rounded bg-rose-50 text-rose-700 border border-rose-200 text-[10px] font-bold">${escKpiHtml(s)}</span>`).join(' ');
          const pendBadge = doc.pendingItems > 0 ? `<span class="px-1.5 py-0.5 rounded bg-sky-50 text-sky-700 border border-sky-200 text-[10px] font-bold">${doc.pendingItems} berkas siap verif (+${doc.pendingSkp})</span>` : '';
          return `
            <div class="kpi-drill-row p-3 rounded-2xl bg-white border border-slate-200/90 hover:border-teal-300 cursor-pointer space-y-2" data-search="${escKpiHtml(doc.name + ' ' + doc.branch + ' ' + doc.province)}" onclick="window.location.href='/doctor-detail?id=${encodeURIComponent(doc.id)}'">
              <div class="flex items-start justify-between gap-2">
                <div class="min-w-0">
                  <div class="font-bold text-slate-900 text-xs">${escKpiHtml(doc.name)}</div>
                  <div class="text-[11px] text-slate-400 mt-0.5">${escKpiHtml(doc.branch)} &bull; <span class="${doc.cycleYear >= 4 ? 'text-amber-700 font-bold' : ''}">Thn ke-${doc.cycleYear}</span></div>
                </div>
                <div class="text-right font-mono text-[11px] font-bold shrink-0 ${doc.pct >= 75 ? 'text-emerald-700' : 'text-amber-700'}">
                  ${doc.total} / ${doc.targetTotal}<span class="block text-[10px] opacity-80">(${doc.pct}%)</span>
                </div>
              </div>
              <div class="flex flex-wrap gap-1">${pendBadge} ${shortBadges || '<span class="text-[10px] text-slate-400">Menunggu verifikasi/kelengkapan</span>'}</div>
            </div>
          `;
        }).join('') : `<div class="py-8 text-center text-xs text-slate-400">Seluruh dokter pada scope ini sudah berstatus Complete!</div>`;

        bodyEl.innerHTML = `
          <div class="grid grid-cols-3 gap-2.5">
            <div class="p-3 rounded-xl bg-emerald-50 border border-emerald-200/80 text-center">
              <div class="text-[10px] font-bold text-emerald-700 uppercase">Akun Aktif</div>
              <div class="text-xl font-black text-emerald-900 mt-0.5">${d.activeAccountsCount || 0}</div>
            </div>
            <div class="p-3 rounded-xl bg-amber-50 border border-amber-200/80 text-center">
              <div class="text-[10px] font-bold text-amber-700 uppercase">Nonaktif</div>
              <div class="text-xl font-black text-amber-900 mt-0.5">${d.inactiveAccountsCount || 0}</div>
            </div>
            <div class="p-3 rounded-xl bg-rose-50 border border-rose-200/80 text-center">
              <div class="text-[10px] font-bold text-rose-700 uppercase">Diblokir</div>
              <div class="text-xl font-black text-rose-900 mt-0.5">${d.blockAccountsCount || 0}</div>
            </div>
          </div>
          <div class="p-4 rounded-2xl border border-slate-200 space-y-2.5">
            <h4 class="font-extrabold text-slate-800 uppercase tracking-wider text-[11px]">Sebaran Posisi Siklus 5 Tahun</h4>
            ${yearBars}
          </div>
          ${hierarchySection}
        `;
        const doctorsAllHref = branchSuffix ? '/doctors?' + branchSuffix.slice(1) : '/doctors';
        footerHtml += `<a href="${doctorsAllHref}" class="px-4 py-2 rounded-xl bg-[#16b3ac] hover:bg-[#129993] text-white text-xs font-extrabold transition inline-flex items-center gap-1.5"><span>Buka Direktori Dokter</span><span class="material-symbols-outlined text-sm">arrow_forward</span></a>`;
      } else if (type === 'progress') {
        const avgPct = Number(d.avgProgressPct || 0);
        const avgSkp = Number(d.avgTotalSkp || 0);
        const sumSkp = Number(d.sumTotalSkp || 0);
        titleEl.innerText = `Audit Rata-Rata Progres Siklus 5 Tahun (${avgPct}%)`;
        subEl.innerText = `Transparansi rumus perhitungan & distribusi capaian SKP terhadap target ${targetTot} SKP`;
        iconBox.className = 'w-10 h-10 rounded-xl bg-emerald-50 text-[#16b3ac] flex items-center justify-center shrink-0';
        iconEl.innerText = 'trending_up';

        const dist = d.progressDistribution || {};
        const buckets = [
          { key: '0-24', label: '0% – 24% (< 40 SKP)', color: 'bg-rose-500' },
          { key: '25-49', label: '25% – 49% (40 – 79 SKP)', color: 'bg-amber-500' },
          { key: '50-74', label: '50% – 74% (80 – 119 SKP)', color: 'bg-sky-500' },
          { key: '75-99', label: '75% – 99% (120 – 159 SKP)', color: 'bg-teal-500' },
          { key: '100', label: '100%+ (≥ 160 SKP)', color: 'bg-emerald-600' },
        ];
        const bucketHtml = buckets.map(b => {
          const cnt = Number(dist[b.key] || 0);
          const w = totalDocs > 0 ? Math.round((cnt / totalDocs) * 100) : 0;
          return `
            <div class="space-y-1">
              <div class="flex items-center justify-between text-[11px] font-bold">
                <span class="text-slate-700">${b.label}</span>
                <span class="text-slate-900">${cnt} Dokter (${w}%)</span>
              </div>
              <div class="w-full h-2 bg-slate-100 rounded-full overflow-hidden">
                <div class="h-2 rounded-full ${b.color}" style="width: ${w}%"></div>
              </div>
            </div>
          `;
        }).join('');

        const cardsHtml = incompleteList.length ? incompleteList.map(doc => {
          const shortBadges = (doc.shortages || []).map(s => `<span class="px-1.5 py-0.5 rounded bg-rose-50 text-rose-700 border border-rose-200 text-[10px] font-bold">${escKpiHtml(s)}</span>`).join(' ');
          const pendBadge = doc.pendingItems > 0 ? `<span class="px-1.5 py-0.5 rounded bg-sky-50 text-sky-700 border border-sky-200 text-[10px] font-bold">${doc.pendingItems} berkas siap verif (+${doc.pendingSkp})</span>` : '';
          return `
            <div class="kpi-drill-row p-3 rounded-2xl bg-white border border-slate-200/90 hover:border-teal-300 cursor-pointer space-y-2" data-search="${escKpiHtml(doc.name + ' ' + doc.branch + ' ' + doc.province)}" onclick="window.location.href='/doctor-detail?id=${encodeURIComponent(doc.id)}'">
              <div class="flex items-start justify-between gap-2">
                <div class="min-w-0">
                  <div class="font-bold text-slate-900 text-xs">${escKpiHtml(doc.name)}</div>
                  <div class="text-[11px] text-slate-400 mt-0.5">${escKpiHtml(doc.branch)} &bull; <span class="${doc.cycleYear >= 4 ? 'text-amber-700 font-bold' : ''}">Thn ke-${doc.cycleYear}</span></div>
                </div>
                <div class="text-right font-mono text-[11px] font-bold shrink-0 ${doc.pct >= 75 ? 'text-emerald-700' : 'text-amber-700'}">
                  ${doc.total} / ${doc.targetTotal}<span class="block text-[10px] opacity-80">(${doc.pct}%)</span>
                </div>
              </div>
              <div class="flex flex-wrap gap-1">${pendBadge} ${shortBadges || '<span class="text-[10px] text-slate-400">Menunggu verifikasi/kelengkapan</span>'}</div>
            </div>
          `;
        }).join('') : `<div class="py-8 text-center text-xs text-slate-400">Seluruh dokter pada scope ini sudah berstatus Complete!</div>`;

        bodyEl.innerHTML = `
          <div class="p-3.5 rounded-xl bg-emerald-50/70 border border-emerald-200 text-[11px] text-emerald-950 space-y-1">
            <div class="font-extrabold">Pembuktian Matematis:</div>
            <div>&bull; Total SKP Terakumulasi: <strong>${sumSkp.toLocaleString('id-ID')} SKP</strong> &divide; <strong>${totalDocs} Dokter</strong> = <strong>${avgSkp.toLocaleString('id-ID')} SKP / dokter</strong></div>
            <div>&bull; Persentase Rata-rata: <strong>(${avgSkp.toLocaleString('id-ID')} &divide; ${targetTot} SKP) &times; 100% &approx; ${avgPct}%</strong></div>
          </div>
          <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5">
            <div class="p-3 rounded-xl bg-emerald-50/60 border border-emerald-200">
              <div class="text-[10px] font-bold text-emerald-700">1. Pembelajaran (20%–40%)</div>
              <div class="text-base font-black text-emerald-950 mt-0.5">${Number(d.avgPembelajaranSkp || 0)} <span class="text-[11px] font-normal text-slate-500">SKP (${Number(d.avgPembelajaranPct || 0)}%)</span></div>
            </div>
            <div class="p-3 rounded-xl bg-sky-50/60 border border-sky-200">
              <div class="text-[10px] font-bold text-sky-700">2. Pelayanan (60%–80%)</div>
              <div class="text-base font-black text-sky-950 mt-0.5">${Number(d.avgPelayananSkp || 0)} <span class="text-[11px] font-normal text-slate-500">SKP (${Number(d.avgPelayananPct || 0)}%)</span></div>
            </div>
            <div class="p-3 rounded-xl bg-amber-50/60 border border-amber-200">
              <div class="text-[10px] font-bold text-amber-700">3. Pengabdian (2%–10%)</div>
              <div class="text-base font-black text-amber-950 mt-0.5">${Number(d.avgPengabdianSkp || 0)} <span class="text-[11px] font-normal text-slate-500">SKP (${Number(d.avgPengabdianPct || 0)}%)</span></div>
            </div>
          </div>
          <div class="p-4 rounded-2xl border border-slate-200 space-y-2.5">
            <h4 class="font-extrabold text-slate-800 uppercase tracking-wider text-[11px]">Distribusi Progres Dokter (Total ${totalDocs} Dokter)</h4>
            ${bucketHtml}
          </div>
        `;
        footerHtml += `<a href="/reports" class="px-4 py-2 rounded-xl bg-[#16b3ac] hover:bg-[#129993] text-white text-xs font-extrabold transition inline-flex items-center gap-1.5"><span>Buka Laporan &amp; Ekspor PDF</span><span class="material-symbols-outlined text-sm">assessment</span></a>`;
      } else if (type === 'complete') {
        const compCount = Number(d.completeCount || 0);
        const list = Array.isArray(d.completeDoctorsList) ? d.completeDoctorsList : [];
        titleEl.innerText = `Daftar Dokter Status Complete (${compCount} Dokter)`;
        subEl.innerText = `Memenuhi KMK 1111/2026: Pemb 20–40% (≥32), Pel 60–80% (≥96), Peng 2–10% (≥3,2), Total ≥${targetTot} SKP`;
        iconBox.className = 'w-10 h-10 rounded-xl bg-emerald-50 text-emerald-700 flex items-center justify-center shrink-0';
        iconEl.innerText = 'check_circle';

        const rowsHtml = list.length > 0 ? list.map(doc => `
          <tr class="kpi-drill-row hover:bg-slate-50 cursor-pointer" data-search="${escKpiHtml(doc.name + ' ' + doc.branch + ' ' + doc.province)}" onclick="window.location.href='/doctor-detail?id=${encodeURIComponent(doc.id)}'">
            <td class="py-2.5 px-3">
              <div class="font-bold text-slate-900">${escKpiHtml(doc.name)}</div>
              <div class="text-[10px] text-slate-400">${escKpiHtml(doc.branch)} &bull; Thn ke-${doc.cycleYear}</div>
            </td>
            <td class="py-2.5 px-2 text-right font-mono">${doc.pemb}</td>
            <td class="py-2.5 px-2 text-right font-mono">${doc.pel}</td>
            <td class="py-2.5 px-2 text-right font-mono">${doc.peng}</td>
            <td class="py-2.5 px-3 text-right font-black text-emerald-700 font-mono">${doc.total} SKP</td>
          </tr>
        `).join('') : `<tr><td colspan="5" class="py-8 text-center text-slate-400">Belum ada dokter berstatus Complete pada scope ini.</td></tr>`;

        const cardsHtml = incompleteList.length ? incompleteList.map(doc => {
          const shortBadges = (doc.shortages || []).map(s => `<span class="px-1.5 py-0.5 rounded bg-rose-50 text-rose-700 border border-rose-200 text-[10px] font-bold">${escKpiHtml(s)}</span>`).join(' ');
          const pendBadge = doc.pendingItems > 0 ? `<span class="px-1.5 py-0.5 rounded bg-sky-50 text-sky-700 border border-sky-200 text-[10px] font-bold">${doc.pendingItems} berkas siap verif (+${doc.pendingSkp})</span>` : '';
          return `
            <div class="kpi-drill-row p-3 rounded-2xl bg-white border border-slate-200/90 hover:border-teal-300 cursor-pointer space-y-2" data-search="${escKpiHtml(doc.name + ' ' + doc.branch + ' ' + doc.province)}" onclick="window.location.href='/doctor-detail?id=${encodeURIComponent(doc.id)}'">
              <div class="flex items-start justify-between gap-2">
                <div class="min-w-0">
                  <div class="font-bold text-slate-900 text-xs">${escKpiHtml(doc.name)}</div>
                  <div class="text-[11px] text-slate-400 mt-0.5">${escKpiHtml(doc.branch)} &bull; <span class="${doc.cycleYear >= 4 ? 'text-amber-700 font-bold' : ''}">Thn ke-${doc.cycleYear}</span></div>
                </div>
                <div class="text-right font-mono text-[11px] font-bold shrink-0 ${doc.pct >= 75 ? 'text-emerald-700' : 'text-amber-700'}">
                  ${doc.total} / ${doc.targetTotal}<span class="block text-[10px] opacity-80">(${doc.pct}%)</span>
                </div>
              </div>
              <div class="flex flex-wrap gap-1">${pendBadge} ${shortBadges || '<span class="text-[10px] text-slate-400">Menunggu verifikasi/kelengkapan</span>'}</div>
            </div>
          `;
        }).join('') : `<div class="py-8 text-center text-xs text-slate-400">Seluruh dokter pada scope ini sudah berstatus Complete!</div>`;

        bodyEl.innerHTML = `
          <div class="p-3 rounded-xl bg-emerald-50 border border-emerald-200 text-[11px] text-emerald-900">
            <strong>Kriteria Audit Complete:</strong> Status berubah menjadi <strong>COMPLETE</strong> hanya jika dokumen terverifikasi seluruhnya (<em>0 pending &amp; 0 missing</em>) dan ketiga ranah memenuhi komposisi baku Dokter Spesialis tanpa komposisi bebas.
          </div>
          <input type="text" oninput="filterKpiDrilldownRows(this.value)" placeholder="Cari nama dokter atau cabang pada daftar Complete..."
            class="w-full px-3.5 py-2 rounded-xl bg-slate-50 border border-slate-200 text-xs focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#16b3ac]" />
          <div class="rounded-xl border border-slate-200 overflow-x-auto">
            <table class="w-full text-left text-xs">
              <thead class="bg-slate-50 border-b border-slate-200 text-[10px] uppercase text-slate-500 font-bold">
                <tr>
                  <th class="py-2 px-3" scope="col">Dokter Sp.OG &amp; Cabang</th>
                  <th class="py-2 px-2 text-right" scope="col">Pemb.</th>
                  <th class="py-2 px-2 text-right" scope="col">Pel.</th>
                  <th class="py-2 px-2 text-right" scope="col">Peng.</th>
                  <th class="py-2 px-3 text-right" scope="col">Total</th>
                </tr>
              </thead>
              <tbody class="divide-y divide-slate-100">${rowsHtml}</tbody>
            </table>
          </div>
        `;
        footerHtml += `<a href="/doctors?status=Complete${branchSuffix}" class="px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-extrabold transition inline-flex items-center gap-1.5"><span>Lihat Semua di Direktori</span><span class="material-symbols-outlined text-sm">arrow_forward</span></a>`;
      } else if (type === 'incomplete') {
        const incCount = Number(d.incompleteCount || 0);
        const tri = d.incompleteTriage || {};
        const list = Array.isArray(d.incompleteDoctorsList) ? d.incompleteDoctorsList : [];
        titleEl.innerText = `Triase & Tindak Lanjut Dokter Incomplete (${incCount} Dokter)`;
        subEl.innerText = `Pemetaan akar penyebab belum Complete & prioritas follow-up segera`;
        iconBox.className = 'w-10 h-10 rounded-xl bg-amber-50 text-amber-700 flex items-center justify-center shrink-0';
        iconEl.innerText = 'warning';

        const rowsHtml = list.length > 0 ? list.map(doc => {
          const shortBadges = (doc.shortages || []).map(s => `<span class="px-1.5 py-0.5 rounded bg-rose-50 text-rose-700 border border-rose-200 text-[10px] font-bold">${escKpiHtml(s)}</span>`).join(' ');
          const pendBadge = doc.pendingItems > 0 ? `<span class="px-1.5 py-0.5 rounded bg-sky-50 text-sky-700 border border-sky-200 text-[10px] font-bold">${doc.pendingItems} berkas siap verif (+${doc.pendingSkp})</span>` : '';
          return `
            <tr class="kpi-drill-row hover:bg-slate-50 cursor-pointer" data-search="${escKpiHtml(doc.name + ' ' + doc.branch + ' ' + doc.province)}" onclick="window.location.href='/doctor-detail?id=${encodeURIComponent(doc.id)}'">
              <td class="py-2.5 px-3">
                <div class="font-bold text-slate-900">${escKpiHtml(doc.name)}</div>
                <div class="text-[10px] text-slate-400">${escKpiHtml(doc.branch)} &bull; <span class="${doc.cycleYear >= 4 ? 'text-amber-700 font-bold' : ''}">Thn ke-${doc.cycleYear}</span></div>
              </td>
              <td class="py-2.5 px-2 text-right font-mono font-bold ${doc.pct >= 75 ? 'text-emerald-700' : 'text-amber-700'}">${doc.total} / ${doc.targetTotal} (${doc.pct}%)</td>
              <td class="py-2.5 px-3">
                <div class="flex flex-wrap gap-1">${pendBadge} ${shortBadges || '<span class="text-[10px] text-slate-400">Menunggu verifikasi/kelengkapan</span>'}</div>
              </td>
            </tr>
          `;
        }).join('') : `<tr><td colspan="3" class="py-8 text-center text-slate-400">Seluruh dokter pada scope ini sudah berstatus Complete!</td></tr>`;

        const cardsHtml = incompleteList.length ? incompleteList.map(doc => {
          const shortBadges = (doc.shortages || []).map(s => `<span class="px-1.5 py-0.5 rounded bg-rose-50 text-rose-700 border border-rose-200 text-[10px] font-bold">${escKpiHtml(s)}</span>`).join(' ');
          const pendBadge = doc.pendingItems > 0 ? `<span class="px-1.5 py-0.5 rounded bg-sky-50 text-sky-700 border border-sky-200 text-[10px] font-bold">${doc.pendingItems} berkas siap verif (+${doc.pendingSkp})</span>` : '';
          return `
            <div class="kpi-drill-row p-3 rounded-2xl bg-white border border-slate-200/90 hover:border-teal-300 cursor-pointer space-y-2" data-search="${escKpiHtml(doc.name + ' ' + doc.branch + ' ' + doc.province)}" onclick="window.location.href='/doctor-detail?id=${encodeURIComponent(doc.id)}'">
              <div class="flex items-start justify-between gap-2">
                <div class="min-w-0">
                  <div class="font-bold text-slate-900 text-xs">${escKpiHtml(doc.name)}</div>
                  <div class="text-[11px] text-slate-400 mt-0.5">${escKpiHtml(doc.branch)} &bull; <span class="${doc.cycleYear >= 4 ? 'text-amber-700 font-bold' : ''}">Thn ke-${doc.cycleYear}</span></div>
                </div>
                <div class="text-right font-mono text-[11px] font-bold shrink-0 ${doc.pct >= 75 ? 'text-emerald-700' : 'text-amber-700'}">
                  ${doc.total} / ${doc.targetTotal}<span class="block text-[10px] opacity-80">(${doc.pct}%)</span>
                </div>
              </div>
              <div class="flex flex-wrap gap-1">${pendBadge} ${shortBadges || '<span class="text-[10px] text-slate-400">Menunggu verifikasi/kelengkapan</span>'}</div>
            </div>
          `;
        }).join('') : `<div class="py-8 text-center text-xs text-slate-400">Seluruh dokter pada scope ini sudah berstatus Complete!</div>`;

        bodyEl.innerHTML = `
          <div class="grid grid-cols-2 sm:grid-cols-5 gap-2">
            <div class="p-2.5 rounded-xl bg-sky-50 border border-sky-200 text-center">
              <div class="text-[10px] font-bold text-sky-700">Siap Verifikasi</div>
              <div class="text-lg font-black text-sky-950">${tri.waitingVerification || 0}</div>
            </div>
            <div class="p-2.5 rounded-xl bg-amber-50 border border-amber-200 text-center">
              <div class="text-[10px] font-bold text-amber-800">Kritis Thn 4–5</div>
              <div class="text-lg font-black text-amber-950">${tri.criticalYear45 || 0}</div>
            </div>
            <div class="p-2.5 rounded-xl bg-rose-50 border border-rose-200 text-center">
              <div class="text-[10px] font-bold text-rose-700">Kurang Pel.</div>
              <div class="text-lg font-black text-rose-950">${tri.deficitPelayanan || 0}</div>
            </div>
            <div class="p-2.5 rounded-xl bg-emerald-50 border border-emerald-200 text-center">
              <div class="text-[10px] font-bold text-emerald-700">Kurang Pemb.</div>
              <div class="text-lg font-black text-emerald-950">${tri.deficitPembelajaran || 0}</div>
            </div>
            <div class="p-2.5 rounded-xl bg-slate-100 border border-slate-200 text-center col-span-2 sm:col-span-1">
              <div class="text-[10px] font-bold text-slate-600">Kurang Peng.</div>
              <div class="text-lg font-black text-slate-900">${tri.deficitPengabdian || 0}</div>
            </div>
          </div>
          <input type="text" oninput="filterKpiDrilldownRows(this.value)" placeholder="Cari nama dokter atau cabang pada daftar prioritas Incomplete..."
            class="w-full px-3.5 py-2 rounded-xl bg-slate-50 border border-slate-200 text-xs focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#16b3ac]" />
          <div class="sm:hidden space-y-2.5">
            ${cardsHtml}
          </div>
          <div class="hidden sm:block rounded-xl border border-slate-200 overflow-x-auto">
            <table class="w-full text-left text-xs">
              <thead class="bg-slate-50 border-b border-slate-200 text-[10px] uppercase text-slate-500 font-bold">
                <tr>
                  <th class="py-2 px-3" scope="col">Dokter (Urut Prioritas)</th>
                  <th class="py-2 px-2 text-right" scope="col">Capaian</th>
                  <th class="py-2 px-3" scope="col">Kekurangan / Status Verifikasi</th>
                </tr>
              </thead>
              <tbody class="divide-y divide-slate-100">${rowsHtml}</tbody>
            </table>
          </div>
        `;
        footerHtml += `
          ${(window.rbacCan ? window.rbacCan('btn.dashboard.follow_up') : false) ? `<button type="button" data-rbac="btn.dashboard.follow_up" onclick="closeKpiDrilldownModal(); openFollowUpModal('lowest');" class="px-2.5 sm:px-3.5 py-2 rounded-xl bg-amber-500 hover:bg-amber-600 text-white text-[11px] sm:text-xs font-extrabold transition inline-flex items-center gap-1 whitespace-nowrap rbac-operational cursor-pointer">
            <span class="material-symbols-outlined text-sm">notifications_active</span><span>Reminder WA</span>
          </button>` : ''}
          <a href="/doctors?status=Incomplete${branchSuffix}" class="px-3 sm:px-4 py-2 rounded-xl bg-[#16b3ac] hover:bg-[#129993] text-white text-[11px] sm:text-xs font-extrabold transition inline-flex items-center gap-1 whitespace-nowrap">
            <span>Incomplete</span><span class="material-symbols-outlined text-sm">arrow_forward</span>
          </a>
        `;
      }

      if (footerEl) footerEl.innerHTML = footerHtml;
      modal.classList.remove('hidden');
    }

    let ACTIVE_PROVINCE_MODAL_STATE = {
      province: null,
      hospitals: [],
      selectedId: null
    };

    function getRsInitials(name) {
      const cleaned = String(name || 'RS').replace(/^(RSUD|RSUP|RSU|RSIA|RSK|RS)\s+/i, '').trim();
      const parts = cleaned.split(/\s+/).filter(Boolean);
      if (parts.length >= 2) return (parts[0][0] + parts[1][0]).toUpperCase();
      return String(name || 'RS').substring(0, 2).toUpperCase();
    }

    async function openProvinceHospitalsModal(provinceName) {
      const modal = document.getElementById('provinceHospitalsModal');
      const loadingEl = document.getElementById('provModalLoading');
      const bodyEl = document.getElementById('provModalBody');
      const titleEl = document.getElementById('provModalTitle');
      const subEl = document.getElementById('provModalSubtitle');
      const ratePillEl = document.getElementById('provModalRatePill');
      const searchEl = document.getElementById('provModalRsSearch');
      const dirLink = document.getElementById('provModalDirectoryLink');

      if (!modal) return;
      if (searchEl) searchEl.value = '';
      if (titleEl) titleEl.innerText = provinceName || 'Detail Provinsi';
      if (subEl) subEl.innerText = 'Memuat daftar rumah sakit & dokter binaan...';
      if (ratePillEl) {
        ratePillEl.innerText = 'Memuat...';
        ratePillEl.className = 'px-2 py-0.5 rounded-full text-[10px] font-extrabold bg-slate-100 text-slate-600 border border-slate-200';
      }
      if (dirLink) dirLink.href = '/doctors?province=' + encodeURIComponent(provinceName || '');

      if (loadingEl) loadingEl.classList.remove('hidden');
      if (bodyEl) bodyEl.classList.add('hidden');
      modal.classList.remove('hidden');

      try {
        const res = await fetch(`{{ route('dashboard.province_hospitals') }}?province=${encodeURIComponent(provinceName || '')}`, {
          headers: { 'Accept': 'application/json' }
        });
        const data = await res.json();

        if (!res.ok || !data.success) {
          throw new Error(data.message || 'Gagal memuat data rumah sakit provinsi.');
        }

        ACTIVE_PROVINCE_MODAL_STATE = {
          province: data.province,
          hospitals: Array.isArray(data.hospitals) ? data.hospitals : [],
          selectedId: (Array.isArray(data.hospitals) && data.hospitals.length > 0) ? data.hospitals[0].id : null
        };

        const prov = data.province || {};
        if (titleEl) titleEl.innerText = prov.name || provinceName;
        if (subEl) {
          subEl.innerText = `${prov.branch_name || '-'} • ${prov.total_hospitals || 0} RS/Faskes • ${prov.total_doctors || 0} Dokter (${prov.complete_doctors || 0} Tuntas)`;
        }
        if (dirLink) dirLink.href = '/doctors?province=' + encodeURIComponent(prov.name || provinceName || '');

        const rate = Number(prov.completion_rate || 0);
        if (ratePillEl) {
          ratePillEl.innerText = `${rate.toFixed(0)}% Tuntas`;
          if (rate >= 85) {
            ratePillEl.className = 'px-2.5 py-0.5 rounded-full text-[10px] font-extrabold bg-emerald-50 text-emerald-700 border border-emerald-200';
          } else if (rate >= 50) {
            ratePillEl.className = 'px-2.5 py-0.5 rounded-full text-[10px] font-extrabold bg-amber-50 text-amber-800 border border-amber-200';
          } else {
            ratePillEl.className = 'px-2.5 py-0.5 rounded-full text-[10px] font-extrabold bg-rose-50 text-rose-700 border border-rose-200';
          }
        }

        if (loadingEl) loadingEl.classList.add('hidden');
        if (bodyEl) bodyEl.classList.remove('hidden');

        renderProvinceHospitalList();
        selectProvinceHospital(ACTIVE_PROVINCE_MODAL_STATE.selectedId, false);
      } catch (err) {
        if (loadingEl) loadingEl.classList.add('hidden');
        if (typeof showToast === 'function') showToast(pogiFormatError(err, 'Gagal memuat detail provinsi. Silakan coba lagi.'), 'warning');
        closeProvinceHospitalsModal();
      }
    }

    function closeProvinceHospitalsModal() {
      const modal = document.getElementById('provinceHospitalsModal');
      if (modal) modal.classList.add('hidden');
    }

    function renderProvinceHospitalList() {
      const listEl = document.getElementById('provModalHospitalList');
      const countBadge = document.getElementById('provModalRsCountBadge');
      const showingEl = document.getElementById('provModalRsShowing');
      const footerEl = document.getElementById('provModalHospitalFooter');
      const searchQ = (document.getElementById('provModalRsSearch')?.value || '').trim().toLowerCase();

      const allHospitals = ACTIVE_PROVINCE_MODAL_STATE.hospitals || [];
      const filtered = searchQ
        ? allHospitals.filter(h =>
            (h.name || '').toLowerCase().includes(searchQ) ||
            (h.city || '').toLowerCase().includes(searchQ) ||
            (h.code || '').toLowerCase().includes(searchQ) ||
            (h.institution_type || '').toLowerCase().includes(searchQ)
          )
        : allHospitals;

      if (countBadge) countBadge.innerText = `${allHospitals.length} RS`;
      if (showingEl) showingEl.innerText = `Menampilkan 1–${filtered.length} dari ${allHospitals.length} RS`;
      if (footerEl) footerEl.innerText = `Menampilkan ${filtered.length} dari ${allHospitals.length} RS / Faskes`;

      if (!listEl) return;
      if (filtered.length === 0) {
        listEl.innerHTML = `
          <div class="p-6 text-center text-slate-400 text-xs">
            <span class="material-symbols-outlined text-3xl text-slate-300 mb-1">local_hospital</span>
            <p class="font-bold text-slate-600">Tidak ada rumah sakit ditemukan</p>
            <p class="text-[11px] mt-0.5">Coba ubah kata kunci pencarian.</p>
          </div>
        `;
        return;
      }

      listEl.innerHTML = filtered.map(h => {
        const isSel = String(ACTIVE_PROVINCE_MODAL_STATE.selectedId) === String(h.id);
        const rate = Number(h.completion_rate || 0);
        const badgeCircle = h.total_doctors === 0
          ? 'bg-slate-200 text-slate-600'
          : (rate >= 85 ? 'bg-emerald-500 text-white' : (rate >= 50 ? 'bg-amber-500 text-white' : 'bg-rose-500 text-white'));
        const pendingBadge = h.pending_docs_count > 0
          ? `<span class="px-1.5 py-0.5 rounded bg-amber-50 text-amber-700 border border-amber-200 text-[10px] font-extrabold">Verifikasi ${h.pending_docs_count}</span>`
          : (h.incomplete_doctors > 0
              ? `<span class="px-1.5 py-0.5 rounded bg-rose-50 text-rose-700 border border-rose-200 text-[10px] font-bold">Belum Tuntas ${h.incomplete_doctors}</span>`
              : `<span class="px-1.5 py-0.5 rounded bg-slate-100 text-slate-500 text-[10px] font-bold">${h.total_doctors} Dokter</span>`);

        return `
          <button type="button" onclick="selectProvinceHospital('${escapeFuHtml(h.id)}', true)"
            class="w-full text-left p-3 rounded-2xl border transition cursor-pointer flex items-center justify-between gap-2.5 ${isSel ? 'bg-teal-50/70 border-[#16b3ac] ring-1 ring-[#16b3ac]' : 'bg-white border-slate-200/80 hover:border-teal-300 hover:bg-slate-50/70'}">
            <div class="flex items-start gap-2.5 min-w-0 flex-1">
              <div class="w-9 h-9 rounded-full ${isSel ? 'bg-[#16b3ac] text-white' : 'bg-teal-100/80 text-[#0f8b85]'} flex items-center justify-center font-black text-xs shrink-0">
                ${escapeFuHtml(getRsInitials(h.name))}
              </div>
              <div class="min-w-0 flex-1">
                <p class="font-extrabold text-slate-900 text-xs truncate">${escapeFuHtml(h.name)}</p>
                <p class="text-[11px] text-slate-500 truncate mt-0.5">${escapeFuHtml(h.institution_type || 'RS Jejaring')} &bull; ${escapeFuHtml(h.city || '-')}</p>
                <div class="flex items-center gap-1.5 mt-1.5 flex-wrap">
                  ${pendingBadge}
                  <span class="text-[10px] font-bold text-slate-500">${h.total_doctors} Dokter &bull; Rata-rata ${h.avg_skp} SKP</span>
                </div>
              </div>
            </div>
            <div class="w-8 h-8 rounded-full ${badgeCircle} flex items-center justify-center text-[10px] font-black shrink-0 shadow-2xs" title="Persentase ketuntasan">
              ${h.total_doctors === 0 ? '0' : Math.round(rate) + '%'}
            </div>
          </button>
        `;
      }).join('');
    }

    function selectProvinceHospital(instId, openDrawerOnMobile = false) {
      const allHospitals = ACTIVE_PROVINCE_MODAL_STATE.hospitals || [];
      const h = allHospitals.find(x => String(x.id) === String(instId)) || allHospitals[0] || null;
      ACTIVE_PROVINCE_MODAL_STATE.selectedId = h ? h.id : null;
      renderProvinceHospitalList();

      const detailEl = document.getElementById('provModalDetailPanel');
      if (!detailEl) return;

      if (!h) {
        detailEl.innerHTML = `
          <div class="h-full flex flex-col items-center justify-center text-center p-8 text-slate-400">
            <span class="material-symbols-outlined text-4xl text-slate-300 mb-2">local_hospital</span>
            <p class="text-sm font-bold text-slate-600">Belum ada data Rumah Sakit di provinsi ini</p>
            <p class="text-xs mt-1">Tambahkan faskes melalui menu Kelola Data Induk → Fasilitas Kesehatan.</p>
          </div>
        `;
        return;
      }

      const provName = ACTIVE_PROVINCE_MODAL_STATE.province?.name || '';
      const branchName = ACTIVE_PROVINCE_MODAL_STATE.province?.branch_name || '-';
      const rate = Number(h.completion_rate || 0);
      const statusBadge = h.total_doctors === 0
        ? '<span class="px-2.5 py-0.5 rounded-full bg-slate-100 text-slate-600 text-[10px] font-extrabold">Belum Ada Dokter</span>'
        : (rate >= 85
            ? '<span class="px-2.5 py-0.5 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200 text-[10px] font-extrabold">Terpenuhi (&ge;85%)</span>'
            : '<span class="px-2.5 py-0.5 rounded-full bg-rose-50 text-rose-700 border border-rose-200 text-[10px] font-extrabold">Perlu Percepatan SKP</span>');

      const rateCircleCls = h.total_doctors === 0
        ? 'bg-slate-400 text-white'
        : (rate >= 85 ? 'bg-emerald-500 text-white' : (rate >= 50 ? 'bg-amber-500 text-white' : 'bg-rose-500 text-white'));

      const doctorsHtml = (h.doctors && h.doctors.length > 0)
        ? h.doctors.map(d => {
            const docInitials = String(d.name || 'DR').replace(/^(dr\.|Prof\.|Dr\.)\s+/ig, '').trim().substring(0, 2).toUpperCase();
            const isComp = Boolean(d.is_complete);
            const waUrl = d.wa_digits
              ? `https://wa.me/${d.wa_digits}?text=${encodeURIComponent(`Yth. ${d.name} (${d.branch}), pengingat pemenuhan 160 SKP Kemenkes (capaian saat ini ${d.total_credits} SKP).`)}`
              : null;

            return `
              <div class="p-3.5 rounded-2xl border border-slate-200/90 hover:border-teal-300 transition bg-slate-50/40 space-y-2.5">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2.5">
                  <div class="flex items-center gap-3 min-w-0">
                    <div class="w-10 h-10 rounded-xl bg-[#16b3ac] text-white font-black text-xs flex items-center justify-center shrink-0">
                      ${escapeFuHtml(docInitials)}
                    </div>
                    <div class="min-w-0">
                      <div class="flex items-center gap-2 flex-wrap">
                        <p class="font-extrabold text-slate-900 text-xs sm:text-sm truncate">${escapeFuHtml(d.name)}</p>
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold ${isComp ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-rose-50 text-rose-700 border border-rose-200'}">
                          ${isComp ? 'Terpenuhi (160 SKP)' : 'Belum Terpenuhi'}
                        </span>
                      </div>
                      <p class="text-[11px] text-slate-500 truncate mt-0.5">
                        ${escapeFuHtml(d.npa_pogi)} &bull; PIC: ${escapeFuHtml(d.pic_name)} &bull; SIP: ${escapeFuHtml(d.sip_number)}
                      </p>
                    </div>
                  </div>
                  <div class="flex items-center gap-1.5 shrink-0">
                    ${waUrl
                      ? `<a href="${escapeFuHtml(waUrl)}" target="_blank" rel="noopener noreferrer" class="px-2.5 py-1.5 rounded-xl bg-white hover:bg-emerald-50 text-emerald-700 border border-emerald-200 text-[11px] font-bold transition inline-flex items-center gap-1"><span>WhatsApp</span></a>`
                      : ''}
                    <a href="/doctor-detail?id=${encodeURIComponent(d.id)}" class="px-3 py-1.5 rounded-xl bg-[#16b3ac] hover:bg-[#129993] text-white text-[11px] font-extrabold transition inline-flex items-center gap-1">
                      <span>Portofolio</span>
                      <span class="material-symbols-outlined text-xs">arrow_forward</span>
                    </a>
                  </div>
                </div>

                <div class="grid grid-cols-2 sm:grid-cols-4 gap-2 text-[11px]">
                  <div class="p-2 rounded-xl bg-white border border-slate-200/80">
                    <span class="text-slate-400 font-semibold block">Total SKP</span>
                    <span class="font-black text-slate-900">${d.total_credits} / ${d.target_credits}</span>
                  </div>
                  <div class="p-2 rounded-xl bg-white border border-slate-200/80">
                    <span class="text-slate-400 font-semibold block">Pembelajaran</span>
                    <span class="font-extrabold text-teal-700">${d.pembelajaran} / ${d.target_pembelajaran}</span>
                  </div>
                  <div class="p-2 rounded-xl bg-white border border-slate-200/80">
                    <span class="text-slate-400 font-semibold block">Pelayanan</span>
                    <span class="font-extrabold text-slate-800">${d.pelayanan} / ${d.target_pelayanan}</span>
                  </div>
                  <div class="p-2 rounded-xl bg-white border border-slate-200/80">
                    <span class="text-slate-400 font-semibold block">Pengabdian</span>
                    <span class="font-extrabold text-slate-800">${d.pengabdian} / ${d.target_pengabdian}</span>
                  </div>
                </div>
              </div>
            `;
          }).join('')
        : `
          <div class="p-8 rounded-2xl border border-dashed border-slate-200 bg-slate-50/70 text-center text-slate-400">
            <span class="material-symbols-outlined text-3xl text-slate-300 mb-1">stethoscope</span>
            <p class="text-xs font-bold text-slate-600">Belum ada Dokter Spesialis Obgyn terdaftar di rumah sakit ini</p>
            <p class="text-[11px] mt-0.5">Tambahkan atau pindahkan dokter ke ${escapeFuHtml(h.name)} melalui menu Data Dokter.</p>
          </div>
        `;

      detailEl.innerHTML = `
        <!-- Header RS (Gaya Profil Gambar 2) -->
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-4 border-b border-slate-100">
          <div class="flex items-start gap-3 min-w-0">
            <div class="w-12 h-12 rounded-2xl bg-[#16b3ac] text-white font-black text-sm flex items-center justify-center shadow-xs shrink-0">
              ${escapeFuHtml(getRsInitials(h.name))}
            </div>
            <div class="min-w-0">
              <div class="flex items-center gap-2 flex-wrap">
                <h4 class="font-black text-slate-900 text-base sm:text-lg leading-tight">${escapeFuHtml(h.name)}</h4>
                ${statusBadge}
              </div>
              <p class="text-xs text-slate-500 mt-1 truncate">
                <span class="font-mono font-bold text-slate-600">${escapeFuHtml(h.code)}</span>
                &bull; ${escapeFuHtml(branchName)}
                &bull; ${escapeFuHtml(h.institution_type)}${h.hospital_class && h.hospital_class !== '-' ? ' (Kelas ' + escapeFuHtml(h.hospital_class) + ')' : ''}
                &bull; ${escapeFuHtml(h.city)}
              </p>
            </div>
          </div>

          <div class="flex items-center gap-2.5 shrink-0 w-full sm:w-auto">
            <div class="w-full sm:w-auto px-3.5 py-2 rounded-2xl bg-slate-50 border border-slate-200 flex items-center justify-between sm:justify-start gap-2.5">
              <div class="sm:text-right">
                <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 block">Rata-Rata SKP</span>
                <span class="text-sm font-black text-slate-900">${h.avg_skp} / 160 SKP</span>
              </div>
              <div class="w-9 h-9 rounded-full ${rateCircleCls} flex items-center justify-center text-[11px] font-black shadow-2xs">
                ${Math.round(rate)}%
              </div>
            </div>
          </div>
        </div>

        <!-- Bar Ringkasan 5 Metrik (Menyerupai Pill Progress Bar Gambar 2) -->
        <div class="grid grid-cols-2 sm:grid-cols-5 gap-2.5">
          <div class="p-3 rounded-2xl bg-[#16b3ac] text-white shadow-2xs">
            <span class="text-[10px] font-bold opacity-90 block">Total Dokter RS</span>
            <span class="text-base font-black">${h.total_doctors} Dokter</span>
          </div>
          <div class="p-3 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-900">
            <span class="text-[10px] font-bold text-emerald-700 block">Tuntas 160 SKP</span>
            <span class="text-base font-black">${h.complete_doctors} Dokter</span>
          </div>
          <div class="p-3 rounded-2xl bg-rose-50 border border-rose-200 text-rose-900">
            <span class="text-[10px] font-bold text-rose-700 block">Belum Tuntas</span>
            <span class="text-base font-black">${h.incomplete_doctors} Dokter</span>
          </div>
          <div class="p-3 rounded-2xl bg-amber-50 border border-amber-200 text-amber-900">
            <span class="text-[10px] font-bold text-amber-700 block">Berkas Menunggu</span>
            <span class="text-base font-black">${h.pending_docs_count} Berkas</span>
          </div>
          <a href="/doctors?province=${encodeURIComponent(provName)}" class="p-3 rounded-2xl bg-slate-50 hover:bg-teal-50 border border-slate-200 hover:border-teal-300 text-slate-700 hover:text-[#16b3ac] transition flex flex-col justify-center col-span-2 sm:col-span-1">
            <span class="text-[10px] font-bold block">Buka Workstation</span>
            <span class="text-xs font-extrabold inline-flex items-center gap-1 mt-0.5">Anggota POGI &rarr;</span>
          </a>
        </div>

        <!-- Daftar Dokter di RS Ini -->
        <div class="space-y-2.5">
          <div class="flex items-center justify-between gap-2">
            <h5 class="font-extrabold text-slate-800 text-xs sm:text-sm flex items-center gap-1.5 min-w-0 flex-1">
              <span class="material-symbols-outlined text-base text-[#16b3ac] shrink-0">stethoscope</span>
              <span class="truncate">Daftar Dokter di ${escapeFuHtml(h.name)}</span>
            </h5>
            <span class="text-[11px] font-bold text-slate-500 shrink-0 whitespace-nowrap">${h.doctors ? h.doctors.length : 0} Anggota</span>
          </div>
          <div class="space-y-2.5">
            ${doctorsHtml}
          </div>
        </div>
      `;

      if (openDrawerOnMobile && window.innerWidth < 1024) {
        openProvinceHospitalDetailDrawer();
      }
    }

    function openProvinceHospitalDetailDrawer() {
      const panel = document.getElementById('provModalDetailPanel');
      const backdrop = document.getElementById('provModalDetailBackdrop');
      if (!panel) return;
      if (backdrop) backdrop.classList.remove('hidden');

      panel.classList.remove('hidden', 'rounded-3xl');
      panel.classList.add(
        'fixed', 'inset-x-0', 'bottom-0',
        'max-h-[88dvh]', 'rounded-t-3xl', 'rounded-b-none',
        'shadow-2xl', 'bg-white'
      );
      panel.style.position = 'fixed';
      panel.style.left = '0';
      panel.style.right = '0';
      panel.style.bottom = '0';
      panel.style.maxHeight = '50dvh';
      panel.style.height = 'auto';
      panel.style.display = 'flex';
      panel.style.flexDirection = 'column';
      panel.style.overflow = 'hidden';
      panel.style.padding = '0';
      panel.style.background = '#ffffff';
      panel.style.borderRadius = '24px 24px 0 0';
      panel.style.zIndex = '10000';
      panel.style.transform = 'translateY(0)';
      panel.style.transition = 'transform 0.24s cubic-bezier(0.22, 1, 0.36, 1), max-height 0.2s ease';

      if (!panel.querySelector('#provModalDetailDrawerBody')) {
        const bodyWrap = document.createElement('div');
        bodyWrap.id = 'provModalDetailDrawerBody';
        bodyWrap.style.cssText = 'flex: 1 1 auto; min-height: 0; overflow-y: auto; padding: 16px;';
        bodyWrap.className = 'space-y-4';
        while (panel.firstChild) {
          bodyWrap.appendChild(panel.firstChild);
        }
        panel.appendChild(bodyWrap);
      }

      const bodyEl = panel.querySelector('#provModalDetailDrawerBody');
      if (bodyEl) bodyEl.scrollTop = 0;

      if (!panel.querySelector('#provModalDetailDrawerHandle')) {
        const handle = document.createElement('div');
        handle.id = 'provModalDetailDrawerHandle';
        handle.style.cssText = 'flex-shrink: 0; padding: 10px 16px; background: rgba(255,255,255,0.98); border-bottom: 1px solid #f1f5f9; display: flex; align-items: center; justify-content: space-between; z-index: 20; cursor: grab;';
        handle.className = 'lg:hidden';
        handle.innerHTML = `
          <div class="w-8"></div>
          <div class="w-10 h-1.5 rounded-full bg-slate-300"></div>
          <button type="button" onclick="closeProvinceHospitalDetailDrawer()" aria-label="Tutup detail rumah sakit"
            class="w-8 h-8 rounded-full bg-slate-100 hover:bg-slate-200 text-slate-600 flex items-center justify-center">
            <span class="material-symbols-outlined text-base">close</span>
          </button>
        `;
        panel.prepend(handle);
      }

      if (!panel.dataset.drawerSwipeBound) {
        panel.dataset.drawerSwipeBound = '1';
        let startY = 0;
        let currentY = 0;
        let dragging = false;

        panel.addEventListener('touchstart', (e) => {
          if (window.innerWidth >= 1024) return;
          const bodyEl = panel.querySelector('#provModalDetailDrawerBody');
          const scrollTop = bodyEl ? bodyEl.scrollTop : panel.scrollTop;
          if (scrollTop > 2 && !e.target.closest('#provModalDetailDrawerHandle')) return;
          startY = e.touches[0].clientY;
          currentY = startY;
          dragging = true;
          panel.style.transition = 'none';
        }, { passive: true });

        panel.addEventListener('touchmove', (e) => {
          if (!dragging) return;
          currentY = e.touches[0].clientY;
          const dy = currentY - startY;
          if (dy > 0) {
            panel.style.transform = `translateY(${dy}px)`;
          } else if (dy < -30) {
            panel.style.maxHeight = '100dvh';
            panel.style.borderRadius = '0';
          }
        }, { passive: true });

        panel.addEventListener('touchend', () => {
          if (!dragging) return;
          dragging = false;
          const dy = currentY - startY;
          panel.style.transition = 'transform 0.24s cubic-bezier(0.22, 1, 0.36, 1), max-height 0.2s ease';
          const remainingHeight = panel.offsetHeight - dy;
          if (dy > 0 && remainingHeight < window.innerHeight * 0.10) {
            closeProvinceHospitalDetailDrawer();
          } else if (dy > 60 && panel.style.maxHeight === '100dvh') {
            panel.style.maxHeight = '50dvh';
            panel.style.borderRadius = '24px 24px 0 0';
            panel.style.transform = 'translateY(0)';
          } else {
            panel.style.transform = 'translateY(0)';
          }
        });
      }
    }

    function closeProvinceHospitalDetailDrawer() {
      const panel = document.getElementById('provModalDetailPanel');
      const backdrop = document.getElementById('provModalDetailBackdrop');
      if (backdrop) backdrop.classList.add('hidden');
      if (!panel) return;
      panel.style.position = '';
      panel.style.left = '';
      panel.style.right = '';
      panel.style.bottom = '';
      panel.style.maxHeight = '';
      panel.style.height = '';
      panel.style.display = '';
      panel.style.flexDirection = '';
      panel.style.overflow = '';
      panel.style.padding = '';
      panel.style.background = '';
      panel.style.borderRadius = '';
      panel.style.zIndex = '';
      panel.style.transform = '';
      panel.style.transition = '';
      panel.classList.add('hidden', 'rounded-3xl');
      panel.classList.remove(
        'fixed', 'inset-x-0', 'bottom-0',
        'max-h-[88dvh]', 'rounded-t-3xl', 'rounded-b-none',
        'shadow-2xl', 'bg-white'
      );
    }

    document.addEventListener('keydown', (e) => {
      if (e.key === 'Escape') {
        const panel = document.getElementById('provModalDetailPanel');
        if (window.innerWidth < 1024 && panel && panel.classList.contains('fixed')) {
          closeProvinceHospitalDetailDrawer();
          return;
        }
        closeProvinceHospitalsModal();
      }
    });
  </script>
@endsection
