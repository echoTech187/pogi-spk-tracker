    window.LIVE_SERVER_DOCTORS = LIVE_SERVER_DOCTORS;
    window.LIVE_SERVER_ACTIVITIES = LIVE_SERVER_ACTIVITIES;
    let performanceData = null;

    document.addEventListener('DOMContentLoaded', () => {
      loadPerformanceData();
      if (typeof window.pogiInitAllSelect2 === 'function') {
        window.pogiInitAllSelect2(document);
      }
    });

    function loadPerformanceData() {
      performanceData = {
        summary: LIVE_SERVER_SUMMARY || { avgTeamSla: 0, avgTeamApproval: 0, totalProcessedDocs: 0, totalCompleteDocs: 0, totalAssignedDocs: 0, teamComplianceRate: 0 },
        admins: Array.isArray(LIVE_SERVER_ADMINS) ? LIVE_SERVER_ADMINS : []
      };
      renderExecutiveCards(performanceData.summary);
      renderSlaBars(performanceData.admins);
      renderWorkloadMiniList(performanceData.admins);
      renderLeaderboardTable(performanceData.admins);
      populateRebalanceDropdowns();
    }

    function renderExecutiveCards(summary) {
      document.getElementById('kpiTeamSla').innerText = `${summary.avgTeamSla} Jam`;
      document.getElementById('kpiTeamApproval').innerText = `${summary.avgTeamApproval}%`;
      document.getElementById('kpiTeamProcessed').innerText = summary.totalProcessedDocs.toLocaleString('id-ID');
      document.getElementById('kpiTeamComplete').innerText = `${summary.totalCompleteDocs} / ${summary.totalAssignedDocs}`;
      document.getElementById('kpiTeamRate').innerText = `(${summary.teamComplianceRate}%)`;
    }

    function renderSlaBars(admins) {
      const container = document.getElementById('slaBarContainer');
      const footer = document.getElementById('slaSummaryFooter');
      if (!container) return;

      if (!admins || admins.length === 0) {
        container.innerHTML = `
          <div class="py-10 text-center flex flex-col items-center justify-center gap-2">
            <span class="material-symbols-outlined text-3xl text-slate-300">speed</span>
            <span class="text-xs font-semibold text-slate-400">Belum ada data perbandingan SLA admin.</span>
          </div>
        `;
        if (footer) footer.innerHTML = '';
        return;
      }

      const esc = (v) => typeof window.pogiEscapeHtml === 'function' ? window.pogiEscapeHtml(v) : String(v ?? '').replace(/[&<>"']/g, m => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[m]));
      container.innerHTML = admins.map(a => {
        const avgSla = Number(a.avgSla || 0);
        // Percentage of 24 hours SLA limit
        const pct = Math.min(100, Math.round((avgSla / 24) * 100));
        const barWidthPct = avgSla > 0 ? Math.max(3, pct) : 0;
        let barColor = 'bg-emerald-500';
        let badgeColor = 'bg-emerald-50 text-emerald-800 border-emerald-200';
        if (avgSla > 20) {
          barColor = 'bg-amber-500';
          badgeColor = 'bg-amber-50 text-amber-800 border-amber-200';
        } else if (avgSla > 15) {
          barColor = 'bg-sky-500';
          badgeColor = 'bg-sky-50 text-sky-800 border-sky-200';
        }

        return `
          <div class="p-3 rounded-2xl bg-slate-50/70 hover:bg-slate-50 border border-slate-200/80 transition space-y-2">
            <div class="flex items-center justify-between text-xs gap-2">
              <div class="flex items-center gap-2 min-w-0">
                <span class="w-7 h-7 rounded-xl ${esc(a.avatarBg)} flex items-center justify-center font-black text-[11px] shrink-0 shadow-2xs">${esc(a.avatar)}</span>
                <span class="font-bold text-slate-800 truncate text-xs">${esc(a.displayName)}</span>
                <span class="text-[11px] text-slate-400 font-medium whitespace-nowrap shrink-0">(${Number(a.doctorCount || 0)} dok)</span>
              </div>
              <div class="flex items-center gap-2 shrink-0">
                <span class="font-mono font-black text-slate-900 text-xs whitespace-nowrap">${avgSla} Jam</span>
                <span class="px-2 py-0.5 rounded-full border text-[10px] font-extrabold whitespace-nowrap ${badgeColor}">SLA ${pct}%</span>
              </div>
            </div>
            <div class="w-full bg-slate-200/75 rounded-full h-2 overflow-hidden">
              <div class="${barColor} h-2 rounded-full transition-[width,background-color] duration-500" style="width: ${barWidthPct}%"></div>
            </div>
          </div>
        `;
      }).join('');

      if (footer) {
        const activeSla = admins.filter(a => Number(a.avgSla || 0) > 0);
        const fastest = activeSla.length > 0
          ? activeSla.reduce((best, cur) => (Number(cur.avgSla) < Number(best.avgSla) ? cur : best), activeSla[0])
          : null;
        const teamAvg = Number(performanceData?.summary?.avgTeamSla || 0);
        const overLimitCount = admins.filter(a => Number(a.avgSla || 0) > 24).length;

        footer.innerHTML = `
          <div class="p-3 rounded-xl bg-slate-50 border border-slate-200/80">
            <div class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Respon Tercepat</div>
            <div class="font-mono font-black text-sm text-emerald-600 mt-0.5">${fastest ? `${Number(fastest.avgSla)} Jam` : '—'}</div>
            <div class="text-[11px] text-slate-500 truncate mt-0.5">${fastest ? esc(fastest.displayName) : 'Belum ada aktivitas'}</div>
          </div>
          <div class="p-3 rounded-xl bg-slate-50 border border-slate-200/80">
            <div class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Rata-rata SLA Tim</div>
            <div class="font-mono font-black text-sm text-slate-900 mt-0.5">${teamAvg} Jam</div>
            <div class="text-[11px] text-slate-500 mt-0.5">Batas maksimal 24 jam</div>
          </div>
          <div class="p-3 rounded-xl bg-slate-50 border border-slate-200/80">
            <div class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Melebihi Batas (&gt;24j)</div>
            <div class="font-mono font-black text-sm ${overLimitCount > 0 ? 'text-amber-600' : 'text-emerald-600'} mt-0.5">${overLimitCount} Admin</div>
            <div class="text-[11px] text-slate-500 mt-0.5">${overLimitCount > 0 ? 'Perlu evaluasi antrean' : 'Semua dalam batas SLA'}</div>
          </div>
        `;
      }
    }

    function renderWorkloadMiniList(admins) {
      const container = document.getElementById('workloadMiniList');
      if (!container) return;

      if (!admins || admins.length === 0) {
        container.innerHTML = `
          <div class="py-10 text-center flex flex-col items-center justify-center gap-2">
            <span class="material-symbols-outlined text-3xl text-slate-300">group_off</span>
            <span class="text-xs font-semibold text-slate-400">Belum ada data kapasitas admin.</span>
          </div>
        `;
        return;
      }

      container.innerHTML = admins.map(a => {
        const count = Number(a.doctorCount || 0);
        const pct = Math.min(100, Math.max(4, Math.round((count / 40) * 100)));
        const barCls = count > 40 ? 'bg-rose-500' : (count < 35 ? 'bg-sky-500' : 'bg-emerald-500');
        const safeName = window.pogiEscapeHtml ? window.pogiEscapeHtml(a.name) : a.name;
        const safeAvatar = window.pogiEscapeHtml ? window.pogiEscapeHtml(a.avatar) : a.avatar;
        return `
          <div class="p-3 rounded-2xl bg-slate-50/70 hover:bg-slate-50 border border-slate-200/80 transition text-xs space-y-2">
            <div class="flex items-center justify-between gap-2">
              <div class="flex items-center gap-2 min-w-0 flex-1">
                <span class="w-7 h-7 rounded-xl ${a.avatarBg} flex items-center justify-center text-[11px] font-black shrink-0">${safeAvatar}</span>
                <span class="font-bold text-slate-800 truncate text-xs">${safeName}</span>
              </div>
              <span class="font-mono font-black text-slate-900 whitespace-nowrap text-xs shrink-0">${count} <span class="text-[10px] font-semibold text-slate-400">/ 40</span></span>
            </div>
            <div class="w-full h-1.5 rounded-full bg-slate-200/75 overflow-hidden">
              <div class="h-full rounded-full ${barCls} transition-[width] duration-300" style="width: ${pct}%"></div>
            </div>
            <div class="flex items-center justify-between gap-2">
              <span class="text-[10px] font-semibold text-slate-500">Kapasitas ${Math.round((count / 40) * 100)}%</span>
              <span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold border whitespace-nowrap ${a.workloadClass}">
                ${a.workloadStatus}
              </span>
            </div>
          </div>
        `;
      }).join('');
    }

    function renderLeaderboardTable(admins) {
      const tbody = document.getElementById('adminLeaderboardBody');
      const mList = document.getElementById('adminLeaderboardMobileList');
      if (!tbody && !mList) return;

      if (!admins || admins.length === 0) {
        const emptyHtml = `
          <div class="py-12 px-4 text-center">
            <div class="flex flex-col items-center justify-center gap-2.5 max-w-sm mx-auto">
              <div class="w-12 h-12 rounded-2xl bg-slate-50 border border-slate-200/80 text-slate-400 flex items-center justify-center shadow-2xs">
                <span class="material-symbols-outlined text-2xl">person_off</span>
              </div>
              <div class="font-bold text-sm text-slate-800">Belum Ada Data Personil Admin</div>
              <p class="text-xs text-slate-500 leading-relaxed">
                Tidak ditemukan personil admin yang sesuai dengan kriteria pencarian atau filter tier kinerja yang dipilih.
              </p>
            </div>
          </div>
        `;
        if (mList) mList.innerHTML = emptyHtml;
        if (tbody) {
          tbody.innerHTML = `
            <tr>
              <td colspan="9" class="py-14 px-4 text-center">
                <div class="flex flex-col items-center justify-center gap-2.5 max-w-sm mx-auto">
                  <div class="w-12 h-12 rounded-2xl bg-slate-50 border border-slate-200/80 text-slate-400 flex items-center justify-center shadow-2xs">
                    <span class="material-symbols-outlined text-2xl">person_off</span>
                  </div>
                  <div class="font-bold text-sm text-slate-800">Belum Ada Data Personil Admin</div>
                  <p class="text-xs text-slate-500 leading-relaxed">
                    Tidak ditemukan personil admin yang sesuai dengan kriteria pencarian atau filter tier kinerja yang dipilih.
                  </p>
                </div>
              </td>
            </tr>
          `;
        }
        return;
      }

      // Render Mobile Card List View
      if (mList) {
        mList.innerHTML = admins.map((a, idx) => {
          const rank = idx + 1;
          let rankBadge = `<span class="w-6 h-6 rounded-full bg-slate-100 text-slate-600 font-black text-xs inline-flex items-center justify-center">${rank}</span>`;
          if (rank === 1) rankBadge = `<span class="w-6 h-6 rounded-full bg-amber-400 text-amber-950 font-black text-xs inline-flex items-center justify-center shadow-xs">#1</span>`;
          else if (rank === 2) rankBadge = `<span class="w-6 h-6 rounded-full bg-slate-300 text-slate-900 font-black text-xs inline-flex items-center justify-center shadow-xs">#2</span>`;
          else if (rank === 3) rankBadge = `<span class="w-6 h-6 rounded-full bg-amber-700 text-white font-black text-xs inline-flex items-center justify-center shadow-xs">#3</span>`;

          return `
            <div class="p-4 rounded-2xl bg-white border border-slate-200/90 shadow-2xs space-y-3">
              <!-- Top Row: Rank, Admin Info, Score -->
              <div class="flex items-start justify-between gap-2.5">
                <div class="flex items-center gap-2.5 min-w-0">
                  <div class="shrink-0">
                    ${rankBadge}
                  </div>
                  <div class="w-9 h-9 rounded-xl ${a.avatarBg} flex items-center justify-center font-black text-xs shrink-0 shadow-2xs">
                    ${window.pogiEscapeHtml ? window.pogiEscapeHtml(a.avatar) : a.avatar}
                  </div>
                  <div class="min-w-0">
                    <div class="font-extrabold text-slate-900 text-sm break-words leading-snug">${window.pogiEscapeHtml ? window.pogiEscapeHtml(a.name) : a.name}</div>
                    <div class="text-[11px] text-slate-400 font-medium">${window.pogiEscapeHtml ? window.pogiEscapeHtml(a.role) : a.role}</div>
                  </div>
                </div>
                <div class="shrink-0 text-right">
                  <span class="px-2.5 py-1 rounded-full text-xs font-black border font-mono ${a.tierBadgeClass}">${a.overallScore} / 100</span>
                  <span class="text-[11px] text-slate-500 font-bold block mt-0.5">${a.tier}</span>
                </div>
              </div>

              <!-- 4 Key Metrics Grid -->
              <div class="grid grid-cols-1 sm:grid-cols-2 gap-2 text-xs pt-1">
                <div class="p-2.5 rounded-xl bg-slate-50 border border-slate-100">
                  <div class="text-[10px] text-slate-400 font-bold uppercase tracking-wider">Dokter Binaan</div>
                  <div class="font-mono font-black text-slate-900 text-xs mt-0.5">${a.doctorCount} Dokter</div>
                  <div class="text-[10px] text-slate-400 font-medium">Beban ${Math.round((a.doctorCount / 200) * 100)}%</div>
                </div>
                <div class="p-2.5 rounded-xl bg-slate-50 border border-slate-100">
                  <div class="text-[10px] text-slate-400 font-bold uppercase tracking-wider">Kecepatan SLA</div>
                  <div class="font-mono font-black text-[#16b3ac] text-xs mt-0.5">${a.avgSla} Jam</div>
                  <div class="text-[10px] text-emerald-600 font-bold">&check; Target &lt; 24 Jam</div>
                </div>
                <div class="p-2.5 rounded-xl bg-slate-50 border border-slate-100">
                  <div class="text-[10px] text-slate-400 font-bold uppercase tracking-wider">Akurasi Kemenkes</div>
                  <div class="font-mono font-black text-slate-900 text-xs mt-0.5">${a.approvalRate}%</div>
                  <div class="text-[10px] text-slate-400">${a.rejections} Reject</div>
                </div>
                <div class="p-2.5 rounded-xl bg-slate-50 border border-slate-100">
                  <div class="text-[10px] text-slate-400 font-bold uppercase tracking-wider">Kepatuhan Q4</div>
                  <div class="font-mono font-black text-slate-900 text-xs mt-0.5">${a.completeCount} / ${a.doctorCount}</div>
                  <div class="text-[10px] text-slate-500 font-bold font-mono">(${a.complianceRate}%)</div>
                </div>
              </div>

              <!-- Actions & Processed Docs Count -->
              <div class="flex items-center justify-between pt-2 border-t border-slate-100 text-xs">
                <div class="text-slate-500 text-[11px]">
                  Diproses: <strong class="text-slate-800 font-mono">${a.processedDocs}</strong> berkas
                </div>
                <div class="flex items-center gap-1.5">
                  <button type="button" onclick="showAdminDetailModal('${a.id}')" class="px-3 py-1.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-xs transition inline-flex items-center gap-1 cursor-pointer">
                    <span class="material-symbols-outlined text-xs">visibility</span>
                    <span>Rincian</span>
                  </button>
                  ${IS_SUPER_ADMIN ? `
                  <button type="button" onclick="openAdminDoctorTransferModal('${a.id}')" title="Pindahkan dokter binaan ke admin lain" class="px-3 py-1.5 rounded-xl bg-emerald-50 hover:bg-emerald-100 text-[#0f766e] font-bold text-xs transition inline-flex items-center gap-1 border border-emerald-200/80 cursor-pointer shadow-2xs">
                    <span class="material-symbols-outlined text-xs">swap_horiz</span>
                    <span>Pindah Dokter</span>
                  </button>
                  ` : ''}
                </div>
              </div>
            </div>
          `;
        }).join('');
      }

      // Render Desktop Table View
      if (tbody) {
        tbody.innerHTML = admins.map((a, idx) => {
          const rank = idx + 1;
          let rankBadge = `<span class="w-6 h-6 rounded-full bg-slate-100 text-slate-600 font-black text-xs inline-flex items-center justify-center">${rank}</span>`;
          if (rank === 1) rankBadge = `<span class="w-6 h-6 rounded-full bg-amber-400 text-amber-950 font-black text-xs inline-flex items-center justify-center shadow-xs">#1</span>`;
          else if (rank === 2) rankBadge = `<span class="w-6 h-6 rounded-full bg-slate-300 text-slate-900 font-black text-xs inline-flex items-center justify-center shadow-xs">#2</span>`;
          else if (rank === 3) rankBadge = `<span class="w-6 h-6 rounded-full bg-amber-700 text-white font-black text-xs inline-flex items-center justify-center shadow-xs">#3</span>`;

          return `
            <tr class="hover:bg-slate-50/80 transition">
              <td class="py-3 px-2 text-center whitespace-nowrap">${rankBadge}</td>
              <td class="py-3 px-2.5 max-w-[180px]">
                <div class="flex items-center gap-2">
                  <div class="w-7 h-7 rounded-xl ${a.avatarBg} flex items-center justify-center font-black text-[11px] shrink-0 shadow-2xs">
                    ${window.pogiEscapeHtml ? window.pogiEscapeHtml(a.avatar) : a.avatar}
                  </div>
                  <div class="min-w-0">
                    <div class="font-bold text-slate-900 truncate">${window.pogiEscapeHtml ? window.pogiEscapeHtml(a.displayName) : a.displayName}</div>
                    <div class="text-[10px] text-slate-400 truncate">${window.pogiEscapeHtml ? window.pogiEscapeHtml(a.role) : a.role}</div>
                  </div>
                </div>
              </td>
              <td class="py-3 px-2 text-center whitespace-nowrap">
                <div class="font-mono font-black text-slate-900 text-xs">${a.doctorCount}</div>
                <div class="text-[10px] text-slate-400 font-medium">${Math.round((a.doctorCount / 200) * 100)}%</div>
              </td>
              <td class="py-3 px-2 text-center font-mono font-bold text-slate-800 whitespace-nowrap">
                ${a.processedDocs}
              </td>
              <td class="py-3 px-2 text-center whitespace-nowrap">
                <span class="font-mono font-black text-[#16b3ac] text-xs">${a.avgSla}j</span>
                <div class="text-[10px] text-emerald-600 font-bold">&lt;24j</div>
              </td>
              <td class="py-3 px-2 text-center whitespace-nowrap">
                <span class="font-mono font-black text-slate-900 text-xs">${a.approvalRate}%</span>
                <div class="text-[10px] text-slate-400">${a.rejections} Rej</div>
              </td>
              <td class="py-3 px-2 text-center whitespace-nowrap">
                <span class="font-mono font-black text-slate-900 text-xs">${a.completeCount}/${a.doctorCount}</span>
                <div class="text-[10px] text-slate-500 font-bold font-mono">${a.complianceRate}%</div>
              </td>
              <td class="py-3 px-2 text-center whitespace-nowrap">
                <div class="inline-flex flex-col items-center">
                  <span class="px-2 py-0.5 rounded-full text-[11px] font-black border font-mono ${a.tierBadgeClass}">${a.overallScore}</span>
                  <span class="text-[10px] text-slate-500 font-bold mt-0.5">${a.tier}</span>
                </div>
              </td>
              <td class="py-3 px-2 text-center whitespace-nowrap">
                <div class="inline-flex items-center gap-1">
                  <button type="button" onclick="showAdminDetailModal('${a.id}')" class="px-2 py-1.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-[11px] transition inline-flex items-center gap-1 cursor-pointer">
                    <span class="material-symbols-outlined text-xs">visibility</span>
                    <span>Rincian</span>
                  </button>
                  ${IS_SUPER_ADMIN ? `
                  <button type="button" onclick="openAdminDoctorTransferModal('${a.id}')" title="Pindahkan dokter binaan ke admin lain" class="px-2.5 py-1.5 rounded-xl bg-emerald-50 hover:bg-emerald-100 text-[#0f766e] font-bold text-[11px] transition inline-flex items-center gap-1 border border-emerald-200/80 cursor-pointer shadow-2xs">
                    <span class="material-symbols-outlined text-xs">swap_horiz</span>
                    <span>Pindah Dokter</span>
                  </button>
                  ` : ''}
                </div>
              </td>
            </tr>
          `;
        }).join('');
      }
    }

    function filterAdminTable() {
      if (!performanceData) return;
      const search = (document.getElementById('adminSearchInput').value || '').toLowerCase();
      const tier = document.getElementById('adminTierFilter').value;

      const filtered = performanceData.admins.filter(a => {
        const matchSearch = a.name.toLowerCase().includes(search) || a.displayName.toLowerCase().includes(search) || a.role.toLowerCase().includes(search);
        const matchTier = tier === 'ALL' || a.tier.includes(tier);
        return matchSearch && matchTier;
      });

      renderLeaderboardTable(filtered);
    }

    function isDoctorAssignedToAdmin(d, admin) {
      if (!d || !admin) return false;
      // 1. Direct ID match
      if (d.assignedPicId && String(d.assignedPicId) === String(admin.id)) return true;
      // 2. Name or DisplayName match
      if (d.assignedTo) {
        const assignedTo = d.assignedTo.toLowerCase();
        if (admin.name && assignedTo.includes(admin.name.toLowerCase())) return true;
        if (admin.displayName && assignedTo.includes(admin.displayName.toLowerCase())) return true;
      }
      return false;
    }

    function showAdminDetailModal(adminId) {
      if (!performanceData) return;
      const admin = performanceData.admins.find(a => a.id === adminId);
      if (!admin) return;

      document.getElementById('modalAdminAvatar').innerText = admin.avatar;
      document.getElementById('modalAdminName').innerText = admin.displayName;
      document.getElementById('modalAdminRole').innerText = admin.role;
      document.getElementById('modalAdminDocCount').innerText = `${admin.doctorCount} Dokter`;
      document.getElementById('modalAdminSla').innerText = `${admin.avgSla} Jam`;
      document.getElementById('modalAdminScore').innerText = `${admin.overallScore} / 100`;
      document.getElementById('modalDoctorBadgeCount').innerText = `${admin.doctorCount} Dokter`;

      // Render assigned doctors with accurate matching
      const doctors = (LIVE_SERVER_DOCTORS || []).filter(d => isDoctorAssignedToAdmin(d, admin));
      const docListCont = document.getElementById('modalDoctorListContainer');
      if (doctors.length === 0) {
        docListCont.innerHTML = `
          <div class="py-8 px-4 text-center">
            <div class="flex flex-col items-center justify-center gap-2 max-w-xs mx-auto">
              <div class="w-10 h-10 rounded-xl bg-slate-50 border border-slate-200 text-slate-400 flex items-center justify-center shadow-2xs">
                <span class="material-symbols-outlined text-xl">person_off</span>
              </div>
              <div class="font-extrabold text-xs text-slate-800">Belum Ada Dokter Binaan</div>
              <p class="text-[11px] text-slate-500">Admin ini belum memiliki dokter binaan yang dialokasikan.</p>
            </div>
          </div>
        `;
      } else {
        const esc = (v) => typeof window.pogiEscapeHtml === 'function' ? window.pogiEscapeHtml(v) : String(v ?? '').replace(/[&<>"']/g, m => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[m]));
        docListCont.innerHTML = doctors.map(d => {
          const statusBadge = (d.status === 'Complete' || d.status === 'COMPLETE')
            ? `<span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-[#16b3ac]">Complete</span>`
            : `<span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-rose-50 text-rose-700">Incomplete</span>`;
          return `
            <div class="flex items-center justify-between p-2.5 rounded-xl hover:bg-slate-50 transition text-xs border border-transparent hover:border-slate-100 gap-2">
              <div class="min-w-0 flex-1">
                <a href="/doctor-detail?id=${encodeURIComponent(d.id || '')}" class="font-bold text-slate-900 hover:text-[#16b3ac] hover:underline truncate block">${esc(d.name)}</a>
                <div class="text-[10px] text-slate-400 font-mono mt-0.5 truncate">STR: ${esc(d.strNumber || '-')} &bull; ${esc(d.hospital || '-')}</div>
              </div>
              <div class="flex items-center gap-1.5 sm:gap-2 shrink-0">
                <span class="font-mono font-bold text-slate-700 text-[11px] whitespace-nowrap">${Number(d.q4Credits || 0)} SKP</span>
                ${statusBadge}
              </div>
            </div>
          `;
        }).join('');
      }

      // Render recent activities strictly for this specific Admin POGI
      const allActs = LIVE_SERVER_ACTIVITIES || [];
      const adminActs = allActs.filter(act => {
        if (act.actorId && admin.id) {
          return String(act.actorId) === String(admin.id);
        }
        return act.actor && (
          act.actor.toLowerCase().includes(admin.name.toLowerCase()) ||
          (admin.displayName && act.actor.toLowerCase().includes(admin.displayName.toLowerCase()))
        );
      });

      const actBadge = document.getElementById('modalActivityBadgeCount');
      if (actBadge) actBadge.innerText = `${adminActs.length} Aktivitas`;

      const actCont = document.getElementById('modalActivityLogContainer');
      if (adminActs.length === 0) {
        actCont.innerHTML = `
          <div class="py-6 px-4 text-center">
            <div class="flex flex-col items-center justify-center gap-2 max-w-xs mx-auto">
              <div class="w-10 h-10 rounded-xl bg-slate-50 border border-slate-200 text-slate-400 flex items-center justify-center shadow-2xs">
                <span class="material-symbols-outlined text-xl">history_toggle_off</span>
              </div>
              <div class="font-extrabold text-xs text-slate-800">Belum Ada Riwayat Aktivitas</div>
              <p class="text-[11px] text-slate-500">Admin POGI ini belum memiliki catatan verifikasi dokumen, kredit SKP, atau log aktivitas pada sistem.</p>
            </div>
          </div>
        `;
      } else {
        const esc = (v) => typeof window.pogiEscapeHtml === 'function' ? window.pogiEscapeHtml(v) : String(v ?? '').replace(/[&<>"']/g, m => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[m]));
        actCont.innerHTML = adminActs.slice(0, 10).map(act => `
          <div class="flex items-start gap-2 text-xs py-1">
            <span class="material-symbols-outlined text-xs text-[#16b3ac] mt-0.5">check_circle</span>
            <div class="min-w-0 flex-1">
              <div class="font-bold text-slate-800">${esc(act.action)}</div>
              <div class="text-[11px] text-slate-600">${esc(act.details)}</div>
              <div class="text-[10px] text-slate-400 font-mono mt-0.5">${esc(act.timestamp)}</div>
            </div>
          </div>
        `).join('');
      }

      document.getElementById('adminDetailModal').classList.remove('hidden');
    }

    function closeAdminDetailModal() {
      document.getElementById('adminDetailModal').classList.add('hidden');
    }

    function populateRebalanceDropdowns() {
      const docSelect = document.getElementById('rebalanceDoctorSelect');
      const adminSelect = document.getElementById('rebalanceTargetAdminSelect');
      if (!docSelect || !adminSelect) return;

      const esc = (v) => typeof window.pogiEscapeHtml === 'function' ? window.pogiEscapeHtml(v) : String(v ?? '').replace(/[&<>"']/g, m => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[m]));
      const doctors = LIVE_SERVER_DOCTORS || [];
      docSelect.innerHTML = doctors.map(d => `
        <option value="${esc(d.id)}">${esc(d.name)} (Saat ini dipegang: ${esc(d.assignedTo || 'Unassigned')})</option>
      `).join('');

      const admins = (LIVE_SERVER_ADMINS && LIVE_SERVER_ADMINS.length > 0)
        ? LIVE_SERVER_ADMINS
        : [];
      adminSelect.innerHTML = admins.map(a => `
        <option value="${esc(a.id)}">${esc(a.name)} (${Number(a.doctorCount || 0)} Dokter)</option>
      `).join('');

      if (typeof window.pogiSyncSelect2 === 'function') {
        window.pogiSyncSelect2([docSelect, adminSelect]);
      }
    }

    function openWorkloadRebalanceModal(preferredAdminName) {
      populateRebalanceDropdowns();
      if (preferredAdminName) {
        // filter doctor select to that admin
        const docSelect = document.getElementById('rebalanceDoctorSelect');
        const doctors = LIVE_SERVER_DOCTORS || [];
        const docFromAdmin = doctors.find(d => d.assignedTo === preferredAdminName);
        if (docFromAdmin) {
          docSelect.value = docFromAdmin.id;
        }
      }
      const rebalanceModal = document.getElementById('workloadRebalanceModal');
      rebalanceModal?.classList.remove('hidden');

      if (typeof window.pogiInitAllSelect2 === 'function' && rebalanceModal) {
        window.pogiInitAllSelect2(rebalanceModal, { reinit: true });
      }
    }

    function closeWorkloadRebalanceModal() {
      document.getElementById('workloadRebalanceModal').classList.add('hidden');
    }

    async function submitRebalance() {
      const docId = document.getElementById('rebalanceDoctorSelect').value;
      const targetAdminId = document.getElementById('rebalanceTargetAdminSelect').value;

      if (!docId || !targetAdminId) return;

      try {
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || (window.__POGI_ADMIN_PERF_CONFIG__?.csrfToken || document.querySelector("meta[name=csrf-token]")?.content || "");
        const res = await fetch(`/doctors/${docId}/assign-pic`, {
          method: 'POST',
          headers: {
            'Content-Type': 'application/json',
            'Accept': 'application/json',
            'X-CSRF-TOKEN': csrfToken
          },
          body: JSON.stringify({ assigned_pic_id: targetAdminId })
        });
        const data = await res.json();
        if (res.ok && data.success) {
          showToast(data.message || 'Dokter berhasil dialihkan!', 'success');
          closeWorkloadRebalanceModal();
          setTimeout(() => window.location.reload(), 600);
        } else {
          showToast(data.message || 'Gagal mengalihkan dokter', 'error');
        }
      } catch (err) {
        showToast('Terjadi kesalahan koneksi server', 'error');
      }
    }

    // ==========================================
    // OPTION A: Alihkan Dokter Asuhan Spesifik Admin (Targeted Transfer)
    // ==========================================
    let currentTransferOriginAdminId = null;
    let currentTransferSelectedDocIds = [];

    function openAdminDoctorTransferModal(adminId) {
      if (!performanceData) return;
      const admin = performanceData.admins.find(a => a.id === adminId);
      if (!admin) return;

      currentTransferOriginAdminId = adminId;
      currentTransferSelectedDocIds = [];

      document.getElementById('transferOriginAdminName').innerText = admin.displayName || admin.name;
      document.getElementById('transferOriginAdminFull').innerText = `${admin.displayName || admin.name} (${admin.role || 'Admin'})`;

      // Filter doctors assigned to this admin with accurate matching
      const assignedDocs = (LIVE_SERVER_DOCTORS || []).filter(d => isDoctorAssignedToAdmin(d, admin));

      document.getElementById('transferOriginDocCount').innerText = `${assignedDocs.length} Dokter`;

      // Populate Target Admin Select (exclude current admin)
      const targetSelect = document.getElementById('transferTargetAdminSelect');
      const otherAdmins = (LIVE_SERVER_ADMINS || []).filter(a => a.id !== adminId);
      if (otherAdmins.length === 0) {
        targetSelect.innerHTML = `<option value="">Tidak ada admin lain yang tersedia</option>`;
      } else {
        targetSelect.innerHTML = otherAdmins.map(a => `
          <option value="${window.pogiEscapeHtml(a.id)}">${window.pogiEscapeHtml(a.name)} (${Number(a.doctorCount || 0)} Dokter)</option>
        `).join('');
      }

      // Populate doctor checklist
      const checklistCont = document.getElementById('transferDocChecklistContainer');
      const selectAllCb = document.getElementById('transferSelectAllDocs');
      if (selectAllCb) selectAllCb.checked = false;

      if (assignedDocs.length === 0) {
        checklistCont.innerHTML = `
          <div class="py-8 px-4 text-center">
            <div class="flex flex-col items-center justify-center gap-2 max-w-xs mx-auto">
              <div class="w-10 h-10 rounded-xl bg-slate-50 border border-slate-200 text-slate-400 flex items-center justify-center shadow-2xs">
                <span class="material-symbols-outlined text-xl">person_off</span>
              </div>
              <div class="font-extrabold text-xs text-slate-800">Tidak Ada Dokter Binaan</div>
              <p class="text-[11px] text-slate-500">Admin ini saat ini tidak memiliki dokter asuhan yang dapat dialihkan.</p>
            </div>
          </div>
        `;
      } else {
        const esc = (v) => typeof window.pogiEscapeHtml === 'function' ? window.pogiEscapeHtml(v) : String(v ?? '').replace(/[&<>"']/g, m => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[m]));
        checklistCont.innerHTML = assignedDocs.map(d => {
          const isComplete = (d.status === 'Complete' || d.status === 'COMPLETE');
          return `
            <label class="flex items-center justify-between gap-3 p-2.5 rounded-xl hover:bg-slate-50 border border-transparent hover:border-slate-100 transition cursor-pointer select-none">
              <div class="flex items-center gap-2.5 min-w-0 flex-1">
                <input type="checkbox" value="${esc(d.id)}" onchange="updateTransferDocCount()" class="transfer-doc-checkbox w-4 h-4 rounded text-[#16b3ac] focus:ring-[#16b3ac] border-slate-300 cursor-pointer shrink-0">
                <div class="min-w-0 flex-1">
                  <div class="font-bold text-slate-800 text-xs truncate">${esc(d.name)}</div>
                  <div class="text-[10px] text-slate-400 font-mono truncate">STR: ${esc(d.strNumber || '-')} &bull; ${esc(d.hospital || '-')}</div>
                </div>
              </div>
              <div class="flex items-center gap-1.5 shrink-0 pl-1">
                <span class="font-mono font-bold text-slate-600 text-[11px] whitespace-nowrap">${Number(d.q4Credits || 0)} SKP</span>
                <span class="text-[10px] font-bold px-2 py-0.5 rounded-full whitespace-nowrap ${isComplete ? 'bg-emerald-100 text-[#16b3ac]' : 'bg-rose-50 text-rose-700'}">${esc(d.status || 'Incomplete')}</span>
              </div>
            </label>
          `;
        }).join('');
      }

      updateTransferDocCount();
      const transferModal = document.getElementById('adminDoctorTransferModal');
      transferModal?.classList.remove('hidden');

      if (typeof window.pogiInitAllSelect2 === 'function' && transferModal) {
        window.pogiInitAllSelect2(transferModal, { reinit: true });
      }
    }

    function closeAdminDoctorTransferModal() {
      document.getElementById('adminDoctorTransferModal').classList.add('hidden');
    }

    function toggleTransferSelectAll(masterCb) {
      const cbs = document.querySelectorAll('.transfer-doc-checkbox');
      cbs.forEach(cb => cb.checked = masterCb.checked);
      updateTransferDocCount();
    }

    function updateTransferDocCount() {
      const checkedCbs = Array.from(document.querySelectorAll('.transfer-doc-checkbox:checked'));
      currentTransferSelectedDocIds = checkedCbs.map(cb => cb.value);

      const targetSelect = document.getElementById('transferTargetAdminSelect');
      const hasTarget = targetSelect && targetSelect.value && targetSelect.value !== '';
      const count = currentTransferSelectedDocIds.length;

      const btnText = document.getElementById('btnSubmitTransferText');
      if (btnText) btnText.innerText = `Alihkan (${count}) Dokter`;

      const btn = document.getElementById('btnSubmitDoctorTransfer');
      if (btn) btn.disabled = (count === 0 || !hasTarget);

      // sync select all checkbox state
      const allCbs = document.querySelectorAll('.transfer-doc-checkbox');
      const selectAllCb = document.getElementById('transferSelectAllDocs');
      if (selectAllCb && allCbs.length > 0) {
        selectAllCb.checked = (checkedCbs.length === allCbs.length);
      }
    }

    async function submitDoctorTransfer() {
      if (currentTransferSelectedDocIds.length === 0) return;
      const targetAdminId = document.getElementById('transferTargetAdminSelect').value;
      if (!targetAdminId) return;

      const btn = document.getElementById('btnSubmitDoctorTransfer');
      const btnText = document.getElementById('btnSubmitTransferText');
      const originalText = btnText ? btnText.innerText : '';
      if (btn) btn.disabled = true;
      if (btnText) btnText.innerText = 'Mengalihkan...';

      try {
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || (window.__POGI_ADMIN_PERF_CONFIG__?.csrfToken || document.querySelector("meta[name=csrf-token]")?.content || "");
        const res = await fetch('/doctors/batch-assign-pic', {
          method: 'POST',
          headers: {
            'Content-Type': 'application/json',
            'Accept': 'application/json',
            'X-CSRF-TOKEN': csrfToken
          },
          body: JSON.stringify({
            doctor_ids: currentTransferSelectedDocIds,
            assigned_pic_id: targetAdminId
          })
        });

        const data = await res.json();
        if (res.ok && data.success) {
          showToast(data.message || 'Dokter binaan berhasil dialihkan!', 'success');
          closeAdminDoctorTransferModal();
          setTimeout(() => window.location.reload(), 600);
        } else {
          showToast(data.message || 'Gagal mengalihkan dokter binaan', 'error');
          if (btn) btn.disabled = false;
          if (btnText) btnText.innerText = originalText;
        }
      } catch (err) {
        showToast('Terjadi kesalahan jaringan atau server', 'error');
        if (btn) btn.disabled = false;
        if (btnText) btnText.innerText = originalText;
      }
    }

    // ==========================================
    // OPTION B: Auto-Balance & Rekomendasi Kuota Cerdas
    // ==========================================
    let autoBalanceRecommendedPlans = [];

    function openAutoBalanceModal() {
      const allDocs = LIVE_SERVER_DOCTORS || [];
      const admins = LIVE_SERVER_ADMINS || [];

      document.getElementById('autoBalanceTotalDocs').innerText = `${allDocs.length}`;
      document.getElementById('autoBalanceAdminCount').innerText = `${admins.length}`;

      const cardCont = document.getElementById('autoBalanceAnalysisCard');
      const planCont = document.getElementById('autoBalancePlanContainer');
      const planCountEl = document.getElementById('autoBalancePlanCount');
      const execBtn = document.getElementById('btnExecuteAutoBalance');

      autoBalanceRecommendedPlans = [];

      if (admins.length <= 1 || allDocs.length === 0) {
        // Not enough data to balance
        cardCont.className = 'p-3.5 rounded-2xl text-xs bg-emerald-50/70 border-l-4 border-emerald-500';
        cardCont.innerHTML = `
          <div class="flex items-start gap-2.5">
            <span class="material-symbols-outlined text-lg text-[#0f766e] shrink-0 mt-0.5">check_circle</span>
            <div class="min-w-0">
              <div class="font-extrabold text-slate-900 text-xs">Beban Tim Operasional Normal &amp; Terpusat</div>
              <p class="text-slate-600 text-[11px] mt-0.5 leading-relaxed">
                Jumlah admin aktif atau dokter binaan saat ini masih terpusat secara merata. Tidak ada disparitas beban kerja yang melebihi batas toleransi.
              </p>
            </div>
          </div>
        `;
        planCountEl.innerText = '0 Aksi Diperlukan';
        planCont.innerHTML = `
          <div class="py-6 px-4 text-center">
            <div class="text-slate-400 font-bold text-xs">Semua kuota dalam batas aman operasional (&le; 40 dokter/admin)</div>
          </div>
        `;
        execBtn.disabled = true;
      } else {
        // Calculate distribution
        const sortedAdmins = [...admins].sort((a, b) => (b.doctorCount || 0) - (a.doctorCount || 0));
        const maxAdmin = sortedAdmins[0];
        const minAdmin = sortedAdmins[sortedAdmins.length - 1];
        const maxCount = maxAdmin.doctorCount || 0;
        const minCount = minAdmin.doctorCount || 0;
        const diff = maxCount - minCount;

        if (maxCount > 40 || diff >= 2) {
          // Rebalancing is recommended!
          const transferQty = maxCount > 40 ? Math.min(maxCount - 40, Math.ceil(diff / 2)) : Math.ceil(diff / 2);

          // Get doctors from maxAdmin with accurate matching
          const maxAdminDocs = allDocs.filter(d => isDoctorAssignedToAdmin(d, maxAdmin));

          const doctorsToMove = maxAdminDocs.slice(0, transferQty);

          if (doctorsToMove.length > 0) {
            autoBalanceRecommendedPlans.push({
              fromAdmin: maxAdmin,
              toAdmin: minAdmin,
              doctors: doctorsToMove
            });
          }

          const esc = (v) => typeof window.pogiEscapeHtml === 'function' ? window.pogiEscapeHtml(v) : String(v ?? '').replace(/[&<>"']/g, m => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[m]));
          cardCont.className = 'p-3.5 rounded-2xl text-xs bg-amber-50/80 border-l-4 border-amber-500';
          cardCont.innerHTML = `
            <div class="flex items-start gap-2.5">
              <span class="material-symbols-outlined text-lg text-amber-700 shrink-0 mt-0.5">warning</span>
              <div class="min-w-0">
                <div class="font-extrabold text-amber-950 text-xs">Peringatan Disparitas Beban Terdeteksi</div>
                <p class="text-amber-800 text-[11px] mt-0.5 leading-relaxed">
                  Terdapat selisih kuota <strong>${diff} dokter</strong> antara <strong>${esc(maxAdmin.name)}</strong> (${maxCount} dokter) dan <strong>${esc(minAdmin.name)}</strong> (${minCount} dokter). Direkomendasikan memindahkan <strong>${doctorsToMove.length} dokter</strong> untuk menjaga SLA &lt; 24 jam.
                </p>
              </div>
            </div>
          `;

          planCountEl.innerText = `${autoBalanceRecommendedPlans.length} Rekomendasi`;
          const initials = (n) => esc(String(n || '?').split(/\s+/).filter(Boolean).slice(0, 2).map(w => w[0]).join('').toUpperCase());
          planCont.innerHTML = autoBalanceRecommendedPlans.map(plan => {
            const qty = plan.doctors.length;
            const fromBefore = plan.fromAdmin.doctorCount || 0;
            const toBefore = plan.toAdmin.doctorCount || 0;
            return `
            <div class="neu-surface rounded-2xl overflow-hidden text-xs">
              <div class="p-3.5 sm:p-4 flex items-center justify-between gap-2 sm:gap-4">
                <div class="flex items-center gap-2.5 min-w-0 flex-1">
                  <div class="w-9 h-9 sm:w-10 sm:h-10 rounded-full bg-rose-50 text-rose-700 font-black text-xs flex items-center justify-center shrink-0">${initials(plan.fromAdmin.name)}</div>
                  <div class="min-w-0">
                    <div class="font-bold text-slate-900 text-xs leading-tight truncate">${esc(plan.fromAdmin.name)}</div>
                    <div class="text-[10.5px] font-mono text-slate-500 mt-0.5">${fromBefore} &rarr; <strong class="text-slate-800">${fromBefore - qty}</strong></div>
                  </div>
                </div>
                <div class="flex items-center gap-1 px-2.5 py-1 rounded-full bg-teal-50/90 border border-teal-200/70 text-[#0f766e] shrink-0">
                  <span class="text-[10.5px] font-black font-mono">${qty} dr</span>
                  <span class="material-symbols-outlined text-sm">arrow_forward</span>
                </div>
                <div class="flex items-center justify-end gap-2.5 min-w-0 flex-1 text-right">
                  <div class="min-w-0">
                    <div class="font-bold text-slate-900 text-xs leading-tight truncate">${esc(plan.toAdmin.name)}</div>
                    <div class="text-[10.5px] font-mono text-slate-500 mt-0.5">${toBefore} &rarr; <strong class="text-[#0f766e]">${toBefore + qty}</strong></div>
                  </div>
                  <div class="w-9 h-9 sm:w-10 sm:h-10 rounded-full bg-teal-50 text-[#0f766e] font-black text-xs flex items-center justify-center shrink-0">${initials(plan.toAdmin.name)}</div>
                </div>
              </div>
              <div class="px-3.5 sm:px-4 pb-1.5 text-[10.5px] font-bold text-slate-500">Dokter yang dipindahkan (${qty})</div>
              <ol class="neu-inset mx-3 sm:mx-4 mb-3 sm:mb-4 px-3.5 py-2.5 rounded-xl max-h-56 overflow-y-auto grid grid-cols-1 sm:grid-cols-2 gap-x-4 gap-y-1.5">
                ${plan.doctors.map((d, idx) => `
                  <li class="flex items-start gap-2 py-1">
                    <span class="w-5 h-5 rounded-full bg-teal-50 text-[#0f766e] text-[10px] font-black flex items-center justify-center shrink-0 mt-px">${idx + 1}</span>
                    <span class="text-[11px] font-semibold text-slate-700 leading-snug">${esc(d.name)}</span>
                  </li>
                `).join('')}
              </ol>
            </div>
          `;
          }).join('');

          execBtn.disabled = false;
        } else {
          // Everything is well balanced
          cardCont.className = 'p-3.5 rounded-2xl text-xs bg-emerald-50/70 border-l-4 border-emerald-500';
          cardCont.innerHTML = `
            <div class="flex items-start gap-2.5">
              <span class="material-symbols-outlined text-lg text-[#0f766e] shrink-0 mt-0.5">verified</span>
              <div class="min-w-0">
                <div class="font-extrabold text-slate-900 text-xs">Kapasitas dan Distribusi Tim Ideal</div>
                <p class="text-slate-600 text-[11px] mt-0.5 leading-relaxed">
                  Semua personil admin berada dalam ambang batas aman kuota (&le; 40 dokter/admin). Tidak ada risiko kelebihan beban menjelang akhir bulan ("cutoff" bulanan).
                </p>
              </div>
            </div>
          `;
          planCountEl.innerText = '0 Aksi Diperlukan';
          planCont.innerHTML = `
            <div class="py-6 px-4 text-center">
              <div class="text-slate-500 font-bold text-xs">Seluruh admin beroperasi pada beban optimal.</div>
            </div>
          `;
          execBtn.disabled = true;
        }
      }

      document.getElementById('autoBalanceModal').classList.remove('hidden');
    }

    function closeAutoBalanceModal() {
      document.getElementById('autoBalanceModal').classList.add('hidden');
    }

    async function executeAutoBalance() {
      if (autoBalanceRecommendedPlans.length === 0) return;

      const btn = document.getElementById('btnExecuteAutoBalance');
      const btnText = document.getElementById('btnExecuteAutoBalanceText');
      if (btn) btn.disabled = true;
      if (btnText) btnText.innerText = 'Menerapkan Penyeimbangan...';

      try {
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || (window.__POGI_ADMIN_PERF_CONFIG__?.csrfToken || document.querySelector("meta[name=csrf-token]")?.content || "");
        
        for (const plan of autoBalanceRecommendedPlans) {
          const docIds = plan.doctors.map(d => d.id);
          const res = await fetch('/doctors/batch-assign-pic', {
            method: 'POST',
            headers: {
              'Content-Type': 'application/json',
              'Accept': 'application/json',
              'X-CSRF-TOKEN': csrfToken
            },
            body: JSON.stringify({
              doctor_ids: docIds,
              assigned_pic_id: plan.toAdmin.id
            })
          });
          const data = await res.json();
          if (!res.ok || !data.success) {
            throw new Error(data.message || 'Gagal menerapkan penyeimbangan');
          }
        }

        showToast('Auto-Balance berhasil diterapkan! Beban kerja telah diseimbangkan.', 'success');
        closeAutoBalanceModal();
        setTimeout(() => window.location.reload(), 600);
      } catch (err) {
        showToast(pogiFormatError(err, 'Gagal mengeksekusi penyeimbangan otomatis. Silakan coba lagi.'), 'warning');
        if (btn) btn.disabled = false;
        if (btnText) btnText.innerText = 'Terapkan Penyeimbangan Otomatis';
      }
    }

    function exportKpiReport() {
      const admins = Array.isArray(LIVE_SERVER_ADMINS) ? LIVE_SERVER_ADMINS : [];
      const esc = (v) => typeof window.pogiEscapeHtml === 'function' ? window.pogiEscapeHtml(v) : String(v ?? '').replace(/[&<>"']/g, m => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[m]));
      if (typeof PogiPdfExporter !== 'undefined' && typeof PogiPdfExporter.printDocument === 'function') {
        showToast('Menyiapkan dokumen resmi PDF Rekap KPI & SLA Pengelola...', 'info');
        PogiPdfExporter.printDocument({
          title: 'LAPORAN REKAP KPI & SLA KINERJA PENGELOLA (ADMIN POGI)',
          docCode: `POGI-KPI-${Date.now().toString().slice(-6)}`,
          subtitle: 'Evaluasi Produktivitas Verifikasi Berkas SKP, SLA Penanganan, dan Beban Dokter Binaan',
          orientation: 'landscape',
          summaryStats: [
            { label: 'Total Pengelola', value: `${admins.length} Admin`, type: 'info' },
            { label: 'Total Dokter Binaan', value: `${(LIVE_SERVER_DOCTORS || []).length} Dokter`, type: 'info' }
          ],
          columns: [
            { label: 'No', align: 'center', thStyle: 'width: 30px;' },
            { label: 'Nama Pengelola', thStyle: 'width: 180px;' },
            { label: 'Dokter Binaan', align: 'center', thStyle: 'width: 90px;' },
            { label: 'Tuntas', align: 'center', thStyle: 'width: 80px;' },
            { label: 'Berkas Diproses', align: 'center', thStyle: 'width: 100px;' },
            { label: 'Rata-rata SLA', align: 'center', thStyle: 'width: 100px;' },
            { label: 'Approval Rate', align: 'center', thStyle: 'width: 100px;' },
            { label: 'Skor Kinerja', align: 'center', thStyle: 'width: 90px;' }
          ],
          rows: admins.map((a, idx) => [
            idx + 1,
            `<strong>${esc(a.displayName || a.name || '-')}</strong>`,
            `${Number(a.doctorCount || 0)} Dokter`,
            `${Number(a.completeCount ?? a.completeDoctors ?? 0)}`,
            `${Number(a.processedDocs || 0)} Berkas`,
            `${Number(a.avgSla || 0)} Jam`,
            `${Number(a.approvalRate || 0)}%`,
            `<strong>${Number(a.overallScore || 0)}</strong>`
          ])
        });
      } else {
        showToast('Modul PDF sedang dimuat, silakan coba beberapa saat lagi.', 'warning');
      }
    }
