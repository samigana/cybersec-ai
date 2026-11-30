<?php
/**
 * Program management (§3.10): add, edit, delete sessions — day number,
 * start/end time, title, format, description, speaker, room.
 *
 * Sessions are attached to a conference DAY NUMBER (Day 1, Day 2...); the
 * calendar date is derived from the conference start date and kept in
 * programme.date_session by sync_session_dates(). The program can thus be
 * prepared before the official dates are known.
 *
 * Deleting a session removes it from the registrants' selections; the
 * registrations themselves are kept.
 */
declare(strict_types=1);
require dirname(__DIR__) . '/includes/bootstrap.php';
require APP_ROOT . '/includes/admin.php';
$me = require_organizer();

const MAX_DAYS = 14;

$conf    = conference_info();
$errors  = [];
$editId  = input_id('edit');
$editing = null;

function find_session(int $id): ?array
{
    $stmt = db()->prepare('SELECT * FROM programme WHERE id = ?');
    $stmt->execute([$id]);
    return $stmt->fetch() ?: null;
}

if ($editId !== null && ($editing = find_session($editId)) === null) {
    flash('error', 'Session not found.');
    redirect('admin/programme.php');
}

$speakers = db()->query('SELECT id, nom, prenom FROM intervenants ORDER BY nom, prenom')->fetchAll();
$speakerOptions = ['' => '— No speaker —'];
foreach ($speakers as $sp) {
    $speakerOptions[(string) $sp['id']] = person_name($sp['prenom'], $sp['nom']);
}

// Number of days of the conference, when its dates are known.
$confDays = null;
if (!empty($conf['date_debut'])) {
    $s = date_create(substr($conf['date_debut'], 0, 10));
    $e = date_create(substr((string) ($conf['date_fin'] ?: $conf['date_debut']), 0, 10));
    $confDays = max(1, (int) $s->diff($e)->days + 1);
}
$maxDay = $confDays ?? MAX_DAYS;
$dayOptions = [];
for ($d = 1; $d <= $maxDay; $d++) {
    $dayOptions[(string) $d] = day_label($d, $conf, 'D j M Y');
}

$old = [
    'jour'           => (string) ($editing['jour'] ?? '1'),
    'heure_debut'    => isset($editing['heure_debut']) ? substr($editing['heure_debut'], 0, 5) : '',
    'heure_fin'      => isset($editing['heure_fin']) ? substr((string) $editing['heure_fin'], 0, 5) : '',
    'titre'          => $editing['titre'] ?? '',
    'type_session'   => $editing['type_session'] ?? 'talk',
    'description'    => (string) ($editing['description'] ?? ''),
    'intervenant_id' => isset($editing['intervenant_id']) ? (string) $editing['intervenant_id'] : '',
    'salle'          => $editing['salle'] ?? '',
    'est_demo'       => (string) ($editing['est_demo'] ?? '0'),
];

if (is_post()) {
    admin_require_post();
    $action = post_string('action');
    $id = input_id('id', 'POST');

    if ($action === 'delete') {
        $row = $id !== null ? find_session($id) : null;
        if ($row === null) {
            flash('error', 'Session not found.');
        } else {
            db()->prepare('DELETE FROM programme WHERE id = ?')->execute([$row['id']]);
            flash('success', 'Session “' . $row['titre'] . '” deleted.');
        }
        redirect('admin/programme.php');
    }

    if ($id !== null && ($editing = find_session($id)) === null) {
        flash('error', 'Session not found.');
        redirect('admin/programme.php');
    }

    $old['titre']       = admin_text('titre', 'Title', 3, 255, $errors);
    $old['salle']       = admin_text('salle', 'Room', 1, 100, $errors);
    $old['description'] = admin_text('description', 'Description', 0, 2000, $errors, true, false);

    $old['jour'] = post_string('jour');
    $jour = filter_var($old['jour'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => $maxDay]]);
    if ($jour === false) {
        $errors['jour'] = $confDays !== null
            ? 'Choose a day between 1 and ' . $confDays . ' (the conference lasts ' . $confDays . ' day' . ($confDays > 1 ? 's' : '') . ').'
            : 'Choose a valid day.';
    }

    $old['type_session'] = post_string('type_session');
    if (!isset(SESSION_TYPES[$old['type_session']])) {
        $errors['type_session'] = 'Choose a session format from the list.';
        $old['type_session'] = 'talk';
    }

    $old['heure_debut'] = post_string('heure_debut');
    $old['heure_fin']   = post_string('heure_fin');
    $start = parse_time($old['heure_debut']);
    $end   = $old['heure_fin'] !== '' ? parse_time($old['heure_fin']) : null;
    if ($start === null) {
        $errors['heure_debut'] = 'Enter a valid start time (HH:MM).';
    }
    if ($old['heure_fin'] !== '' && $end === null) {
        $errors['heure_fin'] = 'Enter a valid end time (HH:MM).';
    } elseif ($start !== null && $end !== null && $end <= $start) {
        $errors['heure_fin'] = 'The end time must be after the start time.';
    }

    $old['intervenant_id'] = post_string('intervenant_id');
    $speakerId = null;
    if ($old['intervenant_id'] !== '') {
        if (!ctype_digit($old['intervenant_id']) || !isset($speakerOptions[$old['intervenant_id']])) {
            $errors['intervenant_id'] = 'Select a speaker from the list.';
        } else {
            $speakerId = (int) $old['intervenant_id'];
        }
    }
    $old['est_demo'] = post_string('est_demo') === '1' ? '1' : '0';

    if (!$errors) {
        $description = $old['description'] !== '' ? $old['description'] : null;
        try {
            $pdo = db();
            $pdo->beginTransaction();
            if ($editing !== null) {
                $pdo->prepare('UPDATE programme SET jour = ?, heure_debut = ?, heure_fin = ?, titre = ?, type_session = ?, description = ?,
                                      intervenant_id = ?, salle = ?, est_demo = ? WHERE id = ?')
                    ->execute([$jour, $start, $end, $old['titre'], $old['type_session'], $description, $speakerId, $old['salle'], (int) $old['est_demo'], $editing['id']]);
            } else {
                $pdo->prepare('INSERT INTO programme (jour, heure_debut, heure_fin, titre, type_session, description, intervenant_id, salle, est_demo)
                               VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)')
                    ->execute([$jour, $start, $end, $old['titre'], $old['type_session'], $description, $speakerId, $old['salle'], (int) $old['est_demo']]);
            }
            sync_session_dates($pdo);
            $pdo->commit();
            flash('success', $editing !== null ? 'Session updated.' : 'Session added to the program.');
            redirect('admin/programme.php');
        } catch (PDOException $ex) {
            if (db()->inTransaction()) {
                db()->rollBack();
            }
            if (($ex->errorInfo[1] ?? 0) === 1452) { // speaker deleted meanwhile
                $errors['intervenant_id'] = 'This speaker no longer exists.';
            } else {
                throw $ex;
            }
        }
    }
}

$sessions = db()->query(
    'SELECT p.*, i.prenom AS sp_prenom, i.nom AS sp_nom,
            (SELECT COUNT(*) FROM inscription_sessions l WHERE l.session_id = p.id) AS registrants
       FROM programme p
       LEFT JOIN intervenants i ON i.id = p.intervenant_id
      ORDER BY p.jour, p.heure_debut, p.salle'
)->fetchAll();
$byDay = [];
foreach ($sessions as $s) {
    $byDay[(int) $s['jour']][] = $s;
}

$pageTitle = 'Program';
$activeNav = 'programme';
require APP_ROOT . '/includes/admin_header.php';
$err = static fn (string $k): string => $errors[$k] ?? '';
?>
<div class="admin-grid admin-grid-form">
    <section class="panel">
        <div class="panel-head">
            <h2>Sessions (<?= count($sessions) ?>)</h2>
            <div class="section-actions">
                <a class="btn btn-outline btn-sm" href="<?= e(url('programme.php')) ?>" target="_blank" rel="noopener">View public page ↗</a>
                <?php if ($editing !== null): ?><a class="btn btn-outline btn-sm" href="<?= e(url('admin/programme.php')) ?>">+ Add a session</a><?php endif; ?>
            </div>
        </div>
        <?php if ($confDays === null): ?>
            <p class="field-hint">Conference dates are not set yet: sessions are organized by day number and the public program shows “Date to be announced”.</p>
        <?php endif; ?>
        <?php if (!$byDay): ?>
            <p class="empty-state">The program is empty. Add the first session with the form.</p>
        <?php else: ?>
            <?php foreach ($byDay as $jour => $list): ?>
                <h3 class="day-heading"><?= e(day_label((int) $jour, $conf)) ?><?= $confDays !== null && $jour > $confDays ? ' <span class="tag tag-warning">outside the conference dates</span>' : '' ?></h3>
                <ul class="item-list">
                    <?php foreach ($list as $s): ?>
                        <li class="item<?= $editing !== null && (int) $editing['id'] === (int) $s['id'] ? ' is-current' : '' ?>">
                            <span class="item-time"><?= e(time_range($s['heure_debut'], $s['heure_fin'])) ?></span>
                            <div class="item-body">
                                <p class="item-title"><?= e($s['titre']) ?>
                                    <span class="tag"><?= e(session_type_label($s['type_session'])) ?></span>
                                    <?php if ((int) $s['est_demo'] === 1): ?><span class="tag tag-demo">Demo</span><?php endif; ?>
                                </p>
                                <p class="item-sub">
                                    <?= $s['intervenant_id'] !== null ? e(person_name($s['sp_prenom'], $s['sp_nom'])) : '<em>No speaker</em>' ?>
                                    · <?= e($s['salle']) ?> · <?= (int) $s['registrants'] ?> registrant(s)
                                </p>
                            </div>
                            <div class="item-actions">
                                <a class="btn btn-outline btn-sm" href="<?= e(url('admin/programme.php?edit=' . (int) $s['id'])) ?>">Edit</a>
                                <?= admin_action_form('admin/programme.php', ['action' => 'delete', 'id' => $s['id']], 'Delete', 'btn-sm btn-danger',
                                    'Delete the session “' . $s['titre'] . '”?' . ((int) $s['registrants'] > 0
                                        ? ' It will be removed from the selection of ' . (int) $s['registrants'] . ' registrant(s); their registrations are kept.' : '')) ?>
                            </div>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endforeach; ?>
        <?php endif; ?>
    </section>

    <section class="panel">
        <h2><?= $editing !== null ? 'Edit session' : 'Add a session' ?></h2>
        <?php if ($errors): ?>
            <div class="alert alert-error" role="alert"><p>Please correct the highlighted fields.</p></div>
        <?php endif; ?>
        <form method="post" action="<?= e(url('admin/programme.php' . ($editing !== null ? '?edit=' . (int) $editing['id'] : ''))) ?>" class="admin-form form" data-validate>
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="save">
            <?php if ($editing !== null): ?><input type="hidden" name="id" value="<?= (int) $editing['id'] ?>"><?php endif; ?>
            <?= admin_field('text', 'titre', 'Session title', ['value' => $old['titre'], 'error' => $err('titre'), 'required' => true, 'attrs' => 'maxlength="255" minlength="3" data-label="Title"']) ?>
            <div class="form-row">
                <?= admin_field('select', 'jour', 'Day', ['value' => $old['jour'], 'error' => $err('jour'), 'required' => true, 'options' => $dayOptions,
                    'hint' => $confDays !== null ? 'Conference: ' . conference_dates_label($conf) : 'Dates not set: the calendar date is filled in automatically later.']) ?>
                <?= admin_field('select', 'type_session', 'Format', ['value' => $old['type_session'], 'error' => $err('type_session'), 'required' => true, 'options' => SESSION_TYPES,
                    'hint' => 'Breaks are shown in the program but cannot be selected at registration.']) ?>
            </div>
            <div class="form-row">
                <?= admin_field('time', 'heure_debut', 'Start time', ['value' => $old['heure_debut'], 'error' => $err('heure_debut'), 'required' => true, 'attrs' => 'data-label="Start time"']) ?>
                <?= admin_field('time', 'heure_fin', 'End time', ['value' => $old['heure_fin'], 'error' => $err('heure_fin')]) ?>
            </div>
            <?= admin_field('textarea', 'description', 'Short description', ['value' => $old['description'], 'error' => $err('description'), 'rows' => 3, 'hint' => 'Optional · up to 2,000 characters.', 'attrs' => 'maxlength="2000"']) ?>
            <div class="form-row">
                <?= admin_field('select', 'intervenant_id', 'Speaker', ['value' => $old['intervenant_id'], 'error' => $err('intervenant_id'), 'options' => $speakerOptions,
                    'hint' => $speakers ? '' : 'No speakers yet: add them on the Speakers page.']) ?>
                <?= admin_field('text', 'salle', 'Room', ['value' => $old['salle'], 'error' => $err('salle'), 'required' => true, 'attrs' => 'maxlength="100" data-label="Room"']) ?>
            </div>
            <label class="check"><input type="checkbox" name="est_demo" value="1"<?= $old['est_demo'] === '1' ? ' checked' : '' ?>> <span>Demonstration content <span class="label-note">(shows a “Demo” label on the public site — untick once the session is official)</span></span></label>
            <div class="form-actions">
                <?php if ($editing !== null): ?><a class="btn btn-outline" href="<?= e(url('admin/programme.php')) ?>">Cancel</a><?php endif; ?>
                <button type="submit" class="btn btn-primary"><?= $editing !== null ? 'Save changes' : 'Add session' ?></button>
            </div>
        </form>
    </section>
</div>
<?php
$extraScripts = ['forms.js'];
require APP_ROOT . '/includes/admin_footer.php';
