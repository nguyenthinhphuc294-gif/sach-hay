<?php
declare(strict_types=1);

/**
 * Cung cấp dữ liệu truyện tranh Manga chính hãng từ SQLite cho không gian
 * đọc truyện tương tác One Piece Grand Line (/manga & /doc-truyen-manga).
 * Thực thi đúng 1 truy vấn SQLite duy nhất (0 truy vấn ở View).
 */
final class MangaWorldStore
{
    /**
     * @return array{mangaWorldPayload:array<string,mixed>}
     */
    public static function build(Database $db, int $cartCount, string $csrf): array
    {
        $rows = $db->run(
            "SELECT id, title, price, stock, sold_count, cover_path, catalog
             FROM books
             WHERE active = 1
               AND json_extract(catalog, '$.categoryName') = 'Manga - Comic'
             ORDER BY
               CASE WHEN title LIKE '%One Piece%' THEN 0 ELSE 1 END ASC,
               sold_count DESC,
               id ASC
             LIMIT 24"
        )->fetchAll();

        $books = [];
        foreach ($rows as $row) {
            $det = Catalog::details($row);
            $price = (int) ($row['price'] ?? 0);
            $orig = (int) ($det['originalPrice'] ?? 0);
            $discount = ($orig > $price && $orig > 0) ? (int) round(100 * (1 - $price / $orig)) : 0;
            $stock = (int) ($row['stock'] ?? 0);
            $sold = (int) ($row['sold_count'] ?? 0);
            $id = (string) $row['id'];

            $books[] = [
                'id' => $id,
                'title' => (string) $row['title'],
                'price' => $price,
                'priceFormatted' => number_format($price, 0, ',', '.') . ' ₫',
                'originalPrice' => $orig,
                'originalFormatted' => $orig > $price ? (number_format($orig, 0, ',', '.') . ' ₫') : '',
                'discount' => $discount,
                'stock' => $stock,
                'inStock' => $stock > 0,
                'soldCount' => $sold,
                'soldFormatted' => number_format($sold, 0, ',', '.'),
                'cover' => (string) $row['cover_path'],
                'author' => (string) ($det['author'] ?? 'Shonen Jump'),
                'publisher' => (string) ($det['publisher'] ?? 'NXB Kim Đồng'),
                'url' => '/books/' . rawurlencode($id),
            ];
        }

        return [
            'mangaWorldPayload' => [
                'csrf' => $csrf,
                'cartCount' => $cartCount,
                'books' => $books,
            ],
        ];
    }
}
