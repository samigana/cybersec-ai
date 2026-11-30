<?php
/**
 * Speakers management (§3.10): add, edit, delete (name, role, institution,
 * photo, biography, talk topic, demonstration flag).
 * Deleting a speaker keeps their sessions in the program (speaker unlinked).
 */
declare(strict_types=1);
require dirname(__DIR__) . '/includes/bootstrap.php';
require APP_ROOT . '/includes/admin.php';
$me = require_organizer();

$errors  = [];
$editId  = input_id('edit');
$editing = null;

function find_speaker(int $id): ?array
{
    $stmt = db()->prepare('SELECT * FROM intervenants WHERE id = ?');
    $stmt->execute([$id]);
    return $stmt->fetch() ?: null;
}

if ($editId !== null && ($editing = find_speaker($editId)) === null) {
    flash('error', 'Speaker not found.');
    redirect('admin/intervenants.php');
}

$old = [
    'nom'                => $editing['nom'] ?? '',
    'prenom'             => $editing['prenom'] ?? '',
    'fonction'           => $editing['fonction'] ?? '',
    'etablissement'      => $editing['etablissement'] ?? '',
    'est_demo'           => (string) ($editing['est_demo'] ?? '0'),
    'sujet_intervention' => $editing['sujet_intervention'] ?? '',
    'biographie'         => $editing['biographie'] ?? '',
];

if (is_post()) {
    admin_require_post();
    $action = post_string('action');
    $id = input_id('id', 'POST');

    if ($action === 'delete') {
        $row = $id !== null ? find_speaker($id) : null;
        if ($row === null) {
            flash('error', 'Speaker not found.');
        } else {
            db()->prepare('DELETE FROM intervenants WHERE id = ?')->execute([$row['id']]);
            upload_delete($row['photo']);
            flash('success', 'Speaker deleted. Their sessions remain in the program without a speaker.');
        }
        redirect('admin/intervenants.php');
    }

    if ($id !== null && ($editing = find_speaker($id)) === null) {
        flash('error', 'Speaker not found.');
        redirect('admin/intervenants.php');
    }

    $old['nom']                = admin_text('nom', 'Last name', 2, 100, $errors);
    $old['prenom']             = admin_text('prenom', 'First name', 2, 100, $errors);
    $old['sujet_intervention'] = admin_text('sujet_intervention', 'Talk topic', 3, 255, $errors);
    $old['fonction']           = admin_text('fonction', 'Professional role', 2, 150, $errors, false, false);
    $old['etablissement']      = admin_text('etablissement', 'Institution', 2, 200, $errors, false, false);
    $old['est_demo']           = post_string('est_demo') === '1' ? '1' : '0';
    $old['biographie']         = admin_text('biographie', 'Biography', 10, 3000, $errors, true);
    if (!isset($errors['nom']) && ($e = validate_person_name($old['nom'], 'Last name'))) {
        $errors['nom'] = $e;
    }
    if (!isset($errors['prenom']) && ($e = validate_person_name($old['prenom'], 'First name'))) {
        $errors['prenom'] = $e;
    }
    $removePhoto = post_string('remove_photo') === '1';
    $photo = admin_inspect_photo('photo', $errors);

    if (!$errors) {
        $currentPhoto = $editing['photo'] ?? null;
        $newPhoto = $photo !== null ? upload_store($photo, 'uploads/photos') : ($removePhoto ? null : $currentPhoto);
        try {
            if ($editing !== null) {
                db()->prepare('UPDATE intervenants SET nom = ?, prenom = ?, fonction = ?, etablissement = ?, photo = ?, biographie = ?,
                                      sujet_intervention = ?, est_demo = ? WHERE id = ?')
                    ->execute([$old['nom'], $old['prenom'], $old['fonction'], $old['etablissement'], $newPhoto, $old['biographie'],
                               $old['sujet_intervention'], (int) $old['est_demo'], $editing['id']]);
            } else {
                db()->prepare('INSERT INTO intervenants (nom, prenom, fonction, etablissement, photo, biographie, sujet_intervention, est_demo)
                               VALUES (?, ?, ?, ?, ?, ?, ?, ?)')
                    ->execute([$old['nom'], $old['prenom'], $old['fonction'], $old['etablissement'], $newPhoto, $old['biographie'],
                               $old['sujet_intervention'], (int) $old['est_demo']]);
            }
        } catch (Throwable $ex) {
            if ($newPhoto !== $currentPhoto) {
                upload_delete($newPhoto);
            }
            throw $ex;
        }
        if ($currentPhoto !== null && $newPhoto !== $currentPhoto) {
            upload_delete($currentPhoto);
        }
        flash('success', $editing !== null ? 'Speaker updated.' : 'Speaker added.');
        redirect('admin/intervenants.php');
    }
}

$speakers = db()->query(
    'SELECT i.*, (SELECT COUNT(*) FROM programme p WHERE p.intervenant_id = i.id) AS sessions
       FROM intervenants i ORDER BY i.nom, i.prenom'
)->fetchAll();

$pageTitle = 'Speakers';
$activeNav = 'intervenants';
require APP_ROOT . '/includes/admin_header.php';
$err = static fn (string $k): string => $errors[$k] ?? '';
$currentPhotoUrl = $editing !== null ? photo_url($editing['photo']) : null;
?>
<div class="admin-grid admin-grid-form">
    <section class="panel">
        <div class="panel-head">
            <h2>Speakers (<?= count($speakers) ?>)</h2>
            <?php if ($editing !== null): ?><a class="btn btn-outline btn-sm" href="<?= e(url('admin/intervenants.php')) ?>">+ Add a speaker</a><?php endif; ?>
        </div>
        <?php if (!$speakers): ?>
            <p class="empty-state">No speakers yet. Add the first one with the form.</p>
        <?php else: ?>
            <ul class="item-list">
                <?php foreach ($speakers as $sp): $p = photo_url($sp['photo']); $name = person_name($sp['prenom'], $sp['nom']); ?>
                    <li class="item<?= $editing !== null && (int) $editing['id'] === (int) $sp['id'] ? ' is-current' : '' ?>">
                        <?php if ($p): ?>
                            <img class="item-avatar" src="<?= e($p) ?>" alt="" width="48" height="48">
                        <?php else: ?>
                            <span class="item-avatar item-initials" aria-hidden="true"><?= e(initials($sp['prenom'], $sp['nom'])) ?></span>
                        <?php endif; ?>
                        <div class="item-body">
                            <p class="item-title"><?= e($name) ?><?php if ((int) $sp['est_demo'] === 1): ?> <span class="tag tag-demo">Demo</span><?php endif; ?></p>
                            <?php if ($rl = role_line($sp['fonction'], $sp['etablissement'])): ?><p class="item-sub"><?= e($rl) ?></p><?php endif; ?>
                            <p class="item-sub"><?= e($sp['sujet_intervention']) ?> · <?= (int) $sp['sessions'] ?> session(s)</p>
                        </div>
                        <div class="item-actions">
                            <a class="btn btn-outline btn-sm" href="<?= e(url('admin/intervenants.php?edit=' . (int) $sp['id'])) ?>">Edit</a>
                            <?= admin_action_form('admin/intervenants.php', ['action' => 'delete', 'id' => $sp['id']], 'Delete', 'btn-sm btn-danger',
                                'Delete ' . $name . '?' . ((int) $sp['sessions'] > 0 ? ' Their ' . (int) $sp['sessions'] . ' session(s) will stay in the program without a speaker.' : '')) ?>
                        </div>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </section>

    <section class="panel">
        <h2><?= $editing !== null ? 'Edit ' . e(person_name($editing['prenom'], $editing['nom'])) : 'Add a speaker' ?></h2>
        <?php if ($errors): ?>
            <div class="alert alert-error" role="alert"><p>Please correct the highlighted fields.</p></div>
        <?php endif; ?>
        <form method="post" action="<?= e(url('admin/intervenants.php' . ($editing !== null ? '?edit=' . (int) $editing['id'] : ''))) ?>"
              enctype="multipart/form-data" class="admin-form form" data-validate>
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="save">
            <?php if ($editing !== null): ?><input type="hidden" name="id" value="<?= (int) $editing['id'] ?>"><?php endif; ?>
            <div class="form-row">
                <?= admin_field('text', 'prenom', 'First name', ['value' => $old['prenom'], 'error' => $err('prenom'), 'required' => true, 'attrs' => 'maxlength="100" minlength="2" data-label="First name" data-rule="name"']) ?>
                <?= admin_field('text', 'nom', 'Last name', ['value' => $old['nom'], 'error' => $err('nom'), 'required' => true, 'attrs' => 'maxlength="100" minlength="2" data-label="Last name" data-rule="name"']) ?>
            </div>
            <div class="form-row">
                <?= admin_field('text', 'fonction', 'Professional role', ['value' => $old['fonction'], 'error' => $err('fonction'), 'hint' => 'e.g. Professor, Security Architect', 'attrs' => 'maxlength="150"']) ?>
                <?= admin_field('text', 'etablissement', 'Institution / organization', ['value' => $old['etablissement'], 'error' => $err('etablissement'), 'attrs' => 'maxlength="200"']) ?>
            </div>
            <?= admin_field('text', 'sujet_intervention', 'Talk topic', ['value' => $old['sujet_intervention'], 'error' => $err('sujet_intervention'), 'required' => true, 'attrs' => 'maxlength="255" minlength="3" data-label="Talk topic"']) ?>
            <?= admin_field('textarea', 'biographie', 'Short biography', ['value' => $old['biographie'], 'error' => $err('biographie'), 'required' => true, 'rows' => 6, 'hint' => '10 to 3,000 characters. One paragraph per line.', 'attrs' => 'maxlength="3000" minlength="10" data-label="Biography"']) ?>
            <div class="photo-field">
                <img id="speaker-photo-preview" class="photo-preview" alt="Photo preview" width="96" height="96"<?= $currentPhotoUrl ? ' src="' . e($currentPhotoUrl) . '"' : ' hidden' ?>>
                <div>
                    <?= admin_field('file', 'photo', 'Photo (optional)', ['error' => $err('photo'), 'hint' => 'JPG, PNG or WebP · max. 2 MB · square images look best', 'attrs' => 'accept="image/jpeg,image/png,image/webp" data-allowed-ext="jpg,jpeg,png,webp" data-max-bytes="' . (int) config('uploads.max_photo_bytes') . '" data-preview="#speaker-photo-preview"']) ?>
                    <?php if ($currentPhotoUrl): ?>
                        <label class="check"><input type="checkbox" name="remove_photo" value="1"> <span>Remove the current photo</span></label>
                    <?php endif; ?>
                </div>
            </div>
            <label class="check"><input type="checkbox" name="est_demo" value="1"<?= $old['est_demo'] === '1' ? ' checked' : '' ?>> <span>Demonstration profile <span class="label-note">(shows a “Demo profile” label — untick for a confirmed speaker)</span></span></label>
            <div class="form-actions">
                <?php if ($editing !== null): ?><a class="btn btn-outline" href="<?= e(url('admin/intervenants.php')) ?>">Cancel</a><?php endif; ?>
                <button type="submit" class="btn btn-primary"><?= $editing !== null ? 'Save changes' : 'Add speaker' ?></button>
            </div>
        </form>
    </section>
</div>
<?php
$extraScripts = ['forms.js'];
require APP_ROOT . '/includes/admin_footer.php';
