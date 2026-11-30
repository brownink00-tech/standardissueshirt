<?php
require_once __DIR__ . '/files.php';
/**
 * Customer artwork uploads, shared by order.php (homepage forms) and pay.php (order page).
 *
 * Form fields:
 *   logo_front    one file  (old field name "logo" still works and counts as the front)
 *   logo_back     one file
 *   same_back     "1" when the back uses the same logo as the front
 *   logo_extra[]  extra files (sleeve, second logo, a photo of the sign...)
 *
 * Up to SI_ART_MAX files per submission, 15 MB each. Files land in /uploads with random
 * names. Airtable gets them as attachments named "FRONT - ...", "BACK - ...", "EXTRA - ...".
 */

const SI_ART_MAX = 5;
const SI_ART_EXT = ['png', 'jpg', 'jpeg', 'gif', 'webp', 'heic', 'pdf', 'ai', 'eps', 'svg', 'psd', 'tif', 'tiff'];

/** Flatten one $_FILES entry (single or multiple) into a list of file arrays. */
function si_art_files($field) {
    if (empty($_FILES[$field])) return [];
    $f = $_FILES[$field];
    if (!is_array($f['name'])) return [$f];
    $out = [];
    foreach ($f['name'] as $i => $n) {
        $out[] = ['name' => $n, 'type' => $f['type'][$i], 'tmp_name' => $f['tmp_name'][$i], 'error' => $f['error'][$i], 'size' => $f['size'][$i]];
    }
    return $out;
}

/**
 * Save the uploaded artwork. $fail is called with a message on a bad file.
 * Returns ['files' => [airtable attachments], 'summary' => one-line text for notes, 'count' => n].
 */
function si_collect_art(callable $fail) {
    $slots = [];
    foreach (['logo_front', 'logo'] as $k) foreach (si_art_files($k) as $f) $slots[] = ['FRONT', $f];
    foreach (si_art_files('logo_back') as $f) $slots[] = ['BACK', $f];
    foreach (si_art_files('logo_extra') as $f) $slots[] = ['EXTRA', $f];

    // Drop empty inputs, catch failed uploads
    $todo = [];
    foreach ($slots as [$tag, $f]) {
        if (($f['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE || ($f['name'] ?? '') === '') continue;
        if (in_array($f['error'], [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true) || $f['size'] > 15 * 1024 * 1024)
            $fail('"' . basename($f['name']) . '" is too big. Please keep each file under 15 MB, or email it to crew@standardissueshirt.com.');
        if ($f['error'] !== UPLOAD_ERR_OK) $fail('"' . basename($f['name']) . '" did not upload. Please try again.');
        $ext = strtolower(pathinfo($f['name'], PATHINFO_EXTENSION));
        if (!in_array($ext, SI_ART_EXT, true)) $fail('"' . basename($f['name']) . '" is not a file type we can use. Try PNG, JPG, PDF, AI, EPS or SVG.');
        $todo[] = [$tag, $f, $ext];
    }
    if (count($todo) > SI_ART_MAX) $fail('Please upload up to ' . SI_ART_MAX . ' files. Email any extras to crew@standardissueshirt.com.');

    $dir = si_files_dir('uploads');   // outside public_html so deploys don't wipe it
    $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $files = []; $names = ['FRONT' => [], 'BACK' => [], 'EXTRA' => []];
    foreach ($todo as [$tag, $f, $ext]) {
        $fname = date('Ymd') . '-' . bin2hex(random_bytes(8)) . '.' . $ext;
        if (!move_uploaded_file($f['tmp_name'], "$dir/$fname")) continue;
        $orig = basename($f['name']);
        $files[] = ['url' => $scheme . '://' . $_SERVER['HTTP_HOST'] . '/uploads/' . $fname, 'filename' => "$tag - $orig"];
        $names[$tag][] = $orig;
    }

    $same = !empty($_POST['same_back']);
    $parts = [];
    if ($names['FRONT']) $parts[] = 'Front: ' . implode(', ', $names['FRONT']);
    if ($same) $parts[] = 'Back: same logo as the front';
    elseif ($names['BACK']) $parts[] = 'Back: ' . implode(', ', $names['BACK']);
    if (!$names['FRONT'] && $names['BACK'] && !$same) $parts[] = '(back logo only, no front file)';
    if ($names['EXTRA']) $parts[] = 'Extra files: ' . implode(', ', $names['EXTRA']);
    return ['files' => $files, 'summary' => $parts ? 'Artwork: ' . implode('; ', $parts) : '', 'count' => count($files)];
}
