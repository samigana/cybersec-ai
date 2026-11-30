<?php
/**
 * Contact messages (bonus §3.11): view, filter (all / unread / read),
 * mark as read or unread, reply by e-mail, delete.
 * Organizers only; every action is POST + CSRF; every value is escaped.
 */
declare(strict_types=1);
require dirname(__DIR__) . '/includes/bootstrap.php';
require APP_ROOT . '/includes/admin.php';
$me = require_organizer();

const MESSAGES_PER_PAGE = 20;
const MESSAGE_FILTERS = ['all' => 'All', 'unread' => 'Unread', 'read' => 'Read'];

$filter = is_string($_GET['filtre'] ?? null) && isset(MESSAGE_FILTERS[$_GET['filtre']]) ? $_GET['filtre'] : 'all';

if (is_post()) {
    admin_require_post();
    $action = post_string('action');
    $id     = input_id('id', 'POST');
    $back   = 'admin/messages.php' . ($filter !== 'all' ? '?filtre=' . $filter : '');

    if ($action === 'mark_all_read') {
        $n = db()->exec('UPDATE messages_contact SET lu = 1 WHERE lu = 0');
        flash('success', $n . ' message(s) marked as read.');
        redirect($back);
    }
    if ($id === null) {
        flash('error', 'Message not found.');
        redirect($back);
    }
    if ($action === 'read' || $action === 'unread') {
        $stmt = db()->prepare('UPDATE messages_contact SET lu = ? WHERE id = ?');
        $stmt->execute([$action === 'read' ? 1 : 0, $id]);
        flash('success', 'Message marked as ' . ($action === 'read' ? 'read' : 'unread') . '.');
    } elseif ($action === 'delete') {
        $stmt = db()->prepare('DELETE FROM messages_contact WHERE id = ?');
        $stmt->execute([$id]);
        flash($stmt->rowCount() ? 'success' : 'error', $stmt->rowCount() ? 'Message deleted.' : 'Message not found.');
    } else {
        flash('error', 'Unknown action.');
    }
    redirect($back);
}

$where = ['all' => '', 'unread' => 'WHERE lu = 0', 'read' => 'WHERE lu = 1'][$filter];

$counts = db()->query('SELECT COUNT(*) AS total, COALESCE(SUM(lu = 0), 0) AS unread FROM messages_contact')->fetch();
$counts = ['all' => (int) $counts['total'], 'unread' => (int) $counts['unread'], 'read' => (int) $counts['total'] - (int) $counts['unread']];

$total = $counts[$filter];
$pages = max(1, (int) ceil($total / MESSAGES_PER_PAGE));
$page  = min(input_id('page') ?? 1, $pages);

$stmt = db()->prepare(
    "SELECT id, nom, email, sujet, message, lu, date_envoi
       FROM messages_contact $where
      ORDER BY date_envoi DESC, id DESC
      LIMIT ? OFFSET ?"
);
$stmt->bindValue(1, MESSAGES_PER_PAGE, PDO::PARAM_INT);
$stmt->bindValue(2, ($page - 1) * MESSAGES_PER_PAGE, PDO::PARAM_INT);
$stmt->execute();
$messages = $stmt->fetchAll();

$qs = static fn (array $extra = []): string => ($q = http_build_query(array_filter(
    ['filtre' => $filter !== 'all' ? $filter : null] + $extra, static fn ($v) => $v !== null
))) !== '' ? '?' . $q : '';

$pageTitle = 'Contact messages';
$activeNav = 'messages';
require APP_ROOT . '/includes/admin_header.php';
?>
<section class="panel">
    <div class="panel-head">
        <nav class="status-tabs" aria-label="Filter messages">
            <?php foreach (MESSAGE_FILTERS as $key => $label): ?>
                <a href="<?= e(url('admin/messages.php' . ($key !== 'all' ? '?filtre=' . $key : ''))) ?>"<?= $key === $filter ? ' aria-current="page"' : '' ?>><?= e($label) ?> <span><?= $counts[$key] ?></span></a>
            <?php endforeach; ?>
        </nav>
        <div class="section-actions">
            <?php if ($counts['unread'] > 0): ?>
                <?= admin_action_form('admin/messages.php' . $qs(), ['action' => 'mark_all_read'], 'Mark all as read', 'btn-outline btn-sm') ?>
            <?php endif; ?>
            <a class="btn btn-outline btn-sm" href="<?= e(url('contact.php')) ?>" target="_blank" rel="noopener">Open the contact form ↗</a>
        </div>
    </div>

    <?php if (!$messages): ?>
        <p class="empty-state"><?= $filter === 'all'
            ? 'No messages yet. Messages sent through the public contact form will appear here.'
            : 'No ' . e(mb_strtolower(MESSAGE_FILTERS[$filter])) . ' messages.' ?></p>
    <?php else: ?>
        <ol class="message-list">
            <?php foreach ($messages as $m): $unread = (int) $m['lu'] === 0; ?>
                <li class="message<?= $unread ? ' is-unread' : '' ?>" id="message-<?= (int) $m['id'] ?>">
                    <header class="message-head">
                        <div>
                            <h3 class="message-subject">
                                <?php if ($unread): ?><span class="tag tag-new">New</span><?php endif; ?>
                                <?= e($m['sujet']) ?>
                            </h3>
                            <p class="message-from">
                                <strong><?= e($m['nom']) ?></strong>
                                &lt;<a href="mailto:<?= e(str_replace('%40', '@', rawurlencode($m['email']))) ?>?subject=<?= e(rawurlencode('Re: ' . $m['sujet'])) ?>"><?= e($m['email']) ?></a>&gt;
                            </p>
                        </div>
                        <time class="message-date" datetime="<?= e(format_date($m['date_envoi'], 'c')) ?>"><?= e(format_date($m['date_envoi'], 'j M Y, H:i')) ?></time>
                    </header>
                    <div class="message-body"><?= nl2br(e($m['message'])) ?></div>
                    <div class="message-actions">
                        <a class="btn btn-primary btn-sm" href="mailto:<?= e(str_replace('%40', '@', rawurlencode($m['email']))) ?>?subject=<?= e(rawurlencode('Re: ' . $m['sujet'])) ?>">Reply by e-mail</a>
                        <?= admin_action_form('admin/messages.php' . $qs(['page' => $page > 1 ? $page : null]), ['action' => $unread ? 'read' : 'unread', 'id' => $m['id']],
                            $unread ? 'Mark as read' : 'Mark as unread', 'btn-outline btn-sm') ?>
                        <?= admin_action_form('admin/messages.php' . $qs(), ['action' => 'delete', 'id' => $m['id']], 'Delete', 'btn-outline-danger btn-sm',
                            'Delete the message “' . $m['sujet'] . '” from ' . $m['nom'] . '? This cannot be undone.') ?>
                    </div>
                </li>
            <?php endforeach; ?>
        </ol>

        <?php if ($pages > 1): ?>
            <nav class="pagination" aria-label="Pages">
                <?php if ($page > 1): ?><a href="<?= e(url('admin/messages.php' . $qs(['page' => $page - 1]))) ?>" rel="prev">← Newer</a><?php endif; ?>
                <span>Page <?= $page ?> of <?= $pages ?></span>
                <?php if ($page < $pages): ?><a href="<?= e(url('admin/messages.php' . $qs(['page' => $page + 1]))) ?>" rel="next">Older →</a><?php endif; ?>
            </nav>
        <?php endif; ?>
    <?php endif; ?>
</section>
<?php require APP_ROOT . '/includes/admin_footer.php';
