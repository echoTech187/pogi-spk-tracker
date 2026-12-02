@extends('layouts.app')

@section('title', 'Detektor Kekurangan SKP - Portal Mandiri Dokter Sp.OG | POGI SKP Tracker')

@section('content')
<div class="max-w-7xl mx-auto space-y-5 sm:space-y-6">
  <!-- Banner Status Kepatuhan KMK 1111/2026 -->
  <div class="p-5 sm:p-6 rounded-3xl border shadow-2xs flex flex-col md:flex-row md:items-center justify-between gap-4 {{ $metrics['is_complete'] ? 'bg-emerald-50/70 border-emerald-200' : 'bg-white border-slate-200/90' }}">
    <div class="flex items-start sm:items-center gap-3.5">
      <div class="w-12 h-12 rounded-2xl {{ $metrics['is_complete'] ? 'bg-emerald-500 text-white' : 'bg-amber-500 text-white' }} flex items-center justify-center shadow-xs shrink-0">
        <span class="material-symbols-outlined text-2xl">fact_check</span>
      </div>
      <div>
        <div class="flex items-center gap-2 flex-wrap">
          <h1 class="text-lg sm:text-xl font-black text-slate-900">Detektor Kekurangan SKP (KMK 1111/2026)</h1>
          <span class="px-2.5 py-0.5 rounded-full text-[10px] font-extrabold {{ $metrics['is_complete'] ? 'bg-emerald-100 text-emerald-700' : 'bg-rose-100 text-rose-700' }}">
            {{ $metrics['is_complete'] ? 'Memenuhi Syarat SIP' : 'Kurang ' . $metrics['short_total'] . ' SKP' }}
          </span>
        </div>
        <p class="text-xs text-slate-600 mt-1">
          Analisis otomatis kecukupan minimum 3 ranah wajib ({{ $reg->regulation_name ?? 'KMK No. HK.01.07/MENKES/1111/2026' }}):
          Pembelajaran 20%–40%, Pelayanan 60%–80%, dan Pengabdian 2%–10%.
        </p>
      </div>
    </div>

    <div class="flex items-center gap-2 shrink-0">
      <a href="{{ route('doctor.portal.documents', ['upload' => 1]) }}"
        class="px-4 py-2.5 rounded-xl bg-[#16b3ac] hover:bg-[#129993] text-white text-xs font-extrabold shadow-xs transition inline-flex items-center gap-1.5">
        <span class="material-symbols-outlined text-base">cloud_upload</span>
        <span>Unggah Bukti SKP</span>
      </a>
      <a href="{{ route('events') }}"
        class="px-3.5 py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold transition inline-flex items-center gap-1">
        <span>Cari Kegiatan</span>
        <span class="material-symbols-outlined text-sm">arrow_forward</span>
      </a>
    </div>
  </div>

  <!-- Analisis Gap 3 Ranah Wajib -->
  <div class="grid grid-cols-1 lg:grid-cols-3 gap-4">
    @foreach($deficits as $d)
      @php
        $hasGap = $d['shortfall'] > 0;
      @endphp
      <div class="p-5 rounded-3xl bg-white border {{ $hasGap ? 'border-rose-200' : 'border-emerald-200' }} shadow-2xs flex flex-col justify-between gap-4">
        <div class="space-y-3">
          <div class="flex items-start justify-between gap-2">
            <div>
              <span class="text-[10px] font-black uppercase tracking-wider {{ $hasGap ? 'text-rose-600' : 'text-emerald-600' }} block">
                {{ $hasGap ? 'Butuh Pemenuhan' : 'Batas Minimal Terpenuhi' }}
              </span>
              <h2 class="text-sm font-extrabold text-slate-900 mt-0.5">{{ $d['label'] }}</h2>
            </div>
            <span class="px-2.5 py-1 rounded-full text-[11px] font-black {{ $hasGap ? 'bg-rose-50 text-rose-700 border border-rose-200' : 'bg-emerald-50 text-emerald-700 border border-emerald-200' }}">
              {{ $hasGap ? '-' . $d['shortfall'] . ' SKP' : 'Aman' }}
            </span>
          </div>

          <div class="grid grid-cols-3 gap-2 text-center text-xs bg-slate-50 p-3 rounded-2xl border border-slate-100">
            <div>
              <span class="text-[10px] text-slate-400 font-semibold block">Capaian</span>
              <span class="font-black text-slate-900">{{ $d['achieved'] }}</span>
            </div>
            <div>
              <span class="text-[10px] text-slate-400 font-semibold block">Min Wajib</span>
              <span class="font-extrabold text-[#16b3ac]">{{ $d['min_target'] }}</span>
            </div>
            <div>
              <span class="text-[10px] text-slate-400 font-semibold block">Plafon Max</span>
              <span class="font-bold text-slate-600">{{ $d['max_cap'] }}</span>
            </div>
          </div>

          <div>
            <div class="flex items-center justify-between text-[11px] font-bold mb-1">
              <span class="text-slate-600">Progress Batas Minimal</span>
              <span class="{{ $hasGap ? 'text-rose-700' : 'text-emerald-700' }}">{{ $d['pct_min'] }}%</span>
            </div>
            <div class="w-full h-2.5 rounded-full bg-slate-100 overflow-hidden">
              <div class="h-full rounded-full {{ $hasGap ? 'bg-rose-500' : 'bg-emerald-500' }}" style="width: {{ $d['pct_min'] }}%"></div>
            </div>
          </div>

          <p class="text-xs text-slate-500 leading-relaxed">{{ $d['desc'] }}</p>
        </div>

        <a href="{{ route('doctor.portal.documents', ['upload' => 1, 'category' => $d['category_param']]) }}"
          class="w-full py-2.5 px-3.5 rounded-xl {{ $hasGap ? 'bg-[#16b3ac] hover:bg-[#129993] text-white' : 'bg-slate-100 hover:bg-slate-200 text-slate-700' }} text-xs font-extrabold transition flex items-center justify-center gap-1.5">
          <span class="material-symbols-outlined text-sm">add_circle</span>
          <span>Unggah Bukti {{ $d['category_param'] }}</span>
        </a>
      </div>
    @endforeach
  </div>

  <!-- Rekomendasi Kegiatan Ilmiah Penambah SKP -->
  <div class="p-5 sm:p-6 rounded-3xl bg-white border border-slate-200/90 shadow-2xs space-y-4">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
      <div>
        <h3 class="text-sm sm:text-base font-extrabold text-slate-900">Rekomendasi Kegiatan Ilmiah Terakreditasi</h3>
        <p class="text-xs text-slate-500 mt-0.5">Kegiatan resmi POGI &amp; Kemenkes untuk mengejar kekurangan kredit ranah Anda.</p>
      </div>
      <a href="{{ route('events') }}" class="text-xs font-extrabold text-[#16b3ac] hover:underline shrink-0">Lihat Semua Kegiatan Ilmiah &rarr;</a>
    </div>

    @if($recommendedEvents->isEmpty())
      <div class="p-6 rounded-2xl border border-dashed border-slate-200 bg-slate-50/70 text-center text-xs text-slate-500">
        Belum ada jadwal kegiatan ilmiah yang tersedia untuk kategori kekurangan Anda saat ini.
      </div>
    @else
      <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
        @foreach($recommendedEvents as $ev)
          <div class="p-4 rounded-2xl border border-slate-200/90 hover:border-teal-300 transition flex items-start justify-between gap-3 bg-slate-50/40">
            <div class="min-w-0">
              <div class="flex items-center gap-1.5 flex-wrap mb-1">
                <span class="px-2 py-0.5 rounded-md bg-teal-50 text-[#0f8b85] border border-teal-200 text-[10px] font-bold">
                  {{ $ev->category_name ?: 'Kegiatan Ilmiah' }}
                </span>
                <span class="text-[11px] text-slate-400 font-semibold">
                  {{ $ev->event_date ? \Carbon\Carbon::parse($ev->event_date)->format('d M Y') : '-' }}
                </span>
              </div>
              <p class="text-xs sm:text-sm font-extrabold text-slate-900">{{ $ev->title }}</p>
              <p class="text-[11px] text-slate-500 mt-0.5">{{ $ev->organizer ?: 'PP POGI' }}</p>
            </div>
            <div class="shrink-0 text-right">
              <span class="inline-block px-2.5 py-1 rounded-xl bg-emerald-50 text-emerald-700 border border-emerald-200 text-xs font-black">
                +{{ (float) $ev->credit_value }} SKP
              </span>
            </div>
          </div>
        @endforeach
      </div>
    @endif
  </div>
</div>
@endsection
