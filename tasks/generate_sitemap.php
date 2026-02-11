<?php

declare(strict_types=1);

require __DIR__ . '/../src/Core/Env.php';
require __DIR__ . '/../src/Core/Database.php';

use App\Core\Database;
use App\Core\Env;

Env::load(__DIR__ . '/../.env');
$dbConfig = require __DIR__ . '/../config/database.php';
$app = require __DIR__ . '/../config/app.php';
$db = new Database($dbConfig);

$stmt = $db->pdo()->query('SELECT slug, updated_at FROM (SELECT slug, COALESCE(approved_at, created_at) AS updated_at FROM books WHERE status = "approved") t');
$rows = $stmt->fetchAll();

$xml = new SimpleXMLElement('<?xml version="1.0" encoding="UTF-8"?><urlset/>');
$xml->addAttribute('xmlns', 'http://www.sitemaps.org/schemas/sitemap/0.9');

foreach ($rows as $row) {
    $url = $xml->addChild('url');
    $url->addChild('loc', rtrim($app['url'], '/') . '/?route=book&slug=' . urlencode($row['slug']));
    $url->addChild('lastmod', date('c', strtotime($row['updated_at'])));
}

$xml->asXML(__DIR__ . '/../public/sitemap.xml');

echo "Sitemap generated\n";
