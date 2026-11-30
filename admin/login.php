<?php
/**
 * Organizer login (§3.10): e-mail + password.
 */
declare(strict_types=1);
require dirname(__DIR__) . '/includes/bootstrap.php';
require APP_ROOT . '/includes/admin.php';

header('Cache-Control: no-store');

if (current_organizer() !== null) {
    redirect('admin/index.php');
}

$conf  = conference_info();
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
    } elseif (organizer_login($email, $password)) {
        flash('success', 'Welcome back, ' . $_SESSION['organizer']['name'] . '.');
        redirect('admin/index.php');
    } else {
        $error = login_lockout_remaining() > 0
            ? 'Too many failed attempts. Please wait ' . ceil(login_lockout_remaining() / 60) . ' minute(s) and try again.'
            : 'Invalid e-mail or password.';
    }
}
$flashes = take_flashes();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>Organizer login · <?= e($conf['titre']) ?></title>
    <link rel="stylesheet" href="<?= e(asset('css/style.css')) ?>">
    <link rel="stylesheet" href="<?= e(asset('css/admin.css')) ?>">
</head>
<body class="login-page">
<main class="login-wrap">
    <div class="login-card">
        <a class="brand login-brand" href="<?= e(url('index.php')) ?>">
            <span class="brand-mark" aria-hidden="true"></span>
            <span class="brand-text"><span class="brand-name"><?= brand_html($conf['titre']) ?></span><span class="brand-tagline">Organizer area</span></span>
        </a>
        <h1>Organizer login</h1>
        <p class="login-intro">Sign in to manage the conference and its registrations.</p>

        <?php foreach ($flashes as $flash): ?>
            <div class="alert alert-<?= e($flash['type']) ?>"><p><?= e($flash['message']) ?></p></div>
        <?php endforeach; ?>
        <?php if ($error !== ''): ?>
            <div class="alert alert-error" role="alert"><p><?= e($error) ?></p></div>
        <?php endif; ?>

        <form method="post" action="<?= e(url('admin/login.php')) ?>" class="form" data-validate>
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
            <button type="submit" class="btn btn-primary login-submit">Log in</button>
        </form>
        <p class="login-back"><a href="<?= e(url('index.php')) ?>">← Back to the public site</a></p>
    </div>
</main>
<script src="<?= e(asset('js/vendor/jquery-3.7.1.min.js')) ?>"></script>
<script src="<?= e(asset('js/forms.js')) ?>"></script>
</body>
</html>
