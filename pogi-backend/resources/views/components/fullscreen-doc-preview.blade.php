@props([
    'id' => 'fullscreenDocPreviewModal',
    'titleId' => 'fullscreenPreviewDocTitle',
    'badgeId' => 'fullscreenPreviewDocBadge',
    'driveBtnId' => 'fullscreenPreviewDocDriveBtn',
    'sheetId' => 'fullscreenDocPreviewSheet',
    'closeAction' => '',
    'ariaLabel' => 'Pratinjau Dokumen Bukti SKP',
    'closeAriaLabel' => 'Tutup pratinjau dokumen',
])

<div id="{{ $id }}"
  class="pogi-fullscreen-preview fixed inset-0 z-[10050] bg-slate-950 hidden flex flex-col w-screen h-screen overflow-hidden"
  role="dialog"
  aria-modal="true"
  aria-labelledby="{{ $titleId }}"
  aria-label="{{ $ariaLabel }}">
  <div class="bg-slate-900 text-white px-4 sm:px-6 py-2.5 flex items-center justify-between border-b border-slate-800 shrink-0 w-full">
    <div class="flex items-center gap-3 min-w-0">
      <div class="w-9 h-9 rounded-xl bg-red-500/20 text-red-400 flex items-center justify-center shrink-0 border border-red-500/30">
        <span class="material-symbols-outlined text-xl" aria-hidden="true">picture_as_pdf</span>
      </div>
      <div class="min-w-0">
        <h3 id="{{ $titleId }}" class="font-bold text-xs sm:text-sm text-white truncate max-w-xs sm:max-w-md md:max-w-xl">Pratinjau Dokumen</h3>
        <div id="{{ $badgeId }}" class="text-[10px] text-emerald-400 font-mono font-bold">-</div>
      </div>
    </div>
    <div class="flex items-center gap-2 shrink-0">
      <a id="{{ $driveBtnId }}" href="#" target="_blank" rel="noopener noreferrer"
        class="hidden px-3.5 py-1.5 rounded-xl bg-sky-700 hover:bg-sky-600 text-white text-xs font-bold transition items-center gap-1.5">
        <span class="material-symbols-outlined text-base" aria-hidden="true">cloud</span>
        <span class="hidden sm:inline">Buka G-Drive</span>
      </a>
      <button type="button" onclick="{{ $closeAction }}" aria-label="{{ $closeAriaLabel }}"
        class="p-2 rounded-xl bg-slate-800 hover:bg-red-500/20 text-slate-400 hover:text-red-400 transition cursor-pointer border border-slate-700">
        <span class="material-symbols-outlined text-lg" aria-hidden="true">close</span>
      </button>
    </div>
  </div>
  <div id="{{ $sheetId }}" class="flex-1 min-h-0 w-full h-full bg-slate-950 flex flex-col"></div>
</div>
