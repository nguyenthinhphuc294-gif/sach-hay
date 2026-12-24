<?php
declare(strict_types=1);

final class BookSearchIndex
{
    private const CACHE_TTL_SECONDS = 600;
    private const CACHE_VERSION = 2;

    /** @var list<array<string, mixed>>|null */
    private static ?array $memoryIndex = null;
    private static int $memoryExpiresAt = 0;
    private static int $memoryDbMtime = 0;

    public const VIETNAMESE_MAP = [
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
        'Ê'=>'e','Ề'=>'e','Ế'=>'e','Ệ'=>'e','Ể'=>'e','Ễ'=>'a',
        'Ì'=>'i','Í'=>'i','Ị'=>'i','Ỉ'=>'i','Ĩ'=>'i',
        'Ò'=>'o','Ó'=>'o','Ọ'=>'o','Ỏ'=>'o','Õ'=>'o',
        'Ô'=>'o','Ồ'=>'o','Ố'=>'o','Ộ'=>'o','Ổ'=>'o','Ỗ'=>'o',
        'Ơ'=>'o','Ờ'=>'o','Ớ'=>'o','Ợ'=>'o','Ở'=>'o','Ỡ'=>'o',
        'Ù'=>'u','Ú'=>'u','Ụ'=>'u','Ủ'=>'u','Ũ'=>'u',
        'Ư'=>'u','Ừ'=>'u','Ứ'=>'u','Ự'=>'u','Ử'=>'u','Ữ'=>'u',
        'Ỳ'=>'y','Ý'=>'y','Ỵ'=>'y','Ỷ'=>'y','Ỹ'=>'y',
        'Đ'=>'d',
    ];

    public function __construct(private Database $db) {}

    // Correct only unambiguous single-word typos in actual catalog titles.
    public static function correctedTitle(array $index, string $query): ?string
    {
        $word = self::normalize($query);
        if (!preg_match('/^[a-z]{5,28}$/D', $word)) return null;
        $matches = [];
        foreach ($index as $book) {
            foreach (preg_split('/[^\p{L}]+/u', $book['title'] ?? '') as $token) {
                $key = self::normalize($token);
                if ($key === $word) return null;
                if (abs(strlen($key) - strlen($word)) <= 1 && levenshtein($word, $key) === 1) {
                    $matches[$key] = $token;
                    if (count($matches) > 1) return null;
                }
            }
        }
        return $matches ? reset($matches) : null;
    }

    public static function normalize(string $s): string
    {
        if ($s === '') {
            return '';
        }
        $mapped = strtr($s, [
            'Ễ' => 'e',
        ] + self::VIETNAMESE_MAP);
        $lower = mb_strtolower($mapped, 'UTF-8');
        $stripped = preg_replace('/\p{Mn}+/u', '', $lower) ?? $lower;
        $ascii = preg_replace('/[^a-z0-9\s]+/', ' ', $stripped) ?? $stripped;
        $collapsed = preg_replace('/\s+/', ' ', $ascii) ?? $ascii;
        return trim($collapsed);
    }

    /**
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
            $effectiveOrig = $originalPrice > $price ? $originalPrice : $price;
            $discountPercent = $effectiveOrig > $price
                ? (int) round(100 * (1 - $price / $effectiveOrig))
                : 0;
            $author = trim((string) ($details['author'] ?? ''));
            $publisher = trim((string) ($details['publisher'] ?? ''));
            $isbn = trim((string) ($details['isbn'] ?? ''));
            $category = trim((string) ($details['categoryName'] ?? ''));
            $description = trim((string) ($details['description'] ?? ''));
            $stock = (int) ($row['stock'] ?? 0);

            $books[] = [
                'id' => $id,
                'title' => (string) $row['title'],
                'author' => $author !== '' ? $author : 'Nhiều tác giả',
                'publisher' => $publisher,
                'isbn' => $isbn,
                'url' => '/books/' . rawurlencode($id),
                'price' => $price,
                'priceFormatted' => number_format($price, 0, ',', '.') . ' ₫',
                'originalPrice' => $effectiveOrig,
                'originalPriceFormatted' => number_format($effectiveOrig, 0, ',', '.') . ' ₫',
                'discountPercent' => $discountPercent,
                'image' => (string) $row['cover_path'],
                'category' => $category,
                'description' => $description,
                'stock' => $stock,
                'inStock' => $stock > 0,
                'soldCount' => (int) ($row['sold_count'] ?? 0),
            ];
        }
        return $books;
    }

    /**
     * @param list<array<string, mixed>> $books
     * @return list<array<string, mixed>>
     */
    public static function indexBooks(array $books): array
    {
        $indexed = [];
        foreach ($books as $b) {
            $t = self::normalize((string) $b['title']);
            $a = self::normalize((string) $b['author']);
            $p = self::normalize((string) ($b['publisher'] ?? ''));
            $c = self::normalize((string) ($b['category'] ?? ''));
            $isbnNorm = self::normalize((string) ($b['isbn'] ?? ''));
            $d = self::normalize(mb_substr((string) ($b['description'] ?? ''), 0, 400, 'UTF-8'));
            $b['_t'] = $t;
            $b['_tw'] = $t !== '' ? explode(' ', $t) : [];
            $b['_a'] = $a;
            $b['_aw'] = $a !== '' ? explode(' ', $a) : [];
            $b['_p'] = $p;
            $b['_c'] = $c;
            $b['_s'] = trim($t . ' ' . $a . ' ' . $p . ' ' . $c . ' ' . $isbnNorm);
            $b['_d'] = $d;
            $indexed[] = $b;
        }
        return $indexed;
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function getIndexedBooks(): array
    {
        $now = time();
        $dbFile = Env::get('SACHHAY_DB_FILE') ?: dirname(__DIR__) . '/storage/sachhay.sqlite';
        if ($dbFile === ':memory:') {
            return self::indexBooks($this->getBooks());
        }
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
                    && (int) ($cached['v'] ?? 0) === self::CACHE_VERSION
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
                'v' => self::CACHE_VERSION,
                'expiresAt' => $expiresAt,
                'dbMtime' => $dbMtime,
                'items' => $indexed,
            ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            LOCK_EX
        );

        return $indexed;
    }

    /**
     * @param list<array<string, mixed>> $index
     * @return list<array<string, mixed>>
     */
    public static function suggest(array $index, string $query, int $limit = 8): array
    {
        $trimmed = mb_substr(trim($query), 0, 100, 'UTF-8');
        $q = self::normalize($trimmed);
        if (preg_match('/^[a-z]{5,28}$/D', $q) && !array_filter($index, static fn($b) => str_contains($b['_t'], $q))) {
            $q = self::normalize(self::correctedTitle($index, $trimmed) ?? $trimmed);
        }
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
            'discountPercent' => (int) ($b['discountPercent'] ?? 0),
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
}
