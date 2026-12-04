(() => {
    const root = document.getElementById('shGsRoot');
    if (!root) return;

    const prefersReducedMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    // 1. Tạo 50 bông tuyết nhẹ rơi đều trên nền đỏ (chế độ CSS transform mượt nhẹ)
    const snowContainer = document.getElementById('shGsSnow');
    if (snowContainer && !prefersReducedMotion) {
        const flakeCount = window.innerWidth < 768 ? 26 : 50;
        const frag = document.createDocumentFragment();
        const glyphs = ['❄', '❅', '❆', '✻'];
        for (let i = 0; i < flakeCount; i++) {
            const el = document.createElement('span');
            el.className = 'sh-gs__flake';
            el.textContent = glyphs[i % glyphs.length];
            const leftPct = (i * 19.7 + (i % 5) * 3.1) % 98;
            const sizePx = 10 + (i % 5) * 4;
            const durSec = 8 + (i % 7) * 2.1;
            const delaySec = -((i * 1.37) % durSec);
            const swayPx = (i % 2 === 0 ? 1 : -1) * (10 + (i % 4) * 6);
            el.style.left = `${leftPct.toFixed(1)}%`;
            el.style.fontSize = `${sizePx}px`;
            el.style.opacity = (0.35 + (i % 4) * 0.16).toFixed(2);
            el.style.animationDuration = `${durSec.toFixed(1)}s`;
            el.style.animationDelay = `${delaySec.toFixed(1)}s`;
            el.style.setProperty('--sway', `${swayPx}px`);
            frag.appendChild(el);
        }
        snowContainer.appendChild(frag);
    }

    // 2. Đồng hồ đếm ngược 25/12 realtime
    const pad2 = (n) => String(Math.max(0, Math.floor(n))).padStart(2, '0');
    const cdBox = root.querySelector('[data-gs-countdown]');
    if (cdBox instanceof HTMLElement) {
        const targetTs = Number(cdBox.dataset.gsCountdown || 0);
        const dEl = cdBox.querySelector('[data-cd-d]');
        const hEl = cdBox.querySelector('[data-cd-h]');
        const mEl = cdBox.querySelector('[data-cd-m]');
        const sEl = cdBox.querySelector('[data-cd-s]');
        const updateClock = () => {
            const left = Math.max(0, targetTs - Math.floor(Date.now() / 1000));
            if (dEl) dEl.textContent = pad2(left / 86400);
            if (hEl) hEl.textContent = pad2((left % 86400) / 3600);
            if (mEl) mEl.textContent = pad2((left % 3600) / 60);
            if (sEl) sEl.textContent = pad2(left % 60);
        };
        updateClock();
        window.setInterval(updateClock, 1000);
    }

    // 3. Thanh trượt Before / After Góc Nhà Noel (chuột, touch, range input)
    const baStage = document.getElementById('shGsBaStage');
    const baRange = document.getElementById('shGsBaRange');
    if (baStage && baRange instanceof HTMLInputElement) {
        const setSplit = (pct) => {
            const num = Number(pct);
            const clamped = Math.min(100, Math.max(0, Number.isFinite(num) ? num : 50));
            baStage.style.setProperty('--split', `${clamped}%`);
            baStage.classList.add('is-touched');
            if (Math.abs(Number(baRange.value) - clamped) > 0.5) {
                baRange.value = String(Math.round(clamped));
            }
        };

        baRange.addEventListener('input', () => setSplit(baRange.value));

        let dragging = false;
        const onPointer = (clientX) => {
            const rect = baStage.getBoundingClientRect();
            if (rect.width > 0) setSplit(((clientX - rect.left) / rect.width) * 100);
        };
        baStage.addEventListener('pointerdown', (e) => {
            if (e.target === baRange) return;
            dragging = true;
            onPointer(e.clientX);
        });
        window.addEventListener('pointermove', (e) => {
            if (dragging) onPointer(e.clientX);
        });
        window.addEventListener('pointerup', () => {
            dragging = false;
        });
    }

    // 4. Sao chép mã ưu đãi thật 1 chạm
    root.querySelectorAll('[data-copy-code]').forEach((btn) => {
        btn.addEventListener('click', async () => {
            const code = btn.getAttribute('data-copy-code') || '';
            if (!code) return;
            try {
                if (navigator.clipboard && navigator.clipboard.writeText) {
                    await navigator.clipboard.writeText(code);
                }
            } catch (_) {
                // ignore clipboard failure
            }
            const orig = btn.innerHTML;
            btn.classList.add('is-copied');
            btn.textContent = `Đã chép ${code} ✓`;
            window.setTimeout(() => {
                btn.innerHTML = orig;
                btn.classList.remove('is-copied');
            }, 1800);
        });
    });

    // 5. Chuyển Tab & cuộn trái/phải kệ sản phẩm 5 cột
    root.querySelectorAll('[data-gs-shelf]').forEach((shelf) => {
        const tabs = shelf.querySelectorAll('[data-gs-tab]');
        const panels = shelf.querySelectorAll('[data-gs-panel]');
        const moreLink = shelf.querySelector('[data-gs-more-link]');
        const prevBtn = shelf.querySelector('[data-gs-prev]');
        const nextBtn = shelf.querySelector('[data-gs-next]');

        const activeTrack = () => shelf.querySelector('[data-gs-track]:not([hidden])');

        tabs.forEach((tab) => {
            tab.addEventListener('click', () => {
                const target = tab.getAttribute('data-gs-tab');
                const moreUrl = tab.getAttribute('data-gs-more-url');
                tabs.forEach((t) => {
                    const sel = t === tab;
                    t.classList.toggle('is-active', sel);
                    t.setAttribute('aria-selected', sel ? 'true' : 'false');
                });
                panels.forEach((p) => {
                    if (p.getAttribute('data-gs-panel') === target) p.removeAttribute('hidden');
                    else p.setAttribute('hidden', '');
                });
                if (moreLink instanceof HTMLAnchorElement && moreUrl) {
                    moreLink.href = moreUrl;
                }
            });
        });

        const slide = (dir) => {
            const tr = activeTrack();
            if (!tr) return;
            const step = Math.max(220, tr.clientWidth * 0.8);
            tr.scrollBy({ left: dir * step, behavior: 'smooth' });
        };

        if (prevBtn) prevBtn.addEventListener('click', () => slide(-1));
        if (nextBtn) nextBtn.addEventListener('click', () => slide(1));
    });

    // 6. Phát/tạm dừng cặp 2 Video MP4
    const videoCards = root.querySelectorAll('[data-gs-video-card]');
    const fmt = (s) => `${Math.floor((s || 0) / 60)}:${String(Math.floor((s || 0) % 60)).padStart(2, '0')}`;
    videoCards.forEach((card) => {
        const video = card.querySelector('video');
        const playBtn = card.querySelector('[data-gs-play]');
        const sym = card.querySelector('.sh-gs__play-sym');
        const prog = card.querySelector('[data-gs-vprog]');
        const time = card.querySelector('[data-gs-vtime]');
        if (!(video instanceof HTMLVideoElement) || !(playBtn instanceof HTMLElement)) return;

        const sync = () => {
            const on = !video.paused && !video.ended;
            card.classList.toggle('is-playing', on);
            if (sym) sym.textContent = on ? '❚❚' : '▶';
        };
        const toggle = () => {
            if (video.paused) {
                videoCards.forEach((other) => {
                    const ov = other.querySelector('video');
                    if (ov && ov !== video && !ov.paused) ov.pause();
                });
                const p = video.play();
                if (p && typeof p.catch === 'function') p.catch(() => {});
            } else {
                video.pause();
            }
        };
        playBtn.addEventListener('click', toggle);
        video.addEventListener('click', toggle);
        video.addEventListener('play', sync);
        video.addEventListener('pause', sync);
        video.addEventListener('ended', sync);
        video.addEventListener('timeupdate', () => {
            const dur = Number.isFinite(video.duration) && video.duration > 0 ? video.duration : 5;
            if (prog instanceof HTMLElement) prog.style.width = `${Math.min(100, (video.currentTime / dur) * 100).toFixed(1)}%`;
            if (time) time.textContent = `${fmt(video.currentTime)} / ${fmt(dur)}`;
        });
    });

    // 7. Reveal mượt + nút Santa Back to top
    const revealEls = root.querySelectorAll('[data-gs-reveal]');
    if ('IntersectionObserver' in window && !prefersReducedMotion) {
        const io = new IntersectionObserver((entries) => {
            entries.forEach((entry) => {
                if (entry.isIntersecting) {
                    entry.target.classList.add('is-visible');
                    io.unobserve(entry.target);
                }
            });
        }, { threshold: 0.05, rootMargin: '0px 0px -20px 0px' });
        revealEls.forEach((el) => io.observe(el));
    } else {
        revealEls.forEach((el) => el.classList.add('is-visible'));
    }

    const backTop = document.getElementById('shGsBackTop');
    if (backTop instanceof HTMLButtonElement) {
        const updateVis = () => {
            backTop.hidden = window.scrollY < 450;
        };
        updateVis();
        window.addEventListener('scroll', updateVis, { passive: true });
        backTop.addEventListener('click', () => {
            window.scrollTo({ top: 0, behavior: prefersReducedMotion ? 'auto' : 'smooth' });
        });
    }
})();
