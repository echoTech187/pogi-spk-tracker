@extends('layouts.app')

@section('title', 'Detail Cabang - ' . ($branch->branch_name ?? 'Cabang POGI'))
@section('content')
<div class="space-y-4">
  <!-- Profil Cabang POGI -->
  <div class="neu-surface p-4 sm:p-6 rounded-2xl space-y-4">
    <div class="flex items-start justify-between gap-3 flex-wrap">
      <div class="flex items-start gap-3 min-w-0 flex-1">
        <a href="{{ url('/provinces') }}" onclick="if(window.history.length>1){event.preventDefault();window.history.back();}" aria-label="Kembali" class="w-10 h-10 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 inline-flex items-center justify-center shrink-0 transition">
          <span class="material-symbols-outlined text-xl" aria-hidden="true">chevron_left</span>
        </a>
      <div class="min-w-0 flex-1 space-y-1">
        <div class="flex flex-wrap items-center gap-2">
          <h1 class="text-lg sm:text-xl font-black text-slate-900 leading-snug">{{ $branch->branch_name }}</h1>
          @if(!empty($branch->branch_code))
            <span class="px-2.5 py-0.5 rounded-full bg-teal-50 text-[#0f766e] border border-teal-200 text-[10px] font-mono font-extrabold">
              {{ $branch->branch_code }}
            </span>
          @endif
        </div>
        <div class="text-xs font-semibold text-emerald-700">
          {{ $branch->chair_name ?: '-' }}
          @if(!empty($branch->chair_title))
            <span class="text-slate-400 font-normal">&bull; {{ $branch->chair_title }}</span>
          @endif
        </div>
        <div class="flex flex-wrap items-center gap-x-3 gap-y-1 text-xs text-slate-500 pt-0.5">
          @if(!empty($branch->province_name))
            <span>{{ $branch->province_name }}</span>
          @endif
          @if(!empty($branch->phone))
            <span class="inline-flex items-center gap-1">
              <span class="material-symbols-outlined text-[14px] text-slate-400" aria-hidden="true">call</span>
              <span>{{ $branch->phone }}</span>
            </span>
          @endif
          @if(!empty($branch->email))
            <span class="inline-flex items-center gap-1">
              <span class="material-symbols-outlined text-[14px] text-slate-400" aria-hidden="true">mail</span>
              <span>{{ $branch->email }}</span>
            </span>
          @endif
        </div>
        @if(!empty($branch->address))
          <p class="text-xs text-slate-500 leading-relaxed pt-1">{{ $branch->address }}</p>
        @endif
      </div>
      </div>
      <a href="{{ url('/doctors?branch_id=' . urlencode((string) $branch->id)) }}" class="h-10 px-3.5 rounded-xl bg-[#16b3ac] hover:bg-[#129993] text-white text-xs font-extrabold inline-flex items-center gap-1.5 shadow-xs transition shrink-0">
        <span class="material-symbols-outlined text-base" aria-hidden="true">group</span>
        <span>Lihat Dokter ({{ $metrics['total'] }})</span>
      </a>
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
        <span class="text-slate-500">Kepatuhan 160 SKP Cabang</span>
        <span class="font-mono text-slate-800">{{ number_format($metrics['completionRate'], 1) }}%</span>
      </div>
      <div class="w-full h-2 rounded-full bg-slate-200/75 overflow-hidden">
        <div class="h-2 rounded-full {{ $metrics['completionRate'] >= 85 ? 'bg-emerald-600' : ($metrics['completionRate'] >= 50 ? 'bg-amber-500' : 'bg-rose-600') }}" style="width: {{ $metrics['completionRate'] }}%"></div>
      </div>
    </div>
  </div>

  <!-- Faskes Jejaring di Cabang -->
  @if($institutions->isNotEmpty())
  <div class="neu-surface p-4 sm:p-5 rounded-2xl space-y-3">
    <h2 class="text-sm font-black text-slate-900">Faskes Jejaring ({{ $institutions->count() }})</h2>
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-2.5">
      @foreach($institutions as $inst)
        <a href="{{ route('institutions.show', ['id' => $inst->id]) }}" class="p-3 rounded-xl bg-white border border-slate-200/90 hover:border-[#16b3ac] transition flex items-center justify-between gap-2">
          <div class="min-w-0">
            <div class="font-bold text-slate-900 text-xs truncate">{{ $inst->name }}</div>
            <div class="text-[10px] text-slate-500 truncate">{{ $inst->institution_type ?: 'Faskes' }} &bull; {{ $inst->city ?: '-' }}</div>
          </div>
          <span class="material-symbols-outlined text-base text-slate-400 shrink-0" aria-hidden="true">chevron_right</span>
        </a>
      @endforeach
    </div>
  </div>
  @endif

  <!-- Daftar Dokter di Cabang Ini -->
  <div class="neu-surface p-4 sm:p-5 rounded-2xl space-y-3">
    <h2 class="text-sm font-black text-slate-900">Dokter Sp.OG Cabang Ini ({{ $metrics['total'] }})</h2>

    @if($doctors->isEmpty())
      <div class="py-8 text-center text-xs text-slate-400 font-semibold">
        Belum ada dokter yang terdaftar pada cabang ini.
      </div>
    @else
      <div class="hidden md:block overflow-x-auto">
        <table class="w-full text-left text-xs">
          <thead class="bg-slate-50 border-b border-slate-200 text-slate-500 font-extrabold uppercase text-[10px]">
            <tr>
              <th class="py-3 px-3" scope="col">Dokter</th>
              <th class="py-3 px-3" scope="col">Faskes Utama</th>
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
                  <div class="text-[11px] text-slate-400 font-mono">STR: {{ $doc->str_number ?: '-' }}</div>
                </td>
                <td class="py-3 px-3 text-xs text-slate-700">{{ $doc->institution_name ?: '-' }}</td>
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
                <div class="text-[11px] text-slate-500 truncate mt-0.5">{{ $doc->institution_name ?: '-' }}</div>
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
