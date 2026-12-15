@php
  $bmUser = Auth::user() ?? ($user ?? null);
  $bmRoleRaw = $bmUser?->role ?? 'SUPER_ADMIN';
  $bmRole = $bmRoleRaw instanceof \App\Domain\Entities\SystemRole ? $bmRoleRaw->value : strtoupper((string) $bmRoleRaw);
  $bmIsDoctor = $bmUser?->isDoctor() ?? in_array($bmRole, ['DOKTER', 'USER_DOKTER'], true);
@endphp

<nav aria-label="Navigasi Cepat Mobile" class="lg:hidden fixed bottom-0 inset-x-0 z-30 bg-white/95 backdrop-blur-md border-t border-slate-200/90 shadow-[0_-8px_24px_rgba(15,23,42,0.08)] print:hidden">
  <div class="flex items-stretch justify-around h-16 px-1">
    @if($bmIsDoctor)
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
    @else
      @rbac('menu.dashboard')
      <a href="{{ url('/dashboard') }}" data-rbac="menu.dashboard" class="flex-1 flex flex-col items-center justify-center gap-0.5 text-[11px] font-bold transition {{ Request::is('dashboard') || Request::is('/') ? 'text-[#0f766e]' : 'text-slate-600 hover:text-slate-900' }}">
        <span class="material-symbols-outlined text-[22px] {{ Request::is('dashboard') || Request::is('/') ? 'fill' : '' }}" aria-hidden="true">dashboard</span>
        <span class="truncate max-w-full px-0.5">Beranda</span>
      </a>
      @endrbac
      @rbac('menu.doctors')
      <a href="{{ url('/doctors') }}" data-rbac="menu.doctors" class="flex-1 flex flex-col items-center justify-center gap-0.5 text-[11px] font-bold transition {{ Request::is('doctors*') || Request::is('doctor-detail*') ? 'text-[#0f766e]' : 'text-slate-600 hover:text-slate-900' }}">
        <span class="material-symbols-outlined text-[22px] {{ Request::is('doctors*') || Request::is('doctor-detail*') ? 'fill' : '' }}" aria-hidden="true">stethoscope</span>
        <span class="truncate max-w-full px-0.5">Dokter</span>
      </a>
      @endrbac
      @rbac('menu.sip')
      <a href="{{ url('/sip') }}" data-rbac="menu.sip" class="flex-1 flex flex-col items-center justify-center gap-0.5 text-[11px] font-bold transition {{ Request::is('sip*') ? 'text-[#0f766e]' : 'text-slate-600 hover:text-slate-900' }}">
        <span class="material-symbols-outlined text-[22px] {{ Request::is('sip*') ? 'fill' : '' }}" aria-hidden="true">verified_user</span>
        <span class="truncate max-w-full px-0.5">SIP</span>
      </a>
      @endrbac
      @rbac('menu.pic_chat')
      <a href="{{ route('pic-chat.index') }}" data-rbac="menu.pic_chat" class="flex-1 flex flex-col items-center justify-center gap-0.5 text-[11px] font-bold transition {{ Request::is('chat*') ? 'text-[#0f766e]' : 'text-slate-600 hover:text-slate-900' }}">
        <span class="material-symbols-outlined text-[22px] {{ Request::is('chat*') ? 'fill' : '' }}" aria-hidden="true">support_agent</span>
        <span class="truncate max-w-full px-0.5">Chat PIC</span>
      </a>
      @endrbac
      <button type="button" onclick="toggleMobileSidebar(true)" class="flex-1 flex flex-col items-center justify-center gap-0.5 text-[11px] font-bold text-slate-600 hover:text-slate-900 cursor-pointer">
        <span class="material-symbols-outlined text-[22px]" aria-hidden="true">menu</span>
        <span>Menu</span>
      </button>
    @endif
  </div>
</nav>
