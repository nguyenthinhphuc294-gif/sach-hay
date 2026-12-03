(() => {
    const root = document.getElementById('shGsRoot');
    if (!root) return;

    const prefersReducedMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    // 1. Tuyết rơi nhẹ giới hạn trong trang Giáng Sinh (tự tạm dừng khi khuất màn hình / tab ẩn)
    const canvas = document.getElementById('shGsSnow');
    if (canvas instanceof HTMLCanvasElement && !prefersReducedMotion) {
        const ctx = canvas.getContext('2d');
        if (ctx) {
            const count = window.innerWidth < 768 ? 28 : 48;
            const flakes = Array.from({ length: count }, (_, idx) => ({
                x: Math.random() * window.innerWidth,
                y: Math.random() * window.innerHeight,
                r: 1.4 + Math.random() * 2.6,
                vy: 0.45 + Math.random() * 0.9,
                vx: (Math.random() - 0.5) * 0.45,
                alpha: 0.32 + Math.random() * 0.48,
                gold: idx % 7 === 0,
            }));

            const resize = () => {
                canvas.width = window.innerWidth;
                canvas.height = window.innerHeight;
            };
            resize();
            window.addEventListener('resize', resize, { passive: true });

            let rafId = 0;
            const tick = () => {
                if (document.hidden) {
                    rafId = requestAnimationFrame(tick);
                    return;
                }
                ctx.clearRect(0, 0, canvas.width, canvas.height);
                for (const f of flakes) {
                    f.y += f.vy;
                    f.x += f.vx + Math.sin(f.y * 0.014) * 0.25;
                    if (f.y > canvas.height + 6) {
                        f.y = -6;
                        f.x = Math.random() * canvas.width;
                    }
                    if (f.x > canvas.width + 6) f.x = -6;
                    if (f.x < -6) f.x = canvas.width + 6;
                    ctx.beginPath();
                    ctx.arc(f.x, f.y, f.r, 0, Math.PI * 2);
                    ctx.fillStyle = f.gold
                        ? `rgba(253, 224, 71, ${f.alpha.toFixed(2)})`
                        : `rgba(255, 255, 255, ${f.alpha.toFixed(2)})`;
                    ctx.fill();
                }
                rafId = requestAnimationFrame(tick);
            };
            rafId = requestAnimationFrame(tick);
            window.addEventListener('pagehide', () => cancelAnimationFrame(rafId), { once: true });
        }
    }

    // 2. Đồng hồ đếm ngược Giáng Sinh (Ngày / Giờ / Phút / Giây) & Flash Sale Giờ Vàng
    const pad2 = (n) => String(Math.max(0, Math.floor(n))).padStart(2, '0');
    const heroCd = root.querySelector('[data-gs-countdown]');
    const flashCd = root.querySelector('[data-gs-flash]');

    const updateClocks = () => {
        const nowSec = Math.floor(Date.now() / 1000);
        if (heroCd instanceof HTMLElement) {
            const target = Number(heroCd.dataset.gsCountdown || 0);
            const left = Math.max(0, target - nowSec);
            const dEl = heroCd.querySelector('[data-cd-d]');
            const hEl = heroCd.querySelector('[data-cd-h]');
            const mEl = heroCd.querySelector('[data-cd-m]');
            const sEl = heroCd.querySelector('[data-cd-s]');
            if (dEl) dEl.textContent = pad2(left / 86400);
            if (hEl) hEl.textContent = pad2((left % 86400) / 3600);
            if (mEl) mEl.textContent = pad2((left % 3600) / 60);
            if (sEl) sEl.textContent = pad2(left % 60);
        }
        if (flashCd instanceof HTMLElement) {
            const target = Number(flashCd.dataset.gsFlash || 0);
            const left = Math.max(0, target - nowSec);
            const hEl = flashCd.querySelector('[data-fc-h]');
            const mEl = flashCd.querySelector('[data-fc-m]');
            const sEl = flashCd.querySelector('[data-fc-s]');
            if (hEl) hEl.textContent = pad2(left / 3600);
            if (mEl) mEl.textContent = pad2((left % 3600) / 60);
            if (sEl) sEl.textContent = pad2(left % 60);
        }
    };
    updateClocks();
    window.setInterval(updateClocks, 1000);

    // 3. Thanh trượt Before / After Góc Nhà Noel (kéo chuột/touch + bàn phím + nút preset)
    const baStage = document.getElementById('shGsBaStage');
    const baRange = document.getElementById('shGsBaRange');
    const baPresets = root.querySelectorAll('[data-ba-set]');

    const applyBaPercent = (pct) => {
        if (!baStage) return;
        const clamped = Math.min(96, Math.max(4, Number(pct) || 50));
        baStage.style.setProperty('--pos', `${clamped}%`);
        if (baRange instanceof HTMLInputElement && Number(baRange.value) !== Math.round(clamped)) {
            baRange.value = String(Math.round(clamped));
        }
        baPresets.forEach((btn) => {
            const targetVal = Number(btn.getAttribute('data-ba-set'));
            btn.classList.toggle('is-active', Math.abs(clamped - targetVal) <= 3);
        });
    };

    if (baStage && baRange instanceof HTMLInputElement) {
        baRange.addEventListener('input', () => applyBaPercent(baRange.value));

        let dragging = false;
        const updateFromPointer = (clientX) => {
            const rect = baStage.getBoundingClientRect();
            if (rect.width <= 0) return;
            const pct = ((clientX - rect.left) / rect.width) * 100;
            applyBaPercent(pct);
        };

        baStage.addEventListener('pointerdown', (e) => {
            if (e.target === baRange) return;
            dragging = true;
            updateFromPointer(e.clientX);
        });
        window.addEventListener('pointermove', (e) => {
            if (!dragging) return;
            updateFromPointer(e.clientX);
        });
        window.addEventListener('pointerup', () => {
            dragging = false;
        });

        baPresets.forEach((btn) => {
            btn.addEventListener('click', () => {
                const v = btn.getAttribute('data-ba-set');
                if (v) applyBaPercent(Number(v));
            });
        });
    }

    // 4. Sao chép mã Voucher thật 1 chạm
    root.querySelectorAll('[data-copy-code]').forEach((btn) => {
        btn.addEventListener('click', async () => {
            const code = btn.getAttribute('data-copy-code') || '';
            if (!code) return;
            try {
                if (navigator.clipboard && navigator.clipboard.writeText) {
                    await navigator.clipboard.writeText(code);
                }
            } catch (_) {
                // Fallback thầm lặng nếu trình duyệt khóa clipboard HTTP
            }
            const orig = btn.textContent;
            btn.textContent = 'Đã chép ✓';
            btn.classList.add('is-copied');
            window.setTimeout(() => {
                btn.textContent = orig;
                btn.classList.remove('is-copied');
            }, 1800);
        });
    });

    // 5. Chuyển Tab danh mục & cuộn ngang mượt từng kệ sản phẩm
    root.querySelectorAll('[data-gs-shelf]').forEach((shelf) => {
        const tabs = shelf.querySelectorAll('[data-gs-tab]');
        const panels = shelf.querySelectorAll('[data-gs-panel]');
        const moreLink = shelf.querySelector('[data-gs-more-link]');
        const prevBtn = shelf.querySelector('[data-gs-prev]');
        const nextBtn = shelf.querySelector('[data-gs-next]');

        const activeTrack = () => shelf.querySelector('.sh-gs__track:not([hidden])');

        tabs.forEach((tab) => {
            tab.addEventListener('click', () => {
                const targetKey = tab.getAttribute('data-gs-tab');
                const moreUrl = tab.getAttribute('data-gs-more-url');
                tabs.forEach((t) => {
                    const isSel = t === tab;
                    t.classList.toggle('is-active', isSel);
                    t.setAttribute('aria-selected', isSel ? 'true' : 'false');
                });
                panels.forEach((p) => {
                    const match = p.getAttribute('data-gs-panel') === targetKey;
                    if (match) p.removeAttribute('hidden');
                    else p.setAttribute('hidden', '');
                });
                if (moreLink instanceof HTMLAnchorElement && moreUrl) {
                    moreLink.href = moreUrl;
                }
            });
        });

        const scrollByPage = (dir) => {
            const tr = activeTrack();
            if (!tr) return;
            const step = Math.max(240, tr.clientWidth * 0.78);
            tr.scrollBy({ left: dir * step, behavior: 'smooth' });
        };

        if (prevBtn) prevBtn.addEventListener('click', () => scrollByPage(-1));
        if (nextBtn) nextBtn.addEventListener('click', () => scrollByPage(1));
    });

    // 6. Trình phát 3 Video MP4 Giáng Sinh tự phát điều khiển chuẩn CSP
    const videoCards = root.querySelectorAll('[data-gs-video-card]');
    const formatSec = (s) => {
        const n = Math.max(0, Math.floor(s || 0));
        return `${Math.floor(n / 60)}:${String(n % 60).padStart(2, '0')}`;
    };

    videoCards.forEach((card) => {
        const video = card.querySelector('video');
        const playBtn = card.querySelector('[data-gs-play]');
        const iconEl = card.querySelector('.sh-gs__play-icon');
        const progEl = card.querySelector('[data-gs-vprog]');
        const timeEl = card.querySelector('[data-gs-vtime]');
        if (!(video instanceof HTMLVideoElement) || !(playBtn instanceof HTMLElement)) return;

        const syncState = () => {
            const playing = !video.paused && !video.ended;
            card.classList.toggle('is-playing', playing);
            if (iconEl) iconEl.textContent = playing ? '❚❚' : '▶';
        };

        const togglePlay = () => {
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

        playBtn.addEventListener('click', togglePlay);
        video.addEventListener('click', togglePlay);
        video.addEventListener('play', syncState);
        video.addEventListener('pause', syncState);
        video.addEventListener('ended', syncState);
        video.addEventListener('timeupdate', () => {
            const dur = Number.isFinite(video.duration) && video.duration > 0 ? video.duration : 5;
            const pct = Math.min(100, (video.currentTime / dur) * 100);
            if (progEl instanceof HTMLElement) progEl.style.width = `${pct.toFixed(1)}%`;
            if (timeEl) timeEl.textContent = `${formatSec(video.currentTime)} / ${formatSec(dur)}`;
        });
    });

    // 7. Reveal khi cuộn + nút Back-to-top bên trái
    const revealEls = root.querySelectorAll('[data-gs-reveal]');
    if ('IntersectionObserver' in window && !prefersReducedMotion) {
        const io = new IntersectionObserver((entries) => {
            entries.forEach((entry) => {
                if (entry.isIntersecting) {
                    entry.target.classList.add('is-visible');
                    io.unobserve(entry.target);
                }
            });
        }, { threshold: 0.08, rootMargin: '0px 0px -30px 0px' });
        revealEls.forEach((el) => io.observe(el));
    } else {
        revealEls.forEach((el) => el.classList.add('is-visible'));
    }

    const backTop = document.getElementById('shGsBackTop');
    if (backTop instanceof HTMLButtonElement) {
        const toggleBackTop = () => {
            backTop.hidden = window.scrollY < 460;
        };
        toggleBackTop();
        window.addEventListener('scroll', toggleBackTop, { passive: true });
        backTop.addEventListener('click', () => {
            window.scrollTo({ top: 0, behavior: prefersReducedMotion ? 'auto' : 'smooth' });
        });
    }
})();
