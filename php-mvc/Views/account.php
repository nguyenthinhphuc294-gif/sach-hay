<p class="crumb"><a href="/">Trang chủ</a> / Tài khoản</p>

<?php if (!empty($isAdmin)): ?>
    <section class="admin-banner-card">
        <div class="admin-banner-content">
            <span class="admin-shield-icon">🛡️</span>
            <div>
                <h2 class="admin-banner-title">Bạn đang đăng nhập phiên Quản Trị Viên (Admin)</h2>
                <p class="admin-banner-sub">Bạn có toàn quyền quản lý kho sách, xem và cập nhật trạng thái đơn hàng, doanh thu và tin nhắn khách hàng.</p>
            </div>
        </div>
        <div class="admin-banner-actions">
            <a href="/admin" class="button admin-enter-btn">Vào Bảng Quản Trị &rarr;</a>
            <button type="button" class="secondary" data-admin-logout>Đăng xuất Admin</button>
        </div>
    </section>
<?php endif; ?>

<?php if (!$email): ?>
    <div class="auth-wrapper">
        <div class="auth-card">
            <div class="auth-header">
                <span class="auth-badge-icon"><?php $icon = 'user'; require __DIR__ . '/store-icon.php'; ?></span>
                <h1>Tài Khoản Sách Hay</h1>
                <p class="auth-subhead">Đăng nhập để áp mã voucher thành viên, tích Sách Xu và lưu sẵn địa chỉ nhận sách</p>
            </div>

            <div class="auth-tabs" role="tablist">
                <button type="button" class="auth-tab active" id="tab-btn-login" data-auth-tab="login" role="tab" aria-selected="true" aria-controls="auth-panel-login">
                    Đăng Nhập
                </button>
                <button type="button" class="auth-tab" id="tab-btn-register" data-auth-tab="register" role="tab" aria-selected="false" aria-controls="auth-panel-register">
                    Đăng Ký
                </button>
            </div>

            <div class="auth-body">
                <div id="auth-panel-login" class="auth-panel" role="tabpanel" aria-labelledby="tab-btn-login">
                    <form action="/account" method="post" class="auth-form">
                        <input type="hidden" name="csrf" value="<?= $e($csrf) ?>">
                        <input type="hidden" name="action" value="login">
                        <input type="hidden" name="redirect" value="<?= $e($redirectTarget ?? '') ?>">

                        <div class="form-group">
                            <label for="login-email">Địa chỉ Email</label>
                            <input type="email" id="login-email" name="email" required maxlength="254" autocomplete="email" placeholder="Ví dụ: khachhang@gmail.com">
                        </div>

                        <div class="form-group">
                            <div class="label-row">
                                <label for="login-password">Mật khẩu</label>
                                <button type="button" class="link-inline-btn sub-link" data-action="toggle-hint" data-target="login-forgot-hint">Quên mật khẩu?</button>
                            </div>
                            <p id="login-forgot-hint" class="inline-alert is-info" hidden>Quý khách vui lòng gửi tin nhắn tại trang <a href="/about#support-contact" style="text-decoration: underline; font-weight: 700;">Liên hệ</a> để được hỗ trợ khôi phục mật khẩu.</p>
                            <div class="password-wrapper">
                                <input type="password" id="login-password" name="password" required minlength="6" maxlength="128" autocomplete="current-password" placeholder="Nhập mật khẩu của bạn">
                                <button type="button" class="toggle-password" data-action="toggle-password" data-target="login-password" aria-label="Xem mật khẩu" aria-pressed="false" title="Xem/Ẩn mật khẩu">
                                    <span class="eye-icon" aria-hidden="true">👁️</span>
                                </button>
                            </div>
                        </div>

                        <button type="submit" class="auth-btn-primary">Đăng Nhập</button>

                        <div class="auth-footer-links">
                            <p class="auth-switch-text">
                                Chưa có tài khoản? <button type="button" class="link-inline-btn" data-auth-tab="register">Đăng ký tài khoản mới</button>
                            </p>
                            <div class="admin-quick-link">
                                <span>Bạn là Quản trị viên?</span>
                                <a href="/admin">Đăng nhập Admin tại đây 🛡️</a>
                            </div>
                        </div>
                    </form>
                </div>

                <div id="auth-panel-register" class="auth-panel" role="tabpanel" aria-labelledby="tab-btn-register" hidden style="display: none;">
                    <form action="/account" method="post" class="auth-form" id="authRegisterForm">
                        <input type="hidden" name="csrf" value="<?= $e($csrf) ?>">
                        <input type="hidden" name="action" value="register">
                        <input type="hidden" name="redirect" value="<?= $e($redirectTarget ?? '') ?>">

                        <div class="form-group">
                            <label for="reg-email">Địa chỉ Email</label>
                            <input type="email" id="reg-email" name="email" required maxlength="254" autocomplete="email" placeholder="Ví dụ: nguyenvana@gmail.com">
                            <small class="form-hint">Email sẽ dùng để nhận thông tin đơn hàng và đăng nhập.</small>
                        </div>

                        <div class="form-group">
                            <label for="reg-password">Tạo Mật khẩu</label>
                            <div class="password-wrapper">
                                <input type="password" id="reg-password" name="password" required minlength="6" maxlength="128" autocomplete="new-password" placeholder="Tối thiểu 6 ký tự">
                                <button type="button" class="toggle-password" data-action="toggle-password" data-target="reg-password" aria-label="Xem mật khẩu" aria-pressed="false" title="Xem/Ẩn mật khẩu">
                                    <span class="eye-icon" aria-hidden="true">👁️</span>
                                </button>
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="reg-password-confirm">Xác nhận lại Mật khẩu</label>
                            <div class="password-wrapper">
                                <input type="password" id="reg-password-confirm" name="password_confirm" required minlength="6" maxlength="128" autocomplete="new-password" aria-describedby="reg-match-error" placeholder="Nhập lại mật khẩu vừa tạo">
                                <button type="button" class="toggle-password" data-action="toggle-password" data-target="reg-password-confirm" aria-label="Xem mật khẩu" aria-pressed="false" title="Xem/Ẩn mật khẩu">
                                    <span class="eye-icon" aria-hidden="true">👁️</span>
                                </button>
                            </div>
                            <small id="reg-match-error" class="form-error" style="display: none;">Mật khẩu xác nhận không khớp!</small>
                        </div>

                        <p class="policy-note">
                            Bằng việc nhấn Đăng ký, bạn đồng ý với Điều khoản dịch vụ và Chính sách bảo mật của Nhà sách Sách Hay.
                        </p>

                        <button type="submit" class="auth-btn-primary">Tạo Tài Khoản</button>

                        <p class="auth-switch-text">
                            Đã có tài khoản? <button type="button" class="link-inline-btn" data-auth-tab="login">Đăng nhập ngay</button>
                        </p>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- TRA CỨU ĐƠN HÀNG CHO KHÁCH KHÔNG CẦN ĐĂNG NHẬP -->
    <section class="auth-wrapper" id="order-lookup" aria-labelledby="lookup-heading" style="margin-top: 1.25rem;">
        <div class="auth-card">
            <div class="auth-body">
                <h2 id="lookup-heading" style="margin:0 0 .3rem;font-size:1.15rem;">📦 Tra Cứu Nhanh Đơn Hàng Đã Đặt</h2>
                <p class="muted" style="font-size:.86rem;margin:0 0 1rem;">Nhập mã đơn hàng (ví dụ <code>SH-...</code>) cùng Số điện thoại hoặc Email khi đặt hàng.</p>
                <p id="guestLookupAlert" class="inline-alert" role="alert" hidden></p>
                <form id="guestOrderLookupForm" class="auth-form">
                    <div class="form-row-2">
                        <div class="form-group">
                            <label for="lookup-code">Mã đơn hàng</label>
                            <input type="text" id="lookup-code" name="orderCode" required maxlength="40" placeholder="Ví dụ: SH-8F3A21C0">
                        </div>
                        <div class="form-group">
                            <label for="lookup-contact">SĐT hoặc Email đặt hàng</label>
                            <input type="text" id="lookup-contact" name="contact" required maxlength="160" placeholder="0912345678 hoặc email@...">
                        </div>
                    </div>
                    <button type="submit" class="secondary" style="width:100%;min-height:44px;">Tra cứu trạng thái đơn</button>
                </form>
                <div id="guestLookupResult" class="lookup-result-box" hidden></div>
            </div>
        </div>
    </section>

<?php else: ?>
    <?php
    $fullSavedAddr = implode(', ', array_filter([
        $customerAddress ?: '',
        $customerWard ?? '',
        $customerDistrict ?? '',
        $customerProvince ?? '',
    ]));
    ?>
    <div class="account-dashboard" data-cart-count="<?= (int) array_sum($_SESSION['cart'] ?? []) ?>">
        <section class="profile-hero-card">
            <div class="profile-main-meta">
                <div class="profile-avatar-wrap">
                    <div class="profile-avatar"><?= strtoupper(substr($email, 0, 1)) ?></div>
                    <span class="vip-crown-badge" title="Hội viên thân thiết">⭐</span>
                </div>
                <div class="profile-info">
                    <div class="profile-name-row">
                        <h1 class="profile-title"><?= $e($customerName ?: 'Khách Hàng Sách Hay') ?></h1>
                        <span class="profile-tier-badge">Hạng Bạc · Thân thiết</span>
                    </div>
                    <p class="profile-email">
                        <span>✉️ <?= $e($email) ?></span>
                        <?php if ($customerPhone): ?><span>📞 <?= $e($customerPhone) ?></span><?php endif; ?>
                    </p>
                    <p class="profile-joined-text">Thành viên từ: 2026 · Sách Hay Online Club</p>
                </div>
            </div>
            <div class="profile-hero-actions">
                <button type="button" class="btn-edit-profile" data-portal-tab="profile">Chỉnh sửa hồ sơ</button>
                <form class="profile-logout-form" action="/account" method="post" style="display:inline;">
                    <input type="hidden" name="csrf" value="<?= $e($csrf) ?>">
                    <button type="submit" class="secondary btn-logout" name="action" value="logout" title="Đăng xuất">Đăng xuất</button>
                </form>
            </div>
        </section>

        <div class="account-stats-grid">
            <button type="button" class="stat-card stat-card--btn" data-portal-tab="orders">
                <div class="stat-icon-box blue">📦</div>
                <div class="stat-content">
                    <span class="stat-label">Đơn Hàng Của Tôi</span>
                    <strong class="stat-value"><?= count($orders) ?> đơn</strong>
                    <small class="stat-sub"><?= $completedCount ?> đơn hoàn tất</small>
                </div>
            </button>
            <div class="stat-card">
                <div class="stat-icon-box green">💰</div>
                <div class="stat-content">
                    <span class="stat-label">Tổng Chi Tiêu</span>
                    <strong class="stat-value"><?= $money($totalSpent) ?></strong>
                    <small class="stat-sub">Tích lũy từ đơn đã mua</small>
                </div>
            </div>
            <button type="button" class="stat-card stat-card--btn" data-portal-tab="membership">
                <div class="stat-icon-box amber">🪙</div>
                <div class="stat-content">
                    <span class="stat-label">Sách Xu Thưởng</span>
                    <strong class="stat-value"><?= number_format($points) ?> Xu</strong>
                    <small class="stat-sub">Quy đổi ~<?= $money($points * 100) ?></small>
                </div>
            </button>
            <button type="button" class="stat-card stat-card--btn" data-portal-tab="vouchers">
                <div class="stat-icon-box red">🎟️</div>
                <div class="stat-content">
                    <span class="stat-label">Mã Giảm Giá</span>
                    <strong class="stat-value"><?= count($vouchers) ?> Voucher</strong>
                    <small class="stat-sub">Khả dụng áp dụng ngay</small>
                </div>
            </button>
        </div>

        <div class="account-portal-layout">
            <aside class="account-sidebar-nav">
                <div class="sidebar-title">Menu Tài Khoản</div>
                <nav class="portal-nav-links" aria-label="Menu tài khoản">
                    <button type="button" class="portal-nav-item active" id="pnav-orders" aria-current="page" data-portal-tab="orders">
                        <span class="nav-icon">📦</span>
                        <span class="nav-label">Đơn Hàng Của Tôi</span>
                        <span class="nav-badge"><?= count($orders) ?></span>
                    </button>
                    <button type="button" class="portal-nav-item" id="pnav-vouchers" data-portal-tab="vouchers">
                        <span class="nav-icon">🎟️</span>
                        <span class="nav-label">Kho Voucher &amp; Ưu Đãi</span>
                        <span class="nav-badge highlight"><?= count($vouchers) ?></span>
                    </button>
                    <button type="button" class="portal-nav-item" id="pnav-address" data-portal-tab="address">
                        <span class="nav-icon">📍</span>
                        <span class="nav-label">Sổ Địa Chỉ Nhận Hàng</span>
                    </button>
                    <button type="button" class="portal-nav-item" id="pnav-profile" data-portal-tab="profile">
                        <span class="nav-icon">👤</span>
                        <span class="nav-label">Thông Tin Cá Nhân</span>
                    </button>
                    <button type="button" class="portal-nav-item" id="pnav-security" data-portal-tab="security">
                        <span class="nav-icon">🔒</span>
                        <span class="nav-label">Đổi Mật Khẩu &amp; Bảo Mật</span>
                    </button>
                    <button type="button" class="portal-nav-item" id="pnav-membership" data-portal-tab="membership">
                        <span class="nav-icon">⭐</span>
                        <span class="nav-label">Đặc Quyền Hội Viên</span>
                    </button>
                </nav>
            </aside>

            <div class="account-main-content">
                <div id="ptab-orders" class="portal-tab-pane active">
                    <div class="tab-pane-header">
                        <h2>Đơn Hàng Của Bạn</h2>
                        <span class="muted">Hiển thị lịch sử mua sách</span>
                    </div>

                    <div class="order-filter-bar" role="group" aria-label="Lọc theo trạng thái đơn hàng">
                        <button type="button" class="filter-chip active" aria-pressed="true" data-order-filter="all">Tất cả (<?= count($orders) ?>)</button>
                        <button type="button" class="filter-chip" aria-pressed="false" data-order-filter="pending">Chờ xử lý</button>
                        <button type="button" class="filter-chip" aria-pressed="false" data-order-filter="confirmed">Đã xác nhận</button>
                        <button type="button" class="filter-chip" aria-pressed="false" data-order-filter="shipping">Đang giao</button>
                        <button type="button" class="filter-chip" aria-pressed="false" data-order-filter="completed">Hoàn thành</button>
                        <button type="button" class="filter-chip" aria-pressed="false" data-order-filter="cancelled">Đã hủy</button>
                    </div>

                    <?php if (!$orders): ?>
                        <div class="empty-orders-card">
                            <div class="empty-orders-illustration">📦</div>
                            <h3>Bạn chưa có đơn hàng nào</h3>
                            <p class="muted">Hàng trăm tựa sách hay đang chờ đón bạn khám phá với nhiều ưu đãi hấp dẫn!</p>
                            <a href="/books" class="button btn-browse-books">Khám phá sách ngay &rarr;</a>
                        </div>
                    <?php else: ?>
                        <div class="order-cards-list">
                            <?php foreach ($orders as $record):
                                $order = $record['order'];
                                $payment = $record['payment'] ?? null;
                                $status = $order['status'] ?? 'pending';
                            ?>
                                <article class="order-ticket-card" data-order-status="<?= $e($status) ?>">
                                    <div class="order-card-header">
                                        <div class="order-meta-info">
                                            <span class="order-id-tag">#<?= $e($order['orderCode']) ?></span>
                                            <span class="order-date-text">📅 <?= date('d/m/Y H:i', strtotime($order['createdAt'] ?? ($order['created_at'] ?? 'now'))) ?></span>
                                            <span class="order-payment-method">Thanh toán: <?= $e($order['paymentMethod']) ?></span>
                                        </div>
                                        <span class="order-status-pill status-<?= $e($status) ?>">
                                            <?= $e($statusNames[$status] ?? $status) ?>
                                        </span>
                                    </div>

                                    <div class="order-items-summary">
                                        <ul class="order-item-rows">
                                            <?php foreach ($order['items'] as $item): ?>
                                                <li class="order-item-row">
                                                    <span class="item-name">📚 <?= $e($item['title']) ?></span>
                                                    <span class="item-qty">x<?= (int) $item['quantity'] ?></span>
                                                    <span class="item-price"><?= $money($item['price']) ?></span>
                                                </li>
                                            <?php endforeach; ?>
                                        </ul>
                                    </div>

                                    <?php if ($payment && $payment['status'] === 'pending' && !empty($payment['qrUrl'])): ?>
                                        <div class="order-vietqr-box"
                                             data-payment-url="/api/checkout/orders/<?= $e($order['orderCode']) ?>/payment"
                                             data-payment-token="<?= $e($payment['token'] ?? '') ?>">
                                            <img src="<?= $e($payment['qrUrl']) ?>" alt="Mã VietQR" class="vietqr-img">
                                            <div class="vietqr-info">
                                                <strong>Chuyển khoản VietQR tự động xác nhận</strong>
                                                <p><?= $e($payment['bankName']) ?> · STK: <code><?= $e($payment['accountNumber']) ?></code></p>
                                                <p>Chủ TK: <b><?= $e($payment['accountName']) ?></b> · Số tiền: <span class="price"><?= $money($payment['amount']) ?></span></p>
                                                <p>Nội dung CK: <code><?= $e($order['orderCode']) ?></code></p>
                                            </div>
                                        </div>
                                    <?php endif; ?>

                                    <div class="order-card-footer">
                                        <div class="order-total-block">
                                            <span class="total-label">Tổng thanh toán:</span>
                                            <strong class="total-amount"><?= $money($order['total']) ?></strong>
                                        </div>
                                        <div class="order-card-actions">
                                            <?php if ($status === 'pending' && ($payment['status'] ?? '') !== 'paid'): ?>
                                                <form action="/account" method="post" style="display:inline;" data-confirm-cancel>
                                                    <input type="hidden" name="csrf" value="<?= $e($csrf) ?>">
                                                    <input type="hidden" name="id" value="<?= $e($order['id']) ?>">
                                                    <button type="submit" class="secondary btn-cancel-order" name="action" value="cancel">Hủy đơn</button>
                                                </form>
                                            <?php endif; ?>
                                            <a href="/checkout/success?code=<?= $e(rawurlencode($order['orderCode'])) ?>" class="button secondary btn-reorder">Xem chi tiết</a>
                                        </div>
                                    </div>
                                </article>
                            <?php endforeach; ?>
                        </div>
                        <div id="orders-filter-empty" class="tab-empty-state" hidden>
                            <p style="margin:0 0 .65rem;">Không có đơn hàng nào ở trạng thái này.</p>
                            <button type="button" class="secondary" data-order-filter="all">Xem tất cả đơn hàng</button>
                        </div>
                    <?php endif; ?>
                </div>

                <div id="ptab-vouchers" class="portal-tab-pane" style="display: none;">
                    <div class="tab-pane-header">
                        <div>
                            <h2>Kho Voucher &amp; Mã Giảm Giá (<?= count($vouchers) ?> Mã)</h2>
                            <span class="muted">Áp dụng mã tại bước thanh toán để nhận ngay ưu đãi</span>
                        </div>
                    </div>

                    <div class="voucher-filter-bar" role="group" aria-label="Lọc loại mã giảm giá">
                        <button type="button" class="vfilter-chip active" aria-pressed="true" data-voucher-filter="all">
                            Tất cả (<?= count($vouchers) ?>)
                        </button>
                        <button type="button" class="vfilter-chip vfilter-freeship" aria-pressed="false" data-voucher-filter="shipping">
                            🚚 Miễn phí vận chuyển (<?= count(array_filter($vouchers, fn($x) => $x['kind'] === 'shipping' || stripos($x['code'], 'SHIP') !== false)) ?>)
                        </button>
                        <button type="button" class="vfilter-chip" aria-pressed="false" data-voucher-filter="percentage">
                            🏷️ Giảm phần trăm (<?= count(array_filter($vouchers, fn($x) => $x['kind'] === 'percentage' && stripos($x['code'], 'SHIP') === false)) ?>)
                        </button>
                        <button type="button" class="vfilter-chip" aria-pressed="false" data-voucher-filter="fixed">
                            💰 Giảm tiền mặt (<?= count(array_filter($vouchers, fn($x) => $x['kind'] === 'fixed' && stripos($x['code'], 'SHIP') === false)) ?>)
                        </button>
                    </div>

                    <div class="vouchers-grid">
                        <?php foreach ($vouchers as $v):
                            $isShipping = $v['kind'] === 'shipping' || stripos($v['code'], 'SHIP') !== false;
                            $valText = $v['kind'] === 'percentage' ? ($v['value'] . '%') : $money($v['value']);
                            $kindLabel = $isShipping ? 'Miễn phí vận chuyển' : ($v['kind'] === 'percentage' ? 'Giảm phần trăm' : 'Giảm tiền mặt');
                        ?>
                            <div class="voucher-ticket-card <?= $isShipping ? 'voucher-freeship' : '' ?>" data-kind="<?= $isShipping ? 'shipping' : $e($v['kind']) ?>">
                                <div class="voucher-ticket-left">
                                    <span class="voucher-icon"><?= $isShipping ? '🚚' : ($v['kind'] === 'percentage' ? '🏷️' : '💰') ?></span>
                                    <strong class="voucher-amount"><?= $valText ?></strong>
                                    <span class="voucher-badge-type"><?= $kindLabel ?></span>
                                </div>
                                <div class="voucher-ticket-right">
                                    <h3 class="voucher-title">Mã: <code><?= $e($v['code']) ?></code></h3>
                                    <p class="voucher-desc">
                                        <?= $v['minimum'] > 0 ? ('Đơn tối thiểu ' . $money($v['minimum'])) : 'Áp dụng cho mọi giá trị đơn' ?>
                                        <?= $v['cap'] ? (' · Tối đa ' . $money($v['cap'])) : '' ?>
                                    </p>
                                    <p class="voucher-date">HSD: <?= date('d/m/Y', (int) $v['valid_until']) ?></p>
                                    <button type="button" class="btn-copy-code btn-apply-voucher" data-apply-voucher="<?= $e($v['code']) ?>">Áp dụng ngay</button>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    <div id="vouchers-filter-empty" class="tab-empty-state" hidden>
                        <p style="margin:0 0 .65rem;">Không có mã giảm giá nào trong nhóm này.</p>
                        <button type="button" class="secondary" data-voucher-filter="all">Xem tất cả voucher</button>
                    </div>
                </div>

                <div id="ptab-address" class="portal-tab-pane" style="display: none;">
                    <div class="tab-pane-header">
                        <h2>Sổ Địa Chỉ Giao Hàng</h2>
                        <span class="muted">Lưu trữ bền vững cho các lần đặt sách tiếp theo</span>
                    </div>

                    <div class="address-cards-wrapper">
                        <div class="address-card default-address">
                            <div class="address-card-header">
                                <span class="address-tag-default">Địa chỉ mặc định</span>
                                <span class="address-icon">🏠</span>
                            </div>
                            <div class="address-card-body">
                                <h3 class="recipient-name"><?= $e($customerName ?: 'Chưa cập nhật họ tên') ?></h3>
                                <p class="recipient-phone">📞 <?= $e($customerPhone ?: 'Chưa cập nhật SĐT') ?></p>
                                <p class="recipient-location">📍 <?= $e($fullSavedAddr ?: 'Chưa lưu địa chỉ giao sách mặc định') ?></p>
                            </div>
                            <div class="address-card-footer">
                                <button type="button" class="btn-text-action" data-action="scroll-address-form">Chỉnh sửa</button>
                            </div>
                        </div>

                        <div id="edit-address-form-box" class="portal-form-card">
                            <h3>Cập Nhật Địa Chỉ Giao Sách</h3>
                            <form action="/account" method="post" class="standard-portal-form">
                                <input type="hidden" name="csrf" value="<?= $e($csrf) ?>">
                                <input type="hidden" name="action" value="update_profile">
                                <input type="hidden" name="from_address_tab" value="1">

                                <div class="form-row-2">
                                    <div class="form-group">
                                        <label for="addr-name">Họ và tên người nhận</label>
                                        <input type="text" id="addr-name" name="name" required maxlength="100" value="<?= $e($customerName ?: '') ?>" placeholder="Ví dụ: Nguyễn Văn A">
                                    </div>
                                    <div class="form-group">
                                        <label for="addr-phone">Số điện thoại liên hệ</label>
                                        <input type="tel" id="addr-phone" name="phone" required pattern="0[0-9]{9}" value="<?= $e($customerPhone ?: '') ?>" placeholder="Ví dụ: 0912345678">
                                    </div>
                                </div>

                                <div class="profile-address-grid">
                                    <div class="form-group">
                                        <label for="addr-province">Tỉnh / Thành phố</label>
                                        <input type="text" id="addr-province" name="province" required maxlength="150" value="<?= $e($customerProvince ?: 'Đồng Nai') ?>" placeholder="Tỉnh / Thành phố">
                                    </div>
                                    <div class="form-group">
                                        <label for="addr-district">Quận / Huyện</label>
                                        <input type="text" id="addr-district" name="district" required maxlength="150" value="<?= $e($customerDistrict ?: 'Biên Hòa') ?>" placeholder="Quận / Huyện">
                                    </div>
                                    <div class="form-group">
                                        <label for="addr-ward">Phường / Xã</label>
                                        <input type="text" id="addr-ward" name="ward" required maxlength="150" value="<?= $e($customerWard ?: 'Phước Tân') ?>" placeholder="Phường / Xã">
                                    </div>
                                </div>

                                <div class="form-group">
                                    <label for="addr-address">Số nhà, tên đường</label>
                                    <input type="text" id="addr-address" name="address" required maxlength="255" value="<?= $e($customerAddress ?: '') ?>" placeholder="Ví dụ: Số 123 Đường Nguyễn Ái Quốc, KP 3">
                                </div>

                                <button type="submit" class="button btn-save-profile">Lưu địa chỉ giao hàng</button>
                            </form>
                        </div>
                    </div>
                </div>

                <div id="ptab-profile" class="portal-tab-pane" style="display: none;">
                    <div class="tab-pane-header">
                        <h2>Hồ Sơ Cá Nhân</h2>
                        <span class="muted">Thông tin tự động điền sẵn khi thanh toán</span>
                    </div>

                    <div class="portal-form-card">
                        <form action="/account" method="post" class="standard-portal-form">
                            <input type="hidden" name="csrf" value="<?= $e($csrf) ?>">
                            <input type="hidden" name="action" value="update_profile">

                            <div class="form-group">
                                <label for="prof-email">Địa chỉ Email (Cố định theo tài khoản)</label>
                                <input type="email" id="prof-email" value="<?= $e($email) ?>" readonly disabled class="input-disabled">
                            </div>

                            <div class="form-row-2">
                                <div class="form-group">
                                    <label for="prof-name">Họ và tên</label>
                                    <input type="text" id="prof-name" name="name" maxlength="100" value="<?= $e($customerName ?: '') ?>" placeholder="Nhập họ và tên của bạn">
                                </div>
                                <div class="form-group">
                                    <label for="prof-phone">Số điện thoại (10 số)</label>
                                    <input type="tel" id="prof-phone" name="phone" pattern="0[0-9]{9}" value="<?= $e($customerPhone ?: '') ?>" placeholder="09xxxxxxxx">
                                </div>
                            </div>

                            <div class="profile-address-grid">
                                <div class="form-group">
                                    <label for="prof-prov">Tỉnh / Thành phố</label>
                                    <input type="text" id="prof-prov" name="province" maxlength="150" value="<?= $e($customerProvince ?: '') ?>" placeholder="Đồng Nai">
                                </div>
                                <div class="form-group">
                                    <label for="prof-dist">Quận / Huyện</label>
                                    <input type="text" id="prof-dist" name="district" maxlength="150" value="<?= $e($customerDistrict ?: '') ?>" placeholder="Biên Hòa">
                                </div>
                                <div class="form-group">
                                    <label for="prof-ward">Phường / Xã</label>
                                    <input type="text" id="prof-ward" name="ward" maxlength="150" value="<?= $e($customerWard ?: '') ?>" placeholder="Phước Tân">
                                </div>
                            </div>

                            <div class="form-group">
                                <label for="prof-address">Số nhà, tên đường</label>
                                <input type="text" id="prof-address" name="address" maxlength="255" value="<?= $e($customerAddress ?: '') ?>" placeholder="Địa chỉ giao sách mặc định">
                            </div>

                            <button type="submit" class="button btn-save-profile">Lưu thay đổi hồ sơ</button>
                        </form>
                    </div>
                </div>

                <div id="ptab-security" class="portal-tab-pane" style="display: none;">
                    <div class="tab-pane-header">
                        <h2>Đổi Mật Khẩu &amp; Bảo Mật</h2>
                        <span class="muted">Tăng cường bảo mật cho tài khoản của bạn</span>
                    </div>

                    <div class="portal-form-card">
                        <form action="/account" method="post" class="standard-portal-form" id="changePasswordForm">
                            <input type="hidden" name="csrf" value="<?= $e($csrf) ?>">
                            <input type="hidden" name="action" value="change_password">

                            <div class="form-group">
                                <label for="cp-old">Mật khẩu hiện tại</label>
                                <div class="password-wrapper">
                                    <input type="password" id="cp-old" name="old_password" required autocomplete="current-password" placeholder="Nhập mật khẩu hiện tại">
                                    <button type="button" class="toggle-password" data-action="toggle-password" data-target="cp-old" aria-label="Xem mật khẩu" aria-pressed="false">
                                        <span class="eye-icon" aria-hidden="true">👁️</span>
                                    </button>
                                </div>
                            </div>

                            <div class="form-group">
                                <label for="cp-new">Mật khẩu mới</label>
                                <div class="password-wrapper">
                                    <input type="password" id="cp-new" name="new_password" required minlength="6" autocomplete="new-password" placeholder="Tối thiểu 6 ký tự">
                                    <button type="button" class="toggle-password" data-action="toggle-password" data-target="cp-new" aria-label="Xem mật khẩu" aria-pressed="false">
                                        <span class="eye-icon" aria-hidden="true">👁️</span>
                                    </button>
                                </div>
                            </div>

                            <div class="form-group">
                                <label for="cp-confirm">Xác nhận mật khẩu mới</label>
                                <div class="password-wrapper">
                                    <input type="password" id="cp-confirm" name="confirm_password" required minlength="6" autocomplete="new-password" aria-describedby="cp-match-error" placeholder="Nhập lại mật khẩu mới">
                                    <button type="button" class="toggle-password" data-action="toggle-password" data-target="cp-confirm" aria-label="Xem mật khẩu" aria-pressed="false">
                                        <span class="eye-icon" aria-hidden="true">👁️</span>
                                    </button>
                                </div>
                                <small id="cp-match-error" class="form-error" style="display: none;">Mật khẩu xác nhận không khớp!</small>
                            </div>

                            <button type="submit" class="button btn-save-profile">Cập nhật mật khẩu mới</button>
                        </form>
                    </div>
                </div>

                <div id="ptab-membership" class="portal-tab-pane" style="display: none;">
                    <div class="tab-pane-header">
                        <h2>Đặc Quyền Hội Viên Sách Hay Club</h2>
                        <span class="muted">Tích điểm nâng hạng và nhận quyền lợi VIP</span>
                    </div>

                    <?php $goldPct = min(100, (int) round(($points / 500) * 100)); $goldNeed = max(0, 500 - $points); ?>
                    <div class="membership-level-card">
                        <div class="level-badge-header">
                            <span class="level-crown">👑</span>
                            <div>
                                <h3>Hạng Hiện Tại: <?= $goldNeed === 0 ? 'HỘI VIÊN VÀNG (VIP)' : 'HỘI VIÊN BẠC' ?></h3>
                                <p><?= $goldNeed > 0 ? ('Tích lũy thêm ' . number_format($goldNeed) . ' Sách Xu để nâng lên <b>Hội Viên Vàng (VIP)</b>') : 'Bạn đã mở khóa đầy đủ quyền lợi <b>Hội Viên Vàng (VIP)</b>!' ?></p>
                            </div>
                        </div>
                        <div class="level-progress-bar">
                            <div class="level-progress-fill" style="width: <?= $goldPct ?>%;"></div>
                        </div>
                        <div class="level-progress-labels">
                            <span>0 Xu (Mới)</span>
                            <span><b><?= number_format($points) ?> Xu</b> (Hiện tại)</span>
                            <span>500 Xu (Hạng Vàng)</span>
                        </div>
                    </div>

                    <div class="membership-perks-grid">
                        <div class="perk-card"><span class="perk-icon">🪙</span><strong>Tích Điểm Mua Sắm</strong><p>Tích lũy 2% giá trị trên mỗi đơn hàng thành Sách Xu để trừ tiền cho đơn kế tiếp.</p></div>
                        <div class="perk-card"><span class="perk-icon">🚚</span><strong>Ưu Đãi Vận Chuyển</strong><p>Freeship đơn từ 250k và mã giảm phí giao nhanh cho thành viên.</p></div>
                        <div class="perk-card"><span class="perk-icon">🎁</span><strong>Quà Tặng Sinh Nhật</strong><p>Voucher giảm 25% tối đa 100.000đ dành tặng riêng trong tháng sinh nhật của bạn.</p></div>
                        <div class="perk-card"><span class="perk-icon">⚡</span><strong>Quyền Truy Cập Sớm</strong><p>Đặt mua trước các bộ truyện Hot và ấn phẩm giới hạn.</p></div>
                    </div>
                </div>
            </div>
        </div>
    </div>
<?php endif; ?>
