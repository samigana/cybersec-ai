<?php
/**
 * One registration (§3.10): view the participant's information and sessions,
 * edit the authorized information, change the status, delete.
 *
 * Authorized edits: identity, contact details, organization, category and
 * selected sessions. The registration date, the acceptance of the terms and
 * the uploaded certificate are never modified. Status changes go through
 * dedicated actions that respect the capacity.
 */
declare(strict_types=1);
require dirname(__DIR__) . '/includes/bootstrap.php';
require APP_ROOT . '/includes/admin.php';
$me = require_organizer();

$categories = ['etudiant' => 'Student', 'professionnel' => 'Professional', 'academique' => 'Academic'];

/** Only allow returning to the registrations list (no open redirect). */
function safe_return(string $value, int $id): string
{
    if (preg_match('#^admin/inscriptions\.php(\?[A-Za-z0-9_=&%.+\-]*)?$#', $value)) {
        return $value;
    }
    return 'admin/inscription.php?id=' . $id;
}

if (is_post()) {
    admin_require_post();
    $action = post_string('action');
    $id = input_id('id', 'POST');
    if ($id === null || get_registration($id) === null) {
        flash('error', 'Registration not found.');
        redirect('admin/inscriptions.php');
    }
    $back = safe_return(post_string('return'), $id);

    if ($action === 'status') {
        $new = post_string('statut');
        try {
            $result = change_registration_status($id, $new);
            if ($result['old'] === $result['new']) {
                flash('info', 'The status was already “' . status_label($new) . '”.');
            } else {
                $message = 'Registration #' . $id . ': ' . status_label($result['old']) . ' → ' . status_label($result['new']) . '.';
                if ($result['promoted']) {
                    $message .= ' ' . count($result['promoted']) . ' waiting-list registration(s) automatically promoted to pending.';
                }
                flash('success', $message);
            }
        } catch (CapacityFullException $ex) {
            flash('error', 'No place available: the conference is full. Free a place (reject or delete a registration) or increase the capacity first.');
        } catch (InvalidArgumentException $ex) {
            flash('error', 'Invalid status.');
        }
        redirect($back);
    }

    if ($action === 'delete') {
        $result = delete_registration($id);
        flash('success', 'Registration #' . $id . ' deleted.'
            . ($result['promoted'] ? ' ' . count($result['promoted']) . ' waiting-list registration(s) automatically promoted to pending.' : ''));
        redirect(str_starts_with($back, 'admin/inscriptions.php') ? $back : 'admin/inscriptions.php');
    }

    if ($action !== 'save') {
        flash('error', 'Unknown action.');
        redirect('admin/inscription.php?id=' . $id);
    }
    // 'save' is handled below, with the form re-displayed on errors.
}

$id  = is_post() ? input_id('id', 'POST') : input_id('id');
$reg = $id !== null ? get_registration($id) : null;
if ($reg === null) {
    flash('error', 'Registration not found.');
    redirect('admin/inscriptions.php');
}

$errors = [];
$old = [
    'nom'          => $reg['nom'],
    'prenom'       => $reg['prenom'],
    'email'        => $reg['email'],
    'telephone'    => $reg['telephone'],
    'organisation' => $reg['organisation'],
    'categorie'    => $reg['categorie'],
    'sessions'     => array_map(static fn ($s) => (int) $s['id'], $reg['sessions']),
];

$conf = conference_info();
$days = get_sessions_by_day(true);
$allSessionIds = [];
foreach ($days as $list) {
    foreach ($list as $s) {
        $allSessionIds[(int) $s['id']] = true;
    }
}

if (is_post() && post_string('action') === 'save') {
    $old['nom']          = clean_text(post_string('nom'));
    $old['prenom']       = clean_text(post_string('prenom'));
    $old['email']        = clean_text(post_string('email'));
    $old['telephone']    = clean_text(post_string('telephone'));
    $old['organisation'] = clean_text(post_string('organisation'));
    $old['categorie']    = post_string('categorie');

    if ($e = validate_person_name($old['nom'], 'Last name')) {
        $errors['nom'] = $e;
    }
    if ($e = validate_person_name($old['prenom'], 'First name')) {
        $errors['prenom'] = $e;
    }
    if ($e = validate_email($old['email'])) {
        $errors['email'] = $e;
    } else {
        $dup = db()->prepare('SELECT 1 FROM inscriptions WHERE email = ? AND id <> ?');
        $dup->execute([$old['email'], $reg['id']]);
        if ($dup->fetchColumn()) {
            $errors['email'] = 'Another registration already uses this e-mail address.';
        }
    }
    if ($e = validate_phone($old['telephone'])) {
        $errors['telephone'] = $e;
    }
    if ($e = length_error($old['organisation'], 'Organization / institution', 2, 200)) {
        $errors['organisation'] = $e;
    }
    if (!isset($categories[$old['categorie']])) {
        $errors['categorie'] = 'Select a valid category.';
        $old['categorie'] = $reg['categorie'];
    } elseif ($old['categorie'] === 'etudiant' && $reg['certificat_path'] === null) {
        $errors['categorie'] = 'The Student category requires an enrollment certificate, and this participant has not provided one.';
    }
    $ids = post_id_list('sessions');
    if ($ids === null) {
        $errors['sessions'] = 'Invalid session selection.';
    } else {
        $old['sessions'] = array_values(array_filter($ids, static fn (int $sid) => isset($allSessionIds[$sid])));
        if ($allSessionIds && !$old['sessions']) {
            $errors['sessions'] = 'Select at least one session.';
        }
    }

    if (!$errors) {
        $pdo = db();
        $pdo->beginTransaction();
        try {
            $pdo->prepare('UPDATE inscriptions SET nom = ?, prenom = ?, email = ?, telephone = ?, organisation = ?, categorie = ? WHERE id = ?')
                ->execute([$old['nom'], $old['prenom'], $old['email'], $old['telephone'], $old['organisation'], $old['categorie'], $reg['id']]);
            $pdo->prepare('DELETE FROM inscription_sessions WHERE inscription_id = ?')->execute([$reg['id']]);
            $link = $pdo->prepare('INSERT INTO inscription_sessions (inscription_id, session_id) VALUES (?, ?)');
            foreach ($old['sessions'] as $sid) {
                $link->execute([$reg['id'], $sid]);
            }
            $pdo->commit();
            flash('success', 'Registration #' . (int) $reg['id'] . ' updated.');
            redirect('admin/inscription.php?id=' . (int) $reg['id']);
        } catch (PDOException $ex) {
            $pdo->rollBack();
            if (($ex->errorInfo[1] ?? 0) === 1062) {
                $errors['email'] = 'Another registration already uses this e-mail address.';
            } elseif (($ex->errorInfo[1] ?? 0) === 1452) {
                $errors['sessions'] = 'One of the selected sessions no longer exists.';
            } else {
                throw $ex;
            }
        }
    }
}

$capacity = capacity_status();
$position = $reg['statut'] === 'liste_attente' ? waitlist_position((int) $reg['id']) : null;
$rid = (int) $reg['id'];

$pageTitle = 'Registration #' . $rid;
$activeNav = 'inscriptions';
require APP_ROOT . '/includes/admin_header.php';
$err = static fn (string $k): string => $errors[$k] ?? '';
$statusActions = [
    'en_attente' => ['Set as pending', 'btn-outline'],
    'confirmee'  => ['Confirm', 'btn-success'],
    'refusee'    => ['Reject', 'btn-outline-danger'],
    'desistee'   => ['Mark as withdrawn', 'btn-outline'],
];
$confirmMessages = [
    'refusee'  => 'Reject this registration?',
    'desistee' => 'Mark this participant as withdrawn? Their place will be given automatically to the next person on the waiting list.',
];
?>
<p class="back-link"><a href="<?= e(url('admin/inscriptions.php')) ?>">← All registrations</a></p>

<div class="admin-grid admin-grid-detail">
    <div>
        <section class="panel">
            <div class="panel-head">
                <h2><?= e(person_name($reg['prenom'], $reg['nom'])) ?></h2>
                <span class="badge badge-<?= e($reg['statut']) ?> badge-lg"><?= e(status_label($reg['statut'])) ?><?= $position !== null ? ' #' . $position : '' ?></span>
            </div>
            <dl class="kv-list">
                <div><dt>Reference</dt><dd>#<?= $rid ?></dd></div>
                <div><dt>E-mail</dt><dd><a href="mailto:<?= e($reg['email']) ?>"><?= e($reg['email']) ?></a></dd></div>
                <div><dt>Phone</dt><dd><?= e($reg['telephone']) ?></dd></div>
                <div><dt>Organization</dt><dd><?= e($reg['organisation']) ?></dd></div>
                <div><dt>Category</dt><dd><?= e(category_label($reg['categorie'])) ?></dd></div>
                <div><dt>Certificate</dt><dd>
                    <?php if ($reg['certificat_path'] !== null): ?>
                        <a href="<?= e(url('admin/certificat.php?id=' . $rid)) ?>" target="_blank" rel="noopener">View enrollment certificate (<?= e(strtoupper(pathinfo($reg['certificat_path'], PATHINFO_EXTENSION))) ?>)</a>
                    <?php else: ?>
                        <span class="cell-muted">Not provided<?= $reg['categorie'] === 'etudiant' ? '' : ' (not required)' ?></span>
                    <?php endif; ?>
                </dd></div>
                <div><dt>Registered on</dt><dd><?= e(format_date($reg['date_inscription'], 'l j F Y, H:i:s')) ?></dd></div>
                <?php if ($reg['date_promotion'] !== null): ?>
                    <div><dt>Promoted from waiting list</dt><dd><?= e(format_date($reg['date_promotion'], 'j F Y, H:i')) ?></dd></div>
                <?php endif; ?>
                <div><dt>Terms of use</dt><dd>Accepted</dd></div>
                <div><dt>Sessions</dt><dd>
                    <?php if (!$reg['sessions']): ?>
                        <span class="cell-muted">None</span>
                    <?php else: ?>
                        <ul class="plain-list">
                            <?php foreach ($reg['sessions'] as $s): ?>
                                <li><?= e(day_short((int) $s['jour'], $conf)) ?> · <?= e(time_range($s['heure_debut'], $s['heure_fin'])) ?> — <?= e($s['titre']) ?> <span class="cell-muted">(<?= e($s['salle']) ?>)</span></li>
                            <?php endforeach; ?>
                        </ul>
                    <?php endif; ?>
                </dd></div>
            </dl>
        </section>

        <section class="panel">
            <h2>Edit information</h2>
            <?php if ($errors): ?>
                <div class="alert alert-error" role="alert"><p>The changes were not saved. Please correct the highlighted fields.</p></div>
            <?php endif; ?>
            <form method="post" action="<?= e(url('admin/inscription.php')) ?>" class="admin-form form" data-validate>
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="save">
                <input type="hidden" name="id" value="<?= $rid ?>">
                <div class="form-row">
                    <?= admin_field('text', 'nom', 'Last name', ['value' => $old['nom'], 'error' => $err('nom'), 'required' => true, 'attrs' => 'maxlength="100" minlength="2" data-label="Last name" data-rule="name"']) ?>
                    <?= admin_field('text', 'prenom', 'First name', ['value' => $old['prenom'], 'error' => $err('prenom'), 'required' => true, 'attrs' => 'maxlength="100" minlength="2" data-label="First name" data-rule="name"']) ?>
                </div>
                <div class="form-row">
                    <?= admin_field('email', 'email', 'E-mail', ['value' => $old['email'], 'error' => $err('email'), 'required' => true, 'attrs' => 'maxlength="190" data-label="E-mail"']) ?>
                    <?= admin_field('tel', 'telephone', 'Phone', ['value' => $old['telephone'], 'error' => $err('telephone'), 'required' => true, 'attrs' => 'maxlength="25" data-label="Phone" data-rule="phone"']) ?>
                </div>
                <div class="form-row">
                    <?= admin_field('text', 'organisation', 'Organization / institution', ['value' => $old['organisation'], 'error' => $err('organisation'), 'required' => true, 'attrs' => 'maxlength="200" minlength="2" data-label="Organization"']) ?>
                    <?= admin_field('select', 'categorie', 'Category', ['value' => $old['categorie'], 'error' => $err('categorie'), 'required' => true, 'options' => $categories]) ?>
                </div>
                <fieldset class="form-section sessions-fieldset<?= $err('sessions') ? ' has-error' : '' ?>"<?= $days ? ' data-required-group data-msg="Select at least one session."' : '' ?>>
                    <legend>Sessions</legend>
                    <?php if (!$days): ?>
                        <p class="cell-muted">The program is empty.</p>
                    <?php endif; ?>
                    <?php foreach ($days as $jour => $list): ?>
                        <p class="session-pick-date"><?= e(day_label((int) $jour, $conf)) ?></p>
                        <ul class="session-pick-list compact">
                            <?php foreach ($list as $s): $sid = (int) $s['id']; $checked = in_array($sid, $old['sessions'], true); ?>
                                <li><label class="session-pick<?= $checked ? ' is-checked' : '' ?>">
                                    <input type="checkbox" name="sessions[]" value="<?= $sid ?>"<?= $checked ? ' checked' : '' ?>>
                                    <span class="session-pick-body"><span class="session-pick-time"><?= e(time_range($s['heure_debut'], $s['heure_fin'])) ?></span>
                                    <span class="session-pick-title"><?= e($s['titre']) ?></span></span>
                                </label></li>
                            <?php endforeach; ?>
                        </ul>
                    <?php endforeach; ?>
                    <p class="field-error group-error"><?= e($err('sessions')) ?></p>
                </fieldset>
                <div class="form-actions">
                    <p class="form-note">The registration date, terms acceptance and certificate cannot be modified.</p>
                    <button type="submit" class="btn btn-primary">Save changes</button>
                </div>
            </form>
        </section>
    </div>

    <aside>
        <section class="panel">
            <h2>Status</h2>
            <p>Current status: <span class="badge badge-<?= e($reg['statut']) ?>"><?= e(status_label($reg['statut'])) ?><?= $position !== null ? ' #' . $position : '' ?></span></p>
            <?php if ($position !== null): ?>
                <div class="alert alert-info"><p>Position <strong>#<?= $position ?></strong> on the waiting list. This registration will be promoted to pending automatically when a place becomes available.</p></div>
            <?php endif; ?>
            <p class="field-hint">Remaining places: <strong><?= $capacity['remaining'] ?></strong> / <?= $capacity['capacity'] ?>.
                Withdrawn, rejected or deleted registrations free their place for the waiting list.
                <?php if (!in_array($reg['statut'], STATUSES_TAKING_PLACE, true)): ?>
                    <?= $capacity['remaining'] < 1
                        ? 'The conference is full: this registration cannot be set to pending or confirmed until a place is freed or the capacity is increased.'
                        : 'Setting this registration to pending or confirmed takes one of the free places.' ?>
                <?php endif; ?></p>
            <div class="status-actions">
                <?php
                $holdsPlace = in_array($reg['statut'], STATUSES_TAKING_PLACE, true);
                foreach ($statusActions as $key => [$label, $class]):
                    // Hide actions that would need a free place when none is available.
                    $needsPlace = in_array($key, STATUSES_TAKING_PLACE, true) && !$holdsPlace;
                ?>
                    <?php if ($reg['statut'] !== $key && !($needsPlace && $capacity['remaining'] < 1)): ?>
                        <?= admin_action_form('admin/inscription.php', ['action' => 'status', 'id' => $rid, 'statut' => $key], $label, $class,
                            $confirmMessages[$key] ?? null) ?>
                    <?php endif; ?>
                <?php endforeach; ?>
            </div>
        </section>

        <section class="panel panel-danger">
            <h2>Delete</h2>
            <p class="field-hint">Permanently deletes the registration, its session choices and its certificate file.</p>
            <?= admin_action_form('admin/inscription.php', ['action' => 'delete', 'id' => $rid], 'Delete registration', 'btn-danger',
                'Permanently delete the registration of ' . person_name($reg['prenom'], $reg['nom']) . '? This cannot be undone.') ?>
        </section>
    </aside>
</div>
<?php
$extraScripts = ['forms.js'];
require APP_ROOT . '/includes/admin_footer.php';
