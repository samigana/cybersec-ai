<?php
/**
 * Helpers for the organizer area: form fields, photo uploads, status changes.
 * Loaded only by admin pages (after bootstrap.php).
 */
declare(strict_types=1);

/* ------------------------------------------------------------ Form fields */

/**
 * Render a labelled form field.
 * @param string $type text|email|tel|number|date|time|datetime-local|textarea|select|file
 * @param array  $opt  keys: value, error, required, hint, attrs (string), options (value=>label), rows
 */
function admin_field(string $type, string $name, string $label, array $opt = []): string
{
    $id       = 'f-' . preg_replace('/[^a-z0-9_-]/i', '-', $name);
    $value    = (string) ($opt['value'] ?? '');
    $error    = (string) ($opt['error'] ?? '');
    $required = !empty($opt['required']);
    $attrs    = (string) ($opt['attrs'] ?? '');
    $describ  = [];
    if (!empty($opt['hint'])) {
        $describ[] = "$id-hint";
    }
    $describ[] = "$id-error";

    $common = sprintf(
        'id="%s" name="%s"%s aria-describedby="%s"%s%s',
        e($id), e($name), $required ? ' required' : '', e(implode(' ', $describ)),
        $error !== '' ? ' class="is-invalid" aria-invalid="true"' : '', $attrs !== '' ? ' ' . $attrs : ''
    );

    if ($type === 'textarea') {
        $control = sprintf('<textarea %s rows="%d">%s</textarea>', $common, (int) ($opt['rows'] ?? 4), e($value));
    } elseif ($type === 'select') {
        $control = "<select $common>";
        foreach ((array) ($opt['options'] ?? []) as $v => $l) {
            $control .= sprintf('<option value="%s"%s>%s</option>', e((string) $v), (string) $v === $value ? ' selected' : '', e($l));
        }
        $control .= '</select>';
    } elseif ($type === 'file') {
        $control = "<input type=\"file\" $common>";
    } else {
        $control = sprintf('<input type="%s" %s value="%s">', e($type), $common, e($value));
    }

    return sprintf(
        '<div class="field%s"><label for="%s">%s%s</label>%s%s<p class="field-error" id="%s-error">%s</p></div>',
        $error !== '' ? ' has-error' : '',
        e($id), e($label), $required ? ' <span class="req" aria-hidden="true">*</span>' : '',
        $control,
        !empty($opt['hint']) ? '<p class="field-hint" id="' . e($id) . '-hint">' . e($opt['hint']) . '</p>' : '',
        e($id), e($error)
    );
}

/** Hidden inputs + button for a small POST action form (status change, delete...). */
function admin_action_form(string $action, array $fields, string $buttonLabel, string $buttonClass = 'btn-sm', ?string $confirm = null): string
{
    $html = '<form method="post" action="' . e(url($action)) . '" class="inline-form"'
        . ($confirm !== null ? ' data-confirm="' . e($confirm) . '"' : '') . '>' . csrf_field();
    foreach ($fields as $k => $v) {
        $html .= '<input type="hidden" name="' . e($k) . '" value="' . e((string) $v) . '">';
    }
    return $html . '<button type="submit" class="btn ' . e($buttonClass) . '">' . e($buttonLabel) . '</button></form>';
}

/** Positive integer from GET/POST, or null. */
function input_id(string $key, string $source = 'GET'): ?int
{
    $raw = $source === 'POST' ? ($_POST[$key] ?? null) : ($_GET[$key] ?? null);
    if (!is_string($raw) || !ctype_digit($raw) || (int) $raw < 1) {
        return null;
    }
    return (int) $raw;
}

/** POST guard for every organizer action: authenticated + valid CSRF token. */
function admin_require_post(): void
{
    if (!is_post()) {
        http_response_code(405);
        exit('Method not allowed.');
    }
    csrf_verify();
}

/* ------------------------------------------------------------ Photos */

/**
 * Validate an optional photo upload (team member / speaker).
 * @return array|null inspected upload, or null when no file was sent
 */
function admin_inspect_photo(string $field, array &$errors): ?array
{
    if (!upload_was_sent($field)) {
        return null;
    }
    try {
        return upload_inspect($field, UPLOAD_TYPES_PHOTO, (int) config('uploads.max_photo_bytes', 2 * 1024 * 1024));
    } catch (UploadException $ex) {
        $errors[$field] = $ex->getMessage();
        return null;
    }
}

/* ------------------------------------------------------------ Validation */

/** Validate a free-text field with length limits; stores error in $errors[$key]. */
function admin_text(string $key, string $label, int $min, int $max, array &$errors, bool $multiline = false, bool $required = true): string
{
    $value = clean_text(post_string($key), $multiline);
    if ($value === '' && !$required) {
        return '';
    }
    if ($e = length_error($value, $label, $min, $max)) {
        $errors[$key] = $e;
    }
    return $value;
}

/** Parse "Y-m-d\TH:i" (datetime-local) into "Y-m-d H:i:s", or null. */
function parse_datetime_local(string $value): ?string
{
    $dt = DateTime::createFromFormat('!Y-m-d\TH:i', $value) ?: DateTime::createFromFormat('!Y-m-d\TH:i:s', $value);
    $errorsInfo = DateTime::getLastErrors();
    if (!$dt || ($errorsInfo && ($errorsInfo['warning_count'] || $errorsInfo['error_count']))) {
        return null;
    }
    return $dt->format('Y-m-d H:i:s');
}

function parse_date(string $value): ?string
{
    $dt = DateTime::createFromFormat('!Y-m-d', $value);
    $errorsInfo = DateTime::getLastErrors();
    if (!$dt || ($errorsInfo && ($errorsInfo['warning_count'] || $errorsInfo['error_count']))) {
        return null;
    }
    return $dt->format('Y-m-d');
}

function parse_time(string $value): ?string
{
    if (!preg_match('/^([01]\d|2[0-3]):([0-5]\d)(:[0-5]\d)?$/', $value)) {
        return null;
    }
    return substr($value, 0, 5) . ':00';
}

/* ------------------------------------------------- Registration filters */

const REGISTRATION_STATUSES = [
    'en_attente'    => 'Pending',
    'confirmee'     => 'Confirmed',
    'refusee'       => 'Rejected',
    'liste_attente' => 'Waiting list',
    'desistee'      => 'Withdrawn',
];
const REGISTRATION_CATEGORIES = [
    'etudiant'      => 'Student',
    'professionnel' => 'Professional',
    'academique'    => 'Academic',
];

/**
 * Search / filter criteria for the registrations list and the CSV export,
 * read from GET and turned into a parameterized WHERE clause (alias "i").
 * Unknown values are ignored.
 *
 * @return array{q:string, statut:string, categorie:string, session:?int,
 *               where:string[], params:array, sql:string}
 */
function registration_filters(): array
{
    $q = mb_substr(clean_text(is_string($_GET['q'] ?? null) ? $_GET['q'] : ''), 0, 100);
    $statut = is_string($_GET['statut'] ?? null) && isset(REGISTRATION_STATUSES[$_GET['statut']]) ? $_GET['statut'] : '';
    $categorie = is_string($_GET['categorie'] ?? null) && isset(REGISTRATION_CATEGORIES[$_GET['categorie']]) ? $_GET['categorie'] : '';
    $sessionId = input_id('session');

    $where = [];
    $params = [];
    if ($q !== '') {
        $like = '%' . addcslashes($q, '%_\\') . '%';
        $clause = "i.nom LIKE ? OR i.prenom LIKE ? OR i.email LIKE ? OR i.organisation LIKE ? OR i.telephone LIKE ?
                   OR CONCAT(i.prenom, ' ', i.nom) LIKE ? OR CONCAT(i.nom, ' ', i.prenom) LIKE ?";
        array_push($params, $like, $like, $like, $like, $like, $like, $like);
        if (ctype_digit(ltrim($q, '#'))) { // search by reference number
            $clause .= ' OR i.id = ?';
            $params[] = (int) ltrim($q, '#');
        }
        $where[] = "($clause)";
    }
    if ($statut !== '') {
        $where[] = 'i.statut = ?';
        $params[] = $statut;
    }
    if ($categorie !== '') {
        $where[] = 'i.categorie = ?';
        $params[] = $categorie;
    }
    if ($sessionId !== null) {
        $where[] = 'EXISTS (SELECT 1 FROM inscription_sessions l WHERE l.inscription_id = i.id AND l.session_id = ?)';
        $params[] = $sessionId;
    }

    return [
        'q' => $q, 'statut' => $statut, 'categorie' => $categorie, 'session' => $sessionId,
        'where' => $where, 'params' => $params, 'sql' => $where ? 'WHERE ' . implode(' AND ', $where) : '',
    ];
}

/** Waiting-list positions keyed by registration ID (arrival order). */
function waitlist_positions(): array
{
    $positions = [];
    $n = 0;
    foreach (db()->query("SELECT id FROM inscriptions WHERE statut = 'liste_attente' ORDER BY date_inscription, id")->fetchAll(PDO::FETCH_COLUMN) as $id) {
        $positions[(int) $id] = ++$n;
    }
    return $positions;
}

/* ------------------------------------------------------------ Statistics */

/** Registration counts by status, calculated from the database. */
function registration_stats(): array
{
    $row = db()->query(
        "SELECT COUNT(*) AS total,
                COALESCE(SUM(statut = 'en_attente'), 0)    AS en_attente,
                COALESCE(SUM(statut = 'confirmee'), 0)     AS confirmee,
                COALESCE(SUM(statut = 'refusee'), 0)       AS refusee,
                COALESCE(SUM(statut = 'liste_attente'), 0) AS liste_attente,
                COALESCE(SUM(statut = 'desistee'), 0)      AS desistee
           FROM inscriptions"
    )->fetch();
    return array_map('intval', $row);
}

/* ------------------------------------------------------- Status changes */

final class CapacityFullException extends RuntimeException
{
}

/**
 * Change the status of a registration under the capacity lock.
 * Moving a registration to a status that takes a place (pending/confirmed)
 * from one that does not is refused when no place is available.
 *
 * @return array{old:string, new:string, promoted:int[]}
 */
function change_registration_status(int $id, string $newStatus): array
{
    $allowed = ['en_attente', 'confirmee', 'refusee', 'desistee'];
    if (!in_array($newStatus, $allowed, true)) {
        throw new InvalidArgumentException('Invalid status.');
    }

    return with_capacity_lock(static function (PDO $pdo, array $capacity) use ($id, $newStatus): array {
        $stmt = $pdo->prepare('SELECT statut FROM inscriptions WHERE id = ? FOR UPDATE');
        $stmt->execute([$id]);
        $old = $stmt->fetchColumn();
        if ($old === false) {
            throw new RuntimeException('Registration not found.');
        }
        if ($old === $newStatus) {
            return ['old' => $old, 'new' => $newStatus, 'promoted' => []];
        }

        $takesPlace = in_array($newStatus, STATUSES_TAKING_PLACE, true);
        $tookPlace  = in_array($old, STATUSES_TAKING_PLACE, true);
        if ($takesPlace && !$tookPlace && $capacity['remaining'] < 1) {
            throw new CapacityFullException();
        }

        $pdo->prepare('UPDATE inscriptions SET statut = ? WHERE id = ?')->execute([$newStatus, $id]);

        // A place was freed: let the waiting list use it (bonus feature).
        $promoted = [];
        if ($tookPlace && !$takesPlace) {
            $promoted = promote_waitlist($pdo);
        }
        return ['old' => $old, 'new' => $newStatus, 'promoted' => $promoted];
    });
}

/** Delete a registration (and its certificate file). Frees its place if it had one. */
function delete_registration(int $id): array
{
    $result = with_capacity_lock(static function (PDO $pdo) use ($id): array {
        $stmt = $pdo->prepare('SELECT statut, certificat_path FROM inscriptions WHERE id = ? FOR UPDATE');
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        if (!$row) {
            throw new RuntimeException('Registration not found.');
        }
        $pdo->prepare('DELETE FROM inscriptions WHERE id = ?')->execute([$id]);

        $promoted = [];
        if (in_array($row['statut'], STATUSES_TAKING_PLACE, true)) {
            $promoted = promote_waitlist($pdo);
        }
        return ['certificat_path' => $row['certificat_path'], 'promoted' => $promoted];
    });
    upload_delete($result['certificat_path']); // after commit
    return $result;
}
