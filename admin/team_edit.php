<?php
require __DIR__ . '/inc/bootstrap.php';
require_login();

// slug => heading, from Team > Groups, plus "No group"
$TEAM_GROUPS = [];
foreach (rows("SELECT slug, heading FROM web_team_groups ORDER BY sort_order, id") as $g) {
    $TEAM_GROUPS[$g['slug']] = $g['heading'];
}
$TEAM_GROUPS[''] = 'No group';

$id = (int) ($_GET['id'] ?? 0);
$m = $id ? row("SELECT * FROM Team WHERE teamID = ?", 'i', [$id]) : null;
if ($id && !$m) {
    flash('That person no longer exists.', 'err');
    redirect('team.php');
}

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();

    if (post('action') === 'delete' && $m) {
        q("DELETE FROM Team WHERE teamID = ?", 'i', [$id]);
        flash(trim($m['teamFirstName'] . ' ' . $m['teamLastName']) . ' was deleted.');
        redirect('team.php');
    }

    $d = [
        'teamFirstName' => post('first'),
        'teamLastName'  => post('last'),
        'teamTitle'     => post('title'),
        'teamGroup'     => post('group'),
        'teamEmail'     => post('email'),
        'teamPhone'     => post('phone'),
        'teamPageId'    => strtolower(post('page_id')),
        'teamPageTitle' => post('page_title'),
        'teamByLine'    => post('byline'),
        'teamAbout'     => (string) ($_POST['about'] ?? ''),
        'teamPublished' => post('published') === 'yes' ? 'yes' : 'no',
        'teamIsSpecialist'    => post('specialist') === 'yes' ? 'yes' : 'no',
        'teamSpecialistBlurb' => post('blurb'),
    ];
    if ($d['teamPageId'] === '') {
        $d['teamPageId'] = slugify($d['teamFirstName'] . ($d['teamLastName'] ? '-' . $d['teamLastName'] : ''));
        $d['teamPageId'] = substr(str_replace('-', '', $d['teamPageId']), 0, 16);
    }

    if ($d['teamFirstName'] === '') $errors[] = 'First name is required.';
    if (!array_key_exists($d['teamGroup'], $TEAM_GROUPS)) $errors[] = 'Pick a group.';
    if (!preg_match('/^[a-z0-9-]{2,16}$/', $d['teamPageId'])) {
        $errors[] = 'Page ID must be 2-16 lowercase letters, numbers or dashes.';
    } elseif (row("SELECT teamID FROM Team WHERE teamPageId = ? AND teamID <> ?", 'si', [$d['teamPageId'], $id])) {
        $errors[] = 'Another person already uses the page ID "' . $d['teamPageId'] . '".';
    }
    if ($d['teamEmail'] !== '' && !filter_var($d['teamEmail'], FILTER_VALIDATE_EMAIL)) $errors[] = 'That email address doesn\'t look right.';
    if (mb_strlen($d['teamTitle']) > 32) $errors[] = 'Title can be at most 32 characters.';
    if (mb_strlen($d['teamFirstName']) > 32 || mb_strlen($d['teamLastName']) > 32) $errors[] = 'Names can be at most 32 characters.';
    if (strlen($d['teamPhone']) > 12) $errors[] = 'Phone can be at most 12 characters (e.g. 856-339-4014).';

    // Photo: one upload makes both the page photo and the small thumbnail
    $picture = $m['teamPicture'] ?? '';
    $thumb = $m['teamThumb'] ?? '';
    if (!$errors) {
        try {
            $base = $d['teamFirstName'] . '-' . $d['teamLastName'];
            if (has_upload('photo')) {
                $file = uploaded_files('photo')[0];
                $picture = save_image($file, 'images/uploads/team', ['crop' => [640, 640], 'anchor' => 'top', 'name' => $base]);
                $thumb = extension_loaded('gd')
                    ? save_image($file, 'images/uploads/team', ['crop' => [200, 200], 'anchor' => 'top', 'name' => $base, 'suffix' => '-tb'])
                    : $picture;
            }
            if (has_upload('thumb')) {
                $thumb = save_image(uploaded_files('thumb')[0], 'images/uploads/team', ['crop' => [200, 200], 'anchor' => 'top', 'name' => $base, 'suffix' => '-tb']);
            }
        } catch (RuntimeException $e) {
            $errors[] = $e->getMessage();
        }
    }

    if (!$errors) {
        if ($d['teamPageTitle'] === '') {
            $d['teamPageTitle'] = 'RCL Enterprises ' . trim($d['teamFirstName'] . ' ' . $d['teamLastName']);
        }
        $d['teamPageTitle'] = mb_substr($d['teamPageTitle'], 0, 64);
        $d['teamEmail'] = mb_substr($d['teamEmail'], 0, 64);
        $d['teamPage'] = 'team.php?member=' . $d['teamPageId'];
        $d['teamPicture'] = $picture;
        $d['teamThumb'] = $thumb;

        if (!$m || $m['teamGroup'] !== $d['teamGroup']) {
            $d['teamSortOrder'] = next_sort('Team', 'teamSortOrder', 'teamGroup = ?', 's', [$d['teamGroup']]);
        }
        if ($d['teamIsSpecialist'] === 'yes' && (!$m || $m['teamIsSpecialist'] !== 'yes')) {
            $d['teamSpecialistSortOrder'] = next_sort('Team', 'teamSpecialistSortOrder', "teamIsSpecialist = 'yes'");
        }

        $cols = array_keys($d);
        $types = str_repeat('s', count($cols));
        foreach ($cols as $c) if (str_ends_with($c, 'SortOrder')) $types[array_search($c, $cols)] = 'i';
        if ($m) {
            $set = implode(', ', array_map(fn($c) => "`$c` = ?", $cols));
            q("UPDATE Team SET $set WHERE teamID = ?", $types . 'i', [...array_values($d), $id]);
        } else {
            $ph = implode(', ', array_fill(0, count($cols), '?'));
            q("INSERT INTO Team (`" . implode('`, `', $cols) . "`) VALUES ($ph)", $types, array_values($d));
            $id = db()->insert_id;
        }

        $msg = trim($d['teamFirstName'] . ' ' . $d['teamLastName']) . ' saved.';
        if ($d['teamPublished'] === 'yes' && $picture === '') $msg .= ' They have no photo yet, so their picture will show as broken on the site.';
        if ($m && $m['teamIsSpecialist'] === 'yes' && $m['teamPageId'] !== $d['teamPageId']) $msg .= ' Their specialist page address changed, so update any links to the old one.';
        flash($msg, $picture === '' && $d['teamPublished'] === 'yes' ? 'warn' : 'ok');
        redirect('team_edit.php?id=' . $id);
    }

    // Re-show the form with what they typed
    $m = array_merge($m ?? [], $d, ['teamPicture' => $picture, 'teamThumb' => $thumb]);
}

$v = fn(string $k, string $default = '') => h($m[$k] ?? $default);
$isNew = !$id;
$name = $isNew ? 'New person' : trim(($m['teamFirstName'] ?? '') . ' ' . ($m['teamLastName'] ?? ''));

$pageTitle = $name;
$active = 'team';
require __DIR__ . '/inc/header.php';
?>
<div class="pagehead">
  <h1><a href="team.php" class="crumb">Team</a> / <?= h($name) ?></h1>
  <?php if (!$isNew && ($m['teamPublished'] ?? '') === 'yes'): ?>
    <a class="btn" target="_blank" rel="noopener" href="<?= h(site_url('team.php?member=' . $m['teamPageId'])) ?>">View page ↗</a>
  <?php endif; ?>
</div>

<?php foreach ($errors as $e): ?><div class="flash flash-err"><?= h($e) ?></div><?php endforeach; ?>

<form method="post" enctype="multipart/form-data" class="editgrid">
  <?= csrf_field() ?>
  <div class="card">
    <h2>Details</h2>
    <div class="row2">
      <label>First name <input name="first" value="<?= $v('teamFirstName') ?>" maxlength="32" required></label>
      <label>Last name <input name="last" value="<?= $v('teamLastName') ?>" maxlength="32"></label>
    </div>
    <div class="row2">
      <label>Title <input name="title" value="<?= $v('teamTitle') ?>" maxlength="32" placeholder="Office Staff"></label>
      <label>Group
        <select name="group">
          <?php foreach ($TEAM_GROUPS as $k => $label): ?>
            <option value="<?= h($k) ?>"<?= ($m['teamGroup'] ?? 'office') === $k ? ' selected' : '' ?>><?= h($label) ?></option>
          <?php endforeach; ?>
        </select>
        <a class="hint" href="team_groups.php">Rename or add groups</a>
      </label>
    </div>
    <div class="row2">
      <label>Email <input type="email" name="email" value="<?= $v('teamEmail') ?>" maxlength="64"></label>
      <label>Phone <input name="phone" value="<?= $v('teamPhone') ?>" maxlength="12" placeholder="856-339-4014"></label>
    </div>
    <label>Short by-line <small>(one sentence)</small><input name="byline" value="<?= $v('teamByLine') ?>"></label>
    <label>About <small>(the bio on their page)</small>
      <textarea name="about" rows="12" data-html-editor><?= $v('teamAbout') ?></textarea>
    </label>
  </div>

  <div class="side-col">
    <div class="card">
      <h2>Visibility</h2>
      <label class="check"><input type="checkbox" name="published" value="yes"<?= ($m['teamPublished'] ?? 'yes') === 'yes' ? ' checked' : '' ?>> Show on the website</label>
    </div>

    <div class="card">
      <h2>Photo</h2>
      <?php $pic = $m['teamPicture'] ?? ''; ?>
      <?php if ($pic && is_file(SITE_ROOT . '/' . $pic)): ?>
        <img class="preview square" src="<?= h(site_url($pic)) ?>" alt="">
      <?php elseif ($pic): ?>
        <p class="flash flash-warn">The photo file <code><?= h($pic) ?></code> is missing from the server.</p>
      <?php endif; ?>
      <label><?= $pic ? 'Replace photo' : 'Upload photo' ?> <input type="file" name="photo" accept="image/jpeg,image/png,image/webp" data-preview></label>
      <p class="hint">A square-ish headshot works best. It's cropped to a square, and the small thumbnail is made from it automatically.</p>
      <details>
        <summary>Thumbnail</summary>
        <?php $tb = $m['teamThumb'] ?? ''; if ($tb && is_file(SITE_ROOT . '/' . $tb)): ?><img class="preview thumb" src="<?= h(site_url($tb)) ?>" alt=""><?php endif; ?>
        <label>Upload a different thumbnail <input type="file" name="thumb" accept="image/jpeg,image/png,image/webp"></label>
      </details>
    </div>

    <div class="card">
      <h2>Solar Specialist</h2>
      <label class="check"><input type="checkbox" name="specialist" value="yes" data-toggles="#specfields"<?= ($m['teamIsSpecialist'] ?? 'no') === 'yes' ? ' checked' : '' ?>> Show as a Solar Specialist</label>
      <div id="specfields">
        <p class="hint">Adds them to the homepage carousel, the Our Specialists page and gives them a specialist contact page.
          Their name must match their <strong>CRM display name</strong> exactly, or leads from their page won't be assigned to them.</p>
        <label>Carousel blurb <small>(1-2 sentences)</small><textarea name="blurb" rows="3"><?= $v('teamSpecialistBlurb') ?></textarea></label>
      </div>
    </div>

    <div class="card">
      <h2>Page address</h2>
      <label>Page ID <input name="page_id" value="<?= $v('teamPageId') ?>" maxlength="16" pattern="[a-z0-9\-]{2,16}" placeholder="auto from name"></label>
      <p class="hint">Used in their page URLs (team.php?member=<em>id</em>). Changing it breaks old links to their page.</p>
      <label>Browser tab title <input name="page_title" value="<?= $v('teamPageTitle') ?>" maxlength="64" placeholder="auto"></label>
    </div>
  </div>

  <div class="actions">
    <button class="btn primary">Save</button>
    <a class="btn" href="team.php">Cancel</a>
  </div>
</form>

<?php if (!$isNew): ?>
<form method="post" class="danger" data-confirm="Delete <?= h($name) ?> permanently? To take them off the site but keep their info, uncheck &quot;Show on the website&quot; instead.">
  <?= csrf_field() ?><input type="hidden" name="action" value="delete">
  <button class="btn danger">Delete person</button>
</form>
<?php endif; ?>
<?php require __DIR__ . '/inc/footer.php';
