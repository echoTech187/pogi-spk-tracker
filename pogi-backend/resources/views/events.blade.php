@extends('layouts.app')

@section('title', 'POGI SKP Tracker - Dashboard Pemantauan SKP Nasional')
@section('content')

      <!-- Main Body -->
      <div class="space-y-5">

    <!-- Clean Page Header (Modern Enterprise Standard matching Activity Log) -->
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-3 sm:gap-4 pb-1">
      <div class="space-y-1.5 min-w-0">
        <div class="whitespace-nowrap inline-flex items-center gap-1.5 sm:gap-2 px-2.5 py-0.5 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200/80 text-[10px] font-black uppercase tracking-wider">
          <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-pulse"></span>
          <span>Katalog Resmi Terakreditasi</span>
          <span class="hidden sm:inline text-slate-300">•</span>
          <span class="hidden sm:inline text-slate-500 font-semibold normal-case">Plataran Sehat Kemenkes</span>
        </div>
        <h1 class="text-xl sm:text-2xl font-black text-slate-900 tracking-tight flex items-center gap-2.5 flex-wrap">
          <span>Katalog Event &amp; Kegiatan SKP</span>
          @if(!empty($isDoctor))
            <span class="text-xs font-mono font-bold text-emerald-700 bg-emerald-50 border border-emerald-200/80 px-2.5 py-0.5 rounded-full">{{ $metrics['total_events'] ?? count($events ?? []) }} Event Aktif</span>
          @else
            <span class="text-xs font-mono font-bold text-slate-500 bg-slate-100 border border-slate-200/80 px-2.5 py-0.5 rounded-full">{{ $metrics['total_events'] ?? count($events ?? []) }} Terakreditasi</span>
          @endif
        </h1>
        <p class="text-xs text-slate-500 max-w-3xl leading-relaxed">
          @if(!empty($isDoctor))
            Menampilkan katalog event &amp; kegiatan SKP terakreditasi Kemenkes dalam mode hanya-lihat melalui Portal Dokter.
          @else
            Daftar kegiatan ilmiah, simposium, workshop, dan pelayanan klinis ber-SKP yang telah terverifikasi Kemenkes Plataran Sehat terintegrasi PP POGI.
          @endif
        </p>
      </div>
    </div>

        <!-- Filter Subbidang Tabs -->
        <div class="p-3.5 sm:p-4 rounded-2xl bg-white border border-slate-200/90 shadow-2xs space-y-2.5 sm:space-y-3">
          <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2.5 sm:gap-3 min-w-0">
            <div class="w-full sm:w-auto overflow-x-auto no-scrollbar py-0.5">
              <div class="inline-flex items-center gap-1.5 bg-slate-100 p-1 rounded-xl text-xs font-bold text-slate-600 min-w-max">
                <button type="button" onclick="filterEvents('ALL')" id="filter-all" class="px-3 py-1.5 rounded-lg bg-white text-slate-900 shadow-2xs transition font-black shrink-0 whitespace-nowrap cursor-pointer">Semua Event</button>
                <button type="button" onclick="filterEvents('Pembelajaran')" id="filter-pembelajaran" class="px-3 py-1.5 rounded-lg text-slate-600 hover:text-slate-900 transition flex items-center gap-1.5 shrink-0 whitespace-nowrap cursor-pointer">
                  <span class="w-2 h-2 rounded-full bg-emerald-600"></span> Pembelajaran
                </button>
                <button type="button" onclick="filterEvents('Pengabdian')" id="filter-pengabdian" class="px-3 py-1.5 rounded-lg text-slate-600 hover:text-slate-900 transition flex items-center gap-1.5 shrink-0 whitespace-nowrap cursor-pointer">
                  <span class="w-2 h-2 rounded-full bg-amber-600"></span> Pengabdian
                </button>
                <button type="button" onclick="filterEvents('Pelayanan')" id="filter-pelayanan" class="px-3 py-1.5 rounded-lg text-slate-600 hover:text-slate-900 transition flex items-center gap-1.5 shrink-0 whitespace-nowrap cursor-pointer">
                  <span class="w-2 h-2 rounded-full bg-sky-600"></span> Pelayanan
                </button>
              </div>
            </div>

            <div class="text-[11px] sm:text-xs text-slate-500 font-medium self-start sm:self-auto">
              Standar Nilai Kredit Terverifikasi Kemenkes &bull; Plataran Sehat
            </div>
          </div>
        </div>

        @if(!empty($isDoctor))
          <!-- Portal Mandiri Dokter (B2C): Card Grid & Pendaftaran Mandiri -->
          <div class="space-y-4">
            <div id="eventsDoctorCardsGrid" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
              <!-- Rendered dynamically by JavaScript -->
            </div>
            <div id="eventsGridPagination" class="px-4 py-3.5 rounded-2xl bg-white border border-slate-200/90 shadow-2xs flex flex-col sm:flex-row items-center justify-between gap-3 text-xs">
              <!-- Rendered dynamically -->
            </div>
          </div>
        @else
          <!-- Event Table Container (B2B Admin / Pengurus) -->
          <div class="rounded-2xl bg-white border border-slate-200/90 shadow-2xs overflow-hidden">
            <div class="hidden md:block overflow-x-auto">
              <table class="w-full text-left text-xs whitespace-nowrap">
                <thead class="bg-slate-50 border-b border-slate-200 text-slate-500 font-extrabold uppercase text-[10px]">
                  <tr>
                    <th class="py-3.5 px-4" scope="col">Nama Kegiatan &amp; Tanggal</th>
                    <th class="py-3.5 px-4" scope="col">Subbidang</th>
                    <th class="py-3.5 px-4" scope="col">Penyelenggara / Lokasi</th>
                    <th class="py-3.5 px-4 text-center" scope="col">Nilai SKP</th>
                    <th class="py-3.5 px-4 text-center" scope="col">Peserta / Terdaftar</th>
                    <th class="py-3.5 px-4 text-center" scope="col">Status</th>
                    <th class="py-3.5 px-4 text-center" scope="col">Aksi</th>
                  </tr>
                </thead>
                <tbody id="eventsTableBody" class="divide-y divide-slate-100 font-medium">
                  <!-- Rendered dynamically by JavaScript -->
                </tbody>
              </table>
            </div>

            <!-- Mobile Cards (< md) -->
            <div id="eventsMobileCards" class="md:hidden divide-y divide-slate-100 p-2 sm:p-3 space-y-3">
              <!-- Rendered dynamically for mobile -->
            </div>

            <!-- MedCred Pagination Footer -->
            <div id="eventsGridPagination" class="px-4 py-3.5 bg-slate-50/80 border-t border-slate-200/80 flex flex-col sm:flex-row items-center justify-between gap-3 text-xs">
              <!-- Rendered dynamically -->
            </div>
          </div>
        @endif

  </div>
@endsection

@section('modals')
  <!-- Modal Daftar Peserta Dokter Obgyn -->
  <div id="eventParticipantsModal" class="fixed inset-0 z-[9999] bg-slate-900/60 backdrop-blur-xs hidden flex items-center justify-center p-0 sm:p-4" role="dialog" aria-modal="true">
    <div class="bg-white w-full sm:max-w-2xl h-full sm:h-auto max-h-full sm:max-h-[90vh] rounded-none sm:rounded-3xl flex flex-col shadow-2xl overflow-hidden relative z-10">
      <!-- Modal Header (Sticky) -->
      <div class="p-4 sm:p-6 pb-3 sm:pb-4 flex items-center justify-between gap-3 border-b border-slate-100 bg-white shrink-0 sticky top-0 z-20">
        <div class="flex items-center gap-2.5 min-w-0">
          <div class="w-10 h-10 rounded-xl bg-emerald-100 text-[#16b3ac] flex items-center justify-center font-bold shrink-0">
            <span class="material-symbols-outlined text-xl">groups</span>
          </div>
          <div class="min-w-0">
            <h3 id="partModalTitle" class="font-black text-slate-900 text-xs sm:text-sm leading-snug truncate">Daftar Peserta Dokter Terverifikasi</h3>
            <p id="partModalMeta" class="text-[11px] sm:text-xs text-slate-500 truncate">Terakreditasi PP POGI &bull; Terhubung ke Plataran Sehat</p>
          </div>
        </div>
        <button type="button" onclick="closeEventParticipants()" class="text-slate-400 hover:text-slate-600 p-1.5 rounded-xl hover:bg-slate-100 cursor-pointer shrink-0" aria-label="Tutup">
          <span class="material-symbols-outlined text-lg">close</span>
        </button>
      </div>

      <!-- Modal Body (Scrollable) -->
      <div class="flex-1 overflow-y-auto bg-white p-3 sm:p-6 min-h-0">
        <!-- Desktop / Tablet Table View (>= sm) -->
        <div class="hidden sm:block overflow-x-auto rounded-xl border border-slate-100">
          <table class="w-full text-left text-xs whitespace-nowrap">
            <thead class="bg-slate-50 border-b border-slate-200 text-slate-500 font-bold uppercase text-[10px] sticky top-0 z-10">
              <tr>
                <th class="py-2.5 px-3" scope="col">Nama Dokter &amp; Gelar</th>
                <th class="py-2.5 px-3" scope="col">Provinsi Cabang</th>
                <th class="py-2.5 px-3" scope="col">Rumah Sakit</th>
                <th class="py-2.5 px-3 text-center" scope="col">Status</th>
                <th class="py-2.5 px-3 text-center" scope="col">Perolehan</th>
              </tr>
            </thead>
            <tbody id="partTableBody" class="divide-y divide-slate-100">
              <!-- Dynamic rows -->
            </tbody>
          </table>
        </div>

        <!-- Mobile Touch List (< sm) -->
        <div id="partMobileList" class="sm:hidden space-y-2.5">
          <!-- Dynamic mobile cards -->
        </div>
      </div>

      <!-- Modal Footer (Sticky) -->
      <div class="p-3.5 sm:p-4 px-4 sm:px-6 border-t border-slate-100 bg-slate-50/80 shrink-0 sticky bottom-0 z-20">
        <div class="grid grid-cols-2 gap-2 sm:flex sm:items-center sm:justify-between w-full">
          <button type="button" onclick="exportEventParticipants()" class="h-10 sm:h-auto px-3.5 py-2 rounded-xl bg-white sm:bg-slate-100 border sm:border-0 border-slate-200 hover:bg-slate-200 text-slate-700 text-xs font-bold flex items-center justify-center gap-1.5 transition cursor-pointer whitespace-nowrap active:scale-95 shadow-2xs">
            <span class="material-symbols-outlined text-sm text-[#16b3ac]">download</span>
            <span>Ekspor <span class="hidden sm:inline">Absensi </span>Peserta</span>
          </button>
          <button type="button" onclick="closeEventParticipants()" class="h-10 sm:h-auto px-4 py-2 rounded-xl bg-[#16b3ac] hover:bg-[#129993] text-white text-xs font-extrabold flex items-center justify-center transition cursor-pointer whitespace-nowrap active:scale-95 shadow-xs">
            Tutup
          </button>
        </div>
      </div>
    </div>
  </div>
@endsection

@section('scripts')
  <script src="/js/pdf_exporter.js"></script>
  <script>
    
    // MedCred Standard Pagination Component
    function renderMedCredPaginationControls({ containerId, currentPage, totalPages, totalItems, startIdx, endIdx, itemLabel, onPageChangeFn, onLimitChangeFn, currentLimit, limits = [10, 25, 50] }) {
      const el = document.getElementById(containerId);
      if (!el) return;

      if (totalItems === 0) {
        el.innerHTML = '<div class="text-slate-400 text-xs py-1 text-center w-full">Tidak ada data untuk ditampilkan</div>';
        return;
      }

      let btnsHtml = '';

      // Prev Button
      const isFirst = currentPage <= 1;
      btnsHtml += `
        <button type="button" onclick="${onPageChangeFn}(${currentPage - 1})" ${isFirst ? 'disabled class="px-2.5 sm:px-3 py-1.5 rounded-lg bg-slate-100 text-slate-300 text-xs font-bold cursor-not-allowed inline-flex items-center gap-1 shrink-0"' : 'class="px-2.5 sm:px-3 py-1.5 rounded-lg bg-white border border-slate-200 text-slate-700 hover:bg-slate-50 text-xs font-bold inline-flex items-center gap-1 transition shadow-2xs shrink-0 cursor-pointer"'}>
          <span class="material-symbols-outlined text-sm">chevron_left</span>
          <span class="hidden sm:inline">Sebelumnya</span>
          <span class="sm:hidden">Prev</span>
        </button>
      `;

      // Page numbers with smart responsive window
      const isMobile = typeof window !== 'undefined' && window.innerWidth < 640;
      const maxButtons = isMobile ? 3 : 5;
      let startP = Math.max(1, currentPage - Math.floor(maxButtons / 2));
      let endP = Math.min(totalPages, startP + maxButtons - 1);
      if (endP - startP < maxButtons - 1) {
        startP = Math.max(1, endP - maxButtons + 1);
      }

      if (startP > 1) {
        btnsHtml += `<button type="button" onclick="${onPageChangeFn}(1)" class="w-7 h-7 sm:w-8 sm:h-8 rounded-lg text-xs font-bold transition inline-flex items-center justify-center bg-white border border-slate-200 text-slate-600 hover:bg-slate-50 shrink-0 cursor-pointer">1</button>`;
        if (startP > 2) {
          btnsHtml += `<span class="px-0.5 sm:px-1 text-slate-400 font-bold self-center text-xs shrink-0">...</span>`;
        }
      }

      for (let p = startP; p <= endP; p++) {
        const isActive = (p === currentPage);
        btnsHtml += `
          <button type="button" onclick="${onPageChangeFn}(${p})" class="w-7 h-7 sm:w-8 sm:h-8 rounded-lg text-xs font-bold transition inline-flex items-center justify-center shrink-0 cursor-pointer ${isActive ? 'bg-[#16b3ac] text-white shadow-2xs font-black' : 'bg-white border border-slate-200 text-slate-600 hover:bg-slate-50'}">
            ${p}
          </button>
        `;
      }

      if (endP < totalPages) {
        if (endP < totalPages - 1) {
          btnsHtml += `<span class="px-0.5 sm:px-1 text-slate-400 font-bold self-center text-xs shrink-0">...</span>`;
        }
        btnsHtml += `<button type="button" onclick="${onPageChangeFn}(${totalPages})" class="w-7 h-7 sm:w-8 sm:h-8 rounded-lg text-xs font-bold transition inline-flex items-center justify-center bg-white border border-slate-200 text-slate-600 hover:bg-slate-50 shrink-0 cursor-pointer">${totalPages}</button>`;
      }

      // Next Button
      const isLast = currentPage >= totalPages;
      btnsHtml += `
        <button type="button" onclick="${onPageChangeFn}(${currentPage + 1})" ${isLast ? 'disabled class="px-2.5 sm:px-3 py-1.5 rounded-lg bg-slate-100 text-slate-300 text-xs font-bold cursor-not-allowed inline-flex items-center gap-1 shrink-0"' : 'class="px-2.5 sm:px-3 py-1.5 rounded-lg bg-white border border-slate-200 text-slate-700 hover:bg-slate-50 text-xs font-bold inline-flex items-center gap-1 transition shadow-2xs shrink-0 cursor-pointer"'}>
          <span class="hidden sm:inline">Selanjutnya</span>
          <span class="sm:hidden">Next</span>
          <span class="material-symbols-outlined text-sm">chevron_right</span>
        </button>
      `;

      let limitSelectorHtml = '';
      if (onLimitChangeFn && limits && limits.length > 0) {
        limitSelectorHtml = `
          <div class="flex items-center gap-1 shrink-0">
            <span class="text-slate-400 text-[11px]">Tampilkan:</span>
            <select onchange="${onLimitChangeFn}(this.value)" class="py-1 px-2 border border-slate-200 rounded-lg bg-white text-slate-700 text-xs font-bold focus:outline-none">
              ${limits.map(l => `<option value="${l}" ${l === currentLimit ? 'selected' : ''}>${l}</option>`).join('')}
            </select>
          </div>
        `;
      }

      el.innerHTML = `
        <div class="flex flex-col sm:flex-row items-center justify-between gap-3 w-full">
          <div class="flex flex-col sm:flex-row sm:items-center justify-between sm:justify-start gap-2 w-full sm:w-auto text-slate-500 font-medium text-xs">
            <div class="text-[11px] sm:text-xs text-slate-600 text-center sm:text-left">
              Menampilkan <strong class="text-slate-900">${startIdx} — ${endIdx}</strong> dari <strong class="text-slate-900">${totalItems}</strong> <span class="hidden sm:inline">${itemLabel}</span><span class="sm:hidden">data</span>
            </div>
            ${limitSelectorHtml ? `<div class="self-center sm:self-auto">${limitSelectorHtml}</div>` : ''}
          </div>
          <div class="flex items-center justify-center gap-1 sm:gap-1.5 flex-nowrap w-full sm:w-auto overflow-x-auto no-scrollbar py-0.5">
            ${btnsHtml}
          </div>
        </div>
      `;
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

    const IS_DOCTOR_PORTAL = @json($isDoctor ?? false);
    const LIVE_SERVER_EVENTS = @json($events ?? []);
    const LIVE_SERVER_DOCTORS = @json($doctors ?? []);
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

    @rbac('btn.events.register')
    const CAN_REGISTER_EVENT = true;
    const EVENT_REGISTER_LABEL = 'Daftar Kegiatan';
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
          headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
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
    @else
    const CAN_REGISTER_EVENT = false;
    const EVENT_REGISTER_LABEL = 'Katalog Aktif (Hanya-Lihat)';
    @endrbac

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

      const filtered = activeFilter === 'ALL' ? events : events.filter(e => (e.type || '').toUpperCase() === activeFilter.toUpperCase());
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
                <td class="py-3.5 px-4">
                  <div class="font-bold text-slate-900 text-xs leading-snug">${eventTitle}</div>
                  <div class="text-[10px] text-slate-500 font-medium mt-0.5 flex items-center gap-1.5 flex-wrap">
                    <span class="inline-flex items-center gap-0.5"><span class="material-symbols-outlined text-[11px] text-slate-400">calendar_month</span>${e.date || 'Periode Q4 2026'}</span>
                    <span>&bull;</span>
                    <span>${eventVenue}</span>
                  </div>
                </td>
                <td class="py-3.5 px-4">
                  <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[10px] font-bold ${typeBadge} border">
                    ${typeLabel}
                  </span>
                </td>
                <td class="py-3.5 px-4 text-xs font-semibold text-slate-600">
                  <div class="flex items-center gap-1 text-slate-700">
                    <span class="material-symbols-outlined text-xs text-slate-400 shrink-0">location_on</span>
                    <span class="truncate max-w-xs">${eventVenue}</span>
                  </div>
                </td>
                <td class="py-3.5 px-4 text-center">
                  <span class="px-2.5 py-1 rounded-lg bg-[#16b3ac] text-white font-black text-xs shadow-2xs">
                    ${creditsVal} SKP
                  </span>
                </td>
                <td class="py-3.5 px-4 text-center">
                  <span class="text-xs font-black text-slate-800">${docCount}</span>
                </td>
                <td class="py-3.5 px-4 text-center">
                  <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-800 border border-emerald-200">
                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-600"></span>Terakreditasi
                  </span>
                </td>
                <td class="py-3.5 px-4 text-center">
                  <button type="button" onclick="openEventParticipants('${e.id}', '${eventTitle.replace(/'/g, "\\'")}', '${creditsVal}')" class="px-3 py-1.5 rounded-xl border border-slate-200 hover:border-[#16b3ac] hover:bg-emerald-50 text-slate-700 hover:text-[#16b3ac] font-bold text-xs transition inline-flex items-center gap-1 shadow-2xs cursor-pointer">
                    <span class="material-symbols-outlined text-sm">groups</span>
                    <span>Lihat Peserta</span>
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
                    ${creditsVal} SKP
                  </span>
                </div>
                <div>
                  <div class="font-bold text-slate-900 text-xs sm:text-sm leading-snug">${eventTitle}</div>
                  <div class="text-[10px] text-slate-400 font-mono mt-1">${e.date || 'Q4 2026'} &bull; ${eventVenue}</div>
                </div>
                <div class="flex items-center justify-between pt-2.5 border-t border-slate-100 text-xs">
                  <span class="text-slate-500 font-medium text-[11px]">Peserta: <strong class="text-slate-900 font-bold">${docCount}</strong></span>
                  <button type="button" onclick="openEventParticipants('${e.id}', '${eventTitle.replace(/'/g, "\\'")}', '${creditsVal}')" class="px-3 py-1.5 rounded-xl border border-slate-200 text-slate-700 font-bold text-xs hover:border-[#16b3ac] hover:bg-emerald-50 hover:text-[#16b3ac] transition shadow-2xs cursor-pointer inline-flex items-center gap-1">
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

    function exportEventParticipantsPdf() {
      if (typeof window.PogiPdfExporter !== 'undefined') {
        window.exportEventParticipantsPdf();
      }
    }
    const exportEventParticipants = exportEventParticipantsPdf;

    function closeEventParticipants() {
      const modal = document.getElementById('eventParticipantsModal');
      if (modal) modal.classList.add('hidden');
    }
  
    function exportEventsPdf() {
      if (typeof window.PogiPdfExporter !== 'undefined') {
        window.exportEventsPdf();
      }
    }
    const exportEventCSV = exportEventsPdf;

    function openAddEventModal() {
      showToast('Form pendaftaran kegiatan baru akan segera dibuka...', 'info');
    }
  
</script>
@endsection