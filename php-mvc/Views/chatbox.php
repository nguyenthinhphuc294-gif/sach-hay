<?php $supportChannels = require dirname(__DIR__) . '/chatbox-config.php'; ?>
<link rel="stylesheet" href="/support/chatbox.css?v=5">
<aside class="sh-chat<?= $view === 'basket' ? ' sh-chat-basket' : '' ?>" aria-label="Trợ lý tìm sách và tư vấn AI">
    <section id="sh-chat-panel" role="dialog" aria-labelledby="sh-chat-title" hidden>
        <header class="sh-chat-head">
            <div class="sh-chat-head__info">
                <small>SÁCH HAY · TRỢ LÝ AI</small>
                <h2 id="sh-chat-title">Tìm Sách Nhanh &amp; Tư Vấn AI</h2>
            </div>
            <div class="sh-chat-head__actions">
                <button type="button" class="sh-head-btn" data-clear title="Xóa cuộc trò chuyện" aria-label="Xóa cuộc trò chuyện">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M3 6h18"/><path d="M8 6V4h8v2"/><path d="M19 6l-1 14H6L5 6"/>
                    </svg>
                </button>
                <button type="button" class="sh-head-btn" data-hide title="Thu nhỏ" aria-label="Thu nhỏ khung chat">−</button>
                <button type="button" class="sh-head-btn" data-close title="Đóng" aria-label="Đóng khung chat">×</button>
            </div>
        </header>

        <!-- Bước 3: Ô tìm sách gợi ý tức thì (không gọi AI, gõ không dấu / vài chữ là hiện ngay) -->
        <div class="sh-suggest-bar">
            <div class="sh-suggest-input-wrap">
                <svg class="sh-suggest-icon" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                    <circle cx="11" cy="11" r="7"></circle>
                    <path d="m20 20-3.5-3.5"></path>
                </svg>
                <input
                    id="sh-book-search"
                    type="search"
                    maxlength="100"
                    autocomplete="off"
                    spellcheck="false"
                    role="combobox"
                    aria-autocomplete="list"
                    aria-expanded="false"
                    aria-controls="sh-suggest-list"
                    aria-label="Tìm sách gợi ý tức thì"
                    placeholder="Tìm sách nhanh: gõ 'dac nha', 'harry', tác giả…"
                >
                <button type="button" class="sh-suggest-clear" data-clear-search hidden aria-label="Xóa từ khóa tìm sách">×</button>
            </div>
            <div id="sh-suggest-dropdown" class="sh-suggest-dropdown" hidden>
                <div id="sh-suggest-list" class="sh-suggest-list" role="listbox" aria-label="Danh sách sách gợi ý"></div>
            </div>
        </div>

        <!-- Bước 4 & 5: Lịch sử trò chuyện AI tư vấn + thẻ sách thật -->
        <div class="sh-chat-scroll">
            <div data-log role="log" aria-label="Lịch sử tư vấn sách" aria-live="polite"></div>

            <div class="sh-chat-quick" data-quick aria-label="Gợi ý câu hỏi nhanh">
                <button type="button" data-prompt="Gợi ý giúp mình những cuốn sách bán chạy nhất đang có tại Sách Hay">🔥 Sách bán chạy</button>
                <button type="button" data-prompt="Gợi ý giúp mình các mẫu mô hình Gundam, Figure, Keeppley nổi bật ở khu vực MÔ HÌNH">🤖 Khu vực MÔ HÌNH</button>
                <button type="button" data-prompt="Hiện Sách Hay có sách nào đang Flash Sale giảm giá sâu không?">⚡ Flash Sale hôm nay</button>
                <button type="button" data-prompt="Cửa hàng có những mã giảm giá hay mã freeship nào?">🎟️ Mã giảm giá &amp; Freeship</button>
                <button type="button" data-prompt="Mình là người mới bắt đầu đọc sách kinh doanh và kỹ năng sống, gợi ý giúp mình cuốn dễ đọc">🌱 Sách cho người mới</button>
                <button type="button" data-prompt="Địa chỉ cửa hàng Sách Hay ở đâu và liên hệ bằng cách nào?">📍 Địa chỉ &amp; Liên hệ</button>
            </div>

            <p class="sh-chat-status" role="status" aria-live="polite" hidden>
                <span class="sh-typing-dots" aria-hidden="true"><i></i><i></i><i></i></span>
                <span data-status-text>Trợ lý AI đang trả lời...</span>
            </p>
        </div>

        <?php
        $activeChannels = [];
        foreach ($supportChannels as $channel => $url) {
            if (filter_var($url, FILTER_VALIDATE_URL) && parse_url($url, PHP_URL_SCHEME) === 'https') {
                $activeChannels[$channel] = $url;
            }
        }
        ?>
        <?php if ($activeChannels !== []): ?>
        <div class="sh-chat-channels" aria-label="Kênh liên hệ trực tiếp">
            <span>Hỗ trợ thêm:</span>
            <?php foreach ($activeChannels as $channel => $url): ?>
                <a href="<?= $e($url) ?>" target="_blank" rel="noopener noreferrer" aria-label="Liên hệ qua <?= $e($channel) ?>">
                    <?php if ($channel === 'Zalo'): ?>
                        <img src="/support/zalo.png" alt="" width="14" height="14">
                    <?php elseif ($channel === 'Facebook'): ?>
                        <b class="sh-chat-f" aria-hidden="true">f</b>
                    <?php endif; ?>
                    <?= $e($channel) ?>
                </a>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>

        <form class="sh-chat-compose" novalidate>
            <input
                id="sh-chat-input"
                type="text"
                maxlength="500"
                aria-label="Nhập câu hỏi tư vấn sách cho trợ lý AI"
                placeholder="Hỏi bất cứ điều gì về sách, ưu đãi, cửa hàng…"
                autocomplete="off"
            >
            <button type="submit" aria-label="Gửi tin nhắn cho trợ lý AI">Gửi</button>
        </form>
        <p class="sh-chat-disclaimer">
            Trợ lý AI có thể nhầm lẫn, vui lòng kiểm tra thông tin trên trang sản phẩm. Không nhập thông tin cá nhân.
        </p>
    </section>

    <button
        type="button"
        class="sh-chat-launch"
        aria-label="Mở trợ lý tìm sách và tư vấn AI"
        aria-expanded="false"
        aria-controls="sh-chat-panel"
    >
        <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" aria-hidden="true">
            <path d="M20 11.5a8 8 0 0 1-8 8H5l-3 2 1.5-6A8.5 8.5 0 1 1 20 11.5Z"/>
            <path d="M8 10h8M8 14h5"/>
        </svg>
    </button>
</aside>
<script src="/support/chatbox.js?v=4" defer></script>
