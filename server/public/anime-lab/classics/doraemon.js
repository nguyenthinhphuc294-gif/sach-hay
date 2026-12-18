/* ==========================================================================
   DORAEMON — 3D ANYWHERE DOOR & 4D POCKET GADGET SIMULATOR (60FPS)
   ========================================================================== */
(function () {
    'use strict';

    const DESTINATIONS = [
        {
            emoji: '🏠',
            short: 'Phòng học Nobita & Ngăn bàn Thời Gian',
            title: 'Điểm đến #01: Phòng Nobita & Ngăn Bàn Cỗ Máy Thời Gian',
            desc: 'Căn phòng tầng 2 ấm nắng nơi Doraemon bước ra từ ngăn kéo bàn học cùng đĩa bánh rán Dorayaki thơm lừng — điểm khởi đầu của hàng ngàn chuyến phiêu lưu!',
            book: '📖 Tập gợi ý: Doraemon - Truyện Ngắn Tập 1'
        },
        {
            emoji: '🌳',
            short: 'Bãi Đất Trống 3 Ống Cống Khu Phố',
            title: 'Điểm đến #02: Bãi Đất Trống Ba Ống Cống Huyền Thoại',
            desc: 'Nơi cả nhóm tụ tập mỗi chiều sau giờ tan trường để thử bảo bối mới, chơi bóng chày và trốn buổi hòa nhạc bất đắc dĩ của Jaian!',
            book: '📖 Tập gợi ý: Doraemon - Truyện Ngắn Tập 2'
        },
        {
            emoji: '🏙️',
            short: 'Thành Phố Tương Lai Tokyo Thế Kỷ 22',
            title: 'Điểm đến #03: Siêu Đô Thị Bay Thế Kỷ 22',
            desc: 'Thế giới tương lai rực rỡ với đường cao tốc trên không, Bách Hóa Tương Lai nơi chế tạo bảo bối và cậu cháu chắt Sewashi luôn dõi theo giúp đỡ ông cố Nobita.',
            book: '📖 Tập gợi ý: Doraemon - Truyện Ngắn Tập 3'
        },
        {
            emoji: '☁️',
            short: 'Vương Quốc Gió & Lâu Đài Trên Mây',
            title: 'Điểm đến #04: Vương Quốc Gió & Thiên Đường Trên Mây',
            desc: 'Bay vút lên tầng mây trắng bồng bềnh bằng Chong Chóng Tre, cưỡi những cơn gió thần kỳ cùng bé bão Fuuko giải cứu bộ tộc Gió!',
            book: '📖 Tập gợi ý: Doraemon Truyện Dài - Nobita Và Vương Quốc Gió'
        },
        {
            emoji: '🦕',
            short: 'Hành Tinh Muông Thú & Rừng Nguyên Sinh',
            title: 'Điểm đến #05: Màn Sương Hồng & Hành Tinh Muông Thú',
            desc: 'Bước qua làn sương thần bí để đặt chân tới hành tinh xanh tươi nơi muông thú sinh sống hòa bình, cùng nhóm bạn bảo vệ khu rừng cổ đại!',
            book: '📖 Tập gợi ý: Doraemon Truyện Dài - Nobita Và Hành Tinh Muông Thú'
        }
    ];

    const doorFrame = document.getElementById('doraDoorFrame');
    const doorLeaf = document.getElementById('doraDoorLeaf');
    const toggleBtn = document.getElementById('doraToggleDoorBtn');
    const emojiEl = document.getElementById('doraPortalEmoji');
    const labelEl = document.getElementById('doraPortalLabel');
    const destTitle = document.getElementById('doraDestTitle');
    const destDesc = document.getElementById('doraDestDesc');
    const destBook = document.getElementById('doraDestBook');

    function setDoorOpen(open) {
        if (!doorFrame) return;
        doorFrame.classList.toggle('is-open', open);
    }

    function selectDestination(idx) {
        const d = DESTINATIONS[idx] || DESTINATIONS[0];
        if (emojiEl) emojiEl.textContent = d.emoji;
        if (labelEl) labelEl.textContent = d.short;
        if (destTitle) destTitle.textContent = d.title;
        if (destDesc) destDesc.textContent = d.desc;
        if (destBook) destBook.textContent = d.book;
        setDoorOpen(true);
    }

    doorLeaf?.addEventListener('click', () => {
        setDoorOpen(!doorFrame?.classList.contains('is-open'));
    });
    doorLeaf?.addEventListener('keydown', e => {
        if (e.key === 'Enter' || e.key === ' ') {
            e.preventDefault();
            setDoorOpen(!doorFrame?.classList.contains('is-open'));
        }
    });
    toggleBtn?.addEventListener('click', () => {
        setDoorOpen(!doorFrame?.classList.contains('is-open'));
    });

    document.querySelectorAll('[data-dora-dest]').forEach(tab => {
        tab.addEventListener('click', () => {
            document.querySelectorAll('[data-dora-dest]').forEach(t => t.classList.remove('is-active'));
            tab.classList.add('is-active');
            selectDestination(Number(tab.getAttribute('data-dora-dest') || 0));
        });
    });
    setTimeout(() => setDoorOpen(true), 450);

    // 2. 4D Pocket Gadget Gacha & 60fps Starlight Canvas
    const POCKET_GADGETS = [
        {
            icon: '🚁',
            title: '🚁 Chong Chóng Tre (Take-copter)',
            desc: 'Chỉ cần gắn lên đỉnh đầu là tạo ra trường phản trọng lực bay lượn tự do trên bầu trời với vận tốc 80 km/h suốt 8 tiếng liên tục!',
            code: 'Mã TK-2201',
            chaos: 'Tỷ lệ hết pin giữa chừng của Nobita: 85%'
        },
        {
            icon: '🍞',
            title: '🍞 Bánh Mì Chuyển Ngữ & Bánh Mì Trí Nhớ',
            desc: 'Úp lát bánh mì lên trang sách giáo khoa rồi ăn hết trước giờ kiểm tra — trợ thủ cứu nguy điểm 0 kinh điển nhất mọi mùa thi!',
            code: 'Mã BM-2209',
            chaos: 'Lưu ý: Đừng ăn quá no kẻo quên sạch!'
        },
        {
            icon: '🔦',
            title: '🔦 Đèn Pin Thu Nhỏ (Small Light)',
            desc: 'Chiếu chùm tia lượng tử thu nhỏ mọi vật thể xuống kích thước bỏ túi để xây vương quốc tí hon hoặc cất gọn đồ đạc.',
            code: 'Mã SL-2214',
            chaos: 'Thời hạn hiệu lực: Tự động phục hồi hoặc chiếu Đèn Phóng To'
        },
        {
            icon: '🧣',
            title: '🧣 Khăn Trùm Thời Gian Hai Mặt',
            desc: 'Mặt màu đỏ làm thời gian tiến nhanh về tương lai, mặt màu xanh đưa đồ vật hỏng hóc quay ngược trở lại trạng thái mới tinh như vừa xuất xưởng!',
            code: 'Mã TC-2230',
            chaos: 'Độ hữu ích trong đời sống: 100/100'
        },
        {
            icon: '☎️',
            title: '☎️ Tủ Điện Thoại Nếu Như (What-If Box)',
            desc: 'Nhấc ống nghe và nói “Nếu như thế giới trở thành...”, cả thực tại song song sẽ biến đổi ngay lập tức theo trí tưởng tượng của bạn!',
            code: 'Mã WI-2288',
            chaos: 'Cấp độ bảo bối: Thay đổi đa vũ trụ'
        },
        {
            icon: '⏳',
            title: '⏳ Cỗ Máy Thời Gian Ngăn Kéo Bàn Học',
            desc: 'Tàu du hành vượt không-thời gian kết nối trực tiếp vào ngăn bàn học của Nobita, đưa cả nhóm từ kỷ Phấn Trắng tới thế kỷ 22.',
            code: 'Mã TM-2200',
            chaos: 'Tốc độ du hành: Xuyên mọi niên đại lịch sử'
        }
    ];

    let activeG = 0;
    let popScale = 1;
    const gTitle = document.getElementById('doraGadgetTitle');
    const gDesc = document.getElementById('doraGadgetDesc');
    const gPills = document.getElementById('doraGadgetPills');

    function showPocketGadget(idx) {
        activeG = ((idx % POCKET_GADGETS.length) + POCKET_GADGETS.length) % POCKET_GADGETS.length;
        const g = POCKET_GADGETS[activeG];
        if (gTitle) gTitle.textContent = g.title;
        if (gDesc) gDesc.textContent = g.desc;
        if (gPills) {
            gPills.textContent = '';
            [g.code, g.chaos].forEach(txt => {
                const sp = document.createElement('span');
                sp.className = 'cls-stat-pill';
                sp.textContent = txt;
                gPills.appendChild(sp);
            });
        }
        document.querySelectorAll('[data-dora-g]').forEach((b, bIdx) => {
            b.classList.toggle('is-active', bIdx === activeG);
        });
        popScale = 1.65;
    }

    document.querySelectorAll('[data-dora-g]').forEach(btn => {
        btn.addEventListener('click', () => {
            showPocketGadget(Number(btn.getAttribute('data-dora-g') || 0));
        });
    });

    document.getElementById('doraDrawGadgetBtn')?.addEventListener('click', () => {
        let next = Math.floor(Math.random() * POCKET_GADGETS.length);
        if (next === activeG) next = (activeG + 1) % POCKET_GADGETS.length;
        showPocketGadget(next);
    });

    const pCanvas = document.getElementById('doraPocketCanvas');
    const pCtx = pCanvas ? pCanvas.getContext('2d') : null;
    if (pCanvas && pCtx) {
        let t = 0;
        const stars = Array.from({ length: 26 }, (_, i) => ({
            angle: (i / 26) * Math.PI * 2,
            dist: 36 + (i % 5) * 22,
            speed: 0.012 + (i % 4) * 0.005,
            size: 3 + (i % 3) * 2
        }));

        pCanvas.addEventListener('click', () => {
            showPocketGadget(activeG + 1);
        });

        function renderPocket() {
            t += 0.03;
            popScale += (1 - popScale) * 0.1;
            const w = pCanvas.width;
            const h = pCanvas.height;
            const cx = w / 2;
            const cy = h / 2 + 12;

            const bg = pCtx.createLinearGradient(0, 0, w, h);
            bg.addColorStop(0, '#fff5f6');
            bg.addColorStop(0.5, '#ffffff');
            bg.addColorStop(1, '#fffbeb');
            pCtx.fillStyle = bg;
            pCtx.fillRect(0, 0, w, h);

            // Red collar & Golden Bell top bar
            pCtx.fillStyle = '#c92127';
            pCtx.fillRect(cx - 120, 26, 240, 14);
            pCtx.fillStyle = '#fde047';
            pCtx.strokeStyle = '#b45309';
            pCtx.lineWidth = 2;
            pCtx.beginPath();
            pCtx.arc(cx, 35, 14, 0, Math.PI * 2);
            pCtx.fill();
            pCtx.stroke();

            // Semi-circular white 4D Pocket with red border
            pCtx.fillStyle = '#ffffff';
            pCtx.strokeStyle = '#c92127';
            pCtx.lineWidth = 3;
            pCtx.beginPath();
            pCtx.arc(cx, cy + 16, 98, 0, Math.PI, false);
            pCtx.closePath();
            pCtx.fill();
            pCtx.stroke();

            // Sparkling 4D portal rings & stars
            stars.forEach(s => {
                s.angle += s.speed;
                const sx = cx + Math.cos(s.angle) * (s.dist * popScale);
                const sy = cy - 10 + Math.sin(s.angle) * (s.dist * 0.58 * popScale);
                pCtx.fillStyle = s.size > 5 ? '#f59e0b' : '#e11d48';
                pCtx.beginPath();
                pCtx.arc(sx, sy, s.size * 0.6, 0, Math.PI * 2);
                pCtx.fill();
            });

            // Active Gadget Capsule Icon popping out
            const g = POCKET_GADGETS[activeG];
            pCtx.save();
            pCtx.translate(cx, cy - 12);
            pCtx.scale(popScale, popScale);
            pCtx.fillStyle = '#fff1f2';
            pCtx.strokeStyle = '#c92127';
            pCtx.lineWidth = 2.5;
            pCtx.beginPath();
            pCtx.arc(0, 0, 40, 0, Math.PI * 2);
            pCtx.fill();
            pCtx.stroke();
            pCtx.font = '36px "Segoe UI Emoji", "Apple Color Emoji", sans-serif';
            pCtx.textAlign = 'center';
            pCtx.textBaseline = 'middle';
            pCtx.fillText(g.icon, 0, 2);
            pCtx.restore();

            pCtx.fillStyle = '#991b1b';
            pCtx.font = '700 12.5px "Be Vietnam Pro", sans-serif';
            pCtx.textAlign = 'center';
            pCtx.fillText('BẤM VÀO TÚI THẦN KỲ 4 CHIỀU ĐỂ RÚT BẢO BỐI TIẾP THEO!', cx, h - 14);

            requestAnimationFrame(renderPocket);
        }
        requestAnimationFrame(renderPocket);
    }

    document.querySelectorAll('[data-cls-open-drawer]').forEach(btn => {
        btn.addEventListener('click', () => window.SachHayAnimeHud?.openDrawer());
    });
    document.querySelectorAll('[data-cls-buy]').forEach(btn => {
        btn.addEventListener('click', () => window.SachHayAnimeHud?.addToCart(btn.getAttribute('data-cls-buy'), btn));
    });
})();
