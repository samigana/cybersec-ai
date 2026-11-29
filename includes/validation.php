<?php
/**
 * Server-side input cleaning and validation (§3.9).
 *
 * Every field is re-validated here, whatever the client-side checks did.
 * Free-text values are sanitized before processing: HTML tags and control
 * characters are removed. Values are stored as plain text and always
 * escaped with e() when displayed.
 */
declare(strict_types=1);

const NAME_PATTERN  = "/^\\p{L}[\\p{L}\\p{M}' .\\-]*$/u";
const PHONE_PATTERN = '/^\+?[0-9 ().\-]+$/';

/** Read a scalar POST value as a string ('' when missing or not a string). */
function post_string(string $key): string
{
    $value = $_POST[$key] ?? '';
    return is_string($value) ? $value : '';
}

/**
 * Sanitize a free-text value.
 * - invalid UTF-8 is rejected (returns '')
 * - HTML/PHP tags are stripped
 * - control characters are removed (newlines kept when $multiline)
 * - whitespace is trimmed (and collapsed on single-line values)
 */
function clean_text(string $value, bool $multiline = false): string
{
    if (!mb_check_encoding($value, 'UTF-8')) {
        return '';
    }
    $value = strip_tags($value);
    if ($multiline) {
        $value = str_replace(["\r\n", "\r"], "\n", $value);
        $value = preg_replace('/[^\P{C}\n\t]/u', '', $value) ?? '';
        $value = preg_replace("/\n{3,}/", "\n\n", $value) ?? '';
    } else {
        $value = preg_replace('/\p{C}/u', '', $value) ?? '';
        $value = preg_replace('/\s+/u', ' ', $value) ?? '';
    }
    return trim($value);
}

/** Length check in characters (not bytes). */
function length_error(string $value, string $label, int $min, int $max): ?string
{
    $len = mb_strlen($value);
    if ($len === 0) {
        return "$label is required.";
    }
    if ($len < $min) {
        return "$label must contain at least $min characters.";
    }
    if ($len > $max) {
        return "$label must contain at most $max characters.";
    }
    return null;
}

function validate_person_name(string $value, string $label, int $max = 100): ?string
{
    $error = length_error($value, $label, 2, $max);
    if ($error !== null) {
        return $error;
    }
    return preg_match(NAME_PATTERN, $value)
        ? null
        : "$label may contain only letters, spaces, apostrophes, dots and hyphens.";
}

/** Normalize (trim + lowercase) and validate an e-mail address. */
function validate_email(string &$value, string $label = 'E-mail'): ?string
{
    $value = mb_strtolower(trim($value));
    if ($value === '') {
        return "$label is required.";
    }
    if (mb_strlen($value) > 190 || filter_var($value, FILTER_VALIDATE_EMAIL) === false
        || !preg_match('/\.[a-z]{2,}$/i', $value)) {
        return 'Enter a valid e-mail address, e.g. name@example.org.';
    }
    return null;
}

function validate_phone(string $value): ?string
{
    if ($value === '') {
        return 'Phone is required.';
    }
    $digits = strlen(preg_replace('/\D/', '', $value) ?? '');
    if (mb_strlen($value) > 25 || !preg_match(PHONE_PATTERN, $value) || $digits < 8 || $digits > 15) {
        return 'Enter a valid phone number (8 to 15 digits; +, spaces, dots, dashes and brackets allowed).';
    }
    return null;
}

/**
 * Read a list of positive integer IDs from POST (e.g. sessions[]).
 * @return int[]|null null when the input is malformed
 */
function post_id_list(string $key, int $maxItems = 200): ?array
{
    $raw = $_POST[$key] ?? [];
    if (!is_array($raw) || count($raw) > $maxItems) {
        return null;
    }
    $ids = [];
    foreach ($raw as $v) {
        if (!is_string($v) || !ctype_digit($v) || (int) $v < 1) {
            return null;
        }
        $ids[(int) $v] = (int) $v;
    }
    return array_values($ids);
}

/** Detect a request whose body exceeded post_max_size (PHP then empties $_POST and $_FILES). */
function post_body_too_large(): bool
{
    $length = (int) ($_SERVER['CONTENT_LENGTH'] ?? 0);
    return is_post() && $length > 0 && empty($_POST) && empty($_FILES);
}
