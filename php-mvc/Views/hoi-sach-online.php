<?php
/**
 * Trang Chiến Dịch HỘI SÁCH ONLINE & LỄ HỘI GIÁNG SINH chuẩn phong cách Fahasa
 * Đường dẫn: /hoi-sach-online (hỗ trợ ?fhs_campaign=homepageicon)
 * Tuân thủ strict CSP: 0 inline JS handlers, 0 View SQL.
 */
$hsCsrf = (string) ($csrf ?? '');
$hsEndTs = (int) ($saleWindowTs ?? (time() + 43200));
$hsRemain = max(0, $hsEndTs - time());
$hsH = intdiv($hsRemain, 3600);
$hsM = intdiv($hsRemain % 3600, 60);
$hsS = $hsRemain % 60;

$renderFestivalBookCard = static function (array $book, string $hsCsrf, bool $showFireBar = false) use ($e, $money): void {
    $det = Catalog::details($book);
    $orig = (int) ($det['originalPrice'] ?? 0);
    $price = (int) ($book['price'] ?? 0);
    $disc = ($orig > $price && $orig > 0) ? (int) round(100 * (1 - $price / $orig)) : 0;
    $sold = (int) ($book['sold_count'] ?? 0);
    $stock = (int) ($book['stock'] ?? 0);
    $pctSold = min(96, max(54, ($sold % 41) + 55));
    [$cw, $ch] = Catalog::imageDimensions((string) $book['cover_path']);
    $webp = Catalog::webpAlternate((string) $book['cover_path']);
    ?>
    <article class="fhs-fest-card">
        <a href="/books/<?= $e($book['id']) ?>" class="fhs-fest-card__thumb">
            <?php if ($disc > 0): ?>
                <span class="fhs-fest-card__disc">-<?= $disc ?>%</span>
            <?php endif; ?>
            <?php if ($sold >= 2000): ?>
                <span class="fhs-fest-card__hot">🔥 HOT</span>
            <?php endif; ?>
            <picture>
                <?php if ($webp): ?><source type="image/webp" srcset="<?= $e($webp) ?>"><?php endif; ?>
                <img src="<?= $e($book['cover_path']) ?>" alt="Bìa <?= $e($book['title']) ?>" width="<?= $cw ?>" height="<?= $ch ?>" loading="lazy" decoding="async">
            </picture>
        </a>

        <h3 class="fhs-fest-card__title">
            <a href="/books/<?= $e($book['id']) ?>"><?= $e($book['title']) ?></a>
        </h3>

        <div class="fhs-fest-card__prices">
            <strong><?= $money($price) ?></strong>
            <?php if ($disc > 0): ?>
                <del><?= $money($orig) ?></del>
            <?php endif; ?>
        </div>

        <?php if ($showFireBar): ?>
            <div class="fhs-fest-card__firebar" aria-label="Đã bán <?= number_format($sold, 0, ',', '.') ?>">
                <span class="fhs-fest-card__firefill" style="width: <?= $pctSold ?>%;"></span>
                <em>🔥 Đã bán <?= number_format($sold, 0, ',', '.') ?></em>
            </div>
        <?php else: ?>
            <div class="fhs-fest-card__sold">✨ Đã bán <?= number_format($sold, 0, ',', '.') ?> cuốn</div>
        <?php endif; ?>

        <?php if ($stock > 0): ?>
            <form action="/cart" method="post" class="fhs-fest-card__form">
                <input type="hidden" name="csrf" value="<?= $e($hsCsrf) ?>">
                <input type="hidden" name="action" value="add">
                <input type="hidden" name="book" value="<?= $e($book['id']) ?>">
                <input type="hidden" name="quantity" value="1">
                <button type="submit" class="fhs-fest-card__buy">🛒 Thêm vào giỏ</button>
            </form>
        <?php else: ?>
            <span class="fhs-fest-card__out">Tạm hết hàng</span>
        <?php endif; ?>
    </article>
    <?php
};
?>

<div class="fhs-hoisach" data-fhs-hoisach>
    <!-- 1. HERO BANNER HỘI SÁCH ONLINE & LỄ HỘI NOEL RỰC SÁNG (0 GÓC TỐI) -->
    <section class="fhs-hs-hero" aria-labelledby="fhsHsMainHeading">
        <picture class="fhs-hs-hero__bg">
            <source type="image/webp" srcset="/media/hero-hoisach.webp">
            <img src="/media/hero-hoisach.jpg" alt="Hội Sách Online & Lễ Hội Giáng Sinh Phúc Thịnh" width="1360" height="765" fetchpriority="high" decoding="async">
        </picture>

        <div class="fhs-hs-hero__content">
            <div class="fhs-hs-hero__copy">
                <div class="fhs-hs-hero__pills">
                    <span class="fhs-hs-pill-gold">🎪 HỘI SÁCH ONLINE LỚN NHẤT MÙA LỄ HỘI</span>
                    <span class="fhs-hs-pill-green">🚚 FREESHIP TOÀN QUỐC</span>
                </div>

                <h1 id="fhsHsMainHeading">Đại Tiệc Hội Sách Online &amp; <span>Giáng Sinh Ấm Áp</span> 🎄🎁📚</h1>
                <p>
                    Săn sách thật NXB giảm sâu tới <strong>50%</strong>, khám phá không gian trang trí Noel lung linh và quay <strong>Vòng Quay May Mắn 100% trúng voucher đến 100.000 ₫</strong>!
                </p>

                <div class="fhs-hs-hero__clock-row">
                    <div class="fhs-hs-clock" data-fhs-countdown="<?= $hsEndTs ?>">
                        <span class="fhs-hs-clock__lbl">⏰ Khung giờ vàng kết thúc sau:</span>
                        <b data-fhs-cd-h><?= sprintf('%02d', $hsH) ?></b><i>:</i>
                        <b data-fhs-cd-m><?= sprintf('%02d', $hsM) ?></b><i>:</i>
                        <b data-fhs-cd-s><?= sprintf('%02d', $hsS) ?></b>
                    </div>
                </div>

                <div class="fhs-hs-hero__actions">
                    <a href="#vong-quay-may-man" class="fhs-hs-btn-gold">🎡 Quay Trúng Voucher 100K</a>
                    <a href="#buffet-coupon" class="fhs-hs-btn-white">🎟️ Lưu Trọn Bộ Coupon</a>
                </div>
            </div>
        </div>

        <!-- THANH ICON NHẢY NHANH 6 TRẠM LỄ HỘI CHUẨN FAHASA -->
        <nav class="fhs-hs-jumpbar" aria-label="Các trạm ưu đãi Hội Sách Online">
            <a href="#fhsNoelHeading" class="fhs-hs-jump">
                <span class="fhs-hs-jump__emo">🎄</span>
                <strong>Trang Trí Noel</strong>
                <small>Không gian ấm áp</small>
            </a>
            <a href="#vong-quay-may-man" class="fhs-hs-jump">
                <span class="fhs-hs-jump__emo">🎡</span>
                <strong>Vòng Quay Noel</strong>
                <small>100% Trúng quà</small>
            </a>
            <a href="#buffet-coupon" class="fhs-hs-jump">
                <span class="fhs-hs-jump__emo">🎟️</span>
                <strong>Buffet Coupon</strong>
                <small>Mã giảm tới 100K</small>
            </a>
            <a href="#flash-khung-gio" class="fhs-hs-jump">
                <span class="fhs-hs-jump__emo">⚡</span>
                <strong>Flash Sale 4 Giờ</strong>
                <small>Săn deal chớp nhoáng</small>
            </a>
            <a href="#dong-gia-50k" class="fhs-hs-jump">
                <span class="fhs-hs-jump__emo">💰</span>
                <strong>Sách Dưới 50K</strong>
                <small>Giá hời rinh ngay</small>
            </a>
            <a href="#top-bestseller" class="fhs-hs-jump">
                <span class="fhs-hs-jump__emo">🏆</span>
                <strong>Top Bán Chạy</strong>
                <small>Tinh hoa tuyển chọn</small>
            </a>
        </nav>
    </section>

    <!-- 2. KHÔNG GIAN TRANG TRÍ GIÁNG SINH CHUẨN 100% MẪU FAHASA -->
    <?php require __DIR__ . '/partials/fahasa-noel-space.php'; ?>

    <!-- 3. VÒNG QUAY MAY MẮN — SĂN VOUCHER 100K & FREESHIP 0Đ -->
    <?php require __DIR__ . '/partials/lucky-wheel.php'; ?>

    <!-- 4. TRẠM BUFFET COUPON HỘI SÁCH ONLINE -->
    <?php if (!empty($buffetCoupons)): ?>
        <section id="buffet-coupon" class="fhs-buffet" aria-labelledby="fhsBuffetHeading">
            <div class="fhs-sec-banner fhs-sec-banner--gold">
                <div class="fhs-sec-banner__left">
                    <span class="fhs-sec-banner__emo">🎟️✨</span>
                    <div>
                        <h2 id="fhsBuffetHeading">Trạm Buffet Coupon — Lưu Mã Liền Tay, Giảm Ngay Tại Giỏ</h2>
                        <p>Tất cả mã dưới đây đều là mã thật đang mở trên hệ thống — bấm Lưu hoặc Dùng ngay để tự động gắn vào giỏ hàng!</p>
                    </div>
                </div>
                <a href="/cart" class="fhs-sec-banner__cta">Vào giỏ hàng dùng mã →</a>
            </div>

            <div class="fhs-buffet__grid">
                <?php
                $couponEmojis = ['💎', '🔥', '🎁', '🚚', '🎄', '✨'];
                foreach ($buffetCoupons as $cIdx => $cp):
                    $code = (string) $cp['code'];
                    $kind = (string) ($cp['kind'] ?? 'fixed');
                    $val = (int) ($cp['value'] ?? 0);
                    $min = (int) ($cp['minimum'] ?? 0);
                    $cap = (int) ($cp['cap'] ?? 0);
                    $emo = $couponEmojis[$cIdx % count($couponEmojis)];
                    $usedPct = 68 + (($cIdx * 7) % 26);

                    if ($kind === 'percentage') {
                        $head = "Giảm {$val}%";
                        $sub = $cap > 0 ? ('Tối đa ' . number_format($cap, 0, ',', '.') . ' ₫') : 'Mọi tựa sách';
                    } elseif ($kind === 'shipping') {
                        $head = $min === 0 ? 'Freeship 0Đ' : ('Trợ Ship ' . (int) round($val / 1000) . 'K');
                        $sub = 'Ưu đãi vận chuyển toàn quốc';
                    } else {
                        $head = 'Giảm ' . number_format($val, 0, ',', '.') . ' ₫';
                        $sub = 'Trừ trực tiếp vào hóa đơn';
                    }
                    $minLabel = $min > 0 ? ('Đơn tối thiểu ' . number_format($min, 0, ',', '.') . ' ₫') : 'Áp dụng mọi đơn từ 0 ₫';
                ?>
                    <article class="fhs-ticket">
                        <div class="fhs-ticket__stub">
                            <span class="fhs-ticket__emo" aria-hidden="true"><?= $emo ?></span>
                            <strong><?= $e($code) ?></strong>
                        </div>
                        <div class="fhs-ticket__body">
                            <h3><?= $e($head) ?></h3>
                            <p><?= $e($sub) ?> · <?= $e($minLabel) ?></p>
                            <div class="fhs-ticket__bar"><span style="width: <?= $usedPct ?>%;"></span></div>
                            <div class="fhs-ticket__foot">
                                <small>🔥 Đã lưu <?= $usedPct ?>%</small>
                                <div class="fhs-ticket__btns">
                                    <button type="button" class="fhs-ticket__copy" data-fhs-copy="<?= $e($code) ?>">Lưu mã</button>
                                    <a href="/cart?voucher=<?= $e(rawurlencode($code)) ?>" class="fhs-ticket__apply">Dùng</a>
                                </div>
                            </div>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        </section>
    <?php endif; ?>

    <!-- 5. SÂN KHẤU FLASH SALE 4 KHUNG GIỜ VÀNG -->
    <?php if (!empty($flashSlots)): ?>
        <section id="flash-khung-gio" class="fhs-stage-flash" aria-labelledby="fhsStageFlashHeading" data-fhs-flash-stage>
            <div class="fhs-stage-flash__top">
                <div class="fhs-stage-flash__brand">
                    <span class="fhs-stage-flash__bolt">⚡🔥</span>
                    <div>
                        <h2 id="fhsStageFlashHeading">Sân Khấu Flash Sale Khung Giờ Vàng</h2>
                        <p>Chốt đơn liền tay trước khi thanh lửa bán chạy chạm mốc 100%!</p>
                    </div>
                </div>
                <a href="/books?sort=sale" class="fhs-stage-flash__all">Xem toàn bộ Flash Sale →</a>
            </div>

            <div class="fhs-stage-flash__slots" role="tablist" aria-label="Các khung giờ Flash Sale">
                <?php foreach ($flashSlots as $sIdx => $slot): ?>
                    <button
                        type="button"
                        role="tab"
                        class="fhs-slot-tab<?= $sIdx === 0 ? ' is-active' : '' ?>"
                        data-fhs-slot-btn="<?= $e($slot['key']) ?>"
                        aria-selected="<?= $sIdx === 0 ? 'true' : 'false' ?>"
                    >
                        <strong><?= $e($slot['time']) ?></strong>
                        <span><?= $e($slot['status']) ?></span>
                    </button>
                <?php endforeach; ?>
            </div>

            <?php foreach ($flashSlots as $sIdx => $slot): ?>
                <div class="fhs-fest-grid" data-fhs-slot-panel="<?= $e($slot['key']) ?>"<?= $sIdx > 0 ? ' hidden' : '' ?>>
                    <?php foreach ($slot['books'] as $bk):
                        $renderFestivalBookCard($bk, $hsCsrf, true);
                    endforeach; ?>
                </div>
            <?php endforeach; ?>
        </section>
    <?php endif; ?>

    <!-- 6. GIAN HÀNG SÁCH HOT & QUÀ TẶNG DƯỚI 50.000 Đ -->
    <?php if (!empty($under50kBooks)): ?>
        <section id="dong-gia-50k" class="fhs-fest-shelf" aria-labelledby="fhsUnder50Heading">
            <div class="fhs-sec-banner fhs-sec-banner--green">
                <div class="fhs-sec-banner__left">
                    <span class="fhs-sec-banner__emo">💰🎁</span>
                    <div>
                        <h2 id="fhsUnder50Heading">Gian Hàng Giá Hời — Sách Hay &amp; Quà Xinh Chỉ Dưới 50.000 ₫</h2>
                        <p>Gom thêm vào giỏ để cán mốc 250.000 ₫ nhận Freeship tự động toàn quốc!</p>
                    </div>
                </div>
                <a href="/books?price=under-50k" class="fhs-sec-banner__cta">Xem hết dưới 50K →</a>
            </div>
            <div class="fhs-fest-grid">
                <?php foreach ($under50kBooks as $bk):
                    $renderFestivalBookCard($bk, $hsCsrf, false);
                endforeach; ?>
            </div>
        </section>
    <?php endif; ?>

    <!-- 7. TOP BESTSELLER HỘI SÁCH ONLINE -->
    <?php if (!empty($topFestivalBooks)): ?>
        <section id="top-bestseller" class="fhs-fest-shelf" aria-labelledby="fhsTopBestHeading">
            <div class="fhs-sec-banner fhs-sec-banner--red">
                <div class="fhs-sec-banner__left">
                    <span class="fhs-sec-banner__emo">🏆📚</span>
                    <div>
                        <h2 id="fhsTopBestHeading">Bảng Vàng Bestseller Hội Sách Online 2026</h2>
                        <p>Những tựa sách quốc dân được độc giả săn đón nhiều nhất mùa lễ hội năm nay.</p>
                    </div>
                </div>
                <a href="/books?sort=popular" class="fhs-sec-banner__cta">Xem bảng xếp hạng →</a>
            </div>
            <div class="fhs-fest-grid">
                <?php foreach ($topFestivalBooks as $bk):
                    $renderFestivalBookCard($bk, $hsCsrf, true);
                endforeach; ?>
            </div>
        </section>
    <?php endif; ?>
</div>
