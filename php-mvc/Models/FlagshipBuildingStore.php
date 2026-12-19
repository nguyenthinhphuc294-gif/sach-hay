<?php
declare(strict_types=1);

require_once __DIR__ . '/MangaWorldStore.php';
require_once __DIR__ . '/CafeMenuStore.php';

final class FlagshipBuildingStore
{
    /**
     * Builds the complete 6-Floor data payload for /toa-nha:
     *   1F: Đại Sảnh Văn Học
     *   2F: Thư Viện Kinh Tế & Kỹ Năng
     *   3F: Sảnh Manga & Thiếu Nhi Bản Quyền
     *   4F: Khu Trưng Bày Tủ Kính Mô Hình Anime & Gunpla Chính Hãng (45 SKUs)
     *   5F: Khu Bán Dụng Cụ Học Tập, Văn Phòng Phẩm & Sách Giáo Khoa (47 real stationery + 42 textbooks)
     *   6F: Nhà Kính Hoàng Hôn Sân Thượng — Ngoại Văn & Barista Cà Phê Sách
     *
     * Uses 1 single SQLite query against real active products with verified cover images.
     *
     * @return array<string,mixed>
     */
    public static function build(Database $db, int $cartCount, string $csrf): array
    {
        $pubDir = dirname(__DIR__, 2) . '/server/public';
        $mediaDir = dirname(__DIR__) . '/assets/images';
        $rows = $db->run(
            'SELECT id, title, price, stock, sold_count, cover_path, catalog
             FROM books
             WHERE active = 1 AND stock > 0
             ORDER BY sold_count DESC, id ASC'
        )->fetchAll();

        $byCat = [];
        $pureStationery = [];
        $figGundam = [];
        $figAnime = [];
        $figBlocks = [];
        $figVehicles = [];
        $stnPens = [];
        $stnColors = [];
        $stnNotebooks = [];

        $totalActiveSkus = 0;
        $totalPhysicalUnits = 0;

        foreach ($rows as $row) {
            $meta = json_decode((string) ($row['catalog'] ?? '{}'), true);
            if (!is_array($meta)) {
                continue;
            }
            $cover = (string) ($row['cover_path'] ?? '');
            if ($cover === '') {
                continue;
            }
            $webpAlt = Catalog::webpAlternate($cover);
            if ($webpAlt !== null) {
                $cover = $webpAlt;
            }
            $cleanCover = strtok($cover, '?') ?: $cover;
            $isMediaAsset = str_starts_with($cleanCover, '/media/') && is_file($mediaDir . '/' . substr($cleanCover, 7));
            $isRemoteHttps = str_starts_with($cleanCover, 'https://');
            if (!str_starts_with($cleanCover, '/api/') && !$isMediaAsset && !$isRemoteHttps && !is_file($pubDir . $cleanCover)) {
                continue;
            }

            $id = (string) $row['id'];
            $title = (string) $row['title'];
            $price = (int) ($row['price'] ?? 0);
            $orig = max($price, (int) ($meta['originalPrice'] ?? $price));
            $discount = $orig > $price ? (int) round(100 * (1 - $price / $orig)) : 0;
            $catName = (string) ($meta['categoryName'] ?? 'Văn Học');
            $stock = (int) ($row['stock'] ?? 0);

            $totalActiveSkus++;
            $totalPhysicalUnits += $stock;

            $item = [
                'id' => $id,
                'title' => $title,
                'author' => (string) ($meta['author'] ?? 'Chính hãng'),
                'publisher' => (string) ($meta['publisher'] ?? 'Phân phối chính hãng'),
                'isbn' => (string) ($meta['isbn'] ?? ''),
                'categoryName' => $catName,
                'unitLabel' => $catName === 'Mô Hình - Đồ Chơi'
                    ? 'mẫu'
                    : ($catName === 'Văn Phòng Phẩm' ? 'sản phẩm' : 'cuốn'),
                'price' => $price,
                'originalPrice' => $orig,
                'discountPercent' => $discount,
                'stock' => $stock,
                'soldCount' => (int) ($row['sold_count'] ?? 0),
                'cover' => $cover,
                'url' => '/books/' . rawurlencode($id),
                'shortDesc' => mb_substr(trim((string) ($meta['description'] ?? '')), 0, 120),
            ];

            $byCat[$catName][] = $item;

            if ($catName === 'Mô Hình - Đồ Chơi') {
                $low = mb_strtolower($title, 'UTF-8');
                if (str_contains($low, 'gundam') || str_contains($low, 'gunpla') || str_contains($low, 'frame arms')) {
                    $figGundam[] = $item;
                } elseif (str_contains($low, 'jada') || str_contains($low, 'xe ')) {
                    $figVehicles[] = $item;
                } elseif (str_contains($low, 'keeppley') || str_contains($low, 'lắp ráp') || str_contains($low, 'jaki') || str_contains($low, 'linoos') || str_contains($low, 'feimibox')) {
                    $figBlocks[] = $item;
                } else {
                    $figAnime[] = $item;
                }
            } elseif ($catName === 'Văn Phòng Phẩm' && !str_starts_with($id, 'noel-')) {
                $pureStationery[] = $item;
                $low = mb_strtolower($title, 'UTF-8');
                if (str_contains($low, 'sổ') || str_contains($low, 'tập') || str_contains($low, 'vở') || str_contains($low, 'giấy') || str_contains($low, 'bìa')) {
                    $stnNotebooks[] = $item;
                } elseif (str_contains($low, 'dạ quang') || str_contains($low, 'màu') || str_contains($low, 'brush') || str_contains($low, 'vẽ') || str_contains($low, 'nhũ') || str_contains($low, 'thước') || str_contains($low, 'compa') || str_contains($low, 'kéo')) {
                    $stnColors[] = $item;
                } else {
                    $stnPens[] = $item;
                }
            }
        }

        $pickList = static function (array $pool, int $offset, int $limit): array {
            if (!$pool) {
                return [];
            }
            $slice = array_slice($pool, $offset, $limit);
            if (count($slice) < $limit) {
                $slice = array_merge($slice, array_slice($pool, 0, $limit - count($slice)));
            }
            return array_values($slice);
        };

        $pick = static function (array $cats, int $offset, int $limit) use ($byCat, $pickList): array {
            $pool = [];
            $maxLen = 0;
            foreach ($cats as $c) {
                $maxLen = max($maxLen, count($byCat[$c] ?? []));
            }
            for ($i = 0; $i < $maxLen; $i++) {
                foreach ($cats as $c) {
                    if (isset($byCat[$c][$i])) {
                        $pool[] = $byCat[$c][$i];
                    }
                }
            }
            return $pickList($pool, $offset, $limit);
        };

        $countPool = static function (array $items): array {
            $units = 0;
            foreach ($items as $b) {
                $units += (int) ($b['stock'] ?? 0);
            }
            return ['skus' => count($items), 'units' => $units];
        };

        $countCats = static function (array $cats) use ($byCat): array {
            $skus = 0;
            $units = 0;
            foreach ($cats as $c) {
                foreach (($byCat[$c] ?? []) as $b) {
                    $skus++;
                    $units += (int) $b['stock'];
                }
            }
            return ['skus' => $skus, 'units' => $units];
        };

        $allFigures = $byCat['Mô Hình - Đồ Chơi'] ?? [];
        // Interleave Anime/Conan, Gundam, Pokemon, and Diecast for the default "All Figures" view
        $mixedFigures = [];
        $maxFig = max(count($figAnime), count($figGundam), count($figBlocks), count($figVehicles));
        for ($i = 0; $i < $maxFig; $i++) {
            if (isset($figAnime[$i])) $mixedFigures[] = $figAnime[$i];
            if (isset($figGundam[$i])) $mixedFigures[] = $figGundam[$i];
            if (isset($figBlocks[$i])) $mixedFigures[] = $figBlocks[$i];
            if (isset($figVehicles[$i])) $mixedFigures[] = $figVehicles[$i];
        }

        // Interleave Pens, Highlighters/Colors, and Notebooks for the default "All Stationery" view
        $mixedStationery = [];
        $maxStn = max(count($stnPens), count($stnColors), count($stnNotebooks));
        for ($i = 0; $i < $maxStn; $i++) {
            if (isset($stnPens[$i])) $mixedStationery[] = $stnPens[$i];
            if (isset($stnColors[$i])) $mixedStationery[] = $stnColors[$i];
            if (isset($stnNotebooks[$i])) $mixedStationery[] = $stnNotebooks[$i];
        }

        $f1Stats = $countCats(['Văn Học']);
        $f2Stats = $countCats(['Sách Kinh Tế', 'Tâm Lý - Kỹ Năng']);
        $f3Stats = $countCats(['Manga - Comic', 'Sách Thiếu Nhi']);

        $allManga = $byCat['Manga - Comic'] ?? [];
        $mangaBySeries = [
            'conan' => [],
            'one-piece' => [],
            'doraemon' => [],
            'dragon-ball' => [],
            'naruto' => [],
            'shingeki' => [],
            'vo-luong-khong-xu' => [],
            'kiem-khi-cuc-y' => [],
        ];
        foreach ($allManga as $mb) {
            foreach (array_keys($mangaBySeries) as $sSlug) {
                if (MangaWorldStore::belongsToSeries($mb['title'], $sSlug)) {
                    $mangaBySeries[$sSlug][] = $mb;
                    break;
                }
            }
        }
        foreach ($mangaBySeries as &$sList) {
            usort($sList, [MangaWorldStore::class, 'compareVolumes']);
        }
        unset($sList);

        $featuredManga12 = [];
        for ($i = 0; $i < 3; $i++) {
            foreach ($mangaBySeries as $sList) {
                if (isset($sList[$i]) && count($featuredManga12) < 12) {
                    $featuredManga12[] = $sList[$i];
                }
            }
        }
        $f4Stats = $countPool($allFigures);
        $f5StnStats = $countPool($pureStationery);
        $f5EduStats = $countCats(['Sách Giáo Khoa']);
        $f5Stats = [
            'skus' => $f5StnStats['skus'] + $f5EduStats['skus'],
            'units' => $f5StnStats['units'] + $f5EduStats['units'],
        ];
        $f6Stats = $countCats(['Sách Ngoại Văn']);
        $cafeMenu = CafeMenuStore::listPublicMenu($db);
        $cafePlaylist = CafeMenuStore::playlistPayload();

        $cafeByGroup = [];
        foreach ($cafeMenu as $cmItem) {
            $cafeByGroup[$cmItem['groupKey']][] = $cmItem;
        }
        $hsBaristaItems = array_slice($cafeByGroup['cafe-nuoc'] ?? [], 0, 3);
        $hsBakeryItems = array_slice($cafeByGroup['banh'] ?? [], 0, 3);
        $hsSmoothieTeaItems = array_values(array_filter([
            $cafeByGroup['tra-sua'][0] ?? null,
            $cafeByGroup['tra-sua'][1] ?? null,
            $cafeByGroup['sinh-to'][0] ?? null,
        ]));

        $floors = [
            [
                'num' => 1,
                'code' => '1F',
                'slug' => 'tang-1-dai-sanh-van-hoc',
                'elevation' => '+0.0m',
                'elevationMeters' => 0.0,
                'area' => '680 m²',
                'kelvin' => '2800K · Sảnh Đá Travertine, Cây Ô-Liu & Tường Sách Vòng Cung 4K',
                'kicker' => 'TẦNG 1 · ĐẠI SẢNH THÔNG TẦNG & VĂN HỌC ĐƯƠNG ĐẠI',
                'title' => 'Đại Sảnh Đá Travertine & Tường Sách Gỗ Sồi Vòng Cung',
                'shortTitle' => 'Đại Sảnh Văn Học',
                'stockNoun' => 'tựa sách',
                'unitNoun' => 'cuốn',
                'subtitle' => 'Bước qua cổng kính khung đồng vào đại sảnh thông tầng cao 7m chuẩn 4K (3840×2160): sàn đá travertine kem phản chiếu nắng tự nhiên, chậu cây ô-liu cổ thụ và bức tường kệ gỗ sồi vòng cung ôm trọn hàng trăm tiểu thuyết kinh điển.',
                'plate' => '/building/plates/floor-1.webp?v=8',
                'categoryUrl' => '/danh-muc/van-hoc',
                'categoryCta' => 'Xem toàn bộ kệ Văn Học',
                'secondaryUrl' => '/hoi-sach-online?fhs_campaign=homepageicon',
                'secondaryCta' => 'Săn Coupon Hội Sách',
                'cutawayTop' => 76,
                'cutawayHeight' => 13,
                'skuCount' => $f1Stats['skus'],
                'stockUnits' => $f1Stats['units'],
                'books' => $pick(['Văn Học'], 0, 8),
                'subShelves' => [],
                'hotspots' => [
                    [
                        'id' => 'hs-1a',
                        'x' => 13.0,
                        'y' => 52.0,
                        'zone' => 'Kệ Gỗ Sồi Cánh Trái',
                        'label' => 'Văn Học Việt Nam Tuyển Chọn',
                        'note' => 'Tác phẩm văn chương Việt Nam in mới trên giấy chống lóa, đóng gói chống sốc 3 lớp.',
                        'books' => $pick(['Văn Học'], 0, 3),
                    ],
                    [
                        'id' => 'hs-1b',
                        'x' => 55.0,
                        'y' => 69.0,
                        'zone' => 'Bàn Trưng Bày Trung Tâm',
                        'label' => 'Tiểu Thuyết Mới & Bán Chạy Nhất Tuần',
                        'note' => 'Bàn gỗ sồi nguyên khối giữa đại sảnh — trưng bày mặt bìa các đầu sách ăn khách nhất.',
                        'books' => $pick(['Văn Học'], 3, 3),
                    ],
                    [
                        'id' => 'hs-1c',
                        'x' => 81.0,
                        'y' => 45.0,
                        'zone' => 'Tường Sách Vòng Cung Phải',
                        'label' => 'Kiệt Tác Văn Học Thế Giới',
                        'note' => 'Các bản dịch chuẩn xác từ những nhà xuất bản uy tín, sẵn kho giao nhanh toàn quốc.',
                        'books' => $pick(['Văn Học'], 6, 3),
                    ],
                ],
            ],
            [
                'num' => 2,
                'code' => '2F',
                'slug' => 'tang-2-kinh-te-ky-nang',
                'elevation' => '+4.5m',
                'elevationMeters' => 4.5,
                'area' => '540 m²',
                'kelvin' => '3000K · Tủ Gỗ Óc Chó, Bàn Đá Travertine & Đèn Đọc Đồng Xước 4K',
                'kicker' => 'TẦNG 2 · PHÒNG ĐỌC THƯ VIỆN KINH TẾ & LÃNH ĐẠO',
                'title' => 'Thư Viện Gỗ Óc Chó & Bàn Đá Travertine — Kinh Tế & Kỹ Năng',
                'shortTitle' => 'Kinh Tế & Kỹ Năng',
                'stockNoun' => 'tựa sách',
                'unitNoun' => 'cuốn',
                'subtitle' => 'Không gian tầng lửng nhìn xuống giếng trời kính 4K sắc nét: dãy tủ gỗ óc chó sẫm hắt sáng ấm, bàn đọc dài bằng đá travertine nguyên khối gắn đèn đồng cổ điển và ghế da thuộc êm ái.',
                'plate' => '/building/plates/floor-2.webp?v=8',
                'categoryUrl' => '/danh-muc/sach-kinh-te',
                'categoryCta' => 'Xem trọn kệ Kinh Tế',
                'secondaryUrl' => '/danh-muc/tam-ly-ky-nang',
                'secondaryCta' => 'Kệ Tâm Lý - Kỹ Năng',
                'cutawayTop' => 63,
                'cutawayHeight' => 12,
                'skuCount' => $f2Stats['skus'],
                'stockUnits' => $f2Stats['units'],
                'books' => $pick(['Sách Kinh Tế', 'Tâm Lý - Kỹ Năng'], 0, 8),
                'subShelves' => [],
                'hotspots' => [
                    [
                        'id' => 'hs-2a',
                        'x' => 18.0,
                        'y' => 47.0,
                        'zone' => 'Tủ Sách Gỗ Óc Chó Trái',
                        'label' => 'Quản Trị, Tài Chính & Đầu Tư Giá Trị',
                        'note' => 'Cẩm nang quản trị doanh nghiệp, kinh tế vĩ mô và tư duy tài chính cá nhân bền vững.',
                        'books' => $pick(['Sách Kinh Tế'], 0, 3),
                    ],
                    [
                        'id' => 'hs-2b',
                        'x' => 50.0,
                        'y' => 66.0,
                        'zone' => 'Bàn Đá Travertine & Đèn Đồng',
                        'label' => 'Tuyển Tập Sách Tư Duy Chiến Lược',
                        'note' => 'Những tựa sách gối đầu giường dành cho nhà quản lý và khởi nghiệp thực chiến.',
                        'books' => $pick(['Sách Kinh Tế', 'Tâm Lý - Kỹ Năng'], 2, 3),
                    ],
                    [
                        'id' => 'hs-2c',
                        'x' => 48.0,
                        'y' => 41.0,
                        'zone' => 'Kệ Sách Cuối Hành Lang',
                        'label' => 'Tâm Lý Học & Phát Triển Bản Thân',
                        'note' => 'Rèn luyện thói quen nguyên tử, tập trung sâu và nghệ thuật giao tiếp thuyết phục.',
                        'books' => $pick(['Tâm Lý - Kỹ Năng'], 0, 3),
                    ],
                ],
            ],
            [
                'num' => 3,
                'code' => '3F',
                'slug' => 'tang-3-khong-gian-manga',
                'elevation' => '+9.0m',
                'elevationMeters' => 9.0,
                'area' => '620 m²',
                'kelvin' => '2900K · Trần Lam Gỗ Nhật Bản Kumiko & Đảo Trưng Bày Manga 4K',
                'kicker' => 'TẦNG 3 · KHÔNG GIAN TRẦN GỖ NHẬT BẢN MANGA & THIẾU NHI',
                'title' => 'Sảnh Trần Gỗ Kumiko Nhật Bản — Manga & Truyện Thiếu Nhi',
                'shortTitle' => 'Không Gian Manga',
                'stockNoun' => 'tựa sách',
                'unitNoun' => 'cuốn',
                'subtitle' => 'Lấy cảm hứng từ các hiệu sách nghệ thuật Tokyo ở chuẩn 4K (3840×2160): trần ô gỗ đan Kumiko với hệ đèn rọi ray, kệ trưng bày lật mặt bìa màu và bàn đảo hai tầng quy tụ trọn bộ Conan, One Piece, Doraemon, Naruto, Dragon Ball & Đại Chiến Titan.',
                'plate' => '/building/plates/floor-3.webp?v=8',
                'categoryUrl' => '/danh-muc/manga-comic',
                'categoryCta' => 'Vào kệ Manga Bản Quyền',
                'secondaryUrl' => '/manga',
                'secondaryCta' => 'Mở Vũ Trụ Manga 4K →',
                'cutawayTop' => 50,
                'cutawayHeight' => 12,
                'skuCount' => $f3Stats['skus'],
                'stockUnits' => $f3Stats['units'],
                'books' => $featuredManga12,
                'subShelves' => [
                    ['id' => 'f3-featured', 'label' => '🎌 Nổi Bật Vũ Trụ Manga (' . count($allManga) . ')', 'books' => $featuredManga12],
                    ['id' => 'f3-conan', 'label' => '🔍 Thám Tử Conan (' . count($mangaBySeries['conan']) . ')', 'books' => $mangaBySeries['conan']],
                    ['id' => 'f3-op', 'label' => '🏴‍☠️ One Piece (' . count($mangaBySeries['one-piece']) . ')', 'books' => $mangaBySeries['one-piece']],
                    ['id' => 'f3-dora', 'label' => '🔔 Doraemon (' . count($mangaBySeries['doraemon']) . ')', 'books' => $mangaBySeries['doraemon']],
                    ['id' => 'f3-db', 'label' => '🐉 7 Viên Ngọc Rồng (' . count($mangaBySeries['dragon-ball']) . ')', 'books' => $mangaBySeries['dragon-ball']],
                    ['id' => 'f3-naruto', 'label' => '🍥 Naruto (' . count($mangaBySeries['naruto']) . ')', 'books' => $mangaBySeries['naruto']],
                    ['id' => 'f3-aot', 'label' => '⚔️ Đại Chiến Titan (' . count($mangaBySeries['shingeki']) . ')', 'books' => $mangaBySeries['shingeki']],
                    ['id' => 'f3-jjk', 'label' => '👁️ Chú Thuật Hồi Chiến (' . count($mangaBySeries['vo-luong-khong-xu']) . ')', 'books' => $mangaBySeries['vo-luong-khong-xu']],
                    ['id' => 'f3-kny', 'label' => '🔥 Thanh Gươm Diệt Quỷ (' . count($mangaBySeries['kiem-khi-cuc-y']) . ')', 'books' => $mangaBySeries['kiem-khi-cuc-y']],
                    ['id' => 'f3-kids', 'label' => '🧸 Sách Thiếu Nhi (' . count($byCat['Sách Thiếu Nhi'] ?? []) . ')', 'books' => $pick(['Sách Thiếu Nhi'], 0, 12)],
                ],
                'hotspots' => [
                    [
                        'id' => 'hs-3a',
                        'x' => 21.0,
                        'y' => 48.0,
                        'zone' => 'Tường Kệ Manga Cánh Trái',
                        'label' => 'Tủ Truyện Shonen Kinh Điển (Conan & One Piece)',
                        'note' => 'Ấn bản chính hãng nguyên màng co NXB Kim Đồng kèm bookmark sưu tầm.',
                        'books' => $pick(['Manga - Comic'], 0, 3),
                    ],
                    [
                        'id' => 'hs-3b',
                        'x' => 50.0,
                        'y' => 67.0,
                        'zone' => 'Đảo Trưng Bày Artbook Giữa',
                        'label' => 'Ấn Bản Đặc Biệt & Tuyển Tập Bán Chạy',
                        'note' => 'Bàn đảo hai tầng giữa sảnh trưng bày mặt bìa các tập mới phát hành và bản bìa rời.',
                        'books' => $pick(['Manga - Comic'], 3, 3),
                    ],
                    [
                        'id' => 'hs-3c',
                        'x' => 84.0,
                        'y' => 50.0,
                        'zone' => 'Dãy Kệ Truyện Cánh Phải',
                        'label' => 'Doraemon, Dragon Ball, Naruto & Sách Thiếu Nhi',
                        'note' => 'Phân khu từng bộ rõ ràng, kết nối trực tiếp sang phòng đọc thử Vũ Trụ Manga 4K.',
                        'books' => $pick(['Manga - Comic', 'Sách Thiếu Nhi'], 4, 3),
                    ],
                ],
            ],
            [
                'num' => 4,
                'code' => '4F',
                'slug' => 'tang-4-khu-ban-mo-hinh',
                'elevation' => '+13.5m',
                'elevationMeters' => 13.5,
                'area' => '580 m²',
                'kelvin' => '2900K · Tủ Kính Khung Đồng Đèn Rọi Museum & Đảo Trưng Bày Mô Hình 4K',
                'kicker' => 'TẦNG 4 · KHU VỰC BÁN MÔ HÌNH ANIME, CONAN & BANDAI GUNDAM CHÍNH HÃNG',
                'title' => 'Phòng Trưng Bày Tủ Kính Khung Đồng — Khu Bán Mô Hình Chính Hãng',
                'shortTitle' => 'Khu Bán Mô Hình',
                'stockNoun' => 'mẫu mô hình',
                'unitNoun' => 'hộp',
                'subtitle' => 'Không gian tủ kính viền đồng xước chuẩn phòng trưng bày Tokyo 4K (3840×2160) với đèn rọi từng khoang: quy tụ đủ 45 mẫu mô hình Bandai Gunpla RG 1/144, PalVerse Thám Tử Conan & Thanh Gươm Diệt Quỷ, Nendoroid, POP UP PARADE, Keeppley Pokemon và xe tỉ lệ Jada Toys.',
                'plate' => '/building/plates/floor-figures.webp?v=8',
                'categoryUrl' => '/mo-hinh',
                'categoryCta' => 'Vào Trọn Kho 45 Mô Hình',
                'secondaryUrl' => '/manga/conan',
                'secondaryCta' => 'Xem Vũ Trụ Conan & Anime →',
                'cutawayTop' => 37,
                'cutawayHeight' => 12,
                'skuCount' => $f4Stats['skus'],
                'stockUnits' => $f4Stats['units'],
                'books' => $pickList($mixedFigures, 0, 8),
                'subShelves' => [
                    ['id' => 'f4-all', 'label' => '🤖 Nổi Bật Tất Cả (' . count($allFigures) . ')', 'books' => $pickList($mixedFigures, 0, 8)],
                    ['id' => 'f4-anime', 'label' => '🔍 Anime · Conan · Diệt Quỷ (' . count($figAnime) . ')', 'books' => $pickList(array_reverse($figAnime), 0, 8)],
                    ['id' => 'f4-gundam', 'label' => '⚔️ Bandai Gundam RG 1/144 (' . count($figGundam) . ')', 'books' => $pickList($figGundam, 0, 8)],
                    ['id' => 'f4-pokemon', 'label' => '⚡ Pokemon & Lắp Ráp (' . count($figBlocks) . ')', 'books' => $pickList($figBlocks, 0, 8)],
                    ['id' => 'f4-cars', 'label' => '🏎️ Xe Mô Hình Jada Toys (' . count($figVehicles) . ')', 'books' => $pickList($figVehicles, 0, 8)],
                ],
                'hotspots' => [
                    [
                        'id' => 'hs-4a',
                        'x' => 16.0,
                        'y' => 48.0,
                        'zone' => 'Tủ Kính Bandai Gundam RG',
                        'label' => 'Mô Hình Lắp Ráp Gunpla Bandai RG 1/144 Chính Hãng',
                        'note' => 'Khung xương cơ khí chi tiết tỉ lệ 1/144 nhập khẩu chính hãng Bandai Nhật Bản, nguyên hộp tem chuẩn.',
                        'books' => $pickList($figGundam, 0, 3),
                    ],
                    [
                        'id' => 'hs-4b',
                        'x' => 60.0,
                        'y' => 63.0,
                        'zone' => 'Đảo Kính Conan, Pokemon & Xe Tỉ Lệ',
                        'label' => 'Mô Hình Conan, Thanh Gươm Diệt Quỷ, Pokemon & Xe Đúc Kim Loại',
                        'note' => 'Đảo kính trung tâm trưng bày bộ PalVerse Thám Tử Conan, Kimetsu no Yaiba, Bonsai Pikachu và siêu xe GT-R R34.',
                        'books' => array_values(array_filter([
                            $figAnime[count($figAnime) - 1] ?? null,
                            $figBlocks[1] ?? ($figBlocks[0] ?? null),
                            $figVehicles[2] ?? ($figVehicles[0] ?? null),
                        ])),
                    ],
                    [
                        'id' => 'hs-4c',
                        'x' => 79.5,
                        'y' => 47.0,
                        'zone' => 'Tủ Kính Nendoroid & Anime',
                        'label' => 'Tượng Sưu Tầm Good Smile Company (Spy×Family, Hunter×Hunter, Blue Lock)',
                        'note' => 'Tủ gỗ óc chó cánh kính hắt sáng trưng bày trọn bộ hộp Nendoroid, POP UP PARADE và PalVerse Blind Box.',
                        'books' => $pickList($figAnime, 0, 3),
                    ],
                ],
            ],
            [
                'num' => 5,
                'code' => '5F',
                'slug' => 'tang-5-khu-dung-cu-hoc-tap',
                'elevation' => '+18.0m',
                'elevationMeters' => 18.0,
                'area' => '600 m²',
                'kelvin' => '3800K · Bảng Gỗ Pegboard Bút Thước, Bàn Thử Bút & Kệ Vở Học Sinh 4K',
                'kicker' => 'TẦNG 5 · KHU VỰC BÁN DỤNG CỤ HỌC TẬP, VĂN PHÒNG PHẨM & SÁCH GIÁO KHOA',
                'title' => 'Khu Bán Dụng Cụ Học Tập — Bảng Pegboard Bút Viết, Họa Cụ & Sổ Vở',
                'shortTitle' => 'Dụng Cụ Học Tập',
                'stockNoun' => 'mã học cụ & SGK',
                'unitNoun' => 'sản phẩm',
                'subtitle' => 'Thiết kế chuẩn hiệu sách học đường hiện đại 4K (3840×2160): tường gỗ đục lỗ Pegboard treo thước thép, compa, kéo, bút dạ quang Pastel, hộp chì màu Faber-Castell 24 màu, khay nghiêng chia ô bút Thiên Long - Pilot - Pentel, bàn thử bút và kệ sổ Klong - vở Campus.',
                'plate' => '/building/plates/floor-stationery.webp?v=8',
                'categoryUrl' => '/danh-muc/van-phong-pham',
                'categoryCta' => 'Vào Khu Dụng Cụ Học Tập',
                'secondaryUrl' => '/danh-muc/sach-giao-khoa',
                'secondaryCta' => 'Xem Kệ Sách Giáo Khoa →',
                'cutawayTop' => 24,
                'cutawayHeight' => 12,
                'skuCount' => $f5Stats['skus'],
                'stockUnits' => $f5Stats['units'],
                'books' => $pickList($mixedStationery, 0, 8),
                'subShelves' => [
                    ['id' => 'f5-all', 'label' => '✏️ Nổi Bật Học Cụ (' . count($pureStationery) . ')', 'books' => $pickList($mixedStationery, 0, 8)],
                    ['id' => 'f5-pens', 'label' => '🖊️ Bút Bi · Bút Gel · Bút Máy (' . count($stnPens) . ')', 'books' => $pickList($stnPens, 0, 8)],
                    ['id' => 'f5-colors', 'label' => '🎨 Dạ Quang · Chì Màu · Thước Compa (' . count($stnColors) . ')', 'books' => $pickList($stnColors, 0, 8)],
                    ['id' => 'f5-notebooks', 'label' => '📓 Sổ Klong · Tập Vở Campus (' . count($stnNotebooks) . ')', 'books' => $pickList($stnNotebooks, 0, 8)],
                    ['id' => 'f5-textbooks', 'label' => '🏫 Sách Giáo Khoa Chuẩn (' . $f5EduStats['skus'] . ')', 'books' => $pick(['Sách Giáo Khoa'], 0, 8)],
                ],
                'hotspots' => [
                    [
                        'id' => 'hs-5a',
                        'x' => 19.0,
                        'y' => 47.0,
                        'zone' => 'Bảng Pegboard Bút, Thước & Chì Màu',
                        'label' => 'Bút Dạ Quang Stabilo, Chì Màu Faber-Castell & Bút Bi Thiên Long',
                        'note' => 'Tường gỗ đục lỗ Pegboard và khay nghiêng chia ô phân loại theo dải màu, có nhãn giá tiếng Việt rõ ràng.',
                        'books' => array_values(array_filter([
                            $stnColors[0] ?? null,
                            $stnColors[4] ?? ($stnColors[1] ?? null),
                            $stnPens[1] ?? ($stnPens[0] ?? null),
                        ])),
                    ],
                    [
                        'id' => 'hs-5b',
                        'x' => 52.0,
                        'y' => 73.0,
                        'zone' => 'Bàn Gỗ Sồi Thử Bút & Sổ Dot-Grid',
                        'label' => 'Góc Thử Ngòi Bút Gel Pilot Frixion, Lamy Safari & Pentel Energel',
                        'note' => 'Bàn thấp ở tiền cảnh bày sẵn sổ giấy 100gsm chống lem để thử trực tiếp độ êm của từng dòng ngòi 0.38–0.7mm.',
                        'books' => $pickList($stnPens, 2, 3),
                    ],
                    [
                        'id' => 'hs-5c',
                        'x' => 80.5,
                        'y' => 49.0,
                        'zone' => 'Kệ Sổ Klong & Vở Campus',
                        'label' => 'Sổ Lò Xo B5/A5 Klong, Lốc Tập Học Sinh Campus & Sách Giáo Khoa',
                        'note' => 'Kệ gỗ sồi bên phải xếp gọn sổ lò xo kép chống nước, tập kẻ ngang, giấy ghi chú, máy tính bỏ túi và balô.',
                        'books' => $pickList($stnNotebooks, 0, 3),
                    ],
                ],
            ],
            [
                'num' => 6,
                'code' => '6F',
                'slug' => 'tang-6-vuon-kinh-cafe-sach',
                'elevation' => '+22.5m',
                'elevationMeters' => 22.5,
                'area' => '520 m²',
                'kelvin' => '2600K · Nhà Kính Hoàng Hôn Sân Thượng & Quầy Đá Travertine Barista 4K',
                'kicker' => 'TẦNG 6 · VƯỜN KÍNH HOÀNG HÔN, NGOẠI VĂN & CÀ PHÊ SÁCH',
                'title' => 'Nhà Kính Hoàng Hôn Sân Thượng — Ngoại Văn & Barista Sách',
                'shortTitle' => 'Vườn Kính & Café Sách',
                'stockNoun' => 'tựa sách',
                'unitNoun' => 'cuốn',
                'subtitle' => 'Điểm cao nhất +22.5m của tòa nhà ở chuẩn 4K (3840×2160): kết cấu vì kèo gỗ sồi và mái kính phóng tầm mắt ra đường chân trời hoàng hôn, kệ sách Ngoại văn thấp dọc vách kính cùng quầy cà phê đá travertine thơm nồng.',
                'plate' => '/building/plates/floor-5.webp?v=8',
                'categoryUrl' => '/danh-muc/sach-ngoai-van',
                'categoryCta' => 'Xem kệ Sách Ngoại Văn',
                'secondaryUrl' => '/cafe',
                'secondaryCta' => '☕ Mở Danh Mục Café & Bánh Ngọt →',
                'cutawayTop' => 10,
                'cutawayHeight' => 13,
                'skuCount' => $f6Stats['skus'],
                'stockUnits' => $f6Stats['units'],
                'books' => $pick(['Sách Ngoại Văn', 'Văn Học'], 0, 8),
                'subShelves' => [],
                'scenes' => [
                    [
                        'key' => 'floor-6',
                        'hotspotId' => 'hs-6a',
                        'badge' => 'GÓC 1 · TOÀN CẢNH 4K',
                        'title' => 'Toàn Cảnh Vườn Kính & Kệ Sách',
                        'plate' => '/building/plates/floor-5.webp?v=8',
                    ],
                    [
                        'key' => 'floor-6-pastry',
                        'hotspotId' => 'hs-6d',
                        'badge' => 'HOTSPOT 4 · 4K',
                        'title' => 'Quầy Bánh Ngọt Tủ Kính',
                        'plate' => '/building/plates/floor-6-pastry.webp?v=1',
                    ],
                    [
                        'key' => 'floor-6-smoothie',
                        'hotspotId' => 'hs-6e',
                        'badge' => 'HOTSPOT 5 · 4K',
                        'title' => 'Quầy Sinh Tố & Trà Sữa',
                        'plate' => '/building/plates/floor-6-smoothie.webp?v=1',
                    ],
                    [
                        'key' => 'floor-6-piano',
                        'hotspotId' => 'hs-6f',
                        'badge' => 'HOTSPOT 6 · 4K',
                        'title' => 'Góc Đại Dương Cầm Hoàng Hôn',
                        'plate' => '/building/plates/floor-6-piano.webp?v=1',
                    ],
                ],
                'hotspots' => [
                    [
                        'id' => 'hs-6a',
                        'x' => 17.5,
                        'y' => 70.0,
                        'kind' => 'books',
                        'scenePlate' => '/building/plates/floor-5.webp?v=8',
                        'sceneTitle' => 'Vườn Kính & Café Sách',
                        'galleryKey' => 'floor-6',
                        'zone' => 'Kệ Sách Khung Kính Hoàng Hôn',
                        'label' => 'Ấn Bản Ngoại Văn Nguyên Gốc (English Editions)',
                        'note' => 'Tiểu thuyết và sách kinh doanh tiếng Anh nhập khẩu dành cho độc giả song ngữ.',
                        'books' => $pick(['Sách Ngoại Văn'], 0, 3),
                    ],
                    [
                        'id' => 'hs-6b',
                        'x' => 45.0,
                        'y' => 84.0,
                        'kind' => 'books',
                        'scenePlate' => '/building/plates/floor-5.webp?v=8',
                        'sceneTitle' => 'Vườn Kính & Café Sách',
                        'galleryKey' => 'floor-6',
                        'zone' => 'Bàn Gỗ Sồi & Đèn Đồng Đọc Sách',
                        'label' => 'Góc Đọc Chậm & Thưởng Thức Latte Tầng Thượng',
                        'note' => 'Những tựa sách giàu chiều sâu lý tưởng để đọc chậm dưới ánh hoàng hôn sân thượng.',
                        'books' => $pick(['Sách Ngoại Văn', 'Văn Học'], 2, 3),
                    ],
                    [
                        'id' => 'hs-6c',
                        'x' => 81.0,
                        'y' => 34.0,
                        'kind' => 'cafe',
                        'cafeFilter' => 'cafe-nuoc',
                        'scenePlate' => '/building/plates/floor-5.webp?v=8',
                        'sceneTitle' => 'Quầy Đá Travertine Barista',
                        'galleryKey' => 'floor-6',
                        'zone' => 'Quầy Đá Travertine Barista',
                        'label' => 'Cà Phê Muối Biển, Bạc Xỉu Dừa Nướng & Cold Brew 18h',
                        'note' => 'Hạt Arabica Cầu Đất rang mộc chiết xuất tại chỗ — bấm Chọn món để tùy chỉnh Size, Đường, Đá & Topping.',
                        'cafeItems' => $hsBaristaItems,
                        'books' => $pick(['Sách Kinh Tế', 'Tâm Lý - Kỹ Năng'], 1, 2),
                    ],
                    [
                        'id' => 'hs-6d',
                        'x' => 73.5,
                        'y' => 74.0,
                        'kind' => 'cafe',
                        'cafeFilter' => 'banh',
                        'scenePlate' => '/building/plates/floor-6-pastry.webp?v=1',
                        'sceneTitle' => 'Quầy Bánh Ngọt Tủ Kính Hoàng Hôn',
                        'galleryKey' => 'floor-6-pastry',
                        'zone' => 'Quầy Bánh Ngọt',
                        'label' => 'Tủ Kính Bánh Tiramisu, Red Velvet, Cheesecake & Croissant',
                        'note' => 'Bánh tươi nướng mới mỗi sáng trong tủ kính ấm dưới đèn thả thủy tinh hổ phách — dùng tại tầng 6 hoặc mang đi.',
                        'cafeItems' => $hsBakeryItems,
                        'books' => [],
                    ],
                    [
                        'id' => 'hs-6e',
                        'x' => 61.5,
                        'y' => 52.0,
                        'kind' => 'cafe',
                        'cafeFilter' => 'tra-sua',
                        'scenePlate' => '/building/plates/floor-6-smoothie.webp?v=1',
                        'sceneTitle' => 'Quầy Pha Chế Sinh Tố & Trà Sữa',
                        'galleryKey' => 'floor-6-smoothie',
                        'zone' => 'Quầy Pha Chế Sinh Tố & Trà Sữa',
                        'label' => 'Trà Sữa Uji Matcha, Ô Long Hoàng Kim & Sinh Tố Trái Cây Tươi',
                        'note' => 'Barista xay sinh tố xoài, dâu, bơ tươi và ủ trà sữa trân châu ngay trên quầy đá travertine ấm đèn.',
                        'cafeItems' => $hsSmoothieTeaItems,
                        'books' => [],
                    ],
                    [
                        'id' => 'hs-6f',
                        'x' => 38.5,
                        'y' => 58.0,
                        'kind' => 'books',
                        'scenePlate' => '/building/plates/floor-6-piano.webp?v=1',
                        'sceneTitle' => 'Góc Đại Dương Cầm Hoàng Hôn',
                        'galleryKey' => 'floor-6-piano',
                        'zone' => 'Góc Đại Dương Cầm Hoàng Hôn',
                        'label' => 'Không Gian Đọc Sách Cạnh Đại Dương Cầm & Vách Kính Hoàng Hôn',
                        'note' => 'Góc ngồi tĩnh lặng cạnh cây đại dương cầm đen nhìn ra đường chân trời chiều tà +22.5m.',
                        'books' => $pick(['Văn Học', 'Sách Ngoại Văn'], 0, 3),
                    ],
                ],
            ],
        ];

        $cafePairings = [
            [
                'id' => 'espresso-strategy',
                'drink' => '☕ Double Espresso Arabica Cầu Đất',
                'mood' => 'Tỉnh táo sáng sớm · Tư duy chiến lược & tài chính',
                'aroma' => 'Hương sô-cô-la đắng dịu, hậu vị caramel ấm — hợp nhất với sách quản trị và đầu tư thực chiến.',
                'books' => $pick(['Sách Kinh Tế'], 0, 2),
            ],
            [
                'id' => 'latte-literature',
                'drink' => '🥛 Oatmilk Vanilla Latte Hoàng Hôn',
                'mood' => 'Chiều buông thư thái · Tiểu thuyết & tản văn sâu lắng',
                'aroma' => 'Bọt sữa yến mạch mịn như nhung dưới nắng chiều 2500K — đồng hành hoàn hảo cùng văn chương kinh điển.',
                'books' => $pick(['Văn Học'], 1, 2),
            ],
            [
                'id' => 'coldbrew-english',
                'drink' => '🍊 Cold Brew Cam Vàng & Quế Hồi',
                'mood' => 'Sáng tạo đa ngôn ngữ · Đọc nguyên bản tiếng Anh',
                'aroma' => 'Vị thanh mát ủ lạnh 18 giờ kích thích khả năng tập trung sâu khi đọc ấn bản Ngoại văn.',
                'books' => $pick(['Sách Ngoại Văn'], 0, 2),
            ],
            [
                'id' => 'matcha-manga',
                'drink' => '🍵 Uji Matcha Kem Muối Biển',
                'mood' => 'Cuối tuần sảng khoái · Phiêu lưu Manga & sưu tầm Mô hình',
                'aroma' => 'Trà xanh Uji Nhật Bản tươi mát gợi mở tinh thần khám phá thế giới Manga và sưu tầm mô hình.',
                'books' => $pick(['Manga - Comic', 'Mô Hình - Đồ Chơi'], 0, 2),
            ],
        ];

        return [
            'buildingPayload' => [
                'csrf' => $csrf,
                'cartCount' => $cartCount,
                'totalSkus' => $totalActiveSkus,
                'totalUnits' => $totalPhysicalUnits,
                'figureCount' => $f4Stats['skus'],
                'stationeryCount' => $f5StnStats['skus'],
                'maxElevationMeters' => 22.5,
                'facadePlate' => '/building/plates/facade.webp?v=8',
                'facadeRoiPlate' => '/building/plates/facade-roi.webp?v=8',
                'cutawayPlate' => '/building/plates/cutaway.webp?v=8',
                'floors' => $floors,
                'cafePairings' => $cafePairings,
                'cafeMenu' => $cafeMenu,
                'cafeCredits' => CafeMenuImageCurator::publicAttributions($cafeMenu),
                'cafeGroups' => CafeMenuStore::GROUPS,
                'cafePlaylist' => $cafePlaylist,
                'floor6Books' => $pick(['Sách Ngoại Văn', 'Văn Học'], 0, 6),
            ],
        ];
    }

    /**
     * Dữ liệu trang Danh mục riêng /cafe (Thực đơn Café, Trà Sữa & Bánh Ngọt).
     *
     * @return array<string,mixed>
     */
    public static function buildCafeCategory(Database $db, int $cartCount, string $csrf, string $initialGroup = 'all'): array
    {
        require_once __DIR__ . '/CafeMenuStore.php';
        require_once __DIR__ . '/CafeMenuImageCurator.php';

        $cafeMenu = CafeMenuStore::listPublicMenu($db);
        $cafePlaylist = CafeMenuStore::playlistPayload();
        $groups = CafeMenuStore::GROUPS;
        if ($initialGroup !== 'all' && !isset($groups[$initialGroup])) {
            $initialGroup = 'all';
        }

        $bookRows = $db->run(
            "SELECT id, title, price, stock, cover_path, catalog
             FROM books
             WHERE active = 1 AND stock > 0 AND NOT id LIKE 'cafe-%'
             ORDER BY sold_count DESC, id ASC
             LIMIT 30"
        )->fetchAll();

        $floor6Books = [];
        foreach ($bookRows as $r) {
            $meta = json_decode((string) ($r['catalog'] ?? '{}'), true);
            $catName = is_array($meta) ? (string) ($meta['categoryName'] ?? '') : '';
            if (!in_array($catName, ['Sách Ngoại Văn', 'Văn Học', 'Tâm Lý - Kỹ Năng'], true)) {
                continue;
            }
            $floor6Books[] = [
                'id' => (string) $r['id'],
                'title' => (string) $r['title'],
                'author' => is_array($meta) ? (string) ($meta['author'] ?? 'Ấn bản tuyển chọn') : 'Ấn bản tuyển chọn',
                'publisher' => is_array($meta) ? (string) ($meta['publisher'] ?? 'NXB Chính Hãng') : 'NXB Chính Hãng',
                'price' => (int) $r['price'],
                'originalPrice' => is_array($meta) ? (int) ($meta['originalPrice'] ?? $r['price']) : (int) $r['price'],
                'stock' => (int) $r['stock'],
                'cover' => (string) ($r['cover_path'] ?: '/cover-placeholder.svg'),
                'categoryName' => $catName,
                'url' => '/books/' . rawurlencode((string) $r['id']),
            ];
            if (count($floor6Books) >= 8) {
                break;
            }
        }

        return [
            'initialGroup' => $initialGroup,
            'buildingPayload' => [
                'csrf' => $csrf,
                'cartCount' => $cartCount,
                'initialGroup' => $initialGroup,
                'cafeMenu' => $cafeMenu,
                'cafeCredits' => CafeMenuImageCurator::publicAttributions($cafeMenu),
                'cafeGroups' => $groups,
                'cafePlaylist' => $cafePlaylist,
                'floor6Books' => $floor6Books,
            ],
        ];
    }
}
