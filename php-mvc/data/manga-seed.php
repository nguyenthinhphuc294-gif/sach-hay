<?php
declare(strict_types=1);

// Add only editions backed by a bundled cover. Re-running preserves admin edits.
function addMangaEditions(Database $db): void
{
    $series = [
        'conan' => ['Thám Tử Lừng Danh Conan','08'],
        'one-piece' => ['One Piece','04'],
        'naruto' => ['Naruto','75'],
        'shingeki' => ['Đại Chiến Titan','78'],
        'jujutsu' => ['Chú Thuật Hồi Chiến','77'],
        'demon-slayer' => ['Thanh Gươm Diệt Quỷ','76'],
        'dragon-ball-super' => ['Dragon Ball Super','283'],
        'dragon-ball' => ['Dragon Ball','74'],
        'doraemon-short' => ['Doraemon - Truyện Ngắn','73'],
        'doraemon-long' => ['Doraemon - Truyện Dài','280'],
    ];
    $books = $db->run("SELECT id,title,price,catalog FROM books WHERE json_extract(catalog,'$.categoryName')='Manga - Comic'")->fetchAll();
    $known = [];
    $byId = array_column($books, null, 'id');
    foreach ($books as $b) {
        foreach ($series as $slug => [$title]) {
            if (!str_starts_with($b['title'], $title)) continue;
            if (preg_match('/Tập\s*(\d+)/iu', $b['title'], $match)) $known[$slug][(int)$match[1]] = true;
            break;
        }
    }
    foreach (glob(__DIR__.'/../../server/public/covers/manga/*.webp') as $file) {
        if (!preg_match('/^(.+)-v(\d+)\.webp$/', basename($file), $m)) continue;
        $slug = $m[1];
        $v = (int)$m[2];
        if (!isset($series[$slug]) || isset($known[$slug][$v])) continue;
        [$title,$ref] = $series[$slug];
        $model = $byId['book-'.$ref] ?? null;
        if (!$model) continue;
        $meta = json_decode($model['catalog'], true, 64, JSON_THROW_ON_ERROR);
        unset($meta['isbn']);
        $meta['description'] = "Tập $v trong bộ $title của ".$meta['author'].'.';
        $id = 'book-'.substr(hash('sha256', "manga-$slug-$v"),0,32);
        $db->run('INSERT INTO books(id,title,price,stock,sold_count,cover_path,catalog) VALUES(?,?,?,10,0,?,?) ON CONFLICT(id) DO NOTHING',
            [$id, "$title - Tập $v", $model['price'], '/covers/manga/'.basename($file), json_encode($meta, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR)]);
    }
}
