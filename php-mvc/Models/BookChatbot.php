<?php
declare(strict_types=1);

final class BookChatbot
{
    private const CACHE_TTL_SECONDS = 600;

    /** @var list<array<string, mixed>>|null */
    private static ?array $memoryIndex = null;
    private static int $memoryExpiresAt = 0;
    private static int $memoryDbMtime = 0;

    private const VIETNAMESE_MAP = [
        'à'=>'a','á'=>'a','ạ'=>'a','ả'=>'a','ã'=>'a',
        'â'=>'a','ầ'=>'a','ấ'=>'a','ậ'=>'a','ẩ'=>'a','ẫ'=>'a',
        'ă'=>'a','ằ'=>'a','ắ'=>'a','ặ'=>'a','ẳ'=>'a','ẵ'=>'a',
        'è'=>'e','é'=>'e','ẹ'=>'e','ẻ'=>'e','ẽ'=>'e',
        'ê'=>'e','ề'=>'e','ế'=>'e','ệ'=>'e','ể'=>'e','ễ'=>'e',
        'ì'=>'i','í'=>'i','ị'=>'i','ỉ'=>'i','ĩ'=>'i',
        'ò'=>'o','ó'=>'o','ọ'=>'o','ỏ'=>'o','õ'=>'o',
        'ô'=>'o','ồ'=>'o','ố'=>'o','ộ'=>'o','ổ'=>'o','ỗ'=>'o',
        'ơ'=>'o','ờ'=>'o','ớ'=>'o','ợ'=>'o','ở'=>'o','ỡ'=>'o',
        'ù'=>'u','ú'=>'u','ụ'=>'u','ủ'=>'u','ũ'=>'u',
        'ư'=>'u','ừ'=>'u','ứ'=>'u','ự'=>'u','ử'=>'u','ữ'=>'u',
        'ỳ'=>'y','ý'=>'y','ỵ'=>'y','ỷ'=>'y','ỹ'=>'y',
        'đ'=>'d',
        'À'=>'a','Á'=>'a','Ạ'=>'a','Ả'=>'a','Ã'=>'a',
        'Â'=>'a','Ầ'=>'a','Ấ'=>'a','Ậ'=>'a','Ẩ'=>'a','Ẫ'=>'a',
        'Ă'=>'a','Ằ'=>'a','Ắ'=>'a','Ặ'=>'a','Ẳ'=>'a','Ẵ'=>'a',
        'È'=>'e','É'=>'e','Ẹ'=>'e','Ẻ'=>'e','Ẽ'=>'e',
        'Ê'=>'e','Ề'=>'e','Ế'=>'e','Ệ'=>'e','Ể'=>'e','Ễ'=>'e',
        'Ì'=>'i','Í'=>'i','Ị'=>'i','Ỉ'=>'i','Ĩ'=>'i',
        'Ò'=>'o','Ó'=>'o','Ọ'=>'o','Ỏ'=>'o','Õ'=>'o',
        'Ô'=>'o','Ồ'=>'o','Ố'=>'o','Ộ'=>'o','Ổ'=>'o','Ỗ'=>'o',
        'Ơ'=>'o','Ờ'=>'o','Ớ'=>'o','Ợ'=>'o','Ở'=>'o','Ỡ'=>'o',
        'Ù'=>'u','Ú'=>'u','Ụ'=>'u','Ủ'=>'u','Ũ'=>'u',
        'Ư'=>'u','Ừ'=>'u','Ứ'=>'u','Ự'=>'u','Ử'=>'u','Ữ'=>'u',
        'Ỳ'=>'y','Ý'=>'y','Ỵ'=>'y','Ỷ'=>'y','Ỹ'=>'y',
        'Đ'=>'d',
    ];

    private const STOP_WORDS = [
        'la','va','cua','cho','voi','nhung','cac','mot','nhu','khi','thi','ma','o','tai','tu',
        'sach','cuon','bo','tap','truyen','tim','goi','y','tu','van','giup','minh','toi','em','anh','chi',
        'shop','nha','cua','hang','co','khong','nao','gi','hay','tot','nhat','moi','bat','dau','nguoi',
        'hoc','doc','ve','muon','can','xin','chao','ad','admin','ơi','oi','nhe','nha','a','ạ','vậy','vay',
        'duoc','khac','them','vai','quyen','ban','gia','bao','nhieu',
    ];

    /** @var array<string, list<string>> */
    private const TOPIC_CATEGORY_KEYWORDS = [
        'Sách Kinh Tế' => [
            'kinh doanh','kinh te','khoi nghiep','lam giau','tai chinh','dau tu','chung khoan',
            'marketing','ban hang','quan tri','lanh dao','startup','tien bac','doanh nghiep','ceo','quan ly',
        ],
        'Tâm Lý - Kỹ Năng' => [
            'tam ly','ky nang','giao tiep','thoi quen','phat trien ban than','chua lanh','cam xuc',
            'tu duy','song dep','ung xu','thuyet phuc','tap trung','tu tin','hanh phuc','thien',
        ],
        'Văn Học' => [
            'van hoc','tieu thuyet','truyen ngan','tinh cam','lang man','kinh dien','trinh tham',
            'tan van','tho','van chuong','cam dong',
        ],
        'Manga - Comic' => [
            'manga','truyen tranh','comic','anime','shonen','hanh dong','phieu luu','one piece',
            'conan','naruto','doraemon','dragon ball',
        ],
        'Sách Thiếu Nhi' => [
            'thieu nhi','tre em','cho be','co tich','mau giao','tuoi tho','be yeu','truyen ke',
        ],
        'Sách Ngoại Văn' => [
            'ngoai van','tieng anh','english','ielts','toeic','nguyen ban','sach anh',
        ],
        'Sách Giáo Khoa' => [
            'giao khoa','on thi','bai tap','tham khao','hoc sinh','thpt','thcs','luyen thi',
        ],
        'Văn Phòng Phẩm' => [
            'van phong pham','but','so tay','vo ghi','giay note','dung cu hoc tap','but bi','highlight',
        ],
    ];

    public function __construct(private Database $db) {}

    public static function normalize(string $s): string
    {
        if ($s === '') {
            return '';
        }
        $mapped = strtr($s, self::VIETNAMESE_MAP);
        $lower = mb_strtolower($mapped, 'UTF-8');
        $stripped = preg_replace('/\p{Mn}+/u', '', $lower) ?? $lower;
        $ascii = preg_replace('/[^a-z0-9\s]+/', ' ', $stripped) ?? $stripped;
        $collapsed = preg_replace('/\s+/', ' ', $ascii) ?? $ascii;
        return trim($collapsed);
    }

    /**
     * Bước 1: Lớp lấy dữ liệu sách duy nhất getBooks() chuẩn hóa cấu trúc từ kho thật.
     *
     * @return list<array<string, mixed>>
     */
    public function getBooks(): array
    {
        $rows = $this->db->run(
            'SELECT id, title, price, stock, sold_count, cover_path, catalog FROM books WHERE active=1 ORDER BY sold_count DESC, id ASC'
        )->fetchAll();

        $books = [];
        foreach ($rows as $row) {
            $details = [];
            if (!empty($row['catalog']) && is_string($row['catalog'])) {
                try {
                    $decoded = json_decode($row['catalog'], true, 16, JSON_THROW_ON_ERROR);
                    if (is_array($decoded)) {
                        $details = $decoded;
                    }
                } catch (Throwable) {
                    $details = [];
                }
            }
            $id = (string) $row['id'];
            $price = (int) $row['price'];
            $originalPrice = (int) ($details['originalPrice'] ?? $price);
            $author = trim((string) ($details['author'] ?? ''));
            $category = trim((string) ($details['categoryName'] ?? ''));
            $description = trim((string) ($details['description'] ?? ''));

            $books[] = [
                'id' => $id,
                'title' => (string) $row['title'],
                'author' => $author !== '' ? $author : 'Nhiều tác giả',
                'url' => '/books/' . rawurlencode($id),
                'price' => $price,
                'priceFormatted' => number_format($price, 0, ',', '.') . ' ₫',
                'originalPrice' => $originalPrice > $price ? $originalPrice : $price,
                'image' => (string) $row['cover_path'],
                'category' => $category,
                'description' => $description,
                'inStock' => ((int) $row['stock']) > 0,
                'soldCount' => (int) ($row['sold_count'] ?? 0),
            ];
        }
        return $books;
    }

    /**
     * Bước 2: Tạo sẵn chỉ mục tìm kiếm không dấu cho toàn bộ sách và cache 10 phút.
     *
     * @param list<array<string, mixed>> $books
     * @return list<array<string, mixed>>
     */
    public static function indexBooks(array $books): array
    {
        $indexed = [];
        foreach ($books as $b) {
            $t = self::normalize((string) $b['title']);
            $a = self::normalize((string) $b['author']);
            $c = self::normalize((string) ($b['category'] ?? ''));
            $d = self::normalize(mb_substr((string) ($b['description'] ?? ''), 0, 260, 'UTF-8'));
            $b['_t'] = $t;
            $b['_tw'] = $t !== '' ? explode(' ', $t) : [];
            $b['_a'] = $a;
            $b['_aw'] = $a !== '' ? explode(' ', $a) : [];
            $b['_c'] = $c;
            $b['_s'] = trim($t . ' ' . $a . ' ' . $c);
            $b['_d'] = $d;
            $indexed[] = $b;
        }
        return $indexed;
    }

    /**
     * Lấy chỉ mục sách đã cache (5-10 phút + tự làm mới ngay khi DB thay đổi).
     *
     * @return list<array<string, mixed>>
     */
    public function getIndexedBooks(): array
    {
        $now = time();
        $dbFile = Env::get('SACHHAY_DB_FILE') ?: dirname(__DIR__) . '/storage/sachhay.sqlite';
        $dbMtime = max(
            is_file($dbFile) ? (int) @filemtime($dbFile) : 0,
            is_file($dbFile . '-wal') ? (int) @filemtime($dbFile . '-wal') : 0
        );

        if (self::$memoryIndex !== null && $now < self::$memoryExpiresAt && self::$memoryDbMtime === $dbMtime) {
            return self::$memoryIndex;
        }

        $cacheFile = dirname(__DIR__) . '/storage/books-suggest-cache.json';
        if (is_file($cacheFile) && is_readable($cacheFile)) {
            $raw = @file_get_contents($cacheFile);
            if (is_string($raw) && $raw !== '') {
                $cached = json_decode($raw, true);
                if (
                    is_array($cached)
                    && (int) ($cached['expiresAt'] ?? 0) > $now
                    && (int) ($cached['dbMtime'] ?? -1) === $dbMtime
                    && isset($cached['items']) && is_array($cached['items'])
                ) {
                    self::$memoryIndex = $cached['items'];
                    self::$memoryExpiresAt = (int) $cached['expiresAt'];
                    self::$memoryDbMtime = $dbMtime;
                    return self::$memoryIndex;
                }
            }
        }

        $indexed = self::indexBooks($this->getBooks());
        $expiresAt = $now + self::CACHE_TTL_SECONDS;
        self::$memoryIndex = $indexed;
        self::$memoryExpiresAt = $expiresAt;
        self::$memoryDbMtime = $dbMtime;

        @file_put_contents(
            $cacheFile,
            json_encode([
                'expiresAt' => $expiresAt,
                'dbMtime' => $dbMtime,
                'items' => $indexed,
            ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            LOCK_EX
        );

        return $indexed;
    }

    /**
     * Bước 2: Thuật toán gợi ý tức thì (không dấu, một phần từ khóa, sai chính tả nhẹ 1-2 ký tự).
     *
     * @param list<array<string, mixed>> $index
     * @return list<array<string, mixed>>
     */
    public static function suggest(array $index, string $query, int $limit = 8): array
    {
        $trimmed = mb_substr(trim($query), 0, 100, 'UTF-8');
        $q = self::normalize($trimmed);
        if ($q === '') {
            return [];
        }
        $limit = max(1, min(12, $limit));
        $words = explode(' ', $q);
        $scored = [];

        foreach ($index as $b) {
            $t = (string) $b['_t'];
            $a = (string) $b['_a'];
            $s = (string) $b['_s'];
            /** @var list<string> $tw */
            $tw = $b['_tw'];
            /** @var list<string> $aw */
            $aw = $b['_aw'];

            $score = 0.0;
            if ($t !== '' && str_starts_with($t, $q)) {
                $score = 100.0;
            } elseif ($t !== '' && (str_contains(' ' . $t, ' ' . $q) || self::anyWordStartsWith($tw, $q))) {
                $score = 80.0;
            } elseif (self::allWordsContained($words, $t)) {
                $score = 60.0;
            } elseif ($a !== '' && (str_contains($a, $q) || (count($words) > 1 && self::allWordsContained($words, $a)))) {
                $score = 40.0;
            } elseif ($s !== '' && (str_contains($s, $q) || (count($words) > 1 && self::allWordsContained($words, $s)))) {
                $score = 20.0;
            } elseif (self::isFuzzyTypoMatch($q, $words, $t, $tw, $aw)) {
                $score = 10.0;
            }

            if ($score > 0.0) {
                if (!empty($b['inStock'])) {
                    $score += 5.0;
                }
                $sold = (int) ($b['soldCount'] ?? 0);
                if ($sold > 0) {
                    $score += min(4.0, log10($sold + 1));
                }
                $scored[] = ['score' => $score, 'book' => $b];
            }
        }

        usort($scored, static fn(array $x, array $y): int => $y['score'] <=> $x['score']);

        $result = [];
        foreach (array_slice($scored, 0, $limit) as $entry) {
            $result[] = self::publicBook($entry['book']);
        }
        return $result;
    }

    /**
     * @param array<string, mixed> $b
     * @return array<string, mixed>
     */
    public static function publicBook(array $b): array
    {
        return [
            'id' => $b['id'],
            'title' => $b['title'],
            'author' => $b['author'],
            'price' => $b['price'],
            'priceFormatted' => $b['priceFormatted'],
            'originalPrice' => $b['originalPrice'],
            'image' => $b['image'],
            'url' => $b['url'],
            'category' => $b['category'],
            'inStock' => $b['inStock'],
        ];
    }

    /**
     * @param list<string> $words
     */
    private static function anyWordStartsWith(array $words, string $prefix): bool
    {
        foreach ($words as $w) {
            if ($w !== '' && str_starts_with($w, $prefix)) {
                return true;
            }
        }
        return false;
    }

    /**
     * @param list<string> $needles
     */
    private static function allWordsContained(array $needles, string $haystack): bool
    {
        if ($haystack === '' || $needles === []) {
            return false;
        }
        foreach ($needles as $w) {
            if ($w === '' || !str_contains($haystack, $w)) {
                return false;
            }
        }
        return true;
    }

    /**
     * Kiểm tra gõ sai nhẹ 1-2 ký tự bằng khoảng cách Levenshtein.
     *
     * @param list<string> $qWords
     * @param list<string> $titleWords
     * @param list<string> $authorWords
     */
    private static function isFuzzyTypoMatch(
        string $q,
        array $qWords,
        string $titleNorm,
        array $titleWords,
        array $authorWords
    ): bool {
        $qLen = strlen($q);
        if ($qLen < 3 || $qLen > 60) {
            return false;
        }

        // So khớp trực tiếp với phần đầu của tên sách
        if ($titleNorm !== '' && $qLen >= 4) {
            $prefix = substr($titleNorm, 0, min(strlen($titleNorm), $qLen));
            $maxDist = $qLen >= 6 ? 2 : 1;
            if (abs(strlen($prefix) - $qLen) <= $maxDist && levenshtein($q, $prefix) <= $maxDist) {
                return true;
            }
        }

        $candidates = array_merge($titleWords, $authorWords);
        if ($candidates === []) {
            return false;
        }

        $maxTotalEdits = count($qWords) >= 3 ? 1 : 2;
        $totalEdits = 0;
        foreach ($qWords as $qw) {
            $wLen = strlen($qw);
            if ($wLen === 0) {
                continue;
            }
            if ($wLen <= 2) {
                $exactShort = false;
                foreach ($candidates as $cw) {
                    if (str_starts_with($cw, $qw)) {
                        $exactShort = true;
                        break;
                    }
                }
                if (!$exactShort) {
                    return false;
                }
                continue;
            }

            $allowed = $wLen >= 5 ? 2 : 1;
            $best = 99;
            foreach ($candidates as $cw) {
                if ($cw === '') {
                    continue;
                }
                if (str_starts_with($cw, $qw)) {
                    $best = 0;
                    break;
                }
                $dFull = levenshtein($qw, $cw);
                if ($dFull < $best) {
                    $best = $dFull;
                }
                if ($wLen >= 4 && strlen($cw) > $wLen) {
                    $dSub = levenshtein($qw, substr($cw, 0, $wLen));
                    if ($dSub < $best) {
                        $best = $dSub;
                    }
                }
                if ($best === 0) {
                    break;
                }
            }
            if ($best > $allowed) {
                return false;
            }
            $totalEdits += $best;
            if ($totalEdits > $maxTotalEdits) {
                return false;
            }
        }

        return $totalEdits > 0 && $totalEdits <= $maxTotalEdits;
    }

    /**
     * Bước 4 (RAG): Tìm 5-8 sách thật phù hợp nhất với câu hỏi tư vấn của khách.
     *
     * @param list<array<string, mixed>> $index
     * @param list<array{role:string, content:string}> $history
     * @return list<array<string, mixed>>
     */
    public function retrieveRelevantBooks(array $index, string $userMessage, array $history = [], int $limit = 8): array
    {
        $byId = [];
        foreach ($index as $b) {
            $byId[(string) $b['id']] = $b;
        }

        $scores = [];
        // 1. Ưu tiên khớp trực tiếp từ suggest() trên câu vừa hỏi
        $direct = self::suggest($index, $userMessage, $limit);
        foreach ($direct as $rank => $pub) {
            $id = (string) $pub['id'];
            $scores[$id] = ($scores[$id] ?? 0.0) + (200.0 - $rank * 8.0);
        }

        // Mở rộng ngữ cảnh nhẹ từ câu trước nếu câu hiện tại rất ngắn (vd: "còn cuốn nào rẻ hơn không?")
        $combinedQuery = $userMessage;
        $normCurrent = self::normalize($userMessage);
        if (mb_strlen($normCurrent, 'UTF-8') < 28 && count($history) >= 2) {
            $prevUsers = [];
            for ($i = count($history) - 2; $i >= 0 && count($prevUsers) < 1; $i--) {
                if ($history[$i]['role'] === 'user') {
                    $prevUsers[] = $history[$i]['content'];
                }
            }
            if ($prevUsers !== []) {
                $combinedQuery .= ' ' . implode(' ', $prevUsers);
            }
        }

        $qNorm = self::normalize($combinedQuery);
        $matchedCategories = [];
        foreach (self::TOPIC_CATEGORY_KEYWORDS as $catName => $kwList) {
            foreach ($kwList as $kw) {
                if (str_contains($qNorm, $kw)) {
                    $matchedCategories[$catName] = true;
                    break;
                }
            }
        }

        // Phát hiện nhu cầu về sách bán chạy / cho người mới / giá mềm
        $wantsPopular = (bool) preg_match('/\b(ban chay|noi bat|hot|pho bien|moi bat dau|nen doc|goi y|de doc|nhap mon)\b/', $qNorm);
        $maxBudget = null;
        if (preg_match('/(?:duoi|nho hon|tiet kiem|re|<)\s*(\d{2,3})\s*(?:k|nghin|ngan)/', $qNorm, $pm)) {
            $maxBudget = ((int) $pm[1]) * 1000;
        } elseif (str_contains($qNorm, 'gia re') || str_contains($qNorm, 're hon')) {
            $maxBudget = 75000;
        }

        // Tách từ khóa có nghĩa (bỏ stop words)
        $rawTokens = array_values(array_filter(
            explode(' ', self::normalize($userMessage)),
            static fn(string $w): bool => strlen($w) >= 2 && !in_array($w, self::STOP_WORDS, true)
        ));

        foreach ($index as $b) {
            $id = (string) $b['id'];
            $add = 0.0;

            if ($matchedCategories !== [] && isset($matchedCategories[(string) $b['category']])) {
                $add += 45.0;
            }

            foreach ($rawTokens as $tk) {
                if (strlen($tk) < 3) {
                    continue;
                }
                if (str_contains(' ' . $b['_t'], ' ' . $tk)) {
                    $add += 28.0;
                } elseif (str_contains(' ' . $b['_a'], ' ' . $tk)) {
                    $add += 24.0;
                } elseif (str_contains((string) $b['_c'], $tk)) {
                    $add += 14.0;
                } elseif (str_contains((string) $b['_d'], $tk)) {
                    $add += 9.0;
                }
            }

            if ($maxBudget !== null) {
                if ((int) $b['price'] <= $maxBudget && ($add > 0.0 || $matchedCategories !== [] || $wantsPopular)) {
                    $add += 22.0;
                } elseif ((int) $b['price'] > $maxBudget) {
                    $add -= 18.0;
                }
            }

            if ($wantsPopular && ($matchedCategories === [] || isset($matchedCategories[(string) $b['category']]))) {
                $add += min(30.0, ((int) $b['soldCount']) / 180.0);
            }

            if ($add > 0.0) {
                if (!empty($b['inStock'])) {
                    $add += 6.0;
                }
                $add += min(5.0, log10(max(1, ((int) $b['soldCount']) + 1)));
                $scores[$id] = ($scores[$id] ?? 0.0) + $add;
            }
        }

        // Nếu câu hỏi chung chung (vd: "tư vấn sách hay cho mình") chưa khớp từ khóa cụ thể -> lấy top sách bán chạy đa dạng thể loại
        if ($scores === [] && ($wantsPopular || $rawTokens === [])) {
            $seenCat = [];
            foreach ($index as $b) {
                if (empty($b['inStock'])) {
                    continue;
                }
                $cat = (string) $b['category'];
                if (($seenCat[$cat] ?? 0) >= 2) {
                    continue;
                }
                $seenCat[$cat] = ($seenCat[$cat] ?? 0) + 1;
                $scores[(string) $b['id']] = 50.0 + min(10.0, log10(max(1, ((int) $b['soldCount']) + 1)));
                if (count($scores) >= $limit) {
                    break;
                }
            }
        }

        arsort($scores);
        $found = [];
        foreach (array_slice(array_keys($scores), 0, $limit) as $id) {
            if (isset($byId[$id])) {
                $found[] = $byId[$id];
            }
        }
        return $found;
    }

    /**
     * Ẩn thông tin cá nhân nhạy cảm (SĐT, email, số thẻ) trước khi gửi tới dịch vụ AI bên ngoài.
     */
    public static function scrubPii(string $text): string
    {
        $text = preg_replace('/[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}/u', '[đã ẩn email]', $text) ?? $text;
        $text = preg_replace('/\b(?:\d[ -]*?){13,19}\b/u', '[đã ẩn số thẻ]', $text) ?? $text;
        $text = preg_replace('/(?:\+?84|0)(?:[\s.-]*\d){8,10}\b/u', '[đã ẩn SĐT]', $text) ?? $text;
        return $text;
    }

    /**
     * Bước 4: Xử lý hội thoại tư vấn AI với RAG trên dữ liệu sách thật + dự phòng đa nhà cung cấp.
     *
     * @param array<string, mixed> $payload
     * @return array{reply: string, books: list<array<string, mixed>>, provider: string}
     */
    public function chat(array $payload): array
    {
        $rawMessages = $payload['messages'] ?? null;
        if (!is_array($rawMessages) || $rawMessages === []) {
            Http::invalid('Vui lòng nhập nội dung câu hỏi.');
        }

        $history = [];
        foreach (array_slice($rawMessages, -8) as $m) {
            if (!is_array($m)) {
                continue;
            }
            $role = ($m['role'] ?? 'user') === 'assistant' ? 'assistant' : 'user';
            $content = trim((string) ($m['content'] ?? ''));
            if ($content === '') {
                continue;
            }
            $content = self::scrubPii(mb_substr($content, 0, 1000, 'UTF-8'));
            $history[] = ['role' => $role, 'content' => $content];
        }

        $lastUser = '';
        for ($i = count($history) - 1; $i >= 0; $i--) {
            if ($history[$i]['role'] === 'user') {
                $lastUser = $history[$i]['content'];
                break;
            }
        }
        if ($lastUser === '') {
            Http::invalid('Vui lòng nhập câu hỏi cần tư vấn.');
        }

        $index = $this->getIndexedBooks();
        $found = $this->retrieveRelevantBooks($index, $lastUser, $history, 8);

        $catalogLines = [];
        foreach ($found as $b) {
            $desc = mb_substr((string) ($b['description'] ?? ''), 0, 150, 'UTF-8');
            $stockText = !empty($b['inStock']) ? 'Còn hàng' : 'Tạm hết hàng';
            $catalogLines[] = sprintf(
                '[[%s]] %s - Tác giả: %s - Giá: %s - Thể loại: %s - %s - %s',
                $b['id'],
                $b['title'],
                $b['author'],
                $b['priceFormatted'],
                $b['category'] ?: 'Sách',
                $stockText,
                $desc
            );
        }
        $catalogBlock = $catalogLines !== []
            ? implode("\n", $catalogLines)
            : '(chưa tìm thấy sách khớp trong kho)';

        $system = $this->buildSystemPrompt($catalogBlock);
        [$rawReply, $provider] = $this->dispatchAiProviders($system, $history, $payload, $index, $found, $lastUser);

        $byId = [];
        foreach ($index as $b) {
            $byId[(string) $b['id']] = $b;
        }

        $matchedBooks = [];
        $seenIds = [];
        if (preg_match_all('/\[\[\s*([a-zA-Z0-9_-]{1,64})\s*\]\]/u', $rawReply, $matches)) {
            foreach ($matches[1] as $bookId) {
                if (isset($byId[$bookId]) && !isset($seenIds[$bookId])) {
                    $seenIds[$bookId] = true;
                    $matchedBooks[] = self::publicBook($byId[$bookId]);
                    if (count($matchedBooks) >= 4) {
                        break;
                    }
                }
            }
        }

        // Thay [[id]]: nếu AI dùng [[id]] thay cho tên sách thì điền tên sách thật vào câu; nếu đã viết tên sách ngay trước đó thì bỏ mã [[id]]; nếu id lạ không tồn tại thì xóa sạch
        $cleanReply = preg_replace_callback(
            '/\[\[\s*([a-zA-Z0-9_-]{0,64})\s*\]\]/u',
            static function (array $m) use ($byId, $rawReply): string {
                $id = $m[1] ?? '';
                if ($id === '' || !isset($byId[$id])) {
                    return '';
                }
                $title = (string) $byId[$id]['title'];
                $pos = strpos($rawReply, $m[0]);
                if ($pos !== false) {
                    $before = substr($rawReply, max(0, $pos - 180), min(180, $pos));
                    $titleNorm = self::normalize($title);
                    $shortTitleNorm = explode(' ', $titleNorm);
                    $headNorm = implode(' ', array_slice($shortTitleNorm, 0, min(3, count($shortTitleNorm))));
                    if ($headNorm !== '' && str_contains(self::normalize($before), $headNorm)) {
                        return '';
                    }
                }
                return '“' . $title . '”';
            },
            $rawReply
        ) ?? $rawReply;
        $cleanReply = preg_replace('/\[\[[^\]]*\]\]/u', '', $cleanReply) ?? $cleanReply;
        $cleanReply = preg_replace('~https?://\S+~iu', '', $cleanReply) ?? $cleanReply;
        $cleanReply = preg_replace('/[ \t]+([,.;:!?])/u', '$1', $cleanReply) ?? $cleanReply;
        $cleanReply = preg_replace('/[ \t]{2,}/u', ' ', $cleanReply) ?? $cleanReply;
        $cleanReply = preg_replace("/\n{3,}/u", "\n\n", trim($cleanReply)) ?? trim($cleanReply);

        if ($cleanReply === '') {
            $cleanReply = $matchedBooks !== []
                ? 'Mình gợi ý cho bạn các đầu sách phù hợp đang có tại Sách Hay bên dưới nhé:'
                : 'Hiện nhà sách Sách Hay chưa tìm thấy đầu sách khớp với yêu cầu này. Bạn có thể cho mình biết thêm thể loại hoặc tác giả bạn yêu thích không?';
        }

        return [
            'reply' => $cleanReply,
            'books' => $matchedBooks,
            'provider' => $provider,
        ];
    }

    private function buildSystemPrompt(string $catalogBlock): string
    {
        return <<<PROMPT
Bạn là trợ lý tư vấn sách của cửa hàng Sách Hay. Trả lời bằng tiếng Việt, thân thiện, tự nhiên, ngắn gọn (tối đa 5-6 câu).

Quy tắc bắt buộc:
- CHỈ gợi ý sách có trong DANH_MỤC bên dưới. Tuyệt đối KHÔNG bịa tên sách, tác giả, giá hay đường dẫn link.
- Nếu khách hỏi đích danh một cuốn sách hoặc tác giả mà tên đó KHÔNG xuất hiện trong DANH_MỤC bên dưới, bạn PHẢI nói thẳng là hiện tại cửa hàng Sách Hay chưa có cuốn đó và hỏi thêm sở thích của khách (có thể gợi ý tối đa 2 cuốn gần chủ đề nhất trong DANH_MỤC nếu thực sự liên quan).
- Khi nhắc tới sách trong DANH_MỤC, LUÔN ghi kèm mã sách theo đúng dạng [[id]] (ví dụ: [[book-03]]) ngay sau tên sách để hệ thống tự động gắn thẻ sản phẩm và đường dẫn thật. Tuyệt đối không tự viết URL hay đường dẫn.
- Gợi ý tối đa 3 cuốn mỗi lần, nêu lý do ngắn gọn vì sao cuốn đó hợp với nhu cầu của khách.
- Nếu câu hỏi không liên quan đến sách hoặc mua sắm tại Sách Hay (freeship đơn từ 250.000 ₫, đổi trả lỗi in ấn trong 7 ngày), hãy nhẹ nhàng đưa cuộc trò chuyện quay về chủ đề sách.
- Không hỏi và không ghi nhận thông tin cá nhân nhạy cảm (số điện thoại, địa chỉ, số thẻ).

DANH_MỤC:
{$catalogBlock}
PROMPT;
    }

    /**
     * Gọi Gemini làm chính -> dự phòng sang Groq -> OpenRouter -> Tư vấn thông minh nội bộ trên kho sách thật.
     *
     * @param list<array{role:string, content:string}> $history
     * @param array<string, mixed> $payload
     * @param list<array<string, mixed>> $index
     * @param list<array<string, mixed>> $found
     * @return array{0: string, 1: string}
     */
    private function dispatchAiProviders(
        string $system,
        array $history,
        array $payload,
        array $index,
        array $found,
        string $lastUser
    ): array {
        // Chỉ cho phép mô phỏng lỗi nhà cung cấp chính khi bật rõ APP_DEBUG=1 ở môi trường phát triển cục bộ
        $simulatePrimaryDown = false;
        if (
            Env::get('APP_DEBUG') === '1'
            && in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true)
            && empty($_SERVER['HTTP_CF_RAY'])
            && empty($_SERVER['HTTP_X_FORWARDED_PROTO'])
            && (($_SERVER['HTTP_X_SACHHAY_SIMULATE_PRIMARY_DOWN'] ?? '') === '1' || !empty($payload['_simulatePrimaryDown']))
        ) {
            $simulatePrimaryDown = true;
        }

        $geminiKey = $simulatePrimaryDown ? 'INVALID_TEST_KEY' : Env::get('GEMINI_API_KEY');
        if ($geminiKey !== '') {
            $configuredModel = Env::get('GEMINI_MODEL', 'gemini-3.5-flash-lite');
            if (preg_match('/^gemini-(1\.5|2\.0|2\.5)/i', $configuredModel)) {
                $configuredModel = 'gemini-4-hydrogen';
            }
            $modelsToTry = array_values(array_unique([$configuredModel, 'gemini-4-hydrogen']));
            if ($simulatePrimaryDown) {
                $modelsToTry = [$configuredModel];
            }
            foreach ($modelsToTry as $model) {
                try {
                    $text = $this->callGemini($geminiKey, $model, $system, $history);
                    if (trim($text) !== '') {
                        return [$text, 'gemini'];
                    }
                } catch (Throwable $e) {
                    error_log('Sách Hay AI (Gemini ' . $model . '): ' . $e->getMessage());
                }
            }
        }

        $groqKey = Env::get('GROQ_API_KEY');
        if ($groqKey !== '') {
            $groqModel = Env::get('GROQ_MODEL', 'llama-3.3-70b-versatile');
            try {
                $text = $this->callOpenAiCompatible(
                    'https://api.groq.com/openai/v1/chat/completions',
                    $groqKey,
                    $groqModel,
                    $system,
                    $history
                );
                if (trim($text) !== '') {
                    return [$text, 'groq'];
                }
            } catch (Throwable $e) {
                error_log('Sách Hay AI (Groq): ' . $e->getMessage());
            }
        }

        $openRouterKey = Env::get('OPENROUTER_API_KEY');
        if ($openRouterKey !== '') {
            $openRouterModel = Env::get('OPENROUTER_MODEL', 'meta-llama/llama-3.3-70b-instruct:free');
            try {
                $text = $this->callOpenAiCompatible(
                    'https://openrouter.ai/api/v1/chat/completions',
                    $openRouterKey,
                    $openRouterModel,
                    $system,
                    $history
                );
                if (trim($text) !== '') {
                    return [$text, 'openrouter'];
                }
            } catch (Throwable $e) {
                error_log('Sách Hay AI (OpenRouter): ' . $e->getMessage());
            }
        }

        return [$this->buildLocalAdvisorReply($index, $found, $lastUser), 'local-catalog'];
    }

    /**
     * Chế độ tư vấn thông minh nội bộ (hoạt động ngay cả khi máy mới tải từ GitHub chưa cấu hình API key trong .env).
     * Chỉ gợi ý 100% sách có thật trong kho SQLite của Sách Hay, kèm thẻ sản phẩm và đường dẫn thật.
     *
     * @param list<array<string, mixed>> $index
     * @param list<array<string, mixed>> $found
     */
    private function buildLocalAdvisorReply(array $index, array $found, string $userMessage): string
    {
        $qNorm = self::normalize($userMessage);

        // 1. Hỏi chính sách giao hàng / đổi trả / thanh toán
        if (preg_match('/\b(freeship|phi ship|giao hang|van chuyen|doi tra|hoan tien|thanh toan|cod|chuyen khoan)\b/', $qNorm)) {
            $top = [];
            foreach ($index as $b) {
                if (!empty($b['inStock'])) {
                    $top[] = $b;
                    if (count($top) >= 2) {
                        break;
                    }
                }
            }
            $extra = '';
            if ($top !== []) {
                $tags = array_map(static fn(array $b): string => '“' . $b['title'] . '” [[' . $b['id'] . ']]', $top);
                $extra = ' Nhân tiện, bạn có thể tham khảo các tựa sách bán chạy nhất như ' . implode(' và ', $tags) . ' bên dưới nhé!';
            }
            return 'Tại Sách Hay, đơn hàng từ 250.000 ₫ được miễn phí giao hàng toàn quốc, hỗ trợ đổi trả trong 7 ngày nếu có lỗi in ấn và thanh toán linh hoạt qua COD hoặc chuyển khoản VietQR.' . $extra;
        }

        // 2. Chào hỏi xã giao ngắn
        if (preg_match('/^(xin chao|chao|chao shop|chao ad|hello|hi|alo|hey)(\s+shop|\s+ad|\s+ban)?$/', $qNorm)) {
            $picks = [];
            foreach ($index as $b) {
                if (!empty($b['inStock'])) {
                    $picks[] = $b;
                    if (count($picks) >= 3) {
                        break;
                    }
                }
            }
            $lines = ['Chào bạn! Mình là trợ lý tư vấn của nhà sách Sách Hay. Bạn đang tìm sách theo chủ đề, tác giả hay mức giá nào?'];
            if ($picks !== []) {
                $names = array_map(static fn(array $b): string => '“' . $b['title'] . '” [[' . $b['id'] . ']]', $picks);
                $lines[] = 'Trong lúc chọn, bạn có thể xem thử các tựa sách bán chạy nhất hiện nay: ' . implode(', ', $names) . '.';
            }
            return implode(' ', $lines);
        }

        // 3. Kiểm tra câu hỏi tìm đích danh cuốn sách ("có bán cuốn X không", "cửa hàng có X không")
        $asksAvailability = (bool) preg_match('/\b(co ban|co cuon|co sach|co bo|con hang|co khong|tim cuon)\b/', $qNorm);
        $directMatches = self::suggest($index, $userMessage, 4);
        $meaningfulTokens = array_values(array_filter(
            explode(' ', $qNorm),
            static fn(string $w): bool => strlen($w) >= 3 && !in_array($w, self::STOP_WORDS, true)
        ));

        $hasCategoryKeyword = false;
        foreach (self::TOPIC_CATEGORY_KEYWORDS as $kwList) {
            foreach ($kwList as $kw) {
                if (str_contains($qNorm, $kw)) {
                    $hasCategoryKeyword = true;
                    break 2;
                }
            }
        }

        $hasStrongTitleOrAuthorHit = false;
        if ($directMatches !== []) {
            $topBook = $directMatches[0];
            $topNorm = self::normalize($topBook['title'] . ' ' . $topBook['author']);
            $matchedCount = 0;
            foreach ($meaningfulTokens as $tk) {
                if (str_contains($topNorm, $tk)) {
                    $matchedCount++;
                }
            }
            if ($meaningfulTokens === [] || $matchedCount >= max(1, (int) ceil(count($meaningfulTokens) * 0.5))) {
                $hasStrongTitleOrAuthorHit = true;
            }
        }

        if ($asksAvailability && !$hasStrongTitleOrAuthorHit) {
            if ($hasCategoryKeyword && $found !== []) {
                $alt = array_slice($found, 0, 2);
                $altDesc = array_map(
                    static fn(array $b): string => sprintf('“%s” [[%s]] (%s)', $b['title'], $b['id'], $b['priceFormatted']),
                    $alt
                );
                return 'Hiện tại cửa hàng Sách Hay chưa có đầu sách bạn vừa hỏi trong kho. Nếu bạn quan tâm chủ đề này, bạn có thể tham khảo ' . implode(' hoặc ', $altDesc) . ' bên dưới nhé!';
            }
            return 'Hiện tại cửa hàng Sách Hay chưa có đầu sách bạn vừa hỏi trong kho. Bạn có thể chia sẻ thêm thể loại yêu thích (Văn học, Kinh tế, Kỹ năng sống, Truyện tranh...) để mình gợi ý cuốn phù hợp đang có sẵn nhé!';
        }

        // 4. Nếu chưa tìm được cuốn nào khớp từ khóa -> lấy top sách bán chạy còn hàng
        $picks = array_slice($found, 0, 3);
        if ($picks === []) {
            foreach ($index as $b) {
                if (!empty($b['inStock'])) {
                    $picks[] = $b;
                    if (count($picks) >= 3) {
                        break;
                    }
                }
            }
            if ($picks === []) {
                return 'Hiện nhà sách Sách Hay chưa tìm thấy đầu sách khớp với yêu cầu này. Bạn hãy thử cho mình biết thể loại (Văn học, Kinh tế, Kỹ năng sống, Truyện tranh, Thiếu nhi...) mà bạn muốn đọc nhé!';
            }
            $items = array_map(
                static fn(array $b): string => sprintf('“%s” [[%s]] của %s (%s)', $b['title'], $b['id'], $b['author'], $b['priceFormatted']),
                $picks
            );
            return 'Hiện mình chưa tìm thấy tên sách khớp chính xác với từ khóa của bạn trong kho Sách Hay. Bạn có thể cho mình biết thêm thể loại yêu thích, hoặc tham khảo các tựa sách nổi bật đang có sẵn: ' . implode('; ', $items) . '.';
        }

        // 5. Tư vấn tự nhiên tối đa 3 cuốn phù hợp nhất kèm lý do từ dữ liệu thật
        $bullets = [];
        foreach ($picks as $b) {
            $cat = trim((string) ($b['category'] ?? ''));
            $desc = trim((string) ($b['description'] ?? ''));
            $sold = (int) ($b['soldCount'] ?? 0);
            $isBoilerplate = (bool) preg_match('/^Tác phẩm (chất lượng|xuất sắc|tiêu biểu|đặc sắc)/u', $desc);
            $reason = '';
            if ($desc !== '' && !$isBoilerplate) {
                $firstSentence = preg_split('/(?<=[.!?])\s+/u', $desc, 2)[0] ?? $desc;
                $reason = mb_substr(trim($firstSentence), 0, 110, 'UTF-8');
                if (mb_strlen($firstSentence, 'UTF-8') > 110) {
                    $reason = rtrim($reason, " ,;.") . '...';
                }
            } else {
                $parts = [];
                if ($cat !== '') {
                    $parts[] = 'thuộc mục ' . $cat;
                }
                if ($sold > 0) {
                    $parts[] = 'đã bán ' . number_format($sold, 0, ',', '.') . ' bản';
                }
                $reason = $parts !== [] ? ucfirst(implode(', ', $parts)) . '.' : '';
            }
            $line = sprintf(
                '• “%s” [[%s]] (%s — %s)',
                $b['title'],
                $b['id'],
                $b['author'],
                $b['priceFormatted']
            );
            if ($reason !== '') {
                $line .= ': ' . $reason;
            }
            $bullets[] = $line;
        }

        return "Dựa trên kho sách hiện có của Sách Hay, mình gợi ý cho bạn các tựa sách phù hợp nhất:\n"
            . implode("\n", $bullets)
            . "\nBạn bấm vào thẻ sách bên dưới để xem chi tiết hoặc nhắn thêm sở thích để mình lọc kỹ hơn nhé!";
    }

    /**
     * Gọi Google Gemini Interactions API (hiện đại, store=false bảo vệ quyền riêng tư).
     *
     * @param list<array{role:string, content:string}> $history
     */
    private function callGemini(string $apiKey, string $model, string $system, array $history): string
    {
        $transcript = [];
        foreach (array_slice($history, 0, -1) as $turn) {
            $speaker = $turn['role'] === 'assistant' ? 'Trợ lý Sách Hay' : 'Khách hàng';
            $transcript[] = $speaker . ': ' . $turn['content'];
        }
        $latest = $history[count($history) - 1]['content'];
        $inputText = $transcript !== []
            ? "Ngữ cảnh cuộc trò chuyện gần đây:\n" . implode("\n", $transcript) . "\n\nTin nhắn mới nhất của khách hàng:\n" . $latest
            : $latest;

        $body = json_encode([
            'model' => $model,
            'system_instruction' => $system,
            'input' => $inputText,
            'store' => false,
        ], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);

        [$status, $raw] = $this->httpPostJson(
            'https://generativelanguage.googleapis.com/v1beta/interactions',
            [
                'Content-Type: application/json',
                'Api-Revision: 2026-05-20',
                'x-goog-api-key: ' . $apiKey,
            ],
            $body
        );

        if ($status < 200 || $status >= 300) {
            throw new RuntimeException('HTTP ' . $status);
        }

        $data = json_decode($raw, true);
        if (!is_array($data)) {
            throw new RuntimeException('Invalid JSON from Gemini');
        }

        $chunks = [];
        foreach (($data['steps'] ?? []) as $step) {
            if (!is_array($step) || ($step['type'] ?? '') !== 'model_output') {
                continue;
            }
            foreach (($step['content'] ?? []) as $part) {
                if (is_array($part) && ($part['type'] ?? '') === 'text' && isset($part['text']) && is_string($part['text'])) {
                    $chunks[] = $part['text'];
                }
            }
        }
        return trim(implode('', $chunks));
    }

    /**
     * Gọi nhà cung cấp dự phòng chuẩn OpenAI Chat Completions (Groq / OpenRouter).
     *
     * @param list<array{role:string, content:string}> $history
     */
    private function callOpenAiCompatible(
        string $endpoint,
        string $apiKey,
        string $model,
        string $system,
        array $history
    ): string {
        $messages = [['role' => 'system', 'content' => $system]];
        foreach ($history as $m) {
            $messages[] = ['role' => $m['role'], 'content' => $m['content']];
        }

        $body = json_encode([
            'model' => $model,
            'messages' => $messages,
            'max_tokens' => 450,
        ], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);

        [$status, $raw] = $this->httpPostJson(
            $endpoint,
            [
                'Content-Type: application/json',
                'Authorization: Bearer ' . $apiKey,
            ],
            $body
        );

        if ($status < 200 || $status >= 300) {
            throw new RuntimeException('HTTP ' . $status);
        }

        $data = json_decode($raw, true);
        $content = $data['choices'][0]['message']['content'] ?? '';
        return is_string($content) ? trim($content) : '';
    }

    /**
     * @param list<string> $headers
     * @return array{0: int, 1: string}
     */
    private function httpPostJson(string $url, array $headers, string $body): array
    {
        $ch = curl_init($url);
        if ($ch === false) {
            throw new RuntimeException('Cannot initialize HTTP client');
        }
        $opts = [
            CURLOPT_POST => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_POSTFIELDS => $body,
            CURLOPT_CONNECTTIMEOUT => 6,
            CURLOPT_TIMEOUT => 18,
        ];
        if (defined('CURLOPT_SSL_OPTIONS') && defined('CURLSSLOPT_NATIVE_CA')) {
            $opts[CURLOPT_SSL_OPTIONS] = CURLSSLOPT_NATIVE_CA;
        }
        curl_setopt_array($ch, $opts);
        $response = curl_exec($ch);
        $err = curl_error($ch);
        $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        if (!is_string($response) || $status === 0) {
            throw new RuntimeException('Network error: ' . ($err ?: 'timeout'));
        }
        return [$status, $response];
    }
}
