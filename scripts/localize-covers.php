<?php
declare(strict_types=1);
// CLI: reuse bundled covers. Pass explicit book IDs only for approved remote images.
if (PHP_SAPI !== 'cli') exit;
$root = dirname(__DIR__);
$seed = $root . '/php-mvc/data/demo-books.json';
$storage = $root . '/php-mvc/storage';
$dbFile = $storage . '/sachhay.sqlite';
if (!is_file($dbFile)) throw new RuntimeException('Start the local store first.');
$db = new PDO('sqlite:' . $dbFile);
$backup = $storage . '/backup-' . date('Ymd-His') . '-' . bin2hex(random_bytes(3));
if (!mkdir($backup, 0700) || !copy($seed, $backup . '/demo-books.json')) throw new RuntimeException('Backup failed');
$db->exec('VACUUM INTO ' . $db->quote($backup . '/sachhay.sqlite'));
$json = file_get_contents($seed);
$books = json_decode($json, true, 512, JSON_THROW_ON_ERROR);
$changes = [];
foreach ($books as &$book) {
    $id = $book['id'];
    $old = $book['coverImage'];
    if (!preg_match('/^[a-z0-9-]+$/D', $id) || !str_starts_with($old, 'https://')) continue;
    $path = "/covers/categories/$id.webp";
    $public = $root . '/server/public';
    if (!is_file($public . $path)) {
        if (!in_array($id, array_slice($argv, 1), true)) continue;
        $path = "/covers/$id.webp";
        $ch = curl_init($old);
        curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER=>true, CURLOPT_TIMEOUT=>12,
            CURLOPT_FAILONERROR=>true, CURLOPT_MAXFILESIZE=>8000000, CURLOPT_PROTOCOLS=>CURLPROTO_HTTPS]);
        $data = curl_exec($ch);
        $size = $data ? @getimagesizefromstring($data) : false;
        if (!$size || $size[0]*$size[1] > 16000000 || !($image = @imagecreatefromstring($data))) {
            fwrite(STDERR, "Skipped $id\n");
            continue;
        }
        if (is_file($public . $path) || !imagewebp($image, $public . $path, 85)) continue;
    }
    if (!@imagecreatefromwebp($public . $path)) continue;
    $changes[] = [$path, $id, $old];
    $book['coverImage'] = $path;
}
unset($book);
if (!$changes) exit("No changes\n");
$out = json_encode($books, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
$out = preg_replace_callback('/^ +/m', fn($m) => str_repeat(' ', intdiv(strlen($m[0]),2)), $out);
if (str_ends_with($json, "\n")) $out .= "\n";
if (str_contains($json, "\r\n")) $out = str_replace("\n", "\r\n", $out);
$db->beginTransaction();
try {
    $update = $db->prepare('UPDATE books SET cover_path=? WHERE id=? AND cover_path=?');
    foreach ($changes as $change) $update->execute($change);
    if (file_put_contents($seed, $out, LOCK_EX) !== strlen($out)) throw new RuntimeException('Write failed');
    $db->commit();
} catch (Throwable $error) {
    if ($db->inTransaction()) $db->rollBack();
    copy($backup . '/demo-books.json', $seed);
    throw $error;
}
echo count($changes) . " covers updated. Backup: $backup\n";
