/**
 * POGI Reusable Bottom-Sheet Drawer Engine (drawer-bottom.js)
 * Single source of truth JS untuk gesture swipe, pill handle, flush footer actions,
 * dan portal responsive drawer (< 640px untuk modal, < 1024px untuk split-pane).
 */
(function initPogiDrawerComponent() {
  if (typeof window === 'undefined' || window.__pogiDrawerInit) return;
  window.__pogiDrawerInit = true;

  function portalToBody(el) {
    if (!el) return;
    if (!el._pogiOrigParent) {
      el._pogiOrigParent = el.parentNode;
      el._pogiNextSibling = el.nextSibling;
    }
    if (el.parentNode !== document.body) {
      document.body.appendChild(el);
    }
  }

  function restoreToOrigin(el) {
    if (!el || !el._pogiOrigParent) return;
    if (el.parentNode !== el._pogiOrigParent) {
      const ref = (el._pogiNextSibling && el._pogiNextSibling.parentNode === el._pogiOrigParent)
        ? el._pogiNextSibling
        : null;
      el._pogiOrigParent.insertBefore(el, ref);
    }
  }

  function syncBodyScrollLock() {
    if (typeof window.pogiSyncBodyScrollLock === 'function') {
      window.pogiSyncBodyScrollLock();
      return;
    }
    const hasOpenModal = Boolean(document.querySelector('.pogi-modal-overlay:not(.hidden)'));
    const hasOpenDrawer = Boolean(document.querySelector('.pogi-drawer-sheet.pogi-drawer-active'));
    document.body.classList.toggle('overflow-hidden', hasOpenModal || hasOpenDrawer);
  }

  function normalizeFooterActions(card) {
    if (!card) return;
    const candidates = [
      card.querySelector(':scope > .sticky.bottom-0'),
      card.querySelector(':scope > form > .sticky.bottom-0'),
      card.querySelector(':scope > .border-t'),
      card.querySelector(':scope > form > .border-t'),
      card.querySelector('[data-drawer-actions]')
    ].filter(Boolean);

    // Tangani footer dinamis seperti window.pogiConfirm & window.pogiPrompt (jangan sentuh body .overflow-y-auto)
    if (candidates.length === 0) {
      const lastChild = card.lastElementChild;
      if (lastChild && lastChild.tagName === 'DIV' && !lastChild.classList.contains('overflow-y-auto') && !lastChild.hasAttribute('data-drawer-body') && lastChild.children.length > 0) {
        const allActionEls = Array.from(lastChild.children).every((ch) => ch.tagName === 'BUTTON' || ch.tagName === 'A');
        if (allActionEls) candidates.push(lastChild);
      }
    }

    candidates.forEach((footer) => {
      if (footer.classList.contains('pogi-drawer-action-bar')) return;
      const children = Array.from(footer.children);
      if (children.length === 0) return;

      const allButtonsOrLinks = children.every((ch) => ch.tagName === 'BUTTON' || ch.tagName === 'A');
      if (allButtonsOrLinks) {
        footer.classList.add('pogi-drawer-action-bar');
        return;
      }

      if (children.length === 1 && children[0].tagName === 'DIV') {
        const innerBtns = Array.from(children[0].children);
        if (innerBtns.length > 0 && innerBtns.every((ch) => ch.tagName === 'BUTTON' || ch.tagName === 'A')) {
          footer.classList.add('pogi-drawer-action-bar-parent');
          children[0].classList.add('pogi-drawer-action-bar');
        }
      }

      // Tangani footer dengan keterangan opsional di kiri + tombol aksi di kanan (mis. auditDetailModal / archiveModal):
      // sembunyikan info meta sekunder di mobile (< 640px) saat hanya ada 1 tombol utama agar seragam flush bottom
      const nonBtnEls = children.filter((ch) => ch.tagName !== 'BUTTON' && ch.tagName !== 'A');
      const btnEls = children.filter((ch) => ch.tagName === 'BUTTON' || ch.tagName === 'A');
      if (nonBtnEls.length === 1 && btnEls.length >= 1) {
        nonBtnEls[0].classList.add('hidden', 'sm:flex');
        footer.classList.add('pogi-drawer-action-bar');
      }
    });
  }

  function attachSwipe(card, opts = {}) {
    if (!card) return;
    const breakpoint = Number(opts.breakpoint || card.dataset.pogiDrawerBreakpoint || 640);
    card.dataset.pogiDrawerBreakpoint = String(breakpoint);
    if (typeof opts.onClose === 'function') {
      card.__pogiOnDrawerClose = opts.onClose;
    }

    normalizeFooterActions(card);

    let handleWrap = card.querySelector(':scope > .pogi-drawer-handle-wrap');
    if (!handleWrap) {
      handleWrap = document.createElement('div');
      handleWrap.className = 'pogi-drawer-handle-wrap flex justify-center pt-2.5 pb-1 shrink-0 cursor-grab active:cursor-grabbing touch-none';
      handleWrap.innerHTML = '<span class="w-10 h-1.5 rounded-full bg-slate-300/90 block" aria-hidden="true"></span>';
      card.insertBefore(handleWrap, card.firstChild);
    }
    handleWrap.classList.remove('sm:hidden', 'lg:hidden');
    handleWrap.classList.add(breakpoint >= 1024 ? 'lg:hidden' : 'sm:hidden');

    if (card.dataset.pogiDrawerBound === '1') return;
    card.dataset.pogiDrawerBound = '1';

    let startY = 0;
    let currentDeltaY = 0;
    let isDragging = false;

    const getBodyEl = () => card.querySelector(opts.bodySelector || '.modal-body-scrollable, .overflow-y-auto, [id$="Body"], [id$="DrawerBody"]');

    const canStartDrag = (target) => {
      const bp = Number(card.dataset.pogiDrawerBreakpoint || 640);
      if (window.innerWidth >= bp) return false;
      if (!target || !target.closest) return false;
      if (target.closest('.pogi-drawer-handle-wrap, .pogi-drawer-header, .modal-header-sticky')) return true;
      const bodyEl = getBodyEl();
      if (bodyEl && bodyEl.scrollTop <= 0 && !target.closest('input, textarea, select, button, a')) {
        return true;
      }
      return false;
    };

    card.addEventListener('touchstart', (e) => {
      if (e.touches.length !== 1 || !canStartDrag(e.target)) return;
      startY = e.touches[0].clientY;
      currentDeltaY = 0;
      isDragging = true;
      card.classList.add('pogi-drawer-dragging');
    }, { passive: true });

    card.addEventListener('touchmove', (e) => {
      if (!isDragging || e.touches.length !== 1) return;
      const deltaY = e.touches[0].clientY - startY;
      currentDeltaY = deltaY;
      if (deltaY > 0) {
        card.style.transform = `translateY(${deltaY}px)`;
      } else {
        const damped = Math.max(-32, deltaY * 0.25);
        card.style.transform = `translateY(${damped}px)`;
      }
    }, { passive: true });

    const finishDrag = () => {
      if (!isDragging) return;
      isDragging = false;
      card.classList.remove('pogi-drawer-dragging');

      const remainingHeight = card.offsetHeight - currentDeltaY;
      if (currentDeltaY > 90 || (currentDeltaY > 0 && remainingHeight < window.innerHeight * 0.15)) {
        card.style.transform = 'translateY(100%)';
        setTimeout(() => {
          card.style.transform = '';
          card.classList.remove('pogi-drawer-expanded');
          if (typeof card.__pogiOnDrawerClose === 'function') {
            card.__pogiOnDrawerClose();
            return;
          }
          const overlay = card.closest('.pogi-modal-overlay, [role="dialog"], [role="alertdialog"]');
          const closeBtn = card.querySelector('[aria-label*="Tutup"], [aria-label*="Close"], [data-pogi-cancel]');
          if (closeBtn) {
            closeBtn.click();
          } else if (overlay) {
            overlay.classList.add('hidden');
          }
        }, 180);
      } else {
        if (currentDeltaY < -50) {
          card.classList.add('pogi-drawer-expanded');
        } else if (currentDeltaY > 30) {
          card.classList.remove('pogi-drawer-expanded');
        }
        card.style.transform = '';
      }
      currentDeltaY = 0;
    };

    card.addEventListener('touchend', finishDrag, { passive: true });
    card.addEventListener('touchcancel', finishDrag, { passive: true });
  }

  function openResponsiveDrawer(panelEl, backdropEl, opts = {}) {
    if (!panelEl) return;
    const breakpoint = Number(opts.breakpoint || 1024);
    const zBackdrop = String(opts.zIndexBackdrop || 9980);
    const zDrawer = String(opts.zIndexDrawer || 9985);

    if (backdropEl) {
      portalToBody(backdropEl);
      backdropEl.classList.remove('hidden');
      backdropEl.classList.add('pogi-drawer-backdrop');
      backdropEl.style.display = 'block';
      backdropEl.style.position = 'fixed';
      backdropEl.style.inset = '0';
      backdropEl.style.width = '100vw';
      backdropEl.style.height = '100dvh';
      backdropEl.style.zIndex = zBackdrop;
    }

    portalToBody(panelEl);
    panelEl.classList.remove('hidden', 'pogi-drawer-expanded', 'pogi-drawer-dragging');
    panelEl.classList.add('pogi-drawer-sheet', 'pogi-drawer-active');
    panelEl.style.zIndex = zDrawer;
    panelEl.style.transform = '';
    if (window.innerWidth < breakpoint && !panelEl.hasAttribute('role')) {
      panelEl.dataset.pogiDynamicRole = '1';
      panelEl.setAttribute('role', 'dialog');
      panelEl.setAttribute('aria-modal', 'true');
    }

    const bodyEl = opts.bodySelector
      ? panelEl.querySelector(opts.bodySelector)
      : panelEl.querySelector('.modal-body-scrollable, .overflow-y-auto, [id$="Body"], [id$="DrawerBody"]');
    if (bodyEl) bodyEl.scrollTop = 0;

    attachSwipe(panelEl, {
      breakpoint,
      bodySelector: opts.bodySelector,
      onClose: opts.onClose
    });
    syncBodyScrollLock();
  }

  function closeResponsiveDrawer(panelEl, backdropEl) {
    if (backdropEl) {
      backdropEl.classList.add('hidden');
      backdropEl.classList.remove('pogi-drawer-backdrop');
      backdropEl.style.display = '';
      backdropEl.style.position = '';
      backdropEl.style.inset = '';
      backdropEl.style.width = '';
      backdropEl.style.height = '';
      backdropEl.style.zIndex = '';
      restoreToOrigin(backdropEl);
    }

    if (panelEl) {
      panelEl.classList.remove('pogi-drawer-active', 'pogi-drawer-expanded', 'pogi-drawer-dragging');
      panelEl.classList.add('hidden');
      panelEl.style.zIndex = '';
      panelEl.style.transform = '';
      panelEl.style.display = '';
      if (panelEl.dataset.pogiDynamicRole === '1') {
        panelEl.removeAttribute('role');
        panelEl.removeAttribute('aria-modal');
        delete panelEl.dataset.pogiDynamicRole;
      }
      restoreToOrigin(panelEl);
    }
    syncBodyScrollLock();
  }

  function scanDrawers() {
    document.querySelectorAll('.pogi-modal-card').forEach((card) => attachSwipe(card, { breakpoint: 640 }));
  }

  window.PogiDrawer = {
    attachSwipe,
    normalizeFooterActions,
    openResponsiveDrawer,
    closeResponsiveDrawer,
    syncBodyScrollLock,
    scanDrawers
  };

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', scanDrawers);
  } else {
    scanDrawers();
  }
  window.addEventListener('load', scanDrawers);

  function trackTriggerOrigins() {
    if (window.__pogiOriginTracked) return;
    window.__pogiOriginTracked = true;

    const reducedMotion = () =>
      typeof window.matchMedia === 'function' &&
      window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    const isTriggerEl = (el) => {
      if (!el) return null;
      return el.closest('button, a, [role="button"]');
    };

    document.addEventListener('pointerdown', (e) => {
      const btn = isTriggerEl(e.target);
      if (!btn) return;
      const rect = btn.getBoundingClientRect();
      window.__pogiLastTriggerRect = {
        cx: rect.left + rect.width / 2,
        cy: rect.top + rect.height / 2,
        ts: Date.now()
      };

      if (reducedMotion()) return;
      const onclickAttr = btn.getAttribute('onclick') || '';
      const isModalOrDrawerTrigger =
        btn.hasAttribute('data-fab-trigger') ||
        /modal|drawer|open|filter|detail|edit|add|tambah|balance|reassign|confirm/i.test(onclickAttr);
      if (!isModalOrDrawerTrigger) return;

      const computedPos = window.getComputedStyle(btn).position;
      if (computedPos === 'static') btn.classList.add('pogi-ripple-host');
      const ripple = document.createElement('span');
      ripple.className = 'pogi-btn-ripple';
      ripple.setAttribute('aria-hidden', 'true');
      ripple.style.left = (e.clientX - rect.left) + 'px';
      ripple.style.top = (e.clientY - rect.top) + 'px';
      btn.appendChild(ripple);
      setTimeout(() => ripple.remove(), 400);
    }, { passive: true, capture: true });
  }

  function applyOriginToModalCard(overlay) {
    if (!overlay || overlay.classList.contains('hidden')) return;
    const card = overlay.querySelector('.pogi-modal-card');
    if (!card) return;

    const last = window.__pogiLastTriggerRect;
    if (!last || Date.now() - last.ts > 1200) {
      card.style.setProperty('--pogi-origin-x', '0px');
      card.style.setProperty('--pogi-origin-y', '14px');
      return;
    }

    const clamp = (v, min, max) => Math.max(min, Math.min(max, v));
    const vcx = window.innerWidth / 2;
    const vcy = window.innerHeight / 2;
    const dx = clamp(Math.round((last.cx - vcx) * 0.28), -160, 160);
    const dy = clamp(Math.round((last.cy - vcy) * 0.28), -120, 120);
    card.style.setProperty('--pogi-origin-x', dx + 'px');
    card.style.setProperty('--pogi-origin-y', dy + 'px');
  }

  function startObserver() {
    trackTriggerOrigins();
    if (typeof MutationObserver === 'undefined' || !document.body) return;
    const mo = new MutationObserver((mutations) => {
      for (const m of mutations) {
        if (m.type === 'childList') {
          m.addedNodes.forEach((node) => {
            if (!node || node.nodeType !== 1) return;
            if (node.matches && node.matches('.pogi-modal-card')) attachSwipe(node, { breakpoint: 640 });
            node.querySelectorAll?.('.pogi-modal-card').forEach((card) => attachSwipe(card, { breakpoint: 640 }));
          });
        } else if (m.type === 'attributes' && m.attributeName === 'class' && m.target?.classList?.contains('pogi-modal-overlay')) {
          if (m.target.classList.contains('hidden')) {
            const card = m.target.querySelector('.pogi-modal-card');
            if (card) {
              card.classList.remove('pogi-drawer-expanded', 'pogi-drawer-dragging');
              card.style.transform = '';
            }
          } else {
            applyOriginToModalCard(m.target);
          }
        }
      }
    });
    mo.observe(document.body, { childList: true, subtree: true, attributes: true, attributeFilter: ['class'] });
  }

  if (document.body) {
    startObserver();
  } else {
    document.addEventListener('DOMContentLoaded', startObserver);
  }
})();
