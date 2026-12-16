@extends('layouts.app')

@section('title', 'Detail Bukti SKP - ' . ($entry->title ?? 'Kegiatan SKP'))
@section('content')
@php
  $statusStr = strtoupper((string) ($entry->status ?? 'SUBMITTED'));
  $statusBadge = match ($statusStr) {
      'DONE' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
      'REJECTED' => 'bg-rose-50 text-rose-700 border-rose-200',
      'SUBMITTED' => 'bg-amber-50 text-amber-800 border-amber-200',
      default => 'bg-slate-100 text-slate-600 border-slate-200',
  };
  $statusLabel = match ($statusStr) {
      'DONE' => 'Terverifikasi (Selesai)',
      'REJECTED' => 'Ditolak / Perlu Revisi',
      'SUBMITTED' => 'Menunggu Verifikasi',
      default => 'Belum Diajukan',
  };
  $canVerifyDoc = \App\Support\Rbac::can('btn.doctor_detail.doc_status');
  $primaryDoc = $documents->first();
@endphp

<div class="space-y-4">
  <div class="flex items-center justify-between gap-2">
    <a href="{{ url('/doctor-detail?id=' . urlencode((string) $entry->doctor_id)) }}" class="inline-flex items-center gap-1.5 px-3 py-2 rounded-xl bg-white border border-slate-200/90 hover:bg-slate-50 text-slate-700 text-xs font-bold shadow-2xs transition">
      <span class="material-symbols-outlined text-base" aria-hidden="true">arrow_back</span>
      <span>Ke Portofolio Dokter</span>
    </a>
    <span class="px-2.5 py-1 rounded-full border text-[11px] font-bold {{ $statusBadge }}">
      {{ $statusLabel }}
    </span>
  </div>

  <!-- Ringkasan Kegiatan & Bukti SKP -->
  <div class="neu-surface p-4 sm:p-6 rounded-2xl space-y-4">
    <div class="flex items-start gap-3.5">
      <div class="neu-icon-well w-12 h-12 rounded-2xl flex items-center justify-center text-[#16b3ac] shrink-0">
        <span class="material-symbols-outlined text-2xl" aria-hidden="true">upload_file</span>
      </div>
      <div class="min-w-0 flex-1 space-y-1">
        <div class="flex flex-wrap items-center gap-2">
          <span class="px-2 py-0.5 rounded-full bg-teal-50 text-[#0f766e] border border-teal-200 text-[10px] font-extrabold uppercase">
            {{ $entry->domain ?: 'SKP' }}
          </span>
          @if(!empty($entry->category_name))
            <span class="text-[11px] font-semibold text-slate-500">{{ $entry->category_name }}</span>
          @endif
        </div>
        <h1 class="text-base sm:text-lg font-black text-slate-900 leading-snug">{{ $entry->title ?: 'Kegiatan SKP' }}</h1>
        <div class="text-xs text-slate-600">
          Dokter:
          <a href="{{ url('/doctor-detail?id=' . urlencode((string) $entry->doctor_id)) }}" class="font-extrabold text-[#0f766e] hover:underline">
            {{ $entry->doctor_name }}
          </a>
        </div>
        <div class="flex flex-wrap items-center gap-x-3 gap-y-1 text-xs text-slate-500">
          <span>{{ $entry->institution_name ?: '-' }}</span>
          @if(!empty($entry->branch_name))
            <span>&bull; {{ $entry->branch_name }}</span>
          @endif
        </div>
      </div>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5 text-xs">
      <div class="p-3 rounded-xl bg-slate-50/90 border border-slate-200/70">
        <div class="text-[10px] font-bold uppercase tracking-wide text-slate-500">Nilai Kredit</div>
        <div class="font-mono font-black text-slate-900 text-base mt-0.5">{{ number_format((float) ($entry->credit_amount ?? 0), 2) }} SKP</div>
      </div>
      <div class="p-3 rounded-xl bg-slate-50/90 border border-slate-200/70">
        <div class="text-[10px] font-bold uppercase tracking-wide text-slate-500">Tanggal Kegiatan</div>
        <div class="font-mono font-bold text-slate-900 mt-0.5">{{ $entry->activity_date ?: '-' }}</div>
      </div>
      <div class="p-3 rounded-xl bg-slate-50/90 border border-slate-200/70">
        <div class="text-[10px] font-bold uppercase tracking-wide text-slate-500">No. STR Dokter</div>
        <div class="font-mono font-bold text-slate-900 mt-0.5">{{ $entry->str_number ?: '-' }}</div>
      </div>
    </div>

    @if(!empty($entry->rejection_reason))
      <div class="p-3 rounded-xl bg-rose-50 border border-rose-200 text-xs text-rose-800">
        <strong>Catatan / Alasan Penolakan:</strong> {{ $entry->rejection_reason }}
      </div>
    @endif
  </div>

  <!-- Daftar Berkas Lampiran -->
  <div class="neu-surface p-4 sm:p-6 rounded-2xl space-y-3">
    <h2 class="text-sm font-black text-slate-900">Berkas Bukti Terlampir ({{ $documents->count() }})</h2>
    @if($documents->isEmpty())
      <div class="py-6 text-center text-xs text-slate-400 font-semibold">
        Belum ada berkas bukti yang dilampirkan pada kegiatan ini.
      </div>
    @else
      <div class="space-y-2.5">
        @foreach($documents as $doc)
          <div class="p-3.5 rounded-xl bg-white border border-slate-200/90 flex flex-col sm:flex-row sm:items-center justify-between gap-3 text-xs">
            <div class="min-w-0 space-y-0.5">
              <div class="font-bold text-slate-900 truncate">{{ $doc->file_name ?: 'Dokumen Bukti SKP' }}</div>
              <div class="text-[11px] text-slate-500 font-mono">
                {{ $doc->certificate_number ? 'No. Sertifikat: ' . $doc->certificate_number : 'Tautan / Berkas Internal' }}
              </div>
            </div>
            <div class="flex items-center gap-2 shrink-0">
              @if(!empty($doc->google_drive_url))
                <a href="{{ $doc->google_drive_url }}" target="_blank" rel="noopener noreferrer" class="px-3 py-1.5 rounded-xl bg-teal-50 hover:bg-teal-100 text-[#0f766e] border border-teal-200 font-bold inline-flex items-center gap-1">
                  <span class="material-symbols-outlined text-sm" aria-hidden="true">open_in_new</span>
                  <span>Buka Tautan Bukti</span>
                </a>
              @endif
              @if(!empty($doc->storage_path))
                <a href="{{ url('/doctors/' . urlencode((string) $entry->doctor_id) . '/documents/' . urlencode((string) $doc->id) . '/file') }}" target="_blank" class="px-3 py-1.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold inline-flex items-center gap-1">
                  <span class="material-symbols-outlined text-sm" aria-hidden="true">download</span>
                  <span>Unduh File</span>
                </a>
              @endif
            </div>
          </div>
        @endforeach
      </div>
    @endif
  </div>

  <!-- Form Verifikasi Langsung -->
  @if($canVerifyDoc && $primaryDoc)
  <div class="neu-surface p-4 sm:p-6 rounded-2xl space-y-4">
    <h2 class="text-sm font-black text-slate-900">Verifikasi Berkas Bukti SKP</h2>
    <form id="skpEntryVerifyForm" class="space-y-3 text-xs">
      <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
        <div>
          <label for="verifyStatusSelect" class="block font-bold text-slate-700 mb-1.5">Keputusan Verifikasi</label>
          <select id="verifyStatusSelect" class="w-full px-3 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs font-bold text-slate-800 focus:bg-white focus:outline-none focus:border-[#16b3ac]">
            <option value="DONE" {{ $statusStr === 'DONE' ? 'selected' : '' }}>Setujui &amp; Sahkan (DONE)</option>
            <option value="REJECTED" {{ $statusStr === 'REJECTED' ? 'selected' : '' }}>Tolak / Minta Revisi (REJECTED)</option>
            <option value="SUBMITTED" {{ $statusStr === 'SUBMITTED' ? 'selected' : '' }}>Tahan di Antrean Verifikasi (SUBMITTED)</option>
          </select>
        </div>
        <div>
          <label for="verifyCreditInput" class="block font-bold text-slate-700 mb-1.5">Nilai Kredit SKP Disahkan</label>
          <input type="number" step="0.5" min="0" max="160" id="verifyCreditInput" value="{{ (float) ($entry->credit_amount ?? 0) }}" class="w-full px-3 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs font-mono font-bold text-slate-800 focus:bg-white focus:outline-none focus:border-[#16b3ac]" />
        </div>
        <div class="sm:col-span-2">
          <label for="verifyReasonInput" class="block font-bold text-slate-700 mb-1.5">Catatan Verifikator / Alasan Penolakan</label>
          <textarea id="verifyReasonInput" rows="2" placeholder="Opsional jika disetujui; wajib diisi jika ditolak." class="w-full px-3 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs text-slate-800 focus:bg-white focus:outline-none focus:border-[#16b3ac]">{{ $entry->rejection_reason ?? '' }}</textarea>
        </div>
      </div>

      <div class="flex flex-col-reverse sm:flex-row items-stretch sm:items-center justify-end gap-2 pt-2 border-t border-slate-100">
        <a href="{{ url('/doctor-detail?id=' . urlencode((string) $entry->doctor_id)) }}" class="px-4 py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold text-center">Batal</a>
        <button type="submit" id="skpEntryVerifyBtn" class="px-5 py-2.5 rounded-xl bg-[#16b3ac] hover:bg-[#129993] text-white text-xs font-extrabold shadow-xs inline-flex items-center justify-center gap-1.5 cursor-pointer">
          <span class="material-symbols-outlined text-base" aria-hidden="true">verified</span>
          <span>Simpan Verifikasi</span>
        </button>
      </div>
    </form>
  </div>
  @endif
</div>
@endsection

@if($canVerifyDoc && $primaryDoc)
@section('scripts')
<script>
document.getElementById('skpEntryVerifyForm')?.addEventListener('submit', async function (e) {
  e.preventDefault();
  const btn = document.getElementById('skpEntryVerifyBtn');
  const orig = btn ? btn.innerHTML : '';
  if (btn) {
    btn.disabled = true;
    btn.innerHTML = '<span class="material-symbols-outlined text-base animate-spin">progress_activity</span><span>Menyimpan...</span>';
  }
  try {
    const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';
    const res = await fetch("{{ url('/doctors/' . urlencode((string) $entry->doctor_id) . '/documents/' . urlencode((string) $primaryDoc->id) . '/status') }}", {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        'Accept': 'application/json',
        'X-CSRF-TOKEN': csrf,
        'X-Requested-With': 'XMLHttpRequest',
      },
      body: JSON.stringify({
        status: document.getElementById('verifyStatusSelect')?.value || 'DONE',
        verified_credit_amount: parseFloat(document.getElementById('verifyCreditInput')?.value || '0'),
        reason: document.getElementById('verifyReasonInput')?.value || '',
      }),
    });
    const data = await res.json();
    if (!res.ok || !data.success) {
      throw new Error(data.message || 'Gagal menyimpan verifikasi berkas.');
    }
    if (typeof showToast === 'function') showToast(data.message || 'Verifikasi berkas disimpan!', 'success');
    setTimeout(() => window.location.reload(), 600);
  } catch (err) {
    const msg = typeof window.pogiFormatError === 'function'
      ? window.pogiFormatError(err, 'Gagal menyimpan verifikasi berkas.')
      : 'Gagal menyimpan verifikasi berkas.';
    if (typeof showToast === 'function') showToast(msg, 'error');
    if (btn) {
      btn.disabled = false;
      btn.innerHTML = orig;
    }
  }
});
</script>
@endsection
@endif
