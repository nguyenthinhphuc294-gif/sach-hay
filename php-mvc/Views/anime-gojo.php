<?php
$hudJson = json_encode(
    $animeHudPayload ?? ['csrf' => $csrf ?? '', 'cartCount' => $cartCount ?? 0, 'books' => []],
    JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP
);
?>
<div class="realm-stage" id="gojoStage">
    <img id="gojoBgImg" class="realm-bg-img" src="/anime-lab/realms/gojo-domain.webp" alt="Satoru Gojo Vô Lượng Không Xứ">
    <div class="realm-shade"></div>

    <div class="realm-watermark" id="gojoWatermark" aria-hidden="true">VÔ CỰC</div>
    <div class="realm-rail realm-rail--left" id="gojoRailLeft">VÔ HẠ HẠN</div>
    <div class="realm-rail realm-rail--right" id="gojoRailRight">LÃNH ĐỊA TRIỂN KHAI</div>
    <div class="realm-clock" id="gojoClock">--:--:--</div>

    <canvas class="realm-canvas" id="gojoCanvas"></canvas>

    <div class="realm-center-hud">
        <span class="realm-step-kicker" id="gojoKicker">TẦNG I / V · RÊ CHUỘT BẺ CONG KHÔNG GIAN</span>
        <h1 class="realm-title" id="gojoTitle">LỤC NHÃN &amp; VÔ HẠ HẠN</h1>
        <p class="realm-desc" id="gojoDesc">Mọi khoảng cách tiến về phía Gojo Satoru đều bị chia nhỏ đến vô tận. Bấm vào màn hình để kích nổ xung lực Chú Lực.</p>
    </div>

    <div class="realm-controls" role="group" aria-label="Điều khiển tầng lãnh địa">
        <button type="button" class="realm-step-btn" id="gojoPrev" aria-label="Tầng trước">‹</button>
        <div class="realm-dots" id="gojoDots"></div>
        <button type="button" class="realm-step-btn" id="gojoNext" aria-label="Tầng kế tiếp">›</button>
        <button type="button" class="realm-action-btn" id="gojoPurpleBtn">Hư Thức: Tử</button>
    </div>
</div>
<script id="sachhay-anime-hud-data" type="application/json" nonce="<?= $e($cspNonce ?? '') ?>"><?= $hudJson ?></script>
