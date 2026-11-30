<?php
/**
 * Organizing team presentation (§3.1, §3.10): name, role, institution, photo,
 * display order and visibility on the public site.
 *
 * Members with a login account (created with setup/create_organizer.php)
 * can be edited and hidden but not deleted here, so no one can lock the
 * organizers out of the organizer area.
 */
declare(strict_types=1);
require dirname(__DIR__) . '/includes/bootstrap.php';
require APP_ROOT . '/includes/admin.php';
$me = require_organizer();

$errors  = [];
$editId  = input_id('edit');
$editing = null;
if ($editId !== null) {
    $stmt = db()->prepare('SELECT * FROM organisateurs WHERE id = ?');
    $stmt->execute([$editId]);
    $editing = $stmt->fetch() ?: null;
    if ($editing === null) {
        flash('error', 'Team member not found.');
        redirect('admin/equipe.php');
    }
}

$old = [
    'nom'               => $editing['nom'] ?? '',
    'prenom'            => $editing['prenom'] ?? '',
    'fonction'          => $editing['fonction'] ?? '',
    'etablissement'     => $editing['etablissement'] ?? '',
    'ordre_affichage'   => (string) ($editing['ordre_affichage'] ?? '0'),
    'afficher_sur_site' => (string) ($editing['afficher_sur_site'] ?? '1'),
    'est_demo'          => (string) ($editing['est_demo'] ?? '0'),
];

if (is_post()) {
    admin_require_post();
    $action = post_string('action');

    if ($action === 'delete') {
        $id = input_id('id', 'POST');
        $stmt = db()->prepare('SELECT id, photo, password_hash FROM organisateurs WHERE id = ?');
        $stmt->execute([$id ?? 0]);
        $row = $stmt->fetch();
        if (!$row) {
            flash('error', 'Team member not found.');
        } elseif ($row['password_hash'] !== null) {
            flash('error', 'This member has an organizer login account and cannot be deleted here. Untick “Show on the public site” to hide them.');
        } else {
            db()->prepare('DELETE FROM organisateurs WHERE id = ?')->execute([$row['id']]);
            upload_delete($row['photo']);
            flash('success', 'Team member deleted.');
        }
        redirect('admin/equipe.php');
    }

    // Save (create or update).
    $id = input_id('id', 'POST');
    if ($id !== null) {
        $stmt = db()->prepare('SELECT * FROM organisateurs WHERE id = ?');
        $stmt->execute([$id]);
        $editing = $stmt->fetch() ?: null;
        if ($editing === null) {
            flash('error', 'Team member not found.');
            redirect('admin/equipe.php');
        }
    }

    $old['nom']           = admin_text('nom', 'Last name', 2, 100, $errors);
    $old['prenom']        = admin_text('prenom', 'First name', 2, 100, $errors);
    $old['fonction']      = admin_text('fonction', 'Role', 2, 150, $errors);
    $old['etablissement'] = admin_text('etablissement', 'Institution', 2, 200, $errors);
    if (!isset($errors['nom']) && ($e = validate_person_name($old['nom'], 'Last name'))) {
        $errors['nom'] = $e;
    }
    if (!isset($errors['prenom']) && ($e = validate_person_name($old['prenom'], 'First name'))) {
        $errors['prenom'] = $e;
    }
    $old['ordre_affichage'] = trim(post_string('ordre_affichage'));
    $order = filter_var($old['ordre_affichage'] === '' ? '0' : $old['ordre_affichage'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 0, 'max_range' => 999]]);
    if ($order === false) {
        $errors['ordre_affichage'] = 'Display order must be a whole number between 0 and 999.';
    }
    $old['afficher_sur_site'] = post_string('afficher_sur_site') === '1' ? '1' : '0';
    $old['est_demo']          = post_string('est_demo') === '1' ? '1' : '0';
    $removePhoto = post_string('remove_photo') === '1';
    $photo = admin_inspect_photo('photo', $errors);

    if (!$errors) {
        $currentPhoto = $editing['photo'] ?? null;
        $newPhoto = $photo !== null ? upload_store($photo, 'uploads/photos') : ($removePhoto ? null : $currentPhoto);
        try {
            if ($editing !== null) {
                db()->prepare(
                    'UPDATE organisateurs SET nom = ?, prenom = ?, fonction = ?, etablissement = ?, photo = ?,
                            ordre_affichage = ?, afficher_sur_site = ?, est_demo = ? WHERE id = ?'
                )->execute([$old['nom'], $old['prenom'], $old['fonction'], $old['etablissement'], $newPhoto,
                            $order, (int) $old['afficher_sur_site'], (int) $old['est_demo'], $editing['id']]);
            } else {
                db()->prepare(
                    'INSERT INTO organisateurs (nom, prenom, fonction, etablissement, photo, ordre_affichage, afficher_sur_site, est_demo)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
                )->execute([$old['nom'], $old['prenom'], $old['fonction'], $old['etablissement'], $newPhoto,
                            $order, (int) $old['afficher_sur_site'], (int) $old['est_demo']]);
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
        flash('success', $editing !== null ? 'Team member updated.' : 'Team member added.');
        redirect('admin/equipe.php');
    }
}

$members = db()->query(
    'SELECT id, nom, prenom, fonction, etablissement, photo, ordre_affichage, afficher_sur_site, est_demo, password_hash IS NOT NULL AS has_account
       FROM organisateurs ORDER BY ordre_affichage, nom, prenom'
)->fetchAll();

$pageTitle = 'Organizing team';
$activeNav = 'equipe';
require APP_ROOT . '/includes/admin_header.php';
$err = static fn (string $k): string => $errors[$k] ?? '';
$currentPhotoUrl = $editing !== null ? photo_url($editing['photo']) : null;
?>
<div class="admin-grid admin-grid-form">
    <section class="panel">
        <div class="panel-head">
            <h2>Team members</h2>
            <?php if ($editing !== null): ?><a class="btn btn-outline btn-sm" href="<?= e(url('admin/equipe.php')) ?>">+ Add a member</a><?php endif; ?>
        </div>
        <?php if (!$members): ?>
            <p class="empty-state">No team members yet. Add the first one with the form.</p>
        <?php else: ?>
            <ul class="item-list">
                <?php foreach ($members as $m): $p = photo_url($m['photo']); ?>
                    <li class="item<?= $editing !== null && (int) $editing['id'] === (int) $m['id'] ? ' is-current' : '' ?>">
                        <?php if ($p): ?>
                            <img class="item-avatar" src="<?= e($p) ?>" alt="" width="48" height="48">
                        <?php else: ?>
                            <span class="item-avatar item-initials" aria-hidden="true"><?= e(initials($m['prenom'], $m['nom'])) ?></span>
                        <?php endif; ?>
                        <div class="item-body">
                            <p class="item-title"><?= e(person_name($m['prenom'], $m['nom'])) ?>
                                <?php if ($m['has_account']): ?><span class="tag">Login account</span><?php endif; ?>
                                <?php if (!$m['afficher_sur_site']): ?><span class="tag tag-muted">Hidden</span><?php endif; ?>
                                <?php if ((int) $m['est_demo'] === 1): ?><span class="tag tag-demo">Demo</span><?php endif; ?>
                            </p>
                            <p class="item-sub"><?= e($m['fonction'] !== '' ? $m['fonction'] : '— role not set —') ?><?= $m['etablissement'] !== '' ? ' · ' . e($m['etablissement']) : '' ?></p>
                        </div>
                        <div class="item-actions">
                            <span class="item-order" title="Display order">#<?= (int) $m['ordre_affichage'] ?></span>
                            <a class="btn btn-outline btn-sm" href="<?= e(url('admin/equipe.php?edit=' . (int) $m['id'])) ?>">Edit</a>
                            <?php if (!$m['has_account']): ?>
                                <?= admin_action_form('admin/equipe.php', ['action' => 'delete', 'id' => $m['id']], 'Delete', 'btn-sm btn-danger',
                                    'Delete ' . person_name($m['prenom'], $m['nom']) . ' from the team?') ?>
                            <?php endif; ?>
                        </div>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </section>

    <section class="panel">
        <h2><?= $editing !== null ? 'Edit ' . e(person_name($editing['prenom'], $editing['nom'])) : 'Add a team member' ?></h2>
        <?php if ($errors): ?>
            <div class="alert alert-error" role="alert"><p>Please correct the highlighted fields.</p></div>
        <?php endif; ?>
        <form method="post" action="<?= e(url('admin/equipe.php' . ($editing !== null ? '?edit=' . (int) $editing['id'] : ''))) ?>"
              enctype="multipart/form-data" class="admin-form form" data-validate>
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="save">
            <?php if ($editing !== null): ?><input type="hidden" name="id" value="<?= (int) $editing['id'] ?>"><?php endif; ?>
            <div class="form-row">
                <?= admin_field('text', 'prenom', 'First name', ['value' => $old['prenom'], 'error' => $err('prenom'), 'required' => true, 'attrs' => 'maxlength="100" minlength="2" data-label="First name" data-rule="name"']) ?>
                <?= admin_field('text', 'nom', 'Last name', ['value' => $old['nom'], 'error' => $err('nom'), 'required' => true, 'attrs' => 'maxlength="100" minlength="2" data-label="Last name" data-rule="name"']) ?>
            </div>
            <?= admin_field('text', 'fonction', 'Role', ['value' => $old['fonction'], 'error' => $err('fonction'), 'required' => true, 'attrs' => 'maxlength="150" minlength="2" data-label="Role"', 'hint' => 'e.g. General chair, Program committee chair']) ?>
            <?= admin_field('text', 'etablissement', 'Institution', ['value' => $old['etablissement'], 'error' => $err('etablissement'), 'required' => true, 'attrs' => 'maxlength="200" minlength="2" data-label="Institution"']) ?>
            <div class="photo-field">
                <img id="team-photo-preview" class="photo-preview" alt="Photo preview" width="96" height="96"<?= $currentPhotoUrl ? ' src="' . e($currentPhotoUrl) . '"' : ' hidden' ?>>
                <div>
                    <?= admin_field('file', 'photo', 'Photo (optional)', ['error' => $err('photo'), 'hint' => 'JPG, PNG or WebP · max. 2 MB', 'attrs' => 'accept="image/jpeg,image/png,image/webp" data-allowed-ext="jpg,jpeg,png,webp" data-max-bytes="' . (int) config('uploads.max_photo_bytes') . '" data-preview="#team-photo-preview"']) ?>
                    <?php if ($currentPhotoUrl): ?>
                        <label class="check"><input type="checkbox" name="remove_photo" value="1"> <span>Remove the current photo</span></label>
                    <?php endif; ?>
                </div>
            </div>
            <div class="form-row">
                <?= admin_field('number', 'ordre_affichage', 'Display order', ['value' => $old['ordre_affichage'], 'error' => $err('ordre_affichage'), 'hint' => 'Lower numbers are shown first.', 'attrs' => 'min="0" max="999" step="1"']) ?>
                <div class="field field-check field-inline">
                    <label class="check"><input type="checkbox" name="afficher_sur_site" value="1"<?= $old['afficher_sur_site'] === '1' ? ' checked' : '' ?>> <span>Show on the public site</span></label>
                </div>
            </div>
            <label class="check"><input type="checkbox" name="est_demo" value="1"<?= $old['est_demo'] === '1' ? ' checked' : '' ?>> <span>Demonstration profile <span class="label-note">(shows a “Demo” label on the public site)</span></span></label>
            <div class="form-actions">
                <?php if ($editing !== null): ?><a class="btn btn-outline" href="<?= e(url('admin/equipe.php')) ?>">Cancel</a><?php endif; ?>
                <button type="submit" class="btn btn-primary"><?= $editing !== null ? 'Save changes' : 'Add member' ?></button>
            </div>
        </form>
    </section>
</div>
<?php
$extraScripts = ['forms.js'];
require APP_ROOT . '/includes/admin_footer.php';
