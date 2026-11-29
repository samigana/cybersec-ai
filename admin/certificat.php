<?php
/**
 * Serve a student's enrollment certificate to an authenticated organizer.
 * The uploads/certificats/ folder is not web-accessible (.htaccess), so this
 * script is the only way to read a certificate.
 */
declare(strict_types=1);
require dirname(__DIR__) . '/includes/bootstrap.php';
require APP_ROOT . '/includes/admin.php';
$me = require_organizer();

$id = input_id('id');
$path = null;
if ($id !== null) {
    $stmt = db()->prepare('SELECT certificat_path FROM inscriptions WHERE id = ?');
    $stmt->execute([$id]);
    $path = $stmt->fetchColumn() ?: null;
}

// The stored path must match the format produced by upload_store().
if ($path === null || !preg_match('#^uploads/certificats/[a-f0-9]{32}\.(pdf|jpg|png|webp)$#', $path, $m)
    || !is_file($file = APP_ROOT . '/' . $path)) {
    http_response_code(404);
    exit('Certificate not found.');
}

$types = ['pdf' => 'application/pdf', 'jpg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp'];

header_remove('Content-Security-Policy');
header('Content-Type: ' . $types[$m[1]]);
header('Content-Length: ' . filesize($file));
header('Content-Disposition: inline; filename="certificate-' . $id . '.' . $m[1] . '"');
if ($m[1] !== 'pdf') {
    // Images: render with no script capability at all. (PDFs are left to the
    // browser's PDF viewer, which a sandbox policy would block.)
    header("Content-Security-Policy: sandbox; default-src 'none'; img-src 'self'; style-src 'unsafe-inline'");
}
header('X-Content-Type-Options: nosniff');
header('Cache-Control: private, no-store');
readfile($file);
