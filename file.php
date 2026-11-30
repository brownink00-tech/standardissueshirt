<?php
/**
 * Serves stored logos and mockups from si-files/ (outside public_html, safe from deploys).
 * Reached through .htaccess rewrites in /uploads and /mockups, so links look like /uploads/NAME.
 */
require __DIR__ . '/inc/files.php';

$kind = (string)($_GET['d'] ?? '');
$name = (string)($_GET['f'] ?? '');
$path = si_files_find($kind, $name);

if ($path === null) {
    http_response_code(404);
    header('Content-Type: text/plain; charset=utf-8');
    exit("File not found.\n");
}

$mime = (new finfo(FILEINFO_MIME_TYPE))->file($path) ?: 'application/octet-stream';
header('X-Content-Type-Options: nosniff');
header('Cache-Control: private, max-age=86400');
header('Content-Length: ' . filesize($path));

if ($kind === 'mockups' && in_array($mime, ['image/png', 'image/jpeg', 'application/pdf'], true)) {
    // Mockups open right in the customer's browser
    header('Content-Type: ' . $mime);
    header('Content-Disposition: inline; filename="' . $name . '"');
} else {
    // Customer logos always download, never render (same rule as before)
    header('Content-Type: ' . ($kind === 'uploads' ? $mime : 'application/octet-stream'));
    header('Content-Disposition: attachment; filename="' . $name . '"');
}
readfile($path);
