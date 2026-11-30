<?php
/**
 * Contact page (§3.7): contact form + official social media links.
 * Messages are validated in PHP and saved in messages_contact (bonus §3.11).
 */
declare(strict_types=1);
require __DIR__ . '/includes/bootstrap.php';

$conf    = conference_info();
$errors  = [];      // field => message (filled by server-side validation)
$old     = [];      // previously submitted values
$success = false;

if (is_post()) {
    if (post_body_too_large()) {
        $errors['_form'] = 'The submitted data is too large.';
    } elseif (!csrf_is_valid()) {
        $errors['_form'] = 'Your form session has expired. Please submit the form again.';
    } else {
        $old = [
            'nom'     => clean_text(post_string('nom')),
            'email'   => clean_text(post_string('email')),
            'sujet'   => clean_text(post_string('sujet')),
            'message' => clean_text(post_string('message'), true),
        ];
        if ($e = validate_person_name($old['nom'], 'Name', 150)) {
            $errors['nom'] = $e;
        }
        if ($e = validate_email($old['email'], 'E-mail address')) {
            $errors['email'] = $e;
        }
        if ($e = length_error($old['sujet'], 'Subject', 3, 200)) {
            $errors['sujet'] = $e;
        }
        if ($e = length_error($old['message'], 'Message', 10, 5000)) {
            $errors['message'] = $e;
        }

        if (!$errors) {
            db()->prepare('INSERT INTO messages_contact (nom, email, sujet, message) VALUES (?, ?, ?, ?)')
                ->execute([$old['nom'], $old['email'], $old['sujet'], $old['message']]);
            $_SESSION['contact_sent'] = true;
            csrf_rotate();
            redirect('contact.php?sent=1');
        }
    }
} elseif (isset($_GET['sent']) && !empty($_SESSION['contact_sent'])) {
    unset($_SESSION['contact_sent']);
    $success = true;
}

$val = static fn (string $k): string => (string) ($old[$k] ?? '');
$err = static fn (string $k): string => (string) ($errors[$k] ?? '');

$pageTitle = 'Contact';
$activeNav = 'contact';
require __DIR__ . '/includes/header.php';
?>
<section class="page-hero">
    <div class="container">
        <span class="eyebrow eyebrow-light">Contact</span>
        <h1>Contact the organizers</h1>
        <p>A question about <?= e($conf['titre']) ?>? Send us a message.</p>
    </div>
</section>

<section class="section">
    <div class="container contact-grid">
        <div class="form-card">
            <?php if ($success): ?>
                <div class="alert alert-success" role="status">
                    <p><strong>Thank you, your message has been sent.</strong> The organizers will reply by e-mail.</p>
                </div>
            <?php endif; ?>
            <?php if ($errors): ?>
                <div class="alert alert-error" role="alert">
                    <p><strong>Your message could not be sent.</strong> Please correct the highlighted fields.</p>
                    <?php if (!empty($errors['_form'])): ?><p><?= e($errors['_form']) ?></p><?php endif; ?>
                </div>
            <?php endif; ?>

            <form method="post" action="<?= e(url('contact.php')) ?>" data-validate class="form" id="contact-form">
                <?= csrf_field() ?>

                <div class="form-row">
                    <div class="field<?= $err('nom') ? ' has-error' : '' ?>">
                        <label for="c-nom">Name <span class="req" aria-hidden="true">*</span></label>
                        <input type="text" id="c-nom" name="nom" required maxlength="150" minlength="2" autocomplete="name"
                               data-label="Name" data-rule="name" value="<?= e($val('nom')) ?>"
                               aria-describedby="c-nom-error"<?= $err('nom') ? ' class="is-invalid" aria-invalid="true"' : '' ?>>
                        <p class="field-error" id="c-nom-error"><?= e($err('nom')) ?></p>
                    </div>
                    <div class="field<?= $err('email') ? ' has-error' : '' ?>">
                        <label for="c-email">E-mail address <span class="req" aria-hidden="true">*</span></label>
                        <input type="email" id="c-email" name="email" required maxlength="190" autocomplete="email"
                               data-label="E-mail address" value="<?= e($val('email')) ?>"
                               aria-describedby="c-email-error"<?= $err('email') ? ' class="is-invalid" aria-invalid="true"' : '' ?>>
                        <p class="field-error" id="c-email-error"><?= e($err('email')) ?></p>
                    </div>
                </div>

                <div class="field<?= $err('sujet') ? ' has-error' : '' ?>">
                    <label for="c-sujet">Subject <span class="req" aria-hidden="true">*</span></label>
                    <input type="text" id="c-sujet" name="sujet" required maxlength="200" minlength="3"
                           data-label="Subject" value="<?= e($val('sujet')) ?>"
                           aria-describedby="c-sujet-error"<?= $err('sujet') ? ' class="is-invalid" aria-invalid="true"' : '' ?>>
                    <p class="field-error" id="c-sujet-error"><?= e($err('sujet')) ?></p>
                </div>

                <div class="field<?= $err('message') ? ' has-error' : '' ?>">
                    <label for="c-message">Message <span class="req" aria-hidden="true">*</span></label>
                    <textarea id="c-message" name="message" required rows="7" minlength="10" maxlength="5000"
                              data-label="Message" aria-describedby="c-message-hint c-message-error"<?= $err('message') ? ' class="is-invalid" aria-invalid="true"' : '' ?>><?= e($val('message')) ?></textarea>
                    <p class="field-hint" id="c-message-hint">10 to 5,000 characters.</p>
                    <p class="field-error" id="c-message-error"><?= e($err('message')) ?></p>
                </div>

                <p class="form-note"><span class="req" aria-hidden="true">*</span> Required fields</p>
                <button type="submit" class="btn btn-primary">Send message</button>
            </form>
        </div>

        <aside class="contact-aside">
            <div class="aside-card">
                <h2>Conference information</h2>
                <ul class="contact-points">
                    <li><span class="meta-label">Dates</span><span><?= e(conference_dates_label($conf)) ?></span></li>
                    <li><span class="meta-label">Venue</span><a href="<?= e(url('lieu.php')) ?>"><?= e(venue_label($conf)) ?></a></li>
                    <?php if ($conf['email_contact'] !== ''): ?>
                        <li><span class="meta-label">E-mail</span><a href="mailto:<?= e($conf['email_contact']) ?>"><?= e($conf['email_contact']) ?></a></li>
                    <?php endif; ?>
                </ul>
            </div>
            <div class="aside-card">
                <h2>Follow the conference</h2>
                <p>News and announcements on our official accounts.</p>
                <?php if ($socials = social_links($conf)): ?>
                    <ul class="social-list">
                        <?php foreach ($socials as $network => $link): ?>
                            <li><a href="<?= e($link) ?>" target="_blank" rel="noopener noreferrer"><?= e($network) ?></a></li>
                        <?php endforeach; ?>
                    </ul>
                <?php else: ?>
                    <p class="aside-small">The official accounts will be announced soon.</p>
                <?php endif; ?>
            </div>
            <div class="aside-card">
                <h2>Before you write</h2>
                <p class="aside-small">Registration, fees, cancellation, certificates, access and catering are covered in the <a href="<?= e(url('faq.php')) ?>">FAQ</a>. To change or cancel a registration, please include your reference number.</p>
            </div>
        </aside>
    </div>
</section>
<?php
$pageScripts = ['forms.js'];
require __DIR__ . '/includes/footer.php';
