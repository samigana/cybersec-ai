<?php
/**
 * Participant login: e-mail + the password chosen in the registration form.
 */
declare(strict_types=1);
require __DIR__ . '/includes/bootstrap.php';

header('Cache-Control: no-store');

if (current_participant() !== null) {
    redirect('compte.php');
}

$error = '';
$email = '';

if (is_post()) {
    $email = clean_text(post_string('email'));
    $password = post_string('password');

    if (!csrf_is_valid()) {
        $error = 'Your form session has expired. Please try again.';
    } elseif (login_lockout_remaining() > 0) {
        $error = 'Too many failed attempts. Please wait ' . ceil(login_lockout_remaining() / 60) . ' minute(s) and try again.';
    } elseif ($email === '' || $password === '') {
        $error = 'Please enter your e-mail and password.';
    } elseif (mb_strlen($password) > 4096) {
        $error = 'Invalid e-mail or password.';
    } elseif (participant_login($email, $password)) {
        redirect('compte.php');
    } else {
        $error = login_lockout_remaining() > 0
            ? 'Too many failed attempts. Please wait ' . ceil(login_lockout_remaining() / 60) . ' minute(s) and try again.'
            : 'Invalid e-mail or password.';
    }
}
$flashes = take_flashes();

$pageTitle = 'Log in';
$activeNav = 'login';
require __DIR__ . '/includes/header.php';
?>
<section class="page-hero">
    <div class="container">
        <span class="eyebrow eyebrow-light">My account</span>
        <h1>Participant login</h1>
        <p>Log in with the e-mail address and password you chose when you registered.</p>
    </div>
</section>

<section class="section">
    <div class="container register-grid">
        <div class="form-card">
            <?php foreach ($flashes as $flash): ?>
                <div class="alert alert-<?= e($flash['type']) ?>"><p><?= e($flash['message']) ?></p></div>
            <?php endforeach; ?>
            <?php if ($error !== ''): ?>
                <div class="alert alert-error" role="alert"><p><?= e($error) ?></p></div>
            <?php endif; ?>

            <form method="post" action="<?= e(url('connexion.php')) ?>" class="form" data-validate>
                <?= csrf_field() ?>
                <div class="field">
                    <label for="login-email">E-mail</label>
                    <input type="email" id="login-email" name="email" required maxlength="190" autocomplete="username"
                           data-label="E-mail" value="<?= e($email) ?>" aria-describedby="login-email-error" autofocus>
                    <p class="field-error" id="login-email-error"></p>
                </div>
                <div class="field">
                    <label for="login-password">Password</label>
                    <input type="password" id="login-password" name="password" required maxlength="4096" autocomplete="current-password"
                           data-label="Password" aria-describedby="login-password-error">
                    <p class="field-error" id="login-password-error"></p>
                </div>
                <div class="form-actions">
                    <p class="form-note">Not registered yet? <a href="<?= e(url('inscription.php')) ?>">Register now</a></p>
                    <button type="submit" class="btn btn-primary">Log in</button>
                </div>
            </form>
        </div>

        <aside class="register-aside">
            <div class="aside-card">
                <h2>Forgot your password?</h2>
                <p class="aside-small">Contact the organizers through the <a href="<?= e(url('contact.php')) ?>">contact page</a>
                    with the e-mail address used for your registration.</p>
            </div>
            <div class="aside-card">
                <h2>Organizer?</h2>
                <p class="aside-small">The organizer area has its own login: <a href="<?= e(url('admin/login.php')) ?>">organizer login</a>.</p>
            </div>
        </aside>
    </div>
</section>
<?php
$pageScripts = ['forms.js'];
require __DIR__ . '/includes/footer.php';
