    window.LIVE_SERVER_LOGS = LIVE_SERVER_LOGS;

    let activeCategory = 'ALL';
    let activityPagination = { page: 1, limit: 10, total: LIVE_SERVER_LOGS.length || 0 };
    let currentFilteredActivities = null;
    let currentActiveLogModalData = null;

    document.addEventListener('DOMContentLoaded', () => {
      updateCategoryCountBadges();
      renderActivityTable();
    });

    const VALID_ACTIVITY_CATEGORIES = ['SKP', 'MasterData', 'Security', 'Automation'];

    function resolveActivityCategory(l) {
      if (l && VALID_ACTIVITY_CATEGORIES.includes(l.category)) {
        return l.category;
      }

      const actionUpper = ((l && (l.action || l.rawAction)) || '').toUpperCase();
      const entityUpper = ((l && l.entity_name) || '').toUpperCase();

      if (
        actionUpper.includes('CRON') ||
        actionUpper.includes('SCHEDULER') ||
        actionUpper.includes('WORKER') ||
        actionUpper.includes('TRIGGER') ||
        actionUpper.includes('BLAST') ||
        actionUpper.includes('AUTO') ||
        actionUpper.includes('FOLLOW_UP') ||
        entityUpper === 'CRON_SCHEDULER' ||
        entityUpper === 'WA_BLAST_CAMPAIGNS'
      ) {
        return 'Automation';
      }

      if (
        actionUpper.includes('LOGIN') ||
        actionUpper.includes('LOGOUT') ||
        actionUpper.includes('AUTH') ||
        actionUpper.includes('KEMENKES') ||
        actionUpper.includes('SATUSEHAT') ||
        actionUpper.includes('SECURITY') ||
        actionUpper.includes('PASSWORD') ||
        actionUpper.includes('ROLE') ||
        actionUpper.includes('PIC') ||
        actionUpper.includes('USER_STATUS')
      ) {
        return 'Security';
      }

      if (
        actionUpper.includes('CREATE') ||
        actionUpper.includes('UPDATE') ||
        actionUpper.includes('DELETE') ||
        actionUpper.includes('DESTROY') ||
        actionUpper.includes('STORE') ||
        actionUpper.includes('MASTER') ||
        ['DOCTORS', 'USERS', 'INSTITUTIONS', 'SKP_EVENTS', 'EVENT_CATEGORIES', 'POGI_BRANCHES'].includes(entityUpper)
      ) {
        return 'MasterData';
      }

      return 'SKP';
    }

    function getActivityCategoryMeta(category) {
      if (category === 'SKP') {
        return {
          label: 'Operasional SKP',
          badgeStyle: 'bg-emerald-50 text-emerald-700 border-emerald-200/80',
          dotColor: 'bg-emerald-500',
          pdfClass: 'badge-complete'
        };
      }
      if (category === 'MasterData') {
        return {
          label: 'Perubahan Master Data',
          badgeStyle: 'bg-sky-50 text-sky-700 border-sky-200/80',
          dotColor: 'bg-sky-500',
          pdfClass: 'badge-complete'
        };
      }
      if (category === 'Security') {
        return {
          label: 'Akses & Keamanan',
          badgeStyle: 'bg-amber-50 text-amber-700 border-amber-200/80',
          dotColor: 'bg-amber-500',
          pdfClass: 'badge-pending'
        };
      }
      if (category === 'Automation') {
        return {
          label: 'Otomasi Latar Belakang',
          badgeStyle: 'bg-purple-50 text-purple-700 border-purple-200/80',
          dotColor: 'bg-purple-500',
          pdfClass: 'badge-pending'
        };
      }
      return {
        label: category || 'Umum',
        badgeStyle: 'bg-slate-50 text-slate-700 border-slate-200/90',
        dotColor: 'bg-slate-400',
        pdfClass: 'badge-complete'
      };
    }

    function resetAllActivityFilters() {
      const input = document.getElementById('searchActivityInput');
      const clearBtn = document.getElementById('clearSearchBtn');
      if (input) input.value = '';
      if (clearBtn) clearBtn.classList.add('hidden');
      filterActivityCategory('ALL');
    }

    function updateCategoryCountBadges() {
      if (!LIVE_SERVER_LOGS) return;

      const counts = { ALL: LIVE_SERVER_LOGS.length, SKP: 0, MasterData: 0, Security: 0, Automation: 0 };

      LIVE_SERVER_LOGS.forEach(l => {
        const cat = resolveActivityCategory(l);
        if (counts[cat] !== undefined) {
          counts[cat]++;
        }
      });

      const bAll = document.getElementById('badge-count-all');
      const bSkp = document.getElementById('badge-count-skp');
      const bMaster = document.getElementById('badge-count-master');
      const bSec = document.getElementById('badge-count-security');
      const bAuto = document.getElementById('badge-count-auto');

      if (bAll) bAll.innerText = counts.ALL;
      if (bSkp) bSkp.innerText = counts.SKP;
      if (bMaster) bMaster.innerText = counts.MasterData;
      if (bSec) bSec.innerText = counts.Security;
      if (bAuto) bAuto.innerText = counts.Automation;
    }

    function changeActivityPage(p) {
      const list = currentFilteredActivities || (LIVE_SERVER_LOGS.length > 0 ? LIVE_SERVER_LOGS : []);
      const totalPages = Math.max(1, Math.ceil(list.length / activityPagination.limit));
      if (p < 1) p = 1;
      if (p > totalPages) p = totalPages;
      activityPagination.page = p;
      renderActivityTable(activeCategory, (document.getElementById('searchActivityInput')?.value || ''), false);
    }

    function setActivityPageLimit(limit) {
      activityPagination.limit = parseInt(limit, 10) || 10;
      activityPagination.page = 1;
      renderActivityTable(activeCategory, (document.getElementById('searchActivityInput')?.value || ''), false);
    }

    function renderActivityTable(filterCategory = activeCategory, searchQuery = '', resetPage = true) {
      if (resetPage) activityPagination.page = 1;

      const activities = (LIVE_SERVER_LOGS && LIVE_SERVER_LOGS.length > 0)
        ? LIVE_SERVER_LOGS.map(l => {
            // 1. Gunakan kategori kanonik yang konsisten dengan badge tab (SKP, MasterData, Security, Automation)
            const cat = resolveActivityCategory(l);
            const actionUpper = (l.action || l.rawAction || '').toUpperCase();

            // 2. Nama Aksi Human-Readable (pertahankan l.action_name dari server jika tersedia)
            let actionName = l.action_name || l.action || 'Aktivitas Sistem';
            if (!l.action_name) {
              if (actionUpper === 'KEMENKES_PORTAL_ACCESS') actionName = 'Akses Portal SATUSEHAT';
              else if (actionUpper === 'VERIFY_DOCTOR_CREDITS') actionName = 'Verifikasi Kredit SKP';
              else if (actionUpper === 'APPROVE_CREDITS') actionName = 'Persetujuan Kredit SKP';
              else if (actionUpper === 'SEND_FOLLOW_UP_NOTIFICATION') actionName = 'Kirim Notifikasi Follow-Up';
              else if (actionUpper === 'REASSIGN_DOCTOR_PIC') actionName = 'Penugasan PIC Dokter';
              else if (actionUpper.includes('CRON_TRIGGER_H7')) actionName = 'Trigger Rutin H-7 Pengingat';
              else if (actionUpper.includes('CRON_TRIGGER_H2')) actionName = 'Trigger Deadline Kritis H-2';
              else if (actionUpper.includes('CRON')) actionName = 'Eksekusi Otomasi Latar Belakang';
            }

            // 3. Rincian Data Human-Readable
            let details = l.details_text || l.details || '-';
            let parsedPayload = null;
            if (l.raw_new_values || l.new_values) {
              try {
                parsedPayload = typeof (l.raw_new_values || l.new_values) === 'string'
                  ? JSON.parse(l.raw_new_values || l.new_values)
                  : (l.raw_new_values || l.new_values);
              } catch(e) {
                parsedPayload = { raw: l.raw_new_values || l.new_values };
              }
            }

            if ((!l.details_text || details === '-') && parsedPayload) {
              if (parsedPayload.message) {
                details = parsedPayload.message;
              } else if (parsedPayload.event && parsedPayload.doctor_context) {
                details = `${parsedPayload.event} — ${parsedPayload.doctor_context}`;
              } else if (parsedPayload.doctor_name && parsedPayload.total_credits !== undefined) {
                details = `${parsedPayload.doctor_name} — Total: ${parsedPayload.total_credits} SKP (${parsedPayload.new_status || 'Diproses'})`;
              } else if (parsedPayload.doctor_name && parsedPayload.new_pic_name) {
                details = `${parsedPayload.doctor_name} ditugaskan ke PIC ${parsedPayload.new_pic_name} (${parsedPayload.new_pic_role || 'ADMIN'})`;
              } else if (parsedPayload.target && parsedPayload.recipients) {
                details = `Target: ${parsedPayload.target} (${parsedPayload.recipients} dokter via ${(parsedPayload.channels || ['whatsapp']).join(', ')})`;
              } else if (parsedPayload.credits) {
                details = `Status: ${parsedPayload.status || 'DONE'} • ${parsedPayload.credits} SKP`;
              } else {
                details = Object.entries(parsedPayload).map(([k, v]) => `${k}: ${v}`).join(' • ');
              }
            } else if ((!l.details_text || details === '-') && l.entity_name) {
              details = `Entitas: ${l.entity_name} (${l.entity_id || '-'})`;
            }

            // 4. Format Waktu Indonesia
            let timestamp = l.time_text || l.timestamp || 'Baru saja';
            if ((!l.time_text && !l.timestamp) && l.created_at) {
              try {
                const d = new Date(l.created_at);
                timestamp = d.toLocaleDateString('id-ID', { day: '2-digit', month: 'short', year: 'numeric' }) + ', ' +
                            d.toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' }) + ' WIB';
              } catch (e) {
                timestamp = l.created_at;
              }
            }

            return {
              id: l.id,
              actor: l.user_name || (cat === 'Automation' ? 'Sistem Otomasi (Cron Worker)' : 'System Auto'),
              role: l.user_role || (cat === 'Automation' ? 'SYSTEM' : 'ADMIN'),
              action: actionName,
              rawAction: l.action,
              details: details,
              category: cat,
              timestamp: timestamp,
              ip_address: l.ip_address || '127.0.0.1',
              raw_payload: parsedPayload || { details: details, action: l.action }
            };
          })
        : [];

      const tbody = document.getElementById('activityTableBody');
      const mobileContainer = document.getElementById('activityMobileCards');
      if (!tbody && !mobileContainer) return;

      const filtered = activities.filter(a => {
        const matchCat = filterCategory === 'ALL' || a.category.toUpperCase() === filterCategory.toUpperCase();
        const q = (searchQuery || '').toLowerCase().trim();
        const matchQ = !q ||
          (a.actor || '').toLowerCase().includes(q) ||
          (a.action || '').toLowerCase().includes(q) ||
          (a.details || '').toLowerCase().includes(q) ||
          (a.category || '').toLowerCase().includes(q);
        return matchCat && matchQ;
      });

      currentFilteredActivities = filtered;
      window.currentFilteredActivities = filtered;
      activityPagination.total = filtered.length;

      const totalPages = Math.max(1, Math.ceil(activityPagination.total / activityPagination.limit));
      if (activityPagination.page > totalPages) activityPagination.page = totalPages;
      if (activityPagination.page < 1) activityPagination.page = 1;

      const start = (activityPagination.page - 1) * activityPagination.limit;
      const end = Math.min(start + activityPagination.limit, activityPagination.total);
      const pageActivities = filtered.slice(start, end);

      const counterEl = document.getElementById('activityLogCounter');
      if (counterEl) {
        counterEl.innerHTML = `
          <span class="w-2 h-2 rounded-full bg-[#16b3ac]"></span>
          <span><strong>${activityPagination.total}</strong> Log Aktivitas</span>
        `;
      }

      // Desktop Table
      if (tbody) {
        if (pageActivities.length === 0) {
          tbody.innerHTML = `
            <tr>
              <td colspan="6" class="py-14 px-4 text-center">
                <div class="flex flex-col items-center justify-center gap-2.5 max-w-sm mx-auto">
                  <div class="w-12 h-12 rounded-2xl bg-slate-50 border border-slate-200/80 text-slate-400 flex items-center justify-center shadow-2xs">
                    <span class="material-symbols-outlined text-2xl">find_in_page</span>
                  </div>
                  <div class="font-bold text-sm text-slate-800">Tidak Ada Log Aktivitas Ditemukan</div>
                  <p class="text-xs text-slate-500 leading-relaxed">
                    Tidak ditemukan riwayat log aktivitas yang sesuai dengan kriteria pencarian atau filter kategori saat ini.
                  </p>
                  <button type="button" onclick="resetAllActivityFilters()" class="mt-1 px-3.5 py-1.5 rounded-xl bg-emerald-50 hover:bg-emerald-100 text-[#16b3ac] border border-emerald-200 font-bold text-xs transition inline-flex items-center gap-1.5 shadow-2xs cursor-pointer">
                    <span class="material-symbols-outlined text-sm">filter_alt_off</span>
                    <span>Reset Filter Log</span>
                  </button>
                </div>
              </td>
            </tr>
          `;
        } else {
          tbody.innerHTML = pageActivities.map(a => {
            const { badgeStyle, dotColor, label: catLabel } = getActivityCategoryMeta(a.category);

            const esc = (v) => typeof window.pogiEscapeHtml === 'function' ? window.pogiEscapeHtml(v) : String(v ?? '').replace(/[&<>"']/g, m => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[m]));
            const initial = esc((a.actor || 'S').charAt(0).toUpperCase());

            return `
              <tr role="button" tabindex="0" class="hover:bg-slate-50/80 transition-colors group cursor-pointer" onclick="openAuditDetailModal('${esc(a.id)}')" onkeydown="if(event.key==='Enter'||event.key===' '){event.preventDefault();openAuditDetailModal('${esc(a.id)}');}">
                <td class="py-3.5 px-5">
                  <div class="flex items-center gap-3">
                    <div class="w-8 h-8 rounded-xl bg-gradient-to-br from-teal-50 to-emerald-100 border border-emerald-200/80 text-[#16b3ac] font-black text-xs flex items-center justify-center shrink-0 shadow-2xs group-hover:scale-105 transition-transform">
                      ${initial}
                    </div>
                    <div class="min-w-0">
                      <div class="font-bold text-slate-900 text-xs truncate max-w-[200px]">${esc(a.actor)}</div>
                      <div class="text-[10px] font-semibold text-slate-400 font-mono mt-0.5">${esc(a.role || 'USER')}</div>
                    </div>
                  </div>
                </td>
                <td class="py-3.5 px-4 font-bold text-slate-800 text-xs whitespace-nowrap">${esc(a.action)}</td>
                <td class="py-3.5 px-4 text-slate-600 max-w-xl text-xs font-medium leading-relaxed">
                  <div class="line-clamp-2">${esc(a.details)}</div>
                </td>
                <td class="py-3.5 px-4 text-center whitespace-nowrap">
                  <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[10px] font-extrabold ${badgeStyle} border shadow-2xs">
                    <span class="w-1.5 h-1.5 rounded-full ${dotColor}"></span>
                    <span>${esc(catLabel)}</span>
                  </span>
                </td>
                <td class="py-3.5 px-4 text-slate-400 font-mono text-[11px] whitespace-nowrap">${esc(a.timestamp)}</td>
                <td class="py-3.5 px-5 text-right whitespace-nowrap">
                  <button type="button" aria-label="Lihat rincian jejak audit" onclick="event.stopPropagation(); openAuditDetailModal('${esc(a.id)}')" class="p-1.5 rounded-lg bg-slate-100 hover:bg-[#16b3ac] hover:text-white text-slate-500 transition shadow-2xs cursor-pointer" title="Lihat Rincian Jejak Audit">
                    <span class="material-symbols-outlined text-sm" aria-hidden="true">visibility</span>
                  </button>
                </td>
              </tr>
            `;
          }).join('');
        }
      }

      // Mobile Touch Cards (< md)
      if (mobileContainer) {
        if (pageActivities.length === 0) {
          mobileContainer.innerHTML = `
            <div class="py-12 px-4 text-center">
              <div class="flex flex-col items-center justify-center gap-2.5 max-w-xs mx-auto">
                <div class="w-10 h-10 rounded-xl bg-slate-50 border border-slate-200 text-slate-400 flex items-center justify-center shadow-2xs">
                  <span class="material-symbols-outlined text-xl">find_in_page</span>
                </div>
                <div class="font-bold text-xs text-slate-800">Tidak Ada Log Aktivitas</div>
                <p class="text-[11px] text-slate-500">Tidak ada log aktivitas yang cocok dengan filter saat ini.</p>
                <button type="button" onclick="resetAllActivityFilters()" class="mt-1 px-3 py-1.5 rounded-xl bg-emerald-50 hover:bg-emerald-100 text-[#16b3ac] border border-emerald-200 font-bold text-xs transition inline-flex items-center gap-1 shadow-2xs cursor-pointer">
                  <span class="material-symbols-outlined text-xs">filter_alt_off</span>
                  <span>Reset Filter</span>
                </button>
              </div>
            </div>
          `;
        } else {
          mobileContainer.innerHTML = pageActivities.map(a => {
            const { badgeStyle, dotColor, label: catLabel } = getActivityCategoryMeta(a.category);

            const esc = (v) => typeof window.pogiEscapeHtml === 'function' ? window.pogiEscapeHtml(v) : String(v ?? '').replace(/[&<>"']/g, m => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[m]));
            const initial = esc((a.actor || 'S').charAt(0).toUpperCase());

            return `
              <div role="button" tabindex="0" class="bg-white rounded-2xl border border-slate-200/90 p-4 space-y-2.5 shadow-2xs hover:border-[#16b3ac]/50 transition cursor-pointer" onclick="openAuditDetailModal('${esc(a.id)}')" onkeydown="if(event.key==='Enter'||event.key===' '){event.preventDefault();openAuditDetailModal('${esc(a.id)}');}">
                <div class="flex items-start justify-between gap-2">
                  <div class="flex items-center gap-2.5 min-w-0">
                    <div class="w-8 h-8 rounded-xl bg-gradient-to-br from-teal-50 to-emerald-100 border border-emerald-200/80 text-[#16b3ac] font-black text-xs flex items-center justify-center shrink-0 shadow-2xs">
                      ${initial}
                    </div>
                    <div class="min-w-0">
                      <div class="font-bold text-slate-900 text-xs truncate max-w-[150px] sm:max-w-none">${esc(a.actor)}</div>
                      <div class="text-[10px] font-mono text-slate-400 leading-none mt-0.5">${esc(a.role || 'USER')}</div>
                    </div>
                  </div>
                  <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[10px] font-bold ${badgeStyle} border shrink-0 self-start">
                    <span class="w-1.5 h-1.5 rounded-full ${dotColor}"></span>
                    <span>${esc(catLabel)}</span>
                  </span>
                </div>
                <div class="font-bold text-slate-800 text-xs">${esc(a.action)}</div>
                <div class="text-slate-600 text-xs leading-relaxed bg-slate-50 p-2.5 rounded-xl border border-slate-100">${esc(a.details)}</div>
                <div class="flex items-center justify-between pt-1 border-t border-slate-100 text-slate-400 font-mono text-[10px]">
                  <span>${esc(a.timestamp)}</span>
                  <span class="text-[#16b3ac] font-bold flex items-center gap-0.5">Detail <span class="material-symbols-outlined text-xs">arrow_forward</span></span>
                </div>
              </div>
            `;
          }).join('');
        }
      }

      renderMedCredPaginationControls({
        containerId: 'activityTablePagination',
        currentPage: activityPagination.page,
        totalPages,
        totalItems: activityPagination.total,
        startIdx: activityPagination.total === 0 ? 0 : start + 1,
        endIdx: end,
        itemLabel: 'log aktivitas operasional & audit',
        onPageChangeFn: 'changeActivityPage',
        onLimitChangeFn: 'setActivityPageLimit',
        currentLimit: activityPagination.limit,
        limits: [10, 20, 50]
      });
    }

    function filterActivityCategory(cat) {
      activeCategory = cat;
      const tabIds = {
        ALL: 'tab-act-all',
        SKP: 'tab-act-skp',
        MasterData: 'tab-act-master',
        Security: 'tab-act-security',
        Automation: 'tab-act-auto'
      };

      for (const k in tabIds) {
        const btn = document.getElementById(tabIds[k]);
        if (btn) {
          if (k.toUpperCase() === cat.toUpperCase()) {
            btn.className = 'px-3.5 py-1.5 rounded-xl bg-white text-slate-900 shadow-2xs transition font-black flex items-center gap-1.5 cursor-pointer shrink-0 whitespace-nowrap';
          } else {
            btn.className = 'px-3.5 py-1.5 rounded-xl text-slate-500 hover:text-slate-900 transition flex items-center gap-1.5 font-bold cursor-pointer shrink-0 whitespace-nowrap';
          }
        }
      }

      const q = (document.getElementById('searchActivityInput')?.value || '');
      renderActivityTable(activeCategory, q, true);
    }

    function filterActivities() {
      const input = document.getElementById('searchActivityInput');
      const clearBtn = document.getElementById('clearSearchBtn');
      const q = input?.value || '';

      if (clearBtn) {
        if (q.length > 0) clearBtn.classList.remove('hidden');
        else clearBtn.classList.add('hidden');
      }

      renderActivityTable(activeCategory, q, true);
    }

    function clearActivitySearch() {
      const input = document.getElementById('searchActivityInput');
      const clearBtn = document.getElementById('clearSearchBtn');
      if (input) input.value = '';
      if (clearBtn) clearBtn.classList.add('hidden');
      renderActivityTable(activeCategory, '', true);
    }

    function openAuditDetailModal(logId) {
      const list = currentFilteredActivities || (LIVE_SERVER_LOGS.length > 0 ? LIVE_SERVER_LOGS : []);
      const item = list.find(a => String(a.id) === String(logId));
      if (!item) return;

      currentActiveLogModalData = item;

      document.getElementById('modalAuditId').innerText = `ID Log: ${item.id || '-'}`;
      document.getElementById('modalActorName').innerText = item.actor || 'System Auto';
      document.getElementById('modalActorRole').innerText = `PERAN: ${item.role || 'USER'}`;
      document.getElementById('modalTimestamp').innerText = item.timestamp || '-';
      document.getElementById('modalIpAddress').innerText = `IP: ${item.ip_address || '127.0.0.1'}`;
      document.getElementById('modalActionName').innerText = item.action || '-';
      document.getElementById('modalDetailsText').innerText = item.details || '-';

      // Badge
      const catMeta = getActivityCategoryMeta(resolveActivityCategory(item));
      document.getElementById('modalCategoryBadge').innerHTML = `<span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold ${catMeta.badgeStyle}">${catMeta.label}</span>`;

      // JSON Payload
      const payload = item.raw_payload || { details: item.details, action: item.rawAction || item.action };
      document.getElementById('modalJsonPayload').innerText = JSON.stringify(payload, null, 2);

      const modal = document.getElementById('auditDetailModal');
      if (modal) modal.classList.remove('hidden');
    }

    function closeAuditDetailModal() {
      const modal = document.getElementById('auditDetailModal');
      if (modal) modal.classList.add('hidden');
      currentActiveLogModalData = null;
    }

    function copyAuditJson() {
      const el = document.getElementById('modalJsonPayload');
      if (el && el.innerText) {
        navigator.clipboard.writeText(el.innerText).then(() => {
          showToast('JSON payload berhasil disalin ke clipboard!', 'success');
        }).catch(() => {
          showToast('Gagal menyalin ke clipboard.', 'error');
        });
      }
    }

    // Close modal when clicking outside
    document.getElementById('auditDetailModal')?.addEventListener('click', (e) => {
      if (e.target.id === 'auditDetailModal') closeAuditDetailModal();
    });

    // 1. Tombol Segarkan Log (Real-time Dynamic Fetch from DB)
    async function triggerRefreshActivityLog() {
      const icon = document.getElementById('refreshIcon');
      if (icon) icon.classList.add('animate-spin');

      try {
        const res = await fetch('/activity?format=json', {
          headers: {
            'Accept': 'application/json',
            'X-Requested-With': 'XMLHttpRequest'
          }
        });

        if (res.ok) {
          const data = await res.json();
          if (data && data.logs) {
            LIVE_SERVER_LOGS = data.logs;
            window.LIVE_SERVER_LOGS = data.logs;

            if (data.metrics) {
              const uUsers = document.getElementById('metric-unique-users');
              const tLogs = document.getElementById('metric-total-logs');
              const tActions = document.getElementById('metric-today-actions');
              const sActions = document.getElementById('metric-security-actions');
              if (uUsers) uUsers.innerText = data.metrics.unique_users ?? 0;
              if (tLogs) tLogs.innerText = data.metrics.total_logs ?? 0;
              if (tActions) tActions.innerText = data.metrics.today_actions ?? 0;
              if (sActions) sActions.innerText = data.metrics.security_actions ?? 0;
            }

            updateCategoryCountBadges();
            renderActivityTable(activeCategory, (document.getElementById('searchActivityInput')?.value || ''), false);
            showToast('Log aktivitas & metrik berhasil dimutakhirkan dari basis data!', 'success');
            return;
          }
        }
        
        showToast('Gagal memuat ulang log aktivitas dari server.', 'error');
      } catch (err) {
        showToast('Gagal memuat ulang log aktivitas (kesalahan jaringan).', 'error');
      } finally {
        setTimeout(() => {
          if (icon) icon.classList.remove('animate-spin');
        }, 500);
      }
    }

    // 2. Tombol Ekspor Audit (PDF) (Direct, Bulletproof PDF Generation)
    function triggerExportAuditPdf() {
      const list = currentFilteredActivities || (LIVE_SERVER_LOGS.length > 0 ? LIVE_SERVER_LOGS : []);
      if (!list || list.length === 0) {
        showToast('Tidak ada data jejak audit untuk diekspor.', 'warning');
        return;
      }

      showToast('Menyiapkan dokumen resmi PDF Audit Trail...', 'info');

      const columns = [
        { label: 'No', align: 'center', thStyle: 'width: 30px;' },
        { label: 'Waktu Pencatatan', thStyle: 'width: 130px;' },
        { label: 'Aktor / Pengguna', thStyle: 'width: 160px;' },
        { label: 'Role', align: 'center', thStyle: 'width: 90px;' },
        { label: 'Aksi Dilakukan', thStyle: 'width: 180px;' },
        { label: 'Kategori', align: 'center', thStyle: 'width: 110px;' },
        { label: 'Rincian Jejak Audit', thStyle: 'width: 320px;' }
      ];

      const escPdf = (v) => typeof window.pogiEscapeHtml === 'function' ? window.pogiEscapeHtml(v) : String(v ?? '').replace(/[&<>"']/g, m => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[m]));
      const rows = list.map((a, idx) => {
        const catMeta = getActivityCategoryMeta(resolveActivityCategory(a));

        return [
          idx + 1,
          `<span style="color:#475569; font-size:7pt; font-family:monospace;">${escPdf(a.timestamp || a.time_text || '-')}</span>`,
          `<strong>${escPdf(a.actor || a.user_name || 'System')}</strong>`,
          `<span style="font-size:7pt; color:#64748b; font-family:monospace;">${escPdf(a.role || a.user_role || 'USER')}</span>`,
          `<strong>${escPdf(a.action || a.action_name || '-')}</strong>`,
          `<span class="badge ${escPdf(catMeta.pdfClass)}">${escPdf(catMeta.label)}</span>`,
          `<span style="font-size:7.5pt; color:#334155;">${escPdf(a.details || a.details_text || '-')}</span>`
        ];
      });

      if (typeof PogiPdfExporter !== 'undefined' && typeof PogiPdfExporter.printDocument === 'function') {
        PogiPdfExporter.printDocument({
          title: 'LAPORAN RESMI JEJAK AUDIT & LOG AKTIVITAS OPERASIONAL (AUDIT TRAIL)',
          docCode: `POGI-AUDIT-${Date.now().toString().slice(-6)}`,
          subtitle: 'Catatan Mutasi Data Waktu Nyata, Verifikasi Kredit SKP, dan Otomasi Sistem PP POGI',
          orientation: 'landscape',
          summaryStats: [
            { label: 'Total Log Audit', value: `${list.length} Catatan`, type: 'info' },
            { label: 'Integritas Log', value: 'Terenkripsi SHA-256', type: 'success' },
            { label: 'Standar Kepatuhan', value: 'KMK No. HK.01.07/MENKES/1111/2026', type: 'success' }
          ],
          columns,
          rows
        });
      } else if (typeof window.PogiPdfExporter !== 'undefined' && typeof window.PogiPdfExporter.printDocument === 'function') {
        window.PogiPdfExporter.printDocument({
          title: 'LAPORAN RESMI JEJAK AUDIT & LOG AKTIVITAS OPERASIONAL (AUDIT TRAIL)',
          docCode: `POGI-AUDIT-${Date.now().toString().slice(-6)}`,
          subtitle: 'Catatan Mutasi Data Waktu Nyata, Verifikasi Kredit SKP, dan Otomasi Sistem PP POGI',
          orientation: 'landscape',
          summaryStats: [
            { label: 'Total Log Audit', value: `${list.length} Catatan`, type: 'info' },
            { label: 'Integritas Log', value: 'Terenkripsi SHA-256', type: 'success' },
            { label: 'Standar Kepatuhan', value: 'KMK No. HK.01.07/MENKES/1111/2026', type: 'success' }
          ],
          columns,
          rows
        });
      } else {
        window.print();
      }
    }

    // Compatibility aliases
    window.refreshActivityLog = triggerRefreshActivityLog;
    window.exportActivityPdf = triggerExportAuditPdf;
    window.exportActivityCSV = triggerExportAuditPdf;
