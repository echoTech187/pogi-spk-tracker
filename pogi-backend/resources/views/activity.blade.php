@extends('layouts.app')

@section('title', 'POGI SKP Tracker - Log Aktivitas & Jejak Audit')
@section('content')
  <!-- Content Body -->
  <div class="space-y-6 page-fade-in pb-8">

    <!-- Clean Page Header (Modern Enterprise Standard) -->
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-3 sm:gap-4 pb-1">
      <div class="space-y-1 min-w-0">
        <h1 class="text-lg sm:text-2xl font-black text-slate-900 tracking-tight leading-snug">
          Log Aktivitas &amp; Jejak Audit
        </h1>
        <p class="hidden sm:block text-xs text-slate-500 max-w-3xl leading-relaxed">
          Rekaman jejak audit waktu nyata (real-time) setiap aktivitas input, pembaruan status, verifikasi kredit SKP, dan sinkronisasi SATUSEHAT terenkripsi.
        </p>
      </div>

      <!-- Action Toolbar Header (Desktop) -->
      <div class="hidden sm:flex sm:items-center gap-2 shrink-0 w-full sm:w-auto">
        <button type="button" onclick="triggerRefreshActivityLog()" class="pogi-ghost-btn h-10 sm:h-9 px-3 sm:px-3.5 rounded-xl text-slate-700 hover:text-[#0f766e] text-xs font-bold transition inline-flex items-center justify-center gap-1.5 cursor-pointer active:scale-95 whitespace-nowrap" title="Muat ulang jejak audit terbaru dari basis data">
          <span class="material-symbols-outlined text-base text-[#16b3ac]" id="refreshIcon">refresh</span>
          <span>Segarkan Log</span>
        </button>
        @rbac('btn.activity.export')
        <button type="button" data-rbac="btn.activity.export" onclick="triggerExportAuditPdf()" class="h-10 sm:h-9 px-3 sm:px-3.5 rounded-xl bg-[#16b3ac] hover:bg-[#129993] text-white text-xs font-bold transition inline-flex items-center justify-center gap-1.5 shadow-xs cursor-pointer active:scale-95 whitespace-nowrap" title="Cetak dan ekspor dokumen resmi PDF Audit Trail">
          <span class="material-symbols-outlined text-base">picture_as_pdf</span>
          <span>Ekspor <span class="hidden sm:inline">Audit </span>(PDF)</span>
        </button>
        @endrbac
      </div>
    </div>

    <!-- 4 Modern Metric Cards -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-2.5 sm:gap-4">
      <!-- Pengguna Aktif -->
      <div class="glass-kpi-emerald p-3.5 sm:p-5 rounded-2xl bg-white border border-slate-200/90 shadow-2xs hover:shadow-xs transition flex flex-col justify-between group">
        <div class="flex items-center justify-between gap-2 sm:gap-3">
          <span class="text-[10px] sm:text-[11px] font-bold text-emerald-900 uppercase tracking-wider leading-tight">Pengguna Aktif</span>
          <div class="w-7 h-7 sm:w-9 sm:h-9 rounded-xl bg-white/75 text-emerald-700 border border-emerald-200/80 flex items-center justify-center shrink-0 shadow-2xs group-hover:scale-105 transition-transform">
            <span class="material-symbols-outlined text-base sm:text-[18px]">group</span>
          </div>
        </div>
        <div class="mt-2 sm:mt-3">
          <div id="metric-unique-users" class="text-xl sm:text-3xl font-black text-slate-900 tracking-tight">{{ $metrics['unique_users'] ?? 0 }}</div>
          <div class="mt-1.5">
            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-emerald-50 border border-emerald-200/70 text-emerald-700 text-[10px] font-bold">
              <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
              <span>Admin Terdaftar</span>
            </span>
          </div>
        </div>
      </div>

      <!-- Total Catatan Audit -->
      <div class="glass-kpi-teal p-3.5 sm:p-5 rounded-2xl bg-white border border-slate-200/90 shadow-2xs hover:shadow-xs transition flex flex-col justify-between group">
        <div class="flex items-center justify-between gap-2 sm:gap-3">
          <span class="text-[10px] sm:text-[11px] font-bold text-teal-900 uppercase tracking-wider leading-tight">Total Audit</span>
          <div class="w-7 h-7 sm:w-9 sm:h-9 rounded-xl bg-white/75 text-[#0f766e] border border-teal-200/80 flex items-center justify-center shrink-0 shadow-2xs group-hover:scale-105 transition-transform">
            <span class="material-symbols-outlined text-base sm:text-[18px]">receipt_long</span>
          </div>
        </div>
        <div class="mt-2 sm:mt-3">
          <div id="metric-total-logs" class="text-xl sm:text-3xl font-black text-slate-900 tracking-tight">{{ $metrics['total_logs'] ?? 0 }}</div>
          <div class="mt-1.5">
            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-slate-50 border border-slate-200 text-slate-600 text-[10px] font-bold">
              <span class="w-1.5 h-1.5 rounded-full bg-slate-400"></span>
              <span>Jejak Permanen</span>
            </span>
          </div>
        </div>
      </div>

      <!-- Aktivitas Hari Ini -->
      <div class="glass-kpi-sky p-3.5 sm:p-5 rounded-2xl bg-white border border-slate-200/90 shadow-2xs hover:shadow-xs transition flex flex-col justify-between group">
        <div class="flex items-center justify-between gap-2 sm:gap-3">
          <span class="text-[10px] sm:text-[11px] font-bold text-sky-900 uppercase tracking-wider leading-tight">Hari Ini</span>
          <div class="w-7 h-7 sm:w-9 sm:h-9 rounded-xl bg-white/75 text-sky-700 border border-sky-200/80 flex items-center justify-center shrink-0 shadow-2xs group-hover:scale-105 transition-transform">
            <span class="material-symbols-outlined text-base sm:text-[18px]">bolt</span>
          </div>
        </div>
        <div class="mt-2 sm:mt-3">
          <div id="metric-today-actions" class="text-xl sm:text-3xl font-black text-sky-700 tracking-tight">{{ $metrics['today_actions'] ?? 0 }}</div>
          <div class="mt-1.5">
            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-sky-50 border border-sky-200/70 text-sky-700 text-[10px] font-bold">
              <span class="w-1.5 h-1.5 rounded-full bg-sky-500"></span>
              <span>Real-Time Sync</span>
            </span>
          </div>
        </div>
      </div>

      <!-- Aksi Kredensial & PIC -->
      <div class="glass-kpi-indigo p-3.5 sm:p-5 rounded-2xl bg-white border border-slate-200/90 shadow-2xs hover:shadow-xs transition flex flex-col justify-between group">
        <div class="flex items-center justify-between gap-2 sm:gap-3">
          <span class="text-[10px] sm:text-[11px] font-bold text-indigo-900 uppercase tracking-wider leading-tight">Aksi PIC</span>
          <div class="w-7 h-7 sm:w-9 sm:h-9 rounded-xl bg-white/75 text-indigo-700 border border-indigo-200/80 flex items-center justify-center shrink-0 shadow-2xs group-hover:scale-105 transition-transform">
            <span class="material-symbols-outlined text-base sm:text-[18px]">shield_person</span>
          </div>
        </div>
        <div class="mt-2 sm:mt-3">
          <div id="metric-security-actions" class="text-xl sm:text-3xl font-black text-indigo-700 tracking-tight">{{ $metrics['security_actions'] ?? 0 }}</div>
          <div class="mt-1.5">
            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-indigo-50 border border-indigo-200/70 text-indigo-700 text-[10px] font-bold">
              <span class="w-1.5 h-1.5 rounded-full bg-indigo-500"></span>
              <span>Audit Security</span>
            </span>
          </div>
        </div>
      </div>
    </div>

    <!-- Unified Master Card: Toolbar & Log Table -->
    <div class="md:neu-surface md:rounded-3xl md:overflow-hidden space-y-3 md:space-y-0">
      <!-- Toolbar Header -->
      <div class="neu-surface md:shadow-none md:border-0 md:bg-transparent rounded-2xl md:rounded-none p-3.5 sm:p-6 md:border-b md:border-slate-200/60 space-y-3 sm:space-y-4">
        <div class="hidden sm:flex flex-col sm:flex-row sm:items-center justify-between gap-3">
          <div>
            <div class="flex items-center gap-2 flex-wrap">
              <h2 class="font-black text-base text-slate-900 leading-tight">Riwayat Transaksi &amp; Verifikasi Kredit SKP</h2>
              <span class="text-[10px] font-mono text-slate-400 bg-slate-100 px-2 py-0.5 rounded-md border border-slate-200/70">Audit Trail SHA-256</span>
            </div>
            <p class="text-xs text-slate-400 mt-1">Daftar rekaman kronologis aktivitas operasional, penugasan PIC, sinkronisasi SATUSEHAT, dan otomasi latar belakang.</p>
          </div>
          <div class="shrink-0 self-start sm:self-auto">
            <span id="activityLogCounter" class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-slate-50 border border-slate-200/80 text-slate-600 font-bold text-xs">
              <span class="w-2 h-2 rounded-full bg-[#16b3ac]"></span>
              <span>Memuat log...</span>
            </span>
          </div>
        </div>

        <!-- Filter Category Tabs & Integrated Search -->
        <div class="flex flex-col xl:flex-row xl:items-center justify-between gap-3 sm:pt-2 sm:border-t sm:border-slate-100 min-w-0">
          <div class="w-full xl:w-auto">
            <div class="flex items-center gap-1 p-1 bg-slate-100/90 rounded-2xl text-[11px] font-bold text-slate-600 overflow-x-auto no-scrollbar sm:flex-wrap" id="activityCategoryFilterTabs">
              <button type="button" onclick="filterActivityCategory('ALL')" id="tab-act-all" class="px-2.5 py-1.5 rounded-xl bg-white text-slate-900 shadow-2xs transition font-black flex items-center gap-1 cursor-pointer shrink-0 whitespace-nowrap">
                <span>Semua Log</span>
                <span id="badge-count-all" class="text-[10px] px-1.5 py-0.2 rounded-full bg-slate-100 text-slate-600 font-bold">0</span>
              </button>
              <button type="button" onclick="filterActivityCategory('SKP')" id="tab-act-skp" class="px-2.5 py-1.5 rounded-xl text-slate-500 hover:text-slate-900 transition flex items-center gap-1 font-bold cursor-pointer shrink-0 whitespace-nowrap">
                <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                <span>Operasional SKP</span>
                <span id="badge-count-skp" class="text-[10px] px-1.5 py-0.2 rounded-full bg-slate-200/70 text-slate-600 font-bold">0</span>
              </button>
              <button type="button" onclick="filterActivityCategory('MasterData')" id="tab-act-master" class="px-2.5 py-1.5 rounded-xl text-slate-500 hover:text-slate-900 transition flex items-center gap-1 font-bold cursor-pointer shrink-0 whitespace-nowrap">
                <span class="w-2 h-2 rounded-full bg-sky-500"></span>
                <span>Master Data</span>
                <span id="badge-count-master" class="text-[10px] px-1.5 py-0.2 rounded-full bg-slate-200/70 text-slate-600 font-bold">0</span>
              </button>
              <button type="button" onclick="filterActivityCategory('Security')" id="tab-act-security" class="px-2.5 py-1.5 rounded-xl text-slate-500 hover:text-slate-900 transition flex items-center gap-1 font-bold cursor-pointer shrink-0 whitespace-nowrap">
                <span class="w-2 h-2 rounded-full bg-amber-500"></span>
                <span>Akses &amp; Keamanan</span>
                <span id="badge-count-security" class="text-[10px] px-1.5 py-0.2 rounded-full bg-slate-200/70 text-slate-600 font-bold">0</span>
              </button>
              <button type="button" onclick="filterActivityCategory('Automation')" id="tab-act-auto" class="px-2.5 py-1.5 rounded-xl text-slate-500 hover:text-slate-900 transition flex items-center gap-1 font-bold cursor-pointer shrink-0 whitespace-nowrap">
                <span class="w-2 h-2 rounded-full bg-purple-500"></span>
                <span>Otomasi</span>
                <span id="badge-count-auto" class="text-[10px] px-1.5 py-0.2 rounded-full bg-slate-200/70 text-slate-600 font-bold">0</span>
              </button>
            </div>
          </div>

          <!-- Integrated Search Box with Clear Button & Mobile Action Sheet Trigger -->
          <div class="flex items-center gap-2 w-full xl:w-72 shrink-0">
            <div class="relative flex-1 min-w-0 flex items-center">
              <span class="material-symbols-outlined text-slate-400 text-[15px] absolute left-3 top-1/2 -translate-y-1/2 z-10 pointer-events-none">search</span>
              <input type="text" id="searchActivityInput" onkeyup="filterActivities()" placeholder="Cari aksi, aktor, atau rincian..." class="w-full pl-9 pr-8 py-2 bg-slate-50 border border-slate-200/90 rounded-xl text-xs font-semibold focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#16b3ac]/20 focus:border-[#16b3ac] transition" />
              <button type="button" id="clearSearchBtn" onclick="clearActivitySearch()" class="hidden absolute right-2.5 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600 text-sm" aria-label="Tutup">
                <span class="material-symbols-outlined text-base">close</span>
              </button>
            </div>
            <button type="button" onclick="document.getElementById('activityMobileActionsDrawer')?.classList.remove('hidden')" aria-label="Opsi Riwayat Aktivitas"
              class="pogi-ghost-btn sm:hidden w-[36px] h-[36px] rounded-xl text-slate-700 inline-flex items-center justify-center shrink-0 cursor-pointer">
              <span class="material-symbols-outlined text-lg" aria-hidden="true">more_vert</span>
            </button>
          </div>
        </div>
      </div>

      <!-- Desktop Table -->
      <div class="hidden md:block overflow-x-auto">
        <table class="w-full text-left text-xs">
          <thead class="bg-slate-50/80 border-b border-slate-200/80 text-slate-400 font-black uppercase text-[10px] tracking-wider">
            <tr>
              <th class="py-3.5 px-3.5 whitespace-nowrap" scope="col">Pengguna / Aktor</th>
              <th class="py-3.5 px-3 whitespace-nowrap" scope="col">Aksi Dilakukan</th>
              <th class="py-3.5 px-3" scope="col">Rincian Perubahan Data</th>
              <th class="py-3.5 px-3 text-center whitespace-nowrap" scope="col">Kategori</th>
              <th class="py-3.5 px-3 whitespace-nowrap" scope="col">Waktu</th>
              <th class="py-3.5 px-3.5 text-right whitespace-nowrap" scope="col">Rincian</th>
            </tr>
          </thead>
          <tbody id="activityTableBody" class="divide-y divide-slate-100 font-medium">
            <!-- Rendered dynamically -->
          </tbody>
        </table>
      </div>

      <!-- Mobile Touch Cards (< md) -->
      <div id="activityMobileCards" class="md:hidden space-y-3">
        <!-- Rendered dynamically for mobile -->
      </div>

      <!-- Interactive MedCred Pagination Footer -->
      <div id="activityTablePagination" class="px-5 py-4 rounded-2xl md:rounded-none neu-surface md:shadow-none md:border-0 md:border-t md:border-slate-200/60 flex flex-col sm:flex-row items-center justify-between gap-3 text-xs"></div>
    </div>
  </div>

  <!-- MODAL: DETAIL JEJAK AUDIT (AUDIT LOG INSPECTOR) -->
  <x-drawer-bottom
    id="auditDetailModal"
    heading-tag="h3"
    title-id="auditDetailModalTitle"
    subtitle-id="modalAuditId"
    title="Detail Jejak Audit Operasional"
    subtitle="UUID: -"
    icon="policy"
    max-width="max-w-xl"
    close-action="closeAuditDetailModal()"
    close-aria-label="Tutup"
  >
        <!-- User & Timestamp Bar -->
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 p-4 rounded-2xl bg-slate-50 border border-slate-200/80 shadow-2xs text-xs">
          <div>
            <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block">Pengguna / Aktor</span>
            <span class="font-extrabold text-slate-900 text-sm mt-0.5 block truncate" id="modalActorName">-</span>
            <span class="text-[10px] font-mono text-slate-500 font-semibold" id="modalActorRole">ROLE: USER</span>
          </div>
          <div>
            <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block">Waktu Pencatatan</span>
            <span class="font-bold text-slate-800 text-xs mt-0.5 block" id="modalTimestamp">-</span>
            <span class="text-[10px] font-mono text-emerald-600 font-semibold" id="modalIpAddress">IP: 127.0.0.1</span>
          </div>
        </div>

        <!-- Action & Category -->
        <div class="space-y-1.5">
          <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block">Aksi Sistem / Operasional</span>
          <div class="flex items-center justify-between gap-2 p-3.5 rounded-xl border border-slate-200/80 bg-slate-50 shadow-2xs">
            <div class="font-black text-slate-900 text-xs truncate" id="modalActionName">-</div>
            <div id="modalCategoryBadge"></div>
          </div>
        </div>

        <!-- Description -->
        <div class="space-y-1.5">
          <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block">Rincian Narasi Perubahan</span>
          <div class="p-4 rounded-2xl border border-slate-200/80 bg-slate-50 text-slate-700 text-xs leading-relaxed font-medium shadow-2xs" id="modalDetailsText">
            -
          </div>
        </div>

        <!-- Raw Payload / JSON Viewer -->
        <div class="space-y-1.5">
          <div class="flex items-center justify-between">
            <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">Payload Data Terenkripsi (JSON)</span>
            <button type="button" onclick="copyAuditJson()" class="h-8 px-2.5 rounded-lg bg-teal-50 hover:bg-teal-100 border border-teal-200 text-[11px] font-bold text-[#0f766e] inline-flex items-center gap-1 transition cursor-pointer shrink-0">
              <span class="material-symbols-outlined text-sm" aria-hidden="true">content_copy</span>
              <span>Salin JSON</span>
            </button>
          </div>
          <pre id="modalJsonPayload" class="p-4 rounded-2xl bg-slate-900 text-emerald-400 font-mono text-[11px] overflow-x-auto max-h-48 leading-normal border border-slate-800 select-all whitespace-pre-wrap shadow-inner"></pre>
        </div>
    <x-slot:footer>
      <span class="text-[11px] text-slate-400 font-medium flex items-center gap-1.5">
        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>Integritas Log: <strong class="text-emerald-700 font-bold">Terverifikasi</strong>
      </span>
      <button type="button" onclick="closeAuditDetailModal()" class="px-4 py-2 rounded-xl bg-[#16b3ac] hover:bg-[#129993] text-white text-xs font-extrabold transition cursor-pointer">
        Tutup
      </button>
    </x-slot:footer>
  </x-drawer-bottom>

  <x-drawer-bottom
    id="activityMobileActionsDrawer"
    heading-tag="h3"
    title="Opsi Jejak Audit"
    subtitle="Segarkan log & ekspor dokumen resmi"
    icon="more_vert"
    max-width="max-w-md"
    close-action="document.getElementById('activityMobileActionsDrawer')?.classList.add('hidden')"
    close-aria-label="Tutup Opsi"
    body-class="p-4 space-y-2.5"
  >
    <button type="button" onclick="document.getElementById('activityMobileActionsDrawer')?.classList.add('hidden'); triggerRefreshActivityLog()"
      class="w-full p-3.5 rounded-2xl bg-white border border-slate-200/90 hover:border-[#16b3ac] hover:bg-emerald-50/40 transition flex items-center gap-3.5 text-left cursor-pointer active:scale-[0.99]">
      <div class="w-10 h-10 rounded-xl bg-teal-50 border border-teal-200/70 text-[#0f766e] flex items-center justify-center shrink-0">
        <span class="material-symbols-outlined text-xl" aria-hidden="true">refresh</span>
      </div>
      <div class="min-w-0 flex-1">
        <div class="text-sm font-extrabold text-slate-900">Segarkan Log Terbaru</div>
        <div class="text-[11px] text-slate-500 mt-0.5">Muat ulang jejak audit real-time dari basis data</div>
      </div>
      <span class="material-symbols-outlined text-slate-400 text-lg shrink-0" aria-hidden="true">chevron_right</span>
    </button>
    @rbac('btn.activity.export')
    <button type="button" data-rbac="btn.activity.export" onclick="document.getElementById('activityMobileActionsDrawer')?.classList.add('hidden'); triggerExportAuditPdf()"
      class="w-full p-3.5 rounded-2xl bg-white border border-slate-200/90 hover:border-[#16b3ac] hover:bg-emerald-50/40 transition flex items-center gap-3.5 text-left cursor-pointer active:scale-[0.99]">
      <div class="w-10 h-10 rounded-xl bg-emerald-50 border border-emerald-200/70 text-emerald-700 flex items-center justify-center shrink-0">
        <span class="material-symbols-outlined text-xl" aria-hidden="true">picture_as_pdf</span>
      </div>
      <div class="min-w-0 flex-1">
        <div class="text-sm font-extrabold text-slate-900">Ekspor Audit Trail (PDF)</div>
        <div class="text-[11px] text-slate-500 mt-0.5">Cetak dokumen resmi jejak audit operasional</div>
      </div>
      <span class="material-symbols-outlined text-slate-400 text-lg shrink-0" aria-hidden="true">chevron_right</span>
    </button>
    @endrbac
  </x-drawer-bottom>

  <script src="{{ \App\Support\AssetUrl::versioned('js/pdf_exporter.js') }}"></script>
  <script>
    // Delegated Shared Pagination Component
    function renderMedCredPaginationControls(opts) {
      return window.pogiRenderPagination(opts);
    }

    let LIVE_SERVER_LOGS = @json($logs ?? []);
  </script>
  <script src="{{ \App\Support\AssetUrl::versioned('js/pages/activity.min.js') }}"></script>
@endsection
