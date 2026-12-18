<?php
require __DIR__ . '/inc/bootstrap.php';
$me = require_login();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $full = row("SELECT password_hash FROM web_admin_users WHERE id = ?", 'i', [$me['id']]);
    $new = (string) ($_POST['new'] ?? '');
    if (!password_verify((string) ($_POST['current'] ?? ''), $full['password_hash'])) {
        flash('Your current password is wrong.', 'err');
    } elseif ($p = password_problem($new)) {
        flash($p, 'err');
    } elseif ($new !== (string) ($_POST['new2'] ?? '')) {
        flash('The new passwords do not match.', 'err');
    } else {
        q("UPDATE web_admin_users SET name = ?, password_hash = ? WHERE id = ?", 'ssi', [post('name'), password_hash($new, PASSWORD_DEFAULT), $me['id']]);
        flash('Password changed.');
    }
    redirect('account.php');
}

$pageTitle = 'My account';
require __DIR__ . '/inc/header.php';
?>
<h1>My account</h1>
<form method="post" class="card narrow">
  <?= csrf_field() ?>
  <p class="muted">Logged in as <strong><?= h($me['username']) ?></strong></p>
  <label>Name <input name="name" value="<?= h($me['name']) ?>"></label>
  <label>Current password <input type="password" name="current" autocomplete="current-password" required></label>
  <label>New password <small>(10+ characters)</small><input type="password" name="new" autocomplete="new-password" required></label>
  <label>New password again <input type="password" name="new2" autocomplete="new-password" required></label>
  <button class="btn primary">Save</button>
</form>
<?php require __DIR__ . '/inc/footer.php';
