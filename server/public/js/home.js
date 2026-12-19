/* ==========================================================================
   SÁCH HAY — HOMEPAGE INTERACTIONS (Hero Slider, Flash Clock, Bento Reveal)
   ========================================================================== */
(function () {
    'use strict';

    const motion = window.matchMedia('(prefers-reduced-motion: reduce)');

    /* 1. Flash Sale Countdown Clock */
    document.querySelectorAll('[data-flash-end]').forEach(flashClock => {
        const digits = flashClock.querySelectorAll('[data-flash-digit]');
        const end = Number(flashClock.dataset.flashEnd);
        if (!digits.length || !end) return;
        function updateClock() {
            const seconds = Math.max(0, end - Math.floor(Date.now() / 1000));
            const parts = [Math.floor(seconds / 3600), Math.floor(seconds / 60) % 60, seconds % 60];
            digits.forEach((digit, index) => {
                digit.textContent = String(parts[index] ?? 0).padStart(2, '0');
            });
        }
        updateClock();
        setInterval(updateClock, 1000);
    });

    /* 2. Hero Banner Carousel */
    const hero = document.querySelector('[data-hero-slider]');
    if (hero) {
        const slides = Array.from(hero.querySelectorAll('[data-hero-slide]'));
        const dots = Array.from(hero.querySelectorAll('[data-hero-dot]'));
        const prog = hero.querySelector('[data-hero-progress]');
        let current = 0;
        function syncProgress() {
            if (prog && slides.length > 0) {
                prog.style.width = (((current + 1) / slides.length) * 100).toFixed(1) + '%';
            }
        }
        function showSlide(index) {
            if (!slides.length) return;
            slides[current].hidden = true;
            dots[current]?.setAttribute('aria-pressed', 'false');
            current = (index + slides.length) % slides.length;
            slides[current].hidden = false;
            dots[current]?.setAttribute('aria-pressed', 'true');
            syncProgress();
        }
        syncProgress();
        hero.querySelectorAll('[data-hero-step]').forEach(button => {
            button.addEventListener('click', () => showSlide(current + Number(button.dataset.heroStep)));
        });
        dots.forEach((dot, index) => dot.addEventListener('click', () => showSlide(index)));
        let touchStartX = 0;
        hero.addEventListener('touchstart', e => {
            touchStartX = e.changedTouches?.[0]?.clientX || 0;
        }, { passive: true });
        hero.addEventListener('touchend', e => {
            const dx = (e.changedTouches?.[0]?.clientX || 0) - touchStartX;
            if (Math.abs(dx) > 40) showSlide(current + (dx < 0 ? 1 : -1));
        }, { passive: true });
        if (!motion.matches && slides.length > 1) {
            setInterval(() => {
                if (!document.hidden && !hero.matches(':hover, :focus-within')) showSlide(current + 1);
            }, 5000);
        }
    }

    /* 3. Bento Category Grid Scroll Reveal */
    const bentoSection = document.querySelector('[data-cat-bento]');
    if (bentoSection) {
        if (motion.matches || !('IntersectionObserver' in window)) {
            bentoSection.classList.add('is-inview', 'is-settled');
        } else {
            bentoSection.classList.add('cat-bento-reveal-ready');
            const observer = new IntersectionObserver(entries => {
                entries.forEach(entry => {
                    if (!entry.isIntersecting) return;
                    bentoSection.classList.add('is-inview');
                    observer.unobserve(bentoSection);
                    setTimeout(() => bentoSection.classList.add('is-settled'), 820);
                });
            }, { threshold: 0.12 });
            observer.observe(bentoSection);
        }
    }

    /* 4. Quick Category Icon Bar — Keyboard Arrow Navigation & Smooth Anchor Jump */
    const quickBar = document.querySelector('[data-quick-icons]');
    if (quickBar) {
        const items = Array.from(quickBar.querySelectorAll('[data-qicon-item]'));
        quickBar.addEventListener('keydown', e => {
            if (e.key !== 'ArrowRight' && e.key !== 'ArrowLeft') return;
            const idx = items.indexOf(document.activeElement);
            if (idx === -1) return;
            e.preventDefault();
            const next = items[(idx + (e.key === 'ArrowRight' ? 1 : -1) + items.length) % items.length];
            next.focus({ preventScroll: true });
            next.scrollIntoView({ behavior: motion.matches ? 'auto' : 'smooth', inline: 'center', block: 'nearest' });
        });
    }
})();
