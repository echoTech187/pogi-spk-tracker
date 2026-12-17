    <!-- ========================================== -->
    <!-- PANE 3: SKP EVENT MASTER                   -->
    <!-- ========================================== -->
    <div id="pane-event" class="hidden space-y-4">
      <!-- Toolbar Filters -->
      <div class="p-3 sm:p-5 rounded-2xl bg-white border border-slate-200/90 shadow-2xs">
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-2.5 sm:gap-3">
          <div>
            <label for="searchManageEventInput" class="block font-bold text-slate-700 mb-1 text-xs">Cari Event / Topik Ilmiah</label>
            <div class="flex items-center gap-2">
              <div class="relative flex-1 min-w-0 flex items-center">
                <span class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 z-10 text-slate-400 text-[15px] pointer-events-none" aria-hidden="true">search</span>
                <input id="searchManageEventInput" onkeyup="filterManageEventTable()" type="text" placeholder="Ketik nama workshop, PIT..." class="w-full h-[38px] pl-9 pr-3 bg-slate-50 border border-slate-200 rounded-xl text-xs font-semibold focus:outline-none focus:ring-1 focus:ring-emerald-700" />
              </div>
              <button type="button" onclick="openMobileFilterDrawer('manageEventFilterDrawer')" aria-label="Buka Filter Event SKP"
                class="sm:hidden h-[38px] px-3 rounded-xl bg-slate-50 border border-slate-200 text-slate-700 text-xs font-bold inline-flex items-center gap-1.5 shrink-0 cursor-pointer">
                <span class="material-symbols-outlined text-base text-[#16b3ac]" aria-hidden="true">tune</span>
                <span>Filter</span>
              </button>
              @if(!empty($canManageTabPerms['event']['import']) || !empty($canManageTabPerms['event']['export']))
              <button type="button" onclick="openManageMobileActionsDrawer('event')" aria-label="Opsi Import &amp; Export Event SKP"
                class="sm:hidden w-[38px] h-[38px] rounded-xl bg-slate-50 border border-slate-200 text-slate-700 inline-flex items-center justify-center shrink-0 cursor-pointer">
                <span class="material-symbols-outlined text-lg" aria-hidden="true">more_vert</span>
              </button>
              @endif
            </div>
          </div>

          <div id="manageEventFilterDrawer" data-mobile-filter-drawer="Filter Event SKP" class="hidden sm:contents">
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

            <div class="col-span-2 sm:col-span-full flex flex-col sm:flex-row sm:items-center justify-between gap-3 text-xs pt-3 mt-1 border-t border-slate-100 text-slate-500">
              <div class="flex items-center">
                @rbac('btn.manage.reset_filter')
                <button type="button" data-rbac="btn.manage.reset_filter" onclick="resetManageEventFilters()" class="text-[#16b3ac] font-bold hover:underline">Reset Filter</button>
                @endrbac
              </div>
              <div class="hidden sm:flex items-center gap-2 w-full sm:w-auto">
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
                <span class="hidden sm:contents">
                  <button type="button" data-rbac="btn.manage.event.create" onclick="openActiveAddModal()" class="inline-flex px-3.5 py-1.5 rounded-xl bg-[#16b3ac] hover:bg-[#129993] text-white text-xs font-extrabold shadow-xs transition items-center justify-center gap-1.5 rbac-operational">
                    <span class="material-symbols-outlined text-sm">add_circle</span>
                    <span>Tambah Event SKP</span>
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
