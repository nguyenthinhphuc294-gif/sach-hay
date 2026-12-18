<?php
declare(strict_types=1);

/**
 * Cung cấp dữ liệu trung tâm cho Vũ Trụ Manga Tương Tác (Anime Lab Hub)
 * và 6 thế giới tương tác (One Piece, Naruto Tiên Nhân Thuật, Đại Chiến Titan,
 * Đấu Trường Chọn Nhân Vật, Gojo Vô Lượng Không Xứ, Hắc Nguyệt Trảm Kích).
 * Thực thi đúng 1 truy vấn SQLite duy nhất (0 truy vấn ở tầng View).
 */
final class AnimeLabStore
{
    /**
     * @return list<array<string,mixed>>
     */
    public static function scenesCatalog(): array
    {
        return [
            [
                'slug' => 'conan',
                'url' => '/manga/conan',
                'seriesKey' => 'conan',
                'seriesLabel' => 'Thám Tử Lừng Danh Conan',
                'accent' => '#c92127',
                'layout' => 'wide',
                'badge' => 'PHÁ ÁN PHÒNG KÍN · 5 BẢO BỐI TIẾN SĨ AGASA',
                'title' => 'Hồ Sơ Tuyệt Mật Phố Beika & Bảo Bối Agasa',
                'subtitle' => 'Soi 4 vật chứng lật tẩy hung thủ trong 3 vụ án kinh điển, ngắm bắn Đồng Hồ Gây Mê, điều chỉnh tần số 59 Nơ Đổi Giọng và định vị tội phạm 20km.',
                'poster' => '/anime-lab/classics/conan-hero.webp',
                'previewVideo' => '',
                'keywords' => ['conan', 'monster', 'death note', '20th century'],
            ],
            [
                'slug' => 'doraemon',
                'url' => '/manga/doraemon',
                'seriesKey' => 'doraemon',
                'seriesLabel' => 'Doraemon',
                'accent' => '#e11d48',
                'layout' => 'half',
                'badge' => 'CÁNH CỬA THẦN KỲ 3D · TÚI 4 CHIỀU',
                'title' => 'Doraemon & Túi Thần Kỳ 4 Chiều',
                'subtitle' => 'Chạm mở Cánh Cửa Thần Kỳ 3D dịch chuyển qua 5 miền đất tuổi thơ và thò tay rút ngẫu nhiên bảo bối Thế Kỷ 22.',
                'poster' => '/anime-lab/classics/doraemon-hero.webp',
                'previewVideo' => '',
                'keywords' => ['doraemon', 'shin', 'maruko', 'nhóc'],
            ],
            [
                'slug' => 'dragon-ball',
                'url' => '/manga/dragon-ball',
                'seriesKey' => 'dragon-ball',
                'seriesLabel' => '7 Viên Ngọc Rồng',
                'accent' => '#f59e0b',
                'layout' => 'half',
                'badge' => 'RADAR CAPSULE · TRIỆU HỒI RỒNG THẦN SHENRON',
                'title' => '7 Viên Ngọc Rồng & Máy Đo Scouter',
                'subtitle' => 'Quét Radar Bulma thu thập đủ ngọc 1–7 Sao triệu hồi Rồng Thần Shenron ban điều ước voucher và kích hoạt biến hình Siêu Saiyan.',
                'poster' => '/anime-lab/classics/dragonball-hero.svg',
                'previewVideo' => '',
                'keywords' => ['dragon ball', 'one-punch', 'hunter', 'yu-gi-oh', 'slam dunk'],
            ],
            [
                'slug' => 'one-piece',
                'url' => '/manga/one-piece#grand%20line',
                'seriesKey' => 'one-piece',
                'seriesLabel' => 'One Piece',
                'accent' => '#f59e0b',
                'layout' => 'wide',
                'badge' => 'ĐẠI HẢI TRÌNH · 4 VIDEO & NHẠC NỀN',
                'title' => 'Đại Hải Trình Grand Line',
                'subtitle' => 'Chuyển cảnh video đa chiều theo con trỏ, nhạc nền Overtaken, Bento 3D nghiêng theo góc nhìn và trình đọc thử Chương 1 bản Việt.',
                'poster' => '/onepiece/img/about.webp',
                'previewVideo' => '/onepiece/videos/hero-1.mp4',
                'keywords' => ['one piece'],
            ],
            [
                'slug' => 'naruto',
                'url' => '/manga/naruto',
                'seriesKey' => 'naruto',
                'seriesLabel' => 'Naruto Shippuden',
                'accent' => '#ff7a2f',
                'layout' => 'half',
                'badge' => 'CUỘN XÉ SẤM SÉT 360VH · CANVAS 2D',
                'title' => 'Thức Tỉnh Tiên Nhân Thuật',
                'subtitle' => 'Đồng bộ Chakra Núi Myōboku, tia chớp phân nhánh thời gian thực xé toạc 3 tầng biến hình: Cơ Bản → Kết Ấn → Tiên Nhân Thuật.',
                'poster' => '/anime-lab/naruto/2.webp',
                'previewVideo' => '/anime-lab/naruto/hero.mp4',
                'keywords' => ['naruto', 'boruto'],
            ],
            [
                'slug' => 'shingeki',
                'url' => '/manga/shingeki',
                'seriesKey' => 'shingeki',
                'seriesLabel' => 'Đại Chiến Titan',
                'accent' => '#dc2626',
                'layout' => 'half',
                'badge' => '10 PHÂN CẢNH SỬ THI · GSAP SCRUB',
                'title' => 'Đôi Cánh Tự Do · Shingeki',
                'subtitle' => 'Tua video theo nhịp cuộn, hồ sơ 13 chiến binh Trinh Sát Đoàn, Lời Thề Hiến Dâng Trái Tim, tỷ lệ 6 Titan và bản vẽ kỹ thuật ODM Gear.',
                'poster' => '/anime-lab/shingeki/images/scenes/rumbling.webp',
                'previewVideo' => '/anime-lab/shingeki/video/one.mp4',
                'keywords' => ['titan', 'berserk', 'chainsaw', 'monster', 'death note'],
            ],
            [
                'slug' => 'chon-nhan-vat',
                'url' => '/manga/chon-nhan-vat',
                'seriesKey' => 'arena',
                'seriesLabel' => 'Đấu Trường Shonen',
                'accent' => '#ef4444',
                'layout' => 'wide',
                'badge' => 'TUYỂN CHỌN CHIẾN BINH · 3 HÌNH THÁI & CHIẾN TRƯỜNG',
                'title' => 'Đấu Trường Tuyển Chọn Nhân Vật',
                'subtitle' => 'Giao diện chọn tướng phong cách Rebirth of Souls: 8 huyền thoại Manga, chuyển đổi 3 hình thái chiến đấu, kỹ năng tất sát và chọn đấu trường.',
                'poster' => '/anime-lab/realms/soul-reaper.webp',
                'previewVideo' => '/onepiece/videos/feature-2.mp4',
                'keywords' => ['bleach', 'one piece', 'naruto', 'titan', 'chú thuật', 'diệt quỷ', 'dragon ball', 'conan'],
            ],
            [
                'slug' => 'vo-luong-khong-xu',
                'url' => '/manga/vo-luong-khong-xu',
                'seriesKey' => 'jjk-ds',
                'seriesLabel' => 'Chú Thuật Hồi Chiến',
                'accent' => '#38bdf8',
                'layout' => 'half',
                'badge' => '5 TẦNG LÃNH ĐỊA · HẠT TRỌNG LỰC',
                'title' => 'Lục Nhãn & Vô Lượng Không Xứ',
                'subtitle' => 'Trải nghiệm 5 giai đoạn khai mở Lục Nhãn và Bành Trướng Lãnh Địa của Satoru Gojo với trường hạt chú lực tương tác con trỏ.',
                'poster' => '/anime-lab/realms/gojo-domain.webp',
                'previewVideo' => '',
                'keywords' => ['chú thuật', 'hunter', 'chainsaw'],
            ],
            [
                'slug' => 'kiem-khi-cuc-y',
                'url' => '/manga/kiem-khi-cuc-y',
                'seriesKey' => 'jjk-ds',
                'seriesLabel' => 'Tử Thần & Diệt Quỷ',
                'accent' => '#a855f7',
                'layout' => 'half',
                'badge' => 'QUÉT LƯỠI KIẾM · THỨC TỈNH LINH ÁP',
                'title' => 'Hắc Nguyệt Trảm Kích & Cực Ý',
                'subtitle' => 'Rê chuột chém toạc màn đêm khai mở hình thái Bankai Hắc Nguyệt, Hơi Thở Nhật Nguyệt và Bản Năng Vô Cực trên nền Canvas 60fps.',
                'poster' => '/anime-lab/realms/soul-reaper.webp',
                'previewVideo' => '',
                'keywords' => ['bleach', 'thanh gươm diệt quỷ', 'dragon ball', 'one-punch'],
            ],
        ];
    }

    /**
     * @return array<string,mixed>
     */
    public static function build(Database $db, int $cartCount, string $csrf, string $currentSlug = 'hub'): array
    {
        $rows = $db->run(
            "SELECT id, title, price, stock, sold_count, cover_path, catalog
             FROM books
             WHERE active = 1
               AND json_extract(catalog, '$.categoryName') = 'Manga - Comic'
             ORDER BY sold_count DESC, id ASC
             LIMIT 48"
        )->fetchAll();

        $allBooks = [];
        foreach ($rows as $row) {
            $det = Catalog::details($row);
            $price = (int) ($row['price'] ?? 0);
            $orig = (int) ($det['originalPrice'] ?? 0);
            $discount = ($orig > $price && $orig > 0) ? (int) round(100 * (1 - $price / $orig)) : 0;
            $stock = (int) ($row['stock'] ?? 0);
            $sold = (int) ($row['sold_count'] ?? 0);
            $id = (string) $row['id'];

            $allBooks[] = [
                'id' => $id,
                'title' => (string) $row['title'],
                'price' => $price,
                'priceFormatted' => number_format($price, 0, ',', '.') . ' ₫',
                'originalPrice' => $orig,
                'originalFormatted' => $orig > $price ? (number_format($orig, 0, ',', '.') . ' ₫') : '',
                'discount' => $discount,
                'stock' => $stock,
                'inStock' => $stock > 0,
                'soldCount' => $sold,
                'soldFormatted' => number_format($sold, 0, ',', '.'),
                'cover' => (string) $row['cover_path'],
                'author' => (string) ($det['author'] ?? 'Shonen Jump'),
                'publisher' => (string) ($det['publisher'] ?? 'NXB Kim Đồng'),
                'url' => '/books/' . rawurlencode($id),
            ];
        }

        $scenes = self::scenesCatalog();
        $currentIndex = 0;
        foreach ($scenes as $idx => $sc) {
            if ($sc['slug'] === $currentSlug) {
                $currentIndex = $idx;
                break;
            }
        }
        $currentScene = $scenes[$currentIndex] ?? $scenes[0];
        $nextScene = $scenes[($currentIndex + 1) % count($scenes)];

        $matchedBooks = [];
        if ($currentSlug !== 'hub') {
            $kws = $currentScene['keywords'] ?? [];
            foreach ($allBooks as $b) {
                $hay = mb_strtolower($b['title'], 'UTF-8');
                foreach ($kws as $kw) {
                    if (str_contains($hay, mb_strtolower($kw, 'UTF-8'))) {
                        $matchedBooks[] = $b;
                        break;
                    }
                }
            }
        }
        if (count($matchedBooks) < 6) {
            $seen = array_column($matchedBooks, 'id');
            foreach ($allBooks as $b) {
                if (!in_array($b['id'], $seen, true)) {
                    $matchedBooks[] = $b;
                    $seen[] = $b['id'];
                }
                if (count($matchedBooks) >= 12) {
                    break;
                }
            }
        }

        $hudPayload = [
            'csrf' => $csrf,
            'cartCount' => $cartCount,
            'currentSlug' => $currentSlug,
            'currentTitle' => $currentScene['title'],
            'seriesLabel' => $currentScene['seriesLabel'],
            'accent' => $currentScene['accent'],
            'hubUrl' => '/manga',
            'storeUrl' => '/',
            'catalogUrl' => '/danh-muc/manga-comic',
            'nextScene' => [
                'title' => $nextScene['title'],
                'series' => $nextScene['seriesLabel'],
                'url' => $nextScene['url'],
            ],
            'scenes' => array_map(static fn(array $s): array => [
                'slug' => $s['slug'],
                'title' => $s['title'],
                'series' => $s['seriesLabel'],
                'url' => $s['url'],
                'accent' => $s['accent'],
            ], $scenes),
            'books' => array_slice($matchedBooks, 0, 12),
        ];

        return [
            'animeScenes' => $scenes,
            'animeBooks' => array_slice($allBooks, 0, 18),
            'animeHudPayload' => $hudPayload,
            'mangaWorldPayload' => [
                'csrf' => $csrf,
                'cartCount' => $cartCount,
                'books' => array_slice($matchedBooks, 0, 24),
            ],
        ];
    }
}
