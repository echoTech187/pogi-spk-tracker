@extends('layouts.app')

@section('title', 'POGI SKP Tracker - Direktori & Kepatuhan Cabang POGI')
@section('content')

    <!-- Clean Page Header -->
    @php $totalBranchCount = count($branches ?? $provinces ?? []); @endphp
    <div class="space-y-1 min-w-0 pb-1">
      <h1 class="text-lg sm:text-2xl font-black text-slate-900 tracking-tight leading-snug">
        Distribusi &amp; Kepatuhan Cabang POGI
      </h1>
      <p class="hidden sm:block text-xs text-slate-500 max-w-3xl leading-relaxed">
        Pemetaan persebaran dokter spesialis obstetri &amp; ginekologi dan tingkat kepatuhan pemenuhan standar 160 SKP di {{ $totalBranchCount > 0 ? $totalBranchCount : 36 }} cabang POGI seluruh Indonesia.
      </p>
    </div>

    <!-- Search & Filter Bar (Unified in Single Card) -->
    <div class="p-2 sm:p-2.5 rounded-2xl bg-white border border-slate-200/90 shadow-2xs flex flex-col sm:flex-row sm:items-center justify-between gap-2.5 transition hover:border-slate-300 focus-within:border-[#16b3ac] focus-within:ring-2 focus-within:ring-[#16b3ac]/15">
      <div class="flex-1 flex items-center gap-2.5 px-2">
        <span class="material-symbols-outlined text-slate-400 text-[15px] shrink-0">search</span>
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
    <div class="space-y-3 md:space-y-0 md:rounded-2xl md:bg-white md:border md:border-slate-200/90 md:shadow-2xs md:overflow-hidden">
      <div class="hidden md:block overflow-x-auto">
        <table class="w-full text-left text-xs">
          <thead class="bg-slate-50 border-b border-slate-200 text-slate-500 font-extrabold uppercase text-[10px]">
            <tr>
              <th class="py-3 px-2.5 xl:px-3.5 w-10 text-center" scope="col">#</th>
              <th class="py-3 px-2.5 xl:px-3.5" scope="col">Cabang POGI &amp; Pengurus</th>
              <th class="py-3 px-2.5 xl:px-3.5" scope="col">Kontak Sekretariat</th>
              <th class="py-3 px-2.5 xl:px-3.5 text-center" scope="col">Dokter</th>
              <th class="py-3 px-2.5 xl:px-3.5 text-center" scope="col">Tuntas</th>
              <th class="py-3 px-2.5 xl:px-3.5 text-center" scope="col">Belum</th>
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
      <div id="provincesMobileCards" class="md:hidden space-y-3">
        <!-- Rendered dynamically for mobile -->
      </div>

      <!-- Interactive MedCred Pagination Footer -->
      <div id="provincesTablePagination" class="px-3.5 py-3 md:px-4 md:py-3.5 rounded-2xl bg-white border border-slate-200/90 shadow-2xs md:rounded-none md:shadow-none md:bg-slate-50/80 md:border-0 md:border-t md:border-slate-200/80 flex flex-col sm:flex-row items-center justify-between gap-3 text-xs"></div>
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
  </script>
  <script src="{{ \App\Support\AssetUrl::versioned('js/pages/provinces.min.js') }}"></script>
@endsection
