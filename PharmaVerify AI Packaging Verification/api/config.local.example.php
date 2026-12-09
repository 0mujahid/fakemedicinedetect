<?php
declare(strict_types=1);

// Copy this file to config.local.php and fill in your own values.
// config.local.php is git-ignored, so your credentials stay out of the repository.

if (basename($_SERVER['SCRIPT_FILENAME'] ?? '') === basename(__FILE__)) {
    http_response_code(404);
    exit;
}

return [
    // MySQL / MariaDB connection.
    'host' => '127.0.0.1',
    'port' => 3306,
    'database' => 'your_database_name',
    'username' => 'your_database_user',
    'password' => 'your_database_password',

    // Required to register an Admin account. Use a long random value and share it only with administrators.
    'admin_registration_code' => 'change-this-to-a-long-random-string',

    // Email for "Forgot password" reset codes. Leave these empty to keep the feature off.
    // Gmail: smtp.gmail.com, port 587, 'tls', your Gmail address, and a Gmail App Password
    // (Google Account > Security > 2-Step Verification > App passwords). Not your normal password.
    'smtp_host' => '',
    'smtp_port' => 587,
    'smtp_secure' => 'tls',
    'smtp_username' => '',
    'smtp_password' => '',
    'mail_from' => '',
    'mail_from_name' => 'PharmaVerify',
];
