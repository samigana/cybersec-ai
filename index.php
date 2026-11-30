<?php
/**
 * Home page / conference description (§3.1).
 * Everything shown here comes from the database and is editable in the
 * organizer area; unknown details are displayed as "To be announced".
 */
declare(strict_types=1);
require __DIR__ . '/includes/bootstrap.php';

$conf     = conference_info();
$team     = get_team();
$featured = get_featured_speakers(4);
$counts   = public_counts();
$capacity = capacity_status();

$startIso = '';
$endIso   = '';
if (!empty($conf['date_debut'])) {
    $startIso = date_create($conf['date_debut'])->format(DATE_ATOM);
    $endIso   = !empty($conf['date_fin']) ? date_create($conf['date_fin'])->format(DATE_ATOM) : '';
}

$contextParagraphs = lines($conf['contexte']);

$formats = [
    ['Keynotes', 'Plenary talks that set the scene on AI-driven threats and the future of cyber defense.',
        '<circle cx="22" cy="14" r="7"/><path d="M8 38c2-8 8-12 14-12s12 4 14 12"/>'],
    ['Technical talks', 'Research results and field experience on detection, forensics, cloud and network security.',
        '<rect x="6" y="8" width="32" height="22" rx="3"/><path d="M16 38h12M22 30v8M12 22l6-6 5 4 9-8"/>'],
    ['Hands-on workshops', 'Guided labs in isolated environments: ethical hacking, detection engineering and incident response.',
        '<path d="M8 12h28v20H8z"/><path d="m14 20 4 3-4 3M21 27h8"/>'],
    ['Panels & networking', 'Open debates between academia and industry, plus time to meet speakers and peers.',
        '<circle cx="12" cy="16" r="5"/><circle cx="32" cy="16" r="5"/><path d="M3 34c1-6 5-9 9-9s8 3 9 9M23 34c1-6 5-9 9-9s8 3 9 9"/>'],
];

$pageTitle = 'Home';
$activeNav = 'home';
require __DIR__ . '/includes/header.php';
?>
<section class="hero" aria-labelledby="hero-title">
    <div class="hero-visual" aria-hidden="true"></div>
    <div class="container hero-grid">
        <div class="hero-copy">
            <p class="hero-kicker"><span class="hero-kicker-dot" aria-hidden="true"></span>International conference · Cybersecurity &amp; Artificial Intelligence</p>
            <h1 id="hero-title"><span class="text-gradient"><?= e($conf['titre']) ?></span></h1>
            <?php if ($conf['sous_titre'] !== ''): ?>
                <p class="hero-subtitle"><?= e($conf['sous_titre']) ?></p>
            <?php endif; ?>
            <p class="hero-theme"><strong>Official theme:</strong> “<?= e($conf['theme']) ?>”</p>
            <ul class="hero-facts">
                <li>
                    <span class="hero-fact-label">Dates</span>
                    <span><?= e(conference_dates_label($conf)) ?></span>
                </li>
                <li>
                    <span class="hero-fact-label">Venue</span>
                    <a href="<?= e(url('lieu.php')) ?>"><?= e(venue_label($conf)) ?></a>
                </li>
            </ul>
            <div class="hero-actions">
                <?php [$ctaHref, $ctaLabel] = register_cta(); ?>
                <a class="btn btn-primary btn-lg btn-arrow" href="<?= e($ctaHref) ?>"><?= e($ctaLabel) ?></a>
                <a class="btn btn-ghost-light btn-lg" href="<?= e(url('programme.php')) ?>">View program</a>
            </div>
        </div>

        <div class="countdown-card" id="countdown" data-start="<?= e($startIso) ?>" data-end="<?= e($endIso) ?>">
            <?php if ($startIso === ''): ?>
                <p class="countdown-title">Countdown</p>
                <div class="countdown-tba">
                    <span class="countdown-tba-value">Dates to be announced</span>
                    <p>The countdown starts as soon as the official dates are published.</p>
                    <div class="countdown-tba-grid" aria-hidden="true">
                        <div><b>--</b><span>Days</span></div>
                        <div><b>--</b><span>Hours</span></div>
                        <div><b>--</b><span>Minutes</span></div>
                    </div>
                </div>
            <?php else: ?>
                <p class="countdown-title"><span class="live-dot" aria-hidden="true"></span> Conference starts in</p>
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

<section class="highlights" aria-label="Conference highlights">
    <div class="container">
        <ul class="highlight-grid">
            <li class="highlight">
                <span class="highlight-value"><?= $counts['speakers'] ?: '—' ?></span>
                <span class="highlight-label">Speakers</span>
                <span class="highlight-text">Researchers and practitioners from academia and industry</span>
            </li>
            <li class="highlight">
                <span class="highlight-value"><?= $counts['sessions'] ?: '—' ?></span>
                <span class="highlight-label">Sessions</span>
                <span class="highlight-text">Keynotes, talks, workshops and panels<?= $counts['days'] > 0 ? ' over ' . $counts['days'] . ' day' . ($counts['days'] > 1 ? 's' : '') : '' ?></span>
            </li>
            <li class="highlight">
                <span class="highlight-value"><?= count(lines($conf['thematiques'])) ?></span>
                <span class="highlight-label">Topics</span>
                <span class="highlight-text">From AI-powered threats to Zero Trust and digital trust</span>
            </li>
            <li class="highlight">
                <span class="highlight-value"><?= (int) $capacity['remaining'] ?><small>/<?= (int) $capacity['capacity'] ?></small></span>
                <span class="highlight-label">Places available</span>
                <span class="highlight-text"><?= $capacity['full'] ? 'Full — registrations join the waiting list' : 'Limited capacity — register early' ?></span>
            </li>
        </ul>
    </div>
</section>

<section class="section" id="about">
    <div class="container about-grid">
        <figure class="about-media" data-reveal>
            <img src="<?= e(asset('img/gallery/ai-neural-network.svg')) ?>" alt="Illustration of a neural network analysing security data" width="1200" height="800" loading="lazy">
            <figcaption>AI is now on both sides of the security battle.</figcaption>
        </figure>
        <div data-reveal>
            <span class="eyebrow">About the conference</span>
            <h2>Where artificial intelligence meets cyber defense</h2>
            <div class="prose">
                <?php foreach (lines($conf['description']) as $i => $paragraph): ?>
                    <p<?= $i === 0 ? ' class="lead"' : '' ?>><?= e($paragraph) ?></p>
                <?php endforeach; ?>
            </div>
            <div class="section-actions">
                <a class="btn btn-outline" href="<?= e(url('programme.php')) ?>">Explore the program</a>
                <a class="btn btn-outline" href="<?= e(url('intervenants.php')) ?>">Meet the speakers</a>
            </div>
        </div>
    </div>
</section>

<?php if ($contextParagraphs): ?>
<section class="section section-soft section-grid-bg" id="context">
    <div class="container">
        <div class="section-head" data-reveal>
            <span class="eyebrow">Context</span>
            <h2>Why this conference, why now</h2>
        </div>
        <div class="context-grid">
            <?php foreach ($contextParagraphs as $i => $paragraph): ?>
                <article class="card context-card" data-reveal>
                    <span class="context-index"><?= sprintf('%02d', $i + 1) ?> /</span>
                    <p><?= e($paragraph) ?></p>
                </article>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<?php endif; ?>

<section class="section" id="objectives">
    <div class="container">
        <div class="section-head" data-reveal>
            <span class="eyebrow">Objectives &amp; audience</span>
            <h2>What CYBERSEC AI aims to achieve — and for whom</h2>
        </div>
        <div class="info-grid">
            <article class="info-card" data-reveal>
                <span class="info-icon info-icon-target" aria-hidden="true"></span>
                <h3>Scientific &amp; educational objectives</h3>
                <ul class="check-list">
                    <?php foreach (lines($conf['objectifs']) as $item): ?>
                        <li><?= e($item) ?></li>
                    <?php endforeach; ?>
                </ul>
            </article>
            <article class="info-card" data-reveal>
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
        <div class="section-head" data-reveal>
            <span class="eyebrow eyebrow-light">Topics</span>
            <h2>Topics covered</h2>
            <p>Ten tracks spanning research, operations and governance.</p>
        </div>
        <ul class="topic-list" data-reveal>
            <?php foreach (lines($conf['thematiques']) as $topic): ?>
                <li><?= e($topic) ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
</section>

<section class="section" id="highlights">
    <div class="container">
        <div class="section-head" data-reveal>
            <span class="eyebrow">Conference highlights</span>
            <h2>Formats designed for learning and exchange</h2>
        </div>
        <ul class="format-grid">
            <?php foreach ($formats as [$title, $text, $icon]): ?>
                <li class="card format-card" data-reveal>
                    <svg class="format-icon" viewBox="0 0 44 44" fill="none" stroke="#22d3ee" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><?= $icon ?></svg>
                    <h3><?= e($title) ?></h3>
                    <p><?= e($text) ?></p>
                </li>
            <?php endforeach; ?>
        </ul>
    </div>
</section>

<section class="section section-soft" id="speakers">
    <div class="container">
        <div class="section-head-row" data-reveal>
            <div class="section-head">
                <span class="eyebrow">Featured speakers</span>
                <h2>Voices from research and the field</h2>
            </div>
            <a class="btn btn-outline btn-arrow" href="<?= e(url('intervenants.php')) ?>">All speakers</a>
        </div>
        <?php if (!$featured): ?>
            <p class="empty-state">Speakers will be announced soon.</p>
        <?php else: ?>
            <ul class="featured-grid">
                <?php foreach ($featured as $sp): ?>
                    <li data-reveal>
                        <a class="featured-card" href="<?= e(url('intervenants.php')) ?>#speaker-<?= (int) $sp['id'] ?>">
                            <?= avatar_html($sp['photo'], $sp['prenom'], $sp['nom'], 'featured-photo', 400) ?>
                            <span class="featured-body">
                                <span class="featured-name"><?= e(person_name($sp['prenom'], $sp['nom'])) ?></span>
                                <span class="featured-role"><?= e(role_line($sp['fonction'], $sp['etablissement'])) ?></span>
                                <span class="featured-topic"><?= e($sp['sujet_intervention']) ?></span>
                                <?php if ((int) $sp['est_demo'] === 1): ?><span class="demo-badge">Demo profile</span><?php endif; ?>
                            </span>
                        </a>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </div>
</section>

<section class="section" id="team">
    <div class="container">
        <div class="section-head" data-reveal>
            <span class="eyebrow">Organizing team</span>
            <h2>The people behind <?= e($conf['titre']) ?></h2>
        </div>
        <?php if (!$team): ?>
            <p class="empty-state">The organizing team will be presented here soon.</p>
        <?php else: ?>
            <ul class="people-grid">
                <?php foreach ($team as $member): ?>
                    <li class="person-card" data-reveal>
                        <?php if ((int) $member['est_demo'] === 1): ?><span class="demo-badge">Demo</span><?php endif; ?>
                        <?= avatar_html($member['photo'], $member['prenom'], $member['nom'], 'person-photo', 120) ?>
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

<section class="cta-band" aria-labelledby="cta-title">
    <div class="container">
        <div class="cta-inner" data-reveal>
            <div>
                <h2 id="cta-title">Secure your place at <?= e($conf['titre']) ?></h2>
                <p>Registration is open to students, professionals and academics. Choose your sessions and submit your registration in a few minutes.</p>
                <p class="cta-meta">
                    <span>Remaining places: <b><?= (int) $capacity['remaining'] ?></b> / <?= (int) $capacity['capacity'] ?></span>
                    <span><?= e(conference_dates_label($conf)) ?></span>
                </p>
            </div>
            <?php [$ctaHref, $ctaLabel] = register_cta($capacity['full'] ? 'Join the waiting list' : 'Register now'); ?>
            <a class="btn btn-primary btn-lg btn-arrow" href="<?= e($ctaHref) ?>"><?= e($ctaLabel) ?></a>
        </div>
    </div>
</section>
<?php
$pageScripts = ['countdown.js'];
require __DIR__ . '/includes/footer.php';
