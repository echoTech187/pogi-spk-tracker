@php
  $currentUser = Auth::user();
  $currentRole = $currentUser?->role ?? 'SUPER_ADMIN';
  $isDoctorRole = $currentUser?->isDoctor() ?? in_array(strtoupper((string) $currentRole), ['DOKTER', 'USER_DOKTER'], true);
@endphp
<aside id="appSidebar" class="fixed inset-y-0 left-0 z-50 w-72 max-w-[85vw] lg:w-64 bg-white border-r border-slate-200/90 flex flex-col shrink-0 transition-transform duration-300 ease-in-out -translate-x-full lg:translate-x-0 lg:static lg:inset-auto shadow-2xl lg:shadow-none">
  <!-- Top Brand Header -->
  <div class="px-4 py-4 border-b border-slate-100 flex items-center justify-between gap-2">
    <a href="{{ $isDoctorRole ? route('doctor.portal.overview') : url('/dashboard') }}" class="flex items-center gap-2.5 min-w-0">
      <div class="w-10 h-10 rounded-xl bg-white border border-slate-200 p-1 flex items-center justify-center shadow-xs shrink-0">
        <img src="{{ asset('logo.png') }}" alt="Logo POGI" class="w-full h-full object-contain">
      </div>
      <div class="min-w-0">
        <div class="font-black text-sm tracking-tight text-[#16b3ac] leading-none">POGI SKP TRACKER</div>
        <div class="text-[9px] text-slate-500 font-bold leading-tight mt-1 truncate">
          {{ $isDoctorRole ? 'Portal Mandiri Dokter Sp.OG' : 'PP POGI • Standar 160 SKP' }}
        </div>
      </div>
    </a>
    <button type="button" onclick="toggleMobileSidebar(false)" class="lg:hidden p-2 text-slate-400 hover:text-slate-700 hover:bg-slate-100 rounded-lg transition" aria-label="Tutup Menu">
      <span class="material-symbols-outlined text-xl">close</span>
    </button>
  </div>

  <!-- Navigation Menu -->
  <div class="px-3 py-4 flex-1 overflow-y-auto space-y-6">

    @if($isDoctorRole)
    <!-- MENU KHUSUS PORTAL DOKTER (B2C) -->
    <div>
      <div class="px-3 mb-2 text-[10px] font-bold tracking-wider text-slate-400 uppercase">
        PORTAL MANDIRI DOKTER
      </div>
      <nav class="space-y-1">
        <a href="{{ route('doctor.portal.overview') }}" class="nav-item w-full flex items-center gap-3 px-3 py-2.5 rounded-xl text-xs transition {{ Request::is('portal/skp*') || Request::is('doctor-detail*') ? 'bg-[#16b3ac] text-white font-bold shadow-xs' : 'text-slate-600 font-semibold hover:text-slate-900 hover:bg-slate-100' }}">
          <span class="material-symbols-outlined text-[19px]">assignment</span>
          <span>Ringkasan SKP Saya</span>
        </a>
        <a href="{{ route('doctor.portal.documents') }}" class="nav-item w-full flex items-center gap-3 px-3 py-2.5 rounded-xl text-xs transition {{ Request::is('portal/documents*') ? 'bg-[#16b3ac] text-white font-bold shadow-xs' : 'text-slate-600 font-semibold hover:text-slate-900 hover:bg-slate-100' }}">
          <span class="material-symbols-outlined text-[19px]">folder_open</span>
          <span>Berkas &amp; Bukti SKP</span>
        </a>
        <a href="{{ route('doctor.portal.deficits') }}" class="nav-item w-full flex items-center gap-3 px-3 py-2.5 rounded-xl text-xs transition {{ Request::is('portal/deficits*') ? 'bg-[#16b3ac] text-white font-bold shadow-xs' : 'text-slate-600 font-semibold hover:text-slate-900 hover:bg-slate-100' }}">
          <span class="material-symbols-outlined text-[19px]">fact_check</span>
          <span>Detektor Kekurangan</span>
        </a>
        <a href="{{ route('doctor.portal.consent') }}" class="nav-item w-full flex items-center gap-3 px-3 py-2.5 rounded-xl text-xs transition {{ Request::is('portal/consent*') ? 'bg-[#16b3ac] text-white font-bold shadow-xs' : 'text-slate-600 font-semibold hover:text-slate-900 hover:bg-slate-100' }}">
          <span class="material-symbols-outlined text-[19px]">draw</span>
          <span>Surat Akses Kemenkes</span>
        </a>
        <a href="{{ url('/events') }}" class="nav-item w-full flex items-center gap-3 px-3 py-2.5 rounded-xl text-xs transition {{ Request::is('events*') ? 'bg-[#16b3ac] text-white font-bold shadow-xs' : 'text-slate-600 font-semibold hover:text-slate-900 hover:bg-slate-100' }}">
          <span class="material-symbols-outlined text-[19px]">event</span>
          <span>Kegiatan Ilmiah (SKP)</span>
        </a>
        <a href="{{ url('/profile') }}" class="nav-item w-full flex items-center gap-3 px-3 py-2.5 rounded-xl text-xs transition {{ Request::is('profile*') ? 'bg-[#16b3ac] text-white font-bold shadow-xs' : 'text-slate-600 font-semibold hover:text-slate-900 hover:bg-slate-100' }}">
          <span class="material-symbols-outlined text-[19px]">manage_accounts</span>
          <span>Profil &amp; Akun Saya</span>
        </a>
      </nav>
    </div>

    <div>
      <div class="px-3 mb-2 text-[10px] font-bold tracking-wider text-slate-400 uppercase">
        INTEGRASI &amp; REGULASI
      </div>
      <nav class="space-y-1">
        <a href="https://lms.kemkes.go.id/" target="_blank" rel="noopener noreferrer"
          class="nav-item w-full flex items-center justify-between gap-2 px-3 py-2.5 rounded-xl text-xs font-semibold transition text-slate-600 hover:text-[#16b3ac] hover:bg-emerald-50/60">
          <span class="flex items-center gap-3 min-w-0">
            <span class="material-symbols-outlined text-[19px]">school</span>
            <span class="truncate">LMS Plataran Sehat</span>
          </span>
          <span class="material-symbols-outlined text-[14px] text-slate-400 shrink-0">open_in_new</span>
        </a>
        <a href="{{ \App\Models\SkpRegulationSetting::KMK_2026_PDF_URL }}" target="_blank" rel="noopener noreferrer"
          title="Buka dokumen resmi KMK No. HK.01.07/MENKES/1111/2026 (Tab Baru)"
          class="nav-item w-full flex items-center justify-between gap-2 px-3 py-2.5 rounded-xl text-xs font-semibold transition text-slate-600 hover:text-[#16b3ac] hover:bg-emerald-50/60">
          <span class="flex items-center gap-3 min-w-0">
            <span class="material-symbols-outlined text-[19px]">menu_book</span>
            <span class="truncate">Panduan KMK 2026</span>
          </span>
          <span class="material-symbols-outlined text-[14px] text-slate-400 shrink-0">open_in_new</span>
        </a>
      </nav>
    </div>
    @else
    <div>
      <div class="px-3 mb-2 text-[10px] font-bold tracking-wider text-slate-400 uppercase">
        PEMANTAUAN NASIONAL
      </div>
      <nav class="space-y-1">
        @if(in_array($currentRole, ['SUPER_ADMIN','ADMIN_PUSAT', 'ADMIN_POGI','ADMIN_CABANG']))
        <a href="{{ url('/dashboard') }}" class="nav-item w-full flex items-center gap-3 px-3 py-2.5 rounded-xl text-xs font-bold transition {{ Request::is('dashboard') || Request::is('/') ? 'bg-[#16b3ac] text-white shadow-xs' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-100' }}">
          <span class="material-symbols-outlined text-[19px]">dashboard</span>
          <span>Beranda</span>
        </a>
        @endif
        @if(in_array($currentRole, ['SUPER_ADMIN','ADMIN_PUSAT']))
        <a href="{{ url('/admin-performance') }}" class="nav-item w-full flex items-center gap-3 px-3 py-2.5 rounded-xl text-xs font-semibold transition {{ Request::is('admin-performance*') ? 'bg-[#16b3ac] text-white shadow-xs' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-100' }}">
          <span class="material-symbols-outlined text-[19px]">speed</span>
          <span>Kinerja Pengelola</span>
        </a>
        @endif
        @if(in_array($currentRole, ['SUPER_ADMIN', 'ADMIN_PUSAT', 'ADMIN_CABANG', 'ADMIN_POGI']))
        <a href="{{ url('/doctors') }}" class="nav-item w-full flex items-center gap-3 px-3 py-2.5 rounded-xl text-xs font-semibold transition {{ Request::is('doctors*') ? 'bg-[#16b3ac] text-white shadow-xs' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-100' }}">
          <span class="material-symbols-outlined text-[19px]">stethoscope</span>
          <span>Anggota POGI</span>
        </a>
        <a href="{{ url('/sip') }}" class="nav-item w-full flex items-center gap-3 px-3 py-2.5 rounded-xl text-xs font-semibold transition {{ Request::is('sip*') ? 'bg-[#16b3ac] text-white shadow-xs' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-100' }}">
          <span class="material-symbols-outlined text-[19px]">verified_user</span>
          <span>Pengurusan SIP</span>
        </a>
        @endif
        @if(in_array($currentRole, ['SUPER_ADMIN','ADMIN_PUSAT','ADMIN_POGI']))
        <a href="{{ url('/provinces') }}" class="nav-item w-full flex items-center gap-3 px-3 py-2.5 rounded-xl text-xs font-semibold transition {{ Request::is('provinces*') ? 'bg-[#16b3ac] text-white shadow-xs' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-100' }}">
          <span class="material-symbols-outlined text-[19px]">map</span>
          <span>Cabang &amp; Provinsi</span>
        </a>
        @endif
        @if(in_array($currentRole, ['SUPER_ADMIN','ADMIN_PUSAT','ADMIN_POGI','ADMIN_CABANG']))
        <a href="{{ url('/events') }}" class="nav-item w-full flex items-center gap-3 px-3 py-2.5 rounded-xl text-xs font-semibold transition {{ Request::is('events*') ? 'bg-[#16b3ac] text-white shadow-xs' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-100' }}">
          <span class="material-symbols-outlined text-[19px]">event</span>
          <span>Kegiatan Ilmiah</span>
        </a>
        @endif
        @if(in_array($currentRole, ['SUPER_ADMIN','ADMIN_PUSAT']))
        <a href="{{ url('/activity') }}" class="nav-item w-full flex items-center gap-3 px-3 py-2.5 rounded-xl text-xs font-semibold transition {{ Request::is('activity*') ? 'bg-[#16b3ac] text-white shadow-xs' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-100' }}">
          <span class="material-symbols-outlined text-[19px]">history</span>
          <span>Riwayat Aktivitas</span>
        </a>
        @endif
        @if(in_array($currentRole, ['SUPER_ADMIN','ADMIN_PUSAT']))
        <a href="{{ url('/reports') }}" class="nav-item w-full flex items-center gap-3 px-3 py-2.5 rounded-xl text-xs font-semibold transition {{ Request::is('reports*') ? 'bg-[#16b3ac] text-white shadow-xs' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-100' }}">
          <span class="material-symbols-outlined text-[19px]">bar_chart</span>
          <span>Laporan</span>
        </a>
        @endif
        <a href="{{ \App\Models\SkpRegulationSetting::KMK_2026_PDF_URL }}" target="_blank" rel="noopener noreferrer"
          title="Buka dokumen resmi KMK No. HK.01.07/MENKES/1111/2026 (Tab Baru)"
          class="nav-item w-full flex items-center justify-between gap-2 px-3 py-2.5 rounded-xl text-xs font-semibold transition text-slate-600 hover:text-[#16b3ac] hover:bg-emerald-50/60">
          <span class="flex items-center gap-3 min-w-0">
            <span class="material-symbols-outlined text-[19px]">menu_book</span>
            <span class="truncate">KMK 2026</span>
          </span>
          <span class="material-symbols-outlined text-[14px] text-slate-400 shrink-0">open_in_new</span>
        </a>
      </nav>
    </div>

    @if(in_array($currentRole, ['SUPER_ADMIN', 'ADMIN_PUSAT']))
    <div>
      <div class="px-3 mb-2 text-[10px] font-bold tracking-wider text-slate-400 uppercase">
        KELOLA DATA INDUK
      </div>
      <nav class="space-y-1">
        <a href="{{ url('/manage?tab=doctor') }}" class="nav-item w-full flex items-center gap-3 px-3 py-2 rounded-xl text-xs font-semibold transition text-slate-600 hover:text-slate-900 hover:bg-slate-100">
          <span class="material-symbols-outlined text-[18px]">person</span>
          <span>Data Dokter</span>
        </a>
        <a href="{{ url('/manage?tab=institution') }}" class="nav-item w-full flex items-center gap-3 px-3 py-2 rounded-xl text-xs font-semibold transition text-slate-600 hover:text-slate-900 hover:bg-slate-100">
          <span class="material-symbols-outlined text-[18px]">domain</span>
          <span>Fasilitas Kesehatan</span>
        </a>
        <a href="{{ url('/manage?tab=event') }}" class="nav-item w-full flex items-center gap-3 px-3 py-2 rounded-xl text-xs font-semibold transition text-slate-600 hover:text-slate-900 hover:bg-slate-100">
          <span class="material-symbols-outlined text-[18px]">calendar_month</span>
          <span>Kegiatan SKP</span>
        </a>
        <a href="{{ url('/manage?tab=category') }}" class="nav-item w-full flex items-center gap-3 px-3 py-2 rounded-xl text-xs font-semibold transition text-slate-600 hover:text-slate-900 hover:bg-slate-100">
          <span class="material-symbols-outlined text-[18px]">category</span>
          <span>Kategori Kegiatan</span>
        </a>
        <a href="{{ url('/manage?tab=user') }}" class="nav-item w-full flex items-center gap-3 px-3 py-2 rounded-xl text-xs font-semibold transition text-slate-600 hover:text-slate-900 hover:bg-slate-100">
          <span class="material-symbols-outlined text-[18px]">manage_accounts</span>
          <span>Pengguna &amp; Wewenang</span>
        </a>
        <a href="{{ url('/manage?tab=settings') }}" class="nav-item w-full flex items-center gap-3 px-3 py-2 rounded-xl text-xs font-semibold transition text-slate-600 hover:text-slate-900 hover:bg-slate-100">
          <span class="material-symbols-outlined text-[18px]">tune</span>
          <span>Regulasi Kredit SKP</span>
        </a>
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
    <div id="sidebarUserProfileCard" class="p-2.5 rounded-xl  flex items-center justify-between gap-2 shadow-2xs">
      <div class="flex items-center gap-2.5 min-w-0">
        <div id="sidebarUserAvatar" class="w-9 h-9 rounded-full bg-[#16b3ac] text-white font-black text-xs flex items-center justify-center shrink-0 shadow-xs">
          {{ $sidebarInitials }}
        </div>
        <div class="min-w-0" id="sidebarUserInfo">
          <div class="text-xs font-bold text-slate-900 truncate" id="sidebarUserName">{{ $sidebarName }}</div>
          <div class="text-[10px] text-slate-400 font-mono truncate" id="sidebarUserEmail">{{ $sidebarEmail }}</div>
        </div>
      </div>
      <button type="button" onclick="performLogout()" title="Keluar" class="p-1.5 text-slate-400 hover:text-red-600 hover:bg-red-50 rounded-lg transition shrink-0">
        <span class="material-symbols-outlined text-lg">unfold_more</span>
      </button>
    </div>
  </div>
</aside>
