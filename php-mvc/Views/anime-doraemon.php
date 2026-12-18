<?php
$hudBooks = $animeHudPayload['books'] ?? [];
?>
<main class="cls-wrap">
    <section class="cls-hero">
        <div>
            <span class="cls-kicker">🔔 BẢO BỐI THẾ KỶ 22 · FUJIKO F. FUJIO</span>
            <h1>Doraemon &amp; Túi Thần Kỳ 4 Chiều</h1>
            <p>Khám phá thế giới tuổi thơ diệu kỳ cùng chú mèo máy đến từ thế kỷ 22! Mở toang <strong>Cánh Cửa Thần Kỳ 3D</strong> dịch chuyển tức thời qua 5 miền đất mơ ước, thò tay vào <strong>Túi Thần Kỳ 4 Chiều</strong> rút bảo bối ngẫu nhiên và rinh trọn bộ Doraemon NXB Kim Đồng.</p>
            <div class="cls-hero-pills">
                <a href="#canh-cua-than-ky" class="cls-btn-primary">🚪 Mở Cánh Cửa Thần Kỳ</a>
                <a href="#tui-than-ky" class="cls-btn-ghost">🔔 Rút Bảo Bối 4 Chiều</a>
                <button type="button" class="cls-btn-ghost" data-cls-open-drawer>📚 Tủ Truyện Doraemon NXB</button>
            </div>
        </div>
        <div class="cls-hero-art">
            <img src="/anime-lab/classics/doraemon-hero.webp" alt="Cánh cửa thần kỳ Doraemon và chong chóng tre" width="1280" height="800">
            <span class="cls-hero-badge">🚁 Chong Chóng Tre &amp; Chuông Vàng</span>
        </div>
    </section>

    <!-- MODULE 1: 3D ANYWHERE DOOR PORTAL -->
    <section id="canh-cua-than-ky" class="cls-section" aria-labelledby="dora-door-heading">
        <div class="cls-sec-head">
            <div>
                <span class="cls-kicker">🚪 BẢO BỐI SỐ 01 · DỊCH CHUYỂN KHÔNG GIAN</span>
                <h2 id="dora-door-heading">Cánh Cửa Thần Kỳ 3D — Chạm Để Mở Cổng Phiêu Lưu</h2>
            </div>
            <div class="cls-tabs" id="doraDestTabs">
                <button type="button" class="cls-tab is-active" data-dora-dest="0">🏠 Phòng Nobita</button>
                <button type="button" class="cls-tab" data-dora-dest="1">🌳 Bãi Đất Trống</button>
                <button type="button" class="cls-tab" data-dora-dest="2">🏙️ Tokyo Thế Kỷ 22</button>
                <button type="button" class="cls-tab" data-dora-dest="3">☁️ Vương Quốc Gió &amp; Mây</button>
                <button type="button" class="cls-tab" data-dora-dest="4">🦕 Kỷ Phấn Trắng</button>
            </div>
        </div>

        <div class="cls-split">
            <div class="dora-door-stage">
                <div class="dora-door-frame" id="doraDoorFrame">
                    <div class="dora-door-portal">
                        <span id="doraPortalEmoji">🏠</span>
                        <strong id="doraPortalLabel">Phòng học Nobita &amp; Ngăn bàn Thời Gian</strong>
                    </div>
                    <div class="dora-door-leaf" id="doraDoorLeaf" role="button" tabindex="0" aria-label="Bấm để đóng mở Cánh Cửa Thần Kỳ">
                        <div class="dora-door-panels"><i></i><i></i></div>
                        <span class="dora-door-knob"></span>
                    </div>
                </div>
            </div>

            <div class="cls-gadget-info">
                <h3 id="doraDestTitle">Điểm đến: Phòng Nobita &amp; Ngăn Bàn Cỗ Máy Thời Gian</h3>
                <p id="doraDestDesc">Bấm trực tiếp vào cánh cửa màu hồng bên trái (hoặc nút Mở Cửa bên dưới) để bước qua không gian! Từ ngăn kéo bàn học của Nobita, đường hầm thời gian mở lối tới tương lai thế kỷ 22.</p>
                <div class="cls-stat-pills">
                    <span class="cls-stat-pill" id="doraDestBook">📖 Tập gợi ý: Doraemon Truyện Ngắn Tập 1</span>
                    <span class="cls-stat-pill">Phạm vi dịch chuyển: 10 năm ánh sáng</span>
                </div>
                <div class="cls-hero-pills">
                    <button type="button" class="cls-btn-primary" id="doraToggleDoorBtn">🚪 Mở / Đóng Cánh Cửa Thần Kỳ</button>
                </div>
            </div>
        </div>
    </section>

    <!-- MODULE 2: 4D POCKET GADGET GACHA -->
    <section id="tui-than-ky" class="cls-section" aria-labelledby="dora-pocket-heading">
        <div class="cls-sec-head">
            <div>
                <span class="cls-kicker">✨ BÁCH KHOA BẢO BỐI THẾ KỶ 22</span>
                <h2 id="dora-pocket-heading">Túi Thần Kỳ 4 Chiều — Thò Tay Rút Bảo Bối Ngẫu Nhiên</h2>
            </div>
            <button type="button" class="cls-btn-primary" id="doraDrawGadgetBtn">🔔 Rút Ngẫu Nhiên Từ Túi 4 Chiều</button>
        </div>

        <div class="cls-split">
            <div class="cls-canvas-wrap">
                <canvas id="doraPocketCanvas" class="cls-canvas" width="640" height="290"></canvas>
            </div>
            <div class="cls-gadget-info">
                <h3 id="doraGadgetTitle">🚁 Chong Chóng Tre (Take-copter)</h3>
                <p id="doraGadgetDesc">Chỉ cần gắn lên đỉnh đầu là tạo ra trường phản trọng lực bay lượn tự do trên bầu trời với vận tốc 80 km/h suốt 8 tiếng liên tục!</p>
                <div class="cls-stat-pills" id="doraGadgetPills">
                    <span class="cls-stat-pill">Mã bảo bối: TK-2201</span>
                    <span class="cls-stat-pill">Độ rắc rối khi vào tay Nobita: 85%</span>
                </div>
                <div class="cls-tabs" id="doraQuickGadgets">
                    <button type="button" class="cls-tab is-active" data-dora-g="0">🚁 Chong Chóng Tre</button>
                    <button type="button" class="cls-tab" data-dora-g="1">🍞 Bánh Mì Chuyển Ngữ</button>
                    <button type="button" class="cls-tab" data-dora-g="2">🔦 Đèn Pin Thu Nhỏ</button>
                    <button type="button" class="cls-tab" data-dora-g="3">🧣 Khăn Trùm Thời Gian</button>
                    <button type="button" class="cls-tab" data-dora-g="4">☎️ Tủ Điện Thoại Nếu Như</button>
                    <button type="button" class="cls-tab" data-dora-g="5">⏳ Cỗ Máy Thời Gian</button>
                </div>
            </div>
        </div>
    </section>

    <!-- MODULE 3: NEIGHBORHOOD FRIENDS -->
    <section class="cls-section" aria-labelledby="dora-friends-heading">
        <div class="cls-sec-head">
            <div>
                <span class="cls-kicker">🍩 NHÓM BẠN KHU PHỐ &amp; TIỆM BÁNH RÁN DORAYAKI</span>
                <h2 id="dora-friends-heading">Những Người Bạn Tuổi Thơ Bất Hủ</h2>
            </div>
        </div>
        <div class="cls-char-grid">
            <article class="cls-char-card">
                <span class="cls-char-role">MÈO MÁY TƯƠNG LAI · CAO 129.3 CM</span>
                <h3>Doraemon</h3>
                <p>Mê bánh rán Dorayaki, sợ chuột nhất trần đời nhưng luôn hết lòng vì Nobita với hơn 4.500 bảo bối thần kỳ trong chiếc túi 4 chiều.</p>
            </article>
            <article class="cls-char-card">
                <span class="cls-char-role">XẠ THỦ THIỆN XẠ · BẬC THẦY ĐAN DÂY</span>
                <h3>Nobi Nobita</h3>
                <p>Hay ngủ gật và bị điểm 0 nhưng sở hữu trái tim ấm áp, dũng cảm phi thường mỗi khi bước vào những cuộc đại phiêu lưu cứu bạn bè.</p>
            </article>
            <article class="cls-char-card">
                <span class="cls-char-role">ÁNH NẮNG KHU PHỐ · VIOLIN &amp; KHOAI NƯỚNG</span>
                <h3>Minamoto Shizuka</h3>
                <p>Cô bạn thông minh, dịu dàng, luôn tin tưởng và đồng hành cùng Nobita vượt qua mọi hành tinh xa xôi trong chuỗi Truyện Dài.</p>
            </article>
            <article class="cls-char-card">
                <span class="cls-char-role">CA SĨ BẤT ĐẮC DĨ · ANH ĐẠI BÃI ĐẤT TRỐNG</span>
                <h3>Goda Takeshi (Jaian)</h3>
                <p>Giọng hát làm rung chuyển khu phố nhưng trong các tập Truyện Dài luôn là người anh cả gan dạ, trọng nghĩa khí bảo vệ cả nhóm.</p>
            </article>
            <article class="cls-char-card">
                <span class="cls-char-role">NHÀ SƯU TẦM MÔ HÌNH · KỂ CHUYỆN KHÉO</span>
                <h3>Honekawa Suneo</h3>
                <p>Thông thạo công nghệ, thiết kế mô hình điều khiển từ xa cực giỏi và luôn nảy ra những ý tưởng bất ngờ khi nhóm gặp nguy hiểm.</p>
            </article>
            <article class="cls-char-card">
                <span class="cls-char-role">EM GÁI SIÊU ĐẲNG · NƠ ĐỎ &amp; BÁNH DƯA GANG</span>
                <h3>Dorami</h3>
                <p>Cô em gái mèo máy màu vàng công suất 10.000 mã lực, chu đáo và luôn kịp thời giải cứu mỗi khi hai anh Doraemon – Nobita gặp ca khó.</p>
            </article>
        </div>
    </section>

    <!-- MODULE 4: REAL DORAEMON & CHILDHOOD COMICS SHELF -->
    <section class="cls-section" aria-label="Tủ sách Doraemon và truyện tuổi thơ NXB Kim Đồng">
        <div class="cls-sec-head">
            <div>
                <span class="cls-kicker">📘 ẤN BẢN CHÍNH HÃNG NXB KIM ĐỒNG</span>
                <h2>Sưu Tầm Truyện Ngắn, Truyện Dài Doraemon &amp; Tuổi Thơ</h2>
            </div>
            <a href="/danh-muc/manga-comic?q=Doraemon" class="cls-btn-ghost">Xem trọn bộ Doraemon →</a>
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
