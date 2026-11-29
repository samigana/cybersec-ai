<?php
/**
 * Shared helpers: URLs, redirects, flash messages, conference data, formatting.
 */
declare(strict_types=1);

/** Absolute URL path inside the project, e.g. url('programme.php'). */
function url(string $path = ''): string
{
    return rtrim((string) config('app.base_url', ''), '/') . '/' . ltrim($path, '/');
}

/** URL of a static asset with a cache-busting version based on mtime. */
function asset(string $path): string
{
    $file = APP_ROOT . '/assets/' . ltrim($path, '/');
    $version = is_file($file) ? (string) filemtime($file) : '0';
    return url('assets/' . ltrim($path, '/')) . '?v=' . $version;
}

function redirect(string $path): void
{
    header('Location: ' . url($path), true, 303);
    exit;
}

function is_post(): bool
{
    return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
}

/* -------------------------------------------------------- Flash messages */

function flash(string $type, string $message): void
{
    $_SESSION['_flash'][] = ['type' => $type, 'message' => $message];
}

/** @return array<int, array{type:string, message:string}> */
function take_flashes(): array
{
    $messages = $_SESSION['_flash'] ?? [];
    unset($_SESSION['_flash']);
    return $messages;
}

/* ------------------------------------------------------ Conference data */

/** The single conference_info row (cached per request). */
function conference_info(bool $refresh = false): array
{
    static $info = null;
    if ($info === null || $refresh) {
        $row = db()->query('SELECT * FROM conference_info WHERE id = 1')->fetch();
        if (!$row) {
            throw new RuntimeException('conference_info row is missing: run database/schema.sql.');
        }
        $info = $row;
    }
    return $info;
}

/** Split a multi-line text field into a list of non-empty trimmed lines. */
function lines(string $text): array
{
    $items = preg_split('/\R/u', $text) ?: [];
    return array_values(array_filter(array_map('trim', $items), static fn ($l) => $l !== ''));
}

/* ------------------------------------------------------------ Formatting */

function format_date(?string $value, string $format = 'l j F Y'): string
{
    if ($value === null || $value === '') {
        return '';
    }
    $dt = date_create($value);
    return $dt ? $dt->format($format) : '';
}

/** Human readable conference date range, or "Dates to be announced". */
function conference_dates_label(array $conf): string
{
    if (empty($conf['date_debut'])) {
        return 'Dates to be announced';
    }
    $start = date_create($conf['date_debut']);
    $end   = !empty($conf['date_fin']) ? date_create($conf['date_fin']) : null;
    if (!$end || $start->format('Y-m-d') === $end->format('Y-m-d')) {
        return $start->format('j F Y');
    }
    if ($start->format('Y-m') === $end->format('Y-m')) {
        return $start->format('j') . '–' . $end->format('j F Y');
    }
    if ($start->format('Y') === $end->format('Y')) {
        return $start->format('j F') . ' – ' . $end->format('j F Y');
    }
    return $start->format('j F Y') . ' – ' . $end->format('j F Y');
}
