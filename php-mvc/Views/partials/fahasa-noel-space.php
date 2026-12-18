<?php
/**
 * Khu vực "Không gian trang trí Giáng Sinh" chuẩn 100% thiết kế mẫu Fahasa:
 * - Dải vòng thông tuyết + đèn dây vàng + 2 cây thông + mascot tuần lộc đeo kính ôm hộp quà tràn viền trên
 * - Khung trắng bo góc viền xanh thông (#2b6e24)
 * - Cột trái: Ảnh phòng khách Noel tương tác gắn thẻ ảnh sản phẩm (Shoppable Room Pins) + chấm chuyển cảnh
 * - Cột phải: 5 thẻ danh mục có ảnh thật + Kệ trượt "Sản phẩm bán chạy" có nút giỏ hàng tròn + Banner xanh ngọc lục bảo hộp quà đỏ
 * Tuân thủ strict CSP: 0 inline JS handlers, 0 View SQL.
 */
$fhsNoelItems = is_array($noelDecorItems ?? null) ? $noelDecorItems : [];
if ($fhsNoelItems === []) {
    return;
}
$fhsById = [];
foreach ($fhsNoelItems as $ni) {
    $fhsById[(string) $ni['id']] = $ni;
}

$fhsCategories = [
    ['key' => 'cay-thong',     'label' => 'Cây Thông Noel',     'img' => '/christmas/real/cc-tree-pe-180.webp'],
    ['key' => 'thu-bong',      'label' => 'Thú Bông',           'img' => '/christmas/real/moji-plush-santa.webp'],
    ['key' => 'qua-cau-tuyet', 'label' => 'Quả Cầu Tuyết',      'img' => '/christmas/real/moji-snow-globe-1.webp'],
    ['key' => 'day-den',       'label' => 'Dây Đèn Trang Trí',  'img' => '/christmas/real/cc-garland-180.webp'],
    ['key' => 'set-go',        'label' => 'Set Gỗ Dựng Tường',  'img' => '/christmas/real/moji-wood-reindeer-set.webp'],
];

$fhsRoomScenes = [
    [
        'img' => '/christmas/fahasa/room-scene-1.webp',
        'alt' => 'Không gian phòng khách trang trí Giáng Sinh ấm áp với cây thông phủ tuyết, thú bông Ông Già Noel, quả cầu tuyết và sách tranh',
        'pins' => [
            ['id' => 'noel-01', 'x' => '23%', 'y' => '43%'],
            ['id' => 'noel-04', 'x' => '15%', 'y' => '64%'],
            ['id' => 'noel-05', 'x' => '54%', 'y' => '45%'],
            ['id' => 'noel-03', 'x' => '43%', 'y' => '75%'],
            ['id' => 'noel-02', 'x' => '77%', 'y' => '64%'],
            ['id' => 'noel-10', 'x' => '57%', 'y' => '86%'],
        ],
    ],
    [
        'img' => '/christmas/v2/ba-room-after.webp',
        'alt' => 'Góc phòng khách đón Giáng Sinh với vòng nguyệt quế cửa sổ, dây thông đèn vàng và quà tặng dưới gốc thông',
        'pins' => [
            ['id' => 'noel-09', 'x' => '50%', 'y' => '33%'],
            ['id' => 'noel-06', 'x' => '76%', 'y' => '52%'],
            ['id' => 'noel-07', 'x' => '19%', 'y' => '67%'],
        ],
    ],
    [
        'img' => '/christmas/v2/bento-center-tree.webp',
        'alt' => 'Góc cây thông Noel lung linh ánh đèn và bộ quà tặng sách mùa lễ hội',
        'pins' => [
            ['id' => 'noel-06', 'x' => '48%', 'y' => '42%'],
            ['id' => 'noel-08', 'x' => '32%', 'y' => '72%'],
            ['id' => 'noel-10', 'x' => '68%', 'y' => '74%'],
        ],
    ],
];
$fhsCsrf = (string) ($csrf ?? '');
?>
<section class="fhs-noel" aria-labelledby="fhsNoelHeading" data-fhs-noel>
    <!-- Vòng thông tuyết + đèn dây vàng + 2 cây thông + Mascot tuần lộc đeo kính ôm hộp quà trên đỉnh viền -->
    <div class="fhs-noel__crown" aria-hidden="true">
        <img src="/christmas/fahasa/crown-garland.webp" alt="" width="1200" height="350" decoding="async">
    </div>

    <div class="fhs-noel__box">
        <div class="fhs-noel__grid">
            <!-- CỘT TRÁI: TIÊU ĐỀ + ẢNH PHÒNG KHÁCH GẮN THẺ SẢN PHẨM TƯƠNG TÁC -->
            <div class="fhs-noel__left">
                <header class="fhs-noel__header">
                    <span class="fhs-noel__icon-badge" aria-hidden="true">🎅</span>
                    <div class="fhs-noel__title-group">
                        <h2 id="fhsNoelHeading">Không gian trang trí Giáng Sinh 🎄✨</h2>
                        <p>Cùng Phúc Thịnh biến ngôi nhà của bạn thành một thế giới Giáng Sinh ấm áp.</p>
                    </div>
                </header>

                <div class="fhs-noel__room-wrap">
                    <?php foreach ($fhsRoomScenes as $scIdx => $scene): ?>
                        <div class="fhs-noel__room-slide" data-fhs-room-slide="<?= $scIdx ?>"<?= $scIdx > 0 ? ' hidden' : '' ?>>
                            <img src="<?= $e($scene['img']) ?>" alt="<?= $e($scene['alt']) ?>" width="1040" height="585" class="fhs-noel__room-img" decoding="async"<?= $scIdx > 0 ? ' loading="lazy"' : '' ?>>

                            <?php foreach ($scene['pins'] as $pIdx => $pin):
                                $pItem = $fhsById[$pin['id']] ?? null;
                                if (!$pItem) continue;
                                $pDet = Catalog::details($pItem);
                                $pOrig = (int) ($pDet['originalPrice'] ?? 0);
                                $pPrice = (int) ($pItem['price'] ?? 0);
                            ?>
                                <button
                                    type="button"
                                    class="fhs-noel__pin<?= ($scIdx === 0 && $pIdx === 0) ? ' is-selected' : '' ?>"
                                    style="left: <?= $e($pin['x']) ?>; top: <?= $e($pin['y']) ?>;"
                                    data-fhs-pin="<?= $e($pItem['id']) ?>"
                                    data-pin-title="<?= $e($pItem['title']) ?>"
                                    data-pin-price="<?= $e($money($pPrice)) ?>"
                                    data-pin-orig="<?= $pOrig > $pPrice ? $e($money($pOrig)) : '' ?>"
                                    data-pin-cover="<?= $e($pItem['cover_path']) ?>"
                                    data-pin-url="/books/<?= $e($pItem['id']) ?>"
                                    aria-label="Xem nhanh <?= $e($pItem['title']) ?> — <?= $e($money($pPrice)) ?>"
                                >
                                    <img src="<?= $e($pItem['cover_path']) ?>" alt="" width="44" height="44" decoding="async">
                                </button>
                            <?php endforeach; ?>
                        </div>
                    <?php endforeach; ?>

                    <!-- Hộp xem & mua nhanh ngay trên góc phòng khi bấm vào thẻ ảnh sản phẩm -->
                    <?php
                    $initItem = $fhsById['noel-01'] ?? $fhsNoelItems[0];
                    $initDet = Catalog::details($initItem);
                    $initOrig = (int) ($initDet['originalPrice'] ?? 0);
                    $initPrice = (int) ($initItem['price'] ?? 0);
                    ?>
                    <div class="fhs-noel__pin-popover" data-fhs-popover hidden>
                        <img src="<?= $e($initItem['cover_path']) ?>" alt="" width="52" height="52" data-fhs-pop-img>
                        <div class="fhs-noel__pop-meta">
                            <a href="/books/<?= $e($initItem['id']) ?>" data-fhs-pop-link><?= $e($initItem['title']) ?></a>
                            <div class="fhs-noel__pop-prices">
                                <strong data-fhs-pop-price><?= $money($initPrice) ?></strong>
                                <del data-fhs-pop-orig<?= $initOrig > $initPrice ? '' : ' hidden' ?>><?= $initOrig > $initPrice ? $money($initOrig) : '' ?></del>
                            </div>
                        </div>
                        <form action="/cart" method="post" class="fhs-noel__pop-form">
                            <input type="hidden" name="csrf" value="<?= $e($fhsCsrf) ?>">
                            <input type="hidden" name="action" value="add">
                            <input type="hidden" name="book" value="<?= $e($initItem['id']) ?>" data-fhs-pop-input>
                            <input type="hidden" name="quantity" value="1">
                            <button type="submit" class="fhs-noel__mini-cart" aria-label="Thêm ngay vào giỏ hàng">🛒</button>
                        </form>
                        <button type="button" class="fhs-noel__pop-close" data-fhs-pop-close aria-label="Đóng thẻ xem nhanh">×</button>
                    </div>

                    <!-- Chấm phân trang viên thuốc đỏ & chấm tròn trắng đúng y mẫu Fahasa -->
                    <div class="fhs-noel__room-dots" role="tablist" aria-label="Chọn góc phòng Giáng Sinh">
                        <?php foreach ($fhsRoomScenes as $scIdx => $_): ?>
                            <button
                                type="button"
                                role="tab"
                                class="fhs-noel__rdot<?= $scIdx === 0 ? ' is-active' : '' ?>"
                                data-fhs-room-dot="<?= $scIdx ?>"
                                aria-selected="<?= $scIdx === 0 ? 'true' : 'false' ?>"
                                aria-label="Góc phòng Giáng Sinh <?= $scIdx + 1 ?>"
                            ></button>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>

            <!-- CỘT PHẢI: 5 THẺ DANH MỤC HÌNH ẢNH + KỆ SẢN PHẨM BÁN CHẠY + BANNER HỘP QUÀ XANH NGỌC -->
            <div class="fhs-noel__right">
                <div class="fhs-noel__cats" role="tablist" aria-label="Nhóm sản phẩm trang trí Giáng Sinh">
                    <?php foreach ($fhsCategories as $cat): ?>
                        <button
                            type="button"
                            role="tab"
                            class="fhs-noel__cat-card"
                            data-fhs-cat="<?= $e($cat['key']) ?>"
                            aria-selected="false"
                        >
                            <span class="fhs-noel__cat-thumb">
                                <img src="<?= $e($cat['img']) ?>" alt="" width="76" height="76" decoding="async">
                            </span>
                            <span class="fhs-noel__cat-name"><?= $e($cat['label']) ?></span>
                        </button>
                    <?php endforeach; ?>
                </div>

                <div class="fhs-noel__best-head">
                    <h3>🔥 Sản phẩm bán chạy</h3>
                    <div class="fhs-noel__best-controls">
                        <button type="button" class="fhs-noel__FilterReset" data-fhs-cat="all" hidden>Xem tất cả (<?= count($fhsNoelItems) ?>)</button>
                        <button type="button" class="fhs-noel__nav-btn" data-fhs-scroll="-1" aria-label="Trượt sang trái">‹</button>
                        <button type="button" class="fhs-noel__nav-btn" data-fhs-scroll="1" aria-label="Trượt sang phải">›</button>
                    </div>
                </div>

                <div class="fhs-noel__track" data-fhs-track>
                    <?php foreach ($fhsNoelItems as $item):
                        $det = Catalog::details($item);
                        $orig = (int) ($det['originalPrice'] ?? 0);
                        $price = (int) ($item['price'] ?? 0);
                        $disc = ($orig > $price && $orig > 0) ? (int) round(100 * (1 - $price / $orig)) : 0;
                        $sold = (int) ($item['sold_count'] ?? 0);
                        $stock = (int) ($item['stock'] ?? 0);
                        $group = (string) ($det['noelGroup'] ?? 'cay-thong');
                    ?>
                        <article class="fhs-noel__pcard" data-fhs-item="<?= $e($item['id']) ?>" data-fhs-group="<?= $e($group) ?>">
                            <a href="/books/<?= $e($item['id']) ?>" class="fhs-noel__pthumb">
                                <?php if ($disc > 0): ?>
                                    <span class="fhs-noel__pdisc">-<?= $disc ?>%</span>
                                <?php endif; ?>
                                <img src="<?= $e($item['cover_path']) ?>" alt="<?= $e($item['title']) ?>" width="180" height="180" loading="lazy" decoding="async">
                                <span class="fhs-noel__pinset" aria-hidden="true">
                                    <img src="<?= $e($item['cover_path']) ?>" alt="" width="44" height="44" loading="lazy" decoding="async">
                                </span>
                            </a>

                            <h4 class="fhs-noel__ptitle">
                                <a href="/books/<?= $e($item['id']) ?>"><?= $e($item['title']) ?></a>
                            </h4>

                            <div class="fhs-noel__pprices">
                                <strong class="fhs-noel__pnow"><?= $money($price) ?></strong>
                                <?php if ($disc > 0): ?>
                                    <del class="fhs-noel__porig"><?= $money($orig) ?></del>
                                <?php endif; ?>
                            </div>

                            <div class="fhs-noel__pfoot">
                                <span class="fhs-noel__psold">Đã bán <?= number_format($sold, 0, ',', '.') ?></span>
                                <?php if ($stock > 0): ?>
                                    <form action="/cart" method="post" class="fhs-noel__pform">
                                        <input type="hidden" name="csrf" value="<?= $e($fhsCsrf) ?>">
                                        <input type="hidden" name="action" value="add">
                                        <input type="hidden" name="book" value="<?= $e($item['id']) ?>">
                                        <input type="hidden" name="quantity" value="1">
                                        <button type="submit" class="fhs-noel__pcart-btn" aria-label="Thêm <?= $e($item['title']) ?> vào giỏ hàng">
                                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                <circle cx="9" cy="20" r="1.6"/><circle cx="18" cy="20" r="1.6"/>
                                                <path d="M2.5 4h2.2l2.3 11a1.8 1.8 0 0 0 1.8 1.4h8.6a1.8 1.8 0 0 0 1.7-1.3L21 7H6"/>
                                            </svg>
                                        </button>
                                    </form>
                                <?php endif; ?>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>

                <!-- Banner xanh ngọc lục bảo đậm + Hộp quà đỏ nơ vàng + nút Xem thêm đỏ rực đúng chuẩn Fahasa -->
                <div class="fhs-noel__dealbar">
                    <div class="fhs-noel__deal-left">
                        <span class="fhs-noel__deal-icon" aria-hidden="true">🎁</span>
                        <div class="fhs-noel__deal-copy">
                            <strong>Ưu đãi đặc biệt mùa Giáng Sinh ✨</strong>
                            <span>Giảm đến 50% sản phẩm trang trí &amp; tặng 3 lượt Vòng Quay May Mắn</span>
                        </div>
                    </div>

                    <div class="fhs-noel__deal-right">
                        <svg class="fhs-noel__deal-giftart" viewBox="0 0 96 76" aria-hidden="true">
                            <circle cx="16" cy="20" r="2.2" fill="#9bd7c0" opacity="0.6"/>
                            <circle cx="78" cy="14" r="2" fill="#fde68a" opacity="0.7"/>
                            <path d="M20 62 C12 58 10 49 18 47 C15 41 23 37 28 44 Z" fill="#1d8058"/>
                            <circle cx="24" cy="60" r="4.5" fill="#e11d2a"/>
                            <circle cx="31" cy="63" r="4" fill="#be123c"/>
                            <g transform="translate(48 42) rotate(-14)">
                                <rect x="-20" y="-12" width="40" height="30" rx="4" fill="#dc2626"/>
                                <rect x="-22" y="-18" width="44" height="9" rx="3" fill="#ef4444"/>
                                <rect x="-4" y="-18" width="8" height="36" fill="#fbbf24"/>
                                <rect x="-20" y="-2" width="40" height="6" fill="#f59e0b"/>
                                <path d="M0 -18 C-14 -31 -22 -20 -6 -16 C10 -20 14 -31 0 -18 Z" fill="#fde047" stroke="#d97706" stroke-width="1.4"/>
                            </g>
                        </svg>
                        <a href="/hoi-sach-online?fhs_campaign=homepageicon" class="fhs-noel__deal-cta">
                            Xem thêm <span aria-hidden="true">➜</span>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>
