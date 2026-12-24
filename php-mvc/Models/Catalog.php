<?php
declare(strict_types=1);

final class Catalog
{
    public function __construct(private Database $db) {}

    public function list(bool $includeSeeded = false): array
    {
        $filter = $includeSeeded ? 'catalog IS NOT NULL' : 'created_at IS NOT NULL';
        return array_map($this->product(...), $this->db->run(
            "SELECT id,title,price,stock,sold_count,cover_path,catalog,created_at FROM books WHERE active=1 AND $filter ORDER BY created_at DESC, id DESC"
        )->fetchAll());
    }

    public function listForAdmin(): array
    {
        $rows = $this->db->run('SELECT id,title,price,stock,cover_path,active,catalog
            FROM books ORDER BY created_at DESC, id DESC');
        $books = [];
        foreach ($rows as $row) {
            $books[] = [
                'id'=>$row['id'], 'title'=>$row['title'], 'price'=>$row['price'], 'stock'=>$row['stock'],
                'coverImage'=>$row['cover_path'], 'active'=>(bool) $row['active'],
            ] + self::details($row);
        }
        return $books;
    }

    public function book(string $id): ?array
    {
        return $this->db->one('SELECT * FROM books WHERE id=? AND active=1', [$id]);
    }

    public function related(string $category, string $excludeId, int $limit = 5): array
    {
        if ($category === '') {
            return $this->db->run(
                'SELECT id,title,price,stock,sold_count,cover_path,catalog,created_at FROM books WHERE active=1 AND id!=? ORDER BY sold_count DESC, id DESC LIMIT ?',
                [$excludeId, $limit]
            )->fetchAll();
        }
        $rows = $this->db->run(
            "SELECT id,title,price,stock,sold_count,cover_path,catalog,created_at FROM books WHERE active=1 AND id!=? AND json_extract(catalog,'$.categoryName')=? ORDER BY sold_count DESC, id DESC LIMIT ?",
            [$excludeId, $category, $limit]
        )->fetchAll();
        if (count($rows) < $limit) {
            $seen = array_merge([$excludeId], array_column($rows, 'id'));
            $placeholders = implode(',', array_fill(0, count($seen), '?'));
            $extra = $this->db->run(
                "SELECT id,title,price,stock,sold_count,cover_path,catalog,created_at FROM books WHERE active=1 AND id NOT IN ($placeholders) ORDER BY sold_count DESC, id DESC LIMIT ?",
                array_merge($seen, [$limit - count($rows)])
            )->fetchAll();
            $rows = array_merge($rows, $extra);
        }
        return $rows;
    }

    public const TOY_CATEGORY = 'Mô Hình - Đồ Chơi';

    public static function categorySlugMap(): array
    {
        return [
            'van-hoc' => 'Văn Học',
            'sach-kinh-te' => 'Sách Kinh Tế',
            'tam-ly-ky-nang' => 'Tâm Lý - Kỹ Năng',
            'manga-comic' => 'Manga - Comic',
            'sach-giao-khoa' => 'Sách Giáo Khoa',
            'sach-thieu-nhi' => 'Sách Thiếu Nhi',
            'sach-ngoai-van' => 'Sách Ngoại Văn',
            'van-phong-pham' => 'Văn Phòng Phẩm',
            'mo-hinh-do-choi' => self::TOY_CATEGORY,
        ];
    }

    public static function categoryToSlug(string $categoryName): ?string
    {
        $flipped = array_flip(self::categorySlugMap());
        return $flipped[$categoryName] ?? null;
    }

    public static function categoryUrl(string $categoryName): string
    {
        if ($categoryName === self::TOY_CATEGORY) {
            return '/mo-hinh';
        }
        $slug = self::categoryToSlug($categoryName);
        return $slug !== null ? ('/danh-muc/' . $slug) : ('/books?' . http_build_query(['category' => $categoryName]));
    }

    public static function collectionPresets(): array
    {
        return [
            'best-seller' => '🔥 Bán chạy nổi bật',
            'under-50k' => '💸 Sách dưới 50.000₫',
            'gift' => '🎁 Gợi ý quà tặng',
            'top-rated' => '⭐ Bạn đọc đánh giá cao',
            'new' => '✨ Mới lên kệ',
        ];
    }

    public static function categorySubtags(string $category = ''): array
    {
        $map = [
            'Văn Học' => ['Tiểu thuyết', 'Tản văn', 'Kinh điển', 'Nguyễn Nhật Ánh'],
            'Sách Kinh Tế' => ['Khởi nghiệp', 'Quản trị', 'Tài chính', 'Đầu tư'],
            'Tâm Lý - Kỹ Năng' => ['Thói quen', 'Giao tiếp', 'Tư duy', 'Tối giản'],
            'Manga - Comic' => ['One Piece', 'Conan', 'Ngọc Rồng', 'Doraemon', 'Chú Thuật', 'Naruto', 'Diệt Quỷ'],
            'Sách Giáo Khoa' => ['Toán', 'Ngữ văn', 'Tiếng Anh', 'Lớp 12'],
            'Sách Thiếu Nhi' => ['Cổ tích', 'Kỹ năng', 'Bách khoa', 'Truyện tranh'],
            'Sách Ngoại Văn' => ['English', 'Classic', 'Fiction', 'Business'],
            'Văn Phòng Phẩm' => ['Bút', 'Sổ', 'Máy tính', 'Casio'],
            'Mô Hình - Đồ Chơi' => ['One Piece', 'Conan', 'Ngọc Rồng', 'Gundam', 'Nendoroid', 'Keeppley', 'Doraemon'],
        ];
        if ($category !== '' && isset($map[$category])) {
            return $map[$category];
        }
        return ['Tiểu thuyết', 'Khởi nghiệp', 'Tài chính', 'Tư duy', 'Manga', 'Gundam', 'Bút'];
    }

    /**
     * @return list<array{key:string,label:string}>
     */
    public static function animeFranchisePills(bool $includeGundam = false): array
    {
        $list = [
            ['key' => 'One Piece', 'label' => '🏴‍☠️ One Piece'],
            ['key' => '7 Viên Ngọc Rồng', 'label' => '🐉 7 Viên Ngọc Rồng'],
            ['key' => 'Thám Tử Lừng Danh Conan', 'label' => '🔍 Conan & Kaitou Kid'],
            ['key' => 'Thanh Gươm Diệt Quỷ', 'label' => '🔥 Thanh Gươm Diệt Quỷ'],
            ['key' => 'Chú Thuật Hồi Chiến', 'label' => '⚡ Chú Thuật Hồi Chiến'],
            ['key' => 'Naruto', 'label' => '🍥 Naruto Shippuden'],
            ['key' => 'Doraemon', 'label' => '🔔 Doraemon'],
        ];
        if ($includeGundam) {
            $list[] = ['key' => 'Gundam', 'label' => '🤖 Gundam Bandai'];
        }
        return $list;
    }

    /**
     * @return list<string>
     */
    public static function franchiseKeywords(string $franchise): array
    {
        $aliases = [
            '7 Viên Ngọc Rồng' => ['7 Viên Ngọc Rồng', 'Dragon Ball', 'Goku', 'Vegeta', 'Shenron', 'Ngọc Rồng'],
            'Thám Tử Lừng Danh Conan' => ['Conan', 'Kaitou Kid'],
            'One Piece' => ['One Piece', 'Luffy', 'Zoro', 'Ace'],
            'Thanh Gươm Diệt Quỷ' => ['Thanh Gươm Diệt Quỷ', 'Kimetsu', 'Tanjiro', 'Diệt Quỷ'],
            'Chú Thuật Hồi Chiến' => ['Chú Thuật Hồi Chiến', 'Jujutsu', 'Gojo', 'Chú Thuật'],
            'Naruto' => ['Naruto'],
            'Doraemon' => ['Doraemon'],
            'Gundam' => ['Gundam', 'Gunpla'],
        ];
        return $aliases[$franchise] ?? [$franchise];
    }

    private function applyCatalogFilters(array &$filters, array &$args, string $query, string $category, string $sort, array $extra): void
    {
        if ($query !== '') {
            $filters[] = "instr(sachhay_search(title || ' ' || coalesce(catalog,'')), sachhay_search(?))>0";
            $args[] = $query;
        }
        if ($category !== '') {
            $filters[] = "json_extract(catalog,'$.categoryName')=?";
            $args[] = $category;
        }
        if (!empty($extra['excludeCategory'])) {
            $filters[] = "coalesce(json_extract(catalog,'$.categoryName'), '')!=?";
            $args[] = (string) $extra['excludeCategory'];
        }
        if ($sort === 'sale' || !empty($extra['discount'])) {
            $filters[] = "json_extract(catalog,'$.originalPrice')>price";
        }
        if (!empty($extra['inStock'])) {
            $filters[] = "stock>0";
        }
        if (isset($extra['minPrice']) && $extra['minPrice'] !== null) {
            $filters[] = "price>=?";
            $args[] = (int) $extra['minPrice'];
        }
        if (isset($extra['maxPrice']) && $extra['maxPrice'] !== null) {
            $filters[] = "price<=?";
            $args[] = (int) $extra['maxPrice'];
        }
        if (!empty($extra['publisher'])) {
            $filters[] = "json_extract(catalog,'$.publisher')=?";
            $args[] = (string) $extra['publisher'];
        }
        if (!empty($extra['author'])) {
            $filters[] = "instr(sachhay_lower(coalesce(json_extract(catalog,'$.author'),'')), sachhay_lower(?))>0";
            $args[] = (string) $extra['author'];
        }
        if (!empty($extra['subtag'])) {
            $filters[] = "instr(sachhay_lower(title || ' ' || coalesce(catalog,'')), sachhay_lower(?))>0";
            $args[] = (string) $extra['subtag'];
        }
        if (!empty($extra['franchise'])) {
            $terms = self::franchiseKeywords((string) $extra['franchise']);
            $orClauses = [];
            foreach ($terms as $tm) {
                $orClauses[] = "instr(sachhay_lower(title || ' ' || coalesce(catalog,'')), sachhay_lower(?))>0";
                $args[] = $tm;
            }
            $filters[] = '(' . implode(' OR ', $orClauses) . ')';
        }
        $collection = (string) ($extra['collection'] ?? '');
        if ($collection === 'under-50k') {
            $filters[] = 'price<=50000';
        } elseif ($collection === 'best-seller') {
            $filters[] = 'sold_count>=1500';
        } elseif ($collection === 'gift') {
            $filters[] = "json_extract(catalog,'$.categoryName') IN ('Văn Học','Tâm Lý - Kỹ Năng','Sách Thiếu Nhi')";
        } elseif ($collection === 'top-rated') {
            $filters[] = "(id IN (SELECT book_id FROM book_reviews GROUP BY book_id HAVING AVG(rating)>=4) OR sold_count>=2000)";
        }
    }

    public function browse(string $query = '', string $category = '', string $sort = '', int $page = 1, array $extra = [], bool $withCount = true): array
    {
        $filters = ['active=1'];
        $args = [];
        $this->applyCatalogFilters($filters, $args, $query, $category, $sort, $extra);
        $where = implode(' AND ', $filters);
        $order = match ($sort) {
            'price' => 'price ASC', 'price-desc' => 'price DESC', 'title' => 'title ASC',
            'popular' => 'sold_count DESC',
            default => ($extra['collection'] ?? '') === 'best-seller'
                ? 'sold_count DESC'
                : ($category === 'Văn Phòng Phẩm' ? "CASE WHEN id LIKE 'noel-%' THEN 1 ELSE 0 END ASC, sold_count DESC, created_at DESC" : 'created_at DESC'),
        };
        if (($extra['collection'] ?? '') === 'top-rated' && $sort === '') {
            $order = 'COALESCE((SELECT AVG(r.rating) FROM book_reviews r WHERE r.book_id=books.id), 0) DESC, sold_count DESC';
        }
        $rawPerPage = (int) ($extra['perPage'] ?? 12);
        $perPage = in_array($rawPerPage, [4, 5, 6, 8, 12, 16, 24, 36], true) ? $rawPerPage : 12;
        if (!$withCount) {
            $offset = max(0, $page - 1) * $perPage;
            $books = $this->db->run("SELECT id,title,price,stock,sold_count,cover_path,catalog,created_at FROM books
                WHERE $where ORDER BY $order,id LIMIT $perPage OFFSET ?", [...$args, $offset])->fetchAll();
            $total = count($books);
            $pages = 1;
            $from = $total > 0 ? 1 : 0;
            $to = $total;
            return compact('books', 'pages', 'page', 'total', 'perPage', 'from', 'to');
        }
        $total = (int) $this->db->one("SELECT COUNT(*) AS total FROM books WHERE $where", $args)['total'];
        $pages = max(1, (int) ceil($total / $perPage));
        $page = min(max(1, $page), $pages);
        $offset = ($page - 1) * $perPage;
        $books = $this->db->run("SELECT id,title,price,stock,sold_count,cover_path,catalog,created_at FROM books
            WHERE $where ORDER BY $order,id LIMIT $perPage OFFSET ?", [...$args, $offset])->fetchAll();
        $from = $total > 0 ? $offset + 1 : 0;
        $to = min($total, $offset + count($books));
        return compact('books', 'pages', 'page', 'total', 'perPage', 'from', 'to');
    }

    /**
     * Gom toàn bộ dữ liệu trang chủ trong 4 truy vấn SQLite gọn nhẹ (0 query ở View).
     */
    public function homeBundle(?string $customerId = null): array
    {
        // Query 1: Đếm số sách theo danh mục + lấy top 3 ID bán chạy mỗi danh mục cho Bento Grid
        $bentoRows = $this->db->run(
            "WITH ranked AS (
                SELECT id,
                       json_extract(catalog, '$.categoryName') AS cat,
                       COUNT(*) OVER (PARTITION BY json_extract(catalog, '$.categoryName')) AS cat_total,
                       ROW_NUMBER() OVER (PARTITION BY json_extract(catalog, '$.categoryName') ORDER BY sold_count DESC, id ASC) AS rn
                FROM books
                WHERE active=1 AND catalog IS NOT NULL
            )
            SELECT id, cat, cat_total, rn FROM ranked WHERE rn <= 6 ORDER BY cat ASC, rn ASC"
        )->fetchAll();

        $catCountMap = [];
        $catTopIds = [];
        $categories = [];
        foreach ($bentoRows as $r) {
            $cat = trim((string) ($r['cat'] ?? ''));
            if ($cat === '') continue;
            $catCountMap[$cat] = (int) $r['cat_total'];
            $catTopIds[$cat][] = (string) $r['id'];
            if ($cat !== self::TOY_CATEGORY && !in_array($cat, $categories, true)) {
                $categories[] = $cat;
            }
        }
        sort($categories);

        // Query 2: Gom toàn bộ các kệ sách trang chủ + bộ trang trí Giáng Sinh Fahasa trong 1 câu UNION ALL (0 thêm query, bỏ kệ mô hình)
        $shelfRows = $this->db->run(
            "SELECT 'ranking' AS shelf_key, b.* FROM (
                SELECT id,title,price,stock,sold_count,cover_path,catalog,created_at FROM books
                WHERE active=1 AND coalesce(json_extract(catalog,'$.categoryName'),'')!=? AND id NOT LIKE 'noel-%'
                ORDER BY sold_count DESC, id ASC LIMIT 6
            ) b
            UNION ALL
            SELECT 'sale' AS shelf_key, b.* FROM (
                SELECT id,title,price,stock,sold_count,cover_path,catalog,created_at FROM books
                WHERE active=1 AND coalesce(json_extract(catalog,'$.categoryName'),'')!=? AND id NOT LIKE 'noel-%'
                  AND json_extract(catalog,'$.originalPrice')>price
                ORDER BY sold_count DESC, id ASC LIMIT 5
            ) b
            UNION ALL
            SELECT 'noel' AS shelf_key, b.* FROM (
                SELECT id,title,price,stock,sold_count,cover_path,catalog,created_at FROM books
                WHERE active=1 AND id LIKE 'noel-%'
                ORDER BY id ASC LIMIT 14
            ) b
            UNION ALL
            SELECT 'kinh-te' AS shelf_key, b.* FROM (
                SELECT id,title,price,stock,sold_count,cover_path,catalog,created_at FROM books
                WHERE active=1 AND json_extract(catalog,'$.categoryName')='Sách Kinh Tế'
                ORDER BY sold_count DESC, id ASC LIMIT 5
            ) b
            UNION ALL
            SELECT 'van-hoc' AS shelf_key, b.* FROM (
                SELECT id,title,price,stock,sold_count,cover_path,catalog,created_at FROM books
                WHERE active=1 AND json_extract(catalog,'$.categoryName')='Văn Học'
                ORDER BY created_at DESC, sold_count DESC, id DESC LIMIT 5
            ) b
            UNION ALL
            SELECT 'thieu-nhi' AS shelf_key, b.* FROM (
                SELECT id,title,price,stock,sold_count,cover_path,catalog,created_at FROM books
                WHERE active=1 AND json_extract(catalog,'$.categoryName')='Sách Thiếu Nhi'
                ORDER BY sold_count DESC, id ASC LIMIT 5
            ) b
            UNION ALL
            SELECT 'manga' AS shelf_key, b.* FROM (
                SELECT id,title,price,stock,sold_count,cover_path,catalog,created_at FROM books
                WHERE active=1 AND json_extract(catalog,'$.categoryName')='Manga - Comic'
                ORDER BY created_at DESC, sold_count DESC, id DESC LIMIT 5
            ) b
            UNION ALL
            SELECT 'mo-hinh' AS shelf_key, b.* FROM (
                SELECT id,title,price,stock,sold_count,cover_path,catalog,created_at FROM books
                WHERE active=1 AND json_extract(catalog,'$.categoryName')='Mô Hình - Đồ Chơi'
                ORDER BY sold_count DESC, id ASC LIMIT 5
            ) b
            UNION ALL
            SELECT 'hoc-cu' AS shelf_key, b.* FROM (
                SELECT id,title,price,stock,sold_count,cover_path,catalog,created_at FROM books
                WHERE active=1 AND json_extract(catalog,'$.categoryName')='Văn Phòng Phẩm' AND id NOT LIKE 'noel-%'
                ORDER BY sold_count DESC, id ASC LIMIT 5
            ) b",
            [self::TOY_CATEGORY, self::TOY_CATEGORY]
        )->fetchAll();

        $grouped = ['ranking' => [], 'sale' => [], 'noel' => [], 'kinh-te' => [], 'van-hoc' => [], 'thieu-nhi' => [], 'manga' => [], 'mo-hinh' => [], 'hoc-cu' => []];
        $ratingIds = [];
        foreach ($shelfRows as $row) {
            $k = (string) $row['shelf_key'];
            unset($row['shelf_key']);
            $grouped[$k][] = $row;
            $ratingIds[] = (string) $row['id'];
        }

        $ranking = $grouped['ranking'];
        $homeShelves = [
            ['title' => 'Flash Sale', 'style' => 'sale', 'params' => ['sort' => 'sale'], 'books' => $grouped['sale']],
            ['title' => '🔥 Sách Bán Chạy Nhất Tuần', 'style' => 'trending', 'params' => ['sort' => 'popular'], 'books' => array_slice($ranking, 0, 5)],
        ];
        if (!empty($grouped['kinh-te'])) {
            $homeShelves[] = ['title' => '💼 Sách Kinh Tế & Đầu Tư Tinh Hoa', 'style' => 'category', 'params' => ['category' => 'Sách Kinh Tế'], 'books' => $grouped['kinh-te']];
        }
        if (!empty($grouped['van-hoc'])) {
            $homeShelves[] = ['title' => '📖 Tác Phẩm Văn Học Kinh Điển', 'style' => 'category', 'params' => ['category' => 'Văn Học'], 'books' => $grouped['van-hoc']];
        }
        if (!empty($grouped['thieu-nhi'])) {
            $homeShelves[] = ['title' => '🧸 Sách Thiếu Nhi & Quà Tặng Gia Đình', 'style' => 'category', 'params' => ['category' => 'Sách Thiếu Nhi'], 'books' => $grouped['thieu-nhi']];
        }
        if (!empty($grouped['manga'])) {
            $homeShelves[] = ['title' => '🎌 Truyện Tranh Manga - Comic Bản Quyền', 'style' => 'category', 'params' => ['category' => 'Manga - Comic'], 'books' => $grouped['manga']];
        }
        if (!empty($grouped['mo-hinh'])) {
            $homeShelves[] = ['title' => '🤖 Khu Trưng Bày Mô Hình Anime & Gundam Chính Hãng', 'style' => 'category', 'params' => ['category' => self::TOY_CATEGORY], 'books' => $grouped['mo-hinh']];
        }
        if (!empty($grouped['hoc-cu'])) {
            $homeShelves[] = ['title' => '✏️ Khu Bán Dụng Cụ Học Tập & Văn Phòng Phẩm Sáng Tạo', 'style' => 'category', 'params' => ['category' => 'Văn Phòng Phẩm'], 'books' => $grouped['hoc-cu']];
        }

        // Query 3: Điểm đánh giá trung bình cho toàn bộ sách hiển thị trên trang chủ
        $ratingMap = $this->ratingMap($ratingIds);

        // Query 4: Gom cả voucher mini-game Lật Sách & 8 giải thưởng Vòng Quay May Mắn Fahasa trong 1 câu SELECT duy nhất
        $nowTs = (new DateTimeImmutable('now', new DateTimeZone('Asia/Ho_Chi_Minh')))->getTimestamp();
        $voucherRows = $this->db->run(
            "SELECT v.code, v.kind, v.value, v.minimum, v.cap,
                    min(v.value, coalesce(v.cap, v.value)) AS amount, v.valid_until
             FROM vouchers v LEFT JOIN voucher_uses u ON u.code=v.code AND u.customer_id=?
             WHERE v.code IN ('SACH10K','SACH15K','SACHHAY20K','SACH100K','FREESHIP0D','GIAM30','SACH50K','SINHNHAT20','FREESHIPXTRA','BANMOI10')
               AND v.active=1 AND v.valid_from<=? AND v.valid_until>?
               AND (v.max_uses IS NULL OR v.used<v.max_uses) AND coalesce(u.used,0)<v.max_per_user",
            [$customerId, $nowTs, $nowTs]
        )->fetchAll();

        $pairOffers = [];
        $wheelVouchers = [];
        $wheelCodes = ['SACH100K', 'FREESHIP0D', 'GIAM30', 'SACH50K', 'SINHNHAT20', 'SACHHAY20K', 'FREESHIPXTRA', 'BANMOI10'];
        foreach ($voucherRows as $vr) {
            if (in_array($vr['code'], ['SACH10K', 'SACH15K', 'SACHHAY20K'], true) && $vr['kind'] === 'fixed') {
                $pairOffers[] = $vr;
            }
            if (in_array($vr['code'], $wheelCodes, true)) {
                $wheelVouchers[$vr['code']] = $vr;
            }
        }
        $orderedWheel = [];
        foreach ($wheelCodes as $wc) {
            if (isset($wheelVouchers[$wc])) {
                $orderedWheel[] = $wheelVouchers[$wc];
            }
        }

        return [
            'books' => array_slice($ranking, 0, 12),
            'pages' => 1,
            'page' => 1,
            'total' => array_sum($catCountMap),
            'perPage' => 12,
            'from' => 1,
            'to' => min(12, count($ranking)),
            'categories' => $categories,
            'catCountMap' => $catCountMap,
            'catTopIds' => $catTopIds,
            'ranking' => $ranking,
            'homeShelves' => $homeShelves,
            'noelDecorItems' => $grouped['noel'],
            'wheelVouchers' => $orderedWheel,
            'ratingMap' => $ratingMap,
            'pairOffers' => $pairOffers,
        ];
    }

    public function categories(bool $excludeToys = false): array
    {
        $extraWhere = $excludeToys ? " AND coalesce(json_extract(catalog,'$.categoryName'), '')!=?" : '';
        $args = $excludeToys ? [self::TOY_CATEGORY] : [];
        return $this->db->run("SELECT DISTINCT json_extract(catalog,'$.categoryName') AS name FROM books
            WHERE active=1 AND catalog IS NOT NULL$extraWhere ORDER BY name", $args)->fetchAll(PDO::FETCH_COLUMN);
    }

    public function categoryCounts(bool $excludeToys = false): array
    {
        $extraWhere = $excludeToys ? " AND coalesce(json_extract(catalog,'$.categoryName'), '')!=?" : '';
        $args = $excludeToys ? [self::TOY_CATEGORY] : [];
        return $this->db->run("SELECT json_extract(catalog,'$.categoryName') AS name, COUNT(*) AS count
            FROM books WHERE active=1 AND catalog IS NOT NULL$extraWhere
            GROUP BY name ORDER BY name", $args)->fetchAll();
    }

    public function toyCount(): int
    {
        return (int) $this->db->one(
            "SELECT COUNT(*) AS c FROM books WHERE active=1 AND catalog IS NOT NULL AND json_extract(catalog,'$.categoryName')=?",
            [self::TOY_CATEGORY]
        )['c'];
    }

    public function catalogSummary(string $category = '', string $query = '', array $extra = []): array
    {
        $filters = ['active=1', 'catalog IS NOT NULL'];
        $args = [];
        $this->applyCatalogFilters($filters, $args, $query, $category, '', $extra);
        $where = implode(' AND ', $filters);
        $stats = $this->db->one("SELECT COUNT(*) AS totalScope,
            SUM(CASE WHEN json_extract(catalog,'$.originalPrice')>price THEN 1 ELSE 0 END) AS saleCount,
            SUM(CASE WHEN stock>0 THEN 1 ELSE 0 END) AS inStockCount
            FROM books WHERE $where", $args);
        $totalAll = (int) $this->db->one(
            "SELECT COUNT(*) AS c FROM books WHERE active=1 AND catalog IS NOT NULL AND coalesce(json_extract(catalog,'$.categoryName'), '')!=?",
            [self::TOY_CATEGORY]
        )['c'];
        $toyCount = $this->toyCount();
        $publishers = $this->db->run("SELECT json_extract(catalog,'$.publisher') AS name, COUNT(*) AS count
            FROM books WHERE $where AND coalesce(json_extract(catalog,'$.publisher'), '') != ''
            GROUP BY name ORDER BY count DESC, name ASC LIMIT 8", $args)->fetchAll();
        return [
            'totalAll' => $totalAll,
            'toyCount' => $toyCount,
            'totalScope' => (int) ($stats['totalScope'] ?? 0),
            'saleCount' => (int) ($stats['saleCount'] ?? 0),
            'inStockCount' => (int) ($stats['inStockCount'] ?? 0),
            'publishers' => $publishers,
        ];
    }

    public static function details(array $book): array
    {
        return $book['catalog'] ? json_decode($book['catalog'], true, 32, JSON_THROW_ON_ERROR) : [];
    }

    /** @return array{0:int,1:int} */
    public static function imageDimensions(string $urlPath): array
    {
        static $cache = [];
        $clean = strtok($urlPath, '?') ?: '';
        if (isset($cache[$clean])) {
            return $cache[$clean];
        }
        static $known = [
            '/media/hero-books.jpg' => [1376, 768],
            '/media/hero-books.webp' => [1376, 768],
            '/media/flash-sale.jpg' => [1376, 768],
            '/media/flash-sale.webp' => [1376, 768],
            '/media/hero-manga.jpg' => [1200, 896],
            '/media/hero-manga.webp' => [1200, 896],
            '/media/hero-stationery.jpg' => [1200, 896],
            '/media/hero-stationery.webp' => [1200, 896],
            '/media/bookshop.webp' => [1774, 887],
            '/media/cafe.webp' => [1774, 887],
            '/media/staff.webp' => [1774, 887],
            '/media/reading-room.webp' => [1816, 866],
            '/media/about-hero-bg.jpg' => [960, 644],
            '/media/about-hero-bg.webp' => [960, 644],
        ];
        if (isset($known[$clean])) {
            return $cache[$clean] = $known[$clean];
        }
        if (str_starts_with($clean, '/images/menu/') && !str_contains($clean, '..')) {
            $fs = dirname(__DIR__, 2) . '/server/public' . $clean;
            if (is_file($fs) && !str_ends_with($clean, '.svg')) {
                $info = @getimagesize($fs);
                if (is_array($info) && $info[0] > 0 && $info[1] > 0) {
                    return $cache[$clean] = [(int) $info[0], (int) $info[1]];
                }
            }
            return $cache[$clean] = [800, 800];
        }
        if (str_starts_with($clean, '/covers/') && !str_contains($clean, '..')) {
            $fs = dirname(__DIR__, 2) . '/server/public' . $clean;
            if (is_file($fs)) {
                $info = @getimagesize($fs);
                if (is_array($info) && $info[0] > 0 && $info[1] > 0) {
                    return $cache[$clean] = [(int) $info[0], (int) $info[1]];
                }
            }
        }
        return $cache[$clean] = [240, 336];
    }

    public static function webpAlternate(string $urlPath): ?string
    {
        static $cache = [];
        $clean = strtok($urlPath, '?') ?: '';
        if (array_key_exists($clean, $cache)) {
            return $cache[$clean];
        }
        if (str_starts_with($clean, '/covers/') && !str_contains($clean, '..') && preg_match('/\.(?:jpe?g|png)$/i', $clean)) {
            $webpPath = preg_replace('/\.(?:jpe?g|png)$/i', '.webp', $clean);
            $fs = dirname(__DIR__, 2) . '/server/public' . $webpPath;
            return $cache[$clean] = is_file($fs) ? $webpPath : null;
        }
        return $cache[$clean] = null;
    }

    private function product(array $row): array
    {
        $data = json_decode($row['catalog'], true, 32, JSON_THROW_ON_ERROR);
        $id = $row['id'];
        $image = $row['cover_path'];
        $original = $data['originalPrice'];
        return [...$data, 'id'=>$id, 'slug'=>$id, 'authorId'=>$id, 'supplier'=>$data['publisher'],
            'title'=>$row['title'], 'price'=>$row['price'], 'stock'=>$row['stock'], 'soldCount'=>$row['sold_count'],
            'coverImage'=>$image, 'thumbnails'=>[$image], 'discountPercent'=>$original > $row['price'] ?
                (int) round(100 * (1 - $row['price'] / $original)) : 0,
            'publicationYear'=>(int) substr($row['created_at'] ?? '', 0, 4),
            'format'=> match ($data['categoryName'] ?? '') {
                'Mô Hình - Đồ Chơi' => 'Mô hình sưu tầm / Lắp ráp',
                'Văn Phòng Phẩm' => 'Dụng cụ học tập chính hãng',
                default => 'Bìa mềm',
            },
            'language'=> ($data['categoryName'] ?? '') === 'Mô Hình - Đồ Chơi' ? 'Đa ngôn ngữ / Chính hãng' : 'Tiếng Việt',
            'rating'=>0, 'reviewCount'=>0, 'pages'=>0, 'dimensions'=>'', 'weight'=>0, 'isNewRelease'=>true,
            'shortDescription'=>mb_substr($data['description'], 0, 100), 'source'=>'catalog-api'];
    }

    public function save(?string $id, array $data): array
    {
        $details = [];
        foreach (['author'=>160, 'publisher'=>160, 'isbn'=>40, 'categoryId'=>80, 'categoryName'=>160, 'description'=>6000] as $key=>$limit) {
            $details[$key] = Http::text($data[$key] ?? null, $limit, $key === 'description' ? 0 : 1);
        }
        if (!preg_match('/^[a-zA-Z0-9_-]+$/D', $details['categoryId'])) Http::invalid();
        foreach (['price'=>100000000, 'originalPrice'=>100000000, 'stock'=>1000000] as $key=>$limit) {
            if (!is_int($data[$key] ?? null) || $data[$key] < 0 || $data[$key] > $limit) Http::invalid();
        }
        $details['originalPrice'] = $data['originalPrice'];
        $title = Http::text($data['title'] ?? null, 160);
        $cover = $data['cover'] ?? null;
        if ($cover !== null) {
            $binary = is_string($cover) && strlen($cover) <= 600000 ? base64_decode($cover, true) : false;
            $image = $binary === false ? false : @getimagesizefromstring($binary);
            if (!$image || $image[2] !== IMAGETYPE_JPEG || base64_encode($binary) !== $cover
                || !str_ends_with($binary, "\xff\xd9") || $image[0] > 4096 || $image[1] > 4096) {
                throw new ApiError(400, 'INVALID_COVER', 'Ảnh bìa không hợp lệ. Vui lòng chọn lại ảnh.');
            }
        }
        if ($id === null && $cover === null) throw new ApiError(400, 'COVER_REQUIRED', 'Vui lòng chọn ảnh bìa.');
        $json = json_encode($details, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
        return $this->db->write(function () use ($id, $data, $title, $json, $cover): array {
            if ($id === null) {
                $id = 'book-' . bin2hex(random_bytes(16));
                $path = '/api/catalog/books/' . $id . '/cover';
                $this->db->run('INSERT INTO books(id,title,price,stock,cover_path,cover_base64,catalog,created_at) VALUES(?,?,?,?,?,?,?,?)',
                    [$id, $title, $data['price'], $data['stock'], $path, $cover, $json, gmdate(DATE_ATOM)]);
            } else {
                $previous = $this->book($id);
                if (!$previous) $this->missing();
                $expected = $data['expectedStock'] ?? null;
                if (!is_int($expected) || $expected < 0 || $expected > 1000000) Http::invalid('Vui lòng mở lại sản phẩm để chỉnh sửa.');
                $changesStock = $data['stock'] !== $expected;
                if ($changesStock && $previous['stock'] !== $expected) {
                    throw new ApiError(409, 'STOCK_CHANGED', 'Tồn kho đã thay đổi. Hãy tải lại trang trước khi sửa.');
                }
                $path = $cover === null ? $previous['cover_path'] :
                    '/api/catalog/books/' . $id . '/cover?v=' . bin2hex(random_bytes(8));
                $this->db->run('UPDATE books SET title=?,price=?,stock=?,catalog=?,cover_path=?,cover_base64=? WHERE id=?',
                    [$title, $data['price'], $changesStock ? $data['stock'] : $previous['stock'], $json, $path,
                        $cover ?? $previous['cover_base64'], $id]);
            }
            return $this->product($this->book($id));
        });
    }

    public function remove(string $id): void
    {
        if (!$this->db->run('UPDATE books SET active=0 WHERE id=? AND active=1', [$id])->rowCount()) {
            $this->missing();
        }
    }

    public function restore(string $id): void
    {
        if (!$this->db->run('UPDATE books SET active=1 WHERE id=? AND active=0', [$id])->rowCount()) {
            $this->missing();
        }
    }

    public function changeVisibility(string $operation, array $ids): void
    {
        if (!in_array($operation, ['remove', 'restore'], true) || !array_is_list($ids) || !$ids || count($ids) > 50) {
            Http::invalid('Hãy chọn từ 1 đến 50 sản phẩm để ẩn hoặc khôi phục.');
        }
        $ids = array_map(static fn(mixed $id): string => Http::text($id, 80), $ids);
        if (count(array_unique($ids)) !== count($ids)) {
            Http::invalid('Danh sách sản phẩm bị trùng.');
        }
        $this->db->write(function () use ($operation, $ids): void {
            foreach ($ids as $id) {
                if ($operation === 'remove') {
                    $this->remove($id);
                } else {
                    $this->restore($id);
                }
            }
        });
    }

    public function bulkUpdateInventory(string $operation, array $ids, mixed $value): int
    {
        if (!in_array($operation, ['set_stock', 'adjust_stock', 'set_category'], true) || !array_is_list($ids) || !$ids || count($ids) > 50) {
            Http::invalid('Hãy chọn từ 1 đến 50 sản phẩm để cập nhật theo nhóm.');
        }
        $ids = array_map(static fn(mixed $id): string => Http::text($id, 80), $ids);
        if (count(array_unique($ids)) !== count($ids)) {
            Http::invalid('Danh sách sản phẩm bị trùng.');
        }

        if ($operation === 'set_category') {
            $catName = Http::text($value, 160);
            $allowedCats = array_values(self::categorySlugMap());
            if (!in_array($catName, $allowedCats, true)) {
                Http::invalid('Danh mục đích không hợp lệ.');
            }
            $catId = 'cat-' . substr(hash('sha256', mb_strtolower($catName, 'UTF-8')), 0, 16);
            return $this->db->write(function () use ($ids, $catName, $catId): int {
                foreach ($ids as $id) {
                    $row = $this->db->one('SELECT id, catalog FROM books WHERE id=?', [$id]);
                    if (!$row) {
                        $this->missing();
                    }
                    $det = self::details($row);
                    $det['categoryName'] = $catName;
                    $det['categoryId'] = $catId;
                    $this->db->run(
                        'UPDATE books SET catalog=? WHERE id=?',
                        [json_encode($det, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE), $id]
                    );
                }
                return count($ids);
            });
        }

        $num = filter_var($value, FILTER_VALIDATE_INT);
        if ($num === false) {
            Http::invalid('Số lượng tồn kho không hợp lệ.');
        }
        if ($operation === 'set_stock' && ($num < 0 || $num > 1000000)) {
            Http::invalid('Số lượng tồn kho phải từ 0 đến 1.000.000.');
        }
        if ($operation === 'adjust_stock' && ($num === 0 || abs($num) > 100000)) {
            Http::invalid('Mức điều chỉnh tồn kho phải khác 0 và trong phạm vi ±100.000.');
        }

        return $this->db->write(function () use ($operation, $ids, $num): int {
            foreach ($ids as $id) {
                $row = $this->db->one('SELECT id, stock FROM books WHERE id=?', [$id]);
                if (!$row) {
                    $this->missing();
                }
                $nextStock = $operation === 'set_stock' ? $num : max(0, min(1000000, (int) $row['stock'] + $num));
                $this->db->run('UPDATE books SET stock=? WHERE id=?', [$nextStock, $id]);
            }
            return count($ids);
        });
    }

    public function purge(string $id): void
    {
        $this->db->write(function () use ($id): void {
            $book = $this->db->one('SELECT active FROM books WHERE id=?', [$id]);
            if (!$book) $this->missing();
            if ($book['active']) {
                throw new ApiError(409, 'PRODUCT_ACTIVE', 'Hãy ẩn sản phẩm trước khi xóa vĩnh viễn.');
            }
            // Hủy đơn chưa hoàn tất có thể cần hoàn lại tồn kho.
            if ($this->db->one("SELECT 1 FROM orders o, json_each(o.payload, '$.order.items') item
                WHERE json_extract(o.payload, '$.order.status') NOT IN ('completed', 'cancelled')
                AND json_extract(item.value, '$.bookId')=? LIMIT 1", [$id])) {
                throw new ApiError(409, 'PRODUCT_IN_ORDER', 'Sản phẩm còn trong đơn hàng đang xử lý. Hãy giữ sản phẩm ở trạng thái ẩn.');
            }
            $this->db->run('DELETE FROM books WHERE id=? AND active=0', [$id]);
        });
    }

    private function deleteProductRow(string $id): void
    {
        $book = $this->db->one('SELECT id, title FROM books WHERE id=?', [$id]);
        if (!$book) {
            $this->missing();
        }
        if ($this->db->one("SELECT 1 FROM orders o, json_each(o.payload, '$.order.items') item
            WHERE json_extract(o.payload, '$.order.status') NOT IN ('completed', 'cancelled')
            AND json_extract(item.value, '$.bookId')=? LIMIT 1", [$id])) {
            throw new ApiError(409, 'PRODUCT_IN_ORDER', 'Sản phẩm “' . $book['title'] . '” còn nằm trong đơn hàng đang xử lý. Hãy hoàn tất hoặc hủy đơn trước khi xóa.');
        }
        $this->db->run('DELETE FROM wishlists WHERE book_id=?', [$id]);
        $this->db->run('DELETE FROM book_reviews WHERE book_id=?', [$id]);
        $this->db->run('DELETE FROM books WHERE id=?', [$id]);
    }

    public function deleteProduct(string $id): void
    {
        $this->db->write(function () use ($id): void {
            $this->deleteProductRow($id);
        });
    }

    public function bulkDeleteProducts(array $ids): int
    {
        if (!array_is_list($ids) || !$ids || count($ids) > 50) {
            Http::invalid('Hãy chọn từ 1 đến 50 sản phẩm để xóa.');
        }
        $cleanIds = array_map(static fn(mixed $id): string => Http::text($id, 80), $ids);
        if (count(array_unique($cleanIds)) !== count($cleanIds)) {
            Http::invalid('Danh sách sản phẩm cần xóa bị trùng.');
        }
        return $this->db->write(function () use ($cleanIds): int {
            foreach ($cleanIds as $id) {
                $this->deleteProductRow($id);
            }
            return count($cleanIds);
        });
    }

    public function ratingMap(array $bookIds): array
    {
        $cleanIds = array_values(array_unique(array_filter(array_map('strval', $bookIds))));
        if ($cleanIds === []) {
            return [];
        }
        $placeholders = implode(',', array_fill(0, count($cleanIds), '?'));
        $rows = $this->db->run(
            "SELECT book_id, COUNT(*) AS count, ROUND(AVG(rating), 1) AS avg FROM book_reviews WHERE book_id IN ($placeholders) GROUP BY book_id",
            $cleanIds
        )->fetchAll();
        $map = [];
        foreach ($rows as $row) {
            $map[(string) $row['book_id']] = [
                'average' => (float) $row['avg'],
                'count' => (int) $row['count'],
            ];
        }
        return $map;
    }

    public function bookReviews(string $bookId, int $limit = 30): array
    {
        $rows = $this->db->run(
            'SELECT id, reviewer_name, rating, comment, verified_purchase, created_at FROM book_reviews WHERE book_id=? ORDER BY created_at DESC LIMIT ?',
            [$bookId, $limit]
        )->fetchAll();
        $agg = $this->db->one(
            'SELECT COUNT(*) AS count, ROUND(AVG(rating), 1) AS avg FROM book_reviews WHERE book_id=?',
            [$bookId]
        );
        $dist = [5 => 0, 4 => 0, 3 => 0, 2 => 0, 1 => 0];
        $distRows = $this->db->run('SELECT rating, COUNT(*) AS c FROM book_reviews WHERE book_id=? GROUP BY rating', [$bookId])->fetchAll();
        foreach ($distRows as $dr) {
            $star = (int) ($dr['rating'] ?? 0);
            if (isset($dist[$star])) {
                $dist[$star] = (int) $dr['c'];
            }
        }
        return [
            'average' => (float) ($agg['avg'] ?? 0),
            'count' => (int) ($agg['count'] ?? 0),
            'distribution' => $dist,
            'items' => array_map(static fn(array $r): array => [
                'id' => $r['id'],
                'name' => $r['reviewer_name'],
                'rating' => (int) $r['rating'],
                'comment' => $r['comment'],
                'verifiedPurchase' => ((int) $r['verified_purchase']) === 1,
                'createdAt' => $r['created_at'],
            ], $rows),
        ];
    }

    public function addReview(string $bookId, ?string $customerId, string $reviewerName, int $rating, string $comment): array
    {
        if (!$this->book($bookId)) {
            $this->missing();
        }
        if ($rating < 1 || $rating > 5) {
            Http::invalid('Số sao đánh giá phải từ 1 đến 5.');
        }
        $name = Http::text($reviewerName, 60, 2);
        $body = Http::text($comment, 1000, 10);
        $verified = 0;
        if ($customerId !== null) {
            $bought = $this->db->one(
                "SELECT id FROM orders WHERE customer_id=? AND instr(payload, ?)>0 AND json_extract(payload, '$.order.status') != 'cancelled' LIMIT 1",
                [$customerId, '"' . $bookId . '"']
            );
            if ($bought) {
                $verified = 1;
            }
        }
        $id = bin2hex(random_bytes(16));
        $now = gmdate(DATE_ATOM);
        $this->db->run(
            'INSERT INTO book_reviews(id, book_id, customer_id, reviewer_name, rating, comment, verified_purchase, created_at) VALUES(?,?,?,?,?,?,?,?)',
            [$id, $bookId, $customerId, $name, $rating, $body, $verified, $now]
        );
        return [
            'review' => [
                'id' => $id,
                'name' => $name,
                'rating' => $rating,
                'comment' => $body,
                'verifiedPurchase' => $verified === 1,
                'createdAt' => $now,
            ],
            'summary' => $this->bookReviews($bookId),
        ];
    }

    public function sameSeries(string $title, string $category, string $excludeId, int $limit = 6): array
    {
        $base = trim($title);
        $base = preg_replace('/\s*(?:[-–—|:]\s*|\()?(?:Tập|Vol\.?|Quyển|Phần)\s*\d+.*$/iu', '', $base) ?? $base;
        $base = preg_replace('/\s*[-–—:]\s*[^-–—:]{4,}$/u', '', $base) ?? $base;
        $base = trim($base, " \t\n\r\0\x0B-:()");
        if (mb_strlen($base, 'UTF-8') < 4 || mb_strtolower($base, 'UTF-8') === mb_strtolower(trim($title), 'UTF-8')) {
            return ['seriesTitle' => '', 'books' => []];
        }
        $rows = $this->db->run(
            'SELECT id,title,price,stock,sold_count,cover_path,catalog,created_at FROM books WHERE active=1 AND id!=? AND instr(sachhay_lower(title), sachhay_lower(?))>0 ORDER BY title ASC LIMIT ?',
            [$excludeId, $base, $limit]
        )->fetchAll();
        if (count($rows) === 0 && str_contains($title, ':')) {
            $colonBase = trim(explode(':', $title, 2)[0]);
            if (mb_strlen($colonBase, 'UTF-8') >= 5) {
                $rows = $this->db->run(
                    'SELECT id,title,price,stock,sold_count,cover_path,catalog,created_at FROM books WHERE active=1 AND id!=? AND instr(sachhay_lower(title), sachhay_lower(?))>0 ORDER BY title ASC LIMIT ?',
                    [$excludeId, $colonBase, $limit]
                )->fetchAll();
                if ($rows !== []) {
                    $base = $colonBase;
                }
            }
        }
        return ['seriesTitle' => $rows !== [] ? $base : '', 'books' => $rows];
    }

    public function freeshipSuggestions(int $remaining, array $excludeIds = [], int $limit = 4): array
    {
        if ($remaining <= 0) {
            return [];
        }
        $cleanEx = array_values(array_filter(array_map('strval', $excludeIds)));
        $notIn = $cleanEx !== [] ? (' AND id NOT IN (' . implode(',', array_fill(0, count($cleanEx), '?')) . ')') : '';
        $minP = max(1000, $remaining - 12000);
        $maxP = $remaining + 65000;
        $rows = $this->db->run(
            "SELECT id,title,price,stock,sold_count,cover_path,catalog FROM books
             WHERE active=1 AND stock>0$notIn AND price BETWEEN ? AND ?
             ORDER BY CASE WHEN cover_path LIKE '/%' THEN 0 ELSE 1 END, CASE WHEN price>=? THEN 0 ELSE 1 END, abs(price-?) ASC, sold_count DESC LIMIT ?",
            [...$cleanEx, $minP, $maxP, $remaining, $remaining, $limit]
        )->fetchAll();
        if (count($rows) < $limit) {
            $seen = array_merge($cleanEx, array_column($rows, 'id'));
            $seenSql = $seen !== [] ? (' AND id NOT IN (' . implode(',', array_fill(0, count($seen), '?')) . ')') : '';
            $extra = $this->db->run(
                "SELECT id,title,price,stock,sold_count,cover_path,catalog FROM books
                 WHERE active=1 AND stock>0$seenSql ORDER BY CASE WHEN cover_path LIKE '/%' THEN 0 ELSE 1 END, abs(price-?) ASC, price ASC, sold_count DESC LIMIT ?",
                [...$seen, $remaining, $limit - count($rows)]
            )->fetchAll();
            $rows = array_merge($rows, $extra);
        }
        return $rows;
    }

    public function byIds(array $ids): array
    {
        $clean = [];
        foreach ($ids as $raw) {
            if (is_string($raw) && preg_match('/^[a-zA-Z0-9_-]{1,80}$/D', $raw) && !in_array($raw, $clean, true)) {
                $clean[] = $raw;
                if (count($clean) >= 40) break;
            }
        }
        if ($clean === []) {
            return [];
        }
        $placeholders = implode(',', array_fill(0, count($clean), '?'));
        $rows = $this->db->run(
            "SELECT id,title,price,stock,sold_count,cover_path,catalog,created_at FROM books WHERE active=1 AND id IN ($placeholders)",
            $clean
        )->fetchAll();
        $ratings = $this->ratingMap(array_column($rows, 'id'));
        $byId = [];
        foreach ($rows as $row) {
            $item = $this->product($row);
            $r = $ratings[$row['id']] ?? ['average' => 0, 'count' => 0];
            $item['rating'] = $r['average'];
            $item['reviewCount'] = $r['count'];
            $byId[$row['id']] = $item;
        }
        $ordered = [];
        foreach ($clean as $id) {
            if (isset($byId[$id])) {
                $ordered[] = $byId[$id];
            }
        }
        return $ordered;
    }

    public function getWishlistIds(string $customerId): array
    {
        return $this->db->run(
            'SELECT w.book_id FROM wishlists w INNER JOIN books b ON b.id=w.book_id WHERE w.customer_id=? AND b.active=1 ORDER BY w.created_at DESC',
            [$customerId]
        )->fetchAll(PDO::FETCH_COLUMN);
    }

    public function toggleWishlist(string $customerId, string $bookId): bool
    {
        if (!$this->book($bookId)) {
            $this->missing();
        }
        return $this->db->write(function () use ($customerId, $bookId): bool {
            $exists = $this->db->one('SELECT 1 AS ok FROM wishlists WHERE customer_id=? AND book_id=?', [$customerId, $bookId]);
            if ($exists) {
                $this->db->run('DELETE FROM wishlists WHERE customer_id=? AND book_id=?', [$customerId, $bookId]);
                return false;
            }
            $this->db->run('INSERT INTO wishlists VALUES(?,?,?)', [$customerId, $bookId, gmdate(DATE_ATOM)]);
            return true;
        });
    }

    public function syncWishlist(string $customerId, array $guestIds): array
    {
        $now = gmdate(DATE_ATOM);
        foreach (array_slice($guestIds, 0, 40) as $bid) {
            if (is_string($bid) && preg_match('/^[a-zA-Z0-9_-]{1,80}$/D', $bid) && $this->book($bid)) {
                $this->db->run('INSERT OR IGNORE INTO wishlists VALUES(?,?,?)', [$customerId, $bid, $now]);
            }
        }
        return $this->getWishlistIds($customerId);
    }

    /**
     * Chuẩn hóa một dòng sản phẩm mô hình thành item cho bàn xoay 3D WebGL.
     *
     * @return array<string,mixed>
     */
    public function build3dShowcaseItem(array $row, ?string $pairedMangaTitle = null): array
    {
        $d = self::details($row);
        $pairedId = trim((string) ($d['pairedMangaId'] ?? ''));
        if ($pairedId !== '' && $pairedMangaTitle === null) {
            $mRow = $this->db->one('SELECT title FROM books WHERE id=? AND active=1', [$pairedId]);
            $pairedMangaTitle = $mRow ? (string) $mRow['title'] : '';
        }
        $accessories = is_array($d['accessories'] ?? null) && $d['accessories'] !== []
            ? array_values(array_map('strval', $d['accessories']))
            : [
                'Chi tiết đúc sắc nét chính hãng ' . ($d['publisher'] ?? 'Bandai / Keeppley'),
                'Sơn phủ bền màu chống ố, khớp nối & đế trưng bày chuẩn xác',
                'Hộp màu nguyên seal kèm khay bảo vệ chống sốc đa lớp',
            ];
        $hotspots = is_array($d['hotspots'] ?? null) && $d['hotspots'] !== []
            ? $d['hotspots']
            : [
                'head' => 'Độ hoàn thiện bề mặt và đường nét chi tiết chính hãng của ' . $row['title'] . '.',
                'weapon' => 'Cấu trúc phụ kiện và khớp nối tinh xảo, bắt sáng đẹp dưới đèn bàn trưng bày.',
                'base' => 'Đế trưng bày cân bằng trọng tâm ổn định, phù hợp đặt cạnh kệ sách & góc làm việc.',
            ];

        return [
            'id' => (string) $row['id'],
            'title' => (string) $row['title'],
            'price' => (int) $row['price'],
            'originalPrice' => (int) ($d['originalPrice'] ?? 0),
            'stock' => (int) ($row['stock'] ?? 0),
            'coverImage' => (string) ($row['cover_path'] ?? ''),
            'franchise' => (string) ($d['franchise'] ?? ($d['author'] ?? 'Mô Hình Sưu Tầm')),
            'scale' => (string) ($d['scale'] ?? 'Collector Grade'),
            'heightCm' => (int) ($d['heightCm'] ?? 18),
            'studio' => (string) ($d['studio'] ?? ($d['publisher'] ?? 'Chính hãng')),
            'publisher' => (string) ($d['publisher'] ?? ''),
            'material' => (string) ($d['material'] ?? 'PVC & ABS nguyên sinh cao cấp'),
            'isbn' => (string) ($d['isbn'] ?? $row['id']),
            'model3dPreset' => (string) ($d['model3dPreset'] ?? 'gundam'),
            'pairedMangaId' => $pairedId,
            'pairedMangaTitle' => (string) ($pairedMangaTitle ?? ''),
            'accessories' => $accessories,
            'hotspots' => $hotspots,
        ];
    }

    /**
     * Lấy danh sách mô hình Anime 3D cho Studio Xoay 360° tại /mo-hinh & /danh-muc/manga-comic.
     *
     * @return list<array<string,mixed>>
     */
    public function animeShowcaseItems(string $franchise = '', int $limit = 12): array
    {
        $rows = $this->db->run(
            "SELECT b.id, b.title, b.price, b.stock, b.sold_count, b.cover_path, b.catalog,
                    m.title AS paired_manga_title
             FROM books b
             LEFT JOIN books m ON m.id = json_extract(b.catalog, '$.pairedMangaId') AND m.active = 1
             WHERE b.active = 1 AND json_extract(b.catalog, '$.model3dPreset') IS NOT NULL
             ORDER BY CASE b.id
                 WHEN 'book-418' THEN 1
                 WHEN 'book-415' THEN 2
                 WHEN 'book-413' THEN 3
                 WHEN 'book-416' THEN 4
                 WHEN 'book-419' THEN 5
                 WHEN 'book-414' THEN 6
                 ELSE 10 END, b.sold_count DESC
             LIMIT ?",
            [$limit]
        )->fetchAll();

        if ($franchise !== '') {
            $keywords = self::franchiseKeywords($franchise);
            $filtered = array_values(array_filter($rows, static function (array $r) use ($keywords): bool {
                $hay = mb_strtolower($r['title'] . ' ' . ($r['catalog'] ?? ''), 'UTF-8');
                foreach ($keywords as $kw) {
                    if (str_contains($hay, mb_strtolower($kw, 'UTF-8'))) {
                        return true;
                    }
                }
                return false;
            }));
            if ($filtered !== []) {
                $rows = $filtered;
            } elseif ($franchise === 'Gundam') {
                $gundamRows = $this->db->run(
                    "SELECT id, title, price, stock, sold_count, cover_path, catalog, '' AS paired_manga_title
                     FROM books
                     WHERE active=1 AND json_extract(catalog,'$.categoryName')=?
                       AND instr(sachhay_lower(title), 'gundam')>0
                     ORDER BY sold_count DESC LIMIT 6",
                    [self::TOY_CATEGORY]
                )->fetchAll();
                if ($gundamRows !== []) {
                    $rows = $gundamRows;
                }
            }
        }

        return array_map(
            fn(array $r): array => $this->build3dShowcaseItem($r, (string) ($r['paired_manga_title'] ?? '')),
            $rows
        );
    }

    /**
     * Gợi ý chéo 2 chiều giữa Truyện Tranh Manga <-> Mô Hình Anime 3D cùng bộ phim.
     *
     * @return list<array<string,mixed>>
     */
    public function crossoverItemsForBook(array $book, array $details, int $limit = 4): array
    {
        $cat = (string) ($details['categoryName'] ?? '');
        if ($cat !== self::TOY_CATEGORY && $cat !== 'Manga - Comic') {
            return [];
        }

        $targetCat = ($cat === self::TOY_CATEGORY) ? 'Manga - Comic' : self::TOY_CATEGORY;
        $hay = mb_strtolower($book['title'] . ' ' . ($details['franchise'] ?? ''), 'UTF-8');
        $matchedFranchise = '';
        foreach (['One Piece', '7 Viên Ngọc Rồng', 'Thám Tử Lừng Danh Conan', 'Thanh Gươm Diệt Quỷ', 'Chú Thuật Hồi Chiến', 'Naruto', 'Doraemon'] as $frKey) {
            foreach (self::franchiseKeywords($frKey) as $kw) {
                if (str_contains($hay, mb_strtolower($kw, 'UTF-8'))) {
                    $matchedFranchise = $frKey;
                    break 2;
                }
            }
        }

        $rows = [];
        $seen = [(string) $book['id']];

        if ($cat === self::TOY_CATEGORY && !empty($details['pairedMangaId'])) {
            $paired = $this->book((string) $details['pairedMangaId']);
            if ($paired) {
                $rows[] = $paired;
                $seen[] = (string) $paired['id'];
            }
        } elseif ($cat === 'Manga - Comic') {
            $directFigs = $this->db->run(
                "SELECT id,title,price,stock,sold_count,cover_path,catalog,created_at FROM books
                 WHERE active=1 AND json_extract(catalog,'$.pairedMangaId')=? ORDER BY sold_count DESC LIMIT ?",
                [$book['id'], $limit]
            )->fetchAll();
            foreach ($directFigs as $df) {
                $rows[] = $df;
                $seen[] = (string) $df['id'];
            }
        }

        if (count($rows) < $limit && $matchedFranchise !== '') {
            $kws = self::franchiseKeywords($matchedFranchise);
            $orParts = [];
            $args = [$targetCat];
            foreach ($kws as $kw) {
                $orParts[] = "instr(sachhay_lower(title || ' ' || coalesce(catalog,'')), sachhay_lower(?))>0";
                $args[] = $kw;
            }
            $notIn = implode(',', array_fill(0, count($seen), '?'));
            $more = $this->db->run(
                "SELECT id,title,price,stock,sold_count,cover_path,catalog,created_at FROM books
                 WHERE active=1 AND json_extract(catalog,'$.categoryName')=?
                   AND (" . implode(' OR ', $orParts) . ")
                   AND id NOT IN ($notIn)
                 ORDER BY CASE WHEN json_extract(catalog,'$.model3dPreset') IS NOT NULL THEN 0 ELSE 1 END, sold_count DESC LIMIT ?",
                [...$args, ...$seen, $limit - count($rows)]
            )->fetchAll();
            foreach ($more as $m) {
                $rows[] = $m;
                $seen[] = (string) $m['id'];
            }
        }

        if (count($rows) < $limit) {
            $notIn = implode(',', array_fill(0, count($seen), '?'));
            $fallback = $this->db->run(
                "SELECT id,title,price,stock,sold_count,cover_path,catalog,created_at FROM books
                 WHERE active=1 AND json_extract(catalog,'$.categoryName')=? AND id NOT IN ($notIn)
                 ORDER BY CASE WHEN json_extract(catalog,'$.model3dPreset') IS NOT NULL THEN 0 ELSE 1 END, sold_count DESC LIMIT ?",
                [$targetCat, ...$seen, $limit - count($rows)]
            )->fetchAll();
            $rows = array_merge($rows, $fallback);
        }

        return $rows;
    }

    private function missing(): never
    {
        throw new ApiError(404, 'PRODUCT_NOT_FOUND', 'Không tìm thấy sản phẩm.');
    }
}
