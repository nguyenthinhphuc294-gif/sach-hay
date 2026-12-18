/* ==========================================================================
   ĐẤU TRƯỜNG TUYỂN CHỌN CHIẾN BINH — 8 ANIME FIGHTERS, 3 FORMS & STAGE SELECT
   ========================================================================== */
(function () {
    'use strict';

    const FIGHTERS = [
        {
            id: 'ichigo',
            shortName: 'Ichigo',
            name: 'KUROSAKI ICHIGO',
            role: 'THẦN CHẾT THAY THẾ · BLEACH',
            accent: '#ef4444',
            bookId: 'book-81',
            worldUrl: '/manga/kiem-khi-cuc-y',
            thumb: '/anime-lab/realms/soul-reaper.webp',
            quote: '"Nếu định mệnh là cối xay nghiền nát mọi thứ, ta sẽ là lưỡi kiếm chém vỡ cả bánh răng định mệnh."',
            forms: [
                {
                    label: 'Tử Bá Trang Shikai',
                    img: '/anime-lab/realms/soul-reaper.webp',
                    ability: 'Nguyệt Nha Thiên Xung (Getsuga Tenshō)',
                    desc: 'Nén Linh Áp mật độ cực cao vào mũi đại đao Trảm Nguyệt rồi chém văng luồng năng lượng xé toạc không trung.',
                    stats: [91, 88, 94],
                },
                {
                    label: 'Thiên Tỏa Trảm Nguyệt Bankai',
                    img: '/anime-lab/realms/soul-reaper.webp',
                    ability: 'Hắc Nguyệt Thiên Xung Tốc Độ Thần Tốc',
                    desc: 'Nén toàn bộ sức mạnh Bankai vào thanh hắc đao mảnh khảnh, đẩy tốc độ Thuấn Bộ vượt ngưỡng phản xạ của Đội Trưởng.',
                    stats: [97, 99, 98],
                },
                {
                    label: 'Hư Hóa Vô Nguyệt',
                    img: '/anime-lab/realms/soul-reaper.webp',
                    ability: 'Vô Nguyệt (Mugetsu) · Hắc Diệm Tuyệt Đối',
                    desc: 'Hóa thân thành chính Trảm Nguyệt, buông một nhát chém đêm đen nuốt chửng cả bầu trời Huêco Mundo.',
                    stats: [100, 98, 100],
                },
            ],
        },
        {
            id: 'naruto',
            shortName: 'Naruto',
            name: 'UZUMAKI NARUTO',
            role: 'ANH HÙNG LÀNG LÁ · NARUTO SHIPPUDEN',
            accent: '#ff7a2f',
            bookId: 'book-75',
            worldUrl: '/manga/naruto',
            thumb: '/anime-lab/naruto/2.webp',
            quote: '"Ta không bao giờ rút lại lời đã nói — đó chính là Nhẫn Đạo của ta!"',
            forms: [
                {
                    label: 'Trạng Thái Cơ Bản',
                    img: '/anime-lab/naruto/1.webp',
                    ability: 'Đa Trọng Ảnh Phân Thân & Rasengan',
                    desc: 'Triệu hồi hàng ngàn phân thân thực thể kết hợp quả cầu Chakra xoáy cao tốc nghiền nát phòng tuyến.',
                    stats: [88, 86, 93],
                },
                {
                    label: 'Kết Ấn Tụ Tiên Khí',
                    img: '/anime-lab/naruto/3.webp',
                    ability: 'Đồng Bộ Tiên Khí Núi Myōboku',
                    desc: 'Hòa làm một với thiên nhiên, cảm nhận toàn bộ luồng Chakra trên chiến trường và cường hóa thể thuật gấp bội.',
                    stats: [93, 92, 97],
                },
                {
                    label: 'Tiên Nhân Thuật Hoàn Hảo',
                    img: '/anime-lab/naruto/2.webp',
                    ability: 'Tiên Pháp: Phong Độn Rasenshuriken',
                    desc: 'Phi tiêu lốc xoáy Chakra cắt đứt kinh mạch ở cấp độ tế bào, uy lực san phẳng cả Lục Đạo Pain.',
                    stats: [99, 96, 100],
                },
            ],
        },
        {
            id: 'eren',
            shortName: 'Eren',
            name: 'EREN YEAGER',
            role: 'KẺ NẮM GIỮ THỦY TỔ · ĐẠI CHIẾN TITAN',
            accent: '#dc2626',
            bookId: 'book-78',
            worldUrl: '/manga/shingeki',
            thumb: '/anime-lab/shingeki/images/chars/eren.webp',
            quote: '"Thắng thì sống, thua thì chết. Không cầm vũ khí chiến đấu thì đừng mơ tới hai chữ tự do."',
            forms: [
                {
                    label: 'Chiến Binh Khóa 104',
                    img: '/anime-lab/shingeki/images/chars/eren.webp',
                    ability: 'Không Chiến Song Kiếm ODM',
                    desc: 'Lao thẳng vào vùng tử địa với ý chí quyết tử không lùi bước trước bầy Titan khổng lồ.',
                    stats: [84, 87, 89],
                },
                {
                    label: 'Titan Tiến Công & Búa Chiến',
                    img: '/anime-lab/shingeki/images/ArmoredTitan.webp',
                    ability: 'Thiết Quyền Cứng Hóa Xuyên Giáp',
                    desc: 'Bọc kết tinh siêu cứng quanh nắm đấm kết hợp gai nhọn Búa Chiến đấm vỡ mọi lớp giáp Titan.',
                    stats: [97, 89, 96],
                },
                {
                    label: 'Thủy Tổ · Chấn Động Địa Cầu',
                    img: '/anime-lab/shingeki/images/scenes/rumbling.webp',
                    ability: 'Hiệu Triệu Triệu Cự Nhân Trong Tường',
                    desc: 'Đánh thức hàng triệu Titan Đại Hình 60m san bằng mọi pháo đài bên kia đại dương.',
                    stats: [100, 85, 100],
                },
            ],
        },
        {
            id: 'luffy',
            shortName: 'Luffy',
            name: 'MONKEY D. LUFFY',
            role: 'TỨ HOÀNG MŨ RƠM · ONE PIECE',
            accent: '#f59e0b',
            bookId: 'book-04',
            worldUrl: '/manga/one-piece#grand%20line',
            thumb: '/onepiece/img/about.webp',
            quote: '"Vua Hải Tặc không phải kẻ thống trị biển cả, mà là người tự do nhất trên đại dương này!"',
            forms: [
                {
                    label: 'Thuyền Trưởng Mũ Rơm',
                    img: '/onepiece/img/about.webp',
                    ability: 'Gomu Gomu no Red Roc',
                    desc: 'Nắm đấm cao su rực lửa Haki Vũ Trang cấp cao giáng thẳng xuống mặt đất như thiên thạch.',
                    stats: [92, 91, 95],
                },
                {
                    label: 'Bá Vương Haki Thức Tỉnh',
                    img: '/onepiece/panels/panel-op-1.webp',
                    ability: 'Phủ Haki Bá Vương Hắc Lôi',
                    desc: 'Quấn tia chớp đen Haki Bá Vương quanh đòn đánh, công phá từ bên trong không cần chạm mục tiêu.',
                    stats: [97, 95, 99],
                },
                {
                    label: 'Gear 5 · Chiến Binh Giải Phóng',
                    img: '/onepiece/panels/panel-op-3.webp',
                    ability: 'Bajrang Gun · Nhịp Trống Tự Do',
                    desc: 'Biến mọi vật chất xung quanh thành đàn hồi tự do theo trí tưởng tượng vô hạn của Thần Mặt Trời Nika.',
                    stats: [100, 99, 100],
                },
            ],
        },
        {
            id: 'gojo',
            shortName: 'Gojo',
            name: 'SATORU GOJO',
            role: 'CHÚ THUẬT SƯ ĐẶC CẤP · CHÚ THUẬT HỒI CHIẾN',
            accent: '#38bdf8',
            bookId: 'book-77',
            worldUrl: '/manga/vo-luong-khong-xu',
            thumb: '/anime-lab/realms/gojo-domain.webp',
            quote: '"Thiên thượng thiên hạ, duy ngã độc tôn."',
            forms: [
                {
                    label: 'Vô Hạ Hạn Tuyệt Đối',
                    img: '/anime-lab/realms/gojo-domain.webp',
                    ability: 'Thuật Thức Vô Hạ Hạn (Infinity)',
                    desc: 'Chia nhỏ không gian vô hạn lần khiến mọi đòn tấn công dừng lại vĩnh viễn trước khi chạm tới Gojo.',
                    stats: [95, 97, 99],
                },
                {
                    label: 'Thuận Chuyển Thương & Hách',
                    img: '/anime-lab/realms/gojo-domain.webp',
                    ability: 'Hư Thức: Tử (Hollow Purple)',
                    desc: 'Va chạm giữa lực hút tuyệt đối (Thương) và lực đẩy tuyệt đối (Hách) xóa sổ mọi vật chất trên đường bay.',
                    stats: [100, 98, 100],
                },
                {
                    label: 'Lãnh Địa Vô Lượng Không Xứ',
                    img: '/anime-lab/realms/gojo-domain.webp',
                    ability: 'Bành Trướng Lãnh Địa: Vô Lượng Không Xứ',
                    desc: 'Tràn ngập tri giác đối thủ bằng lượng thông tin vô tận khiến kẻ địch tê liệt hoàn toàn trong khoảnh khắc.',
                    stats: [100, 100, 100],
                },
            ],
        },
        {
            id: 'zoro',
            shortName: 'Zoro',
            name: 'RORONOA ZORO',
            role: 'KIẾM HÀO TAM KIẾM PHÁI · ONE PIECE',
            accent: '#10b981',
            bookId: 'book-263',
            worldUrl: '/manga/kiem-khi-cuc-y',
            thumb: '/onepiece/img/swordman.jpeg',
            quote: '"Vết thương sau lưng là nỗi sỉ nhục lớn nhất của một kiếm sĩ."',
            forms: [
                {
                    label: 'Tam Kiếm Phái Luyện Ngục',
                    img: '/onepiece/img/swordman.jpeg',
                    ability: 'Tam Thiên Thế Giới (Sanzen Sekai)',
                    desc: 'Xoay hai thanh bảo kiếm như chong chóng lốc xoáy rồi tung nhát chém chí mạng xuyên thủng thép.',
                    stats: [94, 91, 93],
                },
                {
                    label: 'Thuần Phục Yêu Đao Enma',
                    img: '/onepiece/panels/panel-op-2.webp',
                    ability: 'Diêm Vương Tam Đao Lưu',
                    desc: 'Giải phóng toàn bộ Haki cho thanh kiếm Enma của Oden hấp thụ, bốc hỏa khí xanh lục rực cháy.',
                    stats: [98, 93, 97],
                },
                {
                    label: 'Vua Địa Ngục · Quỷ Khí Asura',
                    img: '/onepiece/img/swordman.jpeg',
                    ability: 'Cửu Kiếm Phái Asura: Vong Giả Chi Hý',
                    desc: 'Hóa hiện ảo ảnh ba đầu sáu tay phủ Haki Bá Vương để lại vết sẹo vĩnh viễn trên Tứ Hoàng Kaido.',
                    stats: [99, 95, 99],
                },
            ],
        },
        {
            id: 'levi',
            shortName: 'Levi',
            name: 'LEVI ACKERMAN',
            role: 'ĐỘI TRƯỞNG ĐẶC NHIỆM · TRINH SÁT ĐOÀN',
            accent: '#22c55e',
            bookId: 'book-78',
            worldUrl: '/manga/shingeki#soldiers',
            thumb: '/anime-lab/shingeki/images/chars/levi.webp',
            quote: '"Bỏ cuộc đi và xuống địa ngục mà mơ tiếp — ta sẽ kết thúc trận chiến này ngay tại đây."',
            forms: [
                {
                    label: 'Đội Trưởng Trinh Sát',
                    img: '/anime-lab/shingeki/images/chars/levi.webp',
                    ability: 'Vũ Điệu Song Kiếm Tốc Độ Âm Thanh',
                    desc: 'Cầm kiếm ngược tay xoay tròn dọc thân Titan như lưỡi cưa lốc xoáy cắt nát mục tiêu trong chớp mắt.',
                    stats: [96, 100, 95],
                },
                {
                    label: 'Huyết Thống Ackerman Thức Tỉnh',
                    img: '/anime-lab/shingeki/images/scenes/survey-corps.webp',
                    ability: 'Trảm Sát Titan Quái Thú',
                    desc: 'Kế thừa kinh nghiệm chiến đấu tích lũy qua nhiều thế hệ Ackerman trong một cơ thể con người.',
                    stats: [98, 100, 97],
                },
                {
                    label: 'Thương Sét Quyết Tử',
                    img: '/anime-lab/shingeki/images/scenes/final.webp',
                    ability: 'Lôi Thương Phá Giáp Cận Chiến',
                    desc: 'Bất chấp thương tích đầy mình vẫn lao xuyên khói lửa găm Thương Sét kết liễu trận chiến cuối cùng.',
                    stats: [99, 98, 99],
                },
            ],
        },
        {
            id: 'mikasa',
            shortName: 'Mikasa',
            name: 'MIKASA ACKERMAN',
            role: 'TINH NHUỆ NHÂN LOẠI · ĐẠI CHIẾN TITAN',
            accent: '#e11d48',
            bookId: 'book-78',
            worldUrl: '/manga/shingeki#soldiers',
            thumb: '/anime-lab/shingeki/images/chars/mikasa.webp',
            quote: '"Thế giới này tàn nhẫn lắm... nhưng đồng thời cũng rất đỗi tươi đẹp."',
            forms: [
                {
                    label: 'Khăn Choàng Đỏ Shiganshina',
                    img: '/anime-lab/shingeki/images/chars/mikasa.webp',
                    ability: 'Đột Kích Không Chiến Chính Xác',
                    desc: 'Sức mạnh cơ bắp vượt giới hạn nhân loại kết hợp kỹ năng điều khiển cáp neo tuyệt đối chính xác.',
                    stats: [94, 97, 92],
                },
                {
                    label: 'Trang Bị Lôi Thương Marley',
                    img: '/anime-lab/shingeki/images/scenes/wall-breach.webp',
                    ability: 'Song Lôi Thương Liên Hoàn',
                    desc: 'Mang cùng lúc tám quả Thương Sét trên hai cánh tay, oanh tạc Titan Búa Chiến giữa bầu trời đêm Liberio.',
                    stats: [97, 96, 95],
                },
                {
                    label: 'Đôi Cánh Tự Do Cuối Cùng',
                    img: '/anime-lab/shingeki/images/scenes/final.webp',
                    ability: 'Nhát Chém Chấm Dứt Lời Nguyền',
                    desc: 'Vượt qua bi kịch lớn nhất cuộc đời để giải thoát nhân loại khỏi vòng lặp thù hận hai ngàn năm.',
                    stats: [98, 99, 98],
                },
            ],
        },
    ];

    const STAGES = [
        {
            title: 'Đồi Song Cực · Thi Hồn Giới',
            series: 'BLEACH · SOUL SOCIETY',
            img: '/anime-lab/realms/soul-reaper.webp',
            url: '/manga/kiem-khi-cuc-y',
            desc: 'Pháp trường cổ xưa ngập tràn Linh Tử dưới ánh trăng khuyết nơi Hắc Nguyệt Trảm Kích khai mở.',
        },
        {
            title: 'Đỉnh Núi Thiêng Myōboku',
            series: 'NARUTO · TIÊN NHÂN THUẬT',
            img: '/anime-lab/naruto/2.webp',
            url: '/manga/naruto',
            desc: 'Thánh địa sấm chớp và năng lượng tự nhiên nơi Naruto thức tỉnh Tiên Nhân Thuật hoàn chỉnh.',
        },
        {
            title: 'Quận Shiganshina & Tường Maria',
            series: 'ĐẠI CHIẾN TITAN · SHINGEKI',
            img: '/anime-lab/shingeki/images/scenes/rumbling.webp',
            url: '/manga/shingeki',
            desc: 'Tuyến đầu đẫm máu của Trinh Sát Đoàn đối mặt Titan Đại Hình 60m và Chấn Động Địa Cầu.',
        },
        {
            title: 'Đại Hải Trình Grand Line',
            series: 'ONE PIECE · THẾ GIỚI MỚI',
            img: '/onepiece/img/about.webp',
            url: '/manga/one-piece#grand%20line',
            desc: 'Vùng biển dữ dội nơi Băng Hải Tặc Mũ Rơm căng buồm chinh phục kho báu One Piece.',
        },
        {
            title: 'Lãnh Địa Vô Lượng Không Xứ',
            series: 'CHÚ THUẬT HỒI CHIẾN · GOJO',
            img: '/anime-lab/realms/gojo-domain.webp',
            url: '/manga/vo-luong-khong-xu',
            desc: 'Không gian vũ trụ vô cực nơi Lục Nhãn và Hư Thức Tử chi phối toàn bộ quy luật vật lý.',
        },
    ];

    let activeFighterIdx = 0;
    let activeFormIdx = 0;
    let activeStageIdx = 0;

    const elClass = document.getElementById('arenaClassTag');
    const elName = document.getElementById('arenaCharName');
    const elQuote = document.getElementById('arenaCharQuote');
    const elFormBadge = document.getElementById('arenaFormBadge');
    const elAbTitle = document.getElementById('arenaAbilityTitle');
    const elAbDesc = document.getElementById('arenaAbilityDesc');
    const elImg = document.getElementById('arenaFighterImg');
    const elCostumeGrid = document.getElementById('arenaCostumeGrid');
    const elCostumeLabel = document.getElementById('arenaCostumeLabel');
    const elRoster = document.getElementById('arenaRoster');
    const elMarquee = document.getElementById('arenaMarquee');
    const elWorldLink = document.getElementById('arenaWorldLink');
    const elQuickBuy = document.getElementById('arenaQuickBuyBtn');

    const barAtk = document.getElementById('barAtk'), valAtk = document.getElementById('valAtk');
    const barSpd = document.getElementById('barSpd'), valSpd = document.getElementById('valSpd');
    const barSp = document.getElementById('barSp'), valSp = document.getElementById('valSp');

    const overlay = document.getElementById('arenaMapOverlay');
    const mapSlider = document.getElementById('arenaMapSlider');
    const mapSeriesTag = document.getElementById('mapSeriesTag');
    const mapTitle = document.getElementById('mapTitle');
    const mapDesc = document.getElementById('mapDesc');
    const mapEnterBtn = document.getElementById('mapEnterBtn');
    const mapBuyBtn = document.getElementById('mapBuyBookBtn');

    function renderCostumes(fighter) {
        if (!elCostumeGrid) return;
        elCostumeGrid.textContent = '';
        fighter.forms.forEach((f, idx) => {
            const btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'arena-costume-slot' + (idx === activeFormIdx ? ' is-active' : '');
            const img = document.createElement('img');
            img.src = f.img;
            img.alt = f.label;
            const num = document.createElement('span');
            num.textContent = '0' + (idx + 1);
            btn.append(img, num);
            btn.addEventListener('click', () => {
                activeFormIdx = idx;
                updateFighterUI(true);
            });
            elCostumeGrid.appendChild(btn);
        });
    }

    function updateFighterUI(animateOnlyForm) {
        const fighter = FIGHTERS[activeFighterIdx];
        const form = fighter.forms[activeFormIdx] || fighter.forms[0];

        document.body.style.setProperty('--fighter-accent', fighter.accent);
        if (elClass) elClass.textContent = fighter.role;
        if (elName) elName.textContent = fighter.name;
        if (elQuote) elQuote.textContent = fighter.quote;
        if (elFormBadge) elFormBadge.textContent = 'HÌNH THÁI 0' + (activeFormIdx + 1);
        if (elAbTitle) elAbTitle.textContent = form.ability;
        if (elAbDesc) elAbDesc.textContent = form.desc;
        if (elCostumeLabel) elCostumeLabel.textContent = form.label;
        if (elWorldLink) elWorldLink.href = fighter.worldUrl;
        if (elMarquee) {
            const text = `${fighter.name} // ${form.label.toUpperCase()} // ${form.ability.toUpperCase()} // `;
            elMarquee.textContent = text + text + text;
        }

        if (elImg) {
            elImg.src = form.img;
            elImg.alt = fighter.name + ' - ' + form.label;
            if (typeof gsap !== 'undefined') {
                gsap.fromTo(elImg,
                    { opacity: 0.25, scale: 0.93, y: animateOnlyForm ? 8 : 22 },
                    { opacity: 1, scale: 1, y: 0, duration: 0.42, ease: 'power3.out' }
                );
            }
        }

        const [atk, spd, sp] = form.stats;
        if (barAtk) barAtk.style.width = atk + '%';
        if (valAtk) valAtk.textContent = String(atk);
        if (barSpd) barSpd.style.width = spd + '%';
        if (valSpd) valSpd.textContent = String(spd);
        if (barSp) barSp.style.width = sp + '%';
        if (valSp) valSp.textContent = String(sp);

        renderCostumes(fighter);

        document.querySelectorAll('.arena-slot-btn[data-fidx]').forEach(btn => {
            btn.classList.toggle('is-active', Number(btn.getAttribute('data-fidx')) === activeFighterIdx);
        });
    }

    function buildRoster() {
        if (!elRoster) return;
        elRoster.textContent = '';
        FIGHTERS.forEach((f, idx) => {
            const li = document.createElement('li');
            const btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'arena-slot-btn' + (idx === activeFighterIdx ? ' is-active' : '');
            btn.setAttribute('data-fidx', String(idx));

            const img = document.createElement('img');
            img.src = f.thumb;
            img.alt = f.name;
            const span = document.createElement('span');
            span.className = 'arena-slot-name';
            span.textContent = f.shortName;

            btn.append(img, span);
            btn.addEventListener('click', () => {
                activeFighterIdx = idx;
                activeFormIdx = 0;
                updateFighterUI(false);
            });
            li.appendChild(btn);
            elRoster.appendChild(li);
        });

        // Random character [?] slot (just like Edge-J Bleach selector!)
        const rndLi = document.createElement('li');
        const rndBtn = document.createElement('button');
        rndBtn.type = 'button';
        rndBtn.className = 'arena-slot-btn arena-slot-random';
        rndBtn.title = 'Chọn chiến binh ngẫu nhiên';
        rndBtn.textContent = '?';
        rndBtn.addEventListener('click', () => {
            let next = Math.floor(Math.random() * FIGHTERS.length);
            if (next === activeFighterIdx) next = (next + 1) % FIGHTERS.length;
            activeFighterIdx = next;
            activeFormIdx = Math.floor(Math.random() * 3);
            updateFighterUI(false);
        });
        rndLi.appendChild(rndBtn);
        elRoster.appendChild(rndLi);
    }

    function renderStages() {
        if (!mapSlider) return;
        mapSlider.textContent = '';
        STAGES.forEach((st, idx) => {
            const card = document.createElement('button');
            card.type = 'button';
            card.className = 'arena-map-card' + (idx === activeStageIdx ? ' is-active' : '');
            const img = document.createElement('img');
            img.src = st.img;
            img.alt = st.title;
            const lbl = document.createElement('div');
            lbl.className = 'arena-map-card-label';
            const s1 = document.createElement('strong');
            s1.textContent = st.title;
            const s2 = document.createElement('small');
            s2.textContent = st.series;
            lbl.append(s1, s2);
            card.append(img, lbl);
            card.addEventListener('click', () => {
                activeStageIdx = idx;
                updateStageDetail();
                renderStages();
            });
            mapSlider.appendChild(card);
        });
        updateStageDetail();
    }

    function updateStageDetail() {
        const st = STAGES[activeStageIdx] || STAGES[0];
        if (mapSeriesTag) mapSeriesTag.textContent = st.series;
        if (mapTitle) mapTitle.textContent = st.title;
        if (mapDesc) mapDesc.textContent = st.desc;
        if (mapEnterBtn) mapEnterBtn.href = st.url;
    }

    function openStageOverlay(open) {
        if (!overlay) return;
        if (open) {
            const fUrl = FIGHTERS[activeFighterIdx]?.worldUrl;
            const matchIdx = STAGES.findIndex(s => s.url === fUrl);
            if (matchIdx >= 0) activeStageIdx = matchIdx;
            renderStages();
        }
        overlay.hidden = !open;
    }

    document.getElementById('arenaSelectStageBtn')?.addEventListener('click', () => openStageOverlay(true));
    document.getElementById('arenaMapBackBtn')?.addEventListener('click', () => openStageOverlay(false));

    function buyCurrentFighterBook(btn) {
        const f = FIGHTERS[activeFighterIdx];
        if (window.SachHayAnimeHud && f?.bookId) {
            window.SachHayAnimeHud.addToCart(f.bookId, btn);
        }
    }
    elQuickBuy?.addEventListener('click', () => buyCurrentFighterBook(elQuickBuy));
    mapBuyBtn?.addEventListener('click', () => buyCurrentFighterBook(mapBuyBtn));

    // Keyboard Fighting-Game Controls (ArrowLeft/Right, 1/2/3, Enter, Escape)
    document.addEventListener('keydown', e => {
        if (e.target instanceof HTMLInputElement || e.target instanceof HTMLTextAreaElement) return;
        const mapOpen = overlay && !overlay.hidden;
        if (e.key === 'Escape' && mapOpen) {
            openStageOverlay(false);
            return;
        }
        if (mapOpen) {
            if (e.key === 'ArrowRight') {
                activeStageIdx = (activeStageIdx + 1) % STAGES.length;
                renderStages();
            } else if (e.key === 'ArrowLeft') {
                activeStageIdx = (activeStageIdx - 1 + STAGES.length) % STAGES.length;
                renderStages();
            } else if (e.key === 'Enter' && mapEnterBtn) {
                window.location.href = mapEnterBtn.href;
            }
            return;
        }
        if (e.key === 'ArrowRight') {
            activeFighterIdx = (activeFighterIdx + 1) % FIGHTERS.length;
            activeFormIdx = 0;
            updateFighterUI(false);
        } else if (e.key === 'ArrowLeft') {
            activeFighterIdx = (activeFighterIdx - 1 + FIGHTERS.length) % FIGHTERS.length;
            activeFormIdx = 0;
            updateFighterUI(false);
        } else if (e.key === '1' || e.key === '2' || e.key === '3') {
            activeFormIdx = Number(e.key) - 1;
            updateFighterUI(true);
        } else if (e.key === 'Enter') {
            openStageOverlay(true);
        }
    });

    buildRoster();
    updateFighterUI(false);
})();
