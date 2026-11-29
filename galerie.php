<?php
/**
 * Photo gallery (§3.6): responsive grid of conference photos with captions.
 * Photos are static files in assets/img/gallery/ (managing them from the
 * organizer area is not required by the specification).
 *
 * To publish real photos: copy the files into assets/img/gallery/ and edit
 * the list below (file name, caption, alternative text).
 */
declare(strict_types=1);
require __DIR__ . '/includes/bootstrap.php';

$photos = [
    ['file' => 'placeholder-1.svg', 'caption' => '[Placeholder] Caption for photo 1', 'alt' => 'Photo placeholder 1'],
    ['file' => 'placeholder-2.svg', 'caption' => '[Placeholder] Caption for photo 2', 'alt' => 'Photo placeholder 2'],
    ['file' => 'placeholder-3.svg', 'caption' => '[Placeholder] Caption for photo 3', 'alt' => 'Photo placeholder 3'],
    ['file' => 'placeholder-4.svg', 'caption' => '[Placeholder] Caption for photo 4', 'alt' => 'Photo placeholder 4'],
    ['file' => 'placeholder-5.svg', 'caption' => '[Placeholder] Caption for photo 5', 'alt' => 'Photo placeholder 5'],
    ['file' => 'placeholder-6.svg', 'caption' => '[Placeholder] Caption for photo 6', 'alt' => 'Photo placeholder 6'],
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
        <h1>Photo gallery</h1>
        <p>Moments from the conference.</p>
    </div>
</section>

<section class="section">
    <div class="container">
        <?php if (!$photos): ?>
            <p class="empty-state">Photos will be published soon.</p>
        <?php else: ?>
            <ul class="gallery-grid">
                <?php foreach ($photos as $photo): ?>
                    <li>
                        <figure class="gallery-item">
                            <img src="<?= e(asset('img/gallery/' . basename($photo['file']))) ?>" alt="<?= e($photo['alt']) ?>"
                                 loading="lazy" width="1200" height="800">
                            <figcaption><?= e($photo['caption']) ?></figcaption>
                        </figure>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </div>
</section>
<?php require __DIR__ . '/includes/footer.php';
