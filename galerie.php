<?php
/**
 * Photo gallery (§3.6): responsive grid of images with captions, category
 * filter and an accessible lightbox (assets/js/gallery.js).
 * Images are static files in assets/img/gallery/ (managing them from the
 * organizer area is not required by the specification).
 *
 * To publish real conference photos: copy the files into
 * assets/img/gallery/ and edit the list below (file, caption, alt text,
 * category). JPG, PNG, WebP and SVG files are supported.
 */
declare(strict_types=1);
require __DIR__ . '/includes/bootstrap.php';

$conf = conference_info();

$categories = ['ai' => 'Artificial intelligence', 'defense' => 'Digital defense', 'threats' => 'Threats & investigation'];

$photos = [
    ['file' => 'ai-neural-network.svg',          'cat' => 'ai',      'caption' => 'Machine learning models analysing security telemetry in real time.', 'alt' => 'Glowing neural network with layers of connected nodes'],
    ['file' => 'threat-detection-radar.svg',     'cat' => 'threats', 'caption' => 'AI-assisted threat detection flags anomalies among normal activity.', 'alt' => 'Radar screen with cyan signals and red anomaly markers'],
    ['file' => 'zero-trust-architecture.svg',    'cat' => 'defense', 'caption' => 'Zero Trust: verify identity, enforce least privilege, segment everything.', 'alt' => 'Shield with a padlock surrounded by hexagonal security layers'],
    ['file' => 'global-network-security.svg',    'cat' => 'defense', 'caption' => 'Protecting global networks and the data flows that connect them.', 'alt' => 'Globe with glowing connections between cities'],
    ['file' => 'security-operations-center.svg', 'cat' => 'defense', 'caption' => 'Inside a security operations center: events, alerts and detection coverage.', 'alt' => 'Security dashboard with charts, alert levels and live detections'],
    ['file' => 'digital-forensics.svg',          'cat' => 'threats', 'caption' => 'Digital forensics: reconstructing the timeline of an incident.', 'alt' => 'Fingerprint pattern examined with a magnifying glass'],
    ['file' => 'ethical-hacking-lab.svg',        'cat' => 'threats', 'caption' => 'Ethical hacking lab — authorized testing, responsible disclosure.', 'alt' => 'Terminal window showing a penetration-testing session'],
    ['file' => 'cloud-security.svg',             'cat' => 'defense', 'caption' => 'Cloud security: securing workloads from configuration to runtime.', 'alt' => 'Cloud protected by a padlock and connected to servers'],
    ['file' => 'data-privacy-encryption.svg',    'cat' => 'ai',      'caption' => 'Data privacy and encryption — the foundations of digital trust.', 'alt' => 'Encryption key over streams of binary data'],
];

// Only list files that actually exist.
$photos = array_values(array_filter(
    $photos,
    static fn (array $p) => is_file(APP_ROOT . '/assets/img/gallery/' . basename($p['file']))
));

$pageTitle = 'Gallery';
$activeNav = 'gallery';
require __DIR__ . '/includes/header.php';
?>
<section class="page-hero">
    <div class="container">
        <span class="eyebrow eyebrow-light">Gallery</span>
        <h1>Gallery</h1>
        <p>Artificial intelligence, digital defense and the threats we face — the themes of <?= e($conf['titre']) ?> in images.</p>
    </div>
</section>

<section class="section">
    <div class="container">
        <?php if (!$photos): ?>
            <p class="empty-state">Photos will be published soon.</p>
        <?php else: ?>
            <div class="gallery-filters" role="group" aria-label="Filter images by category" hidden>
                <button type="button" data-filter="all" aria-pressed="true">All</button>
                <?php foreach ($categories as $key => $label): ?>
                    <button type="button" data-filter="<?= e($key) ?>" aria-pressed="false"><?= e($label) ?></button>
                <?php endforeach; ?>
            </div>

            <ul class="gallery-grid" id="gallery">
                <?php foreach ($photos as $i => $photo): $src = asset('img/gallery/' . basename($photo['file'])); ?>
                    <li data-category="<?= e($photo['cat']) ?>">
                        <figure class="gallery-item">
                            <a class="gallery-open" href="<?= e($src) ?>" data-index="<?= $i ?>"
                               data-caption="<?= e($photo['caption']) ?>" aria-label="Enlarge: <?= e($photo['alt']) ?>">
                                <img src="<?= e($src) ?>" alt="<?= e($photo['alt']) ?>" loading="lazy" width="1200" height="800">
                            </a>
                            <figcaption><span><?= e($categories[$photo['cat']] ?? '') ?></span><?= e($photo['caption']) ?></figcaption>
                        </figure>
                    </li>
                <?php endforeach; ?>
            </ul>
            <p class="form-note gallery-note">Illustrations for the conference themes. Photos of the event will be added after the conference.</p>

            <div class="lightbox" id="lightbox" role="dialog" aria-modal="true" aria-label="Image viewer" hidden>
                <button type="button" class="lightbox-btn lightbox-close" aria-label="Close (Esc)">&times;</button>
                <button type="button" class="lightbox-btn lightbox-prev" aria-label="Previous image">&#8249;</button>
                <figure class="lightbox-figure">
                    <img src="" alt="">
                    <figcaption class="lightbox-caption"><span class="lightbox-counter"></span><span class="lightbox-text"></span></figcaption>
                </figure>
                <button type="button" class="lightbox-btn lightbox-next" aria-label="Next image">&#8250;</button>
            </div>
        <?php endif; ?>
    </div>
</section>
<?php
$pageScripts = ['gallery.js'];
require __DIR__ . '/includes/footer.php';
