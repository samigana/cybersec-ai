<?php
/**
 * Speakers (§3.3): photo, name, short biography, talk topic.
 */
declare(strict_types=1);
require __DIR__ . '/includes/bootstrap.php';

$speakers = get_speakers();

$pageTitle = 'Speakers';
$activeNav = 'speakers';
require __DIR__ . '/includes/header.php';
?>
<section class="page-hero">
    <div class="container">
        <span class="eyebrow eyebrow-light">Speakers</span>
        <h1>Our speakers</h1>
        <p>Researchers, practitioners and educators sharing their work.</p>
    </div>
</section>

<section class="section">
    <div class="container">
        <?php if (!$speakers): ?>
            <p class="empty-state">Speakers will be announced soon.</p>
        <?php else: ?>
            <ul class="speaker-grid">
                <?php foreach ($speakers as $sp): $photo = photo_url($sp['photo']); $name = person_name($sp['prenom'], $sp['nom']); ?>
                    <li class="speaker-card" id="speaker-<?= (int) $sp['id'] ?>">
                        <div class="speaker-photo-wrap">
                            <?php if ($photo): ?>
                                <img class="speaker-photo" src="<?= e($photo) ?>" alt="Portrait of <?= e($name) ?>" loading="lazy" width="400" height="400">
                            <?php else: ?>
                                <span class="speaker-photo speaker-initials" aria-hidden="true"><?= e(initials($sp['prenom'], $sp['nom'])) ?></span>
                            <?php endif; ?>
                        </div>
                        <div class="speaker-body">
                            <h2 class="speaker-name"><?= e($name) ?></h2>
                            <p class="speaker-topic"><span class="meta-label">Talk</span> <?= e($sp['sujet_intervention']) ?></p>
                            <div class="speaker-bio">
                                <?php foreach (lines($sp['biographie']) as $paragraph): ?>
                                    <p><?= e($paragraph) ?></p>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </div>
</section>
<?php require __DIR__ . '/includes/footer.php';
