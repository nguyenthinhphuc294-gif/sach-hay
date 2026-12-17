<?php
declare(strict_types=1);

// Run against the demo catalog in a new SQLite database, never the store.
if (PHP_SAPI !== 'cli') exit;
require_once __DIR__ . '/../php-mvc/Models/Env.php';
require_once __DIR__ . '/../php-mvc/Http.php';
require_once __DIR__ . '/../php-mvc/Models/Database.php';
require_once __DIR__ . '/../php-mvc/Models/Catalog.php';

function checkCatalog(bool $ok, string $message): void
{
    if (!$ok) throw new RuntimeException($message);
}

checkCatalog(putenv('SACHHAY_DB_FILE=:memory:') && Env::get('SACHHAY_DB_FILE') === ':memory:', 'Need memory DB');
$db = new Database();
$catalog = new Catalog($db);
$booksOnly = ['excludeCategory' => Catalog::TOY_CATEGORY];
$manga = 'Manga - Comic';

function checkScope(Catalog $catalog, string $category, string $sort, array $filters): array
{
    $summary = $catalog->catalogSummary($category, '', $filters, $sort);
    $rows = [];
    for ($page = 1; ; $page++) {
        $result = $catalog->browse('', $category, $sort, $page, $filters);
        array_push($rows, ...$result['books']);
        if ($page === $result['pages']) break;
    }
    $sale = $stock = $max = 0;
    foreach ($rows as $row) {
        $original = Catalog::details($row)['originalPrice'] ?? 0;
        if ($original > $row['price']) {
            $sale++;
            $max = max($max, (int) round(100 * (1 - $row['price'] / $original)));
        }
        if ($row['stock'] > 0) $stock++;
    }
    checkCatalog(count($rows) === count(array_unique(array_column($rows, 'id'))), 'Duplicate pages');
    checkCatalog($summary['totalScope'] === count($rows) && $result['total'] === count($rows), 'Wrong scope');
    checkCatalog($summary['inStockCount'] === $stock, 'Wrong stock');
    checkCatalog($summary['saleCount'] === $sale && $summary['maxDiscount'] === $max, 'Wrong discount');
    checkCatalog($sort !== 'sale' || $sale === count($rows), 'Sale includes full price');
    return $summary;
}

foreach ([['', $booksOnly], [$manga, []], [Catalog::TOY_CATEGORY, []]] as [$category, $filters]) {
    foreach (['', 'sale'] as $sort) {
        $summary = checkScope($catalog, $category, $sort, $filters);
        echo ($category ?: 'Books') . " $sort " . $summary['totalScope'] . ' / ' . $summary['saleCount'] . PHP_EOL;
    }
}
$count = 0;
foreach (Catalog::pricePresets(true) as $label => [, $min, $max]) {
    $bucket = checkScope($catalog, Catalog::TOY_CATEGORY, 'price', ['minPrice'=>$min, 'maxPrice'=>$max]);
    $count += $bucket['totalScope'];
    echo $label . ' ' . $bucket['totalScope'] . PHP_EOL;
}
checkCatalog($count === $catalog->toyCount(), 'Model price buckets overlap or miss products');
checkCatalog(!isset(Catalog::collectionPresets(true)['gift']), 'Book-only filter in models');
$filtered = checkScope($catalog, $manga, 'price', ['subtag'=>'Dragon Ball','maxPrice'=>50000,'inStock'=>true]);
checkCatalog($filtered['totalScope'] > 0, 'Missing Dragon Ball');
checkCatalog(checkScope($catalog, '', '', ['maxPrice'=>1])['totalScope'] === 0, 'Empty results');
$ids = fn(string $term) => array_column($catalog->browse($term)['books'], 'id');
checkCatalog($ids('Nhà Giả Kim') && $ids('Nhà Giả Kim') === $ids('nha gia kim'), 'Accents');

$picks = $catalog->seriesSpotlights();
foreach (['Dragon Ball', 'Conan', 'One Piece', 'Naruto', 'Doraemon', 'Spy x Family'] as $series) {
    checkCatalog(isset($picks[$series]['manga']), "Missing manga for $series");
    foreach ($picks[$series] as $type=>$item) {
        $row = $catalog->book($item['id']);
        checkCatalog($row && $row['stock'] > 0 && $row['price'] === $item['price'], 'Invalid item');
        checkCatalog(mb_stripos($row['title'], $series) !== false, 'Unrelated item');
        checkCatalog(Catalog::details($row)['categoryName'] === ($type === 'manga' ? $manga : Catalog::TOY_CATEGORY), 'Wrong category');
    }
}
$id = $picks['Conan']['model']['id'];
$db->run('UPDATE books SET stock=0 WHERE id=?', [$id]);
checkCatalog(($catalog->seriesSpotlights()['Conan']['model']['id'] ?? '') !== $id, 'Out-of-stock pick');
checkScope($catalog, Catalog::TOY_CATEGORY, '', []);
checkScope($catalog, Catalog::TOY_CATEGORY, '', ['inStock'=>true]);
$db->run('UPDATE books SET stock=1,active=0 WHERE id=?', [$id]);
checkCatalog(($catalog->seriesSpotlights()['Conan']['model']['id'] ?? '') !== $id, 'Hidden pick');
checkScope($catalog, Catalog::TOY_CATEGORY, 'sale', []);
$db->run("INSERT INTO books(id,title,price,stock,cover_path) VALUES('sample-null','sample',100,1,'/cover-placeholder.svg')");
checkScope($catalog, '', '', $booksOnly);
$db->run("UPDATE books SET active=0");
checkCatalog(!$catalog->seriesSpotlights(), 'Empty catalog has picks');
checkScope($catalog, '', '', []);
echo "Catalog checks passed.\n";
