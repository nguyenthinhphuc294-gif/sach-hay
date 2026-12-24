<?php
declare(strict_types=1);

final class CatalogPage
{
    public function __construct(
        private Database $db,
        private Catalog $catalog,
        private PageController $controller
    ) {}

    public function showCatalogOrHome(string $path, ?string $slugCategory, bool $isModelSection): void
    {
        $home = ($path === '/');
        if ($home) {
            $bundle = $this->catalog->homeBundle($this->controller->customerId());
            $this->controller->renderView('books', 'Nhà sách trực tuyến', $bundle + [
                'home' => true,
                'isModelSection' => false,
                'category' => '',
                'sort' => '',
                'categoryCounts' => [],
                'catalogSummary' => [],
                'priceRange' => '',
                'minPrice' => null,
                'maxPrice' => null,
                'discountOnly' => false,
                'inStockOnly' => false,
                'publisher' => '',
                'authorFilter' => '',
                'subtag' => '',
                'collection' => '',
                'q' => '',
            ]);
            return;
        }

        $query = $this->controller->queryParam('q', 120);
        $category = $isModelSection ? Catalog::TOY_CATEGORY : ($slugCategory ?? $this->controller->queryParam('category', 160));
        $sort = $this->controller->queryParam('sort', 20);
        $priceRange = $this->controller->queryParam('price', 20);
        $minRaw = $this->controller->queryParam('min_price', 12);
        $maxRaw = $this->controller->queryParam('max_price', 12);
        $minPrice = $minRaw !== '' && ctype_digit($minRaw) ? (int) $minRaw : null;
        $maxPrice = $maxRaw !== '' && ctype_digit($maxRaw) ? (int) $maxRaw : null;
        if ($minPrice === null && $maxPrice === null && $priceRange !== '') {
            [$minPrice, $maxPrice] = match ($priceRange) {
                'under-50k' => [0, 50000],
                '50k-100k' => [50000, 100000],
                '100k-200k' => [100000, 200000],
                'over-200k' => [200000, null],
                default => [null, null],
            };
        }
        $discountOnly = $this->controller->queryParam('discount', 4) === '1';
        $inStockOnly = $this->controller->queryParam('in_stock', 4) === '1';
        $publisher = $this->controller->queryParam('publisher', 160);
        $authorFilter = $this->controller->queryParam('author', 120);
        $subtag = $this->controller->queryParam('subtag', 60);
        $franchise = $this->controller->queryParam('franchise', 60);
        $collectionRaw = $this->controller->queryParam('collection', 30);
        $collection = isset(Catalog::collectionPresets()[$collectionRaw]) ? $collectionRaw : '';
        $perPageRaw = (int) $this->controller->queryParam('per_page', 4);
        $perPage = in_array($perPageRaw, [12, 16, 24, 36], true) ? $perPageRaw : 12;
        $excludeToysFromBooks = (!$isModelSection && $category === '' && $query === '' && $franchise === '');

        $extra = [
            'minPrice' => $minPrice,
            'maxPrice' => $maxPrice,
            'discount' => $discountOnly,
            'inStock' => $inStockOnly,
            'publisher' => $publisher,
            'author' => $authorFilter,
            'subtag' => $subtag,
            'franchise' => $franchise,
            'collection' => $collection,
            'perPage' => $perPage,
            'excludeCategory' => $excludeToysFromBooks ? Catalog::TOY_CATEGORY : '',
        ];
        $result = $this->catalog->browse($query, $category, $sort, $this->controller->pageParam(), $extra);
        $correctedQuery = null;
        if ($result['total'] === 0 && $query !== '') {
            $candidate = BookSearchIndex::correctedTitle((new BookSearchIndex($this->db))->getIndexedBooks(), $query);
            if ($candidate !== null) {
                $retry = $this->catalog->browse($candidate, $category, $sort, $this->controller->pageParam(), $extra);
                if ($retry['total'] > 0) {
                    $correctedQuery = $candidate;
                    $result = $retry;
                }
            }
        }
        $categories = $this->catalog->categories(true);
        $categoryCounts = $this->catalog->categoryCounts(true);
        $catalogSummary = $this->catalog->catalogSummary($category, $correctedQuery ?? $query, $extra);
        $ratingMap = $this->catalog->ratingMap(array_column($result['books'], 'id'));
        $showcase3dItems = ($isModelSection || $category === 'Manga - Comic')
            ? $this->catalog->animeShowcaseItems($franchise, 12)
            : [];
        $emptyPicks = $result['books'] === []
            ? $this->catalog->browse('', $isModelSection ? Catalog::TOY_CATEGORY : '', 'popular', 1, ['perPage' => 4], false)['books']
            : [];

        $collectionLabels = Catalog::collectionPresets();
        $sectionSuffix = $isModelSection ? 'MÔ HÌNH' : 'Tất cả sách';
        $pageTitle = $query !== ''
            ? ('Tìm kiếm "' . $query . '" | ' . $sectionSuffix)
            : ($authorFilter !== ''
                ? ('Tác giả ' . $authorFilter . ' | ' . $sectionSuffix)
                : ($collection !== ''
                    ? (trim(preg_replace('/^[^\p{L}\p{N}]+/u', '', $collectionLabels[$collection])) . ' | ' . $sectionSuffix)
                    : ($sort === 'sale'
                        ? ($isModelSection ? 'Flash Sale MÔ HÌNH' : 'Flash Sale Giờ Vàng')
                        : ($isModelSection ? 'MÔ HÌNH' : ($category ? $category . ' | Tất cả sách' : 'Tất cả sách')))));

        $homeShelves = [];
        $ranking = [];
        $home = false;
        $this->controller->renderView(
            'books',
            $pageTitle,
            $result + compact(
                'home',
                'isModelSection',
                'category',
                'sort',
                'categories',
                'homeShelves',
                'ranking',
                'categoryCounts',
                'catalogSummary',
                'correctedQuery',
                'priceRange',
                'minPrice',
                'maxPrice',
                'discountOnly',
                'inStockOnly',
                'publisher',
                'authorFilter',
                'subtag',
                'franchise',
                'collection',
                'perPage',
                'ratingMap',
                'emptyPicks',
                'showcase3dItems'
            ) + ['q' => $query]
        );
    }

    public function showBookDetail(string $bookId): void
    {
        $book = $this->catalog->book($bookId);
        if (!$book) {
            $this->controller->abortNotFound();
        }
        $details = Catalog::details($book);
        $catName = (string) ($details['categoryName'] ?? '');
        $relatedBooks = $this->catalog->related($catName, $book['id'], 5);
        $seriesData = $this->catalog->sameSeries((string) $book['title'], $catName, $book['id'], 6);
        $crossoverItems = $this->catalog->crossoverItemsForBook($book, $details, 4);
        $pdp3dItem = null;
        if ($catName === Catalog::TOY_CATEGORY) {
            $pdp3dItem = $this->catalog->build3dShowcaseItem($book);
        } elseif ($catName === 'Manga - Comic' && $crossoverItems !== []) {
            $pdp3dItem = $this->catalog->build3dShowcaseItem($crossoverItems[0], (string) $book['title']);
        }
        $reviewsData = $this->catalog->bookReviews($book['id']);
        $allCardIds = array_merge(
            [$book['id']],
            array_column($relatedBooks, 'id'),
            array_column($seriesData['books'], 'id'),
            array_column($crossoverItems, 'id')
        );
        $ratingMap = $this->catalog->ratingMap($allCardIds);
        $promoVouchers = $this->db->run(
            "SELECT code, kind, value, minimum, cap FROM vouchers WHERE active=1 ORDER BY CASE WHEN kind='shipping' THEN 1 WHEN kind='percentage' THEN 2 ELSE 3 END, value DESC LIMIT 4"
        )->fetchAll();

        $samples = require dirname(__DIR__, 2) . '/data/book-samples.php';
        $this->controller->renderView('book', $book['title'], [
            'book' => $book,
            'bookSample' => $samples[$book['id']] ?? null,
            'details' => $details,
            'relatedBooks' => $relatedBooks,
            'seriesBooks' => $seriesData['books'],
            'seriesTitle' => $seriesData['seriesTitle'],
            'crossoverItems' => $crossoverItems,
            'pdp3dItem' => $pdp3dItem,
            'reviewsData' => $reviewsData,
            'ratingMap' => $ratingMap,
            'promoVouchers' => $promoVouchers,
            'customerEmail' => $_SESSION['customer_email'] ?? '',
        ]);
    }

    public function showWishlist(): void
    {
        $customerId = $this->controller->customerId();
        $savedIds = $customerId !== null ? $this->catalog->getWishlistIds($customerId) : [];
        $wishlistBooks = $savedIds !== [] ? $this->catalog->byIds($savedIds) : [];
        $this->controller->renderView('wishlist', 'Sách yêu thích', [
            'wishlistBooks' => $wishlistBooks,
        ]);
    }

    public function submitNewsletter(array $data): never
    {
        $email = Http::email($data['email'] ?? null);
        (new Accounts($this->db))->limit('newsletter', 600, 5);
        $this->db->run('INSERT INTO newsletter_subscribers VALUES(?,?) ON CONFLICT(email) DO NOTHING', [$email, gmdate(DATE_ATOM)]);
        $this->controller->redirectTo('/', 'Đã đăng ký nhận bản tin. Cảm ơn bạn.');
    }

    public function submitContact(array $data): never
    {
        (new Accounts($this->db))->limit('contact', 600, 5);
        $this->db->run('INSERT INTO contacts VALUES(?,?,?,?,?)', [
            bin2hex(random_bytes(16)),
            Http::text($data['name'] ?? null, 100, 2),
            Http::email($data['email'] ?? null),
            Http::text($data['message'] ?? null, 2000, 10),
            gmdate(DATE_ATOM),
        ]);
        $this->controller->redirectTo('/about', 'Đã gửi tin nhắn. Cảm ơn bạn.');
    }
}
