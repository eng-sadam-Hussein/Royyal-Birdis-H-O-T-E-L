<?php
/**
 * Example configuration.
 * Copy this file to config.local.php and fill in your own values.
 * config.local.php is ignored by Git, so secrets never reach GitHub.
 */
return [
    'app_env' => 'local',                       // local, test or production

    // MySQL
    'db_host' => '127.0.0.1',
    'db_port' => 3307,
    'db_name' => 'royyal_birdis_hotel_db',
    'db_user' => 'rbh_app',
    'db_pass' => 'YOUR_DATABASE_PASSWORD',

    // Full address of the site. Used in password reset emails.
    'app_url' => 'http://localhost/royyal-birdis-hotel',

    // Gmail (needs a Google App Password, not the normal Gmail password)
    'mail_host' => 'smtp.gmail.com',
    'mail_port' => 587,
    'mail_encryption' => 'tls',
    'mail_username' => 'sadamkeyow2@gmail.com',
    'mail_password' => '',                      // YOUR_GOOGLE_APP_PASSWORD
    'mail_from_name' => 'Royyal Birdis Hotel',
    'hotel_email' => 'sadamkeyow2@gmail.com',
];
