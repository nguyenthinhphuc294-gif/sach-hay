/* ==========================================================================
   GOJO SATORU — 5-STAGE INFINITE VOID & INTERACTIVE GRAVITY SINGULARITY
   ========================================================================== */
(function () {
    'use strict';

    const STAGES = [
        {
            kicker: 'TẦNG I / V · PHONG ẤN LỤC NHÃN',
            title: 'CHÚ THUẬT SƯ MẠNH NHẤT ĐƯƠNG ĐẠI',
            desc: 'Khoảng cách vô cực nằm ngay trước đầu ngón tay. Rê chuột trên màn hình để cảm nhận lực cản Vô Hạ Hạn đẩy lùi chú lực.',
            watermark: 'VÔ HẠ HẠN',
            railL: 'LỤC NHÃN',
            railR: 'CHÚ THUẬT SƯ ĐẶC CẤP',
            mode: 'repel',
            c1: [56, 189, 248],
            c2: [148, 163, 184],
            imgScale: 1.0,
            imgFilter: 'brightness(0.72) contrast(1.1)',
        },
        {
            kicker: 'TẦNG II / V · THUẬN CHUYỂN: THƯƠNG (BLUE)',
            title: 'LỰC HÚT KHÔNG GIAN TUYỆT ĐỐI',
            desc: 'Khuếch đại Vô Hạ Hạn tạo ra điểm kỳ dị hút toàn bộ hạt chú lực xoáy vào tâm con trỏ của bạn.',
            watermark: 'THƯƠNG',
            railL: 'THUẬT THỨC THUẬN CHUYỂN',
            railR: 'ĐIỂM KỲ DỊ TRỌNG LỰC',
            mode: 'attract',
            c1: [14, 165, 233],
            c2: [56, 189, 248],
            imgScale: 1.05,
            imgFilter: 'brightness(0.88) saturate(1.25)',
        },
        {
            kicker: 'TẦNG III / V · BÀNH TRƯỚNG LÃNH ĐỊA',
            title: 'VÔ LƯỢNG KHÔNG XỨ',
            desc: 'Kết ấn Đế Thích Thiên. Vũ trụ thông tin vô tận tràn ngập tri giác — mọi sinh vật bên trong chân trời sự kiện đều bất động.',
            watermark: 'VÔ CỰC',
            railL: 'VÔ LƯỢNG KHÔNG XỨ',
            railR: 'LÃNH ĐỊA TRIỂN KHAI',
            mode: 'vortex',
            c1: [56, 189, 248],
            c2: [192, 132, 252],
            imgScale: 1.1,
            imgFilter: 'brightness(1.04) contrast(1.15) saturate(1.3)',
        },
        {
            kicker: 'TẦNG IV / V · NGHỊCH CHUYỂN: HÁCH (RED)',
            title: 'XUNG LỰC PHẢN CHÚ LỰC BÙNG NỔ',
            desc: 'Đảo ngược dòng chảy chú lực giải phóng luồng đẩy hủy diệt màu đỏ thẫm bắn văng mọi cấu trúc không gian.',
            watermark: 'HÁCH',
            railL: 'THUẬT THỨC NGHỊCH CHUYỂN',
            railR: 'PHẢN CHÚ LỰC',
            mode: 'repelStrong',
            c1: [244, 63, 94],
            c2: [251, 146, 60],
            imgScale: 1.07,
            imgFilter: 'brightness(0.92) hue-rotate(305deg) saturate(1.35)',
        },
        {
            kicker: 'TẦNG V / V · THIÊN THƯỢNG THIÊN HẠ DUY NGÃ ĐỘC TÔN',
            title: 'HƯ THỨC: TỬ (HOLLOW PURPLE)',
            desc: 'Giao thoa giữa Thương và Hách sinh ra khối lượng ảo tím thẫm xóa sổ mọi thực thể. Bấm chuột hoặc nút Hư Thức: Tử để khai hỏa.',
            watermark: 'HƯ THỨC TỬ',
            railL: 'THƯƠNG × HÁCH',
            railR: 'DUY NGÃ ĐỘC TÔN',
            mode: 'purple',
            c1: [168, 85, 247],
            c2: [56, 189, 248],
            imgScale: 1.14,
            imgFilter: 'brightness(1.08) hue-rotate(25deg) saturate(1.4)',
        },
    ];

    const canvas = document.getElementById('gojoCanvas');
    if (!canvas) return;
    const ctx = canvas.getContext('2d');
    const DPR = Math.min(window.devicePixelRatio || 1, 2);

    const bgImg = document.getElementById('gojoBgImg');
    const elKicker = document.getElementById('gojoKicker');
    const elTitle = document.getElementById('gojoTitle');
    const elDesc = document.getElementById('gojoDesc');
    const elWater = document.getElementById('gojoWatermark');
    const elRailL = document.getElementById('gojoRailLeft');
    const elRailR = document.getElementById('gojoRailRight');
    const dotsWrap = document.getElementById('gojoDots');
    const clockEl = document.getElementById('gojoClock');

    let currentIdx = 2; // Start at Iconic Stage 3: Vô Lượng Không Xứ (matching reference screenshot!)
    let width = window.innerWidth;
    let height = window.innerHeight;
    let mouse = { x: width / 2, y: height / 2, active: false };
    let shockwaves = [];
    let particles = [];

    if (clockEl) {
        const tick = () => { clockEl.textContent = new Date().toTimeString().slice(0, 8); };
        tick();
        setInterval(tick, 1000);
    }

    function initParticles() {
        particles = [];
        const count = Math.min(220, Math.max(110, Math.floor((width * height) / 7500)));
        for (let i = 0; i < count; i++) {
            particles.push({
                x: Math.random() * width,
                y: Math.random() * height,
                vx: (Math.random() - 0.5) * 0.8,
                vy: (Math.random() - 0.5) * 0.8,
                r: 0.9 + Math.random() * 2.4,
                secondary: i % 2 === 0,
                phase: Math.random() * Math.PI * 2,
            });
        }
    }

    function resize() {
        width = window.innerWidth;
        height = window.innerHeight;
        canvas.width = width * DPR;
        canvas.height = height * DPR;
        ctx.setTransform(DPR, 0, 0, DPR, 0, 0);
        initParticles();
    }
    resize();
    window.addEventListener('resize', resize);

    function detonateShockwave(x, y, colorStr) {
        shockwaves.push({ x, y, r: 12, maxR: Math.max(width, height) * 0.65, alpha: 0.95, color: colorStr || '168,85,247' });
    }

    function applyStage(idx) {
        currentIdx = (idx + STAGES.length) % STAGES.length;
        const st = STAGES[currentIdx];
        if (elKicker) elKicker.textContent = st.kicker;
        if (elTitle) elTitle.textContent = st.title;
        if (elDesc) elDesc.textContent = st.desc;
        if (elWater) elWater.textContent = st.watermark;
        if (elRailL) elRailL.textContent = st.railL;
        if (elRailR) elRailR.textContent = st.railR;
        if (bgImg) {
            bgImg.style.transform = `scale(${st.imgScale})`;
            bgImg.style.filter = st.imgFilter;
        }
        if (dotsWrap) {
            dotsWrap.querySelectorAll('.realm-dot').forEach((d, i) => {
                d.classList.toggle('is-active', i === currentIdx);
            });
        }
        detonateShockwave(width / 2, height * 0.45, st.c1.join(','));
    }

    if (dotsWrap) {
        STAGES.forEach((_, i) => {
            const btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'realm-dot' + (i === currentIdx ? ' is-active' : '');
            btn.setAttribute('aria-label', 'Tầng ' + (i + 1));
            btn.addEventListener('click', () => applyStage(i));
            dotsWrap.appendChild(btn);
        });
    }

    document.getElementById('gojoPrev')?.addEventListener('click', () => applyStage(currentIdx - 1));
    document.getElementById('gojoNext')?.addEventListener('click', () => applyStage(currentIdx + 1));
    document.getElementById('gojoPurpleBtn')?.addEventListener('click', () => {
        applyStage(4);
        detonateShockwave(width / 2, height * 0.44, '192,132,252');
    });

    canvas.addEventListener('mousemove', e => {
        mouse.x = e.clientX;
        mouse.y = e.clientY;
        mouse.active = true;
    });
    canvas.addEventListener('touchmove', e => {
        if (e.touches[0]) {
            mouse.x = e.touches[0].clientX;
            mouse.y = e.touches[0].clientY;
            mouse.active = true;
        }
    }, { passive: true });
    canvas.addEventListener('click', e => {
        const st = STAGES[currentIdx];
        detonateShockwave(e.clientX, e.clientY, st.c1.join(','));
    });

    document.addEventListener('keydown', e => {
        if (e.key === 'ArrowRight') applyStage(currentIdx + 1);
        else if (e.key === 'ArrowLeft') applyStage(currentIdx - 1);
    });

    applyStage(currentIdx);

    (function render() {
        ctx.clearRect(0, 0, width, height);
        const st = STAGES[currentIdx];
        const cx = mouse.active ? mouse.x : width / 2;
        const cy = mouse.active ? mouse.y : height * 0.45;

        ctx.globalCompositeOperation = 'lighter';

        // Event-horizon ring around cursor
        const ringGrad = ctx.createRadialGradient(cx, cy, 8, cx, cy, 110);
        ringGrad.addColorStop(0, `rgba(${st.c1.join(',')}, 0.22)`);
        ringGrad.addColorStop(0.55, `rgba(${st.c2.join(',')}, 0.08)`);
        ringGrad.addColorStop(1, 'rgba(0,0,0,0)');
        ctx.fillStyle = ringGrad;
        ctx.beginPath();
        ctx.arc(cx, cy, 110, 0, Math.PI * 2);
        ctx.fill();

        for (const p of particles) {
            p.phase += 0.03;
            const dx = cx - p.x;
            const dy = cy - p.y;
            const dist = Math.hypot(dx, dy) || 1;

            if (dist < 260) {
                const force = (1 - dist / 260);
                if (st.mode === 'repel' || st.mode === 'repelStrong') {
                    const mult = st.mode === 'repelStrong' ? 2.4 : 1.1;
                    p.vx -= (dx / dist) * force * mult;
                    p.vy -= (dy / dist) * force * mult;
                } else if (st.mode === 'attract') {
                    p.vx += (dx / dist) * force * 0.95;
                    p.vy += (dy / dist) * force * 0.95;
                } else {
                    // Orbital vortex (Infinite Void / Hollow Purple)
                    p.vx += (-dy / dist) * force * 1.15 + (dx / dist) * force * 0.18;
                    p.vy += (dx / dist) * force * 1.15 + (dy / dist) * force * 0.18;
                }
            }

            p.vx *= 0.94;
            p.vy *= 0.94;
            p.x += p.vx + Math.cos(p.phase) * 0.22;
            p.y += p.vy + Math.sin(p.phase) * 0.22;

            if (p.x < -10) p.x = width + 10;
            if (p.x > width + 10) p.x = -10;
            if (p.y < -10) p.y = height + 10;
            if (p.y > height + 10) p.y = -10;

            const rgb = p.secondary ? st.c2 : st.c1;
            const alpha = 0.35 + 0.45 * Math.sin(p.phase);
            ctx.beginPath();
            ctx.arc(p.x, p.y, p.r, 0, Math.PI * 2);
            ctx.fillStyle = `rgba(${rgb.join(',')}, ${alpha.toFixed(2)})`;
            ctx.fill();
        }

        // Shockwaves
        for (let i = shockwaves.length - 1; i >= 0; i--) {
            const sw = shockwaves[i];
            sw.r += 16;
            sw.alpha *= 0.93;
            ctx.beginPath();
            ctx.arc(sw.x, sw.y, sw.r, 0, Math.PI * 2);
            ctx.strokeStyle = `rgba(${sw.color}, ${sw.alpha.toFixed(3)})`;
            ctx.lineWidth = 3;
            ctx.stroke();
            if (sw.alpha < 0.02 || sw.r > sw.maxR) {
                shockwaves.splice(i, 1);
            }
        }

        ctx.globalCompositeOperation = 'source-over';
        requestAnimationFrame(render);
    })();
})();
