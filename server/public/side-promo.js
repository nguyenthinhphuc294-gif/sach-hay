/* ==========================================================================
   FLOATING SIDE PROMO BANNERS CONTROLLER (side-promo.js)
   - Default hidden in CSS; shown (.is-clear) ONLY when JS confirms zero overlap
     between each banner's vertical zone and any [data-full-bleed] section
   - Uses IntersectionObserver on [data-full-bleed] + rAF-throttled getBoundingClientRect
   - Fails safe (stays hidden) if JS is disabled or observer throws
   ========================================================================== */
(function () {
    'use strict';

    const promos = Array.from(document.querySelectorAll('[data-side-promo]'));
    if (!promos.length) return;

    function hideAllSafely() {
        promos.forEach((aside) => aside.classList.remove('is-clear'));
    }

    try {
        if (!('IntersectionObserver' in window)) {
            hideAllSafely();
            return;
        }

        const siteHeader = document.querySelector('.site-header');
        const fullBleeds = Array.from(document.querySelectorAll('[data-full-bleed]'));
        const activeBleeds = new Set();
        let ioReady = false;
        let rafId = 0;

        const reducedMotion = () =>
            Boolean(window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches);

        function syncHeaderHeight() {
            if (!siteHeader) return;
            const pos = window.getComputedStyle(siteHeader).position;
            const rect = siteHeader.getBoundingClientRect();
            const h = pos === 'sticky' || pos === 'fixed'
                ? Math.round(rect.height)
                : Math.max(0, Math.round(rect.bottom));
            document.documentElement.style.setProperty('--side-promo-header-h', h + 'px');
        }

        function evaluateOverlap() {
            rafId = 0;
            try {
                syncHeaderHeight();

                if (window.innerWidth < 1664 || window.innerHeight < 540) {
                    hideAllSafely();
                    return;
                }

                const candidates = ioReady ? activeBleeds : fullBleeds;

                promos.forEach((aside) => {
                    if (aside.hidden) {
                        aside.classList.remove('is-clear');
                        return;
                    }

                    const pRect = aside.getBoundingClientRect();
                    if (pRect.width <= 0 || pRect.height <= 0) {
                        aside.classList.remove('is-clear');
                        return;
                    }

                    let overlapped = false;
                    for (const bleedEl of candidates) {
                        const bRect = bleedEl.getBoundingClientRect();
                        if (bRect.height <= 0 || bRect.width <= 0) continue;
                        // Vertical band overlap check between banner [top, bottom] and full-bleed section
                        if (bRect.bottom > pRect.top - 4 && bRect.top < pRect.bottom + 4) {
                            overlapped = true;
                            break;
                        }
                    }

                    if (overlapped) {
                        if (aside.contains(document.activeElement) && typeof document.activeElement.blur === 'function') {
                            document.activeElement.blur();
                        }
                        aside.classList.remove('is-clear');
                    } else {
                        aside.classList.add('is-clear');
                    }
                });
            } catch (_) {
                hideAllSafely();
            }
        }

        function scheduleEvaluate() {
            if (!rafId) {
                rafId = window.requestAnimationFrame(evaluateOverlap);
            }
        }

        // Watch all [data-full-bleed] sections via IntersectionObserver
        const observer = new IntersectionObserver((entries) => {
            ioReady = true;
            entries.forEach((entry) => {
                if (entry.isIntersecting) {
                    activeBleeds.add(entry.target);
                } else {
                    activeBleeds.delete(entry.target);
                }
            });
            scheduleEvaluate();
        }, {
            root: null,
            rootMargin: '80px 0px 80px 0px',
            threshold: 0
        });

        fullBleeds.forEach((el) => observer.observe(el));

        window.addEventListener('scroll', scheduleEvaluate, { passive: true });
        window.addEventListener('resize', scheduleEvaluate, { passive: true });

        // Dismiss button ("×"): hides banner only until page reload (no storage/cookies)
        promos.forEach((aside) => {
            const closeBtn = aside.querySelector('[data-side-promo-close]');
            if (closeBtn) {
                closeBtn.addEventListener('click', (event) => {
                    event.preventDefault();
                    event.stopPropagation();
                    aside.hidden = true;
                    aside.classList.remove('is-clear');
                });
            }

            const link = aside.querySelector('[data-side-promo-link="left"]');
            if (link) {
                link.addEventListener('click', (event) => {
                    const href = link.getAttribute('href') || '';
                    if (!href.startsWith('#')) return;
                    const target = document.querySelector(href) || document.querySelector('.flash-sale');
                    if (!target) return;
                    event.preventDefault();
                    const headerH = siteHeader ? siteHeader.getBoundingClientRect().height : 0;
                    const topY = window.scrollY + target.getBoundingClientRect().top - headerH - 16;
                    window.scrollTo({
                        top: Math.max(0, topY),
                        behavior: reducedMotion() ? 'auto' : 'smooth'
                    });
                });
            }
        });

        // Pause CSS animations when browser tab is hidden
        function syncTabVisibility() {
            document.documentElement.classList.toggle('side-promo-tab-hidden', document.hidden);
        }

        document.addEventListener('visibilitychange', syncTabVisibility);
        syncTabVisibility();
        evaluateOverlap();
    } catch (_) {
        hideAllSafely();
    }
})();
