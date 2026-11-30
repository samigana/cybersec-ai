<?php
/**
 * Edit the general conference information (§3.10): title, theme,
 * description, objectives, target audience, topics, dates, venue, address,
 * map coordinates and capacity — plus subtitle, public contact e-mail and
 * official social media links. Changes appear immediately on the site.
 * Unknown details (dates, venue, address) may stay empty: the public site
 * then shows "To be announced".
 */
declare(strict_types=1);
require dirname(__DIR__) . '/includes/bootstrap.php';
require APP_ROOT . '/includes/admin.php';
$me = require_organizer();

$conf   = conference_info();
$errors = [];
$old    = [
    'titre'        => $conf['titre'],
    'sous_titre'   => $conf['sous_titre'],
    'email_contact'=> $conf['email_contact'],
    'theme'        => $conf['theme'],
    'description'  => $conf['description'],
    'contexte'     => $conf['contexte'],
    'objectifs'    => $conf['objectifs'],
    'public_cible' => $conf['public_cible'],
    'thematiques'  => $conf['thematiques'],
    'date_debut'   => $conf['date_debut'] ? date_create($conf['date_debut'])->format('Y-m-d\TH:i') : '',
    'date_fin'     => $conf['date_fin'] ? date_create($conf['date_fin'])->format('Y-m-d\TH:i') : '',
    'lieu_nom'     => $conf['lieu_nom'],
    'adresse'      => $conf['adresse'],
    'latitude'     => $conf['latitude'] ?? '',
    'longitude'    => $conf['longitude'] ?? '',
    'capacite_max' => (string) $conf['capacite_max'],
];
foreach (SOCIAL_NETWORKS as $column => $label) {
    $old[$column] = $conf[$column];
}

if (is_post()) {
    admin_require_post();

    $old['titre']        = admin_text('titre', 'Title', 3, 200, $errors);
    $old['theme']        = admin_text('theme', 'Theme', 3, 255, $errors);
    $old['sous_titre']   = admin_text('sous_titre', 'Subtitle', 3, 200, $errors, false, false);
    $old['description']  = admin_text('description', 'Description', 10, 5000, $errors, true);
    $old['contexte']     = admin_text('contexte', 'Context', 10, 5000, $errors, true);
    $old['objectifs']    = admin_text('objectifs', 'Objectives', 3, 5000, $errors, true);
    $old['public_cible'] = admin_text('public_cible', 'Target audience', 3, 5000, $errors, true);
    $old['thematiques']  = admin_text('thematiques', 'Topics', 3, 5000, $errors, true);
    $old['lieu_nom']     = admin_text('lieu_nom', 'Venue name', 2, 200, $errors, false, false);
    $old['adresse']      = admin_text('adresse', 'Address', 5, 255, $errors, true, false);
    if ($old['adresse'] !== '' && $old['lieu_nom'] === '' && !isset($errors['lieu_nom'])) {
        $errors['lieu_nom'] = 'Enter the venue name together with its address.';
    }

    // Public contact e-mail (optional).
    $old['email_contact'] = clean_text(post_string('email_contact'));
    if ($old['email_contact'] !== '' && ($e = validate_email($old['email_contact'], 'Contact e-mail'))) {
        $errors['email_contact'] = $e;
    }

    // Official social media links (optional, https only).
    foreach (SOCIAL_NETWORKS as $column => $label) {
        $old[$column] = trim(post_string($column));
        if ($old[$column] === '') {
            continue;
        }
        if (mb_strlen($old[$column]) > 255 || !filter_var($old[$column], FILTER_VALIDATE_URL) || !preg_match('#^https://#i', $old[$column])) {
            $errors[$column] = $label . ': enter a full link starting with https://';
        }
    }

    // Dates (optional until known, but the end needs a start).
    $old['date_debut'] = post_string('date_debut');
    $old['date_fin']   = post_string('date_fin');
    $start = $old['date_debut'] !== '' ? parse_datetime_local($old['date_debut']) : null;
    $end   = $old['date_fin'] !== '' ? parse_datetime_local($old['date_fin']) : null;
    if ($old['date_debut'] !== '' && $start === null) {
        $errors['date_debut'] = 'Enter a valid start date and time.';
    }
    if ($old['date_fin'] !== '' && $end === null) {
        $errors['date_fin'] = 'Enter a valid end date and time.';
    }
    if ($end !== null && $start === null && !isset($errors['date_debut'])) {
        $errors['date_debut'] = 'Enter the start date before the end date.';
    }
    if ($start !== null && $end !== null && $end < $start) {
        $errors['date_fin'] = 'The end must be after the start.';
    }

    // Map coordinates (both or none).
    $old['latitude']  = str_replace(',', '.', trim(post_string('latitude')));
    $old['longitude'] = str_replace(',', '.', trim(post_string('longitude')));
    $lat = $lon = null;
    if ($old['latitude'] !== '' || $old['longitude'] !== '') {
        $lat = filter_var($old['latitude'], FILTER_VALIDATE_FLOAT);
        $lon = filter_var($old['longitude'], FILTER_VALIDATE_FLOAT);
        if ($lat === false || $lat < -90 || $lat > 90) {
            $errors['latitude'] = 'Latitude must be a number between -90 and 90.';
        }
        if ($lon === false || $lon < -180 || $lon > 180) {
            $errors['longitude'] = 'Longitude must be a number between -180 and 180.';
        }
    }

    // Capacity.
    $old['capacite_max'] = trim(post_string('capacite_max'));
    $capacityValue = filter_var($old['capacite_max'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 100000]]);
    if ($capacityValue === false) {
        $errors['capacite_max'] = 'Capacity must be a whole number between 1 and 100,000.';
    }

    if (!$errors) {
        try {
            $promoted = with_capacity_lock(static function (PDO $pdo, array $capacity) use ($old, $start, $end, $lat, $lon, $capacityValue): array {
                if ($capacityValue < $capacity['taken']) {
                    throw new CapacityFullException((string) $capacity['taken']);
                }
                $pdo->prepare(
                    'UPDATE conference_info SET titre = ?, sous_titre = ?, theme = ?, description = ?, contexte = ?, objectifs = ?,
                            public_cible = ?, thematiques = ?, date_debut = ?, date_fin = ?, lieu_nom = ?, adresse = ?,
                            latitude = ?, longitude = ?, capacite_max = ?, email_contact = ?,
                            lien_linkedin = ?, lien_x = ?, lien_youtube = ?, lien_facebook = ?, lien_instagram = ?
                      WHERE id = 1'
                )->execute([
                    $old['titre'], $old['sous_titre'], $old['theme'], $old['description'], $old['contexte'], $old['objectifs'],
                    $old['public_cible'], $old['thematiques'], $start, $end, $old['lieu_nom'], $old['adresse'],
                    $lat === null ? null : round($lat, 6), $lon === null ? null : round($lon, 6), $capacityValue,
                    $old['email_contact'],
                    $old['lien_linkedin'], $old['lien_x'], $old['lien_youtube'], $old['lien_facebook'], $old['lien_instagram'],
                ]);
                // Program days follow the (new) conference start date.
                sync_session_dates($pdo);
                // More places available: let the waiting list use them (bonus feature).
                return $capacityValue > $capacity['capacity']
                    ? promote_waitlist($pdo) : [];
            });
            flash('success', 'Conference information saved. The public site is up to date.'
                . ($promoted ? ' ' . count($promoted) . ' waiting-list registration(s) promoted to pending.' : ''));
            redirect('admin/conference.php');
        } catch (CapacityFullException $ex) {
            $errors['capacite_max'] = 'Capacity cannot be lower than the ' . $ex->getMessage()
                . ' places already taken (confirmed + pending). Reject or delete registrations first.';
        }
    }
}

$capacity  = capacity_status();
$pageTitle = 'Conference information';
$activeNav = 'conference';
require APP_ROOT . '/includes/admin_header.php';
$err = static fn (string $k): string => $errors[$k] ?? '';
?>
<?php if ($errors): ?>
    <div class="alert alert-error" role="alert"><p><strong>The information was not saved.</strong> Please correct the highlighted fields.</p></div>
<?php endif; ?>

<form method="post" action="<?= e(url('admin/conference.php')) ?>" class="admin-form form" data-validate>
    <?= csrf_field() ?>

    <section class="panel">
        <h2>General information</h2>
        <div class="form-row">
            <?= admin_field('text', 'titre', 'Title', ['value' => $old['titre'], 'error' => $err('titre'), 'required' => true, 'attrs' => 'maxlength="200" minlength="3" data-label="Title"']) ?>
            <?= admin_field('text', 'sous_titre', 'Subtitle', ['value' => $old['sous_titre'], 'error' => $err('sous_titre'), 'hint' => 'Tagline shown under the title, e.g. “Securing the Digital Future”.', 'attrs' => 'maxlength="200"']) ?>
        </div>
        <?= admin_field('text', 'theme', 'Official theme', ['value' => $old['theme'], 'error' => $err('theme'), 'required' => true, 'attrs' => 'maxlength="255" minlength="3" data-label="Theme"']) ?>
        <?= admin_field('textarea', 'description', 'General description', ['value' => $old['description'], 'error' => $err('description'), 'required' => true, 'rows' => 4, 'hint' => 'One paragraph per line.', 'attrs' => 'maxlength="5000" minlength="10" data-label="Description"']) ?>
        <?= admin_field('textarea', 'contexte', 'Context', ['value' => $old['contexte'], 'error' => $err('contexte'), 'required' => true, 'rows' => 4, 'hint' => 'One paragraph per line.', 'attrs' => 'maxlength="5000" minlength="10" data-label="Context"']) ?>
        <div class="form-row form-row-3">
            <?= admin_field('textarea', 'objectifs', 'Scientific & educational objectives', ['value' => $old['objectifs'], 'error' => $err('objectifs'), 'required' => true, 'rows' => 6, 'hint' => 'One item per line.', 'attrs' => 'maxlength="5000" data-label="Objectives"']) ?>
            <?= admin_field('textarea', 'public_cible', 'Target audience', ['value' => $old['public_cible'], 'error' => $err('public_cible'), 'required' => true, 'rows' => 6, 'hint' => 'One item per line.', 'attrs' => 'maxlength="5000" data-label="Target audience"']) ?>
            <?= admin_field('textarea', 'thematiques', 'Topics', ['value' => $old['thematiques'], 'error' => $err('thematiques'), 'required' => true, 'rows' => 6, 'hint' => 'One item per line.', 'attrs' => 'maxlength="5000" data-label="Topics"']) ?>
        </div>
    </section>

    <section class="panel">
        <h2>Dates &amp; capacity</h2>
        <div class="form-row form-row-3">
            <?= admin_field('datetime-local', 'date_debut', 'Start (date and time)', ['value' => $old['date_debut'], 'error' => $err('date_debut'), 'hint' => 'Used by the countdown.']) ?>
            <?= admin_field('datetime-local', 'date_fin', 'End (date and time)', ['value' => $old['date_fin'], 'error' => $err('date_fin')]) ?>
            <?= admin_field('number', 'capacite_max', 'Maximum capacity', ['value' => $old['capacite_max'], 'error' => $err('capacite_max'), 'required' => true, 'hint' => $capacity['taken'] . ' places currently taken (confirmed + pending).', 'attrs' => 'min="1" max="100000" step="1" data-label="Capacity"']) ?>
        </div>
    </section>

    <section class="panel">
        <h2>Venue &amp; map</h2>
        <div class="form-row">
            <?= admin_field('text', 'lieu_nom', 'Venue name', ['value' => $old['lieu_nom'], 'error' => $err('lieu_nom'), 'hint' => 'Leave empty while unknown: the site shows “Venue to be announced”.', 'attrs' => 'maxlength="200" minlength="2" data-label="Venue name"']) ?>
            <?= admin_field('textarea', 'adresse', 'Full address', ['value' => $old['adresse'], 'error' => $err('adresse'), 'rows' => 3, 'attrs' => 'maxlength="255" minlength="5" data-label="Address"']) ?>
        </div>
        <div class="form-row">
            <?= admin_field('text', 'latitude', 'Latitude', ['value' => (string) $old['latitude'], 'error' => $err('latitude'), 'hint' => 'Decimal degrees, e.g. 48.858370', 'attrs' => 'inputmode="decimal" maxlength="12"']) ?>
            <?= admin_field('text', 'longitude', 'Longitude', ['value' => (string) $old['longitude'], 'error' => $err('longitude'), 'hint' => 'Decimal degrees, e.g. 2.294481', 'attrs' => 'inputmode="decimal" maxlength="13"']) ?>
        </div>
        <p class="field-hint">Tip: on openstreetmap.org, right-click the venue and choose “Show address” to read its coordinates. Leave both empty to hide the map.</p>
    </section>

    <section class="panel">
        <h2>Contact &amp; social media</h2>
        <?= admin_field('email', 'email_contact', 'Public contact e-mail (optional)', ['value' => $old['email_contact'], 'error' => $err('email_contact'), 'hint' => 'Shown on the contact page, the FAQ and in the footer.', 'attrs' => 'maxlength="190"']) ?>
        <div class="form-row">
            <?php foreach (SOCIAL_NETWORKS as $column => $label): ?>
                <?= admin_field('url', $column, $label, ['value' => (string) $old[$column], 'error' => $err($column), 'attrs' => 'maxlength="255" placeholder="https://"']) ?>
            <?php endforeach; ?>
        </div>
        <p class="field-hint">Only filled links are shown on the site. Links must start with https://.</p>
    </section>

    <div class="form-actions sticky-actions">
        <a class="btn btn-outline" href="<?= e(url('index.php')) ?>" target="_blank" rel="noopener">Preview site</a>
        <button type="submit" class="btn btn-primary">Save changes</button>
    </div>
</form>
<?php
$extraScripts = ['forms.js'];
require APP_ROOT . '/includes/admin_footer.php';
