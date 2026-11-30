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

/** Label used everywhere an official detail is not known yet. */
const TBA = 'To be announced';

/** Venue name, or "Venue to be announced". */
function venue_label(array $conf): string
{
    $name = trim((string) ($conf['lieu_nom'] ?? ''));
    return $name !== '' ? $name : 'Venue ' . mb_strtolower(TBA);
}

function venue_is_known(array $conf): bool
{
    return trim((string) ($conf['lieu_nom'] ?? '')) !== '';
}

/**
 * Calendar date (Y-m-d) of a conference day number, derived from the
 * conference start date; null while the official dates are unknown.
 */
function day_date(int $jour, array $conf): ?string
{
    if (empty($conf['date_debut'])) {
        return null;
    }
    $start = date_create(substr((string) $conf['date_debut'], 0, 10));
    return $start ? $start->modify('+' . max(0, $jour - 1) . ' day')->format('Y-m-d') : null;
}

/** "Day 2 · Thursday 4 March 2027" or "Day 2 · Date to be announced". */
function day_label(int $jour, array $conf, string $format = 'l j F Y'): string
{
    $date = day_date($jour, $conf);
    return 'Day ' . $jour . ' · ' . ($date !== null ? format_date($date, $format) : 'Date ' . mb_strtolower(TBA));
}

/** Short version for compact lists: "Day 2 · Thu 4 Mar" or "Day 2". */
function day_short(int $jour, array $conf): string
{
    $date = day_date($jour, $conf);
    return 'Day ' . $jour . ($date !== null ? ' · ' . format_date($date, 'D j M') : '');
}

/**
 * Keep programme.date_session in sync with the day numbers and the
 * conference start date (NULL while the dates are unknown).
 */
function sync_session_dates(?PDO $pdo = null): void
{
    ($pdo ?? db())->exec(
        'UPDATE programme p
           JOIN conference_info c ON c.id = 1
            SET p.date_session = IF(c.date_debut IS NULL, NULL,
                                    DATE_ADD(DATE(c.date_debut), INTERVAL (p.jour - 1) DAY))'
    );
}

/** Official social links configured by the organizers: label => URL. */
function social_links(array $conf): array
{
    $links = [];
    foreach (SOCIAL_NETWORKS as $column => $label) {
        $value = trim((string) ($conf[$column] ?? ''));
        if ($value !== '' && preg_match('#^https://#i', $value)) {
            $links[$label] = $value;
        }
    }
    return $links;
}

const SOCIAL_NETWORKS = [
    'lien_linkedin'  => 'LinkedIn',
    'lien_x'         => 'X',
    'lien_youtube'   => 'YouTube',
    'lien_facebook'  => 'Facebook',
    'lien_instagram' => 'Instagram',
];

/** Human readable conference date range, or "Dates to be announced". */
function conference_dates_label(array $conf): string
{
    if (empty($conf['date_debut'])) {
        return 'Dates ' . mb_strtolower(TBA);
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
