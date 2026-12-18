/**
 * POGI FAB-to-Modal Morph Controller
 * Coordinates multi-phase icon morph (+ -> × -> —) with GPU-accelerated
 * circular backdrop expansion and modal card morph.
 */
(function () {
  function initFabMorphRoot(root) {
    if (!root || root.dataset.fabBound === '1') return;
    root.dataset.fabBound = '1';

    const trigger = root.querySelector('[data-fab-trigger]');
    const overlay = root.querySelector('[data-fab-overlay]');
    const backdrop = root.querySelector('[data-fab-backdrop]');
    const card = root.querySelector('[data-fab-card]');
    const closeBtn = root.querySelector('[data-fab-close]');
    if (!trigger || !overlay || !backdrop || !card || !closeBtn) return;

    let timers = [];
    const clearTimers = () => {
      timers.forEach((id) => clearTimeout(id));
      timers = [];
    };

    const reducedMotion = () =>
      typeof window.matchMedia === 'function' &&
      window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    const positionBackdropAtTrigger = () => {
      const rect = trigger.getBoundingClientRect();
      const cx = rect.left + rect.width / 2;
      const cy = rect.top + rect.height / 2;

      backdrop.style.left = cx + 'px';
      backdrop.style.top = cy + 'px';

      // Distance from trigger center to farthest viewport corner
      const dx = Math.max(cx, window.innerWidth - cx);
      const dy = Math.max(cy, window.innerHeight - cy);
      const radius = Math.hypot(dx, dy);
      const scale = Math.ceil((radius * 2) / 60) + 2;
      root.style.setProperty('--fab-backdrop-scale', String(scale));
    };

    const open = () => {
      const current = root.getAttribute('data-phase') || 'idle';
      if (current === 'open') return;
      clearTimers();
      positionBackdropAtTrigger();

      trigger.setAttribute('aria-expanded', 'true');
      overlay.classList.add('is-active');
      overlay.setAttribute('aria-hidden', 'false');

      if (reducedMotion()) {
        root.setAttribute('data-phase', 'open');
        closeBtn.focus({ preventScroll: true });
        return;
      }

      // Click ripple
      trigger.classList.remove('is-rippling');
      void trigger.offsetWidth;
      trigger.classList.add('is-rippling');

      // Phase 1: + -> ×
      root.setAttribute('data-phase', 'cross');

      // Phase 2: × -> —
      timers.push(setTimeout(() => {
        root.setAttribute('data-phase', 'line');
      }, 130));

      // Phase 3: Backdrop flood + Card morph + Staggered menu
      timers.push(setTimeout(() => {
        root.setAttribute('data-phase', 'open');
        closeBtn.focus({ preventScroll: true });
      }, 240));
    };

    const close = () => {
      const current = root.getAttribute('data-phase') || 'idle';
      if (current === 'idle' || current === 'closing') return;
      clearTimers();
      positionBackdropAtTrigger();

      if (reducedMotion()) {
        root.setAttribute('data-phase', 'idle');
        overlay.classList.remove('is-active');
        overlay.setAttribute('aria-hidden', 'true');
        trigger.setAttribute('aria-expanded', 'false');
        trigger.focus({ preventScroll: true });
        return;
      }

      // Ripple on close × button
      closeBtn.classList.remove('is-rippling');
      void closeBtn.offsetWidth;
      closeBtn.classList.add('is-rippling');

      // Reverse Phase 1: Fade menu + collapse card + shrink backdrop back to trigger
      root.setAttribute('data-phase', 'closing');

      // Reverse Phase 2: — -> ×
      timers.push(setTimeout(() => {
        root.setAttribute('data-phase', 'cross');
      }, 310));

      // Reverse Phase 3: × -> + (idle)
      timers.push(setTimeout(() => {
        root.setAttribute('data-phase', 'idle');
        overlay.classList.remove('is-active');
        overlay.setAttribute('aria-hidden', 'true');
        trigger.setAttribute('aria-expanded', 'false');
        trigger.classList.remove('is-rippling');
        closeBtn.classList.remove('is-rippling');
        trigger.focus({ preventScroll: true });
      }, 450));
    };

    trigger.addEventListener('click', open);
    closeBtn.addEventListener('click', close);

    // Click outside white card closes
    overlay.addEventListener('click', (e) => {
      if (e.target === overlay || e.target === backdrop) {
        close();
      }
    });

    // Escape key closes
    document.addEventListener('keydown', (e) => {
      if (e.key === 'Escape' && root.getAttribute('data-phase') === 'open') {
        close();
      }
    });

    // Expose imperative helpers
    root._pogiFabOpen = open;
    root._pogiFabClose = close;
  }

  window.pogiInitFabMorph = function (scope) {
    const container = scope || document;
    container.querySelectorAll('[data-fab-morph]').forEach(initFabMorphRoot);
  };

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', () => window.pogiInitFabMorph(document));
  } else {
    window.pogiInitFabMorph(document);
  }
})();
