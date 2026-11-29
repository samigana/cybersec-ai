<?php
/**
 * Messages received through the contact form (bonus §3.11).
 * Read from messages_contact; organizers only; every value is escaped.
 */
declare(strict_types=1);
require dirname(__DIR__) . '/includes/bootstrap.php';
require APP_ROOT . '/includes/admin.php';
$me = require_organizer();

const MESSAGES_PER_PAGE = 20;

$total = (int) db()->query('SELECT COUNT(*) FROM messages_contact')->fetchColumn();
$pages = max(1, (int) ceil($total / MESSAGES_PER_PAGE));
$page  = min(input_id('page') ?? 1, $pages);

$stmt = db()->prepare(
    'SELECT id, nom, email, sujet, message, date_envoi
       FROM messages_contact
      ORDER BY date_envoi DESC, id DESC
      LIMIT ? OFFSET ?'
);
$stmt->bindValue(1, MESSAGES_PER_PAGE, PDO::PARAM_INT);
$stmt->bindValue(2, ($page - 1) * MESSAGES_PER_PAGE, PDO::PARAM_INT);
$stmt->execute();
$messages = $stmt->fetchAll();

$pageTitle = 'Contact messages';
$activeNav = 'messages';
require APP_ROOT . '/includes/admin_header.php';
?>
<section class="panel">
    <div class="panel-head">
        <h2><?= $total ?> message<?= $total === 1 ? '' : 's' ?> received</h2>
        <a class="btn btn-outline btn-sm" href="<?= e(url('contact.php')) ?>" target="_blank" rel="noopener">Open the contact form ↗</a>
    </div>

    <?php if (!$messages): ?>
        <p class="empty-state">No messages yet. Messages sent through the public contact form will appear here.</p>
    <?php else: ?>
        <ol class="message-list">
            <?php foreach ($messages as $m): ?>
                <li class="message" id="message-<?= (int) $m['id'] ?>">
                    <header class="message-head">
                        <div>
                            <h3 class="message-subject"><?= e($m['sujet']) ?></h3>
                            <p class="message-from">
                                <strong><?= e($m['nom']) ?></strong>
                                &lt;<a href="mailto:<?= e(str_replace('%40', '@', rawurlencode($m['email']))) ?>?subject=<?= e(rawurlencode('Re: ' . $m['sujet'])) ?>"><?= e($m['email']) ?></a>&gt;
                            </p>
                        </div>
                        <time class="message-date" datetime="<?= e(format_date($m['date_envoi'], 'c')) ?>"><?= e(format_date($m['date_envoi'], 'j M Y, H:i')) ?></time>
                    </header>
                    <div class="message-body"><?= nl2br(e($m['message'])) ?></div>
                </li>
            <?php endforeach; ?>
        </ol>

        <?php if ($pages > 1): ?>
            <nav class="pagination" aria-label="Pages">
                <?php if ($page > 1): ?><a href="<?= e(url('admin/messages.php?page=' . ($page - 1))) ?>" rel="prev">← Newer</a><?php endif; ?>
                <span>Page <?= $page ?> of <?= $pages ?></span>
                <?php if ($page < $pages): ?><a href="<?= e(url('admin/messages.php?page=' . ($page + 1))) ?>" rel="next">Older →</a><?php endif; ?>
            </nav>
        <?php endif; ?>
    <?php endif; ?>
</section>
<?php require APP_ROOT . '/includes/admin_footer.php';
