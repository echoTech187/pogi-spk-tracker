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
  $sipStageLabel = match (strtoupper((string) ($latestSip?->stage ?? ''))) {
      'PENGAJUAN' => 'Pengajuan Masuk',
      'VERIFIKASI_BERKAS' => 'Verifikasi Berkas POGI',
      'REKOMENDASI_POGI' => 'Rekomendasi POGI Terbit',
      'PROSES_DINKES' => 'Diproses Dinas Kesehatan',
      'TERBIT' => 'SIP Baru Terbit',
      'DITOLAK' => 'Perlu Revisi Berkas',
      default => 'Belum ada pengajuan SIP',
  };
@endphp

<div class="max-w-7xl mx-auto space-y-5 sm:space-y-6">
  <!-- Header Sambutan & Identitas Dokter -->
  <div class="p-5 sm:p-6 rounded-3xl bg-white border border-slate-200/90 shadow-2xs space-y-5">
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 border-b border-slate-100 pb-5">
      <div class="flex items-start sm:items-center gap-3.5 sm:gap-4 min-w-0">
        <div class="w-14 h-14 sm:w-16 sm:h-16 rounded-2xl bg-[#16b3ac] text-white font-black text-xl flex items-center justify-center shrink-0 shadow-xs ring-4 ring-emerald-50">
          {{ $initials }}
        </div>
        <div class="min-w-0">
          <div class="flex items-center gap-1.5 flex-wrap mb-1">
            <span class="px-2.5 py-0.5 rounded-lg bg-emerald-50 text-[#16b3ac] border border-emerald-200 font-mono text-xs font-black">{{ $pogiId }}</span>
            <span class="px-2.5 py-0.5 rounded-full text-xs font-extrabold inline-flex items-center gap-1 {{ $metrics['is_complete'] ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-rose-50 text-rose-700 border border-rose-200' }}">
              <span class="w-2 h-2 rounded-full {{ $metrics['is_complete'] ? 'bg-emerald-500' : 'bg-rose-500' }}"></span>
              <span>{{ $metrics['is_complete'] ? 'Terpenuhi (160 SKP)' : 'Belum Terpenuhi' }}</span>
            </span>
          </div>
          <h1 class="text-lg sm:text-2xl font-black text-slate-900 tracking-tight truncate">{{ $doctor->full_name }}</h1>
          <p class="text-xs text-slate-500 font-medium mt-0.5">
            {{ $doctor->specialization_title ?? 'Dokter Spesialis Obstetri & Ginekologi' }} &bull; Siklus {{ $metrics['cycle_start'] }} s/d {{ $metrics['cycle_end'] }}
          </p>
        </div>
      </div>

      <div class="flex items-center gap-2 flex-wrap shrink-0">
        <a href="{{ route('doctor.portal.documents', ['upload' => 1]) }}"
          class="px-4 py-2.5 rounded-xl bg-[#16b3ac] hover:bg-[#129993] text-white text-xs font-extrabold shadow-xs transition inline-flex items-center gap-1.5">
          <span class="material-symbols-outlined text-base">cloud_upload</span>
          <span>Unggah Bukti SKP</span>
        </a>
        <a href="{{ route('doctor.portal.deficits') }}"
          class="px-3.5 py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold transition inline-flex items-center gap-1.5">
          <span class="material-symbols-outlined text-base text-[#16b3ac]">fact_check</span>
          <span>Cek Kekurangan</span>
        </a>
        <a href="{{ route('doctor.portal.consent') }}"
          class="px-3.5 py-2.5 rounded-xl {{ !empty($metrics['has_active_consent']) ? 'bg-emerald-50 text-emerald-800 border border-emerald-200 hover:bg-emerald-100' : 'bg-amber-50 text-amber-800 border border-amber-200 hover:bg-amber-100' }} text-xs font-extrabold transition inline-flex items-center gap-1.5">
          <span class="material-symbols-outlined text-base">draw</span>
          <span>{{ !empty($metrics['has_active_consent']) ? 'Surat Akses Kemenkes Aktif' : 'TTD Surat Akses Kemenkes' }}</span>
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
        <span class="font-extrabold text-slate-900 text-xs sm:text-sm mt-1 block truncate">{{ $doctor->institution_name ?: '-' }}</span>
        <span class="text-[11px] text-slate-500 mt-0.5 block">{{ $doctor->branch_name ?: ('POGI Cabang ' . ($doctor->province_name ?? '-')) }}</span>
      </div>
      <div class="p-3.5 rounded-2xl bg-slate-50 border border-slate-200/80 flex items-center justify-between gap-2">
        <div class="min-w-0">
          <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 block">Admin PIC Pendamping</span>
          <span class="font-extrabold text-slate-900 text-xs sm:text-sm mt-1 block truncate">{{ $doctor->assigned_pic_name ?: 'Sekretariat POGI' }}</span>
          <span class="text-[11px] text-slate-500 mt-0.5 block truncate">{{ $sipStageLabel }}</span>
        </div>
        @if($picWaDigits)
          <a href="https://wa.me/{{ $picWaDigits }}" target="_blank" rel="noopener noreferrer"
            class="shrink-0 px-2.5 py-1.5 rounded-xl bg-white hover:bg-emerald-50 text-emerald-700 border border-emerald-200 text-[11px] font-bold transition">
            Chat PIC
          </a>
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
      <div class="h-full rounded-full transition-all duration-500 {{ $metrics['overall_pct'] >= 85 ? 'bg-emerald-500' : ($metrics['overall_pct'] >= 50 ? 'bg-amber-500' : 'bg-[#16b3ac]') }}"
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
              <span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold {{ $isMet ? 'bg-emerald-100 text-emerald-700' : 'bg-rose-100 text-rose-700' }}">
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
      <div class="grid grid-cols-5 gap-2">
        @foreach($metrics['years'] as $yr)
          <div class="p-2.5 rounded-2xl border {{ $yr['state'] === 'CURRENT' ? 'border-[#16b3ac] bg-teal-50/70 ring-1 ring-[#16b3ac]' : 'border-slate-200 bg-slate-50/60' }} text-center space-y-1">
            <span class="text-[10px] font-black {{ $yr['state'] === 'CURRENT' ? 'text-[#0f8b85]' : 'text-slate-500' }} block">Thn {{ $yr['year'] }}</span>
            <span class="text-sm font-black text-slate-900 block">{{ (int) $yr['target'] }}</span>
            <span class="text-[9px] font-bold text-slate-400 block">SKP</span>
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
        <a href="{{ route('doctor.portal.documents') }}" class="text-xs font-extrabold text-[#16b3ac] hover:underline shrink-0">Kelola Berkas &rarr;</a>
      </div>

      @if($entries->isEmpty())
        <div class="p-8 rounded-2xl border border-dashed border-slate-200 bg-slate-50/60 text-center space-y-2">
          <span class="material-symbols-outlined text-3xl text-slate-300">history_edu</span>
          <p class="text-xs font-bold text-slate-700">Belum ada catatan kegiatan SKP yang diajukan</p>
          <p class="text-[11px] text-slate-500">Unggah tautan Google Drive sertifikat atau logbook Anda agar dapat diverifikasi oleh Admin POGI.</p>
          <div class="pt-1">
            <a href="{{ route('doctor.portal.documents', ['upload' => 1]) }}" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-[#16b3ac] hover:bg-[#129993] text-white text-xs font-extrabold transition">
              <span class="material-symbols-outlined text-sm">cloud_upload</span>
              <span>Unggah Bukti Pertama</span>
            </a>
          </div>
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
            <div class="py-2.5 flex items-center justify-between gap-3">
              <div class="min-w-0">
                <p class="text-xs font-bold text-slate-800 truncate">{{ $ent->title }}</p>
                <p class="text-[11px] text-slate-500 mt-0.5">
                  {{ ucfirst(strtolower((string) $ent->domain)) }} &bull;
                  {{ $ent->activity_date ? \Carbon\Carbon::parse($ent->activity_date)->format('d M Y') : '-' }}
                </p>
              </div>
              <div class="flex items-center gap-2 shrink-0">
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
@endsection
