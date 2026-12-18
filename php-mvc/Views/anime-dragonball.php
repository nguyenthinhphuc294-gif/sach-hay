<?php
$hudBooks = $animeHudPayload['books'] ?? [];
?>
<main class="cls-wrap">
    <section class="cls-hero">
        <div>
            <span class="cls-kicker">🐉 HUYỀN THOẠI 7 VIÊN NGỌC RỒNG · AKIRA TORIYAMA</span>
            <h1>7 Viên Ngọc Rồng &amp; Radar Shenron</h1>
            <p>Bật <strong>Radar Dò Ngọc Rồng của Tập đoàn Capsule</strong> để truy tìm đủ 7 viên ngọc từ 1 Sao đến 7 Sao, triệu hồi <strong>Rồng Thần Shenron</strong> ban điều ước đặc biệt và đo chỉ số chiến lực Saiyan qua máy Scouter!</p>
            <div class="cls-hero-pills">
                <a href="#radar-ngoc-rong" class="cls-btn-primary">📡 Dò 7 Viên Ngọc Rồng</a>
                <a href="#scouter-saiyan" class="cls-btn-ghost">⚡ Máy Đo Chiến Lực Scouter</a>
                <button type="button" class="cls-btn-ghost" data-cls-open-drawer>📚 Tủ Truyện Dragon Ball NXB</button>
            </div>
        </div>
        <div class="cls-hero-art">
            <img src="/anime-lab/classics/dragonball-hero.svg" alt="7 Viên Ngọc Rồng và Rồng Thần Shenron" width="1280" height="800">
            <span class="cls-hero-badge">⭐⭐⭐⭐ Viên Ngọc 4 Sao Của Ông Nội Gohan</span>
        </div>
    </section>

    <!-- MODULE 1: BULMA'S DRAGON RADAR & SHENRON WISH -->
    <section id="radar-ngoc-rong" class="cls-section" aria-labelledby="db-radar-heading">
        <div class="cls-sec-head">
            <div>
                <span class="cls-kicker">📡 CAPSULE CORP · RADAR ĐỊNH VỊ NGỌC RỒNG</span>
                <h2 id="db-radar-heading">Thu Thập Đủ 7 Viên Ngọc Rồng — Triệu Hồi Rồng Thần Shenron</h2>
            </div>
            <div class="cls-tabs">
                <button type="button" class="cls-btn-primary" id="dbAutoCollectBtn">⚡ Quét Thu Thập Nhanh</button>
                <button type="button" class="cls-btn-ghost" id="dbResetRadarBtn">🔄 Đặt Lại Radar</button>
            </div>
        </div>

        <div class="cls-split">
            <div>
                <div class="cls-canvas-wrap">
                    <canvas id="dbRadarCanvas" class="cls-canvas" width="640" height="290"></canvas>
                </div>
                <div class="db-orbs-bar" id="dbOrbsBar">
                    <?php for ($s = 1; $s <= 7; $s++): ?>
                        <div class="db-orb" data-orb-slot="<?= $s ?>"><?= $s ?>★</div>
                    <?php endfor; ?>
                </div>
            </div>

            <div class="cls-gadget-info">
                <h3 id="dbRadarStatus">📡 Đã tìm thấy: 0 / 7 Viên Ngọc Rồng</h3>
                <p id="dbRadarHint">Bấm trực tiếp vào 7 chấm vàng đang nhấp nháy trên màn hình Radar bên trái (hoặc bấm nút Quét Thu Thập Nhanh) để gom đủ 7 viên ngọc và gọi Rồng Thần Shenron xuất hiện!</p>

                <div id="dbWishPanel" style="display:grid;gap:8px;" hidden>
                    <strong style="color:#991b1b;font-size:13.5px;">🐉 “Ta là Rồng Thần Shenron! Hãy nói ra điều ước của ngươi:”</strong>
                    <button type="button" class="conan-suspect-btn" data-db-wish="voucher">
                        <span>🎟️ Ước nhận Mã Freeship 0Đ mua truyện tại Nhà sách Phúc Thịnh</span>
                        <span class="cls-stat-pill">Ước ngay</span>
                    </button>
                    <button type="button" class="conan-suspect-btn" data-db-wish="power">
                        <span>⚡ Ước khai mở sức mạnh Bản Năng Vô Cực của Son Goku</span>
                        <span class="cls-stat-pill">Ước ngay</span>
                    </button>
                    <button type="button" class="conan-suspect-btn" data-db-wish="manga">
                        <span>📚 Ước gợi ý trọn bộ Dragon Ball Super bán chạy nhất</span>
                        <span class="cls-stat-pill">Ước ngay</span>
                    </button>
                </div>

                <div class="conan-verdict" id="dbWishResult" hidden></div>
            </div>
        </div>
    </section>

    <!-- MODULE 2: SCOUTER POWER LEVEL & SAIYAN TRANSFORMATIONS -->
    <section id="scouter-saiyan" class="cls-section" aria-labelledby="db-scouter-heading">
        <div class="cls-sec-head">
            <div>
                <span class="cls-kicker">🔥 MÁY ĐO CHIẾN LỰC SCOUTER · ĐỘT PHÁ KI</span>
                <h2 id="db-scouter-heading">Biến Hình Chiến Binh Z &amp; Đo Chỉ Số Sức Mạnh</h2>
            </div>
            <div class="cls-tabs" id="dbFighterTabs">
                <button type="button" class="cls-tab is-active" data-db-fighter="goku">Son Goku</button>
                <button type="button" class="cls-tab" data-db-fighter="vegeta">Hoàng Tử Vegeta</button>
                <button type="button" class="cls-tab" data-db-fighter="gohan">Son Gohan</button>
                <button type="button" class="cls-tab" data-db-fighter="piccolo">Piccolo</button>
            </div>
        </div>

        <div class="cls-split">
            <div class="conan-case-box">
                <h3 class="conan-case-title" id="dbFormTitle">Son Goku — Trạng Thái Cơ Bản (võ phục Quy Tiên Sinh)</h3>
                <p class="conan-case-summary" id="dbFormDesc">Chiến binh Saiyan lớn lên tại Trái Đất với tâm hồn thuần khiết, tuyệt kỹ Kamehameha và tinh thần không bao giờ bỏ cuộc trước kẻ mạnh.</p>
                <div class="cls-stat-pills">
                    <span class="cls-stat-pill" id="dbPowerReadout">💥 Chỉ số Scouter: 9.001+ (Over 9000!)</span>
                    <span class="cls-stat-pill" id="dbSkillReadout">☄️ Tuyệt kỹ: Kamehameha &amp; Quả Cầu Kinh Khi</span>
                </div>
            </div>
            <div class="cls-gadget-info">
                <h3>⚡ Nâng Cấp Trạng Thái Biến Hình</h3>
                <p>Bấm nút Vận Ki bên dưới để đẩy chiến binh lên các tầng sức mạnh cao hơn (Super Saiyan → Super Saiyan Blue → Đỉnh Cao Thần Thánh)!</p>
                <button type="button" class="cls-btn-primary" id="dbTransformBtn">🔥 Vận Ki Đột Phá Biến Hình Tiếp Theo</button>
            </div>
        </div>
    </section>

    <!-- MODULE 3: REAL DRAGON BALL & SHONEN SHELF -->
    <section class="cls-section" aria-label="Tủ sách 7 Viên Ngọc Rồng Dragon Ball NXB Kim Đồng">
        <div class="cls-sec-head">
            <div>
                <span class="cls-kicker">📙 ẤN BẢN CHÍNH HÃNG NXB KIM ĐỒNG</span>
                <h2>Đặt Mua Dragon Ball Super &amp; Siêu Phẩm Shonen</h2>
            </div>
            <a href="/danh-muc/manga-comic?q=Dragon+Ball" class="cls-btn-ghost">Xem trọn bộ Dragon Ball →</a>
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
