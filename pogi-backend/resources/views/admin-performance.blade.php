@extends('layouts.app')

@section('title', 'Performa Admin & SLA Tracker - POGI SKP Tracker')
@section('content')
  <!-- PAGE CONTENT BODY -->
  <div class="space-y-5 sm:space-y-6 w-full">
    <!-- Clean Page Header -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 sm:gap-4 pb-1">
      <div class="space-y-1 min-w-0">
        <h1 class="text-lg sm:text-2xl font-black text-slate-900 tracking-tight leading-snug">
          Performa Admin &amp; SLA Tracker
        </h1>
        <p class="hidden sm:block text-xs text-slate-500 max-w-3xl leading-relaxed">
          Pemantauan terpusat kecepatan SLA verifikasi berkas (&le; 24 jam), rasio akurasi persetujuan Kemenkes, produktivitas tim data, dan penyeimbang beban kerja (<em>workload balancing</em>).
        </p>
      </div>

      <!-- Quick Action Buttons (Desktop) -->
      <div class="hidden sm:flex sm:items-center gap-2 w-full sm:w-auto shrink-0">
        @rbac('btn.performance.rebalance')
        <button type="button" data-rbac="btn.performance.rebalance" onclick="openWorkloadRebalanceModal()" class="w-full sm:w-auto px-3 py-2 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-xs font-bold transition flex items-center justify-center gap-1.5 shadow-2xs rbac-operational cursor-pointer active:scale-95">
          <span class="material-symbols-outlined text-sm text-emerald-400">tune</span>
          <span class="truncate">Redistribusi Manual</span>
        </button>
        @endrbac
        <button type="button" onclick="exportKpiReport()" class="w-full sm:w-auto px-3 py-2 rounded-xl bg-[#16b3ac] hover:bg-[#129993] text-white text-xs font-bold transition flex items-center justify-center gap-1.5 shadow-xs cursor-pointer active:scale-95">
          <span class="material-symbols-outlined text-sm">download</span>
          <span class="truncate">Ekspor Rekap KPI</span>
        </button>
      </div>
    </div>

    <!-- 4 Executive Summary KPI Cards -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-2.5 sm:gap-4">
      <!-- Card 1: SLA Speed -->
      <div class="glass-kpi-sky bg-white rounded-2xl p-3.5 sm:p-5 border border-slate-200/90 shadow-xs relative overflow-hidden">
        <div class="flex items-center justify-between text-sky-800 mb-1.5 sm:mb-2 gap-1.5">
          <span class="text-[10px] sm:text-[11px] font-bold uppercase tracking-wider text-sky-900 truncate">Rata-Rata SLA</span>
          <span class="material-symbols-outlined text-sky-600 text-lg sm:text-xl shrink-0">timer</span>
        </div>
        @php $avgSlaVal = (float) ($summary['avgTeamSla'] ?? 11.5); @endphp
        <div class="flex items-baseline gap-1.5 flex-wrap">
          <span id="kpiTeamSla" class="text-xl sm:text-3xl font-black text-slate-900 font-mono">{{ $avgSlaVal }} Jam</span>
          <span class="hidden sm:inline text-xs text-slate-400 font-medium">/ 24 Jam</span>
        </div>
        <div class="mt-1.5 sm:mt-2 flex items-center gap-1.5 flex-wrap">
          @if($avgSlaVal <= 24)
            <span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold bg-emerald-50 text-[#16b3ac] border border-emerald-200 whitespace-nowrap">
              &check; Sesuai SLA
            </span>
          @else
            <span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold bg-rose-50 text-rose-700 border border-rose-200 whitespace-nowrap">
              Melebihi SLA 24j
            </span>
          @endif
          <span class="hidden sm:inline text-[11px] text-slate-400">Target &lt; 24 Jam</span>
        </div>
      </div>

      <!-- Card 2: Approval Rate -->
      @php
        $avgApprovalVal = (float) ($summary['avgTeamApproval'] ?? 0);
        $approvalBadgeText = $avgApprovalVal >= 90 ? 'Sangat Teliti' : ($avgApprovalVal >= 75 ? 'Cukup Baik' : 'Perlu Review');
        $approvalBadgeCls = $avgApprovalVal >= 90
          ? 'bg-emerald-50 text-[#16b3ac] border-emerald-200'
          : ($avgApprovalVal >= 75 ? 'bg-amber-50 text-amber-800 border-amber-200' : 'bg-rose-50 text-rose-700 border-rose-200');
      @endphp
      <div class="glass-kpi-emerald bg-white rounded-2xl p-3.5 sm:p-5 border border-slate-200/90 shadow-xs relative overflow-hidden">
        <div class="flex items-center justify-between text-emerald-800 mb-1.5 sm:mb-2 gap-1.5">
          <span class="text-[10px] sm:text-[11px] font-bold uppercase tracking-wider text-emerald-900 truncate">Akurasi Lolos</span>
          <span class="material-symbols-outlined text-emerald-600 text-lg sm:text-xl shrink-0">verified</span>
        </div>
        <div class="flex items-baseline gap-1.5 flex-wrap">
          <span id="kpiTeamApproval" class="text-xl sm:text-3xl font-black text-[#16b3ac] font-mono">{{ $avgApprovalVal }}%</span>
          <span class="hidden sm:inline text-xs text-slate-400 font-medium">Persetujuan</span>
        </div>
        <div class="mt-1.5 sm:mt-2 flex items-center gap-1.5 flex-wrap">
          <span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold border {{ $approvalBadgeCls }}">
            {{ $approvalBadgeText }}
          </span>
          <span class="hidden sm:inline text-[11px] text-slate-400">Target: Tingkat penolakan &lt; 2%</span>
        </div>
      </div>

      <!-- Card 3: Total Throughput Docs -->
      <div class="glass-kpi-indigo bg-white rounded-2xl p-3.5 sm:p-5 border border-slate-200/90 shadow-xs relative overflow-hidden">
        <div class="flex items-center justify-between text-indigo-800 mb-1.5 sm:mb-2 gap-1.5">
          <span class="text-[10px] sm:text-[11px] font-bold uppercase tracking-wider text-indigo-900 truncate">Berkas Verif</span>
          <span class="material-symbols-outlined text-indigo-600 text-lg sm:text-xl shrink-0">task_alt</span>
        </div>
        <div class="flex items-baseline gap-1.5 flex-wrap">
          <span id="kpiTeamProcessed" class="text-xl sm:text-3xl font-black text-slate-900 font-mono">{{ number_format($summary['totalProcessedDocs'] ?? 0, 0, ',', '.') }}</span>
          <span class="hidden sm:inline text-xs text-slate-400 font-medium">Dokumen</span>
        </div>
        <div class="mt-1.5 sm:mt-2 flex items-center gap-1.5 flex-wrap">
          <span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold bg-indigo-50 text-indigo-700 border border-indigo-200">
            Diproses Tim
          </span>
          <span class="hidden sm:inline text-[11px] text-slate-400">Periode Aktif</span>
        </div>
      </div>

      <!-- Card 4: Member Compliance -->
      <div class="glass-kpi-amber bg-white rounded-2xl p-3.5 sm:p-5 border border-slate-200/90 shadow-xs relative overflow-hidden">
        <div class="flex items-center justify-between text-amber-800 mb-1.5 sm:mb-2 gap-1.5">
          <span class="text-[10px] sm:text-[11px] font-bold uppercase tracking-wider text-amber-900 truncate">Tuntas SKP</span>
          <span class="material-symbols-outlined text-amber-600 text-lg sm:text-xl shrink-0">medical_services</span>
        </div>
        <div class="flex items-baseline gap-1.5 flex-wrap">
          <span id="kpiTeamComplete" class="text-xl sm:text-3xl font-black text-slate-900 font-mono">{{ $summary['totalCompleteDocs'] ?? 0 }}/{{ $summary['totalAssignedDocs'] ?? 200 }}</span>
          <span id="kpiTeamRate" class="text-[11px] sm:text-xs text-slate-500 font-bold font-mono">({{ $summary['teamComplianceRate'] ?? 0 }}%)</span>
        </div>
        <div class="mt-1.5 sm:mt-2 flex items-center gap-1.5 flex-wrap">
          <span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold bg-amber-50 text-amber-800 border border-amber-200">
            KMK 160 SKP
          </span>
          <span class="hidden sm:inline text-[11px] text-slate-400">Standar 3 Ranah</span>
        </div>
      </div>
    </div>

    <!-- Section 2: Visual Comparison Panels (SLA Benchmarking & Workload Balance) -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-5 sm:gap-6 items-stretch">
      <!-- SLA Benchmarking Bar Chart Panel (2 Cols) -->
      <div class="lg:col-span-2 bg-white rounded-2xl p-4 sm:p-6 border border-slate-200/90 shadow-xs flex flex-col justify-between gap-4 h-full">
        <div class="space-y-4">
          <div class="flex flex-wrap items-start justify-between gap-2">
            <div>
              <h2 class="font-extrabold text-sm sm:text-base text-slate-900">Perbandingan Kecepatan SLA Pemrosesan per Admin</h2>
              <p class="text-xs text-slate-500 mt-0.5">Batas waktu maksimal SLA adalah 24 jam. Semakin rendah bar, semakin cepat admin merespons berkas.</p>
            </div>
            <span class="px-2.5 py-1 rounded-full text-[11px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200 whitespace-nowrap">
              Target &lt; 24 Jam
            </span>
          </div>

          <!-- Dynamic SLA Horizontal Bar List -->
          <div id="slaBarContainer" class="space-y-2.5">
            <!-- Rendered via JS -->
          </div>
        </div>

        <!-- SLA Team Summary Footer -->
        <div id="slaSummaryFooter" class="grid grid-cols-1 sm:grid-cols-3 gap-2.5 pt-3 border-t border-slate-100">
          <!-- Rendered via JS -->
        </div>
      </div>

      <!-- Workload Balance & Capacity Health (1 Col) -->
      <div class="bg-white rounded-2xl p-4 sm:p-6 border border-slate-200/90 shadow-xs space-y-4 flex flex-col justify-between h-full">
        <div>
          <div class="flex items-center justify-between mb-1">
            <h2 class="font-extrabold text-sm sm:text-base text-slate-900">Kapasitas &amp; Beban Kerja</h2>
            <span class="material-symbols-outlined text-amber-600 text-lg" aria-hidden="true">pie_chart</span>
          </div>
          <p class="text-xs text-slate-500">Distribusi {{ $summary['totalAssignedDocs'] ?? 0 }} dokter binaan ke dalam tim admin operasional.</p>

          <div class="mt-4 p-3 sm:p-3.5 rounded-xl bg-slate-50 border border-slate-100 space-y-1.5">
            <div class="flex flex-wrap items-center justify-between gap-1 text-xs">
              <span class="font-bold text-slate-700 whitespace-nowrap">Rekomendasi Kapasitas:</span>
              <span class="font-black text-[#16b3ac] font-mono whitespace-nowrap">35 - 40 Dokter / Admin</span>
            </div>
            <div class="text-[11px] text-slate-500 leading-relaxed">
              Beban di atas 42 dokter berisiko menurunkan kecepatan verifikasi menjelang akhir bulan (<em>cutoff</em> bulanan).
            </div>
          </div>

          <!-- Mini Capacity Roster -->
          <div id="workloadMiniList" class="mt-4 space-y-2.5">
            <!-- Rendered via JS -->
          </div>
        </div>

        @rbac('btn.performance.rebalance')
        <button type="button" data-rbac="btn.performance.rebalance" onclick="openAutoBalanceModal()" class="w-full mt-4 py-2.5 px-3 rounded-xl bg-emerald-50 hover:bg-emerald-100 text-[#16b3ac] text-xs font-bold transition flex items-center justify-center gap-1.5 border border-emerald-200 rbac-operational cursor-pointer shadow-2xs">
          <span class="material-symbols-outlined text-sm">auto_fix_high</span>
          <span class="truncate">Auto-Balance &amp; Rekomendasi Kuota</span>
        </button>
        @endrbac
      </div>
    </div>

    <!-- Section 3: Leaderboard & Performance Evaluation Table -->
    <div class="bg-white rounded-2xl border border-slate-200/90 shadow-xs overflow-hidden space-y-4 p-4 sm:p-6">
      <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div>
          <h2 class="font-extrabold text-sm sm:text-base text-slate-900">Leaderboard Evaluasi Kinerja Personil Admin</h2>
          <p class="text-xs text-slate-500 mt-0.5">Penilaian tertimbang berdasarkan Kecepatan SLA (35%), Akurasi Kemenkes (30%), Volume Berkas (20%), dan Kepatuhan Dokter (15%).</p>
        </div>

        <!-- Table Filters -->
        <div class="flex flex-col sm:flex-row sm:items-center gap-2.5 w-full sm:w-auto">
          <div class="flex items-center gap-1.5 w-full sm:w-auto">
            <input type="text" id="adminSearchInput" onkeyup="filterAdminTable()" placeholder="Cari admin..." class="flex-1 min-w-0 sm:w-48 px-3.5 py-2 bg-slate-50 border border-slate-200/90 rounded-xl text-xs font-semibold focus:outline-none focus:border-[#16b3ac] focus:ring-2 focus:ring-[#16b3ac]/15 shadow-2xs transition">
            <div class="sm:hidden flex items-center gap-0.5 shrink-0">
              <button type="button" onclick="openMobileFilterDrawer('adminPerfFilterDrawer')" aria-label="Buka Filter Kinerja" title="Filter"
                class="pogi-ghost-btn w-9 h-[36px] rounded-xl text-slate-700 inline-flex items-center justify-center shrink-0 cursor-pointer">
                <span class="material-symbols-outlined text-[19px] text-[#16b3ac]" aria-hidden="true">tune</span>
              </button>
              <button type="button" onclick="document.getElementById('adminPerfMobileActionsDrawer')?.classList.remove('hidden')" aria-label="Opsi Kinerja Pengelola" title="Opsi Lainnya"
                class="pogi-ghost-btn w-9 h-[36px] rounded-xl text-slate-700 inline-flex items-center justify-center shrink-0 cursor-pointer">
                <span class="material-symbols-outlined text-[19px]" aria-hidden="true">more_vert</span>
              </button>
            </div>
          </div>
          <div id="adminPerfFilterDrawer" data-mobile-filter-drawer="Filter Tier Kinerja" class="hidden sm:contents">
            <div class="col-span-2 w-full sm:w-52">
              <select id="adminTierFilter" onchange="filterAdminTable()" aria-label="Filter Tier Kinerja Admin" class="w-full">
                <option value="ALL">Semua Tier Kinerja</option>
                <option value="Top Performer">Kinerja Unggul 🌟</option>
                <option value="Good Performer">Kinerja Baik ✅</option>
                <option value="Needs Attention">Perlu Pendampingan ⚠️</option>
              </select>
            </div>
          </div>
        </div>
      </div>

      <!-- Mobile Card View (md:hidden) -->
      <div id="adminLeaderboardMobileList" class="md:hidden space-y-3">
        <!-- Rendered dynamically via JS -->
      </div>

      <!-- Desktop Table View (hidden md:block) -->
      <div class="hidden md:block overflow-x-auto">
        <table class="w-full text-left text-xs">
          <thead class="bg-slate-50 border-y border-slate-200 text-slate-500 font-bold uppercase text-[10px]">
            <tr>
              <th class="py-3 px-2 text-center whitespace-nowrap" scope="col">#</th>
              <th class="py-3 px-2.5" scope="col">Personil Admin</th>
              <th class="py-3 px-2 text-center whitespace-nowrap" scope="col">Binaan</th>
              <th class="py-3 px-2 text-center whitespace-nowrap" scope="col">Berkas</th>
              <th class="py-3 px-2 text-center whitespace-nowrap" scope="col">SLA</th>
              <th class="py-3 px-2 text-center whitespace-nowrap" scope="col">Akurasi</th>
              <th class="py-3 px-2 text-center whitespace-nowrap" scope="col">Tuntas</th>
              <th class="py-3 px-2 text-center whitespace-nowrap" scope="col">Skor</th>
              <th class="py-3 px-2 text-center whitespace-nowrap" scope="col">Aksi</th>
            </tr>
          </thead>
          <tbody id="adminLeaderboardBody" class="divide-y divide-slate-100 font-medium">
            <!-- Rendered dynamically via JS -->
          </tbody>
        </table>
      </div>
    </div>
  </div>
@endsection

@section('modals')
  <!-- MODAL 1: Detail Kinerja & Log Aktivitas Admin (Drill-Down Modal) -->
  <x-drawer-bottom
    id="adminDetailModal"
    heading-tag="h3"
    avatar-id="modalAdminAvatar"
    avatar-text="SR"
    title-id="modalAdminName"
    subtitle-id="modalAdminRole"
    title="Administrator POGI"
    subtitle="Lead Admin POGI Tim Data Pusat"
    close-action="closeAdminDetailModal()"
    close-aria-label="Tutup"
  >
        <!-- 3 Highlights Cards in Modal -->
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5 sm:gap-3">
          <div class="p-3 sm:p-4 rounded-2xl bg-white border border-slate-200/80 text-center shadow-2xs">
            <div class="text-[10px] text-slate-400 font-bold uppercase tracking-wider">Dokter Asuhan</div>
            <div id="modalAdminDocCount" class="text-xl font-black text-slate-900 mt-1 font-mono">38 Dokter</div>
          </div>
          <div class="p-3 sm:p-4 rounded-2xl bg-emerald-50/70 border border-emerald-100/90 text-center shadow-2xs">
            <div class="text-[10px] text-emerald-700 font-bold uppercase tracking-wider">Rata-Rata SLA</div>
            <div id="modalAdminSla" class="text-xl font-black text-[#16b3ac] mt-1 font-mono">9.4 Jam</div>
          </div>
          <div class="p-3 sm:p-4 rounded-2xl bg-sky-50/70 border border-sky-100/90 text-center shadow-2xs">
            <div class="text-[10px] text-sky-700 font-bold uppercase tracking-wider">Skor KPI</div>
            <div id="modalAdminScore" class="text-xl font-black text-sky-800 mt-1 font-mono">84 / 100</div>
          </div>
        </div>

        <!-- Section: Daftar Dokter Binaan -->
        <div class="space-y-2">
          <h4 class="font-extrabold text-slate-800 text-xs flex items-center justify-between">
            <span class="flex items-center gap-1.5"><span class="w-1.5 h-1.5 rounded-full bg-[#16b3ac]"></span>Daftar Dokter Binaan Terpantau</span>
            <span id="modalDoctorBadgeCount" class="text-[10px] bg-slate-100 text-slate-600 px-2.5 py-0.5 rounded-full font-bold shadow-2xs">38 Dokter</span>
          </h4>
          <div class="border border-slate-200/80 rounded-2xl bg-white shadow-2xs divide-y divide-slate-100">
            <div id="modalDoctorListContainer" class="p-2 space-y-1">
              <!-- Rendered via JS -->
            </div>
          </div>
        </div>

        <!-- Section: Riwayat Aksi Log Aktivitas -->
        <div class="space-y-2">
          <h4 class="font-extrabold text-slate-800 text-xs flex items-center justify-between">
            <span class="flex items-center gap-1.5"><span class="w-1.5 h-1.5 rounded-full bg-[#16b3ac]"></span>Riwayat Aktivitas Admin POGI</span>
            <span id="modalActivityBadgeCount" class="text-[10px] bg-slate-100 text-slate-600 px-2.5 py-0.5 rounded-full font-bold shadow-2xs">0 Aktivitas</span>
          </h4>
          <div id="modalActivityLogContainer" class="space-y-2 border border-slate-200/80 rounded-2xl p-3.5 bg-white shadow-2xs">
            <!-- Rendered via JS -->
          </div>
        </div>
    <x-slot:footer>
      <button type="button" onclick="closeAdminDetailModal()" class="px-4 py-2 rounded-xl bg-[#16b3ac] hover:bg-[#129993] text-white text-xs font-extrabold transition cursor-pointer">Tutup</button>
    </x-slot:footer>
  </x-drawer-bottom>

  <!-- MODAL 2: Redistribusi Beban Dokter (Workload Rebalancer) -->
  <x-drawer-bottom
    id="workloadRebalanceModal"
    heading-tag="h3"
    title="Redistribusi Beban Kerja"
    subtitle="Penyeimbangan kuota dokter binaan admin"
    icon="balance"
    max-width="max-w-lg"
    close-action="closeWorkloadRebalanceModal()"
    close-aria-label="Tutup"
  >
        <div class="p-3.5 sm:p-4 rounded-2xl bg-emerald-50/60 border border-emerald-100 text-xs text-emerald-900 leading-relaxed shadow-2xs">
          <strong class="text-emerald-700">Manajemen Kapasitas:</strong> Pindahkan penugasan dokter dari admin yang memiliki beban tinggi ke admin yang berkapasitas longgar agar SLA &lt; 24 jam tetap terjaga.
        </div>

        <div>
          <label for="rebalanceDoctorSelect" class="block font-bold text-slate-700 mb-1.5">Pilih Dokter yang Akan Dialihkan</label>
          <select id="rebalanceDoctorSelect" class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200/90 rounded-xl text-xs font-semibold text-slate-800 shadow-2xs transition hover:border-slate-300 focus:outline-none focus:border-[#16b3ac] focus:ring-3 focus:ring-[#16b3ac]/15">
            <!-- Rendered via JS -->
          </select>
        </div>

        <div>
          <label for="rebalanceTargetAdminSelect" class="block font-bold text-slate-700 mb-1.5">Admin Penerima Tugas Baru</label>
          <select id="rebalanceTargetAdminSelect" class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200/90 rounded-xl text-xs font-semibold text-slate-800 shadow-2xs transition hover:border-slate-300 focus:outline-none focus:border-[#16b3ac] focus:ring-3 focus:ring-[#16b3ac]/15">
            <!-- Rendered via JS -->
          </select>
        </div>
    <x-slot:footer>
      <button type="button" onclick="closeWorkloadRebalanceModal()" class="px-3.5 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold transition cursor-pointer">Batal</button>
      <button type="button" onclick="submitRebalance()" class="px-4 py-2 rounded-xl bg-[#16b3ac] hover:bg-[#129993] text-white text-xs font-extrabold flex items-center gap-1.5 shadow-xs transition cursor-pointer">
        <span class="material-symbols-outlined text-sm">check</span>
        <span>Simpan &amp; Alihkan Dokter</span>
      </button>
    </x-slot:footer>
  </x-drawer-bottom>

  <!-- MODAL 3: Alihkan Dokter Asuhan Spesifik Admin (Targeted Transfer Modal) -->
  <x-drawer-bottom
    id="adminDoctorTransferModal"
    heading-tag="h3"
    subtitle="Pindahkan tanggung jawab verifikasi dokter binaan ke personil admin lain"
    icon="swap_horiz"
    max-width="max-w-xl"
    close-action="closeAdminDoctorTransferModal()"
    close-aria-label="Tutup"
  >
    <x-slot:headerTitle>Alihkan Dokter Asuhan: <span id="transferOriginAdminName">-</span></x-slot:headerTitle>
        <!-- Ringkasan Admin Asal -->
        <div class="p-3.5 rounded-2xl bg-slate-50 border border-slate-200/80 flex flex-col sm:flex-row sm:items-center justify-between gap-2 text-xs">
          <div>
            <span class="text-[10px] text-slate-400 font-bold uppercase tracking-wider block">Admin Asal</span>
            <span id="transferOriginAdminFull" class="font-bold text-slate-900 text-sm">-</span>
          </div>
          <div class="text-left sm:text-right">
            <span class="text-[10px] text-slate-400 font-bold uppercase tracking-wider block">Beban Dokter Saat Ini</span>
            <span id="transferOriginDocCount" class="font-black text-[#16b3ac] font-mono text-sm">0 Dokter</span>
          </div>
        </div>

        <!-- Target Admin Dropdown -->
        <div>
          <label for="transferTargetAdminSelect" class="block font-bold text-slate-700 mb-1.5 flex items-center justify-between flex-wrap gap-1">
            <span>Pilih Admin Penerima Tugas Baru <span class="text-rose-500 font-bold">*</span></span>
            <span class="text-[10px] text-slate-400 font-normal">Kapasitas aman: &le; 40 dokter</span>
          </label>
          <select id="transferTargetAdminSelect" onchange="updateTransferDocCount()" class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200/90 rounded-xl text-xs font-semibold text-slate-800 shadow-2xs focus:bg-white focus:outline-none focus:border-[#16b3ac] focus:ring-3 focus:ring-[#16b3ac]/15">
            <!-- Populated via JS -->
          </select>
        </div>

        <!-- Daftar Dokter Asuhan (Checklist) -->
        <div class="space-y-2">
          <div class="flex items-center justify-between">
            <span class="font-bold text-slate-700 text-xs flex items-center gap-1.5">
              <span class="w-1.5 h-1.5 rounded-full bg-[#16b3ac]"></span>
              <span>Pilih Dokter yang Akan Dipindahkan:</span>
            </span>
            <label class="inline-flex items-center gap-1.5 font-bold text-xs text-[#16b3ac] hover:text-[#129993] cursor-pointer">
              <input type="checkbox" id="transferSelectAllDocs" onchange="toggleTransferSelectAll(this)" class="w-3.5 h-3.5 rounded text-[#16b3ac] border-slate-300 focus:ring-[#16b3ac]" />
              <span>Pilih Semua</span>
            </label>
          </div>
          <div id="transferDocChecklistContainer" class="border border-slate-200/80 rounded-2xl bg-white shadow-2xs divide-y divide-slate-100 p-1">
            <!-- Populated via JS -->
          </div>
        </div>

        <div class="p-3 rounded-xl bg-emerald-50 border border-emerald-100 text-[11px] text-emerald-900 leading-relaxed">
          <strong>Pencatatan Otomatis:</strong> Seluruh mutasi dokter binaan akan langsung tersinkronisasi ke basis data dan dicatat pada Jejak Audit Sistem.
        </div>
    <x-slot:footer>
      <button type="button" onclick="closeAdminDoctorTransferModal()" class="px-3.5 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold transition cursor-pointer">Batal</button>
      <button type="button" id="btnSubmitDoctorTransfer" onclick="submitDoctorTransfer()" disabled class="px-3.5 py-2 rounded-xl bg-[#16b3ac] hover:bg-[#129993] text-white text-xs font-extrabold flex items-center justify-center gap-1.5 shadow-xs transition cursor-pointer whitespace-nowrap disabled:opacity-50 disabled:cursor-not-allowed">
        <span class="material-symbols-outlined text-sm shrink-0">swap_horiz</span>
        <span id="btnSubmitTransferText">Alihkan (0) Dokter</span>
      </button>
    </x-slot:footer>
  </x-drawer-bottom>

  <!-- MODAL 4: Auto-Balance & Rekomendasi Kuota Cerdas -->
  <x-drawer-bottom
    id="autoBalanceModal"
    heading-tag="h3"
    title="Rekomendasi Auto-Balance Beban Kerja"
    subtitle="Algoritma pemerataan kuota dokter asuhan tim admin berbasis SLA & kapasitas"
    icon="auto_fix_high"
    close-action="closeAutoBalanceModal()"
    close-aria-label="Tutup"
  >
        <!-- Highlight Status Beban Tim -->
        <div class="neu-inset rounded-2xl grid grid-cols-3 divide-x divide-slate-300/40 text-center py-3">
          <div class="px-1.5">
            <div class="text-[10px] text-slate-500 font-bold">Total Dokter</div>
            <div id="autoBalanceTotalDocs" class="text-sm sm:text-base font-black text-slate-900 mt-0.5 font-mono">0</div>
          </div>
          <div class="px-1.5">
            <div class="text-[10px] text-slate-500 font-bold">Admin Aktif</div>
            <div id="autoBalanceAdminCount" class="text-sm sm:text-base font-black text-slate-900 mt-0.5 font-mono">0</div>
          </div>
          <div class="px-1.5">
            <div class="text-[10px] text-slate-500 font-bold">Kuota Ideal</div>
            <div class="text-sm sm:text-base font-black text-[#0f766e] mt-0.5 font-mono">35–40</div>
          </div>
        </div>

        <!-- Analysis Result Card -->
        <div id="autoBalanceAnalysisCard" class="rounded-2xl transition">
          <!-- Populated dynamically via JS: status seimbang vs overload -->
        </div>

        <!-- Proposed Rebalancing Actions List -->
        <div class="space-y-2.5">
          <div class="flex items-center justify-between gap-2 pb-1.5 border-b border-slate-200/60">
            <h4 class="font-extrabold text-slate-800 text-xs flex items-center gap-1.5">
              <span class="material-symbols-outlined text-base text-[#16b3ac]" aria-hidden="true">alt_route</span>
              Rencana Penyeimbangan
            </h4>
            <span id="autoBalancePlanCount" class="text-[10.5px] text-[#0f766e] font-bold whitespace-nowrap">0 Aksi</span>
          </div>
          <div id="autoBalancePlanContainer" class="space-y-3">
            <!-- Populated dynamically via JS -->
          </div>
        </div>
    <x-slot:footer>
      <button type="button" onclick="closeAutoBalanceModal()" class="px-3.5 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold transition cursor-pointer">Tutup</button>
      <button type="button" id="btnExecuteAutoBalance" onclick="executeAutoBalance()" disabled class="px-3.5 py-2 rounded-xl bg-[#16b3ac] hover:bg-[#129993] text-white text-xs font-extrabold flex items-center justify-center gap-1.5 shadow-xs transition cursor-pointer whitespace-nowrap disabled:opacity-50 disabled:cursor-not-allowed">
        <span class="material-symbols-outlined text-sm shrink-0">auto_fix_high</span>
        <span id="btnExecuteAutoBalanceText">Terapkan Balance</span>
      </button>
    </x-slot:footer>
  </x-drawer-bottom>

  <x-drawer-bottom
    id="adminPerfMobileActionsDrawer"
    heading-tag="h3"
    title="Opsi Kinerja Pengelola"
    subtitle="Redistribusi beban kerja & ekspor rekap KPI"
    icon="more_vert"
    max-width="max-w-md"
    close-action="document.getElementById('adminPerfMobileActionsDrawer')?.classList.add('hidden')"
    close-aria-label="Tutup Opsi"
    body-class="p-4 space-y-2.5"
  >
    @rbac('btn.performance.rebalance')
    <button type="button" data-rbac="btn.performance.rebalance" onclick="document.getElementById('adminPerfMobileActionsDrawer')?.classList.add('hidden'); openWorkloadRebalanceModal()"
      class="w-full p-3.5 rounded-2xl bg-white border border-slate-200/90 hover:border-[#16b3ac] hover:bg-emerald-50/40 transition flex items-center gap-3.5 text-left cursor-pointer active:scale-[0.99]">
      <div class="w-10 h-10 rounded-xl bg-slate-900 text-emerald-400 flex items-center justify-center shrink-0">
        <span class="material-symbols-outlined text-xl" aria-hidden="true">tune</span>
      </div>
      <div class="min-w-0 flex-1">
        <div class="text-sm font-extrabold text-slate-900">Redistribusi Manual</div>
        <div class="text-[11px] text-slate-500 mt-0.5">Atur ulang penugasan dokter antar admin PIC</div>
      </div>
      <span class="material-symbols-outlined text-slate-400 text-lg shrink-0" aria-hidden="true">chevron_right</span>
    </button>
    @endrbac
    <button type="button" onclick="document.getElementById('adminPerfMobileActionsDrawer')?.classList.add('hidden'); exportKpiReport()"
      class="w-full p-3.5 rounded-2xl bg-white border border-slate-200/90 hover:border-[#16b3ac] hover:bg-emerald-50/40 transition flex items-center gap-3.5 text-left cursor-pointer active:scale-[0.99]">
      <div class="w-10 h-10 rounded-xl bg-teal-50 border border-teal-200/70 text-[#0f766e] flex items-center justify-center shrink-0">
        <span class="material-symbols-outlined text-xl" aria-hidden="true">download</span>
      </div>
      <div class="min-w-0 flex-1">
        <div class="text-sm font-extrabold text-slate-900">Ekspor Rekap KPI</div>
        <div class="text-[11px] text-slate-500 mt-0.5">Unduh laporan SLA &amp; evaluasi kinerja tim</div>
      </div>
      <span class="material-symbols-outlined text-slate-400 text-lg shrink-0" aria-hidden="true">chevron_right</span>
    </button>
  </x-drawer-bottom>
@endsection

@section('scripts')
  <!-- Shared Scripts -->
  <script src="{{ \App\Support\AssetUrl::versioned('js/pdf_exporter.js') }}"></script>
  <script>
    const IS_SUPER_ADMIN = @json(Auth::user()?->role === 'SUPER_ADMIN');
    const LIVE_SERVER_ADMINS = @json($admins ?? []);
    const LIVE_SERVER_SUMMARY = @json($summary ?? null);
    const LIVE_SERVER_DOCTORS = @json($doctors ?? []);
    const LIVE_SERVER_ACTIVITIES = @json($activities ?? []);
  window.__POGI_ADMIN_PERF_CONFIG__ = { csrfToken: @json(csrf_token()) };
</script>
<script src="{{ \App\Support\AssetUrl::versioned('js/pages/admin-performance.min.js') }}"></script>

@endsection
