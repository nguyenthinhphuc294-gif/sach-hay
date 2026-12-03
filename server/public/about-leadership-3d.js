(() => {
    const root = document.querySelector('[data-sh-leadership]');
    if (!root) return;

    const motionQuery = window.matchMedia('(prefers-reduced-motion: reduce)');
    let reduceMotion = motionQuery.matches;
    motionQuery.addEventListener?.('change', (e) => {
        reduceMotion = e.matches;
        if (reduceMotion) {
            root.style.setProperty('--shl-px', '0');
            root.style.setProperty('--shl-py', '0');
        }
    });

    // 1. Hiệu ứng xuất hiện khi cuộn đến section (cô lập, không phụ thuộc script ngoài)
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
            { threshold: 0.14, rootMargin: '0px 0px -36px 0px' }
        );
        revealObserver.observe(root);
        const rect = root.getBoundingClientRect();
        if (rect.top < window.innerHeight * 0.92 && rect.bottom > 0) {
            root.classList.add('is-revealed');
            revealObserver.disconnect();
        }
    } else {
        root.classList.add('is-revealed');
    }

    // Tự động tạm dừng animation khi section ra khỏi vùng hiển thị
    if ('IntersectionObserver' in window) {
        const perfObserver = new IntersectionObserver(
            (entries) => {
                for (const entry of entries) {
                    root.classList.toggle('is-offscreen', !entry.isIntersecting);
                }
            },
            { threshold: 0.01 }
        );
        perfObserver.observe(root);
    }

    // 2. Chuyển spotlight tương tác giữa Giám đốc (Nam áo đỏ) & Thư ký (Nữ áo đen)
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
        el.addEventListener('mouseenter', () => {
            applySpotlight(role);
        });
        el.addEventListener('focus', () => {
            applySpotlight(role);
        });
        el.addEventListener('blur', () => {
            applySpotlight(lockedRole);
        });
        el.addEventListener('mouseleave', () => {
            applySpotlight(lockedRole);
        });
        el.addEventListener('click', () => {
            lockedRole = (lockedRole === role) ? '' : role;
            applySpotlight(lockedRole);
        });
    }

    root.addEventListener('mouseleave', () => {
        applySpotlight(lockedRole);
    });

    // 3. Hiệu ứng 3D parallax mượt theo chuột
    const stageWrap = root.querySelector('[data-shl-stage-wrap]');
    if (!stageWrap) return;

    let targetX = 0;
    let targetY = 0;
    let curX = 0;
    let curY = 0;
    let rafId = 0;

    function tickParallax() {
        rafId = 0;
        if (reduceMotion) return;
        curX += (targetX - curX) * 0.11;
        curY += (targetY - curY) * 0.11;
        root.style.setProperty('--shl-px', curX.toFixed(4));
        root.style.setProperty('--shl-py', curY.toFixed(4));

        if (Math.abs(targetX - curX) > 0.002 || Math.abs(targetY - curY) > 0.002) {
            rafId = window.requestAnimationFrame(tickParallax);
        }
    }

    function scheduleTick() {
        if (!rafId && !reduceMotion) {
            rafId = window.requestAnimationFrame(tickParallax);
        }
    }

    const canHover = window.matchMedia('(hover: hover) and (pointer: fine)');
    root.addEventListener('pointermove', (e) => {
        if (reduceMotion || !canHover.matches || window.innerWidth <= 768) return;
        const rect = root.getBoundingClientRect();
        if (!rect.width || !rect.height) return;
        const nx = ((e.clientX - rect.left) / rect.width - 0.5) * 2;
        const ny = ((e.clientY - rect.top) / rect.height - 0.5) * 2;
        targetX = Math.max(-1, Math.min(1, nx));
        targetY = Math.max(-1, Math.min(1, ny));
        scheduleTick();
    });

    root.addEventListener('pointerleave', () => {
        targetX = 0;
        targetY = 0;
        scheduleTick();
    });
})();
