<?php
/**
 * Public layout — footer.
 * Optional variable from the including page:
 *   $pageScripts (string[]) — extra JS files under assets/js/
 */
declare(strict_types=1);

$conf        = conference_info();
$pageScripts = $pageScripts ?? [];
$socials     = social_links($conf);
?>
</main>

<footer class="site-footer">
    <div class="container footer-grid">
        <div class="footer-brand">
            <a class="brand" href="<?= e(url('index.php')) ?>">
                <span class="brand-mark" aria-hidden="true"></span>
                <span class="brand-text">
                    <span class="brand-name"><?= brand_html($conf['titre']) ?></span>
                    <?php if ($conf['sous_titre'] !== ''): ?><span class="brand-tagline"><?= e($conf['sous_titre']) ?></span><?php endif; ?>
                </span>
            </a>
            <p class="footer-about"><?= e($conf['theme']) ?></p>
            <p class="footer-meta"><span>Dates</span><span><?= e(conference_dates_label($conf)) ?></span></p>
            <p class="footer-meta"><span>Venue</span><span><?= e(venue_label($conf)) ?></span></p>
        </div>

        <nav aria-label="Footer navigation — conference">
            <p class="footer-label">Conference</p>
            <ul class="footer-links">
                <li><a href="<?= e(url('index.php#about')) ?>">About</a></li>
                <li><a href="<?= e(url('programme.php')) ?>">Program</a></li>
                <li><a href="<?= e(url('intervenants.php')) ?>">Speakers</a></li>
                <li><a href="<?= e(url('lieu.php')) ?>">Venue</a></li>
                <li><a href="<?= e(url('galerie.php')) ?>">Gallery</a></li>
            </ul>
        </nav>

        <nav aria-label="Footer navigation — participants">
            <p class="footer-label">Participants</p>
            <ul class="footer-links">
                <?php if (current_participant() !== null): ?>
                    <li><a href="<?= e(url('compte.php')) ?>">My account</a></li>
                <?php else: ?>
                    <li><a href="<?= e(url('inscription.php')) ?>">Registration</a></li>
                    <li><a href="<?= e(url('connexion.php')) ?>">Participant login</a></li>
                <?php endif; ?>
                <li><a href="<?= e(url('faq.php')) ?>">FAQ</a></li>
                <li><a href="<?= e(url('contact.php')) ?>">Contact</a></li>
                <li><a href="<?= e(url('admin/login.php')) ?>">Organizer area</a></li>
            </ul>
        </nav>

        <div>
            <p class="footer-label">Follow the conference</p>
            <?php if ($socials): ?>
                <ul class="social-links">
                    <?php foreach ($socials as $network => $link): ?>
                        <li><a href="<?= e($link) ?>" target="_blank" rel="noopener noreferrer"><?= e($network) ?></a></li>
                    <?php endforeach; ?>
                </ul>
            <?php else: ?>
                <p>Official accounts will be announced soon.</p>
            <?php endif; ?>
            <?php if ($conf['email_contact'] !== ''): ?>
                <p class="footer-meta"><span>E-mail</span><a href="mailto:<?= e($conf['email_contact']) ?>"><?= e($conf['email_contact']) ?></a></p>
            <?php endif; ?>
        </div>
    </div>
    <div class="container footer-bottom">
        <p>&copy; <?= e(date('Y')) ?> <?= e($conf['titre']) ?> · <?= e($conf['sous_titre']) ?></p>
        <?php if (demo_content_exists()): ?><p>Profiles and sessions marked “Demo” are sample content, pending the official announcement.</p><?php endif; ?>
    </div>
</footer>

<script src="<?= e(asset('js/vendor/jquery-3.7.1.min.js')) ?>"></script>
<script src="<?= e(asset('js/main.js')) ?>"></script>
<?php foreach ($pageScripts as $script): ?>
<script src="<?= e(asset('js/' . $script)) ?>"></script>
<?php endforeach; ?>
</body>
</html>
