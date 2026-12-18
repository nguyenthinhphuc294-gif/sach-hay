<?php
/**
 * Mini-Game Vòng Quay May Mắn Fahasa — 100% Trúng Mã Voucher Thật Từ SQLite
 * Hỗ trợ 3 lượt quay miễn phí/ngày + thưởng thêm lượt, pháo giấy ăn mừng, sao chép 1 chạm & gắn thẳng vào /cart?voucher=CODE.
 * Tuân thủ strict CSP: dữ liệu nhúng qua <script type="application/json">, 0 inline JS handlers.
 */
$rawWheel = is_array($wheelVouchers ?? null) ? $wheelVouchers : [];
if ($rawWheel === []) {
    return;
}

$sliceThemes = [
    ['bg' => '#d71920', 'fg' => '#fff9db', 'icon' => '💎', 'short' => 'GIẢM 100K'],
    ['bg' => '#fff5d6', 'fg' => '#b91c1c', 'icon' => '🚚', 'short' => 'FREESHIP 0Đ'],
    ['bg' => '#156c43', 'fg' => '#fef08a', 'icon' => '🔥', 'short' => 'GIẢM 30%'],
    ['bg' => '#fde68a', 'fg' => '#991b1b', 'icon' => '🎁', 'short' => 'GIẢM 50K'],
    ['bg' => '#c92127', 'fg' => '#ffffff', 'icon' => '🎄', 'short' => 'GIẢM 20%'],
    ['bg' => '#fff5d6', 'fg' => '#14532d', 'icon' => '🎟️', 'short' => 'GIẢM 20K'],
    ['bg' => '#b91c1c', 'fg' => '#fde047', 'icon' => '⚡', 'short' => 'SHIP 35K'],
    ['bg' => '#fde68a', 'fg' => '#7f1d1d', 'icon' => '📚', 'short' => 'GIẢM 10%'],
];

$wheelSlices = [];
foreach (array_values($rawWheel) as $idx => $wv) {
    $theme = $sliceThemes[$idx % count($sliceThemes)];
    $code = (string) $wv['code'];
    $kind = (string) ($wv['kind'] ?? 'fixed');
    $val = (int) ($wv['value'] ?? 0);
    $min = (int) ($wv['minimum'] ?? 0);
    $cap = (int) ($wv['cap'] ?? 0);

    if ($kind === 'percentage') {
        $label = "Giảm {$val}%" . ($cap > 0 ? ' (tối đa ' . number_format($cap, 0, ',', '.') . 'đ)' : '');
        $short = "GIẢM {$val}%";
    } elseif ($kind === 'shipping') {
        $label = $min === 0 ? 'Freeship 0Đ mọi đơn hàng' : ('Trợ phí ship ' . number_format($val, 0, ',', '.') . 'đ');
        $short = $min === 0 ? 'SHIP 0Đ' : ('SHIP ' . (int) round($val / 1000) . 'K');
    } else {
        $label = 'Giảm ngay ' . number_format($val, 0, ',', '.') . 'đ';
        $short = 'GIẢM ' . (int) round($val / 1000) . 'K';
    }
    $cond = $min > 0 ? ('Đơn từ ' . number_format($min, 0, ',', '.') . 'đ') : 'Không giới hạn đơn tối thiểu';

    $wheelSlices[] = [
        'code' => $code,
        'short' => $short,
        'icon' => $theme['icon'],
        'label' => $label,
        'cond' => $cond,
        'bg' => $theme['bg'],
        'fg' => $theme['fg'],
    ];
}

$wheelPayload = json_encode(['slices' => $wheelSlices], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP);
?>
<section class="fhs-wheel-sec" id="vong-quay-may-man" aria-labelledby="fhsWheelTitle" data-fhs-wheel>
    <script type="application/json" data-fhs-wheel-json><?= $wheelPayload ?></script>
    <canvas class="fhs-wheel__confetti" data-fhs-confetti aria-hidden="true"></canvas>

    <div class="fhs-wheel__inner">
        <!-- BÊN TRÁI: VÒNG QUAY 8 Ô ĐÈN LED LỄ HỘI -->
        <div class="fhs-wheel__stage-col">
            <div class="fhs-wheel__rim">
                <div class="fhs-wheel__bulbs" aria-hidden="true">
                    <?php for ($b = 0; $b < 20; $b++): ?>
                        <span class="fhs-wheel__bulb" style="--bi: <?= $b ?>;"></span>
                    <?php endfor; ?>
                </div>
                <div class="fhs-wheel__pointer" aria-hidden="true">▼</div>
                <canvas class="fhs-wheel__canvas" data-fhs-wheel-canvas width="440" height="440" aria-label="Bàn xoay Vòng Quay May Mắn 8 ô thưởng"></canvas>
                <button type="button" class="fhs-wheel__spin-hub" data-fhs-spin-btn>
                    <span>🎯</span>
                    <strong>QUAY</strong>
                </button>
            </div>
        </div>

        <!-- BÊN PHẢI: THỂ LỆ, LƯỢT QUAY, VÍ MÃ TRÚNG THƯỞNG & DANH SÁCH TRÚNG GIẢI -->
        <div class="fhs-wheel__info-col">
            <div class="fhs-wheel__badges">
                <span class="fhs-wheel__kicker">🎡 MINIGAME HỘI SÁCH &amp; NOEL</span>
                <span class="fhs-wheel__turns-pill" data-fhs-turns-badge>🎁 Còn <strong>3</strong> lượt miễn phí</span>
            </div>

            <h2 id="fhsWheelTitle" class="fhs-wheel__heading">Vòng Quay May Mắn — <span>Quay Là Trúng 100%!</span> 🎉✨</h2>
            <p class="fhs-wheel__desc">
                Săn ngay voucher giảm trực tiếp đến <strong>100.000 ₫</strong>, mã <strong>Freeship 0Đ</strong> và ưu đãi <strong>Giảm 30%</strong> áp dụng thật ngay tại giỏ hàng Phúc Thịnh!
            </p>

            <div class="fhs-wheel__cta-row">
                <button type="button" class="fhs-wheel__main-btn" data-fhs-spin-trigger>
                    🎡 Quay Ngay Săn Voucher Hot!
                </button>
                <button type="button" class="fhs-wheel__bonus-btn" data-fhs-bonus-btn>
                    ✨ Điểm danh nhận +2 lượt quay
                </button>
            </div>

            <!-- Hộp kết quả vừa quay trúng -->
            <div class="fhs-wheel__result-card" data-fhs-result hidden>
                <div class="fhs-wheel__res-head">
                    <span class="fhs-wheel__res-emo" data-fhs-res-icon>🎉</span>
                    <div>
                        <small>CHÚC MỪNG BẠN VỪA TRÚNG GIẢI!</small>
                        <strong data-fhs-res-title>Giảm ngay 100.000đ</strong>
                        <span data-fhs-res-cond>Đơn từ 650.000đ</span>
                    </div>
                </div>
                <div class="fhs-wheel__res-codebar">
                    <code data-fhs-res-code>SACH100K</code>
                    <button type="button" class="fhs-wheel__copy-btn" data-fhs-copy-win>📋 Sao chép</button>
                    <a href="/cart?voucher=SACH100K" class="fhs-wheel__use-btn" data-fhs-use-win>🛒 Dùng ngay</a>
                </div>
            </div>

            <!-- Ví voucher đã quay trúng + Dải thông báo người chơi trúng thưởng -->
            <div class="fhs-wheel__wallet" data-fhs-wallet-wrap>
                <div class="fhs-wheel__wallet-head">
                    <span>🎟️ Kho mã bạn đã quay trúng:</span>
                    <a href="/cart" class="fhs-wheel__cart-jump">Vào giỏ hàng →</a>
                </div>
                <div class="fhs-wheel__wallet-list" data-fhs-wallet-list>
                    <span class="fhs-wheel__wallet-empty">Chưa có mã nào — bấm <strong>Quay Ngay</strong> để mở quà đầu tiên nhé! 🎁</span>
                </div>
            </div>

            <div class="fhs-wheel__ticker" aria-live="off">
                <span>🏆 <strong>Minh Anh</strong> vừa trúng <b>FREESHIP0D</b></span>
                <span>•</span>
                <span>🎊 <strong>Hoàng Phúc</strong> vừa trúng <b>SACH100K</b></span>
                <span>•</span>
                <span>🎄 <strong>Thanh Thảo</strong> vừa trúng <b>GIAM30</b></span>
            </div>
        </div>
    </div>
</section>
