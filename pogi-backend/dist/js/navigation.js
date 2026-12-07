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
    document.body.classList.add('overflow-hidden');
  } else {
    sidebar.classList.add('-translate-x-full');
    overlay.classList.add('hidden', 'pointer-events-none');
    overlay.classList.remove('opacity-100');
    document.body.classList.remove('overflow-hidden');
  }
}

// Notification Dropdown Toggle
function toggleTopNotifDropdown() {
  const dd = document.getElementById('topNotifDropdown');
  if (dd) {
    dd.classList.toggle('hidden');
    // Close user dropdown if open
    const userDd = document.getElementById('topUserDropdown');
    if (userDd) userDd.classList.add('hidden');
  }
}

function markAllNotificationsAsRead() {
  const badgeDot = document.getElementById('notifBadgeDot');
  const unreadBadge = document.getElementById('notifUnreadBadge');
  if (badgeDot) badgeDot.classList.add('hidden');
  if (unreadBadge) {
    unreadBadge.innerText = '0 Baru';
    unreadBadge.className = 'px-2 py-0.5 rounded-full bg-slate-100 text-slate-500 text-[10px] font-bold';
  }
  showToast('Semua notifikasi telah ditandai sebagai dibaca', 'info');
}

// User Profile Dropdown Toggle
function toggleTopUserDropdown() {
  const dd = document.getElementById('topUserDropdown');
  if (dd) {
    applyRbacEnforcement();
    dd.classList.toggle('hidden');
    // Close notif dropdown if open
    const notifDd = document.getElementById('topNotifDropdown');
    if (notifDd) notifDd.classList.add('hidden');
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
        <div class="text-[10px] text-slate-400">Coba cari dengan nama dokter, RS/faskes, cabang POGI, provinsi, NPA, STR, atau SIP</div>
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
      const instUrl = inst.url || ('/doctors?institution=' + encodeURIComponent(inst.name || ''));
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
      const branchUrl = b.url || ('/doctors?search=' + encodeURIComponent(b.branchName || ''));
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
      <div class="divide-y divide-slate-100 max-h-[300px] overflow-y-auto">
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
        <div onclick="selectGlobalSearchResult('${safeId}')" class="p-3 hover:bg-slate-50 transition cursor-pointer flex items-center gap-3">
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

function handleGlobalTopSearch(query) {
  const dropdown = document.getElementById('topSearchResultsDropdown');
  const clearBtn = document.getElementById('clearTopSearchBtn');
  if (!dropdown) return;

  const rawQuery = (query || '').trim();
  const q = rawQuery.toLowerCase();
  if (clearBtn) {
    if (q.length > 0) clearBtn.classList.remove('hidden');
    else clearBtn.classList.add('hidden');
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

  if (q.length < 2) {
    dropdown.innerHTML = '';
    dropdown.classList.add('hidden');
    return;
  }

  dropdown.innerHTML = `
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
        dropdown,
        rawQuery,
        Array.isArray(data.doctors) ? data.doctors : [],
        Array.isArray(data.branches) ? data.branches : [],
        data.scope || '',
        Array.isArray(data.institutions) ? data.institutions : []
      );
    } catch (err) {
      if (err && err.name === 'AbortError') return;
      const fallback = getLocalGlobalSearchFallback(q);
      renderGlobalSearchDropdown(dropdown, rawQuery, fallback.doctors, fallback.branches, '', fallback.institutions || []);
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

function clearGlobalTopSearch() {
  const input = document.getElementById('topGlobalSearchInput');
  const dropdown = document.getElementById('topSearchResultsDropdown');
  const clearBtn = document.getElementById('clearTopSearchBtn');
  if (input) input.value = '';
  if (dropdown) {
    dropdown.innerHTML = '';
    dropdown.classList.add('hidden');
  }
  if (clearBtn) clearBtn.classList.add('hidden');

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

  toast.setAttribute('role', isAlert ? 'alert' : 'status');
  toast.setAttribute('aria-live', isAlert ? 'assertive' : 'polite');
  toast.className = `pointer-events-auto flex items-center gap-3 px-4 py-3 rounded-2xl shadow-xl ${bg} text-xs font-semibold transition-[opacity,transform] duration-300 transform translate-y-4 opacity-0`;
  toast.innerHTML = `
    <span class="material-symbols-outlined text-base shrink-0" aria-hidden="true">${icon}</span>
    <span class="flex-1">${message}</span>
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
    overlay.className = 'pogi-modal-overlay fixed inset-0 z-[10000] bg-slate-900/45 backdrop-blur-md flex items-center justify-center p-4';
    const btnCls = opts.danger
      ? 'bg-rose-600 hover:bg-rose-700 text-white'
      : 'bg-[#16b3ac] hover:bg-[#129993] text-white';

    overlay.innerHTML = `
      <div class="bg-[#ebf1f6]/95 backdrop-blur-xl rounded-3xl max-w-md w-full border border-white/90 shadow-2xl overflow-hidden animate-scale-in">
        <div class="p-5 bg-white/75 border-b border-white/80 flex items-start gap-3">
          <div class="w-10 h-10 rounded-2xl ${opts.danger ? 'bg-rose-100 text-rose-600' : 'bg-teal-100 text-[#16b3ac]'} flex items-center justify-center shrink-0">
            <span class="material-symbols-outlined text-xl" aria-hidden="true">${opts.danger ? 'warning' : 'help'}</span>
          </div>
          <div class="min-w-0">
            <h3 id="pogiConfirmTitle" class="font-extrabold text-slate-900 text-sm">${opts.title}</h3>
            <p class="text-xs text-slate-600 mt-1 leading-relaxed">${opts.message}</p>
          </div>
        </div>
        <div class="p-4 bg-white/65 flex items-center justify-end gap-2">
          <button type="button" data-pogi-cancel class="px-4 py-2 rounded-xl bg-white hover:bg-slate-100 text-slate-700 border border-slate-200 text-xs font-bold cursor-pointer transition-colors">${opts.cancelText}</button>
          <button type="button" data-pogi-ok class="px-4 py-2 rounded-xl ${btnCls} text-xs font-extrabold shadow-sm cursor-pointer transition-colors">${opts.confirmText}</button>
        </div>
      </div>
    `;

    function cleanup(result) {
      document.removeEventListener('keydown', onKey);
      overlay.remove();
      if (prevFocus && typeof prevFocus.focus === 'function') prevFocus.focus();
      resolve(result);
    }
    function onKey(e) {
      if (e.key === 'Escape') cleanup(false);
    }
    overlay.addEventListener('click', (e) => { if (e.target === overlay) cleanup(false); });
    overlay.querySelector('[data-pogi-cancel]')?.addEventListener('click', () => cleanup(false));
    overlay.querySelector('[data-pogi-ok]')?.addEventListener('click', () => cleanup(true));
    document.addEventListener('keydown', onKey);
    document.body.appendChild(overlay);
    overlay.querySelector('[data-pogi-ok]')?.focus();
  });
};

// Accessible Glassmorphic-Neumorphic Prompt Modal (replaces browser prompt())
window.pogiPrompt = function (options) {
  const opts = typeof options === 'string'
    ? { title: 'Masukkan Keterangan', message: options, defaultValue: '', confirmText: 'Simpan', cancelText: 'Batal' }
    : Object.assign({ title: 'Masukkan Keterangan', message: '', defaultValue: '', confirmText: 'Simpan', cancelText: 'Batal' }, options || {});

  return new Promise((resolve) => {
    const prevFocus = document.activeElement;
    const overlay = document.createElement('div');
    overlay.setAttribute('role', 'dialog');
    overlay.setAttribute('aria-modal', 'true');
    overlay.setAttribute('aria-labelledby', 'pogiPromptTitle');
    overlay.className = 'pogi-modal-overlay fixed inset-0 z-[10000] bg-slate-900/45 backdrop-blur-md flex items-center justify-center p-4';
    overlay.innerHTML = `
      <div class="bg-[#ebf1f6]/95 backdrop-blur-xl rounded-3xl max-w-md w-full border border-white/90 shadow-2xl overflow-hidden animate-scale-in">
        <div class="p-5 bg-white/75 border-b border-white/80">
          <h3 id="pogiPromptTitle" class="font-extrabold text-slate-900 text-sm">${opts.title}</h3>
          <p class="text-xs text-slate-600 mt-1">${opts.message}</p>
          <input type="text" data-pogi-input class="neu-inset mt-3 w-full px-3.5 py-2.5 rounded-2xl text-base sm:text-xs font-medium text-slate-800 focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#16b3ac]/40" />
        </div>
        <div class="p-4 bg-white/65 flex items-center justify-end gap-2">
          <button type="button" data-pogi-cancel class="px-4 py-2 rounded-xl bg-white hover:bg-slate-100 text-slate-700 border border-slate-200 text-xs font-bold cursor-pointer"> ${opts.cancelText}</button>
          <button type="button" data-pogi-ok class="px-4 py-2 rounded-xl bg-rose-600 hover:bg-rose-700 text-white text-xs font-extrabold shadow-sm cursor-pointer">${opts.confirmText}</button>
        </div>
      </div>
    `;
    const input = overlay.querySelector('[data-pogi-input]');
    if (input) input.value = opts.defaultValue || '';
    function cleanup(val) {
      document.removeEventListener('keydown', onKey);
      overlay.remove();
      if (prevFocus && typeof prevFocus.focus === 'function') prevFocus.focus();
      resolve(val);
    }
    function onKey(e) {
      if (e.key === 'Escape') cleanup(null);
      if (e.key === 'Enter' && document.activeElement === input) cleanup(input.value);
    }
    overlay.addEventListener('click', (e) => { if (e.target === overlay) cleanup(null); });
    overlay.querySelector('[data-pogi-cancel]')?.addEventListener('click', () => cleanup(null));
    overlay.querySelector('[data-pogi-ok]')?.addEventListener('click', () => cleanup(input ? input.value : ''));
    document.addEventListener('keydown', onKey);
    document.body.appendChild(overlay);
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
      window.location.href = '/logout';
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
    ddRole.innerText = user.roleLabel || user.shortRole || roleKey;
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
          orgSpan.innerText = 'Semua Wilayah Nasional (38 Cabang)';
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
function hoistAllModalsToBody() {
  if (typeof document === 'undefined' || !document.body) return;

  const modals = document.querySelectorAll('div[id$="Modal"], div[id$="modal"], .fixed.inset-0:not(#sidebarOverlay)');
  modals.forEach(modal => {
    if (modal.id === 'sidebarOverlay') return;

    // Pindahkan ke root body jika masih terperangkap di dalam container / main
    if (modal.parentElement !== document.body) {
      document.body.appendChild(modal);
    }

    // Pastikan z-index tertinggi untuk overlay layar penuh menembus sidebar (z-50) & header (z-30)
    modal.classList.remove('z-40', 'z-50', 'z-30', 'z-20', 'z-10');
    if (!modal.classList.contains('z-[9999]')) {
      modal.classList.add('z-[9999]');
    }

    // Pastikan atribut ARIA dialog selalu terpasang
    if (!modal.getAttribute('role')) modal.setAttribute('role', 'dialog');
    if (!modal.getAttribute('aria-modal')) modal.setAttribute('aria-modal', 'true');

    // Observasi buka/tutup modal untuk focus management & focus restoration (WCAG)
    if (!modal.dataset.a11yBound) {
      modal.dataset.a11yBound = '1';
      let lastTrigger = null;
      const obs = new MutationObserver(() => {
        const isOpen = !modal.classList.contains('hidden');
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
// GLOBAL AUTO-LOADING & DISABLE UNTUK SEMUA TOMBOL POST / MUTASI DATA
// =========================================================================
(function initGlobalMutationButtonLoader() {
  if (typeof window === 'undefined' || typeof window.fetch !== 'function' || window.__pogiFetchWrapped) return;
  window.__pogiFetchWrapped = true;

  let lastActionBtn = null;
  let lastActionTs = 0;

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

  window.pogiSetButtonLoading = function(btn, isLoading, loadingLabel = 'Memproses...') {
    if (!btn) return;
    if (isLoading) {
      if (btn.dataset.pogiLoading === '1') return;
      btn.dataset.pogiLoading = '1';
      btn.dataset.pogiOrigHtml = btn.innerHTML;
      btn.dataset.pogiWasDisabled = btn.disabled ? '1' : '0';
      btn.disabled = true;
      btn.classList.add('opacity-75', 'cursor-wait');
      const hasText = (btn.textContent || '').trim().length > 0 && !btn.querySelector('.material-symbols-outlined:only-child');
      const spinner = '<span class="material-symbols-outlined text-sm animate-spin align-middle" aria-hidden="true">progress_activity</span>';
      btn.innerHTML = hasText
        ? `<span class="inline-flex items-center justify-center gap-1.5">${spinner}<span>${loadingLabel}</span></span>`
        : spinner;
    } else {
      if (btn.dataset.pogiLoading !== '1') return;
      if (typeof btn.dataset.pogiOrigHtml === 'string') {
        btn.innerHTML = btn.dataset.pogiOrigHtml;
      }
      btn.disabled = btn.dataset.pogiWasDisabled === '1';
      delete btn.dataset.pogiLoading;
      delete btn.dataset.pogiOrigHtml;
      delete btn.dataset.pogiWasDisabled;
      btn.classList.remove('opacity-75', 'cursor-wait');
    }
  };

  const nativeFetch = window.fetch.bind(window);
  window.fetch = function(input, init) {
    const method = String((init && init.method) || (input && input.method) || 'GET').toUpperCase();
    const isMutation = method === 'POST' || method === 'PUT' || method === 'PATCH' || method === 'DELETE';
    const targetBtn = (isMutation && lastActionBtn && (Date.now() - lastActionTs) < 1200 && document.body.contains(lastActionBtn))
      ? lastActionBtn
      : null;

    if (targetBtn) {
      window.pogiSetButtonLoading(targetBtn, true);
    }

    return nativeFetch(input, init).finally(() => {
      if (targetBtn && document.body.contains(targetBtn)) {
        window.pogiSetButtonLoading(targetBtn, false);
      }
    });
  };
})();

// =========================================================================
// MOBILE BOTTOM-SHEET DRAWER (TARIK ATAS / BAWAH UNTUK SEMUA MODAL)
// =========================================================================
(function initMobileBottomDrawers() {
  if (typeof window === 'undefined' || window.__pogiDrawerInit) return;
  window.__pogiDrawerInit = true;

  function attachDrawerToCard(card) {
    if (!card || card.dataset.pogiDrawerBound === '1') return;
    card.dataset.pogiDrawerBound = '1';

    if (!card.querySelector('.pogi-drawer-handle-wrap')) {
      const handleWrap = document.createElement('div');
      handleWrap.className = 'pogi-drawer-handle-wrap sm:hidden flex justify-center pt-2.5 pb-1 shrink-0 cursor-grab active:cursor-grabbing touch-none';
      handleWrap.innerHTML = '<span class="w-10 h-1.5 rounded-full bg-slate-300/90 block" aria-hidden="true"></span>';
      card.insertBefore(handleWrap, card.firstChild);
    }

    let startY = 0;
    let currentDeltaY = 0;
    let isDragging = false;

    const canStartDrag = (target) => {
      if (window.innerWidth >= 640) return false;
      if (!target || !target.closest) return false;
      if (target.closest('.pogi-drawer-handle-wrap, .modal-header-sticky')) return true;
      const bodyEl = card.querySelector('.modal-body-scrollable');
      if (bodyEl && bodyEl.scrollTop <= 0 && !target.closest('input, textarea, select, button, a')) {
        return true;
      }
      return false;
    };

    card.addEventListener('touchstart', (e) => {
      if (e.touches.length !== 1 || !canStartDrag(e.target)) return;
      startY = e.touches[0].clientY;
      currentDeltaY = 0;
      isDragging = true;
      card.classList.add('pogi-drawer-dragging');
    }, { passive: true });

    card.addEventListener('touchmove', (e) => {
      if (!isDragging || e.touches.length !== 1) return;
      const deltaY = e.touches[0].clientY - startY;
      currentDeltaY = deltaY;
      if (deltaY > 0) {
        card.style.transform = `translateY(${deltaY}px)`;
      } else {
        const damped = Math.max(-32, deltaY * 0.25);
        card.style.transform = `translateY(${damped}px)`;
      }
    }, { passive: true });

    const finishDrag = () => {
      if (!isDragging) return;
      isDragging = false;
      card.classList.remove('pogi-drawer-dragging');

      const remainingHeight = card.offsetHeight - currentDeltaY;
      if (currentDeltaY > 0 && remainingHeight < window.innerHeight * 0.10) {
        card.style.transform = 'translateY(100%)';
        setTimeout(() => {
          card.style.transform = '';
          card.classList.remove('pogi-drawer-expanded');
          const overlay = card.closest('.pogi-modal-overlay, [role="dialog"]');
          const closeBtn = card.querySelector('[aria-label="Tutup"], [aria-label="Close"]');
          if (closeBtn) {
            closeBtn.click();
          } else if (overlay) {
            overlay.classList.add('hidden');
          }
        }, 180);
      } else {
        if (currentDeltaY < -50) {
          card.classList.add('pogi-drawer-expanded');
        } else if (currentDeltaY > 30) {
          card.classList.remove('pogi-drawer-expanded');
        }
        card.style.transform = '';
      }
      currentDeltaY = 0;
    };

    card.addEventListener('touchend', finishDrag, { passive: true });
    card.addEventListener('touchcancel', finishDrag, { passive: true });
  }

  function scanDrawers() {
    document.querySelectorAll('.pogi-modal-card').forEach(attachDrawerToCard);
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', scanDrawers);
  } else {
    scanDrawers();
  }
  window.addEventListener('load', scanDrawers);
})();

// Global Mobile Filter Drawer-Bottom Helper
(function () {
  let activeDrawerId = null;

  function ensureBackdrop() {
    let bd = document.getElementById('pogiMobileFilterBackdrop');
    if (!bd) {
      bd = document.createElement('div');
      bd.id = 'pogiMobileFilterBackdrop';
      bd.style.cssText = 'position: fixed; inset: 0; background: rgba(15, 23, 42, 0.45); z-index: 9999; display: none;';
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
    bd.style.display = 'block';

    if (!el._origParent) {
      el._origParent = el.parentNode;
      el._nextSibling = el.nextSibling;
    }
    document.body.appendChild(el);

    el.classList.remove('hidden', 'sm:contents');
    el.style.cssText = 'position: fixed; left: 0; right: 0; bottom: 0; width: 100%; max-width: 100vw; box-sizing: border-box; z-index: 10000; background: #ffffff; border-radius: 24px 24px 0 0; padding: 12px 16px 0 16px; max-height: 82dvh; overflow-x: hidden; overflow-y: auto; display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 12px; box-shadow: 0 -10px 30px rgba(15,23,42,0.15); transition: transform 0.24s cubic-bezier(0.22, 1, 0.36, 1);';

    Array.from(el.children).forEach((child) => {
      if (!child.classList.contains('pogi-filter-drawer-head') && !child.classList.contains('pogi-filter-drawer-foot')) {
        child.style.minWidth = '0';
        child.style.maxWidth = '100%';
      }
    });

    if (window.jQuery && $.fn.select2) {
      $(el).find('select.select2-hidden-accessible').each(function () {
        const $s = $(this);
        const $c = $s.next('.select2-container');
        if ($c.length) {
          $c.css({ width: '100%', maxWidth: '100%', minWidth: '0' });
        }
      });
    }

    if (!el.querySelector('.pogi-filter-drawer-head')) {
      const title = el.getAttribute('data-mobile-filter-drawer') || 'Filter Data';
      const head = document.createElement('div');
      head.className = 'pogi-filter-drawer-head col-span-2 pb-2.5 mb-1 border-b border-slate-100';
      head.style.gridColumn = '1 / -1';
      head.innerHTML = `
        <div class="flex justify-center pb-2.5">
          <span class="w-10 h-1.5 rounded-full bg-slate-300/90 block" aria-hidden="true"></span>
        </div>
        <div class="flex items-center justify-between">
          <div class="flex items-center gap-2">
            <span class="w-8 h-8 rounded-xl bg-teal-50 text-[#16b3ac] flex items-center justify-center">
              <span class="material-symbols-outlined text-base">tune</span>
            </span>
            <span class="font-extrabold text-sm text-slate-900">${title}</span>
          </div>
          <button type="button" onclick="closeMobileFilterDrawer()" aria-label="Tutup filter" class="w-8 h-8 rounded-full bg-slate-100 text-slate-600 flex items-center justify-center">
            <span class="material-symbols-outlined text-base">close</span>
          </button>
        </div>
      `;
      el.prepend(head);
    }

    if (!el.querySelector('.pogi-filter-drawer-foot')) {
      const foot = document.createElement('div');
      foot.className = 'pogi-filter-drawer-foot col-span-2 mt-2';
      foot.style.cssText = 'grid-column: 1 / -1; margin: 8px -16px 0 -16px;';
      foot.innerHTML = `
        <button type="button" onclick="closeMobileFilterDrawer()" style="border-radius: 0; padding: 0.95rem 1rem; width: calc(100% + 32px); display: block;" class="bg-[#16b3ac] text-white font-extrabold text-xs text-center">
          Terapkan Filter
        </button>
      `;
      el.appendChild(foot);
    }
  };

  window.closeMobileFilterDrawer = function () {
    const bd = document.getElementById('pogiMobileFilterBackdrop');
    if (bd) bd.style.display = 'none';
    if (!activeDrawerId) return;
    const el = document.getElementById(activeDrawerId);
    if (el) {
      if (window.jQuery && $.fn.select2) {
        $(el).find('select.select2-hidden-accessible').each(function () {
          try { $(this).select2('close'); } catch (_) {}
        });
      }
      Array.from(el.children).forEach((child) => {
        if (!child.classList.contains('pogi-filter-drawer-head') && !child.classList.contains('pogi-filter-drawer-foot')) {
          child.style.minWidth = '';
          child.style.maxWidth = '';
        }
      });
      el.style.cssText = '';
      el.classList.add('hidden', 'sm:contents');
      if (el._origParent) {
        el._origParent.insertBefore(el, el._nextSibling || null);
      }
    }
    activeDrawerId = null;
  };

  // Global Mobile Select2 Option Drawer-Bottom Picker (intercepts select2:opening on < 640px)
  function bindSelect2MobileDrawer() {
    if (!window.jQuery || !document) return;
    const $doc = window.jQuery(document);
    if ($doc.data('pogiSelect2DrawerBound')) return;
    $doc.data('pogiSelect2DrawerBound', true);

    function closeCustomSelectDrawer() {
      const bd = document.getElementById('pogiSelectOptionBackdrop');
      const dr = document.getElementById('pogiSelectOptionDrawer');
      if (bd) bd.style.display = 'none';
      if (dr) dr.style.display = 'none';
    }

    function openCustomSelectDrawer(selectEl) {
      let bd = document.getElementById('pogiSelectOptionBackdrop');
      if (!bd) {
        bd = document.createElement('div');
        bd.id = 'pogiSelectOptionBackdrop';
        bd.style.cssText = 'position: fixed; inset: 0; background: rgba(15, 23, 42, 0.45); z-index: 10050; display: none;';
        bd.addEventListener('click', closeCustomSelectDrawer);
        document.body.appendChild(bd);
      }

      let dr = document.getElementById('pogiSelectOptionDrawer');
      if (!dr) {
        dr = document.createElement('div');
        dr.id = 'pogiSelectOptionDrawer';
        dr.style.cssText = 'position: fixed; left: 0; right: 0; bottom: 0; width: 100%; max-width: 100vw; max-height: 78dvh; z-index: 10051; background: #ffffff; border-radius: 24px 24px 0 0; box-shadow: 0 -10px 35px rgba(15, 23, 42, 0.22); display: none; flex-direction: column; overflow: hidden;';
        document.body.appendChild(dr);
      }

      let labelText = 'Pilih Opsi';
      if (selectEl && selectEl.id) {
        const lbl = document.querySelector(`label[for="${selectEl.id}"]`);
        if (lbl && lbl.textContent.trim()) labelText = lbl.textContent.trim();
      }

      const options = Array.from(selectEl.options || []).map((o) => ({
        value: o.value,
        text: o.textContent.trim(),
        disabled: o.disabled,
      }));
      const currentVal = String(selectEl.value ?? '');
      const showSearch = options.length >= 8;

      dr.innerHTML = `
        <div style="flex-shrink: 0; padding: 12px 16px 10px 16px; border-bottom: 1px solid #f1f5f9;">
          <div style="display: flex; justify-content: center; padding-bottom: 8px;">
            <span style="width: 40px; height: 6px; border-radius: 9999px; background: #cbd5e1; display: block;"></span>
          </div>
          <div style="display: flex; align-items: center; justify-content: space-between; gap: 8px;">
            <span style="font-weight: 800; font-size: 14px; color: #0f172a; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;">${labelText}</span>
            <button type="button" id="pogiSelectOptionCloseBtn" aria-label="Tutup pilihan" style="width: 32px; height: 32px; border-radius: 9999px; background: #f1f5f9; color: #475569; display: flex; align-items: center; justify-content: center; border: none; cursor: pointer;">
              <span class="material-symbols-outlined" style="font-size: 18px;">close</span>
            </button>
          </div>
          ${showSearch ? `<input type="text" id="pogiSelectOptionSearch" placeholder="Cari ${labelText}..." style="margin-top: 10px; width: 100%; height: 38px; padding: 0 12px; border-radius: 12px; border: 1px solid #cbd5e1; font-size: 13px; outline: none; box-sizing: border-box;" />` : ''}
        </div>
        <div id="pogiSelectOptionList" style="flex: 1 1 auto; min-height: 0; overflow-y: auto; padding: 8px 12px 18px 12px;"></div>
      `;

      const listEl = dr.querySelector('#pogiSelectOptionList');
      const renderList = (query = '') => {
        const q = query.trim().toLowerCase();
        const filtered = q ? options.filter((o) => o.text.toLowerCase().includes(q)) : options;
        if (!filtered.length) {
          listEl.innerHTML = '<div style="padding: 20px; text-align: center; font-size: 12px; color: #94a3b8;">Tidak ada pilihan yang cocok.</div>';
          return;
        }
        listEl.innerHTML = '';
        filtered.forEach((opt) => {
          const isSel = String(opt.value) === currentVal;
          const btn = document.createElement('button');
          btn.type = 'button';
          btn.disabled = !!opt.disabled;
          btn.style.cssText = `width: 100%; text-align: left; padding: 12px 14px; border-radius: 12px; border: none; margin-bottom: 4px; font-size: 13px; font-weight: ${isSel ? '700' : '500'}; background: ${isSel ? '#f0fdf4' : 'transparent'}; color: ${isSel ? '#0d9488' : '#334155'}; display: flex; align-items: center; justify-content: space-between; gap: 8px; cursor: pointer;`;
          btn.innerHTML = `<span style="overflow: hidden; text-overflow: ellipsis;">${opt.text}</span>${isSel ? '<span class="material-symbols-outlined" style="font-size: 18px; color: #16b3ac; flex-shrink: 0;">check</span>' : ''}`;
          btn.addEventListener('click', () => {
            selectEl.value = opt.value;
            window.jQuery(selectEl).trigger('change');
            closeCustomSelectDrawer();
          });
          listEl.appendChild(btn);
        });
      };

      renderList('');
      dr.querySelector('#pogiSelectOptionCloseBtn').addEventListener('click', closeCustomSelectDrawer);
      const searchEl = dr.querySelector('#pogiSelectOptionSearch');
      if (searchEl) {
        searchEl.addEventListener('input', (ev) => renderList(ev.target.value));
      }

      bd.style.display = 'block';
      dr.style.display = 'flex';
    }

    $doc.on('select2:opening', function (e) {
      if (window.innerWidth >= 640) return;
      e.preventDefault();
      openCustomSelectDrawer(e.target);
    });
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', bindSelect2MobileDrawer);
  } else {
    bindSelect2MobileDrawer();
  }
  window.addEventListener('load', bindSelect2MobileDrawer);
})();

