<?php
/**
 * Registration form (§3.8).
 * Server-side processing (validation, certificate upload, capacity and
 * waiting list) is added in Phases 3 and 5.
 */
declare(strict_types=1);
require __DIR__ . '/includes/bootstrap.php';

$conf     = conference_info();
$days     = get_sessions_by_day();
$capacity = capacity_status();

$errors = [];     // field => message (server-side validation)
$old    = [];     // previously submitted values
$result = null;   // set after a successful registration

$categories = [
    'etudiant'     => 'Student',
    'professionnel'=> 'Professional',
    'academique'   => 'Academic',
];
$maxCertBytes = (int) config('uploads.max_certificate_bytes', 5 * 1024 * 1024);
$allowedExt   = ['pdf', 'jpg', 'jpeg', 'png', 'webp'];

$val = static fn (string $k): string => (string) ($old[$k] ?? '');
$err = static fn (string $k): string => (string) ($errors[$k] ?? '');
$selectedSessions = array_map('intval', (array) ($old['sessions'] ?? []));
$isStudent = $val('categorie') === 'etudiant';
$percentTaken = $capacity['capacity'] > 0 ? min(100, (int) round($capacity['taken'] * 100 / $capacity['capacity'])) : 100;

/** Attributes for an input with optional server-side error state. */
$invalidAttr = static fn (string $k): string => $err($k) !== '' ? ' class="is-invalid" aria-invalid="true"' : '';

$pageTitle = 'Registration';
$activeNav = 'register';
require __DIR__ . '/includes/header.php';
?>
<section class="page-hero">
    <div class="container">
        <span class="eyebrow eyebrow-light">Registration</span>
        <h1>Register for <?= e($conf['titre']) ?></h1>
        <p><?= e(conference_dates_label($conf)) ?> · <?= e($conf['lieu_nom']) ?></p>
    </div>
</section>

<section class="section">
    <div class="container register-grid">
        <div class="form-card">
            <?php if ($result !== null): ?>
                <?php /* Visual confirmation — completed in Phase 3. */ ?>
            <?php else: ?>

            <?php if ($errors): ?>
                <div class="alert alert-error" role="alert" tabindex="-1" id="form-errors">
                    <p><strong>Your registration could not be saved.</strong> Please correct the highlighted fields.</p>
                    <?php if (!empty($errors['_form'])): ?><p><?= e($errors['_form']) ?></p><?php endif; ?>
                </div>
            <?php endif; ?>

            <?php if ($capacity['full']): ?>
                <div class="alert alert-warning">
                    <p><strong>The conference is full.</strong> You can still register: your registration will be placed on the waiting list, in order of arrival, and you will automatically get a place if one becomes available.</p>
                </div>
            <?php endif; ?>

            <form method="post" action="<?= e(url('inscription.php')) ?>" enctype="multipart/form-data"
                  data-validate class="form" id="registration-form">
                <?= csrf_field() ?>

                <fieldset class="form-section">
                    <legend>Participant</legend>
                    <div class="form-row">
                        <div class="field<?= $err('nom') ? ' has-error' : '' ?>">
                            <label for="r-nom">Last name <span class="req" aria-hidden="true">*</span></label>
                            <input type="text" id="r-nom" name="nom" required minlength="2" maxlength="100" autocomplete="family-name"
                                   data-label="Last name" data-rule="name" value="<?= e($val('nom')) ?>" aria-describedby="r-nom-error"<?= $invalidAttr('nom') ?>>
                            <p class="field-error" id="r-nom-error"><?= e($err('nom')) ?></p>
                        </div>
                        <div class="field<?= $err('prenom') ? ' has-error' : '' ?>">
                            <label for="r-prenom">First name <span class="req" aria-hidden="true">*</span></label>
                            <input type="text" id="r-prenom" name="prenom" required minlength="2" maxlength="100" autocomplete="given-name"
                                   data-label="First name" data-rule="name" value="<?= e($val('prenom')) ?>" aria-describedby="r-prenom-error"<?= $invalidAttr('prenom') ?>>
                            <p class="field-error" id="r-prenom-error"><?= e($err('prenom')) ?></p>
                        </div>
                    </div>
                    <div class="form-row">
                        <div class="field<?= $err('email') ? ' has-error' : '' ?>">
                            <label for="r-email">E-mail <span class="req" aria-hidden="true">*</span></label>
                            <input type="email" id="r-email" name="email" required maxlength="190" autocomplete="email"
                                   data-label="E-mail" value="<?= e($val('email')) ?>" aria-describedby="r-email-error"<?= $invalidAttr('email') ?>>
                            <p class="field-error" id="r-email-error"><?= e($err('email')) ?></p>
                        </div>
                        <div class="field<?= $err('telephone') ? ' has-error' : '' ?>">
                            <label for="r-telephone">Phone <span class="req" aria-hidden="true">*</span></label>
                            <input type="tel" id="r-telephone" name="telephone" required maxlength="25" autocomplete="tel"
                                   inputmode="tel" pattern="\+?[0-9 \(\)\.\-]{8,25}"
                                   data-label="Phone" data-rule="phone" value="<?= e($val('telephone')) ?>" aria-describedby="r-telephone-hint r-telephone-error"<?= $invalidAttr('telephone') ?>>
                            <p class="field-hint" id="r-telephone-hint">Example: +33 6 12 34 56 78</p>
                            <p class="field-error" id="r-telephone-error"><?= e($err('telephone')) ?></p>
                        </div>
                    </div>
                    <div class="field<?= $err('organisation') ? ' has-error' : '' ?>">
                        <label for="r-organisation">Organization / institution <span class="req" aria-hidden="true">*</span></label>
                        <input type="text" id="r-organisation" name="organisation" required minlength="2" maxlength="200" autocomplete="organization"
                               data-label="Organization / institution" value="<?= e($val('organisation')) ?>" aria-describedby="r-organisation-error"<?= $invalidAttr('organisation') ?>>
                        <p class="field-error" id="r-organisation-error"><?= e($err('organisation')) ?></p>
                    </div>
                </fieldset>

                <fieldset class="form-section">
                    <legend>Category</legend>
                    <div class="field<?= $err('categorie') ? ' has-error' : '' ?>">
                        <label for="r-categorie">Participant category <span class="req" aria-hidden="true">*</span></label>
                        <select id="r-categorie" name="categorie" required data-label="Participant category" aria-describedby="r-categorie-error"<?= $invalidAttr('categorie') ?>>
                            <option value="">Select a category…</option>
                            <?php foreach ($categories as $value => $label): ?>
                                <option value="<?= e($value) ?>"<?= $val('categorie') === $value ? ' selected' : '' ?>><?= e($label) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <p class="field-error" id="r-categorie-error"><?= e($err('categorie')) ?></p>
                    </div>

                    <div class="field certificate-field<?= $err('certificat') ? ' has-error' : '' ?>" id="certificate-field"
                         data-initially-visible="<?= $isStudent ? '1' : '0' ?>">
                        <label for="r-certificat">Enrollment certificate <span class="req" aria-hidden="true">*</span> <span class="label-note">(students only)</span></label>
                        <input type="file" id="r-certificat" name="certificat"
                               accept=".pdf,.jpg,.jpeg,.png,.webp,application/pdf,image/jpeg,image/png,image/webp"
                               data-allowed-ext="<?= e(implode(',', $allowedExt)) ?>" data-max-bytes="<?= $maxCertBytes ?>"
                               data-msg-required="Students must upload an enrollment certificate."
                               aria-describedby="r-certificat-hint r-certificat-error"<?= $invalidAttr('certificat') ?>>
                        <p class="field-hint" id="r-certificat-hint">PDF, JPG, PNG or WebP · maximum <?= e((string) round($maxCertBytes / 1048576, 1)) ?> MB</p>
                        <p class="field-error" id="r-certificat-error"><?= e($err('certificat')) ?></p>
                    </div>
                </fieldset>

                <fieldset class="form-section sessions-fieldset<?= $err('sessions') ? ' has-error' : '' ?>"
                    <?= $days ? 'data-required-group data-msg="Select at least one session."' : '' ?> aria-describedby="r-sessions-error">
                    <legend>Desired sessions <?= $days ? '<span class="req" aria-hidden="true">*</span>' : '' ?></legend>
                    <?php if (!$days): ?>
                        <p class="empty-state">The program has not been published yet: session selection will be available soon.</p>
                    <?php else: ?>
                        <p class="field-hint">Select one or more sessions you would like to attend.</p>
                        <?php $n = 0; foreach ($days as $date => $sessions): $n++; ?>
                            <div class="session-pick-day">
                                <p class="session-pick-date">Day <?= $n ?> · <?= e(format_date($date)) ?></p>
                                <ul class="session-pick-list">
                                    <?php foreach ($sessions as $s): $sid = (int) $s['id']; ?>
                                        <li>
                                            <label class="session-pick">
                                                <input type="checkbox" name="sessions[]" value="<?= $sid ?>"<?= in_array($sid, $selectedSessions, true) ? ' checked' : '' ?>>
                                                <span class="session-pick-body">
                                                    <span class="session-pick-time"><?= e(time_range($s['heure_debut'], $s['heure_fin'])) ?></span>
                                                    <span class="session-pick-title"><?= e($s['titre']) ?></span>
                                                    <span class="session-pick-meta">
                                                        <?= $s['intervenant_id'] !== null ? e(person_name($s['intervenant_prenom'], $s['intervenant_nom'])) . ' · ' : '' ?><?= e($s['salle']) ?>
                                                    </span>
                                                </span>
                                            </label>
                                        </li>
                                    <?php endforeach; ?>
                                </ul>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                    <p class="field-error group-error" id="r-sessions-error"><?= e($err('sessions')) ?></p>
                </fieldset>

                <fieldset class="form-section">
                    <legend>Terms of use</legend>
                    <details class="terms" id="terms">
                        <summary>Read the terms of use</summary>
                        <div class="terms-body">
                            <p>The information entered in this form is used by the organizers only to manage your registration to <?= e($conf['titre']) ?> (review, confirmation, waiting list and communication about the event).</p>
                            <p>For students, the enrollment certificate is used only to verify student status. It is stored in a protected folder and is accessible only to the organizers.</p>
                            <p>Each registration is reviewed by the organizers and can be confirmed or rejected. When the conference is full, registrations are placed on a waiting list in order of arrival.</p>
                            <p class="placeholder-note">[Placeholder] Full terms of use (data retention period, rights of access and deletion, contact of the data controller, photo/video consent) to be provided by the organizers.</p>
                        </div>
                    </details>
                    <div class="field field-check<?= $err('conditions') ? ' has-error' : '' ?>">
                        <label class="check">
                            <input type="checkbox" id="r-conditions" name="conditions" value="1" required
                                   data-msg-required="You must accept the terms of use to register."
                                   aria-describedby="r-conditions-error"<?= $val('conditions') === '1' ? ' checked' : '' ?><?= $invalidAttr('conditions') ?>>
                            <span>I have read and accept the <a href="#terms" class="terms-link">terms of use</a>. <span class="req" aria-hidden="true">*</span></span>
                        </label>
                        <p class="field-error" id="r-conditions-error"><?= e($err('conditions')) ?></p>
                    </div>
                </fieldset>

                <div class="form-actions">
                    <p class="form-note"><span class="req" aria-hidden="true">*</span> Required fields</p>
                    <button type="submit" class="btn btn-primary">
                        <?= $capacity['full'] ? 'Join the waiting list' : 'Submit my registration' ?>
                    </button>
                </div>
            </form>
            <?php endif; ?>
        </div>

        <aside class="register-aside">
            <div class="aside-card capacity-card<?= $capacity['full'] ? ' is-full' : '' ?>">
                <p class="capacity-label">Remaining places</p>
                <p class="capacity-value"><strong><?= (int) $capacity['remaining'] ?></strong> / <?= (int) $capacity['capacity'] ?></p>
                <progress class="capacity-bar" max="<?= (int) $capacity['capacity'] ?>" value="<?= min((int) $capacity['taken'], (int) $capacity['capacity']) ?>"
                          aria-label="Places taken"><?= $percentTaken ?>%</progress>
                <p class="capacity-note">
                    <?= $capacity['full']
                        ? 'The conference is full: new registrations join the waiting list.'
                        : 'Places are counted from confirmed and pending registrations.' ?>
                </p>
            </div>
            <div class="aside-card">
                <h2>How it works</h2>
                <ol class="steps">
                    <li>Fill in the form and choose your sessions.</li>
                    <li>Your registration is recorded as <strong>pending</strong>.</li>
                    <li>The organizers review it and <strong>confirm</strong> it.</li>
                </ol>
                <p class="aside-small">Questions? See the <a href="<?= e(url('faq.php')) ?>">FAQ</a> or <a href="<?= e(url('contact.php')) ?>">contact us</a>.</p>
            </div>
        </aside>
    </div>
</section>
<?php
$pageScripts = ['forms.js', 'inscription.js'];
require __DIR__ . '/includes/footer.php';
