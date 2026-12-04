@extends('layouts.app')

@section('title', 'Berkas & Bukti SKP Saya - Portal Mandiri Dokter Sp.OG | POGI SKP Tracker')

@section('content')
<div class="max-w-7xl mx-auto space-y-5 sm:space-y-6">
  <!-- Header Halaman Berkas & Bukti SKP -->
  <div class="p-5 sm:p-6 rounded-3xl bg-white border border-slate-200/90 shadow-2xs flex flex-col sm:flex-row sm:items-center justify-between gap-4">
    <div class="flex items-start sm:items-center gap-3.5">
      <div class="w-12 h-12 rounded-2xl bg-[#16b3ac] text-white flex items-center justify-center shadow-xs shrink-0">
        <span class="material-symbols-outlined text-2xl">folder_open</span>
      </div>
      <div>
        <h1 class="text-lg sm:text-xl font-black text-slate-900">Berkas &amp; Bukti SKP Saya</h1>
        <p class="text-xs text-slate-500 mt-0.5">Pantau daftar tautan Google Drive sertifikat pembelajaran, logbook pelayanan, dan pengabdian Anda beserta status verifikasi Admin POGI (Hanya-Lihat).</p>
      </div>
    </div>
    @rbac('btn.portal.upload_doc')
      <button type="button" data-rbac="btn.portal.upload_doc" onclick="openPortalUploadModal()" class="px-4 py-2.5 rounded-xl bg-[#16b3ac] hover:bg-[#129993] text-white text-xs font-extrabold shadow-xs transition inline-flex items-center gap-1.5 cursor-pointer shrink-0">
        <span class="material-symbols-outlined text-base">upload_file</span>
        <span>Unggah Bukti SKP (Google Drive)</span>
      </button>
    @else
      <span class="px-3.5 py-2 rounded-xl bg-teal-50 text-[#0f8b85] border border-teal-200 text-xs font-bold inline-flex items-center gap-1.5 shrink-0">
        <span class="material-symbols-outlined text-base">visibility</span>
        <span>Mode Hanya-Lihat</span>
      </span>
    @endrbac
  </div>

  <!-- 4 Kartu Ringkasan Status Berkas -->
  <div class="grid grid-cols-2 lg:grid-cols-4 gap-3.5">
    <div class="p-4 rounded-2xl bg-white border border-slate-200/90 shadow-2xs">
      <span class="text-[11px] font-bold text-slate-500 block">Total Berkas Diunggah</span>
      <span class="text-2xl font-black text-slate-900 mt-1 block">{{ $metrics['total_docs'] }}</span>
    </div>
    <div class="p-4 rounded-2xl bg-white border border-emerald-200/90 shadow-2xs">
      <span class="text-[11px] font-bold text-emerald-700 block">Sudah Disahkan</span>
      <span class="text-2xl font-black text-emerald-700 mt-1 block">{{ $metrics['verified_docs'] }}</span>
    </div>
    <div class="p-4 rounded-2xl bg-white border border-amber-200/90 shadow-2xs">
      <span class="text-[11px] font-bold text-amber-700 block">Menunggu Verifikasi</span>
      <span class="text-2xl font-black text-amber-700 mt-1 block">{{ $metrics['pending_docs'] }}</span>
    </div>
    <div class="p-4 rounded-2xl bg-white border border-rose-200/90 shadow-2xs">
      <span class="text-[11px] font-bold text-rose-700 block">Perlu Perbaikan / Ditolak</span>
      <span class="text-2xl font-black text-rose-700 mt-1 block">{{ $metrics['rejected_docs'] }}</span>
    </div>
  </div>

  <!-- Filter & Tabel Daftar Berkas -->
  <div class="p-5 sm:p-6 rounded-3xl bg-white border border-slate-200/90 shadow-2xs space-y-4">
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-3">
      <div class="flex items-center gap-2 flex-wrap">
        <select id="portalDocDomainFilter" onchange="filterPortalDocuments()" class="px-3 py-2 rounded-xl bg-slate-50 border border-slate-200 text-xs font-bold text-slate-700 focus:outline-none focus:border-[#16b3ac]">
          <option value="">Semua Ranah</option>
          <option value="PEMBELAJARAN">Pembelajaran</option>
          <option value="PELAYANAN">Pelayanan</option>
          <option value="PENGABDIAN">Pengabdian</option>
          <option value="ADMINISTRASI">Administrasi</option>
        </select>
        <select id="portalDocStatusFilter" onchange="filterPortalDocuments()" class="px-3 py-2 rounded-xl bg-slate-50 border border-slate-200 text-xs font-bold text-slate-700 focus:outline-none focus:border-[#16b3ac]">
          <option value="">Semua Status</option>
          <option value="DONE">Disahkan</option>
          <option value="SUBMITTED">Menunggu Verifikasi</option>
          <option value="REJECTED">Ditolak</option>
          <option value="NOT_SUBMITTED">Draf / Tidak Disahkan</option>
        </select>
      </div>
      <div class="relative w-full md:w-72">
        <span class="material-symbols-outlined text-slate-400 text-base absolute left-3 top-2.5 pointer-events-none">search</span>
        <input id="portalDocSearch" type="text" oninput="filterPortalDocuments()" placeholder="Cari nama berkas..." class="w-full pl-9 pr-3 py-2 rounded-xl bg-slate-50 border border-slate-200 text-xs font-medium text-slate-800 placeholder-slate-400 focus:bg-white focus:outline-none focus:border-[#16b3ac]" />
      </div>
    </div>

    @if($documents->isEmpty())
      <div class="p-10 rounded-2xl border border-dashed border-slate-200 bg-slate-50/70 text-center space-y-2">
        <span class="material-symbols-outlined text-4xl text-slate-300">cloud_off</span>
        <p class="text-sm font-bold text-slate-700">Belum ada berkas bukti SKP yang tercatat</p>
        <p class="text-xs text-slate-500 max-w-md mx-auto">Berkas bukti SKP dan verifikasi kredit dikelola oleh Admin PIC POGI pendamping Anda.</p>
      </div>
    @else
      <div class="overflow-x-auto rounded-2xl border border-slate-200">
        <table class="w-full text-left text-xs">
          <thead class="bg-slate-50 border-b border-slate-200 text-[10px] font-extrabold uppercase text-slate-500">
            <tr>
              <th class="py-3 px-4" scope="col">Nama Berkas / Kegiatan</th>
              <th class="py-3 px-3" scope="col">Ranah</th>
              <th class="py-3 px-3 text-right" scope="col">Kredit SKP</th>
              <th class="py-3 px-3 text-center" scope="col">Status</th>
              <th class="py-3 px-4 text-right" scope="col">Tautan Google Drive</th>
            </tr>
          </thead>
          <tbody id="portalDocumentsTableBody" class="divide-y divide-slate-100">
            @foreach($documents as $doc)
              @php
                $domain = strtoupper((string) ($doc->entry_domain ?? $doc->document_type ?? 'PEMBELAJARAN'));
                $st = strtoupper((string) ($doc->computed_status ?? ($doc->is_verified ? 'DONE' : ($doc->entry_status ?? 'SUBMITTED'))));
                $isSuperseded = !empty($doc->is_superseded_unverified);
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
                    default => $isSuperseded ? 'Tidak Disahkan (Diganti)' : 'Draf',
                };
              @endphp
              <tr class="hover:bg-slate-50/80 transition portal-doc-row"
                data-domain="{{ $domain }}"
                data-status="{{ $st === 'PENDING' ? 'SUBMITTED' : $st }}"
                data-name="{{ strtolower((string) ($doc->file_name . ' ' . ($doc->entry_title ?? ''))) }}">
                <td class="py-3 px-4">
                  <p class="font-bold text-slate-900">{{ $doc->file_name }}</p>
                  <p class="text-[11px] text-slate-500 mt-0.5">{{ $doc->entry_title ?: 'Berkas Bukti SKP' }}</p>
                  @if($isSuperseded)
                    <p class="text-[11px] text-slate-500 mt-1">Kredit SKP kegiatan ini sudah disahkan melalui berkas pengganti yang terverifikasi.</p>
                  @elseif($st === 'REJECTED' && !empty($doc->entry_rejection_reason))
                    <p class="text-[11px] text-rose-600 font-semibold mt-1">Catatan penolakan: {{ $doc->entry_rejection_reason }}</p>
                  @endif
                </td>
                <td class="py-3 px-3">
                  <span class="px-2 py-0.5 rounded-lg bg-slate-100 text-slate-700 text-[10px] font-bold">{{ ucfirst(strtolower($domain)) }}</span>
                </td>
                @if($st === 'DONE')
                  <td class="py-3 px-3 text-right font-black text-[#16b3ac]">+{{ (float) ($doc->entry_credit ?? 0) }} SKP</td>
                @elseif($isSuperseded || $st === 'REJECTED')
                  <td class="py-3 px-3 text-right font-bold text-slate-400 line-through">+{{ (float) ($doc->entry_credit ?? 0) }} SKP</td>
                @else
                  <td class="py-3 px-3 text-right font-bold text-amber-600">+{{ (float) ($doc->entry_credit ?? 0) }} SKP</td>
                @endif
                <td class="py-3 px-3 text-center">
                  <span class="inline-flex px-2.5 py-0.5 rounded-full text-[10px] font-extrabold border {{ $stBadge }}">{{ $stLabel }}</span>
                </td>
                <td class="py-3 px-4 text-right">
                  @if(!empty($doc->google_drive_url))
                    <a href="{{ $doc->google_drive_url }}" target="_blank" rel="noopener noreferrer"
                      class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg bg-sky-50 hover:bg-sky-100 text-sky-700 border border-sky-200 text-[11px] font-bold transition">
                      <span>Buka Drive</span>
                      <span class="material-symbols-outlined text-xs">open_in_new</span>
                    </a>
                  @else
                    <span class="text-slate-400">-</span>
                  @endif
                </td>
              </tr>
            @endforeach
          </tbody>
        </table>
      </div>
    @endif
  </div>
</div>
@endsection

@section('modals')
@rbac('btn.portal.upload_doc')
  <div id="portalUploadModal" onclick="if(event.target.id === 'portalUploadModal') closePortalUploadModal()" class="pogi-modal-overlay fixed inset-0 z-[9999] bg-slate-900/60 backdrop-blur-xs hidden flex items-center justify-center p-0 sm:p-4" role="dialog" aria-modal="true">
    <div class="pogi-modal-card bg-white rounded-none sm:rounded-3xl max-w-lg w-full flex flex-col shadow-2xl overflow-hidden animate-scale-in">
      <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between shrink-0">
        <h3 class="font-black text-slate-900 text-sm">Unggah Bukti SKP Mandiri</h3>
        <button type="button" onclick="closePortalUploadModal()" class="text-slate-400 hover:text-slate-600 p-1 cursor-pointer" aria-label="Tutup"><span class="material-symbols-outlined text-lg">close</span></button>
      </div>
      <div class="p-5 sm:p-6 flex-1 overflow-y-auto space-y-4 text-xs">
        <div>
          <label class="block font-bold text-slate-700 mb-1">Nama Dokumen / Sertifikat <span class="text-rose-500">*</span></label>
          <input type="text" id="portalDocName" placeholder="Contoh: Sertifikat_PIT_POGI_2026.pdf" class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs font-semibold" />
        </div>
        <div class="grid grid-cols-2 gap-3">
          <div>
            <label class="block font-bold text-slate-700 mb-1">Ranah SKP <span class="text-rose-500">*</span></label>
            <select id="portalDocCategory" class="w-full px-3 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs font-semibold">
              <option value="Pembelajaran">Pembelajaran</option>
              <option value="Pelayanan">Pelayanan</option>
              <option value="Pengabdian">Pengabdian</option>
              <option value="Administrasi">Administrasi</option>
            </select>
          </div>
          <div>
            <label class="block font-bold text-slate-700 mb-1">Estimasi Kredit SKP <span class="text-rose-500">*</span></label>
            <input type="number" step="0.5" min="0" id="portalDocCredits" value="4.0" class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs font-semibold" />
          </div>
        </div>
        <div>
          <label class="block font-bold text-slate-700 mb-1">URL Google Drive <span class="text-rose-500">*</span></label>
          <input type="url" id="portalDocDriveUrl" required placeholder="https://drive.google.com/file/d/..." class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs font-mono" />
        </div>
        <label class="p-3 rounded-xl bg-teal-50/70 border border-teal-200 flex items-center gap-2.5 cursor-pointer">
          <input type="checkbox" id="portalDocSubmitNow" checked class="rounded text-[#16b3ac]" />
          <span class="font-bold text-slate-800">Ajukan langsung untuk verifikasi</span>
        </label>
      </div>
      <div class="px-6 py-4 border-t border-slate-100 bg-slate-50 flex items-center justify-between shrink-0">
        <button type="button" onclick="closePortalUploadModal()" class="px-3.5 py-2 rounded-xl bg-slate-200 text-slate-700 text-xs font-bold cursor-pointer">Batal</button>
        <button type="button" id="portalDocSubmitBtn" onclick="submitPortalDocument()" class="px-4 py-2 rounded-xl bg-[#16b3ac] hover:bg-[#129993] text-white text-xs font-extrabold cursor-pointer">Kirim Berkas</button>
      </div>
    </div>
  </div>
@endrbac
@endsection

@section('scripts')
  <script>
    function openPortalUploadModal() { document.getElementById('portalUploadModal')?.classList.remove('hidden'); }
    function closePortalUploadModal() { document.getElementById('portalUploadModal')?.classList.add('hidden'); }
    async function submitPortalDocument() {
      const filename = (document.getElementById('portalDocName')?.value || '').trim();
      const driveUrl = (document.getElementById('portalDocDriveUrl')?.value || '').trim();
      if (!filename || !driveUrl) { if (typeof showToast === 'function') showToast('Nama dokumen & tautan Drive wajib diisi.', 'warning'); return; }
      const res = await fetch('{{ route("doctors.upload-doc", ["id" => $doctor->id]) }}', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
        body: JSON.stringify({
          filename: filename.toLowerCase().endsWith('.pdf') ? filename : (filename + '.pdf'),
          category: document.getElementById('portalDocCategory')?.value || 'Pembelajaran',
          skp_value: parseFloat(document.getElementById('portalDocCredits')?.value || '0') || 0,
          google_drive_url: driveUrl,
          submit_now: Boolean(document.getElementById('portalDocSubmitNow')?.checked)
        })
      });
      const data = await res.json();
      if (res.ok && data.success) window.location.href = '{{ route("doctor.portal.documents") }}';
      else if (typeof showToast === 'function') showToast(data.message || 'Gagal mengunggah.', 'error');
    }
    function filterPortalDocuments() {
      const dom = document.getElementById('portalDocDomainFilter')?.value || '';
      const st = document.getElementById('portalDocStatusFilter')?.value || '';
      const q = (document.getElementById('portalDocSearch')?.value || '').trim().toLowerCase();

      document.querySelectorAll('.portal-doc-row').forEach(row => {
        const rDom = row.getAttribute('data-domain') || '';
        const rSt = row.getAttribute('data-status') || '';
        const rName = row.getAttribute('data-name') || '';
        const show = (!dom || rDom === dom) && (!st || rSt === st) && (!q || rName.includes(q));
        row.classList.toggle('hidden', !show);
      });
    }
  </script>
@endsection
