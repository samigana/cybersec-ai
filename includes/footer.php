<?php
/**
 * Public layout — footer.
 * Optional variable from the including page:
 *   $pageScripts (string[]) — extra JS files under assets/js/
 */
declare(strict_types=1);

$conf        = conference_info();
$pageScripts = $pageScripts ?? [];
?>
</main>

<footer class="site-footer">
    <div class="container footer-grid">
        <div>
            <p class="footer-title"><?= e($conf['titre']) ?></p>
            <p class="footer-meta"><?= e(conference_dates_label($conf)) ?></p>
            <p class="footer-meta"><?= e($conf['lieu_nom']) ?></p>
        </div>

        <nav aria-label="Footer navigation">
            <ul class="footer-links">
                <li><a href="<?= e(url('programme.php')) ?>">Program</a></li>
                <li><a href="<?= e(url('intervenants.php')) ?>">Speakers</a></li>
                <li><a href="<?= e(url('inscription.php')) ?>">Registration</a></li>
                <li><a href="<?= e(url('contact.php')) ?>">Contact</a></li>
            </ul>
        </nav>

        <div>
            <p class="footer-label">Follow the conference</p>
            <ul class="social-links">
                <?php foreach ((array) config('social', []) as $network => $link): ?>
                    <li><a href="<?= e($link) ?>" target="_blank" rel="noopener noreferrer"><?= e($network) ?></a></li>
                <?php endforeach; ?>
            </ul>
        </div>
    </div>
    <div class="container footer-bottom">
        <p>&copy; <?= e(date('Y')) ?> <?= e($conf['titre']) ?></p>
        <p><a href="<?= e(url('admin/login.php')) ?>">Organizer area</a></p>
    </div>
</footer>

<script src="<?= e(asset('js/vendor/jquery-3.7.1.min.js')) ?>"></script>
<script src="<?= e(asset('js/main.js')) ?>"></script>
<?php foreach ($pageScripts as $script): ?>
<script src="<?= e(asset('js/' . $script)) ?>"></script>
<?php endforeach; ?>
</body>
</html>
