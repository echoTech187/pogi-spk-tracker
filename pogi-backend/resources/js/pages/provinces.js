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
              </div>
            </div>
          `;
        }
      } else {
        if (tbody) {
          tbody.innerHTML = pageProvinces.map((p, idx) => {
            let statusBadge = '';
            let barColor = 'bg-[#16b3ac]';

            if (!p.doctors || p.doctors <= 0) {
              statusBadge = '<span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-slate-100 text-slate-600 border border-slate-200 whitespace-nowrap">Belum Ada Data</span>';
              barColor = 'bg-slate-300';
            } else if (p.completionRate >= 85) {
              statusBadge = '<span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-700 border border-emerald-200 whitespace-nowrap">Terpenuhi (Aman)</span>';
              barColor = 'bg-[#16a34a]';
            } else if (p.completionRate >= 50) {
              statusBadge = '<span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-100 text-amber-800 border border-amber-200 whitespace-nowrap">Hampir Memenuhi</span>';
              barColor = 'bg-[#eab308]';
            } else {
              statusBadge = '<span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-red-100 text-red-800 border border-red-200 whitespace-nowrap">Sangat Kurang (&lt;50%)</span>';
              barColor = 'bg-[#dc2626]';
            }

            const doctorFilterHref = p.id
              ? `/doctors?branch_id=${encodeURIComponent(p.id)}`
              : (p.provinceId ? `/doctors?province_id=${encodeURIComponent(p.provinceId)}` : '/doctors');
            const branchDetailHref = p.id ? `/branches/${encodeURIComponent(p.id)}` : doctorFilterHref;

            return `
              <tr class="hover:bg-slate-50 transition border-b border-slate-100">
                <td class="py-3 px-2 text-center text-slate-400 font-mono text-[11px]">${start + idx + 1}</td>
                <td class="py-3 px-2.5 min-w-[155px]">
                  <a href="${branchDetailHref}" class="font-extrabold text-slate-900 hover:text-[#0f766e] hover:underline leading-snug inline-block transition">${window.pogiEscapeHtml(p.name)}</a>
                  <div class="text-[11px] font-semibold text-emerald-700 mt-0.5 leading-snug">${window.pogiEscapeHtml(p.chairName || '-')}</div>
                  <div class="text-[10px] text-slate-400">${window.pogiEscapeHtml(p.chairTitle || 'Ketua Cabang')}</div>
                </td>
                <td class="py-3 px-2.5 min-w-[165px] max-w-[215px]">
                  <div class="text-[11px] font-semibold text-slate-700">${window.pogiEscapeHtml(p.phone || '-')}</div>
                  <div class="text-[10px] text-[#16b3ac] truncate">${window.pogiEscapeHtml(p.email || '-')}</div>
                  <div class="text-[10px] text-slate-400 line-clamp-2 mt-0.5">${window.pogiEscapeHtml(p.address || '-')}</div>
                </td>
                <td class="py-3 px-2 text-center font-bold text-slate-800">${p.doctors}</td>
                <td class="py-3 px-2 text-center font-black text-emerald-700">${p.complete}</td>
                <td class="py-3 px-2 text-center font-black ${p.incomplete > 0 ? 'text-amber-600' : 'text-slate-400'}">${p.incomplete}</td>
                <td class="py-3 px-2.5 min-w-[115px]">
                  <div class="flex items-center justify-between gap-2 text-[11px] font-bold mb-1 whitespace-nowrap">
                    <span class="text-slate-700">${p.completionRate.toFixed(1)}%</span>
                    <span class="text-slate-400 font-normal">${p.complete}/${p.doctors} Dr</span>
                  </div>
                  <div class="w-full bg-slate-100 rounded-full h-2 overflow-hidden">
                    <div class="${barColor} h-2 rounded-full" style="width: ${p.completionRate}%"></div>
                  </div>
                </td>
                <td class="py-3 px-2 text-center">${statusBadge}</td>
                <td class="py-3 px-2.5 text-center">
                  ${Number(p.doctors || 0) > 0 ? `
                    <a href="${doctorFilterHref}" class="h-[34px] px-3.5 rounded-xl bg-white hover:bg-[#16b3ac] text-slate-700 hover:text-white border border-slate-200/90 hover:border-[#16b3ac] font-bold text-[11px] transition-colors shadow-2xs inline-flex items-center justify-center gap-1.5 whitespace-nowrap group" title="Lihat daftar anggota di ${window.pogiEscapeHtml(p.name)}">
                      <span>Lihat Anggota</span>
                      <span class="material-symbols-outlined text-[15px] leading-none text-[#16b3ac] group-hover:text-white transition-transform group-hover:translate-x-0.5" aria-hidden="true">arrow_forward</span>
                    </a>
                  ` : `
                    <span class="h-[34px] px-3 rounded-xl bg-slate-50 text-slate-400 border border-slate-200/70 font-semibold text-[11px] inline-flex items-center justify-center whitespace-nowrap">Kosong</span>
                  `}
                </td>
              </tr>
            `;
          }).join('');
        }

        if (mobileContainer) {
          mobileContainer.innerHTML = pageProvinces.map((p, idx) => {
            let statusBadge = '';
            let barColor = 'bg-[#16b3ac]';

            if (!p.doctors || p.doctors <= 0) {
              statusBadge = '<span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-slate-100 text-slate-600 border border-slate-200 shrink-0 whitespace-nowrap self-start">Belum Ada Data</span>';
              barColor = 'bg-slate-300';
            } else if (p.completionRate >= 85) {
              statusBadge = '<span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-700 border border-emerald-200 shrink-0 whitespace-nowrap self-start">Terpenuhi (Aman)</span>';
              barColor = 'bg-[#16a34a]';
            } else if (p.completionRate >= 50) {
              statusBadge = '<span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-100 text-amber-800 border border-amber-200 shrink-0 whitespace-nowrap self-start">Hampir Memenuhi</span>';
              barColor = 'bg-[#eab308]';
            } else {
              statusBadge = '<span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-red-100 text-red-800 border border-red-200 shrink-0 whitespace-nowrap self-start">Sangat Kurang (&lt;50%)</span>';
              barColor = 'bg-[#dc2626]';
            }

            const mobileDoctorFilterHref = p.id
              ? `/doctors?branch_id=${encodeURIComponent(p.id)}`
              : (p.provinceId ? `/doctors?province_id=${encodeURIComponent(p.provinceId)}` : '/doctors');
            const mobileBranchDetailHref = p.id ? `/branches/${encodeURIComponent(p.id)}` : mobileDoctorFilterHref;

            return `
              <div class="p-4 rounded-2xl bg-white border border-slate-200/90 shadow-2xs space-y-3 transition hover:border-[#16b3ac]">
                <div class="space-y-1.5">
                  <div class="flex items-center justify-between gap-2">
                    <span class="px-2 py-0.5 rounded-lg bg-slate-100 border border-slate-200/70 text-slate-600 font-mono text-[10px] font-bold inline-flex items-center justify-center shrink-0">
                      #${start + idx + 1}
                    </span>
                    ${statusBadge}
                  </div>
                  <a href="${mobileBranchDetailHref}" class="font-extrabold text-slate-900 hover:text-[#0f766e] hover:underline text-sm leading-snug block transition">${window.pogiEscapeHtml(p.name)}</a>
                  <div class="space-y-1 pt-0.5">
                    <div class="text-xs font-semibold text-emerald-700 leading-snug">${window.pogiEscapeHtml(p.chairName || '-')}</div>
                    <div class="flex flex-wrap items-center gap-x-3 gap-y-1 text-[11px] text-slate-500">
                      <span class="inline-flex items-center gap-1 whitespace-nowrap">
                        <span class="material-symbols-outlined text-[14px] text-slate-400">call</span>
                        <span>${window.pogiEscapeHtml(p.phone || '-')}</span>
                      </span>
                      <span class="inline-flex items-center gap-1 min-w-0">
                        <span class="material-symbols-outlined text-[14px] text-slate-400 shrink-0">mail</span>
                        <span class="truncate">${window.pogiEscapeHtml(p.email || '-')}</span>
                      </span>
                    </div>
                  </div>
                </div>

                <!-- Stats Grid -->
                <div class="grid grid-cols-3 gap-2 text-center text-xs">
                  <div class="p-2 rounded-xl bg-slate-50/90 border border-slate-200/70">
                    <div class="text-[10px] text-slate-500 font-bold uppercase tracking-wide">Total</div>
                    <div class="font-black text-slate-900 text-sm mt-0.5">${p.doctors}</div>
                  </div>
                  <div class="p-2 rounded-xl bg-emerald-50/60 border border-emerald-200/60">
                    <div class="text-[10px] text-emerald-800 font-bold uppercase tracking-wide">Tuntas</div>
                    <div class="font-black text-emerald-700 text-sm mt-0.5">${p.complete}</div>
                  </div>
                  <div class="p-2 rounded-xl ${p.incomplete > 0 ? 'bg-amber-50/60 border border-amber-200/60' : 'bg-slate-50/90 border border-slate-200/70'}">
                    <div class="text-[10px] ${p.incomplete > 0 ? 'text-amber-800' : 'text-slate-500'} font-bold uppercase tracking-wide">Belum</div>
                    <div class="font-black ${p.incomplete > 0 ? 'text-amber-600' : 'text-slate-400'} text-sm mt-0.5">${p.incomplete}</div>
                  </div>
                </div>

                <!-- Progress Bar -->
                <div class="space-y-1">
                  <div class="flex items-center justify-between text-[11px] font-bold">
                    <span class="text-slate-500 text-[10px]">Progress Kepatuhan</span>
                    <span class="text-slate-800 text-[11px] font-mono">${p.completionRate.toFixed(1)}% (${p.complete}/${p.doctors})</span>
                  </div>
                  <div class="w-full bg-slate-200/75 rounded-full h-2 overflow-hidden">
                    <div class="${barColor} h-2 rounded-full" style="width: ${p.completionRate}%"></div>
                  </div>
                </div>

                <!-- Action Link -->
                ${Number(p.doctors || 0) > 0 ? `
                  <a href="${mobileDoctorFilterHref}" class="w-full min-h-[38px] py-2 px-3 rounded-xl bg-white hover:bg-[#16b3ac] text-slate-700 hover:text-white font-bold text-xs transition-colors inline-flex items-center justify-center gap-1.5 shadow-2xs border border-slate-200/90 hover:border-[#16b3ac] cursor-pointer group">
                    <span>Lihat Anggota (${p.doctors})</span>
                    <span class="material-symbols-outlined text-[16px] leading-none text-[#16b3ac] group-hover:text-white" aria-hidden="true">arrow_forward</span>
                  </a>
                ` : `
                  <span class="w-full min-h-[38px] py-2 px-3 rounded-xl bg-slate-50 text-slate-400 font-semibold text-xs inline-flex items-center justify-center border border-slate-200/70">Belum Ada Anggota</span>
                `}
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
