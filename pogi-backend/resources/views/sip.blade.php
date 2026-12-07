@extends('layouts.app')

@section('title', 'POGI SKP Tracker - Dashboard Pengurusan & Pemantauan SIP')

@section('content')
@php
  $sipAppsJson = $applications ?? [];
  $priorityDocsJson = $priorityDoctors ?? [];
  $doctorOptionsJson = $doctorOptions ?? [];
  $stageMetaJson = $allStageMeta ?? ($stageMeta ?? []);
@endphp

<div class="space-y-6">

  <!-- Executive Header -->
  <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 pb-1">
    <div class="space-y-1.5 min-w-0">
      <h1 class="text-xl sm:text-2xl font-black text-slate-900 tracking-tight">
        Dashboard Pengurusan &amp; Pemantauan SIP
      </h1>
      <p class="text-xs text-slate-500 max-w-3xl leading-relaxed">
        Pemantauan masa berlaku Surat Izin Praktik (SIP) dokter Sp.OG serta alur pengurusan resmi:
        <span class="font-bold text-slate-700">Pengajuan</span> &rarr;
        <span class="font-bold text-slate-700">Cek Kecukupan 160 SKP &amp; Berkas</span> &rarr;
        <span class="font-bold text-slate-700">Surat Rekomendasi POGI</span> &rarr;
        <span class="font-bold text-slate-700">Proses Dinkes/PTSP</span> &rarr;
        <span class="font-bold text-[#16b3ac]">SIP Terbit</span>.
      </p>
    </div>

    <div class="flex items-center gap-2.5 shrink-0 flex-wrap">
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
  <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3.5 sm:gap-4">
    <div class="p-4 sm:p-5 rounded-2xl bg-white border border-slate-200/90 shadow-2xs flex flex-col justify-between">
      <div class="flex items-center justify-between gap-3 mb-2">
        <span class="text-[11px] font-bold text-slate-400 uppercase tracking-wider">Total Dokter Terpantau</span>
        <div class="w-9 h-9 rounded-xl bg-slate-100 text-slate-700 flex items-center justify-center shrink-0">
          <span class="material-symbols-outlined text-[18px]">badge</span>
        </div>
      </div>
      <div>
        <div class="text-2xl sm:text-3xl font-black text-slate-900 font-mono tracking-tight">{{ $metrics['total_doctors'] ?? 0 }}</div>
        <div class="mt-2">
          <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-slate-100 border border-slate-200 text-slate-600 text-[11px] font-bold">
            {{ $metrics['sip_terbit'] ?? 0 }} SIP Terbit Terekam
          </span>
        </div>
      </div>
    </div>

    <div class="p-4 sm:p-5 rounded-2xl bg-white border border-slate-200/90 shadow-2xs flex flex-col justify-between">
      <div class="flex items-center justify-between gap-3 mb-2">
        <span class="text-[11px] font-bold text-slate-400 uppercase tracking-wider">SIP Aktif (&gt; 6 Bln)</span>
        <div class="w-9 h-9 rounded-xl bg-emerald-50 text-[#16b3ac] border border-emerald-100 flex items-center justify-center shrink-0">
          <span class="material-symbols-outlined text-[18px]">verified_user</span>
        </div>
      </div>
      <div>
        <div class="text-2xl sm:text-3xl font-black text-emerald-800 font-mono tracking-tight">{{ $metrics['sip_aktif'] ?? 0 }}</div>
        <div class="mt-2">
          <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-emerald-50 border border-emerald-200/80 text-emerald-700 text-[11px] font-bold">
            <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
            Aman Masa Berlaku
          </span>
        </div>
      </div>
    </div>

    <div class="p-4 sm:p-5 rounded-2xl bg-white border border-slate-200/90 shadow-2xs flex flex-col justify-between">
      <div class="flex items-center justify-between gap-3 mb-2">
        <span class="text-[11px] font-bold text-slate-400 uppercase tracking-wider">Akan Habis (&le; 6 Bln)</span>
        <div class="w-9 h-9 rounded-xl bg-amber-50 text-amber-700 border border-amber-100 flex items-center justify-center shrink-0">
          <span class="material-symbols-outlined text-[18px]">schedule</span>
        </div>
      </div>
      <div>
        <div class="text-2xl sm:text-3xl font-black text-amber-700 font-mono tracking-tight">{{ $metrics['sip_akan_habis'] ?? 0 }}</div>
        <div class="mt-2">
          <button type="button" onclick="switchSipTab('priority')" class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-amber-50 border border-amber-200/80 text-amber-800 text-[11px] font-bold hover:bg-amber-100 transition cursor-pointer">
            Prioritas Perpanjangan &rarr;
          </button>
        </div>
      </div>
    </div>

    <div class="p-4 sm:p-5 rounded-2xl bg-white border border-slate-200/90 shadow-2xs flex flex-col justify-between">
      <div class="flex items-center justify-between gap-3 mb-2">
        <span class="text-[11px] font-bold text-slate-400 uppercase tracking-wider">Expired / Dalam Proses</span>
        <div class="w-9 h-9 rounded-xl bg-rose-50 text-rose-700 border border-rose-100 flex items-center justify-center shrink-0">
          <span class="material-symbols-outlined text-[18px]">pending_actions</span>
        </div>
      </div>
      <div>
        <div class="text-2xl sm:text-3xl font-black text-rose-700 font-mono tracking-tight">
          {{ $metrics['sip_expired'] ?? 0 }} <span class="text-base font-bold text-slate-400">/ {{ $metrics['in_progress'] ?? 0 }}</span>
        </div>
        <div class="mt-2">
          <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-rose-50 border border-rose-200/80 text-rose-700 text-[11px] font-bold">
            {{ $metrics['sip_expired'] ?? 0 }} Expired &bull; {{ $metrics['in_progress'] ?? 0 }} Proses Aktif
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

    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3">
      @foreach($stageMeta as $key => $meta)
        <button type="button" onclick="filterByStage('{{ $key }}')" data-stage-card="{{ $key }}"
          class="stage-pipeline-card text-left p-3.5 rounded-2xl border border-slate-200 bg-slate-50/70 hover:bg-emerald-50/40 hover:border-[#16b3ac] transition flex flex-col justify-between gap-2 cursor-pointer">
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
    <!-- Tabs Header -->
    <div class="px-4 sm:px-6 pt-4 border-b border-slate-100 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
      <div class="flex items-center gap-2">
        <button type="button" id="tabBtnApps" onclick="switchSipTab('applications')" class="px-4 py-2.5 text-xs font-extrabold rounded-t-xl border-b-2 border-[#16b3ac] text-[#16b3ac] bg-emerald-50/40 transition cursor-pointer">
          Antrean Pengurusan SIP ({{ $metrics['total_applications'] ?? 0 }})
        </button>
        <button type="button" id="tabBtnPriority" onclick="switchSipTab('priority')" class="px-4 py-2.5 text-xs font-bold rounded-t-xl border-b-2 border-transparent text-slate-500 hover:text-slate-800 transition cursor-pointer">
          Monitoring SIP &le; 6 Bln / Expired ({{ count($priorityDoctors ?? []) }})
        </button>
      </div>
    </div>

    <!-- TAB 1: APPLICATIONS PIPELINE -->
    <div id="sipTabApplications" class="p-4 sm:p-6 space-y-4">
      <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 text-xs">
        <div>
          <label class="block font-bold text-slate-700 mb-1">Cari Dokter / Kode / No. Rekomendasi</label>
          <div class="relative">
            <span class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 text-base">search</span>
            <input id="sipSearchInput" type="text" oninput="renderSipTable()" placeholder="Nama dokter, kode SIP, cabang..." class="w-full pl-9 pr-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#16b3ac]" />
          </div>
        </div>
        <div>
          <label class="block font-bold text-slate-700 mb-1">Tahap Pengurusan</label>
          <select id="sipStageFilter" onchange="renderSipTable()" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs font-semibold focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#16b3ac]">
            <option value="ALL">Semua Tahap</option>
            @foreach(($allStageMeta ?? $stageMeta) as $key => $meta)
              <option value="{{ $key }}">{{ $meta['label'] }}</option>
            @endforeach
          </select>
        </div>
        <div>
          <label class="block font-bold text-slate-700 mb-1">Jenis Permohonan</label>
          <select id="sipTypeFilter" onchange="renderSipTable()" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs font-semibold focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#16b3ac]">
            <option value="ALL">Semua Jenis</option>
            <option value="PERPANJANGAN">Perpanjangan SIP</option>
            <option value="BARU">Penerbitan SIP Baru</option>
            <option value="MUTASI_TEMPAT">Mutasi / Pindah Praktik</option>
          </select>
        </div>
        <div>
          <label class="block font-bold text-slate-700 mb-1">Cabang POGI</label>
          <select id="sipBranchFilter" onchange="renderSipTable()" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs font-semibold focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#16b3ac]">
            <option value="ALL">Semua Cabang</option>
            @foreach($branches ?? [] as $br)
              <option value="{{ $br }}">{{ $br }}</option>
            @endforeach
          </select>
        </div>
      </div>

      <div class="overflow-x-auto rounded-2xl border border-slate-200/80">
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

      <div class="overflow-x-auto rounded-2xl border border-slate-200/80">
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
<div id="createSipModal" class="pogi-modal-overlay fixed inset-0 z-[9999] bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-0 sm:p-4 hidden" role="dialog" aria-modal="true" aria-label="Ajukan Pengurusan SIP Baru">
  <div class="pogi-modal-card bg-white rounded-none sm:rounded-3xl shadow-2xl w-full max-w-lg max-h-[92vh] flex flex-col overflow-hidden">
    <div class="p-5 border-b border-slate-100 flex items-center justify-between shrink-0">
      <div>
        <h3 class="font-black text-sm text-slate-900">Ajukan Pengurusan SIP Baru / Perpanjangan</h3>
        <p class="text-[11px] text-slate-500">Permohonan tercatat langsung ke database &amp; audit trail POGI</p>
      </div>
      <button type="button" onclick="closeCreateSipModal()" class="text-slate-400 hover:text-slate-600 p-2 cursor-pointer" aria-label="Tutup">
        <span class="material-symbols-outlined">close</span>
      </button>
    </div>
    <form id="createSipForm" onsubmit="submitCreateSip(event)" class="p-5 space-y-4 text-xs overflow-y-auto flex-1 min-h-0">
      <div>
        <label class="block font-bold text-slate-700 mb-1">Pilih Dokter Anggota POGI</label>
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

      <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
        <div>
          <label class="block font-bold text-slate-700 mb-1">Jenis Pengurusan</label>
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
        <label class="block font-bold text-slate-700 mb-1">Catatan Awal Berkas / Kendala</label>
        <textarea id="createSipNotes" rows="3" placeholder="Contoh: STR seumur hidup sudah terlampir, menunggu verifikasi rekomendasi cabang..." class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#16b3ac]"></textarea>
      </div>

      <div class="pt-2 flex items-center justify-end gap-2">
        <button type="button" onclick="closeCreateSipModal()" class="px-4 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold cursor-pointer">Batal</button>
        <button type="submit" id="createSipSubmitBtn" class="px-4 py-2 rounded-xl bg-[#16b3ac] hover:bg-[#129993] text-white font-extrabold shadow-xs cursor-pointer">Simpan Pengajuan</button>
      </div>
    </form>
  </div>
</div>

<!-- MODAL 2: PROSES & PERBARUI TAHAP SIP -->
<div id="advanceSipModal" class="pogi-modal-overlay fixed inset-0 z-[9999] bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-0 sm:p-4 hidden" role="dialog" aria-modal="true" aria-label="Perbarui Tahap Pengurusan SIP">
  <div class="pogi-modal-card bg-white rounded-none sm:rounded-3xl shadow-2xl w-full max-w-xl max-h-[92vh] flex flex-col overflow-hidden">
    <div class="p-5 border-b border-slate-100 flex items-center justify-between shrink-0">
      <div>
        <h3 id="advanceModalTitle" class="font-black text-sm text-slate-900">Perbarui Tahap Pengurusan SIP</h3>
        <p id="advanceModalSubtitle" class="text-[11px] text-slate-500">Kode &amp; Dokter</p>
      </div>
      <button type="button" onclick="closeAdvanceSipModal()" class="text-slate-400 hover:text-slate-600 p-2 cursor-pointer" aria-label="Tutup">
        <span class="material-symbols-outlined">close</span>
      </button>
    </div>

    <form id="advanceSipForm" onsubmit="submitAdvanceSip(event)" class="p-5 space-y-4 text-xs overflow-y-auto flex-1 min-h-0">
      <input type="hidden" id="advAppId" />

      <div>
        <label class="block font-bold text-slate-700 mb-1">Tahap Alur Pengurusan SIP</label>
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
          <label class="block font-bold text-slate-700 mb-1">No. Surat Rekomendasi POGI</label>
          <input id="advRecNumber" type="text" placeholder="Otomatis jika dikosongkan" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs font-mono focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#16b3ac]" />
        </div>
        <div>
          <label class="block font-bold text-slate-700 mb-1">No. Berkas Dinkes / PTSP</label>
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
        <label class="block font-bold text-slate-700 mb-1">Catatan Verifikator / Progress</label>
        <textarea id="advNotes" rows="3" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#16b3ac]"></textarea>
      </div>

      <div class="pt-2 flex items-center justify-end gap-2">
        <button type="button" onclick="closeAdvanceSipModal()" class="px-4 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold cursor-pointer">Batal</button>
        <button type="submit" id="advSubmitBtn" class="px-4 py-2 rounded-xl bg-[#16b3ac] hover:bg-[#129993] text-white font-extrabold shadow-xs cursor-pointer">Simpan Pembaruan</button>
      </div>
    </form>
  </div>
</div>

<script>
const SIP_APPS = @json($sipAppsJson);
const PRIORITY_DOCS = @json($priorityDocsJson);
const STAGE_META = @json($stageMetaJson);
const CAN_MANAGE_SIP = @json($canManageSip ?? false);
const CAN_CREATE_SIP = @json($canCreateSip ?? false);

function escapeHtml(str) {
  return String(str ?? '')
    .replace(/&/g, '&amp;')
    .replace(/</g, '&lt;')
    .replace(/>/g, '&gt;')
    .replace(/"/g, '&quot;');
}

function getCsrfToken() {
  const el = document.querySelector('meta[name="csrf-token"]');
  return el ? el.getAttribute('content') : '';
}

function switchSipTab(tab) {
  const isApps = tab === 'applications';
  document.getElementById('sipTabApplications').classList.toggle('hidden', !isApps);
  document.getElementById('sipTabPriority').classList.toggle('hidden', isApps);

  const btnA = document.getElementById('tabBtnApps');
  const btnP = document.getElementById('tabBtnPriority');
  btnA.className = isApps
    ? 'px-4 py-2.5 text-xs font-extrabold rounded-t-xl border-b-2 border-[#16b3ac] text-[#16b3ac] bg-emerald-50/40 transition cursor-pointer'
    : 'px-4 py-2.5 text-xs font-bold rounded-t-xl border-b-2 border-transparent text-slate-500 hover:text-slate-800 transition cursor-pointer';
  btnP.className = !isApps
    ? 'px-4 py-2.5 text-xs font-extrabold rounded-t-xl border-b-2 border-[#16b3ac] text-[#16b3ac] bg-emerald-50/40 transition cursor-pointer'
    : 'px-4 py-2.5 text-xs font-bold rounded-t-xl border-b-2 border-transparent text-slate-500 hover:text-slate-800 transition cursor-pointer';
}

function filterByStage(stage) {
  switchSipTab('applications');
  document.getElementById('sipStageFilter').value = stage;
  document.querySelectorAll('.stage-pipeline-card').forEach(btn => {
    const active = btn.getAttribute('data-stage-card') === stage;
    btn.classList.toggle('ring-2', active);
    btn.classList.toggle('ring-[#16b3ac]', active);
    btn.classList.toggle('bg-emerald-50/70', active);
  });
  renderSipTable();
}

function getFilteredApps() {
  const q = (document.getElementById('sipSearchInput')?.value || '').trim().toLowerCase();
  const stage = document.getElementById('sipStageFilter')?.value || 'ALL';
  const type = document.getElementById('sipTypeFilter')?.value || 'ALL';
  const branch = document.getElementById('sipBranchFilter')?.value || 'ALL';

  return SIP_APPS.filter(a => {
    if (stage !== 'ALL' && a.stage !== stage) return false;
    if (type !== 'ALL' && a.application_type !== type) return false;
    if (branch !== 'ALL' && a.branch !== branch) return false;
    if (q) {
      const hay = `${a.application_code} ${a.doctor_name} ${a.branch} ${a.facility_name} ${a.recommendation_letter_number || ''} ${a.dinkes_submission_number || ''} ${a.issued_sip_number || ''}`.toLowerCase();
      if (!hay.includes(q)) return false;
    }
    return true;
  });
}

function renderSipTable() {
  const tbody = document.getElementById('sipTableBody');
  const rows = getFilteredApps();

  if (rows.length === 0) {
    tbody.innerHTML = `
      <tr>
        <td colspan="6" class="py-10 px-4 text-center text-slate-400">
          <div class="font-bold text-xs text-slate-600">Tidak ada permohonan SIP sesuai filter</div>
          <div class="text-[11px] mt-1">Ubah filter pencarian atau klik "Ajukan Pengurusan SIP" untuk menambah data baru.</div>
        </td>
      </tr>
    `;
    return;
  }

  tbody.innerHTML = rows.map(a => {
    const meta = STAGE_META[a.stage] || STAGE_META.PENGAJUAN;
    const skpOk = a.skp_verified || a.skp_status === 'COMPLETE';
    const docNums = [
      a.recommendation_letter_number ? `Rek: ${escapeHtml(a.recommendation_letter_number)}` : '',
      a.dinkes_submission_number ? `PTSP: ${escapeHtml(a.dinkes_submission_number)}` : '',
      a.issued_sip_number ? `SIP: ${escapeHtml(a.issued_sip_number)}` : '',
    ].filter(Boolean).join('<br>') || '<span class="text-slate-400">Menunggu Verifikasi</span>';

    const actionBtn = CAN_MANAGE_SIP
      ? `<button type="button" onclick="openAdvanceSipModal('${escapeHtml(a.id)}')" class="px-3 py-1.5 rounded-xl bg-emerald-50 hover:bg-emerald-100 text-[#16b3ac] border border-emerald-200 font-bold text-[11px] transition cursor-pointer">Proses Tahap</button>`
      : `<a href="{{ url('/doctor-detail') }}?id=${encodeURIComponent(a.doctor_id)}" class="px-3 py-1.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-[11px] transition inline-block">Detail SKP</a>`;

    return `
      <tr class="hover:bg-slate-50/70 transition align-top">
        <td class="py-3.5 px-4">
          <div class="font-mono font-bold text-slate-900">${escapeHtml(a.application_code)}</div>
          <div class="text-[10px] font-bold uppercase tracking-wider text-slate-500 mt-0.5">${escapeHtml(a.application_type)}</div>
          <div class="text-[10px] text-slate-400 mt-0.5">Diajukan ${escapeHtml(a.submitted_at)}</div>
        </td>
        <td class="py-3.5 px-4">
          <a href="{{ url('/doctor-detail') }}?id=${encodeURIComponent(a.doctor_id)}" class="font-bold text-slate-900 hover:text-[#16b3ac] transition">${escapeHtml(a.doctor_name)}</a>
          <div class="text-[11px] text-slate-500 mt-0.5">${escapeHtml(a.branch)} &bull; ${escapeHtml(a.facility_name)}</div>
        </td>
        <td class="py-3.5 px-4">
          <div class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold border ${skpOk ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : 'bg-amber-50 text-amber-800 border-amber-200'}">
            ${skpOk ? 'SKP Memenuhi' : 'Perlu Cek SKP'} (${Number(a.total_skp).toFixed(1)})
          </div>
          <div class="text-[10px] text-slate-500 mt-1">${a.documents_complete ? 'Berkas Fisik Lengkap' : 'Berkas Sedang Dicek'}</div>
        </td>
        <td class="py-3.5 px-4">
          <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[10px] font-extrabold border ${meta.badge}">
            ${meta.step > 0 ? `Tahap ${meta.step}/5: ` : ''}${escapeHtml(meta.short)}
          </span>
          <div class="text-[10px] text-slate-400 mt-1 max-w-[220px] truncate" title="${escapeHtml(a.notes || '')}">${escapeHtml(a.notes || '-')}</div>
        </td>
        <td class="py-3.5 px-4 font-mono text-[11px] text-slate-700">${docNums}</td>
        <td class="py-3.5 px-4 text-right whitespace-nowrap">${actionBtn}</td>
      </tr>
    `;
  }).join('');
}

function renderPriorityTable() {
  const tbody = document.getElementById('priorityTableBody');
  const q = (document.getElementById('prioritySearchInput')?.value || '').trim().toLowerCase();
  const rows = PRIORITY_DOCS.filter(d => !q || `${d.name} ${d.branch} ${d.institution} ${d.sip_number}`.toLowerCase().includes(q));

  if (rows.length === 0) {
    tbody.innerHTML = `
      <tr>
        <td colspan="6" class="py-10 px-4 text-center text-slate-400">Seluruh masa berlaku SIP dokter dalam cakupan dalam kondisi aktif (&gt; 6 bulan).</td>
      </tr>
    `;
    return;
  }

  tbody.innerHTML = rows.map(d => {
    const isExpired = d.sip_status === 'EXPIRED';
    const badge = isExpired
      ? `<span class="px-2.5 py-0.5 rounded-full bg-rose-50 text-rose-700 border border-rose-200 text-[10px] font-black">EXPIRED / BELUM ADA</span>`
      : `<span class="px-2.5 py-0.5 rounded-full bg-amber-50 text-amber-800 border border-amber-200 text-[10px] font-black">SISA ${d.days_left} HARI</span>`;

    const action = CAN_CREATE_SIP
      ? `<button type="button" onclick="openCreateSipModal('${escapeHtml(d.id)}')" class="px-3 py-1.5 rounded-xl bg-[#16b3ac] hover:bg-[#129993] text-white font-bold text-[11px] transition cursor-pointer">Ajukan Perpanjangan</button>`
      : `<a href="{{ url('/doctor-detail') }}?id=${encodeURIComponent(d.id)}" class="px-3 py-1.5 rounded-xl bg-slate-100 text-slate-700 font-bold text-[11px]">Lihat Profil</a>`;

    return `
      <tr class="hover:bg-slate-50/70 transition">
        <td class="py-3 px-4 font-bold text-slate-900">
          <a href="{{ url('/doctor-detail') }}?id=${encodeURIComponent(d.id)}" class="hover:text-[#16b3ac]">${escapeHtml(d.name)}</a>
          <div class="text-[10px] text-slate-400 font-mono">NPA: ${escapeHtml(d.npa_pogi)}</div>
        </td>
        <td class="py-3 px-4 text-slate-600">
          <div class="font-semibold text-slate-800">${escapeHtml(d.branch)}</div>
          <div class="text-[11px] text-slate-500">${escapeHtml(d.institution)}</div>
        </td>
        <td class="py-3 px-4 font-mono text-slate-700">${escapeHtml(d.sip_number)}</td>
        <td class="py-3 px-4">
          <div class="font-mono font-bold text-slate-800">${escapeHtml(d.sip_expiry_label)}</div>
          <div class="mt-1">${badge}</div>
        </td>
        <td class="py-3 px-4">
          <span class="px-2 py-0.5 rounded-full text-[10px] font-bold border ${d.skp_status === 'COMPLETE' ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : 'bg-slate-100 text-slate-700 border-slate-200'}">
            ${escapeHtml(d.skp_status)} (${Number(d.total_skp).toFixed(1)} SKP)
          </span>
        </td>
        <td class="py-3 px-4 text-right whitespace-nowrap">${action}</td>
      </tr>
    `;
  }).join('');
}

function openCreateSipModal(preselectDoctorId = '') {
  const modal = document.getElementById('createSipModal');
  const select = document.getElementById('createSipDoctorId');
  const instSelect = document.getElementById('createSipInstitutionId');
  if (instSelect) instSelect.value = '';
  if (preselectDoctorId) {
    select.value = preselectDoctorId;
  }
  onCreateDoctorChange();
  modal.classList.remove('hidden');
}

function closeCreateSipModal() {
  document.getElementById('createSipModal').classList.add('hidden');
}

function onCreateDoctorChange() {
  const select = document.getElementById('createSipDoctorId');
  const opt = select.options[select.selectedIndex];
  const facInput = document.getElementById('createSipFacility');
  const hint = document.getElementById('createSipSkpHint');
  if (!opt || !opt.value) {
    hint.textContent = '';
    return;
  }
  if (!facInput.value) {
    facInput.value = opt.getAttribute('data-facility') || '';
  }
  const skp = opt.getAttribute('data-skp') || '0';
  const status = opt.getAttribute('data-status') || 'INCOMPLETE';
  hint.textContent = `Status SKP saat ini: ${status} (${Number(skp).toFixed(1)} dari 160 SKP KMK 1111/2026).`;
}

function onCreateInstitutionSelectChange() {
  const instSelect = document.getElementById('createSipInstitutionId');
  const facInput = document.getElementById('createSipFacility');
  if (!instSelect || !facInput) return;
  const opt = instSelect.options[instSelect.selectedIndex];
  const instName = opt ? (opt.getAttribute('data-name') || '') : '';
  if (instName) {
    facInput.value = instName;
  }
}

async function submitCreateSip(e) {
  e.preventDefault();
  const btn = document.getElementById('createSipSubmitBtn');
  btn.disabled = true;
  try {
    const res = await fetch(`{{ route('sip.store') }}`, {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        'Accept': 'application/json',
        'X-CSRF-TOKEN': getCsrfToken(),
      },
      body: JSON.stringify({
        doctor_id: document.getElementById('createSipDoctorId').value,
        application_type: document.getElementById('createSipType').value,
        institution_id: document.getElementById('createSipInstitutionId')?.value || null,
        facility_name: document.getElementById('createSipFacility').value,
        notes: document.getElementById('createSipNotes').value,
      }),
    });
    const data = await res.json();
    if (!res.ok || !data.success) {
      showToast(data.message || 'Gagal menyimpan pengajuan SIP. Periksa isian lalu coba lagi.', 'warning');
      return;
    }
    window.location.reload();
  } catch (err) {
    showToast('Terjadi kendala koneksi saat menyimpan pengajuan SIP. Silakan coba lagi.', 'warning');
  } finally {
    btn.disabled = false;
  }
}

function openAdvanceSipModal(appId) {
  const app = SIP_APPS.find(item => item.id === appId);
  if (!app) return;

  document.getElementById('advAppId').value = app.id;
  document.getElementById('advanceModalTitle').textContent = `Proses Permohonan ${app.application_code}`;
  document.getElementById('advanceModalSubtitle').textContent = `${app.doctor_name} • ${app.branch}`;
  document.getElementById('advStage').value = app.stage;
  document.getElementById('advSkpVerified').checked = Boolean(app.skp_verified);
  document.getElementById('advDocsComplete').checked = Boolean(app.documents_complete);
  document.getElementById('advRecNumber').value = app.recommendation_letter_number || '';
  document.getElementById('advDinkesNumber').value = app.dinkes_submission_number || '';
  document.getElementById('advIssuedSipNumber').value = app.issued_sip_number || app.current_sip_number || '';
  document.getElementById('advIssuedSipExpiry').value = app.issued_sip_expiry_date || '';
  document.getElementById('advNotes').value = app.notes || '';
  const rolloverWrap = document.getElementById('advRolloverWrap');
  const rolloverChk = document.getElementById('advStartNewCycle');
  if (rolloverWrap) rolloverWrap.classList.toggle('hidden', app.application_type !== 'PERPANJANGAN');
  if (rolloverChk) rolloverChk.checked = app.application_type === 'PERPANJANGAN';
  toggleStageFields();
  document.getElementById('advanceSipModal').classList.remove('hidden');
}

function closeAdvanceSipModal() {
  document.getElementById('advanceSipModal').classList.add('hidden');
}

function toggleStageFields() {
  const stage = document.getElementById('advStage').value;
  const issuedBox = document.getElementById('advIssuedFields');
  issuedBox.classList.toggle('hidden', stage !== 'SIP_TERBIT');
}

async function submitAdvanceSip(e) {
  e.preventDefault();
  const appId = document.getElementById('advAppId').value;
  const stage = document.getElementById('advStage').value;
  const btn = document.getElementById('advSubmitBtn');
  btn.disabled = true;

  try {
    const res = await fetch(`{{ url('/sip/applications') }}/${encodeURIComponent(appId)}/stage`, {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        'Accept': 'application/json',
        'X-CSRF-TOKEN': getCsrfToken(),
      },
      body: JSON.stringify({
        stage,
        skp_verified: document.getElementById('advSkpVerified').checked,
        documents_complete: document.getElementById('advDocsComplete').checked,
        recommendation_letter_number: document.getElementById('advRecNumber').value,
        dinkes_submission_number: document.getElementById('advDinkesNumber').value,
        issued_sip_number: stage === 'SIP_TERBIT' ? document.getElementById('advIssuedSipNumber').value : null,
        issued_sip_expiry_date: stage === 'SIP_TERBIT' ? document.getElementById('advIssuedSipExpiry').value : null,
        start_new_cycle: document.getElementById('advStartNewCycle')?.checked ?? true,
        notes: document.getElementById('advNotes').value,
      }),
    });
    const data = await res.json();
    if (!res.ok || !data.success) {
      showToast(data.message || 'Gagal memperbarui tahap pengurusan SIP.', 'warning');
      return;
    }
    window.location.reload();
  } catch (err) {
    showToast('Terjadi kendala koneksi saat memperbarui tahap SIP. Silakan coba lagi.', 'warning');
  } finally {
    btn.disabled = false;
  }
}

function exportSipPdf() {
  if (typeof PogiPdfExporter === 'undefined') {
    window.print();
    return;
  }
  const rows = getFilteredApps().map(a => [
    a.application_code,
    a.doctor_name,
    a.branch,
    a.application_type,
    (STAGE_META[a.stage] && STAGE_META[a.stage].short) ? STAGE_META[a.stage].short : a.stage,
    a.recommendation_letter_number || '-',
    a.issued_sip_number || a.dinkes_submission_number || '-',
  ]);
  PogiPdfExporter.printDocument({
    title: 'Rekapitulasi Pengurusan & Pemantauan SIP Dokter Sp.OG',
    subtitle: 'Alur Resmi Rekomendasi POGI & Dinkes / PTSP',
    orientation: 'landscape',
    metaItems: [
      { label: 'Total Dokter', value: '{{ $metrics["total_doctors"] ?? 0 }}' },
      { label: 'SIP Aktif', value: '{{ $metrics["sip_aktif"] ?? 0 }}' },
      { label: 'Akan Habis (<=6 Bln)', value: '{{ $metrics["sip_akan_habis"] ?? 0 }}' },
      { label: 'Expired', value: '{{ $metrics["sip_expired"] ?? 0 }}' },
    ],
    columns: ['Kode', 'Nama Dokter Sp.OG', 'Cabang POGI', 'Jenis', 'Tahap Alur', 'No. Rekomendasi POGI', 'No. PTSP / SIP Terbit'],
    rows,
    footerNote: 'Dokumen resmi tata kelola pengurusan SIP PP POGI — terintegrasi kecukupan 160 SKP.',
  });
}

document.addEventListener('DOMContentLoaded', () => {
  renderSipTable();
  renderPriorityTable();
});
</script>
@endsection
