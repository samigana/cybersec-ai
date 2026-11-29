<?php
/**
 * Conference capacity (§3.8).
 *
 * Remaining places = maximum capacity − (confirmed + pending registrations).
 * Rejected, waiting-list and withdrawn registrations do not take a place.
 */
declare(strict_types=1);

/** Statuses that occupy a place. */
const STATUSES_TAKING_PLACE = ['en_attente', 'confirmee'];

/**
 * @param bool $forUpdate lock the conference_info row (must be inside a
 *                        transaction) so concurrent capacity-sensitive
 *                        operations are serialized.
 * @return array{capacity:int, taken:int, remaining:int, waitlist:int, full:bool}
 */
function capacity_status(bool $forUpdate = false): array
{
    $pdo = db();
    $capacity = (int) $pdo->query(
        'SELECT capacite_max FROM conference_info WHERE id = 1' . ($forUpdate ? ' FOR UPDATE' : '')
    )->fetchColumn();

    $counts = $pdo->query(
        "SELECT
            COALESCE(SUM(statut IN ('en_attente','confirmee')), 0) AS taken,
            COALESCE(SUM(statut = 'liste_attente'), 0)            AS waitlist
           FROM inscriptions"
    )->fetch();

    $taken = (int) $counts['taken'];
    $remaining = max(0, $capacity - $taken);

    return [
        'capacity'  => $capacity,
        'taken'     => $taken,
        'remaining' => $remaining,
        'waitlist'  => (int) $counts['waitlist'],
        'full'      => $remaining === 0,
    ];
}
