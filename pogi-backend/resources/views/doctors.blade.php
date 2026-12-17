@extends('layouts.app')

@section('title', 'POGI SKP Tracker - Direktori Kecukupan SKP Anggota POGI')
@section('styles')
  <style>
    #workspaceLeftColumn:not(.hidden) {
      display: flex;
      flex-direction: column;
    }
    @media (min-width: 1024px) {
      #workspaceLeftColumn {
        position: sticky;
        top: 1rem;
        height: auto;
        max-height: min(calc(100vh - 120px), 780px);
      }
      #workspaceDoctorList {
        flex: 0 1 auto;
        min-height: 0;
        max-height: 440px;
        overflow-y: auto;
      }
    }
    .ws-subcard {
      background: rgba(255, 255, 255, 0.88);
      border: 1px solid rgba(203, 213, 225, 0.62);
      box-shadow: 0 1px 3px rgba(15, 23, 42, 0.03);
      border-radius: 1rem;
    }
    .ws-soft-well {
      background: rgba(241, 245, 249, 0.72);
      border: 1px solid rgba(226, 232, 240, 0.88);
      border-radius: 0.75rem;
    }
  </style>
@endsection
@section('content')
@php
  $authUser = Auth::user();
  $authRole = $authUser?->role instanceof \App\Domain\Entities\SystemRole
    ? $authUser->role->value
    : strtoupper((string) ($authUser?->role ?? ''));
  $authRoleLabel = match ($authRole) {
    'SUPER_ADMIN' => 'Super Admin',
    'ADMIN_POGI' => 'Admin POGI',
    'ADMIN_PUSAT' => 'Admin Pusat',
    'ADMIN_CABANG' => 'Admin Cabang',
    default => 'Admin POGI',
  };
  $isOperationalAdmin = \App\Support\Rbac::can(['btn.doctors.add', 'btn.doctors.wa_blast', 'btn.doctors.send_reminder', 'btn.doctors.consent_invite']);
  $canAddDoctor = \App\Support\Rbac::can('btn.doctors.add');
  $canWaBlast = \App\Support\Rbac::can('btn.doctors.wa_blast');
  $canUploadWorkspaceDoc = \App\Support\Rbac::can('btn.doctor_detail.upload_doc');
  $canSendReminder = \App\Support\Rbac::can('btn.doctors.send_reminder');
  $canSendConsentInvite = \App\Support\Rbac::can('btn.doctors.consent_invite');
  $canApprovePending = \App\Support\Rbac::can('btn.doctors.approve_pending');
  $canChangeDocStatus = \App\Support\Rbac::can('btn.doctor_detail.doc_status');
  $canVerifyCredits = \App\Support\Rbac::can(['btn.doctor_detail.verify_credits', 'btn.doctors.approve_pending']);
  $canAssignPic = \App\Support\Rbac::can('btn.doctors.pic_assign');
  $canVerifyConsent = \App\Support\Rbac::can('btn.doctor_detail.verify_consent');
  $canCreateSip = \App\Support\Rbac::can('btn.sip.create');
  $canAdvanceSip = \App\Support\Rbac::can('btn.sip.advance');
  $isCabangUser = $authUser?->isAdminCabang() ?? false;
  $hidePicDropdown = ($authRole === 'ADMIN_POGI');
  $defaultDoctorsView = ($authRole === 'ADMIN_POGI') ? 'workspace' : 'table';
  $canQuickAction = !in_array($authRole, ['ADMIN_PUSAT', 'ADMIN_CABANG', 'DOKTER'], true);
  $waGatewayConfigured = trim((string) config('services.whatsapp.gateway_url', '')) !== '';
  $reg = $regulationSettings ?? \App\Models\SkpRegulationSetting::getActiveSettings();
@endphp

  <!-- Main Body -->
  <div class="space-y-4 sm:space-y-5">

    <!-- Clean Executive Header + Workspace Actions -->
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-2 sm:gap-4">
      <div class="space-y-1 min-w-0">
        <h1 class="text-lg sm:text-2xl font-extrabold text-slate-900 tracking-tight leading-snug">
          Direktori Kecukupan SKP Anggota POGI
        </h1>
        <p class="hidden sm:block text-xs text-slate-600 max-w-2xl leading-relaxed">
          Pemantauan pemenuhan 160 SKP dan kesiapan masa berlaku SIP anggota.
        </p>
      </div>

      <div class="hidden sm:flex items-center gap-2 shrink-0 flex-wrap">
        <button type="button" onclick="triggerDoctorsPdfExport()" class="h-9 px-3.5 rounded-xl bg-white/90 border border-slate-200/90 hover:bg-white text-slate-700 text-xs font-bold transition inline-flex items-center gap-1.5 shadow-2xs cursor-pointer">
          <span class="material-symbols-outlined text-base text-[#0f766e]">picture_as_pdf</span>
          <span>PDF</span>
        </button>

        @if($canWaBlast)
          <button type="button" data-rbac="btn.doctors.wa_blast" onclick="openWaBlastModal()" id="btnWaBlastMassal" class="h-9 px-3.5 rounded-xl bg-[#0f766e] hover:bg-[#16b3ac] text-white text-xs font-bold transition inline-flex items-center gap-1.5 shadow-xs rbac-write rbac-operational cursor-pointer active:scale-95">
            <span class="material-symbols-outlined text-base">campaign</span>
            <span>WA Massal</span>
          </button>
        @endif
      </div>
    </div>

    <!-- QUIET CONTEXT STRIP (Hidden on mobile to keep search & list above the fold) -->
    <div class="hidden sm:flex neu-surface px-4 py-2.5 rounded-2xl sm:flex-row sm:items-center justify-between gap-2 text-xs">
      <div class="flex items-center gap-2.5 flex-wrap text-slate-700">
        <span class="px-2.5 py-0.5 rounded-lg bg-teal-50 text-[#0f766e] border border-teal-200/80 font-extrabold text-[11px]">{{ $authRoleLabel }}</span>
        <span class="font-bold text-slate-900">{{ $authUser?->full_name ?? 'Admin POGI' }}</span>
        <span class="text-slate-300 hidden sm:inline">&bull;</span>
        <span class="text-slate-600"><strong class="text-slate-900 tabular-nums"><span id="stripTotalDocsCount">{{ $metrics['total'] ?? 0 }}</span> Dokter Binaan</strong> (<span id="stripCompleteCount" class="tabular-nums">{{ $metrics['complete'] ?? 0 }}</span> Tuntas &bull; <span id="stripIncompleteCount" class="tabular-nums">{{ $metrics['incomplete'] ?? 0 }}</span> Belum Tuntas)</span>
      </div>
      <div class="flex items-center gap-2.5 text-[11px] font-semibold text-slate-600 shrink-0 px-3 py-1 rounded-xl bg-slate-100/80 border border-slate-200/70">
        <span>Aksi Hari Ini: <strong id="myActionsTodayCount" class="font-mono text-slate-900 tabular-nums">{{ $myWorkStats['actions_today'] ?? 0 }}</strong></span>
        <span class="text-slate-300">&bull;</span>
        <span>Bulan Ini: <strong id="myActionsMonthCount" class="font-mono text-slate-900 tabular-nums">{{ $myWorkStats['actions_this_month'] ?? 0 }}</strong></span>
      </div>
    </div>

    <!-- AGENDA KERJA HARIAN (Hidden on mobile, 2x2/4-col on desktop) -->
    <div id="adminWorkAgendaStrip" class="hidden sm:grid sm:grid-cols-2 xl:grid-cols-4 gap-3">
      <button type="button" onclick="applyWorkAgendaPreset('pending')" id="agendaCard-pending"
        class="agenda-preset-card neu-card-interactive text-left p-2.5 sm:p-3.5 rounded-xl sm:rounded-2xl flex items-center justify-between gap-2 sm:gap-3 cursor-pointer">
        <div class="min-w-0">
          <div class="text-[10px] sm:text-[11px] font-bold text-amber-700 flex items-center gap-1.5">
            <span class="w-1.5 h-1.5 rounded-full bg-amber-500 shrink-0"></span>
            <span class="truncate">Verifikasi Berkas</span>
          </div>
          <div class="text-xs sm:text-sm font-extrabold text-slate-900 mt-0.5 tabular-nums"><span id="agendaPendingCount">0</span> Menunggu</div>
          <div class="hidden sm:block text-[11px] text-slate-500 mt-0.5">Periksa &amp; sahkan bukti SKP</div>
        </div>
        <div class="hidden sm:flex w-9 h-9 rounded-xl text-amber-600 items-center justify-center shrink-0">
          <span class="material-symbols-outlined text-lg">fact_check</span>
        </div>
      </button>

      <button type="button" onclick="applyWorkAgendaPreset('urgent')" id="agendaCard-urgent"
        class="agenda-preset-card neu-card-interactive text-left p-2.5 sm:p-3.5 rounded-xl sm:rounded-2xl flex items-center justify-between gap-2 sm:gap-3 cursor-pointer">
        <div class="min-w-0">
          <div class="text-[10px] sm:text-[11px] font-bold text-rose-700 flex items-center gap-1.5">
            <span class="w-1.5 h-1.5 rounded-full bg-rose-500 shrink-0"></span>
            <span class="truncate">Prioritas Pendampingan</span>
          </div>
          <div class="text-xs sm:text-sm font-extrabold text-slate-900 mt-0.5 tabular-nums"><span id="agendaUrgentCount">0</span> Tindak Lanjut</div>
          <div class="hidden sm:block text-[11px] text-slate-500 mt-0.5">Capaian &lt; 60% / tahun 4–5</div>
        </div>
        <div class="hidden sm:flex w-9 h-9 rounded-xl text-rose-600 items-center justify-center shrink-0">
          <span class="material-symbols-outlined text-lg">notification_important</span>
        </div>
      </button>

      <button type="button" onclick="applyWorkAgendaPreset('sip_critical')" id="agendaCard-sip"
        class="agenda-preset-card neu-card-interactive text-left p-2.5 sm:p-3.5 rounded-xl sm:rounded-2xl flex items-center justify-between gap-2 sm:gap-3 cursor-pointer">
        <div class="min-w-0">
          <div class="text-[10px] sm:text-[11px] font-bold text-sky-700 flex items-center gap-1.5">
            <span class="w-1.5 h-1.5 rounded-full bg-sky-500 shrink-0"></span>
            <span class="truncate">Masa Berlaku SIP</span>
          </div>
          <div class="text-xs sm:text-sm font-extrabold text-slate-900 mt-0.5 tabular-nums"><span id="agendaSipCount">0</span> Segera Habis</div>
          <div class="hidden sm:block text-[11px] text-slate-500 mt-0.5">Sisa masa berlaku &le; 6 bulan</div>
        </div>
        <div class="hidden sm:flex w-9 h-9 rounded-xl text-sky-600 items-center justify-center shrink-0">
          <span class="material-symbols-outlined text-lg">verified_user</span>
        </div>
      </button>

      <div class="neu-card-interactive p-2.5 sm:p-3.5 rounded-xl sm:rounded-2xl flex items-center justify-between gap-2 sm:gap-3">
        <div class="min-w-0">
          <div class="text-[10px] sm:text-[11px] font-bold text-[#0f766e] flex items-center gap-1.5">
            <span class="w-1.5 h-1.5 rounded-full bg-[#16b3ac] shrink-0"></span>
            <span class="truncate">Batas Akhir Bulan</span>
          </div>
          <div id="agendaCutoffDaysTitle" class="text-xs sm:text-sm font-extrabold text-slate-900 mt-0.5 tabular-nums">Tutup Bulan</div>
          <div id="agendaCutoffScheduleSub" class="hidden sm:block text-[11px] text-slate-500 mt-0.5">Pengingat H-7 &amp; H-2</div>
        </div>
        <a href="{{ url('/sip') }}" aria-label="Buka Menu Pengurusan SIP" title="Buka Menu Pengurusan SIP" class="hidden sm:flex w-9 h-9 rounded-xl text-[#0f766e] hover:text-[#16b3ac] items-center justify-center shrink-0 transition">
          <span class="material-symbols-outlined text-lg">event_upcoming</span>
        </a>
      </div>
    </div>

    <!-- Filter & Search Toolbar (Ringkas & Terstruktur) -->
    <div class="neu-surface p-3 sm:p-4 rounded-2xl space-y-2.5">
      <div class="grid grid-cols-2 lg:grid-cols-12 gap-2.5 sm:gap-3 text-xs items-end">
        <!-- Search + Filter Toggle -->
        <div class="col-span-2 {{ $defaultDoctorsView === 'workspace' ? 'lg:col-span-12' : 'lg:col-span-6' }}">
          <label for="searchDoctorInput" class="block text-[11px] font-bold text-slate-700 mb-1.5">Cari Nama Dokter / Cabang / No POGI</label>
          <div class="flex items-center gap-2">
            <div class="relative flex-1 min-w-0">
              <span class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 z-10 text-slate-400 text-[15px] pointer-events-none">search</span>
              <input id="searchDoctorInput" onkeyup="applyDoctorFilters()" type="text" placeholder="Cari nama, NPA, STR, SIP, atau RS..." class="w-full h-[38px] pl-9 pr-3 bg-white/90 border border-slate-200/90 rounded-xl text-xs text-slate-800 placeholder:text-slate-400 focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#16b3ac]" />
            </div>
            @if($defaultDoctorsView === 'workspace')
              <button type="button" id="btnToggleDesktopFilters" onclick="toggleDesktopAdvancedFilters()" class="hidden sm:inline-flex h-[38px] px-3 rounded-xl bg-white border border-slate-200/90 hover:border-[#16b3ac] text-slate-700 font-bold items-center gap-1.5 shrink-0 cursor-pointer transition">
                <span class="material-symbols-outlined text-base text-[#0f766e]">tune</span>
                <span>Filter</span>
              </button>
            @endif
            <button type="button" onclick="openMobileFilterDrawer('doctorsFilterDrawer')" aria-label="Buka Filter"
              class="sm:hidden h-[38px] px-3 rounded-xl bg-white border border-slate-200/90 text-slate-700 font-bold inline-flex items-center gap-1.5 shrink-0 cursor-pointer">
              <span class="material-symbols-outlined text-base text-[#16b3ac]">tune</span>
              <span>Filter</span>
            </button>
            <button type="button" onclick="document.getElementById('doctorsMobileActionsDrawer')?.classList.remove('hidden')" aria-label="Opsi Anggota POGI"
              class="sm:hidden w-[38px] h-[38px] rounded-xl bg-white border border-slate-200/90 text-slate-700 inline-flex items-center justify-center shrink-0 cursor-pointer">
              <span class="material-symbols-outlined text-lg" aria-hidden="true">more_vert</span>
            </button>
          </div>
        </div>

        <div id="doctorsFilterDrawer" data-mobile-filter-drawer="Filter Dokter" class="hidden {{ $defaultDoctorsView === 'workspace' ? 'col-span-full' : 'sm:contents' }}">

        <!-- Status SIP Filter -->
        <div class="{{ $defaultDoctorsView === 'workspace' ? 'w-full' : 'lg:col-span-3' }}">
          <label for="sipStatusFilter" class="block text-[11px] font-bold text-slate-700 mb-1.5 whitespace-nowrap">Masa SIP</label>
          <select id="sipStatusFilter" onchange="applyDoctorFilters()" class="w-full h-[38px] px-3 bg-white/90 border border-slate-200/90 rounded-xl text-xs font-semibold text-slate-800">
            <option value="ALL" selected>Semua</option>
            <option value="AKTIF">Aktif (&gt; 6 Bln)</option>
            <option value="AKAN_HABIS">&le; 6 Bulan</option>
            <option value="EXPIRED">Kedaluwarsa</option>
          </select>
        </div>

        <!-- Status Filter -->
        <div class="{{ $defaultDoctorsView === 'workspace' ? 'w-full' : 'lg:col-span-3' }}">
          <label for="statusFilter" class="block text-[11px] font-bold text-slate-700 mb-1.5 whitespace-nowrap">Status SKP</label>
          <select id="statusFilter" onchange="applyDoctorFilters()" class="w-full h-[38px] px-3 bg-white/90 border border-slate-200/90 rounded-xl text-xs font-semibold text-slate-800">
            <option value="ALL">Semua Status</option>
            <option value="Complete">Tuntas</option>
            <option value="Incomplete">Belum Tuntas</option>
          </select>
        </div>

        <!-- PIC Pengelola Filter (Tersedia di DOM, disembunyikan secara visual untuk ADMIN_POGI karena sudah ter-scope) -->
        <div class="{{ $hidePicDropdown ? 'hidden ' : '' }}{{ $defaultDoctorsView === 'workspace' ? 'w-full' : 'lg:col-span-4' }}">
          <label for="picFilter" class="block text-[11px] font-bold text-slate-700 mb-1.5 whitespace-nowrap">Pengelola (PIC)</label>
          <select id="picFilter" onchange="applyDoctorFilters()" class="w-full h-[38px] px-3 bg-white/90 border border-slate-200/90 rounded-xl text-xs font-semibold text-slate-800">
            <option value="ALL" selected>Semua PIC</option>
            @foreach($adminPogiList ?? [] as $pic)
              <option value="{{ $pic->id }}">{{ $pic->full_name }}</option>
            @endforeach
          </select>
        </div>

        <!-- Institusi Filter -->
        <div class="{{ $defaultDoctorsView === 'workspace' ? 'w-full' : ($hidePicDropdown ? 'lg:col-span-6' : 'lg:col-span-4') }}">
          <label for="institutionFilter" class="block text-[11px] font-bold text-slate-700 mb-1.5 whitespace-nowrap">Rumah Sakit / Faskes</label>
          <select id="institutionFilter" onchange="applyDoctorFilters()" class="w-full h-[38px] px-3 bg-white/90 border border-slate-200/90 rounded-xl text-xs font-semibold text-slate-800">
            <option value="ALL">Semua Faskes</option>
            @if(!empty($institutions))
              @foreach($institutions as $inst)
                <option value="{{ $inst->id }}">{{ $inst->name }}</option>
              @endforeach
            @endif
          </select>
        </div>

        @if(!$isCabangUser)
        <!-- Provinsi Filter -->
        <div class="{{ $defaultDoctorsView === 'workspace' ? 'w-full' : ($hidePicDropdown ? 'lg:col-span-6' : 'lg:col-span-4') }}">
          <label for="provinceFilter" class="block text-[11px] font-bold text-slate-700 mb-1.5 whitespace-nowrap">Cabang POGI</label>
          <select id="provinceFilter" onchange="applyDoctorFilters()" class="w-full h-[38px] px-3 bg-white/90 border border-slate-200/90 rounded-xl text-xs font-semibold text-slate-800">
            <option value="ALL">Semua Cabang</option>
            @if(!empty($branches))
              @foreach($branches as $b)
                <option value="{{ $b->id }}">{{ $b->branch_name }}</option>
              @endforeach
            @elseif(!empty($provinces))
              @foreach($provinces as $p)
                <option value="{{ $p->id }}">{{ $p->name }}</option>
              @endforeach
            @endif
          </select>
        </div>
        @endif
        </div>
      </div>

      <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2.5 text-xs pt-2 border-t border-slate-200/60 text-slate-500">
        <!-- Minimalist Underline Pipeline Tabs (matching doctor-detail) -->
        <div class="border-b border-slate-200/80 w-full sm:w-auto min-w-0 max-w-full">
          <div class="flex items-center justify-between sm:justify-start gap-0.5 sm:gap-4 text-[10.5px] sm:text-xs font-bold w-full sm:w-auto min-w-0 max-w-full overflow-x-auto no-scrollbar -mb-px">
            <button type="button" id="pipe-tab-all" onclick="setDoctorStatusPipeline('all')" class="px-1 sm:px-3 py-2 border-b-2 border-[#16b3ac] text-[#0f766e] transition inline-flex items-center justify-center gap-1 sm:gap-1.5 cursor-pointer font-extrabold whitespace-nowrap shrink-0">
              <span class="hidden sm:inline-flex items-center shrink-0"><span class="material-symbols-outlined text-sm">groups</span></span>
              <span>Semua</span>
              <span id="pipe-count-all" class="min-w-[1.25rem] px-1.5 py-0.5 rounded-full inline-flex items-center justify-center tabular-nums text-[9.5px] sm:text-[10px] bg-emerald-100/80 border border-emerald-200/70 text-[#0f766e] font-black leading-none">{{ $metrics['total'] ?? 0 }}</span>
            </button>
            <button type="button" id="pipe-tab-incomplete" onclick="setDoctorStatusPipeline('incomplete')" class="px-1 sm:px-3 py-2 border-b-2 border-transparent text-slate-500 hover:text-slate-800 transition inline-flex items-center justify-center gap-1 sm:gap-1.5 cursor-pointer font-semibold whitespace-nowrap shrink-0">
              <span class="hidden sm:inline-flex items-center shrink-0"><span class="material-symbols-outlined text-sm">pending_actions</span></span>
              <span><span class="sm:hidden">Kurang</span><span class="hidden sm:inline">Belum Tuntas</span></span>
              <span id="pipe-count-incomplete" class="min-w-[1.25rem] px-1.5 py-0.5 rounded-full inline-flex items-center justify-center tabular-nums text-[9.5px] sm:text-[10px] bg-amber-100/80 border border-amber-200/70 text-amber-800 font-black leading-none">{{ $metrics['incomplete'] ?? 0 }}</span>
            </button>
            <button type="button" id="pipe-tab-complete" onclick="setDoctorStatusPipeline('complete')" class="px-1 sm:px-3 py-2 border-b-2 border-transparent text-slate-500 hover:text-slate-800 transition inline-flex items-center justify-center gap-1 sm:gap-1.5 cursor-pointer font-semibold whitespace-nowrap shrink-0">
              <span class="hidden sm:inline-flex items-center shrink-0"><span class="material-symbols-outlined text-sm">verified</span></span>
              <span>Tuntas</span>
              <span id="pipe-count-complete" class="min-w-[1.25rem] px-1.5 py-0.5 rounded-full inline-flex items-center justify-center tabular-nums text-[9.5px] sm:text-[10px] bg-emerald-100/80 border border-emerald-200/70 text-emerald-800 font-black leading-none">{{ $metrics['complete'] ?? 0 }}</span>
            </button>
            <button type="button" id="pipe-tab-pending" onclick="setDoctorStatusPipeline('pending')" class="px-1 sm:px-3 py-2 border-b-2 border-transparent text-slate-500 hover:text-slate-800 transition inline-flex items-center justify-center gap-1 sm:gap-1.5 cursor-pointer font-semibold whitespace-nowrap shrink-0">
              <span class="hidden sm:inline-flex items-center shrink-0"><span class="material-symbols-outlined text-sm">fact_check</span></span>
              <span><span class="sm:hidden">Verif</span><span class="hidden sm:inline">Verifikasi</span></span>
              <span id="pipe-count-pending" class="min-w-[1.25rem] px-1.5 py-0.5 rounded-full inline-flex items-center justify-center tabular-nums text-[9.5px] sm:text-[10px] bg-sky-100/80 border border-sky-200/70 text-sky-800 font-black leading-none">{{ $metrics['pending_review'] ?? 0 }}</span>
            </button>
          </div>
        </div>
        <button type="button" onclick="resetDoctorFilters()" class="self-end sm:self-auto text-[#0f766e] hover:text-[#16b3ac] font-bold hover:underline inline-flex items-center gap-1 cursor-pointer shrink-0">
          <span class="material-symbols-outlined text-sm">restart_alt</span>
          <span>Reset Filter</span>
        </button>
      </div>
    </div>

    <!-- ========================================================================= -->
    <!-- MODE 1 (DEFAULT): MASTER-DETAIL WORKSPACE (CALM GLASSMORPHIC SPLIT VIEW)  -->
    <!-- ========================================================================= -->
    <div id="doctorsWorkspaceMode" class="{{ $defaultDoctorsView !== 'workspace' ? 'hidden ' : '' }}grid grid-cols-1 lg:grid-cols-12 gap-4 sm:gap-5 items-start">

      <!-- LEFT COLUMN: DAFTAR ANGGOTA (HUGS CONTENT & STICKY ON SCROLL) -->
      <div id="workspaceLeftColumn" class="lg:col-span-4 rounded-3xl overflow-hidden flex flex-col">
        <div class="px-4 py-3.5 flex items-center justify-between gap-2 shrink-0">
          <div class="min-w-0">
            <div class="flex items-center gap-2 flex-wrap">
              <h2 class="text-sm font-extrabold text-slate-900 tracking-tight">Daftar Anggota</h2>
              <button type="button" id="workspaceSortBtn" onclick="toggleWorkspaceSort()" class="px-2.5 py-1 rounded-full bg-teal-50/75 hover:bg-teal-100/80 text-[#0f766e] border border-teal-300/60 text-[10.5px] font-bold transition cursor-pointer" title="Ubah urutan berdasarkan Prioritas atau Abjad Nama">
                Urut: Prioritas
              </button>
            </div>
            <p class="text-[11px] text-slate-500 mt-0.5 tabular-nums">
              Menampilkan <span id="workspaceRangeLabel" class="font-bold text-slate-800">0</span> dari <span id="workspaceTotalLabel" class="font-bold text-slate-800">0</span> anggota
            </p>
          </div>
          <div class="flex items-center gap-1.5 shrink-0">
            <button type="button" onclick="applyDoctorFilters()" aria-label="Muat ulang daftar anggota" title="Muat Ulang Daftar" class="w-9 h-9 rounded-xl bg-white/60 hover:bg-white border border-slate-200/80 text-slate-600 hover:text-[#0f766e] flex items-center justify-center transition cursor-pointer">
              <span class="material-symbols-outlined text-base">refresh</span>
            </button>
          </div>
        </div>

        <!-- Scrollable Worklist (Lazy-Loaded on Scroll) -->
        <div id="workspaceDoctorList" class="p-3 space-y-2.5 lg:overflow-y-auto">
          <!-- Rendered by JS -->
        </div>

        <!-- Compact Lazy-Load Footer Status -->
        <div id="workspacePagination" class="px-4 py-2.5 border-t border-slate-200/65 text-xs shrink-0"></div>
      </div>

      {{-- RIGHT COLUMN: ACTIVE DOCTOR MASTER-DETAIL CANVAS (Memakai Komponen Reusable drawer-bottom) --}}
      <x-drawer-bottom
        id="workspaceDetailPane"
        mode="responsive"
        backdrop-id="workspaceDetailBackdrop"
        header-id="mobileWorkspaceBackBar"
        body-id="workspaceDrawerBody"
        footer-id="mobileWorkspaceFooter"
        panel-class="lg:col-span-8 lg:flex flex-col"
        body-class="space-y-3"
        title="Detail Anggota"
        subtitle="Pendampingan & kelengkapan 160 SKP"
        icon="clinical_notes"
        close-action="closeMobileWorkspaceDetail()"
        close-aria-label="Tutup detail anggota"
      >

        <!-- Empty State (shown if 0 matches) -->
        <div id="workspaceEmptyState" class="hidden neu-surface rounded-3xl p-10 text-center space-y-3 lg:flex-1 flex flex-col items-center justify-center">
          <div class=" w-12 h-12 rounded-2xl text-slate-400 mx-auto flex items-center justify-center">
            <span class="material-symbols-outlined text-2xl">person_search</span>
          </div>
          <div class="font-extrabold text-sm text-slate-800">Tidak Ada Anggota yang Sesuai</div>
          <p class="text-xs text-slate-500 max-w-sm mx-auto">Sesuaikan kriteria pencarian atau atur ulang penyaring untuk menampilkan data anggota.</p>
          <button type="button" onclick="resetDoctorFilters()" class="px-4 py-2 rounded-xl bg-[#0f766e] hover:bg-[#16b3ac] text-white text-xs font-bold transition cursor-pointer">Atur Ulang</button>
        </div>

        <!-- Active Canvas -->
        <div id="workspaceActiveContent" class="lg:neu-surface rounded-2xl lg:rounded-3xl lg:overflow-hidden lg:flex-1 flex flex-col">

          <!-- COMPACT DOCTOR HEADER + 4-STEP WORKFLOW & NEXT ACTION GUIDE -->
          <div class="p-0 sm:p-6 space-y-4 flex-1">
            <div class="space-y-3.5">
              <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-3">
                <div class="flex items-start sm:items-center gap-3 min-w-0 flex-1">
                  <div id="wsAvatar" class="w-11 h-11 sm:w-12 sm:h-12 rounded-2xl bg-gradient-to-br from-[#16b3ac] to-[#0f766e] text-white font-extrabold text-sm sm:text-base flex items-center justify-center shadow-xs shrink-0 leading-none select-none">
                    DR
                  </div>
                  <div class="min-w-0 flex-1">
                    <div class="flex items-center gap-2 min-w-0 flex-wrap">
                      <h2 id="wsDoctorName" class="text-base sm:text-lg font-extrabold text-slate-900 tracking-tight break-words min-w-0">-</h2>
                      <span id="wsStatusBadge" class="px-2.5 py-0.5 rounded-full text-[10px] font-bold border whitespace-nowrap shrink-0">-</span>
                    </div>
                    <div class="flex items-center gap-x-2 gap-y-1 min-w-0 mt-1 text-[11px] text-slate-600 font-medium flex-wrap">
                      <span id="wsPogiId" class="font-mono font-bold text-slate-700 shrink-0">#POGI</span>
                      <span id="wsMetaBranch" class="font-semibold text-slate-700 break-words px-1.5 py-0.5 rounded-md bg-slate-100/80">-</span>
                      <span id="wsBottomHospital" class="text-slate-600 break-words">-</span>
                      <span class="inline-flex items-center gap-1 text-sky-900 font-semibold shrink-0 px-1.5 py-0.5 rounded-md bg-sky-50 border border-sky-200/60">
                        <span>PIC: <strong id="wsMetaPic" class="font-bold">-</strong></span>
                        @if($canAssignPic)
                          <button type="button" data-rbac="btn.doctors.pic_assign" onclick="openWsChangePicModal()" class="text-[11px] text-[#0f766e] hover:underline font-bold cursor-pointer">(Ganti)</button>
                        @endif
                      </span>
                    </div>
                  </div>
                </div>
                <div class="flex items-center justify-between sm:justify-end gap-2 flex-wrap w-full sm:w-auto">
                  <div class="ws-subcard flex items-center gap-2 px-2.5 sm:px-3 py-1.5 shrink-0">
                    <div>
                      <div id="wsGaugeLabel" class="text-[10px] font-semibold text-slate-500 leading-none">Target Thn Berjalan</div>
                      <div id="wsGaugeCredits" class="text-xs font-extrabold font-mono text-slate-900 mt-0.5 tabular-nums">0 / 32 SKP</div>
                    </div>
                    <div id="wsGaugePctBadge" class="px-2 py-0.5 rounded-lg font-mono font-extrabold text-xs tabular-nums border shrink-0">
                      0%
                    </div>
                  </div>
                  @if($canVerifyCredits)
                    <button type="button" id="wsHeaderBatchVerifyBtn" data-rbac="btn.doctor_detail.verify_credits" onclick="approveSelectedDoctorCredits()" class="hidden h-9 px-3 rounded-xl bg-amber-600 hover:bg-amber-700 text-white text-xs font-extrabold inline-flex items-center gap-1.5 shadow-2xs transition cursor-pointer shrink-0">
                      <span class="material-symbols-outlined text-sm">verified</span>
                      <span id="wsHeaderBatchVerifyLabel">Verifikasi Pending</span>
                    </button>
                  @endif
                </div>
              </div>

              <!-- 4-STEP INTERACTIVE WORKFLOW NAVIGATOR (NON-BLOCKING, FOKUS 1 LANGKAH SEKALIGUS) -->
              <div class="pt-3 border-t border-slate-200/70 space-y-2.5">
                <div class="flex items-center justify-between gap-2 flex-wrap">
                  <div class="flex items-center gap-1.5">
                    <span class="material-symbols-outlined text-base text-[#0f766e]">route</span>
                    <span class="text-xs font-extrabold text-slate-800">Pilih Langkah Pendampingan (Langkah 1 &rarr; 4)</span>
                  </div>
                  <span id="wsProcessSub" class="text-[11px] font-semibold text-[#0f766e] bg-teal-50/90 border border-teal-200/70 px-2.5 py-0.5 rounded-full">Siklus 5 Tahun</span>
                </div>
                <div id="wsProcessSteps" class="grid grid-cols-1 sm:grid-cols-2 2xl:grid-cols-4 gap-2 text-[11px]"></div>
              </div>
            </div>

            <!-- STEP-FOCUSED WORKSPACE (SATU LEVEL NAVIGASI: LANGKAH 1-4 TANPA SUB-TAB GANDA) -->
            <div id="wsTab-summary" class="space-y-4">

              <!-- LANGKAH 1 CANVAS: IZIN AKSES KEMENKES & STR -->
              <div id="wsStepCanvas-1" class="ws-subcard p-4 sm:p-5 space-y-4">
                <div class="flex items-start justify-between gap-3 flex-wrap border-b border-slate-200/70 pb-3">
                  <div class="flex items-start gap-2.5">
                    <span class="w-6 h-6 rounded-full bg-[#0f766e] text-white text-xs font-black flex items-center justify-center shrink-0 mt-0.5">1</span>
                    <div>
                      <h3 class="text-sm font-extrabold text-slate-900">Langkah 1: Verifikasi Surat Izin Akses ID Kemenkes</h3>
                      <p class="text-[11px] text-slate-600 mt-0.5">Pastikan dokter telah menandatangani surat persetujuan akses akun SATUSEHAT/Plataran Sehat dan PDF-nya sudah diperiksa.</p>
                    </div>
                  </div>
                  <span id="wsStep1BadgePill" class="px-2.5 py-0.5 rounded-full text-[10px] font-bold border shrink-0 bg-slate-100 text-slate-700 border-slate-200">Memuat...</span>
                </div>

                <div id="wsStep1FullConsentBox" class="p-4 rounded-2xl bg-slate-50 border border-slate-200/80 space-y-3 text-xs">
                  <div class="text-slate-500 text-center py-2">Memuat status surat pernyataan akses Kemenkes...</div>
                </div>

                <div class="ws-soft-well px-3.5 py-2.5 flex items-center justify-between gap-2 flex-wrap text-[11px]">
                  <div class="flex items-center gap-2 flex-wrap">
                    <span class="text-slate-500 font-semibold">Nomor STR Aktif:</span>
                    <strong id="wsStep1StrNumber" class="font-mono text-slate-900">-</strong>
                  </div>
                </div>

                <div id="wsInviteOtpPill" class="hidden px-3.5 py-2.5 rounded-xl bg-teal-50 border border-teal-200/80 text-[11px] font-semibold text-teal-900 flex items-center justify-between gap-2 flex-wrap">
                  <span>Tautan WA disalin ke clipboard &bull; Kode OTP 6 Digit:</span>
                  <code id="wsInviteOtpCode" class="font-mono text-sm font-extrabold tracking-widest text-slate-900 bg-white px-2.5 py-0.5 rounded-lg border border-teal-200">------</code>
                </div>

                <div class="flex items-center justify-end gap-2 pt-2 border-t border-slate-200/70">
                  <button type="button" onclick="setWorkspaceFocusStep(2)" class="w-full sm:w-auto min-h-[38px] py-2 px-4 rounded-xl bg-[#0f766e] hover:bg-[#16b3ac] text-white text-xs font-extrabold transition inline-flex items-center justify-center gap-1.5 cursor-pointer whitespace-nowrap">
                    <span><span class="sm:hidden">Lanjut Langkah 2: Berkas</span><span class="hidden sm:inline">Lanjut Langkah 2: Berkas &amp; Kelengkapan</span></span>
                    <span class="material-symbols-outlined text-sm shrink-0">arrow_forward</span>
                  </button>
                </div>
              </div>

              <!-- LANGKAH 2 CANVAS: VERIFIKASI BERKAS, MISSING DETECTOR & SATUSEHAT -->
              <div id="wsStepCanvas-2" class="hidden ws-subcard p-4 sm:p-5 space-y-4">
                <div class="flex items-start justify-between gap-3 flex-wrap border-b border-slate-200/70 pb-3">
                  <div class="flex items-start gap-2.5">
                    <span class="w-6 h-6 rounded-full bg-[#0f766e] text-white text-xs font-black flex items-center justify-center shrink-0 mt-0.5">2</span>
                    <div>
                      <h3 class="text-sm font-extrabold text-slate-900">Langkah 2: Cek SATUSEHAT, Kelengkapan &amp; Verifikasi Berkas</h3>
                      <p class="text-[11px] text-slate-600 mt-0.5">Periksa pembaruan di portal SATUSEHAT, lengkapi berkas wajib yang kosong, lalu sahkan berkas bukti yang masuk.</p>
                    </div>
                  </div>
                  <span id="wsInlinePendingBadge" class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-amber-50 text-amber-800 border border-amber-200/80 shrink-0">0 Berkas</span>
                </div>

                <!-- A. SATUSEHAT & Unggah Cepat -->
                <div class="ws-soft-well p-3 flex flex-col sm:flex-row sm:items-center justify-between gap-2.5 text-[11px]">
                  <div>
                    <div class="font-extrabold text-slate-800">A. Pemeriksaan Portal SATUSEHAT Kemenkes</div>
                    <div class="text-slate-500 mt-0.5">Pemeriksaan terakhir: <strong id="wsStep2KemenkesTime" class="text-slate-800">-</strong></div>
                  </div>
                  <div class="flex items-center gap-2 flex-wrap shrink-0">
                    <button type="button" onclick="trackAndOpenKemenkesForSelected()" class="h-8 px-3 rounded-xl bg-[#0f766e] hover:bg-[#16b3ac] text-white font-bold transition inline-flex items-center gap-1.5 cursor-pointer">
                      <span class="material-symbols-outlined text-sm">health_and_safety</span>
                      <span>Buka SATUSEHAT</span>
                    </button>
                    @if($canUploadWorkspaceDoc)
                    <button type="button" data-rbac="btn.doctor_detail.upload_doc" onclick="openQuickUploadModal()" class="h-8 px-3 rounded-xl bg-white hover:bg-slate-50 text-slate-700 border border-slate-200/90 font-bold transition inline-flex items-center gap-1.5 cursor-pointer rbac-write">
                      <span class="material-symbols-outlined text-sm text-[#0f766e]">upload_file</span>
                      <span>Unggah Bukti SKP</span>
                    </button>
                    @endif
                  </div>
                </div>

                <!-- B. Missing Document Detector Inline Summary -->
                <div class="space-y-2">
                  <div class="text-[11px] font-extrabold text-slate-800">B. Deteksi Kelengkapan Dokumen Wajib (KMK 1111/2026)</div>
                  <div id="wsStep2MissingSummaryBox" class="ws-soft-well p-3 text-[11px] space-y-2">Memuat deteksi kelengkapan dokumen...</div>
                </div>

                <!-- C. Antrean Berkas Pending -->
                <div class="space-y-2">
                  <div class="flex items-center justify-between text-[11px]">
                    <span class="font-extrabold text-slate-800">C. Antrean Berkas Menunggu Verifikasi</span>
                    <button type="button" onclick="openSelectedDoctorVerifyDocs()" class="text-[#0f766e] font-bold hover:underline cursor-pointer">Lihat Semua Berkas &amp; Logbook &rarr;</button>
                  </div>
                  <div id="wsInlinePendingEmpty" class="ws-soft-well px-3.5 py-2.5 text-[11px] text-slate-600">
                    Tidak ada berkas baru yang menunggu pengesahan saat ini.
                  </div>
                  <div id="wsInlinePendingBox" class="hidden space-y-2">
                    <div id="wsInlinePendingList" class="space-y-2"></div>
                  </div>
                </div>

                <div class="flex items-center justify-between gap-2 pt-2 border-t border-slate-200/70">
                  <button type="button" onclick="setWorkspaceFocusStep(1)" class="min-h-[38px] py-2 px-3 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold transition inline-flex items-center gap-1 cursor-pointer shrink-0 whitespace-nowrap">
                    <span class="material-symbols-outlined text-sm shrink-0">arrow_back</span>
                    <span>Langkah 1</span>
                  </button>
                  <button type="button" onclick="setWorkspaceFocusStep(3)" class="min-h-[38px] py-2 px-3.5 rounded-xl bg-[#0f766e] hover:bg-[#16b3ac] text-white text-xs font-extrabold transition inline-flex items-center justify-center gap-1.5 cursor-pointer whitespace-nowrap">
                    <span><span class="sm:hidden">Lanjut Langkah 3: Target SKP</span><span class="hidden sm:inline">Lanjut Langkah 3: Target Tahunan &amp; Pengingat</span></span>
                    <span class="material-symbols-outlined text-sm shrink-0">arrow_forward</span>
                  </button>
                </div>
              </div>

              <!-- LANGKAH 3 CANVAS: EVALUASI 3 RANAH & PENGIRIMAN PENGINGAT DOKTER -->
              <div id="wsStepCanvas-3" class="hidden ws-subcard p-4 sm:p-5 space-y-4">
                <div class="flex items-start justify-between gap-3 flex-wrap border-b border-slate-200/70 pb-3">
                  <div class="flex items-start gap-2.5">
                    <span class="w-6 h-6 rounded-full bg-[#0f766e] text-white text-xs font-black flex items-center justify-center shrink-0 mt-0.5">3</span>
                    <div>
                      <h3 class="text-sm font-extrabold text-slate-900">Langkah 3: Evaluasi Target Tahunan (3 Ranah) &amp; Pengingat</h3>
                      <p class="text-[11px] text-slate-600 mt-0.5">Pantau target bertahap per tahun (Pembelajaran, Pelayanan, Pengabdian) menuju total 160 SKP dalam 5 tahun.</p>
                    </div>
                  </div>
                  <span id="wsStep2StatusPill" class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-slate-100 text-slate-700 border border-slate-200 shrink-0">-</span>
                </div>

                <div id="wsStep2DomainPills" class="grid grid-cols-1 sm:grid-cols-3 gap-2.5 text-[11px]"></div>

                <div class="p-3 rounded-xl bg-teal-50/55 border border-teal-200/70 text-[11px] space-y-0.5">
                  <div id="wsStep2DeficitTitle" class="font-bold text-slate-900">-</div>
                  <div id="wsStep2DeficitDetail" class="text-slate-600 leading-relaxed">-</div>
                </div>

                <!-- Ritme Siklus 5 Tahun (Ringkas) -->
                <div class="space-y-1.5">
                  <div class="flex items-center justify-between text-[11px]">
                    <span class="font-extrabold text-slate-700">Ritme Pemenuhan Siklus 5 Tahun</span>
                    <span id="wsStep3ProrataSummary" class="text-[10px] font-semibold text-slate-500">-</span>
                  </div>
                  <div id="wsStep3YearMiniStrip" class="grid grid-cols-2 sm:grid-cols-5 gap-2 text-[10px]"></div>
                </div>

                <!-- Form Pengingat WA / Email -->
                <div class="space-y-2.5 pt-1">
                  <div class="flex items-center justify-between gap-2 flex-wrap text-[11px]">
                    <div class="flex items-center gap-2.5 flex-wrap text-slate-600">
                      <span class="inline-flex items-center gap-1 font-mono font-bold text-slate-800"><span class="material-symbols-outlined text-sm text-[#0f766e]">call</span><span id="wsCardPhone">-</span></span>
                      <span class="text-slate-300">&bull;</span>
                      <span class="inline-flex items-center gap-1"><span class="material-symbols-outlined text-sm text-slate-500">mail</span><span id="wsCardEmail">-</span></span>
                    </div>
                    <span id="wsStep3LastFollowup" class="px-2.5 py-0.5 rounded-full bg-slate-100 text-[10px] font-semibold text-slate-600 border border-slate-200/70">-</span>
                  </div>

                  <textarea id="wsQuickWaMessage" rows="3" aria-label="Pesan pengingat untuk dokter" class="w-full p-3 rounded-xl bg-white border border-slate-200/90 text-xs text-slate-800 leading-relaxed focus:outline-none focus:border-[#16b3ac] focus:ring-2 focus:ring-[#16b3ac]/20 resize-y"></textarea>

                  <div class="flex items-center gap-2 flex-wrap">
                    @if($canSendReminder)
                      <button type="button" data-rbac="btn.doctors.send_reminder" onclick="sendCustomDoctorFollowUp('wa')" class="h-8 px-4 rounded-xl bg-[#0f766e] hover:bg-[#16b3ac] text-white text-[11px] font-bold transition inline-flex items-center gap-1.5 cursor-pointer rbac-operational">
                        <span class="material-symbols-outlined text-sm">send</span>
                        <span>Kirim Pengingat WA</span>
                      </button>
                    @endif
                  </div>
                </div>

                <div class="flex items-center justify-between gap-2 pt-2 border-t border-slate-200/70">
                  <button type="button" onclick="setWorkspaceFocusStep(2)" class="min-h-[38px] py-2 px-3 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold transition inline-flex items-center gap-1 cursor-pointer shrink-0 whitespace-nowrap">
                    <span class="material-symbols-outlined text-sm shrink-0">arrow_back</span>
                    <span>Langkah 2</span>
                  </button>
                  <button type="button" onclick="setWorkspaceFocusStep(4)" class="min-h-[38px] py-2 px-3.5 rounded-xl bg-[#0f766e] hover:bg-[#16b3ac] text-white text-xs font-extrabold transition inline-flex items-center justify-center gap-1.5 cursor-pointer whitespace-nowrap">
                    <span><span class="sm:hidden">Lanjut Langkah 4: SIP</span><span class="hidden sm:inline">Lanjut Langkah 4: Rekomendasi SIP</span></span>
                    <span class="material-symbols-outlined text-sm shrink-0">arrow_forward</span>
                  </button>
                </div>
              </div>

              <!-- LANGKAH 4 CANVAS: REKOMENDASI & PROSES PENGAJUAN SIP (LINEAR WIZARD TRACKER) -->
              <div id="wsStepCanvas-4" class="hidden ws-subcard p-4 sm:p-5 space-y-4">
                <div class="flex items-start justify-between gap-3 flex-wrap border-b border-slate-200/70 pb-3">
                  <div class="flex items-start gap-2.5">
                    <span class="w-6 h-6 rounded-full bg-[#0f766e] text-white text-xs font-black flex items-center justify-center shrink-0 mt-0.5">4</span>
                    <div>
                      <h3 class="text-sm font-extrabold text-slate-900">Langkah 4: Kesiapan Rekomendasi &amp; Proses Pengajuan SIP</h3>
                      <p class="text-[11px] text-slate-600 mt-0.5">Alur sekuensial 5 tahap SIP: Pengajuan &rarr; Cek SKP 160 &rarr; Rekomendasi POGI &rarr; Dinkes/PTSP &rarr; SIP Terbit.</p>
                    </div>
                  </div>
                  <span id="wsStep4SipBadge" class="px-2.5 py-0.5 rounded-full text-[10px] font-bold border shrink-0">-</span>
                </div>

                <!-- 5-Stage Linear SIP Stepper -->
                <div id="wsStep4SipWizardBar" class="grid grid-cols-2 sm:grid-cols-5 gap-2 text-[10px]"></div>

                <!-- STR/SIP/PIC Summary -->
                <div class="ws-soft-well p-3.5 grid grid-cols-1 sm:grid-cols-2 md:grid-cols-4 gap-3 text-[11px]">
                  <div>
                    <span class="text-[10px] text-slate-500 block">Nomor SIP Saat Ini</span>
                    <span id="wsCardSip" class="font-mono font-bold text-slate-900">-</span>
                  </div>
                  <div>
                    <span class="text-[10px] text-slate-500 block">Berlaku Hingga</span>
                    <span id="wsCardSipExp" class="font-mono font-semibold text-slate-800">-</span>
                  </div>
                  <div>
                    <span class="text-[10px] text-slate-500 block">Status Ajuan SIP</span>
                    <span id="wsStep4SipStage" class="font-bold text-[#0f766e]">Belum ada</span>
                  </div>
                  <div>
                    <span class="text-[10px] text-slate-500 block">Pengelola (PIC)</span>
                    <strong id="wsCardPicName" class="font-bold text-slate-800">-</strong>
                  </div>
                </div>

                <!-- Dynamic Inline SIP Action Box (Ajukan / Proses Tahap Selanjutnya) -->
                <div id="wsStep4SipActionBox" class="p-3.5 rounded-2xl bg-slate-50 border border-slate-200/80 text-xs space-y-2.5"></div>

                <div class="flex items-center justify-between gap-2 pt-2 border-t border-slate-200/70 flex-wrap">
                  <button type="button" onclick="setWorkspaceFocusStep(3)" class="h-8 px-3 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-[11px] font-bold transition inline-flex items-center gap-1 cursor-pointer">
                    <span class="material-symbols-outlined text-sm">arrow_back</span>
                    <span>Langkah 3</span>
                  </button>
                  <a href="{{ url('/sip') }}" class="h-8 px-3.5 rounded-xl bg-teal-50 hover:bg-teal-100 text-[#0f766e] border border-teal-200 text-[11px] font-extrabold transition inline-flex items-center gap-1">
                    <span>Buka Konsol Pengurusan SIP</span>
                    <span class="material-symbols-outlined text-sm">open_in_new</span>
                  </a>
                </div>
              </div>

              <!-- COMPACT RECENT ACTIVITY LOG STRIP (Minimalist Underline Tabs, no inner scroll) -->
              <div class="ws-subcard p-3.5 sm:p-4 space-y-3 text-xs">
                <div class="flex items-center justify-between gap-2 border-b border-slate-200/80">
                  <div class="inline-flex items-center gap-3 text-[11px] sm:text-xs -mb-px">
                    <button type="button" id="wsFeedTabBtn-logs" onclick="switchWsMiniFeed('logs')" class="px-1.5 py-2 border-b-2 border-[#16b3ac] text-[#0f766e] font-extrabold cursor-pointer whitespace-nowrap">Riwayat Aksi</button>
                    <button type="button" id="wsFeedTabBtn-events" onclick="switchWsMiniFeed('events')" class="px-1.5 py-2 border-b-2 border-transparent text-slate-500 hover:text-slate-800 font-semibold cursor-pointer whitespace-nowrap">Kegiatan SKP</button>
                  </div>
                  <button type="button" id="wsMiniFeedViewAllBtn" onclick="openSelectedDoctorVerifyDocs()" class="hidden text-[11px] text-[#0f766e] font-bold hover:underline cursor-pointer shrink-0">Lihat Semua &rarr;</button>
                </div>
                <div id="wsAdminLogsList" class="space-y-2 text-[11px]">
                  <div class="text-slate-500 py-2 text-center">Memuat riwayat tindakan...</div>
                </div>
                <div id="wsMiniTimeline" class="hidden space-y-2 text-[11px]">
                  <div class="text-slate-500 py-2 text-center">Memuat catatan SKP...</div>
                </div>
              </div>

            </div>

          </div>
        </div>
      </x-drawer-bottom>
    </div>

    <!-- ========================================================================= -->
    <!-- MODE 2 (TOGGLEABLE): TABEL KLASIK DIREKTORI DOKTER                      -->
    <!-- ========================================================================= -->
    <div id="doctorsTableMode" class="{{ $defaultDoctorsView !== 'table' ? 'hidden ' : '' }}rounded-2xl bg-white border border-slate-200/90 shadow-2xs overflow-hidden">
      <div class="hidden md:block overflow-x-auto">
        <table class="w-full text-left text-xs">
          <thead class="bg-slate-50 border-b border-slate-200 text-slate-500 font-extrabold uppercase text-[10px]">
            <tr>
              <th class="py-3 px-2.5 xl:px-3" scope="col">Dokter</th>
              <th class="py-3 px-2.5" scope="col">Total SKP</th>
              <th class="py-3 px-2 text-center" scope="col">Pending</th>
              <th class="py-3 px-2 text-center" scope="col">Tahun</th>
              <th class="py-3 px-2" scope="col">Peng</th>
              <th class="py-3 px-2" scope="col">Pel</th>
              <th class="py-3 px-2" scope="col">Pemb</th>
              <th class="py-3 px-2 text-center" scope="col">Status</th>
              <th class="py-3 px-2.5" scope="col">Aktivitas</th>
              @if($canQuickAction)
              <th class="py-3 px-2 text-center" scope="col">Aksi</th>
              @endif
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



  <!-- Modal Pengingat WhatsApp Massal -->
  <x-modal 
    id="waBlastModal" 
    title="Pengingat WhatsApp Massal" 
    subtitle="Pengiriman pengingat pemenuhan standar 160 SKP kepada anggota POGI" 
    icon="campaign" 
    closeAction="closeWaBlastModal()"
  >
    <div class="space-y-4">
      <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200/80 shadow-2xs space-y-3">
        <div class="flex items-center justify-between gap-2">
          <label for="waBlastTargetSelect" class="font-extrabold text-slate-800 text-xs">1. Sasaran Penerima Pengingat</label>
          <span id="waBlastRecipientBadge" class="px-2.5 py-0.5 rounded-full bg-emerald-50 border border-emerald-200/80 text-[#16b3ac] font-black text-[11px] shadow-2xs">
            0 Dokter Dipilih
          </span>
        </div>
        <select id="waBlastTargetSelect" onchange="handleWaBlastTargetChange()" class="w-full px-3.5 py-2.5 bg-white border border-slate-200/90 rounded-xl text-xs font-bold text-slate-800 shadow-2xs transition hover:border-slate-300 focus:outline-none focus:border-[#16b3ac] focus:ring-3 focus:ring-[#16b3ac]/15">
          <option value="all_incomplete" selected>Semua Anggota Belum Terpenuhi (Nasional)</option>
          <option value="filtered_table">Mengikuti Filter Halaman Saat Ini</option>
          <option value="lowest_5">5 Cabang POGI dengan Kepatuhan Terendah</option>
        </select>

        <!-- Checklist Pilih Dokter Spesifik -->
        <div class="pt-2 border-t border-slate-200/80 space-y-2">
          <div class="flex items-center justify-between gap-2 flex-wrap">
            <span class="text-[11px] font-bold text-slate-700">Pilih Dokter Penerima (<span id="waBlastChecklistSummary">0 / 0</span>)</span>
            <div class="flex items-center gap-1.5">
              <button type="button" onclick="setAllWaBlastDoctors(true)" class="px-2.5 py-1 rounded-lg bg-white hover:bg-emerald-50 text-[#0f766e] border border-emerald-200 text-[10px] font-bold transition cursor-pointer">Pilih Semua</button>
              <button type="button" onclick="setAllWaBlastDoctors(false)" class="px-2.5 py-1 rounded-lg bg-white hover:bg-slate-100 text-slate-600 border border-slate-200 text-[10px] font-bold transition cursor-pointer">Kosongkan</button>
            </div>
          </div>
          <div class="relative">
            <span class="material-symbols-outlined absolute left-2.5 top-1/2 -translate-y-1/2 text-slate-400 text-sm">search</span>
            <input id="waBlastDoctorSearch" type="text" oninput="renderWaBlastDoctorChecklist()" placeholder="Cari nama dokter / cabang di daftar ini..." aria-label="Cari nama dokter di daftar WA Massal" class="w-full pl-8 pr-3 py-1.5 bg-white border border-slate-200/90 rounded-xl text-[11px] text-slate-800 focus:outline-none focus:border-[#16b3ac] focus:ring-2 focus:ring-[#16b3ac]/15" />
          </div>
          <div id="waBlastDoctorChecklist" class="space-y-1.5"></div>
        </div>
      </div>

      <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200/80 shadow-2xs space-y-2.5">
        <span class="font-extrabold text-slate-800 text-xs block">2. Saluran Pengiriman</span>
        <div class="flex flex-wrap gap-4">
          <label class="inline-flex items-center gap-2 font-bold text-slate-700 cursor-pointer">
            <input type="checkbox" id="waBlastChWhatsapp" checked class="w-4 h-4 rounded text-[#16b3ac] border-slate-300 focus:ring-[#16b3ac]" />
            <span>WhatsApp Resmi POGI</span>
          </label>
          <label class="inline-flex items-center gap-2 font-bold text-slate-700 cursor-pointer">
            <input type="checkbox" id="waBlastChEmail" class="w-4 h-4 rounded text-[#16b3ac] border-slate-300 focus:ring-[#16b3ac]" />
            <span>Surel Resmi POGI</span>
          </label>
        </div>
      </div>

      <div class="space-y-2">
        <label for="waBlastMessageInput" class="font-extrabold text-slate-800 text-xs block">3. Susunan Pesan Pengingat</label>
        <textarea id="waBlastMessageInput" rows="4" class="w-full p-3.5 bg-slate-50 border border-slate-200/90 rounded-xl text-xs font-medium text-slate-800 leading-relaxed shadow-2xs transition hover:border-slate-300 focus:bg-white focus:outline-none focus:border-[#16b3ac] focus:ring-3 focus:ring-[#16b3ac]/15">Dengan hormat [Nama Dokter] (Cabang [Cabang] - [Provinsi]), kami sampaikan pengingat agar segera melengkapi bukti kegiatan SKP (tautan Google Drive) pada portal PP POGI sebelum batas pelaporan akhir bulan.</textarea>
      </div>
    </div>

    <x-slot:footer>
      <button type="button" onclick="closeWaBlastModal()" class="px-3.5 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-xs transition cursor-pointer">Batal</button>
      <button type="button" id="btnSubmitWaBlast" onclick="submitWaBlast()" class="px-4 py-2 rounded-xl bg-[#16b3ac] hover:bg-[#129993] text-white font-extrabold text-xs transition shadow-xs flex items-center gap-1.5 cursor-pointer">
        <span class="material-symbols-outlined text-sm">send</span>
        <span>Jadwalkan Pengiriman</span>
      </button>
    </x-slot:footer>
  </x-modal>

  <!-- Modal Unggah Bukti SKP Dokter -->
  <x-modal
    id="quickUploadSkpModal"
    title="Unggah Bukti Kegiatan SKP"
    subtitle="Tambahkan sertifikat atau bukti kegiatan SKP ke portofolio anggota"
    icon="upload_file"
    maxWidth="max-w-lg"
    closeAction="closeQuickUploadModal()"
    formId="quickUploadSkpForm"
    formOnsubmit="submitQuickUploadForm(event)"
  >
    <div class="space-y-3 text-xs">
      <div class="p-3 rounded-xl bg-emerald-50 border border-emerald-200/80">
        <div class="text-[10px] font-bold uppercase text-emerald-800">Dokter Bersangkutan</div>
        <div id="quickUploadDoctorLabel" class="font-black text-slate-900 mt-0.5">-</div>
      </div>

      <div id="quickUploadContextBanner" class="hidden p-3 rounded-xl bg-amber-50 border border-amber-200 text-amber-950 flex items-center justify-between gap-2">
        <div class="min-w-0">
          <div class="text-[11px] font-extrabold text-amber-900 truncate">Melengkapi: <span id="quickUploadCtxName">-</span></div>
          <div class="text-[10px] text-amber-700">Kode: <span id="quickUploadCtxCode" class="font-mono font-bold">-</span> &bull; Ranah: <span id="quickUploadCtxDomain" class="font-bold">-</span></div>
        </div>
        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-100 text-amber-800 border border-amber-300 shrink-0">Susulan</span>
      </div>

      <div>
        <label for="quickUploadFilename" class="block font-bold text-slate-700 mb-1">Nama Kegiatan / Berkas Sertifikat (PDF)</label>
        <input id="quickUploadFilename" type="text" required placeholder="Contoh: Sertifikat_Workshop_USG_2026.pdf" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#16b3ac]" />
      </div>

      <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
        <div>
          <label for="quickUploadCategory" class="block font-bold text-slate-700 mb-1">Ranah KMK 1111/2026</label>
          <select id="quickUploadCategory" required class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs font-semibold focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#16b3ac]">
            <option value="Pembelajaran">1. Pembelajaran (20–40%)</option>
            <option value="Pelayanan">2. Pelayanan (60–80%)</option>
            <option value="Pengabdian">3. Pengabdian (2–10%)</option>
          </select>
        </div>
        <div>
          <label for="quickUploadSkpValue" class="block font-bold text-slate-700 mb-1">Jumlah Kredit SKP</label>
          <input id="quickUploadSkpValue" type="number" step="0.5" min="0" value="3.0" required class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs font-mono font-bold focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#16b3ac]" />
        </div>
      </div>

      <div>
        <label for="quickUploadDriveUrl" class="block font-bold text-slate-700 mb-1">Tautan Google Drive Bukti Fisik <span class="text-rose-600">*</span></label>
        <input id="quickUploadDriveUrl" type="url" required placeholder="https://drive.google.com/file/d/..." class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs font-mono focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#16b3ac]" />
      </div>

      <label class="flex items-center gap-2 pt-1 cursor-pointer select-none">
        <input id="quickUploadSubmitNow" type="checkbox" checked class="w-4 h-4 rounded text-[#16b3ac] border-slate-300 focus:ring-[#16b3ac]" />
        <span class="font-bold text-slate-700">Langsung ajukan untuk verifikasi</span>
      </label>
    </div>

    <x-slot:footer>
      <button type="button" onclick="closeQuickUploadModal()" class="px-3.5 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-xs cursor-pointer">Batal</button>
      <button type="submit" id="btnQuickUploadSubmit" class="px-4 py-2 rounded-xl bg-[#16b3ac] hover:bg-[#129993] text-white font-extrabold text-xs shadow-xs inline-flex items-center gap-1.5 cursor-pointer">
        <span class="material-symbols-outlined text-sm">cloud_upload</span>
        <span>Simpan Berkas</span>
      </button>
    </x-slot:footer>
  </x-modal>

  <!-- Mobile Backdrop for Quick Action Bottom Drawer -->
  <div id="doctorQuickActionBackdrop" onclick="closeDoctorQuickActionModal()" style="z-index: 10005;" class="hidden sm:hidden fixed inset-0 bg-slate-900/45 backdrop-blur-xs"></div>

  <!-- Quick Action Menu: Bottom Drawer on Mobile, Anchored Popover on Desktop -->
  <div
    id="doctorQuickActionModal"
    role="menu"
    aria-label="Menu aksi cepat anggota"
    style="z-index: 10010;"
    class="hidden fixed inset-x-0 bottom-0 sm:inset-auto z-[10050] w-full sm:w-[324px] max-w-full sm:max-w-[calc(100vw-24px)] max-h-[85vh] sm:max-h-[min(480px,calc(100vh-24px))] flex flex-col rounded-t-3xl sm:rounded-2xl bg-white/98 backdrop-blur-md border-t sm:border border-slate-200/90 shadow-2xl shadow-slate-900/20 ring-1 ring-slate-900/5 overflow-hidden">

    <!-- Mobile Drag Handle -->
    <div class="sm:hidden flex justify-center pt-2.5 pb-1 bg-slate-50/90 shrink-0">
      <span class="w-10 h-1 rounded-full bg-slate-300" aria-hidden="true"></span>
    </div>

    <!-- Compact Header -->
    <div class="px-4 sm:px-3.5 py-2.5 bg-slate-50/90 border-b border-slate-200/80 flex items-center justify-between gap-2.5 shrink-0">
      <div class="flex items-center gap-2.5 min-w-0">
        <div id="quickActionAvatar" class="w-8 h-8 rounded-xl bg-gradient-to-br from-[#16b3ac] to-[#0f766e] text-white text-xs font-extrabold flex items-center justify-center shrink-0">DR</div>
        <div class="min-w-0">
          <div id="quickActionDoctorName" class="text-xs font-extrabold text-slate-900 truncate">-</div>
          <div class="text-[10px] text-slate-500 flex items-center gap-1.5 truncate">
            <span id="quickActionDoctorMeta" class="truncate">-</span>
            <span>&bull;</span>
            <span id="quickActionSkpSummary" class="font-mono font-bold text-slate-700 shrink-0">0 / 160 SKP</span>
          </div>
        </div>
      </div>
      <div class="flex items-center gap-1.5 shrink-0">
        <span id="quickActionStatusBadge" class="px-2 py-0.5 rounded-full text-[10px] font-bold border shrink-0">Incomplete</span>
        <button type="button" onclick="closeDoctorQuickActionModal()" aria-label="Tutup menu aksi" class="sm:hidden w-8 h-8 rounded-lg text-slate-500 hover:text-slate-800 inline-flex items-center justify-center cursor-pointer">
          <span class="material-symbols-outlined text-lg" aria-hidden="true">close</span>
        </button>
      </div>
    </div>

    <!-- OTP Result Strip (Shown inline inside popover after generating invite) -->
    <div id="quickActionOtpResult" class="hidden mx-2.5 mt-2 p-2.5 rounded-xl bg-emerald-50 border border-emerald-200 text-xs space-y-1 shrink-0">
      <div class="flex items-center justify-between gap-2">
        <span class="text-[11px] font-extrabold text-emerald-900">Tautan &amp; OTP TTD Siap</span>
        <span id="quickActionOtpCode" class="px-2 py-0.5 rounded-md bg-white border border-emerald-300 font-mono text-[11px] font-black text-emerald-800 tracking-widest">-</span>
      </div>
      <div class="flex items-center gap-2">
        <a id="quickActionInviteLink" href="#" target="_blank" rel="noopener noreferrer" class="text-[11px] font-bold text-[#0f766e] hover:underline truncate flex-1">Buka Tautan TTD</a>
        <button type="button" onclick="copyQuickActionInviteUrl()" class="px-2 py-0.5 rounded-md bg-white border border-emerald-200 text-emerald-800 text-[10px] font-extrabold hover:bg-emerald-100 cursor-pointer shrink-0">Salin Link</button>
      </div>
    </div>

    <!-- Scrollable Popover Action Items -->
    <div class="p-1.5 space-y-0.5 overflow-y-auto text-xs">
      <button type="button" role="menuitem" onclick="quickActionOpenDetail()" class="w-full px-2.5 py-2 rounded-xl hover:bg-teal-50/75 text-slate-800 hover:text-[#0f766e] transition flex items-center gap-2.5 text-left cursor-pointer">
        <span class="w-7 h-7 rounded-lg bg-teal-50 text-[#0f766e] flex items-center justify-center shrink-0">
          <span class="material-symbols-outlined text-base">badge</span>
        </span>
        <div class="min-w-0 flex-1">
          <div class="font-bold text-xs leading-tight">Buka di Meja Kerja</div>
          <div class="text-[10px] text-slate-500 truncate">Langkah 1–4 pendampingan &amp; SIP</div>
        </div>
      </button>

      <button type="button" role="menuitem" onclick="quickActionVerifyModal()" class="w-full px-2.5 py-2 rounded-xl hover:bg-sky-50/75 text-slate-800 hover:text-sky-800 transition flex items-center gap-2.5 text-left cursor-pointer">
        <span class="w-7 h-7 rounded-lg bg-sky-50 text-sky-700 flex items-center justify-center shrink-0">
          <span class="material-symbols-outlined text-base">fact_check</span>
        </span>
        <div class="min-w-0 flex-1">
          <div class="font-bold text-xs leading-tight">Ringkasan &amp; Verifikasi SKP</div>
          <div class="text-[10px] text-slate-500 truncate">Cek 3 ranah &amp; sahkan berkas cepat</div>
        </div>
      </button>

      <button type="button" role="menuitem" onclick="quickActionSendReminder('wa')" class="w-full px-2.5 py-2 rounded-xl hover:bg-emerald-50/75 text-slate-800 hover:text-emerald-800 transition flex items-center gap-2.5 text-left cursor-pointer">
        <span class="w-7 h-7 rounded-lg bg-emerald-50 text-emerald-700 flex items-center justify-center shrink-0">
          <span class="material-symbols-outlined text-base">chat</span>
        </span>
        <div class="min-w-0 flex-1">
          <div class="font-bold text-xs leading-tight">Kirim WhatsApp Pengingat</div>
          <div class="text-[10px] text-slate-500 truncate">Catat tindak lanjut &amp; buka WhatsApp</div>
        </div>
      </button>

      @if($canSendConsentInvite)
      <button type="button" role="menuitem" id="btnQuickActionConsentInvite" data-rbac="btn.doctors.consent_invite" onclick="quickActionConsentInvite()" class="w-full px-2.5 py-2 rounded-xl hover:bg-amber-50/75 text-slate-800 hover:text-amber-900 transition flex items-center gap-2.5 text-left rbac-write rbac-operational cursor-pointer">
        <span class="w-7 h-7 rounded-lg bg-amber-50 text-amber-700 flex items-center justify-center shrink-0">
          <span class="material-symbols-outlined text-base">verified_user</span>
        </span>
        <div class="min-w-0 flex-1">
          <div class="font-bold text-xs leading-tight">Buat Tautan &amp; OTP TTD Kemenkes</div>
          <div class="text-[10px] text-slate-500 truncate">Tautan persetujuan &amp; OTP 6 digit</div>
        </div>
      </button>
      @endif

      @if($canUploadWorkspaceDoc)
      <button type="button" role="menuitem" data-rbac="btn.doctor_detail.upload_doc" onclick="quickActionOpenUpload()" class="w-full px-2.5 py-2 rounded-xl hover:bg-teal-50/75 text-slate-800 hover:text-[#0f766e] transition flex items-center gap-2.5 text-left rbac-write rbac-operational cursor-pointer">
        <span class="w-7 h-7 rounded-lg bg-teal-50 text-[#0f766e] flex items-center justify-center shrink-0">
          <span class="material-symbols-outlined text-base">upload_file</span>
        </span>
        <div class="min-w-0 flex-1">
          <div class="font-bold text-xs leading-tight">Unggah Bukti SKP Cepat</div>
          <div class="text-[10px] text-slate-500 truncate">Tambah sertifikat / Google Drive</div>
        </div>
      </button>
      @endif

      <button type="button" role="menuitem" onclick="quickActionOpenRepository()" class="w-full px-2.5 py-2 rounded-xl hover:bg-slate-100/90 text-slate-800 transition flex items-center gap-2.5 text-left cursor-pointer">
        <span class="w-7 h-7 rounded-lg bg-slate-100 text-slate-700 flex items-center justify-center shrink-0">
          <span class="material-symbols-outlined text-base">folder_open</span>
        </span>
        <div class="min-w-0 flex-1">
          <div class="font-bold text-xs leading-tight">Repositori Dokumen Cloud</div>
          <div class="text-[10px] text-slate-500 truncate">Tinjau &amp; ubah status dokumen</div>
        </div>
      </button>

      <button type="button" role="menuitem" onclick="quickActionSendReminder('email')" class="w-full px-2.5 py-2 rounded-xl hover:bg-slate-100/90 text-slate-800 transition flex items-center gap-2.5 text-left cursor-pointer">
        <span class="w-7 h-7 rounded-lg bg-slate-100 text-slate-700 flex items-center justify-center shrink-0">
          <span class="material-symbols-outlined text-base">mail</span>
        </span>
        <div class="min-w-0 flex-1">
          <div class="font-bold text-xs leading-tight">Kirim Email Pengingat SKP</div>
          <div class="text-[10px] text-slate-500 truncate">Notifikasi resmi via email</div>
        </div>
      </button>
    </div>
  </div>

  @if($canAssignPic)
  <!-- Modal Alihkan PIC Dokter dari Workspace -->
  <x-modal
    id="wsChangePicModal"
    title="Pengaturan Dokter Binaan"
    subtitle="Tentukan PIC Admin POGI untuk dokter ini"
    icon="assignment_ind"
    maxWidth="max-w-md"
    closeAction="closeWsChangePicModal()"
  >
    <div class="space-y-4 text-xs">
      <div class="p-3.5 rounded-2xl bg-slate-50 border border-slate-200/80 space-y-1.5">
        <div class="flex justify-between gap-2">
          <span class="text-slate-500">Nama Dokter:</span>
          <span id="wsChangePicDocName" class="font-bold text-slate-900 text-right">-</span>
        </div>
        <div class="flex justify-between gap-2">
          <span class="text-slate-500">PIC Saat Ini:</span>
          <span id="wsChangePicCurrent" class="font-bold text-emerald-800 bg-emerald-50 px-2 py-0.5 rounded border border-emerald-200">-</span>
        </div>
      </div>

      <div class="space-y-1.5">
        <label for="wsChangePicSelect" class="block font-bold text-slate-700">Pilih PIC Admin Baru</label>
        <select id="wsChangePicSelect" class="w-full p-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs font-semibold focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#16b3ac]">
          @foreach(($adminPogiList ?? []) as $adm)
            <option value="{{ $adm->id }}">{{ $adm->full_name }} (ADMIN_POGI)</option>
          @endforeach
        </select>
        <p class="text-[11px] text-slate-400">Pengalihan akan dicatat secara otomatis dalam log audit sistem.</p>
      </div>
    </div>

    <x-slot:footer>
      <button type="button" onclick="closeWsChangePicModal()" class="px-3.5 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold transition cursor-pointer">Batal</button>
      <button type="button" id="btnWsChangePicSave" onclick="submitWsChangePic()" class="px-4 py-2 rounded-xl bg-[#16b3ac] hover:bg-[#129993] text-white text-xs font-extrabold shadow-xs transition inline-flex items-center gap-1.5 cursor-pointer">
        <span class="material-symbols-outlined text-sm">check</span>
        <span>Simpan &amp; Alihkan</span>
      </button>
    </x-slot:footer>
  </x-modal>
  @endif

  <!-- Modal Pratinjau Dokumen PDF (Workspace) -->
  <x-fullscreen-doc-preview
    id="wsDocPreviewModal"
    title-id="wsPreviewDocTitle"
    badge-id="wsPreviewDocBadge"
    drive-btn-id="wsPreviewDocDriveBtn"
    sheet-id="wsPdfDocSheet"
    close-action="closeWsDocPreviewModal()"
  />

  <!-- Modal Pratinjau PDF & Verifikasi Surat Pernyataan Akses Kemenkes (Workspace) -->
  <x-fullscreen-pdf-preview
    id="wsConsentPdfPreviewModal"
    title="Pratinjau Surat Pernyataan Akses Kemenkes"
    subtitle-id="wsConsentPreviewMeta"
    subtitle-default="-"
    badge-id="wsConsentPreviewBadge"
    badge-default="Menunggu Verifikasi"
    frame-id="wsConsentPdfFrame"
    frame-title="Pratinjau PDF Surat Pernyataan Akses Kemenkes"
    download-action="downloadWsConsentPdf()"
    close-action="closeWsConsentPreviewModal()"
    close-aria-label="Tutup pratinjau consent"
  >
    @if($canVerifyConsent)
    <aside id="wsConsentVerifyAside" class="hidden w-full lg:w-[360px] xl:w-[390px] border-t lg:border-t-0 lg:border-l border-white/10 bg-white/95 backdrop-blur-md p-4 sm:p-5 flex-col justify-between gap-4 overflow-y-auto shrink-0" data-rbac="btn.doctor_detail.verify_consent">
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
          <label for="wsConsentVerifyNotesInput" class="block text-[11px] font-bold text-slate-700 mb-1.5">Catatan Verifikasi / Perbaikan (Opsional)</label>
          <textarea id="wsConsentVerifyNotesInput" rows="3" maxlength="500" placeholder="Contoh: Dokumen & tanda tangan sesuai..." class="w-full px-3 py-2 text-xs rounded-xl border border-slate-300 bg-white text-slate-800 focus:outline-none focus:ring-2 focus:ring-[#16b3ac]/30 focus:border-[#16b3ac] resize-none"></textarea>
        </div>
      </div>
      <div class="space-y-2 pt-3 border-t border-slate-200/80">
        <button type="button" id="btnWsConsentVerified" onclick="verifyWsDoctorConsent('VERIFIED')" class="w-full h-10 px-4 rounded-xl bg-[#0f766e] hover:bg-[#16b3ac] text-white text-xs font-extrabold shadow-xs transition inline-flex items-center justify-center gap-1.5 cursor-pointer">
          <span class="material-symbols-outlined text-base" aria-hidden="true">verified</span>
          <span>Konfirmasi &amp; Verifikasi Benar</span>
        </button>
        <button type="button" id="btnWsConsentRevision" onclick="verifyWsDoctorConsent('REVISION_REQUIRED')" class="w-full h-9 px-3.5 rounded-xl bg-rose-50 hover:bg-rose-100 text-rose-800 border border-rose-200 text-xs font-bold transition inline-flex items-center justify-center gap-1.5 cursor-pointer">
          <span class="material-symbols-outlined text-base" aria-hidden="true">edit_note</span>
          <span>Minta Perbaikan</span>
        </button>
      </div>
    </aside>
    @endif
  </x-fullscreen-pdf-preview>

  <!-- Modal Logbook Kegiatan & Repositori Berkas Lengkap (In-Page, Tanpa Redirect) -->
  <x-modal
    id="wsAllDocsLogbookModal"
    title="Logbook Kegiatan & Repositori Berkas"
    subtitle="-"
    titleId="wsAllDocsTitle"
    subtitleId="wsAllDocsSubtitle"
    icon="folder_open"
    maxWidth="max-w-4xl"
    closeAction="closeWsAllDocsModal()"
  >
    <div class="space-y-4">
      <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2.5 bg-slate-50 p-3 rounded-2xl border border-slate-200/80 text-xs">
        <div class="flex items-center gap-2 flex-1 flex-wrap">
          <div class="relative flex-1 min-w-[180px]">
            <span class="material-symbols-outlined text-sm text-slate-400 absolute left-2.5 top-1/2 -translate-y-1/2">search</span>
            <input id="wsModalSearchInput" type="text" oninput="renderWsAllDocsModalBody()" placeholder="Cari kegiatan atau nama berkas..." class="w-full h-8 pl-8 pr-3 rounded-xl bg-white border border-slate-200 text-xs text-slate-800 focus:outline-none focus:border-[#16b3ac]" />
          </div>
          <select id="wsModalDomainFilter" onchange="renderWsAllDocsModalBody()" aria-label="Filter ranah pada modal" class="h-8 px-2.5 rounded-xl bg-white border border-slate-200 text-xs font-semibold text-slate-700 focus:outline-none focus:border-[#16b3ac]">
            <option value="">Semua Ranah</option>
            <option value="Pembelajaran">Pembelajaran</option>
            <option value="Pelayanan">Pelayanan</option>
            <option value="Pengabdian">Pengabdian</option>
          </select>
        </div>
      </div>

      <div id="wsAllDocsModalBody" class="grid grid-cols-1 lg:grid-cols-2 gap-4 text-xs">
        <div class="col-span-full py-6 text-center text-slate-400">Memuat logbook &amp; berkas...</div>
      </div>
    </div>

    <x-slot:footer>
      <button type="button" onclick="closeWsAllDocsModal()" class="px-4 py-2 rounded-xl bg-[#16b3ac] hover:bg-[#129993] text-white text-xs font-extrabold transition cursor-pointer">Tutup</button>
    </x-slot:footer>
  </x-modal>
@endsection

@section('scripts')
  <script src="{{ \App\Support\AssetUrl::versioned('js/vendor/jspdf.umd.min.js') }}"></script>
  <script src="{{ \App\Support\AssetUrl::versioned('js/pdf_exporter.js') }}"></script>
  <script src="{{ \App\Support\AssetUrl::versioned('js/kemenkes_consent_pdf.js') }}"></script>
  <script>
    function escapeHtml(str) {
      return window.pogiEscapeHtml(str);
    }

    // Delegated Shared Pagination Component
    function renderMedCredPaginationControls(opts) {
      return window.pogiRenderPagination({ ...opts, compact: true });
    }

    @php
      $defaultServerPagination = $serverPagination ?? [
        'enabled' => false,
        'total' => count($doctors ?? []),
        'loaded' => count($doctors ?? []),
        'per_page' => 50,
        'api_url' => route('api.doctors.index'),
      ];
    @endphp
    const LIVE_DATABASE_DOCTORS = @json($doctors ?? []);
    const POGI_SERVER_PAGINATION = @json($defaultServerPagination);
    const LIVE_SERVER_PROVINCES = @json($provinces ?? []);
    const LIVE_SERVER_INSTITUTIONS = @json($institutions ?? []);
    const ACTIVE_REGULATION_SETTINGS = @json($regulationSettings ?? $activeRegulationSettings ?? null);
    window.LIVE_DATABASE_DOCTORS = LIVE_DATABASE_DOCTORS;
    window.LIVE_SERVER_DOCTORS = LIVE_DATABASE_DOCTORS;
    window.LIVE_SERVER_PROVINCES = LIVE_SERVER_PROVINCES;
    window.LIVE_SERVER_INSTITUTIONS = LIVE_SERVER_INSTITUTIONS;
    window.ACTIVE_REGULATION_SETTINGS = ACTIVE_REGULATION_SETTINGS;

    let activeDoctorId = null;
    let selectedDoctorId = (LIVE_DATABASE_DOCTORS[0] && LIVE_DATABASE_DOCTORS[0].id) || null;
    const DEFAULT_DOCTORS_VIEW = @json($defaultDoctorsView);
    let workspaceMode = DEFAULT_DOCTORS_VIEW;
    window.__POGI_DOCTORS_CONFIG__ = {
      csrfToken: @json(csrf_token()),
      sipApplicationsUrl: @json(url('/sip/applications'))
    };
    const IS_OPERATIONAL_ADMIN = @json($isOperationalAdmin);
    const WA_GATEWAY_CONFIGURED = @json($waGatewayConfigured);
    const CAN_APPROVE_PENDING = @json($canApprovePending);
    const CAN_SEND_CONSENT_INVITE = @json($canSendConsentInvite);
    const CAN_UPLOAD_WORKSPACE_DOC = @json($canUploadWorkspaceDoc);
    const CAN_CHANGE_DOC_STATUS = @json($canChangeDocStatus);
    const CAN_VERIFY_CREDITS = @json($canVerifyCredits);
    const CAN_ASSIGN_PIC = @json($canAssignPic);
    const CAN_VERIFY_CONSENT = @json($canVerifyConsent);
    const CAN_CREATE_SIP = @json($canCreateSip);
    const CAN_ADVANCE_SIP = @json($canAdvanceSip);
    const CAN_QUICK_ACTION = @json($canQuickAction);
  </script>

  <x-drawer-bottom
    id="doctorsMobileActionsDrawer"
    heading-tag="h3"
    title="Opsi Anggota POGI"
    subtitle="Ekspor laporan & pengiriman pesan massal"
    icon="more_vert"
    max-width="max-w-md"
    close-action="document.getElementById('doctorsMobileActionsDrawer')?.classList.add('hidden')"
    close-aria-label="Tutup Opsi"
    body-class="p-4 space-y-2.5"
  >
    <button type="button" onclick="document.getElementById('doctorsMobileActionsDrawer')?.classList.add('hidden'); triggerDoctorsPdfExport()"
      class="w-full p-3.5 rounded-2xl bg-white border border-slate-200/90 hover:border-[#16b3ac] hover:bg-emerald-50/40 transition flex items-center gap-3.5 text-left cursor-pointer active:scale-[0.99]">
      <div class="w-10 h-10 rounded-xl bg-teal-50 border border-teal-200/70 text-[#0f766e] flex items-center justify-center shrink-0">
        <span class="material-symbols-outlined text-xl" aria-hidden="true">picture_as_pdf</span>
      </div>
      <div class="min-w-0 flex-1">
        <div class="text-sm font-extrabold text-slate-900">Ekspor Laporan PDF</div>
        <div class="text-[11px] text-slate-500 mt-0.5">Unduh rekapitulasi kecukupan SKP anggota POGI</div>
      </div>
      <span class="material-symbols-outlined text-slate-400 text-lg shrink-0" aria-hidden="true">chevron_right</span>
    </button>
    @if($canWaBlast)
    <button type="button" data-rbac="btn.doctors.wa_blast" onclick="document.getElementById('doctorsMobileActionsDrawer')?.classList.add('hidden'); openWaBlastModal()"
      class="w-full p-3.5 rounded-2xl bg-white border border-slate-200/90 hover:border-[#16b3ac] hover:bg-emerald-50/40 transition flex items-center gap-3.5 text-left cursor-pointer active:scale-[0.99]">
      <div class="w-10 h-10 rounded-xl bg-emerald-50 border border-emerald-200/70 text-emerald-700 flex items-center justify-center shrink-0">
        <span class="material-symbols-outlined text-xl" aria-hidden="true">campaign</span>
      </div>
      <div class="min-w-0 flex-1">
        <div class="text-sm font-extrabold text-slate-900">Kirim WA Massal</div>
        <div class="text-[11px] text-slate-500 mt-0.5">Kirim pengingat SKP &amp; SIP ke dokter binaan</div>
      </div>
      <span class="material-symbols-outlined text-slate-400 text-lg shrink-0" aria-hidden="true">chevron_right</span>
    </button>
    @endif
  </x-drawer-bottom>

  <script src="{{ \App\Support\AssetUrl::versioned('js/pages/doctors.min.js') }}"></script>
@endsection
