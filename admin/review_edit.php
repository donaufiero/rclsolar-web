<?php
require __DIR__ . '/inc/bootstrap.php';
require_login();

$id = (int) ($_GET['id'] ?? 0);
$r = $id ? row("SELECT * FROM Reviews WHERE reviewId = ?", 'i', [$id]) : null;
if ($id && !$r) {
    flash('That review no longer exists.', 'err');
    redirect('reviews.php');
}
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    if (post('action') === 'delete' && $r) {
        q("DELETE FROM Reviews WHERE reviewId = ?", 'i', [$id]);
        flash('Review deleted.');
        redirect('reviews.php');
    }
    $d = [
        'reviewRating' => max(1, min(5, (int) post('rating'))),
        'reviewTitle'  => post('title'),
        'reviewText'   => trim((string) ($_POST['text'] ?? '')),
        'reviewName'   => post('name'),
        'reviewEmail'  => post('email'),
        'reviewStatus' => post('published') === '1' ? 'published' : 'not_published',
        'reviewDate'   => post('date'),
    ];
    if ($d['reviewName'] === '') $errors[] = 'Name is required.';
    if ($d['reviewText'] === '') $errors[] = 'Review text is required.';
    if (mb_strlen($d['reviewName']) > 32) $errors[] = 'Name can be at most 32 characters.';
    if (mb_strlen($d['reviewTitle']) > 128) $errors[] = 'Title can be at most 128 characters.';
    if ($d['reviewEmail'] !== '' && !filter_var($d['reviewEmail'], FILTER_VALIDATE_EMAIL)) $errors[] = 'That email address doesn\'t look right.';
    $ts = strtotime($d['reviewDate'] ?: 'now');
    if (!$ts) $errors[] = 'That date doesn\'t look right.';
    // Keep the original time of day when only the date is edited
    $time = $r ? date('H:i:s', strtotime($r['reviewDate'])) : date('H:i:s');
    $d['reviewDate'] = date('Y-m-d', $ts ?: time()) . ' ' . $time;

    if (!$errors) {
        if ($r) {
            q("UPDATE Reviews SET reviewRating = ?, reviewTitle = ?, reviewText = ?, reviewName = ?, reviewEmail = ?, reviewStatus = ?, reviewDate = ? WHERE reviewId = ?",
              'issssssi', [...array_values($d), $id]);
        } else {
            q("INSERT INTO Reviews (reviewRating, reviewTitle, reviewText, reviewName, reviewEmail, reviewStatus, reviewDate, reviewIPAddress) VALUES (?, ?, ?, ?, ?, ?, ?, 'admin')",
              'issssss', array_values($d));
        }
        flash('Review saved.');
        redirect('reviews.php');
    }
    $r = array_merge($r ?? [], $d);
}

$v = fn(string $k, $default = '') => h($r[$k] ?? $default);
$pageTitle = $id ? 'Edit review' : 'Add review';
$active = 'reviews';
require __DIR__ . '/inc/header.php';
?>
<h1><a class="crumb" href="reviews.php">Reviews</a> / <?= $id ? h($r['reviewName']) : 'New review' ?></h1>
<?php foreach ($errors as $e): ?><div class="flash flash-err"><?= h($e) ?></div><?php endforeach; ?>
<form method="post" class="card narrow">
  <?= csrf_field() ?>
  <div class="row2">
    <label>Name shown <input name="name" value="<?= $v('reviewName') ?>" maxlength="32" required></label>
    <label>Rating
      <select name="rating"><?php for ($i = 5; $i >= 1; $i--): ?><option value="<?= $i ?>"<?= (int) ($r['reviewRating'] ?? 5) === $i ? ' selected' : '' ?>><?= str_repeat('★', $i) ?></option><?php endfor; ?></select>
    </label>
  </div>
  <label>Title <input name="title" value="<?= $v('reviewTitle') ?>" maxlength="128"></label>
  <label>Review <textarea name="text" rows="7" required><?= $v('reviewText') ?></textarea></label>
  <div class="row2">
    <label>Date <input type="date" name="date" value="<?= h(date('Y-m-d', strtotime($r['reviewDate'] ?? 'now'))) ?>"></label>
    <label>Email <small>(never shown)</small><input type="email" name="email" value="<?= $v('reviewEmail') ?>" maxlength="64"></label>
  </div>
  <label class="check"><input type="checkbox" name="published" value="1"<?= ($r['reviewStatus'] ?? 'published') === 'published' ? ' checked' : '' ?>> Published</label>
  <div class="actions">
    <button class="btn primary">Save</button>
    <a class="btn" href="reviews.php">Cancel</a>
  </div>
</form>
<?php if ($id): ?>
<form method="post" class="danger" data-confirm="Delete this review permanently? To take it off the site but keep it, untick Published instead.">
  <?= csrf_field() ?><input type="hidden" name="action" value="delete">
  <button class="btn danger">Delete review</button>
</form>
<?php endif; ?>
<?php require __DIR__ . '/inc/footer.php';
