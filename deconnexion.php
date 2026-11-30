<?php
/**
 * Participant logout. POST + CSRF only, so a third-party page cannot log
 * the participant out with a simple link.
 */
declare(strict_types=1);
require __DIR__ . '/includes/bootstrap.php';

if (!is_post() || !csrf_is_valid()) {
    redirect(current_participant() !== null ? 'compte.php' : 'index.php');
}

participant_logout();
flash('success', 'You have been logged out.');
redirect('connexion.php');
