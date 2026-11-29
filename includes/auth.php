<?php
/**
 * Organizer authentication (§3.10): e-mail + password, PHP sessions.
 *
 * - Passwords are stored with password_hash() and checked with password_verify().
 * - The session ID is regenerated at login (prevents session fixation).
 * - Sessions expire after an idle timeout and are bound to the browser's
 *   User-Agent.
 * - Failed attempts are throttled per session.
 */
declare(strict_types=1);

const LOGIN_MAX_FAILURES   = 5;    // failures before a lockout
const LOGIN_LOCKOUT_SECONDS = 300; // lockout duration

function client_fingerprint(): string
{
    return hash('sha256', (string) ($_SERVER['HTTP_USER_AGENT'] ?? ''));
}

/** Seconds remaining before a new login attempt is allowed (0 = allowed). */
function login_lockout_remaining(): int
{
    $until = (int) ($_SESSION['_login_locked_until'] ?? 0);
    return max(0, $until - time());
}

/**
 * Attempt a login.
 * @return bool true on success
 */
function organizer_login(string $email, string $password): bool
{
    if (login_lockout_remaining() > 0) {
        return false;
    }

    $email = mb_strtolower(trim($email));
    $stmt = db()->prepare(
        'SELECT id, nom, prenom, email, password_hash
           FROM organisateurs
          WHERE email = ? AND password_hash IS NOT NULL'
    );
    $stmt->execute([$email]);
    $row = $stmt->fetch();

    // Always run password_verify, so response time does not reveal whether
    // the e-mail exists.
    // (bin2hex: raw random bytes may contain a NUL byte, which bcrypt rejects.)
    $hash = $row !== false ? $row['password_hash'] : password_hash(bin2hex(random_bytes(16)), PASSWORD_DEFAULT);
    // bcrypt cannot handle NUL bytes: such a password can never be valid.
    $valid = !str_contains($password, "\0") && password_verify($password, $hash) && $row !== false;

    if (!$valid) {
        $failures = (int) ($_SESSION['_login_failures'] ?? 0) + 1;
        $_SESSION['_login_failures'] = $failures;
        if ($failures >= LOGIN_MAX_FAILURES) {
            $_SESSION['_login_locked_until'] = time() + LOGIN_LOCKOUT_SECONDS;
            $_SESSION['_login_failures'] = 0;
        }
        usleep(400000); // slow down guessing
        return false;
    }

    if (password_needs_rehash($row['password_hash'], PASSWORD_DEFAULT)) {
        db()->prepare('UPDATE organisateurs SET password_hash = ? WHERE id = ?')
            ->execute([password_hash($password, PASSWORD_DEFAULT), $row['id']]);
    }

    // New session ID + fresh CSRF token for the authenticated session.
    session_regenerate_id(true);
    unset($_SESSION['_login_failures'], $_SESSION['_login_locked_until'], $_SESSION['_csrf_token']);
    $_SESSION['organizer'] = [
        'id'    => (int) $row['id'],
        'name'  => trim($row['prenom'] . ' ' . $row['nom']),
        'email' => $row['email'],
    ];
    $_SESSION['_auth_fingerprint'] = client_fingerprint();
    $_SESSION['_auth_last_activity'] = time();
    return true;
}

/** The logged-in organizer, or null. Enforces idle timeout and fingerprint. */
function current_organizer(): ?array
{
    if (empty($_SESSION['organizer']['id'])) {
        return null;
    }
    $idle = (int) config('session.idle_timeout', 1800);
    $last = (int) ($_SESSION['_auth_last_activity'] ?? 0);
    $fingerprintOk = hash_equals((string) ($_SESSION['_auth_fingerprint'] ?? ''), client_fingerprint());

    if (!$fingerprintOk || time() - $last > $idle) {
        organizer_logout();
        start_secure_session();
        flash('warning', 'Your session has expired. Please log in again.');
        return null;
    }
    $_SESSION['_auth_last_activity'] = time();
    return $_SESSION['organizer'];
}

/** Guard for every organizer page: redirects to the login page when not authenticated. */
function require_organizer(): array
{
    $organizer = current_organizer();
    if ($organizer === null) {
        if (!headers_sent()) {
            header('Cache-Control: no-store');
        }
        redirect('admin/login.php');
    }
    // Organizer pages must never be cached by the browser or proxies.
    header('Cache-Control: no-store, private');
    return $organizer;
}

function organizer_logout(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', [
            'expires'  => time() - 42000,
            'path'     => $p['path'],
            'secure'   => $p['secure'],
            'httponly' => $p['httponly'],
            'samesite' => $p['samesite'] ?? 'Lax',
        ]);
    }
    if (session_status() === PHP_SESSION_ACTIVE) {
        session_destroy();
    }
}
