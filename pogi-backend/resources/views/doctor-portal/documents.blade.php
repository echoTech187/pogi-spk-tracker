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
        <p class="text-xs text-slate-500 mt-0.5">Kelola dan pantau daftar tautan Google Drive sertifikat pembelajaran, logbook pelayanan, dan pengabdian Anda beserta status verifikasi Admin POGI.</p>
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
  <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3.5">
    <div class="glass-kpi-sky p-4 rounded-2xl bg-white border border-slate-200/90 shadow-2xs">
      <span class="text-[11px] font-bold text-sky-900 block">Total Berkas Diunggah</span>
      <span class="text-2xl font-black text-slate-900 mt-1 block">{{ $metrics['total_docs'] }}</span>
    </div>
    <div class="glass-kpi-emerald p-4 rounded-2xl bg-white border border-emerald-200/90 shadow-2xs">
      <span class="text-[11px] font-bold text-emerald-800 block">Sudah Disahkan</span>
      <span class="text-2xl font-black text-emerald-700 mt-1 block">{{ $metrics['verified_docs'] }}</span>
    </div>
    <div class="glass-kpi-amber p-4 rounded-2xl bg-white border border-amber-200/90 shadow-2xs">
      <span class="text-[11px] font-bold text-amber-800 block">Menunggu Verifikasi</span>
      <span class="text-2xl font-black text-amber-700 mt-1 block">{{ $metrics['pending_docs'] }}</span>
    </div>
    <div class="glass-kpi-rose p-4 rounded-2xl bg-white border border-rose-200/90 shadow-2xs">
      <span class="text-[11px] font-bold text-rose-800 block">Perlu Perbaikan / Ditolak</span>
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
        <span class="material-symbols-outlined text-slate-400 text-[15px] absolute left-3 top-2.5 z-10 pointer-events-none">search</span>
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
      <!-- Mobile Touch Cards (< md) -->
      <div id="portalDocumentsMobileCards" class="md:hidden space-y-3">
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
          <div class="p-4 rounded-2xl border border-slate-200 bg-white space-y-2.5 portal-doc-card"
            data-domain="{{ $domain }}"
            data-status="{{ $st === 'PENDING' ? 'SUBMITTED' : $st }}"
            data-name="{{ strtolower((string) ($doc->file_name . ' ' . ($doc->entry_title ?? ''))) }}">
            <div class="flex items-start justify-between gap-2">
              <div class="min-w-0">
                <p class="font-bold text-slate-900 text-xs break-words">{{ $doc->file_name }}</p>
                <p class="text-[11px] text-slate-500 mt-0.5">{{ $doc->entry_title ?: 'Berkas Bukti SKP' }}</p>
              </div>
              <span class="shrink-0 inline-flex px-2 py-0.5 rounded-full text-[10px] font-extrabold border {{ $stBadge }}">{{ $stLabel }}</span>
            </div>
            @if($isSuperseded)
              <p class="text-[11px] text-slate-500">Kredit SKP kegiatan ini sudah disahkan melalui berkas pengganti yang terverifikasi.</p>
            @elseif($st === 'REJECTED' && !empty($doc->entry_rejection_reason))
              <p class="text-[11px] text-rose-600 font-semibold">Catatan penolakan: {{ $doc->entry_rejection_reason }}</p>
            @endif
            <div class="flex flex-wrap items-center justify-between gap-2 pt-2 border-t border-slate-100 text-xs">
              <div class="flex items-center gap-2">
                <span class="px-2 py-0.5 rounded-lg bg-slate-100 text-slate-700 text-[10px] font-bold">{{ ucfirst(strtolower($domain)) }}</span>
                <span class="font-black {{ $st === 'DONE' ? 'text-[#16b3ac]' : (($isSuperseded || $st === 'REJECTED') ? 'text-slate-400 line-through' : 'text-amber-600') }}">+{{ (float) ($doc->entry_credit ?? 0) }} SKP</span>
              </div>
              <div class="flex items-center gap-1.5">
                @if(!empty($doc->google_drive_url))
                  <button type="button"
                    onclick="openPortalDocPreviewModal(this)"
                    data-file-name="{{ $doc->file_name }}"
                    data-domain="{{ ucfirst(strtolower($domain)) }}"
                    data-credit="{{ (float) ($doc->entry_credit ?? 0) }}"
                    data-drive-url="{{ $doc->google_drive_url }}"
                    class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 text-[11px] font-bold cursor-pointer">
                    <span class="material-symbols-outlined text-xs" aria-hidden="true">visibility</span>
                    <span>Pratinjau</span>
                  </button>
                  <a href="{{ $doc->google_drive_url }}" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg bg-sky-50 hover:bg-sky-100 text-sky-700 border border-sky-200 text-[11px] font-bold">
                    <span>Drive</span>
                    <span class="material-symbols-outlined text-xs" aria-hidden="true">open_in_new</span>
                  </a>
                @endif
                @rbac('btn.portal.upload_doc')
                  @if($st !== 'DONE' && !$isSuperseded)
                    <button type="button"
                      onclick="openPortalEditDocModal(this)"
                      data-doc-id="{{ $doc->id }}"
                      data-file-name="{{ $doc->file_name }}"
                      data-domain="{{ $domain }}"
                      data-credit="{{ (float) ($doc->entry_credit ?? 0) }}"
                      data-drive-url="{{ $doc->google_drive_url }}"
                      data-status="{{ $st }}"
                      aria-label="Edit berkas {{ $doc->file_name }}"
                      class="inline-flex items-center gap-1 px-2 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 text-[11px] font-bold cursor-pointer">
                      <span class="material-symbols-outlined text-xs">edit</span>
                      <span>Edit</span>
                    </button>
                    <button type="button"
                      data-doc-id="{{ $doc->id }}"
                      data-file-name="{{ $doc->file_name }}"
                      onclick="deletePortalDocument(this.dataset.docId, this.dataset.fileName)"
                      aria-label="Hapus berkas {{ $doc->file_name }}"
                      class="inline-flex items-center gap-1 px-2 py-1.5 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 text-[11px] font-bold cursor-pointer">
                      <span class="material-symbols-outlined text-xs">delete</span>
                    </button>
                  @endif
                @endrbac
              </div>
            </div>
          </div>
        @endforeach
      </div>

      <div class="hidden md:block overflow-x-auto rounded-2xl border border-slate-200">
        <table class="w-full text-left text-xs">
          <thead class="bg-slate-50 border-b border-slate-200 text-[10px] font-extrabold uppercase text-slate-500">
            <tr>
              <th class="py-3 px-4" scope="col">Nama Berkas / Kegiatan</th>
              <th class="py-3 px-3" scope="col">Ranah</th>
              <th class="py-3 px-3 text-right" scope="col">Kredit SKP</th>
              <th class="py-3 px-3 text-center" scope="col">Status</th>
              <th class="py-3 px-4 text-right" scope="col">Aksi &amp; Tautan Drive</th>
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
                  <div class="inline-flex items-center justify-end gap-1.5">
                    @if(!empty($doc->google_drive_url))
                      <button type="button"
                        onclick="openPortalDocPreviewModal(this)"
                        data-file-name="{{ $doc->file_name }}"
                        data-domain="{{ ucfirst(strtolower($domain)) }}"
                        data-credit="{{ (float) ($doc->entry_credit ?? 0) }}"
                        data-drive-url="{{ $doc->google_drive_url }}"
                        class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 text-[11px] font-bold transition cursor-pointer">
                        <span class="material-symbols-outlined text-xs" aria-hidden="true">visibility</span>
                        <span>Pratinjau</span>
                      </button>
                      <a href="{{ $doc->google_drive_url }}" target="_blank" rel="noopener noreferrer"
                        class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg bg-sky-50 hover:bg-sky-100 text-sky-700 border border-sky-200 text-[11px] font-bold transition">
                        <span>Buka Drive</span>
                        <span class="material-symbols-outlined text-xs" aria-hidden="true">open_in_new</span>
                      </a>
                    @endif
                    @rbac('btn.portal.upload_doc')
                      @if($st !== 'DONE' && !$isSuperseded)
                        <button type="button"
                          onclick="openPortalEditDocModal(this)"
                          data-doc-id="{{ $doc->id }}"
                          data-file-name="{{ $doc->file_name }}"
                          data-domain="{{ $domain }}"
                          data-credit="{{ (float) ($doc->entry_credit ?? 0) }}"
                          data-drive-url="{{ $doc->google_drive_url }}"
                          data-status="{{ $st }}"
                          aria-label="Edit berkas {{ $doc->file_name }}"
                          class="inline-flex items-center gap-1 px-2 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 text-[11px] font-bold transition cursor-pointer">
                          <span class="material-symbols-outlined text-xs">edit</span>
                          <span>Edit</span>
                        </button>
                        <button type="button"
                          data-doc-id="{{ $doc->id }}"
                          data-file-name="{{ $doc->file_name }}"
                          onclick="deletePortalDocument(this.dataset.docId, this.dataset.fileName)"
                          aria-label="Hapus berkas {{ $doc->file_name }}"
                          class="inline-flex items-center gap-1 px-2 py-1.5 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 text-[11px] font-bold transition cursor-pointer">
                          <span class="material-symbols-outlined text-xs">delete</span>
                        </button>
                      @endif
                    @endrbac
                    @if(empty($doc->google_drive_url) && ($st === 'DONE' || $isSuperseded))
                      <span class="text-slate-400">-</span>
                    @endif
                  </div>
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
  <x-drawer-bottom
    id="portalUploadModal"
    heading-tag="h3"
    title-id="portalUploadModalTitle"
    title="Unggah Bukti SKP Mandiri"
    icon="cloud_upload"
    max-width="max-w-lg"
    close-action="closePortalUploadModal()"
    close-aria-label="Tutup dialog"
  >
        @if(($notSubmittedEntries ?? collect())->isNotEmpty())
          <div>
            <label for="portalDocEntryId" class="block font-bold text-slate-700 mb-1">Tautkan ke Kegiatan Terdaftar (Opsional)</label>
            <select id="portalDocEntryId" onchange="onPortalEntrySelectChange()" class="w-full px-3 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs font-semibold">
              <option value="">-- Unggahan Kegiatan Baru Mandiri --</option>
              @foreach($notSubmittedEntries as $ne)
                @php
                  $neCat = match (strtoupper((string) ($ne->domain ?? 'PEMBELAJARAN'))) {
                      'PELAYANAN' => 'Pelayanan',
                      'PENGABDIAN' => 'Pengabdian',
                      'ADMINISTRASI' => 'Administrasi',
                      default => 'Pembelajaran',
                  };
                @endphp
                <option value="{{ $ne->id }}" data-title="{{ $ne->title }}" data-category="{{ $neCat }}" data-credits="{{ (float) ($ne->credit_amount ?? 2) }}">
                  {{ $ne->title }} ({{ $neCat }} • {{ (float) ($ne->credit_amount ?? 0) }} SKP{{ strtoupper((string) ($ne->status ?? '')) === 'REJECTED' ? ' • Ditolak/Unggah Ulang' : '' }})
                </option>
              @endforeach
            </select>
            <p class="text-[10px] text-slate-500 mt-1">Pilih kegiatan dari menu Kegiatan Ilmiah agar sertifikat ini langsung melengkapi entri yang berstatus Belum Diajukan.</p>
          </div>
        @endif
        <div>
          <label for="portalDocName" class="block font-bold text-slate-700 mb-1">Nama Dokumen / Sertifikat <span class="text-rose-500">*</span></label>
          <input type="text" id="portalDocName" placeholder="Contoh: Sertifikat_PIT_POGI_2026.pdf" class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs font-semibold" />
        </div>
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
          <div>
            <label for="portalDocCategory" class="block font-bold text-slate-700 mb-1">Ranah SKP <span class="text-rose-500">*</span></label>
            <select id="portalDocCategory" onchange="onPortalDocCategoryChange()" class="w-full px-3 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs font-semibold">
              <option value="Pembelajaran">Pembelajaran</option>
              <option value="Pelayanan">Pelayanan</option>
              <option value="Pengabdian">Pengabdian</option>
              <option value="Administrasi">Administrasi</option>
            </select>
          </div>
          <div>
            <label for="portalDocCredits" class="block font-bold text-slate-700 mb-1">Estimasi Kredit SKP <span class="text-rose-500">*</span></label>
            <input type="number" step="0.5" min="0" id="portalDocCredits" value="4.0" class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs font-semibold" />
          </div>
        </div>
        <div>
          <label for="portalDocCertNumber" class="block font-bold text-slate-700 mb-1">Nomor Sertifikat / Kode Plataran Sehat <span class="text-slate-400 font-normal">(Opsional &bull; Anti-Duplikasi)</span></label>
          <input type="text" id="portalDocCertNumber" placeholder="Contoh: PS-2026-88412 atau No. Sertifikat Seminar" class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs font-mono" />
        </div>
        <div id="portalServicePeriodWrap" class="hidden p-3 rounded-xl bg-sky-50/70 border border-sky-200 space-y-2">
          <div class="text-[11px] font-extrabold text-sky-900 flex items-center gap-1.5">
            <span class="material-symbols-outlined text-sm text-sky-600">calendar_month</span>
            <span>Periode Rekap Pelayanan RS (Semesteran / Tahunan)</span>
          </div>
          <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
            <div>
              <label for="portalDocServiceStart" class="block text-[10px] font-bold text-slate-600 mb-1">Mulai Periode</label>
              <input type="date" id="portalDocServiceStart" class="w-full px-3 py-2 bg-white border border-slate-200 rounded-xl text-xs font-semibold" />
            </div>
            <div>
              <label for="portalDocServiceEnd" class="block text-[10px] font-bold text-slate-600 mb-1">Akhir Periode</label>
              <input type="date" id="portalDocServiceEnd" class="w-full px-3 py-2 bg-white border border-slate-200 rounded-xl text-xs font-semibold" />
            </div>
          </div>
        </div>
        <div class="space-y-2">
          <div class="grid grid-cols-2 gap-1.5 p-1 rounded-xl bg-slate-100 border border-slate-200/80 text-[11px] font-extrabold">
            <button type="button" id="portalUploadModeFileBtn" onclick="setPortalUploadMode('file')" class="py-2 px-2.5 rounded-lg bg-white text-[#0f766e] shadow-2xs flex items-center justify-center gap-1.5 cursor-pointer">
              <span class="material-symbols-outlined text-sm">upload_file</span>
              <span>Upload PDF / Foto</span>
            </button>
            <button type="button" id="portalUploadModeDriveBtn" onclick="setPortalUploadMode('drive')" class="py-2 px-2.5 rounded-lg text-slate-600 hover:text-slate-900 flex items-center justify-center gap-1.5 cursor-pointer">
              <span class="material-symbols-outlined text-sm">add_to_drive</span>
              <span>Link Google Drive</span>
            </button>
          </div>
          <div id="portalUploadFileWrap">
            <label for="portalDocFile" class="block font-bold text-slate-700 mb-1">Pilih File Sertifikat / Foto dari HP atau Laptop <span class="text-rose-500">*</span></label>
            <input type="file" id="portalDocFile" accept=".pdf,image/jpeg,image/png,image/webp" onchange="onPortalDocFileChange(this)" class="w-full px-3 py-2 bg-slate-50 border border-dashed border-slate-300 rounded-xl text-xs font-semibold file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:bg-[#16b3ac] file:text-white file:text-xs file:font-bold hover:file:bg-[#129993]" />
            <p class="text-[10px] text-slate-500 mt-1">Format PDF, JPG, PNG, atau WEBP (maks. 10 MB). Aman tersimpan di penyimpanan terenkripsi POGI.</p>
          </div>
          <div id="portalUploadDriveWrap" class="hidden">
            <label for="portalDocDriveUrl" class="block font-bold text-slate-700 mb-1">URL Google Drive <span class="text-rose-500">*</span></label>
            <input type="url" id="portalDocDriveUrl" placeholder="https://drive.google.com/file/d/..." class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs font-mono" />
          </div>
        </div>
        <label class="p-3 rounded-xl bg-teal-50/70 border border-teal-200 flex items-center gap-2.5 cursor-pointer">
          <input type="checkbox" id="portalDocSubmitNow" checked class="rounded text-[#16b3ac]" />
          <span class="font-bold text-slate-800">Ajukan langsung untuk verifikasi</span>
        </label>
    <x-slot:footer>
      <button type="button" onclick="closePortalUploadModal()" class="px-3.5 py-2 rounded-xl bg-slate-200 text-slate-700 text-xs font-bold cursor-pointer">Batal</button>
      <button type="button" id="portalDocSubmitBtn" onclick="submitPortalDocument()" class="px-4 py-2 rounded-xl bg-[#16b3ac] hover:bg-[#129993] text-white text-xs font-extrabold cursor-pointer">Kirim Berkas</button>
    </x-slot:footer>
  </x-drawer-bottom>
@endrbac
  <x-fullscreen-doc-preview
    id="portalDocPreviewModal"
    title-id="portalPreviewDocTitle"
    badge-id="portalPreviewDocBadge"
    drive-btn-id="portalPreviewDocDriveBtn"
    sheet-id="portalPreviewDocSheet"
    close-action="closePortalDocPreviewModal()"
  />
@endsection

@section('scripts')
  <script>
    window.__POGI_PORTAL_DOCS_CONFIG__ = {
      csrfToken: @json(csrf_token()),
      doctorId: @json((string) ($doctor->id ?? '')),
      documentsUrl: @json(route("doctor.portal.documents")),
      uploadDocUrl: @json(route("doctors.upload-doc", ["id" => $doctor->id]))
    };
  </script>
  <script src="{{ \App\Support\AssetUrl::versioned('js/pages/doctor-portal/documents.min.js') }}"></script>
@endsection
