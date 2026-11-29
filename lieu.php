<?php
/**
 * Venue (§3.4): venue name, full address, location on a map.
 * The map is an OpenStreetMap embed built from the coordinates managed
 * by the organizers (conference_info.latitude / longitude).
 */
declare(strict_types=1);
require __DIR__ . '/includes/bootstrap.php';

$conf = conference_info();

$hasCoords = $conf['latitude'] !== null && $conf['longitude'] !== null;
$mapUrl = $osmLink = '';
if ($hasCoords) {
    $lat = (float) $conf['latitude'];
    $lon = (float) $conf['longitude'];
    $d = 0.006; // half-size of the visible area, in degrees
    $bbox = sprintf('%.6F,%.6F,%.6F,%.6F', $lon - $d, $lat - $d / 2, $lon + $d, $lat + $d / 2);
    $mapUrl = 'https://www.openstreetmap.org/export/embed.html?bbox=' . rawurlencode($bbox)
            . '&layer=mapnik&marker=' . rawurlencode(sprintf('%.6F,%.6F', $lat, $lon));
    $osmLink = sprintf('https://www.openstreetmap.org/?mlat=%.6F&mlon=%.6F#map=17/%.6F/%.6F', $lat, $lon, $lat, $lon);
}

$pageTitle = 'Venue';
$activeNav = 'venue';
require __DIR__ . '/includes/header.php';
?>
<section class="page-hero">
    <div class="container">
        <span class="eyebrow eyebrow-light">Venue</span>
        <h1>Getting there</h1>
        <p>Where <?= e($conf['titre']) ?> takes place.</p>
    </div>
</section>

<section class="section">
    <div class="container venue-grid">
        <div class="venue-card">
            <span class="eyebrow">Conference venue</span>
            <h2><?= e($conf['lieu_nom']) ?></h2>
            <address class="venue-address"><?= nl2br(e($conf['adresse'])) ?></address>
            <p class="venue-dates"><span class="meta-label">Dates</span> <?= e(conference_dates_label($conf)) ?></p>
            <?php if ($hasCoords): ?>
                <a class="btn btn-outline btn-sm" href="<?= e($osmLink) ?>" target="_blank" rel="noopener noreferrer">Open in OpenStreetMap</a>
            <?php endif; ?>
            <p class="venue-faq">Practical questions about access? See the <a href="<?= e(url('faq.php')) ?>">FAQ</a>.</p>
        </div>

        <div class="map-frame">
            <?php if ($hasCoords): ?>
                <iframe src="<?= e($mapUrl) ?>" title="Map showing the location of <?= e($conf['lieu_nom']) ?>"
                        loading="lazy" referrerpolicy="no-referrer"></iframe>
            <?php else: ?>
                <div class="map-empty">
                    <p>The map location will be published soon.</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</section>
<?php require __DIR__ . '/includes/footer.php';
