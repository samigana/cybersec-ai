<?php
/**
 * Registration form (§3.8) and its secure server-side processing (§3.9).
 *
 * Every field is validated again in PHP. The enrollment certificate is
 * checked by its real content type and size, stored under a random name
 * in uploads/certificats/ (not web-accessible), and only its path is saved.
 * The status (pending / waiting list) is decided under the capacity lock.
 */
declare(strict_types=1);
require __DIR__ . '/includes/bootstrap.php';

// A participant who is already logged in has a registration: show their account
// instead of the form (except for the one-time confirmation right after registering).
$me = current_participant();
if ($me !== null && !(isset($_GET['registered']) && (int) ($_SESSION['registration_done'] ?? 0) === (int) $me['id'])) {
    redirect('compte.php');
}

$conf = conference_info();
$days = get_sessions_by_day(true); // breaks are not selectable

$errors = [];     // field => message (server-side validation)
$old    = [];     // previously submitted values
$result = null;   // registration shown in the confirmation

$categories = [
    'etudiant'     => 'Student',
    'professionnel'=> 'Professional',
    'academique'   => 'Academic',
];
$maxCertBytes = (int) config('uploads.max_certificate_bytes', 5 * 1024 * 1024);
$allowedExt   = ['pdf', 'jpg', 'jpeg', 'png', 'webp'];

$allSessionIds = [];
foreach ($days as $sessions) {
    foreach ($sessions as $s) {
        $allSessionIds[(int) $s['id']] = true;
    }
}

if (is_post()) {
    if (post_body_too_large()) {
        $errors['_form'] = 'The submitted data is too large. The certificate must not exceed '
            . round($maxCertBytes / 1048576, 1) . ' MB.';
    } elseif (!csrf_is_valid()) {
        $errors['_form'] = 'Your form session has expired. Please submit the form again.';
    } else {
        // ---- Read and sanitize --------------------------------------------
        $old = [
            'nom'          => clean_text(post_string('nom')),
            'prenom'       => clean_text(post_string('prenom')),
            'email'        => clean_text(post_string('email')),
            'telephone'    => clean_text(post_string('telephone')),
            'organisation' => clean_text(post_string('organisation')),
            'categorie'    => post_string('categorie'),
            'conditions'   => post_string('conditions'),
            'sessions'     => [],
        ];
        $sessionIds = post_id_list('sessions');
        $password = post_string('password');
        $passwordConfirm = post_string('password_confirm');

        // ---- Validate ------------------------------------------------------
        if ($e = validate_person_name($old['nom'], 'Last name')) {
            $errors['nom'] = $e;
        }
        if ($e = validate_person_name($old['prenom'], 'First name')) {
            $errors['prenom'] = $e;
        }
        if ($e = validate_email($old['email'])) {
            $errors['email'] = $e;
        }
        if ($e = validate_phone($old['telephone'])) {
            $errors['telephone'] = $e;
        }
        if ($e = length_error($old['organisation'], 'Organization / institution', 2, 200)) {
            $errors['organisation'] = $e;
        }
        if (!array_key_exists($old['categorie'], $categories)) {
            $errors['categorie'] = 'Please select a valid participant category.';
            $old['categorie'] = '';
        }

        if ($sessionIds === null) {
            $errors['sessions'] = 'Invalid session selection.';
        } else {
            $sessionIds = array_values(array_filter($sessionIds, static fn (int $id) => isset($allSessionIds[$id])));
            $old['sessions'] = $sessionIds;
            if ($allSessionIds && !$sessionIds) {
                $errors['sessions'] = 'Select at least one session.';
            }
        }

        if ($e = validate_new_password($password, $passwordConfirm)) {
            $errors['password'] = $e;
        }

        if ($old['conditions'] !== '1') {
            $errors['conditions'] = 'You must accept the terms of use to register.';
        }

        // Certificate: required for students only; ignored for other categories.
        $certificate = null;
        if ($old['categorie'] === 'etudiant') {
            if (!upload_was_sent('certificat')) {
                $errors['certificat'] = 'Students must upload an enrollment certificate.';
            } else {
                try {
                    $certificate = upload_inspect('certificat', UPLOAD_TYPES_CERTIFICATE, $maxCertBytes);
                } catch (UploadException $ex) {
                    $errors['certificat'] = $ex->getMessage();
                }
            }
            if ($errors && !isset($errors['certificat'])) {
                $errors['certificat'] = 'For security reasons, please select your certificate again.';
            }
        }
        // Passwords are never sent back to the browser.
        if ($errors && !isset($errors['password'])) {
            $errors['password'] = 'For security reasons, please enter your password again.';
        }

        // ---- Save ----------------------------------------------------------
        if (!$errors) {
            $certificatePath = $certificate !== null ? upload_store($certificate, 'uploads/certificats') : null;
            try {
                $saved = create_registration([
                    'nom'             => $old['nom'],
                    'prenom'          => $old['prenom'],
                    'email'           => $old['email'],
                    'telephone'       => $old['telephone'],
                    'organisation'    => $old['organisation'],
                    'categorie'       => $old['categorie'],
                    'certificat_path' => $certificatePath,
                    'sessions'        => $old['sessions'],
                    'password_hash'   => password_hash($password, PASSWORD_DEFAULT),
                ]);
                unset($password, $passwordConfirm);
                // The new registration is also the participant's account: log them in.
                participant_start_session($saved['id']);
                $_SESSION['registration_done'] = $saved['id'];
                flash('success', 'Your account has been created. You are now logged in.');
                redirect('inscription.php?registered=1');
            } catch (DuplicateRegistrationException $ex) {
                upload_delete($certificatePath);
                $errors['email'] = 'A registration already exists for this e-mail address. Log in to see it.';
            } catch (InvalidSessionsException $ex) {
                upload_delete($certificatePath);
                $errors['sessions'] = 'One of the selected sessions is no longer available. Please review your selection.';
            } catch (Throwable $ex) {
                upload_delete($certificatePath);
                throw $ex;
            }
        }
    }
} elseif (isset($_GET['registered']) && !empty($_SESSION['registration_done'])) {
    // Visual confirmation (POST/Redirect/GET): only for the visitor's own registration.
    $result = get_registration((int) $_SESSION['registration_done']);
    if ($result !== null) {
        $result['position'] = $result['statut'] === 'liste_attente' ? waitlist_position((int) $result['id']) : null;
    }
}

$capacity = capacity_status();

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
        <p><?= e(conference_dates_label($conf)) ?> · <?= e(venue_label($conf)) ?> · Students, professionals and academics welcome.</p>
    </div>
</section>

<section class="section">
    <div class="container register-grid">
        <div class="form-card">
            <?php if ($result !== null): $waiting = $result['statut'] === 'liste_attente'; ?>
                <div class="confirmation<?= $waiting ? ' is-waiting' : '' ?>" role="status" tabindex="-1" id="confirmation">
                    <span class="confirmation-icon" aria-hidden="true"></span>
                    <h2><?= $waiting ? 'You are on the waiting list' : 'Registration received' ?></h2>
                    <p class="lead">
                        Thank you, <?= e($result['prenom']) ?>.
                        <?php if ($waiting): ?>
                            The conference is currently full. Your registration has been placed on the waiting list
                            <?php if ($result['position'] !== null): ?>in position <strong>#<?= (int) $result['position'] ?></strong><?php endif; ?>.
                            You will automatically get a place if one becomes available.
                        <?php else: ?>
                            Your registration has been recorded and is now <strong>pending</strong> review by the organizers.
                        <?php endif; ?>
                    </p>
                    <dl class="summary-list">
                        <div><dt>Reference</dt><dd>#<?= (int) $result['id'] ?></dd></div>
                        <div><dt>Name</dt><dd><?= e(person_name($result['prenom'], $result['nom'])) ?></dd></div>
                        <div><dt>E-mail</dt><dd><?= e($result['email']) ?></dd></div>
                        <div><dt>Category</dt><dd><?= e(category_label($result['categorie'])) ?></dd></div>
                        <div><dt>Status</dt><dd><span class="badge badge-<?= e($result['statut']) ?>"><?= e(status_label($result['statut'])) ?></span></dd></div>
                        <?php if ($result['sessions']): ?>
                            <div><dt>Sessions</dt><dd>
                                <ul class="summary-sessions">
                                    <?php foreach ($result['sessions'] as $s): ?>
                                        <li><?= e(day_short((int) $s['jour'], $conf)) ?> · <?= e(time_range($s['heure_debut'], $s['heure_fin'])) ?> — <?= e($s['titre']) ?></li>
                                    <?php endforeach; ?>
                                </ul>
                            </dd></div>
                        <?php endif; ?>
                    </dl>
                    <p>Your personal account has been created with this e-mail address and you are now logged in.
                        Use it at any time to follow the status of your registration.</p>
                    <div class="confirmation-actions">
                        <a class="btn btn-primary btn-sm" href="<?= e(url('compte.php')) ?>">Go to my account</a>
                        <a class="btn btn-outline btn-sm" href="<?= e(url('programme.php')) ?>">View the program</a>
                    </div>
                </div>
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
                    <legend><span class="step">01</span>Participant</legend>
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
                    <legend><span class="step">02</span>Your account</legend>
                    <p class="field-hint">Your e-mail address and this password let you log in later to follow your registration.</p>
                    <div class="form-row">
                        <div class="field<?= $err('password') ? ' has-error' : '' ?>">
                            <label for="r-password">Password <span class="req" aria-hidden="true">*</span></label>
                            <input type="password" id="r-password" name="password" required minlength="<?= PARTICIPANT_MIN_PASSWORD ?>" maxlength="72"
                                   autocomplete="new-password" data-label="Password" data-rule="password"
                                   aria-describedby="r-password-hint r-password-error"<?= $invalidAttr('password') ?>>
                            <p class="field-hint" id="r-password-hint">At least <?= PARTICIPANT_MIN_PASSWORD ?> characters, with letters and digits.</p>
                            <p class="field-error" id="r-password-error"><?= e($err('password')) ?></p>
                        </div>
                        <div class="field">
                            <label for="r-password-confirm">Confirm password <span class="req" aria-hidden="true">*</span></label>
                            <input type="password" id="r-password-confirm" name="password_confirm" required maxlength="72"
                                   autocomplete="new-password" data-label="Password confirmation" data-match="#r-password"
                                   aria-describedby="r-password-confirm-error">
                            <p class="field-error" id="r-password-confirm-error"></p>
                        </div>
                    </div>
                </fieldset>

                <fieldset class="form-section">
                    <legend><span class="step">03</span>Category</legend>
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
                    <legend><span class="step">04</span>Desired sessions <?= $days ? '<span class="req" aria-hidden="true">*</span>' : '' ?></legend>
                    <?php if (!$days): ?>
                        <p class="empty-state">The program has not been published yet: session selection will be available soon.</p>
                    <?php else: ?>
                        <p class="field-hint">Select one or more sessions you would like to attend.</p>
                        <?php foreach ($days as $jour => $sessions): ?>
                            <div class="session-pick-day">
                                <p class="session-pick-date"><?= e(day_label((int) $jour, $conf)) ?></p>
                                <ul class="session-pick-list">
                                    <?php foreach ($sessions as $s): $sid = (int) $s['id']; ?>
                                        <li>
                                            <label class="session-pick">
                                                <input type="checkbox" name="sessions[]" value="<?= $sid ?>"<?= in_array($sid, $selectedSessions, true) ? ' checked' : '' ?>>
                                                <span class="session-pick-body">
                                                    <span class="session-pick-time"><?= e(time_range($s['heure_debut'], $s['heure_fin'])) ?> · <?= e(session_type_label($s['type_session'])) ?></span>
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
                    <legend><span class="step">05</span>Terms of use</legend>
                    <details class="terms" id="terms">
                        <summary>Read the terms of use</summary>
                        <div class="terms-body">
                            <p>The information entered in this form is used by the organizers only to manage your registration to <?= e($conf['titre']) ?> (review, confirmation, waiting list and communication about the event).</p>
                            <p>For students, the enrollment certificate is used only to verify student status. It is stored in a protected folder and is accessible only to the organizers.</p>
                            <p>Each registration is reviewed by the organizers and can be confirmed or rejected. When the conference is full, registrations are placed on a waiting list in order of arrival.</p>
                            <ul>
                                <li>Your personal data is kept only for the organization of the conference and is not shared with third parties for commercial purposes.</li>
                                <li>You may ask the organizers at any time, through the contact page, to access, correct or delete your data, or to withdraw your registration.</li>
                                <li>Registering does not guarantee a place until the organizers confirm it. Practical conditions (fees, refunds, catering) are published in the FAQ.</li>
                                <li>Participants agree to respect the other attendees, the speakers and the rules of the venue. Hands-on activities take place only in the isolated lab environments provided.</li>
                            </ul>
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
            <?php if ($result === null): ?>
            <div class="aside-card">
                <h2>Already registered?</h2>
                <p class="aside-small">Log in with your e-mail and password to see your registration.</p>
                <a class="btn btn-outline btn-sm" href="<?= e(url('connexion.php')) ?>">Log in</a>
            </div>
            <?php endif; ?>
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
