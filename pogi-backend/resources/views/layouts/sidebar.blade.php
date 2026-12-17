@php
  $currentUser = Auth::user();
  $currentRole = $currentUser?->role ?? 'SUPER_ADMIN';
  $isDoctorRole = $currentUser?->isDoctor() ?? in_array(strtoupper((string) $currentRole), ['DOKTER', 'USER_DOKTER'], true);
@endphp
<aside id="appSidebar" class="fixed inset-y-0 left-0 z-50 w-72 max-w-[85vw] lg:w-64 bg-white/65 backdrop-blur-2xl border-r border-white/80 flex flex-col shrink-0 transition-transform duration-300 ease-in-out -translate-x-full lg:translate-x-0 lg:static lg:inset-auto shadow-[0_12px_40px_rgba(15,23,42,0.12)] lg:shadow-[4px_0_28px_rgba(15,23,42,0.05)]">
  <!-- Top Brand Header -->
  <div id="sidebarHeaderRow" class="px-4 py-4 border-b border-white/80 flex items-center justify-between gap-2">
    <a href="{{ $isDoctorRole ? route('doctor.portal.overview') : url('/dashboard') }}" class="flex items-center gap-2.5 min-w-0">
      <div class="w-10 h-10 rounded-xl p-1 flex items-center justify-center shrink-0">
        <img src="{{ asset('logo.png') }}" alt="Logo POGI" width="32" height="32" class="w-full h-full object-contain">
      </div>
      <div class="sidebar-brand-text min-w-0">
        <div class="font-extrabold text-sm tracking-tight text-[#16b3ac] leading-none">POGI SKP TRACKER</div>
        <div class="text-[11px] text-slate-600 font-bold leading-tight mt-1 truncate">
          {{ $isDoctorRole ? 'Portal Mandiri Dokter' : 'PP POGI • 160 SKP' }}
        </div>
      </div>
    </a>
    <button type="button" id="sidebarMiniToggleBtn" onclick="toggleSidebarMini()" class="hidden lg:inline-flex p-1.5 text-slate-500 hover:text-[#0f766e] hover:bg-white/90 border border-transparent hover:border-slate-200/80 rounded-xl transition-colors cursor-pointer shrink-0" aria-label="Perkecil atau perluas sidebar" title="Perkecil / Perluas Sidebar">
      <span id="sidebarMiniToggleIcon" class="material-symbols-outlined text-lg" aria-hidden="true">left_panel_close</span>
    </button>
    <button type="button" onclick="toggleMobileSidebar(false)" class="lg:hidden p-2 text-slate-500 hover:text-slate-800 hover:bg-white/80 rounded-xl transition-colors cursor-pointer" aria-label="Tutup Menu">
      <span class="material-symbols-outlined text-xl" aria-hidden="true">close</span>
    </button>
  </div>

  <!-- Navigation Menu -->
  <div class="px-3 py-4 flex-1 overflow-y-auto space-y-6">

    @if($isDoctorRole)
    <!-- MENU KHUSUS PORTAL DOKTER (B2C) -->
    <div>
      <div class="px-3 mb-2 text-[10px] font-bold tracking-wider text-slate-500 uppercase">
        PORTAL MANDIRI DOKTER
      </div>
      <nav class="space-y-1">
        @rbac('menu.portal_skp')
        <a href="{{ route('doctor.portal.overview') }}" data-rbac="menu.portal_skp" class="nav-item w-full flex items-center gap-3 px-3 py-2.5 rounded-xl text-xs transition {{ Request::is('portal/skp*') || Request::is('doctor-detail*') ? 'bg-[#16b3ac] text-white font-bold shadow-xs' : 'text-slate-600 font-semibold hover:text-slate-900 hover:bg-slate-100' }}">
          <span class="material-symbols-outlined text-[19px]">assignment</span>
          <span>Ringkasan SKP Saya</span>
        </a>
        @endrbac
        @rbac('menu.portal_documents')
        <a href="{{ route('doctor.portal.documents') }}" data-rbac="menu.portal_documents" class="nav-item w-full flex items-center gap-3 px-3 py-2.5 rounded-xl text-xs transition {{ Request::is('portal/documents*') ? 'bg-[#16b3ac] text-white font-bold shadow-xs' : 'text-slate-600 font-semibold hover:text-slate-900 hover:bg-slate-100' }}">
          <span class="material-symbols-outlined text-[19px]">folder_open</span>
          <span>Berkas &amp; Bukti SKP</span>
        </a>
        @endrbac
        @rbac('menu.portal_deficits')
        <a href="{{ route('doctor.portal.deficits') }}" data-rbac="menu.portal_deficits" class="nav-item w-full flex items-center gap-3 px-3 py-2.5 rounded-xl text-xs transition {{ Request::is('portal/deficits*') ? 'bg-[#16b3ac] text-white font-bold shadow-xs' : 'text-slate-600 font-semibold hover:text-slate-900 hover:bg-slate-100' }}">
          <span class="material-symbols-outlined text-[19px]">fact_check</span>
          <span>Detektor Kekurangan</span>
        </a>
        @endrbac
        @rbac('menu.portal_sip')
        <a href="{{ route('doctor.portal.sip') }}" data-rbac="menu.portal_sip" class="nav-item w-full flex items-center gap-3 px-3 py-2.5 rounded-xl text-xs transition {{ Request::is('portal/sip*') ? 'bg-[#16b3ac] text-white font-bold shadow-xs' : 'text-slate-600 font-semibold hover:text-slate-900 hover:bg-slate-100' }}">
          <span class="material-symbols-outlined text-[19px]">verified_user</span>
          <span>Status &amp; Pengajuan SIP</span>
        </a>
        @endrbac
        @rbac('menu.portal_consent')
        <a href="{{ route('doctor.portal.consent') }}" data-rbac="menu.portal_consent" class="nav-item w-full flex items-center gap-3 px-3 py-2.5 rounded-xl text-xs transition {{ Request::is('portal/consent*') ? 'bg-[#16b3ac] text-white font-bold shadow-xs' : 'text-slate-600 font-semibold hover:text-slate-900 hover:bg-slate-100' }}">
          <span class="material-symbols-outlined text-[19px]">draw</span>
          <span>Surat Akses Kemenkes</span>
        </a>
        @endrbac
        @rbac('menu.pic_chat')
        <a href="{{ route('pic-chat.index') }}" data-rbac="menu.pic_chat" class="nav-item w-full flex items-center gap-3 px-3 py-2.5 rounded-xl text-xs transition {{ Request::is('chat*') ? 'bg-[#16b3ac] text-white font-bold shadow-xs' : 'text-slate-600 font-semibold hover:text-slate-900 hover:bg-slate-100' }}">
          <span class="material-symbols-outlined text-[19px]">support_agent</span>
          <span>Tanya PIC POGI</span>
        </a>
        @endrbac
        @rbac('menu.events')
        <a href="{{ url('/events') }}" data-rbac="menu.events" class="nav-item w-full flex items-center gap-3 px-3 py-2.5 rounded-xl text-xs transition {{ Request::is('events*') ? 'bg-[#16b3ac] text-white font-bold shadow-xs' : 'text-slate-600 font-semibold hover:text-slate-900 hover:bg-slate-100' }}">
          <span class="material-symbols-outlined text-[19px]">event</span>
          <span>Kegiatan Ilmiah (SKP)</span>
        </a>
        @endrbac
        <a href="{{ url('/profile') }}" class="nav-item w-full flex items-center gap-3 px-3 py-2.5 rounded-xl text-xs transition {{ Request::is('profile*') ? 'bg-[#16b3ac] text-white font-bold shadow-xs' : 'text-slate-600 font-semibold hover:text-slate-900 hover:bg-slate-100' }}">
          <span class="material-symbols-outlined text-[19px]">manage_accounts</span>
          <span>Profil &amp; Akun Saya</span>
        </a>
      </nav>
    </div>

    <div>
      <div class="px-3 mb-2 text-[10px] font-bold tracking-wider text-slate-500 uppercase">
        INTEGRASI &amp; REGULASI
      </div>
      <nav class="space-y-1">
        @rbac('menu.lms_plataran')
        <a href="https://lms.kemkes.go.id/" target="_blank" rel="noopener noreferrer" data-rbac="menu.lms_plataran"
          class="nav-item w-full flex items-center justify-between gap-2 px-3 py-2.5 rounded-xl text-xs font-semibold transition text-slate-600 hover:text-[#16b3ac] hover:bg-emerald-50/60">
          <span class="flex items-center gap-3 min-w-0">
            <span class="material-symbols-outlined text-[19px]">school</span>
            <span class="truncate">LMS Plataran Sehat</span>
          </span>
          <span class="material-symbols-outlined text-[14px] text-slate-400 shrink-0">open_in_new</span>
        </a>
        @endrbac
        @rbac('menu.kmk_2026')
        <a href="{{ \App\Models\SkpRegulationSetting::KMK_2026_PDF_URL }}" target="_blank" rel="noopener noreferrer" data-rbac="menu.kmk_2026"
          title="Buka dokumen resmi KMK No. HK.01.07/MENKES/1111/2026 (Tab Baru)"
          class="nav-item w-full flex items-center justify-between gap-2 px-3 py-2.5 rounded-xl text-xs font-semibold transition text-slate-600 hover:text-[#16b3ac] hover:bg-emerald-50/60">
          <span class="flex items-center gap-3 min-w-0">
            <span class="material-symbols-outlined text-[19px]">menu_book</span>
            <span class="truncate">Panduan KMK 2026</span>
          </span>
          <span class="material-symbols-outlined text-[14px] text-slate-400 shrink-0">open_in_new</span>
        </a>
        @endrbac
      </nav>
    </div>
    @else
    <div>
      <div class="px-3 mb-2 text-[10px] font-bold tracking-wider text-slate-500 uppercase">
        PEMANTAUAN NASIONAL
      </div>
      <nav class="space-y-1">
        @rbac('menu.dashboard')
        <a href="{{ url('/dashboard') }}" data-rbac="menu.dashboard" class="nav-item w-full flex items-center gap-3 px-3 py-2.5 rounded-xl text-xs font-bold transition {{ Request::is('dashboard') || Request::is('/') ? 'bg-[#16b3ac] text-white shadow-xs' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-100' }}">
          <span class="material-symbols-outlined text-[19px]">dashboard</span>
          <span>Beranda</span>
        </a>
        @endrbac
        @rbac('menu.admin_performance')
        <a href="{{ url('/admin-performance') }}" data-rbac="menu.admin_performance" class="nav-item w-full flex items-center gap-3 px-3 py-2.5 rounded-xl text-xs font-semibold transition {{ Request::is('admin-performance*') ? 'bg-[#16b3ac] text-white shadow-xs' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-100' }}">
          <span class="material-symbols-outlined text-[19px]">speed</span>
          <span>Kinerja Pengelola</span>
        </a>
        @endrbac
        @rbac('menu.doctors')
        <a href="{{ url('/doctors') }}" data-rbac="menu.doctors" class="nav-item w-full flex items-center gap-3 px-3 py-2.5 rounded-xl text-xs font-semibold transition {{ Request::is('doctors*') ? 'bg-[#16b3ac] text-white shadow-xs' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-100' }}">
          <span class="material-symbols-outlined text-[19px]">stethoscope</span>
          <span>Anggota POGI</span>
        </a>
        @endrbac
        @rbac('menu.sip')
        <a href="{{ url('/sip') }}" data-rbac="menu.sip" class="nav-item w-full flex items-center gap-3 px-3 py-2.5 rounded-xl text-xs font-semibold transition {{ Request::is('sip*') ? 'bg-[#16b3ac] text-white shadow-xs' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-100' }}">
          <span class="material-symbols-outlined text-[19px]">verified_user</span>
          <span>Pengurusan SIP</span>
        </a>
        @endrbac
        @rbac('menu.provinces')
        <a href="{{ url('/provinces') }}" data-rbac="menu.provinces" class="nav-item w-full flex items-center gap-3 px-3 py-2.5 rounded-xl text-xs font-semibold transition {{ Request::is('provinces*') ? 'bg-[#16b3ac] text-white shadow-xs' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-100' }}">
          <span class="material-symbols-outlined text-[19px]">map</span>
          <span>Cabang POGI</span>
        </a>
        @endrbac
        @rbac('menu.events')
        <a href="{{ url('/events') }}" data-rbac="menu.events" class="nav-item w-full flex items-center gap-3 px-3 py-2.5 rounded-xl text-xs font-semibold transition {{ Request::is('events*') ? 'bg-[#16b3ac] text-white shadow-xs' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-100' }}">
          <span class="material-symbols-outlined text-[19px]">event</span>
          <span>Kegiatan Ilmiah</span>
        </a>
        @endrbac
        @rbac('menu.activity')
        <a href="{{ url('/activity') }}" data-rbac="menu.activity" class="nav-item w-full flex items-center gap-3 px-3 py-2.5 rounded-xl text-xs font-semibold transition {{ Request::is('activity*') ? 'bg-[#16b3ac] text-white shadow-xs' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-100' }}">
          <span class="material-symbols-outlined text-[19px]">history</span>
          <span>Riwayat Aktivitas</span>
        </a>
        @endrbac
        @rbac('menu.reports')
        <a href="{{ url('/reports') }}" data-rbac="menu.reports" class="nav-item w-full flex items-center gap-3 px-3 py-2.5 rounded-xl text-xs font-semibold transition {{ Request::is('reports*') ? 'bg-[#16b3ac] text-white shadow-xs' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-100' }}">
          <span class="material-symbols-outlined text-[19px]">bar_chart</span>
          <span>Laporan</span>
        </a>
        @endrbac
        @rbac('menu.pic_chat')
        <a href="{{ route('pic-chat.index') }}" data-rbac="menu.pic_chat" class="nav-item w-full flex items-center gap-3 px-3 py-2.5 rounded-xl text-xs font-semibold transition {{ Request::is('chat*') ? 'bg-[#16b3ac] text-white shadow-xs' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-100' }}">
          <span class="material-symbols-outlined text-[19px]">support_agent</span>
          <span>Konsultasi PIC</span>
        </a>
        @endrbac
        @rbac('menu.kmk_2026')
        <a href="{{ \App\Models\SkpRegulationSetting::KMK_2026_PDF_URL }}" target="_blank" rel="noopener noreferrer" data-rbac="menu.kmk_2026"
          title="Buka dokumen resmi KMK No. HK.01.07/MENKES/1111/2026 (Tab Baru)"
          class="nav-item w-full flex items-center justify-between gap-2 px-3 py-2.5 rounded-xl text-xs font-semibold transition text-slate-600 hover:text-[#16b3ac] hover:bg-emerald-50/60">
          <span class="flex items-center gap-3 min-w-0">
            <span class="material-symbols-outlined text-[19px]">menu_book</span>
            <span class="truncate">KMK 2026</span>
          </span>
          <span class="material-symbols-outlined text-[14px] text-slate-400 shrink-0">open_in_new</span>
        </a>
        @endrbac
      </nav>
    </div>

    @if(\App\Support\Rbac::can(['menu.manage', 'menu.manage.doctor', 'menu.manage.institution', 'menu.manage.branch', 'menu.manage.event', 'menu.manage.category', 'menu.manage.user', 'menu.manage.settings', 'menu.rbac']))
    <div data-rbac="menu.manage|menu.rbac">
      <div class="px-3 mb-2 text-[10px] font-bold tracking-wider text-slate-500 uppercase">
        KELOLA DATA INDUK
      </div>
      <nav class="space-y-1">
        @php $activeManageTab = request()->is('manage*') ? request()->query('tab', 'doctor') : ''; @endphp
        @if(\App\Support\Rbac::can('menu.manage.doctor'))
        <a href="{{ url('/manage?tab=doctor') }}" data-rbac="menu.manage.doctor" class="nav-item w-full flex items-center gap-3 px-3 py-2 rounded-xl text-xs transition {{ $activeManageTab === 'doctor' ? 'bg-[#16b3ac] text-white font-bold shadow-xs' : 'font-semibold text-slate-600 hover:text-slate-900 hover:bg-slate-100' }}">
          <span class="material-symbols-outlined text-[18px]">person</span>
          <span>Data Dokter</span>
        </a>
        @endif
        @if(\App\Support\Rbac::can('menu.manage.institution'))
        <a href="{{ url('/manage?tab=institution') }}" data-rbac="menu.manage.institution" class="nav-item w-full flex items-center gap-3 px-3 py-2 rounded-xl text-xs transition {{ $activeManageTab === 'institution' ? 'bg-[#16b3ac] text-white font-bold shadow-xs' : 'font-semibold text-slate-600 hover:text-slate-900 hover:bg-slate-100' }}">
          <span class="material-symbols-outlined text-[18px]">domain</span>
          <span>Fasilitas Kesehatan</span>
        </a>
        @endif
        @if(\App\Support\Rbac::can('menu.manage.branch'))
        <a href="{{ url('/manage?tab=branch') }}" data-rbac="menu.manage.branch" class="nav-item w-full flex items-center gap-3 px-3 py-2 rounded-xl text-xs transition {{ $activeManageTab === 'branch' ? 'bg-[#16b3ac] text-white font-bold shadow-xs' : 'font-semibold text-slate-600 hover:text-slate-900 hover:bg-slate-100' }}">
          <span class="material-symbols-outlined text-[18px]">hub</span>
          <span>Master Cabang</span>
        </a>
        @endif
        @if(\App\Support\Rbac::can('menu.manage.event'))
        <a href="{{ url('/manage?tab=event') }}" data-rbac="menu.manage.event" class="nav-item w-full flex items-center gap-3 px-3 py-2 rounded-xl text-xs transition {{ $activeManageTab === 'event' ? 'bg-[#16b3ac] text-white font-bold shadow-xs' : 'font-semibold text-slate-600 hover:text-slate-900 hover:bg-slate-100' }}">
          <span class="material-symbols-outlined text-[18px]">calendar_month</span>
          <span>Kegiatan SKP</span>
        </a>
        @endif
        @if(\App\Support\Rbac::can('menu.manage.category'))
        <a href="{{ url('/manage?tab=category') }}" data-rbac="menu.manage.category" class="nav-item w-full flex items-center gap-3 px-3 py-2 rounded-xl text-xs transition {{ $activeManageTab === 'category' ? 'bg-[#16b3ac] text-white font-bold shadow-xs' : 'font-semibold text-slate-600 hover:text-slate-900 hover:bg-slate-100' }}">
          <span class="material-symbols-outlined text-[18px]">category</span>
          <span>Kategori Kegiatan</span>
        </a>
        @endif
        @if(\App\Support\Rbac::can('menu.manage.user'))
        <a href="{{ url('/manage?tab=user') }}" data-rbac="menu.manage.user" class="nav-item w-full flex items-center gap-3 px-3 py-2 rounded-xl text-xs transition {{ $activeManageTab === 'user' ? 'bg-[#16b3ac] text-white font-bold shadow-xs' : 'font-semibold text-slate-600 hover:text-slate-900 hover:bg-slate-100' }}">
          <span class="material-symbols-outlined text-[18px]">manage_accounts</span>
          <span>Pengguna &amp; Wewenang</span>
        </a>
        @endif
        @if(\App\Support\Rbac::can('menu.manage.settings'))
        <a href="{{ url('/manage?tab=settings') }}" data-rbac="menu.manage.settings" class="nav-item w-full flex items-center gap-3 px-3 py-2 rounded-xl text-xs transition {{ $activeManageTab === 'settings' ? 'bg-[#16b3ac] text-white font-bold shadow-xs' : 'font-semibold text-slate-600 hover:text-slate-900 hover:bg-slate-100' }}">
          <span class="material-symbols-outlined text-[18px]">tune</span>
          <span>Regulasi Kredit SKP</span>
        </a>
        @endif
        @rbac('menu.rbac')
        <a href="{{ url('/rbac') }}" data-rbac="menu.rbac" class="nav-item w-full flex items-center gap-3 px-3 py-2 rounded-xl text-xs font-bold transition {{ Request::is('rbac*') ? 'bg-[#16b3ac] text-white shadow-xs' : 'text-purple-700 hover:text-purple-900 hover:bg-purple-50' }}">
          <span class="material-symbols-outlined text-[18px]">admin_panel_settings</span>
          <span>Manajemen RBAC</span>
        </a>
        @endrbac
      </nav>
    </div>
    @endif
    @endif
  </div>

  @php
    $sidebarUser = Auth::user() ?? ($user ?? null);
    $sidebarName = $sidebarUser?->full_name ?? ($sidebarUser?->name ?? 'Super Admin');
    $sidebarEmail = $sidebarUser?->email ?? 'super@example.com';
    $sidebarRole = $sidebarUser?->role ?? 'SUPER_ADMIN';
    $sidebarInitials = collect(explode(' ', preg_replace('/^(dr\.|dr\s+|drg\.|prof\.|prof\s+)/i', '', $sidebarName)))->filter()->map(fn($part) => strtoupper(substr($part, 0, 1)))->take(2)->implode('') ?: 'SA';
  @endphp

  <!-- Bottom Profile Card -->
  <div class="p-3">
    <div id="sidebarUserProfileCard" class="p-2.5 rounded-xl flex items-center justify-between gap-2 shadow-2xs">
      <div class="flex items-center gap-2.5 min-w-0">
        <div id="sidebarUserAvatar" class="w-9 h-9 rounded-full bg-[#16b3ac] text-white font-black text-xs flex items-center justify-center shrink-0 shadow-xs">
          {{ $sidebarInitials }}
        </div>
        <div class="min-w-0" id="sidebarUserInfo">
          <div class="text-xs font-bold text-slate-900 truncate" id="sidebarUserName">{{ $sidebarName }}</div>
          <div class="text-[10px] text-slate-500 font-mono truncate" id="sidebarUserEmail">{{ $sidebarEmail }}</div>
        </div>
      </div>
      <button type="button" id="sidebarLogoutBtn" onclick="performLogout()" aria-label="Keluar" title="Keluar" class="p-1.5 text-slate-500 hover:text-red-600 hover:bg-red-50 rounded-lg transition shrink-0">
        <span class="material-symbols-outlined text-lg" aria-hidden="true">logout</span>
      </button>
    </div>
  </div>
</aside>
<div id="sidebarMiniTooltip" role="tooltip" class="hidden fixed z-[9999] pointer-events-none px-3 py-1.5 rounded-xl bg-slate-900/95 text-white text-xs font-bold shadow-lg border border-white/10 whitespace-nowrap backdrop-blur-md"></div>
<script>
  (function() {
    var tooltipEl = document.getElementById('sidebarMiniTooltip');
    function hideTooltip() {
      if (tooltipEl) tooltipEl.classList.add('hidden');
    }
    function showTooltipFor(item) {
      var sb = document.getElementById('appSidebar');
      if (!tooltipEl || !sb || !sb.classList.contains('sidebar-mini')) return;
      var labelEl = item.querySelector('span:not(.material-symbols-outlined):not(.flex)') || item.querySelector('span.flex > span:not(.material-symbols-outlined)');
      var text = (labelEl ? labelEl.textContent : item.getAttribute('title') || '').trim();
      if (!text) return;
      tooltipEl.textContent = text;
      tooltipEl.classList.remove('hidden');
      var rect = item.getBoundingClientRect();
      tooltipEl.style.left = (rect.right + 10) + 'px';
      tooltipEl.style.top = (rect.top + (rect.height / 2) - (tooltipEl.offsetHeight / 2)) + 'px';
    }
    function applySidebarMiniState(isMini) {
      var sb = document.getElementById('appSidebar');
      var ic = document.getElementById('sidebarMiniToggleIcon');
      if (!sb) return;
      sb.classList.toggle('sidebar-mini', isMini);
      if (ic) ic.textContent = isMini ? 'left_panel_open' : 'left_panel_close';
      if (!isMini) hideTooltip();
    }
    window.toggleSidebarMini = function() {
      var sb = document.getElementById('appSidebar');
      if (!sb) return;
      var next = !sb.classList.contains('sidebar-mini');
      applySidebarMiniState(next);
      try { localStorage.setItem('pogi_sidebar_mini', next ? '1' : '0'); } catch (e) {}
    };
    try {
      if (localStorage.getItem('pogi_sidebar_mini') === '1') {
        applySidebarMiniState(true);
      }
    } catch (e) {}
    var sbRoot = document.getElementById('appSidebar');
    if (sbRoot) {
      sbRoot.addEventListener('mouseover', function(e) {
        var item = e.target.closest('.nav-item');
        if (item) showTooltipFor(item);
      });
      sbRoot.addEventListener('mouseout', function(e) {
        var item = e.target.closest('.nav-item');
        if (item && (!e.relatedTarget || !item.contains(e.relatedTarget))) hideTooltip();
      });
      sbRoot.addEventListener('focusin', function(e) {
        var item = e.target.closest('.nav-item');
        if (item) showTooltipFor(item);
      });
      sbRoot.addEventListener('focusout', function(e) {
        var item = e.target.closest('.nav-item');
        if (item) hideTooltip();
      });
    }
  })();
</script>
