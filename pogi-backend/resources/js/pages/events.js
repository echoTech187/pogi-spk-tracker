    
    // Delegated Shared Pagination Component
    function renderMedCredPaginationControls(opts) {
      return window.pogiRenderPagination(opts);
    }


    function filterEvents(type) {
      activeFilter = type;
      const tabs = [
        { id: 'filter-all', key: 'ALL' },
        { id: 'filter-pembelajaran', key: 'Pembelajaran' },
        { id: 'filter-pengabdian', key: 'Pengabdian' },
        { id: 'filter-pelayanan', key: 'Pelayanan' }
      ];
      tabs.forEach(t => {
        const btn = document.getElementById(t.id);
        if (!btn) return;
        if (type.toUpperCase() === t.key.toUpperCase()) {
          btn.className = 'px-3 py-1.5 rounded-lg bg-white text-slate-900 shadow-2xs transition font-black shrink-0 whitespace-nowrap cursor-pointer';
        } else {
          btn.className = 'px-3 py-1.5 rounded-lg text-slate-600 hover:text-slate-900 transition flex items-center gap-1.5 font-medium shrink-0 whitespace-nowrap cursor-pointer';
        }
      });
      renderEventsGrid(true);
    }

    const IS_DOCTOR_PORTAL = Boolean(window.__POGI_EVENTS_CONFIG__?.isDoctor);
    const LIVE_SERVER_EVENTS = window.__POGI_EVENTS_CONFIG__?.events || [];
    const LIVE_SERVER_DOCTORS = window.__POGI_EVENTS_CONFIG__?.doctors || [];
    window.LIVE_SERVER_EVENTS = LIVE_SERVER_EVENTS;
    window.LIVE_SERVER_DOCTORS = LIVE_SERVER_DOCTORS;
    let activeFilter = 'ALL';
    let eventPagination = { page: 1, limit: IS_DOCTOR_PORTAL ? 9 : 10, total: LIVE_SERVER_EVENTS.length || 0 };
    let currentFilteredEvents = null;

    function escapeEvHtml(str) {
      return String(str ?? '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#39;');
    }

    function getEventBadgeMeta(type) {
      const typeUpper = String(type || '').toUpperCase();
      if (typeUpper === 'PEMBELAJARAN') {
        return { badgeColor: 'bg-emerald-100 text-emerald-800 border-emerald-200', typeLabel: 'Pembelajaran' };
      }
      if (typeUpper === 'PENGABDIAN') {
        return { badgeColor: 'bg-amber-100 text-amber-800 border-amber-200', typeLabel: 'Pengabdian' };
      }
      return { badgeColor: 'bg-sky-100 text-sky-800 border-sky-200', typeLabel: 'Pelayanan' };
    }

    const CAN_REGISTER_EVENT = Boolean(window.__POGI_EVENTS_CONFIG__?.canRegisterEvent);
    const EVENT_REGISTER_LABEL = String(window.__POGI_EVENTS_CONFIG__?.eventRegisterLabel || (CAN_REGISTER_EVENT ? 'Daftar Kegiatan' : 'Katalog Aktif (Hanya-Lihat)'));
    async function registerForEvent(eventId, btn) {
      if (!eventId) return;
      const origHtml = btn ? btn.innerHTML : '';
      if (btn) {
        btn.disabled = true;
        btn.innerHTML = '<span class="material-symbols-outlined text-sm animate-spin">progress_activity</span><span>Mendaftar...</span>';
      }
      try {
        const res = await fetch('/events/' + encodeURIComponent(eventId) + '/register', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': (window.__POGI_EVENTS_CONFIG__?.csrfToken || document.querySelector("meta[name=csrf-token]")?.content || "") },
          body: JSON.stringify({})
        });
        const data = await res.json();
        if (res.ok && data.success) {
          const ev = (LIVE_SERVER_EVENTS || []).find(x => String(x.id) === String(eventId));
          if (ev) ev.registrationStatus = data.status || 'NOT_SUBMITTED';
          renderEventsGrid(false);
          if (typeof showToast === 'function') showToast(data.message || 'Pendaftaran dicatat!', 'success');
        } else {
          if (typeof showToast === 'function') showToast(data.message || 'Gagal mendaftar.', 'error');
          if (btn) { btn.disabled = false; btn.innerHTML = origHtml; }
        }
      } catch (err) {
        if (typeof showToast === 'function') showToast('Terjadi kesalahan jaringan.', 'error');
        if (btn) { btn.disabled = false; btn.innerHTML = origHtml; }
      }
    }
    

    document.addEventListener('DOMContentLoaded', () => {
      renderEventsGrid();
    });

    function changeEventPage(p) {
      const list = currentFilteredEvents || (LIVE_SERVER_EVENTS.length > 0 ? LIVE_SERVER_EVENTS : []);
      const totalPages = Math.max(1, Math.ceil(list.length / eventPagination.limit));
      if (p < 1) p = 1;
      if (p > totalPages) p = totalPages;
      eventPagination.page = p;
      renderEventsGrid(false);
    }

    function setEventPageLimit(limit) {
      eventPagination.limit = parseInt(limit, 10) || 10;
      eventPagination.page = 1;
      renderEventsGrid(false);
    }

    function renderEventsGrid(resetPage = true) {
      if (resetPage) eventPagination.page = 1;
      const events = (LIVE_SERVER_EVENTS && LIVE_SERVER_EVENTS.length > 0)
        ? LIVE_SERVER_EVENTS
        : [];
      const doctorCardsGrid = document.getElementById('eventsDoctorCardsGrid');
      const tbody = document.getElementById('eventsTableBody');
      const mobileContainer = document.getElementById('eventsMobileCards');
      if (!doctorCardsGrid && !tbody && !mobileContainer) return;

      const q = (document.getElementById('searchEventsInput')?.value || '').trim().toLowerCase();
      const filtered = events.filter(e => {
        const domainOk = activeFilter === 'ALL' || (e.type || '').toUpperCase() === activeFilter.toUpperCase();
        if (!domainOk) return false;
        if (!q) return true;
        const hay = `${e.title || e.name || ''} ${e.venue || e.category || ''} ${e.date || ''}`.toLowerCase();
        return hay.includes(q);
      });
      currentFilteredEvents = filtered;
      eventPagination.total = filtered.length;

      const totalPages = Math.max(1, Math.ceil(eventPagination.total / eventPagination.limit));
      if (eventPagination.page > totalPages) eventPagination.page = totalPages;
      if (eventPagination.page < 1) eventPagination.page = 1;

      const start = (eventPagination.page - 1) * eventPagination.limit;
      const end = Math.min(start + eventPagination.limit, eventPagination.total);
      const pageEvents = filtered.slice(start, end);

      if (IS_DOCTOR_PORTAL && doctorCardsGrid) {
        if (pageEvents.length === 0) {
          doctorCardsGrid.innerHTML = `
            <div class="col-span-full py-14 px-4 rounded-2xl bg-white border border-slate-200/90 text-center">
              <div class="flex flex-col items-center justify-center gap-2.5 max-w-sm mx-auto">
                <div class="w-12 h-12 rounded-2xl bg-slate-50 border border-slate-200/80 text-slate-400 flex items-center justify-center shadow-2xs">
                  <span class="material-symbols-outlined text-2xl">event_busy</span>
                </div>
                <div class="font-bold text-sm text-slate-800">Tidak Ada Kegiatan SKP</div>
                <p class="text-xs text-slate-500 leading-relaxed">
                  Belum ada kegiatan ilmiah terakreditasi pada subbidang ini.
                </p>
              </div>
            </div>
          `;
        } else {
          doctorCardsGrid.innerHTML = pageEvents.map(e => {
            const meta = getEventBadgeMeta(e.type);
            const eventTitle = e.title || e.name || 'Kegiatan Ilmiah & Pelayanan POGI';
            const eventVenue = e.venue || e.category || 'PP POGI & Kolegium Obgyn';
            const creditsVal = e.creditsDisplay || (e.credits ? e.credits.toString().replace('.', ',') : '1');
            const regStatus = (e.registrationStatus || '').toUpperCase();

            let actionHtml = CAN_REGISTER_EVENT
              ? `<button type="button" data-rbac="btn.events.register" onclick="registerForEvent('${escapeEvHtml(e.id)}', this)" class="w-full py-2 px-3 rounded-xl bg-[#16b3ac] hover:bg-[#129993] text-white text-xs font-extrabold flex items-center justify-center gap-1.5 shadow-xs transition cursor-pointer"><span class="material-symbols-outlined text-sm">how_to_reg</span><span>${EVENT_REGISTER_LABEL}</span></button>`
              : `<div class="w-full py-2 px-3 rounded-xl bg-teal-50/70 border border-teal-200/80 text-[#0f8b85] text-xs font-bold flex items-center justify-center gap-1.5"><span class="material-symbols-outlined text-sm">visibility</span><span>${EVENT_REGISTER_LABEL}</span></div>`;

            if (regStatus === 'DONE') {
              actionHtml = `
                <div class="w-full py-2 px-3 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-700 text-xs font-extrabold flex items-center justify-center gap-1.5">
                  <span class="material-symbols-outlined text-sm">verified</span>
                  <span>Tuntas &amp; Disahkan</span>
                </div>
              `;
            } else if (regStatus === 'SUBMITTED' || regStatus === 'PENDING') {
              actionHtml = `
                <div class="w-full py-2 px-3 rounded-xl bg-amber-50 border border-amber-200 text-amber-800 text-xs font-extrabold flex items-center justify-center gap-1.5">
                  <span class="material-symbols-outlined text-sm">hourglass_top</span>
                  <span>Menunggu Verifikasi Admin</span>
                </div>
              `;
            } else if (regStatus === 'NOT_SUBMITTED') {
              actionHtml = `
                <div class="w-full py-2 px-3 rounded-xl bg-teal-50 border border-teal-200 text-[#0f8b85] text-xs font-extrabold flex items-center justify-center gap-1.5">
                  <span class="material-symbols-outlined text-sm">check_circle</span>
                  <span>Terdaftar (Dipantau Admin POGI)</span>
                </div>
              `;
            }

            return `
              <div class="p-5 rounded-2xl bg-white border border-slate-200/90 shadow-2xs hover:border-[#16b3ac]/60 hover:shadow-md transition flex flex-col justify-between gap-4">
                <div class="space-y-3">
                  <div class="flex items-center justify-between gap-2">
                    <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[10px] font-bold ${meta.badgeColor} border">
                      ${escapeEvHtml(meta.typeLabel)}
                    </span>
                    <span class="px-2.5 py-1 rounded-xl bg-[#16b3ac] text-white font-black text-xs shadow-2xs shrink-0">
                      +${escapeEvHtml(creditsVal)} SKP
                    </span>
                  </div>

                  <div>
                    <h3 class="font-extrabold text-slate-900 text-sm leading-snug">${escapeEvHtml(eventTitle)}</h3>
                    <div class="text-[11px] text-slate-500 mt-1.5 space-y-1">
                      <div class="flex items-center gap-1.5">
                        <span class="material-symbols-outlined text-xs text-slate-400 shrink-0">calendar_month</span>
                        <span>${escapeEvHtml(e.date || 'Periode Q4 2026')}</span>
                      </div>
                      <div class="flex items-center gap-1.5">
                        <span class="material-symbols-outlined text-xs text-slate-400 shrink-0">location_on</span>
                        <span class="truncate">${escapeEvHtml(eventVenue)}</span>
                      </div>
                      ${e.accreditation ? `
                        <div class="flex items-center gap-1.5">
                          <span class="material-symbols-outlined text-xs text-emerald-600 shrink-0">verified_user</span>
                          <span class="font-mono text-[10px] text-emerald-700 font-bold truncate">${escapeEvHtml(e.accreditation)}</span>
                        </div>
                      ` : ''}
                    </div>
                  </div>
                </div>

                <div class="pt-3 border-t border-slate-100">
                  ${actionHtml}
                </div>
              </div>
            `;
          }).join('');
        }

        renderMedCredPaginationControls({
          containerId: 'eventsGridPagination',
          currentPage: eventPagination.page,
          totalPages: totalPages,
          totalItems: eventPagination.total,
          startIdx: eventPagination.total === 0 ? 0 : start + 1,
          endIdx: end,
          itemLabel: 'kegiatan ber-SKP terakreditasi PP POGI',
          onPageChangeFn: 'changeEventPage',
          onLimitChangeFn: 'setEventPageLimit',
          currentLimit: eventPagination.limit,
          limits: [9, 18, 36]
        });
        return;
      }

      if (pageEvents.length === 0) {
        if (tbody) {
          tbody.innerHTML = `
            <tr>
              <td colspan="7" class="py-14 px-4 text-center">
                <div class="flex flex-col items-center justify-center gap-2.5 max-w-sm mx-auto">
                  <div class="w-12 h-12 rounded-2xl bg-slate-50 border border-slate-200/80 text-slate-400 flex items-center justify-center shadow-2xs">
                    <span class="material-symbols-outlined text-2xl">event_busy</span>
                  </div>
                  <div class="font-bold text-sm text-slate-800">Tidak Ada Kegiatan SKP</div>
                  <p class="text-xs text-slate-500 leading-relaxed">
                    Tidak ditemukan kegiatan ilmiah atau event terakreditasi pada kriteria pencarian dan subbidang ini.
                  </p>
                  ${(window.rbacCan ? window.rbacCan('btn.events.manage_shortcut') : false) ? `<a href="/manage?tab=event" data-rbac="btn.events.manage_shortcut" class="mt-1 px-3.5 py-1.5 rounded-xl bg-emerald-50 hover:bg-emerald-100 text-[#16b3ac] border border-emerald-200 font-bold text-xs transition inline-flex items-center gap-1.5 shadow-2xs cursor-pointer rbac-write">
                    <span class="material-symbols-outlined text-sm">add_circle</span>
                    <span>Kelola Master Event SKP</span>
                  </a>` : ''}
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
                  <span class="material-symbols-outlined text-xl">event_busy</span>
                </div>
                <div class="font-bold text-xs text-slate-800">Tidak Ada Kegiatan SKP</div>
                <p class="text-[11px] text-slate-500">Tidak ada kegiatan yang ditemukan pada subbidang ini.</p>
                ${(window.rbacCan ? window.rbacCan('btn.events.manage_shortcut') : false) ? `<a href="/manage?tab=event" data-rbac="btn.events.manage_shortcut" class="mt-1 px-3 py-1.5 rounded-xl bg-emerald-50 hover:bg-emerald-100 text-[#16b3ac] border border-emerald-200 font-bold text-xs transition inline-flex items-center gap-1 shadow-2xs cursor-pointer rbac-write">
                  <span class="material-symbols-outlined text-xs">add_circle</span>
                  <span>Kelola Event</span>
                </a>` : ''}
              </div>
            </div>
          `;
        }
      } else {
        // Desktop Table Rows
        if (tbody) {
          tbody.innerHTML = pageEvents.map(e => {
            const typeUpper = (e.type || '').toUpperCase();
            let badgeColor = 'bg-sky-100 text-sky-800 border-sky-200';
            let typeLabel = 'Pelayanan';
            if (typeUpper === 'PEMBELAJARAN') {
              badgeColor = 'bg-emerald-100 text-emerald-800 border-emerald-200';
              typeLabel = 'Pembelajaran';
            } else if (typeUpper === 'PENGABDIAN') {
              badgeColor = 'bg-amber-100 text-amber-800 border-amber-200';
              typeLabel = 'Pengabdian';
            } else {
              badgeColor = 'bg-sky-100 text-sky-800 border-sky-200';
              typeLabel = 'Pelayanan';
            }
            const typeBadge = e.typeBadge || badgeColor;

            const eventTitle = e.title || e.name || 'Kegiatan Ilmiah & Pelayanan POGI';
            const eventVenue = e.venue || e.category || 'PP POGI & Kolegium Obgyn';
            const docCount = e.doctors ? e.doctors.replace('done', 'selesai') : ((e.doctorsCompleted || 0) + ' / 100 selesai');
            const creditsVal = e.creditsDisplay || (e.credits ? e.credits.toString().replace('.', ',') : '1');

            return `
              <tr class="hover:bg-slate-50/80 transition">
                <td class="py-3 px-3 max-w-[260px]">
                  <div class="font-bold text-slate-900 text-xs leading-snug break-words">${escapeEvHtml(eventTitle)}</div>
                  <div class="text-[10px] text-slate-500 font-medium mt-0.5 flex items-center gap-1 flex-wrap">
                    <span class="inline-flex items-center gap-0.5"><span class="material-symbols-outlined text-[11px] text-slate-400">calendar_month</span>${escapeEvHtml(e.date || 'Periode Q4 2026')}</span>
                  </div>
                </td>
                <td class="py-3 px-2.5 whitespace-nowrap">
                  <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold ${typeBadge} border">
                    ${typeLabel}
                  </span>
                </td>
                <td class="py-3 px-2.5 text-xs font-semibold text-slate-600 max-w-[180px]">
                  <div class="flex items-start gap-1 text-slate-700">
                    <span class="material-symbols-outlined text-xs text-slate-400 shrink-0 mt-0.5">location_on</span>
                    <span class="line-clamp-2 leading-snug">${escapeEvHtml(eventVenue)}</span>
                  </div>
                </td>
                <td class="py-3 px-2 text-center whitespace-nowrap">
                  <span class="px-2 py-1 rounded-lg bg-[#16b3ac] text-white font-black text-[11px] shadow-2xs">
                    ${escapeEvHtml(creditsVal)} SKP
                  </span>
                </td>
                <td class="py-3 px-2.5 text-center whitespace-nowrap">
                  <span class="text-xs font-bold text-slate-800">${escapeEvHtml(docCount)}</span>
                </td>
                <td class="py-3 px-2.5 text-center whitespace-nowrap">
                  <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-800 border border-emerald-200">
                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-600 shrink-0"></span>Terakreditasi
                  </span>
                </td>
                <td class="py-3 px-3 text-center whitespace-nowrap">
                  <button type="button" data-event-id="${escapeEvHtml(e.id)}" data-event-title="${escapeEvHtml(eventTitle)}" data-event-credits="${escapeEvHtml(creditsVal)}" onclick="openEventParticipants(this.dataset.eventId, this.dataset.eventTitle, this.dataset.eventCredits)" class="px-2.5 py-1.5 rounded-xl border border-slate-200 hover:border-[#16b3ac] hover:bg-emerald-50 text-slate-700 hover:text-[#16b3ac] font-bold text-[11px] transition inline-flex items-center gap-1 shadow-2xs cursor-pointer whitespace-nowrap">
                    <span class="material-symbols-outlined text-sm">groups</span>
                    <span>Peserta</span>
                  </button>
                </td>
              </tr>
            `;
          }).join('');
        }

        // Mobile Cards (< md)
        if (mobileContainer) {
          mobileContainer.innerHTML = pageEvents.map(e => {
            const typeUpper = (e.type || '').toUpperCase();
            let badgeColor = 'bg-sky-100 text-sky-800 border-sky-200';
            let typeLabel = 'Pelayanan';
            if (typeUpper === 'PEMBELAJARAN') {
              badgeColor = 'bg-emerald-100 text-emerald-800 border-emerald-200';
              typeLabel = 'Pembelajaran';
            } else if (typeUpper === 'PENGABDIAN') {
              badgeColor = 'bg-amber-100 text-amber-800 border-amber-200';
              typeLabel = 'Pengabdian';
            } else {
              badgeColor = 'bg-sky-100 text-sky-800 border-sky-200';
              typeLabel = 'Pelayanan';
            }
            const typeBadge = e.typeBadge || badgeColor;

            const eventTitle = e.title || e.name || 'Kegiatan Ilmiah & Pelayanan POGI';
            const eventVenue = e.venue || e.category || 'PP POGI & Kolegium Obgyn';
            const docCount = e.doctors ? e.doctors.replace('done', 'selesai') : ((e.doctorsCompleted || 0) + ' / 100 selesai');
            const creditsVal = e.creditsDisplay || (e.credits ? e.credits.toString().replace('.', ',') : '1');

            return `
              <div class="bg-white rounded-2xl border border-slate-200/90 p-4 space-y-3 shadow-2xs hover:border-[#16b3ac]/50 transition">
                <div class="flex items-center justify-between gap-2">
                  <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[10px] font-bold ${typeBadge} border shrink-0">
                    ${typeLabel}
                  </span>
                  <span class="px-2.5 py-1 rounded-xl bg-[#16b3ac] text-white font-black text-xs shrink-0 shadow-2xs">
                    ${escapeEvHtml(creditsVal)} SKP
                  </span>
                </div>
                <div>
                  <div class="font-bold text-slate-900 text-xs sm:text-sm leading-snug">${escapeEvHtml(eventTitle)}</div>
                  <div class="text-[10px] text-slate-400 font-mono mt-1">${escapeEvHtml(e.date || 'Q4 2026')} &bull; ${escapeEvHtml(eventVenue)}</div>
                </div>
                <div class="flex items-center justify-between gap-2 pt-2.5 border-t border-slate-100 text-xs">
                  <span class="text-slate-500 font-medium text-[11px] min-w-0 truncate">Peserta: <strong class="text-slate-900 font-bold">${escapeEvHtml(docCount)}</strong></span>
                  <button type="button" data-event-id="${escapeEvHtml(e.id)}" data-event-title="${escapeEvHtml(eventTitle)}" data-event-credits="${escapeEvHtml(creditsVal)}" onclick="openEventParticipants(this.dataset.eventId, this.dataset.eventTitle, this.dataset.eventCredits)" class="px-3 py-1.5 rounded-xl border border-slate-200 text-slate-700 font-bold text-xs hover:border-[#16b3ac] hover:bg-emerald-50 hover:text-[#16b3ac] transition shadow-2xs cursor-pointer inline-flex items-center gap-1 whitespace-nowrap shrink-0">
                    <span class="material-symbols-outlined text-sm">groups</span>
                    <span>Lihat Peserta</span>
                  </button>
                </div>
              </div>
            `;
          }).join('');
        }
      }

      // Render MedCred Pagination Controls
      renderMedCredPaginationControls({
        containerId: 'eventsGridPagination',
        currentPage: eventPagination.page,
        totalPages: totalPages,
        totalItems: eventPagination.total,
        startIdx: eventPagination.total === 0 ? 0 : start + 1,
        endIdx: end,
        itemLabel: 'kegiatan ber-SKP terakreditasi PP POGI',
        onPageChangeFn: 'changeEventPage',
        onLimitChangeFn: 'setEventPageLimit',
        currentLimit: eventPagination.limit,
        limits: [10, 25, 50]
      });
    }

    function openEventParticipants(eventId, title, credits) {
      const modal = document.getElementById('eventParticipantsModal');
      const titleEl = document.getElementById('partModalTitle');
      const metaEl = document.getElementById('partModalMeta');
      const tbody = document.getElementById('partTableBody');
      const mobileList = document.getElementById('partMobileList');
      if (!modal) return;

      const matchedEvent = (LIVE_SERVER_EVENTS || []).find(ev => String(ev.id) === String(eventId));
      const doctors = (matchedEvent && Array.isArray(matchedEvent.participants))
        ? matchedEvent.participants
        : [];
      window.ACTIVE_EVENT_FOR_PDF = {
        id: eventId,
        title: title,
        credits: credits,
        participants: doctors,
      };
      const doneCnt = doctors.filter(d => String(d.status || '').toUpperCase() === 'DONE').length;

      if (titleEl) titleEl.innerText = 'Peserta: ' + title;
      if (metaEl) metaEl.innerText = `Total ${doctors.length} Peserta (${doneCnt} Tuntas) • Nilai Kredit: +${credits} SKP • Terakreditasi Plataran Sehat Kemenkes`;
      if (doctors.length === 0) {
        const emptyHtml = `
          <div class="py-12 px-4 text-center">
            <div class="flex flex-col items-center justify-center gap-2.5 max-w-sm mx-auto">
              <div class="w-12 h-12 rounded-2xl bg-slate-50 border border-slate-200/80 text-slate-400 flex items-center justify-center shadow-2xs">
                <span class="material-symbols-outlined text-2xl">group_off</span>
              </div>
              <div class="font-extrabold text-sm text-slate-800">Belum Ada Peserta Terdaftar</div>
              <p class="text-xs text-slate-500 leading-relaxed">
                Belum ada dokter anggota POGI yang tercatat mendaftar atau berpartisipasi pada kegiatan ilmiah ini.
              </p>
            </div>
          </div>
        `;
        if (tbody) {
          tbody.innerHTML = `<tr><td colspan="5">${emptyHtml}</td></tr>`;
        }
        if (mobileList) {
          mobileList.innerHTML = emptyHtml;
        }
      } else {
        const getParticipantBadge = (stRaw) => {
          const st = String(stRaw || '').toUpperCase();
          if (st === 'DONE') {
            return '<span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold bg-emerald-100 text-emerald-800 shrink-0">Tuntas &amp; Disahkan</span>';
          }
          if (st === 'SUBMITTED' || st === 'PENDING') {
            return '<span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold bg-amber-100 text-amber-800 shrink-0">Menunggu Verifikasi</span>';
          }
          return '<span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold bg-teal-50 text-[#0f8b85] border border-teal-200 shrink-0">Terdaftar</span>';
        };

        if (tbody) {
          tbody.innerHTML = doctors.map(d => `
            <tr class="hover:bg-slate-50 transition">
              <td class="py-2.5 px-3">
                <div class="font-bold text-slate-900">${escapeEvHtml(d.name)}</div>
                <div class="text-[10px] text-slate-400 font-mono">${escapeEvHtml(d.pogiId || '-')}</div>
              </td>
              <td class="py-2.5 px-3 text-slate-600">${escapeEvHtml(d.province || '-')}</td>
              <td class="py-2.5 px-3 text-slate-600">${escapeEvHtml(d.institution || d.hospital || '-')}</td>
              <td class="py-2.5 px-3 text-center">
                ${getParticipantBadge(d.status)}
              </td>
              <td class="py-2.5 px-3 text-center font-black text-[#16b3ac]">+${escapeEvHtml(credits)} SKP</td>
            </tr>
          `).join('');
        }

        if (mobileList) {
          mobileList.innerHTML = doctors.map(d => {
            const initial = (d.initials || (d.name ? d.name.replace(/^dr\.\s*/i, '').charAt(0) : 'D')).toUpperCase();
            return `
              <div class="p-3.5 rounded-2xl bg-white border border-slate-200/90 shadow-2xs space-y-2.5">
                <div class="flex items-start justify-between gap-2">
                  <div class="flex items-center gap-2.5 min-w-0">
                    <div class="w-8 h-8 rounded-xl bg-emerald-50 text-[#16b3ac] font-black text-xs flex items-center justify-center shrink-0 border border-emerald-100">
                      ${escapeEvHtml(initial)}
                    </div>
                    <div class="min-w-0">
                      <div class="font-bold text-slate-900 text-xs leading-snug">${escapeEvHtml(d.name)}</div>
                      <div class="text-[10px] font-mono text-slate-400 mt-0.5">${escapeEvHtml(d.pogiId || '-')}</div>
                    </div>
                  </div>
                  ${getParticipantBadge(d.status)}
                </div>
                <div class="grid grid-cols-2 gap-2 text-[11px] pt-1.5 border-t border-slate-100">
                  <div>
                    <span class="text-slate-400 text-[10px] block">Provinsi Cabang</span>
                    <span class="font-semibold text-slate-700 truncate block">${escapeEvHtml(d.province || '-')}</span>
                  </div>
                  <div>
                    <span class="text-slate-400 text-[10px] block">Rumah Sakit / Faskes</span>
                    <span class="font-semibold text-slate-700 truncate block">${escapeEvHtml(d.institution || d.hospital || '-')}</span>
                  </div>
                </div>
                <div class="flex items-center justify-between pt-1 border-t border-slate-100 text-xs">
                  <span class="text-slate-400 text-[10px]">Perolehan Kredit</span>
                  <span class="font-black text-[#16b3ac] text-xs">+${escapeEvHtml(credits)} SKP</span>
                </div>
              </div>
            `;
          }).join('');
        }
      }

      modal.classList.remove('hidden');
    }

    function closeEventParticipants() {
      const modal = document.getElementById('eventParticipantsModal');
      if (modal) modal.classList.add('hidden');
    }

    const exportEventParticipants = () => window.exportEventParticipantsPdf && window.exportEventParticipantsPdf();
    const exportEventCSV = () => window.exportEventsPdf && window.exportEventsPdf();

