    <!-- ========================================== -->
    <!-- PANE: MASTER CABANG POGI                   -->
    <!-- ========================================== -->
    <div id="pane-branch" class="hidden space-y-4">
      <div class="p-3 sm:p-5 rounded-2xl bg-white border border-slate-200/90 shadow-2xs">
        <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-2.5 sm:gap-3">
          <div class="flex-1 min-w-0">
            <label for="searchManageBranchInput" class="block font-bold text-slate-700 mb-1 text-xs">Cari Cabang POGI / Ketua / Kontak</label>
            <div class="flex items-center gap-2">
              <div class="relative flex-1 min-w-0 flex items-center">
                <span class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 z-10 text-slate-400 text-[15px] pointer-events-none" aria-hidden="true">search</span>
                <input id="searchManageBranchInput" onkeyup="filterManageBranchTable()" type="text" placeholder="Ketik nama cabang, kode POGI, nama ketua, email..." class="w-full h-[38px] pl-9 pr-3 bg-slate-50 border border-slate-200 rounded-xl text-xs font-semibold focus:outline-none focus:ring-1 focus:ring-emerald-700" />
              </div>
            </div>
          </div>
          <div class="hidden sm:flex items-center gap-2 shrink-0">
            @rbac('btn.manage.branch.create')
            <button type="button" data-rbac="btn.manage.branch.create" onclick="openAddModal()" class="px-3.5 py-2 rounded-xl bg-[#16b3ac] hover:bg-[#129993] text-white font-extrabold text-xs shadow-xs transition flex items-center gap-1.5 cursor-pointer">
              <span class="material-symbols-outlined text-sm">add_location_alt</span>
              <span>Tambah Cabang</span>
            </button>
            @endrbac
          </div>
        </div>
      </div>

      <div class="md:neu-surface md:rounded-3xl md:overflow-hidden">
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
        <div id="manageBranchMobileCards" class="md:hidden space-y-3"></div>
        <div id="manageBranchPagination" class="mt-3 md:mt-0 px-4 py-3.5 rounded-2xl md:rounded-none neu-surface md:shadow-none md:border-0 md:border-t md:border-slate-200/60 flex flex-col sm:flex-row items-center justify-between gap-3 text-xs"></div>
      </div>
    </div>
