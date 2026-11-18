<?php $supportChannels = require dirname(__DIR__) . '/chatbox-config.php'; ?>
<link rel="stylesheet" href="/support/chatbox.css">
<aside class="sh-chat<?= $view === 'basket' ? ' sh-chat-basket' : '' ?>" aria-label="Hỗ trợ khách hàng">
<section id="sh-chat-panel" role="dialog" aria-labelledby="sh-chat-title" hidden>
<header class="sh-chat-head"><div><small>SÁCH HAY</small><h2 id="sh-chat-title">Nhà Sách – Hỗ Trợ Khách Hàng</h2></div>
<button type="button" data-hide aria-label="Thu nhỏ">−</button><button type="button" data-close aria-label="Đóng chatbox">×</button></header>
<div class="sh-chat-scroll"><div data-log role="log" aria-label="Tin nhắn" aria-live="polite"></div>
<div class="sh-chat-topics" aria-label="Chủ đề hỗ trợ">
<?php foreach (['staff'=>'💬 Chat với nhân viên','books'=>'📚 Tư vấn chọn sách','orders'=>'📦 Kiểm tra đơn hàng','ship'=>'🚚 Chính sách giao hàng','sale'=>'🎁 Khuyến mãi mới nhất','faq'=>'❓ Câu hỏi thường gặp'] as $key=>$label): ?>
<button type="button" data-topic="<?= $key ?>"><?= $label ?></button>
<?php endforeach; ?></div>
<p class="sh-chat-status" role="status"></p></div>
<div class="sh-chat-channels" aria-label="Kênh liên hệ">
<?php foreach ($supportChannels as $channel=>$url):
$enabled = filter_var($url, FILTER_VALIDATE_URL) && parse_url($url, PHP_URL_SCHEME) === 'https'; ?>
<?php if ($enabled): ?><a href="<?= $e($url) ?>" target="_blank" rel="noopener noreferrer"><?php else: ?><button type="button" disabled title="Kênh chưa được cấu hình" aria-label="<?= $e($channel) ?> chưa được cấu hình"><?php endif; ?>
<?php if ($channel === 'Zalo'): ?><img src="/support/zalo.png" alt="" width="17" height="17"><?php elseif ($channel === 'Facebook'): ?><b class="sh-chat-f" aria-hidden="true">f</b><?php else: ?><svg viewBox="0 0 24 24" width="17" height="17" aria-hidden="true"><path fill="#6754e9" d="M12 2C6 2 2 6 2 11.5c0 3 1.3 5.4 3.6 7.2V22l3.3-1.9c1 .3 2 .4 3.1.4 5.8 0 10-3.8 10-9S17.8 2 12 2Z"/><path fill="white" d="m5.8 14.3 5-5.6 3 2.4 4.5-2.7-4.9 5.6-3-2.4z"/></svg><?php endif; ?>
<?= $e($channel) ?><?= $enabled ? '</a>' : '</button>' ?>
<?php endforeach; ?></div>
<form class="sh-chat-compose"><input required maxlength="360" aria-label="Nội dung tin nhắn" placeholder="Nhập tin nhắn…" autocomplete="off"><button type="submit" aria-label="Gửi tin nhắn">Gửi</button></form>
</section>
<button class="sh-chat-launch" aria-label="Mở hỗ trợ khách hàng" aria-expanded="false" aria-controls="sh-chat-panel"><svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M20 11.5a8 8 0 0 1-8 8H5l-3 2 1.5-6A8.5 8.5 0 1 1 20 11.5Z"/><path d="M7 9h8M7 13h5"/></svg></button>
</aside><script src="/support/chatbox.js" defer></script>

