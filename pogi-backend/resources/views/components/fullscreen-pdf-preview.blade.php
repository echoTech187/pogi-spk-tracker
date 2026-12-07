@props([
    'id' => 'fullscreenPdfPreviewModal',
    'title' => 'Pratinjau Surat Pernyataan Akses Kemenkes',
    'subtitleId' => 'fullscreenPdfPreviewMeta',
    'subtitleDefault' => '-',
    'badgeId' => null,
    'badgeDefault' => 'Menunggu Verifikasi',
    'frameId' => 'fullscreenPdfPreviewFrame',
    'frameTitle' => 'Pratinjau PDF Surat Pernyataan Akses Kemenkes',
    'downloadAction' => '',
    'closeAction' => '',
    'ariaLabel' => 'Pratinjau Surat Pernyataan Akses Kemenkes',
    'closeAriaLabel' => 'Tutup pratinjau',
])

<div id="{{ $id }}"
  class="pogi-fullscreen-preview fixed inset-0 z-[10050] bg-slate-950/92 backdrop-blur-md hidden flex flex-col w-screen h-screen"
  role="dialog"
  aria-modal="true"
  aria-label="{{ $ariaLabel }}">
  <div class="px-4 sm:px-6 py-3 border-b border-white/10 bg-slate-900/90 backdrop-blur-md flex items-center justify-between gap-3 shrink-0">
    <div class="flex items-center gap-3 min-w-0">
      <div class="w-9 h-9 rounded-xl bg-teal-500/15 border border-teal-400/25 text-teal-300 flex items-center justify-center shrink-0">
        <span class="material-symbols-outlined text-lg" aria-hidden="true">picture_as_pdf</span>
      </div>
      <div class="min-w-0">
        <div class="flex items-center gap-2 flex-wrap">
          <h3 class="text-sm font-extrabold text-white tracking-tight truncate">{{ $title }}</h3>
          @if($badgeId)
            <span id="{{ $badgeId }}" class="px-2.5 py-0.5 rounded-full text-[10px] font-extrabold border bg-amber-400/15 text-amber-200 border-amber-400/30">{{ $badgeDefault }}</span>
          @endif
        </div>
        <p id="{{ $subtitleId }}" class="text-[11px] text-slate-300 truncate">{{ $subtitleDefault }}</p>
      </div>
    </div>
    <div class="flex items-center gap-2 shrink-0">
      @if($downloadAction)
        <button type="button" onclick="{{ $downloadAction }}"
          class="h-9 px-3.5 rounded-xl bg-[#16b3ac] hover:bg-teal-400 text-slate-950 text-xs font-extrabold transition inline-flex items-center gap-1.5 cursor-pointer">
          <span class="material-symbols-outlined text-base" aria-hidden="true">download</span>
          <span class="hidden sm:inline">Unduh PDF</span>
        </button>
      @endif
      <button type="button" onclick="{{ $closeAction }}" aria-label="{{ $closeAriaLabel }}"
        class="h-9 px-3 rounded-xl bg-white/10 hover:bg-white/20 text-white border border-white/15 text-xs font-bold transition inline-flex items-center gap-1 cursor-pointer">
        <span class="material-symbols-outlined text-base" aria-hidden="true">close</span>
        <span class="hidden sm:inline">Tutup</span>
      </button>
    </div>
  </div>
  <div class="flex-1 min-h-0 flex flex-col lg:flex-row overflow-hidden">
    <div class="flex-1 min-h-0 bg-slate-950 flex">
      <iframe id="{{ $frameId }}" class="w-full h-full border-0 bg-white" title="{{ $frameTitle }}"></iframe>
    </div>
    {{ $slot }}
  </div>
</div>
