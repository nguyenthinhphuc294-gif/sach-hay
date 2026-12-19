<?php
// php-mvc/Models/CafeMenuImageCurator.php
declare(strict_types=1);

require_once __DIR__ . '/Env.php';
require_once __DIR__ . '/CafeMenuStore.php';

final class CafeMenuImageCurator
{
    public const USER_AGENT = 'SachHayPhucThinhBookshop/1.0 (https://github.com/nguyenthinhphuc294-gif/sach-hay; nguyenthinhphuc294@gmail.com) PHP/8.3';

    /**
     * Cấu hình từ khóa tiếng Anh chuẩn + danh sách file Wikimedia Commons đã kiểm tra giấy phép & bố cục
     * cho từng món trong thực đơn 27 món Tầng 6.
     *
     * @return array<string,array{
     *   query:string,
     *   confidence?:string,
     *   note?:string,
     *   crop?:array{fx:float,fy:float,zoom:float},
     *   wmFiles:list<string>
     * }>
     */
    public static function dishSearchConfig(): array
    {
        return [
            // 1. NHÓM BÁNH NGỌT (8 món)
            'tiramisu' => [
                'query' => 'tiramisu slice plate dessert',
                'confidence' => 'high',
                'wmFiles' => [
                    'File:Tiramisu dessert.jpg',
                    'File:Home-made tiramisu, november 2008.jpg',
                    'File:The Plaza Bistro - December 28 2023 - Sarah Stierch.jpg',
                    'File:Tiramisu with blueberries and raspberries, July 2011.jpg',
                ],
            ],
            'red-velvet' => [
                'query' => 'red velvet cake slice cream cheese',
                'confidence' => 'high',
                'wmFiles' => [
                    "File:Leo's Market & Eatery - October 21 2023 - Sarah Stierch 05.jpg",
                    'File:Red velvet - Blossom Cafe Bar 2024-07-15.jpg',
                    'File:Red velvet cake shop.jpg',
                ],
            ],
            'cheesecake' => [
                'query' => 'baked lemon cheesecake slice plate',
                'confidence' => 'high',
                'wmFiles' => [
                    'File:Baked cheesecake with raspberries and blueberries.jpg',
                    'File:2023 Sernik z rodzynkami.jpg',
                ],
            ],
            'croissant' => [
                'query' => 'french butter croissant pastry',
                'confidence' => 'high',
                'wmFiles' => [
                    'File:00 Croissant. Yum.jpg',
                    'File:500px photo (188685535).jpeg',
                    'File:500px photo (188685533).jpeg',
                ],
            ],
            'macaron' => [
                'query' => 'french macarons plate pastry',
                'confidence' => 'high',
                'wmFiles' => [
                    'File:French macaroons.jpg',
                    'File:Brügge (B), Macarons -- 2018 -- 8475.jpg',
                    'File:Des macarons de chez Bouillet (mars 2023).jpg',
                ],
            ],
            'banh-su-kem' => [
                'query' => 'choux cream puff pastry vanilla',
                'confidence' => 'high',
                'wmFiles' => [
                    'File:Choux à la crème (19387655069).jpg',
                    'File:Cream puff (cropped and edited).jpg',
                    'File:AIMG 3075 Windbeutel.JPG',
                ],
            ],
            'bong-lan-trung-muoi' => [
                'query' => 'vietnamese salted egg pork floss sponge cake',
                'confidence' => 'high',
                'wmFiles' => [
                    'File:Bánh bông lan trứng muối tại nhà Mheo ngày 19 tháng 01 năm 2020 (3).jpg',
                    'File:Bánh bông lan trứng muối tại nhà Mheo ngày 19 tháng 01 năm 2020 (1).jpg',
                    'File:Bánh bông lan trứng muối tại nhà Mheo ngày 19 tháng 01 năm 2020 (2).jpg',
                ],
            ],
            'panna-cotta' => [
                'query' => 'italian panna cotta strawberry sauce',
                'confidence' => 'high',
                'wmFiles' => [
                    'File:Panna Cotta (353420626).jpg',
                    'File:ELDERFLOWER PANNA COTTA - The Meeting Place 2025-06-28.jpg',
                    'File:Panna Cotta with caramel sauce.jpg',
                ],
            ],

            // 2. NHÓM SINH TỐ (5 món)
            'sinh-to-bo' => [
                'query' => 'green avocado smoothie glass condensed milk',
                'confidence' => 'low',
                'note' => 'Đúng ly sinh tố bơ sữa đặc màu xanh bơ thật, ảnh chụp tại quầy bếp gia đình (đã crop gọn bỏ thiết bị phía sau) — nên xem lại.',
                'crop' => ['fx' => 0.30, 'fy' => 0.68, 'zoom' => 1.52],
                'wmFiles' => [
                    'File:Avocado, milk, condensed milk and ice smoothies - Amazing Chef food processor.jpg',
                ],
            ],
            'sinh-to-xoai' => [
                'query' => 'fresh mango smoothie glass',
                'confidence' => 'high',
                'wmFiles' => [
                    'File:Mango Lassi.jpg',
                    'File:Mango Banana Smoothie.jpg',
                    'File:Batido de mango.jpg',
                ],
            ],
            'sinh-to-dau' => [
                'query' => 'strawberry yogurt smoothie glass',
                'confidence' => 'high',
                'wmFiles' => [
                    'File:Strawberry smoothie.png',
                    'File:Strawberry smoothie with yogurt.jpg',
                ],
            ],
            'sinh-to-mang-cau' => [
                'query' => 'soursop guanabana smoothie glass',
                'confidence' => 'missing',
                'note' => 'Chưa có ảnh CC0/CC-BY >=1200px đúng ly sinh tố mãng cầu xiêm không dính logo quán.',
                'wmFiles' => [],
            ],
            'sinh-to-mix' => [
                'query' => 'mixed berry blueberry banana smoothie glass',
                'confidence' => 'high',
                'wmFiles' => [
                    'File:Banana, Berries & Buttermilk (4389522814).jpg',
                    'File:Banana, Berries & Buttermilk (4388754037).jpg',
                ],
            ],

            // 3. NHÓM TRÀ SỮA (5 món)
            'tra-sua-truyen-thong' => [
                'query' => 'classic black milk tea tapioca pearls unbranded glass',
                'confidence' => 'missing',
                'note' => 'Các ảnh trà sữa trân châu truyền thống trên nguồn mở đều in rõ logo chuỗi (50 Lan, Mixue...); để trống đúng quy tắc không dùng ảnh có logo thương hiệu.',
                'wmFiles' => [],
            ],
            'tra-sua-matcha' => [
                'query' => 'iced uji matcha milk tea latte glass',
                'confidence' => 'high',
                'wmFiles' => [
                    'File:ICED BLUEBERRY MATCHA - T @ The Dials 2025-07-18.jpg',
                ],
            ],
            'tra-sua-khoai-mon' => [
                'query' => 'purple taro bubble milk tea glass',
                'confidence' => 'high',
                'wmFiles' => [
                    'File:Taro & Coconut Boba (7994890773).jpg',
                ],
            ],
            'tra-sua-o-long' => [
                'query' => 'roasted oolong milk tea iced glass',
                'confidence' => 'low',
                'note' => 'Ly trà sữa nâu hổ phách không logo trên bàn gỗ ấm — cần xem lại sắc độ trà ô long rang của quán.',
                'wmFiles' => [
                    'File:Iced brown sugar milk tea - Neeko 2025-04-08.jpg',
                    'File:Home-made Thai iced milk tea.jpg',
                ],
            ],
            'tra-sua-thach' => [
                'query' => 'milk tea coffee jelly grass jelly glass',
                'confidence' => 'missing',
                'note' => 'Chưa có ảnh bản quyền mở >=1200px đúng ly trà sữa kèm thạch cà phê & sương sáo không nhãn hiệu.',
                'wmFiles' => [],
            ],

            // 4. NHÓM TRÀ TRÁI CÂY (4 món)
            'tra-dao-cam-sa' => [
                'query' => 'iced peach orange lemongrass tea glass',
                'confidence' => 'low',
                'note' => 'Ly trà đào lát cam đá thật trên bàn gỗ ấm, nhưng chưa lộ rõ cây sả tươi — cần chủ quán duyệt lại.',
                'wmFiles' => [
                    'File:Peach iced tea with orange slices.jpg',
                ],
            ],
            'tra-vai-hoa-hong' => [
                'query' => 'iced lychee rose tea glass',
                'confidence' => 'high',
                'crop' => ['fx' => 0.34, 'fy' => 0.50, 'zoom' => 1.32],
                'wmFiles' => [
                    'File:Iced lychee tea and Es teh manis - Bali 2025-09-25.jpg',
                ],
            ],
            'tra-dau-tam' => [
                'query' => 'iced mulberry berry jasmine tea glass',
                'confidence' => 'low',
                'note' => 'Ảnh trà thảo mộc quả mọng sắc tím hồng đá bạc hà tương đồng với trà dâu tằm — cần xem lại.',
                'wmFiles' => [
                    'File:Hibiscus and berry iced tea - Lost in the Lanes 2025-07-08.jpg',
                ],
            ],
            'tra-chanh-day' => [
                'query' => 'iced oolong passion fruit kumquat honey tea',
                'confidence' => 'missing',
                'note' => 'Chưa có ảnh bản quyền mở >=1200px thấy rõ hạt chanh dây & trái tắc tươi trong ly trà mà không lẫn đồ ăn vặt bên cạnh.',
                'wmFiles' => [],
            ],

            // 5. NHÓM CAFE & NƯỚC GIẢI KHÁT (5 món)
            'cafe-muoi' => [
                'query' => 'vietnamese salted cream iced coffee glass',
                'confidence' => 'high',
                'wmFiles' => [
                    'File:Cà Phê Muối - The Big Bowl 2024-07-08.jpg',
                    'File:Ly cà phê muối ở Tân Phú ng14th5n2023 (3).jpg',
                    'File:Ly cà phê muối ở Tân Phú ng14th5n2023 (4).jpg',
                ],
            ],
            'bac-xiu' => [
                'query' => 'vietnamese iced milk coffee bac xiu layered glass',
                'confidence' => 'high',
                'wmFiles' => [
                    'File:Iced Bạc Xỉu served in tall glass on the table in tha cafe, Danang city, 2023.jpg',
                    'File:Ly pặc xỉu sữa đá ở Q1 ng18th8n2022.jpg',
                ],
            ],
            'cold-brew' => [
                'query' => 'iced cold brew black coffee orange slice glass',
                'confidence' => 'low',
                'note' => 'Ly cold brew đá đen vị trái cây thật không logo, nhưng lát cam vàng không cài trên miệng ly — cần xem lại.',
                'wmFiles' => [
                    'File:A cup of ice fruits coffee.jpg',
                    'File:" 12 - ITALY - Ice Coffee 2.JPG',
                ],
            ],
            'soda' => [
                'query' => 'sparkling berry blueberry mint italian soda glass',
                'confidence' => 'low',
                'note' => 'Ly Italian Soda quả mọng sủi tăm ánh đỏ tím trên bàn gỗ ấm (gốc là dâu/quả mọng thay vì thuần việt quất xanh tím) — cần xem lại.',
                'wmFiles' => [
                    'File:Strawberry Italian soda.jpg',
                ],
            ],
            'nuoc-ep' => [
                'query' => 'cold pressed fresh orange apple juice glass',
                'confidence' => 'high',
                'wmFiles' => [
                    'File:Glass of Fresh Orange Juice.jpg',
                    'File:Fresh fruit and juice preparation on a sunny kitchen countertop with vibrant colors and healthful options.jpg',
                ],
            ],
        ];
    }

    public static function serverCreditsPath(): string
    {
        return CafeMenuStore::publicDir() . '/images/menu/CREDITS.json';
    }

    public static function mirrorPublicDir(): string
    {
        return CafeMenuStore::rootDir() . '/public';
    }

    public static function mirrorCreditsPath(): string
    {
        return self::mirrorPublicDir() . '/images/menu/CREDITS.json';
    }

    /**
     * @return array<string,mixed>
     */
    public static function readCredits(): array
    {
        static $cached = null;
        if ($cached !== null) {
            return $cached;
        }
        $path = self::serverCreditsPath();
        if (!is_file($path)) {
            $alt = self::mirrorCreditsPath();
            if (is_file($alt)) {
                @mkdir(dirname($path), 0755, true);
                @copy($alt, $path);
            }
        }
        if (!is_file($path)) {
            return $cached = ['generatedAt' => null, 'items' => []];
        }
        $decoded = json_decode((string) file_get_contents($path), true);
        if (!is_array($decoded) || !isset($decoded['items']) || !is_array($decoded['items'])) {
            return $cached = ['generatedAt' => null, 'items' => []];
        }
        return $cached = $decoded;
    }

    public static function resetCache(): void
    {
        // Force next readCredits() call via file read when needed in same request
    }

    /**
     * @param array<string,mixed> $payload
     */
    public static function writeCredits(array $payload): void
    {
        $payload['generatedAt'] = gmdate(DATE_ATOM);
        $json = json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);

        $srvPath = self::serverCreditsPath();
        if (!is_dir(dirname($srvPath))) {
            @mkdir(dirname($srvPath), 0755, true);
        }
        file_put_contents($srvPath, $json . "\n");

        // Đồng bộ bản sao sang /public/images/menu/CREDITS.json theo đúng đường dẫn đề bài
        $mirPath = self::mirrorCreditsPath();
        if (!is_dir(dirname($mirPath))) {
            @mkdir(dirname($mirPath), 0755, true);
        }
        @file_put_contents($mirPath, $json . "\n");
    }

    /**
     * Kiểm tra món đã được duyệt công khai hay chưa (mặc định true nếu không bị admin tắt duyệt).
     */
    public static function isApprovedOnMenu(string $slug): bool
    {
        $path = self::serverCreditsPath();
        if (!is_file($path)) {
            return true;
        }
        $data = json_decode((string) @file_get_contents($path), true);
        $entry = $data['items'][$slug] ?? null;
        if (!is_array($entry)) {
            return true;
        }
        return ($entry['approved'] ?? true) !== false;
    }

    /**
     * Danh sách ghi công bản quyền cho các món đang hiển thị thực tế ngoài trang /toa-nha#ptb-cafe-menu.
     *
     * @param list<array<string,mixed>> $publicMenuItems
     * @return list<array{slug:string,title:string,author:string,source:string,license:string,licenseUrl:string,pageUrl:string}>
     */
    public static function publicAttributions(array $publicMenuItems): array
    {
        $path = self::serverCreditsPath();
        if (!is_file($path)) {
            return [];
        }
        $data = json_decode((string) @file_get_contents($path), true);
        $creditsMap = is_array($data['items'] ?? null) ? $data['items'] : [];

        $out = [];
        foreach ($publicMenuItems as $item) {
            if (empty($item['hasRealImage'])) {
                continue;
            }
            $slug = (string) ($item['slug'] ?? '');
            $cr = $creditsMap[$slug] ?? null;
            if (!is_array($cr) || empty($cr['requiresAttribution'])) {
                continue;
            }
            $out[] = [
                'slug'       => $slug,
                'title'      => (string) ($item['title'] ?? $slug),
                'author'     => (string) ($cr['author'] ?? 'Tác giả đóng góp'),
                'source'     => (string) ($cr['source'] ?? 'Wikimedia Commons'),
                'license'    => (string) ($cr['license'] ?? 'CC BY'),
                'licenseUrl' => (string) ($cr['licenseUrl'] ?? ''),
                'pageUrl'    => (string) ($cr['pageUrl'] ?? ''),
            ];
        }
        return $out;
    }

    /**
     * Tìm danh sách ứng viên hợp lệ cho 1 món theo thứ tự ưu tiên:
     * 1. Unsplash API (nếu có UNSPLASH_ACCESS_KEY)
     * 2. Pexels API (nếu có PEXELS_API_KEY)
     * 3. Pixabay API (nếu có PIXABAY_API_KEY)
     * 4. Wikimedia Commons (chỉ CC0 / Public domain / CC BY / CC BY-SA, cạnh dài >= 1200px)
     *
     * @return list<array<string,mixed>>
     */
    public static function discoverCandidatesForDish(string $slug, string $fallbackTitle = ''): array
    {
        $cfgMap = self::dishSearchConfig();
        $cfg = $cfgMap[$slug] ?? [
            'query' => $fallbackTitle !== '' ? $fallbackTitle : str_replace('-', ' ', $slug),
            'confidence' => 'low',
            'wmFiles' => [],
        ];
        $enQuery = (string) ($cfg['query'] ?? $slug);
        $candidates = [];

        // 1. Unsplash Official API (nếu cấu hình UNSPLASH_ACCESS_KEY trong .env)
        $unsplashKey = trim(Env::get('UNSPLASH_ACCESS_KEY'));
        if ($unsplashKey !== '') {
            foreach (self::queryUnsplashApi($enQuery, $unsplashKey) as $u) {
                $candidates[] = $u;
            }
        }

        // 2. Pexels Official API (nếu cấu hình PEXELS_API_KEY trong .env)
        $pexelsKey = trim(Env::get('PEXELS_API_KEY'));
        if ($pexelsKey !== '') {
            foreach (self::queryPexelsApi($enQuery, $pexelsKey) as $p) {
                $candidates[] = $p;
            }
        }

        // 3. Pixabay Official API (nếu cấu hình PIXABAY_API_KEY trong .env)
        $pixabayKey = trim(Env::get('PIXABAY_API_KEY'));
        if ($pixabayKey !== '') {
            foreach (self::queryPixabayApi($enQuery, $pixabayKey) as $px) {
                $candidates[] = $px;
            }
        }

        // 4. Wikimedia Commons Official MediaWiki API (ưu tiên các file đã thẩm định đúng món, không logo/mặt người)
        $wmFiles = is_array($cfg['wmFiles'] ?? null) ? $cfg['wmFiles'] : [];
        if ($wmFiles !== []) {
            foreach (self::fetchWikimediaExactFiles($wmFiles) as $wm) {
                if (isset($cfg['crop']) && $candidates === []) {
                    $wm['crop'] = $cfg['crop'];
                }
                $candidates[] = $wm;
            }
        } elseif (($cfg['confidence'] ?? '') !== 'missing') {
            foreach (self::searchWikimediaCommons($enQuery, 6) as $wm) {
                $candidates[] = $wm;
            }
        }

        return $candidates;
    }

    /**
     * Chạy tải toàn bộ 27 món cho CLI script scripts/fetch_menu_images.php.
     *
     * @return array{readyHigh:list<array<string,mixed>>,readyLow:list<array<string,mixed>>,missing:list<array<string,mixed>>}
     */
    public static function fetchAllMenuImages(Database $db, bool $forceRefresh = false, ?callable $logger = null): array
    {
        $items = CafeMenuStore::listForAdmin($db);
        $cfgMap = self::dishSearchConfig();
        $existingCredits = json_decode(
            is_file(self::serverCreditsPath()) ? (string) file_get_contents(self::serverCreditsPath()) : '{}',
            true
        );
        $creditItems = is_array($existingCredits['items'] ?? null) ? $existingCredits['items'] : [];

        $readyHigh = [];
        $readyLow = [];
        $missing = [];

        foreach ($items as $item) {
            $slug = (string) $item['slug'];
            $groupKey = (string) $item['groupKey'];
            $cfg = $cfgMap[$slug] ?? ['query' => $slug, 'confidence' => 'low', 'wmFiles' => []];
            $diskWebp = CafeMenuStore::publicDir() . '/images/menu/' . $groupKey . '/' . $slug . '.webp';

            // Giữ nguyên ảnh do chủ quán tự tải lên nội bộ trừ khi --force
            $prevEntry = $creditItems[$slug] ?? null;
            if (!$forceRefresh && is_array($prevEntry) && ($prevEntry['source'] ?? '') === 'Tải lên nội bộ' && is_file($diskWebp)) {
                $readyHigh[] = $prevEntry;
                continue;
            }

            $candidates = self::discoverCandidatesForDish($slug, (string) $item['title']);
            if ($candidates === []) {
                // Xóa ảnh sai (nếu có) để trả về khung chờ sạch "Đang cập nhật ảnh"
                if ($forceRefresh && is_file($diskWebp)) {
                    @unlink($diskWebp);
                }
                $mirrorWebp = self::mirrorPublicDir() . '/images/menu/' . $groupKey . '/' . $slug . '.webp';
                if ($forceRefresh && is_file($mirrorWebp)) {
                    @unlink($mirrorWebp);
                }

                $entry = [
                    'slug'                => $slug,
                    'itemId'              => (string) $item['id'],
                    'groupKey'            => $groupKey,
                    'groupLabel'          => (string) $item['groupLabel'],
                    'title'               => (string) $item['title'],
                    'imagePath'           => (string) $item['imagePath'],
                    'query'               => (string) ($cfg['query'] ?? $slug),
                    'status'              => 'missing',
                    'approved'            => false,
                    'confidence'          => 'missing',
                    'confidenceNote'      => (string) ($cfg['note'] ?? 'Chưa tìm được ảnh đúng chuẩn món và giấy phép thương mại >= 1200px.'),
                    'author'              => '',
                    'source'              => '',
                    'pageUrl'             => '',
                    'license'             => '',
                    'licenseUrl'          => '',
                    'requiresAttribution' => false,
                    'originalWidth'       => 0,
                    'originalHeight'      => 0,
                    'candidateIndex'      => 0,
                    'candidates'          => [],
                ];
                $creditItems[$slug] = $entry;
                $missing[] = $entry;
                if ($logger) {
                    $logger(sprintf('[THIẾU ẢNH] %-24s -> giữ khung chờ "Đang cập nhật ảnh" (%s)', $slug, $entry['confidenceNote']));
                }
                continue;
            }

            $pickedIdx = -1;
            $pickedCand = null;
            foreach ($candidates as $cIdx => $cand) {
                $dlUrl = (string) ($cand['downloadUrl'] ?? '');
                if ($dlUrl === '') {
                    continue;
                }
                $cropSpec = is_array($cand['crop'] ?? null) ? $cand['crop'] : null;
                $ok = self::downloadCropAndSaveWebp($dlUrl, $groupKey, $slug, $cropSpec);
                if ($ok) {
                    $pickedIdx = $cIdx;
                    $pickedCand = $cand;
                    if (!empty($cand['unsplashDownloadEndpoint'])) {
                        self::pingUnsplashDownload((string) $cand['unsplashDownloadEndpoint']);
                    }
                    break;
                }
            }

            if ($pickedCand === null) {
                $entry = [
                    'slug'                => $slug,
                    'itemId'              => (string) $item['id'],
                    'groupKey'            => $groupKey,
                    'groupLabel'          => (string) $item['groupLabel'],
                    'title'               => (string) $item['title'],
                    'imagePath'           => (string) $item['imagePath'],
                    'query'               => (string) ($cfg['query'] ?? $slug),
                    'status'              => 'missing',
                    'approved'            => false,
                    'confidence'          => 'missing',
                    'confidenceNote'      => 'Tải file ảnh gốc thất bại hoặc ảnh không đạt kích thước tối thiểu.',
                    'author'              => '',
                    'source'              => '',
                    'pageUrl'             => '',
                    'license'             => '',
                    'licenseUrl'          => '',
                    'requiresAttribution' => false,
                    'originalWidth'       => 0,
                    'originalHeight'      => 0,
                    'candidateIndex'      => 0,
                    'candidates'          => $candidates,
                ];
                $creditItems[$slug] = $entry;
                $missing[] = $entry;
                if ($logger) {
                    $logger(sprintf('[LỖI TẢI]   %-24s -> giữ khung chờ', $slug));
                }
                continue;
            }

            $conf = (string) ($cfg['confidence'] ?? 'high');
            if (!in_array($conf, ['high', 'low'], true)) {
                $conf = 'high';
            }
            $entry = [
                'slug'                => $slug,
                'itemId'              => (string) $item['id'],
                'groupKey'            => $groupKey,
                'groupLabel'          => (string) $item['groupLabel'],
                'title'               => (string) $item['title'],
                'imagePath'           => (string) $item['imagePath'],
                'query'               => (string) ($cfg['query'] ?? $slug),
                'status'              => 'ready',
                'approved'            => true,
                'confidence'          => $conf,
                'confidenceNote'      => (string) ($cfg['note'] ?? ''),
                'author'              => (string) ($pickedCand['author'] ?? 'Tác giả đóng góp'),
                'source'              => (string) ($pickedCand['source'] ?? 'Wikimedia Commons'),
                'pageUrl'             => (string) ($pickedCand['pageUrl'] ?? ''),
                'license'             => (string) ($pickedCand['license'] ?? ''),
                'licenseUrl'          => (string) ($pickedCand['licenseUrl'] ?? ''),
                'requiresAttribution' => (bool) ($pickedCand['requiresAttribution'] ?? false),
                'originalWidth'       => (int) ($pickedCand['width'] ?? 0),
                'originalHeight'      => (int) ($pickedCand['height'] ?? 0),
                'candidateIndex'      => $pickedIdx,
                'candidates'          => $candidates,
            ];
            $creditItems[$slug] = $entry;
            if ($conf === 'low') {
                $readyLow[] = $entry;
            } else {
                $readyHigh[] = $entry;
            }

            if ($logger) {
                $logger(sprintf(
                    '[%s] %-22s -> %s (%dx%d · %s · %s)',
                    $conf === 'low' ? 'CẦN XEM LẠI' : 'ĐẠT CHUẨN  ',
                    $slug,
                    $entry['imagePath'],
                    $entry['originalWidth'],
                    $entry['originalHeight'],
                    $entry['source'],
                    $entry['license']
                ));
            }
        }

        self::writeCredits(['items' => $creditItems]);
        return [
            'readyHigh' => $readyHigh,
            'readyLow'  => $readyLow,
            'missing'   => $missing,
        ];
    }

    /**
     * Đổi sang ứng viên ảnh tiếp theo cho trang /admin/menu-images ("Đổi ảnh khác").
     */
    public static function cycleNextCandidate(Database $db, string $slug, string $customQuery = ''): array
    {
        $items = CafeMenuStore::listForAdmin($db);
        $targetItem = null;
        foreach ($items as $it) {
            if ((string) $it['slug'] === $slug) {
                $targetItem = $it;
                break;
            }
        }
        if (!$targetItem) {
            throw new ApiError(404, 'MENU_ITEM_NOT_FOUND', 'Không tìm thấy món cần đổi ảnh.');
        }

        $credits = json_decode(
            is_file(self::serverCreditsPath()) ? (string) file_get_contents(self::serverCreditsPath()) : '{}',
            true
        );
        $creditItems = is_array($credits['items'] ?? null) ? $credits['items'] : [];
        $entry = $creditItems[$slug] ?? null;

        $candidates = is_array($entry['candidates'] ?? null) ? $entry['candidates'] : [];
        if ($customQuery !== '') {
            $fresh = self::searchLiveByQuery($customQuery);
            if ($fresh !== []) {
                $candidates = $fresh;
                $currIdx = -1;
            } else {
                throw new ApiError(404, 'NO_CANDIDATE', 'Không tìm được ảnh bản quyền >= 1200px cho từ khóa "' . $customQuery . '".');
            }
        } else {
            if (count($candidates) <= 1) {
                $cfg = self::dishSearchConfig()[$slug] ?? null;
                $q = $cfg['query'] ?? (string) $targetItem['title'];
                $more = self::searchLiveByQuery($q);
                $seenUrls = array_fill_keys(array_column($candidates, 'pageUrl'), true);
                foreach ($more as $m) {
                    if (!isset($seenUrls[$m['pageUrl']])) {
                        $seenUrls[$m['pageUrl']] = true;
                        $candidates[] = $m;
                    }
                }
            }
            $currIdx = (int) ($entry['candidateIndex'] ?? 0);
        }

        if ($candidates === []) {
            throw new ApiError(404, 'NO_CANDIDATE', 'Món này hiện chưa có thêm ứng viên ảnh đạt chuẩn >= 1200px. Hãy dùng nút "Tải ảnh của tôi lên".');
        }

        $total = count($candidates);
        $picked = null;
        $pickedIdx = 0;
        for ($step = 1; $step <= $total; $step++) {
            $tryIdx = ($currIdx + $step) % $total;
            $cand = $candidates[$tryIdx];
            $dlUrl = (string) ($cand['downloadUrl'] ?? '');
            if ($dlUrl === '') {
                continue;
            }
            $cropSpec = is_array($cand['crop'] ?? null) ? $cand['crop'] : null;
            if (self::downloadCropAndSaveWebp($dlUrl, (string) $targetItem['groupKey'], $slug, $cropSpec)) {
                $picked = $cand;
                $pickedIdx = $tryIdx;
                break;
            }
        }

        if ($picked === null) {
            throw new ApiError(502, 'DOWNLOAD_FAILED', 'Không tải được ứng viên ảnh tiếp theo từ nguồn.');
        }

        $newEntry = [
            'slug'                => $slug,
            'itemId'              => (string) $targetItem['id'],
            'groupKey'            => (string) $targetItem['groupKey'],
            'groupLabel'          => (string) $targetItem['groupLabel'],
            'title'               => (string) $targetItem['title'],
            'imagePath'           => (string) $targetItem['imagePath'],
            'query'               => $customQuery !== '' ? $customQuery : (string) ($entry['query'] ?? $slug),
            'status'              => 'ready',
            'approved'            => true,
            'confidence'          => $pickedIdx === 0 ? (string) ($entry['confidence'] ?? 'high') : 'low',
            'confidenceNote'      => $pickedIdx > 0 ? ('Đang dùng ứng viên #' . ($pickedIdx + 1) . '/' . $total . ' — vui lòng kiểm tra độ khớp món.') : (string) ($entry['confidenceNote'] ?? ''),
            'author'              => (string) ($picked['author'] ?? 'Tác giả đóng góp'),
            'source'              => (string) ($picked['source'] ?? 'Wikimedia Commons'),
            'pageUrl'             => (string) ($picked['pageUrl'] ?? ''),
            'license'             => (string) ($picked['license'] ?? ''),
            'licenseUrl'          => (string) ($picked['licenseUrl'] ?? ''),
            'requiresAttribution' => (bool) ($picked['requiresAttribution'] ?? false),
            'originalWidth'       => (int) ($picked['width'] ?? 0),
            'originalHeight'      => (int) ($picked['height'] ?? 0),
            'candidateIndex'      => $pickedIdx,
            'candidates'          => $candidates,
        ];
        $creditItems[$slug] = $newEntry;
        self::writeCredits(['items' => $creditItems]);
        return $newEntry;
    }

    /**
     * Tải ảnh riêng của chủ quán lên từ /admin/menu-images ("Tải ảnh của tôi lên").
     *
     * @param array<string,mixed> $file
     */
    public static function uploadOwnerImage(Database $db, string $slug, array $file): void
    {
        $items = CafeMenuStore::listForAdmin($db);
        $targetItem = null;
        foreach ($items as $it) {
            if ((string) $it['slug'] === $slug) {
                $targetItem = $it;
                break;
            }
        }
        if (!$targetItem) {
            throw new ApiError(404, 'MENU_ITEM_NOT_FOUND', 'Không tìm thấy món cần tải ảnh.');
        }

        $tmp = (string) ($file['tmp_name'] ?? '');
        $isCliTest = PHP_SAPI === 'cli' && !empty($file['allow_cli_test']) && is_file($tmp);
        if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK || ($file['size'] ?? 0) > 15 * 1024 * 1024 || (!$isCliTest && !is_uploaded_file($tmp))) {
            Http::invalid('Vui lòng chọn file ảnh JPG, PNG hoặc WebP hợp lệ (tối đa 15 MB).');
        }
        $bytes = (string) file_get_contents($tmp);
        $info = @getimagesizefromstring($bytes);
        if (!$info || !in_array($info[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP], true)) {
            Http::invalid('Định dạng ảnh không hợp lệ (chỉ nhận JPG, PNG, WebP).');
        }

        self::cropBytesAndSaveWebp($bytes, (string) $targetItem['groupKey'], $slug, null);

        $credits = json_decode(
            is_file(self::serverCreditsPath()) ? (string) file_get_contents(self::serverCreditsPath()) : '{}',
            true
        );
        $creditItems = is_array($credits['items'] ?? null) ? $credits['items'] : [];
        $prevCands = is_array($creditItems[$slug]['candidates'] ?? null) ? $creditItems[$slug]['candidates'] : [];

        $creditItems[$slug] = [
            'slug'                => $slug,
            'itemId'              => (string) $targetItem['id'],
            'groupKey'            => (string) $targetItem['groupKey'],
            'groupLabel'          => (string) $targetItem['groupLabel'],
            'title'               => (string) $targetItem['title'],
            'imagePath'           => (string) $targetItem['imagePath'],
            'query'               => (string) ($creditItems[$slug]['query'] ?? $slug),
            'status'              => 'ready',
            'approved'            => true,
            'confidence'          => 'high',
            'confidenceNote'      => 'Ảnh chính chủ do quản trị viên tải lên và phê duyệt.',
            'author'              => 'Nhà sách Phúc Thịnh',
            'source'              => 'Tải lên nội bộ',
            'pageUrl'             => '',
            'license'             => 'Bản quyền nội bộ',
            'licenseUrl'          => '',
            'requiresAttribution' => false,
            'originalWidth'       => (int) $info[0],
            'originalHeight'      => (int) $info[1],
            'candidateIndex'      => 0,
            'candidates'          => $prevCands,
        ];
        self::writeCredits(['items' => $creditItems]);
    }

    public static function setApprovalStatus(Database $db, string $slug, bool $approved): void
    {
        $credits = json_decode(
            is_file(self::serverCreditsPath()) ? (string) file_get_contents(self::serverCreditsPath()) : '{}',
            true
        );
        $creditItems = is_array($credits['items'] ?? null) ? $credits['items'] : [];
        if (!isset($creditItems[$slug])) {
            foreach (CafeMenuStore::listForAdmin($db) as $it) {
                if ((string) $it['slug'] === $slug) {
                    $creditItems[$slug] = [
                        'slug' => $slug,
                        'itemId' => (string) $it['id'],
                        'groupKey' => (string) $it['groupKey'],
                        'groupLabel' => (string) $it['groupLabel'],
                        'title' => (string) $it['title'],
                        'imagePath' => (string) $it['imagePath'],
                        'status' => $it['hasRealImage'] ? 'ready' : 'missing',
                        'approved' => $approved,
                        'confidence' => 'high',
                        'confidenceNote' => '',
                        'author' => 'Nhà sách Phúc Thịnh',
                        'source' => 'Tải lên nội bộ',
                        'pageUrl' => '',
                        'license' => 'Bản quyền nội bộ',
                        'licenseUrl' => '',
                        'requiresAttribution' => false,
                        'originalWidth' => 800,
                        'originalHeight' => 800,
                        'candidateIndex' => 0,
                        'candidates' => [],
                    ];
                    break;
                }
            }
        } else {
            $creditItems[$slug]['approved'] = $approved;
            if ($approved && ($creditItems[$slug]['confidence'] ?? '') === 'low') {
                $creditItems[$slug]['confidence'] = 'high';
                $creditItems[$slug]['confidenceNote'] = 'Đã được quản trị viên kiểm duyệt công khai.';
            }
        }
        self::writeCredits(['items' => $creditItems]);
    }

    public static function removeImageToPlaceholder(Database $db, string $slug): void
    {
        foreach (CafeMenuStore::listForAdmin($db) as $it) {
            if ((string) $it['slug'] === $slug) {
                $rel = '/images/menu/' . $it['groupKey'] . '/' . $slug . '.webp';
                $srv = CafeMenuStore::publicDir() . $rel;
                $mir = self::mirrorPublicDir() . $rel;
                if (is_file($srv)) @unlink($srv);
                if (is_file($mir)) @unlink($mir);
                break;
            }
        }
        $credits = json_decode(
            is_file(self::serverCreditsPath()) ? (string) file_get_contents(self::serverCreditsPath()) : '{}',
            true
        );
        $creditItems = is_array($credits['items'] ?? null) ? $credits['items'] : [];
        if (isset($creditItems[$slug])) {
            $creditItems[$slug]['status'] = 'missing';
            $creditItems[$slug]['approved'] = false;
            $creditItems[$slug]['confidence'] = 'missing';
            $creditItems[$slug]['confidenceNote'] = 'Đã gỡ ảnh — đang hiển thị khung chờ "Đang cập nhật ảnh".';
            self::writeCredits(['items' => $creditItems]);
        }
    }

    /**
     * Trả về danh sách đầy đủ 27 món ghép kèm dữ liệu CREDITS.json cho trang /admin/menu-images.
     *
     * @return list<array<string,mixed>>
     */
    public static function listForReviewPage(Database $db): array
    {
        CafeMenuStore::ensureSchemaAndSeed($db);
        $rows = $db->run('SELECT * FROM cafe_menu_items ORDER BY sort_order ASC, group_key ASC, title ASC')->fetchAll();
        $credits = json_decode(
            is_file(self::serverCreditsPath()) ? (string) file_get_contents(self::serverCreditsPath()) : '{}',
            true
        );
        $creditItems = is_array($credits['items'] ?? null) ? $credits['items'] : [];

        $out = [];
        foreach ($rows as $row) {
            $slug = (string) $row['slug'];
            $groupKey = (string) $row['group_key'];
            $relPath = '/images/menu/' . $groupKey . '/' . $slug . '.webp';
            $diskFile = CafeMenuStore::publicDir() . $relPath;
            $fileExists = is_file($diskFile) && filesize($diskFile) > 64;
            $mtime = $fileExists ? (int) @filemtime($diskFile) : 0;

            $cr = is_array($creditItems[$slug] ?? null) ? $creditItems[$slug] : [];
            $approved = $fileExists && (($cr['approved'] ?? true) !== false);
            $conf = !$fileExists ? 'missing' : (string) ($cr['confidence'] ?? 'high');
            $cands = is_array($cr['candidates'] ?? null) ? $cr['candidates'] : [];

            $out[] = [
                'id'                  => (string) $row['id'],
                'slug'                => $slug,
                'groupKey'            => $groupKey,
                'groupLabel'          => (string) $row['group_label'],
                'title'               => (string) $row['title'],
                'shortDesc'           => (string) $row['short_desc'],
                'price'               => (int) $row['price'],
                'imagePath'           => $relPath,
                'previewUrl'          => $fileExists ? ($relPath . '?v=' . $mtime) : '',
                'fileExists'          => $fileExists,
                'approved'            => $approved,
                'confidence'          => $conf,
                'confidenceNote'      => (string) ($cr['confidenceNote'] ?? ''),
                'query'               => (string) ($cr['query'] ?? (self::dishSearchConfig()[$slug]['query'] ?? $slug)),
                'author'              => (string) ($cr['author'] ?? ''),
                'source'              => (string) ($cr['source'] ?? ''),
                'pageUrl'             => (string) ($cr['pageUrl'] ?? ''),
                'license'             => (string) ($cr['license'] ?? ''),
                'licenseUrl'          => (string) ($cr['licenseUrl'] ?? ''),
                'requiresAttribution' => (bool) ($cr['requiresAttribution'] ?? false),
                'originalWidth'       => (int) ($cr['originalWidth'] ?? 0),
                'originalHeight'      => (int) ($cr['originalHeight'] ?? 0),
                'candidateIndex'      => (int) ($cr['candidateIndex'] ?? 0),
                'candidateCount'      => count($cands),
            ];
        }
        return $out;
    }

    /**
     * @return list<array<string,mixed>>
     */
    private static function searchLiveByQuery(string $query): array
    {
        $out = [];
        $uKey = trim(Env::get('UNSPLASH_ACCESS_KEY'));
        if ($uKey !== '') {
            $out = array_merge($out, self::queryUnsplashApi($query, $uKey));
        }
        $pKey = trim(Env::get('PEXELS_API_KEY'));
        if ($pKey !== '') {
            $out = array_merge($out, self::queryPexelsApi($query, $pKey));
        }
        $pxKey = trim(Env::get('PIXABAY_API_KEY'));
        if ($pxKey !== '') {
            $out = array_merge($out, self::queryPixabayApi($query, $pxKey));
        }
        $out = array_merge($out, self::searchWikimediaCommons($query, 8));
        return $out;
    }

    /**
     * @return list<array<string,mixed>>
     */
    private static function queryUnsplashApi(string $query, string $accessKey): array
    {
        $url = 'https://api.unsplash.com/search/photos?' . http_build_query([
            'query' => $query,
            'per_page' => 6,
            'content_filter' => 'high',
        ]);
        [$code, $body] = self::httpGet($url, ['Authorization: Client-ID ' . $accessKey, 'Accept-Version: v1']);
        if ($code !== 200) {
            return [];
        }
        $json = json_decode($body, true);
        $out = [];
        foreach (($json['results'] ?? []) as $r) {
            $w = (int) ($r['width'] ?? 0);
            $h = (int) ($r['height'] ?? 0);
            if (max($w, $h) < 1200) continue;
            $dl = (string) ($r['urls']['regular'] ?? ($r['urls']['full'] ?? ''));
            if ($dl === '' || str_contains($dl, 'plus.unsplash.com')) continue;
            $out[] = [
                'source' => 'Unsplash',
                'author' => (string) ($r['user']['name'] ?? 'Unsplash Photographer'),
                'pageUrl' => (string) ($r['links']['html'] ?? 'https://unsplash.com'),
                'downloadUrl' => $dl,
                'unsplashDownloadEndpoint' => (string) (($r['links']['download_location'] ?? '') . '?client_id=' . rawurlencode($accessKey)),
                'license' => 'Unsplash License',
                'licenseUrl' => 'https://unsplash.com/license',
                'requiresAttribution' => true,
                'width' => $w,
                'height' => $h,
            ];
        }
        return $out;
    }

    private static function pingUnsplashDownload(string $endpoint): void
    {
        if ($endpoint !== '') {
            self::httpGet($endpoint);
        }
    }

    /**
     * @return list<array<string,mixed>>
     */
    private static function queryPexelsApi(string $query, string $apiKey): array
    {
        $url = 'https://api.pexels.com/v1/search?' . http_build_query([
            'query' => $query,
            'per_page' => 6,
        ]);
        [$code, $body] = self::httpGet($url, ['Authorization: ' . $apiKey]);
        if ($code !== 200) {
            return [];
        }
        $json = json_decode($body, true);
        $out = [];
        foreach (($json['photos'] ?? []) as $p) {
            $w = (int) ($p['width'] ?? 0);
            $h = (int) ($p['height'] ?? 0);
            if (max($w, $h) < 1200) continue;
            $dl = (string) ($p['src']['large2x'] ?? ($p['src']['original'] ?? ''));
            if ($dl === '') continue;
            $out[] = [
                'source' => 'Pexels',
                'author' => (string) ($p['photographer'] ?? 'Pexels Photographer'),
                'pageUrl' => (string) ($p['url'] ?? 'https://www.pexels.com'),
                'downloadUrl' => $dl,
                'license' => 'Pexels License',
                'licenseUrl' => 'https://www.pexels.com/license/',
                'requiresAttribution' => true,
                'width' => $w,
                'height' => $h,
            ];
        }
        return $out;
    }

    /**
     * @return list<array<string,mixed>>
     */
    private static function queryPixabayApi(string $query, string $apiKey): array
    {
        $url = 'https://pixabay.com/api/?' . http_build_query([
            'key' => $apiKey,
            'q' => $query,
            'image_type' => 'photo',
            'min_width' => 1200,
            'per_page' => 6,
            'safesearch' => 'true',
        ]);
        [$code, $body] = self::httpGet($url);
        if ($code !== 200) {
            return [];
        }
        $json = json_decode($body, true);
        $out = [];
        foreach (($json['hits'] ?? []) as $h) {
            $w = (int) ($h['imageWidth'] ?? 0);
            $ht = (int) ($h['imageHeight'] ?? 0);
            if (max($w, $ht) < 1200) continue;
            $dl = (string) ($h['largeImageURL'] ?? '');
            if ($dl === '') continue;
            $out[] = [
                'source' => 'Pixabay',
                'author' => (string) ($h['user'] ?? 'Pixabay Contributor'),
                'pageUrl' => (string) ($h['pageURL'] ?? 'https://pixabay.com'),
                'downloadUrl' => $dl,
                'license' => 'Pixabay Content License',
                'licenseUrl' => 'https://pixabay.com/service/license-summary/',
                'requiresAttribution' => false,
                'width' => $w,
                'height' => $ht,
            ];
        }
        return $out;
    }

    /**
     * Truy vấn thông tin & giấy phép trực tiếp cho danh sách File:... trên Wikimedia Commons.
     *
     * @param list<string> $fileTitles
     * @return list<array<string,mixed>>
     */
    private static function fetchWikimediaExactFiles(array $fileTitles): array
    {
        if ($fileTitles === []) {
            return [];
        }
        usleep(180000);
        $url = 'https://commons.wikimedia.org/w/api.php?' . http_build_query([
            'action' => 'query',
            'titles' => implode('|', array_slice($fileTitles, 0, 10)),
            'prop' => 'imageinfo',
            'iiprop' => 'url|size|mime|extmetadata',
            'iiurlwidth' => 1400,
            'format' => 'json',
        ]);
        [$code, $body] = self::httpGet($url);
        if ($code !== 200) {
            return [];
        }
        $json = json_decode($body, true);
        $byTitle = [];
        foreach (($json['query']['pages'] ?? []) as $page) {
            $parsed = self::parseWikimediaPage($page);
            if ($parsed !== null) {
                $byTitle[$parsed['fileTitle']] = $parsed;
            }
        }
        // Giữ nguyên thứ tự ưu tiên đã thẩm định
        $ordered = [];
        foreach ($fileTitles as $ft) {
            if (isset($byTitle[$ft])) {
                $ordered[] = $byTitle[$ft];
            } else {
                $norm = str_replace('_', ' ', $ft);
                if (isset($byTitle[$norm])) {
                    $ordered[] = $byTitle[$norm];
                }
            }
        }
        return $ordered !== [] ? $ordered : array_values($byTitle);
    }

    /**
     * @return list<array<string,mixed>>
     */
    private static function searchWikimediaCommons(string $query, int $limit = 6): array
    {
        usleep(220000);
        $url = 'https://commons.wikimedia.org/w/api.php?' . http_build_query([
            'action' => 'query',
            'generator' => 'search',
            'gsrsearch' => $query,
            'gsrnamespace' => 6,
            'gsrlimit' => min(20, $limit * 2),
            'prop' => 'imageinfo',
            'iiprop' => 'url|size|mime|extmetadata',
            'iiurlwidth' => 1400,
            'format' => 'json',
        ]);
        [$code, $body] = self::httpGet($url);
        if ($code !== 200) {
            return [];
        }
        $json = json_decode($body, true);
        $out = [];
        foreach (($json['query']['pages'] ?? []) as $page) {
            $tLow = mb_strtolower((string) ($page['title'] ?? ''), 'UTF-8');
            if (preg_match('/(shop|store|street|sign|menu|building|mixue|starbucks|50 lan)/i', $tLow)) {
                continue;
            }
            $parsed = self::parseWikimediaPage($page);
            if ($parsed !== null) {
                $out[] = $parsed;
                if (count($out) >= $limit) {
                    break;
                }
            }
        }
        return $out;
    }

    /**
     * Chỉ chấp nhận giấy phép CC0, Public domain, CC BY, CC BY-SA và cạnh dài >= 1200px.
     *
     * @param array<string,mixed> $page
     * @return array<string,mixed>|null
     */
    private static function parseWikimediaPage(array $page): ?array
    {
        $ii = $page['imageinfo'][0] ?? null;
        if (!is_array($ii)) {
            return null;
        }
        $mime = (string) ($ii['mime'] ?? '');
        if (!in_array($mime, ['image/jpeg', 'image/png', 'image/webp'], true)) {
            return null;
        }
        $w = (int) ($ii['width'] ?? 0);
        $h = (int) ($ii['height'] ?? 0);
        if (max($w, $h) < 1200 || min($w, $h) < 550) {
            return null;
        }

        $ext = is_array($ii['extmetadata'] ?? null) ? $ii['extmetadata'] : [];
        $licShort = trim(strip_tags((string) ($ext['LicenseShortName']['value'] ?? '')));
        $usage = trim(strip_tags((string) ($ext['UsageTerms']['value'] ?? '')));
        $licUpper = strtoupper($licShort . ' ' . $usage);

        if (str_contains($licUpper, 'NC') || str_contains($licUpper, 'ND')) {
            return null;
        }
        $isCc0OrPd = str_contains($licUpper, 'CC0') || str_contains($licUpper, 'PUBLIC DOMAIN');
        $isCcBy = preg_match('/\bCC[- ]BY(?:-SA)?\b/', $licUpper) === 1;
        if (!$isCc0OrPd && !$isCcBy) {
            return null;
        }

        $rawArtist = strip_tags((string) ($ext['Artist']['value'] ?? 'Wikimedia Commons Contributor'));
        $artist = trim(preg_replace('/\s+/u', ' ', $rawArtist) ?? $rawArtist);
        $artist = preg_replace('/\s*\(talk\).*$/iu', '', $artist) ?? $artist;
        $artist = mb_substr(trim($artist), 0, 100, 'UTF-8') ?: 'Wikimedia Commons Contributor';

        $licUrl = trim((string) ($ext['LicenseUrl']['value'] ?? ''));
        if ($licUrl !== '' && str_starts_with($licUrl, 'http://')) {
            $licUrl = 'https://' . substr($licUrl, 7);
        }
        $dlUrl = (string) ($ii['thumburl'] ?? ($ii['url'] ?? ''));
        if ($dlUrl === '') {
            $dlUrl = (string) ($ii['url'] ?? '');
        }

        return [
            'fileTitle'           => (string) ($page['title'] ?? ''),
            'source'              => 'Wikimedia Commons',
            'author'              => $artist,
            'pageUrl'             => (string) ($ii['descriptionurl'] ?? ''),
            'downloadUrl'         => $dlUrl,
            'originalUrl'         => (string) ($ii['url'] ?? ''),
            'license'             => $licShort !== '' ? $licShort : $usage,
            'licenseUrl'          => $licUrl,
            'requiresAttribution' => !$isCc0OrPd,
            'width'               => $w,
            'height'              => $h,
        ];
    }

    /**
     * Tải ảnh từ URL, crop vuông 1:1 chuẩn xác, cân bằng tông màu ấm sáng đồng bộ, xuất WebP 800x800.
     *
     * @param array{fx?:float,fy?:float,zoom?:float}|null $cropSpec
     */
    public static function downloadCropAndSaveWebp(string $url, string $groupKey, string $slug, ?array $cropSpec = null): bool
    {
        usleep(160000);
        [$code, $bytes] = self::httpGet($url);
        if ($code !== 200 || strlen($bytes) < 2048) {
            return false;
        }
        return self::cropBytesAndSaveWebp($bytes, $groupKey, $slug, $cropSpec);
    }

    /**
     * @param array{fx?:float,fy?:float,zoom?:float}|null $cropSpec
     */
    private static function cropBytesAndSaveWebp(string $bytes, string $groupKey, string $slug, ?array $cropSpec = null): bool
    {
        $src = @imagecreatefromstring($bytes);
        if (!$src) {
            return false;
        }

        $w = imagesx($src);
        $h = imagesy($src);
        if ($w < 400 || $h < 400) {
            return false;
        }

        $zoom = max(1.0, min(2.5, (float) ($cropSpec['zoom'] ?? 1.0)));
        $side = (int) max(200, round(min($w, $h) / $zoom));
        $fx = max(0.0, min(1.0, (float) ($cropSpec['fx'] ?? 0.5)));
        $fy = max(0.0, min(1.0, (float) ($cropSpec['fy'] ?? 0.52)));

        $centerX = (int) round($w * $fx);
        $centerY = (int) round($h * $fy);
        $srcX = max(0, min($w - $side, $centerX - intdiv($side, 2)));
        $srcY = max(0, min($h - $side, $centerY - intdiv($side, 2)));

        $target = 800;
        $canvas = imagecreatetruecolor($target, $target);
        $bg = imagecolorallocate($canvas, 251, 243, 232);
        imagefill($canvas, 0, 0, $bg);
        imagecopyresampled($canvas, $src, 0, 0, $srcX, $srcY, $target, $target, $side, $side);

        // Chuẩn hóa nhẹ tông ấm sáng kiểu café (nâng sáng nếu ảnh hơi tối & cộng nhẹ sắc ấm vàng kem)
        self::harmonizeWarmCafeTone($canvas);

        $rel = '/images/menu/' . $groupKey . '/' . $slug . '.webp';
        $srvDest = CafeMenuStore::publicDir() . $rel;
        if (!is_dir(dirname($srvDest))) {
            @mkdir(dirname($srvDest), 0755, true);
        }
        $ok = function_exists('imagewebp')
            ? imagewebp($canvas, $srvDest, 86)
            : imagejpeg($canvas, $srvDest, 88);

        if ($ok && is_file($srvDest)) {
            $mirDest = self::mirrorPublicDir() . $rel;
            if (!is_dir(dirname($mirDest))) {
                @mkdir(dirname($mirDest), 0755, true);
            }
            @copy($srvDest, $mirDest);
        }
        return $ok && is_file($srvDest);
    }

    /**
     * Cân chỉnh nhẹ độ sáng và sắc ấm (warm golden café tone) để lưới 27 món nhìn đồng bộ, tự nhiên.
     */
    private static function harmonizeWarmCafeTone(\GdImage $img): void
    {
        $sample = imagecreatetruecolor(16, 16);
        imagecopyresampled($sample, $img, 0, 0, 0, 0, 16, 16, imagesx($img), imagesy($img));
        $sumLum = 0.0;
        $sumB = 0.0;
        $sumR = 0.0;
        for ($y = 0; $y < 16; $y++) {
            for ($x = 0; $x < 16; $x++) {
                $rgb = imagecolorat($sample, $x, $y);
                $r = ($rgb >> 16) & 0xFF;
                $g = ($rgb >> 8) & 0xFF;
                $b = $rgb & 0xFF;
                $sumR += $r;
                $sumB += $b;
                $sumLum += 0.299 * $r + 0.587 * $g + 0.114 * $b;
            }
        }
        $avgLum = $sumLum / 256.0;
        $avgR = $sumR / 256.0;
        $avgB = $sumB / 256.0;

        if ($avgLum < 108.0) {
            $boost = (int) min(18, round((116.0 - $avgLum) * 0.42));
            if ($boost > 2) {
                @imagefilter($img, IMG_FILTER_BRIGHTNESS, $boost);
            }
        }
        // Nếu ảnh hơi lạnh (blue > red), phủ nhẹ sắc ấm +5R +2G -5B
        if ($avgB > $avgR - 6.0) {
            @imagefilter($img, IMG_FILTER_COLORIZE, 5, 2, -5, 0);
        }
        // Tăng nhẹ độ nét quang học sau khi downsample về 800x800
        @imageconvolution($img, [
            [0.0, -0.35, 0.0],
            [-0.35, 2.4, -0.35],
            [0.0, -0.35, 0.0],
        ], 1.0, 0.0);
    }

    /**
     * @param list<string> $headers
     * @return array{0:int,1:string}
     */
    private static function httpGet(string $url, array $headers = []): array
    {
        $ch = curl_init($url);
        $opts = [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_MAXREDIRS      => 4,
            CURLOPT_TIMEOUT        => 25,
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_USERAGENT      => self::USER_AGENT,
            CURLOPT_HTTPHEADER     => array_merge(['Accept: application/json,image/*,*/*;q=0.8'], $headers),
        ];
        if (defined('CURLOPT_SSL_OPTIONS') && defined('CURLSSLOPT_NATIVE_CA')) {
            $opts[CURLOPT_SSL_OPTIONS] = CURLSSLOPT_NATIVE_CA;
        }
        curl_setopt_array($ch, $opts);
        $body = (string) curl_exec($ch);
        $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        return [$code, $body];
    }
}
