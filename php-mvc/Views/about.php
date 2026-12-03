<?php
$heroStackBooks = [
    ['id' => 'book-06', 'title' => 'Mắt Biếc', 'w' => 150, 'h' => 232],
    ['id' => 'book-02', 'title' => 'Nhà Giả Kim', 'w' => 160, 'h' => 212],
    ['id' => 'book-03', 'title' => 'Đắc Nhân Tâm', 'w' => 176, 'h' => 235],
    ['id' => 'book-263', 'title' => 'One Piece - Tập 107', 'w' => 156, 'h' => 240],
    ['id' => 'book-09', 'title' => 'Hoàng Tử Bé', 'w' => 146, 'h' => 213],
];

$marqueeBooks = [
    ['id' => 'book-03', 'title' => 'Đắc Nhân Tâm'],
    ['id' => 'book-02', 'title' => 'Nhà Giả Kim'],
    ['id' => 'book-06', 'title' => 'Mắt Biếc'],
    ['id' => 'book-263', 'title' => 'One Piece - Tập 107'],
    ['id' => 'book-09', 'title' => 'Hoàng Tử Bé'],
    ['id' => 'book-76', 'title' => 'Thanh Gươm Diệt Quỷ - Tập 1'],
    ['id' => 'book-282', 'title' => 'Doraemon: Nobita Và Vương Quốc Gió'],
    ['id' => 'book-326', 'title' => 'Lột Xác Để Trở Thành Nhà Đầu Tư Giá Trị'],
    ['id' => 'book-45', 'title' => 'Tuần Làm Việc 4 Giờ'],
    ['id' => 'book-08', 'title' => 'Thám Tử Lừng Danh Conan - Tập 104'],
    ['id' => 'book-05', 'title' => 'Dạy Con Làm Giàu - Tập 1'],
    ['id' => 'book-77', 'title' => 'Chú Thuật Hồi Chiến - Tập 1'],
];
?>
<link rel="stylesheet" href="/about.css?v=5">

<div class="about-page">
    <nav class="about-crumb" aria-label="Đường dẫn">
        <a href="/">Trang chủ</a>
        <span aria-hidden="true">›</span>
        <span aria-current="page">Về chúng tôi &amp; Liên hệ</span>
    </nav>

    <!-- 1. Đầu trang 2 cột: Chữ ngắn gọn bên trái + Chồng sách thật & kệ SVG bên phải -->
    <section class="about-hero-split" aria-labelledby="about-heading" data-reveal>
        <div class="about-hero-split__copy">
            <span class="about-badge"><?php $icon = 'book'; require __DIR__ . '/store-icon.php'; ?> Tiệm sách trực tuyến Sách Hay</span>
            <h1 id="about-heading">Chọn một cuốn sách hợp gu, trò chuyện như người quen</h1>
            <p class="about-hero-split__lead">
                Từ văn học, kinh tế đến manga và sách thiếu nhi, Sách Hay tuyển chọn ấn phẩm chính hãng để mỗi lần mở trang đều là một niềm vui nhỏ. Cần tìm sách hay hỗ trợ đơn hàng, tụi mình luôn sẵn sàng lắng nghe bạn.
            </p>
            <div class="about-hero-split__actions">
                <a href="#support-contact" class="about-btn about-btn--primary">Gửi tin nhắn</a>
                <a href="#about-map-card" class="about-btn about-btn--secondary">Xem bản đồ</a>
            </div>
        </div>

        <div class="about-hero-split__visual" aria-label="Chồng sách nổi bật tại Sách Hay">
            <div class="about-visual-backdrop" aria-hidden="true">
                <picture>
                    <source type="image/webp" srcset="/media/about-hero-bg.webp">
                    <img src="/media/about-hero-bg.jpg" alt="" width="960" height="644" fetchpriority="high" decoding="async">
                </picture>
            </div>

            <div class="about-book-fan">
                <?php foreach ($heroStackBooks as $idx => $bk): ?>
                    <a
                        href="/books/<?= $e($bk['id']) ?>"
                        class="about-fan-item about-fan-item--<?= $idx + 1 ?>"
                        title="Xem sách <?= $e($bk['title']) ?>"
                    >
                        <span class="about-fan-card">
                            <img
                                src="/covers/about/<?= $e($bk['id']) ?>.webp"
                                alt="Bìa sách <?= $e($bk['title']) ?>"
                                width="<?= (int) $bk['w'] ?>"
                                height="<?= (int) $bk['h'] ?>"
                                <?= $idx === 2 ? 'fetchpriority="high"' : 'loading="lazy"' ?>
                            >
                        </span>
                    </a>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <!-- 2. Dải ảnh bìa sách chạy ngang chậm (dừng khi rê chuột & khi bật prefers-reduced-motion) -->
    <section class="about-marquee-section" aria-label="Các tựa sách được yêu thích tại Sách Hay" data-reveal>
        <div class="about-marquee-head">
            <span>Kệ sách quen thuộc tại Sách Hay</span>
            <a href="/books">Xem toàn bộ kho sách →</a>
        </div>
        <div class="about-marquee">
            <div class="about-marquee__track">
                <?php for ($loop = 0; $loop < 2; $loop++): ?>
                    <div class="about-marquee__group"<?= $loop === 1 ? ' aria-hidden="true"' : '' ?>>
                        <?php foreach ($marqueeBooks as $bk): ?>
                            <a
                                href="/books/<?= $e($bk['id']) ?>"
                                class="about-marquee__book"
                                <?= $loop === 1 ? 'tabindex="-1"' : '' ?>
                                title="<?= $e($bk['title']) ?>"
                            >
                                <img
                                    src="/covers/about/<?= $e($bk['id']) ?>.webp"
                                    alt="<?= $loop === 0 ? 'Bìa ' . $e($bk['title']) : '' ?>"
                                    width="112"
                                    height="156"
                                    loading="lazy"
                                >
                                <span><?= $e($bk['title']) ?></span>
                            </a>
                        <?php endforeach; ?>
                    </div>
                <?php endfor; ?>
            </div>
        </div>
    </section>

    <?php require __DIR__ . '/about-leadership-3d.php'; ?>

    <!-- 3. Thẻ biểu tượng ngắn gọn (Liên hệ + Cam kết cốt lõi, mỗi thẻ 1 dòng súc tích) -->
    <section class="about-icon-grid" id="store-contact" aria-label="Thông tin liên hệ và dịch vụ" data-reveal>
        <article class="about-icon-card">
            <div class="about-icon-card__top">
                <span class="about-icon-badge" aria-hidden="true"><?php $icon = 'pin'; require __DIR__ . '/store-icon.php'; ?></span>
                <h2>Địa chỉ nhà sách</h2>
            </div>
            <p class="about-icon-card__main">Phước Tân, Biên Hòa, Đồng Nai</p>
            <p class="about-icon-card__desc">Nhận sách trực tiếp tại tiệm hoặc giao tận nhà.</p>
            <div class="about-icon-card__actions">
                <a
                    href="https://www.google.com/maps/search/?api=1&amp;query=Ph%C6%B0%E1%BB%9Bc+T%C3%A2n%2C+Bi%C3%AAn+H%C3%B2a%2C+%C4%90%E1%BB%93ng+Nai"
                    target="_blank"
                    rel="noopener noreferrer"
                    class="about-chip-btn"
                >Mở trong Maps ↗</a>
            </div>
        </article>

        <article class="about-icon-card">
            <div class="about-icon-card__top">
                <span class="about-icon-badge" aria-hidden="true"><?php $icon = 'mail'; require __DIR__ . '/store-icon.php'; ?></span>
                <h2>Email phản hồi</h2>
            </div>
            <p class="about-icon-card__main">
                <a href="mailto:nguyenthinhphuc294@gmail.com" class="about-mailto">nguyenthinhphuc294@gmail.com</a>
            </p>
            <p class="about-icon-card__desc">Tiếp nhận câu hỏi đơn hàng và tư vấn chọn sách.</p>
            <div class="about-icon-card__actions">
                <button
                    type="button"
                    class="about-chip-btn"
                    data-copy-email="nguyenthinhphuc294@gmail.com"
                    aria-label="Sao chép địa chỉ email nguyenthinhphuc294@gmail.com"
                >Sao chép email</button>
                <a href="mailto:nguyenthinhphuc294@gmail.com" class="about-text-btn">Soạn thư →</a>
                <span class="about-copy-toast" data-copy-toast role="status" aria-live="polite" hidden>Đã sao chép</span>
            </div>
        </article>

        <article class="about-icon-card">
            <div class="about-icon-card__top">
                <span class="about-icon-badge" aria-hidden="true"><?php $icon = 'clock'; require __DIR__ . '/store-icon.php'; ?></span>
                <h2>Hotline &amp; Giờ mở cửa</h2>
            </div>
            <p class="about-icon-card__main about-icon-card__main--muted">Đang cập nhật</p>
            <p class="about-icon-card__desc">Bạn có thể để lại lời nhắn trực tuyến 24/7 ở biểu mẫu bên dưới.</p>
            <div class="about-icon-card__actions">
                <a href="#support-contact" class="about-text-btn">Nhắn tin ngay ↓</a>
            </div>
        </article>

        <article class="about-icon-card about-icon-card--soft">
            <div class="about-icon-card__top">
                <span class="about-icon-badge" aria-hidden="true"><?php $icon = 'truck'; require __DIR__ . '/store-icon.php'; ?></span>
                <h2>Giao hàng toàn quốc</h2>
            </div>
            <p class="about-icon-card__desc">Tự động miễn phí vận chuyển cho đơn từ <strong>250.000 ₫</strong>.</p>
        </article>

        <article class="about-icon-card about-icon-card--soft">
            <div class="about-icon-card__top">
                <span class="about-icon-badge" aria-hidden="true"><?php $icon = 'return'; require __DIR__ . '/store-icon.php'; ?></span>
                <h2>Đổi trả trong 7 ngày</h2>
            </div>
            <p class="about-icon-card__desc">Đổi mới nhanh chóng nếu sách gặp lỗi in ấn từ nhà xuất bản.</p>
        </article>

        <article class="about-icon-card about-icon-card--soft">
            <div class="about-icon-card__top">
                <span class="about-icon-badge" aria-hidden="true"><?php $icon = 'shield'; require __DIR__ . '/store-icon.php'; ?></span>
                <h2>100% Sách thật</h2>
            </div>
            <p class="about-icon-card__desc">Cam kết ấn phẩm chính hãng từ các nhà xuất bản uy tín.</p>
        </article>
    </section>

    <!-- 5. Dải màu đỏ đậm thương hiệu tạo nhịp thị giác -->
    <section class="about-crimson-band" aria-label="Lời nhắn từ Sách Hay" data-reveal>
        <div class="about-crimson-band__text">
            <strong>“Có khi ta nhớ một cuốn truyện chỉ vì một ô tranh nhỏ.”</strong>
            <p>Ở Sách Hay, tụi mình gói ghém từng cuốn sách cẩn thận để khoảnh khắc mở trang của bạn luôn trọn vẹn.</p>
        </div>
        <div class="about-crimson-band__links">
            <a href="/books?category=Manga+-+Comic" class="about-band-btn about-band-btn--light">Góc truyện tranh →</a>
            <a href="/books?sort=sale" class="about-band-btn about-band-btn--outline">Sách đang ưu đãi</a>
        </div>
    </section>

    <!-- Mảng nền kem hồng ôm trọn Bản đồ & Form liên hệ cao bằng nhau -->
    <div class="about-contact-stage" data-reveal>
        <div class="about-main-grid">
            <section class="about-card about-map-card" id="about-map-card" aria-labelledby="about-map-heading">
                <div class="about-map-card__top">
                    <div>
                        <h2 id="about-map-heading">Bản đồ khu vực Phước Tân</h2>
                        <p class="about-card__sub">Phước Tân, Biên Hòa, Đồng Nai.</p>
                    </div>
                    <a
                        href="https://www.google.com/maps/search/?api=1&amp;query=Ph%C6%B0%E1%BB%9Bc+T%C3%A2n%2C+Bi%C3%AAn+H%C3%B2a%2C+%C4%90%E1%BB%93ng+Nai"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="about-chip-btn"
                    >Mở trong Maps ↗</a>
                </div>
                <div class="about-map-wrap">
                    <iframe
                        class="about-map-frame"
                        title="Bản đồ khu vực Phước Tân, Biên Hòa, Đồng Nai"
                        loading="lazy"
                        referrerpolicy="no-referrer-when-downgrade"
                        src="https://maps.google.com/maps?q=Ph%C6%B0%E1%BB%9Bc%20T%C3%A2n%2C%20Bien%20Hoa%2C%20Dong%20Nai&amp;output=embed"
                    ></iframe>
                </div>
            </section>

            <section class="about-card about-form-card" aria-labelledby="support-contact">
                <h2 id="support-contact">Gửi tin nhắn cho Sách Hay</h2>
                <p class="about-card__sub">Để lại lời nhắn về tựa sách hoặc đơn hàng, tụi mình sẽ phản hồi qua email của bạn.</p>

                <form id="about-contact-form" action="/contact" method="post" class="about-form" novalidate>
                    <input type="hidden" name="csrf" value="<?= $e($csrf) ?>">

                    <div class="about-hp" aria-hidden="true">
                        <label for="about-hp-field">Để trống trường này</label>
                        <input id="about-hp-field" type="text" name="website" tabindex="-1" autocomplete="off">
                    </div>

                    <div class="about-field">
                        <label for="contact-name">Họ tên <span aria-hidden="true" style="color: var(--red);">*</span></label>
                        <input
                            id="contact-name"
                            name="name"
                            type="text"
                            autocomplete="name"
                            minlength="2"
                            maxlength="100"
                            aria-describedby="contact-name-error"
                            required
                            placeholder="Ví dụ: Nguyễn Minh Anh"
                        >
                        <p id="contact-name-error" class="about-field-error" data-error-for="name" hidden></p>
                    </div>

                    <div class="about-field">
                        <label for="contact-email">Email <span aria-hidden="true" style="color: var(--red);">*</span></label>
                        <input
                            id="contact-email"
                            name="email"
                            type="email"
                            autocomplete="email"
                            maxlength="254"
                            aria-describedby="contact-email-error"
                            required
                            placeholder="ban@example.com"
                        >
                        <p id="contact-email-error" class="about-field-error" data-error-for="email" hidden></p>
                    </div>

                    <div class="about-field">
                        <label for="contact-message">Nội dung <span aria-hidden="true" style="color: var(--red);">*</span></label>
                        <textarea
                            id="contact-message"
                            name="message"
                            minlength="10"
                            maxlength="2000"
                            rows="5"
                            aria-describedby="contact-message-error"
                            required
                            placeholder="Nhập câu hỏi, mã đơn hàng hoặc tựa sách bạn cần tìm…"
                        ></textarea>
                        <p id="contact-message-error" class="about-field-error" data-error-for="message" hidden></p>
                    </div>

                    <div class="about-form-status" data-form-status role="status" aria-live="polite" hidden></div>

                    <div class="about-form-actions">
                        <button type="submit" class="about-btn about-btn--primary about-submit-btn" data-submit-btn>
                            Gửi tin nhắn
                        </button>
                    </div>
                </form>
            </section>
        </div>
    </div>

    <!-- Câu hỏi thường gặp ngắn gọn (tối đa 2 câu mỗi mục) -->
    <section class="about-faq" aria-labelledby="about-faq-heading" data-reveal>
        <div class="about-faq__head">
            <h2 id="about-faq-heading">Câu hỏi thường gặp</h2>
            <p>Giải đáp nhanh những thắc mắc phổ biến khi đặt sách.</p>
        </div>

        <div class="about-faq__list">
            <details class="about-faq__item">
                <summary>Đơn hàng bao nhiêu thì được miễn phí vận chuyển?</summary>
                <div class="about-faq__answer">
                    <p>Sách Hay giao hàng toàn quốc và tự động miễn phí vận chuyển tiêu chuẩn cho đơn từ <strong>250.000 ₫</strong>. Bạn có thể xem trước phí áp dụng ngay trong giỏ hàng.</p>
                </div>
            </details>

            <details class="about-faq__item">
                <summary>Sách bị lỗi in ấn có được đổi trả không?</summary>
                <div class="about-faq__answer">
                    <p>Tụi mình hỗ trợ đổi trả miễn phí trong <strong>7 ngày</strong> nếu sách có lỗi từ nhà xuất bản hoặc lỗi in ấn. Bạn chỉ cần nhắn mã đơn qua biểu mẫu trên hoặc email <a href="mailto:nguyenthinhphuc294@gmail.com">nguyenthinhphuc294@gmail.com</a>.</p>
                </div>
            </details>

            <details class="about-faq__item">
                <summary>Cửa hàng hỗ trợ những cách thanh toán nào?</summary>
                <div class="about-faq__answer">
                    <p>Bạn có thể thanh toán tiền mặt khi nhận sách (<strong>COD</strong>) hoặc chọn <strong>Nhận tại nhà sách</strong> ở Phước Tân, Biên Hòa, Đồng Nai.</p>
                </div>
            </details>

            <details class="about-faq__item">
                <summary>Làm sao để tìm sách nhanh khi không nhớ rõ tên?</summary>
                <div class="about-faq__answer">
                    <p>Bạn chỉ cần gõ vài chữ không dấu vào ô tìm kiếm đầu trang hoặc bấm nút <strong>Trợ lý AI</strong> ở góc phải dưới để được gợi ý sách thật trong kho.</p>
                </div>
            </details>
        </div>
    </section>
</div>

<script src="/about.js?v=3" defer></script>
