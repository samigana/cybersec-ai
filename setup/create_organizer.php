<?php
/**
 * Create an organizer login account, or reset an organizer's password.
 *
 * Command line only (blocked from the web by setup/.htaccess and by the
 * PHP_SAPI check below). The password is never stored in plain text:
 * only its password_hash() value is saved.
 *
 * Usage (from the project folder):
 *   C:\xampp\php\php.exe setup\create_organizer.php
 *
 * When the email already exists, the script offers to reset its password.
 * Input may also be piped (one value per line: last name, first name,
 * email, password, password confirmation) for automated setups.
 */
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('Forbidden');
}

require dirname(__DIR__) . '/includes/bootstrap.php';

const MIN_PASSWORD_LENGTH = 10;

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

function validate_password(string $password, string $confirm): void
{
    if (mb_strlen($password) < MIN_PASSWORD_LENGTH) {
        fail('the password must contain at least ' . MIN_PASSWORD_LENGTH . ' characters.');
    }
    if (str_contains($password, "\0") || strlen($password) > 72) {
        fail('the password must not exceed 72 bytes (bcrypt limit) or contain NUL characters.');
    }
    if (!preg_match('/[A-Za-z]/', $password) || !preg_match('/\d/', $password)) {
        fail('the password must contain at least one letter and one digit.');
    }
    if (!hash_equals($password, $confirm)) {
        fail('the two passwords do not match.');
    }
}

out("CyberSec 2027 — organizer account setup\n");
out("----------------------------------------\n");

$nom    = ask('Last name: ');
$prenom = ask('First name: ');
$email  = mb_strtolower(ask('Email: '));

if ($nom === '' || $prenom === '' || mb_strlen($nom) > 100 || mb_strlen($prenom) > 100) {
    fail('last name and first name are required (max. 100 characters).');
}
if (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 190) {
    fail('invalid email address.');
}

$pdo = db();
$stmt = $pdo->prepare('SELECT id FROM organisateurs WHERE email = ?');
$stmt->execute([$email]);
$existingId = $stmt->fetchColumn();

if ($existingId !== false && $interactive) {
    $answer = strtolower(ask("An organizer with this email already exists. Reset the password? [y/N] "));
    if ($answer !== 'y' && $answer !== 'yes') {
        out("Cancelled. Nothing was changed.\n");
        exit(0);
    }
}

$password = ask_secret('Password (min. ' . MIN_PASSWORD_LENGTH . ' characters, letters and digits): ', $interactive);
$confirm  = ask_secret('Confirm password: ', $interactive);
validate_password($password, $confirm);

$hash = password_hash($password, PASSWORD_DEFAULT);
unset($password, $confirm);

if ($existingId !== false) {
    $pdo->prepare('UPDATE organisateurs SET password_hash = ? WHERE id = ?')->execute([$hash, $existingId]);
    out("Password updated for $email.\n");
} else {
    $pdo->prepare(
        'INSERT INTO organisateurs (nom, prenom, email, password_hash, afficher_sur_site) VALUES (?, ?, ?, ?, 0)'
    )->execute([$nom, $prenom, $email, $hash]);
    out("Organizer account created for $email.\n");
    out("It is hidden from the public team section until you add a role and enable it in the organizer area.\n");
}
