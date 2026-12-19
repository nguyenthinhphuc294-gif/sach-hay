<?php
declare(strict_types=1);

$e = static fn(mixed $value): string => htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$money = static fn(mixed $value): string => number_format((int) ($value ?? 0), 0, ',', '.') . ' ₫';

$ordCode = (string) ($order['orderCode'] ?? '');
$ordStatus = (string) ($order['status'] ?? 'pending');
$ordMethod = (string) ($order['paymentMethod'] ?? 'COD');
$payStatus = (string) ($payment['status'] ?? ($order['paymentStatus'] ?? 'unpaid'));
$isPaid = ($payStatus === 'paid') || ($ordStatus === 'completed' && $ordMethod === 'BANK_TRANSFER');
$codCollect = $isPaid ? 0 : (int) ($order['total'] ?? 0);

$fullAddress = implode(', ', array_filter([
    $order['address'] ?? '',
    $order['ward'] ?? '',
    $order['district'] ?? '',
    $order['province'] ?? '',
]));

$methodLabel = match ($ordMethod) {
    'BANK_TRANSFER' => 'Chuyển khoản VietQR',
    'STORE_PICKUP' => 'Nhận trực tiếp tại tiệm',
    default => 'Thu hộ khi giao (COD)',
};

$createdAt = !empty($order['createdAt'])
    ? date('d/m/Y H:i', strtotime((string) $order['createdAt']))
    : (!empty($order['created_at']) ? date('d/m/Y H:i', strtotime((string) $order['created_at'])) : date('d/m/Y H:i'));
?>
<!doctype html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>Phiếu giao hàng #<?= $e($ordCode) ?> | Sách Hay</title>
    <link rel="stylesheet" href="/css/tokens.css?v=2">
    <script src="/js/order-print.js?v=1" defer></script>
    <style>
        * { box-sizing: border-box; }
        body {
            margin: 0;
            padding: 20px;
            font-family: "Be Vietnam Pro", system-ui, -apple-system, sans-serif;
            color: #18181b;
            background: #f4f4f5;
            font-size: 13px;
            line-height: 1.45;
        }
        .slip-toolbar {
            max-width: 560px;
            margin: 0 auto 14px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 10px;
        }
        .slip-btn {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 8px 14px;
            border-radius: 6px;
            border: 1px solid #d4d4d8;
            background: #fff;
            color: #18181b;
            font: inherit;
            font-weight: 600;
            cursor: pointer;
            text-decoration: none;
        }
        .slip-btn--primary {
            background: #c92127;
            border-color: #c92127;
            color: #fff;
        }
        .slip-sheet {
            max-width: 560px;
            margin: 0 auto;
            background: #fff;
            border: 2px solid #18181b;
            border-radius: 6px;
            padding: 18px 20px;
        }
        .slip-head {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            gap: 12px;
            padding-bottom: 12px;
            border-bottom: 2px dashed #27272a;
        }
        .slip-brand strong {
            display: block;
            font-size: 18px;
            letter-spacing: -0.02em;
        }
        .slip-brand span {
            display: block;
            font-size: 11.5px;
            color: #52525b;
        }
        .slip-code-box {
            text-align: right;
        }
        .slip-code-box code {
            display: inline-block;
            padding: 4px 8px;
            border: 1.5px solid #18181b;
            border-radius: 4px;
            font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace;
            font-size: 15px;
            font-weight: 700;
            letter-spacing: 0.04em;
        }
        .slip-code-box small {
            display: block;
            margin-top: 4px;
            font-size: 11px;
            color: #52525b;
        }
        .slip-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 12px;
            padding: 12px 0;
            border-bottom: 1px solid #d4d4d8;
        }
        .slip-box h2 {
            margin: 0 0 4px;
            font-size: 11px;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            color: #52525b;
        }
        .slip-box p {
            margin: 2px 0;
        }
        .slip-recipient-name {
            font-size: 15px;
            font-weight: 700;
        }
        .slip-recipient-phone {
            font-family: ui-monospace, SFMono-Regular, Menlo, monospace;
            font-size: 14px;
            font-weight: 700;
        }
        .slip-items {
            width: 100%;
            border-collapse: collapse;
            margin: 12px 0;
        }
        .slip-items th,
        .slip-items td {
            padding: 6px 4px;
            border-bottom: 1px solid #e4e4e7;
            text-align: left;
            vertical-align: top;
        }
        .slip-items th {
            font-size: 11px;
            text-transform: uppercase;
            color: #52525b;
            border-bottom: 1.5px solid #18181b;
        }
        .slip-items .num {
            text-align: right;
            white-space: nowrap;
            font-variant-numeric: tabular-nums;
        }
        .slip-totals {
            display: flex;
            justify-content: space-between;
            align-items: stretch;
            gap: 14px;
            padding-top: 10px;
            border-top: 2px dashed #27272a;
        }
        .slip-cod-box {
            flex: 1;
            border: 2px solid #18181b;
            border-radius: 5px;
            padding: 10px 12px;
            background: #fafafa;
        }
        .slip-cod-box span {
            display: block;
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.04em;
        }
        .slip-cod-box strong {
            display: block;
            margin-top: 3px;
            font-size: 20px;
            font-variant-numeric: tabular-nums;
        }
        .slip-cod-box small {
            display: block;
            margin-top: 2px;
            font-size: 11px;
            color: #3f3f46;
        }
        .slip-breakdown {
            min-width: 195px;
            font-size: 12px;
        }
        .slip-breakdown div {
            display: flex;
            justify-content: space-between;
            gap: 10px;
            margin-bottom: 3px;
            font-variant-numeric: tabular-nums;
        }
        .slip-notes {
            margin-top: 10px;
            padding: 7px 10px;
            border: 1px solid #d4d4d8;
            border-radius: 4px;
            font-size: 12px;
        }
        .slip-foot {
            margin-top: 12px;
            padding-top: 8px;
            border-top: 1px solid #e4e4e7;
            display: flex;
            justify-content: space-between;
            font-size: 11px;
            color: #52525b;
        }
        @page {
            size: A5 portrait;
            margin: 8mm;
        }
        @media print {
            body {
                background: #fff;
                padding: 0;
            }
            .slip-toolbar {
                display: none !important;
            }
            .slip-sheet {
                max-width: none;
                border-width: 1.5px;
                border-radius: 0;
            }
        }
    </style>
</head>
<body>
    <div class="slip-toolbar">
        <a href="/admin#orders" class="slip-btn">← Quay lại Quản lý đơn</a>
        <div style="display:flex;gap:8px;">
            <button type="button" class="slip-btn" data-print-action="close">Đóng tab</button>
            <button type="button" class="slip-btn slip-btn--primary" data-print-action="print">In phiếu giao (A5)</button>
        </div>
    </div>

    <main class="slip-sheet" aria-label="Phiếu giao hàng #<?= $e($ordCode) ?>">
        <header class="slip-head">
            <div class="slip-brand">
                <strong>NHÀ SÁCH SÁCH HAY</strong>
                <span>Phước Tân, Biên Hòa, Đồng Nai</span>
                <span>Email: nguyenthinhphuc294@gmail.com</span>
            </div>
            <div class="slip-code-box">
                <code>#<?= $e($ordCode) ?></code>
                <small>Ngày đặt: <?= $e($createdAt) ?></small>
                <small><?= $e($methodLabel) ?></small>
            </div>
        </header>

        <section class="slip-grid">
            <div class="slip-box" style="grid-column: 1 / -1;">
                <h2>Người nhận hàng</h2>
                <p class="slip-recipient-name"><?= $e($order['customerName'] ?? 'Khách mua sách') ?></p>
                <p class="slip-recipient-phone">ĐT: <?= $e($order['phone'] ?? '—') ?></p>
                <p><strong>Địa chỉ:</strong> <?= $ordMethod === 'STORE_PICKUP' ? 'Nhận trực tiếp tại Quầy Nhà sách Sách Hay (Phước Tân, Biên Hòa, Đồng Nai)' : ($e($fullAddress) ?: 'Chưa cung cấp địa chỉ') ?></p>
                <?php if (!empty($order['cafeServiceLabel'])): ?>
                    <p><strong>Phục vụ Café 6F:</strong> <?= $e($order['cafeServiceLabel']) ?></p>
                <?php endif; ?>
            </div>
        </section>

        <table class="slip-items">
            <thead>
                <tr>
                    <th style="width:32px;">#</th>
                    <th>Tựa sách / Sản phẩm</th>
                    <th class="num">SL</th>
                    <th class="num">Thành tiền</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach (array_values($order['items'] ?? []) as $idx => $item): ?>
                    <tr>
                        <td><?= $idx + 1 ?></td>
                        <td><?= $e($item['title'] ?? '') ?></td>
                        <td class="num"><strong><?= (int) ($item['quantity'] ?? 1) ?></strong></td>
                        <td class="num"><?= $money((int) ($item['total'] ?? ((int) ($item['price'] ?? 0) * (int) ($item['quantity'] ?? 1)))) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        <section class="slip-totals">
            <div class="slip-cod-box">
                <span>Số tiền bưu tá thu hộ (COD)</span>
                <strong><?= $money($codCollect) ?></strong>
                <small><?= $isPaid ? 'Đã thanh toán trước — Không thu thêm tiền mặt' : 'Cho kiểm tra ngoại quan sách trước khi nhận' ?></small>
            </div>

            <div class="slip-breakdown">
                <div><span>Tạm tính:</span><span><?= $money((int) ($order['subtotal'] ?? 0)) ?></span></div>
                <?php if ((int) ($order['discount'] ?? 0) > 0): ?>
                    <div><span>Giảm giá<?= !empty($order['voucherCode']) ? ' (' . $e($order['voucherCode']) . ')' : '' ?>:</span><span>-<?= $money((int) $order['discount']) ?></span></div>
                <?php endif; ?>
                <div><span>Phí giao hàng:</span><span><?= (int) ($order['shippingFee'] ?? 0) === 0 ? '0 ₫' : $money((int) $order['shippingFee']) ?></span></div>
                <div style="font-weight:700;border-top:1px solid #d4d4d8;padding-top:4px;margin-top:4px;">
                    <span>Tổng hóa đơn:</span><span><?= $money((int) ($order['total'] ?? 0)) ?></span>
                </div>
            </div>
        </section>

        <?php if (!empty($order['notes'])): ?>
            <div class="slip-notes">
                <strong>Ghi chú khách hàng:</strong> <?= $e($order['notes']) ?>
            </div>
        <?php endif; ?>

        <footer class="slip-foot">
            <span>Đổi trả miễn phí trong 7 ngày nếu lỗi in ấn NXB</span>
            <span>Chữ ký người nhận: ____________________</span>
        </footer>
    </main>
</body>
</html>
