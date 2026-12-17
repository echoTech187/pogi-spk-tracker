    <!-- ========================================== -->
    <!-- PANE 5: USER & HAK AKSES                   -->
    <!-- ========================================== -->
    <div id="pane-user" class="hidden space-y-4">
      <!-- Toolbar Filters -->
      <div class="neu-surface p-3.5 sm:p-5 rounded-3xl">
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-2.5 sm:gap-3">
          <div>
            <label for="searchManageUserInput" class="block font-bold text-slate-700 mb-1 text-xs">Cari Pengguna / Email</label>
            <div class="flex items-center gap-1.5">
              <div class="relative flex-1 min-w-0 flex items-center">
                <span class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 z-10 text-slate-400 text-[15px] pointer-events-none" aria-hidden="true">search</span>
                <input id="searchManageUserInput" onkeyup="filterManageUserTable()" type="text" placeholder="Ketik nama admin atau email..." class="w-full h-[38px] pl-9 pr-3 bg-slate-50 border border-slate-200 rounded-xl text-xs font-semibold focus:outline-none focus:ring-1 focus:ring-emerald-700" />
              </div>
              <button type="button" onclick="openMobileFilterDrawer('manageUserFilterDrawer')" aria-label="Buka Filter Pengguna" title="Filter"
                class="pogi-ghost-btn sm:hidden w-9 h-[38px] rounded-xl text-slate-700 inline-flex items-center justify-center shrink-0 cursor-pointer">
                <span class="material-symbols-outlined text-[19px] text-[#16b3ac]" aria-hidden="true">tune</span>
              </button>
            </div>
          </div>

          <div id="manageUserFilterDrawer" data-mobile-filter-drawer="Filter Pengguna &amp; Akses" class="hidden sm:contents">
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

            <div class="hidden sm:flex sm:col-span-full items-center justify-end gap-3 text-xs pt-3 mt-1 border-t border-slate-200/60 text-slate-500">
              <div class="flex items-center gap-2">
                @if(!empty($canManageTabPerms['user']['create']))
                  <button type="button" data-rbac="btn.manage.user.create" onclick="openActiveAddModal()" class="inline-flex px-3.5 py-2 rounded-xl bg-[#16b3ac] hover:bg-[#129993] text-white text-xs font-extrabold transition items-center justify-center gap-1.5 rbac-operational cursor-pointer">
                    <span class="material-symbols-outlined text-sm">manage_accounts</span>
                    <span>Tambah Pengguna</span>
                  </button>
                @else
                <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-white/50 border border-white/80 text-slate-500 text-xs font-semibold">
                  <span class="material-symbols-outlined text-sm">visibility</span>
                  <span>Mode Hanya-Lihat</span>
                </span>
                @endif
              </div>
            </div>
          </div>
        </div>
      </div>

      <!-- Table -->
      <div class="md:neu-surface md:rounded-3xl md:overflow-hidden">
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
        <div id="manageUserMobileCards" class="md:hidden space-y-3">
          <!-- Rendered dynamically for mobile -->
        </div>

        <!-- MedCred Pagination Footer -->
        <div id="manageUserPagination" class="mt-3 md:mt-0 px-4 py-3.5 rounded-2xl md:rounded-none neu-surface md:shadow-none md:border-0 md:border-t md:border-slate-200/60 flex flex-col sm:flex-row items-center justify-between gap-3 text-xs"></div>
      </div>
    </div>
