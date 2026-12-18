<?php
require __DIR__ . '/inc/bootstrap.php';
require_login();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $id = (int) post('id');
    if (post('action') === 'toggle') {
        q("UPDATE Reviews SET reviewStatus = IF(reviewStatus = 'published', 'not_published', 'published') WHERE reviewId = ?", 'i', [$id]);
        flash('Review updated.');
    }
    redirect('reviews.php' . (isset($_GET['show']) ? '?show=' . urlencode((string) $_GET['show']) : ''));
}

$show = (string) ($_GET['show'] ?? 'all');
$where = ['all' => '1', 'published' => "reviewStatus = 'published'", 'hidden' => "reviewStatus <> 'published'"][$show] ?? '1';
$reviews = rows("SELECT reviewId, reviewRating, reviewTitle, reviewText, reviewName, reviewStatus, reviewDate FROM Reviews WHERE $where ORDER BY reviewDate DESC");

$pageTitle = 'Reviews';
$active = 'reviews';
require __DIR__ . '/inc/header.php';
?>
<div class="pagehead">
  <h1>Reviews</h1>
  <div>
    <a class="btn" target="_blank" rel="noopener" href="../testimonials.php">View on site ↗</a>
    <a class="btn primary" href="review_edit.php">+ Add review</a>
  </div>
</div>
<p class="muted">Published reviews show on the Testimonials page (newest first); four random ones show on the homepage.</p>
<div class="filters">
  <?php foreach (['all' => 'All', 'published' => 'Published', 'hidden' => 'Hidden'] as $k => $label): ?>
    <a href="?show=<?= h($k) ?>"<?= $show === $k ? ' class="on"' : '' ?>><?= h($label) ?></a>
  <?php endforeach; ?>
</div>
<div class="card">
  <?php if (!$reviews): ?><p class="muted">No reviews here.</p><?php endif; ?>
  <table class="list">
    <?php foreach ($reviews as $r): $on = $r['reviewStatus'] === 'published'; ?>
      <tr class="<?= $on ? '' : 'dim' ?>">
        <td class="nowrap muted"><?= h(date('M j, Y', strtotime($r['reviewDate']))) ?></td>
        <td class="stars nowrap" title="<?= (int) $r['reviewRating'] ?> stars"><?= str_repeat('★', (int) $r['reviewRating']) ?><span><?= str_repeat('★', 5 - (int) $r['reviewRating']) ?></span></td>
        <td><a href="review_edit.php?id=<?= (int) $r['reviewId'] ?>"><strong><?= h($r['reviewName']) ?></strong></a> · <?= h($r['reviewTitle']) ?><br><span class="muted clamp"><?= h($r['reviewText']) ?></span></td>
        <td class="tags"><?php if (!$on): ?><span class="tag">Hidden</span><?php endif; ?></td>
        <td class="right nowrap">
          <form method="post" class="inline"><?= csrf_field() ?><input type="hidden" name="action" value="toggle"><input type="hidden" name="id" value="<?= (int) $r['reviewId'] ?>">
            <button class="btn small"><?= $on ? 'Hide' : 'Publish' ?></button></form>
          <a class="btn small" href="review_edit.php?id=<?= (int) $r['reviewId'] ?>">Edit</a>
        </td>
      </tr>
    <?php endforeach; ?>
  </table>
</div>
<?php require __DIR__ . '/inc/footer.php';
