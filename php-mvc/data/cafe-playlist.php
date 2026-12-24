<?php
// php-mvc/cafe-playlist.php
declare(strict_types=1);

/**
 * Cấu hình danh sách 6 bản nhạc Lofi / Acoustic không bản quyền cho Mini Player Tầng 6.
 * - Người dùng chỉ cần chép file .mp3 tương ứng vào thư mục server/public/audio/ (hoặc public/audio/).
 * - Mặc định KHÔNG tự động phát; chỉ phát sau khi khách bấm nút Play.
 * - Nếu file .mp3 chưa được chép vào đĩa, trình phát tự động chuyển sang bộ tổng hợp âm thanh
 *   Lofi / Acoustic Piano Web Audio trực tiếp theo đúng hợp âm & nhịp độ từng bài (0 lỗi 404).
 */
return [
    [
        'id'       => 'sunset-glasshouse',
        'title'    => 'Hoàng Hôn Trên Vườn Kính',
        'artist'   => 'Phúc Thịnh Acoustic Ensemble',
        'genre'    => 'Acoustic Piano · 74 BPM',
        'src'      => '/audio/sunset-glasshouse-lofi.mp3',
        'bpm'      => 74,
        'prog'     => [[261.63, 329.63, 392.00, 493.88], [220.00, 261.63, 329.63, 392.00], [174.61, 220.00, 261.63, 349.23], [196.00, 246.94, 293.66, 392.00]],
    ],
    [
        'id'       => 'rainy-page-turner',
        'title'    => 'Tiếng Lật Trang Chiều Mưa Nhẹ',
        'artist'   => 'Saigon Chillhop Collective',
        'genre'    => 'Chill Lofi · 70 BPM',
        'src'      => '/audio/rainy-page-turner.mp3',
        'bpm'      => 70,
        'prog'     => [[293.66, 349.23, 440.00, 523.25], [196.00, 246.94, 349.23, 440.00], [261.63, 329.63, 392.00, 493.88], [220.00, 261.63, 329.63, 440.00]],
    ],
    [
        'id'       => 'oakwood-piano-chill',
        'title'    => 'Khúc Dương Cầm Kệ Gỗ Sồi',
        'artist'   => 'Mộc Cầm Rooftop',
        'genre'    => 'Solo Felt Piano · 68 BPM',
        'src'      => '/audio/oakwood-piano-chill.mp3',
        'bpm'      => 68,
        'prog'     => [[174.61, 220.00, 261.63, 329.63], [196.00, 246.94, 293.66, 392.00], [220.00, 261.63, 329.63, 440.00], [261.63, 329.63, 392.00, 523.25]],
    ],
    [
        'id'       => 'espresso-morning-breeze',
        'title'    => 'Hương Espresso Nắng Sớm 6F',
        'artist'   => 'Barista Jazz Trio',
        'genre'    => 'Warm Jazz Lofi · 80 BPM',
        'src'      => '/audio/espresso-morning-breeze.mp3',
        'bpm'      => 80,
        'prog'     => [[261.63, 329.63, 392.00, 440.00], [220.00, 277.18, 329.63, 392.00], [293.66, 349.23, 440.00, 523.25], [196.00, 246.94, 329.63, 392.00]],
    ],
    [
        'id'       => 'twilight-bossa-bookshop',
        'title'    => 'Bossa Nova Giữa Mùa Sách Mới',
        'artist'   => 'The Travertine Quartet',
        'genre'    => 'Cafe Bossa · 76 BPM',
        'src'      => '/audio/twilight-bossa-bookshop.mp3',
        'bpm'      => 76,
        'prog'     => [[220.00, 261.63, 329.63, 392.00], [293.66, 349.23, 440.00, 523.25], [196.00, 246.94, 293.66, 349.23], [261.63, 329.63, 392.00, 493.88]],
    ],
    [
        'id'       => 'midnight-bookmark-acoustic',
        'title'    => 'Thẻ Đánh Dấu Trang Đêm Yên',
        'artist'   => 'Lofi Rooftop Sessions',
        'genre'    => 'Ambient Acoustic · 64 BPM',
        'src'      => '/audio/midnight-bookmark-acoustic.mp3',
        'bpm'      => 64,
        'prog'     => [[261.63, 311.13, 392.00, 466.16], [207.65, 261.63, 311.13, 392.00], [233.08, 293.66, 349.23, 440.00], [196.00, 246.94, 293.66, 392.00]],
    ],
];
