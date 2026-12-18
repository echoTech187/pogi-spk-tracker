@props([
  'id' => 'pogiFabMorph',
  'ariaLabel' => 'Buka menu aksi cepat',
  'closeAriaLabel' => 'Tutup menu',
  'accent' => '#16b3ac',
  'accentHover' => '#129b95',
])

<div
  id="{{ $id }}"
  data-fab-morph
  data-phase="idle"
  class="pogi-fab-morph-root"
  style="--fab-accent: {{ $accent }}; --fab-accent-hover: {{ $accentHover }};"
>
  <button
    type="button"
    data-fab-trigger
    class="pogi-fab-trigger"
    aria-label="{{ $ariaLabel }}"
    aria-expanded="false"
    aria-controls="{{ $id }}-dialog"
  >
    <span class="pogi-fab-ripple" aria-hidden="true"></span>
    <span class="pogi-fab-icon" aria-hidden="true">
      <span class="pogi-fab-bar pogi-fab-bar--h"></span>
      <span class="pogi-fab-bar pogi-fab-bar--v"></span>
    </span>
  </button>

  <div data-fab-overlay class="pogi-fab-overlay" aria-hidden="true">
    <div data-fab-backdrop class="pogi-fab-backdrop" aria-hidden="true"></div>

    <div
      id="{{ $id }}-dialog"
      data-fab-card
      role="dialog"
      aria-modal="true"
      aria-label="{{ $ariaLabel }}"
      class="pogi-fab-card"
    >
      <button
        type="button"
        data-fab-close
        class="pogi-fab-close"
        aria-label="{{ $closeAriaLabel }}"
      >
        <span class="pogi-fab-close-ripple" aria-hidden="true"></span>
        <svg width="20" height="20" viewBox="0 0 20 20" fill="none" aria-hidden="true">
          <path d="M5 5L15 15M15 5L5 15" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"/>
        </svg>
      </button>

      <ul class="pogi-fab-menu">
        {{ $slot }}
      </ul>
    </div>
  </div>
</div>
