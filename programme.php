<?php
/**
 * Program (§3.2): sessions organized by day and time, with title,
 * description, speaker (role / institution) and room.
 * Days are numbered; their calendar date appears once the official
 * conference dates are set by the organizers.
 */
declare(strict_types=1);
require __DIR__ . '/includes/bootstrap.php';

$conf = conference_info();
$days = get_sessions_by_day();

$hasDemo = false;
foreach ($days as $sessions) {
    foreach ($sessions as $s) {
        $hasDemo = $hasDemo || (int) $s['est_demo'] === 1;
    }
}

$pageTitle = 'Program';
$activeNav = 'programme';
$pageDescription = 'Conference program of ' . $conf['titre'] . ': keynotes, talks, workshops and panels by day and time.';
require __DIR__ . '/includes/header.php';
?>
<section class="page-hero">
    <div class="container">
        <span class="eyebrow eyebrow-light">Program</span>
        <h1>Conference program</h1>
        <p>Keynotes, technical talks, hands-on workshops and panels — by day and time, with speakers and rooms.</p>
    </div>
</section>

<section class="section">
    <div class="container">
        <?php if (!$days): ?>
            <p class="empty-state">The program has not been published yet. Please check back soon.</p>
        <?php else: ?>
            <?php if ($hasDemo): ?>
                <div class="demo-notice" role="note">
                    <p><strong>Demonstration program.</strong> Sessions marked “Demo” are sample content showing the format of the event. The official program and the calendar dates will be published by the organizers.</p>
                </div>
            <?php endif; ?>

            <?php if (count($days) > 1): ?>
                <nav class="day-nav" aria-label="Program days">
                    <?php foreach (array_keys($days) as $jour): $d = day_date((int) $jour, $conf); ?>
                        <a href="#day-<?= (int) $jour ?>"><span>Day <?= (int) $jour ?></span><?= $d !== null ? ' ' . e(format_date($d, 'D j M')) : '' ?></a>
                    <?php endforeach; ?>
                </nav>
            <?php endif; ?>

            <ul class="program-legend" aria-label="Session formats">
                <?php foreach (SESSION_TYPES as $type => $label): if ($type === 'other') { continue; } ?>
                    <li><span class="type-tag type-<?= e($type) ?>"><?= e($label) ?></span></li>
                <?php endforeach; ?>
            </ul>

            <?php foreach ($days as $jour => $sessions): $date = day_date((int) $jour, $conf); ?>
                <section class="program-day" id="day-<?= (int) $jour ?>" aria-labelledby="day-title-<?= (int) $jour ?>">
                    <h2 class="program-day-title" id="day-title-<?= (int) $jour ?>">
                        <span class="program-day-index">Day <?= (int) $jour ?></span>
                        <?php if ($date !== null): ?>
                            <span class="program-day-date"><?= e(format_date($date)) ?></span>
                        <?php else: ?>
                            <span class="program-day-date tba">Date to be announced</span>
                        <?php endif; ?>
                    </h2>
                    <ol class="session-list">
                        <?php foreach ($sessions as $s): $type = (string) $s['type_session']; ?>
                            <li class="session-item session-<?= e($type) ?>" id="session-<?= (int) $s['id'] ?>">
                                <div class="session-time">
                                    <?php if ($date !== null): ?>
                                        <time datetime="<?= e($date . 'T' . substr($s['heure_debut'], 0, 5)) ?>"><?= e(time_range($s['heure_debut'], $s['heure_fin'])) ?></time>
                                    <?php else: ?>
                                        <?= e(time_range($s['heure_debut'], $s['heure_fin'])) ?>
                                    <?php endif; ?>
                                </div>
                                <div class="session-body">
                                    <?php if ($type !== 'break'): ?>
                                        <div class="session-head">
                                            <span class="type-tag type-<?= e($type) ?>"><?= e(session_type_label($type)) ?></span>
                                            <?php if ((int) $s['est_demo'] === 1): ?><span class="demo-badge">Demo</span><?php endif; ?>
                                        </div>
                                    <?php endif; ?>
                                    <h3 class="session-title"><?= e($s['titre']) ?></h3>
                                    <?php if (trim((string) $s['description']) !== ''): ?>
                                        <p class="session-desc"><?= e($s['description']) ?></p>
                                    <?php endif; ?>
                                    <div class="session-meta">
                                        <?php if ($s['intervenant_id'] !== null): ?>
                                            <a class="session-speaker" href="<?= e(url('intervenants.php')) ?>#speaker-<?= (int) $s['intervenant_id'] ?>">
                                                <?= avatar_html($s['intervenant_photo'], (string) $s['intervenant_prenom'], (string) $s['intervenant_nom'], 'session-speaker-avatar', 34) ?>
                                                <span><?= e(person_name($s['intervenant_prenom'], $s['intervenant_nom'])) ?>
                                                    <?php $rl = role_line($s['intervenant_fonction'], $s['intervenant_etablissement']); if ($rl !== ''): ?><small><?= e($rl) ?></small><?php endif; ?>
                                                </span>
                                            </a>
                                        <?php endif; ?>
                                        <span class="room-tag"><span class="visually-hidden">Room: </span><?= e($s['salle']) ?></span>
                                    </div>
                                </div>
                            </li>
                        <?php endforeach; ?>
                    </ol>
                </section>
            <?php endforeach; ?>

            <div class="cta-inner">
                <div>
                    <h2>Choose your sessions</h2>
                    <p>Select the sessions you would like to attend directly in the registration form.</p>
                </div>
                <?php [$ctaHref, $ctaLabel] = register_cta(); ?>
                <a class="btn btn-primary btn-lg btn-arrow" href="<?= e($ctaHref) ?>"><?= e($ctaLabel) ?></a>
            </div>
        <?php endif; ?>
    </div>
</section>
<?php require __DIR__ . '/includes/footer.php';
