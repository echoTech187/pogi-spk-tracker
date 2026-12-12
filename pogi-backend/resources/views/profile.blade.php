@extends('layouts.app')

@section('title', 'POGI SKP Tracker - Profil Saya & Keamanan Akun')

@section('content')
  @php
    $authUser = $user ?? Auth::user();
    $displayName = $authUser?->full_name ?? ($authUser?->name ?? 'Pengurus POGI');
    $initials = collect(explode(' ', preg_replace('/^(dr\.|dr\s+|drg\.|prof\.|prof\s+)/i', '', $displayName)))
        ->filter()
        ->map(fn($part) => strtoupper(substr($part, 0, 1)))
        ->take(2)
        ->implode('') ?: 'PG';
    $lastLoginText = $authUser?->last_login_at
        ? \Carbon\Carbon::parse($authUser->last_login_at)->locale('id')->translatedFormat('d M Y, H:i') . ' WIB'
        : 'Sesi Aktif Saat Ini';
    $errBag = isset($errors) ? $errors : new \Illuminate\Support\ViewErrorBag();
    $initialTab = ($errBag->has('current_password') || $errBag->has('new_password'))
        ? 'password'
        : ($activeTab ?? 'profile');
  @endphp

  <div class="max-w-4xl mx-auto space-y-6 pb-8">

    <!-- Page Header -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-1">
      <div class="space-y-1.5 min-w-0">
        <h1 class="text-xl sm:text-2xl font-black text-slate-900 tracking-tight">Profil Saya &amp; Ubah Password</h1>
        <p class="text-xs text-slate-500 max-w-2xl leading-relaxed">
          Kelola identitas akun pengguna dan perbarui kata sandi keamanan konsol POGI SKP Tracker.
        </p>
      </div>
    </div>

    <!-- Flash Alerts -->
    @if(session('success'))
      <div class="p-3.5 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-bold flex items-center gap-2.5 shadow-2xs">
        <span class="material-symbols-outlined text-lg text-[#16b3ac]">check_circle</span>
        <span>{{ session('success') }}</span>
      </div>
    @endif

    @if($errBag->any())
      <div class="p-3.5 rounded-2xl bg-rose-50 border border-rose-200 text-rose-800 text-xs font-semibold flex items-start gap-2.5 shadow-2xs">
        <span class="material-symbols-outlined text-lg text-rose-600 shrink-0">error</span>
        <ul class="list-disc list-inside space-y-0.5">
          @foreach($errBag->all() as $error)
            <li>{{ $error }}</li>
          @endforeach
        </ul>
      </div>
    @endif

    <!-- Account Summary Card -->
    <div class="p-5 sm:p-6 rounded-3xl bg-white border border-slate-200/90 shadow-2xs flex flex-col sm:flex-row sm:items-center justify-between gap-4">
      <div class="flex items-center gap-4 min-w-0">
        <div class="w-14 h-14 rounded-2xl bg-[#16b3ac] text-white font-black text-lg flex items-center justify-center shrink-0 shadow-xs">
          {{ $initials }}
        </div>
        <div class="min-w-0 space-y-1">
          <div class="flex items-center gap-2 flex-wrap">
            <h2 class="text-base sm:text-lg font-black text-slate-900 truncate">{{ $displayName }}</h2>
            <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full bg-emerald-50 text-[#16b3ac] border border-emerald-200 text-[10px] font-extrabold">
              <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span> Aktif
            </span>
          </div>
          <div class="text-xs text-slate-500 font-medium truncate">{{ $roleLabel ?? ($authUser?->role ?? 'Pengurus') }}</div>
          <div class="text-[11px] text-slate-400 font-mono truncate">{{ $authUser?->email ?? '-' }} &bull; {{ $branchName ?? 'Nasional' }}</div>
        </div>
      </div>

      <div class="text-left sm:text-right shrink-0 border-t sm:border-t-0 pt-3 sm:pt-0 border-slate-100">
        <div class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">Login Terakhir</div>
        <div class="text-xs font-bold text-slate-700 font-mono mt-0.5">{{ $lastLoginText }}</div>
      </div>
    </div>

    <!-- Segmented Tabs -->
    <div class="p-1.5 bg-slate-100/90 rounded-2xl inline-flex items-center gap-1.5 text-xs font-bold text-slate-600 border border-slate-200/70">
      <button type="button" onclick="switchProfileTab('profile')" id="tabBtnProfile"
        class="py-2 px-4 rounded-xl transition flex items-center gap-1.5 cursor-pointer {{ $initialTab === 'profile' ? 'bg-white text-slate-900 shadow-2xs font-black' : 'text-slate-600 hover:text-slate-900' }}">
        <span class="material-symbols-outlined text-sm text-[#16b3ac]">person</span>
        <span>Informasi Profil</span>
      </button>
      <button type="button" onclick="switchProfileTab('password')" id="tabBtnPassword"
        class="py-2 px-4 rounded-xl transition flex items-center gap-1.5 cursor-pointer {{ $initialTab === 'password' ? 'bg-white text-slate-900 shadow-2xs font-black' : 'text-slate-600 hover:text-slate-900' }}">
        <span class="material-symbols-outlined text-sm text-[#16b3ac]">lock_reset</span>
        <span>Ubah Password</span>
      </button>
    </div>

    <!-- Pane 1: Informasi Profil -->
    <div id="paneProfile" class="{{ $initialTab === 'profile' ? '' : 'hidden' }} rounded-3xl bg-white border border-slate-200/90 shadow-2xs overflow-hidden">
      <div class="p-5 sm:p-6 border-b border-slate-100">
        <h3 class="text-sm sm:text-base font-black text-slate-900">Informasi Akun Pengguna</h3>
        <p class="text-xs text-slate-500 mt-0.5">Perbarui nama lengkap, alamat email login, dan nomor telepon/WhatsApp aktif Anda.</p>
      </div>

      <form id="profileUpdateForm" method="POST" action="{{ route('profile.update') }}" class="p-5 sm:p-6 space-y-4 text-xs">
        @csrf
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
          <div>
            <label for="profileFullName" class="block font-bold text-slate-700 mb-1.5">Nama Lengkap <span class="text-rose-500">*</span></label>
            <input type="text" id="profileFullName" name="full_name" required
              value="{{ old('full_name', $authUser?->full_name ?? '') }}"
              class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs font-semibold text-slate-900 focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#16b3ac]/25 focus:border-[#16b3ac] transition" />
          </div>

          <div>
            <label for="profileEmail" class="block font-bold text-slate-700 mb-1.5">Email Login <span class="text-rose-500">*</span></label>
            <input type="email" id="profileEmail" name="email" autocomplete="email" required
              value="{{ old('email', $authUser?->email ?? '') }}"
              class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs font-semibold text-slate-900 focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#16b3ac]/25 focus:border-[#16b3ac] transition" />
          </div>

          <div>
            <label for="profilePhone" class="block font-bold text-slate-700 mb-1.5">Nomor Telepon / WhatsApp</label>
            <input type="text" id="profilePhone" name="phone_number" autocomplete="tel" placeholder="Contoh: 081234567890"
              value="{{ old('phone_number', $authUser?->phone_number ?? '') }}"
              class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs font-semibold text-slate-900 focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#16b3ac]/25 focus:border-[#16b3ac] transition" />
          </div>

          <div>
            <label for="profileRoleDisplay" class="block font-bold text-slate-700 mb-1.5">Peran &amp; Wilayah Akses</label>
            <input id="profileRoleDisplay" type="text" readonly disabled
              value="{{ ($authUser?->role ?? '-') . ' • ' . ($branchName ?? 'Nasional') }}"
              class="w-full px-3.5 py-2.5 bg-slate-100 border border-slate-200 rounded-xl text-xs font-semibold text-slate-500 cursor-not-allowed" />
          </div>
        </div>

        <div class="pt-3 border-t border-slate-100 flex items-center justify-end">
          <button type="submit" class="px-5 py-2.5 rounded-xl bg-[#16b3ac] hover:bg-[#129993] text-white font-extrabold text-xs shadow-xs transition inline-flex items-center gap-1.5 cursor-pointer active:scale-95">
            <span class="material-symbols-outlined text-sm">save</span>
            <span>Simpan Perubahan Profil</span>
          </button>
        </div>
      </form>
    </div>

    <!-- Pane 2: Ubah Password -->
    <div id="panePassword" class="{{ $initialTab === 'password' ? '' : 'hidden' }} rounded-3xl bg-white border border-slate-200/90 shadow-2xs overflow-hidden">
      <div class="p-5 sm:p-6 border-b border-slate-100">
        <h3 class="text-sm sm:text-base font-black text-slate-900">Keamanan &amp; Ubah Password</h3>
        <p class="text-xs text-slate-500 mt-0.5">Gunakan kata sandi yang kuat (minimal 8 karakter dengan kombinasi huruf besar, huruf kecil, dan angka).</p>
      </div>

      <form id="profilePasswordForm" method="POST" action="{{ route('profile.password') }}" class="p-5 sm:p-6 space-y-4 text-xs">
        @csrf
        <div class="space-y-4 max-w-lg">
          <div>
            <label for="currentPasswordInput" class="block font-bold text-slate-700 mb-1.5">Password Saat Ini <span class="text-rose-500">*</span></label>
            <div class="relative">
              <input type="password" id="currentPasswordInput" name="current_password" required autocomplete="current-password"
                placeholder="Masukkan password saat ini"
                class="w-full pl-3.5 pr-10 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs font-semibold text-slate-900 focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#16b3ac]/25 focus:border-[#16b3ac] transition" />
              <button type="button" onclick="togglePwdField('currentPasswordInput', this)" class="absolute right-2.5 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-700 p-1 cursor-pointer" aria-label="Lihat password">
                <span class="material-symbols-outlined text-base">visibility</span>
              </button>
            </div>
          </div>

          <div>
            <label for="newPasswordInput" class="block font-bold text-slate-700 mb-1.5">Password Baru <span class="text-rose-500">*</span></label>
            <div class="relative">
              <input type="password" id="newPasswordInput" name="new_password" required autocomplete="new-password"
                placeholder="Minimal 8 karakter (huruf besar, kecil & angka)"
                class="w-full pl-3.5 pr-10 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs font-semibold text-slate-900 focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#16b3ac]/25 focus:border-[#16b3ac] transition" />
              <button type="button" onclick="togglePwdField('newPasswordInput', this)" class="absolute right-2.5 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-700 p-1 cursor-pointer" aria-label="Lihat password">
                <span class="material-symbols-outlined text-base">visibility</span>
              </button>
            </div>
          </div>

          <div>
            <label for="confirmPasswordInput" class="block font-bold text-slate-700 mb-1.5">Konfirmasi Password Baru <span class="text-rose-500">*</span></label>
            <div class="relative">
              <input type="password" id="confirmPasswordInput" name="new_password_confirmation" required autocomplete="new-password"
                placeholder="Ulangi password baru"
                class="w-full pl-3.5 pr-10 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs font-semibold text-slate-900 focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#16b3ac]/25 focus:border-[#16b3ac] transition" />
              <button type="button" onclick="togglePwdField('confirmPasswordInput', this)" class="absolute right-2.5 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-700 p-1 cursor-pointer" aria-label="Lihat password">
                <span class="material-symbols-outlined text-base">visibility</span>
              </button>
            </div>
          </div>
        </div>

        <div class="pt-3 border-t border-slate-100 flex items-center justify-end">
          <button type="submit" class="px-5 py-2.5 rounded-xl bg-[#16b3ac] hover:bg-[#129993] text-white font-extrabold text-xs shadow-xs transition inline-flex items-center gap-1.5 cursor-pointer active:scale-95">
            <span class="material-symbols-outlined text-sm">lock_reset</span>
            <span>Perbarui Password</span>
          </button>
        </div>
      </form>
    </div>

  </div>
@endsection

@section('scripts')
  <script>
    function switchProfileTab(tab) {
      const isPwd = tab === 'password';
      const paneProf = document.getElementById('paneProfile');
      const panePwd = document.getElementById('panePassword');
      const btnProf = document.getElementById('tabBtnProfile');
      const btnPwd = document.getElementById('tabBtnPassword');

      if (paneProf) paneProf.classList.toggle('hidden', isPwd);
      if (panePwd) panePwd.classList.toggle('hidden', !isPwd);

      if (btnProf) {
        btnProf.className = 'py-2 px-4 rounded-xl transition flex items-center gap-1.5 cursor-pointer ' +
          (!isPwd ? 'bg-white text-slate-900 shadow-2xs font-black' : 'text-slate-600 hover:text-slate-900');
      }
      if (btnPwd) {
        btnPwd.className = 'py-2 px-4 rounded-xl transition flex items-center gap-1.5 cursor-pointer ' +
          (isPwd ? 'bg-white text-slate-900 shadow-2xs font-black' : 'text-slate-600 hover:text-slate-900');
      }
    }

    function togglePwdField(inputId, btn) {
      const input = document.getElementById(inputId);
      if (!input) return;
      const show = input.type === 'password';
      input.type = show ? 'text' : 'password';
      const icon = btn?.querySelector('.material-symbols-outlined');
      if (icon) icon.innerText = show ? 'visibility_off' : 'visibility';
      if (btn) btn.setAttribute('aria-label', show ? 'Sembunyikan password' : 'Lihat password');
    }

    ['profileUpdateForm', 'profilePasswordForm'].forEach((formId) => {
      const form = document.getElementById(formId);
      if (!form) return;
      form.addEventListener('submit', () => {
        const submitBtn = form.querySelector('button[type="submit"]');
        if (submitBtn && !submitBtn.disabled) {
          submitBtn.disabled = true;
          submitBtn.classList.add('opacity-70', 'cursor-wait');
        }
      });
    });
  </script>
@endsection
