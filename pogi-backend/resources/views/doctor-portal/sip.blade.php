@extends('layouts.app')

@section('title', 'Status & Pengajuan SIP Saya')

@section('content')
@php
  $sipStages = \App\Http\Controllers\SipController::STAGES;
  $allStages = \App\Http\Controllers\SipController::allStages();
  $isSkpReady = (bool) ($metrics['is_complete'] ?? false);
  $strLifetime = (bool) ($doctor->str_is_lifetime ?? true);
  $waHref = !empty($picWaDigits)
      ? 'https://wa.me/' . $picWaDigits . '?text=' . rawurlencode('Halo ' . ($recipientInfo['name'] ?? 'Admin PIC POGI') . ', saya ' . ($doctor->full_name ?? 'Dokter') . ' (STR: ' . ($doctor->str_number ?? '-') . ') ingin menanyakan status SIP saya.')
      : null;
@endphp

<div class="max-w-7xl mx-auto space-y-6">
  <!-- Bare Editorial Header Status & Pengajuan SIP -->
  <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4 pb-0.5">
    <div class="space-y-1 min-w-0">
      <div class="flex flex-wrap items-center gap-2">
        <h1 class="text-xl sm:text-2xl font-black text-slate-900 tracking-tight">Status &amp; Pengajuan SIP Saya</h1>
        @if($strLifetime)
          <span class="px-2.5 py-0.5 rounded-full text-[10px] font-extrabold bg-indigo-50 text-indigo-700 border border-indigo-200 inline-flex items-center gap-1">
            <span class="material-symbols-outlined text-[13px]" aria-hidden="true">verified</span>
            STR Seumur Hidup (UU 17/2023)
          </span>
        @endif
      </div>
      <p class="text-xs text-slate-500 max-w-2xl leading-relaxed">Pantau hingga 3 tempat praktik (SIP Utama &amp; Tambahan), kelayakan {{ $metrics['target_total'] ?? 160 }} SKP, serta progres penerbitan SIP Dinkes/MPP.</p>
    </div>
    <div class="flex flex-wrap items-center gap-2 shrink-0">
      @if($waHref)
        <a href="{{ $waHref }}" target="_blank" rel="noopener noreferrer" class="h-10 px-4 rounded-xl bg-emerald-50 hover:bg-emerald-100 text-emerald-800 border border-emerald-200 text-xs font-extrabold inline-flex items-center gap-1.5 transition-colors whitespace-nowrap">
          <span class="material-symbols-outlined text-base" aria-hidden="true">chat</span>
          <span>Hubungi PIC ({{ $recipientInfo['name'] ?? 'Admin POGI' }})</span>
        </a>
      @endif
      <button type="button" onclick="openPortalSipModal()" class="h-10 px-4 rounded-xl bg-[#16b3ac] hover:bg-[#129993] text-white text-xs font-extrabold shadow-xs inline-flex items-center gap-1.5 cursor-pointer transition-colors whitespace-nowrap">
        <span class="material-symbols-outlined text-base" aria-hidden="true">post_add</span>
        <span>Ajukan / Perpanjang SIP</span>
      </button>
    </div>
  </div>

  <!-- Summary KPI Row -->
  <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
    <div class="neu-surface rounded-2xl p-4 flex items-center gap-3.5">
      <div class="neu-icon-well w-11 h-11 rounded-2xl flex items-center justify-center {{ $isSkpReady ? 'text-emerald-600' : 'text-amber-600' }}">
        <span class="material-symbols-outlined text-xl">{{ $isSkpReady ? 'verified_user' : 'hourglass_top' }}</span>
      </div>
      <div>
        <div class="text-[11px] font-bold text-slate-500 uppercase">Kelayakan SKP (KMK 1111/2026)</div>
        <div class="text-lg font-black {{ $isSkpReady ? 'text-emerald-700' : 'text-amber-700' }}">
          {{ $metrics['counted_total'] ?? 0 }} / {{ $metrics['target_total'] ?? 160 }} SKP
        </div>
        <div class="text-[11px] text-slate-500">{{ $isSkpReady ? 'Memenuhi syarat pengajuan SIP' : 'Kurang ' . ($metrics['short_total'] ?? 0) . ' SKP' }}</div>
      </div>
    </div>

    <div class="neu-surface rounded-2xl p-4 flex items-center gap-3.5">
      <div class="neu-icon-well w-11 h-11 rounded-2xl flex items-center justify-center text-[#0f766e]">
        <span class="material-symbols-outlined text-xl">local_hospital</span>
      </div>
      <div>
        <div class="text-[11px] font-bold text-slate-500 uppercase">Slot Tempat Praktik (Maks. 3 SIP)</div>
        <div class="text-lg font-black text-slate-900">{{ 1 + ($additionalSips ? count($additionalSips) : 0) }} / 3 Terdaftar</div>
        <div class="text-[11px] text-slate-500">No. STR: <span class="font-mono font-bold text-slate-700">{{ $doctor->str_number ?? '-' }}</span></div>
      </div>
    </div>

    <div class="neu-surface rounded-2xl p-4 flex items-center gap-3.5">
      <div class="neu-icon-well w-11 h-11 rounded-2xl flex items-center justify-center text-sky-600">
        <span class="material-symbols-outlined text-xl">support_agent</span>
      </div>
      <div>
        <div class="text-[11px] font-bold text-slate-500 uppercase">PIC Pendamping POGI</div>
        <div class="text-sm font-black text-slate-900 break-words leading-snug">{{ $recipientInfo['name'] ?? 'Sekretariat Pusat PP POGI' }}</div>
        <div class="text-[11px] text-slate-500 break-all leading-snug">{{ $recipientInfo['contact'] ?? 'sekretariat@pogi.or.id' }}</div>
      </div>
    </div>
  </div>

  <!-- Daftar Slot SIP Aktif (1 Utama + Maks 2 Tambahan) -->
  <div class="neu-surface rounded-3xl p-5 sm:p-6 space-y-3.5">
    <h2 class="text-sm font-black text-slate-900 flex items-center gap-2">
      <span class="material-symbols-outlined text-[#16b3ac] text-lg">badge</span>
      <span>Daftar SIP Praktik Aktif (Maksimal 3 Faskes)</span>
    </h2>
    <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
      <div class="p-4 rounded-2xl bg-white border border-teal-200/80 space-y-1.5 shadow-2xs">
        <div class="flex items-center justify-between gap-2">
          <span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold bg-teal-50 text-[#0f766e]">SIP 1 &bull; Utama</span>
          <span class="text-[11px] font-bold text-slate-500">{{ !empty($doctor->sip_expiry_date) ? \Carbon\Carbon::parse($doctor->sip_expiry_date)->format('d M Y') : 'Belum diatur' }}</span>
        </div>
        <div class="text-xs font-extrabold text-slate-900">{{ $doctor->institution_name ?? 'RS / Faskes Utama' }}</div>
        <div class="text-[11px] font-mono text-slate-600">{{ $doctor->sip_number ?: 'Nomor SIP belum tercatat' }}</div>
      </div>

      @forelse($additionalSips ?? [] as $idx => $extra)
        <div class="p-4 rounded-2xl bg-white border border-slate-200 space-y-1.5 shadow-2xs">
          <div class="flex items-center justify-between gap-2">
            <span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold bg-slate-100 text-slate-700">SIP {{ $idx + 2 }} &bull; Tambahan</span>
            <span class="text-[11px] font-bold text-slate-500">{{ !empty($extra->sip_expiry_date) ? \Carbon\Carbon::parse($extra->sip_expiry_date)->format('d M Y') : 'Belum diatur' }}</span>
          </div>
          <div class="text-xs font-extrabold text-slate-900">{{ $extra->institution_name ?? 'Faskes Tambahan' }}</div>
          <div class="text-[11px] font-mono text-slate-600">{{ $extra->sip_number ?: 'Nomor SIP belum tercatat' }}</div>
        </div>
      @empty
        <div class="p-4 rounded-2xl bg-slate-50/80 border border-dashed border-slate-200 flex items-center justify-center text-center text-xs text-slate-500 md:col-span-2">
          Belum ada SIP tambahan (Slot 2 &amp; 3 tersedia bila praktik di lebih dari 1 RS/Klinik).
        </div>
      @endforelse
    </div>
  </div>

  <!-- Riwayat & Progres Pengajuan SIP -->
  <div class="neu-surface rounded-3xl p-5 sm:p-6 space-y-3.5">
    <h2 class="text-sm font-black text-slate-900 flex items-center gap-2">
      <span class="material-symbols-outlined text-[#16b3ac] text-lg">timeline</span>
      <span>Progres &amp; Riwayat Pengajuan SIP</span>
    </h2>
    @if(($sipApplications ?? collect())->isEmpty())
      <div class="p-6 rounded-2xl bg-slate-50/80 border border-slate-200/80 text-center space-y-2">
        <p class="text-xs font-bold text-slate-700">Belum ada pengajuan SIP aktif.</p>
        <p class="text-[11px] text-slate-500">Klik tombol <strong>Ajukan / Perpanjang SIP</strong> di atas apabila Anda ingin memulai proses pendampingan SIP.</p>
      </div>
    @else
      <div class="space-y-3">
        @foreach($sipApplications as $app)
          @php
            $stageKey = strtoupper((string) ($app->stage ?? 'PENGAJUAN'));
            $meta = $allStages[$stageKey] ?? ['label' => $stageKey, 'badge' => 'bg-slate-100 text-slate-700 border-slate-200', 'step' => 1];
            $curStep = (int) ($meta['step'] ?? 1);
          @endphp
          <div class="p-4 rounded-2xl bg-white border border-slate-200 space-y-3 shadow-2xs">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
              <div>
                <div class="text-xs font-black text-slate-900">{{ $app->application_code ?? 'SIP' }} &bull; {{ $app->application_type ?? 'PERPANJANGAN' }}</div>
                <div class="text-[11px] text-slate-500">Diajukan: {{ !empty($app->submitted_at) ? \Carbon\Carbon::parse($app->submitted_at)->format('d M Y, H.i') . ' WIB' : '-' }}</div>
              </div>
              <span class="px-2.5 py-1 rounded-full text-[11px] font-extrabold border {{ $meta['badge'] }}">{{ $meta['label'] }}</span>
            </div>
            <div class="grid grid-cols-5 gap-1.5">
              @foreach($sipStages as $sKey => $sInfo)
                <div class="p-2 rounded-xl text-center text-[10px] font-bold border {{ $curStep >= $sInfo['step'] ? 'bg-teal-50 border-teal-200 text-[#0f766e]' : 'bg-slate-50 border-slate-200 text-slate-400' }}">
                  {{ $sInfo['step'] }}. {{ $sInfo['short'] }}
                </div>
              @endforeach
            </div>
            @if(!empty($app->notes))
              <div class="text-[11px] text-slate-600 bg-slate-50 p-2.5 rounded-xl border border-slate-200/80">{{ $app->notes }}</div>
            @endif
          </div>
        @endforeach
      </div>
    @endif
  </div>
</div>
@endsection

@section('modals')
  <x-drawer-bottom
    id="portalSipModal"
    title="Ajukan Permohonan / Perpanjangan SIP"
    title-id="portalSipModalTitle"
    subtitle="Permohonan akan langsung masuk ke antrean Admin PIC & POGI Cabang Anda."
    icon="assignment_add"
    max-width="max-w-lg"
    close-action="closePortalSipModal()"
    close-aria-label="Tutup dialog pengajuan SIP"
  >
    <div class="space-y-3 text-xs">
      <div>
        <label for="portalSipType" class="block font-bold text-slate-700 mb-1">Jenis Permohonan <span class="text-rose-500">*</span></label>
        <select id="portalSipType" class="w-full px-3 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs font-semibold">
          <option value="PERPANJANGAN">Perpanjangan SIP (5 Tahunan)</option>
          <option value="BARU">Pengajuan SIP Baru (Slot 2 / 3)</option>
          <option value="MUTASI">Mutasi / Pindah Tempat Praktik</option>
        </select>
      </div>
      <div>
        <label for="portalSipSlot" class="block font-bold text-slate-700 mb-1">Slot Tempat Praktik</label>
        <select id="portalSipSlot" class="w-full px-3 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs font-semibold">
          <option value="PRIMARY">SIP 1 (Faskes Utama)</option>
          <option value="ADDITIONAL_2">SIP 2 (Faskes Tambahan)</option>
          <option value="ADDITIONAL_3">SIP 3 (Faskes Tambahan)</option>
        </select>
      </div>
      <div>
        <label for="portalSipInstitution" class="block font-bold text-slate-700 mb-1">Rumah Sakit / Faskes Tujuan</label>
        <select id="portalSipInstitution" class="w-full px-3 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs font-semibold">
          <option value="">-- Sesuai Faskes Utama Saat Ini --</option>
          @foreach($institutionsList ?? [] as $inst)
            <option value="{{ $inst->id }}">{{ $inst->name }}</option>
          @endforeach
        </select>
      </div>
      <div>
        <label for="portalSipNotes" class="block font-bold text-slate-700 mb-1">Catatan untuk Admin PIC / Dinkes (Opsional)</label>
        <textarea id="portalSipNotes" rows="3" placeholder="Contoh: Perpanjangan SIP RSUP, mohon dibantu cek kelengkapan berkas." class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs"></textarea>
      </div>
    </div>
    <x-slot:footer>
      <button type="button" onclick="closePortalSipModal()" class="px-3.5 py-2 rounded-xl bg-slate-200 text-slate-700 text-xs font-bold cursor-pointer">Batal</button>
      <button type="button" id="portalSipSubmitBtn" onclick="submitPortalSipApplication()" class="px-4 py-2 rounded-xl bg-[#16b3ac] hover:bg-[#129993] text-white text-xs font-extrabold cursor-pointer">Kirim Pengajuan SIP</button>
    </x-slot:footer>
  </x-drawer-bottom>
@endsection

@section('scripts')
  <script>
    window.__POGI_PORTAL_SIP_CONFIG__ = {
      csrfToken: @json(csrf_token()),
      storeUrl: @json(route('doctor.portal.sip.store')),
      sipPageUrl: @json(route('doctor.portal.sip'))
    };
  </script>
  <script src="{{ \App\Support\AssetUrl::versioned('js/pages/doctor-portal/sip.min.js') }}"></script>
@endsection
