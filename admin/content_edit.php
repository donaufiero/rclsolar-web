<?php
/** Add/edit page for the simple content types in inc/content_types.php */
require __DIR__ . '/inc/bootstrap.php';
require_login();

$types = require __DIR__ . '/inc/content_types.php';
$type = (string) ($_GET['type'] ?? '');
if ($type === '' || $type[0] === '_' || !isset($types[$type])) {
    redirect('index.php');
}
$T = $types[$type];
$tbl = $T['table']; $pk = $T['pk']; $pub = $T['pub'];
$list = 'content.php?type=' . urlencode($type);

$id = (int) ($_GET['id'] ?? 0);
$item = $id ? row("SELECT * FROM `$tbl` WHERE `$pk` = ?", 'i', [$id]) : null;
if ($id && !$item) {
    flash('That ' . $T['item'] . ' no longer exists.', 'err');
    redirect($list);
}
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();

    if (post('action') === 'delete' && $item) {
        q("DELETE FROM `$tbl` WHERE `$pk` = ?", 'i', [$id]);
        flash(ucfirst($T['item']) . ' deleted.');
        redirect($list);
    }

    $data = [];
    foreach ($T['fields'] as $col => $f) {
        if ($f['type'] === 'image') {
            $data[$col] = $item[$col] ?? '';
            if (has_upload($col)) {
                try {
                    $data[$col] = save_image(uploaded_files($col)[0], $f['dir'], $f['opts'] ?? []);
                } catch (RuntimeException $e) {
                    $errors[] = $f['label'] . ': ' . $e->getMessage();
                }
            }
            if (!empty($f['required']) && $data[$col] === '' && !$errors) {
                $errors[] = $f['label'] . ' is required.';
            }
            continue;
        }
        $val = $f['type'] === 'textarea' ? trim((string) ($_POST[$col] ?? '')) : post($col);
        if (!empty($f['required']) && $val === '') {
            $errors[] = $f['label'] . ' is required.';
        }
        if (!empty($f['max']) && mb_strlen($val) > $f['max']) {
            $errors[] = $f['label'] . ' can be at most ' . $f['max'] . ' characters.';
        }
        if ($f['type'] === 'link' && $val !== '' && !preg_match('#^(https?://|mailto:|tel:|[A-Za-z0-9./_\#?=&-]+$)#i', $val)) {
            $errors[] = $f['label'] . ' must be a page on the site or start with https://';
        }
        if ($f['type'] === 'icon' && !in_array($val, $types['_icons'], true)) {
            $errors[] = 'Pick an icon.';
        }
        $data[$col] = $val;
    }
    $data[$pub['col']] = (string) (post('published') === '1' ? $pub['on'] : $pub['off']);

    if (!$errors) {
        $cols = array_keys($data);
        $typesStr = str_repeat('s', count($cols));
        if ($item) {
            $set = implode(', ', array_map(fn($c) => "`$c` = ?", $cols));
            q("UPDATE `$tbl` SET $set WHERE `$pk` = ?", $typesStr . 'i', [...array_values($data), $id]);
        } else {
            $cols[] = $T['sort'];
            $data[$T['sort']] = next_sort($tbl, $T['sort']);
            q("INSERT INTO `$tbl` (`" . implode('`, `', $cols) . "`) VALUES (" . implode(', ', array_fill(0, count($cols), '?')) . ")",
              $typesStr . 'i', array_values($data));
            $id = db()->insert_id;
        }
        flash(ucfirst($T['item']) . ' saved.');
        redirect($list);
    }
    $item = array_merge($item ?? [], $data);
}

$isNew = !$id;
$val = fn(string $col, $f) => $item[$col] ?? ($f['default'] ?? '');
$published = $item ? (string) $item[$pub['col']] === (string) $pub['on'] : true;

$pageTitle = ($isNew ? 'Add ' : 'Edit ') . $T['item'];
$active = $type;
require __DIR__ . '/inc/header.php';
if (!empty($T['icon'])) echo '<link rel="stylesheet" href="linecons.css">';
?>
<div class="pagehead">
  <h1><a class="crumb" href="<?= h($list) ?>"><?= h($T['title']) ?></a> / <?= $isNew ? 'New ' . h($T['item']) : h(mb_strimwidth((string) $item[$T['label']], 0, 60, '…')) ?></h1>
</div>
<?php foreach ($errors as $e): ?><div class="flash flash-err"><?= h($e) ?></div><?php endforeach; ?>

<form method="post" enctype="multipart/form-data" class="card narrow">
  <?= csrf_field() ?>
  <?php foreach ($T['fields'] as $col => $f): $v = $val($col, $f); ?>
    <?php if ($f['type'] === 'image'): ?>
      <div class="field">
        <span class="lbl"><?= h($f['label']) ?></span>
        <?php if ($v && is_file(SITE_ROOT . '/' . $v)): ?><img class="preview" src="<?= h(site_url($v)) ?>" alt=""><?php endif; ?>
        <input type="file" name="<?= h($col) ?>" accept="image/jpeg,image/png,image/webp" data-preview<?= !empty($f['required']) && !$v ? ' required' : '' ?>>
        <?php if (!empty($f['hint'])): ?><p class="hint"><?= h($f['hint']) ?></p><?php endif; ?>
      </div>
    <?php elseif ($f['type'] === 'icon'): ?>
      <div class="field">
        <span class="lbl"><?= h($f['label']) ?></span>
        <div class="iconpick">
          <?php foreach ($types['_icons'] as $icon): ?>
            <label title="<?= h($icon) ?>"><input type="radio" name="<?= h($col) ?>" value="<?= h($icon) ?>"<?= $v === $icon ? ' checked' : '' ?>><span class="<?= h($icon) ?>"></span></label>
          <?php endforeach; ?>
        </div>
      </div>
    <?php elseif ($f['type'] === 'textarea'): ?>
      <label><?= h($f['label']) ?>
        <textarea name="<?= h($col) ?>" rows="<?= (int) ($f['rows'] ?? 4) ?>"<?= !empty($f['required']) ? ' required' : '' ?>><?= h($v) ?></textarea>
        <?php if (!empty($f['hint'])): ?><span class="hint"><?= h($f['hint']) ?></span><?php endif; ?>
      </label>
    <?php else: ?>
      <label><?= h($f['label']) ?>
        <input name="<?= h($col) ?>" value="<?= h($v) ?>"<?= !empty($f['max']) ? ' maxlength="' . (int) $f['max'] . '"' : '' ?><?= !empty($f['required']) ? ' required' : '' ?>>
        <?php if (!empty($f['hint'])): ?><span class="hint"><?= h($f['hint']) ?></span><?php endif; ?>
      </label>
    <?php endif; ?>
  <?php endforeach; ?>
  <label class="check"><input type="checkbox" name="published" value="1"<?= $published ? ' checked' : '' ?>> Show on the website</label>
  <div class="actions">
    <button class="btn primary">Save</button>
    <a class="btn" href="<?= h($list) ?>">Cancel</a>
  </div>
</form>

<?php if (!$isNew): ?>
<form method="post" class="danger" data-confirm="Delete this <?= h($T['item']) ?> permanently?">
  <?= csrf_field() ?><input type="hidden" name="action" value="delete">
  <button class="btn danger">Delete <?= h($T['item']) ?></button>
</form>
<?php endif; ?>
<?php require __DIR__ . '/inc/footer.php';
