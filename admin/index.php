<?php
require __DIR__ . '/inc/bootstrap.php';
require_login();

$count = fn(string $sql) => (int) row($sql)['n'];
$cards = [
    ['Team members', $count("SELECT COUNT(*) n FROM Team WHERE teamPublished = 'yes'") . ' published', 'team.php'],
    ['Solar specialists', $count("SELECT COUNT(*) n FROM Team WHERE teamIsSpecialist = 'yes' AND teamPublished = 'yes'") . ' on the site', 'specialists.php'],
    ['Homepage slides', $count("SELECT COUNT(*) n FROM web_slides WHERE published = 1") . ' showing', 'content.php?type=slides'],
    ['Recent installations', $count("SELECT COUNT(*) n FROM web_recent_installs WHERE published = 1") . ' showing', 'content.php?type=installs'],
    ['FAQs', $count("SELECT COUNT(*) n FROM Faqs WHERE faqPublished = 'yes'") . ' published', 'content.php?type=faqs'],
    ['Reviews', $count("SELECT COUNT(*) n FROM Reviews WHERE reviewStatus = 'published'") . ' published, '
        . $count("SELECT COUNT(*) n FROM Reviews WHERE reviewStatus <> 'published'") . ' hidden', 'reviews.php'],
    ['Gallery', count(glob(SITE_ROOT . '/images/gallery/*.{jpg,jpeg,png,webp,JPG,JPEG,PNG,WEBP}', GLOB_BRACE) ?: []) . ' photos', 'gallery.php'],
];

$pageTitle = 'Dashboard';
$active = 'index';
require __DIR__ . '/inc/header.php';
?>
<h1>Dashboard</h1>
<p class="muted">Changes save straight to the live website.</p>
<div class="tiles">
  <?php foreach ($cards as [$label, $value, $href]): ?>
    <a class="tile" href="<?= h($href) ?>"><span><?= h($label) ?></span><strong><?= h($value) ?></strong></a>
  <?php endforeach; ?>
</div>
<?php if (!extension_loaded('gd')): ?>
  <div class="flash flash-warn">PHP's GD extension isn't installed, so uploaded photos are saved at their original size and team thumbnails aren't generated automatically. Ask the host to install php-gd.</div>
<?php endif; ?>
<?php require __DIR__ . '/inc/footer.php';
