<?php
$bp = is_array($buildingPayload ?? null) ? $buildingPayload : [];
$floors = is_array($bp['floors'] ?? null) ? $bp['floors'] : [];
$cafePairings = is_array($bp['cafePairings'] ?? null) ? $bp['cafePairings'] : [];
$totalSkus = (int) ($bp['totalSkus'] ?? 0);
$totalUnits = (int) ($bp['totalUnits'] ?? 0);
$figureCount = (int) ($bp['figureCount'] ?? 45);
$stationeryCount = (int) ($bp['stationeryCount'] ?? 47);
$facadePlate = (string) ($bp['facadePlate'] ?? '/building/plates/facade.webp?v=8');
$facadeRoiPlate = (string) ($bp['facadeRoiPlate'] ?? '/building/plates/facade-roi.webp?v=8');
$cutawayPlate = (string) ($bp['cutawayPlate'] ?? '/building/plates/cutaway.webp?v=8');

$payloadJson = json_encode(
    $bp,
    JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP
);
?>
<div class="ptb-app" data-ptb-app data-lighting="day">
    <!-- 1. THANH ĐIỀU HƯỚNG KIẾN TRÚC CỐ ĐỊNH -->
    <header class="ptb-topbar" data-ptb-topbar>
        <div class="ptb-topbar__left">
            <a href="/" class="ptb-brand" aria-label="Về trang chủ Nhà sách Phúc Thịnh">
                <span class="ptb-brand__crest" aria-hidden="true">
                    <svg width="26" height="26" viewBox="0 0 32 32" fill="none">
                        <path d="M4 8.5C8.5 7 13 8.2 16 11C19 8.2 23.5 7 28 8.5V24.5C23.5 23 19 24.2 16 27C13 24.2 8.5 23 4 24.5V8.5Z" stroke="currentColor" stroke-width="2.1" stroke-linejoin="round"/>
                        <path d="M16 11V27" stroke="currentColor" stroke-width="2"/>
                        <path d="M7 27.5C12.5 25.5 19.5 25.5 25 27.5" stroke="#b8894a" stroke-width="1.8" stroke-linecap="round"/>
                    </svg>
                </span>
                <span class="ptb-brand__text">
                    <small>TÒA NHÀ FLAGSHIP 6 TẦNG</small>
                    <strong>NHÀ SÁCH PHÚC THỊNH</strong>
                </span>
            </a>
            <nav class="ptb-backlinks" aria-label="Lối tắt cửa hàng">
                <a href="/" class="ptb-chip-link">← Trang chủ</a>
                <a href="/books" class="ptb-chip-link">Kho sách</a>
                <a href="#ptb-floor-4" class="ptb-chip-link ptb-chip-link--accent" data-ptb-jump="#ptb-floor-4">Mô Hình (<?= $figureCount ?>)</a>
                <a href="#ptb-floor-5" class="ptb-chip-link ptb-chip-link--accent" data-ptb-jump="#ptb-floor-5">Dụng Cụ Học Tập</a>
                <a href="/cafe" class="ptb-chip-link ptb-chip-link--accent">☕ Café &amp; Bánh Ngọt</a>
                <a href="/manga" class="ptb-chip-link">Manga</a>
            </nav>
        </div>

        <div class="ptb-topbar__center" aria-live="polite">
            <span class="ptb-live-floor__dot" aria-hidden="true"></span>
            <span class="ptb-live-floor__code" data-ptb-active-code>G</span>
            <span class="ptb-live-floor__sep" aria-hidden="true">·</span>
            <span class="ptb-live-floor__name" data-ptb-active-name>Quảng Trường Đại Lộ &amp; Mặt Tiền Kính</span>
            <span class="ptb-live-floor__elev" data-ptb-active-elev>0.0m</span>
        </div>

        <div class="ptb-topbar__right">
            <button type="button" class="ptb-tool-btn" data-ptb-open-cutaway aria-haspopup="dialog" aria-controls="ptb-cutaway-modal">
                <span aria-hidden="true">🏛️</span>
                <span>Mặt cắt 6 tầng</span>
            </button>
            <button type="button" class="ptb-tool-btn" data-ptb-lighting-toggle aria-pressed="false" title="Chuyển chế độ ánh sáng Ban ngày / Hoàng hôn ấm 2700K">
                <span data-ptb-lighting-icon aria-hidden="true">☀️</span>
                <span data-ptb-lighting-label>Nắng tự nhiên</span>
            </button>
            <a href="/cart" class="ptb-cart-pill" aria-label="Xem giỏ hàng">
                <span aria-hidden="true">🛒</span>
                <span>Giỏ hàng</span>
                <b class="ptb-cart-count" data-cart-badge style="<?= ($cartCount ?? 0) > 0 ? '' : 'display:none;' ?>"><?= (int) ($cartCount ?? 0) ?></b>
            </a>
        </div>
    </header>

    <!-- 2. THANG MÁY KÍNH TOÀN CẢNH BÊN PHẢI (ELEVATOR HUD) -->
    <aside class="ptb-elevator" aria-label="Thang máy chuyển tầng nhanh">
        <div class="ptb-elevator__head">
            <small>THANG MÁY</small>
            <strong data-ptb-meter>+0.0m</strong>
        </div>
        <div class="ptb-elevator__shaft">
            <div class="ptb-elevator__track" aria-hidden="true">
                <span class="ptb-elevator__fill" data-ptb-progress-fill></span>
                <span class="ptb-elevator__cabin" data-ptb-cabin></span>
            </div>
            <div class="ptb-elevator__stops">
                <button type="button" class="ptb-stop is-active" data-ptb-stop="0" data-ptb-jump="#ptb-facade">
                    <span class="ptb-stop__code">G</span>
                    <span class="ptb-stop__label">Mặt Tiền</span>
                </button>
                <?php foreach ($floors as $fl): ?>
                    <button type="button" class="ptb-stop" data-ptb-stop="<?= (int) $fl['num'] ?>" data-ptb-jump="#ptb-floor-<?= (int) $fl['num'] ?>">
                        <span class="ptb-stop__code"><?= $e($fl['code']) ?></span>
                        <span class="ptb-stop__label"><?= $e($fl['shortTitle']) ?></span>
                    </button>
                <?php endforeach; ?>
            </div>
        </div>
        <button type="button" class="ptb-elevator__mapbtn" data-ptb-open-cutaway title="Mở sơ đồ mặt cắt 5 tầng">
            Sơ đồ cắt tầng
        </button>
    </aside>

    <!-- 3. CẢNH MỞ ĐẦU: QUẢNG TRƯỜNG & TÒA NHÀ FLAGSHIP 5 TẦNG (CANVAS ĐA LỚP ĐỒNG TÂM 4K -> 8K UHD, 0% MỜ, 0% BÓNG MA) -->
    <section id="ptb-facade" class="ptb-facade-stage" data-ptb-facade-section aria-label="Quảng trường và mặt tiền Tòa nhà Sách Phúc Thịnh 5 tầng">
        <div class="ptb-facade-pin" data-ptb-facade-pin>
            <div class="ptb-facade-viewport" data-ptb-facade-viewport>
                <img
                    src="<?= $e($facadePlate) ?>"
                    alt="Mặt tiền kính 5 tầng và cổng đồng Nhà sách Phúc Thịnh"
                    width="3840"
                    height="2160"
                    fetchpriority="high"
                    decoding="async"
                    class="ptb-facade-poster"
                    data-ptb-facade-poster
                >
                <canvas
                    id="ptb-facade-canvas"
                    class="ptb-facade-canvas"
                    data-ptb-facade-canvas
                    data-facade-src="<?= $e($facadePlate) ?>"
                    data-roi-src="<?= $e($facadeRoiPlate) ?>"
                    aria-hidden="true"
                ></canvas>
                <div class="ptb-facade-warmglow" aria-hidden="true"></div>
            </div>

            <canvas id="ptb-sunbeams" class="ptb-sunbeams" aria-hidden="true"></canvas>

            <!-- Thẻ giới thiệu kiến trúc đặt gọn trước quảng trường, tự mở lối khi cuộn chuột -->
            <div class="ptb-facade-hero" data-ptb-facade-copy>
                <div class="ptb-facade-card">
                    <p class="ptb-kicker">KIẾN TRÚC THỰC TẾ 6 TẦNG 4K · CUỘN MƯỢT NHƯ BƠ GSAP &amp; LENIS</p>
                    <h1>Tòa Nhà Sách Phúc Thịnh</h1>
                    <p class="ptb-facade-lead">
                        Cuộn chuột lướt qua đại sảnh kính khung đồng và đi thang máy tham quan đủ 6 tầng: Văn học, Kinh tế, Manga, Tủ Kính Mô Hình Anime &amp; Gundam, Khu Bán Dụng Cụ Học Tập Pegboard và Vườn Kính Café Sách.
                    </p>

                    <div class="ptb-metrics" role="list" aria-label="Thông số tòa nhà">
                        <div class="ptb-metric" role="listitem">
                            <strong>06 Tầng</strong>
                            <small>Sách · Mô hình · Học cụ</small>
                        </div>
                        <div class="ptb-metric" role="listitem">
                            <strong>18 Điểm Chạm</strong>
                            <small>Kệ sách · Mô hình · Café 6F</small>
                        </div>
                        <div class="ptb-metric" role="listitem">
                            <strong><?= number_format($totalSkus, 0, ',', '.') ?> Mã Hàng</strong>
                            <small><?= number_format($totalUnits, 0, ',', '.') ?> sản phẩm sẵn kho</small>
                        </div>
                        <div class="ptb-metric" role="listitem">
                            <strong>+22.5 m</strong>
                            <small>Vườn kính sân thượng</small>
                        </div>
                    </div>

                    <div class="ptb-facade-actions">
                        <button type="button" class="ptb-btn ptb-btn--primary" data-ptb-jump="#ptb-floor-1">
                            Bước Vào Đại Sảnh Tầng 1 ↓
                        </button>
                        <button type="button" class="ptb-btn ptb-btn--outline" data-ptb-jump="#ptb-floor-4">
                            🤖 Khu Mô Hình (4F)
                        </button>
                        <button type="button" class="ptb-btn ptb-btn--outline" data-ptb-jump="#ptb-floor-5">
                            ✏️ Dụng Cụ Học Tập (5F)
                        </button>
                    </div>
                </div>

                <div class="ptb-scroll-cue" aria-hidden="true">
                    <span class="ptb-scroll-cue__mouse"><i></i></span>
                    <span>Cuộn con lăn chuột để mở cửa kính bước vào sảnh</span>
                </div>
            </div>
        </div>
    </section>

    <!-- 4. HÀNH TRÌNH 5 TẦNG KIẾN TRÚC THỰC TẾ (1F -> 5F) -->
    <main class="ptb-floors" id="ptb-floors-main">
        <?php foreach ($floors as $fIdx => $fl):
            $fNum = (int) $fl['num'];
            $firstHotspot = $fl['hotspots'][0] ?? null;
        ?>
            <section
                id="ptb-floor-<?= $fNum ?>"
                class="ptb-floor"
                data-ptb-floor="<?= $fNum ?>"
                data-floor-code="<?= $e($fl['code']) ?>"
                data-floor-name="<?= $e($fl['title']) ?>"
                data-floor-elev="<?= $e($fl['elevation']) ?>"
                data-floor-meters="<?= $e((string) $fl['elevationMeters']) ?>"
                aria-labelledby="ptb-floor-heading-<?= $fNum ?>"
            >
                <!-- Dầm sàn bê tông ốp đá travertine & thanh đồng chỉ báo cao độ giữa các tầng -->
                <div class="ptb-slab" data-ptb-slab>
                    <div class="ptb-slab__inner">
                        <span class="ptb-slab__badge"><?= $e($fl['code']) ?></span>
                        <span class="ptb-slab__line" aria-hidden="true"></span>
                        <span class="ptb-slab__meta">CAO ĐỘ <?= $e($fl['elevation']) ?> · DIỆN TÍCH <?= $e($fl['area']) ?> · <?= $e($fl['kelvin']) ?></span>
                        <span class="ptb-slab__stock"><?= number_format((int) $fl['skuCount'], 0, ',', '.') ?> <?= $e($fl['stockNoun'] ?? 'tựa sách') ?> · <?= number_format((int) $fl['stockUnits'], 0, ',', '.') ?> <?= $e($fl['unitNoun'] ?? 'cuốn') ?> tại tầng</span>
                    </div>
                </div>

                <?php if ($fNum === 6): ?>
                    <?php require __DIR__ . '/partials/cafe-6f-topbar.php'; ?>
                <?php endif; ?>

                <!-- Khung cửa sổ toàn cảnh không gian thật với 3 lớp Parallax + Điểm chạm trên kệ gỗ -->
                <div class="ptb-stage-wrap">
                    <div class="ptb-window" data-ptb-window>
                        <div class="ptb-window__parallax" data-ptb-parallax>
                            <img
                                src="<?= $e($fl['plate']) ?>"
                                alt="<?= $e($fl['title']) ?>"
                                width="3840"
                                height="2160"
                                loading="eager"
                                decoding="async"
                            >
                        </div>
                        <div class="ptb-window__warmglow" aria-hidden="true"></div>

                        <!-- Nhãn kiến trúc góc trên trái của không gian tầng -->
                        <div class="ptb-room-plaque">
                            <span class="ptb-room-plaque__code"><?= $e($fl['code']) ?> · <?= $e($fl['elevation']) ?></span>
                            <div>
                                <strong id="ptb-floor-heading-<?= $fNum ?>" data-ptb-room-title="<?= $fNum ?>"><?= $e($fl['shortTitle']) ?></strong>
                                <small>Chạm chấm tròn mở kệ · Nhấn vào ảnh để phóng to 4K</small>
                            </div>
                        </div>

                        <button
                            type="button"
                            class="ptb-window__zoom-btn"
                            data-ptb-zoom-room="<?= $fNum ?>"
                            aria-label="Phóng to ảnh 4K <?= $e($fl['title']) ?>"
                        >
                            <span aria-hidden="true">🔍</span>
                            <span>Phóng to 4K</span>
                        </button>

                        <!-- 3 Điểm chạm tương tác gắn đúng vị trí kệ sách / bàn trưng bày thật -->
                        <?php foreach ($fl['hotspots'] as $hIdx => $hs): ?>
                            <button
                                type="button"
                                class="ptb-pin<?= $hIdx === 0 ? ' is-active' : '' ?>"
                                style="--pin-x: <?= $e((string) $hs['x']) ?>%; --pin-y: <?= $e((string) $hs['y']) ?>%;"
                                data-ptb-pin="<?= $e($hs['id']) ?>"
                                data-floor-num="<?= $fNum ?>"
                                aria-label="Xem kệ: <?= $e($hs['zone']) ?> — <?= $e($hs['label']) ?>"
                                aria-expanded="<?= $hIdx === 0 ? 'true' : 'false' ?>"
                            >
                                <span class="ptb-pin__pulse" aria-hidden="true"></span>
                                <span class="ptb-pin__dot" aria-hidden="true"><?= $hIdx + 1 ?></span>
                                <span class="ptb-pin__tag"><?= $e($hs['zone']) ?></span>
                            </button>
                        <?php endforeach; ?>
                    </div>

                    <!-- Khay kính xem nhanh kệ sách đang chọn (nổi trên ảnh ở Desktop, xếp gọn dưới ảnh ở Mobile) -->
                    <?php if ($firstHotspot): ?>
                        <aside class="ptb-inspector" data-ptb-inspector="<?= $fNum ?>" data-lenis-prevent aria-live="polite">
                            <div class="ptb-inspector__head">
                                <div>
                                    <small data-ptb-ins-zone><?= $e($firstHotspot['zone']) ?></small>
                                    <h3 data-ptb-ins-label><?= $e($firstHotspot['label']) ?></h3>
                                </div>
                                <button type="button" class="ptb-inspector__toggle" data-ptb-ins-collapse="<?= $fNum ?>" aria-label="Thu gọn hoặc mở rộng khay kệ">
                                    Thu gọn
                                </button>
                            </div>
                            <p class="ptb-inspector__note" data-ptb-ins-note><?= $e($firstHotspot['note']) ?></p>
                            <div class="ptb-inspector__list" data-ptb-ins-list>
                                <?php foreach ($firstHotspot['books'] as $hb): ?>
                                    <article class="ptb-mini-book">
                                        <a href="<?= $e($hb['url']) ?>" class="ptb-mini-book__thumb">
                                            <img src="<?= $e($hb['cover']) ?>" alt="<?= $e($hb['title']) ?>" width="64" height="90" loading="eager" decoding="async">
                                        </a>
                                        <div class="ptb-mini-book__info">
                                            <span class="ptb-mini-book__pub"><?= $e($hb['publisher']) ?> · Còn <?= (int) $hb['stock'] ?></span>
                                            <a href="<?= $e($hb['url']) ?>" class="ptb-mini-book__title"><?= $e($hb['title']) ?></a>
                                            <div class="ptb-mini-book__foot">
                                                <strong class="ptb-mini-book__price"><?= $money($hb['price']) ?></strong>
                                                <button type="button" class="ptb-buy-btn" data-ptb-add-cart="<?= $e($hb['id']) ?>">
                                                    + Thêm giỏ
                                                </button>
                                            </div>
                                        </div>
                                    </article>
                                <?php endforeach; ?>
                            </div>
                        </aside>
                    <?php endif; ?>

                    <!-- Thanh chuyển nhanh khu vực kệ gỗ trong tầng + nút sang trang danh mục -->
                    <div class="ptb-zone-bar" role="tablist" aria-label="Chọn kệ sách tại Tầng <?= $fNum ?>">
                        <span class="ptb-zone-bar__hint">Đang xem kệ tại <?= $e($fl['code']) ?>:</span>
                        <?php foreach ($fl['hotspots'] as $hIdx => $hs): ?>
                            <button
                                type="button"
                                class="ptb-zone-pill<?= $hIdx === 0 ? ' is-active' : '' ?>"
                                data-ptb-zone-btn="<?= $e($hs['id']) ?>"
                                data-floor-num="<?= $fNum ?>"
                            >
                                <b><?= $hIdx + 1 ?></b> <?= $e($hs['zone']) ?>
                            </button>
                        <?php endforeach; ?>
                        <a href="<?= $e($fNum === 6 ? '/cafe' : $fl['categoryUrl']) ?>" class="ptb-zone-cat-link">
                            <?= $e($fNum === 6 ? '☕ Mở Danh Mục Café →' : ($fl['categoryCta'] . ' →')) ?>
                        </a>
                    </div>

                    <?php if (!empty($fl['scenes'])): ?>
                        <div class="ptb-cf-scenes" role="group" aria-label="4 góc nhìn không gian 16:9 4K đồng bộ tại <?= $e($fl['shortTitle']) ?>">
                            <?php foreach ($fl['scenes'] as $scIdx => $sc): ?>
                                <button
                                    type="button"
                                    class="ptb-cf-scene-card<?= $scIdx === 0 ? ' is-active' : '' ?>"
                                    data-ptb-zone-btn="<?= $e($sc['hotspotId']) ?>"
                                    data-ptb-scene-key="<?= $e($sc['key']) ?>"
                                    data-floor-num="<?= $fNum ?>"
                                >
                                    <span class="ptb-cf-scene-card__media">
                                        <img src="<?= $e($sc['plate']) ?>" alt="<?= $e($sc['title']) ?>" width="320" height="180" loading="lazy" decoding="async">
                                        <small><?= $e($sc['badge']) ?></small>
                                    </span>
                                    <strong class="ptb-cf-scene-card__title"><?= $e($sc['title']) ?></strong>
                                </button>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </section>
        <?php endforeach; ?>
    </main>

    <!-- 5. CHÂN TRANG TÒA NHÀ FLAGSHIP -->
    <footer class="ptb-footer">
        <div class="ptb-footer__inner">
            <div>
                <p class="ptb-kicker">NHÀ SÁCH PHÚC THỊNH · TÒA NHÀ TRẢI NGHIỆM 6 TẦNG</p>
                <h2>Đã chọn xong sách, mô hình &amp; dụng cụ học tập ưng ý?</h2>
                <p>Toàn bộ giỏ hàng được đồng bộ tức thì với hệ thống thanh toán VietQR, ví Voucher Hội Sách Online và tra cứu đơn hàng trực tuyến.</p>
            </div>
            <div class="ptb-footer__btns">
                <button type="button" class="ptb-btn ptb-btn--outline" data-ptb-jump="#ptb-facade">↑ Về Quảng Trường Mặt Tiền</button>
                <a href="/cart" class="ptb-btn ptb-btn--primary">Vào Giỏ Hàng &amp; Thanh Toán →</a>
            </div>
        </div>
    </footer>

    <!-- 6. MODAL SƠ ĐỒ MẶT CẮT KIẾN TRÚC 5 TẦNG TƯƠNG TÁC (DATA-LENIS-PREVENT) -->
    <div id="ptb-cutaway-modal" class="ptb-modal" hidden data-ptb-modal data-lenis-prevent role="dialog" aria-modal="true" aria-labelledby="ptb-cutaway-title">
        <div class="ptb-modal__backdrop" data-ptb-close-cutaway></div>
        <div class="ptb-modal__panel" data-lenis-prevent>
            <header class="ptb-modal__head">
                <div>
                    <small>BẢN VẼ MẶT CẮT ĐỨNG &amp; THANG MÁY KÍNH TOÀN CẢNH</small>
                    <h2 id="ptb-cutaway-title">Mặt Cắt Kiến Trúc 6 Tầng — Nhà Sách Phúc Thịnh</h2>
                </div>
                <button type="button" class="ptb-modal__close" data-ptb-close-cutaway aria-label="Đóng sơ đồ mặt cắt">Đóng ×</button>
            </header>

            <div class="ptb-modal__body">
                <div class="ptb-cutaway-figure">
                    <img src="<?= $e($cutawayPlate) ?>" alt="Mặt cắt kiến trúc 5 tầng Nhà sách Phúc Thịnh" width="1344" height="756" loading="lazy" decoding="async">
                    <?php foreach (array_reverse($floors) as $cFl): ?>
                        <button
                            type="button"
                            class="ptb-cutaway-band<?= (int) $cFl['num'] === 1 ? ' is-selected' : '' ?>"
                            style="--band-top: <?= (int) $cFl['cutawayTop'] ?>%; --band-h: <?= (int) $cFl['cutawayHeight'] ?>%;"
                            data-ptb-cutaway-floor="<?= (int) $cFl['num'] ?>"
                        >
                            <span class="ptb-cutaway-band__tag"><?= $e($cFl['code']) ?> · <?= $e($cFl['shortTitle']) ?> (<?= $e($cFl['elevation']) ?>)</span>
                        </button>
                    <?php endforeach; ?>
                </div>

                <div class="ptb-cutaway-dossier" data-ptb-dossier>
                    <?php $f1 = $floors[0] ?? null; if ($f1): ?>
                        <span class="ptb-kicker" data-ptb-dos-kicker><?= $e($f1['kicker']) ?></span>
                        <h3 data-ptb-dos-title><?= $e($f1['title']) ?></h3>
                        <p data-ptb-dos-desc><?= $e($f1['subtitle']) ?></p>
                        <dl class="ptb-dos-specs">
                            <div><dt>Cao độ sàn</dt><dd data-ptb-dos-elev><?= $e($f1['elevation']) ?></dd></div>
                            <div><dt>Diện tích</dt><dd data-ptb-dos-area><?= $e($f1['area']) ?></dd></div>
                            <div><dt>Vật liệu &amp; Đèn</dt><dd data-ptb-dos-kelvin><?= $e($f1['kelvin']) ?></dd></div>
                            <div><dt>Tồn kho thật</dt><dd data-ptb-dos-stock><?= number_format((int) $f1['skuCount'], 0, ',', '.') ?> đầu sách (<?= number_format((int) $f1['stockUnits'], 0, ',', '.') ?> cuốn)</dd></div>
                        </dl>
                        <div class="ptb-dos-actions">
                            <button type="button" class="ptb-btn ptb-btn--primary" data-ptb-dos-go="1">
                                Đi Thang Máy Tới Tầng Này →
                            </button>
                            <a href="<?= $e($f1['categoryUrl']) ?>" class="ptb-btn ptb-btn--outline" data-ptb-dos-cat>
                                Mở Trang Danh Mục Tầng
                            </a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Thông báo nổi khi thêm sách vào giỏ -->
    <div class="ptb-toast" data-ptb-toast hidden role="status" aria-live="polite"></div>

    <!-- 7. HỘP PHÓNG TO ẢNH 4K & SOI CẬN CẢNH SẢN PHẨM (LĂN CHUỘT ZOOM TỚI 500% + KÉO DI CHUYỂN) -->
    <div
        id="ptb-zoom-lightbox"
        class="ptb-zbox"
        hidden
        data-ptb-zbox
        data-lenis-prevent
        role="dialog"
        aria-modal="true"
        aria-labelledby="ptb-zbox-title"
    >
        <div class="ptb-zbox__backdrop" data-ptb-zbox-close></div>

        <div class="ptb-zbox__shell" data-lenis-prevent>
            <header class="ptb-zbox__bar">
                <div class="ptb-zbox__meta">
                    <span class="ptb-zbox__badge" data-ptb-zbox-badge>4K UHD</span>
                    <strong id="ptb-zbox-title" data-ptb-zbox-title>Phóng to hình ảnh</strong>
                </div>

                <div class="ptb-zbox__controls" role="toolbar" aria-label="Điều khiển thu phóng">
                    <button type="button" class="ptb-zbox__ctrl" data-ptb-zbox-step="-0.4" aria-label="Thu nhỏ">−</button>
                    <span class="ptb-zbox__pct" data-ptb-zbox-pct>100%</span>
                    <button type="button" class="ptb-zbox__ctrl" data-ptb-zbox-step="0.4" aria-label="Phóng to">+</button>
                    <button type="button" class="ptb-zbox__ctrl ptb-zbox__ctrl--text" data-ptb-zbox-preset="2.25">225%</button>
                    <button type="button" class="ptb-zbox__ctrl ptb-zbox__ctrl--text" data-ptb-zbox-reset>Đặt lại</button>
                    <button type="button" class="ptb-zbox__close" data-ptb-zbox-close aria-label="Đóng khung phóng to">Đóng ×</button>
                </div>
            </header>

            <div class="ptb-zbox__stage" data-ptb-zbox-stage>
                <button type="button" class="ptb-zbox__nav ptb-zbox__nav--prev" data-ptb-zbox-nav="-1" hidden aria-label="Ảnh không gian trước">‹</button>
                <img
                    src="data:image/gif;base64,R0lGODlhAQABAIAAAAAAAP///yH5BAEAAAAALAAAAAABAAEAAAIBRAA7"
                    alt=""
                    class="ptb-zbox__img"
                    data-ptb-zbox-img
                    draggable="false"
                >
                <button type="button" class="ptb-zbox__nav ptb-zbox__nav--next" data-ptb-zbox-nav="1" hidden aria-label="Ảnh không gian kế tiếp">›</button>
                <p class="ptb-zbox__hint">Lăn chuột hoặc nhấn đúp để phóng to tới 500% · Giữ chuột kéo để soi chi tiết</p>
            </div>

            <footer class="ptb-zbox__foot">
                <div class="ptb-zbox__prod" data-ptb-zbox-prod hidden>
                    <div class="ptb-zbox__prod-info">
                        <span data-ptb-zbox-prod-sub></span>
                        <strong data-ptb-zbox-prod-price></strong>
                    </div>
                    <div class="ptb-zbox__prod-btns">
                        <a href="/books" class="ptb-btn ptb-btn--outline" data-ptb-zbox-prod-link>Xem trang chi tiết →</a>
                        <button type="button" class="ptb-btn ptb-btn--primary" data-ptb-add-cart="" data-ptb-zbox-prod-buy>+ Thêm vào giỏ</button>
                    </div>
                </div>

                <div class="ptb-zbox__strip" data-ptb-zbox-strip hidden role="tablist" aria-label="Chuyển nhanh ảnh 4K các tầng"></div>
            </footer>
        </div>
    </div>

    <?php require __DIR__ . '/partials/cafe-6f-modals.php'; ?>
</div>

<script id="sachhay-building-data" type="application/json" nonce="<?= $e($cspNonce ?? '') ?>"><?= $payloadJson ?></script>
