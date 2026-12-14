@extends('layouts.app')

@section('title', 'POGI SKP Tracker - Direktori & Kepatuhan Cabang POGI')
@section('content')

    <!-- Clean Page Header (Modern Enterprise Standard matching Activity Log) -->
    <div class="space-y-1.5 min-w-0 pb-1">
      <h1 class="text-xl sm:text-2xl font-black text-slate-900 tracking-tight">
        Distribusi &amp; Kepatuhan Cabang POGI
      </h1>
      <p class="text-xs text-slate-500 max-w-3xl leading-relaxed">
        Pemetaan persebaran dokter spesialis obstetri &amp; ginekologi dan tingkat kepatuhan pemenuhan standar 160 SKP di 35 cabang POGI seluruh Indonesia.
      </p>
    </div>

    <!-- Search & Filter Bar (Unified in Single Card) -->
    <div class="p-2 sm:p-2.5 rounded-2xl bg-white border border-slate-200/90 shadow-2xs flex flex-col sm:flex-row sm:items-center justify-between gap-2.5 transition hover:border-slate-300 focus-within:border-[#16b3ac] focus-within:ring-2 focus-within:ring-[#16b3ac]/15">
      <div class="flex-1 flex items-center gap-2.5 px-2">
        <span class="material-symbols-outlined text-slate-400 text-lg">search</span>
        <input id="searchProvinceInput" onkeyup="filterProvinces()" type="text" placeholder="Cari nama cabang POGI, ketua pengurus, atau kontak..." class="w-full text-xs font-medium text-slate-800 placeholder:text-slate-400 bg-transparent focus:outline-none" />
      </div>
      <div class="flex items-center gap-2 px-2.5 sm:px-3 py-1.5 sm:py-1 border-t sm:border-t-0 sm:border-l border-slate-100 shrink-0">
        <label class="flex items-center gap-2 text-xs font-bold text-slate-700 cursor-pointer select-none">
          <input id="hideZeroDoctors" type="checkbox" onchange="toggleZeroDoctors()" class="w-4 h-4 rounded text-[#16b3ac] focus:ring-[#16b3ac] border-slate-300 cursor-pointer" />
          <span class="text-xs font-semibold text-slate-600 hover:text-slate-900 transition">Sembunyikan 0 Dokter</span>
        </label>
      </div>
    </div>

    <!-- Tabel Cabang POGI -->
    <div class="rounded-2xl bg-white border border-slate-200/90 shadow-2xs overflow-hidden">
      <div class="hidden md:block overflow-x-auto">
        <table class="w-full text-left text-xs">
          <thead class="bg-slate-50 border-b border-slate-200 text-slate-500 font-extrabold uppercase text-[10px]">
            <tr>
              <th class="py-3 px-2.5 xl:px-3.5 w-10 text-center" scope="col">#</th>
              <th class="py-3 px-2.5 xl:px-3.5" scope="col">Cabang POGI &amp; Pengurus</th>
              <th class="py-3 px-2.5 xl:px-3.5" scope="col">Kontak Sekretariat</th>
              <th class="py-3 px-2.5 xl:px-3.5 text-center" scope="col">Dokter</th>
              <th class="py-3 px-2.5 xl:px-3.5 text-center" scope="col">Complete</th>
              <th class="py-3 px-2.5 xl:px-3.5 text-center" scope="col">Incomplete</th>
              <th class="py-3 px-2.5 xl:px-3.5 w-36 xl:w-44" scope="col">Progress</th>
              <th class="py-3 px-2.5 xl:px-3.5 text-center" scope="col">Status</th>
              <th class="py-3 px-2.5 xl:px-3.5 text-center" scope="col">Aksi</th>
            </tr>
          </thead>
          <tbody id="provincesTableBody" class="divide-y divide-slate-100 font-medium">
            <!-- Rendered dynamically -->
          </tbody>
        </table>
      </div>

      <!-- Mobile Touch Cards (< md) -->
      <div id="provincesMobileCards" class="md:hidden divide-y divide-slate-100 p-2 sm:p-3 space-y-3">
        <!-- Rendered dynamically for mobile -->
      </div>

      <!-- Interactive MedCred Pagination Footer -->
      <div id="provincesTablePagination" class="px-4 py-3.5 bg-slate-50/80 border-t border-slate-200/80 flex flex-col sm:flex-row items-center justify-between gap-3 text-xs"></div>
    </div>
@endsection

@section('scripts')
  <script src="{{ \App\Support\AssetUrl::versioned('js/pdf_exporter.js') }}"></script>
  <script>
    
    // Delegated Shared Pagination Component
    function renderMedCredPaginationControls(opts) {
      return window.pogiRenderPagination(opts);
    }


    const LIVE_SERVER_BRANCHES = @json($branches ?? []);
    const LIVE_SERVER_PROVINCES = LIVE_SERVER_BRANCHES.length > 0 ? LIVE_SERVER_BRANCHES : @json($provinces ?? []);
    let provincePagination = { page: 1, limit: 10, total: LIVE_SERVER_PROVINCES.length || 0 };
    let currentFilteredProvinces = null;

    document.addEventListener('DOMContentLoaded', () => {
      renderProvincesTable();
    });

    function changeProvincePage(p) {
      const list = currentFilteredProvinces || (LIVE_SERVER_PROVINCES.length > 0 ? LIVE_SERVER_PROVINCES : []);
      const totalPages = Math.max(1, Math.ceil(list.length / provincePagination.limit));
      if (p < 1) p = 1;
      if (p > totalPages) p = totalPages;
      provincePagination.page = p;
      const q = (document.getElementById('searchProvinceInput')?.value || '');
      const hideZero = document.getElementById('hideZeroDoctors')?.checked || false;
      renderProvincesTable(q, hideZero, false);
    }

    function setProvincePageLimit(limit) {
      provincePagination.limit = parseInt(limit, 10) || 10;
      provincePagination.page = 1;
      const q = (document.getElementById('searchProvinceInput')?.value || '');
      const hideZero = document.getElementById('hideZeroDoctors')?.checked || false;
      renderProvincesTable(q, hideZero, false);
    }

    function renderProvincesTable(filterText = '', hideZero = false, resetPage = true) {
      if (resetPage) provincePagination.page = 1;
      const provinces = (LIVE_SERVER_PROVINCES && LIVE_SERVER_PROVINCES.length > 0)
        ? LIVE_SERVER_PROVINCES
        : [];
      const tbody = document.getElementById('provincesTableBody');
      const mobileContainer = document.getElementById('provincesMobileCards');
      if (!tbody && !mobileContainer) return;

      const filtered = provinces.filter(p => {
        const q = filterText.toLowerCase();
        const matchText = (p.name || '').toLowerCase().includes(q)
          || (p.chairName || '').toLowerCase().includes(q)
          || (p.email || '').toLowerCase().includes(q)
          || (p.phone || '').toLowerCase().includes(q);
        const matchZero = hideZero ? p.doctors > 0 : true;
        return matchText && matchZero;
      });

      currentFilteredProvinces = filtered;
      provincePagination.total = filtered.length;

      const totalPages = Math.max(1, Math.ceil(provincePagination.total / provincePagination.limit));
      if (provincePagination.page > totalPages) provincePagination.page = totalPages;
      if (provincePagination.page < 1) provincePagination.page = 1;

      const start = (provincePagination.page - 1) * provincePagination.limit;
      const end = Math.min(start + provincePagination.limit, provincePagination.total);
      const pageProvinces = filtered.slice(start, end);

      if (pageProvinces.length === 0) {
        if (tbody) {
          tbody.innerHTML = `
            <tr>
              <td colspan="9" class="py-14 px-4 text-center">
                <div class="flex flex-col items-center justify-center gap-2.5 max-w-sm mx-auto">
                  <div class="w-12 h-12 rounded-2xl bg-slate-50 border border-slate-200/80 text-slate-400 flex items-center justify-center shadow-2xs">
                    <span class="material-symbols-outlined text-2xl">location_off</span>
                  </div>
                  <div class="font-bold text-sm text-slate-800">Tidak Ada Cabang POGI</div>
                  <p class="text-xs text-slate-500 leading-relaxed">
                    Tidak ditemukan cabang POGI yang cocok dengan kriteria pencarian dan filter saat ini.
                  </p>
                  <button type="button" onclick="const s = document.getElementById('searchProvinceInput'); if (s) { s.value = ''; filterProvinces(); }" class="mt-1 px-3.5 py-1.5 rounded-xl bg-emerald-50 hover:bg-emerald-100 text-[#16b3ac] border border-emerald-200 font-bold text-xs transition inline-flex items-center gap-1.5 shadow-2xs cursor-pointer">
                    <span class="material-symbols-outlined text-sm">filter_alt_off</span>
                    <span>Reset Filter Wilayah</span>
                  </button>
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
                  <span class="material-symbols-outlined text-xl">location_off</span>
                </div>
                <div class="font-bold text-xs text-slate-800">Tidak Ada Wilayah Cabang</div>
                <p class="text-[11px] text-slate-500">Tidak ditemukan cabang POGI yang cocok dengan filter saat ini.</p>
                <button type="button" onclick="const s = document.getElementById('searchProvinceInput'); if (s) { s.value = ''; filterProvinces(); }" class="mt-1 px-3 py-1.5 rounded-xl bg-emerald-50 hover:bg-emerald-100 text-[#16b3ac] border border-emerald-200 font-bold text-xs transition inline-flex items-center gap-1 shadow-2xs cursor-pointer">
                  <span class="material-symbols-outlined text-xs">filter_alt_off</span>
                  <span>Reset Filter</span>
                </button>
              </div>
            </div>
          `;
        }
      } else {
        if (tbody) {
          tbody.innerHTML = pageProvinces.map((p, idx) => {
            let statusBadge = '';
            let barColor = 'bg-[#16b3ac]';

            if (p.completionRate >= 85) {
              statusBadge = '<span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-700 border border-emerald-200">Terpenuhi (Aman)</span>';
              barColor = 'bg-[#16a34a]';
            } else if (p.completionRate >= 50) {
              statusBadge = '<span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-100 text-amber-800 border border-amber-200">Hampir Memenuhi</span>';
              barColor = 'bg-[#eab308]';
            } else {
              statusBadge = '<span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-red-100 text-red-800 border border-red-200">Sangat Kurang (&lt;50%)</span>';
              barColor = 'bg-[#dc2626]';
            }

            return `
              <tr class="hover:bg-slate-50 transition border-b border-slate-100">
                <td class="py-3 px-2.5 xl:px-3.5 text-center text-slate-400 font-mono text-[11px]">${start + idx + 1}</td>
                <td class="py-3 px-2.5 xl:px-3.5 min-w-[220px]">
                  <div class="font-extrabold text-slate-900">${window.pogiEscapeHtml(p.name)}</div>
                  <div class="text-[11px] font-semibold text-emerald-700 mt-0.5">${window.pogiEscapeHtml(p.chairName || '-')}</div>
                  <div class="text-[10px] text-slate-400">${window.pogiEscapeHtml(p.chairTitle || 'Ketua Cabang')}</div>
                </td>
                <td class="py-3 px-2.5 xl:px-3.5 min-w-[230px] max-w-[300px]">
                  <div class="text-[11px] font-semibold text-slate-700">${window.pogiEscapeHtml(p.phone || '-')}</div>
                  <div class="text-[10px] text-[#16b3ac] truncate">${window.pogiEscapeHtml(p.email || '-')}</div>
                  <div class="text-[10px] text-slate-400 line-clamp-2 mt-0.5">${window.pogiEscapeHtml(p.address || '-')}</div>
                </td>
                <td class="py-3 px-2.5 xl:px-3.5 text-center font-bold text-slate-800">${p.doctors}</td>
                <td class="py-3 px-2.5 xl:px-3.5 text-center font-black text-emerald-700">${p.complete}</td>
                <td class="py-3 px-2.5 xl:px-3.5 text-center font-black ${p.incomplete > 0 ? 'text-amber-600' : 'text-slate-400'}">${p.incomplete}</td>
                <td class="py-3 px-2.5 xl:px-3.5">
                  <div class="flex items-center justify-between text-[11px] font-bold mb-1">
                    <span class="text-slate-700">${p.completionRate.toFixed(1)}%</span>
                    <span class="text-slate-400 font-normal">${p.complete}/${p.doctors} Dr</span>
                  </div>
                  <div class="w-full bg-slate-100 rounded-full h-2 overflow-hidden">
                    <div class="${barColor} h-2 rounded-full" style="width: ${p.completionRate}%"></div>
                  </div>
                </td>
                <td class="py-3 px-2.5 xl:px-3.5 text-center">${statusBadge}</td>
                <td class="py-3 px-2.5 xl:px-3.5 text-center">
                  <a href="/doctors?province=${encodeURIComponent(p.provinceName || p.name)}" class="px-2.5 py-1.5 rounded-lg bg-emerald-50 hover:bg-emerald-100 text-[#16b3ac] font-bold text-xs transition inline-flex items-center gap-1 whitespace-nowrap">
                    <span class="material-symbols-outlined text-xs">group</span>
                    <span>Lihat Dokter (${p.doctors})</span>
                  </a>
                </td>
              </tr>
            `;
          }).join('');
        }

        if (mobileContainer) {
          mobileContainer.innerHTML = pageProvinces.map((p, idx) => {
            let statusBadge = '';
            let barColor = 'bg-[#16b3ac]';

            if (p.completionRate >= 85) {
              statusBadge = '<span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-700 border border-emerald-200 shrink-0 whitespace-nowrap self-start">Terpenuhi (Aman)</span>';
              barColor = 'bg-[#16a34a]';
            } else if (p.completionRate >= 50) {
              statusBadge = '<span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-100 text-amber-800 border border-amber-200 shrink-0 whitespace-nowrap self-start">Hampir Memenuhi</span>';
              barColor = 'bg-[#eab308]';
            } else {
              statusBadge = '<span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-red-100 text-red-800 border border-red-200 shrink-0 whitespace-nowrap self-start">Sangat Kurang (&lt;50%)</span>';
              barColor = 'bg-[#dc2626]';
            }

            return `
              <div class="p-3.5 sm:p-4 rounded-2xl bg-white border border-slate-200/90 shadow-2xs space-y-3 transition hover:border-[#16b3ac]">
                <div class="flex items-start justify-between gap-2">
                  <div class="flex items-center gap-2 min-w-0">
                    <span class="w-6 h-6 rounded-lg bg-slate-100 text-slate-500 font-mono text-[10px] font-bold flex items-center justify-center shrink-0">
                      ${start + idx + 1}
                    </span>
                    <div class="min-w-0">
                      <div class="font-extrabold text-slate-900 text-xs sm:text-sm leading-snug">${window.pogiEscapeHtml(p.name)}</div>
                      <div class="text-[11px] font-semibold text-emerald-700">${window.pogiEscapeHtml(p.chairName || '-')}</div>
                      <div class="text-[10px] text-slate-400">${window.pogiEscapeHtml(p.phone || '-')} • ${window.pogiEscapeHtml(p.email || '-')}</div>
                    </div>
                  </div>
                  ${statusBadge}
                </div>

                <!-- Stats Grid -->
                <div class="grid grid-cols-3 gap-2 text-center text-xs">
                  <div class="p-2 rounded-xl bg-slate-50 border border-slate-100/80">
                    <div class="text-[11px] text-slate-400 font-bold uppercase tracking-tight truncate">Total Dokter</div>
                    <div class="font-black text-slate-900 text-sm mt-0.5">${p.doctors}</div>
                  </div>
                  <div class="p-2 rounded-xl bg-emerald-50/70 border border-emerald-100/90">
                    <div class="text-[11px] text-emerald-800 font-bold uppercase tracking-tight truncate">Complete</div>
                    <div class="font-black text-emerald-700 text-sm mt-0.5">${p.complete}</div>
                  </div>
                  <div class="p-2 rounded-xl bg-slate-50 border border-slate-100/80">
                    <div class="text-[11px] text-slate-400 font-bold uppercase tracking-tight truncate">Incomplete</div>
                    <div class="font-black ${p.incomplete > 0 ? 'text-amber-600' : 'text-slate-400'} text-sm mt-0.5">${p.incomplete}</div>
                  </div>
                </div>

                <!-- Progress Bar -->
                <div class="space-y-1">
                  <div class="flex items-center justify-between text-[11px] font-bold">
                    <span class="text-slate-500 text-[10px]">Progress Kepatuhan</span>
                    <span class="text-slate-800 text-[11px] font-mono">${p.completionRate.toFixed(1)}% (${p.complete}/${p.doctors})</span>
                  </div>
                  <div class="w-full bg-slate-100 rounded-full h-2 overflow-hidden">
                    <div class="${barColor} h-2 rounded-full" style="width: ${p.completionRate}%"></div>
                  </div>
                </div>

                <!-- Action Link -->
                <a href="/doctors?province=${encodeURIComponent(p.provinceName || p.name)}" class="w-full py-2.5 px-3 rounded-xl bg-emerald-50 hover:bg-emerald-100 text-[#16b3ac] font-bold text-xs transition inline-flex items-center justify-center gap-1.5 shadow-2xs border border-emerald-200/80 cursor-pointer">
                  <span class="material-symbols-outlined text-sm">group</span>
                  <span>Lihat Dokter (${p.doctors})</span>
                </a>
              </div>
            `;
          }).join('');
        }
      }

      renderMedCredPaginationControls({
        containerId: 'provincesTablePagination',
        currentPage: provincePagination.page,
        totalPages,
        totalItems: provincePagination.total,
        startIdx: provincePagination.total === 0 ? 0 : start + 1,
        endIdx: end,
        itemLabel: 'cabang POGI daerah di seluruh Indonesia',
        onPageChangeFn: 'changeProvincePage',
        onLimitChangeFn: 'setProvincePageLimit',
        currentLimit: provincePagination.limit,
        limits: [10, 20, 38]
      });
    }

    function filterProvinces() {
      const q = document.getElementById('searchProvinceInput').value;
      const hideZero = document.getElementById('hideZeroDoctors').checked;
      renderProvincesTable(q, hideZero, true);
    }

    function toggleZeroDoctors() {
      filterProvinces();
    }

    const exportProvincesCSV = () => window.exportProvincesPdf && window.exportProvincesPdf();
</script>
@endsection