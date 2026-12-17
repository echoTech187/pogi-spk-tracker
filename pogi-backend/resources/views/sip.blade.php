@extends('layouts.app')

@section('title', 'POGI SKP Tracker - Dashboard Pengurusan & Pemantauan SIP')

@section('content')
@php
  $sipAppsJson = $applications ?? [];
  $priorityDocsJson = $priorityDoctors ?? [];
  $doctorOptionsJson = $doctorOptions ?? [];
  $stageMetaJson = $allStageMeta ?? ($stageMeta ?? []);
@endphp

<div class="space-y-5 sm:space-y-6 pb-20 sm:pb-0">

  <!-- Executive Header -->
  <div class="flex flex-col md:flex-row md:items-center justify-between gap-3 sm:gap-4 pb-1">
    <div class="space-y-1 min-w-0">
      <h1 class="text-lg sm:text-2xl font-black text-slate-900 tracking-tight leading-snug">
        Dashboard Pengurusan &amp; Pemantauan SIP
      </h1>
      <p class="hidden sm:block text-xs text-slate-500 max-w-3xl leading-relaxed">
        Pemantauan masa berlaku Surat Izin Praktik (SIP) dokter Sp.OG serta alur pengurusan resmi:
        <span class="font-bold text-slate-700">Pengajuan</span> &rarr;
        <span class="font-bold text-slate-700">Cek Kecukupan 160 SKP &amp; Berkas</span> &rarr;
        <span class="font-bold text-slate-700">Surat Rekomendasi POGI</span> &rarr;
        <span class="font-bold text-slate-700">Proses Dinkes/PTSP</span> &rarr;
        <span class="font-bold text-[#16b3ac]">SIP Terbit</span>.
      </p>
    </div>

    <div class="hidden sm:flex items-center gap-2.5 shrink-0 flex-wrap">
      @rbac('btn.sip.export')
      <button type="button" data-rbac="btn.sip.export" onclick="exportSipPdf()" class="px-3.5 py-2 rounded-xl bg-white border border-slate-200 hover:bg-slate-50 text-slate-700 text-xs font-bold shadow-2xs transition inline-flex items-center gap-1.5 cursor-pointer">
        <span class="material-symbols-outlined text-base text-[#16b3ac]">picture_as_pdf</span>
        <span>Unduh Rekap SIP</span>
      </button>
      @endrbac
      @if($canCreateSip ?? false)
        <button type="button" data-rbac="btn.sip.create" onclick="openCreateSipModal()" class="px-4 py-2 rounded-xl bg-[#16b3ac] hover:bg-[#129993] text-white text-xs font-extrabold shadow-xs transition inline-flex items-center gap-1.5 cursor-pointer active:scale-95">
          <span class="material-symbols-outlined text-base">add_circle</span>
          <span>Ajukan Pengurusan SIP</span>
        </button>
      @else
        <span class="px-3.5 py-2 rounded-xl bg-slate-50 border border-slate-200 text-slate-600 text-xs font-bold inline-flex items-center gap-1.5 shadow-2xs">
          <span class="material-symbols-outlined text-base text-slate-500">visibility</span>
          <span>Mode Hanya-Lihat</span>
        </span>
      @endif
    </div>
  </div>

  <!-- 4 Summary KPI Cards -->
  <div class="grid grid-cols-2 lg:grid-cols-4 gap-2.5 sm:gap-4">
    <div class="glass-kpi-sky p-3.5 sm:p-5 rounded-2xl bg-white border border-slate-200/90 shadow-2xs flex flex-col justify-between">
      <div class="flex items-center justify-between gap-2 mb-2">
        <span class="text-[10px] sm:text-[11px] font-bold text-sky-900 uppercase tracking-wider leading-tight">Total Dokter</span>
        <div class="w-7 h-7 sm:w-9 sm:h-9 rounded-xl bg-white/75 text-sky-700 border border-sky-200/80 flex items-center justify-center shrink-0">
          <span class="material-symbols-outlined text-base sm:text-[18px]">badge</span>
        </div>
      </div>
      <div>
        <div class="text-xl sm:text-3xl font-black text-slate-900 font-mono tracking-tight">{{ $metrics['total_doctors'] ?? 0 }}</div>
        <div class="mt-2">
          <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-slate-100 border border-slate-200 text-slate-600 text-[10px] sm:text-[11px] font-bold whitespace-nowrap">
            {{ $metrics['sip_terbit'] ?? 0 }} SIP Terbit
          </span>
        </div>
      </div>
    </div>

    <div class="glass-kpi-emerald p-3.5 sm:p-5 rounded-2xl bg-white border border-slate-200/90 shadow-2xs flex flex-col justify-between">
      <div class="flex items-center justify-between gap-2 mb-2">
        <span class="text-[10px] sm:text-[11px] font-bold text-emerald-900 uppercase tracking-wider leading-tight">SIP Aktif (&gt;6 Bln)</span>
        <div class="w-7 h-7 sm:w-9 sm:h-9 rounded-xl bg-white/75 text-[#0f766e] border border-emerald-200/80 flex items-center justify-center shrink-0">
          <span class="material-symbols-outlined text-base sm:text-[18px]">verified_user</span>
        </div>
      </div>
      <div>
        <div class="text-xl sm:text-3xl font-black text-emerald-800 font-mono tracking-tight">{{ $metrics['sip_aktif'] ?? 0 }}</div>
        <div class="mt-2">
          <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-emerald-50 border border-emerald-200/80 text-emerald-700 text-[10px] sm:text-[11px] font-bold whitespace-nowrap">
            <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 shrink-0"></span>
            Masa Berlaku Aman
          </span>
        </div>
      </div>
    </div>

    <div class="glass-kpi-amber p-3.5 sm:p-5 rounded-2xl bg-white border border-slate-200/90 shadow-2xs flex flex-col justify-between">
      <div class="flex items-center justify-between gap-2 mb-2">
        <span class="text-[10px] sm:text-[11px] font-bold text-amber-900 uppercase tracking-wider leading-tight">Akan Habis (&le;6 Bln)</span>
        <div class="w-7 h-7 sm:w-9 sm:h-9 rounded-xl bg-white/75 text-amber-700 border border-amber-200/80 flex items-center justify-center shrink-0">
          <span class="material-symbols-outlined text-base sm:text-[18px]">schedule</span>
        </div>
      </div>
      <div>
        <div class="text-xl sm:text-3xl font-black text-amber-700 font-mono tracking-tight">{{ $metrics['sip_akan_habis'] ?? 0 }}</div>
        <div class="mt-2">
          <button type="button" onclick="switchSipTab('priority')" class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-amber-50 border border-amber-200/80 text-amber-800 text-[10px] sm:text-[11px] font-bold hover:bg-amber-100 transition cursor-pointer whitespace-nowrap">
            Perlu Perpanjang &rarr;
          </button>
        </div>
      </div>
    </div>

    <div class="glass-kpi-rose p-3.5 sm:p-5 rounded-2xl bg-white border border-slate-200/90 shadow-2xs flex flex-col justify-between">
      <div class="flex items-center justify-between gap-2 mb-2">
        <span class="text-[10px] sm:text-[11px] font-bold text-rose-900 uppercase tracking-wider leading-tight">Expired / Proses</span>
        <div class="w-7 h-7 sm:w-9 sm:h-9 rounded-xl bg-white/75 text-rose-700 border border-rose-200/80 flex items-center justify-center shrink-0">
          <span class="material-symbols-outlined text-base sm:text-[18px]">pending_actions</span>
        </div>
      </div>
      <div>
        <div class="text-xl sm:text-3xl font-black text-rose-700 font-mono tracking-tight">
          {{ $metrics['sip_expired'] ?? 0 }} <span class="text-sm sm:text-base font-bold text-slate-400">/ {{ $metrics['in_progress'] ?? 0 }}</span>
        </div>
        <div class="mt-2">
          <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-rose-50 border border-rose-200/80 text-rose-700 text-[10px] sm:text-[11px] font-bold whitespace-nowrap">
            {{ $metrics['sip_expired'] ?? 0 }} Exp &bull; {{ $metrics['in_progress'] ?? 0 }} Proses
          </span>
        </div>
      </div>
    </div>
  </div>

  <!-- 5-Stage Official Workflow Pipeline -->
  <div class="bg-white rounded-2xl border border-slate-200/90 p-4 sm:p-5 shadow-2xs space-y-3">
    <div class="flex items-center justify-between flex-wrap gap-2">
      <div>
        <h2 class="text-sm font-black text-slate-900">Alur Standar Pengurusan SIP Anggota POGI</h2>
        <p class="text-[11px] text-slate-500">Klik kartu tahap untuk menyaring daftar permohonan secara langsung</p>
      </div>
      <button type="button" onclick="filterByStage('ALL')" id="stageResetBtn" class="px-3 py-1.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-[11px] font-bold transition cursor-pointer">
        Tampilkan Semua Tahap ({{ $metrics['total_applications'] ?? 0 }})
      </button>
    </div>

    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-2.5 sm:gap-3">
      @foreach($stageMeta as $key => $meta)
        <button type="button" onclick="filterByStage('{{ $key }}')" data-stage-card="{{ $key }}"
          class="stage-pipeline-card {{ $loop->last ? 'col-span-2 sm:col-span-1' : '' }} text-left p-3 sm:p-3.5 rounded-2xl border border-slate-200 bg-slate-50/70 hover:bg-emerald-50/40 hover:border-[#16b3ac] transition flex flex-col justify-between gap-2 cursor-pointer">
          <div class="flex items-center justify-between gap-2">
            <span class="inline-flex items-center justify-center w-6 h-6 rounded-lg bg-white border border-slate-200 text-[11px] font-black text-slate-700 font-mono">
              {{ $meta['step'] }}
            </span>
            <span class="text-xl font-black font-mono text-slate-900">{{ $stageCounts[$key] ?? 0 }}</span>
          </div>
          <div>
            <div class="text-xs font-extrabold text-slate-900">{{ $meta['short'] }}</div>
            <div class="text-[10px] text-slate-500 leading-snug mt-0.5">{{ $meta['desc'] }}</div>
          </div>
        </button>
      @endforeach
    </div>
  </div>

  <!-- Main Workspace Card with Tabs -->
  <div class="bg-white rounded-2xl border border-slate-200/90 shadow-2xs overflow-hidden">
    <!-- Minimalist Underline Tabs Header (matching doctor-detail) -->
    <div class="px-4 sm:px-6 pt-3 border-b border-slate-200/80">
      <div class="grid grid-cols-2 sm:inline-flex items-center gap-1 sm:gap-4 text-[11px] sm:text-xs font-bold w-full sm:w-auto -mb-px">
        <button type="button" id="tabBtnApps" onclick="switchSipTab('applications')" class="px-2 sm:px-3 py-2.5 border-b-2 border-[#16b3ac] text-[#0f766e] transition flex flex-col sm:flex-row items-center justify-center gap-0.5 sm:gap-1.5 cursor-pointer font-extrabold">
          <span class="relative inline-flex items-center justify-center sm:contents">
            <span class="material-symbols-outlined text-lg sm:text-sm shrink-0">assignment</span>
            <span class="absolute -top-1.5 -right-2.5 sm:static sm:order-last min-w-[16px] h-4 px-1 inline-flex items-center justify-center rounded-full text-[9px] sm:text-[10px] bg-emerald-100 text-[#0f766e] ring-2 ring-white sm:ring-0 font-black shrink-0">{{ $metrics['total_applications'] ?? 0 }}</span>
          </span>
          <span class="whitespace-nowrap"><span class="sm:hidden">Antrean</span><span class="hidden sm:inline">Antrean Pengurusan SIP</span></span>
        </button>
        <button type="button" id="tabBtnPriority" onclick="switchSipTab('priority')" class="px-2 sm:px-3 py-2.5 border-b-2 border-transparent text-slate-500 hover:text-slate-800 transition flex flex-col sm:flex-row items-center justify-center gap-0.5 sm:gap-1.5 cursor-pointer font-semibold">
          <span class="relative inline-flex items-center justify-center sm:contents">
            <span class="material-symbols-outlined text-lg sm:text-sm shrink-0">warning</span>
            <span class="absolute -top-1.5 -right-2.5 sm:static sm:order-last min-w-[16px] h-4 px-1 inline-flex items-center justify-center rounded-full text-[9px] sm:text-[10px] bg-amber-100 text-amber-800 ring-2 ring-white sm:ring-0 font-black shrink-0">{{ count($priorityDoctors ?? []) }}</span>
          </span>
          <span class="whitespace-nowrap"><span class="sm:hidden">Monitoring</span><span class="hidden sm:inline">Monitoring SIP &le; 6 Bln / Expired</span></span>
        </button>
      </div>
    </div>

    <!-- TAB 1: APPLICATIONS PIPELINE -->
    <div id="sipTabApplications" class="p-4 sm:p-6 space-y-4">
      <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 text-xs">
        <div>
          <label for="sipSearchInput" class="block font-bold text-slate-700 mb-1">Cari Dokter / Kode / No. Rekomendasi</label>
          <div class="flex items-center gap-1.5">
            <div class="relative flex-1 min-w-0">
              <span class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 z-10 text-slate-400 text-[15px] pointer-events-none">search</span>
              <input id="sipSearchInput" type="text" oninput="renderSipTable()" placeholder="Nama dokter, kode SIP, cabang..." class="w-full h-[38px] pl-9 pr-3 bg-slate-50 border border-slate-200 rounded-xl text-xs focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#16b3ac]" />
            </div>
            <div class="sm:hidden flex items-center gap-0.5 shrink-0">
              <button type="button" onclick="openMobileFilterDrawer('sipFilterDrawer')" aria-label="Buka Filter Pengurusan SIP" title="Filter"
                class="pogi-ghost-btn w-9 h-[38px] rounded-xl text-slate-700 inline-flex items-center justify-center shrink-0 cursor-pointer">
                <span class="material-symbols-outlined text-[19px] text-[#16b3ac]" aria-hidden="true">tune</span>
              </button>
              @rbac('btn.sip.export')
              <button type="button" data-rbac="btn.sip.export" onclick="document.getElementById('sipMobileActionsDrawer')?.classList.remove('hidden')" aria-label="Opsi Pengurusan SIP" title="Opsi Lainnya"
                class="pogi-ghost-btn w-9 h-[38px] rounded-xl text-slate-700 inline-flex items-center justify-center shrink-0 cursor-pointer">
                <span class="material-symbols-outlined text-[19px]" aria-hidden="true">more_vert</span>
              </button>
              @endrbac
            </div>
          </div>
        </div>
        <div id="sipFilterDrawer" data-mobile-filter-drawer="Filter Pengurusan SIP" class="hidden sm:contents">
          <div>
            <label for="sipStageFilter" class="block font-bold text-slate-700 mb-1">Tahap Pengurusan</label>
            <select id="sipStageFilter" onchange="renderSipTable()" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs font-semibold focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#16b3ac]">
              <option value="ALL">Semua Tahap</option>
              @foreach(($allStageMeta ?? $stageMeta) as $key => $meta)
                <option value="{{ $key }}">{{ $meta['label'] }}</option>
              @endforeach
            </select>
          </div>
          <div>
            <label for="sipTypeFilter" class="block font-bold text-slate-700 mb-1">Jenis Permohonan</label>
            <select id="sipTypeFilter" onchange="renderSipTable()" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs font-semibold focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#16b3ac]">
              <option value="ALL">Semua Jenis</option>
              <option value="PERPANJANGAN">Perpanjangan SIP</option>
              <option value="BARU">Penerbitan SIP Baru</option>
              <option value="MUTASI_TEMPAT">Mutasi / Pindah Praktik</option>
            </select>
          </div>
          <div>
            <label for="sipBranchFilter" class="block font-bold text-slate-700 mb-1">Cabang POGI</label>
            <select id="sipBranchFilter" onchange="renderSipTable()" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs font-semibold focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#16b3ac]">
              <option value="ALL">Semua Cabang</option>
              @foreach($branches ?? [] as $br)
                @php
                  $brId = is_object($br) ? $br->id : (is_array($br) ? ($br['id'] ?? $br) : $br);
                  $brName = is_object($br) ? $br->branch_name : (is_array($br) ? ($br['branch_name'] ?? $br) : $br);
                @endphp
                <option value="{{ $brId }}">{{ $brName }}</option>
              @endforeach
            </select>
          </div>
        </div>
      </div>

      <div id="sipMobileCards" class="md:hidden space-y-3"></div>

      <div class="hidden md:block overflow-x-auto rounded-2xl border border-slate-200/80">
        <table class="w-full text-left text-xs">
          <thead class="bg-slate-50/90 border-b border-slate-200/80 text-[10px] font-extrabold uppercase text-slate-500">
            <tr>
              <th class="py-3 px-4" scope="col">Permohonan</th>
              <th class="py-3 px-4" scope="col">Dokter &amp; Cabang / Faskes</th>
              <th class="py-3 px-4" scope="col">Kesiapan 160 SKP</th>
              <th class="py-3 px-4" scope="col">Tahap Saat Ini</th>
              <th class="py-3 px-4" scope="col">Dokumen &amp; Nomor Resmi</th>
              <th class="py-3 px-4 text-right" scope="col">Aksi</th>
            </tr>
          </thead>
          <tbody id="sipTableBody" class="divide-y divide-slate-100 bg-white"></tbody>
        </table>
      </div>
    </div>

    <!-- TAB 2: PRIORITY DOCTORS -->
    <div id="sipTabPriority" class="p-4 sm:p-6 space-y-4 hidden">
      <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <p class="text-xs text-slate-600">
          Daftar dokter dengan masa berlaku SIP <strong>kedaluwarsa</strong>, <strong>belum terdata</strong>, atau <strong>berakhir dalam &le; 6 bulan ke depan</strong> agar segera ditindaklanjuti.
        </p>
        <input id="prioritySearchInput" type="text" oninput="renderPriorityTable()" placeholder="Cari nama dokter atau cabang..." class="w-full sm:w-64 px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#16b3ac]" />
      </div>

      <div id="priorityMobileCards" class="md:hidden space-y-3"></div>

      <div class="hidden md:block overflow-x-auto rounded-2xl border border-slate-200/80">
        <table class="w-full text-left text-xs">
          <thead class="bg-slate-50/90 border-b border-slate-200/80 text-[10px] font-extrabold uppercase text-slate-500">
            <tr>
              <th class="py-3 px-4" scope="col">Dokter Sp.OG</th>
              <th class="py-3 px-4" scope="col">Cabang &amp; Faskes Utama</th>
              <th class="py-3 px-4" scope="col">Nomor SIP Terakhir</th>
              <th class="py-3 px-4" scope="col">Masa Berlaku</th>
              <th class="py-3 px-4" scope="col">Status SKP</th>
              <th class="py-3 px-4 text-right" scope="col">Tindak Lanjut</th>
            </tr>
          </thead>
          <tbody id="priorityTableBody" class="divide-y divide-slate-100 bg-white"></tbody>
        </table>
      </div>
    </div>
  </div>

</div>

<!-- MODAL 1: AJUKAN PENGURUSAN SIP -->
<x-drawer-bottom
  id="createSipModal"
  heading-tag="h3"
  title="Ajukan Pengurusan SIP Baru / Perpanjangan"
  subtitle="Permohonan tercatat langsung ke database & audit trail POGI"
  icon="verified_user"
  max-width="max-w-lg"
  close-action="closeCreateSipModal()"
  close-aria-label="Tutup"
  form-id="createSipForm"
  form-onsubmit="submitCreateSip(event)"
  body-class="text-xs space-y-4"
>
      <div>
        <label for="createSipDoctorId" class="block font-bold text-slate-700 mb-1">Pilih Dokter Anggota POGI</label>
        <select id="createSipDoctorId" onchange="onCreateDoctorChange()" required class="w-full px-3 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs font-semibold focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#16b3ac]">
          <option value="">-- Pilih Dokter --</option>
          @foreach($doctorOptions ?? [] as $opt)
            <option value="{{ $opt['id'] }}" data-facility="{{ $opt['institution'] }}" data-skp="{{ $opt['total_skp'] }}" data-status="{{ $opt['skp_status'] }}">
              {{ $opt['name'] }} ({{ $opt['branch'] }} &bull; SKP: {{ number_format($opt['total_skp'], 1) }})
            </option>
          @endforeach
        </select>
        <div id="createSipSkpHint" class="text-[11px] text-slate-500 mt-1"></div>
      </div>

      <div>
        <label for="createSipTargetSip" class="block font-bold text-slate-700 mb-1">Target Slot SIP Praktik (PP 28/2024)</label>
        <select id="createSipTargetSip" onchange="onCreateTargetSipChange()" class="w-full px-3 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs font-semibold focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#16b3ac]">
          <option value="PRIMARY">SIP Utama (Faskes Utama Dokter)</option>
          <option value="NEW_ADDITIONAL">+ SIP Praktik Tambahan Baru (SIP-2 / SIP-3)</option>
        </select>
        <p class="text-[10px] text-slate-400 mt-1">Pilih SIP spesifik yang diperpanjang/dimutasi agar nomor SIP tambahan &amp; siklus 5 tahun tidak saling tertimpa.</p>
      </div>

      <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
        <div>
          <label for="createSipType" class="block font-bold text-slate-700 mb-1">Jenis Pengurusan</label>
          <select id="createSipType" required class="w-full px-3 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs font-semibold focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#16b3ac]">
            <option value="PERPANJANGAN">Perpanjangan SIP</option>
            <option value="BARU">Penerbitan SIP Baru</option>
            <option value="MUTASI_TEMPAT">Mutasi / Pindah Tempat Praktik</option>
          </select>
        </div>
        <div>
          <label for="createSipFacility" class="block font-bold text-slate-700 mb-1">Faskes / RS Tujuan Praktik</label>
          <select id="createSipInstitutionId" onchange="onCreateInstitutionSelectChange()" aria-label="Pilih RS terdaftar" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs font-semibold focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#16b3ac] mb-1.5">
            <option value="">-- Gunakan RS Utama / Isi Manual --</option>
            @foreach($institutionsList ?? [] as $instOpt)
              <option value="{{ $instOpt->id }}" data-name="{{ $instOpt->name }}">{{ $instOpt->name }}{{ !empty($instOpt->city) ? ' (' . $instOpt->city . ')' : '' }}</option>
            @endforeach
          </select>
          <input id="createSipFacility" type="text" maxlength="180" placeholder="Nama RS / Klinik" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#16b3ac]" />
        </div>
      </div>

      <div>
        <label for="createSipNotes" class="block font-bold text-slate-700 mb-1">Catatan Awal Berkas / Kendala</label>
        <textarea id="createSipNotes" rows="3" placeholder="Contoh: STR seumur hidup sudah terlampir, menunggu verifikasi rekomendasi cabang..." class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#16b3ac]"></textarea>
      </div>

  <x-slot:footer>
    <button type="button" onclick="closeCreateSipModal()" class="px-4 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-xs cursor-pointer">Batal</button>
    <button type="submit" id="createSipSubmitBtn" class="px-4 py-2 rounded-xl bg-[#16b3ac] hover:bg-[#129993] text-white font-extrabold text-xs shadow-xs cursor-pointer">Simpan Pengajuan</button>
  </x-slot:footer>
</x-drawer-bottom>

<!-- MODAL 2: PROSES & PERBARUI TAHAP SIP -->
<x-drawer-bottom
  id="advanceSipModal"
  heading-tag="h3"
  title-id="advanceModalTitle"
  subtitle-id="advanceModalSubtitle"
  title="Perbarui Tahap Pengurusan SIP"
  subtitle="Kode & Dokter"
  icon="fact_check"
  max-width="max-w-xl"
  close-action="closeAdvanceSipModal()"
  close-aria-label="Tutup"
  form-id="advanceSipForm"
  form-onsubmit="submitAdvanceSip(event)"
  body-class="text-xs space-y-4"
>
      <input type="hidden" id="advAppId" />

      <div>
        <label for="advStage" class="block font-bold text-slate-700 mb-1">Tahap Alur Pengurusan SIP</label>
        <select id="advStage" onchange="toggleStageFields()" required class="w-full px-3 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs font-bold focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#16b3ac]">
          @foreach(($allStageMeta ?? $stageMeta) as $key => $meta)
            <option value="{{ $key }}">{{ $meta['label'] }}</option>
          @endforeach
        </select>
      </div>

      <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 p-3 rounded-2xl bg-slate-50 border border-slate-200/80">
        <label class="flex items-center gap-2 cursor-pointer">
          <input id="advSkpVerified" type="checkbox" class="rounded border-slate-300 text-[#16b3ac] focus:ring-[#16b3ac]" />
          <span class="font-bold text-slate-700">Kecukupan 160 SKP Memenuhi</span>
        </label>
        <label class="flex items-center gap-2 cursor-pointer">
          <input id="advDocsComplete" type="checkbox" class="rounded border-slate-300 text-[#16b3ac] focus:ring-[#16b3ac]" />
          <span class="font-bold text-slate-700">Berkas STR &amp; Praktik Lengkap</span>
        </label>
      </div>

      <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
        <div>
          <label for="advRecNumber" class="block font-bold text-slate-700 mb-1">No. Surat Rekomendasi POGI</label>
          <input id="advRecNumber" type="text" placeholder="Otomatis jika dikosongkan" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs font-mono focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#16b3ac]" />
        </div>
        <div>
          <label for="advDinkesNumber" class="block font-bold text-slate-700 mb-1">No. Berkas Dinkes / PTSP</label>
          <input id="advDinkesNumber" type="text" placeholder="Opsional saat proses PTSP" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs font-mono focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#16b3ac]" />
        </div>
      </div>

      <div id="advIssuedFields" class="space-y-3 p-3.5 rounded-2xl bg-emerald-50/60 border border-emerald-200/80 hidden">
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
          <div>
            <label for="advIssuedSipNumber" class="block font-bold text-emerald-900 mb-1">Nomor SIP Resmi Terbit <span class="text-rose-600">*</span></label>
            <input id="advIssuedSipNumber" type="text" placeholder="Contoh: 503/SIP.SpOG/2026/001" class="w-full px-3 py-2 bg-white border border-emerald-200 rounded-xl text-xs font-mono focus:outline-none focus:ring-2 focus:ring-[#16b3ac]" />
          </div>
          <div>
            <label for="advIssuedSipExpiry" class="block font-bold text-emerald-900 mb-1">Berlaku Sampai Tanggal <span class="text-rose-600">*</span></label>
            <input id="advIssuedSipExpiry" type="date" class="w-full px-3 py-2 bg-white border border-emerald-200 rounded-xl text-xs font-mono focus:outline-none focus:ring-2 focus:ring-[#16b3ac]" />
          </div>
        </div>
        <label id="advRolloverWrap" class="flex items-center gap-2 cursor-pointer text-[11px] text-emerald-950 font-semibold">
          <input id="advStartNewCycle" type="checkbox" checked class="rounded border-emerald-300 text-[#16b3ac] focus:ring-[#16b3ac]" />
          <span>Otomatis buka siklus 5 tahun SKP baru (reset target Tahun ke-1) saat Perpanjangan SIP terbit</span>
        </label>
      </div>

      <div>
        <label for="advNotes" class="block font-bold text-slate-700 mb-1">Catatan Verifikator / Progress</label>
        <textarea id="advNotes" rows="3" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#16b3ac]"></textarea>
      </div>

  <x-slot:footer>
    <button type="button" onclick="closeAdvanceSipModal()" class="px-4 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-xs cursor-pointer">Batal</button>
    <button type="submit" id="advSubmitBtn" class="px-4 py-2 rounded-xl bg-[#16b3ac] hover:bg-[#129993] text-white font-extrabold text-xs shadow-xs cursor-pointer">Simpan Pembaruan</button>
  </x-slot:footer>
</x-drawer-bottom>

@if($canCreateSip ?? false)
  <button type="button" id="sipMobileFab" data-rbac="btn.sip.create" onclick="openCreateSipModal()" aria-label="Ajukan Pengurusan SIP"
    class="sm:hidden fixed bottom-5 right-4 z-40 w-12 h-12 rounded-full bg-[#16b3ac] hover:bg-[#129993] text-white shadow-lg shadow-[#16b3ac]/35 inline-flex items-center justify-center transition active:scale-95 cursor-pointer print:hidden">
    <span class="material-symbols-outlined text-xl" aria-hidden="true">add_circle</span>
    <span class="sr-only">Ajukan Pengurusan SIP</span>
  </button>
@endif

<x-drawer-bottom
  id="sipMobileActionsDrawer"
  heading-tag="h3"
  title="Opsi Pengurusan SIP"
  subtitle="Ekspor dokumen rekapitulasi SIP"
  icon="more_vert"
  max-width="max-w-md"
  close-action="document.getElementById('sipMobileActionsDrawer')?.classList.add('hidden')"
  close-aria-label="Tutup Opsi"
  body-class="p-4 space-y-2.5"
>
  @rbac('btn.sip.export')
  <button type="button" data-rbac="btn.sip.export" onclick="document.getElementById('sipMobileActionsDrawer')?.classList.add('hidden'); exportSipPdf()"
    class="w-full p-3.5 rounded-2xl bg-white border border-slate-200/90 hover:border-[#16b3ac] hover:bg-emerald-50/40 transition flex items-center gap-3.5 text-left cursor-pointer active:scale-[0.99]">
    <div class="w-10 h-10 rounded-xl bg-teal-50 border border-teal-200/70 text-[#0f766e] flex items-center justify-center shrink-0">
      <span class="material-symbols-outlined text-xl" aria-hidden="true">picture_as_pdf</span>
    </div>
    <div class="min-w-0 flex-1">
      <div class="text-sm font-extrabold text-slate-900">Unduh Rekap SIP (PDF)</div>
      <div class="text-[11px] text-slate-500 mt-0.5">Ekspor daftar antrean &amp; status penerbitan SIP</div>
    </div>
    <span class="material-symbols-outlined text-slate-400 text-lg shrink-0" aria-hidden="true">chevron_right</span>
  </button>
  @endrbac
</x-drawer-bottom>

<script src="{{ \App\Support\AssetUrl::versioned('js/vendor/jspdf.umd.min.js') }}"></script>
<script src="{{ \App\Support\AssetUrl::versioned('js/pdf_exporter.js') }}"></script>
<script>
const SIP_APPS = @json($sipAppsJson);
const PRIORITY_DOCS = @json($priorityDocsJson);
const DOCTOR_OPTIONS = @json($doctorOptionsJson);
const STAGE_META = @json($stageMetaJson);
const CAN_MANAGE_SIP = @json($canManageSip ?? false);
const CAN_CREATE_SIP = @json($canCreateSip ?? false);
  window.__POGI_SIP_CONFIG__ = {
    csrfToken: @json(csrf_token()),
    storeUrl: @json(route('sip.store')),
    metrics: @json($metrics ?? [])
  };
</script>
<script src="{{ \App\Support\AssetUrl::versioned('js/pages/sip.min.js') }}"></script>
@endsection
