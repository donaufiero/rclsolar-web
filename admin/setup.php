<?php
/**
 * First-run setup: creates the first admin user.
 * Only works while web_admin_users is empty; after that it does nothing.
 */
require __DIR__ . '/inc/bootstrap.php';

if (!table_exists('web_admin_users')) {
    exit('The admin tables are missing. Run sql/01-admin-migration.sql on the RclWeb database first.');
}
if (row("SELECT id FROM web_admin_users LIMIT 1")) {
    redirect('login.php');
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $username = post('username');
    $name = post('name');
    $pw = (string) ($_POST['password'] ?? '');
    if (!preg_match('/^[A-Za-z0-9._@-]{3,64}$/', $username)) {
        $error = 'Username: 3-64 letters, numbers, dots, dashes or @.';
    } elseif ($p = password_problem($pw)) {
        $error = $p;
    } elseif ($pw !== (string) ($_POST['password2'] ?? '')) {
        $error = 'The passwords do not match.';
    } else {
        q("INSERT INTO web_admin_users (username, name, password_hash) VALUES (?, ?, ?)", 'sss', [$username, $name, password_hash($pw, PASSWORD_DEFAULT)]);
        attempt_login($username, $pw);
        flash('Admin account created. Welcome!');
        redirect('index.php');
    }
}

$pageTitle = 'Setup';
require __DIR__ . '/inc/header.php';
?>
<form method="post" class="card login">
  <h1>Create the first admin</h1>
  <p class="muted">This page only works until the first account exists.</p>
  <?php if ($error): ?><div class="flash flash-err"><?= h($error) ?></div><?php endif; ?>
  <?= csrf_field() ?>
  <label>Username <input name="username" value="<?= h(post('username')) ?>" required></label>
  <label>Your name <input name="name" value="<?= h(post('name')) ?>"></label>
  <label>Password <small>(10+ characters)</small><input type="password" name="password" autocomplete="new-password" required></label>
  <label>Password again <input type="password" name="password2" autocomplete="new-password" required></label>
  <button class="btn primary">Create account</button>
</form>
<?php require __DIR__ . '/inc/footer.php';
