/**
 * POGI SKP Tracker - Shared Navigation & UI Shell Utilities
 * Perkumpulan Obstetri dan Ginekologi Indonesia
 * Standard MedCred Header & Interaction Controller
 */


// Universal Safe Store Adapter (Guarantees zero ReferenceError across all views)
if (typeof window !== 'undefined') {
  if (typeof window.PogiStore === 'undefined') {
    window.PogiStore = {};
  }

  window.PogiStore._currentUser = null;
  window.PogiStore.getCurrentUser = function () {
    // Selalu prioritaskan window.AUTH_USER yang di-inject dari Blade (server-side)
    // JANGAN cache fallback guest agar tidak mengotori state sesi berikutnya
    if (typeof window !== 'undefined') {
      if (window.AUTH_USER) {
        this._currentUser = window.AUTH_USER;
        return window.AUTH_USER;
      }
      if (window.CURRENT_USER) {
        this._currentUser = window.CURRENT_USER;
        return window.CURRENT_USER;
      }
    }
    // Hanya gunakan cache jika sudah ter-set dari AUTH_USER/CURRENT_USER sebelumnya
    if (this._currentUser && this._currentUser.id !== 'guest') return this._currentUser;
    // Fallback guest — TIDAK disimpan ke cache agar tidak memblokir AUTH_USER berikutnya
    return {
      id: 'guest',
      name: 'Super Admin',
      email: '',
      role: 'GUEST',
      branch: 'Pusat'
    };
  };
  window.PogiStore.formatCurrentDate = function () {
    const d = new Date();
    const months = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
    return `${d.getDate()} ${months[d.getMonth()]} ${d.getFullYear()}`;
  };
  window.PogiStore.getDoctors = function () {
    return (window.LIVE_SERVER_DOCTORS || window.LIVE_DATABASE_DOCTORS || window.LIVE_MANAGE_DOCTORS || []);
  };
  window.PogiStore.getProvinces = function () {
    const provs = window.LIVE_SERVER_PROVINCES || window.LIVE_MANAGE_BRANCHES || [];
    return provs.map(p => typeof p === 'string' ? { name: p } : p);
  };
  window.PogiStore.getInstitutions = function () {
    return window.LIVE_MANAGE_INSTITUTIONS || window.LIVE_SERVER_INSTITUTIONS || [];
  };
  window.PogiStore.getEvents = function () {
    return window.LIVE_MANAGE_EVENTS || window.LIVE_SERVER_EVENTS || [];
  };
  window.PogiStore.getCategories = function () {
    return window.LIVE_MANAGE_CATEGORIES || [];
  };
  window.PogiStore.getUsers = function () {
    return window.LIVE_MANAGE_USERS || [];
  };
  window.PogiStore.getActivities = function () {
    return window.LIVE_SERVER_ACTIVITIES || window.LIVE_SERVER_LOGS || [];
  };
}

// Mobile Sidebar Toggle
function toggleMobileSidebar(forceOpen) {
  const sidebar = document.getElementById('appSidebar');
  const overlay = document.getElementById('sidebarOverlay');
  if (!sidebar || !overlay) return;

  const isOpen = !sidebar.classList.contains('-translate-x-full');
  const shouldOpen = forceOpen !== undefined ? forceOpen : !isOpen;

  if (shouldOpen) {
    sidebar.classList.remove('-translate-x-full');
    overlay.classList.remove('hidden', 'pointer-events-none');
    overlay.classList.add('opacity-100');
  } else {
    sidebar.classList.add('-translate-x-full');
    overlay.classList.add('hidden', 'pointer-events-none');
    overlay.classList.remove('opacity-100');
  }
  syncModalBodyScrollLock();
}

// Notification Dropdown Toggle
function toggleTopNotifDropdown() {
  const dd = document.getElementById('topNotifDropdown');
  if (dd) {
    const willOpen = dd.classList.contains('hidden');
    dd.classList.toggle('hidden');
    // Close user dropdown & search overlay if open
    const userDd = document.getElementById('topUserDropdown');
    if (userDd) userDd.classList.add('hidden');
    if (willOpen && typeof closeGlobalSearchOverlay === 'function') {
      closeGlobalSearchOverlay();
    }
  }
}

async function markAllNotificationsAsRead() {
  const badgeDot = document.getElementById('notifBadgeDot');
  const unreadBadge = document.getElementById('notifUnreadBadge');
  if (badgeDot) badgeDot.classList.add('hidden');
  if (unreadBadge) {
    unreadBadge.innerText = '0 Baru';
    unreadBadge.className = 'px-2 py-0.5 rounded-full bg-slate-100 text-slate-500 text-[10px] font-bold';
  }
  document.querySelectorAll('#notifListContainer [data-notif-item-dot]').forEach((dot) => dot.remove());
  document.querySelectorAll('#notifListContainer a.bg-teal-50\\/25').forEach((row) => row.classList.remove('bg-teal-50/25'));
  try {
    const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';
    await fetch('/notifications/mark-read', {
      method: 'POST',
      headers: {
        'Accept': 'application/json',
        'X-CSRF-TOKEN': csrf,
        'X-Requested-With': 'XMLHttpRequest',
      },
    });
  } catch (e) {}
  showToast('Semua notifikasi telah ditandai sebagai dibaca', 'info');
}

function markOneNotificationAsRead(notifId, el) {
  if (!notifId) return;
  if (el) {
    el.classList.remove('bg-teal-50/25');
    const dot = el.querySelector('[data-notif-item-dot]');
    if (dot) dot.remove();
  }
  const remainingDots = document.querySelectorAll('#notifListContainer [data-notif-item-dot]').length;
  const badgeDot = document.getElementById('notifBadgeDot');
  if (badgeDot && remainingDots === 0) {
    badgeDot.classList.add('hidden');
  }
  try {
    const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';
    fetch('/notifications/' + encodeURIComponent(notifId) + '/read', {
      method: 'POST',
      keepalive: true,
      headers: {
        'Accept': 'application/json',
        'X-CSRF-TOKEN': csrf,
        'X-Requested-With': 'XMLHttpRequest',
      },
    });
  } catch (e) {}
}

// User Profile Dropdown Toggle
function toggleTopUserDropdown() {
  const dd = document.getElementById('topUserDropdown');
  if (dd) {
    applyRbacEnforcement();
    const willOpen = dd.classList.contains('hidden');
    dd.classList.toggle('hidden');
    // Close notif dropdown & search overlay if open
    const notifDd = document.getElementById('topNotifDropdown');
    if (notifDd) notifDd.classList.add('hidden');
    if (willOpen && typeof closeGlobalSearchOverlay === 'function') {
      closeGlobalSearchOverlay();
    }
  }
}

// Global Top Search Functionality (Live Backend + In-Memory Fallback)
var __globalSearchDebounce = window.__globalSearchDebounce || null;
var __globalSearchAbort = window.__globalSearchAbort || null;

function escapeGlobalSearchHtml(value) {
  return String(value ?? '')
    .replace(/&/g, '&amp;')
    .replace(/</g, '&lt;')
    .replace(/>/g, '&gt;')
    .replace(/"/g, '&quot;')
    .replace(/'/g, '&#39;');
}

function renderGlobalSearchDropdown(dropdown, rawQuery, doctors, branches, scope = '', institutions = []) {
  const safeQuery = escapeGlobalSearchHtml(rawQuery);
  const encodedQuery = encodeURIComponent(rawQuery);
  const hasInstitutions = Array.isArray(institutions) && institutions.length > 0;
  const hasBranches = Array.isArray(branches) && branches.length > 0;
  const hasDoctors = Array.isArray(doctors) && doctors.length > 0;

  if (!hasInstitutions && !hasBranches && !hasDoctors) {
    let scopeNotice = '';
    if (scope === 'ADMIN_POGI') {
      scopeNotice = '<div class="text-[10px] text-amber-600 font-semibold mt-1">Pencarian saat ini hanya mencakup dokter, RS/faskes, &amp; cabang binaan PIC Anda.</div>';
    } else if (scope === 'ADMIN_CABANG') {
      scopeNotice = '<div class="text-[10px] text-amber-600 font-semibold mt-1">Pencarian saat ini hanya mencakup dokter &amp; RS/faskes di wilayah cabang Anda.</div>';
    }
    dropdown.innerHTML = `
      <div class="px-4 py-4 text-center text-slate-400">
        <span class="material-symbols-outlined text-2xl text-slate-300">person_search</span>
        <div class="font-bold text-xs mt-1 text-slate-600">Data tidak ditemukan untuk "${safeQuery}"</div>
        <div class="text-[10px] text-slate-400">Coba cari dengan nama dokter, RS/faskes, cabang POGI, NPA, STR, atau SIP</div>
        ${scopeNotice}
      </div>
    `;
    dropdown.classList.remove('hidden');
    return;
  }

  let html = '';

  if (hasInstitutions) {
    html += `
      <div class="px-3.5 py-1.5 text-[10px] font-bold uppercase tracking-wider text-slate-400 border-b border-slate-100 flex items-center justify-between">
        <span>Rumah Sakit / Faskes</span>
        <span>${institutions.length} Faskes</span>
      </div>
      <div class="divide-y divide-slate-50 border-b border-slate-100">
    `;
    institutions.forEach(inst => {
      const rawInstUrl = inst.url || ('/doctors?institution=' + encodeURIComponent(inst.name || ''));
      const instUrl = window.pogiSafeHttpUrl(rawInstUrl, true) || ('/doctors?institution=' + encodeURIComponent(inst.name || ''));
      const instSubParts = [inst.type && inst.type !== '-' ? inst.type : null, inst.city && inst.city !== '-' ? inst.city : null, inst.branch && inst.branch !== '-' ? inst.branch : null].filter(Boolean);
      html += `
        <a href="${escapeGlobalSearchHtml(instUrl)}" class="p-2.5 px-3.5 hover:bg-slate-50 transition cursor-pointer flex items-center gap-3 block">
          <div class="w-8 h-8 rounded-full bg-sky-50 border border-sky-200 text-sky-600 flex items-center justify-center shrink-0">
            <span class="material-symbols-outlined text-base">local_hospital</span>
          </div>
          <div class="min-w-0 flex-1">
            <div class="font-bold text-slate-900 text-xs truncate">${escapeGlobalSearchHtml(inst.name)}</div>
            <div class="text-[10px] text-slate-400 truncate mt-0.5">${escapeGlobalSearchHtml(instSubParts.join(' • ') || '-')}</div>
          </div>
          <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold bg-slate-100 text-slate-700 border border-slate-200 shrink-0">
            ${Number(inst.doctorsCount || 0)} Dokter
          </span>
        </a>
      `;
    });
    html += '</div>';
  }

  if (hasBranches) {
    html += `
      <div class="px-3.5 py-1.5 text-[10px] font-bold uppercase tracking-wider text-slate-400 border-b border-slate-100 flex items-center justify-between">
        <span>Cabang POGI</span>
        <span>${branches.length} Cabang</span>
      </div>
      <div class="divide-y divide-slate-50 border-b border-slate-100">
    `;
    branches.forEach(b => {
      const rawBranchUrl = b.url || ('/doctors?search=' + encodeURIComponent(b.branchName || ''));
      const branchUrl = window.pogiSafeHttpUrl(rawBranchUrl, true) || ('/doctors?search=' + encodeURIComponent(b.branchName || ''));
      html += `
        <a href="${escapeGlobalSearchHtml(branchUrl)}" class="p-2.5 px-3.5 hover:bg-slate-50 transition cursor-pointer flex items-center gap-3 block">
          <div class="w-8 h-8 rounded-full bg-teal-50 border border-teal-200 text-[#16b3ac] flex items-center justify-center shrink-0">
            <span class="material-symbols-outlined text-base">location_city</span>
          </div>
          <div class="min-w-0 flex-1">
            <div class="font-bold text-slate-900 text-xs truncate">${escapeGlobalSearchHtml(b.branchName)}</div>
            <div class="text-[10px] text-slate-400 truncate mt-0.5">${escapeGlobalSearchHtml(b.province || '-')}</div>
          </div>
          <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold bg-slate-100 text-slate-700 border border-slate-200 shrink-0">
            ${Number(b.doctorsCount || 0)} Dokter
          </span>
        </a>
      `;
    });
    html += '</div>';
  }

  if (hasDoctors) {
    html += `
      <div class="px-3.5 py-1.5 text-[10px] font-bold uppercase tracking-wider text-slate-400 border-b border-slate-100 flex items-center justify-between">
        <span>Dokter Sp.OG</span>
        <span>${doctors.length} Ditemukan</span>
      </div>
      <div class="divide-y divide-slate-100 sm:max-h-[300px] sm:overflow-y-auto no-scrollbar">
    `;
    doctors.forEach(d => {
      const initials = escapeGlobalSearchHtml(d.initials || d.avatar || 'DR');
      const isComplete = (d.status === 'Complete' || d.status === 'COMPLETE' || Number(d.q4Credits || d.achievedCredits || 0) >= Number(d.targetCredits || 160));
      const metaParts = [
        d.pogiId && d.pogiId !== '-' ? d.pogiId : null,
        d.hospital && d.hospital !== '-' ? d.hospital : null,
        d.branch && d.branch !== '-' ? d.branch : (d.province && d.province !== '-' ? d.province : null)
      ].filter(Boolean);
      const regParts = [
        d.strNumber && d.strNumber !== '-' ? `STR: ${d.strNumber}` : null,
        d.sipNumber && d.sipNumber !== '-' ? `SIP: ${d.sipNumber}` : null
      ].filter(Boolean);
      const safeId = escapeGlobalSearchHtml(d.id);

      html += `
        <div role="button" tabindex="0" onclick="selectGlobalSearchResult('${safeId}')" class="p-3 hover:bg-slate-50 transition cursor-pointer flex items-center gap-3">
          <div class="w-8 h-8 rounded-full bg-slate-100 border border-slate-200 text-[#16b3ac] font-black text-xs flex items-center justify-center shrink-0">
            ${initials}
          </div>
          <div class="min-w-0 flex-1">
            <div class="font-bold text-slate-900 text-xs truncate">${escapeGlobalSearchHtml(d.name)}</div>
            <div class="text-[10px] text-slate-500 truncate mt-0.5">${escapeGlobalSearchHtml(metaParts.join(' • ') || '-')}</div>
            ${regParts.length > 0 ? `<div class="text-[10px] text-slate-400 font-mono truncate">${escapeGlobalSearchHtml(regParts.join(' • '))}</div>` : ''}
          </div>
          <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[9px] font-bold ${isComplete ? 'bg-emerald-50 text-[#16b3ac] border-emerald-200' : 'bg-amber-50 text-amber-800 border-amber-200'} border shrink-0">
            ${isComplete ? 'Complete' : 'Incomplete'}
          </span>
        </div>
      `;
    });
    html += '</div>';
  }

  html += `
    <div class="px-3.5 pt-2 border-t border-slate-100 text-center">
      <a href="/doctors?search=${encodedQuery}" class="text-[#16b3ac] hover:underline font-bold text-[11px]">
        Lihat semua hasil di Direktori Dokter &rarr;
      </a>
    </div>
  `;

  dropdown.innerHTML = html;
  dropdown.classList.remove('hidden');
}

function getLocalGlobalSearchFallback(q) {
  if (typeof PogiStore === 'undefined' || typeof PogiStore.getDoctors !== 'function') {
    return { doctors: [], branches: [], institutions: [] };
  }
  const doctors = PogiStore.getDoctors() || [];
  const matches = doctors.filter(d => {
    return (d.name && d.name.toLowerCase().includes(q)) ||
      (d.branch && d.branch.toLowerCase().includes(q)) ||
      (d.pogiId && d.pogiId.toLowerCase().includes(q)) ||
      (d.nik && String(d.nik).includes(q)) ||
      (d.hospital && d.hospital.toLowerCase().includes(q)) ||
      (d.province && d.province.toLowerCase().includes(q)) ||
      (d.email && d.email.toLowerCase().includes(q)) ||
      (d.strNumber && String(d.strNumber).toLowerCase().includes(q)) ||
      (d.sipNumber && String(d.sipNumber).toLowerCase().includes(q));
  }).slice(0, 8);
  return { doctors: matches, branches: [], institutions: [] };
}

function renderMobileSearchQuickShortcuts(targetEl) {
  if (!targetEl) return;
  targetEl.innerHTML = `
    <div class="px-4 py-3 space-y-3">
      <div class="text-[11px] font-bold text-slate-400 uppercase tracking-wider">Pintasan Cepat</div>
      <div class="grid grid-cols-2 gap-2">
        <a href="/doctors" class="p-3 rounded-2xl bg-slate-50 hover:bg-slate-100 border border-slate-200/80 flex items-center gap-2.5 text-xs font-bold text-slate-800">
          <span class="w-8 h-8 rounded-xl bg-teal-50 text-[#16b3ac] flex items-center justify-center shrink-0">
            <span class="material-symbols-outlined text-lg" aria-hidden="true">group</span>
          </span>
          <span>Dokter Sp.OG</span>
        </a>
        <a href="/provinces" class="p-3 rounded-2xl bg-slate-50 hover:bg-slate-100 border border-slate-200/80 flex items-center gap-2.5 text-xs font-bold text-slate-800">
          <span class="w-8 h-8 rounded-xl bg-emerald-50 text-emerald-700 flex items-center justify-center shrink-0">
            <span class="material-symbols-outlined text-lg" aria-hidden="true">location_city</span>
          </span>
          <span>Cabang POGI</span>
        </a>
        <a href="/sip" class="p-3 rounded-2xl bg-slate-50 hover:bg-slate-100 border border-slate-200/80 flex items-center gap-2.5 text-xs font-bold text-slate-800">
          <span class="w-8 h-8 rounded-xl bg-sky-50 text-sky-700 flex items-center justify-center shrink-0">
            <span class="material-symbols-outlined text-lg" aria-hidden="true">verified_user</span>
          </span>
          <span>Pantau SIP</span>
        </a>
        <a href="/events" class="p-3 rounded-2xl bg-slate-50 hover:bg-slate-100 border border-slate-200/80 flex items-center gap-2.5 text-xs font-bold text-slate-800">
          <span class="w-8 h-8 rounded-xl bg-amber-50 text-amber-700 flex items-center justify-center shrink-0">
            <span class="material-symbols-outlined text-lg" aria-hidden="true">event</span>
          </span>
          <span>Event SKP</span>
        </a>
      </div>
      <div class="text-[11px] text-slate-400 text-center pt-1">
        Ketik minimal 2 karakter untuk mencari dokter, RS/faskes, cabang, atau nomor STR.
      </div>
    </div>
  `;
}

function openGlobalSearchOverlay() {
  const dropdown = document.getElementById('topSearchResultsDropdown');
  const resultsBody = document.getElementById('topSearchResultsBody') || dropdown;
  const topInput = document.getElementById('topGlobalSearchInput');
  const mobInput = document.getElementById('mobileGlobalSearchInput');
  const clearMob = document.getElementById('clearMobileSearchBtn');
  if (!dropdown) return;

  const isMobile = typeof window !== 'undefined' && window.innerWidth < 640;
  const currentVal = topInput ? topInput.value : '';

  if (mobInput && document.activeElement !== mobInput && mobInput.value !== currentVal) {
    mobInput.value = currentVal;
  }
  if (clearMob) {
    clearMob.classList.toggle('hidden', !(currentVal && currentVal.trim().length > 0));
  }

  if (isMobile) {
    const wasHidden = dropdown.classList.contains('hidden');
    dropdown.classList.remove('hidden');
    if (topInput) topInput.setAttribute('aria-expanded', 'true');
    if (wasHidden) {
      if ((currentVal || '').trim().length < 2) {
        renderMobileSearchQuickShortcuts(resultsBody);
      } else {
        handleGlobalTopSearch(currentVal);
      }
      if (mobInput && document.activeElement !== mobInput) {
        mobInput.focus();
      }
    }
  } else if ((currentVal || '').trim().length >= 2) {
    dropdown.classList.remove('hidden');
    if (topInput) topInput.setAttribute('aria-expanded', 'true');
  }
}

function closeGlobalSearchOverlay() {
  const dropdown = document.getElementById('topSearchResultsDropdown');
  const topInput = document.getElementById('topGlobalSearchInput');
  const mobInput = document.getElementById('mobileGlobalSearchInput');
  if (mobInput) mobInput.blur();
  if (topInput) {
    topInput.blur();
    topInput.setAttribute('aria-expanded', 'false');
  }
  if (dropdown) dropdown.classList.add('hidden');
}

function syncMobileGlobalSearch(val) {
  const topInput = document.getElementById('topGlobalSearchInput');
  const clearMob = document.getElementById('clearMobileSearchBtn');
  if (topInput) topInput.value = val;
  if (clearMob) clearMob.classList.toggle('hidden', !((val || '').trim().length > 0));
  handleGlobalTopSearch(val);
}

function handleGlobalTopSearch(query) {
  const dropdown = document.getElementById('topSearchResultsDropdown');
  const resultsBody = document.getElementById('topSearchResultsBody') || dropdown;
  const clearBtn = document.getElementById('clearTopSearchBtn');
  const clearMob = document.getElementById('clearMobileSearchBtn');
  const mobInput = document.getElementById('mobileGlobalSearchInput');
  if (!dropdown || !resultsBody) return;

  const rawQuery = (query || '').trim();
  const q = rawQuery.toLowerCase();
  if (clearBtn) {
    clearBtn.classList.toggle('hidden', q.length === 0);
  }
  if (clearMob) {
    clearMob.classList.toggle('hidden', q.length === 0);
  }
  if (mobInput && document.activeElement !== mobInput && mobInput.value !== (query || '')) {
    mobInput.value = query || '';
  }

  // If currently on /doctors, also sync with doctors table search live
  const docSearchInput = document.getElementById('searchDoctorInput');
  if (docSearchInput && typeof applyDoctorFilters === 'function') {
    docSearchInput.value = query;
    applyDoctorFilters();
  }

  if (__globalSearchDebounce) {
    clearTimeout(__globalSearchDebounce);
    __globalSearchDebounce = null;
  }
  if (__globalSearchAbort) {
    __globalSearchAbort.abort();
    __globalSearchAbort = null;
  }

  const isMobile = typeof window !== 'undefined' && window.innerWidth < 640;
  if (q.length < 2) {
    if (isMobile && !dropdown.classList.contains('hidden')) {
      renderMobileSearchQuickShortcuts(resultsBody);
    } else {
      resultsBody.innerHTML = '';
      dropdown.classList.add('hidden');
    }
    return;
  }

  resultsBody.innerHTML = `
    <div class="px-4 py-3 text-center text-slate-400 text-xs flex items-center justify-center gap-2">
      <span class="material-symbols-outlined text-base animate-spin text-[#16b3ac]">progress_activity</span>
      <span>Mencari dokter &amp; cabang POGI...</span>
    </div>
  `;
  dropdown.classList.remove('hidden');

  __globalSearchDebounce = setTimeout(async () => {
    const controller = new AbortController();
    __globalSearchAbort = controller;

    try {
      const res = await fetch('/global-search?q=' + encodeURIComponent(rawQuery), {
        headers: {
          'Accept': 'application/json',
          'X-Requested-With': 'XMLHttpRequest'
        },
        signal: controller.signal
      });

      const currentInput = document.getElementById('topGlobalSearchInput');
      if (currentInput && currentInput.value.trim().toLowerCase() !== q) {
        return;
      }

      if (!res.ok) {
        throw new Error('HTTP ' + res.status);
      }

      const data = await res.json();
      renderGlobalSearchDropdown(
        resultsBody,
        rawQuery,
        Array.isArray(data.doctors) ? data.doctors : [],
        Array.isArray(data.branches) ? data.branches : [],
        data.scope || '',
        Array.isArray(data.institutions) ? data.institutions : []
      );
    } catch (err) {
      if (err && err.name === 'AbortError') return;
      const fallback = getLocalGlobalSearchFallback(q);
      renderGlobalSearchDropdown(resultsBody, rawQuery, fallback.doctors, fallback.branches, '', fallback.institutions || []);
    }
  }, 160);
}

function handleGlobalSearchKeydown(e) {
  if (e.key === 'Enter') {
    const input = document.getElementById('topGlobalSearchInput');
    if (input && input.value.trim()) {
      window.location.href = '/doctors?search=' + encodeURIComponent(input.value.trim());
    }
  } else if (e.key === 'Escape') {
    clearGlobalTopSearch();
  }
}

function clearGlobalTopSearch(keepMobileOpen = false) {
  const input = document.getElementById('topGlobalSearchInput');
  const mobInput = document.getElementById('mobileGlobalSearchInput');
  const dropdown = document.getElementById('topSearchResultsDropdown');
  const resultsBody = document.getElementById('topSearchResultsBody') || dropdown;
  const clearBtn = document.getElementById('clearTopSearchBtn');
  const clearMob = document.getElementById('clearMobileSearchBtn');
  if (input) input.value = '';
  if (mobInput) mobInput.value = '';
  if (clearBtn) clearBtn.classList.add('hidden');
  if (clearMob) clearMob.classList.add('hidden');

  if (keepMobileOpen && typeof window !== 'undefined' && window.innerWidth < 640 && dropdown && resultsBody) {
    dropdown.classList.remove('hidden');
    renderMobileSearchQuickShortcuts(resultsBody);
    if (mobInput) mobInput.focus();
  } else {
    if (resultsBody) resultsBody.innerHTML = '';
    if (dropdown) dropdown.classList.add('hidden');
  }

  if (typeof applyDoctorFilters === 'function') {
    const docSearchInput = document.getElementById('searchDoctorInput');
    if (docSearchInput) docSearchInput.value = '';
    applyDoctorFilters();
  }
}

function selectGlobalSearchResult(docId) {
  const dropdown = document.getElementById('topSearchResultsDropdown');
  if (dropdown) dropdown.classList.add('hidden');

  if (typeof openDoctorDetailModal === 'function') {
    openDoctorDetailModal(docId);
  } else {
    window.location.href = '/doctor-detail?id=' + encodeURIComponent(docId);
  }
}

// Toast Notifications
function showToast(message, type = 'success') {
  let container = document.getElementById('toastContainer');
  if (!container) {
    container = document.createElement('div');
    container.id = 'toastContainer';
    container.className = 'fixed bottom-5 right-5 z-[10060] flex flex-col gap-2 max-w-sm w-full pointer-events-none px-4 sm:px-0';
    document.body.appendChild(container);
  }

  const toast = document.createElement('div');
  const icon = type === 'success' ? 'check_circle' : type === 'error' ? 'error' : type === 'warning' ? 'warning' : 'info';
  const bg = type === 'success' ? 'bg-[#16b3ac] text-white' : type === 'error' ? 'bg-rose-600 text-white' : type === 'warning' ? 'bg-amber-600 text-white' : 'bg-slate-900 text-white';
  const isAlert = type === 'error' || type === 'warning';

  const safeMsg = typeof window.pogiEscapeHtml === 'function'
    ? window.pogiEscapeHtml(message)
    : String(message ?? '').replace(/[&<>"']/g, (ch) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[ch]));

  toast.setAttribute('role', isAlert ? 'alert' : 'status');
  toast.setAttribute('aria-live', isAlert ? 'assertive' : 'polite');
  toast.className = `pointer-events-auto flex items-center gap-3 px-4 py-3 rounded-2xl shadow-xl ${bg} text-xs font-semibold transition-[opacity,transform] duration-300 transform translate-y-4 opacity-0`;
  toast.innerHTML = `
    <span class="material-symbols-outlined text-base shrink-0" aria-hidden="true">${icon}</span>
    <span class="flex-1">${safeMsg}</span>
    <button type="button" aria-label="Tutup notifikasi" onclick="this.parentElement.remove()" class="text-white/80 hover:text-white p-1 cursor-pointer">
      <span class="material-symbols-outlined text-xs" aria-hidden="true">close</span>
    </button>
  `;

  container.appendChild(toast);
  requestAnimationFrame(() => {
    toast.classList.remove('translate-y-4', 'opacity-0');
  });

  setTimeout(() => {
    toast.classList.add('opacity-0', 'translate-y-2');
    setTimeout(() => toast.remove(), 300);
  }, 4000);
}

// User-Friendly Error Formatter (prevents raw JS/HTTP err.message leakage)
window.pogiFormatError = function (err, fallback = 'Terjadi kendala saat memproses permintaan. Silakan coba lagi.') {
  if (!err) return fallback;
  const raw = typeof err === 'string' ? err : (err.userMessage || err.message || '');
  const technicalPattern = /(Failed to fetch|NetworkError|Unexpected token|JSON\.parse|Load failed|AbortError|TypeError|SyntaxError|SQLSTATE|PDOException|HTML)/i;
  if (!raw || technicalPattern.test(raw)) {
    return fallback;
  }
  return raw;
};

// Accessible Glassmorphic-Neumorphic Confirmation Modal (replaces browser confirm())
window.pogiConfirm = function (options) {
  const opts = typeof options === 'string'
    ? { title: 'Konfirmasi Tindakan', message: options, confirmText: 'Lanjutkan', cancelText: 'Batal', danger: false }
    : Object.assign({ title: 'Konfirmasi Tindakan', message: '', confirmText: 'Lanjutkan', cancelText: 'Batal', danger: false }, options || {});

  return new Promise((resolve) => {
    const prevFocus = document.activeElement;
    const overlay = document.createElement('div');
    overlay.setAttribute('role', 'alertdialog');
    overlay.setAttribute('aria-modal', 'true');
    overlay.setAttribute('aria-labelledby', 'pogiConfirmTitle');
    overlay.className = 'pogi-modal-overlay fixed inset-0 z-[10000] bg-slate-900/45 backdrop-blur-md flex items-center justify-center p-0 sm:p-4';
    const btnCls = opts.danger
      ? 'bg-rose-600 hover:bg-rose-700 text-white'
      : 'bg-[#16b3ac] hover:bg-[#129993] text-white';

    overlay.innerHTML = `
      <div class="pogi-modal-card bg-[#ebf1f6]/95 backdrop-blur-xl rounded-none sm:rounded-[28px] max-w-md w-full h-full sm:h-auto max-h-full sm:max-h-[90vh] flex flex-col border border-white/90 shadow-2xl overflow-hidden relative z-10">
        <div class="pogi-drawer-header p-4 sm:p-5 pb-3 sm:pb-4 flex items-center justify-between gap-2.5 border-b border-white/80 bg-white/70 shrink-0 sticky top-0 z-20">
          <div class="flex items-center gap-2.5 min-w-0 flex-1">
            <div class="w-10 h-10 rounded-xl ${opts.danger ? 'bg-rose-100 text-rose-600' : 'bg-teal-100 text-[#16b3ac]'} flex items-center justify-center shrink-0 shadow-xs">
              <span class="material-symbols-outlined text-xl" aria-hidden="true">${opts.danger ? 'warning' : 'help'}</span>
            </div>
            <div class="min-w-0 flex-1">
              <h3 id="pogiConfirmTitle" class="font-extrabold text-slate-900 text-sm leading-snug tracking-tight break-words"></h3>
            </div>
          </div>
          <button type="button" data-pogi-cancel aria-label="Tutup dialog" class="w-11 h-11 sm:w-9 sm:h-9 rounded-xl text-slate-600 hover:text-slate-900 flex items-center justify-center cursor-pointer shrink-0 transition-colors">
            <span class="material-symbols-outlined text-lg" aria-hidden="true">close</span>
          </button>
        </div>
        <div class="p-4 sm:p-6 text-xs leading-relaxed flex-1 overflow-y-auto bg-white/60 min-h-0">
          <p data-pogi-message class="text-slate-600 leading-relaxed"></p>
        </div>
        <div class="p-3.5 sm:p-4 px-4 sm:px-6 flex items-center justify-end gap-2 border-t border-white/80 bg-white/75 backdrop-blur-md shrink-0 sticky bottom-0 z-20 pogi-drawer-action-bar-parent">
          <div class="pogi-drawer-action-bar flex items-center justify-end w-full sm:w-auto gap-2">
            <button type="button" data-pogi-cancel class="px-4 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold cursor-pointer transition-colors"></button>
            <button type="button" data-pogi-ok class="px-4 py-2 rounded-xl ${btnCls} text-xs font-extrabold shadow-xs cursor-pointer transition-colors"></button>
          </div>
        </div>
      </div>
    `;

    overlay.querySelector('#pogiConfirmTitle').textContent = String(opts.title || '');
    overlay.querySelector('[data-pogi-message]').textContent = String(opts.message || '');
    overlay.querySelector('button[data-pogi-cancel]:not([aria-label])').textContent = String(opts.cancelText || 'Batal');
    overlay.querySelector('[data-pogi-ok]').textContent = String(opts.confirmText || 'Lanjutkan');

    function cleanup(result) {
      document.removeEventListener('keydown', onKey);
      overlay.remove();
      window.PogiDrawer?.syncBodyScrollLock();
      if (prevFocus && typeof prevFocus.focus === 'function') prevFocus.focus();
      resolve(result);
    }
    function onKey(e) {
      if (e.key === 'Escape') cleanup(false);
    }
    overlay.addEventListener('click', (e) => { if (e.target === overlay) cleanup(false); });
    overlay.querySelectorAll('[data-pogi-cancel]').forEach((btn) => btn.addEventListener('click', () => cleanup(false)));
    overlay.querySelector('[data-pogi-ok]')?.addEventListener('click', () => cleanup(true));
    document.addEventListener('keydown', onKey);
    document.body.appendChild(overlay);
    const card = overlay.querySelector('.pogi-modal-card');
    window.PogiDrawer?.attachSwipe(card, { breakpoint: 640, onClose: () => cleanup(false) });
    window.PogiDrawer?.syncBodyScrollLock();
    overlay.querySelector('[data-pogi-ok]')?.focus();
  });
};

// Accessible Glassmorphic-Neumorphic Prompt Modal (replaces browser prompt())
window.pogiPrompt = function (options) {
  const opts = typeof options === 'string'
    ? { title: 'Masukkan Keterangan', message: options, defaultValue: '', placeholder: '', confirmText: 'Simpan', cancelText: 'Batal' }
    : Object.assign({ title: 'Masukkan Keterangan', message: '', defaultValue: '', placeholder: '', confirmText: 'Simpan', cancelText: 'Batal' }, options || {});

  return new Promise((resolve) => {
    const prevFocus = document.activeElement;
    const overlay = document.createElement('div');
    overlay.setAttribute('role', 'dialog');
    overlay.setAttribute('aria-modal', 'true');
    overlay.setAttribute('aria-labelledby', 'pogiPromptTitle');
    overlay.className = 'pogi-modal-overlay fixed inset-0 z-[10000] bg-slate-900/45 backdrop-blur-md flex items-center justify-center p-0 sm:p-4';
    overlay.innerHTML = `
      <div class="pogi-modal-card bg-[#ebf1f6]/95 backdrop-blur-xl rounded-none sm:rounded-[28px] max-w-md w-full h-full sm:h-auto max-h-full sm:max-h-[90vh] flex flex-col border border-white/90 shadow-2xl overflow-hidden relative z-10">
        <div class="pogi-drawer-header p-4 sm:p-5 pb-3 sm:pb-4 flex items-center justify-between gap-2.5 border-b border-white/80 bg-white/70 shrink-0 sticky top-0 z-20">
          <div class="flex items-center gap-2.5 min-w-0 flex-1">
            <div class="w-10 h-10 rounded-xl bg-rose-100 text-rose-600 flex items-center justify-center shrink-0 shadow-xs">
              <span class="material-symbols-outlined text-xl" aria-hidden="true">edit_note</span>
            </div>
            <div class="min-w-0 flex-1">
              <h3 id="pogiPromptTitle" class="font-extrabold text-slate-900 text-sm leading-snug tracking-tight break-words"></h3>
            </div>
          </div>
          <button type="button" data-pogi-cancel aria-label="Tutup dialog" class="w-11 h-11 sm:w-9 sm:h-9 rounded-xl text-slate-600 hover:text-slate-900 flex items-center justify-center cursor-pointer shrink-0 transition-colors">
            <span class="material-symbols-outlined text-lg" aria-hidden="true">close</span>
          </button>
        </div>
        <div class="p-4 sm:p-6 space-y-3 text-xs leading-relaxed flex-1 overflow-y-auto bg-white/60 min-h-0">
          <p data-pogi-message class="text-slate-600 leading-relaxed"></p>
          <input type="text" data-pogi-input class="neu-inset w-full px-3.5 py-2.5 rounded-2xl text-base sm:text-xs font-medium text-slate-800 focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#16b3ac]/40" />
        </div>
        <div class="p-3.5 sm:p-4 px-4 sm:px-6 flex items-center justify-end gap-2 border-t border-white/80 bg-white/75 backdrop-blur-md shrink-0 sticky bottom-0 z-20 pogi-drawer-action-bar-parent">
          <div class="pogi-drawer-action-bar flex items-center justify-end w-full sm:w-auto gap-2">
            <button type="button" data-pogi-cancel class="px-4 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold cursor-pointer transition-colors"></button>
            <button type="button" data-pogi-ok class="px-4 py-2 rounded-xl bg-rose-600 hover:bg-rose-700 text-white text-xs font-extrabold shadow-xs cursor-pointer transition-colors"></button>
          </div>
        </div>
      </div>
    `;
    overlay.querySelector('#pogiPromptTitle').textContent = String(opts.title || '');
    overlay.querySelector('[data-pogi-message]').textContent = String(opts.message || '');
    overlay.querySelector('button[data-pogi-cancel]:not([aria-label])').textContent = String(opts.cancelText || 'Batal');
    overlay.querySelector('[data-pogi-ok]').textContent = String(opts.confirmText || 'Simpan');
    const input = overlay.querySelector('[data-pogi-input]');
    if (input) {
      input.value = opts.defaultValue || '';
      if (opts.placeholder) input.placeholder = opts.placeholder;
    }
    function cleanup(val) {
      document.removeEventListener('keydown', onKey);
      overlay.remove();
      window.PogiDrawer?.syncBodyScrollLock();
      if (prevFocus && typeof prevFocus.focus === 'function') prevFocus.focus();
      resolve(val);
    }
    function onKey(e) {
      if (e.key === 'Escape') cleanup(null);
      if (e.key === 'Enter' && document.activeElement === input) cleanup(input.value);
    }
    overlay.addEventListener('click', (e) => { if (e.target === overlay) cleanup(null); });
    overlay.querySelectorAll('[data-pogi-cancel]').forEach((btn) => btn.addEventListener('click', () => cleanup(null)));
    overlay.querySelector('[data-pogi-ok]')?.addEventListener('click', () => cleanup(input ? input.value : ''));
    document.addEventListener('keydown', onKey);
    document.body.appendChild(overlay);
    const card = overlay.querySelector('.pogi-modal-card');
    window.PogiDrawer?.attachSwipe(card, { breakpoint: 640, onClose: () => cleanup(null) });
    window.PogiDrawer?.syncBodyScrollLock();
    input?.focus();
    input?.select();
  });
};

// Logout Confirmation & Secure Session Invalidation
async function performLogout() {
  const ok = await window.pogiConfirm({
    title: 'Keluar dari Konsol POGI?',
    message: 'Sesi Anda di perangkat ini akan diakhiri. Anda perlu masuk kembali untuk mengakses data.',
    confirmText: 'Keluar Sesi',
    cancelText: 'Batal',
    danger: false,
  });
  if (ok) {
    try {
      localStorage.removeItem('pogi_current_user');
      sessionStorage.clear();
    } catch (e) { }

    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
    if (csrfToken) {
      const form = document.createElement('form');
      form.method = 'POST';
      form.action = '/logout';
      const tokenInput = document.createElement('input');
      tokenInput.type = 'hidden';
      tokenInput.name = '_token';
      tokenInput.value = csrfToken;
      form.appendChild(tokenInput);
      document.body.appendChild(form);
      form.submit();
    } else {
      window.location.href = '/login';
    }
  }
}

// Global Click-Outside Listener to Close Dropdowns
document.addEventListener('click', (e) => {
  // 1. Org Scope Dropdown
  const orgBtn = document.getElementById('headerOrgScopeBtn');
  const orgDropdown = document.getElementById('orgScopeDropdown');
  if (orgBtn && orgDropdown && !orgBtn.contains(e.target) && !orgDropdown.contains(e.target)) {
    orgDropdown.classList.add('hidden');
  }

  // 2. Notifications Dropdown
  const notifBtn = document.getElementById('topNotifBtn');
  const notifDropdown = document.getElementById('topNotifDropdown');
  if (notifBtn && notifDropdown && !notifBtn.contains(e.target) && !notifDropdown.contains(e.target)) {
    notifDropdown.classList.add('hidden');
  }

  // 3. User Avatar Dropdown
  const userBtn = document.getElementById('topUserBtn');
  const userDropdown = document.getElementById('topUserDropdown');
  if (userBtn && userDropdown && !userBtn.contains(e.target) && !userDropdown.contains(e.target)) {
    userDropdown.classList.add('hidden');
  }

  // 4. Global Search Results Dropdown
  const searchInput = document.getElementById('topGlobalSearchInput');
  const searchDropdown = document.getElementById('topSearchResultsDropdown');
  if (searchInput && searchDropdown && !searchInput.contains(e.target) && !searchDropdown.contains(e.target)) {
    searchDropdown.classList.add('hidden');
  }
});

// Auto-handle query parameters when page loads (e.g. search query or openDoc)
document.addEventListener('DOMContentLoaded', () => {
  try {
    const params = new URLSearchParams(window.location.search);
    const searchParam = params.get('search');
    if (searchParam) {
      const topInput = document.getElementById('topGlobalSearchInput');
      if (topInput) {
        topInput.value = searchParam;
        const clearBtn = document.getElementById('clearTopSearchBtn');
        if (clearBtn) clearBtn.classList.remove('hidden');
      }
      const docSearchInput = document.getElementById('searchDoctorInput');
      if (docSearchInput) {
        docSearchInput.value = searchParam;
        if (typeof applyDoctorFilters === 'function') {
          setTimeout(applyDoctorFilters, 100);
        }
      }
    }

    const openDocId = params.get('openDoc');
    if (openDocId && typeof openDoctorDetailModal === 'function') {
      setTimeout(() => {
        openDoctorDetailModal(openDocId);
      }, 300);
    }
  } catch (err) { }
});


window.rbacCan = function (permissions) {
  const perms = typeof window !== 'undefined' ? window.AUTH_PERMISSIONS : null;
  if (!perms || typeof perms !== 'object') {
    return null; // Dynamic map unavailable (e.g., static dist HTML fallback)
  }
  const roleMeta = window.AUTH_ROLE_META || {};
  const user = window.AUTH_USER || {};
  if (roleMeta.is_locked_full || String(user.role || '').toUpperCase() === 'SUPER_ADMIN') {
    return true;
  }
  const list = Array.isArray(permissions)
    ? permissions
    : String(permissions || '').split(/[|,]/).map(s => s.trim()).filter(Boolean);
  return list.some(k => Boolean(perms[k]));
};

function toggleRbacElementVisibility(el, allowed) {
  if (!el) return;
  if (allowed) {
    el.classList.remove('hidden');
    if (el.style.display === 'none') {
      el.style.display = el.classList.contains('nav-item') ? 'flex' : '';
    }
  } else {
    el.classList.add('hidden');
    el.style.display = 'none';
  }
}

function applyRbacEnforcement() {
  let user = null;
  if (typeof PogiStore !== 'undefined' && typeof PogiStore.getCurrentUser === 'function') {
    user = PogiStore.getCurrentUser();
  } else if (typeof window !== 'undefined' && window.AUTH_USER) {
    user = window.AUTH_USER;
  }
  if (!user) return;

  const rawRole = (user.role || '').toUpperCase();
  let roleKey = rawRole || 'SUPER_ADMIN';
  if (rawRole === 'SUPER_ADMIN' || rawRole === 'SUPER ADMIN') {
    roleKey = 'SUPER_ADMIN';
  } else if (rawRole === 'ADMIN_PUSAT' || rawRole === 'ADMIN PUSAT') {
    roleKey = 'ADMIN_PUSAT';
  } else if (rawRole === 'ADMIN_POGI' || rawRole === 'ADMIN POGI' || rawRole === 'VERIFIKATOR' || rawRole === 'ADMIN_OPERASIONAL') {
    roleKey = 'ADMIN_POGI';
  } else if (rawRole === 'ADMIN_CABANG' || rawRole === 'ADMIN CABANG') {
    roleKey = 'ADMIN_CABANG';
  } else if (rawRole === 'DOKTER' || rawRole === 'USER_DOKTER' || rawRole === 'USER/DOKTER' || rawRole === 'USER') {
    roleKey = 'DOKTER';
  }

  const hasDynamicRbac = typeof window !== 'undefined' &&
    window.AUTH_RBAC_RULES &&
    typeof window.AUTH_RBAC_RULES === 'object' &&
    Object.keys(window.AUTH_RBAC_RULES).length > 0;

  // 1. Sync dropdowns / switchers
  // Helper to extract clean initials from full name
  function extractUserInitials(name, roleKey, defaultAvatar) {
    if (defaultAvatar && defaultAvatar !== 'AP' && defaultAvatar.trim() !== '') return defaultAvatar.trim();
    if (name && typeof name === 'string' && name.trim()) {
      const clean = name.replace(/^(dr\.|dr\s+|drg\.|prof\.|prof\s+)/i, '')
                        .replace(/,\s*(Sp\.OG|S\.Farm|M\.Kes|MARS|PhD|M\.Ked|S\.Ked|M\.Biomed|Subsp\.[a-zA-Z]+).*$/i, '')
                        .trim();
      const parts = clean.split(/\s+/).filter(Boolean);
      if (parts.length >= 2) {
        return (parts[0][0] + parts[1][0]).toUpperCase();
      } else if (parts.length === 1 && parts[0].length >= 1) {
        return parts[0][0].toUpperCase();
      }
    }
    if (defaultAvatar && defaultAvatar.trim() !== '') return defaultAvatar.trim();
    if (roleKey === 'SUPER_ADMIN') return 'SA';
    if (roleKey === 'ADMIN_PUSAT') return 'BP';
    if (roleKey === 'ADMIN_CABANG') return 'DF';
    if (roleKey === 'DOKTER') return 'CS';
    return 'SR'; // Default Admin POGI: Siti Rahma (SR)
  }

  const userInitials = extractUserInitials(user.name || user.displayName, roleKey, user.avatar);
  const userBgClass = user.avatarBg || (roleKey === 'SUPER_ADMIN' ? 'bg-purple-700 text-white' : (roleKey === 'ADMIN_PUSAT' ? 'bg-indigo-700 text-white' : (roleKey === 'ADMIN_CABANG' ? 'bg-sky-700 text-white' : (roleKey === 'DOKTER' ? 'bg-teal-700 text-white' : 'bg-[#16b3ac] text-white'))));

  // 1. Sync dropdowns / switchers
  const topSelect = document.getElementById('topHeaderRoleSelect');
  if (topSelect) topSelect.value = roleKey;
  const switcherSelect = document.getElementById('headerRoleSwitcher');
  if (switcherSelect) switcherSelect.value = roleKey;

  // 2. Update Sidebar bottom profile card
  const aside = document.querySelector('aside');
  if (aside) {
    const logoutBtn = aside.querySelector('button[onclick*="performLogout"]') ||
      aside.querySelector('button[title*="Keluar"]') ||
      aside.querySelector('button[title*="Sesi"]') ||
      aside.querySelector('button .material-symbols-outlined');
    const profileCard = document.getElementById('sidebarUserProfileCard') ||
      (logoutBtn ? logoutBtn.closest('.rounded-xl') : null);
    if (profileCard) {
      const avatarEl = document.getElementById('sidebarUserAvatar') ||
        profileCard.querySelector('#sidebarUserAvatar') ||
        profileCard.querySelector('.rounded-full') ||
        profileCard.querySelector('.w-9.h-9') ||
        profileCard.querySelector('.w-8.h-8');
      if (avatarEl) {
        avatarEl.innerText = userInitials;
        avatarEl.className = 'w-9 h-9 rounded-full ' + userBgClass + ' font-bold text-xs flex items-center justify-center shrink-0 shadow-2xs';
      }
      const nameEl = document.getElementById('sidebarUserName') ||
        profileCard.querySelector('#sidebarUserName') ||
        profileCard.querySelector('.text-slate-900') ||
        profileCard.querySelector('.text-slate-800');
      if (nameEl) {
        nameEl.innerText = user.name || user.displayName || 'Super Admin';
      }
      const roleEl = document.getElementById('sidebarUserRole') ||
        document.getElementById('sidebarUserEmail') ||
        profileCard.querySelector('#sidebarUserRole') ||
        profileCard.querySelector('#sidebarUserEmail') ||
        profileCard.querySelector('.uppercase') ||
        profileCard.querySelector('.font-mono');
      if (roleEl) {
        roleEl.innerText = user.shortRole || user.roleLabel || user.email || roleKey;
        const roleColorClass = roleKey === 'SUPER_ADMIN' ? 'text-purple-700' : (roleKey === 'ADMIN_PUSAT' ? 'text-indigo-700' : (roleKey === 'ADMIN_CABANG' ? 'text-sky-700' : (roleKey === 'DOKTER' ? 'text-teal-700' : 'text-[#16b3ac]')));
        roleEl.className = 'text-[9px] font-bold ' + roleColorClass + ' uppercase tracking-wider truncate';
      }
    }

    // Nav Item Visibility: Gunakan aturan RBAC dinamis bila tersedia, fallback statis untuk dist HTML
    if (!hasDynamicRbac) {
      document.querySelectorAll('a[href*="admin-performance"]').forEach(link => {
        link.style.display = (roleKey === 'SUPER_ADMIN' || roleKey === 'ADMIN_PUSAT') ? 'flex' : 'none';
      });
      document.querySelectorAll('a[href*="manage"]').forEach(link => {
        link.style.display = (roleKey === 'DOKTER') ? 'none' : 'flex';
      });
      document.querySelectorAll('a[href*="provinces"], a[href*="activity"]').forEach(link => {
        link.style.display = (roleKey === 'DOKTER') ? 'none' : 'flex';
      });
      const allDivs = aside.querySelectorAll('div');
      allDivs.forEach(div => {
        if (div.children.length === 0 && div.innerText && div.innerText.trim().startsWith('PENGATURAN DATA')) {
          div.style.display = (roleKey === 'DOKTER') ? 'none' : 'block';
        }
      });
    }
  }

  // 3. Update Top Header User Avatar button & profile dropdown
  const topUserBtn = document.getElementById('topUserBtn');
  if (topUserBtn) {
    const initialsSpan = topUserBtn.querySelector('#headerUserInitials') ||
                         topUserBtn.querySelector('span') ||
                         topUserBtn.querySelector('div');
    if (initialsSpan) {
      initialsSpan.innerText = userInitials;
    } else {
      topUserBtn.innerText = userInitials;
    }
    topUserBtn.className = 'w-9 h-9 rounded-full ' + userBgClass + ' font-black text-xs flex items-center justify-center shadow-xs transition cursor-pointer ring-2 ring-emerald-600/20';
    topUserBtn.title = 'Profil: ' + (user.name || 'Super Admin');
  }

  const ddAvatar = document.getElementById('headerDropdownAvatar') ||
                   document.querySelector('#topUserDropdown .rounded-full');
  if (ddAvatar) {
    ddAvatar.innerText = userInitials;
    ddAvatar.className = 'w-10 h-10 rounded-full ' + userBgClass + ' font-black text-sm flex items-center justify-center shrink-0 shadow-2xs';
  }
  const ddName = document.getElementById('headerDropdownName') ||
                 document.querySelector('#topUserDropdown .text-slate-900');
  if (ddName) {
    ddName.innerText = user.name || user.displayName || 'Super Admin';
  }
  const ddRole = document.getElementById('headerDropdownRole') ||
                 document.querySelector('#topUserDropdown .text-slate-500');
  if (ddRole) {
    const roleLabelMap = {
      SUPER_ADMIN: 'Super Admin Sistem',
      ADMIN_POGI: 'Admin Pengurus Pusat',
      ADMIN_CABANG: 'Admin Pengurus Cabang',
      DOKTER: 'Dokter Sp.OG',
    };
    ddRole.innerText = user.roleLabel || user.shortRole || roleLabelMap[roleKey] || roleKey;
  }

  // 4. Update Header Scope button label
  const orgBtn = document.getElementById('headerOrgScopeBtn') ||
    document.getElementById('orgScopeBtn') ||
    document.querySelector('header button[onclick*="OrgScope"]');
  if (orgBtn) {
    const orgSpan = orgBtn.querySelector('span.truncate') ||
      document.getElementById('selectedOrgScopeLabel') ||
      orgBtn.querySelector('span:not(.material-symbols-outlined)');
    if (orgSpan) {
      if (roleKey === 'ADMIN_CABANG' && user.branch && user.branch !== 'Nasional') {
        orgSpan.innerText = 'Wilayah Cabang: ' + user.branch;
      } else if (roleKey === 'DOKTER') {
        orgSpan.innerText = 'Dokter Spesialis POGI';
      } else {
        if (!orgSpan.innerText.includes('POGI Cabang')) {
          orgSpan.innerText = 'Semua Wilayah Nasional (35 Cabang)';
        }
      }
    }
  }

  // 5. Dynamic UI Visibility & Selector Enforcement + Page Guarding
  const currentPath = window.location.pathname.toLowerCase();

  if (hasDynamicRbac) {
    // a) Evaluasi seluruh elemen dengan atribut [data-rbac]
    document.querySelectorAll('[data-rbac]').forEach(el => {
      const expr = el.getAttribute('data-rbac');
      if (!expr) return;
      const allowed = window.rbacCan(expr);
      if (allowed !== null) {
        toggleRbacElementVisibility(el, allowed);
      }
    });

    // b) Evaluasi seluruh selector CSS kustom yang terdaftar pada AUTH_RBAC_RULES
    Object.values(window.AUTH_RBAC_RULES).forEach(rule => {
      if (!rule || !Array.isArray(rule.selectors) || rule.selectors.length === 0) return;
      rule.selectors.forEach(selector => {
        const sel = String(selector || '').trim();
        if (!sel || sel.startsWith('[data-rbac=')) return;
        try {
          document.querySelectorAll(sel).forEach(el => {
            toggleRbacElementVisibility(el, Boolean(rule.allowed));
          });
        } catch (err) { /* ignore invalid selector */ }
      });
    });

    // c) Sembunyikan elemen legacy (.rbac-write / .rbac-operational) yang belum punya data-rbac khusus
    const isViewOnlyRole = (roleKey === 'ADMIN_PUSAT' || roleKey === 'ADMIN_CABANG' || roleKey === 'DOKTER');
    document.querySelectorAll('.rbac-write:not([data-rbac]), .rbac-operational:not([data-rbac])').forEach(el => {
      toggleRbacElementVisibility(el, !isViewOnlyRole);
    });
  } else {
    const isViewOnlyRole = (roleKey === 'ADMIN_PUSAT' || roleKey === 'ADMIN_CABANG' || roleKey === 'DOKTER');
    document.querySelectorAll('.rbac-write, .rbac-operational').forEach(el => {
      toggleRbacElementVisibility(el, !isViewOnlyRole);
    });
  }

  // Guard: admin-performance.html — Gunakan permission dinamis bila tersedia
  const canViewPerformance = hasDynamicRbac
    ? window.rbacCan('menu.admin_performance|page.admin_performance')
    : (roleKey === 'SUPER_ADMIN' || roleKey === 'ADMIN_PUSAT');
  if (currentPath.includes('admin-performance') && !canViewPerformance) {
    const mainEl = document.querySelector('main');
    if (mainEl) {
      mainEl.innerHTML = `
        <div class="p-8 max-w-xl mx-auto my-12 bg-white rounded-3xl border border-rose-200 shadow-xl text-center space-y-4">
          <div class="w-16 h-16 rounded-2xl bg-rose-100 text-rose-600 flex items-center justify-center mx-auto">
            <span class="material-symbols-outlined text-3xl">lock</span>
          </div>
          <h2 class="text-lg font-black text-slate-900">Akses Modul Terbatas (RBAC)</h2>
          <p class="text-xs text-slate-600 leading-relaxed">
            Modul <strong>Admin Performance &amp; SLA Tracker</strong> adalah instrumen evaluasi nasional untuk <strong>Admin Pusat</strong> dan <strong>Super Admin</strong> guna memantau performa serta kecepatan verifikasi tim Admin POGI.
          </p>
          <div class="pt-2">
            <a href="/dashboard" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-[#16b3ac] text-white text-xs font-bold hover:bg-[#129993] transition">
              <span class="material-symbols-outlined text-sm">dashboard</span>
              <span>Kembali ke Dashboard</span>
            </a>
          </div>
        </div>
      `;
    }
    return;
  }

  // Guard: manage.html untuk role tanpa izin menu.manage
  const canViewManage = hasDynamicRbac
    ? window.rbacCan('menu.manage')
    : (roleKey !== 'DOKTER');
  if (currentPath.includes('manage') && !canViewManage) {
    const mainEl = document.querySelector('main');
    if (mainEl) {
      mainEl.innerHTML = `
        <div class="p-8 max-w-xl mx-auto my-12 bg-white rounded-3xl border border-rose-200 shadow-xl text-center space-y-4">
          <div class="w-16 h-16 rounded-2xl bg-rose-100 text-rose-600 flex items-center justify-center mx-auto">
            <span class="material-symbols-outlined text-3xl">admin_panel_settings</span>
          </div>
          <h2 class="text-lg font-black text-slate-900">Akses Pengaturan Terbatas (RBAC)</h2>
          <p class="text-xs text-slate-600 leading-relaxed">
            Modul <strong>Pengaturan Data (Manage)</strong> hanya dapat diakses oleh Administrator &amp; Admin POGI. Sebagai dokter, Anda dapat mengakses portofolio SKP Anda secara mandiri.
          </p>
          <div class="pt-2">
            <a href="/doctor-detail" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-[#16b3ac] text-white text-xs font-bold hover:bg-[#129993] transition">
              <span class="material-symbols-outlined text-sm">person</span>
              <span>Ke Profil SKP Saya</span>
            </a>
          </div>
        </div>
      `;
    }
    return;
  }

  // Guard: manage.html Tab User
  const canViewManageUser = hasDynamicRbac
    ? window.rbacCan('menu.manage.user')
    : (roleKey === 'SUPER_ADMIN' || roleKey === 'ADMIN_PUSAT');
  if (currentPath.includes('manage') && !canViewManageUser) {
    const tabUserBtn = document.getElementById('tab-btn-user');
    const sideUserBtn = document.getElementById('side-nav-user');
    if (tabUserBtn) tabUserBtn.style.display = 'none';
    if (sideUserBtn) sideUserBtn.style.display = 'none';
    const urlParams = new URLSearchParams(window.location.search);
    if (urlParams.get('tab') === 'user' && typeof switchManageTab === 'function') {
      switchManageTab('doctor');
      showToast('Tab Kelola Pengguna hanya dapat diakses oleh Super Admin & Admin Pusat.', 'warning');
    }
  }
}

document.addEventListener('DOMContentLoaded', () => {
  setTimeout(() => {
    applyRbacEnforcement();
  }, 30);
});

// =========================================================================
// UNIVERSAL MODAL VIEWPORT HOISTER & Z-INDEX STANDARDIZATION
// Memastikan seluruh modal di seluruh aplikasi lepas dari stacking context
// (overflow-hidden / transform / anim), berposisi fixed inset-0 level body,
// dan memiliki z-[9999] agar backdrop overlay menutupi 100% layar (sidebar & header).
// =========================================================================
window.pogiEscapeHtml = window.pogiEscapeHtml || function (val) {
  return String(val ?? '')
    .replace(/&/g, '&amp;')
    .replace(/</g, '&lt;')
    .replace(/>/g, '&gt;')
    .replace(/"/g, '&quot;')
    .replace(/'/g, '&#39;');
};

window.pogiSafeHttpUrl = window.pogiSafeHttpUrl || function (rawUrl, allowRelative = false) {
  const trimmed = String(rawUrl ?? '').trim();
  if (!trimmed) return '';
  if (allowRelative && trimmed.startsWith('/') && !trimmed.startsWith('//')) {
    return trimmed;
  }
  try {
    const parsed = new URL(trimmed, window.location.origin);
    if (parsed.protocol === 'http:' || parsed.protocol === 'https:') {
      return allowRelative ? parsed.href : (trimmed.startsWith('http://') || trimmed.startsWith('https://') ? parsed.href : '');
    }
  } catch (_) {}
  return '';
};

window.pogiGetCsrfToken = window.pogiGetCsrfToken || function () {
  return document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
};

/**
 * Shared accessible pagination component (minimum 36px touch targets + Select2 hydration).
 */
window.pogiRenderPagination = window.pogiRenderPagination || function ({
  containerId,
  currentPage,
  totalPages,
  totalItems,
  startIdx,
  endIdx,
  itemLabel = 'data',
  onPageChangeFn,
  onLimitChangeFn = null,
  currentLimit = 25,
  limits = [10, 25, 50],
  compact = false,
}) {
  const el = document.getElementById(containerId);
  if (!el) return;

  if (!totalItems || totalItems === 0) {
    el.innerHTML = '<div class="text-slate-400 text-xs py-1 text-center w-full">Tidak ada data untuk ditampilkan</div>';
    return;
  }

  const safeFnPattern = /^[A-Za-z_$][A-Za-z0-9_$.]*(\.bind\(null,\s*'[A-Za-z0-9_-]+'\))?$/;
  const safePageFn = safeFnPattern.test(String(onPageChangeFn || '').trim()) ? String(onPageChangeFn).trim() : '';
  const safeLimitFn = safeFnPattern.test(String(onLimitChangeFn || '').trim()) ? String(onLimitChangeFn).trim() : '';
  const invokePage = (pg) => safePageFn ? `${safePageFn}(${Number(pg)})` : '';

  const isMobile = typeof window !== 'undefined' && window.innerWidth < 640;

  if (isMobile && safeLimitFn) {
    const shownCount = Math.min(Number(endIdx) || 0, Number(totalItems) || 0);
    const remaining = Math.max(0, (Number(totalItems) || 0) - shownCount);
    const nextStep = Math.min(10, remaining);
    const nextLimit = shownCount + nextStep;
    const progressPct = totalItems > 0 ? Math.min(100, Math.round((shownCount / totalItems) * 100)) : 100;

    el.innerHTML = `
      <div class="w-full space-y-2.5">
        <div class="flex items-center justify-between text-[11px] text-slate-500 font-medium">
          <span>Menampilkan <strong class="text-slate-900">${shownCount}</strong> dari <strong class="text-slate-900">${totalItems}</strong> data</span>
          <span class="font-mono text-[10px] text-slate-400">${progressPct}%</span>
        </div>
        <div class="w-full h-1.5 rounded-full bg-slate-200/75 overflow-hidden">
          <div class="h-1.5 rounded-full bg-[#16b3ac] transition-[width] duration-300" style="width: ${progressPct}%"></div>
        </div>
        ${remaining > 0 ? `
          <button type="button" onclick="${safeLimitFn}(${nextLimit})" class="w-full min-h-[42px] py-2.5 px-4 rounded-xl bg-white hover:bg-slate-50 active:bg-slate-100 border border-slate-200/90 text-slate-800 font-bold text-xs shadow-2xs inline-flex items-center justify-center gap-1.5 transition cursor-pointer">
            <span class="material-symbols-outlined text-base text-[#16b3ac]" aria-hidden="true">expand_more</span>
            <span>Muat ${nextStep} Lagi (${remaining} tersisa)</span>
          </button>
        ` : `
          <div class="text-center text-[11px] font-semibold text-emerald-700 py-1">
            Semua ${totalItems} data sudah ditampilkan
          </div>
        `}
      </div>
    `;
    return;
  }

  let btnsHtml = '';
  const isFirst = currentPage <= 1;
  btnsHtml += `
    <button type="button" aria-label="Halaman sebelumnya" onclick="${invokePage(currentPage - 1)}" ${isFirst ? 'disabled class="w-9 h-9 sm:w-auto sm:min-h-[36px] sm:px-3 sm:py-1.5 rounded-xl bg-slate-100 border border-slate-200/70 text-slate-400 text-xs font-bold cursor-not-allowed inline-flex items-center justify-center gap-1 shrink-0"' : 'class="w-9 h-9 sm:w-auto sm:min-h-[36px] sm:px-3 sm:py-1.5 rounded-xl bg-white border border-slate-200 text-slate-700 hover:bg-slate-50 text-xs font-bold inline-flex items-center justify-center gap-1 transition shadow-2xs shrink-0 cursor-pointer"'}>
      <span class="material-symbols-outlined text-base sm:text-sm" aria-hidden="true">chevron_left</span>
      <span class="hidden sm:inline">${compact ? 'Prev' : 'Sebelumnya'}</span>
    </button>
  `;

  const maxButtons = isMobile ? 3 : (compact ? 4 : 5);
  let startP = Math.max(1, currentPage - Math.floor(maxButtons / 2));
  let endP = Math.min(totalPages, startP + maxButtons - 1);
  if (endP - startP < maxButtons - 1) {
    startP = Math.max(1, endP - maxButtons + 1);
  }

  if (!compact && startP > 1) {
    btnsHtml += `<button type="button" aria-label="Halaman 1" onclick="${invokePage(1)}" class="w-9 h-9 rounded-xl text-xs font-bold transition inline-flex items-center justify-center bg-white border border-slate-200 text-slate-600 hover:bg-slate-50 shrink-0 cursor-pointer">1</button>`;
    if (startP > 2) {
      btnsHtml += '<span class="px-0.5 sm:px-1 text-slate-400 font-bold self-center text-xs shrink-0">...</span>';
    }
  }

  for (let p = startP; p <= endP; p++) {
    const isActive = (p === currentPage);
    btnsHtml += `
      <button type="button" aria-label="Halaman ${p}" ${isActive ? 'aria-current="page"' : ''} onclick="${invokePage(p)}" class="w-9 h-9 rounded-xl text-xs font-bold transition inline-flex items-center justify-center shrink-0 cursor-pointer ${isActive ? 'bg-[#16b3ac] text-white shadow-2xs font-black' : 'bg-white border border-slate-200 text-slate-600 hover:bg-slate-50'}">
        ${p}
      </button>
    `;
  }

  if (!compact && endP < totalPages) {
    if (endP < totalPages - 1) {
      btnsHtml += '<span class="px-0.5 sm:px-1 text-slate-400 font-bold self-center text-xs shrink-0">...</span>';
    }
    btnsHtml += `<button type="button" aria-label="Halaman ${totalPages}" onclick="${invokePage(totalPages)}" class="w-9 h-9 rounded-xl text-xs font-bold transition inline-flex items-center justify-center bg-white border border-slate-200 text-slate-600 hover:bg-slate-50 shrink-0 cursor-pointer">${totalPages}</button>`;
  }

  const isLast = currentPage >= totalPages;
  btnsHtml += `
    <button type="button" aria-label="Halaman berikutnya" onclick="${invokePage(currentPage + 1)}" ${isLast ? 'disabled class="w-9 h-9 sm:w-auto sm:min-h-[36px] sm:px-3 sm:py-1.5 rounded-xl bg-slate-100 border border-slate-200/70 text-slate-400 text-xs font-bold cursor-not-allowed inline-flex items-center justify-center gap-1 shrink-0"' : 'class="w-9 h-9 sm:w-auto sm:min-h-[36px] sm:px-3 sm:py-1.5 rounded-xl bg-white border border-slate-200 text-slate-700 hover:bg-slate-50 text-xs font-bold inline-flex items-center justify-center gap-1 transition shadow-2xs shrink-0 cursor-pointer"'}>
      <span class="hidden sm:inline">${compact ? 'Next' : 'Selanjutnya'}</span>
      <span class="material-symbols-outlined text-base sm:text-sm" aria-hidden="true">chevron_right</span>
    </button>
  `;

  let limitSelectorHtml = '';
  if (safeLimitFn && limits && limits.length > 0) {
    limitSelectorHtml = `
      <div class="flex items-center gap-1.5 shrink-0">
        ${compact ? '' : '<span class="hidden sm:inline text-slate-400 text-[11px]">Tampilkan:</span>'}
        <select aria-label="Jumlah data per halaman" onchange="${safeLimitFn}(this.value)" class="h-8 py-1 px-2 border border-slate-200 rounded-xl bg-white text-slate-700 text-xs font-bold focus:outline-none">
          ${limits.map(l => `<option value="${l}" ${l === currentLimit ? 'selected' : ''}>${compact || isMobile ? `${l} / hal` : l}</option>`).join('')}
        </select>
      </div>
    `;
  }

  if (compact) {
    el.innerHTML = `
      <div class="flex items-center justify-between gap-2 flex-wrap w-full">
        <div class="text-[11px] text-slate-500">
          <strong class="text-slate-900">${startIdx}–${endIdx}</strong> / <strong class="text-slate-900">${totalItems}</strong> ${window.pogiEscapeHtml(itemLabel)}
        </div>
        <div class="flex items-center justify-between sm:justify-end w-full sm:w-auto gap-1.5">
          ${limitSelectorHtml}
          <div class="flex items-center gap-1.5">
            ${btnsHtml}
          </div>
        </div>
      </div>
    `;
  } else {
    el.innerHTML = `
      <div class="flex flex-col sm:flex-row items-center justify-between gap-2.5 sm:gap-3 w-full">
        <div class="flex flex-row items-center justify-between sm:justify-start gap-2 w-full sm:w-auto text-slate-500 font-medium text-xs">
          <div class="text-[11px] sm:text-xs text-slate-600">
            <span class="hidden sm:inline">Menampilkan </span><strong class="text-slate-900">${startIdx}–${endIdx}</strong> dari <strong class="text-slate-900">${totalItems}</strong> <span class="hidden sm:inline">${window.pogiEscapeHtml(itemLabel)}</span><span class="sm:hidden">data</span>
          </div>
          ${limitSelectorHtml ? `<div class="shrink-0">${limitSelectorHtml}</div>` : ''}
        </div>
        <div class="flex items-center justify-center gap-1 sm:gap-1.5 flex-nowrap w-full sm:w-auto overflow-x-auto no-scrollbar py-0.5">
          ${btnsHtml}
        </div>
      </div>
    `;
  }

  if (typeof window.pogiInitAllSelect2 === 'function') {
    window.pogiInitAllSelect2(el);
  }
};

// Sanitasi Formula Injection untuk ekspor Excel/CSV (awalan =, +, -, @, tab, CR)
window.pogiSafeExcelCell = window.pogiSafeExcelCell || function (val) {
  if (val === null || val === undefined) return '';
  if (typeof val === 'number' || typeof val === 'boolean') return val;
  const s = String(val);
  return /^[=+\-@\t\r]/.test(s) ? "'" + s : s;
};
window.pogiSafeExcelRows = window.pogiSafeExcelRows || function (rows) {
  if (!Array.isArray(rows)) return [];
  return rows.map((row) => {
    if (!row || typeof row !== 'object') return row;
    const out = {};
    Object.keys(row).forEach((k) => {
      out[k] = window.pogiSafeExcelCell(row[k]);
    });
    return out;
  });
};

// Keyboard activation support for interactive elements using role="button" + tabindex="0"
if (typeof document !== 'undefined' && !window.__pogiRoleButtonBound) {
  window.__pogiRoleButtonBound = true;
  document.addEventListener('keydown', (e) => {
    if (e.key !== 'Enter' && e.key !== ' ') return;
    const target = e.target;
    if (!target || target.tagName === 'BUTTON' || target.tagName === 'A' || target.tagName === 'INPUT' || target.tagName === 'TEXTAREA' || target.tagName === 'SELECT') return;
    const interactive = target.closest ? target.closest('[role="button"][tabindex="0"]') : null;
    if (interactive && interactive === target) {
      e.preventDefault();
      interactive.click();
    }
  });
}

function syncModalBodyScrollLock() {
  const anyDialogOpen = Array.from(document.querySelectorAll('.pogi-modal-overlay, .pogi-drawer-sheet.pogi-drawer-active, [role="dialog"][aria-modal="true"], [role="alertdialog"][aria-modal="true"], [role="status"][aria-busy="true"]'))
    .some((el) => !el.classList.contains('hidden'));
  const sidebar = document.getElementById('appSidebar');
  const sidebarOpen = Boolean(sidebar && !sidebar.classList.contains('-translate-x-full') && typeof window !== 'undefined' && window.innerWidth < 1024);
  document.body.classList.toggle('overflow-hidden', anyDialogOpen || sidebarOpen);
}
window.pogiSyncBodyScrollLock = syncModalBodyScrollLock;

function hoistAllModalsToBody() {
  if (typeof document === 'undefined' || !document.body) return;

  const modals = document.querySelectorAll('div[id$="Modal"], div[id$="modal"], .fixed.inset-0:not(#sidebarOverlay)');
  modals.forEach(modal => {
    if (
      modal.id === 'sidebarOverlay' ||
      modal.id === 'doctorQuickActionModal' ||
      modal.id === 'topSearchResultsDropdown' ||
      modal.id === 'topNotifDropdown' ||
      modal.id === 'topUserDropdown' ||
      modal.getAttribute('role') === 'menu' ||
      modal.closest('header')
    ) return;

    // Pindahkan ke root body jika masih terperangkap di dalam container / main
    if (modal.parentElement !== document.body) {
      document.body.appendChild(modal);
    }

    // Pastikan z-index tertinggi untuk overlay layar penuh menembus sidebar (z-50) & header (z-30)
    modal.classList.remove('z-40', 'z-50', 'z-30', 'z-20', 'z-10');
    if (!modal.classList.contains('z-[9999]') && !modal.classList.contains('z-[10050]')) {
      modal.classList.add('z-[9999]');
    }

    // Pastikan atribut ARIA dialog selalu terpasang (kecuali loading status overlay)
    if (!modal.getAttribute('role')) modal.setAttribute('role', 'dialog');
    if (modal.getAttribute('role') === 'dialog' && !modal.getAttribute('aria-modal')) {
      modal.setAttribute('aria-modal', 'true');
    }

    // Observasi buka/tutup modal untuk focus management, body scroll lock & focus restoration (WCAG)
    if (!modal.dataset.a11yBound) {
      modal.dataset.a11yBound = '1';
      let lastTrigger = null;
      const obs = new MutationObserver(() => {
        const isOpen = !modal.classList.contains('hidden');
        syncModalBodyScrollLock();
        if (isOpen) {
          if (document.activeElement && !modal.contains(document.activeElement)) {
            lastTrigger = document.activeElement;
          }
          const focusable = modal.querySelector('button:not([disabled]), [href], input:not([disabled]):not([type="hidden"]), select:not([disabled]), textarea:not([disabled]), [tabindex]:not([tabindex="-1"])');
          if (focusable && typeof focusable.focus === 'function') {
            setTimeout(() => focusable.focus(), 30);
          }
        } else if (lastTrigger && typeof lastTrigger.focus === 'function') {
          lastTrigger.focus();
          lastTrigger = null;
        }
      });
      obs.observe(modal, { attributes: true, attributeFilter: ['class'] });

      modal.addEventListener('click', (e) => {
        if (e.target !== modal) return;
        const closeBtn = modal.querySelector('button[aria-label*="Tutup"], button[title*="Tutup"]');
        if (closeBtn && typeof closeBtn.click === 'function') {
          closeBtn.click();
        } else {
          modal.classList.add('hidden');
          syncModalBodyScrollLock();
        }
      });

      modal.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') {
          const closeBtn = modal.querySelector('button[aria-label*="Tutup"], button[title*="Tutup"]');
          if (closeBtn && typeof closeBtn.click === 'function') {
            closeBtn.click();
          } else {
            modal.classList.add('hidden');
          }
          return;
        }
        if (e.key === 'Tab') {
          const focusables = Array.from(modal.querySelectorAll('button:not([disabled]), [href], input:not([disabled]):not([type="hidden"]), select:not([disabled]), textarea:not([disabled]), [tabindex]:not([tabindex="-1"])'))
            .filter((el) => el.offsetParent !== null);
          if (!focusables.length) return;
          const first = focusables[0];
          const last = focusables[focusables.length - 1];
          if (e.shiftKey && document.activeElement === first) {
            e.preventDefault();
            last.focus();
          } else if (!e.shiftKey && document.activeElement === last) {
            e.preventDefault();
            first.focus();
          }
        }
      });
    }
  });
}

if (document.readyState === 'loading') {
  document.addEventListener('DOMContentLoaded', hoistAllModalsToBody);
} else {
  hoistAllModalsToBody();
}
window.addEventListener('load', hoistAllModalsToBody);

// =========================================================================
// GLOBAL AUTO-LOADING, PAGE LOADER & DISABLE SEMUA TOMBOL SAAT PROSES BERJALAN
// =========================================================================
(function initGlobalMutationButtonLoader() {
  if (typeof window === 'undefined' || typeof window.fetch !== 'function' || window.__pogiFetchWrapped) return;
  window.__pogiFetchWrapped = true;

  let lastActionBtn = null;
  let lastActionTs = 0;
  let activePageLocks = 0;
  let loaderDelayTimer = null;
  let safetyUnlockTimer = null;

  function ensureGlobalPageLoader() {
    let el = document.getElementById('pogiGlobalPageLoader');
    if (el) return el;
    el = document.createElement('div');
    el.id = 'pogiGlobalPageLoader';
    el.setAttribute('role', 'status');
    el.setAttribute('aria-live', 'polite');
    el.setAttribute('aria-busy', 'false');
    el.className = 'fixed inset-0 hidden items-center justify-center bg-slate-900/25 p-4 transition-opacity duration-150';
    el.style.zIndex = '10050';
    el.style.backdropFilter = 'blur(4px)';
    el.style.webkitBackdropFilter = 'blur(4px)';
    el.innerHTML = `
      <div class="px-5 py-4 rounded-2xl bg-white/90 backdrop-blur-xl border border-white shadow-xl flex items-center gap-3 max-w-xs w-auto">
        <span class="w-9 h-9 rounded-xl bg-[#16b3ac]/10 text-[#16b3ac] flex items-center justify-center shrink-0">
          <span class="material-symbols-outlined text-xl animate-spin" aria-hidden="true">progress_activity</span>
        </span>
        <div class="min-w-0">
          <div id="pogiGlobalPageLoaderText" class="text-xs font-extrabold text-slate-800 leading-snug">Memproses permintaan...</div>
          <div class="text-[11px] text-slate-500 leading-snug">Mohon tunggu sebentar</div>
        </div>
      </div>
    `;
    document.body.appendChild(el);
    return el;
  }

  function lockAllPageButtons(lock) {
    const controls = document.querySelectorAll('button, input[type="submit"], input[type="button"]');
    controls.forEach((ctrl) => {
      if (ctrl.closest('#pogiGlobalPageLoader')) return;
      if (lock) {
        if (ctrl.dataset.pogiPageLocked === '1') return;
        ctrl.dataset.pogiPageLocked = '1';
        ctrl.dataset.pogiPrevDisabled = ctrl.disabled ? '1' : '0';
        if (!ctrl.disabled) {
          ctrl.disabled = true;
        }
        ctrl.classList.add('pointer-events-none');
        if (ctrl.dataset.pogiLoading !== '1') {
          ctrl.classList.add('opacity-60');
        }
      } else {
        if (ctrl.dataset.pogiPageLocked !== '1') return;
        const wasDisabled = ctrl.dataset.pogiPrevDisabled === '1';
        delete ctrl.dataset.pogiPageLocked;
        delete ctrl.dataset.pogiPrevDisabled;
        if (ctrl.dataset.pogiLoading !== '1') {
          ctrl.disabled = wasDisabled;
        }
        ctrl.classList.remove('pointer-events-none', 'opacity-60');
      }
    });
  }

  window.pogiSetPageLoading = function(isLoading, message = 'Memproses permintaan...', immediate = true) {
    if (!document.body) return;
    if (isLoading) {
      activePageLocks += 1;
      lockAllPageButtons(true);

      const loader = ensureGlobalPageLoader();
      const textEl = document.getElementById('pogiGlobalPageLoaderText');
      if (textEl && message) textEl.textContent = message;

      clearTimeout(loaderDelayTimer);
      clearTimeout(safetyUnlockTimer);
      const showNow = () => {
        if (activePageLocks <= 0) return;
        loader.classList.remove('hidden');
        loader.classList.add('flex');
        loader.setAttribute('aria-busy', 'true');
      };

      if (immediate) {
        showNow();
      } else {
        loaderDelayTimer = setTimeout(showNow, 120);
      }

      // Safety auto-unlock after 20s so UI is never permanently locked
      safetyUnlockTimer = setTimeout(() => {
        activePageLocks = 0;
        clearTimeout(loaderDelayTimer);
        lockAllPageButtons(false);
        loader.classList.add('hidden');
        loader.classList.remove('flex');
        loader.setAttribute('aria-busy', 'false');
      }, 20000);
    } else {
      activePageLocks = Math.max(0, activePageLocks - 1);
      if (activePageLocks > 0) return;
      clearTimeout(loaderDelayTimer);
      clearTimeout(safetyUnlockTimer);
      lockAllPageButtons(false);
      const loader = document.getElementById('pogiGlobalPageLoader');
      if (loader) {
        loader.classList.add('hidden');
        loader.classList.remove('flex');
        loader.setAttribute('aria-busy', 'false');
      }
    }
  };

  window.addEventListener('pageshow', () => {
    activePageLocks = 0;
    clearTimeout(loaderDelayTimer);
    clearTimeout(safetyUnlockTimer);
    lockAllPageButtons(false);
    const loader = document.getElementById('pogiGlobalPageLoader');
    if (loader) {
      loader.classList.add('hidden');
      loader.classList.remove('flex');
      loader.setAttribute('aria-busy', 'false');
    }
  });

  document.addEventListener('click', (e) => {
    const btn = e.target && e.target.closest ? e.target.closest('button, [type="submit"]') : null;
    if (btn && !btn.disabled) {
      lastActionBtn = btn;
      lastActionTs = Date.now();
    }
  }, true);

  document.addEventListener('submit', (e) => {
    const form = e.target;
    if (!form || !form.querySelector) return;
    const submitBtn = e.submitter || form.querySelector('button[type="submit"], button:not([type])');
    if (submitBtn && !submitBtn.disabled) {
      lastActionBtn = submitBtn;
      lastActionTs = Date.now();
    }
  }, true);

  // Page-navigation loader when clicking internal navigation links
  document.addEventListener('click', (e) => {
    if (e.defaultPrevented || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;
    const link = e.target && e.target.closest ? e.target.closest('a[href]') : null;
    if (!link) return;
    if (link.hasAttribute('download') || (link.target && link.target !== '_self')) return;
    const href = link.getAttribute('href') || '';
    if (!href || href.startsWith('#') || href.startsWith('javascript:') || href.startsWith('mailto:') || href.startsWith('tel:')) return;
    try {
      const url = new URL(link.href, window.location.href);
      if (url.origin !== window.location.origin) return;
      if (url.pathname === window.location.pathname && url.search === window.location.search && url.hash) return;
    } catch (_) {
      return;
    }
    window.pogiSetPageLoading(true, 'Memuat halaman...', false);
  });

  window.pogiSetButtonLoading = function(btn, isLoading, loadingLabel = 'Memproses...') {
    if (!btn) return;
    if (isLoading) {
      if (btn.dataset.pogiLoading === '1') return;
      btn.dataset.pogiLoading = '1';
      btn.dataset.pogiOrigHtml = btn.innerHTML;
      btn.dataset.pogiWasDisabled = btn.dataset.pogiPrevDisabled !== undefined
        ? btn.dataset.pogiPrevDisabled
        : (btn.disabled ? '1' : '0');
      btn.disabled = true;
      btn.classList.add('opacity-75', 'cursor-wait');
      const hasText = (btn.textContent || '').trim().length > 0 && !btn.querySelector('.material-symbols-outlined:only-child');
      const spinner = '<span class="material-symbols-outlined text-sm animate-spin align-middle" aria-hidden="true">progress_activity</span>';
      const safeLabel = typeof window.pogiEscapeHtml === 'function' ? window.pogiEscapeHtml(loadingLabel) : String(loadingLabel ?? '').replace(/[<>&"']/g, '');
      btn.innerHTML = hasText
        ? `<span class="inline-flex items-center justify-center gap-1.5">${spinner}<span>${safeLabel}</span></span>`
        : spinner;
      window.pogiSetPageLoading(true, loadingLabel, false);
    } else {
      if (btn.dataset.pogiLoading !== '1') return;
      if (typeof btn.dataset.pogiOrigHtml === 'string') {
        btn.innerHTML = btn.dataset.pogiOrigHtml;
      }
      const origDisabled = btn.dataset.pogiWasDisabled === '1';
      delete btn.dataset.pogiLoading;
      delete btn.dataset.pogiOrigHtml;
      delete btn.dataset.pogiWasDisabled;
      btn.classList.remove('opacity-75', 'cursor-wait');
      window.pogiSetPageLoading(false);
      if (activePageLocks === 0) {
        btn.disabled = origDisabled;
      }
    }
  };

  const nativeFetch = window.fetch.bind(window);
  window.fetch = function(input, init) {
    const method = String((init && init.method) || (input && input.method) || 'GET').toUpperCase();
    const isMutation = method === 'POST' || method === 'PUT' || method === 'PATCH' || method === 'DELETE';
    const targetBtn = (isMutation && lastActionBtn && !lastActionBtn.disabled && lastActionBtn.dataset.pogiManualLoading !== '1' && (Date.now() - lastActionTs) < 1200 && document.body.contains(lastActionBtn))
      ? lastActionBtn
      : null;

    if (targetBtn) {
      window.pogiSetButtonLoading(targetBtn, true);
    } else if (isMutation) {
      window.pogiSetPageLoading(true, 'Memproses permintaan...', false);
    }

    return nativeFetch(input, init).finally(() => {
      if (targetBtn && document.body.contains(targetBtn)) {
        window.pogiSetButtonLoading(targetBtn, false);
      } else if (isMutation) {
        window.pogiSetPageLoading(false);
      }
    });
  };
})();

// Global Mobile Filter Drawer-Bottom Helper (Memakai Komponen Reusable public/js/drawer-bottom.js -> window.PogiDrawer)
(function () {
  let activeDrawerId = null;

  function ensureBackdrop() {
    let bd = document.getElementById('pogiMobileFilterBackdrop');
    if (!bd) {
      bd = document.createElement('div');
      bd.id = 'pogiMobileFilterBackdrop';
      bd.className = 'hidden pogi-drawer-backdrop';
      bd.addEventListener('click', window.closeMobileFilterDrawer);
      document.body.appendChild(bd);
    }
    return bd;
  }

  window.openMobileFilterDrawer = function (drawerId) {
    if (window.innerWidth >= 640) return;
    const el = document.getElementById(drawerId);
    if (!el) return;
    activeDrawerId = drawerId;
    const bd = ensureBackdrop();

    if (!el.querySelector('.pogi-filter-drawer-body')) {
      const bodyGrid = document.createElement('div');
      bodyGrid.className = 'pogi-filter-drawer-body flex flex-col gap-3.5 p-4 overflow-y-auto flex-1 min-h-0';
      while (el.firstChild) {
        const ch = el.firstChild;
        if (ch.nodeType === 1) {
          ch.style.width = '100%';
          ch.style.minWidth = '0';
          ch.style.maxWidth = '100%';
        }
        bodyGrid.appendChild(ch);
      }
      el.appendChild(bodyGrid);
    }

    if (!el.querySelector('.pogi-drawer-header')) {
      const title = el.getAttribute('data-mobile-filter-drawer') || 'Filter Data';
      const head = document.createElement('div');
      head.className = 'pogi-drawer-header px-4 pb-3 pt-1 flex items-center justify-between gap-2.5 shrink-0 sticky top-0 z-20';
      head.innerHTML = `
        <div class="flex items-center gap-2.5 min-w-0 flex-1">
          <div class="pogi-icon-plain w-8 h-8 text-[#16b3ac] flex items-center justify-center font-bold shrink-0">
            <span class="material-symbols-outlined text-lg" aria-hidden="true">tune</span>
          </div>
          <div class="min-w-0 flex-1">
            <div class="font-extrabold text-sm text-slate-900 leading-snug break-words"></div>
            <div class="text-[11px] text-slate-500 leading-snug break-words">Sesuaikan kriteria penyaringan data</div>
          </div>
        </div>
        <button type="button" onclick="closeMobileFilterDrawer()" aria-label="Tutup filter" class="w-9 h-9 rounded-xl text-slate-500 hover:text-slate-900 flex items-center justify-center cursor-pointer shrink-0 transition-colors">
          <span class="material-symbols-outlined text-lg" aria-hidden="true">close</span>
        </button>
      `;
      const titleEl = head.querySelector('.font-extrabold');
      if (titleEl) titleEl.textContent = title;
      el.prepend(head);
    }

    if (!el.querySelector('.pogi-filter-drawer-foot')) {
      const foot = document.createElement('div');
      foot.className = 'pogi-filter-drawer-foot pogi-drawer-action-bar shrink-0 sticky bottom-0 z-20';
      foot.innerHTML = `
        <button type="button" onclick="closeMobileFilterDrawer()" class="text-slate-700 font-bold text-xs cursor-pointer">Tutup</button>
        <button type="button" onclick="closeMobileFilterDrawer()" class="bg-[#16b3ac] hover:bg-[#129993] text-white font-extrabold text-xs cursor-pointer">Terapkan Filter</button>
      `;
      el.appendChild(foot);
    }

    el.classList.remove('sm:contents');
    if (window.PogiDrawer) {
      window.PogiDrawer.openResponsiveDrawer(el, bd, {
        breakpoint: 640,
        zIndexBackdrop: 9998,
        zIndexDrawer: 9999,
        bodySelector: '.pogi-filter-drawer-body',
        onClose: window.closeMobileFilterDrawer
      });
    }

    if (window.jQuery && $.fn.select2) {
      $(el).find('select.select2-hidden-accessible').each(function () {
        const $s = $(this);
        const $c = $s.next('.select2-container');
        if ($c.length) {
          $c.css({ width: '100%', maxWidth: '100%', minWidth: '0' });
        }
      });
    }
  };

  window.closeMobileFilterDrawer = function () {
    const bd = document.getElementById('pogiMobileFilterBackdrop');
    if (!activeDrawerId) {
      if (bd) bd.style.display = 'none';
      return;
    }
    const el = document.getElementById(activeDrawerId);
    if (el) {
      if (window.jQuery && $.fn.select2) {
        $(el).find('select.select2-hidden-accessible').each(function () {
          try { $(this).select2('close'); } catch (_) {}
        });
      }
      if (window.PogiDrawer) {
        window.PogiDrawer.closeResponsiveDrawer(el, bd);
      }
      el.querySelector('.pogi-drawer-handle-wrap')?.remove();
      el.querySelector('.pogi-drawer-header')?.remove();
      el.querySelector('.pogi-filter-drawer-foot')?.remove();
      const bodyGrid = el.querySelector('.pogi-filter-drawer-body');
      if (bodyGrid) {
        while (bodyGrid.firstChild) {
          const ch = bodyGrid.firstChild;
          if (ch.nodeType === 1) {
            ch.style.minWidth = '';
            ch.style.maxWidth = '';
          }
          el.appendChild(ch);
        }
        bodyGrid.remove();
      }
      el.classList.add('hidden', 'sm:contents');
    }
    activeDrawerId = null;
  };

  // Global Mobile Select2 Option Drawer-Bottom Picker (Memakai Komponen PogiDrawer Terpadu)
  function bindSelect2MobileDrawer() {
    if (!window.jQuery || !document) return;
    const $doc = window.jQuery(document);
    if ($doc.data('pogiSelect2DrawerBound')) return;
    $doc.data('pogiSelect2DrawerBound', true);

    function closeCustomSelectDrawer() {
      const bd = document.getElementById('pogiSelectOptionBackdrop');
      const dr = document.getElementById('pogiSelectOptionDrawer');
      if (window.PogiDrawer) {
        window.PogiDrawer.closeResponsiveDrawer(dr, bd);
      } else {
        if (bd) bd.style.display = 'none';
        if (dr) dr.style.display = 'none';
      }
    }

    function openCustomSelectDrawer(selectEl) {
      let bd = document.getElementById('pogiSelectOptionBackdrop');
      if (!bd) {
        bd = document.createElement('div');
        bd.id = 'pogiSelectOptionBackdrop';
        bd.className = 'hidden pogi-drawer-backdrop';
        bd.addEventListener('click', closeCustomSelectDrawer);
        document.body.appendChild(bd);
      }

      let dr = document.getElementById('pogiSelectOptionDrawer');
      if (!dr) {
        dr = document.createElement('div');
        dr.id = 'pogiSelectOptionDrawer';
        dr.className = 'hidden pogi-drawer-sheet';
        document.body.appendChild(dr);
      }

      let labelText = 'Pilih Opsi';
      if (selectEl) {
        const lbl = (selectEl.id ? document.querySelector(`label[for="${selectEl.id}"]`) : null)
          || selectEl.closest('div')?.querySelector('label');
        if (lbl && lbl.textContent.trim()) {
          labelText = lbl.textContent.replace(/\s*\*\s*$/, '').trim();
        } else if (selectEl.getAttribute('aria-label')) {
          labelText = selectEl.getAttribute('aria-label').trim();
        }
      }

      const options = Array.from(selectEl.options || []).map((o) => ({
        value: o.value,
        text: o.textContent.trim(),
        disabled: o.disabled,
      }));
      const currentVal = String(selectEl.value ?? '');
      const showSearch = options.length >= 6;

      dr.innerHTML = `
        <div class="pogi-drawer-header px-4 pb-3 pt-1 shrink-0 sticky top-0 z-20">
          <div class="flex items-center justify-between gap-2.5">
            <div class="flex items-center gap-2.5 min-w-0 flex-1">
              <div class="w-9 h-9 rounded-xl bg-emerald-100 text-[#16b3ac] flex items-center justify-center font-bold shrink-0">
                <span class="material-symbols-outlined text-lg" aria-hidden="true">list</span>
              </div>
              <div class="min-w-0 flex-1">
                <div id="pogiSelectOptionTitle" class="font-extrabold text-sm text-slate-900 leading-snug break-words"></div>
                <div class="text-[11px] text-slate-500 leading-snug break-words">Pilih salah satu opsi</div>
              </div>
            </div>
            <button type="button" id="pogiSelectOptionCloseBtn" aria-label="Tutup pilihan" class="w-9 h-9 rounded-xl text-slate-500 hover:text-slate-900 flex items-center justify-center border-none bg-transparent cursor-pointer shrink-0">
              <span class="material-symbols-outlined text-lg" aria-hidden="true">close</span>
            </button>
          </div>
          ${showSearch ? `<input type="text" id="pogiSelectOptionSearch" placeholder="Cari pilihan..." class="mt-2.5 w-full h-9 px-3 rounded-xl border border-slate-200 bg-white/90 text-xs font-semibold text-slate-800 outline-none focus:border-[#16b3ac]" />` : ''}
        </div>
        <div id="pogiSelectOptionList" class="flex-1 min-h-0 overflow-y-auto p-3 space-y-1"></div>
        <div class="pogi-drawer-action-bar shrink-0 sticky bottom-0 z-20">
          <button type="button" id="pogiSelectOptionFooterCloseBtn" class="text-slate-700 font-bold text-xs cursor-pointer">Tutup</button>
        </div>
      `;
      const titleSpan = dr.querySelector('#pogiSelectOptionTitle');
      if (titleSpan) titleSpan.textContent = labelText;

      const listEl = dr.querySelector('#pogiSelectOptionList');
      const renderList = (query = '') => {
        const q = query.trim().toLowerCase();
        const filtered = q ? options.filter((o) => o.text.toLowerCase().includes(q)) : options;
        if (!filtered.length) {
          listEl.innerHTML = '<div class="py-6 text-center text-xs text-slate-500">Tidak ada pilihan yang cocok.</div>';
          return;
        }
        listEl.innerHTML = '';
        filtered.forEach((opt) => {
          const isSel = String(opt.value) === currentVal;
          const btn = document.createElement('button');
          btn.type = 'button';
          btn.disabled = !!opt.disabled;
          btn.className = `w-full text-left px-3.5 py-3 rounded-xl border-none text-xs flex items-center justify-between gap-2 cursor-pointer transition ${isSel ? 'bg-emerald-50 text-[#0d9488] font-bold' : 'bg-white/60 hover:bg-white text-slate-700 font-medium'}`;
          const lblSpan = document.createElement('span');
          lblSpan.className = 'truncate';
          lblSpan.textContent = opt.text;
          btn.appendChild(lblSpan);
          if (isSel) {
            const chk = document.createElement('span');
            chk.className = 'material-symbols-outlined text-lg text-[#16b3ac] shrink-0';
            chk.textContent = 'check';
            btn.appendChild(chk);
          }
          btn.addEventListener('click', () => {
            selectEl.value = opt.value;
            window.jQuery(selectEl).trigger('change');
            closeCustomSelectDrawer();
          });
          listEl.appendChild(btn);
        });
      };

      renderList('');
      dr.querySelector('#pogiSelectOptionCloseBtn')?.addEventListener('click', closeCustomSelectDrawer);
      dr.querySelector('#pogiSelectOptionFooterCloseBtn')?.addEventListener('click', closeCustomSelectDrawer);
      const searchEl = dr.querySelector('#pogiSelectOptionSearch');
      if (searchEl) {
        searchEl.placeholder = `Cari ${labelText}...`;
        searchEl.addEventListener('input', (ev) => renderList(ev.target.value));
      }

      if (window.PogiDrawer) {
        window.PogiDrawer.openResponsiveDrawer(dr, bd, {
          breakpoint: 640,
          zIndexBackdrop: 10050,
          zIndexDrawer: 10051,
          bodySelector: '#pogiSelectOptionList',
          onClose: closeCustomSelectDrawer
        });
      }
    }

    $doc.on('select2:opening', function (e) {
      if (window.innerWidth >= 640) return;
      e.preventDefault();
      openCustomSelectDrawer(e.target);
    });
  }

  // Global Zero-Exception Select2 Upgrade Engine
  function patchSelectValueSetter() {
    if (typeof HTMLSelectElement === 'undefined') return;
    const desc = Object.getOwnPropertyDescriptor(HTMLSelectElement.prototype, 'value');
    if (!desc || !desc.set || HTMLSelectElement.prototype.__pogiSelect2ValPatched) return;

    Object.defineProperty(HTMLSelectElement.prototype, 'value', {
      configurable: true,
      enumerable: true,
      get: function () {
        return desc.get.call(this);
      },
      set: function (val) {
        desc.set.call(this, val);
        if (this.classList && this.classList.contains('select2-hidden-accessible') && !this.__pogiSyncingVal && window.jQuery && $.fn.select2) {
          this.__pogiSyncingVal = true;
          try {
            window.jQuery(this).trigger('change.select2');
          } finally {
            this.__pogiSyncingVal = false;
          }
        }
      },
    });
    HTMLSelectElement.prototype.__pogiSelect2ValPatched = true;
  }

  function initSelect2Element(sel) {
    if (!sel || sel.tagName !== 'SELECT' || !window.jQuery || !$.fn.select2) return;
    if (sel.classList.contains('no-select2') || sel.classList.contains('select2-hidden-accessible') || $(sel).data('select2')) return;

    const $sel = window.jQuery(sel);
    const modalEl = sel.closest('.pogi-modal-overlay, [role="dialog"], .fixed.inset-0');
    const cls = String(sel.className || '');
    const styleAttr = String(sel.getAttribute('style') || '');
    const onchangeAttr = String(sel.getAttribute('onchange') || '');

    const isPill = cls.includes('rounded-full') || styleAttr.includes('min-height: 0');
    const isCompact = isPill || (!cls.includes('w-full') && (
      cls.includes('rounded-lg')
      || Boolean(sel.closest('[id*="Pagination"], [class*="pagination"]'))
      || onchangeAttr.includes('Limit')
      || styleAttr.includes('width: auto')
    ));
    const isInlineAuto = !isCompact && !cls.includes('w-full');

    const opts = {
      width: isCompact ? 'style' : (isInlineAuto ? 'resolve' : '100%'),
      minimumResultsForSearch: (!isCompact && sel.options.length >= 6) ? 0 : Infinity,
    };

    if (modalEl) {
      opts.dropdownParent = window.jQuery(modalEl);
    }

    $sel.select2(opts);

    const $c = $sel.next('.select2-container');
    if (isCompact) {
      $c.addClass('select2-container--compact');
      if (isPill) {
        $c.addClass('select2-container--pill');
      }
    } else if (isInlineAuto) {
      $c.addClass('select2-container--inline-auto');
    }
  }

  let s2RafQueued = false;
  window.pogiInitAllSelect2 = function (root, opts = {}) {
    if (!window.jQuery || !$.fn.select2) return;
    patchSelectValueSetter();
    const reinit = Boolean(opts && opts.reinit);
    const scope = root && root.querySelectorAll ? root : document;
    scope.querySelectorAll('select').forEach((sel) => {
      if (sel.classList.contains('no-select2')) return;
      if (reinit && (sel.classList.contains('select2-hidden-accessible') || window.jQuery(sel).data('select2'))) {
        try { window.jQuery(sel).select2('destroy'); } catch (_) {}
      }
      initSelect2Element(sel);
    });
  };

  window.pogiSyncSelect2 = function (target) {
    if (!window.jQuery || !$.fn.select2 || !target) return;
    const $targets = typeof target === 'string' ? window.jQuery(target) : window.jQuery(target);
    $targets.each(function () {
      if (this.classList && this.classList.contains('select2-hidden-accessible')) {
        window.jQuery(this).trigger('change.select2');
      } else {
        initSelect2Element(this);
      }
    });
  };

  function observeDynamicSelects() {
    if (typeof MutationObserver === 'undefined' || !document.body || document.body.__pogiSelect2Observed) return;
    document.body.__pogiSelect2Observed = true;

    const pendingOptionSelects = new Set();
    const observer = new MutationObserver((mutations) => {
      let hasNewSelect = false;
      for (const m of mutations) {
        if (m.type === 'childList') {
          if (m.target && m.target.tagName === 'SELECT') {
            pendingOptionSelects.add(m.target);
          }
          m.addedNodes.forEach((node) => {
            if (node && node.nodeType === 1) {
              if (node.tagName === 'SELECT' || (node.querySelector && node.querySelector('select'))) {
                hasNewSelect = true;
              }
            }
          });
        } else if (m.type === 'attributes' && m.target && m.target.tagName === 'SELECT' && m.attributeName === 'disabled') {
          if (window.jQuery && m.target.classList.contains('select2-hidden-accessible')) {
            const stateStr = m.target.disabled ? '1' : '0';
            if (m.target.dataset.pogiS2Disabled !== stateStr) {
              m.target.dataset.pogiS2Disabled = stateStr;
              const s2Instance = window.jQuery(m.target).data('select2');
              if (s2Instance && s2Instance.$container) {
                s2Instance.$container.toggleClass('select2-container--disabled', Boolean(m.target.disabled));
              }
              window.jQuery(m.target).trigger('change.select2');
            }
          }
        }
      }

      if ((hasNewSelect || pendingOptionSelects.size > 0) && !s2RafQueued) {
        s2RafQueued = true;
        window.requestAnimationFrame(() => {
          s2RafQueued = false;
          if (hasNewSelect) {
            window.pogiInitAllSelect2(document);
          }
          if (pendingOptionSelects.size > 0 && window.jQuery && $.fn.select2) {
            pendingOptionSelects.forEach((sel) => {
              if (!sel.isConnected) return;
              if (sel.classList.contains('select2-hidden-accessible')) {
                window.jQuery(sel).trigger('change.select2');
              } else {
                initSelect2Element(sel);
              }
            });
            pendingOptionSelects.clear();
          }
        });
      }
    });

    observer.observe(document.body, {
      childList: true,
      subtree: true,
      attributes: true,
      attributeFilter: ['disabled'],
    });
  }

  function bootGlobalSelect2() {
    bindSelect2MobileDrawer();
    observeDynamicSelects();
    // Defer one tick so page-specific scripts with custom Select2 options run first
    setTimeout(() => window.pogiInitAllSelect2(document), 0);
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', bootGlobalSelect2);
  } else {
    bootGlobalSelect2();
  }
  window.addEventListener('load', () => {
    bindSelect2MobileDrawer();
    window.pogiInitAllSelect2(document);
  });
})();

/**
 * Shared Fullscreen Google Drive & Document Preview Helpers
 * Dipakai seragam oleh /doctors, /doctor-detail, dan /portal/documents.
 */
window.pogiBuildEmbeddableDrivePreview = function pogiBuildEmbeddableDrivePreview(rawUrl) {
  const urlStr = String(rawUrl || '').trim();
  if (!urlStr) return { mode: 'empty', embedUrl: '' };

  try {
    const u = new URL(urlStr);
    const host = u.hostname.toLowerCase();

    // Google Drive File (/file/d/{id}/view, /file/u/0/d/{id}/view, /open?id={id}, /uc?id={id})
    if (host === 'drive.google.com') {
      const fileMatch = u.pathname.match(/\/file\/(?:u\/\d+\/)?d\/([^/?#]+)/i);
      if (fileMatch && fileMatch[1]) {
        return { mode: 'iframe', isGoogleDrive: true, embedUrl: `https://drive.google.com/file/d/${encodeURIComponent(fileMatch[1])}/preview` };
      }
      const folderMatch = u.pathname.match(/\/(?:drive\/(?:u\/\d+\/)?)?folders\/([^/?#]+)/i);
      if (folderMatch && folderMatch[1]) {
        return { mode: 'iframe', isGoogleDrive: true, embedUrl: `https://drive.google.com/embeddedfolderview?id=${encodeURIComponent(folderMatch[1])}#list` };
      }
      const qId = u.searchParams.get('id');
      if (qId) {
        return { mode: 'iframe', isGoogleDrive: true, embedUrl: `https://drive.google.com/file/d/${encodeURIComponent(qId)}/preview` };
      }
    }

    // Google Docs / Sheets / Slides (/document|spreadsheets|presentation/d/{id}/...)
    if (host === 'docs.google.com') {
      const docMatch = u.pathname.match(/\/(document|spreadsheets|presentation)\/(?:u\/\d+\/)?d\/([^/?#]+)/i);
      if (docMatch && docMatch[1] && docMatch[2]) {
        return { mode: 'iframe', isGoogleDrive: true, embedUrl: `https://docs.google.com/${docMatch[1].toLowerCase()}/d/${encodeURIComponent(docMatch[2])}/preview` };
      }
    }

    if (/\.(png|jpe?g|webp|gif)(\?.*)?$/i.test(u.pathname)) {
      return { mode: 'image', isGoogleDrive: false, embedUrl: urlStr };
    }

    if (u.protocol === 'https:' || u.protocol === 'http:') {
      return { mode: 'iframe', isGoogleDrive: false, embedUrl: urlStr };
    }
  } catch (_) {}

  return { mode: 'empty', embedUrl: '' };
};

window.pogiOpenFullscreenDocPreview = function pogiOpenFullscreenDocPreview(opts) {
  const cfg = opts || {};
  const modal = document.getElementById(cfg.modalId);
  if (!modal) return;

  const esc = typeof window.pogiEscapeHtml === 'function'
    ? window.pogiEscapeHtml
    : (s) => String(s ?? '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;').replace(/'/g, '&#39;');

  const filename = String(cfg.filename || 'Dokumen SKP');
  const category = String(cfg.category || 'Pembelajaran');
  const driveUrl = String(cfg.driveUrl || '').trim();
  const skpNum = Number(cfg.skpValue || 0);
  const frameId = String(cfg.embedFrameId || 'pogiPreviewEmbedFrame');

  const titleEl = document.getElementById(cfg.titleId);
  const badgeEl = document.getElementById(cfg.badgeId);
  const driveBtn = document.getElementById(cfg.driveBtnId);
  const sheetEl = document.getElementById(cfg.sheetId);

  if (titleEl) titleEl.innerText = filename;
  if (badgeEl) {
    const formattedSkp = skpNum > 0
      ? ` • +${Number.isInteger(skpNum) ? skpNum : skpNum.toLocaleString('id-ID', { minimumFractionDigits: 1, maximumFractionDigits: 2 })} SKP`
      : '';
    badgeEl.innerText = `Ranah ${category}${formattedSkp}`;
  }
  if (driveBtn) {
    let safeDriveHref = '';
    if (driveUrl) {
      try {
        const parsedDriveUrl = new URL(driveUrl, window.location.origin);
        if (parsedDriveUrl.protocol === 'http:' || parsedDriveUrl.protocol === 'https:') {
          safeDriveHref = parsedDriveUrl.href;
        }
      } catch (e) {}
    }
    const hasDrive = Boolean(safeDriveHref);
    if (hasDrive) driveBtn.href = safeDriveHref;
    else driveBtn.removeAttribute('href');
    driveBtn.classList.toggle('hidden', !hasDrive);
    driveBtn.classList.toggle('inline-flex', hasDrive);
  }

  const preview = window.pogiBuildEmbeddableDrivePreview(driveUrl);
  if (sheetEl) {
    if (preview.mode === 'image' && preview.embedUrl) {
      sheetEl.innerHTML = `
        <div class="w-full h-full flex-1 min-h-0 bg-slate-950 p-2 flex items-center justify-center overflow-auto">
          <img src="${esc(preview.embedUrl)}" alt="${esc(filename)}" class="max-w-full max-h-full object-contain" />
        </div>
      `;
    } else if (preview.mode === 'iframe' && preview.embedUrl) {
      sheetEl.innerHTML = `
        <iframe id="${esc(frameId)}" src="${esc(preview.embedUrl)}" class="w-full h-full flex-1 min-h-0 border-0 bg-white" title="Pratinjau ${esc(filename)}" allow="autoplay" referrerpolicy="no-referrer-when-downgrade"></iframe>
      `;
    } else {
      sheetEl.innerHTML = `
        <div class="w-full h-full flex-1 min-h-0 bg-slate-950 p-8 flex flex-col items-center justify-center text-center space-y-3 text-slate-200">
          <span class="material-symbols-outlined text-4xl text-amber-400">link_off</span>
          <div class="text-sm font-bold text-white">Tautan Berkas Tidak Tersedia atau Tidak Valid</div>
          <p class="text-xs text-slate-400 max-w-md">Pastikan berkas memiliki URL Google Drive yang sah (edit pada Repositori Berkas Cloud untuk memperbarui tautan).</p>
        </div>
      `;
    }
  }
  modal.classList.remove('hidden');
};

// =========================================================
// GLOBAL SUBMIT & MUTATION LOADING OVERLAY (All Pages)
// =========================================================
(function initPogiGlobalLoadingOverlay() {
  if (window.__pogiGlobalLoadingInitialized) return;
  window.__pogiGlobalLoadingInitialized = true;

  let pendingFetchCount = 0;
  let pendingFormSubmit = false;

  function ensureGlobalLoadingOverlay() {
    let overlay = document.getElementById('pogiGlobalLoadingOverlay');
    if (overlay) return overlay;
    if (!document.body) return null;

    overlay = document.createElement('div');
    overlay.id = 'pogiGlobalLoadingOverlay';
    overlay.className = 'fixed inset-0 z-[10040] bg-slate-900/50 backdrop-blur-sm hidden flex items-center justify-center p-4';
    overlay.setAttribute('role', 'status');
    overlay.setAttribute('aria-live', 'polite');
    overlay.setAttribute('aria-busy', 'false');
    overlay.innerHTML = `
      <div class="bg-white/95 border border-slate-200/90 rounded-3xl max-w-sm w-full p-6 shadow-2xl flex flex-col items-center text-center gap-3.5">
        <div class="relative w-14 h-14 flex items-center justify-center">
          <div class="absolute inset-0 rounded-full border-4 border-teal-100"></div>
          <div class="w-14 h-14 rounded-full border-4 border-[#16b3ac] border-t-transparent motion-safe:animate-spin"></div>
          <span class="material-symbols-outlined text-[#0f8b85] text-xl absolute" aria-hidden="true">sync</span>
        </div>
        <div class="space-y-1">
          <h3 id="pogiGlobalLoadingTitle" class="font-black text-slate-900 text-sm">Memproses Permintaan...</h3>
          <p id="pogiGlobalLoadingSubtitle" class="text-[11px] text-slate-500 leading-relaxed">Menyimpan perubahan dan menyinkronkan data. Mohon tunggu sebentar...</p>
        </div>
        <div class="w-full h-1.5 bg-slate-100 rounded-full overflow-hidden">
          <div class="h-full w-2/3 bg-gradient-to-r from-[#16b3ac] to-emerald-400 rounded-full motion-safe:animate-pulse"></div>
        </div>
      </div>
    `;
    document.body.appendChild(overlay);
    return overlay;
  }

  function isRbacOverlayVisible() {
    const rbacOverlay = document.getElementById('rbacLoadingOverlay');
    return Boolean(rbacOverlay && !rbacOverlay.classList.contains('hidden'));
  }

  window.pogiGlobalLoading = function (
    active,
    title = 'Memproses Permintaan...',
    subtitle = 'Menyimpan perubahan dan menyinkronkan data. Mohon tunggu sebentar...'
  ) {
    const overlay = ensureGlobalLoadingOverlay();
    if (!overlay) return;

    const show = Boolean(active) && !isRbacOverlayVisible();
    const titleEl = document.getElementById('pogiGlobalLoadingTitle');
    const subEl = document.getElementById('pogiGlobalLoadingSubtitle');
    if (titleEl && title) titleEl.textContent = title;
    if (subEl && subtitle) subEl.textContent = subtitle;

    overlay.classList.toggle('hidden', !show);
    overlay.setAttribute('aria-busy', show ? 'true' : 'false');
  };

  function extractCleanLabel(el) {
    if (!el) return '';
    if (el.dataset && el.dataset.loadingText) {
      return String(el.dataset.loadingText).replace(/\s+/g, ' ').trim();
    }
    if (el.tagName === 'INPUT') {
      return String(el.value || '').replace(/\s+/g, ' ').trim();
    }
    const clone = el.cloneNode(true);
    if (clone.querySelectorAll) {
      clone.querySelectorAll('.material-symbols-outlined, .material-icons, svg, [aria-hidden="true"], .sr-only').forEach((n) => n.remove());
    }
    return String(clone.textContent || '').replace(/\s+/g, ' ').trim();
  }

  function formatLoadingTitle(rawLabel, defaultTitle) {
    const clean = String(rawLabel || '').replace(/\.{2,}$/, '').trim();
    if (!clean || clean.length > 48) return defaultTitle;
    if (/^(Memproses|Mengirim|Menyimpan|Memuat|Menghapus|Mengunduh)/i.test(clean)) {
      return `${clean}...`;
    }
    return `Memproses: ${clean}...`;
  }

  function resolveTriggerLabel(explicitEl) {
    const el = explicitEl || document.activeElement;
    if (!el || !el.tagName) return '';
    const btn = el.closest ? el.closest('button, [type="submit"], a[href]') : null;
    if (!btn) return '';
    const txt = extractCleanLabel(btn);
    if (!txt || txt.length > 48) return '';
    return txt;
  }

  function applyCardSkeletonState(active) {
    const cards = document.querySelectorAll('main .neu-surface, main .neu-card-interactive, main [data-pogi-card], main .rounded-2xl.bg-white');
    cards.forEach((card) => {
      if (active) {
        card.classList.add('pogi-card-loading');
      } else {
        card.classList.remove('pogi-card-loading');
      }
    });
  }

  window.pogiRenderSkeletonCards = function pogiRenderSkeletonCards(count = 3) {
    const total = Math.max(1, Math.min(12, Number(count) || 3));
    return Array.from({ length: total }).map(() => `
      <div class="rounded-2xl bg-white border border-slate-200/80 p-4 space-y-3 shadow-2xs" aria-hidden="true">
        <div class="flex items-center gap-3">
          <div class="pogi-skeleton w-10 h-10 rounded-xl shrink-0"></div>
          <div class="flex-1 space-y-2">
            <div class="pogi-skeleton h-3.5 w-3/5 rounded-md"></div>
            <div class="pogi-skeleton h-2.5 w-2/5 rounded-md"></div>
          </div>
        </div>
        <div class="pogi-skeleton h-2.5 w-full rounded-md"></div>
        <div class="pogi-skeleton h-2.5 w-4/5 rounded-md"></div>
      </div>
    `).join('');
  };

  if (typeof window.fetch === 'function' && !window.__pogiFetchLoadingWrapped) {
    const origFetch = window.fetch.bind(window);
    window.__pogiFetchLoadingWrapped = true;
    window.fetch = async function (input, init) {
      const method = String((init && init.method) || (input && typeof input === 'object' && input.method) || 'GET').toUpperCase();
      const skip = Boolean(init && init.skipGlobalLoading);
      const isMutation = !skip && (method === 'POST' || method === 'PUT' || method === 'PATCH' || method === 'DELETE');

      if (!isMutation) {
        return origFetch(input, init);
      }

      const label = resolveTriggerLabel();
      const title = formatLoadingTitle(label, 'Memproses Permintaan...');
      pendingFetchCount += 1;
      window.pogiGlobalLoading(true, title, 'Menyimpan perubahan dan menyinkronkan data. Mohon tunggu sebentar...');
      try {
        return await origFetch(input, init);
      } finally {
        pendingFetchCount = Math.max(0, pendingFetchCount - 1);
        if (pendingFetchCount === 0 && !pendingFormSubmit) {
          window.pogiGlobalLoading(false);
        }
      }
    };
  }

  document.addEventListener('submit', function (e) {
    const form = e.target;
    if (!form || form.tagName !== 'FORM') return;
    if (e.defaultPrevented || form.dataset?.skipGlobalLoading === '1') return;
    const method = String(form.getAttribute('method') || form.method || 'GET').toUpperCase();
    if (method === 'GET') return;

    pendingFormSubmit = true;
    const submitter = e.submitter || form.querySelector('button[type="submit"], input[type="submit"]');
    const label = resolveTriggerLabel(submitter);
    const title = formatLoadingTitle(label, 'Mengirim Data...');
    window.pogiGlobalLoading(true, title, 'Sedang memproses permintaan Anda. Mohon tunggu sebentar...');
    form.querySelectorAll('button[type="submit"], input[type="submit"]').forEach((btn) => {
      btn.disabled = true;
    });
  }, false);

  document.addEventListener('click', function (e) {
    if (e.defaultPrevented || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;
    const link = e.target && e.target.closest ? e.target.closest('aside a[href], nav a[href], #sidebar a[href]') : null;
    if (!link) return;
    if (link.target === '_blank' || link.hasAttribute('download') || link.dataset?.skipGlobalLoading === '1') return;

    const rawHref = (link.getAttribute('href') || '').trim();
    if (!rawHref || rawHref.startsWith('#')) return;

    try {
      const targetUrl = new URL(link.href, window.location.origin);
      if (!['http:', 'https:'].includes(targetUrl.protocol)) return;
      if (targetUrl.origin !== window.location.origin) return;
      if (targetUrl.pathname === window.location.pathname && targetUrl.search === window.location.search) return;
    } catch (_) {
      return;
    }

    const label = extractCleanLabel(link);
    const title = label ? `Memuat ${label}...` : 'Memuat Halaman...';
    applyCardSkeletonState(true);
    window.pogiGlobalLoading(true, title, 'Menyiapkan halaman dan data terbaru. Mohon tunggu sebentar...');
  }, false);

  window.addEventListener('pageshow', function () {
    pendingFetchCount = 0;
    pendingFormSubmit = false;
    applyCardSkeletonState(false);
    window.pogiGlobalLoading(false);
  });
})();

window.pogiCloseFullscreenDocPreview = function pogiCloseFullscreenDocPreview(modalId, embedFrameId) {
  const frame = embedFrameId ? document.getElementById(embedFrameId) : null;
  if (frame) frame.src = 'about:blank';
  const modal = modalId ? document.getElementById(modalId) : null;
  if (modal) modal.classList.add('hidden');
};

(function initPogiSeniorMode() {
  function syncBtn(enabled) {
    const btn = document.getElementById('pogiSeniorModeBtn');
    const lbl = document.getElementById('pogiSeniorModeLabel');
    if (btn) {
      btn.setAttribute('aria-pressed', enabled ? 'true' : 'false');
      btn.classList.toggle('bg-teal-50', enabled);
      btn.classList.toggle('border-[#16b3ac]', enabled);
      btn.classList.toggle('text-[#0f766e]', enabled);
    }
    if (lbl) {
      lbl.textContent = enabled ? 'Teks Besar: Aktif' : 'Teks Besar';
    }
  }

  function applySeniorMode(enabled) {
    document.documentElement.classList.toggle('pogi-senior-mode', Boolean(enabled));
    syncBtn(Boolean(enabled));
  }

  window.togglePogiSeniorMode = function () {
    const next = !document.documentElement.classList.contains('pogi-senior-mode');
    try {
      localStorage.setItem('pogi_senior_mode', next ? '1' : '0');
    } catch (_) {}
    applySeniorMode(next);
    if (typeof window.showToast === 'function') {
      window.showToast(
        next ? 'Mode Teks Besar (Ramah Mata 50+) diaktifkan.' : 'Ukuran teks kembali ke standar.',
        'info'
      );
    }
  };

  try {
    const saved = localStorage.getItem('pogi_senior_mode') === '1';
    if (saved) {
      document.documentElement.classList.add('pogi-senior-mode');
    }
    document.addEventListener('DOMContentLoaded', () => syncBtn(saved));
  } catch (_) {}
})();

/**
 * Global Zero-Exception Neumorphism Date Picker
 * Mengganti popup kalender native OS/browser dengan kalender Neumorphism POGI Teal.
 */
(function initGlobalNeumorphicDatePicker() {
  if (typeof window === 'undefined' || window.__pogiNeuDatePickerBound) return;
  window.__pogiNeuDatePickerBound = true;

  const MONTHS_SHORT = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
  const MONTHS_FULL = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
  const DAYS_SHORT = ['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab'];

  let activeInput = null;
  let viewYear = new Date().getFullYear();
  let viewMonth = new Date().getMonth();
  let pickerMode = 'day'; // 'day' | 'month' | 'year'

  function parseYmd(str) {
    const m = /^(\d{4})-(\d{2})-(\d{2})$/.exec(String(str || '').trim());
    if (!m) return null;
    const y = Number(m[1]);
    const mo = Number(m[2]) - 1;
    const d = Number(m[3]);
    const dt = new Date(y, mo, d);
    if (dt.getFullYear() !== y || dt.getMonth() !== mo || dt.getDate() !== d) return null;
    return { y, mo, d, dt };
  }

  function toYmd(y, mo, d) {
    return `${String(y).padStart(4, '0')}-${String(mo + 1).padStart(2, '0')}-${String(d).padStart(2, '0')}`;
  }

  function formatDisplay(ymd) {
    const p = parseYmd(ymd);
    if (!p) return '';
    return `${p.d} ${MONTHS_SHORT[p.mo]} ${p.y}`;
  }

  function syncTrigger(input) {
    if (!input || !input._pogiDateTrigger) return;
    const btn = input._pogiDateTrigger;
    const txt = btn.querySelector('.pogi-neu-date-text');
    const formatted = formatDisplay(input.value);
    if (txt) {
      txt.textContent = formatted || 'Pilih tanggal...';
      txt.classList.toggle('is-placeholder', !formatted);
    }
    btn.disabled = Boolean(input.disabled);
  }

  function patchInputValueSetter() {
    const desc = Object.getOwnPropertyDescriptor(HTMLInputElement.prototype, 'value');
    if (!desc || !desc.set || HTMLInputElement.prototype.__pogiDateValPatched) return;
    Object.defineProperty(HTMLInputElement.prototype, 'value', {
      configurable: true,
      enumerable: true,
      get() {
        return desc.get.call(this);
      },
      set(val) {
        desc.set.call(this, val);
        if (this.type === 'date' && this._pogiDateTrigger) {
          syncTrigger(this);
        } else if (this.type === 'time' && typeof window.__pogiSyncTimeTrigger === 'function' && this._pogiTimeTrigger) {
          window.__pogiSyncTimeTrigger(this);
        }
      },
    });
    HTMLInputElement.prototype.__pogiDateValPatched = true;
  }

  function ensureOverlay() {
    let overlay = document.getElementById('pogiDatePickerOverlay');
    if (overlay) return overlay;
    overlay = document.createElement('div');
    overlay.id = 'pogiDatePickerOverlay';
    overlay.setAttribute('role', 'dialog');
    overlay.setAttribute('aria-modal', 'true');
    overlay.setAttribute('aria-label', 'Pilih Tanggal');
    overlay.innerHTML = `
      <div class="pogi-dp-card" onclick="event.stopPropagation()">
        <div class="flex items-center justify-between gap-2 mb-3">
          <div>
            <div class="text-[10px] font-bold uppercase tracking-wider text-slate-500">Pilih Tanggal</div>
            <div id="pogiDpSelectedLabel" class="text-sm font-extrabold text-slate-900 mt-0.5">—</div>
          </div>
          <button type="button" id="pogiDpCloseBtn" class="pogi-dp-nav-btn" aria-label="Tutup kalender">
            <span class="material-symbols-outlined text-base" aria-hidden="true">close</span>
          </button>
        </div>
        <div class="flex items-center justify-between gap-2 mb-3">
          <button type="button" id="pogiDpPrevBtn" class="pogi-dp-nav-btn" aria-label="Sebelumnya">
            <span class="material-symbols-outlined text-base" aria-hidden="true">chevron_left</span>
          </button>
          <div class="flex items-center gap-1.5">
            <button type="button" id="pogiDpMonthBtn" class="pogi-dp-ym-btn"></button>
            <button type="button" id="pogiDpYearBtn" class="pogi-dp-ym-btn"></button>
          </div>
          <button type="button" id="pogiDpNextBtn" class="pogi-dp-nav-btn" aria-label="Berikutnya">
            <span class="material-symbols-outlined text-base" aria-hidden="true">chevron_right</span>
          </button>
        </div>
        <div id="pogiDpBody"></div>
        <div class="flex items-center justify-between gap-2 mt-3.5 pt-3 border-t border-slate-300/45">
          <button type="button" id="pogiDpClearBtn" class="pogi-dp-btn">Hapus</button>
          <div class="flex items-center gap-2 ml-auto">
            <button type="button" id="pogiDpTodayBtn" class="pogi-dp-btn">Hari Ini</button>
            <button type="button" id="pogiDpCancelBtn" class="pogi-dp-btn">Batal</button>
          </div>
        </div>
      </div>
    `;
    document.body.appendChild(overlay);
    overlay.addEventListener('click', closePicker);
    overlay.querySelector('#pogiDpCloseBtn').addEventListener('click', closePicker);
    overlay.querySelector('#pogiDpCancelBtn').addEventListener('click', closePicker);
    overlay.querySelector('#pogiDpClearBtn').addEventListener('click', () => {
      if (!activeInput) return;
      commitValue('');
      closePicker();
    });
    overlay.querySelector('#pogiDpTodayBtn').addEventListener('click', () => {
      const now = new Date();
      const ymd = toYmd(now.getFullYear(), now.getMonth(), now.getDate());
      if (isOutOfRange(ymd)) return;
      commitValue(ymd);
      closePicker();
    });
    overlay.querySelector('#pogiDpMonthBtn').addEventListener('click', () => {
      pickerMode = pickerMode === 'month' ? 'day' : 'month';
      renderPicker();
    });
    overlay.querySelector('#pogiDpYearBtn').addEventListener('click', () => {
      pickerMode = pickerMode === 'year' ? 'day' : 'year';
      renderPicker();
    });
    overlay.querySelector('#pogiDpPrevBtn').addEventListener('click', () => {
      if (pickerMode === 'day') {
        viewMonth -= 1;
        if (viewMonth < 0) { viewMonth = 11; viewYear -= 1; }
      } else if (pickerMode === 'month') {
        viewYear -= 1;
      } else {
        viewYear -= 12;
      }
      renderPicker();
    });
    overlay.querySelector('#pogiDpNextBtn').addEventListener('click', () => {
      if (pickerMode === 'day') {
        viewMonth += 1;
        if (viewMonth > 11) { viewMonth = 0; viewYear += 1; }
      } else if (pickerMode === 'month') {
        viewYear += 1;
      } else {
        viewYear += 12;
      }
      renderPicker();
    });
    document.addEventListener('keydown', (e) => {
      if (e.key === 'Escape' && overlay.classList.contains('is-open')) {
        closePicker();
      }
    });
    return overlay;
  }

  function isOutOfRange(ymd) {
    if (!activeInput) return false;
    const min = activeInput.min || '';
    const max = activeInput.max || '';
    if (min && ymd < min) return true;
    if (max && ymd > max) return true;
    return false;
  }

  function commitValue(ymd) {
    if (!activeInput) return;
    activeInput.value = ymd;
    syncTrigger(activeInput);
    activeInput.dispatchEvent(new Event('input', { bubbles: true }));
    activeInput.dispatchEvent(new Event('change', { bubbles: true }));
  }

  function closePicker() {
    const overlay = document.getElementById('pogiDatePickerOverlay');
    if (overlay) overlay.classList.remove('is-open');
    if (activeInput && activeInput._pogiDateTrigger) {
      activeInput._pogiDateTrigger.classList.remove('is-open');
    }
    activeInput = null;
  }

  function renderPicker() {
    const overlay = ensureOverlay();
    const body = overlay.querySelector('#pogiDpBody');
    const lbl = overlay.querySelector('#pogiDpSelectedLabel');
    const mBtn = overlay.querySelector('#pogiDpMonthBtn');
    const yBtn = overlay.querySelector('#pogiDpYearBtn');
    const clearBtn = overlay.querySelector('#pogiDpClearBtn');
    const todayBtn = overlay.querySelector('#pogiDpTodayBtn');

    const sel = activeInput ? parseYmd(activeInput.value) : null;
    if (lbl) {
      lbl.textContent = sel ? `${DAYS_SHORT[sel.dt.getDay()]}, ${sel.d} ${MONTHS_SHORT[sel.mo]} ${sel.y}` : 'Belum dipilih';
    }
    if (mBtn) mBtn.textContent = MONTHS_FULL[viewMonth];
    if (yBtn) yBtn.textContent = String(viewYear);
    if (clearBtn && activeInput) {
      clearBtn.style.display = activeInput.required ? 'none' : '';
    }
    if (todayBtn) {
      const n = new Date();
      const tYmd = toYmd(n.getFullYear(), n.getMonth(), n.getDate());
      todayBtn.disabled = isOutOfRange(tYmd);
      todayBtn.style.opacity = todayBtn.disabled ? '0.45' : '';
    }

    if (pickerMode === 'month') {
      body.innerHTML = `<div class="pogi-dp-ym-grid">${MONTHS_FULL.map((name, idx) =>
        `<button type="button" class="pogi-dp-ym-cell ${idx === viewMonth ? 'is-selected' : ''}" data-dp-month="${idx}">${name}</button>`
      ).join('')}</div>`;
      body.querySelectorAll('[data-dp-month]').forEach((el) => {
        el.addEventListener('click', () => {
          viewMonth = Number(el.getAttribute('data-dp-month'));
          pickerMode = 'day';
          renderPicker();
        });
      });
      return;
    }

    if (pickerMode === 'year') {
      const startYear = viewYear - 5;
      const years = [];
      for (let y = startYear; y < startYear + 12; y += 1) years.push(y);
      body.innerHTML = `<div class="pogi-dp-ym-grid">${years.map((y) =>
        `<button type="button" class="pogi-dp-ym-cell ${y === viewYear ? 'is-selected' : ''}" data-dp-year="${y}">${y}</button>`
      ).join('')}</div>`;
      body.querySelectorAll('[data-dp-year]').forEach((el) => {
        el.addEventListener('click', () => {
          viewYear = Number(el.getAttribute('data-dp-year'));
          pickerMode = 'day';
          renderPicker();
        });
      });
      return;
    }

    const firstDay = new Date(viewYear, viewMonth, 1).getDay();
    const daysInMonth = new Date(viewYear, viewMonth + 1, 0).getDate();
    const daysInPrev = new Date(viewYear, viewMonth, 0).getDate();
    const now = new Date();
    const todayYmd = toYmd(now.getFullYear(), now.getMonth(), now.getDate());
    const selYmd = sel ? toYmd(sel.y, sel.mo, sel.d) : '';

    let html = '<div class="pogi-dp-grid">';
    DAYS_SHORT.forEach((d) => { html += `<div class="pogi-dp-weekday">${d}</div>`; });

    for (let i = firstDay - 1; i >= 0; i -= 1) {
      const d = daysInPrev - i;
      html += `<span class="pogi-dp-day is-outside">${d}</span>`;
    }
    for (let d = 1; d <= daysInMonth; d += 1) {
      const ymd = toYmd(viewYear, viewMonth, d);
      const disabled = isOutOfRange(ymd);
      const cls = [
        'pogi-dp-day',
        ymd === todayYmd ? 'is-today' : '',
        ymd === selYmd ? 'is-selected' : '',
        disabled ? 'is-disabled' : '',
      ].filter(Boolean).join(' ');
      html += `<button type="button" class="${cls}" data-dp-ymd="${ymd}" ${disabled ? 'disabled' : ''}>${d}</button>`;
    }
    const totalCells = firstDay + daysInMonth;
    const trailing = (7 - (totalCells % 7)) % 7;
    for (let d = 1; d <= trailing; d += 1) {
      html += `<span class="pogi-dp-day is-outside">${d}</span>`;
    }
    html += '</div>';
    body.innerHTML = html;

    body.querySelectorAll('[data-dp-ymd]').forEach((el) => {
      el.addEventListener('click', () => {
        const ymd = el.getAttribute('data-dp-ymd');
        if (!ymd || isOutOfRange(ymd)) return;
        commitValue(ymd);
        closePicker();
      });
    });
  }

  function openPicker(input) {
    activeInput = input;
    const parsed = parseYmd(input.value) || parseYmd(input.min) || null;
    const ref = parsed ? parsed.dt : new Date();
    viewYear = ref.getFullYear();
    viewMonth = ref.getMonth();
    pickerMode = 'day';
    if (input._pogiDateTrigger) input._pogiDateTrigger.classList.add('is-open');
    const overlay = ensureOverlay();
    renderPicker();
    overlay.classList.add('is-open');
  }

  function upgradeDateInput(input) {
    if (!input || input.tagName !== 'INPUT' || input.type !== 'date') return;
    if (input.classList.contains('no-neu-date') || input.dataset.pogiDateUpgraded === '1') {
      syncTrigger(input);
      return;
    }
    input.dataset.pogiDateUpgraded = '1';
    input.classList.add('pogi-native-date-hidden');

    const trigger = document.createElement('button');
    trigger.type = 'button';
    trigger.className = 'pogi-neu-date-trigger';
    trigger.setAttribute('aria-haspopup', 'dialog');
    trigger.innerHTML = '<span class="pogi-neu-date-text"></span><span class="material-symbols-outlined pogi-neu-date-icon" aria-hidden="true">calendar_today</span>';
    input.insertAdjacentElement('afterend', trigger);
    input._pogiDateTrigger = trigger;
    syncTrigger(input);

    trigger.addEventListener('click', () => {
      if (input.disabled) return;
      openPicker(input);
    });
    input.addEventListener('change', () => syncTrigger(input));
    input.addEventListener('input', () => syncTrigger(input));
  }

  window.pogiInitAllDatePickers = function (root) {
    const scope = root && root.querySelectorAll ? root : document;
    scope.querySelectorAll('input[type="date"]').forEach(upgradeDateInput);
  };

  function boot() {
    patchInputValueSetter();
    window.pogiInitAllDatePickers(document);
    document.addEventListener('reset', (e) => {
      setTimeout(() => window.pogiInitAllDatePickers(e.target), 0);
    });
    if (typeof MutationObserver !== 'undefined' && document.body) {
      let raf = false;
      const obs = new MutationObserver((mutations) => {
        for (const m of mutations) {
          if (m.type === 'attributes' && m.target && m.target.type === 'date') {
            syncTrigger(m.target);
          }
          if (m.addedNodes && m.addedNodes.length) {
            if (!raf) {
              raf = true;
              window.requestAnimationFrame(() => {
                raf = false;
                window.pogiInitAllDatePickers(document);
              });
            }
          }
        }
      });
      obs.observe(document.body, { childList: true, subtree: true, attributes: true, attributeFilter: ['disabled'] });
    }
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', boot);
  } else {
    boot();
  }
})();

/**
 * Global Zero-Exception Neumorphism Time Picker
 * Mengganti popup jam native OS/browser dengan pemilih Jam & Menit Neumorphism POGI Teal.
 */
(function initGlobalNeumorphicTimePicker() {
  if (typeof window === 'undefined' || window.__pogiNeuTimePickerBound) return;
  window.__pogiNeuTimePickerBound = true;

  let activeInput = null;
  let selHour = 8;
  let selMin = 0;

  function parseHm(str) {
    const m = /^(\d{1,2}):(\d{2})/.exec(String(str || '').trim());
    if (!m) return null;
    const h = Math.min(23, Math.max(0, Number(m[1])));
    const mi = Math.min(59, Math.max(0, Number(m[2])));
    return { h, mi };
  }

  function toHm(h, mi) {
    return `${String(h).padStart(2, '0')}:${String(mi).padStart(2, '0')}`;
  }

  function syncTimeTrigger(input) {
    if (!input || !input._pogiTimeTrigger) return;
    const btn = input._pogiTimeTrigger;
    const txt = btn.querySelector('.pogi-neu-date-text');
    const parsed = parseHm(input.value);
    if (txt) {
      txt.textContent = parsed ? toHm(parsed.h, parsed.mi) : 'Pilih jam...';
      txt.classList.toggle('is-placeholder', !parsed);
    }
    btn.disabled = Boolean(input.disabled);
  }
  window.__pogiSyncTimeTrigger = syncTimeTrigger;

  function closePicker() {
    const overlay = document.getElementById('pogiTimePickerOverlay');
    if (overlay) overlay.classList.remove('is-open');
    if (activeInput && activeInput._pogiTimeTrigger) {
      activeInput._pogiTimeTrigger.classList.remove('is-open');
    }
    activeInput = null;
  }

  function commitValue(hm) {
    if (!activeInput) return;
    activeInput.value = hm;
    syncTimeTrigger(activeInput);
    activeInput.dispatchEvent(new Event('input', { bubbles: true }));
    activeInput.dispatchEvent(new Event('change', { bubbles: true }));
  }

  function ensureOverlay() {
    let overlay = document.getElementById('pogiTimePickerOverlay');
    if (overlay) return overlay;
    overlay = document.createElement('div');
    overlay.id = 'pogiTimePickerOverlay';
    overlay.setAttribute('role', 'dialog');
    overlay.setAttribute('aria-modal', 'true');
    overlay.setAttribute('aria-label', 'Pilih Jam');
    overlay.innerHTML = `
      <div class="pogi-dp-card" onclick="event.stopPropagation()">
        <div class="flex items-center justify-between gap-2 mb-3">
          <div>
            <div class="text-[10px] font-bold uppercase tracking-wider text-slate-500">Pilih Jam</div>
            <div id="pogiTpDisplay" class="pogi-tp-display mt-1">08 : 00</div>
          </div>
          <button type="button" id="pogiTpCloseBtn" class="pogi-dp-nav-btn" aria-label="Tutup pemilih jam">
            <span class="material-symbols-outlined text-base" aria-hidden="true">close</span>
          </button>
        </div>
        <div id="pogiTpBody"></div>
        <div class="flex items-center justify-between gap-2 mt-3.5 pt-3 border-t border-slate-300/45">
          <button type="button" id="pogiTpClearBtn" class="pogi-dp-btn">Hapus</button>
          <div class="flex items-center gap-2 ml-auto">
            <button type="button" id="pogiTpNowBtn" class="pogi-dp-btn">Sekarang</button>
            <button type="button" id="pogiTpCancelBtn" class="pogi-dp-btn">Batal</button>
            <button type="button" id="pogiTpConfirmBtn" class="pogi-dp-btn is-primary">Pilih</button>
          </div>
        </div>
      </div>
    `;
    document.body.appendChild(overlay);
    overlay.addEventListener('click', closePicker);
    overlay.querySelector('#pogiTpCloseBtn').addEventListener('click', closePicker);
    overlay.querySelector('#pogiTpCancelBtn').addEventListener('click', closePicker);
    overlay.querySelector('#pogiTpClearBtn').addEventListener('click', () => {
      if (!activeInput) return;
      commitValue('');
      closePicker();
    });
    overlay.querySelector('#pogiTpNowBtn').addEventListener('click', () => {
      const n = new Date();
      selHour = n.getHours();
      selMin = n.getMinutes();
      commitValue(toHm(selHour, selMin));
      closePicker();
    });
    overlay.querySelector('#pogiTpConfirmBtn').addEventListener('click', () => {
      commitValue(toHm(selHour, selMin));
      closePicker();
    });
    document.addEventListener('keydown', (e) => {
      if (e.key === 'Escape' && overlay.classList.contains('is-open')) {
        closePicker();
      }
    });
    return overlay;
  }

  function renderPicker() {
    const overlay = ensureOverlay();
    const disp = overlay.querySelector('#pogiTpDisplay');
    const body = overlay.querySelector('#pogiTpBody');
    const clearBtn = overlay.querySelector('#pogiTpClearBtn');

    if (disp) disp.textContent = `${String(selHour).padStart(2, '0')} : ${String(selMin).padStart(2, '0')}`;
    if (clearBtn && activeInput) {
      clearBtn.style.display = activeInput.required ? 'none' : '';
    }

    const hours = Array.from({ length: 24 }, (_, i) => i);
    const mins = [0, 5, 10, 15, 20, 25, 30, 35, 40, 45, 50, 55];

    body.innerHTML = `
      <div class="pogi-tp-cols">
        <div>
          <div class="pogi-tp-col-title">Jam</div>
          <div class="pogi-tp-hour-grid">
            ${hours.map((h) => `<button type="button" class="pogi-tp-cell ${h === selHour ? 'is-selected' : ''}" data-tp-hour="${h}">${String(h).padStart(2, '0')}</button>`).join('')}
          </div>
        </div>
        <div>
          <div class="pogi-tp-col-title">Menit</div>
          <div class="pogi-tp-min-grid">
            ${mins.map((mi) => `<button type="button" class="pogi-tp-cell ${mi === selMin ? 'is-selected' : ''}" data-tp-min="${mi}">${String(mi).padStart(2, '0')}</button>`).join('')}
          </div>
          <div class="flex items-center justify-center gap-2 mt-2">
            <button type="button" id="pogiTpMinMinus" class="pogi-dp-nav-btn" aria-label="Kurangi 1 menit">-1</button>
            <button type="button" id="pogiTpMinPlus" class="pogi-dp-nav-btn" aria-label="Tambah 1 menit">+1</button>
          </div>
        </div>
      </div>
    `;

    body.querySelectorAll('[data-tp-hour]').forEach((el) => {
      el.addEventListener('click', () => {
        selHour = Number(el.getAttribute('data-tp-hour'));
        renderPicker();
      });
    });
    body.querySelectorAll('[data-tp-min]').forEach((el) => {
      el.addEventListener('click', () => {
        selMin = Number(el.getAttribute('data-tp-min'));
        renderPicker();
      });
    });
    body.querySelector('#pogiTpMinMinus')?.addEventListener('click', () => {
      selMin = (selMin + 59) % 60;
      renderPicker();
    });
    body.querySelector('#pogiTpMinPlus')?.addEventListener('click', () => {
      selMin = (selMin + 1) % 60;
      renderPicker();
    });
  }

  function openPicker(input) {
    activeInput = input;
    const parsed = parseHm(input.value);
    selHour = parsed ? parsed.h : 8;
    selMin = parsed ? parsed.mi : 0;
    if (input._pogiTimeTrigger) input._pogiTimeTrigger.classList.add('is-open');
    const overlay = ensureOverlay();
    renderPicker();
    overlay.classList.add('is-open');
  }

  function upgradeTimeInput(input) {
    if (!input || input.tagName !== 'INPUT' || input.type !== 'time') return;
    if (input.classList.contains('no-neu-time') || input.dataset.pogiTimeUpgraded === '1') {
      syncTimeTrigger(input);
      return;
    }
    input.dataset.pogiTimeUpgraded = '1';
    input.classList.add('pogi-native-date-hidden');

    const trigger = document.createElement('button');
    trigger.type = 'button';
    trigger.className = 'pogi-neu-date-trigger';
    trigger.setAttribute('aria-haspopup', 'dialog');
    trigger.innerHTML = '<span class="pogi-neu-date-text"></span><span class="material-symbols-outlined pogi-neu-date-icon" aria-hidden="true">schedule</span>';
    input.insertAdjacentElement('afterend', trigger);
    input._pogiTimeTrigger = trigger;
    syncTimeTrigger(input);

    trigger.addEventListener('click', () => {
      if (input.disabled) return;
      openPicker(input);
    });
    input.addEventListener('change', () => syncTimeTrigger(input));
    input.addEventListener('input', () => syncTimeTrigger(input));
  }

  window.pogiInitAllTimePickers = function (root) {
    const scope = root && root.querySelectorAll ? root : document;
    scope.querySelectorAll('input[type="time"]').forEach(upgradeTimeInput);
  };

  function boot() {
    window.pogiInitAllTimePickers(document);
    document.addEventListener('reset', (e) => {
      setTimeout(() => window.pogiInitAllTimePickers(e.target), 0);
    });
    if (typeof MutationObserver !== 'undefined' && document.body) {
      let raf = false;
      const obs = new MutationObserver((mutations) => {
        for (const m of mutations) {
          if (m.type === 'attributes' && m.target && m.target.type === 'time') {
            syncTimeTrigger(m.target);
          }
          if (m.addedNodes && m.addedNodes.length) {
            if (!raf) {
              raf = true;
              window.requestAnimationFrame(() => {
                raf = false;
                window.pogiInitAllTimePickers(document);
              });
            }
          }
        }
      });
      obs.observe(document.body, { childList: true, subtree: true, attributes: true, attributeFilter: ['disabled'] });
    }
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', boot);
  } else {
    boot();
  }
})();


