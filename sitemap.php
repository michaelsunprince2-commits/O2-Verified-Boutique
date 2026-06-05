<?php
require_once __DIR__ . '/includes/db.php';

header('Content-Type: application/xml; charset=utf-8');

$staticPages = [
    ['loc' => app_url('index.php'), 'priority' => '1.0'],
    ['loc' => app_url('products.php'), 'priority' => '0.9'],
    ['loc' => app_url('gallery.php'), 'priority' => '0.7'],
    ['loc' => app_url('support.php'), 'priority' => '0.6'],
    ['loc' => app_url('login.php'), 'priority' => '0.3'],
    ['loc' => app_url('register.php'), 'priority' => '0.3'],
];

echo '<?xml version="1.0" encoding="UTF-8"?>' . PHP_EOL;
?>
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">
<?php foreach ($staticPages as $page): ?>
    <url>
        <loc><?= e($page['loc']) ?></loc>
        <changefreq>weekly</changefreq>
        <priority><?= e($page['priority']) ?></priority>
    </url>
<?php endforeach; ?>
<?php foreach (all_products() as $product): ?>
    <url>
        <loc><?= e(product_url($product)) ?></loc>
        <changefreq>weekly</changefreq>
        <priority>0.8</priority>
    </url>
<?php endforeach; ?>
</urlset>
