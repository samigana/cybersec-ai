<?php
/**
 * Public layout — header.
 * Variables expected from the including page:
 *   $pageTitle (string)  — title of the page
 *   $activeNav (string)  — key of the active navigation item
 */
declare(strict_types=1);

$conf      = conference_info();
$pageTitle = $pageTitle ?? '';
$activeNav = $activeNav ?? '';

$navItems = [
    'home'      => ['index.php',        'Home'],
    'programme' => ['programme.php',    'Program'],
    'speakers'  => ['intervenants.php', 'Speakers'],
    'venue'     => ['lieu.php',         'Venue'],
    'faq'       => ['faq.php',          'FAQ'],
    'gallery'   => ['galerie.php',      'Gallery'],
    'contact'   => ['contact.php',      'Contact'],
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e(($pageTitle !== '' ? $pageTitle . ' · ' : '') . $conf['titre']) ?></title>
    <meta name="description" content="<?= e(mb_strimwidth($conf['description'], 0, 160, '…')) ?>">
    <link rel="stylesheet" href="<?= e(asset('css/style.css')) ?>">
</head>
<body>
<a class="skip-link" href="#main">Skip to content</a>

<header class="site-header">
    <div class="container header-inner">
        <a class="brand" href="<?= e(url('index.php')) ?>">
            <span class="brand-mark" aria-hidden="true"></span>
            <span class="brand-name"><?= e($conf['titre']) ?></span>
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
                <li>
                    <a class="btn btn-primary btn-sm" href="<?= e(url('inscription.php')) ?>"<?= $activeNav === 'register' ? ' aria-current="page"' : '' ?>>Register</a>
                </li>
            </ul>
        </nav>
    </div>
</header>

<main id="main">
