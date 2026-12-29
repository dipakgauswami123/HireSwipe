<?php
/**
 * Copy this file to config/config.php and update database settings if needed.
 */
return [
    'app_name'     => 'HireSwipe',
    'tagline'      => 'Efficient recruitment processes',
    'base_url'     => '/HireSwipe',
    'timezone'     => 'Australia/Sydney',
    'currency'     => 'AUD',
    'currency_sym' => '$',
    'debug'        => false,
    'db' => [
        'host'     => 'localhost',
        'port'     => 3306,
        'name'     => 'hireswipe_db',
        'user'     => 'root',
        'password' => '',
        'charset'  => 'utf8mb4',
    ],
    'uploads' => [
        'base_dir'        => dirname(__DIR__) . DIRECTORY_SEPARATOR . 'uploads',
        'max_image_size'  => 1 * 1024 * 1024,
        'max_cv_size'     => 5 * 1024 * 1024,
        'max_ticket_size' => 5 * 1024 * 1024,
        'max_tickets'     => 5,
    ],
    'pagination' => ['per_page' => 10],
    'features' => [
        'test_otp_mode'        => true,
        'trial_days'           => 14,
        'jitsi_base_url'       => 'https://meet.jit.si/',
        'google_client_id'     => '',
        'google_client_secret' => '',
    ],
];
