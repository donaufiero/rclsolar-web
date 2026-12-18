<?php
require __DIR__ . '/inc/bootstrap.php';
require_login();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    if (post('action') === 'reorder' && is_array($_POST['order'] ?? null)) {
        save_order('Team', 'teamID', 'teamSpecialistSortOrder', $_POST['order']);
        flash('Specialist order saved.');
    }
    redirect('specialists.php');
}

$list = rows("SELECT teamID, teamFirstName, teamLastName, teamThumb, teamPublished, teamSpecialistBlurb
              FROM Team WHERE teamIsSpecialist = 'yes' ORDER BY teamSpecialistSortOrder, teamID");

$pageTitle = 'Specialist order';
$active = 'specialists';
require __DIR__ . '/inc/header.php';
?>
<h1>Specialist order</h1>
<p class="muted">This is the order of the <strong>Our Solar Specialists</strong> carousel on the homepage.
  (The Our Specialists page shuffles them on every visit.) To add or remove a specialist, open the person in
  <a href="team.php">Team</a> and tick or untick "Show as a Solar Specialist".</p>

<form method="post" class="card">
  <?= csrf_field() ?>
  <input type="hidden" name="action" value="reorder">
  <div class="cardhead"><h2>Specialists</h2><button class="btn small saveorder">Save order</button></div>
  <table class="list">
    <tbody data-sortable>
    <?php foreach ($list as $s): ?>
      <tr class="<?= $s['teamPublished'] === 'yes' ? '' : 'dim' ?>">
        <td class="handle">⠿<input type="hidden" name="order[]" value="<?= (int) $s['teamID'] ?>"></td>
        <td class="thumbcell"><?php if ($s['teamThumb'] && is_file(SITE_ROOT . '/' . $s['teamThumb'])): ?><img src="<?= h(site_url($s['teamThumb'])) ?>" alt=""><?php endif; ?></td>
        <td><a href="team_edit.php?id=<?= (int) $s['teamID'] ?>"><strong><?= h(trim($s['teamFirstName']) . ' ' . trim($s['teamLastName'])) ?></strong></a>
          <br><span class="muted clamp"><?= h($s['teamSpecialistBlurb']) ?></span></td>
        <td class="tags"><?php if ($s['teamPublished'] !== 'yes'): ?><span class="tag">Hidden</span><?php endif; ?></td>
        <td class="moves"><button type="button" class="mv" data-dir="up" aria-label="Move up">▲</button><button type="button" class="mv" data-dir="down" aria-label="Move down">▼</button></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
</form>
<?php require __DIR__ . '/inc/footer.php';
