<?php
/** Page chrome. Set $pageTitle and $active before including. */
$user = current_user();
$nav = [
    'index'      => ['Dashboard', 'index.php'],
    'team'       => ['Team', 'team.php'],
    'groups'     => ['Team groups', 'team_groups.php'],
    'specialists'=> ['Specialist order', 'specialists.php'],
    'slides'     => ['Homepage slides', 'content.php?type=slides'],
    'installs'   => ['Recent installations', 'content.php?type=installs'],
    'advantages' => ['Our advantages', 'content.php?type=advantages'],
    'faqs'       => ['FAQs', 'content.php?type=faqs'],
    'reviews'    => ['Reviews', 'reviews.php'],
    'gallery'    => ['Gallery', 'gallery.php'],
    'settings'   => ['Contact info', 'settings.php'],
    'users'      => ['Admin users', 'users.php'],
];
?><!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex,nofollow">
<title><?= h($pageTitle ?? 'Admin') ?> · RCL Website Admin</title>
<link rel="stylesheet" href="admin.css?v=1">
</head>
<body>
<?php if ($user): ?>
<div class="shell">
  <aside class="side">
    <a class="brand" href="index.php">RCL <span>Website Admin</span></a>
    <button class="navtoggle" type="button" aria-label="Menu" onclick="document.body.classList.toggle('navopen')">☰</button>
    <nav>
      <?php foreach ($nav as $key => [$label, $href]): ?>
        <a href="<?= h($href) ?>"<?= ($active ?? '') === $key ? ' class="on"' : '' ?>><?= h($label) ?></a>
      <?php endforeach; ?>
    </nav>
    <div class="side-foot">
      <a href="../" target="_blank" rel="noopener">View website ↗</a>
      <a href="account.php"><?= h($user['name'] ?: $user['username']) ?></a>
      <form method="post" action="logout.php"><?= csrf_field() ?><button class="linkbtn">Log out</button></form>
    </div>
  </aside>
  <main class="main">
<?php else: ?>
<div class="bare">
  <main class="main">
<?php endif; ?>
<?php foreach (take_flashes() as $f): ?>
    <div class="flash flash-<?= h($f['type']) ?>"><?= h($f['msg']) ?></div>
<?php endforeach; ?>
