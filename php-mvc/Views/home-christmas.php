<?php
$noelTabs = [
    [
        'key' => 'featured',
        'label' => 'Nổi bật Noel',
        'href' => '/books?collection=gift',
        'items' => array_slice($this->catalog->browse('', '', 'popular', 1, ['excludeCategory' => Catalog::TOY_CATEGORY])['books'], 0, 4),
    ],
    [
        'key' => 'van-hoc',
        'label' => 'Văn Học',
        'href' => Catalog::categoryUrl('Văn Học'),
        'items' => array_slice($this->catalog->browse('', 'Văn Học', 'popular')['books'], 0, 4),
    ],
    [
        'key' => 'thieu-nhi',
        'label' => 'Thiếu Nhi',
        'href' => Catalog::categoryUrl('Sách Thiếu Nhi'),
        'items' => array_slice($this->catalog->browse('', 'Sách Thiếu Nhi', 'popular')['books'], 0, 4),
    ],
    [
        'key' => 'ky-nang',
        'label' => 'Kỹ Năng',
        'href' => Catalog::categoryUrl('Tâm Lý - Kỹ Năng'),
        'items' => array_slice($this->catalog->browse('', 'Tâm Lý - Kỹ Năng', 'popular')['books'], 0, 4),
    ],
    [
        'key' => 'mo-hinh',
        'label' => 'MÔ HÌNH',
        'href' => '/mo-hinh',
        'items' => array_slice($this->catalog->browse('', Catalog::TOY_CATEGORY, 'popular')['books'], 0, 4),
    ],
];

$snowFlakes = [
    ['x' => '5%',  'sz' => '6px', 'dur' => '8.5s',  'delay' => '-1.2s', 'op' => '0.8'],
    ['x' => '13%', 'sz' => '8px', 'dur' => '10.2s', 'delay' => '-4.5s', 'op' => '0.68'],
    ['x' => '21%', 'sz' => '5px', 'dur' => '7.8s',  'delay' => '-2.1s', 'op' => '0.75'],
    ['x' => '31%', 'sz' => '7px', 'dur' => '9.4s',  'delay' => '-5.8s', 'op' => '0.72'],
    ['x' => '41%', 'sz' => '6px', 'dur' => '11.0s', 'delay' => '-0.7s', 'op' => '0.65'],
    ['x' => '52%', 'sz' => '8px', 'dur' => '8.9s',  'delay' => '-3.6s', 'op' => '0.82'],
    ['x' => '62%', 'sz' => '5px', 'dur' => '9.7s',  'delay' => '-6.2s', 'op' => '0.7'],
    ['x' => '72%', 'sz' => '7px', 'dur' => '10.5s', 'delay' => '-1.9s', 'op' => '0.78'],
    ['x' => '82%', 'sz' => '6px', 'dur' => '8.2s',  'delay' => '-4.1s', 'op' => '0.74'],
    ['x' => '91%', 'sz' => '8px', 'dur' => '9.8s',  'delay' => '-2.8s', 'op' => '0.76'],
    ['x' => '96%', 'sz' => '5px', 'dur' => '8.6s',  'delay' => '-5.0s', 'op' => '0.66'],
];

$noelGlints = [
    ['x' => '11%', 'y' => '18%', 'sz' => '14px', 'dur' => '3.4s', 'delay' => '-0.4s'],
    ['x' => '28%', 'y' => '8%',  'sz' => '12px', 'dur' => '4.2s', 'delay' => '-1.9s'],
    ['x' => '74%', 'y' => '9%',  'sz' => '15px', 'dur' => '3.7s', 'delay' => '-1.1s'],
    ['x' => '92%', 'y' => '22%', 'sz' => '12px', 'dur' => '4.4s', 'delay' => '-2.7s'],
    ['x' => '48%', 'y' => '88%', 'sz' => '13px', 'dur' => '3.9s', 'delay' => '-0.8s'],
];
?>
<link rel="stylesheet" href="/home-christmas.css?v=2">

<section class="sh-noel" aria-labelledby="sh-noel-heading" data-sh-noel>
    <!-- ÔNG GIÀ NOEL 3D VÁC TÚI QUÀ LỚN PHÍA TRÊN VIỀN ĐỎ -->
    <div class="sh-noel__santa-crown" aria-hidden="true">
        <picture>
            <source type="image/webp" srcset="/christmas/santa-3d.webp">
            <img src="/christmas/santa-3d.png" alt="" width="863" height="658" loading="eager" decoding="async">
        </picture>
    </div>

    <div class="sh-noel__shell">
        <!-- TUYẾT RƠI NHẸ & HẠT ÁNH SÁNG VÀNG LẤP LÁNH BÊN TRONG SECTION -->
        <div class="sh-noel__fx" aria-hidden="true">
            <?php foreach ($snowFlakes as $fl): ?>
                <span class="sh-noel__flake" style="--x:<?= $e($fl['x']) ?>;--sz:<?= $e($fl['sz']) ?>;--dur:<?= $e($fl['dur']) ?>;--delay:<?= $e($fl['delay']) ?>;--op:<?= $e($fl['op']) ?>;"></span>
            <?php endforeach; ?>
            <?php foreach ($noelGlints as $gl): ?>
                <span class="sh-noel__glint" style="--x:<?= $e($gl['x']) ?>;--y:<?= $e($gl['y']) ?>;--sz:<?= $e($gl['sz']) ?>;--dur:<?= $e($gl['dur']) ?>;--delay:<?= $e($gl['delay']) ?>;">
                    <svg viewBox="0 0 24 24"><path d="M12 1.5Q13.3 10.7 22.5 12Q13.3 13.3 12 22.5Q10.7 13.3 1.5 12Q10.7 10.7 12 1.5Z"/></svg>
                </span>
            <?php endforeach; ?>
        </div>

        <!-- DÂY ĐÈN LED GIÁNG SINH NHẤP NHÁY -->
        <div class="sh-noel__lights-bar" aria-hidden="true">
            <svg viewBox="0 0 1200 44" preserveAspectRatio="none" class="sh-noel__lights-svg">
                <path d="M0 6 Q150 34 300 10 T600 10 T900 10 T1200 6" fill="none" stroke="#185c32" stroke-width="2.5"/>
                <g class="sh-noel__bulb-a">
                    <circle cx="75" cy="19" r="5" fill="#ffe27a"/>
                    <circle cx="225" cy="18" r="5" fill="#e11d2a"/>
                    <circle cx="375" cy="17" r="5" fill="#22c55e"/>
                    <circle cx="675" cy="17" r="5" fill="#ffe27a"/>
                    <circle cx="825" cy="18" r="5" fill="#e11d2a"/>
                    <circle cx="1125" cy="18" r="5" fill="#ffe27a"/>
                </g>
                <g class="sh-noel__bulb-b">
                    <circle cx="150" cy="22" r="5" fill="#22c55e"/>
                    <circle cx="300" cy="12" r="5" fill="#ffe27a"/>
                    <circle cx="450" cy="4" r="4.5" fill="#e11d2a"/>
                    <circle cx="750" cy="4" r="4.5" fill="#22c55e"/>
                    <circle cx="900" cy="12" r="5" fill="#ffe27a"/>
                    <circle cx="1050" cy="22" r="5" fill="#e11d2a"/>
                </g>
            </svg>
        </div>

        <!-- VÒNG HOA NGUYỆT QUẾ, CHUÔNG VÀNG & QUẢ CHÂU HAI GÓC TRÊN -->
        <div class="sh-noel__corner-ornament sh-noel__corner-ornament--left" aria-hidden="true">
            <svg viewBox="0 0 64 64" class="sh-noel__wreath-svg">
                <circle cx="32" cy="34" r="21" fill="none" stroke="#166534" stroke-width="11"/>
                <circle cx="32" cy="34" r="21" fill="none" stroke="#228b4d" stroke-width="6" stroke-dasharray="6 5"/>
                <circle cx="17" cy="24" r="3" fill="#dc2626"/>
                <circle cx="47" cy="26" r="3" fill="#f5c451"/>
                <circle cx="23" cy="51" r="3" fill="#f5c451"/>
                <circle cx="42" cy="49" r="3" fill="#dc2626"/>
                <path d="M22 14 C16 6 26 4 32 13 C38 4 48 6 42 14 L32 18 Z" fill="#c91822"/>
            </svg>
            <svg viewBox="0 0 30 44" class="sh-noel__bauble">
                <line x1="15" y1="0" x2="15" y2="12" stroke="#eab308" stroke-width="1.5"/>
                <circle cx="15" cy="27" r="12" fill="#d91822" stroke="#f6c959" stroke-width="1.5"/>
                <circle cx="11" cy="22" r="3" fill="#ffffff" opacity="0.5"/>
            </svg>
        </div>

        <div class="sh-noel__corner-ornament sh-noel__corner-ornament--right" aria-hidden="true">
            <svg viewBox="0 0 30 44" class="sh-noel__bauble">
                <line x1="15" y1="0" x2="15" y2="12" stroke="#eab308" stroke-width="1.5"/>
                <circle cx="15" cy="27" r="12" fill="#eab308" stroke="#fff7d6" stroke-width="1.5"/>
                <circle cx="11" cy="22" r="3" fill="#ffffff" opacity="0.6"/>
            </svg>
            <svg viewBox="0 0 64 64" class="sh-noel__bells-svg">
                <path d="M24 14 C18 14 14 20 12 34 L6 42 H32 L28 34 C28 22 26 14 24 14 Z" fill="#eab308" stroke="#fff2b2" stroke-width="1.4" transform="rotate(-12 20 26)"/>
                <path d="M40 14 C34 14 32 22 32 34 L28 42 H54 L48 34 C46 20 42 14 40 14 Z" fill="#f5c451" stroke="#fff2b2" stroke-width="1.4" transform="rotate(12 42 26)"/>
                <path d="M22 14 C16 6 26 4 32 12 C38 4 48 6 42 14 Z" fill="#c91822"/>
            </svg>
        </div>

        <!-- TIÊU ĐỀ KHU VỰC NOEL -->
        <header class="sh-noel__head">
            <div class="sh-noel__head-title">
                <span class="sh-noel__head-badge">❄️ GIÁNG SINH 2026</span>
                <h2 id="sh-noel-heading">Không Gian Quà Tặng &amp; <span>Sách Hay Mùa Noel</span></h2>
            </div>
        </header>

        <!-- BỐ CỤC CHÍNH: BÊN TRÁI BANNER LỚN · BÊN PHẢI DANH MỤC & SẢN PHẨM THẬT -->
        <div class="sh-noel__main">
            <!-- BÊN TRÁI: BANNER HÌNH ẢNH GIÁNG SINH LỚN -->
            <div class="sh-noel__banner-col">
                <div class="sh-noel__reindeer-deco" aria-hidden="true">
                    <picture>
                        <source type="image/webp" srcset="/christmas/reindeer-3d.webp">
                        <img src="/christmas/reindeer-3d.png" alt="" width="288" height="437" loading="lazy" decoding="async">
                    </picture>
                </div>

                <article class="sh-noel__banner-card">
                    <picture>
                        <source type="image/webp" srcset="/christmas/noel-banner.webp">
                        <img
                            src="/christmas/noel-banner.jpg"
                            alt="Không gian Giáng Sinh ấm áp tại Nhà sách Sách Hay với cây thông Noel và quà tặng sách"
                            width="1280"
                            height="800"
                            class="sh-noel__banner-img"
                            loading="lazy"
                            decoding="async"
                        >
                    </picture>

                    <div class="sh-noel__banner-overlay">
                        <span class="sh-noel__banner-kicker">🎄 MÙA LỄ HỘI TRI THỨC</span>
                        <h3>Trao Cuốn Sách Hay — Gửi Yêu Thương Đêm Giáng Sinh</h3>
                        <p>
                            Tuyển tập đầu sách bán chạy, bộ sách thiếu nhi rực rỡ và mô hình sưu tầm chính hãng được gói ghém chỉn chu cho mùa Noel.
                        </p>
                        <a href="/giang-sinh" class="sh-noel__banner-cta">
                            Khám phá trang Giáng Sinh →
                        </a>
                    </div>
                </article>
            </div>

            <!-- BÊN PHẢI: CÁC DANH MỤC & SẢN PHẨM THẬT TỪ WEBSITE -->
            <div class="sh-noel__showcase-col">
                <div class="sh-noel__cat-bar">
                    <div class="sh-noel__cat-tabs" role="tablist" aria-label="Danh mục nổi bật Giáng Sinh">
                        <?php foreach ($noelTabs as $tIdx => $tab): ?>
                            <button
                                type="button"
                                role="tab"
                                class="sh-noel__cat-tab<?= $tIdx === 0 ? ' is-active' : '' ?>"
                                data-noel-tab="<?= $e($tab['key']) ?>"
                                data-noel-href="<?= $e($tab['href']) ?>"
                                aria-selected="<?= $tIdx === 0 ? 'true' : 'false' ?>"
                            >
                                <?= $e($tab['label']) ?>
                            </button>
                        <?php endforeach; ?>
                    </div>
                    <a href="/books?collection=gift" class="sh-noel__more-link" data-noel-more>Xem thêm →</a>
                </div>

                <div class="sh-noel__products-wrap">
                    <?php foreach ($noelTabs as $tIdx => $tab): ?>
                        <div
                            class="sh-noel__product-grid"
                            data-noel-panel="<?= $e($tab['key']) ?>"
                            <?= $tIdx > 0 ? 'hidden' : '' ?>
                        >
                            <?php foreach ($tab['items'] as $nBook):
                                $nDet = Catalog::details($nBook);
                                $nOrig = (int) ($nDet['originalPrice'] ?? 0);
                                $nPrice = (int) ($nBook['price'] ?? 0);
                                $nDisc = $nOrig > $nPrice ? (int) round(100 * (1 - $nPrice / $nOrig)) : 0;
                                $nCat = (string) ($nDet['categoryName'] ?? '');
                                $nCover = (string) ($nBook['cover_path'] ?? '');
                                $nWebp = Catalog::webpAlternate($nCover);
                                [$nW, $nH] = Catalog::imageDimensions($nCover);
                            ?>
                                <article class="sh-noel__card">
                                    <a href="/books/<?= $e($nBook['id']) ?>" class="sh-noel__card-link">
                                        <div class="sh-noel__card-thumb">
                                            <?php if ($nDisc > 0): ?>
                                                <span class="sh-noel__card-badge">-<?= $nDisc ?>%</span>
                                            <?php endif; ?>
                                            <picture>
                                                <?php if ($nWebp): ?><source type="image/webp" srcset="<?= $e($nWebp) ?>"><?php endif; ?>
                                                <img src="<?= $e($nCover) ?>" alt="<?= $e($nBook['title']) ?>" width="<?= $nW ?>" height="<?= $nH ?>" loading="lazy" decoding="async">
                                            </picture>
                                        </div>
                                        <span class="sh-noel__card-cat"><?= $e($nCat === Catalog::TOY_CATEGORY ? 'MÔ HÌNH' : $nCat) ?></span>
                                        <h3 class="sh-noel__card-title"><?= $e($nBook['title']) ?></h3>
                                        <div class="sh-noel__card-price-row">
                                            <span class="sh-noel__price"><?= $money($nPrice) ?></span>
                                            <?php if ($nDisc > 0): ?>
                                                <del class="sh-noel__orig"><?= $money($nOrig) ?></del>
                                            <?php endif; ?>
                                        </div>
                                    </a>
                                </article>
                            <?php endforeach; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>

        <!-- PHÍA DƯỚI: BANNER KHUYẾN MÃI GIÁNG SINH + HỘP QUÀ NỔI & NGƯỜI TUYẾT 3D -->
        <div class="sh-noel__promo">
            <div class="sh-noel__promo-left">
                <svg viewBox="0 0 64 64" class="sh-noel__gift-float" aria-hidden="true">
                    <rect x="10" y="24" width="44" height="34" rx="5" fill="#ffe28c"/>
                    <rect x="6" y="16" width="52" height="12" rx="4" fill="#fff2b2"/>
                    <rect x="28" y="16" width="8" height="42" fill="#c91822"/>
                    <path d="M32 16 C20 4 10 10 24 17 C38 10 44 4 32 16 Z" fill="#c91822"/>
                </svg>
                <div class="sh-noel__promo-copy">
                    <strong>Ưu Đãi Quà Tặng Giáng Sinh · Freeship từ 250.000 ₫</strong>
                    <span>Áp dụng thêm mã ưu đãi thật đang mở tại Sách Hay khi thanh toán:</span>
                </div>
            </div>

            <div class="sh-noel__promo-vouchers" role="group" aria-label="Mã giảm giá nhanh">
                <button type="button" class="sh-noel__voucher-btn" data-noel-copy="SACHHAY20K">
                    SACHHAY20K <small>Giảm 20k</small>
                </button>
                <button type="button" class="sh-noel__voucher-btn" data-noel-copy="GIAM15">
                    GIAM15 <small>Giảm 15%</small>
                </button>
                <button type="button" class="sh-noel__voucher-btn" data-noel-copy="FREESHIP">
                    FREESHIP <small>Ship 25k</small>
                </button>
            </div>

            <div class="sh-noel__promo-actions">
                <a href="/books?sort=sale" class="sh-noel__promo-cta">Săn Sale Noel</a>
                <a href="/account#vouchers" class="sh-noel__promo-sublink">Kho Voucher →</a>
            </div>

            <div class="sh-noel__snowman-deco" aria-hidden="true">
                <picture>
                    <source type="image/webp" srcset="/christmas/snowman-3d.webp">
                    <img src="/christmas/snowman-3d.png" alt="" width="311" height="418" loading="lazy" decoding="async">
                </picture>
            </div>
        </div>
    </div>
</section>

<script src="/home-christmas.js?v=1" defer></script>
