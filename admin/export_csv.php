<?php
/**
 * Export the list of registrants in CSV format (bonus §3.11).
 *
 * - Organizers only (require_organizer()).
 * - Uses the same search / filters as the registrations list.
 * - UTF-8 with BOM (accents display correctly in Excel), RFC 4180 quoting
 *   via fputcsv (commas, quotes and line breaks are handled).
 * - Cells starting with = + - @ or a control character are prefixed with
 *   an apostrophe, so a spreadsheet never runs them as formulas (CSV injection).
 */
declare(strict_types=1);
require dirname(__DIR__) . '/includes/bootstrap.php';
require APP_ROOT . '/includes/admin.php';
$me = require_organizer();

$filters = registration_filters();

$stmt = db()->prepare(
    "SELECT i.id, i.nom, i.prenom, i.email, i.telephone, i.organisation, i.categorie, i.statut,
            i.certificat_path IS NOT NULL AS has_certificate, i.date_inscription, i.date_promotion
       FROM inscriptions i
       {$filters['sql']}
      ORDER BY i.date_inscription, i.id"
);
$stmt->execute($filters['params']);
$rows = $stmt->fetchAll();

// Sessions of every exported registration, in program order.
$sessionsByReg = [];
$confInfo = conference_info();
if ($rows) {
    $ids = array_column($rows, 'id');
    $in = implode(',', array_fill(0, count($ids), '?'));
    $s = db()->prepare(
        "SELECT l.inscription_id, p.jour, p.heure_debut, p.titre
           FROM inscription_sessions l JOIN programme p ON p.id = l.session_id
          WHERE l.inscription_id IN ($in)
          ORDER BY p.jour, p.heure_debut"
    );
    $s->execute($ids);
    foreach ($s->fetchAll() as $row) {
        $sessionsByReg[(int) $row['inscription_id']][] =
            day_short((int) $row['jour'], $confInfo) . ' ' . substr($row['heure_debut'], 0, 5) . ' ' . $row['titre'];
    }
}
$positions = waitlist_positions();

/** Neutralize spreadsheet formulas (CSV injection). */
function csv_cell($value): string
{
    $value = (string) $value;
    if ($value !== '' && preg_match('/^[=+\-@\t\r]/', $value)) {
        return "'" . $value;
    }
    return $value;
}

$filename = 'cybersec-ai-registrations-' . date('Y-m-d-His') . '.csv';
header('Content-Type: text/csv; charset=UTF-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Cache-Control: no-store, private');
header('X-Content-Type-Options: nosniff');

$out = fopen('php://output', 'w');
fwrite($out, "\xEF\xBB\xBF"); // UTF-8 BOM

fputcsv($out, [
    'Reference', 'Last name', 'First name', 'E-mail', 'Phone', 'Organization / institution',
    'Category', 'Status', 'Waiting-list position', 'Sessions', 'Enrollment certificate',
    'Registration date', 'Promoted from waiting list on',
], ',', '"', '');

foreach ($rows as $r) {
    $id = (int) $r['id'];
    fputcsv($out, array_map('csv_cell', [
        $id,
        $r['nom'],
        $r['prenom'],
        $r['email'],
        $r['telephone'],
        $r['organisation'],
        category_label($r['categorie']),
        status_label($r['statut']),
        $positions[$id] ?? '',
        implode(' | ', $sessionsByReg[$id] ?? []),
        $r['has_certificate'] ? 'Yes' : 'No',
        format_date($r['date_inscription'], 'Y-m-d H:i:s'),
        $r['date_promotion'] !== null ? format_date($r['date_promotion'], 'Y-m-d H:i:s') : '',
    ]), ',', '"', '');
}
fclose($out);
