<?php
declare(strict_types=1);

final class BookChatbot
{
    private const CACHE_TTL_SECONDS = 600;
    private const CACHE_VERSION = 2;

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
        'hoc','doc','ve','muon','can','xin','chao','ad','admin','oi','nhe','nha','a','vay',
        'duoc','khac','them','vai','quyen','ban','gia','bao','nhieu','the','sao','nhi','nua','di',
        'ten','day','do','nay','kia','vua','roi','xem','thu','hoi','chi','tiet','noi','dung','giup',
    ];

    /** @var array<string, list<string>> */
    private const TOPIC_CATEGORY_KEYWORDS = [
        'Sách Kinh Tế' => [
            'kinh doanh','kinh te','khoi nghiep','lam giau','tai chinh','dau tu','chung khoan',
            'marketing','ban hang','quan tri','lanh dao','startup','tien bac','doanh nghiep','ceo',
            'quan ly','chi tieu','tiet kiem','kinh doanh online','thuong hieu','chien luoc',
        ],
        'Tâm Lý - Kỹ Năng' => [
            'tam ly','ky nang','giao tiep','thoi quen','phat trien ban than','chua lanh','cam xuc',
            'tu duy','song dep','ung xu','thuyet phuc','tap trung','tu tin','hanh phuc','thien',
            'stress','ap luc','buon','chan nan','lo au','tri tue cam xuc','eq','ky nang song',
            'quan ly thoi gian','dong luc','thanh cong','tu hoc',
        ],
        'Văn Học' => [
            'van hoc','tieu thuyet','truyen ngan','tinh cam','lang man','kinh dien','trinh tham',
            'tan van','tho','van chuong','cam dong','hoi ky','tu truyen','vien tuong','ky ao',
            'truyen dai','nguyen nhat anh','nam cao','to hoai','kinh di',
        ],
        'Manga - Comic' => [
            'manga','truyen tranh','comic','anime','shonen','hanh dong','phieu luu','one piece',
            'conan','naruto','doraemon','dragon ball','chu thuat','thanh guom','tham tu','nhat ban',
        ],
        'Sách Thiếu Nhi' => [
            'thieu nhi','tre em','cho be','co tich','mau giao','tuoi tho','be yeu','truyen ke',
            'to mau','tap doc','ehon','bach khoa cho be','truyen tranh thieu nhi',
        ],
        'Sách Ngoại Văn' => [
            'ngoai van','tieng anh','english','ielts','toeic','nguyen ban','sach anh','ngoai ngu',
            'tu vung','ngu phap','luyen nghe','giao tiep tieng anh',
        ],
        'Sách Giáo Khoa' => [
            'giao khoa','on thi','bai tap','tham khao','hoc sinh','thpt','thcs','tieu hoc',
            'luyen thi','dai hoc','de thi','toan','ly','hoa','ngu van','lich su','dia ly','sinh hoc',
            'ket noi tri thuc','canh dieu','chan troi sang tao',
        ],
        'Văn Phòng Phẩm' => [
            'van phong pham','but','so tay','vo ghi','giay note','dung cu hoc tap','but bi',
            'highlight','may tinh','casio','gom','tay','thuoc ke','kep buom','bia ho so','qua tang van phong',
        ],
        'Mô Hình - Đồ Chơi' => [
            'mo hinh','do choi','gundam','gunpla','figure','anime figure','nendoroid','pop up parade',
            'bandai','banpresto','good smile','keeppley','lap rap','lego','xe mo hinh','diecast',
            'jada toys','fast and furious','batmobile','blind box','hop mu','palverse','pokemon',
            'hunter x hunter','spy x family','demon slayer','naruto figure','transformers','robot','sieu nhan',
        ],
    ];

    /** @var array<string, list<string>> */
    private const SEMANTIC_EXPANSIONS = [
        'lap trinh' => ['cong nghe', 'ai', 'tu duy', 'ky nang', 'khoi nghiep', 'logic'],
        'cong nghe' => ['ai', 'tuong lai', 'khoi nghiep', 'kinh doanh', 'tu duy'],
        'tang qua' => ['qua tang', 'dac nhan tam', 'nha gia kim', 'mat biec', 'hoang tu be', 'so tay', 'gundam', 'figure'],
        'sinh nhat' => ['qua tang', 'van hoc', 'tam ly', 'so tay', 'ban chay', 'figure', 'blind box'],
        'nguoi yeu' => ['lang man', 'tinh cam', 'mat biec', 'hoang tu be', 'nguyen nhat anh'],
        'buon' => ['chua lanh', 'cam xuc', 'hanh phuc', 'can bang', 'binh yen', 'an uong', 'tam ly'],
        'stress' => ['chua lanh', 'can bang', 'cam xuc', 'thien', 'binh yen', 'tu duy'],
        'ap luc' => ['chua lanh', 'can bang', 'cam xuc', 'thoi quen', 'tu duy'],
        'nguoi moi' => ['dac nhan tam', 'nha gia kim', 'tuoi tre', 'thoi quen', 'de doc'],
        'sinh vien' => ['ky nang', 'tu duy', 'tai chinh', 'tieng anh', 'giao tiep', 'thoi quen'],
        'hoc sinh' => ['giao khoa', 'tham khao', 'luyen thi', 'van phong pham', 'ky nang'],
        'cho be' => ['thieu nhi', 'co tich', 'doraemon', 'ehon', 'truyen ke', 'do choi', 'keeppley', 'xe mo hinh'],
        'suu tam' => ['mo hinh', 'gundam', 'figure', 'nendoroid', 'blind box', 'xe mo hinh', 'palverse'],
    ];

    private const STORE_ADDRESS = 'Phước Tân, Biên Hòa, Đồng Nai';
    private const STORE_EMAIL = 'nguyenthinhphuc294@gmail.com';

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

    public function getBooks(): array
    {
        return (new BookSearchIndex($this->db))->getBooks();
    }

    /**
     * @param list<array<string, mixed>> $books
     * @return list<array<string, mixed>>
     */
    public static function indexBooks(array $books): array
    {
        return BookSearchIndex::indexBooks($books);
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function getIndexedBooks(): array
    {
        return (new BookSearchIndex($this->db))->getIndexedBooks();
    }

    /**
     * @param list<array<string, mixed>> $index
     * @return list<array<string, mixed>>
     */
    public static function suggest(array $index, string $query, int $limit = 8): array
    {
        return BookSearchIndex::suggest($index, $query, $limit);
    }

    /**
     * @param array<string, mixed> $b
     * @return array<string, mixed>
     */
    public static function publicBook(array $b): array
    {
        return BookSearchIndex::publicBook($b);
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
     * Trích xuất ràng buộc mức giá & ý định tìm kiếm từ câu hỏi tiếng Việt tự nhiên.
     *
     * @return array{minBudget: ?int, maxBudget: ?int, wantsCheap: bool, wantsExpensive: bool, wantsSale: bool, wantsPopular: bool, wantsStationery: bool}
     */
    private static function parseSearchIntent(string $qNorm): array
    {
        $minBudget = null;
        $maxBudget = null;

        // "từ 50k đến 150k", "50k - 100k", "50.000 đến 150.000"
        if (preg_match('/(?:tu\s+)?(\d{2,6})\s*(k|nghin|ngan|d|vnd)?\s*(?:den|toi|-)\s*(\d{2,6})\s*(k|nghin|ngan|d|vnd)?/', $qNorm, $m)) {
            $v1 = self::toVndAmount((int) $m[1], $m[2] ?? '', $m[4] ?? '');
            $v2 = self::toVndAmount((int) $m[3], $m[4] ?? '', $m[2] ?? '');
            if ($v1 > 0 && $v2 > 0) {
                $minBudget = min($v1, $v2);
                $maxBudget = max($v1, $v2);
            }
        }
        if ($maxBudget === null && preg_match('/(?:duoi|nho hon|it hon|toi da|khong qua|tam|khoang|tiet kiem|re)\s*(\d{2,6})\s*(k|nghin|ngan|d|vnd)?/', $qNorm, $m)) {
            $v = self::toVndAmount((int) $m[1], $m[2] ?? '');
            if ($v >= 10000) {
                $maxBudget = $v;
            }
        }
        if ($minBudget === null && preg_match('/(?:tren|lon hon|hon|tu)\s*(\d{2,6})\s*(k|nghin|ngan|d|vnd)?/', $qNorm, $m)) {
            $v = self::toVndAmount((int) $m[1], $m[2] ?? '');
            if ($v >= 10000) {
                $minBudget = $v;
            }
        }

        $wantsCheap = (bool) preg_match('/\b(re nhat|thap nhat|gia re|gia mem|re hon|binh dan|hoc sinh|sinh vien)\b/', $qNorm);
        $wantsExpensive = (bool) preg_match('/\b(dat nhat|cao nhat|mac nhat|cao cap|xin nhat)\b/', $qNorm);
        if ($wantsCheap && $maxBudget === null && str_contains($qNorm, 'gia re')) {
            $maxBudget = 85000;
        }

        $wantsSale = (bool) preg_match('/\b(flash sale|giam gia|khuyen mai|uu dai|dang sale|san sale|giam sau|re hon|giam nhieu|sale)\b/', $qNorm);
        $wantsPopular = (bool) preg_match('/\b(ban chay|noi bat|hot|pho bien|moi bat dau|nen doc|goi y|de doc|nhap mon|hay nhat|top)\b/', $qNorm);
        $wantsStationery = (bool) preg_match('/\b(van phong pham|but|so tay|vo|gom|tay|thuoc|may tinh|casio|dung cu|kep|giay note|san pham|do dung)\b/', $qNorm);
        $wantsToy = (bool) preg_match('/\b(mo hinh|do choi|gundam|gunpla|figure|nendoroid|lego|lap rap|keeppley|xe mo hinh|blind box|hop mu|palverse|pokemon|robot|banpresto|jada toys|transformers)\b/', $qNorm);

        return compact('minBudget', 'maxBudget', 'wantsCheap', 'wantsExpensive', 'wantsSale', 'wantsPopular', 'wantsStationery', 'wantsToy');
    }

    private static function toVndAmount(int $num, string $unit, string $fallbackUnit = ''): int
    {
        $u = $unit !== '' ? $unit : $fallbackUnit;
        if (in_array($u, ['k', 'nghin', 'ngan'], true)) {
            return $num * 1000;
        }
        if ($num > 0 && $num < 1000) {
            return $num * 1000;
        }
        return $num;
    }

    /**
     * Bước 4 (RAG): Tìm các đầu sách thật phù hợp nhất với câu hỏi và ngữ cảnh đa lượt.
     *
     * @param list<array<string, mixed>> $index
     * @param list<array{role:string, content:string, bookIds?:list<string>}> $history
     * @param list<string> $recentBookIds
     * @param list<string> $excludeBookIds
     * @return list<array<string, mixed>>
     */
    public function retrieveRelevantBooks(
        array $index,
        string $userMessage,
        array $history = [],
        int $limit = 8,
        array $recentBookIds = [],
        array $excludeBookIds = []
    ): array {
        $byId = [];
        foreach ($index as $b) {
            $byId[(string) $b['id']] = $b;
        }

        $normCurrent = self::normalize($userMessage);
        $intent = self::parseSearchIntent($normCurrent);

        $scores = [];

        // 0. Nếu câu hỏi nhắc tới sách vừa gợi ý ("cuốn đầu", "cuốn 2", "so sánh", "cuốn đó"...)
        $refersRecent = $recentBookIds !== [] && (bool) preg_match(
            '/\b(cuon dau|cuon 1|cuon mot|cuon thu nhat|cuon thu 2|cuon 2|cuon hai|cuon thu 3|cuon 3|cuon ba|cuon cuoi|cuon do|quyen do|cuon nay|quyen nay|cuon vua|2 cuon|hai cuon|may cuon|so sanh|chi tiet hon)\b/',
            $normCurrent
        );
        if ($refersRecent) {
            foreach ($recentBookIds as $idx => $rid) {
                if (isset($byId[$rid])) {
                    $scores[$rid] = ($scores[$rid] ?? 0.0) + (260.0 - $idx * 10.0);
                }
            }
        }

        // 1. Khớp trực tiếp tên sách / tác giả từ suggest() (dùng cả câu và cụm từ đã lọc bỏ từ thừa hỏi giá/tồn kho)
        $direct = self::suggest($index, $userMessage, $limit);
        if ($direct === []) {
            $cleanPhrase = self::extractBookSearchPhrase($normCurrent);
            if ($cleanPhrase !== '' && $cleanPhrase !== $normCurrent) {
                $direct = self::suggest($index, $cleanPhrase, $limit);
            }
        }
        foreach ($direct as $rank => $pub) {
            $id = (string) $pub['id'];
            $scores[$id] = ($scores[$id] ?? 0.0) + (200.0 - $rank * 8.0);
        }

        // 2. Mở rộng ngữ cảnh từ lượt hỏi trước chỉ khi câu hiện tại là câu hỏi nối tiếp hoặc liên quan sách/mua sắm
        $wantsMoreDifferent = (bool) preg_match('/\b(khac|them|con nua|re hon|dat hon|tuong tu|nua di)\b/', $normCurrent);
        $isExplicitOffTopic = (bool) preg_match('/\b(thoi tiet|du bao thoi tiet|nhiet do|hom nay troi|may gio roi|ket qua xo so|ti so bong da)\b/', $normCurrent);
        $combinedQuery = $userMessage;
        if (!$isExplicitOffTopic && (mb_strlen($normCurrent, 'UTF-8') < 28 || $wantsMoreDifferent) && count($history) >= 2) {
            $prevUsers = [];
            for ($i = count($history) - 2; $i >= 0 && count($prevUsers) < 2; $i--) {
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

        // Mở rộng từ khóa ngữ nghĩa cho các chủ đề đời sống / học tập / quà tặng
        $expandedTokens = [];
        foreach (self::SEMANTIC_EXPANSIONS as $trigger => $extras) {
            if (str_contains($qNorm, $trigger)) {
                foreach ($extras as $ex) {
                    $expandedTokens[] = $ex;
                }
            }
        }

        // Bỏ stop words nhưng giữ lại các từ khóa có nghĩa
        $rawTokens = array_values(array_filter(
            explode(' ', self::normalize($userMessage)),
            static fn(string $w): bool => strlen($w) >= 2 && !in_array($w, self::STOP_WORDS, true)
        ));
        $searchTokens = array_values(array_unique(array_merge($rawTokens, $expandedTokens)));

        foreach ($index as $b) {
            $id = (string) $b['id'];
            $add = 0.0;
            $cat = (string) ($b['category'] ?? '');
            $isStationery = ($cat === 'Văn Phòng Phẩm');
            $isToy = ($cat === 'Mô Hình - Đồ Chơi');
            $isNonBookWanted = ($isStationery && $intent['wantsStationery']) || ($isToy && !empty($intent['wantsToy']));
            $isNonBook = ($isStationery || $isToy);

            if ($matchedCategories !== [] && isset($matchedCategories[$cat])) {
                $add += 48.0;
            }

            foreach ($searchTokens as $tk) {
                if (strlen($tk) < 3) {
                    continue;
                }
                if (str_contains(' ' . $b['_t'], ' ' . $tk)) {
                    $add += 28.0;
                } elseif (str_contains(' ' . $b['_a'], ' ' . $tk)) {
                    $add += 24.0;
                } elseif (str_contains((string) $b['_p'], $tk)) {
                    $add += 16.0;
                } elseif (str_contains((string) $b['_c'], $tk)) {
                    $add += 14.0;
                } elseif (str_contains((string) $b['_d'], $tk)) {
                    $add += 10.0;
                }
            }

            $price = (int) $b['price'];
            $hasTopicHit = $add > 0.0 || $matchedCategories !== [];

            if ($intent['minBudget'] !== null || $intent['maxBudget'] !== null) {
                $inMin = $intent['minBudget'] === null || $price >= $intent['minBudget'];
                $inMax = $intent['maxBudget'] === null || $price <= $intent['maxBudget'];
                if ($inMin && $inMax) {
                    if ($hasTopicHit || $intent['wantsPopular'] || $intent['wantsSale'] || $rawTokens === [] || count($rawTokens) <= 3) {
                        $add += 34.0;
                    }
                } else {
                    $add -= 35.0;
                }
            }

            if ($intent['wantsSale'] && (int) ($b['discountPercent'] ?? 0) > 0) {
                $add += 26.0 + min(25.0, (float) $b['discountPercent']);
            }

            if ($intent['wantsCheap'] && !$isNonBook) {
                $add += max(0.0, 24.0 - ($price / 10000.0));
            } elseif ($intent['wantsCheap'] && $isNonBookWanted) {
                $add += max(0.0, 24.0 - ($price / 10000.0));
            }

            if ($intent['wantsExpensive'] && (!$isNonBook || $isNonBookWanted)) {
                $add += min(30.0, $price / 15000.0);
            }

            if ($intent['wantsPopular'] && ($matchedCategories === [] || isset($matchedCategories[$cat]))) {
                $add += min(30.0, ((int) $b['soldCount']) / 180.0);
            }

            if ($add > 0.0) {
                if (!empty($b['inStock'])) {
                    $add += 8.0;
                }
                if ($isNonBook && !$isNonBookWanted && !isset($matchedCategories[$cat])) {
                    $add -= 15.0;
                }
                if ($wantsMoreDifferent && $excludeBookIds !== [] && in_array($id, $excludeBookIds, true)) {
                    $add -= 80.0;
                }
                $add += min(5.0, log10(max(1, ((int) $b['soldCount']) + 1)));
                $scores[$id] = ($scores[$id] ?? 0.0) + $add;
            }
        }

        // Nếu câu hỏi chung chung hoặc hỏi bán chạy/giảm giá/tầm giá mà chưa gom đủ ứng viên -> lấy top đa dạng
        if ($scores === [] && ($intent['wantsPopular'] || $intent['wantsSale'] || $intent['wantsCheap'] || $rawTokens === [])) {
            $seenCat = [];
            foreach ($index as $b) {
                if (empty($b['inStock'])) {
                    continue;
                }
                $cat = (string) $b['category'];
                if (($cat === 'Văn Phòng Phẩm' && !$intent['wantsStationery']) || ($cat === 'Mô Hình - Đồ Chơi' && empty($intent['wantsToy']))) {
                    continue;
                }
                if (($seenCat[$cat] ?? 0) >= 2 && !$intent['wantsSale']) {
                    continue;
                }
                $seenCat[$cat] = ($seenCat[$cat] ?? 0) + 1;
                $base = 50.0 + min(10.0, log10(max(1, ((int) $b['soldCount']) + 1)));
                if ($intent['wantsSale']) {
                    $base += (float) ($b['discountPercent'] ?? 0);
                }
                if ($wantsMoreDifferent && in_array((string) $b['id'], $excludeBookIds, true)) {
                    $base -= 45.0;
                }
                $scores[(string) $b['id']] = $base;
                if (count($scores) >= $limit * 2) {
                    break;
                }
            }
        }

        if ($wantsMoreDifferent && !$refersRecent && $excludeBookIds !== []) {
            foreach ($excludeBookIds as $exId) {
                if (isset($scores[$exId])) {
                    $scores[$exId] -= 150.0;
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
     * Lọc bỏ cụm từ hỏi đáp (giá bao nhiêu, còn hàng không...) để giữ lại đúng tên sách / tác giả cần tìm.
     */
    private static function extractBookSearchPhrase(string $qNorm): string
    {
        $stripped = preg_replace(
            '/\b(gia bao nhieu|bao nhieu tien|bao nhieu|con hang khong|con hang|het hang|con khong|co ban|co cuon|co sach|co bo|co khong|tac gia la ai|tac gia|cua ai|ai viet|nha xuat ban|nxb nao|nxb|noi ve gi|noi dung|tom tat|review|chi tiet|giam bao nhieu|giam gia|khong)\b/',
            ' ',
            $qNorm
        ) ?? $qNorm;
        $tokens = array_values(array_filter(
            explode(' ', trim($stripped)),
            static fn(string $w): bool => $w !== '' && !in_array($w, self::STOP_WORDS, true)
        ));
        return implode(' ', $tokens);
    }

    /**
     * Ẩn thông tin cá nhân nhạy cảm (SĐT, email, số thẻ) trước khi gửi tới dịch vụ AI bên ngoài.
     */
    public static function scrubPii(string $text): string
    {
        $text = preg_replace('/[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}/u', '[đã ẩn email]', $text) ?? $text;
        $text = preg_replace('/(?<![0-9.,])\b(?:\d[ -]?){13,19}\b(?![0-9.,])/u', '[đã ẩn số thẻ]', $text) ?? $text;
        $text = preg_replace('/(?<![0-9a-zA-Z.,])(?:\+?84|0)(?:[.\s-]?\d){8,10}(?![0-9.,])/u', '[đã ẩn SĐT]', $text) ?? $text;
        return $text;
    }

    /**
     * Bước 4: Xử lý hội thoại tư vấn AI với RAG trên dữ liệu sách & cửa hàng thật + dự phòng đa nhà cung cấp.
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
        $lastAssistantBookIds = [];
        $allShownBookIds = [];
        foreach (array_slice($rawMessages, -10) as $m) {
            if (!is_array($m)) {
                continue;
            }
            $role = ($m['role'] ?? 'user') === 'assistant' ? 'assistant' : 'user';
            $content = trim((string) ($m['content'] ?? ''));
            if ($content === '') {
                continue;
            }
            $content = self::scrubPii(mb_substr($content, 0, 1000, 'UTF-8'));
            $bookIds = [];
            if ($role === 'assistant' && !empty($m['bookIds']) && is_array($m['bookIds'])) {
                foreach (array_slice($m['bookIds'], 0, 4) as $bid) {
                    if (is_string($bid) && preg_match('/^[a-zA-Z0-9_-]{1,64}$/', $bid)) {
                        $bookIds[] = $bid;
                        $allShownBookIds[] = $bid;
                    }
                }
                if ($bookIds !== []) {
                    $lastAssistantBookIds = $bookIds;
                }
            }
            $history[] = ['role' => $role, 'content' => $content, 'bookIds' => $bookIds];
        }
        $allShownBookIds = array_values(array_unique($allShownBookIds));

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
        $byId = [];
        foreach ($index as $b) {
            $byId[(string) $b['id']] = $b;
        }

        $found = $this->retrieveRelevantBooks($index, $lastUser, $history, 10, $lastAssistantBookIds, $allShownBookIds);
        $storeContext = $this->buildStoreContext($index);

        $catalogLines = [];
        foreach ($found as $b) {
            $desc = mb_substr((string) ($b['description'] ?? ''), 0, 220, 'UTF-8');
            $stockText = !empty($b['inStock']) ? ('Còn ' . (int) ($b['stock'] ?? 1) . ' cuốn') : 'Tạm hết hàng';
            $saleText = ((int) ($b['discountPercent'] ?? 0)) > 0
                ? (' (Giảm ' . $b['discountPercent'] . '% từ ' . $b['originalPriceFormatted'] . ')')
                : '';
            $pubText = !empty($b['publisher']) ? (' - NXB: ' . $b['publisher']) : '';
            $catalogLines[] = sprintf(
                '[[%s]] %s | Tác giả: %s%s | Giá: %s%s | Thể loại: %s | %s | Đã bán: %d | Mô tả: %s',
                $b['id'],
                $b['title'],
                $b['author'],
                $pubText,
                $b['priceFormatted'],
                $saleText,
                $b['category'] ?: 'Sách',
                $stockText,
                (int) ($b['soldCount'] ?? 0),
                $desc
            );
        }
        $catalogBlock = $catalogLines !== []
            ? implode("\n", $catalogLines)
            : '(không có sản phẩm khớp trực tiếp với câu hỏi này)';

        // Bổ sung thông tin sách đã gợi ý ở lượt trước vào lịch sử để AI hiểu câu hỏi nối tiếp ("cuốn 1", "cuốn đó")
        $enrichedHistory = [];
        foreach ($history as $turn) {
            $text = $turn['content'];
            if ($turn['role'] === 'assistant' && !empty($turn['bookIds'])) {
                $shownNames = [];
                foreach ($turn['bookIds'] as $idxNum => $bid) {
                    if (isset($byId[$bid])) {
                        $shownNames[] = sprintf('#%d "%s" [[%s]] (%s)', $idxNum + 1, $byId[$bid]['title'], $bid, $byId[$bid]['priceFormatted']);
                    }
                }
                if ($shownNames !== []) {
                    $text .= "\n[Thẻ sách đã hiển thị kèm theo theo thứ tự: " . implode('; ', $shownNames) . ']';
                }
            }
            $enrichedHistory[] = ['role' => $turn['role'], 'content' => $text];
        }

        $system = $this->buildSystemPrompt($storeContext, $catalogBlock);
        [$rawReply, $provider] = $this->dispatchAiProviders(
            $system,
            $enrichedHistory,
            $payload,
            $index,
            $found,
            $lastUser,
            $history,
            $lastAssistantBookIds,
            $allShownBookIds
        );

        [$cleanReply, $matchedBooks] = $this->finalizeAiReplyWithBooks($rawReply, $byId, 4);

        if ($cleanReply === '') {
            $cleanReply = $matchedBooks !== []
                ? 'Mình gợi ý cho bạn các đầu sách phù hợp đang có tại Sách Hay bên dưới nhé:'
                : 'Mình chưa hiểu rõ ý bạn lắm, bạn có thể nói chi tiết hơn điều bạn đang cần tìm hoặc hỏi bất kỳ chủ đề nào nhé!';
        }

        return [
            'reply' => $cleanReply,
            'books' => $matchedBooks,
            'provider' => $provider,
        ];
    }

    /**
     * Trích xuất thẻ sách [[id]] thật từ phản hồi AI và làm sạch văn bản đầu ra an toàn.
     *
     * @param array<string, array<string, mixed>> $byId
     * @return array{0: string, 1: list<array<string, mixed>>}
     */
    private function finalizeAiReplyWithBooks(string $rawReply, array $byId, int $maxBooks = 4, ?string $excludeBookId = null): array
    {
        $matchedBooks = [];
        $seenIds = [];
        if ($excludeBookId !== null && $excludeBookId !== '') {
            $seenIds[$excludeBookId] = true;
        }
        if (preg_match_all('/\[\[\s*([a-zA-Z0-9_-]{1,64})\s*\]\]/u', $rawReply, $matches)) {
            foreach ($matches[1] as $bookId) {
                if (isset($byId[$bookId]) && !isset($seenIds[$bookId])) {
                    $seenIds[$bookId] = true;
                    $matchedBooks[] = self::publicBook($byId[$bookId]);
                    if (count($matchedBooks) >= $maxBooks) {
                        break;
                    }
                }
            }
        }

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
                    $after = substr($rawReply, $pos + strlen($m[0]), 180);
                    $titleNorm = self::normalize($title);
                    $shortTitleNorm = explode(' ', $titleNorm);
                    $headNorm = implode(' ', array_slice($shortTitleNorm, 0, min(3, count($shortTitleNorm))));
                    if (
                        $headNorm !== ''
                        && (str_contains(self::normalize($before), $headNorm) || str_contains(self::normalize($after), $headNorm))
                    ) {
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

        return [$cleanReply, $matchedBooks];
    }

    /**
     * Phân tích chuyên sâu & hỏi đáp AI cho một cuốn sách cụ thể trên trang chi tiết (/books/{id}).
     *
     * @return array{reply: string, books: list<array<string, mixed>>, provider: string, mode: string}
     */
    public function bookInsight(string $bookId, string $mode, string $question = ''): array
    {
        $mode = in_array($mode, ['summary', 'audience', 'pairings', 'ask'], true) ? $mode : 'summary';
        $question = trim(self::scrubPii(mb_substr($question, 0, 500, 'UTF-8')));
        if ($mode === 'ask' && $question === '') {
            Http::invalid('Vui lòng nhập câu hỏi về cuốn sách này.');
        }

        $index = $this->getIndexedBooks();
        $byId = [];
        foreach ($index as $b) {
            $byId[(string) $b['id']] = $b;
        }
        $target = $byId[$bookId] ?? null;
        if ($target === null) {
            throw new ApiError(404, 'PRODUCT_NOT_FOUND', 'Không tìm thấy thông tin sản phẩm cần phân tích.');
        }

        $cat = (string) ($target['category'] ?? '');
        $relatedPool = [];
        foreach ($index as $cand) {
            if ((string) $cand['id'] === $bookId || empty($cand['inStock'])) {
                continue;
            }
            if ($cat !== '' && (string) ($cand['category'] ?? '') === $cat) {
                $relatedPool[] = $cand;
            }
        }
        usort($relatedPool, static fn(array $a, array $b): int => (int) ($b['soldCount'] ?? 0) <=> (int) ($a['soldCount'] ?? 0));
        $relatedSlice = array_slice($relatedPool, 0, 6);
        if (count($relatedSlice) < 4) {
            $more = $this->retrieveRelevantBooks($index, (string) $target['title'] . ' ' . (string) $target['author'], [], 6, [], [$bookId]);
            foreach ($more as $mBook) {
                if ((string) $mBook['id'] !== $bookId) {
                    $relatedSlice[] = $mBook;
                }
            }
            $relatedSlice = array_slice($relatedSlice, 0, 6);
        }

        $relatedLines = [];
        foreach ($relatedSlice as $rb) {
            $relatedLines[] = sprintf(
                '[[%s]] %s — Tác giả: %s | Giá: %s | Đã bán: %d | Mô tả: %s',
                $rb['id'],
                $rb['title'],
                $rb['author'],
                $rb['priceFormatted'],
                (int) ($rb['soldCount'] ?? 0),
                mb_substr((string) ($rb['description'] ?? ''), 0, 140, 'UTF-8')
            );
        }

        $disc = (int) ($target['discountPercent'] ?? 0);
        $priceInfo = $disc > 0
            ? sprintf('%s (đang giảm %d%% từ %s)', $target['priceFormatted'], $disc, $target['originalPriceFormatted'])
            : (string) $target['priceFormatted'];
        $stockInfo = !empty($target['inStock'])
            ? ('Còn ' . (int) ($target['stock'] ?? 1) . ' sản phẩm')
            : 'Tạm hết hàng';

        $bookSheet = implode("\n", [
            '- Mã: ' . $target['id'],
            '- Tên sản phẩm: ' . $target['title'],
            '- Tác giả / Thương hiệu: ' . $target['author'],
            '- Nhà xuất bản: ' . ($target['publisher'] ?: 'Chính hãng NXB'),
            '- Danh mục: ' . ($cat ?: 'Sách'),
            '- Giá bán tại Sách Hay: ' . $priceInfo,
            '- Tình trạng kho: ' . $stockInfo . ' | Lượt mua: ' . (int) ($target['soldCount'] ?? 0),
            '- Mô tả hiện có: ' . ((string) ($target['description'] ?? '')),
        ]);

        $taskPrompt = match ($mode) {
            'summary' => 'Tóm tắt giá trị cốt lõi của cuốn sách/sản phẩm này trong 30 giây: nêu 3–4 điểm đắt giá nhất (nội dung chính, phong cách/điểm đặc biệt, cảm nhận độc giả), ngắn gọn, lôi cuốn, tuyệt đối KHÔNG tiết lộ kết cục (spoiler) nếu là tiểu thuyết hay manga.',
            'audience' => 'Phân tích rõ sản phẩm này phù hợp nhất với nhóm độc giả nào (độ tuổi, gu đọc, mục tiêu học tập/giải trí), có hợp làm quà tặng (sinh nhật, Giáng Sinh, tự thưởng) không, kèm mẹo mua tiết kiệm tại Sách Hay (freeship đơn từ 250.000 ₫ hoặc săn voucher tại /hoi-sach-online và /account#vouchers).',
            'pairings' => 'Từ danh sách SACH_CUNG_GU_CO_SAN bên dưới, chọn 2–3 cuốn kết hợp ăn ý nhất để đọc kèm hoặc mua chung với sản phẩm này. Giải thích ngắn gọn vì sao nên đọc/mua kèm và BẮT BUỘC gắn mã [[id]] ngay sau tên từng cuốn được gợi ý.',
            'ask' => 'Giải đáp trực tiếp, sâu sắc và trung thực câu hỏi của khách về cuốn sách/sản phẩm này: "' . $question . '". Nếu gợi ý thêm sách liên quan từ SACH_CUNG_GU_CO_SAN thì gắn mã [[id]].',
        };

        $system = <<<PROMPT
Bạn là **Chuyên gia điểm sách & tư vấn xuất bản của nhà sách Sách Hay**. Trả lời bằng tiếng Việt tinh tế, giàu chiều sâu, súc tích (khoảng 90–170 từ), dùng `**chữ đậm**` và gạch đầu dòng `•` dễ đọc.
Quy tắc:
- Bám sát 100% thông tin thật trong THONG_TIN_SAN_PHAM (giá, tác giả, NXB, tồn kho) kết hợp kiến thức văn học/xuất bản chính xác về tác phẩm (nếu bạn biết rõ tác phẩm này; nếu là vật phẩm trang trí/văn phòng phẩm thì phân tích công năng, thẩm mỹ & dịp sử dụng).
- Không dùng tiêu đề `###`, không chèn link `https://...`.
- Chỉ gắn mã `[[id]]` cho các sản phẩm khác nằm trong SACH_CUNG_GU_CO_SAN khi cần gợi ý đọc kèm.

THONG_TIN_SAN_PHAM:
{$bookSheet}

SACH_CUNG_GU_CO_SAN:
PROMPT . "\n" . ($relatedLines !== [] ? implode("\n", $relatedLines) : '(không có)');

        [$rawReply, $provider] = $this->dispatchSimplePrompt($system, $taskPrompt, false, 700);
        if (trim($rawReply) === '') {
            $provider = 'local-catalog';
            $rawReply = $this->describeSingleBookDetail($target, $mode === 'ask' ? self::normalize($question) : 'noi dung tom tat');
            if ($mode === 'pairings' && $relatedSlice !== []) {
                $rawReply = "Các tựa sách cùng gu đang sẵn hàng để bạn đọc kèm với **“{$target['title']}”**:\n"
                    . $this->formatBookBullets(array_slice($relatedSlice, 0, 3));
            }
        }

        [$cleanReply, $matchedBooks] = $this->finalizeAiReplyWithBooks($rawReply, $byId, 3, $bookId);
        if ($mode === 'pairings' && $matchedBooks === [] && $relatedSlice !== []) {
            foreach (array_slice($relatedSlice, 0, 3) as $rb) {
                $matchedBooks[] = self::publicBook($rb);
            }
        }

        return [
            'reply' => $cleanReply,
            'books' => $matchedBooks,
            'provider' => $provider,
            'mode' => $mode,
        ];
    }

    /**
     * Trợ lý AI chọn sách thông minh theo tâm trạng, nhu cầu & ngân sách trên trang Danh mục (/books).
     *
     * @return array{reply: string, books: list<array<string, mixed>>, provider: string}
     */
    public function smartFinder(string $query, string $category = ''): array
    {
        $query = trim(self::scrubPii(mb_substr($query, 0, 360, 'UTF-8')));
        if (mb_strlen($query, 'UTF-8') < 2) {
            Http::invalid('Vui lòng mô tả nhu cầu hoặc tâm trạng đọc sách của bạn.');
        }

        $index = $this->getIndexedBooks();
        $byId = [];
        foreach ($index as $b) {
            $byId[(string) $b['id']] = $b;
        }

        $searchQuery = $category !== '' ? ($query . ' ' . $category) : $query;
        $candidates = $this->retrieveRelevantBooks($index, $searchQuery, [], 12);
        if ($category !== '') {
            $catPreferred = array_values(array_filter(
                $candidates,
                static fn(array $b): bool => strcasecmp((string) ($b['category'] ?? ''), $category) === 0
            ));
            if (count($catPreferred) >= 3) {
                $others = array_values(array_filter(
                    $candidates,
                    static fn(array $b): bool => strcasecmp((string) ($b['category'] ?? ''), $category) !== 0
                ));
                $candidates = array_merge($catPreferred, $others);
            }
        }

        $candLines = [];
        foreach (array_slice($candidates, 0, 10) as $b) {
            $saleTxt = ((int) ($b['discountPercent'] ?? 0)) > 0 ? " (-{$b['discountPercent']}%)" : '';
            $stockTxt = !empty($b['inStock']) ? ('còn ' . (int) ($b['stock'] ?? 1)) : 'tạm hết';
            $candLines[] = sprintf(
                '[[%s]] %s | %s | Giá: %s%s | Mục: %s | %s | Đã bán: %d | %s',
                $b['id'],
                $b['title'],
                $b['author'],
                $b['priceFormatted'],
                $saleTxt,
                $b['category'] ?: 'Sách',
                $stockTxt,
                (int) ($b['soldCount'] ?? 0),
                mb_substr((string) ($b['description'] ?? ''), 0, 160, 'UTF-8')
            );
        }

        $catHint = $category !== '' ? " (Ưu tiên danh mục đang xem: {$category})" : '';
        $system = <<<PROMPT
Bạn là **Giám tuyển sách AI (Book Curator) của nhà sách Sách Hay**. Dựa trên yêu cầu tự nhiên của độc giả{$catHint}, hãy chọn ra **3 đến 4 sản phẩm phù hợp nhất** từ KHO_UNG_VIEN_THAT bên dưới.
Quy tắc bắt buộc:
- CHỈ chọn sản phẩm có thật trong KHO_UNG_VIEN_THAT, ưu tiên sản phẩm còn hàng và khớp đúng ngân sách/tâm trạng khách nêu.
- LUÔN gắn mã `[[id]]` ngay sau tên từng cuốn được chọn (ví dụ: **“Nhà Giả Kim”** [[book-02]]).
- Trình bày ngắn gọn trong 3–4 gạch đầu dòng `•`, nêu rõ vì sao cuốn đó hợp với yêu cầu + mức giá thật. Không dùng tiêu đề `###`, không chèn URL `https://...`.

KHO_UNG_VIEN_THAT:
PROMPT . "\n" . ($candLines !== [] ? implode("\n", $candLines) : '(trống)');

        [$rawReply, $provider] = $this->dispatchSimplePrompt($system, 'Yêu cầu tìm sách của độc giả: ' . $query, false, 650);
        if (trim($rawReply) === '') {
            $provider = 'local-catalog';
            $picks = array_slice($candidates, 0, 4);
            $rawReply = $picks !== []
                ? "Gợi ý chọn lọc từ kho Sách Hay khớp nhất với yêu cầu của bạn:\n" . $this->formatBookBullets($picks)
                : 'Hiện chưa tìm thấy sản phẩm khớp chính xác, bạn thử mô tả thêm thể loại hoặc mức giá mong muốn nhé!';
        }

        [$cleanReply, $matchedBooks] = $this->finalizeAiReplyWithBooks($rawReply, $byId, 4);
        if ($matchedBooks === [] && $candidates !== []) {
            foreach (array_slice($candidates, 0, 4) as $fallbackBook) {
                $matchedBooks[] = self::publicBook($fallbackBook);
            }
        }

        return [
            'reply' => $cleanReply,
            'books' => $matchedBooks,
            'provider' => $provider,
        ];
    }

    /**
     * Trợ lý AI dành riêng cho Quản trị viên (/admin): phân tích kinh doanh-tồn kho & tự viết mô tả sách chuẩn SEO.
     *
     * @param array<string, mixed> $input
     * @return array{reply: string, provider: string, task: string}
     */
    public function adminAssist(string $task, array $input): array
    {
        if ($task === 'suggest_category') return $this->suggestCategory($input);
        if ($task === 'anomaly_orders') return $this->scanOrders();

        if ($task === 'write_description') {
            $title = trim(mb_substr((string) ($input['title'] ?? ''), 0, 200, 'UTF-8'));
            if ($title === '') {
                Http::invalid('Vui lòng nhập Tên sách trước khi nhờ AI viết mô tả.');
            }
            $author = trim(mb_substr((string) ($input['author'] ?? ''), 0, 140, 'UTF-8'));
            $publisher = trim(mb_substr((string) ($input['publisher'] ?? ''), 0, 140, 'UTF-8'));
            $category = trim(mb_substr((string) ($input['category'] ?? ''), 0, 100, 'UTF-8'));
            $notes = trim(mb_substr((string) ($input['notes'] ?? ''), 0, 300, 'UTF-8'));

            $system = 'Bạn là biên tập viên xuất bản cao cấp của nhà sách Sách Hay. Hãy viết phần giới thiệu nội dung sản phẩm bằng tiếng Việt chuẩn mực, cuốn hút, giàu thông tin và tối ưu chuyển đổi mua hàng (khoảng 110–170 từ, chia 2 đoạn văn ngắn tự nhiên). QUY TẮC: Trả về THUẦN văn bản mô tả (không dùng ký hiệu markdown **, ###, hay lời dẫn như "Dưới đây là mô tả..."). Không bịa giải thưởng hay thông số kỹ thuật không chắc chắn.';
            $userPrompt = implode("\n", array_filter([
                'Tên ấn phẩm / sản phẩm: ' . $title,
                $author !== '' ? ('Tác giả / Thương hiệu: ' . $author) : '',
                $publisher !== '' ? ('Nhà xuất bản: ' . $publisher) : '',
                $category !== '' ? ('Danh mục: ' . $category) : '',
                $notes !== '' ? ('Ghi chú thêm: ' . $notes) : '',
            ]));

            [$raw, $provider] = $this->dispatchSimplePrompt($system, $userPrompt, false, 550);
            $clean = trim(preg_replace('/[*#`]+/u', '', $raw) ?? $raw);
            if ($clean === '') {
                $provider = 'local-catalog';
                $authorPart = $author !== '' ? " của {$author}" : '';
                $catPart = $category !== '' ? " thuộc nhóm {$category}" : '';
                $pubPart = $publisher !== '' ? " Ấn bản chính hãng từ {$publisher}," : ' Ấn bản chính hãng,';
                $clean = "{$title}{$authorPart} là lựa chọn nổi bật{$catPart} được đông đảo độc giả tại Sách Hay yêu thích nhờ nội dung sâu sắc, trình bày mạch lạc và giá trị ứng dụng bền vững.\n\n{$pubPart} chất lượng in ấn sắc nét, phù hợp để đọc nghiền ngẫm, bổ sung vào tủ sách gia đình hoặc làm quà tặng ý nghĩa cho bạn bè, người thân.";
            }

            return [
                'reply' => $clean,
                'provider' => $provider,
                'task' => 'write_description',
            ];
        }

        if ($task === 'business_brief') {
            $statsRow = $this->db->one(
                "SELECT
                    COUNT(*) AS total_books,
                    SUM(CASE WHEN active=1 THEN 1 ELSE 0 END) AS active_books,
                    SUM(CASE WHEN active=1 AND stock <= 0 THEN 1 ELSE 0 END) AS out_of_stock,
                    SUM(CASE WHEN active=1 AND stock > 0 AND stock <= 5 THEN 1 ELSE 0 END) AS low_stock,
                    SUM(CASE WHEN active=1 AND CAST(json_extract(catalog, '$.originalPrice') AS REAL) > price THEN 1 ELSE 0 END) AS on_sale
                 FROM books"
            ) ?: [];

            $orderStats = $this->db->one(
                "SELECT
                    COUNT(*) AS total_orders,
                    COALESCE(SUM(CASE WHEN status != 'cancelled' THEN total ELSE 0 END), 0) AS gross_revenue,
                    SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) AS pending_orders,
                    SUM(CASE WHEN status = 'confirmed' OR status = 'shipping' THEN 1 ELSE 0 END) AS active_fulfillment,
                    SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) AS completed_orders,
                    SUM(CASE WHEN status = 'cancelled' THEN 1 ELSE 0 END) AS cancelled_orders
                 FROM (SELECT total, COALESCE(json_extract(payload, '$.order.status'), 'pending') AS status FROM orders)"
            ) ?: [];

            $lowStockRows = $this->db->run(
                "SELECT title, stock, sold_count, json_extract(catalog, '$.categoryName') AS category FROM books WHERE active=1 AND stock <= 5 ORDER BY stock ASC, sold_count DESC LIMIT 6"
            )->fetchAll();
            $topSellers = $this->db->run(
                "SELECT title, price, stock, sold_count,
                        CASE WHEN original > price THEN ROUND(100.0 * (original - price) / original) ELSE 0 END AS discount_percent
                 FROM (SELECT *, CAST(json_extract(catalog, '$.originalPrice') AS REAL) AS original FROM books) WHERE active=1 ORDER BY sold_count DESC LIMIT 6"
            )->fetchAll();
            $catBreakdown = $this->db->run(
                "SELECT COALESCE(NULLIF(TRIM(json_extract(catalog, '$.categoryName')),''), 'Khác') AS cat, COUNT(*) AS cnt, SUM(stock) AS sum_stock, SUM(sold_count) AS sum_sold
                 FROM books WHERE active=1 GROUP BY cat ORDER BY sum_sold DESC LIMIT 8"
            )->fetchAll();

            $lowLines = array_map(
                static fn(array $r): string => sprintf('%s (tồn: %d, đã bán: %d, mục: %s)', $r['title'], (int) $r['stock'], (int) $r['sold_count'], $r['category'] ?: 'Sách'),
                $lowStockRows
            );
            $topLines = array_map(
                static fn(array $r): string => sprintf('%s (đã bán: %d, tồn: %d, giá: %s₫, giảm: %d%%)', $r['title'], (int) $r['sold_count'], (int) $r['stock'], number_format((int) $r['price'], 0, ',', '.'), (int) $r['discount_percent']),
                $topSellers
            );
            $catLines = array_map(
                static fn(array $r): string => sprintf('%s: %d mã, tổng tồn %d, tổng bán %d', $r['cat'], (int) $r['cnt'], (int) $r['sum_stock'], (int) $r['sum_sold']),
                $catBreakdown
            );

            $metricsText = implode("\n", [
                sprintf('- Kho hàng: %d sản phẩm đang bán (%d đang giảm giá, %d sắp hết hàng <=5 cuốn, %d hết hàng = 0).', (int) ($statsRow['active_books'] ?? 0), (int) ($statsRow['on_sale'] ?? 0), (int) ($statsRow['low_stock'] ?? 0), (int) ($statsRow['out_of_stock'] ?? 0)),
                sprintf('- Đơn hàng: tổng %d đơn | Doanh thu hợp lệ: %s ₫ | Chờ xác nhận: %d | Đang giao/xử lý: %d | Hoàn thành: %d | Đã hủy: %d.', (int) ($orderStats['total_orders'] ?? 0), number_format((int) ($orderStats['gross_revenue'] ?? 0), 0, ',', '.'), (int) ($orderStats['pending_orders'] ?? 0), (int) ($orderStats['active_fulfillment'] ?? 0), (int) ($orderStats['completed_orders'] ?? 0), (int) ($orderStats['cancelled_orders'] ?? 0)),
                '- Top bán chạy nhất: ' . ($topLines !== [] ? implode(' | ', $topLines) : 'Chưa có'),
                '- Mã cảnh báo tồn kho thấp/hết hàng: ' . ($lowLines !== [] ? implode(' | ', $lowLines) : 'Không có mã nào dưới ngưỡng cảnh báo (tất cả đều dồi dào)'),
                '- Cơ cấu danh mục theo sức bán: ' . implode(' | ', $catLines),
                '- Các chiến dịch đang chạy trên storefront: Hội Sách Online & Vòng Quay May Mắn (/hoi-sach-online), Không gian trang trí Giáng Sinh (/giang-sinh), Vũ trụ Anime Lab 6 thế giới tương tác (/manga), Flash Sale Giờ Vàng.',
            ]);

            $system = <<<PROMPT
Bạn là **Giám đốc Vận hành & Phân tích Thương mại điện tử AI (AI Retail Advisor)** của nhà sách Sách Hay. Dựa CHÍNH XÁC 100% trên số liệu SQLite thời gian thực bên dưới, hãy lập bản báo cáo điều hành ngắn gọn, sắc bén bằng tiếng Việt cho Admin.
Cấu trúc 4 mục dùng `**Tiêu đề mục**` và gạch đầu dòng `•`:
1. **Chẩn đoán doanh thu & xử lý đơn hàng**
2. **Cảnh báo tồn kho & kế hoạch nhập hàng**
3. **Đề xuất đẩy doanh số theo chiến dịch** (tận dụng các mã bán chạy, Hội Sách Online, Giáng Sinh, Anime Lab)
4. **3 việc Admin nên làm ngay hôm nay**
Không dùng `###`, không bịa con số khác với dữ liệu thực tế.

SO_LIEU_THUC_TE:
{$metricsText}
PROMPT;

            [$raw, $provider] = $this->dispatchSimplePrompt($system, 'Hãy phân tích tình hình vận hành nhà sách Sách Hay ngay lúc này và đề xuất hành động cụ thể.', true, 850);
            if (trim($raw) === '') {
                $provider = 'local-catalog';
                $raw = "**1. Chẩn đoán doanh thu & đơn hàng**\n"
                    . sprintf("• Tổng doanh thu hợp lệ đạt **%s ₫** trên **%d đơn hàng** (đang có **%d đơn chờ xác nhận** cần xử lý sớm).\n\n", number_format((int) ($orderStats['gross_revenue'] ?? 0), 0, ',', '.'), (int) ($orderStats['total_orders'] ?? 0), (int) ($orderStats['pending_orders'] ?? 0))
                    . "**2. Cảnh báo tồn kho**\n"
                    . sprintf("• Hiện có **%d sản phẩm đang bán**, trong đó **%d mã sắp chạm đáy (<= 5)** và **%d mã hết hàng**.\n", (int) ($statsRow['active_books'] ?? 0), (int) ($statsRow['low_stock'] ?? 0), (int) ($statsRow['out_of_stock'] ?? 0))
                    . ($lowLines !== [] ? '• Cần ưu tiên bổ sung: ' . implode('; ', array_slice($lowLines, 0, 4)) . ".\n\n" : "• Toàn bộ mã chủ lực đều đang đủ tồn kho an toàn.\n\n")
                    . "**3. Hành động ưu tiên hôm nay**\n"
                    . "• Duyệt ngay các đơn chờ xác nhận và ghim các đầu sách bán chạy lên Flash Sale / Hội Sách Online.";
            }

            $clean = preg_replace('~https?://\S+~iu', '', trim($raw)) ?? trim($raw);
            return [
                'reply' => $clean,
                'provider' => $provider,
                'task' => 'business_brief',
            ];
        }

        Http::invalid('Tác vụ AI quản trị không hợp lệ.');
    }

    private function suggestCategory(array $input): array
    {
        $rules = [
            'Trang Trí Giáng Sinh' => ['giang sinh|noel|christmas|cay thong', 'Giáng sinh', 'Trang trí', 'Lễ hội'],
            'Mô Hình - Đồ Chơi' => ['mo hinh|do choi|lego|figure|gundam', 'Đồ chơi', 'Sưu tầm', 'Giải trí'],
            'Văn Phòng Phẩm' => ['van phong pham|but bi|but chi|so tay|tay gom|thuoc ke', 'Văn phòng phẩm', 'Học tập', 'Công việc'],
            'Manga - Comic' => ['manga|comic|truyen tranh|conan|doraemon|one piece|oda|fujiko|naruto', 'Truyện tranh', 'Minh họa', 'Giải trí'],
            'Sách Giáo Khoa' => ['giao khoa|sgk|lop [0-9]+|on thi|bai tap', 'Giáo khoa', 'Học tập', 'Ôn luyện'],
            'Sách Thiếu Nhi' => ['thieu nhi|tre em|cho be|mam non|co tich|nhi dong', 'Thiếu nhi', 'Đọc cùng bé', 'Gia đình'],
            'Sách Ngoại Văn' => ['ngoai van|english|tieng anh|ielts|toeic|song ngu|foreign', 'Ngoại văn', 'Ngôn ngữ', 'Văn hóa'],
            'Sách Kinh Tế' => ['kinh te|kinh doanh|dau tu|tai chinh|marketing|quan tri|khoi nghiep|kotler|chung khoan', 'Kinh tế', 'Kinh doanh', 'Thị trường'],
            'Tâm Lý - Kỹ Năng' => ['tam ly|ky nang|thoi quen|self help|dac nhan tam|carnegie|phat trien ban than|giao tiep', 'Tâm lý', 'Kỹ năng', 'Phát triển bản thân'],
            'Văn Học' => ['van hoc|tieu thuyet|truyen ngan|tho|nguyen nhat anh', 'Văn học', 'Tác phẩm', 'Đọc sách'],
        ];
        $category = 'Văn Học';
        foreach (['title', 'author', 'notes'] as $field) {
            $text = self::normalize((string) ($input[$field] ?? ''));
            foreach ($rules as $name => [$pattern]) {
                if (preg_match("/\\b($pattern)\\b/", $text)) {
                    $category = $name;
                    break 2;
                }
            }
        }
        $tags = array_slice($rules[$category], 1);
        return ['task'=>'suggest_category', 'provider'=>'local-catalog', 'category'=>$category,
            'tags'=>$tags, 'reply'=>"Gợi ý danh mục $category. Thẻ gợi ý gồm " . implode(', ', $tags) . '.'];
    }

    private function scanOrders(): array
    {
        // Chỉ đối chiếu nội bộ. Không chuyển hàng dữ liệu gốc cho nhà cung cấp AI.
        $rows = $this->db->run("SELECT order_code, total, payment_method, owner_key,
            unixepoch(created_at) AS ts, json_extract(payload, '$.order.phone') AS phone,
            COALESCE(json_extract(payload, '$.order.status'), 'pending') AS status
            FROM orders ORDER BY created_at DESC, id DESC LIMIT 200")->fetchAll();
        $count = count($rows);
        $mean = array_sum(array_column($rows, 'total')) / max(1, $count);
        $groups = [];
        foreach ($rows as $i => $row) {
            foreach (['phone', 'owner_key'] as $key) {
                if ((string) $row[$key] !== '') $groups[$key . ':' . $row[$key]][] = $i;
            }
        }
        $flags = [];
        foreach ($groups as $ids) {
            $n = count($ids);
            if ($n < 2) continue;
            $cancelled = $cod = 0;
            foreach ($ids as $i) {
                $cancelled += (int) ($rows[$i]['status'] === 'cancelled');
                $cod += (int) ($rows[$i]['payment_method'] === 'COD');
                foreach ($ids as $j) {
                    if ($i !== $j && isset($rows[$i]['ts'], $rows[$j]['ts'])
                        && abs($rows[$i]['ts'] - $rows[$j]['ts']) <= 900) {
                        $flags[$i]['Nhiều đơn trong 15 phút'] = true;
                        break;
                    }
                }
            }
            foreach ($ids as $i) {
                if ($n >= 3 && $cancelled * 2 >= $n && $rows[$i]['status'] === 'cancelled')
                    $flags[$i]['Tỷ lệ hủy từ 50%'] = true;
                if ($n >= 5 && $cod >= .9 * $n && $rows[$i]['payment_method'] === 'COD')
                    $flags[$i]['Tỷ lệ COD từ 90%'] = true;
            }
        }
        $anomalies = [];
        foreach ($rows as $i => $row) {
            if ($row['total'] > 3 * $mean) $flags[$i]['Tổng đơn vượt 3 lần trung bình'] = true;
            if (!isset($flags[$i])) continue;
            $anomalies[] = ['orderCode'=>$row['order_code'], 'total'=>(int) $row['total'],
                'payment_method'=>$row['payment_method'], 'status'=>$row['status'],
                'signal'=>implode(', ', array_keys($flags[$i]))];
        }
        return ['task'=>'anomaly_orders', 'provider'=>'local-catalog', 'checkedCount'=>$count,
            'anomalies'=>$anomalies, 'reply'=>"Đã quét $count đơn gần nhất. Có " . count($anomalies) . ' đơn cần kiểm tra.'];
    }

    /**
     * Lấy thông tin cửa hàng, danh mục, flash sale và danh sách mã giảm giá thực tế từ DB.
     *
     * @param list<array<string, mixed>> $index
     * @return array<string, mixed>
     */
    private function getStoreSnapshot(array $index): array
    {
        $catCounts = [];
        $onSale = [];
        $booksOnly = [];
        $totalInStock = 0;

        foreach ($index as $b) {
            if (!empty($b['inStock'])) {
                $totalInStock++;
            }
            $cat = (string) ($b['category'] ?: 'Khác');
            $catCounts[$cat] = ($catCounts[$cat] ?? 0) + 1;
            if ((int) ($b['discountPercent'] ?? 0) > 0 && !empty($b['inStock'])) {
                $onSale[] = $b;
            }
            if ($cat !== 'Văn Phòng Phẩm' && $cat !== 'Mô Hình - Đồ Chơi') {
                $booksOnly[] = $b;
            }
        }
        arsort($catCounts);
        usort($onSale, static fn(array $a, array $b): int => ((int) $b['discountPercent'] <=> (int) $a['discountPercent']) ?: ((int) $b['soldCount'] <=> (int) $a['soldCount']));

        $vouchers = [];
        try {
            $vouchers = $this->db->run(
                "SELECT code, kind, value, minimum, cap FROM vouchers WHERE active=1 ORDER BY CASE WHEN kind='shipping' THEN 1 WHEN kind='percentage' THEN 2 ELSE 3 END, value DESC"
            )->fetchAll();
        } catch (Throwable) {
            $vouchers = [];
        }

        $channels = [];
        $cfgFile = dirname(__DIR__) . '/chatbox-config.php';
        if (is_file($cfgFile)) {
            $loaded = @require $cfgFile;
            if (is_array($loaded)) {
                foreach ($loaded as $name => $url) {
                    if (is_string($name) && is_string($url) && filter_var($url, FILTER_VALIDATE_URL) && parse_url($url, PHP_URL_SCHEME) === 'https') {
                        $channels[$name] = $url;
                    }
                }
            }
        }

        $bankAvailable = class_exists('Orders') && Orders::bank() !== null;

        return [
            'totalItems' => count($index),
            'totalInStock' => $totalInStock,
            'catCounts' => $catCounts,
            'onSaleCount' => count($onSale),
            'topSale' => array_slice($onSale, 0, 5),
            'vouchers' => $vouchers,
            'channels' => $channels,
            'bankAvailable' => $bankAvailable,
            'booksOnly' => $booksOnly,
        ];
    }

    /**
     * Tạo block ngữ cảnh cửa hàng đầy đủ cho AI Prompt.
     *
     * @param list<array<string, mixed>> $index
     */
    private function buildStoreContext(array $index): string
    {
        $snap = $this->getStoreSnapshot($index);
        $catTextParts = [];
        foreach ($snap['catCounts'] as $name => $cnt) {
            $catTextParts[] = sprintf('%s (%d)', $name, $cnt);
        }

        $shipVouchers = [];
        $pctVouchers = [];
        $fixVouchers = [];
        foreach ($snap['vouchers'] as $v) {
            $code = (string) $v['code'];
            $min = (int) $v['minimum'];
            $val = (int) $v['value'];
            $cap = $v['cap'] !== null ? (int) $v['cap'] : null;
            $minStr = $min > 0 ? ('từ ' . number_format($min, 0, ',', '.') . '₫') : 'từ 0₫';
            if ($v['kind'] === 'shipping' && count($shipVouchers) < 5) {
                $shipVouchers[] = sprintf('%s (freeship tối đa %s, đơn %s)', $code, number_format($val, 0, ',', '.') . '₫', $minStr);
            } elseif ($v['kind'] === 'percentage' && count($pctVouchers) < 5) {
                $capStr = $cap ? (', tối đa ' . number_format($cap, 0, ',', '.') . '₫') : '';
                $pctVouchers[] = sprintf('%s (giảm %d%%%s, đơn %s)', $code, $val, $capStr, $minStr);
            } elseif ($v['kind'] === 'fixed' && count($fixVouchers) < 5) {
                $fixVouchers[] = sprintf('%s (giảm %s, đơn %s)', $code, number_format($val, 0, ',', '.') . '₫', $minStr);
            }
        }

        $saleLines = [];
        foreach (array_slice($snap['topSale'], 0, 4) as $sb) {
            $saleLines[] = sprintf('[[%s]] %s (-%d%%, còn %s)', $sb['id'], $sb['title'], (int) $sb['discountPercent'], $sb['priceFormatted']);
        }

        $payMethods = ['COD (tiền mặt khi nhận hàng, được kiểm tra ngoại quan)', 'Nhận tại nhà sách (' . self::STORE_ADDRESS . ')'];
        if ($snap['bankAvailable']) {
            $payMethods[] = 'Chuyển khoản VietQR';
        }

        $lines = [
            '- Tên cửa hàng: Sách Hay (Nhà sách trực tuyến & có nhận tại tiệm).',
            '- Địa chỉ: ' . self::STORE_ADDRESS . ' (giờ mở cửa trực tiếp đang cập nhật; hỗ trợ đặt hàng và nhắn tin trực tuyến 24/7 tại /about).',
            '- Email liên hệ: ' . self::STORE_EMAIL . ($snap['channels'] !== [] ? ' | Kênh hỗ trợ hiển thị ngay dưới khung chat: ' . implode(', ', array_keys($snap['channels'])) : ''),
            '- Chính sách vận chuyển & đổi trả: Miễn phí giao hàng toàn quốc đơn từ 250.000 ₫; đổi trả miễn phí trong 7 ngày nếu lỗi in ấn/vận chuyển; cam kết 100% sách chính hãng.',
            '- Thanh toán: ' . implode('; ', $payMethods) . '.',
            '- Hội viên: Đăng ký tại /account được tặng 150 Sách Xu và tích điểm 2% giá trị mọi đơn hàng hoàn thành.',
            '- Trải nghiệm & Chiến dịch nổi bật trên web: /hoi-sach-online (Hội Sách Online & Vòng Quay May Mắn 100% trúng voucher đến 100.000 ₫), /giang-sinh (Không gian trang trí Giáng Sinh ấm áp: cây thông phủ tuyết, thú bông Noel, quả cầu tuyết, đèn LED, sách tranh Giáng Sinh NXB Kim Đồng), /manga (Vũ trụ Anime Lab tương tác 9 thế giới tiếng Việt: Thám Tử Lừng Danh Conan /manga/conan, Doraemon Bảo Bối Thần Kỳ /manga/doraemon, 7 Viên Ngọc Rồng Radar Shenron /manga/dragon-ball, One Piece /manga/one-piece, Naruto Tiên Nhân Thuật /manga/naruto, Đại Chiến Titan /manga/shingeki, Đấu Trường Chọn Nhân Vật /manga/chon-nhan-vat, Vô Lượng Không Xứ /manga/vo-luong-khong-xu, Hắc Nguyệt Trảm Kích /manga/kiem-khi-cuc-y).',
            '- Đường dẫn mua sắm nội bộ (có thể gợi ý dạng /ten-trang): /books (tất cả sách), /danh-muc/manga-comic (truyện tranh Manga NXB Kim Đồng & NXB Trẻ), /danh-muc/van-phong-pham (văn phòng phẩm & học cụ), /books?sort=sale (Flash Sale Giờ Vàng), /cart (giỏ hàng), /checkout (thanh toán), /orders (tra cứu & hủy đơn), /account#vouchers (kho voucher), /about (giới thiệu & form liên hệ).',
            sprintf('- Quy mô kho hiện tại: %d sản phẩm (%d còn hàng, %d đang giảm giá). Danh mục: %s.', $snap['totalItems'], $snap['totalInStock'], $snap['onSaleCount'], implode(', ', $catTextParts)),
            sprintf('- Kho Voucher đang hoạt động (%d mã): Freeship [%s]; Giảm %% [%s]; Giảm tiền [%s]. Xem đủ tại /account#vouchers.', count($snap['vouchers']), implode('; ', $shipVouchers), implode('; ', $pctVouchers), implode('; ', $fixVouchers)),
        ];
        if ($saleLines !== []) {
            $lines[] = '- Một số tựa sách giảm sâu nổi bật (Flash Sale): ' . implode(' | ', $saleLines);
        }
        return implode("\n", $lines);
    }

    private function buildSystemPrompt(string $storeContext, string $catalogBlock): string
    {
        return <<<PROMPT
Bạn là **Trợ lý thông minh của nhà sách Sách Hay** — am hiểu sâu rộng về sách, văn học, kinh tế, tâm lý, kỹ năng, học tập, công nghệ, đời sống và nắm rõ toàn bộ thông tin cửa hàng Sách Hay. Trả lời bằng tiếng Việt tự nhiên, ấm áp, sắc sảo và đi thẳng vào trọng tâm câu hỏi của người dùng.

Nguyên tắc trò chuyện:
1. **Hiểu và trả lời trọn vẹn mọi câu hỏi của người dùng**:
   - Nếu khách hỏi về sách (tóm tắt nội dung, thông điệp, tác giả, so sánh các cuốn, cách áp dụng vào cuộc sống, gợi ý theo tâm trạng/nghề nghiệp/độ tuổi/ngân sách/quà tặng): giải đáp sâu sắc, có chiều sâu, dễ hiểu.
   - Nếu khách hỏi câu hỏi kiến thức phổ thông, học tập, kỹ năng, lập trình, đời sống, hoặc trò chuyện tự nhiên ngoài phạm vi mua sách: hãy trả lời thông minh, hữu ích và chính xác như một trợ lý am hiểu; chỉ gợi ý thêm sách trong DANH_MỤC nếu thực sự liên quan tự nhiên, không gượng ép gắn sách khi khách chỉ đang chào hỏi hoặc hỏi việc khác.
   - Nếu khách hỏi về cửa hàng Sách Hay (địa chỉ, liên hệ, mã giảm giá, flash sale, phí ship, thanh toán, đổi trả, đặt hàng, tra cứu đơn, tích điểm): dùng **chính xác 100%** dữ liệu ở phần THONG_TIN_CUA_HANG bên dưới.
2. **Trung thực về dữ liệu kho sách & thẻ sản phẩm**:
   - CHỈ giới thiệu sản phẩm/giá/mã giảm giá thật có trong THONG_TIN_CUA_HANG hoặc DANH_MỤC bên dưới. Tuyệt đối KHÔNG bịa tên sách, giá tiền, tồn kho hay URL ngoài (`http...`).
   - Nếu khách hỏi đích danh một tựa sách/tác giả KHÔNG có trong DANH_MỤC, hãy nói rõ hiện kho Sách Hay chưa có cuốn đó (vẫn có thể chia sẻ đôi nét kiến thức về tác phẩm/chủ đề đó nếu bạn biết, rồi gợi ý các tựa sách gần nhất đang có trong DANH_MỤC).
   - Khi nhắc tới sách có trong DANH_MỤC, LUÔN gắn kèm mã `[[id]]` ngay cạnh tên sách (ví dụ: “Đắc Nhân Tâm” [[book-03]]) để hệ thống tự gắn thẻ bấm vào xem/mua. Gợi ý tối đa 3-4 cuốn tiêu biểu mỗi lần.
3. **Trình bày rõ ràng, dễ đọc**:
   - Chỉ dùng `**chữ đậm**`, gạch đầu dòng `•`, xuống dòng thoáng, và đường dẫn nội bộ ngắn gọn như `/hoi-sach-online`, `/giang-sinh`, `/manga`, `/account#vouchers`, `/books?sort=sale`, `/orders`, `/about` (không dùng tiêu đề `###`, đường kẻ `---`, hay URL dạng `https://...`).
   - Không hỏi hay thu thập thông tin cá nhân nhạy cảm (SĐT, địa chỉ nhà riêng khách hàng, số thẻ).

THONG_TIN_CUA_HANG:
{$storeContext}

DANH_MỤC_SACH_LIEN_QUAN:
{$catalogBlock}
PROMPT;
    }

    /**
     * Gọi Gemini làm chính -> dự phòng sang Groq -> OpenRouter -> Bộ suy luận thông minh nội bộ.
     *
     * @param list<array{role:string, content:string}> $enrichedHistory
     * @param array<string, mixed> $payload
     * @param list<array<string, mixed>> $index
     * @param list<array<string, mixed>> $found
     * @param list<array{role:string, content:string, bookIds:list<string>}> $rawHistory
     * @param list<string> $recentBookIds
     * @param list<string> $excludeBookIds
     * @return array{0: string, 1: string}
     */
    private function dispatchAiProviders(
        string $system,
        array $enrichedHistory,
        array $payload,
        array $index,
        array $found,
        string $lastUser,
        array $rawHistory,
        array $recentBookIds,
        array $excludeBookIds
    ): array {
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

        $deepSeekKey = $simulatePrimaryDown ? 'INVALID_TEST_KEY' : Env::get('DEEPSEEK_API_KEY');
        if ($deepSeekKey !== '') {
            $dsPrimary = Env::get('DEEPSEEK_MODEL', 'deepseek-flash');
            $dsPro = Env::get('DEEPSEEK_PRO_MODEL', 'deepseek-v4-pro');
            $dsModels = $simulatePrimaryDown ? [$dsPrimary] : array_values(array_unique(array_filter([$dsPrimary, $dsPro, 'deepseek-chat'])));
            foreach ($dsModels as $dsModel) {
                try {
                    $text = $this->callDeepSeek($deepSeekKey, $dsModel, $system, $enrichedHistory, 1050, 0.45);
                    if (trim($text) !== '') {
                        return [$text, 'deepseek'];
                    }
                } catch (Throwable $e) {
                    error_log('Sách Hay AI (DeepSeek ' . $dsModel . '): ' . $e->getMessage());
                }
            }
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
                    $text = $this->callGemini($geminiKey, $model, $system, $enrichedHistory);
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
                    $enrichedHistory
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
                    $enrichedHistory
                );
                if (trim($text) !== '') {
                    return [$text, 'openrouter'];
                }
            } catch (Throwable $e) {
                error_log('Sách Hay AI (OpenRouter): ' . $e->getMessage());
            }
        }

        return [
            $this->buildLocalAdvisorReply($index, $found, $lastUser, $rawHistory, $recentBookIds, $excludeBookIds),
            'local-catalog',
        ];
    }

    /**
     * Bộ suy luận & hội thoại thông minh nội bộ (hoạt động ngay cả khi chưa cấu hình API key trong .env).
     * Hiểu ngữ cảnh nối tiếp nhiều lượt, giải đáp thông tin cửa hàng, voucher, flash sale, giá/tồn kho,
     * phép tính nhanh, và tư vấn chọn sách thông minh trên toàn bộ kho dữ liệu thật.
     *
     * @param list<array<string, mixed>> $index
     * @param list<array<string, mixed>> $found
     * @param list<array{role:string, content:string, bookIds:list<string>}> $history
     * @param list<string> $recentBookIds
     * @param list<string> $excludeBookIds
     */
    private function buildLocalAdvisorReply(
        array $index,
        array $found,
        string $userMessage,
        array $history = [],
        array $recentBookIds = [],
        array $excludeBookIds = []
    ): string {
        $qNorm = self::normalize($userMessage);
        $snap = $this->getStoreSnapshot($index);

        $byId = [];
        foreach ($index as $b) {
            $byId[(string) $b['id']] = $b;
        }

        // 1. Hỏi thăm / nhận diện bản thân / cảm ơn / tạm biệt / tính toán nhanh
        $metaReply = $this->tryReplyConversationalMeta($qNorm, $userMessage, $index, $snap);
        if ($metaReply !== null) {
            return $metaReply;
        }

        // 2. Xử lý câu hỏi nối tiếp nói về các cuốn sách vừa gợi ý ở lượt trước
        $followUpReply = $this->tryReplyFollowUpOnRecentBooks($qNorm, $byId, $recentBookIds);
        if ($followUpReply !== null) {
            return $followUpReply;
        }

        // 3. Giải đáp chính xác thông tin cửa hàng, địa chỉ, liên hệ, mã giảm giá, mua hàng, tra đơn, danh mục
        $storeReply = $this->tryReplyStorePolicyAndInfo($qNorm, $index, $snap);
        if ($storeReply !== null) {
            return $storeReply;
        }

        // 4. Hỏi chi tiết về một tựa sách cụ thể (giá, còn hàng, tác giả, NXB, nội dung, giảm giá) hoặc hỏi "có bán X không"
        $bookSpecificReply = $this->tryReplySpecificBookInquiry($qNorm, $userMessage, $index, $byId, $found);
        if ($bookSpecificReply !== null) {
            return $bookSpecificReply;
        }

        // 5. Các truy vấn đặc biệt: Flash Sale, rẻ nhất, đắt nhất, khoảng giá, mẹo đọc sách / chọn quà
        $specialReply = $this->tryReplySpecialQueries($qNorm, $index, $snap, $found, $excludeBookIds);
        if ($specialReply !== null) {
            return $specialReply;
        }

        // 6. Nếu không khớp từ khóa cụ thể trong kho sách (vd: câu hỏi kiến thức mở rộng hoàn toàn ngoài kho sách)
        $meaningfulTokens = array_values(array_filter(
            explode(' ', $qNorm),
            static fn(string $w): bool => strlen($w) >= 3 && !in_array($w, self::STOP_WORDS, true)
        ));
        $hasCatalogHit = $this->hasRealCatalogRelevance($qNorm, $meaningfulTokens, $found);

        if (!$hasCatalogHit && $meaningfulTokens !== []) {
            return "Câu hỏi này nằm ngoài phạm vi tra cứu nhanh của chế độ nội bộ (hiện máy chủ chưa cấu hình `GEMINI_API_KEY` trong `.env` để bật AI hội thoại tổng quát).\n\n"
                . "Tuy vậy, ngay lúc này mình vẫn có thể hỗ trợ bạn ngay:\n"
                . "• **Tìm & tư vấn {$snap['totalItems']} đầu sách** theo tên, tác giả, thể loại hoặc ngân sách (vd: *\"sách tâm lý dưới 100k\"*, *\"One Piece còn hàng không\"*)\n"
                . "• **Xem Flash Sale & {$snap['onSaleCount']} sách đang giảm giá** tại /books?sort=sale\n"
                . "• **Tra 6 mã Voucher & Freeship** tại /account#vouchers, **hướng dẫn đặt hàng** hoặc **địa chỉ liên hệ** tại /about\n"
                . 'Bạn muốn mình tìm thử chủ đề sách hoặc thông tin nào của Sách Hay nhé?';
        }

        // 7. Tư vấn tối đa 3 cuốn phù hợp nhất kèm lý do từ dữ liệu thật
        $picks = array_slice($found, 0, 3);
        if ($picks === []) {
            foreach ($snap['booksOnly'] as $b) {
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
        }

        return "Dựa trên kho sách hiện có của Sách Hay, mình gợi ý cho bạn các lựa chọn phù hợp nhất:\n"
            . $this->formatBookBullets($picks)
            . "\nBạn bấm vào thẻ sách bên dưới để xem chi tiết hoặc hỏi thêm như *\"cuốn đầu tiên giá bao nhiêu\"*, *\"so sánh 2 cuốn này\"*, *\"còn cuốn nào rẻ hơn không\"* nhé!";
    }

    /**
     * @param list<array<string, mixed>> $index
     * @param array<string, mixed> $snap
     */
    private function tryReplyConversationalMeta(string $qNorm, string $rawMessage, array $index, array $snap): ?string
    {
        if (preg_match('/^(xin chao|chao|chao shop|chao ad|hello|hi|alo|hey|chao ban)(\s+shop|\s+ad|\s+ban|\s+tro ly)?$/', $qNorm)) {
            $picks = [];
            foreach ($snap['booksOnly'] as $b) {
                if (!empty($b['inStock'])) {
                    $picks[] = $b;
                    if (count($picks) >= 3) {
                        break;
                    }
                }
            }
            $intro = "Chào bạn! Mình là **Trợ lý Sách Hay** — mình có thể giúp bạn tìm sách theo nhu cầu/ngân sách, kiểm tra giá & tồn kho, tra mã giảm giá, xem Flash Sale và giải đáp chính sách mua hàng.";
            if ($picks !== []) {
                $tags = array_map(static fn(array $b): string => '“' . $b['title'] . '” [[' . $b['id'] . ']]', $picks);
                $intro .= "\n\nBạn đang quan tâm thể loại nào? Hoặc xem nhanh vài tựa sách đang bán chạy nhất: " . implode(', ', $tags) . '.';
            }
            return $intro;
        }

        if (preg_match('/\b(ban la ai|ten gi|lam duoc gi|biet lam gi|co thong minh|giup duoc gi|chuc nang)\b/', $qNorm)) {
            $vCount = count($snap['vouchers']) ?: 43;
            $catTotal = count($snap['catCounts']);
            return "Mình là **Trợ lý tư vấn của nhà sách Sách Hay**! Hiện mình nắm toàn bộ **{$snap['totalItems']} sản phẩm** thuộc **{$catTotal} danh mục** và **{$vCount} mã voucher** đang hoạt động.\n\n"
                . "Bạn có thể hỏi mình bất cứ điều gì về:\n"
                . "• **Tìm & so sánh sách**: theo tên, tác giả, chủ đề, tâm trạng hoặc tầm giá (vd: *\"sách kinh tế dưới 120k\"*)\n"
                . "• **Săn ưu đãi**: mã giảm giá, freeship từ 0đ, sách Flash Sale giảm sâu\n"
                . "• **Thông tin cửa hàng & đơn hàng**: địa chỉ, liên hệ, cách đặt hàng, thanh toán COD/VietQR, tra cứu đơn tại /orders\n"
                . "• **Hỏi nối tiếp tự nhiên**: vd *\"cuốn đầu tiên còn hàng không\"*, *\"tìm cuốn khác rẻ hơn\"*!";
        }

        if (preg_match('/^(cam on|thank|thanks|thank you|tks|cam on ban|cam on shop|hay qua|tuyet voi|ok|oke|uk|vang|da)(\s+ban|\s+shop|\s+ad|\s+nhieu|\s+nhe)?$/', $qNorm)) {
            return 'Rất vui được hỗ trợ bạn! Nếu cần tìm thêm sách hay kiểm tra mã giảm giá, giao hàng hay đơn hàng, bạn cứ nhắn mình bất cứ lúc nào nhé.';
        }

        if (preg_match('/^(tam biet|bye|goodbye|hen gap lai)$/', $qNorm)) {
            return 'Tạm biệt bạn! Chúc bạn có những giờ phút đọc sách thật thú vị cùng Sách Hay.';
        }

        // Phép tính nhanh (hữu ích khi khách tự tính tổng tiền sách / trừ mã giảm giá)
        $calcRaw = mb_strtolower($rawMessage, 'UTF-8');
        $calcRaw = preg_replace('/(\d)[.,](?=\d{3}(?:\D|$))/', '$1', $calcRaw) ?? $calcRaw;
        $calcRaw = str_replace(',', '.', $calcRaw);
        $calcRaw = preg_replace('/(\d+(?:\.\d+)?)\s*k\b/i', '(${1}*1000)', $calcRaw) ?? $calcRaw;
        if (preg_match('/^\s*(?:tinh\s+|bang\s+|ket qua\s+)?(\d+(?:\.\d+)?)\s*([+\-*\/])\s*(\d+(?:\.\d+)?)\s*(?:=\s*\??)?\s*\??\s*$/u', trim($calcRaw), $cm)) {
            $a = (float) $cm[1];
            $op = $cm[2];
            $b = (float) $cm[3];
            $ans = match ($op) {
                '+' => $a + $b,
                '-' => $a - $b,
                '*' => $a * $b,
                '/' => $b != 0.0 ? $a / $b : null,
                default => null,
            };
            if ($ans !== null) {
                $fmtNum = static fn(float $n): string => (abs($n - round($n)) < 0.0001)
                    ? number_format((int) round($n), 0, ',', '.')
                    : rtrim(rtrim(number_format($n, 2, ',', '.'), '0'), ',');
                return sprintf('Kết quả phép tính **%s %s %s** là **%s** nhé!', $fmtNum($a), $op, $fmtNum($b), $fmtNum($ans));
            }
        }

        return null;
    }

    /**
     * @param array<string, array<string, mixed>> $byId
     * @param list<string> $recentBookIds
     */
    private function tryReplyFollowUpOnRecentBooks(string $qNorm, array $byId, array $recentBookIds): ?string
    {
        if ($recentBookIds === []) {
            return null;
        }
        $recentBooks = [];
        foreach ($recentBookIds as $rid) {
            if (isset($byId[$rid])) {
                $recentBooks[] = $byId[$rid];
            }
        }
        if ($recentBooks === []) {
            return null;
        }

        // So sánh các cuốn vừa gợi ý
        if (str_contains($qNorm, 'so sanh') && count($recentBooks) >= 2) {
            $lines = ["Mình so sánh nhanh các lựa chọn vừa rồi để bạn dễ chọn nhé:"];
            foreach (array_slice($recentBooks, 0, 3) as $idx => $b) {
                $sale = ((int) $b['discountPercent']) > 0 ? " (giảm {$b['discountPercent']}%)" : '';
                $stock = !empty($b['inStock']) ? "còn {$b['stock']} cuốn" : 'tạm hết';
                $lines[] = sprintf(
                    '• **#%d “%s”** [[%s]]: **%s**%s · %s · %s · Đã bán %s bản',
                    $idx + 1,
                    $b['title'],
                    $b['id'],
                    $b['priceFormatted'],
                    $sale,
                    $b['category'],
                    $stock,
                    number_format((int) $b['soldCount'], 0, ',', '.')
                );
            }
            $cheapest = $recentBooks[0];
            $mostPopular = $recentBooks[0];
            foreach ($recentBooks as $b) {
                if ((int) $b['price'] < (int) $cheapest['price']) {
                    $cheapest = $b;
                }
                if ((int) $b['soldCount'] > (int) $mostPopular['soldCount']) {
                    $mostPopular = $b;
                }
            }
            $lines[] = sprintf('👉 Tiết kiệm nhất là **“%s”** (%s); được nhiều độc giả chọn nhất là **“%s”** (%s lượt bán).', $cheapest['title'], $cheapest['priceFormatted'], $mostPopular['title'], number_format((int) $mostPopular['soldCount'], 0, ',', '.'));
            return implode("\n", $lines);
        }

        // Chọn đúng cuốn theo thứ tự ("cuốn đầu", "cuốn 2", "cuốn cuối", "cuốn đó")
        $target = null;
        if (preg_match('/\b(cuon dau|cuon 1|cuon mot|cuon thu nhat|quyen dau|quyen 1)\b/', $qNorm)) {
            $target = $recentBooks[0];
        } elseif (preg_match('/\b(cuon thu 2|cuon 2|cuon hai|quyen 2|quyen thu 2)\b/', $qNorm) && isset($recentBooks[1])) {
            $target = $recentBooks[1];
        } elseif (preg_match('/\b(cuon thu 3|cuon 3|cuon ba|quyen 3|quyen thu 3)\b/', $qNorm) && isset($recentBooks[2])) {
            $target = $recentBooks[2];
        } elseif (preg_match('/\b(cuon cuoi|quyen cuoi)\b/', $qNorm)) {
            $target = $recentBooks[count($recentBooks) - 1];
        } elseif (preg_match('/\b(cuon do|quyen do|cuon nay|quyen nay|cuon vua roi)\b/', $qNorm)
            && preg_match('/\b(gia|con hang|tac gia|nxb|nha xuat ban|noi dung|tom tat|chi tiet|giam gia|bao nhieu)\b/', $qNorm)) {
            $target = $recentBooks[0];
        }

        if ($target !== null) {
            return $this->describeSingleBookDetail($target, $qNorm);
        }

        return null;
    }

    /**
     * @param list<array<string, mixed>> $index
     * @param array<string, mixed> $snap
     */
    private function tryReplyStorePolicyAndInfo(string $qNorm, array $index, array $snap): ?string
    {
        $qClean = str_replace('da an sdt', ' ', $qNorm);
        $sections = [];

        // Địa chỉ / mua trực tiếp / bản đồ / giờ mở cửa / liên hệ
        if (preg_match('/\b(o dau|dia chi|cua hang o|chi nhanh|ban do|map|tai tiem|truc tiep|gio mo cua|may gio|lien he|email|mail|zalo|facebook|hotline|so dien thoai|sdt|nhan tin)\b/', $qClean)) {
            $parts = [
                '**Thông tin cửa hàng Sách Hay:**',
                '• **Địa chỉ:** ' . self::STORE_ADDRESS . ' (bạn có thể đặt giao toàn quốc hoặc chọn **Nhận tại nhà sách**, xem bản đồ tại /about).',
                '• **Email hỗ trợ:** ' . self::STORE_EMAIL . ' (hoặc gửi lời nhắn trực tuyến 24/7 ở biểu mẫu trên trang /about).',
            ];
            if ($snap['channels'] !== []) {
                $parts[] = '• **Kênh chat nhanh:** ' . implode(', ', array_keys($snap['channels'])) . ' — bạn bấm trực tiếp vào nút bên dưới khung chat để mở ngay.';
            }
            if (preg_match('/\b(gio mo cua|may gio)\b/', $qClean)) {
                $parts[] = '• **Giờ mở cửa tại tiệm:** Hiện đang được cập nhật trên web; hệ thống đặt hàng và nhận tin nhắn trực tuyến luôn mở **24/7**.';
            }
            $sections[] = implode("\n", $parts);
        }

        // Mã giảm giá / Voucher
        if (preg_match('/\b(ma giam gia|voucher|coupon|ma khuyen mai|ma uu dai|code giam|ma freeship|giam gia nao)\b/', $qClean)) {
            $vouchers = $snap['vouchers'];
            if ($vouchers === []) {
                $sections[] = 'Hiện bạn có thể kiểm tra các ưu đãi mới nhất ở mục Kho Voucher tại /account#vouchers hoặc săn deal trực tiếp ở trang /books?sort=sale nhé!';
            } else {
                $shipList = [];
                $pctList = [];
                $fixList = [];
                foreach ($vouchers as $v) {
                    $code = (string) $v['code'];
                    $min = (int) $v['minimum'];
                    $val = (int) $v['value'];
                    $cap = $v['cap'] !== null ? (int) $v['cap'] : null;
                    $minTxt = $min > 0 ? ('đơn từ ' . number_format($min, 0, ',', '.') . '₫') : 'đơn từ 0₫';
                    if ($v['kind'] === 'shipping' && count($shipList) < 3) {
                        $shipList[] = "**{$code}** (tối đa " . number_format($val, 0, ',', '.') . "₫, {$minTxt})";
                    } elseif ($v['kind'] === 'percentage' && count($pctList) < 4) {
                        $capTxt = $cap ? (', tối đa ' . number_format($cap, 0, ',', '.') . '₫') : '';
                        $pctList[] = "**{$code}** (giảm {$val}%{$capTxt}, {$minTxt})";
                    } elseif ($v['kind'] === 'fixed' && count($fixList) < 3) {
                        $fixList[] = "**{$code}** (giảm " . number_format($val, 0, ',', '.') . "₫, {$minTxt})";
                    }
                }
                $totalV = count($vouchers);
                $sections[] = "Sách Hay hiện có **{$totalV} mã voucher đang áp dụng**! Một số mã nổi bật:\n"
                    . '• **Freeship:** ' . implode('; ', $shipList) . "\n"
                    . '• **Giảm theo %:** ' . implode('; ', $pctList) . "\n"
                    . '• **Giảm tiền trực tiếp:** ' . implode('; ', $fixList) . "\n"
                    . 'Bạn có thể xem toàn bộ và lưu mã tại /account#vouchers hoặc nhập trực tiếp ở bước thanh toán /checkout nhé!';
            }
        }

        // Cách đặt hàng / thanh toán / kiểm tra đơn / hủy đơn / hội viên
        if (preg_match('/\b(cach mua|dat hang|mua nhu the nao|huong dan mua|thanh toan|cod|vietqr|chuyen khoan|tra cuu don|kiem tra don|theo doi don|huy don|hoi vien|sach xu|tich diem)\b/', $qClean)) {
            $pay = $snap['bankAvailable']
                ? 'COD (tiền mặt, kiểm tra ngoại quan khi nhận), **Chuyển khoản VietQR**, hoặc **Nhận tại nhà sách**'
                : 'COD (tiền mặt, kiểm tra ngoại quan khi nhận) hoặc **Nhận tại nhà sách**';
            $sections[] = "**Hướng dẫn mua hàng & dịch vụ tại Sách Hay:**\n"
                . "• **Đặt hàng nhanh:** Bấm thêm sách vào giỏ → vào /cart chọn sách & áp mã voucher → qua /checkout điền thông tin nhận hàng.\n"
                . "• **Thanh toán:** Hỗ trợ {$pay}.\n"
                . "• **Tra cứu & hủy đơn:** Xem trạng thái đơn hàng bất cứ lúc nào tại /orders (có thể hủy đơn khi còn ở trạng thái Chờ xác nhận).\n"
                . "• **Ưu đãi hội viên:** Đăng ký tài khoản tại /account được tặng ngay **150 Sách Xu** và tích **2%** giá trị mọi đơn hoàn thành.";
        }

        // Vận chuyển / freeship / đổi trả / sách thật
        if (preg_match('/\b(freeship|phi ship|giao hang|van chuyen|doi tra|hoan tien|bao hanh|sach that|chinh hang)\b/', $qClean)) {
            $policyBlock = "**Chính sách giao hàng & cam kết của Sách Hay:**\n"
                . "• **Freeship:** Tự động miễn phí giao hàng toàn quốc cho đơn từ **250.000 ₫** (hoặc dùng mã **FREESHIP0D** cho đơn từ 0₫ tại /account#vouchers).\n"
                . "• **Đổi trả 7 ngày:** Miễn phí đổi mới nếu sách gặp lỗi in ấn từ NXB hoặc hư hỏng khi vận chuyển.\n"
                . "• **100% chính hãng:** Cam kết ấn phẩm thật từ các NXB uy tín, được kiểm tra ngoại quan trước khi thanh toán COD.";
            if ($sections === []) {
                $top = [];
                foreach ($snap['booksOnly'] as $b) {
                    if (!empty($b['inStock'])) {
                        $top[] = $b;
                        if (count($top) >= 2) {
                            break;
                        }
                    }
                }
                if ($top !== []) {
                    $tags = array_map(static fn(array $b): string => '“' . $b['title'] . '” [[' . $b['id'] . ']]', $top);
                    $policyBlock .= "\n\nNhân tiện, bạn có thể tham khảo các tựa sách bán chạy nhất như " . implode(' và ', $tags) . ' bên dưới nhé!';
                }
            }
            $sections[] = $policyBlock;
        }

        // Danh mục / shop bán gì
        if (preg_match('/\b(ban gi|nhung gi|the loai nao|danh muc nao|co may loai|bao nhieu sach|kho sach)\b/', $qClean)) {
            $catLines = [];
            foreach ($snap['catCounts'] as $cName => $cnt) {
                if ($cName === Catalog::TOY_CATEGORY) {
                    continue;
                }
                $catLines[] = "• **{$cName}:** {$cnt} sản phẩm";
            }
            $catTotal = count($catLines);
            $sections[] = "Hiện Sách Hay có **{$snap['totalItems']} sản phẩm** (trong đó **{$snap['onSaleCount']}** sản phẩm đang giảm giá) chia thành {$catTotal} nhóm chính:\n"
                . implode("\n", $catLines)
                . "\nBạn có thể duyệt sách tại /books, săn quà Noel tại /giang-sinh, quay thưởng tại /hoi-sach-online hoặc khám phá Vũ trụ Manga tương tác tại /manga nhé!";
        }

        if ($sections !== []) {
            return implode("\n\n", $sections);
        }

        return null;
    }

    /**
     * @param list<array<string, mixed>> $index
     * @param array<string, array<string, mixed>> $byId
     * @param list<array<string, mixed>> $found
     */
    private function tryReplySpecificBookInquiry(
        string $qNorm,
        string $rawMessage,
        array $index,
        array $byId,
        array $found
    ): ?string {
        $asksAvailability = (bool) preg_match('/\b(co ban|co cuon|co sach|co bo|con hang|co khong|tim cuon)\b/', $qNorm);
        $asksDetailAttr = (bool) preg_match('/\b(gia bao nhieu|bao nhieu tien|gia sao|con khong|con hang|het hang|tac gia|cua ai|ai viet|nxb|nha xuat ban|noi dung|noi ve gi|tom tat|review|hay khong|giam bao nhieu)\b/', $qNorm);

        if (!$asksAvailability && !$asksDetailAttr) {
            return null;
        }
        // Nếu câu mang ý tìm rộng/lọc tiếp ("tìm cuốn khác rẻ hơn", "tìm cuốn bán chạy dưới 100k") thì để bộ gợi ý tổng hợp xử lý
        if (preg_match('/\b(re hon|dat hon|cuon khac|them cuon|con nua|duoi \d|tren \d|ban chay|flash sale|the loai)\b/', $qNorm)) {
            return null;
        }

        $cleanPhrase = self::extractBookSearchPhrase($qNorm);
        $meaningfulTokens = array_values(array_filter(
            explode(' ', $cleanPhrase !== '' ? $cleanPhrase : $qNorm),
            static fn(string $w): bool => strlen($w) >= 2 && !in_array($w, self::STOP_WORDS, true)
        ));
        if ($meaningfulTokens === []) {
            return null;
        }
        $directMatches = $cleanPhrase !== '' ? self::suggest($index, $cleanPhrase, 4) : [];
        if ($directMatches === []) {
            $directMatches = self::suggest($index, $rawMessage, 4);
        }

        $bestBook = null;
        if ($directMatches !== []) {
            $candidate = $directMatches[0];
            $topNorm = self::normalize($candidate['title'] . ' ' . $candidate['author']);
            $matchedCount = 0;
            foreach ($meaningfulTokens as $tk) {
                if (str_contains(' ' . $topNorm . ' ', ' ' . $tk . ' ') || str_contains($topNorm, $tk)) {
                    $matchedCount++;
                }
            }
            if ($meaningfulTokens === [] || $matchedCount >= max(1, (int) ceil(count($meaningfulTokens) * 0.5))) {
                $bestBook = $byId[(string) $candidate['id']] ?? null;
            }
        }

        if ($bestBook !== null) {
            return $this->describeSingleBookDetail($bestBook, $qNorm);
        }

        if ($asksAvailability) {
            $hasCategoryKeyword = false;
            foreach (self::TOPIC_CATEGORY_KEYWORDS as $kwList) {
                foreach ($kwList as $kw) {
                    if (str_contains($qNorm, $kw)) {
                        $hasCategoryKeyword = true;
                        break 2;
                    }
                }
            }
            if ($hasCategoryKeyword && $found !== []) {
                $alt = array_slice($found, 0, 2);
                $altDesc = array_map(
                    static fn(array $b): string => sprintf('“%s” [[%s]] (%s)', $b['title'], $b['id'], $b['priceFormatted']),
                    $alt
                );
                return 'Hiện tại cửa hàng Sách Hay chưa có đúng đầu sách bạn vừa hỏi trong kho. Tuy nhiên cùng chủ đề này, bạn có thể tham khảo ' . implode(' hoặc ', $altDesc) . ' bên dưới nhé!';
            }
            return 'Hiện tại cửa hàng Sách Hay chưa có đầu sách bạn vừa hỏi trong kho. Bạn có thể chia sẻ thêm thể loại yêu thích (Văn học, Kinh tế, Kỹ năng sống, Truyện tranh...) để mình gợi ý cuốn tương tự đang có sẵn nhé!';
        }

        return null;
    }

    /**
     * @param list<array<string, mixed>> $index
     * @param array<string, mixed> $snap
     * @param list<array<string, mixed>> $found
     * @param list<string> $excludeBookIds
     */
    private function tryReplySpecialQueries(
        string $qNorm,
        array $index,
        array $snap,
        array $found,
        array $excludeBookIds
    ): ?string {
        $intent = self::parseSearchIntent($qNorm);

        // Hỏi Flash Sale / giảm giá mạnh nhất
        if ($intent['wantsSale'] && !preg_match('/\b(duoi|tu|tren)\s*\d/', $qNorm) && count(explode(' ', $qNorm)) <= 10) {
            $picks = [];
            foreach ($snap['topSale'] as $b) {
                if (!in_array((string) $b['id'], $excludeBookIds, true)) {
                    $picks[] = $b;
                }
                if (count($picks) >= 3) {
                    break;
                }
            }
            if ($picks === []) {
                $picks = array_slice($snap['topSale'], 0, 3);
            }
            if ($picks !== []) {
                return "Hiện Sách Hay đang có **{$snap['onSaleCount']} sản phẩm giảm giá** trong chương trình Flash Sale Giờ Vàng! Nổi bật nhất gồm:\n"
                    . $this->formatBookBullets($picks)
                    . "\nBạn có thể săn thêm toàn bộ ưu đãi tại /books?sort=sale nhé!";
            }
        }

        // Hỏi sách/sản phẩm rẻ nhất / đắt nhất
        if ($intent['wantsCheap'] && preg_match('/\b(re nhat|thap nhat)\b/', $qNorm)) {
            $wantAnyProduct = $intent['wantsStationery'] || !empty($intent['wantsToy']);
            $pool = !empty($intent['wantsToy'])
                ? array_values(array_filter($index, static fn(array $b): bool => ($b['category'] ?? '') === 'Mô Hình - Đồ Chơi'))
                : ($intent['wantsStationery'] ? $index : $snap['booksOnly']);
            $inStockPool = array_values(array_filter($pool, static fn(array $b): bool => !empty($b['inStock'])));
            usort($inStockPool, static fn(array $a, array $b): int => (int) $a['price'] <=> (int) $b['price']);
            $picks = array_slice($inStockPool, 0, 3);
            if ($picks !== []) {
                $label = $wantAnyProduct ? 'sản phẩm' : 'đầu sách';
                return "Các {$label} có mức giá mềm nhất đang còn hàng tại Sách Hay:\n"
                    . $this->formatBookBullets($picks);
            }
        }
        if ($intent['wantsExpensive']) {
            $pool = !empty($intent['wantsToy'])
                ? array_values(array_filter($index, static fn(array $b): bool => ($b['category'] ?? '') === 'Mô Hình - Đồ Chơi'))
                : ($intent['wantsStationery'] ? $index : $snap['booksOnly']);
            $inStockPool = array_values(array_filter($pool, static fn(array $b): bool => !empty($b['inStock'])));
            usort($inStockPool, static fn(array $a, array $b): int => (int) $b['price'] <=> (int) $a['price']);
            $picks = array_slice($inStockPool, 0, 3);
            if ($picks !== []) {
                return "Các sản phẩm phiên bản đặc biệt / giá trị cao nổi bật đang còn hàng:\n"
                    . $this->formatBookBullets($picks);
            }
        }

        // Hỏi bí quyết đọc sách / thói quen đọc
        if (preg_match('/\b(bi quyet doc|cach doc sach|doc sach hieu qua|tai sao nen doc|luoi doc|buon ngu khi doc)\b/', $qNorm)) {
            $picks = array_slice($found, 0, 2);
            $tip = "Để duy trì thói quen đọc sách hứng thú mà không bị chán hay buồn ngủ, bạn có thể thử 3 mẹo nhỏ:\n"
                . "• **Chọn cuốn ngắn, gần vấn đề bạn đang quan tâm** thay vì ép mình đọc sách quá hàn lâm ngay từ đầu.\n"
                . "• **Đọc 10–15 trang cố định mỗi ngày** (ví dụ trước khi ngủ hoặc lúc uống cà phê sáng) để tạo phản xạ tự nhiên.\n"
                . "• **Ghi lại 1 ý hay nhất** sau mỗi chương để thấy sách thực sự hữu ích ngay lập tức.";
            if ($picks !== []) {
                $tip .= "\n\nNếu cần sách dễ đọc, truyền cảm hứng để bắt đầu ngay, bạn xem thử:\n" . $this->formatBookBullets($picks);
            }
            return $tip;
        }

        return null;
    }

    /**
     * Tạo câu trả lời chi tiết cho 1 cuốn sách cụ thể theo khía cạnh khách hỏi.
     *
     * @param array<string, mixed> $b
     */
    private function describeSingleBookDetail(array $b, string $qNorm): string
    {
        $title = (string) $b['title'];
        $id = (string) $b['id'];
        $author = (string) $b['author'];
        $pub = trim((string) ($b['publisher'] ?? ''));
        $cat = trim((string) ($b['category'] ?? ''));
        $price = (string) $b['priceFormatted'];
        $orig = (string) ($b['originalPriceFormatted'] ?? $price);
        $disc = (int) ($b['discountPercent'] ?? 0);
        $stock = (int) ($b['stock'] ?? 0);
        $sold = (int) ($b['soldCount'] ?? 0);
        $desc = trim((string) ($b['description'] ?? ''));

        $priceLine = $disc > 0
            ? "**{$price}** (đang giảm **{$disc}%** so với giá bìa {$orig})"
            : "**{$price}**";
        $stockLine = $stock > 0 ? "còn **{$stock} cuốn** trong kho" : '**tạm hết hàng**';
        $pubLine = $pub !== '' ? " · NXB: **{$pub}**" : '';

        $lines = [sprintf('Thông tin chi tiết về **“%s”** [[%s]]:', $title, $id)];
        $lines[] = "• **Giá bán:** {$priceLine} | **Tình trạng:** {$stockLine}";
        $lines[] = "• **Tác giả:** {$author}{$pubLine}" . ($cat !== '' ? " · **Danh mục:** {$cat}" : '') . ($sold > 0 ? ' · Đã bán ' . number_format($sold, 0, ',', '.') . ' bản' : '');

        $isBoilerplate = (bool) preg_match('/^Tác phẩm (chất lượng|xuất sắc|tiêu biểu|đặc sắc)/u', $desc);
        if ($desc !== '' && (!$isBoilerplate || str_contains($qNorm, 'noi dung') || str_contains($qNorm, 'tom tat') || str_contains($qNorm, 'noi ve'))) {
            $summary = mb_substr($desc, 0, 260, 'UTF-8');
            if (mb_strlen($desc, 'UTF-8') > 260) {
                $summary = rtrim($summary, " ,;.") . '...';
            }
            $lines[] = "• **Giới thiệu:** {$summary}";
        }
        $lines[] = 'Bạn có thể bấm trực tiếp vào thẻ sách bên dưới để xem đầy đủ hoặc thêm vào giỏ hàng nhé!';
        return implode("\n", $lines);
    }

    /**
     * @param list<array<string, mixed>> $picks
     */
    private function formatBookBullets(array $picks): string
    {
        $bullets = [];
        foreach ($picks as $b) {
            $cat = trim((string) ($b['category'] ?? ''));
            $desc = trim((string) ($b['description'] ?? ''));
            $sold = (int) ($b['soldCount'] ?? 0);
            $disc = (int) ($b['discountPercent'] ?? 0);
            $isBoilerplate = (bool) preg_match('/^Tác phẩm (chất lượng|xuất sắc|tiêu biểu|đặc sắc)/u', $desc);

            $reason = '';
            if ($desc !== '' && !$isBoilerplate) {
                $firstSentence = preg_split('/(?<=[.!?])\s+/u', $desc, 2)[0] ?? $desc;
                $reason = mb_substr(trim($firstSentence), 0, 120, 'UTF-8');
                if (mb_strlen($firstSentence, 'UTF-8') > 120) {
                    $reason = rtrim($reason, " ,;.") . '...';
                }
            } else {
                $parts = [];
                if ($cat !== '') {
                    $parts[] = 'thuộc mục ' . $cat;
                }
                if ($disc > 0) {
                    $parts[] = 'đang giảm ' . $disc . '%';
                }
                if ($sold > 0) {
                    $parts[] = 'đã bán ' . number_format($sold, 0, ',', '.') . ' bản';
                }
                $reason = $parts !== [] ? ucfirst(implode(', ', $parts)) . '.' : '';
            }

            $priceTag = $disc > 0
                ? sprintf('%s, giảm %d%%', $b['priceFormatted'], $disc)
                : (string) $b['priceFormatted'];

            $line = sprintf('• **“%s”** [[%s]] (%s — %s)', $b['title'], $b['id'], $b['author'], $priceTag);
            if ($reason !== '') {
                $line .= ': ' . $reason;
            }
            $bullets[] = $line;
        }
        return implode("\n", $bullets);
    }

    /**
     * Kiểm tra xem câu hỏi có liên quan thật tới kho sách/chủ đề đọc hay là câu hỏi ngoài lề hoàn toàn.
     *
     * @param list<string> $meaningfulTokens
     * @param list<array<string, mixed>> $found
     */
    private function hasRealCatalogRelevance(string $qNorm, array $meaningfulTokens, array $found): bool
    {
        if (preg_match('/\b(thoi tiet|du bao thoi tiet|nhiet do|hom nay troi|may gio roi|ket qua xo so|ti so bong da)\b/', $qNorm)) {
            return false;
        }
        if (preg_match('/\b(sach|truyen|truyen tranh|manga|comic|van hoc|kinh te|tam ly|ky nang|thieu nhi|giao khoa|ngoai van|van phong pham|tac gia|nha xuat ban|mua|dat hang|gia|re|dat|sale|giam|qua tang|doc|re hon|khac|them)\b/', $qNorm)) {
            return true;
        }
        foreach (self::TOPIC_CATEGORY_KEYWORDS as $kwList) {
            foreach ($kwList as $kw) {
                if (str_contains($qNorm, $kw)) {
                    return true;
                }
            }
        }
        foreach (array_keys(self::SEMANTIC_EXPANSIONS) as $trigger) {
            if (str_contains($qNorm, $trigger)) {
                return true;
            }
        }
        if ($found === [] || $meaningfulTokens === []) {
            return false;
        }
        $top = $found[0];
        $titleAuthorCat = ' ' . (string) ($top['_s'] ?? '') . ' ';
        $hitCount = 0;
        foreach ($meaningfulTokens as $tk) {
            if (strlen($tk) >= 3 && preg_match('/\b' . preg_quote($tk, '/') . '\b/', $titleAuthorCat) === 1) {
                $hitCount++;
            }
        }
        return $hitCount >= 1;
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
            'generation_config' => [
                'max_output_tokens' => 1600,
            ],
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
     * Gọi nhanh chuỗi nhà cung cấp AI cho các tính năng thông minh (PDP Insight, AI Finder, Admin AI).
     *
     * @return array{0: string, 1: string}
     */
    private function dispatchSimplePrompt(string $system, string $userPrompt, bool $preferPro = false, int $maxTokens = 850): array
    {
        $history = [['role' => 'user', 'content' => $userPrompt]];

        $deepSeekKey = Env::get('DEEPSEEK_API_KEY');
        if ($deepSeekKey !== '') {
            $dsFlash = Env::get('DEEPSEEK_MODEL', 'deepseek-flash');
            $dsPro = Env::get('DEEPSEEK_PRO_MODEL', 'deepseek-v4-pro');
            $order = $preferPro ? [$dsPro, $dsFlash] : [$dsFlash, $dsPro];
            foreach (array_values(array_unique(array_filter($order))) as $dsModel) {
                try {
                    $text = $this->callDeepSeek($deepSeekKey, $dsModel, $system, $history, $maxTokens, 0.4);
                    if (trim($text) !== '') {
                        return [$text, 'deepseek'];
                    }
                } catch (Throwable $e) {
                    error_log('Sách Hay AI Simple (DeepSeek ' . $dsModel . '): ' . $e->getMessage());
                }
            }
        }

        $geminiKey = Env::get('GEMINI_API_KEY');
        if ($geminiKey !== '') {
            $gModel = Env::get('GEMINI_MODEL', 'gemini-3.5-flash-lite');
            try {
                $text = $this->callGemini($geminiKey, $gModel, $system, $history);
                if (trim($text) !== '') {
                    return [$text, 'gemini'];
                }
            } catch (Throwable $e) {
                error_log('Sách Hay AI Simple (Gemini): ' . $e->getMessage());
            }
        }

        $groqKey = Env::get('GROQ_API_KEY');
        if ($groqKey !== '') {
            try {
                $text = $this->callOpenAiCompatible(
                    'https://api.groq.com/openai/v1/chat/completions',
                    $groqKey,
                    Env::get('GROQ_MODEL', 'llama-3.3-70b-versatile'),
                    $system,
                    $history,
                    $maxTokens
                );
                if (trim($text) !== '') {
                    return [$text, 'groq'];
                }
            } catch (Throwable $e) {
                error_log('Sách Hay AI Simple (Groq): ' . $e->getMessage());
            }
        }

        $openRouterKey = Env::get('OPENROUTER_API_KEY');
        if ($openRouterKey !== '') {
            try {
                $text = $this->callOpenAiCompatible(
                    'https://openrouter.ai/api/v1/chat/completions',
                    $openRouterKey,
                    Env::get('OPENROUTER_MODEL', 'meta-llama/llama-3.3-70b-instruct:free'),
                    $system,
                    $history,
                    $maxTokens
                );
                if (trim($text) !== '') {
                    return [$text, 'openrouter'];
                }
            } catch (Throwable $e) {
                error_log('Sách Hay AI Simple (OpenRouter): ' . $e->getMessage());
            }
        }

        return ['', 'local-catalog'];
    }

    /**
     * Gọi DeepSeek Chat Completions API (deepseek-flash / deepseek-v4-pro).
     *
     * @param list<array{role:string, content:string}> $history
     */
    private function callDeepSeek(
        string $apiKey,
        string $model,
        string $system,
        array $history,
        int $maxTokens = 1050,
        float $temperature = 0.45
    ): string {
        return $this->callOpenAiCompatible(
            'https://api.deepseek.com/chat/completions',
            $apiKey,
            $model,
            $system,
            $history,
            $maxTokens,
            $temperature
        );
    }

    /**
     * Gọi nhà cung cấp chuẩn OpenAI Chat Completions (DeepSeek / Groq / OpenRouter).
     *
     * @param list<array{role:string, content:string}> $history
     */
    private function callOpenAiCompatible(
        string $endpoint,
        string $apiKey,
        string $model,
        string $system,
        array $history,
        int $maxTokens = 950,
        ?float $temperature = null
    ): string {
        $messages = [['role' => 'system', 'content' => $system]];
        foreach ($history as $m) {
            $messages[] = ['role' => $m['role'], 'content' => $m['content']];
        }

        $payload = [
            'model' => $model,
            'messages' => $messages,
            'max_tokens' => $maxTokens,
        ];
        // Reserve the short token budget for the visible answer.
        if ($endpoint === 'https://api.deepseek.com/chat/completions' && str_starts_with($model, 'deepseek-v4-')) {
            $payload['thinking'] = ['type' => 'disabled'];
        }
        if ($temperature !== null) {
            $payload['temperature'] = $temperature;
        }

        $body = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);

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
