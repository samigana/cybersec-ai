<?php
/**
 * Read-only queries used by the public pages.
 */
declare(strict_types=1);

/** Organizing team members shown on the site (§3.1). */
function get_team(): array
{
    return db()->query(
        'SELECT id, nom, prenom, fonction, etablissement, photo
           FROM organisateurs
          WHERE afficher_sur_site = 1
          ORDER BY ordre_affichage, nom, prenom'
    )->fetchAll();
}

/** All speakers (§3.3). */
function get_speakers(): array
{
    return db()->query(
        'SELECT id, nom, prenom, photo, biographie, sujet_intervention
           FROM intervenants
          ORDER BY nom, prenom'
    )->fetchAll();
}

/**
 * Program sessions ordered by day and time, with the speaker's name (§3.2).
 * @return array<string, array<int, array>> sessions grouped by date (Y-m-d)
 */
function get_sessions_by_day(): array
{
    $rows = db()->query(
        'SELECT p.id, p.date_session, p.heure_debut, p.heure_fin, p.titre, p.salle,
                p.intervenant_id, i.prenom AS intervenant_prenom, i.nom AS intervenant_nom
           FROM programme p
           LEFT JOIN intervenants i ON i.id = p.intervenant_id
          ORDER BY p.date_session, p.heure_debut, p.salle, p.id'
    )->fetchAll();

    $days = [];
    foreach ($rows as $row) {
        $days[$row['date_session']][] = $row;
    }
    return $days;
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
