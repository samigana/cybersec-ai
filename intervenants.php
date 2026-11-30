<?php
/**
 * Speakers (§3.3): photo, name, role and institution, short biography,
 * talk topic, and the sessions they lead in the program.
 */
declare(strict_types=1);
require __DIR__ . '/includes/bootstrap.php';

$conf     = conference_info();
$speakers = get_speakers();
$hasDemo  = (bool) array_filter($speakers, static fn (array $s) => (int) $s['est_demo'] === 1);

$pageTitle = 'Speakers';
$activeNav = 'speakers';
$pageDescription = 'Speakers of ' . $conf['titre'] . ': researchers, practitioners and educators in cybersecurity and AI.';
require __DIR__ . '/includes/header.php';
?>
<section class="page-hero">
    <div class="container">
        <span class="eyebrow eyebrow-light">Speakers</span>
        <h1>Our speakers</h1>
        <p>Researchers, security practitioners and educators sharing their work on AI and cyber defense.</p>
    </div>
</section>

<section class="section">
    <div class="container">
        <?php if (!$speakers): ?>
            <p class="empty-state">Speakers will be announced soon.</p>
        <?php else: ?>
            <?php if ($hasDemo): ?>
                <div class="demo-notice" role="note">
                    <p><strong>Demonstration profiles.</strong> Speakers marked “Demo profile” are fictional people and institutions used to illustrate the website. They will be replaced by the confirmed speakers.</p>
                </div>
            <?php endif; ?>
            <ul class="speaker-grid">
                <?php foreach ($speakers as $sp): $name = person_name($sp['prenom'], $sp['nom']); ?>
                    <li class="speaker-card" id="speaker-<?= (int) $sp['id'] ?>" data-reveal>
                        <div class="speaker-top">
                            <div class="speaker-photo-wrap">
                                <?= avatar_html($sp['photo'], $sp['prenom'], $sp['nom'], 'speaker-photo', 96) ?>
                            </div>
                            <div class="speaker-id">
                                <h2 class="speaker-name"><?= e($name) ?></h2>
                                <?php if ($sp['fonction'] !== ''): ?><p class="speaker-role"><?= e($sp['fonction']) ?></p><?php endif; ?>
                                <?php if ($sp['etablissement'] !== ''): ?><p class="speaker-org"><?= e($sp['etablissement']) ?></p><?php endif; ?>
                                <?php if ((int) $sp['est_demo'] === 1): ?><span class="demo-badge">Demo profile</span><?php endif; ?>
                            </div>
                        </div>
                        <div class="speaker-body">
                            <p class="speaker-topic"><span class="meta-label">Talk topic</span><?= e($sp['sujet_intervention']) ?></p>
                            <div class="speaker-bio">
                                <?php foreach (lines($sp['biographie']) as $paragraph): ?>
                                    <p><?= e($paragraph) ?></p>
                                <?php endforeach; ?>
                            </div>
                            <?php if ($sp['sessions']): ?>
                                <ul class="speaker-sessions" aria-label="Sessions of <?= e($name) ?>">
                                    <?php foreach ($sp['sessions'] as $s): ?>
                                        <li><a href="<?= e(url('programme.php')) ?>#session-<?= (int) $s['id'] ?>"><b><?= e(day_short((int) $s['jour'], $conf)) ?> · <?= e(substr($s['heure_debut'], 0, 5)) ?></b><?= e(session_type_label($s['type_session'])) ?> · <?= e($s['salle']) ?></a></li>
                                    <?php endforeach; ?>
                                </ul>
                            <?php endif; ?>
                        </div>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </div>
</section>
<?php require __DIR__ . '/includes/footer.php';
