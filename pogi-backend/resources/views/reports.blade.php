@extends('layouts.app')

@section('title', 'POGI SKP Tracker - Laporan & Analisis Realisasi SKP')

@section('content')
  <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.7/dist/chart.umd.min.js" integrity="sha384-vsrfeLOOY6KuIYKDlmVH5UiBmgIdB1oEf7p01YgWHuqmOHfZr374+odEv96n9tNC" crossorigin="anonymous"></script>

  <!-- Main Content Wrapper -->
  <div class="space-y-6">

    <!-- Clean Executive Page Header (Title hidden on mobile) -->
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-3 sm:gap-4 pb-1">
      <div class="hidden sm:block space-y-1.5 min-w-0">
        <h1 class="text-xl sm:text-2xl font-black text-slate-900 tracking-tight flex items-center gap-2.5 flex-wrap">
          <span>Laporan Bulanan &amp; Kepatuhan SKP</span>
        </h1>
        <p class="text-xs text-slate-500 max-w-3xl leading-relaxed">
          Pengelolaan dan Penginputan Data Satuan Kredit Profesi (SKP) Dokter Spesialis Obstetri &amp; Ginekologi mengacu pada <a href="{{ \App\Models\SkpRegulationSetting::KMK_2026_PDF_URL }}" target="_blank" rel="noopener noreferrer" class="font-bold text-[#16b3ac] hover:underline">KMK No. HK.01.07/MENKES/1111/2026</a> (Komposisi Dokter Spesialis: Pelayanan 60–80%, Pembelajaran 20–40%, Pengabdian 2–10%). Laporan resmi berkas &amp; lampiran penagihan invoice.
        </p>
      </div>

      <!-- Action Toolbar Header -->
      <div class="flex items-center justify-between gap-2 sm:gap-2.5 shrink-0 w-full sm:w-auto">
        <!-- Month Navigator -->
        <div class="flex-1 sm:flex-initial flex items-center justify-between bg-white border border-slate-200/90 rounded-xl shadow-2xs overflow-hidden text-xs">
          <button type="button" aria-label="Bulan Sebelumnya" onclick="changeMonthStep(-1)" title="Bulan Sebelumnya" class="p-2 hover:bg-slate-50 text-slate-600 border-r border-slate-100 transition flex items-center justify-center cursor-pointer">
            <span class="material-symbols-outlined text-base" aria-hidden="true">chevron_left</span>
          </button>
          <button type="button" onclick="toggleMonthPickerModal(true)" class="px-3.5 py-2 font-bold text-slate-800 hover:text-[#16b3ac] hover:bg-emerald-50/50 transition flex items-center gap-1.5 select-none whitespace-nowrap cursor-pointer">
            <span class="material-symbols-outlined text-sm text-[#16b3ac]">calendar_month</span>
            <span id="currentMonthLabel">{{ $currentMonthName ?? 'Desember 2026' }}</span>
            <span class="material-symbols-outlined text-xs text-slate-400">expand_more</span>
          </button>
          <button type="button" aria-label="Bulan Berikutnya" onclick="changeMonthStep(1)" title="Bulan Berikutnya" class="p-2 hover:bg-slate-50 text-slate-600 border-l border-slate-100 transition flex items-center justify-center cursor-pointer">
            <span class="material-symbols-outlined text-base" aria-hidden="true">chevron_right</span>
          </button>
        </div>

        <button type="button" onclick="document.getElementById('reportsMobileActionsDrawer')?.classList.remove('hidden')" aria-label="Opsi Laporan SKP"
          class="sm:hidden w-[38px] h-[38px] rounded-xl bg-white border border-slate-200/90 text-slate-700 inline-flex items-center justify-center shrink-0 shadow-2xs cursor-pointer">
          <span class="material-symbols-outlined text-lg" aria-hidden="true">more_vert</span>
        </button>

        <div class="hidden sm:flex items-center gap-2 sm:gap-2.5">
          <!-- Tombol Arsip Laporan Bulanan -->
          <button type="button" onclick="openArchiveModal(true)" class="px-3.5 py-2 rounded-xl bg-white border border-slate-200/90 hover:bg-slate-50 text-slate-700 text-xs font-bold transition flex items-center justify-center gap-1.5 shadow-2xs cursor-pointer active:scale-95">
            <span class="material-symbols-outlined text-base text-amber-600">folder_zip</span>
            <span>Arsip Laporan</span>
          </button>

          <!-- Tombol Laporan SKP -->
          <button type="button" onclick="downloadCurrentMonthSkpReport()" class="px-3.5 py-2 rounded-xl bg-[#16b3ac] hover:bg-[#129993] text-white text-xs font-bold transition flex items-center justify-center gap-1.5 shadow-xs cursor-pointer active:scale-95" title="Unduh PDF Resmi Laporan SKP (1 Halaman)">
            <span class="material-symbols-outlined text-base">assessment</span>
            <span>Laporan SKP</span>
          </button>
        </div>
      </div>
    </div>

    <div id="pane-dashboard" class="space-y-6">

      <!-- 4 Summary KPI Cards (Modern Enterprise Style matching Activity Log) -->
      <div class="grid grid-cols-2 lg:grid-cols-4 gap-2.5 sm:gap-4">

        <!-- Card 1: Target -->
        <div class="p-3.5 sm:p-5 rounded-2xl bg-white border border-slate-200/90 shadow-2xs hover:shadow-xs hover:border-slate-300 transition flex flex-col justify-between group">
          <div class="flex items-center justify-between gap-2 sm:gap-3 mb-1.5 sm:mb-2">
            <span class="text-[10px] sm:text-[11px] font-bold text-slate-400 uppercase tracking-wider leading-tight">Target Bulan Ini</span>
            <div class="w-7 h-7 sm:w-9 sm:h-9 rounded-xl bg-slate-100 text-slate-700 flex items-center justify-center shrink-0 shadow-2xs group-hover:scale-105 transition-transform">
              <span class="material-symbols-outlined text-base sm:text-[18px]">flag</span>
            </div>
          </div>
          <div>
            <div id="cardTargetValue" class="text-xl sm:text-3xl font-black text-slate-900 font-mono tracking-tight">0,00</div>
            <div class="mt-1.5 sm:mt-2">
              <span class="inline-flex items-center gap-1 px-2 sm:px-2.5 py-0.5 rounded-full bg-slate-100 border border-slate-200 text-slate-600 text-[10px] sm:text-[11px] font-bold">
                <span id="cardTargetSubtitle">0 dokter &times; 2,67 SKP</span>
              </span>
            </div>
          </div>
        </div>

        <!-- Card 2: Realisasi -->
        <div class="p-3.5 sm:p-5 rounded-2xl bg-white border border-slate-200/90 shadow-2xs hover:shadow-xs hover:border-slate-300 transition flex flex-col justify-between group">
          <div class="flex items-center justify-between gap-2 sm:gap-3 mb-1.5 sm:mb-2">
            <span class="text-[10px] sm:text-[11px] font-bold text-slate-400 uppercase tracking-wider leading-tight">Realisasi</span>
            <div class="w-7 h-7 sm:w-9 sm:h-9 rounded-xl bg-emerald-50 text-[#16b3ac] border border-emerald-100 flex items-center justify-center shrink-0 shadow-2xs group-hover:scale-105 transition-transform">
              <span class="material-symbols-outlined text-base sm:text-[18px]">trending_up</span>
            </div>
          </div>
          <div>
            <div id="cardRealValue" class="text-xl sm:text-3xl font-black text-emerald-800 font-mono tracking-tight">0,00</div>
            <div class="mt-1.5 sm:mt-2">
              <span class="inline-flex items-center gap-1 px-2 sm:px-2.5 py-0.5 rounded-full bg-emerald-50 border border-emerald-200/80 text-emerald-700 text-[10px] sm:text-[11px] font-bold">
                <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                <span id="cardRealSubtitle">0% dari target</span>
              </span>
            </div>
          </div>
        </div>

        <!-- Card 3: Dokter Capai Target -->
        <div class="p-3.5 sm:p-5 rounded-2xl bg-white border border-slate-200/90 shadow-2xs hover:shadow-xs hover:border-slate-300 transition flex flex-col justify-between group">
          <div class="flex items-center justify-between gap-2 sm:gap-3 mb-1.5 sm:mb-2">
            <span class="text-[10px] sm:text-[11px] font-bold text-slate-400 uppercase tracking-wider leading-tight">Capai Target</span>
            <div class="w-7 h-7 sm:w-9 sm:h-9 rounded-xl bg-sky-50 text-sky-700 border border-sky-100 flex items-center justify-center shrink-0 shadow-2xs group-hover:scale-105 transition-transform">
              <span class="material-symbols-outlined text-base sm:text-[18px]">task_alt</span>
            </div>
          </div>
          <div>
            <div id="cardCompleteValue" class="text-xl sm:text-3xl font-black text-sky-900 font-mono tracking-tight">0 Dokter</div>
            <div class="mt-1.5 sm:mt-2">
              <span class="inline-flex items-center gap-1 px-2 sm:px-2.5 py-0.5 rounded-full bg-sky-50 border border-sky-200/80 text-sky-700 text-[10px] sm:text-[11px] font-bold">
                <span class="w-1.5 h-1.5 rounded-full bg-sky-500"></span>
                <span id="cardCompleteSubtitle">0% dari 0 dokter</span>
              </span>
            </div>
          </div>
        </div>

        <!-- Card 4: Menunggu Validasi -->
        <div class="p-3.5 sm:p-5 rounded-2xl bg-white border border-slate-200/90 shadow-2xs hover:shadow-xs hover:border-slate-300 transition flex flex-col justify-between group">
          <div class="flex items-center justify-between gap-2 sm:gap-3 mb-1.5 sm:mb-2">
            <span class="text-[10px] sm:text-[11px] font-bold text-slate-400 uppercase tracking-wider leading-tight">Menunggu Validasi</span>
            <div class="w-7 h-7 sm:w-9 sm:h-9 rounded-xl bg-amber-50 text-amber-700 border border-amber-100 flex items-center justify-center shrink-0 shadow-2xs group-hover:scale-105 transition-transform">
              <span class="material-symbols-outlined text-base sm:text-[18px]">hourglass_top</span>
            </div>
          </div>
          <div>
            <div id="cardPendingValue" class="text-xl sm:text-3xl font-black text-amber-600 font-mono tracking-tight">0 SKP</div>
            <div class="mt-1.5 sm:mt-2">
              <span class="inline-flex items-center gap-1 px-2 sm:px-2.5 py-0.5 rounded-full bg-amber-50 border border-amber-200/80 text-amber-700 text-[10px] sm:text-[11px] font-bold">
                <span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span>
                <span id="cardPendingSubtitle">0 dokter pending</span>
              </span>
            </div>
          </div>
        </div>

      </div>

          <!-- 4 CHARTS GRID (2x2) - Persis Gambar 2 dengan Layout Lega & Rapih -->
          <div class="grid grid-cols-1 lg:grid-cols-2 gap-5 sm:gap-6">

            <!-- Chart 1 (Top-Left): Target vs Realisasi -->
            <div class="p-4 sm:p-6 rounded-2xl bg-white border border-slate-200/90 shadow-2xs space-y-3">
              <div class="border-b border-slate-100 pb-2">
                <h2 class="text-sm sm:text-base font-extrabold text-slate-900 tracking-tight">Target vs Realisasi</h2>
                <p class="text-xs text-slate-400 font-normal mt-0.5">Total kredit SKP per bulan, Jan - {{ $currentMonthShort ?? 'Des' }} {{ $currentYear ?? 2026 }}.</p>
              </div>
              <div class="h-56 sm:h-72 relative">
                <canvas id="chartMonth"></canvas>
              </div>
            </div>

            <!-- Chart 2 (Top-Right): Target vs Realisasi per Ranah SKP -->
            <div class="p-4 sm:p-6 rounded-2xl bg-white border border-slate-200/90 shadow-2xs space-y-3">
              <div class="flex flex-col xl:flex-row xl:items-center justify-between gap-2.5 border-b border-slate-100 pb-2">
                <div class="min-w-0">
                  <h2 class="text-sm sm:text-base font-extrabold text-slate-900 tracking-tight">Target vs Realisasi per Ranah SKP</h2>
                  <p id="chartTypeSubtitle" class="text-xs text-slate-400 font-normal mt-0.5">Pengabdian 0% &middot; Pelayanan 0% &middot; Pembelajaran 0%</p>
                </div>
                <div class="flex items-center gap-1.5 flex-wrap self-start sm:self-auto shrink-0">
                  <span class="flex items-center gap-1 text-sky-800 font-bold text-[10px] bg-sky-50 px-2 py-0.5 rounded border border-sky-200 whitespace-nowrap">
                    <span class="w-1.5 h-1.5 rounded-full bg-sky-600"></span> Pelayanan
                  </span>
                  <span class="flex items-center gap-1 text-amber-800 font-bold text-[10px] bg-amber-50 px-2 py-0.5 rounded border border-amber-200 whitespace-nowrap">
                    <span class="w-1.5 h-1.5 rounded-full bg-amber-600"></span> Pengabdian
                  </span>
                  <span class="flex items-center gap-1 text-emerald-800 font-bold text-[10px] bg-emerald-50 px-2 py-0.5 rounded border border-emerald-200 whitespace-nowrap">
                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-600"></span> Pembelajaran
                  </span>
                </div>
              </div>
              <div class="h-56 sm:h-72 relative">
                <canvas id="chartTypeHorizontal"></canvas>
              </div>
            </div>

            <!-- Chart 3 (Bottom-Left): Realisasi per Ranah SKP -->
            <div class="p-4 sm:p-6 rounded-2xl bg-white border border-slate-200/90 shadow-2xs space-y-3">
              <div class="border-b border-slate-100 pb-2">
                <h2 class="text-sm sm:text-base font-extrabold text-slate-900 tracking-tight">Realisasi per Ranah SKP</h2>
                <p class="text-xs text-slate-400 font-normal mt-0.5">Proporsi kredit SKP Disahkan pada bulan berjalan.</p>
              </div>
              <div class="h-56 sm:h-72 relative flex items-center justify-center">
                <canvas id="chartDonut"></canvas>
                <div class="absolute inset-0 flex flex-col items-center justify-center pointer-events-none pb-4">
                  <span id="donutCenterValue" class="text-2xl sm:text-3xl font-black text-slate-900 font-mono leading-none">0,0</span>
                  <span class="text-xs text-slate-400 font-semibold mt-1">kredit SKP</span>
                </div>
              </div>
            </div>

            <!-- Chart 4 (Bottom-Right): Ranah SKP berdasarkan Status -->
            <div class="p-4 sm:p-6 rounded-2xl bg-white border border-slate-200/90 shadow-2xs space-y-3">
              <div class="border-b border-slate-100 pb-2">
                <h2 class="text-sm sm:text-base font-extrabold text-slate-900 tracking-tight">Ranah SKP Berdasarkan Status</h2>
                <p class="text-xs text-slate-400 font-normal mt-0.5">Akumulasi kredit kegiatan bulan ini berdasarkan status verifikasi.</p>
              </div>
              <div class="h-56 sm:h-72 relative">
                <canvas id="chartStatusHorizontal"></canvas>
              </div>
            </div>

          </div>

        </div>

      </div>

  <!-- ========================================================================= -->
  <!-- MODAL POPUP 1: PILIHAN BULAN (PERSIS BPJS DI CHAT WHATSAPP)               -->
  <!-- ========================================================================= -->
  <x-drawer-bottom
    id="monthPickerModal"
    heading-tag="h3"
    title="Pilih Bulan Laporan"
    subtitle="Rekapitulasi berkas SKP bulanan"
    icon="calendar_month"
    max-width="max-w-md"
    close-action="toggleMonthPickerModal(false)"
    close-aria-label="Tutup"
  >
        <div class="flex items-center justify-between px-1">
          <span class="text-xs font-bold text-slate-400 uppercase tracking-wider">Tahun Laporan</span>
          <span class="text-xs font-black text-slate-900 bg-white border border-slate-200/80 px-3 py-1 rounded-xl shadow-2xs">Tahun 2026</span>
        </div>

        <!-- 4x3 Grid Bulan (Persis Format BPJS) -->
        <div class="grid grid-cols-4 gap-2.5 text-xs font-bold">
          <button type="button" onclick="selectMonth(0)" id="mbtn-0"
            class="py-3 rounded-2xl bg-white border border-slate-200 hover:border-emerald-600 hover:bg-emerald-50 hover:text-[#16b3ac] shadow-2xs transition cursor-pointer text-center">Jan</button>
          <button type="button" onclick="selectMonth(1)" id="mbtn-1"
            class="py-3 rounded-2xl bg-white border border-slate-200 hover:border-emerald-600 hover:bg-emerald-50 hover:text-[#16b3ac] shadow-2xs transition cursor-pointer text-center">Feb</button>
          <button type="button" onclick="selectMonth(2)" id="mbtn-2"
            class="py-3 rounded-2xl bg-white border border-slate-200 hover:border-emerald-600 hover:bg-emerald-50 hover:text-[#16b3ac] shadow-2xs transition cursor-pointer text-center">Mar</button>
          <button type="button" onclick="selectMonth(3)" id="mbtn-3"
            class="py-3 rounded-2xl bg-white border border-slate-200 hover:border-emerald-600 hover:bg-emerald-50 hover:text-[#16b3ac] shadow-2xs transition cursor-pointer text-center">Apr</button>
          <button type="button" onclick="selectMonth(4)" id="mbtn-4"
            class="py-3 rounded-2xl bg-white border border-slate-200 hover:border-emerald-600 hover:bg-emerald-50 hover:text-[#16b3ac] shadow-2xs transition cursor-pointer text-center">Mei</button>
          <button type="button" onclick="selectMonth(5)" id="mbtn-5"
            class="py-3 rounded-2xl bg-white border border-slate-200 hover:border-emerald-600 hover:bg-emerald-50 hover:text-[#16b3ac] shadow-2xs transition cursor-pointer text-center">Jun</button>
          <button type="button" onclick="selectMonth(6)" id="mbtn-6"
            class="py-3 rounded-2xl bg-white border border-slate-200 hover:border-emerald-600 hover:bg-emerald-50 hover:text-[#16b3ac] shadow-2xs transition cursor-pointer text-center">Jul</button>
          <button type="button" onclick="selectMonth(7)" id="mbtn-7"
            class="py-3 rounded-2xl bg-white border border-slate-200 hover:border-emerald-600 hover:bg-emerald-50 hover:text-[#16b3ac] shadow-2xs transition cursor-pointer text-center">Agu</button>
          <button type="button" onclick="selectMonth(8)" id="mbtn-8"
            class="py-3 rounded-2xl bg-white border border-slate-200 hover:border-emerald-600 hover:bg-emerald-50 hover:text-[#16b3ac] shadow-2xs transition cursor-pointer text-center">Sep</button>
          <button type="button" onclick="selectMonth(9)" id="mbtn-9"
            class="py-3 rounded-2xl bg-white border border-slate-200 hover:border-emerald-600 hover:bg-emerald-50 hover:text-[#16b3ac] shadow-2xs transition cursor-pointer text-center">Okt</button>
          <button type="button" onclick="selectMonth(10)" id="mbtn-10"
            class="py-3 rounded-2xl bg-white border border-slate-200 hover:border-emerald-600 hover:bg-emerald-50 hover:text-[#16b3ac] shadow-2xs transition cursor-pointer text-center">Nov</button>
          <button type="button" onclick="selectMonth(11)" id="mbtn-11"
            class="py-3 rounded-2xl bg-[#16b3ac] text-white font-black shadow-xs transition cursor-pointer text-center">Des</button>
        </div>

        <div class="pt-2 text-[11px] text-slate-500 border-t border-slate-100 flex items-center justify-between">
          <span>Cutoff: Akhir Bulan (23:59 WIB)</span>
          <span class="text-emerald-700 font-bold flex items-center gap-1"><span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>File PDF otomatis tersedia</span>
        </div>
    <x-slot:footer>
      <button type="button" onclick="toggleMonthPickerModal(false)"
        class="px-4 py-2 rounded-xl bg-[#16b3ac] hover:bg-[#129993] text-white text-xs font-extrabold transition cursor-pointer">
        Tutup
      </button>
    </x-slot:footer>
  </x-drawer-bottom>

  <!-- ========================================================================= -->
  <!-- MODAL POPUP 2: ARSIP FLASHBACK DOKUMEN (DIRAPIKAN TOTAL - MAX-W-5XL)      -->
  <!-- ========================================================================= -->
  <x-drawer-bottom
    id="archiveModal"
    heading-tag="h3"
    title="Arsip File Laporan Bulanan (PDF Siap Unduh)"
    subtitle="File tersimpan per bulan untuk kebutuhan flashback & lampiran penagihan invoice"
    icon="folder_zip"
    max-width="max-w-5xl"
    close-action="openArchiveModal(false)"
    close-aria-label="Tutup"
  >
        <!-- Mobile Touch Cards (< md) -->
        <div class="md:hidden space-y-3">
          @forelse($snapshots ?? [] as $s)
            <div class="p-4 rounded-2xl border {{ $loop->first ? 'border-emerald-200 bg-emerald-50/40' : 'border-slate-200 bg-white' }} space-y-2.5 text-xs">
              <div class="flex items-center justify-between gap-2">
                <div class="font-extrabold text-slate-900 flex items-center gap-1.5">
                  @if($loop->first)<span class="w-2 h-2 rounded-full bg-[#16b3ac]"></span>@endif
                  <span>Bulan {{ $s->period_month }}/{{ $s->period_year }} {{ $loop->first ? '(Aktif)' : '' }}</span>
                </div>
                <span class="px-2 py-0.5 rounded-full text-[10px] font-black {{ ($s->is_locked ?? true) ? 'bg-emerald-50 border border-emerald-200/80 text-[#16b3ac]' : 'bg-slate-100 text-slate-700' }}">
                  {{ ($s->is_locked ?? true) ? 'Tersedia (Resmi)' : 'Draft' }}
                </span>
              </div>
              <div class="text-[11px] text-slate-500">
                Cutoff: <strong class="text-slate-700">{{ \Carbon\Carbon::create((int) $s->period_year, (int) $s->period_month, 1)->endOfMonth()->format('d/m/Y') }}</strong>
                &bull; {{ \Carbon\Carbon::parse($s->cutoff_timestamp ?? $s->created_at)->format('d M Y, H:i') }} WIB
              </div>
              <div class="grid grid-cols-2 gap-2 pt-1">
                <button type="button" onclick="printOnePogiMonthlyReportPdf('{{ $s->period_month }}/{{ $s->period_year }}')" class="px-3 py-2 rounded-xl bg-white border border-slate-200 text-slate-700 font-bold text-[11px] inline-flex items-center justify-center gap-1 cursor-pointer">
                  <span class="material-symbols-outlined text-sm text-[#16b3ac]">description</span>
                  <span>Lap. Bulanan</span>
                </button>
                <button type="button" onclick="printOfficialSkpReportPdf('{{ $s->period_month }}/{{ $s->period_year }}')" class="px-3 py-2 rounded-xl bg-[#16b3ac] text-white font-extrabold text-[11px] inline-flex items-center justify-center gap-1 cursor-pointer">
                  <span class="material-symbols-outlined text-sm">assessment</span>
                  <span>Laporan SKP</span>
                </button>
              </div>
            </div>
          @empty
            <div class="py-10 px-4 text-center space-y-2.5">
              <div class="font-bold text-sm text-slate-800">Belum Ada Arsip Snapshot Bulanan</div>
              <p class="text-xs text-slate-500">Arsip dibuat otomatis pada akhir bulan (23:59 WIB).</p>
              <button type="button" onclick="printOnePogiMonthlyReportPdf('{{ ($currentMonthIndex ?? 11) + 1 }}/{{ $currentYear ?? 2026 }}')" class="px-3.5 py-2 rounded-xl bg-emerald-50 text-[#16b3ac] border border-emerald-200 font-bold text-xs inline-flex items-center gap-1.5 cursor-pointer">
                <span class="material-symbols-outlined text-sm">print</span>
                <span>Cetak Pratinjau Bulan Berjalan</span>
              </button>
            </div>
          @endforelse
        </div>

        <div class="hidden md:block overflow-x-auto rounded-2xl border border-slate-200/80 bg-white shadow-2xs">
          <table class="w-full text-left text-xs whitespace-nowrap">
            <thead class="bg-slate-50/80 border-b border-slate-200/80 text-slate-500 font-extrabold uppercase text-[10px]">
              <tr>
                <th class="py-3 px-4 w-44" scope="col">Periode Bulan</th>
                <th class="py-3 px-4 w-36" scope="col">Tanggal Cutoff</th>
                <th class="py-3 px-4 w-48" scope="col">Terakhir Update Admin</th>
                <th class="py-3 px-4 w-36 text-center" scope="col">Status File</th>
                <th class="py-3 px-4 w-72 text-right" scope="col">Aksi Laporan (Pilihan Format)</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
              @forelse($snapshots ?? [] as $s)
                <tr class="{{ $loop->first ? 'bg-emerald-50/40' : 'hover:bg-slate-50/60' }} transition">
                  <td class="py-3.5 px-4 font-bold text-slate-900 flex items-center gap-2">
                    @if($loop->first)<span class="w-2.5 h-2.5 rounded-full bg-[#16b3ac]"></span>@endif
                    Bulan {{ $s->period_month }}/{{ $s->period_year }} {{ $loop->first ? '(Aktif)' : '' }}
                  </td>
                  <td class="py-3.5 px-4 text-slate-600 font-medium">{{ \Carbon\Carbon::create((int) $s->period_year, (int) $s->period_month, 1)->endOfMonth()->format('d/m/Y') }}</td>
                  <td class="py-3.5 px-4 text-slate-600 font-mono">{{ \Carbon\Carbon::parse($s->cutoff_timestamp ?? $s->created_at)->format('d M Y, H:i') }} WIB</td>
                  <td class="py-3.5 px-4 text-center">
                    <span class="px-2.5 py-1 rounded-full text-[10px] font-black {{ ($s->is_locked ?? true) ? 'bg-emerald-50 border border-emerald-200/80 text-[#16b3ac]' : 'bg-slate-100 text-slate-700' }}">
                      {{ ($s->is_locked ?? true) ? 'Tersedia (Resmi)' : 'Draft' }}
                    </span>
                  </td>
                  <td class="py-3.5 px-4 text-right">
                    <div class="inline-flex items-center gap-2">
                      <button type="button" onclick="printOnePogiMonthlyReportPdf('{{ $s->period_month }}/{{ $s->period_year }}')"
                        title="Unduh PDF Resmi Laporan Bulanan ONE POGI (3 Halaman)"
                        class="px-3.5 py-2 rounded-xl bg-white border border-slate-200 hover:bg-slate-50 text-slate-700 font-bold text-xs shadow-2xs transition inline-flex items-center gap-1.5 cursor-pointer">
                        <span class="material-symbols-outlined text-sm text-[#16b3ac]">description</span>
                        <span>Lap. Bulanan</span>
                      </button>
                      <button type="button" onclick="printOfficialSkpReportPdf('{{ $s->period_month }}/{{ $s->period_year }}')"
                        title="Unduh PDF Resmi Laporan SKP (1 Halaman)"
                        class="px-3.5 py-2 rounded-xl bg-[#16b3ac] hover:bg-[#129993] text-white font-extrabold text-xs shadow-xs transition inline-flex items-center gap-1.5 cursor-pointer active:scale-95">
                        <span class="material-symbols-outlined text-sm">assessment</span>
                        <span>Laporan SKP</span>
                      </button>
                    </div>
                  </td>
                </tr>
              @empty
                <tr>
                  <td colspan="5" class="py-14 px-4 text-center">
                    <div class="flex flex-col items-center justify-center gap-2.5 max-w-sm mx-auto">
                      <div class="w-12 h-12 rounded-2xl bg-slate-50 border border-slate-200/80 text-slate-400 flex items-center justify-center shadow-2xs">
                        <span class="material-symbols-outlined text-2xl">folder_off</span>
                      </div>
                      <div class="font-bold text-sm text-slate-800">Belum Ada Arsip Snapshot Bulanan</div>
                      <p class="text-xs text-slate-500 leading-relaxed">
                        Arsip dokumen resmi dibuat otomatis secara permanen pada akhir setiap bulan (23:59 WIB) saat masa cutoff sistem.
                      </p>
                      <button type="button" onclick="printOnePogiMonthlyReportPdf('{{ ($currentMonthIndex ?? 11) + 1 }}/{{ $currentYear ?? 2026 }}')" class="mt-1 px-3.5 py-1.5 rounded-xl bg-emerald-50 hover:bg-emerald-100 text-[#16b3ac] border border-emerald-200 font-bold text-xs transition inline-flex items-center gap-1.5 shadow-2xs cursor-pointer">
                        <span class="material-symbols-outlined text-sm">print</span>
                        <span>Cetak Pratinjau Rekap Bulan Berjalan</span>
                      </button>
                    </div>
                  </td>
                </tr>
              @endforelse
            </tbody>
          </table>
        </div>
    <x-slot:footer>
      <div class="flex items-center gap-1.5 text-xs text-slate-500">
        <span class="material-symbols-outlined text-sm text-[#16b3ac]">verified</span>
        <span>Sistem Penyimpanan Terpadu PP POGI &bull; Cutoff Akhir Bulan</span>
      </div>
      <button type="button" onclick="openArchiveModal(false)"
        class="px-4 py-2 rounded-xl bg-[#16b3ac] hover:bg-[#129993] text-white text-xs font-extrabold transition cursor-pointer">
        Tutup
      </button>
    </x-slot:footer>
  </x-drawer-bottom>


  <!-- jsPDF & AutoTable for Client-Side Dynamic PDF Generation -->
  <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js" integrity="sha384-JcnsjUPPylna1s1fvi1u12X5qjY5OL56iySh75FdtrwhO/SWXgMjoVqcKyIIWOLk" crossorigin="anonymous" onerror="var s=document.createElement('script');s.src='{{ \App\Support\AssetUrl::versioned('js/vendor/jspdf.umd.min.js') }}';document.head.appendChild(s);"></script>
  <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf-autotable/3.8.2/jspdf.plugin.autotable.min.js" integrity="sha384-fCAW/rDWORTbQXSiB7mOg0QtQ5c+r0f544y6XoKjuVva0nMBlCpNUjiFeG5iMdS3" crossorigin="anonymous" onerror="var s=document.createElement('script');s.src='{{ \App\Support\AssetUrl::versioned('js/vendor/jspdf.plugin.autotable.min.js') }}';document.head.appendChild(s);"></script>

  @php
    $reportsAuthUserPayload = [
      'id'     => Auth::id() ?? 'auth-user',
      'name'   => Auth::user()?->full_name ?? Auth::user()?->name,
      'email'  => Auth::user()?->email ?? '',
      'role'   => Auth::user()?->role ?? 'ADMIN_PUSAT',
      'branch' => Auth::user()?->branch ?? 'Pusat',
    ];
  @endphp
  <script>
    window.AUTH_USER = @json($reportsAuthUserPayload);
  </script>
  <x-drawer-bottom
    id="reportsMobileActionsDrawer"
    heading-tag="h3"
    title="Opsi Laporan SKP"
    subtitle="Arsip bulanan & cetak laporan resmi"
    icon="more_vert"
    max-width="max-w-md"
    close-action="document.getElementById('reportsMobileActionsDrawer')?.classList.add('hidden')"
    close-aria-label="Tutup Opsi"
    body-class="p-4 space-y-2.5"
  >
    <button type="button" onclick="document.getElementById('reportsMobileActionsDrawer')?.classList.add('hidden'); openArchiveModal(true)"
      class="w-full p-3.5 rounded-2xl bg-white border border-slate-200/90 hover:border-[#16b3ac] hover:bg-emerald-50/40 transition flex items-center gap-3.5 text-left cursor-pointer active:scale-[0.99]">
      <div class="w-10 h-10 rounded-xl bg-amber-50 border border-amber-200/70 text-amber-600 flex items-center justify-center shrink-0">
        <span class="material-symbols-outlined text-xl" aria-hidden="true">folder_zip</span>
      </div>
      <div class="min-w-0 flex-1">
        <div class="text-sm font-extrabold text-slate-900">Arsip Laporan Bulanan</div>
        <div class="text-[11px] text-slate-500 mt-0.5">Lihat &amp; unduh riwayat arsip laporan per bulan</div>
      </div>
      <span class="material-symbols-outlined text-slate-400 text-lg shrink-0" aria-hidden="true">chevron_right</span>
    </button>
    <button type="button" onclick="document.getElementById('reportsMobileActionsDrawer')?.classList.add('hidden'); downloadCurrentMonthSkpReport()"
      class="w-full p-3.5 rounded-2xl bg-white border border-slate-200/90 hover:border-[#16b3ac] hover:bg-emerald-50/40 transition flex items-center gap-3.5 text-left cursor-pointer active:scale-[0.99]">
      <div class="w-10 h-10 rounded-xl bg-teal-50 border border-teal-200/70 text-[#0f766e] flex items-center justify-center shrink-0">
        <span class="material-symbols-outlined text-xl" aria-hidden="true">assessment</span>
      </div>
      <div class="min-w-0 flex-1">
        <div class="text-sm font-extrabold text-slate-900">Unduh Laporan SKP (PDF)</div>
        <div class="text-[11px] text-slate-500 mt-0.5">Ekspor dokumen resmi PDF laporan bulan aktif</div>
      </div>
      <span class="material-symbols-outlined text-slate-400 text-lg shrink-0" aria-hidden="true">chevron_right</span>
    </button>
  </x-drawer-bottom>

  <script src="{{ \App\Support\AssetUrl::versioned('js/pdf_exporter.js') }}"></script>
  <script>
    let chartMonthInstance = null;
    let chartTypeInstance = null;
    let chartDonutInstance = null;
    let chartStatusInstance = null;

    const LIVE_MONTHLY_DATA = @json($monthlyData ?? []);
    const LIVE_REPORT_PDF_CONTEXT = @json($pdfContext ?? []);
    window.LIVE_MONTHLY_DATA = LIVE_MONTHLY_DATA;
    window.LIVE_REPORT_PDF_CONTEXT = LIVE_REPORT_PDF_CONTEXT;
    const monthlyData = Array.isArray(LIVE_MONTHLY_DATA) ? LIVE_MONTHLY_DATA : [];

    let currentSelectedMonthIndex = {{ (int) ($currentMonthIndex ?? 11) }};
    window.__POGI_REPORTS_CONFIG__ = { currentMonthName: @json($currentMonthName ?? 'Desember 2026') };
  </script>
  <script src="{{ \App\Support\AssetUrl::versioned('js/pages/reports.min.js') }}"></script>
@endsection
