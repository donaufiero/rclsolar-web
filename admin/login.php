<?php
require __DIR__ . '/inc/bootstrap.php';

if (!table_exists('web_admin_users')) {
    exit('The admin tables are missing. Run sql/01-admin-migration.sql on the RclWeb database first.');
}
if (!row("SELECT id FROM web_admin_users LIMIT 1")) {
    redirect('setup.php');
}
if (current_user()) {
    redirect('index.php');
}

$error = '';
$username = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $username = post('username');
    if (login_blocked()) {
        $error = 'Too many failed attempts. Wait ' . LOGIN_WINDOW_MIN . ' minutes and try again.';
    } elseif (attempt_login($username, (string) ($_POST['password'] ?? ''))) {
        redirect('index.php');
    } else {
        $error = 'Wrong username or password.';
    }
}

$pageTitle = 'Log in';
require __DIR__ . '/inc/header.php';
?>
<form method="post" class="card login">
  <h1>RCL Website Admin</h1>
  <?php if ($error): ?><div class="flash flash-err"><?= h($error) ?></div><?php endif; ?>
  <?= csrf_field() ?>
  <label>Username <input name="username" value="<?= h($username) ?>" autocomplete="username" required autofocus></label>
  <label>Password <input type="password" name="password" autocomplete="current-password" required></label>
  <button class="btn primary">Log in</button>
</form>
<?php require __DIR__ . '/inc/footer.php';
