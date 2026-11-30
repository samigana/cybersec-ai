<?php
/**
 * Registrations list (§3.10): search, filters, clear status display,
 * quick confirmation / rejection.
 */
declare(strict_types=1);
require dirname(__DIR__) . '/includes/bootstrap.php';
require APP_ROOT . '/includes/admin.php';
$me = require_organizer();

const PER_PAGE = 25;
$statuses   = REGISTRATION_STATUSES;
$categories = REGISTRATION_CATEGORIES;

// ---- Filters (GET), shared with the CSV export ---------------------------
$filters   = registration_filters();
$q         = $filters['q'];
$statut    = $filters['statut'];
$categorie = $filters['categorie'];
$sessionId = $filters['session'];
$where     = $filters['where'];
$params    = $filters['params'];
$whereSql  = $filters['sql'];
$page      = input_id('page') ?? 1;

$countStmt = db()->prepare("SELECT COUNT(*) FROM inscriptions i $whereSql");
$countStmt->execute($params);
$total = (int) $countStmt->fetchColumn();
$pages = max(1, (int) ceil($total / PER_PAGE));
$page  = min($page, $pages);
$offset = ($page - 1) * PER_PAGE;

$listStmt = db()->prepare(
    "SELECT i.id, i.nom, i.prenom, i.email, i.organisation, i.categorie, i.statut, i.date_inscription, i.date_promotion,
            i.certificat_path IS NOT NULL AS has_certificate,
            (SELECT COUNT(*) FROM inscription_sessions l WHERE l.inscription_id = i.id) AS sessions
       FROM inscriptions i
       $whereSql
      ORDER BY i.date_inscription DESC, i.id DESC
      LIMIT " . PER_PAGE . " OFFSET $offset"
);
$listStmt->execute($params);
$rows = $listStmt->fetchAll();

// Waiting-list positions (registration order).
$positions = waitlist_positions();

$sessionsList = db()->query("SELECT id, jour, heure_debut, titre FROM programme WHERE type_session <> 'break' ORDER BY jour, heure_debut")->fetchAll();
$confInfo = conference_info();
$sessionOptions = ['' => 'All sessions'];
foreach ($sessionsList as $s) {
    $sessionOptions[(string) $s['id']] = day_short((int) $s['jour'], $confInfo) . ' ' . substr($s['heure_debut'], 0, 5) . ' — ' . mb_strimwidth($s['titre'], 0, 50, '…');
}

$stats    = registration_stats();
$capacity = capacity_status();

// Current filters, to keep them in links and after actions.
$filterQuery = http_build_query(array_filter([
    'q' => $q, 'statut' => $statut, 'categorie' => $categorie, 'session' => $sessionId, 'page' => $page > 1 ? $page : null,
], static fn ($v) => $v !== null && $v !== ''));
$returnTo = 'admin/inscriptions.php' . ($filterQuery !== '' ? '?' . $filterQuery : '');
$pageUrl = static function (int $p) use ($q, $statut, $categorie, $sessionId): string {
    return url('admin/inscriptions.php?' . http_build_query(array_filter(
        ['q' => $q, 'statut' => $statut, 'categorie' => $categorie, 'session' => $sessionId, 'page' => $p],
        static fn ($v) => $v !== null && $v !== ''
    )));
};

$pageTitle = 'Registrations';
$activeNav = 'inscriptions';
require APP_ROOT . '/includes/admin_header.php';
?>
<nav class="status-tabs" aria-label="Filter by status">
    <a href="<?= e(url('admin/inscriptions.php')) ?>"<?= $statut === '' ? ' aria-current="page"' : '' ?>>All <span><?= $stats['total'] ?></span></a>
    <?php foreach ($statuses as $key => $label): ?>
        <a href="<?= e(url('admin/inscriptions.php?statut=' . $key)) ?>"<?= $statut === $key ? ' aria-current="page"' : '' ?>><?= e($label) ?> <span><?= $stats[$key] ?></span></a>
    <?php endforeach; ?>
    <span class="status-tabs-cap">Remaining places: <strong><?= $capacity['remaining'] ?></strong> / <?= $capacity['capacity'] ?></span>
</nav>

<section class="panel">
    <form method="get" action="<?= e(url('admin/inscriptions.php')) ?>" class="filters" role="search">
        <div class="field filter-search">
            <label for="f-q">Search</label>
            <input type="search" id="f-q" name="q" value="<?= e($q) ?>" maxlength="100" placeholder="Name, e-mail, organization, phone or #reference">
        </div>
        <div class="field">
            <label for="f-statut">Status</label>
            <select id="f-statut" name="statut">
                <option value="">All statuses</option>
                <?php foreach ($statuses as $key => $label): ?>
                    <option value="<?= e($key) ?>"<?= $statut === $key ? ' selected' : '' ?>><?= e($label) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="field">
            <label for="f-categorie">Category</label>
            <select id="f-categorie" name="categorie">
                <option value="">All categories</option>
                <?php foreach ($categories as $key => $label): ?>
                    <option value="<?= e($key) ?>"<?= $categorie === $key ? ' selected' : '' ?>><?= e($label) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="field">
            <label for="f-session">Session</label>
            <select id="f-session" name="session">
                <?php foreach ($sessionOptions as $value => $label): ?>
                    <option value="<?= e((string) $value) ?>"<?= (string) $sessionId === (string) $value ? ' selected' : '' ?>><?= e($label) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="filter-actions">
            <button type="submit" class="btn btn-primary btn-sm">Search</button>
            <?php if ($where): ?>
                <a class="btn btn-outline btn-sm" href="<?= e(url('admin/inscriptions.php')) ?>">Reset</a>
            <?php endif; ?>
        </div>
    </form>

    <div class="list-head">
        <p class="list-count"><strong><?= $total ?></strong> registration<?= $total === 1 ? '' : 's' ?><?= $where ? ' match the filters' : '' ?></p>
        <?php if (is_file(APP_ROOT . '/admin/export_csv.php')): ?>
            <a class="btn btn-outline btn-sm" href="<?= e(url('admin/export_csv.php' . ($filterQuery !== '' ? '?' . preg_replace('/(^|&)page=\d+/', '', $filterQuery) : ''))) ?>">Export CSV</a>
        <?php endif; ?>
    </div>

    <?php if (!$rows): ?>
        <p class="empty-state"><?= $where ? 'No registration matches these filters.' : 'No registrations yet.' ?></p>
    <?php else: ?>
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                <tr>
                    <th scope="col">Ref.</th>
                    <th scope="col">Participant</th>
                    <th scope="col">Organization</th>
                    <th scope="col">Category</th>
                    <th scope="col">Sessions</th>
                    <th scope="col">Registered</th>
                    <th scope="col">Status</th>
                    <th scope="col"><span class="visually-hidden">Actions</span></th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($rows as $r): $rid = (int) $r['id']; ?>
                    <tr>
                        <td class="cell-muted">#<?= $rid ?></td>
                        <td>
                            <a class="cell-strong" href="<?= e(url('admin/inscription.php?id=' . $rid)) ?>"><?= e(person_name($r['prenom'], $r['nom'])) ?></a>
                            <span class="cell-sub"><?= e($r['email']) ?></span>
                        </td>
                        <td><?= e($r['organisation']) ?></td>
                        <td>
                            <?= e(category_label($r['categorie'])) ?>
                            <?php if ($r['has_certificate']): ?><span class="tag" title="Enrollment certificate provided">Certificate</span><?php endif; ?>
                        </td>
                        <td><?= (int) $r['sessions'] ?></td>
                        <td><time datetime="<?= e(format_date($r['date_inscription'], 'c')) ?>"><?= e(format_date($r['date_inscription'], 'j M Y, H:i')) ?></time></td>
                        <td>
                            <span class="badge badge-<?= e($r['statut']) ?>"><?= e(status_label($r['statut'])) ?><?= isset($positions[$rid]) ? ' #' . $positions[$rid] : '' ?></span>
                            <?php if ($r['date_promotion'] !== null): ?><span class="tag" title="Promoted from the waiting list on <?= e(format_date($r['date_promotion'], 'j M Y, H:i')) ?>">Promoted</span><?php endif; ?>
                        </td>
                        <td class="cell-actions">
                            <?php
                            // "Confirm" is offered only when it can succeed: a registration that
                            // does not hold a place needs a free one.
                            $holdsPlace = in_array($r['statut'], STATUSES_TAKING_PLACE, true);
                            $canConfirm = $r['statut'] !== 'confirmee' && $r['statut'] !== 'desistee' && ($holdsPlace || $capacity['remaining'] > 0);
                            ?>
                            <?php if ($canConfirm): ?>
                                <?= admin_action_form('admin/inscription.php', ['action' => 'status', 'id' => $rid, 'statut' => 'confirmee', 'return' => $returnTo], 'Confirm', 'btn-sm btn-success') ?>
                            <?php endif; ?>
                            <?php if ($r['statut'] !== 'refusee' && $r['statut'] !== 'desistee'): ?>
                                <?= admin_action_form('admin/inscription.php', ['action' => 'status', 'id' => $rid, 'statut' => 'refusee', 'return' => $returnTo], 'Reject', 'btn-sm btn-outline-danger',
                                    'Reject the registration of ' . person_name($r['prenom'], $r['nom']) . '?') ?>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <?php if ($pages > 1): ?>
            <nav class="pagination" aria-label="Pages">
                <?php if ($page > 1): ?><a href="<?= e($pageUrl($page - 1)) ?>" rel="prev">← Previous</a><?php endif; ?>
                <span>Page <?= $page ?> of <?= $pages ?></span>
                <?php if ($page < $pages): ?><a href="<?= e($pageUrl($page + 1)) ?>" rel="next">Next →</a><?php endif; ?>
            </nav>
        <?php endif; ?>
    <?php endif; ?>
</section>
<?php require APP_ROOT . '/includes/admin_footer.php';
