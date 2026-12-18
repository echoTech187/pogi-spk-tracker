@extends('layouts.app')

@section('title', 'Ringkasan SKP Saya - Portal Mandiri Dokter Sp.OG | POGI SKP Tracker')

@section('content')
@php
  $initials = collect(explode(' ', preg_replace('/^(dr\.|dr\s+|Prof\.|Dr\.)/i', '', $doctor->full_name ?? 'DR')))
      ->filter()
      ->map(fn($p) => strtoupper(substr($p, 0, 1)))
      ->take(2)
      ->implode('') ?: 'DR';
  $pogiId = '#' . ltrim((string) ($doctor->npa_pogi ?: ('POGI-' . substr($doctor->id, 0, 8))), '#');
  $sipExpiryText = !empty($doctor->sip_expiry_date)
      ? \Carbon\Carbon::parse($doctor->sip_expiry_date)->format('d M Y')
      : '-';
  $sipStages = \App\Http\Controllers\SipController::allStages();
  $sipStageKey = strtoupper((string) ($latestSip?->stage ?? ''));
  $sipStageLabel = $sipStages[$sipStageKey]['label'] ?? 'Belum ada pengajuan SIP';
@endphp

<div class="max-w-7xl mx-auto space-y-5 sm:space-y-6">
  <!-- Header Sambutan & Identitas Dokter -->
  <div class="p-5 sm:p-6 rounded-3xl bg-white border border-slate-200/90 shadow-2xs space-y-5">
    <div class="space-y-4 border-b border-slate-100 pb-5">
      <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div class="flex items-start sm:items-center gap-3.5 sm:gap-4 min-w-0 flex-1">
          <div class="w-14 h-14 sm:w-16 sm:h-16 rounded-2xl bg-[#16b3ac] text-white font-black text-xl flex items-center justify-center shrink-0 shadow-xs ring-4 ring-emerald-50">
            {{ $initials }}
          </div>
          <div class="min-w-0 flex-1">
            <div class="flex items-center gap-2 flex-wrap mb-1">
              <span class="px-2.5 py-0.5 rounded-lg bg-emerald-50 text-[#16b3ac] border border-emerald-200 font-mono text-xs font-black whitespace-nowrap">{{ $pogiId }}</span>
              <span class="px-2.5 py-0.5 rounded-lg text-[11px] font-bold whitespace-nowrap {{ !empty($metrics['has_active_consent']) ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-amber-50 text-amber-800 border border-amber-200' }}">
                {{ !empty($metrics['has_active_consent']) ? 'Akses Kemenkes Aktif' : 'Belum TTD Akses Kemenkes' }}
              </span>
            </div>
            <h1 class="text-lg sm:text-2xl font-black text-slate-900 tracking-tight break-words leading-snug">{{ $doctor->full_name }}</h1>
            <p class="text-xs text-slate-500 font-medium mt-0.5 leading-relaxed">
              {{ $doctor->specialization_title ?? 'Dokter Spesialis Obstetri & Ginekologi' }} &bull; Siklus {{ $metrics['cycle_start'] }} s/d {{ $metrics['cycle_end'] }}
            </p>
          </div>
        </div>

        <!-- Primary CTA -->
        <a href="{{ route('doctor.portal.sip') }}"
          class="h-11 px-5 rounded-xl bg-[#16b3ac] hover:bg-[#129993] text-white text-xs font-extrabold transition shadow-xs inline-flex items-center justify-center gap-2 whitespace-nowrap shrink-0">
          <span class="material-symbols-outlined text-[18px] leading-none" aria-hidden="true">assignment_add</span>
          <span>Status &amp; Pengajuan SIP</span>
        </a>
      </div>

      <!-- 4 Aksi Cepat Simetris (Sejajar dengan 4 Kartu Identitas di bawahnya) -->
      <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
        <a href="{{ route('doctor.portal.documents') }}"
          class="group p-3 rounded-2xl bg-slate-50/80 hover:bg-white border border-slate-200/80 hover:border-[#16b3ac]/50 transition flex items-center gap-3 shadow-2xs">
          <span class="w-9 h-9 rounded-xl bg-teal-50 text-[#16b3ac] border border-teal-200/70 flex items-center justify-center shrink-0">
            <span class="material-symbols-outlined text-[18px] leading-none" aria-hidden="true">upload_file</span>
          </span>
          <div class="min-w-0 flex-1">
            <div class="text-xs font-extrabold text-slate-800 group-hover:text-[#0f766e] truncate">Unggah Sertifikat SKP</div>
            <div class="text-[11px] text-slate-500 truncate">Kirim bukti kegiatan baru</div>
          </div>
          <span class="material-symbols-outlined text-base text-slate-300 group-hover:text-[#16b3ac] transition shrink-0" aria-hidden="true">chevron_right</span>
        </a>

        <a href="{{ route('doctor.portal.deficits') }}"
          class="group p-3 rounded-2xl bg-slate-50/80 hover:bg-white border border-slate-200/80 hover:border-[#16b3ac]/50 transition flex items-center gap-3 shadow-2xs">
          <span class="w-9 h-9 rounded-xl bg-indigo-50 text-indigo-600 border border-indigo-200/70 flex items-center justify-center shrink-0">
            <span class="material-symbols-outlined text-[18px] leading-none" aria-hidden="true">fact_check</span>
          </span>
          <div class="min-w-0 flex-1">
            <div class="text-xs font-extrabold text-slate-800 group-hover:text-indigo-700 truncate">Cek Kekurangan</div>
            <div class="text-[11px] text-slate-500 truncate">Pantau 3 ranah KMK 160</div>
          </div>
          <span class="material-symbols-outlined text-base text-slate-300 group-hover:text-indigo-600 transition shrink-0" aria-hidden="true">chevron_right</span>
        </a>

        <a href="{{ route('pic-chat.index') }}"
          class="group p-3 rounded-2xl bg-slate-50/80 hover:bg-white border border-slate-200/80 hover:border-sky-300 transition flex items-center gap-3 shadow-2xs">
          <span class="w-9 h-9 rounded-xl bg-sky-50 text-sky-600 border border-sky-200/70 flex items-center justify-center shrink-0">
            <span class="material-symbols-outlined text-[18px] leading-none" aria-hidden="true">support_agent</span>
          </span>
          <div class="min-w-0 flex-1">
            <div class="text-xs font-extrabold text-slate-800 group-hover:text-sky-700 truncate">Tanya Admin PIC</div>
            <div class="text-[11px] text-slate-500 truncate">Konsultasi langsung tim</div>
          </div>
          <span class="material-symbols-outlined text-base text-slate-300 group-hover:text-sky-600 transition shrink-0" aria-hidden="true">chevron_right</span>
        </a>

        <a href="{{ route('doctor.portal.consent') }}"
          class="group p-3 rounded-2xl bg-slate-50/80 hover:bg-white border border-slate-200/80 {{ !empty($metrics['has_active_consent']) ? 'hover:border-emerald-300' : 'hover:border-amber-300' }} transition flex items-center gap-3 shadow-2xs">
          <span class="w-9 h-9 rounded-xl {{ !empty($metrics['has_active_consent']) ? 'bg-emerald-50 text-emerald-600 border-emerald-200/70' : 'bg-amber-50 text-amber-600 border-amber-200/70' }} border flex items-center justify-center shrink-0">
            <span class="material-symbols-outlined text-[18px] leading-none" aria-hidden="true">draw</span>
          </span>
          <div class="min-w-0 flex-1">
            <div class="text-xs font-extrabold text-slate-800 {{ !empty($metrics['has_active_consent']) ? 'group-hover:text-emerald-700' : 'group-hover:text-amber-700' }} truncate">{{ !empty($metrics['has_active_consent']) ? 'Surat Akses Kemenkes' : 'TTD Akses Kemenkes' }}</div>
            <div class="text-[11px] text-slate-500 truncate">{{ !empty($metrics['has_active_consent']) ? 'Aktif • Lihat atau unduh PDF' : 'Lengkapi surat izin akses' }}</div>
          </div>
          <span class="material-symbols-outlined text-base text-slate-300 {{ !empty($metrics['has_active_consent']) ? 'group-hover:text-emerald-600' : 'group-hover:text-amber-600' }} transition shrink-0" aria-hidden="true">chevron_right</span>
        </a>
      </div>
    </div>

    <!-- 4 Kartu Identitas Praktik -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 text-xs">
      <div class="p-3.5 rounded-2xl bg-slate-50 border border-slate-200/80">
        <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 block">Nomor STR</span>
        <span class="font-mono font-extrabold text-slate-900 text-xs sm:text-sm mt-1 block">{{ $doctor->str_number ?: '-' }}</span>
        <span class="text-[11px] text-slate-500 mt-0.5 block">Username LMS: <strong class="font-mono text-slate-700">{{ $doctor->plataran_sehat_username ?: '-' }}</strong></span>
      </div>
      <div class="p-3.5 rounded-2xl bg-slate-50 border border-slate-200/80">
        <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 block">SIP &amp; Masa Berlaku</span>
        <span class="font-mono font-extrabold text-slate-900 text-xs sm:text-sm mt-1 block">{{ $doctor->sip_number ?: 'Belum terdata' }}</span>
        <span class="text-[11px] text-emerald-700 font-semibold mt-0.5 block">Berlaku hingga: {{ $sipExpiryText }}</span>
      </div>
      <div class="p-3.5 rounded-2xl bg-slate-50 border border-slate-200/80">
        <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 block">RS / Faskes Utama &amp; Cabang</span>
        <span class="font-extrabold text-slate-900 text-xs sm:text-sm mt-1 block break-words leading-snug">{{ $doctor->institution_name ?: '-' }}</span>
        <span class="text-[11px] text-slate-500 mt-0.5 block">{{ $doctor->branch_name ?: ('POGI Cabang ' . ($doctor->province_name ?? '-')) }}</span>
      </div>
      <div class="p-3.5 rounded-2xl bg-slate-50 border border-slate-200/80 flex items-center justify-between gap-2">
        <div class="min-w-0">
          <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 block">Admin PIC Pendamping</span>
          <span class="font-extrabold text-slate-900 text-xs sm:text-sm mt-1 block break-words leading-snug">{{ $doctor->assigned_pic_name ?: 'Sekretariat POGI' }}</span>
          <span class="text-[11px] text-slate-500 mt-0.5 block break-words leading-snug">{{ $sipStageLabel }}</span>
        </div>
        @if($picWaDigits)
          <a href="https://wa.me/{{ $picWaDigits }}" target="_blank" rel="noopener noreferrer"
            class="shrink-0 px-2.5 py-1.5 rounded-xl bg-white hover:bg-emerald-50 text-emerald-700 border border-emerald-200 text-[11px] font-bold transition">
            Chat PIC
          </a>
        @endif
      </div>
    </div>

    <!-- Daftar Praktik Multi-SIP & Pengajuan SIP Mandiri -->
    <div class="pt-3 border-t border-slate-100 grid grid-cols-1 lg:grid-cols-2 gap-4 text-xs">
      <div class="p-3.5 rounded-2xl bg-slate-50 border border-slate-200/80 space-y-2">
        <div class="flex items-center justify-between gap-2">
          <span class="text-[11px] font-extrabold text-slate-800 uppercase tracking-wider">Daftar SIP Praktik Aktif (PP 28/2024)</span>
          <span class="px-2.5 py-0.5 rounded-full bg-white border border-slate-200 text-[10px] font-bold text-slate-600 whitespace-nowrap shrink-0">{{ 1 + ($additionalSips?->count() ?? 0) }}/3 SIP</span>
        </div>
        <div class="space-y-1.5">
          <div class="p-2.5 rounded-xl bg-white border border-slate-200 flex items-center justify-between gap-2">
            <div class="min-w-0">
              <div class="font-bold text-slate-900 break-words leading-snug">SIP-1 (Utama): {{ $doctor->institution_name ?: 'RS Jejaring Obgyn' }}</div>
              <div class="text-[11px] font-mono text-slate-500">{{ $doctor->sip_number ?: 'Belum terdata' }}</div>
            </div>
            <span class="shrink-0 px-2 py-0.5 rounded-lg bg-emerald-50 text-emerald-700 text-[10px] font-bold">{{ $sipExpiryText }}</span>
          </div>
          @foreach(($additionalSips ?? collect()) as $idx => $exSip)
            @php
              $exExp = !empty($exSip->sip_expiry_date) ? \Carbon\Carbon::parse($exSip->sip_expiry_date)->format('d M Y') : '-';
            @endphp
            <div class="p-2.5 rounded-xl bg-white border border-slate-200 flex items-center justify-between gap-2">
              <div class="min-w-0">
                <div class="font-bold text-slate-900 break-words leading-snug">SIP-{{ $idx + 2 }} (Tambahan): {{ $exSip->facility_name ?: ($exSip->resolved_institution_name ?: '-') }}</div>
                <div class="text-[11px] font-mono text-slate-500">{{ $exSip->sip_number ?: 'Belum terdata' }}</div>
              </div>
              <span class="shrink-0 px-2 py-0.5 rounded-lg bg-sky-50 text-sky-700 text-[10px] font-bold">{{ $exExp }}</span>
            </div>
          @endforeach
        </div>
      </div>

      <div class="p-3.5 rounded-2xl bg-slate-50 border border-slate-200/80 space-y-2">
        <div class="flex items-center justify-between gap-2">
          <span class="text-[11px] font-extrabold text-slate-800 uppercase tracking-wider">Riwayat Pengajuan SIP Saya</span>
          <button type="button" onclick="openPortalSipModal()" class="text-[11px] font-bold text-[#16b3ac] hover:underline cursor-pointer">+ Ajukan SIP</button>
        </div>
        @if(($sipApplications ?? collect())->isEmpty())
          <div class="p-3 rounded-xl bg-white border border-dashed border-slate-200 text-slate-500 text-center">Belum ada permohonan SIP yang diajukan.</div>
        @else
          <div class="space-y-1.5">
            @foreach($sipApplications->take(3) as $sa)
              @php
                $saStageKey = strtoupper((string) ($sa->stage ?? 'PENGAJUAN'));
                $saMeta = $sipStages[$saStageKey] ?? ['short' => $saStageKey, 'badge' => 'bg-slate-100 text-slate-700 border-slate-200'];
              @endphp
              <div class="p-2.5 rounded-xl bg-white border border-slate-200 flex items-center justify-between gap-2">
                <div class="min-w-0">
                  <div class="font-bold text-slate-900 break-words leading-snug">{{ $sa->application_code }} &bull; {{ $sa->application_type }}</div>
                  <div class="text-[11px] text-slate-500 break-words leading-snug">{{ $sa->facility_name ?: ($sa->resolved_institution_name ?: '-') }}</div>
                </div>
                <span class="shrink-0 px-2 py-0.5 rounded-full text-[10px] font-extrabold border {{ $saMeta['badge'] ?? '' }}">{{ $saMeta['short'] ?? $saStageKey }}</span>
              </div>
            @endforeach
          </div>
        @endif
      </div>
    </div>
  </div>

  <!-- Capaian Total 160 SKP & 3 Ranah KMK 1111/2026 -->
  <div class="p-5 sm:p-6 rounded-3xl bg-white border border-slate-200/90 shadow-2xs space-y-5">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
      <div>
        <h2 class="text-sm sm:text-base font-extrabold text-slate-900 flex items-center gap-2">
          <span class="material-symbols-outlined text-[#16b3ac]">monitoring</span>
          <span>Capaian Kredit SKP Periode Berjalan</span>
        </h2>
        <p class="text-xs text-slate-500 mt-0.5">Mengacu pada {{ $reg->regulation_name ?? 'KMK No. HK.01.07/MENKES/1111/2026' }} (Standar 160 SKP / 5 Tahun).</p>
      </div>
      <div class="px-4 py-2 rounded-2xl bg-slate-50 border border-slate-200 flex items-center gap-3 shrink-0">
        <div>
          <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 block">Total Diakui</span>
          <span class="text-lg font-black text-slate-900">{{ $metrics['counted_total'] }} <span class="text-xs font-bold text-slate-500">/ {{ (int) $metrics['target_total'] }} SKP</span></span>
        </div>
        <div class="w-10 h-10 rounded-full flex items-center justify-center text-xs font-black {{ $metrics['overall_pct'] >= 85 ? 'bg-emerald-500 text-white' : ($metrics['overall_pct'] >= 50 ? 'bg-amber-500 text-white' : 'bg-rose-500 text-white') }}">
          {{ $metrics['overall_pct'] }}%
        </div>
      </div>
    </div>

    <div class="w-full h-3 rounded-full bg-slate-100 overflow-hidden">
      <div class="h-full rounded-full transition-[transform,box-shadow,border-color,background-color,color] duration-500 {{ $metrics['overall_pct'] >= 85 ? 'bg-emerald-500' : ($metrics['overall_pct'] >= 50 ? 'bg-amber-500' : 'bg-[#16b3ac]') }}"
        style="width: {{ $metrics['overall_pct'] }}%"></div>
    </div>

    <!-- 3 Kartu Ranah -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
      @foreach($deficits as $d)
        @php
          $isMet = $d['shortfall'] <= 0;
        @endphp
        <div class="p-4 rounded-2xl border {{ $isMet ? 'border-emerald-200 bg-emerald-50/40' : 'border-slate-200 bg-slate-50/60' }} space-y-2.5 flex flex-col justify-between">
          <div class="space-y-1.5">
            <div class="flex items-center justify-between gap-2">
              <span class="text-xs font-extrabold text-slate-900">{{ $d['label'] }}</span>
              <span class="px-2.5 py-0.5 rounded-full text-[10px] font-extrabold whitespace-nowrap shrink-0 {{ $isMet ? 'bg-emerald-100 text-emerald-700' : 'bg-rose-100 text-rose-700' }}">
                {{ $isMet ? 'Terpenuhi' : 'Kurang ' . $d['shortfall'] . ' SKP' }}
              </span>
            </div>
            <div class="flex items-baseline justify-between">
              <span class="text-2xl font-black text-slate-900">{{ $d['achieved'] }} <span class="text-xs font-bold text-slate-500">SKP</span></span>
              <span class="text-[11px] text-slate-500 font-semibold">Min {{ $d['min_target'] }} &bull; Plafon {{ $d['max_cap'] }}</span>
            </div>
            <div class="w-full h-2 rounded-full bg-white border border-slate-200/80 overflow-hidden">
              <div class="h-full rounded-full {{ $isMet ? 'bg-emerald-500' : 'bg-[#16b3ac]' }}" style="width: {{ $d['pct_min'] }}%"></div>
            </div>
          </div>
          <p class="text-[11px] text-slate-500 leading-relaxed">{{ $d['desc'] }}</p>
        </div>
      @endforeach
    </div>
  </div>

  <!-- Proyeksi 5 Tahun & Riwayat Kegiatan Terbaru -->
  <div class="grid grid-cols-1 lg:grid-cols-12 gap-5">
    <!-- Ritme 5 Tahun -->
    <div class="lg:col-span-5 p-5 rounded-3xl bg-white border border-slate-200/90 shadow-2xs space-y-4">
      <div>
        <h3 class="text-sm font-extrabold text-slate-900">Proyeksi Pemenuhan 5 Tahun</h3>
        <p class="text-xs text-slate-500 mt-0.5">Posisi Anda saat ini: <strong>Tahun ke-{{ $metrics['current_year'] }}</strong></p>
      </div>
      <div class="grid grid-cols-2 sm:grid-cols-5 gap-2">
        @foreach($metrics['years'] as $yr)
          <div class="p-2.5 rounded-2xl border {{ $yr['state'] === 'CURRENT' ? 'border-[#16b3ac] bg-teal-50/70 ring-1 ring-[#16b3ac]' : 'border-slate-200 bg-slate-50/60' }} text-center space-y-1">
            <span class="text-[10px] font-black {{ $yr['state'] === 'CURRENT' ? 'text-[#0f8b85]' : 'text-slate-500' }} block">Thn {{ $yr['year'] }}</span>
            <span class="text-sm font-black text-slate-900 block">{{ (int) $yr['target'] }}</span>
            <span class="text-[11px] font-bold text-slate-400 block">SKP</span>
          </div>
        @endforeach
      </div>
      <div class="p-3.5 rounded-2xl bg-slate-50 border border-slate-200/80 flex items-center justify-between gap-2 text-xs">
        <div>
          <span class="font-bold text-slate-800 block">Status Berkas Masuk</span>
          <span class="text-[11px] text-slate-500">{{ $metrics['pending_docs'] }} berkas menunggu verifikasi ({{ $metrics['pending_credits'] }} SKP)</span>
        </div>
        <a href="{{ route('doctor.portal.documents') }}" class="shrink-0 text-xs font-extrabold text-[#16b3ac] hover:underline">Lihat Berkas &rarr;</a>
      </div>
    </div>

    <!-- Logbook Kegiatan SKP Terbaru -->
    <div class="lg:col-span-7 p-5 rounded-3xl bg-white border border-slate-200/90 shadow-2xs space-y-4">
      <div class="flex items-center justify-between gap-2">
        <div>
          <h3 class="text-sm font-extrabold text-slate-900">Riwayat Kegiatan SKP Terbaru</h3>
          <p class="text-xs text-slate-500 mt-0.5">Catatan kegiatan yang tercatat di sistem POGI.</p>
        </div>
        <a href="{{ route('doctor.portal.documents') }}" class="text-xs font-extrabold text-[#16b3ac] hover:underline shrink-0">Lihat Semua Berkas &rarr;</a>
      </div>

      @if($entries->isEmpty())
        <div class="p-8 rounded-2xl border border-dashed border-slate-200 bg-slate-50/60 text-center space-y-2">
          <span class="material-symbols-outlined text-3xl text-slate-300">history_edu</span>
          <p class="text-xs font-bold text-slate-700">Belum ada catatan kegiatan SKP yang tercatat</p>
          <p class="text-[11px] text-slate-500">Data berkas dan perolehan kredit SKP Anda dikelola oleh Admin PIC POGI pendamping.</p>
        </div>
      @else
        <div class="divide-y divide-slate-100">
          @foreach($entries->take(6) as $ent)
            @php
              $st = strtoupper((string) $ent->status);
              $stBadge = match ($st) {
                  'DONE' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                  'SUBMITTED', 'PENDING' => 'bg-amber-50 text-amber-800 border-amber-200',
                  'REJECTED' => 'bg-rose-50 text-rose-700 border-rose-200',
                  default => 'bg-slate-100 text-slate-600 border-slate-200',
              };
              $stLabel = match ($st) {
                  'DONE' => 'Disahkan',
                  'SUBMITTED', 'PENDING' => 'Menunggu Verifikasi',
                  'REJECTED' => 'Ditolak',
                  default => 'Draf',
              };
            @endphp
            <div class="py-2.5 flex flex-col sm:flex-row sm:items-center justify-between gap-2 sm:gap-3">
              <div class="min-w-0">
                <p class="text-xs font-bold text-slate-800 break-words sm:truncate">{{ $ent->title }}</p>
                <p class="text-[11px] text-slate-500 mt-0.5">
                  {{ ucfirst(strtolower((string) $ent->domain)) }} &bull;
                  {{ $ent->activity_date ? \Carbon\Carbon::parse($ent->activity_date)->format('d M Y') : '-' }}
                </p>
              </div>
              <div class="flex items-center justify-between sm:justify-end gap-2 shrink-0">
                <span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold border {{ $stBadge }}">{{ $stLabel }}</span>
                <span class="text-xs font-black text-[#16b3ac] w-14 text-right">+{{ (float) $ent->credit_amount }}</span>
              </div>
            </div>
          @endforeach
        </div>
      @endif
    </div>
  </div>
</div>

<!-- Modal Pengajuan SIP Mandiri Portal Dokter -->
<x-drawer-bottom
  id="portalSipModal"
  heading-tag="h3"
  title-id="portalSipModalTitle"
  title="Ajukan Pengurusan SIP Mandiri"
  subtitle="Permohonan diteruskan ke Admin PIC & POGI Cabang untuk diterbitkan Rekomendasi POGI."
  icon="verified_user"
  max-width="max-w-lg"
  close-action="closePortalSipModal()"
  close-aria-label="Tutup dialog"
  form-onsubmit="submitPortalSipApplication(event)"
  body-class="text-xs space-y-4"
>
      <div>
        <label for="portalSipTarget" class="block font-bold text-slate-700 mb-1">Slot SIP Praktik</label>
        <select id="portalSipTarget" onchange="syncPortalSipFacility()" class="w-full px-3 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs font-semibold">
          <option value="PRIMARY" data-facility="{{ $doctor->institution_name ?: '' }}" data-inst="{{ $doctor->primary_institution_id ?: '' }}">SIP-1 (Utama) — {{ $doctor->institution_name ?: 'RS Utama' }}</option>
          @foreach(($additionalSips ?? collect()) as $idx => $exSip)
            <option value="{{ $exSip->id }}" data-facility="{{ $exSip->facility_name ?: ($exSip->resolved_institution_name ?: '') }}" data-inst="{{ $exSip->institution_id ?: '' }}">SIP-{{ $idx + 2 }} (Tambahan) — {{ $exSip->facility_name ?: ($exSip->resolved_institution_name ?: '-') }}</option>
          @endforeach
          <option value="NEW_ADDITIONAL" data-facility="" data-inst="">+ Tambah Lokasi Praktik Baru (SIP-2 / SIP-3)</option>
        </select>
      </div>
      <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
        <div>
          <label for="portalSipType" class="block font-bold text-slate-700 mb-1">Jenis Permohonan</label>
          <select id="portalSipType" required class="w-full px-3 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs font-semibold">
            <option value="PERPANJANGAN">Perpanjangan SIP</option>
            <option value="BARU">Penerbitan SIP Baru</option>
            <option value="MUTASI_TEMPAT">Mutasi / Pindah Praktik</option>
          </select>
        </div>
        <div>
          <label for="portalSipFacility" class="block font-bold text-slate-700 mb-1">RS / Faskes Tujuan</label>
          <select id="portalSipInstId" onchange="const opt=this.options[this.selectedIndex];if(opt&&opt.dataset.name)document.getElementById('portalSipFacility').value=opt.dataset.name;" aria-label="Pilih RS terdaftar" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs font-semibold mb-1.5">
            <option value="">-- Pilih Faskes atau Isi Manual --</option>
            @foreach(($institutionsList ?? collect()) as $instOpt)
              <option value="{{ $instOpt->id }}" data-name="{{ $instOpt->name }}">{{ $instOpt->name }}</option>
            @endforeach
          </select>
          <input id="portalSipFacility" type="text" maxlength="180" value="{{ $doctor->institution_name ?: '' }}" placeholder="Nama RS / Klinik" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs" />
        </div>
      </div>
      <div>
        <label for="portalSipNotes" class="block font-bold text-slate-700 mb-1">Catatan Tambahan</label>
        <textarea id="portalSipNotes" rows="2" placeholder="Opsional: keterangan berkas atau jadwal praktik..." class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs"></textarea>
      </div>
  <x-slot:footer>
    <button type="button" onclick="closePortalSipModal()" class="px-3.5 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-xs cursor-pointer">Batal</button>
    <button type="submit" id="portalSipSubmitBtn" class="px-4 py-2 rounded-xl bg-[#16b3ac] hover:bg-[#129993] text-white font-extrabold text-xs cursor-pointer">Kirim Permohonan SIP</button>
  </x-slot:footer>
</x-drawer-bottom>

<script>
function openPortalSipModal() { document.getElementById('portalSipModal')?.classList.remove('hidden'); }
function closePortalSipModal() { document.getElementById('portalSipModal')?.classList.add('hidden'); }
function syncPortalSipFacility() {
  const sel = document.getElementById('portalSipTarget');
  if (!sel) return;
  const opt = sel.options[sel.selectedIndex];
  const facInput = document.getElementById('portalSipFacility');
  const instSel = document.getElementById('portalSipInstId');
  const typeSel = document.getElementById('portalSipType');
  if (opt && facInput) facInput.value = opt.dataset.facility || '';
  if (opt && instSel) instSel.value = opt.dataset.inst || '';
  if (sel.value === 'NEW_ADDITIONAL' && typeSel) typeSel.value = 'BARU';
}
async function submitPortalSipApplication(e) {
  e.preventDefault();
  const btn = document.getElementById('portalSipSubmitBtn');
  if (btn) btn.disabled = true;
  const targetVal = document.getElementById('portalSipTarget')?.value || 'PRIMARY';
  try {
    const res = await fetch('{{ route("doctor.portal.sip.store") }}', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
      body: JSON.stringify({
        application_type: document.getElementById('portalSipType')?.value || 'PERPANJANGAN',
        target_practice_sip_id: targetVal || null,
        institution_id: document.getElementById('portalSipInstId')?.value || null,
        facility_name: document.getElementById('portalSipFacility')?.value || '',
        notes: document.getElementById('portalSipNotes')?.value || '',
      }),
    });
    const data = await res.json();
    if (res.ok && data.success) {
      if (typeof showToast === 'function') showToast(data.message || 'Permohonan SIP berhasil diajukan.', 'success');
      window.location.reload();
    } else if (typeof showToast === 'function') {
      showToast(data.message || 'Gagal mengajukan SIP.', 'error');
    }
  } catch (err) {
    if (typeof showToast === 'function') showToast('Kendala koneksi saat mengirim permohonan SIP.', 'error');
  } finally {
    if (btn) btn.disabled = false;
  }
}
</script>
@endsection
