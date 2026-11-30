<?php
/**
 * Participant account: the logged-in registrant's own registration
 * (status, details, selected sessions). Read-only: changes go through the
 * organizers (contact page), as stated in the terms of use.
 */
declare(strict_types=1);
require __DIR__ . '/includes/bootstrap.php';

$me = require_participant();
$conf = conference_info();
$flashes = take_flashes();
$position = $me['statut'] === 'liste_attente' ? waitlist_position((int) $me['id']) : null;

$statusText = [
    'en_attente'    => 'Your registration has been received and is waiting for review by the organizers. Your place is reserved in the meantime.',
    'confirmee'     => 'Your registration is confirmed. Your place at the conference is secured — see you there!',
    'refusee'       => 'Your registration was not accepted by the organizers. Contact them through the contact page if you have any questions.',
    'liste_attente' => 'The conference is full. You are on the waiting list and will automatically get a place if one becomes available.',
    'desistee'      => 'Your registration has been withdrawn.',
][$me['statut']] ?? '';

$pageTitle = 'My account';
$activeNav = 'account';
require __DIR__ . '/includes/header.php';
?>
<section class="page-hero">
    <div class="container">
        <span class="eyebrow eyebrow-light">My account</span>
        <h1>Hello, <?= e($me['prenom']) ?></h1>
        <p>Your registration for <?= e($conf['titre']) ?> · <?= e(conference_dates_label($conf)) ?></p>
    </div>
</section>

<section class="section">
    <div class="container register-grid">
        <div class="form-card">
            <?php foreach ($flashes as $flash): ?>
                <div class="alert alert-<?= e($flash['type']) ?>"><p><?= e($flash['message']) ?></p></div>
            <?php endforeach; ?>

            <h2>My registration</h2>
            <div class="account-status">
                <span class="badge badge-<?= e($me['statut']) ?>"><?= e(status_label($me['statut'])) ?><?= $position !== null ? ' #' . $position : '' ?></span>
                <p><?= e($statusText) ?></p>
            </div>

            <dl class="summary-list">
                <div><dt>Reference</dt><dd>#<?= (int) $me['id'] ?></dd></div>
                <div><dt>Name</dt><dd><?= e(person_name($me['prenom'], $me['nom'])) ?></dd></div>
                <div><dt>E-mail</dt><dd><?= e($me['email']) ?></dd></div>
                <div><dt>Phone</dt><dd><?= e($me['telephone']) ?></dd></div>
                <div><dt>Organization</dt><dd><?= e($me['organisation']) ?></dd></div>
                <div><dt>Category</dt><dd><?= e(category_label($me['categorie'])) ?></dd></div>
                <?php if ($me['categorie'] === 'etudiant'): ?>
                    <div><dt>Certificate</dt><dd><?= $me['certificat_path'] ? 'Received' : 'Missing' ?></dd></div>
                <?php endif; ?>
                <div><dt>Registered on</dt><dd><?= e(format_date($me['date_inscription'], 'j F Y · H:i')) ?></dd></div>
                <div><dt>Sessions</dt><dd>
                    <?php if ($me['sessions']): ?>
                        <ul class="summary-sessions">
                            <?php foreach ($me['sessions'] as $s): ?>
                                <li><?= e(day_short((int) $s['jour'], $conf)) ?> · <?= e(time_range($s['heure_debut'], $s['heure_fin'])) ?> — <?= e($s['titre']) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    <?php else: ?>
                        None selected
                    <?php endif; ?>
                </dd></div>
            </dl>

            <div class="confirmation-actions">
                <a class="btn btn-outline btn-sm" href="<?= e(url('programme.php')) ?>">View the program</a>
                <form method="post" action="<?= e(url('deconnexion.php')) ?>" class="inline-form">
                    <?= csrf_field() ?>
                    <button type="submit" class="btn btn-outline btn-sm">Log out</button>
                </form>
            </div>
        </div>

        <aside class="register-aside">
            <div class="aside-card">
                <h2>Need a change?</h2>
                <p class="aside-small">To correct your information, change your sessions or withdraw your registration,
                    contact the organizers through the <a href="<?= e(url('contact.php')) ?>">contact page</a>.</p>
            </div>
            <div class="aside-card">
                <h2>Practical information</h2>
                <p class="aside-small">See the <a href="<?= e(url('lieu.php')) ?>">venue</a> and the <a href="<?= e(url('faq.php')) ?>">FAQ</a>.</p>
            </div>
        </aside>
    </div>
</section>
<?php require __DIR__ . '/includes/footer.php';
