<?php
/**
 * Participant accounts: each registration is also a personal account
 * (e-mail + password) that lets the registrant follow their registration.
 *
 * - The password is chosen in the registration form and stored with
 *   password_hash() in inscriptions.password_hash.
 * - After a successful registration the participant is logged in
 *   automatically; afterwards they log in from connexion.php.
 * - Kept separate from the organizer session ($_SESSION['organizer']):
 *   own session keys, same protections (ID regeneration, idle timeout,
 *   User-Agent binding, shared failed-attempt throttling).
 */
declare(strict_types=1);

const PARTICIPANT_MIN_PASSWORD = 8;

/** Server-side password rules for a new participant account. */
function validate_new_password(string $password, string $confirm): ?string
{
    if ($password === '') {
        return 'Please choose a password for your account.';
    }
    if (mb_strlen($password) < PARTICIPANT_MIN_PASSWORD) {
        return 'The password must contain at least ' . PARTICIPANT_MIN_PASSWORD . ' characters.';
    }
    if (strlen($password) > 72 || str_contains($password, "\0")) {
        return 'The password must not exceed 72 characters.';
    }
    if (!preg_match('/\p{L}/u', $password) || !preg_match('/\d/', $password)) {
        return 'The password must contain at least one letter and one digit.';
    }
    if (!hash_equals($password, $confirm)) {
        return 'The two passwords do not match.';
    }
    return null;
}

/** Open an authenticated participant session for a registration. */
function participant_start_session(int $registrationId): void
{
    session_regenerate_id(true);
    unset($_SESSION['_login_failures'], $_SESSION['_login_locked_until'], $_SESSION['_csrf_token']);
    $_SESSION['participant'] = ['id' => $registrationId];
    $_SESSION['_p_fingerprint'] = client_fingerprint();
    $_SESSION['_p_last_activity'] = time();
    unset($GLOBALS['_current_participant']);
}

/**
 * Attempt a participant login.
 * @return bool true on success
 */
function participant_login(string $email, string $password): bool
{
    if (login_lockout_remaining() > 0) {
        return false;
    }

    $email = mb_strtolower(trim($email));
    $stmt = db()->prepare('SELECT id, password_hash FROM inscriptions WHERE email = ? AND password_hash IS NOT NULL');
    $stmt->execute([$email]);
    $row = $stmt->fetch();

    // Always run password_verify, so response time does not reveal whether the e-mail exists.
    $hash = $row !== false ? $row['password_hash'] : password_hash(bin2hex(random_bytes(16)), PASSWORD_DEFAULT);
    $valid = !str_contains($password, "\0") && password_verify($password, $hash) && $row !== false;

    if (!$valid) {
        $failures = (int) ($_SESSION['_login_failures'] ?? 0) + 1;
        $_SESSION['_login_failures'] = $failures;
        if ($failures >= LOGIN_MAX_FAILURES) {
            $_SESSION['_login_locked_until'] = time() + LOGIN_LOCKOUT_SECONDS;
            $_SESSION['_login_failures'] = 0;
        }
        usleep(400000);
        return false;
    }

    if (password_needs_rehash($row['password_hash'], PASSWORD_DEFAULT)) {
        db()->prepare('UPDATE inscriptions SET password_hash = ? WHERE id = ?')
            ->execute([password_hash($password, PASSWORD_DEFAULT), $row['id']]);
    }

    participant_start_session((int) $row['id']);
    return true;
}

/**
 * The logged-in participant's registration (with its sessions), or null.
 * Loaded from the database on each request, so changes made by the
 * organizers (status, deletion) are visible immediately.
 */
function current_participant(): ?array
{
    if (array_key_exists('_current_participant', $GLOBALS)) {
        return $GLOBALS['_current_participant'];
    }
    $GLOBALS['_current_participant'] = null;

    $id = (int) ($_SESSION['participant']['id'] ?? 0);
    if ($id <= 0) {
        return null;
    }
    $idle = (int) config('session.idle_timeout', 1800);
    $last = (int) ($_SESSION['_p_last_activity'] ?? 0);
    $fingerprintOk = hash_equals((string) ($_SESSION['_p_fingerprint'] ?? ''), client_fingerprint());

    $reg = ($fingerprintOk && time() - $last <= $idle) ? get_registration($id) : null;
    if ($reg === null) {
        // Expired session, or the registration was deleted by the organizers.
        participant_logout();
        return null;
    }
    $_SESSION['_p_last_activity'] = time();
    return $GLOBALS['_current_participant'] = $reg;
}

/** Guard for participant-only pages. */
function require_participant(): array
{
    $me = current_participant();
    if ($me === null) {
        header('Cache-Control: no-store');
        redirect('connexion.php');
    }
    header('Cache-Control: no-store, private');
    return $me;
}

/** Log the participant out (an organizer session in the same browser is kept). */
function participant_logout(): void
{
    unset($_SESSION['participant'], $_SESSION['_p_fingerprint'], $_SESSION['_p_last_activity'],
          $_SESSION['registration_done'], $_SESSION['_csrf_token']);
    if (session_status() === PHP_SESSION_ACTIVE) {
        session_regenerate_id(true);
    }
    $GLOBALS['_current_participant'] = null;
}

/** Where a "register" call-to-action should point for the current visitor. */
function register_cta(string $defaultLabel = 'Register now'): array
{
    return current_participant() !== null
        ? [url('compte.php'), 'My registration']
        : [url('inscription.php'), $defaultLabel];
}
