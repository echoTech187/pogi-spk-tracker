@extends('layouts.app')

@section('title', 'Manajemen RBAC & Visibilitas UI - POGI SKP Tracker')

@section('content')
<div class="space-y-6 pb-20">
  <!-- Executive Header -->
  <div class="flex flex-col xl:flex-row xl:items-center justify-between gap-4 pb-1">
    <div class="space-y-1.5 min-w-0">
      <h1 class="text-xl sm:text-2xl font-black text-slate-900 tracking-tight">
        Manajemen Matriks RBAC
      </h1>
      <p class="text-xs text-slate-500 max-w-3xl leading-relaxed">
        Atur tampil/sembunyinya menu sidebar, halaman, tombol aksi, maupun elemen UI kustom untuk setiap peran secara fleksibel dan real-time. Setiap perubahan otomatis menyinkronkan antarmuka (UI) dan keamanan endpoint backend.
      </p>
    </div>

    <div class="flex flex-wrap items-center gap-2 shrink-0">
      <button type="button" onclick="openRbacRoleModal()" class="px-3.5 py-2 rounded-xl bg-white border border-slate-200 hover:bg-slate-50 text-slate-700 text-xs font-bold shadow-2xs transition inline-flex items-center gap-1.5 cursor-pointer">
        <span class="material-symbols-outlined text-base text-purple-600">group_add</span>
        <span>Peran Kustom</span>
      </button>
      <button type="button" onclick="openRbacPermissionModal()" class="px-3.5 py-2 rounded-xl bg-white border border-slate-200 hover:bg-slate-50 text-slate-700 text-xs font-bold shadow-2xs transition inline-flex items-center gap-1.5 cursor-pointer">
        <span class="material-symbols-outlined text-base text-[#16b3ac]">add_box</span>
        <span>Aturan UI / Tombol</span>
      </button>
      <button type="button" onclick="confirmResetAllRbac()" class="px-3.5 py-2 rounded-xl bg-amber-50 hover:bg-amber-100 text-amber-800 border border-amber-200 text-xs font-bold shadow-2xs transition inline-flex items-center gap-1.5 cursor-pointer">
        <span class="material-symbols-outlined text-base">restart_alt</span>
        <span>Reset Default</span>
      </button>
      <button type="button" id="topSaveRbacBtn" onclick="saveRbacMatrixChanges()" disabled class="px-4 py-2 rounded-xl bg-[#16b3ac] hover:bg-[#129993] disabled:opacity-45 disabled:cursor-not-allowed text-white text-xs font-extrabold shadow-xs transition inline-flex items-center gap-1.5 cursor-pointer">
        <span class="material-symbols-outlined text-base">save</span>
        <span>Simpan Perubahan</span>
        <span id="topUnsavedBadge" class="hidden ml-1 px-1.5 py-0.5 rounded-full bg-white text-[#0f8b85] text-[10px] font-black">0</span>
      </button>
    </div>
  </div>

  <!-- Role Summary & Quick Preset Cards -->
  <div id="rbacRoleCardsGrid" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 2xl:grid-cols-5 gap-3">
    <!-- Rendered via JS from LIVE_RBAC_DATA -->
  </div>

  <!-- Filter & Search Controls -->
  <div class="p-4 rounded-2xl bg-white border border-slate-200/90 shadow-2xs space-y-3">
    <div class="grid grid-cols-1 md:grid-cols-12 gap-3 items-center">
      <div class="md:col-span-5 relative">
        <span class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 text-lg">search</span>
        <input type="text" id="rbacSearchInput" oninput="renderRbacMatrix()" placeholder="Cari label izin, key (btn.doctors...), route, atau selector CSS..." class="w-full pl-9 pr-3 py-2 bg-slate-50 hover:bg-slate-100/80 focus:bg-white border border-slate-200 rounded-xl text-xs font-semibold text-slate-800 focus:outline-none focus:border-[#16b3ac]" />
      </div>

      <div class="md:col-span-3">
        <select id="rbacModuleFilter" onchange="renderRbacMatrix()" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs font-bold text-slate-700 focus:outline-none focus:border-[#16b3ac]">
          <option value="">Semua Modul</option>
        </select>
      </div>

      <div class="md:col-span-2">
        <select id="rbacTypeFilter" onchange="renderRbacMatrix()" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs font-bold text-slate-700 focus:outline-none focus:border-[#16b3ac]">
          <option value="">Semua Tipe</option>
          <option value="MENU">Menu Sidebar</option>
          <option value="PAGE">Akses Halaman</option>
          <option value="BUTTON">Tombol &amp; Aksi UI</option>
          <option value="FEATURE">Fitur &amp; API</option>
          <option value="CUSTOM_UI">Aturan UI Kustom</option>
        </select>
      </div>

      <div class="md:col-span-2">
        <select id="rbacFocusRoleFilter" onchange="renderRbacMatrix()" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs font-bold text-slate-700 focus:outline-none focus:border-[#16b3ac]">
          <option value="">Tampilkan Semua Peran</option>
        </select>
      </div>
    </div>

    <div class="flex flex-wrap items-center justify-between gap-2 pt-2 border-t border-slate-100 text-[11px] text-slate-500">
      <div class="flex flex-wrap items-center gap-2">
        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-teal-50 text-[#0f8b85] border border-teal-200 font-bold">MENU = Sidebar + Rute</span>
        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-sky-50 text-sky-700 border border-sky-200 font-bold">BUTTON = Show/Hide Tombol</span>
        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-purple-50 text-purple-700 border border-purple-200 font-bold">CUSTOM_UI = Selector CSS Bebas</span>
      </div>
      <div class="font-semibold">
        Menampilkan <span id="rbacFilteredCount" class="font-black text-slate-800">{{ count($rbacPermissions) }}</span> aturan akses
      </div>
    </div>
  </div>

  <!-- Desktop Matrix Table -->
  <div class="hidden md:block rounded-2xl bg-white border border-slate-200/90 shadow-2xs overflow-hidden">
    <div class="overflow-x-auto max-h-[70vh]">
      <table class="w-full text-left text-xs border-collapse">
        <thead id="rbacMatrixThead" class="sticky top-0 z-20 bg-slate-50 border-b border-slate-200 text-slate-600 shadow-2xs">
          <!-- Rendered by JS -->
        </thead>
        <tbody id="rbacMatrixTbody" class="divide-y divide-slate-100">
          <!-- Rendered by JS -->
        </tbody>
      </table>
    </div>
  </div>

  <!-- Mobile Role-Permission Cards -->
  <div id="rbacMobileContainer" class="md:hidden space-y-3">
    <!-- Rendered by JS -->
  </div>
</div>
@endsection

@section('modals')
<!-- Sticky Unsaved Changes Action Bar (Fixed Bottom Viewport) -->
<div id="rbacUnsavedBar" class="hidden fixed bottom-4 left-1/2 -translate-x-1/2 z-[9000] w-[94vw] max-w-2xl bg-slate-900/95 backdrop-blur-md text-white rounded-2xl shadow-2xl border border-slate-700/80 px-4 py-3 flex flex-wrap sm:flex-nowrap items-center justify-between gap-3">
  <div class="flex items-center gap-2.5 min-w-0">
    <span class="w-8 h-8 rounded-xl bg-amber-500/20 text-amber-300 flex items-center justify-center shrink-0">
      <span class="material-symbols-outlined text-lg">pending_actions</span>
    </span>
    <div class="min-w-0">
      <div class="font-extrabold text-xs truncate"><span id="barUnsavedCount">0</span> perubahan hak akses belum disimpan</div>
      <div class="text-[10px] text-slate-300 truncate">Klik Simpan untuk menerapkan ke UI dan keamanan endpoint.</div>
    </div>
  </div>
  <div class="flex items-center gap-2 shrink-0">
    <button type="button" onclick="discardRbacMatrixChanges()" class="px-3 py-1.5 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-200 text-xs font-bold transition cursor-pointer">Batal</button>
    <button type="button" onclick="saveRbacMatrixChanges()" class="px-4 py-1.5 rounded-xl bg-[#16b3ac] hover:bg-[#129993] text-white text-xs font-extrabold transition shadow-xs cursor-pointer">Simpan Matriks</button>
  </div>
</div>
  <!-- Modal 1: Tambah / Edit Peran Kustom -->
  <x-drawer-bottom
    id="rbacRoleModal"
    heading-tag="h3"
    title-id="rbacRoleModalTitle"
    title="Tambah Peran Kustom Baru"
    subtitle="Peran dapat langsung ditugaskan ke user dan diatur tombol/menunya."
    icon="shield_person"
    icon-bg="bg-purple-50 text-purple-600"
    max-width="max-w-lg"
    close-action="closeRbacRoleModal()"
    close-aria-label="Tutup"
    form-id="rbacRoleForm"
    form-onsubmit="submitRbacRoleForm(event)"
    body-class="text-xs space-y-4"
  >
        <input type="hidden" id="rbacRoleEditMode" value="create" />
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
          <div>
            <label for="rbacRoleCode" class="block font-bold text-slate-700 mb-1">Kode Peran <span class="text-rose-500">*</span></label>
            <input type="text" id="rbacRoleCode" required placeholder="CONTOH: AUDITOR_DAERAH" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl font-mono text-xs font-bold uppercase focus:bg-white focus:outline-none focus:border-[#16b3ac]" />
            <p class="text-[10px] text-slate-400 mt-1">Huruf kapital, angka, &amp; underscore (tanpa spasi).</p>
          </div>
          <div>
            <label for="rbacRoleColor" class="block font-bold text-slate-700 mb-1">Warna Badge</label>
            <select id="rbacRoleColor" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs font-semibold focus:bg-white focus:outline-none focus:border-[#16b3ac]">
              <option value="teal">Teal (POGI)</option>
              <option value="indigo">Indigo (Pusat)</option>
              <option value="emerald">Emerald (Operasional)</option>
              <option value="sky">Sky Blue (Cabang)</option>
              <option value="amber">Amber (Audit / Khusus)</option>
              <option value="rose">Rose (Eksekutif)</option>
              <option value="slate">Slate (Netral)</option>
            </select>
          </div>
        </div>

        <div>
          <label for="rbacRoleName" class="block font-bold text-slate-700 mb-1">Nama Tampilan Peran <span class="text-rose-500">*</span></label>
          <input type="text" id="rbacRoleName" required placeholder="Contoh: Auditor Internal Wilayah Timur" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs font-semibold focus:bg-white focus:outline-none focus:border-[#16b3ac]" />
        </div>

        <div id="rbacRoleCopyWrap">
          <label for="rbacRoleCopyFrom" class="block font-bold text-slate-700 mb-1">Salin Hak Akses Awal Dari</label>
          <select id="rbacRoleCopyFrom" onchange="syncRbacRoleScopeFromCopy()" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs font-semibold focus:bg-white focus:outline-none focus:border-[#16b3ac]">
            <option value="">Kosongkan (Hanya Beranda)</option>
          </select>
        </div>

        <div>
          <label for="rbacRoleScopeType" class="block font-bold text-slate-700 mb-1">Cakupan Data (Row-Level Scope) <span class="text-rose-500">*</span></label>
          <select id="rbacRoleScopeType" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs font-semibold focus:bg-white focus:outline-none focus:border-[#16b3ac]">
            <option value="SELF">Mandiri (SELF) — Hanya data dokter milik akun sendiri</option>
            <option value="BRANCH">Cabang (BRANCH) — Terisolasi pada Cabang POGI akun</option>
            <option value="PIC">PIC Binaan (PIC) — Hanya dokter yang ditugaskan ke akun</option>
            <option value="NATIONAL">Nasional (NATIONAL) — Seluruh cabang &amp; dokter</option>
          </select>
          <p class="text-[10px] text-slate-400 mt-1">Default peran kosong adalah <strong>SELF</strong> (fail-closed) atau otomatis mewarisi cakupan peran yang disalin.</p>
        </div>

        <div>
          <label for="rbacRoleDesc" class="block font-bold text-slate-700 mb-1">Deskripsi Wewenang</label>
          <textarea id="rbacRoleDesc" rows="2" placeholder="Ringkasan tanggung jawab peran ini..." class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs focus:bg-white focus:outline-none focus:border-[#16b3ac]"></textarea>
        </div>

    <x-slot:footer>
      <button type="button" onclick="closeRbacRoleModal()" class="px-3.5 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-xs cursor-pointer">Batal</button>
      <button type="submit" id="rbacRoleSubmitBtn" class="px-4 py-2 rounded-xl bg-[#16b3ac] hover:bg-[#129993] text-white font-extrabold text-xs shadow-xs cursor-pointer">Simpan Peran</button>
    </x-slot:footer>
  </x-drawer-bottom>

  <!-- Modal 2: Tambah / Edit Aturan UI / Tombol Kustom -->
  <x-drawer-bottom
    id="rbacPermissionModal"
    heading-tag="h3"
    title-id="rbacPermModalTitle"
    title="Tambah Aturan Visibilitas UI / Tombol"
    subtitle="Kontrol tombol/elemen lewat atribut data-rbac atau selector CSS apa pun."
    icon="tune"
    icon-bg="bg-teal-50 text-[#16b3ac]"
    max-width="max-w-xl"
    close-action="closeRbacPermissionModal()"
    close-aria-label="Tutup"
    form-id="rbacPermForm"
    form-onsubmit="submitRbacPermissionForm(event)"
    body-class="text-xs space-y-4"
  >
        <input type="hidden" id="rbacPermId" value="" />
        <input type="hidden" id="rbacPermIsSystem" value="0" />
        <div id="rbacPermFormError" class="hidden p-3 rounded-xl bg-rose-50 border border-rose-200 text-rose-700 text-xs font-semibold"></div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
          <div>
            <label for="rbacPermLabel" class="block font-bold text-slate-700 mb-1">Label Deskriptif <span class="text-rose-500">*</span></label>
            <input type="text" id="rbacPermLabel" required oninput="autoSuggestPermKey(this.value)" placeholder="Contoh: Tombol Unduh Sertifikat Massal" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs font-semibold focus:bg-white focus:outline-none focus:border-[#16b3ac]" />
          </div>
          <div>
            <label for="rbacPermKey" class="block font-bold text-slate-700 mb-1">Key Izin Unik <span class="text-rose-500">*</span></label>
            <input type="text" id="rbacPermKey" required placeholder="custom.unduh_sertifikat" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl font-mono text-xs font-bold focus:bg-white focus:outline-none focus:border-[#16b3ac]" />
          </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
          <div>
            <label for="rbacPermModule" class="block font-bold text-slate-700 mb-1">Modul Pengelompokan</label>
            <input type="text" id="rbacPermModule" value="Aturan UI Kustom" placeholder="Nama modul..." class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs font-semibold focus:bg-white focus:outline-none focus:border-[#16b3ac]" />
          </div>
          <div>
            <label for="rbacPermType" class="block font-bold text-slate-700 mb-1">Tipe Kontrol</label>
            <select id="rbacPermType" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs font-bold focus:bg-white focus:outline-none focus:border-[#16b3ac]">
              <option value="CUSTOM_UI">Aturan UI Kustom (CSS Selector)</option>
              <option value="BUTTON">Tombol &amp; Aksi UI</option>
              <option value="MENU">Menu Navigasi</option>
              <option value="PAGE">Halaman / Akses URL</option>
              <option value="FEATURE">Fitur / API</option>
            </select>
          </div>
        </div>

        <div>
          <label for="rbacPermSelectors" class="block font-bold text-slate-700 mb-1">Target Selector CSS / DOM (Pisahkan dengan koma atau baris baru)</label>
          <textarea id="rbacPermSelectors" rows="2" placeholder='[data-rbac="custom.unduh_sertifikat"], #btnDownloadAll, .widget-rahasia' class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl font-mono text-[11px] focus:bg-white focus:outline-none focus:border-[#16b3ac]"></textarea>
          <p class="text-[10px] text-slate-400 mt-1">Setiap elemen HTML yang cocok dengan selector di atas akan otomatis disembunyikan bila peran tidak diberi izin.</p>
        </div>

        <div>
          <label for="rbacPermRoute" class="block font-bold text-slate-700 mb-1">Catatan Endpoint / Rute (Opsional)</label>
          <input type="text" id="rbacPermRoute" placeholder="Contoh: UI Section Header / POST /custom-action" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl font-mono text-xs focus:bg-white focus:outline-none focus:border-[#16b3ac]" />
        </div>

        <div>
          <label for="rbacPermDesc" class="block font-bold text-slate-700 mb-1">Deskripsi</label>
          <textarea id="rbacPermDesc" rows="2" placeholder="Penjelasan fungsi tombol atau menu ini..." class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs focus:bg-white focus:outline-none focus:border-[#16b3ac]"></textarea>
        </div>

        <div id="rbacPermInitialRolesWrap">
          <span class="block font-bold text-slate-700 mb-1.5">Aktifkan Awal Pada Peran:</span>
          <div id="rbacPermInitialRolesCheckboxes" class="grid grid-cols-2 sm:grid-cols-3 gap-2"></div>
        </div>

    <x-slot:footer>
      <button type="button" onclick="closeRbacPermissionModal()" class="px-3.5 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-xs cursor-pointer">Batal</button>
      <button type="submit" id="rbacPermSubmitBtn" class="px-4 py-2 rounded-xl bg-[#16b3ac] hover:bg-[#129993] text-white font-extrabold text-xs shadow-xs cursor-pointer">Simpan Aturan</button>
    </x-slot:footer>
  </x-drawer-bottom>

  <!-- Modal 3: Salin Preset Peran -->
  <x-drawer-bottom
    id="rbacCopyPresetModal"
    heading-tag="h3"
    title-id="rbacCopyPresetTitle"
    icon="content_copy"
    max-width="max-w-md"
    close-action="closeRbacCopyPresetModal()"
    close-aria-label="Tutup"
    body-class="text-xs space-y-2"
  >
    <x-slot:headerTitle>Salin Hak Akses Ke <span id="copyTargetRoleLabel" class="text-[#16b3ac]"></span></x-slot:headerTitle>
    <label for="copySourceRoleSelect" class="block font-bold text-slate-700">Pilih Peran Sumber Wewenang:</label>
    <select id="copySourceRoleSelect" class="w-full px-3 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs font-bold focus:outline-none focus:border-[#16b3ac]"></select>
    <x-slot:footer>
      <button type="button" onclick="closeRbacCopyPresetModal()" class="px-3.5 py-2 rounded-xl bg-slate-100 text-slate-700 text-xs font-bold cursor-pointer">Batal</button>
      <button type="button" onclick="confirmCopyRolePreset()" class="px-4 py-2 rounded-xl bg-[#16b3ac] hover:bg-[#129993] text-white text-xs font-extrabold cursor-pointer">Salin &amp; Terapkan</button>
    </x-slot:footer>
  </x-drawer-bottom>

  <!-- Global Loading Overlay saat Mutasi Matriks RBAC berlangsung -->
  <div id="rbacLoadingOverlay" class="fixed inset-0 z-[10050] bg-slate-900/50 backdrop-blur-sm hidden flex items-center justify-center p-4" role="status" aria-live="polite" aria-busy="true">
    <div class="bg-white/95 border border-slate-200/90 rounded-3xl max-w-sm w-full p-6 shadow-2xl flex flex-col items-center text-center gap-3.5">
      <div class="relative w-14 h-14 flex items-center justify-center">
        <div class="absolute inset-0 rounded-full border-4 border-teal-100"></div>
        <div class="w-14 h-14 rounded-full border-4 border-[#16b3ac] border-t-transparent motion-safe:animate-spin"></div>
        <span class="material-symbols-outlined text-[#0f8b85] text-xl absolute">admin_panel_settings</span>
      </div>
      <div class="space-y-1">
        <h3 id="rbacLoadingTitle" class="font-black text-slate-900 text-sm">Memproses Matriks RBAC...</h3>
        <p id="rbacLoadingSubtitle" class="text-[11px] text-slate-500 leading-relaxed">Menyimpan perubahan dan menyinkronkan keamanan endpoint. Mohon tunggu sebentar...</p>
      </div>
      <div class="w-full h-1.5 bg-slate-100 rounded-full overflow-hidden">
        <div class="h-full w-2/3 bg-gradient-to-r from-[#16b3ac] to-emerald-400 rounded-full motion-safe:animate-pulse"></div>
      </div>
    </div>
  </div>
@endsection

@section('scripts')
<script>
  let RBAC_STATE = {
    roles: @json($rbacRoles),
    permissions: @json($rbacPermissions),
    matrix: @json($rbacMatrix),
    userCounts: @json($userCounts),
  };

  let RBAC_PENDING = {}; // { [roleCode]: { [permKey]: bool } }
  let RBAC_COPY_TARGET_ROLE = null;
  let RBAC_BUSY = false;

  function setRbacLoading(active, title = 'Memproses Matriks RBAC...', subtitle = 'Menyimpan perubahan dan menyinkronkan keamanan endpoint. Mohon tunggu sebentar...') {
    RBAC_BUSY = Boolean(active);
    const overlay = document.getElementById('rbacLoadingOverlay');
    const titleEl = document.getElementById('rbacLoadingTitle');
    const subEl = document.getElementById('rbacLoadingSubtitle');
    if (titleEl && title) titleEl.textContent = title;
    if (subEl && subtitle) subEl.textContent = subtitle;
    if (overlay) {
      overlay.classList.toggle('hidden', !RBAC_BUSY);
      overlay.setAttribute('aria-busy', RBAC_BUSY ? 'true' : 'false');
    }
    const barSaveBtn = document.querySelector('#rbacUnsavedBar button[onclick="saveRbacMatrixChanges()"]');
    const topSaveBtn = document.getElementById('topSaveRbacBtn');
    const roleBtn = document.getElementById('rbacRoleSubmitBtn');
    const permBtn = document.getElementById('rbacPermSubmitBtn');
    [barSaveBtn, roleBtn, permBtn].forEach(el => {
      if (el) el.disabled = RBAC_BUSY;
    });
    if (topSaveBtn && RBAC_BUSY) {
      topSaveBtn.disabled = true;
    }
  }

  const ROLE_COLOR_CLASSES = {
    purple: { badge: 'bg-purple-50 text-purple-700 border-purple-200', bar: 'bg-purple-600' },
    indigo: { badge: 'bg-indigo-50 text-indigo-700 border-indigo-200', bar: 'bg-indigo-600' },
    emerald: { badge: 'bg-emerald-50 text-emerald-700 border-emerald-200', bar: 'bg-emerald-600' },
    sky: { badge: 'bg-sky-50 text-sky-700 border-sky-200', bar: 'bg-sky-600' },
    teal: { badge: 'bg-teal-50 text-[#0f8b85] border-teal-200', bar: 'bg-[#16b3ac]' },
    amber: { badge: 'bg-amber-50 text-amber-800 border-amber-200', bar: 'bg-amber-500' },
    rose: { badge: 'bg-rose-50 text-rose-700 border-rose-200', bar: 'bg-rose-600' },
    slate: { badge: 'bg-slate-100 text-slate-700 border-slate-200', bar: 'bg-slate-600' },
  };

  const TYPE_BADGES = {
    MENU: 'bg-teal-50 text-[#0f8b85] border-teal-200',
    PAGE: 'bg-indigo-50 text-indigo-700 border-indigo-200',
    BUTTON: 'bg-sky-50 text-sky-700 border-sky-200',
    FEATURE: 'bg-amber-50 text-amber-800 border-amber-200',
    CUSTOM_UI: 'bg-purple-50 text-purple-700 border-purple-200',
  };

  function escapeRbacHtml(val) {
    return String(val ?? '')
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;')
      .replace(/'/g, '&#39;');
  }

  function getCsrfRbac() {
    return document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
  }

  function getEffectiveAllowed(roleCode, permKey) {
    if (RBAC_PENDING[roleCode] && typeof RBAC_PENDING[roleCode][permKey] === 'boolean') {
      return RBAC_PENDING[roleCode][permKey];
    }
    return Boolean(RBAC_STATE.matrix[roleCode] && RBAC_STATE.matrix[roleCode][permKey]);
  }

  function isCellDirty(roleCode, permKey) {
    if (!RBAC_PENDING[roleCode] || typeof RBAC_PENDING[roleCode][permKey] !== 'boolean') {
      return false;
    }
    const orig = Boolean(RBAC_STATE.matrix[roleCode] && RBAC_STATE.matrix[roleCode][permKey]);
    return RBAC_PENDING[roleCode][permKey] !== orig;
  }

  function countUnsavedChanges() {
    let total = 0;
    Object.keys(RBAC_PENDING).forEach(rc => {
      Object.keys(RBAC_PENDING[rc] || {}).forEach(pk => {
        if (isCellDirty(rc, pk)) total++;
      });
    });
    return total;
  }

  function syncUnsavedUi() {
    const count = countUnsavedChanges();
    const saveBtn = document.getElementById('topSaveRbacBtn');
    const topBadge = document.getElementById('topUnsavedBadge');
    const bar = document.getElementById('rbacUnsavedBar');
    const barCount = document.getElementById('barUnsavedCount');

    if (saveBtn) saveBtn.disabled = count === 0;
    if (topBadge) {
      topBadge.textContent = String(count);
      topBadge.classList.toggle('hidden', count === 0);
    }
    if (barCount) barCount.textContent = String(count);
    if (bar) bar.classList.toggle('hidden', count === 0);
  }

  function populateRbacFilterOptions() {
    const modSelect = document.getElementById('rbacModuleFilter');
    const roleSelect = document.getElementById('rbacFocusRoleFilter');
    const copySelect = document.getElementById('rbacRoleCopyFrom');

    if (modSelect) {
      const current = modSelect.value;
      const modules = [...new Set(RBAC_STATE.permissions.map(p => p.module))];
      modSelect.innerHTML = '<option value="">Semua Modul</option>' +
        modules.map(m => `<option value="${escapeRbacHtml(m)}">${escapeRbacHtml(m)}</option>`).join('');
      modSelect.value = modules.includes(current) ? current : '';
    }

    if (roleSelect) {
      const current = roleSelect.value;
      roleSelect.innerHTML = '<option value="">Tampilkan Semua Peran</option>' +
        RBAC_STATE.roles.map(r => `<option value="${escapeRbacHtml(r.code)}">${escapeRbacHtml(r.name)} (${escapeRbacHtml(r.code)})</option>`).join('');
      if (RBAC_STATE.roles.some(r => r.code === current)) roleSelect.value = current;
    }

    if (copySelect) {
      copySelect.innerHTML = '<option value="">Kosongkan (Hanya Beranda)</option>' +
        RBAC_STATE.roles.map(r => `<option value="${escapeRbacHtml(r.code)}">${escapeRbacHtml(r.name)} (${escapeRbacHtml(r.code)})</option>`).join('');
    }
  }

  function renderRbacRoleCards() {
    const grid = document.getElementById('rbacRoleCardsGrid');
    const badge = document.getElementById('rbacTotalBadge');
    if (badge) {
      badge.textContent = `${RBAC_STATE.roles.length} Peran • ${RBAC_STATE.permissions.length} Aturan`;
    }
    if (!grid) return;

    const totalPerms = RBAC_STATE.permissions.length || 1;

    grid.innerHTML = RBAC_STATE.roles.map(role => {
      const palette = ROLE_COLOR_CLASSES[role.color] || ROLE_COLOR_CLASSES.teal;
      let enabledCount = 0;
      RBAC_STATE.permissions.forEach(p => {
        if (role.is_locked_full || getEffectiveAllowed(role.code, p.key)) enabledCount++;
      });
      const pct = Math.round((enabledCount / totalPerms) * 100);
      const usersOnRole = Number((RBAC_STATE.userCounts && RBAC_STATE.userCounts[role.code]) || 0);
      const scopeType = String(role.scope_type || 'SELF').toUpperCase();
      const scopeLabelMap = {
        NATIONAL: { text: 'Nasional', cls: 'bg-purple-50 text-purple-700 border-purple-200' },
        BRANCH: { text: 'Cabang', cls: 'bg-sky-50 text-sky-700 border-sky-200' },
        PIC: { text: 'PIC Binaan', cls: 'bg-emerald-50 text-emerald-700 border-emerald-200' },
        SELF: { text: 'Mandiri', cls: 'bg-amber-50 text-amber-700 border-amber-200' },
      };
      const scopeBadge = scopeLabelMap[scopeType] || scopeLabelMap.SELF;

      const lockTag = role.is_locked_full
        ? `<span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-purple-100 text-purple-800 text-[11px] font-black"><span class="material-symbols-outlined text-[11px]">lock</span>PENUH</span>`
        : (role.is_system
            ? `<span class="px-2 py-0.5 rounded-full bg-slate-100 text-slate-600 text-[11px] font-bold">SISTEM</span>`
            : `<span class="px-2 py-0.5 rounded-full bg-teal-50 text-[#0f8b85] border border-teal-200 text-[11px] font-bold">KUSTOM</span>`);

      const presetActions = role.is_locked_full
        ? `<div class="text-[10px] text-purple-700 font-semibold flex items-center gap-1 pt-1"><span class="material-symbols-outlined text-[13px]">verified_user</span>Akses Penuh Permanen (Fail-Safe)</div>`
        : `
          <div class="flex flex-wrap items-center gap-1 pt-1">
            <button type="button" onclick="applyRolePresetAction('${escapeRbacHtml(role.code)}', 'VIEW_ONLY')" class="px-2 py-1 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 text-[10px] font-bold transition cursor-pointer" title="Jadikan peran ini hanya-lihat">View-Only</button>
            <button type="button" onclick="applyRolePresetAction('${escapeRbacHtml(role.code)}', 'OPERATIONAL')" class="px-2 py-1 rounded-lg bg-emerald-50 hover:bg-emerald-100 text-emerald-800 text-[10px] font-bold transition cursor-pointer" title="Aktifkan tombol operasional">Operasional</button>
            <button type="button" data-role-code="${escapeRbacHtml(role.code)}" data-role-name="${escapeRbacHtml(role.name)}" onclick="openRbacCopyPresetModal(this.dataset.roleCode, this.dataset.roleName)" class="px-2 py-1 rounded-lg bg-sky-50 hover:bg-sky-100 text-sky-700 text-[10px] font-bold transition cursor-pointer whitespace-nowrap shrink-0" title="Salin hak akses dari peran lain">Salin</button>
            ${!role.is_locked_full
              ? `<button type="button" aria-label="Edit peran ${escapeRbacHtml(role.name)}" data-role-code="${escapeRbacHtml(role.code)}" onclick="openEditRbacRoleModal(this.dataset.roleCode)" class="px-1.5 py-1 rounded-lg bg-amber-50 hover:bg-amber-100 text-amber-700 text-[10px] font-bold cursor-pointer" title="Edit peran &amp; cakupan"><span class="material-symbols-outlined text-[13px] align-middle" aria-hidden="true">edit</span></button>`
              : ''}
            ${!role.is_system
              ? `<button type="button" aria-label="Hapus peran ${escapeRbacHtml(role.name)}" data-role-code="${escapeRbacHtml(role.code)}" data-role-name="${escapeRbacHtml(role.name)}" onclick="deleteCustomRbacRole(this.dataset.roleCode, this.dataset.roleName)" class="px-1.5 py-1 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-600 text-[10px] font-bold cursor-pointer" title="Hapus peran kustom"><span class="material-symbols-outlined text-[13px] align-middle" aria-hidden="true">delete</span></button>`
              : ''}
          </div>`;

      return `
        <div class="p-3.5 rounded-2xl bg-white border border-slate-200/90 shadow-2xs flex flex-col justify-between gap-2.5">
          <div class="space-y-2">
            <div class="flex items-start justify-between gap-2">
              <div class="min-w-0 flex-1">
                <div class="font-extrabold text-slate-900 text-xs leading-snug break-words" title="${escapeRbacHtml(role.name)}">${escapeRbacHtml(role.name)}</div>
                <div class="flex flex-wrap items-center gap-1.5 mt-1">
                  <span class="text-[10px] font-mono font-bold text-slate-400 break-all">${escapeRbacHtml(role.code)} &bull; ${usersOnRole} User</span>
                  <span class="px-1.5 py-0.5 rounded-md border text-[9px] font-extrabold uppercase tracking-wider whitespace-nowrap ${scopeBadge.cls}">${scopeBadge.text}</span>
                </div>
              </div>
              ${lockTag}
            </div>
            <div class="space-y-1">
              <div class="flex justify-between text-[10px] font-bold">
                <span class="text-slate-500">Izin Aktif</span>
                <span class="text-slate-800 font-mono">${enabledCount}/${totalPerms} (${pct}%)</span>
              </div>
              <div class="h-1.5 w-full rounded-full bg-slate-100 overflow-hidden">
                <div class="h-full rounded-full ${palette.bar} transition-[transform,box-shadow,border-color,background-color,color] duration-300" style="width: ${pct}%"></div>
              </div>
            </div>
          </div>
          ${presetActions}
        </div>
      `;
    }).join('');
  }

  function renderToggleSwitch(role, perm) {
    const allowed = role.is_locked_full || getEffectiveAllowed(role.code, perm.key);
    const dirty = !role.is_locked_full && isCellDirty(role.code, perm.key);
    const disabled = Boolean(role.is_locked_full);

    return `
      <label class="relative inline-flex items-center ${disabled ? 'cursor-not-allowed opacity-70' : 'cursor-pointer'} ${dirty ? 'ring-2 ring-amber-400 ring-offset-1 rounded-full' : ''}" title="${disabled ? 'Super Admin terkunci akses penuh' : 'Klik untuk ubah akses ' + escapeRbacHtml(role.code)}">
        <input type="checkbox" class="sr-only peer"
          ${allowed ? 'checked' : ''}
          ${disabled ? 'disabled' : ''}
          onchange="toggleRbacPermission('${escapeRbacHtml(role.code)}', '${escapeRbacHtml(perm.key)}', this.checked)" />
        <div class="w-9 h-5 bg-slate-200 rounded-full peer peer-checked:bg-[#16b3ac] transition-colors after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:rounded-full after:h-4 after:w-4 after:transition-[transform,box-shadow,border-color,background-color,color] peer-checked:after:translate-x-4 shadow-inner"></div>
      </label>
    `;
  }

  function getFilteredRbacPermissions() {
    const q = (document.getElementById('rbacSearchInput')?.value || '').trim().toLowerCase();
    const mod = document.getElementById('rbacModuleFilter')?.value || '';
    const typ = document.getElementById('rbacTypeFilter')?.value || '';

    return RBAC_STATE.permissions.filter(p => {
      if (mod && p.module !== mod) return false;
      if (typ && p.type !== typ) return false;
      if (q) {
        const haystack = [
          p.key,
          p.label,
          p.module,
          p.description || '',
          p.route_pattern || '',
          (p.ui_selectors || []).join(' ')
        ].join(' ').toLowerCase();
        if (!haystack.includes(q)) return false;
      }
      return true;
    });
  }

  function renderRbacMatrix() {
    const focusRole = document.getElementById('rbacFocusRoleFilter')?.value || '';
    const visibleRoles = focusRole
      ? RBAC_STATE.roles.filter(r => r.code === focusRole)
      : RBAC_STATE.roles;
    const perms = getFilteredRbacPermissions();

    const filteredCountEl = document.getElementById('rbacFilteredCount');
    if (filteredCountEl) filteredCountEl.textContent = String(perms.length);

    const thead = document.getElementById('rbacMatrixThead');
    const tbody = document.getElementById('rbacMatrixTbody');
    const mobile = document.getElementById('rbacMobileContainer');

    if (thead) {
      thead.innerHTML = `
        <tr>
          <th class="py-3 px-3 font-extrabold uppercase text-[10px] tracking-wider min-w-[190px]" scope="col">Aturan Hak Akses / Elemen UI</th>
          ${visibleRoles.map(r => {
            const palette = ROLE_COLOR_CLASSES[r.color] || ROLE_COLOR_CLASSES.teal;
            return `
              <th class="py-3 px-1 text-center min-w-[80px]" scope="col">
                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[9px] font-extrabold border whitespace-nowrap ${palette.badge}">
                  ${r.is_locked_full ? '<span class="material-symbols-outlined text-[11px]">lock</span>' : ''}
                  <span>${escapeRbacHtml(r.code)}</span>
                </span>
              </th>
            `;
          }).join('')}
        </tr>
      `;
    }

    // Group permissions by module preserving order
    const grouped = {};
    perms.forEach(p => {
      if (!grouped[p.module]) grouped[p.module] = [];
      grouped[p.module].push(p);
    });

    const modules = Object.keys(grouped);

    if (tbody) {
      if (modules.length === 0) {
        tbody.innerHTML = `<tr><td colspan="${visibleRoles.length + 1}" class="py-12 text-center text-slate-400 font-semibold">Tidak ada aturan hak akses yang sesuai filter.</td></tr>`;
      } else {
        let rowsHtml = '';
        modules.forEach(modName => {
          const modPerms = grouped[modName];
          rowsHtml += `
            <tr class="bg-slate-50/95 border-y border-slate-200/80">
              <td class="py-2.5 px-4 font-black text-slate-800 text-xs">
                <div class="flex items-center gap-2">
                  <span class="w-2 h-2 rounded-full bg-[#16b3ac]"></span>
                  <span>${escapeRbacHtml(modName)}</span>
                  <span class="text-[10px] font-mono text-slate-500 font-bold">(${modPerms.length})</span>
                </div>
              </td>
              ${visibleRoles.map(r => {
                if (r.is_locked_full) {
                  return `<td class="py-2 px-3 text-center text-[10px] font-bold text-purple-600">Penuh</td>`;
                }
                const allOn = modPerms.every(p => getEffectiveAllowed(r.code, p.key));
                return `
                  <td class="py-2 px-1.5 text-center">
                    <button type="button" data-role-code="${escapeRbacHtml(r.code)}" data-mod-name="${escapeRbacHtml(modName)}" data-next-state="${allOn ? 'false' : 'true'}" onclick="toggleModuleForRole(this.dataset.roleCode, this.dataset.modName, this.dataset.nextState === 'true')"
                      class="px-2 py-0.5 rounded-lg border text-[10px] font-bold transition cursor-pointer whitespace-nowrap ${allOn ? 'bg-teal-50 border-teal-200 text-[#0f8b85] hover:bg-rose-50 hover:border-rose-200 hover:text-rose-700' : 'bg-white border-slate-200 text-slate-500 hover:bg-teal-50 hover:border-teal-200 hover:text-[#0f8b85]'}"
                      title="${allOn ? 'Matikan semua aturan di modul ini' : 'Aktifkan semua aturan di modul ini'}">
                      ${allOn ? 'Matikan' : 'Aktifkan'}
                    </button>
                  </td>
                `;
              }).join('')}
            </tr>
          `;

          modPerms.forEach(p => {
            const typeClass = TYPE_BADGES[p.type] || TYPE_BADGES.BUTTON;
            const selectorsText = (p.ui_selectors || []).join(', ');
            rowsHtml += `
              <tr class="hover:bg-slate-50/60 transition">
                <td class="py-3 px-4 align-top">
                  <div class="flex items-start justify-between gap-2">
                    <div class="min-w-0 space-y-1">
                      <div class="flex items-center gap-1.5 flex-wrap">
                        <span class="px-1.5 py-0.5 rounded border text-[11px] font-black tracking-wide ${typeClass}">${escapeRbacHtml(p.type)}</span>
                        <span class="font-bold text-slate-900 text-xs">${escapeRbacHtml(p.label)}</span>
                      </div>
                      <div class="text-[10px] font-mono text-slate-500 flex flex-wrap items-center gap-2">
                        <span>key: <strong class="text-slate-700">${escapeRbacHtml(p.key)}</strong></span>
                        ${p.route_pattern ? `<span class="text-slate-300">&bull;</span><span>${escapeRbacHtml(p.route_pattern)}</span>` : ''}
                      </div>
                      ${p.description ? `<p class="text-[11px] text-slate-500 leading-snug">${escapeRbacHtml(p.description)}</p>` : ''}
                      ${selectorsText ? `<div class="text-[10px] font-mono text-purple-700 bg-purple-50/70 border border-purple-100 rounded-md px-2 py-0.5 inline-block max-w-md truncate" title="${escapeRbacHtml(selectorsText)}">CSS: ${escapeRbacHtml(selectorsText)}</div>` : ''}
                    </div>
                    <div class="flex items-center gap-1 shrink-0">
                      <button type="button" aria-label="Ubah izin ${escapeRbacHtml(p.label)}" onclick="openEditRbacPermissionModal('${escapeRbacHtml(p.id)}')" class="p-1 rounded-lg text-slate-400 hover:text-[#16b3ac] hover:bg-teal-50 transition cursor-pointer" title="Ubah label / selector CSS">
                        <span class="material-symbols-outlined text-[16px]" aria-hidden="true">edit</span>
                      </button>
                      ${!p.is_system ? `<button type="button" aria-label="Hapus izin ${escapeRbacHtml(p.label)}" data-perm-id="${escapeRbacHtml(p.id)}" data-perm-label="${escapeRbacHtml(p.label)}" onclick="deleteCustomRbacPermission(this.dataset.permId, this.dataset.permLabel)" class="p-1 rounded-lg text-slate-400 hover:text-rose-600 hover:bg-rose-50 transition cursor-pointer" title="Hapus aturan kustom"><span class="material-symbols-outlined text-[16px]" aria-hidden="true">delete</span></button>` : ''}
                    </div>
                  </div>
                </td>
                ${visibleRoles.map(r => `<td class="py-3 px-3 text-center align-middle">${renderToggleSwitch(r, p)}</td>`).join('')}
              </tr>
            `;
          });
        });
        tbody.innerHTML = rowsHtml;
      }
    }

    if (mobile) {
      if (modules.length === 0) {
        mobile.innerHTML = `<div class="p-8 rounded-2xl bg-white border border-slate-200 text-center text-xs text-slate-400 font-semibold">Tidak ada aturan yang sesuai filter.</div>`;
      } else {
        mobile.innerHTML = modules.map(modName => {
          const modPerms = grouped[modName];
          return `
            <div class="rounded-2xl bg-white border border-slate-200/90 shadow-2xs overflow-hidden">
              <div class="px-4 py-3 bg-slate-50 border-b border-slate-200 font-black text-xs text-slate-800 flex items-center justify-between">
                <span>${escapeRbacHtml(modName)}</span>
                <span class="text-[10px] font-mono text-slate-400">${modPerms.length} aturan</span>
              </div>
              <div class="divide-y divide-slate-100">
                ${modPerms.map(p => {
                  const typeClass = TYPE_BADGES[p.type] || TYPE_BADGES.BUTTON;
                  return `
                    <div class="p-3.5 space-y-2.5">
                      <div class="flex items-start justify-between gap-2">
                        <div>
                          <div class="flex items-center gap-1.5 flex-wrap">
                            <span class="px-1.5 py-0.5 rounded border text-[11px] font-black ${typeClass}">${escapeRbacHtml(p.type)}</span>
                            <span class="font-bold text-slate-900 text-xs">${escapeRbacHtml(p.label)}</span>
                          </div>
                          <div class="text-[10px] font-mono text-slate-400 mt-0.5">${escapeRbacHtml(p.key)}</div>
                        </div>
                        <div class="flex items-center gap-1 shrink-0">
                          <button type="button" onclick="openEditRbacPermissionModal('${escapeRbacHtml(p.id)}')" class="p-1 text-slate-500 hover:text-[#16b3ac]" aria-label="Ubah"><span class="material-symbols-outlined text-base" aria-hidden="true">edit</span></button>
                          ${!p.is_system ? `<button type="button" aria-label="Hapus izin ${escapeRbacHtml(p.label)}" data-perm-id="${escapeRbacHtml(p.id)}" data-perm-label="${escapeRbacHtml(p.label)}" onclick="deleteCustomRbacPermission(this.dataset.permId, this.dataset.permLabel)" class="p-1 text-slate-500 hover:text-rose-600" title="Hapus aturan kustom"><span class="material-symbols-outlined text-base" aria-hidden="true">delete</span></button>` : ''}
                        </div>
                      </div>
                      <div class="grid grid-cols-2 gap-2 pt-1">
                        ${visibleRoles.map(r => `
                          <div class="flex items-center justify-between p-2 rounded-xl bg-slate-50 border border-slate-100">
                            <span class="text-[10px] font-extrabold text-slate-700 truncate pr-2">${escapeRbacHtml(r.code)}</span>
                            ${renderToggleSwitch(r, p)}
                          </div>
                        `).join('')}
                      </div>
                    </div>
                  `;
                }).join('')}
              </div>
            </div>
          `;
        }).join('');
      }
    }

    renderRbacRoleCards();
    syncUnsavedUi();
  }

  function toggleRbacPermission(roleCode, permKey, checked) {
    if (!RBAC_PENDING[roleCode]) RBAC_PENDING[roleCode] = {};
    const orig = Boolean(RBAC_STATE.matrix[roleCode] && RBAC_STATE.matrix[roleCode][permKey]);
    if (Boolean(checked) === orig) {
      delete RBAC_PENDING[roleCode][permKey];
    } else {
      RBAC_PENDING[roleCode][permKey] = Boolean(checked);
    }
    renderRbacRoleCards();
    syncUnsavedUi();
    // Re-sync dirty ring border on the toggled row lazily on next filter or keep snappy
  }

  function toggleModuleForRole(roleCode, moduleName, targetState) {
    const perms = getFilteredRbacPermissions().filter(p => p.module === moduleName);
    if (!RBAC_PENDING[roleCode]) RBAC_PENDING[roleCode] = {};

    perms.forEach(p => {
      const orig = Boolean(RBAC_STATE.matrix[roleCode] && RBAC_STATE.matrix[roleCode][p.key]);
      if (Boolean(targetState) === orig) {
        delete RBAC_PENDING[roleCode][p.key];
      } else {
        RBAC_PENDING[roleCode][p.key] = Boolean(targetState);
      }
    });
    renderRbacMatrix();
  }

  function discardRbacMatrixChanges() {
    RBAC_PENDING = {};
    renderRbacMatrix();
    if (typeof showToast === 'function') showToast('Perubahan belum disimpan dibatalkan.', 'info');
  }

  async function saveRbacMatrixChanges() {
    if (RBAC_BUSY) return;
    const payloadChanges = {};
    Object.keys(RBAC_PENDING).forEach(rc => {
      Object.keys(RBAC_PENDING[rc] || {}).forEach(pk => {
        if (isCellDirty(rc, pk)) {
          if (!payloadChanges[rc]) payloadChanges[rc] = {};
          payloadChanges[rc][pk] = RBAC_PENDING[rc][pk];
        }
      });
    });

    if (Object.keys(payloadChanges).length === 0) return;

    setRbacLoading(true, 'Menyimpan Perubahan Matriks...', 'Memperbarui aturan hak akses di database dan cache sistem.');

    try {
      const res = await fetch('/rbac/matrix', {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'Accept': 'application/json',
          'X-CSRF-TOKEN': getCsrfRbac(),
        },
        body: JSON.stringify({ changes: payloadChanges }),
      });
      const data = await res.json();
      if (res.ok && data.success) {
        RBAC_STATE.roles = data.data.roles;
        RBAC_STATE.permissions = data.data.permissions;
        RBAC_STATE.matrix = data.data.matrix;
        RBAC_PENDING = {};
        populateRbacFilterOptions();
        renderRbacMatrix();
        if (typeof showToast === 'function') showToast(data.message || 'Matriks RBAC tersimpan!', 'success');
      } else {
        if (typeof showToast === 'function') showToast(data.message || 'Gagal menyimpan Matriks RBAC.', 'error');
      }
    } catch (e) {
      if (typeof showToast === 'function') showToast('Terjadi kesalahan jaringan saat menyimpan.', 'error');
    } finally {
      setRbacLoading(false);
      syncUnsavedUi();
    }
  }

  async function applyRolePresetAction(roleCode, preset, sourceRole = null) {
    if (RBAC_BUSY) return;
    const labelMap = {
      VIEW_ONLY: 'Mode Hanya-Lihat (View-Only)',
      OPERATIONAL: 'Mode Operasional',
      COPY_FROM: 'Salin dari ' + (sourceRole || ''),
      RESET_DEFAULT: 'Default Sistem'
    };
    if (preset !== 'COPY_FROM') {
      const ok = await window.pogiConfirm({
        title: 'Terapkan Preset Hak Akses?',
        message: `Seluruh aturan peran ${roleCode} akan diubah ke preset "${labelMap[preset] || preset}".`,
        confirmText: 'Terapkan Preset',
        cancelText: 'Batal',
        danger: false,
      });
      if (!ok) return;
    }

    setRbacLoading(
      true,
      `Menerapkan ${labelMap[preset] || preset}...`,
      `Memperbarui izin peran ${roleCode} dan menyegarkan matriks akses.`
    );

    try {
      const res = await fetch('/rbac/preset', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': getCsrfRbac() },
        body: JSON.stringify({ role_code: roleCode, preset, source_role: sourceRole }),
      });
      const data = await res.json();
      if (res.ok && data.success) {
        RBAC_STATE.roles = data.data.roles;
        RBAC_STATE.permissions = data.data.permissions;
        RBAC_STATE.matrix = data.data.matrix;
        delete RBAC_PENDING[roleCode];
        renderRbacMatrix();
        syncUnsavedUi();
        if (typeof showToast === 'function') showToast(data.message || 'Preset berhasil diterapkan.', 'success');
      } else {
        if (typeof showToast === 'function') showToast(data.message || 'Gagal menerapkan preset.', 'error');
      }
    } catch (e) {
      if (typeof showToast === 'function') showToast('Terjadi kesalahan jaringan.', 'error');
    } finally {
      setRbacLoading(false);
      syncUnsavedUi();
    }
  }

  function openRbacCopyPresetModal(targetCode, targetName) {
    RBAC_COPY_TARGET_ROLE = targetCode;
    document.getElementById('copyTargetRoleLabel').textContent = `${targetName} (${targetCode})`;
    const sel = document.getElementById('copySourceRoleSelect');
    sel.innerHTML = RBAC_STATE.roles
      .filter(r => r.code !== targetCode)
      .map(r => `<option value="${escapeRbacHtml(r.code)}">${escapeRbacHtml(r.name)} (${escapeRbacHtml(r.code)})</option>`)
      .join('');
    document.getElementById('rbacCopyPresetModal').classList.remove('hidden');
  }

  function closeRbacCopyPresetModal() {
    document.getElementById('rbacCopyPresetModal').classList.add('hidden');
  }

  function confirmCopyRolePreset() {
    const src = document.getElementById('copySourceRoleSelect').value;
    closeRbacCopyPresetModal();
    if (RBAC_COPY_TARGET_ROLE && src) {
      applyRolePresetAction(RBAC_COPY_TARGET_ROLE, 'COPY_FROM', src);
    }
  }

  async function confirmResetAllRbac() {
    if (RBAC_BUSY) return;
    const ok = await window.pogiConfirm({
      title: 'Reset Seluruh Matriks RBAC?',
      message: 'Seluruh Matriks RBAC untuk semua peran sistem akan dikembalikan ke standar resmi POGI. Perubahan manual sebelumnya akan ditimpa.',
      confirmText: 'Reset Matriks RBAC',
      cancelText: 'Batal',
      danger: true,
    });
    if (!ok) {
      return;
    }
    setRbacLoading(true, 'Mereset Matriks RBAC...', 'Mengembalikan hak akses seluruh peran sistem ke standar resmi POGI.');
    try {
      const res = await fetch('/rbac/reset', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': getCsrfRbac() },
        body: JSON.stringify({}),
      });
      const data = await res.json();
      if (res.ok && data.success) {
        RBAC_STATE.roles = data.data.roles;
        RBAC_STATE.permissions = data.data.permissions;
        RBAC_STATE.matrix = data.data.matrix;
        RBAC_PENDING = {};
        renderRbacMatrix();
        syncUnsavedUi();
        if (typeof showToast === 'function') showToast(data.message || 'RBAC di-reset ke default.', 'success');
      } else {
        if (typeof showToast === 'function') showToast(data.message || 'Gagal mereset RBAC.', 'error');
      }
    } catch (e) {
      if (typeof showToast === 'function') showToast('Terjadi kesalahan jaringan.', 'error');
    } finally {
      setRbacLoading(false);
      syncUnsavedUi();
    }
  }

  function syncRbacRoleScopeFromCopy() {
    const copyCode = document.getElementById('rbacRoleCopyFrom')?.value || '';
    const scopeSel = document.getElementById('rbacRoleScopeType');
    if (!scopeSel) return;
    if (!copyCode) {
      scopeSel.value = 'SELF';
      return;
    }
    const src = RBAC_STATE.roles.find(x => x.code === copyCode);
    if (src && src.scope_type) {
      scopeSel.value = String(src.scope_type).toUpperCase();
    }
  }

  // Modal: Custom Role Create / Edit
  function openRbacRoleModal() {
    document.getElementById('rbacRoleEditMode').value = 'create';
    document.getElementById('rbacRoleModalTitle').textContent = 'Tambah Peran Kustom Baru';
    const codeInput = document.getElementById('rbacRoleCode');
    codeInput.value = '';
    codeInput.readOnly = false;
    document.getElementById('rbacRoleName').value = '';
    document.getElementById('rbacRoleColor').value = 'teal';
    document.getElementById('rbacRoleCopyFrom').value = '';
    document.getElementById('rbacRoleScopeType').value = 'SELF';
    document.getElementById('rbacRoleScopeType').disabled = false;
    document.getElementById('rbacRoleDesc').value = '';
    document.getElementById('rbacRoleCopyWrap').classList.remove('hidden');
    document.getElementById('rbacRoleModal').classList.remove('hidden');
  }

  function openEditRbacRoleModal(roleCode) {
    const r = RBAC_STATE.roles.find(x => x.code === roleCode);
    if (!r) return;
    document.getElementById('rbacRoleEditMode').value = 'edit';
    document.getElementById('rbacRoleModalTitle').textContent = 'Edit Peran: ' + r.code;
    const codeInput = document.getElementById('rbacRoleCode');
    codeInput.value = r.code;
    codeInput.readOnly = true;
    document.getElementById('rbacRoleName').value = r.name || '';
    document.getElementById('rbacRoleColor').value = r.color || 'teal';
    document.getElementById('rbacRoleScopeType').value = String(r.scope_type || 'SELF').toUpperCase();
    document.getElementById('rbacRoleScopeType').disabled = Boolean(r.is_locked_full);
    document.getElementById('rbacRoleDesc').value = r.description || '';
    document.getElementById('rbacRoleCopyWrap').classList.add('hidden');
    document.getElementById('rbacRoleModal').classList.remove('hidden');
  }

  function closeRbacRoleModal() {
    document.getElementById('rbacRoleModal').classList.add('hidden');
  }

  async function submitRbacRoleForm(e) {
    e.preventDefault();
    if (RBAC_BUSY) return;
    const mode = document.getElementById('rbacRoleEditMode').value;
    const code = document.getElementById('rbacRoleCode').value.trim().toUpperCase();
    const payload = {
      code,
      name: document.getElementById('rbacRoleName').value.trim(),
      color: document.getElementById('rbacRoleColor').value,
      scope_type: document.getElementById('rbacRoleScopeType').value,
      description: document.getElementById('rbacRoleDesc').value.trim(),
      copy_from_role: document.getElementById('rbacRoleCopyFrom').value || null,
    };
    const url = mode === 'edit' ? `/rbac/roles/${encodeURIComponent(code)}/update` : '/rbac/roles';

    setRbacLoading(true, mode === 'edit' ? 'Memperbarui Peran...' : 'Menambahkan Peran Kustom...', 'Menyimpan konfigurasi peran dan daftar wewenangnya.');
    try {
      const res = await fetch(url, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': getCsrfRbac() },
        body: JSON.stringify(payload),
      });
      const data = await res.json();
      if (res.ok && data.success) {
        RBAC_STATE.roles = data.data.roles;
        RBAC_STATE.permissions = data.data.permissions;
        RBAC_STATE.matrix = data.data.matrix;
        populateRbacFilterOptions();
        renderRbacMatrix();
        closeRbacRoleModal();
        if (typeof showToast === 'function') showToast(data.message, 'success');
      } else {
        if (typeof showToast === 'function') showToast(data.message || 'Gagal menyimpan peran.', 'error');
      }
    } catch (err) {
      if (typeof showToast === 'function') showToast('Terjadi kesalahan jaringan.', 'error');
    } finally {
      setRbacLoading(false);
    }
  }

  async function deleteCustomRbacRole(code, name) {
    if (RBAC_BUSY) return;
    const ok = await window.pogiConfirm({
      title: `Hapus Peran "${name}"?`,
      message: `Peran kustom "${name}" (${code}) akan dihapus permanen. Pastikan tidak ada pengguna aktif pada peran ini.`,
      confirmText: 'Hapus Peran',
      cancelText: 'Batal',
      danger: true,
    });
    if (!ok) return;
    setRbacLoading(true, 'Menghapus Peran Kustom...', `Menghapus peran ${code} dari matriks hak akses.`);
    try {
      const res = await fetch(`/rbac/roles/${encodeURIComponent(code)}`, {
        method: 'DELETE',
        headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': getCsrfRbac() },
      });
      const data = await res.json();
      if (res.ok && data.success) {
        RBAC_STATE.roles = data.data.roles;
        RBAC_STATE.permissions = data.data.permissions;
        RBAC_STATE.matrix = data.data.matrix;
        delete RBAC_PENDING[code];
        populateRbacFilterOptions();
        renderRbacMatrix();
        syncUnsavedUi();
        if (typeof showToast === 'function') showToast(data.message, 'success');
      } else {
        if (typeof showToast === 'function') showToast(data.message || 'Gagal menghapus peran.', 'error');
      }
    } catch (err) {
      if (typeof showToast === 'function') showToast('Terjadi kesalahan jaringan.', 'error');
    } finally {
      setRbacLoading(false);
      syncUnsavedUi();
    }
  }

  // Modal: Custom UI / Permission Create & Edit
  let PERM_KEY_TOUCHED = false;
  function autoSuggestPermKey(label) {
    const id = document.getElementById('rbacPermId').value;
    if (id || PERM_KEY_TOUCHED) return;
    const slug = String(label || '').toLowerCase().replace(/[^a-z0-9]+/g, '_').replace(/^_+|_+$/g, '');
    document.getElementById('rbacPermKey').value = slug ? ('custom.' + slug.slice(0, 60)) : '';
  }

  function openRbacPermissionModal() {
    PERM_KEY_TOUCHED = false;
    document.getElementById('rbacPermFormError')?.classList.add('hidden');
    document.getElementById('rbacPermId').value = '';
    document.getElementById('rbacPermIsSystem').value = '0';
    document.getElementById('rbacPermModalTitle').textContent = 'Tambah Aturan Visibilitas UI / Tombol';
    const keyInput = document.getElementById('rbacPermKey');
    keyInput.value = '';
    keyInput.readOnly = false;
    keyInput.classList.remove('bg-slate-100', 'text-slate-500', 'cursor-not-allowed');
    document.getElementById('rbacPermLabel').value = '';
    document.getElementById('rbacPermModule').value = 'Aturan UI Kustom';
    const typSel = document.getElementById('rbacPermType');
    typSel.value = 'CUSTOM_UI';
    typSel.disabled = false;
    if (window.jQuery && window.jQuery.fn?.select2 && window.jQuery(typSel).hasClass('select2-hidden-accessible')) {
      window.jQuery(typSel).trigger('change.select2');
    }
    document.getElementById('rbacPermSelectors').value = '';
    document.getElementById('rbacPermRoute').value = '';
    document.getElementById('rbacPermDesc').value = '';
    document.getElementById('rbacPermInitialRolesWrap').classList.remove('hidden');

    const box = document.getElementById('rbacPermInitialRolesCheckboxes');
    box.innerHTML = RBAC_STATE.roles.map(r => `
      <label class="flex items-center gap-2 p-2 rounded-xl bg-slate-50 border border-slate-200 cursor-pointer">
        <input type="checkbox" class="rbac-init-role rounded text-[#16b3ac]" value="${escapeRbacHtml(r.code)}" ${r.is_locked_full ? 'checked disabled' : ''} />
        <span class="font-bold text-[11px] text-slate-700 truncate">${escapeRbacHtml(r.code)}</span>
      </label>
    `).join('');

    document.getElementById('rbacPermissionModal').classList.remove('hidden');
  }

  function openEditRbacPermissionModal(id) {
    const p = RBAC_STATE.permissions.find(x => x.id === id);
    if (!p) return;
    PERM_KEY_TOUCHED = true;
    document.getElementById('rbacPermFormError')?.classList.add('hidden');
    document.getElementById('rbacPermId').value = p.id;
    document.getElementById('rbacPermIsSystem').value = p.is_system ? '1' : '0';
    document.getElementById('rbacPermModalTitle').textContent = 'Edit Aturan: ' + p.key;
    const keyInput = document.getElementById('rbacPermKey');
    keyInput.value = p.key;
    keyInput.readOnly = true;
    keyInput.classList.add('bg-slate-100', 'text-slate-500', 'cursor-not-allowed');
    document.getElementById('rbacPermLabel').value = p.label || '';
    document.getElementById('rbacPermModule').value = p.module || '';
    const typSel = document.getElementById('rbacPermType');
    typSel.value = p.type || 'BUTTON';
    typSel.disabled = false;
    if (window.jQuery && window.jQuery.fn?.select2 && window.jQuery(typSel).hasClass('select2-hidden-accessible')) {
      window.jQuery(typSel).trigger('change.select2');
    }
    document.getElementById('rbacPermSelectors').value = (p.ui_selectors || []).join(', ');
    document.getElementById('rbacPermRoute').value = p.route_pattern || '';
    document.getElementById('rbacPermDesc').value = p.description || '';
    document.getElementById('rbacPermInitialRolesWrap').classList.add('hidden');
    document.getElementById('rbacPermissionModal').classList.remove('hidden');
  }

  function closeRbacPermissionModal() {
    document.getElementById('rbacPermissionModal').classList.add('hidden');
  }

  async function submitRbacPermissionForm(e) {
    e.preventDefault();
    if (RBAC_BUSY) return;
    const id = document.getElementById('rbacPermId').value;
    const initialRoles = Array.from(document.querySelectorAll('.rbac-init-role:checked')).map(el => el.value);
    const payload = {
      key: document.getElementById('rbacPermKey').value.trim().toLowerCase(),
      label: document.getElementById('rbacPermLabel').value.trim(),
      module: document.getElementById('rbacPermModule').value.trim() || 'Aturan UI Kustom',
      type: document.getElementById('rbacPermType').value,
      ui_selectors: document.getElementById('rbacPermSelectors').value.trim(),
      route_pattern: document.getElementById('rbacPermRoute').value.trim(),
      description: document.getElementById('rbacPermDesc').value.trim(),
      initial_roles: initialRoles,
    };

    const errBox = document.getElementById('rbacPermFormError');
    if (errBox) {
      errBox.classList.add('hidden');
      errBox.textContent = '';
    }
    const url = id ? `/rbac/permissions/${encodeURIComponent(id)}/update` : '/rbac/permissions';
    setRbacLoading(true, id ? 'Memperbarui Aturan UI...' : 'Menambahkan Aturan UI...', 'Menyimpan definisi izin dan selector UI ke katalog RBAC.');
    try {
      const res = await fetch(url, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': getCsrfRbac() },
        body: JSON.stringify(payload),
      });
      let data = {};
      try {
        data = await res.json();
      } catch (parseErr) {
        data = {};
      }
      if (res.ok && data.success) {
        RBAC_STATE.roles = data.data.roles;
        RBAC_STATE.permissions = data.data.permissions;
        RBAC_STATE.matrix = data.data.matrix;
        populateRbacFilterOptions();
        renderRbacMatrix();
        closeRbacPermissionModal();
        if (typeof showToast === 'function') showToast(data.message, 'success');
      } else {
        const errMsg = res.status === 419
          ? 'Sesi keamanan kedaluwarsa (419). Silakan muat ulang halaman lalu coba lagi.'
          : (data.message || `Gagal menyimpan aturan (HTTP ${res.status}).`);
        if (errBox) {
          errBox.textContent = errMsg;
          errBox.classList.remove('hidden');
        }
        if (typeof showToast === 'function') showToast(errMsg, 'error');
      }
    } catch (err) {
      const netMsg = 'Terjadi kesalahan jaringan atau batas waktu server habis. Silakan coba lagi.';
      if (errBox) {
        errBox.textContent = netMsg;
        errBox.classList.remove('hidden');
      }
      if (typeof showToast === 'function') showToast(netMsg, 'error');
    } finally {
      setRbacLoading(false);
    }
  }

  async function deleteCustomRbacPermission(id, label) {
    if (RBAC_BUSY) return;
    const ok = await window.pogiConfirm({
      title: 'Hapus Aturan RBAC Kustom?',
      message: `Aturan kustom "${label}" akan dihapus permanen dari katalog RBAC.`,
      confirmText: 'Hapus Aturan',
      cancelText: 'Batal',
      danger: true,
    });
    if (!ok) return;
    setRbacLoading(true, 'Menghapus Aturan Kustom...', 'Menghapus aturan akses dari katalog dan matriks RBAC.');
    try {
      const res = await fetch(`/rbac/permissions/${encodeURIComponent(id)}`, {
        method: 'DELETE',
        headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': getCsrfRbac() },
      });
      const data = await res.json();
      if (res.ok && data.success) {
        RBAC_STATE.roles = data.data.roles;
        RBAC_STATE.permissions = data.data.permissions;
        RBAC_STATE.matrix = data.data.matrix;
        populateRbacFilterOptions();
        renderRbacMatrix();
        if (typeof showToast === 'function') showToast(data.message, 'success');
      } else {
        if (typeof showToast === 'function') showToast(data.message || 'Gagal menghapus aturan.', 'error');
      }
    } catch (err) {
      if (typeof showToast === 'function') showToast('Terjadi kesalahan jaringan.', 'error');
    } finally {
      setRbacLoading(false);
    }
  }

  document.addEventListener('DOMContentLoaded', () => {
    const keyInput = document.getElementById('rbacPermKey');
    if (keyInput) keyInput.addEventListener('input', () => { PERM_KEY_TOUCHED = true; });
    populateRbacFilterOptions();
    renderRbacMatrix();
  });
</script>
@endsection
