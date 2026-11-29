<?php
/**
 * Organizer dashboard (§3.10): statistics calculated from the database.
 * Remaining places = capacity − (confirmed + pending), as in §3.8.
 */
declare(strict_types=1);
require dirname(__DIR__) . '/includes/bootstrap.php';
require APP_ROOT . '/includes/admin.php';
$me = require_organizer();

$stats    = registration_stats();
$capacity = capacity_status();
$conf     = conference_info();

$latest = db()->query(
    'SELECT id, nom, prenom, email, categorie, statut, date_inscription
       FROM inscriptions
      ORDER BY date_inscription DESC, id DESC
      LIMIT 8'
)->fetchAll();

$counts = db()->query(
    'SELECT (SELECT COUNT(*) FROM programme) AS sessions,
            (SELECT COUNT(*) FROM intervenants) AS speakers,
            (SELECT COUNT(*) FROM organisateurs WHERE afficher_sur_site = 1) AS team,
            (SELECT COUNT(*) FROM messages_contact) AS messages'
)->fetch();

$percent = $capacity['capacity'] > 0 ? min(100, (int) round($capacity['taken'] * 100 / $capacity['capacity'])) : 0;

$pageTitle = 'Dashboard';
$activeNav = 'dashboard';
require APP_ROOT . '/includes/admin_header.php';
?>
<section class="stat-grid" aria-label="Registration statistics">
    <a class="stat-card" href="<?= e(url('admin/inscriptions.php')) ?>">
        <span class="stat-label">Total registrants</span>
        <span class="stat-value"><?= $stats['total'] ?></span>
        <span class="stat-note">All registrations</span>
    </a>
    <a class="stat-card stat-confirmee" href="<?= e(url('admin/inscriptions.php?statut=confirmee')) ?>">
        <span class="stat-label">Confirmed</span>
        <span class="stat-value"><?= $stats['confirmee'] ?></span>
    </a>
    <a class="stat-card stat-en_attente" href="<?= e(url('admin/inscriptions.php?statut=en_attente')) ?>">
        <span class="stat-label">Pending</span>
        <span class="stat-value"><?= $stats['en_attente'] ?></span>
    </a>
    <a class="stat-card stat-refusee" href="<?= e(url('admin/inscriptions.php?statut=refusee')) ?>">
        <span class="stat-label">Rejected</span>
        <span class="stat-value"><?= $stats['refusee'] ?></span>
    </a>
    <div class="stat-card stat-remaining<?= $capacity['full'] ? ' is-full' : '' ?>">
        <span class="stat-label">Remaining places</span>
        <span class="stat-value"><?= $capacity['remaining'] ?><small> / <?= $capacity['capacity'] ?></small></span>
        <progress class="stat-progress" max="<?= max(1, $capacity['capacity']) ?>" value="<?= min($capacity['taken'], $capacity['capacity']) ?>" aria-label="Places taken"><?= $percent ?>%</progress>
        <span class="stat-note"><?= $capacity['taken'] ?> taken (confirmed + pending)</span>
    </div>
    <a class="stat-card stat-liste_attente" href="<?= e(url('admin/inscriptions.php?statut=liste_attente')) ?>">
        <span class="stat-label">Waiting list</span>
        <span class="stat-value"><?= $stats['liste_attente'] ?></span>
        <?php if ($stats['desistee'] > 0): ?><span class="stat-note"><?= $stats['desistee'] ?> withdrawn</span><?php endif; ?>
    </a>
</section>

<div class="admin-grid">
    <section class="panel">
        <div class="panel-head">
            <h2>Latest registrations</h2>
            <a class="btn btn-outline btn-sm" href="<?= e(url('admin/inscriptions.php')) ?>">View all</a>
        </div>
        <?php if (!$latest): ?>
            <p class="empty-state">No registrations yet.</p>
        <?php else: ?>
            <div class="table-wrap">
                <table class="data-table">
                    <thead><tr><th scope="col">Participant</th><th scope="col">Category</th><th scope="col">Date</th><th scope="col">Status</th></tr></thead>
                    <tbody>
                    <?php foreach ($latest as $r): ?>
                        <tr>
                            <td>
                                <a class="cell-strong" href="<?= e(url('admin/inscription.php?id=' . (int) $r['id'])) ?>"><?= e(person_name($r['prenom'], $r['nom'])) ?></a>
                                <span class="cell-sub"><?= e($r['email']) ?></span>
                            </td>
                            <td><?= e(category_label($r['categorie'])) ?></td>
                            <td><time datetime="<?= e(format_date($r['date_inscription'], 'c')) ?>"><?= e(format_date($r['date_inscription'], 'j M Y, H:i')) ?></time></td>
                            <td><span class="badge badge-<?= e($r['statut']) ?>"><?= e(status_label($r['statut'])) ?></span></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>

    <section class="panel">
        <div class="panel-head"><h2>Conference</h2><a class="btn btn-outline btn-sm" href="<?= e(url('admin/conference.php')) ?>">Edit</a></div>
        <dl class="kv-list">
            <div><dt>Title</dt><dd><?= e($conf['titre']) ?></dd></div>
            <div><dt>Dates</dt><dd><?= e(conference_dates_label($conf)) ?></dd></div>
            <div><dt>Venue</dt><dd><?= e($conf['lieu_nom']) ?></dd></div>
            <div><dt>Capacity</dt><dd><?= (int) $conf['capacite_max'] ?> places</dd></div>
            <div><dt>Program</dt><dd><a href="<?= e(url('admin/programme.php')) ?>"><?= (int) $counts['sessions'] ?> sessions</a></dd></div>
            <div><dt>Speakers</dt><dd><a href="<?= e(url('admin/intervenants.php')) ?>"><?= (int) $counts['speakers'] ?> speakers</a></dd></div>
            <div><dt>Contact messages</dt><dd><a href="<?= e(url('admin/messages.php')) ?>"><?= (int) $counts['messages'] ?> received</a></dd></div>
            <div><dt>Team</dt><dd><a href="<?= e(url('admin/equipe.php')) ?>"><?= (int) $counts['team'] ?> member<?= (int) $counts['team'] === 1 ? '' : 's' ?> shown</a></dd></div>
        </dl>
    </section>
</div>
<?php require APP_ROOT . '/includes/admin_footer.php';
