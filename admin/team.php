<?php
require __DIR__ . '/inc/bootstrap.php';
require_login();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    if (post('action') === 'reorder' && is_array($_POST['order'] ?? null)) {
        save_order('Team', 'teamID', 'teamSortOrder', $_POST['order']);
        flash('Order saved.');
    }
    redirect('team.php');
}

// Groups come from Team > Groups; anything else (old/blank values) is listed last
$groups = [];
foreach (rows("SELECT slug, heading, show_on_team_page, show_on_about FROM web_team_groups ORDER BY sort_order, id") as $g) {
    $where = array_filter([$g['show_on_team_page'] ? 'Our Team page' : '', $g['show_on_about'] ? 'About page' : '']);
    $groups[$g['slug']] = [$g['heading'], $where ? implode(' and ', $where) : 'Not shown on any list page'];
}
$members = rows("SELECT teamID, teamFirstName, teamLastName, teamTitle, teamGroup, teamThumb, teamPicture, teamPublished, teamIsSpecialist
                 FROM Team ORDER BY teamSortOrder, teamLastName");
$byGroup = array_fill_keys(array_keys($groups), []);
foreach ($members as $m) {
    if (!isset($groups[$m['teamGroup']])) {
        $groups[$m['teamGroup']] = [$m['teamGroup'] === '' ? 'No group' : $m['teamGroup'], 'Not shown on any list page'];
    }
    $byGroup[$m['teamGroup']][] = $m;
}

$pageTitle = 'Team';
$active = 'team';
require __DIR__ . '/inc/header.php';
?>
<div class="pagehead">
  <h1>Team</h1>
  <div>
    <a class="btn" href="team_groups.php">Edit groups</a>
    <a class="btn primary" href="team_edit.php">+ Add person</a>
  </div>
</div>
<p class="muted">Drag rows (or use the arrows) to change the order people appear in, then <strong>Save order</strong>. Hidden people stay in the list but don't appear on the site.</p>

<?php foreach ($groups as $key => [$label, $where]): if (empty($byGroup[$key])) continue; ?>
<section class="card">
  <form method="post">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="reorder">
    <div class="cardhead">
      <h2><?= h($label) ?> <small><?= h($where) ?></small></h2>
      <button class="btn small saveorder">Save order</button>
    </div>
    <table class="list">
      <tbody data-sortable>
      <?php foreach ($byGroup[$key] as $m): ?>
        <tr class="<?= $m['teamPublished'] === 'yes' ? '' : 'dim' ?>">
          <td class="handle" title="Drag to reorder">⠿<input type="hidden" name="order[]" value="<?= (int) $m['teamID'] ?>"></td>
          <td class="thumbcell"><?php $img = $m['teamThumb'] ?: $m['teamPicture']; if ($img && is_file(SITE_ROOT . '/' . $img)): ?><img src="<?= h(site_url($img)) ?>" alt=""><?php else: ?><span class="noimg" title="Image file missing">?</span><?php endif; ?></td>
          <td><a href="team_edit.php?id=<?= (int) $m['teamID'] ?>"><strong><?= h(trim($m['teamFirstName']) . ' ' . trim($m['teamLastName'])) ?></strong></a><br><span class="muted"><?= h($m['teamTitle']) ?></span></td>
          <td class="tags">
            <?php if ($m['teamPublished'] !== 'yes'): ?><span class="tag">Hidden</span><?php endif; ?>
            <?php if ($m['teamIsSpecialist'] === 'yes'): ?><span class="tag sun">Specialist</span><?php endif; ?>
          </td>
          <td class="moves"><button type="button" class="mv" data-dir="up" aria-label="Move up">▲</button><button type="button" class="mv" data-dir="down" aria-label="Move down">▼</button></td>
          <td class="right"><a class="btn small" href="team_edit.php?id=<?= (int) $m['teamID'] ?>">Edit</a></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </form>
</section>
<?php endforeach; ?>
<?php require __DIR__ . '/inc/footer.php';
