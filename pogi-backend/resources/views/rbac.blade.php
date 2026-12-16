@extends('layouts.app')

@section('title', 'Manajemen RBAC & Visibilitas UI - POGI SKP Tracker')

@section('content')
<div class="space-y-3.5 sm:space-y-5 pb-20">
  <!-- Executive Header (Hidden on mobile to prioritize search, role chips & matrix) -->
  <div class="hidden sm:flex flex-col xl:flex-row xl:items-center justify-between gap-4 pb-1">
    <div class="space-y-1.5 min-w-0">
      <h1 class="text-xl sm:text-2xl font-black text-slate-900 tracking-tight">
        Manajemen Matriks RBAC
      </h1>
      <p class="text-xs text-slate-500 max-w-3xl leading-relaxed">
        Atur tampil/sembunyinya menu sidebar, halaman, tombol aksi, maupun elemen UI kustom untuk setiap peran secara fleksibel dan real-time. Setiap perubahan otomatis menyinkronkan antarmuka (UI) dan keamanan endpoint backend.
      </p>
    </div>
  </div>

  <!-- Mobile Role Chips Strip (< md) -->
  <div id="rbacMobileRoleChips" class="md:hidden flex flex-wrap items-center gap-1.5">
    <!-- Rendered via JS from LIVE_RBAC_DATA -->
  </div>

  <!-- Desktop Role Summary & Quick Preset Cards (md+) -->
  <div id="rbacRoleCardsGrid" class="hidden md:grid md:grid-cols-2 lg:grid-cols-3 2xl:grid-cols-5 gap-3">
    <!-- Rendered via JS from LIVE_RBAC_DATA -->
  </div>

  <!-- Filter & Search Controls -->
  <div class="p-2.5 sm:p-4 rounded-2xl bg-white border border-slate-200/90 shadow-2xs space-y-3">
    <div class="grid grid-cols-1 md:grid-cols-12 gap-2.5 sm:gap-3 items-center">
      <div class="md:col-span-5 flex items-center gap-2">
        <div class="relative flex-1 min-w-0">
          <span class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 text-lg">search</span>
          <input type="text" id="rbacSearchInput" oninput="renderRbacMatrix(true)" placeholder="Cari label izin, key, atau route..." class="w-full pl-9 pr-3 py-2 bg-slate-50 hover:bg-slate-100/80 focus:bg-white border border-slate-200 rounded-xl text-xs font-semibold text-slate-800 focus:outline-none focus:border-[#16b3ac]" />
        </div>
        <button type="button" onclick="openRbacMobileFilterDrawer()" aria-label="Filter matriks RBAC" class="md:hidden h-9 px-3 rounded-xl bg-slate-50 hover:bg-slate-100 border border-slate-200 text-slate-700 font-bold text-xs inline-flex items-center gap-1.5 shrink-0 cursor-pointer">
          <span class="material-symbols-outlined text-base text-[#16b3ac]" aria-hidden="true">tune</span>
          <span>Filter</span>
          <span id="rbacMobileFilterBadge" class="hidden min-w-[18px] h-[18px] px-1 rounded-full bg-[#16b3ac] text-white text-[10px] font-black items-center justify-center">0</span>
        </button>
        <button type="button" onclick="openRbacMobileActionsDrawer()" aria-label="Opsi lainnya" class="md:hidden w-9 h-9 rounded-xl bg-slate-50 hover:bg-slate-100 border border-slate-200 text-slate-700 inline-flex items-center justify-center shrink-0 cursor-pointer">
          <span class="material-symbols-outlined text-lg" aria-hidden="true">more_vert</span>
        </button>
      </div>

      <div class="hidden md:block md:col-span-3">
        <select id="rbacModuleFilter" onchange="renderRbacMatrix(true)" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs font-bold text-slate-700 focus:outline-none focus:border-[#16b3ac]">
          <option value="">Semua Modul</option>
        </select>
      </div>

      <div class="hidden md:block md:col-span-2">
        <select id="rbacTypeFilter" onchange="renderRbacMatrix(true)" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs font-bold text-slate-700 focus:outline-none focus:border-[#16b3ac]">
          <option value="">Semua Tipe</option>
          <option value="MENU">Menu Sidebar</option>
          <option value="PAGE">Akses Halaman</option>
          <option value="BUTTON">Tombol &amp; Aksi UI</option>
          <option value="FEATURE">Fitur &amp; API</option>
          <option value="CUSTOM_UI">Aturan UI Kustom</option>
        </select>
      </div>

      <div class="hidden md:block md:col-span-2">
        <select id="rbacFocusRoleFilter" onchange="renderRbacMatrix(true)" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs font-bold text-slate-700 focus:outline-none focus:border-[#16b3ac]">
          <option value="">Tampilkan Semua Peran</option>
        </select>
      </div>
    </div>

    <div class="hidden md:flex flex-wrap items-center justify-between gap-2 pt-2 border-t border-slate-100 text-[11px] text-slate-500">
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
    <!-- Bottom-of-Card Action Footer (Follows matrix review flow) -->
    <div class="px-4 py-3.5 bg-slate-50/80 border-t border-slate-200/80 flex flex-wrap items-center justify-between gap-2.5">
      <div class="flex flex-wrap items-center gap-2">
        <button type="button" onclick="openRbacRoleModal()" class="px-3.5 py-2 rounded-xl bg-white border border-slate-200 hover:bg-slate-50 text-slate-700 text-xs font-bold shadow-2xs transition inline-flex items-center gap-1.5 cursor-pointer">
          <span class="material-symbols-outlined text-base text-purple-600">group_add</span>
          <span>Peran Kustom</span>
        </button>
        <button type="button" onclick="openRbacPermissionModal()" class="px-3.5 py-2 rounded-xl bg-white border border-slate-200 hover:bg-slate-50 text-slate-700 text-xs font-bold shadow-2xs transition inline-flex items-center gap-1.5 cursor-pointer">
          <span class="material-symbols-outlined text-base text-[#16b3ac]">add_box</span>
          <span>Aturan UI / Tombol</span>
        </button>
      </div>
      <div class="flex flex-wrap items-center gap-2">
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

  <!-- Mobile Filter Drawer -->
  <x-drawer-bottom
    id="rbacMobileFilterDrawer"
    heading-tag="h3"
    title="Filter Matriks RBAC"
    subtitle="Saring aturan izin berdasarkan modul, tipe, atau peran"
    icon="tune"
    max-width="max-w-md"
    close-action="closeRbacMobileFilterDrawer()"
    close-aria-label="Tutup filter"
    body-class="text-xs space-y-3"
  >
    <div>
      <label for="rbacMobileModuleFilter" class="block font-bold text-slate-700 mb-1">Modul</label>
      <select id="rbacMobileModuleFilter" class="w-full px-3 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs font-bold text-slate-700 focus:outline-none focus:border-[#16b3ac]">
        <option value="">Semua Modul</option>
      </select>
    </div>
    <div>
      <label for="rbacMobileTypeFilter" class="block font-bold text-slate-700 mb-1">Tipe Aturan</label>
      <select id="rbacMobileTypeFilter" class="w-full px-3 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs font-bold text-slate-700 focus:outline-none focus:border-[#16b3ac]">
        <option value="">Semua Tipe</option>
        <option value="MENU">Menu Sidebar</option>
        <option value="PAGE">Akses Halaman</option>
        <option value="BUTTON">Tombol &amp; Aksi UI</option>
        <option value="FEATURE">Fitur &amp; API</option>
        <option value="CUSTOM_UI">Aturan UI Kustom</option>
      </select>
    </div>
    <div>
      <label for="rbacMobileFocusRoleFilter" class="block font-bold text-slate-700 mb-1">Fokus Peran</label>
      <select id="rbacMobileFocusRoleFilter" class="w-full px-3 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs font-bold text-slate-700 focus:outline-none focus:border-[#16b3ac]">
        <option value="">Tampilkan Semua Peran</option>
      </select>
    </div>
    <div class="pt-1">
      <button type="button" onclick="resetRbacMobileFilters()" class="text-xs font-bold text-[#16b3ac] hover:underline cursor-pointer">
        Reset Filter
      </button>
    </div>
    <x-slot:footer>
      <button type="button" onclick="closeRbacMobileFilterDrawer()" class="px-4 py-2.5 rounded-xl bg-slate-100 text-slate-700 text-xs font-bold cursor-pointer">Tutup</button>
      <button type="button" onclick="applyRbacMobileFilters()" class="px-4 py-2.5 rounded-xl bg-[#16b3ac] hover:bg-[#129993] text-white text-xs font-extrabold cursor-pointer">Terapkan Filter</button>
    </x-slot:footer>
  </x-drawer-bottom>

  <!-- Mobile Actions Drawer (3-dot menu) -->
  <x-drawer-bottom
    id="rbacMobileActionsDrawer"
    heading-tag="h3"
    title="Opsi Matriks RBAC"
    subtitle="Kelola peran kustom, aturan UI & reset default"
    icon="more_vert"
    max-width="max-w-md"
    close-action="closeRbacMobileActionsDrawer()"
    close-aria-label="Tutup opsi"
    body-class="space-y-2.5 text-xs"
  >
    <div data-drawer-body class="space-y-2.5">
      <button type="button" onclick="closeRbacMobileActionsDrawer(); openRbacRoleModal()" class="w-full flex items-center justify-between gap-3 p-3.5 rounded-2xl bg-slate-50 hover:bg-slate-100 border border-slate-200/80 text-left cursor-pointer">
        <div class="flex items-center gap-3 min-w-0">
          <span class="w-10 h-10 rounded-xl bg-purple-50 text-purple-600 border border-purple-200/70 flex items-center justify-center shrink-0">
            <span class="material-symbols-outlined text-lg" aria-hidden="true">group_add</span>
          </span>
          <div class="min-w-0">
            <div class="font-extrabold text-slate-900 text-xs">Tambah Peran Kustom</div>
            <div class="text-[11px] text-slate-500">Buat peran baru dengan cakupan wilayah</div>
          </div>
        </div>
        <span class="material-symbols-outlined text-slate-400 text-lg shrink-0" aria-hidden="true">chevron_right</span>
      </button>
      <button type="button" onclick="closeRbacMobileActionsDrawer(); openRbacPermissionModal()" class="w-full flex items-center justify-between gap-3 p-3.5 rounded-2xl bg-slate-50 hover:bg-slate-100 border border-slate-200/80 text-left cursor-pointer">
        <div class="flex items-center gap-3 min-w-0">
          <span class="w-10 h-10 rounded-xl bg-teal-50 text-[#16b3ac] border border-teal-200/70 flex items-center justify-center shrink-0">
            <span class="material-symbols-outlined text-lg" aria-hidden="true">add_box</span>
          </span>
          <div class="min-w-0">
            <div class="font-extrabold text-slate-900 text-xs">Tambah Aturan UI / Tombol</div>
            <div class="text-[11px] text-slate-500">Atur visibilitas tombol atau selector CSS</div>
          </div>
        </div>
        <span class="material-symbols-outlined text-slate-400 text-lg shrink-0" aria-hidden="true">chevron_right</span>
      </button>
      <button type="button" onclick="closeRbacMobileActionsDrawer(); confirmResetAllRbac()" class="w-full flex items-center justify-between gap-3 p-3.5 rounded-2xl bg-amber-50/70 hover:bg-amber-100/70 border border-amber-200/80 text-left cursor-pointer">
        <div class="flex items-center gap-3 min-w-0">
          <span class="w-10 h-10 rounded-xl bg-amber-100 text-amber-700 border border-amber-200 flex items-center justify-center shrink-0">
            <span class="material-symbols-outlined text-lg" aria-hidden="true">restart_alt</span>
          </span>
          <div class="min-w-0">
            <div class="font-extrabold text-amber-900 text-xs">Reset ke Pengaturan Default</div>
            <div class="text-[11px] text-amber-700">Kembalikan matriks izin ke standar sistem</div>
          </div>
        </div>
        <span class="material-symbols-outlined text-amber-600 text-lg shrink-0" aria-hidden="true">chevron_right</span>
      </button>
    </div>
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
  </script>
  <script src="{{ \App\Support\AssetUrl::versioned('js/pages/rbac.min.js') }}"></script>
@endsection
