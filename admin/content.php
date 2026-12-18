<?php
/** List page for the simple content types in inc/content_types.php */
require __DIR__ . '/inc/bootstrap.php';
require_login();

$types = require __DIR__ . '/inc/content_types.php';
$type = (string) ($_GET['type'] ?? '');
if ($type === '' || $type[0] === '_' || !isset($types[$type])) {
    redirect('index.php');
}
$T = $types[$type];
$tbl = $T['table']; $pk = $T['pk']; $pub = $T['pub'];
$self = 'content.php?type=' . urlencode($type);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = post('action');
    if ($action === 'reorder' && is_array($_POST['order'] ?? null)) {
        save_order($tbl, $pk, $T['sort'], $_POST['order']);
        flash('Order saved.');
    } elseif ($action === 'toggle') {
        $id = (int) post('id');
        q("UPDATE `$tbl` SET `{$pub['col']}` = IF(`{$pub['col']}` = ?, ?, ?) WHERE `$pk` = ?", 'sssi',
          [(string) $pub['on'], (string) $pub['off'], (string) $pub['on'], $id]);
        flash('Updated.');
    }
    redirect($self);
}

$items = rows("SELECT * FROM `$tbl` ORDER BY `{$T['sort']}`, `$pk`");

$pageTitle = $T['title'];
$active = $type;
require __DIR__ . '/inc/header.php';
if (!empty($T['icon'])) echo '<link rel="stylesheet" href="linecons.css">';
?>
<div class="pagehead">
  <h1><?= h($T['title']) ?></h1>
  <div>
    <a class="btn" target="_blank" rel="noopener" href="<?= h(site_url($T['view'])) ?>">View on site ↗</a>
    <a class="btn primary" href="content_edit.php?type=<?= h($type) ?>">+ Add <?= h($T['item']) ?></a>
  </div>
</div>
<p class="muted"><?= h($T['intro']) ?></p>

<form method="post" class="card">
  <?= csrf_field() ?>
  <input type="hidden" name="action" value="reorder">
  <div class="cardhead"><h2><?= count($items) ?> <?= h($T['item']) ?><?= count($items) === 1 ? '' : 's' ?></h2><button class="btn small saveorder">Save order</button></div>
  <?php if (!$items): ?><p class="muted">Nothing here yet.</p><?php endif; ?>
  <table class="list">
    <tbody data-sortable>
    <?php foreach ($items as $it): $on = (string) $it[$pub['col']] === (string) $pub['on']; ?>
      <tr class="<?= $on ? '' : 'dim' ?>">
        <td class="handle">⠿<input type="hidden" name="order[]" value="<?= (int) $it[$pk] ?>"></td>
        <?php if (!empty($T['thumb'])): ?>
          <td class="thumbcell wide"><?php if ($it[$T['thumb']] && is_file(SITE_ROOT . '/' . $it[$T['thumb']])): ?><img src="<?= h(site_url($it[$T['thumb']])) ?>" alt=""><?php else: ?><span class="noimg">?</span><?php endif; ?></td>
        <?php elseif (!empty($T['icon'])): ?>
          <td class="iconcell"><span class="<?= h($it[$T['icon']]) ?>"></span></td>
        <?php endif; ?>
        <td><a href="content_edit.php?type=<?= h($type) ?>&amp;id=<?= (int) $it[$pk] ?>"><strong class="clamp"><?= h($it[$T['label']]) ?></strong></a></td>
        <td class="tags"><?php if (!$on): ?><span class="tag">Hidden</span><?php endif; ?></td>
        <td class="moves"><button type="button" class="mv" data-dir="up" aria-label="Move up">▲</button><button type="button" class="mv" data-dir="down" aria-label="Move down">▼</button></td>
        <td class="right nowrap">
          <button class="btn small" form="t<?= (int) $it[$pk] ?>"><?= $on ? 'Hide' : 'Show' ?></button>
          <a class="btn small" href="content_edit.php?type=<?= h($type) ?>&amp;id=<?= (int) $it[$pk] ?>">Edit</a>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
</form>
<?php foreach ($items as $it): ?>
<form id="t<?= (int) $it[$pk] ?>" method="post" hidden><?= csrf_field() ?><input type="hidden" name="action" value="toggle"><input type="hidden" name="id" value="<?= (int) $it[$pk] ?>"></form>
<?php endforeach; ?>
<?php require __DIR__ . '/inc/footer.php';
