(() => {
    const root = document.querySelector('[data-sh-leadership]');
    if (!root) return;

    const motionQuery = window.matchMedia('(prefers-reduced-motion: reduce)');
    let reduceMotion = motionQuery.matches;

    // 1. Kích hoạt scroll-reveal cô lập bằng IntersectionObserver
    if (!reduceMotion && 'IntersectionObserver' in window) {
        root.classList.add('sh-lead-js-ready');
        const revealObserver = new IntersectionObserver(
            (entries) => {
                for (const entry of entries) {
                    if (entry.isIntersecting) {
                        root.classList.add('is-revealed');
                        revealObserver.disconnect();
                        break;
                    }
                }
            },
            { threshold: 0.14, rootMargin: '0px 0px -32px 0px' }
        );
        revealObserver.observe(root);

        const rect = root.getBoundingClientRect();
        if (rect.top < window.innerHeight * 0.94 && rect.bottom > 0) {
            root.classList.add('is-revealed');
            revealObserver.disconnect();
        }

        const visObserver = new IntersectionObserver(
            (entries) => {
                for (const entry of entries) {
                    root.classList.toggle('is-offscreen', !entry.isIntersecting);
                }
            },
            { threshold: 0.01 }
        );
        visObserver.observe(root);
    } else {
        root.classList.add('is-revealed');
    }

    motionQuery.addEventListener?.('change', (e) => {
        reduceMotion = e.matches;
        if (reduceMotion) {
            root.style.setProperty('--shl-px', '0');
            root.style.setProperty('--shl-py', '0');
        }
    });

    // 2. Tương tác Spotlight tập trung vào PHONG NHÃ hoặc CÁT TƯỜNG (hover xem trước + click khóa)
    const triggers = Array.from(root.querySelectorAll('[data-shl-focus]'));
    let lockedRole = '';

    function applySpotlight(role) {
        if (!role) {
            root.removeAttribute('data-spotlight');
        } else {
            root.setAttribute('data-spotlight', role);
        }
        for (const el of triggers) {
            const matches = el.getAttribute('data-shl-focus') === role;
            el.classList.toggle('is-active', matches);
            if (el.tagName === 'BUTTON') {
                el.setAttribute('aria-pressed', matches ? 'true' : 'false');
            }
        }
    }

    for (const el of triggers) {
        const role = el.getAttribute('data-shl-focus') || '';
        el.addEventListener('mouseenter', () => applySpotlight(role));
        el.addEventListener('focus', () => applySpotlight(role));
        el.addEventListener('blur', () => applySpotlight(lockedRole));
        el.addEventListener('mouseleave', () => applySpotlight(lockedRole));
        el.addEventListener('click', () => {
            lockedRole = lockedRole === role ? '' : role;
            applySpotlight(lockedRole);
        });
    }

    root.addEventListener('mouseleave', () => applySpotlight(lockedRole));

    // 3. Parallax mượt theo chuột trên sân khấu ảnh thư viện thật & chân dung Ban điều hành
    let targetX = 0;
    let targetY = 0;
    let curX = 0;
    let curY = 0;
    let rafId = 0;

    function tickParallax() {
        rafId = 0;
        if (reduceMotion) return;
        curX += (targetX - curX) * 0.1;
        curY += (targetY - curY) * 0.1;
        root.style.setProperty('--shl-px', curX.toFixed(4));
        root.style.setProperty('--shl-py', curY.toFixed(4));

        if (Math.abs(targetX - curX) > 0.002 || Math.abs(targetY - curY) > 0.002) {
            rafId = window.requestAnimationFrame(tickParallax);
        }
    }

    function scheduleParallax() {
        if (!rafId && !reduceMotion) {
            rafId = window.requestAnimationFrame(tickParallax);
        }
    }

    const canHover = window.matchMedia('(hover: hover) and (pointer: fine)');
    root.addEventListener('pointermove', (e) => {
        if (reduceMotion || !canHover.matches || window.innerWidth <= 768) return;
        const rect = root.getBoundingClientRect();
        if (!rect.width || !rect.height) return;
        targetX = Math.max(-1, Math.min(1, ((e.clientX - rect.left) / rect.width - 0.5) * 2));
        targetY = Math.max(-1, Math.min(1, ((e.clientY - rect.top) / rect.height - 0.5) * 2));
        scheduleParallax();
    });

    root.addEventListener('pointerleave', () => {
        targetX = 0;
        targetY = 0;
        scheduleParallax();
    });
})();
