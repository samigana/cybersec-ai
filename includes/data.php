<?php
/**
 * Read-only queries used by the public pages.
 */
declare(strict_types=1);

/** Session formats (programme.type_session) and their labels. */
const SESSION_TYPES = [
    'keynote'  => 'Keynote',
    'talk'     => 'Talk',
    'workshop' => 'Workshop',
    'panel'    => 'Panel',
    'break'    => 'Break',
    'other'    => 'Session',
];

function session_type_label(string $type): string
{
    return SESSION_TYPES[$type] ?? 'Session';
}

/** Organizing team members shown on the site (§3.1). */
function get_team(): array
{
    return db()->query(
        'SELECT id, nom, prenom, fonction, etablissement, photo, est_demo
           FROM organisateurs
          WHERE afficher_sur_site = 1
          ORDER BY ordre_affichage, nom, prenom'
    )->fetchAll();
}

/** All speakers (§3.3), each with the list of their sessions. */
function get_speakers(): array
{
    $speakers = db()->query(
        'SELECT id, nom, prenom, fonction, etablissement, photo, biographie, sujet_intervention, est_demo
           FROM intervenants
          ORDER BY nom, prenom'
    )->fetchAll();

    $sessions = [];
    foreach (db()->query(
        'SELECT id, jour, heure_debut, heure_fin, titre, salle, type_session, intervenant_id
           FROM programme
          WHERE intervenant_id IS NOT NULL
          ORDER BY jour, heure_debut'
    )->fetchAll() as $s) {
        $sessions[(int) $s['intervenant_id']][] = $s;
    }
    foreach ($speakers as &$sp) {
        $sp['sessions'] = $sessions[(int) $sp['id']] ?? [];
    }
    unset($sp);
    return $speakers;
}

/** Speakers to feature on the home page (keynote speakers first). */
function get_featured_speakers(int $limit = 4): array
{
    $stmt = db()->prepare(
        "SELECT i.id, i.nom, i.prenom, i.fonction, i.etablissement, i.photo, i.sujet_intervention, i.est_demo,
                MAX(p.type_session = 'keynote') AS is_keynote
           FROM intervenants i
           LEFT JOIN programme p ON p.intervenant_id = i.id
          GROUP BY i.id
          ORDER BY is_keynote DESC, i.nom, i.prenom
          LIMIT ?"
    );
    $stmt->bindValue(1, $limit, PDO::PARAM_INT);
    $stmt->execute();
    return $stmt->fetchAll();
}

/**
 * Program sessions ordered by day and time, with the speaker (§3.2).
 * @param bool $selectableOnly exclude breaks (not selectable at registration)
 * @return array<int, array<int, array>> sessions grouped by day number
 */
function get_sessions_by_day(bool $selectableOnly = false): array
{
    $rows = db()->query(
        'SELECT p.id, p.jour, p.heure_debut, p.heure_fin, p.titre, p.type_session, p.description,
                p.salle, p.est_demo, p.intervenant_id,
                i.prenom AS intervenant_prenom, i.nom AS intervenant_nom,
                i.fonction AS intervenant_fonction, i.etablissement AS intervenant_etablissement,
                i.photo AS intervenant_photo
           FROM programme p
           LEFT JOIN intervenants i ON i.id = p.intervenant_id'
        . ($selectableOnly ? " WHERE p.type_session <> 'break'" : '') . '
          ORDER BY p.jour, p.heure_debut, p.salle, p.id'
    )->fetchAll();

    $days = [];
    foreach ($rows as $row) {
        $days[(int) $row['jour']][] = $row;
    }
    return $days;
}

/** Public counters used by the home page highlights. */
function public_counts(): array
{
    $row = db()->query(
        "SELECT (SELECT COUNT(*) FROM intervenants) AS speakers,
                (SELECT COUNT(*) FROM programme WHERE type_session <> 'break') AS sessions,
                (SELECT COUNT(*) FROM programme WHERE type_session = 'workshop') AS workshops,
                (SELECT COUNT(DISTINCT jour) FROM programme) AS days"
    )->fetch();
    return array_map('intval', $row);
}

/* -------------------------------------------------------- View helpers */

function person_name(?string $prenom, ?string $nom): string
{
    return trim(($prenom ?? '') . ' ' . ($nom ?? ''));
}

function initials(string $prenom, string $nom): string
{
    return mb_strtoupper(mb_substr($prenom, 0, 1) . mb_substr($nom, 0, 1));
}

/** "09:00 – 10:30" from TIME values. */
function time_range(string $start, ?string $end): string
{
    $label = substr($start, 0, 5);
    if ($end !== null && $end !== '') {
        $label .= ' – ' . substr($end, 0, 5);
    }
    return $label;
}

/** Role and institution on one line ("Professor · Example University"). */
function role_line(?string $fonction, ?string $etablissement): string
{
    return implode(' · ', array_filter([trim((string) $fonction), trim((string) $etablissement)], 'strlen'));
}

/** Public URL of an uploaded photo stored as a project-relative path, or null. */
function photo_url(?string $path): ?string
{
    if ($path === null || $path === '' || !preg_match('#^uploads/photos/[A-Za-z0-9._-]+$#', $path)) {
        return null;
    }
    return is_file(APP_ROOT . '/' . $path) ? url($path) : null;
}

/** True when a text still contains the seeded "[Placeholder]" marker. */
function is_placeholder(string $text): bool
{
    return str_contains($text, '[Placeholder]');
}

/** Avatar markup: uploaded photo, or a generated initials avatar. */
function avatar_html(?string $photoPath, string $prenom, string $nom, string $class, int $size = 120): string
{
    $photo = photo_url($photoPath);
    $name  = person_name($prenom, $nom);
    if ($photo !== null) {
        return sprintf('<img class="%s" src="%s" alt="Portrait of %s" loading="lazy" width="%d" height="%d">',
            e($class), e($photo), e($name), $size, $size);
    }
    // Deterministic colour variant so avatars are not all identical.
    $variant = (crc32($name) % 4) + 1;
    return sprintf('<span class="%s avatar-initials avatar-v%d" role="img" aria-label="%s">%s</span>',
        e($class), $variant, e($name), e(initials($prenom, $nom)));
}

/** True while sample (demonstration) speakers, team members or sessions exist. */
function demo_content_exists(): bool
{
    static $exists = null;
    if ($exists === null) {
        $exists = (bool) db()->query(
            'SELECT EXISTS(SELECT 1 FROM intervenants WHERE est_demo = 1)
                 OR EXISTS(SELECT 1 FROM programme WHERE est_demo = 1)
                 OR EXISTS(SELECT 1 FROM organisateurs WHERE est_demo = 1 AND afficher_sur_site = 1)'
        )->fetchColumn();
    }
    return $exists;
}

/** Conference title with its last word highlighted ("CYBERSEC <em>AI</em>"); escaped. */
function brand_html(string $title): string
{
    $title = trim($title);
    $pos = mb_strrpos($title, ' ');
    if ($pos === false) {
        return e($title);
    }
    return e(mb_substr($title, 0, $pos)) . ' <em>' . e(mb_substr($title, $pos + 1)) . '</em>';
}
