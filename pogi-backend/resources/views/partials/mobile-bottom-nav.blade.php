@php
  $bmUser = Auth::user() ?? ($user ?? null);
  $bmRoleRaw = $bmUser?->role ?? 'SUPER_ADMIN';
  $bmRole = $bmRoleRaw instanceof \App\Domain\Entities\SystemRole ? $bmRoleRaw->value : strtoupper((string) $bmRoleRaw);
  $bmIsDoctor = $bmUser?->isDoctor() ?? in_array($bmRole, ['DOKTER', 'USER_DOKTER'], true);
@endphp

@if($bmIsDoctor)
<nav id="doctorThumbDock" aria-label="Navigasi Cepat Mobile" class="lg:hidden fixed bottom-0 inset-x-0 z-30 bg-white/95 backdrop-blur-md border-t border-slate-200/90 shadow-[0_-8px_24px_rgba(15,23,42,0.08)] print:hidden">
  <div class="flex items-stretch justify-around h-16 px-1">
    @rbac('menu.portal_skp')
    <a href="{{ route('doctor.portal.overview') }}" data-rbac="menu.portal_skp" class="flex-1 flex flex-col items-center justify-center gap-0.5 text-[11px] font-bold transition {{ Request::is('portal/skp*') ? 'text-[#0f766e]' : 'text-slate-600 hover:text-slate-900' }}">
      <span class="material-symbols-outlined text-[22px] {{ Request::is('portal/skp*') ? 'fill' : '' }}" aria-hidden="true">home</span>
      <span class="truncate max-w-full px-0.5">SKP Saya</span>
    </a>
    @endrbac
    @rbac('menu.portal_documents')
    <a href="{{ route('doctor.portal.documents') }}" data-rbac="menu.portal_documents" class="flex-1 flex flex-col items-center justify-center gap-0.5 text-[11px] font-bold transition {{ Request::is('portal/documents*') ? 'text-[#0f766e]' : 'text-slate-600 hover:text-slate-900' }}">
      <span class="material-symbols-outlined text-[22px] {{ Request::is('portal/documents*') ? 'fill' : '' }}" aria-hidden="true">upload_file</span>
      <span class="truncate max-w-full px-0.5">Unggah</span>
    </a>
    @endrbac
    @rbac('menu.portal_sip')
    <a href="{{ route('doctor.portal.sip') }}" data-rbac="menu.portal_sip" class="flex-1 flex flex-col items-center justify-center gap-0.5 text-[11px] font-bold transition {{ Request::is('portal/sip*') ? 'text-[#0f766e]' : 'text-slate-600 hover:text-slate-900' }}">
      <span class="material-symbols-outlined text-[22px] {{ Request::is('portal/sip*') ? 'fill' : '' }}" aria-hidden="true">verified_user</span>
      <span class="truncate max-w-full px-0.5">SIP Saya</span>
    </a>
    @endrbac
    @rbac('menu.pic_chat')
    <a href="{{ route('pic-chat.index') }}" data-rbac="menu.pic_chat" class="flex-1 flex flex-col items-center justify-center gap-0.5 text-[11px] font-bold transition {{ Request::is('chat*') ? 'text-[#0f766e]' : 'text-slate-600 hover:text-slate-900' }}">
      <span class="material-symbols-outlined text-[22px] {{ Request::is('chat*') ? 'fill' : '' }}" aria-hidden="true">support_agent</span>
      <span class="truncate max-w-full px-0.5">Tanya PIC</span>
    </a>
    @endrbac
    <button type="button" onclick="toggleMobileSidebar(true)" class="flex-1 flex flex-col items-center justify-center gap-0.5 text-[11px] font-bold text-slate-600 hover:text-slate-900 cursor-pointer">
      <span class="material-symbols-outlined text-[22px]" aria-hidden="true">menu</span>
      <span>Menu</span>
    </button>
  </div>
</nav>
@else
<!-- B2B Adaptive Two-Thumb Dock (< lg) -->
<nav id="b2bThumbDock" aria-label="Akses Cepat Dua Jempol" class="lg:hidden fixed bottom-0 inset-x-0 z-30 bg-white/95 backdrop-blur-md border-t border-slate-200/90 shadow-[0_-8px_24px_rgba(15,23,42,0.08)] print:hidden">
  <div class="flex items-center justify-around h-16 px-1.5 gap-1">
    <!-- Left Thumb 1: Beranda -->
    <a href="{{ url('/dashboard') }}" class="flex-1 min-w-0 flex flex-col items-center justify-center gap-0.5 py-1 text-[11px] font-bold transition {{ Request::is('dashboard') || Request::is('/') ? 'text-[#0f766e]' : 'text-slate-600 hover:text-slate-900' }}">
      <span class="material-symbols-outlined text-[22px] {{ Request::is('dashboard') || Request::is('/') ? 'fill' : '' }}" aria-hidden="true">home</span>
      <span class="truncate max-w-full">Beranda</span>
    </a>

    <!-- Left Thumb 2: Adaptive Filter / Cari -->
    <button type="button" id="b2bThumbFilterOrSearchBtn" onclick="triggerTwoThumbFilterOrSearch()" class="flex-1 min-w-0 flex flex-col items-center justify-center gap-0.5 py-1 text-[11px] font-bold text-slate-600 hover:text-slate-900 active:scale-95 transition cursor-pointer">
      <span id="b2bThumbFilterOrSearchIcon" class="material-symbols-outlined text-[22px]" aria-hidden="true">search</span>
      <span id="b2bThumbFilterOrSearchLabel" class="truncate max-w-full">Cari</span>
    </button>

    <!-- Center Thumb: Primary Transaction Action -->
    <button type="button" id="b2bThumbPrimaryBtn" onclick="triggerTwoThumbPrimaryAction()" class="shrink-0 -mt-3.5 px-3.5 h-12 rounded-2xl bg-[#16b3ac] hover:bg-[#129993] text-white shadow-lg shadow-[#16b3ac]/30 border-2 border-white inline-flex items-center justify-center gap-1.5 text-xs font-extrabold active:scale-95 transition cursor-pointer">
      <span id="b2bThumbPrimaryIcon" class="material-symbols-outlined text-[20px]" aria-hidden="true">groups</span>
      <span id="b2bThumbPrimaryLabel" class="whitespace-nowrap">Dokter</span>
    </button>

    <!-- Right Thumb 1: Page Actions Bottom Sheet -->
    <button type="button" id="b2bThumbActionsBtn" onclick="triggerTwoThumbActionsSheet()" class="flex-1 min-w-0 flex flex-col items-center justify-center gap-0.5 py-1 text-[11px] font-bold text-slate-600 hover:text-slate-900 active:scale-95 transition cursor-pointer">
      <span class="material-symbols-outlined text-[22px]" aria-hidden="true">bolt</span>
      <span class="truncate max-w-full">Aksi</span>
    </button>

    <!-- Right Thumb 2: Sidebar Menu -->
    <button type="button" onclick="toggleMobileSidebar(true)" class="flex-1 min-w-0 flex flex-col items-center justify-center gap-0.5 py-1 text-[11px] font-bold text-slate-600 hover:text-slate-900 active:scale-95 transition cursor-pointer">
      <span class="material-symbols-outlined text-[22px]" aria-hidden="true">menu</span>
      <span class="truncate max-w-full">Menu</span>
    </button>
  </div>
</nav>

<!-- Universal Two-Thumb Quick Actions Bottom Sheet (Fallback & Global Thumb Access) -->
<x-drawer-bottom
  id="pogiUniversalThumbDrawer"
  title="Aksi Cepat Dua Jempol"
  subtitle="Akses cepat pencarian, notifikasi, & navigasi dari bawah layar"
  icon="bolt"
  max-width="max-w-md"
  close-action="document.getElementById('pogiUniversalThumbDrawer')?.classList.add('hidden')">
  <div class="space-y-2.5">
    <button type="button" onclick="event.stopPropagation(); document.getElementById('pogiUniversalThumbDrawer')?.classList.add('hidden'); openGlobalSearchOverlay()" class="w-full flex items-center justify-between gap-3 p-3.5 rounded-2xl bg-slate-50 hover:bg-slate-100 border border-slate-200/80 text-left cursor-pointer">
      <div class="flex items-center gap-3 min-w-0">
        <span class="w-9 h-9 rounded-xl bg-teal-50 text-[#0f766e] inline-flex items-center justify-center shrink-0"><span class="material-symbols-outlined text-lg" aria-hidden="true">search</span></span>
        <div class="min-w-0">
          <div class="text-xs font-extrabold text-slate-900">Cari Dokter / Faskes / STR</div>
          <div class="text-[11px] text-slate-500 truncate">Buka pencarian global dari bawah layar</div>
        </div>
      </div>
      <span class="material-symbols-outlined text-slate-400 text-base shrink-0" aria-hidden="true">chevron_right</span>
    </button>

    <button type="button" onclick="event.stopPropagation(); document.getElementById('pogiUniversalThumbDrawer')?.classList.add('hidden'); toggleTopNotifDropdown()" class="w-full flex items-center justify-between gap-3 p-3.5 rounded-2xl bg-slate-50 hover:bg-slate-100 border border-slate-200/80 text-left cursor-pointer">
      <div class="flex items-center gap-3 min-w-0">
        <span class="w-9 h-9 rounded-xl bg-amber-50 text-amber-600 inline-flex items-center justify-center shrink-0"><span class="material-symbols-outlined text-lg" aria-hidden="true">notifications</span></span>
        <div class="min-w-0">
          <div class="text-xs font-extrabold text-slate-900">Notifikasi Sistem</div>
          <div class="text-[11px] text-slate-500 truncate">Lihat pembaruan SIP, SKP, dan berkas</div>
        </div>
      </div>
      <span class="material-symbols-outlined text-slate-400 text-base shrink-0" aria-hidden="true">chevron_right</span>
    </button>

    <a href="{{ url('/doctors') }}" class="w-full flex items-center justify-between gap-3 p-3.5 rounded-2xl bg-slate-50 hover:bg-slate-100 border border-slate-200/80 text-left cursor-pointer">
      <div class="flex items-center gap-3 min-w-0">
        <span class="w-9 h-9 rounded-xl bg-sky-50 text-sky-600 inline-flex items-center justify-center shrink-0"><span class="material-symbols-outlined text-lg" aria-hidden="true">groups</span></span>
        <div class="min-w-0">
          <div class="text-xs font-extrabold text-slate-900">Direktori Anggota Dokter</div>
          <div class="text-[11px] text-slate-500 truncate">Pantau kecukupan 160 SKP &amp; verifikasi</div>
        </div>
      </div>
      <span class="material-symbols-outlined text-slate-400 text-base shrink-0" aria-hidden="true">chevron_right</span>
    </a>

    <a href="{{ url('/sip') }}" class="w-full flex items-center justify-between gap-3 p-3.5 rounded-2xl bg-slate-50 hover:bg-slate-100 border border-slate-200/80 text-left cursor-pointer">
      <div class="flex items-center gap-3 min-w-0">
        <span class="w-9 h-9 rounded-xl bg-indigo-50 text-indigo-600 inline-flex items-center justify-center shrink-0"><span class="material-symbols-outlined text-lg" aria-hidden="true">badge</span></span>
        <div class="min-w-0">
          <div class="text-xs font-extrabold text-slate-900">Pengurusan &amp; Rekomendasi SIP</div>
          <div class="text-[11px] text-slate-500 truncate">Proses pengajuan dan verifikasi berkas SIP</div>
        </div>
      </div>
      <span class="material-symbols-outlined text-slate-400 text-base shrink-0" aria-hidden="true">chevron_right</span>
    </a>
  </div>
</x-drawer-bottom>
@endif
