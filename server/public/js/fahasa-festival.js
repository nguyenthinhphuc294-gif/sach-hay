/* ==========================================================================
   FAHASA FESTIVE INTERACTIVE ENGINE (/js/fahasa-festival.js)
   1. Không gian trang trí Giáng Sinh: Shoppable Room Pins, Scene Switcher,
      5-Category Live Filter & Smooth Product Track
   2. Vòng Quay May Mắn 8 Ô LED: Canvas Wheel Renderer, Realistic Spin Physics,
      Confetti Celebration, Daily Turn Counter & Voucher Wallet
   3. Hội Sách Online: Flash Sale Timeframe Tabs, Live Countdown & Coupon Copy
   ========================================================================== */
(() => {
    'use strict';

    const reducedMotion = window.matchMedia?.('(prefers-reduced-motion: reduce)').matches ?? false;

    async function copyVoucherText(code, btnEl) {
        if (!code) return;
        try {
            if (navigator.clipboard?.writeText) {
                await navigator.clipboard.writeText(code);
            }
        } catch {}
        if (btnEl instanceof HTMLElement) {
            const orig = btnEl.textContent || 'Sao chép';
            btnEl.textContent = `✓ Đã lưu ${code}`;
            window.setTimeout(() => {
                btnEl.textContent = orig;
            }, 1800);
        }
    }

    // -----------------------------------------------------------------------
    // 1. KHÔNG GIAN TRANG TRÍ GIÁNG SINH ([data-fhs-noel])
    // -----------------------------------------------------------------------
    document.querySelectorAll('[data-fhs-noel]').forEach((section) => {
        const slides = Array.from(section.querySelectorAll('[data-fhs-room-slide]'));
        const dots = Array.from(section.querySelectorAll('[data-fhs-room-dot]'));
        const popover = section.querySelector('[data-fhs-popover]');
        const popImg = section.querySelector('[data-fhs-pop-img]');
        const popLink = section.querySelector('[data-fhs-pop-link]');
        const popPrice = section.querySelector('[data-fhs-pop-price]');
        const popOrig = section.querySelector('[data-fhs-pop-orig]');
        const popInput = section.querySelector('[data-fhs-pop-input]');
        const popClose = section.querySelector('[data-fhs-pop-close]');

        const catBtns = Array.from(section.querySelectorAll('.fhs-noel__cat-card[data-fhs-cat]'));
        const resetBtn = section.querySelector('.fhs-noel__FilterReset');
        const track = section.querySelector('[data-fhs-track]');
        const cards = Array.from(section.querySelectorAll('[data-fhs-item]'));

        // Switch room photo slide
        const activateRoomSlide = (idx) => {
            slides.forEach((sl, i) => {
                sl.hidden = i !== idx;
            });
            dots.forEach((dt, i) => {
                const active = i === idx;
                dt.classList.toggle('is-active', active);
                dt.setAttribute('aria-selected', active ? 'true' : 'false');
            });
            if (popover instanceof HTMLElement) popover.hidden = true;
        };

        dots.forEach((dt) => {
            dt.addEventListener('click', () => {
                activateRoomSlide(Number(dt.getAttribute('data-fhs-room-dot') || 0));
            });
        });

        // Shoppable Room Thumbnail Pins
        section.querySelectorAll('[data-fhs-pin]').forEach((pin) => {
            pin.addEventListener('click', () => {
                const skuId = pin.getAttribute('data-fhs-pin') || '';
                section.querySelectorAll('[data-fhs-pin]').forEach((p) => p.classList.toggle('is-selected', p === pin));

                if (popover instanceof HTMLElement) {
                    if (popImg instanceof HTMLImageElement) popImg.src = pin.getAttribute('data-pin-cover') || '';
                    if (popLink instanceof HTMLAnchorElement) {
                        popLink.href = pin.getAttribute('data-pin-url') || '/books';
                        popLink.textContent = pin.getAttribute('data-pin-title') || '';
                    }
                    if (popPrice) popPrice.textContent = pin.getAttribute('data-pin-price') || '';
                    if (popOrig instanceof HTMLElement) {
                        const origTxt = pin.getAttribute('data-pin-orig') || '';
                        popOrig.textContent = origTxt;
                        popOrig.hidden = origTxt === '';
                    }
                    if (popInput instanceof HTMLInputElement) popInput.value = skuId;
                    popover.hidden = false;
                }

                // Highlight & scroll corresponding product card in right-column track
                cards.forEach((c) => {
                    const match = c.getAttribute('data-fhs-item') === skuId;
                    c.classList.toggle('is-highlighted', match);
                    if (match) {
                        c.hidden = false;
                        if (track instanceof HTMLElement) {
                            const leftPos = c.offsetLeft - track.offsetLeft - 8;
                            track.scrollTo({ left: Math.max(0, leftPos), behavior: reducedMotion ? 'auto' : 'smooth' });
                        }
                    }
                });
            });
        });

        popClose?.addEventListener('click', () => {
            if (popover instanceof HTMLElement) popover.hidden = true;
        });

        // 5 Visual Category Quick-Cards Filter
        let currentCat = 'all';
        const applyCatFilter = (nextCat) => {
            currentCat = (nextCat === currentCat && nextCat !== 'all') ? 'all' : nextCat;
            catBtns.forEach((b) => {
                const isAct = b.getAttribute('data-fhs-cat') === currentCat;
                b.classList.toggle('is-active', isAct);
                b.setAttribute('aria-selected', isAct ? 'true' : 'false');
            });
            cards.forEach((c) => {
                const grp = c.getAttribute('data-fhs-group') || '';
                c.hidden = !(currentCat === 'all' || grp === currentCat);
            });
            if (resetBtn instanceof HTMLElement) {
                resetBtn.hidden = currentCat === 'all';
            }
            if (track instanceof HTMLElement) {
                track.scrollTo({ left: 0, behavior: 'auto' });
            }
        };

        catBtns.forEach((btn) => {
            btn.addEventListener('click', () => {
                applyCatFilter(btn.getAttribute('data-fhs-cat') || 'all');
            });
        });
        resetBtn?.addEventListener('click', () => applyCatFilter('all'));

        section.querySelectorAll('[data-fhs-scroll]').forEach((btn) => {
            btn.addEventListener('click', () => {
                if (!(track instanceof HTMLElement)) return;
                const dir = Number(btn.getAttribute('data-fhs-scroll') || 1);
                track.scrollBy({ left: dir * Math.max(210, track.clientWidth * 0.72), behavior: reducedMotion ? 'auto' : 'smooth' });
            });
        });
    });

    // -----------------------------------------------------------------------
    // 2. VÒNG QUAY MAY MẮN 8 Ô ĐÈN LED ([data-fhs-wheel])
    // -----------------------------------------------------------------------
    const todayKey = new Date().toISOString().slice(0, 10);
    const STORAGE_TURNS = `fhs_wheel_turns_${todayKey}`;
    const STORAGE_BONUS = `fhs_wheel_bonus_${todayKey}`;
    const STORAGE_WALLET = 'fhs_wheel_wallet_v1';

    const readTurns = () => {
        const raw = localStorage.getItem(STORAGE_TURNS);
        if (raw === null) {
            localStorage.setItem(STORAGE_TURNS, '3');
            return 3;
        }
        const n = parseInt(raw, 10);
        return Number.isFinite(n) && n >= 0 ? n : 3;
    };

    const readWallet = () => {
        try {
            const arr = JSON.parse(localStorage.getItem(STORAGE_WALLET) || '[]');
            return Array.isArray(arr) ? arr : [];
        } catch {
            return [];
        }
    };

    document.querySelectorAll('[data-fhs-wheel]').forEach((wheelSec) => {
        const jsonEl = wheelSec.querySelector('[data-fhs-wheel-json]');
        const canvas = wheelSec.querySelector('[data-fhs-wheel-canvas]');
        const confettiCanvas = wheelSec.querySelector('[data-fhs-confetti]');
        if (!(canvas instanceof HTMLCanvasElement) || !jsonEl) return;

        let slices = [];
        try {
            slices = JSON.parse(jsonEl.textContent || '{}').slices || [];
        } catch {}
        if (!slices.length) return;

        const ctx = canvas.getContext('2d');
        if (!ctx) return;

        const turnsBadge = wheelSec.querySelector('[data-fhs-turns-badge]');
        const bonusBtn = wheelSec.querySelector('[data-fhs-bonus-btn]');
        const resultCard = wheelSec.querySelector('[data-fhs-result]');
        const resIcon = wheelSec.querySelector('[data-fhs-res-icon]');
        const resTitle = wheelSec.querySelector('[data-fhs-res-title]');
        const resCond = wheelSec.querySelector('[data-fhs-res-cond]');
        const resCode = wheelSec.querySelector('[data-fhs-res-code]');
        const copyWinBtn = wheelSec.querySelector('[data-fhs-copy-win]');
        const useWinLink = wheelSec.querySelector('[data-fhs-use-win]');
        const walletList = wheelSec.querySelector('[data-fhs-wallet-list]');

        let currentRotation = 0;
        let spinning = false;
        let lastWonCode = '';

        const drawWheel = (rotRad) => {
            const w = canvas.width;
            const h = canvas.height;
            const cx = w / 2;
            const cy = h / 2;
            const r = Math.min(cx, cy) - 6;
            const count = slices.length;
            const arc = (Math.PI * 2) / count;

            ctx.clearRect(0, 0, w, h);
            ctx.save();
            ctx.translate(cx, cy);
            ctx.rotate(rotRad);

            for (let i = 0; i < count; i++) {
                const sl = slices[i];
                const a0 = i * arc;
                const a1 = a0 + arc;

                ctx.beginPath();
                ctx.moveTo(0, 0);
                ctx.arc(0, 0, r, a0, a1);
                ctx.closePath();
                ctx.fillStyle = sl.bg;
                ctx.fill();
                ctx.lineWidth = 2.5;
                ctx.strokeStyle = '#fde047';
                ctx.stroke();

                // Draw radial slice label & emoji
                ctx.save();
                ctx.rotate(a0 + arc / 2);
                ctx.textAlign = 'right';
                ctx.fillStyle = sl.fg;
                ctx.font = '900 17px "Be Vietnam Pro", system-ui, sans-serif';
                ctx.fillText(`${sl.icon} ${sl.short}`, r - 20, -3);
                ctx.font = '700 12px monospace';
                ctx.globalAlpha = 0.88;
                ctx.fillText(sl.code, r - 22, 14);
                ctx.restore();
            }

            // Inner golden ring
            ctx.beginPath();
            ctx.arc(0, 0, 48, 0, Math.PI * 2);
            ctx.fillStyle = '#fde047';
            ctx.fill();
            ctx.restore();
        };

        const syncWalletUi = () => {
            const turns = readTurns();
            if (turnsBadge) {
                turnsBadge.innerHTML = `🎁 Còn <strong>${turns}</strong> lượt miễn phí`;
            }
            if (bonusBtn instanceof HTMLButtonElement) {
                const claimed = localStorage.getItem(STORAGE_BONUS) === '1';
                bonusBtn.textContent = claimed ? '✓ Đã nhận +2 lượt thưởng hôm nay' : '✨ Điểm danh nhận +2 lượt quay';
                bonusBtn.disabled = claimed;
            }
            if (walletList) {
                const wallet = readWallet();
                if (!wallet.length) return;
                walletList.textContent = '';
                wallet.slice(0, 6).forEach((item) => {
                    const a = document.createElement('a');
                    a.href = `/cart?voucher=${encodeURIComponent(item.code)}`;
                    a.className = 'fhs-wheel__chip';
                    a.title = `${item.label} — Bấm để dùng tại giỏ hàng`;
                    a.textContent = `${item.icon} ${item.code} (${item.short})`;
                    walletList.appendChild(a);
                });
            }
        };

        const fireConfetti = () => {
            if (reducedMotion || !(confettiCanvas instanceof HTMLCanvasElement)) return;
            const rect = wheelSec.getBoundingClientRect();
            confettiCanvas.width = Math.max(300, Math.round(rect.width));
            confettiCanvas.height = Math.max(240, Math.round(rect.height));
            const cctx = confettiCanvas.getContext('2d');
            if (!cctx) return;

            const colors = ['#fde047', '#ffffff', '#4ade80', '#fb7185', '#38bdf8', '#f97316'];
            const parts = Array.from({ length: 64 }, (_, i) => ({
                x: confettiCanvas.width * 0.35 + (Math.random() - 0.5) * 140,
                y: confettiCanvas.height * 0.45,
                vx: (Math.random() - 0.45) * 9,
                vy: -4 - Math.random() * 6,
                sz: 5 + (i % 5),
                col: colors[i % colors.length],
                rot: Math.random() * 6.28,
            }));

            let frame = 0;
            const step = () => {
                frame++;
                cctx.clearRect(0, 0, confettiCanvas.width, confettiCanvas.height);
                parts.forEach((p) => {
                    p.x += p.vx;
                    p.y += p.vy;
                    p.vy += 0.22;
                    p.rot += 0.14;
                    cctx.save();
                    cctx.translate(p.x, p.y);
                    cctx.rotate(p.rot);
                    cctx.fillStyle = p.col;
                    cctx.fillRect(-p.sz / 2, -p.sz / 2, p.sz, p.sz * 0.65);
                    cctx.restore();
                });
                if (frame < 75) requestAnimationFrame(step);
                else cctx.clearRect(0, 0, confettiCanvas.width, confettiCanvas.height);
            };
            requestAnimationFrame(step);
        };

        const spinNow = () => {
            if (spinning) return;
            let turns = readTurns();
            if (turns <= 0) {
                if (localStorage.getItem(STORAGE_BONUS) !== '1') {
                    localStorage.setItem(STORAGE_BONUS, '1');
                    turns = 2;
                    localStorage.setItem(STORAGE_TURNS, '2');
                } else {
                    if (turnsBadge) turnsBadge.innerHTML = '⏰ Hết lượt hôm nay — dùng ngay mã trong ví bên dưới!';
                    return;
                }
            }

            spinning = true;
            localStorage.setItem(STORAGE_TURNS, String(Math.max(0, turns - 1)));
            syncWalletUi();

            const count = slices.length;
            const arc = (Math.PI * 2) / count;
            const winIdx = Math.floor(Math.random() * count);
            const targetSliceCenter = winIdx * arc + arc / 2;
            // Pointer sits at top (-Math.PI / 2)
            const desiredMod = ((-Math.PI / 2 - targetSliceCenter) % (Math.PI * 2) + Math.PI * 2) % (Math.PI * 2);
            const curMod = ((currentRotation % (Math.PI * 2)) + Math.PI * 2) % (Math.PI * 2);
            let delta = desiredMod - curMod;
            if (delta <= 0) delta += Math.PI * 2;
            const totalSpin = (reducedMotion ? 1 : 6) * Math.PI * 2 + delta;

            const startRot = currentRotation;
            const endRot = startRot + totalSpin;
            const duration = reducedMotion ? 120 : 4100;
            const t0 = performance.now();

            const finishSpin = () => {
                currentRotation = endRot;
                drawWheel(currentRotation);
                spinning = false;

                const won = slices[winIdx];
                lastWonCode = won.code;
                if (resIcon) resIcon.textContent = won.icon;
                if (resTitle) resTitle.textContent = `${won.label} (${won.short})`;
                if (resCond) resCond.textContent = won.cond;
                if (resCode) resCode.textContent = won.code;
                if (useWinLink instanceof HTMLAnchorElement) {
                    useWinLink.href = `/cart?voucher=${encodeURIComponent(won.code)}`;
                }
                if (resultCard instanceof HTMLElement) resultCard.hidden = false;

                const wallet = readWallet().filter((w) => w.code !== won.code);
                wallet.unshift(won);
                localStorage.setItem(STORAGE_WALLET, JSON.stringify(wallet.slice(0, 8)));
                syncWalletUi();
                fireConfetti();
            };

            const animate = (now) => {
                const u = Math.min(1, (now - t0) / duration);
                const eased = 1 - Math.pow(1 - u, 4);
                currentRotation = startRot + totalSpin * eased;
                drawWheel(currentRotation);
                if (u < 1) requestAnimationFrame(animate);
                else finishSpin();
            };
            requestAnimationFrame(animate);
        };

        drawWheel(0);
        syncWalletUi();

        wheelSec.querySelector('[data-fhs-spin-btn]')?.addEventListener('click', spinNow);
        wheelSec.querySelector('[data-fhs-spin-trigger]')?.addEventListener('click', spinNow);
        bonusBtn?.addEventListener('click', () => {
            if (localStorage.getItem(STORAGE_BONUS) === '1') return;
            localStorage.setItem(STORAGE_BONUS, '1');
            localStorage.setItem(STORAGE_TURNS, String(readTurns() + 2));
            syncWalletUi();
        });
        copyWinBtn?.addEventListener('click', () => copyVoucherText(lastWonCode, copyWinBtn));
    });

    // -----------------------------------------------------------------------
    // 3. HỘI SÁCH ONLINE: TIMEFRAME FLASH SALE TABS, COUNTDOWN & COUPON COPY
    // -----------------------------------------------------------------------
    document.querySelectorAll('[data-fhs-copy]').forEach((btn) => {
        btn.addEventListener('click', () => {
            copyVoucherText(btn.getAttribute('data-fhs-copy') || '', btn);
        });
    });

    document.querySelectorAll('[data-fhs-flash-stage]').forEach((stage) => {
        const btns = Array.from(stage.querySelectorAll('[data-fhs-slot-btn]'));
        const panels = Array.from(stage.querySelectorAll('[data-fhs-slot-panel]'));
        btns.forEach((btn) => {
            btn.addEventListener('click', () => {
                const key = btn.getAttribute('data-fhs-slot-btn');
                btns.forEach((b) => {
                    const act = b === btn;
                    b.classList.toggle('is-active', act);
                    b.setAttribute('aria-selected', act ? 'true' : 'false');
                });
                panels.forEach((p) => {
                    p.hidden = p.getAttribute('data-fhs-slot-panel') !== key;
                });
            });
        });
    });

    document.querySelectorAll('[data-fhs-countdown]').forEach((clock) => {
        const endTs = Number(clock.getAttribute('data-fhs-countdown') || 0);
        const hEl = clock.querySelector('[data-fhs-cd-h]');
        const mEl = clock.querySelector('[data-fhs-cd-m]');
        const sEl = clock.querySelector('[data-fhs-cd-s]');
        const pad = (n) => String(Math.max(0, Math.floor(n))).padStart(2, '0');
        const tick = () => {
            const left = Math.max(0, endTs - Math.floor(Date.now() / 1000));
            if (hEl) hEl.textContent = pad(left / 3600);
            if (mEl) mEl.textContent = pad((left % 3600) / 60);
            if (sEl) sEl.textContent = pad(left % 60);
        };
        tick();
        window.setInterval(tick, 1000);
    });
})();
