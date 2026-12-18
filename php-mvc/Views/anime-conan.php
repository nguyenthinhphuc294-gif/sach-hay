<?php
$hudBooks = $animeHudPayload['books'] ?? [];
?>
<main class="cls-wrap">
    <section class="cls-hero">
        <div>
            <span class="cls-kicker">🔍 HỒ SƠ TUYỆT MẬT PHỐ BEIKA · GOSHO AOYAMA</span>
            <h1>Thám Tử Lừng Danh Conan</h1>
            <p>“Sự thật luôn chỉ có một!” — Bước vào văn phòng thám tử Mori, thu thập vật chứng phá giải 3 vụ án phòng kín hóc búa, vận hành 5 bảo bối của Tiến sĩ Agasa trên màn hình radar trực tiếp và sưu tầm trọn bộ truyện Conan NXB Kim Đồng.</p>
            <div class="cls-hero-pills">
                <a href="#pha-an" class="cls-btn-primary">🎯 Phá Án Phòng Kín Ngay</a>
                <a href="#bao-boi-agasa" class="cls-btn-ghost">⌚ Thử Bảo Bối Tiến Sĩ Agasa</a>
                <button type="button" class="cls-btn-ghost" data-cls-open-drawer>📚 Tủ Truyện Conan NXB</button>
            </div>
        </div>
        <div class="cls-hero-art">
            <img src="/anime-lab/classics/conan-hero.webp" alt="Văn phòng thám tử Conan và bảo bối nơ đỏ" width="1280" height="800">
            <span class="cls-hero-badge">🎀 Nơ Biến Giọng · Tần Số 59</span>
        </div>
    </section>

    <!-- MODULE 1: INTERACTIVE MYSTERY DEDUCTION -->
    <section id="pha-an" class="cls-section" aria-labelledby="conan-case-heading">
        <div class="cls-sec-head">
            <div>
                <span class="cls-kicker">🕵️‍♂️ TRÒ CHƠI SUY LUẬN THÁM TỬ</span>
                <h2 id="conan-case-heading">Hồ Sơ Vụ Án Phòng Kín — Lật Tẩy Hung Thủ</h2>
            </div>
            <div class="cls-tabs" role="tablist" aria-label="Chọn hồ sơ vụ án">
                <button type="button" class="cls-tab is-active" data-conan-case="0">1. Bản Sonata Ánh Trăng</button>
                <button type="button" class="cls-tab" data-conan-case="1">2. Chuyến Tàu Bí Ẩn Bell Tree</button>
                <button type="button" class="cls-tab" data-conan-case="2">3. Biệt Thự Tuyết Đêm Noel</button>
            </div>
        </div>

        <div class="cls-split">
            <div class="conan-case-box">
                <h3 class="conan-case-title" id="conanCaseTitle">Vụ án #01: Bản Sonata Ánh Trăng trên đảo Tsukikage</h3>
                <p class="conan-case-summary" id="conanCaseDesc">Bấm vào đủ 4 vật chứng tại hiện trường bên dưới để ghép nối manh mối trước khi bắn kim gây mê chỉ định hung thủ thật sự.</p>
                <div class="conan-clues-grid" id="conanCluesGrid"></div>
                <div class="cls-stat-pills">
                    <span class="cls-stat-pill" id="conanClueProgress">🔎 Đã thu thập: 0 / 4 vật chứng</span>
                    <span class="cls-stat-pill" id="conanDetectiveRank">🎖️ Cấp bậc: Tập sự Đội Thám Tử Nhí</span>
                </div>
            </div>

            <div class="conan-suspects-box">
                <strong style="font-size:14px;color:#991b1b;">⌚ Nhắm Đồng Hồ Bắn Kim Gây Mê &amp; Chốt Hung Thủ:</strong>
                <div id="conanSuspectsList" style="display:grid;gap:9px;"></div>
                <div class="conan-verdict" id="conanVerdictBox" hidden></div>
            </div>
        </div>
    </section>

    <!-- MODULE 2: AGASA'S INTERACTIVE GADGET LAB -->
    <section id="bao-boi-agasa" class="cls-section" aria-labelledby="agasa-lab-heading">
        <div class="cls-sec-head">
            <div>
                <span class="cls-kicker">⚙️ PHÒNG THÍ NGHIỆM TIẾN SĨ AGASA</span>
                <h2 id="agasa-lab-heading">Mô Phỏng 5 Bảo Bối Phá Án Thời Gian Thực</h2>
            </div>
            <div class="cls-tabs" id="agasaGadgetTabs">
                <button type="button" class="cls-tab is-active" data-agasa-gadget="bowtie">🎀 Nơ Đổi Giọng</button>
                <button type="button" class="cls-tab" data-agasa-gadget="watch">⌚ Đồng Hồ Gây Mê</button>
                <button type="button" class="cls-tab" data-agasa-gadget="glasses">👓 Kính Định Vị</button>
                <button type="button" class="cls-tab" data-agasa-gadget="shoes">👟 Giày Tăng Lực</button>
                <button type="button" class="cls-tab" data-agasa-gadget="skate">🛹 Ván Trượt Mặt Trời</button>
            </div>
        </div>

        <div class="cls-split">
            <div class="cls-canvas-wrap">
                <canvas id="agasaCanvas" class="cls-canvas" width="640" height="290"></canvas>
            </div>
            <div class="cls-gadget-info">
                <h3 id="agasaGadgetName">Nơ Thay Đổi Giọng Nói (Chōネクタイ型変声機)</h3>
                <p id="agasaGadgetDesc">Rê chuột hoặc bấm trực tiếp vào màn hình mô phỏng bên trái để kích hoạt sóng âm đổi giọng của Thám tử ngủ gật Mori Kogoro (Tần số số 59)!</p>
                <div class="cls-stat-pills" id="agasaGadgetStats">
                    <span class="cls-stat-pill">Tần số chuẩn: Số 59 (Mori Kogoro)</span>
                    <span class="cls-stat-pill">Chế tác: Tiến sĩ Hiroshi Agasa</span>
                </div>
                <button type="button" class="cls-btn-primary" id="agasaFireBtn">⚡ Kích Hoạt Bảo Bối Ngay</button>
            </div>
        </div>
    </section>

    <!-- MODULE 3: RED VS BLACK DOSSIER -->
    <section class="cls-section" aria-labelledby="conan-cast-heading">
        <div class="cls-sec-head">
            <div>
                <span class="cls-kicker">♟️ CUỘC ĐỐI ĐẦU ĐỎ &amp; ĐEN</span>
                <h2 id="conan-cast-heading">Hồ Sơ Nhân Vật Chủ Chốt</h2>
            </div>
            <div class="cls-tabs" id="conanFactionTabs">
                <button type="button" class="cls-tab is-active" data-conan-faction="all">Tất cả (6)</button>
                <button type="button" class="cls-tab" data-conan-faction="ally">Liên Minh Thám Tử &amp; FBI</button>
                <button type="button" class="cls-tab" data-conan-faction="rival">Siêu Đạo Chích &amp; Tổ Chức Bí Ẩn</button>
            </div>
        </div>
        <div class="cls-char-grid" id="conanCharGrid">
            <article class="cls-char-card" data-faction="ally">
                <span class="cls-char-role">THÁM TỬ TRUNG HỌC · VIÊN ĐẠN BẠC</span>
                <h3>Edogawa Conan (Kudo Shinichi)</h3>
                <p>Thám tử lừng danh miền Đông bị teo nhỏ bởi độc dược APTX 4869. Sở hữu óc quan sát tuyệt đỉnh, cú sút sấm sét và trái tim luôn bảo vệ Ran.</p>
            </article>
            <article class="cls-char-card" data-faction="ally">
                <span class="cls-char-role">NHÀ KHOA HỌC · CỰU MẬT DANH SHERRY</span>
                <h3>Haibara Ai (Miyano Shiho)</h3>
                <p>Người chế tạo APTX 4869 đã rời bỏ Tổ Chức Áo Đen, trở thành cộng sự sắc sảo nhất của Conan trong hành trình tìm thuốc giải.</p>
            </article>
            <article class="cls-char-card" data-faction="ally">
                <span class="cls-char-role">VÔ ĐỊCH KARATE · PHỐ BEIKA</span>
                <h3>Mori Ran</h3>
                <p>Đội trưởng CLB Karate trường Teitan với cú đá xoay thần sầu nhưng giàu lòng nhân hậu, người Shinichi luôn thề sẽ quay về đoàn tụ.</p>
            </article>
            <article class="cls-char-card" data-faction="rival">
                <span class="cls-char-role">Ảo THUẬT GIA DƯỚI ÁNH TRĂNG · 1412</span>
                <h3>Kaito Kid (Kuroba Kaito)</h3>
                <p>Siêu đạo chích hào hoa chuyên gửi thư báo trước để truy tìm viên ngọc Pandora dưới ánh trăng, kỳ phùng địch thủ ăn ý của Conan.</p>
            </article>
            <article class="cls-char-card" data-faction="ally">
                <span class="cls-char-role">ĐẶC VỤ XẠ THỦ FBI · RYE</span>
                <h3>Akai Shuichi</h3>
                <p>Xạ thủ bắn tỉa bách phát bách trúng từ cự ly 700 yard — nỗi khiếp sợ lớn nhất khiến ông trùm Tổ Chức Áo Đen gọi là “Viên Đạn Bạc”.</p>
            </article>
            <article class="cls-char-card" data-faction="rival">
                <span class="cls-char-role">ĐẶC VỤ BA MẶT · BOURBON / ZERO</span>
                <h3>Amuro Tooru (Furuya Rei)</h3>
                <p>Nhân viên pha chế quán Poirot dưới văn phòng Mori, thực chất là thanh tra Cảnh sát An ninh Quốc gia thâm nhập Tổ Chức Áo Đen.</p>
            </article>
        </div>
    </section>

    <!-- MODULE 4: REAL CONAN & MANGA SHELF -->
    <section class="cls-section" aria-label="Tủ sách Thám Tử Lừng Danh Conan NXB Kim Đồng">
        <div class="cls-sec-head">
            <div>
                <span class="cls-kicker">📕 ẤN BẢN CHÍNH HÃNG NXB KIM ĐỒNG</span>
                <h2>Đặt Mua Truyện Conan &amp; Trinh Thám Đang Sẵn Kho</h2>
            </div>
            <a href="/danh-muc/manga-comic?q=Conan" class="cls-btn-ghost">Xem trọn bộ Conan →</a>
        </div>
        <div class="cls-book-grid">
            <?php foreach (array_slice($hudBooks, 0, 6) as $b): ?>
                <article class="cls-book-card">
                    <a href="<?= $e($b['url']) ?>" class="cls-book-thumb">
                        <img src="<?= $e($b['cover']) ?>" alt="<?= $e($b['title']) ?>" loading="lazy">
                    </a>
                    <div class="cls-book-body">
                        <a href="<?= $e($b['url']) ?>" class="cls-book-title"><?= $e($b['title']) ?></a>
                        <div class="cls-book-foot">
                            <span class="cls-book-price"><?= $e($b['priceFormatted']) ?></span>
                            <?php if ($b['inStock']): ?>
                                <button type="button" class="cls-book-buy" data-cls-buy="<?= $e($b['id']) ?>">+ Giỏ</button>
                            <?php endif; ?>
                        </div>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    </section>
</main>
<script id="sachhay-anime-hud-data" type="application/json" nonce="<?= $e($cspNonce ?? '') ?>"><?= json_encode($animeHudPayload ?? [], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?></script>
