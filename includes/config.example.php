<?php
/**
 * Configuration template.
 *
 * Copy this file to includes/config.php and fill in the real values.
 * includes/config.php is excluded from Git (.gitignore) so that database
 * credentials are never committed.
 */
return [
    'db' => [
        'host'    => '127.0.0.1',
        'port'    => 3306,
        'name'    => 'cybersec2027',
        'user'    => 'cybersec_app',
        'pass'    => 'CHANGE_ME',
        'charset' => 'utf8mb4',
    ],

    'app' => [
        // URL path of the project root, without trailing slash.
        'base_url' => '/CyberSec2027',
        // Show detailed errors (development only). Keep false in production.
        'debug'    => false,
        'timezone' => 'Europe/Berlin',
    ],

    'session' => [
        // Organizer session idle timeout, in seconds.
        'idle_timeout' => 1800,
    ],

    'uploads' => [
        'max_certificate_bytes' => 5 * 1024 * 1024, // 5 MB
        'max_photo_bytes'       => 2 * 1024 * 1024, // 2 MB
    ],

    // Not used any more: social links are now edited in the organizer area
    // (Conference page) and stored in conference_info. Kept for compatibility.
    'social' => [
        'LinkedIn'  => 'https://www.linkedin.com/',
        'X'         => 'https://x.com/',
        'YouTube'   => 'https://www.youtube.com/',
        'Facebook'  => 'https://www.facebook.com/',
    ],
];
