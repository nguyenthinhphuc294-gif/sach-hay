<?php
$hudJson = json_encode(
    $animeHudPayload ?? ['csrf' => $csrf ?? '', 'cartCount' => $cartCount ?? 0, 'books' => []],
    JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP
);
$narutoBooks = array_slice($animeHudPayload['books'] ?? [], 0, 4);
?>
<div class="grain" aria-hidden="true"></div>
<div class="cursor" id="cursor" aria-hidden="true"></div>

<div class="pre" id="pre" aria-hidden="true">
    <img class="pre__logo" id="preLogo" src="/anime-lab/naruto/logo.png" alt="NARUTO">
    <div class="pre__kanji" id="preKanji">仙人モード</div>
    <div class="pre__bar"><i id="preFill"></i></div>
    <div class="pre__count" id="preCount">ĐỒNG BỘ CHAKRA · 0%</div>
    <div class="pre__flash" id="preFlash"></div>
</div>

<div class="hud hud--top">
    <span class="hud__node">TRẠM // <b>KONOHA.SYS</b></span>
    <span id="hudClock">--:--:--</span>
</div>
<div class="hud hud--bottom">
    <span class="volt" id="hudState">TÍN HIỆU CHAKRA: ỔN ĐỊNH</span>
    <span>CHẾ ĐỘ // <b>TIÊN NHÂN THUẬT</b></span>
</div>

<header class="hero" id="hero">
    <video class="hero__video" id="heroVideo" src="/anime-lab/naruto/hero.mp4" autoplay muted loop playsinline></video>
    <canvas class="hero__fallback" id="heroFallback"></canvas>
    <div class="hero__shade"></div>
    <div class="hero__flicker" id="heroFlicker"></div>

    <div class="hero__kanji hero__kanji--l">忍道を貫く</div>
    <div class="hero__kanji hero__kanji--r">仙人モード</div>

    <canvas class="hero__particles" id="heroParticles"></canvas>

    <div class="hero__eyebrow" data-reveal>
        <span class="l1">Thức Tỉnh Tiên Nhân Thuật</span>
        <span class="l2">LÀNG LÁ MỘC DIỆP · <b>UZUMAKI NARUTO</b></span>
    </div>

    <div class="hero__title" id="heroTitle">
        <span class="row row--ghost" aria-hidden="true">NARUTO</span>
        <span class="row row--soft" id="rowSoft">UZUMAKI</span>
        <span class="row row--fill" id="rowFill"> <em>NARUTO</em></span>
    </div>

    <div class="hero__scroll" data-reveal>CUỘN XUỐNG<i></i></div>
</header>

<div class="divider" id="divider" aria-hidden="true">
    <svg viewBox="0 0 1600 44" preserveAspectRatio="none">
        <path class="bolt-line" d="M0,22 L180,22 L210,8 L245,34 L275,14 L305,22 L520,22 L555,36 L585,10 L615,28 L645,22 L900,22 L935,6 L968,38 L1000,16 L1030,22 L1260,22 L1295,32 L1325,12 L1355,26 L1385,22 L1600,22" />
    </svg>
</div>

<section class="morph" id="morph">
    <div class="morph__stick" id="morphStick">
        <img class="morph__layer morph__layer--sage" id="imgSage" src="/anime-lab/naruto/2.webp" alt="Naruto Tiên Nhân Thuật" />
        <img class="morph__layer morph__layer--seal" id="imgSeal" src="/anime-lab/naruto/3.webp" alt="Naruto Kết Ấn Tụ Tiên Khí" />
        <img class="morph__layer morph__layer--base" id="imgBase" src="/anime-lab/naruto/1.webp" alt="Naruto Trạng Thái Cơ Bản" />
        <div class="morph__tint"></div>
        <div class="morph__vig"></div>
        <canvas class="morph__fx" id="morphFx"></canvas>
        <div class="morph__flash" id="morphFlash"></div>

        <div class="morph__state">HÌNH THÁI // <b id="morphState">CƠ BẢN</b></div>

        <div class="morph__cap" id="cap0">
            <img class="cap__badge" src="/anime-lab/naruto/badge-0.png" alt="">
            <span class="eye">Trước cơn giông bão</span>
            <h2>Ý Chí <em>Naruto</em></h2>
            <p>Không vay mượn tà lực. Chưa chạm tới tiên khí. Chỉ có ý chí sắt đá không bao giờ bỏ cuộc — tiếp tục cuộn xuống để chứng kiến bầu trời đáp lời.</p>
        </div>

        <div class="morph__cap" id="cap1">
            <img class="cap__badge" src="/anime-lab/naruto/badge-1.png" alt="">
            <span class="eye">Hấp thụ năng lượng tự nhiên</span>
            <h2>Kết Ấn <em>Tĩnh Tâm</em></h2>
            <p>Bất động như đá tạc giữa đỉnh Myōboku. Nhịp thở lắng sâu, Chakra xoáy ngược vào tâm — không khí xung quanh bắt đầu rung chuyển bởi sấm sét.</p>
        </div>

        <div class="morph__cap" id="cap2">
            <img class="cap__badge" src="/anime-lab/naruto/badge-2.png" alt="">
            <span class="eye">仙人モード · Khai mở Tiên Khí</span>
            <h2>Tiên Nhân <em>Thuật</em></h2>
            <p>Sấm chớp giáng xuống. Sắc cam rực cháy quanh đôi mắt cóc — Tiên nhân núi Myōboku hiên ngang đứng giữa chiến trường bảo vệ Làng Lá.</p>
        </div>
    </div>
</section>

<section class="outro">
    <span class="k">忍道を貫く</span>
    <h3>Không Bao Giờ Rút Lại <em>Lời Đã Nói</em></h3>
    <p>Đó chính là Nhẫn Đạo của Uzumaki Naruto. Sở hữu ngay trọn bộ ấn bản Manga Naruto &amp; Boruto chính hãng NXB Kim Đồng tại Nhà sách Phúc Thịnh.</p>

    <?php if ($narutoBooks !== []): ?>
    <div class="naruto-books">
        <?php foreach ($narutoBooks as $b): ?>
        <div class="naruto-book-card">
            <a href="<?= $e($b['url']) ?>" class="naruto-book-cover">
                <img src="<?= $e($b['cover']) ?>" alt="<?= $e($b['title']) ?>" loading="lazy">
            </a>
            <div class="naruto-book-body">
                <a href="<?= $e($b['url']) ?>" class="naruto-book-title"><?= $e($b['title']) ?></a>
                <div class="naruto-book-row">
                    <strong><?= $e($b['priceFormatted']) ?></strong>
                    <?php if ($b['inStock']): ?>
                    <button type="button" class="naruto-buy-btn" data-naruto-buy="<?= $e($b['id']) ?>">+ Thêm giỏ</button>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>

    <div class="sig">LÀNG LÁ KONOHA · <b>NHÀ SÁCH PHÚC THỊNH</b></div>
</section>

<script id="sachhay-anime-hud-data" type="application/json" nonce="<?= $e($cspNonce ?? '') ?>"><?= $hudJson ?></script>
