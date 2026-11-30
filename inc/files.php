<?php
/**
 * Where customer logos (uploads) and Ally's mockups (mockups) are kept.
 *
 * Every GitHub deploy replaces the files inside public_html, so anything saved there gets wiped.
 * These files live one level up, in si-files/ next to si-orders/, where deploys can't touch them.
 * The public links stay the same (/uploads/NAME, /mockups/NAME): when a file isn't in the site
 * folder, .htaccess hands the request to file.php, which serves it from si-files/.
 */

const SI_FILE_KINDS = ['uploads', 'mockups'];

function si_files_dir($kind) {
    if (!in_array($kind, SI_FILE_KINDS, true)) throw new InvalidArgumentException('bad kind');
    $d = dirname(__DIR__, 2) . '/si-files/' . $kind;
    if (!is_dir($d)) @mkdir($d, 0755, true);
    if (is_dir($d) && is_writable($d)) return $d;
    // Fallback only if the server won't let us write outside public_html (files would not survive a deploy)
    error_log("si_files_dir: $d not writable, falling back to the site folder");
    $d = dirname(__DIR__) . '/' . $kind;
    if (!is_dir($d)) @mkdir($d, 0755, true);
    return $d;
}

/** Full path of a stored file, checking the safe folder first and the old site folder second. */
function si_files_find($kind, $name) {
    if (!in_array($kind, SI_FILE_KINDS, true)) return null;
    if (!preg_match('/^[0-9]{8}-[a-f0-9]{16,20}\.[a-z0-9]{2,5}$/', (string)$name)) return null;
    foreach ([dirname(__DIR__, 2) . '/si-files/' . $kind, dirname(__DIR__) . '/' . $kind] as $d) {
        if (is_file("$d/$name")) return "$d/$name";
    }
    return null;
}
