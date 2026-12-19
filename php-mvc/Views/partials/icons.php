<?php
// php-mvc/Views/partials/icons.php
declare(strict_types=1);

if (!function_exists('fhsQuickCategoryIcon')) {
    /**
     * Trả về inline SVG 48x48 đồng bộ nét tròn 2.5px, phối 2 tông màu (--qi-main, --qi-accent)
     * kèm lớp tô nền nhạt (--qi-tint) phía sau cho thanh 10 danh mục nhanh trang chủ.
     */
    function fhsQuickCategoryIcon(string $key): string
    {
        $body = match ($key) {
            // 1. Hội Sách Online — sách mở & dải ruy-băng đánh dấu trang
            'book-fair' => <<<'SVG'
                <path fill="var(--qi-tint)" stroke="none" d="M7.5 14.5c5.2-2.2 11.3-1.6 16.5 2.2 5.2-3.8 11.3-4.4 16.5-2.2v21c-5.2-2.2-11.3-1.6-16.5 2.2-5.2-3.8-11.3-4.4-16.5-2.2Z"/>
                <path stroke="var(--qi-main)" d="M24 16.7c-5.2-3.8-11.3-4.4-16.5-2.2v21c5.2-2.2 11.3-1.6 16.5 2.2"/>
                <path stroke="var(--qi-main)" d="M24 16.7c5.2-3.8 11.3-4.4 16.5-2.2v21c-5.2-2.2-11.3-1.6-16.5 2.2"/>
                <path stroke="var(--qi-main)" d="M24 16.7v21M12 21h7M12 26h5.5"/>
                <g class="qi-anim">
                    <path fill="#fff" fill-opacity=".65" stroke="var(--qi-accent)" d="M24 16.7c3.8-4 9-5.5 13.8-4.5v18.4c-4.8-1-10 .5-13.8 4.5"/>
                    <path stroke="var(--qi-accent)" d="M32.5 13v9.2l-2.8-2-2.7 2v-7.8"/>
                </g>
                <path class="qi-sub" stroke="var(--qi-accent)" d="M24 7.5v2.6M18.8 9.4l1.6 1.6M29.2 9.4l-1.6 1.6"/>
SVG,

            // 2. Trang Trí Noel — cây thông 3 tán + ngôi sao đỉnh + châu trang trí
            'noel-decor' => <<<'SVG'
                <g class="qi-anim">
                    <path fill="var(--qi-tint)" stroke="none" d="M24 12.5 10.8 35.5h26.4Z"/>
                    <path stroke="var(--qi-accent)" d="M21.5 35.5v5.5h5v-5.5"/>
                    <path stroke="var(--qi-main)" d="M24 12.5 16.2 22h4.6l-6.6 7.5h4.8L11.5 35.5h25L29 29.5h4.8L27.2 22h4.6Z"/>
                    <path stroke="var(--qi-accent)" d="M18.2 26.2c3.6 2 8 2 11.6 0"/>
                    <circle cx="18.8" cy="31.6" r="1.7" fill="var(--qi-accent)" stroke="none"/>
                    <circle cx="28.8" cy="31.2" r="1.7" fill="var(--qi-accent)" stroke="none"/>
                </g>
                <path class="qi-sub" fill="var(--qi-accent)" stroke="var(--qi-accent)" stroke-width="1.8" d="M24 5.2 25.5 8.1 28.4 9.5 25.5 10.9 24 13.8 22.5 10.9 19.6 9.5 22.5 8.1Z"/>
SVG,

            // 3. Vòng Quay 100K — vòng quay may mắn 6 múi + kim mũi tên chỉ đỉnh
            'lucky-wheel' => <<<'SVG'
                <path stroke="var(--qi-main)" d="M16.5 41.5h15M20.5 37.8l-2 3.7M27.5 37.8l2 3.7"/>
                <g class="qi-anim">
                    <circle cx="24" cy="25" r="13.2" fill="var(--qi-tint)" stroke="none"/>
                    <path fill="var(--qi-accent)" fill-opacity=".26" stroke="none" d="M24 25V11.8a13.2 13.2 0 0 1 11.4 6.6ZM24 25l11.4 6.6A13.2 13.2 0 0 1 24 38.2ZM24 25l-11.4 6.6a13.2 13.2 0 0 1 0-13.2Z"/>
                    <circle cx="24" cy="25" r="13.2" stroke="var(--qi-main)"/>
                    <path stroke="var(--qi-main)" d="M24 11.8v26.4M12.6 18.4l22.8 13.2M35.4 18.4 12.6 31.6"/>
                    <circle cx="24" cy="25" r="3.2" fill="#fff" stroke="var(--qi-accent)"/>
                </g>
                <path class="qi-sub" fill="var(--qi-accent)" stroke="var(--qi-accent)" stroke-width="2" d="M20.6 7.2h6.8L24 13.8Z"/>
SVG,

            // 4. Flash Sale — tia sét năng lượng & tia lửa điện
            'flash-sale' => <<<'SVG'
                <circle cx="24" cy="24" r="14.5" fill="var(--qi-tint)" stroke="none"/>
                <g class="qi-sub" stroke="var(--qi-accent)">
                    <path d="M9.5 16h3.5M8 24h3.2M36.8 24H40M35 32h3.5"/>
                </g>
                <g class="qi-anim">
                    <path fill="#fff" fill-opacity=".65" stroke="var(--qi-main)" d="M26.8 7.5 13.5 25.5h9.3l-2.3 15 14-18.5h-9.4Z"/>
                    <path stroke="var(--qi-accent)" d="M24.4 13.8 18.4 22.2"/>
                </g>
SVG,

            // 5. Buffet Coupon — vé giảm giá khuyết cạnh có đường xé răng cưa & ký hiệu %
            'coupon-buffet' => <<<'SVG'
                <g class="qi-anim">
                    <path fill="var(--qi-tint)" stroke="var(--qi-main)" d="M8.5 15.8a2.3 2.3 0 0 1 2.3-2.3h26.4a2.3 2.3 0 0 1 2.3 2.3v4.1a4.1 4.1 0 0 0 0 8.2v4.1a2.3 2.3 0 0 1-2.3 2.3H10.8a2.3 2.3 0 0 1-2.3-2.3v-4.1a4.1 4.1 0 0 0 0-8.2Z"/>
                    <path stroke="var(--qi-accent)" stroke-dasharray="2.4 3.4" d="M19.5 14.5v19"/>
                    <path stroke="var(--qi-accent)" d="M25.5 28.5 33.2 19.5"/>
                    <circle cx="26" cy="20.5" r="1.7" fill="var(--qi-main)" stroke="none"/>
                    <circle cx="32.8" cy="27.5" r="1.7" fill="var(--qi-main)" stroke="none"/>
                    <path stroke="var(--qi-main)" d="M13.5 19.5h2.2M13.5 24h2.2M13.5 28.5h2.2"/>
                </g>
SVG,

            // 6. Vũ Trụ Manga — khung trang truyện tranh xuyên qua cổng không gian đa chiều
            'manga-universe' => <<<'SVG'
                <circle cx="24" cy="24" r="14.2" fill="var(--qi-tint)" stroke="none"/>
                <rect x="13.5" y="11.2" width="21" height="25.6" rx="3" fill="#fff" fill-opacity=".62" stroke="var(--qi-main)"/>
                <path stroke="var(--qi-main)" d="M13.5 21.5 34.5 18.2M23.8 19.9 21.5 36.8"/>
                <g class="qi-anim">
                    <ellipse cx="24" cy="24" rx="17.8" ry="7" transform="rotate(-24 24 24)" stroke="var(--qi-accent)"/>
                    <circle cx="38.6" cy="17.4" r="2.1" fill="var(--qi-accent)" stroke="none"/>
                </g>
                <path class="qi-sub" stroke="var(--qi-accent)" d="M18 15.5h2.6M28.2 27.6l2.2 2.2"/>
SVG,

            // 7. Tòa Nhà 6 Tầng — mặt dựng tòa nhà nhiều tầng & cổng vòm đồng tầng trệt
            'flagship-bldg' => <<<'SVG'
                <path stroke="var(--qi-main)" d="M8.5 40.5h31"/>
                <g class="qi-anim">
                    <rect x="13" y="10" width="22" height="30.5" rx="2.4" fill="var(--qi-tint)" stroke="var(--qi-main)"/>
                    <path stroke="var(--qi-main)" d="M10.8 10h26.4M17.2 14.4h3.8M27 14.4h3.8M17.2 18.8h3.8M27 18.8h3.8M17.2 23.2h3.8M27 23.2h3.8M17.2 27.6h3.8M27 27.6h3.8"/>
                    <path fill="#fff" fill-opacity=".7" stroke="var(--qi-accent)" d="M20 40.5v-5.8a4 4 0 0 1 8 0v5.8"/>
                    <path class="qi-sub" stroke="var(--qi-accent)" d="M18.5 6.8h11M24 6.8V10"/>
                </g>
SVG,

            // 8. Khu Mô Hình — đầu robot Mecha lắp ráp có sừng chữ V & kính quang học
            'figure-zone' => <<<'SVG'
                <g class="qi-anim">
                    <path stroke="var(--qi-main)" d="M9.8 23.5h3.2v7H9.8a1.6 1.6 0 0 1-1.6-1.6v-3.8a1.6 1.6 0 0 1 1.6-1.6ZM35 23.5h3.2a1.6 1.6 0 0 1 1.6 1.6v3.8a1.6 1.6 0 0 1-1.6 1.6H35Z"/>
                    <path fill="var(--qi-tint)" stroke="var(--qi-main)" d="M13 21.5a11 11 0 0 1 22 0v11a5.5 5.5 0 0 1-5.5 5.5h-11A5.5 5.5 0 0 1 13 32.5Z"/>
                    <path stroke="var(--qi-accent)" d="M24 14.8 13.5 8.8M24 14.8 34.5 8.8M24 11v4.6"/>
                    <rect class="qi-sub" x="16.8" y="23.2" width="14.4" height="5" rx="2.5" fill="#fff" fill-opacity=".75" stroke="var(--qi-accent)"/>
                    <path stroke="var(--qi-main)" d="M21 33.2h6"/>
                </g>
SVG,

            // 9. Kinh Tế Đầu Tư — cặp tài liệu kết hợp biểu đồ & mũi tên tăng trưởng
            'biz-invest' => <<<'SVG'
                <rect x="9" y="17.5" width="30" height="21" rx="4" fill="var(--qi-tint)" stroke="var(--qi-main)"/>
                <path stroke="var(--qi-main)" d="M18.5 17.5v-3a2.5 2.5 0 0 1 2.5-2.5h6a2.5 2.5 0 0 1 2.5 2.5v3"/>
                <path stroke="var(--qi-main)" d="M16 33.5v-3.2M24 33.5v-5.8M32 33.5v-8.6"/>
                <g class="qi-anim" stroke="var(--qi-accent)">
                    <path d="M14.5 28.6 21 23.2l4.5 3 8.5-7.8"/>
                    <path d="M29.2 18.4H34v4.8"/>
                </g>
SVG,

            // 10. Dụng Cụ Học Tập — thước kẻ chia vạch & bút chì đang viết
            'school-tools' => <<<'SVG'
                <g transform="rotate(-45 24 24)">
                    <rect x="19.5" y="7.5" width="9" height="33" rx="2.2" fill="var(--qi-tint)" stroke="var(--qi-main)"/>
                    <path stroke="var(--qi-main)" d="M19.5 14h3.5M19.5 20.5h2.4M19.5 27h3.5M19.5 33.5h2.4"/>
                </g>
                <g class="qi-anim">
                    <g transform="rotate(45 24 24)">
                        <rect x="20.5" y="8.5" width="7" height="23.5" rx="1.6" fill="#fff" stroke="var(--qi-main)"/>
                        <path stroke="var(--qi-accent)" d="M20.5 13.5h7"/>
                        <path fill="var(--qi-tint)" stroke="var(--qi-main)" d="M20.5 32 24 39.5 27.5 32Z"/>
                        <path stroke="var(--qi-accent)" d="M23.1 37.3h1.8"/>
                    </g>
                </g>
SVG,

            default => '<circle cx="24" cy="24" r="12" fill="var(--qi-tint)" stroke="var(--qi-main)"/>',
        };

        return '<svg class="fhs-qicon__svg" viewBox="0 0 48 48" fill="none" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">' . $body . '</svg>';
    }
}
