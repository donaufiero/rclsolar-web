<?php
require __DIR__ . '/inc/bootstrap.php';
require_login();

// name in RCL_Web_Config => [label, hint, input type]
$fields = [
    'phone'     => ['Main phone', 'Shown in the header, footer and contact page.', 'text'],
    'phone2'    => ['Second phone', 'Shown on the contact page.', 'text'],
    'fax'       => ['Fax', 'Shown in the footer.', 'text'],
    'email'     => ['Email', '', 'email'],
    'address'   => ['Address', 'One line, as it should appear.', 'text'],
    'facebook'  => ['Facebook page', 'Full address, https://…', 'url'],
    'twitter'   => ['Twitter / X', 'Full address, https://…', 'url'],
    'instagram' => ['Instagram handle', 'Not currently shown on the site.', 'text'],
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $errors = [];
    foreach ($fields as $name => [$label, , $type]) {
        $val = post($name);
        if (mb_strlen($val) > 254) $errors[] = "$label is too long.";
        if ($type === 'email' && $val !== '' && !filter_var($val, FILTER_VALIDATE_EMAIL)) $errors[] = "$label doesn't look like an email address.";
        if ($type === 'url' && $val !== '' && !preg_match('#^https?://#i', $val)) $errors[] = "$label must start with https://";
    }
    if ($errors) {
        foreach ($errors as $e) flash($e, 'err');
    } else {
        foreach ($fields as $name => $_) {
            q("INSERT INTO RCL_Web_Config (name, value) VALUES (?, ?) ON DUPLICATE KEY UPDATE value = VALUES(value)", 'ss', [$name, post($name)]);
        }
        flash('Contact info saved.');
    }
    redirect('settings.php');
}

$current = [];
foreach (rows("SELECT name, value FROM RCL_Web_Config") as $r) {
    $current[$r['name']] = $r['value'];
}

$pageTitle = 'Contact info';
$active = 'settings';
require __DIR__ . '/inc/header.php';
?>
<h1>Contact info</h1>
<p class="muted">Used across the whole site: header, footer, contact page and specialist pages.</p>
<form method="post" class="card narrow">
  <?= csrf_field() ?>
  <?php foreach ($fields as $name => [$label, $hint, $type]): ?>
    <label><?= h($label) ?>
      <input type="<?= h($type) ?>" name="<?= h($name) ?>" value="<?= h($current[$name] ?? '') ?>" maxlength="254">
      <?php if ($hint): ?><span class="hint"><?= h($hint) ?></span><?php endif; ?>
    </label>
  <?php endforeach; ?>
  <div class="actions"><button class="btn primary">Save</button></div>
</form>
<?php require __DIR__ . '/inc/footer.php';
