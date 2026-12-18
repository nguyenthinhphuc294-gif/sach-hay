<?php
$hudJson = json_encode(
    $animeHudPayload ?? ['csrf' => $csrf ?? '', 'cartCount' => $cartCount ?? 0, 'books' => []],
    JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP
);
?>
<div class="arena-app" id="arenaApp">
    <video class="arena-bg-video" src="/onepiece/videos/feature-2.mp4" autoplay muted loop playsinline></video>
    <div class="arena-bg-shade"></div>
    <div class="arena-scanlines" aria-hidden="true"></div>

    <div class="arena-marquee-bg" aria-hidden="true">
        <div class="arena-marquee-track" id="arenaMarquee">KUROSAKI ICHIGO // BANKAI TENSA ZANGETSU // REBIRTH OF SOULS // KUROSAKI ICHIGO // BANKAI TENSA ZANGETSU</div>
    </div>

    <!-- MAIN CHARACTER SELECTION STAGE -->
    <main class="arena-stage" id="arenaCharScreen">
        <!-- Left Tactical Info HUD -->
        <section class="arena-panel arena-panel--left" aria-label="Thông số chiến binh">
            <div class="arena-class-tag" id="arenaClassTag">THẦN CHẾT THAY THẾ · BLEACH</div>
            <h1 class="arena-char-name" id="arenaCharName">KUROSAKI ICHIGO</h1>
            <p class="arena-char-quote" id="arenaCharQuote">"Nếu định mệnh là một cối xay nghiền nát mọi thứ, ta sẽ là lưỡi kiếm chém vỡ cả bánh răng định mệnh."</p>

            <div class="arena-ability-box">
                <span class="arena-ability-kicker">TUYỆT KỸ TẤT SÁT // <b id="arenaFormBadge">HÌNH THÁI 01</b></span>
                <h2 id="arenaAbilityTitle">Nguyệt Nha Thiên Xung (Getsuga Tenshō)</h2>
                <p id="arenaAbilityDesc">Tích tụ Linh Áp mật độ cực cao vào mũi kiếm Trảm Nguyệt rồi vung chém phóng ra luồng trảm kích hình lưỡi liềm xé toạc bầu trời.</p>
            </div>

            <div class="arena-bars" id="arenaBars">
                <div class="arena-bar-row"><span>CÔNG KÍCH</span><div class="arena-bar-track"><i id="barAtk"></i></div><b id="valAtk">96</b></div>
                <div class="arena-bar-row"><span>TỐC ĐỘ</span><div class="arena-bar-track"><i id="barSpd"></i></div><b id="valSpd">94</b></div>
                <div class="arena-bar-row"><span>LINH ÁP / HAKI</span><div class="arena-bar-track"><i id="barSp"></i></div><b id="valSp">99</b></div>
            </div>
        </section>

        <!-- Center Full-Stage Fighter Art -->
        <section class="arena-hero-center" aria-label="Hình ảnh chiến binh">
            <div class="arena-aura-ring" id="arenaAuraRing"></div>
            <img id="arenaFighterImg" class="arena-fighter-img" src="/anime-lab/realms/soul-reaper.webp" alt="Kurosaki Ichigo">
        </section>

        <!-- Right 3-Costume / Form Switcher & Action Buttons -->
        <section class="arena-panel arena-panel--right" aria-label="Chọn hình thái chiến đấu">
            <div class="arena-costume-box">
                <div class="arena-costume-head">CHỌN HÌNH THÁI BIẾN HÌNH</div>
                <div class="arena-costume-grid" id="arenaCostumeGrid"></div>
                <div class="arena-costume-label" id="arenaCostumeLabel">Thiên Tỏa Trảm Nguyệt</div>
            </div>

            <div class="arena-actions">
                <button type="button" class="arena-btn-primary" id="arenaSelectStageBtn">
                    <span>CHỌN ĐẤU TRƯỜNG</span>
                    <small>ENTER ↵</small>
                </button>
                <div class="arena-sub-actions">
                    <a href="/manga" id="arenaWorldLink" class="arena-btn-ghost">Mở Thế Giới Riêng →</a>
                    <button type="button" class="arena-btn-shop" id="arenaQuickBuyBtn">+ Mua Tập Truyện</button>
                </div>
            </div>
        </section>
    </main>

    <!-- BOTTOM FIGHTER ROSTER (8 FIGHTERS + RANDOM [?]) -->
    <footer class="arena-roster-bar">
        <ul class="arena-roster" id="arenaRoster" aria-label="Danh sách chiến binh"></ul>
        <div class="arena-hint-bar">
            <span>← / → ĐỔI TƯỚNG</span>
            <span>1 / 2 / 3 ĐỔI HÌNH THÁI</span>
            <span>ENTER CHỌN CHIẾN TRƯỜNG</span>
        </div>
    </footer>

    <!-- ANGLED STAGE / MAP SELECTION OVERLAY (INSPIRED BY EDGE-J BLEACH MAP CAROUSEL) -->
    <section class="arena-map-overlay" id="arenaMapOverlay" hidden aria-label="Chọn chiến trường">
        <div class="arena-map-top">
            <button type="button" class="arena-map-back" id="arenaMapBackBtn">← QUAY LẠI CHỌN TƯỚNG (ESC)</button>
            <div>
                <span class="arena-ability-kicker">CHUẨN BỊ XUẤT CHIẾN</span>
                <h2 class="arena-map-heading">CHỌN CHIẾN TRƯỜNG ĐỊNH MỆNH</h2>
            </div>
        </div>

        <div class="arena-angled-carousel" id="arenaMapSlider"></div>

        <div class="arena-map-detail" id="arenaMapDetail">
            <div>
                <span class="arena-class-tag" id="mapSeriesTag">THI HỒN GIỚI</span>
                <h3 id="mapTitle">Đồi Song Cực · Soul Society</h3>
                <p id="mapDesc">Pháp trường cổ xưa ngập tràn Linh Tử nơi Kurosaki Ichigo một mình chặn đứng thanh Song Cực cứu Rukia.</p>
            </div>
            <div class="arena-map-ctas">
                <a href="/manga/kiem-khi-cuc-y" id="mapEnterBtn" class="arena-btn-primary">BƯỚC VÀO CHIẾN TRƯỜNG →</a>
                <button type="button" id="mapBuyBookBtn" class="arena-btn-shop">Đặt Mua Tập Truyện Chính Hãng</button>
            </div>
        </div>
    </section>
</div>
<script id="sachhay-anime-hud-data" type="application/json" nonce="<?= $e($cspNonce ?? '') ?>"><?= $hudJson ?></script>
