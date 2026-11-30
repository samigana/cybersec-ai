<?php
/**
 * Venue (§3.4): venue name, full address, conference dates, location on
 * an interactive map and directions links.
 * The map is an OpenStreetMap embed built from the coordinates managed by
 * the organizers (conference_info.latitude / longitude). While the venue
 * is not announced, the page says so instead of showing invented details.
 */
declare(strict_types=1);
require __DIR__ . '/includes/bootstrap.php';

$conf = conference_info();

$venueKnown = venue_is_known($conf);
$address    = trim((string) $conf['adresse']);
$hasCoords  = $conf['latitude'] !== null && $conf['longitude'] !== null;
$mapUrl = $osmLink = $directions = '';
if ($hasCoords) {
    $lat = (float) $conf['latitude'];
    $lon = (float) $conf['longitude'];
    $d = 0.006; // half-size of the visible area, in degrees
    $bbox = sprintf('%.6F,%.6F,%.6F,%.6F', $lon - $d, $lat - $d / 2, $lon + $d, $lat + $d / 2);
    $mapUrl = 'https://www.openstreetmap.org/export/embed.html?bbox=' . rawurlencode($bbox)
            . '&layer=mapnik&marker=' . rawurlencode(sprintf('%.6F,%.6F', $lat, $lon));
    $osmLink = sprintf('https://www.openstreetmap.org/?mlat=%.6F&mlon=%.6F#map=17/%.6F/%.6F', $lat, $lon, $lat, $lon);
    $directions = sprintf('https://www.openstreetmap.org/directions?route=%%3B%.6F%%2C%.6F', $lat, $lon);
}

$pageTitle = 'Venue';
$activeNav = 'venue';
require __DIR__ . '/includes/header.php';
?>
<section class="page-hero">
    <div class="container">
        <span class="eyebrow eyebrow-light">Venue</span>
        <h1>Venue &amp; access</h1>
        <p>Where <?= e($conf['titre']) ?> takes place, and how to get there.</p>
    </div>
</section>

<section class="section">
    <div class="container venue-grid">
        <div class="venue-card">
            <span class="eyebrow">Conference venue</span>
            <h2><?= e(venue_label($conf)) ?></h2>
            <?php if ($venueKnown && $address !== ''): ?>
                <address class="venue-address"><?= nl2br(e($address)) ?></address>
            <?php else: ?>
                <p class="venue-address tba">The venue and its full address will be announced by the organizers.</p>
            <?php endif; ?>

            <ul class="venue-facts">
                <li><span class="meta-label">Dates</span><span><?= e(conference_dates_label($conf)) ?></span></li>
                <li><span class="meta-label">Format</span><span>In-person conference</span></li>
                <li><span class="meta-label">Access</span><span>Practical information is detailed in the <a href="<?= e(url('faq.php')) ?>#faq-access">FAQ</a>.</span></li>
            </ul>

            <?php if ($hasCoords): ?>
                <div class="venue-actions">
                    <a class="btn btn-primary btn-sm" href="<?= e($directions) ?>" target="_blank" rel="noopener noreferrer">Get directions</a>
                    <a class="btn btn-outline btn-sm" href="<?= e($osmLink) ?>" target="_blank" rel="noopener noreferrer">Open the map</a>
                </div>
            <?php endif; ?>
            <p class="venue-faq">Questions about access, parking or accessibility? <a href="<?= e(url('contact.php')) ?>">Contact the organizers</a>.</p>
        </div>

        <div class="map-frame">
            <?php if ($hasCoords): ?>
                <iframe src="<?= e($mapUrl) ?>" title="Interactive map showing the location of <?= e(venue_label($conf)) ?>"
                        loading="lazy" referrerpolicy="no-referrer"></iframe>
            <?php else: ?>
                <div class="map-empty">
                    <strong>Map coming soon</strong>
                    <p>The interactive map will appear here as soon as the official venue is announced.</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</section>
<?php require __DIR__ . '/includes/footer.php';
