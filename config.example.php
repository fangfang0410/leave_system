<?php
/**
 * Example configuration template for the Leave System.
 * Copy this file to `config.local.php` and fill in your environment credentials.
 */
return [
    'app' => [
        // Cookie path must match the web root path where the app is hosted (e.g. '/leave_system/' or '/')
        'session_cookie_path' => '/research_mednu/',
        // Usernames granted admin access in addition to the leave_requests_users table
        'admin_usernames'     => ['admin_username'],
    ],
    'db' => [
        'host'     => 'YOUR_SQLSERVER_HOST',
        'database' => 'YOUR_DATABASE_NAME',
        'username' => 'YOUR_DB_USERNAME',
        'password' => 'YOUR_DB_PASSWORD',
    ],
    'sso' => [
        'client_id'    => 'YOUR_MED_SSO_CLIENT_ID',
        'redirect_uri' => 'https://example.com/leave_system/callback.php',
        'login_url'    => 'https://sso.example.com/medsso/login',
        'api_url'      => 'https://sso.example.com/medsso/api/Hr/GetPersonal',
        'ca_bundle'    => __DIR__ . '/certs/cacert.pem',
    ],
    'mail' => [
        'host'       => 'smtp.gmail.com',
        'port'       => 587,
        'encryption' => 'tls',
        'username'   => 'your-system-email@example.com',
        'password'   => 'YOUR_SMTP_APP_PASSWORD',
        'from_email' => 'your-system-email@example.com',
        'from_name'  => 'ระบบแจ้งลาคลินิกนอกเวลา',
        'to_email'   => 'receiver@example.com',
        'to_name'    => 'ผู้รับเรื่องแจ้งลา',
    ],
];
