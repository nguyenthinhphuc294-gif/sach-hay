<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') exit;

// Isolate this process from real provider credentials and the store database.
require_once __DIR__ . '/../php-mvc/Models/Env.php';
putenv('SACHHAY_DB_FILE=:memory:');
(new ReflectionProperty(Env::class, 'loaded'))->setValue(null, true);
foreach (['DEEPSEEK','GEMINI','GROQ','OPENROUTER'] as $provider) {
    $key = $provider . '_API_KEY';
    putenv($key);
    unset($_ENV[$key]);
}

require_once __DIR__ . '/../php-mvc/Http.php';
require_once __DIR__ . '/../php-mvc/Models/Database.php';
require_once __DIR__ . '/../php-mvc/Models/BookChatbot.php';

function checkAssist(bool $ok, string $message): void
{
    if (!$ok) throw new RuntimeException($message);
}

$db = new Database();
$bot = new BookChatbot($db);
checkAssist($bot->adminAssist('anomaly_orders', [])['checkedCount'] === 0, 'Empty scan');
$db->run("INSERT INTO books(id,title,price,stock,cover_path,catalog) VALUES ('demo','Conan',80,2,'',?)",
    [json_encode(['categoryName'=>'Manga - Comic','originalPrice'=>100])]);
for ($i = 1; $i <= 6; $i++) {
    $order = ['status'=>$i <= 3 ? 'cancelled' : 'pending', 'phone'=>'0900000000', 'email'=>'private@example.com'];
    $db->run("INSERT INTO orders(id,request_key,request_hash,owner_key,order_code,payment_method,total,payload,created_at)
        VALUES (?,?,'hash',?,?,'COD',?,?,?)", [$i, "key$i", "secret$i", "ORDER$i", $i === 6 ? 10000 : 100,
        json_encode(['order'=>$order]), "2026-12-01T10:0$i:00Z"]);
}
foreach (['business_brief','write_description','suggest_category','anomaly_orders'] as $task) {
    $result = $bot->adminAssist($task, ['title'=>'Conan']);
    checkAssist($result['task'] === $task && $result['provider'] === 'local-catalog' && trim($result['reply']) !== '', $task);
    $results[$task] = $result;
}
$brief = $results['business_brief']['reply'];
checkAssist(str_contains($brief, '10.200') && str_contains($brief, 'Manga - Comic'), 'Revenue and category');
$suggestion = $results['suggest_category'];
checkAssist($suggestion['category'] === 'Manga - Comic' && count($suggestion['tags']) === 3, 'Category');
$scan = $results['anomaly_orders'];
checkAssist($scan['checkedCount'] === 6 && count($scan['anomalies']) === 6, 'Scan count');
foreach ($scan['anomalies'] as $item) {
    checkAssist(array_keys($item) === ['orderCode','total','payment_method','status','signal'], 'Privacy');
    checkAssist(str_contains($item['signal'], '15 phút') && str_contains($item['signal'], 'COD'), 'Phone and COD');
}
checkAssist(str_contains($scan['anomalies'][0]['signal'], '3 lần') && str_contains($scan['anomalies'][5]['signal'], 'hủy'), 'Amount and cancellations');
echo "OK adminAssist (4 tasks, SQLite :memory:)\n";
