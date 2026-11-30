<?php
/**
 * Public layout — header.
 * Variables expected from the including page:
 *   $pageTitle (string)  — title of the page
 *   $activeNav (string)  — key of the active navigation item
 *   $pageDescription (string, optional) — meta description
 */
declare(strict_types=1);

$conf      = conference_info();
$pageTitle = $pageTitle ?? '';
$activeNav = $activeNav ?? '';
$metaDesc  = $pageDescription ?? ($conf['theme'] . ' — ' . mb_strimwidth(lines($conf['description'])[0] ?? '', 0, 120, '…'));

$navItems = [
    'home'      => ['index.php',        'Home'],
    'programme' => ['programme.php',    'Program'],
    'speakers'  => ['intervenants.php', 'Speakers'],
    'venue'     => ['lieu.php',         'Venue'],
    'faq'       => ['faq.php',          'FAQ'],
    'gallery'   => ['galerie.php',      'Gallery'],
    'contact'   => ['contact.php',      'Contact'],
];
// Logged-in participant (registrant account): replaces "Register now" in the navigation.
$participant = current_participant();
if ($participant !== null) {
    header('Cache-Control: no-store, private'); // personalized page
}
$fullTitle = ($pageTitle !== '' ? $pageTitle . ' · ' : '') . $conf['titre']
    . ($conf['sous_titre'] !== '' ? ' — ' . $conf['sous_titre'] : '');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($fullTitle) ?></title>
    <meta name="description" content="<?= e(mb_strimwidth($metaDesc, 0, 160, '…')) ?>">
    <meta name="theme-color" content="#050b18">
    <meta property="og:title" content="<?= e($fullTitle) ?>">
    <meta property="og:description" content="<?= e($conf['theme']) ?>">
    <meta property="og:type" content="website">
    <link rel="icon" type="image/svg+xml" href="<?= e(asset('img/logo-mark.svg')) ?>">
    <link rel="stylesheet" href="<?= e(asset('css/style.css')) ?>">
</head>
<body>
<a class="skip-link" href="#main">Skip to content</a>

<header class="site-header">
    <div class="container header-inner">
        <a class="brand" href="<?= e(url('index.php')) ?>" aria-label="<?= e($conf['titre']) ?> — home">
            <span class="brand-mark" aria-hidden="true"></span>
            <span class="brand-text">
                <span class="brand-name"><?= brand_html($conf['titre']) ?></span>
                <?php if ($conf['sous_titre'] !== ''): ?><span class="brand-tagline"><?= e($conf['sous_titre']) ?></span><?php endif; ?>
            </span>
        </a>

        <button class="nav-toggle" type="button" aria-expanded="false" aria-controls="site-nav">
            <span class="nav-toggle-bar" aria-hidden="true"></span>
            <span class="visually-hidden">Menu</span>
        </button>

        <nav id="site-nav" class="site-nav" aria-label="Main navigation">
            <ul>
                <?php foreach ($navItems as $key => [$href, $label]): ?>
                    <li>
                        <a href="<?= e(url($href)) ?>"<?= $key === $activeNav ? ' aria-current="page"' : '' ?>><?= e($label) ?></a>
                    </li>
                <?php endforeach; ?>
                <?php if ($participant !== null): ?>
                    <li>
                        <a class="btn btn-primary btn-sm nav-account" href="<?= e(url('compte.php')) ?>"<?= $activeNav === 'account' ? ' aria-current="page"' : '' ?>>
                            <span class="nav-account-icon" aria-hidden="true"></span>My account
                        </a>
                    </li>
                <?php else: ?>
                    <li class="nav-login">
                        <a href="<?= e(url('connexion.php')) ?>"<?= $activeNav === 'login' ? ' aria-current="page"' : '' ?>>Log in</a>
                    </li>
                    <li>
                        <a class="btn btn-primary btn-sm" href="<?= e(url('inscription.php')) ?>"<?= $activeNav === 'register' ? ' aria-current="page"' : '' ?>>Register now</a>
                    </li>
                <?php endif; ?>
            </ul>
        </nav>
    </div>
</header>

<main id="main">
