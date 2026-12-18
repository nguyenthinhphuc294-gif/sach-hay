<?php
$hudJson = json_encode(
    $animeHudPayload ?? ['csrf' => $csrf ?? '', 'cartCount' => $cartCount ?? 0, 'books' => []],
    JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP
);
?>
<div class="realm-stage" id="bladeStage">
    <!-- Awakened underneath artwork -->
    <img id="bladeAwakenedImg" class="realm-bg-img" src="/anime-lab/realms/soul-reaper.webp" alt="Hắc Nguyệt Trảm Kích" style="opacity:1;">
    <div class="realm-shade"></div>

    <div class="realm-mode-tabs" role="tablist" aria-label="Chọn kiếm kỹ">
        <button type="button" class="realm-mode-tab is-active" data-blade-mode="0">I · Tử Thần Hắc Nguyệt</button>
        <button type="button" class="realm-mode-tab" data-blade-mode="1">II · Diêm Vương Tam Đao Lưu</button>
        <button type="button" class="realm-mode-tab" data-blade-mode="2">III · Lôi Thần Thức Tỉnh</button>
    </div>

    <!-- Interactive Veil + Katana Slash Canvas -->
    <canvas class="realm-canvas" id="bladeCanvas"></canvas>

    <div class="realm-center-hud">
        <span class="realm-step-kicker" id="bladeKicker">RÊ CHUỘT CHÉM TOẠC MÀN ĐÊM · KHAI MỞ HÌNH THÁI THỨC TỈNH</span>
        <h1 class="realm-title" id="bladeTitle">THIÊN TỎA TRẢM NGUYỆT · BANKAI</h1>
        <p class="realm-desc" id="bladeDesc">Lướt con trỏ hoặc vuốt ngón tay ngang màn hình như lưỡi kiếm để cắt mở lớp sương mù Linh Áp và giải phóng hình thái tối thượng bên dưới.</p>
    </div>

    <div class="realm-controls">
        <button type="button" class="realm-action-btn" id="bladeBurstBtn">Giải Phóng Linh Áp 100%</button>
        <button type="button" class="realm-step-btn" id="bladeResetBtn" title="Khôi phục màn đêm">↺</button>
    </div>
</div>
<script id="sachhay-anime-hud-data" type="application/json" nonce="<?= $e($cspNonce ?? '') ?>"><?= $hudJson ?></script>
