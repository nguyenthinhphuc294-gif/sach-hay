<?php
$notifItems = is_array($headerNotifs ?? null) ? $headerNotifs : [];
$unreadInit = 0;
foreach ($notifItems as $ni) {
    if (!empty($ni['unread'])) $unreadInit++;
}
?>
<div class="notification-box" id="notification-box">
    <button type="button" class="notif-bell-btn" id="notif-bell-btn" aria-label="Thông báo" aria-expanded="false" aria-controls="notif-popover" title="Thông báo Nhà sách">
        <span class="quick-icon notif-icon-wrap">
            <?php $icon = 'bell'; require __DIR__ . '/../store-icon.php'; ?>
            <span class="notif-badge-dot" id="notif-badge-dot"<?= $unreadInit > 0 ? '' : ' hidden style="display:none;"' ?>><?= $unreadInit ?></span>
        </span>
    </button>
    <div class="notif-popover" id="notif-popover" role="dialog" aria-label="Trung tâm thông báo" hidden>
        <div class="notif-popover-header">
            <div class="notif-header-title">
                <span class="notif-title-bell" aria-hidden="true">🔔</span>
                <strong>Thông Báo</strong>
                <span class="notif-unread-tag<?= $unreadInit === 0 ? ' is-empty' : '' ?>" id="notif-unread-tag"><?= $unreadInit > 0 ? ($unreadInit . ' mới') : 'Đã đọc' ?></span>
            </div>
            <button type="button" class="notif-btn-mark-read" data-action="notif-mark-all">
                Đã đọc tất cả ✓
            </button>
        </div>

        <div class="notif-filter-tabs" role="group" aria-label="Lọc thông báo">
            <button type="button" class="ntab-chip active" aria-pressed="true" data-action="notif-filter" data-category="all">Tất cả</button>
            <button type="button" class="ntab-chip" aria-pressed="false" data-action="notif-filter" data-category="order">Đơn hàng</button>
            <button type="button" class="ntab-chip" aria-pressed="false" data-action="notif-filter" data-category="promo">Ưu đãi</button>
            <button type="button" class="ntab-chip" aria-pressed="false" data-action="notif-filter" data-category="system">Hội viên</button>
        </div>

        <div class="notif-list-body" id="notif-list-body">
            <?php foreach ($notifItems as $ni): ?>
                <a href="<?= $e($ni['href']) ?>"
                   class="notif-item<?= !empty($ni['unread']) ? ' unread' : '' ?>"
                   data-id="<?= $e($ni['id']) ?>"
                   data-category="<?= $e($ni['category']) ?>">
                    <div class="notif-item-icon <?= $e($ni['iconClass']) ?>"><?= $e($ni['icon']) ?></div>
                    <div class="notif-item-content">
                        <div class="notif-item-head">
                            <strong class="notif-item-title"><?= $e($ni['title']) ?></strong>
                            <?php if (!empty($ni['unread'])): ?><span class="notif-dot"></span><?php endif; ?>
                        </div>
                        <p class="notif-item-desc"><?= $e($ni['desc']) ?></p>
                        <span class="notif-item-time"><?= $e($ni['meta']) ?></span>
                    </div>
                </a>
            <?php endforeach; ?>
            <p class="notif-empty-state" id="notif-empty-state" hidden>Không có thông báo nào trong mục này.</p>
        </div>

        <div class="notif-popover-footer">
            <a href="<?= !empty($email) ? '/account#vouchers' : '/account' ?>" class="notif-footer-link">
                <?= !empty($email) ? 'Xem kho ưu đãi &amp; đơn hàng của tôi &rarr;' : 'Đăng nhập / Tra cứu đơn hàng &rarr;' ?>
            </a>
        </div>
    </div>
</div>
