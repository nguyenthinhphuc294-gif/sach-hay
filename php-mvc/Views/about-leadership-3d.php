<?php
$floatingBooks3D = [
    ['id' => 'book-03', 'title' => 'Đắc Nhân Tâm', 'slot' => 1],
    ['id' => 'book-02', 'title' => 'Nhà Giả Kim', 'slot' => 2],
    ['id' => 'book-09', 'title' => 'Hoàng Tử Bé', 'slot' => 3],
    ['id' => 'book-263', 'title' => 'One Piece - Tập 107', 'slot' => 4],
];

$stageMotes = [
    ['x' => '18%', 'y' => '24%', 'sz' => '5px', 'dur' => '5.6s', 'delay' => '-0.4s'],
    ['x' => '34%', 'y' => '16%', 'sz' => '4px', 'dur' => '6.4s', 'delay' => '-2.1s'],
    ['x' => '66%', 'y' => '14%', 'sz' => '6px', 'dur' => '5.9s', 'delay' => '-1.3s'],
    ['x' => '82%', 'y' => '30%', 'sz' => '5px', 'dur' => '6.8s', 'delay' => '-3.2s'],
    ['x' => '26%', 'y' => '60%', 'sz' => '4px', 'dur' => '5.4s', 'delay' => '-2.6s'],
    ['x' => '76%', 'y' => '58%', 'sz' => '5px', 'dur' => '6.1s', 'delay' => '-0.9s'],
];

$stageSparks = [
    ['x' => '20%', 'y' => '36%', 'sz' => '12px', 'clr' => '#ffe49e', 'dur' => '3.9s', 'delay' => '-0.6s'],
    ['x' => '49%', 'y' => '11%', 'sz' => '15px', 'clr' => '#ffdf85', 'dur' => '4.6s', 'delay' => '-1.8s'],
    ['x' => '80%', 'y' => '39%', 'sz' => '12px', 'clr' => '#ffd670', 'dur' => '4.2s', 'delay' => '-2.9s'],
    ['x' => '50%', 'y' => '73%', 'sz' => '11px', 'clr' => '#fff2c2', 'dur' => '3.7s', 'delay' => '-1.1s'],
];
?>
<link rel="stylesheet" href="/about-leadership-3d.css?v=2">

<section class="sh-leadership-3d" id="ban-dieu-hanh" aria-labelledby="sh-leadership-title" data-sh-leadership>
    <div class="sh-leadership-3d__grid">
        <div class="sh-leadership-3d__info">
            <span class="sh-leadership-3d__eyebrow">
                <span class="sh-leadership-3d__eyebrow-dot" aria-hidden="true"></span>
                Không gian thư viện 3D · Ban điều hành
            </span>
            <h2 class="sh-leadership-3d__title" id="sh-leadership-title">
                Những Người Giữ Nhịp <span>Nhà Sách Sách Hay</span>
            </h2>
            <p class="sh-leadership-3d__lead">
                Phía sau từng kiện sách chỉn chu và trải nghiệm mua sắm trực tuyến ấm áp là sự đồng hành của đội ngũ điều hành trẻ trung — trân trọng giá trị tri thức và lắng nghe bạn đọc mỗi ngày.
            </p>

            <div class="sh-leadership-3d__roles" role="group" aria-label="Thành viên ban điều hành">
                <button type="button" class="sh-leadership-3d__role-card" data-shl-focus="director" aria-pressed="false">
                    <div class="sh-leadership-3d__role-top">
                        <span class="sh-leadership-3d__outfit sh-leadership-3d__outfit--red">
                            <span class="sh-leadership-3d__swatch sh-leadership-3d__swatch--red" aria-hidden="true"></span>
                            Nam áo đỏ
                        </span>
                    </div>
                    <h3 class="sh-leadership-3d__role-title">Giám đốc</h3>
                    <p class="sh-leadership-3d__role-desc">
                        Định hướng chiến lược kho sách chính hãng, kết nối đối tác xuất bản và nâng cấp trải nghiệm mua sắm.
                    </p>
                </button>

                <button type="button" class="sh-leadership-3d__role-card" data-shl-focus="secretary" aria-pressed="false">
                    <div class="sh-leadership-3d__role-top">
                        <span class="sh-leadership-3d__outfit sh-leadership-3d__outfit--black">
                            <span class="sh-leadership-3d__swatch sh-leadership-3d__swatch--black" aria-hidden="true"></span>
                            Nữ áo đen
                        </span>
                    </div>
                    <h3 class="sh-leadership-3d__role-title">Thư ký</h3>
                    <p class="sh-leadership-3d__role-desc">
                        Điều phối vận hành đơn hàng, hỗ trợ chăm sóc khách hàng và giữ quy trình giao nhận nhanh, chuẩn xác.
                    </p>
                </button>
            </div>

            <div class="sh-leadership-3d__footnote">
                <span class="sh-leadership-3d__pill">✨ Rê chuột hoặc chạm thẻ chức vụ để tương tác ánh sáng 3D</span>
            </div>
        </div>

        <div class="sh-leadership-3d__stage-wrap" data-shl-stage-wrap>
            <div class="sh-leadership-3d__stage">
                <!-- Kiến trúc vòm thư viện cổ điển đỏ đô & ánh vàng -->
                <div class="sh-lead-backdrop" aria-hidden="true">
                    <svg viewBox="0 0 800 540" preserveAspectRatio="xMidYMid slice">
                        <defs>
                            <linearGradient id="shLeadArchGold" x1="0" y1="0" x2="0" y2="1">
                                <stop offset="0%" stop-color="#ffe599" stop-opacity="0.72"/>
                                <stop offset="100%" stop-color="#d49328" stop-opacity="0.12"/>
                            </linearGradient>
                            <radialGradient id="shLeadHalo" cx="50%" cy="32%" r="52%">
                                <stop offset="0%" stop-color="#ffdfa0" stop-opacity="0.58"/>
                                <stop offset="48%" stop-color="#e39d3b" stop-opacity="0.18"/>
                                <stop offset="100%" stop-color="#4e090e" stop-opacity="0"/>
                            </radialGradient>
                        </defs>

                        <circle cx="400" cy="215" r="245" fill="url(#shLeadHalo)"/>

                        <!-- Kệ sách hai bên chiều sâu perspective -->
                        <g fill="#2e0508" stroke="#c88d32" stroke-opacity="0.24" stroke-width="1.5">
                            <rect x="18" y="34" width="136" height="472" rx="8"/>
                            <rect x="646" y="34" width="136" height="472" rx="8"/>
                        </g>
                        <g stroke="#e7b65b" stroke-opacity="0.22" stroke-width="2">
                            <line x1="28" y1="120" x2="144" y2="128"/>
                            <line x1="28" y1="220" x2="144" y2="225"/>
                            <line x1="28" y1="320" x2="144" y2="322"/>
                            <line x1="28" y1="420" x2="144" y2="418"/>
                            <line x1="656" y1="128" x2="772" y2="120"/>
                            <line x1="656" y1="225" x2="772" y2="220"/>
                            <line x1="656" y1="322" x2="772" y2="320"/>
                            <line x1="656" y1="418" x2="772" y2="420"/>
                        </g>
                        <!-- Gáy sách trang trí mờ trong kệ sâu -->
                        <g fill="#8c1820" fill-opacity="0.48">
                            <rect x="36" y="66" width="12" height="52" rx="2"/>
                            <rect x="52" y="74" width="14" height="44" rx="2" fill="#b77b24" fill-opacity="0.45"/>
                            <rect x="70" y="62" width="11" height="56" rx="2"/>
                            <rect x="85" y="70" width="15" height="48" rx="2" fill="#f2d79c" fill-opacity="0.26"/>
                            <rect x="104" y="68" width="12" height="50" rx="2"/>
                            <rect x="40" y="168" width="13" height="50" rx="2" fill="#c78a2d" fill-opacity="0.4"/>
                            <rect x="58" y="162" width="14" height="56" rx="2"/>
                            <rect x="77" y="171" width="12" height="47" rx="2" fill="#fff0cf" fill-opacity="0.24"/>
                            <rect x="95" y="164" width="16" height="54" rx="2"/>
                            <rect x="668" y="68" width="14" height="50" rx="2"/>
                            <rect x="687" y="62" width="12" height="56" rx="2" fill="#c78a2d" fill-opacity="0.42"/>
                            <rect x="704" y="72" width="15" height="46" rx="2"/>
                            <rect x="723" y="64" width="13" height="54" rx="2" fill="#fff0cf" fill-opacity="0.24"/>
                            <rect x="672" y="170" width="14" height="52" rx="2" fill="#b77b24" fill-opacity="0.4"/>
                            <rect x="692" y="162" width="12" height="60" rx="2"/>
                            <rect x="710" y="168" width="16" height="54" rx="2" fill="#fff0cf" fill-opacity="0.22"/>
                        </g>

                        <!-- Khung vòm trung tâm mạ vàng -->
                        <path d="M180 510 V210 C180 88 278 24 400 24 C522 24 620 88 620 210 V510" fill="none" stroke="url(#shLeadArchGold)" stroke-width="2.4"/>
                        <path d="M204 510 V218 C204 108 292 48 400 48 C508 48 596 108 596 218 V510" fill="none" stroke="#ffd98a" stroke-opacity="0.26" stroke-width="1.2" stroke-dasharray="6 7"/>
                    </svg>
                </div>

                <div class="sh-lead-floor" aria-hidden="true"></div>
                <div class="sh-lead-rays" aria-hidden="true"></div>
                <div class="sh-lead-spotlight" aria-hidden="true"></div>

                <!-- Sách bay 3D xoay góc đa lớp -->
                <div class="sh-lead-flying-books" aria-hidden="true">
                    <?php foreach ($floatingBooks3D as $fb): ?>
                        <div class="sh-lead-flybook sh-lead-flybook--<?= (int) $fb['slot'] ?>">
                            <div class="sh-lead-flybook__inner">
                                <img src="/covers/about/<?= $e($fb['id']) ?>.webp" alt="" width="112" height="156" loading="lazy" decoding="async">
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>

                <!-- Sách mở bay lơ lửng phía trên -->
                <div class="sh-lead-wingsbook sh-lead-wingsbook--top" aria-hidden="true">
                    <svg viewBox="0 0 120 72">
                        <path d="M60 22 C44 10 20 8 6 18 L12 56 C27 48 45 50 60 60 Z" fill="#fff6e0" stroke="#c98e2d" stroke-width="2"/>
                        <path d="M60 22 C76 10 100 8 114 18 L108 56 C93 48 75 50 60 60 Z" fill="#ffeed0" stroke="#c98e2d" stroke-width="2"/>
                        <path d="M60 22 V60" stroke="#9d1b22" stroke-width="3" stroke-linecap="round"/>
                        <path d="M20 26 Q38 22 50 28 M21 35 Q39 31 51 37 M70 28 Q83 22 99 26 M69 37 Q82 31 98 35" fill="none" stroke="#b98945" stroke-width="1.5" stroke-linecap="round"/>
                    </svg>
                </div>
                <div class="sh-lead-wingsbook sh-lead-wingsbook--right" aria-hidden="true">
                    <svg viewBox="0 0 120 72">
                        <path d="M60 22 C44 10 20 8 6 18 L12 56 C27 48 45 50 60 60 Z" fill="#fff6e0" stroke="#c98e2d" stroke-width="2"/>
                        <path d="M60 22 C76 10 100 8 114 18 L108 56 C93 48 75 50 60 60 Z" fill="#ffeed0" stroke="#c98e2d" stroke-width="2"/>
                        <path d="M60 22 V60" stroke="#9d1b22" stroke-width="3" stroke-linecap="round"/>
                    </svg>
                </div>

                <!-- Hạt bụi vàng & đốm sáng lung linh -->
                <div class="sh-lead-particles" aria-hidden="true">
                    <?php foreach ($stageMotes as $m): ?>
                        <span class="sh-lead-mote" style="--x:<?= $e($m['x']) ?>;--y:<?= $e($m['y']) ?>;--sz:<?= $e($m['sz']) ?>;--dur:<?= $e($m['dur']) ?>;--delay:<?= $e($m['delay']) ?>;"></span>
                    <?php endforeach; ?>
                    <?php foreach ($stageSparks as $sp): ?>
                        <span class="sh-lead-spark" style="--x:<?= $e($sp['x']) ?>;--y:<?= $e($sp['y']) ?>;--sz:<?= $e($sp['sz']) ?>;--clr:<?= $e($sp['clr']) ?>;--dur:<?= $e($sp['dur']) ?>;--delay:<?= $e($sp['delay']) ?>;">
                            <svg viewBox="0 0 24 24"><path d="M12 1.5Q13.3 10.7 22.5 12Q13.3 13.3 12 22.5Q10.7 13.3 1.5 12Q10.7 10.7 12 1.5Z"/></svg>
                        </span>
                    <?php endforeach; ?>
                </div>

                <!-- Chân dung tách nền Giám đốc (Nam áo đỏ) & Thư ký (Nữ áo đen) -->
                <div class="sh-lead-duo-wrap">
                    <picture>
                        <source type="image/webp" srcset="/leadership/leadership-duo.webp">
                        <img
                            src="/leadership/leadership-duo.png"
                            alt="Giám đốc mặc áo đỏ và Thư ký mặc áo đen của Nhà sách Sách Hay trong không gian thư viện 3D"
                            width="781"
                            height="682"
                            class="sh-lead-duo-img"
                            loading="lazy"
                            decoding="async"
                        >
                    </picture>
                </div>

                <!-- Bảng tên ghim nổi ngay cạnh từng nhân vật -->
                <button type="button" class="sh-lead-pin sh-lead-pin--director" data-shl-focus="director" aria-label="Xem vai trò Giám đốc - Nam áo đỏ">
                    <span class="sh-lead-pin__dot" aria-hidden="true"></span>
                    <span class="sh-lead-pin__meta">
                        <strong>Giám đốc</strong>
                        <span>Nam áo đỏ</span>
                    </span>
                </button>

                <button type="button" class="sh-lead-pin sh-lead-pin--secretary" data-shl-focus="secretary" aria-label="Xem vai trò Thư ký - Nữ áo đen">
                    <span class="sh-lead-pin__dot" aria-hidden="true"></span>
                    <span class="sh-lead-pin__meta">
                        <strong>Thư ký</strong>
                        <span>Nữ áo đen</span>
                    </span>
                </button>

                <!-- Sách mở 3D phát ánh sáng vàng kem ở tiền cảnh -->
                <div class="sh-lead-openbook-pedestal" aria-hidden="true">
                    <svg viewBox="0 0 460 112">
                        <defs>
                            <linearGradient id="shLeadPageL" x1="0" y1="0" x2="1" y2="1">
                                <stop offset="0%" stop-color="#fff8e8"/>
                                <stop offset="100%" stop-color="#ecd3a0"/>
                            </linearGradient>
                            <linearGradient id="shLeadPageR" x1="1" y1="0" x2="0" y2="1">
                                <stop offset="0%" stop-color="#fff8e8"/>
                                <stop offset="100%" stop-color="#e7ca91"/>
                            </linearGradient>
                        </defs>
                        <!-- Bìa cứng đỏ đô -->
                        <path d="M22 84 C115 62 185 72 230 92 C275 72 345 62 438 84 L448 99 C352 79 278 86 230 104 C182 86 108 79 12 99 Z" fill="#6b0d14" stroke="#e4b357" stroke-width="1.6"/>
                        <!-- Trang trái & phải cong 3D vàng kem -->
                        <path d="M32 74 C118 42 184 52 230 82 L228 94 C182 68 114 60 28 84 Z" fill="url(#shLeadPageL)" stroke="#c58d35" stroke-width="1.3"/>
                        <path d="M428 74 C342 42 276 52 230 82 L232 94 C278 68 346 60 432 84 Z" fill="url(#shLeadPageR)" stroke="#c58d35" stroke-width="1.3"/>
                        <!-- Gáy giữa & nẹp vàng -->
                        <path d="M230 82 V104" stroke="#f6cd6b" stroke-width="4" stroke-linecap="round"/>
                        <!-- Đường chữ ánh vàng trên trang mở -->
                        <path d="M68 68 Q138 50 200 72 M78 76 Q142 60 198 78 M260 72 Q322 50 392 68 M262 78 Q318 60 382 76" fill="none" stroke="#b9863a" stroke-opacity="0.52" stroke-width="1.5" stroke-linecap="round"/>
                    </svg>
                </div>
            </div>
        </div>
    </div>
</section>

<script src="/about-leadership-3d.js?v=2" defer></script>
