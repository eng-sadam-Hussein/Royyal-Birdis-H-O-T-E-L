<?php
/**
 * Settings for the automatic tests. Copy to config.test.php.
 * The name of the database must end with "_test": the tests delete everything in it.
 */
return [
    'app_env' => 'test',
    'db_host' => '127.0.0.1',
    'db_port' => 3307,
    'db_name' => 'royyal_birdis_hotel_test',
    'db_user' => 'rbh_test',
    'db_pass' => 'YOUR_TEST_DATABASE_PASSWORD',
    'app_url' => 'http://127.0.0.1:8091',

    // Emails are written to storage/test-mail. With RBH_MAIL=broken a mail server
    // that does not exist is used, to test what happens when Gmail fails.
    'mail_mode' => getenv('RBH_MAIL') === 'broken' ? 'smtp' : 'file',
    'mail_host' => '127.0.0.1',
    'mail_port' => 9,
    'mail_password' => 'not-a-real-password',
];
