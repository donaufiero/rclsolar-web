<?php
/**
 * Image uploads for the admin.
 * Accepts JPG, PNG and WebP. If PHP's GD extension is available, images are
 * resized/cropped and phone photos are rotated upright; without GD the file is
 * saved as uploaded.
 */
declare(strict_types=1);

const UPLOAD_MAX_BYTES = 12 * 1024 * 1024;
const UPLOAD_TYPES = [
    'image/jpeg' => 'jpg',
    'image/png'  => 'png',
    'image/webp' => 'webp',
];

/**
 * Normalise $_FILES[$field] (single or multiple) into a list of file arrays.
 */
function uploaded_files(string $field): array
{
    if (empty($_FILES[$field])) {
        return [];
    }
    $f = $_FILES[$field];
    if (!is_array($f['name'])) {
        return [$f];
    }
    $out = [];
    foreach ($f['name'] as $i => $name) {
        $out[] = [
            'name' => $name, 'type' => $f['type'][$i], 'tmp_name' => $f['tmp_name'][$i],
            'error' => $f['error'][$i], 'size' => $f['size'][$i],
        ];
    }
    return $out;
}

function has_upload(string $field): bool
{
    foreach (uploaded_files($field) as $f) {
        if ($f['error'] !== UPLOAD_ERR_NO_FILE) {
            return true;
        }
    }
    return false;
}

/**
 * Save one uploaded image.
 *
 * $destDir  folder relative to the site root, e.g. "images/uploads/team"
 * $opts     'crop' => [w, h]     crop to exactly this size (cover)
 *           'max'  => n          shrink so the longest side is at most n
 *           'anchor' => 'top'    for crops: keep more of the top (headshots)
 *           'suffix' => '_tb'    added to the file name
 *           'name' => 'jane-doe' base for the file name (default: original name)
 *
 * Returns the saved path relative to the site root ("images/uploads/team/x.jpg").
 * Throws RuntimeException with a message that can be shown to the user.
 */
function save_image(array $file, string $destDir, array $opts = []): string
{
    if ($file['error'] !== UPLOAD_ERR_OK) {
        $msg = [
            UPLOAD_ERR_INI_SIZE => 'The image is larger than the server allows (upload_max_filesize).',
            UPLOAD_ERR_FORM_SIZE => 'The image is too large.',
            UPLOAD_ERR_PARTIAL => 'The upload did not finish. Try again.',
            UPLOAD_ERR_NO_TMP_DIR => 'The server has no temp folder for uploads.',
            UPLOAD_ERR_CANT_WRITE => 'The server could not write the upload.',
        ][$file['error']] ?? 'The upload failed.';
        throw new RuntimeException($msg);
    }
    if ($file['size'] > UPLOAD_MAX_BYTES) {
        throw new RuntimeException('Images must be under ' . (UPLOAD_MAX_BYTES / 1048576) . ' MB.');
    }
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
    if (!isset(UPLOAD_TYPES[$mime]) || !@getimagesize($file['tmp_name'])) {
        throw new RuntimeException('"' . $file['name'] . '" is not a JPG, PNG or WebP image.');
    }
    $ext = UPLOAD_TYPES[$mime];

    $absDir = SITE_ROOT . '/' . trim($destDir, '/');
    if (!is_dir($absDir) && !@mkdir($absDir, 0755, true)) {
        throw new RuntimeException("Could not create the folder $destDir. Make it writable by the web server.");
    }
    if (!is_writable($absDir)) {
        throw new RuntimeException("The folder $destDir is not writable by the web server.");
    }

    $base = slugify($opts['name'] ?? pathinfo($file['name'], PATHINFO_FILENAME)) ?: 'image';
    $filename = $base . ($opts['suffix'] ?? '') . '-' . date('ymd') . '-' . bin2hex(random_bytes(3)) . '.' . $ext;
    $absPath = $absDir . '/' . $filename;

    $resized = false;
    if (extension_loaded('gd') && (!empty($opts['crop']) || !empty($opts['max']))) {
        $resized = gd_resize($file['tmp_name'], $mime, $absPath, $opts);
    }
    if (!$resized && !copy($file['tmp_name'], $absPath)) {
        throw new RuntimeException('Could not save the image.');
    }
    @chmod($absPath, 0644);
    return trim($destDir, '/') . '/' . $filename;
}

function slugify(string $s): string
{
    $s = strtolower(preg_replace('/[^A-Za-z0-9]+/', '-', $s));
    return substr(trim($s, '-'), 0, 50);
}

function gd_resize(string $src, string $mime, string $dest, array $opts): bool
{
    $img = match ($mime) {
        'image/jpeg' => @imagecreatefromjpeg($src),
        'image/png'  => @imagecreatefrompng($src),
        'image/webp' => function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($src) : false,
        default => false,
    };
    if (!$img) {
        return false;
    }

    // Rotate phone photos so they're upright
    if ($mime === 'image/jpeg' && function_exists('exif_read_data')) {
        $exif = @exif_read_data($src);
        $o = $exif['Orientation'] ?? 1;
        if (in_array($o, [3, 6, 8], true)) {
            $img = imagerotate($img, [3 => 180, 6 => -90, 8 => 90][$o], 0);
        }
    }

    $w = imagesx($img);
    $h = imagesy($img);
    $sx = 0; $sy = 0; $sw = $w; $sh = $h;

    if (!empty($opts['crop'])) {
        [$tw, $th] = $opts['crop'];
        $scale = max($tw / $w, $th / $h);
        $sw = (int) round($tw / $scale);
        $sh = (int) round($th / $scale);
        $sx = (int) floor(($w - $sw) / 2);
        // Headshots: crop mostly from the bottom so heads aren't cut off
        $sy = ($opts['anchor'] ?? 'center') === 'top'
            ? (int) floor(($h - $sh) * 0.15)
            : (int) floor(($h - $sh) / 2);
        if ($tw > $sw && $th > $sh) { // don't upscale small images
            $tw = $sw; $th = $sh;
        }
    } else {
        $max = (int) $opts['max'];
        $scale = min(1, $max / max($w, $h));
        $tw = (int) round($w * $scale);
        $th = (int) round($h * $scale);
    }

    $out = imagecreatetruecolor($tw, $th);
    if ($mime !== 'image/jpeg') {
        imagealphablending($out, false);
        imagesavealpha($out, true);
    }
    imagecopyresampled($out, $img, 0, 0, $sx, $sy, $tw, $th, $sw, $sh);

    $ok = match ($mime) {
        'image/jpeg' => imagejpeg($out, $dest, 85),
        'image/png'  => imagepng($out, $dest, 6),
        'image/webp' => imagewebp($out, $dest, 82),
    };
    imagedestroy($img);
    imagedestroy($out);
    return $ok;
}
