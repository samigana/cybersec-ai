<?php
/**
 * Organizer dashboard (§3.10): statistics calculated from the database,
 * charts, latest registrations and contact messages.
 * Remaining places = capacity − (confirmed + pending), as in §3.8.
 *
 * Charts are server-rendered inline SVG (no external library, compatible
 * with the Content-Security-Policy). Every mark has a hover tooltip
 * (<title>) and every value is also written as text.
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
      LIMIT 6'
)->fetchAll();

$counts = db()->query(
    "SELECT (SELECT COUNT(*) FROM programme WHERE type_session <> 'break') AS sessions,
            (SELECT COUNT(*) FROM intervenants) AS speakers,
            (SELECT COUNT(*) FROM organisateurs WHERE afficher_sur_site = 1) AS team,
            (SELECT COUNT(*) FROM messages_contact) AS messages,
            (SELECT COUNT(*) FROM messages_contact WHERE lu = 0) AS unread"
)->fetch();

$latestMessages = db()->query(
    'SELECT id, nom, sujet, lu, date_envoi FROM messages_contact ORDER BY date_envoi DESC, id DESC LIMIT 4'
)->fetchAll();

// By category.
$byCategory = array_fill_keys(array_keys(REGISTRATION_CATEGORIES), 0);
foreach (db()->query('SELECT categorie, COUNT(*) AS n FROM inscriptions GROUP BY categorie')->fetchAll() as $r) {
    $byCategory[$r['categorie']] = (int) $r['n'];
}

// Registrations per day over the last 14 days.
$days = [];
for ($i = 13; $i >= 0; $i--) {
    $days[date('Y-m-d', strtotime("-$i day"))] = 0;
}
$stmt = db()->prepare('SELECT DATE(date_inscription) AS d, COUNT(*) AS n FROM inscriptions WHERE date_inscription >= ? GROUP BY DATE(date_inscription)');
$stmt->execute([array_key_first($days) . ' 00:00:00']);
foreach ($stmt->fetchAll() as $r) {
    if (isset($days[$r['d']])) {
        $days[$r['d']] = (int) $r['n'];
    }
}

// Most requested sessions (all registrations except rejected / withdrawn).
$topSessions = db()->query(
    "SELECT p.id, p.jour, p.heure_debut, p.titre, COUNT(i.id) AS n
       FROM programme p
       JOIN inscription_sessions l ON l.session_id = p.id
       JOIN inscriptions i ON i.id = l.inscription_id AND i.statut NOT IN ('refusee', 'desistee')
      GROUP BY p.id
      ORDER BY n DESC, p.jour, p.heure_debut
      LIMIT 6"
)->fetchAll();

$percent = $capacity['capacity'] > 0 ? min(100, (int) round($capacity['taken'] * 100 / $capacity['capacity'])) : 0;

/** Horizontal bar list: label, bar (SVG, single hue) and value as text. */
function bar_rows(array $rows, string $unit = ''): string
{
    $max = max(1, ...array_map(static fn ($r) => $r[1], $rows ?: [[0, 0]]));
    $html = '<ul class="bar-list">';
    foreach ($rows as [$label, $value, $href]) {
        $w = $value > 0 ? max(1.5, round($value * 100 / $max, 2)) : 0;
        $tip = $label . ': ' . $value . $unit;
        $labelHtml = $href ? '<a href="' . e($href) . '">' . e($label) . '</a>' : e($label);
        $html .= '<li><span class="bar-label">' . $labelHtml . '</span>'
            . '<svg class="bar-track" viewBox="0 0 100 10" preserveAspectRatio="none" role="img" aria-label="' . e($tip) . '">'
            . '<title>' . e($tip) . '</title><rect x="0" y="0" width="100" height="10" rx="2" class="bar-bg"/>'
            . ($w > 0 ? '<rect x="0" y="0" width="' . $w . '" height="10" rx="2" class="bar-fill"/>' : '')
            . '</svg><span class="bar-value">' . (int) $value . '</span></li>';
    }
    return $html . '</ul>';
}

$pageTitle = 'Dashboard';
$activeNav = 'dashboard';
require APP_ROOT . '/includes/admin_header.php';
?>
<p class="dash-welcome">Welcome, <strong><?= e($me['name']) ?></strong>. Here is the current state of <?= e($conf['titre']) ?>.</p>

<section class="stat-grid" aria-label="Registration statistics">
    <a class="stat-card" href="<?= e(url('admin/inscriptions.php')) ?>">
        <span class="stat-label">Total registrants</span>
        <span class="stat-value"><?= $stats['total'] ?></span>
        <span class="stat-note">All registrations</span>
    </a>
    <a class="stat-card stat-confirmee" href="<?= e(url('admin/inscriptions.php?statut=confirmee')) ?>">
        <span class="stat-label">Confirmed</span>
        <span class="stat-value"><?= $stats['confirmee'] ?></span>
        <span class="stat-note">Take a place</span>
    </a>
    <a class="stat-card stat-en_attente" href="<?= e(url('admin/inscriptions.php?statut=en_attente')) ?>">
        <span class="stat-label">Pending</span>
        <span class="stat-value"><?= $stats['en_attente'] ?></span>
        <span class="stat-note">Take a place · to review</span>
    </a>
    <a class="stat-card stat-refusee" href="<?= e(url('admin/inscriptions.php?statut=refusee')) ?>">
        <span class="stat-label">Rejected</span>
        <span class="stat-value"><?= $stats['refusee'] ?></span>
        <span class="stat-note">Do not count</span>
    </a>
    <div class="stat-card stat-remaining<?= $capacity['full'] ? ' is-full' : '' ?>">
        <span class="stat-label">Remaining places</span>
        <span class="stat-value"><?= $capacity['remaining'] ?><small> / <?= $capacity['capacity'] ?></small></span>
        <progress class="stat-progress" max="<?= max(1, $capacity['capacity']) ?>" value="<?= min($capacity['taken'], $capacity['capacity']) ?>" aria-label="Places taken"><?= $percent ?>%</progress>
        <span class="stat-note"><?= $capacity['taken'] ?> taken (<?= $percent ?>%) · capacity − (confirmed + pending)</span>
    </div>
    <a class="stat-card stat-liste_attente" href="<?= e(url('admin/inscriptions.php?statut=liste_attente')) ?>">
        <span class="stat-label">Waiting list</span>
        <span class="stat-value"><?= $stats['liste_attente'] ?></span>
        <span class="stat-note"><?= $stats['desistee'] ?> withdrawn</span>
    </a>
    <a class="stat-card stat-messages" href="<?= e(url('admin/messages.php?filtre=unread')) ?>">
        <span class="stat-label">Unread messages</span>
        <span class="stat-value"><?= (int) $counts['unread'] ?></span>
        <span class="stat-note"><?= (int) $counts['messages'] ?> received</span>
    </a>
</section>

<div class="admin-grid admin-grid-even">
    <section class="panel">
        <div class="panel-head"><h2>Registrations by status</h2><a class="btn btn-outline btn-sm" href="<?= e(url('admin/export_csv.php')) ?>">Export CSV</a></div>
        <?php if ($stats['total'] === 0): ?>
            <p class="empty-state">No registrations yet — the chart will appear with the first one.</p>
        <?php else: ?>
            <svg class="stack-chart" viewBox="0 0 1000 44" preserveAspectRatio="none" role="img" aria-label="Distribution of registrations by status">
                <?php $x = 0.0; foreach (REGISTRATION_STATUSES as $key => $label): $n = $stats[$key]; if ($n === 0) { continue; }
                    $w = $n * 1000 / $stats['total']; $tip = $label . ': ' . $n . ' (' . round($n * 100 / $stats['total']) . '%)'; ?>
                    <rect class="seg seg-<?= e($key) ?>" x="<?= round($x + 1, 2) ?>" y="0" width="<?= round(max(1, $w - 2), 2) ?>" height="44" rx="4"><title><?= e($tip) ?></title></rect>
                <?php $x += $w; endforeach; ?>
            </svg>
            <ul class="chart-legend">
                <?php foreach (REGISTRATION_STATUSES as $key => $label): ?>
                    <li><span class="legend-swatch seg-<?= e($key) ?>" aria-hidden="true"></span><?= e($label) ?> <b><?= $stats[$key] ?></b>
                        <span class="cell-muted"><?= $stats['total'] ? round($stats[$key] * 100 / $stats['total']) : 0 ?>%</span></li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>

        <h3 class="chart-title">By participant category</h3>
        <?= bar_rows(array_map(
            static fn ($k, $v) => [REGISTRATION_CATEGORIES[$k], $v, url('admin/inscriptions.php?categorie=' . $k)],
            array_keys($byCategory), $byCategory
        ), ' registration(s)') ?>
    </section>

    <section class="panel">
        <div class="panel-head"><h2>New registrations — last 14 days</h2></div>
        <?php $maxDay = max(1, ...array_values($days)); $bw = 700 / 14; ?>
        <svg class="column-chart" viewBox="0 0 700 200" role="img" aria-label="Registrations per day over the last 14 days">
            <line x1="0" y1="170.5" x2="700" y2="170.5" class="axis"/>
            <line x1="0" y1="20.5" x2="700" y2="20.5" class="grid"/>
            <text x="0" y="14" class="axis-text">max <?= $maxDay ?></text>
            <?php $i = 0; foreach ($days as $d => $n): $h = $n > 0 ? max(3, $n * 150 / $maxDay) : 0; $cx = $i * $bw; ?>
                <g class="col">
                    <rect class="col-hit" x="<?= round($cx, 1) ?>" y="20" width="<?= round($bw, 1) ?>" height="170"><title><?= e(format_date($d, 'D j M') . ': ' . $n . ' registration(s)') ?></title></rect>
                    <?php if ($h > 0): ?><rect class="col-bar" x="<?= round($cx + 8, 1) ?>" y="<?= round(170 - $h, 1) ?>" width="<?= round($bw - 16, 1) ?>" height="<?= round($h, 1) ?>" rx="4"/>
                        <text class="col-value" x="<?= round($cx + $bw / 2, 1) ?>" y="<?= round(164 - $h, 1) ?>"><?= $n ?></text><?php endif; ?>
                    <?php if ($i % 2 === 0 || $i === 13): ?><text class="axis-text" x="<?= round($cx + $bw / 2, 1) ?>" y="190" text-anchor="middle"><?= e(format_date($d, 'j M')) ?></text><?php endif; ?>
                </g>
            <?php $i++; endforeach; ?>
        </svg>
        <p class="field-hint"><?= array_sum($days) ?> registration(s) in the last 14 days. Hover a column for details.</p>

        <h3 class="chart-title">Most requested sessions</h3>
        <?php if (!$topSessions): ?>
            <p class="cell-muted">No session selected yet.</p>
        <?php else: ?>
            <?= bar_rows(array_map(
                static fn ($s) => [day_short((int) $s['jour'], $conf) . ' ' . substr($s['heure_debut'], 0, 5) . ' — ' . mb_strimwidth($s['titre'], 0, 48, '…'), (int) $s['n'], url('admin/inscriptions.php?session=' . (int) $s['id'])],
                $topSessions
            ), ' registrant(s)') ?>
        <?php endif; ?>
    </section>
</div>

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

    <div>
        <section class="panel">
            <div class="panel-head"><h2>Conference</h2><a class="btn btn-outline btn-sm" href="<?= e(url('admin/conference.php')) ?>">Edit</a></div>
            <dl class="kv-list">
                <div><dt>Title</dt><dd><?= e($conf['titre']) ?></dd></div>
                <div><dt>Dates</dt><dd><?= e(conference_dates_label($conf)) ?></dd></div>
                <div><dt>Venue</dt><dd><?= e(venue_label($conf)) ?></dd></div>
                <div><dt>Capacity</dt><dd><?= (int) $conf['capacite_max'] ?> places</dd></div>
                <div><dt>Program</dt><dd><a href="<?= e(url('admin/programme.php')) ?>"><?= (int) $counts['sessions'] ?> sessions</a></dd></div>
                <div><dt>Speakers</dt><dd><a href="<?= e(url('admin/intervenants.php')) ?>"><?= (int) $counts['speakers'] ?> speakers</a></dd></div>
                <div><dt>Team</dt><dd><a href="<?= e(url('admin/equipe.php')) ?>"><?= (int) $counts['team'] ?> member<?= (int) $counts['team'] === 1 ? '' : 's' ?> shown</a></dd></div>
            </dl>
            <?php if (demo_content_exists()): ?>
                <p class="field-hint">Demonstration content is still published (labelled “Demo” on the site). Replace it or untick “Demonstration” on each speaker, session and team member.</p>
            <?php endif; ?>
        </section>

        <section class="panel">
            <div class="panel-head"><h2>Latest messages</h2><a class="btn btn-outline btn-sm" href="<?= e(url('admin/messages.php')) ?>">All messages</a></div>
            <?php if (!$latestMessages): ?>
                <p class="cell-muted">No messages yet.</p>
            <?php else: ?>
                <ul class="mini-list">
                    <?php foreach ($latestMessages as $m): ?>
                        <li><a href="<?= e(url('admin/messages.php')) ?>#message-<?= (int) $m['id'] ?>"><?= (int) $m['lu'] === 0 ? '<span class="tag tag-new">New</span> ' : '' ?><?= e($m['sujet']) ?></a>
                            <span class="cell-sub"><?= e($m['nom']) ?> · <?= e(format_date($m['date_envoi'], 'j M, H:i')) ?></span></li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </section>
    </div>
</div>
<?php require APP_ROOT . '/includes/admin_footer.php';
