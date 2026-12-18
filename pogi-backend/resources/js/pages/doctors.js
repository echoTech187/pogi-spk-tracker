    let mobileWorkspaceDetailOpen = false;
    let returnToTableAfterMobileDrawer = false;
    const workspaceCache = {};

    function syncMobileWorkspaceColumns() {
      const leftCol = document.getElementById('workspaceLeftColumn');
      const rightCol = document.getElementById('workspaceDetailPane');
      const backdrop = document.getElementById('workspaceDetailBackdrop');
      if (!leftCol || !rightCol) return;

      leftCol.classList.remove('hidden');
      leftCol.classList.add('flex');

      if (window.innerWidth >= 1024) {
        if (window.PogiDrawer) {
          window.PogiDrawer.closeResponsiveDrawer(rightCol, backdrop);
        }
        rightCol.classList.remove('hidden');
        rightCol.classList.add('flex');
        return;
      }

      if (mobileWorkspaceDetailOpen && workspaceMode === 'workspace') {
        if (window.PogiDrawer) {
          window.PogiDrawer.openResponsiveDrawer(rightCol, backdrop, {
            breakpoint: 1024,
            zIndexBackdrop: 9980,
            zIndexDrawer: 9985,
            bodySelector: '#workspaceDrawerBody',
            onClose: closeMobileWorkspaceDetail
          });
        }
      } else {
        if (window.PogiDrawer) {
          window.PogiDrawer.closeResponsiveDrawer(rightCol, backdrop);
        }
        rightCol.classList.remove('flex');
      }
    }

    function closeMobileWorkspaceDetail() {
      mobileWorkspaceDetailOpen = false;
      syncMobileWorkspaceColumns();
      const defaultMode = (typeof DEFAULT_DOCTORS_VIEW !== 'undefined' && DEFAULT_DOCTORS_VIEW === 'workspace') ? 'workspace' : 'table';
      if (defaultMode === 'table' && (returnToTableAfterMobileDrawer || workspaceMode !== 'table')) {
        returnToTableAfterMobileDrawer = false;
        setDoctorsViewMode('table');
        return;
      }
      returnToTableAfterMobileDrawer = false;
      if (defaultMode === 'workspace' && workspaceMode !== 'workspace') {
        setDoctorsViewMode('workspace');
        return;
      }
      renderWorkspaceListOnly();
    }

    let doctorPagination = { page: 1, limit: 10, total: LIVE_DATABASE_DOCTORS.length || 0 };
    let currentFilteredDoctors = null;
    let currentPipelineFilter = 'all';

    document.addEventListener('DOMContentLoaded', () => {
      const allDoctors = LIVE_DATABASE_DOCTORS || [];
      const instSelect = document.getElementById('institutionFilter');
      if (instSelect && instSelect.options.length <= 1) {
        populateInstitutionFilter(allDoctors);
      }

      // Sinkronkan filter awal dari parameter URL (?branch_id=, ?province_id=, ?institution_id=, ?status=, ?filter=pending)
      try {
        const params = new URLSearchParams(window.location.search);
        const branchOrProvId = params.get('branch_id') || params.get('province_id');
        if (branchOrProvId) {
          const provSelect = document.getElementById('provinceFilter');
          if (provSelect && !provSelect.disabled) {
            const rawId = branchOrProvId.trim().toLowerCase();
            const matchedOpt = Array.from(provSelect.options).find(opt =>
              (opt.value || '').trim().toLowerCase() === rawId
            );
            if (matchedOpt) provSelect.value = matchedOpt.value;
          }
        }
        const instParam = params.get('institution_id');
        if (instParam) {
          const instSel = document.getElementById('institutionFilter');
          if (instSel) {
            const rawInst = instParam.trim().toLowerCase();
            const matchedInst = Array.from(instSel.options).find(
              opt => (opt.value || '').trim().toLowerCase() === rawInst
            );
            if (matchedInst) instSel.value = matchedInst.value;
          }
        }
        const statusParam = params.get('status');
        if (statusParam) {
          const statusSelect = document.getElementById('statusFilter');
          if (statusSelect) {
            const matchedStatus = Array.from(statusSelect.options).find(
              opt => opt.value.toLowerCase() === statusParam.trim().toLowerCase()
            );
            if (matchedStatus) statusSelect.value = matchedStatus.value;
          }
        }
        if (params.get('pic')) {
          const picSel = document.getElementById('picFilter');
          if (picSel) picSel.value = params.get('pic');
        }
        if (params.get('sip')) {
          const sipSel = document.getElementById('sipStatusFilter');
          if (sipSel) sipSel.value = params.get('sip').toUpperCase();
        }
        if (params.get('filter') === 'pending') {
          currentPipelineFilter = 'pending';
        }
        const searchQueryParam = params.get('search');
        if (searchQueryParam) {
          const docSearchInput = document.getElementById('searchDoctorInput');
          if (docSearchInput) docSearchInput.value = searchQueryParam;
        }
      } catch (e) { }

      if (typeof window.pogiInitAllSelect2 === 'function') {
        window.pogiInitAllSelect2(document);
      }
      applyDoctorFilters();
      syncMobileWorkspaceColumns();
      window.addEventListener('resize', syncMobileWorkspaceColumns);

      // Navigasi keyboard ↑ / ↓ di daftar antrean dokter & Escape tutup drawer-bottom mobile
      document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && window.innerWidth < 1024 && mobileWorkspaceDetailOpen) {
          const hasHigherOverlay = Boolean(
            document.querySelector('.pogi-modal-overlay:not(.hidden)')
            || (document.getElementById('wsDocPreviewModal') && !document.getElementById('wsDocPreviewModal').classList.contains('hidden'))
            || (document.getElementById('wsConsentPdfPreviewModal') && !document.getElementById('wsConsentPdfPreviewModal').classList.contains('hidden'))
            || (document.getElementById('doctorQuickActionModal') && !document.getElementById('doctorQuickActionModal').classList.contains('hidden'))
          );
          if (!hasHigherOverlay) {
            closeMobileWorkspaceDetail();
            return;
          }
        }
        if (workspaceMode !== 'workspace') return;
        const tag = (e.target && e.target.tagName) ? e.target.tagName.toUpperCase() : '';
        if (tag === 'INPUT' || tag === 'TEXTAREA' || tag === 'SELECT') return;
        if (e.key !== 'ArrowDown' && e.key !== 'ArrowUp') return;

        const allDoctors = currentFilteredDoctors || LIVE_DATABASE_DOCTORS || [];
        if (allDoctors.length === 0) return;

        e.preventDefault();
        const curIdx = allDoctors.findIndex(d => d.id === selectedDoctorId);
        let nextIdx = curIdx;
        if (e.key === 'ArrowDown') {
          if (curIdx < allDoctors.length - 1) {
            nextIdx = curIdx + 1;
            if (nextIdx >= workspaceVisibleCount) {
              workspaceVisibleCount = Math.min(allDoctors.length, workspaceVisibleCount + WORKSPACE_BATCH_SIZE);
            }
          } else {
            nextIdx = 0;
          }
        } else {
          nextIdx = curIdx > 0 ? curIdx - 1 : Math.min(allDoctors.length - 1, workspaceVisibleCount - 1);
        }
        const targetDoc = allDoctors[nextIdx];
        if (targetDoc) {
          selectWorkspaceDoctor(targetDoc.id);
          const cardEl = document.querySelector(`[data-doc-card="${targetDoc.id}"]`);
          if (cardEl) cardEl.scrollIntoView({ block: 'nearest', behavior: 'smooth' });
        }
      });

      // Listener scroll untuk lazy-loading daftar Antrean Dokter (hanya saat container benar-benar digulir ke bawah)
      const wsContainer = document.getElementById('workspaceDoctorList');
      if (wsContainer) {
        wsContainer.addEventListener('scroll', () => {
          if (wsContainer.scrollTop <= 0) return;
          if (wsContainer.scrollHeight <= wsContainer.clientHeight + 20) return;
          if (wsContainer.scrollHeight - wsContainer.scrollTop - wsContainer.clientHeight <= 80) {
            loadMoreWorkspaceDoctors();
          }
        }, { passive: true });
      }
    });


    let wsCurrentRemoteData = null;
    let wsLastRenderedDocId = null;
    let wsActiveStep = 1;
    let wsPriorityStep = 1;
    let wsUserPickedStep = false;

    function setDoctorsViewMode(mode) {
      workspaceMode = mode === 'table' ? 'table' : 'workspace';
      document.getElementById('doctorsWorkspaceMode').classList.toggle('hidden', workspaceMode !== 'workspace');
      document.getElementById('doctorsTableMode').classList.toggle('hidden', workspaceMode !== 'table');

      const wsBtn = document.getElementById('viewBtnWorkspace');
      const tblBtn = document.getElementById('viewBtnTable');
      if (wsBtn && tblBtn) {
        wsBtn.className = workspaceMode === 'workspace'
          ? 'px-3 py-1.5 rounded-lg bg-[#16b3ac] text-white shadow-2xs transition inline-flex items-center gap-1 cursor-pointer'
          : 'px-3 py-1.5 rounded-lg text-slate-600 hover:text-slate-900 transition inline-flex items-center gap-1 cursor-pointer';
        tblBtn.className = workspaceMode === 'table'
          ? 'px-3 py-1.5 rounded-lg bg-[#16b3ac] text-white shadow-2xs transition inline-flex items-center gap-1 cursor-pointer'
          : 'px-3 py-1.5 rounded-lg text-slate-600 hover:text-slate-900 transition inline-flex items-center gap-1 cursor-pointer';
      }

      mobileWorkspaceDetailOpen = false;
      syncMobileWorkspaceColumns();
      if (workspaceMode === 'workspace' && typeof renderWorkspaceListOnly === 'function') {
        renderWorkspaceListOnly();
      }
    }

    function populateInstitutionFilter(doctors) {
      const select = document.getElementById('institutionFilter');
      if (!select) return;
      const currentVal = select.value || 'ALL';
      const instMap = new Map();
      (doctors || LIVE_DATABASE_DOCTORS || []).forEach(d => {
        const name = (d.hospital || d.institution || '').trim();
        if (!name || name === '-') return;
        const val = (d.institutionId !== undefined && d.institutionId !== null && String(d.institutionId).trim() !== '') ? String(d.institutionId).trim() : name;
        if (!instMap.has(val)) instMap.set(val, name);
      });
      const sorted = Array.from(instMap.entries()).sort((a, b) => a[1].localeCompare(b[1]));
      let html = '<option value="ALL">Semua Faskes</option>';
      sorted.forEach(([val, name]) => {
        html += `<option value="${escapeHtml(val)}">${escapeHtml(name)}</option>`;
      });
      select.innerHTML = html;
      if (currentVal && Array.from(select.options).some(o => o.value === currentVal)) {
        select.value = currentVal;
      }
      if (window.jQuery && $.fn.select2) {
        $(select).trigger('change.select2');
      }
    }

    function setDoctorStatusPipeline(status) {
      currentPipelineFilter = status;
      ['all', 'complete', 'incomplete', 'pending'].forEach(tab => {
        const btn = document.getElementById('pipe-tab-' + tab);
        if (btn) {
          btn.className = tab === status
            ? 'px-1.5 sm:px-3 py-2 border-b-2 border-[#16b3ac] text-[#0f766e] transition inline-flex items-center justify-center gap-1 sm:gap-1.5 cursor-pointer font-extrabold whitespace-nowrap shrink-0'
            : 'px-1.5 sm:px-3 py-2 border-b-2 border-transparent text-slate-500 hover:text-slate-800 transition inline-flex items-center justify-center gap-1 sm:gap-1.5 cursor-pointer font-semibold whitespace-nowrap shrink-0';
        }
      });
      applyDoctorFilters();
    }

    function changeDoctorPage(p) {
      if (POGI_SERVER_PAGINATION && POGI_SERVER_PAGINATION.enabled) {
        fetchServerDoctorPage(p);
        return;
      }
      const list = currentFilteredDoctors || LIVE_DATABASE_DOCTORS || [];
      const totalPages = Math.max(1, Math.ceil(list.length / doctorPagination.limit));
      if (p < 1) p = 1;
      if (p > totalPages) p = totalPages;
      doctorPagination.page = p;
      renderDoctorTable(currentFilteredDoctors, false);
    }

    function setDoctorPageLimit(limit) {
      doctorPagination.limit = parseInt(limit, 10) || 10;
      doctorPagination.page = 1;
      if (POGI_SERVER_PAGINATION && POGI_SERVER_PAGINATION.enabled) {
        fetchServerDoctorPage(1);
        return;
      }
      renderDoctorTable(currentFilteredDoctors, false);
    }

    function formatNumberID(num) {
      if (num === null || num === undefined || isNaN(num)) return '0';
      const parsed = parseFloat(num);
      if (Number.isInteger(parsed)) return parsed.toString();
      return parsed.toString().replace('.', ',');
    }

    function renderDomainCell(achieved, target) {
      const ach = +(achieved || 0);
      const tgt = +(target || 0);
      const isDeficit = tgt > 0 && ach < tgt;
      const achStr = formatNumberID(ach);
      const tgtStr = formatNumberID(tgt);
      const achColor = isDeficit ? 'text-red-500 font-bold' : 'text-slate-800 font-semibold';
      return `<span class="${achColor}">${achStr}</span> <span class="text-slate-400 font-normal">/</span> ${tgtStr}`;
    }

    function calculateDoctorStats(d) {
      const isComp = (d.status === 'Complete' || d.status === 'COMPLETE' || d.rawStatus === 'COMPLETE');
      const reg = window.ACTIVE_REGULATION_SETTINGS || {};
      const defTarget = Number(reg.target_total_credits || 160.0);
      const achieved = Number(d.achievedCredits !== undefined ? d.achievedCredits : (d.q4Credits || 0));
      const target = Number(d.targetCredits !== undefined ? d.targetCredits : defTarget);
      const pending = Number(d.pendingCredits || 0);
      const pel = Number(d.pelayananCredits || 0);
      const tgtPel = Number(d.targetPelayananCredits || reg.target_pelayanan_credits || 96.0);
      const peng = Number(d.pengabdianCredits || 0);
      const tgtPeng = Number(d.targetPengabdianCredits || reg.target_pengabdian_credits || 3.2);
      const pemb = Number(d.pembelajaranCredits || 0);
      const tgtPemb = Number(d.targetPembelajaranCredits || reg.target_pembelajaran_credits || 32.0);
      const pct = target > 0 ? Math.min(100, Math.round((achieved / target) * 100)) : 0;

      const cycleYears = Math.max(1, Number(reg.cycle_years || 5));
      const currentYear = Math.min(cycleYears, Math.max(1, Number(d.currentYear || 1)));
      const yearRatio = currentYear / cycleYears;
      const yearTarget = Math.round(target * yearRatio * 10) / 10;
      const yearPct = yearTarget > 0 ? Math.min(100, Math.round((achieved / yearTarget) * 100)) : 0;
      const isYearComplete = isComp || (achieved + 0.0001 >= yearTarget);

      return {
        achieved,
        target,
        pct,
        currentYear,
        yearTarget,
        yearPct,
        isYearComplete,
        isComplete: isComp,
        pendingCredits: pending,
        pengabdian: { achieved: peng, target: tgtPeng, yearTarget: Math.round(tgtPeng * yearRatio * 10) / 10 },
        pelayanan: { achieved: pel, target: tgtPel, yearTarget: Math.round(tgtPel * yearRatio * 10) / 10 },
        pembelajaran: { achieved: pemb, target: tgtPemb, yearTarget: Math.round(tgtPemb * yearRatio * 10) / 10 },
        lastActivity: d.lastActivity || 'Baru saja'
      };
    }

    const WORKSPACE_BATCH_SIZE = 15;
    let workspaceVisibleCount = WORKSPACE_BATCH_SIZE;
    let workspaceScrollObserver = null;
    let workspaceLazyLock = false;
    let serverPageLoaded = 1;
    let serverPageExhausted = !Boolean(POGI_SERVER_PAGINATION && POGI_SERVER_PAGINATION.enabled);

    async function fetchMoreDoctorsFromServer() {
      if (!POGI_SERVER_PAGINATION || !POGI_SERVER_PAGINATION.enabled || serverPageExhausted) return false;
      try {
        const nextPage = Math.ceil(LIVE_DATABASE_DOCTORS.length / (POGI_SERVER_PAGINATION.per_page || 50)) + 1;
        if (nextPage <= serverPageLoaded) return false;
        const url = `${POGI_SERVER_PAGINATION.api_url}?page=${nextPage}&per_page=${POGI_SERVER_PAGINATION.per_page || 50}`;
        const res = await fetch(url, { headers: { 'Accept': 'application/json' } });
        const payload = await res.json();
        if (res.ok && payload.success && Array.isArray(payload.data) && payload.data.length > 0) {
          const existingIds = new Set(LIVE_DATABASE_DOCTORS.map(d => d.id));
          payload.data.forEach(item => {
            if (!existingIds.has(item.id)) LIVE_DATABASE_DOCTORS.push(item);
          });
          serverPageLoaded = payload.meta?.page || nextPage;
          if (serverPageLoaded >= (payload.meta?.last_page || nextPage)) {
            serverPageExhausted = true;
          }
          return true;
        }
        serverPageExhausted = true;
      } catch (e) {
        // non-fatal fallback to loaded SSR dataset
      }
      return false;
    }

    function loadMoreWorkspaceDoctors(force = false) {
      const allDoctors = currentFilteredDoctors || LIVE_DATABASE_DOCTORS || [];
      if (workspaceVisibleCount >= allDoctors.length) {
        if (POGI_SERVER_PAGINATION && POGI_SERVER_PAGINATION.enabled && !serverPageExhausted && !workspaceLazyLock) {
          workspaceLazyLock = true;
          fetchMoreDoctorsFromServer().then((added) => {
            if (added && typeof applyDoctorFilters === 'function') {
              applyDoctorFilters();
            }
          }).finally(() => {
            workspaceLazyLock = false;
          });
        }
        return false;
      }
      if (!force && workspaceLazyLock) return false;

      workspaceLazyLock = true;
      workspaceVisibleCount = Math.min(allDoctors.length, workspaceVisibleCount + WORKSPACE_BATCH_SIZE);
      renderWorkspaceListOnly();
      setTimeout(() => { workspaceLazyLock = false; }, 160);
      return true;
    }

    function scrollWorkspaceToTop() {
      const container = document.getElementById('workspaceDoctorList');
      if (container) container.scrollTo({ top: 0, behavior: 'smooth' });
    }

    function selectWorkspaceDoctor(docId) {
      selectedDoctorId = docId;
      mobileWorkspaceDetailOpen = true;
      syncMobileWorkspaceColumns();
      const allDoctors = currentFilteredDoctors || LIVE_DATABASE_DOCTORS || [];
      const foundIdx = allDoctors.findIndex(d => d.id === docId);
      if (foundIdx >= 0 && foundIdx >= workspaceVisibleCount) {
        workspaceVisibleCount = foundIdx + 1;
      }
      renderWorkspaceListOnly();
      renderSelectedDoctorCanvas();
      if (window.innerWidth < 1024) {
        const rightCol = document.getElementById('workspaceDetailPane');
        if (rightCol) rightCol.scrollIntoView({ block: 'start', behavior: 'smooth' });
      } else {
        const cardEl = document.querySelector(`[data-doc-card="${docId}"]`);
        if (cardEl) cardEl.scrollIntoView({ block: 'nearest', behavior: 'smooth' });
      }
    }

    function renderWorkspaceListOnly() {
      const container = document.getElementById('workspaceDoctorList');
      if (!container) return;

      const prevScrollTop = container.scrollTop;
      const allDoctors = currentFilteredDoctors || LIVE_DATABASE_DOCTORS || [];
      const total = allDoctors.length;
      const visibleCount = Math.min(workspaceVisibleCount, total);
      const visibleDoctors = allDoctors.slice(0, visibleCount);
      const remaining = Math.max(0, total - visibleCount);

      const wsRangeEl = document.getElementById('workspaceRangeLabel');
      const wsTotalEl = document.getElementById('workspaceTotalLabel');
      if (wsRangeEl) wsRangeEl.innerText = total === 0 ? '0' : `1–${visibleCount}`;
      if (wsTotalEl) wsTotalEl.innerText = total;

      if (workspaceScrollObserver) {
        workspaceScrollObserver.disconnect();
        workspaceScrollObserver = null;
      }

      if (visibleDoctors.length === 0) {
        container.innerHTML = `
          <div class="py-10 px-4 text-center text-slate-400 text-xs">
            Tidak ada dokter pada hasil filter saat ini.
          </div>
        `;
      } else {
        const canQuickAction = (typeof CAN_QUICK_ACTION === 'undefined') ? true : Boolean(CAN_QUICK_ACTION);
        const cardsHtml = visibleDoctors.map(d => {
          const stats = calculateDoctorStats(d);
          const prio = getDoctorWorkPriority(d);
          const isSelected = (d.id === selectedDoctorId) && (mobileWorkspaceDetailOpen || window.innerWidth >= 1024);
          const pctTone = stats.isYearComplete
            ? 'bg-teal-50 text-[#0f766e] border-teal-200/80'
            : (stats.yearPct >= 75 ? 'bg-emerald-50 text-emerald-700 border-emerald-200/80' : (stats.yearPct >= 45 ? 'bg-amber-50 text-amber-800 border-amber-200/80' : 'bg-rose-50 text-rose-700 border-rose-200/80'));

          return `
            <div role="button" tabindex="0" onclick="selectWorkspaceDoctor('${escapeHtml(d.id)}')" data-doc-card="${escapeHtml(d.id)}"
              class="p-3.5 rounded-xl transition cursor-pointer ${isSelected
                ? 'bg-white border-white ring-2 ring-[#16b3ac]/15'
                : 'bg-white/75 border-slate-200/80 hover:border-slate-300 hover:bg-white'}">
              <div class="flex items-start justify-between gap-2.5">
                <div class="flex items-center gap-2.5 min-w-0 flex-1">
                  <div class="w-9 h-9 rounded-xl ${isSelected ? 'bg-[#0f766e] text-white' : 'bg-teal-50 text-[#0f766e] border border-teal-200/70'} font-extrabold text-xs flex items-center justify-center shrink-0">
                    ${escapeHtml(d.initials || 'DR')}
                  </div>
                  <div class="min-w-0">
                    <div class="font-bold text-slate-900 text-xs truncate">${escapeHtml(d.name)}</div>
                    <div class="text-[11px] text-slate-500 truncate">${escapeHtml(d.branch || '-')} &bull; ${escapeHtml(d.hospital || '-')}</div>
                  </div>
                </div>
                ${canQuickAction ? `
                  <button type="button" onclick="event.stopPropagation(); openDoctorQuickActionModal('${escapeHtml(d.id)}', this)" aria-label="Aksi cepat ${escapeHtml(d.name)}" title="Aksi Cepat" class="w-8 h-8 -mr-1 -mt-1 rounded-xl text-slate-400 hover:text-[#0f766e] hover:bg-teal-50 inline-flex items-center justify-center cursor-pointer transition shrink-0">
                    <span class="material-symbols-outlined text-lg" aria-hidden="true">more_horiz</span>
                  </button>
                ` : ''}
              </div>
              <div class="mt-2.5 flex items-center justify-between gap-2">
                <div class="flex items-center gap-1.5 flex-wrap min-w-0 flex-1">
                  <span class="px-2 py-0.5 rounded-full text-[10px] font-bold border whitespace-nowrap shrink-0 ${prio.cls}">
                    ${prio.label}
                  </span>
                  <span class="text-[11px] text-slate-500 font-mono tabular-nums whitespace-nowrap">Thn ${stats.currentYear} &bull; ${formatNumberID(stats.achieved)}/${formatNumberID(stats.yearTarget)}</span>
                </div>
                <div class="px-2 py-0.5 rounded-lg border ${pctTone} font-mono font-bold text-[11px] tabular-nums shrink-0" title="${stats.yearPct}% dari target Tahun ke-${stats.currentYear} (${formatNumberID(stats.yearTarget)} SKP)">
                  ${stats.yearPct}%
                </div>
              </div>
            </div>
          `;
        }).join('');

        const sentinelHtml = remaining > 0
          ? `
            <div id="workspaceLoadMoreSentinel" class="py-3 text-center">
              <button type="button" onclick="loadMoreWorkspaceDoctors(true)" class="px-3.5 py-1.5 rounded-full bg-white hover:bg-teal-50 text-[#0f766e] border border-teal-200 text-[11px] font-bold shadow-2xs transition inline-flex items-center gap-1.5 cursor-pointer">
                <span class="material-symbols-outlined text-sm">expand_more</span>
                <span>Tampilkan ${Math.min(WORKSPACE_BATCH_SIZE, remaining)} lagi (${remaining} tersisa)</span>
              </button>
            </div>
          `
          : '';

        container.innerHTML = cardsHtml + sentinelHtml;
        container.scrollTop = prevScrollTop;

        const sentinelEl = document.getElementById('workspaceLoadMoreSentinel');
        if (sentinelEl && typeof IntersectionObserver !== 'undefined') {
          workspaceScrollObserver = new IntersectionObserver((entries) => {
            if (container.scrollTop <= 10 || container.scrollHeight <= container.clientHeight + 20) return;
            if (entries.some(entry => entry.isIntersecting)) {
              loadMoreWorkspaceDoctors();
            }
          }, { root: container, rootMargin: '0px 0px 40px 0px', threshold: 0.1 });
          workspaceScrollObserver.observe(sentinelEl);
        }
      }

      const footerEl = document.getElementById('workspacePagination');
      if (footerEl) {
        footerEl.innerHTML = total === 0
          ? '<div class="text-center text-[11px] text-slate-400">Tidak ada data</div>'
          : `
            <div class="flex items-center justify-between gap-2 text-[11px]">
              <span class="text-slate-500 font-medium">
                Menampilkan <strong class="text-slate-900">${visibleCount}</strong> dari <strong class="text-slate-900">${total}</strong> anggota
              </span>
              ${visibleCount > WORKSPACE_BATCH_SIZE
                ? '<button type="button" onclick="scrollWorkspaceToTop()" class="text-[#16b3ac] font-bold hover:underline cursor-pointer">Kembali ke Atas &uarr;</button>'
                : ''}
            </div>
          `;
      }
    }

    function formatDomainLabel(raw) {
      const upper = String(raw || '').toUpperCase();
      if (upper === 'PEMBELAJARAN') return 'Pembelajaran';
      if (upper === 'PELAYANAN') return 'Pelayanan';
      if (upper === 'PENGABDIAN') return 'Pengabdian';
      return raw || 'Pembelajaran';
    }

    function formatEntryStatusLabel(raw) {
      const upper = String(raw || '').toUpperCase();
      if (upper === 'DONE') return 'Disahkan';
      if (upper === 'SUBMITTED' || upper === 'PENDING') return 'Menunggu Verifikasi';
      if (upper === 'NOT_SUBMITTED') return 'Draf';
      if (upper === 'REJECTED') return 'Ditolak';
      return raw || '-';
    }

    function invalidateWorkspaceCache() {
      Object.keys(workspaceCache).forEach(k => { delete workspaceCache[k]; });
    }

    function bumpMyActionCounters() {
      ['myActionsTodayCount', 'myActionsMonthCount'].forEach(elId => {
        const el = document.getElementById(elId);
        if (el) {
          const cur = parseInt((el.innerText || '0').replace(/[^0-9]/g, ''), 10) || 0;
          el.innerText = String(cur + 1);
        }
      });
    }

    function buildDefaultWaFollowUpMessage(doc, stats, gapPemb, gapPel, gapPeng) {
      if (!doc || !stats) return '';
      if (stats.isComplete) {
        return `Dengan hormat ${doc.name} (${doc.branch || doc.province || 'POGI'}), kami sampaikan bahwa pemenuhan 160 SKP Anda telah lengkap. Pengurus POGI siap memproses surat rekomendasi perpanjangan SIP Anda (${doc.sipNumber || '-'}).`;
      }
      const gaps = [];
      if (gapPemb > 0) gaps.push(`Pembelajaran kurang ${formatNumberID(gapPemb.toFixed(1))} SKP`);
      if (gapPel > 0) gaps.push(`Pelayanan kurang ${formatNumberID(gapPel.toFixed(1))} SKP`);
      if (gapPeng > 0) gaps.push(`Pengabdian kurang ${formatNumberID(gapPeng.toFixed(1))} SKP`);
      const gapText = gaps.length > 0 ? gaps.join(', ') : `kekurangan ${formatNumberID(Math.max(0, stats.yearTarget - stats.achieved).toFixed(1))} SKP`;
      return `Dengan hormat ${doc.name} (${doc.branch || 'POGI'}), kami sampaikan pengingat target SKP Tahun ke-${stats.currentYear} sebesar ${formatNumberID(stats.yearTarget)} SKP (${gapText}). Mohon mengunggah bukti kegiatan pada tautan Google Drive sebelum batas pelaporan akhir bulan ini.`;
    }

    function renderSelectedDoctorCanvas() {
      if (window.innerWidth < 1024 && !mobileWorkspaceDetailOpen) {
        return;
      }
      const list = currentFilteredDoctors || LIVE_DATABASE_DOCTORS || [];
      const doc = list.find(x => x.id === selectedDoctorId) || list[0] || null;
      const emptyEl = document.getElementById('workspaceEmptyState');
      const activeEl = document.getElementById('workspaceActiveContent');

      if (!doc) {
        if (emptyEl) emptyEl.classList.remove('hidden');
        if (activeEl) activeEl.classList.add('hidden');
        return;
      }

      selectedDoctorId = doc.id;
      if (wsLastRenderedDocId !== doc.id) {
        wsLastRenderedDocId = doc.id;
        wsUserPickedStep = false;
        wsActiveStep = 1;
      }
      if (emptyEl) emptyEl.classList.add('hidden');
      if (activeEl) activeEl.classList.remove('hidden');

      const stats = calculateDoctorStats(doc);
      const setTxt = (id, val, withTitle = false) => {
        const el = document.getElementById(id);
        if (el) {
          el.innerText = val;
          if (withTitle) el.title = val;
        }
      };

      setTxt('wsAvatar', doc.initials || 'DR');
      setTxt('wsDoctorName', doc.name || '-', true);
      setTxt('wsPogiId', doc.pogiId || '#POGI');
      setTxt('wsMetaBranch', doc.branch || '-', true);
      setTxt('wsBottomHospital', doc.hospital || '-', true);
      setTxt('wsMetaPic', doc.assignedTo || 'Belum Ditentukan');
      setTxt('wsCardPicName', doc.assignedTo || 'Belum Ditentukan');
      setTxt('wsStep1StrNumber', doc.strNumber || '-');
      setTxt('wsProcessSub', `${doc.currentYearLabel || 'Tahun ke-5'} (${doc.remainingMonthsLabel || 'Aktif'})`);

      const statusBadge = document.getElementById('wsStatusBadge');
      if (statusBadge) {
        statusBadge.innerText = stats.isComplete ? 'Memenuhi Syarat (160 SKP)' : 'Belum Terpenuhi';
        statusBadge.className = `px-2.5 py-0.5 rounded-full text-[10px] font-black border whitespace-nowrap shrink-0 ${stats.isComplete ? 'bg-emerald-50 text-[#16b3ac] border-emerald-200' : 'bg-rose-50 text-rose-700 border-rose-200'}`;
      }

      const batchBtn = document.getElementById('wsHeaderBatchVerifyBtn');
      const batchLbl = document.getElementById('wsHeaderBatchVerifyLabel');
      if (batchBtn) {
        if (CAN_VERIFY_CREDITS && stats.pendingCredits > 0) {
          batchBtn.classList.remove('hidden');
          batchBtn.classList.add('inline-flex');
          if (batchLbl) batchLbl.innerText = `Verifikasi (+${formatNumberID(stats.pendingCredits)} SKP)`;
        } else {
          batchBtn.classList.add('hidden');
          batchBtn.classList.remove('inline-flex');
          if (batchLbl) batchLbl.innerText = 'Verifikasi Pending';
        }
      }

      // Header Compact Score Summary (Target Tahun Berjalan / Target Siklus Penuh saat 160 SKP tuntas)
      setTxt('wsGaugeLabel', stats.isComplete ? 'Capaian 160 SKP' : `Target Thn ke-${stats.currentYear}`);
      setTxt('wsGaugeCredits', `${formatNumberID(stats.achieved)} / ${formatNumberID(stats.isComplete ? stats.target : stats.yearTarget)} SKP`);
      const gaugeCredEl = document.getElementById('wsGaugeCredits');
      if (gaugeCredEl) {
        gaugeCredEl.title = `Total siklus 5 tahun: ${formatNumberID(stats.achieved)} / ${formatNumberID(stats.target)} SKP (${stats.pct}%)`;
      }
      const pctBadgeEl = document.getElementById('wsGaugePctBadge');
      if (pctBadgeEl) {
        pctBadgeEl.innerText = `${stats.yearPct}%`;
        pctBadgeEl.title = `${stats.yearPct}% dari target Tahun ke-${stats.currentYear} (${formatNumberID(stats.yearTarget)} SKP)`;
        pctBadgeEl.className = `px-2.5 py-1 rounded-lg font-mono font-extrabold text-xs tabular-nums border shrink-0 ${stats.isYearComplete ? 'bg-teal-50 text-[#0f766e] border-teal-200' : (stats.yearPct >= 75 ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : (stats.yearPct >= 45 ? 'bg-amber-50 text-amber-800 border-amber-200' : 'bg-rose-50 text-rose-700 border-rose-200'))}`;
      }

      const cachedSummary = workspaceCache[doc.id] || null;
      wsPriorityStep = selectAutoPriorityStep(doc, cachedSummary);
      if (!wsUserPickedStep) {
        wsActiveStep = wsPriorityStep;
      }
      renderWsProcessAndGuide(doc, cachedSummary);
      renderWsStep1ConsentCard(doc, cachedSummary);
      renderWsStep2MissingSummary(cachedSummary);
      renderWsStep3MilestonesMini(doc, cachedSummary);
      renderWsStep4SipWizard(doc, cachedSummary);
      setWorkspaceFocusStep(wsActiveStep, false);

      // LANGKAH 2: Pending badge default before async remote load
      setTxt('wsInlinePendingBadge', stats.pendingCredits > 0 ? `+${formatNumberID(stats.pendingCredits)} SKP` : '0 Berkas');

      // LANGKAH 3: Kekurangan 3 Ranah Tahun Berjalan
      const gapPel = Math.max(0, stats.pelayanan.yearTarget - stats.pelayanan.achieved);
      const gapPemb = Math.max(0, stats.pembelajaran.yearTarget - stats.pembelajaran.achieved);
      const gapPeng = Math.max(0, stats.pengabdian.yearTarget - stats.pengabdian.achieved);
      const gapYearTot = Math.max(0, stats.yearTarget - stats.achieved);

      const domPillsEl = document.getElementById('wsStep2DomainPills');
      if (domPillsEl) {
        const dChips = [
          { label: 'Pembelajaran', ach: stats.pembelajaran.achieved, tgt: stats.pembelajaran.yearTarget, fullTgt: stats.pembelajaran.target },
          { label: 'Pelayanan', ach: stats.pelayanan.achieved, tgt: stats.pelayanan.yearTarget, fullTgt: stats.pelayanan.target },
          { label: 'Pengabdian', ach: stats.pengabdian.achieved, tgt: stats.pengabdian.yearTarget, fullTgt: stats.pengabdian.target },
        ];
        domPillsEl.innerHTML = dChips.map(c => {
          const ok = c.ach >= c.tgt;
          return `<div class="px-2.5 py-2 rounded-lg border ${ok ? 'bg-emerald-50/75 border-emerald-200 text-emerald-800' : 'bg-slate-50 border-slate-200/80 text-slate-700'}"><div class="flex items-center justify-between gap-1"><span class="font-bold truncate">${c.label}</span><span class="text-[9px] text-slate-400 font-mono">5th: ${formatNumberID(c.fullTgt)}</span></div><div class="font-mono font-extrabold text-[11px] mt-0.5 ${ok ? 'text-emerald-700' : 'text-rose-600'}">${formatNumberID(c.ach)} / ${formatNumberID(c.tgt)}</div></div>`;
        }).join('');
      }

      const step2Pill = document.getElementById('wsStep2StatusPill');
      if (step2Pill) {
        step2Pill.innerText = stats.isComplete
          ? '160 SKP Tuntas'
          : (stats.isYearComplete ? `Tuntas Thn ke-${stats.currentYear}` : `Kurang ${formatNumberID(gapYearTot.toFixed(1))} SKP (Thn ${stats.currentYear})`);
        step2Pill.className = `px-2.5 py-0.5 rounded-full text-[10px] font-black border ${stats.isYearComplete ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : 'bg-rose-50 text-rose-700 border-rose-200'}`;
      }
      if (stats.isComplete) {
        setTxt('wsStep2DeficitTitle', 'Seluruh Ranah Memenuhi Syarat Minimum (160 SKP)');
        setTxt('wsStep2DeficitDetail', 'Ranah Pembelajaran, Pelayanan, dan Pengabdian telah memenuhi ambang KMK 1111/2026.');
      } else if (gapPemb <= 0 && gapPel <= 0 && gapPeng <= 0 && gapYearTot <= 0) {
        setTxt('wsStep2DeficitTitle', `Target Tahun ke-${stats.currentYear} (${formatNumberID(stats.yearTarget)} SKP) Tercapai!`);
        setTxt('wsStep2DeficitDetail', `Progres berjalan sesuai ritme tahunan menuju total 160 SKP dalam 5 tahun.`);
      } else {
        const deficits = [];
        if (gapPemb > 0) deficits.push(`Pembelajaran kurang ${formatNumberID(gapPemb.toFixed(1))} SKP`);
        if (gapPel > 0) deficits.push(`Pelayanan kurang ${formatNumberID(gapPel.toFixed(1))} SKP`);
        if (gapPeng > 0) deficits.push(`Pengabdian kurang ${formatNumberID(gapPeng.toFixed(1))} SKP`);
        if (deficits.length === 0 && gapYearTot > 0) deficits.push(`Total akumulasi Tahun ke-${stats.currentYear} kurang ${formatNumberID(gapYearTot.toFixed(1))} SKP`);
        setTxt('wsStep2DeficitTitle', `Kekurangan Target Tahun ke-${stats.currentYear} (${formatNumberID(stats.yearTarget)} SKP)`);
        setTxt('wsStep2DeficitDetail', deficits.join(' • '));
      }
      setTxt('wsStep2KemenkesTime', 'Memuat...');

      // LANGKAH 3: Pengingat WA & Kontak
      setTxt('wsCardPhone', doc.phone || '-');
      setTxt('wsCardEmail', doc.email || '-');
      setTxt('wsStep3LastFollowup', 'Memuat...');
      const waTextarea = document.getElementById('wsQuickWaMessage');
      if (waTextarea) {
        waTextarea.value = buildDefaultWaFollowUpMessage(doc, stats, gapPemb, gapPel, gapPeng);
        waTextarea.scrollTop = 0;
      }
      const otpPillReset = document.getElementById('wsInviteOtpPill');
      if (otpPillReset) otpPillReset.classList.add('hidden');

      // LANGKAH 4: Status & Rekomendasi SIP
      setTxt('wsCardSip', doc.sipNumber || '-');
      setTxt('wsCardSipExp', doc.sipExpiry || '-');
      setTxt('wsStep4SipStage', 'Memuat...');
      const sipStatus = doc.sipStatus || 'AKTIF';
      const sipBadgeEl = document.getElementById('wsStep4SipBadge');
      if (sipBadgeEl) {
        if (sipStatus === 'EXPIRED') {
          sipBadgeEl.innerText = 'SIP Kedaluwarsa';
          sipBadgeEl.className = 'px-2 py-0.5 rounded-full text-[10px] font-black border bg-rose-50 text-rose-700 border-rose-200';
        } else if (sipStatus === 'AKAN_HABIS') {
          sipBadgeEl.innerText = doc.sipDaysLeft !== null && doc.sipDaysLeft !== undefined ? `Sisa ${doc.sipDaysLeft} Hari` : 'Segera Berakhir';
          sipBadgeEl.className = 'px-2 py-0.5 rounded-full text-[10px] font-black border bg-amber-50 text-amber-800 border-amber-200';
        } else {
          sipBadgeEl.innerText = 'SIP Aktif';
          sipBadgeEl.className = 'px-2 py-0.5 rounded-full text-[10px] font-black border bg-emerald-50 text-emerald-700 border-emerald-200';
        }
      }

      loadWorkspaceLazyData(doc.id);
    }

    async function loadWorkspaceLazyData(docId, force = false) {
      if (!docId) return;
      if (!force && workspaceCache[docId]) {
        applyWorkspaceRemoteData(docId, workspaceCache[docId]);
        return;
      }

      const miniEl = document.getElementById('wsMiniTimeline');
      if (miniEl) miniEl.innerHTML = '<div class="text-slate-400 py-3 text-center">Memuat riwayat SKP...</div>';
      const logsEl = document.getElementById('wsAdminLogsList');
      if (logsEl) logsEl.innerHTML = '<div class="text-slate-400 py-3 text-center">Memuat jejak aksi admin...</div>';

      try {
        const res = await fetch(`/doctors/${encodeURIComponent(docId)}/workspace`, {
          headers: { 'Accept': 'application/json' }
        });
        if (!res.ok) throw new Error('HTTP ' + res.status);
        const data = await res.json();
        workspaceCache[docId] = data;
        if (selectedDoctorId === docId) {
          applyWorkspaceRemoteData(docId, data);
        }
      } catch (err) {
        if (selectedDoctorId === docId) {
          if (miniEl) miniEl.innerHTML = '<div class="text-slate-400 py-3 text-center">Klik Lihat Semua untuk memuat riwayat SKP.</div>';
          if (logsEl) logsEl.innerHTML = '<div class="text-slate-400 py-3 text-center">Belum ada log audit admin untuk dokter ini.</div>';
        }
      }
    }

    function applyWorkspaceRemoteData(docId, data) {
      wsCurrentRemoteData = data;
      const doc = (LIVE_DATABASE_DOCTORS || []).find(d => d.id === docId) || null;
      const entries = Array.isArray(data.entries) ? data.entries : [];
      const docs = Array.isArray(data.documents) ? data.documents : [];
      const pendingItems = Array.isArray(data.pending_items) ? data.pending_items : [];
      const adminLogs = Array.isArray(data.admin_logs) ? data.admin_logs : [];
      const sipApp = data.sip_application || null;
      const missingDocs = data.missing_docs || { hasMissing: false, missingCount: 0, items: [] };
      const consent = data.kemenkes_consent || null;
      const hasActiveConsent = !!data.has_active_consent;

      if (doc && (data.doctor_meta || data.period)) {
        const targets = [doc];
        const filteredMatch = (currentFilteredDoctors || []).find(d => d.id === docId);
        if (filteredMatch && filteredMatch !== doc) targets.push(filteredMatch);

        targets.forEach((t) => {
          if (data.doctor_meta) {
            if (data.doctor_meta.assigned_pic_name) t.assignedTo = data.doctor_meta.assigned_pic_name;
            if (data.doctor_meta.assigned_pic_id !== undefined) t.assignedPicId = data.doctor_meta.assigned_pic_id;
            if (data.doctor_meta.pending_credits !== undefined) t.pendingCredits = Number(data.doctor_meta.pending_credits || 0);
            if (data.doctor_meta.str_number) t.strNumber = data.doctor_meta.str_number;
            if (data.doctor_meta.sip_number) t.sipNumber = data.doctor_meta.sip_number;
            if (data.doctor_meta.status) {
              t.rawStatus = data.doctor_meta.status;
              t.status = String(data.doctor_meta.status).toUpperCase() === 'COMPLETE' ? 'Complete' : 'Incomplete';
            }
          }
          if (data.period) {
            if (data.period.achieved_total_credits !== undefined) {
              t.achievedCredits = Number(data.period.achieved_total_credits || 0);
              t.q4Credits = t.achievedCredits;
            }
            if (data.period.achieved_pelayanan_credits !== undefined) {
              t.pelayananCredits = Number(data.period.achieved_pelayanan_credits || 0);
            }
            if (data.period.achieved_pengabdian_credits !== undefined) {
              t.pengabdianCredits = Number(data.period.achieved_pengabdian_credits || 0);
            }
            if (data.period.achieved_pembelajaran_credits !== undefined) {
              t.pembelajaranCredits = Number(data.period.achieved_pembelajaran_credits || 0);
            }
          }
        });

        const picEl = document.getElementById('wsMetaPic');
        if (picEl && doc.assignedTo) picEl.innerText = doc.assignedTo;
        const cardPicEl = document.getElementById('wsCardPicName');
        if (cardPicEl && doc.assignedTo) cardPicEl.innerText = doc.assignedTo;
        const strEl = document.getElementById('wsStep1StrNumber');
        if (strEl && doc.strNumber) strEl.innerText = doc.strNumber;

        // Segarkan angka kredit, persentase, status & tombol Verifikasi di header workspace
        const refreshedStats = calculateDoctorStats(doc);
        const statusBadgeEl = document.getElementById('wsStatusBadge');
        if (statusBadgeEl) {
          statusBadgeEl.innerText = refreshedStats.isComplete ? 'Memenuhi Syarat (160 SKP)' : 'Belum Terpenuhi';
          statusBadgeEl.className = `px-2.5 py-0.5 rounded-full text-[10px] font-black border whitespace-nowrap shrink-0 ${refreshedStats.isComplete ? 'bg-emerald-50 text-[#16b3ac] border-emerald-200' : 'bg-rose-50 text-rose-700 border-rose-200'}`;
        }
        const batchBtnEl = document.getElementById('wsHeaderBatchVerifyBtn');
        const batchLblEl = document.getElementById('wsHeaderBatchVerifyLabel');
        if (batchBtnEl) {
          if (CAN_VERIFY_CREDITS && refreshedStats.pendingCredits > 0) {
            batchBtnEl.classList.remove('hidden');
            batchBtnEl.classList.add('inline-flex');
            if (batchLblEl) batchLblEl.innerText = `Verifikasi (+${formatNumberID(refreshedStats.pendingCredits)} SKP)`;
          } else {
            batchBtnEl.classList.add('hidden');
            batchBtnEl.classList.remove('inline-flex');
            if (batchLblEl) batchLblEl.innerText = 'Verifikasi Pending';
          }
        }
        const gaugeLabelEl = document.getElementById('wsGaugeLabel');
        if (gaugeLabelEl) gaugeLabelEl.innerText = refreshedStats.isComplete ? 'Capaian 160 SKP' : `Target Thn ke-${refreshedStats.currentYear}`;
        const gaugeCredEl = document.getElementById('wsGaugeCredits');
        if (gaugeCredEl) {
          gaugeCredEl.innerText = `${formatNumberID(refreshedStats.achieved)} / ${formatNumberID(refreshedStats.isComplete ? refreshedStats.target : refreshedStats.yearTarget)} SKP`;
          gaugeCredEl.title = `Total siklus 5 tahun: ${formatNumberID(refreshedStats.achieved)} / ${formatNumberID(refreshedStats.target)} SKP (${refreshedStats.pct}%)`;
        }
        const pctBadgeEl = document.getElementById('wsGaugePctBadge');
        if (pctBadgeEl) {
          pctBadgeEl.innerText = `${refreshedStats.yearPct}%`;
          pctBadgeEl.title = `${refreshedStats.yearPct}% dari target Tahun ke-${refreshedStats.currentYear} (${formatNumberID(refreshedStats.yearTarget)} SKP)`;
          pctBadgeEl.className = `px-2.5 py-1 rounded-lg font-mono font-extrabold text-xs tabular-nums border shrink-0 ${refreshedStats.isYearComplete ? 'bg-teal-50 text-[#0f766e] border-teal-200' : (refreshedStats.yearPct >= 75 ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : (refreshedStats.yearPct >= 45 ? 'bg-amber-50 text-amber-800 border-amber-200' : 'bg-rose-50 text-rose-700 border-rose-200'))}`;
        }
        const pendingBadgeEl = document.getElementById('wsInlinePendingBadge');
        if (pendingBadgeEl) pendingBadgeEl.innerText = refreshedStats.pendingCredits > 0 ? `+${formatNumberID(refreshedStats.pendingCredits)} SKP` : '0 Berkas';
        const domPillsEl = document.getElementById('wsStep2DomainPills');
        if (domPillsEl) {
          const dChips = [
            { label: 'Pembelajaran', ach: refreshedStats.pembelajaran.achieved, tgt: refreshedStats.pembelajaran.yearTarget, fullTgt: refreshedStats.pembelajaran.target },
            { label: 'Pelayanan', ach: refreshedStats.pelayanan.achieved, tgt: refreshedStats.pelayanan.yearTarget, fullTgt: refreshedStats.pelayanan.target },
            { label: 'Pengabdian', ach: refreshedStats.pengabdian.achieved, tgt: refreshedStats.pengabdian.yearTarget, fullTgt: refreshedStats.pengabdian.target },
          ];
          domPillsEl.innerHTML = dChips.map(c => {
            const ok = c.ach >= c.tgt;
            return `<div class="px-2.5 py-2 rounded-lg border ${ok ? 'bg-emerald-50/75 border-emerald-200 text-emerald-800' : 'bg-slate-50 border-slate-200/80 text-slate-700'}"><div class="flex items-center justify-between gap-1"><span class="font-bold truncate">${c.label}</span><span class="text-[9px] text-slate-400 font-mono">5th: ${formatNumberID(c.fullTgt)}</span></div><div class="font-mono font-extrabold text-[11px] mt-0.5 ${ok ? 'text-emerald-700' : 'text-rose-600'}">${formatNumberID(c.ach)} / ${formatNumberID(c.tgt)}</div></div>`;
          }).join('');
        }
      }

      wsPriorityStep = selectAutoPriorityStep(doc, data);
      if (!wsUserPickedStep) {
        wsActiveStep = wsPriorityStep;
      }
      renderWsProcessAndGuide(doc, data);
      renderWsStep1ConsentCard(doc, data);
      renderWsStep2MissingSummary(data);
      renderWsStep3MilestonesMini(doc, data);
      renderWsStep4SipWizard(doc, data);
      setWorkspaceFocusStep(wsActiveStep, false);

      // Header Consent Badge & Quick Preview Button + Batch Verify Button
      const headerConsentBadge = document.getElementById('wsHeaderConsentBadge');
      const headerConsentBtn = document.getElementById('wsHeaderConsentPreviewBtn');
      if (headerConsentBadge) {
        if (hasActiveConsent && consent) {
          const verStat = String(consent.admin_verification_status || 'PENDING_REVIEW').toUpperCase();
          headerConsentBadge.innerText = verStat === 'VERIFIED' ? 'TTD Kemenkes Terverifikasi' : (verStat === 'REVISION_REQUIRED' ? 'TTD Perlu Revisi' : 'TTD Aktif • Tinjau');
          headerConsentBadge.className = `px-2.5 py-0.5 rounded-full text-[10px] font-bold border whitespace-nowrap shrink-0 ${verStat === 'VERIFIED' ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : (verStat === 'REVISION_REQUIRED' ? 'bg-rose-50 text-rose-700 border-rose-200' : 'bg-teal-50 text-[#0f766e] border-teal-200')}`;
        } else {
          headerConsentBadge.innerText = 'Belum TTD Akses';
          headerConsentBadge.className = 'px-2.5 py-0.5 rounded-full text-[10px] font-bold border whitespace-nowrap shrink-0 bg-amber-50 text-amber-800 border-amber-200';
        }
      }
      if (headerConsentBtn) {
        if (consent && consent.signature_data_url) {
          headerConsentBtn.classList.remove('hidden');
        } else {
          headerConsentBtn.classList.add('hidden');
        }
      }
      const batchBtn = document.getElementById('wsHeaderBatchVerifyBtn');
      const batchLbl = document.getElementById('wsHeaderBatchVerifyLabel');
      const pendingCreditTotal = pendingItems.reduce((acc, it) => acc + Number(it.credit || 0), 0);
      if (batchBtn) {
        if (CAN_VERIFY_CREDITS && pendingCreditTotal > 0) {
          batchBtn.classList.remove('hidden');
          batchBtn.classList.add('inline-flex');
          if (batchLbl) batchLbl.innerText = `Verifikasi (+${formatNumberID(pendingCreditTotal)} SKP)`;
        } else {
          batchBtn.classList.add('hidden');
          batchBtn.classList.remove('inline-flex');
          if (batchLbl) batchLbl.innerText = 'Verifikasi Pending';
        }
      }

      // Step 1: Inline Verification Queue
      const pendingBox = document.getElementById('wsInlinePendingBox');
      const pendingEmpty = document.getElementById('wsInlinePendingEmpty');
      const pendingList = document.getElementById('wsInlinePendingList');
      const pendingBadge = document.getElementById('wsInlinePendingBadge');
      if (pendingBadge) {
        pendingBadge.innerText = `${pendingItems.length} Berkas`;
      }
      if (pendingBox && pendingList) {
        if (pendingItems.length > 0 && CAN_APPROVE_PENDING) {
          if (pendingEmpty) pendingEmpty.classList.add('hidden');
          pendingBox.classList.remove('hidden');
          pendingList.innerHTML = pendingItems.map(item => `
            <div class="p-2.5 rounded-xl bg-amber-50/75 border border-amber-200/80 text-[11px] space-y-1.5">
              <div class="flex items-start justify-between gap-2">
                <div class="min-w-0">
                  <div class="font-bold text-slate-900 truncate">${escapeHtml(item.file_name)}</div>
                  <div class="text-[10px] text-slate-500">${escapeHtml(formatDomainLabel(item.domain))} &bull; <span class="font-mono font-bold text-[#16b3ac]">+${formatNumberID(item.credit)} SKP</span></div>
                </div>
                <div class="flex items-center gap-2 shrink-0">
                  <button type="button" data-file-name="${escapeHtml(item.file_name)}" data-domain="${escapeHtml(formatDomainLabel(item.domain))}" data-drive-url="${escapeHtml(item.drive_url || '')}" data-credit="${Number(item.credit || 0)}" onclick="openWsDocPreviewModal(this.dataset.fileName, this.dataset.domain, this.dataset.driveUrl, Number(this.dataset.credit || 0))" class="text-[10px] font-bold text-slate-700 hover:underline cursor-pointer">Pratinjau</button>
                  ${item.drive_url ? `<a href="${escapeHtml(item.drive_url)}" target="_blank" rel="noopener noreferrer" class="text-[10px] font-bold text-[#16b3ac] hover:underline">G-Drive &rarr;</a>` : ''}
                </div>
              </div>
              <div class="flex items-center gap-1.5">
                <input id="verifyCredit-${escapeHtml(item.doc_id)}" type="number" step="0.5" min="0" max="160" value="${Number(item.credit || 0)}" title="Tetapkan / koreksi nilai kredit SKP" class="w-16 px-2 py-1 rounded-lg bg-white border border-amber-300 text-[10px] font-mono font-bold text-slate-900 shrink-0 focus:outline-none focus:ring-1 focus:ring-[#16b3ac]" />
                <button type="button" onclick="handleInlineDocVerify('${escapeHtml(docId)}', '${escapeHtml(item.doc_id)}', 'DONE')"
                  class="flex-1 py-1 px-2 rounded-lg bg-[#16b3ac] hover:bg-[#129993] text-white text-[10px] font-extrabold transition cursor-pointer">
                  &check; Sahkan
                </button>
                <button type="button" onclick="handleInlineDocVerify('${escapeHtml(docId)}', '${escapeHtml(item.doc_id)}', 'REJECTED')"
                  class="py-1 px-2.5 rounded-lg bg-white hover:bg-rose-50 text-rose-700 border border-rose-200 text-[10px] font-bold transition cursor-pointer">
                  Tolak
                </button>
              </div>
            </div>
          `).join('');
        } else {
          pendingBox.classList.add('hidden');
          pendingList.innerHTML = '';
          if (pendingEmpty) pendingEmpty.classList.remove('hidden');
        }
      }

      // Step 2: Kemenkes Sync Timestamp & Missing Docs hint
      const kemenkesEl = document.getElementById('wsStep2KemenkesTime');
      if (kemenkesEl) {
        kemenkesEl.innerText = data.last_kemenkes_check || 'Belum pernah diperiksa';
      }

      // Step 3: Last WA Follow-up
      const followUpEl = document.getElementById('wsStep3LastFollowup');
      if (followUpEl) {
        followUpEl.innerText = data.last_followup
          ? `Terkirim: ${data.last_followup.date}`
          : 'Belum pernah dikirim';
      }

      // Step 4: SIP Pipeline Stage
      const sipStageEl = document.getElementById('wsStep4SipStage');
      if (sipStageEl) {
        sipStageEl.innerText = sipApp
          ? `${sipApp.code} • ${sipApp.stage} (${sipApp.updated_at})`
          : 'Belum ada pengajuan';
      }

      // Bottom Left: Catatan Kegiatan SKP Terbaru
      const miniEl = document.getElementById('wsMiniTimeline');
      if (miniEl) {
        miniEl.innerHTML = entries.length === 0
          ? '<div class="text-slate-500 py-3 text-center">Belum ada catatan kegiatan SKP.</div>'
          : entries.slice(0, 4).map(e => `
              <div class="ws-soft-well px-3 py-2 flex items-center justify-between gap-2">
                <div class="min-w-0">
                  <div class="font-bold text-slate-800 truncate">${escapeHtml(e.title)}</div>
                  <div class="text-[11px] text-slate-500 mt-0.5">${escapeHtml(formatDomainLabel(e.domain))} &bull; ${escapeHtml(e.date)} &bull; ${escapeHtml(formatEntryStatusLabel(e.status))}</div>
                </div>
                <span class="font-mono font-bold tabular-nums ${e.status === 'DONE' ? 'text-[#0f766e]' : 'text-amber-700'} shrink-0">+${formatNumberID(e.credit)} SKP</span>
              </div>
            `).join('');
      }

      // Bottom Right: Riwayat Tindakan Pengelola
      const logsEl = document.getElementById('wsAdminLogsList');
      if (logsEl) {
        logsEl.innerHTML = adminLogs.length === 0
          ? '<div class="text-slate-500 py-3 text-center">Belum ada catatan tindakan pengelola untuk anggota ini.</div>'
          : adminLogs.map(log => `
              <div class="ws-soft-well px-3 py-2 flex items-start justify-between gap-2">
                <div class="min-w-0">
                  <div class="font-bold text-slate-800 leading-snug">${escapeHtml(log.action)}</div>
                  <div class="text-[11px] text-slate-500 mt-0.5">Oleh: ${escapeHtml(log.actor)}</div>
                </div>
                <span class="text-[10px] font-mono tabular-nums text-slate-500 whitespace-nowrap shrink-0 pt-0.5">${escapeHtml(log.date)}</span>
              </div>
            `).join('');
      }

      const modalAll = document.getElementById('wsAllDocsLogbookModal');
      if (modalAll && !modalAll.classList.contains('hidden')) {
        renderWsAllDocsModalBody();
      }
    }

    function toggleDesktopAdvancedFilters() {
      const drawer = document.getElementById('doctorsFilterDrawer');
      const btn = document.getElementById('btnToggleDesktopFilters');
      if (!drawer) return;
      const isHidden = drawer.classList.contains('hidden');
      if (isHidden) {
        drawer.classList.remove('hidden');
        drawer.classList.add('grid', 'grid-cols-1', 'sm:grid-cols-2', 'lg:grid-cols-4', 'gap-2.5', 'col-span-full', 'pt-2.5', 'border-t', 'border-slate-200/60');
        if (btn) btn.classList.add('border-[#16b3ac]', 'bg-teal-50/70', 'text-[#0f766e]');
        if (window.jQuery) $(window).trigger('resize');
      } else {
        drawer.classList.add('hidden');
        drawer.classList.remove('grid', 'grid-cols-1', 'sm:grid-cols-2', 'lg:grid-cols-4', 'gap-2.5', 'pt-2.5', 'border-t', 'border-slate-200/60');
        if (btn) btn.classList.remove('border-[#16b3ac]', 'bg-teal-50/70', 'text-[#0f766e]');
      }
    }

    function switchWsMiniFeed(feed) {
      const logsEl = document.getElementById('wsAdminLogsList');
      const eventsEl = document.getElementById('wsMiniTimeline');
      const btnLogs = document.getElementById('wsFeedTabBtn-logs');
      const btnEvents = document.getElementById('wsFeedTabBtn-events');
      const viewAllBtn = document.getElementById('wsMiniFeedViewAllBtn');
      const showLogs = feed !== 'events';
      if (logsEl) logsEl.classList.toggle('hidden', !showLogs);
      if (eventsEl) eventsEl.classList.toggle('hidden', showLogs);
      if (viewAllBtn) viewAllBtn.classList.toggle('hidden', showLogs);
      if (btnLogs) btnLogs.className = showLogs ? 'px-1.5 py-2 border-b-2 border-[#16b3ac] text-[#0f766e] font-extrabold cursor-pointer whitespace-nowrap' : 'px-1.5 py-2 border-b-2 border-transparent text-slate-500 hover:text-slate-800 font-semibold cursor-pointer whitespace-nowrap';
      if (btnEvents) btnEvents.className = !showLogs ? 'px-1.5 py-2 border-b-2 border-[#16b3ac] text-[#0f766e] font-extrabold cursor-pointer whitespace-nowrap' : 'px-1.5 py-2 border-b-2 border-transparent text-slate-500 hover:text-slate-800 font-semibold cursor-pointer whitespace-nowrap';
    }

    function selectAutoPriorityStep(doc, data) {
      if (!doc) return 1;
      const stats = calculateDoctorStats(doc);
      if (!data) {
        return stats.isComplete ? 4 : 1;
      }
      const consent = data.kemenkes_consent || null;
      const hasActiveConsent = !!data.has_active_consent;
      const consentVerifStatus = String((consent && consent.admin_verification_status) || 'PENDING_REVIEW').toUpperCase();
      const consentVerified = hasActiveConsent && consentVerifStatus === 'VERIFIED';
      const pendingItems = Array.isArray(data.pending_items) ? data.pending_items : [];
      const missingDocs = data.missing_docs || { hasMissing: false, missingCount: 0, items: [] };

      if (!consentVerified) return 1;
      if (pendingItems.length > 0 || missingDocs.hasMissing) return 2;
      if (!stats.isComplete) return 3;
      return 4;
    }

    function setWorkspaceFocusStep(stepNum, manual = true) {
      const target = [1, 2, 3, 4].includes(Number(stepNum)) ? Number(stepNum) : 1;
      wsActiveStep = target;
      if (manual) {
        wsUserPickedStep = true;
      }

      [1, 2, 3, 4].forEach(n => {
        const canvas = document.getElementById(`wsStepCanvas-${n}`);
        if (canvas) {
          canvas.classList.toggle('hidden', n !== target);
        }
      });

      const tiles = document.querySelectorAll('#wsProcessSteps .ws-step-tile');
      tiles.forEach(tile => {
        const tileStep = Number(tile.getAttribute('data-step') || 0);
        const isSelected = tileStep === target;
        tile.classList.toggle('ring-2', isSelected);
        tile.classList.toggle('ring-[#16b3ac]', isSelected);
        tile.classList.toggle('shadow-sm', isSelected);
        tile.classList.toggle('border-[#16b3ac]', isSelected);
        tile.setAttribute('aria-current', isSelected ? 'step' : 'false');
        const activeTag = tile.querySelector('.ws-step-active-tag');
        if (activeTag) {
          activeTag.classList.toggle('hidden', !isSelected);
        }
      });
    }

    function focusWsStepCard(cardId) {
      if (cardId === 'wsCardStep2' || cardId === 'wsStepCanvas-2') {
        setWorkspaceFocusStep(2, true);
      } else if (cardId === 'wsCardStep3' || cardId === 'wsStepCanvas-3') {
        setWorkspaceFocusStep(3, true);
      } else if (cardId === 'wsCardStep4' || cardId === 'wsStepCanvas-4') {
        setWorkspaceFocusStep(4, true);
      } else {
        setWorkspaceFocusStep(1, true);
      }
    }

    function renderWsStep1ConsentCard(doc, data) {
      const badgeEl = document.getElementById('wsStep1BadgePill');
      const boxEl = document.getElementById('wsStep1FullConsentBox');
      if (!doc || !boxEl) return;

      if (!data) {
        if (badgeEl) {
          badgeEl.innerText = 'Memuat...';
          badgeEl.className = 'px-2.5 py-0.5 rounded-full text-[10px] font-bold border shrink-0 bg-slate-100 text-slate-600 border-slate-200';
        }
        boxEl.innerHTML = '<div class="text-slate-500 text-center py-3">Memuat status surat pernyataan akses Kemenkes...</div>';
        return;
      }

      const consent = data.kemenkes_consent || null;
      const hasActiveConsent = !!data.has_active_consent;
      const verStatus = String((consent && consent.admin_verification_status) || 'PENDING_REVIEW').toUpperCase();

      if (badgeEl) {
        if (hasActiveConsent && verStatus === 'VERIFIED') {
          badgeEl.innerText = 'Terverifikasi Admin';
          badgeEl.className = 'px-2.5 py-0.5 rounded-full text-[10px] font-extrabold border shrink-0 bg-emerald-50 text-emerald-700 border-emerald-200';
        } else if (hasActiveConsent && verStatus === 'REVISION_REQUIRED') {
          badgeEl.innerText = 'Perlu Perbaikan Dokter';
          badgeEl.className = 'px-2.5 py-0.5 rounded-full text-[10px] font-extrabold border shrink-0 bg-rose-50 text-rose-700 border-rose-200';
        } else if (hasActiveConsent) {
          badgeEl.innerText = 'Sudah TTD • Perlu Tinjau';
          badgeEl.className = 'px-2.5 py-0.5 rounded-full text-[10px] font-extrabold border shrink-0 bg-teal-50 text-[#0f766e] border-teal-200';
        } else {
          badgeEl.innerText = 'Belum TTD Dokter';
          badgeEl.className = 'px-2.5 py-0.5 rounded-full text-[10px] font-extrabold border shrink-0 bg-amber-50 text-amber-800 border-amber-200';
        }
      }

      if (!consent) {
        boxEl.className = 'p-4 rounded-2xl bg-amber-50/75 border border-amber-200/80 space-y-3 text-xs';
        boxEl.innerHTML = `
          <div class="flex items-start gap-2.5">
            <span class="material-symbols-outlined text-amber-700 text-lg shrink-0 mt-0.5">draw</span>
            <div class="space-y-1 min-w-0">
              <div class="font-extrabold text-slate-900">Dokter belum menandatangani Surat Izin Akses ID Kemenkes</div>
              <p class="text-[11px] text-slate-600 leading-relaxed">Buat tautan khusus &amp; kode OTP 6 digit untuk dikirim ke WhatsApp dokter agar dapat mengisi tanda tangan persetujuan secara daring.</p>
            </div>
          </div>
          <div class="flex items-center gap-2 flex-wrap pt-1">
            ${CAN_SEND_CONSENT_INVITE ? `
              <button type="button" id="wsBtnSendConsentInvite" onclick="sendConsentInviteFromWorkspace()" class="h-8 px-3.5 rounded-xl bg-[#0f766e] hover:bg-[#16b3ac] text-white text-[11px] font-extrabold inline-flex items-center gap-1.5 transition cursor-pointer rbac-operational">
                <span class="material-symbols-outlined text-sm">chat</span>
                <span>Buat Tautan &amp; OTP TTD WA</span>
              </button>` : ''}
            <button type="button" onclick="openDirectWhatsAppChat()" class="h-8 px-3 rounded-xl bg-white hover:bg-slate-50 text-slate-700 border border-slate-200 text-[11px] font-bold inline-flex items-center gap-1 cursor-pointer">
              <span>${(WA_GATEWAY_CONFIGURED && IS_OPERATIONAL_ADMIN) ? 'Kirim Pesan WA' : 'Buka WhatsApp &rarr;'}</span>
            </button>
          </div>
        `;
        return;
      }

      const cardTone = verStatus === 'VERIFIED'
        ? 'bg-emerald-50/65 border-emerald-200/80'
        : (verStatus === 'REVISION_REQUIRED' ? 'bg-rose-50/65 border-rose-200/80' : 'bg-teal-50/60 border-teal-200/80');
      const kemenkesIdVal = consent.kemenkes_membership_id || consent.kemenkes_id_number || '-';
      const consentVerified = hasActiveConsent && verStatus === 'VERIFIED';
      const isSipExpired = String(doc.sipStatus || '').toUpperCase() === 'EXPIRED';
      const showResendInviteBtn = CAN_SEND_CONSENT_INVITE && (!consentVerified || isSipExpired);

      boxEl.className = `p-4 rounded-2xl border space-y-3 text-xs ${cardTone}`;
      boxEl.innerHTML = `
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5">
          <div class="bg-white/85 rounded-xl px-3 py-2 border border-slate-200/70">
            <span class="text-[10px] text-slate-500 block">Nomor Surat</span>
            <strong class="font-mono text-slate-900 break-all">${escapeHtml(consent.letter_number || '-')}</strong>
          </div>
          <div class="bg-white/85 rounded-xl px-3 py-2 border border-slate-200/70">
            <span class="text-[10px] text-slate-500 block">ID Kepesertaan Kemenkes</span>
            <strong class="font-mono text-slate-900 break-all">${escapeHtml(kemenkesIdVal)}</strong>
          </div>
          <div class="bg-white/85 rounded-xl px-3 py-2 border border-slate-200/70">
            <span class="text-[10px] text-slate-500 block">Masa Berlaku Surat</span>
            <strong class="font-mono text-slate-900">${escapeHtml(consent.valid_until || '-')}</strong>
          </div>
        </div>
        ${consent.admin_verified_by_name ? `
          <div class="px-3 py-2 rounded-xl bg-white/80 border border-slate-200/70 text-[11px] text-slate-700">
            Diperiksa oleh: <strong>${escapeHtml(consent.admin_verified_by_name)}</strong>${consent.admin_verification_notes ? ` &bull; Catatan: <em>${escapeHtml(consent.admin_verification_notes)}</em>` : ''}
          </div>` : ''}
        <div class="flex items-center gap-2 flex-wrap">
          ${consent.signature_data_url ? `
            <button type="button" onclick="openWsConsentPreviewModal()" class="h-8 px-3.5 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-[11px] font-extrabold inline-flex items-center gap-1.5 transition cursor-pointer">
              <span class="material-symbols-outlined text-sm">picture_as_pdf</span>
              <span>${(!consentVerified && CAN_VERIFY_CONSENT) ? 'Pratinjau & Verifikasi PDF' : 'Pratinjau PDF Surat'}</span>
            </button>` : ''}
          ${showResendInviteBtn ? `
            <button type="button" id="wsBtnSendConsentInvite" onclick="sendConsentInviteFromWorkspace()" class="h-8 px-3 rounded-xl bg-white hover:bg-teal-50 text-[#0f766e] border border-teal-200/90 text-[11px] font-bold inline-flex items-center gap-1.5 transition cursor-pointer rbac-operational">
              <span class="material-symbols-outlined text-sm">chat</span>
              <span>${hasActiveConsent ? 'Kirim Ulang Tautan TTD WA' : 'Buat Tautan & OTP TTD WA'}</span>
            </button>` : ''}
        </div>
      `;
    }

    function renderWsStep2MissingSummary(data) {
      const boxEl = document.getElementById('wsStep2MissingSummaryBox');
      if (!boxEl) return;
      if (!data) {
        boxEl.className = 'ws-soft-well p-3 text-[11px] text-slate-500';
        boxEl.innerText = 'Memuat deteksi kelengkapan dokumen...';
        return;
      }

      const det = data.missing_docs || { hasMissing: false, missingCount: 0, items: [] };
      const items = Array.isArray(det.items) ? det.items : [];
      if (!det.hasMissing && items.length === 0) {
        boxEl.className = 'p-3 rounded-xl bg-emerald-50/75 border border-emerald-200/80 flex items-center justify-between gap-2 text-[11px] text-emerald-900';
        boxEl.innerHTML = `
          <div class="flex items-center gap-2">
            <span class="material-symbols-outlined text-[#16b3ac] text-base shrink-0">check_circle</span>
            <span class="font-bold">Seluruh dokumen wajib KMK 1111/2026 lengkap.</span>
          </div>
          <span class="text-[10px] font-bold text-emerald-700 shrink-0">Siap Lanjut</span>
        `;
        return;
      }

      boxEl.className = 'p-3 rounded-xl bg-amber-50/70 border border-amber-200/80 space-y-2 text-[11px]';
      boxEl.innerHTML = `
        <div class="font-bold text-amber-900">${escapeHtml(det.summary || `${items.length} dokumen atau target ranah belum lengkap.`)}</div>
        <div class="space-y-1.5">
          ${items.map(it => `
            <div class="flex items-start sm:items-center justify-between gap-2 bg-white/90 px-2.5 py-2 rounded-lg border border-amber-200/70">
              <div class="min-w-0">
                <div class="flex items-center gap-1.5 flex-wrap">
                  <span class="font-mono text-[10px] font-bold text-slate-500">${escapeHtml(it.code || '')}</span>
                  <span class="font-bold text-slate-900">${escapeHtml(it.name || '-')}</span>
                </div>
                ${it.reason ? `<div class="text-[10px] text-slate-500 mt-0.5 leading-snug">${escapeHtml(it.reason)}</div>` : ''}
              </div>
              ${CAN_UPLOAD_WORKSPACE_DOC ? `
                <button type="button" data-domain="${escapeHtml(it.domain || 'Pembelajaran')}" data-name="${escapeHtml(it.name || '')}" data-code="${escapeHtml(it.code || '')}" onclick="openQuickUploadModal(this.dataset.domain, this.dataset.name, this.dataset.code)" class="px-2.5 py-1 rounded-lg bg-[#0f766e] hover:bg-[#16b3ac] text-white text-[10px] font-bold shrink-0 cursor-pointer">
                  Unggah
                </button>` : ''}
            </div>
          `).join('')}
        </div>
      `;
    }

    function renderWsStep3MilestonesMini(doc, data) {
      const stripEl = document.getElementById('wsStep3YearMiniStrip');
      const sumEl = document.getElementById('wsStep3ProrataSummary');
      if (!doc || !stripEl) return;

      const ms = (data && data.milestone_tracker) || null;
      if (!ms || !Array.isArray(ms.years)) {
        if (sumEl) sumEl.innerText = `${doc.currentYearLabel || 'Siklus 5 Tahun'}`;
        stripEl.innerHTML = '<div class="col-span-full text-slate-400 py-1">Menghitung ritme tahunan...</div>';
        return;
      }

      if (sumEl) {
        const okPace = Number(ms.achieved_total || 0) >= Number(ms.prorated_target || 0);
        sumEl.innerHTML = `Prorata Thn-${ms.current_year}: <strong class="text-slate-800">${formatNumberID(ms.prorated_target)}</strong> &bull; Capaian: <strong class="${okPace ? 'text-emerald-700' : 'text-rose-600'}">${formatNumberID(ms.achieved_total)} SKP</strong>`;
      }

      stripEl.innerHTML = ms.years.map(yr => {
        const tone = yr.is_complete
          ? 'bg-emerald-50 border-emerald-200 text-emerald-800'
          : (yr.is_current ? 'bg-teal-50 border-[#16b3ac] text-[#0f766e]' : 'bg-slate-50 border-slate-200/80 text-slate-600');
        return `
          <div class="px-2 py-1.5 rounded-lg border ${tone} space-y-0.5">
            <div class="flex items-center justify-between gap-1 font-bold">
              <span>Thn ${yr.year_num}</span>
              <span class="font-mono">${Number(yr.progress_pct || 0)}%</span>
            </div>
            <div class="text-[9px] font-mono opacity-85">Target ${formatNumberID(yr.target_cumulative)} SKP</div>
          </div>
        `;
      }).join('');
    }

    function renderWsStep4SipWizard(doc, data) {
      const barEl = document.getElementById('wsStep4SipWizardBar');
      const actionEl = document.getElementById('wsStep4SipActionBox');
      if (!doc || !barEl || !actionEl) return;

      const stats = calculateDoctorStats(doc);
      const sipApp = (data && data.sip_application) ? data.sip_application : null;
      const stageList = [
        { key: 'PENGAJUAN', num: 1, label: 'Pengajuan' },
        { key: 'CEK_SKP_BERKAS', num: 2, label: 'Cek SKP & Berkas' },
        { key: 'REKOMENDASI_POGI', num: 3, label: 'Rekomendasi POGI' },
        { key: 'PROSES_DINKES_PTSP', num: 4, label: 'Dinkes / PTSP' },
        { key: 'SIP_TERBIT', num: 5, label: 'SIP Terbit' },
      ];

      const currentStageKey = sipApp ? String(sipApp.stage || 'PENGAJUAN').toUpperCase() : null;
      const currentIdx = currentStageKey ? stageList.findIndex(s => s.key === currentStageKey) : -1;
      const isRevision = currentStageKey === 'REVISI_DITOLAK';
      const isCancelled = currentStageKey === 'DIBATALKAN';

      barEl.innerHTML = stageList.map((st, idx) => {
        const done = !isRevision && !isCancelled && (currentIdx > idx || (currentStageKey === 'SIP_TERBIT' && idx === 4));
        const active = !isRevision && !isCancelled && (currentIdx === idx && currentStageKey !== 'SIP_TERBIT');
        const tone = done
          ? 'bg-emerald-50 border-emerald-200 text-emerald-900'
          : (active ? 'bg-teal-50 border-[#16b3ac] ring-1 ring-[#16b3ac]/35 text-[#0f766e]' : 'bg-slate-50 border-slate-200/80 text-slate-500');
        const pillCls = done ? 'bg-emerald-600 text-white' : (active ? 'bg-[#0f766e] text-white' : 'bg-slate-200 text-slate-700');
        return `
          <div class="px-2.5 py-2 rounded-xl border ${tone} flex items-center gap-2 min-w-0">
            <span class="w-4 h-4 rounded-full text-[9px] font-black flex items-center justify-center shrink-0 ${pillCls}">${done ? '✓' : st.num}</span>
            <span class="font-bold text-[10px] leading-tight truncate">${st.label}</span>
          </div>
        `;
      }).join('');

      if (!data) {
        actionEl.innerHTML = '<div class="text-slate-500 text-center py-2">Memuat status pengajuan SIP...</div>';
        return;
      }

      const additionalSips = Array.isArray(data.additional_sips) ? data.additional_sips : [];
      const totalSipCount = (doc.sipNumber && doc.sipNumber !== '-' ? 1 : 0) + additionalSips.length;
      const multiSipHtml = `
        <div class="p-3 rounded-xl bg-white border border-slate-200/80 space-y-2 text-[11px]">
          <div class="flex items-center justify-between gap-2 flex-wrap">
            <span class="font-extrabold text-slate-800">Daftar Tempat Praktik &amp; SIP Aktif (${totalSipCount}/3 Maks. PP 28/2024)</span>
            ${CAN_CREATE_SIP && additionalSips.length < 2 ? `<button type="button" onclick="toggleWsAddPracticeSipForm()" class="text-[11px] font-bold text-[#0f766e] hover:underline cursor-pointer">+ Tambah SIP-${additionalSips.length + 2}</button>` : ''}
          </div>
          <div class="space-y-1.5">
            <div class="px-2.5 py-1.5 rounded-lg bg-slate-50 border border-slate-200/70 flex items-center justify-between gap-2">
              <div class="min-w-0 truncate"><strong class="text-slate-800">SIP-1 (Utama):</strong> ${escapeHtml(doc.hospital || '-')}</div>
              <span class="font-mono text-[10px] font-bold text-slate-700 shrink-0">${escapeHtml(doc.sipNumber || '-')} (${escapeHtml(doc.sipExpiry || '-')})</span>
            </div>
            ${additionalSips.map((s, idx) => `
              <div class="px-2.5 py-1.5 rounded-lg bg-teal-50/50 border border-teal-200/60 flex items-center justify-between gap-2">
                <div class="min-w-0 truncate"><strong class="text-[#0f766e]">SIP-${idx + 2}:</strong> ${escapeHtml(s.facility_name || '-')}</div>
                <div class="flex items-center gap-2 shrink-0">
                  <span class="font-mono text-[10px] font-bold text-slate-700">${escapeHtml(s.sip_number || '-')} (${escapeHtml(s.sip_expiry_label || '-')})</span>
                  ${CAN_CREATE_SIP ? `<button type="button" onclick="deleteWsPracticeSip('${escapeHtml(s.id)}')" aria-label="Hapus SIP tambahan" class="text-rose-600 hover:text-rose-800 font-bold text-[10px] cursor-pointer">&times;</button>` : ''}
                </div>
              </div>
            `).join('')}
          </div>
          ${CAN_CREATE_SIP && additionalSips.length < 2 ? `
            <form id="wsAddPracticeSipForm" onsubmit="submitWsAddPracticeSip(event)" class="hidden pt-2 border-t border-slate-200/70 grid grid-cols-1 sm:grid-cols-3 gap-2">
              <input id="wsAddSipFacility" type="text" required placeholder="Nama RS / Klinik..." class="h-8 px-2.5 rounded-lg bg-slate-50 border border-slate-200 text-xs" />
              <input id="wsAddSipNumber" type="text" required placeholder="Nomor SIP..." class="h-8 px-2.5 rounded-lg bg-slate-50 border border-slate-200 text-xs font-mono" />
              <div class="flex items-center gap-1.5">
                <input id="wsAddSipExpiry" type="date" required aria-label="Berlaku hingga" class="h-8 px-2 rounded-lg bg-slate-50 border border-slate-200 text-xs flex-1" />
                <button type="submit" class="h-8 px-3 rounded-lg bg-[#0f766e] text-white text-[11px] font-bold cursor-pointer shrink-0">Simpan</button>
              </div>
            </form>` : ''}
        </div>
      `;

      if (!sipApp) {
        const skpNote = stats.isComplete
          ? `<div class="px-3 py-2 rounded-xl bg-emerald-50 border border-emerald-200 text-[11px] font-semibold text-emerald-900">160 SKP (3 Ranah) telah terpenuhi. Dokter siap diajukan dan diproses hingga Rekomendasi POGI.</div>`
          : `<div class="px-3 py-2 rounded-xl bg-amber-50 border border-amber-200 text-[11px] text-amber-900"><strong>Catatan Kepatuhan:</strong> Capaian saat ini ${formatNumberID(stats.achieved)} / ${formatNumberID(stats.target)} SKP. Pengajuan awal tetap dapat dicatat, namun tahap <em>Rekomendasi POGI</em> hanya terbuka setelah 160 SKP tuntas.</div>`;

        if (!CAN_CREATE_SIP) {
          actionEl.innerHTML = `${multiSipHtml}${skpNote}<div class="text-[11px] text-slate-500">Belum ada pengajuan SIP aktif untuk dokter ini.</div>`;
          return;
        }

        actionEl.innerHTML = `
          ${multiSipHtml}
          ${skpNote}
          <form id="wsQuickSipForm" onsubmit="submitQuickSipFromWorkspace(event)" class="space-y-2.5 pt-1">
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
              <div>
                <label for="wsSipType" class="block text-[10px] font-bold text-slate-700 mb-1">Jenis Permohonan SIP</label>
                <select id="wsSipType" class="w-full h-8 px-2.5 rounded-xl bg-white border border-slate-200 text-xs font-semibold text-slate-800 focus:outline-none focus:border-[#16b3ac]">
                  <option value="PERPANJANGAN">Perpanjangan SIP</option>
                  <option value="BARU">Pengajuan SIP Baru</option>
                  <option value="MUTASI_TEMPAT">Mutasi Tempat Praktik</option>
                </select>
              </div>
              <div>
                <label for="wsSipFacility" class="block text-[10px] font-bold text-slate-700 mb-1">Fasilitas Kesehatan Tujuan</label>
                <input id="wsSipFacility" type="text" value="${escapeHtml(doc.hospital && doc.hospital !== '-' ? doc.hospital : '')}" placeholder="Contoh: RSUD / RSIA..." class="w-full h-8 px-2.5 rounded-xl bg-white border border-slate-200 text-xs text-slate-800 focus:outline-none focus:border-[#16b3ac]" />
              </div>
            </div>
            <div>
              <label for="wsSipNotes" class="block text-[10px] font-bold text-slate-700 mb-1">Catatan Pengajuan (Opsional)</label>
              <input id="wsSipNotes" type="text" placeholder="Catatan pemeriksaan awal berkas..." class="w-full h-8 px-2.5 rounded-xl bg-white border border-slate-200 text-xs text-slate-800 focus:outline-none focus:border-[#16b3ac]" />
            </div>
            <div class="flex items-center justify-between gap-2 flex-wrap pt-0.5">
              <span class="text-[10px] text-slate-500">Ajuan akan langsung masuk Tahap 1 (Pengajuan SIP) di Konsol SIP.</span>
              <button type="submit" id="wsQuickSipSubmitBtn" class="h-8 px-3.5 rounded-xl bg-[#0f766e] hover:bg-[#16b3ac] text-white text-[11px] font-extrabold transition inline-flex items-center gap-1.5 cursor-pointer rbac-operational">
                <span class="material-symbols-outlined text-sm">add_task</span>
                <span>Catat Pengajuan SIP</span>
              </button>
            </div>
          </form>
        `;
        return;
      }

      const nextStage = isRevision
        ? { key: 'CEK_SKP_BERKAS', label: 'Ajukan Ulang ke Cek SKP & Berkas' }
        : ((currentIdx >= 0 && currentIdx < stageList.length - 1) ? stageList[currentIdx + 1] : null);
      const blockedBySkp = !!(nextStage && ['REKOMENDASI_POGI', 'PROSES_DINKES_PTSP', 'SIP_TERBIT'].includes(nextStage.key) && !stats.isComplete);
      const isFinalIssue = nextStage && nextStage.key === 'SIP_TERBIT';
      const stageBadgeCls = isRevision
        ? 'bg-rose-50 text-rose-700 border-rose-200'
        : (isCancelled ? 'bg-slate-100 text-slate-600 border-slate-200' : 'bg-teal-50 text-[#0f766e] border-teal-200');

      actionEl.innerHTML = `
        ${multiSipHtml}
        <div class="flex items-start justify-between gap-2 flex-wrap">
          <div class="space-y-0.5 text-[11px]">
            <div class="font-extrabold text-slate-900">Ajuan Aktif: <span class="font-mono text-[#0f766e]">${escapeHtml(sipApp.code || '-')}</span> (${escapeHtml(sipApp.type || '-')})</div>
            <div class="text-slate-600">Faskes: <strong>${escapeHtml(sipApp.facility_name || doc.hospital || '-')}</strong>${sipApp.recommendation_number ? ` &bull; No. Rekom: <strong class="font-mono">${escapeHtml(sipApp.recommendation_number)}</strong>` : ''}</div>
            ${sipApp.notes ? `<div class="text-[10px] text-slate-500">Catatan: ${escapeHtml(sipApp.notes)}</div>` : ''}
          </div>
          <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold border ${stageBadgeCls}">${escapeHtml(sipApp.stage)}</span>
        </div>
        ${isCancelled ? `
          <div class="p-2.5 rounded-xl bg-slate-100 border border-slate-200 text-[11px] font-semibold text-slate-600">
            Permohonan pengurusan SIP ini telah dibatalkan.
          </div>` : (nextStage ? (blockedBySkp ? `
          <div class="p-2.5 rounded-xl bg-amber-50 border border-amber-200 text-[11px] text-amber-900 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
            <span>Tahap <strong>${escapeHtml(nextStage.label)}</strong> terkunci hingga capaian SKP mencapai 160 SKP (3 Ranah).</span>
            <button type="button" onclick="setWorkspaceFocusStep(3)" class="px-2.5 py-1 rounded-lg bg-amber-700 hover:bg-amber-800 text-white text-[10px] font-bold shrink-0 cursor-pointer">Ingatkan Dokter &rarr;</button>
          </div>` : (CAN_ADVANCE_SIP && sipApp.id ? `
          <div class="pt-1 space-y-2">
            ${isFinalIssue ? `
              <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                <input id="wsQuickSipIssuedNo" type="text" placeholder="Nomor SIP Terbit Baru..." class="h-8 px-2.5 rounded-xl bg-white border border-slate-200 text-xs focus:outline-none focus:border-[#16b3ac]" />
                <input id="wsQuickSipIssuedExp" type="date" aria-label="Tanggal berlaku SIP baru" class="h-8 px-2.5 rounded-xl bg-white border border-slate-200 text-xs focus:outline-none focus:border-[#16b3ac]" />
              </div>` : ''}
            <div class="flex items-center justify-end gap-2 flex-wrap">
              ${!isRevision ? `<button type="button" onclick="rejectSipStageFromWorkspace('${escapeHtml(sipApp.id)}')" class="h-8 px-3 rounded-xl bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 text-[11px] font-bold transition cursor-pointer">Perlu Revisi / Tolak</button>` : ''}
              <button type="button" id="wsQuickSipAdvanceBtn" onclick="advanceQuickSipStageFromWorkspace('${escapeHtml(sipApp.id)}', '${escapeHtml(nextStage.key)}')" class="h-8 px-3.5 rounded-xl bg-[#0f766e] hover:bg-[#16b3ac] text-white text-[11px] font-extrabold transition inline-flex items-center gap-1.5 cursor-pointer rbac-operational">
                <span>Lanjutkan ke: ${escapeHtml(nextStage.label)}</span>
                <span class="material-symbols-outlined text-sm">arrow_forward</span>
              </button>
            </div>
          </div>` : '')) : `
          <div class="p-2.5 rounded-xl bg-emerald-50 border border-emerald-200 text-[11px] font-bold text-emerald-900">
            Seluruh tahapan pengajuan SIP telah selesai dan SIP baru telah terbit.
          </div>`)}
      `;
    }

    function toggleWsAddPracticeSipForm() {
      const f = document.getElementById('wsAddPracticeSipForm');
      if (f) f.classList.toggle('hidden');
    }

    async function submitWsAddPracticeSip(e) {
      e.preventDefault();
      if (!selectedDoctorId) return;
      try {
        const res = await fetch(`/doctors/${encodeURIComponent(selectedDoctorId)}/sips`, {
          method: 'POST',
          headers: {
            'Content-Type': 'application/json',
            'Accept': 'application/json',
            'X-CSRF-TOKEN': (window.__POGI_DOCTORS_CONFIG__?.csrfToken || document.querySelector("meta[name=csrf-token]")?.content || "")
          },
          body: JSON.stringify({
            facility_name: document.getElementById('wsAddSipFacility')?.value || '',
            sip_number: document.getElementById('wsAddSipNumber')?.value || '',
            sip_expiry_date: document.getElementById('wsAddSipExpiry')?.value || '',
          })
        });
        const payload = await res.json().catch(() => ({}));
        if (!res.ok || !payload.success) {
          throw new Error(payload.message || 'Gagal menyimpan SIP tambahan.');
        }
        delete workspaceCache[selectedDoctorId];
        await loadWorkspaceLazyData(selectedDoctorId, true);
        if (typeof showToast === 'function') showToast(payload.message || 'SIP tambahan disimpan.', 'success');
      } catch (err) {
        if (typeof showToast === 'function') showToast(pogiFormatError(err, 'Gagal menyimpan SIP tambahan.'), 'error');
      }
    }

    async function deleteWsPracticeSip(sipId) {
      if (!selectedDoctorId || !sipId) return;
      const ok = await window.pogiConfirm({
        title: 'Hapus Data SIP Praktik Tambahan?',
        message: 'Catatan SIP praktik tambahan ini akan dihapus dari profil dokter.',
        confirmText: 'Ya, Hapus',
        cancelText: 'Batal',
        danger: true,
      });
      if (!ok) return;
      try {
        const res = await fetch(`/doctors/${encodeURIComponent(selectedDoctorId)}/sips/${encodeURIComponent(sipId)}`, {
          method: 'DELETE',
          headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': (window.__POGI_DOCTORS_CONFIG__?.csrfToken || document.querySelector("meta[name=csrf-token]")?.content || "") }
        });
        const payload = await res.json().catch(() => ({}));
        if (!res.ok || !payload.success) throw new Error(payload.message || 'Gagal menghapus SIP tambahan.');
        delete workspaceCache[selectedDoctorId];
        await loadWorkspaceLazyData(selectedDoctorId, true);
        if (typeof showToast === 'function') showToast(payload.message || 'SIP tambahan dihapus.', 'success');
      } catch (err) {
        if (typeof showToast === 'function') showToast(pogiFormatError(err, 'Gagal menghapus SIP tambahan.'), 'error');
      }
    }

    async function rejectSipStageFromWorkspace(appId) {
      if (!appId || !CAN_ADVANCE_SIP) return;
      const reason = await window.pogiPrompt({
        title: 'Kembalikan / Tolak Tahapan SIP',
        message: 'Tuliskan catatan revisi atau alasan penolakan dari Dinkes/PTSP:',
        placeholder: 'Contoh: Berkas rekomendasi cabang belum ditandatangani...',
        confirmText: 'Simpan Revisi',
      });
      if (reason === null || !reason.trim()) return;
      try {
        const res = await fetch(`/sip/applications/${encodeURIComponent(appId)}/stage`, {
          method: 'POST',
          headers: {
            'Content-Type': 'application/json',
            'Accept': 'application/json',
            'X-CSRF-TOKEN': (window.__POGI_DOCTORS_CONFIG__?.csrfToken || document.querySelector("meta[name=csrf-token]")?.content || "")
          },
          body: JSON.stringify({ stage: 'REVISI_DITOLAK', notes: reason.trim() })
        });
        const payload = await res.json().catch(() => ({}));
        if (!res.ok || !payload.success) throw new Error(payload.message || 'Gagal memperbarui status revisi SIP.');
        delete workspaceCache[selectedDoctorId];
        await loadWorkspaceLazyData(selectedDoctorId, true);
        if (typeof showToast === 'function') showToast('Pengajuan SIP ditandai Perlu Revisi.', 'warning');
      } catch (err) {
        if (typeof showToast === 'function') showToast(pogiFormatError(err, 'Gagal memperbarui status revisi SIP.'), 'error');
      }
    }

    async function submitQuickSipFromWorkspace(e) {
      e.preventDefault();
      if (!selectedDoctorId || !CAN_CREATE_SIP) return;
      const btn = document.getElementById('wsQuickSipSubmitBtn');
      const typeEl = document.getElementById('wsSipType');
      const facEl = document.getElementById('wsSipFacility');
      const notesEl = document.getElementById('wsSipNotes');

      if (btn) {
        btn.disabled = true;
        btn.innerText = 'Menyimpan...';
      }
      try {
        const res = await fetch((window.__POGI_DOCTORS_CONFIG__?.sipApplicationsUrl || "/sip/applications"), {
          method: 'POST',
          headers: {
            'Content-Type': 'application/json',
            'Accept': 'application/json',
            'X-CSRF-TOKEN': (window.__POGI_DOCTORS_CONFIG__?.csrfToken || document.querySelector("meta[name=csrf-token]")?.content || "")
          },
          body: JSON.stringify({
            doctor_id: selectedDoctorId,
            application_type: typeEl ? typeEl.value : 'PERPANJANGAN',
            facility_name: facEl ? facEl.value.trim() : '',
            notes: notesEl ? notesEl.value.trim() : '',
          })
        });
        const payload = await res.json().catch(() => ({}));
        if (!res.ok || !payload.success) {
          throw new Error(payload.message || 'Gagal mencatat pengajuan SIP.');
        }
        delete workspaceCache[selectedDoctorId];
        await loadWorkspaceLazyData(selectedDoctorId, true);
        if (typeof showToast === 'function') showToast(payload.message || 'Pengajuan SIP berhasil dicatat.', 'success');
      } catch (err) {
        if (typeof showToast === 'function') showToast(pogiFormatError(err, 'Gagal mencatat pengajuan SIP.'), 'error');
      } finally {
        if (btn) {
          btn.disabled = false;
          btn.innerText = 'Catat Pengajuan SIP';
        }
      }
    }

    async function advanceQuickSipStageFromWorkspace(appId, nextStage) {
      if (!appId || !nextStage || !CAN_ADVANCE_SIP) return;
      const btn = document.getElementById('wsQuickSipAdvanceBtn');
      const body = { stage: nextStage };

      if (nextStage === 'SIP_TERBIT') {
        const numEl = document.getElementById('wsQuickSipIssuedNo');
        const expEl = document.getElementById('wsQuickSipIssuedExp');
        const issuedNo = numEl ? numEl.value.trim() : '';
        const issuedExp = expEl ? expEl.value.trim() : '';
        if (!issuedNo || !issuedExp) {
          if (typeof showToast === 'function') showToast('Isi nomor SIP terbit baru dan tanggal kedaluwarsanya.', 'warning');
          return;
        }
        body.issued_sip_number = issuedNo;
        body.issued_sip_expiry_date = issuedExp;
      }

      if (btn) {
        btn.disabled = true;
        btn.innerText = 'Memproses...';
      }
      try {
        const res = await fetch(`/sip/applications/${encodeURIComponent(appId)}/stage`, {
          method: 'POST',
          headers: {
            'Content-Type': 'application/json',
            'Accept': 'application/json',
            'X-CSRF-TOKEN': (window.__POGI_DOCTORS_CONFIG__?.csrfToken || document.querySelector("meta[name=csrf-token]")?.content || "")
          },
          body: JSON.stringify(body)
        });
        const payload = await res.json().catch(() => ({}));
        if (!res.ok || !payload.success) {
          throw new Error(payload.message || 'Gagal memperbarui tahap SIP.');
        }
        if (payload.rolled_over_cycle) {
          const docRef = (LIVE_DATABASE_DOCTORS || []).find(x => x.id === selectedDoctorId);
          if (docRef) {
            docRef.achievedCredits = 0;
            docRef.pelayananCredits = 0;
            docRef.pembelajaranCredits = 0;
            docRef.pengabdianCredits = 0;
            docRef.pendingCredits = 0;
            docRef.status = 'Incomplete';
            docRef.rawStatus = 'INCOMPLETE';
            docRef.currentYear = 1;
            docRef.sipNumber = body.issued_sip_number || docRef.sipNumber;
          }
          if (typeof applyDoctorFilters === 'function') applyDoctorFilters();
        }
        delete workspaceCache[selectedDoctorId];
        await loadWorkspaceLazyData(selectedDoctorId, true);
        if (typeof showToast === 'function') showToast(payload.message || 'Tahap SIP diperbarui.', 'success');
      } catch (err) {
        if (typeof showToast === 'function') showToast(pogiFormatError(err, 'Gagal memperbarui tahap SIP.'), 'error');
      } finally {
        if (btn) btn.disabled = false;
      }
    }

    function renderWsProcessAndGuide(doc, data) {
      if (!doc) return;
      const stats = calculateDoctorStats(doc);
      const consent = data && data.kemenkes_consent ? data.kemenkes_consent : null;
      const hasActiveConsent = !!(data && data.has_active_consent);
      const consentVerifStatus = String((consent && consent.admin_verification_status) || 'PENDING_REVIEW').toUpperCase();
      const consentVerified = hasActiveConsent && consentVerifStatus === 'VERIFIED';

      const pendingItems = (data && Array.isArray(data.pending_items)) ? data.pending_items : [];
      const missingDocs = (data && data.missing_docs) ? data.missing_docs : { hasMissing: false, missingCount: 0, items: [] };
      const sipApp = (data && data.sip_application) ? data.sip_application : null;

      // 4 Workflow Steps aligned with Admin POGI SOP (Non-blocking clickable)
      const step1Done = consentVerified;
      const step2Done = pendingItems.length === 0 && !missingDocs.hasMissing;
      const step3Done = stats.isComplete;
      const step4Done = !!sipApp && String(sipApp.stage || '').toUpperCase().includes('SIP_TERBIT');

      const workflowSteps = [
        {
          num: 1,
          label: '1. Izin Akses Kemenkes',
          sub: consentVerified ? 'Terverifikasi Admin ✓' : (hasActiveConsent ? 'Sudah TTD • Perlu Tinjau' : 'Belum TTD Dokter'),
          done: step1Done,
        },
        {
          num: 2,
          label: '2. Berkas & Kelengkapan',
          sub: pendingItems.length > 0 ? `${pendingItems.length} Menunggu Pengesahan` : (missingDocs.hasMissing ? `${missingDocs.missingCount} Berkas Wajib Kosong` : 'Berkas Aman ✓'),
          done: step2Done,
        },
        {
          num: 3,
          label: stats.isComplete ? '3. Pemenuhan 160 SKP' : `3. Target Thn ${stats.currentYear} (${formatNumberID(stats.yearTarget)} SKP)`,
          sub: stats.isComplete
            ? '160 SKP Terpenuhi ✓'
            : (stats.isYearComplete
                ? `Target Thn ${stats.currentYear} Tuntas ✓`
                : `Kurang ${formatNumberID(Math.max(0, stats.yearTarget - stats.achieved).toFixed(1))} SKP`),
          done: step3Done || stats.isYearComplete,
        },
        {
          num: 4,
          label: '4. Rekomendasi SIP',
          sub: sipApp ? `Tahap: ${sipApp.stage}` : (stats.isComplete ? 'Siap Ajukan SIP' : 'Menunggu 160 SKP'),
          done: step4Done || (stats.isComplete && !!sipApp),
        },
      ];

      const stepsEl = document.getElementById('wsProcessSteps');
      if (stepsEl) {
        stepsEl.innerHTML = workflowSteps.map((st) => {
          const isSelected = Number(wsActiveStep) === st.num;
          const cls = st.done
            ? 'bg-emerald-50/90 border-emerald-200 text-emerald-900'
            : (isSelected ? 'bg-teal-50/95 border-[#16b3ac] text-[#0f766e]' : 'bg-slate-50/85 border-slate-200/80 text-slate-600');
          const activeRing = isSelected ? 'ring-2 ring-[#16b3ac] border-[#16b3ac] shadow-sm' : '';
          const numCls = st.done ? 'bg-emerald-600 text-white' : (isSelected ? 'bg-[#0f766e] text-white' : 'bg-slate-300 text-slate-700');
          return `
            <button type="button" data-step="${st.num}" aria-current="${isSelected ? 'step' : 'false'}" onclick="setWorkspaceFocusStep(${st.num}, true)" class="ws-step-tile text-left px-2.5 py-2 rounded-xl border ${cls} ${activeRing} hover:border-[#16b3ac] transition flex items-start gap-2 min-w-0 cursor-pointer">
              <span class="w-5 h-5 rounded-full text-[10px] font-black flex items-center justify-center shrink-0 mt-0.5 ${numCls}">${st.done ? '✓' : st.num}</span>
              <div class="min-w-0 leading-tight flex-1">
                <div class="flex items-center justify-between gap-1">
                  <span class="font-bold text-[11px] leading-snug break-words">${st.label.replace(/^\d+\.\s*/, '')}</span>
                  <span class="ws-step-active-tag ${isSelected ? '' : 'hidden'} px-1.5 py-0.5 leading-none rounded bg-[#0f766e] text-white text-[9px] font-extrabold shrink-0">Aktif</span>
                </div>
                <div class="text-[10px] opacity-90 font-semibold mt-0.5 leading-snug break-words">${escapeHtml(st.sub)}</div>
              </div>
            </button>
          `;
        }).join('');
      }
    }

    function syncLocalDoctorStatsFromResponse(doctorId, statsPayload) {
      if (!doctorId || !statsPayload) return;
      const targets = [];
      const liveDoc = (LIVE_DATABASE_DOCTORS || []).find(d => d.id === doctorId);
      const filtDoc = (currentFilteredDoctors || []).find(d => d.id === doctorId);
      if (liveDoc) targets.push(liveDoc);
      if (filtDoc && filtDoc !== liveDoc) targets.push(filtDoc);

      targets.forEach((doc) => {
        if (statsPayload.totalCredits !== undefined) {
          doc.achievedCredits = Number(statsPayload.totalCredits);
          doc.q4Credits = doc.achievedCredits;
        }
        if (statsPayload.pelayanan !== undefined) doc.pelayananCredits = Number(statsPayload.pelayanan);
        if (statsPayload.pengabdian !== undefined) doc.pengabdianCredits = Number(statsPayload.pengabdian);
        if (statsPayload.pembelajaran !== undefined) doc.pembelajaranCredits = Number(statsPayload.pembelajaran);
        doc.pendingCredits = Number(statsPayload.pendingCredits ?? 0);
        if (statsPayload.doctorStatus) doc.status = statsPayload.doctorStatus;
        if (statsPayload.rawStatus) doc.rawStatus = statsPayload.rawStatus;
      });
    }

    async function handleWsDocStatusChange(doctorId, docId, newStatus) {
      let reason = '';
      if (newStatus === 'REJECTED') {
        const inputReason = await window.pogiPrompt({
          title: 'Tolak / Minta Perbaikan Berkas SKP',
          message: 'Tuliskan catatan perbaikan agar dokter mengetahui alasannya (opsional):',
          defaultValue: 'Berkas tidak terbaca / perlu penyesuaian ranah SKP',
          confirmText: 'Simpan Status',
          cancelText: 'Batal',
        });
        if (inputReason === null) {
          return;
        }
        reason = inputReason;
      }

      try {
        const res = await fetch(`/doctors/${encodeURIComponent(doctorId)}/documents/${encodeURIComponent(docId)}/status`, {
          method: 'POST',
          headers: {
            'Content-Type': 'application/json',
            'Accept': 'application/json',
            'X-CSRF-TOKEN': (window.__POGI_DOCTORS_CONFIG__?.csrfToken || document.querySelector("meta[name=csrf-token]")?.content || "")
          },
          body: JSON.stringify({ status: newStatus, reason })
        });
        const data = await res.json().catch(() => ({}));
        if (!res.ok || !data.success) {
          if (typeof showToast === 'function') showToast(data.message || 'Gagal memperbarui status berkas.', 'error');
          loadWorkspaceLazyData(doctorId, true);
          return;
        }
        syncLocalDoctorStatsFromResponse(doctorId, data.data);
        invalidateWorkspaceCache();
        bumpMyActionCounters();
        renderAdminWorkAgenda();
        if (selectedDoctorId === doctorId) {
          renderSelectedDoctorCanvas();
        }
        if (POGI_SERVER_PAGINATION && POGI_SERVER_PAGINATION.enabled) {
          fetchServerDoctorPage(doctorPagination.page || 1);
        } else {
          applyDoctorFilters();
        }
        loadWorkspaceLazyData(doctorId, true);
        if (typeof showToast === 'function') showToast(data.message || `Status berkas diubah menjadi ${newStatus}`, 'success');
      } catch (err) {
        if (typeof showToast === 'function') showToast(pogiFormatError(err, 'Gagal menghubungi server.'), 'error');
      }
    }

    async function approveSelectedDoctorCredits() {
      const doc = (LIVE_DATABASE_DOCTORS || []).find(d => d.id === selectedDoctorId);
      if (!doc) return;
      if (wsCurrentRemoteData && wsCurrentRemoteData.missing_docs && wsCurrentRemoteData.missing_docs.hasMissing) {
        if (typeof showToast === 'function') showToast('Berkas wajib belum lengkap. Lengkapi dokumen susulan pada Langkah 2 terlebih dahulu.', 'warning');
        setWorkspaceFocusStep(2, true);
        return;
      }
      const ok = await window.pogiConfirm({
        title: 'Verifikasi Seluruh Kredit Pending',
        message: `Sahkan seluruh berkas & kredit pending untuk ${doc.name}?`,
        confirmText: 'Ya, Verifikasi',
        cancelText: 'Batal',
      });
      if (!ok) return;

      try {
        const res = await fetch(`/doctors/${encodeURIComponent(doc.id)}/verify-credits`, {
          method: 'POST',
          headers: {
            'Content-Type': 'application/json',
            'Accept': 'application/json',
            'X-CSRF-TOKEN': (window.__POGI_DOCTORS_CONFIG__?.csrfToken || document.querySelector("meta[name=csrf-token]")?.content || "")
          }
        });
        const data = await res.json().catch(() => ({}));
        if (!res.ok || data.status === 'error' || data.success === false) {
          if (typeof showToast === 'function') showToast(data.message || 'Gagal memverifikasi kredit pending.', 'error');
          return;
        }
        if (data.data) {
          syncLocalDoctorStatsFromResponse(doc.id, {
            ...data.data,
            pendingCredits: data.data.pendingCredits ?? 0,
          });
        }
        invalidateWorkspaceCache();
        bumpMyActionCounters();
        renderAdminWorkAgenda();
        renderSelectedDoctorCanvas();
        if (POGI_SERVER_PAGINATION && POGI_SERVER_PAGINATION.enabled) {
          fetchServerDoctorPage(doctorPagination.page || 1);
        } else {
          applyDoctorFilters();
        }
        loadWorkspaceLazyData(doc.id, true);
        if (typeof showToast === 'function') showToast(`Kredit pending untuk ${doc.name} telah disahkan!`, 'success');
      } catch (err) {
        if (typeof showToast === 'function') showToast(pogiFormatError(err, 'Gagal menghubungi server verifikasi.'), 'error');
      }
    }

    function openWsChangePicModal() {
      const doc = (LIVE_DATABASE_DOCTORS || []).find(d => d.id === selectedDoctorId);
      if (!doc) return;
      const nameEl = document.getElementById('wsChangePicDocName');
      const curEl = document.getElementById('wsChangePicCurrent');
      const selEl = document.getElementById('wsChangePicSelect');
      if (nameEl) nameEl.innerText = doc.name || '-';
      if (curEl) curEl.innerText = doc.assignedTo || 'Belum Ditentukan';
      if (selEl && doc.assignedPicId) selEl.value = doc.assignedPicId;
      document.getElementById('wsChangePicModal')?.classList.remove('hidden');
    }

    function closeWsChangePicModal() {
      document.getElementById('wsChangePicModal')?.classList.add('hidden');
    }

    async function submitWsChangePic() {
      const doc = (LIVE_DATABASE_DOCTORS || []).find(d => d.id === selectedDoctorId);
      const selEl = document.getElementById('wsChangePicSelect');
      if (!doc || !selEl || !selEl.value) return;
      const newPicId = selEl.value;
      const newPicName = selEl.options[selEl.selectedIndex]?.text?.split(' (')[0] || newPicId;
      const btn = document.getElementById('btnWsChangePicSave');
      if (btn) btn.disabled = true;

      try {
        const res = await fetch(`/doctors/${encodeURIComponent(doc.id)}/assign-pic`, {
          method: 'POST',
          headers: {
            'Content-Type': 'application/json',
            'Accept': 'application/json',
            'X-CSRF-TOKEN': (window.__POGI_DOCTORS_CONFIG__?.csrfToken || document.querySelector("meta[name=csrf-token]")?.content || "")
          },
          body: JSON.stringify({ assigned_pic_id: newPicId })
        });
        const data = await res.json().catch(() => ({}));
        if (!res.ok || data.status !== 'success') {
          if (typeof showToast === 'function') showToast(data.message || 'Gagal mengalihkan PIC dokter.', 'error');
          return;
        }
        doc.assignedPicId = newPicId;
        doc.assignedTo = newPicName;
        invalidateWorkspaceCache();
        closeWsChangePicModal();
        applyDoctorFilters();
        loadWorkspaceLazyData(doc.id, true);
        if (typeof showToast === 'function') showToast(`PIC dokter dialihkan ke ${newPicName}.`, 'success');
      } catch (err) {
        if (typeof showToast === 'function') showToast(pogiFormatError(err, 'Gagal menghubungi server.'), 'error');
      } finally {
        if (btn) btn.disabled = false;
      }
    }

    function buildEmbeddableDrivePreview(rawUrl) {
      return window.pogiBuildEmbeddableDrivePreview(rawUrl);
    }

    function openWsDocPreviewModal(filename, category, driveUrl, skpValue) {
      window.pogiOpenFullscreenDocPreview({
        modalId: 'wsDocPreviewModal',
        titleId: 'wsPreviewDocTitle',
        badgeId: 'wsPreviewDocBadge',
        driveBtnId: 'wsPreviewDocDriveBtn',
        sheetId: 'wsPdfDocSheet',
        embedFrameId: 'wsPreviewEmbedFrame',
        filename,
        category,
        driveUrl,
        skpValue,
      });
    }

    function closeWsDocPreviewModal() {
      window.pogiCloseFullscreenDocPreview('wsDocPreviewModal', 'wsPreviewEmbedFrame');
    }

    function openWsConsentPreviewModal() {
      const consent = wsCurrentRemoteData && wsCurrentRemoteData.kemenkes_consent ? wsCurrentRemoteData.kemenkes_consent : null;
      if (!consent || !consent.signature_data_url) {
        if (typeof showToast === 'function') showToast('Belum ada dokumen persetujuan yang ditandatangani.', 'warning');
        return;
      }
      if (!window.PogiConsentPdf || typeof window.PogiConsentPdf.getPreviewUrl !== 'function') {
        if (typeof showToast === 'function') showToast('Modul pratinjau PDF belum siap.', 'error');
        return;
      }
      const previewUrl = window.PogiConsentPdf.getPreviewUrl(consent);
      const frame = document.getElementById('wsConsentPdfFrame');
      if (!previewUrl) return;
      if (frame) frame.src = previewUrl;

      const metaEl = document.getElementById('wsConsentPreviewMeta');
      if (metaEl) metaEl.textContent = `No. ${consent.letter_number || '-'} • ID Kepesertaan: ${consent.kemenkes_membership_id || consent.kemenkes_id_number || '-'} • Berlaku s.d. ${consent.valid_until || '-'}`;

      const badgeEl = document.getElementById('wsConsentPreviewBadge');
      if (badgeEl) {
        const norm = String(consent.admin_verification_status || 'PENDING_REVIEW').toUpperCase();
        badgeEl.textContent = norm === 'VERIFIED' ? 'Terverifikasi Admin' : (norm === 'REVISION_REQUIRED' ? 'Perlu Perbaikan' : 'Menunggu Verifikasi Admin');
      }
      const notesEl = document.getElementById('wsConsentVerifyNotesInput');
      if (notesEl) notesEl.value = consent.admin_verification_notes || '';

      const asideEl = document.getElementById('wsConsentVerifyAside');
      if (asideEl) {
        asideEl.classList.toggle('hidden', !(CAN_VERIFY_CONSENT && wsCurrentRemoteData.has_active_consent));
        asideEl.classList.toggle('flex', !!(CAN_VERIFY_CONSENT && wsCurrentRemoteData.has_active_consent));
      }
      document.getElementById('wsConsentPdfPreviewModal')?.classList.remove('hidden');
    }

    function closeWsConsentPreviewModal() {
      document.getElementById('wsConsentPdfPreviewModal')?.classList.add('hidden');
      const frame = document.getElementById('wsConsentPdfFrame');
      if (frame) frame.src = 'about:blank';
    }

    function downloadWsConsentPdf() {
      const consent = wsCurrentRemoteData && wsCurrentRemoteData.kemenkes_consent ? wsCurrentRemoteData.kemenkes_consent : null;
      if (consent && window.PogiConsentPdf) window.PogiConsentPdf.download(consent);
    }

    async function verifyWsDoctorConsent(status) {
      const docId = selectedDoctorId;
      const consent = wsCurrentRemoteData && wsCurrentRemoteData.kemenkes_consent ? wsCurrentRemoteData.kemenkes_consent : null;
      if (!docId || !consent || !consent.id) return;
      const notes = (document.getElementById('wsConsentVerifyNotesInput')?.value || '').trim();
      if (status === 'REVISION_REQUIRED' && notes.length < 3) {
        if (typeof showToast === 'function') showToast('Mohon tuliskan catatan perbaikan agar dokter mengetahui perbaikannya.', 'warning');
        return;
      }

      const bOk = document.getElementById('btnWsConsentVerified');
      const bRev = document.getElementById('btnWsConsentRevision');
      if (bOk) bOk.disabled = true;
      if (bRev) bRev.disabled = true;

      try {
        const res = await fetch(`/doctors/${encodeURIComponent(docId)}/consents/${encodeURIComponent(consent.id)}/verify`, {
          method: 'POST',
          headers: {
            'Content-Type': 'application/json',
            'Accept': 'application/json',
            'X-CSRF-TOKEN': (window.__POGI_DOCTORS_CONFIG__?.csrfToken || document.querySelector("meta[name=csrf-token]")?.content || "")
          },
          body: JSON.stringify({ status, notes })
        });
        const data = await res.json().catch(() => ({}));
        if (!res.ok || !data.success) {
          if (typeof showToast === 'function') showToast(data.message || 'Gagal memperbarui verifikasi surat.', 'error');
          return;
        }
        if (data.consent) wsCurrentRemoteData.kemenkes_consent = Object.assign({}, consent, data.consent);
        closeWsConsentPreviewModal();
        invalidateWorkspaceCache();
        loadWorkspaceLazyData(docId, true);
        if (typeof showToast === 'function') showToast(data.message || 'Status verifikasi surat Kemenkes diperbarui.', 'success');
      } catch (err) {
        if (typeof showToast === 'function') showToast(pogiFormatError(err, 'Gagal menghubungi server verifikasi.'), 'error');
      } finally {
        if (bOk) bOk.disabled = false;
        if (bRev) bRev.disabled = false;
      }
    }

    function exportSingleSelectedDoctorPdf() {
      const doc = (LIVE_DATABASE_DOCTORS || []).find(d => d.id === selectedDoctorId);
      if (doc) triggerDoctorsPdfExport([doc]);
    }

    async function trackAndOpenKemenkesForSelected() {
      const doc = (LIVE_DATABASE_DOCTORS || []).find(d => d.id === selectedDoctorId);
      if (!doc) {
        if (typeof showToast === 'function') showToast('Pilih dokter terlebih dahulu.', 'warning');
        return;
      }

      window.open('https://satusehat.kemkes.go.id/sdmk', '_blank', 'noopener,noreferrer');

      try {
        const res = await fetch('/kemenkes/track-access', {
          method: 'POST',
          headers: {
            'Content-Type': 'application/json',
            'Accept': 'application/json',
            'X-CSRF-TOKEN': (window.__POGI_DOCTORS_CONFIG__?.csrfToken || document.querySelector("meta[name=csrf-token]")?.content || "")
          },
          body: JSON.stringify({
            doctor_id: doc.id,
            doctor_name: doc.name,
            source: 'admin_workstation'
          })
        });
        const data = await res.json();
        if (res.ok && data.success) {
          bumpMyActionCounters();
          const kemEl = document.getElementById('wsStep2KemenkesTime');
          if (kemEl) kemEl.innerText = data.timestamp ? `${data.timestamp} (Baru diperiksa)` : 'Baru saja diperiksa';
          invalidateWorkspaceCache();
          loadWorkspaceLazyData(doc.id, true);
          if (typeof showToast === 'function') showToast(`Pemeriksaan SATUSEHAT untuk ${doc.name} telah dicatat.`, 'success');
        }
      } catch (err) {
        if (typeof showToast === 'function') showToast('Portal SATUSEHAT dibuka; gagal mencatat pemeriksaan ke server.', 'warning');
      }
    }

    function openQuickUploadModal(prefillCategory = '', prefillName = '', prefillCode = '') {
      const doc = (LIVE_DATABASE_DOCTORS || []).find(d => d.id === selectedDoctorId);
      if (!doc) {
        if (typeof showToast === 'function') showToast('Pilih anggota terlebih dahulu.', 'warning');
        return;
      }
      const labelEl = document.getElementById('quickUploadDoctorLabel');
      if (labelEl) labelEl.innerText = `${doc.name} (${doc.pogiId || '-'} • ${doc.branch || doc.province || ''})`;
      const fileEl = document.getElementById('quickUploadFilename');
      const driveEl = document.getElementById('quickUploadDriveUrl');
      const catEl = document.getElementById('quickUploadCategory');
      const ctxBanner = document.getElementById('quickUploadContextBanner');

      if (fileEl) fileEl.value = '';
      if (driveEl) driveEl.value = '';
      if (catEl && prefillCategory) {
        const matchedOpt = Array.from(catEl.options).find(o => o.value.toLowerCase() === String(prefillCategory).toLowerCase());
        if (matchedOpt) catEl.value = matchedOpt.value;
      }
      if (ctxBanner) {
        if (prefillName || prefillCode) {
          const nEl = document.getElementById('quickUploadCtxName');
          const cEl = document.getElementById('quickUploadCtxCode');
          const dEl = document.getElementById('quickUploadCtxDomain');
          if (nEl) nEl.innerText = prefillName || 'Berkas Susulan';
          if (cEl) cEl.innerText = prefillCode || '-';
          if (dEl) dEl.innerText = prefillCategory || '-';
          ctxBanner.classList.remove('hidden');
        } else {
          ctxBanner.classList.add('hidden');
        }
      }

      const modal = document.getElementById('quickUploadSkpModal');
      if (modal) modal.classList.remove('hidden');
    }

    function closeQuickUploadModal() {
      const modal = document.getElementById('quickUploadSkpModal');
      if (modal) modal.classList.add('hidden');
    }

    async function submitQuickUploadForm(e) {
      if (e) e.preventDefault();
      const doc = (LIVE_DATABASE_DOCTORS || []).find(d => d.id === selectedDoctorId);
      if (!doc) return;

      const filename = document.getElementById('quickUploadFilename')?.value?.trim() || '';
      const category = document.getElementById('quickUploadCategory')?.value || 'Pembelajaran';
      const skpValue = Number(document.getElementById('quickUploadSkpValue')?.value || 0);
      const driveUrl = document.getElementById('quickUploadDriveUrl')?.value?.trim() || '';
      const submitNow = document.getElementById('quickUploadSubmitNow')?.checked !== false;

      if (!filename || !driveUrl) {
        if (typeof showToast === 'function') showToast('Nama kegiatan dan tautan Google Drive wajib diisi.', 'warning');
        return;
      }

      const btn = document.getElementById('btnQuickUploadSubmit');
      if (btn) { btn.disabled = true; btn.classList.add('opacity-60'); }

      try {
        const res = await fetch(`/doctors/${encodeURIComponent(doc.id)}/documents`, {
          method: 'POST',
          headers: {
            'Content-Type': 'application/json',
            'Accept': 'application/json',
            'X-CSRF-TOKEN': (window.__POGI_DOCTORS_CONFIG__?.csrfToken || document.querySelector("meta[name=csrf-token]")?.content || "")
          },
          body: JSON.stringify({
            filename: filename,
            category: category,
            skp_value: skpValue,
            google_drive_url: driveUrl,
            submit_now: submitNow
          })
        });
        const data = await res.json();
        if (res.ok && data.success) {
          if (submitNow) {
            doc.pendingCredits = Number((Number(doc.pendingCredits || 0) + skpValue).toFixed(1));
          }
          doc.lastActivity = submitNow ? 'Diajukan untuk verifikasi' : 'Disimpan sebagai draf';
          bumpMyActionCounters();
          invalidateWorkspaceCache();
          closeQuickUploadModal();
          renderAdminWorkAgenda();
          applyDoctorFilters();
          loadWorkspaceLazyData(doc.id, true);
          if (typeof showToast === 'function') showToast(`Berkas "${filename}" berhasil diunggah untuk verifikasi.`, 'success');
        } else {
          if (typeof showToast === 'function') showToast(data.message || 'Gagal mengunggah berkas SKP.', 'error');
        }
      } catch (err) {
        if (typeof showToast === 'function') showToast('Gagal terhubung ke server saat mengunggah berkas.', 'error');
      } finally {
        if (btn) { btn.disabled = false; btn.classList.remove('opacity-60'); }
      }
    }

    async function sendCustomDoctorFollowUp(channel = 'wa') {
      const doc = (LIVE_DATABASE_DOCTORS || []).find(d => d.id === selectedDoctorId);
      if (!doc) return;
      const customMsg = document.getElementById('wsQuickWaMessage')?.value?.trim() || '';
      if (!customMsg) {
        if (typeof showToast === 'function') showToast('Mohon lengkapi isi pesan pengingat terlebih dahulu.', 'warning');
        return;
      }

      try {
        const res = await fetch('/dashboard/send-follow-up', {
          method: 'POST',
          headers: {
            'Content-Type': 'application/json',
            'Accept': 'application/json',
            'X-CSRF-TOKEN': (window.__POGI_DOCTORS_CONFIG__?.csrfToken || document.querySelector("meta[name=csrf-token]")?.content || "")
          },
          body: JSON.stringify({
            doctor_id: doc.id,
            target: doc.branch || doc.province || 'all_incomplete',
            channels: [channel === 'wa' ? 'whatsapp' : 'email'],
            message: customMsg
          })
        });
        const data = await res.json();
        if (res.ok && data.success) {
          bumpMyActionCounters();
          const fEl = document.getElementById('wsStep3LastFollowup');
          if (fEl) fEl.innerText = 'Baru saja dijadwalkan';
          invalidateWorkspaceCache();
          loadWorkspaceLazyData(doc.id, true);
          const recipient = data.recipients?.[0] || {};
          const waUrl = (channel === 'wa' && !recipient.wa_sent_via_gateway && recipient.wa_url)
            ? recipient.wa_url
            : null;
          if (waUrl) {
            window.open(waUrl, '_blank', 'noopener,noreferrer');
          }
          if (typeof showToast === 'function') {
            showToast(recipient.wa_sent_via_gateway
              ? `Pengingat WhatsApp untuk ${doc.name} berhasil dikirim via gateway!`
              : (waUrl
                  ? `Pengingat untuk ${doc.name} dicatat & membuka WhatsApp Web/App.`
                  : (data.message || `Pengingat untuk ${doc.name} telah dicatat.`)), 'success');
          }
        } else {
          if (typeof showToast === 'function') showToast(data.message || 'Gagal menjadwalkan pengingat.', 'error');
        }
      } catch (err) {
        if (typeof showToast === 'function') showToast('Gagal menghubungi server untuk pengiriman pengingat.', 'error');
      }
    }

    function formatWhatsAppDigits(rawPhone) {
      let digits = String(rawPhone || '').replace(/\D+/g, '');
      if (!digits) return '';
      if (digits.startsWith('0')) return '62' + digits.substring(1);
      if (!digits.startsWith('62')) return '62' + digits;
      return digits;
    }

    async function openDirectWhatsAppChat() {
      if (WA_GATEWAY_CONFIGURED && IS_OPERATIONAL_ADMIN) {
        await sendCustomDoctorFollowUp('wa');
        return;
      }
      const doc = (LIVE_DATABASE_DOCTORS || []).find(d => d.id === selectedDoctorId);
      const cleanPhone = doc && doc.phone && doc.phone !== '-' ? formatWhatsAppDigits(doc.phone) : '';
      if (!cleanPhone) {
        if (typeof showToast === 'function') showToast('Nomor WhatsApp anggota tidak tersedia.', 'warning');
        return;
      }
      const customMsg = document.getElementById('wsQuickWaMessage')?.value?.trim() || '';
      window.open(`https://wa.me/${cleanPhone}?text=${encodeURIComponent(customMsg)}`, '_blank', 'noopener,noreferrer');
    }

    let isGeneratingWsConsentInvite = false;

    async function generateDoctorConsentInvite(docId) {
      const res = await fetch('/doctors/' + encodeURIComponent(docId) + '/consent-invite', {
        method: 'POST',
        headers: {
          'Accept': 'application/json',
          'X-CSRF-TOKEN': (window.__POGI_DOCTORS_CONFIG__?.csrfToken || document.querySelector("meta[name=csrf-token]")?.content || "")
        }
      });
      const data = await res.json();
      if (!res.ok || !data.success) {
        throw new Error(data.message || 'Gagal membuat tautan TTD.');
      }
      if (data.invite_url) {
        try { await navigator.clipboard?.writeText(data.invite_url); } catch (e) {}
      }
      if (!data.wa_dispatched_via_gateway && data.wa_url) {
        window.open(data.wa_url, '_blank', 'noopener,noreferrer');
      }
      invalidateWorkspaceCache();
      loadWorkspaceLazyData(docId, true);
      return data;
    }

    async function sendConsentInviteFromWorkspace() {
      if (!selectedDoctorId || isGeneratingWsConsentInvite) return;
      isGeneratingWsConsentInvite = true;
      const btn = document.getElementById('wsBtnSendConsentInvite');
      const originalHtml = btn ? btn.innerHTML : '';
      if (btn) {
        btn.disabled = true;
        btn.innerHTML = '<span class="material-symbols-outlined text-sm animate-spin">progress_activity</span><span>Membuat Tautan &amp; OTP...</span>';
      }
      try {
        const data = await generateDoctorConsentInvite(selectedDoctorId);
        const msgBox = document.getElementById('wsQuickWaMessage');
        if (msgBox && data.wa_message) {
          msgBox.value = data.wa_message;
          msgBox.scrollTop = 0;
        }
        const otpPill = document.getElementById('wsInviteOtpPill');
        const otpCodeEl = document.getElementById('wsInviteOtpCode');
        if (otpPill && otpCodeEl && (data.otp_code || data.otp_dispatched_via_gateway)) {
          otpCodeEl.innerText = data.otp_code || 'Terkirim via WA';
          otpPill.classList.remove('hidden');
        }
        if (typeof showToast === 'function') {
          if (data.wa_missing) {
            showToast(data.message || 'Tautan & OTP berhasil dibuat, namun No. WhatsApp dokter belum diisi.', 'warning');
          } else if (data.wa_dispatched_via_gateway) {
            showToast(data.message || 'Tautan khusus & Kode OTP berhasil dikirim otomatis via WhatsApp!', 'success');
          } else {
            showToast('Tautan khusus & Kode OTP TTD Kemenkes siap dikirim!', 'success');
          }
        }
      } catch (err) {
        if (typeof showToast === 'function') showToast(pogiFormatError(err, 'Gagal menghubungi server.'), 'error');
      } finally {
        setTimeout(() => {
          isGeneratingWsConsentInvite = false;
          if (btn) {
            btn.disabled = false;
            if (originalHtml) btn.innerHTML = originalHtml;
          }
        }, 2500);
      }
    }

    let quickActionDocId = null;
    let quickActionAnchorEl = null;
    let quickActionLastInviteUrl = '';
    let isGeneratingQuickActionInvite = false;

    function positionDoctorQuickActionPopover() {
      const pop = document.getElementById('doctorQuickActionModal');
      if (!pop || pop.classList.contains('hidden')) return;
      const margin = 12;
      const vw = window.innerWidth;
      if (vw < 640) {
        pop.style.left = '';
        pop.style.top = '';
        return;
      }
      const vh = window.innerHeight;
      const popW = pop.offsetWidth || Math.min(324, vw - margin * 2);
      const popH = pop.offsetHeight || 360;

      if (!quickActionAnchorEl || !document.body.contains(quickActionAnchorEl)) {
        pop.style.left = Math.max(margin, Math.round((vw - popW) / 2)) + 'px';
        pop.style.top = Math.max(margin, Math.round((vh - popH) / 2)) + 'px';
        return;
      }

      const rect = quickActionAnchorEl.getBoundingClientRect();
      // Right-align popover with anchor button, clamped inside viewport
      let left = rect.right - popW;
      if (left < margin) left = margin;
      if (left + popW > vw - margin) left = Math.max(margin, vw - popW - margin);

      // Place below anchor if enough room; otherwise flip above anchor
      let top = rect.bottom + 6;
      if (top + popH > vh - margin) {
        const aboveTop = rect.top - popH - 6;
        if (aboveTop >= margin) {
          top = aboveTop;
        } else {
          top = Math.max(margin, vh - popH - margin);
        }
      }

      pop.style.left = Math.round(left) + 'px';
      pop.style.top = Math.round(top) + 'px';
    }

    function openDoctorQuickActionModal(docId, triggerEl = null) {
      if (typeof CAN_QUICK_ACTION !== 'undefined' && !CAN_QUICK_ACTION) return;
      const pop = document.getElementById('doctorQuickActionModal');
      if (!pop) return;

      // Toggle off when clicking the exact same button again
      if (!pop.classList.contains('hidden') && quickActionDocId === docId && (!triggerEl || quickActionAnchorEl === triggerEl)) {
        closeDoctorQuickActionModal();
        return;
      }

      const doc = (LIVE_DATABASE_DOCTORS || []).find(d => d.id === docId);
      if (!doc) return;
      quickActionDocId = doc.id;
      quickActionAnchorEl = triggerEl || null;
      quickActionLastInviteUrl = '';

      const stats = calculateDoctorStats(doc);
      const initials = doc.initials || doc.avatar || 'DR';
      const avatarEl = document.getElementById('quickActionAvatar');
      const nameEl = document.getElementById('quickActionDoctorName');
      const metaEl = document.getElementById('quickActionDoctorMeta');
      const skpEl = document.getElementById('quickActionSkpSummary');
      const badgeEl = document.getElementById('quickActionStatusBadge');
      const otpBox = document.getElementById('quickActionOtpResult');

      if (avatarEl) avatarEl.innerText = initials;
      if (nameEl) nameEl.innerText = doc.name || 'Anggota POGI';
      if (metaEl) metaEl.innerText = `${doc.pogiId || '-'} • ${doc.branch || doc.province || '-'}`;
      if (skpEl) skpEl.innerText = `${formatNumberID(stats.achieved)} / ${formatNumberID(stats.target)} SKP`;
      if (badgeEl) {
        badgeEl.innerText = stats.isComplete ? 'Complete' : 'Incomplete';
        badgeEl.className = `px-2 py-0.5 rounded-full text-[10px] font-bold border shrink-0 ${stats.isComplete ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : 'bg-rose-50 text-rose-700 border-rose-200'}`;
      }
      if (otpBox) otpBox.classList.add('hidden');

      if (!pop.dataset.quickActionBound) {
        pop.dataset.quickActionBound = '1';
        document.addEventListener('click', (e) => {
          if (pop.classList.contains('hidden')) return;
          if (pop.contains(e.target)) return;
          if (quickActionAnchorEl && quickActionAnchorEl.contains(e.target)) return;
          closeDoctorQuickActionModal();
        });
        document.addEventListener('keydown', (e) => {
          if (e.key === 'Escape' && !pop.classList.contains('hidden')) {
            closeDoctorQuickActionModal();
          }
        });
        window.addEventListener('resize', positionDoctorQuickActionPopover);
        window.addEventListener('scroll', (e) => {
          if (pop.classList.contains('hidden')) return;
          if (window.innerWidth < 640) return;
          if (e && e.target && e.target !== document && pop.contains(e.target)) return;
          closeDoctorQuickActionModal();
        }, true);
      }

      const backdrop = document.getElementById('doctorQuickActionBackdrop');
      if (backdrop) backdrop.classList.remove('hidden');
      pop.classList.remove('hidden');
      positionDoctorQuickActionPopover();
    }

    function closeDoctorQuickActionModal() {
      const pop = document.getElementById('doctorQuickActionModal');
      const backdrop = document.getElementById('doctorQuickActionBackdrop');
      if (pop) pop.classList.add('hidden');
      if (backdrop) backdrop.classList.add('hidden');
      quickActionAnchorEl = null;
    }

    function quickActionOpenDetail() {
      const targetId = quickActionDocId;
      closeDoctorQuickActionModal();
      if (!targetId) return;
      openDoctorDetail(targetId);
    }

    function quickActionOpenRepository() {
      const targetId = quickActionDocId;
      closeDoctorQuickActionModal();
      if (!targetId) return;
      if (window.innerWidth < 1024 && workspaceMode !== 'workspace') {
        returnToTableAfterMobileDrawer = true;
      }
      setDoctorsViewMode('workspace');
      selectWorkspaceDoctor(targetId);
      openSelectedDoctorVerifyDocs();
    }

    function quickActionVerifyModal() {
      const targetId = quickActionDocId;
      closeDoctorQuickActionModal();
      if (targetId) openDoctorDetailModal(targetId);
    }

    function quickActionOpenUpload() {
      const targetId = quickActionDocId;
      closeDoctorQuickActionModal();
      if (!targetId) return;
      selectedDoctorId = targetId;
      openQuickUploadModal();
    }

    async function quickActionSendReminder(channel) {
      const targetId = quickActionDocId;
      closeDoctorQuickActionModal();
      if (!targetId) return;
      selectedDoctorId = targetId;
      activeDoctorId = targetId;
      await sendDoctorReminder(channel);
    }

    async function quickActionConsentInvite() {
      if (!quickActionDocId || isGeneratingQuickActionInvite) return;
      isGeneratingQuickActionInvite = true;
      const btn = document.getElementById('btnQuickActionConsentInvite');
      const originalHtml = btn ? btn.innerHTML : '';
      if (btn) {
        btn.disabled = true;
        btn.classList.add('opacity-60');
      }
      try {
        const data = await generateDoctorConsentInvite(quickActionDocId);
        quickActionLastInviteUrl = data.invite_url || '';
        const otpBox = document.getElementById('quickActionOtpResult');
        const otpCodeEl = document.getElementById('quickActionOtpCode');
        const linkEl = document.getElementById('quickActionInviteLink');
        if (otpCodeEl) otpCodeEl.innerText = data.otp_code || (data.otp_dispatched_via_gateway ? 'Terkirim via WA' : '-');
        if (linkEl && data.invite_url) linkEl.href = data.invite_url;
        if (otpBox) otpBox.classList.remove('hidden');
        positionDoctorQuickActionPopover();
        if (typeof showToast === 'function') {
          showToast(
            data.wa_dispatched_via_gateway
              ? (data.message || 'Tautan khusus & Kode OTP berhasil dikirim otomatis via WhatsApp!')
              : 'Tautan khusus & Kode OTP TTD Kemenkes berhasil dibuat!',
            'success'
          );
        }
      } catch (err) {
        if (typeof showToast === 'function') showToast(pogiFormatError(err, 'Gagal membuat tautan TTD Kemenkes.'), 'error');
      } finally {
        isGeneratingQuickActionInvite = false;
        if (btn) {
          btn.disabled = false;
          btn.classList.remove('opacity-60');
          if (originalHtml) btn.innerHTML = originalHtml;
        }
      }
    }

    async function copyQuickActionInviteUrl() {
      if (!quickActionLastInviteUrl) return;
      try {
        await navigator.clipboard?.writeText(quickActionLastInviteUrl);
        if (typeof showToast === 'function') showToast('Tautan TTD berhasil disalin.', 'success');
      } catch (_) {}
    }

    function refreshSelectedWorkspace() {
      if (selectedDoctorId) {
        loadWorkspaceLazyData(selectedDoctorId, true);
        if (typeof showToast === 'function') showToast('Data anggota telah diperbarui.', 'info');
      }
    }

    function openSelectedDoctorFullDetail() {
      if (selectedDoctorId) {
        setDoctorsViewMode('workspace');
        selectWorkspaceDoctor(selectedDoctorId);
      }
    }

    let wsModalEditingEntryId = null;
    let wsModalEditingDocId = null;

    function openSelectedDoctorVerifyDocs() {
      if (!selectedDoctorId) return;
      wsModalEditingEntryId = null;
      wsModalEditingDocId = null;
      const doc = (LIVE_DATABASE_DOCTORS || []).find(d => d.id === selectedDoctorId) || null;
      const titleEl = document.getElementById('wsAllDocsTitle');
      const subEl = document.getElementById('wsAllDocsSubtitle');
      if (titleEl) titleEl.innerText = doc ? `Logbook & Berkas — ${doc.name}` : 'Logbook Kegiatan & Repositori Berkas';
      if (subEl) subEl.innerText = doc ? `${doc.pogiId || ''} • ${doc.branch || doc.province || ''}` : '-';
      const sEl = document.getElementById('wsModalSearchInput');
      if (sEl) sEl.value = '';
      const dEl = document.getElementById('wsModalDomainFilter');
      if (dEl) dEl.value = '';

      const modal = document.getElementById('wsAllDocsLogbookModal');
      if (modal) modal.classList.remove('hidden');

      if (!workspaceCache[selectedDoctorId]) {
        const bodyEl = document.getElementById('wsAllDocsModalBody');
        if (bodyEl) bodyEl.innerHTML = '<div class="col-span-full py-6 text-center text-slate-400">Memuat logbook &amp; berkas...</div>';
        loadWorkspaceLazyData(selectedDoctorId, true);
      } else {
        renderWsAllDocsModalBody();
      }
    }

    function closeWsAllDocsModal() {
      wsModalEditingEntryId = null;
      wsModalEditingDocId = null;
      const modal = document.getElementById('wsAllDocsLogbookModal');
      if (modal) modal.classList.add('hidden');
    }

    function startWsEntryEdit(entryId) {
      wsModalEditingEntryId = entryId || null;
      wsModalEditingDocId = null;
      renderWsAllDocsModalBody();
    }

    function cancelWsModalEdit() {
      wsModalEditingEntryId = null;
      wsModalEditingDocId = null;
      renderWsAllDocsModalBody();
    }

    function startWsDocEdit(docId) {
      wsModalEditingDocId = docId || null;
      wsModalEditingEntryId = null;
      renderWsAllDocsModalBody();
    }

    function normalizeApiDomainEnum(label) {
      const upper = String(label || '').toUpperCase();
      if (upper.includes('PELAYANAN')) return 'PELAYANAN';
      if (upper.includes('PENGABDIAN')) return 'PENGABDIAN';
      return 'PEMBELAJARAN';
    }

    async function saveWsEntryEdit(e, doctorId, entryId) {
      e.preventDefault();
      const titleEl = document.getElementById(`wsEditEntryTitle-${entryId}`);
      const domainEl = document.getElementById(`wsEditEntryDomain-${entryId}`);
      const dateEl = document.getElementById(`wsEditEntryDate-${entryId}`);
      const creditEl = document.getElementById(`wsEditEntryCredit-${entryId}`);
      const btn = document.getElementById(`wsEditEntrySaveBtn-${entryId}`);
      if (!titleEl || !domainEl || !dateEl || !creditEl) return;

      if (btn) {
        btn.disabled = true;
        btn.innerText = 'Menyimpan...';
      }
      try {
        const res = await fetch(`/doctors/${encodeURIComponent(doctorId)}/entries/${encodeURIComponent(entryId)}`, {
          method: 'PUT',
          headers: {
            'Content-Type': 'application/json',
            'Accept': 'application/json',
            'X-CSRF-TOKEN': (window.__POGI_DOCTORS_CONFIG__?.csrfToken || document.querySelector("meta[name=csrf-token]")?.content || "")
          },
          body: JSON.stringify({
            title: titleEl.value.trim(),
            domain: domainEl.value,
            activity_date: dateEl.value,
            credit_amount: Number(creditEl.value || 0),
          })
        });
        const payload = await res.json().catch(() => ({}));
        if (!res.ok || !payload.success) {
          throw new Error(payload.message || 'Gagal memperbarui kegiatan SKP.');
        }
        wsModalEditingEntryId = null;
        syncLocalDoctorStatsFromResponse(doctorId, payload.data);
        invalidateWorkspaceCache();
        applyDoctorFilters();
        await loadWorkspaceLazyData(doctorId, true);
        if (typeof showToast === 'function') showToast(payload.message || 'Kegiatan SKP diperbarui.', 'success');
      } catch (err) {
        if (typeof showToast === 'function') showToast(pogiFormatError(err, 'Gagal memperbarui kegiatan SKP.'), 'error');
        if (btn) {
          btn.disabled = false;
          btn.innerText = 'Simpan';
        }
      }
    }

    async function deleteWsEntry(doctorId, entryId, entryTitle) {
      const ok = await window.pogiConfirm({
        title: 'Hapus Entri Kegiatan SKP',
        message: `Hapus "${entryTitle}" dari logbook? Akumulasi SKP dokter akan dihitung ulang otomatis.`,
        confirmText: 'Ya, Hapus',
        cancelText: 'Batal',
      });
      if (!ok) return;

      try {
        const res = await fetch(`/doctors/${encodeURIComponent(doctorId)}/entries/${encodeURIComponent(entryId)}`, {
          method: 'DELETE',
          headers: {
            'Accept': 'application/json',
            'X-CSRF-TOKEN': (window.__POGI_DOCTORS_CONFIG__?.csrfToken || document.querySelector("meta[name=csrf-token]")?.content || "")
          }
        });
        const payload = await res.json().catch(() => ({}));
        if (!res.ok || !payload.success) {
          throw new Error(payload.message || 'Gagal menghapus kegiatan SKP.');
        }
        if (wsModalEditingEntryId === entryId) wsModalEditingEntryId = null;
        syncLocalDoctorStatsFromResponse(doctorId, payload.data);
        invalidateWorkspaceCache();
        applyDoctorFilters();
        await loadWorkspaceLazyData(doctorId, true);
        if (typeof showToast === 'function') showToast(payload.message || 'Kegiatan SKP berhasil dihapus.', 'success');
      } catch (err) {
        if (typeof showToast === 'function') showToast(pogiFormatError(err, 'Gagal menghapus kegiatan SKP.'), 'error');
      }
    }

    async function saveWsDocEdit(e, doctorId, docId, hasEntry) {
      e.preventDefault();
      const nameEl = document.getElementById(`wsEditDocName-${docId}`);
      const urlEl = document.getElementById(`wsEditDocUrl-${docId}`);
      const domainEl = document.getElementById(`wsEditDocDomain-${docId}`);
      const creditEl = document.getElementById(`wsEditDocCredit-${docId}`);
      const btn = document.getElementById(`wsEditDocSaveBtn-${docId}`);
      if (!nameEl || !urlEl) return;

      const bodyPayload = {
        file_name: nameEl.value.trim(),
        google_drive_url: urlEl.value.trim(),
      };
      if (hasEntry && domainEl && creditEl) {
        bodyPayload.domain = domainEl.value;
        bodyPayload.credit_amount = Number(creditEl.value || 0);
      }

      if (btn) {
        btn.disabled = true;
        btn.innerText = 'Menyimpan...';
      }
      try {
        const res = await fetch(`/doctors/${encodeURIComponent(doctorId)}/documents/${encodeURIComponent(docId)}`, {
          method: 'PUT',
          headers: {
            'Content-Type': 'application/json',
            'Accept': 'application/json',
            'X-CSRF-TOKEN': (window.__POGI_DOCTORS_CONFIG__?.csrfToken || document.querySelector("meta[name=csrf-token]")?.content || "")
          },
          body: JSON.stringify(bodyPayload)
        });
        const payload = await res.json().catch(() => ({}));
        if (!res.ok || !payload.success) {
          throw new Error(payload.message || 'Gagal memperbarui berkas.');
        }
        wsModalEditingDocId = null;
        syncLocalDoctorStatsFromResponse(doctorId, payload.data);
        invalidateWorkspaceCache();
        applyDoctorFilters();
        await loadWorkspaceLazyData(doctorId, true);
        if (typeof showToast === 'function') showToast(payload.message || 'Berkas berhasil diperbarui.', 'success');
      } catch (err) {
        if (typeof showToast === 'function') showToast(pogiFormatError(err, 'Gagal memperbarui berkas.'), 'error');
        if (btn) {
          btn.disabled = false;
          btn.innerText = 'Simpan';
        }
      }
    }

    async function deleteWsDoc(doctorId, docId, fileName) {
      const ok = await window.pogiConfirm({
        title: 'Hapus Berkas Bukti SKP',
        message: `Hapus berkas "${fileName}" dari repositori dokter? Status pending/kelengkapan akan diperbarui.`,
        confirmText: 'Ya, Hapus',
        cancelText: 'Batal',
      });
      if (!ok) return;

      try {
        const res = await fetch(`/doctors/${encodeURIComponent(doctorId)}/documents/${encodeURIComponent(docId)}`, {
          method: 'DELETE',
          headers: {
            'Accept': 'application/json',
            'X-CSRF-TOKEN': (window.__POGI_DOCTORS_CONFIG__?.csrfToken || document.querySelector("meta[name=csrf-token]")?.content || "")
          }
        });
        const payload = await res.json().catch(() => ({}));
        if (!res.ok || !payload.success) {
          throw new Error(payload.message || 'Gagal menghapus berkas.');
        }
        if (wsModalEditingDocId === docId) wsModalEditingDocId = null;
        syncLocalDoctorStatsFromResponse(doctorId, payload.data);
        invalidateWorkspaceCache();
        applyDoctorFilters();
        await loadWorkspaceLazyData(doctorId, true);
        if (typeof showToast === 'function') showToast(payload.message || 'Berkas berhasil dihapus.', 'success');
      } catch (err) {
        if (typeof showToast === 'function') showToast(pogiFormatError(err, 'Gagal menghapus berkas.'), 'error');
      }
    }

    function renderWsAllDocsModalBody() {
      const bodyEl = document.getElementById('wsAllDocsModalBody');
      if (!bodyEl || !selectedDoctorId) return;
      const data = workspaceCache[selectedDoctorId] || wsCurrentRemoteData || null;
      if (!data) {
        bodyEl.innerHTML = '<div class="col-span-full py-6 text-center text-slate-400">Memuat data dokter...</div>';
        return;
      }

      const q = String((document.getElementById('wsModalSearchInput') && document.getElementById('wsModalSearchInput').value) || '').trim().toLowerCase();
      const domFilter = String((document.getElementById('wsModalDomainFilter') && document.getElementById('wsModalDomainFilter').value) || '').toLowerCase();
      const allEntries = Array.isArray(data.entries) ? data.entries : [];
      const allDocs = Array.isArray(data.documents) ? data.documents : [];
      const canManageDocs = CAN_CHANGE_DOC_STATUS || CAN_UPLOAD_WORKSPACE_DOC;
      const safeDocIdOwner = escapeHtml(selectedDoctorId);

      const matchItem = (it, isDoc) => {
        if (domFilter) {
          const dom = String(it.category || it.domain || '').toLowerCase();
          if (!dom.includes(domFilter)) return false;
        }
        if (q) {
          const text = isDoc
            ? `${it.file_name || it.filename || ''} ${it.category || it.domain || ''}`.toLowerCase()
            : `${it.title || ''} ${it.category || it.domain || ''} ${it.organizer || ''}`.toLowerCase();
          if (!text.includes(q)) return false;
        }
        return true;
      };

      const entries = allEntries.filter(e => matchItem(e, false));
      const docs = allDocs.filter(d => matchItem(d, true));

      const entriesHtml = entries.length === 0
        ? '<div class="p-4 rounded-xl bg-slate-50 border border-slate-200/70 text-slate-500 text-center">Tidak ada entri kegiatan yang cocok.</div>'
        : entries.map(e => {
            const safeEntryId = escapeHtml(e.id);
            const domEnum = normalizeApiDomainEnum(e.domain || e.category);
            const st = String(e.status || '').toUpperCase();
            const isVerified = (st === 'DONE' || st === 'VERIFIED');
            if (wsModalEditingEntryId === e.id && canManageDocs && !isVerified) {
              const rawDate = String(e.raw_date || '').slice(0, 10) || new Date().toISOString().slice(0, 10);
              return `
                <form onsubmit="saveWsEntryEdit(event, '${safeDocIdOwner}', '${safeEntryId}')" class="p-3 rounded-xl bg-teal-50/70 border border-[#16b3ac] space-y-2">
                  <div class="text-[10px] font-extrabold uppercase text-[#0f766e]">Edit Entri Kegiatan SKP</div>
                  <div>
                    <label for="wsEditEntryTitle-${safeEntryId}" class="block text-[10px] font-bold text-slate-700 mb-0.5">Judul Kegiatan</label>
                    <input id="wsEditEntryTitle-${safeEntryId}" type="text" required value="${escapeHtml(e.title || '')}" class="w-full h-8 px-2.5 rounded-lg bg-white border border-slate-300 text-xs text-slate-900 focus:outline-none focus:border-[#16b3ac]" />
                  </div>
                  <div class="grid grid-cols-3 gap-2">
                    <div>
                      <label for="wsEditEntryDomain-${safeEntryId}" class="block text-[10px] font-bold text-slate-700 mb-0.5">Ranah</label>
                      <select id="wsEditEntryDomain-${safeEntryId}" class="w-full h-8 px-2 rounded-lg bg-white border border-slate-300 text-[11px] font-semibold text-slate-800 focus:outline-none focus:border-[#16b3ac]">
                        <option value="PEMBELAJARAN" ${domEnum === 'PEMBELAJARAN' ? 'selected' : ''}>Pembelajaran</option>
                        <option value="PELAYANAN" ${domEnum === 'PELAYANAN' ? 'selected' : ''}>Pelayanan</option>
                        <option value="PENGABDIAN" ${domEnum === 'PENGABDIAN' ? 'selected' : ''}>Pengabdian</option>
                      </select>
                    </div>
                    <div>
                      <label for="wsEditEntryDate-${safeEntryId}" class="block text-[10px] font-bold text-slate-700 mb-0.5">Tanggal</label>
                      <input id="wsEditEntryDate-${safeEntryId}" type="date" required value="${escapeHtml(rawDate)}" class="w-full h-8 px-2 rounded-lg bg-white border border-slate-300 text-[11px] text-slate-800 focus:outline-none focus:border-[#16b3ac]" />
                    </div>
                    <div>
                      <label for="wsEditEntryCredit-${safeEntryId}" class="block text-[10px] font-bold text-slate-700 mb-0.5">SKP</label>
                      <input id="wsEditEntryCredit-${safeEntryId}" type="number" step="0.5" min="0" max="160" required value="${Number(e.credit || 0)}" class="w-full h-8 px-2 rounded-lg bg-white border border-slate-300 text-[11px] font-mono font-bold text-slate-900 focus:outline-none focus:border-[#16b3ac]" />
                    </div>
                  </div>
                  <div class="flex items-center justify-end gap-1.5 pt-1">
                    <button type="button" onclick="cancelWsModalEdit()" class="px-2.5 py-1 rounded-lg bg-white border border-slate-200 text-slate-600 text-[11px] font-bold cursor-pointer">Batal</button>
                    <button type="submit" id="wsEditEntrySaveBtn-${safeEntryId}" class="px-3 py-1 rounded-lg bg-[#0f766e] hover:bg-[#16b3ac] text-white text-[11px] font-extrabold cursor-pointer">Simpan</button>
                  </div>
                </form>
              `;
            }

            const badgeCls = e.statusClass || (st === 'DONE' ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : (st === 'REJECTED' ? 'bg-rose-50 text-rose-700 border-rose-200' : 'bg-amber-50 text-amber-700 border-amber-200'));
            const stLbl = e.statusLabel || formatEntryStatusLabel(e.status);
            return `
              <div class="p-3 rounded-xl bg-slate-50 border border-slate-200/80 space-y-1.5">
                <div class="flex items-start justify-between gap-2">
                  <div class="min-w-0">
                    <div class="font-bold text-slate-900 leading-snug break-words">${escapeHtml(e.title)}</div>
                    <div class="text-[10px] text-slate-500 mt-0.5">${escapeHtml(formatDomainLabel(e.domain))} &bull; Thn ${Number(e.cycle_year || 1)} (${escapeHtml(e.date)})</div>
                  </div>
                  <span class="font-mono font-black text-[#0f766e] shrink-0">+${formatNumberID(e.credit)} SKP</span>
                </div>
                <div class="flex items-center justify-between gap-2 flex-wrap pt-1 border-t border-slate-200/60">
                  <div class="flex items-center gap-2 flex-wrap">
                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold border ${badgeCls}">${escapeHtml(stLbl)}</span>
                    <span class="text-[10px] font-semibold ${e.has_document ? 'text-emerald-700' : 'text-slate-400'}">${e.has_document ? 'Bukti Terlampir' : 'Belum Ada Berkas'}</span>
                  </div>
                  ${(canManageDocs && !isVerified) ? `
                    <div class="flex items-center gap-1 shrink-0 rbac-operational">
                      <button type="button" onclick="startWsEntryEdit('${safeEntryId}')" aria-label="Edit kegiatan ${escapeHtml(e.title)}" class="px-2 py-1 rounded-lg bg-white hover:bg-teal-50 border border-slate-200 text-slate-700 hover:text-[#0f766e] text-[10px] font-bold inline-flex items-center gap-1 cursor-pointer">
                        <span class="material-symbols-outlined text-xs">edit</span>
                        <span>Edit</span>
                      </button>
                      <button type="button" data-doc-owner="${safeDocIdOwner}" data-entry-id="${safeEntryId}" data-entry-title="${escapeHtml(e.title || 'Kegiatan SKP')}" onclick="deleteWsEntry(this.dataset.docOwner, this.dataset.entryId, this.dataset.entryTitle)" aria-label="Hapus kegiatan ${escapeHtml(e.title)}" class="px-2 py-1 rounded-lg bg-white hover:bg-rose-50 border border-rose-200/80 text-rose-700 text-[10px] font-bold inline-flex items-center gap-1 cursor-pointer">
                        <span class="material-symbols-outlined text-xs">delete</span>
                        <span>Hapus</span>
                      </button>
                    </div>` : ''}
                </div>
              </div>
            `;
          }).join('');

      const docsHtml = docs.length === 0
        ? '<div class="p-4 rounded-xl bg-slate-50 border border-slate-200/70 text-slate-500 text-center">Belum ada berkas bukti yang cocok.</div>'
        : docs.map(d => {
            const fname = d.filename || d.file_name || 'Berkas';
            const cat = formatDomainLabel(d.category || d.domain || 'Pembelajaran');
            const drive = d.driveUrl || d.google_drive_url || d.drive_url || '';
            const st = String(d.status || 'NOT_SUBMITTED').toUpperCase();
            const isVerifiedDoc = (st === 'DONE' || st === 'VERIFIED');
            const safeItemId = escapeHtml(d.id);
            const hasEntry = !!d.skp_entry_id;
            const domEnum = normalizeApiDomainEnum(d.domain || d.category);

            if (wsModalEditingDocId === d.id && canManageDocs && !isVerifiedDoc) {
              return `
                <form onsubmit="saveWsDocEdit(event, '${safeDocIdOwner}', '${safeItemId}', ${hasEntry})" class="p-3 rounded-xl bg-teal-50/70 border border-[#16b3ac] space-y-2">
                  <div class="text-[10px] font-extrabold uppercase text-[#0f766e]">Edit Berkas Bukti SKP</div>
                  <div>
                    <label for="wsEditDocName-${safeItemId}" class="block text-[10px] font-bold text-slate-700 mb-0.5">Nama Berkas</label>
                    <input id="wsEditDocName-${safeItemId}" type="text" required value="${escapeHtml(fname)}" class="w-full h-8 px-2.5 rounded-lg bg-white border border-slate-300 text-xs text-slate-900 focus:outline-none focus:border-[#16b3ac]" />
                  </div>
                  <div>
                    <label for="wsEditDocUrl-${safeItemId}" class="block text-[10px] font-bold text-slate-700 mb-0.5">Tautan Google Drive</label>
                    <input id="wsEditDocUrl-${safeItemId}" type="url" required value="${escapeHtml(drive)}" class="w-full h-8 px-2.5 rounded-lg bg-white border border-slate-300 text-xs text-slate-800 focus:outline-none focus:border-[#16b3ac]" />
                  </div>
                  ${hasEntry ? `
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                      <div>
                        <label for="wsEditDocDomain-${safeItemId}" class="block text-[10px] font-bold text-slate-700 mb-0.5">Ranah</label>
                        <select id="wsEditDocDomain-${safeItemId}" class="w-full h-8 px-2 rounded-lg bg-white border border-slate-300 text-[11px] font-semibold text-slate-800 focus:outline-none focus:border-[#16b3ac]">
                          <option value="PEMBELAJARAN" ${domEnum === 'PEMBELAJARAN' ? 'selected' : ''}>Pembelajaran</option>
                          <option value="PELAYANAN" ${domEnum === 'PELAYANAN' ? 'selected' : ''}>Pelayanan</option>
                          <option value="PENGABDIAN" ${domEnum === 'PENGABDIAN' ? 'selected' : ''}>Pengabdian</option>
                        </select>
                      </div>
                      <div>
                        <label for="wsEditDocCredit-${safeItemId}" class="block text-[10px] font-bold text-slate-700 mb-0.5">Kredit SKP</label>
                        <input id="wsEditDocCredit-${safeItemId}" type="number" step="0.5" min="0" max="160" required value="${Number(d.skpValue || 0)}" class="w-full h-8 px-2 rounded-lg bg-white border border-slate-300 text-[11px] font-mono font-bold text-slate-900 focus:outline-none focus:border-[#16b3ac]" />
                      </div>
                    </div>` : ''}
                  <div class="flex items-center justify-end gap-1.5 pt-1">
                    <button type="button" onclick="cancelWsModalEdit()" class="px-2.5 py-1 rounded-lg bg-white border border-slate-200 text-slate-600 text-[11px] font-bold cursor-pointer">Batal</button>
                    <button type="submit" id="wsEditDocSaveBtn-${safeItemId}" class="px-3 py-1 rounded-lg bg-[#0f766e] hover:bg-[#16b3ac] text-white text-[11px] font-extrabold cursor-pointer">Simpan</button>
                  </div>
                </form>
              `;
            }

            const stSelector = (CAN_CHANGE_DOC_STATUS && !isVerifiedDoc)
              ? `<select onchange="handleWsDocStatusChange('${safeDocIdOwner}', '${safeItemId}', this.value)" aria-label="Status dokumen" class="h-9 min-h-[36px] px-2 rounded-lg bg-white border border-slate-300 text-xs sm:text-[11px] font-bold text-slate-800 focus:outline-none focus:ring-1 focus:ring-[#16b3ac] cursor-pointer">
                  <option value="NOT_SUBMITTED" ${st === 'NOT_SUBMITTED' ? 'selected' : ''}>Draf / Belum Diajukan</option>
                  <option value="SUBMITTED" ${st === 'SUBMITTED' || st === 'PENDING' ? 'selected' : ''}>Menunggu Verifikasi</option>
                  <option value="DONE" ${st === 'DONE' ? 'selected' : ''}>Disahkan (Kemenkes)</option>
                  <option value="REJECTED" ${st === 'REJECTED' ? 'selected' : ''}>Ditolak / Perbaikan</option>
                </select>`
              : `<span class="px-2 py-0.5 rounded-full text-[10px] font-bold border ${isVerifiedDoc ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : (st === 'REJECTED' ? 'bg-rose-50 text-rose-700 border-rose-200' : 'bg-amber-50 text-amber-800 border-amber-200')}">${isVerifiedDoc ? '&check; Disahkan (Kemenkes)' : escapeHtml(formatEntryStatusLabel(st))}</span>`;
            return `
              <div class="p-3 rounded-xl bg-slate-50 border border-slate-200/80 space-y-2">
                <div class="flex items-start justify-between gap-2">
                  <div class="min-w-0">
                    <div class="font-bold text-slate-900 break-words">${escapeHtml(fname)}</div>
                    <div class="text-[10px] text-slate-500 mt-0.5">${escapeHtml(cat)} &bull; Thn ${Number(d.cycle_year || 1)} &bull; ${escapeHtml(d.uploadedInternal || d.uploaded_at || '-')}</div>
                  </div>
                  <span class="font-mono font-bold text-[#0f766e] shrink-0">+${formatNumberID(d.skpValue || 0)} SKP</span>
                </div>
                <div class="flex items-center justify-between gap-2 flex-wrap pt-1.5 border-t border-slate-200/70">
                  <div>${stSelector}</div>
                  <div class="flex items-center gap-1.5 flex-wrap shrink-0">
                    <button type="button" data-file-name="${escapeHtml(fname)}" data-cat="${escapeHtml(cat)}" data-drive-url="${escapeHtml(drive)}" data-skp="${Number(d.skpValue || 0)}" onclick="openWsDocPreviewModal(this.dataset.fileName, this.dataset.cat, this.dataset.driveUrl, Number(this.dataset.skp || 0))" class="px-2 py-1 rounded-lg bg-white hover:bg-slate-100 border border-slate-200 text-slate-700 font-bold text-[10px] cursor-pointer">Pratinjau</button>
                    ${window.pogiSafeHttpUrl(drive) ? `<a href="${escapeHtml(window.pogiSafeHttpUrl(drive))}" target="_blank" rel="noopener noreferrer" class="px-2 py-1 rounded-lg bg-white border border-slate-200 text-[#0f766e] font-bold text-[10px] hover:bg-emerald-50">G-Drive &rarr;</a>` : ''}
                    ${(canManageDocs && !isVerifiedDoc) ? `
                      <button type="button" onclick="startWsDocEdit('${safeItemId}')" aria-label="Edit berkas ${escapeHtml(fname)}" class="px-2 py-1 rounded-lg bg-white hover:bg-teal-50 border border-slate-200 text-slate-700 hover:text-[#0f766e] text-[10px] font-bold inline-flex items-center gap-0.5 cursor-pointer rbac-operational">
                        <span class="material-symbols-outlined text-xs">edit</span>
                        <span>Edit</span>
                      </button>
                      <button type="button" data-doc-owner="${safeDocIdOwner}" data-doc-id="${safeItemId}" data-file-name="${escapeHtml(fname)}" onclick="deleteWsDoc(this.dataset.docOwner, this.dataset.docId, this.dataset.fileName)" aria-label="Hapus berkas ${escapeHtml(fname)}" class="px-2 py-1 rounded-lg bg-white hover:bg-rose-50 border border-rose-200/80 text-rose-700 text-[10px] font-bold inline-flex items-center gap-0.5 cursor-pointer rbac-operational">
                        <span class="material-symbols-outlined text-xs">delete</span>
                        <span>Hapus</span>
                      </button>` : ''}
                  </div>
                </div>
              </div>
            `;
          }).join('');

      bodyEl.innerHTML = `
        <div class="space-y-2">
          <div class="font-black text-slate-700 uppercase text-[10px]">Logbook Kegiatan SKP (${entries.length})</div>
          <div class="space-y-2">${entriesHtml}</div>
        </div>
        <div class="space-y-2">
          <div class="font-black text-slate-700 uppercase text-[10px]">Repositori Berkas Cloud (${docs.length})</div>
          <div class="space-y-2">${docsHtml}</div>
        </div>
      `;
    }

    function openSelectedDoctorVerifyModal() {
      if (selectedDoctorId) openDoctorDetailModal(selectedDoctorId);
    }

    function sendSelectedDoctorReminder(channel) {
      sendDoctorReminder(channel);
    }

    function renderDoctorTable(customList, resetPage = true, isServerPage = false) {
      if (resetPage) {
        doctorPagination.page = 1;
        workspaceVisibleCount = WORKSPACE_BATCH_SIZE;
        const wsContainer = document.getElementById('workspaceDoctorList');
        if (wsContainer) wsContainer.scrollTop = 0;
      }
      const allDoctors = customList || LIVE_DATABASE_DOCTORS || [];
      currentFilteredDoctors = allDoctors;

      let totalPages = 1;
      let start = 0;
      let end = allDoctors.length;
      let pageDoctors = allDoctors;

      if (isServerPage && serverDoctorMeta) {
        doctorPagination.total = Number(serverDoctorMeta.total || allDoctors.length);
        doctorPagination.page = Number(serverDoctorMeta.page || 1);
        const srvPerPage = Number(serverDoctorMeta.per_page || doctorPagination.limit || 25);
        totalPages = Math.max(1, Number(serverDoctorMeta.last_page || Math.ceil(doctorPagination.total / srvPerPage)));
        start = (doctorPagination.page - 1) * srvPerPage;
        end = Math.min(start + allDoctors.length, doctorPagination.total);
        pageDoctors = allDoctors;
      } else {
        doctorPagination.total = allDoctors.length;
        totalPages = Math.max(1, Math.ceil(doctorPagination.total / doctorPagination.limit));
        if (doctorPagination.page > totalPages) doctorPagination.page = totalPages;
        if (doctorPagination.page < 1) doctorPagination.page = 1;
        start = (doctorPagination.page - 1) * doctorPagination.limit;
        end = Math.min(start + doctorPagination.limit, doctorPagination.total);
        pageDoctors = allDoctors.slice(start, end);
      }

      const headingTotalCount = document.getElementById('headingTotalCount');
      if (headingTotalCount) headingTotalCount.innerText = `${doctorPagination.total} Anggota`;

      // Sinkronkan ringkasan atas dan tab pipeline secara live saat verifikasi / mutasi terjadi
      if (typeof LIVE_DATABASE_DOCTORS !== 'undefined' && Array.isArray(LIVE_DATABASE_DOCTORS)) {
        const totalLoaded = LIVE_DATABASE_DOCTORS.length;
        const completeLoaded = LIVE_DATABASE_DOCTORS.filter(x => x.status === 'Complete' || x.status === 'COMPLETE' || x.rawStatus === 'COMPLETE').length;
        const incompleteLoaded = Math.max(0, totalLoaded - completeLoaded);
        const pendingLoaded = LIVE_DATABASE_DOCTORS.filter(x => Number(x.pendingCredits || 0) > 0).length;
        if (!POGI_SERVER_PAGINATION || !POGI_SERVER_PAGINATION.enabled) {
          const elT = document.getElementById('stripTotalDocsCount'); if (elT) elT.innerText = String(totalLoaded);
          const elC = document.getElementById('stripCompleteCount'); if (elC) elC.innerText = String(completeLoaded);
          const elI = document.getElementById('stripIncompleteCount'); if (elI) elI.innerText = String(incompleteLoaded);
          const cAll = document.getElementById('pipe-count-all'); if (cAll) cAll.innerText = String(totalLoaded);
          const cInc = document.getElementById('pipe-count-incomplete'); if (cInc) cInc.innerText = String(incompleteLoaded);
          const cCom = document.getElementById('pipe-count-complete'); if (cCom) cCom.innerText = String(completeLoaded);
          const cPen = document.getElementById('pipe-count-pending'); if (cPen) cPen.innerText = String(pendingLoaded);
        }
      }

      // Pastikan selectedDoctorId selalu valid dalam daftar terfilter
      if (allDoctors.length > 0 && !allDoctors.some(d => d.id === selectedDoctorId)) {
        selectedDoctorId = allDoctors[0].id;
      }

      // Render Master-Detail Workspace View
      renderWorkspaceListOnly();
      renderSelectedDoctorCanvas();

      // Render Classic Table View & Mobile Cards
      const tbody = document.getElementById('doctorsDirectoryTableBody') || document.getElementById('doctorsTableBody');
      const mobileContainer = document.getElementById('doctorsDirectoryMobileCards');

      if (pageDoctors.length === 0) {
        if (tbody) {
          tbody.innerHTML = `
            <tr>
              <td colspan="10" class="py-14 px-4 text-center">
                <div class="flex flex-col items-center justify-center gap-2.5 max-w-sm mx-auto">
                  <div class="w-12 h-12 rounded-2xl bg-slate-50 border border-slate-200/80 text-slate-400 flex items-center justify-center shadow-2xs">
                    <span class="material-symbols-outlined text-2xl">person_off</span>
                  </div>
                  <div class="font-bold text-sm text-slate-800">Tidak Ada Data Dokter</div>
                  <p class="text-xs text-slate-500 leading-relaxed">Tidak ditemukan dokter yang sesuai dengan kriteria filter atau pencarian saat ini.</p>
                </div>
              </td>
            </tr>
          `;
        }
        if (mobileContainer) {
          mobileContainer.innerHTML = `<div class="py-8 px-4 text-center text-xs text-slate-500">Tidak Ada Data Dokter</div>`;
        }
      } else {
        if (tbody) {
          tbody.innerHTML = pageDoctors.map(d => {
            const stats = calculateDoctorStats(d);
            const pendingVal = stats.pendingCredits;
            const lastAct = stats.lastActivity;
            return `
              <tr role="button" tabindex="0" class="hover:bg-slate-50/90 transition cursor-pointer" onclick="openDoctorDetail('${d.id}')">
                <td class="py-2.5 px-2.5 xl:px-3">
                  <div class="font-bold text-slate-900 text-xs leading-snug max-w-[190px] break-words">${escapeHtml(d.name)}</div>
                  <div class="text-[10px] text-slate-500 mt-0.5 flex flex-wrap items-center gap-x-1.5 gap-y-0.5">
                    <span class="font-mono">STR: ${escapeHtml(d.strNumber || '-')}</span>
                    <span class="text-indigo-600 font-semibold">PIC: ${escapeHtml(d.assignedTo || 'Belum Ditentukan')}</span>
                  </div>
                </td>
                <td class="py-2.5 px-2.5 whitespace-nowrap">
                  <div class="text-xs font-semibold text-slate-800">${formatNumberID(stats.achieved)} <span class="text-slate-400 font-normal">/</span> ${formatNumberID(stats.target)}</div>
                </td>
                <td class="py-2.5 px-2 text-center whitespace-nowrap">${pendingVal > 0 ? `<span class="text-amber-600 font-bold">${formatNumberID(pendingVal)}</span>` : `<span class="text-slate-400">—</span>`}</td>
                <td class="py-2.5 px-2 text-center whitespace-nowrap">
                  <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-black tracking-tight ${(d.currentYear || 0) >= 5 ? 'bg-purple-50 text-purple-700 border border-purple-200' : 'bg-sky-50 text-sky-700 border border-sky-200'}">
                    ${d.currentYear ? `Thn ${d.currentYear}` : '—'}
                  </span>
                </td>
                <td class="py-2.5 px-2 whitespace-nowrap">${renderDomainCell(stats.pengabdian.achieved, stats.pengabdian.target)}</td>
                <td class="py-2.5 px-2 whitespace-nowrap">${renderDomainCell(stats.pelayanan.achieved, stats.pelayanan.target)}</td>
                <td class="py-2.5 px-2 whitespace-nowrap">${renderDomainCell(stats.pembelajaran.achieved, stats.pembelajaran.target)}</td>
                <td class="py-2.5 px-2 text-center whitespace-nowrap">
                  <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold ${stats.isComplete ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-rose-50 text-rose-700 border border-rose-200'}">
                    ${stats.isComplete ? 'Complete' : 'Incomplete'}
                  </span>
                </td>
                <td class="py-2.5 px-2.5 text-slate-600 text-[11px] max-w-[115px] break-words">${escapeHtml(lastAct)}</td>
                ${(typeof CAN_QUICK_ACTION === 'undefined' || CAN_QUICK_ACTION) ? `
                <td class="py-2.5 px-2 text-center whitespace-nowrap">
                  <button type="button" onclick="event.stopPropagation(); openDoctorQuickActionModal('${d.id}', this)" aria-label="Aksi cepat ${escapeHtml(d.name)}" title="Aksi Cepat" class="text-slate-500 hover:text-[#0f766e] font-extrabold text-base tracking-widest px-2 py-1 rounded-lg hover:bg-teal-50 transition cursor-pointer">&hellip;</button>
                </td>
                ` : ''}
              </tr>
            `;
          }).join('');
        }
        if (mobileContainer) {
          mobileContainer.innerHTML = pageDoctors.map(d => {
            const stats = calculateDoctorStats(d);
            const pct = Math.min(100, Math.max(0, Math.round(stats.pct || 0)));
            const barColor = stats.isComplete ? 'bg-emerald-500' : (pct >= 50 ? 'bg-[#16b3ac]' : 'bg-amber-500');
            const primaryLoc = d.hospital && d.hospital !== '-' ? d.hospital : (d.branch || d.province || '-');
            const statusText = stats.isComplete ? 'Tuntas' : 'Belum Tuntas';
            return `
              <div role="button" tabindex="0" onclick="openDoctorDetail('${d.id}')" class="p-4 rounded-2xl bg-white border border-slate-200/80 shadow-2xs space-y-3 cursor-pointer active:scale-[0.995] transition">
                <div class="flex items-start justify-between gap-3">
                  <div class="min-w-0 flex-1">
                    <div class="font-extrabold text-slate-900 text-sm leading-snug truncate">${escapeHtml(d.name)}</div>
                    <div class="text-xs text-slate-500 truncate mt-0.5">${escapeHtml(primaryLoc)}</div>
                  </div>
                  <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold shrink-0 ${stats.isComplete ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-rose-50 text-rose-700 border border-rose-200'}">${statusText}</span>
                </div>

                <div class="w-full h-1.5 rounded-full bg-slate-100 overflow-hidden">
                  <div class="h-full rounded-full ${barColor}" style="width: ${pct}%"></div>
                </div>

                <div class="flex items-center justify-between gap-2 pt-1 text-xs">
                  <span class="font-bold text-slate-800 tabular-nums">${formatNumberID(stats.achieved)} / ${formatNumberID(stats.target)} SKP <span class="text-slate-400 font-semibold">(${pct}%)</span></span>
                  ${(typeof CAN_QUICK_ACTION === 'undefined' || CAN_QUICK_ACTION) ? `
                  <button type="button" onclick="event.stopPropagation(); openDoctorQuickActionModal('${d.id}', this)" aria-label="Aksi cepat ${escapeHtml(d.name)}" class="w-9 h-9 -mr-1 rounded-xl text-slate-500 hover:text-[#0f766e] hover:bg-teal-50 inline-flex items-center justify-center cursor-pointer transition shrink-0">
                    <span class="material-symbols-outlined text-xl">more_horiz</span>
                  </button>
                  ` : ''}
                </div>
              </div>
            `;
          }).join('');
        }
      }

      renderMedCredPaginationControls({
        containerId: 'doctorsDirectoryPagination',
        currentPage: doctorPagination.page,
        totalPages: totalPages,
        totalItems: doctorPagination.total,
        startIdx: doctorPagination.total === 0 ? 0 : start + 1,
        endIdx: end,
        itemLabel: `dokter (${doctorPagination.total} terdata nasional)`,
        onPageChangeFn: 'changeDoctorPage',
        onLimitChangeFn: 'setDoctorPageLimit',
        currentLimit: doctorPagination.limit,
        limits: [10, 25, 50, 200]
      });
    }

    let workspaceSortMode = 'priority';
    let activeWorkAgendaPreset = null;

    function getDoctorWorkPriority(d) {
      const stats = calculateDoctorStats(d);
      const pending = Number(d.pendingCredits || 0);
      const sipStat = d.sipStatus || 'AKTIF';
      const isUrgentCycle = !stats.isComplete && ((Number(d.currentYear || 1) >= 4) || stats.pct < 60);

      if (pending > 0) {
        return { score: 4000 + pending, label: `Verifikasi +${formatNumberID(pending)}`, cls: 'bg-amber-50 text-amber-800 border-amber-300' };
      }
      if (!stats.isComplete && (sipStat === 'EXPIRED' || sipStat === 'AKAN_HABIS')) {
        return { score: 3000 + (100 - stats.pct), label: 'SIP & SKP', cls: 'bg-sky-50 text-sky-800 border-sky-200' };
      }
      if (isUrgentCycle) {
        return { score: 2000 + (100 - stats.pct), label: 'Perlu Pengingat', cls: 'bg-rose-50 text-rose-700 border-rose-200' };
      }
      if (!stats.isComplete) {
        return { score: 1000 + (100 - stats.pct), label: 'Dalam Pemantauan', cls: 'bg-slate-100 text-slate-700 border-slate-200' };
      }
      return { score: 0, label: 'Siap Ajukan SIP', cls: 'bg-emerald-50 text-[#16b3ac] border-emerald-200' };
    }

    function renderAdminWorkAgenda() {
      const all = LIVE_DATABASE_DOCTORS || [];
      let pendingCount = 0;
      let urgentCount = 0;
      let sipCount = 0;

      all.forEach(d => {
        const stats = calculateDoctorStats(d);
        if (Number(d.pendingCredits || 0) > 0) pendingCount++;
        if (!stats.isComplete && (Number(d.currentYear || 1) >= 4 || stats.pct < 60)) urgentCount++;
        if (d.sipStatus === 'EXPIRED' || d.sipStatus === 'AKAN_HABIS') sipCount++;
      });

      const elPend = document.getElementById('agendaPendingCount');
      const elUrg = document.getElementById('agendaUrgentCount');
      const elSip = document.getElementById('agendaSipCount');
      if (elPend) elPend.innerText = pendingCount;
      if (elUrg) elUrg.innerText = urgentCount;
      if (elSip) elSip.innerText = sipCount;

      const now = new Date();
      const eom = new Date(now.getFullYear(), now.getMonth() + 1, 0);
      const daysLeft = Math.max(0, Math.ceil((eom.getTime() - now.getTime()) / (1000 * 60 * 60 * 24)));
      const eomStr = eom.toLocaleDateString('id-ID', { day: 'numeric', month: 'short', year: 'numeric' });
      const titleEl = document.getElementById('agendaCutoffDaysTitle');
      const subEl = document.getElementById('agendaCutoffScheduleSub');
      if (titleEl) titleEl.innerText = daysLeft === 0 ? 'Batas Akhir Bulan Ini!' : `${daysLeft} Hari Lagi`;
      if (subEl) subEl.innerText = `Tutup: ${eomStr} • H-7 & H-2`;

      document.querySelectorAll('.agenda-preset-card').forEach(btn => {
        const isActive = (btn.id === `agendaCard-${activeWorkAgendaPreset === 'sip_critical' ? 'sip' : activeWorkAgendaPreset}`);
        btn.classList.toggle('ring-2', isActive);
        btn.classList.toggle('ring-[#16b3ac]', isActive);
      });
    }

    function applyWorkAgendaPreset(preset) {
      if (activeWorkAgendaPreset === preset) {
        activeWorkAgendaPreset = null;
        resetDoctorFilters();
        return;
      }
      activeWorkAgendaPreset = preset;
      workspaceSortMode = 'priority';
      const sortBtn = document.getElementById('workspaceSortBtn');
      if (sortBtn) sortBtn.innerText = 'Urut: Prioritas';

      if (document.getElementById('statusFilter')) document.getElementById('statusFilter').value = 'ALL';
      if (document.getElementById('sipStatusFilter')) document.getElementById('sipStatusFilter').value = 'ALL';
      if (preset === 'pending') {
        setDoctorStatusPipeline('pending');
      } else if (preset === 'urgent') {
        setDoctorStatusPipeline('incomplete');
      } else if (preset === 'sip_critical') {
        currentPipelineFilter = 'all';
        applyDoctorFilters();
      }
      renderAdminWorkAgenda();
    }

    function toggleWorkspaceSort() {
      workspaceSortMode = workspaceSortMode === 'priority' ? 'name' : 'priority';
      const sortBtn = document.getElementById('workspaceSortBtn');
      if (sortBtn) {
        sortBtn.innerText = workspaceSortMode === 'priority' ? 'Urut: Prioritas' : 'Urut: Nama A–Z';
      }
      applyDoctorFilters();
    }

    async function handleInlineDocVerify(doctorId, docId, targetStatus) {
      let reason = '';
      if (targetStatus === 'REJECTED') {
        const inputReason = await window.pogiPrompt({
          title: 'Tolak Berkas Bukti SKP',
          message: 'Tuliskan alasan penolakan berkas agar dokter mengetahui perbaikan yang diperlukan (opsional):',
          defaultValue: 'Berkas tidak terbaca / tidak sesuai ranah SKP',
          confirmText: 'Tolak Berkas',
          cancelText: 'Batal',
        });
        if (inputReason === null) return;
        reason = inputReason;
      }

      const payload = { status: targetStatus, reason };
      if (targetStatus === 'DONE') {
        const creditInput = document.getElementById(`verifyCredit-${docId}`);
        if (creditInput && creditInput.value !== '') {
          payload.verified_credit_amount = Number(creditInput.value);
        }
      }

      try {
        const res = await fetch(`/doctors/${encodeURIComponent(doctorId)}/documents/${encodeURIComponent(docId)}/status`, {
          method: 'POST',
          headers: {
            'Content-Type': 'application/json',
            'Accept': 'application/json',
            'X-CSRF-TOKEN': (window.__POGI_DOCTORS_CONFIG__?.csrfToken || document.querySelector("meta[name=csrf-token]")?.content || "")
          },
          body: JSON.stringify(payload)
        });
        const data = await res.json();
        if (!res.ok || !data.success) {
          if (typeof showToast === 'function') showToast(data.message || 'Gagal memperbarui verifikasi berkas.', 'error');
          return;
        }

        if (data.data) {
          syncLocalDoctorStatsFromResponse(doctorId, data.data);
        }
        const doc = (LIVE_DATABASE_DOCTORS || []).find(d => d.id === doctorId);
        if (doc) doc.lastActivity = 'Baru saja diverifikasi';
        invalidateWorkspaceCache();
        bumpMyActionCounters();
        renderAdminWorkAgenda();
        if (selectedDoctorId === doctorId) {
          renderSelectedDoctorCanvas();
        }
        if (POGI_SERVER_PAGINATION && POGI_SERVER_PAGINATION.enabled) {
          fetchServerDoctorPage(doctorPagination.page || 1);
        } else {
          applyDoctorFilters();
        }
        if (typeof showToast === 'function') showToast(data.message || 'Status berkas diperbarui!', 'success');
      } catch (err) {
        if (typeof showToast === 'function') showToast('Gagal menghubungi server verifikasi.', 'error');
      }
    }

    let activeDoctorSearchCtrl = null;
    let serverDoctorMeta = null;

    async function fetchServerDoctorPage(pageNum = 1) {
      if (!POGI_SERVER_PAGINATION || !POGI_SERVER_PAGINATION.enabled || !POGI_SERVER_PAGINATION.api_url) return false;
      if (activeDoctorSearchCtrl) activeDoctorSearchCtrl.abort();
      activeDoctorSearchCtrl = new AbortController();

      const q = (document.getElementById('searchDoctorInput')?.value || '').trim();
      const picVal = document.getElementById('picFilter')?.value || 'ALL';
      const sipVal = document.getElementById('sipStatusFilter')?.value || 'ALL';
      const prov = document.getElementById('provinceFilter')?.value || 'ALL';
      const inst = document.getElementById('institutionFilter')?.value || 'ALL';
      let effStatus = document.getElementById('statusFilter')?.value || 'ALL';
      if (currentPipelineFilter === 'complete') effStatus = 'COMPLETE';
      else if (currentPipelineFilter === 'incomplete') effStatus = 'INCOMPLETE';
      else if (currentPipelineFilter === 'pending') effStatus = 'PENDING_REVIEW';
      else if (effStatus === 'Complete') effStatus = 'COMPLETE';
      else if (effStatus === 'Incomplete') effStatus = 'INCOMPLETE';

      const qs = new URLSearchParams({
        page: String(pageNum),
        per_page: String(doctorPagination.limit || 25),
        q,
        pic: picVal,
        sip_status: sipVal,
        province_id: prov,
        institution_id: inst,
        status: effStatus,
        pipeline: currentPipelineFilter || 'all',
        preset: activeWorkAgendaPreset || '',
      });

      try {
        const res = await fetch(`${POGI_SERVER_PAGINATION.api_url}?${qs.toString()}`, {
          headers: { 'Accept': 'application/json' },
          signal: activeDoctorSearchCtrl.signal,
        });
        const payload = await res.json();
        if (res.ok && payload.success && Array.isArray(payload.data)) {
          serverDoctorMeta = payload.meta || { total: payload.data.length, page: pageNum, per_page: doctorPagination.limit, last_page: 1 };
          const liveIndex = new Map((LIVE_DATABASE_DOCTORS || []).map((x, idx) => [x.id, idx]));
          payload.data.forEach(item => {
            if (liveIndex.has(item.id)) {
              Object.assign(LIVE_DATABASE_DOCTORS[liveIndex.get(item.id)], item);
            } else {
              LIVE_DATABASE_DOCTORS.push(item);
            }
          });
          renderDoctorTable(payload.data, false, true);
          renderAdminWorkAgenda();
          return true;
        }
      } catch (err) {
        if (err && err.name === 'AbortError') return true;
      }
      return false;
    }

    function applyDoctorFilters() {
      if (POGI_SERVER_PAGINATION && POGI_SERVER_PAGINATION.enabled) {
        fetchServerDoctorPage(1);
        return;
      }
      serverDoctorMeta = null;
      const q = (document.getElementById('searchDoctorInput') ? document.getElementById('searchDoctorInput').value : '').toLowerCase().trim();
      const picVal = document.getElementById('picFilter') ? document.getElementById('picFilter').value : 'ALL';
      const sipVal = document.getElementById('sipStatusFilter') ? document.getElementById('sipStatusFilter').value : 'ALL';
      const prov = document.getElementById('provinceFilter') ? document.getElementById('provinceFilter').value : 'ALL';
      const inst = document.getElementById('institutionFilter') ? document.getElementById('institutionFilter').value : 'ALL';
      const status = document.getElementById('statusFilter') ? document.getElementById('statusFilter').value : 'ALL';

      let list = [...(LIVE_DATABASE_DOCTORS || [])];

      if (activeWorkAgendaPreset === 'urgent') {
        list = list.filter(d => {
          const stats = calculateDoctorStats(d);
          return !stats.isComplete && (Number(d.currentYear || 1) >= 4 || stats.pct < 60);
        });
      } else if (activeWorkAgendaPreset === 'sip_critical') {
        list = list.filter(d => d.sipStatus === 'EXPIRED' || d.sipStatus === 'AKAN_HABIS');
      }

      if (currentPipelineFilter === 'complete') {
        list = list.filter(d => (d.status === 'Complete' || d.status === 'COMPLETE' || d.rawStatus === 'COMPLETE'));
      } else if (currentPipelineFilter === 'incomplete') {
        list = list.filter(d => (d.status !== 'Complete' && d.status !== 'COMPLETE' && d.rawStatus !== 'COMPLETE'));
      } else if (currentPipelineFilter === 'pending') {
        list = list.filter(d => Number(d.pendingCredits || 0) > 0);
      }

      if (q) {
        list = list.filter(d =>
          (d.name && d.name.toLowerCase().includes(q)) ||
          (d.pogiId && d.pogiId.toLowerCase().includes(q)) ||
          (d.strNumber && d.strNumber.toLowerCase().includes(q)) ||
          (d.sipNumber && d.sipNumber.toLowerCase().includes(q)) ||
          (d.email && d.email.toLowerCase().includes(q)) ||
          (d.nik && d.nik.includes(q)) ||
          (d.hospital && d.hospital.toLowerCase().includes(q)) ||
          (d.province && d.province.toLowerCase().includes(q)) ||
          (d.branch && d.branch.toLowerCase().includes(q)) ||
          (d.assignedTo && d.assignedTo.toLowerCase().includes(q))
        );
      }

      if (picVal && picVal !== 'ALL') {
        list = list.filter(d => (d.assignedPicId && d.assignedPicId === picVal) || (d.assignedTo && d.assignedTo === picVal));
      }

      if (sipVal && sipVal !== 'ALL') {
        list = list.filter(d => (d.sipStatus || 'AKTIF') === sipVal);
      }

      if (prov && prov !== 'ALL') {
        const provNorm = prov.trim().toLowerCase();
        list = list.filter(d =>
          (d.branchId && String(d.branchId).trim().toLowerCase() === provNorm) ||
          (d.provinceId && String(d.provinceId).trim().toLowerCase() === provNorm) ||
          (d.branch && d.branch.trim().toLowerCase() === provNorm) ||
          (d.province && d.province.trim().toLowerCase() === provNorm)
        );
      }

      if (inst && inst !== 'ALL') {
        const instNorm = inst.trim().toLowerCase();
        list = list.filter(d =>
          (d.institutionId && String(d.institutionId).trim().toLowerCase() === instNorm) ||
          (d.hospital && d.hospital.trim().toLowerCase() === instNorm) ||
          (d.institution && d.institution.trim().toLowerCase() === instNorm)
        );
      }

      if (status && status !== 'ALL') {
        list = list.filter(d => {
          const isComp = (d.status === 'Complete' || d.status === 'COMPLETE' || d.rawStatus === 'COMPLETE');
          return status === 'Complete' ? isComp : !isComp;
        });
      }

      if (workspaceSortMode === 'priority') {
        list.sort((a, b) => {
          const diff = getDoctorWorkPriority(b).score - getDoctorWorkPriority(a).score;
          if (diff !== 0) return diff;
          return (a.name || '').localeCompare(b.name || '');
        });
      } else {
        list.sort((a, b) => (a.name || '').localeCompare(b.name || ''));
      }

      renderAdminWorkAgenda();
      renderDoctorTable(list, true);
    }

    function resetDoctorFilters() {
      activeWorkAgendaPreset = null;
      mobileWorkspaceDetailOpen = false;
      syncMobileWorkspaceColumns();
      if (document.getElementById('searchDoctorInput')) document.getElementById('searchDoctorInput').value = '';
      if (document.getElementById('topGlobalSearchInput')) document.getElementById('topGlobalSearchInput').value = '';
      if (document.getElementById('picFilter')) document.getElementById('picFilter').value = 'ALL';
      if (document.getElementById('sipStatusFilter')) document.getElementById('sipStatusFilter').value = 'ALL';
      if (document.getElementById('institutionFilter')) document.getElementById('institutionFilter').value = 'ALL';
      if (document.getElementById('provinceFilter') && !document.getElementById('provinceFilter').disabled) {
        document.getElementById('provinceFilter').value = 'ALL';
      }
      if (document.getElementById('statusFilter')) document.getElementById('statusFilter').value = 'ALL';
      if (typeof window.pogiSyncSelect2 === 'function') {
        window.pogiSyncSelect2('#picFilter, #sipStatusFilter, #statusFilter, #institutionFilter, #provinceFilter');
      }
      setDoctorStatusPipeline('all');
    }

    function triggerDoctorsPdfExport(customList) {
      const targetList = Array.isArray(customList) ? customList : currentFilteredDoctors;
      if (typeof window.PogiPdfExporter !== 'undefined' && typeof window.PogiPdfExporter.exportDoctors === 'function') {
        window.PogiPdfExporter.exportDoctors(targetList);
      } else if (typeof PogiPdfExporter !== 'undefined') {
        const list = targetList || LIVE_DATABASE_DOCTORS || [];
        const esc = (v) => typeof window.pogiEscapeHtml === 'function' ? window.pogiEscapeHtml(v) : String(v ?? '');
        PogiPdfExporter.printDocument({
          title: 'Direktori Kecukupan SKP Anggota POGI',
          subtitle: 'Standar 160 SKP / 5 Tahun (KMK 1111/2026)',
          orientation: 'landscape',
          columns: [
            { label: 'Nama Dokter', align: 'left' },
            { label: 'Cabang POGI', align: 'left' },
            { label: 'RS Jejaring', align: 'left' },
            { label: 'Capaian SKP', align: 'right' },
            { label: 'Pembelajaran', align: 'right' },
            { label: 'Pelayanan', align: 'right' },
            { label: 'Pengabdian', align: 'right' },
            { label: 'Status', align: 'center' },
          ],
          rows: list.map(d => [
            esc(d.name || '-'),
            esc(d.branch || '-'),
            esc(d.hospital || '-'),
            `${Number(d.achievedCredits ?? 0)} / ${Number(d.targetCredits ?? 160)}`,
            Number(d.pembelajaranCredits ?? 0),
            Number(d.pelayananCredits ?? 0),
            Number(d.pengabdianCredits ?? 0),
            String(d.status || '').toUpperCase() === 'COMPLETE' ? 'Tuntas' : 'Belum Tuntas',
          ]),
        });
      }
    }
    const exportDoctorsCsv = triggerDoctorsPdfExport;

    function openDoctorDetail(docId) {
      if (!docId) return;
      if (window.innerWidth < 1024 && workspaceMode !== 'workspace') {
        returnToTableAfterMobileDrawer = true;
      }
      setDoctorsViewMode('workspace');
      selectWorkspaceDoctor(docId);
      const detailPane = document.getElementById('workspaceDetailPane');
      if (detailPane && window.innerWidth >= 1024) detailPane.scrollIntoView({ behavior: 'smooth', block: 'start' });
    }

    function openDoctorDetailModal(docId) {
      if (!docId) return;
      activeDoctorId = docId;
      if (window.innerWidth < 1024 && workspaceMode !== 'workspace') {
        returnToTableAfterMobileDrawer = true;
      }
      setDoctorsViewMode('workspace');
      selectWorkspaceDoctor(docId);
      setWorkspaceFocusStep(2, true);
    }

    async function sendDoctorReminder(channel) {
      const targetId = selectedDoctorId || activeDoctorId;
      const doc = (LIVE_DATABASE_DOCTORS || []).find(d => d.id === targetId);
      const ch = channel === 'wa' ? 'whatsapp' : 'email';
      const chLabel = channel === 'wa' ? 'WhatsApp' : 'Email';

      if (!doc) {
        if (typeof showToast === 'function') showToast('Pilih dokter terlebih dahulu.', 'warning');
        return;
      }

      const shortfall = Math.max(0, Number(doc.targetCredits || 160) - Number(doc.achievedCredits || 0)).toFixed(1);
      const msg = `Yth. ${doc.name} (${doc.branch || doc.province || 'POGI'}), pengingat kelengkapan 160 SKP POGI (kekurangan saat ini: ${shortfall} SKP). Mohon unggah berkas bukti kegiatan sebelum cutoff akhir bulan.`;

      if (!IS_OPERATIONAL_ADMIN) {
        const cleanPhone = doc.phone && doc.phone !== '-' ? formatWhatsAppDigits(doc.phone) : '';
        if (channel === 'wa' && cleanPhone) {
          window.open(`https://wa.me/${cleanPhone}?text=${encodeURIComponent(msg)}`, '_blank', 'noopener,noreferrer');
        } else if (typeof showToast === 'function') {
          showToast(`Hanya Super Admin / Admin POGI yang dapat mencatat antrean pengingat ${chLabel}.`, 'info');
        }
        return;
      }

      try {
        const res = await fetch('/dashboard/send-follow-up', {
          method: 'POST',
          headers: {
            'Content-Type': 'application/json',
            'Accept': 'application/json',
            'X-CSRF-TOKEN': (window.__POGI_DOCTORS_CONFIG__?.csrfToken || document.querySelector("meta[name=csrf-token]")?.content || "")
          },
          body: JSON.stringify({
            doctor_id: doc.id,
            target: doc.branch || doc.province || 'all_incomplete',
            channels: [ch],
            message: msg
          })
        });
        const data = await res.json();
        if (res.ok && data.success) {
          const recipient = data.recipients?.[0] || {};
          const waUrl = (channel === 'wa' && !recipient.wa_sent_via_gateway) ? recipient.wa_url : null;
          if (waUrl) {
            window.open(waUrl, '_blank', 'noopener,noreferrer');
          }
          if (typeof showToast === 'function') {
            showToast(recipient.wa_sent_via_gateway
              ? `Pengingat ${chLabel} untuk ${doc.name} berhasil dikirim via gateway!`
              : (waUrl
                  ? `Pengingat ${chLabel} untuk ${doc.name} dicatat & membuka WhatsApp Web/App.`
                  : (data.message || `Follow-up ${chLabel} untuk ${doc.name} berhasil dicatat!`)), 'success');
          }
        } else {
          if (typeof showToast === 'function') showToast(data.message || `Gagal menjadwalkan pengingat ${chLabel}.`, 'error');
        }
      } catch (err) {
        if (typeof showToast === 'function') showToast('Gagal terhubung ke server untuk mengirim pengingat.', 'error');
      }
    }

    const exportDoctorData = triggerDoctorsPdfExport;

    function openAddDoctorModal() {
      const modal = document.getElementById('addDoctorModal');
      if (modal) {
        const bp = document.getElementById('newDocBirthPlace'); if (bp) bp.value = '';
        const bd = document.getElementById('newDocBirthDate'); if (bd) bd.value = '';
        const ad = document.getElementById('newDocAddress'); if (ad) ad.value = '';
        modal.classList.remove('hidden');
        const bodyEl = document.getElementById('addDoctorModalBody');
        if (bodyEl) bodyEl.scrollTop = 0;
        if (typeof window.filterDoctorFormInstitutions === 'function') {
          window.filterDoctorFormInstitutions('newDoc', '');
        }
        if (typeof window.pogiSyncSelect2 === 'function') {
          window.pogiSyncSelect2('#newDocProv, #newDocInstId, #newDocAssignedTo, #newDocStatus');
        }
      }
    }

    function togglePasswordVisibility(inputId, btn) {
      const inp = document.getElementById(inputId);
      const ic = btn?.querySelector('.material-symbols-outlined');
      if (!inp) return;
      if (inp.type === 'password') {
        inp.type = 'text';
        if (ic) ic.textContent = 'visibility_off';
      } else {
        inp.type = 'password';
        if (ic) ic.textContent = 'visibility';
      }
    }

    function closeAddDoctorModal() {
      const modal = document.getElementById('addDoctorModal');
      if (modal) modal.classList.add('hidden');
    }

    function submitNewDoctorForm() {
      const name = (document.getElementById('newDocName')?.value || '').trim();
      const birthPlace = (document.getElementById('newDocBirthPlace')?.value || '').trim();
      const birthDate = (document.getElementById('newDocBirthDate')?.value || '').trim();
      const address = (document.getElementById('newDocAddress')?.value || '').trim();
      const str = (document.getElementById('newDocStr')?.value || '').trim();
      let phone = (document.getElementById('newDocPhone')?.value || '').trim();
      const prov = document.getElementById('newDocProv')?.value || '';
      const instSel = document.getElementById('newDocInstId') || document.getElementById('newDocInst');
      const instVal = instSel ? (instSel.value || '') : '';
      const inst = instSel ? (instSel.options?.[instSel.selectedIndex]?.text || instVal || '') : '';
      const email = (document.getElementById('newDocEmail')?.value || '').trim();
      const status = document.getElementById('newDocStatus')?.value || 'ACTIVE';
      const periodStart = (document.getElementById('newDocPeriodStart')?.value || '2026-01-01').trim();
      const periodEnd = (document.getElementById('newDocPeriodEnd')?.value || '2030-12-31').trim();
      const lmsUser = (document.getElementById('newDocPlataranUser')?.value || document.getElementById('newDocLmsUsername')?.value || '').trim();
      const lmsPass = (document.getElementById('newDocPlataranPass')?.value || document.getElementById('newDocLmsPassword')?.value || '').trim();
      const picEl = document.getElementById('newDocAssignedTo');
      const assignedPicVal = picEl ? (picEl.value || '').trim() : '';
      const assignedTo = picEl ? (picEl.options?.[picEl.selectedIndex]?.text || assignedPicVal) : '';

      if (!name) {
        showToast('Mohon masukkan nama dokter!', 'error');
        return;
      }
      if (!str) {
        showToast('Mohon masukkan Nomor STR dokter!', 'error');
        return;
      }
      if (!email) {
        showToast('Mohon masukkan email dokter!', 'error');
        return;
      }
      if (!phone) {
        showToast('Mohon masukkan Nomor HP / WhatsApp dokter!', 'error');
        return;
      }

      if (phone.startsWith('0')) {
        phone = '+62' + phone.substring(1);
      } else if (phone && !phone.startsWith('+')) {
        phone = '+62' + phone;
      }

      const isUuidVal = (v) => /^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i.test(v || '');
      const initials = name.replace(/dr\.\s*|Sp\.OG|Sp\.PD|Prof\.|Dr\./gi, '').trim().split(' ').filter(c => /[A-Za-z]/.test(c)).slice(0, 2).map(w => w[0]).join('').toUpperCase() || 'DR';
      const yearMatch = periodEnd.match(/\d{4}/);
      const endYear = yearMatch ? yearMatch[0] : '2030';
      const periodLabel = `${periodStart} - ${periodEnd}`;

      const payload = {
        name,
        birth_place: birthPlace || null,
        birth_date: birthDate || null,
        address: address || null,
        str,
        phone,
        province: prov,
        institution_id: isUuidVal(instVal) ? instVal : null,
        institution: instVal ? inst : null,
        assigned_pic_id: isUuidVal(assignedPicVal) ? assignedPicVal : null,
        assigned_to: assignedPicVal ? assignedTo : null,
        email,
        status,
        period_start: periodStart,
        period_end: periodEnd,
        plataran_sehat_username: lmsUser,
        plataran_sehat_password: lmsPass
      };

      fetch('/doctors', {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'X-CSRF-TOKEN': (window.__POGI_DOCTORS_CONFIG__?.csrfToken || document.querySelector("meta[name=csrf-token]")?.content || ""),
          'Accept': 'application/json'
        },
        body: JSON.stringify(payload)
      })
      .then(res => res.json())
      .then(data => {
        if (data.success && data.doctor) {
          const created = data.doctor;
          const newDocItem = {
            id: created.id,
            pogiId: created.pogiId,
            name: created.name,
            initials,
            nik: created.nik || created.strNumber || str,
            strNumber: created.strNumber || str,
            sipNumber: created.sipNumber || '-',
            sipExpiry: '-',
            province: created.province || prov,
            hospital: created.hospital || inst,
            institution: created.hospital || inst,
            branch: created.branch || prov,
            phone,
            assignedTo: created.assignedTo || assignedTo,
            status: 'Incomplete',
            rawStatus: 'INCOMPLETE',
            lastActivity: 'Baru didaftarkan (Live Database)',
            periodLabel,
            currentYear: 1,
            currentYearLabel: 'Tahun ke-1',
            cyclePeriodLabel: new Date().getFullYear() + '–' + endYear,
            achievedCredits: 0,
            targetCredits: 160,
            pendingCredits: 0,
            q4Credits: 0,
            pelayananCredits: 0,
            pengabdianCredits: 0,
            pembelajaranCredits: 0,
            targetPelayananCredits: Number((window.ACTIVE_REGULATION_SETTINGS && window.ACTIVE_REGULATION_SETTINGS.target_pelayanan_credits) || 96),
            targetPengabdianCredits: Number((window.ACTIVE_REGULATION_SETTINGS && window.ACTIVE_REGULATION_SETTINGS.target_pengabdian_credits) || 3.2),
            targetPembelajaranCredits: Number((window.ACTIVE_REGULATION_SETTINGS && window.ACTIVE_REGULATION_SETTINGS.target_pembelajaran_credits) || 32),
            targetFlexibilityCredits: 0
          };

          if (typeof LIVE_DATABASE_DOCTORS !== 'undefined') {
            LIVE_DATABASE_DOCTORS.unshift(newDocItem);
          }

          selectedDoctorId = created.id;
          closeAddDoctorModal();
          applyDoctorFilters();
          showToast('Dokter baru ' + name + ' berhasil didaftarkan ke sistem & database!', 'success');
        } else {
          showToast(data.message || 'Gagal mendaftarkan dokter baru', 'error');
        }
      })
      .catch(err => {
        showToast(pogiFormatError(err, 'Gagal menghubungi server database. Periksa koneksi lalu coba lagi.'), 'warning');
      });
    }

    let waBlastSelectedIds = new Set();
    let waBlastCandidateDocs = [];

    function getWaBlastCandidateDoctors(targetVal) {
      const allDocs = Array.isArray(LIVE_DATABASE_DOCTORS) ? LIVE_DATABASE_DOCTORS : [];
      if (targetVal === 'filtered_table') {
        return Array.isArray(currentFilteredDoctors) ? currentFilteredDoctors : allDocs;
      }
      const incompleteDocs = allDocs.filter(d => (d.status || '').toUpperCase() !== 'COMPLETE');
      if (targetVal === 'all_incomplete') {
        return incompleteDocs;
      }
      if (targetVal === 'lowest_5') {
        const byBranch = {};
        allDocs.forEach(d => {
          const b = d.branch || d.province || '-';
          if (!byBranch[b]) byBranch[b] = { total: 0, complete: 0 };
          byBranch[b].total += 1;
          if ((d.status || '').toUpperCase() === 'COMPLETE') byBranch[b].complete += 1;
        });
        const lowestBranches = new Set(
          Object.entries(byBranch)
            .sort((a, b) => (a[1].complete / Math.max(1, a[1].total)) - (b[1].complete / Math.max(1, b[1].total)))
            .slice(0, 5)
            .map(([b]) => b)
        );
        return incompleteDocs.filter(d => lowestBranches.has(d.branch || d.province || '-'));
      }
      const needle = String(targetVal || '').toLowerCase();
      return incompleteDocs.filter(d => {
        const prov = String(d.province || '').toLowerCase();
        const branch = String(d.branch || '').toLowerCase();
        return prov === needle || prov.includes(needle) || branch.includes(needle);
      });
    }

    function hasActiveWaPhone(doc) {
      const digits = formatWhatsAppDigits(doc?.phone && doc.phone !== '-' ? doc.phone : '');
      return digits.length >= 9;
    }

    function openWaBlastModal() {
      const sel = document.getElementById('waBlastTargetSelect');
      if (sel && sel.options.length <= 3 && typeof LIVE_SERVER_PROVINCES !== 'undefined') {
        LIVE_SERVER_PROVINCES.forEach(p => {
          const pName = p.name || p;
          const opt = document.createElement('option');
          opt.value = pName;
          opt.textContent = 'Dokter Incomplete - ' + pName;
          sel.appendChild(opt);
        });
      }

      if (sel) {
        const searchVal = (document.getElementById('searchDoctorInput')?.value || '').trim();
        const sipVal = document.getElementById('sipStatusFilter')?.value || 'ALL';
        const statusVal = document.getElementById('statusFilter')?.value || 'ALL';
        const picVal = document.getElementById('picFilter')?.value || 'ALL';
        const instVal = document.getElementById('institutionFilter')?.value || 'ALL';
        const provVal = document.getElementById('provinceFilter')?.value || 'ALL';
        const hasExtraFilter = Boolean(searchVal || sipVal !== 'ALL' || statusVal !== 'ALL' || picVal !== 'ALL' || instVal !== 'ALL');

        if (hasExtraFilter) {
          sel.value = 'filtered_table';
        } else if (provVal !== 'ALL') {
          const matchedOpt = Array.from(sel.options).find(o => o.value.toLowerCase() === provVal.toLowerCase());
          sel.value = matchedOpt ? matchedOpt.value : 'filtered_table';
        } else {
          sel.value = 'all_incomplete';
        }
      }

      const searchEl = document.getElementById('waBlastDoctorSearch');
      if (searchEl) searchEl.value = '';
      handleWaBlastTargetChange();

      const modal = document.getElementById('waBlastModal');
      if (modal) modal.classList.remove('hidden');
    }

    function closeWaBlastModal() {
      const modal = document.getElementById('waBlastModal');
      if (modal) modal.classList.add('hidden');
    }

    function handleWaBlastTargetChange() {
      const sel = document.getElementById('waBlastTargetSelect');
      if (!sel) return;
      waBlastCandidateDocs = getWaBlastCandidateDoctors(sel.value);
      waBlastSelectedIds = new Set(
        waBlastCandidateDocs.filter(hasActiveWaPhone).map(d => String(d.id))
      );
      renderWaBlastDoctorChecklist();
    }

    function toggleWaBlastDoctor(docId, checked) {
      const idStr = String(docId);
      if (checked) waBlastSelectedIds.add(idStr);
      else waBlastSelectedIds.delete(idStr);
      updateWaBlastRecipientCount();
    }

    function setAllWaBlastDoctors(selectAll) {
      if (selectAll) {
        const q = (document.getElementById('waBlastDoctorSearch')?.value || '').trim().toLowerCase();
        waBlastCandidateDocs.forEach(d => {
          if (!hasActiveWaPhone(d)) return;
          if (q && !`${d.name || ''} ${d.branch || ''} ${d.province || ''}`.toLowerCase().includes(q)) return;
          waBlastSelectedIds.add(String(d.id));
        });
      } else {
        waBlastSelectedIds.clear();
      }
      renderWaBlastDoctorChecklist();
    }

    function renderWaBlastDoctorChecklist() {
      const container = document.getElementById('waBlastDoctorChecklist');
      if (!container) return;
      const q = (document.getElementById('waBlastDoctorSearch')?.value || '').trim().toLowerCase();
      const visibleDocs = q
        ? waBlastCandidateDocs.filter(d => `${d.name || ''} ${d.branch || ''} ${d.province || ''} ${d.phone || ''}`.toLowerCase().includes(q))
        : waBlastCandidateDocs;

      if (visibleDocs.length === 0) {
        container.innerHTML = `<div class="p-3 rounded-xl bg-white border border-slate-200/80 text-center text-[11px] text-slate-500">Tidak ada dokter yang sesuai pada sasaran ini.</div>`;
        updateWaBlastRecipientCount();
        return;
      }

      container.innerHTML = visibleDocs.map(d => {
        const idStr = String(d.id);
        const hasPhone = hasActiveWaPhone(d);
        const isChecked = hasPhone && waBlastSelectedIds.has(idStr);
        const isComplete = String(d.status || '').toUpperCase() === 'COMPLETE';
        return `
          <label class="flex items-center justify-between gap-2 p-2 rounded-xl bg-white border ${isChecked ? 'border-[#16b3ac]/60 bg-emerald-50/30' : 'border-slate-200/80'} ${hasPhone ? 'cursor-pointer hover:border-[#16b3ac]/50' : 'opacity-65 cursor-not-allowed'} transition">
            <span class="flex items-center gap-2 min-w-0">
              <input type="checkbox" ${isChecked ? 'checked' : ''} ${hasPhone ? '' : 'disabled'} onchange="toggleWaBlastDoctor('${escapeHtml(idStr)}', this.checked)" class="w-4 h-4 rounded text-[#16b3ac] border-slate-300 focus:ring-[#16b3ac] shrink-0" />
              <span class="min-w-0">
                <span class="block font-bold text-slate-800 text-[11px] truncate">${escapeHtml(d.name || '-')}</span>
                <span class="block text-[10px] text-slate-500 truncate">${escapeHtml(d.branch || d.province || '-')} &bull; ${hasPhone ? escapeHtml(d.phone) : 'Tanpa No. WA'}</span>
              </span>
            </span>
            <span class="px-2 py-0.5 rounded-full text-[9px] font-extrabold shrink-0 ${isComplete ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-amber-50 text-amber-700 border border-amber-200'}">${isComplete ? 'Complete' : 'Incomplete'}</span>
          </label>
        `;
      }).join('');
      updateWaBlastRecipientCount();
    }

    function updateWaBlastRecipientCount() {
      const badge = document.getElementById('waBlastRecipientBadge');
      const summary = document.getElementById('waBlastChecklistSummary');
      const selectedCount = waBlastSelectedIds.size;
      const eligibleCount = waBlastCandidateDocs.filter(hasActiveWaPhone).length;
      if (badge) {
        badge.innerText = selectedCount + ' Dokter Dipilih';
      }
      if (summary) {
        summary.innerText = `${selectedCount} / ${waBlastCandidateDocs.length} dokter (${eligibleCount} punya No. WA)`;
      }
    }

    async function submitWaBlast() {
      const target = document.getElementById('waBlastTargetSelect')?.value || 'all_incomplete';
      const message = document.getElementById('waBlastMessageInput')?.value?.trim() || '';
      if (!message) {
        showToast('Template pesan tidak boleh kosong.', 'warning');
        return;
      }
      const selectedDoctorIds = Array.from(waBlastSelectedIds);
      if (selectedDoctorIds.length === 0) {
        showToast('Pilih minimal 1 dokter yang memiliki nomor WhatsApp valid.', 'warning');
        return;
      }
      const eligibleIds = waBlastCandidateDocs.filter(hasActiveWaPhone).map(d => String(d.id));
      const isFullTargetSelection = target !== 'filtered_table'
        && eligibleIds.length > 0
        && selectedDoctorIds.length === eligibleIds.length
        && eligibleIds.every(id => waBlastSelectedIds.has(id));
      const channels = [];
      if (document.getElementById('waBlastChWhatsapp')?.checked) channels.push('whatsapp');
      if (document.getElementById('waBlastChEmail')?.checked) channels.push('email');
      if (channels.length === 0) channels.push('whatsapp');

      const btn = document.getElementById('btnSubmitWaBlast');
      if (btn) { btn.disabled = true; btn.classList.add('opacity-60'); }

      try {
        const payload = { target, channels, message };
        if (!isFullTargetSelection) {
          payload.doctor_ids = selectedDoctorIds;
        }
        const res = await fetch('/dashboard/send-follow-up', {
          method: 'POST',
          headers: {
            'Content-Type': 'application/json',
            'Accept': 'application/json',
            'X-CSRF-TOKEN': (window.__POGI_DOCTORS_CONFIG__?.csrfToken || document.querySelector("meta[name=csrf-token]")?.content || "")
          },
          body: JSON.stringify(payload)
        });
        const data = await res.json();
        if (res.ok && data.success) {
          closeWaBlastModal();
          invalidateWorkspaceCache();
          if (selectedDoctorId) loadWorkspaceLazyData(selectedDoctorId, true);
          showToast(data.message || 'Kampanye WA Blast berhasil dikirim/dijadwalkan!', 'success');
        } else {
          showToast(data.message || 'Gagal mengirim kampanye WA Blast.', 'error');
        }
      } catch (err) {
        showToast('Gagal terhubung ke server untuk mengirim WA Blast.', 'error');
      } finally {
        if (btn) { btn.disabled = false; btn.classList.remove('opacity-60'); }
      }
    }
