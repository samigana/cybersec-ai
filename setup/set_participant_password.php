<?php
/**
 * Set (or reset) the account password of an existing registration, so the
 * registrant can log in on connexion.php. Needed for registrations made
 * before participant accounts existed, or when a participant forgot their
 * password and asked the organizers.
 *
 * Command line only (blocked from the web by setup/.htaccess and by the
 * PHP_SAPI check below). Only the password_hash() value is stored.
 *
 * Usage (from the project folder):
 *   C:\xampp\php\php.exe setup\set_participant_password.php
 *
 * Input may also be piped (one value per line: registration e-mail,
 * password, password confirmation).
 */
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('Forbidden');
}

require dirname(__DIR__) . '/includes/bootstrap.php';

$interactive = function_exists('stream_isatty') && stream_isatty(STDIN);

function out(string $text): void
{
    fwrite(STDOUT, $text);
}

function fail(string $text): void
{
    fwrite(STDERR, "Error: $text\n");
    exit(1);
}

function ask(string $label): string
{
    out($label);
    $line = fgets(STDIN);
    if ($line === false) {
        fail('unexpected end of input.');
    }
    return trim($line);
}

/** Read a password without echoing it when running in an interactive console. */
function ask_secret(string $label, bool $interactive): string
{
    if (!$interactive) {
        return ask($label);
    }
    if (DIRECTORY_SEPARATOR === '\\') {
        out($label);
        $cmd = 'powershell -NoProfile -Command "$s = Read-Host -AsSecureString; '
             . '$b = [Runtime.InteropServices.Marshal]::SecureStringToBSTR($s); '
             . '[Runtime.InteropServices.Marshal]::PtrToStringBSTR($b)"';
        $value = shell_exec($cmd);
        if ($value === null || $value === false) {
            fail('could not read the password securely.');
        }
        return rtrim($value, "\r\n");
    }
    out($label);
    shell_exec('stty -echo');
    $line = fgets(STDIN);
    shell_exec('stty echo');
    out("\n");
    return trim((string) $line);
}

out("CYBERSEC AI — participant account password\n");
out("--------------------------------------------\n");

$email = mb_strtolower(ask('Registration e-mail: '));
$stmt = db()->prepare('SELECT id, prenom, nom FROM inscriptions WHERE email = ?');
$stmt->execute([$email]);
$reg = $stmt->fetch();
if ($reg === false) {
    fail('no registration found for this e-mail address.');
}
out('Registration #' . $reg['id'] . ' — ' . $reg['prenom'] . ' ' . $reg['nom'] . "\n");

$password = ask_secret('New password (min. ' . PARTICIPANT_MIN_PASSWORD . ' characters, letters and digits): ', $interactive);
$confirm  = ask_secret('Confirm password: ', $interactive);
if ($error = validate_new_password($password, $confirm)) {
    fail($error);
}

db()->prepare('UPDATE inscriptions SET password_hash = ? WHERE id = ?')
    ->execute([password_hash($password, PASSWORD_DEFAULT), $reg['id']]);
unset($password, $confirm);
out("Password set. The participant can now log in on connexion.php with $email.\n");
