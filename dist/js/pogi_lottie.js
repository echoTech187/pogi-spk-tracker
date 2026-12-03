/**
 * PogiLottie - Controller Animasi Lottie Teroptimasi untuk Konsol POGI SKP Tracker
 * Mendukung IntersectionObserver (jeda saat di luar layar), kontrol hover/replay, dan prefers-reduced-motion.
 */
(function (window, document) {
  'use strict';

  const instances = new Map();
  let visibilityObserver = null;

  function prefersReducedMotion() {
    return typeof window.matchMedia === 'function' && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  }

  function ensureObserver() {
    if (visibilityObserver || typeof window.IntersectionObserver !== 'function') {
      return visibilityObserver;
    }
    visibilityObserver = new window.IntersectionObserver(
      (entries) => {
        entries.forEach((entry) => {
          const rec = instances.get(entry.target);
          if (!rec || !rec.anim) return;
          if (prefersReducedMotion()) return;
          if (entry.isIntersecting) {
            if (rec.trigger === 'autoplay' && rec.loop) {
              rec.anim.play();
            }
          } else if (rec.trigger === 'autoplay') {
            rec.anim.pause();
          }
        });
      },
      { threshold: 0.05 }
    );
    return visibilityObserver;
  }

  function mount(container) {
    if (!container || container.dataset.lottieMounted === '1') {
      return instances.get(container)?.anim || null;
    }
    if (typeof window.lottie === 'undefined') {
      return null;
    }

    const src = container.dataset.lottie;
    if (!src) return null;

    const trigger = (container.dataset.lottieTrigger || 'autoplay').toLowerCase();
    const loop = container.dataset.lottieLoop !== 'false' && trigger !== 'once';
    const speed = Math.max(0.2, parseFloat(container.dataset.lottieSpeed || '1') || 1);
    const reduced = prefersReducedMotion();

    // Sembunyikan ikon/fallback bila Lottie siap di-render
    const fallbackEl = container.querySelector('[data-lottie-fallback]');
    if (fallbackEl) {
      fallbackEl.classList.add('hidden');
    }

    const anim = window.lottie.loadAnimation({
      container,
      renderer: 'svg',
      loop,
      autoplay: !reduced && trigger === 'autoplay',
      path: src,
      rendererSettings: {
        preserveAspectRatio: 'xMidYMid meet',
        progressiveLoad: true,
      },
    });

    anim.setSpeed(speed);
    container.dataset.lottieMounted = '1';

    if (reduced) {
      anim.addEventListener('DOMLoaded', () => {
        const endFrame = Math.max(0, (anim.totalFrames || 1) - 1);
        anim.goToAndStop(endFrame, true);
      });
    } else if (trigger === 'hover') {
      const target = container.closest('.group, button, a') || container;
      anim.addEventListener('DOMLoaded', () => {
        anim.goToAndStop(0, true);
      });
      target.addEventListener('mouseenter', () => {
        anim.setDirection(1);
        anim.goToAndPlay(0, true);
      });
      target.addEventListener('mouseleave', () => {
        if (!loop) return;
        anim.pause();
      });
    }

    instances.set(container, { anim, trigger, loop });
    const obs = ensureObserver();
    if (obs) obs.observe(container);

    return anim;
  }

  function mountAll(root = document) {
    if (typeof window.lottie === 'undefined') return;
    const nodes = root.querySelectorAll('[data-lottie]');
    nodes.forEach((node) => mount(node));
  }

  function getById(idOrEl) {
    const el = typeof idOrEl === 'string' ? document.getElementById(idOrEl) : idOrEl;
    if (!el) return null;
    if (el.dataset.lottieMounted !== '1') {
      mount(el);
    }
    return instances.get(el)?.anim || null;
  }

  function replay(idOrEl) {
    const anim = getById(idOrEl);
    if (!anim) return;
    if (prefersReducedMotion()) {
      anim.goToAndStop(Math.max(0, (anim.totalFrames || 1) - 1), true);
      return;
    }
    anim.goToAndPlay(0, true);
  }

  function play(idOrEl) {
    const anim = getById(idOrEl);
    if (anim && !prefersReducedMotion()) anim.play();
  }

  function pause(idOrEl) {
    const anim = getById(idOrEl);
    if (anim) anim.pause();
  }

  document.addEventListener('DOMContentLoaded', () => mountAll(document));

  window.PogiLottie = {
    mount,
    mountAll,
    replay,
    play,
    pause,
  };
})(window, document);
