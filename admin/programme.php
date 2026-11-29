<?php
/**
 * Program management (§3.10): add, edit, delete sessions (day, time, title, speaker, room).
 * Deleting a session removes it from the registrants' selections; the
 * registrations themselves are kept.
 */
declare(strict_types=1);
require dirname(__DIR__) . '/includes/bootstrap.php';
require APP_ROOT . '/includes/admin.php';
$me = require_organizer();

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

// Conference date range (used to keep sessions within the event).
$confStart = !empty($conf['date_debut']) ? substr($conf['date_debut'], 0, 10) : null;
$confEnd   = !empty($conf['date_fin']) ? substr($conf['date_fin'], 0, 10) : $confStart;

$old = [
    'date_session'   => $editing['date_session'] ?? ($confStart ?? ''),
    'heure_debut'    => isset($editing['heure_debut']) ? substr($editing['heure_debut'], 0, 5) : '',
    'heure_fin'      => isset($editing['heure_fin']) ? substr((string) $editing['heure_fin'], 0, 5) : '',
    'titre'          => $editing['titre'] ?? '',
    'intervenant_id' => isset($editing['intervenant_id']) ? (string) $editing['intervenant_id'] : '',
    'salle'          => $editing['salle'] ?? '',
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

    $old['titre'] = admin_text('titre', 'Title', 3, 255, $errors);
    $old['salle'] = admin_text('salle', 'Room', 1, 100, $errors);

    $old['date_session'] = post_string('date_session');
    $date = parse_date($old['date_session']);
    if ($date === null) {
        $errors['date_session'] = 'Enter a valid date.';
    } elseif ($confStart !== null && ($date < $confStart || $date > $confEnd)) {
        $errors['date_session'] = 'The session must take place during the conference ('
            . format_date($confStart, 'j M Y') . ($confEnd !== $confStart ? ' – ' . format_date($confEnd, 'j M Y') : '') . ').';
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
        if (!isset($speakerOptions[$old['intervenant_id']]) || !ctype_digit($old['intervenant_id'])) {
            $errors['intervenant_id'] = 'Select a speaker from the list.';
        } else {
            $speakerId = (int) $old['intervenant_id'];
        }
    }

    if (!$errors) {
        try {
            if ($editing !== null) {
                db()->prepare('UPDATE programme SET date_session = ?, heure_debut = ?, heure_fin = ?, titre = ?, intervenant_id = ?, salle = ? WHERE id = ?')
                    ->execute([$date, $start, $end, $old['titre'], $speakerId, $old['salle'], $editing['id']]);
            } else {
                db()->prepare('INSERT INTO programme (date_session, heure_debut, heure_fin, titre, intervenant_id, salle) VALUES (?, ?, ?, ?, ?, ?)')
                    ->execute([$date, $start, $end, $old['titre'], $speakerId, $old['salle']]);
            }
            flash('success', $editing !== null ? 'Session updated.' : 'Session added to the program.');
            redirect('admin/programme.php');
        } catch (PDOException $ex) {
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
      ORDER BY p.date_session, p.heure_debut, p.salle'
)->fetchAll();
$byDay = [];
foreach ($sessions as $s) {
    $byDay[$s['date_session']][] = $s;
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
            <?php if ($editing !== null): ?><a class="btn btn-outline btn-sm" href="<?= e(url('admin/programme.php')) ?>">+ Add a session</a><?php endif; ?>
        </div>
        <?php if (!$byDay): ?>
            <p class="empty-state">The program is empty. Add the first session with the form.</p>
        <?php else: ?>
            <?php foreach ($byDay as $date => $list): ?>
                <h3 class="day-heading"><?= e(format_date($date)) ?></h3>
                <ul class="item-list">
                    <?php foreach ($list as $s): ?>
                        <li class="item<?= $editing !== null && (int) $editing['id'] === (int) $s['id'] ? ' is-current' : '' ?>">
                            <span class="item-time"><?= e(time_range($s['heure_debut'], $s['heure_fin'])) ?></span>
                            <div class="item-body">
                                <p class="item-title"><?= e($s['titre']) ?></p>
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
            <?= admin_field('date', 'date_session', 'Day', ['value' => $old['date_session'], 'error' => $err('date_session'), 'required' => true,
                'attrs' => ($confStart ? 'min="' . e($confStart) . '" max="' . e((string) $confEnd) . '" ' : '') . 'data-label="Day"',
                'hint' => $confStart ? 'Conference: ' . conference_dates_label($conf) : 'Set the conference dates to restrict this field.']) ?>
            <div class="form-row">
                <?= admin_field('time', 'heure_debut', 'Start time', ['value' => $old['heure_debut'], 'error' => $err('heure_debut'), 'required' => true, 'attrs' => 'data-label="Start time"']) ?>
                <?= admin_field('time', 'heure_fin', 'End time (optional)', ['value' => $old['heure_fin'], 'error' => $err('heure_fin')]) ?>
            </div>
            <?= admin_field('select', 'intervenant_id', 'Speaker', ['value' => $old['intervenant_id'], 'error' => $err('intervenant_id'), 'options' => $speakerOptions,
                'hint' => $speakers ? '' : 'No speakers yet: add them on the Speakers page.']) ?>
            <?= admin_field('text', 'salle', 'Room', ['value' => $old['salle'], 'error' => $err('salle'), 'required' => true, 'attrs' => 'maxlength="100" data-label="Room"']) ?>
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
