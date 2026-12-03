<?php
$fallbackFlyBooks = [
    ['id' => 'book-03', 'slot' => 1],
    ['id' => 'book-02', 'slot' => 2],
    ['id' => 'book-09', 'slot' => 3],
    ['id' => 'book-06', 'slot' => 4],
];

$fallbackMotes = [
    ['x' => '14%', 'y' => '24%', 'sz' => '5px', 'dur' => '5.8s', 'delay' => '-0.5s'],
    ['x' => '28%', 'y' => '16%', 'sz' => '4px', 'dur' => '6.5s', 'delay' => '-1.9s'],
    ['x' => '66%', 'y' => '15%', 'sz' => '6px', 'dur' => '6.1s', 'delay' => '-1.1s'],
    ['x' => '84%', 'y' => '29%', 'sz' => '5px', 'dur' => '6.9s', 'delay' => '-3.1s'],
    ['x' => '22%', 'y' => '64%', 'sz' => '4px', 'dur' => '5.5s', 'delay' => '-2.4s'],
    ['x' => '79%', 'y' => '61%', 'sz' => '5px', 'dur' => '6.3s', 'delay' => '-0.8s'],
];
?>
<link rel="stylesheet" href="/about-leadership-3d.css?v=4">

<section
    class="sh-leadership-3d"
    id="ban-dieu-hanh"
    aria-labelledby="sh-lux-heading"
    data-sh-leadership
    data-renderer="fallback"
>
    <div class="sh-lux__frame">
        <!-- BÊN TRÁI (~60%): KHÔNG GIAN THƯ VIỆN 3D ĐIỆN ẢNH -->
        <div class="sh-lux__stage-col" data-shl-stage-wrap>
            <canvas class="sh-lux__webgl" data-shl-canvas aria-hidden="true"></canvas>

            <!-- Lớp hiển thị tức thì & dự phòng CSS 3D khi chưa tải/không hỗ trợ WebGL -->
            <div class="sh-lux__fallback" data-shl-fallback>
                <div class="sh-lux__backdrop" aria-hidden="true">
                    <svg viewBox="0 0 900 720" preserveAspectRatio="xMidYMid slice">
                        <defs>
                            <radialGradient id="shLuxHalo" cx="46%" cy="38%" r="54%">
                                <stop offset="0%" stop-color="#ffe194" stop-opacity="0.54"/>
                                <stop offset="46%" stop-color="#d48c2a" stop-opacity="0.18"/>
                                <stop offset="100%" stop-color="#280509" stop-opacity="0"/>
                            </radialGradient>
                            <linearGradient id="shLuxGold" x1="0" y1="0" x2="0" y2="1">
                                <stop offset="0%" stop-color="#f6d57f" stop-opacity="0.72"/>
                                <stop offset="100%" stop-color="#b87b1e" stop-opacity="0.12"/>
                            </linearGradient>
                        </defs>
                        <circle cx="415" cy="275" r="320" fill="url(#shLuxHalo)"/>
                        <g fill="#1c0508" stroke="#c89135" stroke-opacity="0.22" stroke-width="1.4">
                            <rect x="20" y="34" width="150" height="630" rx="6"/>
                            <rect x="730" y="34" width="150" height="630" rx="6"/>
                        </g>
                        <g stroke="#e6b656" stroke-opacity="0.24" stroke-width="2">
                            <line x1="30" y1="145" x2="160" y2="155"/>
                            <line x1="30" y1="275" x2="160" y2="280"/>
                            <line x1="30" y1="405" x2="160" y2="405"/>
                            <line x1="30" y1="535" x2="160" y2="530"/>
                            <line x1="740" y1="155" x2="870" y2="145"/>
                            <line x1="740" y1="280" x2="870" y2="275"/>
                            <line x1="740" y1="405" x2="870" y2="405"/>
                            <line x1="740" y1="530" x2="870" y2="535"/>
                        </g>
                        <path d="M190 660 V270 C190 105 305 32 450 32 C595 32 710 105 710 270 V660" fill="none" stroke="url(#shLuxGold)" stroke-width="2.4"/>
                        <path d="M216 660 V278 C216 128 318 60 450 60 C582 60 684 128 684 278 V660" fill="none" stroke="#ffd988" stroke-opacity="0.24" stroke-width="1.2" stroke-dasharray="6 8"/>
                    </svg>
                </div>

                <div class="sh-lux__rays" aria-hidden="true"></div>
                <div class="sh-lux__spotlight" aria-hidden="true"></div>

                <div class="sh-lux__flybooks" aria-hidden="true">
                    <?php foreach ($fallbackFlyBooks as $fb): ?>
                        <div class="sh-lux__flybook sh-lux__flybook--<?= (int) $fb['slot'] ?>">
                            <div class="sh-lux__flybook-in">
                                <img src="/covers/about/<?= $e($fb['id']) ?>.webp" alt="" width="112" height="156" loading="lazy" decoding="async">
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>

                <div class="sh-lux__motes" aria-hidden="true">
                    <?php foreach ($fallbackMotes as $m): ?>
                        <span class="sh-lux__mote" style="--x:<?= $e($m['x']) ?>;--y:<?= $e($m['y']) ?>;--sz:<?= $e($m['sz']) ?>;--dur:<?= $e($m['dur']) ?>;--delay:<?= $e($m['delay']) ?>;"></span>
                    <?php endforeach; ?>
                </div>

                <!-- Hai nhân vật hòa trực tiếp trong thư viện: PHONG NHÃ trung tâm, CÁT TƯỜNG đứng bên cạnh -->
                <div class="sh-lux__duo">
                    <picture>
                        <source type="image/webp" srcset="/leadership/leadership-duo.webp">
                        <img
                            src="/leadership/leadership-duo.png"
                            alt="Phong Nhã - Giám đốc Nhà sách Phúc Thịnh và Cát Tường - Thư ký Nhà sách Phúc Thịnh"
                            width="797"
                            height="698"
                            class="sh-lux__duo-img"
                            loading="lazy"
                            decoding="async"
                        >
                    </picture>
                </div>

                <div class="sh-lux__openbook" aria-hidden="true">
                    <svg viewBox="0 0 540 124">
                        <defs>
                            <linearGradient id="shLuxPgL" x1="0" y1="0" x2="1" y2="1">
                                <stop offset="0%" stop-color="#fff9eb"/>
                                <stop offset="100%" stop-color="#e9cd95"/>
                            </linearGradient>
                            <linearGradient id="shLuxPgR" x1="1" y1="0" x2="0" y2="1">
                                <stop offset="0%" stop-color="#fff9eb"/>
                                <stop offset="100%" stop-color="#e3c385"/>
                            </linearGradient>
                        </defs>
                        <path d="M22 92 C130 66 218 78 270 102 C322 78 410 66 518 92 L530 110 C416 86 324 94 270 116 C216 94 124 86 10 110 Z" fill="#5b0910" stroke="#e4b357" stroke-width="1.8"/>
                        <path d="M34 80 C138 42 216 54 270 90 L268 104 C214 74 134 64 30 92 Z" fill="url(#shLuxPgL)" stroke="#c78e34" stroke-width="1.3"/>
                        <path d="M506 80 C402 42 324 54 270 90 L272 104 C326 74 406 64 510 92 Z" fill="url(#shLuxPgR)" stroke="#c78e34" stroke-width="1.3"/>
                        <path d="M270 90 V116" stroke="#f7cf6d" stroke-width="4" stroke-linecap="round"/>
                    </svg>
                </div>
            </div>

            <!-- Ranh giới ánh sáng hòa liền với vùng nội dung bên phải -->
            <div class="sh-lux__stage-vignette" aria-hidden="true"></div>

            <!-- Danh xưng thanh lịch hai bên cuốn sách mở (không che mặt nhân vật) -->
            <div class="sh-lux__stage-names">
                <button type="button" class="sh-lux__nameplate sh-lux__nameplate--dir" data-shl-focus="director" aria-pressed="false">
                    <strong>PHONG NHÃ</strong>
                    <span>GIÁM ĐỐC</span>
                </button>
                <button type="button" class="sh-lux__nameplate sh-lux__nameplate--sec" data-shl-focus="secretary" aria-pressed="false">
                    <strong>CÁT TƯỜNG</strong>
                    <span>THƯ KÝ</span>
                </button>
            </div>
        </div>

        <!-- BÊN PHẢI (~40%): NỘI DUNG BAN ĐIỀU HÀNH PHÚC THỊNH -->
        <div class="sh-lux__editorial">
            <span class="sh-lux__kicker" data-shl-stagger style="--stagger-i: 0;">
                Nhà sách Phúc Thịnh · Sách Hay
            </span>

            <h2 class="sh-lux__heading" id="sh-lux-heading" data-shl-stagger style="--stagger-i: 1;">
                BAN ĐIỀU HÀNH NHÀ SÁCH PHÚC THỊNH
            </h2>

            <div class="sh-lux__roster" data-shl-stagger style="--stagger-i: 2;" role="group" aria-label="Thành viên Ban điều hành Nhà sách Phúc Thịnh">
                <button type="button" class="sh-lux__member" data-shl-focus="director" aria-pressed="false">
                    <span class="sh-lux__member-bar" aria-hidden="true"></span>
                    <span class="sh-lux__member-text">
                        <strong class="sh-lux__member-name">PHONG NHÃ</strong>
                        <span class="sh-lux__member-role">GIÁM ĐỐC</span>
                        <span class="sh-lux__member-unit">GIÁM ĐỐC NHÀ SÁCH PHÚC THỊNH</span>
                    </span>
                </button>

                <button type="button" class="sh-lux__member" data-shl-focus="secretary" aria-pressed="false">
                    <span class="sh-lux__member-bar" aria-hidden="true"></span>
                    <span class="sh-lux__member-text">
                        <strong class="sh-lux__member-name">CÁT TƯỜNG</strong>
                        <span class="sh-lux__member-role">THƯ KÝ</span>
                        <span class="sh-lux__member-unit">THƯ KÝ NHÀ SÁCH PHÚC THỊNH</span>
                    </span>
                </button>
            </div>

            <p class="sh-lux__intro" data-shl-stagger style="--stagger-i: 3;">
                Giữa nhịp sống hiện đại, chúng tôi bền bỉ gìn giữ không gian sách thật chuẩn mực — nơi từng ấn phẩm tuyển chọn được trao gửi trọn vẹn cùng dịch vụ tận tâm của Nhà sách Phúc Thịnh.
            </p>

            <!-- Dấu ấn & nét bút trang trí thương hiệu (không giả mạo chữ ký cá nhân) -->
            <div class="sh-lux__flourish" data-shl-stagger style="--stagger-i: 4;" aria-hidden="true">
                <svg viewBox="0 0 210 38" class="sh-lux__flourish-svg">
                    <path d="M8 25 C42 9 72 34 110 18 C142 5 170 28 202 14" fill="none" stroke="currentColor" stroke-width="1.35" stroke-linecap="round"/>
                    <circle cx="106" cy="18" r="2.6" fill="currentColor"/>
                    <path d="M74 28 Q106 34 138 24" fill="none" stroke="currentColor" stroke-width="0.9" stroke-opacity="0.6" stroke-linecap="round"/>
                </svg>
                <span class="sh-lux__seal-label">ẤN PHẨM CHÍNH HÃNG · THƯ VIỆN PHÚC THỊNH</span>
            </div>

            <div class="sh-lux__actions" data-shl-stagger style="--stagger-i: 5;">
                <a href="/books" class="sh-lux__cta">
                    <span>KHÁM PHÁ NHÀ SÁCH</span>
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M5 12h14"/><path d="m13 6 6 6-6 6"/>
                    </svg>
                </a>
            </div>
        </div>
    </div>
</section>

<script src="/about-leadership-3d.js?v=7" defer></script>
