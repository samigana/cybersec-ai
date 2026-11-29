<?php
/**
 * Security helpers: HTTP headers, session hardening, output escaping, CSRF.
 */
declare(strict_types=1);

/** Escape any value for safe output in HTML (text and attribute contexts). */
function e($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE | ENT_HTML5, 'UTF-8');
}

function send_security_headers(): void
{
    if (headers_sent()) {
        return;
    }
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: SAMEORIGIN');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    // Only local scripts/styles are allowed (no inline JS); the map uses an
    // OpenStreetMap embed iframe.
    header(
        "Content-Security-Policy: default-src 'self'; script-src 'self'; style-src 'self'; "
        . "img-src 'self' data: blob:; frame-src https://www.openstreetmap.org; object-src 'none'; "
        . "base-uri 'self'; form-action 'self'; frame-ancestors 'self'"
    );
}

function is_https(): bool
{
    return (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (int) ($_SERVER['SERVER_PORT'] ?? 0) === 443;
}

function start_secure_session(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }
    ini_set('session.use_strict_mode', '1');   // reject uninitialized session IDs
    ini_set('session.use_only_cookies', '1');
    ini_set('session.use_trans_sid', '0');
    ini_set('session.cookie_httponly', '1');
    ini_set('session.sid_length', '48');
    ini_set('session.sid_bits_per_character', '6');

    session_name('CYBERSEC2027SESSID');
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => config('app.base_url', '/') . '/',
        'secure'   => is_https(),
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

/* ---------------------------------------------------------------- CSRF */

function csrf_token(): string
{
    if (empty($_SESSION['_csrf_token'])) {
        $_SESSION['_csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['_csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="_csrf" value="' . e(csrf_token()) . '">';
}

function csrf_is_valid(): bool
{
    $sent = $_POST['_csrf'] ?? '';
    return is_string($sent)
        && !empty($_SESSION['_csrf_token'])
        && hash_equals($_SESSION['_csrf_token'], $sent);
}

/** Issue a new CSRF token (e.g. after a successful sensitive action). */
function csrf_rotate(): void
{
    unset($_SESSION['_csrf_token']);
}

/** Abort the request when the CSRF token is missing or wrong. */
function csrf_verify(): void
{
    if (!csrf_is_valid()) {
        http_response_code(400);
        exit('Invalid or expired form token. Please go back, reload the page and try again.');
    }
}
