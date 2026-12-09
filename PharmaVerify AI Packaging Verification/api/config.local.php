<?php
declare(strict_types=1);

if (basename($_SERVER['SCRIPT_FILENAME'] ?? '') === basename(__FILE__)) {
    http_response_code(404);
    exit;
}

return [
    'host' => '127.0.0.1',
    'port' => 3306,
    'database' => 'pharmaverify',
    'username' => 'root',
    'password' => 'Mujahid35508#@',
    // Required to register an Admin account. Change it and share it only with administrators.
    'admin_registration_code' => 'PV-ADMIN-83104F80',

    // Email for "Forgot password" reset codes. Fill these in to turn the feature on.
    // Gmail: smtp.gmail.com, port 587, 'tls', your Gmail address, and a Gmail App Password
    // (Google Account > Security > 2-Step Verification > App passwords). Not your normal password.
    'smtp_host' => 'smtp.gmail.com',
    'smtp_port' => 587,
    'smtp_secure' => 'tls',
    'smtp_username' => '0mdmujahid@gmail.com',
    'smtp_password' => 'lckamluqqwemvvtv',
    'mail_from' => '0mdmujahid@gmail.com',
    'mail_from_name' => 'PharmaVerify',
];
