<?php
declare(strict_types=1);

final class Database extends PDO
{
    public int $queryCount = 0;
    public int $execCount = 0;

    public function __construct()
    {
        $file = Env::get('SACHHAY_DB_FILE') ?: dirname(__DIR__) . '/storage/sachhay.sqlite';
        $directory = dirname($file);
        if (!is_dir($directory) && !@mkdir($directory, 0700, true) && !is_dir($directory)) {
            throw new RuntimeException('Cannot create private database directory');
        }
        parent::__construct('sqlite:' . $file, null, null, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);
        $this->exec('PRAGMA busy_timeout=5000');
        $this->exec('PRAGMA journal_mode=WAL');
        $this->exec('PRAGMA foreign_keys=ON');
        $this->sqliteCreateFunction('sachhay_search', static function (string $value): string {
            return preg_replace(
                ['/[̀-ͯ]/u', '/[àáạảãâầấậẩẫăằắặẳẵ]/u', '/[èéẹẻẽêềếệểễ]/u', '/[ìíịỉĩ]/u',
                 '/[òóọỏõôồốộổỗơờớợởỡ]/u', '/[ùúụủũưừứựửữ]/u', '/[ỳýỵỷỹ]/u', '/đ/u'],
                ['', 'a', 'e', 'i', 'o', 'u', 'y', 'd'], mb_strtolower($value, 'UTF-8')
            );
        }, 1, PDO::SQLITE_DETERMINISTIC);
        $this->sqliteCreateFunction('sachhay_lower', static fn(string $value): string => mb_strtolower($value, 'UTF-8'), 1);
        $currentVersion = 0;
        try {
            $readyRow = $this->one('SELECT version FROM schema_ready LIMIT 1');
            $currentVersion = (int) ($readyRow['version'] ?? 0);
        } catch (PDOException) {
            $currentVersion = 0;
        }
        if ($currentVersion < 10) {
            $this->write(function (): void {
                if (!$this->one("SELECT name FROM sqlite_master WHERE type='table' AND name='schema_ready'")) {
                    $this->install();
                }
                $version = (int) $this->one('SELECT version FROM schema_ready')['version'];
                if ($version < 2) {
                    $details = json_decode(file_get_contents(dirname(__DIR__) . '/book-metadata.json'), true, 64, JSON_THROW_ON_ERROR);
                    foreach ($details as $id => $book) {
                        $this->run('UPDATE books SET catalog=? WHERE id=? AND catalog IS NULL',
                            [json_encode($book, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),$id]);
                    }
                    $this->exec('UPDATE schema_ready SET version=2');
                }
                if ($version < 3) {
                    $this->exec('CREATE TABLE IF NOT EXISTS newsletter_subscribers (email TEXT PRIMARY KEY, created_at TEXT NOT NULL)');
                    $this->exec('UPDATE schema_ready SET version=3');
                }
                if ($version < 4) {
                    $this->exec('CREATE TABLE IF NOT EXISTS wishlists (customer_id TEXT NOT NULL REFERENCES customers(id) ON DELETE CASCADE, book_id TEXT NOT NULL REFERENCES books(id) ON DELETE CASCADE, created_at TEXT NOT NULL, PRIMARY KEY(customer_id, book_id))');
                    $this->exec('CREATE TABLE IF NOT EXISTS book_reviews (id TEXT PRIMARY KEY, book_id TEXT NOT NULL REFERENCES books(id) ON DELETE CASCADE, customer_id TEXT REFERENCES customers(id) ON DELETE SET NULL, reviewer_name TEXT NOT NULL, rating INTEGER NOT NULL CHECK(rating BETWEEN 1 AND 5), comment TEXT NOT NULL, verified_purchase INTEGER NOT NULL DEFAULT 0, created_at TEXT NOT NULL)');
                    $this->exec('CREATE INDEX IF NOT EXISTS book_reviews_book ON book_reviews(book_id, created_at DESC)');
                    $this->exec('UPDATE schema_ready SET version=4');
                }
                if ($version < 5) {
                    $this->exec('CREATE TABLE IF NOT EXISTS customer_profiles (customer_id TEXT PRIMARY KEY REFERENCES customers(id) ON DELETE CASCADE, full_name TEXT, phone TEXT, province TEXT, district TEXT, ward TEXT, address TEXT, updated_at TEXT NOT NULL)');
                    $this->exec("CREATE INDEX IF NOT EXISTS books_active_cat ON books(active, json_extract(catalog, '$.categoryName'), sold_count DESC)");
                    $this->exec('CREATE INDEX IF NOT EXISTS books_active_price ON books(active, price)');
                    $this->exec('CREATE INDEX IF NOT EXISTS books_active_sold ON books(active, sold_count DESC)');
                    $this->exec('CREATE INDEX IF NOT EXISTS orders_created ON orders(created_at DESC, id DESC)');
                    $this->exec("CREATE INDEX IF NOT EXISTS orders_status_created ON orders(json_extract(payload, '$.order.status'), created_at DESC)");
                    $this->exec('UPDATE schema_ready SET version=5');
                }
                if ($version < 6) {
                    $this->exec('UPDATE schema_ready SET version=6');
                }
                if ($version < 7) {
                    $this->seedChristmasDecorItems();
                    $this->exec('UPDATE schema_ready SET version=7');
                }
                if ($version < 8) {
                    $localFixes = [
                        'stn-157' => '/covers/categories/stn-157.webp',
                        'book-77' => '/covers/about/book-77.webp',
                        'book-206' => '/covers/categories/book-199.webp',
                        'book-216' => '/covers/categories/book-199.webp',
                        'book-346' => '/covers/categories/book-328.webp',
                    ];
                    foreach ($localFixes as $fid => $fPath) {
                        $this->run('UPDATE books SET cover_path = ? WHERE id = ?', [$fPath, $fid]);
                    }
                    $this->exec('UPDATE schema_ready SET version=8');
                }
                if ($version < 9) {
                    // Xóa toàn bộ 12 mã mô hình AI giả lập (book-413..book-424) và cập nhật 14 sản phẩm Noel chính hãng thật 100%
                    $this->exec("DELETE FROM books WHERE id IN ('book-413','book-414','book-415','book-416','book-417','book-418','book-419','book-420','book-421','book-422','book-423','book-424')");
                    $this->seedChristmasDecorItems();
                    $this->exec('UPDATE schema_ready SET version=9');
                }
                if ($version < 10) {
                    require_once __DIR__ . '/CafeMenuStore.php';
                    CafeMenuStore::ensureSchemaAndSeed($this);
                    $this->exec('UPDATE schema_ready SET version=10');
                }
            });
        }
    }

    private function seedChristmasDecorItems(): void
    {
        $seedFile = dirname(__DIR__) . '/christmas-decor-seed.php';
        if (!is_file($seedFile)) {
            return;
        }
        $items = require $seedFile;
        if (!is_array($items)) {
            return;
        }
        foreach ($items as $it) {
            $catalogMeta = [
                'categoryName' => $it['categoryName'],
                'noelGroup' => $it['noelGroup'],
                'author' => $it['author'],
                'publisher' => $it['publisher'],
                'isbn' => $it['isbn'],
                'originalPrice' => (int) $it['originalPrice'],
                'description' => $it['description'],
            ];
            $this->run(
                'INSERT INTO books(id, title, price, stock, sold_count, cover_path, active, catalog, created_at)
                 VALUES(?, ?, ?, ?, ?, ?, 1, ?, NULL)
                 ON CONFLICT(id) DO UPDATE SET
                     title = excluded.title,
                     price = excluded.price,
                     stock = excluded.stock,
                     sold_count = excluded.sold_count,
                     cover_path = excluded.cover_path,
                     catalog = excluded.catalog,
                     active = 1,
                     created_at = NULL',
                [
                    $it['id'],
                    $it['title'],
                    (int) $it['price'],
                    (int) $it['stock'],
                    (int) $it['soldCount'],
                    $it['coverImage'],
                    json_encode($catalogMeta, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
                ]
            );
        }
    }

    private function seedFlagshipAnimeFigures(): void
    {
        $seedFile = dirname(__DIR__) . '/anime-figures-seed.php';
        if (!is_file($seedFile)) {
            return;
        }
        $figures = require $seedFile;
        if (!is_array($figures)) {
            return;
        }
        $createdBase = time();
        foreach ($figures as $idx => $fig) {
            $catalogMeta = [
                'categoryName' => $fig['categoryName'],
                'franchise' => $fig['franchise'],
                'author' => $fig['author'],
                'publisher' => $fig['publisher'],
                'studio' => $fig['studio'],
                'isbn' => $fig['isbn'],
                'originalPrice' => $fig['originalPrice'],
                'scale' => $fig['scale'],
                'heightCm' => $fig['heightCm'],
                'material' => $fig['material'],
                'model3dPreset' => $fig['model3dPreset'],
                'pairedMangaId' => $fig['pairedMangaId'],
                'accessories' => $fig['accessories'],
                'hotspots' => $fig['hotspots'],
                'description' => $fig['description'],
            ];
            $createdAt = gmdate(DATE_ATOM, $createdBase + $idx);
            $this->run(
                'INSERT INTO books(id, title, price, stock, sold_count, cover_path, active, catalog, created_at)
                 VALUES(?, ?, ?, ?, ?, ?, 1, ?, ?)
                 ON CONFLICT(id) DO UPDATE SET
                     title = excluded.title,
                     price = excluded.price,
                     cover_path = excluded.cover_path,
                     catalog = excluded.catalog',
                [
                    $fig['id'],
                    $fig['title'],
                    (int) $fig['price'],
                    (int) $fig['stock'],
                    (int) $fig['soldCount'],
                    $fig['coverImage'],
                    json_encode($catalogMeta, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
                    $createdAt,
                ]
            );
        }
    }

    private function install(): void
    {
        $this->exec(file_get_contents(dirname(__DIR__) . '/schema.sql'));
        $seed = dirname(__DIR__) . '/demo-books.json';
        $books = json_decode(file_get_contents($seed), true, 512, JSON_THROW_ON_ERROR);
        foreach ($books as $book) {
            $this->run('INSERT INTO books(id,title,price,stock,sold_count,cover_path) VALUES(?,?,?,?,?,?)', [
                $book['id'], $book['title'], $book['price'], $book['stock'], $book['soldCount'] ?? 0, $book['coverImage'],
            ]);
        }
        $now = time();
        $seedVouchers = [
            ['SACHHAY20K', 'fixed', 20000, 150000, null],
            ['GIAM15', 'percentage', 15, 300000, 60000],
            ['FREESHIP', 'shipping', 25000, 100000, null],
            ['FREESHIP0D', 'shipping', 25000, 0, null],
            ['FREESHIP50K', 'shipping', 25000, 50000, null],
            ['SHIP0DONG', 'shipping', 25000, 70000, null],
            ['FREESHIPXTRA', 'shipping', 35000, 150000, null],
            ['SHIPTIETKIEM', 'shipping', 20000, 80000, null],
            ['FREESHIPVIP', 'shipping', 40000, 200000, null],
            ['FREESHIPCUOITUAN', 'shipping', 25000, 99000, null],
            ['FREESHIPHOATOC', 'shipping', 30000, 180000, null],
            ['SHIP24H', 'shipping', 25000, 120000, null],
            ['FREESHIPDONGNAI', 'shipping', 25000, 50000, null],
            ['FREESHIPHCM', 'shipping', 25000, 50000, null],
            ['FREESHIPHN', 'shipping', 25000, 50000, null],
            ['FREESHIPMIENTAY', 'shipping', 25000, 80000, null],
            ['FREESHIPMIENTRUNG', 'shipping', 25000, 80000, null],
            ['SHIPTOANQUOC', 'shipping', 25000, 100000, null],
            ['FREESHIPPLUS', 'shipping', 30000, 160000, null],
            ['BANMOI10', 'percentage', 10, 80000, 30000],
            ['GIAM5', 'percentage', 5, 100000, 25000],
            ['GIAM8', 'percentage', 8, 120000, 35000],
            ['GIAM10', 'percentage', 10, 150000, 40000],
            ['GIAM12', 'percentage', 12, 180000, 50000],
            ['GIAM18', 'percentage', 18, 250000, 70000],
            ['GIAM20', 'percentage', 20, 300000, 80000],
            ['GIAM25', 'percentage', 25, 400000, 100000],
            ['GIAM30', 'percentage', 30, 500000, 120000],
            ['HOIVIEN15', 'percentage', 15, 200000, 60000],
            ['SINHNHAT20', 'percentage', 20, 150000, 70000],
            ['TRIAN10', 'percentage', 10, 130000, 45000],
            ['SACH10K', 'fixed', 10000, 79000, null],
            ['SACH15K', 'fixed', 15000, 110000, null],
            ['SACH25K', 'fixed', 25000, 170000, null],
            ['SACH30K', 'fixed', 30000, 210000, null],
            ['SACH40K', 'fixed', 40000, 260000, null],
            ['SACH50K', 'fixed', 50000, 320000, null],
            ['SACH70K', 'fixed', 70000, 450000, null],
            ['SACH100K', 'fixed', 100000, 650000, null],
            ['KINHTE20K', 'fixed', 20000, 140000, null],
            ['VANHOC15K', 'fixed', 15000, 120000, null],
            ['KYNANG25K', 'fixed', 25000, 160000, null],
            ['THIEUNHI15K', 'fixed', 15000, 100000, null],
        ];
        foreach ($seedVouchers as $voucher) {
            $this->run('INSERT INTO vouchers(code,kind,value,minimum,cap,valid_from,valid_until,max_uses,max_per_user) VALUES(?,?,?,?,?,?,?,?,?)',
                [...$voucher, $now, $now + 365 * 86400, 1000, 10]);
        }
        $this->exec('CREATE TABLE schema_ready (version INTEGER NOT NULL)');
        $this->exec('INSERT INTO schema_ready VALUES (1)');
    }

    public function exec(string $statement): int|false
    {
        $this->execCount++;
        return parent::exec($statement);
    }

    public function run(string $sql, array $args = []): PDOStatement
    {
        $this->queryCount++;
        $statement = $this->prepare($sql);
        foreach (array_values($args) as $index => $value) {
            $type = match (true) { $value === null => PDO::PARAM_NULL, is_int($value) => PDO::PARAM_INT, default => PDO::PARAM_STR };
            $statement->bindValue($index + 1, $value, $type);
        }
        $statement->execute();
        return $statement;
    }

    public function one(string $sql, array $args = []): ?array
    {
        return $this->run($sql, $args)->fetch() ?: null;
    }

    public function write(callable $operation): mixed
    {
        // Take the writer lock before reading stock, voucher counters, or request keys.
        $this->exec('BEGIN IMMEDIATE');
        try {
            $result = $operation();
            $this->exec('COMMIT');
            return $result;
        } catch (Throwable $error) {
            $this->exec('ROLLBACK');
            throw $error;
        }
    }
}
