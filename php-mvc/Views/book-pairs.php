<?php
$today = new DateTimeImmutable('now', new DateTimeZone('Asia/Ho_Chi_Minh'));
$offers = $this->db->run(
    "SELECT v.code, v.minimum, min(v.value, coalesce(v.cap,v.value)) AS amount, v.valid_until
     FROM vouchers v LEFT JOIN voucher_uses u ON u.code=v.code AND u.customer_id=?
     WHERE v.code IN ('SACH10K','SACH15K','SACHHAY20K') AND v.kind='fixed'
       AND v.active=1 AND v.valid_from<=? AND v.valid_until>?
       AND (v.max_uses IS NULL OR v.used<v.max_uses) AND coalesce(u.used,0)<v.max_per_user",
    [$this->customer, $today->getTimestamp(), $today->getTimestamp()]
)->fetchAll();
if (!$offers) return;
?>
<link rel="stylesheet" href="/book-pairs.css?v=1">
<script defer src="/book-pairs.js?v=1"></script>
<section class="pairs-invite" id="book-pairs" data-day="<?= $e($today->format('Y-m-d')) ?>" hidden>
    <div class="pairs-art" aria-hidden="true"><i>✦</i><i>✦</i><i>✦</i></div>
    <div>
        <h2>Lật sách, mở quà</h2>
        <p>Ghép 4 cặp bìa sách để mở mã giảm đến <?= $money(max(array_column($offers, 'amount'))) ?>.</p>
    </div>
    <button type="button" aria-haspopup="dialog">Chơi ngay <span aria-hidden="true">→</span></button>
</section>
<dialog id="pairs-game" aria-labelledby="pairs-heading">
    <form method="dialog"><button aria-label="Đóng trò chơi">×</button></form>
    <h2 id="pairs-heading">Lật sách, mở quà</h2>
    <div class="pairs-play">
        <p>Lật hai thẻ mỗi lượt. Tìm đủ 4 cặp giống nhau, không giới hạn thời gian.</p>
        <div class="pairs-count"><strong>0/4 cặp</strong><span>0 lượt</span></div>
        <div class="pairs-grid"></div>
        <p class="pairs-note" role="status">Chọn một thẻ để bắt đầu.</p>
        <small>Mỗi ngày một mã ưu đãi của cửa hàng. Đăng nhập để dùng mã khi đủ giá trị đơn tối thiểu.</small>
    </div>
    <?php foreach ($offers as $offer): ?>
        <section class="pairs-prize" data-code="<?= $e($offer['code']) ?>" hidden>
            <div aria-hidden="true">✦</div>
            <h3>Giảm <?= $money($offer['amount']) ?></h3>
            <p>Cho đơn từ <?= $money($offer['minimum']) ?></p>
            <code><?= $e($offer['code']) ?></code>
            <small>Đăng nhập để sử dụng trước <?= $e($today->setTimestamp($offer['valid_until'])->format('H:i d/m/Y')) ?>, khi mã còn lượt.</small>
            <a class="button" href="/cart?voucher=<?= $e(rawurlencode($offer['code'])) ?>">Dùng mã trong giỏ hàng</a>
            <button type="button" class="pairs-replay">Chơi lại với cùng mã</button>
        </section>
    <?php endforeach; ?>
</dialog>
