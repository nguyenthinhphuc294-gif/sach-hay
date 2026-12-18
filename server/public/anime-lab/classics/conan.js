/* ==========================================================================
   THÁM TỬ LỪNG DANH CONAN — CASE DEDUCTION & AGASA GADGET SIMULATOR (60FPS)
   ========================================================================== */
(function () {
    'use strict';

    const CASES = [
        {
            title: 'Vụ án #01: Bản Sonata Ánh Trăng trên đảo Tsukikage',
            desc: 'Một bức thư nặc danh kèm tiền thuê thám tử mời Mori Kogoro tới đảo Tsukikage điều tra về nghệ sĩ dương cầm Keiji Aso đã qua đời 12 năm trước. Đêm trăng tròn, giai điệu Ánh Trăng vang lên trong phòng sinh hoạt khóa trái...',
            clues: [
                ['🎹 Bản nhạc mật mã trên đàn Piano', 'Các nốt nhạc lặp lại bất thường chính là bảng chữ cái dịch chuyển ghi lại lời thú tội và tên thật của hung thủ.'],
                ['🌊 Vết nước biển trên cổ áo', 'Nạn nhân tử vong từ hai tiếng trước ngoài bờ biển, tiếng đàn thực chất phát ra từ băng cát-xét hẹn giờ.'],
                ['🩺 Biên bản khám nghiệm hoàn hảo', 'Thời điểm tử vong bị làm sai lệch tinh vi — chỉ người trực tiếp khám nghiệm tử thi mới sửa được hồ sơ.'],
                ['🕯️ Căn phòng khóa từ bên trong', 'Chìa khóa nằm trong túi áo nạn nhân nhưng dây cước mảnh còn vướng vết xước nhỏ ở chốt cửa sổ.']
            ],
            suspects: [
                { name: 'Kuroiwa Tatsuji — Ứng viên Thị trưởng đảo', note: 'Có mặt ở sảnh tiệc cùng thư ký lúc bản nhạc vang lên.', culprit: false },
                { name: 'Bác sĩ pháp y Narumi Asai (Seiji Aso)', note: 'Người duy nhất được phép kiểm tra thi thể đầu tiên và am hiểu dương cầm.', culprit: true },
                { name: 'Nishimoto Ken — Thương gia giàu có', note: 'Hoảng loạn trốn trong phòng riêng vì sợ bóng ma quá khứ.', culprit: false }
            ],
            solution: '🎯 CHÍNH XÁC! Bác sĩ pháp y Narumi Asai chính là Seiji Aso — con trai nghệ sĩ Keiji Aso. Lợi dụng quyền khám nghiệm tử thi để đánh lừa thời gian gây án và dùng bản nhạc Beethoven gửi thông điệp cuối cùng!'
        },
        {
            title: 'Vụ án #02: Chuyến Tàu Tốc Hành Bí Ẩn Bell Tree',
            desc: 'Trên chuyến tàu hơi nước hạng sang Bell Tree Express, một hành khách biến mất khỏi toa số 8 đóng kín giữa lúc khói trắng bốc lên. Cùng lúc đó, Tổ Chức Áo Đen đang truy lùng dấu vết của Sherry...',
            clues: [
                ['🚂 Đường nối giữa hai toa tàu', 'Toa số 8 thực chất là toa cuối vừa được tách rời âm thầm tại điểm chuyển ray trong đường hầm.'],
                ['🃏 Lá bài trắng của Siêu Đạo Chích', 'Mùi khói ngụy trang không phải hỏa hoạn mà là màn hóa trang tráo đổi thân phận của Kaito Kid.'],
                ['📱 Tin nhắn hẹn giờ trên hành lang', 'Hung thủ dụ mọi người rời khỏi hành lang đúng 3 phút tàu đi qua hầm tối.'],
                ['☕ Vết trà nóng chưa kịp nguội', 'Tách trà Bá Tước vẫn bốc khói chứng tỏ nạn nhân vừa rời khoang chưa đầy 90 giây.']
            ],
            suspects: [
                { name: 'Amuro Tooru — Nhân viên phục vụ toa ăn', note: 'Đang theo dõi hành tung của hành khách khoang B nhưng không xuống toa 8.', culprit: false },
                { name: 'urokawa — Nhà sưu tầm đá quý toa 7', note: 'Lén cài công tắc khói giả và tháo chốt nối toa phụ để phi tang hiện trường.', culprit: true },
                { name: 'Cô hầu phòng bí ẩn khoang cuối', note: 'Thực chất là Kaito Kid cải trang giúp Conan đánh lạc hướng Tổ Chức Áo Đen.', culprit: false }
            ],
            solution: '🎯 PHÁ ÁN XUẤT SẮC! Nhà sưu tầm đá quý Kurokawa đã lợi dụng khúc cua trong hầm tối và khói giả để tách khoang hiện trường, còn cô hầu phòng chính là Kaito Kid trợ giúp Conan!'
        },
        {
            title: 'Vụ án #03: Biệt Thự Tuyết Đêm Giáng Sinh',
            desc: 'Giữa cơn bão tuyết đêm Noel trên núi Nagano, chiếc cúp vàng kỷ niệm biến mất khỏi thư phòng tầng 2. Mặt tuyết dày quanh biệt thự hoàn toàn trắng tinh, không có bất kỳ dấu chân nào đi ra!',
            clues: [
                ['❄️ Mái hiên dốc phủ đầy tuyết', 'Tuyết trên gờ mái phía bắc bị sạt một mảng tròn đúng hướng thẳng xuống gốc cây thông lớn.'],
                ['🎄 Dây đèn LED Giáng Sinh căng ngang sân', 'Sợi cáp chịu lực nối từ ban công thư phòng sang nhà kho có vết trượt ma sát mới.'],
                ['🧤 Đôi găng tay da sẫm màu', 'Dính nhựa thông tươi và vết rỉ kim loại từ móc ròng rọc trong túi áo khoác.'],
                ['🕰️ Đồng hồ quả lắc dừng lúc 22:15', 'Bị va chạm đúng thời điểm cả nhà đang tập trung cắt bánh kem Noel dưới tầng trệt.']
            ],
            suspects: [
                { name: 'Quản gia lâu năm ông Fujita', note: 'Đang châm củi lò sưởi cùng bà chủ suốt buổi tối.', culprit: false },
                { name: 'Cháu trai Kenta — Vận động viên leo núi', note: 'Sở hữu móc trượt cáp zipline và đôi găng dính nhựa cây thông.', culprit: true },
                { name: 'Nữ họa sĩ khách mời Haruka', note: 'Bị bong gân cổ chân từ chiều nên không thể leo ban công.', culprit: false }
            ],
            solution: '🎯 SUY LUẬN ĐỈNH CAO! Kenta đã dùng dây cáp chịu lực giăng đèn Giáng Sinh làm đường trượt zipline từ ban công thư phòng sang mái nhà kho, không hề chạm chân xuống mặt tuyết!'
        }
    ];

    let activeCaseIdx = 0;
    let foundClues = new Set();
    let solvedCases = new Set();

    const titleEl = document.getElementById('conanCaseTitle');
    const descEl = document.getElementById('conanCaseDesc');
    const cluesGrid = document.getElementById('conanCluesGrid');
    const suspectsList = document.getElementById('conanSuspectsList');
    const progressEl = document.getElementById('conanClueProgress');
    const rankEl = document.getElementById('conanDetectiveRank');
    const verdictBox = document.getElementById('conanVerdictBox');

    function updateRankLabel() {
        if (!rankEl) return;
        const n = solvedCases.size;
        rankEl.textContent = n >= 3
            ? '🏆 Cấp bậc: Viên Đạn Bạc — Thám Tử Lừng Danh!'
            : (n === 2 ? '🎖️ Cấp bậc: Thám Tử Trung Học Phố Beika' : (n === 1 ? '🔎 Cấp bậc: Trợ Lý Thám Tử Mori' : '🎖️ Cấp bậc: Tập sự Đội Thám Tử Nhí'));
    }

    function renderCase(idx) {
        activeCaseIdx = idx;
        foundClues = new Set();
        const c = CASES[idx] || CASES[0];
        if (titleEl) titleEl.textContent = c.title;
        if (descEl) descEl.textContent = c.desc;
        if (verdictBox) {
            verdictBox.hidden = true;
            verdictBox.textContent = '';
        }
        if (progressEl) progressEl.textContent = '🔎 Đã thu thập: 0 / ' + c.clues.length + ' vật chứng';

        if (cluesGrid) {
            cluesGrid.textContent = '';
            c.clues.forEach(([head, detail], cIdx) => {
                const btn = document.createElement('button');
                btn.type = 'button';
                btn.className = 'conan-clue-btn';
                const st = document.createElement('strong');
                st.textContent = head;
                const sp = document.createElement('span');
                sp.textContent = 'Bấm để soi kính lúp kiểm tra vật chứng này...';
                btn.append(st, sp);
                btn.addEventListener('click', () => {
                    foundClues.add(cIdx);
                    btn.classList.add('is-found');
                    sp.textContent = detail;
                    if (progressEl) {
                        progressEl.textContent = '🔎 Đã thu thập: ' + foundClues.size + ' / ' + c.clues.length + ' vật chứng';
                    }
                });
                cluesGrid.appendChild(btn);
            });
        }

        if (suspectsList) {
            suspectsList.textContent = '';
            c.suspects.forEach(s => {
                const btn = document.createElement('button');
                btn.type = 'button';
                btn.className = 'conan-suspect-btn';
                const left = document.createElement('div');
                const st = document.createElement('strong');
                st.style.display = 'block';
                st.style.fontSize = '13px';
                st.textContent = s.name;
                const sm = document.createElement('small');
                sm.style.color = '#6e5052';
                sm.textContent = s.note;
                left.append(st, sm);

                const tag = document.createElement('span');
                tag.className = 'cls-stat-pill';
                tag.textContent = '🎯 Bắn kim';
                btn.append(left, tag);

                btn.addEventListener('click', () => {
                    if (verdictBox) verdictBox.hidden = false;
                    if (foundClues.size < 2) {
                        if (verdictBox) {
                            verdictBox.textContent = '⚠️ Khoan đã thám tử! Hãy bấm soi ít nhất 2 vật chứng bên trái trước khi kết luận hung thủ nhé!';
                        }
                        return;
                    }
                    suspectsList.querySelectorAll('.conan-suspect-btn').forEach(b => b.classList.remove('is-correct', 'is-wrong'));
                    if (s.culprit) {
                        btn.classList.add('is-correct');
                        solvedCases.add(idx);
                        updateRankLabel();
                        if (verdictBox) verdictBox.textContent = c.solution;
                    } else {
                        btn.classList.add('is-wrong');
                        if (verdictBox) {
                            verdictBox.textContent = '❌ Chưa đúng rồi! Nghi phạm này có bằng chứng ngoại phạm hợp lệ. Hãy đọc kỹ lại 4 vật chứng hiện trường nhé!';
                        }
                    }
                });
                suspectsList.appendChild(btn);
            });
        }
    }

    document.querySelectorAll('[data-conan-case]').forEach(tab => {
        tab.addEventListener('click', () => {
            document.querySelectorAll('[data-conan-case]').forEach(t => t.classList.remove('is-active'));
            tab.classList.add('is-active');
            renderCase(Number(tab.getAttribute('data-conan-case') || 0));
        });
    });
    renderCase(0);

    // 2. Agasa Interactive 60fps Gadget Simulator Canvas
    const GADGETS = {
        bowtie: {
            name: '🎀 Nơ Thay Đổi Giọng Nói (Tần Số 59)',
            desc: 'Quay núm điều chỉnh tần số âm thanh phía sau chiếc nơ đỏ để giả giọng bất kỳ ai — nổi tiếng nhất là tần số 59 của “Thám tử ngủ gật” Mori Kogoro.',
            stats: ['Tần số chuẩn: Số 59 (Mori Kogoro)', 'Dải điều biến: Giọng nam trầm → Giọng nữ cao']
        },
        watch: {
            name: '⌚ Đồng Hồ Bắn Kim Gây Mê Ngắm Laser',
            desc: 'Bấm bật nắp kính ngắm quang học trên mặt đồng hồ và phóng kim gây mê tức thì (chỉ có sẵn 1 mũi kim duy nhất mỗi lần nạp!). Rê chuột trên màn hình để ngắm mục tiêu.',
            stats: ['Cơ chế: Ngắm tâm chữ thập quang học', 'Đạn: 1 kim gây mê ngủ ngay trong 3 giây']
        },
        glasses: {
            name: '👓 Mắt Kính Định Vị Tội Phạm 20km',
            desc: 'Ăng-ten thu sóng gắn ở gọng kính bên trái kết nối huy hiệu thám tử nhí và miếng dán phát tín hiệu trong bán kính 20 km quanh Phố Beika.',
            stats: ['Bán kính dò: 20 km', 'Tích hợp: Zoom quang học + Tai nghe siêu nhỏ']
        },
        shoes: {
            name: '👟 Giày Tăng Lực Đá Bóng Xung Điện',
            desc: 'Kích thích huyệt đạo bàn chân bằng từ trường và dòng điện để tung cú sút sấm sét hạ gục tội phạm từ khoảng cách hàng chục mét.',
            stats: ['Công suất xung điện: Cực đại', 'Kết hợp cùng: Đai lưng tạo bóng cao su']
        },
        skate: {
            name: '🛹 Ván Trượt Động Cơ Năng Lượng Mặt Trời',
            desc: 'Động cơ phản lực mini chạy bằng pin mặt trời kèm ắc-quy dự phòng 30 phút giúp Conan rượt đuổi tội phạm trên cao tốc Tokyo.',
            stats: ['Tốc độ tối đa: 80 km/h', 'Pin dự phòng: 30 phút sau khi mặt trời lặn']
        }
    };

    const canvas = document.getElementById('agasaCanvas');
    const ctx = canvas ? canvas.getContext('2d') : null;
    let activeGadget = 'bowtie';
    let pulseBoost = 1;
    let pointerX = 320;
    let pointerY = 145;
    let tick = 0;

    function selectGadget(key) {
        activeGadget = GADGETS[key] ? key : 'bowtie';
        const info = GADGETS[activeGadget];
        const nameEl = document.getElementById('agasaGadgetName');
        const descG = document.getElementById('agasaGadgetDesc');
        const statsEl = document.getElementById('agasaGadgetStats');
        if (nameEl) nameEl.textContent = info.name;
        if (descG) descG.textContent = info.desc;
        if (statsEl) {
            statsEl.textContent = '';
            info.stats.forEach(s => {
                const sp = document.createElement('span');
                sp.className = 'cls-stat-pill';
                sp.textContent = s;
                statsEl.appendChild(sp);
            });
        }
        pulseBoost = 2.4;
    }

    document.querySelectorAll('[data-agasa-gadget]').forEach(btn => {
        btn.addEventListener('click', () => {
            document.querySelectorAll('[data-agasa-gadget]').forEach(b => b.classList.remove('is-active'));
            btn.classList.add('is-active');
            selectGadget(btn.getAttribute('data-agasa-gadget') || 'bowtie');
        });
    });

    document.getElementById('agasaFireBtn')?.addEventListener('click', () => {
        pulseBoost = 3.2;
    });

    if (canvas && ctx) {
        canvas.addEventListener('mousemove', e => {
            const rect = canvas.getBoundingClientRect();
            pointerX = ((e.clientX - rect.left) / rect.width) * canvas.width;
            pointerY = ((e.clientY - rect.top) / rect.height) * canvas.height;
        });
        canvas.addEventListener('click', () => {
            pulseBoost = 3.5;
        });

        function drawFrame() {
            tick += 0.05;
            pulseBoost = Math.max(1, pulseBoost * 0.96);
            const w = canvas.width;
            const h = canvas.height;

            // Bright crisp white-rose laboratory grid background
            ctx.fillStyle = '#fff8f8';
            ctx.fillRect(0, 0, w, h);

            ctx.strokeStyle = 'rgba(201, 33, 39, 0.09)';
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

            if (activeGadget === 'bowtie') {
                // Multi-wave crimson & gold voice modulator
                for (let layer = 0; layer < 3; layer++) {
                    ctx.beginPath();
                    ctx.strokeStyle = layer === 0 ? '#c92127' : (layer === 1 ? '#f43f5e' : '#f59e0b');
                    ctx.lineWidth = 3 - layer * 0.6;
                    for (let x = 0; x <= w; x += 4) {
                        const env = Math.sin((x / w) * Math.PI);
                        const y = h / 2 + Math.sin(x * 0.032 + tick * (2.2 + layer) + layer) * 44 * env * pulseBoost;
                        if (x === 0) ctx.moveTo(x, y);
                        else ctx.lineTo(x, y);
                    }
                    ctx.stroke();
                }
                ctx.fillStyle = '#991b1b';
                ctx.font = '700 13px "Be Vietnam Pro", sans-serif';
                ctx.fillText('CHẾ ĐỘ SÓNG ÂM: TẦN SỐ 59 — GIỌNG MORI KOGORO', 18, 28);
            } else if (activeGadget === 'watch') {
                // Optical green/crimson detective targeting crosshair
                const cx = pointerX;
                const cy = pointerY;
                ctx.strokeStyle = '#16a34a';
                ctx.lineWidth = 2;
                [36, 72, 108].forEach(r => {
                    ctx.beginPath();
                    ctx.arc(cx, cy, r * (pulseBoost > 1.5 ? 0.92 : 1), 0, Math.PI * 2);
                    ctx.stroke();
                });
                ctx.strokeStyle = '#c92127';
                ctx.beginPath();
                ctx.moveTo(0, cy);
                ctx.lineTo(w, cy);
                ctx.moveTo(cx, 0);
                ctx.lineTo(cx, h);
                ctx.stroke();
                ctx.fillStyle = '#c92127';
                ctx.beginPath();
                ctx.arc(cx, cy, 5 * pulseBoost, 0, Math.PI * 2);
                ctx.fill();
                ctx.fillStyle = '#15803d';
                ctx.font = '700 13px "Be Vietnam Pro", sans-serif';
                ctx.fillText('KÍNH NGẮM QUANG HỌC — BẤM CHUỘT ĐỂ PHÓNG KIM GÂY MÊ', 18, 28);
            } else if (activeGadget === 'glasses') {
                // Beika City 20km Radar Sweep
                const cx = w / 2;
                const cy = h / 2 + 8;
                ctx.strokeStyle = 'rgba(201, 33, 39, 0.32)';
                ctx.lineWidth = 1.6;
                [38, 76, 114].forEach(r => {
                    ctx.beginPath();
                    ctx.arc(cx, cy, r, 0, Math.PI * 2);
                    ctx.stroke();
                });
                const ang = tick * 1.4;
                ctx.fillStyle = 'rgba(201, 33, 39, 0.16)';
                ctx.beginPath();
                ctx.moveTo(cx, cy);
                ctx.arc(cx, cy, 114, ang, ang + 0.65);
                ctx.closePath();
                ctx.fill();

                const tx = cx + Math.cos(tick * 0.4) * 68;
                const ty = cy + Math.sin(tick * 0.4) * 48;
                ctx.fillStyle = '#c92127';
                ctx.beginPath();
                ctx.arc(tx, ty, 6 + Math.sin(tick * 5) * 2, 0, Math.PI * 2);
                ctx.fill();
                ctx.fillStyle = '#991b1b';
                ctx.font = '700 13px "Be Vietnam Pro", sans-serif';
                ctx.fillText('ĐỊNH VỊ PHỐ BEIKA: PHÁT HIỆN MỤC TIÊU CÁCH 1.4 KM', 18, 28);
            } else if (activeGadget === 'shoes') {
                // Lightning soccer strike arcs
                const cx = w / 2;
                const cy = h / 2;
                ctx.fillStyle = '#c92127';
                ctx.beginPath();
                ctx.arc(cx, cy, 28 * Math.min(1.5, pulseBoost), 0, Math.PI * 2);
                ctx.fill();
                for (let i = 0; i < 8; i++) {
                    const a = (i / 8) * Math.PI * 2 + tick;
                    ctx.strokeStyle = i % 2 === 0 ? '#c92127' : '#f59e0b';
                    ctx.lineWidth = 2.4;
                    ctx.beginPath();
                    ctx.moveTo(cx, cy);
                    const midX = cx + Math.cos(a + 0.2) * 58 * pulseBoost;
                    const midY = cy + Math.sin(a + 0.2) * 58 * pulseBoost;
                    ctx.lineTo(midX, midY);
                    ctx.lineTo(cx + Math.cos(a) * 112 * pulseBoost, cy + Math.sin(a) * 112 * pulseBoost);
                    ctx.stroke();
                }
                ctx.fillStyle = '#991b1b';
                ctx.font = '700 13px "Be Vietnam Pro", sans-serif';
                ctx.fillText('XUNG ĐIỆN HUYỆT ĐẠO: CÔNG SUẤT SÚT CỰC ĐẠI 100%', 18, 28);
            } else {
                // Solar Turbo Skateboard speed streaks
                for (let i = 0; i < 18; i++) {
                    const y = 44 + (i * 13) % (h - 56);
                    const x = ((tick * 240 * pulseBoost + i * 97) % (w + 160)) - 160;
                    ctx.strokeStyle = i % 3 === 0 ? '#f59e0b' : '#c92127';
                    ctx.lineWidth = 2.5;
                    ctx.beginPath();
                    ctx.moveTo(x, y);
                    ctx.lineTo(x + 85 * pulseBoost, y);
                    ctx.stroke();
                }
                ctx.fillStyle = '#991b1b';
                ctx.font = '700 13px "Be Vietnam Pro", sans-serif';
                ctx.fillText('ĐỘNG CƠ PIN MẶT TRỜI TURBO: ' + Math.round(62 * Math.min(1.4, pulseBoost)) + ' KM/H', 18, 28);
            }

            requestAnimationFrame(drawFrame);
        }
        requestAnimationFrame(drawFrame);
    }

    // 3. Faction filter + Cart buttons
    document.querySelectorAll('[data-conan-faction]').forEach(tab => {
        tab.addEventListener('click', () => {
            document.querySelectorAll('[data-conan-faction]').forEach(t => t.classList.remove('is-active'));
            tab.classList.add('is-active');
            const f = tab.getAttribute('data-conan-faction') || 'all';
            document.querySelectorAll('#conanCharGrid .cls-char-card').forEach(card => {
                card.hidden = (f !== 'all' && card.getAttribute('data-faction') !== f);
            });
        });
    });

    document.querySelectorAll('[data-cls-open-drawer]').forEach(btn => {
        btn.addEventListener('click', () => window.SachHayAnimeHud?.openDrawer());
    });
    document.querySelectorAll('[data-cls-buy]').forEach(btn => {
        btn.addEventListener('click', () => window.SachHayAnimeHud?.addToCart(btn.getAttribute('data-cls-buy'), btn));
    });
})();
