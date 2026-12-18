<?php
require __DIR__ . '/inc/bootstrap.php';
require_login();

const GALLERY_DIR = 'images/gallery';
$abs = SITE_ROOT . '/' . GALLERY_DIR;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    if (post('action') === 'upload') {
        $saved = 0;
        foreach (uploaded_files('photos') as $file) {
            if ($file['error'] === UPLOAD_ERR_NO_FILE) continue;
            try {
                save_image($file, GALLERY_DIR, ['max' => 1600]);
                $saved++;
            } catch (RuntimeException $e) {
                flash($file['name'] . ': ' . $e->getMessage(), 'err');
            }
        }
        if ($saved) flash($saved . ' photo' . ($saved === 1 ? '' : 's') . ' added.');
    } elseif (post('action') === 'delete') {
        $name = basename((string) post('file'));
        $path = $abs . '/' . $name;
        if (preg_match('/\.(jpe?g|png|webp)$/i', $name) && is_file($path) && @unlink($path)) {
            flash('Photo deleted.');
        } else {
            flash('Could not delete that photo. Check the folder ' . GALLERY_DIR . ' is writable by the web server.', 'err');
        }
    }
    redirect('gallery.php');
}

$photos = [];
foreach (glob($abs . '/*') ?: [] as $p) {
    if (preg_match('/\.(jpe?g|png|webp)$/i', $p)) $photos[] = basename($p);
}
natcasesort($photos);

$pageTitle = 'Gallery';
$active = 'gallery';
require __DIR__ . '/inc/header.php';
?>
<div class="pagehead">
  <h1>Gallery</h1>
  <a class="btn" target="_blank" rel="noopener" href="../solarGallery.php">View on site ↗</a>
</div>
<p class="muted">Photos on the Solar Gallery page. The page shuffles them on every visit, so there's no order to set.</p>

<form method="post" enctype="multipart/form-data" class="card uploadbox">
  <?= csrf_field() ?><input type="hidden" name="action" value="upload">
  <label>Add photos <small>(you can pick several at once)</small>
    <input type="file" name="photos[]" accept="image/jpeg,image/png,image/webp" multiple required></label>
  <button class="btn primary">Upload</button>
</form>

<p class="muted"><?= count($photos) ?> photos</p>
<div class="gallery">
  <?php foreach ($photos as $p): ?>
    <figure>
      <img src="<?= h(site_url(GALLERY_DIR . '/' . rawurlencode($p))) ?>" alt="" loading="lazy">
      <form method="post" data-confirm="Delete this photo from the gallery?">
        <?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="file" value="<?= h($p) ?>">
        <button class="btn small danger" title="<?= h($p) ?>">Delete</button>
      </form>
    </figure>
  <?php endforeach; ?>
</div>
<?php require __DIR__ . '/inc/footer.php';
