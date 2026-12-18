<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') exit;

require_once __DIR__ . '/../php-mvc/Models/Env.php';
require_once __DIR__ . '/../php-mvc/Http.php';
require_once __DIR__ . '/../php-mvc/Models/Database.php';
require_once __DIR__ . '/../php-mvc/Models/Catalog.php';
require_once __DIR__ . '/../php-mvc/Models/BookSearchIndex.php';

function assertQueryCheck(bool $ok, string $message): void
{
    if (!$ok) {
        throw new RuntimeException($message);
    }
}

// 1. Tạo DB tạm trên ổ đĩa tạm trong phiên test để đo chính xác số câu SQL của GET / khi DB đã khởi tạo (warm DB)
$tmpDbFile = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'sachhay-test-queries-' . bin2hex(random_bytes(6)) . '.sqlite';
try {
    assertQueryCheck(putenv('SACHHAY_DB_FILE=' . $tmpDbFile) && Env::get('SACHHAY_DB_FILE') === $tmpDbFile, 'Không gán được tệp SQLite tạm.');

    // Lần mở đầu tiên tự động cài schema + seed demo books lên version 5
    $bootDb = new Database();
    $verRow = $bootDb->one('SELECT version FROM schema_ready LIMIT 1');
    assertQueryCheck(((int) ($verRow['version'] ?? 0)) >= 5, 'Schema SQLite phải đạt tối thiểu version 5.');
    unset($bootDb);

    // 2. Mở kết nối mới mô phỏng đúng 1 request GET / hoàn chỉnh
    $db = new Database();
    $catalog = new Catalog($db);
    $homeData = $catalog->homeBundle(null);
    $totalSqlWithPragmas = $db->queryCount + $db->execCount;

    assertQueryCheck(
        $db->queryCount <= 8 && $totalSqlWithPragmas <= 8,
        "GET / vượt ngân sách SQL: queryCount={$db->queryCount}, totalWithPragmas={$totalSqlWithPragmas} (mục tiêu <= 8)."
    );
    assertQueryCheck(!empty($homeData['homeShelves']) && count($homeData['homeShelves']) >= 3, 'homeBundle() phải trả về đầy đủ các kệ sách trang chủ.');
    assertQueryCheck(!empty($homeData['catCountMap']) && !empty($homeData['catTopIds']), 'homeBundle() phải gom sẵn thống kê Bento danh mục.');
    assertQueryCheck(is_array($homeData['pairOffers']), 'homeBundle() phải trả về danh sách voucher mini-game mà không query ở View.');

    // 3. Kiểm tra tìm kiếm tiếng Việt không dấu (sachhay_search + BookSearchIndex::suggest)
    $browseNhaGia = $catalog->browse('nha gia kim');
    assertQueryCheck($browseNhaGia['total'] >= 1, 'Catalog::browse("nha gia kim") phải tìm thấy sách tiếng Việt có dấu.');

    $searchIdx = new BookSearchIndex($db);
    $suggestions = BookSearchIndex::suggest($searchIdx->getIndexedBooks(), 'nha gia', 6);
    assertQueryCheck(count($suggestions) >= 1, 'BookSearchIndex::suggest("nha gia") phải trả về gợi ý tức thì.');
    $firstSuggest = $suggestions[0];
    assertQueryCheck(
        isset($firstSuggest['id'], $firstSuggest['title'], $firstSuggest['priceFormatted'], $firstSuggest['url']),
        'Cấu trúc JSON gợi ý tìm kiếm thiếu trường bắt buộc.'
    );

    // 4. Kiểm tra các bộ lọc khoảng giá, giảm giá, còn hàng & không đếm dư khi $withCount = false
    $under100 = $catalog->browse('', '', 'price', 1, ['inStock' => true, 'discount' => true, 'maxPrice' => 100000, 'perPage' => 12]);
    foreach ($under100['books'] as $bk) {
        $det = Catalog::details($bk);
        assertQueryCheck((int) $bk['price'] <= 100000, 'Bộ lọc maxPrice=100000 trả về sách vượt giá.');
        assertQueryCheck((int) $bk['stock'] > 0, 'Bộ lọc inStock trả về sách hết hàng.');
        assertQueryCheck(((int) ($det['originalPrice'] ?? 0)) > (int) $bk['price'], 'Bộ lọc discount trả về sách không giảm giá.');
    }

    $beforeFast = $db->queryCount;
    $fastShelf = $catalog->browse('', 'Văn Học', 'popular', 1, ['perPage' => 5], false);
    $afterFast = $db->queryCount;
    assertQueryCheck(($afterFast - $beforeFast) === 1, 'Catalog::browse(..., withCount: false) chỉ được chạy đúng 1 câu SELECT.');
    assertQueryCheck(count($fastShelf['books']) <= 5, 'perPage=5 phải giới hạn tối đa 5 cuốn.');

    unset($searchIdx, $catalog, $db);
    echo "OK — kiểm tra truy vấn trang chủ ({$totalSqlWithPragmas} SQL <= 8), tìm kiếm không dấu & bộ lọc danh mục.\n";
} finally {
    foreach (['', '-wal', '-shm'] as $suffix) {
        if (is_file($tmpDbFile . $suffix)) {
            @unlink($tmpDbFile . $suffix);
        }
    }
}
