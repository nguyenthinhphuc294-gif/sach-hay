/* ==========================================================================
   HẮC NGUYỆT TRẢM KÍCH — INTERACTIVE KATANA SLASH & AURA REVEAL CANVAS
   ========================================================================== */
(function () {
    'use strict';

    const MODES = [
        {
            title: 'THIÊN TỎA TRẢM NGUYỆT · BANKAI',
            kicker: 'BLEACH · RÊ CHUỘT VUNG KIẾM CHÉM TOẠC MÀN ĐÊM',
            desc: 'Lướt con trỏ ngang màn hình để phóng trảm kích Hắc Nguyệt đỏ thẫm cắt toạc bóng tối, hé lộ Tử Thần dưới trăng khuyết.',
            img: '/anime-lab/realms/soul-reaper.webp',
            glow: '239, 68, 68',
            core: '#fecaca',
            veilTop: '#06070d',
            veilBot: '#13070c',
        },
        {
            title: 'DIÊM VƯƠNG TAM ĐAO LƯU · RORONOA ZORO',
            kicker: 'ONE PIECE · KÉO LƯỠI ĐAO ENMA GIẢI PHÓNG BÁ VƯƠNG',
            desc: 'Thanh yêu đao Enma bốc hỏa khí lục bảo. Quét lưỡi kiếm qua màn sương để lộ diện Kiếm Hào Băng Mũ Rơm.',
            img: '/onepiece/img/swordman.jpeg',
            glow: '16, 185, 129',
            core: '#d1fae5',
            veilTop: '#040b09',
            veilBot: '#071712',
        },
        {
            title: 'TIÊN NHÂN LÔI ĐỘN · UZUMAKI NARUTO',
            kicker: 'NARUTO SHIPPUDEN · QUÉT HÀO QUANG TIÊN KHÍ MYŌBOKU',
            desc: 'Chạm và lướt để phóng hồ quang Tiên Khí cam rực xóa tan mây mù, đánh thức Tiên Nhân Làng Lá.',
            img: '/anime-lab/naruto/2.webp',
            glow: '255, 122, 47',
            core: '#ffedd5',
            veilTop: '#07090e',
            veilBot: '#170d06',
        },
    ];

    const canvas = document.getElementById('bladeCanvas');
    if (!canvas) return;
    const ctx = canvas.getContext('2d');
    const DPR = Math.min(window.devicePixelRatio || 1, 2);

    const awakenedImg = document.getElementById('bladeAwakenedImg');
    const elTitle = document.getElementById('bladeTitle');
    const elKicker = document.getElementById('bladeKicker');
    const elDesc = document.getElementById('bladeDesc');

    let modeIdx = 0;
    let width = window.innerWidth;
    let height = window.innerHeight;
    let slashes = [];
    let sparks = [];
    let lastPt = null;
    let fullBurst = 0;

    // Offscreen mask canvas storing carved reveal trails
    const maskCanvas = document.createElement('canvas');
    const maskCtx = maskCanvas.getContext('2d');

    function resetVeil() {
        fullBurst = 0;
        const m = MODES[modeIdx];
        maskCtx.globalCompositeOperation = 'source-over';
        const grd = maskCtx.createLinearGradient(0, 0, width, height);
        grd.addColorStop(0, m.veilTop);
        grd.addColorStop(1, m.veilBot);
        maskCtx.fillStyle = grd;
        maskCtx.fillRect(0, 0, width, height);

        // Subtle Center Hint Cut so user immediately sees glowing eyes/sword glint
        carveReveal(width * 0.36, height * 0.52, width * 0.64, height * 0.38, 44);
    }

    function resize() {
        width = window.innerWidth;
        height = window.innerHeight;
        canvas.width = width * DPR;
        canvas.height = height * DPR;
        ctx.setTransform(DPR, 0, 0, DPR, 0, 0);

        maskCanvas.width = width * DPR;
        maskCanvas.height = height * DPR;
        maskCtx.setTransform(DPR, 0, 0, DPR, 0, 0);
        resetVeil();
    }

    function carveReveal(x1, y1, x2, y2, radius) {
        maskCtx.save();
        maskCtx.globalCompositeOperation = 'destination-out';
        maskCtx.lineCap = 'round';
        maskCtx.lineJoin = 'round';
        maskCtx.lineWidth = radius * 2;
        maskCtx.shadowBlur = 36;
        maskCtx.shadowColor = 'rgba(0,0,0,1)';
        maskCtx.strokeStyle = 'rgba(0,0,0,0.92)';
        maskCtx.beginPath();
        maskCtx.moveTo(x1, y1);
        maskCtx.lineTo(x2, y2);
        maskCtx.stroke();
        maskCtx.restore();

        slashes.push({ x1, y1, x2, y2, life: 1 });
        const m = MODES[modeIdx];
        for (let i = 0; i < 5; i++) {
            sparks.push({
                x: x2 + (Math.random() - 0.5) * 20,
                y: y2 + (Math.random() - 0.5) * 20,
                vx: (Math.random() - 0.5) * 5,
                vy: -1 - Math.random() * 4,
                r: 1 + Math.random() * 2.4,
                life: 1,
                rgb: m.glow,
            });
        }
    }

    function setMode(idx) {
        modeIdx = (idx + MODES.length) % MODES.length;
        const m = MODES[modeIdx];
        if (awakenedImg) awakenedImg.src = m.img;
        if (elTitle) elTitle.textContent = m.title;
        if (elKicker) elKicker.textContent = m.kicker;
        if (elDesc) elDesc.textContent = m.desc;
        document.querySelectorAll('[data-blade-mode]').forEach(btn => {
            btn.classList.toggle('is-active', Number(btn.getAttribute('data-blade-mode')) === modeIdx);
        });
        resetVeil();
    }

    document.querySelectorAll('[data-blade-mode]').forEach(btn => {
        btn.addEventListener('click', () => setMode(Number(btn.getAttribute('data-blade-mode') || 0)));
    });

    document.getElementById('bladeResetBtn')?.addEventListener('click', resetVeil);
    document.getElementById('bladeBurstBtn')?.addEventListener('click', () => {
        fullBurst = 1;
        carveReveal(width * 0.12, height * 0.78, width * 0.88, height * 0.22, 160);
        carveReveal(width * 0.18, height * 0.24, width * 0.84, height * 0.76, 160);
        maskCtx.clearRect(0, 0, width, height);
    });

    function onPointer(x, y) {
        if (!lastPt) {
            lastPt = { x, y };
            return;
        }
        const dist = Math.hypot(x - lastPt.x, y - lastPt.y);
        if (dist > 4) {
            carveReveal(lastPt.x, lastPt.y, x, y, Math.min(82, 42 + dist * 0.45));
            lastPt = { x, y };
        }
    }

    canvas.addEventListener('mousemove', e => onPointer(e.clientX, e.clientY));
    canvas.addEventListener('mouseleave', () => { lastPt = null; });
    canvas.addEventListener('touchstart', e => {
        if (e.touches[0]) lastPt = { x: e.touches[0].clientX, y: e.touches[0].clientY };
    }, { passive: true });
    canvas.addEventListener('touchmove', e => {
        if (e.touches[0]) onPointer(e.touches[0].clientX, e.touches[0].clientY);
    }, { passive: true });

    resize();
    window.addEventListener('resize', resize);

    (function loop() {
        ctx.clearRect(0, 0, width, height);
        ctx.drawImage(maskCanvas, 0, 0, width, height);

        const m = MODES[modeIdx];
        ctx.globalCompositeOperation = 'lighter';

        for (let i = slashes.length - 1; i >= 0; i--) {
            const s = slashes[i];
            ctx.beginPath();
            ctx.moveTo(s.x1, s.y1);
            ctx.lineTo(s.x2, s.y2);
            ctx.strokeStyle = `rgba(${m.glow}, ${(s.life * 0.55).toFixed(2)})`;
            ctx.lineWidth = 11 * s.life;
            ctx.lineCap = 'round';
            ctx.stroke();

            ctx.beginPath();
            ctx.moveTo(s.x1, s.y1);
            ctx.lineTo(s.x2, s.y2);
            ctx.strokeStyle = `rgba(255, 255, 255, ${(s.life * 0.95).toFixed(2)})`;
            ctx.lineWidth = 2.2 * s.life;
            ctx.stroke();

            s.life -= 0.055;
            if (s.life <= 0) slashes.splice(i, 1);
        }

        for (let i = sparks.length - 1; i >= 0; i--) {
            const sp = sparks[i];
            sp.x += sp.vx;
            sp.y += sp.vy;
            sp.life -= 0.03;
            ctx.beginPath();
            ctx.arc(sp.x, sp.y, sp.r, 0, Math.PI * 2);
            ctx.fillStyle = `rgba(${sp.rgb}, ${Math.max(0, sp.life).toFixed(2)})`;
            ctx.fill();
            if (sp.life <= 0) sparks.splice(i, 1);
        }

        if (fullBurst > 0.01) {
            ctx.fillStyle = `rgba(${m.glow}, ${(fullBurst * 0.35).toFixed(2)})`;
            ctx.fillRect(0, 0, width, height);
            fullBurst *= 0.88;
        }

        ctx.globalCompositeOperation = 'source-over';
        requestAnimationFrame(loop);
    })();
})();
