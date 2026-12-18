@props([
    'id',
    'mode' => 'modal', // 'modal' (< 640px bottom-sheet, >= 640px centered) | 'responsive' (< 1024px bottom-sheet, >= 1024px inline panel)
    'backdropId' => null,
    'bodyId' => null,
    'footerId' => null,
    'headerId' => null,
    'title' => '',
    'subtitle' => '',
    'icon' => 'info',
    'iconId' => null,
    'iconWrapId' => null,
    'iconBg' => 'bg-emerald-100 text-[#16b3ac]',
    'avatarText' => null,
    'avatarId' => null,
    'titleId' => null,
    'subtitleId' => null,
    'maxWidth' => 'max-w-2xl',
    'closeAction' => '',
    'closeAriaLabel' => 'Tutup dialog',
    'formId' => null,
    'formOnsubmit' => null,
    'headingTag' => 'h2',
    'panelClass' => '',
    'bodyClass' => '',
    'customBody' => false,
    'overlayZIndex' => 'z-[9999]',
])

@php
  $resolvedClose = $closeAction ?: "document.getElementById('{$id}')?.classList.add('hidden')";
  $resolvedBodyId = $bodyId ?: ($mode === 'responsive' ? "{$id}DrawerBody" : "{$id}Body");
  $resolvedFooterId = $footerId ?: "{$id}Footer";
  $resolvedBackdropId = $backdropId ?: "{$id}Backdrop";
  $resolvedTitleId = $titleId ?? ($id . 'Title');
  $resolvedSubtitleId = $subtitleId ?? ($id . 'Subtitle');
  $resolvedIconWrapId = $iconWrapId ?? ($id . 'IconWrap');
  $resolvedIconId = $iconId ?? ($id . 'Icon');
@endphp

@if($mode === 'responsive')
  <!-- Backdrop Mobile Drawer-Bottom (< lg) -->
  <div id="{{ $resolvedBackdropId }}" onclick="{{ $resolvedClose }}" class="hidden lg:hidden" aria-hidden="true"></div>

  <!-- Panel Inline Desktop (>= lg) / Drawer-Bottom Mobile (< lg) -->
  <div id="{{ $id }}" class="hidden pogi-drawer-sheet {{ $panelClass }}">
    <!-- Header Khusus Mobile (< lg) seragam dengan seluruh drawer & modal POGI -->
    <div @if($headerId) id="{{ $headerId }}" @endif class="pogi-drawer-header lg:hidden shrink-0 px-4 pb-3 pt-1 flex items-center justify-between gap-2.5 sticky top-0 z-20">
      <div class="flex items-center gap-2.5 min-w-0 flex-1">
        @if(isset($headerIcon))
          {{ $headerIcon }}
        @else
          <div id="{{ $resolvedIconWrapId }}" class="pogi-icon-plain w-8 h-8 {{ $iconBg }} flex items-center justify-center font-bold shrink-0">
            <span id="{{ $resolvedIconId }}" class="material-symbols-outlined text-lg" aria-hidden="true">{{ $icon }}</span>
          </div>
        @endif
        <div class="min-w-0 flex-1">
          <div id="{{ $resolvedTitleId }}" class="font-extrabold text-sm text-slate-900 leading-snug line-clamp-1">{{ $headerTitle ?? $title }}</div>
          @if($subtitle)
            <div id="{{ $resolvedSubtitleId }}" class="text-[11px] text-slate-500 leading-snug line-clamp-2">{{ $subtitle }}</div>
          @endif
        </div>
      </div>
      <button type="button" onclick="{{ $resolvedClose }}" aria-label="{{ $closeAriaLabel }}"
        class="w-9 h-9 rounded-xl text-slate-500 hover:text-slate-900 flex items-center justify-center shrink-0 cursor-pointer transition-colors">
        <span class="material-symbols-outlined text-lg" aria-hidden="true">close</span>
      </button>
    </div>

    <div id="{{ $resolvedBodyId }}" class="flex-1 min-h-0 overflow-y-auto p-3 sm:p-4 lg:p-0 lg:overflow-visible lg:contents {{ $bodyClass }}">
      {{ $slot }}
    </div>

    <!-- Sticky Flush Action Footer Khusus Mobile (< lg) -->
    <div id="{{ $resolvedFooterId }}" class="lg:hidden pogi-drawer-action-bar shrink-0 sticky bottom-0 z-20">
      @if(isset($footer))
        {{ $footer }}
      @else
        <button type="button" onclick="{{ $resolvedClose }}" class="text-slate-700 font-bold text-xs cursor-pointer">Tutup</button>
      @endif
    </div>
  </div>
@else
  <div id="{{ $id }}" role="dialog" aria-modal="true" aria-labelledby="{{ $resolvedTitleId }}" onclick="if(event.target === this) { {{ $resolvedClose }} }" class="pogi-modal-overlay fixed inset-0 {{ $overlayZIndex }} bg-slate-900/45 backdrop-blur-md hidden flex items-center justify-center p-0 sm:p-4">
    <div class="pogi-modal-card bg-[#ebf1f6]/95 backdrop-blur-xl rounded-none sm:rounded-[28px] {{ $maxWidth }} w-full h-full sm:h-auto max-h-full sm:max-h-[90vh] flex flex-col shadow-2xl border border-white/90 overflow-hidden relative z-10 {{ $panelClass }}">
      <!-- Modal Header (Sticky) -->
      <div @if($headerId) id="{{ $headerId }}" @endif class="pogi-drawer-header px-4 pb-3 pt-1 sm:p-5 sm:pb-4 flex items-center justify-between gap-2.5 border-b border-white/80 bg-white/70 shrink-0 sticky top-0 z-20">
        <div class="flex items-center gap-2.5 min-w-0 flex-1">
          @if(isset($headerIcon))
            {{ $headerIcon }}
          @elseif($avatarText !== null || $avatarId !== null)
            <div id="{{ $avatarId ?? $id . 'Avatar' }}" class="w-9 h-9 rounded-xl {{ $iconBg }} font-bold text-sm flex items-center justify-center shrink-0 shadow-xs">
              {{ $avatarText ?? 'DR' }}
            </div>
          @else
            <div id="{{ $resolvedIconWrapId }}" class="pogi-icon-plain w-8 h-8 {{ $iconBg }} flex items-center justify-center font-bold shrink-0">
              <span id="{{ $resolvedIconId }}" class="material-symbols-outlined text-lg" aria-hidden="true">{{ $icon }}</span>
            </div>
          @endif
          <div class="min-w-0 flex-1">
            <div class="flex items-center gap-2 min-w-0">
              <{{ $headingTag }} id="{{ $resolvedTitleId }}" class="font-extrabold text-slate-900 text-sm leading-snug tracking-tight line-clamp-1 min-w-0">{{ $headerTitle ?? $title }}</{{ $headingTag }}>
              @if(isset($headerBadges))
                <div class="shrink-0 flex items-center gap-1.5">{{ $headerBadges }}</div>
              @endif
            </div>
            <p id="{{ $resolvedSubtitleId }}" class="text-[11px] sm:text-xs text-slate-500 leading-snug line-clamp-2" @if(empty($subtitle) && empty($subtitleId)) style="display:none;" @endif>{{ $subtitle }}</p>
          </div>
        </div>
        <button type="button" aria-label="{{ $closeAriaLabel }}" title="Tutup" onclick="{{ $resolvedClose }}" class="w-9 h-9 rounded-xl text-slate-500 hover:text-slate-900 flex items-center justify-center cursor-pointer shrink-0 transition-colors">
          <span class="material-symbols-outlined text-lg" aria-hidden="true">close</span>
        </button>
      </div>

      @if($formId || $formOnsubmit)
        <form @if($formId) id="{{ $formId }}" @endif @if($formOnsubmit) onsubmit="{{ $formOnsubmit }}" @endif autocomplete="off" class="flex flex-col flex-1 min-h-0 overflow-hidden">
          <div id="{{ $resolvedBodyId }}" class="p-4 sm:p-6 space-y-4 text-sm sm:text-xs leading-relaxed flex-1 overflow-y-auto  min-h-0 {{ $bodyClass }}">
            {{ $slot }}
          </div>
          @if(isset($footer))
            <div id="{{ $resolvedFooterId }}" class="p-3.5 sm:p-4 px-4 sm:px-6 flex items-center justify-between gap-2 border-t border-white/80 bg-white/75 backdrop-blur-md shrink-0 sticky bottom-0 z-20">
              {{ $footer }}
            </div>
          @endif
        </form>
      @else
        @if($customBody)
          {{ $slot }}
        @else
          <div id="{{ $resolvedBodyId }}" class="p-4 sm:p-6 space-y-4 text-xs flex-1 overflow-y-auto  min-h-0 {{ $bodyClass }}">
            {{ $slot }}
          </div>
        @endif
        @if(isset($footer))
          <div id="{{ $resolvedFooterId }}" class="p-3.5 sm:p-4 px-4 sm:px-6 flex items-center justify-between gap-2 border-t border-white/80 bg-white/75 backdrop-blur-md shrink-0 sticky bottom-0 z-20">
            {{ $footer }}
          </div>
        @endif
      @endif
    </div>
  </div>
@endif
