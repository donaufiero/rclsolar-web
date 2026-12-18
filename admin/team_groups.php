<?php
require __DIR__ . '/inc/bootstrap.php';
require_login();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = post('action');
    $id = (int) post('id');
    $heading = post('heading');

    if ($action === 'reorder' && is_array($_POST['order'] ?? null)) {
        save_order('web_team_groups', 'id', 'sort_order', $_POST['order']);
        flash('Order saved.');
    } elseif ($action === 'add' || $action === 'save') {
        if ($heading === '' || mb_strlen($heading) > 64) {
            flash('Heading is required (up to 64 characters).', 'err');
            redirect('team_groups.php');
        }
        $team = post('show_on_team_page') === '1' ? 1 : 0;
        $about = post('show_on_about') === '1' ? 1 : 0;
        if ($action === 'add') {
            // The slug links people to the group; it's set once and never changes
            $slug = substr(slugify($heading), 0, 32) ?: 'group';
            $base = $slug; $n = 2;
            while (row("SELECT id FROM web_team_groups WHERE slug = ?", 's', [$slug])) {
                $slug = substr($base, 0, 29) . '-' . $n++;
            }
            q("INSERT INTO web_team_groups (slug, heading, sort_order, show_on_team_page, show_on_about) VALUES (?, ?, ?, ?, ?)",
              'ssiii', [$slug, $heading, next_sort('web_team_groups', 'sort_order'), $team, $about]);
            flash("Added \"$heading\". Assign people to it from their Team page.");
        } else {
            q("UPDATE web_team_groups SET heading = ?, show_on_team_page = ?, show_on_about = ? WHERE id = ?", 'siii', [$heading, $team, $about, $id]);
            flash('Saved.');
        }
    } elseif ($action === 'delete') {
        $g = row("SELECT slug, heading FROM web_team_groups WHERE id = ?", 'i', [$id]);
        $n = $g ? (int) row("SELECT COUNT(*) n FROM Team WHERE teamGroup = ?", 's', [$g['slug']])['n'] : 0;
        if ($n > 0) {
            flash("\"{$g['heading']}\" still has $n " . ($n === 1 ? 'person' : 'people') . ' in it. Move them to another group first.', 'err');
        } elseif ($g) {
            q("DELETE FROM web_team_groups WHERE id = ?", 'i', [$id]);
            flash("Deleted \"{$g['heading']}\".");
        }
    }
    redirect('team_groups.php');
}

$groups = rows("SELECT g.*, (SELECT COUNT(*) FROM Team t WHERE t.teamGroup = g.slug) AS people,
                       (SELECT COUNT(*) FROM Team t WHERE t.teamGroup = g.slug AND t.teamPublished = 'yes') AS showing
                FROM web_team_groups g ORDER BY sort_order, id");

$pageTitle = 'Team groups';
$active = 'groups';
require __DIR__ . '/inc/header.php';
?>
<div class="pagehead">
  <h1><a class="crumb" href="team.php">Team</a> / Groups</h1>
  <a class="btn" target="_blank" rel="noopener" href="../ourTeam.php">View Our Team page ↗</a>
</div>
<p class="muted">Each group is a section on the Our Team page, in this order. A group with nobody showing in it is skipped on the site.</p>

<form method="post" class="card">
  <?= csrf_field() ?>
  <input type="hidden" name="action" value="reorder">
  <div class="cardhead"><h2>Groups</h2><button class="btn small saveorder">Save order</button></div>
  <table class="list">
    <tbody data-sortable>
    <?php foreach ($groups as $g): ?>
      <tr class="<?= $g['show_on_team_page'] || $g['show_on_about'] ? '' : 'dim' ?>">
        <td class="handle">⠿<input type="hidden" name="order[]" value="<?= (int) $g['id'] ?>"></td>
        <td><strong><?= h($g['heading']) ?></strong><br><span class="muted"><?= (int) $g['showing'] ?> showing<?= $g['people'] > $g['showing'] ? ', ' . ($g['people'] - $g['showing']) . ' hidden' : '' ?></span></td>
        <td class="tags">
          <?php if ($g['show_on_team_page']): ?><span class="tag sun">Our Team</span><?php endif; ?>
          <?php if ($g['show_on_about']): ?><span class="tag sun">About</span><?php endif; ?>
          <?php if (!$g['show_on_team_page'] && !$g['show_on_about']): ?><span class="tag">Not shown</span><?php endif; ?>
        </td>
        <td class="moves"><button type="button" class="mv" data-dir="up" aria-label="Move up">▲</button><button type="button" class="mv" data-dir="down" aria-label="Move down">▼</button></td>
        <td class="right nowrap">
          <details class="inline-pop">
            <summary class="btn small">Edit</summary>
            <div class="popform">
              <label>Heading <input name="heading" form="g<?= (int) $g['id'] ?>" value="<?= h($g['heading']) ?>" maxlength="64" required></label>
              <label class="check"><input type="checkbox" form="g<?= (int) $g['id'] ?>" name="show_on_team_page" value="1"<?= $g['show_on_team_page'] ? ' checked' : '' ?>> Show on the Our Team page</label>
              <label class="check"><input type="checkbox" form="g<?= (int) $g['id'] ?>" name="show_on_about" value="1"<?= $g['show_on_about'] ? ' checked' : '' ?>> Show on the About page</label>
              <div class="actions">
                <button class="btn small primary" form="g<?= (int) $g['id'] ?>">Save</button>
                <?php if (!$g['people']): ?><button class="btn small danger" form="d<?= (int) $g['id'] ?>">Delete</button><?php endif; ?>
              </div>
            </div>
          </details>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
</form>
<?php foreach ($groups as $g): ?>
<form id="g<?= (int) $g['id'] ?>" method="post" hidden><?= csrf_field() ?><input type="hidden" name="action" value="save"><input type="hidden" name="id" value="<?= (int) $g['id'] ?>"></form>
<form id="d<?= (int) $g['id'] ?>" method="post" hidden data-confirm="Delete the group &quot;<?= h($g['heading']) ?>&quot;?"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int) $g['id'] ?>"></form>
<?php endforeach; ?>

<form method="post" class="card narrow">
  <h2>Add a group</h2>
  <?= csrf_field() ?><input type="hidden" name="action" value="add">
  <label>Heading <input name="heading" maxlength="64" required placeholder="e.g. Service Technicians"></label>
  <label class="check"><input type="checkbox" name="show_on_team_page" value="1" checked> Show on the Our Team page</label>
  <label class="check"><input type="checkbox" name="show_on_about" value="1"> Show on the About page</label>
  <div class="actions"><button class="btn primary">Add group</button></div>
</form>
<?php require __DIR__ . '/inc/footer.php';
