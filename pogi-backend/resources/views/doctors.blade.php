@extends('layouts.app')

@section('title', 'POGI SKP Tracker - Direktori Kecukupan SKP Anggota POGI')
@section('styles')
  <style>
    #workspaceLeftColumn {
      display: flex;
      flex-direction: column;
    }
    #workspaceDoctorList {
      max-height: 460px;
      overflow-y: auto;
    }
    @media (min-width: 1024px) {
      #workspaceLeftColumn {
        position: sticky;
        top: 0;
        height: calc(100vh - 116px);
        max-height: 820px;
      }
      #workspaceDoctorList {
        flex: 1 1 0%;
        min-height: 0;
        max-height: none;
        overflow-y: auto;
      }
    }
  </style>
@endsection
@section('content')
@php
  $authUser = Auth::user();
  $authRole = $authUser?->role instanceof \App\Domain\Entities\SystemRole
    ? $authUser->role->value
    : strtoupper((string) ($authUser?->role ?? ''));
  $isOperationalAdmin = in_array($authRole, ['SUPER_ADMIN', 'ADMIN_POGI'], true);
  $isCabangUser = $authUser?->isAdminCabang() ?? false;
  $reg = $regulationSettings ?? \App\Models\SkpRegulationSetting::getActiveSettings();
@endphp

  <!-- Main Body -->
  <div class="space-y-4">

    <!-- Clean Executive Header + Workspace View Switcher -->
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-3 sm:gap-4 pb-1">
      <div class="space-y-1.5 min-w-0">
        <div class="whitespace-nowrap inline-flex items-center gap-1.5 sm:gap-2 px-2.5 py-0.5 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200/80 text-[10px] font-black uppercase tracking-wider">
          <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-pulse"></span>
          <span>Direktori Anggota POGI</span>
          <span class="hidden sm:inline text-slate-300">&bull;</span>
          <span class="hidden sm:inline text-slate-500 font-semibold normal-case">Integrasi SATUSEHAT</span>
        </div>
        <h1 class="text-xl sm:text-2xl font-black text-slate-900 tracking-tight flex items-center gap-2.5 flex-wrap">
          <span>Direktori Kecukupan SKP Anggota POGI</span>
          <span id="headingTotalCount" class="text-xs font-mono font-bold text-slate-500 bg-slate-100 border border-slate-200/80 px-2.5 py-0.5 rounded-full">{{ $metrics['total'] ?? count($doctors ?? []) }} Terdaftar</span>
        </h1>
        <p class="text-xs text-slate-500 max-w-3xl leading-relaxed">
          Direktori kredensialing dokter spesialis Obgyn (Sp.OG), pemantauan status SIP &amp; rekomendasi, serta pemenuhan kredit 160 SKP (Pembelajaran 20–40%, Pelayanan 60–80%, Pengabdian 2–10%) terintegrasi SATUSEHAT.
        </p>
      </div>

      <div class="flex items-center gap-2 shrink-0 flex-wrap">
        <!-- View Switcher: Workspace Split vs Tabel Klasik -->
        <div class="inline-flex items-center p-1 rounded-xl bg-white border border-slate-200/90 shadow-2xs text-xs font-bold">
          <button type="button" id="viewBtnWorkspace" onclick="setDoctorsViewMode('workspace')" class="px-3 py-1.5 rounded-lg bg-[#16b3ac] text-white shadow-2xs transition inline-flex items-center gap-1 cursor-pointer">
            <span class="material-symbols-outlined text-sm">vertical_split</span>
            <span>Workspace</span>
          </button>
          <button type="button" id="viewBtnTable" onclick="setDoctorsViewMode('table')" class="px-3 py-1.5 rounded-lg text-slate-600 hover:text-slate-900 transition inline-flex items-center gap-1 cursor-pointer">
            <span class="material-symbols-outlined text-sm">table_rows</span>
            <span>Tabel</span>
          </button>
        </div>

        <button type="button" onclick="exportDoctorsPdf()" class="px-3.5 py-2 rounded-xl bg-white border border-slate-200/90 hover:bg-slate-50 text-slate-700 text-xs font-bold transition inline-flex items-center gap-1.5 shadow-2xs cursor-pointer">
          <span class="material-symbols-outlined text-base text-[#16b3ac]">picture_as_pdf</span>
          <span>PDF</span>
        </button>

        @if($isOperationalAdmin)
          <button type="button" onclick="openAddDoctorModal()" class="px-3.5 py-2 rounded-xl bg-white border border-slate-200/90 hover:bg-slate-50 text-slate-700 text-xs font-bold transition inline-flex items-center gap-1.5 shadow-2xs rbac-write cursor-pointer">
            <span class="material-symbols-outlined text-base text-[#16b3ac]">person_add</span>
            <span>Tambah</span>
          </button>
          <button type="button" onclick="openWaBlastModal()" id="btnWaBlastMassal" class="px-3.5 py-2 rounded-xl bg-emerald-700 hover:bg-emerald-800 text-white text-xs font-bold transition inline-flex items-center gap-1.5 shadow-2xs rbac-write rbac-operational cursor-pointer active:scale-95">
            <span class="material-symbols-outlined text-base">campaign</span>
            <span>WA Blast</span>
          </button>
        @endif
      </div>
    </div>

    <!-- AGENDA KERJA HARIAN ADMIN_POGI (ACTIONABLE PRIORITY STRIP) -->
    <div id="adminWorkAgendaStrip" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
      <button type="button" onclick="applyWorkAgendaPreset('pending')" id="agendaCard-pending"
        class="agenda-preset-card text-left p-3.5 rounded-2xl bg-white border border-slate-200/90 hover:border-amber-400 hover:bg-amber-50/40 shadow-2xs transition flex items-center justify-between gap-3 cursor-pointer">
        <div class="min-w-0">
          <div class="text-[10px] font-black uppercase tracking-wider text-amber-700 flex items-center gap-1">
            <span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span>
            <span>Tugas 1 &bull; Verifikasi</span>
          </div>
          <div class="text-sm font-black text-slate-900 mt-0.5"><span id="agendaPendingCount">0</span> Dokter Pending</div>
          <div class="text-[11px] text-slate-500 truncate mt-0.5">Klik untuk cek &amp; setujui berkas SKP</div>
        </div>
        <div class="w-10 h-10 rounded-xl bg-amber-50 border border-amber-200 text-amber-700 flex items-center justify-center shrink-0">
          <span class="material-symbols-outlined text-xl">fact_check</span>
        </div>
      </button>

      <button type="button" onclick="applyWorkAgendaPreset('urgent')" id="agendaCard-urgent"
        class="agenda-preset-card text-left p-3.5 rounded-2xl bg-white border border-slate-200/90 hover:border-rose-400 hover:bg-rose-50/40 shadow-2xs transition flex items-center justify-between gap-3 cursor-pointer">
        <div class="min-w-0">
          <div class="text-[10px] font-black uppercase tracking-wider text-rose-700 flex items-center gap-1">
            <span class="w-1.5 h-1.5 rounded-full bg-rose-500"></span>
            <span>Tugas 2 &bull; Follow-Up Kritis</span>
          </div>
          <div class="text-sm font-black text-slate-900 mt-0.5"><span id="agendaUrgentCount">0</span> Dokter Prioritas</div>
          <div class="text-[11px] text-slate-500 truncate mt-0.5">Skor &lt; 60% atau Siklus Thn 4–5</div>
        </div>
        <div class="w-10 h-10 rounded-xl bg-rose-50 border border-rose-200 text-rose-700 flex items-center justify-center shrink-0">
          <span class="material-symbols-outlined text-xl">notification_important</span>
        </div>
      </button>

      <button type="button" onclick="applyWorkAgendaPreset('sip_critical')" id="agendaCard-sip"
        class="agenda-preset-card text-left p-3.5 rounded-2xl bg-white border border-slate-200/90 hover:border-sky-400 hover:bg-sky-50/40 shadow-2xs transition flex items-center justify-between gap-3 cursor-pointer">
        <div class="min-w-0">
          <div class="text-[10px] font-black uppercase tracking-wider text-sky-700 flex items-center gap-1">
            <span class="w-1.5 h-1.5 rounded-full bg-sky-500"></span>
            <span>Tugas 3 &bull; Masa SIP Kritis</span>
          </div>
          <div class="text-sm font-black text-slate-900 mt-0.5"><span id="agendaSipCount">0</span> SIP &le; 6 Bln / Exp</div>
          <div class="text-[11px] text-slate-500 truncate mt-0.5">Perlu persiapan rekomendasi SIP</div>
        </div>
        <div class="w-10 h-10 rounded-xl bg-sky-50 border border-sky-200 text-sky-700 flex items-center justify-center shrink-0">
          <span class="material-symbols-outlined text-xl">verified_user</span>
        </div>
      </button>

      <div class="p-3.5 rounded-2xl bg-gradient-to-br from-emerald-50/80 to-white border border-emerald-200/90 shadow-2xs flex items-center justify-between gap-3">
        <div class="min-w-0">
          <div class="text-[10px] font-black uppercase tracking-wider text-[#16b3ac] flex items-center gap-1">
            <span class="w-1.5 h-1.5 rounded-full bg-[#16b3ac] animate-pulse"></span>
            <span>Jadwal Cutoff &amp; WA</span>
          </div>
          <div id="agendaCutoffDaysTitle" class="text-sm font-black text-slate-900 mt-0.5">Cutoff Akhir Bulan</div>
          <div id="agendaCutoffScheduleSub" class="text-[11px] text-slate-600 truncate mt-0.5">H-7 &amp; H-2 otomatis terjadwal</div>
        </div>
        <a href="{{ url('/sip') }}" title="Buka Dashboard Pengurusan SIP" class="w-10 h-10 rounded-xl bg-[#16b3ac] hover:bg-[#129993] text-white flex items-center justify-center shrink-0 transition">
          <span class="material-symbols-outlined text-xl">event_upcoming</span>
        </a>
      </div>
    </div>

    <!-- Filter & Search Toolbar -->
    <div class="p-3.5 sm:p-4 rounded-2xl bg-white border border-slate-200/90 shadow-2xs space-y-3">
      <div class="grid grid-cols-1 sm:grid-cols-2 {{ !$isCabangUser ? 'lg:grid-cols-12' : 'lg:grid-cols-10' }} gap-3 text-xs items-end">
        <!-- Search -->
        <div class="{{ !$isCabangUser ? 'lg:col-span-3' : 'lg:col-span-3' }}">
          <label class="block text-[11px] font-bold text-slate-700 mb-1.5 whitespace-nowrap truncate">Cari Nama Dokter / Cabang / No POGI</label>
          <div class="relative">
            <span class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 text-base">search</span>
            <input id="searchDoctorInput" onkeyup="applyDoctorFilters()" type="text" placeholder="Ketik nama dokter, cabang POGI, atau STR..." class="w-full h-[38px] pl-9 pr-3 bg-slate-50 border border-slate-200 rounded-xl text-xs text-slate-800 focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#16b3ac]" />
          </div>
        </div>

        <!-- PIC Pengelola Filter (Real DB Admin POGI) -->
        <div class="{{ !$isCabangUser ? 'lg:col-span-2' : 'lg:col-span-1' }}">
          <label class="block text-[11px] font-bold text-slate-700 mb-1.5 whitespace-nowrap">PIC Pengelola</label>
          <select id="picFilter" onchange="applyDoctorFilters()" class="w-full h-[38px] px-3 bg-slate-50 border border-slate-200 rounded-xl text-xs font-semibold text-slate-800">
            <option value="ALL" selected>Semua PIC</option>
            @foreach($adminPogiList ?? [] as $pic)
              <option value="{{ $pic->id }}">{{ $pic->full_name }}</option>
            @endforeach
          </select>
        </div>

        <!-- Status SIP Filter -->
        <div class="{{ !$isCabangUser ? 'lg:col-span-1' : 'lg:col-span-2' }}">
          <label class="block text-[11px] font-bold text-slate-700 mb-1.5 whitespace-nowrap">Masa SIP</label>
          <select id="sipStatusFilter" onchange="applyDoctorFilters()" class="w-full h-[38px] px-3 bg-slate-50 border border-slate-200 rounded-xl text-xs font-semibold text-slate-800">
            <option value="ALL" selected>Semua</option>
            <option value="AKTIF">Aktif (&gt; 6 Bln)</option>
            <option value="AKAN_HABIS">&le; 6 Bln</option>
            <option value="EXPIRED">Expired</option>
          </select>
        </div>

        <!-- Status Filter -->
        <div class="lg:col-span-2">
          <label class="block text-[11px] font-bold text-slate-700 mb-1.5 whitespace-nowrap">Status Kepatuhan SKP</label>
          <select id="statusFilter" onchange="applyDoctorFilters()" class="w-full h-[38px] px-3 bg-slate-50 border border-slate-200 rounded-xl text-xs font-semibold text-slate-800">
            <option value="ALL">Semua Status</option>
            <option value="Complete">Complete</option>
            <option value="Incomplete">Incomplete</option>
          </select>
        </div>

        <!-- Institusi Filter -->
        <div class="lg:col-span-2">
          <label class="block text-[11px] font-bold text-slate-700 mb-1.5 whitespace-nowrap">Institusi / RS Jejaring</label>
          <select id="institutionFilter" onchange="applyDoctorFilters()" class="w-full h-[38px] px-3 bg-slate-50 border border-slate-200 rounded-xl text-xs font-semibold text-slate-800">
            <option value="ALL">Semua RS Jejaring</option>
            @if(!empty($institutions))
              @foreach($institutions as $inst)
                <option value="{{ $inst->name }}">{{ $inst->name }}</option>
              @endforeach
            @endif
          </select>
        </div>

        @if(!$isCabangUser)
        <!-- Provinsi Filter -->
        <div class="lg:col-span-2">
          <label class="block text-[11px] font-bold text-slate-700 mb-1.5 whitespace-nowrap">Cabang POGI / Provinsi</label>
          <select id="provinceFilter" onchange="applyDoctorFilters()" class="w-full h-[38px] px-3 bg-slate-50 border border-slate-200 rounded-xl text-xs font-semibold text-slate-800">
            <option value="ALL">Semua Provinsi (38)</option>
            @if(!empty($provinces))
              @foreach($provinces as $p)
                <option value="{{ $p->name }}">{{ $p->name }}</option>
              @endforeach
            @endif
          </select>
        </div>
        @endif
      </div>

      <div class="flex items-center justify-between flex-wrap gap-2 text-xs pt-2 border-t border-slate-100 text-slate-500">
        <!-- Quick Pipeline Status Filter Pills -->
        <div class="inline-flex items-center gap-1 p-1 rounded-xl bg-slate-100/90 text-[11px]">
          <button type="button" id="pipe-tab-all" onclick="setDoctorStatusPipeline('all')" class="px-3 py-1 rounded-lg bg-white text-slate-900 shadow-2xs transition font-bold cursor-pointer">
            Semua ({{ $metrics['total'] ?? 0 }})
          </button>
          <button type="button" id="pipe-tab-incomplete" onclick="setDoctorStatusPipeline('incomplete')" class="px-3 py-1 rounded-lg text-slate-600 hover:text-slate-900 transition font-bold cursor-pointer">
            Incomplete ({{ $metrics['incomplete'] ?? 0 }})
          </button>
          <button type="button" id="pipe-tab-complete" onclick="setDoctorStatusPipeline('complete')" class="px-3 py-1 rounded-lg text-slate-600 hover:text-slate-900 transition font-bold cursor-pointer">
            Complete ({{ $metrics['complete'] ?? 0 }})
          </button>
          <button type="button" id="pipe-tab-pending" onclick="setDoctorStatusPipeline('pending')" class="px-3 py-1 rounded-lg text-slate-600 hover:text-slate-900 transition font-bold cursor-pointer">
            Pending Review ({{ $metrics['pending_review'] ?? 0 }})
          </button>
        </div>
        <button type="button" onclick="resetDoctorFilters()" class="text-[#16b3ac] font-bold hover:underline cursor-pointer">Reset Filter</button>
      </div>
    </div>

    <!-- ========================================================================= -->
    <!-- MODE 1 (DEFAULT): MASTER-DETAIL WORKSPACE (KONSEP DYNAMICS 365 ACCELERATOR) -->
    <!-- ========================================================================= -->
    <div id="doctorsWorkspaceMode" class="grid grid-cols-1 lg:grid-cols-12 gap-4 items-start">

      <!-- LEFT COLUMN: ANTREAN KERJA DOKTER (STICKY & LAZY-LOADED) -->
      <div id="workspaceLeftColumn" class="lg:col-span-4 rounded-3xl bg-slate-50/90 border border-slate-200/90 shadow-2xs overflow-hidden flex flex-col">
        <div class="px-4 py-3 bg-white border-b border-slate-200/80 flex items-center justify-between gap-2 shrink-0">
          <div class="min-w-0">
            <div class="flex items-center gap-2 flex-wrap">
              <h2 class="text-sm font-black text-slate-900 tracking-tight">Antrean Kerja</h2>
              <button type="button" id="workspaceSortBtn" onclick="toggleWorkspaceSort()" class="px-2 py-0.5 rounded-md bg-emerald-50 hover:bg-emerald-100 text-[#16b3ac] border border-emerald-200 text-[10px] font-extrabold transition cursor-pointer" title="Ubah urutan antara Prioritas Kerja dan Alfabetis">
                Urut: Prioritas
              </button>
            </div>
            <p class="text-[11px] text-slate-500 mt-0.5">
              Menampilkan <span id="workspaceRangeLabel" class="font-bold text-slate-800">0</span> dari <span id="workspaceTotalLabel" class="font-bold text-slate-800">0</span> anggota &bull; <span class="text-slate-400">&uarr;&darr;</span>
            </p>
          </div>
          <div class="flex items-center gap-1 shrink-0">
            <button type="button" onclick="applyDoctorFilters()" title="Segarkan Daftar" class="w-8 h-8 rounded-full bg-slate-100 hover:bg-slate-200 text-slate-600 flex items-center justify-center transition cursor-pointer">
              <span class="material-symbols-outlined text-base">refresh</span>
            </button>
            <button type="button" onclick="document.getElementById('searchDoctorInput')?.focus()" title="Fokus Pencarian" class="w-8 h-8 rounded-full bg-slate-100 hover:bg-slate-200 text-slate-600 flex items-center justify-center transition cursor-pointer">
              <span class="material-symbols-outlined text-base">search</span>
            </button>
          </div>
        </div>

        <!-- Scrollable Worklist (Lazy-Loaded on Scroll) -->
        <div id="workspaceDoctorList" class="p-3 space-y-2.5 overflow-y-auto">
          <!-- Rendered by JS -->
        </div>

        <!-- Compact Lazy-Load Footer Status -->
        <div id="workspacePagination" class="px-3.5 py-2.5 bg-white border-t border-slate-200/80 text-xs shrink-0"></div>
      </div>

      <!-- RIGHT COLUMN: ACTIVE DOCTOR MASTER-DETAIL CANVAS -->
      <div id="workspaceDetailPane" class="lg:col-span-8 flex flex-col">

        <!-- Empty State (shown if 0 matches) -->
        <div id="workspaceEmptyState" class="hidden rounded-3xl bg-white border border-slate-200/90 p-10 text-center space-y-3 flex-1 flex flex-col items-center justify-center">
          <div class="w-12 h-12 rounded-2xl bg-slate-100 text-slate-400 mx-auto flex items-center justify-center">
            <span class="material-symbols-outlined text-2xl">person_search</span>
          </div>
          <div class="font-black text-sm text-slate-800">Tidak Ada Dokter Terpilih</div>
          <p class="text-xs text-slate-500 max-w-sm mx-auto">Sesuaikan filter pencarian, cabang POGI, atau reset filter untuk melihat detail anggota.</p>
          <button type="button" onclick="resetDoctorFilters()" class="px-4 py-2 rounded-xl bg-[#16b3ac] text-white text-xs font-bold cursor-pointer">Reset Filter</button>
        </div>

        <!-- Active Canvas -->
        <div id="workspaceActiveContent" class="rounded-3xl border border-slate-200/90 shadow-2xs overflow-hidden bg-gradient-to-br from-emerald-50/45 via-white to-amber-50/30 flex-1 flex flex-col">

          <!-- 1. TOP COMMAND PILL BAR -->
          <div class="px-4 sm:px-5 py-3 border-b border-slate-200/70 bg-white/80 backdrop-blur-xs flex items-center justify-between gap-2 flex-wrap">
            <div class="flex items-center gap-1.5 flex-wrap text-[11px] font-bold">
              <button type="button" onclick="openSelectedDoctorFullDetail()" class="px-3.5 py-1.5 rounded-full bg-[#16b3ac] hover:bg-[#129993] text-white transition inline-flex items-center gap-1.5 shadow-2xs cursor-pointer">
                <span class="material-symbols-outlined text-sm">open_in_new</span>
                <span>Portofolio Lengkap</span>
              </button>
              <button type="button" onclick="openSelectedDoctorVerifyDocs()" class="px-3 py-1.5 rounded-full bg-white hover:bg-slate-50 text-slate-700 border border-slate-200 transition inline-flex items-center gap-1 cursor-pointer">
                <span class="material-symbols-outlined text-sm text-[#16b3ac]">verified</span>
                <span>Verifikasi Berkas</span>
              </button>
              <button type="button" onclick="sendSelectedDoctorReminder('wa')" class="px-3 py-1.5 rounded-full bg-white hover:bg-slate-50 text-slate-700 border border-slate-200 transition inline-flex items-center gap-1 cursor-pointer">
                <span class="material-symbols-outlined text-sm text-emerald-700">chat</span>
                <span>Follow-Up WA</span>
              </button>
              <a href="{{ url('/sip') }}" class="px-3 py-1.5 rounded-full bg-white hover:bg-slate-50 text-slate-700 border border-slate-200 transition inline-flex items-center gap-1">
                <span class="material-symbols-outlined text-sm text-sky-700">verified_user</span>
                <span>Alur SIP</span>
              </a>
            </div>
            <button type="button" onclick="refreshSelectedWorkspace()" class="px-3 py-1.5 rounded-full bg-white hover:bg-slate-50 text-slate-600 border border-slate-200 text-[11px] font-bold inline-flex items-center gap-1 cursor-pointer">
              <span class="material-symbols-outlined text-sm">refresh</span>
              <span>Refresh</span>
            </button>
          </div>

          <!-- 2. HERO PROFILE BANNER -->
          <div class="p-4 sm:p-5 space-y-4 flex-1">
            <div class="space-y-3">
              <!-- Baris 1: Avatar Besar + Nama Dokter + Status + NPA/Subspesialis -->
              <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div class="flex items-center gap-3.5 min-w-0">
                  <div id="wsAvatar" class="w-14 h-14 rounded-2xl bg-gradient-to-br from-[#16b3ac] to-emerald-700 text-white font-black text-lg flex items-center justify-center shadow-sm shrink-0 leading-none select-none">
                    DR
                  </div>
                  <div class="min-w-0">
                    <div class="flex items-center gap-2 flex-wrap">
                      <h2 id="wsDoctorName" class="text-lg sm:text-xl font-black text-slate-900 tracking-tight truncate max-w-md">-</h2>
                      <span id="wsStatusBadge" class="px-2.5 py-0.5 rounded-full text-[10px] font-black border whitespace-nowrap">-</span>
                    </div>
                    <div class="flex items-center gap-2 flex-wrap mt-1 text-[11px] text-slate-500 font-semibold">
                      <span id="wsPogiId" class="px-2 py-0.5 rounded-md bg-white border border-slate-200 font-mono text-slate-700 whitespace-nowrap">#POGI</span>
                      <span class="text-slate-300">&bull;</span>
                      <span id="wsSpec" class="truncate">Spesialis Obstetri &amp; Ginekologi</span>
                    </div>
                  </div>
                </div>
              </div>

              <!-- Baris 2: Strip Metadata 4 Kolom Rapi -->
              <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 text-[11px] bg-white/85 border border-slate-200/80 rounded-2xl px-4 py-3 shadow-2xs">
                <div class="min-w-0 sm:pr-3 sm:border-r sm:border-slate-100">
                  <div class="text-[10px] text-slate-400 font-semibold uppercase tracking-wide">Cabang POGI</div>
                  <div id="wsMetaBranch" class="font-bold text-slate-800 truncate mt-0.5">-</div>
                </div>
                <div class="min-w-0 sm:px-3 sm:border-r sm:border-slate-100">
                  <div class="text-[10px] text-slate-400 font-semibold uppercase tracking-wide">Siklus Aktif</div>
                  <div id="wsMetaCycle" class="font-bold text-slate-800 whitespace-nowrap mt-0.5">-</div>
                </div>
                <div class="min-w-0 sm:px-3 sm:border-r sm:border-slate-100">
                  <div class="text-[10px] text-slate-400 font-semibold uppercase tracking-wide">Masa SIP</div>
                  <div id="wsMetaSipExp" class="font-bold text-slate-800 font-mono whitespace-nowrap mt-0.5">-</div>
                </div>
                <div class="min-w-0 sm:pl-3">
                  <div class="text-[10px] text-slate-400 font-semibold uppercase tracking-wide">PIC Pengelola</div>
                  <div id="wsMetaPic" class="font-bold text-[#16b3ac] truncate mt-0.5">-</div>
                </div>
              </div>
            </div>

            <!-- 3. 5-STAGE COMPLIANCE STEPPER BAR -->
            <div class="rounded-2xl bg-white/90 border border-slate-200/80 p-2 flex flex-col sm:flex-row items-stretch sm:items-center gap-2">
              <div class="px-3.5 py-2 rounded-xl bg-[#16b3ac] text-white shrink-0 flex flex-col justify-center">
                <div class="text-[11px] font-black leading-tight whitespace-nowrap">Standar 160 SKP</div>
                <div id="wsProcessSub" class="text-[10px] text-emerald-100 font-semibold whitespace-nowrap">Siklus 5 Tahun</div>
              </div>
              <div id="wsProcessSteps" class="flex-1 grid grid-cols-2 sm:grid-cols-5 gap-1.5 text-[11px]">
                <!-- Rendered by JS -->
              </div>
            </div>

            <!-- 4. INNER SUB-TABS -->
            <div class="flex items-center gap-2 flex-wrap pt-0.5">
              <button type="button" id="wsTabBtn-summary" onclick="switchWorkspaceTab('summary')" class="px-4 py-1.5 rounded-full bg-slate-900 text-white text-xs font-extrabold shadow-2xs transition cursor-pointer">
                Ringkasan
              </button>
              <button type="button" id="wsTabBtn-domains" onclick="switchWorkspaceTab('domains')" class="px-4 py-1.5 rounded-full bg-white/95 text-slate-600 hover:text-slate-900 border border-slate-200/90 text-xs font-bold transition cursor-pointer">
                Komposisi 3 Ranah
              </button>
              <button type="button" id="wsTabBtn-timeline" onclick="switchWorkspaceTab('timeline')" class="px-4 py-1.5 rounded-full bg-white/95 text-slate-600 hover:text-slate-900 border border-slate-200/90 text-xs font-bold transition cursor-pointer">
                Berkas &amp; Logbook
              </button>
              <button type="button" id="wsTabBtn-network" onclick="switchWorkspaceTab('network')" class="px-4 py-1.5 rounded-full bg-white/95 text-slate-600 hover:text-slate-900 border border-slate-200/90 text-xs font-bold transition cursor-pointer">
                Faskes &amp; Jejaring
              </button>
            </div>

            <!-- TAB 1: SUMMARY BENTO GRID (3 COLS TOP + 3 COLS BOTTOM) -->
            <div id="wsTab-summary" class="space-y-3.5">
              <div class="grid grid-cols-1 md:grid-cols-3 gap-3.5 items-stretch">

                <!-- Bento Card 1: Profil & Kontak -->
                <div class="rounded-2xl bg-white/95 border border-slate-200/80 p-4 shadow-2xs flex flex-col justify-between h-full space-y-3">
                  <div class="flex items-center justify-between gap-2">
                    <h3 class="text-[13px] font-black text-slate-900">Profil &amp; Kontak</h3>
                    <span class="material-symbols-outlined text-slate-400 text-base">badge</span>
                  </div>
                  <div class="space-y-3 text-xs flex-1">
                    <div>
                      <div class="text-[10px] text-slate-400 font-semibold">Nomor STR</div>
                      <div id="wsCardStr" class="font-mono font-bold text-slate-800 mt-0.5">-</div>
                    </div>
                    <div>
                      <div class="text-[10px] text-slate-400 font-semibold">Nomor SIP &amp; Masa Berlaku</div>
                      <div id="wsCardSip" class="font-mono font-bold text-slate-800 mt-0.5">-</div>
                      <div id="wsCardSipExp" class="text-[10px] text-slate-500 mt-0.5">-</div>
                    </div>
                  </div>
                  <div class="space-y-2.5 pt-2.5 border-t border-slate-100 text-xs">
                    <div class="flex items-center justify-between gap-2">
                      <div class="min-w-0">
                        <div class="text-[10px] text-slate-400 font-semibold">WhatsApp Anggota</div>
                        <div id="wsCardPhone" class="font-mono font-semibold text-slate-800 truncate">-</div>
                      </div>
                      <button type="button" onclick="sendSelectedDoctorReminder('wa')" class="w-7 h-7 rounded-lg bg-emerald-50 text-[#16b3ac] hover:bg-emerald-100 flex items-center justify-center shrink-0 cursor-pointer" title="Kirim Pengingat WA">
                        <span class="material-symbols-outlined text-sm">call</span>
                      </button>
                    </div>
                    <div class="flex items-center justify-between gap-2">
                      <div class="min-w-0">
                        <div class="text-[10px] text-slate-400 font-semibold">Email Terdaftar</div>
                        <div id="wsCardEmail" class="font-semibold text-slate-800 truncate">-</div>
                      </div>
                      <button type="button" onclick="sendSelectedDoctorReminder('email')" class="w-7 h-7 rounded-lg bg-slate-100 text-slate-600 hover:bg-slate-200 flex items-center justify-center shrink-0 cursor-pointer" title="Kirim Email">
                        <span class="material-symbols-outlined text-sm">mail</span>
                      </button>
                    </div>
                  </div>
                </div>

                <!-- Bento Card 2: Tindak Lanjut -->
                <div class="rounded-2xl bg-white/95 border border-slate-200/80 p-4 shadow-2xs flex flex-col justify-between h-full space-y-3">
                  <div class="space-y-3">
                    <div class="flex items-center justify-between gap-2">
                      <h3 class="text-[13px] font-black text-slate-900">Tindak Lanjut</h3>
                      <span class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-slate-100 text-slate-600 whitespace-nowrap">Kerja PIC</span>
                    </div>

                    <!-- Highlighted Primary Action Card -->
                    <div id="wsUpNextPrimary" class="p-3.5 rounded-2xl bg-emerald-50/90 border border-emerald-200/90 space-y-2.5">
                      <div class="flex items-start gap-2">
                        <span class="material-symbols-outlined text-base text-[#16b3ac] mt-0.5 shrink-0">bolt</span>
                        <div class="min-w-0">
                          <div id="wsUpNextTitle" class="font-black text-xs text-slate-900 leading-snug">Meninjau Kecukupan SKP</div>
                          <div id="wsUpNextDesc" class="text-[11px] text-slate-600 mt-1 leading-snug">-</div>
                        </div>
                      </div>
                      <div class="flex items-center gap-1.5 flex-wrap pt-0.5">
                        <button type="button" onclick="openSelectedDoctorFullDetail()" class="px-3 py-1 rounded-full bg-slate-900 hover:bg-slate-800 text-white text-[11px] font-bold inline-flex items-center gap-1 cursor-pointer">
                          <span class="material-symbols-outlined text-xs">folder_open</span>
                          <span>Buka Berkas</span>
                        </button>
                        <button type="button" onclick="sendSelectedDoctorReminder('wa')" class="px-3 py-1 rounded-full bg-white hover:bg-slate-50 text-slate-800 border border-slate-200 text-[11px] font-bold cursor-pointer">
                          Follow-Up WA
                        </button>
                      </div>
                    </div>

                    <!-- Inline Pending Document Verification Queue (Hanya tampil jika ada berkas menunggu) -->
                    <div id="wsInlinePendingBox" class="hidden space-y-1.5 pt-1">
                      <div class="text-[10px] font-black uppercase tracking-wider text-amber-800 flex items-center justify-between">
                        <span>Berkas Menunggu Verifikasi Anda</span>
                        <span id="wsInlinePendingBadge" class="px-1.5 py-0.5 rounded bg-amber-100 text-amber-800">0</span>
                      </div>
                      <div id="wsInlinePendingList" class="space-y-1.5 max-h-40 overflow-y-auto pr-0.5"></div>
                    </div>
                  </div>

                  <!-- Subsequent Sequence Items -->
                  <div class="space-y-2">
                    <div class="px-3 py-2 rounded-xl bg-slate-50 border border-slate-200/70 flex items-center justify-between gap-2 text-[11px]">
                      <div class="min-w-0">
                        <div class="font-bold text-slate-800 truncate">Pemantauan Masa SIP</div>
                        <div id="wsUpNextSipSub" class="text-[10px] text-slate-500 truncate">-</div>
                      </div>
                      <a href="{{ url('/sip') }}" class="text-[#16b3ac] font-extrabold shrink-0 hover:underline whitespace-nowrap">SIP &rarr;</a>
                    </div>
                    <div class="px-3 py-2 rounded-xl bg-slate-50 border border-slate-200/70 flex items-center justify-between gap-2 text-[11px]">
                      <div class="min-w-0">
                        <div class="font-bold text-slate-800 truncate">Cutoff Akhir Bulan (H-7 &amp; H-2)</div>
                        <div id="wsUpNextActSub" class="text-[10px] text-slate-500 truncate">-</div>
                      </div>
                      <span class="material-symbols-outlined text-slate-400 text-sm shrink-0">schedule</span>
                    </div>
                  </div>
                </div>

                <!-- Bento Card 3: Skor Kecukupan SKP Gauge -->
                <div class="rounded-2xl bg-white/95 border border-slate-200/80 p-4 shadow-2xs flex flex-col justify-between h-full space-y-2.5">
                  <div class="flex items-center justify-between gap-2">
                    <h3 class="text-[13px] font-black text-slate-900 whitespace-nowrap">Skor Kecukupan</h3>
                    <span id="wsGaugeGradePill" class="px-2 py-0.5 rounded-full text-[10px] font-black bg-emerald-50 text-[#16b3ac] border border-emerald-200 whitespace-nowrap">-</span>
                  </div>

                  <!-- Clean Arc SVG Gauge -->
                  <div class="rounded-2xl bg-slate-50/80 border border-slate-200/70 px-3 py-2.5 flex flex-col items-center justify-center text-center">
                    <div class="relative w-36 h-20 flex items-end justify-center">
                      <svg viewBox="0 0 160 88" class="w-36 h-20 overflow-visible">
                        <path d="M 16 78 A 64 64 0 0 1 144 78" fill="none" stroke="#e2e8f0" stroke-width="14" stroke-linecap="round" stroke-dasharray="4 6" />
                        <path id="wsGaugeArcPath" d="M 16 78 A 64 64 0 0 1 144 78" fill="none" stroke="#16b3ac" stroke-width="14" stroke-linecap="round" pathLength="100" stroke-dasharray="100" stroke-dashoffset="35" />
                      </svg>
                      <div class="absolute inset-x-0 bottom-1 flex flex-col items-center leading-none">
                        <span id="wsGaugePct" class="text-2xl font-black text-slate-900 font-mono">0%</span>
                      </div>
                    </div>
                    <div class="mt-1 flex items-center justify-center gap-1.5 flex-wrap">
                      <span id="wsGaugeCredits" class="text-[11px] font-bold text-slate-700 font-mono">0 / 160 SKP</span>
                      <span class="text-slate-300">&bull;</span>
                      <span id="wsGaugeTier" class="text-[10px] font-extrabold text-[#16b3ac]">Evaluasi</span>
                    </div>
                  </div>

                  <!-- 4 Concise Bullet Metrics -->
                  <div id="wsScoreBullets" class="space-y-1.5 text-[11px] text-slate-700 pt-1 border-t border-slate-100">
                    <!-- Populated via JS -->
                  </div>
                </div>

              </div>

              <!-- BOTTOM BENTO ROW: INSTITUSI | TIMELINE | JEJARING CABANG -->
              <div class="grid grid-cols-1 md:grid-cols-3 gap-3.5 items-stretch">
                <div class="rounded-2xl bg-white/95 border border-slate-200/80 p-4 shadow-2xs flex flex-col justify-between h-full space-y-2.5 text-xs">
                  <div class="space-y-2.5">
                    <div class="flex items-center justify-between gap-2">
                      <h3 class="text-[13px] font-black text-slate-900">Institusi &amp; Wilayah</h3>
                      <span class="material-symbols-outlined text-slate-400 text-base">local_hospital</span>
                    </div>
                    <div class="p-2.5 rounded-xl bg-slate-50 border border-slate-200/70">
                      <div class="text-[10px] text-slate-400 font-semibold">RS Jejaring / Faskes Utama</div>
                      <div id="wsBottomHospital" class="font-bold text-slate-900 mt-0.5 leading-snug">-</div>
                    </div>
                    <div class="grid grid-cols-2 gap-2">
                      <div class="p-2.5 rounded-xl bg-slate-50 border border-slate-200/70">
                        <div class="text-[10px] text-slate-400 font-semibold">Cabang POGI</div>
                        <div id="wsBottomBranch" class="font-semibold text-slate-800 mt-0.5 leading-snug">-</div>
                      </div>
                      <div class="p-2.5 rounded-xl bg-slate-50 border border-slate-200/70">
                        <div class="text-[10px] text-slate-400 font-semibold">Provinsi</div>
                        <div id="wsBottomProvince" class="font-semibold text-slate-800 mt-0.5 leading-snug">-</div>
                      </div>
                    </div>
                  </div>
                  <div class="pt-2 border-t border-slate-100">
                    <div class="text-[10px] text-slate-400 font-semibold">Periode Siklus 5 Tahun</div>
                    <div id="wsBottomPeriod" class="font-mono text-[11px] font-bold text-slate-700 mt-0.5">-</div>
                  </div>
                </div>

                <div class="rounded-2xl bg-white/95 border border-slate-200/80 p-4 shadow-2xs flex flex-col justify-between h-full space-y-2.5 text-xs">
                  <div class="flex items-center justify-between gap-2">
                    <h3 class="text-[13px] font-black text-slate-900">Timeline SKP Terbaru</h3>
                    <button type="button" onclick="openSelectedDoctorFullDetail()" class="text-[11px] text-[#16b3ac] font-bold hover:underline cursor-pointer whitespace-nowrap">Semua &rarr;</button>
                  </div>
                  <div id="wsMiniTimeline" class="space-y-2 text-[11px] flex-1">
                    <div class="text-slate-400 py-3 text-center">Memuat riwayat SKP...</div>
                  </div>
                </div>

                <div class="rounded-2xl bg-white/95 border border-slate-200/80 p-4 shadow-2xs flex flex-col justify-between h-full space-y-2.5 text-xs">
                  <div class="flex items-center justify-between gap-2">
                    <h3 class="text-[13px] font-black text-slate-900">PIC &amp; Rekan Cabang</h3>
                    <span class="material-symbols-outlined text-slate-400 text-base">groups</span>
                  </div>
                  <div id="wsPeersList" class="space-y-2 text-[11px] flex-1">
                    <div class="text-slate-400 py-3 text-center">Memuat jejaring cabang...</div>
                  </div>
                </div>
              </div>
            </div>

            <!-- TAB 2: KOMPOSISI 3 RANAH -->
            <div id="wsTab-domains" class="hidden rounded-2xl bg-white/95 border border-slate-200/80 p-4 sm:p-5 shadow-2xs space-y-4">
              <div class="flex items-center justify-between flex-wrap gap-2">
                <div>
                  <h3 class="text-sm font-black text-slate-900">Rincian Komposisi 3 Ranah KMK No. HK.01.07/MENKES/1111/2026</h3>
                  <p class="text-[11px] text-slate-500">Pembelajaran 20–40% ({{ (float)$reg->target_pembelajaran_credits }}–{{ (float)$reg->max_pembelajaran_credits }} SKP) &bull; Pelayanan 60–80% ({{ (float)$reg->target_pelayanan_credits }}–{{ (float)$reg->max_pelayanan_credits }} SKP) &bull; Pengabdian 2–10% ({{ (float)$reg->target_pengabdian_credits }}–{{ (float)$reg->max_pengabdian_credits }} SKP)</p>
                </div>
                <button type="button" onclick="openSelectedDoctorFullDetail()" class="px-3 py-1.5 rounded-xl bg-emerald-50 text-[#16b3ac] border border-emerald-200 text-xs font-bold cursor-pointer">Kelola di Portofolio &rarr;</button>
              </div>
              <div id="wsDomainsDetailGrid" class="grid grid-cols-1 sm:grid-cols-3 gap-3.5"></div>
            </div>

            <!-- TAB 3: BERKAS & LOGBOOK -->
            <div id="wsTab-timeline" class="hidden rounded-2xl bg-white/95 border border-slate-200/80 p-4 sm:p-5 shadow-2xs space-y-4">
              <div class="flex items-center justify-between flex-wrap gap-2">
                <div>
                  <h3 class="text-sm font-black text-slate-900">Logbook Kegiatan &amp; Repositori Cloud Dokter</h3>
                  <p class="text-[11px] text-slate-500">Data live terbaru langsung dari database SKP dan Google Drive bukti fisik</p>
                </div>
                <button type="button" onclick="openSelectedDoctorFullDetail()" class="px-3 py-1.5 rounded-xl bg-[#16b3ac] text-white text-xs font-bold cursor-pointer">Unggah / Verifikasi Berkas &rarr;</button>
              </div>
              <div id="wsFullTimelineContainer" class="grid grid-cols-1 md:grid-cols-2 gap-4 text-xs"></div>
            </div>

            <!-- TAB 4: FASKES & JEJARING -->
            <div id="wsTab-network" class="hidden rounded-2xl bg-white/95 border border-slate-200/80 p-4 sm:p-5 shadow-2xs space-y-4 text-xs">
              <div class="flex items-center justify-between flex-wrap gap-2">
                <div>
                  <h3 class="text-sm font-black text-slate-900">Status Perizinan Praktik (STR / SIP) &amp; Faskes</h3>
                  <p class="text-[11px] text-slate-500">Integrasi data izin praktik aktif dengan alur pengurusan SIP POGI Cabang</p>
                </div>
                <a href="{{ url('/sip') }}" class="px-3 py-1.5 rounded-xl bg-emerald-50 text-[#16b3ac] border border-emerald-200 font-bold">Buka Dashboard SIP &rarr;</a>
              </div>
              <div id="wsNetworkDetailContainer" class="grid grid-cols-1 sm:grid-cols-2 gap-3.5"></div>
            </div>

          </div>
        </div>
      </div>
    </div>

    <!-- ========================================================================= -->
    <!-- MODE 2 (TOGGLEABLE): TABEL KLASIK DIREKTORI DOKTER                      -->
    <!-- ========================================================================= -->
    <div id="doctorsTableMode" class="hidden rounded-2xl bg-white border border-slate-200/90 shadow-2xs overflow-hidden">
      <div class="hidden md:block overflow-x-auto">
        <table class="w-full text-left text-xs whitespace-nowrap">
          <thead class="bg-slate-50 border-b border-slate-200 text-slate-500 font-extrabold uppercase text-[10px]">
            <tr>
              <th class="py-3 px-4">Name</th>
              <th class="py-3 px-4">SKP</th>
              <th class="py-3 px-4">Pending</th>
              <th class="py-3 px-4 text-center">Tahun Berjalan</th>
              <th class="py-3 px-4">Pengabdian</th>
              <th class="py-3 px-4">Pelayanan</th>
              <th class="py-3 px-4">Pembelajaran</th>
              <th class="py-3 px-4 text-center">Status</th>
              <th class="py-3 px-4">Last Activity</th>
              <th class="py-3 px-4 text-center">Aksi</th>
            </tr>
          </thead>
          <tbody id="doctorsTableBody" class="divide-y divide-slate-100 font-medium">
            <!-- Rendered dynamically by JavaScript -->
          </tbody>
        </table>
      </div>

      <!-- Mobile Touch Cards (< md) -->
      <div id="doctorsDirectoryMobileCards" class="md:hidden divide-y divide-slate-100 p-2 sm:p-3 space-y-3">
        <!-- Rendered dynamically for mobile -->
      </div>

      <!-- Interactive MedCred Pagination Footer -->
      <div id="doctorsDirectoryPagination" class="px-4 py-3.5 bg-slate-50/80 border-t border-slate-200/80 flex flex-col sm:flex-row items-center justify-between gap-3 text-xs"></div>
    </div>

  </div>
@endsection

@section('modals')
  <!-- Modal Detail & Verifikasi Dokter (Standardized Component) -->
  <x-modal 
    id="doctorDetailModal"
    title="Detail Dokter"
    subtitle="-"
    titleId="modalDoctorName"
    subtitleId="modalDoctorMeta"
    avatarId="modalAvatar"
    avatarText="DR"
    closeAction="closeDoctorModal()"
  >
    <!-- 3 Ranah Komposisi Dokter & Dokter Spesialis in Modal (KMK 1111/2026) -->
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 text-xs">
      <div class="p-3.5 rounded-2xl bg-emerald-50/70 border border-emerald-100/90 shadow-2xs">
        <div class="text-[10px] text-emerald-800 font-bold uppercase tracking-wider">1. Pembelajaran ({{ (int)$reg->pct_pembelajaran }}%–{{ (int)$reg->max_pct_pembelajaran }}%)</div>
        <div id="modalPembelajaranScore" class="text-lg font-black text-emerald-950 mt-1">0 / {{ (float)$reg->target_pembelajaran_credits }} SKP</div>
        <div class="text-[10px] text-emerald-700/80 font-medium mt-1">Rentang {{ (float)$reg->target_pembelajaran_credits }}–{{ (float)$reg->max_pembelajaran_credits }} SKP</div>
      </div>
      <div class="p-3.5 rounded-2xl bg-sky-50/70 border border-sky-100/90 shadow-2xs">
        <div class="text-[10px] text-sky-800 font-bold uppercase tracking-wider">2. Pelayanan ({{ (int)$reg->pct_pelayanan }}%–{{ (int)$reg->max_pct_pelayanan }}%)</div>
        <div id="modalPelayananScore" class="text-lg font-black text-sky-950 mt-1">0 / {{ (float)$reg->target_pelayanan_credits }} SKP</div>
        <div class="text-[10px] text-sky-700/80 font-medium mt-1">Rentang {{ (float)$reg->target_pelayanan_credits }}–{{ (float)$reg->max_pelayanan_credits }} SKP</div>
      </div>
      <div class="p-3.5 rounded-2xl bg-amber-50/70 border border-amber-100/90 shadow-2xs">
        <div class="text-[10px] text-amber-800 font-bold uppercase tracking-wider">3. Pengabdian ({{ (float)$reg->pct_pengabdian }}%–{{ (int)$reg->max_pct_pengabdian }}%)</div>
        <div id="modalPengabdianScore" class="text-lg font-black text-amber-950 mt-1">0 / {{ (float)$reg->target_pengabdian_credits }} SKP</div>
        <div class="text-[10px] text-amber-700/80 font-medium mt-1">Rentang {{ (float)$reg->target_pengabdian_credits }}–{{ (float)$reg->max_pengabdian_credits }} SKP</div>
      </div>
    </div>

    <!-- Logbook Entri Menunggu Persetujuan -->
    <div class="space-y-2.5">
      <div class="flex items-center justify-between">
        <h4 class="font-extrabold text-xs text-slate-800 uppercase tracking-wider flex items-center gap-1.5">
          <span class="w-1.5 h-1.5 rounded-full bg-[#16b3ac]"></span>
          <span>Logbook Pengajuan Kredit Terbaru</span>
        </h4>
        <span class="text-[11px] text-amber-700 font-bold bg-amber-50 px-2.5 py-0.5 rounded-full border border-amber-200/80 shadow-2xs">Menunggu Verifikasi</span>
      </div>
      <div class="p-4 rounded-2xl bg-white border border-slate-200/80 shadow-2xs text-xs space-y-2">
        <div class="flex items-center justify-between font-bold text-slate-900 gap-2">
          <span class="truncate">Sertifikat Workshop Hands-on USG Fetomaternal (POGI Jaya)</span>
          <span class="text-[#16b3ac] font-black shrink-0">+4.5 SKP</span>
        </div>
        <div class="text-[11px] text-slate-500 font-medium">Nomor Registrasi: CERT-POGI-2026-9921 &bull; Tanggal: 14 Nov 2026</div>
        <div class="flex items-center gap-2 pt-1 border-t border-slate-100">
          <button type="button" onclick="openCertificatePreviewModal()" class="text-[11px] text-[#16b3ac] font-bold hover:underline flex items-center gap-1 cursor-pointer">
            <span class="material-symbols-outlined text-xs">visibility</span> Lihat Berkas PDF
          </button>
          <span class="text-slate-300">&bull;</span>
          <button type="button" onclick="approvePendingCredits()" class="text-[11px] text-emerald-700 font-bold hover:underline flex items-center gap-1 rbac-operational cursor-pointer">
            <span class="material-symbols-outlined text-xs">check_circle</span> Setujui &amp; Tambahkan ke Akumulasi
          </button>
        </div>
      </div>
    </div>

    <!-- Tindak Lanjut Follow-Up -->
    <div class="p-4 rounded-2xl bg-emerald-50/60 border border-emerald-100 shadow-2xs text-xs space-y-2.5">
      <div class="font-extrabold text-[#16b3ac] text-xs flex items-center gap-1.5">
        <span class="material-symbols-outlined text-sm">notifications_active</span>
        <span>Kirim Pengingat Langsung ke Dokter / RS:</span>
      </div>
      <div class="flex flex-wrap items-center gap-2.5">
        <button type="button" onclick="sendDoctorReminder('wa')" class="px-3.5 py-2 rounded-xl bg-emerald-700 hover:bg-emerald-800 text-white font-bold text-xs transition flex items-center gap-1.5 shadow-2xs cursor-pointer active:scale-95">
          <span class="material-symbols-outlined text-sm">chat</span> Hubungi via WhatsApp
        </button>
        <button type="button" onclick="sendDoctorReminder('email')" class="px-3.5 py-2 rounded-xl bg-white border border-slate-200 text-slate-700 font-bold text-xs hover:bg-slate-50 transition flex items-center gap-1.5 shadow-2xs cursor-pointer active:scale-95">
          <span class="material-symbols-outlined text-sm">mail</span> Kirim Email Resmi POGI
        </button>
      </div>
    </div>

    <x-slot:footer>
      <button type="button" onclick="openDoctorRepositoryPage()" class="px-3.5 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold transition flex items-center gap-1.5 cursor-pointer">
        <span class="material-symbols-outlined text-sm">cloud_done</span>
        <span>Repositori Dokumen Cloud</span>
      </button>
      <button type="button" onclick="closeDoctorModal()" class="px-4 py-2 rounded-xl bg-[#16b3ac] hover:bg-[#129993] text-white text-xs font-extrabold transition cursor-pointer">Tutup</button>
    </x-slot:footer>
  </x-modal>

  <!-- Modal Pratinjau Sertifikat PDF (Standardized Component) -->
  <x-modal 
    id="certificateModal"
    title="Pratinjau Sertifikat Resmi"
    subtitle="Terakreditasi SKP Kemenkes RI"
    icon="picture_as_pdf"
    maxWidth="max-w-lg"
    closeAction="closeCertificatePreviewModal()"
  >
    <div class="space-y-4 text-center">
      <div class="p-6 rounded-2xl bg-white border border-slate-200/80 shadow-2xs space-y-3.5">
        <div class="w-12 h-12 mx-auto rounded-2xl bg-slate-50 border border-slate-200/80 p-1 flex items-center justify-center shadow-2xs">
          <img src="logo.png" alt="Logo POGI" class="w-full h-full object-contain">
        </div>
        <div>
          <div class="text-[10px] uppercase font-black tracking-widest text-[#16b3ac]">PERKUMPULAN OBSTETRI DAN GINEKOLOGI INDONESIA</div>
          <h4 class="font-black text-sm text-slate-900 mt-1">SERTIFIKAT AKREDITASI ILMIAH</h4>
          <p class="text-xs text-slate-600 mt-1">Diberikan atas partisipasi aktif dalam:<br><strong class="text-slate-900">Workshop Hands-on USG Fetomaternal</strong></p>
        </div>
        <div class="p-2.5 rounded-xl bg-emerald-50 border border-emerald-200/80 text-xs text-emerald-800 font-bold inline-block shadow-2xs">
          Nilai Kredit: +4.5 SKP Subbidang Pembelajaran &bull; Terverifikasi Plataran Sehat
        </div>
        <div class="text-[10px] text-slate-400 font-mono">
          Nomor Registrasi: CERT-POGI-2026-9921 &bull; Terbit: 14 Nov 2026
        </div>
      </div>
    </div>

    <x-slot:footer>
      <button type="button" onclick="closeCertificatePreviewModal()" class="px-3.5 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold transition cursor-pointer">Tutup</button>
      <button type="button" onclick="showToast('Mengunduh salinan resmi berkas PDF...', 'success'); closeCertificatePreviewModal();" class="px-4 py-2 rounded-xl bg-[#16b3ac] hover:bg-[#129993] text-white text-xs font-extrabold flex items-center gap-1.5 shadow-xs transition cursor-pointer">
        <span class="material-symbols-outlined text-sm">download</span>
        <span>Unduh Berkas PDF</span>
      </button>
    </x-slot:footer>
  </x-modal>

  <!-- Modal Tambah Dokter Baru (Standardized Component) -->
  <x-modal 
    id="addDoctorModal" 
    title="Daftarkan Dokter Baru" 
    subtitle="Lengkapi profil dokter spesialis &amp; kredensial LMS Plataran" 
    icon="person_add" 
    closeAction="closeAddDoctorModal()"
    formId="addDoctorForm"
    formOnsubmit="event.preventDefault(); submitNewDoctorForm();"
  >
    @include('partials.doctor-form-fields', [
      'prefix' => 'newDoc',
      'isEdit' => false,
      'provinces' => $provinces ?? [],
      'institutions' => $institutions ?? [],
      'adminPogiList' => $adminPogiList ?? []
    ])

    <x-slot:footer>
      <button type="button" onclick="closeAddDoctorModal()" class="px-3.5 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-xs transition cursor-pointer">Batal</button>
      <button type="button" onclick="submitNewDoctorForm()" class="px-4 py-2 rounded-xl bg-[#16b3ac] hover:bg-[#129993] text-white font-extrabold text-xs transition shadow-xs flex items-center gap-1.5 cursor-pointer">
        <span class="material-symbols-outlined text-sm">person_add</span>
        <span>Simpan Dokter</span>
      </button>
    </x-slot:footer>
  </x-modal>

  <!-- Modal WA Blast Massal (Standardized Component) -->
  <x-modal 
    id="waBlastModal" 
    title="WhatsApp Blast Massal" 
    subtitle="Otomasi pengingat pemenuhan standar 160 SKP kepada dokter" 
    icon="campaign" 
    closeAction="closeWaBlastModal()"
  >
    <div class="space-y-4">
      <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200/80 shadow-2xs space-y-3">
        <div class="flex items-center justify-between gap-2">
          <label class="font-extrabold text-slate-800 text-xs">1. Sasaran Penerima Blast</label>
          <span id="waBlastRecipientBadge" class="px-2.5 py-0.5 rounded-full bg-emerald-50 border border-emerald-200/80 text-[#16b3ac] font-black text-[11px] shadow-2xs">
            {{ $metrics['incomplete'] ?? 0 }} Dokter Incomplete
          </span>
        </div>
        <select id="waBlastTargetSelect" onchange="updateWaBlastRecipientCount()" class="w-full px-3.5 py-2.5 bg-white border border-slate-200/90 rounded-xl text-xs font-bold text-slate-800 shadow-2xs transition hover:border-slate-300 focus:outline-none focus:border-[#16b3ac] focus:ring-3 focus:ring-[#16b3ac]/15">
          <option value="all_incomplete" selected>Semua Dokter Status Incomplete (Nasional)</option>
          <option value="lowest_5">5 Cabang POGI dengan Kepatuhan Terendah</option>
        </select>
      </div>

      <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200/80 shadow-2xs space-y-2.5">
        <label class="font-extrabold text-slate-800 text-xs block">2. Saluran Pengiriman</label>
        <div class="flex flex-wrap gap-4">
          <label class="inline-flex items-center gap-2 font-bold text-slate-700 cursor-pointer">
            <input type="checkbox" id="waBlastChWhatsapp" checked class="w-4 h-4 rounded text-[#16b3ac] border-slate-300 focus:ring-[#16b3ac]" />
            <span>WhatsApp Official</span>
          </label>
          <label class="inline-flex items-center gap-2 font-bold text-slate-700 cursor-pointer">
            <input type="checkbox" id="waBlastChEmail" class="w-4 h-4 rounded text-[#16b3ac] border-slate-300 focus:ring-[#16b3ac]" />
            <span>Email Resmi POGI</span>
          </label>
        </div>
      </div>

      <div class="space-y-2">
        <label class="font-extrabold text-slate-800 text-xs block">3. Template Pesan Pengingat</label>
        <textarea id="waBlastMessageInput" rows="4" class="w-full p-3.5 bg-slate-50 border border-slate-200/90 rounded-xl text-xs font-medium text-slate-800 leading-relaxed shadow-2xs transition hover:border-slate-300 focus:bg-white focus:outline-none focus:border-[#16b3ac] focus:ring-3 focus:ring-[#16b3ac]/15">Yth. [Nama Dokter] (Cabang [Cabang] - [Provinsi]), kami mengingatkan agar segera melengkapi bukti berkas SKP (tautan Google Drive) pada portal POGI SKP Tracker sebelum jadwal cutoff akhir bulan.</textarea>
      </div>
    </div>

    <x-slot:footer>
      <button type="button" onclick="closeWaBlastModal()" class="px-3.5 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-xs transition cursor-pointer">Batal</button>
      <button type="button" id="btnSubmitWaBlast" onclick="submitWaBlast()" class="px-4 py-2 rounded-xl bg-[#16b3ac] hover:bg-[#129993] text-white font-extrabold text-xs transition shadow-xs flex items-center gap-1.5 cursor-pointer">
        <span class="material-symbols-outlined text-sm">send</span>
        <span>Kirim ke Antrean WA Blast</span>
      </button>
    </x-slot:footer>
  </x-modal>
@endsection

@section('scripts')
  <script src="/js/pdf_exporter.js"></script>
  <script>
    function escapeHtml(str) {
      return String(str ?? '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;');
    }

    // MedCred Standard Pagination Component
    function renderMedCredPaginationControls({ containerId, currentPage, totalPages, totalItems, startIdx, endIdx, itemLabel, onPageChangeFn, onLimitChangeFn, currentLimit, limits = [10, 25, 50] }) {
      const el = document.getElementById(containerId);
      if (!el) return;

      if (totalItems === 0) {
        el.innerHTML = '<div class="text-slate-400 text-xs py-1 text-center w-full">Tidak ada data untuk ditampilkan</div>';
        return;
      }

      let btnsHtml = '';
      const isFirst = currentPage <= 1;
      btnsHtml += `
        <button type="button" onclick="${onPageChangeFn}(${currentPage - 1})" ${isFirst ? 'disabled class="px-2.5 py-1.5 rounded-lg bg-slate-100 text-slate-300 text-xs font-bold cursor-not-allowed inline-flex items-center gap-1 shrink-0"' : 'class="px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 text-slate-700 hover:bg-slate-50 text-xs font-bold inline-flex items-center gap-1 transition shadow-2xs shrink-0 cursor-pointer"'}>
          <span class="material-symbols-outlined text-sm">chevron_left</span>
          <span class="hidden sm:inline">Prev</span>
        </button>
      `;

      const isMobile = typeof window !== 'undefined' && window.innerWidth < 640;
      const maxButtons = isMobile ? 3 : 4;
      let startP = Math.max(1, currentPage - Math.floor(maxButtons / 2));
      let endP = Math.min(totalPages, startP + maxButtons - 1);
      if (endP - startP < maxButtons - 1) {
        startP = Math.max(1, endP - maxButtons + 1);
      }

      for (let p = startP; p <= endP; p++) {
        const isActive = (p === currentPage);
        btnsHtml += `
          <button type="button" onclick="${onPageChangeFn}(${p})" class="w-7 h-7 rounded-lg text-xs font-bold transition inline-flex items-center justify-center shrink-0 cursor-pointer ${isActive ? 'bg-[#16b3ac] text-white shadow-2xs font-black' : 'bg-white border border-slate-200 text-slate-600 hover:bg-slate-50'}">
            ${p}
          </button>
        `;
      }

      const isLast = currentPage >= totalPages;
      btnsHtml += `
        <button type="button" onclick="${onPageChangeFn}(${currentPage + 1})" ${isLast ? 'disabled class="px-2.5 py-1.5 rounded-lg bg-slate-100 text-slate-300 text-xs font-bold cursor-not-allowed inline-flex items-center gap-1 shrink-0"' : 'class="px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 text-slate-700 hover:bg-slate-50 text-xs font-bold inline-flex items-center gap-1 transition shadow-2xs shrink-0 cursor-pointer"'}>
          <span class="hidden sm:inline">Next</span>
          <span class="material-symbols-outlined text-sm">chevron_right</span>
        </button>
      `;

      let limitSelectorHtml = '';
      if (onLimitChangeFn && limits && limits.length > 0) {
        limitSelectorHtml = `
          <div class="flex items-center gap-1 shrink-0">
            <select onchange="${onLimitChangeFn}(this.value)" class="py-1 px-2 border border-slate-200 rounded-lg bg-white text-slate-700 text-[11px] font-bold focus:outline-none">
              ${limits.map(l => `<option value="${l}" ${l === currentLimit ? 'selected' : ''}>${l}/hal</option>`).join('')}
            </select>
          </div>
        `;
      }

      el.innerHTML = `
        <div class="flex items-center justify-between gap-2 flex-wrap w-full">
          <div class="text-[11px] text-slate-500">
            <strong class="text-slate-900">${startIdx}–${endIdx}</strong> / <strong class="text-slate-900">${totalItems}</strong> ${itemLabel}
          </div>
          <div class="flex items-center gap-1.5 flex-wrap">
            ${limitSelectorHtml}
            ${btnsHtml}
          </div>
        </div>
      `;
    }

    const LIVE_DATABASE_DOCTORS = @json($doctors ?? []);
    const LIVE_SERVER_PROVINCES = @json($provinces ?? []);
    const LIVE_SERVER_INSTITUTIONS = @json($institutions ?? []);
    const ACTIVE_REGULATION_SETTINGS = @json($regulationSettings ?? \App\Models\SkpRegulationSetting::getActiveSettings());
    window.LIVE_DATABASE_DOCTORS = LIVE_DATABASE_DOCTORS;
    window.LIVE_SERVER_DOCTORS = LIVE_DATABASE_DOCTORS;
    window.LIVE_SERVER_PROVINCES = LIVE_SERVER_PROVINCES;
    window.LIVE_SERVER_INSTITUTIONS = LIVE_SERVER_INSTITUTIONS;
    window.ACTIVE_REGULATION_SETTINGS = ACTIVE_REGULATION_SETTINGS;

    let activeDoctorId = null;
    let selectedDoctorId = (LIVE_DATABASE_DOCTORS[0] && LIVE_DATABASE_DOCTORS[0].id) || null;
    let workspaceMode = 'workspace';
    let currentWorkspaceTab = 'summary';
    const workspaceCache = {};

    let doctorPagination = { page: 1, limit: 10, total: LIVE_DATABASE_DOCTORS.length || 0 };
    let currentFilteredDoctors = null;
    let currentPipelineFilter = 'all';

    document.addEventListener('DOMContentLoaded', () => {
      const allDoctors = LIVE_DATABASE_DOCTORS || [];
      const instSelect = document.getElementById('institutionFilter');
      if (instSelect && instSelect.options.length <= 1) {
        populateInstitutionFilter(allDoctors);
      }

      // Sinkronkan filter awal dari parameter URL (?province=, ?branch=, ?institution=, ?status=, ?filter=pending)
      try {
        const params = new URLSearchParams(window.location.search);
        const provParam = params.get('province') || params.get('branch');
        if (provParam) {
          const provSelect = document.getElementById('provinceFilter');
          if (provSelect && !provSelect.disabled) {
            const cleanProv = provParam.trim().replace(/^POGI\s+Cabang\s+/i, '').toLowerCase();
            const matchedOpt = Array.from(provSelect.options).find(
              opt => opt.value.toLowerCase() === cleanProv || opt.value.toLowerCase() === provParam.trim().toLowerCase()
            );
            if (matchedOpt) provSelect.value = matchedOpt.value;
          }
        }
        const instParam = params.get('institution');
        if (instParam) {
          const instSel = document.getElementById('institutionFilter');
          if (instSel) {
            const matchedInst = Array.from(instSel.options).find(
              opt => opt.value.toLowerCase() === instParam.trim().toLowerCase()
            );
            if (matchedInst) instSel.value = matchedInst.value;
          }
        }
        const statusParam = params.get('status');
        if (statusParam) {
          const statusSelect = document.getElementById('statusFilter');
          if (statusSelect) {
            const matchedStatus = Array.from(statusSelect.options).find(
              opt => opt.value.toLowerCase() === statusParam.trim().toLowerCase()
            );
            if (matchedStatus) statusSelect.value = matchedStatus.value;
          }
        }
        if (params.get('pic')) {
          const picSel = document.getElementById('picFilter');
          if (picSel) picSel.value = params.get('pic');
        }
        if (params.get('sip')) {
          const sipSel = document.getElementById('sipStatusFilter');
          if (sipSel) sipSel.value = params.get('sip').toUpperCase();
        }
        if (params.get('filter') === 'pending') {
          currentPipelineFilter = 'pending';
        }
      } catch (e) { }

      initDoctorSelect2();
      applyDoctorFilters();

      // Navigasi keyboard ↑ / ↓ di daftar antrean dokter
      document.addEventListener('keydown', (e) => {
        if (workspaceMode !== 'workspace') return;
        const tag = (e.target && e.target.tagName) ? e.target.tagName.toUpperCase() : '';
        if (tag === 'INPUT' || tag === 'TEXTAREA' || tag === 'SELECT') return;
        if (e.key !== 'ArrowDown' && e.key !== 'ArrowUp') return;

        const allDoctors = currentFilteredDoctors || LIVE_DATABASE_DOCTORS || [];
        if (allDoctors.length === 0) return;

        e.preventDefault();
        const curIdx = allDoctors.findIndex(d => d.id === selectedDoctorId);
        let nextIdx = curIdx;
        if (e.key === 'ArrowDown') {
          if (curIdx < allDoctors.length - 1) {
            nextIdx = curIdx + 1;
            if (nextIdx >= workspaceVisibleCount) {
              workspaceVisibleCount = Math.min(allDoctors.length, workspaceVisibleCount + WORKSPACE_BATCH_SIZE);
            }
          } else {
            nextIdx = 0;
          }
        } else {
          nextIdx = curIdx > 0 ? curIdx - 1 : Math.min(allDoctors.length - 1, workspaceVisibleCount - 1);
        }
        const targetDoc = allDoctors[nextIdx];
        if (targetDoc) {
          selectWorkspaceDoctor(targetDoc.id);
          const cardEl = document.querySelector(`[data-doc-card="${targetDoc.id}"]`);
          if (cardEl) cardEl.scrollIntoView({ block: 'nearest', behavior: 'smooth' });
        }
      });

      // Listener scroll untuk lazy-loading daftar Antrean Dokter (hanya saat container benar-benar digulir ke bawah)
      const wsContainer = document.getElementById('workspaceDoctorList');
      if (wsContainer) {
        wsContainer.addEventListener('scroll', () => {
          if (wsContainer.scrollTop <= 0) return;
          if (wsContainer.scrollHeight <= wsContainer.clientHeight + 20) return;
          if (wsContainer.scrollHeight - wsContainer.scrollTop - wsContainer.clientHeight <= 80) {
            loadMoreWorkspaceDoctors();
          }
        }, { passive: true });
      }
    });

    const IS_OPERATIONAL_ADMIN = @json($isOperationalAdmin);

    function initDoctorSelect2() {
      if (window.jQuery && $.fn.select2) {
        $('#picFilter, #sipStatusFilter, #statusFilter, #institutionFilter, #provinceFilter').select2({
          width: '100%'
        }).on('change', function() {
          applyDoctorFilters();
        });

        $('#newDocProv, #newDocInst, #newDocAssignedTo, #newDocStatus').select2({
          dropdownParent: $('#addDoctorModal'),
          width: '100%'
        });

        $('#waBlastTargetSelect').select2({
          dropdownParent: $('#waBlastModal'),
          width: '100%'
        }).on('change', function() {
          updateWaBlastRecipientCount();
        });
      }
    }

    function setDoctorsViewMode(mode) {
      workspaceMode = mode === 'table' ? 'table' : 'workspace';
      document.getElementById('doctorsWorkspaceMode').classList.toggle('hidden', workspaceMode !== 'workspace');
      document.getElementById('doctorsTableMode').classList.toggle('hidden', workspaceMode !== 'table');

      const wsBtn = document.getElementById('viewBtnWorkspace');
      const tblBtn = document.getElementById('viewBtnTable');
      if (wsBtn && tblBtn) {
        wsBtn.className = workspaceMode === 'workspace'
          ? 'px-3 py-1.5 rounded-lg bg-[#16b3ac] text-white shadow-2xs transition inline-flex items-center gap-1 cursor-pointer'
          : 'px-3 py-1.5 rounded-lg text-slate-600 hover:text-slate-900 transition inline-flex items-center gap-1 cursor-pointer';
        tblBtn.className = workspaceMode === 'table'
          ? 'px-3 py-1.5 rounded-lg bg-[#16b3ac] text-white shadow-2xs transition inline-flex items-center gap-1 cursor-pointer'
          : 'px-3 py-1.5 rounded-lg text-slate-600 hover:text-slate-900 transition inline-flex items-center gap-1 cursor-pointer';
      }
    }

    function switchWorkspaceTab(tab) {
      currentWorkspaceTab = tab;
      ['summary', 'domains', 'timeline', 'network'].forEach(key => {
        const panel = document.getElementById('wsTab-' + key);
        const btn = document.getElementById('wsTabBtn-' + key);
        if (panel) panel.classList.toggle('hidden', key !== tab);
        if (btn) {
          btn.className = key === tab
            ? 'px-4 py-1.5 rounded-full bg-slate-900 text-white text-xs font-extrabold shadow-2xs transition cursor-pointer'
            : 'px-4 py-1.5 rounded-full bg-white/90 text-slate-600 hover:text-slate-900 border border-slate-200/90 text-xs font-bold transition cursor-pointer';
        }
      });
    }

    function populateInstitutionFilter(doctors) {
      const select = document.getElementById('institutionFilter');
      if (!select) return;
      const currentVal = select.value || 'ALL';
      const instSet = new Set();
      (doctors || LIVE_DATABASE_DOCTORS || []).forEach(d => {
        if (d.hospital) instSet.add(d.hospital.trim());
        if (d.institution) instSet.add(d.institution.trim());
      });
      const sorted = Array.from(instSet).filter(Boolean).sort((a, b) => a.localeCompare(b));
      let html = '<option value="ALL">Semua RS Jejaring</option>';
      sorted.forEach(name => {
        html += `<option value="${escapeHtml(name)}">${escapeHtml(name)}</option>`;
      });
      select.innerHTML = html;
      if (currentVal && Array.from(select.options).some(o => o.value === currentVal)) {
        select.value = currentVal;
      }
      if (window.jQuery && $.fn.select2) {
        $(select).trigger('change.select2');
      }
    }

    function setDoctorStatusPipeline(status) {
      currentPipelineFilter = status;
      ['all', 'complete', 'incomplete', 'pending'].forEach(tab => {
        const btn = document.getElementById('pipe-tab-' + tab);
        if (btn) {
          btn.className = tab === status
            ? 'px-3 py-1 rounded-lg bg-white text-slate-900 shadow-2xs transition font-bold cursor-pointer'
            : 'px-3 py-1 rounded-lg text-slate-600 hover:text-slate-900 transition font-bold cursor-pointer';
        }
      });
      applyDoctorFilters();
    }

    function changeDoctorPage(p) {
      const list = currentFilteredDoctors || LIVE_DATABASE_DOCTORS || [];
      const totalPages = Math.max(1, Math.ceil(list.length / doctorPagination.limit));
      if (p < 1) p = 1;
      if (p > totalPages) p = totalPages;
      doctorPagination.page = p;
      renderDoctorTable(currentFilteredDoctors, false);
    }

    function setDoctorPageLimit(limit) {
      doctorPagination.limit = parseInt(limit, 10) || 10;
      doctorPagination.page = 1;
      renderDoctorTable(currentFilteredDoctors, false);
    }

    function formatNumberID(num) {
      if (num === null || num === undefined || isNaN(num)) return '0';
      const parsed = parseFloat(num);
      if (Number.isInteger(parsed)) return parsed.toString();
      return parsed.toString().replace('.', ',');
    }

    function renderDomainCell(achieved, target) {
      const ach = +(achieved || 0);
      const tgt = +(target || 0);
      const isDeficit = tgt > 0 && ach < tgt;
      const achStr = formatNumberID(ach);
      const tgtStr = formatNumberID(tgt);
      const achColor = isDeficit ? 'text-red-500 font-bold' : 'text-slate-800 font-semibold';
      return `<span class="${achColor}">${achStr}</span> <span class="text-slate-400 font-normal">/</span> ${tgtStr}`;
    }

    function calculateDoctorStats(d) {
      const isComp = (d.status === 'Complete' || d.status === 'COMPLETE' || d.rawStatus === 'COMPLETE');
      const reg = window.ACTIVE_REGULATION_SETTINGS || {};
      const defTarget = Number(reg.target_total_credits || 160.0);
      const achieved = Number(d.achievedCredits !== undefined ? d.achievedCredits : (d.q4Credits || 0));
      const target = Number(d.targetCredits !== undefined ? d.targetCredits : defTarget);
      const pending = Number(d.pendingCredits || 0);
      const pel = Number(d.pelayananCredits || 0);
      const tgtPel = Number(d.targetPelayananCredits || reg.target_pelayanan_credits || 96.0);
      const peng = Number(d.pengabdianCredits || 0);
      const tgtPeng = Number(d.targetPengabdianCredits || reg.target_pengabdian_credits || 3.2);
      const pemb = Number(d.pembelajaranCredits || 0);
      const tgtPemb = Number(d.targetPembelajaranCredits || reg.target_pembelajaran_credits || 32.0);
      const pct = target > 0 ? Math.min(100, Math.round((achieved / target) * 100)) : 0;

      return {
        achieved,
        target,
        pct,
        isComplete: isComp,
        pendingCredits: pending,
        pengabdian: { achieved: peng, target: tgtPeng },
        pelayanan: { achieved: pel, target: tgtPel },
        pembelajaran: { achieved: pemb, target: tgtPemb },
        lastActivity: d.lastActivity || 'Baru saja'
      };
    }

    const WORKSPACE_BATCH_SIZE = 15;
    let workspaceVisibleCount = WORKSPACE_BATCH_SIZE;
    let workspaceScrollObserver = null;
    let workspaceLazyLock = false;

    function loadMoreWorkspaceDoctors(force = false) {
      const allDoctors = currentFilteredDoctors || LIVE_DATABASE_DOCTORS || [];
      if (workspaceVisibleCount >= allDoctors.length) return false;
      if (!force && workspaceLazyLock) return false;

      workspaceLazyLock = true;
      workspaceVisibleCount = Math.min(allDoctors.length, workspaceVisibleCount + WORKSPACE_BATCH_SIZE);
      renderWorkspaceListOnly();
      setTimeout(() => { workspaceLazyLock = false; }, 160);
      return true;
    }

    function scrollWorkspaceToTop() {
      const container = document.getElementById('workspaceDoctorList');
      if (container) container.scrollTo({ top: 0, behavior: 'smooth' });
    }

    function selectWorkspaceDoctor(docId) {
      selectedDoctorId = docId;
      const allDoctors = currentFilteredDoctors || LIVE_DATABASE_DOCTORS || [];
      const foundIdx = allDoctors.findIndex(d => d.id === docId);
      if (foundIdx >= 0 && foundIdx >= workspaceVisibleCount) {
        workspaceVisibleCount = foundIdx + 1;
      }
      renderWorkspaceListOnly();
      renderSelectedDoctorCanvas();
      const cardEl = document.querySelector(`[data-doc-card="${docId}"]`);
      if (cardEl) cardEl.scrollIntoView({ block: 'nearest', behavior: 'smooth' });
    }

    function renderWorkspaceListOnly() {
      const container = document.getElementById('workspaceDoctorList');
      if (!container) return;

      const prevScrollTop = container.scrollTop;
      const allDoctors = currentFilteredDoctors || LIVE_DATABASE_DOCTORS || [];
      const total = allDoctors.length;
      const visibleCount = Math.min(workspaceVisibleCount, total);
      const visibleDoctors = allDoctors.slice(0, visibleCount);
      const remaining = Math.max(0, total - visibleCount);

      const wsRangeEl = document.getElementById('workspaceRangeLabel');
      const wsTotalEl = document.getElementById('workspaceTotalLabel');
      if (wsRangeEl) wsRangeEl.innerText = total === 0 ? '0' : `1–${visibleCount}`;
      if (wsTotalEl) wsTotalEl.innerText = total;

      if (workspaceScrollObserver) {
        workspaceScrollObserver.disconnect();
        workspaceScrollObserver = null;
      }

      if (visibleDoctors.length === 0) {
        container.innerHTML = `
          <div class="py-10 px-4 text-center text-slate-400 text-xs">
            Tidak ada dokter pada hasil filter saat ini.
          </div>
        `;
      } else {
        const cardsHtml = visibleDoctors.map(d => {
          const stats = calculateDoctorStats(d);
          const prio = getDoctorWorkPriority(d);
          const isSelected = d.id === selectedDoctorId;
          const ringColor = stats.isComplete
            ? 'bg-slate-900 text-white'
            : (stats.pct >= 75 ? 'bg-emerald-500 text-white' : (stats.pct >= 45 ? 'bg-amber-400 text-slate-900' : 'bg-rose-400 text-white'));

          return `
            <div onclick="selectWorkspaceDoctor('${escapeHtml(d.id)}')" data-doc-card="${escapeHtml(d.id)}"
              class="p-3.5 rounded-2xl border transition cursor-pointer ${isSelected
                ? 'bg-gradient-to-br from-emerald-50 via-teal-50/60 to-amber-50/40 border-[#16b3ac] ring-2 ring-[#16b3ac]/25 shadow-xs'
                : 'bg-white border-slate-200/80 hover:border-slate-300 hover:bg-slate-50/70'}">
              <div class="flex items-start justify-between gap-2.5">
                <div class="flex items-center gap-2.5 min-w-0">
                  <div class="w-9 h-9 rounded-full ${isSelected ? 'bg-[#16b3ac] text-white' : 'bg-slate-100 text-[#16b3ac] border border-slate-200'} font-black text-xs flex items-center justify-center shrink-0">
                    ${escapeHtml(d.initials || 'DR')}
                  </div>
                  <div class="min-w-0">
                    <div class="font-bold text-slate-900 text-xs truncate">${escapeHtml(d.name)}</div>
                    <div class="text-[10px] text-slate-500 truncate">${escapeHtml(d.branch || '-')} &bull; ${escapeHtml(d.hospital || '-')}</div>
                  </div>
                </div>
                <button type="button" onclick="event.stopPropagation(); openDoctorDetail('${escapeHtml(d.id)}')" title="Buka Portofolio Penuh"
                  class="w-7 h-7 rounded-full border border-slate-200 bg-white hover:bg-slate-100 text-slate-500 flex items-center justify-center shrink-0 cursor-pointer">
                  <span class="material-symbols-outlined text-sm">open_in_new</span>
                </button>
              </div>
              <div class="mt-2.5 flex items-center justify-between gap-2">
                <div class="flex items-center gap-1.5 flex-wrap">
                  <span class="px-2 py-0.5 rounded-full text-[9px] font-black border ${prio.cls}">
                    ${prio.label}
                  </span>
                  <span class="text-[10px] text-slate-400 font-mono">Thn ${d.currentYear || 5} &bull; ${formatNumberID(stats.achieved)} SKP</span>
                </div>
                <div class="w-8 h-8 rounded-full ${ringColor} font-mono font-black text-[11px] flex items-center justify-center shrink-0 shadow-2xs" title="${stats.pct}% tercapai">
                  ${stats.pct}
                </div>
              </div>
            </div>
          `;
        }).join('');

        const sentinelHtml = remaining > 0
          ? `
            <div id="workspaceLoadMoreSentinel" class="py-3 text-center">
              <button type="button" onclick="loadMoreWorkspaceDoctors(true)" class="px-3.5 py-1.5 rounded-full bg-white hover:bg-emerald-50 text-[#16b3ac] border border-emerald-200 text-[11px] font-bold shadow-2xs transition inline-flex items-center gap-1.5 cursor-pointer">
                <span class="material-symbols-outlined text-sm">expand_more</span>
                <span>Muat ${Math.min(WORKSPACE_BATCH_SIZE, remaining)} lagi (${remaining} tersisa)</span>
              </button>
            </div>
          `
          : `
            <div class="py-2.5 text-center text-[10px] font-semibold text-slate-400">
              Seluruh ${total} anggota telah ditampilkan
            </div>
          `;

        container.innerHTML = cardsHtml + sentinelHtml;
        container.scrollTop = prevScrollTop;

        const sentinelEl = document.getElementById('workspaceLoadMoreSentinel');
        if (sentinelEl && typeof IntersectionObserver !== 'undefined') {
          workspaceScrollObserver = new IntersectionObserver((entries) => {
            if (container.scrollTop <= 10 || container.scrollHeight <= container.clientHeight + 20) return;
            if (entries.some(entry => entry.isIntersecting)) {
              loadMoreWorkspaceDoctors();
            }
          }, { root: container, rootMargin: '0px 0px 40px 0px', threshold: 0.1 });
          workspaceScrollObserver.observe(sentinelEl);
        }
      }

      const footerEl = document.getElementById('workspacePagination');
      if (footerEl) {
        footerEl.innerHTML = total === 0
          ? '<div class="text-center text-[11px] text-slate-400">Tidak ada data</div>'
          : `
            <div class="flex items-center justify-between gap-2 text-[11px]">
              <span class="text-slate-500 font-medium">
                Termuat <strong class="text-slate-900">${visibleCount}</strong> / <strong class="text-slate-900">${total}</strong>
                ${remaining > 0 ? '&bull; Scroll ke bawah' : '&bull; Lengkap'}
              </span>
              ${visibleCount > WORKSPACE_BATCH_SIZE
                ? '<button type="button" onclick="scrollWorkspaceToTop()" class="text-[#16b3ac] font-bold hover:underline cursor-pointer">Ke Atas &uarr;</button>'
                : ''}
            </div>
          `;
      }
    }

    function renderSelectedDoctorCanvas() {
      const list = currentFilteredDoctors || LIVE_DATABASE_DOCTORS || [];
      const doc = list.find(x => x.id === selectedDoctorId) || list[0] || null;
      const emptyEl = document.getElementById('workspaceEmptyState');
      const activeEl = document.getElementById('workspaceActiveContent');

      if (!doc) {
        if (emptyEl) emptyEl.classList.remove('hidden');
        if (activeEl) activeEl.classList.add('hidden');
        return;
      }

      selectedDoctorId = doc.id;
      if (emptyEl) emptyEl.classList.add('hidden');
      if (activeEl) activeEl.classList.remove('hidden');

      const stats = calculateDoctorStats(doc);
      document.getElementById('wsAvatar').innerText = doc.initials || 'DR';
      document.getElementById('wsDoctorName').innerText = doc.name;
      document.getElementById('wsPogiId').innerText = doc.pogiId || '#POGI';
      document.getElementById('wsSpec').innerText = doc.specialization || 'Spesialis Obstetri & Ginekologi';

      const statusBadge = document.getElementById('wsStatusBadge');
      statusBadge.innerText = stats.isComplete ? 'COMPLETE 160 SKP' : 'INCOMPLETE';
      statusBadge.className = `px-2.5 py-0.5 rounded-full text-[10px] font-black border ${stats.isComplete ? 'bg-emerald-50 text-[#16b3ac] border-emerald-200' : 'bg-rose-50 text-rose-700 border-rose-200'}`;

      document.getElementById('wsMetaBranch').innerText = doc.branch || '-';
      document.getElementById('wsMetaCycle').innerText = doc.currentYearLabel || 'Tahun ke-5';
      document.getElementById('wsMetaSipExp').innerText = doc.sipExpiry || '-';
      document.getElementById('wsMetaPic').innerText = doc.assignedTo || 'Belum Ditentukan';
      document.getElementById('wsProcessSub').innerText = `${doc.currentYearLabel || 'Thn 5'} (${doc.remainingMonthsLabel || 'Aktif'})`;

      // 5-Stage Compliance Stepper
      const pelOk = stats.pelayanan.achieved >= stats.pelayanan.target;
      const pembOk = stats.pembelajaran.achieved >= stats.pembelajaran.target;
      const pengOk = stats.pengabdian.achieved >= stats.pengabdian.target;
      const totOk = stats.achieved >= stats.target;
      const steps = [
        { label: 'Pembelajaran', done: pembOk, sub: `${formatNumberID(stats.pembelajaran.achieved)}/${formatNumberID(stats.pembelajaran.target)}` },
        { label: 'Pelayanan', done: pelOk, sub: `${formatNumberID(stats.pelayanan.achieved)}/${formatNumberID(stats.pelayanan.target)}` },
        { label: 'Pengabdian', done: pengOk, sub: `${formatNumberID(stats.pengabdian.achieved)}/${formatNumberID(stats.pengabdian.target)}` },
        { label: 'Total 160 SKP', done: totOk, sub: `${formatNumberID(stats.achieved)}/${formatNumberID(stats.target)}` },
        { label: 'Final & SIP', done: stats.isComplete, sub: stats.pendingCredits > 0 ? 'Pending Ada' : (stats.isComplete ? 'Siap SIP' : 'Verifikasi') },
      ];
      let firstOpenIdx = steps.findIndex(s => !s.done);
      document.getElementById('wsProcessSteps').innerHTML = steps.map((st, idx) => {
        const isCurrent = idx === firstOpenIdx;
        const cls = st.done
          ? 'bg-emerald-50 border-emerald-200 text-emerald-800'
          : (isCurrent ? 'bg-teal-50/90 border-[#16b3ac] text-[#16b3ac] ring-1 ring-[#16b3ac]/30' : 'bg-slate-50 border-slate-200 text-slate-400');
        const ic = st.done ? 'check_circle' : (isCurrent ? 'pending' : 'lock');
        return `
          <div class="px-2.5 py-1.5 rounded-xl border ${cls} flex items-center gap-1.5 min-w-0">
            <span class="material-symbols-outlined text-sm shrink-0">${ic}</span>
            <div class="min-w-0">
              <div class="font-extrabold text-[10px] truncate">${st.label}</div>
              <div class="text-[9px] font-mono truncate opacity-85">${st.sub}</div>
            </div>
          </div>
        `;
      }).join('');

      // Profile & Contact Card
      document.getElementById('wsCardStr').innerText = doc.strNumber || '-';
      document.getElementById('wsCardSip').innerText = doc.sipNumber || '-';
      document.getElementById('wsCardSipExp').innerText = `Berlaku s.d. ${doc.sipExpiry || '-'}`;
      document.getElementById('wsCardPhone').innerText = doc.phone || '-';
      document.getElementById('wsCardEmail').innerText = doc.email || '-';

      // Up Next Card
      const gapPel = Math.max(0, stats.pelayanan.target - stats.pelayanan.achieved);
      const gapPemb = Math.max(0, stats.pembelajaran.target - stats.pembelajaran.achieved);
      const gapPeng = Math.max(0, stats.pengabdian.target - stats.pengabdian.achieved);
      const gapTot = Math.max(0, stats.target - stats.achieved);

      if (stats.pendingCredits > 0) {
        document.getElementById('wsUpNextTitle').innerText = `Verifikasi ${formatNumberID(stats.pendingCredits)} SKP Tertunda`;
        document.getElementById('wsUpNextDesc').innerText = `Terdapat dokumen SKP menunggu validasi admin POGI (${doc.assignedTo || 'PIC'}).`;
      } else if (!stats.isComplete) {
        const deficits = [];
        if (gapPel > 0) deficits.push(`Pelayanan -${formatNumberID(gapPel.toFixed(1))}`);
        if (gapPemb > 0) deficits.push(`Pembelajaran -${formatNumberID(gapPemb.toFixed(1))}`);
        if (gapPeng > 0) deficits.push(`Pengabdian -${formatNumberID(gapPeng.toFixed(1))}`);
        if (deficits.length === 0 && gapTot > 0) deficits.push(`Total -${formatNumberID(gapTot.toFixed(1))} SKP`);
        document.getElementById('wsUpNextTitle').innerText = 'Lengkapi Kekurangan Ranah SKP';
        document.getElementById('wsUpNextDesc').innerText = deficits.join(' • ') || 'Perlu pemenuhan bukti berkas SKP tambahan.';
      } else {
        document.getElementById('wsUpNextTitle').innerText = 'Kecukupan 160 SKP Memenuhi Syarat';
        document.getElementById('wsUpNextDesc').innerText = 'Siap untuk penerbitan surat rekomendasi perpanjangan SIP POGI.';
      }
      document.getElementById('wsUpNextSipSub').innerText = `${doc.sipNumber || 'Belum Terdata'} • s.d. ${doc.sipExpiry || '-'}`;
      document.getElementById('wsUpNextActSub').innerText = `Update: ${stats.lastActivity}`;

      // Score Gauge Card
      document.getElementById('wsGaugePct').innerText = `${stats.pct}%`;
      document.getElementById('wsGaugeCredits').innerText = `${formatNumberID(stats.achieved)} / ${formatNumberID(stats.target)} SKP`;
      const arcEl = document.getElementById('wsGaugeArcPath');
      if (arcEl) {
        arcEl.style.strokeDashoffset = String(Math.max(0, 100 - stats.pct));
        arcEl.style.stroke = stats.isComplete ? '#16b3ac' : (stats.pct >= 75 ? '#10b981' : (stats.pct >= 45 ? '#f59e0b' : '#f43f5e'));
      }
      const tier = stats.isComplete ? 'Grade A • Tuntas' : (stats.pct >= 75 ? 'Grade B • Hampir Tuntas' : 'Grade C • Follow-Up');
      const tierPill = stats.isComplete ? 'Tuntas' : `-${formatNumberID(gapTot.toFixed(1))} SKP`;
      document.getElementById('wsGaugeTier').innerText = tier;
      document.getElementById('wsGaugeGradePill').innerText = tierPill;

      document.getElementById('wsScoreBullets').innerHTML = [
        { label: 'Pembelajaran (20–40%)', val: `${formatNumberID(stats.pembelajaran.achieved)} / ${formatNumberID(stats.pembelajaran.target)} SKP`, ok: pembOk },
        { label: 'Pelayanan (60–80%)', val: `${formatNumberID(stats.pelayanan.achieved)} / ${formatNumberID(stats.pelayanan.target)} SKP`, ok: pelOk },
        { label: 'Pengabdian (2–10%)', val: `${formatNumberID(stats.pengabdian.achieved)} / ${formatNumberID(stats.pengabdian.target)} SKP`, ok: pengOk },
        { label: 'Pending Review', val: `${formatNumberID(stats.pendingCredits)} SKP`, ok: stats.pendingCredits <= 0 },
      ].map(b => `
        <div class="flex items-center justify-between gap-2">
          <span class="inline-flex items-center gap-1.5 text-slate-600 truncate">
            <span class="w-2 h-2 rounded-full ${b.ok ? 'bg-[#16b3ac]' : 'bg-amber-500'} shrink-0"></span>
            <span class="truncate">${b.label}</span>
          </span>
          <span class="font-mono font-bold ${b.ok ? 'text-slate-900' : 'text-rose-700'} shrink-0">${b.val}</span>
        </div>
      `).join('');

      // Bottom & Sub-tab Static Info
      document.getElementById('wsBottomHospital').innerText = doc.hospital || '-';
      document.getElementById('wsBottomBranch').innerText = doc.branch || '-';
      document.getElementById('wsBottomProvince').innerText = doc.province || '-';
      document.getElementById('wsBottomPeriod').innerText = `${doc.startDate || '-'} s.d. ${doc.endDate || '-'} (${doc.cyclePeriodLabel || ''})`;

      // Tab 2: Komposisi 3 Ranah cards
      const reg = window.ACTIVE_REGULATION_SETTINGS || {};
      const domains = [
        { title: '1. Pembelajaran', ach: stats.pembelajaran.achieved, min: stats.pembelajaran.target, max: Number(reg.max_pembelajaran_credits || 64), tone: 'emerald' },
        { title: '2. Pelayanan', ach: stats.pelayanan.achieved, min: stats.pelayanan.target, max: Number(reg.max_pelayanan_credits || 128), tone: 'sky' },
        { title: '3. Pengabdian', ach: stats.pengabdian.achieved, min: stats.pengabdian.target, max: Number(reg.max_pengabdian_credits || 16), tone: 'amber' },
      ];
      document.getElementById('wsDomainsDetailGrid').innerHTML = domains.map(dom => {
        const pct = dom.min > 0 ? Math.min(100, Math.round((dom.ach / dom.min) * 100)) : 100;
        return `
          <div class="p-3.5 rounded-2xl bg-slate-50 border border-slate-200/80 space-y-2 text-xs">
            <div class="flex items-center justify-between">
              <span class="font-extrabold text-slate-800">${dom.title}</span>
              <span class="font-mono font-black text-${dom.tone}-700">${pct}%</span>
            </div>
            <div class="text-lg font-black font-mono text-slate-900">${formatNumberID(dom.ach)} <span class="text-xs font-semibold text-slate-400">/ min ${formatNumberID(dom.min)} SKP</span></div>
            <div class="w-full h-2 rounded-full bg-slate-200 overflow-hidden">
              <div class="h-full bg-[#16b3ac] rounded-full" style="width:${pct}%"></div>
            </div>
            <div class="text-[10px] text-slate-500">Plafon maksimal: ${formatNumberID(dom.max)} SKP</div>
          </div>
        `;
      }).join('');

      // Tab 4: Network / Faskes Card
      document.getElementById('wsNetworkDetailContainer').innerHTML = `
        <div class="p-3.5 rounded-2xl bg-slate-50 border border-slate-200/80 space-y-1.5">
          <div class="text-[10px] font-bold uppercase text-slate-400">Lokasi Praktik Utama</div>
          <div class="font-black text-slate-900">${escapeHtml(doc.hospital || '-')}</div>
          <div class="text-slate-600">${escapeHtml(doc.branch || '-')} &bull; ${escapeHtml(doc.province || '-')}</div>
        </div>
        <div class="p-3.5 rounded-2xl bg-slate-50 border border-slate-200/80 space-y-1.5">
          <div class="text-[10px] font-bold uppercase text-slate-400">Identitas STR &amp; SIP Aktif</div>
          <div class="font-mono font-bold text-slate-900">STR: ${escapeHtml(doc.strNumber || '-')}</div>
          <div class="font-mono text-slate-700">SIP: ${escapeHtml(doc.sipNumber || '-')} (s.d. ${escapeHtml(doc.sipExpiry || '-')})</div>
        </div>
      `;

      loadWorkspaceLazyData(doc.id);
    }

    async function loadWorkspaceLazyData(docId, force = false) {
      if (!docId) return;
      if (!force && workspaceCache[docId]) {
        applyWorkspaceRemoteData(docId, workspaceCache[docId]);
        return;
      }

      document.getElementById('wsMiniTimeline').innerHTML = '<div class="text-slate-400 py-3 text-center">Memuat riwayat SKP...</div>';
      document.getElementById('wsPeersList').innerHTML = '<div class="text-slate-400 py-3 text-center">Memuat rekan cabang...</div>';

      try {
        const res = await fetch(`/doctors/${encodeURIComponent(docId)}/workspace`, {
          headers: { 'Accept': 'application/json' }
        });
        if (!res.ok) throw new Error('HTTP ' + res.status);
        const data = await res.json();
        workspaceCache[docId] = data;
        if (selectedDoctorId === docId) {
          applyWorkspaceRemoteData(docId, data);
        }
      } catch (err) {
        if (selectedDoctorId === docId) {
          document.getElementById('wsMiniTimeline').innerHTML = '<div class="text-slate-400 py-3 text-center">Riwayat SKP tersedia di Portofolio Lengkap.</div>';
          document.getElementById('wsPeersList').innerHTML = '<div class="text-slate-400 py-3 text-center">Data rekan cabang tidak tersedia.</div>';
        }
      }
    }

    function applyWorkspaceRemoteData(docId, data) {
      const entries = Array.isArray(data.entries) ? data.entries : [];
      const docs = Array.isArray(data.documents) ? data.documents : [];
      const pendingItems = Array.isArray(data.pending_items) ? data.pending_items : [];
      const peers = Array.isArray(data.peers) ? data.peers : [];
      const sipApp = data.sip_application || null;

      // Render Inline Verification Queue inside Tindak Lanjut
      const pendingBox = document.getElementById('wsInlinePendingBox');
      const pendingList = document.getElementById('wsInlinePendingList');
      const pendingBadge = document.getElementById('wsInlinePendingBadge');
      if (pendingBox && pendingList && pendingBadge) {
        if (pendingItems.length > 0 && IS_OPERATIONAL_ADMIN) {
          pendingBadge.innerText = `${pendingItems.length} Berkas`;
          pendingBox.classList.remove('hidden');
          pendingList.innerHTML = pendingItems.map(item => `
            <div class="p-2 rounded-xl bg-amber-50/70 border border-amber-200/80 text-[11px] space-y-1.5">
              <div class="flex items-start justify-between gap-2">
                <div class="min-w-0">
                  <div class="font-bold text-slate-900 truncate">${escapeHtml(item.file_name)}</div>
                  <div class="text-[10px] text-slate-500">${escapeHtml(item.domain)} &bull; <span class="font-mono font-bold text-[#16b3ac]">+${formatNumberID(item.credit)} SKP</span></div>
                </div>
                ${item.drive_url ? `<a href="${escapeHtml(item.drive_url)}" target="_blank" rel="noopener noreferrer" class="text-[10px] font-bold text-[#16b3ac] hover:underline shrink-0">Drive &rarr;</a>` : ''}
              </div>
              <div class="flex items-center gap-1.5">
                <button type="button" onclick="handleInlineDocVerify('${escapeHtml(docId)}', '${escapeHtml(item.doc_id)}', 'DONE')"
                  class="flex-1 py-1 px-2 rounded-lg bg-[#16b3ac] hover:bg-[#129993] text-white text-[10px] font-extrabold transition cursor-pointer">
                  &check; Setujui
                </button>
                <button type="button" onclick="handleInlineDocVerify('${escapeHtml(docId)}', '${escapeHtml(item.doc_id)}', 'REJECTED')"
                  class="py-1 px-2.5 rounded-lg bg-white hover:bg-rose-50 text-rose-700 border border-rose-200 text-[10px] font-bold transition cursor-pointer">
                  Tolak
                </button>
              </div>
            </div>
          `).join('');
        } else {
          pendingBox.classList.add('hidden');
          pendingList.innerHTML = '';
        }
      }

      const miniEl = document.getElementById('wsMiniTimeline');
      if (miniEl) {
        miniEl.innerHTML = entries.length === 0
          ? '<div class="text-slate-400 py-3 text-center">Belum ada catatan aktivitas SKP.</div>'
          : entries.slice(0, 3).map(e => `
              <div class="p-2 rounded-xl bg-slate-50 border border-slate-200/70 flex items-center justify-between gap-2">
                <div class="min-w-0">
                  <div class="font-bold text-slate-800 truncate">${escapeHtml(e.title)}</div>
                  <div class="text-[10px] text-slate-400">${escapeHtml(e.domain)} &bull; ${escapeHtml(e.date)}</div>
                </div>
                <span class="font-mono font-black ${e.status === 'DONE' ? 'text-[#16b3ac]' : 'text-amber-600'} shrink-0">+${formatNumberID(e.credit)}</span>
              </div>
            `).join('');
      }

      const peersEl = document.getElementById('wsPeersList');
      if (peersEl) {
        const sipHtml = sipApp
          ? `<div class="p-2 rounded-xl bg-emerald-50 border border-emerald-200/80 mb-2">
               <div class="text-[10px] font-black text-[#16b3ac]">Pengajuan SIP: ${escapeHtml(sipApp.code)}</div>
               <div class="text-[10px] text-slate-600">Tahap: <strong>${escapeHtml(sipApp.stage)}</strong> (${escapeHtml(sipApp.updated_at)})</div>
             </div>`
          : '';
        peersEl.innerHTML = sipHtml + (peers.length === 0
          ? '<div class="text-slate-400 py-2 text-center">Belum ada anggota lain di cabang yang sama.</div>'
          : peers.slice(0, 3).map(p => `
              <div onclick="selectWorkspaceDoctor('${escapeHtml(p.id)}')" class="p-2 rounded-xl bg-slate-50 hover:bg-emerald-50/50 border border-slate-200/70 flex items-center justify-between gap-2 cursor-pointer transition">
                <div class="min-w-0">
                  <div class="font-bold text-slate-800 truncate">${escapeHtml(p.name)}</div>
                  <div class="text-[10px] text-slate-400 truncate">${escapeHtml(p.hospital)}</div>
                </div>
                <span class="px-2 py-0.5 rounded-full text-[9px] font-bold ${p.status === 'COMPLETE' ? 'bg-emerald-50 text-[#16b3ac]' : 'bg-slate-200 text-slate-700'} shrink-0">${escapeHtml(p.status)}</span>
              </div>
            `).join(''));
      }

      const fullTimelineEl = document.getElementById('wsFullTimelineContainer');
      if (fullTimelineEl) {
        const entriesHtml = entries.length === 0
          ? '<div class="text-slate-400">Belum ada logbook SKP.</div>'
          : entries.map(e => `
              <div class="p-2.5 rounded-xl bg-slate-50 border border-slate-200/70 flex items-center justify-between gap-2">
                <div class="min-w-0">
                  <div class="font-bold text-slate-900 truncate">${escapeHtml(e.title)}</div>
                  <div class="text-[10px] text-slate-500">${escapeHtml(e.domain)} &bull; ${escapeHtml(e.date)} &bull; ${escapeHtml(e.status)}</div>
                </div>
                <span class="font-mono font-black text-[#16b3ac] shrink-0">+${formatNumberID(e.credit)} SKP</span>
              </div>
            `).join('');

        const docsHtml = docs.length === 0
          ? '<div class="text-slate-400">Belum ada berkas Google Drive terunggah.</div>'
          : docs.map(d => `
              <div class="p-2.5 rounded-xl bg-slate-50 border border-slate-200/70 flex items-center justify-between gap-2">
                <div class="min-w-0">
                  <div class="font-bold text-slate-900 truncate">${escapeHtml(d.file_name)}</div>
                  <div class="text-[10px] text-slate-500">Diunggah: ${escapeHtml(d.uploaded_at)} &bull; ${escapeHtml(d.sync_status)}</div>
                </div>
                <a href="${escapeHtml(d.drive_url)}" target="_blank" rel="noopener noreferrer" class="px-2.5 py-1 rounded-lg bg-white border border-slate-200 text-[#16b3ac] font-bold text-[10px] shrink-0 hover:bg-emerald-50">Drive &rarr;</a>
              </div>
            `).join('');

        fullTimelineEl.innerHTML = `
          <div class="space-y-2">
            <div class="font-black text-slate-700 uppercase text-[10px]">Logbook Kegiatan SKP (${entries.length})</div>
            ${entriesHtml}
          </div>
          <div class="space-y-2">
            <div class="font-black text-slate-700 uppercase text-[10px]">Repositori Berkas Cloud (${docs.length})</div>
            ${docsHtml}
          </div>
        `;
      }
    }

    function refreshSelectedWorkspace() {
      if (selectedDoctorId) {
        loadWorkspaceLazyData(selectedDoctorId, true);
        if (typeof showToast === 'function') showToast('Data dokter disegarkan dari database live.', 'info');
      }
    }

    function openSelectedDoctorFullDetail() {
      if (selectedDoctorId) openDoctorDetail(selectedDoctorId);
    }

    function openSelectedDoctorVerifyDocs() {
      if (selectedDoctorId) {
        window.location.href = '/doctor-detail?id=' + encodeURIComponent(selectedDoctorId) + '&tab=repository';
      }
    }

    function openSelectedDoctorVerifyModal() {
      if (selectedDoctorId) openDoctorDetailModal(selectedDoctorId);
    }

    function sendSelectedDoctorReminder(channel) {
      sendDoctorReminder(channel);
    }

    function renderDoctorTable(customList, resetPage = true) {
      if (resetPage) {
        doctorPagination.page = 1;
        workspaceVisibleCount = WORKSPACE_BATCH_SIZE;
        const wsContainer = document.getElementById('workspaceDoctorList');
        if (wsContainer) wsContainer.scrollTop = 0;
      }
      const allDoctors = customList || LIVE_DATABASE_DOCTORS || [];
      currentFilteredDoctors = allDoctors;
      doctorPagination.total = allDoctors.length;

      const totalPages = Math.max(1, Math.ceil(doctorPagination.total / doctorPagination.limit));
      if (doctorPagination.page > totalPages) doctorPagination.page = totalPages;
      if (doctorPagination.page < 1) doctorPagination.page = 1;

      const start = (doctorPagination.page - 1) * doctorPagination.limit;
      const end = Math.min(start + doctorPagination.limit, doctorPagination.total);
      const pageDoctors = allDoctors.slice(start, end);

      const headingTotalCount = document.getElementById('headingTotalCount');
      if (headingTotalCount) headingTotalCount.innerText = `${doctorPagination.total} Terdaftar`;

      // Pastikan selectedDoctorId selalu valid dalam daftar terfilter
      if (allDoctors.length > 0 && !allDoctors.some(d => d.id === selectedDoctorId)) {
        selectedDoctorId = allDoctors[0].id;
      }

      // Render Master-Detail Workspace View
      renderWorkspaceListOnly();
      renderSelectedDoctorCanvas();

      // Render Classic Table View & Mobile Cards
      const tbody = document.getElementById('doctorsDirectoryTableBody') || document.getElementById('doctorsTableBody');
      const mobileContainer = document.getElementById('doctorsDirectoryMobileCards');

      if (pageDoctors.length === 0) {
        if (tbody) {
          tbody.innerHTML = `
            <tr>
              <td colspan="10" class="py-14 px-4 text-center">
                <div class="flex flex-col items-center justify-center gap-2.5 max-w-sm mx-auto">
                  <div class="w-12 h-12 rounded-2xl bg-slate-50 border border-slate-200/80 text-slate-400 flex items-center justify-center shadow-2xs">
                    <span class="material-symbols-outlined text-2xl">person_off</span>
                  </div>
                  <div class="font-bold text-sm text-slate-800">Tidak Ada Data Dokter</div>
                  <p class="text-xs text-slate-500 leading-relaxed">Tidak ditemukan dokter yang sesuai dengan kriteria filter atau pencarian saat ini.</p>
                </div>
              </td>
            </tr>
          `;
        }
        if (mobileContainer) {
          mobileContainer.innerHTML = `<div class="py-8 px-4 text-center text-xs text-slate-500">Tidak Ada Data Dokter</div>`;
        }
      } else {
        if (tbody) {
          tbody.innerHTML = pageDoctors.map(d => {
            const stats = calculateDoctorStats(d);
            const pendingVal = stats.pendingCredits;
            const lastAct = stats.lastActivity;
            return `
              <tr class="hover:bg-slate-50/90 transition cursor-pointer" onclick="openDoctorDetail('${d.id}')">
                <td class="py-3 px-4">
                  <div class="font-bold text-slate-900 text-xs">${escapeHtml(d.name)}</div>
                  <div class="text-[10px] text-slate-400 font-mono mt-0.5 flex items-center gap-1.5">
                    <span>STR: ${escapeHtml(d.strNumber || '-')}</span>
                    <span class="text-slate-300">&bull;</span>
                    <span class="text-indigo-600 font-semibold font-sans">PIC: ${escapeHtml(d.assignedTo || 'Belum Ditentukan')}</span>
                  </div>
                </td>
                <td class="py-3 px-4">
                  <div class="text-xs font-semibold text-slate-800">${formatNumberID(stats.achieved)} <span class="text-slate-400 font-normal">/</span> ${formatNumberID(stats.target)}</div>
                </td>
                <td class="py-3 px-4">${pendingVal > 0 ? `<span class="text-amber-500 font-bold">${formatNumberID(pendingVal)}</span>` : `<span class="text-slate-400">—</span>`}</td>
                <td class="py-3 px-4 text-center">
                  <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[10px] font-black tracking-tight ${(d.currentYear || 5) >= 5 ? 'bg-purple-50 text-purple-700 border border-purple-200' : 'bg-sky-50 text-sky-700 border border-sky-200'}">
                    <span>Tahun ke-${d.currentYear || 5}</span>
                  </span>
                </td>
                <td class="py-3 px-4">${renderDomainCell(stats.pengabdian.achieved, stats.pengabdian.target)}</td>
                <td class="py-3 px-4">${renderDomainCell(stats.pelayanan.achieved, stats.pelayanan.target)}</td>
                <td class="py-3 px-4">${renderDomainCell(stats.pembelajaran.achieved, stats.pembelajaran.target)}</td>
                <td class="py-3 px-4 text-center">
                  <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[10px] font-bold ${stats.isComplete ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-rose-50 text-rose-700 border border-rose-200'}">
                    ${stats.isComplete ? 'Complete' : 'Incomplete'}
                  </span>
                </td>
                <td class="py-3 px-4 text-slate-600 text-xs">${escapeHtml(lastAct)}</td>
                <td class="py-3 px-4 text-center">
                  <button type="button" onclick="event.stopPropagation(); openDoctorDetail('${d.id}')" title="Detail Dokter" class="text-slate-400 hover:text-slate-700 font-extrabold text-base tracking-widest px-2 py-1 rounded hover:bg-slate-100 transition">&hellip;</button>
                </td>
              </tr>
            `;
          }).join('');
        }
        if (mobileContainer) {
          mobileContainer.innerHTML = pageDoctors.map(d => {
            const stats = calculateDoctorStats(d);
            return `
              <div onclick="openDoctorDetail('${d.id}')" class="p-3.5 rounded-xl bg-white border border-slate-200/90 shadow-2xs space-y-2 cursor-pointer">
                <div class="flex items-start justify-between gap-2">
                  <div>
                    <div class="font-bold text-slate-900 text-xs">${escapeHtml(d.name)}</div>
                    <div class="text-[10px] text-slate-400 font-mono">STR: ${escapeHtml(d.strNumber || '-')}</div>
                  </div>
                  <span class="px-2 py-0.5 rounded-full text-[10px] font-bold ${stats.isComplete ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-rose-50 text-rose-700 border border-rose-200'}">${stats.isComplete ? 'Complete' : 'Incomplete'}</span>
                </div>
                <div class="flex items-center justify-between text-xs pt-1 border-t border-slate-100">
                  <span class="font-bold text-slate-800">${formatNumberID(stats.achieved)} / ${formatNumberID(stats.target)} SKP</span>
                  <span class="text-emerald-700 font-bold">Detail &rarr;</span>
                </div>
              </div>
            `;
          }).join('');
        }
      }

      renderMedCredPaginationControls({
        containerId: 'doctorsDirectoryPagination',
        currentPage: doctorPagination.page,
        totalPages: totalPages,
        totalItems: doctorPagination.total,
        startIdx: doctorPagination.total === 0 ? 0 : start + 1,
        endIdx: end,
        itemLabel: `dokter (${doctorPagination.total} terdata nasional)`,
        onPageChangeFn: 'changeDoctorPage',
        onLimitChangeFn: 'setDoctorPageLimit',
        currentLimit: doctorPagination.limit,
        limits: [10, 25, 50, 200]
      });
    }

    let workspaceSortMode = 'priority';
    let activeWorkAgendaPreset = null;

    function getDoctorWorkPriority(d) {
      const stats = calculateDoctorStats(d);
      const pending = Number(d.pendingCredits || 0);
      const sipStat = d.sipStatus || 'AKTIF';
      const isUrgentCycle = !stats.isComplete && ((Number(d.currentYear || 1) >= 4) || stats.pct < 60);

      if (pending > 0) {
        return { score: 4000 + pending, label: `VERIFIKASI +${formatNumberID(pending)}`, cls: 'bg-amber-50 text-amber-800 border-amber-300' };
      }
      if (!stats.isComplete && (sipStat === 'EXPIRED' || sipStat === 'AKAN_HABIS')) {
        return { score: 3000 + (100 - stats.pct), label: 'SIP + SKP', cls: 'bg-sky-50 text-sky-800 border-sky-200' };
      }
      if (isUrgentCycle) {
        return { score: 2000 + (100 - stats.pct), label: 'FOLLOW-UP', cls: 'bg-rose-50 text-rose-700 border-rose-200' };
      }
      if (!stats.isComplete) {
        return { score: 1000 + (100 - stats.pct), label: 'PANTAU', cls: 'bg-slate-100 text-slate-700 border-slate-200' };
      }
      return { score: 0, label: 'SIAP SIP', cls: 'bg-emerald-50 text-[#16b3ac] border-emerald-200' };
    }

    function renderAdminWorkAgenda() {
      const all = LIVE_DATABASE_DOCTORS || [];
      let pendingCount = 0;
      let urgentCount = 0;
      let sipCount = 0;

      all.forEach(d => {
        const stats = calculateDoctorStats(d);
        if (Number(d.pendingCredits || 0) > 0) pendingCount++;
        if (!stats.isComplete && (Number(d.currentYear || 1) >= 4 || stats.pct < 60)) urgentCount++;
        if (d.sipStatus === 'EXPIRED' || d.sipStatus === 'AKAN_HABIS') sipCount++;
      });

      const elPend = document.getElementById('agendaPendingCount');
      const elUrg = document.getElementById('agendaUrgentCount');
      const elSip = document.getElementById('agendaSipCount');
      if (elPend) elPend.innerText = pendingCount;
      if (elUrg) elUrg.innerText = urgentCount;
      if (elSip) elSip.innerText = sipCount;

      const now = new Date();
      const eom = new Date(now.getFullYear(), now.getMonth() + 1, 0);
      const daysLeft = Math.max(0, Math.ceil((eom.getTime() - now.getTime()) / (1000 * 60 * 60 * 24)));
      const eomStr = eom.toLocaleDateString('id-ID', { day: 'numeric', month: 'short', year: 'numeric' });
      const titleEl = document.getElementById('agendaCutoffDaysTitle');
      const subEl = document.getElementById('agendaCutoffScheduleSub');
      if (titleEl) titleEl.innerText = daysLeft === 0 ? 'Hari Cutoff Bulanan!' : `${daysLeft} Hari ke Cutoff`;
      if (subEl) subEl.innerText = `${eomStr} (23:59) • WA H-7 & H-2`;

      document.querySelectorAll('.agenda-preset-card').forEach(btn => {
        const isActive = (btn.id === `agendaCard-${activeWorkAgendaPreset === 'sip_critical' ? 'sip' : activeWorkAgendaPreset}`);
        btn.classList.toggle('ring-2', isActive);
        btn.classList.toggle('ring-[#16b3ac]', isActive);
      });
    }

    function applyWorkAgendaPreset(preset) {
      if (activeWorkAgendaPreset === preset) {
        activeWorkAgendaPreset = null;
        resetDoctorFilters();
        return;
      }
      activeWorkAgendaPreset = preset;
      workspaceSortMode = 'priority';
      const sortBtn = document.getElementById('workspaceSortBtn');
      if (sortBtn) sortBtn.innerText = 'Urut: Prioritas';

      if (document.getElementById('statusFilter')) document.getElementById('statusFilter').value = 'ALL';
      if (document.getElementById('sipStatusFilter')) document.getElementById('sipStatusFilter').value = 'ALL';
      if (preset === 'pending') {
        setDoctorStatusPipeline('pending');
      } else if (preset === 'urgent') {
        setDoctorStatusPipeline('incomplete');
      } else if (preset === 'sip_critical') {
        currentPipelineFilter = 'all';
        applyDoctorFilters();
      }
      renderAdminWorkAgenda();
    }

    function toggleWorkspaceSort() {
      workspaceSortMode = workspaceSortMode === 'priority' ? 'name' : 'priority';
      const sortBtn = document.getElementById('workspaceSortBtn');
      if (sortBtn) {
        sortBtn.innerText = workspaceSortMode === 'priority' ? 'Urut: Prioritas' : 'Urut: Nama A–Z';
      }
      applyDoctorFilters();
    }

    async function handleInlineDocVerify(doctorId, docId, targetStatus) {
      let reason = '';
      if (targetStatus === 'REJECTED') {
        reason = window.prompt('Alasan penolakan berkas (opsional):', 'Berkas tidak terbaca / tidak sesuai ranah SKP') ?? '';
      }

      try {
        const res = await fetch(`/doctors/${encodeURIComponent(doctorId)}/documents/${encodeURIComponent(docId)}/status`, {
          method: 'POST',
          headers: {
            'Content-Type': 'application/json',
            'Accept': 'application/json',
            'X-CSRF-TOKEN': '{{ csrf_token() }}'
          },
          body: JSON.stringify({ status: targetStatus, reason })
        });
        const data = await res.json();
        if (!res.ok || !data.success) {
          if (typeof showToast === 'function') showToast(data.message || 'Gagal memperbarui verifikasi berkas.', 'error');
          return;
        }

        const doc = (LIVE_DATABASE_DOCTORS || []).find(d => d.id === doctorId);
        if (doc && data.data) {
          doc.achievedCredits = Number(data.data.totalCredits ?? doc.achievedCredits);
          doc.pelayananCredits = Number(data.data.pelayanan ?? doc.pelayananCredits);
          doc.pengabdianCredits = Number(data.data.pengabdian ?? doc.pengabdianCredits);
          doc.pembelajaranCredits = Number(data.data.pembelajaran ?? doc.pembelajaranCredits);
          doc.pendingCredits = Number(data.data.pendingCredits ?? 0);
          doc.status = data.data.doctorStatus || doc.status;
          doc.rawStatus = data.data.rawStatus || doc.rawStatus;
          doc.lastActivity = 'Baru saja diverifikasi';
        }
        delete workspaceCache[doctorId];
        renderAdminWorkAgenda();
        applyDoctorFilters();
        if (typeof showToast === 'function') showToast(data.message || 'Status berkas diperbarui!', 'success');
      } catch (err) {
        if (typeof showToast === 'function') showToast('Gagal menghubungi server verifikasi.', 'error');
      }
    }

    function applyDoctorFilters() {
      const q = (document.getElementById('searchDoctorInput') ? document.getElementById('searchDoctorInput').value : '').toLowerCase().trim();
      const picVal = document.getElementById('picFilter') ? document.getElementById('picFilter').value : 'ALL';
      const sipVal = document.getElementById('sipStatusFilter') ? document.getElementById('sipStatusFilter').value : 'ALL';
      const prov = document.getElementById('provinceFilter') ? document.getElementById('provinceFilter').value : 'ALL';
      const inst = document.getElementById('institutionFilter') ? document.getElementById('institutionFilter').value : 'ALL';
      const status = document.getElementById('statusFilter') ? document.getElementById('statusFilter').value : 'ALL';

      let list = [...(LIVE_DATABASE_DOCTORS || [])];

      if (activeWorkAgendaPreset === 'urgent') {
        list = list.filter(d => {
          const stats = calculateDoctorStats(d);
          return !stats.isComplete && (Number(d.currentYear || 1) >= 4 || stats.pct < 60);
        });
      } else if (activeWorkAgendaPreset === 'sip_critical') {
        list = list.filter(d => d.sipStatus === 'EXPIRED' || d.sipStatus === 'AKAN_HABIS');
      }

      if (currentPipelineFilter === 'complete') {
        list = list.filter(d => (d.status === 'Complete' || d.status === 'COMPLETE' || d.rawStatus === 'COMPLETE'));
      } else if (currentPipelineFilter === 'incomplete') {
        list = list.filter(d => (d.status !== 'Complete' && d.status !== 'COMPLETE' && d.rawStatus !== 'COMPLETE'));
      } else if (currentPipelineFilter === 'pending') {
        list = list.filter(d => Number(d.pendingCredits || 0) > 0);
      }

      if (q) {
        list = list.filter(d =>
          d.name.toLowerCase().includes(q) ||
          (d.pogiId && d.pogiId.toLowerCase().includes(q)) ||
          (d.strNumber && d.strNumber.toLowerCase().includes(q)) ||
          (d.nik && d.nik.includes(q)) ||
          (d.hospital && d.hospital.toLowerCase().includes(q)) ||
          (d.province && d.province.toLowerCase().includes(q)) ||
          (d.branch && d.branch.toLowerCase().includes(q)) ||
          (d.assignedTo && d.assignedTo.toLowerCase().includes(q))
        );
      }

      if (picVal && picVal !== 'ALL') {
        list = list.filter(d => (d.assignedPicId && d.assignedPicId === picVal) || (d.assignedTo && d.assignedTo === picVal));
      }

      if (sipVal && sipVal !== 'ALL') {
        list = list.filter(d => (d.sipStatus || 'AKTIF') === sipVal);
      }

      if (prov && prov !== 'ALL') {
        const provNorm = prov.trim().toLowerCase();
        list = list.filter(d => d.province && d.province.trim().toLowerCase() === provNorm);
      }

      if (inst && inst !== 'ALL') {
        list = list.filter(d => (d.hospital && d.hospital === inst) || (d.institution && d.institution === inst));
      }

      if (status && status !== 'ALL') {
        list = list.filter(d => {
          const isComp = (d.status === 'Complete' || d.status === 'COMPLETE' || d.rawStatus === 'COMPLETE');
          return status === 'Complete' ? isComp : !isComp;
        });
      }

      if (workspaceSortMode === 'priority') {
        list.sort((a, b) => {
          const diff = getDoctorWorkPriority(b).score - getDoctorWorkPriority(a).score;
          if (diff !== 0) return diff;
          return (a.name || '').localeCompare(b.name || '');
        });
      } else {
        list.sort((a, b) => (a.name || '').localeCompare(b.name || ''));
      }

      renderAdminWorkAgenda();
      renderDoctorTable(list, true);
    }

    function resetDoctorFilters() {
      activeWorkAgendaPreset = null;
      if (document.getElementById('searchDoctorInput')) document.getElementById('searchDoctorInput').value = '';
      if (document.getElementById('topGlobalSearchInput')) document.getElementById('topGlobalSearchInput').value = '';
      if (document.getElementById('picFilter')) document.getElementById('picFilter').value = 'ALL';
      if (document.getElementById('sipStatusFilter')) document.getElementById('sipStatusFilter').value = 'ALL';
      if (document.getElementById('institutionFilter')) document.getElementById('institutionFilter').value = 'ALL';
      if (document.getElementById('provinceFilter') && !document.getElementById('provinceFilter').disabled) {
        document.getElementById('provinceFilter').value = 'ALL';
      }
      if (document.getElementById('statusFilter')) document.getElementById('statusFilter').value = 'ALL';
      if (window.jQuery && $.fn.select2) {
        $('#picFilter, #sipStatusFilter, #statusFilter, #institutionFilter, #provinceFilter').trigger('change.select2');
      }
      setDoctorStatusPipeline('all');
    }

    function exportDoctorsPdf() {
      if (typeof window.PogiPdfExporter !== 'undefined' && typeof window.exportDoctorsPdf === 'function' && exportDoctorsPdf !== window.exportDoctorsPdf) {
        window.exportDoctorsPdf(currentFilteredDoctors);
      } else if (typeof PogiPdfExporter !== 'undefined') {
        const list = currentFilteredDoctors || LIVE_DATABASE_DOCTORS || [];
        PogiPdfExporter.printDocument({
          title: 'Direktori Kecukupan SKP Anggota POGI',
          subtitle: 'Standar 160 SKP / 5 Tahun (KMK 1111/2026)',
          orientation: 'landscape',
          columns: ['Nama Dokter', 'Cabang POGI', 'RS Jejaring', 'Capaian SKP', 'Pembelajaran', 'Pelayanan', 'Pengabdian', 'Status'],
          rows: list.map(d => [d.name, d.branch, d.hospital, `${d.achievedCredits} / ${d.targetCredits}`, d.pembelajaranCredits, d.pelayananCredits, d.pengabdianCredits, d.status]),
        });
      }
    }
    const exportDoctorsCsv = exportDoctorsPdf;

    function openDoctorDetail(docId) {
      window.location.href = '/doctor-detail?id=' + encodeURIComponent(docId);
    }

    function openDoctorDetailModal(docId) {
      activeDoctorId = docId;
      const d = (typeof LIVE_DATABASE_DOCTORS !== 'undefined' ? LIVE_DATABASE_DOCTORS.find(x => x.id === docId) : null);
      if (!d) return;

      const initials = d.initials || d.avatar || 'DR';
      const pel = Number(d.pelayananCredits || 0);
      const peng = Number(d.pengabdianCredits || 0);
      const pemb = Number(d.pembelajaranCredits || 0);
      const strNum = d.strNumber || d.nik || '-';

      const reg = window.ACTIVE_REGULATION_SETTINGS || {};
      const tgtPel = Number(d.targetPelayananCredits || reg.target_pelayanan_credits || 96.0);
      const tgtPeng = Number(d.targetPengabdianCredits || reg.target_pengabdian_credits || 3.2);
      const tgtPemb = Number(d.targetPembelajaranCredits || reg.target_pembelajaran_credits || 32.0);

      if (document.getElementById('modalAvatar')) document.getElementById('modalAvatar').innerText = initials;
      if (document.getElementById('modalDoctorName')) document.getElementById('modalDoctorName').innerText = d.name;
      if (document.getElementById('modalDoctorMeta')) document.getElementById('modalDoctorMeta').innerText = `${d.pogiId} • STR: ${strNum} • ${d.province}`;
      if (document.getElementById('modalPelayananScore')) document.getElementById('modalPelayananScore').innerText = `${pel} / ${tgtPel} SKP`;
      if (document.getElementById('modalPengabdianScore')) document.getElementById('modalPengabdianScore').innerText = `${peng} / ${tgtPeng} SKP`;
      if (document.getElementById('modalPembelajaranScore')) document.getElementById('modalPembelajaranScore').innerText = `${pemb} / ${tgtPemb} SKP`;

      const modal = document.getElementById('doctorDetailModal');
      if (modal) modal.classList.remove('hidden');
    }

    function closeDoctorModal() {
      document.getElementById('doctorDetailModal').classList.add('hidden');
    }

    function openDoctorRepositoryPage() {
      if (activeDoctorId) {
        window.location.href = '/doctor-detail?id=' + encodeURIComponent(activeDoctorId) + '&tab=repository';
      }
    }

    function openCertificatePreviewModal() {
      const modal = document.getElementById('certificateModal');
      if (modal) modal.classList.remove('hidden');
    }

    function closeCertificatePreviewModal() {
      const modal = document.getElementById('certificateModal');
      if (modal) modal.classList.add('hidden');
    }

    function approvePendingCredits() {
      if (!activeDoctorId) return;
      fetch(`/doctors/${activeDoctorId}/verify-credits`, {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'X-CSRF-TOKEN': '{{ csrf_token() }}',
          'Accept': 'application/json'
        },
        body: JSON.stringify({
          credit_amount: 4.5,
          domain: 'PEMBELAJARAN',
          description: 'Verifikasi Kredit SKP Pembelajaran'
        })
      })
      .then(res => res.json())
      .then(data => {
        if (data.success) {
          const doc = (LIVE_DATABASE_DOCTORS || []).find(d => d.id === activeDoctorId);
          if (doc) {
            doc.pendingCredits = 0;
            doc.pembelajaranCredits = (doc.pembelajaranCredits || 0) + 4.5;
            doc.achievedCredits = (doc.achievedCredits || 0) + 4.5;
            if (doc.achievedCredits >= (doc.targetCredits || 160)) {
              doc.status = 'Complete';
              doc.rawStatus = 'COMPLETE';
            }
            doc.lastActivity = 'Baru saja diverifikasi';
            renderDoctorTable(currentFilteredDoctors, false);
          }
          showToast('Kredit SKP Pembelajaran (+4.5 SKP) Berhasil Diverifikasi & Disimpan ke Database!', 'success');
        } else {
          showToast(data.message || 'Gagal memverifikasi kredit', 'error');
        }
        closeDoctorModal();
      })
      .catch(err => {
        showToast('Gagal menghubungi server verifikasi: ' + err.message, 'error');
        closeDoctorModal();
      });
    }

    async function sendDoctorReminder(channel) {
      const targetId = selectedDoctorId || activeDoctorId;
      const doc = (LIVE_DATABASE_DOCTORS || []).find(d => d.id === targetId);
      const ch = channel === 'wa' ? 'whatsapp' : 'email';
      const chLabel = channel === 'wa' ? 'WhatsApp' : 'Email';

      if (!doc) {
        if (typeof showToast === 'function') showToast('Pilih dokter terlebih dahulu.', 'warning');
        return;
      }

      const shortfall = Math.max(0, Number(doc.targetCredits || 160) - Number(doc.achievedCredits || 0)).toFixed(1);
      const msg = `Yth. ${doc.name} (${doc.branch || doc.province || 'POGI'}), pengingat kelengkapan 160 SKP POGI (kekurangan saat ini: ${shortfall} SKP). Mohon unggah berkas bukti kegiatan sebelum cutoff akhir bulan.`;

      if (!IS_OPERATIONAL_ADMIN) {
        if (channel === 'wa' && doc.phone && doc.phone !== '-') {
          const cleanPhone = String(doc.phone).replace(/[^0-9]/g, '');
          window.open(`https://wa.me/${cleanPhone}?text=${encodeURIComponent(msg)}`, '_blank', 'noopener,noreferrer');
        } else if (typeof showToast === 'function') {
          showToast(`Hanya Super Admin / Admin POGI yang dapat menjadwalkan antrean ${chLabel} otomatis.`, 'info');
        }
        return;
      }

      try {
        const res = await fetch('/dashboard/send-follow-up', {
          method: 'POST',
          headers: {
            'Content-Type': 'application/json',
            'Accept': 'application/json',
            'X-CSRF-TOKEN': '{{ csrf_token() }}'
          },
          body: JSON.stringify({
            doctor_id: doc.id,
            target: doc.branch || doc.province || 'all_incomplete',
            channels: [ch],
            message: msg
          })
        });
        const data = await res.json();
        if (res.ok && data.success) {
          if (typeof showToast === 'function') {
            showToast(`Follow-up ${chLabel} untuk ${doc.name} berhasil masuk antrean database!`, 'success');
          }
        } else {
          if (typeof showToast === 'function') showToast(data.message || `Gagal menjadwalkan pengingat ${chLabel}.`, 'error');
        }
      } catch (err) {
        if (typeof showToast === 'function') showToast('Gagal terhubung ke server untuk mengirim pengingat.', 'error');
      }
    }

    const exportDoctorData = exportDoctorsPdf;

    function openAddDoctorModal() {
      const modal = document.getElementById('addDoctorModal');
      if (modal) {
        modal.classList.remove('hidden');
        const bodyEl = document.getElementById('addDoctorModalBody');
        if (bodyEl) bodyEl.scrollTop = 0;
        if (window.jQuery && $.fn.select2) {
          $('#newDocProv, #newDocInstId, #newDocAssignedTo, #newDocStatus').trigger('change.select2');
        }
      }
    }

    function togglePasswordVisibility(inputId, btn) {
      const inp = document.getElementById(inputId);
      const ic = btn?.querySelector('.material-symbols-outlined');
      if (!inp) return;
      if (inp.type === 'password') {
        inp.type = 'text';
        if (ic) ic.textContent = 'visibility_off';
      } else {
        inp.type = 'password';
        if (ic) ic.textContent = 'visibility';
      }
    }

    function closeAddDoctorModal() {
      const modal = document.getElementById('addDoctorModal');
      if (modal) modal.classList.add('hidden');
    }

    function submitNewDoctorForm() {
      const name = (document.getElementById('newDocName')?.value || '').trim();
      const str = (document.getElementById('newDocStr')?.value || '').trim();
      let phone = (document.getElementById('newDocPhone')?.value || '').trim();
      const prov = document.getElementById('newDocProv')?.value || 'DKI Jakarta';
      const instSel = document.getElementById('newDocInstId') || document.getElementById('newDocInst');
      const inst = instSel ? (instSel.options?.[instSel.selectedIndex]?.text || instSel.value || '-') : '-';
      const email = (document.getElementById('newDocEmail')?.value || '').trim();
      const status = document.getElementById('newDocStatus')?.value || 'ACTIVE';
      const periodStart = (document.getElementById('newDocPeriodStart')?.value || '1 Jan 2026').trim();
      const periodEnd = (document.getElementById('newDocPeriodEnd')?.value || '31 Des 2030').trim();
      const lmsUser = (document.getElementById('newDocPlataranUser')?.value || document.getElementById('newDocLmsUsername')?.value || '').trim();
      const lmsPass = (document.getElementById('newDocPlataranPass')?.value || document.getElementById('newDocLmsPassword')?.value || '').trim();
      const assignedTo = (document.getElementById('newDocAssignedTo') ? document.getElementById('newDocAssignedTo').value : 'Anna');

      if (!name) {
        showToast('Mohon masukkan nama dokter!', 'error');
        return;
      }
      if (!email) {
        showToast('Mohon masukkan email dokter!', 'error');
        return;
      }

      if (phone.startsWith('0')) {
        phone = '+62' + phone.substring(1);
      } else if (phone && !phone.startsWith('+')) {
        phone = '+62' + phone;
      } else if (!phone) {
        phone = '+628123456789';
      }

      const initials = name.replace(/dr\.\s*|Sp\.OG|Sp\.PD|Prof\.|Dr\./gi, '').trim().split(' ').filter(c => /[A-Za-z]/.test(c)).slice(0, 2).map(w => w[0]).join('').toUpperCase() || 'DR';
      const yearMatch = periodEnd.match(/\d{4}/);
      const endYear = yearMatch ? yearMatch[0] : '2030';
      const periodLabel = `${periodStart} - ${periodEnd}`;

      const payload = {
        name,
        str,
        phone,
        province: prov,
        institution: inst,
        assigned_to: assignedTo,
        email,
        status,
        period_start: periodStart,
        period_end: periodEnd,
        plataran_sehat_username: lmsUser,
        plataran_sehat_password: lmsPass
      };

      fetch('/doctors', {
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
        if (data.success && data.doctor) {
          const created = data.doctor;
          const newDocItem = {
            id: created.id,
            pogiId: created.pogiId,
            name: created.name,
            initials,
            nik: created.nik || created.strNumber || str,
            strNumber: created.strNumber || str,
            sipNumber: created.sipNumber || '-',
            sipExpiry: '-',
            province: created.province || prov,
            hospital: created.hospital || inst,
            institution: created.hospital || inst,
            branch: created.branch || prov,
            phone,
            assignedTo: created.assignedTo || assignedTo,
            status: 'Incomplete',
            rawStatus: 'INCOMPLETE',
            lastActivity: 'Baru didaftarkan (Live Database)',
            periodLabel,
            currentYear: 1,
            currentYearLabel: 'Tahun ke-1',
            cyclePeriodLabel: new Date().getFullYear() + '–' + endYear,
            achievedCredits: 0,
            targetCredits: 160,
            pendingCredits: 0,
            q4Credits: 0,
            pelayananCredits: 0,
            pengabdianCredits: 0,
            pembelajaranCredits: 0,
            targetPelayananCredits: Number((window.ACTIVE_REGULATION_SETTINGS && window.ACTIVE_REGULATION_SETTINGS.target_pelayanan_credits) || 96),
            targetPengabdianCredits: Number((window.ACTIVE_REGULATION_SETTINGS && window.ACTIVE_REGULATION_SETTINGS.target_pengabdian_credits) || 3.2),
            targetPembelajaranCredits: Number((window.ACTIVE_REGULATION_SETTINGS && window.ACTIVE_REGULATION_SETTINGS.target_pembelajaran_credits) || 32),
            targetFlexibilityCredits: 0
          };

          if (typeof LIVE_DATABASE_DOCTORS !== 'undefined') {
            LIVE_DATABASE_DOCTORS.unshift(newDocItem);
          }

          selectedDoctorId = created.id;
          closeAddDoctorModal();
          applyDoctorFilters();
          showToast('Dokter baru ' + name + ' berhasil didaftarkan ke sistem & database!', 'success');
        } else {
          showToast(data.message || 'Gagal mendaftarkan dokter baru', 'error');
        }
      })
      .catch(err => {
        showToast('Gagal menghubungi server database: ' + (err.message || 'Terjadi kesalahan'), 'error');
      });
    }

    function openWaBlastModal() {
      const sel = document.getElementById('waBlastTargetSelect');
      if (sel && sel.options.length <= 2 && typeof LIVE_SERVER_PROVINCES !== 'undefined') {
        LIVE_SERVER_PROVINCES.forEach(p => {
          const pName = p.name || p;
          const opt = document.createElement('option');
          opt.value = pName;
          opt.textContent = 'Dokter Incomplete - ' + pName;
          sel.appendChild(opt);
        });
      }
      updateWaBlastRecipientCount();
      const modal = document.getElementById('waBlastModal');
      if (modal) modal.classList.remove('hidden');
    }

    function closeWaBlastModal() {
      const modal = document.getElementById('waBlastModal');
      if (modal) modal.classList.add('hidden');
    }

    function updateWaBlastRecipientCount() {
      const sel = document.getElementById('waBlastTargetSelect');
      const badge = document.getElementById('waBlastRecipientBadge');
      if (!sel || !badge) return;
      const val = sel.value;
      const allDocs = Array.isArray(LIVE_DATABASE_DOCTORS) ? LIVE_DATABASE_DOCTORS : [];
      const incompleteDocs = allDocs.filter(d => (d.status || '').toUpperCase() !== 'COMPLETE');
      if (val === 'all_incomplete') {
        badge.innerText = incompleteDocs.length + ' Dokter Incomplete';
      } else if (val === 'lowest_5') {
        badge.innerText = '5 Cabang Terendah';
      } else {
        const count = incompleteDocs.filter(d => (d.province || '').toLowerCase().includes(val.toLowerCase())).length;
        badge.innerText = count + ' Dokter Incomplete';
      }
    }

    async function submitWaBlast() {
      const target = document.getElementById('waBlastTargetSelect')?.value || 'all_incomplete';
      const message = document.getElementById('waBlastMessageInput')?.value?.trim() || '';
      if (!message) {
        showToast('Template pesan tidak boleh kosong.', 'warning');
        return;
      }
      const channels = [];
      if (document.getElementById('waBlastChWhatsapp')?.checked) channels.push('whatsapp');
      if (document.getElementById('waBlastChEmail')?.checked) channels.push('email');
      if (channels.length === 0) channels.push('whatsapp');

      const btn = document.getElementById('btnSubmitWaBlast');
      if (btn) { btn.disabled = true; btn.classList.add('opacity-60'); }

      try {
        const res = await fetch('/dashboard/send-follow-up', {
          method: 'POST',
          headers: {
            'Content-Type': 'application/json',
            'Accept': 'application/json',
            'X-CSRF-TOKEN': '{{ csrf_token() }}'
          },
          body: JSON.stringify({ target, channels, message })
        });
        const data = await res.json();
        if (res.ok && data.success) {
          closeWaBlastModal();
          showToast(data.message || 'Kampanye WA Blast berhasil dimasukkan ke antrean!', 'success');
        } else {
          showToast(data.message || 'Gagal mengirim kampanye WA Blast.', 'error');
        }
      } catch (err) {
        showToast('Gagal terhubung ke server untuk mengirim WA Blast.', 'error');
      } finally {
        if (btn) { btn.disabled = false; btn.classList.remove('opacity-60'); }
      }
    }
  </script>
@endsection
