    <!-- ========================================== -->
    <!-- PANE 5: USER & HAK AKSES                   -->
    <!-- ========================================== -->
    <div id="pane-user" class="hidden space-y-4">
      <!-- Toolbar Filters -->
      <div class="p-3.5 sm:p-5 rounded-2xl bg-white border border-slate-200/90 shadow-2xs space-y-3 sm:space-y-4">
        <div class="grid grid-cols-2 lg:grid-cols-3 gap-2.5 sm:gap-3">
          <div class="col-span-2 lg:col-span-1">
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
            <button type="button" data-rbac="btn.manage.user.create" onclick="openActiveAddModal()" class="w-full sm:w-auto col-span-2 sm:col-span-1 px-3.5 py-1.5 rounded-xl bg-[#16b3ac] hover:bg-[#129993] text-white text-xs font-extrabold shadow-xs transition flex items-center justify-center gap-1.5 rbac-operational">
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
