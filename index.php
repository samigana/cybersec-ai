<?php
/**
 * Home page — Phase 1 foundation version (layout + database check).
 * The full conference description is implemented in Phase 2.
 */
declare(strict_types=1);
require __DIR__ . '/includes/bootstrap.php';

$conf      = conference_info();
$pageTitle = 'Home';
$activeNav = 'home';
require __DIR__ . '/includes/header.php';
?>
<section class="page-hero">
    <div class="container">
        <span class="eyebrow"><?= e(conference_dates_label($conf)) ?></span>
        <h1><?= e($conf['titre']) ?></h1>
        <p><?= e($conf['theme']) ?></p>
    </div>
</section>

<section class="section">
    <div class="container">
        <p class="lead"><?= e($conf['description']) ?></p>
    </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
