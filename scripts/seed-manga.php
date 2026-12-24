<?php
if (PHP_SAPI !== 'cli') exit;
require __DIR__.'/../php-mvc/Models/Env.php';
require __DIR__.'/../php-mvc/Models/Database.php';
require_once __DIR__.'/../php-mvc/data/manga-seed.php';
$db = new Database();
$db->write(fn()=>addMangaEditions($db));
