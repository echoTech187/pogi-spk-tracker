@extends('layouts.app')

@section('title', 'Katalog Event & Kegiatan SKP - POGI SKP Tracker')
@section('content')

      <!-- Main Body -->
      <div class="space-y-4 sm:space-y-5">

    <!-- Clean Page Header -->
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-2 sm:gap-4 pb-0.5">
      <div class="space-y-1 min-w-0">
        <h1 class="text-lg sm:text-2xl font-black text-slate-900 tracking-tight leading-snug">
          Katalog Event &amp; Kegiatan SKP
        </h1>
        <p class="hidden sm:block text-xs text-slate-500 max-w-3xl leading-relaxed">
          @if(!empty($isDoctor))
            Menampilkan katalog event &amp; kegiatan SKP terakreditasi Kemenkes melalui Portal Dokter.
          @else
            Daftar kegiatan ilmiah, simposium, workshop, dan pelayanan klinis ber-SKP yang telah terverifikasi Kemenkes Plataran Sehat terintegrasi PP POGI.
          @endif
        </p>
      </div>
    </div>

        <!-- Filter Subbidang Tabs & Search -->
        <div class="p-3 sm:p-4 rounded-2xl bg-white border border-slate-200/90 shadow-2xs space-y-2.5 sm:space-y-3">
          <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-2.5 sm:gap-3 min-w-0">
            <div class="relative flex-1 lg:max-w-sm">
              <span class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 z-10 text-slate-400 text-[15px] pointer-events-none" aria-hidden="true">search</span>
              <input id="searchEventsInput" type="text" oninput="renderEventsGrid(true)" placeholder="Cari judul kegiatan, penyelenggara, atau lokasi..." class="w-full h-9 pl-9 pr-3 rounded-xl bg-slate-50 border border-slate-200 text-xs font-medium text-slate-800 placeholder:text-slate-400 focus:bg-white focus:outline-none focus:border-[#16b3ac]" />
            </div>
            <div class="w-full lg:w-auto">
              <div class="flex items-center gap-1.5 bg-slate-100 p-1 rounded-xl text-xs font-bold text-slate-600 w-full lg:w-auto overflow-x-auto no-scrollbar sm:flex-wrap">
                <button type="button" onclick="filterEvents('ALL')" id="filter-all" class="px-3 py-1.5 rounded-lg bg-white text-slate-900 shadow-2xs transition font-black shrink-0 whitespace-nowrap cursor-pointer">Semua</button>
                <button type="button" onclick="filterEvents('Pembelajaran')" id="filter-pembelajaran" class="px-3 py-1.5 rounded-lg text-slate-600 hover:text-slate-900 transition flex items-center gap-1.5 shrink-0 whitespace-nowrap cursor-pointer">
                  <span class="w-2 h-2 rounded-full bg-emerald-600 shrink-0"></span> Pembelajaran
                </button>
                <button type="button" onclick="filterEvents('Pengabdian')" id="filter-pengabdian" class="px-3 py-1.5 rounded-lg text-slate-600 hover:text-slate-900 transition flex items-center gap-1.5 shrink-0 whitespace-nowrap cursor-pointer">
                  <span class="w-2 h-2 rounded-full bg-amber-600 shrink-0"></span> Pengabdian
                </button>
                <button type="button" onclick="filterEvents('Pelayanan')" id="filter-pelayanan" class="px-3 py-1.5 rounded-lg text-slate-600 hover:text-slate-900 transition flex items-center gap-1.5 shrink-0 whitespace-nowrap cursor-pointer">
                  <span class="w-2 h-2 rounded-full bg-sky-600 shrink-0"></span> Pelayanan
                </button>
              </div>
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
          <div class="md:neu-surface md:rounded-3xl md:overflow-hidden">
            <div class="hidden md:block overflow-x-auto">
              <table class="w-full text-left text-xs">
                <thead class="bg-slate-50 border-b border-slate-200 text-slate-500 font-extrabold uppercase text-[10px]">
                  <tr>
                    <th class="py-3 px-3" scope="col">Nama Kegiatan &amp; Tanggal</th>
                    <th class="py-3 px-2.5 whitespace-nowrap" scope="col">Subbidang</th>
                    <th class="py-3 px-2.5" scope="col">Penyelenggara</th>
                    <th class="py-3 px-2 text-center whitespace-nowrap" scope="col">SKP</th>
                    <th class="py-3 px-2.5 text-center whitespace-nowrap" scope="col">Peserta</th>
                    <th class="py-3 px-2.5 text-center whitespace-nowrap" scope="col">Status</th>
                    <th class="py-3 px-3 text-center whitespace-nowrap" scope="col">Aksi</th>
                  </tr>
                </thead>
                <tbody id="eventsTableBody" class="divide-y divide-slate-100 font-medium">
                  <!-- Rendered dynamically by JavaScript -->
                </tbody>
              </table>
            </div>

            <!-- Mobile Cards (< md) -->
            <div id="eventsMobileCards" class="md:hidden space-y-3">
              <!-- Rendered dynamically for mobile -->
            </div>

            <!-- MedCred Pagination Footer -->
            <div id="eventsGridPagination" class="mt-3 md:mt-0 px-4 py-3.5 rounded-2xl md:rounded-none neu-surface md:shadow-none md:border-0 md:border-t md:border-slate-200/60 flex flex-col sm:flex-row items-center justify-between gap-3 text-xs">
              <!-- Rendered dynamically -->
            </div>
          </div>
        @endif

  </div>
@endsection

@section('modals')
  <!-- Modal Daftar Peserta Dokter Obgyn -->
  <x-drawer-bottom
    id="eventParticipantsModal"
    heading-tag="h3"
    title-id="partModalTitle"
    subtitle-id="partModalMeta"
    title="Daftar Peserta Dokter Terverifikasi"
    subtitle="Terakreditasi PP POGI &bull; Terhubung ke Plataran Sehat"
    icon="groups"
    max-width="max-w-2xl"
    close-action="closeEventParticipants()"
    close-aria-label="Tutup"
    body-class="p-3 sm:p-6"
  >
    <!-- Desktop / Tablet Table View (>= sm) -->
    <div class="hidden sm:block overflow-x-auto rounded-xl border border-slate-100">
      <table class="w-full text-left text-xs whitespace-nowrap">
        <thead class="bg-slate-50 border-b border-slate-200 text-slate-500 font-bold uppercase text-[10px] sticky top-0 z-10">
          <tr>
            <th class="py-2.5 px-3" scope="col">Nama Dokter &amp; Gelar</th>
            <th class="py-2.5 px-3" scope="col">Cabang POGI</th>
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

    <x-slot:footer>
      <div class="grid grid-cols-1 sm:flex sm:items-center sm:justify-between gap-2 w-full">
        <button type="button" onclick="exportEventParticipants()" class="h-10 sm:h-auto px-3.5 py-2 rounded-xl bg-white sm:bg-slate-100 border sm:border-0 border-slate-200 hover:bg-slate-200 text-slate-700 text-xs font-bold flex items-center justify-center gap-1.5 transition cursor-pointer whitespace-nowrap active:scale-95 shadow-2xs">
          <span class="material-symbols-outlined text-sm text-[#16b3ac]">download</span>
          <span>Ekspor <span class="hidden sm:inline">Absensi </span>Peserta</span>
        </button>
        <button type="button" onclick="closeEventParticipants()" class="h-10 sm:h-auto px-4 py-2 rounded-xl bg-[#16b3ac] hover:bg-[#129993] text-white text-xs font-extrabold flex items-center justify-center transition cursor-pointer whitespace-nowrap active:scale-95 shadow-xs">
          Tutup
        </button>
      </div>
    </x-slot:footer>
  </x-drawer-bottom>
@endsection

@section('scripts')
  <script src="{{ \App\Support\AssetUrl::versioned('js/pdf_exporter.js') }}"></script>
  <script>
    window.__POGI_EVENTS_CONFIG__ = {
      csrfToken: @json(csrf_token()),
      isDoctor: @json($isDoctor ?? false),
      events: @json($events ?? []),
      doctors: @json($doctors ?? []),
      canRegisterEvent: @json(\App\Support\Rbac::can('btn.events.register')),
      eventRegisterLabel: @json(\App\Support\Rbac::can('btn.events.register') ? 'Daftar Kegiatan' : 'Katalog Aktif (Hanya-Lihat)')
    };
  </script>
  <script src="{{ \App\Support\AssetUrl::versioned('js/pages/events.min.js') }}"></script>
@endsection
