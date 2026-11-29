<?php
/**
 * Home page / conference description (§3.1).
 */
declare(strict_types=1);
require __DIR__ . '/includes/bootstrap.php';

$conf = conference_info();
$team = get_team();

$startIso = '';
$endIso   = '';
if (!empty($conf['date_debut'])) {
    $startIso = date_create($conf['date_debut'])->format(DATE_ATOM);
    $endIso   = !empty($conf['date_fin']) ? date_create($conf['date_fin'])->format(DATE_ATOM) : '';
}

$pageTitle = 'Home';
$activeNav = 'home';
require __DIR__ . '/includes/header.php';
?>
<section class="hero">
    <div class="container hero-grid">
        <div class="hero-copy">
            <span class="eyebrow eyebrow-light"><?= e($conf['theme']) ?></span>
            <h1><?= e($conf['titre']) ?></h1>
            <ul class="hero-facts">
                <li>
                    <span class="hero-fact-label">Dates</span>
                    <span><?= e(conference_dates_label($conf)) ?></span>
                </li>
                <li>
                    <span class="hero-fact-label">Venue</span>
                    <a href="<?= e(url('lieu.php')) ?>"><?= e($conf['lieu_nom']) ?></a>
                </li>
            </ul>
            <div class="hero-actions">
                <a class="btn btn-primary" href="<?= e(url('inscription.php')) ?>">Register now</a>
                <a class="btn btn-ghost-light" href="<?= e(url('programme.php')) ?>">View the program</a>
            </div>
        </div>

        <div class="countdown-card" id="countdown"
             data-start="<?= e($startIso) ?>" data-end="<?= e($endIso) ?>">
            <p class="countdown-title">Conference starts in</p>
            <?php if ($startIso === ''): ?>
                <p class="countdown-status">Dates to be announced</p>
            <?php else: ?>
                <div class="countdown-units" aria-hidden="true">
                    <div class="countdown-unit"><span class="countdown-value" data-unit="days">–</span><span class="countdown-label">Days</span></div>
                    <div class="countdown-unit"><span class="countdown-value" data-unit="hours">–</span><span class="countdown-label">Hours</span></div>
                    <div class="countdown-unit"><span class="countdown-value" data-unit="minutes">–</span><span class="countdown-label">Minutes</span></div>
                </div>
                <p class="countdown-status visually-hidden"></p>
                <p class="countdown-date"><?= e(format_date($conf['date_debut'], 'l j F Y · H:i')) ?></p>
            <?php endif; ?>
        </div>
    </div>
</section>

<section class="section" id="about">
    <div class="container about-grid">
        <div>
            <span class="eyebrow">About the conference</span>
            <h2>Overview</h2>
        </div>
        <div class="prose">
            <?php foreach (lines($conf['description']) as $paragraph): ?>
                <p class="lead"><?= e($paragraph) ?></p>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<section class="section section-soft" id="context">
    <div class="container">
        <div class="section-head">
            <span class="eyebrow">Context</span>
            <h2>Why this conference</h2>
        </div>
        <div class="prose prose-wide">
            <?php foreach (lines($conf['contexte']) as $paragraph): ?>
                <p><?= e($paragraph) ?></p>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<section class="section" id="objectives">
    <div class="container">
        <div class="info-grid">
            <article class="info-card">
                <span class="info-icon info-icon-target" aria-hidden="true"></span>
                <h3>Scientific &amp; educational objectives</h3>
                <ul class="check-list">
                    <?php foreach (lines($conf['objectifs']) as $item): ?>
                        <li><?= e($item) ?></li>
                    <?php endforeach; ?>
                </ul>
            </article>
            <article class="info-card">
                <span class="info-icon info-icon-people" aria-hidden="true"></span>
                <h3>Target audience</h3>
                <ul class="check-list">
                    <?php foreach (lines($conf['public_cible']) as $item): ?>
                        <li><?= e($item) ?></li>
                    <?php endforeach; ?>
                </ul>
            </article>
        </div>
    </div>
</section>

<section class="section section-dark" id="topics">
    <div class="container">
        <div class="section-head">
            <span class="eyebrow eyebrow-light">Topics</span>
            <h2>Topics covered</h2>
        </div>
        <ul class="topic-list">
            <?php foreach (lines($conf['thematiques']) as $topic): ?>
                <li><?= e($topic) ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
</section>

<section class="section" id="team">
    <div class="container">
        <div class="section-head">
            <span class="eyebrow">Organizing team</span>
            <h2>The people behind <?= e($conf['titre']) ?></h2>
        </div>
        <?php if (!$team): ?>
            <p class="empty-state">The organizing team will be presented here soon.</p>
        <?php else: ?>
            <ul class="people-grid">
                <?php foreach ($team as $member): $photo = photo_url($member['photo']); ?>
                    <li class="person-card">
                        <?php if ($photo): ?>
                            <img class="person-photo" src="<?= e($photo) ?>" alt="<?= e(person_name($member['prenom'], $member['nom'])) ?>" loading="lazy" width="120" height="120">
                        <?php else: ?>
                            <span class="person-photo person-initials" aria-hidden="true"><?= e(initials($member['prenom'], $member['nom'])) ?></span>
                        <?php endif; ?>
                        <h3 class="person-name"><?= e(person_name($member['prenom'], $member['nom'])) ?></h3>
                        <?php if ($member['fonction'] !== ''): ?>
                            <p class="person-role"><?= e($member['fonction']) ?></p>
                        <?php endif; ?>
                        <?php if ($member['etablissement'] !== ''): ?>
                            <p class="person-org"><?= e($member['etablissement']) ?></p>
                        <?php endif; ?>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </div>
</section>

<section class="cta-band">
    <div class="container cta-inner">
        <div>
            <h2>Join <?= e($conf['titre']) ?></h2>
            <p>Places are limited. Secure yours by registering online.</p>
        </div>
        <a class="btn btn-primary" href="<?= e(url('inscription.php')) ?>">Register</a>
    </div>
</section>
<?php
$pageScripts = ['countdown.js'];
require __DIR__ . '/includes/footer.php';
