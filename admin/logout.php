<?php
/**
 * Organizer logout. POST + CSRF only, so a third-party page cannot log the
 * organizer out with a simple link.
 */
declare(strict_types=1);
require dirname(__DIR__) . '/includes/bootstrap.php';
require APP_ROOT . '/includes/admin.php';

if (!is_post() || !csrf_is_valid()) {
    redirect(current_organizer() !== null ? 'admin/index.php' : 'admin/login.php');
}

organizer_logout();
start_secure_session();
flash('success', 'You have been logged out.');
redirect('admin/login.php');
