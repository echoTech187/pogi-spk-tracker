@php
  $headerUser = Auth::user() ?? ($user ?? null);
  $headerName = $headerUser?->full_name ?? ($headerUser?->name ?? 'Super Admin');
  $headerEmail = $headerUser?->email ?? 'super@example.com';
  $rawHeaderRole = $headerUser?->role ?? 'SUPER_ADMIN';
  $headerRole = $rawHeaderRole instanceof \App\Domain\Entities\SystemRole ? $rawHeaderRole->value : strtoupper((string) $rawHeaderRole);
  $isDoctorHeader = $headerUser?->isDoctor() ?? in_array($headerRole, ['DOKTER', 'USER_DOKTER'], true);
  $headerRoleMeta = $headerUser ? \App\Support\Rbac::roleMeta($headerUser) : [];
  $headerRoleLabel = match($headerRole) {
      'SUPER_ADMIN' => 'Super Admin Sistem',
      'ADMIN_PUSAT' => 'POGI Pusat (Monitoring All Area)',
      'ADMIN_POGI' => 'Admin POGI (Data Entry & Kemenkes)',
      'ADMIN_CABANG' => 'Admin Cabang (Monitoring Daerah)',
      'DOKTER', 'USER_DOKTER' => 'Dokter Spesialis Obgyn (Portal B2C)',
      default => (string) ($headerRoleMeta['name'] ?? ($headerRole ?: 'Pengurus'))
  };
  $headerInitials = collect(explode(' ', preg_replace('/^(dr\.|dr\s+|drg\.|prof\.|prof\s+)/i', '', $headerName)))->filter()->map(fn($part) => strtoupper(substr($part, 0, 1)))->take(2)->implode('') ?: 'SA';
  $notifPendingCount = $notifPendingCount ?? 0;
  $notifTime = $notifTime ?? 'Baru saja';
@endphp

<header class="px-0 py-1 sticky top-0 z-30 shrink-0 w-full bg-[#ebf1f6] print:hidden">
  <div class="h-14 sm:h-16 px-2.5 sm:px-6 flex items-center justify-between gap-1.5 sm:gap-3">
    <!-- Left: Mobile menu button -->
    <div class="flex items-center gap-1.5 sm:gap-3 min-w-0 shrink-0">
      <button type="button" onclick="toggleMobileSidebar(true)" class="lg:hidden p-2 -ml-0.5 text-slate-700 hover:text-slate-900 hover:bg-slate-100 rounded-xl transition shrink-0 cursor-pointer min-h-[42px] min-w-[42px] flex items-center justify-center" aria-label="Buka Menu">
        <span class="material-symbols-outlined text-2xl">menu</span>
      </button>
    </div>

    <!-- Center: Global Search Input (B2B) atau Identitas Portal B2C Dokter -->
    @if($isDoctorHeader)
      <div class="flex-1 flex items-center justify-center sm:justify-start min-w-0 mx-1 sm:mx-4">
        <div class="inline-flex items-center gap-2 px-3 py-1.5 rounded-xl bg-teal-50/80 border border-teal-200/80 text-xs font-bold text-[#0f8b85] truncate max-w-full">
          <span class="w-4 h-4 aspect-square shrink-0 inline-flex items-center justify-center" data-lottie="/assets/lottie/pogi-sync-wave.json" data-lottie-trigger="autoplay" aria-hidden="true">
            <span data-lottie-fallback class="w-2 h-2 rounded-full bg-[#16b3ac] animate-pulse"></span>
          </span>
          <span class="truncate">Portal Dokter Sp.OG</span>
        </div>
      </div>
    @else
      <div class="relative flex-1 max-w-xs sm:max-w-sm md:max-w-md lg:max-w-lg mx-1 sm:mx-4">
        <div class="relative flex items-center">
          <span class="material-symbols-outlined absolute left-3 z-10 text-slate-500 text-[15px] pointer-events-none" aria-hidden="true">search</span>
          <input type="text" id="topGlobalSearchInput" role="combobox" aria-autocomplete="list" aria-expanded="false" aria-controls="topSearchResultsDropdown" aria-label="Pencarian cepat dokter, rumah sakit, cabang POGI, STR, atau SIP" onclick="openGlobalSearchOverlay()" oninput="handleGlobalTopSearch(this.value)" onkeydown="handleGlobalSearchKeydown(event)" placeholder="Cari dokter / Faskes / STR..." class="neu-inset w-full min-h-[42px] pl-9 pr-8 py-2 rounded-2xl text-sm sm:text-xs font-semibold text-slate-800 placeholder-slate-500 focus:bg-white/90 focus:outline-none focus:ring-2 focus:ring-[#16b3ac]/40 transition-colors">
          <button type="button" id="clearTopSearchBtn" onclick="clearGlobalTopSearch()" aria-label="Hapus pencarian" title="Hapus pencarian" class="hidden absolute right-2.5 z-10 text-slate-500 hover:text-slate-700 p-1 cursor-pointer">
            <span class="material-symbols-outlined text-sm" aria-hidden="true">close</span>
          </button>
        </div>
        <!-- Dropdown Live Search Results (Full-screen top:0 on mobile, frosted glass dropdown on sm+) -->
        <div id="topSearchResultsDropdown" role="listbox" aria-live="polite" class="hidden fixed sm:absolute inset-0 h-dvh sm:h-auto sm:inset-auto sm:left-0 sm:right-0 sm:top-full sm:mt-2 bg-white/95 sm:bg-white/80 backdrop-blur-2xl rounded-none sm:rounded-2xl shadow-2xl border-0 sm:border sm:border-white/85 z-[60] sm:z-50 sm:max-h-96 sm:overflow-y-auto no-scrollbar">
          <div class="flex flex-col h-full sm:block">
            <!-- Mobile Top-0 Full-Screen Search Bar -->
            <div class="sm:hidden px-3 py-2.5 border-b border-slate-200/80 bg-white flex items-center gap-2 shrink-0">
              <button type="button" onclick="event.stopPropagation(); closeGlobalSearchOverlay()" aria-label="Tutup pencarian" class="w-9 h-9 rounded-xl text-slate-600 hover:bg-slate-100 inline-flex items-center justify-center shrink-0 cursor-pointer">
                <span class="material-symbols-outlined text-xl" aria-hidden="true">arrow_back</span>
              </button>
              <div class="relative flex-1 min-w-0 flex items-center">
                <span class="material-symbols-outlined absolute left-3 z-10 text-slate-400 text-[15px] pointer-events-none" aria-hidden="true">search</span>
                <input type="text" id="mobileGlobalSearchInput" aria-label="Ketik pencarian global" oninput="syncMobileGlobalSearch(this.value)" onkeydown="handleGlobalSearchKeydown(event)" placeholder="Cari dokter, Faskes, cabang, STR..." class="w-full h-10 pl-9 pr-9 rounded-xl bg-slate-100/90 border border-slate-200/80 text-sm font-semibold text-slate-800 placeholder:text-slate-400 focus:bg-white focus:outline-none focus:border-[#16b3ac]" />
                <button type="button" id="clearMobileSearchBtn" onclick="clearGlobalTopSearch(true)" aria-label="Bersihkan teks pencarian" class="hidden absolute right-2 p-1 text-slate-400 hover:text-slate-700 cursor-pointer">
                  <span class="material-symbols-outlined text-base" aria-hidden="true">close</span>
                </button>
              </div>
            </div>
            <div id="topSearchResultsBody" class="flex-1 overflow-y-auto no-scrollbar py-2"></div>
          </div>
        </div>
      </div>
    @endif

    <!-- Right: Portal Aksi, Notifikasi & Profil User -->
    <div class="flex items-center gap-2 sm:gap-3 shrink-0">
      @if($isDoctorHeader)
        @rbac('menu.lms_plataran')
        <a href="https://lms.kemkes.go.id/" target="_blank" rel="noopener noreferrer" data-rbac="menu.lms_plataran"
          class="hidden sm:inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-emerald-50 hover:bg-emerald-100 text-[#16b3ac] border border-emerald-200/80 font-bold text-xs transition shadow-2xs"
          title="Buka Portal LMS Plataran Sehat Kemenkes">
          <span class="material-symbols-outlined text-base text-emerald-700">school</span>
          <span class="hidden md:inline">LMS Plataran Sehat</span>
          <span class="material-symbols-outlined text-xs">open_in_new</span>
        </a>
        @endrbac
      @else
        <!-- Notification Bell with Red Dot Indicator -->
        @rbac('header.notifications')
        <div class="relative" data-rbac="header.notifications">
          <button type="button" id="topNotifBtn" onclick="toggleTopNotifDropdown()" class="relative p-2 rounded-xl text-slate-600 hover:text-slate-900 hover:bg-slate-100 transition cursor-pointer" aria-label="Notifikasi">
            <span class="material-symbols-outlined text-xl">notifications</span>
            <span id="notifBadgeDot" class="{{ ($notifUnreadCount ?? 0) > 0 ? '' : 'hidden ' }}absolute top-1.5 right-1.5 w-2 h-2 rounded-full bg-red-500 ring-2 ring-white animate-pulse"></span>
          </button>
          <!-- Notification Dropdown Menu (Full-screen top:0 on mobile, frosted glass dropdown on sm+) -->
          <div id="topNotifDropdown" class="hidden fixed sm:absolute inset-0 h-dvh sm:h-auto sm:inset-auto sm:right-0 sm:top-full sm:mt-2 sm:w-96 bg-white/95 sm:bg-white/80 backdrop-blur-2xl rounded-none sm:rounded-2xl shadow-2xl border-0 sm:border sm:border-white/85 z-[60] sm:z-50 text-xs">
            <div class="flex flex-col h-full sm:block">
              <div class="px-4 py-3 sm:py-2.5 border-b border-slate-200/80 flex items-center justify-between gap-2 shrink-0 bg-white">
                <span class="font-extrabold text-slate-900 text-sm sm:text-xs whitespace-nowrap">Notifikasi</span>
                <div class="flex items-center gap-2 shrink-0">
                  <button type="button" onclick="markAllNotificationsAsRead()" class="text-[11px] text-[#16b3ac] hover:underline font-bold whitespace-nowrap cursor-pointer">
                    Tandai Dibaca
                  </button>
                  <button type="button" onclick="document.getElementById('topNotifDropdown')?.classList.add('hidden')" aria-label="Tutup notifikasi" class="sm:hidden w-8 h-8 rounded-xl text-slate-500 hover:text-slate-800 hover:bg-slate-100 inline-flex items-center justify-center cursor-pointer">
                    <span class="material-symbols-outlined text-xl" aria-hidden="true">close</span>
                  </button>
                </div>
              </div>
              <div id="notifListContainer" class="flex-1 overflow-y-auto no-scrollbar divide-y divide-slate-100 sm:max-h-80">
                @forelse(($headerNotifications ?? []) as $notifItem)
                  @php
                    $nType = strtoupper((string) ($notifItem['type'] ?? 'SYSTEM'));
                    $nIcon = match ($nType) {
                        'CHAT' => 'forum',
                        'DOCUMENT' => 'upload_file',
                        'CONSENT' => 'verified_user',
                        'SIP' => 'badge',
                        'FOLLOW_UP' => 'pending_actions',
                        default => 'notifications',
                    };
                    $nIconCls = match ($nType) {
                        'CHAT' => 'bg-teal-50 text-[#0f766e]',
                        'DOCUMENT' => 'bg-sky-50 text-sky-600',
                        'CONSENT' => 'bg-emerald-50 text-emerald-700',
                        'SIP' => 'bg-indigo-50 text-indigo-600',
                        'FOLLOW_UP' => 'bg-amber-50 text-amber-600',
                        default => 'bg-slate-100 text-slate-600',
                    };
                    $nHref = !empty($notifItem['action_url']) ? url($notifItem['action_url']) : '#';
                  @endphp
                  <a href="{{ $nHref }}" onclick="markOneNotificationAsRead({{ (int) $notifItem['id'] }}, this)" class="p-4 sm:p-3.5 hover:bg-slate-50 transition flex items-start gap-3 cursor-pointer {{ !empty($notifItem['is_unread']) ? 'bg-teal-50/25' : '' }}">
                    <div class="w-8 h-8 sm:w-7 sm:h-7 rounded-lg {{ $nIconCls }} flex items-center justify-center shrink-0 mt-0.5">
                      <span class="material-symbols-outlined text-base">{{ $nIcon }}</span>
                    </div>
                    <div class="min-w-0 flex-1">
                      <div class="flex items-center justify-between gap-2">
                        <div class="font-bold text-slate-900 text-xs truncate">{{ $notifItem['title'] }}</div>
                        @if(!empty($notifItem['is_unread']))
                          <span data-notif-item-dot class="w-2 h-2 rounded-full bg-red-500 shrink-0"></span>
                        @endif
                      </div>
                      <div class="text-[11px] text-slate-500 mt-0.5 leading-relaxed">{{ $notifItem['message'] }}</div>
                      <div class="text-[11px] text-slate-400 mt-1 font-mono">{{ $notifItem['time_label'] ?? 'Baru saja' }}</div>
                    </div>
                  </a>
                @empty
                  <div class="p-6 text-center text-xs text-slate-400">
                    Belum ada pemberitahuan terbaru.
                  </div>
                @endforelse
                @rbac('header.activity_link')
                <div class="px-4 py-3 border-t border-slate-100 flex items-center justify-between text-xs" data-rbac="header.activity_link">
                  <a href="{{ url('/activity') }}" class="text-[#0f766e] hover:text-[#16b3ac] font-bold inline-flex items-center gap-1.5 transition">
                    <span>Buka Log Aktivitas Lengkap</span>
                    <span class="material-symbols-outlined text-sm">arrow_forward</span>
                  </a>
                </div>
                @endrbac
              </div>
            </div>
          </div>
        </div>
        @endrbac
      @endif

      <!-- User Avatar Profile Circle -->
      <div class="relative">
        <button type="button" id="topUserBtn" onclick="toggleTopUserDropdown()" aria-label="Profil Pengguna" class="w-9 h-9 rounded-full bg-[#16b3ac] hover:bg-[#129993] text-white font-black text-xs flex items-center justify-center shadow-xs transition cursor-pointer ring-2 ring-emerald-600/20" title="Profil Pengguna">
          <span id="headerUserInitials">{{ $headerInitials }}</span>
        </button>
        <!-- User Profile Dropdown Menu (Full-screen top:0 on mobile, frosted glass dropdown on sm+) -->
        <div id="topUserDropdown" class="hidden fixed sm:absolute inset-0 h-dvh sm:h-auto sm:inset-auto sm:right-0 sm:top-full sm:mt-2 sm:w-72 bg-white/95 sm:bg-white/80 backdrop-blur-2xl rounded-none sm:rounded-2xl shadow-2xl border-0 sm:border sm:border-white/85 z-[60] sm:z-50 text-xs">
          <div class="flex flex-col h-full sm:block">
            <div class="sm:hidden px-4 py-3 border-b border-slate-200/80 flex items-center justify-between shrink-0 bg-white">
              <span class="font-extrabold text-slate-900 text-sm">Akun &amp; Profil</span>
              <button type="button" onclick="document.getElementById('topUserDropdown')?.classList.add('hidden')" aria-label="Tutup menu profil" class="w-8 h-8 rounded-xl text-slate-500 hover:text-slate-800 hover:bg-slate-100 inline-flex items-center justify-center cursor-pointer">
                <span class="material-symbols-outlined text-xl" aria-hidden="true">close</span>
              </button>
            </div>
            <div class="flex-1 overflow-y-auto no-scrollbar sm:py-2">
            <div class="px-4 py-4 sm:py-2.5 border-b border-slate-100 flex items-center gap-3">
              <div class="w-12 h-12 sm:w-10 sm:h-10 rounded-full bg-[#16b3ac] text-white font-black text-base sm:text-sm flex items-center justify-center shrink-0 shadow-2xs" id="headerDropdownAvatar">
                {{ $headerInitials }}
              </div>
              <div class="min-w-0">
                <div class="font-bold text-slate-900 text-sm sm:text-xs truncate" id="headerDropdownName">{{ $headerName }}</div>
                <div class="text-xs sm:text-[10px] text-slate-500 truncate" id="headerDropdownRole">{{ $headerRoleLabel }}</div>
                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-emerald-50 text-[#16b3ac] border border-emerald-200 text-[11px] font-bold mt-1">
                  <span class="w-1 h-1 rounded-full bg-emerald-600"></span> Online
                </span>
              </div>
            </div>
            <div class="py-2 sm:py-1">
              <a href="{{ url('/profile') }}" class="w-full text-left px-4 py-3.5 sm:py-2.5 hover:bg-slate-50 text-slate-700 flex items-center gap-3 sm:gap-2.5 font-semibold text-sm sm:text-xs transition">
                <span class="material-symbols-outlined text-lg sm:text-base text-[#16b3ac]">person</span>
                <span>Profil Saya</span>
              </a>
              <a href="{{ url('/profile?tab=password') }}" class="w-full text-left px-4 py-3.5 sm:py-2.5 hover:bg-slate-50 text-slate-700 flex items-center gap-3 sm:gap-2.5 font-semibold text-sm sm:text-xs transition">
                <span class="material-symbols-outlined text-lg sm:text-base text-[#16b3ac]">lock_reset</span>
                <span>Ubah Password</span>
              </a>
            </div>
            <div class="pt-2 sm:pt-1 border-t border-slate-100 px-3 sm:px-2 pb-4 sm:pb-1">
              <button type="button" onclick="performLogout()" class="w-full text-left px-3 py-3 sm:py-2 text-red-600 hover:bg-red-50 rounded-xl font-bold text-sm sm:text-xs flex items-center gap-2.5 sm:gap-2 transition cursor-pointer">
                <span class="material-symbols-outlined text-lg sm:text-base">logout</span>
                <span>Keluar Sistem (Logout)</span>
              </button>
            </div>
          </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</header>
