<p class="crumb"><a href="/">Trang chủ</a> / <a href="/books">Sách</a> / <?= $e($book['title']) ?></p>
<style>
.book-detail.panel {grid-template-columns:minmax(0,35fr) minmax(0,65fr);align-items:start;column-gap:clamp(1.5rem,4vw,3rem);row-gap:2rem;padding:clamp(1rem,2.5vw,2.25rem)}
.book-detail .book-cover {display:grid;place-items:center;align-self:center}
.book-detail .book-cover img {display:block;max-width:100%;height:auto;max-height:26rem;object-fit:contain}
.book-detail .book-info {min-width:0;overflow-wrap:anywhere}
.book-detail .book-info h1 {margin:0 0 1rem;line-height:1.16}
.book-detail .book-info dl {margin:0;row-gap:.4rem}
.book-detail .book-offer {margin:1.35rem 0}
.book-detail .book-offer p {margin:0}
.book-detail .book-offer p + p {margin-top:.3rem}
.book-detail .book-purchase {display:flex;align-items:end;gap:.8rem 1.25rem;flex-wrap:wrap;margin:0}
.book-detail .book-purchase label {display:block;margin-bottom:.35rem}
.book-detail .book-stepper {display:inline-flex;align-items:stretch}
.book-detail .book-stepper button,.book-detail .book-stepper input {height:44px;width:44px;min-width:0;margin:0;padding:0;text-align:center}
.book-detail .book-stepper input {appearance:textfield;border-radius:0}
.book-detail .book-stepper input::-webkit-inner-spin-button {appearance:none}
.book-detail .book-stepper button {background:transparent;color:inherit;border:1px solid var(--line,#ddd);font:inherit}
.book-detail .book-stepper button:first-child {border-radius:.5rem 0 0 .5rem;border-right:0}
.book-detail .book-stepper button:last-child {border-radius:0 .5rem .5rem 0;border-left:0}
.book-detail .book-add {min-height:44px;padding-inline:1.4rem}
.book-detail .book-description {grid-column:1/-1;border-top:1px solid var(--line,#ddd);padding-top:1.5rem}
.book-detail .book-description h2 {margin:0 0 .65rem}
.book-detail .book-description p {margin:0;line-height:1.7}
@media(max-width:640px){.book-detail.panel{grid-template-columns:minmax(0,1fr);row-gap:1.5rem}.book-detail .book-cover img{max-height:18rem}.book-detail .book-add{flex:1 1 10rem}}
</style>
<article class="panel book-detail">
    <a class="book-cover" href="<?= $e($book['cover_path']) ?>" aria-label="Xem bìa sách lớn">
        <img src="<?= $e($book['cover_path']) ?>" alt="Bìa <?= $e($book['title']) ?>">
    </a>
    <div class="book-info">
        <h1><?= $e($book['title']) ?></h1>
        <dl>
            <?php foreach (['author'=>'Tác giả','publisher'=>'Nhà xuất bản','isbn'=>'ISBN','categoryName'=>'Danh mục'] as $key=>$label): ?>
                <?php if (!empty($details[$key])): ?><dt><?= $e($label) ?></dt><dd><?= $e($details[$key]) ?></dd><?php endif; ?>
            <?php endforeach; ?>
        </dl>
        <div class="book-offer"><p class="price large"><?= $money($book['price']) ?></p>
        <p><?= $book['stock'] > 0 ? 'Còn ' . $book['stock'] . ' cuốn' : 'Hết hàng' ?></p></div>
        <?php if ($book['stock'] > 0): ?>
            <form onsubmit="if (event.submitter?.name === 'buy_now') event.stopPropagation()" action="/cart" method="post" class="book-purchase">
                <input type="hidden" name="csrf" value="<?= $e($csrf) ?>">
                <input type="hidden" name="action" value="add">
                <input type="hidden" name="book" value="<?= $e($book['id']) ?>">
                <div><label for="book-quantity">Số lượng</label><div class="book-stepper"><button type="button" aria-label="Giảm số lượng" onclick="this.form.elements.quantity.stepDown()">−</button><input id="book-quantity" type="number" name="quantity" min="1" max="<?= min(99, $book['stock']) ?>" value="1" required><button type="button" aria-label="Tăng số lượng" onclick="this.form.elements.quantity.stepUp()">+</button></div></div>
                <button type="submit" class="book-add">Thêm vào giỏ hàng</button>
            <button type="submit" name="buy_now" value="1" class="book-add">Mua ngay</button>
            </form>
        <?php endif; ?>
    </div>
        <?php if (!empty($details['description'])): ?><section class="book-description"><h2>Giới thiệu sách</h2><p><?= nl2br($e($details['description'])) ?></p></section><?php endif; ?>

</article>
