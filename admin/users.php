<?php
require __DIR__ . '/inc/bootstrap.php';
$me = require_login();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = post('action');
    $id = (int) post('id');

    if ($action === 'add') {
        $username = post('username');
        $pw = (string) ($_POST['password'] ?? '');
        if (!preg_match('/^[A-Za-z0-9._@-]{3,64}$/', $username)) {
            flash('Username: 3-64 letters, numbers, dots, dashes or @.', 'err');
        } elseif ($p = password_problem($pw)) {
            flash($p, 'err');
        } elseif (row("SELECT id FROM web_admin_users WHERE username = ?", 's', [$username])) {
            flash('That username is taken.', 'err');
        } else {
            q("INSERT INTO web_admin_users (username, name, password_hash) VALUES (?, ?, ?)", 'sss', [$username, post('name'), password_hash($pw, PASSWORD_DEFAULT)]);
            flash("Added $username. Give them their password in person or by phone, not by email.");
        }
    } elseif ($action === 'reset') {
        $pw = (string) ($_POST['password'] ?? '');
        if ($p = password_problem($pw)) {
            flash($p, 'err');
        } else {
            q("UPDATE web_admin_users SET password_hash = ? WHERE id = ?", 'si', [password_hash($pw, PASSWORD_DEFAULT), $id]);
            flash('Password reset.');
        }
    } elseif ($action === 'toggle') {
        if ($id === (int) $me['id']) {
            flash("You can't turn off your own account.", 'err');
        } else {
            q("UPDATE web_admin_users SET active = 1 - active WHERE id = ?", 'i', [$id]);
            flash('Updated.');
        }
    }
    redirect('users.php');
}

$users = rows("SELECT id, username, name, active, last_login FROM web_admin_users ORDER BY active DESC, username");

$pageTitle = 'Admin users';
$active = 'users';
require __DIR__ . '/inc/header.php';
?>
<h1>Admin users</h1>
<p class="muted">People who can log in here. This is separate from the CRM.</p>
<div class="card">
  <table class="list">
    <thead><tr><th>Username</th><th>Name</th><th>Last login</th><th></th><th></th></tr></thead>
    <?php foreach ($users as $u): ?>
      <tr class="<?= $u['active'] ? '' : 'dim' ?>">
        <td><strong><?= h($u['username']) ?></strong><?= (int) $u['id'] === (int) $me['id'] ? ' <span class="tag sun">You</span>' : '' ?></td>
        <td><?= h($u['name']) ?></td>
        <td class="muted nowrap"><?= $u['last_login'] ? h(date('M j, Y g:ia', strtotime($u['last_login']))) : 'Never' ?></td>
        <td class="tags"><?php if (!$u['active']): ?><span class="tag">Turned off</span><?php endif; ?></td>
        <td class="right nowrap">
          <details class="inline-pop">
            <summary class="btn small">Reset password</summary>
            <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="reset"><input type="hidden" name="id" value="<?= (int) $u['id'] ?>">
              <input type="text" name="password" placeholder="New password (10+)" minlength="10" required autocomplete="off"> <button class="btn small primary">Set</button></form>
          </details>
          <?php if ((int) $u['id'] !== (int) $me['id']): ?>
            <form method="post" class="inline"><?= csrf_field() ?><input type="hidden" name="action" value="toggle"><input type="hidden" name="id" value="<?= (int) $u['id'] ?>">
              <button class="btn small"><?= $u['active'] ? 'Turn off' : 'Turn on' ?></button></form>
          <?php endif; ?>
        </td>
      </tr>
    <?php endforeach; ?>
  </table>
</div>

<form method="post" class="card narrow">
  <h2>Add a user</h2>
  <?= csrf_field() ?><input type="hidden" name="action" value="add">
  <div class="row2">
    <label>Username <input name="username" required autocomplete="off"></label>
    <label>Name <input name="name"></label>
  </div>
  <label>Password <small>(10+ characters)</small><input type="text" name="password" minlength="10" required autocomplete="off"></label>
  <div class="actions"><button class="btn primary">Add user</button></div>
</form>
<?php require __DIR__ . '/inc/footer.php';
