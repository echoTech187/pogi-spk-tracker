@props([
    'id',
    'title' => '',
    'subtitle' => '',
    'icon' => 'info',
    'iconBg' => 'bg-emerald-100 text-[#16b3ac]',
    'avatarText' => null,
    'avatarId' => null,
    'titleId' => null,
    'subtitleId' => null,
    'maxWidth' => 'max-w-2xl',
    'closeAction' => '',
    'formId' => null,
    'formOnsubmit' => null,
])

<div id="{{ $id }}" role="dialog" aria-modal="true" aria-labelledby="{{ $titleId ?? $id . 'Title' }}" class="pogi-modal-overlay fixed inset-0 z-[9999] bg-slate-900/45 backdrop-blur-md hidden flex items-center justify-center p-0 sm:p-4">
  <div class="pogi-modal-card bg-[#ebf1f6]/95 backdrop-blur-xl rounded-none sm:rounded-[28px] {{ $maxWidth }} w-full h-full sm:h-auto max-h-full sm:max-h-[90vh] flex flex-col shadow-2xl border border-white/90 overflow-hidden relative z-10 animate-scale-in">
    <!-- Modal Header (Sticky) -->
    <div class="p-4 sm:p-5 pb-3 sm:pb-4 flex items-center justify-between border-b border-white/80 bg-white/70 backdrop-blur-md shrink-0 sticky top-0 z-20">
      <div class="flex items-center gap-2.5 min-w-0">
        @if($avatarText !== null || $avatarId !== null)
          <div id="{{ $avatarId ?? $id . 'Avatar' }}" class="w-10 h-10 rounded-xl {{ $iconBg }} font-bold text-sm flex items-center justify-center shrink-0 shadow-xs">
            {{ $avatarText ?? 'DR' }}
          </div>
        @else
          <div id="{{ $id }}IconWrap" class="w-10 h-10 rounded-xl {{ $iconBg }} flex items-center justify-center font-bold shrink-0 shadow-xs">
            <span id="{{ $id }}Icon" class="material-symbols-outlined text-xl" aria-hidden="true">{{ $icon }}</span>
          </div>
        @endif
        <div class="min-w-0">
          <h3 id="{{ $titleId ?? $id . 'Title' }}" class="font-extrabold text-slate-900 text-sm leading-snug tracking-tight truncate">{{ $title }}</h3>
          <p id="{{ $subtitleId ?? $id . 'Subtitle' }}" class="text-xs text-slate-600 truncate" @if(empty($subtitle)) style="display:none;" @endif>{{ $subtitle }}</p>
        </div>
      </div>
      <button type="button" aria-label="Tutup dialog" title="Tutup" onclick="{{ $closeAction ?: "document.getElementById('{$id}').classList.add('hidden')" }}" class="neu-icon-well w-11 h-11 sm:w-9 sm:h-9 rounded-xl text-slate-600 hover:text-slate-900 flex items-center justify-center cursor-pointer shrink-0 transition-colors">
        <span class="material-symbols-outlined text-lg" aria-hidden="true">close</span>
      </button>
    </div>

    @if($formId)
      <form id="{{ $formId }}" @if($formOnsubmit) onsubmit="{{ $formOnsubmit }}" @endif autocomplete="off" class="flex flex-col flex-1 min-h-0 overflow-hidden">
        <!-- Modal Body (Single Scrollable Container) -->
        <div id="{{ $id }}Body" class="p-4 sm:p-6 space-y-4 text-sm sm:text-xs leading-relaxed flex-1 overflow-y-auto bg-white/60 min-h-0">
          {{ $slot }}
        </div>

        <!-- Modal Footer (Sticky) -->
        @if(isset($footer))
          <div id="{{ $id }}Footer" class="p-3.5 sm:p-4 px-4 sm:px-6 flex items-center justify-between border-t border-white/80 bg-white/75 backdrop-blur-md shrink-0 sticky bottom-0 z-20">
            {{ $footer }}
          </div>
        @endif
      </form>
    @else
      <!-- Modal Body (Single Scrollable Container) -->
      <div id="{{ $id }}Body" class="p-4 sm:p-6 space-y-4 text-xs flex-1 overflow-y-auto bg-white/60 min-h-0">
        {{ $slot }}
      </div>

      <!-- Modal Footer (Sticky) -->
      @if(isset($footer))
        <div id="{{ $id }}Footer" class="p-3.5 sm:p-4 px-4 sm:px-6 flex items-center justify-between border-t border-white/80 bg-white/75 backdrop-blur-md shrink-0 sticky bottom-0 z-20">
          {{ $footer }}
        </div>
      @endif
    @endif
  </div>
</div>
