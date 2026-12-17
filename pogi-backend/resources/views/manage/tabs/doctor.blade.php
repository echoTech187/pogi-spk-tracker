    <!-- ========================================== -->
    <!-- PANE 1: DOCTOR MASTER                      -->
    <!-- ========================================== -->
    <div id="pane-doctor" class="space-y-4">
      <!-- Toolbar Filters (Persis Doctors.html) -->
      <div class="p-3 sm:p-5 rounded-2xl bg-white border border-slate-200/90 shadow-2xs">
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-2.5 sm:gap-3">
          <div>
            <label for="searchManageDoctorInput" class="block font-bold text-slate-700 mb-1 text-xs">Cari Nama Dokter / Nomor STR</label>
            <div class="flex items-center gap-1.5">
              <div class="relative flex-1 min-w-0 flex items-center">
                <span class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 z-10 text-slate-400 text-[15px] pointer-events-none" aria-hidden="true">search</span>
                <input id="searchManageDoctorInput" onkeyup="filterManageDoctorTable()" type="text" placeholder="Ketik nama spesialis atau STR..." class="w-full h-[38px] pl-9 pr-3 bg-slate-50 border border-slate-200 rounded-xl text-xs font-semibold focus:outline-none focus:ring-1 focus:ring-emerald-700" />
              </div>
              <div class="sm:hidden flex items-center gap-0.5 shrink-0">
                <button type="button" onclick="openMobileFilterDrawer('manageDoctorFilterDrawer')" aria-label="Buka Filter Dokter" title="Filter"
                  class="pogi-ghost-btn w-9 h-[38px] rounded-xl text-slate-700 inline-flex items-center justify-center shrink-0 cursor-pointer">
                  <span class="material-symbols-outlined text-[19px] text-[#16b3ac]" aria-hidden="true">tune</span>
                </button>
                @if(!empty($canManageTabPerms['doctor']['import']) || !empty($canManageTabPerms['doctor']['export']))
                <button type="button" onclick="openManageMobileActionsDrawer('doctor')" aria-label="Opsi Import &amp; Export Dokter" title="Opsi Lainnya"
                  class="pogi-ghost-btn w-9 h-[38px] rounded-xl text-slate-700 inline-flex items-center justify-center shrink-0 cursor-pointer">
                  <span class="material-symbols-outlined text-[19px]" aria-hidden="true">more_vert</span>
                </button>
                @endif
              </div>
            </div>
          </div>

          <div id="manageDoctorFilterDrawer" data-mobile-filter-drawer="Filter Data Dokter" class="hidden sm:contents">
            <div>
              <label for="manageDoctorProvFilter" class="block font-bold text-slate-700 mb-1 text-xs">Cabang POGI</label>
              <select id="manageDoctorProvFilter" onchange="filterManageDoctorTable()" class="w-full py-2 px-3 bg-slate-50 border border-slate-200 rounded-xl text-xs font-semibold text-slate-800">
                <option value="ALL">Semua Cabang</option>
                @foreach($filterBranches ?? $branches ?? [] as $b)
                  <option value="{{ $b->id }}">{{ $b->branch_name }}</option>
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

            <div class="col-span-2 sm:col-span-full flex flex-col sm:flex-row sm:items-center justify-end gap-3 pt-3 mt-1 border-t border-slate-100 text-xs text-slate-500">
              <div class="hidden sm:flex sm:items-center gap-2">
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
                <span class="hidden sm:contents">
                  <button type="button" data-rbac="btn.manage.doctor.create" onclick="openActiveAddModal()" class="inline-flex px-3.5 py-2 rounded-xl bg-[#16b3ac] hover:bg-[#129993] text-white text-xs font-extrabold shadow-xs transition items-center justify-center gap-1.5 rbac-operational">
                    <span class="material-symbols-outlined text-sm">person_add</span>
                    <span>Tambah Dokter</span>
                  </button>
                </span>
                @endrbac
              </div>
            </div>
          </div>
        </div>
      </div>

      <!-- Table (Persis Format doctors.html) -->
      <div class="md:neu-surface md:rounded-3xl md:overflow-hidden">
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
        <div id="manageDoctorMobileCards" class="md:hidden space-y-3">
          <!-- Rendered dynamically for mobile -->
        </div>

        <!-- MedCred Pagination Footer -->
        <div id="manageDoctorPagination" class="mt-3 md:mt-0 px-4 py-3.5 rounded-2xl md:rounded-none neu-surface md:shadow-none md:border-0 md:border-t md:border-slate-200/60 flex flex-col sm:flex-row items-center justify-between gap-3 text-xs"></div>
      </div>
    </div>
