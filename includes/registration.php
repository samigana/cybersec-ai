<?php
/**
 * Registration persistence and capacity-safe transactions.
 */
declare(strict_types=1);

final class DuplicateRegistrationException extends RuntimeException
{
}

final class InvalidSessionsException extends RuntimeException
{
}

/**
 * Run $fn inside a transaction that holds the capacity lock (the single
 * conference_info row, SELECT ... FOR UPDATE). All operations that change
 * the number of occupied places go through this function, so they are
 * serialized: two simultaneous requests can never both take the last place.
 *
 * READ COMMITTED makes every count inside the transaction see the latest
 * committed data once the lock is obtained.
 *
 * @template T
 * @param callable(PDO, array): T $fn receives the PDO and the locked capacity status
 * @return T
 */
function with_capacity_lock(callable $fn)
{
    $pdo = db();
    $pdo->exec('SET TRANSACTION ISOLATION LEVEL READ COMMITTED');
    $pdo->beginTransaction();
    try {
        $capacity = capacity_status(true);
        $result = $fn($pdo, $capacity);
        $pdo->commit();
        return $result;
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }
}

/**
 * Automatic waiting-list promotion (bonus §3.11).
 *
 * MUST be called inside with_capacity_lock(): the capacity row is locked,
 * so the number of free places computed here cannot change concurrently,
 * and exactly one waiting-list registration is promoted per free place
 * (never more). Registrations are promoted in arrival order
 * (date_inscription, then id) and become "pending" (en_attente), which
 * takes a place.
 *
 * @return int[] IDs of the promoted registrations, in promotion order
 */
function promote_waitlist(PDO $pdo): array
{
    if (!$pdo->inTransaction()) {
        throw new LogicException('promote_waitlist() must run inside with_capacity_lock().');
    }
    $free = capacity_status()['remaining'];
    if ($free < 1) {
        return [];
    }

    $stmt = $pdo->prepare(
        "SELECT id FROM inscriptions
          WHERE statut = 'liste_attente'
          ORDER BY date_inscription, id
          LIMIT ?
          FOR UPDATE"
    );
    $stmt->bindValue(1, $free, PDO::PARAM_INT);
    $stmt->execute();
    $ids = array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));

    $promote = $pdo->prepare(
        "UPDATE inscriptions SET statut = 'en_attente', date_promotion = NOW()
          WHERE id = ? AND statut = 'liste_attente'"
    );
    foreach ($ids as $id) {
        $promote->execute([$id]);
    }
    return $ids;
}

/**
 * Create a registration.
 * The status is decided under the capacity lock:
 *   - a place is available  -> 'en_attente' (pending, takes a place)
 *   - the conference is full -> 'liste_attente' (waiting list, bonus §3.11)
 *
 * @param array{nom:string, prenom:string, email:string, telephone:string,
 *              organisation:string, categorie:string, certificat_path:?string,
 *              sessions:int[], password_hash?:?string} $data validated data
 * @return array{id:int, statut:string}
 */
function create_registration(array $data): array
{
    return with_capacity_lock(static function (PDO $pdo, array $capacity) use ($data): array {
        $stmt = $pdo->prepare('SELECT 1 FROM inscriptions WHERE email = ?');
        $stmt->execute([$data['email']]);
        if ($stmt->fetchColumn()) {
            throw new DuplicateRegistrationException();
        }

        // Sessions must still exist (they may have been deleted meanwhile).
        $sessions = $data['sessions'];
        if ($sessions) {
            $in = implode(',', array_fill(0, count($sessions), '?'));
            $check = $pdo->prepare("SELECT COUNT(*) FROM programme WHERE id IN ($in)");
            $check->execute($sessions);
            if ((int) $check->fetchColumn() !== count($sessions)) {
                throw new InvalidSessionsException();
            }
        }

        // Fairness: people already waiting get any free place before a newcomer.
        if ($capacity['remaining'] > 0 && $capacity['waitlist'] > 0) {
            promote_waitlist($pdo);
            $capacity = capacity_status();
        }
        $statut = $capacity['remaining'] > 0 ? 'en_attente' : 'liste_attente';

        try {
            $pdo->prepare(
                'INSERT INTO inscriptions
                    (nom, prenom, email, telephone, organisation, categorie, certificat_path, statut, conditions_acceptees, password_hash)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, 1, ?)'
            )->execute([
                $data['nom'], $data['prenom'], $data['email'], $data['telephone'],
                $data['organisation'], $data['categorie'], $data['certificat_path'], $statut,
                $data['password_hash'] ?? null,
            ]);
        } catch (PDOException $e) {
            if (($e->errorInfo[1] ?? 0) === 1062) { // duplicate key (unique e-mail)
                throw new DuplicateRegistrationException();
            }
            throw $e;
        }
        $id = (int) $pdo->lastInsertId();

        $link = $pdo->prepare('INSERT INTO inscription_sessions (inscription_id, session_id) VALUES (?, ?)');
        foreach ($sessions as $sessionId) {
            $link->execute([$id, $sessionId]);
        }

        return ['id' => $id, 'statut' => $statut];
    });
}

/** 1-based position of a registration on the waiting list, or null. */
function waitlist_position(int $id): ?int
{
    $stmt = db()->prepare(
        "SELECT COUNT(*) + 1
           FROM inscriptions w
           JOIN inscriptions me ON me.id = ?
          WHERE me.statut = 'liste_attente'
            AND w.statut = 'liste_attente'
            AND (w.date_inscription < me.date_inscription
                 OR (w.date_inscription = me.date_inscription AND w.id < me.id))"
    );
    $stmt->execute([$id]);
    $position = (int) $stmt->fetchColumn();

    $isWaiting = db()->prepare("SELECT statut = 'liste_attente' FROM inscriptions WHERE id = ?");
    $isWaiting->execute([$id]);
    return (int) $isWaiting->fetchColumn() === 1 ? $position : null;
}

/** Registration with its selected sessions (for confirmation / management). */
function get_registration(int $id): ?array
{
    $stmt = db()->prepare('SELECT * FROM inscriptions WHERE id = ?');
    $stmt->execute([$id]);
    $reg = $stmt->fetch();
    if (!$reg) {
        return null;
    }
    // Never pass the password hash around: only whether an account exists.
    $reg['has_account'] = !empty($reg['password_hash']);
    unset($reg['password_hash']);
    $s = db()->prepare(
        'SELECT p.id, p.jour, p.date_session, p.heure_debut, p.heure_fin, p.titre, p.salle
           FROM inscription_sessions l
           JOIN programme p ON p.id = l.session_id
          WHERE l.inscription_id = ?
          ORDER BY p.jour, p.heure_debut'
    );
    $s->execute([$id]);
    $reg['sessions'] = $s->fetchAll();
    return $reg;
}

/** Human-readable labels. */
function status_label(string $statut): string
{
    return [
        'en_attente'    => 'Pending',
        'confirmee'     => 'Confirmed',
        'refusee'       => 'Rejected',
        'liste_attente' => 'Waiting list',
        'desistee'      => 'Withdrawn',
    ][$statut] ?? $statut;
}

function category_label(string $categorie): string
{
    return [
        'etudiant'      => 'Student',
        'professionnel' => 'Professional',
        'academique'    => 'Academic',
    ][$categorie] ?? $categorie;
}
