@extends('layouts.app')

@section('title', 'Detail Permohonan SIP - ' . ($application->application_code ?? 'SIP'))
@section('content')
@php
  $allStages = $stages ?? [];
  $currentStage = (string) ($application->stage ?? 'PENGAJUAN');
  $stageMeta = $allStages[$currentStage] ?? ['label' => $currentStage, 'badge' => 'bg-slate-100 text-slate-700 border-slate-200', 'desc' => ''];
  $canAdvance = \App\Support\Rbac::can('btn.sip.advance');
  $achieved = (float) ($application->achieved_total_credits ?? 0);
  $target = (float) ($application->target_total_credits ?? 160);
  $pct = $target > 0 ? min(100, round(($achieved / $target) * 100, 1)) : 0;
@endphp

<div class="space-y-4">
  <div class="flex items-center justify-between gap-2">
    <a href="{{ url('/sip') }}" class="inline-flex items-center gap-1.5 px-3 py-2 rounded-xl bg-white border border-slate-200/90 hover:bg-slate-50 text-slate-700 text-xs font-bold shadow-2xs transition">
      <span class="material-symbols-outlined text-base" aria-hidden="true">arrow_back</span>
      <span>Kembali ke Daftar SIP</span>
    </a>
    <span class="px-2.5 py-1 rounded-full border text-[11px] font-bold {{ $stageMeta['badge'] ?? 'bg-slate-100 text-slate-700 border-slate-200' }}">
      {{ $stageMeta['label'] ?? $currentStage }}
    </span>
  </div>

  <!-- Ringkasan Permohonan SIP -->
  <div class="neu-surface p-4 sm:p-6 rounded-2xl space-y-4">
    <div class="flex items-start gap-3.5">
      <div class="neu-icon-well w-12 h-12 rounded-2xl flex items-center justify-center text-[#16b3ac] shrink-0">
        <span class="material-symbols-outlined text-2xl" aria-hidden="true">badge</span>
      </div>
      <div class="min-w-0 flex-1 space-y-1">
        <div class="flex flex-wrap items-center gap-2">
          <h1 class="text-lg sm:text-xl font-black text-slate-900 font-mono">{{ $application->application_code }}</h1>
          <span class="px-2 py-0.5 rounded-full bg-teal-50 text-[#0f766e] border border-teal-200 text-[10px] font-extrabold uppercase">
            {{ $application->application_type ?: 'PERPANJANGAN' }}
          </span>
        </div>
        <div class="text-xs text-slate-600">
          Dokter:
          <a href="{{ url('/doctor-detail?id=' . urlencode((string) $application->doctor_id)) }}" class="font-extrabold text-[#0f766e] hover:underline">
            {{ $application->doctor_name }}
          </a>
        </div>
        <div class="flex flex-wrap items-center gap-x-3 gap-y-1 text-xs text-slate-500">
          <span>{{ $application->facility_name ?: '-' }}</span>
          @if(!empty($application->branch_name))
            <span>&bull; {{ $application->branch_name }}</span>
          @endif
        </div>
      </div>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5 text-xs">
      <div class="p-3 rounded-xl bg-slate-50/90 border border-slate-200/70">
        <div class="text-[10px] font-bold uppercase tracking-wide text-slate-500">Nomor STR</div>
        <div class="font-mono font-bold text-slate-900 mt-0.5">{{ $application->str_number ?: '-' }}</div>
      </div>
      <div class="p-3 rounded-xl bg-slate-50/90 border border-slate-200/70">
        <div class="text-[10px] font-bold uppercase tracking-wide text-slate-500">SIP Saat Ini</div>
        <div class="font-mono font-bold text-slate-900 mt-0.5">{{ $application->current_sip_number ?: '-' }}</div>
      </div>
      <div class="p-3 rounded-xl bg-emerald-50/60 border border-emerald-200/60">
        <div class="text-[10px] font-bold uppercase tracking-wide text-emerald-800">Capaian SKP</div>
        <div class="font-mono font-black text-emerald-700 mt-0.5">{{ number_format($achieved, 1) }} / {{ number_format($target, 0) }} ({{ $pct }}%)</div>
      </div>
    </div>
  </div>

  <!-- Proses Tahapan & Verifikasi SIP -->
  <div class="neu-surface p-4 sm:p-6 rounded-2xl space-y-4">
    <h2 class="text-sm font-black text-slate-900">Proses &amp; Pembaruan Tahapan SIP</h2>

    <form id="sipDetailAdvanceForm" class="space-y-4">
      <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs">
        <div class="sm:col-span-2">
          <label for="detailStageSelect" class="block font-bold text-slate-700 mb-1.5">Tahap Alur Pengurusan SIP</label>
          <select id="detailStageSelect" {{ $canAdvance ? '' : 'disabled' }} class="w-full px-3 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs font-bold text-slate-800 focus:bg-white focus:outline-none focus:border-[#16b3ac]">
            @foreach($allStages as $stageKey => $meta)
              <option value="{{ $stageKey }}" {{ $currentStage === $stageKey ? 'selected' : '' }}>{{ $meta['label'] ?? $stageKey }}</option>
            @endforeach
          </select>
        </div>

        <label class="flex items-center gap-2.5 p-3 rounded-xl bg-slate-50 border border-slate-200/80 cursor-pointer">
          <input type="checkbox" id="detailSkpVerified" {{ !empty($application->skp_verified) ? 'checked' : '' }} {{ $canAdvance ? '' : 'disabled' }} class="w-4 h-4 rounded text-[#16b3ac] border-slate-300" />
          <span class="font-bold text-slate-800 text-xs">Kecukupan 160 SKP Memenuhi</span>
        </label>

        <label class="flex items-center gap-2.5 p-3 rounded-xl bg-slate-50 border border-slate-200/80 cursor-pointer">
          <input type="checkbox" id="detailDocsComplete" {{ !empty($application->documents_complete) ? 'checked' : '' }} {{ $canAdvance ? '' : 'disabled' }} class="w-4 h-4 rounded text-[#16b3ac] border-slate-300" />
          <span class="font-bold text-slate-800 text-xs">Berkas STR &amp; Praktik Lengkap</span>
        </label>

        <div>
          <label for="detailRecNumber" class="block font-bold text-slate-700 mb-1.5">No. Surat Rekomendasi POGI</label>
          <input type="text" id="detailRecNumber" value="{{ $application->recommendation_letter_number ?? '' }}" {{ $canAdvance ? '' : 'disabled' }} placeholder="Otomatis jika dikosongkan" class="w-full px-3 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs font-mono text-slate-800 focus:bg-white focus:outline-none focus:border-[#16b3ac]" />
        </div>

        <div>
          <label for="detailDinkesNumber" class="block font-bold text-slate-700 mb-1.5">No. Berkas Dinkes / PTSP</label>
          <input type="text" id="detailDinkesNumber" value="{{ $application->dinkes_submission_number ?? '' }}" {{ $canAdvance ? '' : 'disabled' }} placeholder="Opsional saat proses PTSP" class="w-full px-3 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs font-mono text-slate-800 focus:bg-white focus:outline-none focus:border-[#16b3ac]" />
        </div>

        <div class="sm:col-span-2">
          <label for="detailNotes" class="block font-bold text-slate-700 mb-1.5">Catatan Verifikator / Progress</label>
          <textarea id="detailNotes" rows="3" {{ $canAdvance ? '' : 'disabled' }} class="w-full px-3 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs text-slate-800 focus:bg-white focus:outline-none focus:border-[#16b3ac]">{{ $application->notes ?? '' }}</textarea>
        </div>
      </div>

      @if($canAdvance)
      <div class="flex flex-col-reverse sm:flex-row items-stretch sm:items-center justify-end gap-2 pt-2 border-t border-slate-100">
        <a href="{{ url('/sip') }}" class="px-4 py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold text-center">Batal</a>
        <button type="submit" id="sipDetailSaveBtn" class="px-5 py-2.5 rounded-xl bg-[#16b3ac] hover:bg-[#129993] text-white text-xs font-extrabold shadow-xs inline-flex items-center justify-center gap-1.5 cursor-pointer">
          <span class="material-symbols-outlined text-base" aria-hidden="true">save</span>
          <span>Simpan Pembaruan</span>
        </button>
      </div>
      @endif
    </form>
  </div>
</div>
@endsection

@section('scripts')
<script>
document.getElementById('sipDetailAdvanceForm')?.addEventListener('submit', async function (e) {
  e.preventDefault();
  const btn = document.getElementById('sipDetailSaveBtn');
  const orig = btn ? btn.innerHTML : '';
  if (btn) {
    btn.disabled = true;
    btn.innerHTML = '<span class="material-symbols-outlined text-base animate-spin">progress_activity</span><span>Menyimpan...</span>';
  }
  try {
    const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';
    const res = await fetch("{{ url('/sip/applications/' . urlencode((string) $application->id) . '/stage') }}", {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        'Accept': 'application/json',
        'X-CSRF-TOKEN': csrf,
        'X-Requested-With': 'XMLHttpRequest',
      },
      body: JSON.stringify({
        stage: document.getElementById('detailStageSelect')?.value || 'PENGAJUAN',
        skp_verified: Boolean(document.getElementById('detailSkpVerified')?.checked),
        documents_complete: Boolean(document.getElementById('detailDocsComplete')?.checked),
        recommendation_letter_number: document.getElementById('detailRecNumber')?.value || '',
        dinkes_submission_number: document.getElementById('detailDinkesNumber')?.value || '',
        notes: document.getElementById('detailNotes')?.value || '',
      }),
    });
    const data = await res.json();
    if (!res.ok || !data.success) {
      throw new Error(data.message || 'Gagal memperbarui tahapan SIP.');
    }
    if (typeof showToast === 'function') showToast(data.message || 'Tahapan SIP diperbarui!', 'success');
    setTimeout(() => window.location.reload(), 600);
  } catch (err) {
    const msg = typeof window.pogiFormatError === 'function'
      ? window.pogiFormatError(err, 'Gagal memperbarui tahapan SIP.')
      : 'Gagal memperbarui tahapan SIP.';
    if (typeof showToast === 'function') showToast(msg, 'error');
    if (btn) {
      btn.disabled = false;
      btn.innerHTML = orig;
    }
  }
});
</script>
@endsection
