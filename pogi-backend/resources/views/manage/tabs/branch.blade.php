    <!-- ========================================== -->
    <!-- PANE: MASTER CABANG POGI                   -->
    <!-- ========================================== -->
    <div id="pane-branch" class="hidden space-y-4">
      <div class="p-3.5 sm:p-5 rounded-2xl bg-white border border-slate-200/90 shadow-2xs space-y-3 sm:space-y-4">
        <div class="grid grid-cols-2 lg:grid-cols-3 gap-2.5 sm:gap-3">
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
