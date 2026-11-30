<?php
/**
 * Organizer area layout — header + sidebar.
 * Expects: $me (logged-in organizer), $pageTitle, $activeNav.
 */
declare(strict_types=1);

$conf      = conference_info();
$pageTitle = $pageTitle ?? 'Organizer area';
$activeNav = $activeNav ?? '';

$adminNav = [
    'dashboard'  => ['admin/index.php',        'Dashboard'],
    'inscriptions' => ['admin/inscriptions.php', 'Registrations'],
    'conference' => ['admin/conference.php',   'Conference'],
    'equipe'     => ['admin/equipe.php',       'Organizing team'],
    'programme'  => ['admin/programme.php',    'Program'],
    'intervenants' => ['admin/intervenants.php', 'Speakers'],
];
$adminNav['messages'] = ['admin/messages.php', 'Messages'];
$unreadMessages = (int) db()->query('SELECT COUNT(*) FROM messages_contact WHERE lu = 0')->fetchColumn();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title><?= e($pageTitle) ?> · Organizer area · <?= e($conf['titre']) ?></title>
    <link rel="icon" type="image/svg+xml" href="<?= e(asset('img/logo-mark.svg')) ?>">
    <link rel="stylesheet" href="<?= e(asset('css/style.css')) ?>">
    <link rel="stylesheet" href="<?= e(asset('css/admin.css')) ?>">
</head>
<body class="admin">
<a class="skip-link" href="#admin-main">Skip to content</a>

<div class="admin-shell">
    <aside class="admin-sidebar" id="admin-sidebar">
        <a class="brand admin-brand" href="<?= e(url('admin/index.php')) ?>">
            <span class="brand-mark" aria-hidden="true"></span>
            <span class="brand-text"><span class="brand-name"><?= brand_html($conf['titre']) ?></span><small>Organizer area</small></span>
        </a>
        <nav aria-label="Organizer navigation">
            <ul class="admin-nav">
                <?php foreach ($adminNav as $key => [$href, $label]): ?>
                    <li><a href="<?= e(url($href)) ?>"<?= $key === $activeNav ? ' aria-current="page"' : '' ?>><span><?= e($label) ?></span><?php if ($key === 'messages' && $unreadMessages > 0): ?><span class="nav-count" title="Unread messages"><?= $unreadMessages ?><span class="visually-hidden"> unread</span></span><?php endif; ?></a></li>
                <?php endforeach; ?>
            </ul>
        </nav>
        <div class="admin-sidebar-foot">
            <a href="<?= e(url('index.php')) ?>" target="_blank" rel="noopener">View public site ↗</a>
        </div>
    </aside>

    <div class="admin-content">
        <header class="admin-topbar">
            <button class="admin-menu-toggle" type="button" aria-controls="admin-sidebar" aria-expanded="false">
                <span class="nav-toggle-bar" aria-hidden="true"></span><span class="visually-hidden">Menu</span>
            </button>
            <h1 class="admin-title"><?= e($pageTitle) ?></h1>
            <div class="admin-user">
                <span class="admin-user-name"><?= e($me['name']) ?></span>
                <form method="post" action="<?= e(url('admin/logout.php')) ?>" class="inline-form">
                    <?= csrf_field() ?>
                    <button type="submit" class="btn btn-outline btn-sm">Log out</button>
                </form>
            </div>
        </header>

        <main id="admin-main" class="admin-main">
            <?php foreach (take_flashes() as $flash): ?>
                <div class="alert alert-<?= e($flash['type']) ?>" role="<?= $flash['type'] === 'error' ? 'alert' : 'status' ?>">
                    <p><?= e($flash['message']) ?></p>
                </div>
            <?php endforeach; ?>
