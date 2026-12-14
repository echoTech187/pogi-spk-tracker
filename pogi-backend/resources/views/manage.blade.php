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
  <div class="space-y-5">

    <!-- Clean Page Header (Modern Enterprise Standard matching Activity Log) -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 sm:gap-4 pb-1">
      <div class="space-y-1.5 min-w-0">
        <h1 class="text-xl sm:text-2xl font-black text-slate-900 tracking-tight flex items-center gap-2.5 flex-wrap">
          <span>Master Data Pangkalan POGI SKP</span>
        </h1>
        <p class="text-xs text-slate-500 max-w-3xl leading-relaxed">
          Manajemen terpadu database dokter spesialis, rumah sakit &amp; jejaring faskes, katalog kegiatan SKP, kategori kegiatan, serta hak akses pengguna sistem.
        </p>
      </div>
    </div>

    <!-- Top Segmented Tabs (Doctor, Institution, SKP Event, Event Category, User, Settings) -->
    <div class="p-1.5 bg-slate-100/90 rounded-2xl grid grid-cols-2 sm:grid-cols-3 xl:flex xl:flex-wrap items-center gap-1.5 text-xs font-bold text-slate-600 border border-slate-200/70">
      @rbac('menu.manage.doctor')
      <button type="button" data-rbac="menu.manage.doctor" onclick="switchManageTab('doctor')" id="tab-btn-doctor" class="py-2 px-3 rounded-xl bg-white text-slate-900 shadow-2xs transition flex items-center justify-center sm:justify-start gap-1.5 font-black cursor-pointer">
        <span class="material-symbols-outlined text-sm text-[#16b3ac] shrink-0">person</span>
        <span><span class="sm:hidden">Dokter</span><span class="hidden sm:inline">1. Data Dokter</span></span>
      </button>
      @endrbac
      @rbac('menu.manage.institution')
      <button type="button" data-rbac="menu.manage.institution" onclick="switchManageTab('institution')" id="tab-btn-institution" class="py-2 px-3 rounded-xl text-slate-600 hover:text-slate-900 transition flex items-center justify-center sm:justify-start gap-1.5 font-bold cursor-pointer">
        <span class="material-symbols-outlined text-sm shrink-0">domain</span>
        <span><span class="sm:hidden">RS Jejaring</span><span class="hidden sm:inline">2. Fasilitas Kesehatan</span></span>
      </button>
      @endrbac
      @rbac('menu.manage.branch')
      <button type="button" data-rbac="menu.manage.branch" onclick="switchManageTab('branch')" id="tab-btn-branch" class="py-2 px-3 rounded-xl text-slate-600 hover:text-slate-900 transition flex items-center justify-center sm:justify-start gap-1.5 font-bold cursor-pointer">
        <span class="material-symbols-outlined text-sm shrink-0">hub</span>
        <span><span class="sm:hidden">Cabang</span><span class="hidden sm:inline">Cabang POGI</span></span>
      </button>
      @endrbac
      @rbac('menu.manage.event')
      <button type="button" data-rbac="menu.manage.event" onclick="switchManageTab('event')" id="tab-btn-event" class="py-2 px-3 rounded-xl text-slate-600 hover:text-slate-900 transition flex items-center justify-center sm:justify-start gap-1.5 font-bold cursor-pointer">
        <span class="material-symbols-outlined text-sm shrink-0">calendar_month</span>
        <span><span class="sm:hidden">Kegiatan SKP</span><span class="hidden sm:inline">3. Katalog Kegiatan SKP</span></span>
      </button>
      @endrbac
      @rbac('menu.manage.category')
      <button type="button" data-rbac="menu.manage.category" onclick="switchManageTab('category')" id="tab-btn-category" class="py-2 px-3 rounded-xl text-slate-600 hover:text-slate-900 transition flex items-center justify-center sm:justify-start gap-1.5 font-bold cursor-pointer">
        <span class="material-symbols-outlined text-sm shrink-0">category</span>
        <span><span class="sm:hidden">Kategori</span><span class="hidden sm:inline">4. Kategori Kegiatan</span></span>
      </button>
      @endrbac
      @rbac('menu.manage.user')
      <button type="button" data-rbac="menu.manage.user" onclick="switchManageTab('user')" id="tab-btn-user" class="py-2 px-3 rounded-xl text-slate-600 hover:text-slate-900 transition flex items-center justify-center sm:justify-start gap-1.5 font-bold cursor-pointer">
        <span class="material-symbols-outlined text-sm shrink-0">manage_accounts</span>
        <span><span class="sm:hidden">User &amp; Akses</span><span class="hidden sm:inline">5. User &amp; Hak Akses</span></span>
      </button>
      @endrbac
      @rbac('menu.manage.settings')
      <button type="button" data-rbac="menu.manage.settings" onclick="switchManageTab('settings')" id="tab-btn-settings" class="py-2 px-3 rounded-xl text-slate-600 hover:text-slate-900 transition flex items-center justify-center sm:justify-start gap-1.5 font-bold cursor-pointer">
        <span class="material-symbols-outlined text-sm shrink-0">tune</span>
        <span><span class="sm:hidden">Regulasi SKP</span><span class="hidden sm:inline">6. Regulasi SKP</span></span>
      </button>
      @endrbac
    </div>

    <!-- ========================================== -->
    <!-- PANE 1: DOCTOR MASTER                      -->
    <!-- ========================================== -->
    <div id="pane-doctor" class="space-y-4">
      <!-- Toolbar Filters (Persis Doctors.html) -->
      <div class="p-4 sm:p-5 rounded-2xl bg-white border border-slate-200/90 shadow-2xs space-y-4">
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
          <div>
            <label for="searchManageDoctorInput" class="block font-bold text-slate-700 mb-1 text-xs">Cari Nama Dokter / Nomor STR</label>
            <div class="relative flex items-center">
              <span class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 text-lg pointer-events-none" aria-hidden="true">search</span>
              <input id="searchManageDoctorInput" onkeyup="filterManageDoctorTable()" type="text" placeholder="Ketik nama spesialis atau STR..." class="w-full pl-9 pr-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs font-semibold focus:outline-none focus:ring-1 focus:ring-emerald-700" />
            </div>
          </div>

          <div>
            <label for="manageDoctorProvFilter" class="block font-bold text-slate-700 mb-1 text-xs">Cabang POGI</label>
            <select id="manageDoctorProvFilter" onchange="filterManageDoctorTable()" class="w-full py-2 px-3 bg-slate-50 border border-slate-200 rounded-xl text-xs font-semibold text-slate-800">
              <option value="ALL">Semua Cabang</option>
              @foreach($filterBranches ?? $branches ?? [] as $b)
                <option value="{{ $b->branch_name }}">{{ $b->branch_name }}</option>
              @endforeach
            </select>
          </div>

          <div>
            <label for="manageDoctorStatusFilter" class="block font-bold text-slate-700 mb-1 text-xs">Status Dokter</label>
            <select id="manageDoctorStatusFilter" onchange="filterManageDoctorTable()" class="w-full py-2 px-3 bg-slate-50 border border-slate-200 rounded-xl text-xs font-semibold text-slate-800">
              <option value="ALL">Semua Status</option>
              <option value="ACTIVE">Active (Aktif)</option>
              <option value="INACTIVE">Non-Active (Non-Aktif)</option>
            </select>
          </div>
        </div>

        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pt-3 border-t border-slate-100 text-xs text-slate-500">
          <div class="flex items-center">
            @rbac('btn.manage.reset_filter')
            <button type="button" data-rbac="btn.manage.reset_filter" onclick="resetManageDoctorFilters()" class="text-[#16b3ac] font-bold hover:underline">Reset Filter</button>
            @endrbac
          </div>
          <div class="grid grid-cols-1 sm:flex sm:items-center gap-2">
            @rbac('btn.manage.doctor.import')
            <button type="button" data-rbac="btn.manage.doctor.import" onclick="openManageImportModal('doctor')" class="px-3 py-2 rounded-xl bg-white border border-slate-200 hover:bg-slate-50 text-slate-700 text-xs font-bold transition flex items-center justify-center gap-1.5 shadow-2xs cursor-pointer rbac-operational" title="Import Data Dokter dari File Excel">
              <span class="material-symbols-outlined text-emerald-600 text-base">upload_file</span>
              <span>Import</span>
            </button>
            @endrbac
            @rbac('btn.manage.doctor.export')
            <button type="button" data-rbac="btn.manage.doctor.export" onclick="exportManageTabExcel('doctor')" class="px-3 py-2 rounded-xl bg-emerald-50 hover:bg-emerald-100 text-emerald-800 border border-emerald-200 text-xs font-bold transition flex items-center justify-center gap-1.5 shadow-2xs cursor-pointer" title="Export Data Dokter ke File Excel (.xlsx)">
              <span class="material-symbols-outlined text-emerald-700 text-base">file_download</span>
              <span>Export</span>
            </button>
            @endrbac
            @rbac('btn.manage.doctor.create')
            <button type="button" data-rbac="btn.manage.doctor.create" onclick="openActiveAddModal()" class="px-3.5 py-2 rounded-xl bg-[#16b3ac] hover:bg-[#129993] text-white text-xs font-extrabold shadow-xs transition flex items-center justify-center gap-1.5 rbac-operational">
              <span class="material-symbols-outlined text-sm">person_add</span>
              <span>Tambah Dokter</span>
            </button>
            @endrbac
          </div>
        </div>
      </div>

      <!-- Table (Persis Format doctors.html) -->
      <div class="rounded-2xl bg-white border border-slate-200/90 shadow-2xs overflow-hidden">
        <div class="hidden md:block overflow-x-auto">
          <table class="w-full text-left text-xs">
            <thead class="bg-slate-50 border-b border-slate-200 text-slate-500 font-extrabold uppercase text-[10px]">
              <tr>
                <th class="py-3 px-3" scope="col">Nama Dokter &amp; STR</th>
                <th class="py-3 px-3" scope="col">Kontak &amp; LMS</th>
                <th class="py-3 px-3" scope="col">Wilayah &amp; RS Jejaring</th>
                <th class="py-3 px-3" scope="col">PIC Admin</th>
                <th class="py-3 px-3" scope="col">Periode SKP</th>
                <th class="py-3 px-2.5 text-center" scope="col">Status</th>
                <th class="py-3 px-2.5 text-center" scope="col">Aksi</th>
              </tr>
            </thead>
            <tbody id="manageDoctorTableBody" class="divide-y divide-slate-100 font-medium">
              <!-- Rendered dynamically -->
            </tbody>
          </table>
        </div>

        <!-- Mobile Touch Cards (< md) -->
        <div id="manageDoctorMobileCards" class="md:hidden space-y-3 p-3 sm:p-4">
          <!-- Rendered dynamically for mobile -->
        </div>

        <!-- MedCred Pagination Footer -->
        <div id="manageDoctorPagination" class="px-4 py-3.5 bg-slate-50/80 border-t border-slate-200/80 flex flex-col sm:flex-row items-center justify-between gap-3 text-xs"></div>
      </div>
    </div>

    <!-- ========================================== -->
    <!-- PANE 2: INSTITUTION (RS JEJARING)          -->
    <!-- ========================================== -->
    <div id="pane-institution" class="hidden space-y-4">
      <!-- Toolbar Filters -->
      <div class="p-4 sm:p-5 rounded-2xl bg-white border border-slate-200/90 shadow-2xs space-y-4">
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
          <div>
            <label for="searchManageInstInput" class="block font-bold text-slate-700 mb-1 text-xs">Cari Rumah Sakit / Klinik / Alamat</label>
            <div class="relative flex items-center">
              <span class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 text-lg pointer-events-none">search</span>
              <input id="searchManageInstInput" onkeyup="filterManageInstTable()" type="text" placeholder="Ketik nama rumah sakit..." class="w-full pl-9 pr-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs font-semibold focus:outline-none focus:ring-1 focus:ring-emerald-700" />
            </div>
          </div>

          <div>
            <label for="manageInstProvFilter" class="block font-bold text-slate-700 mb-1 text-xs">Cabang POGI</label>
            <select id="manageInstProvFilter" onchange="filterManageInstTable()" class="w-full py-2 px-3 bg-slate-50 border border-slate-200 rounded-xl text-xs font-semibold text-slate-800">
              <option value="ALL">Semua Cabang</option>
              @foreach($filterBranches ?? $branches ?? [] as $b)
                <option value="{{ $b->branch_name }}">{{ $b->branch_name }}</option>
              @endforeach
            </select>
          </div>

          <div>
            <label for="manageInstTypeFilter" class="block font-bold text-slate-700 mb-1 text-xs">Tipe Faskes</label>
            <select id="manageInstTypeFilter" onchange="filterManageInstTable()" class="w-full py-2 px-3 bg-slate-50 border border-slate-200 rounded-xl text-xs font-semibold text-slate-800">
              <option value="ALL">Semua Tipe Faskes</option>
              @php
                $instTypeOptions = $institutionTypes ?? ['RSUD', 'RSUP', 'RS Swasta', 'RS Jejaring', 'Klinik Utama', 'Klinik Pratama', 'Puskesmas'];
              @endphp
              @foreach($instTypeOptions as $t)
                <option value="{{ $t }}">{{ $t }}</option>
              @endforeach
            </select>
          </div>
        </div>

        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pt-3 border-t border-slate-100 text-xs text-slate-500">
          <div class="flex items-center">
            @rbac('btn.manage.reset_filter')
            <button type="button" data-rbac="btn.manage.reset_filter" onclick="resetManageInstFilters()" class="text-[#16b3ac] font-bold hover:underline">Reset Filter</button>
            @endrbac
          </div>
          <div class="grid grid-cols-1 sm:flex sm:items-center gap-2">
            @rbac('btn.manage.institution.import')
            <button type="button" data-rbac="btn.manage.institution.import" onclick="openManageImportModal('institution')" class="px-3 py-2 rounded-xl bg-white border border-slate-200 hover:bg-slate-50 text-slate-700 text-xs font-bold transition flex items-center justify-center gap-1.5 shadow-2xs cursor-pointer rbac-operational" title="Import Data RS / Faskes dari File Excel">
              <span class="material-symbols-outlined text-emerald-600 text-base">upload_file</span>
              <span>Import</span>
            </button>
            @endrbac
            @rbac('btn.manage.institution.export')
            <button type="button" data-rbac="btn.manage.institution.export" onclick="exportManageTabExcel('institution')" class="px-3 py-2 rounded-xl bg-emerald-50 hover:bg-emerald-100 text-emerald-800 border border-emerald-200 text-xs font-bold transition flex items-center justify-center gap-1.5 shadow-2xs cursor-pointer" title="Export Data RS / Faskes ke File Excel (.xlsx)">
              <span class="material-symbols-outlined text-emerald-700 text-base">file_download</span>
              <span>Export</span>
            </button>
            @endrbac
            @rbac('btn.manage.institution.create')
            <button type="button" data-rbac="btn.manage.institution.create" onclick="openActiveAddModal()" class="px-3.5 py-2 rounded-xl bg-[#16b3ac] hover:bg-[#129993] text-white text-xs font-extrabold shadow-xs transition flex items-center justify-center gap-1.5 rbac-operational">
              <span class="material-symbols-outlined text-sm">domain_add</span>
              <span>Tambah Institusi</span>
            </button>
            @endrbac
          </div>
        </div>
      </div>

      <!-- Table -->
      <div class="rounded-2xl bg-white border border-slate-200/90 shadow-2xs overflow-hidden">
        <div class="hidden md:block overflow-x-auto">
          <table class="w-full text-left text-xs">
            <thead class="bg-slate-50 border-b border-slate-200 text-slate-500 font-extrabold uppercase text-[10px]">
              <tr>
                <th class="py-3 px-3" scope="col">Rumah Sakit &amp; Faskes</th>
                <th class="py-3 px-2.5" scope="col">Tipe &amp; Kelas</th>
                <th class="py-3 px-2.5" scope="col">Provinsi &amp; Kota</th>
                <th class="py-3 px-2.5 text-center" scope="col">Dokter</th>
                <th class="py-3 px-2.5 text-center" scope="col">Status</th>
                <th class="py-3 px-2.5" scope="col">Diperbarui</th>
                <th class="py-3 px-2.5 text-center" scope="col">Aksi</th>
              </tr>
            </thead>
            <tbody id="manageInstTableBody" class="divide-y divide-slate-100 font-medium">
              <!-- Rendered dynamically -->
            </tbody>
          </table>
        </div>

        <!-- Mobile Touch Cards (< md) -->
        <div id="manageInstMobileCards" class="md:hidden space-y-3 p-4">
          <!-- Rendered dynamically for mobile -->
        </div>

        <!-- MedCred Pagination Footer -->
        <div id="manageInstPagination" class="px-4 py-3.5 bg-slate-50/80 border-t border-slate-200/80 flex flex-col sm:flex-row items-center justify-between gap-3 text-xs"></div>
      </div>
    </div>

    <!-- ========================================== -->
    <!-- PANE: MASTER CABANG POGI                   -->
    <!-- ========================================== -->
    <div id="pane-branch" class="hidden space-y-4">
      <div class="p-4 sm:p-5 rounded-2xl bg-white border border-slate-200/90 shadow-2xs space-y-4">
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
          <div class="sm:col-span-2">
            <label for="searchManageBranchInput" class="block font-bold text-slate-700 mb-1 text-xs">Cari Cabang POGI / Ketua / Kontak</label>
            <div class="relative flex items-center">
              <span class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 text-lg pointer-events-none">search</span>
              <input id="searchManageBranchInput" onkeyup="filterManageBranchTable()" type="text" placeholder="Ketik nama cabang, kode POGI, nama ketua, email..." class="w-full pl-9 pr-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs font-semibold focus:outline-none focus:ring-1 focus:ring-emerald-700" />
            </div>
          </div>
          <div class="flex items-end gap-2">
            @rbac('btn.manage.reset_filter')
            <button type="button" data-rbac="btn.manage.reset_filter" onclick="resetManageBranchFilters()" class="px-3.5 py-2 rounded-xl text-slate-500 hover:text-[#16b3ac] hover:bg-emerald-50 font-bold text-xs flex items-center gap-1 transition cursor-pointer">
              <span class="material-symbols-outlined text-sm">filter_alt_off</span>
              <span>Reset</span>
            </button>
            @endrbac
            @rbac('btn.manage.branch.create')
            <button type="button" data-rbac="btn.manage.branch.create" onclick="openAddModal()" class="ml-auto px-3.5 py-2 rounded-xl bg-[#16b3ac] hover:bg-[#129993] text-white font-extrabold text-xs shadow-xs transition flex items-center gap-1.5 cursor-pointer">
              <span class="material-symbols-outlined text-sm">add_location_alt</span>
              <span>Tambah Cabang</span>
            </button>
            @endrbac
          </div>
        </div>
      </div>

      <div class="rounded-2xl bg-white border border-slate-200/90 shadow-2xs overflow-hidden">
        <div class="hidden md:block overflow-x-auto">
          <table class="w-full text-left text-xs">
            <thead class="bg-slate-50 border-b border-slate-200 text-slate-500 font-bold uppercase text-[10px]">
              <tr>
                <th class="py-3 px-3 w-10 text-center" scope="col">#</th>
                <th class="py-3 px-3" scope="col">Cabang POGI &amp; Kode</th>
                <th class="py-3 px-3" scope="col">Ketua / Pengurus</th>
                <th class="py-3 px-3" scope="col">Kontak Sekretariat</th>
                <th class="py-3 px-3" scope="col">Koordinat Peta</th>
                <th class="py-3 px-3 text-center" scope="col">Dokter / RS</th>
                <th class="py-3 px-3 text-center" scope="col">Aksi</th>
              </tr>
            </thead>
            <tbody id="manageBranchTableBody" class="divide-y divide-slate-100 font-medium"></tbody>
          </table>
        </div>
        <div id="manageBranchMobileCards" class="md:hidden space-y-3 p-4"></div>
        <div id="manageBranchPagination" class="px-4 py-3.5 bg-slate-50/80 border-t border-slate-200/80 flex flex-col sm:flex-row items-center justify-between gap-3 text-xs"></div>
      </div>
    </div>

    <!-- ========================================== -->
    <!-- PANE 3: SKP EVENT MASTER                   -->
    <!-- ========================================== -->
    <div id="pane-event" class="hidden space-y-4">
      <!-- Toolbar Filters -->
      <div class="p-4 sm:p-5 rounded-2xl bg-white border border-slate-200/90 shadow-2xs space-y-4">
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
          <div>
            <label for="searchManageEventInput" class="block font-bold text-slate-700 mb-1 text-xs">Cari Event / Topik Ilmiah</label>
            <div class="relative flex items-center">
              <span class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 text-lg pointer-events-none">search</span>
              <input id="searchManageEventInput" onkeyup="filterManageEventTable()" type="text" placeholder="Ketik nama workshop, PIT..." class="w-full pl-9 pr-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs font-semibold focus:outline-none focus:ring-1 focus:ring-emerald-700" />
            </div>
          </div>

          <div>
            <label for="manageEventTypeFilter" class="block font-bold text-slate-700 mb-1 text-xs">Subbidang / Ranah SKP</label>
            <select id="manageEventTypeFilter" onchange="filterManageEventTable()" class="w-full py-2 px-3 bg-slate-50 border border-slate-200 rounded-xl text-xs font-semibold text-slate-800">
              <option value="ALL">Semua Ranah (3 Subbidang)</option>
              <option value="Pembelajaran">3. Pembelajaran (Ilmiah/Workshop)</option>
              <option value="Pengabdian">2. Pengabdian (Baksos/Penyuluhan)</option>
              <option value="Pelayanan">1. Pelayanan (Praktik Klinis)</option>
            </select>
          </div>

          <div>
            <label for="manageEventStatusFilter" class="block font-bold text-slate-700 mb-1 text-xs">Status Event</label>
            <select id="manageEventStatusFilter" onchange="filterManageEventTable()" class="w-full py-2 px-3 bg-slate-50 border border-slate-200 rounded-xl text-xs font-semibold text-slate-800">
              <option value="ALL">Semua Status</option>
              <option value="Dibuka">Dibuka (Pendaftaran Aktif)</option>
              <option value="Selesai">Selesai (Kredit Ditutup)</option>
            </select>
          </div>
        </div>

        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 text-xs pt-1 border-t border-slate-100 text-slate-500">
          <div class="flex items-center">
            @rbac('btn.manage.reset_filter')
            <button type="button" data-rbac="btn.manage.reset_filter" onclick="resetManageEventFilters()" class="text-[#16b3ac] font-bold hover:underline">Reset Filter</button>
            @endrbac
          </div>
          <div class="grid grid-cols-1 sm:flex items-center gap-2 w-full sm:w-auto">
            @rbac('btn.manage.event.import')
            <button type="button" data-rbac="btn.manage.event.import" onclick="openManageImportModal('event')" class="px-3 py-1.5 rounded-xl bg-white border border-slate-200 hover:bg-slate-50 text-slate-700 text-xs font-bold transition flex items-center justify-center gap-1.5 shadow-2xs cursor-pointer rbac-operational" title="Import Data Event SKP dari File Excel">
              <span class="material-symbols-outlined text-emerald-600 text-base">upload_file</span>
              <span>Import</span>
            </button>
            @endrbac
            @rbac('btn.manage.event.export')
            <button type="button" data-rbac="btn.manage.event.export" onclick="exportManageTabExcel('event')" class="px-3 py-1.5 rounded-xl bg-emerald-50 hover:bg-emerald-100 text-emerald-800 border border-emerald-200 text-xs font-bold transition flex items-center justify-center gap-1.5 shadow-2xs cursor-pointer" title="Export Data Event SKP ke File Excel (.xlsx)">
              <span class="material-symbols-outlined text-emerald-700 text-base">file_download</span>
              <span>Export</span>
            </button>
            @endrbac
            @rbac('btn.manage.event.create')
            <button type="button" data-rbac="btn.manage.event.create" onclick="openActiveAddModal()" class="px-3.5 py-1.5 rounded-xl bg-[#16b3ac] hover:bg-[#129993] text-white text-xs font-extrabold shadow-xs transition flex items-center justify-center gap-1.5 rbac-operational">
              <span class="material-symbols-outlined text-sm">add_circle</span>
              <span>Tambah Event SKP</span>
            </button>
            @endrbac
          </div>
        </div>
      </div>

      <!-- Table -->
      <div class="rounded-2xl bg-white border border-slate-200/90 shadow-2xs overflow-hidden">
        <div class="hidden md:block overflow-x-auto">
          <table class="w-full text-left text-xs">
            <thead class="bg-slate-50 border-b border-slate-200 text-slate-500 font-extrabold uppercase text-[10px]">
              <tr>
                <th class="py-3 px-3" scope="col">Event &amp; Kegiatan Ilmiah</th>
                <th class="py-3 px-2.5" scope="col">Jadwal</th>
                <th class="py-3 px-2.5 text-center" scope="col">Ranah</th>
                <th class="py-3 px-2.5 text-center" scope="col">SKP</th>
                <th class="py-3 px-2.5 text-center" scope="col">Peserta</th>
                <th class="py-3 px-2.5 text-center" scope="col">Status</th>
                <th class="py-3 px-2.5 text-center" scope="col">Aksi</th>
              </tr>
            </thead>
            <tbody id="manageEventTableBody" class="divide-y divide-slate-100 font-medium">
              <!-- Rendered dynamically -->
            </tbody>
          </table>
        </div>

        <!-- Mobile Touch Cards (< md) -->
        <div id="manageEventMobileCards" class="md:hidden space-y-3 p-4">
          <!-- Rendered dynamically for mobile -->
        </div>

        <!-- MedCred Pagination Footer -->
        <div id="manageEventPagination" class="px-4 py-3.5 bg-slate-50/80 border-t border-slate-200/80 flex flex-col sm:flex-row items-center justify-between gap-3 text-xs"></div>
      </div>
    </div>

    <!-- ========================================== -->
    <!-- PANE 4: EVENT CATEGORY                     -->
    <!-- ========================================== -->
    <div id="pane-category" class="hidden space-y-4">
      <!-- Toolbar Filters -->
      <div class="p-4 sm:p-5 rounded-2xl bg-white border border-slate-200/90 shadow-2xs space-y-4">
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
          <div>
            <label for="searchManageCatInput" class="block font-bold text-slate-700 mb-1 text-xs">Cari Kategori Kegiatan</label>
            <div class="relative flex items-center">
              <span class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 text-lg pointer-events-none">search</span>
              <input id="searchManageCatInput" onkeyup="filterManageCatTable()" type="text" placeholder="Ketik nama kategori..." class="w-full pl-9 pr-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs font-semibold focus:outline-none focus:ring-1 focus:ring-emerald-700" />
            </div>
          </div>

          <div>
            <label for="manageCatTypeFilter" class="block font-bold text-slate-700 mb-1 text-xs">Ranah SKP Acuan</label>
            <select id="manageCatTypeFilter" onchange="filterManageCatTable()" class="w-full py-2 px-3 bg-slate-50 border border-slate-200 rounded-xl text-xs font-semibold text-slate-800">
              <option value="ALL">Semua Ranah</option>
              <option value="Pembelajaran">Pembelajaran</option>
              <option value="Pengabdian">Pengabdian</option>
              <option value="Pelayanan">Pelayanan</option>
            </select>
          </div>

          <div>
            <label for="manageCatStatusFilter" class="block font-bold text-slate-700 mb-1 text-xs">Status Kategori</label>
            <select id="manageCatStatusFilter" onchange="filterManageCatTable()" class="w-full py-2 px-3 bg-slate-50 border border-slate-200 rounded-xl text-xs font-semibold text-slate-800">
              <option value="ALL">Semua Status</option>
              <option value="ACTIVE">ACTIVE</option>
              <option value="INACTIVE">INACTIVE</option>
            </select>
          </div>
        </div>

        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 text-xs pt-1 border-t border-slate-100 text-slate-500">
          <div class="flex items-center">
            @rbac('btn.manage.reset_filter')
            <button type="button" data-rbac="btn.manage.reset_filter" onclick="resetManageCatFilters()" class="text-[#16b3ac] font-bold hover:underline">Reset Filter</button>
            @endrbac
          </div>
          <div class="grid grid-cols-1 sm:flex items-center gap-2 w-full sm:w-auto">
            @rbac('btn.manage.category.import')
            <button type="button" data-rbac="btn.manage.category.import" onclick="openManageImportModal('category')" class="px-3 py-1.5 rounded-xl bg-white border border-slate-200 hover:bg-slate-50 text-slate-700 text-xs font-bold transition flex items-center justify-center gap-1.5 shadow-2xs cursor-pointer rbac-operational" title="Import Data Kategori dari File Excel">
              <span class="material-symbols-outlined text-emerald-600 text-base">upload_file</span>
              <span>Import</span>
            </button>
            @endrbac
            @rbac('btn.manage.category.export')
            <button type="button" data-rbac="btn.manage.category.export" onclick="exportManageTabExcel('category')" class="px-3 py-1.5 rounded-xl bg-emerald-50 hover:bg-emerald-100 text-emerald-800 border border-emerald-200 text-xs font-bold transition flex items-center justify-center gap-1.5 shadow-2xs cursor-pointer" title="Export Data Kategori ke File Excel (.xlsx)">
              <span class="material-symbols-outlined text-emerald-700 text-base">file_download</span>
              <span>Export</span>
            </button>
            @endrbac
            @rbac('btn.manage.category.create')
            <button type="button" data-rbac="btn.manage.category.create" onclick="openActiveAddModal()" class="px-3.5 py-1.5 rounded-xl bg-[#16b3ac] hover:bg-[#129993] text-white text-xs font-extrabold shadow-xs transition flex items-center justify-center gap-1.5 rbac-operational">
              <span class="material-symbols-outlined text-sm">category</span>
              <span>Tambah Kategori</span>
            </button>
            @endrbac
          </div>
        </div>
      </div>

      <!-- Table -->
      <div class="rounded-2xl bg-white border border-slate-200/90 shadow-2xs overflow-hidden">
        <div class="hidden md:block overflow-x-auto">
          <table class="w-full text-left text-xs">
            <thead class="bg-slate-50 border-b border-slate-200 text-slate-500 font-extrabold uppercase text-[10px]">
              <tr>
                <th class="py-3 px-3" scope="col">Kategori Kegiatan SKP</th>
                <th class="py-3 px-2.5 text-center" scope="col">Ranah</th>
                <th class="py-3 px-2.5 text-center" scope="col">Standar SKP</th>
                <th class="py-3 px-2.5" scope="col">Keterangan</th>
                <th class="py-3 px-2.5 text-center" scope="col">Status</th>
                <th class="py-3 px-2.5 text-center" scope="col">Aksi</th>
              </tr>
            </thead>
            <tbody id="manageCatTableBody" class="divide-y divide-slate-100 font-medium">
              <!-- Rendered dynamically -->
            </tbody>
          </table>
        </div>

        <!-- Mobile Touch Cards (< md) -->
        <div id="manageCatMobileCards" class="md:hidden space-y-3 p-4">
          <!-- Rendered dynamically for mobile -->
        </div>

        <!-- MedCred Pagination Footer -->
        <div id="manageCatPagination" class="px-4 py-3.5 bg-slate-50/80 border-t border-slate-200/80 flex flex-col sm:flex-row items-center justify-between gap-3 text-xs"></div>
      </div>
    </div>

    <!-- ========================================== -->
    <!-- PANE 5: USER & HAK AKSES                   -->
    <!-- ========================================== -->
    <div id="pane-user" class="hidden space-y-4">
      <!-- Toolbar Filters -->
      <div class="p-4 sm:p-5 rounded-2xl bg-white border border-slate-200/90 shadow-2xs space-y-4">
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
          <div>
            <label for="searchManageUserInput" class="block font-bold text-slate-700 mb-1 text-xs">Cari Pengguna / Email</label>
            <div class="relative flex items-center">
              <span class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 text-lg pointer-events-none">search</span>
              <input id="searchManageUserInput" onkeyup="filterManageUserTable()" type="text" placeholder="Ketik nama admin atau email..." class="w-full pl-9 pr-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs font-semibold focus:outline-none focus:ring-1 focus:ring-emerald-700" />
            </div>
          </div>

          <div>
            <label for="manageUserRoleFilter" class="block font-bold text-slate-700 mb-1 text-xs">Peran / Hak Akses</label>
            <select id="manageUserRoleFilter" onchange="filterManageUserTable()" class="w-full py-2 px-3 bg-slate-50 border border-slate-200 rounded-xl text-xs font-semibold text-slate-800">
              <option value="ALL">Semua Role (5 Role)</option>
              <option value="Super Admin">Super Admin</option>
              <option value="Admin Pusat">Admin Pusat</option>
              <option value="Admin POGI">Admin POGI</option>
              <option value="Admin Cabang">Admin Cabang</option>
              <option value="User/Dokter">User/Dokter</option>
            </select>
          </div>

          <div>
            <label for="manageUserStatusFilter" class="block font-bold text-slate-700 mb-1 text-xs">Status Akun</label>
            <select id="manageUserStatusFilter" onchange="filterManageUserTable()" class="w-full py-2 px-3 bg-slate-50 border border-slate-200 rounded-xl text-xs font-semibold text-slate-800">
              <option value="ALL">Semua Status</option>
              <option value="ACTIVE">ACTIVE</option>
              <option value="INACTIVE">INACTIVE</option>
              <option value="BLOCK">BLOCK</option>
            </select>
          </div>
        </div>

        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 text-xs pt-1 border-t border-slate-100 text-slate-500">
          <div class="flex items-center">
            @rbac('btn.manage.reset_filter')
            <button type="button" data-rbac="btn.manage.reset_filter" onclick="resetManageUserFilters()" class="text-[#16b3ac] font-bold hover:underline">Reset Filter</button>
            @endrbac
          </div>
          <div class="flex items-center gap-2 w-full sm:w-auto">
            @if(!empty($canManageTabPerms['user']['create']))
            <button type="button" data-rbac="btn.manage.user.create" onclick="openActiveAddModal()" class="w-full sm:w-auto px-3.5 py-1.5 rounded-xl bg-[#16b3ac] hover:bg-[#129993] text-white text-xs font-extrabold shadow-xs transition flex items-center justify-center gap-1.5 rbac-operational">
              <span class="material-symbols-outlined text-sm">manage_accounts</span>
              <span>Tambah Pengguna</span>
            </button>
            @else
            <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-slate-50 border border-slate-200 text-slate-500 text-xs font-semibold">
              <span class="material-symbols-outlined text-sm">visibility</span>
              <span>Mode Hanya-Lihat</span>
            </span>
            @endif
          </div>
        </div>
      </div>

      <!-- Table -->
      <div class="rounded-2xl bg-white border border-slate-200/90 shadow-2xs overflow-hidden">
        <div class="hidden md:block overflow-x-auto">
          <table class="w-full text-left text-xs whitespace-nowrap min-w-full">
            <thead class="bg-slate-50 border-b border-slate-200 text-slate-500 font-extrabold uppercase text-[10px]">
              <tr>
                <th class="py-3 px-4" scope="col">Pengguna &amp; Email</th>
                <th class="py-3 px-4 text-center" scope="col">Peran / Hak Akses</th>
                <th class="py-3 px-4" scope="col">Wilayah Penugasan</th>
                <th class="py-3 px-4" scope="col">Terdaftar Sejak</th>
                <th class="py-3 px-4 text-center" scope="col">Status Akun</th>
                <th class="py-3 px-4 text-center" scope="col">Aksi</th>
              </tr>
            </thead>
            <tbody id="manageUserTableBody" class="divide-y divide-slate-100 font-medium">
              <!-- Rendered dynamically -->
            </tbody>
          </table>
        </div>

        <!-- Mobile Touch Cards (< md) -->
        <div id="manageUserMobileCards" class="md:hidden space-y-3 p-4">
          <!-- Rendered dynamically for mobile -->
        </div>

        <!-- MedCred Pagination Footer -->
        <div id="manageUserPagination" class="px-4 py-3.5 bg-slate-50/80 border-t border-slate-200/80 flex flex-col sm:flex-row items-center justify-between gap-3 text-xs"></div>
      </div>
    </div>

    <!-- ========================================== -->
    <!-- PANE 6: SKP REGULATION & PERCENTAGE SETTINGS -->
    <!-- ========================================== -->
    <div id="pane-settings" class="hidden space-y-4">
      <div class="p-5 sm:p-6 rounded-2xl bg-white border border-slate-200/90 shadow-2xs space-y-5">
        
        <!-- Header Info -->
        <div class="flex flex-col sm:flex-row sm:items-center justify-between pb-4 border-b border-slate-100 gap-3">
          <div>
            <div class="flex items-center gap-2 flex-wrap">
              <h3 class="text-base font-black text-slate-900">Konfigurasi Standar Regulasi &amp; Persentase SKP</h3>
              <a href="{{ \App\Models\SkpRegulationSetting::KMK_2026_PDF_URL }}" target="_blank" rel="noopener noreferrer"
                title="Buka dokumen resmi KMK 2026 (PDF) di tab baru"
                class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-emerald-50 hover:bg-emerald-100 text-emerald-800 border border-emerald-200 text-[10px] font-extrabold uppercase tracking-wider transition">
                <span class="w-1.5 h-1.5 rounded-full bg-[#16b3ac] animate-pulse"></span>
                <span>Regulasi Aktif: KMK 1111/2026</span>
                <span class="material-symbols-outlined text-[12px] text-[#16b3ac]">open_in_new</span>
              </a>
            </div>
            <p class="text-xs text-slate-500 mt-1 leading-relaxed">
              Komposisi pemenuhan kecukupan SKP khusus <strong class="text-slate-700">Dokter dan Dokter Spesialis</strong> (3 ranah wajib tanpa komposisi bebas) sesuai Tabel 1 <a href="{{ \App\Models\SkpRegulationSetting::KMK_2026_PDF_URL }}" target="_blank" rel="noopener noreferrer" class="font-bold text-[#16b3ac] hover:underline">Keputusan Menteri Kesehatan RI Nomor HK.01.07/MENKES/1111/2026</a>.
            </p>
          </div>
          @rbac('btn.manage.settings_reset')
          <button type="button" data-rbac="btn.manage.settings_reset" onclick="resetSkpSettingsToDefault()" class="px-3.5 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold transition flex items-center justify-center gap-1.5 shadow-2xs cursor-pointer shrink-0">
            <span class="material-symbols-outlined text-sm">restart_alt</span>
            <span>Reset Standar Dokter Spesialis</span>
          </button>
          @endrbac
        </div>

        <form id="skpSettingsForm" onsubmit="saveSkpRegulationSettings(event)" class="space-y-6">
          @csrf

          <!-- STANDAR BAKU KMK 1111/2026: KHUSUS DOKTER DAN DOKTER SPESIALIS -->
          <div class="space-y-2.5">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-1">
              <span class="block text-xs font-black text-slate-800 uppercase tracking-wider flex items-center gap-1.5">
                <span class="material-symbols-outlined text-sm text-[#16b3ac]">verified</span>
                <span>Tabel 1 — Komposisi Pemenuhan Kecukupan SKP (Dokter &amp; Dokter Spesialis)</span>
              </span>
              <span class="text-[11px] text-slate-500 font-medium">Acuan baku PP POGI sesuai lampiran KMK No. HK.01.07/MENKES/1111/2026:</span>
            </div>

            <div id="cardPresetSpesialis" role="button" tabindex="0" onkeydown="if(event.key==='Enter'||event.key===' '){event.preventDefault();applySkpPreset('spesialis');}" onclick="applySkpPreset('spesialis')"
              class="p-4 rounded-2xl border-2 border-[#16b3ac] ring-2 ring-[#16b3ac]/15 bg-teal-50/35 transition-[transform,box-shadow,border-color,background-color,color] duration-200 cursor-pointer relative shadow-xs space-y-3">
              <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-2.5">
                <div class="flex items-start gap-2.5 min-w-0 flex-1">
                  <div class="w-9 h-9 rounded-xl bg-teal-100 text-[#16b3ac] flex items-center justify-center font-bold shrink-0">
                    <span class="material-symbols-outlined text-lg">stethoscope</span>
                  </div>
                  <div class="min-w-0 flex-1 space-y-0.5">
                    <h4 class="font-black text-xs text-slate-900">Dokter dan Dokter Spesialis (Standar PP POGI)</h4>
                    <p class="text-[11px] text-slate-600 font-medium leading-relaxed">Target Total: <strong class="text-slate-800">160 SKP / 5 Tahun</strong> &bull; Komposisi Pembelajaran/Pelayanan/Pengabdian Bebas: <strong class="text-rose-600">Tidak Ada</strong></p>
                  </div>
                </div>
                <span id="badgeActiveSpesialis" class="self-start px-2.5 py-0.5 rounded-full text-[10px] font-black bg-[#16b3ac] text-white whitespace-nowrap shrink-0">
                  ✓ Standar Aktif
                </span>
              </div>
              <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-2.5 pt-2 border-t border-teal-200/60 text-center">
                <div class="p-2 rounded-xl bg-emerald-50 border border-emerald-200/80">
                  <div class="text-[10px] text-emerald-700 font-bold uppercase tracking-wide">Pembelajaran</div>
                  <div class="text-xs font-black text-emerald-950 mt-0.5">20% – 40%</div>
                  <div class="text-[10px] text-emerald-700 font-semibold">32 – 64 SKP</div>
                </div>
                <div class="p-2 rounded-xl bg-sky-50 border border-sky-200/80">
                  <div class="text-[10px] text-sky-700 font-bold uppercase tracking-wide">Pelayanan</div>
                  <div class="text-xs font-black text-sky-950 mt-0.5">60% – 80%</div>
                  <div class="text-[10px] text-sky-700 font-semibold">96 – 128 SKP</div>
                </div>
                <div class="p-2 rounded-xl bg-amber-50 border border-amber-200/80">
                  <div class="text-[10px] text-amber-700 font-bold uppercase tracking-wide">Pengabdian</div>
                  <div class="text-xs font-black text-amber-950 mt-0.5">2% – 10%</div>
                  <div class="text-[10px] text-amber-700 font-semibold">3,2 – 16 SKP</div>
                </div>
                <div class="p-2 rounded-xl bg-slate-100 border border-slate-200">
                  <div class="text-[10px] text-slate-600 font-bold uppercase tracking-wide">Pembelajaran / Pelayanan / Pengabdian</div>
                  <div class="text-xs font-black text-rose-700 mt-0.5">Tidak Ada</div>
                  <div class="text-[10px] text-slate-500 font-semibold">Tanpa Poin Bebas</div>
                </div>
              </div>
            </div>
          </div>

          <!-- Row 1: Nama Regulasi, Durasi Siklus & Target Total SKP -->
          <div class="grid grid-cols-1 sm:grid-cols-4 gap-4">
            <div class="sm:col-span-2 space-y-1.5">
              <label for="settingRegulationName" class="block text-xs font-extrabold text-slate-700">Nama Acuan Regulasi Resmi Kemenkes</label>
              <input type="text" id="settingRegulationName" name="regulation_name" required value="{{ $skpSettings->regulation_name ?? 'KMK No. HK.01.07/MENKES/1111/2026' }}" class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs font-bold text-slate-900 focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#16b3ac]" />
              <p class="text-[10px] text-slate-400">Dicantumkan pada sertifikat, laporan penagihan, dan missing document detector.</p>
            </div>
            <div class="space-y-1.5">
              <label for="settingCycleYears" class="block text-xs font-extrabold text-slate-700">Durasi Siklus (Tahun)</label>
              <div class="relative">
                <input type="number" step="1" min="1" max="10" id="settingCycleYears" name="cycle_years" required value="{{ $skpSettings->cycle_years ?? 5 }}" oninput="calcSkpSettings()" class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs font-black text-slate-900 focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#16b3ac]" />
                <span class="absolute right-3 top-1/2 -translate-y-1/2 text-xs font-bold text-slate-400">Thn</span>
              </div>
              <p class="text-[10px] text-slate-400">Default periode resertifikasi SIP: 5 tahun.</p>
            </div>
            <div class="space-y-1.5">
              <label for="settingTargetTotal" class="block text-xs font-extrabold text-slate-700">Target Total SKP Siklus</label>
              <div class="relative">
                <input type="number" step="0.1" id="settingTargetTotal" name="target_total_credits" required value="{{ $skpSettings->target_total_credits ?? 160 }}" oninput="calcSkpSettings()" class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs font-black text-slate-900 focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#16b3ac]" />
                <span class="absolute right-3 top-1/2 -translate-y-1/2 text-xs font-bold text-slate-400">SKP</span>
              </div>
              <p class="text-[10px] text-slate-400">Standar POGI: 160 SKP (32 SKP/tahun).</p>
            </div>
          </div>

          <!-- 3 RANAH PENILAIAN CARDS GRID -->
          <div>
            <h4 class="text-xs font-extrabold text-slate-800 uppercase tracking-wider mb-3 flex items-center gap-2">
              <span class="w-2 h-2 rounded-full bg-[#16b3ac]"></span>
              <span>Ambang Batas Minimal &amp; Plafon 3 Ranah Wajib</span>
            </h4>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
              <!-- Ranah 1: Pembelajaran -->
              <div class="p-4 rounded-2xl bg-emerald-50/60 border border-emerald-100 space-y-3">
                <div class="flex items-center gap-2.5">
                  <div class="w-9 h-9 rounded-xl bg-emerald-100 text-emerald-800 flex items-center justify-center font-bold shrink-0">
                    <span class="material-symbols-outlined text-lg">school</span>
                  </div>
                  <div>
                    <h5 class="font-black text-xs text-emerald-950">1. Ranah Pembelajaran (20%–40%)</h5>
                    <div class="text-[10px] text-emerald-700 font-semibold">Simposium PIT, workshop USG, webinar</div>
                  </div>
                </div>

                <div class="space-y-2 pt-2 border-t border-emerald-100">
                  <div>
                    <label for="settingPctPembelajaran" class="block text-[11px] font-bold text-slate-600 mb-1">Persentase Minimal (%) — Plafon Maks.</label>
                    <div class="grid grid-cols-2 gap-2">
                      <div class="relative">
                        <input type="number" step="0.1" min="0" max="100" id="settingPctPembelajaran" name="pct_pembelajaran" required value="{{ $skpSettings->pct_pembelajaran ?? 20 }}" oninput="calcSkpSettings()" class="w-full px-3 py-2 bg-white border border-emerald-200 rounded-xl text-xs font-black text-slate-900 focus:outline-none focus:ring-2 focus:ring-emerald-500" />
                        <span class="absolute right-2.5 top-1/2 -translate-y-1/2 text-[11px] font-bold text-slate-400">%</span>
                      </div>
                      <div class="relative">
                        <input type="number" step="0.1" min="0" max="100" id="settingMaxPctPembelajaran" name="max_pct_pembelajaran" aria-label="Plafon Maksimal Pembelajaran (%)" value="{{ $skpSettings->max_pct_pembelajaran ?? 40 }}" class="w-full px-3 py-2 bg-white border border-emerald-200 rounded-xl text-xs font-bold text-slate-700 focus:outline-none focus:ring-2 focus:ring-emerald-500" />
                        <span class="absolute right-2 top-1/2 -translate-y-1/2 text-[10px] font-bold text-slate-400">Max%</span>
                      </div>
                    </div>
                  </div>
                  <div>
                    <label for="settingTargetPembelajaran" class="block text-[11px] font-bold text-slate-600 mb-1">Target SKP Minimal (Maks. 64 SKP)</label>
                    <div class="relative">
                      <input type="number" step="0.1" min="0" id="settingTargetPembelajaran" name="target_pembelajaran_credits" required value="{{ $skpSettings->target_pembelajaran_credits ?? 32 }}" class="w-full px-3 py-2 bg-white border border-emerald-200 rounded-xl text-xs font-black text-slate-900 focus:outline-none focus:ring-2 focus:ring-emerald-500" />
                      <span class="absolute right-3 top-1/2 -translate-y-1/2 text-xs font-bold text-slate-400">SKP</span>
                    </div>
                  </div>
                </div>
              </div>

              <!-- Ranah 2: Pelayanan -->
              <div class="p-4 rounded-2xl bg-sky-50/60 border border-sky-100 space-y-3">
                <div class="flex items-center gap-2.5">
                  <div class="w-9 h-9 rounded-xl bg-sky-100 text-sky-800 flex items-center justify-center font-bold shrink-0">
                    <span class="material-symbols-outlined text-lg">medical_services</span>
                  </div>
                  <div>
                    <h5 class="font-black text-xs text-sky-950">2. Ranah Pelayanan (60%–80%)</h5>
                    <div class="text-[10px] text-sky-700 font-semibold">Praktik klinis, IGD PONEK, bedah SC</div>
                  </div>
                </div>

                <div class="space-y-2 pt-2 border-t border-sky-100">
                  <div>
                    <label for="settingPctPelayanan" class="block text-[11px] font-bold text-slate-600 mb-1">Persentase Minimal (%) — Plafon Maks.</label>
                    <div class="grid grid-cols-2 gap-2">
                      <div class="relative">
                        <input type="number" step="0.1" min="0" max="100" id="settingPctPelayanan" name="pct_pelayanan" required value="{{ $skpSettings->pct_pelayanan ?? 60 }}" oninput="calcSkpSettings()" class="w-full px-3 py-2 bg-white border border-sky-200 rounded-xl text-xs font-black text-slate-900 focus:outline-none focus:ring-2 focus:ring-sky-500" />
                        <span class="absolute right-2.5 top-1/2 -translate-y-1/2 text-[11px] font-bold text-slate-400">%</span>
                      </div>
                      <div class="relative">
                        <input type="number" step="0.1" min="0" max="100" id="settingMaxPctPelayanan" name="max_pct_pelayanan" aria-label="Plafon Maksimal Pelayanan (%)" value="{{ $skpSettings->max_pct_pelayanan ?? 80 }}" class="w-full px-3 py-2 bg-white border border-sky-200 rounded-xl text-xs font-bold text-slate-700 focus:outline-none focus:ring-2 focus:ring-sky-500" />
                        <span class="absolute right-2 top-1/2 -translate-y-1/2 text-[10px] font-bold text-slate-400">Max%</span>
                      </div>
                    </div>
                  </div>
                  <div>
                    <label for="settingTargetPelayanan" class="block text-[11px] font-bold text-slate-600 mb-1">Target SKP Minimal (Maks. 128 SKP)</label>
                    <div class="relative">
                      <input type="number" step="0.1" min="0" id="settingTargetPelayanan" name="target_pelayanan_credits" required value="{{ $skpSettings->target_pelayanan_credits ?? 96 }}" class="w-full px-3 py-2 bg-white border border-sky-200 rounded-xl text-xs font-black text-slate-900 focus:outline-none focus:ring-2 focus:ring-sky-500" />
                      <span class="absolute right-3 top-1/2 -translate-y-1/2 text-xs font-bold text-slate-400">SKP</span>
                    </div>
                  </div>
                </div>
              </div>

              <!-- Ranah 3: Pengabdian -->
              <div class="p-4 rounded-2xl bg-amber-50/60 border border-amber-100 space-y-3">
                <div class="flex items-center gap-2.5">
                  <div class="w-9 h-9 rounded-xl bg-amber-100 text-amber-800 flex items-center justify-center font-bold shrink-0">
                    <span class="material-symbols-outlined text-lg">volunteer_activism</span>
                  </div>
                  <div>
                    <h5 class="font-black text-xs text-amber-950">3. Ranah Pengabdian (2%–10%)</h5>
                    <div class="text-[10px] text-amber-700 font-semibold">Baksos serviks, KIA, edukasi KB stunting</div>
                  </div>
                </div>

                <div class="space-y-2 pt-2 border-t border-amber-100">
                  <div>
                    <label for="settingPctPengabdian" class="block text-[11px] font-bold text-slate-600 mb-1">Persentase Minimal (%) — Plafon Maks.</label>
                    <div class="grid grid-cols-2 gap-2">
                      <div class="relative">
                        <input type="number" step="0.1" min="0" max="100" id="settingPctPengabdian" name="pct_pengabdian" required value="{{ $skpSettings->pct_pengabdian ?? 2 }}" oninput="calcSkpSettings()" class="w-full px-3 py-2 bg-white border border-amber-200 rounded-xl text-xs font-black text-slate-900 focus:outline-none focus:ring-2 focus:ring-amber-500" />
                        <span class="absolute right-2.5 top-1/2 -translate-y-1/2 text-[11px] font-bold text-slate-400">%</span>
                      </div>
                      <div class="relative">
                        <input type="number" step="0.1" min="0" max="100" id="settingMaxPctPengabdian" name="max_pct_pengabdian" aria-label="Plafon Maksimal Pengabdian (%)" value="{{ $skpSettings->max_pct_pengabdian ?? 10 }}" class="w-full px-3 py-2 bg-white border border-amber-200 rounded-xl text-xs font-bold text-slate-700 focus:outline-none focus:ring-2 focus:ring-amber-500" />
                        <span class="absolute right-2 top-1/2 -translate-y-1/2 text-[10px] font-bold text-slate-400">Max%</span>
                      </div>
                    </div>
                  </div>
                  <div>
                    <label for="settingTargetPengabdian" class="block text-[11px] font-bold text-slate-600 mb-1">Target SKP Minimal (Maks. 16 SKP)</label>
                    <div class="relative">
                      <input type="number" step="0.1" min="0" id="settingTargetPengabdian" name="target_pengabdian_credits" required value="{{ $skpSettings->target_pengabdian_credits ?? 3.2 }}" class="w-full px-3 py-2 bg-white border border-amber-200 rounded-xl text-xs font-black text-slate-900 focus:outline-none focus:ring-2 focus:ring-amber-500" />
                      <span class="absolute right-3 top-1/2 -translate-y-1/2 text-xs font-bold text-slate-400">SKP</span>
                    </div>
                  </div>
                </div>
              </div>
            </div>
          </div>

          <!-- Live Visual Breakdown Progress -->
          <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200/80 space-y-2 text-xs">
            <div class="flex items-center justify-between font-bold text-slate-700 flex-wrap gap-2">
              <span class="flex items-center gap-1.5">
                <span class="material-symbols-outlined text-sm text-[#16b3ac]">pie_chart</span>
                <span>Distribusi Minimal 3 Ranah Wajib:</span>
              </span>
              <span id="settingsSummaryLabel" class="font-extrabold text-[#16b3ac]">Pembelajaran 20% + Pelayanan 60% + Pengabdian 2% = 82% (131.2 SKP)</span>
            </div>
            <div class="w-full h-3 rounded-full bg-slate-200 overflow-hidden flex">
              <div id="barVisualPembelajaran" class="bg-emerald-500 h-full transition-[transform,box-shadow,border-color,background-color,color] duration-300" style="width: 20%" title="Pembelajaran (20%-40%)"></div>
              <div id="barVisualPelayanan" class="bg-sky-500 h-full transition-[transform,box-shadow,border-color,background-color,color] duration-300" style="width: 60%" title="Pelayanan (60%-80%)"></div>
              <div id="barVisualPengabdian" class="bg-amber-500 h-full transition-[transform,box-shadow,border-color,background-color,color] duration-300" style="width: 2%" title="Pengabdian (2%-10%)"></div>
              <div id="barVisualSisa" class="bg-slate-300 h-full transition-[transform,box-shadow,border-color,background-color,color] duration-300" style="width: 18%" title="Ruang Pemenuhan dalam Plafon Maksimal 3 Ranah (18%)"></div>
            </div>
            <div class="flex items-center justify-between text-[11px] text-slate-500 pt-1 flex-wrap gap-2">
              <span>Komposisi bebas (Pembelajaran/Pelayanan/Pengabdian): <strong>Tidak Ada</strong>. Kekurangan menuju 160 SKP dipenuhi di dalam plafon 3 ranah wajib (Pembelajaran maks. 40%, Pelayanan maks. 80%, Pengabdian maks. 10%).</span>
              <span id="settingsResidualLabel" class="font-bold text-slate-700">Komposisi Bebas: Tidak Ada (Sisa 28.8 SKP dalam 3 ranah)</span>
            </div>
          </div>

          <!-- Description / Catatan Kebijakan -->
          <div class="space-y-1.5">
            <label for="settingDescription" class="block text-xs font-extrabold text-slate-700">Catatan / Keterangan Regulasi</label>
            <textarea id="settingDescription" name="description" rows="2" class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs text-slate-700 focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#16b3ac]">{{ $skpSettings->description ?? 'Standar resmi Kemenkes RI KMK No. HK.01.07/MENKES/1111/2026 (Dokter dan Dokter Spesialis: Pembelajaran 20%-40%, Pelayanan 60%-80%, Pengabdian 2%-10%, Tanpa Komposisi Bebas)' }}</textarea>
          </div>

          <!-- Feedback message box -->
          <div id="settingsFeedbackBox" class="hidden p-3.5 rounded-xl text-xs font-semibold"></div>

          <!-- Submit Buttons -->
          <div class="pt-3 border-t border-slate-100 flex items-center justify-end gap-3">
            @if($canSaveSettings)
            <button type="submit" id="btnSaveSkpSettings" data-rbac="btn.manage.settings_save" class="px-5 py-2.5 rounded-xl bg-[#16b3ac] hover:bg-[#129993] text-white text-xs font-black transition flex items-center gap-2 shadow-md hover:shadow-lg cursor-pointer">
              <span class="material-symbols-outlined text-base">save</span>
              <span>Simpan Perubahan Regulasi</span>
            </button>
            @else
            <span class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-slate-50 border border-slate-200 text-slate-500 text-xs font-semibold">
              <span class="material-symbols-outlined text-sm">visibility</span>
              <span>Mode Hanya-Lihat &bull; Perubahan Regulasi hanya oleh Super Admin</span>
            </span>
            @endif
          </div>
        </form>

      </div>
    </div>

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
    const serverManageMeta = { doctor: null, institution: null, branch: null, event: null, category: null, user: null };
    const serverManageCtrl = { doctor: null, institution: null, branch: null, event: null, category: null, user: null };

    function renderManageTableActions(type, id) {
      const canEdit = canManageTab(type, 'edit');
      const canDelete = canManageTab(type, 'delete');
      if (!canEdit && !canDelete) {
        return '<span class="text-[11px] font-semibold text-slate-400">Hanya-Lihat</span>';
      }
      let html = '<div class="flex items-center justify-center gap-1.5">';
      if (canEdit) {
        html += `<button type="button" data-rbac="btn.manage.${type}.edit" onclick="openManageEditModal('${type}', '${id}')" class="px-2.5 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-xs transition cursor-pointer rbac-operational">Edit</button>`;
      }
      if (canDelete) {
        html += `<button type="button" data-rbac="btn.manage.${type}.delete" onclick="deleteManageItem('${type}', '${id}')" class="px-2.5 py-1.5 rounded-lg bg-red-50 hover:bg-red-100 text-red-600 font-bold text-xs transition cursor-pointer rbac-operational">Hapus</button>`;
      }
      html += '</div>';
      return html;
    }

    function renderManageCardActions(type, id) {
      const canEdit = canManageTab(type, 'edit');
      const canDelete = canManageTab(type, 'delete');
      if (!canEdit && !canDelete) return '';
      const cols = (canEdit && canDelete) ? 'grid-cols-2' : 'grid-cols-1';
      let html = `<div class="pt-1.5 border-t border-slate-100 grid ${cols} gap-2">`;
      if (canEdit) {
        html += `<button type="button" data-rbac="btn.manage.${type}.edit" onclick="openManageEditModal('${type}', '${id}')" class="py-2 px-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold transition flex items-center justify-center gap-1 cursor-pointer rbac-operational"><span class="material-symbols-outlined text-[15px]">edit</span><span>Edit</span></button>`;
      }
      if (canDelete) {
        html += `<button type="button" data-rbac="btn.manage.${type}.delete" onclick="deleteManageItem('${type}', '${id}')" class="py-2 px-2 rounded-xl bg-rose-50 hover:bg-rose-100 text-rose-600 text-xs font-bold transition flex items-center justify-center gap-1 cursor-pointer rbac-operational"><span class="material-symbols-outlined text-[15px]">delete</span><span>Hapus</span></button>`;
      }
      html += '</div>';
      return html;
    }

    function buildUserRoleOptions(selectedRole = '') {
      const selUpper = String(selectedRole || '').trim().toUpperCase().replace(/[\s/]+/g, '_');
      const systemDefaults = [
        { code: 'SUPER_ADMIN', label: 'Super Admin', legacyValue: 'Super Admin', matchers: ['SUPER_ADMIN', 'SUPER ADMIN'] },
        { code: 'ADMIN_PUSAT', label: 'Admin Pusat', legacyValue: 'Admin Pusat', matchers: ['ADMIN_PUSAT', 'ADMIN PUSAT'] },
        { code: 'ADMIN_POGI', label: 'Admin POGI', legacyValue: 'Admin POGI', matchers: ['ADMIN_POGI', 'ADMIN POGI', 'VERIFIKATOR'] },
        { code: 'ADMIN_CABANG', label: 'Admin Cabang', legacyValue: 'Admin Cabang', matchers: ['ADMIN_CABANG', 'ADMIN CABANG'] },
        { code: 'DOKTER', label: 'User/Dokter', legacyValue: 'User/Dokter', matchers: ['DOKTER', 'USER_DOKTER', 'USER/DOKTER'] }
      ];
      let html = '<option value="">Pilih Role / Peran Akses</option>';
      const seenCodes = new Set();
      systemDefaults.forEach(s => {
        seenCodes.add(s.code);
        const isSel = s.matchers.some(m => m.replace(/[\s/]+/g, '_') === selUpper) ? 'selected' : '';
        html += `<option value="${s.legacyValue}" ${isSel}>${s.label}</option>`;
      });
      (window.LIVE_RBAC_ROLES || []).forEach(r => {
        const c = String(r.code || '').toUpperCase();
        if (!c || seenCodes.has(c)) return;
        seenCodes.add(c);
        const isSel = c === selUpper ? 'selected' : '';
        html += `<option value="${c}" ${isSel}>${r.name || c} (${c})</option>`;
      });
      return html;
    }

    // Delegated Shared Pagination Component
    function renderMedCredPaginationControls(opts) {
      return window.pogiRenderPagination(opts);
    }

    let currentTab = 'doctor';

    const managePagination = {
      doctor: { page: 1, limit: 10, total: 0 },
      institution: { page: 1, limit: 10, total: 0 },
      branch: { page: 1, limit: 10, total: 0 },
      event: { page: 1, limit: 10, total: 0 },
      category: { page: 1, limit: 10, total: 0 },
      user: { page: 1, limit: 10, total: 0 }
    };

    const currentFilteredCache = {
      doctor: null,
      institution: null,
      branch: null,
      event: null,
      category: null,
      user: null
    };

    // ==========================================
    // SELECT2 DELEGATION (Global navigation.js)
    // ==========================================
    function initManageFilterSelect2() {
      if (typeof window.pogiInitAllSelect2 === 'function') {
        window.pogiInitAllSelect2(document.getElementById('manageMainContent') || document);
      }
    }

    function initModalSelect2(modalEl) {
      if (typeof window.pogiInitAllSelect2 === 'function' && modalEl) {
        window.pogiInitAllSelect2(modalEl, { reinit: true });
      }
    }

    document.addEventListener('DOMContentLoaded', () => {
      const urlParams = new URLSearchParams(window.location.search);
      const tabParam = urlParams.get('tab');
      const allowedTabs = ['doctor', 'institution', 'branch', 'event', 'category', 'user', 'settings'];
      const firstVisibleTab = allowedTabs.find(t => document.getElementById('tab-btn-' + t)) || 'doctor';
      if (tabParam && allowedTabs.includes(tabParam) && document.getElementById('tab-btn-' + tabParam)) {
        switchManageTab(tabParam);
      } else {
        switchManageTab(firstVisibleTab);
      }
      setTimeout(initManageFilterSelect2, 50);

      // Drag and drop for Excel Import Dropzone
      const dropzone = document.getElementById('importDropzone');
      if (dropzone) {
        ['dragenter', 'dragover'].forEach(eventName => {
          dropzone.addEventListener(eventName, (e) => {
            e.preventDefault();
            e.stopPropagation();
            dropzone.classList.add('border-[#16b3ac]', 'bg-emerald-50/50');
          }, false);
        });
        ['dragleave', 'drop'].forEach(eventName => {
          dropzone.addEventListener(eventName, (e) => {
            e.preventDefault();
            e.stopPropagation();
            dropzone.classList.remove('border-[#16b3ac]', 'bg-emerald-50/50');
          }, false);
        });
        dropzone.addEventListener('drop', (e) => {
          const dt = e.dataTransfer;
          const files = dt.files;
          if (files && files.length) {
            const input = document.getElementById('importFileInput');
            if (input) {
              input.files = files;
              handleImportFileSelect({ target: { files: files } });
            }
          }
        }, false);
      }
    });

    // ==========================================
    // EXCEL EXPORT & IMPORT MODULE (SHEETJS)
    // ==========================================
    let currentImportTab = 'doctor';
    let currentImportParsedRows = [];

    function exportManageTabExcel(tab) {
      if (typeof XLSX === 'undefined') {
        showToast('Library SheetJS (Excel) belum dimuat. Mohon periksa koneksi internet Anda atau muat ulang halaman.', 'warning');
        return;
      }

      const now = new Date();
      const dateStr = now.toISOString().slice(0, 10).replace(/-/g, '');

      if (tab === 'doctor') {
        const list = currentFilteredCache.doctor || getDefaultListForTab('doctor');
        if (list.length === 0) {
          if (typeof showToast === 'function') showToast('Tidak ada data dokter untuk diekspor.', 'warning');
          return;
        }

        const exportRows = list.map((d, index) => {
          const qAchieved = d.q4Credits !== undefined ? d.q4Credits : (d.qAchieved !== undefined ? d.qAchieved : 0);
          const total5 = d.total5YearAchieved !== undefined ? d.total5YearAchieved : 0;
          return {
            'No': index + 1,
            'ID POGI / No Anggota': d.pogiId || d.npa || '-',
            'Nama Lengkap': d.name || '-',
            'Gelar Spesialis': d.specialization_title || 'Sp.OG',
            'Provinsi': d.province || '-',
            'Rumah Sakit / Faskes': d.institution || d.hospital || '-',
            'No STR': d.str_number || '-',
            'No SIP': d.sip_number || '-',
            'Masa Berlaku SIP': d.sip_expiry_date || '-',
            'Email': d.email || '-',
            'No WhatsApp / HP': d.phone || '-',
            'Status': (d.is_active === true || d.status === 'Active' || d.status === 'ACTIVE' || d.status === 'Aktif') ? 'Active' : 'Non-Active',
            'SKP Pelayanan': Number(d.pelAchieved ?? d.pelayananCredits ?? d.pelayanan?.achieved ?? 0),
            'SKP Pengabdian': Number(d.pengAchieved ?? d.pengabdianCredits ?? d.pengabdian?.achieved ?? 0),
            'SKP Pembelajaran': Number(d.pembAchieved ?? d.pembelajaranCredits ?? d.pembelajaran?.achieved ?? 0),
            'SKP Kuartal Ini (Q4)': Number(qAchieved),
            'Total Capaian SKP': Number(total5)
          };
        });

        const safeRows = window.pogiSafeExcelRows ? window.pogiSafeExcelRows(exportRows) : exportRows;
        const ws = XLSX.utils.json_to_sheet(safeRows);
        ws['!cols'] = [
          { wch: 5 },  // No
          { wch: 22 }, // ID POGI
          { wch: 30 }, // Nama
          { wch: 15 }, // Gelar
          { wch: 20 }, // Provinsi
          { wch: 30 }, // RS
          { wch: 20 }, // STR
          { wch: 22 }, // SIP
          { wch: 16 }, // Masa Berlaku
          { wch: 26 }, // Email
          { wch: 18 }, // WhatsApp
          { wch: 18 }, // Status
          { wch: 14 }, // Pelayanan
          { wch: 14 }, // Pengabdian
          { wch: 16 }, // Pembelajaran
          { wch: 18 }, // Q4
          { wch: 18 }  // Total
        ];
        const wb = XLSX.utils.book_new();
        XLSX.utils.book_append_sheet(wb, ws, 'Master Dokter Obgyn');
        XLSX.writeFile(wb, `POGI_Master_Dokter_${dateStr}.xlsx`);
        if (typeof showToast === 'function') showToast(`Berhasil mengekspor ${exportRows.length} data dokter ke Excel (.xlsx)!`, 'success');
      }

      else if (tab === 'institution') {
        const list = currentFilteredCache.institution || getDefaultListForTab('institution');
        if (list.length === 0) {
          if (typeof showToast === 'function') showToast('Tidak ada data institusi untuk diekspor.', 'warning');
          return;
        }

        const exportRows = list.map((inst, index) => ({
          'No': index + 1,
          'Kode RS': inst.code || '-',
          'Nama Rumah Sakit / Faskes': inst.name || '-',
          'Tipe Faskes': inst.type || inst.institution_type || 'RS Jejaring',
          'Kelas RS': inst.hospital_class || '-',
          'Provinsi': inst.province || '-',
          'Kota / Kabupaten': inst.city || '-',
          'Alamat Lengkap': inst.address || '-',
          'Jumlah Dokter Obgyn': Number(inst.doctorsCount || 0),
          'Status Faskes': inst.status || (inst.is_active ? 'Aktif' : 'Nonaktif')
        }));

        const safeRows = window.pogiSafeExcelRows ? window.pogiSafeExcelRows(exportRows) : exportRows;
        const ws = XLSX.utils.json_to_sheet(safeRows);
        ws['!cols'] = [
          { wch: 5 },  // No
          { wch: 16 }, // Kode
          { wch: 35 }, // Nama
          { wch: 20 }, // Tipe
          { wch: 12 }, // Kelas
          { wch: 22 }, // Provinsi
          { wch: 22 }, // Kota
          { wch: 40 }, // Alamat
          { wch: 20 }, // Dokter
          { wch: 15 }  // Status
        ];
        const wb = XLSX.utils.book_new();
        XLSX.utils.book_append_sheet(wb, ws, 'Master Institusi RS');
        XLSX.writeFile(wb, `POGI_Master_Institusi_RS_${dateStr}.xlsx`);
        if (typeof showToast === 'function') showToast(`Berhasil mengekspor ${exportRows.length} data faskes ke Excel (.xlsx)!`, 'success');
      }

      else if (tab === 'event') {
        const list = currentFilteredCache.event || getDefaultListForTab('event');
        if (list.length === 0) {
          if (typeof showToast === 'function') showToast('Tidak ada data kegiatan SKP untuk diekspor.', 'warning');
          return;
        }

        const exportRows = list.map((ev, index) => ({
          'No': index + 1,
          'Judul Kegiatan Ilmiah': ev.name || ev.title || '-',
          'Ranah SKP': ev.type || 'Pembelajaran',
          'Kategori Kegiatan': ev.category || '-',
          'Nilai Kredit SKP': Number(ev.credits || ev.credit_value || 0),
          'Tanggal Pelaksanaan': ev.date || ev.event_date || '-',
          'Jam Pelaksanaan': ev.event_time || '-',
          'Tanggal Mulai Pendaftaran': ev.registration_start_date || '-',
          'Tanggal Berakhir Pendaftaran': ev.registration_end_date || '-',
          'Penyelenggara': ev.organizer || 'PP POGI',
          'No Akreditasi Kemenkes': ev.kemenkes_accreditation_number || '-',
          'Course ID Plataran Sehat': ev.plataran_sehat_course_id || '-',
          'Status Kegiatan': ev.status || 'Dibuka'
        }));

        const safeRows = window.pogiSafeExcelRows ? window.pogiSafeExcelRows(exportRows) : exportRows;
        const ws = XLSX.utils.json_to_sheet(safeRows);
        ws['!cols'] = [
          { wch: 5 },  // No
          { wch: 40 }, // Judul
          { wch: 18 }, // Ranah
          { wch: 24 }, // Kategori
          { wch: 16 }, // Nilai Kredit
          { wch: 20 }, // Tanggal
          { wch: 24 }, // Penyelenggara
          { wch: 26 }, // Akreditasi
          { wch: 24 }, // Plataran Sehat
          { wch: 16 }  // Status
        ];
        const wb = XLSX.utils.book_new();
        XLSX.utils.book_append_sheet(wb, ws, 'Master Event SKP');
        XLSX.writeFile(wb, `POGI_Master_Event_SKP_${dateStr}.xlsx`);
        if (typeof showToast === 'function') showToast(`Berhasil mengekspor ${exportRows.length} data event SKP ke Excel (.xlsx)!`, 'success');
      }

      else if (tab === 'category') {
        const list = currentFilteredCache.category || getDefaultListForTab('category');
        if (list.length === 0) {
          if (typeof showToast === 'function') showToast('Tidak ada data kategori untuk diekspor.', 'warning');
          return;
        }

        const exportRows = list.map((c, index) => ({
          'No': index + 1,
          'Nama Kategori': c.name || '-',
          'Ranah SKP': c.type || c.domain || 'Pembelajaran',
          'Standar Nilai SKP': Number(c.default_credit_value || 2.0),
          'Deskripsi Kategori': c.description || '-'
        }));

        const safeRows = window.pogiSafeExcelRows ? window.pogiSafeExcelRows(exportRows) : exportRows;
        const ws = XLSX.utils.json_to_sheet(safeRows);
        ws['!cols'] = [
          { wch: 5 },  // No
          { wch: 35 }, // Nama
          { wch: 20 }, // Ranah
          { wch: 18 }, // Nilai SKP
          { wch: 50 }  // Deskripsi
        ];
        const wb = XLSX.utils.book_new();
        XLSX.utils.book_append_sheet(wb, ws, 'Master Kategori SKP');
        XLSX.writeFile(wb, `POGI_Master_Kategori_SKP_${dateStr}.xlsx`);
        if (typeof showToast === 'function') showToast(`Berhasil mengekspor ${exportRows.length} kategori ke Excel (.xlsx)!`, 'success');
      }
    }

    function openManageImportModal(tab) {
      currentImportTab = tab;
      currentImportParsedRows = [];

      const modal = document.getElementById('manageImportModal');
      const titleEl = document.getElementById('manageImportModalTitle');
      const subtitleEl = document.getElementById('manageImportModalSubtitle');
      const fileInput = document.getElementById('importFileInput');
      const selectedNameEl = document.getElementById('importSelectedFileName');
      const previewContainer = document.getElementById('importPreviewContainer');
      const submitBtn = document.getElementById('importSubmitBtn');
      const submitText = document.getElementById('importSubmitBtnText');

      if (fileInput) fileInput.value = '';
      if (selectedNameEl) {
        selectedNameEl.classList.add('hidden');
        selectedNameEl.innerText = '';
      }
      if (previewContainer) previewContainer.classList.add('hidden');
      if (submitBtn) submitBtn.disabled = true;
      if (submitText) submitText.innerText = 'Mulai Proses Import';

      const meta = {
        doctor: { title: 'Import Data Dokter Spesialis Obgyn', sub: 'Unggah file Excel daftar dokter untuk dimasukkan langsung ke basis data nasional POGI.' },
        institution: { title: 'Import Data Rumah Sakit & Faskes Jejaring', sub: 'Unggah file Excel fasilitas kesehatan jejaring POGI beserta klasifikasi dan wilayah.' },
        event: { title: 'Import Data Katalog Event SKP Terakreditasi', sub: 'Unggah file Excel kegiatan ilmiah dengan bobot SKP dan integrasi nomor akreditasi.' },
        category: { title: 'Import Data Kategori Kegiatan SKP', sub: 'Unggah file Excel klasifikasi kategori aktivitas SKP sesuai ranah resmi Kemenkes.' }
      };

      if (titleEl) titleEl.innerText = meta[tab]?.title || 'Import Data Excel';
      if (subtitleEl) subtitleEl.innerText = meta[tab]?.sub || 'Unggah file spreadsheet .xlsx untuk memproses data secara massal.';

      if (modal) modal.classList.remove('hidden');
    }

    function closeManageImportModal() {
      const modal = document.getElementById('manageImportModal');
      if (modal) modal.classList.add('hidden');
      currentImportParsedRows = [];
    }

    function downloadImportTemplate() {
      if (typeof XLSX === 'undefined') {
        showToast('Library SheetJS (Excel) belum dimuat. Muat ulang halaman lalu coba lagi.', 'warning');
        return;
      }

      let sampleRows = [];
      let fileName = '';
      let sheetName = '';

      if (currentImportTab === 'doctor') {
        sampleRows = [
          {
            'Nama Lengkap': 'dr. Budi Santoso, Sp.OG',
            'Gelar Spesialis': 'Sp.OG',
            'NPA POGI': '#POGI-2026-1001',
            'NIK': '3171012345678901',
            'No STR': '31.1.2.100.1.26',
            'No SIP': '446/101/SIP/2026',
            'Masa Berlaku SIP': '2030-12-31',
            'Email': 'dr.budi@pogi-member.id',
            'No WhatsApp': '+6281234567890',
            'Provinsi': 'DKI Jakarta',
            'Rumah Sakit': 'RSUPN Dr. Cipto Mangunkusumo',
            'Status': 'Active'
          },
          {
            'Nama Lengkap': 'dr. Siti Rahma, Sp.OG(K)',
            'Gelar Spesialis': 'Sp.OG(K)',
            'NPA POGI': '#POGI-2026-1002',
            'NIK': '3271012345678902',
            'No STR': '32.1.2.102.1.26',
            'No SIP': '446/102/SIP/2026',
            'Masa Berlaku SIP': '2030-12-31',
            'Email': 'dr.siti@pogi-member.id',
            'No WhatsApp': '+6281234567891',
            'Provinsi': 'Jawa Barat',
            'Rumah Sakit': 'RSUP Dr. Hasan Sadikin',
            'Status': 'Incomplete'
          }
        ];
        fileName = 'Template_Import_Dokter_POGI.xlsx';
        sheetName = 'Template Dokter';
      } else if (currentImportTab === 'institution') {
        sampleRows = [
          {
            'Kode RS': 'RS-JKT-001',
            'Nama Rumah Sakit': 'RSUPN Dr. Cipto Mangunkusumo',
            'Tipe Faskes': 'RSUP (Pusat Rujukan Nasional)',
            'Kelas RS': 'Kelas A',
            'Provinsi': 'DKI Jakarta',
            'Kota / Kabupaten': 'Jakarta Pusat',
            'Alamat Lengkap': 'Jl. Diponegoro No. 71, Kenari, Senen',
            'Status': 'Aktif'
          },
          {
            'Kode RS': 'KLN-BDG-002',
            'Nama Rumah Sakit': 'Klinik Obgyn Sehati Utama',
            'Tipe Faskes': 'Klinik Utama',
            'Kelas RS': 'Kelas C',
            'Provinsi': 'Jawa Barat',
            'Kota / Kabupaten': 'Bandung',
            'Alamat Lengkap': 'Jl. Ir. H. Juanda No. 88, Dago',
            'Status': 'Aktif'
          }
        ];
        fileName = 'Template_Import_Institusi_POGI.xlsx';
        sheetName = 'Template Faskes';
      } else if (currentImportTab === 'event') {
        sampleRows = [
          {
            'Judul Kegiatan': 'Simposium Nasional Obgyn 2026 & USG Update',
            'Ranah SKP': 'Pembelajaran',
            'Kategori Kegiatan': 'Simposium Ilmiah',
            'Nilai Kredit SKP': 3.0,
            'Tanggal Pelaksanaan': '2026-12-15',
            'Tanggal Mulai Daftar': '2026-11-15',
            'Tanggal Berakhir Daftar': '2026-12-14',
            'Penyelenggara': 'PP POGI',
            'No Akreditasi Kemenkes': 'AKR/KEMENKES/2026/1101',
            'Course ID Plataran Sehat': 'CRS-PLT-2026-001'
          },
          {
            'Judul Kegiatan': 'Bakti Sosial Operasi Caesar & Layanan Ibu Hamil 3T',
            'Ranah SKP': 'Pengabdian',
            'Kategori Kegiatan': 'Bakti Sosial & Penyuluhan',
            'Nilai Kredit SKP': 2.0,
            'Tanggal Pelaksanaan': '2026-12-20',
            'Tanggal Mulai Daftar': '2026-11-20',
            'Tanggal Berakhir Daftar': '2026-12-19',
            'Penyelenggara': 'POGI Cabang Papua',
            'No Akreditasi Kemenkes': 'AKR/KEMENKES/2026/1102',
            'Course ID Plataran Sehat': 'CRS-PLT-2026-002'
          }
        ];
        fileName = 'Template_Import_Event_SKP_POGI.xlsx';
        sheetName = 'Template Event SKP';
      } else if (currentImportTab === 'category') {
        sampleRows = [
          {
            'Nama Kategori': 'Workshop Bedah Laparoskopi Ginekologi',
            'Ranah SKP': 'Pembelajaran',
            'Default Nilai SKP': 4.0,
            'Deskripsi': 'Pelatihan teknis hands-on laparoskopi ginekologi bersertifikat resmi'
          },
          {
            'Nama Kategori': 'Pelayanan Rawat Inap & VK Kamar Bersalin',
            'Ranah SKP': 'Pelayanan',
            'Default Nilai SKP': 2.0,
            'Deskripsi': 'Aktivitas pelayanan medis primer obstetri & penanganan persalinan faskes'
          }
        ];
        fileName = 'Template_Import_Kategori_SKP_POGI.xlsx';
        sheetName = 'Template Kategori';
      }

      const ws = XLSX.utils.json_to_sheet(sampleRows);
      const wb = XLSX.utils.book_new();
      XLSX.utils.book_append_sheet(wb, ws, sheetName);
      XLSX.writeFile(wb, fileName);
      if (typeof showToast === 'function') showToast(`Template ${fileName} berhasil diunduh!`, 'info');
    }

    function handleImportFileSelect(event) {
      const file = event.target.files && event.target.files[0];
      if (!file) return;

      const selectedNameEl = document.getElementById('importSelectedFileName');
      if (selectedNameEl) {
        selectedNameEl.innerText = `${file.name} (${(file.size / 1024).toFixed(1)} KB)`;
        selectedNameEl.classList.remove('hidden');
      }

      const reader = new FileReader();
      reader.onload = function(e) {
        try {
          const data = new Uint8Array(e.target.result);
          const workbook = XLSX.read(data, { type: 'array' });
          const firstSheetName = workbook.SheetNames[0];
          const worksheet = workbook.Sheets[firstSheetName];
          const jsonRows = XLSX.utils.sheet_to_json(worksheet, { defval: '' });

          if (!jsonRows || jsonRows.length === 0) {
            showToast('File Excel kosong atau format tidak terbaca. Pastikan file berformat .xlsx/.csv yang benar.', 'warning');
            return;
          }

          currentImportParsedRows = jsonRows;
          renderImportPreviewTable(jsonRows);

          const submitBtn = document.getElementById('importSubmitBtn');
          const submitText = document.getElementById('importSubmitBtnText');
          if (submitBtn) submitBtn.disabled = false;
          if (submitText) submitText.innerText = `Mulai Proses Import (${jsonRows.length} Data)`;

        } catch (err) {
          console.error('Error reading excel file:', err);
          showToast(pogiFormatError(err, 'Gagal membaca file Excel. Pastikan format kolom sesuai template.'), 'warning');
        }
      };
      reader.readAsArrayBuffer(file);
    }

    function renderImportPreviewTable(rows) {
      const container = document.getElementById('importPreviewContainer');
      const thead = document.getElementById('importPreviewThead');
      const tbody = document.getElementById('importPreviewTbody');
      const mobileCards = document.getElementById('importPreviewMobileCards');
      const countEl = document.getElementById('importPreviewCount');

      if (!container || !thead || !tbody) return;

      countEl.innerText = rows.length;
      container.classList.remove('hidden');

      const esc = window.pogiEscapeHtml || ((v) => String(v ?? ''));
      const headers = Object.keys(rows[0] || {}).slice(0, 6);
      thead.innerHTML = '<tr><th class="py-2 px-3 w-8" scope="col">#</th>' + headers.map(h => `<th class="py-2 px-3" scope="col">${esc(h)}</th>`).join('') + '</tr>';

      const previewRows = rows.slice(0, 5);
      tbody.innerHTML = previewRows.map((r, idx) => {
        const cells = headers.map(h => `<td class="py-2 px-3 text-slate-700">${r[h] !== undefined ? esc(r[h]) : '-'}</td>`).join('');
        return `<tr class="hover:bg-slate-50"><td class="py-2 px-3 font-bold text-slate-400">${idx + 1}</td>${cells}</tr>`;
      }).join('');

      if (mobileCards) {
        mobileCards.innerHTML = previewRows.map((r, idx) => {
          const kvHtml = headers.map(h => `
            <div class="flex items-start justify-between gap-2 text-[11px]">
              <span class="text-slate-500 font-semibold shrink-0">${esc(h)}</span>
              <span class="text-slate-800 font-bold text-right truncate">${r[h] !== undefined ? esc(r[h]) : '-'}</span>
            </div>
          `).join('');
          return `<div class="p-3 rounded-xl border border-slate-200 bg-white space-y-1"><div class="text-[11px] font-black text-[#16b3ac]">Baris #${idx + 1}</div>${kvHtml}</div>`;
        }).join('');
      }
    }

    async function submitImportExcel() {
      if (!currentImportParsedRows || currentImportParsedRows.length === 0) {
        showToast('Tidak ada data yang siap diimpor. Unggah file Excel terlebih dahulu.', 'warning');
        return;
      }

      const submitBtn = document.getElementById('importSubmitBtn');
      const submitText = document.getElementById('importSubmitBtnText');
      if (submitBtn) submitBtn.disabled = true;
      if (submitText) submitText.innerText = 'Mengimpor Data...';

      const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

      try {
        const response = await fetch('/manage/import', {
          method: 'POST',
          headers: {
            'Content-Type': 'application/json',
            'Accept': 'application/json',
            'X-CSRF-TOKEN': csrfToken
          },
          body: JSON.stringify({
            entity_type: currentImportTab,
            rows: currentImportParsedRows
          })
        });

        const result = await response.json();

        if (response.ok && result.success) {
          // Update live array with newly created items
          if (Array.isArray(result.items) && result.items.length > 0) {
            if (currentImportTab === 'doctor') {
              window.LIVE_MANAGE_DOCTORS = [...result.items, ...(window.LIVE_MANAGE_DOCTORS || [])];
              currentFilteredCache.doctor = window.LIVE_MANAGE_DOCTORS;
              renderManageDoctorTable(currentFilteredCache.doctor, true);
            } else if (currentImportTab === 'institution') {
              window.LIVE_MANAGE_INSTITUTIONS = [...result.items, ...(window.LIVE_MANAGE_INSTITUTIONS || [])];
              currentFilteredCache.institution = window.LIVE_MANAGE_INSTITUTIONS;
              renderManageInstTable(currentFilteredCache.institution, true);
            } else if (currentImportTab === 'event') {
              window.LIVE_MANAGE_EVENTS = [...result.items, ...(window.LIVE_MANAGE_EVENTS || [])];
              currentFilteredCache.event = window.LIVE_MANAGE_EVENTS;
              renderManageEventTable(currentFilteredCache.event, true);
            } else if (currentImportTab === 'category') {
              window.LIVE_MANAGE_CATEGORIES = [...result.items, ...(window.LIVE_MANAGE_CATEGORIES || [])];
              currentFilteredCache.category = window.LIVE_MANAGE_CATEGORIES;
              renderManageCatTable(currentFilteredCache.category, true);
            }
          }

          const hasFailures = Number(result.failed_count || 0) > 0;
          if (Number(result.success_count || 0) > 0 || !hasFailures) {
            closeManageImportModal();
          }

          if (hasFailures) {
            const firstErrors = Array.isArray(result.errors) ? result.errors.slice(0, 2).join('; ') : '';
            const warnMsg = (result.message || 'Sebagian data gagal diimpor.') + (firstErrors ? ' Detail: ' + firstErrors : '');
            showToast(warnMsg, 'warning');
          } else {
            showToast(result.message || 'Import data berhasil diselesaikan!', 'success');
          }
        } else {
          showToast('Gagal mengimpor data: ' + (result.message || 'Terjadi kesalahan pada server.'), 'warning');
          if (result.errors && result.errors.length > 0) {
            console.warn('Import errors:', result.errors);
          }
        }
      } catch (err) {
        console.error('Import error:', err);
        showToast(pogiFormatError(err, 'Terjadi kesalahan koneksi saat mengimpor data. Silakan coba lagi.'), 'warning');
      } finally {
        if (submitBtn) submitBtn.disabled = false;
        if (submitText) submitText.innerText = 'Mulai Proses Import';
      }
    }

    
    function exportActiveManageTabPdf(targetTab) {
      const tabToExport = targetTab || (typeof currentTab !== 'undefined' ? currentTab : 'doctor');
      if (tabToExport === 'doctor' && typeof window.exportDoctorsPdf === 'function') {
        window.exportDoctorsPdf();
      } else if (tabToExport === 'event' && typeof window.exportEventsPdf === 'function') {
        window.exportEventsPdf();
      } else if (typeof window.PogiPdfExporter !== 'undefined' && typeof window.PogiPdfExporter.exportManageTab === 'function') {
        window.PogiPdfExporter.exportManageTab(tabToExport);
      }
    }
    const exportActiveManageTab = exportActiveManageTabPdf;
    window.exportActiveManageTabPdf = exportActiveManageTabPdf;

    function switchManageTab(tab) {
      currentTab = tab;
      const allTabs = ['doctor', 'institution', 'branch', 'event', 'category', 'user', 'settings'];

      allTabs.forEach(t => {
        const pane = document.getElementById('pane-' + t);
        const topBtn = document.getElementById('tab-btn-' + t);
        const sideBtn = document.getElementById('side-nav-' + t);

        if (t === tab) {
          if (pane) pane.classList.remove('hidden');
          if (topBtn) {
            topBtn.className = 'py-2 px-3 rounded-xl bg-white text-slate-900 shadow-2xs transition flex items-center justify-center sm:justify-start gap-1.5 font-black cursor-pointer';
          }
          if (sideBtn) {
            sideBtn.className = 'nav-item w-full flex items-center gap-3 px-3 py-2.5 rounded-xl text-xs font-bold transition bg-[#16b3ac] text-white shadow-xs';
          }
        } else {
          if (pane) pane.classList.add('hidden');
          if (topBtn) {
            topBtn.className = 'py-2 px-3 rounded-xl text-slate-600 hover:text-slate-900 transition flex items-center justify-center sm:justify-start gap-1.5 font-bold cursor-pointer';
          }
          if (sideBtn) {
            sideBtn.className = 'nav-item w-full flex items-center gap-3 px-3 py-2.5 rounded-xl text-xs font-semibold transition text-slate-600 hover:text-slate-900 hover:bg-slate-100';
          }
        }
      });

      const titles = {
        doctor: { bc: 'Master Dokter Spesialis Obgyn', btn: 'Tambah Dokter' },
        institution: { bc: 'Master RS & Institusi Faskes', btn: 'Tambah RS / Faskes' },
        branch: { bc: 'Master Cabang POGI Indonesia', btn: 'Tambah Cabang' },
        event: { bc: 'Master Kegiatan SKP Terakreditasi', btn: 'Tambah Kegiatan SKP' },
        category: { bc: 'Master Kategori Kegiatan SKP', btn: 'Tambah Kategori' },
        user: { bc: 'Master Pengguna & Hak Akses', btn: 'Tambah Admin / User' },
        settings: { bc: 'Konfigurasi Komposisi SKP Dokter Spesialis (KMK 1111/2026)', btn: 'Pengaturan SKP' }
      };

      const bcEl = document.getElementById('breadcrumbCurrent');
      const addBtnTextEl = document.getElementById('topAddButtonText');
      const topAddBtn = document.getElementById('topAddButton') || document.querySelector('button[onclick*="openManageAddModal"]');
      if (bcEl && titles[tab]) bcEl.innerText = titles[tab].bc;
      if (addBtnTextEl && titles[tab]) addBtnTextEl.innerText = titles[tab].btn;
      if (topAddBtn) {
        topAddBtn.style.display = tab === 'settings' ? 'none' : '';
      }

      if (tab === 'doctor') renderManageDoctorTable(null, true);
      if (tab === 'institution') renderManageInstTable(null, true);
      if (tab === 'branch') renderManageBranchTable(null, true);
      if (tab === 'event') renderManageEventTable(null, true);
      if (tab === 'category') renderManageCatTable(null, true);
      if (tab === 'user') renderManageUserTable(null, true);
      if (tab === 'settings') calcSkpSettings();

      setTimeout(initManageFilterSelect2, 20);
    }

    // Perhitungan kalkulator persentase SKP KMK 1111/2026 (Dokter dan Dokter Spesialis)
    function calcSkpSettings() {
      const total = parseFloat(document.getElementById('settingTargetTotal')?.value) || 160;
      const pctPel = parseFloat(document.getElementById('settingPctPelayanan')?.value) || 0;
      const pctPemb = parseFloat(document.getElementById('settingPctPembelajaran')?.value) || 0;
      const pctPeng = parseFloat(document.getElementById('settingPctPengabdian')?.value) || 0;

      const targetPel = Math.round((total * pctPel / 100) * 10) / 10;
      const targetPemb = Math.round((total * pctPemb / 100) * 10) / 10;
      const targetPeng = Math.round((total * pctPeng / 100) * 10) / 10;

      const pelInput = document.getElementById('settingTargetPelayanan');
      const pembInput = document.getElementById('settingTargetPembelajaran');
      const pengInput = document.getElementById('settingTargetPengabdian');
      if (pelInput) pelInput.value = targetPel;
      if (pembInput) pembInput.value = targetPemb;
      if (pengInput) pengInput.value = targetPeng;

      const totalPct = Math.round((pctPel + pctPemb + pctPeng) * 10) / 10;
      const totalMinSkp = Math.round((targetPel + targetPemb + targetPeng) * 10) / 10;
      const residualPct = Math.max(0, Math.round((100 - totalPct) * 10) / 10);
      const residualSkp = Math.max(0, Math.round((total - totalMinSkp) * 10) / 10);

      const summaryLabel = document.getElementById('settingsSummaryLabel');
      if (summaryLabel) {
        summaryLabel.innerText = `Pembelajaran ${pctPemb}% + Pelayanan ${pctPel}% + Pengabdian ${pctPeng}% = ${totalPct}% (${totalMinSkp} SKP)`;
      }

      const residualLabel = document.getElementById('settingsResidualLabel');
      if (residualLabel) {
        residualLabel.innerText = `Komposisi Bebas: Tidak Ada (Sisa ${residualSkp} SKP / ${residualPct}% dalam plafon 3 ranah)`;
      }

      const barPel = document.getElementById('barVisualPelayanan');
      const barPemb = document.getElementById('barVisualPembelajaran');
      const barPeng = document.getElementById('barVisualPengabdian');
      const barSisa = document.getElementById('barVisualSisa');
      if (barPel) barPel.style.width = Math.min(100, pctPel) + '%';
      if (barPemb) barPemb.style.width = Math.min(100, pctPemb) + '%';
      if (barPeng) barPeng.style.width = Math.min(100, pctPeng) + '%';
      if (barSisa) barSisa.style.width = Math.min(100, residualPct) + '%';

      updatePresetUiHighlight();
    }

    // Terapkan Standar Resmi KMK 1111/2026: Dokter dan Dokter Spesialis
    function applySkpPreset(preset) {
      const regName = document.getElementById('settingRegulationName');
      const targetTotal = document.getElementById('settingTargetTotal');
      const cycleYears = document.getElementById('settingCycleYears');
      const pctPel = document.getElementById('settingPctPelayanan');
      const maxPctPel = document.getElementById('settingMaxPctPelayanan');
      const pctPemb = document.getElementById('settingPctPembelajaran');
      const maxPctPemb = document.getElementById('settingMaxPctPembelajaran');
      const pctPeng = document.getElementById('settingPctPengabdian');
      const maxPctPeng = document.getElementById('settingMaxPctPengabdian');
      const desc = document.getElementById('settingDescription');

      if (regName) regName.value = 'KMK No. HK.01.07/MENKES/1111/2026';
      if (targetTotal) targetTotal.value = 160;
      if (cycleYears) cycleYears.value = 5;
      if (pctPel) pctPel.value = 60;
      if (maxPctPel) maxPctPel.value = 80;
      if (pctPemb) pctPemb.value = 20;
      if (maxPctPemb) maxPctPemb.value = 40;
      if (pctPeng) pctPeng.value = 2;
      if (maxPctPeng) maxPctPeng.value = 10;
      if (desc) desc.value = 'Standar resmi Kemenkes RI KMK No. HK.01.07/MENKES/1111/2026 (Dokter dan Dokter Spesialis: Pembelajaran 20%-40%, Pelayanan 60%-80%, Pengabdian 2%-10%, Tanpa Komposisi Bebas)';

      calcSkpSettings();
    }

    // Update Highlight Visual Kartu Standar
    function updatePresetUiHighlight() {
      const pctPel = parseFloat(document.getElementById('settingPctPelayanan')?.value) || 0;
      const pctPemb = parseFloat(document.getElementById('settingPctPembelajaran')?.value) || 0;
      const pctPeng = parseFloat(document.getElementById('settingPctPengabdian')?.value) || 0;

      const cardSpesialis = document.getElementById('cardPresetSpesialis');
      const badgeSpesialis = document.getElementById('badgeActiveSpesialis');
      const isSpesialis = (pctPel >= 60 && pctPel <= 80 && pctPemb >= 20 && pctPemb <= 40 && pctPeng >= 2 && pctPeng <= 10);

      if (cardSpesialis) {
        if (isSpesialis) {
          cardSpesialis.className = 'p-4 rounded-2xl border-2 border-[#16b3ac] ring-2 ring-[#16b3ac]/15 bg-teal-50/35 transition-[transform,box-shadow,border-color,background-color,color] duration-200 cursor-pointer relative shadow-xs space-y-3';
          if (badgeSpesialis) {
            badgeSpesialis.className = 'self-start px-2.5 py-0.5 rounded-full text-[10px] font-black bg-[#16b3ac] text-white whitespace-nowrap shrink-0';
            badgeSpesialis.innerText = '✓ Standar Aktif';
          }
        } else {
          cardSpesialis.className = 'p-4 rounded-2xl border-2 border-slate-200 hover:border-[#16b3ac]/70 bg-white transition-[transform,box-shadow,border-color,background-color,color] duration-200 cursor-pointer relative shadow-2xs space-y-3';
          if (badgeSpesialis) {
            badgeSpesialis.className = 'self-start px-2.5 py-0.5 rounded-full text-[10px] font-black bg-slate-100 text-slate-600 border border-slate-200 whitespace-nowrap shrink-0';
            badgeSpesialis.innerText = 'Klik Terapkan Baku';
          }
        }
      }
    }

    // Reset formulir ke standar KMK 1111/2026 (Dokter dan Dokter Spesialis)
    async function resetSkpSettingsToDefault() {
      const ok = await window.pogiConfirm({
        title: 'Reset Pengaturan SKP ke Standar KMK 2026?',
        message: 'Konfigurasi akan dikembalikan ke standar Dokter & Dokter Spesialis (Pembelajaran 20%-40%, Pelayanan 60%-80%, Pengabdian 2%-10%).',
        confirmText: 'Reset Standar KMK',
        cancelText: 'Batal',
        danger: false,
      });
      if (ok) {
        applySkpPreset('spesialis');
      }
    }

    // Simpan Pengaturan Regulasi SKP via AJAX
    async function saveSkpRegulationSettings(e) {
      if (e) e.preventDefault();
      const btn = document.getElementById('btnSaveSkpSettings');
      const feedback = document.getElementById('settingsFeedbackBox');
      const token = document.querySelector('input[name="_token"]')?.value || '{{ csrf_token() }}';

      const numOr = (val, fallback) => {
        const n = parseFloat(val);
        return Number.isFinite(n) ? n : fallback;
      };
      const payload = {
        regulation_name: document.getElementById('settingRegulationName').value,
        target_total_credits: numOr(document.getElementById('settingTargetTotal').value, 160),
        cycle_years: parseInt(document.getElementById('settingCycleYears')?.value || '5', 10) || 5,
        pct_pelayanan: numOr(document.getElementById('settingPctPelayanan').value, 60),
        target_pelayanan_credits: numOr(document.getElementById('settingTargetPelayanan').value, 96),
        max_pct_pelayanan: numOr(document.getElementById('settingMaxPctPelayanan')?.value ?? '80', 80),
        pct_pembelajaran: numOr(document.getElementById('settingPctPembelajaran').value, 20),
        target_pembelajaran_credits: numOr(document.getElementById('settingTargetPembelajaran').value, 32),
        max_pct_pembelajaran: numOr(document.getElementById('settingMaxPctPembelajaran')?.value ?? '40', 40),
        pct_pengabdian: numOr(document.getElementById('settingPctPengabdian').value, 2),
        target_pengabdian_credits: numOr(document.getElementById('settingTargetPengabdian').value, 3.2),
        max_pct_pengabdian: numOr(document.getElementById('settingMaxPctPengabdian')?.value ?? '10', 10),
        description: document.getElementById('settingDescription').value,
        _token: token
      };

      if (btn) {
        btn.disabled = true;
        btn.innerHTML = '<span class="material-symbols-outlined text-base animate-spin">refresh</span><span>Menyimpan...</span>';
      }

      try {
        const res = await fetch('/manage/settings', {
          method: 'POST',
          headers: {
            'Content-Type': 'application/json',
            'Accept': 'application/json',
            'X-CSRF-TOKEN': token
          },
          body: JSON.stringify(payload)
        });

        const data = await res.json();
        if (data.success) {
          if (feedback) {
            feedback.className = 'p-3.5 rounded-xl bg-emerald-50 border border-emerald-200 text-xs text-emerald-800 font-semibold flex items-center gap-2';
            feedback.innerHTML = '<span class="material-symbols-outlined text-base">check_circle</span><span>' + window.pogiEscapeHtml(data.message || 'Konfigurasi komposisi SKP Dokter Spesialis berhasil disimpan!') + '</span>';
            feedback.classList.remove('hidden');
          }
          showToast(data.message || 'Konfigurasi komposisi SKP Dokter Spesialis berhasil disimpan!', 'success');
        } else {
          throw new Error(data.message || 'Gagal menyimpan pengaturan regulasi');
        }
      } catch (err) {
        if (feedback) {
          feedback.className = 'p-3.5 rounded-xl bg-red-50 border border-red-200 text-xs text-red-700 font-semibold flex items-center gap-2';
          feedback.innerHTML = '<span class="material-symbols-outlined text-base" aria-hidden="true">error</span><span>' + pogiFormatError(err, 'Gagal menyimpan konfigurasi SKP. Silakan coba lagi.') + '</span>';
          feedback.classList.remove('hidden');
        }
        showToast(pogiFormatError(err, 'Gagal menyimpan konfigurasi SKP. Silakan coba lagi.'), 'warning');
      } finally {
        if (btn) {
          btn.disabled = false;
          btn.innerHTML = '<span class="material-symbols-outlined text-base">save</span><span>Simpan Perubahan Regulasi</span>';
        }
      }
    }

    function isManageServerMode(tab) {
      if (!MANAGE_SERVER_PAGINATION || !MANAGE_SERVER_PAGINATION.api_base) return false;
      if (MANAGE_SERVER_PAGINATION.enabled) return true;
      const tot = Number((MANAGE_SERVER_PAGINATION.totals && MANAGE_SERVER_PAGINATION.totals[tab]) || 0);
      return tot > Number(MANAGE_SERVER_PAGINATION.cap || 500);
    }

    function mergeManageServerItems(tab, items) {
      const targetKeyMap = {
        doctor: 'LIVE_MANAGE_DOCTORS',
        institution: 'LIVE_MANAGE_INSTITUTIONS',
        event: 'LIVE_MANAGE_EVENTS',
        category: 'LIVE_MANAGE_CATEGORIES',
        user: 'LIVE_MANAGE_USERS',
      };
      const key = targetKeyMap[tab];
      if (!key || !Array.isArray(window[key])) return;
      const existingIds = new Set(window[key].map(x => x.id));
      items.forEach(item => {
        if (item && item.id && !existingIds.has(item.id)) {
          window[key].push(item);
        }
      });
    }

    function buildManageQueryParams(tab, pageNum) {
      const params = new URLSearchParams({
        page: String(pageNum || 1),
        per_page: String((managePagination[tab] && managePagination[tab].limit) || 10),
      });
      if (tab === 'doctor') {
        params.set('q', (document.getElementById('searchManageDoctorInput')?.value || '').trim());
        params.set('province', document.getElementById('manageDoctorProvFilter')?.value || 'ALL');
        params.set('status', document.getElementById('manageDoctorStatusFilter')?.value || 'ALL');
      } else if (tab === 'institution') {
        params.set('q', (document.getElementById('searchManageInstInput')?.value || '').trim());
        params.set('province', document.getElementById('manageInstProvFilter')?.value || 'ALL');
        params.set('type', document.getElementById('manageInstTypeFilter')?.value || 'ALL');
      } else if (tab === 'event') {
        params.set('q', (document.getElementById('searchManageEventInput')?.value || '').trim());
        params.set('type', document.getElementById('manageEventTypeFilter')?.value || 'ALL');
        params.set('status', document.getElementById('manageEventStatusFilter')?.value || 'ALL');
      } else if (tab === 'category') {
        params.set('q', (document.getElementById('searchManageCatInput')?.value || '').trim());
        params.set('type', document.getElementById('manageCatTypeFilter')?.value || 'ALL');
        params.set('status', document.getElementById('manageCatStatusFilter')?.value || 'ALL');
      } else if (tab === 'user') {
        params.set('q', (document.getElementById('searchManageUserInput')?.value || '').trim());
        params.set('role', document.getElementById('manageUserRoleFilter')?.value || 'ALL');
        params.set('status', document.getElementById('manageUserStatusFilter')?.value || 'ALL');
      }
      return params;
    }

    async function fetchManageTabFromServer(tab, pageNum = 1) {
      if (!isManageServerMode(tab)) return false;
      if (serverManageCtrl[tab]) serverManageCtrl[tab].abort();
      serverManageCtrl[tab] = new AbortController();
      const qs = buildManageQueryParams(tab, pageNum);
      try {
        const res = await fetch(`${MANAGE_SERVER_PAGINATION.api_base}/${encodeURIComponent(tab)}?${qs.toString()}`, {
          headers: { 'Accept': 'application/json' },
          signal: serverManageCtrl[tab].signal,
        });
        const payload = await res.json();
        if (res.ok && payload.success && Array.isArray(payload.data)) {
          serverManageMeta[tab] = payload.meta || { total: payload.data.length, page: pageNum, per_page: managePagination[tab].limit, last_page: 1 };
          mergeManageServerItems(tab, payload.data);
          triggerTabRender(tab, false, true);
          return true;
        }
      } catch (err) {
        if (err && err.name === 'AbortError') return true;
      }
      return false;
    }

    function resolveManagePageSlice(tab, filteredList, resetPage = true, isServerPage = false) {
      if (resetPage) managePagination[tab].page = 1;
      const list = filteredList || getDefaultListForTab(tab);
      currentFilteredCache[tab] = list;
      const srvMeta = isServerPage ? serverManageMeta[tab] : null;
      if (srvMeta) {
        managePagination[tab].total = Number(srvMeta.total || list.length);
        managePagination[tab].page = Number(srvMeta.page || 1);
        const perPage = Number(srvMeta.per_page || managePagination[tab].limit || 10);
        const totalPages = Math.max(1, Number(srvMeta.last_page || 1));
        const start = (managePagination[tab].page - 1) * perPage;
        const end = Math.min(start + list.length, managePagination[tab].total);
        return { totalPages, start, end, rows: list };
      }
      managePagination[tab].total = list.length;
      const totalPages = Math.max(1, Math.ceil(managePagination[tab].total / managePagination[tab].limit));
      if (managePagination[tab].page > totalPages) managePagination[tab].page = totalPages;
      if (managePagination[tab].page < 1) managePagination[tab].page = 1;
      const start = (managePagination[tab].page - 1) * managePagination[tab].limit;
      const end = Math.min(start + managePagination[tab].limit, managePagination[tab].total);
      return { totalPages, start, end, rows: list.slice(start, end) };
    }

    function changeManagePageTab(tab, p) {
      if (isManageServerMode(tab)) {
        fetchManageTabFromServer(tab, p);
        return;
      }
      const list = currentFilteredCache[tab] || getDefaultListForTab(tab);
      const totalPages = Math.max(1, Math.ceil(list.length / managePagination[tab].limit));
      if (p < 1) p = 1;
      if (p > totalPages) p = totalPages;
      managePagination[tab].page = p;
      triggerTabRender(tab, false);
    }

    function setManagePageLimitTab(tab, limit) {
      managePagination[tab].limit = parseInt(limit, 10) || 10;
      managePagination[tab].page = 1;
      if (isManageServerMode(tab)) {
        fetchManageTabFromServer(tab, 1);
        return;
      }
      triggerTabRender(tab, false);
    }

    function getDefaultListForTab(tab) {
      if (tab === 'doctor') return window.LIVE_MANAGE_DOCTORS || [];
      if (tab === 'institution') return window.LIVE_MANAGE_INSTITUTIONS || [];
      if (tab === 'branch') return window.LIVE_MANAGE_BRANCHES || [];
      if (tab === 'event') return window.LIVE_MANAGE_EVENTS || [];
      if (tab === 'category') return window.LIVE_MANAGE_CATEGORIES || [];
      if (tab === 'user') return window.LIVE_MANAGE_USERS || [];
      return [];
    }

    function triggerTabRender(tab, resetPage = false, isServerPage = false) {
      if (tab === 'doctor') renderManageDoctorTable(currentFilteredCache.doctor, resetPage, isServerPage);
      if (tab === 'institution') renderManageInstTable(currentFilteredCache.institution, resetPage, isServerPage);
      if (tab === 'branch') renderManageBranchTable(currentFilteredCache.branch, resetPage, isServerPage);
      if (tab === 'event') renderManageEventTable(currentFilteredCache.event, resetPage, isServerPage);
      if (tab === 'category') renderManageCatTable(currentFilteredCache.category, resetPage, isServerPage);
      if (tab === 'user') renderManageUserTable(currentFilteredCache.user, resetPage, isServerPage);
    }

    // ==========================================
    // TAB 1: DOCTOR (PERSIS FORMAT DOCTORS.HTML)
    // ==========================================
    function renderManageDoctorTable(filteredList, resetPage = true, isServerPage = false) {
      const { totalPages, start, end, rows: pageDoctors } = resolveManagePageSlice('doctor', filteredList, resetPage, isServerPage);

      const tbody = document.getElementById('manageDoctorTableBody');
      const mobileContainer = document.getElementById('manageDoctorMobileCards');
      const counterEl = document.getElementById('manageDoctorCounter');
      if (counterEl) counterEl.innerText = managePagination.doctor.total;
      if (!tbody && !mobileContainer) return;

      if (pageDoctors.length === 0) {
        if (tbody) {
          tbody.innerHTML = `
            <tr>
              <td colspan="7" class="py-14 px-4 text-center">
                <div class="flex flex-col items-center justify-center gap-2.5 max-w-sm mx-auto">
                  <div class="w-12 h-12 rounded-2xl bg-slate-50 border border-slate-200/80 text-slate-400 flex items-center justify-center shadow-2xs">
                    <span class="material-symbols-outlined text-2xl">person_off</span>
                  </div>
                  <div class="font-extrabold text-sm text-slate-800">Tidak Ada Data Dokter</div>
                  <p class="text-xs text-slate-500 leading-relaxed">
                    Tidak ditemukan data dokter spesialis yang sesuai dengan kriteria pencarian atau filter yang dipilih.
                  </p>
                  ${canManageTab('doctor', 'create') ? `<button type="button" data-rbac="btn.manage.doctor.create" onclick="openAddModal()" class="mt-1 px-3.5 py-1.5 rounded-xl bg-emerald-50 hover:bg-emerald-100 text-[#16b3ac] border border-emerald-200 font-bold text-xs transition inline-flex items-center gap-1.5 shadow-2xs cursor-pointer rbac-write">
                    <span class="material-symbols-outlined text-sm">person_add</span>
                    <span>Tambah Dokter Baru</span>
                  </button>` : ''}
                </div>
              </td>
            </tr>
          `;
        }
        if (mobileContainer) {
          mobileContainer.innerHTML = `
            <div class="py-12 px-4 text-center">
              <div class="flex flex-col items-center justify-center gap-2.5 max-w-xs mx-auto">
                <div class="w-10 h-10 rounded-xl bg-slate-50 border border-slate-200 text-slate-400 flex items-center justify-center shadow-2xs">
                  <span class="material-symbols-outlined text-xl">person_off</span>
                </div>
                <div class="font-extrabold text-xs text-slate-800">Tidak Ada Data Dokter</div>
                <p class="text-[11px] text-slate-500">Tidak ada dokter yang cocok dengan filter saat ini.</p>
              </div>
            </div>
          `;
        }
      } else {
        // Desktop & Tablet Rows
        if (tbody) {
          tbody.innerHTML = pageDoctors.map(d => {
            const escM = window.pogiEscapeHtml;
            const isDocActive = (d.is_active === true || d.status === 'Active' || d.status === 'ACTIVE' || d.status === 'Aktif' || d.raw_status === 'ACTIVE');
            const statusBadge = isDocActive
              ? '<span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[10px] font-extrabold bg-emerald-50 text-emerald-700 border border-emerald-200"><span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>Active</span>'
              : '<span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[10px] font-extrabold bg-slate-100 text-slate-600 border border-slate-200"><span class="w-1.5 h-1.5 rounded-full bg-slate-400"></span>Non-Active</span>';

            const initials = escM(d.initials || d.avatar || 'DR');
            const hospital = escM(d.hospital || d.institution || '-');
            const strNumber = escM(d.str_number || d.str || '-');
            const phone = escM(d.phone || d.whatsapp_number || '-');
            const email = escM(d.email || '-');
            const picAdmin = escM(d.assigned_to || d.assigned_pic_name || '');
            const periodStr = escM(`${d.period_start || '2026-01-01'} s/d ${d.period_end || '2030-12-31'}`);
            const plataranUser = escM(d.plataran_sehat_username || '');

            return `
              <tr class="hover:bg-slate-50/80 transition">
                <td class="py-2.5 px-3">
                  <div class="flex items-center gap-2.5 min-w-0">
                    <div class="w-8 h-8 rounded-full bg-slate-100 border border-slate-200 text-[#16b3ac] font-black text-xs flex items-center justify-center shrink-0">
                      ${initials}
                    </div>
                    <div class="min-w-0">
                      <div class="font-bold text-slate-900 text-xs leading-snug break-words max-w-[190px]">${escM(d.name)}</div>
                      <div class="font-mono text-[10px] text-slate-500 mt-0.5">STR: ${strNumber}</div>
                    </div>
                  </div>
                </td>
                <td class="py-2.5 px-3">
                  <div class="flex items-center gap-1 font-medium text-slate-700 text-[11px] whitespace-nowrap">
                    <span class="material-symbols-outlined text-[13px] text-emerald-600 shrink-0">call</span>
                    <span>${phone}</span>
                  </div>
                  <div class="flex items-center gap-1 text-[10px] text-slate-400 truncate max-w-[155px] mt-0.5">
                    <span class="material-symbols-outlined text-[12px] text-slate-400 shrink-0">mail</span>
                    <span class="truncate">${email}</span>
                  </div>
                  ${plataranUser
                    ? `<div class="text-[10px] font-semibold text-sky-700 truncate max-w-[155px] mt-0.5">LMS: ${plataranUser}</div>`
                    : `<div class="text-[10px] text-slate-400 mt-0.5">LMS: Belum disetel</div>`}
                </td>
                <td class="py-2.5 px-3">
                  <div class="font-semibold text-slate-800 text-xs leading-snug">${escM(d.province || '-')}</div>
                  <div class="text-[10px] text-slate-500 break-words max-w-[165px] mt-0.5">${hospital}</div>
                </td>
                <td class="py-2.5 px-3">
                  ${picAdmin
                    ? `<span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-lg text-[10px] font-semibold bg-emerald-50 text-emerald-800 border border-emerald-200 whitespace-nowrap">
                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 shrink-0"></span>
                        <span class="truncate max-w-[105px]">${picAdmin}</span>
                       </span>`
                    : `<span class="inline-flex items-center gap-1 px-2 py-0.5 rounded text-[10px] font-medium text-slate-400 bg-slate-50 border border-slate-200 whitespace-nowrap">
                        <span class="w-1.5 h-1.5 rounded-full bg-slate-300 shrink-0"></span>Belum Ditugaskan
                       </span>`}
                </td>
                <td class="py-2.5 px-3 whitespace-nowrap">
                  <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-lg bg-slate-50 border border-slate-200 text-[10px] font-mono text-slate-700">
                    ${periodStr}
                  </span>
                </td>
                <td class="py-2.5 px-2.5 text-center whitespace-nowrap">${statusBadge}</td>
                <td class="py-2.5 px-2.5 text-center whitespace-nowrap">
                  ${renderManageTableActions('doctor', d.id)}
                </td>
              </tr>
            `;
          }).join('');
        }

        // Mobile Touch Cards
        if (mobileContainer) {
          mobileContainer.innerHTML = pageDoctors.map(d => {
            const escM = window.pogiEscapeHtml;
            const isDocActive = (d.is_active === true || d.status === 'Active' || d.status === 'ACTIVE' || d.status === 'Aktif' || d.raw_status === 'ACTIVE');
            const initials = escM(d.initials || d.avatar || 'DR');
            const hospital = escM(d.hospital || d.institution || '-');
            const strNumber = escM(d.str_number || d.str || '-');
            const phone = escM(d.phone || d.whatsapp_number || '-');
            const picAdmin = escM(d.assigned_to || d.assigned_pic_name || '');
            const periodStr = escM(`${d.period_start || '2026-01-01'} - ${d.period_end || '2030-12-31'}`);
            const plataranUser = escM(d.plataran_sehat_username || '');

            return `
              <div class="p-4 rounded-2xl bg-white border border-slate-200/90 shadow-2xs space-y-3">
                <div class="flex items-start justify-between gap-2.5">
                  <div class="flex items-center gap-3 min-w-0">
                    <div class="w-10 h-10 rounded-full bg-slate-100 border border-slate-200 text-[#16b3ac] font-black text-sm flex items-center justify-center shrink-0 shadow-2xs">
                      ${initials}
                    </div>
                    <div class="min-w-0">
                      <div class="font-bold text-slate-900 text-sm leading-snug truncate">${escM(d.name)}</div>
                      <div class="text-[11px] text-slate-500 font-medium truncate mt-0.5">${hospital}</div>
                    </div>
                  </div>
                  <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[10px] font-extrabold ${isDocActive ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : 'bg-slate-100 text-slate-600 border-slate-200'} border shrink-0">
                    <span class="w-1.5 h-1.5 rounded-full ${isDocActive ? 'bg-emerald-500' : 'bg-slate-400'}"></span>
                    ${isDocActive ? 'Active' : 'Non-Active'}
                  </span>
                </div>
                <div class="text-xs text-slate-600 bg-slate-50/80 p-3 rounded-xl border border-slate-100 space-y-1.5">
                  <div class="flex justify-between items-center text-[11px]">
                    <span class="text-slate-400 font-medium">Nomor STR</span>
                    <span class="font-mono font-bold text-slate-800">${strNumber}</span>
                  </div>
                  <div class="flex justify-between items-center text-[11px]">
                    <span class="text-slate-400 font-medium">Kontak (WA)</span>
                    <span class="font-semibold text-slate-800 flex items-center gap-1">
                      <span class="material-symbols-outlined text-[13px] text-emerald-600">call</span>
                      <span>${phone}</span>
                    </span>
                  </div>
                  <div class="flex justify-between items-center text-[11px]">
                    <span class="text-slate-400 font-medium">Wilayah</span>
                    <span class="font-bold text-slate-800">${escM(d.province || '-')}</span>
                  </div>
                  <div class="flex justify-between items-center text-[11px]">
                    <span class="text-slate-400 font-medium">PIC Admin</span>
                    ${picAdmin 
                      ? `<span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md bg-emerald-50 text-emerald-700 font-bold text-[10px] border border-emerald-200">
                          <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>${picAdmin}
                         </span>`
                      : `<span class="text-slate-400 text-[10px]">Belum Ditugaskan</span>`
                    }
                  </div>
                  <div class="flex justify-between items-center text-[11px]">
                    <span class="text-slate-400 font-medium">Periode SKP</span>
                    <span class="font-medium text-slate-700">${periodStr}</span>
                  </div>
                  <div class="flex justify-between items-center text-[11px]">
                    <span class="text-slate-400 font-medium">LMS Plataran</span>
                    ${plataranUser
                      ? `<span class="inline-flex items-center gap-1 text-sky-700 font-bold text-[11px]">
                          <span class="material-symbols-outlined text-[13px] text-sky-500">account_circle</span>
                          <span class="truncate max-w-[140px]">${plataranUser}</span>
                         </span>`
                      : `<span class="text-slate-400 text-[10px] flex items-center gap-1"><span class="material-symbols-outlined text-[12px]">lock</span>Belum Disetel</span>`
                    }
                  </div>
                </div>
                ${renderManageCardActions('doctor', d.id)}
              </div>
            `;
          }).join('');
        }
      }

      renderMedCredPaginationControls({
        containerId: 'manageDoctorPagination',
        currentPage: managePagination.doctor.page,
        totalPages,
        totalItems: managePagination.doctor.total,
        startIdx: managePagination.doctor.total === 0 ? 0 : start + 1,
        endIdx: end,
        itemLabel: 'dokter Obgyn terdaftar di database nasional POGI',
        onPageChangeFn: "changeManagePageTab.bind(null, 'doctor')",
        onLimitChangeFn: "setManagePageLimitTab.bind(null, 'doctor')",
        currentLimit: managePagination.doctor.limit,
        limits: [10, 25, 50, 100]
      });
    }

    function filterManageDoctorTable() {
      if (isManageServerMode('doctor')) {
        fetchManageTabFromServer('doctor', 1);
        return;
      }
      const q = (document.getElementById('searchManageDoctorInput')?.value || '').toLowerCase();
      const prov = document.getElementById('manageDoctorProvFilter')?.value || 'ALL';
      const stat = document.getElementById('manageDoctorStatusFilter')?.value || 'ALL';

      const all = getDefaultListForTab('doctor');
      const filtered = all.filter(d => {
        const matchQ = (d.name || '').toLowerCase().includes(q) || (d.nik && d.nik.includes(q)) || (d.pogiId && d.pogiId.toLowerCase().includes(q)) || (d.strNumber && d.strNumber.includes(q));
        const matchProv = prov === 'ALL' || d.branch === prov || d.branch_name === prov || d.province === prov;
        const isDocActive = (d.is_active === true || d.status === 'Active' || d.status === 'ACTIVE' || d.status === 'Aktif' || d.raw_status === 'ACTIVE');
        let matchStat = true;
        if (stat === 'ACTIVE') {
          matchStat = isDocActive;
        } else if (stat === 'INACTIVE') {
          matchStat = !isDocActive;
        }
        return matchQ && matchProv && matchStat;
      });

      renderManageDoctorTable(filtered, true);
    }

    function resetManageDoctorFilters() {
      document.getElementById('searchManageDoctorInput').value = '';
      if (window.jQuery) {
        $('#manageDoctorProvFilter').val('ALL').trigger('change');
        $('#manageDoctorStatusFilter').val('ALL').trigger('change');
      } else {
        document.getElementById('manageDoctorProvFilter').value = 'ALL';
        document.getElementById('manageDoctorStatusFilter').value = 'ALL';
      }
      renderManageDoctorTable(null, true);
    }

    // ==========================================
    // TAB 2: INSTITUTION (PERSIS DENGAN FORMAT DOKTER)
    // ==========================================
    function renderManageInstTable(filteredList, resetPage = true, isServerPage = false) {
      const { totalPages, start, end, rows: pageInst } = resolveManagePageSlice('institution', filteredList, resetPage, isServerPage);

      const tbody = document.getElementById('manageInstTableBody');
      const mobileContainer = document.getElementById('manageInstMobileCards');
      const counterEl = document.getElementById('manageInstCounter');
      if (counterEl) counterEl.innerText = managePagination.institution.total;
      if (!tbody && !mobileContainer) return;

      if (pageInst.length === 0) {
        if (tbody) {
          tbody.innerHTML = `
            <tr>
              <td colspan="7" class="py-14 px-4 text-center">
                <div class="flex flex-col items-center justify-center gap-2.5 max-w-sm mx-auto">
                  <div class="w-12 h-12 rounded-2xl bg-slate-50 border border-slate-200/80 text-slate-400 flex items-center justify-center shadow-2xs">
                    <span class="material-symbols-outlined text-2xl">domain_disabled</span>
                  </div>
                  <div class="font-extrabold text-sm text-slate-800">Tidak Ada Rumah Sakit / Faskes</div>
                  <p class="text-xs text-slate-500 leading-relaxed">
                    Tidak ditemukan fasilitas kesehatan atau rumah sakit yang sesuai dengan filter wilayah atau kata kunci pencarian.
                  </p>
                  ${canManageTab('institution', 'create') ? `<button type="button" data-rbac="btn.manage.institution.create" onclick="openAddModal()" class="mt-1 px-3.5 py-1.5 rounded-xl bg-emerald-50 hover:bg-emerald-100 text-[#16b3ac] border border-emerald-200 font-bold text-xs transition inline-flex items-center gap-1.5 shadow-2xs cursor-pointer rbac-write">
                    <span class="material-symbols-outlined text-sm">add_business</span>
                    <span>Tambah Faskes Baru</span>
                  </button>` : ''}
                </div>
              </td>
            </tr>
          `;
        }
        if (mobileContainer) {
          mobileContainer.innerHTML = `
            <div class="py-12 px-4 text-center">
              <div class="flex flex-col items-center justify-center gap-2.5 max-w-xs mx-auto">
                <div class="w-10 h-10 rounded-xl bg-slate-50 border border-slate-200 text-slate-400 flex items-center justify-center shadow-2xs">
                  <span class="material-symbols-outlined text-xl">domain_disabled</span>
                </div>
                <div class="font-extrabold text-xs text-slate-800">Tidak Ada Data Faskes</div>
                <p class="text-[11px] text-slate-500">Tidak ada rumah sakit yang cocok dengan filter saat ini.</p>
              </div>
            </div>
          `;
        }
      } else {
        // Desktop / Tablet Rows
        if (tbody) {
          const escM = window.pogiEscapeHtml;
          tbody.innerHTML = pageInst.map(inst => `
            <tr class="hover:bg-slate-50/80 transition">
              <td class="py-2.5 px-3">
                <div class="flex items-center gap-2 min-w-0">
                  <div class="w-8 h-8 rounded-xl bg-slate-100 border border-slate-200 text-[#16b3ac] font-black text-xs flex items-center justify-center shrink-0">
                    <span class="material-symbols-outlined text-sm">local_hospital</span>
                  </div>
                  <div class="min-w-0">
                    <div class="font-bold text-slate-900 text-xs break-words max-w-[200px]">${escM(inst.name)}</div>
                    ${inst.code ? `<div class="text-[10px] text-slate-400 font-mono">Kode RS: ${escM(inst.code)}</div>` : ''}
                  </div>
                </div>
              </td>
              <td class="py-2.5 px-2.5 whitespace-nowrap">
                <span class="px-2 py-0.5 rounded-md bg-slate-100 text-slate-700 text-[10px] font-bold">${escM(inst.type || 'RS Jejaring')}</span>
                ${inst.hospital_class ? `<span class="ml-1 text-[10px] font-bold text-slate-500">Kls ${escM(inst.hospital_class)}</span>` : ''}
              </td>
              <td class="py-2.5 px-2.5">
                <div class="text-xs font-semibold text-slate-800">${escM(inst.province)}</div>
                <div class="text-[10px] text-slate-500 truncate max-w-[140px]">${escM(inst.city || inst.address || '-')}</div>
              </td>
              <td class="py-2.5 px-2.5 text-center whitespace-nowrap">
                <span class="px-2 py-0.5 rounded-full bg-emerald-50 text-[#16b3ac] font-bold text-[11px] border border-emerald-200">${Number(inst.doctorsCount || 0)} Dokter</span>
              </td>
              <td class="py-2.5 px-2.5 text-center whitespace-nowrap">
                ${(() => {
                  const isAct = (inst.is_active === true || inst.status === 'Aktif' || inst.status === 'ACTIVE' || inst.status === 'Aktif Bekerjasama');
                  return `<span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold ${isAct ? 'bg-emerald-100 text-emerald-800 border-emerald-200' : 'bg-slate-100 text-slate-600 border-slate-200'} border">
                    <span class="w-1.5 h-1.5 rounded-full ${isAct ? 'bg-emerald-600' : 'bg-slate-400'}"></span>
                    ${isAct ? 'Aktif' : 'Nonaktif'}
                  </span>`;
                })()}
              </td>
              <td class="py-2.5 px-2.5 text-[10px] text-slate-500 whitespace-nowrap">${escM(inst.lastActivity || '-')}</td>
              <td class="py-2.5 px-2.5 text-center whitespace-nowrap">
                ${renderManageTableActions('institution', inst.id)}
              </td>
            </tr>
          `).join('');
        }

        // Mobile Touch Cards
        if (mobileContainer) {
          const escM = window.pogiEscapeHtml;
          mobileContainer.innerHTML = pageInst.map(inst => {
            const isAct = (inst.is_active === true || inst.status === 'Aktif' || inst.status === 'ACTIVE' || inst.status === 'Aktif Bekerjasama');
            return `
              <div class="p-4 rounded-2xl bg-white border border-slate-200/90 shadow-2xs space-y-3">
                <div class="flex items-start justify-between gap-2.5">
                  <div class="flex items-center gap-3 min-w-0">
                    <div class="w-10 h-10 rounded-xl bg-slate-100 border border-slate-200 text-[#16b3ac] font-black text-sm flex items-center justify-center shrink-0 shadow-2xs">
                      <span class="material-symbols-outlined text-lg">local_hospital</span>
                    </div>
                    <div class="min-w-0">
                      <div class="font-bold text-slate-900 text-sm leading-snug truncate">${escM(inst.name)}</div>
                      <div class="text-[11px] text-slate-500 font-medium truncate mt-0.5">${escM(inst.type || 'RS Jejaring')} ${inst.hospital_class ? '&bull; Kelas ' + escM(inst.hospital_class) : ''}</div>
                    </div>
                  </div>
                  <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[10px] font-extrabold ${isAct ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : 'bg-slate-100 text-slate-600 border-slate-200'} border shrink-0">
                    <span class="w-1.5 h-1.5 rounded-full ${isAct ? 'bg-emerald-500' : 'bg-slate-400'}"></span>
                    ${isAct ? 'Aktif' : 'Nonaktif'}
                  </span>
                </div>
                <div class="text-xs text-slate-600 bg-slate-50/80 p-3 rounded-xl border border-slate-100 space-y-1.5">
                  <div class="flex justify-between items-center text-[11px]">
                    <span class="text-slate-400 font-medium">Wilayah</span>
                    <span class="font-bold text-slate-800">${escM(inst.province)}</span>
                  </div>
                  <div class="flex justify-between items-center text-[11px]">
                    <span class="text-slate-400 font-medium">Alamat / Kota</span>
                    <span class="font-medium text-slate-700 truncate max-w-[180px]">${escM(inst.city || inst.address || '-')}</span>
                  </div>
                  <div class="flex justify-between items-center text-[11px]">
                    <span class="text-slate-400 font-medium">Total Dokter Terdaftar</span>
                    <span class="font-bold text-[#16b3ac]">${Number(inst.doctorsCount || 0)} Dokter</span>
                  </div>
                </div>
                ${renderManageCardActions('institution', inst.id)}
              </div>
            `;
          }).join('');
        }
      }

      renderMedCredPaginationControls({
        containerId: 'manageInstPagination',
        currentPage: managePagination.institution.page,
        totalPages,
        totalItems: managePagination.institution.total,
        startIdx: managePagination.institution.total === 0 ? 0 : start + 1,
        endIdx: end,
        itemLabel: 'faskes jejaring POGI',
        onPageChangeFn: "changeManagePageTab.bind(null, 'institution')",
        onLimitChangeFn: "setManagePageLimitTab.bind(null, 'institution')",
        currentLimit: managePagination.institution.limit,
        limits: [10, 25, 50]
      });
    }

    function filterManageInstTable() {
      if (isManageServerMode('institution')) {
        fetchManageTabFromServer('institution', 1);
        return;
      }
      const q = (document.getElementById('searchManageInstInput')?.value || '').toLowerCase();
      const prov = document.getElementById('manageInstProvFilter')?.value || 'ALL';
      const type = document.getElementById('manageInstTypeFilter')?.value || 'ALL';
      const all = getDefaultListForTab('institution');
      const filtered = all.filter(i => {
        const matchQ = (i.name || '').toLowerCase().includes(q) || (i.address || '').toLowerCase().includes(q) || (i.code || '').toLowerCase().includes(q);
        const matchProv = prov === 'ALL' || i.branch_name === prov || i.branch === prov || i.province === prov;
        const iType = (i.institution_type || i.type || '').trim().toLowerCase();
        const matchType = type === 'ALL' || iType === type.trim().toLowerCase();
        return matchQ && matchProv && matchType;
      });
      renderManageInstTable(filtered, true);
    }

    function resetManageInstFilters() {
      document.getElementById('searchManageInstInput').value = '';
      if (window.jQuery) {
        $('#manageInstProvFilter').val('ALL').trigger('change');
        $('#manageInstTypeFilter').val('ALL').trigger('change');
      } else {
        document.getElementById('manageInstProvFilter').value = 'ALL';
        document.getElementById('manageInstTypeFilter').value = 'ALL';
      }
      renderManageInstTable(null, true);
    }

    function renderManageBranchTable(filteredList, resetPage = true, isServerPage = false) {
      const { totalPages, start, end, rows: pagedItems } = resolveManagePageSlice('branch', filteredList, resetPage, isServerPage);
      const totalItems = managePagination.branch.total;
      const tbody = document.getElementById('manageBranchTableBody');
      const mobileContainer = document.getElementById('manageBranchMobileCards');
      const esc = window.pogiEscapeHtml;

      if (pagedItems.length === 0) {
        if (tbody) tbody.innerHTML = '<tr><td colspan="7" class="py-12 text-center text-slate-400">Tidak ada cabang POGI yang sesuai filter.</td></tr>';
        if (mobileContainer) mobileContainer.innerHTML = '<div class="py-10 text-center text-xs text-slate-400">Tidak ada cabang POGI yang sesuai filter.</div>';
      } else {
        if (tbody) {
          tbody.innerHTML = pagedItems.map((b, idx) => {
            const lat = b.latitude !== null && b.latitude !== undefined && b.latitude !== '' ? Number(b.latitude).toFixed(4) : '-';
            const lng = b.longitude !== null && b.longitude !== undefined && b.longitude !== '' ? Number(b.longitude).toFixed(4) : '-';
            const docCnt = Number(b.doctor_count ?? 0);
            const instCnt = Number(b.institutions_count ?? 0);
            return `
              <tr class="hover:bg-slate-50 transition border-b border-slate-100">
                <td class="py-3 px-3 text-center text-slate-400 font-mono text-[11px]">${start + idx + 1}</td>
                <td class="py-3 px-3">
                  <div class="font-bold text-slate-900">${esc(b.branch_name || '-')}</div>
                  <div class="text-[10px] text-slate-400 font-mono">${esc(b.branch_code || '-')} • ${esc(b.province_name || '-')}</div>
                </td>
                <td class="py-3 px-3">
                  <div class="text-xs font-semibold text-emerald-700">${esc(b.chair_name || '-')}</div>
                  <div class="text-[10px] text-slate-400">${esc(b.chair_title || 'Ketua Cabang')}</div>
                </td>
                <td class="py-3 px-3 max-w-[260px]">
                  <div class="text-xs font-semibold text-slate-700">${esc(b.contact_phone || '-')}</div>
                  <div class="text-[10px] text-[#16b3ac] truncate">${esc(b.contact_email || '-')}</div>
                  <div class="text-[10px] text-slate-400 line-clamp-1">${esc(b.secretariat_address || '-')}</div>
                </td>
                <td class="py-3 px-3 font-mono text-[11px] text-slate-600">${lat}, ${lng}</td>
                <td class="py-3 px-3 text-center">
                  <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">${docCnt} Dr / ${instCnt} RS</span>
                </td>
                <td class="py-3 px-3 text-center whitespace-nowrap">${renderManageTableActions('branch', b.id)}</td>
              </tr>`;
          }).join('');
        }
        if (mobileContainer) {
          mobileContainer.innerHTML = pagedItems.map(b => {
            const docCnt = Number(b.doctor_count ?? 0);
            return `
              <div class="p-3.5 rounded-2xl border border-slate-200 bg-white shadow-2xs space-y-2">
                <div class="flex items-start justify-between gap-2">
                  <div>
                    <div class="font-bold text-slate-900 text-xs">${esc(b.branch_name || '-')}</div>
                    <div class="text-[10px] text-slate-400 font-mono">${esc(b.branch_code || '-')}</div>
                  </div>
                  <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">${docCnt} Dr</span>
                </div>
                <div class="text-[11px] font-semibold text-emerald-700">${esc(b.chair_name || '-')}</div>
                <div class="text-[10px] text-slate-500">${esc(b.contact_phone || '-')} • ${esc(b.contact_email || '-')}</div>
                ${renderManageCardActions('branch', b.id)}
              </div>`;
          }).join('');
        }
      }
      renderMedCredPaginationControls({
        containerId: 'manageBranchPagination',
        currentPage: managePagination.branch.page,
        totalPages,
        totalItems,
        startIdx: totalItems === 0 ? 0 : start + 1,
        endIdx: end,
        itemLabel: 'cabang POGI',
        onPageChangeFn: 'changeManageBranchPage',
        onLimitChangeFn: 'setManageBranchPageLimit',
        currentLimit: managePagination.branch.limit,
        limits: [10, 25, 50]
      });
    }

    function changeManageBranchPage(p) { changeManagePageTab('branch', p); }
    function setManageBranchPageLimit(limit) { setManagePageLimitTab('branch', limit); }

    function filterManageBranchTable() {
      const q = (document.getElementById('searchManageBranchInput')?.value || '').toLowerCase();
      const all = getDefaultListForTab('branch');
      const filtered = all.filter(b =>
        (b.branch_name || '').toLowerCase().includes(q) ||
        (b.branch_code || '').toLowerCase().includes(q) ||
        (b.chair_name || '').toLowerCase().includes(q) ||
        (b.contact_email || '').toLowerCase().includes(q) ||
        (b.contact_phone || '').toLowerCase().includes(q)
      );
      currentFilteredCache.branch = filtered;
      renderManageBranchTable(filtered, true);
    }

    function resetManageBranchFilters() {
      const el = document.getElementById('searchManageBranchInput');
      if (el) el.value = '';
      currentFilteredCache.branch = null;
      renderManageBranchTable(null, true);
    }

    // ==========================================
    // TAB 3: SKP EVENT (PERSIS FORMAT DOKTER)
    // ==========================================
    function renderManageEventTable(filteredList, resetPage = true, isServerPage = false) {
      const { totalPages, start, end, rows: pageEvents } = resolveManagePageSlice('event', filteredList, resetPage, isServerPage);

      const tbody = document.getElementById('manageEventTableBody');
      const mobileContainer = document.getElementById('manageEventMobileCards');
      const counterEl = document.getElementById('manageEventCounter');
      if (counterEl) counterEl.innerText = managePagination.event.total;
      if (!tbody && !mobileContainer) return;

      if (pageEvents.length === 0) {
        if (tbody) {
          tbody.innerHTML = `
            <tr>
              <td colspan="7" class="py-14 px-4 text-center">
                <div class="flex flex-col items-center justify-center gap-2.5 max-w-sm mx-auto">
                  <div class="w-12 h-12 rounded-2xl bg-slate-50 border border-slate-200/80 text-slate-400 flex items-center justify-center shadow-2xs">
                    <span class="material-symbols-outlined text-2xl">event_busy</span>
                  </div>
                  <div class="font-extrabold text-sm text-slate-800">Tidak Ada Kegiatan SKP</div>
                  <p class="text-xs text-slate-500 leading-relaxed">
                    Tidak ditemukan kegiatan ilmiah atau event SKP yang cocok dengan kriteria filter ranah atau pencarian.
                  </p>
                  ${canManageTab('event', 'create') ? `<button type="button" data-rbac="btn.manage.event.create" onclick="openAddModal()" class="mt-1 px-3.5 py-1.5 rounded-xl bg-emerald-50 hover:bg-emerald-100 text-[#16b3ac] border border-emerald-200 font-bold text-xs transition inline-flex items-center gap-1.5 shadow-2xs cursor-pointer rbac-write">
                    <span class="material-symbols-outlined text-sm">add_circle</span>
                    <span>Tambah Event Baru</span>
                  </button>` : ''}
                </div>
              </td>
            </tr>
          `;
        }
        if (mobileContainer) {
          mobileContainer.innerHTML = `
            <div class="py-12 px-4 text-center">
              <div class="flex flex-col items-center justify-center gap-2.5 max-w-xs mx-auto">
                <div class="w-10 h-10 rounded-xl bg-slate-50 border border-slate-200 text-slate-400 flex items-center justify-center shadow-2xs">
                  <span class="material-symbols-outlined text-xl">event_busy</span>
                </div>
                <div class="font-extrabold text-xs text-slate-800">Tidak Ada Data Kegiatan</div>
                <p class="text-[11px] text-slate-500">Tidak ada event SKP yang cocok dengan filter saat ini.</p>
              </div>
            </div>
          `;
        }
      } else {
        // Desktop / Tablet Rows
        if (tbody) {
          const escM = window.pogiEscapeHtml;
          tbody.innerHTML = pageEvents.map(e => {
            let badgeColor = 'bg-sky-100 text-sky-800 border-sky-200';
            if (e.type === 'Pembelajaran') badgeColor = 'bg-emerald-100 text-emerald-800 border-emerald-200';
            if (e.type === 'Pengabdian') badgeColor = 'bg-amber-100 text-amber-800 border-amber-200';
            const typeBadge = e.typeBadge || badgeColor;
            const eventTitle = escM(e.title || e.name || 'Kegiatan SKP POGI');
            const eventCategory = escM(e.category || e.venue || 'Pelatihan');
            const creditsVal = escM(e.creditsDisplay || (e.credits ? e.credits.toString().replace('.', ',') : '1'));
            const docCount = escM(e.doctors ? e.doctors.replace('done', 'selesai') : ((e.doctorsCompleted || 0) + ' / 100 selesai'));

            return `
              <tr class="hover:bg-slate-50/80 transition">
                <td class="py-2.5 px-3">
                  <div class="font-bold text-slate-900 text-xs leading-snug break-words max-w-[210px]">${eventTitle}</div>
                  <div class="text-[10px] text-slate-500 font-medium mt-0.5">${eventCategory}</div>
                </td>
                <td class="py-2.5 px-2.5 whitespace-nowrap">
                  <div class="text-xs font-bold text-slate-800">${escM(e.date || 'Q4 2026')}</div>
                  <div class="text-[10px] text-slate-400 font-medium">Pelaksanaan</div>
                </td>
                <td class="py-2.5 px-2.5 text-center whitespace-nowrap">
                  <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold ${typeBadge} border">
                    ${escM(e.type || 'Pembelajaran')}
                  </span>
                </td>
                <td class="py-2.5 px-2.5 text-center whitespace-nowrap">
                  <span class="px-2 py-0.5 rounded-lg bg-[#16b3ac] text-white font-black text-[11px] shadow-2xs">${creditsVal} SKP</span>
                </td>
                <td class="py-2.5 px-2.5 text-center text-[11px] font-semibold text-slate-800 whitespace-nowrap">${docCount}</td>
                <td class="py-2.5 px-2.5 text-center whitespace-nowrap">
                  <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold ${e.status === 'Dibuka' || e.status === 'Berjalan' ? 'bg-emerald-100 text-emerald-800 border-emerald-200' : 'bg-slate-100 text-slate-700 border-slate-200'} border">
                    <span class="w-1.5 h-1.5 rounded-full ${e.status === 'Dibuka' || e.status === 'Berjalan' ? 'bg-emerald-600' : 'bg-slate-400'}"></span>
                    ${escM(e.status || 'Dibuka')}
                  </span>
                </td>
                <td class="py-2.5 px-2.5 text-center whitespace-nowrap">
                  ${renderManageTableActions('event', e.id)}
                </td>
              </tr>
            `;
          }).join('');
        }

        // Mobile Touch Cards
        if (mobileContainer) {
          const escM = window.pogiEscapeHtml;
          mobileContainer.innerHTML = pageEvents.map(e => {
            const eventTitle = escM(e.title || e.name || 'Kegiatan SKP POGI');
            const creditsVal = escM(e.creditsDisplay || (e.credits ? e.credits.toString().replace('.', ',') : '1'));
            const docCount = escM(e.doctors ? e.doctors.replace('done', 'selesai') : ((e.doctorsCompleted || 0) + ' / 100 selesai'));
            const isEventOpen = (e.status === 'Dibuka' || e.status === 'Berjalan');

            return `
              <div class="p-4 rounded-2xl bg-white border border-slate-200/90 shadow-2xs space-y-3">
                <div class="flex items-start justify-between gap-2.5">
                  <div class="min-w-0">
                    <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[10px] font-bold ${e.type === 'Pelayanan' ? 'bg-sky-100 text-sky-800 border-sky-200' : e.type === 'Pengabdian' ? 'bg-amber-100 text-amber-800 border-amber-200' : 'bg-emerald-100 text-emerald-800 border-emerald-200'} border">${escM(e.type || 'Pembelajaran')}</span>
                    <div class="font-bold text-slate-900 text-sm mt-1.5 leading-snug line-clamp-2">${eventTitle}</div>
                  </div>
                  <span class="px-2.5 py-1 rounded-lg bg-[#16b3ac] text-white font-black text-xs shrink-0 shadow-2xs">${creditsVal} SKP</span>
                </div>
                <div class="text-xs text-slate-600 bg-slate-50/80 p-3 rounded-xl border border-slate-100 space-y-1.5">
                  <div class="flex justify-between items-center text-[11px]">
                    <span class="text-slate-400 font-medium">Jadwal</span>
                    <span class="font-bold text-slate-800">${escM(e.date || 'Q4 2026')}</span>
                  </div>
                  <div class="flex justify-between items-center text-[11px]">
                    <span class="text-slate-400 font-medium">Peserta Tuntas</span>
                    <span class="font-semibold text-slate-800">${docCount}</span>
                  </div>
                  <div class="flex justify-between items-center text-[11px]">
                    <span class="text-slate-400 font-medium">Status</span>
                    <span class="inline-flex items-center gap-1 font-bold ${isEventOpen ? 'text-emerald-700' : 'text-slate-600'}">
                      <span class="w-1.5 h-1.5 rounded-full ${isEventOpen ? 'bg-emerald-500' : 'bg-slate-400'}"></span>
                      ${escM(e.status || 'Dibuka')}
                    </span>
                  </div>
                </div>
                ${renderManageCardActions('event', e.id)}
              </div>
            `;
          }).join('');
        }
      }

      renderMedCredPaginationControls({
        containerId: 'manageEventPagination',
        currentPage: managePagination.event.page,
        totalPages,
        totalItems: managePagination.event.total,
        startIdx: managePagination.event.total === 0 ? 0 : start + 1,
        endIdx: end,
        itemLabel: 'kegiatan ber-SKP',
        onPageChangeFn: "changeManagePageTab.bind(null, 'event')",
        onLimitChangeFn: "setManagePageLimitTab.bind(null, 'event')",
        currentLimit: managePagination.event.limit,
        limits: [10, 25, 50]
      });
    }

    function filterManageEventTable() {
      if (isManageServerMode('event')) {
        fetchManageTabFromServer('event', 1);
        return;
      }
      const q = (document.getElementById('searchManageEventInput')?.value || '').toLowerCase();
      const type = document.getElementById('manageEventTypeFilter')?.value || 'ALL';
      const status = document.getElementById('manageEventStatusFilter')?.value || 'ALL';
      const all = getDefaultListForTab('event');
      const filtered = all.filter(e => {
        const matchQ = (e.name || e.title || '').toLowerCase().includes(q) || (e.category || '').toLowerCase().includes(q);
        const matchType = type === 'ALL' || e.type === type;
        const eStatus = String(e.status || 'Dibuka').toUpperCase();
        const fStatus = status.toUpperCase();
        const matchStatus = fStatus === 'ALL'
          || eStatus === fStatus
          || (fStatus === 'SELESAI' && ['SELESAI', 'BERAKHIR', 'DITUTUP', 'NONAKTIF'].includes(eStatus));
        return matchQ && matchType && matchStatus;
      });
      renderManageEventTable(filtered, true);
    }

    function resetManageEventFilters() {
      document.getElementById('searchManageEventInput').value = '';
      if (window.jQuery) {
        $('#manageEventTypeFilter').val('ALL').trigger('change');
        $('#manageEventStatusFilter').val('ALL').trigger('change');
      } else {
        document.getElementById('manageEventTypeFilter').value = 'ALL';
        document.getElementById('manageEventStatusFilter').value = 'ALL';
      }
      renderManageEventTable(null, true);
    }

    // ==========================================
    // TAB 4: EVENT CATEGORY (PERSIS FORMAT DOKTER)
    // ==========================================
    function renderManageCatTable(filteredList, resetPage = true, isServerPage = false) {
      const { totalPages, start, end, rows: pageCats } = resolveManagePageSlice('category', filteredList, resetPage, isServerPage);

      const tbody = document.getElementById('manageCatTableBody');
      const mobileContainer = document.getElementById('manageCatMobileCards');
      const counterEl = document.getElementById('manageCatCounter');
      if (counterEl) counterEl.innerText = managePagination.category.total;
      if (!tbody && !mobileContainer) return;

      if (pageCats.length === 0) {
        if (tbody) {
          tbody.innerHTML = `
            <tr>
              <td colspan="7" class="py-14 px-4 text-center">
                <div class="flex flex-col items-center justify-center gap-2.5 max-w-sm mx-auto">
                  <div class="w-12 h-12 rounded-2xl bg-slate-50 border border-slate-200/80 text-slate-400 flex items-center justify-center shadow-2xs">
                    <span class="material-symbols-outlined text-2xl">category</span>
                  </div>
                  <div class="font-extrabold text-sm text-slate-800">Tidak Ada Kategori Kegiatan</div>
                  <p class="text-xs text-slate-500 leading-relaxed">
                    Tidak ditemukan kategori kegiatan SKP yang sesuai dengan filter ranah atau pencarian.
                  </p>
                  ${canManageTab('category', 'create') ? `<button type="button" data-rbac="btn.manage.category.create" onclick="openAddModal()" class="mt-1 px-3.5 py-1.5 rounded-xl bg-emerald-50 hover:bg-emerald-100 text-[#16b3ac] border border-emerald-200 font-bold text-xs transition inline-flex items-center gap-1.5 shadow-2xs cursor-pointer rbac-write">
                    <span class="material-symbols-outlined text-sm">add_box</span>
                    <span>Tambah Kategori Baru</span>
                  </button>` : ''}
                </div>
              </td>
            </tr>
          `;
        }
        if (mobileContainer) {
          mobileContainer.innerHTML = `
            <div class="py-12 px-4 text-center">
              <div class="flex flex-col items-center justify-center gap-2.5 max-w-xs mx-auto">
                <div class="w-10 h-10 rounded-xl bg-slate-50 border border-slate-200 text-slate-400 flex items-center justify-center shadow-2xs">
                  <span class="material-symbols-outlined text-xl">category</span>
                </div>
                <div class="font-extrabold text-xs text-slate-800">Tidak Ada Kategori</div>
                <p class="text-[11px] text-slate-500">Tidak ada kategori yang cocok dengan filter saat ini.</p>
              </div>
            </div>
          `;
        }
      } else {
        // Desktop / Tablet Rows
        if (tbody) {
          const escM = window.pogiEscapeHtml;
          tbody.innerHTML = pageCats.map(cat => {
            let badgeColor = 'bg-sky-100 text-sky-800 border-sky-200';
            if (cat.type === 'Pembelajaran') badgeColor = 'bg-emerald-100 text-emerald-800 border-emerald-200';
            if (cat.type === 'Pengabdian') badgeColor = 'bg-amber-100 text-amber-800 border-amber-200';

            return `
              <tr class="hover:bg-slate-50/80 transition">
                <td class="py-2.5 px-3">
                  <div class="font-bold text-slate-900 text-xs">${escM(cat.name)}</div>
                </td>
                <td class="py-2.5 px-2.5 text-center whitespace-nowrap">
                  <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold ${badgeColor} border">${escM(cat.type)}</span>
                </td>
                <td class="py-2.5 px-2.5 text-center text-xs font-black text-[#16b3ac] whitespace-nowrap">${escM(cat.standardSkp || '1 - 2 SKP')}</td>
                <td class="py-2.5 px-2.5 text-xs text-slate-600 max-w-[200px] truncate">${escM(cat.description || '-')}</td>
                <td class="py-2.5 px-2.5 text-center whitespace-nowrap">
                  ${(cat.status === 'INACTIVE' || cat.is_active === false)
                    ? '<span class="px-2 py-0.5 rounded-full bg-slate-100 text-slate-600 border border-slate-200 text-[10px] font-bold">INACTIVE</span>'
                    : '<span class="px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-800 border border-emerald-200 text-[10px] font-bold">ACTIVE</span>'
                  }
                </td>
                <td class="py-2.5 px-2.5 text-center whitespace-nowrap">
                  ${renderManageTableActions('category', cat.id)}
                </td>
              </tr>
            `;
          }).join('');
        }

        // Mobile Touch Cards
        if (mobileContainer) {
          const escM = window.pogiEscapeHtml;
          mobileContainer.innerHTML = pageCats.map(cat => {
            const isCatActive = !(cat.status === 'INACTIVE' || cat.is_active === false);
            return `
              <div class="p-4 rounded-2xl bg-white border border-slate-200/90 shadow-2xs space-y-3">
                <div class="flex items-start justify-between gap-2.5">
                  <div class="min-w-0">
                    <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[10px] font-bold ${cat.type === 'Pelayanan' ? 'bg-sky-100 text-sky-800 border-sky-200' : cat.type === 'Pengabdian' ? 'bg-amber-100 text-amber-800 border-amber-200' : 'bg-emerald-100 text-emerald-800 border-emerald-200'} border">${escM(cat.type)}</span>
                    <div class="font-bold text-slate-900 text-sm mt-1.5 leading-snug">${escM(cat.name)}</div>
                  </div>
                  <span class="font-black text-xs text-[#16b3ac] px-2.5 py-1 rounded-lg bg-emerald-50 border border-emerald-200 shrink-0">${escM(cat.standardSkp || '1 - 2 SKP')}</span>
                </div>
                <div class="text-xs text-slate-600 bg-slate-50/80 p-3 rounded-xl border border-slate-100 space-y-1.5">
                  <div class="text-[11px] text-slate-600 leading-relaxed">${escM(cat.description || '-')}</div>
                  <div class="flex justify-between items-center text-[11px] pt-1 border-t border-slate-200/50">
                    <span class="text-slate-400 font-medium">Status</span>
                    <span class="font-bold ${isCatActive ? 'text-emerald-700' : 'text-slate-500'}">${isCatActive ? 'ACTIVE' : 'INACTIVE'}</span>
                  </div>
                </div>
                ${renderManageCardActions('category', cat.id)}
              </div>
            `;
          }).join('');
        }
      }

      renderMedCredPaginationControls({
        containerId: 'manageCatPagination',
        currentPage: managePagination.category.page,
        totalPages,
        totalItems: managePagination.category.total,
        startIdx: managePagination.category.total === 0 ? 0 : start + 1,
        endIdx: end,
        itemLabel: 'kategori kegiatan SKP',
        onPageChangeFn: "changeManagePageTab.bind(null, 'category')",
        onLimitChangeFn: "setManagePageLimitTab.bind(null, 'category')",
        currentLimit: managePagination.category.limit,
        limits: [10, 25, 50]
      });
    }

    function filterManageCatTable() {
      if (isManageServerMode('category')) {
        fetchManageTabFromServer('category', 1);
        return;
      }
      const q = (document.getElementById('searchManageCatInput')?.value || '').toLowerCase();
      const type = document.getElementById('manageCatTypeFilter')?.value || 'ALL';
      const status = document.getElementById('manageCatStatusFilter')?.value || 'ALL';
      const all = getDefaultListForTab('category');
      const filtered = all.filter(c => {
        const matchQ = (c.name || '').toLowerCase().includes(q);
        const matchType = type === 'ALL' || c.type === type || (c.domain && c.domain.toUpperCase() === type.toUpperCase());
        const cStatus = (c.status || (c.is_active === false ? 'INACTIVE' : 'ACTIVE')).toUpperCase();
        const matchStatus = status === 'ALL' || cStatus === status;
        return matchQ && matchType && matchStatus;
      });
      renderManageCatTable(filtered, true);
    }

    function resetManageCatFilters() {
      document.getElementById('searchManageCatInput').value = '';
      if (window.jQuery) {
        $('#manageCatTypeFilter').val('ALL').trigger('change');
        $('#manageCatStatusFilter').val('ALL').trigger('change');
      } else {
        document.getElementById('manageCatTypeFilter').value = 'ALL';
        const stEl = document.getElementById('manageCatStatusFilter');
        if (stEl) stEl.value = 'ALL';
      }
      renderManageCatTable(null, true);
    }

    // ==========================================
    // TAB 5: USER MASTER (PERSIS FORMAT DOKTER)
    // ==========================================
    function renderManageUserTable(filteredList, resetPage = true, isServerPage = false) {
      const { totalPages, start, end, rows: pageUsers } = resolveManagePageSlice('user', filteredList, resetPage, isServerPage);

      const tbody = document.getElementById('manageUserTableBody');
      const mobileContainer = document.getElementById('manageUserMobileCards');
      const counterEl = document.getElementById('manageUserCounter');
      if (counterEl) counterEl.innerText = managePagination.user.total;
      if (!tbody && !mobileContainer) return;

      if (pageUsers.length === 0) {
        if (tbody) {
          tbody.innerHTML = `
            <tr>
              <td colspan="6" class="py-14 px-4 text-center">
                <div class="flex flex-col items-center justify-center gap-2.5 max-w-sm mx-auto">
                  <div class="w-12 h-12 rounded-2xl bg-slate-50 border border-slate-200/80 text-slate-400 flex items-center justify-center shadow-2xs">
                    <span class="material-symbols-outlined text-2xl">manage_accounts</span>
                  </div>
                  <div class="font-extrabold text-sm text-slate-800">Tidak Ada Pengguna Ditemukan</div>
                  <p class="text-xs text-slate-500 leading-relaxed">
                    Tidak ditemukan pengguna yang cocok dengan filter hak akses atau kata kunci pencarian.
                  </p>
                  ${canManageTab('user', 'create') ? `<button type="button" data-rbac="btn.manage.user.create" onclick="openAddModal()" class="mt-1 px-3.5 py-1.5 rounded-xl bg-emerald-50 hover:bg-emerald-100 text-[#16b3ac] border border-emerald-200 font-bold text-xs transition inline-flex items-center gap-1.5 shadow-2xs cursor-pointer rbac-write">
                    <span class="material-symbols-outlined text-sm">person_add</span>
                    <span>Tambah Pengguna Baru</span>
                  </button>` : ''}
                </div>
              </td>
            </tr>
          `;
        }
        if (mobileContainer) {
          mobileContainer.innerHTML = `
            <div class="py-12 px-4 text-center">
              <div class="flex flex-col items-center justify-center gap-2.5 max-w-xs mx-auto">
                <div class="w-10 h-10 rounded-xl bg-slate-50 border border-slate-200 text-slate-400 flex items-center justify-center shadow-2xs">
                  <span class="material-symbols-outlined text-xl">manage_accounts</span>
                </div>
                <div class="font-extrabold text-xs text-slate-800">Tidak Ada Pengguna</div>
                <p class="text-[11px] text-slate-500">Tidak ada pengguna yang cocok dengan filter saat ini.</p>
              </div>
            </div>
          `;
        }
      } else {
        const getRoleBadge = (role) => {
          if (role === 'Super Admin') return '<span class="inline-flex items-center px-2.5 py-1 rounded-md bg-purple-50 text-purple-700 border border-purple-200 font-extrabold text-[10px] whitespace-nowrap">Super Admin</span>';
          if (role === 'Admin Pusat') return '<span class="inline-flex items-center px-2.5 py-1 rounded-md bg-indigo-50 text-indigo-700 border border-indigo-200 font-extrabold text-[10px] whitespace-nowrap">Admin Pusat</span>';
          if (role === 'Admin POGI' || role === 'Verifikator') return '<span class="inline-flex items-center px-2.5 py-1 rounded-md bg-emerald-50 text-[#16b3ac] border border-emerald-200 font-extrabold text-[10px] whitespace-nowrap">Admin POGI</span>';
          if (role === 'Admin Cabang') return '<span class="inline-flex items-center px-2.5 py-1 rounded-md bg-sky-50 text-sky-700 border border-sky-200 font-extrabold text-[10px] whitespace-nowrap">Admin Cabang</span>';
          return '<span class="inline-flex items-center px-2.5 py-1 rounded-md bg-teal-50 text-teal-700 border border-teal-200 font-extrabold text-[10px] whitespace-nowrap">User/Dokter</span>';
        };

        // Desktop / Tablet Rows
        if (tbody) {
          const escM = window.pogiEscapeHtml;
          tbody.innerHTML = pageUsers.map(usr => `
            <tr class="hover:bg-slate-50/80 transition">
              <td class="py-3 px-4">
                <div class="flex items-center gap-2.5">
                  <div class="w-8 h-8 rounded-full bg-slate-100 border border-slate-200 text-[#16b3ac] font-black text-xs flex items-center justify-center shrink-0">
                    ${escM((usr.name || 'US').substring(0, 2).toUpperCase())}
                  </div>
                  <div class="min-w-0">
                    <div class="font-bold text-slate-900 text-xs truncate max-w-[200px]">${escM(usr.name)}</div>
                    <div class="text-[10px] text-slate-400 font-mono mt-0.5 truncate max-w-[200px]">${escM(usr.email)}</div>
                  </div>
                </div>
              </td>
              <td class="py-3 px-4 text-center">
                ${getRoleBadge(usr.role)}
              </td>
              <td class="py-3 px-4 text-xs font-semibold text-slate-700">
                ${escM(usr.branch_name || usr.branch || 'Pusat / Nasional')}
              </td>
              <td class="py-3 px-4 text-[11px] text-slate-500">${escM(usr.created || '-')}</td>
              <td class="py-3 px-4 text-center">
                ${(() => {
                  const st = (usr.account_status || (usr.is_active === false ? 'INACTIVE' : 'ACTIVE')).toUpperCase();
                  if (st === 'BLOCK') return '<span class="px-2 py-0.5 rounded-full bg-rose-100 text-rose-700 border border-rose-200 text-[10px] font-bold">BLOCK</span>';
                  if (st === 'INACTIVE') return '<span class="px-2 py-0.5 rounded-full bg-amber-100 text-amber-800 border border-amber-200 text-[10px] font-bold">INACTIVE</span>';
                  return '<span class="px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-800 border border-emerald-200 text-[10px] font-bold">ACTIVE</span>';
                })()}
              </td>
              <td class="py-3 px-4 text-center">
                ${renderManageTableActions('user', usr.id)}
              </td>
            </tr>
          `).join('');
        }

        // Mobile Touch Cards
        if (mobileContainer) {
          const escM = window.pogiEscapeHtml;
          mobileContainer.innerHTML = pageUsers.map(usr => {
            const st = (usr.account_status || (usr.is_active === false ? 'INACTIVE' : 'ACTIVE')).toUpperCase();
            return `
              <div class="p-4 rounded-2xl bg-white border border-slate-200/90 shadow-2xs space-y-3">
                <div class="flex items-start gap-3">
                  <div class="w-10 h-10 rounded-full bg-slate-100 border border-slate-200 text-[#16b3ac] font-black text-sm flex items-center justify-center shrink-0 shadow-2xs mt-0.5">
                    ${escM((usr.name || 'US').substring(0, 2).toUpperCase())}
                  </div>
                  <div class="min-w-0 flex-1">
                    <div class="font-bold text-slate-900 text-sm leading-snug truncate">${escM(usr.name)}</div>
                    <div class="text-[11px] text-slate-400 font-mono truncate mt-0.5">${escM(usr.email)}</div>
                    <div class="mt-2 flex items-center">
                      ${getRoleBadge(usr.role)}
                    </div>
                  </div>
                </div>
                <div class="text-xs text-slate-600 bg-slate-50/80 p-3 rounded-xl border border-slate-100 space-y-1.5">
                  <div class="flex justify-between items-center text-[11px]">
                    <span class="text-slate-400 font-medium">Wilayah Penugasan</span>
                    <span class="font-bold text-slate-800">${escM(usr.branch_name || usr.branch || 'Pusat / Nasional')}</span>
                  </div>
                  <div class="flex justify-between items-center text-[11px]">
                    <span class="text-slate-400 font-medium">Status Akun</span>
                    <span class="font-bold ${st === 'ACTIVE' ? 'text-emerald-700' : 'text-slate-500'}">${escM(st)}</span>
                  </div>
                </div>
                ${renderManageCardActions('user', usr.id)}
              </div>
            `;
          }).join('');
        }
      }

      renderMedCredPaginationControls({
        containerId: 'manageUserPagination',
        currentPage: managePagination.user.page,
        totalPages,
        totalItems: managePagination.user.total,
        startIdx: managePagination.user.total === 0 ? 0 : start + 1,
        endIdx: end,
        itemLabel: 'pengguna terdaftar',
        onPageChangeFn: "changeManagePageTab.bind(null, 'user')",
        onLimitChangeFn: "setManagePageLimitTab.bind(null, 'user')",
        currentLimit: managePagination.user.limit,
        limits: [10, 25, 50]
      });
    }

    function filterManageUserTable() {
      if (isManageServerMode('user')) {
        fetchManageTabFromServer('user', 1);
        return;
      }
      const q = (document.getElementById('searchManageUserInput')?.value || '').toLowerCase();
      const role = document.getElementById('manageUserRoleFilter')?.value || 'ALL';
      const status = document.getElementById('manageUserStatusFilter')?.value || 'ALL';
      const all = getDefaultListForTab('user');
      const filtered = all.filter(u => {
        const matchQ = (u.name || '').toLowerCase().includes(q) || (u.email || '').toLowerCase().includes(q);
        const matchRole = role === 'ALL' || u.role === role;
        const uStatus = (u.account_status || (u.is_active === false ? 'INACTIVE' : 'ACTIVE')).toUpperCase();
        const matchStatus = status === 'ALL' || uStatus === status;
        return matchQ && matchRole && matchStatus;
      });
      renderManageUserTable(filtered, true);
    }

    function resetManageUserFilters() {
      document.getElementById('searchManageUserInput').value = '';
      if (window.jQuery) {
        $('#manageUserRoleFilter').val('ALL').trigger('change');
        const stEl = $('#manageUserStatusFilter');
        if (stEl.length) stEl.val('ALL').trigger('change');
      } else {
        document.getElementById('manageUserRoleFilter').value = 'ALL';
        const stEl = document.getElementById('manageUserStatusFilter');
        if (stEl) stEl.value = 'ALL';
      }
      renderManageUserTable(null, true);
    }

    // ==========================================
    // ACTION DROPDOWN & REAL MODAL HANDLERS
    // ==========================================
    let activeActionContext = { type: null, id: null };

    function openRowActions(event, type, id) {
      event.stopPropagation();
      activeActionContext = { type, id };
      const menu = document.getElementById('rowActionMenu');
      if (!menu) return;

      menu.style.left = `${Math.min(window.innerWidth - 180, event.clientX - 120)}px`;
      menu.style.top = `${event.clientY + 10}px`;
      menu.classList.remove('hidden');
    }

    document.addEventListener('click', () => {
      const menu = document.getElementById('rowActionMenu');
      if (menu) menu.classList.add('hidden');
    });

    function handleRowAction(action) {
      const { type, id } = activeActionContext;
      if (!type || !id) return;

      if (action === 'delete') {
        deleteManageItem(type, id);
      } else if (action === 'edit') {
        openManageEditModal(type, id);
      } else if (action === 'detail') {
        openManageDetailModal(type, id);
      }
    }

    // VIEW DETAILS MODAL
    function copyDetailText(val) {
      if (!val || val === '-') return;
      navigator.clipboard?.writeText(String(val)).then(() => {
        if (typeof showToast === 'function') showToast('Disalin ke clipboard: ' + val, 'info');
      }).catch(() => {});
    }

    function uiDetailCard(icon, label, value, mono = false, copyable = false) {
      const safeVal = (value !== null && value !== undefined && value !== '') ? value : '-';
      const esc = window.pogiEscapeHtml;
      const copyBtn = (copyable && safeVal !== '-')
        ? `<button type="button" data-copy-text="${esc(safeVal)}" onclick="copyDetailText(this.dataset.copyText)" class="ml-auto p-1.5 min-w-[32px] min-h-[32px] rounded-lg text-slate-400 hover:text-[#16b3ac] hover:bg-teal-50 transition cursor-pointer flex items-center justify-center" aria-label="Salin teks ${esc(label)}" title="Salin"><span class="material-symbols-outlined text-[14px]" aria-hidden="true">content_copy</span></button>`
        : '';
      return `
        <div class="p-3.5 bg-white border border-slate-200/80 rounded-2xl shadow-2xs hover:border-slate-300/80 transition">
          <div class="flex items-center gap-1.5 text-[10px] font-extrabold uppercase tracking-wider text-slate-400">
            <span class="material-symbols-outlined text-[14px] text-[#16b3ac]">${esc(icon)}</span>
            <span>${esc(label)}</span>
            ${copyBtn}
          </div>
          <div class="text-xs font-extrabold text-slate-800 mt-1.5 break-words ${mono ? 'font-mono' : ''}">${esc(safeVal)}</div>
        </div>
      `;
    }

    function openManageDetailModal(type, id) {
      const modal = document.getElementById('manageDetailModal');
      const title = document.getElementById('manageDetailModalTitle');
      const subtitle = document.getElementById('manageDetailModalSubtitle');
      const iconEl = document.getElementById('manageDetailModalIcon');
      const editBtn = document.getElementById('manageDetailEditBtn');
      const viewOnlyBadge = document.getElementById('manageDetailViewOnlyBadge');
      const container = document.getElementById('manageDetailContent');
      if (!modal || !title || !container) return;

      const iconMap = { doctor: 'stethoscope', institution: 'local_hospital', branch: 'hub', event: 'event_note', category: 'category', user: 'person' };
      if (iconEl) iconEl.textContent = iconMap[type] || 'visibility';
      const canEditCurrentType = canManageTab(type, 'edit');
      if (editBtn) {
        editBtn.setAttribute('data-rbac', `btn.manage.${type}.edit`);
        editBtn.classList.toggle('hidden', !canEditCurrentType);
        editBtn.onclick = function() {
          closeManageDetailModal();
          openManageEditModal(type, id);
        };
      }
      if (viewOnlyBadge) {
        viewOnlyBadge.classList.toggle('hidden', canEditCurrentType);
      }

      let item = null;
      let html = '';
      const escM = window.pogiEscapeHtml;

      if (type === 'doctor') {
        item = getDefaultListForTab('doctor').find(d => String(d.id) === String(id));
        if (!item) return;
        title.innerText = 'Rincian Dokter: ' + item.name;
        if (subtitle) subtitle.innerText = 'Profil keanggotaan POGI, legalitas STR/SIP, dan progres SKP';
        const isDocActive = (item.is_active === true || item.status === 'Active' || item.status === 'ACTIVE' || item.status === 'Aktif' || item.raw_status === 'ACTIVE');
        html = `
          <div class="flex items-center gap-3.5 p-4 rounded-2xl bg-gradient-to-br from-teal-50/80 via-white to-slate-50 border border-teal-100 shadow-2xs">
            <div class="w-12 h-12 rounded-2xl bg-[#16b3ac] text-white font-black text-base flex items-center justify-center shrink-0 shadow-sm">
              ${escM(item.avatar || 'DR')}
            </div>
            <div class="min-w-0 flex-1">
              <div class="flex items-center gap-2 flex-wrap">
                <span class="font-black text-sm text-slate-900">${escM(item.name)}</span>
                <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[10px] font-extrabold ${isDocActive ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-slate-100 text-slate-600 border border-slate-200'}">
                  <span class="w-1.5 h-1.5 rounded-full ${isDocActive ? 'bg-emerald-500' : 'bg-slate-400'}"></span>
                  ${isDocActive ? 'Active' : 'Non-Active'}
                </span>
              </div>
              <div class="text-[11px] text-slate-500 font-mono mt-0.5 truncate">NPA: ${escM(item.pogiId || item.npa_pogi || '-')} &bull; STR: ${escM(item.str_number || '-')}</div>
            </div>
          </div>
          <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
            ${uiDetailCard('location_on', 'Provinsi / Cabang POGI', (item.province || '-') + (item.branch ? ' • ' + item.branch : ''))}
            ${uiDetailCard('local_hospital', 'RS / Institusi Utama', item.institution || item.hospital || '-')}
            ${uiDetailCard('badge', 'Nomor SIP & Masa Berlaku', (item.sip_number || '-') + (item.sip_expiry_date ? ' (s.d. ' + item.sip_expiry_date + ')' : ''), true)}
            ${uiDetailCard('call', 'No. WhatsApp', item.phone || '-', true, true)}
            ${uiDetailCard('mail', 'Email Dokter', item.email || '-', true, true)}
            ${uiDetailCard('trending_up', 'Progres Total SKP', item.skpDisplay || ((item.qAchieved || 0) + ' / ' + ({{ (float) ($skpSettings->target_total_credits ?? 160) }})))}
          </div>
          <div class="p-4 bg-white border border-emerald-200/80 rounded-2xl shadow-2xs">
            <div class="flex items-center gap-1.5 font-extrabold text-emerald-900 text-xs mb-2.5">
              <span class="material-symbols-outlined text-[16px] text-[#16b3ac]">donut_large</span>
              <span>Rincian Ranah SKP (Standar Kemenkes {{ (float) ($skpSettings->target_total_credits ?? 160) }} SKP / {{ (int) ($skpSettings->cycle_years ?? 5) }} Tahun)</span>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-2 text-center text-xs">
              <div class="bg-slate-50 p-2.5 rounded-xl border border-slate-200/80">
                <div class="text-[10px] text-slate-500 font-bold">1. Pelayanan</div>
                <div class="font-black text-slate-900 mt-0.5">${Number(item.pelayanan?.achieved || 0)} / ${Number(item.pelayanan?.target ?? {{ (float) ($skpSettings->target_pelayanan_credits ?? 96) }})}</div>
              </div>
              <div class="bg-slate-50 p-2.5 rounded-xl border border-slate-200/80">
                <div class="text-[10px] text-slate-500 font-bold">2. Pengabdian</div>
                <div class="font-black text-slate-900 mt-0.5">${Number(item.pengabdian?.achieved || 0)} / ${Number(item.pengabdian?.target ?? {{ (float) ($skpSettings->target_pengabdian_credits ?? 3.2) }})}</div>
              </div>
              <div class="bg-slate-50 p-2.5 rounded-xl border border-slate-200/80">
                <div class="text-[10px] text-slate-500 font-bold">3. Pembelajaran</div>
                <div class="font-black text-slate-900 mt-0.5">${Number(item.pembelajaran?.achieved || 0)} / ${Number(item.pembelajaran?.target ?? {{ (float) ($skpSettings->target_pembelajaran_credits ?? 32) }})}</div>
              </div>
            </div>
          </div>
        `;
      } else if (type === 'institution') {
        item = getDefaultListForTab('institution').find(i => String(i.id) === String(id));
        if (!item) return;
        title.innerText = 'Rincian Faskes: ' + item.name;
        if (subtitle) subtitle.innerText = 'Informasi fasilitas kesehatan jejaring dan sebaran dokter Obgyn';
        html = `
          <div class="flex items-center justify-between gap-3 p-4 rounded-2xl bg-gradient-to-br from-teal-50/80 via-white to-slate-50 border border-teal-100 shadow-2xs">
            <div>
              <span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold bg-teal-100 text-teal-800 border border-teal-200">${escM(item.institution_type || item.type || 'RS Jejaring')}${item.hospital_class ? ' • Kelas ' + escM(item.hospital_class) : ''}</span>
              <div class="font-black text-slate-900 text-sm mt-1.5">${escM(item.name)}</div>
              <div class="text-[11px] text-slate-500 font-mono mt-0.5">Kode RS: ${escM(item.code || '-')}</div>
            </div>
            <div class="text-right shrink-0 px-3.5 py-2 rounded-xl bg-white border border-teal-100">
              <div class="text-[10px] font-bold text-slate-400 uppercase">Dokter</div>
              <div class="font-black text-lg text-[#16b3ac]">${Number(item.doctorsCount ?? 0)}</div>
            </div>
          </div>
          <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
            ${uiDetailCard('map', 'Provinsi', item.province || '-')}
            ${uiDetailCard('location_city', 'Kota / Kabupaten', item.city || '-')}
          </div>
          ${uiDetailCard('home_pin', 'Alamat Lengkap', item.address || (item.province + ' - RS Jejaring'))}
          ${uiDetailCard('schedule', 'Terakhir Diperbarui', item.lastActivity || '-')}
        `;
      } else if (type === 'event') {
        item = getDefaultListForTab('event').find(e => String(e.id) === String(id));
        if (!item) return;
        title.innerText = 'Rincian Event SKP';
        if (subtitle) subtitle.innerText = item.name || item.title;
        html = `
          <div class="p-4 rounded-2xl bg-gradient-to-br from-teal-50/80 via-white to-slate-50 border border-teal-100 shadow-2xs">
            <div class="flex items-center justify-between gap-2">
              <span class="px-2.5 py-0.5 rounded-full text-[10px] font-extrabold bg-teal-100 text-teal-800 border border-teal-200">${escM(item.type || 'Pembelajaran')}</span>
              <span class="font-black text-[#16b3ac] text-sm">${escM(item.creditsDisplay || item.credits)} SKP</span>
            </div>
            <div class="font-black text-slate-900 text-sm mt-2">${escM(item.name || item.title)}</div>
            <div class="text-xs text-slate-500 mt-0.5">${escM(item.category || 'Kegiatan Terakreditasi')}</div>
          </div>
          <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
            ${uiDetailCard('corporate_fare', 'Penyelenggara', item.organizer || 'PP POGI')}
            ${uiDetailCard('calendar_month', 'Tanggal Pelaksanaan', (item.date || '-') + (item.event_time ? ' • ' + item.event_time + ' WIB' : ''))}
            ${uiDetailCard('event_available', 'Masa Pendaftaran', (item.registration_start_date || item.registration_end_date) ? ((item.registration_start_date || '-') + ' s/d ' + (item.registration_end_date || '-')) : 'Sesuai Tanggal Pelaksanaan')}
            ${uiDetailCard('verified', 'No. Akreditasi Kemenkes', item.kemenkes_accreditation_number || '-', true, true)}
            ${uiDetailCard('school', 'ID Course Plataran Sehat', item.plataran_sehat_course_id || '-', true, true)}
          </div>
        `;
      } else if (type === 'category') {
        item = getDefaultListForTab('category').find(c => String(c.id) === String(id));
        if (!item) return;
        title.innerText = 'Rincian Kategori: ' + item.name;
        if (subtitle) subtitle.innerText = 'Klasifikasi ranah dan nilai standar kredit SKP';
        html = `
          <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
            ${uiDetailCard('category', 'Nama Kategori', item.name)}
            ${uiDetailCard('layers', 'Ranah SKP', item.domain || item.type || '-')}
            ${uiDetailCard('workspace_premium', 'Default Nilai SKP', item.standardSkp || ((item.default_credit_value ?? 2) + ' SKP'))}
            ${uiDetailCard('event_available', 'Event Terhubung', (item.eventsCount ?? 0) + ' Event')}
          </div>
          ${uiDetailCard('notes', 'Deskripsi Kategori', item.description || '-')}
        `;
      } else if (type === 'user') {
        item = getDefaultListForTab('user').find(u => String(u.id) === String(id));
        if (!item) return;
        title.innerText = 'Rincian Pengguna: ' + item.name;
        if (subtitle) subtitle.innerText = 'Detail akun pengelola, peran RBAC, dan riwayat aktivitas';
        const initials = (item.name || 'US').split(' ').slice(0, 2).map(w => w.charAt(0).toUpperCase()).join('');
        const accStatus = (item.account_status || (item.is_active === false ? 'INACTIVE' : 'ACTIVE')).toUpperCase();
        const badgeCls = accStatus === 'BLOCK'
          ? 'bg-rose-100 text-rose-700 border border-rose-200'
          : (accStatus === 'INACTIVE' ? 'bg-amber-100 text-amber-800 border border-amber-200' : 'bg-emerald-100 text-emerald-800 border border-emerald-200');
        html = `
          <div class="flex items-center gap-3.5 p-4 rounded-2xl bg-gradient-to-br from-teal-50/80 via-white to-slate-50 border border-teal-100 shadow-2xs">
            <div class="w-12 h-12 rounded-2xl bg-[#16b3ac] text-white font-black text-base flex items-center justify-center shrink-0 shadow-sm">
              ${initials}
            </div>
            <div class="min-w-0 flex-1">
              <div class="flex items-center gap-2 flex-wrap">
                <span class="font-black text-slate-900 text-sm">${window.pogiEscapeHtml(item.name)}</span>
                <span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold ${badgeCls}">
                  ${window.pogiEscapeHtml(accStatus)}
                </span>
                ${item.email_verified ? '<span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-sky-50 text-sky-700 border border-sky-200">Email Terverifikasi</span>' : ''}
              </div>
              <div class="flex items-center gap-1.5 text-xs text-slate-600 font-mono mt-0.5 truncate">
                <span class="truncate">${window.pogiEscapeHtml(item.email)}</span>
                <button type="button" data-copy-text="${window.pogiEscapeHtml(item.email)}" onclick="copyDetailText(this.dataset.copyText)" class="p-1.5 min-w-[32px] min-h-[32px] rounded text-slate-400 hover:text-[#16b3ac] cursor-pointer flex items-center justify-center" aria-label="Salin Email" title="Salin Email"><span class="material-symbols-outlined text-[13px]" aria-hidden="true">content_copy</span></button>
              </div>
            </div>
          </div>

          <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
            ${uiDetailCard('admin_panel_settings', 'Role Akses', item.role)}
            ${uiDetailCard('location_on', 'Wilayah / Cabang POGI', item.branch_name || 'Pengurus Pusat (Nasional)')}
            ${uiDetailCard('call', 'No. Telepon / WhatsApp', item.phone_number || '-', true, true)}
            ${uiDetailCard('calendar_today', 'Terdaftar Sejak', item.created || '-')}
            ${uiDetailCard('schedule', 'Login Terakhir', item.last_login || 'Belum tercatat')}
            ${uiDetailCard('analytics', 'Binaan & Audit Aktivitas', (item.assigned_doctors_count ?? 0) + ' Dokter PIC • ' + (item.audit_actions_count ?? 0) + ' Log')}
          </div>
        `;
      }

      container.innerHTML = html;
      modal.classList.remove('hidden');
      initModalSelect2(modal);
    }

    function closeManageDetailModal() {
      const modal = document.getElementById('manageDetailModal');
      if (modal) modal.classList.add('hidden');
    }

    // EDIT ITEM MODAL
    const UI_INPUT = 'w-full px-3.5 py-2.5 bg-slate-50/80 hover:bg-slate-50 focus:bg-white border border-slate-200/90 rounded-xl text-xs font-semibold text-slate-800 placeholder:text-slate-400 focus:border-[#16b3ac] focus:ring-4 focus:ring-[#16b3ac]/12 outline-none transition shadow-2xs';
    const UI_SELECT = 'w-full px-3.5 py-2.5 bg-slate-50/80 hover:bg-slate-50 focus:bg-white border border-slate-200/90 rounded-xl text-xs font-semibold text-slate-800 focus:border-[#16b3ac] focus:ring-4 focus:ring-[#16b3ac]/12 outline-none transition cursor-pointer shadow-2xs';
    const UI_TEXTAREA = 'w-full px-3.5 py-2.5 bg-slate-50/80 hover:bg-slate-50 focus:bg-white border border-slate-200/90 rounded-xl text-xs font-medium text-slate-800 placeholder:text-slate-400 focus:border-[#16b3ac] focus:ring-4 focus:ring-[#16b3ac]/12 outline-none transition resize-none shadow-2xs';

    function uiSection(icon, title, bodyHtml) {
      return `
        <div class="bg-white rounded-2xl border border-slate-200/80 p-5 space-y-4 shadow-2xs hover:border-slate-300 transition">
          <div class="flex items-center gap-2.5 pb-2.5 border-b border-slate-100">
            <div class="w-7 h-7 rounded-xl bg-emerald-50 border border-emerald-100/80 text-[#16b3ac] flex items-center justify-center shrink-0 shadow-2xs">
              <span class="material-symbols-outlined text-[16px]">${icon}</span>
            </div>
            <span class="text-xs font-black uppercase tracking-wider text-slate-800">${title}</span>
          </div>
          <div class="space-y-3.5">
            ${bodyHtml}
          </div>
        </div>
      `;
    }

    function uiIconInput(icon, inputHtml) {
      return `
        <div class="relative">
          <span class="material-symbols-outlined text-[16px] text-slate-400 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none">${icon}</span>
          ${inputHtml}
        </div>
      `;
    }

    function uiField(label, required, controlHtml, hint = '') {
      const idMatch = String(controlHtml || '').match(/\bid="([^"]+)"/);
      const forAttr = idMatch ? ` for="${idMatch[1]}"` : '';
      return `
        <div class="space-y-1">
          <label${forAttr} class="block text-xs font-bold text-slate-700">
            ${label} ${required ? '<span class="text-rose-500 font-extrabold">*</span>' : ''}
          </label>
          ${controlHtml}
          ${hint ? `<p class="text-[10px] text-slate-400 font-medium">${hint}</p>` : ''}
        </div>
      `;
    }

    function uiPasswordField(id, placeholder, onInputExpr = '', isRequired = false) {
      return `
        <div class="relative">
          <input type="password" id="${id}" ${isRequired ? 'required' : ''} autocomplete="new-password" minlength="8" ${onInputExpr ? `oninput="${onInputExpr}"` : ''} placeholder="${placeholder}" class="${UI_INPUT} pr-10" />
          <button type="button" aria-label="Tampilkan atau sembunyikan kata sandi" onclick="togglePasswordVisibility('${id}', this)" class="absolute inset-y-0 right-0 px-3 flex items-center text-slate-400 hover:text-slate-700 cursor-pointer" title="Tampilkan/Sembunyikan Password">
            <span class="material-symbols-outlined text-[18px]" aria-hidden="true">visibility</span>
          </button>
        </div>
      `;
    }

    function uiPasswordWithConfirm(passId, confirmId, passLabel, passPlaceholder, isRequired = false) {
      const handler = `evaluatePasswordSecurity('${passId}', '${confirmId}')`;
      return `
        <div class="space-y-3">
          <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <div>${uiField(passLabel, isRequired, uiPasswordField(passId, passPlaceholder, handler, isRequired))}</div>
            <div>${uiField('Konfirmasi Password', isRequired, uiPasswordField(confirmId, 'Ulangi password', handler, isRequired))}</div>
          </div>
          <div id="${passId}_meterWrap" class="p-3 rounded-xl bg-slate-50 border border-slate-200/80 space-y-2.5">
            <div class="flex items-center justify-between">
              <span class="text-[11px] font-bold text-slate-600">Standar Keamanan Password</span>
              <span id="${passId}_strengthLabel" class="text-[10px] font-extrabold px-2 py-0.5 rounded-full bg-slate-200 text-slate-600">Belum diisi</span>
            </div>
            <div class="grid grid-cols-4 gap-1.5">
              <div id="${passId}_bar1" class="h-1.5 rounded-full bg-slate-200 transition-[transform,box-shadow,border-color,background-color,color]"></div>
              <div id="${passId}_bar2" class="h-1.5 rounded-full bg-slate-200 transition-[transform,box-shadow,border-color,background-color,color]"></div>
              <div id="${passId}_bar3" class="h-1.5 rounded-full bg-slate-200 transition-[transform,box-shadow,border-color,background-color,color]"></div>
              <div id="${passId}_bar4" class="h-1.5 rounded-full bg-slate-200 transition-[transform,box-shadow,border-color,background-color,color]"></div>
            </div>
            <div class="grid grid-cols-2 gap-1.5 text-[10px] font-semibold text-slate-500">
              <div id="${passId}_chkLen" class="flex items-center gap-1"><span class="material-symbols-outlined text-[13px] text-slate-300">radio_button_unchecked</span>Minimal 8 karakter</div>
              <div id="${passId}_chkCase" class="flex items-center gap-1"><span class="material-symbols-outlined text-[13px] text-slate-300">radio_button_unchecked</span>Huruf besar & kecil</div>
              <div id="${passId}_chkNum" class="flex items-center gap-1"><span class="material-symbols-outlined text-[13px] text-slate-300">radio_button_unchecked</span>Mengandung angka</div>
              <div id="${passId}_chkSym" class="flex items-center gap-1"><span class="material-symbols-outlined text-[13px] text-slate-300">radio_button_unchecked</span>Karakter spesial (!@#$)</div>
            </div>
            <div id="${passId}_matchStatus" class="hidden pt-1 border-t border-slate-200/80 text-[11px] font-bold flex items-center gap-1"></div>
          </div>
        </div>
      `;
    }

    function evaluatePasswordSecurity(passId, confirmId) {
      const pass = document.getElementById(passId)?.value || '';
      const confirm = document.getElementById(confirmId)?.value || '';

      const rules = {
        chkLen: pass.length >= 8,
        chkCase: /[a-z]/.test(pass) && /[A-Z]/.test(pass),
        chkNum: /\d/.test(pass),
        chkSym: /[^A-Za-z0-9]/.test(pass)
      };

      const labels = {
        chkLen: 'Minimal 8 karakter',
        chkCase: 'Huruf besar & kecil',
        chkNum: 'Mengandung angka',
        chkSym: 'Karakter spesial (!@#$)'
      };

      let score = 0;
      Object.keys(rules).forEach(key => {
        const ok = rules[key];
        if (ok) score++;
        const el = document.getElementById(`${passId}_${key}`);
        if (el) {
          el.className = `flex items-center gap-1 ${ok ? 'text-emerald-700 font-bold' : 'text-slate-500'}`;
          el.innerHTML = `<span class="material-symbols-outlined text-[13px] ${ok ? 'text-emerald-500' : 'text-slate-300'}">${ok ? 'check_circle' : 'radio_button_unchecked'}</span>${labels[key]}`;
        }
      });

      const barColors = [
        { cls: 'bg-rose-500', text: 'Lemah', badge: 'bg-rose-100 text-rose-700' },
        { cls: 'bg-amber-500', text: 'Cukup', badge: 'bg-amber-100 text-amber-700' },
        { cls: 'bg-[#16b3ac]', text: 'Kuat', badge: 'bg-teal-100 text-teal-800' },
        { cls: 'bg-emerald-500', text: 'Sangat Kuat', badge: 'bg-emerald-100 text-emerald-700' }
      ];
      const lbl = document.getElementById(`${passId}_strengthLabel`);
      if (!pass) {
        if (lbl) {
          lbl.className = 'text-[10px] font-extrabold px-2 py-0.5 rounded-full bg-slate-200 text-slate-600';
          lbl.textContent = 'Belum diisi';
        }
        [1, 2, 3, 4].forEach(i => {
          const b = document.getElementById(`${passId}_bar${i}`);
          if (b) b.className = 'h-1.5 rounded-full bg-slate-200 transition-[transform,box-shadow,border-color,background-color,color]';
        });
      } else {
        const tier = barColors[Math.max(0, score - 1)];
        if (lbl) {
          lbl.className = `text-[10px] font-extrabold px-2 py-0.5 rounded-full ${tier.badge}`;
          lbl.textContent = tier.text;
        }
        [1, 2, 3, 4].forEach(i => {
          const b = document.getElementById(`${passId}_bar${i}`);
          if (b) b.className = `h-1.5 rounded-full transition-[transform,box-shadow,border-color,background-color,color] ${i <= score ? tier.cls : 'bg-slate-200'}`;
        });
      }

      const matchEl = document.getElementById(`${passId}_matchStatus`);
      if (matchEl) {
        if (!pass && !confirm) {
          matchEl.classList.add('hidden');
        } else if (!confirm) {
          matchEl.className = 'pt-1.5 border-t border-slate-200/80 text-[11px] font-semibold text-slate-400 flex items-center gap-1';
          matchEl.innerHTML = '<span class="material-symbols-outlined text-[14px]">info</span>Masukkan konfirmasi password untuk mencocokkan';
        } else if (pass === confirm) {
          matchEl.className = 'pt-1.5 border-t border-slate-200/80 text-[11px] font-bold text-emerald-600 flex items-center gap-1';
          matchEl.innerHTML = '<span class="material-symbols-outlined text-[14px]">check_circle</span>Konfirmasi password cocok';
        } else {
          matchEl.className = 'pt-1.5 border-t border-slate-200/80 text-[11px] font-bold text-rose-600 flex items-center gap-1';
          matchEl.innerHTML = '<span class="material-symbols-outlined text-[14px]">error</span>Konfirmasi password tidak cocok';
        }
      }
    }

    function validatePasswordInput(pass, confirm, isRequired = false) {
      if (!pass && !confirm) {
        return isRequired ? 'Password wajib diisi untuk pengguna baru.' : null;
      }
      if (pass.length < 8) return 'Password minimal 8 karakter.';
      if (!/[a-z]/.test(pass) || !/[A-Z]/.test(pass) || !/\d/.test(pass)) {
        return 'Password harus mengandung huruf besar, huruf kecil, dan angka.';
      }
      if (pass !== confirm) return 'Konfirmasi password tidak cocok.';
      return null;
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

    function uiSegmentedPills(hiddenId, currentValue, options) {
      const buttons = options.map(opt => {
        const isActive = String(currentValue) === String(opt.value);
        const activeCls = opt.activeClass || 'bg-[#16b3ac] text-white border-[#16b3ac] shadow-xs';
        const idleCls = 'bg-slate-50 text-slate-600 border-slate-200 hover:bg-slate-100';
        return `
          <button type="button"
            data-pill-group="${hiddenId}"
            data-pill-val="${opt.value}"
            data-active-cls="${activeCls}"
            onclick="selectSegmentedPill('${hiddenId}', '${opt.value}')"
            class="flex-1 px-2.5 py-2 rounded-xl border text-[11px] font-extrabold transition flex items-center justify-center gap-1.5 cursor-pointer ${isActive ? activeCls : idleCls}">
            ${opt.dotClass ? `<span class="w-2 h-2 rounded-full ${isActive ? 'bg-white' : opt.dotClass}"></span>` : ''}
            <span>${opt.label}</span>
          </button>
        `;
      }).join('');
      return `
        <input type="hidden" id="${hiddenId}" value="${currentValue}" />
        <div class="flex flex-wrap gap-1.5">${buttons}</div>
      `;
    }

    function selectSegmentedPill(hiddenId, val) {
      const inp = document.getElementById(hiddenId);
      if (inp) inp.value = val;
      document.querySelectorAll(`[data-pill-group="${hiddenId}"]`).forEach(btn => {
        const isTarget = btn.getAttribute('data-pill-val') === String(val);
        const activeCls = btn.getAttribute('data-active-cls') || 'bg-[#16b3ac] text-white border-[#16b3ac] shadow-xs';
        const idleCls = 'bg-slate-50 text-slate-600 border-slate-200 hover:bg-slate-100';
        btn.className = `flex-1 px-2.5 py-2 rounded-xl border text-[11px] font-extrabold transition flex items-center justify-center gap-1.5 cursor-pointer ${isTarget ? activeCls : idleCls}`;
      });
    }

    function setModalMeta(mode, type, titleText, subtitleText) {
      const iconMap = {
        doctor: mode === 'add' ? 'person_add' : 'stethoscope',
        institution: 'local_hospital',
        event: 'event_note',
        category: 'category',
        user: 'manage_accounts'
      };
      const prefix = mode === 'add' ? 'manageAddModal' : 'manageEditModal';
      const tEl = document.getElementById(prefix + 'Title');
      const sEl = document.getElementById(prefix + 'Subtitle');
      const iEl = document.getElementById(prefix + 'Icon');
      if (tEl) tEl.innerText = titleText;
      if (sEl) sEl.innerText = subtitleText;
      if (iEl) iEl.innerText = iconMap[type] || (mode === 'add' ? 'add_circle' : 'edit_square');
    }

    function buildAdminPogiOptions(selectedName) {
      const pogiAdmins = (window.LIVE_MANAGE_USERS || []).filter(u => {
        const r = (u.raw_role || u.role || '').toUpperCase();
        return r === 'ADMIN_POGI' || (u.display_role && u.display_role.toLowerCase().includes('admin pogi'));
      });
      let html = '<option value="">Belum ada Admin POGI</option>';
      pogiAdmins.forEach(adm => {
        const adminName = adm.name || adm.full_name;
        const isSel = selectedName && (adminName === selectedName || adm.id === selectedName);
        html += `<option value="${adminName}" ${isSel ? 'selected' : ''}>${adminName} (Admin POGI)</option>`;
      });
      return html;
    }

    function buildProvinceOptions(selectedVal) {
      return (window.LIVE_MANAGE_PROVINCES || []).map(p => {
        const pName = p.name || p;
        const isSel = selectedVal && (String(selectedVal) === String(p.id) || String(selectedVal).toLowerCase() === String(pName).toLowerCase());
        return `<option value="${pName}" ${isSel ? 'selected' : ''}>${pName}</option>`;
      }).join('');
    }
    function buildInstitutionTypeOptions(selectedType) {
      const types = (window.LIVE_MANAGE_INSTITUTION_TYPES && window.LIVE_MANAGE_INSTITUTION_TYPES.length > 0)
        ? window.LIVE_MANAGE_INSTITUTION_TYPES
        : ['RSUD', 'RSUP', 'RS Swasta', 'RS Jejaring', 'Klinik Utama', 'Klinik Pratama', 'Puskesmas'];
      return types.map(t => `<option value="${t}" ${selectedType && String(selectedType).trim().toLowerCase() === String(t).trim().toLowerCase() ? 'selected' : ''}>${t}</option>`).join('');
    }
    function buildBranchOptions(selectedId) {
      const opts = (window.LIVE_MANAGE_BRANCHES || []).map(b =>
        `<option value="${b.id}" ${selectedId && String(selectedId) === String(b.id) ? 'selected' : ''}>${b.branch_name}</option>`
      ).join('');
      return `<option value="">Pilih Cabang POGI...</option>` + opts;
    }
    function buildInstitutionOptions(selectedId, selectedName) {
      const opts = (window.LIVE_MANAGE_INSTITUTIONS || []).map(inst => {
        const isSel = (selectedId && String(selectedId) === String(inst.id)) || (selectedName && String(selectedName) === String(inst.name));
        return `<option value="${inst.id}" ${isSel ? 'selected' : ''}>${inst.name}</option>`;
      }).join('');
      return `<option value="">-- Pilih RS / Faskes Utama --</option>` + opts;
    }
    function buildCategoryOptions(selectedId, selectedName) {
      const opts = (window.LIVE_MANAGE_CATEGORIES || []).map(cat => {
        const isSel = (selectedId && String(selectedId) === String(cat.id)) || (selectedName && String(selectedName) === String(cat.name));
        return `<option value="${cat.id}" data-domain="${cat.domain || cat.type || 'PEMBELAJARAN'}" ${isSel ? 'selected' : ''}>${cat.name} (${cat.domain || cat.type || 'PEMBELAJARAN'})</option>`;
      }).join('');
      return opts || `<option value="">-- Belum ada kategori --</option>`;
    }

    function openManageEditModal(type, id) {
      const modal = document.getElementById('manageEditModal');
      const container = document.getElementById('manageEditFormFields');
      if (!modal || !container) return;

      activeActionContext = { type, id };

      if (type === 'doctor') {
        const item = getDefaultListForTab('doctor').find(d => String(d.id) === String(id));
        if (!item) return;
        const docModal = document.getElementById('manageDoctorEditModal');
        if (!docModal) return;

        const isDocActive = (item.is_active === true || item.status === 'Active' || item.status === 'ACTIVE' || item.status === 'Aktif' || item.raw_status === 'ACTIVE');
        const toIso = (val, fb) => (typeof window.normalizeToIsoDate === 'function' ? window.normalizeToIsoDate(val, fb) : (val || fb));
        const pStart = toIso(item.period_start, '2026-01-01');
        const pEnd = toIso(item.period_end, '2030-12-31');

        const tEl = document.getElementById('manageDoctorEditModalTitle');
        if (tEl) tEl.innerText = 'Edit Data Dokter: ' + (item.name || '');

        const elName = document.getElementById('editDocName'); if (elName) elName.value = item.name || '';
        const elBirthPlace = document.getElementById('editDocBirthPlace'); if (elBirthPlace) elBirthPlace.value = item.birth_place || '';
        const elBirthDate = document.getElementById('editDocBirthDate'); if (elBirthDate) elBirthDate.value = item.birth_date || '';
        const elAddress = document.getElementById('editDocAddress'); if (elAddress) elAddress.value = item.address || '';
        const elStr = document.getElementById('editDocStr'); if (elStr) elStr.value = item.str_number || item.str || '';
        const elPhone = document.getElementById('editDocPhone'); if (elPhone) elPhone.value = item.phone || item.whatsapp_number || '';
        const elProv = document.getElementById('editDocProv');
        if (elProv) {
          elProv.value = item.province || '';
          if (typeof window.pogiSyncSelect2 === 'function') window.pogiSyncSelect2(elProv);
        }
        const instId = item.primary_institution_id || item.institution_id || '';
        if (typeof window.filterDoctorFormInstitutions === 'function') {
          window.filterDoctorFormInstitutions('editDoc', instId);
        } else {
          const elInst = document.getElementById('editDocInstId');
          if (elInst) {
            elInst.value = instId;
            if (typeof window.pogiSyncSelect2 === 'function') window.pogiSyncSelect2(elInst);
          }
        }
        const elPic = document.getElementById('editDocAssignedTo');
        if (elPic) {
          const picId = item.assigned_pic_id || '';
          const picName = item.assigned_to || item.assigned_pic_name || '';
          let matchedVal = '';
          if (picId || picName) {
            for (let i = 0; i < elPic.options.length; i++) {
              const opt = elPic.options[i];
              if (picId && (opt.value === picId || opt.getAttribute('data-id') === picId)) {
                matchedVal = opt.value;
                break;
              }
              if (picName && (opt.value === picName || opt.text.includes(picName) || opt.getAttribute('data-name') === picName)) {
                matchedVal = opt.value;
                break;
              }
            }
          }
          elPic.value = matchedVal;
          if (typeof window.pogiSyncSelect2 === 'function') window.pogiSyncSelect2(elPic);
        }
        const elEmail = document.getElementById('editDocEmail'); if (elEmail) elEmail.value = item.email || '';
        const elStatus = document.getElementById('editDocStatus'); if (elStatus) elStatus.value = isDocActive ? 'ACTIVE' : 'INACTIVE';
        const elPStart = document.getElementById('editDocPeriodStart'); if (elPStart) elPStart.value = pStart;
        const elPEnd = document.getElementById('editDocPeriodEnd');
        if (elPEnd) {
          elPEnd.min = pStart;
          elPEnd.value = pEnd;
        }
        const elUser = document.getElementById('editDocPlataranUser'); if (elUser) elUser.value = item.plataran_sehat_username || '';
        const elPass = document.getElementById('editDocPlataranPass');
        if (elPass) {
          elPass.value = item.plataran_sehat_password || item.plataran_sehat_pass_encrypted || '';
          elPass.type = 'password';
          const eyeIcon = elPass.parentElement?.querySelector('button .material-symbols-outlined');
          if (eyeIcon) eyeIcon.textContent = 'visibility';
        }

        docModal.classList.remove('hidden');
        const bodyEl = document.getElementById('manageDoctorEditModalBody');
        if (bodyEl) bodyEl.scrollTop = 0;
        initModalSelect2(docModal);
        return;
      } else if (type === 'institution') {
        const item = getDefaultListForTab('institution').find(i => String(i.id) === String(id));
        if (!item) return;
        const escM = window.pogiEscapeHtml;
        const instType = item.institution_type || item.type || 'RS Jejaring';
        const isAct = (item.is_active === true || item.status === 'Aktif' || item.status === 'ACTIVE' || item.status === 'Aktif Bekerjasama');
        setModalMeta('edit', 'institution', 'Edit Faskes: ' + item.name, 'Perbarui status faskes, klasifikasi, kode Kemenkes, dan alamat wilayah');
        container.innerHTML =
          uiSection('local_hospital', 'Identitas Rumah Sakit / Faskes', `
            <div>${uiField('Nama Rumah Sakit / Faskes', true, `<input required type="text" id="editInstName" value="${escM(item.name || '')}" class="${UI_INPUT}" />`)}</div>
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-2 gap-3">
              <div>${uiField('Kode RS', false, `<input type="text" id="editInstCode" value="${escM(item.code || '')}" placeholder="Kode Kemenkes" class="${UI_INPUT} font-mono" />`)}</div>
              <div>${uiField('Tipe Faskes', true, `<select id="editInstType" class="${UI_SELECT}">${buildInstitutionTypeOptions(instType)}</select>`)}</div>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-2 gap-3">
              <div>${uiField('Kelas RS', false, `<select id="editInstClass" class="${UI_SELECT}"><option value="">-</option><option value="A" ${item.hospital_class === 'A' ? 'selected' : ''}>Kelas A</option><option value="B" ${item.hospital_class === 'B' ? 'selected' : ''}>Kelas B</option><option value="C" ${item.hospital_class === 'C' ? 'selected' : ''}>Kelas C</option><option value="D" ${item.hospital_class === 'D' ? 'selected' : ''}>Kelas D</option></select>`)}</div>
              <div>${uiField('Status Faskes', true, `<select id="editInstStatus" class="${UI_SELECT}"><option value="ACTIVE" ${isAct ? 'selected' : ''}>Aktif</option><option value="INACTIVE" ${!isAct ? 'selected' : ''}>Nonaktif</option></select>`)}</div>
            </div>
          `) +
          uiSection('location_on', 'Lokasi & Alamat', `
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
              <div>${uiField('Provinsi', true, `<select id="editInstProv" class="${UI_SELECT}">${buildProvinceOptions(item.province)}</select>`)}</div>
              <div>${uiField('Kota / Kabupaten', false, `<input type="text" id="editInstCity" value="${escM(item.city || '')}" class="${UI_INPUT}" />`)}</div>
            </div>
            <div>${uiField('Alamat Lengkap', false, `<textarea id="editInstAddr" rows="2" class="${UI_TEXTAREA}">${escM(item.address || '')}</textarea>`)}</div>
          `);
      } else if (type === 'event') {
        const item = getDefaultListForTab('event').find(e => String(e.id) === String(id));
        if (!item) return;
        const escM = window.pogiEscapeHtml;
        setModalMeta('edit', 'event', 'Edit Event SKP: ' + (item.name || item.title), 'Perbarui detail kegiatan ilmiah, nilai kredit SKP, dan akreditasi');
        container.innerHTML =
          uiSection('event_note', 'Informasi Kegiatan Ilmiah', `
            <div>${uiField('Nama Event / Kegiatan SKP', true, `<input required type="text" id="editEvName" value="${escM(item.name || item.title || '')}" class="${UI_INPUT}" />`)}</div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
              <div>${uiField('Kategori Event', true, `<select id="editEvCatId" class="${UI_SELECT}">${buildCategoryOptions(item.category_id, item.category)}</select>`)}</div>
              <div>${uiField('Nilai Kredit SKP', true, `<input required type="number" step="0.5" min="0.5" id="editEvCredits" value="${escM(item.credits || item.creditsDisplay || 2)}" class="${UI_INPUT}" />`)}</div>
            </div>
          `) +
          uiSection('verified', 'Jadwal & Akreditasi Kemenkes', `
            <div>${uiField('Penyelenggara', true, `<input required type="text" id="editEvOrg" value="${escM(item.organizer || 'PP POGI')}" class="${UI_INPUT}" />`)}</div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
              <div>${uiField('Tanggal Pelaksanaan', true, `<input required type="date" id="editEvDate" value="${escM(item.date || '')}" class="${UI_INPUT}" />`)}</div>
              <div>${uiField('Jam Pelaksanaan', false, `<input type="time" id="editEvTime" value="${escM(item.event_time || '08:00')}" class="${UI_INPUT}" />`)}</div>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
              <div>${uiField('Tanggal Mulai Pendaftaran', false, `<input type="date" id="editEvRegStart" value="${escM(item.registration_start_date || '')}" class="${UI_INPUT}" />`)}</div>
              <div>${uiField('Tanggal Berakhir Pendaftaran', false, `<input type="date" id="editEvRegEnd" value="${escM(item.registration_end_date || '')}" class="${UI_INPUT}" />`)}</div>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
              <div>${uiField('No. Akreditasi Kemenkes', false, `<input type="text" id="editEvAcc" value="${escM(item.kemenkes_accreditation_number || '')}" class="${UI_INPUT} font-mono" />`)}</div>
              <div>${uiField('ID Course Plataran Sehat', false, `<input type="text" id="editEvPlataran" value="${escM(item.plataran_sehat_course_id || '')}" class="${UI_INPUT} font-mono" />`)}</div>
            </div>
          `);
      } else if (type === 'category') {
        const item = getDefaultListForTab('category').find(c => String(c.id) === String(id));
        if (!item) return;
        const escM = window.pogiEscapeHtml;
        const dom = String(item.domain || item.type || 'PEMBELAJARAN').toUpperCase();
        setModalMeta('edit', 'category', 'Edit Kategori: ' + item.name, 'Sesuaikan ranah SKP dan nilai kredit standar kategori');
        container.innerHTML =
          uiSection('category', 'Detail Kategori & Ranah SKP', `
            <div>${uiField('Nama Kategori', true, `<input required type="text" id="editCatName" value="${escM(item.name || '')}" class="${UI_INPUT}" />`)}</div>
            <div>${uiField('Ranah SKP', true, uiSegmentedPills('editCatType', dom, [
              { value: 'PEMBELAJARAN', label: 'Pembelajaran' },
              { value: 'PELAYANAN', label: 'Pelayanan' },
              { value: 'PENGABDIAN', label: 'Pengabdian' },
              { value: 'PUBLIKASI_ILMIAH', label: 'Publikasi Ilmiah' }
            ]))}</div>
            <div>${uiField('Default Nilai SKP', false, `<input type="number" step="0.5" min="0" id="editCatDefaultSkp" value="${Number(item.default_credit_value ?? 2)}" class="${UI_INPUT}" />`)}</div>
            <div>${uiField('Status Kategori', true, uiSegmentedPills('editCatStatus', (item.status || (item.is_active === false ? 'INACTIVE' : 'ACTIVE')).toUpperCase(), [
              { value: 'ACTIVE', label: 'ACTIVE', dotClass: 'bg-emerald-500', activeClass: 'bg-emerald-600 text-white border-emerald-600 shadow-xs' },
              { value: 'INACTIVE', label: 'INACTIVE', dotClass: 'bg-amber-500', activeClass: 'bg-amber-500 text-white border-amber-500 shadow-xs' }
            ]))}</div>
            <div>${uiField('Deskripsi', false, `<textarea id="editCatDesc" rows="2" class="${UI_TEXTAREA}">${escM(item.description || '')}</textarea>`)}</div>
          `);
      } else if (type === 'user') {
        const item = getDefaultListForTab('user').find(u => String(u.id) === String(id));
        if (!item) return;
        const escM = window.pogiEscapeHtml;
        setModalMeta('edit', 'user', 'Edit Pengguna: ' + item.name, 'Kelola profil akun, peran RBAC, cabang POGI, dan keamanan login');
        container.innerHTML =
          uiSection('person', 'Profil & Kontak Pengguna', `
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
              <div>${uiField('Nama Pengguna', true, uiIconInput('person', `<input required type="text" id="editUsrName" value="${escM(item.name || '')}" class="${UI_INPUT} pl-9" />`))}</div>
              <div>${uiField('No. Telepon / WhatsApp', false, uiIconInput('call', `<input type="text" id="editUsrPhone" value="${escM(item.phone_number || '')}" placeholder="+62812..." class="${UI_INPUT} pl-9 font-mono" />`))}</div>
            </div>
            <div>${uiField('Alamat Email', true, uiIconInput('mail', `<input required type="email" id="editUsrEmail" value="${escM(item.email || '')}" class="${UI_INPUT} pl-9 font-mono"  autocomplete="email" />`))}</div>
          `) +
          uiSection('admin_panel_settings', 'Hak Akses, Status & Keamanan', `
            <div id="editUsrRoleGrid" class="${item.role === 'Admin Cabang' ? 'grid grid-cols-1 sm:grid-cols-2 gap-3' : 'grid grid-cols-1 gap-3'}">
              <div>${uiField('Role / Peran Akses', true, `<select id="editUsrRole" class="${UI_SELECT}" onchange="toggleBranchField('edit', this.value)">${buildUserRoleOptions(item.raw_role || item.role)}</select>`)}</div>
              <div id="editUsrBranchWrapper" style="${item.role === 'Admin Cabang' ? '' : 'display:none'}">${uiField('Cabang POGI (Opsional)', false, `<select id="editUsrBranch" class="${UI_SELECT}">${buildBranchOptions(item.branch_id)}</select>`)}</div>
            </div>
            <div>${uiField('Status Akun', true, uiSegmentedPills('editUsrStatus', item.account_status || 'ACTIVE', [
              { value: 'ACTIVE', label: 'ACTIVE', dotClass: 'bg-emerald-500', activeClass: 'bg-emerald-600 text-white border-emerald-600 shadow-xs' },
              { value: 'INACTIVE', label: 'INACTIVE', dotClass: 'bg-amber-500', activeClass: 'bg-amber-500 text-white border-amber-500 shadow-xs' },
              { value: 'BLOCK', label: 'BLOCK', dotClass: 'bg-rose-500', activeClass: 'bg-rose-600 text-white border-rose-600 shadow-xs' }
            ]))}</div>
            <div>${uiPasswordWithConfirm('editUsrPass', 'editUsrPassConfirm', 'Reset Password Baru (Opsional)', 'Kosongkan jika tidak diubah')}</div>
          `);
      } else if (type === 'branch') {
        const item = getDefaultListForTab('branch').find(b => String(b.id) === String(id));
        if (!item) return;
        const escM = window.pogiEscapeHtml;
        setModalMeta('edit', 'branch', 'Edit Cabang: ' + item.branch_name, 'Perbarui identitas cabang POGI, ketua pengurus, kontak sekretariat, dan koordinat peta');
        container.innerHTML =
          uiSection('hub', 'Identitas Cabang & Wilayah', `
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
              <div>${uiField('Kode Cabang', true, `<input required type="text" id="editBrCode" value="${escM(item.branch_code || '')}" class="${UI_INPUT} font-mono uppercase" />`)}</div>
              <div class="sm:col-span-2">${uiField('Nama Cabang POGI', true, `<input required type="text" id="editBrName" value="${escM(item.branch_name || '')}" class="${UI_INPUT}" />`)}</div>
            </div>
            <div>${uiField('Provinsi Wilayah', true, `<select id="editBrProv" class="${UI_SELECT}">${(window.LIVE_MANAGE_PROVINCES || []).map(p => `<option value="${escM(p.id)}" ${String(p.id) === String(item.province_id) ? 'selected' : ''}>${escM(p.name)}</option>`).join('')}</select>`)}</div>
          `) +
          uiSection('badge', 'Pengurus & Kontak Sekretariat', `
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
              <div>${uiField('Nama Ketua Cabang', false, `<input type="text" id="editBrChair" value="${escM(item.chair_name || '')}" class="${UI_INPUT}" />`)}</div>
              <div>${uiField('Jabatan Pengurus', false, `<input type="text" id="editBrChairTitle" value="${escM(item.chair_title || '')}" class="${UI_INPUT}" />`)}</div>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
              <div>${uiField('No. Telepon / WhatsApp', false, `<input type="text" id="editBrPhone" value="${escM(item.contact_phone || '')}" class="${UI_INPUT} font-mono" />`)}</div>
              <div>${uiField('Email Sekretariat', false, `<input type="email" id="editBrEmail" value="${escM(item.contact_email || '')}" class="${UI_INPUT} font-mono" />`)}</div>
            </div>
            <div>${uiField('Alamat Sekretariat', false, `<textarea id="editBrAddr" rows="2" class="${UI_TEXTAREA}">${escM(item.secretariat_address || '')}</textarea>`)}</div>
          `) +
          uiSection('pin_drop', 'Titik Koordinat Peta Dashboard', `
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
              <div>${uiField('Latitude', false, `<input type="number" step="0.000001" id="editBrLat" value="${escM(item.latitude ?? '')}" placeholder="-6.208800" class="${UI_INPUT} font-mono" />`)}</div>
              <div>${uiField('Longitude', false, `<input type="number" step="0.000001" id="editBrLng" value="${escM(item.longitude ?? '')}" placeholder="106.845600" class="${UI_INPUT} font-mono" />`)}</div>
            </div>
          `);
      }

      modal.classList.remove('hidden');
      initModalSelect2(modal);
    }

    function closeManageEditModal() {
      const modal = document.getElementById('manageEditModal');
      if (modal) modal.classList.add('hidden');
      const docModal = document.getElementById('manageDoctorEditModal');
      if (docModal) docModal.classList.add('hidden');
    }

    function showModalFormError(mode, msg) {
      let containerId = mode === 'add' ? 'manageAddFormFields' : 'manageEditFormFields';
      let boxId = mode === 'add' ? 'manageAddErrorBanner' : 'manageEditErrorBanner';
      if (mode === 'add' && currentTab === 'doctor') {
        containerId = 'manageDoctorAddModalBody';
        boxId = 'manageDoctorAddErrorBanner';
      } else if (mode === 'edit' && activeActionContext?.type === 'doctor') {
        containerId = 'manageDoctorEditModalBody';
        boxId = 'manageDoctorEditErrorBanner';
      }
      const container = document.getElementById(containerId);
      if (!container) return;
      let banner = document.getElementById(boxId);
      if (!msg) {
        if (banner) banner.remove();
        return;
      }
      if (!banner) {
        banner = document.createElement('div');
        banner.id = boxId;
        banner.className = 'p-3 rounded-xl bg-rose-50 border border-rose-200 text-rose-700 text-xs font-bold flex items-start gap-2 mb-3';
        container.prepend(banner);
      }
      banner.innerHTML = `<span class="material-symbols-outlined text-[16px] text-rose-500 shrink-0 mt-0.5">error</span><span>${window.pogiEscapeHtml(msg)}</span>`;
      container.scrollTo({ top: 0, behavior: 'smooth' });
    }

    function extractValidationMessage(data, fallback) {
      if (data && data.errors && typeof data.errors === 'object') {
        const firstKey = Object.keys(data.errors)[0];
        if (firstKey && Array.isArray(data.errors[firstKey]) && data.errors[firstKey][0]) {
          return data.errors[firstKey][0];
        }
      }
      return (data && data.message) ? data.message : fallback;
    }

    function setSubmitLoading(btnId, isLoading, defaultHtml) {
      const btn = document.getElementById(btnId);
      if (btn) {
        btn.disabled = isLoading;
        btn.innerHTML = isLoading
          ? '<span class="material-symbols-outlined text-[16px] animate-spin">progress_activity</span><span>Menyimpan...</span>'
          : defaultHtml;
      }
      const docAddBtn = document.getElementById('manageDoctorAddSubmitBtn');
      if (btnId === 'manageAddSubmitBtn' && docAddBtn) {
        docAddBtn.disabled = isLoading;
        docAddBtn.innerHTML = isLoading
          ? '<span class="material-symbols-outlined text-[16px] animate-spin">progress_activity</span><span>Menyimpan...</span>'
          : '<span class="material-symbols-outlined text-sm">person_add</span><span>Simpan Dokter</span>';
      }
      const docEditBtn = document.getElementById('manageDoctorEditSubmitBtn');
      if (btnId === 'manageEditSubmitBtn' && docEditBtn) {
        docEditBtn.disabled = isLoading;
        docEditBtn.innerHTML = isLoading
          ? '<span class="material-symbols-outlined text-[16px] animate-spin">progress_activity</span><span>Menyimpan...</span>'
          : '<span class="material-symbols-outlined text-sm">save</span><span>Simpan Perubahan</span>';
      }
    }

    async function submitManageEdit() {
      const { type, id } = activeActionContext;
      if (!type || !id) return;
      const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
      const defaultBtnHtml = '<span class="material-symbols-outlined text-[16px]">save</span><span>Simpan Perubahan</span>';
      showModalFormError('edit', null);
      setSubmitLoading('manageEditSubmitBtn', true, defaultBtnHtml);

      try {
        if (type === 'doctor') {
          const docs = window.LIVE_MANAGE_DOCTORS || [];
          const docIdx = docs.findIndex(d => String(d.id) === String(id));
          if (docIdx === -1) { showToast('Data dokter tidak ditemukan di cache.', 'error'); return; }
          const instSel = document.getElementById('editDocInstId');
          const provName = document.getElementById('editDocProv')?.value || '';
          let phone = document.getElementById('editDocPhone')?.value || '';
          phone = phone.trim();
          if (phone.startsWith('0')) {
            phone = '+62' + phone.substring(1);
          } else if (phone && !phone.startsWith('+')) {
            phone = '+62' + phone;
          }

          const name = (document.getElementById('editDocName')?.value || '').trim();
          const email = (document.getElementById('editDocEmail')?.value || '').trim();
          const status = document.getElementById('editDocStatus')?.value || 'ACTIVE';

          if (!name) {
            showModalFormError('edit', 'Nama Lengkap Dokter wajib diisi!');
            showToast('Nama Lengkap Dokter wajib diisi!', 'error');
            return;
          }
          if (!email) {
            showModalFormError('edit', 'Alamat Email wajib diisi!');
            showToast('Alamat Email wajib diisi!', 'error');
            return;
          }

          let branchId = '';
          const matched = (window.LIVE_MANAGE_BRANCHES || []).find(b => b.branch_name && b.branch_name.toLowerCase().includes(provName.toLowerCase()));
          if (matched && matched.id) {
            branchId = matched.id;
          } else if (docs[docIdx].branch_id) {
            branchId = docs[docIdx].branch_id;
          }

          const picEl = document.getElementById('editDocAssignedTo');
          const selPicOpt = picEl?.selectedOptions?.[0];
          const picVal = picEl?.value || null;
          const picText = selPicOpt && selPicOpt.value ? (selPicOpt.getAttribute('data-name') || selPicOpt.text.replace(/\(Admin POGI\)/g, '').trim()) : null;
          const rawPicId = selPicOpt && selPicOpt.value ? (selPicOpt.getAttribute('data-id') || picVal) : null;
          const isUuid = (val) => /^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i.test(val || '');
          const validBranchId = isUuid(branchId) ? branchId : (isUuid(docs[docIdx]?.branch_id) ? docs[docIdx].branch_id : null);
          const validPicId = isUuid(rawPicId) ? rawPicId : null;
          const validInstId = isUuid(instSel?.value) ? instSel.value : null;

          const payload = {
            name: name,
            specialization_title: docs[docIdx]?.specialization_title || 'Sp.OG',
            birth_place: (document.getElementById('editDocBirthPlace')?.value || '').trim() || null,
            birth_date: document.getElementById('editDocBirthDate')?.value || null,
            address: (document.getElementById('editDocAddress')?.value || '').trim() || null,
            str_number: document.getElementById('editDocStr')?.value || '',
            phone: phone,
            email: email,
            province: provName,
            branch_id: validBranchId,
            institution_id: validInstId,
            assigned_pic_id: validPicId,
            assigned_to: picText,
            period_start: document.getElementById('editDocPeriodStart')?.value || '',
            period_end: document.getElementById('editDocPeriodEnd')?.value || '',
            plataran_sehat_username: document.getElementById('editDocPlataranUser')?.value || null,
            plataran_sehat_password: document.getElementById('editDocPlataranPass')?.value || null,
            status: status,
            is_active: (status === 'ACTIVE')
          };
          const res = await fetch('/manage/doctor/' + encodeURIComponent(id) + '/update', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf },
            body: JSON.stringify(payload)
          });
          const data = await res.json();
          if (!res.ok || !data.success) {
            const errMsg = data.message || (data.errors ? Object.values(data.errors).flat().join(', ') : 'Gagal memperbarui dokter.');
            showModalFormError('edit', errMsg);
            showToast(errMsg, 'error');
            return;
          }
          const prevLmsPass = docs[docIdx].plataran_sehat_password || '';
          Object.assign(docs[docIdx], payload);
          docs[docIdx].plataran_sehat_password = (data.item && data.item.plataran_sehat_password !== undefined)
            ? data.item.plataran_sehat_password
            : (payload.plataran_sehat_password ? payload.plataran_sehat_password : prevLmsPass);
          docs[docIdx].assigned_pic_id = payload.assigned_pic_id;
          docs[docIdx].assigned_to = payload.assigned_to;
          docs[docIdx].assigned_pic_name = payload.assigned_to;
          const isAct = (payload.status === 'ACTIVE' || payload.is_active === true);
          docs[docIdx].is_active = isAct;
          docs[docIdx].status = isAct ? 'Active' : 'Non-Active';
          docs[docIdx].raw_status = payload.status;
          docs[docIdx].primary_institution_id = payload.institution_id;
          if (instSel && instSel.value) {
            const txt = instSel.options[instSel.selectedIndex].text;
            docs[docIdx].institution = txt;
            docs[docIdx].hospital = txt;
          }
          if (matched) {
            docs[docIdx].branch = matched.branch_name;
          }
          if (payload.assigned_to) {
            docs[docIdx].assigned_to = payload.assigned_to;
            docs[docIdx].assigned_pic_name = payload.assigned_to;
          }
          closeManageEditModal();
          currentFilteredCache.doctor = null;
          renderManageDoctorTable(null, false);
          showToast('Data Dokter ' + docs[docIdx].name + ' berhasil diperbarui!', 'success');
        } else if (type === 'institution') {
          const instList = window.LIVE_MANAGE_INSTITUTIONS || [];
          const instIdx = instList.findIndex(i => String(i.id) === String(id));
          if (instIdx === -1) { showToast('Data institusi tidak ditemukan di cache.', 'error'); return; }
          const instSt = document.getElementById('editInstStatus')?.value || 'ACTIVE';
          const payload = {
            name: document.getElementById('editInstName').value,
            code: document.getElementById('editInstCode').value,
            institution_type: document.getElementById('editInstType').value,
            hospital_class: document.getElementById('editInstClass').value,
            province: document.getElementById('editInstProv').value,
            city: document.getElementById('editInstCity').value,
            address: document.getElementById('editInstAddr').value,
            status: instSt,
            is_active: (instSt === 'ACTIVE')
          };
          const res = await fetch('/manage/institution/' + encodeURIComponent(id) + '/update', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf },
            body: JSON.stringify(payload)
          });
          const data = await res.json();
          if (!res.ok || !data.success) { showToast(data.message || 'Gagal memperbarui institusi.', 'error'); return; }
          Object.assign(instList[instIdx], payload);
          instList[instIdx].type = payload.institution_type;
          instList[instIdx].status = payload.status === 'ACTIVE' ? 'Aktif' : 'Nonaktif';
          instList[instIdx].is_active = (payload.status === 'ACTIVE');
          instList[instIdx].lastActivity = new Date().toLocaleDateString('id-ID', { day: '2-digit', month: 'short', year: 'numeric' }) + ', ' + new Date().toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' }).replace(':', '.') + ' WIB';
          currentFilteredCache.institution = null;
          renderManageInstTable(null, false);
          showToast('Data Institusi berhasil diperbarui!', 'success');
        } else if (type === 'branch') {
          const brList = window.LIVE_MANAGE_BRANCHES || [];
          const brIdx = brList.findIndex(b => String(b.id) === String(id));
          if (brIdx === -1) { showToast('Data cabang tidak ditemukan di cache.', 'error'); return; }
          const provSel = document.getElementById('editBrProv');
          const provName = provSel?.options[provSel.selectedIndex]?.text || brList[brIdx].province_name || '-';
          const payload = {
            branch_code: document.getElementById('editBrCode').value.trim().toUpperCase(),
            branch_name: document.getElementById('editBrName').value.trim(),
            province_id: provSel?.value || null,
            chair_name: document.getElementById('editBrChair').value.trim(),
            chair_title: document.getElementById('editBrChairTitle').value.trim(),
            contact_phone: document.getElementById('editBrPhone').value.trim(),
            contact_email: document.getElementById('editBrEmail').value.trim(),
            secretariat_address: document.getElementById('editBrAddr').value.trim(),
            latitude: document.getElementById('editBrLat').value,
            longitude: document.getElementById('editBrLng').value
          };
          const res = await fetch('/manage/branch/' + encodeURIComponent(id) + '/update', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf },
            body: JSON.stringify(payload)
          });
          const data = await res.json();
          if (!res.ok || !data.success) { showToast(extractValidationMessage(data, 'Gagal memperbarui cabang.'), 'error'); return; }
          Object.assign(brList[brIdx], payload, { province_name: provName });
          currentFilteredCache.branch = null;
          renderManageBranchTable(null, false);
          showToast('Data Cabang POGI berhasil diperbarui!', 'success');
        } else if (type === 'event') {
          const evList = window.LIVE_MANAGE_EVENTS || [];
          const evIdx = evList.findIndex(e => String(e.id) === String(id));
          if (evIdx === -1) { showToast('Data event tidak ditemukan di cache.', 'error'); return; }
          const catSel = document.getElementById('editEvCatId');
          const selectedOpt = catSel?.options[catSel.selectedIndex];
          const catDomain = selectedOpt?.getAttribute('data-domain') || evList[evIdx].type || 'PEMBELAJARAN';
          const evDate = document.getElementById('editEvDate').value;
          const evTime = document.getElementById('editEvTime')?.value || null;
          const regStart = document.getElementById('editEvRegStart').value || null;
          const regEnd = document.getElementById('editEvRegEnd').value || null;
          if (regStart && regEnd && regEnd < regStart) {
            showToast('Tanggal berakhir pendaftaran tidak boleh sebelum tanggal mulai pendaftaran.', 'warning');
            return;
          }
          if (evDate && regEnd && evDate < regEnd) {
            showToast('Tanggal pelaksanaan harus sama dengan atau setelah tanggal berakhir pendaftaran.', 'warning');
            return;
          }
          if (evDate && regStart && evDate < regStart) {
            showToast('Tanggal mulai pendaftaran tidak boleh melebihi tanggal pelaksanaan.', 'warning');
            return;
          }
          const payload = {
            name: document.getElementById('editEvName').value,
            category_id: catSel?.value || null,
            type: catDomain,
            credits: document.getElementById('editEvCredits').value,
            organizer: document.getElementById('editEvOrg').value,
            date: evDate,
            event_time: evTime,
            registration_start_date: regStart,
            registration_end_date: regEnd,
            kemenkes_accreditation_number: document.getElementById('editEvAcc').value,
            plataran_sehat_course_id: document.getElementById('editEvPlataran').value
          };
          const res = await fetch('/manage/event/' + encodeURIComponent(id) + '/update', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf },
            body: JSON.stringify(payload)
          });
          const data = await res.json();
          if (!res.ok || !data.success) { showToast(data.message || 'Gagal memperbarui event.', 'error'); return; }
          Object.assign(evList[evIdx], payload);
          evList[evIdx].title = payload.name;
          evList[evIdx].creditsDisplay = String(payload.credits);
          evList[evIdx].credits = parseFloat(payload.credits) || 1;
          if (selectedOpt) evList[evIdx].category = selectedOpt.text.split(' (')[0];
          currentFilteredCache.event = null;
          renderManageEventTable(null, false);
          showToast('Data SKP Event berhasil diperbarui!', 'success');
        } else if (type === 'category') {
          const catList = window.LIVE_MANAGE_CATEGORIES || [];
          const catIdx = catList.findIndex(c => String(c.id) === String(id));
          if (catIdx === -1) { showToast('Data kategori tidak ditemukan di cache.', 'error'); return; }
          const payload = {
            name: document.getElementById('editCatName').value,
            type: document.getElementById('editCatType').value,
            default_credit_value: document.getElementById('editCatDefaultSkp').value,
            description: document.getElementById('editCatDesc').value,
            status: document.getElementById('editCatStatus')?.value || 'ACTIVE'
          };
          const res = await fetch('/manage/category/' + encodeURIComponent(id) + '/update', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf },
            body: JSON.stringify(payload)
          });
          const data = await res.json();
          if (!res.ok || !data.success) { showToast(data.message || 'Gagal memperbarui kategori.', 'error'); return; }
          catList[catIdx].name = payload.name;
          catList[catIdx].domain = payload.type;
          catList[catIdx].type = payload.type;
          catList[catIdx].default_credit_value = parseFloat(payload.default_credit_value) || 0;
          catList[catIdx].standardSkp = catList[catIdx].default_credit_value + ' SKP';
          catList[catIdx].description = payload.description;
          catList[catIdx].status = payload.status;
          currentFilteredCache.category = null;
          renderManageCatTable(null, false);
          showToast('Data Kategori berhasil diperbarui!', 'success');
        } else if (type === 'user') {
          const userList = window.LIVE_MANAGE_USERS || [];
          const usrIdx = userList.findIndex(u => String(u.id) === String(id));
          if (usrIdx === -1) { showToast('Data pengguna tidak ditemukan di cache.', 'error'); return; }
          const branchSel = document.getElementById('editUsrBranch');
          const editPass = document.getElementById('editUsrPass')?.value || '';
          const editPassConfirm = document.getElementById('editUsrPassConfirm')?.value || '';
          const passErr = validatePasswordInput(editPass, editPassConfirm);
          if (passErr) { showModalFormError('edit', passErr); showToast(passErr, 'error'); return; }
          const payload = {
            name: document.getElementById('editUsrName').value,
            email: document.getElementById('editUsrEmail').value,
            phone_number: document.getElementById('editUsrPhone').value,
            role: document.getElementById('editUsrRole').value,
            account_status: document.getElementById('editUsrStatus').value,
            branch_id: branchSel?.value || null,
            password: editPass || null,
            password_confirmation: editPassConfirm || null
          };
          const res = await fetch('/manage/user/' + encodeURIComponent(id) + '/update', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf },
            body: JSON.stringify(payload)
          });
          const data = await res.json();
          if (!res.ok || !data.success) { const msg = extractValidationMessage(data, 'Gagal memperbarui pengguna.'); showModalFormError('edit', msg); showToast(msg, 'error'); return; }
          // Mutasi langsung di index array → dijamin merefleksikan perubahan ke window.LIVE_MANAGE_USERS
          userList[usrIdx].name = payload.name;
          userList[usrIdx].email = payload.email;
          userList[usrIdx].phone_number = payload.phone_number;
          userList[usrIdx].role = payload.role;
          userList[usrIdx].raw_role = (data.item && data.item.raw_role) ? data.item.raw_role : String(payload.role || '').trim().toUpperCase().replace(/[\s/]+/g, '_');
          userList[usrIdx].account_status = payload.account_status;
          userList[usrIdx].is_active = (payload.account_status === 'ACTIVE');
          userList[usrIdx].branch_id = payload.branch_id;
          userList[usrIdx].branch_name = (branchSel && branchSel.value) ? branchSel.options[branchSel.selectedIndex].text : null;
          currentFilteredCache.user = null; // paksa re-render dari window.LIVE_MANAGE_USERS yang sudah dimutasi
          renderManageUserTable(null, false);
          showToast('Data Pengguna berhasil diperbarui ke basis data!', 'success');
          // Jika user mengedit akunnya sendiri → update sidebar & AUTH_USER tanpa reload
          if (String(id) === String(window.AUTH_USER?.id)) {
            const sidebarName = document.getElementById('sidebarUserName');
            const sidebarEmail = document.getElementById('sidebarUserEmail');
            const sidebarAvatar = document.getElementById('sidebarUserAvatar');
            if (sidebarName) sidebarName.textContent = payload.name;
            if (sidebarEmail) sidebarEmail.textContent = payload.email;
            if (sidebarAvatar) {
              const initials = payload.name.trim().split(/\s+/).slice(0, 2).map(w => w[0]).join('').toUpperCase();
              sidebarAvatar.textContent = initials;
            }
            if (window.AUTH_USER) { window.AUTH_USER.name = payload.name; window.AUTH_USER.email = payload.email; }
          }
        }

        closeManageEditModal();
      } catch (err) {
        showToast('Terjadi kesalahan jaringan saat memperbarui data.', 'error');
      } finally {
        setSubmitLoading('manageEditSubmitBtn', false, defaultBtnHtml);
      }
    }

    async function deleteManageItem(type, id) {
      const ok = await window.pogiConfirm({
        title: 'Hapus Data ' + type + '?',
        message: 'Data ' + type + ' ini akan dihapus permanen dari master data POGI dan tidak dapat dibatalkan.',
        confirmText: 'Hapus Data',
        cancelText: 'Batal',
        danger: true,
      });
      if (!ok) {
        return;
      }
      const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
      try {
        const res = await fetch('/manage/' + encodeURIComponent(type) + '/' + encodeURIComponent(id), {
          method: 'DELETE',
          headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf }
        });
        const data = await res.json();
        if (!res.ok || !data.success) {
          showToast(data.message || 'Gagal menghapus data dari basis data.', 'error');
          return;
        }
      } catch (err) {
        showToast('Gagal terhubung ke server saat menghapus data.', 'error');
        return;
      }

      if (type === 'doctor') {
        window.LIVE_MANAGE_DOCTORS = (window.LIVE_MANAGE_DOCTORS || []).filter(d => String(d.id) !== String(id));
        renderManageDoctorTable(null, false);
      } else if (type === 'institution') {
        window.LIVE_MANAGE_INSTITUTIONS = (window.LIVE_MANAGE_INSTITUTIONS || []).filter(i => String(i.id) !== String(id));
        renderManageInstTable(null, false);
      } else if (type === 'branch') {
        window.LIVE_MANAGE_BRANCHES = (window.LIVE_MANAGE_BRANCHES || []).filter(b => String(b.id) !== String(id));
        renderManageBranchTable(null, false);
      } else if (type === 'event') {
        window.LIVE_MANAGE_EVENTS = (window.LIVE_MANAGE_EVENTS || []).filter(e => String(e.id) !== String(id));
        renderManageEventTable(null, false);
      } else if (type === 'category') {
        window.LIVE_MANAGE_CATEGORIES = (window.LIVE_MANAGE_CATEGORIES || []).filter(c => String(c.id) !== String(id));
        renderManageCatTable(null, false);
      } else if (type === 'user') {
        window.LIVE_MANAGE_USERS = (window.LIVE_MANAGE_USERS || []).filter(u => String(u.id) !== String(id));
        renderManageUserTable(null, false);
      }

      showToast('Data ' + type + ' berhasil dihapus dari basis data!', 'warning');
    }

    function openAddModal() {
      return openActiveAddModal();
    }

    function openActiveAddModal() {
      const modal = document.getElementById('manageAddModal');
      const container = document.getElementById('manageAddFormFields');
      if (!modal || !container) return;

      const todayStr = new Date().toISOString().split('T')[0];
      const fiveYearsLater = new Date(new Date().setFullYear(new Date().getFullYear() + 5)).toISOString().split('T')[0];

      if (currentTab === 'doctor') {
        const docModal = document.getElementById('manageDoctorAddModal');
        if (!docModal) return;
        const elName = document.getElementById('addDocName'); if (elName) elName.value = '';
        const elBirthPlace = document.getElementById('addDocBirthPlace'); if (elBirthPlace) elBirthPlace.value = '';
        const elBirthDate = document.getElementById('addDocBirthDate'); if (elBirthDate) elBirthDate.value = '';
        const elAddress = document.getElementById('addDocAddress'); if (elAddress) elAddress.value = '';
        const elStr = document.getElementById('addDocStr'); if (elStr) elStr.value = '';
        const elPhone = document.getElementById('addDocPhone'); if (elPhone) elPhone.value = '';
        const elProv = document.getElementById('addDocProv');
        if (elProv) {
          elProv.value = 'DKI Jakarta';
          if (typeof window.pogiSyncSelect2 === 'function') window.pogiSyncSelect2(elProv);
        }
        if (typeof window.filterDoctorFormInstitutions === 'function') {
          window.filterDoctorFormInstitutions('addDoc', '');
        } else {
          const elInst = document.getElementById('addDocInstId');
          if (elInst) {
            elInst.value = '';
            if (typeof window.pogiSyncSelect2 === 'function') window.pogiSyncSelect2(elInst);
          }
        }
        const elPic = document.getElementById('addDocAssignedTo');
        if (elPic) {
          elPic.value = '';
          if (typeof window.pogiSyncSelect2 === 'function') window.pogiSyncSelect2(elPic);
        }
        const elEmail = document.getElementById('addDocEmail'); if (elEmail) elEmail.value = '';
        const elStatus = document.getElementById('addDocStatus'); if (elStatus) elStatus.value = 'ACTIVE';
        const elPStart = document.getElementById('addDocPeriodStart'); if (elPStart) elPStart.value = '2026-01-01';
        const elPEnd = document.getElementById('addDocPeriodEnd');
        if (elPEnd) {
          elPEnd.min = '2026-01-01';
          elPEnd.value = '2030-12-31';
        }
        const elUser = document.getElementById('addDocPlataranUser'); if (elUser) elUser.value = '';
        const elPass = document.getElementById('addDocPlataranPass'); if (elPass) elPass.value = '';

        docModal.classList.remove('hidden');
        const bodyEl = document.getElementById('manageDoctorAddModalBody');
        if (bodyEl) bodyEl.scrollTop = 0;
        initModalSelect2(docModal);
        return;
      } else if (currentTab === 'institution') {
        setModalMeta('add', 'institution', 'Tambah Rumah Sakit / Faskes', 'Tambahkan fasilitas kesehatan jejaring POGI beserta klasifikasinya');
        container.innerHTML =
          uiSection('local_hospital', 'Identitas Rumah Sakit / Faskes', `
            <div>${uiField('Nama Rumah Sakit / Faskes', true, `<input required type="text" id="addInstName" placeholder="RSUP / RSUD ..." class="${UI_INPUT}" />`)}</div>
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-2 gap-3">
              <div>${uiField('Kode RS', false, `<input type="text" id="addInstCode" placeholder="Kode Kemenkes" class="${UI_INPUT} font-mono" />`)}</div>
              <div>${uiField('Tipe Faskes', true, `<select id="addInstType" class="${UI_SELECT}">${buildInstitutionTypeOptions('RS Jejaring')}</select>`)}</div>
              <div>${uiField('Kelas RS', false, `<select id="addInstClass" class="${UI_SELECT}"><option value="">-</option><option value="A">Kelas A</option><option value="B">Kelas B</option><option value="C">Kelas C</option><option value="D">Kelas D</option></select>`)}</div>
              <div>${uiField('Status Faskes', true, `<select id="addInstStatus" class="${UI_SELECT}"><option value="ACTIVE" selected>Aktif</option><option value="INACTIVE">Nonaktif</option></select>`)}</div>
            </div>
          `) +
          uiSection('location_on', 'Lokasi & Alamat', `
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
              <div>${uiField('Provinsi', true, `<select id="addInstProv" class="${UI_SELECT}">${buildProvinceOptions('DKI Jakarta')}</select>`)}</div>
              <div>${uiField('Kota / Kabupaten', false, `<input type="text" id="addInstCity" placeholder="Jakarta Pusat" class="${UI_INPUT}" />`)}</div>
            </div>
            <div>${uiField('Alamat Lengkap', false, `<textarea id="addInstAddr" rows="2" class="${UI_TEXTAREA}" placeholder="Jl. ..."></textarea>`)}</div>
          `);
      } else if (currentTab === 'event') {
        setModalMeta('add', 'event', 'Tambah Event SKP Terakreditasi', 'Buat kegiatan ilmiah baru dengan bobot SKP dan integrasi Plataran Sehat');
        container.innerHTML =
          uiSection('event_note', 'Informasi Kegiatan Ilmiah', `
            <div>${uiField('Nama Event / Kegiatan', true, `<input required type="text" id="addEvName" placeholder="Contoh: PIT POGI 2026..." class="${UI_INPUT}" />`)}</div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
              <div>${uiField('Kategori Event', true, `<select id="addEvCatId" class="${UI_SELECT}">${buildCategoryOptions('', '')}</select>`)}</div>
              <div>${uiField('Nilai Kredit SKP', true, `<input required type="number" step="0.5" min="0.5" id="addEvCredits" value="2" class="${UI_INPUT}" />`)}</div>
            </div>
          `) +
          uiSection('verified', 'Jadwal & Akreditasi Kemenkes', `
            <div>${uiField('Penyelenggara', true, `<input required type="text" id="addEvOrg" value="PP POGI" class="${UI_INPUT}" />`)}</div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
              <div>${uiField('Tanggal Pelaksanaan', true, `<input required type="date" id="addEvDate" value="${todayStr}" class="${UI_INPUT}" />`)}</div>
              <div>${uiField('Jam Pelaksanaan', false, `<input type="time" id="addEvTime" value="08:00" class="${UI_INPUT}" />`)}</div>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
              <div>${uiField('Tanggal Mulai Pendaftaran', false, `<input type="date" id="addEvRegStart" value="${todayStr}" class="${UI_INPUT}" />`)}</div>
              <div>${uiField('Tanggal Berakhir Pendaftaran', false, `<input type="date" id="addEvRegEnd" value="${todayStr}" class="${UI_INPUT}" />`)}</div>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
              <div>${uiField('No. Akreditasi Kemenkes', false, `<input type="text" id="addEvAcc" placeholder="Nomor SKP Kemenkes" class="${UI_INPUT} font-mono" />`)}</div>
              <div>${uiField('ID Course Plataran Sehat', false, `<input type="text" id="addEvPlataran" placeholder="PS-..." class="${UI_INPUT} font-mono" />`)}</div>
            </div>
          `);
      } else if (currentTab === 'category') {
        setModalMeta('add', 'category', 'Tambah Kategori Kegiatan SKP', 'Kelompokkan aktivitas SKP berdasarkan ranah resmi Kemenkes');
        container.innerHTML =
          uiSection('category', 'Detail Kategori & Ranah SKP', `
            <div>${uiField('Nama Kategori', true, `<input required type="text" id="addCatName" placeholder="Contoh: Workshop Ultrasonografi..." class="${UI_INPUT}" />`)}</div>
            <div>${uiField('Ranah SKP', true, uiSegmentedPills('addCatType', 'PEMBELAJARAN', [
              { value: 'PEMBELAJARAN', label: 'Pembelajaran' },
              { value: 'PELAYANAN', label: 'Pelayanan' },
              { value: 'PENGABDIAN', label: 'Pengabdian' },
              { value: 'PUBLIKASI_ILMIAH', label: 'Publikasi Ilmiah' }
            ]))}</div>
            <div>${uiField('Default Nilai SKP', false, `<input type="number" step="0.5" min="0" id="addCatDefaultSkp" value="2" class="${UI_INPUT}" />`)}</div>
            <div>${uiField('Status Kategori', true, uiSegmentedPills('addCatStatus', 'ACTIVE', [
              { value: 'ACTIVE', label: 'ACTIVE', dotClass: 'bg-emerald-500', activeClass: 'bg-emerald-600 text-white border-emerald-600 shadow-xs' },
              { value: 'INACTIVE', label: 'INACTIVE', dotClass: 'bg-amber-500', activeClass: 'bg-amber-500 text-white border-amber-500 shadow-xs' }
            ]))}</div>
            <div>${uiField('Deskripsi', false, `<textarea id="addCatDesc" rows="2" placeholder="Keterangan singkat kategori..." class="${UI_TEXTAREA}"></textarea>`)}</div>
          `);
      } else if (currentTab === 'user') {
        setModalMeta('add', 'user', 'Tambah Pengguna & Hak Akses', 'Buat akun pengelola atau anggota baru dengan peran RBAC dan status akun');
        container.innerHTML =
          uiSection('person', 'Profil & Kontak Pengguna', `
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
              <div>${uiField('Nama Lengkap', true, uiIconInput('person', `<input required type="text" id="addUsrName" placeholder="Nama lengkap..." class="${UI_INPUT} pl-9" />`))}</div>
              <div>${uiField('No. Telepon / WhatsApp', false, uiIconInput('call', `<input type="text" id="addUsrPhone" placeholder="+62812..." class="${UI_INPUT} pl-9 font-mono" />`))}</div>
            </div>
            <div>${uiField('Alamat Email', true, uiIconInput('mail', `<input required type="email" id="addUsrEmail" placeholder="user@pogi.or.id" class="${UI_INPUT} pl-9 font-mono"  autocomplete="email" />`))}</div>
          `) +
          uiSection('admin_panel_settings', 'Hak Akses, Status & Keamanan', `
            <div id="addUsrRoleGrid" class="grid grid-cols-1 gap-3">
              <div>${uiField('Role / Peran Akses', true, `<select id="addUsrRole" class="${UI_SELECT}" onchange="toggleBranchField('add', this.value)">${buildUserRoleOptions('')}</select>`)}</div>
              <div id="addUsrBranchWrapper" style="display:none">${uiField('Cabang POGI (Opsional)', false, `<select id="addUsrBranch" class="${UI_SELECT}">${buildBranchOptions('')}</select>`)}</div>
            </div>
            <div>${uiField('Status Akun', true, uiSegmentedPills('addUsrStatus', 'ACTIVE', [
              { value: 'ACTIVE', label: 'ACTIVE', dotClass: 'bg-emerald-500', activeClass: 'bg-emerald-600 text-white border-emerald-600 shadow-xs' },
              { value: 'INACTIVE', label: 'INACTIVE', dotClass: 'bg-amber-500', activeClass: 'bg-amber-500 text-white border-amber-500 shadow-xs' },
              { value: 'BLOCK', label: 'BLOCK', dotClass: 'bg-rose-500', activeClass: 'bg-rose-600 text-white border-rose-600 shadow-xs' }
            ]))}</div>
            <div>${uiPasswordWithConfirm('addUsrPass', 'addUsrPassConfirm', 'Password', 'Minimal 8 karakter', true)}</div>
          `);
      } else if (currentTab === 'branch') {
        setModalMeta('add', 'branch', 'Tambah Cabang POGI Baru', 'Daftarkan cabang daerah resmi beserta pengurus, kontak sekretariat, dan titik koordinat peta');
        container.innerHTML =
          uiSection('hub', 'Identitas Cabang & Wilayah', `
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
              <div>${uiField('Kode Cabang', true, `<input required type="text" id="addBrCode" placeholder="POGI-XX" class="${UI_INPUT} font-mono uppercase" />`)}</div>
              <div class="sm:col-span-2">${uiField('Nama Cabang POGI', true, `<input required type="text" id="addBrName" placeholder="POGI Cabang ..." class="${UI_INPUT}" />`)}</div>
            </div>
            <div>${uiField('Provinsi Wilayah', true, `<select id="addBrProv" class="${UI_SELECT}">${(window.LIVE_MANAGE_PROVINCES || []).map(p => `<option value="${window.pogiEscapeHtml(p.id)}">${window.pogiEscapeHtml(p.name)}</option>`).join('')}</select>`)}</div>
          `) +
          uiSection('badge', 'Pengurus & Kontak Sekretariat', `
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
              <div>${uiField('Nama Ketua Cabang', false, `<input type="text" id="addBrChair" placeholder="dr. ..., Sp.OG" class="${UI_INPUT}" />`)}</div>
              <div>${uiField('Jabatan Pengurus', false, `<input type="text" id="addBrChairTitle" placeholder="Ketua POGI Cabang ..." class="${UI_INPUT}" />`)}</div>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
              <div>${uiField('No. Telepon / WhatsApp', false, `<input type="text" id="addBrPhone" placeholder="0812-..." class="${UI_INPUT} font-mono" />`)}</div>
              <div>${uiField('Email Sekretariat', false, `<input type="email" id="addBrEmail" placeholder="sekretariat@..." class="${UI_INPUT} font-mono" />`)}</div>
            </div>
            <div>${uiField('Alamat Sekretariat', false, `<textarea id="addBrAddr" rows="2" placeholder="Alamat lengkap sekretariat..." class="${UI_TEXTAREA}"></textarea>`)}</div>
          `) +
          uiSection('pin_drop', 'Titik Koordinat Peta Dashboard', `
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
              <div>${uiField('Latitude', false, `<input type="number" step="0.000001" id="addBrLat" placeholder="-6.208800" class="${UI_INPUT} font-mono" />`)}</div>
              <div>${uiField('Longitude', false, `<input type="number" step="0.000001" id="addBrLng" placeholder="106.845600" class="${UI_INPUT} font-mono" />`)}</div>
            </div>
          `);
      }

      modal.classList.remove('hidden');
      initModalSelect2(modal);
    }

    function closeManageAddModal() {
      const modal = document.getElementById('manageAddModal');
      if (modal) modal.classList.add('hidden');
      const docModal = document.getElementById('manageDoctorAddModal');
      if (docModal) docModal.classList.add('hidden');
    }

    // Tampilkan/sembunyikan field Cabang POGI sesuai role
    function toggleBranchField(mode, roleVal) {
      const wrapperId = mode === 'add' ? 'addUsrBranchWrapper' : 'editUsrBranchWrapper';
      const gridId   = mode === 'add' ? 'addUsrRoleGrid'      : 'editUsrRoleGrid';
      const wrapper  = document.getElementById(wrapperId);
      const grid     = document.getElementById(gridId);
      if (!wrapper) return;
      const show = roleVal === 'Admin Cabang';
      wrapper.style.display = show ? '' : 'none';
      if (grid) grid.className = show
        ? 'grid grid-cols-1 sm:grid-cols-2 gap-3'
        : 'grid grid-cols-1 gap-3';
      
      const branchSelId = mode === 'add' ? 'addUsrBranch' : 'editUsrBranch';
      const branchSel = document.getElementById(branchSelId);
      if (show) {
        if (branchSel && typeof window.pogiInitAllSelect2 === 'function') {
          window.pogiInitAllSelect2(wrapper, { reinit: true });
        }
      } else {
        // Reset nilai branch jika disembunyikan
        if (branchSel) {
          branchSel.value = '';
          if (typeof window.pogiSyncSelect2 === 'function') {
            window.pogiSyncSelect2(branchSel);
          }
        }
      }
    }

    async function submitManageAdd() {
      const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
      let payload = { entity_type: currentTab };

      if (currentTab === 'doctor') {
        let phone = document.getElementById('addDocPhone')?.value || '';
        phone = phone.trim();
        if (phone.startsWith('0')) {
          phone = '+62' + phone.substring(1);
        } else if (phone && !phone.startsWith('+')) {
          phone = '+62' + phone;
        }

        const name = (document.getElementById('addDocName')?.value || '').trim();
        const email = (document.getElementById('addDocEmail')?.value || '').trim();
        const status = document.getElementById('addDocStatus')?.value || 'ACTIVE';
        const provName = document.getElementById('addDocProv')?.value || '';

        if (!name) {
          showModalFormError('add', 'Nama Lengkap Dokter wajib diisi!');
          showToast('Nama Lengkap Dokter wajib diisi!', 'error');
          return;
        }
        if (!email) {
          showModalFormError('add', 'Alamat Email wajib diisi!');
          showToast('Alamat Email wajib diisi!', 'error');
          return;
        }

        let branchId = '';
        const matched = (window.LIVE_MANAGE_BRANCHES || []).find(b => b.branch_name && b.branch_name.toLowerCase().includes(provName.toLowerCase()));
        if (matched) {
          branchId = matched.id;
        }

        const addPicEl = document.getElementById('addDocAssignedTo');
        const selAddPicOpt = addPicEl?.selectedOptions?.[0];
        const addPicVal = addPicEl?.value || null;
        const addPicText = selAddPicOpt && selAddPicOpt.value ? (selAddPicOpt.getAttribute('data-name') || selAddPicOpt.text.replace(/\(Admin POGI\)/g, '').trim()) : null;
        const rawAddPicId = selAddPicOpt && selAddPicOpt.value ? (selAddPicOpt.getAttribute('data-id') || addPicVal) : null;
        const isUuidAdd = (val) => /^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i.test(val || '');
        const validAddBranchId = isUuidAdd(branchId) ? branchId : null;
        const addInstVal = document.getElementById('addDocInstId')?.value;
        const validAddInstId = isUuidAdd(addInstVal) ? addInstVal : null;
        const validAddPicId = isUuidAdd(rawAddPicId) ? rawAddPicId : null;

        payload.name = name;
        payload.birth_place = (document.getElementById('addDocBirthPlace')?.value || '').trim() || null;
        payload.birth_date = document.getElementById('addDocBirthDate')?.value || null;
        payload.address = (document.getElementById('addDocAddress')?.value || '').trim() || null;
        payload.str_number = document.getElementById('addDocStr')?.value || '';
        payload.phone = phone;
        payload.province = provName;
        payload.branch_id = validAddBranchId;
        payload.institution_id = validAddInstId;
        payload.assigned_pic_id = validAddPicId;
        payload.assigned_to = addPicText;
        payload.email = email;
        payload.status = status;
        payload.is_active = (status === 'ACTIVE');
        payload.period_start = document.getElementById('addDocPeriodStart')?.value || '2026-01-01';
        payload.period_end = document.getElementById('addDocPeriodEnd')?.value || '2030-12-31';
        payload.plataran_sehat_username = document.getElementById('addDocPlataranUser')?.value || null;
        payload.plataran_sehat_password = document.getElementById('addDocPlataranPass')?.value || null;
        payload.specialization_title = 'Sp.OG';
      } else if (currentTab === 'institution') {
        payload.name = document.getElementById('addInstName').value;
        payload.code = document.getElementById('addInstCode').value;
        payload.institution_type = document.getElementById('addInstType').value;
        payload.hospital_class = document.getElementById('addInstClass').value;
        payload.province = document.getElementById('addInstProv').value;
        payload.city = document.getElementById('addInstCity').value;
        payload.address = document.getElementById('addInstAddr').value;
        payload.status = document.getElementById('addInstStatus')?.value || 'ACTIVE';
        payload.is_active = (payload.status === 'ACTIVE');
      } else if (currentTab === 'event') {
        const catSel = document.getElementById('addEvCatId');
        const selectedOpt = catSel?.options[catSel.selectedIndex];
        const evDate = document.getElementById('addEvDate').value;
        const evTime = document.getElementById('addEvTime')?.value || null;
        const regStart = document.getElementById('addEvRegStart').value || null;
        const regEnd = document.getElementById('addEvRegEnd').value || null;
        if (regStart && regEnd && regEnd < regStart) {
          showToast('Tanggal berakhir pendaftaran tidak boleh sebelum tanggal mulai pendaftaran.', 'warning');
          return;
        }
        if (evDate && regEnd && evDate < regEnd) {
          showToast('Tanggal pelaksanaan harus sama dengan atau setelah tanggal berakhir pendaftaran.', 'warning');
          return;
        }
        if (evDate && regStart && evDate < regStart) {
          showToast('Tanggal mulai pendaftaran tidak boleh melebihi tanggal pelaksanaan.', 'warning');
          return;
        }
        payload.name = document.getElementById('addEvName').value;
        payload.category_id = catSel?.value || null;
        payload.type = selectedOpt?.getAttribute('data-domain') || 'PEMBELAJARAN';
        payload.credits = document.getElementById('addEvCredits').value;
        payload.organizer = document.getElementById('addEvOrg').value;
        payload.date = evDate;
        payload.event_time = evTime;
        payload.registration_start_date = regStart;
        payload.registration_end_date = regEnd;
        payload.kemenkes_accreditation_number = document.getElementById('addEvAcc').value;
        payload.plataran_sehat_course_id = document.getElementById('addEvPlataran').value;
      } else if (currentTab === 'category') {
        payload.name = document.getElementById('addCatName').value;
        payload.type = document.getElementById('addCatType').value;
        payload.default_credit_value = document.getElementById('addCatDefaultSkp').value;
        payload.description = document.getElementById('addCatDesc').value;
        payload.status = document.getElementById('addCatStatus')?.value || 'ACTIVE';
      } else if (currentTab === 'user') {
        const addPass = document.getElementById('addUsrPass')?.value || '';
        const addPassConfirm = document.getElementById('addUsrPassConfirm')?.value || '';
        const passErr = validatePasswordInput(addPass, addPassConfirm, true);
        if (passErr) { showModalFormError('add', passErr); showToast(passErr, 'error'); return; }
        payload.name = document.getElementById('addUsrName').value;
        payload.phone_number = document.getElementById('addUsrPhone').value;
        payload.email = document.getElementById('addUsrEmail').value;
        payload.role = document.getElementById('addUsrRole').value;
        payload.account_status = document.getElementById('addUsrStatus')?.value || 'ACTIVE';
        payload.branch_id = document.getElementById('addUsrBranch')?.value || null;
        payload.password = addPass || null;
        payload.password_confirmation = addPassConfirm || null;
      } else if (currentTab === 'branch') {
        payload.branch_code = document.getElementById('addBrCode').value.trim().toUpperCase();
        payload.branch_name = document.getElementById('addBrName').value.trim();
        payload.province_id = document.getElementById('addBrProv')?.value || null;
        payload.chair_name = document.getElementById('addBrChair').value.trim();
        payload.chair_title = document.getElementById('addBrChairTitle').value.trim();
        payload.contact_phone = document.getElementById('addBrPhone').value.trim();
        payload.contact_email = document.getElementById('addBrEmail').value.trim();
        payload.secretariat_address = document.getElementById('addBrAddr').value.trim();
        payload.latitude = document.getElementById('addBrLat').value;
        payload.longitude = document.getElementById('addBrLng').value;
      }

      const defaultBtnHtml = '<span class="material-symbols-outlined text-[16px]">check_circle</span><span>Simpan Data</span>';
      showModalFormError('add', null);
      setSubmitLoading('manageAddSubmitBtn', true, defaultBtnHtml);

      try {
        const res = await fetch('/manage/store', {
          method: 'POST',
          headers: {
            'Content-Type': 'application/json',
            'Accept': 'application/json',
            'X-CSRF-TOKEN': csrf
          },
          body: JSON.stringify(payload)
        });
        const data = await res.json();
        if (!res.ok || !data.success) {
          const msg = extractValidationMessage(data, 'Gagal menyimpan data ke basis data.');
          showModalFormError('add', msg);
          showToast(msg, 'error');
          return;
        }

        const list = getDefaultListForTab(currentTab);
        if (data.item && !data.item.lastActivity) {
          data.item.lastActivity = new Date().toLocaleDateString('id-ID', { day: '2-digit', month: 'short', year: 'numeric' }) + ', ' + new Date().toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' }).replace(':', '.') + ' WIB';
        }
        list.unshift(data.item);

        if (currentTab === 'doctor') {
          renderManageDoctorTable(null, true);
          showToast('Dokter baru berhasil disimpan ke basis data!', 'success');
        } else if (currentTab === 'institution') {
          renderManageInstTable(null, true);
          showToast('Institusi baru berhasil disimpan ke basis data!', 'success');
        } else if (currentTab === 'branch') {
          renderManageBranchTable(null, true);
          showToast('Cabang POGI baru berhasil disimpan ke basis data!', 'success');
        } else if (currentTab === 'event') {
          renderManageEventTable(null, true);
          showToast('SKP Event baru berhasil disimpan ke basis data!', 'success');
        } else if (currentTab === 'category') {
          renderManageCatTable(null, true);
          showToast('Kategori baru berhasil disimpan ke basis data!', 'success');
        } else if (currentTab === 'user') {
          renderManageUserTable(null, true);
          showToast('Pengguna baru berhasil disimpan ke basis data!', 'success');
        }

        closeManageAddModal();
      } catch (err) {
        showToast('Terjadi kesalahan jaringan saat menyimpan data.', 'error');
      } finally {
        setSubmitLoading('manageAddSubmitBtn', false, defaultBtnHtml);
      }
    }
  </script>
@endsection