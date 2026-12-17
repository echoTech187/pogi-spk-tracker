    <!-- ========================================== -->
    <!-- PANE 2: INSTITUTION (RS JEJARING)          -->
    <!-- ========================================== -->
    <div id="pane-institution" class="hidden space-y-4">
      <!-- Toolbar Filters -->
      <div class="p-3 sm:p-5 rounded-2xl bg-white border border-slate-200/90 shadow-2xs">
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-2.5 sm:gap-3">
          <div>
            <label for="searchManageInstInput" class="block font-bold text-slate-700 mb-1 text-xs">Cari Rumah Sakit / Klinik / Alamat</label>
            <div class="flex items-center gap-2">
              <div class="relative flex-1 min-w-0 flex items-center">
                <span class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 z-10 text-slate-400 text-[15px] pointer-events-none" aria-hidden="true">search</span>
                <input id="searchManageInstInput" onkeyup="filterManageInstTable()" type="text" placeholder="Ketik nama rumah sakit..." class="w-full h-[38px] pl-9 pr-3 bg-slate-50 border border-slate-200 rounded-xl text-xs font-semibold focus:outline-none focus:ring-1 focus:ring-emerald-700" />
              </div>
              <button type="button" onclick="openMobileFilterDrawer('manageInstFilterDrawer')" aria-label="Buka Filter Faskes"
                class="sm:hidden h-[38px] px-3 rounded-xl bg-slate-50 border border-slate-200 text-slate-700 text-xs font-bold inline-flex items-center gap-1.5 shrink-0 cursor-pointer">
                <span class="material-symbols-outlined text-base text-[#16b3ac]" aria-hidden="true">tune</span>
                <span>Filter</span>
              </button>
              @if(!empty($canManageTabPerms['institution']['import']) || !empty($canManageTabPerms['institution']['export']))
              <button type="button" onclick="openManageMobileActionsDrawer('institution')" aria-label="Opsi Import &amp; Export Faskes"
                class="sm:hidden w-[38px] h-[38px] rounded-xl bg-slate-50 border border-slate-200 text-slate-700 inline-flex items-center justify-center shrink-0 cursor-pointer">
                <span class="material-symbols-outlined text-lg" aria-hidden="true">more_vert</span>
              </button>
              @endif
            </div>
          </div>

          <div id="manageInstFilterDrawer" data-mobile-filter-drawer="Filter RS &amp; Faskes" class="hidden sm:contents">
            <div>
              <label for="manageInstProvFilter" class="block font-bold text-slate-700 mb-1 text-xs">Cabang POGI</label>
              <select id="manageInstProvFilter" onchange="filterManageInstTable()" class="w-full py-2 px-3 bg-slate-50 border border-slate-200 rounded-xl text-xs font-semibold text-slate-800">
                <option value="ALL">Semua Cabang</option>
                @foreach($filterBranches ?? $branches ?? [] as $b)
                  <option value="{{ $b->id }}">{{ $b->branch_name }}</option>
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

            <div class="col-span-2 sm:col-span-full flex flex-col sm:flex-row sm:items-center justify-between gap-3 pt-3 mt-1 border-t border-slate-100 text-xs text-slate-500">
              <div class="flex items-center">
                @rbac('btn.manage.reset_filter')
                <button type="button" data-rbac="btn.manage.reset_filter" onclick="resetManageInstFilters()" class="text-[#16b3ac] font-bold hover:underline">Reset Filter</button>
                @endrbac
              </div>
              <div class="hidden sm:flex sm:items-center gap-2">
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
                <span class="hidden sm:contents">
                  <button type="button" data-rbac="btn.manage.institution.create" onclick="openActiveAddModal()" class="inline-flex px-3.5 py-2 rounded-xl bg-[#16b3ac] hover:bg-[#129993] text-white text-xs font-extrabold shadow-xs transition items-center justify-center gap-1.5 rbac-operational">
                    <span class="material-symbols-outlined text-sm">domain_add</span>
                    <span>Tambah Institusi</span>
                  </button>
                </span>
                @endrbac
              </div>
            </div>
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
