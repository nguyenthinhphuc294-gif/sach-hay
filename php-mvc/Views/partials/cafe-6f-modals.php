<?php
// php-mvc/Views/partials/cafe-6f-modals.php
declare(strict_types=1);
?>
<!-- 8. MODAL TÙY CHỈNH MÓN CAFÉ 6F (DESKTOP DIALOG · MOBILE BOTTOM SHEET) -->
<div
    id="ptb-cafe-order-modal"
    class="ptb-cf-modal"
    hidden
    data-cf-order-modal
    data-lenis-prevent
    role="dialog"
    aria-modal="true"
    aria-labelledby="ptb-cf-modal-title"
>
    <div class="ptb-cf-modal__backdrop" data-cf-close-order></div>

    <div class="ptb-cf-modal__sheet" data-lenis-prevent>
        <div class="ptb-cf-modal__grab" aria-hidden="true"></div>

        <header class="ptb-cf-modal__head">
            <div class="ptb-cf-modal__hero">
                <div class="ptb-cf-modal__thumb" data-cf-m-thumb></div>
                <div class="ptb-cf-modal__info">
                    <div class="ptb-cf-modal__badges">
                        <span class="ptb-cf-modal__group" data-cf-m-group>Thực đơn 6F</span>
                        <span class="ptb-cf-modal__prep" data-cf-m-prep>⏱ 4 phút</span>
                    </div>
                    <h3 id="ptb-cf-modal-title" data-cf-m-title>Chọn món</h3>
                    <p class="ptb-cf-modal__desc" data-cf-m-desc></p>
                    <small class="ptb-cf-modal__ing" data-cf-m-ing></small>
                </div>
            </div>
            <button type="button" class="ptb-modal__close" data-cf-close-order aria-label="Đóng bảng chọn món">Đóng ×</button>
        </header>

        <form class="ptb-cf-modal__body" data-cf-order-form>
            <input type="hidden" name="cafe_item_id" data-cf-m-id value="">

            <!-- 1. Chọn Size (S / M / L) -->
            <fieldset class="ptb-cf-fieldset">
                <legend>Chọn kích cỡ / khẩu phần</legend>
                <div class="ptb-cf-opt-grid" data-cf-m-sizes></div>
            </fieldset>

            <!-- 2. Mức đường & Mức đá (tự ẩn với nhóm Bánh ngọt) -->
            <div class="ptb-cf-drink-opts" data-cf-m-drink-opts>
                <fieldset class="ptb-cf-fieldset">
                    <legend>Mức đường</legend>
                    <div class="ptb-cf-pill-row" data-cf-m-sugar>
                        <?php foreach (['0%', '30%', '50%', '70%', '100%'] as $sg): ?>
                            <label class="ptb-cf-pill">
                                <input type="radio" name="sugar" value="<?= $e($sg) ?>"<?= $sg === '70%' ? ' checked' : '' ?>>
                                <span><?= $e($sg) ?></span>
                            </label>
                        <?php endforeach; ?>
                    </div>
                </fieldset>

                <fieldset class="ptb-cf-fieldset">
                    <legend>Mức đá / nhiệt độ</legend>
                    <div class="ptb-cf-pill-row" data-cf-m-ice>
                        <?php foreach (['Không đá', 'Ít đá', 'Bình thường', 'Ấm nóng'] as $ic): ?>
                            <label class="ptb-cf-pill">
                                <input type="radio" name="ice" value="<?= $e($ic) ?>"<?= $ic === 'Bình thường' ? ' checked' : '' ?>>
                                <span><?= $e($ic) ?></span>
                            </label>
                        <?php endforeach; ?>
                    </div>
                </fieldset>
            </div>

            <!-- 3. Topping thêm -->
            <fieldset class="ptb-cf-fieldset" data-cf-m-toppings-wrap>
                <legend>Topping thêm (tùy chọn)</legend>
                <div class="ptb-cf-top-grid" data-cf-m-toppings></div>
            </fieldset>

            <!-- 4. Ghi chú cho Barista -->
            <div class="ptb-cf-fieldset">
                <label class="ptb-cf-label" for="ptb-cf-note-input">Ghi chú cho quầy Barista Tầng 6</label>
                <input
                    id="ptb-cf-note-input"
                    type="text"
                    name="note"
                    maxlength="120"
                    data-cf-m-note
                    class="ptb-cf-note-input"
                    placeholder="Ví dụ: Ít kem, để riêng đá, hâm ấm bánh, phục vụ tại bàn cạnh cửa kính..."
                >
            </div>

            <!-- 5. Gợi ý "Ăn kèm hợp vị" (chọn nước -> gợi ý bánh + sách Tầng 6; chọn bánh -> gợi ý nước + sách Tầng 6) -->
            <section class="ptb-cf-pairbox" aria-label="Gợi ý ăn kèm và đọc kèm hợp vị">
                <div class="ptb-cf-pairbox__head">
                    <strong>✨ Ăn kèm &amp; Đọc kèm hợp vị tại Tầng 6</strong>
                    <small data-cf-pair-hint>Gợi ý phối vị từ Barista &amp; Thủ thư Phúc Thịnh</small>
                </div>
                <div class="ptb-cf-pairbox__list" data-cf-m-pairings></div>
            </section>
        </form>

        <footer class="ptb-cf-modal__foot">
            <div class="ptb-cf-qty" aria-label="Số lượng phần đặt">
                <button type="button" class="ptb-cf-qty__btn" data-cf-qty-step="-1" aria-label="Giảm số lượng">−</button>
                <input type="number" min="1" max="50" value="1" data-cf-m-qty aria-label="Số lượng món">
                <button type="button" class="ptb-cf-qty__btn" data-cf-qty-step="1" aria-label="Tăng số lượng">+</button>
            </div>

            <button type="button" class="ptb-btn ptb-btn--primary ptb-cf-submit-btn" data-cf-submit-order>
                <span>+ Thêm giỏ</span>
                <strong data-cf-m-total>45.000 ₫</strong>
            </button>
        </footer>
    </div>
</div>
