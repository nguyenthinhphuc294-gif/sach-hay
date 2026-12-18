/* ==========================================================================
   7 VIÊN NGỌC RỒNG — BULMA DRAGON RADAR & SAIYAN SCOUTER (60FPS)
   ========================================================================== */
(function () {
    'use strict';

    const ORB_COORDS = [
        { stars: 1, x: 150, y: 82, found: false },
        { stars: 2, x: 265, y: 198, found: false },
        { stars: 3, x: 320, y: 108, found: false },
        { stars: 4, x: 345, y: 162, found: false },
        { stars: 5, x: 430, y: 92, found: false },
        { stars: 6, x: 488, y: 205, found: false },
        { stars: 7, x: 196, y: 215, found: false }
    ];

    const canvas = document.getElementById('dbRadarCanvas');
    const ctx = canvas ? canvas.getContext('2d') : null;
    const statusEl = document.getElementById('dbRadarStatus');
    const hintEl = document.getElementById('dbRadarHint');
    const wishPanel = document.getElementById('dbWishPanel');
    const wishResult = document.getElementById('dbWishResult');
    let shenronActive = false;
    let tick = 0;

    function syncOrbUI() {
        const count = ORB_COORDS.filter(o => o.found).length;
        ORB_COORDS.forEach(o => {
            const slot = document.querySelector('[data-orb-slot="' + o.stars + '"]');
            if (slot) slot.classList.toggle('is-collected', o.found);
        });
        shenronActive = (count === 7);
        if (statusEl) {
            statusEl.textContent = shenronActive
                ? '🐉 ĐÃ TỤ HỘI ĐỦ 7/7 VIÊN NGỌC RỒNG — SHENRON GIÁNG LÂM!'
                : ('📡 Đã tìm thấy: ' + count + ' / 7 Viên Ngọc Rồng');
        }
        if (hintEl) {
            hintEl.textContent = shenronActive
                ? 'Bầu trời rực sáng ánh kim! Hãy chọn 1 trong 3 điều ước từ Rồng Thần Shenron ngay bên dưới:'
                : 'Bấm trực tiếp vào các viên ngọc đang nhấp nháy trên màn hình Radar bên trái để thu thập!';
        }
        if (wishPanel) wishPanel.hidden = !shenronActive;
    }

    if (canvas && ctx) {
        canvas.addEventListener('click', e => {
            const rect = canvas.getBoundingClientRect();
            const mx = ((e.clientX - rect.left) / rect.width) * canvas.width;
            const my = ((e.clientY - rect.top) / rect.height) * canvas.height;
            let hitAny = false;
            ORB_COORDS.forEach(o => {
                if (!o.found && Math.hypot(mx - o.x, my - o.y) < 34) {
                    o.found = true;
                    hitAny = true;
                }
            });
            if (!hitAny) {
                const nextUnfound = ORB_COORDS.find(o => !o.found);
                if (nextUnfound) nextUnfound.found = true;
            }
            syncOrbUI();
        });

        function renderRadar() {
            tick += 0.04;
            const w = canvas.width;
            const h = canvas.height;

            // Bright crisp radar screen (soft mint-white / gold when Shenron summoned)
            ctx.fillStyle = shenronActive ? '#fffbeb' : '#f4fdf8';
            ctx.fillRect(0, 0, w, h);

            ctx.strokeStyle = shenronActive ? 'rgba(201, 33, 39, 0.16)' : 'rgba(16, 185, 129, 0.22)';
            ctx.lineWidth = 1;
            for (let x = 0; x < w; x += 32) {
                ctx.beginPath();
                ctx.moveTo(x, 0);
                ctx.lineTo(x, h);
                ctx.stroke();
            }
            for (let y = 0; y < h; y += 32) {
                ctx.beginPath();
                ctx.moveTo(0, y);
                ctx.lineTo(w, y);
                ctx.stroke();
            }

            const cx = w / 2;
            const cy = h / 2;
            [45, 90, 130].forEach(r => {
                ctx.beginPath();
                ctx.arc(cx, cy, r, 0, Math.PI * 2);
                ctx.stroke();
            });

            if (shenronActive) {
                // Radiant Golden Shenron Dragon Wave
                ctx.strokeStyle = '#f59e0b';
                ctx.lineWidth = 10;
                ctx.beginPath();
                for (let x = 60; x <= w - 60; x += 8) {
                    const y = cy + Math.sin(x * 0.025 - tick * 2) * 52;
                    if (x === 60) ctx.moveTo(x, y);
                    else ctx.lineTo(x, y);
                }
                ctx.stroke();

                ctx.strokeStyle = '#10b981';
                ctx.lineWidth = 5;
                ctx.stroke();

                ctx.fillStyle = '#c92127';
                ctx.font = '800 15px "Be Vietnam Pro", sans-serif';
                ctx.textAlign = 'center';
                ctx.fillText('🐉 RỒNG THẦN SHENRON ĐÃ XUẤT HIỆN — HÃY CHỌN ĐIỀU ƯỚC!', cx, 30);
            } else {
                // Sweep line
                const sweepX = cx + Math.cos(tick * 1.6) * 130;
                const sweepY = cy + Math.sin(tick * 1.6) * 130;
                ctx.strokeStyle = '#10b981';
                ctx.lineWidth = 2;
                ctx.beginPath();
                ctx.moveTo(cx, cy);
                ctx.lineTo(sweepX, sweepY);
                ctx.stroke();

                // Center red player triangle
                ctx.fillStyle = '#c92127';
                ctx.beginPath();
                ctx.moveTo(cx, cy - 8);
                ctx.lineTo(cx - 7, cy + 7);
                ctx.lineTo(cx + 7, cy + 7);
                ctx.closePath();
                ctx.fill();

                ORB_COORDS.forEach(o => {
                    const pulse = 1 + Math.sin(tick * 4 + o.stars) * 0.22;
                    if (o.found) {
                        ctx.fillStyle = 'rgba(16, 185, 129, 0.25)';
                        ctx.beginPath();
                        ctx.arc(o.x, o.y, 10, 0, Math.PI * 2);
                        ctx.fill();
                    } else {
                        ctx.fillStyle = 'rgba(245, 158, 11, 0.28)';
                        ctx.beginPath();
                        ctx.arc(o.x, o.y, 18 * pulse, 0, Math.PI * 2);
                        ctx.fill();

                        ctx.fillStyle = '#f59e0b';
                        ctx.strokeStyle = '#c92127';
                        ctx.lineWidth = 2;
                        ctx.beginPath();
                        ctx.arc(o.x, o.y, 11, 0, Math.PI * 2);
                        ctx.fill();
                        ctx.stroke();

                        ctx.fillStyle = '#991b1b';
                        ctx.font = '800 10px "Be Vietnam Pro", sans-serif';
                        ctx.textAlign = 'center';
                        ctx.fillText(o.stars + '★', o.x, o.y + 3.5);
                    }
                });
            }

            requestAnimationFrame(renderRadar);
        }
        requestAnimationFrame(renderRadar);
    }

    document.getElementById('dbAutoCollectBtn')?.addEventListener('click', () => {
        ORB_COORDS.forEach(o => { o.found = true; });
        syncOrbUI();
    });

    document.getElementById('dbResetRadarBtn')?.addEventListener('click', () => {
        ORB_COORDS.forEach(o => { o.found = false; });
        if (wishResult) wishResult.hidden = true;
        syncOrbUI();
    });

    document.querySelectorAll('[data-db-wish]').forEach(btn => {
        btn.addEventListener('click', () => {
            const w = btn.getAttribute('data-db-wish');
            if (!wishResult) return;
            wishResult.hidden = false;
            if (w === 'voucher') {
                try {
                    localStorage.setItem('sachhay_voucher', 'FREESHIP0D');
                    navigator.clipboard?.writeText('FREESHIP0D');
                } catch (_) {}
                wishResult.textContent = '🐉 Điều ước thành hiện thực! Đã mở khóa & sao chép mã FREESHIP0D (Miễn phí vận chuyển đơn từ 0đ) — áp dụng ngay tại Giỏ hàng /cart!';
            } else if (w === 'power') {
                wishResult.textContent = '⚡ Luồng Ki bạc trắng bùng nổ! Bạn đã đánh thức Bản Năng Vô Cực Hoàn Mỹ với chỉ số chiến lực vượt ngưỡng đo của mọi máy Scouter!';
            } else {
                wishResult.textContent = '📚 Rồng Thần gợi ý: Bộ ba Dragon Ball Super Tập 1, Tập 2 (Vũ Trụ Chiến Thắng) và Tập 3 của NXB Kim Đồng đang sẵn hàng ngay ở kệ bên dưới!';
                window.SachHayAnimeHud?.openDrawer();
            }
        });
    });

    // 2. Scouter & Transformations
    const FIGHTERS = {
        goku: [
            ['Son Goku — Trạng Thái Cơ Bản', 'Chiến binh Saiyan lớn lên ở Trái Đất với tuyệt kỹ Kamehameha và trái tim đam mê võ học bất tận.', '9.001+ (Over 9000!)', 'Kamehameha & Quả Cầu Kinh Khi'],
            ['Son Goku — Super Saiyan Huyền Thoại', 'Cơn thịnh nộ trên hành tinh Namek đánh thức mái tóc vàng rực và hào quang sấm sét áp đảo Frieza!', '150.000.000', 'Siêu Kamehameha Tức Thời'],
            ['Son Goku — Super Saiyan Blue (SSGSS)', 'Kết hợp sức mạnh Super Saiyan với Ki của Thần, tỏa hào quang lam ngọc tĩnh lặng mà uy lực.', 'Chiến lực Cấp Thần', 'Kaioken x20 + Kamehameha Thần'],
            ['Son Goku — Bản Năng Vô Cực Hoàn Mỹ', 'Cơ thể tự động phản xạ công thủ thoát khỏi suy nghĩ, mái tóc bạc ánh kim khiến cả Chư Thần Hủy Diệt kinh ngạc!', 'VÔ CỰC (∞)', 'Phản Xạ Thần Tốc Tuyệt Đối']
        ],
        vegeta: [
            ['Hoàng Tử Vegeta — Kiêu Hãnh Tộc Saiyan', 'Hoàng tử kiêu hãnh không bao giờ chịu đứng sau Kakarot, khổ luyện dưới trọng lực gấp 450 lần Trái Đất.', '18.000 → Đột phá', 'Galick Gun'],
            ['Vegeta — Super Saiyan Đại Đẳng Cấp', 'Bùng nổ hào quang hoàng kim rực cháy với đòn Final Flash chấn động cả đại dương!', '185.000.000', 'Final Flash (Thiểm Quang Cuối Cùng)'],
            ['Vegeta — Super Saiyan Blue Tiến Hóa', 'Vượt qua giới hạn của riêng mình tại Giải Đấu Sức Mạnh mà không từ bỏ niềm kiêu hãnh.', 'Đỉnh Cao Thần Lam', 'Final Explosion'],
            ['Vegeta — Bản Ngã Tối Thượng (Ultra Ego)', 'Hấp thụ sát thương hóa thành ngọn lửa chiến ý hủy diệt của Thần Hủy Diệt!', 'CẤP THẦN HỦY DIỆT', 'Hakai — Năng Lượng Hủy Diệt']
        ],
        gohan: [
            ['Son Gohan — Tiềm Năng Lai Saiyan', 'Con trai cả của Goku, yêu chuộng tri thức nhưng ẩn chứa sức mạnh bùng nổ khủng khiếp khi bảo vệ người thân.', 'Tiềm năng ẩn giấu', 'Masenko'],
            ['Son Gohan — Super Saiyan 2 Thiếu Niên', 'Khoảnh khắc giọt nước mắt rơi xuống trước Cell, Gohan trở thành người đầu tiên vượt ngưỡng Super Saiyan!', '320.000.000', 'Kamehameha Cha Con'],
            ['Son Gohan — Trạng Thái Tối Thượng (Mystic)', 'Được Lão Tổ Giới Vương Thần khai mở toàn bộ sức mạnh tiềm ẩn không cần hóa vàng tóc.', 'Vượt cấp SSJ3', 'Siêu Kamehameha Tối Thượng'],
            ['Son Gohan — Hình Thái Beast (Quái Thú)', 'Mái tóc bạch kim dựng đứng cùng đôi mắt đỏ rực — đỉnh cao tiến hóa riêng biệt của Gohan!', 'ĐỈNH CAO QUÁI THÚ', 'Ma Quán Quang Sát Pháo Đặc Biệt']
        ],
        piccolo: [
            ['Piccolo — Chiến Binh Namek Thông Thái', 'Từ đại ma vương trở thành người thầy tận tụy nhất của Gohan và quân sư chiến lược của nhóm Chiến Binh Z.', 'Chiến thuật bậc thầy', 'Ma Quán Quang Sát Pháo'],
            ['Siêu Namek Piccolo (Hợp Nhất Kami)', 'Hợp nhất với Thượng Đế khôi phục sức mạnh nguyên bản của tộc Namek đối đầu Android 17.', '450.000.000', 'Lựu Đạn Ánh Sáng (Light Grenade)'],
            ['Piccolo — Khai Mở Tiềm Năng Rồng Thần', 'Được Rồng Thần Shenron đánh thức toàn bộ nội lực ngủ yên suốt nhiều năm.', 'Cấp Chiến Binh Vũ Trụ', 'Liên Hoàn Ma Pháp Đạn'],
            ['Orange Piccolo — Chiến Binh Namek Cam Khổng Lồ', 'Rồng Thần tặng thêm một phần thưởng đặc biệt: thân hình vạm vỡ sắc cam rực lửa ngang ngửa cấp Thần!', 'SIÊU CẤP THẦN NAMEK', 'Thiết Quyền Hủy Diệt Namek']
        ]
    };

    let curFighter = 'goku';
    let curStage = 0;

    function renderScouter() {
        const stages = FIGHTERS[curFighter] || FIGHTERS.goku;
        const [title, desc, pwr, skill] = stages[curStage % stages.length];
        const tEl = document.getElementById('dbFormTitle');
        const dEl = document.getElementById('dbFormDesc');
        const pEl = document.getElementById('dbPowerReadout');
        const sEl = document.getElementById('dbSkillReadout');
        if (tEl) tEl.textContent = title;
        if (dEl) dEl.textContent = desc;
        if (pEl) pEl.textContent = '💥 Chỉ số Scouter: ' + pwr;
        if (sEl) sEl.textContent = '☄️ Tuyệt kỹ: ' + skill;
    }

    document.querySelectorAll('[data-db-fighter]').forEach(tab => {
        tab.addEventListener('click', () => {
            document.querySelectorAll('[data-db-fighter]').forEach(t => t.classList.remove('is-active'));
            tab.classList.add('is-active');
            curFighter = tab.getAttribute('data-db-fighter') || 'goku';
            curStage = 0;
            renderScouter();
        });
    });

    document.getElementById('dbTransformBtn')?.addEventListener('click', () => {
        const stages = FIGHTERS[curFighter] || FIGHTERS.goku;
        curStage = (curStage + 1) % stages.length;
        renderScouter();
    });

    document.querySelectorAll('[data-cls-open-drawer]').forEach(btn => {
        btn.addEventListener('click', () => window.SachHayAnimeHud?.openDrawer());
    });
    document.querySelectorAll('[data-cls-buy]').forEach(btn => {
        btn.addEventListener('click', () => window.SachHayAnimeHud?.addToCart(btn.getAttribute('data-cls-buy'), btn));
    });
})();
