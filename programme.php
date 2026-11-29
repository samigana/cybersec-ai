<?php
/**
 * Program (§3.2): sessions organized by day and time (title, speaker, room).
 */
declare(strict_types=1);
require __DIR__ . '/includes/bootstrap.php';

$days = get_sessions_by_day();

$pageTitle = 'Program';
$activeNav = 'programme';
require __DIR__ . '/includes/header.php';
?>
<section class="page-hero">
    <div class="container">
        <span class="eyebrow eyebrow-light">Program</span>
        <h1>Conference program</h1>
        <p>Sessions by day and time, with speakers and rooms.</p>
    </div>
</section>

<section class="section">
    <div class="container">
        <?php if (!$days): ?>
            <p class="empty-state">The program has not been published yet. Please check back soon.</p>
        <?php else: ?>
            <?php if (count($days) > 1): ?>
                <nav class="day-nav" aria-label="Program days">
                    <?php $n = 0; foreach (array_keys($days) as $date): $n++; ?>
                        <a href="#day-<?= e($date) ?>"><span>Day <?= $n ?></span> <?= e(format_date($date, 'D j M')) ?></a>
                    <?php endforeach; ?>
                </nav>
            <?php endif; ?>

            <?php $n = 0; foreach ($days as $date => $sessions): $n++; ?>
                <section class="program-day" id="day-<?= e($date) ?>" aria-labelledby="day-title-<?= e($date) ?>">
                    <h2 class="program-day-title" id="day-title-<?= e($date) ?>">
                        <span class="program-day-index">Day <?= $n ?></span>
                        <?= e(format_date($date)) ?>
                    </h2>
                    <ol class="session-list">
                        <?php foreach ($sessions as $s): ?>
                            <li class="session-item">
                                <div class="session-time">
                                    <time datetime="<?= e($date . 'T' . substr($s['heure_debut'], 0, 5)) ?>"><?= e(time_range($s['heure_debut'], $s['heure_fin'])) ?></time>
                                </div>
                                <div class="session-body">
                                    <h3 class="session-title"><?= e($s['titre']) ?></h3>
                                    <p class="session-meta">
                                        <?php if ($s['intervenant_id'] !== null): ?>
                                            <span class="meta-item">
                                                <span class="meta-label">Speaker</span>
                                                <a href="<?= e(url('intervenants.php')) ?>#speaker-<?= (int) $s['intervenant_id'] ?>"><?= e(person_name($s['intervenant_prenom'], $s['intervenant_nom'])) ?></a>
                                            </span>
                                        <?php endif; ?>
                                        <span class="meta-item">
                                            <span class="meta-label">Room</span>
                                            <?= e($s['salle']) ?>
                                        </span>
                                    </p>
                                </div>
                            </li>
                        <?php endforeach; ?>
                    </ol>
                </section>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</section>
<?php require __DIR__ . '/includes/footer.php';
