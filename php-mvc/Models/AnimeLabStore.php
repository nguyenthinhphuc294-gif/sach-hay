<?php
declare(strict_types=1);

require_once __DIR__ . '/MangaWorldStore.php';

/**
 * Cung cấp dữ liệu trung tâm cho Vũ Trụ Manga Tương Tác (/manga)
 * và thanh điều hướng nhanh cho từng thế giới truyện tranh.
 * Mỗi bộ truyện được phân tách rạch ròi 100% (bộ nào ra bộ đó, 0 pha tạp).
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
                'badge' => 'PHIM 4K 60FPS · NHẠC CHỦ ĐỀ & TỦ TRUYỆN CONAN',
                'title' => 'Thám Tử Lừng Danh Conan — Sự Thật Duy Nhất',
                'subtitle' => 'Đại cảnh 4K 60fps rực lửa, nhạc chủ đề Detective Conan Main Theme, Bento 3D Tổ chức Áo Đen & Kaito Kid, lướt xuống mua thẳng trọn bộ Conan Tập 1–104.',
                'poster' => '/anime-lab/classics/conan-hero.webp',
                'previewVideo' => '/anime-lab/worlds/conan/hero-1.mp4',
            ],
            [
                'slug' => 'doraemon',
                'url' => '/manga/doraemon',
                'seriesKey' => 'doraemon',
                'seriesLabel' => 'Doraemon',
                'accent' => '#e11d48',
                'layout' => 'half',
                'badge' => 'MOVIE 1080P · BẦU TRỜI TUỔI THƠ & TRUYỆN NGẮN - DÀI',
                'title' => 'Doraemon — Người Bạn Đến Từ Thế Kỷ 22',
                'subtitle' => 'Thước phim điện ảnh Doraemon 1080p ấm áp sắc màu, Bento 3D nghiêng góc nhìn và kệ sách riêng Doraemon Truyện Ngắn & Truyện Dài chính hãng bên dưới.',
                'poster' => '/anime-lab/classics/doraemon-hero.webp',
                'previewVideo' => '/anime-lab/worlds/doraemon/hero-1.mp4',
            ],
            [
                'slug' => 'dragon-ball',
                'url' => '/manga/dragon-ball',
                'seriesKey' => 'dragon-ball',
                'seriesLabel' => '7 Viên Ngọc Rồng',
                'accent' => '#f59e0b',
                'layout' => 'half',
                'badge' => '4K AMV · BẢN NĂNG VÔ CỰC & TỦ TRUYỆN DRAGON BALL',
                'title' => '7 Viên Ngọc Rồng — Hào Quang Siêu Saiyan',
                'subtitle' => 'Chuyển cảnh video 1080p Bản Năng Vô Cực sắc lẹm theo con trỏ, đọc thử chương Kamehameha và lướt xuống mua riêng bộ Dragon Ball & Super.',
                'poster' => '/anime-lab/worlds/dragonball/about.webp',
                'previewVideo' => '/anime-lab/worlds/dragonball/hero-1.mp4',
            ],
            [
                'slug' => 'one-piece',
                'url' => '/manga/one-piece#grand%20line',
                'seriesKey' => 'one-piece',
                'seriesLabel' => 'One Piece',
                'accent' => '#f59e0b',
                'layout' => 'wide',
                'badge' => 'ĐẠI HẢI TRÌNH · 4 VIDEO 1080P60 & NHẠC NỀN',
                'title' => 'One Piece — Đại Hải Trình Grand Line',
                'subtitle' => 'Chuyển cảnh video đa chiều theo con trỏ, nhạc nền Overtaken, Bento 3D nghiêng theo góc nhìn và kệ truyện riêng One Piece NXB Kim Đồng bên dưới.',
                'poster' => '/onepiece/img/about.webp',
                'previewVideo' => '/onepiece/videos/hero-1.mp4',
            ],
            [
                'slug' => 'naruto',
                'url' => '/manga/naruto',
                'seriesKey' => 'naruto',
                'seriesLabel' => 'Naruto Shippuden',
                'accent' => '#ff7a2f',
                'layout' => 'half',
                'badge' => '4K SAKUGA · TIÊN NHÂN THUẬT & TỦ TRUYỆN 72 TẬP',
                'title' => 'Naruto Shippuden — Hỏa Ý Làng Lá',
                'subtitle' => 'Đại cảnh chiến đấu 1080p Naruto vs Sasuke & Tiên Nhân Thuật, khung Bento 3D và kệ sách riêng bộ Naruto chính hãng ngay bên dưới.',
                'poster' => '/anime-lab/naruto/2.webp',
                'previewVideo' => '/anime-lab/worlds/naruto/hero-1.mp4',
            ],
            [
                'slug' => 'shingeki',
                'url' => '/manga/shingeki',
                'seriesKey' => 'shingeki',
                'seriesLabel' => 'Đại Chiến Titan',
                'accent' => '#dc2626',
                'layout' => 'half',
                'badge' => 'EREN YEAGER 1080P · ĐÔI CÁNH TỰ DO & KỆ TRUYỆN TITAN',
                'title' => 'Eren Yeager & Đại Chiến Titan',
                'subtitle' => 'Thước phim 1080p nghẹt thở của Eren Yeager, Levi Ackerman & Địa Chấn Rumbling, cuộn xuống mua riêng trọn bộ Đại Chiến Titan NXB Trẻ.',
                'poster' => '/anime-lab/shingeki/images/scenes/rumbling.webp',
                'previewVideo' => '/anime-lab/worlds/shingeki/hero-1.mp4',
            ],
            [
                'slug' => 'vo-luong-khong-xu',
                'url' => '/manga/vo-luong-khong-xu',
                'seriesKey' => 'jujutsu',
                'seriesLabel' => 'Chú Thuật Hồi Chiến',
                'accent' => '#38bdf8',
                'layout' => 'half',
                'badge' => 'GOJO 4K · VÔ LƯỢNG KHÔNG XỨ & TỦ TRUYỆN CHÚ THUẬT',
                'title' => 'Chú Thuật Hồi Chiến — Gojo Satoru',
                'subtitle' => 'Thước phim Lục Nhãn & Bành Trướng Lãnh Địa 1080p, Bento 3D nghiêng theo chuột và kệ truyện riêng Chú Thuật Hồi Chiến Tập 0–20 bên dưới.',
                'poster' => '/anime-lab/realms/gojo-domain.webp',
                'previewVideo' => '/anime-lab/worlds/gojo/hero-1.mp4',
            ],
            [
                'slug' => 'kiem-khi-cuc-y',
                'url' => '/manga/kiem-khi-cuc-y',
                'seriesKey' => 'demon-slayer',
                'seriesLabel' => 'Thanh Gươm Diệt Quỷ',
                'accent' => '#a855f7',
                'layout' => 'half',
                'badge' => '4K SAKUGA · HỎA THẦN LẠC VŨ & TỦ TRUYỆN DIỆT QUỶ',
                'title' => 'Thanh Gươm Diệt Quỷ — Hỏa Thần Lạc Vũ',
                'subtitle' => 'Tuyệt kỹ Nhật Luân Kiếm 1080p sắc nét, Bento 3D Vô Hạn Thành và kệ truyện riêng Thanh Gươm Diệt Quỷ Tập 1–23 chính hãng bên dưới.',
                'poster' => '/anime-lab/realms/soul-reaper.webp',
                'previewVideo' => '/anime-lab/worlds/blade/hero-1.mp4',
            ],
            [
                'slug' => 'chon-nhan-vat',
                'url' => '/manga/chon-nhan-vat',
                'seriesKey' => 'arena',
                'seriesLabel' => 'Đấu Trường Chiến Binh',
                'accent' => '#ef4444',
                'layout' => 'wide',
                'badge' => 'TUYỂN CHỌN 8 NHÂN VẬT · 3 HÌNH THÁI CHIẾN ĐẤU',
                'title' => 'Đấu Trường Tuyển Chọn Nhân Vật Manga',
                'subtitle' => 'Giao diện chọn tướng đối kháng: xem chỉ số sức mạnh, 3 hình thái biến hình và kỹ năng tất sát của 8 nhân vật đại diện.',
                'poster' => '/anime-lab/realms/soul-reaper.webp',
                'previewVideo' => '/onepiece/videos/feature-2.mp4',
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
             ORDER BY id ASC"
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

        usort($allBooks, static fn(array $a, array $b): int => strnatcasecmp($a['title'], $b['title']));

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

        // Xếp kệ riêng từng bộ truyện (bộ nào ra bộ đó, tuyệt đối không để lẫn lộn)
        $seriesDefs = [
            ['key' => 'conan', 'slug' => 'conan', 'title' => 'Tủ Truyện Thám Tử Lừng Danh Conan', 'publisher' => 'NXB Kim Đồng · Gosho Aoyama', 'worldUrl' => '/manga/conan'],
            ['key' => 'doraemon', 'slug' => 'doraemon', 'title' => 'Tủ Truyện Doraemon (Truyện Ngắn & Truyện Dài)', 'publisher' => 'NXB Kim Đồng · Fujiko F. Fujio', 'worldUrl' => '/manga/doraemon'],
            ['key' => 'dragon-ball', 'slug' => 'dragon-ball', 'title' => 'Tủ Truyện 7 Viên Ngọc Rồng & Dragon Ball Super', 'publisher' => 'NXB Kim Đồng · Akira Toriyama', 'worldUrl' => '/manga/dragon-ball'],
            ['key' => 'one-piece', 'slug' => 'one-piece', 'title' => 'Tủ Truyện One Piece — Đảo Hải Tặc', 'publisher' => 'NXB Kim Đồng · Eiichiro Oda', 'worldUrl' => '/manga/one-piece#grand%20line'],
            ['key' => 'naruto', 'slug' => 'naruto', 'title' => 'Tủ Truyện Naruto Shippuden', 'publisher' => 'NXB Kim Đồng · Masashi Kishimoto', 'worldUrl' => '/manga/naruto'],
            ['key' => 'shingeki', 'slug' => 'shingeki', 'title' => 'Tủ Truyện Đại Chiến Titan — Attack on Titan', 'publisher' => 'NXB Trẻ · Hajime Isayama', 'worldUrl' => '/manga/shingeki'],
            ['key' => 'jujutsu', 'slug' => 'vo-luong-khong-xu', 'title' => 'Tủ Truyện Chú Thuật Hồi Chiến — Jujutsu Kaisen', 'publisher' => 'NXB Kim Đồng · Gege Akutami', 'worldUrl' => '/manga/vo-luong-khong-xu'],
            ['key' => 'demon-slayer', 'slug' => 'kiem-khi-cuc-y', 'title' => 'Tủ Truyện Thanh Gươm Diệt Quỷ — Kimetsu no Yaiba', 'publisher' => 'NXB Kim Đồng · Koyoharu Gotouge', 'worldUrl' => '/manga/kiem-khi-cuc-y'],
        ];

        $assignedIds = [];
        $seriesShelves = [];
        foreach ($seriesDefs as $def) {
            $bList = [];
            foreach ($allBooks as $b) {
                if (MangaWorldStore::belongsToSeries($b['title'], $def['slug'])) {
                    $bList[] = $b;
                    $assignedIds[$b['id']] = true;
                }
            }
            if ($bList !== []) {
                usort($bList, [MangaWorldStore::class, 'compareVolumes']);
                $split = ['doraemon'=>['Truyện Dài','Doraemon · Truyện ngắn','Doraemon · Truyện dài','doraemon-long'],
                          'dragon-ball'=>['Dragon Ball Super','Dragon Ball · 7 Viên Ngọc Rồng','Dragon Ball Super','dragon-ball-super']][$def['key']] ?? null;
                if (!$split) {
                    $seriesShelves[] = $def + ['books' => $bList];
                    continue;
                }
                foreach ([0,1] as $part) {
                    $group = array_values(array_filter($bList, static fn($b) => (int)(mb_stripos($b['title'], $split[0]) !== false) === $part));
                    if (!$group) continue;
                    $seriesShelves[] = array_replace($def, ['books'=>$group, 'title'=>$split[$part+1],
                        'key'=>$part ? $split[3] : $def['key']]);
                }
            }
        }

        $extra = [];
        foreach ($allBooks as $b) {
            if (isset($assignedIds[$b['id']])) continue;
            $name = trim(preg_replace('/\s*(?:[-–—:]\s*)?tập\s*\d+.*$/iu', '', $b['title']));
            if (str_starts_with($name, 'Slam Dunk')) $name = 'Slam Dunk';
            $key = 'series-' . substr(sha1(mb_strtolower($name)), 0, 12);
            $extra[$key] ??= ['key'=>$key, 'title'=>$name, 'publisher'=>$b['author'], 'worldUrl'=>null, 'books'=>[]];
            $extra[$key]['books'][] = $b;
        }
        foreach ($extra as $shelf) {
            usort($shelf['books'], [MangaWorldStore::class, 'compareVolumes']);
            $seriesShelves[] = $shelf;
        }

        // Trong từng trang con: ngăn kéo "Mua Truyện NXB" CHỈ chứa đúng tập của bộ truyện đó (0 pha tạp)
        $matchedBooks = [];
        if ($currentSlug !== 'hub' && $currentSlug !== 'chon-nhan-vat') {
            foreach ($allBooks as $b) {
                if (MangaWorldStore::belongsToSeries($b['title'], $currentSlug)) {
                    $matchedBooks[] = $b;
                }
            }
            usort($matchedBooks, [MangaWorldStore::class, 'compareVolumes']);
        } else {
            // Chỉ riêng trang Đấu Trường tổng hợp mới lấy mỗi bộ 1 tập đại diện
            foreach ($seriesShelves as $sh) {
                if (!empty($sh['books'][0])) {
                    $matchedBooks[] = $sh['books'][0];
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
            'books' => $matchedBooks,
        ];

        return [
            'animeScenes' => $scenes,
            'animeSeriesShelves' => $seriesShelves,
            'animeBooks' => $allBooks,
            'animeHudPayload' => $hudPayload,
        ];
    }
}
