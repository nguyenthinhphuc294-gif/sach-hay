<?php
$checkoutIdempotencyKey = bin2hex(random_bytes(16));
$defaultProv = $purchase['input']['province'] ?? ($customerProvince ?? 'Đồng Nai');
$defaultDist = $purchase['input']['district'] ?? ($customerDistrict ?? 'Biên Hòa');
$defaultWard = $purchase['input']['ward'] ?? ($customerWard ?? 'Phước Tân');
?>
<div class="checkout-forms-panel">
    <script type="application/json" id="checkoutItemsData"><?= json_encode($checkoutItems ?? [], JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) ?></script>

    <form action="/checkout" method="post" id="checkout-main-form" class="checkout-form-styled">
        <input type="hidden" name="csrf" value="<?= $e($csrf) ?>">
        <input type="hidden" name="idempotency_key" value="<?= $e($checkoutIdempotencyKey) ?>">

        <!-- THẺ 1: THÔNG TIN NGƯỜI NHẬN -->
        <div class="form-section-card">
            <div class="fsec-header">
                <span class="fsec-num">1</span>
                <h2>Thông Tin Người Nhận Hàng</h2>
            </div>
            <div class="form-row-2">
                <div class="form-field">
                    <label for="co-name">Họ và tên người nhận <span class="required">*</span></label>
                    <input id="co-name" name="customerName" required maxlength="100" autocomplete="name" value="<?= $e($defaultName) ?>" placeholder="Ví dụ: Nguyễn Văn A">
                </div>
                <div class="form-field">
                    <label for="co-phone">Số điện thoại liên hệ <span class="required">*</span></label>
                    <input id="co-phone" name="phone" type="tel" required pattern="0[0-9]{9}" autocomplete="tel" title="Số điện thoại gồm 10 chữ số, bắt đầu bằng số 0" value="<?= $e($defaultPhone) ?>" placeholder="Ví dụ: 0912345678 (10 số)">
                </div>
            </div>
            <div class="form-field">
                <label for="co-email">Địa chỉ Email nhận mã đơn &amp; tra cứu <span class="required">*</span></label>
                <input id="co-email" name="email" type="email" required autocomplete="email" value="<?= $e($defaultEmail) ?>" placeholder="email@gmail.com để nhận thông tin đơn">
            </div>
        </div>

        <!-- THẺ 2: ĐỊA CHỈ GIAO HÀNG -->
        <div class="form-section-card" id="checkout-address-section">
            <div class="fsec-header">
                <span class="fsec-num">2</span>
                <h2>Địa Chỉ Giao Hàng Tận Nơi</h2>
            </div>
            <div class="form-row-3">
                <div class="form-field">
                    <label for="co-prov">Tỉnh / Thành phố <span class="required">*</span></label>
                    <input id="co-prov" name="province" required maxlength="150" autocomplete="address-level1" value="<?= $e($defaultProv ?: 'Đồng Nai') ?>" placeholder="Tỉnh / Thành phố">
                </div>
                <div class="form-field">
                    <label for="co-dist">Quận / Huyện <span class="required">*</span></label>
                    <input id="co-dist" name="district" required maxlength="150" autocomplete="address-level2" value="<?= $e($defaultDist ?: 'Biên Hòa') ?>" placeholder="Quận / Huyện">
                </div>
                <div class="form-field">
                    <label for="co-ward">Phường / Xã <span class="required">*</span></label>
                    <input id="co-ward" name="ward" required maxlength="150" value="<?= $e($defaultWard ?: 'Phước Tân') ?>" placeholder="Phường / Xã">
                </div>
            </div>
            <div class="form-field">
                <label for="co-addr">Địa chỉ cụ thể (Số nhà, tên đường...) <span class="required">*</span></label>
                <input id="co-addr" name="address" required maxlength="150" autocomplete="street-address" value="<?= $e($defaultAddress) ?>" placeholder="Ví dụ: 123 Đường Nguyễn Ái Quốc, KP 3">
            </div>
        </div>

        <!-- THẺ 3: PHƯƠNG THỨC THANH TOÁN -->
        <div class="form-section-card">
            <div class="fsec-header">
                <span class="fsec-num">3</span>
                <h2>Phương Thức Thanh Toán</h2>
            </div>
            <div class="payment-methods-grid">
                <?php
                $currMethod = $purchase['input']['paymentMethod'] ?? 'COD';
                if ($currMethod === 'BANK_TRANSFER' && !$bankAvailable) {
                    $currMethod = 'COD';
                }
                $methods = [
                    'COD' => [
                        'title' => 'Thanh toán tiền mặt khi nhận hàng (COD)',
                        'desc' => 'Nhận sách tận nơi, kiểm tra ngoại quan sách rồi mới thanh toán tiền mặt cho bưu tá.',
                        'icon' => '💵',
                    ],
                    'BANK_TRANSFER' => [
                        'title' => 'Chuyển khoản VietQR tức thì (Tự động xác nhận)',
                        'desc' => 'Quét mã VietQR qua ứng dụng ngân hàng bất kỳ, hệ thống đối soát tự động sau vài giây.',
                        'icon' => '🏦',
                        'available' => $bankAvailable,
                    ],
                    'STORE_PICKUP' => [
                        'title' => 'Nhận trực tiếp tại Nhà sách Sách Hay (Biên Hòa)',
                        'desc' => 'Miễn phí vận chuyển 100%, sách được giữ sẵn tại quầy phục vụ của nhà sách.',
                        'icon' => '🏪',
                    ],
                ];
                ?>
                <?php foreach ($methods as $key => $m):
                    if (isset($m['available']) && !$m['available']) continue;
                ?>
                    <label class="payment-radio-card <?= $currMethod === $key ? 'selected' : '' ?>">
                        <input type="radio" name="paymentMethod" value="<?= $e($key) ?>" <?= $currMethod === $key ? 'checked' : '' ?>>
                        <div class="pradio-icon"><?= $m['icon'] ?></div>
                        <div class="pradio-content">
                            <strong class="pradio-title"><?= $e($m['title']) ?></strong>
                            <p class="pradio-desc"><?= $e($m['desc']) ?></p>
                        </div>
                        <span class="pradio-check">✓</span>
                    </label>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- THẺ 4: GHI CHÚ ĐƠN HÀNG -->
        <div class="form-section-card">
            <div class="fsec-header">
                <span class="fsec-num">4</span>
                <h2>Ghi Chú Đơn Hàng (Tùy chọn)</h2>
            </div>
            <div class="form-field">
                <label for="co-notes" class="sr-only">Ghi chú đơn hàng (tùy chọn)</label>
                <textarea id="co-notes" name="notes" rows="2" maxlength="400" placeholder="Ví dụ: Giao giờ hành chính, gọi trước khi giao, đóng gói quà tặng..."><?= $e($purchase['input']['notes'] ?? '') ?></textarea>
            </div>
        </div>

        <input type="hidden" name="voucherCode" id="hidden-voucher-input" value="<?= $e(!empty($email) ? $defaultVoucher : '') ?>">
        <input type="hidden" name="action" value="place_direct" id="checkout-action-field">
    </form>
</div>
