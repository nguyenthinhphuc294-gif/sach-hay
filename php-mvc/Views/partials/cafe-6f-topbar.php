<?php
// php-mvc/Views/partials/cafe-6f-topbar.php
declare(strict_types=1);

$cfPlaylist = is_array($bp['cafePlaylist'] ?? null) ? $bp['cafePlaylist'] : [];
$cfMenuCount = is_array($bp['cafeMenu'] ?? null) ? count($bp['cafeMenu']) : 27;
$firstTrack = $cfPlaylist[0]['title'] ?? 'Hoàng Hôn Trên Vườn Kính';
?>
<div class="ptb-cafe-topbar" data-cf-topbar aria-label="Trạng thái và trình phát nhạc Vườn Kính &amp; Café Sách Tầng 6">
    <div class="ptb-cafe-topbar__chips">
        <span class="ptb-cf-chip ptb-cf-chip--open">
            <i class="ptb-cf-chip__dot" aria-hidden="true"></i>
            <span>Cafe mở cửa 07:00 – 22:00</span>
        </span>

        <span class="ptb-cf-chip ptb-cf-chip--now" aria-live="polite">
            <svg class="ptb-cf-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M9 18V5l12-2v13"/><circle cx="6" cy="18" r="3"/><circle cx="18" cy="16" r="3"/>
            </svg>
            <span>Đang phát: <strong data-cf-now-title>Chưa phát (Bấm ▶ để nghe <?= $e($firstTrack) ?>)</strong></span>
        </span>
    </div>

    <div class="ptb-cf-player" data-cf-player role="region" aria-label="Trình phát nhạc Chill Lofi và Acoustic Tầng 6">
        <button type="button" class="ptb-cf-pbtn" data-cf-prev aria-label="Bài nhạc trước" title="Bài trước">
            <svg viewBox="0 0 24 24" width="15" height="15" fill="currentColor" aria-hidden="true"><path d="M6 6h2v12H6zm3.5 6 8.5 6V6z"/></svg>
        </button>

        <button type="button" class="ptb-cf-pbtn ptb-cf-pbtn--play" data-cf-toggle aria-pressed="false" aria-label="Phát nhạc chill">
            <svg data-cf-icon-play viewBox="0 0 24 24" width="16" height="16" fill="currentColor" aria-hidden="true"><path d="M8 5v14l11-7z"/></svg>
            <svg data-cf-icon-pause viewBox="0 0 24 24" width="16" height="16" fill="currentColor" aria-hidden="true" hidden><path d="M6 5h4v14H6zm8 0h4v14h-4z"/></svg>
        </button>

        <button type="button" class="ptb-cf-pbtn" data-cf-next aria-label="Bài nhạc kế tiếp" title="Bài tiếp">
            <svg viewBox="0 0 24 24" width="15" height="15" fill="currentColor" aria-hidden="true"><path d="m6 18 8.5-6L6 6v12zM16 6v12h2V6h-2z"/></svg>
        </button>

        <span class="ptb-cf-eq" data-cf-eq aria-hidden="true">
            <i></i><i></i><i></i><i></i><i></i>
        </span>

        <label class="ptb-cf-track-pick">
            <span class="ptb-sr-only">Chọn bài nhạc chill</span>
            <select data-cf-select aria-label="Chọn bài nhạc chill Tầng 6">
                <?php foreach ($cfPlaylist as $tIdx => $tr): ?>
                    <option value="<?= $tIdx ?>"><?= ($tIdx + 1) . '. ' . $e($tr['title']) . ' (' . $e($tr['genre']) . ')' ?></option>
                <?php endforeach; ?>
            </select>
        </label>

        <label class="ptb-cf-vol" title="Âm lượng nhạc nền">
            <svg class="ptb-cf-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <polygon points="11 5 6 9 2 9 2 15 6 15 11 19 11 5"/><path d="M15.54 8.46a5 5 0 0 1 0 7.07"/>
            </svg>
            <input type="range" min="0" max="100" value="65" data-cf-volume aria-label="Âm lượng nhạc nền Cafe Tầng 6">
        </label>
    </div>

    <div class="ptb-cafe-topbar__quick">
        <?php if (!empty($isCafeCategoryPage)): ?>
            <a href="#ptb-cafe-menu" class="ptb-cf-qbtn ptb-cf-qbtn--primary">
                ☕ Chọn món (<?= $cfMenuCount ?>) ↓
            </a>
        <?php else: ?>
            <a href="/cafe" class="ptb-cf-qbtn ptb-cf-qbtn--primary">
                ☕ Danh mục Café &amp; Bánh Ngọt (<?= $cfMenuCount ?>) →
            </a>
        <?php endif; ?>
    </div>
</div>
