@extends('layouts.app')

@section('title', 'Detail Faskes - ' . ($institution->name ?? 'Faskes'))
@section('content')
<div class="space-y-4">
  <div class="flex items-center justify-between gap-2">
    <a href="{{ url('/doctors') }}" class="inline-flex items-center gap-1.5 px-3 py-2 rounded-xl bg-white border border-slate-200/90 hover:bg-slate-50 text-slate-700 text-xs font-bold shadow-2xs transition">
      <span class="material-symbols-outlined text-base" aria-hidden="true">arrow_back</span>
      <span>Kembali ke Direktori</span>
    </a>
    <span class="px-2.5 py-1 rounded-full bg-teal-50 text-[#0f766e] border border-teal-200 text-[11px] font-extrabold">
      {{ $institution->institution_type ?: 'Faskes Jejaring' }}
    </span>
  </div>

  <!-- Profil Rumah Sakit / Faskes -->
  <div class="neu-surface p-4 sm:p-6 rounded-2xl space-y-4">
    <div class="flex items-start gap-3.5">
      <div class="neu-icon-well w-12 h-12 rounded-2xl flex items-center justify-center text-[#16b3ac] shrink-0">
        <span class="material-symbols-outlined text-2xl" aria-hidden="true">local_hospital</span>
      </div>
      <div class="min-w-0 flex-1 space-y-1">
        <h1 class="text-lg sm:text-xl font-black text-slate-900 leading-snug">{{ $institution->name }}</h1>
        <div class="flex flex-wrap items-center gap-x-3 gap-y-1 text-xs text-slate-600">
          @if(!empty($institution->code))
            <span class="font-mono font-bold text-slate-500">Kode: {{ $institution->code }}</span>
          @endif
          <span>{{ $institution->city ?: ($institution->province_name ?: '-') }}</span>
          @if(!empty($institution->branch_name))
            <a href="{{ route('branches.show', ['id' => $institution->branch_id]) }}" class="font-bold text-[#0f766e] hover:underline">
              {{ $institution->branch_name }}
            </a>
          @endif
        </div>
        @if(!empty($institution->address))
          <p class="text-xs text-slate-500 leading-relaxed pt-1">{{ $institution->address }}</p>
        @endif
      </div>
    </div>

    <!-- Ringkasan Kepatuhan -->
    <div class="grid grid-cols-3 gap-2.5 text-center">
      <div class="p-3 rounded-xl bg-slate-50/90 border border-slate-200/70">
        <div class="text-[10px] font-bold uppercase tracking-wide text-slate-500">Total</div>
        <div class="text-lg font-black text-slate-900 mt-0.5 tabular-nums">{{ $metrics['total'] }}</div>
      </div>
      <div class="p-3 rounded-xl bg-emerald-50/60 border border-emerald-200/60">
        <div class="text-[10px] font-bold uppercase tracking-wide text-emerald-800">Tuntas</div>
        <div class="text-lg font-black text-emerald-700 mt-0.5 tabular-nums">{{ $metrics['complete'] }}</div>
      </div>
      <div class="p-3 rounded-xl {{ $metrics['incomplete'] > 0 ? 'bg-amber-50/60 border border-amber-200/60' : 'bg-slate-50/90 border border-slate-200/70' }}">
        <div class="text-[10px] font-bold uppercase tracking-wide {{ $metrics['incomplete'] > 0 ? 'text-amber-800' : 'text-slate-500' }}">Belum</div>
        <div class="text-lg font-black {{ $metrics['incomplete'] > 0 ? 'text-amber-600' : 'text-slate-400' }} mt-0.5 tabular-nums">{{ $metrics['incomplete'] }}</div>
      </div>
    </div>

    <div class="space-y-1">
      <div class="flex items-center justify-between text-xs font-bold">
        <span class="text-slate-500">Kepatuhan 160 SKP Faskes</span>
        <span class="font-mono text-slate-800">{{ number_format($metrics['completionRate'], 1) }}%</span>
      </div>
      <div class="w-full h-2 rounded-full bg-slate-200/75 overflow-hidden">
        <div class="h-2 rounded-full {{ $metrics['completionRate'] >= 85 ? 'bg-emerald-600' : ($metrics['completionRate'] >= 50 ? 'bg-amber-500' : 'bg-rose-600') }}" style="width: {{ $metrics['completionRate'] }}%"></div>
      </div>
    </div>
  </div>

  <!-- Daftar Dokter di Faskes Ini -->
  <div class="neu-surface p-4 sm:p-5 rounded-2xl space-y-3">
    <div class="flex items-center justify-between">
      <h2 class="text-sm font-black text-slate-900">Dokter Sp.OG di Faskes Ini ({{ $metrics['total'] }})</h2>
    </div>

    @if($doctors->isEmpty())
      <div class="py-8 text-center text-xs text-slate-400 font-semibold">
        Belum ada dokter yang terdaftar pada faskes ini.
      </div>
    @else
      <div class="hidden md:block overflow-x-auto">
        <table class="w-full text-left text-xs">
          <thead class="bg-slate-50 border-b border-slate-200 text-slate-500 font-extrabold uppercase text-[10px]">
            <tr>
              <th class="py-3 px-3" scope="col">Dokter</th>
              <th class="py-3 px-3" scope="col">No. STR / SIP</th>
              <th class="py-3 px-3" scope="col">PIC Pengelola</th>
              <th class="py-3 px-3 text-center" scope="col">Capaian SKP</th>
              <th class="py-3 px-3 text-center" scope="col">Status</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-slate-100">
            @foreach($doctors as $doc)
              @php $isDone = strtoupper((string) ($doc->status ?? '')) === 'COMPLETE'; @endphp
              <tr onclick="window.location.href='{{ url('/doctor-detail?id=' . urlencode((string) $doc->id)) }}'" class="hover:bg-slate-50 transition cursor-pointer">
                <td class="py-3 px-3">
                  <div class="font-bold text-slate-900">{{ $doc->full_name }}</div>
                  <div class="text-[11px] text-slate-400 font-mono">{{ $doc->npa_pogi ?: '-' }}</div>
                </td>
                <td class="py-3 px-3 text-[11px] font-mono text-slate-600">
                  <div>STR: {{ $doc->str_number ?: '-' }}</div>
                  <div>SIP: {{ $doc->sip_number ?: '-' }}</div>
                </td>
                <td class="py-3 px-3 text-xs font-semibold text-slate-700">{{ $doc->pic_name ?: '-' }}</td>
                <td class="py-3 px-3 text-center font-mono font-bold text-slate-800">
                  {{ number_format((float) ($doc->achieved_total_credits ?? 0), 1) }} / {{ number_format((float) ($doc->target_total_credits ?? 160), 0) }}
                </td>
                <td class="py-3 px-3 text-center">
                  <span class="px-2 py-0.5 rounded-full text-[10px] font-bold border {{ $isDone ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : 'bg-amber-50 text-amber-800 border-amber-200' }}">
                    {{ $isDone ? 'Tuntas' : 'Belum Tuntas' }}
                  </span>
                </td>
              </tr>
            @endforeach
          </tbody>
        </table>
      </div>

      <div class="md:hidden space-y-2.5">
        @foreach($doctors as $doc)
          @php $isDone = strtoupper((string) ($doc->status ?? '')) === 'COMPLETE'; @endphp
          <a href="{{ url('/doctor-detail?id=' . urlencode((string) $doc->id)) }}" class="block p-3.5 rounded-2xl bg-white border border-slate-200/90 shadow-2xs space-y-2 hover:border-[#16b3ac] transition">
            <div class="flex items-start justify-between gap-2">
              <div class="min-w-0">
                <div class="font-extrabold text-slate-900 text-xs">{{ $doc->full_name }}</div>
                <div class="text-[10px] font-mono text-slate-400 mt-0.5">STR: {{ $doc->str_number ?: '-' }}</div>
              </div>
              <span class="px-2 py-0.5 rounded-full text-[10px] font-bold border shrink-0 {{ $isDone ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : 'bg-amber-50 text-amber-800 border-amber-200' }}">
                {{ $isDone ? 'Tuntas' : 'Belum' }}
              </span>
            </div>
            <div class="flex items-center justify-between text-[11px] text-slate-500 pt-1 border-t border-slate-100">
              <span>PIC: <strong class="text-slate-700">{{ $doc->pic_name ?: '-' }}</strong></span>
              <span class="font-mono font-bold text-slate-800">{{ number_format((float) ($doc->achieved_total_credits ?? 0), 1) }} / {{ number_format((float) ($doc->target_total_credits ?? 160), 0) }} SKP</span>
            </div>
          </a>
        @endforeach
      </div>
    @endif
  </div>
</div>
@endsection
