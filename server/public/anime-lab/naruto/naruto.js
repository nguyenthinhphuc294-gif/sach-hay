/* ==========================================================================
   NARUTO — SAGE MODE AWAKENING (THUNDER-CRACK ENGINE, VIETNAMESE)
   ========================================================================== */
(function () {
    'use strict';

    if (typeof gsap === 'undefined' || typeof ScrollTrigger === 'undefined') return;
    gsap.registerPlugin(ScrollTrigger);

    const reduced = matchMedia('(prefers-reduced-motion: reduce)').matches;
    const DPR = Math.min(window.devicePixelRatio || 1, 2);

    const imgBase = document.getElementById('imgBase');
    const imgSeal = document.getElementById('imgSeal');
    const imgSage = document.getElementById('imgSage');
    const vid = document.getElementById('heroVideo');
    const fb = document.getElementById('heroFallback');

    if (vid && fb) {
        vid.addEventListener('error', () => {
            vid.style.display = 'none';
            fb.style.display = 'block';
            fb.width = window.innerWidth * DPR;
            fb.height = window.innerHeight * DPR;
            const g = fb.getContext('2d');
            g.setTransform(DPR, 0, 0, DPR, 0, 0);
            let t = 0;
            (function storm() {
                const w = window.innerWidth, h = window.innerHeight;
                t += 0.004;
                const grd = g.createLinearGradient(0, 0, w, h);
                grd.addColorStop(0, '#0a1420');
                grd.addColorStop(.5 + Math.sin(t) * .2, '#122a40');
                grd.addColorStop(1, '#060a10');
                g.fillStyle = grd;
                g.fillRect(0, 0, w, h);
                requestAnimationFrame(storm);
            })();
        });
    }

    // Custom cursor
    const cursor = document.getElementById('cursor');
    if (cursor) {
        window.addEventListener('mousemove', e => {
            cursor.style.left = e.clientX + 'px';
            cursor.style.top = e.clientY + 'px';
        });
        document.addEventListener('mouseover', e => {
            const t = e.target instanceof Element ? e.target.closest('a,button') : null;
            cursor.classList.toggle('big', Boolean(t));
        });
    }

    // Per-letter stagger & electric flicker
    const heroTitle = document.getElementById('heroTitle');
    const chars = [];
    ['rowSoft', 'rowFill'].forEach(id => {
        const row = document.getElementById(id);
        if (!row) return;
        const walk = node => {
            [...node.childNodes].forEach(n => {
                if (n.nodeType === 3) {
                    const frag = document.createDocumentFragment();
                    n.textContent.split('').forEach(c => {
                        const s = document.createElement('span');
                        s.className = 'ch';
                        s.textContent = c === ' ' ? '\u00A0' : c;
                        frag.appendChild(s);
                        chars.push(s);
                    });
                    node.replaceChild(frag, n);
                } else if (n.nodeType === 1) {
                    walk(n);
                }
            });
        };
        walk(row);
    });

    if (!reduced && heroTitle) {
        window.addEventListener('mousemove', e => {
            const nx = (e.clientX / window.innerWidth - 0.5);
            const ny = (e.clientY / window.innerHeight - 0.5);
            gsap.to(heroTitle, { x: nx * 26, y: ny * 12, duration: 1.1, ease: 'power2.out' });
        });
        gsap.to(heroTitle, {
            yPercent: 24,
            opacity: 0,
            ease: 'none',
            scrollTrigger: { trigger: '#hero', start: 'top top', end: 'bottom top', scrub: true }
        });
        gsap.fromTo('#heroVideo, #heroFallback', { scale: 1.12 }, {
            scale: 1,
            ease: 'none',
            scrollTrigger: { trigger: '#hero', start: 'top top', end: 'bottom top', scrub: true }
        });
    }

    function letterFlicker() {
        if (!reduced && chars.length) {
            const n = 2 + Math.floor(Math.random() * 3);
            for (let i = 0; i < n; i++) {
                const ch = chars[Math.floor(Math.random() * chars.length)];
                const col = Math.random() < 0.5 ? '#9fe8ff' : '#ff7a2f';
                gsap.timeline()
                    .set(ch, { color: col, webkitTextStroke: '0px', textShadow: '0 0 18px ' + col })
                    .to(ch, { x: (Math.random() - 0.5) * 7, y: (Math.random() - 0.5) * 5, duration: .05 })
                    .to(ch, { x: 0, y: 0, duration: .07 })
                    .set(ch, { clearProps: 'color,textShadow,webkitTextStroke,x,y' }, '+=.06');
            }
        }
        setTimeout(letterFlicker, 1400 + Math.random() * 2600);
    }
    setTimeout(letterFlicker, 2600);

    // Rising chakra particles in Hero
    const hp = document.getElementById('heroParticles');
    if (hp) {
        const hpc = hp.getContext('2d');
        let hpParts = [];
        const hpResize = () => {
            hp.width = hp.clientWidth * DPR;
            hp.height = hp.clientHeight * DPR;
            hpc.setTransform(DPR, 0, 0, DPR, 0, 0);
            hpParts = [];
            const n = Math.floor(hp.clientWidth / 28);
            for (let i = 0; i < n; i++) {
                hpParts.push({
                    x: Math.random() * hp.clientWidth,
                    y: Math.random() * hp.clientHeight,
                    r: .6 + Math.random() * 1.8,
                    vy: -(.15 + Math.random() * .45),
                    vx: (Math.random() - .5) * .2,
                    a: .12 + Math.random() * .3,
                    tw: Math.random() * Math.PI * 2,
                    col: Math.random() < .6 ? '159,232,255' : '255,150,80'
                });
            }
        };
        hpResize();
        window.addEventListener('resize', hpResize);
        (function hpFrame() {
            const w = hp.clientWidth, h = hp.clientHeight;
            hpc.clearRect(0, 0, w, h);
            if (!reduced) {
                hpc.globalCompositeOperation = 'lighter';
                for (const p of hpParts) {
                    p.x += p.vx;
                    p.y += p.vy;
                    p.tw += .04;
                    if (p.y < -8) { p.y = h + 8; p.x = Math.random() * w; }
                    if (p.x < -8) p.x = w + 8;
                    if (p.x > w + 8) p.x = -8;
                    const twk = .5 + .5 * Math.sin(p.tw);
                    hpc.beginPath();
                    hpc.arc(p.x, p.y, p.r, 0, Math.PI * 2);
                    hpc.fillStyle = 'rgba(' + p.col + ',' + (p.a * twk) + ')';
                    hpc.fill();
                }
                hpc.globalCompositeOperation = 'source-over';
            }
            requestAnimationFrame(hpFrame);
        })();
    }

    ScrollTrigger.create({
        trigger: '#divider',
        start: 'top 85%',
        onEnter() {
            document.getElementById('divider')?.classList.add('on');
        }
    });

    const clock = document.getElementById('hudClock');
    if (clock) {
        const tick = () => { clock.textContent = new Date().toTimeString().slice(0, 8); };
        tick();
        setInterval(tick, 1000);
    }

    function buildBolt(x1, y1, x2, y2, disp, detail) {
        let pts = [{ x: x1, y: y1 }, { x: x2, y: y2 }];
        for (let d = 0; d < detail; d++) {
            const np = [];
            for (let i = 0; i < pts.length - 1; i++) {
                const a = pts[i], b = pts[i + 1];
                const mx = (a.x + b.x) / 2, my = (a.y + b.y) / 2;
                const nx = -(b.y - a.y), ny = b.x - a.x;
                const len = Math.hypot(nx, ny) || 1;
                const off = (Math.random() - 0.5) * disp;
                np.push(a, { x: mx + nx / len * off, y: my + ny / len * off });
            }
            np.push(pts[pts.length - 1]);
            pts = np;
            disp *= 0.55;
        }
        return pts;
    }

    // Preloader sequence
    const pre = document.getElementById('pre');
    const preFill = document.getElementById('preFill');
    const preCount = document.getElementById('preCount');
    const preKanji = document.getElementById('preKanji');
    const preFlash = document.getElementById('preFlash');

    const load = { v: 0 };
    const tl = gsap.timeline();
    tl.to('#preLogo', { opacity: 1, scale: 1, duration: .7, ease: 'power2.out', startAt: { scale: .86 } })
        .to(preKanji, { opacity: 1, scale: 1.04, duration: .6, ease: 'power2.out', startAt: { scale: .85 } }, '-=.45')
        .to(load, {
            v: 100,
            duration: reduced ? 0.25 : 1.25,
            ease: 'power1.inOut',
            onUpdate() {
                if (preFill) preFill.style.width = load.v + '%';
                if (preCount) preCount.textContent = 'ĐỒNG BỘ CHAKRA · ' + Math.round(load.v) + '%';
            }
        }, '<')
        .to(preFlash, { opacity: .9, duration: .06 })
        .to(preFlash, { opacity: 0, duration: .32 })
        .to(pre, { yPercent: -100, duration: .65, ease: 'power3.inOut' }, '-=.22')
        .set(pre, { display: 'none' })
        .from('[data-reveal]', { yPercent: 60, opacity: 0, duration: .9, ease: 'power3.out', stagger: .08 }, '-=.4')
        .from('.hero__title .ch', { yPercent: 110, opacity: 0, rotateX: -50, duration: .8, ease: 'power3.out', stagger: .026 }, '<+.1')
        .from('.row--ghost', { opacity: 0, scale: 1.08, duration: 1.2, ease: 'power2.out' }, '<');

    // Ambient thunder flicker
    const heroFlicker = document.getElementById('heroFlicker');
    const hudState = document.getElementById('hudState');
    function ambientFlicker() {
        if (!reduced && heroFlicker && hudState) {
            gsap.timeline()
                .to(heroFlicker, { opacity: .28, duration: .05 })
                .to(heroFlicker, { opacity: 0, duration: .09 })
                .to(heroFlicker, { opacity: .16, duration: .05 })
                .to(heroFlicker, { opacity: 0, duration: .3 });
            hudState.textContent = 'TÍN HIỆU: PHÁT HIỆN XUNG LÔI CHAKRA';
            setTimeout(() => { hudState.textContent = 'TÍN HIỆU CHAKRA: ỔN ĐỊNH'; }, 950);
        }
        setTimeout(ambientFlicker, 2600 + Math.random() * 4200);
    }
    setTimeout(ambientFlicker, 2300);

    // Pinned 360vh Thunder-Crack Transformation
    const stick = document.getElementById('morphStick');
    const fx = document.getElementById('morphFx');
    const flash = document.getElementById('morphFlash');
    const stateEl = document.getElementById('morphState');
    const cap0 = document.getElementById('cap0');
    const cap1 = document.getElementById('cap1');
    const cap2 = document.getElementById('cap2');

    if (stick && fx && imgBase && imgSeal && imgSage) {
        const fxctx = fx.getContext('2d');
        const N = 22;
        const offsets1 = Array.from({ length: N + 1 }, () => (Math.random() - 0.5) * 7);
        const offsets2 = Array.from({ length: N + 1 }, () => (Math.random() - 0.5) * 11);

        const crackClip = (cut, jit, time, offsets) => {
            const pts = [];
            for (let i = 0; i <= N; i++) {
                const y = (i / N) * 100;
                const x = cut + offsets[i] + Math.sin(time * 3 + i * 0.9) * jit;
                pts.push(x.toFixed(2) + '% ' + y.toFixed(2) + '%');
            }
            return 'polygon(' + pts.join(',') + ',100% 100%,100% 0%)';
        };

        let bolts = [], lastStrike = 0, lastCrackle = 0, shake = 0, tMorph = 0;
        const spawnBolt = (x, big, col) => {
            const h = fx.clientHeight;
            const segs = buildBolt(x, -10, x + (Math.random() - 0.5) * (big ? 60 : 120), h * (big ? 0.95 : 0.55), big ? 72 : 40, big ? 7 : 6);
            const branches = [];
            const nb = big ? 3 : 1 + Math.floor(Math.random() * 2);
            for (let i = 0; i < nb; i++) {
                const p = segs[Math.floor(segs.length * (0.25 + Math.random() * 0.5))];
                if (p) branches.push(buildBolt(p.x, p.y, p.x + (Math.random() - 0.5) * 180, p.y + h * 0.2 * Math.random(), big ? 36 : 20, 5));
            }
            bolts.push({ segs, branches, life: 1, col });
        };

        const strokePath = pts => {
            if (!pts || pts.length < 2) return;
            fxctx.beginPath();
            fxctx.moveTo(pts[0].x, pts[0].y);
            for (let i = 1; i < pts.length; i++) fxctx.lineTo(pts[i].x, pts[i].y);
            fxctx.stroke();
        };

        const drawBolt = b => {
            const col = b.col === 'volt' ? '159,232,255' : b.col === 'sage' ? '255,190,120' : '240,245,255';
            fxctx.globalCompositeOperation = 'lighter';
            fxctx.lineJoin = 'round';
            fxctx.lineCap = 'round';
            fxctx.strokeStyle = 'rgba(' + col + ',' + (0.18 * b.life) + ')';
            fxctx.lineWidth = 10;
            strokePath(b.segs);
            b.branches.forEach(strokePath);
            fxctx.strokeStyle = 'rgba(255,255,255,' + (0.95 * b.life) + ')';
            fxctx.lineWidth = 2.2;
            strokePath(b.segs);
            b.branches.forEach(strokePath);
            fxctx.globalCompositeOperation = 'source-over';
        };

        let motes = [];
        const buildMotes = () => {
            motes = [];
            const n = Math.floor(fx.clientWidth / 26);
            for (let i = 0; i < n; i++) {
                motes.push({
                    x: Math.random() * fx.clientWidth,
                    y: Math.random() * fx.clientHeight,
                    r: .6 + Math.random() * 1.6,
                    a: .08 + Math.random() * .2,
                    tw: Math.random() * Math.PI * 2
                });
            }
        };
        const resizeFx = () => {
            fx.width = fx.clientWidth * DPR;
            fx.height = fx.clientHeight * DPR;
            fxctx.setTransform(DPR, 0, 0, DPR, 0, 0);
            buildMotes();
        };
        resizeFx();
        window.addEventListener('resize', resizeFx);

        const T1S = 0.08, T1E = 0.42;
        const T2S = 0.56, T2E = 0.92;
        cap0?.classList.add('on');

        ScrollTrigger.create({
            trigger: '#morph',
            start: 'top top',
            end: 'bottom bottom',
            scrub: 0.8,
            onUpdate(self) {
                tMorph = self.progress;
                const t1 = Math.max(0, Math.min(1, (tMorph - T1S) / (T1E - T1S)));
                const t2 = Math.max(0, Math.min(1, (tMorph - T2S) / (T2E - T2S)));

                cap0?.classList.toggle('on', tMorph < 0.30);
                cap1?.classList.toggle('on', tMorph >= 0.30 && tMorph < 0.78);
                cap2?.classList.toggle('on', tMorph >= 0.78);

                if (stateEl) {
                    stateEl.textContent =
                        tMorph < T1S ? 'CƠ BẢN'
                            : tMorph < T1E ? 'TẬP TRUNG TÂM TRÍ'
                                : tMorph < T2S ? 'KẾT ẤN TĨNH TỌA'
                                    : tMorph < T2E ? 'HẤP THỤ TIÊN KHÍ'
                                        : 'TIÊN NHÂN THUẬT HOÀN HẢO';
                }

                const now = performance.now();
                if (t1 > 0.02 && t1 < 0.98 && !reduced && now - lastCrackle > 110) {
                    const cut = t1 * 118 - 9;
                    spawnBolt(fx.clientWidth * (cut / 100) + (Math.random() - 0.5) * 40, false, 'volt');
                    lastCrackle = now;
                }
                if (t2 > 0.02 && t2 < 0.98 && !reduced && now - lastStrike > 150) {
                    const cut = t2 * 118 - 9;
                    spawnBolt(fx.clientWidth * (cut / 100) + (Math.random() - 0.5) * 30, true, Math.random() < 0.5 ? 'sage' : 'white');
                    lastStrike = now;
                    shake = 1;
                    if (flash) gsap.fromTo(flash, { opacity: .5 }, { opacity: 0, duration: .5, ease: 'power2.out' });
                }
            }
        });

        const time0 = performance.now();
        (function frame() {
            const time = (performance.now() - time0) * 0.001;
            const w = fx.clientWidth, h = fx.clientHeight;
            fxctx.clearRect(0, 0, w, h);

            const t1 = Math.max(0, Math.min(1, (tMorph - T1S) / (T1E - T1S)));
            const t2 = Math.max(0, Math.min(1, (tMorph - T2S) / (T2E - T2S)));
            imgBase.style.clipPath = crackClip(t1 * 118 - 9, (t1 > 0 && t1 < 1) ? 1.5 : 0, time, offsets1);
            imgSeal.style.clipPath = crackClip(t2 * 118 - 9, (t2 > 0 && t2 < 1) ? 2.4 : 0, time, offsets2);

            fxctx.globalCompositeOperation = 'lighter';
            for (const m of motes) {
                m.tw += 0.05;
                const twk = 0.5 + 0.5 * Math.sin(m.tw);
                const col = t2 > 0.5 ? '255,190,120' : (t1 > 0.5 ? '170,240,190' : '159,232,255');
                fxctx.beginPath();
                fxctx.arc(m.x, m.y, m.r, 0, Math.PI * 2);
                fxctx.fillStyle = 'rgba(' + col + ',' + (m.a * twk * 0.6) + ')';
                fxctx.fill();
            }
            fxctx.globalCompositeOperation = 'source-over';

            for (let i = bolts.length - 1; i >= 0; i--) {
                const b = bolts[i];
                drawBolt(b);
                b.life -= 0.085;
                if (b.life <= 0) bolts.splice(i, 1);
            }

            if (shake > 0.01 && !reduced) {
                stick.style.transform = 'translate(' + ((Math.random() - 0.5) * shake * 8) + 'px,' + ((Math.random() - 0.5) * shake * 8) + 'px)';
                shake *= 0.85;
            } else {
                stick.style.transform = 'none';
            }

            requestAnimationFrame(frame);
        })();
    }

    // Outro quick Add-to-Cart buttons delegate to shared AnimeHud
    document.querySelectorAll('[data-naruto-buy]').forEach(btn => {
        btn.addEventListener('click', () => {
            const id = btn.getAttribute('data-naruto-buy');
            if (window.SachHayAnimeHud && id) {
                window.SachHayAnimeHud.addToCart(id, btn);
            }
        });
    });
})();
