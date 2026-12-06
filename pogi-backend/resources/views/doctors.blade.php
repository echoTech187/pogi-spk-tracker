@extends('layouts.app')

@section('title', 'POGI SKP Tracker - Direktori Kecukupan SKP Anggota POGI')
@section('styles')
  <style>
    #workspaceLeftColumn {
      display: flex;
      flex-direction: column;
    }
    #workspaceDoctorList {
      max-height: 440px;
      overflow-y: auto;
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
  $isCabangUser = $authUser?->isAdminCabang() ?? false;
  $hidePicDropdown = ($authRole === 'ADMIN_POGI');
  $defaultDoctorsView = ($authRole === 'ADMIN_POGI') ? 'workspace' : 'table';
  $reg = $regulationSettings ?? \App\Models\SkpRegulationSetting::getActiveSettings();
@endphp

  <!-- Main Body -->
  <div class="space-y-4 sm:space-y-5">

    <!-- Clean Executive Header + Workspace Actions -->
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-3 sm:gap-4">
      <div class="space-y-1 min-w-0">
        <h1 class="text-xl sm:text-2xl font-extrabold text-slate-900 tracking-tight">
          Direktori Kecukupan SKP Anggota POGI
        </h1>
        <p class="text-xs text-slate-600 max-w-2xl leading-relaxed">
          Pemantauan pemenuhan 160 SKP dan kesiapan masa berlaku SIP anggota.
        </p>
      </div>

      <div class="flex items-center gap-2 shrink-0 flex-wrap">
        <button type="button" onclick="exportDoctorsPdf()" class="h-9 px-3.5 rounded-xl bg-white/90 border border-slate-200/90 hover:bg-white text-slate-700 text-xs font-bold transition inline-flex items-center gap-1.5 shadow-2xs cursor-pointer">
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
    </div>

    <!-- QUIET CONTEXT STRIP (Calm Frosted Scope & Workload Summary) -->
    <div class="neu-surface px-4 py-2.5 rounded-2xl flex flex-col sm:flex-row sm:items-center justify-between gap-2 text-xs">
      <div class="flex items-center gap-2.5 flex-wrap text-slate-700">
        <span class="px-2.5 py-0.5 rounded-lg bg-teal-50 text-[#0f766e] border border-teal-200/80 font-extrabold text-[11px]">{{ $authRoleLabel }}</span>
        <span class="font-bold text-slate-900">{{ $authUser?->full_name ?? 'Admin POGI' }}</span>
        <span class="text-slate-300 hidden sm:inline">&bull;</span>
        <span class="text-slate-600"><strong class="text-slate-900 tabular-nums">{{ $metrics['total'] ?? 0 }} Dokter Binaan</strong> (<span class="tabular-nums">{{ $metrics['complete'] ?? 0 }}</span> Tuntas &bull; <span class="tabular-nums">{{ $metrics['incomplete'] ?? 0 }}</span> Belum Tuntas)</span>
      </div>
      <div class="flex items-center gap-2.5 text-[11px] font-semibold text-slate-600 shrink-0 px-3 py-1 rounded-xl bg-slate-100/80 border border-slate-200/70">
        <span>Aksi Hari Ini: <strong id="myActionsTodayCount" class="font-mono text-slate-900 tabular-nums">{{ $myWorkStats['actions_today'] ?? 0 }}</strong></span>
        <span class="text-slate-300">&bull;</span>
        <span>Bulan Ini: <strong id="myActionsMonthCount" class="font-mono text-slate-900 tabular-nums">{{ $myWorkStats['actions_this_month'] ?? 0 }}</strong></span>
      </div>
    </div>

    <!-- AGENDA KERJA HARIAN (UNIFORM CALM ACTION STRIP) -->
    <div id="adminWorkAgendaStrip" class="grid grid-cols-2 lg:grid-cols-4 gap-2.5 sm:gap-3">
      <button type="button" onclick="applyWorkAgendaPreset('pending')" id="agendaCard-pending"
        class="agenda-preset-card neu-card-interactive text-left p-3.5 rounded-2xl flex items-center justify-between gap-3 cursor-pointer">
        <div class="min-w-0">
          <div class="text-[11px] font-bold text-amber-700 flex items-center gap-1.5">
            <span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span>
            <span>Verifikasi Berkas</span>
          </div>
          <div class="text-sm font-extrabold text-slate-900 mt-0.5 tabular-nums"><span id="agendaPendingCount">0</span> Menunggu Verifikasi</div>
          <div class="text-[11px] text-slate-500 truncate mt-0.5">Periksa dan setujui bukti SKP</div>
        </div>
        <div class=" w-9 h-9 rounded-xl text-amber-600 flex items-center justify-center shrink-0">
          <span class="material-symbols-outlined text-lg">fact_check</span>
        </div>
      </button>

      <button type="button" onclick="applyWorkAgendaPreset('urgent')" id="agendaCard-urgent"
        class="agenda-preset-card neu-card-interactive text-left p-3.5 rounded-2xl flex items-center justify-between gap-3 cursor-pointer">
        <div class="min-w-0">
          <div class="text-[11px] font-bold text-rose-700 flex items-center gap-1.5">
            <span class="w-1.5 h-1.5 rounded-full bg-rose-500"></span>
            <span>Prioritas Pendampingan</span>
          </div>
          <div class="text-sm font-extrabold text-slate-900 mt-0.5 tabular-nums"><span id="agendaUrgentCount">0</span> Perlu Tindak Lanjut</div>
          <div class="text-[11px] text-slate-500 truncate mt-0.5">Capaian &lt; 60% atau tahun ke-4–5</div>
        </div>
        <div class=" w-9 h-9 rounded-xl text-rose-600 flex items-center justify-center shrink-0">
          <span class="material-symbols-outlined text-lg">notification_important</span>
        </div>
      </button>

      <button type="button" onclick="applyWorkAgendaPreset('sip_critical')" id="agendaCard-sip"
        class="agenda-preset-card neu-card-interactive text-left p-3.5 rounded-2xl flex items-center justify-between gap-3 cursor-pointer">
        <div class="min-w-0">
          <div class="text-[11px] font-bold text-sky-700 flex items-center gap-1.5">
            <span class="w-1.5 h-1.5 rounded-full bg-sky-500"></span>
            <span>Masa Berlaku SIP</span>
          </div>
          <div class="text-sm font-extrabold text-slate-900 mt-0.5 tabular-nums"><span id="agendaSipCount">0</span> SIP Segera Berakhir</div>
          <div class="text-[11px] text-slate-500 truncate mt-0.5">Sisa masa berlaku &le; 6 bulan</div>
        </div>
        <div class=" w-9 h-9 rounded-xl text-sky-600 flex items-center justify-center shrink-0">
          <span class="material-symbols-outlined text-lg">verified_user</span>
        </div>
      </button>

      <div class="neu-card-interactive p-3.5 rounded-2xl flex items-center justify-between gap-3">
        <div class="min-w-0">
          <div class="text-[11px] font-bold text-[#0f766e] flex items-center gap-1.5">
            <span class="w-1.5 h-1.5 rounded-full bg-[#16b3ac]"></span>
            <span>Batas Akhir Bulan</span>
          </div>
          <div id="agendaCutoffDaysTitle" class="text-sm font-extrabold text-slate-900 mt-0.5 tabular-nums">Tutup Bulan</div>
          <div id="agendaCutoffScheduleSub" class="text-[11px] text-slate-500 truncate mt-0.5">Pengingat H-7 &amp; H-2</div>
        </div>
        <a href="{{ url('/sip') }}" aria-label="Buka Menu Pengurusan SIP" title="Buka Menu Pengurusan SIP" class=" w-9 h-9 rounded-xl text-[#0f766e] hover:text-[#16b3ac] flex items-center justify-center shrink-0 transition">
          <span class="material-symbols-outlined text-lg">event_upcoming</span>
        </a>
      </div>
    </div>

    <!-- Filter & Search Toolbar -->
    <div class="neu-surface p-3.5 sm:p-4 rounded-2xl space-y-3">
      <div class="grid grid-cols-2 {{ !$isCabangUser ? 'lg:grid-cols-12' : 'lg:grid-cols-10' }} gap-2.5 sm:gap-3 text-xs items-end">
        <!-- Search + Mobile Filter Trigger -->
        <div class="col-span-2 {{ $hidePicDropdown ? 'lg:col-span-4' : 'lg:col-span-3' }}">
          <label for="searchDoctorInput" class="block text-[11px] font-bold text-slate-700 mb-1.5 whitespace-nowrap truncate">Cari Nama Dokter / Cabang / No POGI</label>
          <div class="flex items-center gap-2">
            <div class="relative flex-1 min-w-0">
              <span class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 text-base">search</span>
              <input id="searchDoctorInput" onkeyup="applyDoctorFilters()" type="text" placeholder="Cari nama, NPA, STR, SIP, atau RS..." class="w-full h-[38px] pl-9 pr-3 bg-white/90 border border-slate-200/90 rounded-xl text-xs text-slate-800 placeholder:text-slate-400 focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#16b3ac]" />
            </div>
            <button type="button" onclick="openMobileFilterDrawer('doctorsFilterDrawer')" aria-label="Buka Filter"
              class="sm:hidden h-[38px] px-3 rounded-xl bg-white border border-slate-200/90 text-slate-700 font-bold inline-flex items-center gap-1.5 shrink-0 cursor-pointer">
              <span class="material-symbols-outlined text-base text-[#16b3ac]">tune</span>
              <span>Filter</span>
            </button>
          </div>
        </div>

        <div id="doctorsFilterDrawer" data-mobile-filter-drawer="Filter Dokter" class="hidden sm:contents">

        <!-- PIC Pengelola Filter (Tersedia di DOM, disembunyikan secara visual untuk ADMIN_POGI karena sudah ter-scope) -->
        <div class="{{ $hidePicDropdown ? 'hidden ' : '' }}{{ !$isCabangUser ? 'lg:col-span-2' : 'lg:col-span-1' }}">
          <label for="picFilter" class="block text-[11px] font-bold text-slate-700 mb-1.5 whitespace-nowrap">Pengelola (PIC)</label>
          <select id="picFilter" onchange="applyDoctorFilters()" class="w-full h-[38px] px-3 bg-white/90 border border-slate-200/90 rounded-xl text-xs font-semibold text-slate-800">
            <option value="ALL" selected>Semua PIC</option>
            @foreach($adminPogiList ?? [] as $pic)
              <option value="{{ $pic->id }}">{{ $pic->full_name }}</option>
            @endforeach
          </select>
        </div>

        <!-- Status SIP Filter -->
        <div class="{{ $hidePicDropdown ? 'lg:col-span-2' : (!$isCabangUser ? 'lg:col-span-1' : 'lg:col-span-2') }}">
          <label for="sipStatusFilter" class="block text-[11px] font-bold text-slate-700 mb-1.5 whitespace-nowrap">Masa SIP</label>
          <select id="sipStatusFilter" onchange="applyDoctorFilters()" class="w-full h-[38px] px-3 bg-white/90 border border-slate-200/90 rounded-xl text-xs font-semibold text-slate-800">
            <option value="ALL" selected>Semua</option>
            <option value="AKTIF">Aktif (&gt; 6 Bln)</option>
            <option value="AKAN_HABIS">&le; 6 Bulan</option>
            <option value="EXPIRED">Kedaluwarsa</option>
          </select>
        </div>

        <!-- Status Filter -->
        <div class="lg:col-span-2">
          <label for="statusFilter" class="block text-[11px] font-bold text-slate-700 mb-1.5 whitespace-nowrap">Status SKP</label>
          <select id="statusFilter" onchange="applyDoctorFilters()" class="w-full h-[38px] px-3 bg-white/90 border border-slate-200/90 rounded-xl text-xs font-semibold text-slate-800">
            <option value="ALL">Semua Status</option>
            <option value="Complete">Tuntas</option>
            <option value="Incomplete">Belum Tuntas</option>
          </select>
        </div>

        <!-- Institusi Filter -->
        <div class="lg:col-span-2">
          <label for="institutionFilter" class="block text-[11px] font-bold text-slate-700 mb-1.5 whitespace-nowrap">Rumah Sakit / Faskes</label>
          <select id="institutionFilter" onchange="applyDoctorFilters()" class="w-full h-[38px] px-3 bg-white/90 border border-slate-200/90 rounded-xl text-xs font-semibold text-slate-800">
            <option value="ALL">Semua Faskes</option>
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
          <label for="provinceFilter" class="block text-[11px] font-bold text-slate-700 mb-1.5 whitespace-nowrap">Cabang / Provinsi</label>
          <select id="provinceFilter" onchange="applyDoctorFilters()" class="w-full h-[38px] px-3 bg-white/90 border border-slate-200/90 rounded-xl text-xs font-semibold text-slate-800">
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
      </div>

      <div class="flex items-center justify-between flex-wrap gap-2 text-xs pt-2.5 border-t border-slate-200/60 text-slate-500">
        <!-- Quick Pipeline Status Filter Pills -->
        <div class="neu-inset inline-flex items-center gap-1 p-1 rounded-xl text-[11px] flex-wrap">
          <button type="button" id="pipe-tab-all" onclick="setDoctorStatusPipeline('all')" class="px-3 py-1 rounded-lg bg-white text-slate-900 shadow-2xs transition font-bold cursor-pointer">
            Semua ({{ $metrics['total'] ?? 0 }})
          </button>
          <button type="button" id="pipe-tab-incomplete" onclick="setDoctorStatusPipeline('incomplete')" class="px-3 py-1 rounded-lg text-slate-600 hover:text-slate-900 transition font-semibold cursor-pointer">
            Belum Tuntas ({{ $metrics['incomplete'] ?? 0 }})
          </button>
          <button type="button" id="pipe-tab-complete" onclick="setDoctorStatusPipeline('complete')" class="px-3 py-1 rounded-lg text-slate-600 hover:text-slate-900 transition font-semibold cursor-pointer">
            Tuntas ({{ $metrics['complete'] ?? 0 }})
          </button>
          <button type="button" id="pipe-tab-pending" onclick="setDoctorStatusPipeline('pending')" class="px-3 py-1 rounded-lg text-slate-600 hover:text-slate-900 transition font-semibold cursor-pointer">
            Menunggu Verifikasi ({{ $metrics['pending_review'] ?? 0 }})
          </button>
        </div>
        <button type="button" onclick="resetDoctorFilters()" class="text-[#0f766e] hover:text-[#16b3ac] font-bold hover:underline inline-flex items-center gap-1 cursor-pointer">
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
      <div id="workspaceLeftColumn" class="lg:col-span-4 neu-surface rounded-3xl overflow-hidden flex flex-col">
        <div class="px-4 py-3.5 border-b border-slate-200/65 bg-white/45 flex items-center justify-between gap-2 shrink-0">
          <div class="min-w-0">
            <div class="flex items-center gap-2 flex-wrap">
              <h2 class="text-sm font-extrabold text-slate-900 tracking-tight">Daftar Anggota</h2>
              <button type="button" id="workspaceSortBtn" onclick="toggleWorkspaceSort()" class="px-2 py-0.5 rounded-full bg-teal-50/90 hover:bg-teal-100/80 text-[#0f766e] border border-teal-200/70 text-[10px] font-bold transition cursor-pointer" title="Ubah urutan berdasarkan Prioritas atau Abjad Nama">
                Urut: Prioritas
              </button>
            </div>
            <p class="text-[11px] text-slate-500 mt-0.5 tabular-nums">
              Menampilkan <span id="workspaceRangeLabel" class="font-bold text-slate-800">0</span> dari <span id="workspaceTotalLabel" class="font-bold text-slate-800">0</span> anggota
            </p>
          </div>
          <div class="flex items-center gap-1.5 shrink-0">
            <button type="button" onclick="applyDoctorFilters()" aria-label="Muat ulang daftar anggota" title="Muat Ulang Daftar" class="w-8 h-8 rounded-xl bg-white/80 hover:bg-white border border-slate-200/80 text-slate-600 flex items-center justify-center transition cursor-pointer">
              <span class="material-symbols-outlined text-base">refresh</span>
            </button>
            <button type="button" onclick="document.getElementById('searchDoctorInput')?.focus()" aria-label="Fokus pencarian anggota" title="Cari Anggota" class="w-8 h-8 rounded-xl bg-white/80 hover:bg-white border border-slate-200/80 text-slate-600 flex items-center justify-center transition cursor-pointer">
              <span class="material-symbols-outlined text-base">search</span>
            </button>
          </div>
        </div>

        <!-- Scrollable Worklist (Lazy-Loaded on Scroll) -->
        <div id="workspaceDoctorList" class="p-3 space-y-2.5 overflow-y-auto">
          <!-- Rendered by JS -->
        </div>

        <!-- Compact Lazy-Load Footer Status -->
        <div id="workspacePagination" class="px-4 py-2.5 border-t border-slate-200/65 bg-white/45 text-xs shrink-0"></div>
      </div>

      <!-- RIGHT COLUMN: ACTIVE DOCTOR MASTER-DETAIL CANVAS -->
      <div id="workspaceDetailPane" class="lg:col-span-8 flex flex-col">

        <!-- Empty State (shown if 0 matches) -->
        <div id="workspaceEmptyState" class="hidden neu-surface rounded-3xl p-10 text-center space-y-3 flex-1 flex flex-col items-center justify-center">
          <div class=" w-12 h-12 rounded-2xl text-slate-400 mx-auto flex items-center justify-center">
            <span class="material-symbols-outlined text-2xl">person_search</span>
          </div>
          <div class="font-extrabold text-sm text-slate-800">Tidak Ada Anggota yang Sesuai</div>
          <p class="text-xs text-slate-500 max-w-sm mx-auto">Sesuaikan kriteria pencarian atau atur ulang penyaring untuk menampilkan data anggota.</p>
          <button type="button" onclick="resetDoctorFilters()" class="px-4 py-2 rounded-xl bg-[#0f766e] hover:bg-[#16b3ac] text-white text-xs font-bold transition cursor-pointer">Atur Ulang</button>
        </div>

        <!-- Active Canvas -->
        <div id="workspaceActiveContent" class="neu-surface rounded-3xl overflow-hidden flex-1 flex flex-col">

          <!-- COMPACT DOCTOR HEADER + KMK 1111 COMPLIANCE STRIP -->
          <div class="p-4 sm:p-6 space-y-5 flex-1">
            <div class="space-y-4">
              <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3.5">
                <div class="flex items-center gap-3.5 min-w-0 flex-1">
                  <div id="wsAvatar" class="w-12 h-12 rounded-2xl bg-gradient-to-br from-[#16b3ac] to-[#0f766e] text-white font-extrabold text-base flex items-center justify-center shadow-xs shrink-0 leading-none select-none">
                    DR
                  </div>
                  <div class="min-w-0 flex-1">
                    <div class="flex items-center gap-2 min-w-0 flex-wrap">
                      <h2 id="wsDoctorName" class="text-base sm:text-lg font-extrabold text-slate-900 tracking-tight truncate min-w-0">-</h2>
                      <span id="wsStatusBadge" class="px-2.5 py-0.5 rounded-full text-[10px] font-bold border whitespace-nowrap shrink-0">-</span>
                    </div>
                    <div class="flex items-center gap-2 min-w-0 mt-1.5 text-[11px] text-slate-600 font-medium flex-wrap">
                      <span id="wsPogiId" class="inline-flex items-center px-2 py-0.5 rounded-md bg-white/90 border border-slate-200/80 font-mono text-[11px] font-semibold text-slate-700 shrink-0">#POGI</span>
                      <span class="text-slate-300 shrink-0">&bull;</span>
                      <span id="wsMetaBranch" class="font-semibold text-slate-700 truncate max-w-[180px] sm:max-w-[220px]">-</span>
                      <span class="text-slate-300 shrink-0">&bull;</span>
                      <span id="wsBottomHospital" class="truncate text-slate-600 min-w-0">-</span>
                    </div>
                  </div>
                </div>
                <div class="flex items-center gap-2 shrink-0 flex-wrap">
                  <div class="ws-subcard flex items-center gap-3 px-3.5 py-2 shrink-0">
                    <div>
                      <div class="text-[10px] font-semibold text-slate-500 leading-none">Total Capaian</div>
                      <div id="wsGaugeCredits" class="text-xs font-extrabold font-mono text-slate-900 mt-1 tabular-nums">0 / 160 SKP</div>
                    </div>
                    <div id="wsGaugePctBadge" class="px-2.5 py-1 rounded-lg font-mono font-extrabold text-xs tabular-nums border shrink-0">
                      0%
                    </div>
                  </div>
                  <button type="button" onclick="openSelectedDoctorFullDetail()" title="Buka Portofolio Lengkap" class="h-9 px-3 rounded-xl bg-[#0f766e] hover:bg-[#16b3ac] text-white text-xs font-bold inline-flex items-center gap-1.5 shadow-2xs transition cursor-pointer shrink-0">
                    <span>Portofolio</span>
                    <span class="material-symbols-outlined text-sm">open_in_new</span>
                  </button>
                  <button type="button" onclick="refreshSelectedWorkspace()" aria-label="Muat ulang data anggota" title="Muat Ulang Data" class="w-9 h-9 rounded-xl bg-white/90 hover:bg-white text-slate-600 border border-slate-200/80 flex items-center justify-center transition cursor-pointer shrink-0">
                    <span class="material-symbols-outlined text-base">refresh</span>
                  </button>
                </div>
              </div>

              <!-- 5-STAGE COMPLIANCE STEPPER BAR (KMK 1111/2026) -->
              <div class="ws-subcard p-3 sm:p-3.5 space-y-2.5">
                <div class="flex items-center justify-between gap-2 flex-wrap">
                  <div class="flex items-center gap-2">
                    <span class="material-symbols-outlined text-base text-[#0f766e]">verified</span>
                    <span class="text-xs font-extrabold text-slate-800">Ketentuan KMK 1111</span>
                  </div>
                  <span id="wsProcessSub" class="text-[11px] font-semibold text-[#0f766e] bg-teal-50/90 border border-teal-200/70 px-2.5 py-0.5 rounded-full">Siklus 5 Tahun</span>
                </div>
                <div id="wsProcessSteps" class="grid grid-cols-2 sm:grid-cols-5 gap-2 text-[11px]"></div>
              </div>
            </div>

            <!-- SEGMENTED SUB-TABS WORKSTATION -->
            <div class="neu-inset p-1 rounded-xl inline-flex items-center gap-1 flex-wrap">
              <button type="button" id="wsTabBtn-summary" onclick="switchWorkspaceTab('summary')" class="px-3.5 py-1.5 rounded-lg bg-white text-slate-900 text-xs font-extrabold shadow-2xs transition cursor-pointer">
                Daftar Tugas
              </button>
              <button type="button" id="wsTabBtn-domains" onclick="switchWorkspaceTab('domains')" class="px-3.5 py-1.5 rounded-lg text-slate-600 hover:text-slate-900 text-xs font-semibold transition cursor-pointer">
                Rincian 3 Ranah
              </button>
              <button type="button" id="wsTabBtn-timeline" onclick="switchWorkspaceTab('timeline')" class="px-3.5 py-1.5 rounded-lg text-slate-600 hover:text-slate-900 text-xs font-semibold transition cursor-pointer">
                Berkas &amp; Kegiatan
              </button>
              <button type="button" id="wsTabBtn-network" onclick="switchWorkspaceTab('network')" class="px-3.5 py-1.5 rounded-lg text-slate-600 hover:text-slate-900 text-xs font-semibold transition cursor-pointer">
                Data STR &amp; SIP
              </button>
            </div>

            <!-- TAB 1: WORKSTATION EKSEKUSI TERORGANISIR (TWO BALANCED NATURAL-HEIGHT COLUMNS) -->
            <div id="wsTab-summary">
              <div class="grid grid-cols-1 xl:grid-cols-12 gap-4 items-start">

                <!-- KOLOM KIRI: VERIFIKASI, KEPATUHAN SATUSEHAT, SIP & LOGBOOK -->
                <div class="xl:col-span-6 space-y-4">

                  <!-- VERIFIKASI BERKAS MASUK -->
                  <div class="ws-subcard p-4 space-y-3">
                    <div class="flex items-center justify-between gap-2">
                      <div class="flex items-center gap-2 min-w-0">
                        <span class="material-symbols-outlined text-base text-amber-600 shrink-0">fact_check</span>
                        <h3 class="text-xs font-extrabold text-slate-900 truncate">Verifikasi Berkas Masuk</h3>
                      </div>
                      <span id="wsInlinePendingBadge" class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-amber-50 text-amber-800 border border-amber-200/80 shrink-0">0 Berkas</span>
                    </div>

                    <div id="wsInlinePendingEmpty" class="ws-soft-well px-3 py-2.5 text-[11px] text-slate-600">
                      Tidak ada berkas baru yang menunggu pengesahan.
                    </div>

                    <div id="wsInlinePendingBox" class="hidden space-y-2">
                      <div id="wsInlinePendingList" class="space-y-2 max-h-48 overflow-y-auto pr-0.5"></div>
                    </div>

                    <div class="flex items-center justify-end pt-2 border-t border-slate-200/60 text-[11px]">
                      <button type="button" onclick="openSelectedDoctorVerifyDocs()" class="text-[#0f766e] hover:text-[#16b3ac] font-bold hover:underline cursor-pointer">Lihat Seluruh Berkas &rarr;</button>
                    </div>
                  </div>

                  <!-- PEMENUHAN RANAH & SINKRON SATUSEHAT -->
                  <div class="ws-subcard p-4 space-y-3">
                    <div class="flex items-center justify-between gap-2">
                      <div class="flex items-center gap-2 min-w-0">
                        <span class="material-symbols-outlined text-base text-[#0f766e] shrink-0">health_and_safety</span>
                        <h3 class="text-xs font-extrabold text-slate-900 truncate">Pemenuhan Ranah &amp; SATUSEHAT</h3>
                      </div>
                      <span id="wsStep2StatusPill" class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-slate-100 text-slate-700 border border-slate-200 shrink-0">-</span>
                    </div>

                    <div class="p-3 rounded-xl bg-teal-50/55 border border-teal-200/70 text-[11px] space-y-1">
                      <div id="wsStep2DeficitTitle" class="font-bold text-slate-900">-</div>
                      <div id="wsStep2DeficitDetail" class="text-slate-600 leading-relaxed">-</div>
                      <div class="text-[11px] text-slate-500 pt-1">Pemeriksaan SATUSEHAT terakhir: <strong id="wsStep2KemenkesTime" class="text-slate-700">-</strong></div>
                    </div>

                    <div class="flex items-center gap-2 flex-wrap pt-2 border-t border-slate-200/60">
                      <button type="button" onclick="trackAndOpenKemenkesForSelected()" class="flex-1 h-8 px-3 rounded-xl bg-[#0f766e] hover:bg-[#16b3ac] text-white text-[11px] font-bold transition inline-flex items-center justify-center gap-1.5 cursor-pointer">
                        <span class="material-symbols-outlined text-sm">health_and_safety</span>
                        <span>Buka Portal SATUSEHAT</span>
                      </button>
                      @if($canUploadWorkspaceDoc)
                      <button type="button" data-rbac="btn.doctor_detail.upload_doc" onclick="openQuickUploadModal()" class="h-8 px-3 rounded-xl bg-white hover:bg-slate-50 text-slate-700 border border-slate-200/90 text-[11px] font-bold transition inline-flex items-center gap-1.5 cursor-pointer rbac-write">
                        <span class="material-symbols-outlined text-sm text-[#0f766e]">upload_file</span>
                        <span>Unggah Bukti SKP</span>
                      </button>
                      @endif
                    </div>
                  </div>

                  <!-- STATUS & REKOMENDASI SIP -->
                  <div class="ws-subcard p-4 space-y-3">
                    <div class="flex items-center justify-between gap-2">
                      <div class="flex items-center gap-2 min-w-0">
                        <span class="material-symbols-outlined text-base text-indigo-600 shrink-0">badge</span>
                        <h3 class="text-xs font-extrabold text-slate-900 truncate">Status &amp; Rekomendasi SIP</h3>
                      </div>
                      <span id="wsStep4SipBadge" class="px-2.5 py-0.5 rounded-full text-[10px] font-bold border shrink-0">-</span>
                    </div>

                    <div class="ws-soft-well p-3 space-y-1.5 text-[11px]">
                      <div class="flex items-center justify-between gap-2">
                        <span class="text-slate-500">Nomor SIP</span>
                        <span id="wsCardSip" class="font-mono font-bold text-slate-900">-</span>
                      </div>
                      <div class="flex items-center justify-between gap-2">
                        <span class="text-slate-500">Berlaku hingga</span>
                        <span id="wsCardSipExp" class="font-mono font-semibold text-slate-800">-</span>
                      </div>
                      <div class="flex items-center justify-between gap-2">
                        <span class="text-slate-500">Pengajuan SIP</span>
                        <span id="wsStep4SipStage" class="font-bold text-[#0f766e]">Belum ada pengajuan</span>
                      </div>
                      <div class="flex items-center justify-between gap-2 pt-1 border-t border-slate-200/70">
                        <span class="text-slate-500">Pengelola (PIC)</span>
                        <strong id="wsMetaPic" class="font-bold text-slate-800">-</strong>
                      </div>
                    </div>

                    <div class="flex items-center justify-end pt-2 border-t border-slate-200/60 text-[11px]">
                      <a href="{{ url('/sip') }}" class="h-8 px-3 rounded-xl bg-white hover:bg-slate-50 text-slate-700 border border-slate-200/90 font-bold transition inline-flex items-center gap-1.5">
                        <span>Kelola Pengajuan SIP &rarr;</span>
                      </a>
                    </div>
                  </div>

                  <!-- CATATAN KEGIATAN SKP TERBARU -->
                  <div class="ws-subcard p-4 space-y-3 text-xs">
                    <div class="flex items-center justify-between gap-2">
                      <h3 class="text-xs font-extrabold text-slate-900">Catatan Kegiatan SKP Terbaru</h3>
                      <button type="button" onclick="openSelectedDoctorFullDetail()" class="text-[11px] text-[#0f766e] hover:text-[#16b3ac] font-bold hover:underline cursor-pointer">Lihat Semua &rarr;</button>
                    </div>
                    <div id="wsMiniTimeline" class="space-y-2 text-[11px]">
                      <div class="text-slate-500 py-3 text-center">Memuat catatan SKP...</div>
                    </div>
                  </div>

                </div>

                <!-- KOLOM KANAN: PENGIRIMAN PENGINGAT & RIWAYAT TINDAKAN PENGELOLA -->
                <div class="xl:col-span-6 space-y-4">

                  <!-- PENGIRIMAN PENGINGAT KE DOKTER -->
                  <div class="ws-subcard p-4 space-y-3">
                    <div class="flex items-center justify-between gap-2 flex-wrap">
                      <div class="flex items-center gap-2 min-w-0">
                        <span class="material-symbols-outlined text-base text-[#0f766e] shrink-0">send</span>
                        <h3 class="text-xs font-extrabold text-slate-900 truncate">Pengiriman Pengingat</h3>
                      </div>
                      <span id="wsStep3LastFollowup" class="px-2.5 py-0.5 rounded-full bg-slate-100 text-[10px] font-semibold text-slate-600 border border-slate-200/70 whitespace-nowrap shrink-0">Belum pernah dikirim</span>
                    </div>

                    <div class="ws-soft-well grid grid-cols-1 sm:grid-cols-2 gap-1.5 px-3 py-2 text-[11px] text-slate-600">
                      <div class="flex items-center gap-1.5 min-w-0">
                        <span class="material-symbols-outlined text-sm text-[#0f766e] shrink-0">call</span>
                        <span id="wsCardPhone" class="font-mono font-bold text-slate-800 truncate">-</span>
                      </div>
                      <div class="flex items-center gap-1.5 min-w-0 sm:justify-end">
                        <span class="material-symbols-outlined text-sm text-slate-500 shrink-0">mail</span>
                        <span id="wsCardEmail" class="text-[11px] text-slate-600 truncate">-</span>
                      </div>
                    </div>

                    <textarea id="wsQuickWaMessage" rows="5" aria-label="Pesan pengingat untuk dokter" class="w-full p-3 rounded-xl bg-white border border-slate-200/90 text-xs text-slate-800 leading-relaxed focus:outline-none focus:border-[#16b3ac] focus:ring-2 focus:ring-[#16b3ac]/20 resize-y"></textarea>

                    <div class="space-y-2 pt-2 border-t border-slate-200/60">
                      <div id="wsInviteOtpPill" class="hidden px-3 py-2 rounded-xl bg-teal-50 border border-teal-200/80 text-[11px] font-semibold text-teal-900 flex items-center justify-between gap-2">
                        <span>Tautan WA tersalin &bull; Kode OTP:</span>
                        <code id="wsInviteOtpCode" class="font-mono text-xs font-extrabold tracking-wider text-slate-900">------</code>
                      </div>
                      <div class="grid grid-cols-2 gap-2">
                        @if($canSendReminder)
                          <button type="button" data-rbac="btn.doctors.send_reminder" onclick="sendCustomDoctorFollowUp('wa')" class="w-full h-9 px-3 rounded-xl bg-[#0f766e] hover:bg-[#16b3ac] text-white text-[11px] font-bold transition inline-flex items-center justify-center gap-1.5 cursor-pointer rbac-operational">
                            <span class="material-symbols-outlined text-sm">send</span>
                            <span>Kirim Pengingat</span>
                          </button>
                          <button type="button" data-rbac="btn.doctors.send_reminder" onclick="openDirectWhatsAppChat()" class="w-full h-9 px-3 rounded-xl bg-white hover:bg-teal-50/70 text-[#0f766e] border border-teal-200/90 text-[11px] font-bold transition inline-flex items-center justify-center gap-1 cursor-pointer rbac-operational">
                            <span>Buka WhatsApp &rarr;</span>
                          </button>
                        @else
                          <div class="col-span-2 px-3 py-2 rounded-xl bg-slate-50 border border-slate-200/80 text-[11px] font-semibold text-slate-500 text-center">
                            Mode Hanya-Lihat (Pengingat dikirim oleh Admin POGI / Super Admin)
                          </div>
                        @endif
                      </div>
                      @if($canSendConsentInvite)
                        <button type="button" data-rbac="btn.doctors.consent_invite" id="wsBtnSendConsentInvite" onclick="sendConsentInviteFromWorkspace()" class="w-full h-9 px-3 rounded-xl bg-slate-50 hover:bg-slate-100 text-slate-700 border border-slate-200/90 text-[11px] font-bold transition inline-flex items-center justify-center gap-1.5 rbac-operational cursor-pointer" title="Buat tautan khusus bertoken & OTP untuk TTD Surat Akses Kemenkes">
                          <span class="material-symbols-outlined text-sm text-[#0f766e]">draw</span>
                          <span>Buat Tautan &amp; OTP TTD Kemenkes</span>
                        </button>
                      @endif
                    </div>
                  </div>

                  <!-- RIWAYAT TINDAKAN PENGELOLA -->
                  <div class="ws-subcard p-4 space-y-3 text-xs">
                    <div class="flex items-center justify-between gap-2">
                      <h3 class="text-xs font-extrabold text-slate-900">Riwayat Tindakan Pengelola</h3>
                      <span class="material-symbols-outlined text-slate-500 text-base">history</span>
                    </div>
                    <div id="wsAdminLogsList" class="space-y-2 text-[11px] max-h-72 overflow-y-auto pr-0.5">
                      <div class="text-slate-500 py-3 text-center">Memuat riwayat tindakan...</div>
                    </div>
                  </div>

                </div>

              </div>
            </div>

            <!-- TAB 2: KOMPOSISI 3 RANAH -->
            <div id="wsTab-domains" class="hidden ws-subcard p-4 sm:p-5 space-y-4">
              <div class="flex items-center justify-between flex-wrap gap-2">
                <div>
                  <h3 class="text-sm font-extrabold text-slate-900">Rincian Komposisi 3 Ranah KMK No. HK.01.07/MENKES/1111/2026</h3>
                  <p class="text-[11px] text-slate-600 mt-0.5">Pembelajaran 20–40% ({{ (float)$reg->target_pembelajaran_credits }}–{{ (float)$reg->max_pembelajaran_credits }} SKP) &bull; Pelayanan 60–80% ({{ (float)$reg->target_pelayanan_credits }}–{{ (float)$reg->max_pelayanan_credits }} SKP) &bull; Pengabdian 2–10% ({{ (float)$reg->target_pengabdian_credits }}–{{ (float)$reg->max_pengabdian_credits }} SKP)</p>
                </div>
                <button type="button" onclick="openSelectedDoctorFullDetail()" class="px-3 py-1.5 rounded-xl bg-teal-50 text-[#0f766e] border border-teal-200/80 text-xs font-bold cursor-pointer">Kelola di Portofolio &rarr;</button>
              </div>
              <div id="wsDomainsDetailGrid" class="grid grid-cols-1 sm:grid-cols-3 gap-3.5"></div>
            </div>

            <!-- TAB 3: BERKAS & LOGBOOK -->
            <div id="wsTab-timeline" class="hidden ws-subcard p-4 sm:p-5 space-y-4">
              <div class="flex items-center justify-between flex-wrap gap-2">
                <div>
                  <h3 class="text-sm font-extrabold text-slate-900">Logbook Kegiatan &amp; Repositori Cloud Dokter</h3>
                  <p class="text-[11px] text-slate-600 mt-0.5">Data live terbaru langsung dari database SKP dan Google Drive bukti fisik</p>
                </div>
                <button type="button" onclick="openSelectedDoctorFullDetail()" class="px-3 py-1.5 rounded-xl bg-[#0f766e] text-white text-xs font-bold cursor-pointer">Unggah / Verifikasi Berkas &rarr;</button>
              </div>
              <div id="wsFullTimelineContainer" class="grid grid-cols-1 md:grid-cols-2 gap-4 text-xs"></div>
            </div>

            <!-- TAB 4: FASKES & JEJARING -->
            <div id="wsTab-network" class="hidden ws-subcard p-4 sm:p-5 space-y-4 text-xs">
              <div class="flex items-center justify-between flex-wrap gap-2">
                <div>
                  <h3 class="text-sm font-extrabold text-slate-900">Status Perizinan Praktik (STR / SIP) &amp; Faskes</h3>
                  <p class="text-[11px] text-slate-600 mt-0.5">Integrasi data izin praktik aktif dengan alur pengurusan SIP POGI Cabang</p>
                </div>
                <a href="{{ url('/sip') }}" class="px-3 py-1.5 rounded-xl bg-teal-50 text-[#0f766e] border border-teal-200/80 font-bold">Buka Dashboard SIP &rarr;</a>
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
    <div id="doctorsTableMode" class="{{ $defaultDoctorsView !== 'table' ? 'hidden ' : '' }}rounded-2xl bg-white border border-slate-200/90 shadow-2xs overflow-hidden">
      <div class="hidden md:block overflow-x-auto">
        <table class="w-full text-left text-xs whitespace-nowrap">
          <thead class="bg-slate-50 border-b border-slate-200 text-slate-500 font-extrabold uppercase text-[10px]">
            <tr>
              <th class="py-3 px-4" scope="col">Name</th>
              <th class="py-3 px-4" scope="col">SKP</th>
              <th class="py-3 px-4" scope="col">Pending</th>
              <th class="py-3 px-4 text-center" scope="col">Tahun Berjalan</th>
              <th class="py-3 px-4" scope="col">Pengabdian</th>
              <th class="py-3 px-4" scope="col">Pelayanan</th>
              <th class="py-3 px-4" scope="col">Pembelajaran</th>
              <th class="py-3 px-4 text-center" scope="col">Status</th>
              <th class="py-3 px-4" scope="col">Last Activity</th>
              <th class="py-3 px-4 text-center" scope="col">Aksi</th>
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
          @if($canApprovePending)
          <span class="text-slate-300">&bull;</span>
          <button type="button" data-rbac="btn.doctors.approve_pending" onclick="approvePendingCredits()" class="text-[11px] text-emerald-700 font-bold hover:underline flex items-center gap-1 rbac-operational cursor-pointer">
            <span class="material-symbols-outlined text-xs">check_circle</span> Setujui &amp; Tambahkan ke Akumulasi
          </button>
          @endif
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
          <img src="logo.png" alt="Logo POGI" class="w-full h-full object-contain" width="48" height="48">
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
          <label class="font-extrabold text-slate-800 text-xs">1. Sasaran Penerima Pengingat</label>
          <span id="waBlastRecipientBadge" class="px-2.5 py-0.5 rounded-full bg-emerald-50 border border-emerald-200/80 text-[#16b3ac] font-black text-[11px] shadow-2xs">
            {{ $metrics['incomplete'] ?? 0 }} Anggota Belum Terpenuhi
          </span>
        </div>
        <select id="waBlastTargetSelect" onchange="updateWaBlastRecipientCount()" class="w-full px-3.5 py-2.5 bg-white border border-slate-200/90 rounded-xl text-xs font-bold text-slate-800 shadow-2xs transition hover:border-slate-300 focus:outline-none focus:border-[#16b3ac] focus:ring-3 focus:ring-[#16b3ac]/15">
          <option value="all_incomplete" selected>Semua Anggota Belum Terpenuhi (Nasional)</option>
          <option value="lowest_5">5 Cabang POGI dengan Kepatuhan Terendah</option>
        </select>
      </div>

      <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200/80 shadow-2xs space-y-2.5">
        <label class="font-extrabold text-slate-800 text-xs block">2. Saluran Pengiriman</label>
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
        <label class="font-extrabold text-slate-800 text-xs block">3. Susunan Pesan Pengingat</label>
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

      <div>
        <label class="block font-bold text-slate-700 mb-1">Nama Kegiatan / Berkas Sertifikat (PDF)</label>
        <input id="quickUploadFilename" type="text" required placeholder="Contoh: Sertifikat_Workshop_USG_2026.pdf" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#16b3ac]" />
      </div>

      <div class="grid grid-cols-2 gap-3">
        <div>
          <label class="block font-bold text-slate-700 mb-1">Ranah KMK 1111/2026</label>
          <select id="quickUploadCategory" required class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs font-semibold focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#16b3ac]">
            <option value="Pembelajaran">1. Pembelajaran (20–40%)</option>
            <option value="Pelayanan">2. Pelayanan (60–80%)</option>
            <option value="Pengabdian">3. Pengabdian (2–10%)</option>
          </select>
        </div>
        <div>
          <label class="block font-bold text-slate-700 mb-1">Jumlah Kredit SKP</label>
          <input id="quickUploadSkpValue" type="number" step="0.5" min="0" value="3.0" required class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs font-mono font-bold focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#16b3ac]" />
        </div>
      </div>

      <div>
        <label class="block font-bold text-slate-700 mb-1">Tautan Google Drive Bukti Fisik <span class="text-rose-600">*</span></label>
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

  <!-- Modal Aksi Cepat Anggota POGI -->
  <x-modal
    id="doctorQuickActionModal"
    title="Aksi Cepat Anggota"
    subtitle="-"
    titleId="quickActionDoctorName"
    subtitleId="quickActionDoctorMeta"
    avatarText="DR"
    avatarId="quickActionAvatar"
    maxWidth="max-w-md"
    closeAction="closeDoctorQuickActionModal()">

    <div class="space-y-3">
      <div id="quickActionStatusStrip" class="p-3 rounded-2xl bg-slate-50 border border-slate-200/80 flex items-center justify-between gap-2 text-xs">
        <div>
          <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 block">Capaian SKP Saat Ini</span>
          <span id="quickActionSkpSummary" class="font-black text-slate-900 tabular-nums">0 / 160 SKP</span>
        </div>
        <span id="quickActionStatusBadge" class="px-2.5 py-0.5 rounded-full text-[10px] font-bold border">Incomplete</span>
      </div>

      <div id="quickActionOtpResult" class="hidden p-3 rounded-2xl bg-emerald-50 border border-emerald-200 text-xs space-y-1.5">
        <div class="flex items-center justify-between gap-2">
          <span class="font-extrabold text-emerald-900">Tautan &amp; OTP TTD Kemenkes Siap</span>
          <span id="quickActionOtpCode" class="px-2 py-0.5 rounded-lg bg-white border border-emerald-300 font-mono font-black text-emerald-800 tracking-widest">-</span>
        </div>
        <div class="flex items-center gap-2 pt-0.5">
          <a id="quickActionInviteLink" href="#" target="_blank" rel="noopener noreferrer" class="text-[11px] font-bold text-[#0f766e] hover:underline truncate flex-1">Buka Tautan TTD</a>
          <button type="button" onclick="copyQuickActionInviteUrl()" class="px-2.5 py-1 rounded-lg bg-white border border-emerald-200 text-emerald-800 text-[10px] font-extrabold hover:bg-emerald-100 cursor-pointer shrink-0">Salin Link</button>
        </div>
      </div>

      <div class="grid grid-cols-1 gap-2">
        <button type="button" onclick="quickActionOpenDetail()" class="w-full p-3 rounded-2xl bg-white hover:bg-teal-50/60 border border-slate-200/90 hover:border-[#16b3ac] transition flex items-center justify-between gap-3 text-left cursor-pointer">
          <div class="flex items-center gap-3 min-w-0">
            <span class="w-9 h-9 rounded-xl bg-teal-50 text-[#0f766e] flex items-center justify-center shrink-0">
              <span class="material-symbols-outlined text-lg">badge</span>
            </span>
            <div class="min-w-0">
              <div class="font-extrabold text-slate-900 text-xs">Buka Halaman Detail &amp; Portofolio</div>
              <div class="text-[11px] text-slate-500 truncate">Lihat logbook, proyeksi 5 tahun, dan dokumen</div>
            </div>
          </div>
          <span class="material-symbols-outlined text-slate-400 text-base shrink-0">chevron_right</span>
        </button>

        <button type="button" onclick="quickActionVerifyModal()" class="w-full p-3 rounded-2xl bg-white hover:bg-sky-50/60 border border-slate-200/90 hover:border-sky-300 transition flex items-center justify-between gap-3 text-left cursor-pointer">
          <div class="flex items-center gap-3 min-w-0">
            <span class="w-9 h-9 rounded-xl bg-sky-50 text-sky-700 flex items-center justify-center shrink-0">
              <span class="material-symbols-outlined text-lg">fact_check</span>
            </span>
            <div class="min-w-0">
              <div class="font-extrabold text-slate-900 text-xs">Ringkasan &amp; Verifikasi SKP Cepat</div>
              <div class="text-[11px] text-slate-500 truncate">Cek 3 ranah KMK 1111/2026 &amp; sahkan berkas</div>
            </div>
          </div>
          <span class="material-symbols-outlined text-slate-400 text-base shrink-0">chevron_right</span>
        </button>

        <button type="button" onclick="quickActionSendReminder('wa')" class="w-full p-3 rounded-2xl bg-white hover:bg-emerald-50/60 border border-slate-200/90 hover:border-emerald-300 transition flex items-center justify-between gap-3 text-left cursor-pointer">
          <div class="flex items-center gap-3 min-w-0">
            <span class="w-9 h-9 rounded-xl bg-emerald-50 text-emerald-700 flex items-center justify-center shrink-0">
              <span class="material-symbols-outlined text-lg">chat</span>
            </span>
            <div class="min-w-0">
              <div class="font-extrabold text-slate-900 text-xs">Kirim WhatsApp Pengingat SKP</div>
              <div class="text-[11px] text-slate-500 truncate">Catat tindak lanjut &amp; buka WhatsApp anggota</div>
            </div>
          </div>
          <span class="material-symbols-outlined text-slate-400 text-base shrink-0">open_in_new</span>
        </button>

        @if($canSendConsentInvite)
        <button type="button" id="btnQuickActionConsentInvite" data-rbac="btn.doctors.consent_invite" onclick="quickActionConsentInvite()" class="w-full p-3 rounded-2xl bg-white hover:bg-amber-50/60 border border-slate-200/90 hover:border-amber-300 transition flex items-center justify-between gap-3 text-left rbac-write rbac-operational cursor-pointer">
          <div class="flex items-center gap-3 min-w-0">
            <span class="w-9 h-9 rounded-xl bg-amber-50 text-amber-700 flex items-center justify-center shrink-0">
              <span class="material-symbols-outlined text-lg">verified_user</span>
            </span>
            <div class="min-w-0">
              <div class="font-extrabold text-slate-900 text-xs">Buat Tautan &amp; OTP TTD Kemenkes</div>
              <div class="text-[11px] text-slate-500 truncate">Generate tautan persetujuan &amp; kode OTP 6 digit</div>
            </div>
          </div>
          <span class="material-symbols-outlined text-slate-400 text-base shrink-0">chevron_right</span>
        </button>
        @endif

        @if($canUploadWorkspaceDoc)
        <button type="button" data-rbac="btn.doctor_detail.upload_doc" onclick="quickActionOpenUpload()" class="w-full p-3 rounded-2xl bg-white hover:bg-teal-50/60 border border-slate-200/90 hover:border-teal-300 transition flex items-center justify-between gap-3 text-left rbac-write rbac-operational cursor-pointer">
          <div class="flex items-center gap-3 min-w-0">
            <span class="w-9 h-9 rounded-xl bg-teal-50 text-[#0f766e] flex items-center justify-center shrink-0">
              <span class="material-symbols-outlined text-lg">upload_file</span>
            </span>
            <div class="min-w-0">
              <div class="font-extrabold text-slate-900 text-xs">Unggah Bukti SKP Cepat</div>
              <div class="text-[11px] text-slate-500 truncate">Input sertifikat/logbook Google Drive dokter ini</div>
            </div>
          </div>
          <span class="material-symbols-outlined text-slate-400 text-base shrink-0">chevron_right</span>
        </button>
        @endif

        <button type="button" onclick="quickActionOpenRepository()" class="w-full p-3 rounded-2xl bg-white hover:bg-slate-50 border border-slate-200/90 hover:border-slate-300 transition flex items-center justify-between gap-3 text-left cursor-pointer">
          <div class="flex items-center gap-3 min-w-0">
            <span class="w-9 h-9 rounded-xl bg-slate-100 text-slate-700 flex items-center justify-center shrink-0">
              <span class="material-symbols-outlined text-lg">folder_open</span>
            </span>
            <div class="min-w-0">
              <div class="font-extrabold text-slate-900 text-xs">Lihat Repositori Dokumen Cloud</div>
              <div class="text-[11px] text-slate-500 truncate">Tinjau atau ubah status dokumen bukti SKP</div>
            </div>
          </div>
          <span class="material-symbols-outlined text-slate-400 text-base shrink-0">chevron_right</span>
        </button>

        <button type="button" onclick="quickActionSendReminder('email')" class="w-full p-3 rounded-2xl bg-white hover:bg-slate-50 border border-slate-200/90 hover:border-slate-300 transition flex items-center justify-between gap-3 text-left cursor-pointer">
          <div class="flex items-center gap-3 min-w-0">
            <span class="w-9 h-9 rounded-xl bg-slate-100 text-slate-700 flex items-center justify-center shrink-0">
              <span class="material-symbols-outlined text-lg">mail</span>
            </span>
            <div class="min-w-0">
              <div class="font-extrabold text-slate-900 text-xs">Kirim Email Pengingat SKP</div>
              <div class="text-[11px] text-slate-500 truncate">Jadwalkan notifikasi pengingat lewat email</div>
            </div>
          </div>
          <span class="material-symbols-outlined text-slate-400 text-base shrink-0">chevron_right</span>
        </button>
      </div>
    </div>

    <x-slot:footer>
      <button type="button" onclick="closeDoctorQuickActionModal()" class="w-full sm:w-auto px-4 py-2 rounded-xl bg-slate-200 hover:bg-slate-300 text-slate-700 font-bold text-xs cursor-pointer">Tutup</button>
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
            <select onchange="${onLimitChangeFn}(this.value)" style="min-height: 0 !important; height: 28px !important; padding: 0 8px !important; font-size: 11px !important;" class="border border-slate-200 rounded-lg bg-white text-slate-700 text-[11px] font-bold focus:outline-none">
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
          <div class="flex items-center justify-between sm:justify-end w-full sm:w-auto gap-1.5">
            ${limitSelectorHtml}
            <div class="flex items-center gap-1.5">
              ${btnsHtml}
            </div>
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
    let workspaceMode = @json($defaultDoctorsView);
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
        const searchQueryParam = params.get('search');
        if (searchQueryParam) {
          const docSearchInput = document.getElementById('searchDoctorInput');
          if (docSearchInput) docSearchInput.value = searchQueryParam;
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
    const CAN_APPROVE_PENDING = @json($canApprovePending);
    const CAN_SEND_CONSENT_INVITE = @json($canSendConsentInvite);
    const CAN_UPLOAD_WORKSPACE_DOC = @json($canUploadWorkspaceDoc);

    function initDoctorSelect2() {
      if (window.jQuery && $.fn.select2) {
        $('#picFilter, #sipStatusFilter, #statusFilter, #institutionFilter, #provinceFilter').select2({
          width: '100%',
          minimumResultsForSearch: window.innerWidth < 640 ? Infinity : 8
        }).on('change', function() {
          applyDoctorFilters();
        }).on('select2:open', function() {
          if (window.innerWidth < 640) {
            window.scrollTo(0, window.scrollY);
          }
        });

        $('#newDocProv, #newDocInstId, #newDocAssignedTo, #newDocStatus').select2({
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
            ? 'px-3.5 py-1.5 rounded-lg bg-white text-slate-900 text-xs font-extrabold shadow-2xs transition cursor-pointer'
            : 'px-3.5 py-1.5 rounded-lg text-slate-600 hover:text-slate-900 text-xs font-semibold transition cursor-pointer';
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
            : 'px-3 py-1 rounded-lg text-slate-600 hover:text-slate-900 transition font-semibold cursor-pointer';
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
          const pctTone = stats.isComplete
            ? 'bg-teal-50 text-[#0f766e] border-teal-200/80'
            : (stats.pct >= 75 ? 'bg-emerald-50 text-emerald-700 border-emerald-200/80' : (stats.pct >= 45 ? 'bg-amber-50 text-amber-800 border-amber-200/80' : 'bg-rose-50 text-rose-700 border-rose-200/80'));

          return `
            <div onclick="selectWorkspaceDoctor('${escapeHtml(d.id)}')" data-doc-card="${escapeHtml(d.id)}"
              class="p-3.5 rounded-2xl border transition cursor-pointer ${isSelected
                ? 'bg-white border-[#16b3ac] ring-2 ring-[#16b3ac]/15 shadow-xs'
                : 'bg-white/75 border-slate-200/80 hover:border-slate-300 hover:bg-white'}">
              <div class="flex items-start justify-between gap-2.5">
                <div class="flex items-center gap-2.5 min-w-0">
                  <div class="w-9 h-9 rounded-xl ${isSelected ? 'bg-[#0f766e] text-white' : 'bg-teal-50 text-[#0f766e] border border-teal-200/70'} font-extrabold text-xs flex items-center justify-center shrink-0">
                    ${escapeHtml(d.initials || 'DR')}
                  </div>
                  <div class="min-w-0">
                    <div class="font-bold text-slate-900 text-xs truncate">${escapeHtml(d.name)}</div>
                    <div class="text-[11px] text-slate-500 truncate">${escapeHtml(d.branch || '-')} &bull; ${escapeHtml(d.hospital || '-')}</div>
                  </div>
                </div>
                <button type="button" onclick="event.stopPropagation(); openDoctorDetail('${escapeHtml(d.id)}')" aria-label="Buka Portofolio Penuh ${escapeHtml(d.name)}" title="Buka Portofolio Penuh"
                  class="w-7 h-7 rounded-lg border border-slate-200/80 bg-white/90 hover:bg-slate-50 text-slate-500 flex items-center justify-center shrink-0 cursor-pointer">
                  <span class="material-symbols-outlined text-sm">open_in_new</span>
                </button>
              </div>
              <div class="mt-2.5 flex items-center justify-between gap-2">
                <div class="flex items-center gap-1.5 flex-wrap">
                  <span class="px-2 py-0.5 rounded-full text-[10px] font-bold border ${prio.cls}">
                    ${prio.label}
                  </span>
                  <span class="text-[11px] text-slate-500 font-mono tabular-nums">Tahun ke-${d.currentYear || 5} &bull; ${formatNumberID(stats.achieved)} SKP</span>
                </div>
                <div class="px-2 py-0.5 rounded-lg border ${pctTone} font-mono font-bold text-[11px] tabular-nums shrink-0" title="${stats.pct}% terpenuhi">
                  ${stats.pct}%
                </div>
              </div>
            </div>
          `;
        }).join('');

        const sentinelHtml = remaining > 0
          ? `
            <div id="workspaceLoadMoreSentinel" class="py-3 text-center">
              <button type="button" onclick="loadMoreWorkspaceDoctors(true)" class="px-3.5 py-1.5 rounded-full bg-white hover:bg-teal-50 text-[#0f766e] border border-teal-200 text-[11px] font-bold shadow-2xs transition inline-flex items-center gap-1.5 cursor-pointer">
                <span class="material-symbols-outlined text-sm">expand_more</span>
                <span>Tampilkan ${Math.min(WORKSPACE_BATCH_SIZE, remaining)} lagi (${remaining} tersisa)</span>
              </button>
            </div>
          `
          : '';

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
                Menampilkan <strong class="text-slate-900">${visibleCount}</strong> dari <strong class="text-slate-900">${total}</strong> anggota
              </span>
              ${visibleCount > WORKSPACE_BATCH_SIZE
                ? '<button type="button" onclick="scrollWorkspaceToTop()" class="text-[#16b3ac] font-bold hover:underline cursor-pointer">Kembali ke Atas &uarr;</button>'
                : ''}
            </div>
          `;
      }
    }

    function formatDomainLabel(raw) {
      const upper = String(raw || '').toUpperCase();
      if (upper === 'PEMBELAJARAN') return 'Pembelajaran';
      if (upper === 'PELAYANAN') return 'Pelayanan';
      if (upper === 'PENGABDIAN') return 'Pengabdian';
      return raw || 'Pembelajaran';
    }

    function formatEntryStatusLabel(raw) {
      const upper = String(raw || '').toUpperCase();
      if (upper === 'DONE') return 'Disahkan';
      if (upper === 'SUBMITTED' || upper === 'PENDING') return 'Menunggu Verifikasi';
      if (upper === 'NOT_SUBMITTED') return 'Draf';
      if (upper === 'REJECTED') return 'Ditolak';
      return raw || '-';
    }

    function invalidateWorkspaceCache() {
      Object.keys(workspaceCache).forEach(k => { delete workspaceCache[k]; });
    }

    function bumpMyActionCounters() {
      ['myActionsTodayCount', 'myActionsMonthCount'].forEach(elId => {
        const el = document.getElementById(elId);
        if (el) {
          const cur = parseInt((el.innerText || '0').replace(/[^0-9]/g, ''), 10) || 0;
          el.innerText = String(cur + 1);
        }
      });
    }

    function buildDefaultWaFollowUpMessage(doc, stats, gapPemb, gapPel, gapPeng) {
      if (!doc || !stats) return '';
      if (stats.isComplete) {
        return `Dengan hormat ${doc.name} (${doc.branch || doc.province || 'POGI'}), kami sampaikan bahwa pemenuhan 160 SKP Anda telah lengkap. Pengurus POGI siap memproses surat rekomendasi perpanjangan SIP Anda (${doc.sipNumber || '-'}).`;
      }
      const gaps = [];
      if (gapPemb > 0) gaps.push(`Pembelajaran kurang ${formatNumberID(gapPemb.toFixed(1))} SKP`);
      if (gapPel > 0) gaps.push(`Pelayanan kurang ${formatNumberID(gapPel.toFixed(1))} SKP`);
      if (gapPeng > 0) gaps.push(`Pengabdian kurang ${formatNumberID(gapPeng.toFixed(1))} SKP`);
      const gapText = gaps.length > 0 ? gaps.join(', ') : `kekurangan ${formatNumberID(Math.max(0, stats.target - stats.achieved).toFixed(1))} SKP`;
      return `Dengan hormat ${doc.name} (${doc.branch || 'POGI'}), kami sampaikan pengingat pemenuhan 160 SKP (${gapText}). Mohon mengunggah bukti kegiatan pada tautan Google Drive sebelum batas pelaporan akhir bulan ini.`;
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
      const setTxt = (id, val, withTitle = false) => {
        const el = document.getElementById(id);
        if (el) {
          el.innerText = val;
          if (withTitle) el.title = val;
        }
      };

      setTxt('wsAvatar', doc.initials || 'DR');
      setTxt('wsDoctorName', doc.name || '-', true);
      setTxt('wsPogiId', doc.pogiId || '#POGI');
      setTxt('wsMetaBranch', doc.branch || '-', true);
      setTxt('wsBottomHospital', doc.hospital || '-', true);
      setTxt('wsMetaPic', doc.assignedTo || 'Belum Ditentukan');
      setTxt('wsProcessSub', `${doc.currentYearLabel || 'Tahun ke-5'} (${doc.remainingMonthsLabel || 'Aktif'})`);

      const statusBadge = document.getElementById('wsStatusBadge');
      if (statusBadge) {
        statusBadge.innerText = stats.isComplete ? 'Memenuhi Syarat (160 SKP)' : 'Belum Terpenuhi';
        statusBadge.className = `px-2.5 py-0.5 rounded-full text-[10px] font-black border whitespace-nowrap shrink-0 ${stats.isComplete ? 'bg-emerald-50 text-[#16b3ac] border-emerald-200' : 'bg-rose-50 text-rose-700 border-rose-200'}`;
      }

      // Header Compact Score Summary
      setTxt('wsGaugeCredits', `${formatNumberID(stats.achieved)} / ${formatNumberID(stats.target)} SKP`);
      const pctBadgeEl = document.getElementById('wsGaugePctBadge');
      if (pctBadgeEl) {
        pctBadgeEl.innerText = `${stats.pct}%`;
        pctBadgeEl.className = `px-2.5 py-1 rounded-lg font-mono font-extrabold text-xs tabular-nums border shrink-0 ${stats.isComplete ? 'bg-teal-50 text-[#0f766e] border-teal-200' : (stats.pct >= 75 ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : (stats.pct >= 45 ? 'bg-amber-50 text-amber-800 border-amber-200' : 'bg-rose-50 text-rose-700 border-rose-200'))}`;
      }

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
        { label: 'Kelayakan SIP', done: stats.isComplete, sub: stats.pendingCredits > 0 ? 'Berkas Masuk' : (stats.isComplete ? 'Siap Ajukan' : 'Verifikasi') },
      ];
      let firstOpenIdx = steps.findIndex(s => !s.done);
      const stepsEl = document.getElementById('wsProcessSteps');
      if (stepsEl) {
        stepsEl.innerHTML = steps.map((st, idx) => {
          const isCurrent = idx === firstOpenIdx;
          const cls = st.done
            ? 'bg-emerald-50/85 border-emerald-200/90 text-emerald-800'
            : (isCurrent ? 'bg-teal-50/90 border-[#16b3ac] text-[#0f766e]' : 'bg-slate-50/80 border-slate-200/80 text-slate-600');
          const ic = st.done ? 'check_circle' : (isCurrent ? 'pending' : 'radio_button_unchecked');
          return `
            <div class="ws-step-tile px-2.5 py-2 rounded-xl border ${cls} flex items-center gap-2 min-w-0">
              <span class="material-symbols-outlined text-base shrink-0">${ic}</span>
              <div class="min-w-0">
                <div class="font-bold text-[11px] truncate">${st.label}</div>
                <div class="text-[11px] font-mono tabular-nums truncate opacity-85">${st.sub}</div>
              </div>
            </div>
          `;
        }).join('');
      }

      // LANGKAH 1: Pending badge default before async remote load
      setTxt('wsInlinePendingBadge', stats.pendingCredits > 0 ? `+${formatNumberID(stats.pendingCredits)} SKP` : '0 Berkas');

      // LANGKAH 2: Kekurangan 3 Ranah & SATUSEHAT
      const gapPel = Math.max(0, stats.pelayanan.target - stats.pelayanan.achieved);
      const gapPemb = Math.max(0, stats.pembelajaran.target - stats.pembelajaran.achieved);
      const gapPeng = Math.max(0, stats.pengabdian.target - stats.pengabdian.achieved);
      const gapTot = Math.max(0, stats.target - stats.achieved);

      const step2Pill = document.getElementById('wsStep2StatusPill');
      if (step2Pill) {
        step2Pill.innerText = stats.isComplete ? 'Memenuhi Syarat' : `Kurang ${formatNumberID(gapTot.toFixed(1))} SKP`;
        step2Pill.className = `px-2 py-0.5 rounded-full text-[10px] font-black border ${stats.isComplete ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : 'bg-rose-50 text-rose-700 border-rose-200'}`;
      }
      if (stats.isComplete) {
        setTxt('wsStep2DeficitTitle', 'Seluruh Ranah Memenuhi Syarat Minimum');
        setTxt('wsStep2DeficitDetail', 'Ranah Pembelajaran, Pelayanan, dan Pengabdian telah memenuhi ambang KMK 1111/2026.');
      } else {
        const deficits = [];
        if (gapPemb > 0) deficits.push(`Pembelajaran kurang ${formatNumberID(gapPemb.toFixed(1))} SKP`);
        if (gapPel > 0) deficits.push(`Pelayanan kurang ${formatNumberID(gapPel.toFixed(1))} SKP`);
        if (gapPeng > 0) deficits.push(`Pengabdian kurang ${formatNumberID(gapPeng.toFixed(1))} SKP`);
        if (deficits.length === 0 && gapTot > 0) deficits.push(`Total akumulasi kurang ${formatNumberID(gapTot.toFixed(1))} SKP`);
        setTxt('wsStep2DeficitTitle', 'Kekurangan Kredit Ranah SKP');
        setTxt('wsStep2DeficitDetail', deficits.join(' • '));
      }
      setTxt('wsStep2KemenkesTime', 'Memuat...');

      // LANGKAH 3: Pengingat WA & Kontak
      setTxt('wsCardPhone', doc.phone || '-');
      setTxt('wsCardEmail', doc.email || '-');
      setTxt('wsStep3LastFollowup', 'Memuat...');
      const waTextarea = document.getElementById('wsQuickWaMessage');
      if (waTextarea) {
        waTextarea.value = buildDefaultWaFollowUpMessage(doc, stats, gapPemb, gapPel, gapPeng);
        waTextarea.scrollTop = 0;
      }
      const otpPillReset = document.getElementById('wsInviteOtpPill');
      if (otpPillReset) otpPillReset.classList.add('hidden');

      // LANGKAH 4: Status & Rekomendasi SIP
      setTxt('wsCardSip', doc.sipNumber || '-');
      setTxt('wsCardSipExp', doc.sipExpiry || '-');
      setTxt('wsStep4SipStage', 'Memuat...');
      const sipStatus = doc.sipStatus || 'AKTIF';
      const sipBadgeEl = document.getElementById('wsStep4SipBadge');
      if (sipBadgeEl) {
        if (sipStatus === 'EXPIRED') {
          sipBadgeEl.innerText = 'SIP Kedaluwarsa';
          sipBadgeEl.className = 'px-2 py-0.5 rounded-full text-[10px] font-black border bg-rose-50 text-rose-700 border-rose-200';
        } else if (sipStatus === 'AKAN_HABIS') {
          sipBadgeEl.innerText = doc.sipDaysLeft !== null && doc.sipDaysLeft !== undefined ? `Sisa ${doc.sipDaysLeft} Hari` : 'Segera Berakhir';
          sipBadgeEl.className = 'px-2 py-0.5 rounded-full text-[10px] font-black border bg-amber-50 text-amber-800 border-amber-200';
        } else {
          sipBadgeEl.innerText = 'SIP Aktif';
          sipBadgeEl.className = 'px-2 py-0.5 rounded-full text-[10px] font-black border bg-emerald-50 text-emerald-700 border-emerald-200';
        }
      }

      // Tab 2: Komposisi 3 Ranah cards
      const reg = window.ACTIVE_REGULATION_SETTINGS || {};
      const domains = [
        { title: '1. Pembelajaran', ach: stats.pembelajaran.achieved, min: stats.pembelajaran.target, max: Number(reg.max_pembelajaran_credits || 64), tone: 'emerald' },
        { title: '2. Pelayanan', ach: stats.pelayanan.achieved, min: stats.pelayanan.target, max: Number(reg.max_pelayanan_credits || 128), tone: 'sky' },
        { title: '3. Pengabdian', ach: stats.pengabdian.achieved, min: stats.pengabdian.target, max: Number(reg.max_pengabdian_credits || 16), tone: 'amber' },
      ];
      const domGridEl = document.getElementById('wsDomainsDetailGrid');
      if (domGridEl) {
        domGridEl.innerHTML = domains.map(dom => {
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
      }

      // Tab 4: Network / Faskes & STR/SIP Card
      const netEl = document.getElementById('wsNetworkDetailContainer');
      if (netEl) {
        netEl.innerHTML = `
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
      }

      loadWorkspaceLazyData(doc.id);
    }

    async function loadWorkspaceLazyData(docId, force = false) {
      if (!docId) return;
      if (!force && workspaceCache[docId]) {
        applyWorkspaceRemoteData(docId, workspaceCache[docId]);
        return;
      }

      const miniEl = document.getElementById('wsMiniTimeline');
      if (miniEl) miniEl.innerHTML = '<div class="text-slate-400 py-3 text-center">Memuat riwayat SKP...</div>';
      const logsEl = document.getElementById('wsAdminLogsList');
      if (logsEl) logsEl.innerHTML = '<div class="text-slate-400 py-3 text-center">Memuat jejak aksi admin...</div>';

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
          if (miniEl) miniEl.innerHTML = '<div class="text-slate-400 py-3 text-center">Riwayat SKP tersedia di Portofolio Lengkap.</div>';
          if (logsEl) logsEl.innerHTML = '<div class="text-slate-400 py-3 text-center">Belum ada log audit admin untuk dokter ini.</div>';
        }
      }
    }

    function applyWorkspaceRemoteData(docId, data) {
      const entries = Array.isArray(data.entries) ? data.entries : [];
      const docs = Array.isArray(data.documents) ? data.documents : [];
      const pendingItems = Array.isArray(data.pending_items) ? data.pending_items : [];
      const adminLogs = Array.isArray(data.admin_logs) ? data.admin_logs : [];
      const sipApp = data.sip_application || null;

      // Step 1: Inline Verification Queue
      const pendingBox = document.getElementById('wsInlinePendingBox');
      const pendingEmpty = document.getElementById('wsInlinePendingEmpty');
      const pendingList = document.getElementById('wsInlinePendingList');
      const pendingBadge = document.getElementById('wsInlinePendingBadge');
      if (pendingBadge) {
        pendingBadge.innerText = `${pendingItems.length} Berkas`;
      }
      if (pendingBox && pendingList) {
        if (pendingItems.length > 0 && CAN_APPROVE_PENDING) {
          if (pendingEmpty) pendingEmpty.classList.add('hidden');
          pendingBox.classList.remove('hidden');
          pendingList.innerHTML = pendingItems.map(item => `
            <div class="p-2.5 rounded-xl bg-amber-50/75 border border-amber-200/80 text-[11px] space-y-1.5">
              <div class="flex items-start justify-between gap-2">
                <div class="min-w-0">
                  <div class="font-bold text-slate-900 truncate">${escapeHtml(item.file_name)}</div>
                  <div class="text-[10px] text-slate-500">${escapeHtml(formatDomainLabel(item.domain))} &bull; <span class="font-mono font-bold text-[#16b3ac]">+${formatNumberID(item.credit)} SKP</span></div>
                </div>
                ${item.drive_url ? `<a href="${escapeHtml(item.drive_url)}" target="_blank" rel="noopener noreferrer" class="text-[10px] font-bold text-[#16b3ac] hover:underline shrink-0">Lihat Berkas &rarr;</a>` : ''}
              </div>
              <div class="flex items-center gap-1.5">
                <input id="verifyCredit-${escapeHtml(item.doc_id)}" type="number" step="0.5" min="0" max="160" value="${Number(item.credit || 0)}" title="Tetapkan / koreksi nilai kredit SKP" class="w-16 px-2 py-1 rounded-lg bg-white border border-amber-300 text-[10px] font-mono font-bold text-slate-900 shrink-0 focus:outline-none focus:ring-1 focus:ring-[#16b3ac]" />
                <button type="button" onclick="handleInlineDocVerify('${escapeHtml(docId)}', '${escapeHtml(item.doc_id)}', 'DONE')"
                  class="flex-1 py-1 px-2 rounded-lg bg-[#16b3ac] hover:bg-[#129993] text-white text-[10px] font-extrabold transition cursor-pointer">
                  &check; Sahkan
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
          if (pendingEmpty) pendingEmpty.classList.remove('hidden');
        }
      }

      // Step 2: Kemenkes Sync Timestamp
      const kemenkesEl = document.getElementById('wsStep2KemenkesTime');
      if (kemenkesEl) {
        kemenkesEl.innerText = data.last_kemenkes_check || 'Belum pernah diperiksa';
      }

      // Step 3: Last WA Follow-up
      const followUpEl = document.getElementById('wsStep3LastFollowup');
      if (followUpEl) {
        followUpEl.innerText = data.last_followup
          ? `Terkirim: ${data.last_followup.date}`
          : 'Belum pernah dikirim';
      }

      // Step 4: SIP Pipeline Stage
      const sipStageEl = document.getElementById('wsStep4SipStage');
      if (sipStageEl) {
        sipStageEl.innerText = sipApp
          ? `${sipApp.code} • ${sipApp.stage} (${sipApp.updated_at})`
          : 'Belum ada pengajuan';
      }

      // Bottom Left: Catatan Kegiatan SKP Terbaru
      const miniEl = document.getElementById('wsMiniTimeline');
      if (miniEl) {
        miniEl.innerHTML = entries.length === 0
          ? '<div class="text-slate-500 py-3 text-center">Belum ada catatan kegiatan SKP.</div>'
          : entries.slice(0, 4).map(e => `
              <div class="ws-soft-well px-3 py-2 flex items-center justify-between gap-2">
                <div class="min-w-0">
                  <div class="font-bold text-slate-800 truncate">${escapeHtml(e.title)}</div>
                  <div class="text-[11px] text-slate-500 mt-0.5">${escapeHtml(formatDomainLabel(e.domain))} &bull; ${escapeHtml(e.date)} &bull; ${escapeHtml(formatEntryStatusLabel(e.status))}</div>
                </div>
                <span class="font-mono font-bold tabular-nums ${e.status === 'DONE' ? 'text-[#0f766e]' : 'text-amber-700'} shrink-0">+${formatNumberID(e.credit)} SKP</span>
              </div>
            `).join('');
      }

      // Bottom Right: Riwayat Tindakan Pengelola
      const logsEl = document.getElementById('wsAdminLogsList');
      if (logsEl) {
        logsEl.innerHTML = adminLogs.length === 0
          ? '<div class="text-slate-500 py-3 text-center">Belum ada catatan tindakan pengelola untuk anggota ini.</div>'
          : adminLogs.map(log => `
              <div class="ws-soft-well px-3 py-2 flex items-center justify-between gap-2">
                <div class="min-w-0">
                  <div class="font-bold text-slate-800 truncate">${escapeHtml(log.action)}</div>
                  <div class="text-[11px] text-slate-500 truncate mt-0.5">Oleh: ${escapeHtml(log.actor)}</div>
                </div>
                <span class="text-[11px] font-mono tabular-nums text-slate-500 shrink-0">${escapeHtml(log.date)}</span>
              </div>
            `).join('');
      }

      const fullTimelineEl = document.getElementById('wsFullTimelineContainer');
      if (fullTimelineEl) {
        const entriesHtml = entries.length === 0
          ? '<div class="text-slate-400">Belum ada catatan kegiatan SKP.</div>'
          : entries.map(e => `
              <div class="p-2.5 rounded-xl bg-slate-50 border border-slate-200/70 flex items-center justify-between gap-2">
                <div class="min-w-0">
                  <div class="font-bold text-slate-900 truncate">${escapeHtml(e.title)}</div>
                  <div class="text-[10px] text-slate-500">${escapeHtml(formatDomainLabel(e.domain))} &bull; ${escapeHtml(e.date)} &bull; ${escapeHtml(formatEntryStatusLabel(e.status))}</div>
                </div>
                <span class="font-mono font-black text-[#16b3ac] shrink-0">+${formatNumberID(e.credit)} SKP</span>
              </div>
            `).join('');

        const docsHtml = docs.length === 0
          ? '<div class="text-slate-400">Belum ada berkas bukti yang diunggah.</div>'
          : docs.map(d => `
              <div class="p-2.5 rounded-xl bg-slate-50 border border-slate-200/70 flex items-center justify-between gap-2">
                <div class="min-w-0">
                  <div class="font-bold text-slate-900 truncate">${escapeHtml(d.file_name)}</div>
                  <div class="text-[10px] text-slate-500">Diunggah: ${escapeHtml(d.uploaded_at)} &bull; ${escapeHtml(d.sync_status === 'TERVERIFIKASI' ? 'Disahkan' : 'Menunggu Verifikasi')}</div>
                </div>
                <a href="${escapeHtml(d.drive_url)}" target="_blank" rel="noopener noreferrer" class="px-2.5 py-1 rounded-lg bg-white border border-slate-200 text-[#16b3ac] font-bold text-[10px] shrink-0 hover:bg-emerald-50">Lihat Berkas &rarr;</a>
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

    async function trackAndOpenKemenkesForSelected() {
      const doc = (LIVE_DATABASE_DOCTORS || []).find(d => d.id === selectedDoctorId);
      if (!doc) {
        if (typeof showToast === 'function') showToast('Pilih dokter terlebih dahulu.', 'warning');
        return;
      }

      window.open('https://satusehat.kemkes.go.id/sdmk', '_blank', 'noopener,noreferrer');

      try {
        const res = await fetch('/kemenkes/track-access', {
          method: 'POST',
          headers: {
            'Content-Type': 'application/json',
            'Accept': 'application/json',
            'X-CSRF-TOKEN': '{{ csrf_token() }}'
          },
          body: JSON.stringify({
            doctor_id: doc.id,
            doctor_name: doc.name,
            source: 'admin_workstation'
          })
        });
        const data = await res.json();
        if (res.ok && data.success) {
          bumpMyActionCounters();
          const kemEl = document.getElementById('wsStep2KemenkesTime');
          if (kemEl) kemEl.innerText = data.timestamp ? `${data.timestamp} (Baru diperiksa)` : 'Baru saja diperiksa';
          invalidateWorkspaceCache();
          loadWorkspaceLazyData(doc.id, true);
          if (typeof showToast === 'function') showToast(`Pemeriksaan SATUSEHAT untuk ${doc.name} telah dicatat.`, 'success');
        }
      } catch (err) {
        if (typeof showToast === 'function') showToast('Portal SATUSEHAT dibuka; gagal mencatat pemeriksaan ke server.', 'warning');
      }
    }

    function openQuickUploadModal() {
      const doc = (LIVE_DATABASE_DOCTORS || []).find(d => d.id === selectedDoctorId);
      if (!doc) {
        if (typeof showToast === 'function') showToast('Pilih anggota terlebih dahulu.', 'warning');
        return;
      }
      const labelEl = document.getElementById('quickUploadDoctorLabel');
      if (labelEl) labelEl.innerText = `${doc.name} (${doc.pogiId || '-'} • ${doc.branch || doc.province || ''})`;
      const fileEl = document.getElementById('quickUploadFilename');
      const driveEl = document.getElementById('quickUploadDriveUrl');
      if (fileEl) fileEl.value = '';
      if (driveEl) driveEl.value = '';

      const modal = document.getElementById('quickUploadSkpModal');
      if (modal) modal.classList.remove('hidden');
    }

    function closeQuickUploadModal() {
      const modal = document.getElementById('quickUploadSkpModal');
      if (modal) modal.classList.add('hidden');
    }

    async function submitQuickUploadForm(e) {
      if (e) e.preventDefault();
      const doc = (LIVE_DATABASE_DOCTORS || []).find(d => d.id === selectedDoctorId);
      if (!doc) return;

      const filename = document.getElementById('quickUploadFilename')?.value?.trim() || '';
      const category = document.getElementById('quickUploadCategory')?.value || 'Pembelajaran';
      const skpValue = Number(document.getElementById('quickUploadSkpValue')?.value || 0);
      const driveUrl = document.getElementById('quickUploadDriveUrl')?.value?.trim() || '';
      const submitNow = document.getElementById('quickUploadSubmitNow')?.checked !== false;

      if (!filename || !driveUrl) {
        if (typeof showToast === 'function') showToast('Nama kegiatan dan tautan Google Drive wajib diisi.', 'warning');
        return;
      }

      const btn = document.getElementById('btnQuickUploadSubmit');
      if (btn) { btn.disabled = true; btn.classList.add('opacity-60'); }

      try {
        const res = await fetch(`/doctors/${encodeURIComponent(doc.id)}/documents`, {
          method: 'POST',
          headers: {
            'Content-Type': 'application/json',
            'Accept': 'application/json',
            'X-CSRF-TOKEN': '{{ csrf_token() }}'
          },
          body: JSON.stringify({
            filename: filename,
            category: category,
            skp_value: skpValue,
            google_drive_url: driveUrl,
            submit_now: submitNow
          })
        });
        const data = await res.json();
        if (res.ok && data.success) {
          if (submitNow) {
            doc.pendingCredits = Number((Number(doc.pendingCredits || 0) + skpValue).toFixed(1));
          }
          doc.lastActivity = submitNow ? 'Diajukan untuk verifikasi' : 'Disimpan sebagai draf';
          bumpMyActionCounters();
          invalidateWorkspaceCache();
          closeQuickUploadModal();
          renderAdminWorkAgenda();
          applyDoctorFilters();
          loadWorkspaceLazyData(doc.id, true);
          if (typeof showToast === 'function') showToast(`Berkas "${filename}" berhasil diunggah untuk verifikasi.`, 'success');
        } else {
          if (typeof showToast === 'function') showToast(data.message || 'Gagal mengunggah berkas SKP.', 'error');
        }
      } catch (err) {
        if (typeof showToast === 'function') showToast('Gagal terhubung ke server saat mengunggah berkas.', 'error');
      } finally {
        if (btn) { btn.disabled = false; btn.classList.remove('opacity-60'); }
      }
    }

    async function sendCustomDoctorFollowUp(channel = 'wa') {
      const doc = (LIVE_DATABASE_DOCTORS || []).find(d => d.id === selectedDoctorId);
      if (!doc) return;
      const customMsg = document.getElementById('wsQuickWaMessage')?.value?.trim() || '';
      if (!customMsg) {
        if (typeof showToast === 'function') showToast('Mohon lengkapi isi pesan pengingat terlebih dahulu.', 'warning');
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
            channels: [channel === 'wa' ? 'whatsapp' : 'email'],
            message: customMsg
          })
        });
        const data = await res.json();
        if (res.ok && data.success) {
          bumpMyActionCounters();
          const fEl = document.getElementById('wsStep3LastFollowup');
          if (fEl) fEl.innerText = 'Baru saja dijadwalkan';
          invalidateWorkspaceCache();
          loadWorkspaceLazyData(doc.id, true);
          const waUrl = channel === 'wa' ? data.recipients?.[0]?.wa_url : null;
          if (waUrl) {
            window.open(waUrl, '_blank', 'noopener,noreferrer');
          }
          if (typeof showToast === 'function') {
            showToast(waUrl
              ? `Pengingat untuk ${doc.name} dicatat & membuka WhatsApp Web/App.`
              : `Pengingat untuk ${doc.name} telah dicatat.`, 'success');
          }
        } else {
          if (typeof showToast === 'function') showToast(data.message || 'Gagal menjadwalkan pengingat.', 'error');
        }
      } catch (err) {
        if (typeof showToast === 'function') showToast('Gagal menghubungi server untuk pengiriman pengingat.', 'error');
      }
    }

    function formatWhatsAppDigits(rawPhone) {
      let digits = String(rawPhone || '').replace(/\D+/g, '');
      if (!digits) return '';
      if (digits.startsWith('0')) return '62' + digits.substring(1);
      if (!digits.startsWith('62')) return '62' + digits;
      return digits;
    }

    function openDirectWhatsAppChat() {
      const doc = (LIVE_DATABASE_DOCTORS || []).find(d => d.id === selectedDoctorId);
      const cleanPhone = doc && doc.phone && doc.phone !== '-' ? formatWhatsAppDigits(doc.phone) : '';
      if (!cleanPhone) {
        if (typeof showToast === 'function') showToast('Nomor WhatsApp anggota tidak tersedia.', 'warning');
        return;
      }
      const customMsg = document.getElementById('wsQuickWaMessage')?.value?.trim() || '';
      window.open(`https://wa.me/${cleanPhone}?text=${encodeURIComponent(customMsg)}`, '_blank', 'noopener,noreferrer');
    }

    let isGeneratingWsConsentInvite = false;

    async function generateDoctorConsentInvite(docId) {
      const res = await fetch('/doctors/' + encodeURIComponent(docId) + '/consent-invite', {
        method: 'POST',
        headers: {
          'Accept': 'application/json',
          'X-CSRF-TOKEN': '{{ csrf_token() }}'
        }
      });
      const data = await res.json();
      if (!res.ok || !data.success) {
        throw new Error(data.message || 'Gagal membuat tautan TTD.');
      }
      if (data.invite_url) {
        try { await navigator.clipboard?.writeText(data.invite_url); } catch (e) {}
      }
      if (data.wa_url) {
        window.open(data.wa_url, '_blank', 'noopener,noreferrer');
      }
      return data;
    }

    async function sendConsentInviteFromWorkspace() {
      if (!selectedDoctorId || isGeneratingWsConsentInvite) return;
      isGeneratingWsConsentInvite = true;
      const btn = document.getElementById('wsBtnSendConsentInvite');
      const originalHtml = btn ? btn.innerHTML : '';
      if (btn) {
        btn.disabled = true;
        btn.innerHTML = '<span class="material-symbols-outlined text-sm animate-spin">progress_activity</span><span>Membuat Tautan &amp; OTP...</span>';
      }
      try {
        const data = await generateDoctorConsentInvite(selectedDoctorId);
        const msgBox = document.getElementById('wsQuickWaMessage');
        if (msgBox && data.wa_message) {
          msgBox.value = data.wa_message;
          msgBox.scrollTop = 0;
        }
        const otpPill = document.getElementById('wsInviteOtpPill');
        const otpCodeEl = document.getElementById('wsInviteOtpCode');
        if (otpPill && otpCodeEl && data.otp_code) {
          otpCodeEl.innerText = data.otp_code;
          otpPill.classList.remove('hidden');
        }
        if (typeof showToast === 'function') showToast('Tautan khusus & Kode OTP TTD Kemenkes siap dikirim!', 'success');
      } catch (err) {
        if (typeof showToast === 'function') showToast(pogiFormatError(err, 'Gagal menghubungi server.'), 'error');
      } finally {
        setTimeout(() => {
          isGeneratingWsConsentInvite = false;
          if (btn) {
            btn.disabled = false;
            if (originalHtml) btn.innerHTML = originalHtml;
          }
        }, 2500);
      }
    }

    let quickActionDocId = null;
    let quickActionLastInviteUrl = '';
    let isGeneratingQuickActionInvite = false;

    function openDoctorQuickActionModal(docId) {
      const doc = (LIVE_DATABASE_DOCTORS || []).find(d => d.id === docId);
      if (!doc) return;
      quickActionDocId = doc.id;
      quickActionLastInviteUrl = '';

      const stats = calculateDoctorStats(doc);
      const initials = doc.initials || doc.avatar || 'DR';
      const avatarEl = document.getElementById('quickActionAvatar');
      const nameEl = document.getElementById('quickActionDoctorName');
      const metaEl = document.getElementById('quickActionDoctorMeta');
      const skpEl = document.getElementById('quickActionSkpSummary');
      const badgeEl = document.getElementById('quickActionStatusBadge');
      const otpBox = document.getElementById('quickActionOtpResult');

      if (avatarEl) avatarEl.innerText = initials;
      if (nameEl) nameEl.innerText = doc.name || 'Anggota POGI';
      if (metaEl) metaEl.innerText = `${doc.pogiId || '-'} • ${doc.branch || doc.province || '-'}`;
      if (skpEl) skpEl.innerText = `${formatNumberID(stats.achieved)} / ${formatNumberID(stats.target)} SKP`;
      if (badgeEl) {
        badgeEl.innerText = stats.isComplete ? 'Complete' : 'Incomplete';
        badgeEl.className = `px-2.5 py-0.5 rounded-full text-[10px] font-bold border ${stats.isComplete ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : 'bg-rose-50 text-rose-700 border-rose-200'}`;
      }
      if (otpBox) otpBox.classList.add('hidden');

      const modal = document.getElementById('doctorQuickActionModal');
      if (modal) {
        if (!modal.dataset.quickActionBound) {
          modal.dataset.quickActionBound = '1';
          modal.addEventListener('click', (e) => {
            if (e.target === modal) closeDoctorQuickActionModal();
          });
          document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape' && !modal.classList.contains('hidden')) {
              closeDoctorQuickActionModal();
            }
          });
        }
        modal.classList.remove('hidden');
      }
    }

    function closeDoctorQuickActionModal() {
      const modal = document.getElementById('doctorQuickActionModal');
      if (modal) modal.classList.add('hidden');
    }

    function quickActionOpenDetail() {
      if (!quickActionDocId) return;
      openDoctorDetail(quickActionDocId);
    }

    function quickActionOpenRepository() {
      if (!quickActionDocId) return;
      window.location.href = '/doctor-detail?id=' + encodeURIComponent(quickActionDocId) + '&tab=repository';
    }

    function quickActionVerifyModal() {
      const targetId = quickActionDocId;
      closeDoctorQuickActionModal();
      if (targetId) openDoctorDetailModal(targetId);
    }

    function quickActionOpenUpload() {
      const targetId = quickActionDocId;
      closeDoctorQuickActionModal();
      if (!targetId) return;
      selectedDoctorId = targetId;
      openQuickUploadModal();
    }

    async function quickActionSendReminder(channel) {
      const targetId = quickActionDocId;
      closeDoctorQuickActionModal();
      if (!targetId) return;
      selectedDoctorId = targetId;
      activeDoctorId = targetId;
      await sendDoctorReminder(channel);
    }

    async function quickActionConsentInvite() {
      if (!quickActionDocId || isGeneratingQuickActionInvite) return;
      isGeneratingQuickActionInvite = true;
      const btn = document.getElementById('btnQuickActionConsentInvite');
      const originalHtml = btn ? btn.innerHTML : '';
      if (btn) {
        btn.disabled = true;
        btn.classList.add('opacity-60');
      }
      try {
        const data = await generateDoctorConsentInvite(quickActionDocId);
        quickActionLastInviteUrl = data.invite_url || '';
        const otpBox = document.getElementById('quickActionOtpResult');
        const otpCodeEl = document.getElementById('quickActionOtpCode');
        const linkEl = document.getElementById('quickActionInviteLink');
        if (otpCodeEl) otpCodeEl.innerText = data.otp_code || '-';
        if (linkEl && data.invite_url) linkEl.href = data.invite_url;
        if (otpBox) otpBox.classList.remove('hidden');
        if (typeof showToast === 'function') showToast('Tautan khusus & Kode OTP TTD Kemenkes berhasil dibuat!', 'success');
      } catch (err) {
        if (typeof showToast === 'function') showToast(pogiFormatError(err, 'Gagal membuat tautan TTD Kemenkes.'), 'error');
      } finally {
        isGeneratingQuickActionInvite = false;
        if (btn) {
          btn.disabled = false;
          btn.classList.remove('opacity-60');
          if (originalHtml) btn.innerHTML = originalHtml;
        }
      }
    }

    async function copyQuickActionInviteUrl() {
      if (!quickActionLastInviteUrl) return;
      try {
        await navigator.clipboard?.writeText(quickActionLastInviteUrl);
        if (typeof showToast === 'function') showToast('Tautan TTD berhasil disalin.', 'success');
      } catch (_) {}
    }

    function refreshSelectedWorkspace() {
      if (selectedDoctorId) {
        loadWorkspaceLazyData(selectedDoctorId, true);
        if (typeof showToast === 'function') showToast('Data anggota telah diperbarui.', 'info');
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
      if (headingTotalCount) headingTotalCount.innerText = `${doctorPagination.total} Anggota`;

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
                  <button type="button" onclick="event.stopPropagation(); openDoctorQuickActionModal('${d.id}')" aria-label="Aksi cepat ${escapeHtml(d.name)}" title="Aksi Cepat" class="text-slate-500 hover:text-[#0f766e] font-extrabold text-base tracking-widest px-2.5 py-1 rounded-lg hover:bg-teal-50 transition cursor-pointer">&hellip;</button>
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
                  <div class="flex items-center gap-2">
                    <button type="button" onclick="event.stopPropagation(); openDoctorQuickActionModal('${d.id}')" aria-label="Aksi cepat ${escapeHtml(d.name)}" class="px-2.5 py-1 rounded-lg bg-teal-50 text-[#0f766e] border border-teal-200/80 text-[11px] font-bold inline-flex items-center gap-1 cursor-pointer">
                      <span class="material-symbols-outlined text-xs">bolt</span>
                      <span>Aksi</span>
                    </button>
                    <span class="text-emerald-700 font-bold">Detail &rarr;</span>
                  </div>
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
        return { score: 4000 + pending, label: `Verifikasi +${formatNumberID(pending)}`, cls: 'bg-amber-50 text-amber-800 border-amber-300' };
      }
      if (!stats.isComplete && (sipStat === 'EXPIRED' || sipStat === 'AKAN_HABIS')) {
        return { score: 3000 + (100 - stats.pct), label: 'SIP & SKP', cls: 'bg-sky-50 text-sky-800 border-sky-200' };
      }
      if (isUrgentCycle) {
        return { score: 2000 + (100 - stats.pct), label: 'Perlu Pengingat', cls: 'bg-rose-50 text-rose-700 border-rose-200' };
      }
      if (!stats.isComplete) {
        return { score: 1000 + (100 - stats.pct), label: 'Dalam Pemantauan', cls: 'bg-slate-100 text-slate-700 border-slate-200' };
      }
      return { score: 0, label: 'Siap Ajukan SIP', cls: 'bg-emerald-50 text-[#16b3ac] border-emerald-200' };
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
      if (titleEl) titleEl.innerText = daysLeft === 0 ? 'Batas Akhir Bulan Ini!' : `${daysLeft} Hari Lagi`;
      if (subEl) subEl.innerText = `Tutup: ${eomStr} • H-7 & H-2`;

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
        const inputReason = await window.pogiPrompt({
          title: 'Tolak Berkas Bukti SKP',
          message: 'Tuliskan alasan penolakan berkas agar dokter mengetahui perbaikan yang diperlukan (opsional):',
          defaultValue: 'Berkas tidak terbaca / tidak sesuai ranah SKP',
          confirmText: 'Tolak Berkas',
          cancelText: 'Batal',
        });
        if (inputReason === null) return;
        reason = inputReason;
      }

      const payload = { status: targetStatus, reason };
      if (targetStatus === 'DONE') {
        const creditInput = document.getElementById(`verifyCredit-${docId}`);
        if (creditInput && creditInput.value !== '') {
          payload.verified_credit_amount = Number(creditInput.value);
        }
      }

      try {
        const res = await fetch(`/doctors/${encodeURIComponent(doctorId)}/documents/${encodeURIComponent(docId)}/status`, {
          method: 'POST',
          headers: {
            'Content-Type': 'application/json',
            'Accept': 'application/json',
            'X-CSRF-TOKEN': '{{ csrf_token() }}'
          },
          body: JSON.stringify(payload)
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
        invalidateWorkspaceCache();
        bumpMyActionCounters();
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
          (d.name && d.name.toLowerCase().includes(q)) ||
          (d.pogiId && d.pogiId.toLowerCase().includes(q)) ||
          (d.strNumber && d.strNumber.toLowerCase().includes(q)) ||
          (d.sipNumber && d.sipNumber.toLowerCase().includes(q)) ||
          (d.email && d.email.toLowerCase().includes(q)) ||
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
          columns: [
            { label: 'Nama Dokter', align: 'left' },
            { label: 'Cabang POGI', align: 'left' },
            { label: 'RS Jejaring', align: 'left' },
            { label: 'Capaian SKP', align: 'right' },
            { label: 'Pembelajaran', align: 'right' },
            { label: 'Pelayanan', align: 'right' },
            { label: 'Pengabdian', align: 'right' },
            { label: 'Status', align: 'center' },
          ],
          rows: list.map(d => [
            d.name || '-',
            d.branch || '-',
            d.hospital || '-',
            `${d.achievedCredits ?? 0} / ${d.targetCredits ?? 160}`,
            d.pembelajaranCredits ?? 0,
            d.pelayananCredits ?? 0,
            d.pengabdianCredits ?? 0,
            d.status === 'complete' ? 'Tuntas' : 'Belum Tuntas',
          ]),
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
          description: 'Pengesahan berkas diajukan sesuai dokumen'
        })
      })
      .then(res => res.json())
      .then(data => {
        if (data.success) {
          const doc = (LIVE_DATABASE_DOCTORS || []).find(d => d.id === activeDoctorId);
          if (doc && data.data) {
            doc.achievedCredits = Number(data.data.totalCredits ?? doc.achievedCredits);
            doc.pelayananCredits = Number(data.data.pelayanan ?? doc.pelayananCredits);
            doc.pengabdianCredits = Number(data.data.pengabdian ?? doc.pengabdianCredits);
            doc.pembelajaranCredits = Number(data.data.pembelajaran ?? doc.pembelajaranCredits);
            doc.pendingCredits = Number(data.data.pendingCredits ?? 0);
            doc.status = data.data.doctorStatus || doc.status;
            doc.rawStatus = data.data.rawStatus || doc.rawStatus;
            doc.lastActivity = data.data.timestamp || 'Baru saja diverifikasi';
          }
          invalidateWorkspaceCache();
          renderAdminWorkAgenda();
          renderDoctorTable(currentFilteredDoctors, false);
          showToast(data.message || 'Berkas diajukan berhasil diverifikasi dan disinkronkan!', 'success');
        } else {
          showToast(data.message || 'Gagal memverifikasi kredit', 'error');
        }
        closeDoctorModal();
      })
      .catch(err => {
        showToast(pogiFormatError(err, 'Gagal menghubungi server verifikasi. Periksa koneksi lalu coba lagi.'), 'warning');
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
        const cleanPhone = doc.phone && doc.phone !== '-' ? formatWhatsAppDigits(doc.phone) : '';
        if (channel === 'wa' && cleanPhone) {
          window.open(`https://wa.me/${cleanPhone}?text=${encodeURIComponent(msg)}`, '_blank', 'noopener,noreferrer');
        } else if (typeof showToast === 'function') {
          showToast(`Hanya Super Admin / Admin POGI yang dapat mencatat antrean pengingat ${chLabel}.`, 'info');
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
          const waUrl = channel === 'wa' ? data.recipients?.[0]?.wa_url : null;
          if (waUrl) {
            window.open(waUrl, '_blank', 'noopener,noreferrer');
          }
          if (typeof showToast === 'function') {
            showToast(waUrl
              ? `Pengingat ${chLabel} untuk ${doc.name} dicatat & membuka WhatsApp Web/App.`
              : `Follow-up ${chLabel} untuk ${doc.name} berhasil dicatat!`, 'success');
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
        const bp = document.getElementById('newDocBirthPlace'); if (bp) bp.value = '';
        const bd = document.getElementById('newDocBirthDate'); if (bd) bd.value = '';
        const ad = document.getElementById('newDocAddress'); if (ad) ad.value = '';
        modal.classList.remove('hidden');
        const bodyEl = document.getElementById('addDoctorModalBody');
        if (bodyEl) bodyEl.scrollTop = 0;
        if (typeof window.filterDoctorFormInstitutions === 'function') {
          window.filterDoctorFormInstitutions('newDoc', '');
        }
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
      const birthPlace = (document.getElementById('newDocBirthPlace')?.value || '').trim();
      const birthDate = (document.getElementById('newDocBirthDate')?.value || '').trim();
      const address = (document.getElementById('newDocAddress')?.value || '').trim();
      const str = (document.getElementById('newDocStr')?.value || '').trim();
      let phone = (document.getElementById('newDocPhone')?.value || '').trim();
      const prov = document.getElementById('newDocProv')?.value || 'DKI Jakarta';
      const instSel = document.getElementById('newDocInstId') || document.getElementById('newDocInst');
      const inst = instSel ? (instSel.options?.[instSel.selectedIndex]?.text || instSel.value || '-') : '-';
      const email = (document.getElementById('newDocEmail')?.value || '').trim();
      const status = document.getElementById('newDocStatus')?.value || 'ACTIVE';
      const periodStart = (document.getElementById('newDocPeriodStart')?.value || '2026-01-01').trim();
      const periodEnd = (document.getElementById('newDocPeriodEnd')?.value || '2030-12-31').trim();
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
        birth_place: birthPlace || null,
        birth_date: birthDate || null,
        address: address || null,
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
        showToast(pogiFormatError(err, 'Gagal menghubungi server database. Periksa koneksi lalu coba lagi.'), 'warning');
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
        badge.innerText = incompleteDocs.length + ' Anggota Belum Terpenuhi';
      } else if (val === 'lowest_5') {
        badge.innerText = '5 Cabang Terendah';
      } else {
        const count = incompleteDocs.filter(d => (d.province || '').toLowerCase().includes(val.toLowerCase())).length;
        badge.innerText = count + ' Anggota Belum Terpenuhi';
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
