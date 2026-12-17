<?php
if ($figures) {
    $characters = [
        ['Conan Edogawa', 'Conan', 'Cặp kính tròn và nơ đỏ nổi bật trên áo vest xanh. Dưới chân Conan, mặt đồng hồ và những bánh răng đồng gợi một vụ án chạy đua với thời gian.'],
        ['Monkey D. Luffy', 'One Piece', 'Vành mũ rơm đón nắng, áo khoác đỏ tung ra hai bên. Những ngọn sóng trong xanh ôm lấy chân đế như mũi tàu đang rẽ nước.'],
        ['Son Goku', 'Dragon Ball', 'Mái tóc Super Saiyan vàng rực và bộ võ phục cam tương phản với nền đá xám. Các mảnh hào quang trong suốt tỏa ra từ chân đế.'],
        ['Naruto Uzumaki', 'Naruto', 'Rasengan xanh lam trên lòng bàn tay, dải băng trán kéo dài phía sau. Nhìn xuống chân đế để tìm những gương mặt Hokage trên vách núi.'],
        ['Doraemon', 'Doraemon', 'Chong chóng tre trên đầu, chuông vàng trước ngực. Bệ mây trắng có cầu vồng và những ngôi sao nhỏ, kể lại một chuyến bay cùng Nobita.'],
        ['Anya Forger', 'Spy x Family', 'Anya ôm thú bông bên cặp sách và những cuốn sách nhỏ. Cổ áo trắng, đường viền vàng và huy hiệu trên bệ tượng cùng gợi nhớ học viện Eden.'],
    ];
}
?>
<dialog id="collectionViewer" aria-labelledby="collectionTitle" data-kind="<?= $figures ? 'figures' : 'books' ?>">
    <div class="viewer-bar">
        <strong><?= $figures ? 'Phòng trưng bày' : 'Kệ sách 3D' ?></strong>
        <span data-counter></span>
        <form method="dialog"><button aria-label="Đóng" autofocus>×</button></form>
    </div>
    <div class="viewer-body">
        <?php if ($figures): ?>
            <div class="viewer-stage">
                <div class="figure-portrait" role="img"></div>
            </div>
            <?php foreach ($characters as $index=>[$name, $series, $caption]): ?>
                <template data-character="<?= $e($index) ?>">
                    <small><?= $e($series === 'Dragon Ball' ? 'Dragon Ball · 7 viên ngọc rồng' : $series) ?></small>
                    <h2><?= $e($name) ?></h2>
                    <p><?= $e($caption) ?></p>
                    <h3>Sản phẩm cùng bộ</h3>
                    <?php foreach ($seriesPicks[$series] ?? [] as $type=>$pick): ?>
                        <a class="viewer-pick" href="/books/<?= $e(rawurlencode($pick['id'])) ?>">
                            <span><b><?= $type === 'model' ? 'Mô hình' : 'Truyện' ?></b> <?= $e($pick['title']) ?></span>
                            <strong><?= $e($money($pick['price'])) ?> ›</strong>
                        </a>
                    <?php endforeach; ?>
                    <?php if (isset($seriesPicks[$series]['manga'])): ?>
                        <a class="viewer-series" href="/books?<?= $e(http_build_query(['category'=>'Manga - Comic','subtag'=>$series,'in_stock'=>'1'])) ?>">Xem truyện <?= $e($series) ?> →</a>
                    <?php elseif (empty($seriesPicks[$series])): ?>
                        <p>Chưa có sản phẩm cùng bộ còn hàng.</p>
                    <?php endif; ?>
                    <span class="viewer-disclaimer">Tượng minh họa. Xem ảnh sản phẩm thực tế trên trang chi tiết.</span>
                </template>
            <?php endforeach; ?>
            <div class="viewer-info" aria-live="polite" aria-atomic="true"></div>
        <?php else: ?>
            <div class="viewer-stage book-stage">
                <div class="volume" aria-hidden="true">
                    <div class="volume-front">
                        <small>SÁCH HAY</small>
                        <span></span>
                        <svg viewBox="0 0 146 98" fill="none" stroke="currentColor" stroke-width="1.1">
                            <defs><clipPath id="bookArch"><path d="M8 92V70a65 65 0 01130 0v22Z"/></clipPath></defs>
                            <g clip-path="url(#bookArch)">
                                <circle cx="81" cy="41" r="15" fill="currentColor"/>
                                <path d="M-2 58 26 34l18 12 13-6 25 21 33-23 34 23M-4 60Q31 35 75 66L150 50M0 52l18 10 22-3 25 14 45-10 38 6M0 60l33 9 13-2 35 13 51-10 24 5M-4 80Q32 64 65 82T150 79M0 83Q41 76 67 88T150 85"/>
                                <path d="m39 25 6 2 5-5m3 10 4 1 5-5m36-11v9m-4-4h8M24 44v12m-3-6h6"/>
                            </g>
                            <path d="M8 92V70a65 65 0 01130 0v22ZM13 92V70a60 60 0 01120 0v22"/>
                        </svg>
                        <i></i>
                    </div>
                    <div class="volume-back"><span></span><b>Sách Hay</b></div>
                    <div class="volume-spine"></div>
                    <div class="volume-edge"></div><div class="volume-top"></div><div class="volume-bottom"></div>
                </div>
                <label>Xoay sách <input type="range" value="29" min="-180" max="180" step="1" aria-label="Góc xoay sách"></label>
            </div>
            <div class="viewer-info" aria-live="polite" aria-atomic="true">
                <small data-category></small>
                <h2 id="collectionTitle"></h2>
                <b data-author></b>
                <p data-description></p>
                <strong data-price></strong>
                <a class="collection-primary" data-product>Xem chi tiết →</a>
                <span class="viewer-disclaimer">Kéo để xoay bìa mô phỏng. Xem bìa thật ở trang chi tiết.</span>
            </div>
        <?php endif; ?>
    </div>
    <div class="viewer-nav">
        <button type="button" data-prev>← Trước</button>
        <button type="button" data-next>Tiếp →</button>
    </div>
</dialog>
