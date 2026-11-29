<?php
/**
 * Secure file uploads (§3.9).
 *
 * - The real file type is detected on the server from the file content
 *   (finfo + signature checks); the extension and the browser-provided MIME
 *   type are never trusted.
 * - The maximum size is enforced on the server.
 * - Files are stored under a random name in a dedicated folder whose
 *   .htaccess prevents script execution (and, for certificates, any direct
 *   web access). Only the relative path is returned for storage in the DB.
 */
declare(strict_types=1);

/** Detected MIME type => stored extension. */
const UPLOAD_TYPES_CERTIFICATE = [
    'application/pdf' => 'pdf',
    'image/jpeg'      => 'jpg',
    'image/png'       => 'png',
    'image/webp'      => 'webp',
];
const UPLOAD_TYPES_PHOTO = [
    'image/jpeg' => 'jpg',
    'image/png'  => 'png',
    'image/webp' => 'webp',
];

final class UploadException extends RuntimeException
{
}

/** True when a file was submitted in the given field (even if it failed). */
function upload_was_sent(string $field): bool
{
    $f = $_FILES[$field] ?? null;
    return is_array($f) && isset($f['error']) && !is_array($f['error']) && $f['error'] !== UPLOAD_ERR_NO_FILE;
}

/**
 * Validate an uploaded file without moving it.
 * @param array<string,string> $allowedTypes detected MIME => extension
 * @return array{tmp:string, mime:string, ext:string, size:int}
 * @throws UploadException with a user-facing message
 */
function upload_inspect(string $field, array $allowedTypes, int $maxBytes): array
{
    $f = $_FILES[$field] ?? null;
    if (!is_array($f) || !isset($f['error'], $f['tmp_name'], $f['size']) || is_array($f['error'])) {
        throw new UploadException('No file was received.');
    }

    $limitMb = rtrim(rtrim(number_format($maxBytes / 1048576, 1), '0'), '.') . ' MB';
    switch ($f['error']) {
        case UPLOAD_ERR_OK:
            break;
        case UPLOAD_ERR_INI_SIZE:
        case UPLOAD_ERR_FORM_SIZE:
            throw new UploadException("The file is too large (maximum $limitMb).");
        case UPLOAD_ERR_PARTIAL:
            throw new UploadException('The file was only partially uploaded. Please try again.');
        case UPLOAD_ERR_NO_FILE:
            throw new UploadException('Please choose a file.');
        default:
            throw new UploadException('The file could not be uploaded (server error).');
    }

    $tmp = (string) $f['tmp_name'];
    if (!is_uploaded_file($tmp)) {
        throw new UploadException('Invalid upload.');
    }

    $size = filesize($tmp);
    if ($size === false || $size === 0) {
        throw new UploadException('The file is empty.');
    }
    if ($size > $maxBytes) {
        throw new UploadException("The file is too large (maximum $limitMb).");
    }

    // Real content type, detected from the file bytes.
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($tmp) ?: '';
    if (!isset($allowedTypes[$mime])) {
        $allowed = strtoupper(implode(', ', array_unique(array_values($allowedTypes))));
        throw new UploadException("File type not allowed. Accepted formats: $allowed.");
    }

    // Second, independent check of the content.
    if ($mime === 'application/pdf') {
        $head = (string) file_get_contents($tmp, false, null, 0, 5);
        if ($head !== '%PDF-') {
            throw new UploadException('The file is not a valid PDF document.');
        }
    } else {
        $info = @getimagesize($tmp);
        $expected = ['image/jpeg' => IMAGETYPE_JPEG, 'image/png' => IMAGETYPE_PNG, 'image/webp' => IMAGETYPE_WEBP];
        if ($info === false || ($info[2] ?? null) !== ($expected[$mime] ?? -1) || $info[0] < 1 || $info[1] < 1) {
            throw new UploadException('The file is not a valid image.');
        }
    }

    return ['tmp' => $tmp, 'mime' => $mime, 'ext' => $allowedTypes[$mime], 'size' => $size];
}

/**
 * Move an inspected upload to its folder under a random, safe file name.
 * @param string $subdir project-relative folder, e.g. 'uploads/certificats'
 * @return string project-relative path of the stored file
 */
function upload_store(array $inspected, string $subdir): string
{
    $dir = APP_ROOT . '/' . trim($subdir, '/');
    if (!is_dir($dir) || !is_writable($dir)) {
        throw new RuntimeException("Upload folder not writable: $subdir");
    }
    $name = bin2hex(random_bytes(16)) . '.' . $inspected['ext'];
    $target = $dir . '/' . $name;
    if (!move_uploaded_file($inspected['tmp'], $target)) {
        throw new RuntimeException('Could not store the uploaded file.');
    }
    @chmod($target, 0640);
    return trim($subdir, '/') . '/' . $name;
}

/** Delete a stored upload given its project-relative path (only inside uploads/). */
function upload_delete(?string $relativePath): void
{
    if ($relativePath === null || !preg_match('#^uploads/(certificats|photos)/[a-f0-9]{32}\.(pdf|jpg|png|webp)$#', $relativePath)) {
        return;
    }
    $file = APP_ROOT . '/' . $relativePath;
    if (is_file($file)) {
        @unlink($file);
    }
}
