@extends('layouts.app')

@section('title', 'POGI SKP Tracker - Dashboard Pemantauan SKP Nasional')
@section('content')
@php
  $canCreateMaster = $canCreateMaster ?? \App\Support\Rbac::can('btn.manage.create');
  $canImportMaster = $canImportMaster ?? \App\Support\Rbac::can('btn.manage.import');
  $canEditMaster   = $canEditMaster ?? \App\Support\Rbac::can('btn.manage.edit');
  $canDeleteMaster = $canDeleteMaster ?? \App\Support\Rbac::can('btn.manage.delete');
  $canExportMaster = $canExportMaster ?? \App\Support\Rbac::can('btn.manage.export');
  $canSaveSettings = $canSaveSettings ?? \App\Support\Rbac::can('btn.manage.settings_save');
  $canManageTabPerms = $canManageTabPerms ?? [
    'doctor'      => ['create' => \App\Support\Rbac::can('btn.manage.doctor.create'),      'import' => \App\Support\Rbac::can('btn.manage.doctor.import'),      'export' => \App\Support\Rbac::can('btn.manage.doctor.export'),      'edit' => \App\Support\Rbac::can('btn.manage.doctor.edit'),      'delete' => \App\Support\Rbac::can('btn.manage.doctor.delete')],
    'institution' => ['create' => \App\Support\Rbac::can('btn.manage.institution.create'), 'import' => \App\Support\Rbac::can('btn.manage.institution.import'), 'export' => \App\Support\Rbac::can('btn.manage.institution.export'), 'edit' => \App\Support\Rbac::can('btn.manage.institution.edit'), 'delete' => \App\Support\Rbac::can('btn.manage.institution.delete')],
    'branch'      => ['create' => \App\Support\Rbac::can('btn.manage.branch.create'),      'edit'   => \App\Support\Rbac::can('btn.manage.branch.edit'),        'delete' => \App\Support\Rbac::can('btn.manage.branch.delete')],
    'event'       => ['create' => \App\Support\Rbac::can('btn.manage.event.create'),       'import' => \App\Support\Rbac::can('btn.manage.event.import'),       'export' => \App\Support\Rbac::can('btn.manage.event.export'),       'edit' => \App\Support\Rbac::can('btn.manage.event.edit'),       'delete' => \App\Support\Rbac::can('btn.manage.event.delete')],
    'category'    => ['create' => \App\Support\Rbac::can('btn.manage.category.create'),    'import' => \App\Support\Rbac::can('btn.manage.category.import'),    'export' => \App\Support\Rbac::can('btn.manage.category.export'),    'edit' => \App\Support\Rbac::can('btn.manage.category.edit'),    'delete' => \App\Support\Rbac::can('btn.manage.category.delete')],
    'user'        => ['create' => \App\Support\Rbac::can('btn.manage.user.create'),        'edit'   => \App\Support\Rbac::can('btn.manage.user.edit'),          'delete' => \App\Support\Rbac::can('btn.manage.user.delete')],
  ];
  $anyTabEditMaster = collect($canManageTabPerms)->contains(fn ($p) => !empty($p['edit']));
  $anyTabMutateMaster = collect($canManageTabPerms)->contains(fn ($p) => !empty($p['create']) || !empty($p['import']) || !empty($p['edit']) || !empty($p['delete']));
  $canMutateMaster = $canMutateMasterData ?? ($canCreateMaster || $canImportMaster || $canEditMaster || $canDeleteMaster || $anyTabMutateMaster);
@endphp

  <!-- Main Body -->
  <div class="space-y-4 sm:space-y-5 pb-24 sm:pb-0">

    <!-- Clean Page Header (Hidden on mobile to maximize above-the-fold data) -->
    <div class="hidden sm:flex flex-col sm:flex-row sm:items-center justify-between gap-3 sm:gap-4 pb-1">
      <div class="space-y-1.5 min-w-0">
        <h1 class="text-xl sm:text-2xl font-black text-slate-900 tracking-tight flex items-center gap-2.5 flex-wrap">
          <span>Master Data Pangkalan POGI SKP</span>
        </h1>
        <p class="text-xs text-slate-500 max-w-3xl leading-relaxed">
          Manajemen terpadu database dokter spesialis, rumah sakit &amp; jejaring faskes, katalog kegiatan SKP, kategori kegiatan, serta hak akses pengguna sistem.
        </p>
      </div>
    </div>

    <!-- Desktop Top Segmented Tabs -->
    <div class="hidden sm:flex sm:flex-wrap items-center gap-1.5 p-1.5 bg-slate-100/90 rounded-2xl text-xs font-bold text-slate-600 border border-slate-200/70">
      @rbac('menu.manage.doctor')
      <button type="button" data-rbac="menu.manage.doctor" onclick="switchManageTab('doctor')" id="tab-btn-doctor" class="py-2 px-3 rounded-xl bg-white text-slate-900 shadow-2xs transition flex items-center gap-1.5 font-black cursor-pointer shrink-0 whitespace-nowrap">
        <span class="material-symbols-outlined text-sm text-[#16b3ac] shrink-0">person</span>
        <span>1. Data Dokter</span>
      </button>
      @endrbac
      @rbac('menu.manage.institution')
      <button type="button" data-rbac="menu.manage.institution" onclick="switchManageTab('institution')" id="tab-btn-institution" class="py-2 px-3 rounded-xl text-slate-600 hover:text-slate-900 transition flex items-center gap-1.5 font-bold cursor-pointer shrink-0 whitespace-nowrap">
        <span class="material-symbols-outlined text-sm shrink-0">domain</span>
        <span>2. Fasilitas Kesehatan</span>
      </button>
      @endrbac
      @rbac('menu.manage.branch')
      <button type="button" data-rbac="menu.manage.branch" onclick="switchManageTab('branch')" id="tab-btn-branch" class="py-2 px-3 rounded-xl text-slate-600 hover:text-slate-900 transition flex items-center gap-1.5 font-bold cursor-pointer shrink-0 whitespace-nowrap">
        <span class="material-symbols-outlined text-sm shrink-0">hub</span>
        <span>Cabang POGI</span>
      </button>
      @endrbac
      @rbac('menu.manage.event')
      <button type="button" data-rbac="menu.manage.event" onclick="switchManageTab('event')" id="tab-btn-event" class="py-2 px-3 rounded-xl text-slate-600 hover:text-slate-900 transition flex items-center gap-1.5 font-bold cursor-pointer shrink-0 whitespace-nowrap">
        <span class="material-symbols-outlined text-sm shrink-0">calendar_month</span>
        <span>3. Katalog Kegiatan SKP</span>
      </button>
      @endrbac
      @rbac('menu.manage.category')
      <button type="button" data-rbac="menu.manage.category" onclick="switchManageTab('category')" id="tab-btn-category" class="py-2 px-3 rounded-xl text-slate-600 hover:text-slate-900 transition flex items-center gap-1.5 font-bold cursor-pointer shrink-0 whitespace-nowrap">
        <span class="material-symbols-outlined text-sm shrink-0">category</span>
        <span>4. Kategori Kegiatan</span>
      </button>
      @endrbac
      @rbac('menu.manage.user')
      <button type="button" data-rbac="menu.manage.user" onclick="switchManageTab('user')" id="tab-btn-user" class="py-2 px-3 rounded-xl text-slate-600 hover:text-slate-900 transition flex items-center gap-1.5 font-bold cursor-pointer shrink-0 whitespace-nowrap">
        <span class="material-symbols-outlined text-sm shrink-0">manage_accounts</span>
        <span>5. User &amp; Hak Akses</span>
      </button>
      @endrbac
      @rbac('menu.manage.settings')
      <button type="button" data-rbac="menu.manage.settings" onclick="switchManageTab('settings')" id="tab-btn-settings" class="py-2 px-3 rounded-xl text-slate-600 hover:text-slate-900 transition flex items-center gap-1.5 font-bold cursor-pointer shrink-0 whitespace-nowrap">
        <span class="material-symbols-outlined text-sm shrink-0">tune</span>
        <span>6. Regulasi SKP</span>
      </button>
      @endrbac
    </div>

    @include('manage.tabs.doctor')
    @include('manage.tabs.institution')
    @include('manage.tabs.branch')
    @include('manage.tabs.event')
    @include('manage.tabs.category')
    @include('manage.tabs.user')
    @include('manage.tabs.settings')

  @if($canEditMaster || $canDeleteMaster)
  <!-- Reusable Action Dropdown Menu -->
  <div id="rowActionMenu" class="hidden fixed z-50 bg-white border border-slate-200 rounded-2xl shadow-2xl py-1.5 text-xs w-40">
    @if($canEditMaster)
    <button onclick="handleRowAction('edit')" data-rbac="btn.manage.edit" class="w-full text-left px-3.5 py-2 hover:bg-slate-50 flex items-center gap-2 text-slate-700 font-medium">
      <span class="material-symbols-outlined text-sm">edit</span> Edit Data
    </button>
    @endif
    @if($canEditMaster && $canDeleteMaster)
    <div class="border-t border-slate-100 my-1"></div>
    @endif
    @if($canDeleteMaster)
    <button onclick="handleRowAction('delete')" data-rbac="btn.manage.delete" class="w-full text-left px-3.5 py-2 hover:bg-red-50 flex items-center gap-2 text-red-600 font-medium">
      <span class="material-symbols-outlined text-sm">delete</span> Hapus Data
    </button>
    @endif
  </div>
  @endif
</div>
@endsection

@section('modals')
  <!-- Mobile Bottom Navigation (Direct child of body so fixed bottom-0 anchors to true viewport) -->
  <nav id="manageMobileBottomNav" aria-label="Navigasi Master Data Mobile" class="sm:hidden fixed bottom-0 inset-x-0 z-30 bg-white/95 backdrop-blur-md border-t border-slate-200/90 shadow-[0_-8px_24px_rgba(15,23,42,0.08)] print:hidden">
    <div class="flex items-stretch h-16 px-1.5 overflow-x-auto no-scrollbar gap-0.5">
      @rbac('menu.manage.doctor')
      <button type="button" data-rbac="menu.manage.doctor" onclick="switchManageTab('doctor')" id="mobile-tab-btn-doctor" class="min-w-[68px] flex-1 flex flex-col items-center justify-center gap-0.5 px-1.5 text-[11px] font-extrabold text-[#0f766e] transition cursor-pointer shrink-0 whitespace-nowrap">
        <span class="material-symbols-outlined text-[22px] fill" aria-hidden="true">person</span>
        <span>Dokter</span>
      </button>
      @endrbac
      @rbac('menu.manage.institution')
      <button type="button" data-rbac="menu.manage.institution" onclick="switchManageTab('institution')" id="mobile-tab-btn-institution" class="min-w-[74px] flex-1 flex flex-col items-center justify-center gap-0.5 px-1.5 text-[11px] font-bold text-slate-500 hover:text-slate-900 transition cursor-pointer shrink-0 whitespace-nowrap">
        <span class="material-symbols-outlined text-[22px]" aria-hidden="true">domain</span>
        <span>Faskes</span>
      </button>
      @endrbac
      @rbac('menu.manage.branch')
      <button type="button" data-rbac="menu.manage.branch" onclick="switchManageTab('branch')" id="mobile-tab-btn-branch" class="min-w-[68px] flex-1 flex flex-col items-center justify-center gap-0.5 px-1.5 text-[11px] font-bold text-slate-500 hover:text-slate-900 transition cursor-pointer shrink-0 whitespace-nowrap">
        <span class="material-symbols-outlined text-[22px]" aria-hidden="true">hub</span>
        <span>Cabang</span>
      </button>
      @endrbac
      @rbac('menu.manage.event')
      <button type="button" data-rbac="menu.manage.event" onclick="switchManageTab('event')" id="mobile-tab-btn-event" class="min-w-[72px] flex-1 flex flex-col items-center justify-center gap-0.5 px-1.5 text-[11px] font-bold text-slate-500 hover:text-slate-900 transition cursor-pointer shrink-0 whitespace-nowrap">
        <span class="material-symbols-outlined text-[22px]" aria-hidden="true">calendar_month</span>
        <span>Event SKP</span>
      </button>
      @endrbac
      @rbac('menu.manage.category')
      <button type="button" data-rbac="menu.manage.category" onclick="switchManageTab('category')" id="mobile-tab-btn-category" class="min-w-[70px] flex-1 flex flex-col items-center justify-center gap-0.5 px-1.5 text-[11px] font-bold text-slate-500 hover:text-slate-900 transition cursor-pointer shrink-0 whitespace-nowrap">
        <span class="material-symbols-outlined text-[22px]" aria-hidden="true">category</span>
        <span>Kategori</span>
      </button>
      @endrbac
      @rbac('menu.manage.user')
      <button type="button" data-rbac="menu.manage.user" onclick="switchManageTab('user')" id="mobile-tab-btn-user" class="min-w-[68px] flex-1 flex flex-col items-center justify-center gap-0.5 px-1.5 text-[11px] font-bold text-slate-500 hover:text-slate-900 transition cursor-pointer shrink-0 whitespace-nowrap">
        <span class="material-symbols-outlined text-[22px]" aria-hidden="true">manage_accounts</span>
        <span>Pengguna</span>
      </button>
      @endrbac
      @rbac('menu.manage.settings')
      <button type="button" data-rbac="menu.manage.settings" onclick="switchManageTab('settings')" id="mobile-tab-btn-settings" class="min-w-[70px] flex-1 flex flex-col items-center justify-center gap-0.5 px-1.5 text-[11px] font-bold text-slate-500 hover:text-slate-900 transition cursor-pointer shrink-0 whitespace-nowrap">
        <span class="material-symbols-outlined text-[22px]" aria-hidden="true">tune</span>
        <span>Regulasi</span>
      </button>
      @endrbac
    </div>
  </nav>

  @if($canMutateMaster)
    <button type="button" id="manageMobileFab" onclick="openActiveAddModal()" aria-label="Tambah Data"
      class="sm:hidden fixed bottom-20 right-4 z-40 w-12 h-12 rounded-full bg-[#16b3ac] hover:bg-[#129993] text-white shadow-lg shadow-[#16b3ac]/35 inline-flex items-center justify-center transition active:scale-95 cursor-pointer print:hidden">
      <span class="material-symbols-outlined text-xl" id="manageMobileFabIcon" aria-hidden="true">person_add</span>
      <span id="manageMobileFabLabel" class="sr-only">Tambah Dokter</span>
    </button>
  @endif

  <!-- Modal Add Generic Master Item -->
  <x-drawer-bottom
    id="manageAddModal"
    heading-tag="h3"
    title-id="manageAddModalTitle"
    subtitle-id="manageAddModalSubtitle"
    icon-wrap-id="manageAddModalIconWrap"
    icon-id="manageAddModalIcon"
    body-id="manageAddFormFields"
    title="Tambah Data Master"
    subtitle="Lengkapi informasi berikut untuk menyimpan ke basis data POGI"
    icon="add_circle"
    close-action="closeManageAddModal()"
    close-aria-label="Tutup"
    form-id="manageAddForm"
    form-onsubmit="event.preventDefault(); submitManageAdd();"
  >
    <!-- Populated dynamically based on active tab -->
    <x-slot:footer>
      <button type="button" onclick="closeManageAddModal()" class="px-3.5 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-xs transition cursor-pointer">Batal</button>
      <button id="manageAddSubmitBtn" type="submit" class="px-4 py-2 rounded-xl bg-[#16b3ac] hover:bg-[#129993] text-white font-extrabold text-xs shadow-xs transition flex items-center gap-1.5 cursor-pointer disabled:opacity-60 disabled:cursor-not-allowed">
        <span class="material-symbols-outlined text-sm">check_circle</span>
        <span>Simpan Data</span>
      </button>
    </x-slot:footer>
  </x-drawer-bottom>

  <!-- Modal View Details -->
  <x-drawer-bottom
    id="manageDetailModal"
    heading-tag="h3"
    title-id="manageDetailModalTitle"
    subtitle-id="manageDetailModalSubtitle"
    icon-id="manageDetailModalIcon"
    body-id="manageDetailContent"
    title="Rincian Data Master"
    subtitle="Ringkasan informasi terverifikasi pada basis data POGI"
    icon="visibility"
    close-action="closeManageDetailModal()"
    close-aria-label="Tutup"
  >
    <!-- Key value pairs -->
    <x-slot:footer>
      @if($canEditMaster || $anyTabEditMaster)
      <button id="manageDetailEditBtn" data-rbac="btn.manage.edit" type="button" class="px-3.5 py-2 rounded-xl bg-amber-50 hover:bg-amber-100 text-amber-700 border border-amber-200/80 font-bold text-xs transition flex items-center gap-1.5 cursor-pointer shadow-2xs rbac-operational">
        <span class="material-symbols-outlined text-sm">edit_square</span>
        <span>Edit Data</span>
      </button>
      @endif
      <span id="manageDetailViewOnlyBadge" class="{{ ($canEditMaster || $anyTabEditMaster) ? 'hidden ' : '' }}text-xs font-semibold text-slate-500 flex items-center gap-1.5">
        <span class="material-symbols-outlined text-sm text-slate-400">visibility</span>
        <span>Mode Hanya-Lihat</span>
      </span>
      <button type="button" onclick="closeManageDetailModal()" class="px-4 py-2 rounded-xl bg-[#16b3ac] hover:bg-[#129993] text-white font-extrabold text-xs transition cursor-pointer">Tutup</button>
    </x-slot:footer>
  </x-drawer-bottom>

  <!-- Modal Edit Item -->
  <x-drawer-bottom
    id="manageEditModal"
    heading-tag="h3"
    title-id="manageEditModalTitle"
    subtitle-id="manageEditModalSubtitle"
    icon-wrap-id="manageEditModalIconWrap"
    icon-id="manageEditModalIcon"
    body-id="manageEditFormFields"
    title="Edit Data Master"
    subtitle="Perbarui detail entitas di bawah ini lalu simpan perubahan"
    icon="edit_square"
    close-action="closeManageEditModal()"
    close-aria-label="Tutup"
    form-id="manageEditForm"
    form-onsubmit="event.preventDefault(); submitManageEdit();"
  >
    <!-- Populated dynamically -->
    <x-slot:footer>
      <button type="button" onclick="closeManageEditModal()" class="px-3.5 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-xs transition cursor-pointer">Batal</button>
      <button id="manageEditSubmitBtn" type="submit" class="px-4 py-2 rounded-xl bg-[#16b3ac] hover:bg-[#129993] text-white font-extrabold text-xs shadow-xs transition flex items-center gap-1.5 cursor-pointer disabled:opacity-60 disabled:cursor-not-allowed">
        <span class="material-symbols-outlined text-sm">save</span>
        <span>Simpan Perubahan</span>
      </button>
    </x-slot:footer>
  </x-drawer-bottom>

  @php
    $adminPogiList = isset($adminPogiList) && count($adminPogiList) > 0 
      ? $adminPogiList 
      : collect($users ?? [])->filter(function($u) {
          $role = is_object($u) ? ($u->raw_role ?? $u->role ?? '') : (is_array($u) ? ($u['raw_role'] ?? $u['role'] ?? '') : '');
          return in_array($role, ['ADMIN_POGI', 'Admin POGI'], true);
        })->values();
  @endphp

  <!-- Modal Add Doctor (Standardized Component) -->
  <x-modal 
    id="manageDoctorAddModal" 
    title="Daftarkan Dokter Baru" 
    subtitle="Lengkapi profil dokter spesialis & kredensial LMS Plataran" 
    icon="person_add" 
    closeAction="closeManageAddModal()"
    formId="manageDoctorAddForm"
    formOnsubmit="event.preventDefault(); submitManageAdd();"
  >
    @include('partials.doctor-form-fields', [
      'prefix' => 'addDoc',
      'isEdit' => false,
      'provinces' => $provinces ?? [],
      'institutions' => $institutions ?? [],
      'adminPogiList' => $adminPogiList,
    ])

    <x-slot:footer>
      <button type="button" onclick="closeManageAddModal()" class="px-3.5 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-xs transition cursor-pointer">Batal</button>
      <button id="manageDoctorAddSubmitBtn" type="submit" class="px-4 py-2 rounded-xl bg-[#16b3ac] hover:bg-[#129993] text-white font-extrabold text-xs shadow-xs transition flex items-center gap-1.5 cursor-pointer disabled:opacity-60 disabled:cursor-not-allowed">
        <span class="material-symbols-outlined text-sm">person_add</span>
        <span>Simpan Dokter</span>
      </button>
    </x-slot:footer>
  </x-modal>

  <!-- Modal Edit Doctor (Standardized Component) -->
  <x-modal 
    id="manageDoctorEditModal" 
    title="Edit Data Dokter" 
    subtitle="Perbarui profil dokter spesialis & kredensial LMS Plataran" 
    icon="edit_square" 
    closeAction="closeManageEditModal()"
    formId="manageDoctorEditForm"
    formOnsubmit="event.preventDefault(); submitManageEdit();"
  >
    @include('partials.doctor-form-fields', [
      'prefix' => 'editDoc',
      'isEdit' => true,
      'provinces' => $provinces ?? [],
      'institutions' => $institutions ?? [],
      'adminPogiList' => $adminPogiList,
    ])

    <x-slot:footer>
      <button type="button" onclick="closeManageEditModal()" class="px-3.5 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-xs transition cursor-pointer">Batal</button>
      <button id="manageDoctorEditSubmitBtn" type="submit" class="px-4 py-2 rounded-xl bg-[#16b3ac] hover:bg-[#129993] text-white font-extrabold text-xs shadow-xs transition flex items-center gap-1.5 cursor-pointer disabled:opacity-60 disabled:cursor-not-allowed">
        <span class="material-symbols-outlined text-sm">save</span>
        <span>Simpan Perubahan</span>
      </button>
    </x-slot:footer>
  </x-modal>

  <!-- MODAL POPUP: IMPORT EXCEL MASTER DATA (DOCTOR, INSTITUTION, EVENT, CATEGORY) -->
  <x-drawer-bottom
    id="manageImportModal"
    heading-tag="h3"
    title-id="manageImportModalTitle"
    subtitle-id="manageImportModalSubtitle"
    title="Import Data Excel"
    subtitle="Unggah file spreadsheet .xlsx atau .csv untuk menambahkan data secara massal"
    icon="upload_file"
    close-action="closeManageImportModal()"
    close-aria-label="Tutup"
  >
        <!-- Template Download Section -->
        <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200/90 shadow-2xs flex flex-col sm:flex-row sm:items-center justify-between gap-3">
          <div class="flex items-center gap-3 min-w-0">
            <div class="w-9 h-9 rounded-xl bg-emerald-100 text-[#16b3ac] flex items-center justify-center shrink-0">
              <span class="material-symbols-outlined text-lg">description</span>
            </div>
            <div class="min-w-0">
              <div class="font-bold text-slate-800 text-xs">Format Template Excel (.xlsx)</div>
              <p class="text-[11px] text-slate-500 mt-0.5 truncate">Gunakan format kolom resmi agar data terimpor dengan akurat</p>
            </div>
          </div>
          <button type="button" onclick="downloadImportTemplate()" class="px-3.5 py-2 rounded-xl bg-emerald-50 hover:bg-emerald-100 text-[#16b3ac] border border-emerald-200 font-bold text-xs transition flex items-center gap-1.5 shrink-0 shadow-2xs cursor-pointer">
            <span class="material-symbols-outlined text-sm">file_download</span>
            <span>Unduh Template</span>
          </button>
        </div>

        <!-- File Upload Dropzone -->
        <div id="importDropzone" role="button" tabindex="0" aria-label="Pilih berkas Excel atau CSV untuk pratinjau import" onclick="document.getElementById('importFileInput').click()" onkeydown="if(event.key==='Enter'||event.key===' '){event.preventDefault();document.getElementById('importFileInput').click();}" class="p-6 rounded-2xl border-2 border-dashed border-slate-300 hover:border-[#16b3ac] bg-slate-50 hover:bg-emerald-50/30 transition flex flex-col items-center justify-center text-center cursor-pointer gap-2 group">
          <input type="file" id="importFileInput" accept=".xlsx, .xls, .csv" class="hidden" onchange="handleImportFileSelect(event)" />
          <div class="w-12 h-12 rounded-2xl bg-emerald-100 text-[#16b3ac] group-hover:bg-[#16b3ac] group-hover:text-white transition flex items-center justify-center">
            <span class="material-symbols-outlined text-2xl">cloud_upload</span>
          </div>
          <div>
            <p class="font-bold text-slate-800 text-xs">Klik untuk pilih file atau seret &amp; lepas file ke sini</p>
            <p class="text-[11px] text-slate-400 mt-0.5">Mendukung format Microsoft Excel (.xlsx, .xls) dan CSV</p>
          </div>
          <span id="importSelectedFileName" class="hidden text-xs font-bold text-emerald-800 bg-emerald-100 px-3 py-1 rounded-full border border-emerald-300"></span>
        </div>

        <!-- Preview Table Section -->
        <div id="importPreviewContainer" class="hidden space-y-2">
          <div class="flex items-center justify-between gap-2 flex-wrap">
            <span class="font-bold text-slate-800 text-xs flex items-center gap-1.5">
              <span class="material-symbols-outlined text-sm text-[#16b3ac]">table_view</span>
              <span>Pratinjau Data Terbaca: <span id="importPreviewCount" class="text-[#16b3ac]">0</span> baris</span>
            </span>
            <span class="text-[11px] text-slate-500">Menampilkan hingga 5 baris pertama</span>
          </div>
          <div id="importPreviewMobileCards" class="md:hidden space-y-2 max-h-56 overflow-y-auto pr-0.5"></div>
          <div class="hidden md:block rounded-xl border border-slate-200 bg-white overflow-hidden overflow-x-auto max-h-48">
            <table class="w-full text-left text-[11px] whitespace-nowrap">
              <thead id="importPreviewThead" class="bg-slate-50 border-b border-slate-200 text-slate-500 font-bold uppercase text-[11px]"></thead>
              <tbody id="importPreviewTbody" class="divide-y divide-slate-100"></tbody>
            </table>
          </div>
        </div>
    <x-slot:footer>
      <button type="button" onclick="closeManageImportModal()" class="px-3.5 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-xs transition cursor-pointer">Batal</button>
      <button id="importSubmitBtn" type="button" onclick="submitImportExcel()" disabled class="px-4 py-2 rounded-xl bg-[#16b3ac] hover:bg-[#129993] text-white font-extrabold text-xs shadow-xs transition flex items-center gap-1.5 cursor-pointer disabled:opacity-50 disabled:cursor-not-allowed">
        <span class="material-symbols-outlined text-sm">upload</span>
        <span id="importSubmitBtnText">Mulai Proses Import</span>
      </button>
    </x-slot:footer>
  </x-drawer-bottom>
@endsection

@section('scripts')
  <script src="{{ \App\Support\AssetUrl::versioned('js/pdf_exporter.js') }}"></script>
  <script>
    window.LIVE_MANAGE_DOCTORS = @json($doctors ?? []);
    window.LIVE_MANAGE_INSTITUTIONS = @json($institutions ?? []);
    window.LIVE_MANAGE_EVENTS = @json($events ?? []);
    window.LIVE_MANAGE_CATEGORIES = @json($categories ?? []);
    window.LIVE_MANAGE_USERS = @json($users ?? []);
    window.LIVE_MANAGE_BRANCHES = @json($branches ?? []);
    window.LIVE_MANAGE_PROVINCES = @json($provinces ?? []);
    window.LIVE_MANAGE_INSTITUTION_TYPES = @json($institutionTypes ?? []);
    window.LIVE_RBAC_ROLES = @json($rbacRoles ?? []);
    const CAN_CREATE_MASTER = @json($canCreateMaster ?? false);
    const CAN_EDIT_MASTER = @json($canEditMaster ?? false);
    const CAN_DELETE_MASTER = @json($canDeleteMaster ?? false);
    const CAN_MUTATE_MASTER = @json($canMutateMaster ?? false);
    const CAN_MANAGE_TAB_PERMS = @json($canManageTabPerms ?? []);
    function canManageTab(type, action) {
      const tabPerms = CAN_MANAGE_TAB_PERMS && CAN_MANAGE_TAB_PERMS[type];
      if (tabPerms && Object.prototype.hasOwnProperty.call(tabPerms, action)) {
        return Boolean(tabPerms[action]);
      }
      if (action === 'create') return CAN_CREATE_MASTER;
      if (action === 'edit') return CAN_EDIT_MASTER;
      if (action === 'delete') return CAN_DELETE_MASTER;
      return false;
    }
    @php
      $manageServerPaginationJson = $manageServerPagination ?? [
        'enabled' => false,
        'cap' => 500,
        'totals' => [],
        'api_base' => url('/api/manage'),
      ];
    @endphp
    const MANAGE_SERVER_PAGINATION = @json($manageServerPaginationJson);
  window.__POGI_MANAGE_CONFIG__ = {
    csrfToken: @json(csrf_token()),
    skpTargets: {
      total: {{ (float) ($skpSettings->target_total_credits ?? 160) }},
      cycleYears: {{ (int) ($skpSettings->cycle_years ?? 5) }},
      pelayanan: {{ (float) ($skpSettings->target_pelayanan_credits ?? 96) }},
      pengabdian: {{ (float) ($skpSettings->target_pengabdian_credits ?? 3.2) }},
      pembelajaran: {{ (float) ($skpSettings->target_pembelajaran_credits ?? 32) }}
    }
  };
</script>
<script src="{{ \App\Support\AssetUrl::versioned('js/pages/manage.min.js') }}"></script>
@endsection
