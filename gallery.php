<?php
$pageTitle = 'Fashion Gallery';
require_once __DIR__ . '/includes/header.php';
$gallery = all_products();
?>

<section class="page-intro compact">
    <p class="eyebrow">Fashion gallery</p>
    <h1>Design inspiration</h1>
</section>

<section class="gallery-grid">
    <?php foreach ($gallery as $item): ?>
        <figure>
            <img src="<?= e(media_url($item['image'])) ?>" alt="<?= e($item['name']) ?>">
            <figcaption><?= e($item['name']) ?></figcaption>
        </figure>
    <?php endforeach; ?>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
